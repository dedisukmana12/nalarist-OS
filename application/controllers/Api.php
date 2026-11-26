<?php
defined('BASEPATH') or exit('No direct script access allowed');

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
        $username = trim((string)($input['username'] ?? $this->input->post('username', true) ?? ''));
        $password = trim((string)($input['password'] ?? $this->input->post('password', true) ?? ''));

        if (empty($username) || empty($password)) {
            return $this->jsonResponse([
                'status'  => false,
                'code'    => 400,
                'message' => 'Username/NISN dan password wajib diisi.'
            ], 400);
        }

        // 1. Authenticate via ion_auth (Users table)
        if ($this->ion_auth->login($username, $password, false)) {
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

            // Generate simple bearer token
            $tokenPayload = base64_encode(json_encode([
                'uid' => $user->id,
                'username' => $user->username,
                'role' => $role,
                'time' => time()
            ]));
            $tokenSignature = hash_hmac('sha256', $tokenPayload, $this->config->item('encryption_key') ?: 'nos_secret');
            $authToken = $tokenPayload . '.' . $tokenSignature;

            $profileData = [
                'user_id'  => (int)$user->id,
                'username' => $user->username,
                'role'     => $role,
            ];

            // Attach Siswa-specific data
            if ($role === 'siswa') {
                $siswa = $this->db->get_where('master_siswa', ['username' => $user->username])->row();
                if ($siswa) {
                    $tp = $this->db->get_where('master_tp', ['active' => 1])->row();
                    $smt = $this->db->get_where('master_smt', ['active' => 1])->row();
                    $idTp = $tp ? (int)$tp->id_tp : 7;
                    $idSmt = $smt ? (int)$smt->id_smt : 1;

                    // Get active class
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
     * GET /api/siswa/dashboard/{id_siswa} or ?id_siswa=X
     * Daily Student Dashboard (Mode 1: Harian)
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

        // Kelas aktif
        $kelas = $this->db->select('ks.id_kelas, mk.nama_kelas')
            ->from('kelas_siswa ks')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->where(['ks.id_siswa' => $idSiswa, 'ks.id_tp' => $idTp, 'ks.id_smt' => $idSmt])
            ->get()->row();
        $idKelas = $kelas ? (int)$kelas->id_kelas : 0;

        // Presensi gerbang hari ini
        $presensi = null;
        if ($this->db->table_exists('presensi_gerbang')) {
            $presensi = $this->db->get_where('presensi_gerbang', ['id_siswa' => $idSiswa, 'tanggal' => $today, 'jenis' => 'masuk'])->row();
        }

        // Active CBT Count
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
     * CBT Active Exams for Student (Mode 2: Kiosk Exam)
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
                    'lock_required' => true, // Triggers startLockTask() on Android!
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
     * Log Kiosk Breach or Suspicious Activity during Exam
     */
    public function log_kiosk()
    {
        $input = json_decode($this->input->raw_input_stream, true);
        $idSiswa = (int)($input['id_siswa'] ?? $this->input->post('id_siswa', true));
        $idJadwal = (int)($input['id_jadwal'] ?? $this->input->post('id_jadwal', true));
        $eventType = trim((string)($input['event'] ?? $this->input->post('event', true) ?? 'kiosk_exit_attempt'));
        $detail = trim((string)($input['detail'] ?? $this->input->post('detail', true) ?? 'Siswa mencoba keluar dari ExamBrowser'));

        // Log to log_ujian if table exists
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
}
