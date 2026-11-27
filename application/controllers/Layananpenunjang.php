<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Layananpenunjang Controller — UKS Rekam Medis & POS Kantin Cashless
 */
class Layananpenunjang extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth', 'refresh');
            return;
        }
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('bendahara')) {
            redirect($this->ion_auth->in_group('orangtua') ? 'orangtua' : 'dashboard');
            return;
        }
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Layananpenunjang_model', 'lp');
    }

    private function outputJson(array $data, int $code = 200): void
    {
        $data['csrf_hash'] = $this->security->get_csrf_hash();
        $this->output->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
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
        $tab = trim((string)$this->input->get('tab')) ?: 'uks';
        $allSiswa = $this->db->select('s.id_siswa, s.nama, s.nis, COALESCE(d.saldo, 0) AS saldo')
            ->from('master_siswa s')
            ->join('keu_saldo_deposit d', 'd.id_siswa = s.id_siswa', 'left')
            ->order_by('s.nama', 'ASC')->limit(400)->get()->result();

        $this->renderView('layananpenunjang/index.php', [
            'judul'           => 'UKS Rekam Medis & POS Kantin Cashless',
            'subjudul'        => 'Profil Kesehatan Siswa, Log Kunjungan UKS, serta Transaksi Kantin Non-Tunai Kartu Pelajar',
            'tab_aktif'       => $tab,
            'stats'           => $this->lp->getStats(),
            'all_siswa'       => $allSiswa,
            'rekam_list'      => $this->lp->getRekamMedisList(),
            'kunjungan_list'  => $this->lp->getKunjunganList(),
            'produk_list'     => $this->lp->getProdukList(),
            'transaksi_list'  => $this->lp->getTransaksiList(),
        ]);
    }

    public function save_rekam_medis()
    {
        if (empty($this->input->post('id_siswa'))) {
            $this->outputJson(['status' => false, 'message' => 'Pilih siswa terlebih dahulu.'], 400);
            return;
        }
        $this->lp->saveRekamMedis($this->input->post(null, true));
        $this->outputJson(['status' => true, 'message' => 'Profil rekam medis UKS siswa disimpan.']);
    }

    public function save_kunjungan()
    {
        if (empty($this->input->post('id_siswa')) || trim((string)$this->input->post('keluhan')) === '') {
            $this->outputJson(['status' => false, 'message' => 'Pilih siswa dan isi keluhan kesehatan.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $id = $this->lp->saveKunjungan(array_merge($this->input->post(null, true), ['created_by' => $user ? (int)$user->id : null]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Kunjungan UKS berhasil dicatat.']);
    }

    public function delete_kunjungan()
    {
        $this->lp->deleteKunjungan((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Log kunjungan UKS dihapus.']);
    }

    public function save_produk()
    {
        if (trim((string)$this->input->post('nama_produk')) === '') {
            $this->outputJson(['status' => false, 'message' => 'Nama produk wajib diisi.'], 400);
            return;
        }
        $this->lp->saveProduk($this->input->post(null, true));
        $this->outputJson(['status' => true, 'message' => 'Produk kantin/koperasi ditambahkan.']);
    }

    public function delete_produk()
    {
        $this->lp->deleteProduk((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Produk dinonaktifkan.']);
    }

    public function topup_saldo()
    {
        $idSiswa = (int)$this->input->post('id_siswa');
        $nominal = (int)preg_replace('/[^0-9]/', '', (string)$this->input->post('nominal'));
        if ($idSiswa <= 0 || $nominal <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Pilih siswa dan masukkan nominal top-up valid.'], 400);
            return;
        }
        $newSaldo = $this->lp->topupSaldo($idSiswa, $nominal);
        $this->outputJson(['status' => true, 'message' => 'Top-up berhasil! Saldo kartu pelajar sekarang: Rp ' . number_format($newSaldo, 0, ',', '.')]);
    }

    public function checkout_kantin()
    {
        $idSiswa = (int)$this->input->post('id_siswa');
        $idProduk = (int)$this->input->post('id_produk');
        $qty = (int)($this->input->post('qty') ?: 1);
        $metode = trim((string)$this->input->post('metode')) ?: 'saldo_deposit';
        $user = $this->ion_auth->user()->row();
        if ($idSiswa <= 0 || $idProduk <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Pilih siswa dan produk belanja.'], 400);
            return;
        }
        $res = $this->lp->checkoutKantin($idSiswa, $idProduk, $qty, $metode, $user ? (int)$user->id : 0);
        $this->outputJson(['status' => $res['ok'], 'message' => $res['message']], $res['ok'] ? 200 : 400);
    }
}
