<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwalgenerator extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth', 'refresh');
            return;
        }
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Jadwal_generator_model', 'generator');
        $this->load->model('Dropdown_model', 'dropdown');
    }

    private function outputJson($data, $code = 200)
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function renderAdminView($view, $data)
    {
        $user = $this->ion_auth->user()->row();
        $data['user']       = $user;
        $data['profile']    = $this->dashboard->getProfileAdmin($user->id);
        $data['setting']    = $this->dashboard->getSetting();
        $data['tp']         = $this->dashboard->getTahun();
        $data['tp_active']  = $this->dashboard->getTahunActive();
        $data['smt']        = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        $this->load->view('_templates/dashboard/_header.php', $data);
        $this->load->view($view, $data);
        $this->load->view('_templates/dashboard/_footer.php');
    }

    /**
     * Dashboard Utama Generator Jadwal & Conflict Detector
     */
    public function index()
    {
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $idKelas = (int)$this->input->get('id_kelas');
        $classes = $this->dropdown->getAllKelas($idTp, $idSmt);

        if ($idKelas <= 0 && !empty($classes)) {
            $idKelas = (int)$classes[0]->id_kelas;
        }

        // Ambil jadwal yang tersimpan
        $jadwalRows = $this->db->select('kjm.*, mm.nama_mapel, mm.kode')
            ->from('kelas_jadwal_mapel kjm')
            ->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'inner')
            ->where('kjm.id_tp', $idTp)
            ->where('kjm.id_smt', $idSmt)
            ->where('kjm.id_kelas', $idKelas)
            ->get()
            ->result();

        // Susun matriks jadwal [id_hari][jam_ke] => mapel
        $matrix = [];
        foreach ($jadwalRows as $row) {
            $matrix[(int)$row->id_hari][(int)$row->jam_ke] = $row;
        }

        // Peta guru pengampu
        $teacherMap = $this->generator->getTeacherMap($idTp, $idSmt);
        $conflicts  = $this->generator->detectConflicts($idTp, $idSmt);
        $rules      = $this->generator->getRules($idTp, $idSmt);
        $gurus      = $this->db->select('id_guru, nama_guru')->from('master_guru')->order_by('nama_guru', 'ASC')->get()->result();

        $data = [
            'judul'       => 'Generator Jadwal Pelajaran',
            'subjudul'    => 'Mesin Penjadwalan Otomatis Anti-Bentrok & Validasi Jam Mengajar Guru',
            'classes'     => $classes,
            'id_kelas'    => $idKelas,
            'matrix'      => $matrix,
            'teacher_map' => $teacherMap,
            'conflicts'   => $conflicts,
            'rules'       => $rules,
            'gurus'       => $gurus,
            'tp_active'   => $tp,
            'smt_active'  => $smt,
        ];

        $this->renderAdminView('kelas/jadwal/generator.php', $data);
    }

    /**
     * Eksekusi Generator Otomatis (AJAX POST)
     */
    public function generate()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $maxJam = (int)$this->input->post('max_jam_hari') ?: 8;
        $hari   = $this->input->post('hari_aktif');
        if (!is_array($hari) || empty($hari)) {
            $hari = [1, 2, 3, 4, 5, 6];
        }

        $config = [
            'hari_aktif'        => array_map('intval', $hari),
            'max_jam_hari'      => $maxJam,
            'default_jp_mapel'  => 2,
        ];

        $result = $this->generator->generateAutomatedTimetable($idTp, $idSmt, $config);
        $this->outputJson($result);
    }

    /**
     * Tambah Rule / Preferensi Hari Libur Guru
     */
    public function add_rule()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $tp       = $this->dashboard->getTahunActive();
        $smt      = $this->dashboard->getSemesterActive();
        $idTp     = $tp ? (int)$tp->id_tp : 0;
        $idSmt    = $smt ? (int)$smt->id_smt : 0;
        $idGuru   = (int)$this->input->post('id_guru');
        $ruleType = trim((string)$this->input->post('rule_type', true));
        $val      = trim((string)$this->input->post('target_value', true));
        $ket      = trim((string)$this->input->post('keterangan', true));

        $ok = $this->generator->addRule($idTp, $idSmt, $idGuru, $ruleType, $val, $ket);
        $this->outputJson(['status' => (bool)$ok, 'message' => $ok ? 'Aturan preferensi disimpan.' : 'Gagal menyimpan.']);
    }

    /**
     * Hapus Rule
     */
    public function delete_rule()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $id = (int)$this->input->post('id');
        $ok = $this->generator->deleteRule($id);
        $this->outputJson(['status' => (bool)$ok, 'message' => $ok ? 'Aturan dihapus.' : 'Gagal menghapus.']);
    }

    /**
     * Cetak Jadwal Induk Sekolah (Format Matriks Besar Semua Kelas)
     */
    public function cetak_induk()
    {
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $classes = $this->dropdown->getAllKelas($idTp, $idSmt);
        $jadwalRows = $this->db->select('kjm.*, mm.nama_mapel, mm.kode')
            ->from('kelas_jadwal_mapel kjm')
            ->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'inner')
            ->where('kjm.id_tp', $idTp)
            ->where('kjm.id_smt', $idSmt)
            ->get()
            ->result();

        $allMatrix = []; // [id_kelas][id_hari][jam_ke] = row
        foreach ($jadwalRows as $row) {
            $allMatrix[(int)$row->id_kelas][(int)$row->id_hari][(int)$row->jam_ke] = $row;
        }

        $data = [
            'judul'      => 'Jadwal Induk KBM Sekolah',
            'setting'    => $this->dashboard->getSetting(),
            'classes'    => $classes,
            'all_matrix' => $allMatrix,
            'tp_active'  => $tp,
            'smt_active' => $smt,
        ];
        $this->load->view('kelas/jadwal/cetak_induk.php', $data);
    }
}
