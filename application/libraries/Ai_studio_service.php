<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';
require_once __DIR__ . '/Ai_authorization.php';
require_once __DIR__ . '/Ai_media_storage.php';
require_once __DIR__ . '/AiBankSoalSaver.php';
require_once __DIR__ . '/AiPptxExporter.php';
require_once __DIR__ . '/AiDocxExporter.php';
require_once __DIR__ . '/Nos_ai_branding.php';

/** AI Studio project pipeline, media generation, publishing and CBT injection. */
class Ai_studio_service
{
    protected $ci;
    protected $auth;
    protected $storage;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->ai_auth;
        $this->storage = $this->ci->ai_storage;
        $this->ci->load->model('Aistudio_model', 'aistudio');
        $this->ci->load->model('Kurikulum_model', 'kurikulum');
    }

    protected function period(): array { return $this->auth->period(); }

    protected function guruId($user, array $input = []): int
    {
        if (!$this->auth->globalManager($user)) {
            $id = $this->auth->guruId($user);
            if ($id <= 0) throw new Ai_exception('Akun guru belum terhubung dengan data guru.', 403, 'FORBIDDEN');
            return $id;
        }
        $requested = (int)($input['id_guru'] ?? 0);
        if ($requested > 0 && $this->ci->db->get_where('master_guru', ['id_guru' => $requested])->row()) return $requested;
        $guru = $this->ci->db->select('id_guru')->where_in('status_aktif', ['1', 'aktif', 'Aktif', 'YA', 'ya'])->order_by('id_guru')->limit(1)->get('master_guru')->row();
        return $guru ? (int)$guru->id_guru : 1;
    }

    protected function text($value, string $label, int $max = 255): string
    {
        $clean = trim(strip_tags((string)$value));
        if ($clean === '') throw new Ai_exception($label . ' wajib diisi.');
        return mb_substr($clean, 0, $max);
    }

    protected function positive($value, string $label): int
    {
        $id = (int)$value;
        if ($id <= 0) throw new Ai_exception($label . ' tidak valid.');
        return $id;
    }

    protected function phase($value): string
    {
        $phase = strtoupper(trim((string)$value));
        if (!in_array($phase, ['A', 'B', 'C', 'D', 'E', 'F'], true)) throw new Ai_exception('Fase tidak valid.');
        return $phase;
    }

    protected function decodeJson($value, array $fallback = []): array
    {
        if (is_array($value)) return $value;
        if (!is_string($value) || trim($value) === '') return $fallback;
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : $fallback;
    }

    protected function askJson(string $system, string $user, array $fallback): array
    {
        try {
            $result = $this->ci->ai_client->chat([
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => $user],
            ], ['temperature' => 0.35, 'max_tokens' => 1800]);
            if (empty($result['ok'])) return $fallback;
            $reply = trim((string)($result['content'] ?? $result['reply'] ?? ''));
            if (preg_match('/\{[\s\S]*\}/', $reply, $match)) {
                $decoded = json_decode($match[0], true);
                if (is_array($decoded) && !empty($decoded)) return $decoded;
            }
        } catch (Throwable $e) {
            if ($e instanceof Exception && (int)$e->getCode() === 402) throw new Ai_exception($e->getMessage(), 402, 'AI_QUOTA_EXCEEDED');
            log_message('error', 'AI Studio generation fallback: ' . $e->getMessage());
        }
        return $fallback;
    }

    public function overview($user): array
    {
        $this->auth->assertCanUse($user);
        $period = $this->period();
        $isManager = $this->auth->globalManager($user);
        $guruId = $isManager ? null : $this->auth->guruId($user);
        if (!$isManager && $guruId <= 0) {
            return [
                'stats' => ['total_proyek' => 0, 'total_media' => 0, 'total_slide' => 0, 'total_gambar' => 0, 'total_modul' => 0, 'total_terbit' => 0, 'proyek_lengkap' => 0, 'proyek_berjalan' => 0],
                'proyek_list' => [], 'media_list' => [], 'mapel_list' => [],
                'ai_provider' => $this->providerInfo(), 'quota' => $this->quotaInfo(),
            ];
        }
        $stats = $this->ci->aistudio->getStatsSummary($guruId, $period['id_tp'], $period['id_smt']);
        $projects = $this->ci->aistudio->getProyekList($guruId, $period['id_tp'], $period['id_smt']);
        $media = $this->ci->aistudio->getMediaList($guruId);
        $mapelQuery = $this->ci->db->select('id_mapel,nama_mapel,kode')->from('master_mapel');
        if (!$isManager) {
            $allowed = $this->auth->allowedMapelIds($user);
            if (!$allowed) return [
                'stats' => $stats, 'proyek_list' => [], 'media_list' => [], 'mapel_list' => [],
                'ai_provider' => $this->providerInfo(), 'quota' => $this->quotaInfo(),
            ];
            $mapelQuery->where_in('id_mapel', $allowed);
        }
        return [
            'stats' => $stats,
            'proyek_list' => $projects,
            'media_list' => $media,
            'mapel_list' => $mapelQuery->order_by('nama_mapel')->get()->result(),
            'ai_provider' => $this->providerInfo(),
            'quota' => $this->quotaInfo(),
        ];
    }

    protected function providerInfo(): array
    {
        $config = $this->ci->ai_client->getActiveConfig();
        return [
            'engine_label' => Nos_ai_branding::engineLabel(),
            'label' => Nos_ai_branding::providerLabel($config['provider']),
            'provider' => Nos_ai_branding::publicProvider($config['provider']),
            'model' => Nos_ai_branding::modelLabel($config['provider'], $config['model']),
            'configured' => $config['provider'] === 'custom' || !MantaAiClient::isPlaceholderKey($config['api_key']),
        ];
    }

    protected function quotaInfo(): array
    {
        return isset($this->ci->saas_ai) ? $this->ci->saas_ai->getQuotaSummary() : ['limit' => 0, 'used' => 0, 'remaining' => 0, 'mode' => 'byok'];
    }

    public function cpList($user, int $mapelId, string $phase): array
    {
        $this->auth->assertMapel($user, $mapelId);
        return $this->ci->db->where('aktif', 1)->where('id_mapel', $mapelId)->where('fase', $this->phase($phase))
            ->order_by('id')->get('kurikulum_cp_bank')->result();
    }

    public function createProject($user, array $input): array
    {
        $this->auth->assertCanUse($user);
        $mapelId = $this->positive($input['id_mapel'] ?? 0, 'Mata pelajaran');
        $this->auth->assertMapel($user, $mapelId);
        if (!$this->auth->globalManager($user) && !$this->ci->db->get_where('master_mapel', ['id_mapel' => $mapelId])->row()) throw new Ai_exception('Mata pelajaran tidak ditemukan.', 404, 'NOT_FOUND');
        $phase = $this->phase($input['fase'] ?? 'E');
        $cpId = (int)($input['id_cp'] ?? 0);
        if ($cpId > 0) {
            $cp = $this->ci->db->get_where('kurikulum_cp_bank', ['id' => $cpId, 'id_mapel' => $mapelId, 'fase' => $phase])->row();
            if (!$cp) throw new Ai_exception('Capaian pembelajaran tidak sesuai mapel/fase.', 422, 'VALIDATION_ERROR');
        }
        $period = $this->period();
        $id = $this->ci->aistudio->saveProyek([
            'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'id_guru' => $this->guruId($user, $input),
            'id_mapel' => $mapelId, 'fase' => $phase, 'tingkat' => $this->text($input['tingkat'] ?? 'X', 'Tingkat', 10),
            'judul_proyek' => $this->text($input['judul_proyek'] ?? '', 'Judul proyek'), 'id_cp' => $cpId ?: null, 'status_tahap' => 'draft',
        ]);
        return (array)$this->ci->aistudio->getProyekById($id);
    }

    public function project($user, int $id): array { return $this->auth->project($user, $id); }

    public function deleteProject($user, int $id): array
    {
        $this->auth->project($user, $id);
        $medias = $this->ci->aistudio->getMediaByProyek($id);
        foreach ($medias as $media) $this->deleteMediaFile((string)$media->file_path);
        $this->ci->aistudio->deleteProyek($id);
        return ['deleted' => true];
    }

    public function deriveTp($user, int $id): array
    {
        $project = $this->auth->project($user, $id);
        $cp = !empty($project['id_cp']) ? $this->ci->db->get_where('kurikulum_cp_bank', ['id' => (int)$project['id_cp']])->row() : null;
        if (!$cp) $cp = $this->ci->db->where(['id_mapel' => (int)$project['id_mapel'], 'fase' => $project['fase']])->order_by('id')->limit(1)->get('kurikulum_cp_bank')->row();
        $cpText = $cp ? trim((string)($cp->narasi_cp ?? '')) : 'Capaian pembelajaran ' . ($project['nama_mapel'] ?? 'mapel');
        $fallback = [
            'tujuan_pembelajaran' => [
                ['kode_tp' => 'TP.1', 'kompetensi' => 'Menganalisis prinsip dan karakteristik dasar', 'lingkup_materi' => 'Fondasi materi dan terminologi esensial', 'rumusan_tp' => 'Peserta didik dapat menganalisis prinsip dan karakteristik dasar ' . ($project['nama_mapel'] ?? 'materi') . ' secara kritis dan mendalam.', 'dimensi_8dpl' => ['Penalaran Kritis', 'Kemandirian'], 'alokasi_jp' => 4],
                ['kode_tp' => 'TP.2', 'kompetensi' => 'Menerapkan pemecahan masalah kontekstual', 'lingkup_materi' => 'Aplikasi praktis dan studi kasus', 'rumusan_tp' => 'Peserta didik mampu merancang dan menerapkan strategi pemecahan masalah kontekstual berbasis konsep ' . ($project['nama_mapel'] ?? 'materi') . '.', 'dimensi_8dpl' => ['Kreativitas', 'Kolaborasi'], 'alokasi_jp' => 6],
                ['kode_tp' => 'TP.3', 'kompetensi' => 'Mengevaluasi dan mengomunikasikan hasil telaah', 'lingkup_materi' => 'Refleksi kritis dan rekomendasi solusi', 'rumusan_tp' => 'Peserta didik mampu mengevaluasi dan mengomunikasikan hasil telaah ' . ($project['nama_mapel'] ?? 'materi') . ' secara santun, terstruktur, dan efektif.', 'dimensi_8dpl' => ['Komunikasi', 'Kewargaan'], 'alokasi_jp' => 4],
            ],
        ];
        $system = "Anda pakar kurikulum Indonesia. Susun 3-4 TP terukur dari CP berikut. Selaraskan 8DPL dan deep learning. Kembalikan JSON valid dengan kunci tujuan_pembelajaran; setiap butir memuat kode_tp, kompetensi, lingkup_materi, rumusan_tp, dimensi_8dpl, alokasi_jp. Jangan gunakan kata tidak terukur seperti memahami/mengetahui.";
        $data = $this->askJson($system, "Mata pelajaran: {$project['nama_mapel']}\nFase: {$project['fase']}\nCP: {$cpText}", $fallback);
        $tpList = array_values(array_filter((array)($data['tujuan_pembelajaran'] ?? []), 'is_array'));
        if (!$tpList) $tpList = $fallback['tujuan_pembelajaran'];
        $this->ci->aistudio->saveProyek(['id' => $id, 'data_tp_json' => $tpList, 'status_tahap' => 'tp_done']);
        return ['id_proyek' => $id, 'tp_list' => $tpList, 'status' => 'tp_done'];
    }

    public function protaPromes($user, int $id, string $metodeAtp = 'konkret_ke_abstrak'): array
    {
        $project = $this->auth->project($user, $id);
        $tp = $this->decodeJson($project['data_tp_json'] ?? null);
        if (!$tp) throw new Ai_exception('Tujuan Pembelajaran belum dirumuskan.', 422, 'VALIDATION_ERROR');
        $prota = ['semester_gasal' => ['minggu_efektif' => 18, 'total_jp' => 54, 'items' => []], 'semester_genap' => ['minggu_efektif' => 16, 'total_jp' => 48, 'items' => []]];
        foreach ($tp as $index => $item) {
            $target = $index < ceil(count($tp) / 2) ? 'semester_gasal' : 'semester_genap';
            $prota[$target]['items'][] = ['kode_tp' => $item['kode_tp'] ?? ('TP.' . ($index + 1)), 'rumusan_tp' => $item['rumusan_tp'] ?? '', 'alokasi_jp' => (int)($item['alokasi_jp'] ?? 4)];
        }
        $promes = ['bulan' => ['Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'], 'sebaran' => []];
        foreach ($prota['semester_gasal']['items'] as $item) $promes['sebaran'][] = ['kode_tp' => $item['kode_tp'], 'alokasi_jp' => $item['alokasi_jp'], 'jadwal' => ['Juli M3-M4', 'Agustus M1-M2']];
        $this->ci->aistudio->saveProyek(['id' => $id, 'data_prota_json' => $prota, 'data_promes_json' => $promes, 'status_tahap' => 'prota_done']);
        return ['id_proyek' => $id, 'prota' => $prota, 'promes' => $promes, 'metode_atp' => $metodeAtp, 'status' => 'prota_done'];
    }

    protected function schoolMeta($user): array
    {
        $setting = $this->ci->dashboard->getSetting();
        $guruId = $this->auth->guruId($user);
        $guru = $guruId > 0 ? $this->ci->db->get_where('master_guru', ['id_guru' => $guruId])->row() : null;
        return [
            'school' => $setting->sekolah ?? ($setting->nama_aplikasi ?? 'NOS'),
            'address' => $setting->alamat ?? '',
            'author' => $guru->nama_guru ?? trim((string)($user->first_name ?? '') . ' ' . (string)($user->last_name ?? '')),
        ];
    }

    protected function saveDocxMedia(array $project, string $title, string $markdown, string $filename, string $scopeLabel, array $sources): array
    {
        $temp = $this->ci->ai_docx->generateTempDocx($title, $markdown, array_merge($this->schoolMeta($this->ci->ion_auth->user()->row()), ['scope_label' => $scopeLabel, 'sources' => $sources]));
        $bytes = (string)file_get_contents($temp);
        @unlink($temp);
        $relative = $this->storage->save('docs', $filename, $bytes);
        $mediaId = $this->ci->aistudio->saveMedia([
            'id_proyek' => (int)$project['id'], 'id_guru' => (int)$project['id_guru'], 'jenis_media' => 'lkpd_docx',
            'judul_media' => $title, 'file_path' => $relative, 'file_size' => strlen($bytes),
            'meta_json' => ['format' => 'docx', 'mapel' => $project['nama_mapel'] ?? '', 'doc_type' => strpos($title, 'LKPD') === 0 ? 'lkpd' : 'modul_ajar'],
            'prompt_digunakan' => $title,
        ]);
        return ['id' => $mediaId, 'file_url' => base_url($relative), 'file_name' => basename($relative), 'file_size' => strlen($bytes), 'file_path' => $relative];
    }

    public function modulAjar($user, int $id): array
    {
        $project = $this->auth->project($user, $id);
        $tp = $this->decodeJson($project['data_tp_json'] ?? null);
        $selected = $tp[0]['rumusan_tp'] ?? 'Peserta didik mampu menganalisis konsep inti materi secara mendalam.';
        $markdown = "# MODUL AJAR DEEP LEARNING\n\n**Mata Pelajaran:** {$project['nama_mapel']}  \n**Fase/Kelas:** {$project['fase']} / {$project['tingkat']}  \n**Proyek:** {$project['judul_proyek']}\n\n## I. INFORMASI UMUM\nModul ini mengacu pada BSKAP No. 046/H/KR/2025, Permendikdasmen No. 10/2025 (8DPL), dan pembelajaran mendalam.\n\n## II. TUJUAN PEMBELAJARAN\n{$selected}\n\n## III. PEMAHAMAN BERMAKNA\nPeserta didik menghubungkan konsep dengan masalah nyata dan membuktikan pemahaman melalui aplikasi.\n\n## IV. LANGKAH PEMBELAJARAN\n1. Pendahuluan: pertanyaan pemantik dan asesmen diagnostik.\n2. Eksplorasi konsep secara kolaboratif.\n3. Orientasi masalah dan diskusi kelompok.\n4. Presentasi, umpan balik, dan refleksi.\n\n## V. ASESMEN\nAsesmen formatif melalui observasi dan LKPD; asesmen sumatif melalui instrumen CBT. Gunakan rubrik KKTP untuk umpan balik.\n";
        $result = $this->saveDocxMedia($project, 'Modul Ajar: ' . $project['judul_proyek'], $markdown, 'Modul_Ajar_' . $id . '_' . time() . '.docx', 'KURIKULUM NASIONAL 2025/2026', ['BSKAP No. 046/H/KR/2025', 'Permendikdasmen No. 10/2025']);
        $this->ci->kurikulum->savePerangkat([
            'id_tp' => (int)$project['id_tp'], 'id_smt' => (int)$project['id_smt'], 'id_guru' => (int)$project['id_guru'], 'id_mapel' => (int)$project['id_mapel'],
            'fase' => in_array($project['fase'], ['E', 'F'], true) ? $project['fase'] : 'E', 'tingkat' => $project['tingkat'], 'jenis' => 'modul_ajar', 'judul' => 'Modul Ajar: ' . $project['judul_proyek'],
            'ringkasan' => mb_substr($selected, 0, 200), 'pendekatan_dl' => 1, 'insersi_kbc' => 1, 'file_path' => $result['file_path'], 'status_verifikasi' => 'draft',
        ]);
        $this->ci->aistudio->saveProyek(['id' => $id, 'data_modul_json' => $result + ['content_md' => $markdown], 'status_tahap' => 'modul_done']);
        return $result + ['id_proyek' => $id, 'status' => 'modul_done'];
    }

    public function lkpd($user, int $id): array
    {
        $project = $this->auth->project($user, $id);
        $tp = $this->decodeJson($project['data_tp_json'] ?? null);
        $selected = $tp[0]['rumusan_tp'] ?? 'Menganalisis konsep pembelajaran secara bermakna.';
        $markdown = "# LEMBAR KERJA PESERTA DIDIK (LKPD)\n\n**Mata Pelajaran:** {$project['nama_mapel']}  \n**Topik:** {$project['judul_proyek']}  \n**Fase/Kelas:** {$project['fase']} / {$project['tingkat']}\n\n## A. TUJUAN PEMBELAJARAN\n{$selected}\n\n## B. STIMULUS\nPerhatikan masalah kontekstual mengenai **{$project['judul_proyek']}**. Identifikasi fakta, variabel, dan solusi berbasis bukti.\n\n## C. TABEL KERJA\n| No | Aspek | Temuan | Rekomendasi |\n|---|---|---|---|\n| 1 | Identifikasi masalah | | |\n| 2 | Fakta pendukung | | |\n| 3 | Solusi alternatif | | |\n\n## D. REFLEKSI\nApa hal paling bermakna yang Anda pelajari, dan bagaimana menerapkannya dalam kehidupan nyata?\n";
        return $this->saveDocxMedia($project, 'LKPD: ' . $project['judul_proyek'], $markdown, 'LKPD_' . $id . '_' . time() . '.docx', 'LKPD KURIKULUM NASIONAL 2025/2026', ['BSKAP No. 046/H/KR/2025', 'Permendikdasmen No. 10/2025']);
    }

    public function kisiKisi($user, int $id): array
    {
        $project = $this->auth->project($user, $id);
        $tp = $this->decodeJson($project['data_tp_json'] ?? null);
        $kisi = [];
        foreach (array_slice($tp, 0, 4) as $index => $item) {
            $kisi[] = [
                'nomor' => $index + 1, 'kode_tp' => $item['kode_tp'] ?? ('TP.' . ($index + 1)),
                'materi_pokok' => $item['lingkup_materi'] ?? ('Materi ' . ($project['nama_mapel'] ?? 'umum')),
                'indikator_soal' => $item['rumusan_tp'] ?? 'Menganalisis konsep secara tepat',
                'level_kognitif' => $index < 2 ? 'L2 (Aplikasi)' : 'L3 (Penalaran / HOTS)',
                'bentuk_soal' => $index < 2 ? 'Pilihan Ganda' : 'Uraian / Esai', 'nomor_soal' => $index + 1,
            ];
        }
        if (!$kisi) throw new Ai_exception('Tujuan Pembelajaran belum tersedia untuk kisi-kisi.', 422, 'VALIDATION_ERROR');
        $this->ci->aistudio->saveProyek(['id' => $id, 'data_kisi_json' => $kisi]);
        return ['id_proyek' => $id, 'kisi_kisi' => $kisi];
    }

    public function injectCbt($user, int $id): array
    {
        $project = $this->auth->project($user, $id);
        $period = $this->period();
        $mapel = $this->ci->db->get_where('master_mapel', ['id_mapel' => (int)$project['id_mapel']])->row();
        $bankCode = 'AI-' . strtoupper(preg_replace('/[^A-Z0-9]+/', '-', (string)($mapel->kode ?? 'MAPEL'))) . '-' . $id . '-' . time();
        $defaultKkm = 75;
        if ($this->ci->db->table_exists('rapor_admin_setting')) {
            $kkmRow = $this->ci->db->select('kkm_tunggal')->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->get('rapor_admin_setting')->row();
            if ($kkmRow && (int)($kkmRow->kkm_tunggal ?? 0) > 0) $defaultKkm = (int)$kkmRow->kkm_tunggal;
        }
        $this->ci->db->insert('cbt_bank_soal', [
            'bank_jenis_id' => 1, 'bank_kode' => $bankCode, 'bank_level' => $project['tingkat'], 'bank_kelas' => serialize([$project['tingkat']]),
            'bank_mapel_id' => (int)$project['id_mapel'], 'bank_jurusan_id' => 0, 'bank_guru_id' => (int)$project['id_guru'],
            'bank_nama' => 'Bank Soal AI: ' . $project['judul_proyek'], 'kkm' => $defaultKkm, 'jml_soal' => 2, 'jml_esai' => 1,
            'tampil_pg' => 2, 'tampil_esai' => 1, 'bobot_pg' => 70, 'bobot_esai' => 30, 'opsi' => 5,
            'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'status' => 1, 'status_soal' => 0,
        ]);
        $bankId = (int)$this->ci->db->insert_id();
        $bank = $this->ci->db->get_where('cbt_bank_soal', ['id_bank' => $bankId])->row();
        $title = html_escape((string)$project['judul_proyek']);
        $subject = html_escape((string)($project['nama_mapel'] ?? 'materi'));
        $aiData = [
            'pg_tunggal' => [
                ['soal' => "Perhatikan pernyataan mengenai {$title}. Prinsip utama pendekatan mendalam adalah keterkaitan konsep dengan konteks nyata. Kesimpulan yang paling tepat adalah...", 'opsi' => ['A' => 'Pemecahan masalah autentik secara logis dan terstruktur.', 'B' => 'Hafalan definisi tanpa konteks.', 'C' => 'Mengabaikan data dan bukti.', 'D' => 'Evaluasi hanya melalui satu tes.', 'E' => 'Pembelajaran tanpa kolaborasi.'], 'kunci' => 'A'],
                ['soal' => "Dalam penerapan materi {$subject}, langkah awal penalaran kritis yang paling tepat adalah...", 'opsi' => ['A' => 'Mengidentifikasi variabel dan merumuskan hipotesis berbasis fakta.', 'B' => 'Langsung membuat kesimpulan.', 'C' => 'Mengabaikan anomali data.', 'D' => 'Mengikuti opini tanpa validasi.', 'E' => 'Menghapus bukti yang berlawanan.'], 'kunci' => 'A'],
            ],
            'uraian' => [['soal' => "Jelaskan bagaimana implementasi konsep {$title} dapat menumbuhkan Penalaran Kritis dan Kolaborasi sesuai 8DPL.", 'kunci' => 'Jawaban memuat analisis konsep, bukti atau contoh kontekstual, peran kolaborasi, dan rekomendasi solusi yang bermakna.']],
        ];
        try {
            $saved = $this->ci->ai_bank_saver->saveToBank($bankId, $bank, $aiData, 'replace');
        } catch (Throwable $e) {
            $this->ci->db->where('bank_id', $bankId)->delete('cbt_soal');
            $this->ci->db->where('id_bank', $bankId)->delete('cbt_bank_soal');
            throw $e;
        }
        $this->ci->aistudio->saveProyek(['id' => $id, 'status_tahap' => 'complete']);
        return ['id_bank' => $bankId, 'total_soal' => (int)($saved['inserted'] ?? 3), 'status_proyek' => 'complete', 'bank_url' => base_url('cbtbanksoal')];
    }

    public function generateSlide($user, array $input): array
    {
        $this->auth->assertCanUse($user);
        $mapelId = $this->positive($input['id_mapel'] ?? 0, 'Mata pelajaran');
        $this->auth->assertMapel($user, $mapelId);
        $projectId = (int)($input['id_proyek'] ?? 0);
        if ($projectId > 0) $this->auth->project($user, $projectId);
        $topic = $this->text($input['topik'] ?? '', 'Topik presentasi');
        $mapel = $this->ci->db->get_where('master_mapel', ['id_mapel' => $mapelId])->row();
        $subject = $mapel->nama_mapel ?? 'Umum';
        $phase = $this->phase($input['fase'] ?? 'E');
        $fallback = [
            ['type' => 'cover', 'title' => $topic, 'subtitle' => "Mata Pelajaran: {$subject} • Fase {$phase}"],
            ['type' => 'content', 'title' => 'Tujuan Pembelajaran & Pemantik', 'bullets' => ["Menganalisis konsep inti {$topic}.", "Mengaitkan materi dengan masalah nyata.", "Menumbuhkan Penalaran Kritis dan Kolaborasi."]],
            ['type' => 'content', 'title' => 'Konsep Inti', 'bullets' => ['Struktur dan logika dasar materi.', 'Hubungan sebab-akibat dan konteks penerapan.']],
            ['type' => 'content', 'title' => 'Studi Kasus & Kolaborasi', 'bullets' => ['Diskusi kelompok berbasis bukti.', 'Presentasi solusi dan refleksi.']],
            ['type' => 'content', 'title' => 'Rangkuman & Refleksi', 'bullets' => ['Apa wawasan baru yang diperoleh?', 'Bagaimana menerapkan materi di kehidupan nyata?']],
        ];
        $system = 'Anda desainer slide pembelajaran Indonesia. Kembalikan JSON valid dengan kunci slides. Setiap slide memuat type, title, bullets atau subtitle. Gunakan 8DPL dan deep learning. Jangan sertakan data sekolah sensitif.';
        $data = $this->askJson($system, "Topik: {$topic}\nMapel: {$subject}\nFase: {$phase}", ['slides' => $fallback]);
        $slides = array_values(array_filter((array)($data['slides'] ?? []), 'is_array')) ?: $fallback;
        $temp = tempnam(sys_get_temp_dir(), 'ai_slide_');
        $absolute = $temp . '.pptx';
        @unlink($temp);
        $meta = $this->schoolMeta($user) + ['subject' => $subject, 'phase' => $phase, 'duration' => (string)($input['durasi'] ?? '2 JP')];
        $this->ci->ai_pptx->export($absolute, $topic, $slides, $meta);
        $bytes = (string)file_get_contents($absolute);
        @unlink($absolute);
        $relative = $this->storage->save('slides', 'Slide_' . ($projectId ?: 0) . '_' . time() . '.pptx', $bytes);
        $guruId = $projectId > 0 ? (int)$this->auth->project($user, $projectId)['id_guru'] : $this->guruId($user, $input);
        $mediaId = $this->ci->aistudio->saveMedia([
            'id_proyek' => $projectId ?: null, 'id_guru' => $guruId, 'jenis_media' => 'slide_pptx', 'judul_media' => $topic,
            'file_path' => $relative, 'file_size' => strlen($bytes), 'meta_json' => ['id_mapel' => $mapelId, 'fase' => $phase, 'slides_count' => count($slides)], 'prompt_digunakan' => $topic,
        ]);
        return ['id' => $mediaId, 'file_url' => base_url($relative), 'file_name' => basename($relative), 'file_size' => strlen($bytes), 'slide_count' => count($slides), 'slides' => $slides];
    }

    public function generateVisual($user, array $input): array
    {
        $this->auth->assertCanUse($user);
        $mapelId = $this->positive($input['id_mapel'] ?? 0, 'Mata pelajaran');
        $this->auth->assertMapel($user, $mapelId);
        $projectId = (int)($input['id_proyek'] ?? 0);
        if ($projectId > 0) $this->auth->project($user, $projectId);
        $description = $this->text($input['deskripsi'] ?? '', 'Deskripsi visual', 500);
        $mapel = $this->ci->db->get_where('master_mapel', ['id_mapel' => $mapelId])->row();
        $escaped = htmlspecialchars($description, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $subject = htmlspecialchars((string)($mapel->nama_mapel ?? 'Umum'), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $svg = '<?xml version="1.0" encoding="UTF-8"?><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 720"><defs><linearGradient id="bg" x2="1" y2="1"><stop stop-color="#0f172a"/><stop offset="1" stop-color="#1e293b"/></linearGradient></defs><rect width="1280" height="720" fill="url(#bg)"/><rect width="1280" height="10" fill="#14b8a6"/><text x="70" y="80" fill="#5eead4" font-family="sans-serif" font-size="18" font-weight="700">MEDIA VISUAL AJAR • ' . $subject . '</text><text x="70" y="135" fill="#fff" font-family="sans-serif" font-size="30" font-weight="800">' . $escaped . '</text><rect x="70" y="190" width="1140" height="390" rx="24" fill="#1e293b" stroke="#475569"/><circle cx="250" cy="385" r="90" fill="#0d9488" fill-opacity=".35" stroke="#14b8a6" stroke-width="4"/><text x="250" y="392" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="22">INPUT</text><path d="M350 385H530" stroke="#5eead4" stroke-width="6" stroke-dasharray="12 8"/><rect x="540" y="285" width="300" height="200" rx="18" fill="#0f172a" stroke="#38bdf8" stroke-width="3"/><text x="690" y="375" text-anchor="middle" fill="#38bdf8" font-family="sans-serif" font-size="24" font-weight="700">PROSES KONSEP</text><text x="690" y="415" text-anchor="middle" fill="#cbd5e1" font-family="sans-serif" font-size="16">Analisis logis &amp; eksplorasi</text><path d="M850 385H1030" stroke="#a855f7" stroke-width="6" stroke-dasharray="12 8"/><circle cx="1100" cy="385" r="90" fill="#7e22ce" fill-opacity=".35" stroke="#a855f7" stroke-width="4"/><text x="1100" y="392" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="22">OUTPUT</text><text x="70" y="650" fill="#94a3b8" font-family="sans-serif" font-size="16">Studio AI Guru NOS • Visualisasi materi • 8DPL</text></svg>';
        $relative = $this->storage->save('images', 'Visual_' . time() . '.svg', $svg);
        $guruId = $projectId > 0 ? (int)$this->auth->project($user, $projectId)['id_guru'] : $this->guruId($user, $input);
        $mediaId = $this->ci->aistudio->saveMedia([
            'id_proyek' => $projectId ?: null, 'id_guru' => $guruId, 'jenis_media' => 'gambar_diagram', 'judul_media' => mb_substr($description, 0, 120),
            'file_path' => $relative, 'file_size' => strlen($svg), 'meta_json' => ['id_mapel' => $mapelId, 'rasio' => (string)($input['rasio'] ?? '16:9')], 'prompt_digunakan' => $description,
        ]);
        return ['id' => $mediaId, 'image_url' => base_url($relative), 'file_url' => base_url($relative), 'judul' => mb_substr($description, 0, 120), 'file_size' => strlen($svg)];
    }

    public function generateStoryboard($user, array $input): array
    {
        $this->auth->assertCanUse($user);
        $mapelId = $this->positive($input['id_mapel'] ?? 0, 'Mata pelajaran');
        $this->auth->assertMapel($user, $mapelId);
        $topic = $this->text($input['topik'] ?? '', 'Topik video');
        $storyboard = [
            'judul' => $topic, 'durasi' => (string)($input['durasi'] ?? '3 menit'), 'adegan' => [
                ['urutan' => 1, 'durasi' => '20 detik', 'visual' => 'Pembuka dan pertanyaan pemantik', 'narasi' => 'Mengapa ' . $topic . ' penting?'],
                ['urutan' => 2, 'durasi' => '60 detik', 'visual' => 'Penjelasan konsep inti', 'narasi' => 'Uraikan konsep dan contoh kontekstual.'],
                ['urutan' => 3, 'durasi' => '60 detik', 'visual' => 'Studi kasus dan demonstrasi', 'narasi' => 'Aplikasi konsep dalam situasi nyata.'],
                ['urutan' => 4, 'durasi' => '40 detik', 'visual' => 'Rangkuman dan refleksi', 'narasi' => 'Apa langkah lanjutnya?'],
            ],
        ];
        $bytes = json_encode($storyboard, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        $relative = $this->storage->save('video', 'Storyboard_' . time() . '.json', $bytes);
        $guruId = $this->guruId($user, $input);
        $mediaId = $this->ci->aistudio->saveMedia([
            'id_proyek' => null, 'id_guru' => $guruId, 'jenis_media' => 'video_storyboard', 'judul_media' => $topic,
            'file_path' => $relative, 'file_size' => strlen($bytes), 'meta_json' => ['id_mapel' => $mapelId, 'format' => 'storyboard_json'], 'prompt_digunakan' => $topic,
        ]);
        return ['id' => $mediaId, 'file_url' => base_url($relative), 'storyboard' => $storyboard];
    }

    protected function mediaAbsolute(string $relative): string
    {
        if (strpos($relative, $this->storage->baseRelative() . '/') === 0) return $this->storage->absolute($relative);
        if (strpos($relative, 'uploads/ai_studio/') === 0 && strpos($relative, '..') === false) return FCPATH . $relative;
        throw new Ai_exception('Path media tidak valid.', 403, 'FORBIDDEN');
    }

    protected function deleteMediaFile(string $relative): void
    {
        try {
            $absolute = $this->mediaAbsolute($relative);
            if (is_file($absolute)) @unlink($absolute);
        } catch (Throwable $e) { log_message('error', 'AI media cleanup: ' . $e->getMessage()); }
    }

    public function deleteMedia($user, int $id): array
    {
        $media = $this->auth->media($user, $id);
        $this->deleteMediaFile((string)$media['file_path']);
        $this->ci->db->where('id', $id)->delete('ai_studio_media');
        return ['deleted' => true];
    }

    public function downloadMedia($user, int $id): array
    {
        $media = $this->auth->media($user, $id);
        $absolute = $this->mediaAbsolute((string)$media['file_path']);
        if (!is_file($absolute)) throw new Ai_exception('Berkas media tidak ditemukan.', 404, 'NOT_FOUND');
        return [
            'bytes' => (string)file_get_contents($absolute), 'filename' => basename((string)$media['file_path']),
            'mime' => $this->storage->mime((string)$media['file_path']),
        ];
    }

    public function publishMedia($user, array $input): array
    {
        $media = $this->auth->media($user, $this->positive($input['id_media'] ?? 0, 'Media'));
        $project = !empty($media['id_proyek']) ? $this->auth->project($user, (int)$media['id_proyek']) : null;
        $meta = $this->decodeJson($media['meta_json'] ?? null);
        $mapelId = $project ? (int)$project['id_mapel'] : (int)($meta['id_mapel'] ?? ($input['id_mapel'] ?? 0));
        if ($mapelId <= 0) throw new Ai_exception('Mata pelajaran media tidak tersedia.', 422, 'VALIDATION_ERROR');
        $this->auth->assertMapel($user, $mapelId);
        $period = $this->period();
        $rawClasses = $input['id_kelas'] ?? [];
        if (is_string($rawClasses)) $rawClasses = array_filter(array_map('trim', explode(',', $rawClasses)));
        $classIds = array_values(array_unique(array_map('intval', (array)$rawClasses)));
        if (!$classIds) {
            if ($this->auth->globalManager($user)) {
                $classIds = array_map(static function ($row) { return (int)$row->id_kelas; }, $this->ci->db->select('id_kelas')
                    ->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->get('master_kelas')->result());
                if (!$classIds) $classIds = [1, 2, 3];
            } else $classIds = $this->auth->allowedClassIds($user, $mapelId);
        }
        $this->auth->assertPublishClasses($user, $mapelId, $classIds);
        if (!$classIds) throw new Ai_exception('Kelas tujuan belum dipilih.', 422, 'VALIDATION_ERROR');
        $title = $this->text($input['judul_materi'] ?? $media['judul_media'], 'Judul materi');
        $description = trim(strip_tags((string)($input['deskripsi'] ?? ('Materi ajar digital: ' . $title))));
        $file = base_url($media['file_path']);
        $html = '<p>' . nl2br(html_escape($description)) . '</p>';
        if ($media['jenis_media'] === 'gambar_diagram') $html .= '<p class="text-center"><img src="' . html_escape($file) . '" alt="' . html_escape($title) . '" style="max-width:100%;height:auto" /></p>';
        $mapel = $this->ci->db->get_where('master_mapel', ['id_mapel' => $mapelId])->row();
        $this->ci->db->insert('kelas_materi', [
            'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'], 'kode_materi' => 'MAT-AI-' . strtoupper(bin2hex(random_bytes(4))),
            'id_guru' => (int)$media['id_guru'], 'materi_kelas' => serialize($classIds), 'id_mapel' => $mapelId,
            'kode_mapel' => $mapel->kode ?? ('MAPEL-' . $mapelId), 'judul_materi' => $title, 'isi_materi' => $html,
            'file' => json_encode([['src' => $media['file_path'], 'size' => (int)$media['file_size'], 'type' => pathinfo($media['file_path'], PATHINFO_EXTENSION), 'name' => basename($media['file_path'])]]),
            'link_file' => $file, 'tgl_mulai' => date('Y-m-d H:i:s'), 'created_on' => date('Y-m-d H:i:s'), 'updated_on' => date('Y-m-d H:i:s'),
            'status' => 1, 'youtube' => '', 'jenis' => $media['jenis_media'] === 'lkpd_docx' ? 2 : 1,
        ]);
        $materiId = (int)$this->ci->db->insert_id();
        $this->ci->db->where('id', (int)$media['id'])->update('ai_studio_media', ['terbit_ke_materi' => 1, 'id_materi_terkait' => $materiId]);
        return ['id_materi' => $materiId, 'materi_url' => base_url('kelasmateri/materi')];
    }

    public function bundle($user, int $id): array
    {
        $project = $this->auth->project($user, $id);
        $temp = tempnam(sys_get_temp_dir(), 'ai_bundle_') . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($temp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) throw new Ai_exception('Gagal membuat arsip proyek.', 500, 'EXPORT_FAILED');
        $zip->addFromString('00_Ringkasan.txt', "Proyek: {$project['judul_proyek']}\nMapel: {$project['nama_mapel']}\nFase: {$project['fase']}\nStatus: {$project['status_tahap']}\n");
        foreach ($this->ci->aistudio->getMediaByProyek($id) as $index => $media) {
            $absolute = $this->mediaAbsolute((string)$media->file_path);
            if (is_file($absolute)) $zip->addFile($absolute, sprintf('%02d_%s', $index + 1, basename($media->file_path)));
        }
        $zip->close();
        $bytes = (string)file_get_contents($temp);
        @unlink($temp);
        return ['bytes' => $bytes, 'filename' => 'Proyek_AI_' . $id . '.zip', 'mime' => 'application/zip'];
    }
}
