<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sdmgtk Controller — Presensi Harian & Manajemen SDM/GTK (Guru & Tendik)
 */
class Sdmgtk extends CI_Controller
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
        $this->load->model('Sdmgtk_model', 'sdm');
    }

    private function outputJson(array $data, int $code = 200): void
    {
        $data['csrf_hash'] = $this->security->get_csrf_hash();
        $this->output->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function canManageSdm(): bool
    {
        if ($this->ion_auth->is_admin()) return true;
        $user = $this->ion_auth->user()->row();
        $tp   = $this->dashboard->getTahunActive();
        $smt  = $this->dashboard->getSemesterActive();
        $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0);
        return $guru && in_array((int)($guru->id_jabatan ?? 0), [1, 2, 6], true); // Kepsek, Waka, Ka TU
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
        // Auto-sync awal jika tabel profil pegawai masih kosong
        if ($this->db->count_all('sdm_pegawai_profil') === 0) {
            $this->sdm->syncFromMasterGuru();
        }

        $tab = trim((string)$this->input->get('tab')) ?: 'presensi';
        $tanggal = trim((string)$this->input->get('tanggal')) ?: date('Y-m-d');
        $bulan = trim((string)$this->input->get('bulan')) ?: date('Y-m');

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $idTp = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $pegawaiList = $this->sdm->getPegawaiList();
        $presensiMap = $this->sdm->getPresensiByDate($tanggal);
        $guruList = $this->db->select('id_guru, nama_guru')->order_by('nama_guru', 'ASC')->get('master_guru')->result();
        $kelasList = $this->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->order_by('nama_kelas', 'ASC')->get('master_kelas')->result();
        $mapelList = $this->db->where('status', '1')->order_by('nama_mapel', 'ASC')->get('master_mapel')->result();

        $user = $this->ion_auth->user()->row();
        $myPegawai = null;
        if (!$this->ion_auth->is_admin() && $user) {
            $gRow = $this->dashboard->getDataGuruByUserId($user->id, $idTp, $idSmt);
            if ($gRow) {
                $myPegawai = $this->sdm->getPegawaiByGuruId((int)$gRow->id_guru);
            }
        }

        $this->renderView('sdmgtk/index.php', [
            'judul'           => 'Presensi & Manajemen SDM / GTK',
            'subjudul'        => 'Kehadiran Harian Guru & Tendik, Cuti/Izin, Piket Substitusi Pengganti, serta PKG/SKP & Diklat PKB',
            'tab_aktif'       => $tab,
            'tanggal_aktif'   => $tanggal,
            'bulan_aktif'     => $bulan,
            'stats'           => $this->sdm->getStats($tanggal),
            'pegawai_list'    => $pegawaiList,
            'presensi_map'    => $presensiMap,
            'cuti_list'       => $this->sdm->getIzinCutiList(100),
            'substitusi_list' => $this->sdm->getSubstitusiList(100),
            'pkg_list'        => $this->sdm->getPkgDiklatList(100),
            'guru_list'       => $guruList,
            'kelas_list'      => $kelasList,
            'mapel_list'      => $mapelList,
            'my_pegawai'      => $myPegawai,
            'can_manage'      => $this->canManageSdm(),
        ]);
    }

    public function sync_guru()
    {
        if (!$this->canManageSdm()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $count = $this->sdm->syncFromMasterGuru();
        $this->outputJson(['status' => true, 'message' => "Sinkronisasi selesai. {$count} guru baru ditambahkan ke direktori SDM GTK."]);
    }

    public function save_pegawai()
    {
        if (!$this->canManageSdm()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        if (trim((string)$this->input->post('nama_lengkap')) === '') {
            $this->outputJson(['status' => false, 'message' => 'Nama lengkap pegawai wajib diisi.'], 400);
            return;
        }
        $id = $this->sdm->savePegawai($this->input->post(null, true));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data profil SDM GTK berhasil disimpan.']);
    }

    public function delete_pegawai()
    {
        if (!$this->canManageSdm()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->sdm->deletePegawai((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data pegawai dihapus.']);
    }

    public function checkin_mandiri()
    {
        $user = $this->ion_auth->user()->row();
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $mode = trim((string)$this->input->post('mode')) ?: 'masuk';
        $idPegawai = (int)$this->input->post('id_pegawai');

        if ($idPegawai <= 0 && $user) {
            $gRow = $this->dashboard->getDataGuruByUserId($user->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0);
            $peg = $gRow ? $this->sdm->getPegawaiByGuruId((int)$gRow->id_guru) : null;
            $idPegawai = $peg ? (int)$peg->id : 0;
        }
        if ($idPegawai <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Profil pegawai tidak ditemukan. Hubungi Admin untuk sinkronisasi SDM.'], 400);
            return;
        }

        $today = date('Y-m-d');
        $now = date('H:i:s');
        $existing = $this->db->get_where('sdm_presensi_harian', ['id_pegawai' => $idPegawai, 'tanggal' => $today])->row();

        if ($mode === 'pulang') {
            $jamMasuk = $existing ? $existing->jam_masuk : $now;
            $status = $existing ? $existing->status : 'hadir';
            $this->sdm->savePresensi($idPegawai, $today, $status, $jamMasuk, $now, 'Check-out mandiri', (int)$user->id);
            $this->outputJson(['status' => true, 'message' => "Check-out pulang tercatat pada {$now}."]);
            return;
        }

        // Batas keterlambatan default 07:15
        $status = (strtotime($now) > strtotime('07:15:00')) ? 'terlambat' : 'hadir';
        $jamPulang = $existing ? $existing->jam_pulang : null;
        $this->sdm->savePresensi($idPegawai, $today, $status, $now, $jamPulang, 'Check-in mandiri', (int)$user->id);
        $this->outputJson(['status' => true, 'message' => "Check-in masuk tercatat pada {$now} (" . strtoupper($status) . ")."]);
    }

    public function save_presensi_harian()
    {
        if (!$this->canManageSdm()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $tanggal = trim((string)$this->input->post('tanggal')) ?: date('Y-m-d');
        $ids = $this->input->post('pegawai_ids');
        $statuses = $this->input->post('status') ?: [];
        $masuk = $this->input->post('jam_masuk') ?: [];
        $pulang = $this->input->post('jam_pulang') ?: [];
        $ket = $this->input->post('keterangan') ?: [];
        $user = $this->ion_auth->user()->row();

        if (!is_array($ids) || empty($ids)) {
            $this->outputJson(['status' => false, 'message' => 'Daftar pegawai kosong.'], 400);
            return;
        }
        $count = 0;
        foreach ($ids as $rawId) {
            $pid = (int)$rawId;
            if ($pid <= 0) continue;
            $st = (string)($statuses[$pid] ?? 'hadir');
            $jm = (string)($masuk[$pid] ?? '');
            $jp = (string)($pulang[$pid] ?? '');
            $kt = (string)($ket[$pid] ?? '');
            $this->sdm->savePresensi($pid, $tanggal, $st, $jm ?: null, $jp ?: null, $kt, $user ? (int)$user->id : 0);
            $count++;
        }
        $this->outputJson(['status' => true, 'message' => "Presensi harian untuk {$count} GTK pada tanggal {$tanggal} berhasil disimpan."]);
    }

    public function save_izin_cuti()
    {
        $idPeg = (int)$this->input->post('id_pegawai');
        $alasan = trim((string)$this->input->post('alasan'));
        if ($idPeg <= 0 || $alasan === '') {
            $this->outputJson(['status' => false, 'message' => 'Pilih pegawai dan isi alasan pengajuan.'], 400);
            return;
        }
        $id = $this->sdm->saveIzinCuti($this->input->post(null, true));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Pengajuan izin / cuti berhasil dikirim.']);
    }

    public function proses_izin_cuti()
    {
        if (!$this->canManageSdm()) {
            $this->outputJson(['status' => false, 'message' => 'Hanya pimpinan/Admin yang dapat memproses persetujuan cuti.'], 403);
            return;
        }
        $id = (int)$this->input->post('id');
        $status = trim((string)$this->input->post('status'));
        $catatan = trim((string)$this->input->post('catatan_approval'));
        $user = $this->ion_auth->user()->row();
        $ok = $this->sdm->prosesIzinCuti($id, $status, $catatan, $user ? (int)$user->id : 0);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Status pengajuan diperbarui & disinkronkan ke presensi.' : 'Data tidak ditemukan.']);
    }

    public function save_substitusi()
    {
        if (!$this->canManageSdm()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $user = $this->ion_auth->user()->row();
        $post = $this->input->post(null, true);
        if (empty($post['id_kelas']) || empty($post['id_guru_berhalangan']) || empty($post['id_guru_pengganti'])) {
            $this->outputJson(['status' => false, 'message' => 'Kelas, guru berhalangan, dan guru pengganti wajib dipilih.'], 400);
            return;
        }
        $post['id_tp'] = $tp ? (int)$tp->id_tp : null;
        $post['id_smt'] = $smt ? (int)$smt->id_smt : null;
        $post['created_by'] = $user ? (int)$user->id : null;
        $id = $this->sdm->saveSubstitusi($post);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Jadwal piket guru pengganti berhasil disimpan.']);
    }

    public function update_substitusi()
    {
        $id = (int)$this->input->post('id');
        $status = trim((string)$this->input->post('status')) ?: 'terlaksana';
        $this->sdm->updateSubstitusiStatus($id, $status);
        $this->outputJson(['status' => true, 'message' => 'Status piket substitusi diperbarui.']);
    }

    public function delete_substitusi()
    {
        if (!$this->canManageSdm()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->sdm->deleteSubstitusi((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data piket substitusi dihapus.']);
    }

    public function save_pkg_diklat()
    {
        if (!$this->canManageSdm()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        if (empty($this->input->post('id_pegawai')) || trim((string)$this->input->post('judul')) === '') {
            $this->outputJson(['status' => false, 'message' => 'Pilih pegawai dan isi judul PKG/Diklat.'], 400);
            return;
        }
        $id = $this->sdm->savePkgDiklat($this->input->post(null, true));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Catatan PKG/SKP atau Diklat PKB berhasil disimpan.']);
    }

    public function delete_pkg_diklat()
    {
        if (!$this->canManageSdm()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->sdm->deletePkgDiklat((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data PKG/Diklat dihapus.']);
    }

    public function cetak_rekap()
    {
        $bulan = trim((string)$this->input->get('bulan')) ?: date('Y-m');
        $this->load->view('sdmgtk/cetak_rekap.php', [
            'setting' => $this->dashboard->getSetting(),
            'bulan'   => $bulan,
            'rows'    => $this->sdm->getRekapBulanan($bulan),
        ]);
    }
}
