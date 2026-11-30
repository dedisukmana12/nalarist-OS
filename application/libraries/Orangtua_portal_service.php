<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Portal_exception.php';

/** Parent portal operations scoped exclusively through parent_siswa. */
class Orangtua_portal_service
{
    protected $ci;
    protected $security;
    protected $sanitizer;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->model(['Dashboard_model' => 'dashboard', 'Orangtua_model' => 'orangtua', 'Presensi_model' => 'presensi', 'Keuangan_model' => 'keu', 'Kedisiplinan_model' => 'disiplin', 'Komunikasi_model' => 'komunikasi']);
        $this->ci->load->library('Portal_security', null, 'portal_security');
        $this->ci->load->library('Elearning_html_sanitizer', null, 'html_sanitizer');
        $this->security = $this->ci->portal_security;
        $this->sanitizer = $this->ci->html_sanitizer;
    }

    public function context($user, int $requestedChild = 0): array
    {
        $tp = $this->ci->dashboard->getTahunActive();
        $smt = $this->ci->dashboard->getSemesterActive();
        $period = [
            'id_tp' => $tp ? (int)$tp->id_tp : 0,
            'tahun' => $tp ? $tp->tahun : null,
            'id_smt' => $smt ? (int)$smt->id_smt : 0,
            'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null,
        ];
        $children = $this->ci->orangtua->getChildrenByUserId((int)$user->id, $period['id_tp'], $period['id_smt']);
        $child = null;
        if ($requestedChild > 0) {
            foreach ($children as $row) if ((int)$row->id_siswa === $requestedChild) { $child = $row; break; }
            if (!$child) throw new Portal_exception('Anak yang dipilih tidak terdaftar pada akun Anda.', 403, 'FORBIDDEN');
        } elseif ($children) {
            $child = $children[0];
        }
        return ['user' => $user, 'period' => $period, 'children' => $children, 'child' => $child];
    }

    public function overview(array $ctx): array
    {
        $child = $this->requireChild($ctx);
        $stats = $this->ci->orangtua->getChildSummaryStats((int)$child->id_siswa, (int)($child->id_kelas ?? 0), $ctx['period']['id_tp'], $ctx['period']['id_smt']);
        $visibleAvg = $this->ci->db->select('AVG(COALESCE(n.pg_nilai,0)+COALESCE(n.kompleks_nilai,0)+COALESCE(n.jodohkan_nilai,0)+COALESCE(n.isian_nilai,0)+COALESCE(n.essai_nilai,0)) AS avg_score', false)
            ->from('cbt_nilai n')->join('cbt_jadwal j', 'j.id_jadwal=n.id_jadwal', 'inner')->where('n.id_siswa', (int)$child->id_siswa)->where('j.hasil_tampil', 1)->get()->row();
        $stats['rata_nilai_cbt'] = $visibleAvg && $visibleAvg->avg_score !== null ? round((float)$visibleAvg->avg_score, 1) : null;
        $finance = $this->ci->keu->getParentFinanceSummary((int)$child->id_siswa, $ctx['period']['id_tp'], $ctx['period']['id_smt']);
        return [
            'children' => $this->childrenProjection($ctx['children']),
            'active_child' => $this->childProjection($child),
            'safety_history' => $this->ci->db->select('a.*,mk.nama_kelas,mm.nama_mapel')
                ->from('safety_truancy_alerts a')->join('master_kelas mk','mk.id_kelas=a.id_kelas','left')
                ->join('master_mapel mm','mm.id_mapel=a.id_mapel','left')
                ->where('a.id_siswa',(int)$child->id_siswa)->order_by('a.detected_at','DESC')->limit(50)->get()->result(),
            'location_history' => $this->ci->db->where('id_siswa',(int)$child->id_siswa)->order_by('id','DESC')->limit(50)->get('safety_location_events')->result(),
            'stats' => $stats,
            'jadwal_hari_ini' => $this->ci->orangtua->getTodaySchedule((int)($child->id_kelas ?? 0), $ctx['period']['id_tp'], $ctx['period']['id_smt']),
            'kehadiran_hari_ini' => $this->ci->presensi->getChildTodayGateStatus((int)$child->id_siswa),
            'kehadiran_bulan_ini' => $this->ci->presensi->getChildMonthlyGateSummary((int)$child->id_siswa),
            'tagihan' => ['total_tunggakan' => $finance['total_tunggakan'], 'open_count' => $finance['open_count'], 'lunas_count' => $finance['lunas_count']],
            'cbt_terbaru' => $this->recentCbt((int)$child->id_siswa, 5),
            'pengumuman' => $this->ci->orangtua->getRecentAnnouncements( 5),
        ];
    }

    public function attendance(array $ctx): array
    {
        $child = $this->requireChild($ctx);
        $id = (int)$child->id_siswa;
        return [
            'children' => $this->childrenProjection($ctx['children']),
            'active_child' => $this->childProjection($child),
            'hari_ini' => $this->ci->presensi->getChildTodayGateStatus($id),
            'bulan_ini' => $this->ci->presensi->getChildMonthlyGateSummary($id),
            'gerbang' => $this->ci->presensi->getChildGateHistory($id, 90),
            'kbm' => $this->ci->db->select('p.*, j.id_mapel, m.nama_mapel, j.jam_ke')->from('presensi_kbm_siswa p')
                ->join('presensi_kbm_jurnal j', 'j.id=p.id_jurnal', 'inner')->join('master_mapel m', 'm.id_mapel=j.id_mapel', 'left')
                ->where('p.id_siswa', $id)->order_by('p.tanggal', 'DESC')->limit(90)->get()->result(),
            'izin' => $this->ci->presensi->getIzinOrtuList($ctx['period']['id_tp'], $ctx['period']['id_smt'], null, null, $id),
        ];
    }

    public function submitLeave(array $ctx, array $input): array
    {
        $child = $this->requireChild($ctx);
        $start = $this->security->dateValue($input['tanggal_mulai'] ?? date('Y-m-d'), 'Tanggal mulai');
        $end = $this->security->dateValue($input['tanggal_selesai'] ?? $start, 'Tanggal selesai');
        if ($end < $start) throw new Portal_exception('Tanggal selesai tidak boleh sebelum tanggal mulai.');
        if ((strtotime($end) - strtotime($start)) / 86400 > 13) throw new Portal_exception('Pengajuan izin maksimal 14 hari.');
        $type = $this->security->enumValue($input['jenis_izin'] ?? 'sakit', ['sakit', 'izin_keluarga', 'dispensasi'], 'Jenis izin', 'sakit');
        $note = $this->security->text($input['keterangan'] ?? '', 'Keterangan', 2000);
        $attachment = null;
        if (isset($_FILES['lampiran_foto']) && (int)($_FILES['lampiran_foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $attachment = $this->security->upload('lampiran_foto', 'izin_ortu', ['pdf', 'jpg', 'jpeg', 'png', 'webp'], 3);
        }
        $id = $this->ci->presensi->submitIzinOrtu([
            'id_tp' => $ctx['period']['id_tp'], 'id_smt' => $ctx['period']['id_smt'],
            'id_siswa' => (int)$child->id_siswa, 'id_kelas' => (int)($child->id_kelas ?? 0) ?: null,
            'tanggal_mulai' => $start, 'tanggal_selesai' => $end, 'jenis_izin' => $type,
            'keterangan' => $note, 'lampiran_foto' => $attachment['path_file'] ?? null,
            'diajukan_oleh_user_id' => (int)$ctx['user']->id, 'auto_approve' => false,
        ]);
        return ['id' => $id, 'status_persetujuan' => 'menunggu', 'lampiran_url' => $attachment ? base_url($attachment['path_file']) : null];
    }

    public function academic(array $ctx): array
    {
        $child = $this->requireChild($ctx);
        $classId = (int)($child->id_kelas ?? 0);
        $schedule = $classId > 0 ? $this->ci->db->select('j.*, m.nama_mapel, m.kode')->from('kelas_jadwal_mapel j')->join('master_mapel m', 'm.id_mapel=j.id_mapel', 'left')
            ->where(['j.id_tp' => $ctx['period']['id_tp'], 'j.id_smt' => $ctx['period']['id_smt'], 'j.id_kelas' => $classId])->order_by('j.id_hari')->order_by('j.jam_ke')->get()->result() : [];
        return [
            'children' => $this->childrenProjection($ctx['children']),
            'active_child' => $this->childProjection($child),
            'jadwal' => $schedule,
            'materi' => $this->ci->orangtua->getChildMateriTugas((int)$child->id_siswa, $classId, $ctx['period']['id_tp'], $ctx['period']['id_smt'], '1'),
            'tugas' => $this->ci->orangtua->getChildMateriTugas((int)$child->id_siswa, $classId, $ctx['period']['id_tp'], $ctx['period']['id_smt'], '2'),
            'log_aktivitas' => $this->ci->orangtua->getChildAttendanceLogs((int)$child->id_siswa, 60),
        ];
    }

    public function exams(array $ctx): array
    {
        $child = $this->requireChild($ctx);
        $id = (int)$child->id_siswa;
        $results = $this->ci->db->select('n.*, j.hasil_tampil, j.tgl_mulai, b.bank_kode, m.nama_mapel')->from('cbt_nilai n')
            ->join('cbt_jadwal j', 'j.id_jadwal=n.id_jadwal', 'left')->join('cbt_bank_soal b', 'b.id_bank=j.id_bank', 'left')->join('master_mapel m', 'm.id_mapel=b.bank_mapel_id', 'left')
            ->where('n.id_siswa', $id)->order_by('n.id_nilai', 'DESC')->limit(100)->get()->result();
        $projected = array_map(function ($row) {
            $visible = (int)$row->hasil_tampil === 1;
            return [
                'id_jadwal' => (int)$row->id_jadwal, 'bank_kode' => $row->bank_kode, 'nama_mapel' => $row->nama_mapel,
                'tgl_mulai' => $row->tgl_mulai, 'hasil_tampil' => $visible, 'dikoreksi' => (int)$row->dikoreksi === 1,
                'total_nilai' => $visible ? round((float)$row->pg_nilai + (float)$row->kompleks_nilai + (float)$row->jodohkan_nilai + (float)$row->isian_nilai + (float)$row->essai_nilai, 2) : null,
            ];
        }, $results);
        return [
            'children' => $this->childrenProjection($ctx['children']),
            'active_child' => $this->childProjection($child),
            'jadwal' => $this->ci->orangtua->getChildUpcomingExams((int)($child->id_kelas ?? 0), $ctx['period']['id_tp'], $ctx['period']['id_smt']),
            'hasil' => $projected,
            'rapor' => $this->ci->orangtua->getChildRaporScores($id, $ctx['period']['id_tp'], $ctx['period']['id_smt']),
        ];
    }

    public function finance(array $ctx): array
    {
        $child = $this->requireChild($ctx);
        $id = (int)$child->id_siswa;
        $summary = $this->ci->keu->getParentFinanceSummary($id, $ctx['period']['id_tp'], $ctx['period']['id_smt']);
        $config = $this->ci->keu->getConfig();
        $methods = array_values(array_filter($this->ci->keu->getMetode(true), static function ($row) { return (int)$row->tampil_di_ortu === 1; }));
        foreach ($methods as $method) if (!empty($method->qris_image)) $method->qris_image_url = base_url($method->qris_image);
        $voluntary = array_values(array_filter($this->ci->keu->getItems(true), static function ($row) { return $row->sifat_tagihan === 'sukarela'; }));
        $showKas = ($config['kas_kelas_aktif'] ?? '1') === '1' && ($config['ortu_lihat_kas_kelas'] ?? '1') === '1' && !empty($child->id_kelas);
        return [
            'children' => $this->childrenProjection($ctx['children']),
            'active_child' => $this->childProjection($child),
            'ringkasan' => $summary,
            'transaksi' => $this->ci->keu->getStudentTransactions($id, 100),
            'metode' => $methods,
            'sukarela' => $voluntary,
            'kas_kelas' => $showKas ? ['ringkasan' => $this->ci->keu->getKasKelasSummary((int)$child->id_kelas, $ctx['period']['id_tp'], $ctx['period']['id_smt']), 'mutasi' => $this->ci->keu->getKasKelasMutasi((int)$child->id_kelas, $ctx['period']['id_tp'], $ctx['period']['id_smt'], 50)] : null,
        ];
    }

    public function submitPayment(array $ctx, array $input): array
    {
        $child = $this->requireChild($ctx);
        $methodId = $this->security->positiveInt($input['metode_id'] ?? 0, 'Metode pembayaran');
        $method = $this->ci->db->get_where('keu_metode_bayar', ['id' => $methodId, 'aktif' => 1, 'tampil_di_ortu' => 1])->row();
        if (!$method) throw new Portal_exception('Metode pembayaran tidak tersedia untuk orang tua.');
        $tagihanIds = array_values(array_unique(array_filter(array_map('intval', (array)($input['tagihan_ids'] ?? [])))));
        $sukarela = [];
        $rawSukarela = $input['sukarela'] ?? [];
        if (is_string($rawSukarela)) $rawSukarela = json_decode($rawSukarela, true) ?: [];
        foreach ((array)$rawSukarela as $itemId => $nominal) {
            $itemId = (int)$itemId;
            $nominal = (float)preg_replace('/[^0-9.]/', '', (string)$nominal);
            if ($itemId > 0 && $nominal > 0) $sukarela[$itemId] = $nominal;
        }
        if (!$tagihanIds && !$sukarela) throw new Portal_exception('Pilih tagihan atau nominal pembayaran sukarela.');
        $upload = $this->security->upload('bukti_file', 'keuangan/bukti', ['pdf', 'jpg', 'jpeg', 'png', 'webp'], 3);
        $result = $this->ci->keu->submitParentPaymentBatch([
            'id_siswa' => (int)$child->id_siswa, 'tagihan_ids' => $tagihanIds, 'sukarela' => $sukarela,
            'metode_id' => $methodId, 'bukti_file' => $upload['path_file'],
            'catatan' => $this->security->optionalText($input['catatan'] ?? '', 1000),
            'user_id' => (int)$ctx['user']->id, 'id_tp' => $ctx['period']['id_tp'], 'id_smt' => $ctx['period']['id_smt'],
        ]);
        if (empty($result['status'])) {
            @unlink(FCPATH . $upload['path_file']);
            throw new Portal_exception((string)($result['message'] ?? 'Bukti pembayaran gagal dikirim.'));
        }
        return array_merge($result, ['status_transaksi' => 'menunggu_verifikasi', 'bukti_url' => base_url($upload['path_file'])]);
    }

    public function receipt(array $ctx, int $transactionId): array
    {
        $tx = $this->ci->keu->getReceiptById($transactionId);
        if (!$tx || $tx->status !== 'sah') throw new Portal_exception('Kwitansi tidak ditemukan atau belum sah.', 404, 'NOT_FOUND');
        $owned = false;
        foreach ($ctx['children'] as $child) if ((int)$child->id_siswa === (int)$tx->id_siswa) { $owned = true; break; }
        if (!$owned) throw new Portal_exception('Kwitansi bukan milik anak pada akun Anda.', 403, 'FORBIDDEN');
        $setting = $this->ci->orangtua->getSetting();
        return [
            'transaksi' => $tx,
            'sekolah' => [
                'sekolah' => $setting->sekolah ?? '',
                'alamat' => $setting->alamat ?? '',
                'telp' => $setting->telp ?? '',
                'email' => $setting->email ?? '',
                'nama_aplikasi' => $setting->nama_aplikasi ?? 'NOS',
                'logo' => !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : null,
            ],
        ];
    }

    public function byogCheckout(array $ctx, array $input): array
    {
        $this->requireChild($ctx);
        $this->ci->load->library('Keuangan_byog_service', null, 'keu_byog');
        return $this->ci->keu_byog->checkout($ctx, $input);
    }

    public function discipline(array $ctx): array
    {
        $child = $this->requireChild($ctx);
        return [
            'children' => $this->childrenProjection($ctx['children']),
            'active_child' => $this->childProjection($child),
            'disiplin' => $this->ci->disiplin->getChildDisciplineSummary((int)$child->id_siswa, $ctx['period']['id_tp'], $ctx['period']['id_smt']),
        ];
    }

    public function announcements(int $limit = 30): array
    {
        return ['items' => $this->ci->orangtua->getRecentAnnouncements($limit)];
    }

    public function services(array $ctx): array
    {
        $child = $this->requireChild($ctx);
        $thread = $this->aiThread((int)$ctx['user']->id, (int)$child->id_siswa);
        $childIds = array_map(static function ($row) { return (int)$row->id_siswa; }, $ctx['children']);
        $classIds = array_values(array_filter(array_map(static function ($row) { return (int)($row->id_kelas ?? 0); }, $ctx['children'])));
        return [
            'children' => $this->childrenProjection($ctx['children']),
            'active_child' => $this->childProjection($child),
            'ai_thread' => $thread,
            'ai_messages' => $this->ci->komunikasi->getMessages((int)$thread->id, 100),
            'threads' => $this->threads($ctx),
            'blasts' => $this->ci->komunikasi->getBlastsForParent((int)$ctx['user']->id, $childIds, $classIds),
            'faqs' => $this->ci->komunikasi->getFaqs(true),
        ];
    }

    public function aiSend(array $ctx, string $message): array
    {
        $child = $this->requireChild($ctx);
        $message = $this->security->text($message, 'Pesan', 2000);
        $thread = $this->aiThread((int)$ctx['user']->id, (int)$child->id_siswa);
        $this->ci->komunikasi->addMessage((int)$thread->id, 'parent', (int)$ctx['user']->id, $message);
        $faqs = $this->ci->komunikasi->getFaqs(true);
        $faqText = '';
        foreach ($faqs as $faq) $faqText .= '- [' . $faq->kategori . '] T: ' . $faq->pertanyaan . ' | J: ' . $faq->jawaban . "\n";
        $methods = array_values(array_filter($this->ci->keu->getMetode(true), static function ($row) { return (int)$row->tampil_di_ortu === 1; }));
        $methodText = '';
        foreach ($methods as $method) $methodText .= '- ' . $method->nama . ' (' . $method->tipe . '): ' . ($method->nomor_tujuan ?: '-') . ($method->atas_nama ? ' a.n. ' . $method->atas_nama : '') . "\n";
        $stats = $this->ci->orangtua->getChildSummaryStats((int)$child->id_siswa, (int)($child->id_kelas ?? 0), $ctx['period']['id_tp'], $ctx['period']['id_smt']);
        $discipline = $this->ci->disiplin->getChildDisciplineSummary((int)$child->id_siswa, $ctx['period']['id_tp'], $ctx['period']['id_smt']);
        $finance = $this->ci->keu->getParentFinanceSummary((int)$child->id_siswa, $ctx['period']['id_tp'], $ctx['period']['id_smt']);
        $childBlock = 'Nama Anak: ' . $child->nama . ', Kelas: ' . ($child->nama_kelas ?: '-') .
            ', Log Kehadiran/Materi: ' . (int)$stats['kehadiran_log'] . ', Tugas Selesai: ' . (int)$stats['tugas_selesai'] .
            ', Poin Pelanggaran: ' . (int)$discipline['poin_pelanggaran'] . ', Poin Prestasi: ' . (int)$discipline['poin_prestasi'] .
            ', Total Sisa Tagihan: Rp ' . number_format((float)$finance['total_tunggakan'], 0, ',', '.') .
            ', Saldo Deposit: Rp ' . number_format((float)$finance['saldo_deposit'], 0, ',', '.') .
            ', Rincian Tagihan Terbuka: ' . (!empty($finance['open_labels']) ? implode('; ', array_slice($finance['open_labels'], 0, 6)) : 'Tidak ada tunggakan.');
        $setting = $this->ci->orangtua->getSetting();
        $school = $setting && !empty($setting->sekolah) ? $setting->sekolah : 'Sekolah';
        $system = "Anda adalah NOS Care, asisten layanan pelanggan resmi untuk orang tua di {$school}.\n" .
            "ATURAN KETAT: Gunakan FAQ sekolah, metode pembayaran resmi, dan ringkasan anak milik akun ini saja. Jangan menyebut siswa lain, gaji, data internal, atau catatan konseling BK rahasia. Jangan mengarang kebijakan. Arahkan izin resmi, keluhan, konseling, dan keringanan biaya ke petugas sekolah.\n\n" .
            "DATA ANAK MILIK AKUN INI:\n{$childBlock}\n\nMETODE PEMBAYARAN RESMI:\n{$methodText}\n\nFAQ & SOP SEKOLAH:\n{$faqText}";
        $history = $this->ci->komunikasi->getMessages((int)$thread->id, 12);
        $messages = [['role' => 'system', 'content' => $system]];
        foreach ($history as $row) $messages[] = ['role' => $row->sender_type === 'parent' ? 'user' : 'assistant', 'content' => (string)$row->message];
        $reply = '';
        $this->ci->load->library('MantaAiClient', null, 'mantaaiclient');
        $config = $this->ci->mantaaiclient->getActiveConfig();
        if ($config['provider'] === 'custom' || !MantaAiClient::isPlaceholderKey($config['api_key'])) {
            try { $reply = trim((string)($this->ci->mantaaiclient->chat($messages, ['temperature' => 0.3, 'max_tokens' => 700])['reply'] ?? '')); } catch (Throwable $e) { $reply = ''; }
        }
        if ($reply === '') {
            $matched = null;
            $lower = mb_strtolower($message);
            foreach ($faqs as $faq) {
                foreach (preg_split('/\s+/', mb_strtolower($faq->pertanyaan . ' ' . $faq->kategori)) as $word) {
                    if (mb_strlen($word) >= 4 && mb_strpos($lower, $word) !== false) { $matched = $faq; break 2; }
                }
            }
            $reply = $matched ? $matched->jawaban . "\n\nJika masih memerlukan bantuan, silakan sambungkan ke petugas sekolah." : "Terima kasih telah menghubungi NOS Care {$school}. Pertanyaan ini memerlukan penanganan petugas sekolah. Silakan gunakan tombol Sambungkan ke Petugas Sekolah.";
        }
        $this->ci->komunikasi->addMessage((int)$thread->id, 'ai_cs', null, $reply);
        return ['thread_id' => (int)$thread->id, 'reply' => $reply, 'escalate_suggested' => (bool)preg_match('/(izin|sakit|keluhan|komplain|konseling|bk|biaya|spp|surat|wali kelas|admin)/i', $message)];
    }

    public function escalate(array $ctx, array $input): array
    {
        $child = $this->requireChild($ctx);
        $thread = $this->ownedThread((int)$ctx['user']->id, (int)($input['thread_id'] ?? 0));
        if ((int)$thread->id_siswa !== (int)$child->id_siswa) throw new Portal_exception('Percakapan tidak sesuai dengan anak yang dipilih.', 403, 'FORBIDDEN');
        $note = $this->security->optionalText($input['catatan'] ?? '', 2000);
        if ($note !== '') $this->ci->komunikasi->addMessage((int)$thread->id, 'parent', (int)$ctx['user']->id, $note);
        $messages = $this->ci->komunikasi->getMessages((int)$thread->id, 10);
        $lines = [];
        foreach (array_slice($messages, -6) as $row) $lines[] = ($row->sender_type === 'parent' ? 'Orang Tua' : ($row->sender_type === 'ai_cs' ? 'NOS Care AI' : 'Sekolah')) . ': ' . mb_substr(trim(preg_replace('/\s+/', ' ', strip_tags($row->message))), 0, 160);
        $subject = $this->security->optionalText($input['subjek'] ?? '', 200) ?: ('Layanan Orang Tua (' . $child->nama . ')');
        $ok = $this->ci->komunikasi->escalateThread((int)$thread->id, (int)$ctx['user']->id, (string)($input['tujuan'] ?? 'wali_kelas'), (string)($input['kategori'] ?? 'umum'), $subject, implode("\n", $lines));
        if (!$ok) throw new Portal_exception('Percakapan gagal diteruskan.');
        return ['thread_id' => (int)$thread->id, 'status' => 'menunggu_sekolah'];
    }

    public function threads(array $ctx): array
    {
        $child = $this->requireChild($ctx);
        $items = $this->ci->db->select('pt.*, ms.nama AS nama_siswa')
            ->from('parent_threads pt')->join('master_siswa ms', 'ms.id_siswa = pt.id_siswa', 'left')
            ->where('pt.parent_user_id', (int)$ctx['user']->id)->where('pt.id_siswa', (int)$child->id_siswa)->where('pt.status !=', 'ai_triage')
            ->order_by('pt.last_message_at', 'DESC')->limit(40)->get()->result();
        return ['items' => $items];
    }

    public function threadMessages(array $ctx, int $threadId): array
    {
        $child = $this->requireChild($ctx);
        $thread = $this->ownedThread((int)$ctx['user']->id, $threadId, (int)$child->id_siswa);
        return ['thread' => $thread, 'messages' => $this->ci->komunikasi->getMessages((int)$thread->id, 100)];
    }

    public function reply(array $ctx, int $threadId, string $message): array
    {
        $child = $this->requireChild($ctx);
        $thread = $this->ownedThread((int)$ctx['user']->id, $threadId, (int)$child->id_siswa);
        $message = $this->security->text($message, 'Pesan', 4000);
        $this->ci->komunikasi->addMessage((int)$thread->id, 'parent', (int)$ctx['user']->id, $message);
        $this->ci->komunikasi->updateThreadStatus((int)$thread->id, 'menunggu_sekolah');
        return ['thread_id' => (int)$thread->id, 'status' => 'menunggu_sekolah'];
    }

    public function markBlastRead(array $ctx, int $blastId): void
    {
        $childIds = array_map(static function ($row) { return (int)$row->id_siswa; }, $ctx['children']);
        $classIds = array_values(array_filter(array_map(static function ($row) { return (int)($row->id_kelas ?? 0); }, $ctx['children'])));
        $visible = false;
        foreach ($this->ci->komunikasi->getBlastsForParent((int)$ctx['user']->id, $childIds, $classIds) as $blast) if ((int)$blast->id === $blastId) { $visible = true; break; }
        if (!$visible) throw new Portal_exception('Pengumuman tidak ditemukan untuk akun Anda.', 404, 'NOT_FOUND');
        $this->ci->komunikasi->markBlastRead($blastId, (int)$ctx['user']->id);
    }

    protected function aiThread(int $userId, int $studentId): object
    {
        $row = $this->ci->db->where(['parent_user_id' => $userId, 'id_siswa' => $studentId, 'status' => 'ai_triage'])->order_by('id', 'DESC')->limit(1)->get('parent_threads')->row();
        if ($row) return $row;
        $this->ci->db->insert('parent_threads', [
            'parent_user_id' => $userId, 'id_siswa' => $studentId, 'tujuan' => 'ai_cs', 'kategori' => 'umum',
            'subjek' => 'Layanan NOS Care AI', 'status' => 'ai_triage', 'last_message_at' => date('Y-m-d H:i:s'),
        ]);
        return $this->ci->db->get_where('parent_threads', ['id' => (int)$this->ci->db->insert_id()])->row();
    }

    protected function ownedThread(int $userId, int $threadId, ?int $studentId = null): object
    {
        $thread = $this->ci->komunikasi->getThreadById($threadId);
        if (!$thread || (int)$thread->parent_user_id !== $userId || ($studentId !== null && (int)$thread->id_siswa !== $studentId)) throw new Portal_exception('Percakapan tidak ditemukan.', 404, 'NOT_FOUND');
        return $thread;
    }

    protected function recentCbt(int $studentId, int $limit): array
    {
        $rows = $this->ci->db->select('n.*, j.hasil_tampil, j.tgl_mulai, b.bank_kode, m.nama_mapel')->from('cbt_nilai n')
            ->join('cbt_jadwal j', 'j.id_jadwal=n.id_jadwal', 'left')->join('cbt_bank_soal b', 'b.id_bank=j.id_bank', 'left')->join('master_mapel m', 'm.id_mapel=b.bank_mapel_id', 'left')
            ->where('n.id_siswa', $studentId)->order_by('n.id_nilai', 'DESC')->limit($limit)->get()->result();
        return array_map(static function ($row) {
            $visible = (int)$row->hasil_tampil === 1;
            return ['id_jadwal' => (int)$row->id_jadwal, 'nama_mapel' => $row->nama_mapel, 'tgl_mulai' => $row->tgl_mulai, 'hasil_tampil' => $visible, 'total_nilai' => $visible ? round((float)$row->pg_nilai + (float)$row->kompleks_nilai + (float)$row->jodohkan_nilai + (float)$row->isian_nilai + (float)$row->essai_nilai, 2) : null];
        }, $rows);
    }

    protected function requireChild(array $ctx): object
    {
        if (!$ctx['child']) throw new Portal_exception('Akun ini belum terhubung dengan data siswa.', 404, 'NO_CHILD');
        return $ctx['child'];
    }

    public function childProjection($child): array
    {
        return [
            'id_siswa' => (int)$child->id_siswa, 'nis' => (string)$child->nis, 'nisn' => (string)$child->nisn,
            'nama' => (string)$child->nama, 'jenis_kelamin' => $child->jenis_kelamin ?? null,
            'foto_url' => !empty($child->foto) ? base_url('uploads/foto_siswa/' . $child->foto) : null,
            'id_kelas' => $child->id_kelas ? (int)$child->id_kelas : null, 'nama_kelas' => $child->nama_kelas ?? null,
            'hubungan' => $child->hubungan, 'is_primary' => (int)$child->is_primary === 1,
        ];
    }

    protected function childrenProjection(array $children): array
    {
        return array_map([$this, 'childProjection'], $children);
    }
}
