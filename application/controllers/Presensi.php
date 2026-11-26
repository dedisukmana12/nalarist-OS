<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Presensi Controller
 * Presensi Terpadu QR/Barcode (Gerbang & KBM Kelas) + WhatsApp — Fase 1 & 2
 */
class Presensi extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (function_exists('saas_require_feature')) saas_require_feature('presensi', 'Presensi Terpadu & WhatsApp');
        $this->load->library(['ion_auth', 'session']);
        $isCliCron = is_cli() && strtolower((string)$this->uri->segment(2)) === 'cron_wa';
        if (!$isCliCron) {
            if (!$this->ion_auth->logged_in()) {
                redirect('auth', 'refresh');
                return;
            }
            if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('kesiswaan') && !$this->ion_auth->in_group('bk')) {
                redirect('dashboard');
                return;
            }
        }
        $this->load->helper(['url', 'form']);
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Presensi_model', 'presensi');
    }

    private function outputJson(array $data, int $code = 200): void
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function canManage(): bool
    {
        if ($this->ion_auth->is_admin() || $this->ion_auth->in_group('kesiswaan')) {
            return true;
        }
        $user = $this->ion_auth->user()->row();
        $ctx  = $this->tpCtx();
        $guru = $this->dashboard->getDataGuruByUserId($user->id, $ctx['id_tp'], $ctx['id_smt']);
        return $guru && in_array((int)($guru->id_jabatan ?? 0), [1, 2, 6], true);
    }

    private function tpCtx(): array
    {
        $tp  = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        return ['tp' => $tp, 'smt' => $smt, 'id_tp' => $tp ? (int)$tp->id_tp : 0, 'id_smt' => $smt ? (int)$smt->id_smt : 0];
    }

    private function renderView(string $view, array $data): void
    {
        $user = $this->ion_auth->user()->row();
        $data['user']       = $user;
        $data['setting']    = $this->dashboard->getSetting();
        $data['tp']         = $this->dashboard->getTahun();
        $data['tp_active']  = $this->dashboard->getTahunActive();
        $data['smt']        = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        if ($this->ion_auth->is_admin()) {
            $data['profile'] = $this->dashboard->getProfileAdmin($user->id);
            $this->load->view('_templates/dashboard/_header.php', $data);
            $this->load->view($view, $data);
            $this->load->view('_templates/dashboard/_footer.php');
        } else {
            $idTp  = $data['tp_active'] ? (int)$data['tp_active']->id_tp : 0;
            $idSmt = $data['smt_active'] ? (int)$data['smt_active']->id_smt : 0;
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $idTp, $idSmt);
            $this->load->view('members/guru/templates/header.php', $data);
            $this->load->view($view, $data);
            $this->load->view('members/guru/templates/footer.php');
        }
    }

    public function index()
    {
        redirect('presensi/gerbang');
    }

    // --------------------------------------------------------------- GERBANG

    public function gerbang()
    {
        $ctx     = $this->tpCtx();
        $idKelas = (int)$this->input->get('kelas');
        $today   = date('Y-m-d');

        $this->renderView('presensi/gerbang.php', [
            'judul'        => 'Scanner Gerbang (Piket / TU)',
            'subjudul'     => 'Pemindaian Kartu Pelajar QR/Barcode (Masuk Pagi, Izin Pulang Cepat, Pulang Sore) & Cut-Off Kehadiran',
            'today_cfg'    => $this->presensi->getDayConfig($today),
            'default_mode' => $this->presensi->getDefaultScanModeNow(),
            'stats'        => $this->presensi->getTodayGateStats($ctx['id_tp'], $ctx['id_smt'], $today),
            'recent_logs'  => $this->presensi->getRecentGateLogs($today, 60, $idKelas ?: null),
            'unscanned'    => $this->presensi->getUnscannedStudents($ctx['id_tp'], $ctx['id_smt'], $today, $idKelas ?: null),
            'kelas_list'   => $this->presensi->getActiveClassesWithTokensAndOfficers($ctx['id_tp'], $ctx['id_smt']),
            'filter_kelas' => $idKelas,
        ]);
    }

    public function scan_gerbang()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx  = $this->tpCtx();
        $user = $this->ion_auth->user()->row();
        $res  = $this->presensi->processGateScan([
            'id_tp'           => $ctx['id_tp'],
            'id_smt'          => $ctx['id_smt'],
            'raw_code'        => trim((string)$this->input->post('raw_code', true)),
            'id_siswa'        => (int)$this->input->post('id_siswa'),
            'jenis'           => trim((string)$this->input->post('jenis', true)) ?: 'masuk',
            'metode'          => trim((string)$this->input->post('metode', true)) ?: 'qr_scan',
            'status_izin'     => trim((string)$this->input->post('status_izin', true)) ?: 'izin_sakit',
            'alasan'          => trim((string)$this->input->post('alasan', true)),
            'penjemput'       => trim((string)$this->input->post('penjemput', true)),
            'petugas_user_id' => $user ? (int)$user->id : 0,
            'device'          => (string)$this->input->user_agent(),
        ]);
        $res['stats'] = $this->presensi->getTodayGateStats($ctx['id_tp'], $ctx['id_smt'], date('Y-m-d'));
        $this->outputJson($res);
    }

    public function search_siswa()
    {
        $ctx     = $this->tpCtx();
        $q       = trim((string)$this->input->get('q', true));
        $idKelas = (int)$this->input->get('kelas');
        if ($q === '' && !$idKelas) {
            $this->outputJson(['status' => true, 'items' => []]);
            return;
        }
        $rows = array_slice($this->presensi->getStudentsForCards($ctx['id_tp'], $ctx['id_smt'], $idKelas ?: null, null, $q), 0, 15);
        $items = [];
        foreach ($rows as $r) {
            $items[] = [
                'id_siswa'   => (int)$r->id_siswa,
                'nama'       => $r->nama,
                'nis'        => $r->nis,
                'nama_kelas' => $r->nama_kelas ?: '-',
            ];
        }
        $this->outputJson(['status' => true, 'items' => $items]);
    }

    public function konfirmasi_cutoff()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx  = $this->tpCtx();
        $user = $this->ion_auth->user()->row();
        $aksi = trim((string)$this->input->post('aksi', true)) ?: 'alfa';

        if ($aksi === 'izin_manual') {
            $idSiswa    = (int)$this->input->post('id_siswa');
            $statusIzin = trim((string)$this->input->post('status_izin', true)) ?: 'izin_sakit';
            $alasan     = trim((string)$this->input->post('alasan', true)) ?: 'Dicatat Guru Piket';
            $ok = $this->presensi->recordManualStatusPiket($idSiswa, $statusIzin, $alasan, $ctx['id_tp'], $ctx['id_smt'], $user ? (int)$user->id : 0, date('Y-m-d'));
            $this->outputJson(['status' => $ok, 'message' => $ok ? 'Status izin/sakit berhasil dicatat.' : 'Siswa sudah tercatat hari ini.']);
            return;
        }

        $ids = $this->input->post('siswa_ids');
        if (!is_array($ids)) {
            $single = (int)$this->input->post('id_siswa');
            $ids = $single > 0 ? [$single] : [];
        }
        $queueWa = (int)$this->input->post('kirim_wa') !== 0;
        $res = $this->presensi->confirmCutOffAlfa($ids, $ctx['id_tp'], $ctx['id_smt'], $user ? (int)$user->id : 0, $queueWa);
        $this->outputJson([
            'status'  => true,
            'marked'  => $res['marked'],
            'wa'      => $res['wa_queued'],
            'message' => "{$res['marked']} siswa dikonfirmasi belum hadir ({$res['wa_queued']} notifikasi WA dijadwalkan).",
        ]);
    }

    public function cetak_izin_keluar($id = 0)
    {
        $idLog = (int)$id ?: (int)$this->input->get('id');
        $log   = $this->presensi->getGateLogDetail($idLog);
        if (!$log) {
            show_404();
            return;
        }
        $this->load->view('presensi/cetak_izin_keluar.php', [
            'setting' => $this->dashboard->getSetting(),
            'log'     => $log,
        ]);
    }

    // ------------------------------------------------------------- IZIN ORTU

    public function izin_ortu()
    {
        $ctx     = $this->tpCtx();
        $status  = trim((string)$this->input->get('status', true));
        $idKelas = (int)$this->input->get('kelas');

        $this->renderView('presensi/izin_ortu.php', [
            'judul'         => 'Izin / Sakit Siswa & Pengajuan Orang Tua',
            'subjudul'      => 'Verifikasi surat izin/sakit dari NOS Parent dan pencatatan izin manual Guru Piket / Wali Kelas',
            'izin_list'     => $this->presensi->getIzinOrtuList($ctx['id_tp'], $ctx['id_smt'], $status ?: null, $idKelas ?: null),
            'kelas_list'    => $this->presensi->getActiveClassesWithTokensAndOfficers($ctx['id_tp'], $ctx['id_smt']),
            'students'      => $this->presensi->getStudentsForCards($ctx['id_tp'], $ctx['id_smt'], $idKelas ?: null),
            'filter_status' => $status,
            'filter_kelas'  => $idKelas,
        ]);
    }

    public function store_izin_manual()
    {
        if ($this->input->method() !== 'post') {
            redirect('presensi/izin_ortu');
            return;
        }
        $ctx     = $this->tpCtx();
        $user    = $this->ion_auth->user()->row();
        $idSiswa = (int)$this->input->post('id_siswa');
        $mulai   = trim((string)$this->input->post('tanggal_mulai', true)) ?: date('Y-m-d');
        $selesai = trim((string)$this->input->post('tanggal_selesai', true)) ?: $mulai;
        if ($selesai < $mulai) {
            $selesai = $mulai;
        }
        $rows = $this->presensi->getStudentsForCards($ctx['id_tp'], $ctx['id_smt'], null, $idSiswa);
        if ($rows) {
            $this->presensi->submitIzinOrtu([
                'id_tp'                 => $ctx['id_tp'],
                'id_smt'                => $ctx['id_smt'],
                'id_siswa'              => $idSiswa,
                'id_kelas'              => $rows[0]->id_kelas ?: null,
                'tanggal_mulai'         => $mulai,
                'tanggal_selesai'       => $selesai,
                'jenis_izin'            => trim((string)$this->input->post('jenis_izin', true)) ?: 'sakit',
                'keterangan'            => trim((string)$this->input->post('keterangan', true)) ?: 'Dicatat manual oleh Piket/TU',
                'diajukan_oleh_user_id' => $user ? (int)$user->id : null,
                'auto_approve'          => true,
            ]);
            $this->session->set_flashdata('presensi_flash', 'Izin/sakit siswa berhasil dicatat dan disinkronkan ke presensi gerbang.');
        }
        redirect('presensi/izin_ortu');
    }

    public function review_izin_ortu()
    {
        if ($this->input->method() !== 'post') {
            redirect('presensi/izin_ortu');
            return;
        }
        $user      = $this->ion_auth->user()->row();
        $id        = (int)$this->input->post('id');
        $keputusan = trim((string)$this->input->post('keputusan', true));
        $catatan   = trim((string)$this->input->post('catatan_petugas', true));
        $ok = $this->presensi->reviewIzinOrtu($id, $keputusan, $catatan, $user ? (int)$user->id : 0);
        $this->session->set_flashdata('presensi_flash', $ok ? 'Status pengajuan izin berhasil diperbarui.' : 'Gagal memperbarui pengajuan izin.');
        redirect('presensi/izin_ortu');
    }

    // ------------------------------------------------------------ PENGATURAN

    public function pengaturan()
    {
        $this->renderView('presensi/pengaturan.php', [
            'judul'      => 'Pengaturan Jam & Aturan Presensi',
            'subjudul'   => 'Jam operasional Senin–Jumat, kebijakan otomatisasi kedisiplinan, dan notifikasi orang tua',
            'config'     => $this->presensi->getConfigAll(),
            'policy'     => $this->presensi->getGlobalPolicy(),
            'can_manage' => $this->canManage(),
        ]);
    }

    public function save_pengaturan()
    {
        if ($this->input->method() !== 'post' || !$this->canManage()) {
            show_error('Akses ditolak.', 403);
            return;
        }
        $ok = $this->presensi->saveConfig((array)$this->input->post('hari'), (array)$this->input->post('policy'));
        $this->session->set_flashdata('presensi_flash', $ok ? 'Pengaturan presensi berhasil disimpan.' : 'Gagal menyimpan pengaturan.');
        redirect('presensi/pengaturan');
    }

    // ----------------------------------------------------------------- KARTU

    public function kartu()
    {
        $ctx      = $this->tpCtx();
        $idKelas  = (int)$this->input->get('kelas');
        $search   = trim((string)$this->input->get('q', true));
        $tab      = $this->input->get('tab') === 'kelas' ? 'kelas' : 'siswa';

        $this->renderView('presensi/kartu.php', [
            'judul'        => 'Kartu Pelajar & QR Kelas',
            'subjudul'     => 'Kartu Pelajar ber-QR/Barcode dan Poster QR Dinding Kelas untuk presensi gerbang & check-in mengajar',
            'stats'        => $this->presensi->getCardStats($ctx['id_tp'], $ctx['id_smt']),
            'kelas_list'   => $this->presensi->getActiveClassesWithTokensAndOfficers($ctx['id_tp'], $ctx['id_smt']),
            'students'     => $this->presensi->getStudentsForCards($ctx['id_tp'], $ctx['id_smt'], $idKelas ?: null, null, $search),
            'filter_kelas' => $idKelas,
            'search'       => $search,
            'tab'          => $tab,
            'can_manage'   => $this->canManage(),
        ]);
    }

    public function regenerate_token_kelas()
    {
        if ($this->input->method() !== 'post' || !$this->canManage()) {
            show_error('Akses ditolak.', 403);
            return;
        }
        $ctx     = $this->tpCtx();
        $idKelas = (int)$this->input->post('id_kelas');
        $user    = $this->ion_auth->user()->row();
        $n       = $this->presensi->regenerateClassToken($idKelas ?: null, $ctx['id_tp'], $ctx['id_smt'], $user->id);
        $this->session->set_flashdata('presensi_flash', "Token QR {$n} kelas berhasil diacak ulang. Cetak ulang poster QR kelas.");
        redirect('presensi/kartu?tab=kelas');
    }

    public function cetak_kartu()
    {
        $ctx     = $this->tpCtx();
        $idSiswa = (int)$this->input->get('siswa');
        $idKelas = (int)$this->input->get('kelas');
        $search  = trim((string)$this->input->get('q', true));
        $this->load->view('presensi/cetak_kartu.php', [
            'setting'   => $this->dashboard->getSetting(),
            'tp_active' => $ctx['tp'],
            'students'  => $this->presensi->getStudentsForCards($ctx['id_tp'], $ctx['id_smt'], $idKelas ?: null, $idSiswa ?: null, $search),
        ]);
    }

    public function cetak_qr_kelas()
    {
        $ctx     = $this->tpCtx();
        $idKelas = (int)$this->input->get('kelas');
        $list    = $this->presensi->getActiveClassesWithTokensAndOfficers($ctx['id_tp'], $ctx['id_smt']);
        if ($idKelas) {
            $list = array_values(array_filter($list, function ($c) use ($idKelas) {
                return (int)$c->id_kelas === $idKelas;
            }));
        }
        $this->load->view('presensi/cetak_qr_kelas.php', [
            'setting'    => $this->dashboard->getSetting(),
            'tp_active'  => $ctx['tp'],
            'kelas_list' => $list,
        ]);
    }

    // --------------------------------------------------- FASE 3: KELAS (KBM)

    public function kelas()
    {
        $ctx      = $this->tpCtx();
        $user     = $this->ion_auth->user()->row();
        $today    = date('Y-m-d');
        $idHari   = (int)date('N');
        if ($idHari > 5) $idHari = 1;

        $guruRow  = $this->dashboard->getDataGuruByUserId($user->id, $ctx['id_tp'], $ctx['id_smt']);
        $idGuru   = $guruRow ? (int)$guruRow->id_guru : (int)$this->input->get('guru');
        $idJurnal = (int)$this->input->get('jurnal');

        $this->renderView('presensi/kelas.php', [
            'judul'         => 'Check-In Mengajar & Jurnal KBM Kelas',
            'subjudul'      => 'Validasi fisik Double-Lock (QR Dinding Kelas + Kartu Pengurus Kelas), Jurnal KBM & Deteksi Siswa Kabur',
            'policy'        => $this->presensi->getGlobalPolicy(),
            'slots'         => $this->presensi->getClassKbmTimeSlots($ctx['id_tp'], $ctx['id_smt']),
            'jam_aktif'     => (int)$this->input->get('jam') ?: $this->presensi->getCurrentJamKeNow($ctx['id_tp'], $ctx['id_smt']),
            'kelas_list'    => $this->presensi->getActiveClassesWithTokensAndOfficers($ctx['id_tp'], $ctx['id_smt']),
            'schedules'     => $this->presensi->getSchedulesForDay($ctx['id_tp'], $ctx['id_smt'], $idHari, null, (!$this->canManage() && $idGuru > 0) ? $idGuru : null),
            'active_jurnal' => $idJurnal > 0 ? $this->presensi->getKbmJurnalDetail($idJurnal) : null,
            'today_jurnals' => $this->db->select('j.*, mk.nama_kelas, mm.nama_mapel, mg.nama_guru')
                ->from('presensi_kbm_jurnal j')
                ->join('master_kelas mk', 'mk.id_kelas = j.id_kelas', 'left')
                ->join('master_mapel mm', 'mm.id_mapel = j.id_mapel', 'left')
                ->join('master_guru mg', 'mg.id_guru = j.id_guru', 'left')
                ->where('j.tanggal', $today)
                ->order_by('j.jam_ke', 'DESC')->order_by('mk.nama_kelas', 'ASC')
                ->get()->result(),
            'can_override'  => $this->canManage() || $this->ion_auth->in_group('bk'),
        ]);
    }

    public function checkin_kelas()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx     = $this->tpCtx();
        $user    = $this->ion_auth->user()->row();
        $guruRow = $this->dashboard->getDataGuruByUserId($user->id, $ctx['id_tp'], $ctx['id_smt']);

        $res = $this->presensi->checkInKbmKelas([
            'id_tp'           => $ctx['id_tp'],
            'id_smt'          => $ctx['id_smt'],
            'id_kelas'        => (int)$this->input->post('id_kelas'),
            'jam_ke'          => (int)$this->input->post('jam_ke') ?: 1,
            'id_mapel'        => (int)$this->input->post('id_mapel'),
            'id_guru'         => (int)$this->input->post('id_guru') ?: ($guruRow ? (int)$guruRow->id_guru : 0),
            'qr_kelas'        => trim((string)$this->input->post('qr_kelas', true)),
            'qr_pengurus'     => trim((string)$this->input->post('qr_pengurus', true)),
            'metode_validasi' => trim((string)$this->input->post('metode_validasi', true)) ?: 'double_lock',
            'status_kbm'      => trim((string)$this->input->post('status_kbm', true)) ?: 'hadir',
            'topik'           => trim((string)$this->input->post('topik', true)),
            'user_id'         => $user ? (int)$user->id : 0,
        ]);
        $this->outputJson($res);
    }

    public function save_jurnal_kelas()
    {
        if ($this->input->method() !== 'post') {
            redirect('presensi/kelas');
            return;
        }
        $idJurnal = (int)$this->input->post('id_jurnal');
        $topik    = trim((string)$this->input->post('topik', true));
        $catatan  = trim((string)$this->input->post('catatan_kbm', true));
        $statuses = (array)$this->input->post('status_siswa');
        $catSiswa = (array)$this->input->post('catatan_siswa');

        $res = $this->presensi->saveKbmJurnalAndAbsensi($idJurnal, $topik, $catatan, $statuses, $catSiswa);
        $this->session->set_flashdata('presensi_flash', $res['message']);
        redirect('presensi/kelas?jurnal=' . $idJurnal);
    }

    // --------------------------------------------------- FASE 3: RADAR LIVE

    public function radar()
    {
        $ctx     = $this->tpCtx();
        $tanggal = trim((string)$this->input->get('tanggal', true)) ?: date('Y-m-d');
        $jamKe   = (int)$this->input->get('jam') ?: $this->presensi->getCurrentJamKeNow($ctx['id_tp'], $ctx['id_smt']);
        $radar   = $this->presensi->getRadarKbmLive($ctx['id_tp'], $ctx['id_smt'], $tanggal, $jamKe);

        $this->renderView('presensi/radar.php', [
            'judul'      => 'Radar KBM Live & Monitor Kelas Kosong',
            'subjudul'   => 'Pantauan real-time kehadiran guru di ruang kelas, pengingat WA kelas kosong, dan verifikasi laporan siswa kabur',
            'tanggal'    => $tanggal,
            'jam_ke'     => $jamKe,
            'slots'      => $this->presensi->getClassKbmTimeSlots($ctx['id_tp'], $ctx['id_smt']),
            'counts'     => $radar['counts'],
            'cards'      => $radar['cards'],
            'bolos_list' => $this->presensi->getPendingBolosList($tanggal),
            'can_manage' => $this->canManage() || $this->ion_auth->in_group('bk'),
        ]);
    }

    public function verifikasi_bolos()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx       = $this->tpCtx();
        $user      = $this->ion_auth->user()->row();
        $idRow     = (int)$this->input->post('id');
        $keputusan = trim((string)$this->input->post('keputusan', true));
        $res = $this->presensi->verifyBolosPiket($idRow, $keputusan, $user ? (int)$user->id : 0, $ctx['id_tp'], $ctx['id_smt']);
        $this->outputJson($res);
    }

    public function ingatkan_guru_kosong()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $ctx     = $this->tpCtx();
        $idKelas = (int)$this->input->post('id_kelas');
        $jamKe   = (int)$this->input->post('jam_ke') ?: 1;
        $tanggal = trim((string)$this->input->post('tanggal', true)) ?: date('Y-m-d');
        $res = $this->presensi->sendTeacherEmptyClassReminder($idKelas, $jamKe, $ctx['id_tp'], $ctx['id_smt'], $tanggal);
        $this->outputJson($res);
    }

    // ----------------------------------------------- FASE 3: REKAP & PKKM

    public function rekap()
    {
        $ctx     = $this->tpCtx();
        $tab     = in_array($this->input->get('tab'), ['siswa', 'sore', 'guru'], true) ? $this->input->get('tab') : 'siswa';
        $ym      = trim((string)$this->input->get('bulan', true)) ?: date('Y-m');
        $tanggal = trim((string)$this->input->get('tanggal', true)) ?: date('Y-m-d');
        $idKelas = (int)$this->input->get('kelas');

        $this->renderView('presensi/rekap.php', [
            'judul'         => 'Rekap Kehadiran Siswa & Ketertiban Mengajar Guru (PKKM)',
            'subjudul'      => 'Rekap bulanan gerbang, rekonsiliasi sore (Lapis 2), dan laporan ketertiban KBM guru siap audit Supervisi & PKKM',
            'tab'           => $tab,
            'ym'            => $ym,
            'tanggal'       => $tanggal,
            'filter_kelas'  => $idKelas,
            'kelas_list'    => $this->presensi->getActiveClassesWithTokensAndOfficers($ctx['id_tp'], $ctx['id_smt']),
            'rekap_siswa'   => $this->presensi->getRekapSiswaKelas($ctx['id_tp'], $ctx['id_smt'], $idKelas ?: null, $ym),
            'lapis2_sore'   => $this->presensi->getRekonsiliasiSoreLapis2($ctx['id_tp'], $ctx['id_smt'], $tanggal, $idKelas ?: null),
            'rekap_guru'    => $this->presensi->getRekapKetertibanGuru($ctx['id_tp'], $ctx['id_smt'], $ym),
        ]);
    }

    public function cetak_rekap()
    {
        $ctx     = $this->tpCtx();
        $jenis   = $this->input->get('jenis') === 'guru' ? 'guru' : 'siswa';
        $ym      = trim((string)$this->input->get('bulan', true)) ?: date('Y-m');
        $idKelas = (int)$this->input->get('kelas');

        $this->load->view('presensi/cetak_rekap.php', [
            'setting'     => $this->dashboard->getSetting(),
            'tp_active'   => $ctx['tp'],
            'smt_active'  => $ctx['smt'],
            'jenis'       => $jenis,
            'ym'          => $ym,
            'rekap_siswa' => $jenis === 'siswa' ? $this->presensi->getRekapSiswaKelas($ctx['id_tp'], $ctx['id_smt'], $idKelas ?: null, $ym) : [],
            'rekap_guru'  => $jenis === 'guru' ? $this->presensi->getRekapKetertibanGuru($ctx['id_tp'], $ctx['id_smt'], $ym) : [],
        ]);
    }

    // ------------------------------------------- FASE 4: WHATSAPP CENTER

    public function whatsapp()
    {
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        $tab    = in_array($this->input->get('tab'), ['mode', 'template', 'outbox'], true) ? $this->input->get('tab') : 'mode';
        $status = trim((string)$this->input->get('status', true));
        $waCfg  = $this->presensi->getWaConfig();

        $bridgeStatus = ($waCfg && $waCfg->mode === 'self_hosted_bridge')
            ? $this->wa_gateway->ensureBridgeDaemonRunning()
            : $this->wa_gateway->getBridgeStatus();

        $this->renderView('presensi/whatsapp.php', [
            'judul'         => 'WhatsApp Center & Antrean Pesan Multi-Mode',
            'subjudul'      => 'Mode Aplikasi NOS Parent, WA Mandiri Gratis (Scan QR di Server NOS), dan Konektor WA Gateway Berlangganan',
            'tab'           => $tab,
            'wa_cfg'        => $waCfg,
            'bridge_status' => $bridgeStatus,
            'outbox_stats'  => $this->presensi->getWaOutboxStats(),
            'outbox_list'   => $this->presensi->getWaOutboxList($status ?: null, 100),
            'filter_status' => $status,
            'can_manage'    => $this->canManage(),
        ]);
    }

    public function save_whatsapp()
    {
        if ($this->input->method() !== 'post' || !$this->canManage()) {
            show_error('Akses ditolak.', 403);
            return;
        }
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        $post = (array)$this->input->post();
        $this->presensi->saveWaConfig($post);
        if (($post['mode'] ?? '') === 'self_hosted_bridge') {
            $this->wa_gateway->ensureBridgeDaemonRunning();
        }
        $tab = in_array(($post['return_tab'] ?? 'mode'), ['mode', 'template', 'outbox'], true) ? $post['return_tab'] : 'mode';
        $this->session->set_flashdata('presensi_flash', 'Konfigurasi WhatsApp Center berhasil disimpan.');
        redirect('presensi/whatsapp?tab=' . $tab);
    }

    public function wa_bridge_status()
    {
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        $this->outputJson([
            'status' => true,
            'bridge' => $this->wa_gateway->getBridgeStatus(),
            'stats'  => $this->presensi->getWaOutboxStats(),
        ]);
    }

    public function wa_bridge_action()
    {
        if ($this->input->method() !== 'post' || !$this->canManage()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        $aksi = trim((string)$this->input->post('aksi', true)) ?: 'connect';
        $res  = $this->wa_gateway->bridgeAction($aksi);
        $this->outputJson([
            'status'  => true,
            'bridge'  => $res['status'],
            'message' => $aksi === 'logout' ? 'Sesi WhatsApp Mandiri diputus.' : 'Meminta QR Code WhatsApp Mandiri...',
        ]);
    }

    public function wa_test_send()
    {
        if ($this->input->method() !== 'post' || !$this->canManage()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        $phone = $this->presensi->normalizeWa($this->input->post('tujuan', true));
        $pesan = trim((string)$this->input->post('pesan', true)) ?: 'Uji coba koneksi WhatsApp NOS — MA Bojongjati (' . date('d/m/Y H:i:s') . ')';
        if (strlen($phone) < 10) {
            $this->outputJson(['status' => false, 'message' => 'Masukkan nomor tujuan WA yang valid (mis. 0812...).']);
            return;
        }
        $idOutbox = $this->presensi->enqueueWa($phone, 'Test Admin', $pesan, 'test_admin');
        $res      = $this->wa_gateway->sendDirect($phone, $pesan);
        if (!empty($res['ok'])) {
            $this->db->where('id', $idOutbox)->update('wa_outbox', [
                'status'      => 'terkirim',
                'mode_kirim'  => $res['mode'] ?? null,
                'percobaan'   => 1,
                'terkirim_at' => date('Y-m-d H:i:s'),
                'error'       => null,
            ]);
            $this->outputJson(['status' => true, 'message' => "Pesan uji berhasil dikirim ke {$phone} melalui mode {$res['mode']}."]);
            return;
        }
        if (!empty($res['skip'])) {
            $this->outputJson(['status' => true, 'message' => 'Mode saat ini adalah "Hanya Aplikasi NOS Parent" — pesan uji dicatat ke log outbox tanpa mengirim WA keluar.']);
            return;
        }
        $this->db->where('id', $idOutbox)->update('wa_outbox', [
            'status'    => 'gagal',
            'percobaan' => 1,
            'error'     => $res['error'] ?? 'Gagal mengirim',
        ]);
        $this->outputJson(['status' => false, 'message' => 'Gagal mengirim WA: ' . ($res['error'] ?? 'Unknown error')]);
    }

    public function wa_process_queue()
    {
        if ($this->input->method() !== 'post' || !$this->canManage()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        $sum = $this->wa_gateway->processOutboxBatch(10, true);
        $this->outputJson([
            'status'  => true,
            'summary' => $sum,
            'stats'   => $this->presensi->getWaOutboxStats(),
            'message' => "Diproses {$sum['processed']} pesan: {$sum['sent']} terkirim, {$sum['failed']} gagal, {$sum['skipped']} dilewati.",
        ]);
    }

    public function wa_retry()
    {
        if ($this->input->method() !== 'post' || !$this->canManage()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $id             = (int)$this->input->post('id');
        $includeModeOff = (int)$this->input->post('include_mode_off') === 1;
        $n = $this->presensi->retryWaOutbox($id ?: null, $includeModeOff);
        $this->presensi->triggerBackgroundWaWorker();
        $this->outputJson([
            'status'  => true,
            'count'   => $n,
            'message' => "{$n} pesan dijadwalkan ulang ke antrean kirim dengan jeda anti-spam.",
        ]);
    }

    public function cron_wa()
    {
        if (!is_cli()) {
            show_404();
            return;
        }
        $lock = '/tmp/nos_wa_worker.lock';
        @touch($lock);
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        for ($i = 0; $i < 8; $i++) {
            @touch($lock);
            $sum = $this->wa_gateway->processOutboxBatch(3, false);
            if ($sum['processed'] === 0) {
                break;
            }
            sleep(3);
        }
        @unlink($lock);
    }
}
