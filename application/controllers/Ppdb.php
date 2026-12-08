<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Ppdb extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Ppdb_model', 'ppdb');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Keuangan_model', 'keu');
        $this->load->library('ion_auth');
        $this->load->library('Api_v1_policy', null, 'api_policy');
    }

    private function outputJson($data, $code = 200)
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Landing Page Publik PPDB Online (dapat diakses tanpa login)
     */
    public function index()
    {
        $gelombang = $this->ppdb->getActiveGelombang();
        $jalur     = $this->ppdb->getAllJalur(true);
        $setting   = $this->dashboard->getSetting();

        $data = [
            'judul'     => 'Penerimaan Peserta Didik Baru (PPDB Online)',
            'setting'   => $setting,
            'gelombang' => $gelombang,
            'jalur'     => $jalur,
        ];

        $this->load->view('ppdb/landing.php', $data);
    }

    /**
     * Halaman Formulir Pendaftaran Baru Calon Siswa
     */
    public function daftar()
    {
        $gelombang = $this->ppdb->getActiveGelombang();
        if (!$gelombang) {
            $this->session->set_flashdata('error', 'Saat ini belum ada gelombang pendaftaran PPDB yang aktif.');
            redirect('ppdb');
            return;
        }

        $jalur   = $this->ppdb->getAllJalur(true);
        $setting = $this->dashboard->getSetting();

        $data = [
            'judul'     => 'Formulir Pendaftaran Siswa Baru',
            'setting'   => $setting,
            'gelombang' => $gelombang,
            'jalur'     => $jalur,
        ];

        $this->load->view('ppdb/daftar.php', $data);
    }

    /**
     * Proses Simpan Pendaftaran Baru (AJAX POST)
     */
    public function proses_daftar()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $payload = [
            'gelombang_id'  => (int)$this->input->post('gelombang_id'),
            'jalur_id'      => (int)$this->input->post('jalur_id'),
            'nisn'          => trim((string)$this->input->post('nisn', true)),
            'nik'           => trim((string)$this->input->post('nik', true)),
            'nama_lengkap'  => trim((string)$this->input->post('nama_lengkap', true)),
            'jenis_kelamin' => trim((string)$this->input->post('jenis_kelamin', true)),
            'tempat_lahir'  => trim((string)$this->input->post('tempat_lahir', true)),
            'tanggal_lahir' => trim((string)$this->input->post('tanggal_lahir', true)),
            'agama'         => trim((string)$this->input->post('agama', true)),
            'sekolah_asal'  => trim((string)$this->input->post('sekolah_asal', true)),
            'no_hp'         => trim((string)$this->input->post('no_hp', true)),
            'email'         => trim((string)$this->input->post('email', true)),
            'alamat_lengkap'=> trim((string)$this->input->post('alamat_lengkap', true)),
            'nama_ayah'     => trim((string)$this->input->post('nama_ayah', true)),
            'nohp_ayah'     => trim((string)$this->input->post('nohp_ayah', true)),
            'nama_ibu'      => trim((string)$this->input->post('nama_ibu', true)),
            'nohp_ibu'      => trim((string)$this->input->post('nohp_ibu', true)),
        ];

        if (empty($payload['nama_lengkap']) || empty($payload['nisn']) || empty($payload['no_hp']) || empty($payload['jalur_id'])) {
            $this->outputJson(['status' => false, 'message' => 'Nama lengkap, NISN, nomor HP, dan jalur wajib diisi.']);
            return;
        }

        $res = $this->ppdb->registerPeserta($payload);
        if ($res['status']) {
            // Set session login peserta sementara
            $this->session->set_userdata('ppdb_no_peserta', $res['no_peserta']);
            $this->session->set_userdata('ppdb_auth_pin', $res['auth_pin']);
        }
        $this->outputJson($res);
    }

    /**
     * Dashboard Portal Calon Siswa (Cek Status, Bayar Formulir, Unggah Berkas, Pengumuman)
     */
    public function portal()
    {
        $noPeserta = $this->input->get('no') ?: $this->session->userdata('ppdb_no_peserta');
        $authPin   = $this->input->get('pin') ?: $this->session->userdata('ppdb_auth_pin');

        $peserta = null;
        if (!empty($noPeserta) && !empty($authPin)) {
            $peserta = $this->ppdb->getPesertaByAuth($noPeserta, $authPin);
        }

        $setting = $this->dashboard->getSetting();
        $berkas  = $peserta ? $this->ppdb->getBerkasPeserta($peserta->id) : [];
        $metodes = $this->keu->getMetode(false);

        $data = [
            'judul'   => 'Portal Calon Siswa PPDB',
            'setting' => $setting,
            'peserta' => $peserta,
            'berkas'  => $berkas,
            'metodes' => $metodes,
        ];

        $this->load->view('ppdb/portal.php', $data);
    }

    /**
     * Login Masuk ke Portal Calon Siswa
     */
    public function login_portal()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $noPeserta = trim((string)$this->input->post('no_peserta', true));
        $authPin   = trim((string)$this->input->post('auth_pin', true));

        $peserta = $this->ppdb->getPesertaByAuth($noPeserta, $authPin);
        if (!$peserta) {
            $this->outputJson(['status' => false, 'message' => 'Nomor Peserta atau PIN salah / tidak ditemukan.']);
            return;
        }

        $this->session->set_userdata('ppdb_no_peserta', $peserta->no_peserta);
        $this->session->set_userdata('ppdb_auth_pin', $peserta->auth_pin);

        $this->outputJson(['status' => true, 'message' => 'Login berhasil!', 'redirect' => base_url('ppdb/portal')]);
    }

    /**
     * Upload Berkas Persyaratan oleh Calon Siswa
     */
    public function upload_berkas()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $pesertaId = (int)$this->input->post('peserta_id');
        $jenis     = trim((string)$this->input->post('jenis_berkas', true));

        if ($pesertaId <= 0 || empty($_FILES['file_berkas']['name'])) {
            $this->outputJson(['status' => false, 'message' => 'File berkas wajib diunggah.']);
            return;
        }

        $dir = FCPATH . 'uploads/ppdb/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $config['upload_path']   = $dir;
        $config['allowed_types'] = 'jpg|jpeg|png|pdf';
        $config['max_size']      = 4096; // 4MB
        $config['file_name']     = 'berkas_' . $pesertaId . '_' . $jenis . '_' . time();

        $this->load->library('upload', $config);
        if (!$this->upload->do_upload('file_berkas')) {
            $this->outputJson(['status' => false, 'message' => $this->upload->display_errors('', '')]);
            return;
        }

        $fileData = $this->upload->data();
        $relPath  = 'uploads/ppdb/' . $fileData['file_name'];

        $this->db->insert('ppdb_berkas', [
            'peserta_id'        => $pesertaId,
            'jenis_berkas'      => $jenis,
            'nama_file'         => $fileData['client_name'],
            'path_file'         => $relPath,
            'ukuran_kb'         => (int)$fileData['file_size'],
            'status_verifikasi' => 'menunggu',
            'created_at'        => date('Y-m-d H:i:s'),
        ]);

        $this->db->where('id', $pesertaId)->update('ppdb_peserta', ['status_berkas' => 'menunggu_verifikasi']);

        $this->outputJson(['status' => true, 'message' => 'Berkas berhasil diunggah dan disimpan.']);
    }

    /**
     * Upload Bukti Pembayaran Biaya Pendaftaran oleh Calon Siswa
     */
    public function upload_bukti_bayar()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $pesertaId = (int)$this->input->post('peserta_id');
        $metodeId  = (int)$this->input->post('metode_id');

        if ($pesertaId <= 0 || empty($_FILES['bukti_bayar']['name'])) {
            $this->outputJson(['status' => false, 'message' => 'Bukti pembayaran wajib diunggah.']);
            return;
        }

        $dir = FCPATH . 'uploads/ppdb/bukti/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $config['upload_path']   = $dir;
        $config['allowed_types'] = 'jpg|jpeg|png|pdf';
        $config['max_size']      = 3072; // 3MB
        $config['file_name']     = 'bayar_' . $pesertaId . '_' . time();

        $this->load->library('upload', $config);
        if (!$this->upload->do_upload('bukti_bayar')) {
            $this->outputJson(['status' => false, 'message' => $this->upload->display_errors('', '')]);
            return;
        }

        $fileData = $this->upload->data();
        $relPath  = 'uploads/ppdb/bukti/' . $fileData['file_name'];

        $this->db->where('id', $pesertaId)->update('ppdb_peserta', [
            'status_bayar'    => 'menunggu_verifikasi',
            'bukti_bayar'     => $relPath,
            'metode_bayar_id' => $metodeId > 0 ? $metodeId : null,
            'tgl_bayar'       => date('Y-m-d H:i:s'),
        ]);

        $this->outputJson(['status' => true, 'message' => 'Bukti pembayaran berhasil diunggah. Panitia akan segera memvalidasi.']);
    }

    /* ---------------- Panel Admin / Panitia PPDB ---------------- */

    /** Permissions that open the committee workspace (any one is enough; each action still needs its own permission). */
    private const ENTRY_PERMISSIONS = [
        'ppdb.applicant.view_summary', 'ppdb.applicant.view_pii', 'ppdb.payment.view', 'ppdb.report.view', 'ppdb.committee.manage',
    ];

    private function activeTpId()
    {
        $tp = $this->dashboard->getTahunActive();
        return $tp ? (int)$tp->id_tp : 0;
    }

    private function loadAuthorization()
    {
        if (!isset($this->ppdb_auth)) {
            $this->load->library('Ppdb_authorization', null, 'ppdb_auth');
        }
        return $this->ppdb_auth;
    }

    /**
     * Central guard. Permissions are dynamic (committee assignments + role checklists, see Ppdb_authorization).
     * Before the RBAC tables are migrated it transparently falls back to the legacy kesiswaan.manage policy.
     *
     * @param bool         $json        true for JSON endpoints (401/403 JSON), false for HTML (redirect / 403 page)
     * @param string|array $permissions one permission, or a list where any one suffices (entry check, any wave)
     * @param int          $pesertaId   when > 0 the check is scoped to that applicant's admission wave
     * @return object|null authenticated + authorized user row, or null after the denial response was sent
     */
    private function requireAdminAuth($json = true, $permissions = null, $pesertaId = 0)
    {
        if (!$this->ion_auth->logged_in()) {
            if ($json) {
                $this->outputJson(['status' => false, 'message' => 'Autentikasi diperlukan.'], 401);
            } else {
                redirect('auth', 'refresh');
            }
            return null;
        }

        $perms = $permissions === null ? self::ENTRY_PERMISSIONS : (array)$permissions;
        $auth = $this->loadAuthorization();
        $user = $this->ion_auth->user()->row();
        $idTp = $this->activeTpId();

        $gelombangId = null;
        $allowed = false;
        if ($user) {
            if ($pesertaId > 0) {
                $p = $this->ppdb->getPesertaById($pesertaId);
                $gelombangId = $p ? (int)$p->gelombang_id : null;
                // Unknown applicant: evaluate without wave scope; the endpoint then answers "not found".
                foreach ($perms as $perm) {
                    if ($auth->can($user, $perm, $idTp, $gelombangId)) { $allowed = true; break; }
                }
            } else {
                foreach ($perms as $perm) {
                    if ($auth->canAnyWave($user, $perm, $idTp)) { $allowed = true; break; }
                }
            }
        }

        if (!$allowed) {
            $auth->audit('ppdb_access_denied', 'ppdb_peserta', $pesertaId > 0 ? $pesertaId : 0, [
                'permission_key' => implode('|', $perms), 'id_tp' => $idTp, 'gelombang_id' => $gelombangId,
                'user_id' => $user ? (int)$user->id : null,
            ]);
            if ($json) {
                $this->outputJson(['status' => false, 'message' => 'Akses ditolak: Anda belum ditugaskan dengan izin ini pada panitia PPDB.'], 403);
            } else {
                show_error('Akses ditolak: Anda belum ditugaskan sebagai panitia PPDB.', 403);
            }
            return null;
        }

        return $user;
    }

    /** Committee-management endpoints only make sense once the RBAC tables exist. */
    private function requireRbacReady()
    {
        if (!$this->loadAuthorization()->schemaReady()) {
            $this->outputJson([
                'status' => false, 'code' => 'RBAC_NOT_MIGRATED',
                'message' => 'Pengaturan panitia belum aktif: migrasi RBAC PPDB belum dijalankan untuk sekolah ini.',
            ], 409);
            return false;
        }
        return true;
    }

    private function renderAdminView($view, $data)
    {
        $user = $this->requireAdminAuth(false);
        if (!$user) {
            return;
        }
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

    private function postOnly()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return false;
        }
        return true;
    }

    private function resultJson(array $r, array $extra = [])
    {
        if (!empty($r['ok'])) {
            $this->outputJson(['status' => true] + $extra + array_diff_key($r, ['ok' => 1, 'http' => 1]));
            return;
        }
        $this->outputJson(['status' => false, 'code' => $r['code'] ?? 'ERROR', 'message' => $r['message'] ?? 'Gagal.'] + array_diff_key($r, ['ok' => 1, 'http' => 1, 'code' => 1, 'message' => 1]), (int)($r['http'] ?? 400));
    }

    /**
     * Dashboard Kelola Pendaftar PPDB (Panel Panitia)
     */
    public function kelola()
    {
        $user = $this->requireAdminAuth(false);
        if (!$user) {
            return;
        }
        $auth  = $this->loadAuthorization();

        $tp    = $this->dashboard->getTahunActive();
        $smt   = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $filters = [
            'gelombang_id'     => (int)$this->input->get('gelombang_id'),
            'jalur_id'         => (int)$this->input->get('jalur_id'),
            'status_bayar'     => trim((string)$this->input->get('status_bayar', true)),
            'status_kelulusan' => trim((string)$this->input->get('status_kelulusan', true)),
            'q'                => trim((string)$this->input->get('q', true)),
        ];

        // Personal data of applicants is only loaded for users holding ppdb.applicant.view_pii.
        $peserta = $auth->canAnyWave($user, 'ppdb.applicant.view_pii', $idTp)
            ? $this->ppdb->getAdminPesertaList($filters, 500)
            : [];
        $gelombang = $this->ppdb->getAllGelombang();
        $jalur     = $this->ppdb->getAllJalur(false);
        $classes   = $this->keu->getActiveClasses($idTp, $idSmt);
        $summary   = $this->ppdb->getSummaryStats($filters['gelombang_id'] ?: null);

        $data = [
            'judul'       => 'Panitia PPDB Online',
            'subjudul'    => 'Manajemen Pendaftar, Seleksi Berkas, Asesmen & Matrikulasi Siswa Baru',
            'peserta'     => $peserta,
            'gelombang'   => $gelombang,
            'jalur'       => $jalur,
            'classes'     => $classes,
            'filters'     => $filters,
            'summary'     => $summary,
            'permissions' => $auth->allPermissionsFor($user, $idTp),
        ];

        $this->renderAdminView('ppdb/kelola.php', $data);
    }

    /**
     * Verifikasi Pembayaran Biaya Pendaftaran oleh Panitia
     */
    public function verifikasi_bayar()
    {
        if (!$this->postOnly()) return;

        $pesertaId = (int)$this->input->post('peserta_id');
        $aksi      = trim((string)$this->input->post('aksi', true));
        $user = $this->requireAdminAuth(true, 'ppdb.payment.verify', $pesertaId);
        if (!$user) {
            return;
        }
        if ($pesertaId <= 0 || $aksi === '') {
            $this->outputJson(['status' => false, 'message' => 'Parameter verifikasi pembayaran tidak valid.'], 400);
            return;
        }
        $approve = ($aksi === 'setuju');

        $before = $this->ppdb->getPesertaById($pesertaId);
        $res = $this->ppdb->verifikasiBayarPeserta($pesertaId, $approve);
        $this->loadAuthorization()->audit('ppdb_payment_verify', 'ppdb_peserta', $pesertaId, [
            'id_tp' => $this->activeTpId(), 'gelombang_id' => $before ? (int)$before->gelombang_id : null,
            'permission_key' => 'ppdb.payment.verify', 'before' => $before ? $before->status_bayar : null,
            'after' => $approve ? 'lunas' : 'belum_bayar', 'actor_user_id' => (int)$user->id,
        ]);
        $this->outputJson($res);
    }

    /**
     * Keputusan Seleksi / Nilai Tes / Kelulusan
     */
    public function putusan_seleksi()
    {
        if (!$this->postOnly()) return;

        $pesertaId = (int)$this->input->post('peserta_id');
        $status    = trim((string)$this->input->post('status_kelulusan', true));
        $user = $this->requireAdminAuth(true, 'ppdb.selection.approve', $pesertaId);
        if (!$user) {
            return;
        }
        if ($pesertaId <= 0 || $status === '') {
            $this->outputJson(['status' => false, 'message' => 'Parameter putusan seleksi tidak valid.'], 400);
            return;
        }
        $auth = $this->loadAuthorization();
        $before = $this->ppdb->getPesertaById($pesertaId);
        if (!$before) {
            $this->outputJson(['status' => false, 'code' => 'NOT_FOUND', 'message' => 'Calon pendaftar tidak ditemukan.'], 404);
            return;
        }
        if (!empty($before->id_siswa_migrasi)) {
            $this->outputJson(['status' => false, 'code' => 'ALREADY_PROMOTED', 'message' => 'Pendaftar sudah resmi menjadi peserta didik; status seleksi tidak dapat diubah.'], 409);
            return;
        }
        $gelombangId = (int)$before->gelombang_id;

        // Test score is only accepted from users who may score; pass-through otherwise ignored (never silently written).
        $nilaiTes = null;
        $rawNilai = $this->input->post('nilai_tes');
        if ($rawNilai !== null && $rawNilai !== '' && $auth->can($user, 'ppdb.assessment.score', $this->activeTpId(), $gelombangId)) {
            $nilaiTes = (float)$rawNilai;
        }
        $catatan   = trim((string)$this->input->post('catatan_seleksi', true));

        $res = $this->ppdb->updateKelulusan($pesertaId, $status, $nilaiTes, $catatan);
        $auth->audit('ppdb_selection_approve', 'ppdb_peserta', $pesertaId, [
            'id_tp' => $this->activeTpId(), 'gelombang_id' => $gelombangId, 'permission_key' => 'ppdb.selection.approve',
            'before' => $before ? $before->status_kelulusan : null, 'after' => $status, 'actor_user_id' => (int)$user->id,
        ]);
        $this->outputJson($res);
    }

    /**
     * 1-Click Promote Peserta Diterima ke Master Siswa Aktif
     */
    public function matrikulasi_siswa()
    {
        if (!$this->postOnly()) return;

        $pesertaId = (int)$this->input->post('peserta_id');
        $user = $this->requireAdminAuth(true, 'ppdb.matriculation.execute', $pesertaId);
        if (!$user) {
            return;
        }

        $idTp      = $this->activeTpId();
        $idKelas   = (int)$this->input->post('id_kelas');

        if ($pesertaId <= 0 || $idKelas <= 0) {
            $this->outputJson(['status' => false, 'message' => 'Pilih peserta dan kelas tujuan promosi.']);
            return;
        }

        $confirmRaw = $this->input->post('confirm_promotion');
        $confirm = !empty($confirmRaw) && in_array(strtolower(trim((string)$confirmRaw)), ['1', 'true', 'yes'], true);
        if (!$confirm) {
            $this->outputJson([
                'status' => false,
                'code' => 'CONFIRMATION_REQUIRED',
                'message' => 'Konfirmasi eksplisit petugas diperlukan sebelum mempromosikan calon pendaftar menjadi peserta didik resmi.',
            ], 422);
            return;
        }

        $auth = $this->loadAuthorization();
        $needsApproval = false;
        if ($auth->schemaReady() && $auth->matriculationNeedsApproval($pesertaId)) {
            // The same person verified the payment and approved the selection: a second authorised person must approve.
            if (!$auth->hasApprovedDualApproval($pesertaId, (int)$user->id)) {
                $this->outputJson([
                    'status' => false, 'code' => 'DUAL_APPROVAL_REQUIRED',
                    'message' => 'Verifikasi pembayaran dan pengesahan seleksi dilakukan orang yang sama. Ajukan persetujuan orang kedua terlebih dahulu.',
                ], 409);
                return;
            }
            $needsApproval = true;
        }

        $res = $this->ppdb->migrateToMasterSiswa($pesertaId, $idKelas, $idTp, (int)$user->id, $confirm);
        if (!empty($res['status']) && $needsApproval) {
            $auth->consumeDualApproval($pesertaId);
        }
        $this->outputJson($res, !empty($res['status']) ? 200 : 409);
    }

    /* ==================================================================
     * Panitia & izin (dynamic RBAC). All JSON; require ppdb.committee.manage.
     * ================================================================== */

    /** Permissions of the current user (for the UI to show/hide actions). */
    public function izin_saya()
    {
        $user = $this->requireAdminAuth(true);
        if (!$user) return;
        $auth = $this->loadAuthorization();
        $this->outputJson(['status' => true, 'permissions' => $auth->allPermissionsFor($user, $this->activeTpId()), 'rbac_ready' => $auth->schemaReady()]);
    }

    public function panitia_data()
    {
        $user = $this->requireAdminAuth(true, 'ppdb.committee.manage');
        if (!$user || !$this->requireRbacReady()) return;
        $auth = $this->loadAuthorization();
        $this->outputJson([
            'status' => true,
            'catalog' => \Ppdb_rbac_schema::CATALOG,
            'conflicts' => \Ppdb_rbac_schema::CONFLICTS,
            'roles' => $auth->listRoles(),
            'assignments' => $auth->listAssignments($this->activeTpId()),
            'gelombang' => $this->ppdb->getAllGelombang(),
            'id_tp' => $this->activeTpId(),
        ]);
    }

    /** Search active users to appoint (any jabatan/group). */
    public function panitia_cari_user()
    {
        $user = $this->requireAdminAuth(true, 'ppdb.committee.manage');
        if (!$user || !$this->requireRbacReady()) return;
        $q = trim((string)$this->input->get('q', true));
        if (strlen($q) < 2) {
            $this->outputJson(['status' => true, 'users' => []]);
            return;
        }
        $rows = $this->db->select('id, username, first_name, last_name')->from('users')->where('active', 1)
            ->group_start()->like('username', $q)->or_like('first_name', $q)->or_like('last_name', $q)->group_end()
            ->limit(20)->get()->result_array();
        $this->outputJson(['status' => true, 'users' => $rows]);
    }

    public function panitia_tugaskan()
    {
        if (!$this->postOnly()) return;
        $user = $this->requireAdminAuth(true, 'ppdb.committee.manage');
        if (!$user || !$this->requireRbacReady()) return;

        $gel = $this->input->post('gelombang_id');
        $r = $this->loadAuthorization()->assign(
            (int)$user->id,
            (int)$this->input->post('user_id'),
            (int)$this->input->post('role_id'),
            $this->activeTpId(),
            ($gel === null || $gel === '' || (int)$gel === 0) ? null : (int)$gel,
            trim((string)$this->input->post('valid_from', true)) ?: null,
            trim((string)$this->input->post('valid_until', true)) ?: null,
            trim((string)$this->input->post('override_reason', true))
        );
        $this->resultJson($r);
    }

    public function panitia_cabut()
    {
        if (!$this->postOnly()) return;
        $user = $this->requireAdminAuth(true, 'ppdb.committee.manage');
        if (!$user || !$this->requireRbacReady()) return;
        $this->resultJson($this->loadAuthorization()->revoke((int)$user->id, (int)$this->input->post('assignment_id'), trim((string)$this->input->post('reason', true))));
    }

    /** Save a role and its permission checklist (permissions[] = ticked keys). */
    public function peran_simpan()
    {
        if (!$this->postOnly()) return;
        $user = $this->requireAdminAuth(true, 'ppdb.committee.manage');
        if (!$user || !$this->requireRbacReady()) return;

        $roleId = (int)$this->input->post('role_id');
        $perms = $this->input->post('permissions');
        $this->resultJson($this->loadAuthorization()->saveRole(
            (int)$user->id,
            $roleId > 0 ? $roleId : null,
            trim((string)$this->input->post('code', true)),
            (string)$this->input->post('name', true),
            (string)$this->input->post('description', true),
            is_array($perms) ? $perms : [],
            trim((string)$this->input->post('override_reason', true))
        ));
    }

    public function peran_status()
    {
        if (!$this->postOnly()) return;
        $user = $this->requireAdminAuth(true, 'ppdb.committee.manage');
        if (!$user || !$this->requireRbacReady()) return;
        $this->resultJson($this->loadAuthorization()->setRoleActive((int)$user->id, (int)$this->input->post('role_id'), (int)$this->input->post('active') === 1));
    }

    /* ---- Dual approval for matriculation (only when payment + selection were done by the same person) ---- */

    public function approval_minta()
    {
        if (!$this->postOnly()) return;
        $pesertaId = (int)$this->input->post('peserta_id');
        $user = $this->requireAdminAuth(true, 'ppdb.matriculation.execute', $pesertaId);
        if (!$user || !$this->requireRbacReady()) return;
        $p = $this->ppdb->getPesertaById($pesertaId);
        if (!$p) { $this->outputJson(['status' => false, 'message' => 'Peserta tidak ditemukan.'], 404); return; }
        $this->resultJson($this->loadAuthorization()->requestApproval((int)$user->id, $pesertaId, $this->activeTpId(), (int)$p->gelombang_id, trim((string)$this->input->post('catatan', true))));
    }

    public function approval_putuskan()
    {
        if (!$this->postOnly()) return;
        $user = $this->requireAdminAuth(true, ['ppdb.committee.manage', 'ppdb.selection.approve']);
        if (!$user || !$this->requireRbacReady()) return;
        $this->resultJson($this->loadAuthorization()->decideApproval(
            (int)$user->id, (int)$this->input->post('request_id'), $this->input->post('aksi') === 'setuju', trim((string)$this->input->post('catatan', true))
        ));
    }
}
