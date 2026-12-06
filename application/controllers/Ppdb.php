<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ppdb extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Ppdb_model', 'ppdb');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Keuangan_model', 'keu');
        $this->load->library('ion_auth');
        $this->load->library('Api_v1_policy', null, 'api_policy');
    }

    private function outputJson($data, $code = 200)
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Landing Page Publik PPDB Online (dapat diakses tanpa login)
     */
    public function index()
    {
        $gelombang = $this->ppdb->getActiveGelombang();
        $jalur     = $this->ppdb->getAllJalur(true);
        $setting   = $this->dashboard->getSetting();

        $data = [
            'judul'     => 'Penerimaan Peserta Didik Baru (PPDB Online)',
            'setting'   => $setting,
            'gelombang' => $gelombang,
            'jalur'     => $jalur,
        ];

        $this->load->view('ppdb/landing.php', $data);
    }

    /**
     * Halaman Formulir Pendaftaran Baru Calon Siswa
     */
    public function daftar()
    {
        $gelombang = $this->ppdb->getActiveGelombang();
        if (!$gelombang) {
            $this->session->set_flashdata('error', 'Saat ini belum ada gelombang pendaftaran PPDB yang aktif.');
            redirect('ppdb');
            return;
        }

        $jalur   = $this->ppdb->getAllJalur(true);
        $setting = $this->dashboard->getSetting();

        $data = [
            'judul'     => 'Formulir Pendaftaran Siswa Baru',
            'setting'   => $setting,
            'gelombang' => $gelombang,
            'jalur'     => $jalur,
        ];

        $this->load->view('ppdb/daftar.php', $data);
    }

    /**
     * Proses Simpan Pendaftaran Baru (AJAX POST)
     */
    public function proses_daftar()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $payload = [
            'gelombang_id'  => (int)$this->input->post('gelombang_id'),
            'jalur_id'      => (int)$this->input->post('jalur_id'),
            'nisn'          => trim((string)$this->input->post('nisn', true)),
            'nik'           => trim((string)$this->input->post('nik', true)),
            'nama_lengkap'  => trim((string)$this->input->post('nama_lengkap', true)),
            'jenis_kelamin' => trim((string)$this->input->post('jenis_kelamin', true)),
            'tempat_lahir'  => trim((string)$this->input->post('tempat_lahir', true)),
            'tanggal_lahir' => trim((string)$this->input->post('tanggal_lahir', true)),
            'agama'         => trim((string)$this->input->post('agama', true)),
            'sekolah_asal'  => trim((string)$this->input->post('sekolah_asal', true)),
            'no_hp'         => trim((string)$this->input->post('no_hp', true)),
            'email'         => trim((string)$this->input->post('email', true)),
            'alamat_lengkap'=> trim((string)$this->input->post('alamat_lengkap', true)),
            'nama_ayah'     => trim((string)$this->input->post('nama_ayah', true)),
            'nohp_ayah'     => trim((string)$this->input->post('nohp_ayah', true)),
            'nama_ibu'      => trim((string)$this->input->post('nama_ibu', true)),
            'nohp_ibu'      => trim((string)$this->input->post('nohp_ibu', true)),
        ];

        if (empty($payload['nama_lengkap']) || empty($payload['nisn']) || empty($payload['no_hp']) || empty($payload['jalur_id'])) {
            $this->outputJson(['status' => false, 'message' => 'Nama lengkap, NISN, nomor HP, dan jalur wajib diisi.']);
            return;
        }

        $res = $this->ppdb->registerPeserta($payload);
        if ($res['status']) {
            // Set session login peserta sementara
            $this->session->set_userdata('ppdb_no_peserta', $res['no_peserta']);
            $this->session->set_userdata('ppdb_auth_pin', $res['auth_pin']);
        }
        $this->outputJson($res);
    }

    /**
     * Dashboard Portal Calon Siswa (Cek Status, Bayar Formulir, Unggah Berkas, Pengumuman)
     */
    public function portal()
    {
        $noPeserta = $this->input->get('no') ?: $this->session->userdata('ppdb_no_peserta');
        $authPin   = $this->input->get('pin') ?: $this->session->userdata('ppdb_auth_pin');

        $peserta = null;
        if (!empty($noPeserta) && !empty($authPin)) {
            $peserta = $this->ppdb->getPesertaByAuth($noPeserta, $authPin);
        }

        $setting = $this->dashboard->getSetting();
        $berkas  = $peserta ? $this->ppdb->getBerkasPeserta($peserta->id) : [];
        $metodes = $this->keu->getMetode(false);

        $data = [
            'judul'   => 'Portal Calon Siswa PPDB',
            'setting' => $setting,
            'peserta' => $peserta,
            'berkas'  => $berkas,
            'metodes' => $metodes,
        ];

        $this->load->view('ppdb/portal.php', $data);
    }

    /**
     * Login Masuk ke Portal Calon Siswa
     */
    public function login_portal()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $noPeserta = trim((string)$this->input->post('no_peserta', true));
        $authPin   = trim((string)$this->input->post('auth_pin', true));

        $peserta = $this->ppdb->getPesertaByAuth($noPeserta, $authPin);
        if (!$peserta) {
            $this->outputJson(['status' => false, 'message' => 'Nomor Peserta atau PIN salah / tidak ditemukan.']);
            return;
        }

        $this->session->set_userdata('ppdb_no_peserta', $peserta->no_peserta);
        $this->session->set_userdata('ppdb_auth_pin', $peserta->auth_pin);

        $this->outputJson(['status' => true, 'message' => 'Login berhasil!', 'redirect' => base_url('ppdb/portal')]);
    }

    /**
     * Upload Berkas Persyaratan oleh Calon Siswa
     */
    public function upload_berkas()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $pesertaId = (int)$this->input->post('peserta_id');
        $jenis     = trim((string)$this->input->post('jenis_berkas', true));

        if ($pesertaId <= 0 || empty($_FILES['file_berkas']['name'])) {
            $this->outputJson(['status' => false, 'message' => 'File berkas wajib diunggah.']);
            return;
        }

        $dir = FCPATH . 'uploads/ppdb/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $config['upload_path']   = $dir;
        $config['allowed_types'] = 'jpg|jpeg|png|pdf';
        $config['max_size']      = 4096; // 4MB
        $config['file_name']     = 'berkas_' . $pesertaId . '_' . $jenis . '_' . time();

        $this->load->library('upload', $config);
        if (!$this->upload->do_upload('file_berkas')) {
            $this->outputJson(['status' => false, 'message' => $this->upload->display_errors('', '')]);
            return;
        }

        $fileData = $this->upload->data();
        $relPath  = 'uploads/ppdb/' . $fileData['file_name'];

        $this->db->insert('ppdb_berkas', [
            'peserta_id'        => $pesertaId,
            'jenis_berkas'      => $jenis,
            'nama_file'         => $fileData['client_name'],
            'path_file'         => $relPath,
            'ukuran_kb'         => (int)$fileData['file_size'],
            'status_verifikasi' => 'menunggu',
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        $this->db->where('id', $pesertaId)->update('ppdb_peserta', ['status_berkas' => 'menunggu_verifikasi']);

        $this->outputJson(['status' => true, 'message' => 'Berkas berhasil diunggah dan disimpan.']);
    }

    /**
     * Upload Bukti Pembayaran Biaya Pendaftaran oleh Calon Siswa
     */
    public function upload_bukti_bayar()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $pesertaId = (int)$this->input->post('peserta_id');
        $metodeId  = (int)$this->input->post('metode_id');

        if ($pesertaId <= 0 || empty($_FILES['bukti_bayar']['name'])) {
            $this->outputJson(['status' => false, 'message' => 'Bukti pembayaran wajib diunggah.']);
            return;
        }

        $dir = FCPATH . 'uploads/ppdb/bukti/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $config['upload_path']   = $dir;
        $config['allowed_types'] = 'jpg|jpeg|png|pdf';
        $config['max_size']      = 3072; // 3MB
        $config['file_name']     = 'bayar_' . $pesertaId . '_' . time();

        $this->load->library('upload', $config);
        if (!$this->upload->do_upload('bukti_bayar')) {
            $this->outputJson(['status' => false, 'message' => $this->upload->display_errors('', '')]);
            return;
        }

        $fileData = $this->upload->data();
        $relPath  = 'uploads/ppdb/bukti/' . $fileData['file_name'];

        $this->db->where('id', $pesertaId)->update('ppdb_peserta', [
            'status_bayar'    => 'menunggu_verifikasi',
            'bukti_bayar'     => $relPath,
            'metode_bayar_id' => $metodeId > 0 ? $metodeId : null,
            'tgl_bayar'       => date('Y-m-d H:i:s'),
        ]);

        $this->outputJson(['status' => true, 'message' => 'Bukti pembayaran berhasil diunggah. Panitia akan segera memvalidasi.']);
    }

    /* ---------------- Panel Admin / Panitia PPDB ---------------- */

    /**
     * Fail-closed server-side authorization for PPDB administrative actions.
     *
     * @param bool $json True for JSON endpoints (401/403 JSON), false for HTML views.
     * @return object|null Authenticated & authorized user row, or null after sending denial response.
     */
    private function requireAdminAuth($json = true)
    {
        if (!$this->ion_auth->logged_in()) {
            if ($json) {
                $this->outputJson(['status' => false, 'message' => 'Autentikasi diperlukan.'], 401);
            } else {
                redirect('auth', 'refresh');
            }
            return null;
        }

        $user = $this->ion_auth->user()->row();
        if (!$user || !$this->api_policy->can('kesiswaan', 'manage', $user)) {
            if ($json) {
                $this->outputJson(['status' => false, 'message' => 'Akses ditolak: kewenangan panitia PPDB diperlukan.'], 403);
            } else {
                show_error('Akses ditolak: kewenangan panitia PPDB diperlukan.', 403);
            }
            return null;
        }

        return $user;
    }

    private function renderAdminView($view, $data)
    {
        $user = $this->requireAdminAuth(false);
        if (!$user) {
            return;
        }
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
     * Dashboard Kelola Pendaftar PPDB (Panel Panitia)
     */
    public function kelola()
    {
        if (!$this->requireAdminAuth(false)) {
            return;
        }

        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $filters = [
            'gelombang_id'     => (int)$this->input->get('gelombang_id'),
            'jalur_id'         => (int)$this->input->get('jalur_id'),
            'status_bayar'     => trim((string)$this->input->get('status_bayar', true)),
            'status_kelulusan' => trim((string)$this->input->get('status_kelulusan', true)),
            'q'                => trim((string)$this->input->get('q', true)),
        ];

        $peserta   = $this->ppdb->getAdminPesertaList($filters, 500);
        $gelombang = $this->ppdb->getAllGelombang();
        $jalur     = $this->ppdb->getAllJalur(false);
        $classes   = $this->keu->getActiveClasses($idTp, $idSmt);
        $summary   = $this->ppdb->getSummaryStats($filters['gelombang_id'] ?: null);

        $data = [
            'judul'     => 'Panitia PPDB Online',
            'subjudul'  => 'Manajemen Pendaftar, Seleksi Berkas, Asesmen & Matrikulasi Siswa Baru',
            'peserta'   => $peserta,
            'gelombang' => $gelombang,
            'jalur'     => $jalur,
            'classes'   => $classes,
            'filters'   => $filters,
            'summary'   => $summary,
        ];

        $this->renderAdminView('ppdb/kelola.php', $data);
    }

    /**
     * Verifikasi Pembayaran Biaya Pendaftaran oleh Panitia
     */
    public function verifikasi_bayar()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        if (!$this->requireAdminAuth(true)) {
            return;
        }

        $pesertaId = (int)$this->input->post('peserta_id');
        $aksi      = trim((string)$this->input->post('aksi', true));
        if ($pesertaId <= 0 || $aksi === '') {
            $this->outputJson(['status' => false, 'message' => 'Parameter verifikasi pembayaran tidak valid.'], 400);
            return;
        }
        $approve = ($aksi === 'setuju');

        $res = $this->ppdb->verifikasiBayarPeserta($pesertaId, $approve);
        $this->outputJson($res);
    }

    /**
     * Keputusan Seleksi / Nilai Tes / Kelulusan
     */
    public function putusan_seleksi()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        if (!$this->requireAdminAuth(true)) {
            return;
        }

        $pesertaId = (int)$this->input->post('peserta_id');
        $status    = trim((string)$this->input->post('status_kelulusan', true));
        if ($pesertaId <= 0 || $status === '') {
            $this->outputJson(['status' => false, 'message' => 'Parameter putusan seleksi tidak valid.'], 400);
            return;
        }
        $nilaiTes  = $this->input->post('nilai_tes') !== '' ? (float)$this->input->post('nilai_tes') : null;
        $catatan   = trim((string)$this->input->post('catatan_seleksi', true));

        $res = $this->ppdb->updateKelulusan($pesertaId, $status, $nilaiTes, $catatan);
        $this->outputJson($res);
    }

    /**
     * 1-Click Promote Peserta Diterima ke Master Siswa Aktif
     */
    public function matrikulasi_siswa()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        if (!$this->requireAdminAuth(true)) {
            return;
        }

        $tp        = $this->dashboard->getTahunActive();
        $idTp      = $tp ? (int)$tp->id_tp : 0;
        $pesertaId = (int)$this->input->post('peserta_id');
        $idKelas   = (int)$this->input->post('id_kelas');

        if ($pesertaId <= 0 || $idKelas <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Pilih peserta dan kelas tujuan promosi.']);
            return;
        }

        $res = $this->ppdb->migrateToMasterSiswa($pesertaId, $idKelas, $idTp);
        $this->outputJson($res);
    }
}
