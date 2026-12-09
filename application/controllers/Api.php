<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Auth_service.php';

class Api extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library(['form_validation', 'ion_auth']);
        $this->load->helper(['url', 'saas']);
        $this->load->model('Settings_model', 'settings');

        // CORS headers for Android & Mobile requests
        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-Tenant-Code');

        if ($this->input->method() === 'options') {
            $this->output->set_status_header(200)->_display();
            exit;
        }
    }

    protected function jsonResponse($data, $statusCode = 200)
    {
        return $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }

    /**
     * Helper to verify Bearer token from Authorization header only
     */
    protected function verifyToken()
    {
        $authHeader = $this->input->get_request_header('Authorization', true);
        $token = '';
        if ($authHeader && preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = trim($matches[1]);
        }

        if (empty($token) || strpos($token, '.') === false) {
            return null;
        }

        list($payloadB64, $signature) = explode('.', $token, 2);
        $secret = trim((string)$this->config->item('encryption_key'));
        if ($secret === '') {
            return null;
        }
        $expectedSignature = hash_hmac('sha256', $payloadB64, $secret);

        if (!hash_equals($expectedSignature, $signature)) {
            return null;
        }

        $payload = json_decode(base64_decode($payloadB64), true);
        if (!is_array($payload) || empty($payload['uid'])) {
            return null;
        }

        $currentTenant = defined('NOS_TENANT_CODE') ? (string)NOS_TENANT_CODE : 'default';
        if (isset($payload['tenant']) && (string)$payload['tenant'] !== $currentTenant) {
            return null;
        }

        $now = time();
        if (isset($payload['exp']) && (int)$payload['exp'] < $now) {
            return null;
        }
        if (!isset($payload['exp']) && isset($payload['time']) && ((int)$payload['time'] + (86400 * 30)) < $now) {
            return null;
        }

        $userRow = $this->db->select('id, active')->get_where('users', ['id' => (int)$payload['uid']])->row();
        if (!$userRow || (int)$userRow->active !== 1) {
            return null;
        }

        return $payload;
    }

    protected function requireMobileAuth(array $allowedRoles = []): ?array
    {
        $payload = $this->verifyToken();
        if (!$payload) {
            $this->jsonResponse([
                'status'  => false,
                'code'    => 401,
                'message' => 'Autentikasi Bearer token wajib dan harus valid.'
            ], 401)->_display();
            exit;
        }
        if ($allowedRoles && !in_array((string)($payload['role'] ?? ''), $allowedRoles, true)) {
            $this->jsonResponse([
                'status'  => false,
                'code'    => 403,
                'message' => 'Akses ditolak untuk peran ini.'
            ], 403)->_display();
            exit;
        }
        return $payload;
    }

    protected function legacyRetiredResponse(string $replacement)
    {
        return $this->jsonResponse([
            'status'  => false,
            'code'    => 410,
            'message' => 'Endpoint mobile legacy ini telah dinonaktifkan. Gunakan ' . $replacement . '.'
        ], 410);
    }

    /**
     * GET /api/branding
     * Dynamic White-Label Branding Endpoint for Android Apps
     */
    public function branding()
    {
        $setting = $this->settings->getSetting();
        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();

        $logoKiri = $setting && !empty($setting->logo_kiri) ? $setting->logo_kiri : 'assets/img/garuda_circle.png';
        $logoUrl = filter_var($logoKiri, FILTER_VALIDATE_URL) ? $logoKiri : base_url($logoKiri);

        $response = [
            'status' => true,
            'code' => 200,
            'data' => [
                'nama_sekolah'   => $setting->sekolah ?? 'Madrasah / Sekolah Digital',
                'nama_aplikasi'  => $setting->nama_aplikasi ?? 'NOS Mobile',
                'kode_sekolah'   => $setting->kode_sekolah ?? 'NOS',
                'npsn'           => $setting->npsn ?? '-',
                'jenjang'        => (int)($setting->jenjang ?? 3), // 1:SD/MI, 2:SMP/MTs, 3:SMA/MA, 4:SMK
                'logo_url'       => $logoUrl,
                'warna_primer'   => '#0F5132', // Emerald NOS
                'warna_aksen'    => '#059669',
                'alamat'         => $setting->alamat ?? '',
                'kota'           => $setting->kota ?? '',
                'provinsi'       => $setting->provinsi ?? '',
                'telepon'        => $setting->telp ?? '',
                'email'          => $setting->email ?? '',
                'tahun_ajaran'   => $tp ? $tp->tahun : '2026/2027',
                'id_tp'          => $tp ? (int)$tp->id_tp : 7,
                'semester'       => $smt ? $smt->smt : 'Ganjil',
                'id_smt'         => $smt ? (int)$smt->id_smt : 1,
                'server_time'    => date('Y-m-d H:i:s'),
                'kiosk_supported'=> true
            ]
        ];

        return $this->jsonResponse($response);
    }

    /**
     * POST /api/login
     * Unified Login for Siswa, Guru, Orangtua
     */
    public function login()
    {
        $input = json_decode($this->input->raw_input_stream, true);
        $username = trim((string)($input['identity'] ?? $input['username'] ?? $this->input->post('identity', true) ?? $this->input->post('username', true) ?? ''));
        $password = (string)($input['password'] ?? $this->input->post('password') ?? '');

        if (empty($username) || empty($password)) {
            return $this->jsonResponse([
                'status'  => false,
                'code'    => 400,
                'message' => 'Username/Email/No. HP dan password wajib diisi.'
            ], 400);
        }

        // Authenticate via unified Auth_service (supports username, email, phone, and NIS)
        $this->load->library('Auth_service', null, 'auth_service');
        $loginResult = $this->auth_service->attemptLogin($username, $password, false);
        if (!empty($loginResult['status'])) {
            $user = $this->ion_auth->user()->row();
            $groups = $this->ion_auth->get_users_groups($user->id)->result();
            $groupNames = array_map(function($g) { return strtolower($g->name); }, $groups);

            $role = 'siswa';
            if (in_array('admin', $groupNames)) {
                $role = 'admin';
            } elseif (in_array('guru', $groupNames)) {
                $role = 'guru';
            } elseif (in_array('orangtua', $groupNames) || in_array('wali', $groupNames)) {
                $role = 'orangtua';
            }

            // Generate tenant-scoped, time-bounded HMAC bearer token
            $issuedAt = time();
            $tokenPayload = base64_encode(json_encode([
                'uid' => (int)$user->id,
                'username' => $user->username,
                'role' => $role,
                'tenant' => defined('NOS_TENANT_CODE') ? (string)NOS_TENANT_CODE : 'default',
                'time' => $issuedAt,
                'exp' => $issuedAt + (86400 * 30),
            ]));
            $secret = trim((string)$this->config->item('encryption_key'));
            if ($secret === '') {
                return $this->jsonResponse([
                    'status'  => false,
                    'code'    => 503,
                    'message' => 'Konfigurasi keamanan token aplikasi belum tersedia.'
                ], 503);
            }
            $tokenSignature = hash_hmac('sha256', $tokenPayload, $secret);
            $authToken = $tokenPayload . '.' . $tokenSignature;

            $profileData = [
                'user_id'  => (int)$user->id,
                'username' => $user->username,
                'email'    => $user->email,
                'phone'    => $user->phone ?? '',
                'role'     => $role,
            ];

            $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
            $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
            $idTp = $tp ? (int)$tp->id_tp : 7;
            $idSmt = $smt ? (int)$smt->id_smt : 1;

            if ($role === 'siswa') {
                $siswa = $this->db->get_where('master_siswa', ['username' => $user->username])->row();
                if ($siswa) {
                    $kelasSiswa = $this->db->select('ks.id_kelas, mk.nama_kelas, mk.kode_kelas')
                        ->from('kelas_siswa ks')
                        ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
                        ->where(['ks.id_siswa' => $siswa->id_siswa, 'ks.id_tp' => $idTp, 'ks.id_smt' => $idSmt])
                        ->get()->row();

                    $profileData['siswa'] = [
                        'id_siswa'      => (int)$siswa->id_siswa,
                        'nis'           => $siswa->nis,
                        'nisn'          => $siswa->nisn,
                        'nama'          => $siswa->nama,
                        'jenis_kelamin' => $siswa->jenis_kelamin,
                        'foto'          => base_url('uploads/foto_siswa/' . ($siswa->foto ?: 'siswa.png')),
                        'id_kelas'      => $kelasSiswa ? (int)$kelasSiswa->id_kelas : null,
                        'nama_kelas'    => $kelasSiswa ? $kelasSiswa->nama_kelas : 'Belum Ada Kelas'
                    ];
                }
            } elseif ($role === 'guru') {
                $guru = $this->db->get_where('master_guru', ['username' => $user->username])->row();
                if ($guru) {
                    $profileData['guru'] = [
                        'id_guru' => (int)$guru->id_guru,
                        'nip'     => $guru->nip,
                        'nama'    => $guru->nama_guru,
                        'foto'    => base_url('uploads/foto_guru/' . ($guru->foto ?: 'guru.png'))
                    ];
                }
            } elseif ($role === 'orangtua') {
                $this->load->model('Orangtua_model', 'orangtua');
                $children = $this->orangtua->getChildrenByUserId($user->id, $idTp, $idSmt);
                $profileData['orangtua'] = [
                    'nama_wali'      => $user->first_name . ' ' . $user->last_name,
                    'jumlah_anak'    => count($children),
                    'anak'           => $children
                ];
            }

            return $this->jsonResponse([
                'status'  => true,
                'code'    => 200,
                'message' => 'Login berhasil.',
                'token'   => $authToken,
                'data'    => $profileData
            ]);
        }

        return $this->jsonResponse([
            'status'  => false,
            'code'    => 401,
            'message' => 'Username atau password salah.'
        ], 401);
    }

    /**
     * POST /api/device/register
     * Register FCM Device Token for Push Notification
     */
    public function device_register()
    {
        $auth = $this->requireMobileAuth();
        $input = json_decode($this->input->raw_input_stream, true);
        $userId = (int)$auth['uid'];
        $deviceToken = trim((string)($input['device_token'] ?? $this->input->post('device_token', true)));
        $deviceType = trim((string)($input['device_type'] ?? $this->input->post('device_type', true) ?? 'android'));
        $appRole = trim((string)($auth['role'] ?? 'siswa'));

        if (empty($userId) || empty($deviceToken)) {
            return $this->jsonResponse(['status' => false, 'message' => 'user_id dan device_token wajib diisi.'], 400);
        }

        $existing = $this->db->get_where('fcm_device_tokens', ['device_token' => $deviceToken])->row();
        if ($existing) {
            $this->db->where('id', $existing->id)->update('fcm_device_tokens', [
                'user_id'     => $userId,
                'device_type' => $deviceType,
                'app_role'    => $appRole,
                'last_active' => date('Y-m-d H:i:s')
            ]);
        } else {
            $this->db->insert('fcm_device_tokens', [
                'user_id'      => $userId,
                'device_token' => $deviceToken,
                'device_type'  => $deviceType,
                'app_role'     => $appRole,
                'last_active'  => date('Y-m-d H:i:s'),
                'created_at'   => date('Y-m-d H:i:s')
            ]);
        }

        return $this->jsonResponse([
            'status'  => true,
            'message' => 'Device token berhasil didaftarkan.'
        ]);
    }

    // =========================================================================
    // MODUL SISWA
    // =========================================================================

    /**
     * GET /api/siswa/dashboard/{id_siswa} or ?id_siswa=X
     */
    public function siswa_dashboard($idSiswa = null)
    {
        return $this->legacyRetiredResponse('/api/v1/siswa/dashboard');
    }

    public function siswa_ujian($idSiswa = null)
    {
        return $this->legacyRetiredResponse('/api/v1/siswa/cbt');
    }

    public function log_kiosk()
    {
        return $this->legacyRetiredResponse('/api/v1/siswa/cbt');
    }

    // =========================================================================
    // MODUL GURU (APK GURU & PIKET)
    // =========================================================================

    /**
     * POST /api/guru/scan_gerbang
     * Scan Barcode/QR Siswa di Gerbang Piket
     */
    public function guru_scan_gerbang()
    {
        $auth = $this->requireMobileAuth(['guru', 'admin']);
        $input = json_decode($this->input->raw_input_stream, true);
        $barcode = trim((string)($input['barcode'] ?? $this->input->post('barcode', true)));
        $jenis = trim((string)($input['jenis'] ?? $this->input->post('jenis', true) ?? 'masuk'));
        $userId = (int)$auth['uid'];

        if (empty($barcode)) {
            return $this->jsonResponse(['status' => false, 'message' => 'Barcode atau QR code wajib dikirim.'], 400);
        }

        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
        $idTp = $tp ? (int)$tp->id_tp : 7;
        $idSmt = $smt ? (int)$smt->id_smt : 1;

        $this->load->model('Presensi_model', 'presensi');
        $student = $this->presensi->resolveStudentFromScan($barcode, $idTp, $idSmt);

        if (!$student) {
            return $this->jsonResponse([
                'status'  => false,
                'message' => 'Siswa tidak ditemukan untuk barcode tersebut.'
            ], 404);
        }

        $res = $this->presensi->processGateScan([
            'id_siswa'        => (int)$student->id_siswa,
            'id_kelas'        => (int)($student->id_kelas ?? 0),
            'id_tp'           => $idTp,
            'id_smt'          => $idSmt,
            'petugas_user_id' => $userId ?: 1,
            'jenis'           => in_array($jenis, ['masuk', 'pulang']) ? $jenis : 'masuk',
            'metode'          => 'qr',
        ]);

        return $this->jsonResponse([
            'status'  => $res['status'],
            'message' => $res['message'],
            'data'    => [
                'nama'          => $student->nama,
                'nis'           => $student->nis,
                'kelas'         => $student->nama_kelas ?? '',
                'status'        => $res['status_scan'] ?? 'tepat_waktu',
                'menit_telat'   => $res['menit_telat'] ?? 0,
                'waktu'         => date('H:i:s'),
                'foto'          => base_url('uploads/foto_siswa/' . (!empty($student->foto) ? $student->foto : 'siswa.png'))
            ]
        ], $res['status'] ? 200 : 422);
    }

    /**
     * GET /api/guru/radar_kbm/{jam_ke}
     * Real-time KBM Radar Pantauan Kelas
     */
    public function guru_radar_kbm($jamKe = null)
    {
        $this->requireMobileAuth(['guru', 'admin']);
        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
        $idTp = $tp ? (int)$tp->id_tp : 7;
        $idSmt = $smt ? (int)$smt->id_smt : 1;

        $jamKe = (int)($jamKe ?: $this->input->get('jam_ke') ?: 1);
        $today = date('Y-m-d');

        $this->load->model('Presensi_model', 'presensi');
        $radar = $this->presensi->getRadarKbmLive($idTp, $idSmt, $today, $jamKe);

        return $this->jsonResponse([
            'status'  => true,
            'jam_ke'  => $jamKe,
            'summary' => $radar['summary'] ?? [],
            'cards'   => $radar['cards'] ?? []
        ]);
    }

    /**
     * POST /api/guru/checkin_kbm
     * Check-in Kelas KBM Guru
     */
    public function guru_checkin_kbm()
    {
        $this->requireMobileAuth(['guru', 'admin']);
        $input = json_decode($this->input->raw_input_stream, true);
        $idKelas = (int)($input['id_kelas'] ?? $this->input->post('id_kelas', true));
        $idGuru = (int)($input['id_guru'] ?? $this->input->post('id_guru', true));
        $idMapel = (int)($input['id_mapel'] ?? $this->input->post('id_mapel', true));
        $jamKe = (int)($input['jam_ke'] ?? $this->input->post('jam_ke', true) ?? 1);
        $materi = trim((string)($input['materi'] ?? $this->input->post('materi', true) ?? ''));

        if (!$idKelas || !$idGuru) {
            return $this->jsonResponse(['status' => false, 'message' => 'id_kelas dan id_guru wajib diisi.'], 400);
        }

        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
        $idTp = $tp ? (int)$tp->id_tp : 7;
        $idSmt = $smt ? (int)$smt->id_smt : 1;
        $today = date('Y-m-d');

        // Check if journal exists
        $existing = $this->db->get_where('presensi_kbm_jurnal', [
            'id_kelas' => $idKelas,
            'id_guru'  => $idGuru,
            'tanggal'  => $today,
            'jam_ke'   => $jamKe
        ])->row();

        if ($existing) {
            $this->db->where('id', $existing->id)->update('presensi_kbm_jurnal', [
                'materi_kbm'     => $materi,
                'status_jurnal'  => 'berlangsung',
                'updated_at'     => date('Y-m-d H:i:s')
            ]);
            $jurnalId = $existing->id;
        } else {
            $this->db->insert('presensi_kbm_jurnal', [
                'id_tp'          => $idTp,
                'id_smt'         => $idSmt,
                'id_kelas'       => $idKelas,
                'id_guru'        => $idGuru,
                'id_mapel'       => $idMapel,
                'jam_ke'         => $jamKe,
                'tanggal'        => $today,
                'jam_mulai'      => date('H:i:s'),
                'materi_kbm'     => $materi,
                'status_jurnal'  => 'berlangsung',
                'created_at'     => date('Y-m-d H:i:s')
            ]);
            $jurnalId = $this->db->insert_id();
        }

        return $this->jsonResponse([
            'status'    => true,
            'message'   => 'Check-in KBM berhasil dicatat.',
            'jurnal_id' => (int)$jurnalId
        ]);
    }

    /**
     * GET /api/guru/jadwal/{id_guru}
     * Teaching Schedule for Teacher
     */
    public function guru_jadwal($idGuru = null)
    {
        $this->requireMobileAuth(['guru', 'admin']);
        $idGuru = (int)($idGuru ?: $this->input->get('id_guru'));
        if (!$idGuru) {
            return $this->jsonResponse(['status' => false, 'message' => 'Parameter id_guru diperlukan.'], 400);
        }

        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
        $idTp = $tp ? (int)$tp->id_tp : 7;
        $idSmt = $smt ? (int)$smt->id_smt : 1;

        // Retrieve assigned class schedules for this teacher
        $this->db->select('jm.id_jadwal, jm.id_hari, jm.jam_ke, jm.id_kelas, mk.nama_kelas, mm.nama_mapel, mm.kode')
            ->from('kelas_jadwal_mapel jm')
            ->join('master_kelas mk', 'mk.id_kelas = jm.id_kelas', 'left')
            ->join('master_mapel mm', 'mm.id_mapel = jm.id_mapel', 'left')
            ->join('jabatan_guru jg', 'jg.id_kelas = jm.id_kelas AND jg.id_tp = jm.id_tp AND jg.id_smt = jm.id_smt', 'left')
            ->where('jg.id_guru', $idGuru)
            ->where('jm.id_tp', $idTp)
            ->where('jm.id_smt', $idSmt)
            ->order_by('jm.id_hari', 'ASC')
            ->order_by('jm.jam_ke', 'ASC');

        $rows = $this->db->get()->result();

        $namaHari = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
        $schedules = [];
        foreach ($rows as $r) {
            $schedules[] = [
                'id_jadwal'  => (int)$r->id_jadwal,
                'hari'       => $namaHari[(int)$r->id_hari] ?? 'Hari ' . $r->id_hari,
                'jam_ke'     => (int)$r->jam_ke,
                'kelas'      => $r->nama_kelas,
                'mapel'      => $r->nama_mapel ?: 'Mata Pelajaran'
            ];
        }

        return $this->jsonResponse([
            'status' => true,
            'count'  => count($schedules),
            'data'   => $schedules
        ]);
    }

    // =========================================================================
    // MODUL ORANG TUA (APK WALI MURID)
    // =========================================================================

    /**
     * GET /api/orangtua/anak/{user_id}
     * List of children connected to parent user account
     */
    public function orangtua_anak($userId = null)
    {
        return $this->legacyRetiredResponse('/api/v1/orangtua/children');
    }

    public function orangtua_kehadiran($idSiswa = null)
    {
        return $this->legacyRetiredResponse('/api/v1/orangtua/kehadiran');
    }

    public function orangtua_nilai($idSiswa = null)
    {
        return $this->legacyRetiredResponse('/api/v1/orangtua/akademik');
    }

    public function orangtua_keuangan($idSiswa = null)
    {
        return $this->legacyRetiredResponse('/api/v1/orangtua/keuangan');
    }

    public function orangtua_izin()
    {
        return $this->legacyRetiredResponse('/api/v1/orangtua/izin');
    }
}
