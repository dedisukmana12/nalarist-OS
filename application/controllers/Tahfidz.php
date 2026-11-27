<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Tahfidz Controller — Mutaba'ah Tahfidz/Tahsin & Jurnal Pembiasaan Karakter Harian
 */
class Tahfidz extends CI_Controller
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
        $this->load->model('Tahfidz_model', 'thf');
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
        return ['tp' => $tp, 'smt' => $smt, 'id_tp' => $tp ? (int)$tp->id_tp : 0, 'id_smt' => $smt ? (int)$smt->id_smt : 0];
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
        $tab = trim((string)$this->input->get('tab')) ?: 'setoran';
        $tanggal = trim((string)$this->input->get('tanggal')) ?: date('Y-m-d');
        $idKelas = (int)$this->input->get('kelas');

        $kelasList = $this->db->where(['id_tp' => $ctx['id_tp'], 'id_smt' => $ctx['id_smt']])->order_by('nama_kelas', 'ASC')->get('master_kelas')->result();
        $allSiswa = $this->db->select('id_siswa, nama, nis')->order_by('nama', 'ASC')->limit(400)->get('master_siswa')->result();
        $guruList = $this->db->select('id_guru, nama_guru')->order_by('nama_guru', 'ASC')->get('master_guru')->result();

        if ($idKelas === 0 && !empty($kelasList)) {
            $idKelas = (int)$kelasList[0]->id_kelas;
        }
        $siswaKelas = $this->thf->getSiswaKelas($idKelas, $ctx['id_tp'], $ctx['id_smt']);

        $this->renderView('tahfidz/index.php', [
            'judul'          => 'Tahfidz, Tahsin & Pembiasaan Karakter',
            'subjudul'       => 'Mutaba\'ah Hafalan Al-Qur\'an (Ziyadah/Murojaah), Jurnal Ibadah Harian & Rapor Tahfidz',
            'tab_aktif'      => $tab,
            'tanggal_aktif'  => $tanggal,
            'stats'          => $this->thf->getStats($ctx['id_tp'], $ctx['id_smt'], $tanggal),
            'setoran_list'   => $this->thf->getSetoranList($ctx['id_tp'], $ctx['id_smt'], 0, 150),
            'kelas_list'     => $kelasList,
            'all_siswa'      => $allSiswa,
            'guru_list'      => $guruList,
            'id_kelas'       => $idKelas,
            'siswa_kelas'    => $siswaKelas,
            'pembiasaan_map' => $this->thf->getPembiasaanMap($idKelas, $tanggal),
        ]);
    }

    public function save_setoran()
    {
        $ctx = $this->tpCtx();
        if (empty($this->input->post('id_siswa')) || trim((string)$this->input->post('surah')) === '') {
            $this->outputJson(['status' => false, 'message' => 'Pilih siswa dan isi nama surah setoran.'], 400);
            return;
        }
        $id = $this->thf->saveSetoran(array_merge($this->input->post(null, true), [
            'id_tp'  => $ctx['id_tp'],
            'id_smt' => $ctx['id_smt'],
        ]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Setoran Tahfidz/Tahsin berhasil dicatat.']);
    }

    public function delete_setoran()
    {
        $this->thf->deleteSetoran((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Catatan setoran dihapus.']);
    }

    public function save_pembiasaan_bulk()
    {
        $ctx = $this->tpCtx();
        $idKelas = (int)$this->input->post('id_kelas');
        $tanggal = trim((string)$this->input->post('tanggal')) ?: date('Y-m-d');
        $siswaIds = $this->input->post('siswa_ids');
        if ($idKelas <= 0 || !is_array($siswaIds) || empty($siswaIds)) {
            $this->outputJson(['status' => false, 'message' => 'Daftar siswa kosong.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $saved = $this->thf->savePembiasaanBulk($ctx['id_tp'], $ctx['id_smt'], $idKelas, $tanggal, $siswaIds, $this->input->post(), $user ? (int)$user->id : 0);
        $this->outputJson(['status' => true, 'message' => "Jurnal pembiasaan karakter untuk {$saved} siswa pada {$tanggal} berhasil disimpan."]);
    }

    public function cetak_rapor($idSiswa = 0)
    {
        $ctx = $this->tpCtx();
        $idSiswa = (int)$idSiswa;
        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => $idSiswa])->row();
        if (!$siswa) { show_404(); return; }

        $this->load->view('tahfidz/cetak_rapor.php', [
            'setting'        => $this->dashboard->getSetting(),
            'tp'             => $ctx['tp'],
            'smt'            => $ctx['smt'],
            'siswa'          => $siswa,
            'setoran_list'   => $this->thf->getSetoranList($ctx['id_tp'], $ctx['id_smt'], $idSiswa, 200),
            'rekap_karakter' => $this->thf->getRekapPembiasaanSiswa($idSiswa, $ctx['id_tp'], $ctx['id_smt']),
        ]);
    }
}
