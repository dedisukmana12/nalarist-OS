<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Orangtua — NOS Parent Portal & Phone-Verified Claim Account Controller
 */
class Orangtua extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(['ion_auth', 'form_validation', 'session']);
        $this->load->helper(['url', 'form']);
        $this->load->model('Orangtua_model', 'orangtua');
    }

    private function outputJson($payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload));
    }

    private function requireParent()
    {
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
            exit;
        }
        if (!$this->ion_auth->in_group('orangtua')) {
            redirect('dashboard');
            exit;
        }
    }

    /**
     * Shared context loader for all authenticated Parent Portal pages
     */
    private function getParentContext()
    {
        $user    = $this->ion_auth->user()->row();
        $setting = $this->orangtua->getSetting();
        $tp      = $this->orangtua->getActiveTp();
        $smt     = $this->orangtua->getActiveSmt();
        $idTp    = $tp ? (int)$tp->id_tp : null;
        $idSmt   = $smt ? (int)$smt->id_smt : null;

        $children = $this->orangtua->getChildrenByUserId($user->id, $idTp, $idSmt);

        $reqChild = (int)$this->input->get('child');
        if ($reqChild > 0) {
            foreach ($children as $ch) {
                if ((int)$ch->id_siswa === $reqChild) {
                    $this->session->set_userdata('nos_parent_child_id', $reqChild);
                    break;
                }
            }
        }

        $activeChildId = (int)$this->session->userdata('nos_parent_child_id');
        $activeChild   = null;
        foreach ($children as $ch) {
            if ((int)$ch->id_siswa === $activeChildId) {
                $activeChild = $ch;
                break;
            }
        }
        if (!$activeChild && !empty($children)) {
            $activeChild = $children[0];
            $this->session->set_userdata('nos_parent_child_id', (int)$activeChild->id_siswa);
        }

        return [
            'user'         => $user,
            'setting'      => $setting,
            'tp_active'    => $tp,
            'smt_active'   => $smt,
            'id_tp'        => $idTp ?? 0,
            'id_smt'       => $idSmt ?? 0,
            'children'     => $children,
            'active_child' => $activeChild,
        ];
    }

    /**
     * Parent Portal Dashboard (Tahap 1)
     */
    public function index()
    {
        $this->requireParent();
        $ctx = $this->getParentContext();
        $activeChild = $ctx['active_child'];

        $stats = $activeChild
            ? $this->orangtua->getChildSummaryStats($activeChild->id_siswa, $activeChild->id_kelas ?? 0, $ctx['id_tp'], $ctx['id_smt'])
            : ['kehadiran_log' => 0, 'tugas_selesai' => 0, 'ujian_selesai' => 0, 'rata_nilai_cbt' => null, 'catatan_count' => 0];

        $todaySchedule = ($activeChild && !empty($activeChild->id_kelas))
            ? $this->orangtua->getTodaySchedule($activeChild->id_kelas, $ctx['id_tp'], $ctx['id_smt'])
            : [];

        $recentCbt = $activeChild
            ? $this->orangtua->getRecentCbtResults($activeChild->id_siswa, 5)
            : [];

        $announcements = $this->orangtua->getRecentAnnouncements(5);

        $data = array_merge($ctx, [
            'judul'          => 'Beranda Orang Tua',
            'active_nav'     => 'beranda',
            'stats'          => $stats,
            'today_schedule' => $todaySchedule,
            'recent_cbt'     => $recentCbt,
            'announcements'  => $announcements,
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/dashboard', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Tahap 2: Monitoring Materi, Tugas & Riwayat Kehadiran Anak
     */
    public function akademik()
    {
        $this->requireParent();
        $ctx = $this->getParentContext();
        $activeChild = $ctx['active_child'];

        $materiList = ($activeChild && !empty($activeChild->id_kelas))
            ? $this->orangtua->getChildMateriTugas($activeChild->id_siswa, $activeChild->id_kelas, $ctx['id_tp'], $ctx['id_smt'], '1')
            : [];

        $tugasList = ($activeChild && !empty($activeChild->id_kelas))
            ? $this->orangtua->getChildMateriTugas($activeChild->id_siswa, $activeChild->id_kelas, $ctx['id_tp'], $ctx['id_smt'], '2')
            : [];

        $attendanceLogs = $activeChild
            ? $this->orangtua->getChildAttendanceLogs($activeChild->id_siswa, 60)
            : [];

        $data = array_merge($ctx, [
            'judul'           => 'Akademik & Kehadiran',
            'active_nav'      => 'akademik',
            'materi_list'     => $materiList,
            'tugas_list'      => $tugasList,
            'attendance_logs' => $attendanceLogs,
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/akademik', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Tahap 2: Jadwal Ujian CBT, Hasil CBT, & Rekap Nilai Rapor
     */
    public function ujian()
    {
        $this->requireParent();
        $ctx = $this->getParentContext();
        $activeChild = $ctx['active_child'];

        $cbtResults = $activeChild
            ? $this->orangtua->getRecentCbtResults($activeChild->id_siswa, 50)
            : [];

        $upcomingExams = ($activeChild && !empty($activeChild->id_kelas))
            ? $this->orangtua->getChildUpcomingExams($activeChild->id_kelas, $ctx['id_tp'], $ctx['id_smt'])
            : [];

        $raporScores = $activeChild
            ? $this->orangtua->getChildRaporScores($activeChild->id_siswa, $ctx['id_tp'], $ctx['id_smt'])
            : ['pts' => [], 'akhir' => []];

        $data = array_merge($ctx, [
            'judul'          => 'Ujian & Nilai',
            'active_nav'     => 'ujian',
            'cbt_results'    => $cbtResults,
            'upcoming_exams' => $upcomingExams,
            'rapor_scores'   => $raporScores,
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/ujian', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Tahap 3: Pantauan Kedisiplinan, Prestasi & Tindak Lanjut BK/Kesiswaan Anak
     */
    public function kedisiplinan()
    {
        $this->requireParent();
        $this->load->model('Kedisiplinan_model', 'disiplin');
        $ctx = $this->getParentContext();
        $activeChild = $ctx['active_child'];

        $summary = $activeChild
            ? $this->disiplin->getChildDisciplineSummary($activeChild->id_siswa, $ctx['id_tp'], $ctx['id_smt'])
            : ['poin_pelanggaran' => 0, 'poin_prestasi' => 0, 'catatan' => [], 'tindak_lanjut' => [], 'catatan_wali' => []];

        $data = array_merge($ctx, [
            'judul'      => 'Kedisiplinan & Prestasi',
            'active_nav' => 'kedisiplinan',
            'disiplin'   => $summary,
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/kedisiplinan', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Tahap 2: Feed Pengumuman Sekolah Lengkap
     */
    public function pengumuman()
    {
        $this->requireParent();
        $ctx = $this->getParentContext();

        $data = array_merge($ctx, [
            'judul'         => 'Pengumuman Sekolah',
            'active_nav'    => 'pengumuman',
            'announcements' => $this->orangtua->getRecentAnnouncements(30),
        ]);

        $this->load->view('members/orangtua/templates/header', $data);
        $this->load->view('members/orangtua/pengumuman', $data);
        $this->load->view('members/orangtua/templates/footer', $data);
    }

    /**
     * Switch active child safely (must belong to logged-in parent)
     */
    public function switch_child($idSiswa = 0)
    {
        $this->requireParent();
        $user = $this->ion_auth->user()->row();
        $idSiswa = (int)$idSiswa;

        $children = $this->orangtua->getChildrenByUserId($user->id);
        foreach ($children as $ch) {
            if ((int)$ch->id_siswa === $idSiswa) {
                $this->session->set_userdata('nos_parent_child_id', $idSiswa);
                break;
            }
        }
        redirect('orangtua');
    }

    /**
     * Public Claim Account page (Self-Registration via Parent Phone + Child NIS/NISN)
     */
    public function aktivasi()
    {
        if ($this->ion_auth->logged_in()) {
            redirect($this->ion_auth->in_group('orangtua') ? 'orangtua' : 'dashboard');
            return;
        }

        $data = [
            'setting' => $this->orangtua->getSetting(),
        ];

        $this->load->view('_templates/auth/_header', $data);
        $this->load->view('members/orangtua/aktivasi', $data);
        $this->load->view('_templates/auth/_footer');
    }

    /**
     * Process Claim Account POST request (JSON)
     */
    public function proses_aktivasi()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
            return;
        }

        $rawPhone   = trim((string)$this->input->post('phone', true));
        $nisInput   = trim((string)$this->input->post('nis_nisn', true));
        $tglLahir   = trim((string)$this->input->post('tanggal_lahir', true));
        $password   = (string)$this->input->post('password');
        $passConf   = (string)$this->input->post('password_confirm');

        $normPhone = $this->orangtua->normalizePhone($rawPhone);
        if (strlen($normPhone) < 9 || strlen($normPhone) > 16) {
            $this->outputJson(['status' => false, 'message' => 'Nomor HP tidak valid. Gunakan format seperti 081234567890.']);
            return;
        }

        if ($nisInput === '') {
            $this->outputJson(['status' => false, 'message' => 'Masukkan NIS atau NISN anak untuk verifikasi.']);
            return;
        }

        if (strlen($password) < 6) {
            $this->outputJson(['status' => false, 'message' => 'Password minimal 6 karakter.']);
            return;
        }

        if ($password !== $passConf) {
            $this->outputJson(['status' => false, 'message' => 'Konfirmasi password tidak cocok.']);
            return;
        }

        // Check if phone already registered as username
        if ($this->ion_auth->username_check($normPhone)) {
            $this->outputJson([
                'status'  => false,
                'message' => 'Nomor HP ini sudah aktif. Silakan masuk di halaman Login atau hubungi Admin jika lupa password.',
            ]);
            return;
        }

        // Find all students linked to this parent phone
        $matchedStudents = $this->orangtua->findStudentsByParentPhone($normPhone);
        if (empty($matchedStudents)) {
            $this->outputJson([
                'status'  => false,
                'message' => 'Nomor HP belum terdaftar pada data siswa sekolah. Hubungi Tata Usaha / Admin untuk memperbarui nomor HP orang tua.',
            ]);
            return;
        }

        // Verify NIS/NISN (and birth date if stored in DB)
        $verified = false;
        $parentName = '';
        foreach ($matchedStudents as $st) {
            $nisMatch = (trim((string)$st->nis) !== '' && trim((string)$st->nis) === $nisInput)
                     || (trim((string)$st->nisn) !== '' && ltrim(trim((string)$st->nisn), '0') === ltrim($nisInput, '0'));
            if ($nisMatch) {
                $dbDob = trim((string)$st->tanggal_lahir);
                if ($dbDob !== '' && $dbDob !== '0000-00-00') {
                    if ($tglLahir === '' || $tglLahir !== $dbDob) {
                        $this->outputJson([
                            'status'  => false,
                            'message' => 'Tanggal lahir anak tidak sesuai dengan data sekolah.',
                        ]);
                        return;
                    }
                }
                $verified = true;
                if ($parentName === '' && !empty($st->matched_parent_name)) {
                    $parentName = $st->matched_parent_name;
                }
                break;
            }
        }

        if (!$verified) {
            $this->outputJson([
                'status'  => false,
                'message' => 'NIS / NISN anak tidak cocok dengan nomor HP orang tua tersebut.',
            ]);
            return;
        }

        if ($parentName === '') {
            $parentName = 'Orang Tua ' . $matchedStudents[0]->nama;
        }

        $groupId = $this->orangtua->getOrangtuaGroupId();
        $email   = $normPhone . '@parent.nos.local';
        $extra   = [
            'first_name' => substr($parentName, 0, 50),
            'last_name'  => '',
            'phone'      => $normPhone,
            'company'    => 'Orang Tua Siswa',
        ];

        $userId = $this->ion_auth->register($normPhone, $password, $email, $extra, [$groupId]);
        if (!$userId) {
            $this->outputJson([
                'status'  => false,
                'message' => 'Gagal membuat akun: ' . strip_tags((string)$this->ion_auth->errors()),
            ]);
            return;
        }

        // Ensure active=1
        $this->db->where('id', (int)$userId)->update('users', ['active' => 1]);

        // Link ALL matched children to this parent user
        foreach ($matchedStudents as $idx => $st) {
            $this->orangtua->linkParentToStudent(
                $userId,
                $st->id_siswa,
                $st->matched_hubungan ?? 'wali',
                $idx === 0 ? 1 : 0
            );
        }

        $this->outputJson([
            'status'   => true,
            'message'  => 'Akun Orang Tua berhasil diaktifkan dan terhubung dengan ' . count($matchedStudents) . ' siswa. Silakan masuk dengan Nomor HP dan password Anda.',
            'redirect' => base_url('auth'),
        ]);
    }
}
