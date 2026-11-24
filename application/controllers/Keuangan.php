<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Keuangan — NOS Finance Controller (Fase A: Master Item, Metode Bayar, Keringanan & Kebijakan Sekolah)
 * Roles: Admin & Bendahara Sekolah
 */
class Keuangan extends CI_Controller
{
    private $isAdmin = false;
    private $isBendahara = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->library(['ion_auth']);
        $this->load->helper(['url', 'form']);
        $this->load->model('Keuangan_model', 'keu');
        $this->load->model('Dashboard_model', 'dashboard');

        if (!$this->ion_auth->logged_in()) {
            if ($this->input->is_ajax_request()) {
                $this->outputJson(['status' => false, 'message' => 'Silakan login terlebih dahulu.'], 401);
                exit;
            }
            redirect('auth');
            exit;
        }

        $this->isAdmin     = (bool)$this->ion_auth->in_group('admin');
        $this->isBendahara = (bool)$this->ion_auth->in_group('bendahara');

        if (!$this->isAdmin && !$this->isBendahara) {
            if ($this->input->is_ajax_request()) {
                $this->outputJson(['status' => false, 'message' => 'Akses ditolak. Khusus Admin & Bendahara.'], 403);
                exit;
            }
            redirect('dashboard');
            exit;
        }
    }

    private function outputJson($payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }

    private function renderAdminView($view, $data)
    {
        $user = $this->ion_auth->user()->row();
        $data['user']       = $user;
        $data['profile']    = $this->dashboard->getProfileAdmin($user->id);
        $data['setting']    = $this->dashboard->getSetting();
        $data['tp']         = $this->dashboard->getTahun();
        $data['tp_active']  = $this->dashboard->getTahunActive();
        $data['smt']        = $this->dashboard->getSemester();
        $data['smt_active'] = $this->dashboard->getSemesterActive();

        $this->load->view('_templates/dashboard/_header.php', $data);
        $this->load->view($view, $data);
        $this->load->view('_templates/dashboard/_footer.php');
    }

    /**
     * Default entry -> Pengaturan & Master Keuangan (Fase A)
     */
    public function index()
    {
        $this->pengaturan();
    }

    public function pengaturan()
    {
        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $data = [
            'judul'       => 'Keuangan Siswa',
            'subjudul'    => 'Konfigurasi Item Pembayaran, Metode Bayar, Keringanan & Kebijakan',
            'config'      => $this->keu->getConfig(),
            'items'       => $this->keu->getItems(true),
            'metodes'     => $this->keu->getMetode(false),
            'keringanan'  => $this->keu->getKeringananList($idTp),
            'classes'     => $this->keu->getActiveClasses($idTp, $idSmt),
            'students'    => $this->keu->getStudentsWithClass($idTp, $idSmt),
        ];

        $this->renderAdminView('keuangan/pengaturan.php', $data);
    }

    /* ---------------- 1. Master Item Pembayaran CRUD ---------------- */
    public function store_item()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $kode    = strtoupper(trim((string)$this->input->post('kode', true)));
        $nama    = trim((string)$this->input->post('nama', true));
        $periode = trim((string)$this->input->post('jenis_periode', true));
        $sifat   = trim((string)$this->input->post('sifat_tagihan', true));
        $nominal = (float)preg_replace('/[^0-9.]/', '', (string)$this->input->post('nominal_default'));
        $jtHari  = max(1, min(28, (int)$this->input->post('jatuh_tempo_hari') ?: 10));
        $cicil   = (int)$this->input->post('boleh_cicil') ? 1 : 0;
        $ket     = trim((string)$this->input->post('keterangan', true));

        $allowedPeriode = ['mingguan', 'bulanan', 'tahunan', 'sekali_bayar', 'bebas'];
        if (!in_array($periode, $allowedPeriode, true)) $periode = 'bulanan';
        if (!in_array($sifat, ['wajib', 'sukarela'], true)) $sifat = 'wajib';

        if ($kode === '' || $nama === '') {
            $this->outputJson(['status' => false, 'message' => 'Kode dan nama item pembayaran wajib diisi.']);
            return;
        }
        if ($sifat === 'wajib' && $nominal <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Item bersifat Wajib/Bertarget harus memiliki nominal default lebih dari 0.']);
            return;
        }
        if ($this->db->get_where('keu_pos_item', ['kode' => $kode])->row()) {
            $this->outputJson(['status' => false, 'message' => 'Kode item ' . $kode . ' sudah digunakan.']);
            return;
        }

        $ok = (bool)$this->db->insert('keu_pos_item', [
            'kode'             => $kode,
            'nama'             => $nama,
            'jenis_periode'    => $periode,
            'sifat_tagihan'    => $sifat,
            'nominal_default'  => $nominal,
            'jatuh_tempo_hari' => $jtHari,
            'boleh_cicil'      => $cicil,
            'keterangan'       => $ket,
            'aktif'            => 1,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Item pembayaran berhasil ditambahkan.' : 'Gagal menyimpan item.']);
    }

    public function update_item()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $id      = (int)$this->input->post('id');
        $kode    = strtoupper(trim((string)$this->input->post('kode', true)));
        $nama    = trim((string)$this->input->post('nama', true));
        $periode = trim((string)$this->input->post('jenis_periode', true));
        $sifat   = trim((string)$this->input->post('sifat_tagihan', true));
        $nominal = (float)preg_replace('/[^0-9.]/', '', (string)$this->input->post('nominal_default'));
        $jtHari  = max(1, min(28, (int)$this->input->post('jatuh_tempo_hari') ?: 10));
        $cicil   = (int)$this->input->post('boleh_cicil') ? 1 : 0;
        $ket     = trim((string)$this->input->post('keterangan', true));

        $allowedPeriode = ['mingguan', 'bulanan', 'tahunan', 'sekali_bayar', 'bebas'];
        if (!in_array($periode, $allowedPeriode, true)) $periode = 'bulanan';
        if (!in_array($sifat, ['wajib', 'sukarela'], true)) $sifat = 'wajib';

        if ($id <= 0 || $kode === '' || $nama === '') {
            $this->outputJson(['status' => false, 'message' => 'Data item tidak lengkap.']);
            return;
        }
        $dup = $this->db->where('kode', $kode)->where('id !=', $id)->get('keu_pos_item')->row();
        if ($dup) {
            $this->outputJson(['status' => false, 'message' => 'Kode item ' . $kode . ' sudah dipakai item lain.']);
            return;
        }

        $ok = (bool)$this->db->where('id', $id)->update('keu_pos_item', [
            'kode'             => $kode,
            'nama'             => $nama,
            'jenis_periode'    => $periode,
            'sifat_tagihan'    => $sifat,
            'nominal_default'  => $nominal,
            'jatuh_tempo_hari' => $jtHari,
            'boleh_cicil'      => $cicil,
            'keterangan'       => $ket,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Item pembayaran berhasil diperbarui.' : 'Gagal memperbarui item.']);
    }

    public function delete_item()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $id = (int)$this->input->post('id');
        $ok = ($id > 0) && (bool)$this->db->where('id', $id)->update('keu_pos_item', ['aktif' => 0]);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Item pembayaran dinonaktifkan.' : 'Gagal menonaktifkan item.']);
    }

    public function get_tarif_kelas($itemId = 0)
    {
        $this->outputJson([
            'status' => true,
            'tarifs' => $this->keu->getTarifKelasMap((int)$itemId),
        ]);
    }

    public function save_tarif_kelas()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $itemId = (int)$this->input->post('item_id');
        $tarifs = $this->input->post('tarif');
        if ($itemId <= 0 || !is_array($tarifs)) {
            $this->outputJson(['status' => false, 'message' => 'Data tarif kelas tidak valid.']);
            return;
        }
        $this->keu->saveTarifKelas($itemId, $tarifs);
        $this->outputJson(['status' => true, 'message' => 'Tarif khusus per kelas berhasil disimpan.']);
    }

    /* ---------------- 2. Master Metode Pembayaran CRUD + QRIS Upload ---------------- */
    private function handleQrisUpload($fieldName = 'qris_file')
    {
        if (empty($_FILES[$fieldName]['name'])) {
            return null;
        }
        $dir = FCPATH . 'uploads/keuangan/qris/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $ext = strtolower(pathinfo($_FILES[$fieldName]['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            return ['error' => 'Format gambar QRIS harus PNG/JPG/WEBP.'];
        }
        if ((int)$_FILES[$fieldName]['size'] > 2 * 1024 * 1024) {
            return ['error' => 'Ukuran gambar QRIS maksimal 2 MB.'];
        }

        $fname = 'qris_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file($_FILES[$fieldName]['tmp_name'], $dir . $fname)) {
            return ['error' => 'Gagal menyimpan file gambar QRIS.'];
        }
        return ['path' => 'uploads/keuangan/qris/' . $fname];
    }

    public function store_metode()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $kode      = strtoupper(trim((string)$this->input->post('kode', true)));
        $nama      = trim((string)$this->input->post('nama', true));
        $tipe      = trim((string)$this->input->post('tipe', true));
        $nomor     = trim((string)$this->input->post('nomor_tujuan', true));
        $atasNama  = trim((string)$this->input->post('atas_nama', true));
        $instruksi = trim((string)$this->input->post('instruksi', true));
        $showOrtu  = (int)$this->input->post('tampil_di_ortu') ? 1 : 0;

        if (!in_array($tipe, ['tunai', 'transfer', 'qris', 'ewallet', 'gateway'], true)) $tipe = 'transfer';
        if ($kode === '' || $nama === '') {
            $this->outputJson(['status' => false, 'message' => 'Kode dan nama metode pembayaran wajib diisi.']);
            return;
        }
        if ($this->db->get_where('keu_metode_bayar', ['kode' => $kode])->row()) {
            $this->outputJson(['status' => false, 'message' => 'Kode metode ' . $kode . ' sudah terdaftar.']);
            return;
        }

        $up = $this->handleQrisUpload('qris_file');
        if (is_array($up) && isset($up['error'])) {
            $this->outputJson(['status' => false, 'message' => $up['error']]);
            return;
        }

        $ok = (bool)$this->db->insert('keu_metode_bayar', [
            'kode'           => $kode,
            'nama'           => $nama,
            'tipe'           => $tipe,
            'nomor_tujuan'   => $nomor,
            'atas_nama'      => $atasNama,
            'qris_image'     => is_array($up) ? $up['path'] : null,
            'instruksi'      => $instruksi,
            'tampil_di_ortu' => $showOrtu,
            'aktif'          => 1,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Metode pembayaran ditambahkan.' : 'Gagal menyimpan metode.']);
    }

    public function update_metode()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $id        = (int)$this->input->post('id');
        $nama      = trim((string)$this->input->post('nama', true));
        $tipe      = trim((string)$this->input->post('tipe', true));
        $nomor     = trim((string)$this->input->post('nomor_tujuan', true));
        $atasNama  = trim((string)$this->input->post('atas_nama', true));
        $instruksi = trim((string)$this->input->post('instruksi', true));
        $showOrtu  = (int)$this->input->post('tampil_di_ortu') ? 1 : 0;
        $aktif     = (int)$this->input->post('aktif') ? 1 : 0;

        if ($id <= 0 || $nama === '') {
            $this->outputJson(['status' => false, 'message' => 'Data metode pembayaran tidak lengkap.']);
            return;
        }
        if (!in_array($tipe, ['tunai', 'transfer', 'qris', 'ewallet', 'gateway'], true)) $tipe = 'transfer';

        $payload = [
            'nama'           => $nama,
            'tipe'           => $tipe,
            'nomor_tujuan'   => $nomor,
            'atas_nama'      => $atasNama,
            'instruksi'      => $instruksi,
            'tampil_di_ortu' => $showOrtu,
            'aktif'          => $aktif,
        ];

        $up = $this->handleQrisUpload('qris_file');
        if (is_array($up) && isset($up['error'])) {
            $this->outputJson(['status' => false, 'message' => $up['error']]);
            return;
        }
        if (is_array($up) && !empty($up['path'])) {
            $payload['qris_image'] = $up['path'];
        }

        $ok = (bool)$this->db->where('id', $id)->update('keu_metode_bayar', $payload);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Metode pembayaran diperbarui.' : 'Gagal memperbarui metode.']);
    }

    public function delete_metode()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $id = (int)$this->input->post('id');
        $ok = ($id > 0) && (bool)$this->db->where('id', $id)->update('keu_metode_bayar', ['aktif' => 0]);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Metode pembayaran dinonaktifkan.' : 'Gagal menonaktifkan.']);
    }

    /* ---------------- 3. Keringanan / Beasiswa CRUD ---------------- */
    public function store_keringanan()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $tp      = $this->dashboard->getTahunActive();
        $idSiswa = (int)$this->input->post('id_siswa');
        $itemId  = (int)$this->input->post('item_id') ?: null;
        $tipe    = trim((string)$this->input->post('tipe_potongan', true));
        $nilai   = (float)preg_replace('/[^0-9.]/', '', (string)$this->input->post('nilai'));
        $alasan  = trim((string)$this->input->post('alasan', true));

        if (!in_array($tipe, ['persen', 'nominal'], true)) $tipe = 'persen';
        if ($tipe === 'persen') $nilai = min(100, max(1, $nilai));

        if ($idSiswa <= 0 || $nilai <= 0 || $alasan === '') {
            $this->outputJson(['status' => false, 'message' => 'Siswa, nilai potongan, dan keterangan wajib diisi.']);
            return;
        }

        $ok = (bool)$this->db->insert('keu_keringanan', [
            'id_siswa'      => $idSiswa,
            'item_id'       => $itemId,
            'id_tp'         => $tp ? (int)$tp->id_tp : null,
            'tipe_potongan' => $tipe,
            'nilai'         => $nilai,
            'alasan'        => $alasan,
            'aktif'         => 1,
        ]);

        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Keringanan / beasiswa disimpan.' : 'Gagal menyimpan.']);
    }

    public function delete_keringanan()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }
        $id = (int)$this->input->post('id');
        $ok = ($id > 0) && (bool)$this->db->where('id', $id)->update('keu_keringanan', ['aktif' => 0]);
        $this->outputJson(['status' => $ok, 'message' => $ok ? 'Keringanan dihapus.' : 'Gagal menghapus.']);
    }

    /* ---------------- 4. Kebijakan Keuangan Sekolah (Toggles ON/OFF) ---------------- */
    public function save_config()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9\-]/', '', (string)$this->input->post('kwitansi_prefix', true))) ?: 'KWT-NOS';
        $this->keu->saveConfig([
            'walikelas_lihat_tagihan' => (int)$this->input->post('walikelas_lihat_tagihan') ? '1' : '0',
            'kas_kelas_aktif'         => (int)$this->input->post('kas_kelas_aktif') ? '1' : '0',
            'ortu_lihat_kas_kelas'    => (int)$this->input->post('ortu_lihat_kas_kelas') ? '1' : '0',
            'auto_apply_deposit'      => (int)$this->input->post('auto_apply_deposit') ? '1' : '0',
            'kwitansi_prefix'         => $prefix,
        ]);

        $this->outputJson(['status' => true, 'message' => 'Kebijakan keuangan sekolah berhasil diperbarui.']);
    }
}
