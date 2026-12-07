<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Kurikulum_authorization.php';
require_once __DIR__ . '/../libraries/Elearning_html_sanitizer.php';

/**
 * Api_v1_kurikulum — modular KURMA/KSP, teaching materials and curriculum governance.
 */
class Api_v1_kurikulum extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;
    protected $schemaChecked = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Kurikulum_model', 'kurikulum');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Kurikulum_authorization', null, 'kur_auth');
        $this->load->library('Elearning_html_sanitizer', null, 'html_sanitizer');
        $this->load->library('upload', null, 'upload');
        $this->requireFeature('wakamad', 'Kurikulum & Perangkat Ajar');
        $this->ensureSchema();
    }

    protected function periode(): array { return $this->kur_auth->period(); }
    protected function manager($user): bool { return $this->kur_auth->manager($user); }
    protected function requireView(): void { $this->requirePermission('kurikulum', 'view'); }
    protected function requireManage(): void { $this->requirePermission('kurikulum', 'manage'); }
    protected function requireTeach(): void { $this->requirePermission('kurikulum', 'teach'); }

    protected function periodRow(string $table, int $id, array $p, string $label)
    {
        if ($id <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID ' . strtolower($label) . ' tidak valid.');
        $row = $this->db->get_where($table, ['id' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
        if (!$row) $this->sendError(404, 'NOT_FOUND', $label . ' tidak ditemukan pada periode aktif.');
        return $row;
    }

    protected function ensureSchema(): void
    {
        if ($this->schemaChecked) return;
        $this->schemaChecked = true;
        $this->db->query("CREATE TABLE IF NOT EXISTS `kurikulum_mgmp_log` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_tp` INT NOT NULL,
            `id_smt` INT NOT NULL DEFAULT 1,
            `id_guru` INT NULL,
            `tanggal` DATE NOT NULL,
            `jenis` ENUM('mgmp_internal','kombel','iht_workshop','rakor_kurikulum') NOT NULL DEFAULT 'kombel',
            `topik` VARCHAR(255) NOT NULL,
            `pemateri` VARCHAR(120) NULL,
            `jumlah_peserta` INT NOT NULL DEFAULT 0,
            `notulen` TEXT NULL,
            `rencana_tindak_lanjut` TEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_mgmp_period` (`id_tp`,`id_smt`), KEY `idx_mgmp_guru` (`id_guru`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $column = $this->db->query("SHOW COLUMNS FROM `kurikulum_mgmp_log` LIKE 'id_guru'")->row();
        if (!$column) $this->db->query("ALTER TABLE `kurikulum_mgmp_log` ADD COLUMN `id_guru` INT NULL AFTER `id_smt`, ADD KEY `idx_mgmp_guru` (`id_guru`)");
    }

    protected function context($user): array
    {
        $p = $this->periode();
        $setting = $this->dashboard->getSetting();
        $dokumen = $this->kurikulum->getOrCreateDokumen($p['id_tp'], $p['id_smt'], $setting);
        $discovery = json_decode((string)$dokumen->discovery_json, true);
        if (!is_array($discovery)) $discovery = $this->kurikulum->getEmptyDiscoveryStructure();
        else $discovery = array_merge($this->kurikulum->getEmptyDiscoveryStructure(), $discovery);
        $stats = json_decode((string)$dokumen->stats_snapshot_json, true);
        if (!is_array($stats) || empty($stats)) $stats = $this->kurikulum->refreshAutoPullSnapshot((int)$dokumen->id, $p['id_tp'], $p['id_smt'], $setting);
        return [
            'period' => $p, 'setting' => $setting, 'dokumen' => $dokumen,
            'discovery' => $discovery, 'stats' => $stats,
            'can_manage' => $this->manager($user), 'guru_id' => $this->manager($user) ? 0 : $this->kur_auth->guruId($user),
        ];
    }

    protected function documentPayload(array $ctx): array
    {
        $doc = $ctx['dokumen'];
        return [
            'id' => (int)$doc->id, 'id_tp' => (int)$doc->id_tp, 'mode_naungan' => $doc->mode_naungan,
            'jenjang_label' => $doc->jenjang_label, 'judul' => $doc->judul_dokumen ?? 'KURMA / KSP',
            'judul_dokumen' => $doc->judul_dokumen, 'nomor_sk' => $doc->nomor_sk, 'status' => $doc->status,
            'catatan_reviu' => $doc->catatan_reviu, 'nama_kepala' => $doc->nama_kepala, 'nip_kepala' => $doc->nip_kepala,
            'nama_komite' => $doc->nama_komite, 'jabatan_pengesah' => $doc->jabatan_pengesah,
            'nama_pengesah' => $doc->nama_pengesah, 'nip_pengesah' => $doc->nip_pengesah,
            'tanggal_pengesahan' => $doc->tanggal_pengesahan, 'kota_pengesahan' => $doc->kota_pengesahan,
            'updated_at' => $doc->updated_at ?? null,
        ];
    }

    protected function bundle(array $ctx): array
    {
        $docId = (int)$ctx['dokumen']->id;
        return [
            'dokumen' => $ctx['dokumen'], 'discovery' => $ctx['discovery'], 'stats' => $ctx['stats'],
            'setting' => $ctx['setting'], 'tp' => $this->db->get_where('master_tp', ['id_tp' => $ctx['period']['id_tp']])->row(),
            'smt' => $this->db->get_where('master_smt', ['id_smt' => $ctx['period']['id_smt']])->row(),
            'babs' => $this->kurikulum->getBabList($docId), 'struktur_jp' => $this->kurikulum->getStrukturJp($docId),
            'kokurikuler' => $this->kurikulum->getKokurikulerList($docId), 'kalender' => $this->kurikulum->getKalenderList($docId),
            'evaluasi' => $this->kurikulum->getEvaluasiList($docId), 'is_kemenag' => $ctx['dokumen']->mode_naungan === 'kemenag',
        ];
    }

    protected function sendDocx(string $path, string $filename): void
    {
        if (!is_file($path)) $this->sendError(500, 'EXPORT_FAILED', 'Gagal menghasilkan file DOCX.');
        $this->output->set_status_header(200)
            ->set_content_type('application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->set_header('Content-Disposition: attachment; filename="' . $filename . '"')
            ->set_header('X-Content-Type-Options: nosniff')->set_header('Cache-Control: private, no-store')
            ->set_header('Content-Length: ' . filesize($path))->set_output(file_get_contents($path))->_display();
        @unlink($path);
        exit;
    }

    protected function docxFilename(string $prefix, string $name): string
    {
        return trim(preg_replace('/[^A-Za-z0-9_-]+/', '_', $prefix . '_' . $name), '_') . '.docx';
    }

    public function overview()
    {
        $user = $this->requireAuth(); $this->requireView();
        $ctx = $this->context($user); $p = $ctx['period']; $docId = (int)$ctx['dokumen']->id;
        $filters = [
            'status' => trim((string)$this->input->get('status', true)),
            'jenis' => trim((string)$this->input->get('jenis', true)),
            'id_guru' => (int)$this->input->get('id_guru'),
            'id_mapel' => (int)$this->input->get('id_mapel'),
            'fase' => trim((string)$this->input->get('fase', true)),
            'search' => trim((string)$this->input->get('search', true)),
        ];
        if (!$ctx['can_manage']) {
            if ($ctx['guru_id'] <= 0) $this->sendError(403, 'FORBIDDEN', 'Profil guru belum terhubung dengan akun ini.');
            $filters['id_guru'] = $ctx['guru_id'];
        }
        $items = $this->kurikulum->getPerangkatList($p['id_tp'], $p['id_smt'], $filters);
        $items = array_values(array_filter($items, static function ($row) use ($filters) {
            if ($filters['id_mapel'] && (int)$row->id_mapel !== $filters['id_mapel']) return false;
            if ($filters['fase'] && $row->fase !== $filters['fase']) return false;
            if ($filters['search'] !== '' && stripos((string)$row->judul . ' ' . (string)$row->nama_guru . ' ' . (string)$row->nama_mapel, $filters['search']) === false) return false;
            return true;
        }));
        $stats = ['total' => count($items), 'disahkan' => 0, 'diajukan' => 0, 'revisi' => 0, 'draft' => 0, 'dl_count' => 0, 'kbc_count' => 0];
        foreach ($items as $row) {
            if (isset($stats[$row->status_verifikasi])) $stats[$row->status_verifikasi]++;
            if (!empty($row->pendekatan_dl)) $stats['dl_count']++;
            if (!empty($row->insersi_kbc)) $stats['kbc_count']++;
        }
        $this->sendSuccess([
            'period' => $p, 'dokumen' => $this->documentPayload($ctx), 'discovery' => $ctx['discovery'], 'stats' => $ctx['stats'],
            'progress' => $this->kurikulum->getProgressSummary($docId, $ctx['discovery']),
            'babs' => $this->kurikulum->getBabList($docId),
            'proker_stats' => $ctx['can_manage'] ? $this->kurikulum->getProkerStats($p['id_tp']) : ['total' => 0, 'selesai' => 0, 'avg_persen' => 0],
            'proker_list' => $ctx['can_manage'] ? $this->kurikulum->getProkerList($p['id_tp']) : [],
            'perangkat_stats' => $stats, 'perangkat_list' => $items,
            'cp_bank_count' => count($this->kurikulum->getCpBankList()),
            'can_manage' => $ctx['can_manage'], 'can_teach' => true, 'guru_id' => $ctx['guru_id'], 'filters' => $filters,
        ], 'Data Kurikulum & Perangkat Ajar berhasil dimuat.');
    }

    public function options()
    {
        $this->requireTeach();
        $this->sendSuccess([
            'mapels' => $this->db->select('id_mapel, kode, nama_mapel')->where('status', 1)->order_by('nama_mapel')->get('master_mapel')->result(),
            'gurus' => $this->db->select('id_guru, nama_guru')->order_by('nama_guru')->get('master_guru')->result(),
        ], 'Opsi kurikulum berhasil dimuat.');
    }

    public function dokumen()
    {
        $user = $this->requireAuth(); $this->requireView(); $ctx = $this->context($user);
        $babs = $this->kurikulum->getBabList((int)$ctx['dokumen']->id);
        foreach ($babs as $bab) $bab->konten_html = $this->html_sanitizer->clean((string)$bab->konten_html);
        $this->sendSuccess([
            'dokumen' => $this->documentPayload($ctx), 'discovery' => $ctx['discovery'], 'stats' => $ctx['stats'],
            'discovery_template' => $this->kurikulum->getEmptyDiscoveryStructure(),
            'bab_template' => $this->kurikulum->getCanonicalBabTemplate($ctx['dokumen']->mode_naungan),
            'babs' => $babs,
            'other_docs' => $ctx['can_manage'] ? $this->kurikulum->getOtherDokumenList((int)$ctx['dokumen']->id) : [],
            'can_manage' => $ctx['can_manage'],
        ], 'Dokumen KURMA/KSP berhasil dimuat.');
    }

    public function discoverySave()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user);
        if (!$this->kurikulum->saveDiscovery((int)$ctx['dokumen']->id, $this->getJsonInput(), (int)$user->id)) $this->sendError(500, 'SAVE_FAILED', 'Discovery gagal disimpan.');
        $this->sendSuccess(['discovery' => $this->context($user)['discovery']], 'Discovery konteks lembaga berhasil disimpan.');
    }

    public function metaSave()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $in = $this->getJsonInput();
        if (!in_array($in['mode_naungan'] ?? '', ['kemenag', 'dinas'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Mode naungan tidak valid.');
        if (trim((string)($in['judul_dokumen'] ?? '')) === '') $this->sendError(422, 'VALIDATION_ERROR', 'Judul dokumen wajib diisi.');
        if (!empty($in['tanggal_pengesahan']) && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$in['tanggal_pengesahan'])) $this->sendError(422, 'VALIDATION_ERROR', 'Tanggal pengesahan tidak valid.');
        if (!$this->kurikulum->saveDokumenMeta((int)$ctx['dokumen']->id, $in, (int)$user->id)) $this->sendError(500, 'SAVE_FAILED', 'Metadata dokumen gagal disimpan.');
        $this->sendSuccess(['dokumen' => $this->documentPayload($this->context($user))], 'Metadata dokumen berhasil disimpan.');
    }

    public function statusSave()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $in = $this->getJsonInput();
        $status = (string)($in['status'] ?? '');
        if (!in_array($status, ['draft', 'reviu', 'disahkan'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Status dokumen tidak valid.');
        if (!$this->kurikulum->updateStatusWorkflow((int)$ctx['dokumen']->id, $status, (string)($in['catatan_reviu'] ?? ''), (int)$user->id)) $this->sendError(500, 'SAVE_FAILED', 'Status dokumen gagal diperbarui.');
        $this->sendSuccess(['dokumen' => $this->documentPayload($this->context($user))], 'Status dokumen kurikulum diperbarui.');
    }

    public function refreshStats()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user);
        $stats = $this->kurikulum->refreshAutoPullSnapshot((int)$ctx['dokumen']->id, $ctx['period']['id_tp'], $ctx['period']['id_smt'], $ctx['setting']);
        $this->sendSuccess(['stats' => $stats], 'Statistik kurikulum berhasil disegarkan.');
    }

    public function rollover()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $sourceId = (int)($this->getJsonInput()['source_dokumen_id'] ?? 0);
        if ($sourceId <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'Dokumen sumber wajib dipilih.');
        $result = $this->kurikulum->rolloverFromDokumen((int)$ctx['dokumen']->id, $sourceId, $ctx['period']['id_tp'], $ctx['period']['id_smt'], $ctx['setting'], (int)$user->id);
        if (empty($result['status'])) $this->sendError(422, 'ROLLOVER_FAILED', $result['message'] ?? 'Rollover gagal.');
        $this->sendSuccess($result, $result['message']);
    }

    public function exportDocx()
    {
        $user = $this->requireAuth(); $this->requireView(); $ctx = $this->context($user);
        $this->load->library('KurikulumDocxExporter', null, 'docx_exporter');
        try {
            $path = $this->docx_exporter->buildDocxFile($this->bundle($ctx));
            $prefix = $ctx['dokumen']->mode_naungan === 'kemenag' ? 'KURMA' : 'KSP';
            $this->sendDocx($path, $this->docxFilename($prefix, ($ctx['stats']['sekolah'] ?? 'Lembaga') . '_' . ($ctx['period']['tahun'] ?? '')));
        } catch (Exception $e) {
            $this->sendError(500, 'EXPORT_FAILED', $e->getMessage());
        }
    }

    public function bab()
    {
        $user = $this->requireAuth(); $this->requireView(); $ctx = $this->context($user); $id = (int)$this->input->get('id');
        $row = $id ? $this->kurikulum->getBabById((int)$ctx['dokumen']->id, $id) : null;
        if ($id && !$row) $this->sendError(404, 'NOT_FOUND', 'Sub-bab tidak ditemukan.');
        if ($row) $row->konten_html = $this->html_sanitizer->clean((string)$row->konten_html);
        $this->sendSuccess(['item' => $row, 'items' => $this->kurikulum->getBabList((int)$ctx['dokumen']->id), 'can_manage' => $ctx['can_manage']], 'Sub-bab berhasil dimuat.');
    }

    public function babSave()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $in = $this->getJsonInput();
        $docId = (int)$ctx['dokumen']->id; $id = (int)($in['id'] ?? 0); $kode = trim((string)($in['kode_subbab'] ?? '')); $judul = trim((string)($in['judul_subbab'] ?? ''));
        $bab = (int)($in['bab_utama'] ?? 1); $html = $this->html_sanitizer->clean((string)($in['konten_html'] ?? ''));
        if ($kode === '' || $judul === '' || $bab < 1 || $bab > 5) $this->sendError(422, 'VALIDATION_ERROR', 'Kode, judul, dan bab utama wajib valid.');
        if ($id > 0 && !$this->kurikulum->getBabById($docId, $id)) $this->sendError(404, 'NOT_FOUND', 'Sub-bab tidak ditemukan.');
        $duplicate = $this->db->where(['dokumen_id' => $docId, 'kode_subbab' => $kode]);
        if ($id > 0) $duplicate->where('id <>', $id);
        if ($duplicate->count_all_results('kurikulum_bab_narasi')) $this->sendError(409, 'DUPLICATE_CODE', 'Kode sub-bab sudah digunakan.');
        $payload = [
            'bab_utama' => $bab, 'kode_subbab' => mb_substr($kode, 0, 30), 'judul_subbab' => mb_substr($judul, 0, 200),
            'urutan' => max(1, (int)($in['urutan'] ?? 99)), 'konten_html' => $html,
            'sumber_penulisan' => trim(strip_tags($html)) === '' ? 'kosong' : (($in['sumber_penulisan'] ?? 'manual') === 'ai_assisted' ? 'ai_assisted' : 'manual'),
            'updated_by' => (int)$user->id,
        ];
        if ($id > 0) $this->db->where(['dokumen_id' => $docId, 'id' => $id])->update('kurikulum_bab_narasi', $payload);
        else { $payload['dokumen_id'] = $docId; $this->db->insert('kurikulum_bab_narasi', $payload); $id = (int)$this->db->insert_id(); }
        $this->sendSuccess(['id' => $id, 'konten_html' => $html], 'Narasi sub-bab berhasil disimpan.', [], $id > 0 && empty($in['id']) ? 201 : 200);
    }

    public function babDelete()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $id = (int)($this->getJsonInput()['id'] ?? 0);
        if (!$this->kurikulum->getBabById((int)$ctx['dokumen']->id, $id)) $this->sendError(404, 'NOT_FOUND', 'Sub-bab tidak ditemukan.');
        $this->db->where(['dokumen_id' => (int)$ctx['dokumen']->id, 'id' => $id])->delete('kurikulum_bab_narasi');
        $this->sendSuccess(['id' => $id], 'Sub-bab berhasil dihapus.');
    }

    public function babGenerateAi()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $id = (int)($this->getJsonInput()['id'] ?? 0);
        $bab = $this->kurikulum->getBabById((int)$ctx['dokumen']->id, $id);
        if (!$bab) $this->sendError(404, 'NOT_FOUND', 'Sub-bab tidak ditemukan.');
        $this->kurikulum->ensureKurikulumKnowledgeAndSkills();
        $result = $this->kurikulum->generateBabWithAi($ctx['dokumen'], $bab, $ctx['discovery'], $ctx['stats'], (string)($this->getJsonInput()['extra_instruction'] ?? ''));
        if (empty($result['status'])) $this->sendError(422, 'AI_GENERATION_FAILED', $result['message'] ?? 'AI gagal menghasilkan narasi.');
        $result['html'] = $this->html_sanitizer->clean((string)$result['html']);
        $this->sendSuccess($result, 'Draf narasi AI berhasil dibuat.');
    }

    public function struktur()
    {
        $user = $this->requireAuth(); $this->requireView(); $ctx = $this->context($user);
        $this->sendSuccess(['items' => $this->kurikulum->getStrukturJp((int)$ctx['dokumen']->id), 'can_manage' => $ctx['can_manage']], 'Struktur JP berhasil dimuat.');
    }

    public function strukturSave()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $rows = (array)($this->getJsonInput()['rows'] ?? []);
        if (!$rows) $this->sendError(422, 'VALIDATION_ERROR', 'Data struktur JP kosong.');
        if (!$this->kurikulum->saveStrukturJpBatch((int)$ctx['dokumen']->id, $rows)) $this->sendError(500, 'SAVE_FAILED', 'Struktur JP gagal disimpan.');
        $this->sendSuccess(['items' => $this->kurikulum->getStrukturJp((int)$ctx['dokumen']->id)], 'Struktur JP berhasil disimpan.');
    }

    public function strukturAdd()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $in = $this->getJsonInput();
        if (!empty($in['id_mapel']) && !$this->db->where('id_mapel', (int)$in['id_mapel'])->count_all_results('master_mapel')) $this->sendError(422, 'VALIDATION_ERROR', 'Mapel master tidak ditemukan.');
        if (!$this->kurikulum->addStrukturJpRow((int)$ctx['dokumen']->id, $in)) $this->sendError(422, 'VALIDATION_ERROR', 'Data mapel tidak valid.');
        $this->sendSuccess(['items' => $this->kurikulum->getStrukturJp((int)$ctx['dokumen']->id)], 'Mapel ditambahkan ke struktur JP.', [], 201);
    }

    public function strukturDelete()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $id = (int)($this->getJsonInput()['id'] ?? 0);
        if (!$this->kurikulum->deleteStrukturJpRow((int)$ctx['dokumen']->id, $id)) $this->sendError(404, 'NOT_FOUND', 'Baris struktur tidak ditemukan.');
        $this->sendSuccess(['id' => $id], 'Baris struktur JP dihapus.');
    }

    public function strukturSync()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user);
        $result = $this->kurikulum->syncStrukturJpToJadwal((int)$ctx['dokumen']->id, $ctx['period']['id_tp'], $ctx['period']['id_smt']);
        if (empty($result['status'])) $this->sendError(500, 'SYNC_FAILED', 'Sinkronisasi JP gagal.');
        $this->sendSuccess($result, 'Struktur JP disinkronkan ke generator jadwal.');
    }

    public function kokurikuler()
    {
        $user = $this->requireAuth(); $this->requireView(); $ctx = $this->context($user);
        $this->sendSuccess(['items' => $this->kurikulum->getKokurikulerList((int)$ctx['dokumen']->id), 'can_manage' => $ctx['can_manage']], 'Kokurikuler berhasil dimuat.');
    }

    public function kokurikulerSave()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0);
        foreach (['bentuk_kegiatan', 'asesmen_ringkas'] as $field) $in[$field] = $this->html_sanitizer->clean((string)($in[$field] ?? ''));
        if (!$this->kurikulum->saveKokurikuler((int)$ctx['dokumen']->id, $in, $id ?: null)) $this->sendError(422, 'VALIDATION_ERROR', 'Data kokurikuler tidak valid.');
        $this->sendSuccess(['id' => $id ?: (int)$this->db->insert_id(), 'items' => $this->kurikulum->getKokurikulerList((int)$ctx['dokumen']->id)], 'Kokurikuler berhasil disimpan.', [], $id ? 200 : 201);
    }

    public function kokurikulerDelete()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $id = (int)($this->getJsonInput()['id'] ?? 0);
        if (!$this->kurikulum->deleteKokurikuler((int)$ctx['dokumen']->id, $id)) $this->sendError(404, 'NOT_FOUND', 'Program kokurikuler tidak ditemukan.');
        $this->sendSuccess(['id' => $id], 'Program kokurikuler dihapus.');
    }

    public function kalender()
    {
        $user = $this->requireAuth(); $this->requireView(); $ctx = $this->context($user);
        $this->sendSuccess(['items' => $this->kurikulum->getKalenderList((int)$ctx['dokumen']->id), 'can_manage' => $ctx['can_manage']], 'Kalender pendidikan berhasil dimuat.');
    }

    public function kalenderSave()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['tanggal_mulai'] ?? ''))) $this->sendError(422, 'VALIDATION_ERROR', 'Tanggal mulai tidak valid.');
        if (!empty($in['tanggal_selesai']) && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$in['tanggal_selesai']) || $in['tanggal_selesai'] < $in['tanggal_mulai'])) $this->sendError(422, 'VALIDATION_ERROR', 'Tanggal selesai tidak valid.');
        if (!$this->kurikulum->saveKalender((int)$ctx['dokumen']->id, $in, $id ?: null)) $this->sendError(422, 'VALIDATION_ERROR', 'Data kalender tidak valid.');
        $this->sendSuccess(['id' => $id ?: (int)$this->db->insert_id(), 'items' => $this->kurikulum->getKalenderList((int)$ctx['dokumen']->id)], 'Agenda kalender berhasil disimpan.', [], $id ? 200 : 201);
    }

    public function kalenderDelete()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $id = (int)($this->getJsonInput()['id'] ?? 0);
        if (!$this->kurikulum->deleteKalender((int)$ctx['dokumen']->id, $id)) $this->sendError(404, 'NOT_FOUND', 'Agenda tidak ditemukan.');
        $this->sendSuccess(['id' => $id], 'Agenda kalender dihapus.');
    }

    public function evaluasi()
    {
        $user = $this->requireAuth(); $this->requireView(); $ctx = $this->context($user);
        $this->sendSuccess(['items' => $this->kurikulum->getEvaluasiList((int)$ctx['dokumen']->id), 'can_manage' => $ctx['can_manage']], 'Evaluasi KSP berhasil dimuat.');
    }

    public function evaluasiSave()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0); $docId = (int)$ctx['dokumen']->id; $isNew = $id <= 0;
        if (trim((string)($in['uraian_evaluasi'] ?? '')) === '') $this->sendError(422, 'VALIDATION_ERROR', 'Uraian evaluasi wajib diisi.');
        if (!in_array($in['jenis_tindakan'] ?? 'disempurnakan', ['dipertahankan', 'disempurnakan', 'ditambahkan', 'dihapus'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Jenis tindakan evaluasi tidak valid.');
        if ($id > 0) {
            if (!$this->db->where(['dokumen_id' => $docId, 'id' => $id])->count_all_results('kurikulum_evaluasi_rapat')) $this->sendError(404, 'NOT_FOUND', 'Evaluasi tidak ditemukan.');
            $this->db->where('id', $id)->update('kurikulum_evaluasi_rapat', [
                'tanggal_rapat' => $in['tanggal_rapat'] ?? date('Y-m-d'), 'pimpinan_rapat' => $in['pimpinan_rapat'] ?? '',
                'komponen_terdampak' => $in['komponen_terdampak'] ?? 'Umum', 'jenis_tindakan' => $in['jenis_tindakan'] ?? 'disempurnakan',
                'uraian_evaluasi' => $in['uraian_evaluasi'], 'tindak_lanjut' => $in['tindak_lanjut'] ?? '',
            ]);
        } else {
            if (!$this->kurikulum->saveEvaluasi($docId, $in, (int)$user->id)) $this->sendError(500, 'SAVE_FAILED', 'Evaluasi gagal disimpan.');
            $id = (int)$this->db->insert_id();
        }
        $this->sendSuccess(['id' => $id, 'items' => $this->kurikulum->getEvaluasiList($docId)], 'Evaluasi KSP berhasil disimpan.', [], $isNew ? 201 : 200);
    }

    public function evaluasiDelete()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $ctx = $this->context($user); $id = (int)($this->getJsonInput()['id'] ?? 0);
        if (!$this->kurikulum->deleteEvaluasi((int)$ctx['dokumen']->id, $id)) $this->sendError(404, 'NOT_FOUND', 'Evaluasi tidak ditemukan.');
        $this->sendSuccess(['id' => $id], 'Evaluasi KSP dihapus.');
    }

    public function cpBank()
    {
        $this->requireView();
        $items = $this->kurikulum->getCpBankList(trim((string)$this->input->get('sumber', true)) ?: null, (int)$this->input->get('id_mapel') ?: null, trim((string)$this->input->get('fase', true)) ?: null);
        $search = trim((string)$this->input->get('search', true));
        if ($search !== '') $items = array_values(array_filter($items, static function ($row) use ($search) { return stripos((string)$row->elemen . ' ' . (string)$row->narasi_cp . ' ' . (string)$row->kode_cp . ' ' . (string)$row->nama_mapel, $search) !== false; }));
        $this->sendSuccess(['items' => $items, 'can_manage' => $this->manager($this->requireAuth())], 'Bank CP berhasil dimuat.');
    }

    public function cpBankSave()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0);
        if (trim((string)($in['elemen'] ?? '')) === '' || trim((string)($in['narasi_cp'] ?? '')) === '') $this->sendError(422, 'VALIDATION_ERROR', 'Elemen dan narasi CP wajib diisi.');
        if (!$this->db->where('id_mapel', (int)($in['id_mapel'] ?? 0))->count_all_results('master_mapel')) $this->sendError(422, 'VALIDATION_ERROR', 'Mapel tidak valid.');
        $newId = $this->kurikulum->saveCpBank($in);
        if ($newId <= 0) $this->sendError(500, 'SAVE_FAILED', 'Bank CP gagal disimpan.');
        $this->sendSuccess(['id' => $newId], 'Bank CP berhasil disimpan.', [], $id ? 200 : 201);
    }

    public function cpBankDelete()
    {
        $this->requirePostPermission('kurikulum', 'manage'); $id = (int)($this->getJsonInput()['id'] ?? 0);
        if (!$this->kurikulum->deleteCpBank($id)) $this->sendError(404, 'NOT_FOUND', 'CP tidak ditemukan.');
        $this->sendSuccess(['id' => $id], 'Bank CP dihapus.');
    }

    /** Pipeline Step: Derive a real rm_tp (Tujuan Pembelajaran) row from a Bank CP entry so it flows into Perangkat, CBT, and Rapor. */
    public function cpBankToTp()
    {
        $user = $this->requireAuth();
        $this->requireTeach();
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        $in = $this->getJsonInput();
        $cpId = (int)($in['cp_id'] ?? 0);
        $cp = $cpId > 0 ? $this->db->get_where('kurikulum_cp_bank', ['id' => $cpId])->row() : null;
        if (!$cp) $this->sendError(404, 'NOT_FOUND', 'CP tidak ditemukan.');
        if ((int)$cp->id_mapel <= 0) $this->sendError(422, 'UNLINKED_MAPEL', 'CP belum terhubung ke mata pelajaran.');
        $p = $this->periode();
        $faseTingkat = ['A' => '1', 'B' => '3', 'C' => '5', 'D' => '7', 'E' => '10', 'F' => '11'];
        $tingkat = trim((string)($in['tingkat'] ?? '')) ?: ($faseTingkat[(string)$cp->fase] ?? '10');
        $kodeTp = 'TP-' . ($cp->kode_cp ?: ('CP' . $cp->id));
        $existing = $this->db->get_where('rm_tp', ['id_tp' => (int)$p['id_tp'], 'id_smt' => (int)$p['id_smt'], 'id_mapel' => (int)$cp->id_mapel, 'kode_tp' => $kodeTp])->row();
        if ($existing) {
            $this->sendSuccess(['id' => (int)$existing->id, 'kode_tp' => $kodeTp, 'already_exists' => true], 'TP dari CP ini sudah tersedia di pipeline (Perangkat, CBT & Rapor).');
            return;
        }
        $kkm = 75;
        if ($this->db->table_exists('rapor_admin_setting')) {
            $kkmRow = $this->db->select('kkm_tunggal')->where(['id_tp' => (int)$p['id_tp'], 'id_smt' => (int)$p['id_smt']])->get('rapor_admin_setting')->row();
            if ($kkmRow && (int)($kkmRow->kkm_tunggal ?? 0) > 0) $kkm = (int)$kkmRow->kkm_tunggal;
        }
        $nextUrut = (int)$this->db->where(['id_tp' => (int)$p['id_tp'], 'id_smt' => (int)$p['id_smt'], 'id_mapel' => (int)$cp->id_mapel])->count_all_results('rm_tp') + 1;
        $this->db->insert('rm_tp', [
            'id_tp' => (int)$p['id_tp'], 'id_smt' => (int)$p['id_smt'], 'id_mapel' => (int)$cp->id_mapel,
            'tingkat' => $tingkat, 'fase' => (string)$cp->fase, 'kode_tp' => mb_substr($kodeTp, 0, 30),
            'deskripsi_tp' => '[' . $cp->elemen . '] ' . trim((string)$cp->narasi_cp),
            'kktp_nilai' => $kkm, 'kktp_deskripsi' => 'Tuntas sesuai KKTP mapel', 'urutan' => $nextUrut,
            'created_by' => (int)$user->id, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->sendSuccess(['id' => (int)$this->db->insert_id(), 'kode_tp' => $kodeTp], 'CP berhasil diturunkan menjadi TP (rm_tp) — siap dipakai di Perangkat Ajar, CBT & Rapor.', [], 201);
    }

    /** List rm_tp for a specific subject & phase so Perangkat Ajar editor can insert real TPs from the pipeline. */
    public function tpList()
    {
        $this->requireView();
        $p = $this->periode();
        $idMapel = (int)$this->input->get('id_mapel');
        $fase = trim((string)$this->input->get('fase', true));
        $this->db->from('rm_tp')->where(['id_tp' => (int)$p['id_tp'], 'id_smt' => (int)$p['id_smt']]);
        if ($idMapel > 0) $this->db->where('id_mapel', $idMapel);
        if (in_array($fase, ['A', 'B', 'C', 'D', 'E', 'F'], true)) $this->db->where('fase', $fase);
        $items = $this->db->order_by('urutan', 'ASC')->order_by('id', 'ASC')->limit(100)->get()->result();
        $this->sendSuccess(['items' => $items]);
    }

    protected function perangkatRow(int $id, array $p)
    {
        return $this->db->select('pa.*, g.nama_guru, mm.nama_mapel, mm.kode as kode_mapel, u.first_name as verifier_name')
            ->from('kurikulum_perangkat_ajar pa')->join('master_guru g', 'g.id_guru = pa.id_guru', 'left')
            ->join('master_mapel mm', 'mm.id_mapel = pa.id_mapel', 'left')->join('users u', 'u.id = pa.verified_by', 'left')
            ->where(['pa.id' => $id, 'pa.id_tp' => $p['id_tp'], 'pa.id_smt' => $p['id_smt']])->get()->row();
    }

    public function perangkat()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $p = $this->periode(); $manage = $this->manager($user); $guruId = $manage ? 0 : $this->kur_auth->guruId($user);
        if (!$manage && $guruId <= 0) $this->sendError(403, 'FORBIDDEN', 'Profil guru belum terhubung dengan akun ini.');
        $filters = ['status' => trim((string)$this->input->get('status', true)), 'jenis' => trim((string)$this->input->get('jenis', true)), 'id_guru' => $manage ? (int)$this->input->get('id_guru') : $guruId];
        $items = $this->kurikulum->getPerangkatList($p['id_tp'], $p['id_smt'], $filters);
        $mapelId = (int)$this->input->get('id_mapel'); $fase = trim((string)$this->input->get('fase', true)); $search = trim((string)$this->input->get('search', true));
        if ($mapelId || $fase !== '' || $search !== '') $items = array_values(array_filter($items, static function ($row) use ($mapelId, $fase, $search) {
            return (!$mapelId || (int)$row->id_mapel === $mapelId) && ($fase === '' || $row->fase === $fase) && ($search === '' || stripos((string)$row->judul . ' ' . (string)$row->nama_guru . ' ' . (string)$row->nama_mapel, $search) !== false);
        }));
        $pag = $this->paginationParams(); $total = count($items); $items = array_slice($items, $pag['offset'], $pag['per_page']);
        $this->sendSuccess(['items' => $items, 'can_manage' => $manage, 'guru_id' => $guruId], 'Perangkat ajar berhasil dimuat.', $this->paginationMeta($pag, $total));
    }

    public function perangkatDetail()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $p = $this->periode(); $id = (int)$this->input->get('id');
        $row = $this->perangkatRow($id, $p);
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Perangkat ajar tidak ditemukan.');
        if (!$this->kur_auth->ownsPerangkat($user, $row)) $this->sendError(403, 'FORBIDDEN', 'Perangkat ajar ini bukan milik Anda.');
        $row->ringkasan = $this->html_sanitizer->clean((string)$row->ringkasan);
        $this->sendSuccess($row, 'Detail perangkat ajar berhasil dimuat.');
    }

    protected function uploadPerangkat(): ?string
    {
        if (empty($_FILES['berkas']) || (int)$_FILES['berkas']['error'] !== UPLOAD_ERR_OK) return null;
        $file = $_FILES['berkas'];
        if ((int)$file['size'] > 10 * 1024 * 1024) $this->sendError(422, 'VALIDATION_ERROR', 'Ukuran berkas maksimal 10 MB.');
        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
        if (!in_array($extension, $allowed, true)) $this->sendError(422, 'VALIDATION_ERROR', 'Ekstensi berkas tidak diizinkan.');
        $dir = 'uploads/kurikulum/perangkat';
        if (!is_dir(FCPATH . $dir) && !@mkdir(FCPATH . $dir, 0775, true)) $this->sendError(500, 'UPLOAD_FAILED', 'Folder perangkat ajar tidak dapat dibuat.');
        $this->upload->initialize(['upload_path' => FCPATH . $dir, 'allowed_types' => implode('|', $allowed), 'max_size' => 10240, 'encrypt_name' => true, 'file_ext_tolower' => true]);
        if (!$this->upload->do_upload('berkas')) $this->sendError(422, 'UPLOAD_FAILED', trim(strip_tags($this->upload->display_errors())));
        $data = $this->upload->data();
        return $dir . '/' . $data['file_name'];
    }

    protected function removePerangkatFile(?string $path): void
    {
        $prefix = 'uploads/kurikulum/perangkat/';
        if (!$path || strncmp($path, $prefix, strlen($prefix)) !== 0 || strpos($path, '..') !== false) return;
        $full = FCPATH . $path; if (is_file($full)) @unlink($full);
    }

    public function perangkatSave()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePostPermission('kurikulum', 'teach');
        $in = $this->getJsonInput(); $p = $this->periode(); $id = (int)($in['id'] ?? 0); $existing = $id > 0 ? $this->perangkatRow($id, $p) : null;
        if ($id > 0 && !$existing) $this->sendError(404, 'NOT_FOUND', 'Perangkat ajar tidak ditemukan.');
        if ($existing && !$this->kur_auth->ownsPerangkat($user, $existing)) $this->sendError(403, 'FORBIDDEN', 'Perangkat ajar ini bukan milik Anda.');
        $judul = trim((string)($in['judul'] ?? '')); $mapelId = (int)($in['id_mapel'] ?? 0); $manage = $this->manager($user);
        if ($judul === '') $this->sendError(422, 'VALIDATION_ERROR', 'Judul perangkat ajar wajib diisi.');
        if (!$this->db->where('id_mapel', $mapelId)->count_all_results('master_mapel')) $this->sendError(422, 'VALIDATION_ERROR', 'Mapel tidak valid.');
        $guruId = $manage ? (int)($in['id_guru'] ?? 0) : $this->kur_auth->guruId($user);
        if ($guruId <= 0 || !$this->db->where('id_guru', $guruId)->count_all_results('master_guru')) $this->sendError(422, 'VALIDATION_ERROR', 'Guru pengampu tidak valid.');
        $requestedStatus = (string)($in['status_verifikasi'] ?? ($existing->status_verifikasi ?? 'diajukan'));
        if (!in_array($requestedStatus, ['draft', 'diajukan', 'revisi', 'disahkan'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Status verifikasi tidak valid.');
        if ($existing && $existing->status_verifikasi === 'disahkan') $requestedStatus = 'diajukan';
        if (!$manage && in_array($requestedStatus, ['revisi', 'disahkan'], true)) $this->sendError(403, 'FORBIDDEN', 'Guru tidak dapat menyahkan atau meminta status revisi verifikator.');
        if (in_array($requestedStatus, ['revisi', 'disahkan'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Gunakan endpoint verifikasi untuk status revisi atau disahkan.');
        
        // Phase 2 HIGH: Validate PROTA/PROSEM → ATP consistency
        $jenis = in_array($in['jenis'] ?? '', ['atp', 'prota', 'promes', 'modul_ajar', 'kktp'], true) ? $in['jenis'] : 'modul_ajar';
        $tingkat = mb_substr(trim((string)($in['tingkat'] ?? 'X')), 0, 10);
        $idAtpRujukan = !empty($in['id_atp_rujukan']) ? (int)$in['id_atp_rujukan'] : null;
        
        if (in_array($jenis, ['prota', 'promes'])) {
            $this->load->library('Kurikulum_service');
            $validation = $this->kurikulum_service->validatePerangkatAjarConsistency(
                $jenis, $mapelId, $tingkat, $idAtpRujukan, $p['id_tp']
            );
            if (!$validation['valid']) {
                $this->sendError(422, 'ATP_CONSISTENCY_ERROR', $validation['error']);
            }
        }
        
        $file = $this->uploadPerangkat();
        $data = [
            'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_guru' => $guruId, 'id_mapel' => $mapelId,
            'fase' => in_array($in['fase'] ?? '', ['E', 'F'], true) ? $in['fase'] : 'E',
            'tingkat' => $tingkat,
            'jenis' => $jenis,
            'judul' => mb_substr($judul, 0, 255), 'ringkasan' => $this->html_sanitizer->clean((string)($in['ringkasan'] ?? '')),
            'pendekatan_dl' => !empty($in['pendekatan_dl']) ? 1 : 0, 'insersi_kbc' => !empty($in['insersi_kbc']) ? 1 : 0,
            'status_verifikasi' => $requestedStatus,
            'id_atp_rujukan' => $idAtpRujukan, // Phase 2 HIGH: Store ATP reference
        ];
        if ($file) $data['file_path'] = $file;
        $newId = $this->kurikulum->savePerangkat(array_merge($data, ['id' => $id]));
        if ($newId <= 0) { if ($file) @unlink(FCPATH . $file); $this->sendError(500, 'SAVE_FAILED', 'Perangkat ajar gagal disimpan.'); }
        if ($file && $existing) $this->removePerangkatFile($existing->file_path);
        $this->sendSuccess(['id' => $newId], 'Perangkat ajar berhasil disimpan.', [], $existing ? 200 : 201);
    }

    public function perangkatSubmit()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePostPermission('kurikulum', 'teach'); $p = $this->periode();
        $id = (int)($this->getJsonInput()['id'] ?? 0); $row = $this->perangkatRow($id, $p);
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Perangkat ajar tidak ditemukan.');
        if (!$this->kur_auth->ownsPerangkat($user, $row)) $this->sendError(403, 'FORBIDDEN', 'Perangkat ajar ini bukan milik Anda.');
        $this->db->where('id', $id)->update('kurikulum_perangkat_ajar', ['status_verifikasi' => 'diajukan']);
        $this->sendSuccess(['id' => $id, 'status_verifikasi' => 'diajukan'], 'Perangkat ajar diajukan untuk verifikasi.');
    }

    public function verifyPerangkat()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0); $status = (string)($in['status_verifikasi'] ?? '');
        if (!in_array($status, ['diajukan', 'revisi', 'disahkan'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Status verifikasi tidak valid.');
        if (!$this->db->where('id', $id)->count_all_results('kurikulum_perangkat_ajar')) $this->sendError(404, 'NOT_FOUND', 'Perangkat ajar tidak ditemukan.');
        if (!$this->kurikulum->verifyPerangkat($id, $status, (string)($in['catatan_wakamad'] ?? ''), (int)$user->id)) $this->sendError(500, 'SAVE_FAILED', 'Verifikasi gagal disimpan.');
        $this->sendSuccess(['id' => $id, 'status_verifikasi' => $status], 'Status verifikasi perangkat ajar diperbarui.');
    }

    public function perangkatDelete()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePostPermission('kurikulum', 'teach'); $p = $this->periode(); $id = (int)($this->getJsonInput()['id'] ?? 0);
        $row = $this->perangkatRow($id, $p);
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Perangkat ajar tidak ditemukan.');
        if (!$this->kur_auth->ownsPerangkat($user, $row)) $this->sendError(403, 'FORBIDDEN', 'Perangkat ajar ini bukan milik Anda.');
        $this->kurikulum->deletePerangkat($id); $this->removePerangkatFile($row->file_path);
        $this->sendSuccess(['id' => $id], 'Perangkat ajar dihapus.');
    }

    public function perangkatFile()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $p = $this->periode(); $id = (int)$this->input->get('id'); $row = $this->perangkatRow($id, $p);
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Perangkat ajar tidak ditemukan.');
        if (!$this->kur_auth->ownsPerangkat($user, $row)) $this->sendError(403, 'FORBIDDEN', 'Berkas ini bukan milik Anda.');
        $path = (string)$row->file_path; $prefix = 'uploads/kurikulum/perangkat/';
        if (!$path || strncmp($path, $prefix, strlen($prefix)) !== 0 || strpos($path, '..') !== false || !is_file(FCPATH . $path)) $this->sendError(404, 'NOT_FOUND', 'Berkas tidak ditemukan.');
        $mime = function_exists('finfo_open') ? (new finfo(FILEINFO_MIME_TYPE))->file(FCPATH . $path) : 'application/octet-stream';
        $this->output->set_status_header(200)->set_content_type(is_string($mime) && $mime ? $mime : 'application/octet-stream')
            ->set_header('Content-Disposition: attachment; filename="' . basename($path) . '"')->set_header('X-Content-Type-Options: nosniff')
            ->set_header('Cache-Control: private, no-store')->set_output(file_get_contents(FCPATH . $path))->_display(); exit;
    }

    public function perangkatExportDocx()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $p = $this->periode(); $id = (int)$this->input->get('id'); $row = $this->perangkatRow($id, $p);
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Perangkat ajar tidak ditemukan.');
        if (!$this->kur_auth->ownsPerangkat($user, $row)) $this->sendError(403, 'FORBIDDEN', 'Perangkat ajar ini bukan milik Anda.');
        $this->load->library('KurikulumDocxExporter', null, 'docx_exporter');
        try {
            $setting = $this->dashboard->getSetting();
            $path = $this->docx_exporter->buildPerangkatDocxFile((array)$row, ['sekolah' => $setting->sekolah ?? '', 'tahun' => $p['tahun'], 'nama_guru' => $row->nama_guru, 'nama_mapel' => $row->nama_mapel]);
            $this->sendDocx($path, $this->docxFilename('Perangkat_Ajar', $row->judul));
        } catch (Exception $e) { $this->sendError(500, 'EXPORT_FAILED', $e->getMessage()); }
    }

    public function proker()
    {
        $this->requireManage(); $p = $this->periode();
        $this->sendSuccess(['items' => $this->kurikulum->getProkerList($p['id_tp'], trim((string)$this->input->get('siklus', true)) ?: null), 'stats' => $this->kurikulum->getProkerStats($p['id_tp'])], 'Program kerja kurikulum berhasil dimuat.');
    }

    public function prokerSave()
    {
        $user = $this->requirePostPermission('kurikulum', 'manage'); $p = $this->periode(); $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0);
        if ($id > 0) $this->periodRow('kurikulum_proker', $id, $p, 'Program kerja');
        if (trim((string)($in['nama_program'] ?? '')) === '') $this->sendError(422, 'VALIDATION_ERROR', 'Nama program wajib diisi.');
        $newId = $this->kurikulum->saveProker(array_merge($in, ['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']]));
        $this->sendSuccess(['id' => $newId], 'Program kerja berhasil disimpan.', [], $id ? 200 : 201);
    }

    public function prokerDelete()
    {
        $this->requirePostPermission('kurikulum', 'manage'); $p = $this->periode(); $id = (int)($this->getJsonInput()['id'] ?? 0); $this->periodRow('kurikulum_proker', $id, $p, 'Program kerja');
        $this->kurikulum->deleteProker($id); $this->sendSuccess(['id' => $id], 'Program kerja dihapus.');
    }

    public function bebanKerja()
    {
        $this->requireManage(); $p = $this->periode();
        $this->sendSuccess(['items' => $this->kurikulum->getBebanKerjaSummary($p['id_tp'], $p['id_smt'])], 'Beban kerja guru berhasil dimuat.');
    }

    public function supervisi()
    {
        $this->requireManage(); $p = $this->periode();
        $this->sendSuccess(['items' => $this->kurikulum->getSupervisiList($p['id_tp'], $p['id_smt'], trim((string)$this->input->get('status', true)) ?: null), 'stats' => $this->kurikulum->getSupervisiStats($p['id_tp'], $p['id_smt'])], 'Supervisi akademik berhasil dimuat.');
    }

    public function supervisiPrint()
    {
        $this->requireManage(); $p = $this->periode();
        $id = (int)$this->input->get('id');
        $this->periodRow('kurikulum_supervisi', $id, $p, 'Supervisi');
        $items = $this->kurikulum->getSupervisiList($p['id_tp'], $p['id_smt']);
        foreach ($items as $item) {
            if ((int)$item->id === $id) {
                $this->sendSuccess(['item' => $item], 'Data cetak supervisi berhasil dimuat.');
            }
        }
        $this->sendError(404, 'NOT_FOUND', 'Data supervisi tidak ditemukan pada periode aktif.');
    }

    public function supervisiSave()
    {
        $this->requirePostPermission('kurikulum', 'manage'); $p = $this->periode(); $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0);
        if ($id > 0) $this->periodRow('kurikulum_supervisi', $id, $p, 'Supervisi');
        if ((int)($in['id_guru'] ?? 0) <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'Guru yang disupervisi wajib dipilih.');
        if (!$this->db->where('id_guru', (int)$in['id_guru'])->count_all_results('master_guru')) $this->sendError(422, 'VALIDATION_ERROR', 'Guru yang disupervisi tidak ditemukan.');
        $newId = $this->kurikulum->saveSupervisi(array_merge($in, ['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']]));
        $this->sendSuccess(['id' => $newId], 'Supervisi akademik berhasil disimpan.', [], $id ? 200 : 201);
    }

    public function supervisiDelete()
    {
        $this->requirePostPermission('kurikulum', 'manage'); $p = $this->periode(); $id = (int)($this->getJsonInput()['id'] ?? 0); $this->periodRow('kurikulum_supervisi', $id, $p, 'Supervisi');
        $this->kurikulum->deleteSupervisi($id); $this->sendSuccess(['id' => $id], 'Supervisi dihapus.');
    }

    protected function mgmpRow(int $id, array $p)
    {
        return $this->db->from('kurikulum_mgmp_log')->where(['id' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->get()->row();
    }

    public function mgmp()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $p = $this->periode(); $manage = $this->manager($user); $guruId = $manage ? 0 : $this->kur_auth->guruId($user);
        if (!$manage && $guruId <= 0) $this->sendError(403, 'FORBIDDEN', 'Profil guru belum terhubung dengan akun ini.');
        $items = $this->kurikulum->getMgmpLogList($p['id_tp'], $p['id_smt']);
        if (!$manage) $items = array_values(array_filter($items, static function ($row) use ($guruId) { return (int)($row->id_guru ?? 0) === $guruId; }));
        $this->sendSuccess(['items' => $items, 'can_manage' => $manage, 'guru_id' => $guruId], 'Log MGMP/Kombel berhasil dimuat.');
    }

    public function mgmpSave()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePostPermission('kurikulum', 'teach'); $p = $this->periode(); $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0);
        $existing = $id > 0 ? $this->mgmpRow($id, $p) : null;
        if ($id > 0 && !$existing) $this->sendError(404, 'NOT_FOUND', 'Log MGMP tidak ditemukan.');
        if ($existing && !$this->kur_auth->ownsMgmp($user, $existing)) $this->sendError(403, 'FORBIDDEN', 'Log MGMP ini bukan milik Anda.');
        if (trim((string)($in['topik'] ?? '')) === '') $this->sendError(422, 'VALIDATION_ERROR', 'Topik kegiatan wajib diisi.');
        $in['id_tp'] = $p['id_tp']; $in['id_smt'] = $p['id_smt'];
        $in['id_guru'] = $this->manager($user) ? ((int)($in['id_guru'] ?? 0) ?: null) : $this->kur_auth->guruId($user);
        if (!$this->manager($user) && (int)$in['id_guru'] <= 0) $this->sendError(403, 'FORBIDDEN', 'Profil guru belum terhubung dengan akun ini.');
        if (!empty($in['id_guru']) && !$this->db->where('id_guru', (int)$in['id_guru'])->count_all_results('master_guru')) $this->sendError(422, 'VALIDATION_ERROR', 'Guru pemilik log tidak valid.');
        $in['notulen'] = $this->html_sanitizer->clean((string)($in['notulen'] ?? '')); $in['rencana_tindak_lanjut'] = $this->html_sanitizer->clean((string)($in['rencana_tindak_lanjut'] ?? ''));
        $newId = $this->kurikulum->saveMgmpLog($in);
        $this->sendSuccess(['id' => $newId], 'Log MGMP/Kombel berhasil disimpan.', [], $id ? 200 : 201);
    }

    public function mgmpDelete()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePostPermission('kurikulum', 'teach'); $p = $this->periode(); $id = (int)($this->getJsonInput()['id'] ?? 0); $row = $this->mgmpRow($id, $p);
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Log MGMP tidak ditemukan.');
        if (!$this->kur_auth->ownsMgmp($user, $row)) $this->sendError(403, 'FORBIDDEN', 'Log MGMP ini bukan milik Anda.');
        $this->kurikulum->deleteMgmpLog($id); $this->sendSuccess(['id' => $id], 'Log MGMP dihapus.');
    }

    public function mgmpExportDocx()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $p = $this->periode(); $id = (int)$this->input->get('id'); $row = $this->mgmpRow($id, $p);
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Log MGMP tidak ditemukan.');
        if (!$this->kur_auth->ownsMgmp($user, $row)) $this->sendError(403, 'FORBIDDEN', 'Log MGMP ini bukan milik Anda.');
        $this->load->library('KurikulumDocxExporter', null, 'docx_exporter');
        try {
            $setting = $this->dashboard->getSetting();
            $path = $this->docx_exporter->buildMgmpDocxFile((array)$row, ['sekolah' => $setting->sekolah ?? '', 'tahun' => $p['tahun']]);
            $this->sendDocx($path, $this->docxFilename('Log_MGMP', $row->topik));
        } catch (Exception $e) { $this->sendError(500, 'EXPORT_FAILED', $e->getMessage()); }
    }

    public function pleno()
    {
        $this->requireManage(); $p = $this->periode();
        $this->sendSuccess(['items' => $this->kurikulum->getPlenoList($p['id_tp'], trim((string)$this->input->get('jenis', true)) ?: null), 'stats' => $this->kurikulum->getAsesmenLiveSummary($p['id_tp'], $p['id_smt'])], 'Asesmen dan pleno berhasil dimuat.');
    }

    public function plenoPrint()
    {
        $this->requireManage(); $p = $this->periode();
        $id = (int)$this->input->get('id');
        $this->periodRow('kurikulum_pleno', $id, $p, 'Pleno');
        $item = $this->kurikulum->getPlenoById($id);
        $this->sendSuccess(['item' => $item], 'Data cetak berita acara pleno berhasil dimuat.');
    }

    public function plenoSave()
    {
        $this->requirePostPermission('kurikulum', 'manage'); $p = $this->periode(); $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0);
        if ($id > 0) $this->periodRow('kurikulum_pleno', $id, $p, 'Pleno');
        if (trim((string)($in['judul'] ?? '')) === '') $this->sendError(422, 'VALIDATION_ERROR', 'Judul berita acara wajib diisi.');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($in['tanggal'] ?? ''))) $this->sendError(422, 'VALIDATION_ERROR', 'Tanggal pleno tidak valid.');
        $newId = $this->kurikulum->savePleno(array_merge($in, ['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']]));
        $this->sendSuccess(['id' => $newId], 'Berita acara pleno berhasil disimpan.', [], $id ? 200 : 201);
    }

    public function plenoDelete()
    {
        $this->requirePostPermission('kurikulum', 'manage'); $p = $this->periode(); $id = (int)($this->getJsonInput()['id'] ?? 0); $this->periodRow('kurikulum_pleno', $id, $p, 'Pleno');
        $this->kurikulum->deletePleno($id); $this->sendSuccess(['id' => $id], 'Berita acara pleno dihapus.');
    }

    public function laporan()
    {
        $user = $this->requireAuth(); $this->requireManage(); $ctx = $this->context($user); $p = $ctx['period']; $docId = (int)$ctx['dokumen']->id;
        $pa = $this->kurikulum->getPerangkatStats($p['id_tp'], $p['id_smt']); $sup = $this->kurikulum->getSupervisiStats($p['id_tp'], $p['id_smt']); $as = $this->kurikulum->getAsesmenLiveSummary($p['id_tp'], $p['id_smt']);
        $this->sendSuccess([
            'dokumen' => $this->documentPayload($ctx), 'progress' => $this->kurikulum->getProgressSummary($docId, $ctx['discovery']),
            'proker' => $this->kurikulum->getProkerList($p['id_tp']), 'proker_stats' => $this->kurikulum->getProkerStats($p['id_tp']),
            'perangkat_stats' => $pa, 'beban_kerja' => $this->kurikulum->getBebanKerjaSummary($p['id_tp'], $p['id_smt']),
            'supervisi' => $this->kurikulum->getSupervisiList($p['id_tp'], $p['id_smt']), 'supervisi_stats' => $sup,
            'mgmp' => $this->kurikulum->getMgmpLogList($p['id_tp'], $p['id_smt']), 'pleno' => $this->kurikulum->getPlenoList($p['id_tp']),
            'asesmen_stats' => $as,
            'evidence' => [
                'evaluasi' => count($this->kurikulum->getEvaluasiList($docId)), 'kalender' => count($this->kurikulum->getKalenderList($docId)),
                'kokurikuler' => count($this->kurikulum->getKokurikulerList($docId)), 'struktur' => count($this->kurikulum->getStrukturJp($docId)),
                'cp_total' => (int)$pa['total_cp_bskap'] + (int)$pa['total_cp_pendis'], 'perangkat_total' => (int)$pa['total'],
                'perangkat_disahkan' => (int)$pa['disahkan'], 'supervisi_selesai' => (int)$sup['selesai'], 'supervisi_total' => (int)$sup['total'],
                'mgmp_total' => (int)$sup['total_mgmp'], 'pleno_disahkan' => (int)$as['pleno_disahkan'], 'pleno_total' => (int)$as['pleno_total'], 'tka_peserta' => (int)$as['tka_peserta'],
            ],
        ], 'Laporan kurikulum berhasil dimuat.');
    }

    protected function ensureSklSchema(): void
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `kurikulum_skl_kelulusan` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_tp` INT NOT NULL,
            `id_siswa` INT NOT NULL,
            `nomor_skl` VARCHAR(80) NOT NULL,
            `nomor_ijazah` VARCHAR(80) NULL,
            `nilai_rata_ijazah` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            `status_lulus` VARCHAR(20) NOT NULL DEFAULT 'LULUS',
            `tanggal_lulus` DATE NOT NULL,
            `verify_token` VARCHAR(40) NOT NULL,
            `transcript_hash` VARCHAR(64) NOT NULL,
            `locked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `created_by` INT NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uniq_skl_tp_siswa` (`id_tp`,`id_siswa`),
            UNIQUE KEY `uniq_skl_token` (`verify_token`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function sklList()
    {
        $this->requireAuth();
        $this->requirePermission('kurikulum', 'view');
        $this->ensureSklSchema();
        $p = $this->periode();
        $items = $this->db->select('k.*, s.nama AS nama_siswa, s.nis, s.nisn, mk.nama_kelas')
            ->from('kurikulum_skl_kelulusan k')
            ->join('master_siswa s', 's.id_siswa = k.id_siswa', 'inner')
            ->join('kelas_siswa ks', 'ks.id_siswa = k.id_siswa AND ks.id_tp = k.id_tp AND ks.id_smt = ' . (int)$p['id_smt'], 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->where('k.id_tp', (int)$p['id_tp'])
            ->order_by('k.id', 'DESC')->limit(500)->get()->result();
        $students = $this->db->select('s.id_siswa, s.nama, s.nis, s.nisn, mk.nama_kelas')
            ->from('kelas_siswa ks')
            ->join('master_siswa s', 's.id_siswa = ks.id_siswa', 'inner')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->where(['ks.id_tp' => (int)$p['id_tp'], 'ks.id_smt' => (int)$p['id_smt']])
            ->order_by('mk.nama_kelas')->order_by('s.nama')->limit(1000)->get()->result();
        $setting = $this->dashboard->getSetting();
        $this->sendSuccess([
            'period' => $p,
            'sekolah' => ['nama' => $setting->sekolah ?? '', 'kepsek' => $setting->kepsek ?? '', 'nip' => $setting->nip ?? '', 'kota' => $setting->kota ?? ''],
            'items' => $items,
            'students' => $students,
        ], 'Daftar SKL & Kelulusan dimuat.');
    }

    public function sklIssue()
    {
        $user = $this->requireAuth();
        $this->requirePermission('kurikulum', 'manage');
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        $this->ensureSklSchema();
        $in = $this->getJsonInput();
        $p = $this->periode();
        $studentId = (int)($in['id_siswa'] ?? 0);
        if ($studentId <= 0 || !$this->db->get_where('master_siswa', ['id_siswa' => $studentId])->row()) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa tidak valid.');
        }
        $nomorSkl = trim((string)($in['nomor_skl'] ?? '')) ?: ('SKL/' . date('Y') . '/' . str_pad((string)$studentId, 4, '0', STR_PAD_LEFT));
        $nomorIjazah = trim((string)($in['nomor_ijazah'] ?? '')) ?: null;
        $statusLulus = in_array(strtoupper(trim((string)($in['status_lulus'] ?? 'LULUS'))), ['LULUS', 'TIDAK_LULUS'], true) ? strtoupper(trim((string)($in['status_lulus'] ?? 'LULUS'))) : 'LULUS';
        $tanggalLulus = trim((string)($in['tanggal_lulus'] ?? '')) ?: date('Y-m-d');
        $rataInput = $in['nilai_rata_ijazah'] ?? null;
        if ($rataInput === null || $rataInput === '') {
            $avgRow = $this->db->select_avg('nilai_akhir', 'rata')->where(['id_siswa' => $studentId, 'id_tp' => (int)$p['id_tp']])->get('rm_nilai_akhir')->row();
            $rata = round((float)($avgRow->rata ?? 0), 2);
        } else {
            $rata = round(max(0, min(100, (float)$rataInput)), 2);
        }
        $existing = $this->db->get_where('kurikulum_skl_kelulusan', ['id_tp' => (int)$p['id_tp'], 'id_siswa' => $studentId])->row();
        $token = $existing ? $existing->verify_token : ('SKL-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4))));
        $hash = hash('sha256', implode('|', [(int)$p['id_tp'], $studentId, $nomorSkl, number_format($rata, 2, '.', ''), $statusLulus, $token]));
        $payload = [
            'id_tp' => (int)$p['id_tp'], 'id_siswa' => $studentId,
            'nomor_skl' => mb_substr($nomorSkl, 0, 80), 'nomor_ijazah' => $nomorIjazah ? mb_substr($nomorIjazah, 0, 80) : null,
            'nilai_rata_ijazah' => $rata, 'status_lulus' => $statusLulus, 'tanggal_lulus' => $tanggalLulus,
            'verify_token' => $token, 'transcript_hash' => $hash, 'locked_at' => date('Y-m-d H:i:s'),
            'created_by' => (int)$user->id,
        ];
        if ($existing) {
            $this->db->where('id', (int)$existing->id)->update('kurikulum_skl_kelulusan', $payload);
            $id = (int)$existing->id;
        } else {
            $this->db->insert('kurikulum_skl_kelulusan', $payload);
            $id = (int)$this->db->insert_id();
        }
        $this->sendSuccess(array_merge(['id' => $id], $payload), 'SKL ber-QR Code & kunci transkrip ijazah diterbitkan.', [], 201);
    }

    public function sklDelete()
    {
        $this->requireAuth();
        $this->requirePermission('kurikulum', 'manage');
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        $this->ensureSklSchema();
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID SKL tidak valid.');
        $this->db->where('id', $id)->delete('kurikulum_skl_kelulusan');
        $this->sendSuccess(['id' => $id], 'Data SKL dihapus.');
    }

    /** Canonical knowledge pack references (KKO Bloom, Panca Cinta, Deep Learning 3B) normalized for inline teacher editors. */
    public function knowledgePack()
    {
        $this->requirePermission('kurikulum', 'view');
        $this->load->library('Knowledge_pack_loader', null, 'pack_loader');
        $manifest = $this->pack_loader->manifest();
        $kkoRaw = $this->pack_loader->kkoBloom();
        $kkoLevels = [];
        foreach (($kkoRaw['knowledge_base']['taxonomy'] ?? []) as $lvl) {
            $verbs = [];
            foreach (($lvl['cognitive_processes'] ?? []) as $proc) {
                foreach (($proc['kkos'] ?? []) as $v) $verbs[] = (string)$v;
            }
            $kkoLevels[] = [
                'code' => (string)($lvl['code'] ?? ''),
                'name' => (string)($lvl['name'] ?? ''),
                'verbs' => array_values(array_unique($verbs)),
            ];
        }
        $pcRoot = $this->pack_loader->pancaCinta()['level_3_metodologi_panca_cinta'] ?? [];
        $this->sendSuccess([
            'pack_doc_count' => count($manifest['files'] ?? []),
            'kko_bloom' => $kkoRaw,
            'panca_cinta' => $pcRoot,
            'kko_levels' => $kkoLevels,
            'panca_cinta_pillars' => $pcRoot['panca_cinta'] ?? [],
            'deep_learning_principles' => $pcRoot['deep_learning']['principles'] ?? [],
            'master_prompt_v7_ready' => $this->pack_loader->masterPromptV7() !== '',
        ]);
    }

    /**
     * API: Get ATP options for PROTA/PROSEM dropdown
     * Phase 2 HIGH: PROTA/PROSEM → ATP Consistency
     * 
     * GET /api/v1/kurikulum/atp-options?id_mapel=X&tingkat=Y
     * Returns: List of approved ATP documents for the same mapel+tingkat
     */
    public function atpOptions()
    {
        $this->requireView();
        $this->load->library('Kurikulum_service');
        
        $p = $this->periode();
        $idMapel = (int)$this->input->get('id_mapel');
        $tingkat = trim((string)$this->input->get('tingkat', true));

        if ($idMapel <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID Mapel wajib diisi');
        }

        if ($tingkat === '') {
            $this->sendError(422, 'VALIDATION_ERROR', 'Tingkat wajib diisi');
        }

        $options = $this->kurikulum_service->getAtpOptions(
            (int)$p['id_tp'],
            (int)$p['id_smt'],
            $idMapel,
            $tingkat
        );

        $this->sendSuccess([
            'options' => $options,
            'count' => count($options)
        ], 'ATP options berhasil dimuat');
    }
}
