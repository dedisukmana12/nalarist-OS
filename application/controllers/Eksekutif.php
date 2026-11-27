<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Eksekutif Controller — Executive Decision Dashboard Kepala Sekolah & Early Warning System (EWS)
 */
class Eksekutif extends CI_Controller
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
        $this->load->model('Eksekutif_model', 'eks');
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
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $idTp = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $this->renderView('eksekutif/index.php', [
            'judul'           => 'Executive Dashboard Kepala Sekolah & EWS',
            'subjudul'        => 'Ringkasan Mutu Sekolah Lintas Bidang & Radar Deteksi Dini Siswa Berisiko (Early Warning System)',
            'kpis'            => $this->eks->getExecutiveKpis($idTp, $idSmt),
            'ews_radar'       => $this->eks->getEwsRadar($idTp, $idSmt, 30),
            'intervensi_list' => $this->eks->getIntervensiList(50),
        ]);
    }

    public function save_intervensi()
    {
        $idSiswa = (int)$this->input->post('id_siswa');
        $rencana = trim((string)$this->input->post('rencana_intervensi'));
        if ($idSiswa <= 0 || $rencana === '') {
            $this->outputJson(['status' => false, 'message' => 'Siswa dan rencana intervensi wajib diisi.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $id = $this->eks->saveIntervensi(array_merge($this->input->post(null, true), [
            'created_by' => $user ? (int)$user->id : null,
        ]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Rencana intervensi EWS berhasil dicatat.']);
    }

    public function update_intervensi()
    {
        $id = (int)$this->input->post('id');
        $status = trim((string)$this->input->post('status')) ?: 'selesai';
        $this->eks->updateIntervensiStatus($id, $status);
        $this->outputJson(['status' => true, 'message' => 'Status tindak lanjut EWS diperbarui.']);
    }
}
