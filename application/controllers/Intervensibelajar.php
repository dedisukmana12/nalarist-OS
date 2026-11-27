<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Intervensibelajar Controller
 * Siklus Asesmen Diagnostik (Diferensiasi), Remedial & Pengayaan Terstruktur.
 */
class Intervensibelajar extends CI_Controller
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
        $this->load->model('Intervensibelajar_model', 'ib');
    }

    private function outputJson(array $data, int $code = 200): void
    {
        $data['csrf_hash'] = $this->security->get_csrf_hash();
        $this->output->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function tpCtx(): array
    {
        $tp  = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        return [
            'tp'     => $tp,
            'smt'    => $smt,
            'id_tp'  => $tp ? (int)$tp->id_tp : 0,
            'id_smt' => $smt ? (int)$smt->id_smt : 0,
        ];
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
        $ctx = $this->tpCtx();
        $tab = trim((string)$this->input->get('tab')) ?: 'diagnostik';
        $idKelas = (int)$this->input->get('kelas');

        $kelasList = $this->db->where(['id_tp' => $ctx['id_tp'], 'id_smt' => $ctx['id_smt']])
            ->order_by('nama_kelas', 'ASC')->get('master_kelas')->result();
        $mapelList = $this->db->where('status', '1')->order_by('nama_mapel', 'ASC')->get('master_mapel')->result();
        $allSiswa = $this->db->select('id_siswa, nama, nis')->order_by('nama', 'ASC')->limit(400)->get('master_siswa')->result();

        if ($idKelas === 0 && !empty($kelasList)) {
            $idKelas = (int)$kelasList[0]->id_kelas;
        }

        $siswaKelas = $this->ib->getSiswaKelas($idKelas, $ctx['id_tp'], $ctx['id_smt']);
        $diagMap = $this->ib->getDiagnostikMap($ctx['id_tp'], $ctx['id_smt'], $idKelas);

        $this->renderView('intervensibelajar/index.php', [
            'judul'           => 'Diagnostik, Remedial & Pengayaan',
            'subjudul'        => 'Pemetaan Profil Belajar Diferensiasi, Auto-Deteksi Remedial & Tindak Lanjut Pengayaan Siswa',
            'tab_aktif'       => $tab,
            'stats'           => $this->ib->getStats($ctx['id_tp'], $ctx['id_smt']),
            'kelas_list'      => $kelasList,
            'mapel_list'      => $mapelList,
            'all_siswa'       => $allSiswa,
            'id_kelas'        => $idKelas,
            'siswa_kelas'     => $siswaKelas,
            'diag_map'        => $diagMap,
            'remedial_list'   => $this->ib->getProgramList($ctx['id_tp'], $ctx['id_smt'], 'remedial', 0),
            'pengayaan_list'  => $this->ib->getProgramList($ctx['id_tp'], $ctx['id_smt'], 'pengayaan', 0),
        ]);
    }

    public function save_diagnostik_bulk()
    {
        $ctx = $this->tpCtx();
        $idKelas = (int)$this->input->post('id_kelas');
        $siswaIds = $this->input->post('siswa_ids');
        if ($idKelas <= 0 || !is_array($siswaIds) || empty($siswaIds)) {
            $this->outputJson(['status' => false, 'message' => 'Pilih kelas dengan daftar siswa aktif.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $saved = $this->ib->saveDiagnostikBulk(
            $ctx['id_tp'],
            $ctx['id_smt'],
            $idKelas,
            $siswaIds,
            $this->input->post('gaya_belajar') ?: [],
            $this->input->post('kesiapan_belajar') ?: [],
            $this->input->post('minat_bakat') ?: [],
            $this->input->post('catatan_diferensiasi') ?: [],
            $user ? (int)$user->id : 0
        );
        $this->outputJson(['status' => true, 'message' => "Profil diagnostik belajar untuk {$saved} siswa berhasil disimpan."]);
    }

    public function pull_remedial()
    {
        $ctx = $this->tpCtx();
        $kktp = (float)($this->input->post('kktp') ?: 75);
        $user = $this->ion_auth->user()->row();
        $added = $this->ib->pullRemedialFromRaporMerdeka($ctx['id_tp'], $ctx['id_smt'], $kktp, $user ? (int)$user->id : 0);
        $this->outputJson(['status' => true, 'message' => "Auto-deteksi selesai: {$added} siswa di bawah KKTP {$kktp} ditambahkan ke jadwal remedial."]);
    }

    public function save_program()
    {
        $ctx = $this->tpCtx();
        if (empty($this->input->post('id_siswa')) || empty($this->input->post('id_mapel'))) {
            $this->outputJson(['status' => false, 'message' => 'Pilih siswa dan mata pelajaran.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $id = $this->ib->saveProgram(array_merge($this->input->post(null, true), [
            'id_tp'      => $ctx['id_tp'],
            'id_smt'     => $ctx['id_smt'],
            'created_by' => $user ? (int)$user->id : null,
        ]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Program remedial/pengayaan berhasil ditambahkan.']);
    }

    public function update_hasil()
    {
        $id = (int)$this->input->post('id');
        $nilai = (float)$this->input->post('nilai_akhir');
        $cat = trim((string)$this->input->post('catatan_guru'));
        $ok = $this->ib->updateHasil($id, $nilai, $cat);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Nilai hasil perbaikan & status ketuntasan diperbarui.' : 'Data tidak ditemukan.']);
    }

    public function delete_program()
    {
        $this->ib->deleteProgram((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data program dihapus.']);
    }
}
