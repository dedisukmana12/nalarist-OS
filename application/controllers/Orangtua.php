<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Orangtua — NOS Parent Portal & Phone-Verified Claim Account Controller
 */
class Orangtua extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (function_exists('saas_require_feature')) saas_require_feature('orangtua', 'Portal Orang Tua (NOS Parent)');
        $this->load->library(['ion_auth', 'form_validation', 'session']);
        $this->load->helper(['url', 'form']);
        $this->load->model('Orangtua_model', 'orangtua');
    }

    private function outputJson($payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }

    private function requireParent()
    {
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
            exit;
        }
        if (!$this->ion_auth->in_group('orangtua')) {
            redirect('dashboard');
            exit;
        }
    }

    /**
     * Shared context loader for all authenticated Parent Portal pages
     */
    private function getParentContext()
    {
        $user    = $this->ion_auth->user()->row();
        $setting = $this->orangtua->getSetting();
        $tp      = $this->orangtua->getActiveTp();
        $smt     = $this->orangtua->getActiveSmt();
        $idTp    = $tp ? (int)$tp->id_tp : null;
        $idSmt   = $smt ? (int)$smt->id_smt : null;

        $children = $this->orangtua->getChildrenByUserId($user->id, $idTp, $idSmt);

        $reqChild = (int)$this->input->get('child');
        if ($reqChild > 0) {
            foreach ($children as $ch) {
                if ((int)$ch->id_siswa === $reqChild) {
                    $this->session->set_userdata('nos_parent_child_id', $reqChild);
                    break;
                }
            }
        }

        $activeChildId = (int)$this->session->userdata('nos_parent_child_id');
        $activeChild   = null;
        foreach ($children as $ch) {
            if ((int)$ch->id_siswa === $activeChildId) {
                $activeChild = $ch;
                break;
            }
        }
        if (!$activeChild && !empty($children)) {
            $activeChild = $children[0];
            $this->session->set_userdata('nos_parent_child_id', (int)$activeChild->id_siswa);
        }

        return [
            'user'         => $user,
            'setting'      => $setting,
            'tp_active'    => $tp,
            'smt_active'   => $smt,
            'id_tp'        => $idTp ?? 0,
            'id_smt'       => $idSmt ?? 0,
            'children'     => $children,
            'active_child' => $activeChild,
        ];
    }

    /**
     * Parent Portal Dashboard (Tahap 1)
     */
    public function index()
    {
        $this->requireParent();
        $this->load->model('Presensi_model', 'presensi');
        $ctx = $this->getParentContext();
        $activeChild = $ctx['active_child'];

        $stats = $activeChild
            ? $this->orangtua->getChildSummaryStats($activeChild->id_siswa, $activeChild->id_kelas ?? 0, $ctx['id_tp'], $ctx['id_smt'])
            : ['kehadiran_log' => 0, 'tugas_selesai' => 0, 'ujian_selesai' => 0, 'rata_nilai_cbt' => null, 'catatan_count' => 0];

        $todaySchedule = ($activeChild && !empty($activeChild->id_kelas))
            ? $this->orangtua->getTodaySchedule($activeChild->id_kelas, $ctx['id_tp'], $ctx['id_smt'])
            : [];

        $recentCbt = $activeChild
            ? $this->orangtua->getRecentCbtResults($activeChild->id_siswa, 5)
            : [];

        $announcements = $this->orangtua->getRecentAnnouncements(5);
        $gateToday     = $activeChild ? $this->presensi->getChildTodayGateStatus($activeChild->id_siswa) : null;
        $gateMonth     = $activeChild ? $this->presensi->getChildMonthlyGateSummary($activeChild->id_siswa) : null;

        $data = array_merge($ctx, [
            'judul'          => 'Beranda Orang Tua',
            'active_nav'     => 'beranda',
            'stats'          => $stats,
            'today_schedule' => $todaySchedule,
            'recent_cbt'     => $recentCbt,
            'announcements'  => $announcements,
            'gate_today'     => $gateToday,
            'gate_month'     => $gateMonth,
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/dashboard', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Presensi Gerbang Real-Time, Riwayat Kehadiran & Pengajuan Izin/Sakit Digital
     */
    public function kehadiran()
    {
        $this->requireParent();
        $this->load->model('Presensi_model', 'presensi');
        $ctx         = $this->getParentContext();
        $activeChild = $ctx['active_child'];

        $data = array_merge($ctx, [
            'judul'        => 'Kehadiran & Izin Siswa',
            'active_nav'   => 'kehadiran',
            'gate_today'   => $activeChild ? $this->presensi->getChildTodayGateStatus($activeChild->id_siswa) : null,
            'gate_month'   => $activeChild ? $this->presensi->getChildMonthlyGateSummary($activeChild->id_siswa) : null,
            'gate_history' => $activeChild ? $this->presensi->getChildGateHistory($activeChild->id_siswa, 60) : [],
            'izin_list'    => $activeChild ? $this->presensi->getIzinOrtuList($ctx['id_tp'], $ctx['id_smt'], null, null, $activeChild->id_siswa) : [],
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/kehadiran', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    public function ajukan_izin()
    {
        $this->requireParent();
        if ($this->input->method() !== 'post') {
            redirect('orangtua/kehadiran');
            return;
        }
        $this->load->model('Presensi_model', 'presensi');
        $ctx         = $this->getParentContext();
        $user        = $ctx['user'];
        $activeChild = $ctx['active_child'];

        if (!$activeChild) {
            redirect('orangtua/kehadiran');
            return;
        }

        $mulai   = trim((string)$this->input->post('tanggal_mulai', true)) ?: date('Y-m-d');
        $selesai = trim((string)$this->input->post('tanggal_selesai', true)) ?: $mulai;
        if ($selesai < $mulai) {
            $selesai = $mulai;
        }

        $lampiranPath = null;
        if (!empty($_FILES['lampiran_foto']['name'])) {
            $dir = FCPATH . 'uploads/izin_ortu/';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $ext = strtolower(pathinfo($_FILES['lampiran_foto']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'pdf'], true) && (int)$_FILES['lampiran_foto']['size'] <= 3 * 1024 * 1024) {
                $fname = 'izin_' . (int)$activeChild->id_siswa . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                if (@move_uploaded_file($_FILES['lampiran_foto']['tmp_name'], $dir . $fname)) {
                    $lampiranPath = 'uploads/izin_ortu/' . $fname;
                }
            }
        }

        $this->presensi->submitIzinOrtu([
            'id_tp'                 => $ctx['id_tp'],
            'id_smt'                => $ctx['id_smt'],
            'id_siswa'              => (int)$activeChild->id_siswa,
            'id_kelas'              => $activeChild->id_kelas ?: null,
            'tanggal_mulai'         => $mulai,
            'tanggal_selesai'       => $selesai,
            'jenis_izin'            => trim((string)$this->input->post('jenis_izin', true)) ?: 'sakit',
            'keterangan'            => trim((string)$this->input->post('keterangan', true)) ?: 'Permohonan izin dari Orang Tua',
            'lampiran_foto'         => $lampiranPath,
            'diajukan_oleh_user_id' => $user ? (int)$user->id : null,
            'auto_approve'          => false,
        ]);

        $this->session->set_flashdata('parent_flash', 'Permohonan izin/sakit berhasil dikirim dan menunggu verifikasi Guru Piket / Wali Kelas.');
        redirect('orangtua/kehadiran');
    }

    /**
     * Tahap 2: Monitoring Materi, Tugas & Riwayat Kehadiran Anak
     */
    public function akademik()
    {
        $this->requireParent();
        $ctx = $this->getParentContext();
        $activeChild = $ctx['active_child'];

        $materiList = ($activeChild && !empty($activeChild->id_kelas))
            ? $this->orangtua->getChildMateriTugas($activeChild->id_siswa, $activeChild->id_kelas, $ctx['id_tp'], $ctx['id_smt'], '1')
            : [];

        $tugasList = ($activeChild && !empty($activeChild->id_kelas))
            ? $this->orangtua->getChildMateriTugas($activeChild->id_siswa, $activeChild->id_kelas, $ctx['id_tp'], $ctx['id_smt'], '2')
            : [];

        $attendanceLogs = $activeChild
            ? $this->orangtua->getChildAttendanceLogs($activeChild->id_siswa, 60)
            : [];

        $data = array_merge($ctx, [
            'judul'           => 'Akademik & Kehadiran',
            'active_nav'      => 'akademik',
            'materi_list'     => $materiList,
            'tugas_list'      => $tugasList,
            'attendance_logs' => $attendanceLogs,
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/akademik', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Tahap 2: Jadwal Ujian CBT, Hasil CBT, & Rekap Nilai Rapor
     */
    public function ujian()
    {
        $this->requireParent();
        $ctx = $this->getParentContext();
        $activeChild = $ctx['active_child'];

        $cbtResults = $activeChild
            ? $this->orangtua->getRecentCbtResults($activeChild->id_siswa, 50)
            : [];

        $upcomingExams = ($activeChild && !empty($activeChild->id_kelas))
            ? $this->orangtua->getChildUpcomingExams($activeChild->id_kelas, $ctx['id_tp'], $ctx['id_smt'])
            : [];

        $raporScores = $activeChild
            ? $this->orangtua->getChildRaporScores($activeChild->id_siswa, $ctx['id_tp'], $ctx['id_smt'])
            : ['pts' => [], 'akhir' => []];

        $data = array_merge($ctx, [
            'judul'          => 'Ujian & Nilai',
            'active_nav'     => 'ujian',
            'cbt_results'    => $cbtResults,
            'upcoming_exams' => $upcomingExams,
            'rapor_scores'   => $raporScores,
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/ujian', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Tahap 3: Pantauan Kedisiplinan, Prestasi & Tindak Lanjut BK/Kesiswaan Anak
     */
    public function kedisiplinan()
    {
        $this->requireParent();
        $this->load->model('Kedisiplinan_model', 'disiplin');
        $ctx = $this->getParentContext();
        $activeChild = $ctx['active_child'];

        $summary = $activeChild
            ? $this->disiplin->getChildDisciplineSummary($activeChild->id_siswa, $ctx['id_tp'], $ctx['id_smt'])
            : ['poin_pelanggaran' => 0, 'poin_prestasi' => 0, 'catatan' => [], 'tindak_lanjut' => [], 'catatan_wali' => []];

        $data = array_merge($ctx, [
            'judul'      => 'Kedisiplinan & Prestasi',
            'active_nav' => 'kedisiplinan',
            'disiplin'   => $summary,
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/kedisiplinan', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Fase C: Portal Keuangan Orang Tua (Tagihan, Saldo Deposit, QRIS/DANA, Upload Bukti & Transparansi Kas Kelas)
     */
    public function keuangan()
    {
        $this->requireParent();
        $this->load->model('Keuangan_model', 'keu');
        $ctx         = $this->getParentContext();
        $activeChild = $ctx['active_child'];
        $cfg         = $this->keu->getConfig();

        $fin = $activeChild
            ? $this->keu->getParentFinanceSummary($activeChild->id_siswa, $ctx['id_tp'], $ctx['id_smt'])
            : ['total_tunggakan' => 0, 'saldo_deposit' => 0, 'open_count' => 0, 'lunas_count' => 0, 'open_labels' => [], 'tagihan' => []];

        $transactions = $activeChild ? $this->keu->getStudentTransactions($activeChild->id_siswa, 50) : [];

        $allMetodes = $this->keu->getMetode(true);
        $metodesOrtu = array_values(array_filter($allMetodes, function ($m) {
            return (int)$m->tampil_di_ortu === 1;
        }));

        $sukarelaItems = array_values(array_filter($this->keu->getItems(true), function ($it) {
            return $it->sifat_tagihan === 'sukarela';
        }));

        $showKasKelas = (($cfg['kas_kelas_aktif'] ?? '1') === '1') && (($cfg['ortu_lihat_kas_kelas'] ?? '1') === '1') && $activeChild && !empty($activeChild->id_kelas);
        $kasSummary   = $showKasKelas ? $this->keu->getKasKelasSummary($activeChild->id_kelas, $ctx['id_tp'], $ctx['id_smt']) : null;
        $kasMutasi    = $showKasKelas ? $this->keu->getKasKelasMutasi($activeChild->id_kelas, $ctx['id_tp'], $ctx['id_smt'], 50) : [];

        $data = array_merge($ctx, [
            'judul'          => 'Keuangan & Pembayaran',
            'active_nav'     => 'keuangan',
            'fin'            => $fin,
            'transactions'   => $transactions,
            'metodes'        => $metodesOrtu,
            'sukarela_items' => $sukarelaItems,
            'show_kas_kelas' => $showKasKelas,
            'kas_summary'    => $kasSummary,
            'kas_mutasi'     => $kasMutasi,
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/keuangan', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    public function keuangan_upload_bukti()
    {
        $this->requireParent();
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $this->load->model('Keuangan_model', 'keu');
        $ctx         = $this->getParentContext();
        $user        = $ctx['user'];
        $activeChild = $ctx['active_child'];

        if (!$activeChild) {
            $this->outputJson(['status' => false, 'message' => 'Data anak tidak ditemukan.']);
            return;
        }

        if (empty($_FILES['bukti_file']['name'])) {
            $this->outputJson(['status' => false, 'message' => 'Silakan unggah gambar/PDF bukti pembayaran terlebih dahulu.']);
            return;
        }

        $dir = FCPATH . 'uploads/keuangan/bukti/';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $ext = strtolower(pathinfo($_FILES['bukti_file']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'pdf'], true)) {
            $this->outputJson(['status' => false, 'message' => 'Format bukti harus PNG/JPG/WEBP/PDF.']);
            return;
        }
        if ((int)$_FILES['bukti_file']['size'] > 3 * 1024 * 1024) {
            $this->outputJson(['status' => false, 'message' => 'Ukuran bukti bayar maksimal 3 MB.']);
            return;
        }

        $fname = 'ortu_' . $activeChild->id_siswa . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        if (!move_uploaded_file($_FILES['bukti_file']['tmp_name'], $dir . $fname)) {
            $this->outputJson(['status' => false, 'message' => 'Gagal menyimpan file bukti bayar.']);
            return;
        }

        $tagihanIds = $this->input->post('tagihan_ids');
        $sukarelaIn = $this->input->post('sukarela');
        if ((is_array($tagihanIds) && !empty($tagihanIds)) || (is_array($sukarelaIn) && !empty($sukarelaIn))) {
            $sukarela = [];
            if (is_array($sukarelaIn)) {
                foreach ($sukarelaIn as $iid => $nom) {
                    $v = (float)preg_replace('/[^0-9.]/', '', (string)$nom);
                    if ($v > 0) {
                        $sukarela[(int)$iid] = $v;
                    }
                }
            }
            $resBatch = $this->keu->submitParentPaymentBatch([
                'id_siswa'    => (int)$activeChild->id_siswa,
                'tagihan_ids' => is_array($tagihanIds) ? $tagihanIds : [],
                'sukarela'    => $sukarela,
                'metode_id'   => (int)$this->input->post('metode_id'),
                'bukti_file'  => 'uploads/keuangan/bukti/' . $fname,
                'catatan'     => trim((string)$this->input->post('catatan', true)),
                'user_id'     => (int)$user->id,
                'id_tp'       => $ctx['id_tp'],
                'id_smt'      => $ctx['id_smt'],
            ]);
            $this->outputJson($resBatch);
            return;
        }

        $res = $this->keu->submitParentPaymentNotify([
            'id_siswa'      => (int)$activeChild->id_siswa,
            'tagihan_id'    => (int)$this->input->post('tagihan_id'),
            'item_id'       => (int)$this->input->post('item_id'),
            'metode_id'     => (int)$this->input->post('metode_id'),
            'nominal_bayar' => (float)preg_replace('/[^0-9.]/', '', (string)$this->input->post('nominal_bayar')),
            'bukti_file'    => 'uploads/keuangan/bukti/' . $fname,
            'catatan'       => trim((string)$this->input->post('catatan', true)),
            'user_id'       => (int)$user->id,
            'id_tp'         => $ctx['id_tp'],
            'id_smt'        => $ctx['id_smt'],
        ]);

        $this->outputJson($res);
    }

    public function keuangan_kwitansi($txId = 0)
    {
        $this->requireParent();
        $this->load->model('Keuangan_model', 'keu');
        $ctx = $this->getParentContext();

        $tx = $this->keu->getReceiptById((int)$txId);
        if (!$tx || $tx->status !== 'sah') {
            show_404();
            return;
        }

        // Strict ownership check: tx must belong to one of this parent's children!
        $owns = false;
        foreach ($ctx['children'] as $ch) {
            if ((int)$ch->id_siswa === (int)$tx->id_siswa) {
                $owns = true;
                break;
            }
        }
        if (!$owns) {
            show_error('Akses ditolak.', 403);
            return;
        }

        $this->load->view('keuangan/kwitansi.php', [
            'tx'      => $tx,
            'setting' => $ctx['setting'],
        ]);
    }

    /**
     * Tahap 4: NOS Care AI CS + Chat 2-Arah Sekolah + Pesan Blast Sekolah
     */
    public function layanan()
    {
        $this->requireParent();
        $this->load->model('Komunikasi_model', 'komunikasi');
        $ctx = $this->getParentContext();
        $user = $ctx['user'];
        $activeChild = $ctx['active_child'];

        $aiThread = $this->komunikasi->getOrCreateAiThread($user->id, $activeChild ? $activeChild->id_siswa : null);
        $aiMsgs   = $this->komunikasi->getMessages($aiThread->id, 60);

        $childIds = [];
        $classIds = [];
        foreach ($ctx['children'] as $ch) {
            $childIds[] = (int)$ch->id_siswa;
            if (!empty($ch->id_kelas)) {
                $classIds[] = (int)$ch->id_kelas;
            }
        }

        $schoolThreads = $this->komunikasi->getParentSchoolThreads($user->id);
        $blasts        = $this->komunikasi->getBlastsForParent($user->id, $childIds, $classIds);

        $data = array_merge($ctx, [
            'judul'          => 'NOS Care & Komunikasi',
            'active_nav'     => 'layanan',
            'ai_thread'      => $aiThread,
            'ai_messages'    => $aiMsgs,
            'school_threads' => $schoolThreads,
            'blasts'         => $blasts,
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/layanan', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Tahap 4: POST JSON — Send message to NOS Care AI CS (Tier-1 Triage before School)
     */
    public function layanan_ai_send()
    {
        $this->requireParent();
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $this->load->model('Komunikasi_model', 'komunikasi');
        $this->load->model('Kedisiplinan_model', 'disiplin');
        $this->load->model('Keuangan_model', 'keu');
        $this->load->library('MantaAiClient');

        $ctx         = $this->getParentContext();
        $user        = $ctx['user'];
        $activeChild = $ctx['active_child'];
        $setting     = $ctx['setting'];

        $message = trim((string)$this->input->post('message', true));
        if ($message === '') {
            $this->outputJson(['status' => false, 'message' => 'Pesan tidak boleh kosong.']);
            return;
        }
        if (mb_strlen($message) > 2000) {
            $this->outputJson(['status' => false, 'message' => 'Pesan maksimal 2.000 karakter.']);
            return;
        }

        $aiThread = $this->komunikasi->getOrCreateAiThread($user->id, $activeChild ? $activeChild->id_siswa : null);
        $this->komunikasi->addMessage($aiThread->id, 'parent', $user->id, $message);

        // Build strictly isolated Parent CS context (School FAQ + ONLY this parent's active child + payment methods)
        $faqs = $this->komunikasi->getFaqs(true);
        $faqText = '';
        foreach ($faqs as $f) {
            $faqText .= "- [{$f->kategori}] T: {$f->pertanyaan} | J: {$f->jawaban}\n";
        }

        $metodes = $this->keu->getMetode(true);
        $metodeLines = [];
        foreach ($metodes as $m) {
            if ((int)$m->tampil_di_ortu === 1) {
                $metodeLines[] = "- {$m->nama} ({$m->tipe}): " . ($m->nomor_tujuan ?: '-') . ($m->atas_nama ? " a.n. {$m->atas_nama}" : '');
            }
        }
        $metodeText = !empty($metodeLines) ? implode("\n", $metodeLines) : 'Hubungi Bendahara Sekolah.';

        $childBlock = 'Belum ada anak tertaut.';
        if ($activeChild) {
            $stats = $this->orangtua->getChildSummaryStats($activeChild->id_siswa, $activeChild->id_kelas ?? 0, $ctx['id_tp'], $ctx['id_smt']);
            $disc  = $this->disiplin->getChildDisciplineSummary($activeChild->id_siswa, $ctx['id_tp'], $ctx['id_smt']);
            $fin   = $this->keu->getParentFinanceSummary($activeChild->id_siswa, $ctx['id_tp'], $ctx['id_smt']);
            $openBills = !empty($fin['open_labels']) ? implode('; ', array_slice($fin['open_labels'], 0, 6)) : 'Tidak ada tunggakan.';
            $childBlock = "Nama Anak: {$activeChild->nama}, Kelas: " . ($activeChild->nama_kelas ?: '-') .
                ", Log Kehadiran/Materi: {$stats['kehadiran_log']}, Tugas Selesai: {$stats['tugas_selesai']}" .
                ", Rata-rata CBT: " . ($stats['rata_nilai_cbt'] !== null ? $stats['rata_nilai_cbt'] : 'belum ada') .
                ", Poin Pelanggaran: {$disc['poin_pelanggaran']}, Poin Prestasi: {$disc['poin_prestasi']}" .
                ", Total Sisa Tagihan: Rp " . number_format($fin['total_tunggakan'], 0, ',', '.') .
                ", Saldo Deposit/Kelebihan Bayar: Rp " . number_format($fin['saldo_deposit'], 0, ',', '.') .
                ", Rincian Tagihan Terbuka: {$openBills}";
        }

        $schoolName = !empty($setting->sekolah) ? $setting->sekolah : 'Sekolah';
        $systemPrompt = "Anda adalah NOS Care, asisten layanan pelanggan (Customer Service AI) resmi untuk orang tua di {$schoolName}.\n" .
            "ATURAN KETAT:\n" .
            "1. Jawab sopan, ringkas, jelas dalam Bahasa Indonesia.\n" .
            "2. Gunakan informasi FAQ Sekolah, metode pembayaran resmi, dan ringkasan data anak milik orang tua ini saja. JANGAN pernah mengarang kebijakan atau menyebut data siswa lain.\n" .
            "3. Untuk pembayaran transfer/QRIS/DANA, arahkan orang tua ke menu Keuangan di Portal Orang Tua untuk melihat kode QRIS/rekening dan mengunggah bukti pembayaran.\n" .
            "4. Jika orang tua mengajukan izin resmi tidak masuk, keluhan/komplain, masalah kedisiplinan/konseling BK, atau keringanan biaya, sarankan dengan ramah agar menekan tombol 'Sambungkan ke Petugas Sekolah'.\n\n" .
            "DATA ANAK ORANG TUA INI:\n{$childBlock}\n\n" .
            "METODE PEMBAYARAN RESMI SEKOLAH:\n{$metodeText}\n\n" .
            "FAQ & SOP SEKOLAH:\n{$faqText}";

        $history = $this->komunikasi->getMessages($aiThread->id, 12);
        $apiMessages = [['role' => 'system', 'content' => $systemPrompt]];
        foreach ($history as $h) {
            $apiMessages[] = [
                'role'    => ($h->sender_type === 'parent') ? 'user' : 'assistant',
                'content' => (string)$h->message,
            ];
        }

        $replyText = '';
        $activeCfg = $this->mantaaiclient->getActiveConfig();
        $canCallAi = ($activeCfg['provider'] === 'custom') || !MantaAiClient::isPlaceholderKey($activeCfg['api_key']);

        if ($canCallAi) {
            try {
                $aiRes = $this->mantaaiclient->chat($apiMessages, ['temperature' => 0.35, 'max_tokens' => 700]);
                $replyText = trim((string)($aiRes['reply'] ?? ''));
            } catch (Exception $e) {
                $replyText = '';
            }
        }

        // Graceful FAQ fallback when AI API is unavailable/unconfigured
        if ($replyText === '') {
            $qLower = mb_strtolower($message);
            $matchedFaq = null;
            foreach ($faqs as $f) {
                $words = preg_split('/\s+/', mb_strtolower($f->pertanyaan . ' ' . $f->kategori));
                foreach ($words as $w) {
                    if (mb_strlen($w) >= 4 && mb_strpos($qLower, $w) !== false) {
                        $matchedFaq = $f;
                        break 2;
                    }
                }
            }
            if ($matchedFaq) {
                $replyText = $matchedFaq->jawaban . "\n\nJika masih memerlukan bantuan lanjutan, silakan klik tombol \"Sambungkan ke Petugas Sekolah\" di bawah.";
            } else {
                $replyText = "Terima kasih telah menghubungi NOS Care {$schoolName}. Pertanyaan Anda memerlukan penanganan langsung dari pihak sekolah. Silakan klik tombol \"Sambungkan ke Petugas Sekolah\" untuk meneruskan percakapan ini ke Wali Kelas, Guru BK, Waka Kesiswaan, atau Admin.";
            }
        }

        $this->komunikasi->addMessage($aiThread->id, 'ai_cs', null, $replyText);

        // Suggest escalation if sensitive/actionable keywords detected
        $escalateHint = (bool)preg_match('/(izin|sakit|keluhan|komplain|konseling|bk|panggilan|sp1|sp2|sp3|biaya|spp|surat|bertemu|hubungi|wali kelas|admin)/i', $message);

        $this->outputJson([
            'status'             => true,
            'thread_id'          => (int)$aiThread->id,
            'reply'              => $replyText,
            'escalate_suggested' => $escalateHint,
        ]);
    }

    /**
     * Tahap 4: POST JSON — Escalate AI CS conversation to School Staff (Human Handoff)
     */
    public function layanan_eskalasi()
    {
        $this->requireParent();
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $this->load->model('Komunikasi_model', 'komunikasi');
        $ctx         = $this->getParentContext();
        $user        = $ctx['user'];
        $activeChild = $ctx['active_child'];

        $tujuan   = trim((string)$this->input->post('tujuan', true)) ?: 'wali_kelas';
        $kategori = trim((string)$this->input->post('kategori', true)) ?: 'umum';
        $subjek   = trim((string)$this->input->post('subjek', true));
        $catatan  = trim((string)$this->input->post('catatan', true));

        $aiThread = $this->komunikasi->getOrCreateAiThread($user->id, $activeChild ? $activeChild->id_siswa : null);
        if ($catatan !== '') {
            $this->komunikasi->addMessage($aiThread->id, 'parent', $user->id, $catatan);
        }

        $msgs = $this->komunikasi->getMessages($aiThread->id, 10);
        $summaryLines = [];
        foreach (array_slice($msgs, -6) as $m) {
            $who = ($m->sender_type === 'parent') ? 'Orang Tua' : (($m->sender_type === 'ai_cs') ? 'NOS Care AI' : 'Sekolah');
            $summaryLines[] = $who . ': ' . mb_substr(preg_replace('/\s+/', ' ', strip_tags($m->message)), 0, 160);
        }
        $aiSummary = !empty($summaryLines) ? implode("\n", $summaryLines) : 'Eskalasi langsung oleh orang tua.';

        if ($subjek === '') {
            $subjek = 'Layanan Orang Tua' . ($activeChild ? ' (' . $activeChild->nama . ')' : '');
        }

        $ok = $this->komunikasi->escalateThread($aiThread->id, $user->id, $tujuan, $kategori, $subjek, $aiSummary);
        $this->outputJson([
            'status'  => $ok,
            'message' => $ok ? 'Percakapan berhasil diteruskan ke petugas sekolah.' : 'Gagal meneruskan percakapan.',
        ]);
    }

    public function layanan_thread_messages($threadId = 0)
    {
        $this->requireParent();
        $this->load->model('Komunikasi_model', 'komunikasi');
        $user   = $this->ion_auth->user()->row();
        $thread = $this->komunikasi->getThreadById((int)$threadId);

        if (!$thread || (int)$thread->parent_user_id !== (int)$user->id) {
            $this->outputJson(['status' => false, 'message' => 'Percakapan tidak ditemukan.'], 404);
            return;
        }

        $this->outputJson([
            'status'   => true,
            'thread'   => $thread,
            'messages' => $this->komunikasi->getMessages($thread->id, 100),
        ]);
    }

    public function layanan_send_reply()
    {
        $this->requireParent();
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $this->load->model('Komunikasi_model', 'komunikasi');
        $user     = $this->ion_auth->user()->row();
        $threadId = (int)$this->input->post('thread_id');
        $message  = trim((string)$this->input->post('message', true));

        $thread = $this->komunikasi->getThreadById($threadId);
        if (!$thread || (int)$thread->parent_user_id !== (int)$user->id) {
            $this->outputJson(['status' => false, 'message' => 'Percakapan tidak ditemukan.'], 404);
            return;
        }
        if ($message === '') {
            $this->outputJson(['status' => false, 'message' => 'Pesan tidak boleh kosong.']);
            return;
        }

        $this->komunikasi->addMessage($threadId, 'parent', $user->id, $message);
        $this->komunikasi->updateThreadStatus($threadId, 'menunggu_sekolah');
        $this->outputJson(['status' => true, 'message' => 'Pesan terkirim ke sekolah.']);
    }

    public function layanan_mark_blast_read()
    {
        $this->requireParent();
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false], 405);
            return;
        }
        $this->load->model('Komunikasi_model', 'komunikasi');
        $user    = $this->ion_auth->user()->row();
        $blastId = (int)$this->input->post('blast_id');
        if ($blastId > 0) {
            $this->komunikasi->markBlastRead($blastId, $user->id);
        }
        $this->outputJson(['status' => true]);
    }

    /**
     * Tahap 2: Feed Pengumuman Sekolah Lengkap
     */
    public function pengumuman()
    {
        $this->requireParent();
        $ctx = $this->getParentContext();

        $data = array_merge($ctx, [
            'judul'         => 'Pengumuman Sekolah',
            'active_nav'    => 'pengumuman',
            'announcements' => $this->orangtua->getRecentAnnouncements(30),
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/pengumuman', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Switch active child safely (must belong to logged-in parent)
     */
    public function switch_child($idSiswa = 0)
    {
        $this->requireParent();
        $user = $this->ion_auth->user()->row();
        $idSiswa = (int)$idSiswa;

        $children = $this->orangtua->getChildrenByUserId($user->id);
        foreach ($children as $ch) {
            if ((int)$ch->id_siswa === $idSiswa) {
                $this->session->set_userdata('nos_parent_child_id', $idSiswa);
                break;
            }
        }
        redirect('orangtua');
    }

    /**
     * Public Claim Account page (Self-Registration via Parent Phone + Child NIS/NISN)
     */
    public function aktivasi()
    {
        if ($this->ion_auth->logged_in()) {
            redirect($this->ion_auth->in_group('orangtua') ? 'orangtua' : 'dashboard');
            return;
        }

        $data = [
            'setting' => $this->orangtua->getSetting(),
        ];

        $this->load->view('_templates/auth/_header', $data);
        $this->load->view('members/orangtua/aktivasi', $data);
        $this->load->view('_templates/auth/_footer');
    }

    /**
     * Process Claim Account POST request (JSON)
     */
    public function proses_aktivasi()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $rawPhone   = trim((string)$this->input->post('phone', true));
        $nisInput   = trim((string)$this->input->post('nis_nisn', true));
        $tglLahir   = trim((string)$this->input->post('tanggal_lahir', true));
        $password   = (string)$this->input->post('password');
        $passConf   = (string)$this->input->post('password_confirm');

        $normPhone = $this->orangtua->normalizePhone($rawPhone);
        if (strlen($normPhone) < 9 || strlen($normPhone) > 16) {
            $this->outputJson(['status' => false, 'message' => 'Nomor HP tidak valid. Gunakan format seperti 081234567890.']);
            return;
        }

        if ($nisInput === '') {
            $this->outputJson(['status' => false, 'message' => 'Masukkan NIS atau NISN anak untuk verifikasi.']);
            return;
        }

        if (strlen($password) < 6) {
            $this->outputJson(['status' => false, 'message' => 'Password minimal 6 karakter.']);
            return;
        }

        if ($password !== $passConf) {
            $this->outputJson(['status' => false, 'message' => 'Konfirmasi password tidak cocok.']);
            return;
        }

        // Check if phone already registered as username
        if ($this->ion_auth->username_check($normPhone)) {
            $this->outputJson([
                'status'  => false,
                'message' => 'Nomor HP ini sudah aktif. Silakan masuk di halaman Login atau hubungi Admin jika lupa password.',
            ]);
            return;
        }

        // Find all students linked to this parent phone
        $matchedStudents = $this->orangtua->findStudentsByParentPhone($normPhone);
        if (empty($matchedStudents)) {
            $this->outputJson([
                'status'  => false,
                'message' => 'Nomor HP belum terdaftar pada data siswa sekolah. Hubungi Tata Usaha / Admin untuk memperbarui nomor HP orang tua.',
            ]);
            return;
        }

        // Verify NIS/NISN (and birth date if stored in DB)
        $verified = false;
        $parentName = '';
        foreach ($matchedStudents as $st) {
            $nisMatch = (trim((string)$st->nis) !== '' && trim((string)$st->nis) === $nisInput)
                     || (trim((string)$st->nisn) !== '' && ltrim(trim((string)$st->nisn), '0') === ltrim($nisInput, '0'));
            if ($nisMatch) {
                $dbDob = trim((string)$st->tanggal_lahir);
                if ($dbDob !== '' && $dbDob !== '0000-00-00') {
                    if ($tglLahir === '' || $tglLahir !== $dbDob) {
                        $this->outputJson([
                            'status'  => false,
                            'message' => 'Tanggal lahir anak tidak sesuai dengan data sekolah.',
                        ]);
                        return;
                    }
                }
                $verified = true;
                if ($parentName === '' && !empty($st->matched_parent_name)) {
                    $parentName = $st->matched_parent_name;
                }
                break;
            }
        }

        if (!$verified) {
            $this->outputJson([
                'status'  => false,
                'message' => 'NIS / NISN anak tidak cocok dengan nomor HP orang tua tersebut.',
            ]);
            return;
        }

        if ($parentName === '') {
            $parentName = 'Orang Tua ' . $matchedStudents[0]->nama;
        }

        $groupId = $this->orangtua->getOrangtuaGroupId();
        $email   = $normPhone . '@parent.nos.local';
        $extra   = [
            'first_name' => substr($parentName, 0, 50),
            'last_name'  => '',
            'phone'      => $normPhone,
            'company'    => 'Orang Tua Siswa',
        ];

        $userId = $this->ion_auth->register($normPhone, $password, $email, $extra, [$groupId]);
        if (!$userId) {
            $this->outputJson([
                'status'  => false,
                'message' => 'Gagal membuat akun: ' . strip_tags((string)$this->ion_auth->errors()),
            ]);
            return;
        }

        // Ensure active=1
        $this->db->where('id', (int)$userId)->update('users', ['active' => 1]);

        // Link ALL matched children to this parent user
        foreach ($matchedStudents as $idx => $st) {
            $this->orangtua->linkParentToStudent(
                $userId,
                $st->id_siswa,
                $st->matched_hubungan ?? 'wali',
                $idx === 0 ? 1 : 0
            );
        }

        $this->outputJson([
            'status'   => true,
            'message'  => 'Akun Orang Tua berhasil diaktifkan dan terhubung dengan ' . count($matchedStudents) . ' siswa. Silakan masuk dengan Nomor HP dan password Anda.',
            'redirect' => base_url('auth'),
        ]);
    }
}
