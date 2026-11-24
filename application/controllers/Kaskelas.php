<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kaskelas — Ring-Fenced Class Cashbook (Kas Kelas) & Optional Read-Only Homeroom Tuition View
 * Strictly separated from school/foundation tuition ledger!
 */
class Kaskelas extends CI_Controller
{
    private $isAdmin = false;
    private $isBendahara = false;
    private $isGuru = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->library(['ion_auth']);
        $this->load->helper(['url', 'form']);
        $this->load->model('Keuangan_model', 'keu');
        $this->load->model('Dashboard_model', 'dashboard');

        if (!$this->ion_auth->logged_in()) {
            if ($this->input->is_ajax_request()) {
                $this->outputJson(['status' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
                exit;
            }
            redirect('auth');
            exit;
        }

        $this->isAdmin     = (bool)$this->ion_auth->in_group('admin');
        $this->isBendahara = (bool)$this->ion_auth->in_group('bendahara');
        $this->isGuru      = (bool)$this->ion_auth->in_group('guru');

        if (!$this->isAdmin && !$this->isBendahara && !$this->isGuru) {
            redirect('dashboard');
            exit;
        }
    }

    private function outputJson($payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }

    private function resolveWaliKelasId($user, $idTp, $idSmt)
    {
        if ($this->isAdmin || $this->isBendahara) {
            return (int)$this->input->get('id_kelas');
        }
        $guru = $this->dashboard->getDataGuruByUserId($user->id, $idTp, $idSmt);
        if (!$guru || empty($guru->id_guru)) {
            return 0;
        }
        $mk = $this->db->get_where('master_kelas', [
            'guru_id' => (int)$guru->id_guru,
            'id_tp'   => (int)$idTp,
            'id_smt'  => (int)$idSmt,
        ])->row();
        return $mk ? (int)$mk->id_kelas : 0;
    }

    public function index()
    {
        $user   = $this->ion_auth->user()->row();
        $tp     = $this->dashboard->getTahunActive();
        $smt    = $this->dashboard->getSemesterActive();
        $idTp   = $tp ? (int)$tp->id_tp : 0;
        $idSmt  = $smt ? (int)$smt->id_smt : 0;
        $cfg    = $this->keu->getConfig();

        $kasAktif   = ($cfg['kas_kelas_aktif'] ?? '1') === '1';
        $waliLihat  = ($cfg['walikelas_lihat_tagihan'] ?? '0') === '1';

        $classes = $this->keu->getActiveClasses($idTp, $idSmt);
        $selectedKelasId = $this->resolveWaliKelasId($user, $idTp, $idSmt);
        if (($this->isAdmin || $this->isBendahara) && $selectedKelasId <= 0 && !empty($classes)) {
            $selectedKelasId = (int)$classes[0]->id_kelas;
        }

        $selectedKelas = $selectedKelasId > 0
            ? $this->db->get_where('master_kelas', ['id_kelas' => $selectedKelasId])->row()
            : null;

        $summary  = $selectedKelasId > 0 ? $this->keu->getKasKelasSummary($selectedKelasId, $idTp, $idSmt) : ['total_masuk' => 0, 'total_keluar' => 0, 'saldo' => 0];
        $mutasi   = $selectedKelasId > 0 ? $this->keu->getKasKelasMutasi($selectedKelasId, $idTp, $idSmt, 120) : [];
        $students = $selectedKelasId > 0 ? $this->keu->getStudentsByClass($selectedKelasId, $idTp, $idSmt) : [];

        // Optional read-only school tuition view for homeroom teacher if school policy toggle is ON
        $tagihanKelas = ($selectedKelasId > 0 && ($this->isAdmin || $this->isBendahara || $waliLihat))
            ? $this->keu->getTagihanList($idTp, $idSmt, ['id_kelas' => $selectedKelasId], 200)
            : [];

        $data = [
            'user'              => $user,
            'judul'             => 'Kas Kelas',
            'subjudul'          => 'Pembukuan Kas Kelas Terpisah dari Keuangan Sekolah',
            'setting'           => $this->dashboard->getSetting(),
            'tp'                => $this->dashboard->getTahun(),
            'tp_active'         => $tp,
            'smt'               => $this->dashboard->getSemester(),
            'smt_active'        => $smt,
            'is_admin_or_bend'  => ($this->isAdmin || $this->isBendahara),
            'kas_aktif'         => $kasAktif,
            'wali_lihat'        => $waliLihat,
            'classes'           => $classes,
            'all_overview'      => ($this->isAdmin || $this->isBendahara) ? $this->keu->getAllClassesKasOverview($idTp, $idSmt) : [],
            'selected_kelas'    => $selectedKelas,
            'selected_kelas_id' => $selectedKelasId,
            'summary'           => $summary,
            'mutasi'            => $mutasi,
            'students'          => $students,
            'tagihan_kelas'     => $tagihanKelas,
        ];

        if ($this->isAdmin || $this->isBendahara) {
            $data['profile'] = $this->dashboard->getProfileAdmin($user->id);
            $this->load->view('_templates/dashboard/_header.php', $data);
            $this->load->view('keuangan/kaskelas.php', $data);
            $this->load->view('_templates/dashboard/_footer.php');
        } else {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $idTp, $idSmt);
            $this->load->view('members/guru/templates/header.php', $data);
            $this->load->view('keuangan/kaskelas.php', $data);
            $this->load->view('members/guru/templates/footer.php');
        }
    }

