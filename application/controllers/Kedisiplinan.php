<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kedisiplinan — Integrated Discipline, Achievements & BK Follow-Up Controller
 * Roles: Admin, Waka Kesiswaan, Guru BK, Guru / Wali Kelas
 */
class Kedisiplinan extends CI_Controller
{
    private $isAdmin = false;
    private $canManageMaster = false;
    private $canFollowUp = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->library(['ion_auth', 'form_validation']);
        $this->load->helper(['url', 'form']);
        $this->load->model('Kedisiplinan_model', 'disiplin');
        $this->load->model('Dashboard_model', 'dashboard');

        if (!$this->ion_auth->logged_in()) {
            if ($this->input->is_ajax_request()) {
                $this->outputJson(['status' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
                exit;
            }
            redirect('auth');
            exit;
        }

        $this->isAdmin         = $this->ion_auth->in_group('admin');
        $isKesiswaan           = $this->ion_auth->in_group('kesiswaan');
        $isBk                  = $this->ion_auth->in_group('bk');
        $isGuru                = $this->ion_auth->in_group('guru');

        if (!$this->isAdmin && !$isKesiswaan && !$isBk && !$isGuru) {
            redirect('dashboard');
            exit;
        }

        $this->canManageMaster = ($this->isAdmin || $isKesiswaan);
        $this->canFollowUp     = ($this->isAdmin || $isKesiswaan || $isBk || $isGuru);
    }

    private function outputJson($payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }

    public function index()
    {
        $user   = $this->ion_auth->user()->row();
        $tp     = $this->dashboard->getTahunActive();
        $smt    = $this->dashboard->getSemesterActive();
        $idTp   = $tp ? (int)$tp->id_tp : 0;
        $idSmt  = $smt ? (int)$smt->id_smt : 0;
        $jenis  = trim((string)$this->input->get('jenis', true));

        $data = [
            'user'              => $user,
            'judul'             => 'Kedisiplinan & BK',
            'subjudul'          => 'Poin Pelanggaran, Prestasi & Tindak Lanjut Pembinaan',
            'setting'           => $this->dashboard->getSetting(),
            'tp'                => $this->dashboard->getTahun(),
            'tp_active'         => $tp,
            'smt'               => $this->dashboard->getSemester(),
            'smt_active'        => $smt,
            'can_manage_master' => $this->canManageMaster,
            'can_follow_up'     => $this->canFollowUp,
            'is_admin'          => $this->isAdmin,
            'kategori'          => $this->disiplin->getKategori(true),
            'thresholds'        => $this->disiplin->getThresholds(),
            'catatan_list'      => $this->disiplin->getCatatanList($idTp, $idSmt, $jenis, 120),
            'radar_siswa'       => $this->disiplin->getRadarSiswa($idTp, $idSmt, 25),
            'tindak_lanjut'     => $this->disiplin->getTindakLanjutList(50),
            'students'          => $this->disiplin->getStudentsWithActiveClass($idTp, $idSmt),
            'filter_jenis'      => $jenis,
        ];

        if ($this->isAdmin) {
            $data['profile'] = $this->dashboard->getProfileAdmin($user->id);
            $this->load->view('_templates/dashboard/_header.php', $data);
            $this->load->view('kedisiplinan/index.php', $data);
            $this->load->view('_templates/dashboard/_footer.php');
        } else {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($user->id, $idTp, $idSmt);
            $this->load->view('members/guru/templates/header.php', $data);
            $this->load->view('kedisiplinan/index.php', $data);
            $this->load->view('members/guru/templates/footer.php');
        }
    }

    public function store_catatan()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $user       = $this->ion_auth->user()->row();
        $tp         = $this->dashboard->getTahunActive();
        $smt        = $this->dashboard->getSemesterActive();
        $idSiswa    = (int)$this->input->post('id_siswa');
        $idKategori = (int)$this->input->post('id_kategori');
        $tanggal    = trim((string)$this->input->post('tanggal', true)) ?: date('Y-m-d');
        $kronologi  = trim((string)$this->input->post('kronologi', true));
        $showParent = (int)$this->input->post('tampil_ke_ortu') ? 1 : 0;

        if ($idSiswa <= 0 || $idKategori <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Pilih siswa dan kategori pelanggaran/prestasi.']);
            return;
        }

        $kat = $this->db->get_where('disiplin_kategori', ['id' => $idKategori])->row();
        if (!$kat) {
            $this->outputJson(['status' => false, 'message' => 'Kategori tidak ditemukan.']);
            return;
        }

        // Resolve active class for student
        $ks = $this->db->get_where('kelas_siswa', [
            'id_siswa' => $idSiswa,
            'id_tp'    => $tp ? (int)$tp->id_tp : 0,
            'id_smt'   => $smt ? (int)$smt->id_smt : 0,
        ])->row();

        $id = $this->disiplin->createCatatan([
            'id_siswa'        => $idSiswa,
            'id_kelas'        => $ks ? (int)$ks->id_kelas : null,
            'id_tp'           => $tp ? (int)$tp->id_tp : null,
            'id_smt'          => $smt ? (int)$smt->id_smt : null,
            'id_kategori'     => $idKategori,
            'jenis'           => $kat->jenis,
            'poin'            => (int)$kat->poin,
            'tanggal'         => $tanggal,
            'kronologi'       => $kronologi,
            'pelapor_user_id' => (int)$user->id,
            'status'          => ($kat->jenis === 'prestasi') ? 'selesai' : 'baru',
            'tampil_ke_ortu'  => $showParent,
        ]);

        $this->outputJson(['status' => $id > 0, 'message' => 'Catatan kedisiplinan berhasil disimpan.']);
    }

