<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Perpustakaan extends CI_Controller
{
    protected $currentUser;

    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
            return;
        }
        if ($this->ion_auth->in_group('orangtua') && !$this->ion_auth->is_admin()) {
            redirect('orangtua');
            return;
        }
        $this->currentUser = $this->ion_auth->user()->row();
        $this->load->model('Perpustakaan_model', 'perpus');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
    }

    private function canManagePerpus(): bool
    {
        return $this->ion_auth->is_admin() || $this->ion_auth->in_group('guru') || $this->ion_auth->in_group('kesiswaan');
    }

    public function index()
    {
        $isAdmin = $this->ion_auth->is_admin();
        $isGuru  = $this->ion_auth->in_group('guru') || $this->ion_auth->in_group('kesiswaan') || $this->ion_auth->in_group('bk') || $this->ion_auth->in_group('bendahara');
        $tp  = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $tab = $this->input->get('tab') ?: 'katalog';
        $validTabs = ['katalog', 'sirkulasi', 'scan'];
        if (!in_array($tab, $validTabs, true)) {
            $tab = 'katalog';
        }

        $bukuList  = $this->perpus->getBukuList(100);
        $sirkulasi = $this->perpus->getSirkulasiList(null, 50);
        $stats     = $this->perpus->getLibraryStats();

        // Get Siswa for Quick Scan & Select
        $siswaList = $this->db->select('id_siswa, nama, nis, nisn')->order_by('nama', 'ASC')->limit(300)->get('master_siswa')->result();

        $data = [
            'user'       => $this->currentUser,
            'judul'      => 'E-Perpustakaan & Sirkulasi Barcode',
            'subjudul'   => 'Manajemen Katalog Buku Fisik & Digital, Peminjaman Barcode Kilat, dan Notifikasi Otomatis',
            'setting'    => $this->dashboard->getSetting(),
            'tp'         => $this->dashboard->getTahun(),
            'tp_active'  => $tp,
            'smt'        => $this->dashboard->getSemester(),
            'smt_active' => $smt,
            'tab'        => $tab,
            'buku_list'  => $bukuList,
            'sirkulasi'  => $sirkulasi,
            'stats'      => $stats,
            'siswa_list' => $siswaList,
            'can_manage' => $this->canManagePerpus(),
        ];

        if ($isAdmin) {
            $data['profile'] = $this->dashboard->getProfileAdmin($this->currentUser->id);
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('perpustakaan/index', $data);
            $this->load->view('_templates/dashboard/_footer', $data);
        } elseif ($isGuru) {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($this->currentUser->id, $idTp, $idSmt);
            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('perpustakaan/index', $data);
            $this->load->view('members/guru/templates/footer', $data);
        } else {
            $data['siswa'] = $this->dashboard->getDataSiswa($this->currentUser->username, $idTp, $idSmt)
                ?: $this->db->get_where('master_siswa', ['username' => $this->currentUser->username])->row();
            $this->load->view('members/siswa/templates/header', $data);
            $this->load->view('perpustakaan/index', $data);
            $this->load->view('members/siswa/templates/footer', $data);
        }
    }

    public function save_buku()
    {
        if (!$this->canManagePerpus()) {
            show_error('Akses ditolak.', 403);
            return;
        }

        $post = $this->input->post(null, true);
        if (!empty($post['judul'])) {
            $this->perpus->saveBuku($post);
            $this->session->set_flashdata('pesan', '<div class="alert alert-success">Katalog buku berhasil disimpan.</div>');
        }
        redirect('perpustakaan?tab=katalog');
    }

    public function delete_buku($id)
    {
        if (!$this->canManagePerpus()) {
            show_error('Akses ditolak.', 403);
            return;
        }
        $this->perpus->deleteBuku((int)$id);
        $this->session->set_flashdata('pesan', '<div class="alert alert-info">Buku berhasil dihapus dari perpustakaan.</div>');
        redirect('perpustakaan?tab=katalog');
    }

    public function pinjam_ajax()
    {
        if (!$this->canManagePerpus()) {
            $this->outputJson(['ok' => false, 'error' => 'Akses ditolak. Hanya petugas perpustakaan / guru / admin.'], 403);
            return;
        }
        if ($this->input->method() !== 'post') {
            $this->outputJson(['ok' => false, 'error' => 'Metode request tidak diizinkan.'], 405);
            return;
        }

        $barcodeBuku = trim((string)$this->input->post('barcode_buku', true));
        $idSiswa     = (int)$this->input->post('id_siswa', true);
        $durasi      = max(1, (int)($this->input->post('durasi', true) ?: 7));
        $catatan     = trim((string)$this->input->post('catatan', true));

        if (empty($barcodeBuku) || empty($idSiswa)) {
            $this->outputJson(['ok' => false, 'error' => 'Scan Barcode Buku dan pilih Siswa wajib diisi.']);
            return;
        }

        $res = $this->perpus->pinjamBuku($barcodeBuku, $idSiswa, $durasi, $catatan);
        $this->outputJson($res);
    }

    public function kembali_ajax()
    {
        if (!$this->canManagePerpus()) {
            $this->outputJson(['ok' => false, 'error' => 'Akses ditolak. Hanya petugas perpustakaan / guru / admin.'], 403);
            return;
        }
        if ($this->input->method() !== 'post') {
            $this->outputJson(['ok' => false, 'error' => 'Metode request tidak diizinkan.'], 405);
            return;
        }

        $sirkulasiId = (int)$this->input->post('sirkulasi_id', true);
        $kondisi     = trim((string)$this->input->post('kondisi', true) ?: 'baik');

        $res = $this->perpus->kembalikanBuku($sirkulasiId, $kondisi);
        $this->outputJson($res);
    }

    private function outputJson($data, $code = 200)
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->_display();
        exit;
    }
}