    public function store()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $cfg = $this->keu->getConfig();
        if (($cfg['kas_kelas_aktif'] ?? '1') !== '1') {
            $this->outputJson(['status' => false, 'message' => 'Fitur Kas Kelas sedang dinonaktifkan oleh kebijakan sekolah.'], 403);
            return;
        }

        $user    = $this->ion_auth->user()->row();
        $tp      = $this->dashboard->getTahunActive();
        $smt     = $this->dashboard->getSemesterActive();
        $idTp    = $tp ? (int)$tp->id_tp : 0;
        $idSmt   = $smt ? (int)$smt->id_smt : 0;

        $idKelas = ($this->isAdmin || $this->isBendahara)
            ? (int)$this->input->post('id_kelas')
            : $this->resolveWaliKelasId($user, $idTp, $idSmt);

        $tipe    = trim((string)$this->input->post('tipe', true));
        $idSiswa = ($tipe === 'masuk_iuran') ? ((int)$this->input->post('id_siswa') ?: null) : null;
        $tanggal = trim((string)$this->input->post('tanggal', true)) ?: date('Y-m-d');
        $nominal = (float)preg_replace('/[^0-9.]/', '', (string)$this->input->post('nominal'));
        $ket     = trim((string)$this->input->post('keterangan', true));

        if (!in_array($tipe, ['masuk_iuran', 'masuk_lain', 'keluar'], true)) $tipe = 'masuk_iuran';
        if ($idKelas <= 0 || $nominal <= 0 || $ket === '') {
            $this->outputJson(['status' => false, 'message' => 'Kelas, nominal (>0), dan keterangan wajib diisi.']);
            return;
        }

        $buktiPath = null;
        if (!empty($_FILES['bukti_file']['name'])) {
            $dir = FCPATH . 'uploads/keuangan/bukti/';
            if (!is_dir($dir)) @mkdir($dir, 0775, true);
            $ext = strtolower(pathinfo($_FILES['bukti_file']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp', 'pdf'], true)) {
                $this->outputJson(['status' => false, 'message' => 'Format bukti nota harus PNG/JPG/WEBP/PDF.']);
                return;
            }
            if ((int)$_FILES['bukti_file']['size'] > 2 * 1024 * 1024) {
                $this->outputJson(['status' => false, 'message' => 'Ukuran file nota maksimal 2 MB.']);
                return;
            }
            $fname = 'kas_' . $idKelas . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            if (move_uploaded_file($_FILES['bukti_file']['tmp_name'], $dir . $fname)) {
                $buktiPath = 'uploads/keuangan/bukti/' . $fname;
            }
        }

        $ok = (bool)$this->db->insert('keu_kas_kelas_mutasi', [
            'id_kelas'   => $idKelas,
            'id_tp'      => $idTp ?: null,
            'id_smt'     => $idSmt ?: null,
            'tipe'       => $tipe,
            'id_siswa'   => $idSiswa,
            'tanggal'    => $tanggal,
            'nominal'    => $nominal,
            'keterangan' => substr($ket, 0, 255),
            'bukti_file' => $buktiPath,
            'created_by' => (int)$user->id,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Mutasi Kas Kelas berhasil dicatat.' : 'Gagal menyimpan mutasi.']);
    }

    public function delete()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $user  = $this->ion_auth->user()->row();
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $id    = (int)$this->input->post('id');

        $row = $this->db->get_where('keu_kas_kelas_mutasi', ['id' => $id])->row();
        if (!$row) {
            $this->outputJson(['status' => false, 'message' => 'Data mutasi tidak ditemukan.']);
            return;
        }

        if (!$this->isAdmin && !$this->isBendahara) {
            $waliKelasId = $this->resolveWaliKelasId($user, $tp ? $tp->id_tp : 0, $smt ? $smt->id_smt : 0);
            if ((int)$row->id_kelas !== $waliKelasId) {
                $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
                return;
            }
        }

        $ok = (bool)$this->db->delete('keu_kas_kelas_mutasi', ['id' => $id]);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Mutasi kas kelas dihapus.' : 'Gagal menghapus.']);
    }
}
