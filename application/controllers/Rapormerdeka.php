<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Rapormerdeka Controller
 * Modul Rapor Kurikulum Merdeka (TP/KKTP, Formatif/Sumatif/SAS, Deskripsi Otomatis)
 * & Rapor Projek P5 / P5RA (Rubrik BB, MB, BSH, SB).
 */
class Rapormerdeka extends CI_Controller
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
        $this->load->model('Rapormerdeka_model', 'rm');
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
        $tab = trim((string)$this->input->get('tab')) ?: 'tp';
        $idKelas = (int)$this->input->get('kelas');
        $idMapel = (int)$this->input->get('mapel');
        $tingkat = trim((string)$this->input->get('tingkat'));
        $idProjek = (int)$this->input->get('projek');

        $kelasList = $this->db->where(['id_tp' => $ctx['id_tp'], 'id_smt' => $ctx['id_smt']])
            ->order_by('nama_kelas', 'ASC')->get('master_kelas')->result();
        $mapelList = $this->db->where('status', '1')
            ->order_by('nama_mapel', 'ASC')->get('master_mapel')->result();
        $guruList = $this->db->select('id_guru, nama_guru')->order_by('nama_guru', 'ASC')->get('master_guru')->result();

        if ($idKelas === 0 && !empty($kelasList)) {
            $idKelas = (int)$kelasList[0]->id_kelas;
        }
        if ($idMapel === 0 && !empty($mapelList)) {
            $idMapel = (int)$mapelList[0]->id_mapel;
        }

        $selectedKelas = null;
        foreach ($kelasList as $k) {
            if ((int)$k->id_kelas === $idKelas) {
                $selectedKelas = $k;
                break;
            }
        }
        $tingkatKelas = $selectedKelas ? (string)($selectedKelas->level_id ?? '') : '';

        $tpAll = $this->rm->getTpList($ctx['id_tp'], $ctx['id_smt'], $tab === 'nilai' ? $idMapel : 0, $tab === 'nilai' ? '' : $tingkat);
        $tpForNilai = $this->rm->getTpList($ctx['id_tp'], $ctx['id_smt'], $idMapel, $tingkatKelas);
        if (empty($tpForNilai)) {
            $tpForNilai = $this->rm->getTpList($ctx['id_tp'], $ctx['id_smt'], $idMapel, '');
        }

        $siswaKelas = $this->rm->getSiswaKelas($idKelas, $ctx['id_tp'], $ctx['id_smt']);
        $nilaiTpMap = ($idKelas > 0 && $idMapel > 0) ? $this->rm->getNilaiTpMap($ctx['id_tp'], $ctx['id_smt'], $idKelas, $idMapel) : [];
        $nilaiAkhirMap = ($idKelas > 0 && $idMapel > 0) ? $this->rm->getNilaiAkhirMap($ctx['id_tp'], $ctx['id_smt'], $idKelas, $idMapel) : [];

        $projekList = $this->rm->getProjekList($ctx['id_tp'], $ctx['id_smt']);
        if ($idProjek === 0 && !empty($projekList)) {
            $idProjek = (int)$projekList[0]->id;
        }
        $selectedProjek = null;
        foreach ($projekList as $p) {
            if ((int)$p->id === $idProjek) {
                $selectedProjek = $p;
                break;
            }
        }
        $p5NilaiMap = ($idProjek > 0 && $idKelas > 0) ? $this->rm->getP5NilaiMap($idProjek, $idKelas) : [];

        $this->renderView('rapormerdeka/index.php', [
            'judul'           => 'Rapor Kurikulum Merdeka & P5 / P5RA',
            'subjudul'        => 'Penilaian Berbasis Tujuan Pembelajaran (TP/KKTP), Deskripsi Otomatis & Rubrik Projek P5/P5RA',
            'tab_aktif'       => $tab,
            'stats'           => $this->rm->getStats($ctx['id_tp'], $ctx['id_smt']),
            'kelas_list'      => $kelasList,
            'mapel_list'      => $mapelList,
            'guru_list'       => $guruList,
            'id_kelas'        => $idKelas,
            'id_mapel'        => $idMapel,
            'tingkat_filter'  => $tingkat,
            'selected_kelas'  => $selectedKelas,
            'tp_list'         => $tpAll,
            'tp_for_nilai'    => $tpForNilai,
            'siswa_kelas'     => $siswaKelas,
            'nilai_tp_map'    => $nilaiTpMap,
            'nilai_akhir_map' => $nilaiAkhirMap,
            'projek_list'     => $projekList,
            'id_projek'       => $idProjek,
            'selected_projek' => $selectedProjek,
            'p5_nilai_map'    => $p5NilaiMap,
        ]);
    }

    public function save_tp()
    {
        $ctx = $this->tpCtx();
        $idMapel = (int)$this->input->post('id_mapel');
        $desc = trim((string)$this->input->post('deskripsi_tp'));
        if ($idMapel <= 0 || $desc === '') {
            $this->outputJson(['status' => false, 'message' => 'Mata pelajaran dan deskripsi TP wajib diisi.'], 400);
            return;
        }
        $user = $this->ion_auth->user()->row();
        $id = $this->rm->saveTp(array_merge($this->input->post(null, true), [
            'id_tp'      => $ctx['id_tp'],
            'id_smt'     => $ctx['id_smt'],
            'created_by' => $user ? (int)$user->id : null,
        ]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Tujuan Pembelajaran (TP) & KKTP berhasil disimpan.']);
    }

    public function delete_tp()
    {
        $id = (int)$this->input->post('id');
        if ($id <= 0) {
            $this->outputJson(['status' => false, 'message' => 'ID TP tidak valid.'], 400);
            return;
        }
        $this->rm->deleteTp($id);
        $this->outputJson(['status' => true, 'message' => 'Tujuan Pembelajaran dihapus.']);
    }

    public function save_nilai_bulk()
    {
        $ctx = $this->tpCtx();
        $idKelas = (int)$this->input->post('id_kelas');
        $idMapel = (int)$this->input->post('id_mapel');
        $siswaIds = $this->input->post('siswa_ids');
        if ($idKelas <= 0 || $idMapel <= 0 || !is_array($siswaIds) || empty($siswaIds)) {
            $this->outputJson(['status' => false, 'message' => 'Pilih kelas, mapel, dan pastikan daftar siswa tersedia.'], 400);
            return;
        }

        $kelasRow = $this->db->get_where('master_kelas', ['id_kelas' => $idKelas])->row();
        $tingkatKelas = $kelasRow ? (string)($kelasRow->level_id ?? '') : '';
        $tpList = $this->rm->getTpList($ctx['id_tp'], $ctx['id_smt'], $idMapel, $tingkatKelas);
        if (empty($tpList)) {
            $tpList = $this->rm->getTpList($ctx['id_tp'], $ctx['id_smt'], $idMapel, '');
        }

        $sumatif = $this->input->post('sumatif') ?: [];
        $formatif = $this->input->post('formatif') ?: [];
        $sas = $this->input->post('sas') ?: [];
        $user = $this->ion_auth->user()->row();

        $saved = $this->rm->saveNilaiBulk(
            $ctx['id_tp'],
            $ctx['id_smt'],
            $idKelas,
            $idMapel,
            $siswaIds,
            $tpList,
            is_array($sumatif) ? $sumatif : [],
            is_array($formatif) ? $formatif : [],
            is_array($sas) ? $sas : [],
            $user ? (int)$user->id : 0
        );

        $this->outputJson([
            'status'  => true,
            'message' => "Nilai Kurikulum Merdeka & deskripsi otomatis untuk {$saved} siswa berhasil disimpan.",
        ]);
    }

    public function save_projek()
    {
        $ctx = $this->tpCtx();
        $judul = trim((string)$this->input->post('judul_projek'));
        if ($judul === '') {
            $this->outputJson(['status' => false, 'message' => 'Judul projek P5/P5RA wajib diisi.'], 400);
            return;
        }
        $id = $this->rm->saveProjek(array_merge($this->input->post(null, true), [
            'id_tp'  => $ctx['id_tp'],
            'id_smt' => $ctx['id_smt'],
        ]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Projek P5 / P5RA berhasil disimpan.']);
    }

    public function delete_projek()
    {
        $id = (int)$this->input->post('id');
        if ($id <= 0) {
            $this->outputJson(['status' => false, 'message' => 'ID projek tidak valid.'], 400);
            return;
        }
        $this->rm->deleteProjek($id);
        $this->outputJson(['status' => true, 'message' => 'Projek P5 / P5RA dihapus.']);
    }

    public function save_p5_nilai_bulk()
    {
        $idProjek = (int)$this->input->post('id_projek');
        $idKelas = (int)$this->input->post('id_kelas');
        $siswaIds = $this->input->post('siswa_ids');
        $capaian = $this->input->post('capaian') ?: [];
        $catatan = $this->input->post('catatan') ?: [];

        if ($idProjek <= 0 || $idKelas <= 0 || !is_array($siswaIds) || empty($siswaIds)) {
            $this->outputJson(['status' => false, 'message' => 'Data projek, kelas, dan siswa wajib lengkap.'], 400);
            return;
        }

        $user = $this->ion_auth->user()->row();
        $saved = $this->rm->saveP5NilaiBulk(
            $idProjek,
            $idKelas,
            $siswaIds,
            is_array($capaian) ? $capaian : [],
            is_array($catatan) ? $catatan : [],
            $user ? (int)$user->id : 0
        );

        $this->outputJson([
            'status'  => true,
            'message' => "Penilaian rubrik P5 / P5RA untuk {$saved} siswa berhasil disimpan.",
        ]);
    }

    public function cetak_intrakurikuler($idSiswa = 0)
    {
        $ctx = $this->tpCtx();
        $idSiswa = (int)$idSiswa;
        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => $idSiswa])->row();
        if (!$siswa) {
            show_404();
            return;
        }

        $kelasSiswa = $this->db->select('mk.nama_kelas, mk.level_id, g.nama_guru AS wali_kelas, g.nip AS nip_wali')
            ->from('kelas_siswa ks')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->join('master_guru g', 'g.id_guru = mk.guru_id', 'left')
            ->where(['ks.id_siswa' => $idSiswa, 'ks.id_tp' => $ctx['id_tp'], 'ks.id_smt' => $ctx['id_smt']])
            ->get()->row();

        $this->load->view('rapormerdeka/cetak_intrakurikuler.php', [
            'setting'    => $this->dashboard->getSetting(),
            'tp'         => $ctx['tp'],
            'smt'        => $ctx['smt'],
            'siswa'      => $siswa,
            'kelas_info' => $kelasSiswa,
            'nilai_list' => $this->rm->getRaporIntrakurikulerSiswa($idSiswa, $ctx['id_tp'], $ctx['id_smt']),
        ]);
    }

    public function cetak_p5($idSiswa = 0)
    {
        $ctx = $this->tpCtx();
        $idSiswa = (int)$idSiswa;
        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => $idSiswa])->row();
        if (!$siswa) {
            show_404();
            return;
        }

        $kelasSiswa = $this->db->select('mk.nama_kelas, mk.level_id, g.nama_guru AS wali_kelas, g.nip AS nip_wali')
            ->from('kelas_siswa ks')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->join('master_guru g', 'g.id_guru = mk.guru_id', 'left')
            ->where(['ks.id_siswa' => $idSiswa, 'ks.id_tp' => $ctx['id_tp'], 'ks.id_smt' => $ctx['id_smt']])
            ->get()->row();

        $this->load->view('rapormerdeka/cetak_p5.php', [
            'setting'    => $this->dashboard->getSetting(),
            'tp'         => $ctx['tp'],
            'smt'        => $ctx['smt'],
            'siswa'      => $siswa,
            'kelas_info' => $kelasSiswa,
            'p5_groups'  => $this->rm->getRaporP5Siswa($idSiswa, $ctx['id_tp'], $ctx['id_smt']),
        ]);
    }
}
