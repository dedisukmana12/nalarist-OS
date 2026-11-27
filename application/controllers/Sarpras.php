<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Sarpras Controller
 * Menu Induk Sarana & Prasarana Madrasah (6 Submenu)
 */
class Sarpras extends CI_Controller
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
        $this->load->model('Sarpras_model', 'sarpras');
    }

    private function outputJson(array $data, int $code = 200): void
    {
        $this->output->set_status_header($code)->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function canManageSarpras(): bool
    {
        if ($this->ion_auth->is_admin()) return true;
        $user = $this->ion_auth->user()->row();
        $tp   = $this->dashboard->getTahunActive();
        $smt  = $this->dashboard->getSemesterActive();
        $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0);
        return $guru && in_array((int)($guru->id_jabatan ?? 0), [1, 2, 6], true); // Kepsek, Wakil Kepala, KA TU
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

    public function index() { redirect('sarpras/proker'); }

    // 1. Program Kerja & RKAM Sarpras
    public function proker()
    {
        $ctx = $this->tpCtx();
        $siklus = trim((string)$this->input->get('siklus'));
        $this->renderView('sarpras/proker.php', [
            'judul'        => 'Dashboard & Program Kerja Sarpras',
            'subjudul'     => 'Program Kerja Wakil Kepala Bidang Sarpras — Permendikbudristek 22/2023 & Penatausahaan Aset/BMN',
            'proker_list'  => $this->sarpras->getProkerList($ctx['id_tp'], $siklus ?: null),
            'proker_stats' => $this->sarpras->getProkerStats($ctx['id_tp']),
            'global_stats' => $this->sarpras->getGlobalStats($ctx['id_tp']),
            'siklus_aktif' => $siklus,
            'can_manage'   => $this->canManageSarpras(),
        ]);
    }

    public function save_proker()
    {
        if (!$this->canManageSarpras()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $ctx = $this->tpCtx();
        if (trim((string)$this->input->post('nama_program')) === '') { $this->outputJson(['status' => false, 'message' => 'Nama program wajib diisi.'], 400); return; }
        $id = $this->sarpras->saveProker(array_merge($this->input->post(), ['id_tp' => $ctx['id_tp']]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Program kerja sarpras disimpan.']);
    }

    public function delete_proker()
    {
        if (!$this->canManageSarpras()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->sarpras->deleteProker((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Program kerja dihapus.']);
    }

    public function cetak_proker()
    {
        $ctx = $this->tpCtx();
        $this->load->view('sarpras/cetak_proker.php', [
            'setting'     => $this->dashboard->getSetting(),
            'tp'          => $ctx['tp'],
            'smt'         => $ctx['smt'],
            'proker_list' => $this->sarpras->getProkerList($ctx['id_tp']),
        ]);
    }

    // 2. Inventaris Aset & Ruang (KIR)
    public function inventaris()
    {
        $ctx = $this->tpCtx();
        $kat = trim((string)$this->input->get('kategori'));
        $knd = trim((string)$this->input->get('kondisi'));
        $this->renderView('sarpras/inventaris.php', [
            'judul'          => 'Inventaris Aset & Ruang (KIR)',
            'subjudul'       => 'Buku Induk Barang Inventaris & Barang Habis Pakai (Permendikbudristek 22/2023 & BMN)',
            'global_stats'   => $this->sarpras->getGlobalStats($ctx['id_tp']),
            'kategori_aktif' => $kat,
            'kondisi_aktif'  => $knd,
            'can_manage'     => $this->canManageSarpras(),
            'inv_list'       => $this->sarpras->getInventarisList($kat ?: null, $knd ?: null),
        ]);
    }

    public function save_inventaris()
    {
        if (!$this->canManageSarpras()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        if (trim((string)$this->input->post('nama_barang')) === '') { $this->outputJson(['status' => false, 'message' => 'Nama barang wajib diisi.'], 400); return; }
        $id = $this->sarpras->saveInventaris($this->input->post());
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data inventaris disimpan.']);
    }

    public function delete_inventaris()
    {
        if (!$this->canManageSarpras()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->sarpras->deleteInventaris((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data inventaris dihapus.']);
    }

    public function cetak_kir()
    {
        $ctx = $this->tpCtx();
        $this->load->view('sarpras/cetak_kir.php', [
            'setting'  => $this->dashboard->getSetting(),
            'tp'       => $ctx['tp'],
            'inv_list' => $this->sarpras->getInventarisList(),
        ]);
    }

    // 3. Pemeliharaan, Perbaikan & 7K
    public function pemeliharaan()
    {
        $ctx = $this->tpCtx();
        $st  = trim((string)$this->input->get('status'));
        $this->renderView('sarpras/pemeliharaan.php', [
            'judul'        => 'Pemeliharaan, Perbaikan & Program 7K',
            'subjudul'     => 'Tiket Kerusakan Fasilitas, Jadwal Servis Berkala & Inspeksi Kebersihan 7K (KBC Ekoteologi)',
            'status_aktif' => $st,
            'can_manage'   => $this->canManageSarpras(),
            'maint_list'   => $this->sarpras->getPemeliharaanList($ctx['id_tp'], $st ?: null),
            'inv_list'     => $this->sarpras->getInventarisList(),
        ]);
    }

    public function save_pemeliharaan()
    {
        $ctx = $this->tpCtx();
        if (trim((string)$this->input->post('uraian')) === '') { $this->outputJson(['status' => false, 'message' => 'Uraian wajib diisi.'], 400); return; }
        $id = $this->sarpras->savePemeliharaan(array_merge($this->input->post(), ['id_tp' => $ctx['id_tp']]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Laporan pemeliharaan disimpan.']);
    }

    public function delete_pemeliharaan()
    {
        if (!$this->canManageSarpras()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->sarpras->deletePemeliharaan((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data pemeliharaan dihapus.']);
    }

    // 4. Peminjaman & Pemanfaatan Fasilitas
    public function peminjaman()
    {
        $ctx = $this->tpCtx();
        $st  = trim((string)$this->input->get('status'));
        $this->renderView('sarpras/peminjaman.php', [
            'judul'        => 'Peminjaman & Pemanfaatan Fasilitas',
            'subjudul'     => 'Booking Ruang Lab/Aula & Log Peminjaman Alat Pembelajaran (LCD, Sound System, Lab IPA)',
            'status_aktif' => $st,
            'can_manage'   => $this->canManageSarpras(),
            'pinjam_list'  => $this->sarpras->getPeminjamanList($ctx['id_tp'], $st ?: null),
            'inv_list'     => $this->sarpras->getInventarisList(),
        ]);
    }

    public function save_peminjaman()
    {
        $ctx = $this->tpCtx();
        if (trim((string)$this->input->post('nama_fasilitas')) === '') { $this->outputJson(['status' => false, 'message' => 'Nama fasilitas wajib diisi.'], 400); return; }
        $id = $this->sarpras->savePeminjaman(array_merge($this->input->post(), ['id_tp' => $ctx['id_tp']]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data peminjaman disimpan.']);
    }

    public function delete_peminjaman()
    {
        if (!$this->canManageSarpras()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->sarpras->deletePeminjaman((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data peminjaman dihapus.']);
    }

    // 5. Pengadaan & Penghapusan Aset
    public function pengadaan()
    {
        $ctx = $this->tpCtx();
        $tab = trim((string)$this->input->get('tab')) ?: 'pengadaan';
        $this->renderView('sarpras/pengadaan.php', [
            'judul'       => 'Usulan Pengadaan (RKAM) & Penghapusan Aset',
            'subjudul'    => 'Perencanaan Pengadaan Sarana Baru & Berita Acara Penghapusan Barang Rusak Berat',
            'tab_aktif'   => $tab,
            'can_manage'  => $this->canManageSarpras(),
            'usulan_list' => $this->sarpras->getUsulanList($ctx['id_tp'], $tab === 'penghapusan' ? 'penghapusan' : 'pengadaan'),
        ]);
    }

    public function save_usulan()
    {
        $ctx = $this->tpCtx();
        if (trim((string)$this->input->post('nama_item')) === '') { $this->outputJson(['status' => false, 'message' => 'Nama item wajib diisi.'], 400); return; }
        $id = $this->sarpras->saveUsulan(array_merge($this->input->post(), ['id_tp' => $ctx['id_tp']]));
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Usulan sarpras disimpan.']);
    }

    public function delete_usulan()
    {
        if (!$this->canManageSarpras()) { $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403); return; }
        $this->sarpras->deleteUsulan((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Usulan dihapus.']);
    }

    public function cetak_ba_hapus($id = 0)
    {
        $ctx = $this->tpCtx();
        $row = $this->sarpras->getUsulanById((int)$id);
        if (!$row) { show_404(); return; }
        $this->load->view('sarpras/cetak_ba_hapus.php', [
            'setting' => $this->dashboard->getSetting(),
            'tp'      => $ctx['tp'],
            'usulan'  => $row,
        ]);
    }

    // 6. Laporan & PKKM Sarpras
    public function laporan()
    {
        $ctx = $this->tpCtx();
        $this->renderView('sarpras/laporan.php', [
            'judul'        => 'Laporan & Kesiapan PKKM / Akreditasi Sarpras',
            'subjudul'     => 'Matriks Bukti Fisik (Evidence) PKKM & Akreditasi BAN-PDM Bidang Sarana Prasarana',
            'global_stats' => $this->sarpras->getGlobalStats($ctx['id_tp']),
            'proker_stats' => $this->sarpras->getProkerStats($ctx['id_tp']),
        ]);
    }

    public function cetak_laporan()
    {
        $ctx = $this->tpCtx();
        $this->load->view('sarpras/cetak_laporan.php', [
            'setting'      => $this->dashboard->getSetting(),
            'tp'           => $ctx['tp'],
            'smt'          => $ctx['smt'],
            'global_stats' => $this->sarpras->getGlobalStats($ctx['id_tp']),
            'proker_stats' => $this->sarpras->getProkerStats($ctx['id_tp']),
            'inv_list'     => $this->sarpras->getInventarisList(),
            'usulan_list'  => $this->sarpras->getUsulanList($ctx['id_tp']),
        ]);
    }
}
