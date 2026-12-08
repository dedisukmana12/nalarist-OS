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
     * Helper to verify Bearer token from header or input
     */
    protected function verifyToken()
    {
        $authHeader = $this->input->get_request_header('Authorization', true);
        $token = '';
        if ($authHeader && preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = trim($matches[1]);
        } else {
            $token = trim((string)($this->input->get('token') ?: $this->input->post('token')));
        }

        if (empty($token) || strpos($token, '.') === false) {
            return null;
        }

        list($payloadB64, $signature) = explode('.', $token, 2);
        $expectedSignature = hash_hmac('sha256', $payloadB64, $this->config->item('encryption_key') ?: 'nos_secret');

        if (!hash_equals($expectedSignature, $signature)) {
            return null;
        }

        $payload = json_decode(base64_decode($payloadB64), true);
        return is_array($payload) ? $payload : null;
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

            // Generate HMAC bearer token
            $tokenPayload = base64_encode(json_encode([
                'uid' => (int)$user->id,
                'username' => $user->username,
                'role' => $role,
                'time' => time()
            ]));
            $tokenSignature = hash_hmac('sha256', $tokenPayload, $this->config->item('encryption_key') ?: 'nos_secret');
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
        $input = json_decode($this->input->raw_input_stream, true);
        $userId = (int)($input['user_id'] ?? $this->input->post('user_id', true));
        $deviceToken = trim((string)($input['device_token'] ?? $this->input->post('device_token', true)));
        $deviceType = trim((string)($input['device_type'] ?? $this->input->post('device_type', true) ?? 'android'));
        $appRole = trim((string)($input['app_role'] ?? $this->input->post('app_role', true) ?? 'siswa'));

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
        $idSiswa = (int)($idSiswa ?: $this->input->get('id_siswa'));
        if (!$idSiswa) {
            return $this->jsonResponse(['status' => false, 'message' => 'Parameter id_siswa diperlukan.'], 400);
        }

        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => $idSiswa])->row();
        if (!$siswa) {
            return $this->jsonResponse(['status' => false, 'message' => 'Data siswa tidak ditemukan.'], 404);
        }

        $today = date('Y-m-d');
        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
        $idTp = $tp ? (int)$tp->id_tp : 7;
        $idSmt = $smt ? (int)$smt->id_smt : 1;

        $kelas = $this->db->select('ks.id_kelas, mk.nama_kelas')
            ->from('kelas_siswa ks')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->where(['ks.id_siswa' => $idSiswa, 'ks.id_tp' => $idTp, 'ks.id_smt' => $idSmt])
            ->get()->row();
        $idKelas = $kelas ? (int)$kelas->id_kelas : 0;

        $presensi = null;
        if ($this->db->table_exists('presensi_gerbang')) {
            $presensi = $this->db->get_where('presensi_gerbang', ['id_siswa' => $idSiswa, 'tanggal' => $today, 'jenis' => 'masuk'])->row();
        }

        $cbtCount = 0;
        if ($idKelas > 0 && $this->db->table_exists('cbt_jadwal')) {
            $jadwals = $this->db->select('j.id_jadwal, b.bank_kelas')
                ->from('cbt_jadwal j')
                ->join('cbt_bank_soal b', 'b.id_bank = j.id_bank', 'inner')
                ->where('j.status', 1)
                ->where('j.id_tp', $idTp)
                ->where('j.id_smt', $idSmt)
                ->get()->result();

            foreach ($jadwals as $j) {
                if (!empty($j->bank_kelas)) {
                    $arrKelas = @unserialize($j->bank_kelas);
                    if (is_array($arrKelas)) {
                        foreach ($arrKelas as $k) {
                            if (isset($k['kelas_id']) && (int)$k['kelas_id'] === $idKelas) {
                                $cbtCount++;
                                break;
                            }
                        }
                    }
                }
            }
        }

        return $this->jsonResponse([
            'status' => true,
            'data' => [
                'id_siswa'         => (int)$siswa->id_siswa,
                'nama'             => $siswa->nama,
                'nis'              => $siswa->nis,
                'kelas'            => $kelas ? $kelas->nama_kelas : '-',
                'presensi_hari_ini'=> [
                    'sudah_masuk'  => !empty($presensi),
                    'status'       => $presensi ? $presensi->status : 'belum_hadir',
                    'jam_masuk'    => $presensi ? substr($presensi->waktu, 0, 5) : '-'
                ],
                'jadwal_ujian_aktif_count' => $cbtCount
            ]
        ]);
    }

    /**
     * GET /api/siswa/ujian/{id_siswa} or ?id_siswa=X
     */
    public function siswa_ujian($idSiswa = null)
    {
        $idSiswa = (int)($idSiswa ?: $this->input->get('id_siswa'));
        if (!$idSiswa) {
            return $this->jsonResponse(['status' => false, 'message' => 'Parameter id_siswa diperlukan.'], 400);
        }

        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
        $idTp = $tp ? (int)$tp->id_tp : 7;
        $idSmt = $smt ? (int)$smt->id_smt : 1;

        $kelas = $this->db->get_where('kelas_siswa', ['id_siswa' => $idSiswa, 'id_tp' => $idTp, 'id_smt' => $idSmt])->row();
        $idKelas = $kelas ? (int)$kelas->id_kelas : 0;

        if ($idKelas === 0 || !$this->db->table_exists('cbt_jadwal')) {
            return $this->jsonResponse(['status' => true, 'count' => 0, 'data' => []]);
        }

        $jadwalList = $this->db->select('j.*, b.bank_kode, b.bank_kelas, mm.nama_mapel')
            ->from('cbt_jadwal j')
            ->join('cbt_bank_soal b', 'b.id_bank = j.id_bank', 'inner')
            ->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left')
            ->where('j.status', 1)
            ->where('j.id_tp', $idTp)
            ->where('j.id_smt', $idSmt)
            ->order_by('j.tgl_mulai', 'ASC')
            ->get()->result();

        $formatted = [];
        foreach ($jadwalList as $j) {
            $isAssigned = false;
            if (!empty($j->bank_kelas)) {
                $arrKelas = @unserialize($j->bank_kelas);
                if (is_array($arrKelas)) {
                    foreach ($arrKelas as $k) {
                        if (isset($k['kelas_id']) && (int)$k['kelas_id'] === $idKelas) {
                            $isAssigned = true;
                            break;
                        }
                    }
                }
            }

            if ($isAssigned) {
                $formatted[] = [
                    'id_jadwal'     => (int)$j->id_jadwal,
                    'kode_bank'     => $j->bank_kode,
                    'mapel'         => $j->nama_mapel ?: 'Ujian Sekolah',
                    'durasi_menit'  => (int)$j->durasi_ujian,
                    'token_wajib'   => (int)$j->token === 1,
                    'tgl_mulai'     => $j->tgl_mulai,
                    'tgl_selesai'   => $j->tgl_selesai,
                    'lock_required' => true,
                    'exam_url'      => base_url('cbt/token/' . $j->id_jadwal)
                ];
            }
        }

        return $this->jsonResponse([
            'status' => true,
            'count'  => count($formatted),
            'data'   => $formatted
        ]);
    }

    /**
     * POST /api/siswa/log_kiosk
     */
    public function log_kiosk()
    {
        $input = json_decode($this->input->raw_input_stream, true);
        $idSiswa = (int)($input['id_siswa'] ?? $this->input->post('id_siswa', true));
        $idJadwal = (int)($input['id_jadwal'] ?? $this->input->post('id_jadwal', true));
        $eventType = trim((string)($input['event'] ?? $this->input->post('event', true) ?? 'kiosk_exit_attempt'));
        $detail = trim((string)($input['detail'] ?? $this->input->post('detail', true) ?? 'Siswa mencoba keluar dari ExamBrowser'));

        if ($this->db->table_exists('log_ujian')) {
            $this->db->insert('log_ujian', [
                'id_log'     => $idSiswa . '0' . $idJadwal . 'kiosk_' . time(),
                'id_siswa'   => $idSiswa,
                'id_jadwal'  => $idJadwal,
                'log_type'   => $eventType,
                'log_desc'   => $detail,
                'address'    => $this->input->ip_address(),
                'device'     => $this->input->user_agent()
            ]);
        }

        return $this->jsonResponse([
            'status'  => true,
            'message' => 'Log pelanggaran tercatat.'
        ]);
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
        $input = json_decode($this->input->raw_input_stream, true);
        $barcode = trim((string)($input['barcode'] ?? $this->input->post('barcode', true)));
        $jenis = trim((string)($input['jenis'] ?? $this->input->post('jenis', true) ?? 'masuk'));
        $userId = (int)($input['petugas_user_id'] ?? $this->input->post('petugas_user_id', true));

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
        $userId = (int)($userId ?: $this->input->get('user_id'));
        if (!$userId) {
            $tokenPayload = $this->verifyToken();
            if ($tokenPayload && !empty($tokenPayload['uid'])) {
                $userId = (int)$tokenPayload['uid'];
            }
        }

        if (!$userId) {
            return $this->jsonResponse(['status' => false, 'message' => 'Parameter user_id diperlukan.'], 400);
        }

        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
        $idTp = $tp ? (int)$tp->id_tp : 7;
        $idSmt = $smt ? (int)$smt->id_smt : 1;

        $this->load->model('Orangtua_model', 'orangtua');
        $children = $this->orangtua->getChildrenByUserId($userId, $idTp, $idSmt);

        return $this->jsonResponse([
            'status' => true,
            'count'  => count($children),
            'data'   => $children
        ]);
    }

    /**
     * GET /api/orangtua/kehadiran/{id_siswa}
     * Attendance history for child (Gate & KBM)
     */
    public function orangtua_kehadiran($idSiswa = null)
    {
        $idSiswa = (int)($idSiswa ?: $this->input->get('id_siswa'));
        if (!$idSiswa) {
            return $this->jsonResponse(['status' => false, 'message' => 'Parameter id_siswa diperlukan.'], 400);
        }

        $this->load->model('Presensi_model', 'presensi');
        $todayGate = $this->presensi->getChildTodayGateStatus($idSiswa);

        $this->load->model('Orangtua_model', 'orangtua');
        $logs = $this->orangtua->getChildAttendanceLogs($idSiswa, 30);

        return $this->jsonResponse([
            'status' => true,
            'data'   => [
                'hari_ini' => $todayGate,
                'riwayat'  => $logs
            ]
        ]);
    }

    /**
     * GET /api/orangtua/nilai/{id_siswa}
     * CBT Scores & Report Card for child
     */
    public function orangtua_nilai($idSiswa = null)
    {
        $idSiswa = (int)($idSiswa ?: $this->input->get('id_siswa'));
        if (!$idSiswa) {
            return $this->jsonResponse(['status' => false, 'message' => 'Parameter id_siswa diperlukan.'], 400);
        }

        $this->load->model('Orangtua_model', 'orangtua');
        $cbtResults = $this->orangtua->getRecentCbtResults($idSiswa, 20);

        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
        $idTp = $tp ? (int)$tp->id_tp : 7;
        $idSmt = $smt ? (int)$smt->id_smt : 1;

        $rapor = $this->orangtua->getChildRaporScores($idSiswa, $idTp, $idSmt);

        return $this->jsonResponse([
            'status' => true,
            'data'   => [
                'cbt_terbaru' => $cbtResults,
                'rapor'       => $rapor
            ]
        ]);
    }

    /**
     * GET /api/orangtua/keuangan/{id_siswa}
     * Student tuition and finance breakdown
     */
    public function orangtua_keuangan($idSiswa = null)
    {
        $idSiswa = (int)($idSiswa ?: $this->input->get('id_siswa'));
        if (!$idSiswa) {
            return $this->jsonResponse(['status' => false, 'message' => 'Parameter id_siswa diperlukan.'], 400);
        }

        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
        $idTp = $tp ? (int)$tp->id_tp : 7;
        $idSmt = $smt ? (int)$smt->id_smt : 1;

        $this->load->model('Keuangan_model', 'keu');
        $fin = $this->keu->getParentFinanceSummary($idSiswa, $idTp, $idSmt);

        return $this->jsonResponse([
            'status' => true,
            'data'   => $fin
        ]);
    }

    /**
     * POST /api/orangtua/izin
     * Submit sickness / permission request by parent
     */
    public function orangtua_izin()
    {
        $input = json_decode($this->input->raw_input_stream, true);
        $idSiswa = (int)($input['id_siswa'] ?? $this->input->post('id_siswa', true));
        $jenis = trim((string)($input['jenis'] ?? $this->input->post('jenis', true) ?? 'izin'));
        $keterangan = trim((string)($input['keterangan'] ?? $this->input->post('keterangan', true) ?? ''));
        $tglMulai = trim((string)($input['tgl_mulai'] ?? $this->input->post('tgl_mulai', true) ?? date('Y-m-d')));
        $tglSelesai = trim((string)($input['tgl_selesai'] ?? $this->input->post('tgl_selesai', true) ?? $tglMulai));

        if (!$idSiswa) {
            return $this->jsonResponse(['status' => false, 'message' => 'id_siswa wajib diisi.'], 400);
        }

        $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
        $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
        $idTp = $tp ? (int)$tp->id_tp : 7;
        $idSmt = $smt ? (int)$smt->id_smt : 1;

        $siswa = $this->db->get_where('master_siswa', ['id_siswa' => $idSiswa])->row();
        $kelas = $this->db->get_where('kelas_siswa', ['id_siswa' => $idSiswa, 'id_tp' => $idTp, 'id_smt' => $idSmt])->row();
        $idKelas = $kelas ? (int)$kelas->id_kelas : 0;

        $this->db->insert('presensi_izin_ortu', [
            'id_tp'           => $idTp,
            'id_smt'          => $idSmt,
            'id_siswa'        => $idSiswa,
            'id_kelas'        => $idKelas,
            'jenis'           => in_array($jenis, ['sakit', 'izin']) ? $jenis : 'izin',
            'alasan'          => $keterangan,
            'tanggal_mulai'   => $tglMulai,
            'tanggal_selesai' => $tglSelesai,
            'status'          => 'pending',
            'created_at'      => date('Y-m-d H:i:s')
        ]);

        return $this->jsonResponse([
            'status'  => true,
            'message' => 'Pengajuan izin berhasil dikirim ke pihak madrasah.'
        ]);
    }
}
