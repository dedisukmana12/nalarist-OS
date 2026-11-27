<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kesiswaan Controller
 * Menu Induk Kesiswaan Madrasah (7 Submenu Terstruktur)
 */
class Kesiswaan extends CI_Controller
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
        $this->load->model('Kesiswaan_model', 'kesiswaan');
    }

    private function outputJson(array $data, int $code = 200): void
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function canManageKesiswaan(): bool
    {
        if ($this->ion_auth->is_admin() || $this->ion_auth->in_group('kesiswaan')) {
            return true;
        }
        $user = $this->ion_auth->user()->row();
        $tp   = $this->dashboard->getTahunActive();
        $smt  = $this->dashboard->getSemesterActive();
        $guru = $this->dashboard->getDataGuruByUserId($user->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0);
        return $guru && in_array((int)($guru->id_jabatan ?? 0), [1, 2], true);
    }

    private function canViewSensitive(): bool
    {
        return $this->canManageKesiswaan() || $this->ion_auth->in_group('bk');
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

    private function getActiveTpSmt(): array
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

    public function index()
    {
        redirect('kesiswaan/proker');
    }

    // =========================================================================
    // SUBMENU 1: PROGRAM KERJA WAKIL KEPALA KESISWAAN
    // =========================================================================

    public function proker()
    {
        $ctx    = $this->getActiveTpSmt();
        $siklus = trim((string)$this->input->get('siklus'));

        $data = [
            'judul'        => 'Dashboard & Program Kerja Kesiswaan',
            'subjudul'     => 'Program Kerja Wakil Kepala Bidang Kesiswaan — KBC 6077/2025, OMI 4657/2025, PIP 60/2025 & PMA 73/2022',
            'proker_list'  => $this->kesiswaan->getProkerList($ctx['id_tp'], $siklus ?: null),
            'proker_stats' => $this->kesiswaan->getProkerStats($ctx['id_tp']),
            'global_stats' => $this->kesiswaan->getGlobalKesiswaanStats($ctx['id_tp'], $ctx['id_smt']),
            'siklus_aktif' => $siklus,
            'can_manage'   => $this->canManageKesiswaan(),
        ];

        $this->renderView('kesiswaan/proker.php', $data);
    }

    public function save_proker()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Hanya Admin / Kepala Madrasah / Wakil Kepala Kesiswaan yang dapat mengelola Program Kerja.'], 403);
            return;
        }
        $ctx  = $this->getActiveTpSmt();
        $nama = trim((string)$this->input->post('nama_program'));
        if ($nama === '') {
            $this->outputJson(['status' => false, 'message' => 'Nama program kerja wajib diisi.'], 400);
            return;
        }
        $id = $this->kesiswaan->saveProker([
            'id'               => (int)$this->input->post('id'),
            'id_tp'            => $ctx['id_tp'],
            'id_smt'           => $ctx['id_smt'],
            'siklus'           => $this->input->post('siklus'),
            'bidang'           => $this->input->post('bidang'),
            'nama_program'     => $nama,
            'tujuan'           => $this->input->post('tujuan'),
            'indikator_mutu'   => $this->input->post('indikator_mutu'),
            'regulasi_acuan'   => $this->input->post('regulasi_acuan'),
            'target_waktu'     => $this->input->post('target_waktu'),
            'pic_nama'         => $this->input->post('pic_nama'),
            'status'           => $this->input->post('status'),
            'realisasi_persen' => $this->input->post('realisasi_persen'),
            'catatan'          => $this->input->post('catatan'),
            'urutan'           => $this->input->post('urutan') ?: 1,
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Program kerja kesiswaan berhasil disimpan.']);
    }

    public function delete_proker()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->kesiswaan->deleteProker((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Program kerja berhasil dihapus.']);
    }

    public function cetak_proker()
    {
        $ctx = $this->getActiveTpSmt();
        $this->load->view('kesiswaan/cetak_proker.php', [
            'setting'      => $this->dashboard->getSetting(),
            'tp'           => $ctx['tp'],
            'smt'          => $ctx['smt'],
            'proker_list'  => $this->kesiswaan->getProkerList($ctx['id_tp']),
            'proker_stats' => $this->kesiswaan->getProkerStats($ctx['id_tp']),
        ]);
    }

    // =========================================================================
    // SUBMENU 2: PMBM / PPDB & MATSAMA
    // =========================================================================

    public function matsama()
    {
        $ctx    = $this->getActiveTpSmt();
        $hariKe = (int)$this->input->get('hari');

        $data = [
            'judul'        => 'PMBM / PPDB & MATSAMA',
            'subjudul'     => 'Penerimaan Murid Baru Madrasah & Masa Ta\'aruf Siswa Madrasah (Anti-Perploncoan & Moderasi Beragama)',
            'ppdb_stats'   => $this->kesiswaan->getPpdbLiveSummary(),
            'matsama_list' => $this->kesiswaan->getMatsamaList($ctx['id_tp'], $hariKe ?: null),
            'hari_aktif'   => $hariKe,
            'can_manage'   => $this->canManageKesiswaan(),
        ];

        $this->renderView('kesiswaan/matsama.php', $data);
    }

    public function save_matsama()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $ctx    = $this->getActiveTpSmt();
        $materi = trim((string)$this->input->post('materi'));
        if ($materi === '') {
            $this->outputJson(['status' => false, 'message' => 'Nama materi MATSAMA wajib diisi.'], 400);
            return;
        }
        $id = $this->kesiswaan->saveMatsama([
            'id'       => (int)$this->input->post('id'),
            'id_tp'    => $ctx['id_tp'],
            'hari_ke'  => $this->input->post('hari_ke'),
            'tanggal'  => $this->input->post('tanggal'),
            'waktu'    => $this->input->post('waktu'),
            'kategori' => $this->input->post('kategori'),
            'materi'   => $materi,
            'pemateri' => $this->input->post('pemateri'),
            'tempat'   => $this->input->post('tempat'),
            'status'   => $this->input->post('status'),
            'catatan'  => $this->input->post('catatan'),
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Agenda MATSAMA berhasil disimpan.']);
    }

    public function delete_matsama()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->kesiswaan->deleteMatsama((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Agenda MATSAMA berhasil dihapus.']);
    }

    // =========================================================================
    // SUBMENU 3: KEDISIPLINAN, BK & TPPK ANTI-KEKERASAN (PMA 73/2022)
    // =========================================================================

    public function tppk()
    {
        $ctx           = $this->getActiveTpSmt();
        $status        = trim((string)$this->input->get('status'));
        $canSensitive  = $this->canViewSensitive();

        $data = [
            'judul'         => 'Kedisiplinan, BK & TPPK (Madrasah Ramah Anak)',
            'subjudul'      => 'Tata Tertib, Konseling BK & Tim Pencegahan Penanganan Kekerasan (PMA 73/2022 & Permendikbudristek 46/2023)',
            'global_stats'  => $this->kesiswaan->getGlobalKesiswaanStats($ctx['id_tp'], $ctx['id_smt']),
            'can_sensitive' => $canSensitive,
            'status_aktif'  => $status,
            'tppk_list'     => $canSensitive ? $this->kesiswaan->getTppkList($ctx['id_tp'], $status ?: null) : [],
            'siswa_list'    => $canSensitive ? $this->db->select('id_siswa, nama, nis')->from('master_siswa')->order_by('nama', 'ASC')->get()->result() : [],
        ];
        $this->renderView('kesiswaan/tppk.php', $data);
    }

    public function save_tppk()
    {
        if (!$this->canViewSensitive()) {
            $this->outputJson(['status' => false, 'message' => 'Akses terbatas khusus Tim TPPK / BK / Pimpinan Madrasah.'], 403);
            return;
        }
        $ctx = $this->getActiveTpSmt();
        $ringkasan = trim((string)$this->input->post('ringkasan_rahasia'));
        if ($ringkasan === '') {
            $this->outputJson(['status' => false, 'message' => 'Ringkasan laporan wajib diisi.'], 400);
            return;
        }
        $id = $this->kesiswaan->saveTppk([
            'id'                 => (int)$this->input->post('id'),
            'id_tp'              => $ctx['id_tp'],
            'kode_kasus'         => $this->input->post('kode_kasus'),
            'tanggal_lapor'      => $this->input->post('tanggal_lapor'),
            'kategori_kekerasan' => $this->input->post('kategori_kekerasan'),
            'id_siswa_terlapor'  => $this->input->post('id_siswa_terlapor'),
            'ringkasan_rahasia'  => $ringkasan,
            'langkah_penanganan' => $this->input->post('langkah_penanganan'),
            'status'             => $this->input->post('status'),
            'ditangani_oleh'     => $this->input->post('ditangani_oleh'),
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Catatan kasus TPPK berhasil disimpan secara rahasia.']);
    }

    public function delete_tppk()
    {
        if (!$this->canViewSensitive()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->kesiswaan->deleteTppk((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Catatan kasus TPPK berhasil dihapus.']);
    }

    // =========================================================================
    // SUBMENU 4: OSIM, LDKS & EKSTRAKURIKULER
    // =========================================================================

    public function osim()
    {
        $ctx      = $this->getActiveTpSmt();
        $tab      = trim((string)$this->input->get('tab')) ?: 'pengurus';
        $idEkstra = (int)$this->input->get('id_ekstra');

        $data = [
            'judul'         => 'OSIM, LDKS & Ekstrakurikuler',
            'subjudul'      => 'Kepengurusan OSIM/MPK, Latihan Dasar Kepemimpinan & Jurnal Pembina Ekstrakurikuler',
            'global_stats'  => $this->kesiswaan->getGlobalKesiswaanStats($ctx['id_tp'], $ctx['id_smt']),
            'tab_aktif'     => $tab,
            'ekstra_aktif'  => $idEkstra,
            'can_manage'    => $this->canManageKesiswaan(),
            'pengurus_list' => $this->kesiswaan->getOsimList($ctx['id_tp'], 'pengurus'),
            'kegiatan_list' => $this->kesiswaan->getOsimList($ctx['id_tp'], 'kegiatan'),
            'jurnal_list'   => $this->kesiswaan->getEkskulJurnalList($ctx['id_tp'], $idEkstra ?: null),
            'ekstra_list'   => $this->db->select('id_ekstra, nama_ekstra, kode_ekstra')->from('master_ekstra')->order_by('nama_ekstra', 'ASC')->get()->result(),
            'siswa_list'    => $this->db->select('id_siswa, nama, nis')->from('master_siswa')->order_by('nama', 'ASC')->get()->result(),
        ];
        $this->renderView('kesiswaan/osim.php', $data);
    }

    public function save_osim()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $ctx = $this->getActiveTpSmt();
        $id = $this->kesiswaan->saveOsim([
            'id'             => (int)$this->input->post('id'),
            'id_tp'          => $ctx['id_tp'],
            'jenis'          => $this->input->post('jenis'),
            'id_siswa'       => $this->input->post('id_siswa'),
            'jabatan_sekbid' => $this->input->post('jabatan_sekbid'),
            'nama_kegiatan'  => $this->input->post('nama_kegiatan'),
            'tanggal'        => $this->input->post('tanggal'),
            'status'         => $this->input->post('status'),
            'catatan'        => $this->input->post('catatan'),
            'urutan'         => $this->input->post('urutan') ?: 1,
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data OSIM berhasil disimpan.']);
    }

    public function delete_osim()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->kesiswaan->deleteOsim((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data OSIM berhasil dihapus.']);
    }

    public function save_jurnal_ekskul()
    {
        $ctx = $this->getActiveTpSmt();
        $materi = trim((string)$this->input->post('materi_latihan'));
        if ($materi === '' || (int)$this->input->post('id_ekstra') <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Cabang ekstrakurikuler dan materi latihan wajib diisi.'], 400);
            return;
        }
        $id = $this->kesiswaan->saveEkskulJurnal([
            'id'             => (int)$this->input->post('id'),
            'id_tp'          => $ctx['id_tp'],
            'id_smt'         => $ctx['id_smt'],
            'id_ekstra'      => $this->input->post('id_ekstra'),
            'pembina_nama'   => $this->input->post('pembina_nama'),
            'tanggal'        => $this->input->post('tanggal'),
            'materi_latihan' => $materi,
            'jumlah_hadir'   => $this->input->post('jumlah_hadir'),
            'catatan'        => $this->input->post('catatan'),
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Jurnal pembina ekstrakurikuler berhasil disimpan.']);
    }

    public function delete_jurnal_ekskul()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->kesiswaan->deleteEkskulJurnal((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Jurnal ekstrakurikuler berhasil dihapus.']);
    }

    public function cetak_sk_osim()
    {
        $ctx = $this->getActiveTpSmt();
        $this->load->view('kesiswaan/cetak_sk_osim.php', [
            'setting'       => $this->dashboard->getSetting(),
            'tp'            => $ctx['tp'],
            'smt'           => $ctx['smt'],
            'pengurus_list' => $this->kesiswaan->getOsimList($ctx['id_tp'], 'pengurus'),
            'ekstra_list'   => $this->db->select('id_ekstra, nama_ekstra, kode_ekstra')->from('master_ekstra')->order_by('nama_ekstra', 'ASC')->get()->result(),
        ]);
    }

    // =========================================================================
    // SUBMENU 5: TALENTA & PRESTASI (OMI: KSM & MYRES — PENDIS 4657/2025)
    // =========================================================================

    public function prestasi()
    {
        $ctx   = $this->getActiveTpSmt();
        $ajang = trim((string)$this->input->get('ajang'));

        $this->renderView('kesiswaan/prestasi.php', [
            'judul'         => 'Talenta & Prestasi (OMI: KSM & MYRES)',
            'subjudul'      => 'Manajemen Delegasi, Training Center & Medali Olimpiade Madrasah Indonesia (Kepdirjen Pendis 4657/2025)',
            'global_stats'  => $this->kesiswaan->getGlobalKesiswaanStats($ctx['id_tp'], $ctx['id_smt']),
            'ajang_aktif'   => $ajang,
            'can_manage'    => $this->canManageKesiswaan(),
            'prestasi_list' => $this->kesiswaan->getPrestasiList($ctx['id_tp'], $ajang ?: null),
            'siswa_list'    => $this->db->select('id_siswa, nama, nis')->from('master_siswa')->order_by('nama', 'ASC')->get()->result(),
        ]);
    }

    public function save_prestasi()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $ctx = $this->getActiveTpSmt();
        if ((int)$this->input->post('id_siswa') <= 0 || trim((string)$this->input->post('nama_lomba')) === '') {
            $this->outputJson(['status' => false, 'message' => 'Siswa dan nama lomba wajib diisi.'], 400);
            return;
        }
        $id = $this->kesiswaan->savePrestasi([
            'id'           => (int)$this->input->post('id'),
            'id_tp'        => $ctx['id_tp'],
            'id_siswa'     => $this->input->post('id_siswa'),
            'ajang'        => $this->input->post('ajang'),
            'nama_lomba'   => $this->input->post('nama_lomba'),
            'bidang'       => $this->input->post('bidang'),
            'tingkat'      => $this->input->post('tingkat'),
            'peringkat'    => $this->input->post('peringkat'),
            'tanggal'      => $this->input->post('tanggal'),
            'pembina_nama' => $this->input->post('pembina_nama'),
            'status'       => $this->input->post('status'),
            'catatan'      => $this->input->post('catatan'),
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data talenta & prestasi berhasil disimpan.']);
    }

    public function delete_prestasi()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->kesiswaan->deletePrestasi((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data prestasi berhasil dihapus.']);
    }

    // =========================================================================
    // SUBMENU 6: LAYANAN PIP (PENDIS 60/2025), BEASISWA, UKS & BUKU MUTASI
    // =========================================================================

    public function layanan()
    {
        $ctx          = $this->getActiveTpSmt();
        $tab          = trim((string)$this->input->get('tab')) ?: 'pip';
        $canSensitive = $this->canViewSensitive();

        $pipList    = $canSensitive ? $this->kesiswaan->getLayananList($ctx['id_tp'], ['pip', 'beasiswa']) : [];
        $uksList    = $this->kesiswaan->getLayananList($ctx['id_tp'], ['uks']);
        $mutasiList = $this->kesiswaan->getLayananList($ctx['id_tp'], ['mutasi_masuk', 'mutasi_keluar']);

        $this->renderView('kesiswaan/layanan.php', [
            'judul'         => 'Layanan PIP, Beasiswa, UKS, Mutasi & Alumni',
            'subjudul'      => 'PIP Madrasah (Kepdirjen Pendis 60/2025), Beasiswa, UKS, Buku Mutasi Siswa & Tracer Study Alumni',
            'global_stats'  => $this->kesiswaan->getGlobalKesiswaanStats($ctx['id_tp'], $ctx['id_smt']),
            'tab_aktif'     => $tab,
            'can_sensitive' => $canSensitive,
            'can_manage'    => $this->canManageKesiswaan(),
            'pip_list'      => $pipList,
            'uks_list'      => $uksList,
            'mutasi_list'   => $mutasiList,
            'siswa_list'    => $this->db->select('id_siswa, nama, nis')->from('master_siswa')->order_by('nama', 'ASC')->get()->result(),
        ]);
    }

    public function save_layanan()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $ctx = $this->getActiveTpSmt();
        if ((int)$this->input->post('id_siswa') <= 0 || trim((string)$this->input->post('judul_keterangan')) === '') {
            $this->outputJson(['status' => false, 'message' => 'Siswa dan keterangan layanan wajib diisi.'], 400);
            return;
        }
        $id = $this->kesiswaan->saveLayanan([
            'id'                  => (int)$this->input->post('id'),
            'id_tp'               => $ctx['id_tp'],
            'jenis_layanan'       => $this->input->post('jenis_layanan'),
            'id_siswa'            => $this->input->post('id_siswa'),
            'tanggal'             => $this->input->post('tanggal'),
            'judul_keterangan'    => $this->input->post('judul_keterangan'),
            'nominal_atau_tujuan' => $this->input->post('nominal_atau_tujuan'),
            'nomor_surat'         => $this->input->post('nomor_surat'),
            'tahap_atau_status'   => $this->input->post('tahap_atau_status'),
            'catatan'             => $this->input->post('catatan'),
        ]);
        $this->outputJson(['status' => true, 'id' => $id, 'message' => 'Data layanan kesiswaan berhasil disimpan.']);
    }

    public function delete_layanan()
    {
        if (!$this->canManageKesiswaan()) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }
        $this->kesiswaan->deleteLayanan((int)$this->input->post('id'));
        $this->outputJson(['status' => true, 'message' => 'Data layanan berhasil dihapus.']);
    }

    public function cetak_mutasi($id = 0)
    {
        $ctx = $this->getActiveTpSmt();
        $row = $this->kesiswaan->getLayananById((int)$id);
        if (!$row || !in_array($row->jenis_layanan, ['mutasi_masuk', 'mutasi_keluar'], true)) {
            show_404();
            return;
        }
        $this->load->view('kesiswaan/cetak_mutasi.php', [
            'setting' => $this->dashboard->getSetting(),
            'tp'      => $ctx['tp'],
            'mutasi'  => $row,
        ]);
    }

    public function laporan()
    {
        $ctx = $this->getActiveTpSmt();
        $this->renderView('kesiswaan/hub_modul.php', [
            'judul'        => 'Laporan & Kesiapan PKKM / Akreditasi Kesiswaan',
            'subjudul'     => 'Matriks Bukti Fisik (Evidence) PKKM & Akreditasi BAN-PDM Bidang Kesiswaan',
            'global_stats' => $this->kesiswaan->getGlobalKesiswaanStats($ctx['id_tp'], $ctx['id_smt']),
            'proker_stats' => $this->kesiswaan->getProkerStats($ctx['id_tp']),
            'active_hub'   => 'laporan',
        ]);
    }

    public function cetak_laporan()
    {
        $ctx = $this->getActiveTpSmt();
        $this->load->view('kesiswaan/cetak_laporan.php', [
            'setting'       => $this->dashboard->getSetting(),
            'tp'            => $ctx['tp'],
            'smt'           => $ctx['smt'],
            'global_stats'  => $this->kesiswaan->getGlobalKesiswaanStats($ctx['id_tp'], $ctx['id_smt']),
            'proker_stats'  => $this->kesiswaan->getProkerStats($ctx['id_tp']),
            'prestasi_list' => $this->kesiswaan->getPrestasiList($ctx['id_tp']),
            'kegiatan_osim' => $this->kesiswaan->getOsimList($ctx['id_tp'], 'kegiatan'),
        ]);
    }
}
