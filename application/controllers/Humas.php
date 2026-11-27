<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Humas Controller
 * Menu Induk Hubungan Masyarakat & Kemitraan (6 Submenu)
 */
class Humas extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        if (function_exists('saas_require_feature')) saas_require_feature('wakamad', 'Ekosistem Wakil Kepala & PKKM');
        if (!$this->ion_auth->logged_in()) {
            redirect('auth', 'refresh');
            return;
        }
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('kesiswaan') && !$this->ion_auth->in_group('bk') && !$this->ion_auth->in_group('bendahara')) {
            redirect($this->ion_auth->in_group('orangtua') ? 'orangtua' : 'dashboard');
            return;
        }
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Humas_model', 'humas');
    }

    private function outputJson(array $data, int $code = 200): void
    {
        $this->output->set_status_header($code)->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function canManageHumas(): bool
    {
        if ($this->ion_auth->is_admin()) return true;
        $user = $this->ion_auth->user()->row();
        $tp   = $this->dashboard->getTahunActive();
        $smt  = $this->dashboard->getSemesterActive();
        $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0);
        return $guru && in_array((int)($guru->id_jabatan ?? 0), [1, 2], true);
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

    private function tpCtx(): array
    {
        $tp  = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        return ['tp' => $tp, 'smt' => $smt, 'id_tp' => $tp ? (int)$tp->id_tp : 0, 'id_smt' => $smt ? (int)$smt->id_smt : 0];
    }

    public function index() { redirect('humas/proker'); }

    // 1. Program Kerja Humas
    public function proker()
    {
        $ctx = $this->tpCtx();
        $siklus = trim((string)$this->input->get('siklus'));
        $this->renderView('humas/proker.php', [
            'judul'        => 'Dashboard & Program Kerja Humas',
            'subjudul'     => 'Program Kerja Wakil Kepala Bidang Humas — PMA 16/2020 (Komite) & UU 14/2008 (PPID Kemenag)',
            'proker_list'  => $this->humas->getProkerList($ctx['id_tp'], $siklus ?: null),
            'proker_stats' => $this->humas->getProkerStats($ctx['id_tp']),
            'global_stats' => $this->humas->getGlobalStats($ctx['id_tp']),
            'siklus_aktif' => $siklus,
            'can_manage'   => $this->canManageHumas(),
        ]);
    }

    public function save_proker()
    {
        if (!$this->canManageHumas()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $ctx = $this->tpCtx();
        if (trim((string)$this->input->post('nama_program')) === '') { $this->outputJson(['status' => false, 'message' => 'Nama program wajib diisi.'], 400); return; }
        $id = $this->humas->saveProker(array_merge($this->input->post(), ['id_tp' => $ctx['id_tp']]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Program kerja humas disimpan.']);
    }

    public function delete_proker()
    {
        if (!$this->canManageHumas()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->humas->deleteProker((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Program kerja dihapus.']);
    }

    public function cetak_proker()
    {
        $ctx = $this->tpCtx();
        $this->load->view('humas/cetak_proker.php', [
            'setting'     => $this->dashboard->getSetting(),
            'tp'          => $ctx['tp'],
            'smt'         => $ctx['smt'],
            'proker_list' => $this->humas->getProkerList($ctx['id_tp']),
        ]);
    }

    // 2. Komite Madrasah & Aspirasi (PMA 16/2020)
    public function komite()
    {
        $ctx = $this->tpCtx();
        $tab = trim((string)$this->input->get('tab')) ?: 'pengurus';
        $this->renderView('humas/komite.php', [
            'judul'        => 'Komite Madrasah & Aspirasi (PMA 16/2020)',
            'subjudul'     => 'Struktur Pengurus Komite, Rapat Pleno Pertimbangan RKAM/KURMA & Kanal Aspirasi Wali Murid',
            'global_stats' => $this->humas->getGlobalStats($ctx['id_tp']),
            'tab_aktif'    => $tab,
            'can_manage'   => $this->canManageHumas(),
            'komite_list'  => $this->humas->getKomiteList($ctx['id_tp'], $tab),
        ]);
    }

    public function save_komite()
    {
        if (!$this->canManageHumas()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $ctx = $this->tpCtx();
        if (trim((string)$this->input->post('nama_atau_agenda')) === '') { $this->outputJson(['status' => false, 'message' => 'Nama/agenda wajib diisi.'], 400); return; }
        $id = $this->humas->saveKomite(array_merge($this->input->post(), ['id_tp' => $ctx['id_tp']]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data komite/aspirasi disimpan.']);
    }

    public function delete_komite()
    {
        if (!$this->canManageHumas()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->humas->deleteKomite((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data komite dihapus.']);
    }

    // 3. Kemitraan, MoU & Stakeholder
    public function kemitraan()
    {
        $ctx = $this->tpCtx();
        $kat = trim((string)$this->input->get('kategori'));
        $this->renderView('humas/kemitraan.php', [
            'judul'          => 'Kemitraan, MoU & Stakeholder',
            'subjudul'       => 'Register Kerja Sama Instansi Pemerintah, Puskesmas, PTKIN, Pesantren, BAZNAS & DUDI',
            'global_stats'   => $this->humas->getGlobalStats($ctx['id_tp']),
            'kategori_aktif' => $kat,
            'can_manage'     => $this->canManageHumas(),
            'mitra_list'     => $this->humas->getKemitraanList($ctx['id_tp'], $kat ?: null),
        ]);
    }

    public function save_kemitraan()
    {
        if (!$this->canManageHumas()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $ctx = $this->tpCtx();
        if (trim((string)$this->input->post('nama_mitra')) === '') { $this->outputJson(['status' => false, 'message' => 'Nama mitra wajib diisi.'], 400); return; }
        $id = $this->humas->saveKemitraan(array_merge($this->input->post(), ['id_tp' => $ctx['id_tp']]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data kemitraan/MoU disimpan.']);
    }

    public function delete_kemitraan()
    {
        if (!$this->canManageHumas()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->humas->deleteKemitraan((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data kemitraan dihapus.']);
    }

    // 4. Publikasi, Berita & Pengumuman
    public function publikasi()
    {
        $ctx = $this->tpCtx();
        $kanal = trim((string)$this->input->get('kanal'));
        $this->renderView('humas/publikasi.php', [
            'judul'        => 'Publikasi, Berita & Pengumuman',
            'subjudul'     => 'Amplifikasi Citra Positif & Prestasi Madrasah pada Website, MedSos & Portal Kanwil Kemenag',
            'global_stats' => $this->humas->getGlobalStats($ctx['id_tp']),
            'kanal_aktif'  => $kanal,
            'can_manage'   => $this->canManageHumas(),
            'pub_list'     => $this->humas->getPublikasiList($ctx['id_tp'], $kanal ?: null),
        ]);
    }

    public function save_publikasi()
    {
        if (!$this->canManageHumas()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $ctx = $this->tpCtx();
        if (trim((string)$this->input->post('judul_konten')) === '') { $this->outputJson(['status' => false, 'message' => 'Judul konten wajib diisi.'], 400); return; }
        $id = $this->humas->savePublikasi(array_merge($this->input->post(), ['id_tp' => $ctx['id_tp']]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data publikasi disimpan.']);
    }

    public function delete_publikasi()
    {
        if (!$this->canManageHumas()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->humas->deletePublikasi((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data publikasi dihapus.']);
    }

    // 5. Buku Tamu Dinas & Layanan PPID (UU 14/2008)
    public function tamu_ppid()
    {
        $ctx = $this->tpCtx();
        $tab = trim((string)$this->input->get('tab')) ?: 'buku_tamu';
        $this->renderView('humas/tamu_ppid.php', [
            'judul'        => 'Buku Tamu Dinas & Layanan PPID',
            'subjudul'     => 'Pencatatan Kunjungan Instansi/Pengawas & Permohonan Informasi Publik (UU 14/2008 KIP)',
            'global_stats' => $this->humas->getGlobalStats($ctx['id_tp']),
            'tab_aktif'    => $tab,
            'can_manage'   => true, // Piket / TU / Humas dapat mencatat tamu
            'rows_list'    => $this->humas->getTamuPpidList($ctx['id_tp'], $tab === 'ppid' ? 'ppid' : 'buku_tamu'),
        ]);
    }

    public function save_tamu_ppid()
    {
        $ctx = $this->tpCtx();
        if (trim((string)$this->input->post('nama_tamu_pemohon')) === '') { $this->outputJson(['status' => false, 'message' => 'Nama tamu/pemohon wajib diisi.'], 400); return; }
        $id = $this->humas->saveTamuPpid(array_merge($this->input->post(), ['id_tp' => $ctx['id_tp']]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Catatan tamu/PPID disimpan.']);
    }

    public function delete_tamu_ppid()
    {
        if (!$this->canManageHumas()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->humas->deleteTamuPpid((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data dihapus.']);
    }

    // 6. Laporan & PKKM Humas
    public function laporan()
    {
        $ctx = $this->tpCtx();
        $this->renderView('humas/laporan.php', [
            'judul'        => 'Laporan & Kesiapan PKKM / Akreditasi Humas',
            'subjudul'     => 'Matriks Bukti Fisik (Evidence) PKKM & Akreditasi BAN-PDM Bidang Humas & Kemitraan',
            'global_stats' => $this->humas->getGlobalStats($ctx['id_tp']),
            'proker_stats' => $this->humas->getProkerStats($ctx['id_tp']),
        ]);
    }

    public function cetak_laporan()
    {
        $ctx = $this->tpCtx();
        $this->load->view('humas/cetak_laporan.php', [
            'setting'      => $this->dashboard->getSetting(),
            'tp'           => $ctx['tp'],
            'smt'          => $ctx['smt'],
            'global_stats' => $this->humas->getGlobalStats($ctx['id_tp']),
            'proker_stats' => $this->humas->getProkerStats($ctx['id_tp']),
            'mitra_list'   => $this->humas->getKemitraanList($ctx['id_tp']),
            'pub_list'     => $this->humas->getPublikasiList($ctx['id_tp']),
        ]);
    }
}
