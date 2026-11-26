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
        }
        $this->currentUser = $this->ion_auth->user()->row();
        $this->load->model('Perpustakaan_model', 'perpus');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
    }

    public function index()
    {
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
            'profile'    => $this->dashboard->getProfileAdmin($this->currentUser->id),
            'setting'    => $this->dashboard->getSetting(),
            'tab'        => $tab,
            'buku_list'  => $bukuList,
            'sirkulasi'  => $sirkulasi,
            'stats'      => $stats,
            'siswa_list' => $siswaList,
            'can_manage' => $this->ion_auth->is_admin(),
        ];

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('perpustakaan/index', $data);
        $this->load->view('_templates/dashboard/_footer', $data);
    }

    public function save_buku()
    {
        if (!$this->ion_auth->is_admin()) {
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
        if (!$this->ion_auth->is_admin()) {
            show_error('Akses ditolak.', 403);
            return;
        }
        $this->perpus->deleteBuku((int)$id);
        $this->session->set_flashdata('pesan', '<div class="alert alert-info">Buku berhasil dihapus dari perpustakaan.</div>');
        redirect('perpustakaan?tab=katalog');
    }

    public function pinjam_ajax()
    {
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
