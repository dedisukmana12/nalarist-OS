<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Akreditasi Controller — Repositori Akreditasi BAN-PDM & Perencanaan Berbasis Data (PBD)
 */
class Akreditasi extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth', 'refresh');
            return;
        }
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            redirect($this->ion_auth->in_group('orangtua') ? 'orangtua' : 'dashboard');
            return;
        }
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Akreditasi_model', 'akr');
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
        $tahun = (int)$this->input->get('tahun') ?: (int)date('Y');
        $audit = $this->akr->getAuditKesiapan($tahun);

        $this->renderView('akreditasi/index.php', [
            'judul'       => 'Repositori Akreditasi BAN-PDM & PBD',
            'subjudul'    => 'Auto-Audit Kesiapan Bukti Fisik Lintas Modul NOS & Perencanaan Berbasis Data',
            'tahun_aktif' => $tahun,
            'audit'       => $audit,
        ]);
    }

    public function save_bukti()
    {
        if (empty($this->input->post('id_butir')) || trim((string)$this->input->post('judul_dokumen')) === '') {
            $this->outputJson(['status' => false, 'message' => 'Pilih butir dan isi judul bukti fisik.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $id = $this->akr->saveBukti(array_merge($this->input->post(null, true), ['uploaded_by' => $user ? (int)$user->id : null]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Bukti fisik akreditasi berhasil ditambahkan.']);
    }

    public function verifikasi_bukti()
    {
        $this->akr->verifikasiBukti((int)$this->input->post('id'), 'terverifikasi');
        $this->outputJson(['status' => true, 'message' => 'Bukti fisik ditandai TERVERIFIKASI.']);
    }

    public function delete_bukti()
    {
        $this->akr->deleteBukti((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Bukti fisik dihapus.']);
    }

    public function cetak_kesiapan()
    {
        $tahun = (int)$this->input->get('tahun') ?: (int)date('Y');
        $this->load->view('akreditasi/cetak_kesiapan.php', [
            'setting' => $this->dashboard->getSetting(),
            'tahun'   => $tahun,
            'audit'   => $this->akr->getAuditKesiapan($tahun),
        ]);
    }
}