    public function update_status()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $id     = (int)$this->input->post('id');
        $status = trim((string)$this->input->post('status', true));
        $ok     = $this->disiplin->updateCatatanStatus($id, $status);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Status diperbarui.' : 'Gagal memperbarui status.']);
    }

    public function delete_catatan()
    {
        if ($this->input->method() !== 'post' || !$this->canManageMaster) {
            $this->outputJson(['status' => false, 'message' => 'Hanya Admin / Waka Kesiswaan yang dapat menghapus catatan.'], 403);
            return;
        }
        $id = (int)$this->input->post('id');
        $ok = $this->disiplin->deleteCatatan($id);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Catatan dihapus.' : 'Gagal menghapus.']);
    }

    public function store_tindak_lanjut()
    {
        if ($this->input->method() !== 'post' || !$this->canFollowUp) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }

        $user           = $this->ion_auth->user()->row();
        $idSiswa        = (int)$this->input->post('id_siswa');
        $catatanId      = (int)$this->input->post('catatan_id') ?: null;
        $jenisTindakan  = trim((string)$this->input->post('jenis_tindakan', true));
        $tanggal        = trim((string)$this->input->post('tanggal', true)) ?: date('Y-m-d');
        $ringkasan      = trim((string)$this->input->post('ringkasan', true));
        $jadwal         = trim((string)$this->input->post('jadwal_pertemuan', true)) ?: null;
        $tampilKeOrtu   = (int)$this->input->post('tampil_ke_ortu') ? 1 : 0;

        if ($idSiswa <= 0 || $ringkasan === '') {
            $this->outputJson(['status' => false, 'message' => 'Siswa dan ringkasan tindak lanjut wajib diisi.']);
            return;
        }

        $allowedJenis = ['konseling_bk', 'pembinaan_wali', 'sp1', 'sp2', 'sp3', 'panggilan_ortu', 'penghargaan'];
        if (!in_array($jenisTindakan, $allowedJenis, true)) {
            $jenisTindakan = 'konseling_bk';
        }

        $id = $this->disiplin->createTindakLanjut([
            'catatan_id'       => $catatanId,
            'id_siswa'         => $idSiswa,
            'petugas_user_id'  => (int)$user->id,
            'jenis_tindakan'   => $jenisTindakan,
            'tanggal'          => $tanggal,
            'ringkasan'        => $ringkasan,
            'jadwal_pertemuan' => $jadwal,
            'tampil_ke_ortu'   => $tampilKeOrtu,
        ]);

        // Auto-advance linked incident status if provided
        if ($id > 0 && $catatanId) {
            $nextStatus = ($jenisTindakan === 'panggilan_ortu') ? 'panggilan_ortu' : 'diproses_bk';
            $this->disiplin->updateCatatanStatus($catatanId, $nextStatus);
        }

        $this->outputJson(['status' => $id > 0, 'message' => 'Tindak lanjut BK/Kesiswaan berhasil dicatat.']);
    }

    public function store_kategori()
    {
        if ($this->input->method() !== 'post' || !$this->canManageMaster) {
            $this->outputJson(['status' => false, 'message' => 'Hanya Admin / Waka Kesiswaan yang dapat mengelola master kategori.'], 403);
            return;
        }

        $kode    = strtoupper(trim((string)$this->input->post('kode', true)));
        $nama    = trim((string)$this->input->post('nama', true));
        $jenis   = trim((string)$this->input->post('jenis', true));
        $tingkat = trim((string)$this->input->post('tingkat', true));
        $poin    = abs((int)$this->input->post('poin'));

        if ($kode === '' || $nama === '' || $poin <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Kode, nama kategori, dan poin (>0) wajib diisi.']);
            return;
        }

        if (!in_array($jenis, ['pelanggaran', 'prestasi'], true)) {
            $jenis = 'pelanggaran';
        }
        if (!in_array($tingkat, ['ringan', 'sedang', 'berat', 'penghargaan'], true)) {
            $tingkat = ($jenis === 'prestasi') ? 'penghargaan' : 'ringan';
        }

        if ($this->db->get_where('disiplin_kategori', ['kode' => $kode])->row()) {
            $this->outputJson(['status' => false, 'message' => 'Kode kategori ' . $kode . ' sudah ada.']);
            return;
        }

        $ok = $this->disiplin->saveKategori([
            'kode'    => $kode,
            'nama'    => $nama,
            'jenis'   => $jenis,
            'tingkat' => $tingkat,
            'poin'    => $poin,
            'aktif'   => 1,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Kategori baru ditambahkan.' : 'Gagal menyimpan kategori.']);
    }

    public function update_kategori()
    {
        if ($this->input->method() !== 'post' || !$this->canManageMaster) {
            $this->outputJson(['status' => false, 'message' => 'Hanya Admin / Waka Kesiswaan yang dapat mengubah kategori.'], 403);
            return;
        }

        $id      = (int)$this->input->post('id');
        $kode    = strtoupper(trim((string)$this->input->post('kode', true)));
        $nama    = trim((string)$this->input->post('nama', true));
        $jenis   = trim((string)$this->input->post('jenis', true));
        $tingkat = trim((string)$this->input->post('tingkat', true));
        $poin    = abs((int)$this->input->post('poin'));

        if ($id <= 0 || $kode === '' || $nama === '' || $poin <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Data kategori dan bobot poin (>0) wajib diisi.']);
            return;
        }
        if (!in_array($jenis, ['pelanggaran', 'prestasi'], true)) {
            $jenis = 'pelanggaran';
        }
        if (!in_array($tingkat, ['ringan', 'sedang', 'berat', 'penghargaan'], true)) {
            $tingkat = ($jenis === 'prestasi') ? 'penghargaan' : 'ringan';
        }

        $dup = $this->db->where('kode', $kode)->where('id !=', $id)->get('disiplin_kategori')->row();
        if ($dup) {
            $this->outputJson(['status' => false, 'message' => 'Kode kategori ' . $kode . ' sudah dipakai kategori lain.']);
            return;
        }

        $ok = $this->disiplin->updateKategori($id, [
            'kode'    => $kode,
            'nama'    => $nama,
            'jenis'   => $jenis,
            'tingkat' => $tingkat,
            'poin'    => $poin,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Kategori & bobot poin diperbarui.' : 'Gagal memperbarui kategori.']);
    }

    public function delete_kategori()
    {
        if ($this->input->method() !== 'post' || !$this->canManageMaster) {
            $this->outputJson(['status' => false, 'message' => 'Hanya Admin / Waka Kesiswaan yang dapat menghapus kategori.'], 403);
            return;
        }

        $id = (int)$this->input->post('id');
        $ok = ($id > 0) && $this->disiplin->deleteKategori($id);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Kategori dinonaktifkan.' : 'Gagal menghapus kategori.']);
    }

    public function save_thresholds()
    {
        if ($this->input->method() !== 'post' || !$this->canManageMaster) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }

        $sp1 = abs((int)$this->input->post('sp1'));
        $sp2 = abs((int)$this->input->post('sp2'));
        $sp3 = abs((int)$this->input->post('sp3'));

        if ($sp1 <= 0 || $sp2 <= $sp1 || $sp3 <= $sp2) {
            $this->outputJson(['status' => false, 'message' => 'Ambang poin harus berurutan naik (SP1 < SP2 < SP3).']);
            return;
        }

        $this->disiplin->saveThresholds($sp1, $sp2, $sp3);
        $this->outputJson(['status' => true, 'message' => 'Ambang batas poin SP1/SP2/SP3 berhasil diperbarui.']);
    }
}
