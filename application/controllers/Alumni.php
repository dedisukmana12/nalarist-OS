<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Alumni — Induk Alumni & Komunitas Platform
 * Melayani:
 * 1. Pengurus Umum (Pusat Ikatan Alumni / IKAMA)
 * 2. Pengurus Angkatan (Koordinator per Tahun Kelulusan & Direktori)
 * 3. Agenda Reuni & Silaturahmi (RSVP, Rundown, Peta Lokasi)
 * 4. Forum Komunikasi & Silaturahmi (Feed Komunitas Ala Facebook, Loker, Kabar Duka/Bahagia)
 * Dilengkapi Login Mandiri Cepat No HP -> OTP WhatsApp.
 */
class Alumni extends CI_Controller
{
    protected $currentUser;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Alumni_model', 'alumni');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('WhatsappGateway', null, 'wa_gateway');

        // Cek login via Ion Auth (Admin/Guru/Siswa)
        if ($this->ion_auth->logged_in()) {
            $this->currentUser = $this->ion_auth->user()->row();
        }
    }

    public function index()
    {
        // Session alumni mandiri (jika login via No HP -> OTP)
        $alumniSession = $this->session->userdata('alumni_logged_in');

        $isAdmin = $this->ion_auth->logged_in() && $this->ion_auth->is_admin();
        $isGuru  = $this->ion_auth->logged_in() && $this->ion_auth->in_group('guru');

        $organisasiUmum    = $this->alumni->getOrganisasiList('umum');
        $organisasiAngkatan= $this->alumni->getOrganisasiList('angkatan');
        $reuniList         = $this->alumni->getReuniList(20);
        $forumFeed         = $this->alumni->getForumFeed(null, 30);
        $stats             = $this->alumni->getAlumniStats();
        $direktori         = $this->alumni->getDirektoriAngkatan();

        // Ambil data pengurus untuk organisasi umum pertama
        $pengurusUmum = [];
        if (!empty($organisasiUmum)) {
            $pengurusUmum = $this->alumni->getPengurusByOrganisasi($organisasiUmum[0]->id);
        }

        $data = [
            'judul'               => 'Induk Alumni & Komunitas',
            'subjudul'            => 'Wadah Silaturahmi, Kepengurusan Lintas Generasi, Saling Berbagi Peluang & Sinergi Almamater',
            'user'                => $this->currentUser,
            'alumni_session'      => $alumniSession,
            'profile'             => $this->currentUser ? $this->dashboard->getProfileAdmin($this->currentUser->id) : null,
            'setting'             => $this->dashboard->getSetting(),
            'organisasi_umum'     => $organisasiUmum,
            'organisasi_angkatan' => $organisasiAngkatan,
            'pengurus_umum'       => $pengurusUmum,
            'reuni_list'          => $reuniList,
            'forum_feed'          => $forumFeed,
            'stats'               => $stats,
            'direktori'           => $direktori,
            'is_admin'            => $isAdmin,
            'is_guru'             => $isGuru,
        ];

        // Jika user admin/guru, gunakan layout dashboard sesuai role
        if ($isAdmin) {
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('alumni/index', $data);
            $this->load->view('_templates/dashboard/_footer', $data);
        } elseif ($isGuru || ($this->ion_auth->logged_in() && ($this->ion_auth->in_group('kesiswaan') || $this->ion_auth->in_group('bk') || $this->ion_auth->in_group('bendahara')))) {
            $tp  = $this->dashboard->getTahunActive();
            $smt = $this->dashboard->getSemesterActive();
            $data['tp']         = $this->dashboard->getTahun();
            $data['tp_active']  = $tp;
            $data['smt']        = $this->dashboard->getSemester();
            $data['smt_active'] = $smt;
            $data['guru']       = $this->dashboard->getDataGuruByUserId($this->currentUser->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0);
            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('alumni/index', $data);
            $this->load->view('members/guru/templates/footer', $data);
        } else {
            // Tampilan portal mandiri publik alumni (juga aman untuk siswa/orangtua tanpa membocorkan sidebar admin)
            $this->load->view('alumni/portal_alumni', $data);
        }
    }

    // ==========================================
    // ENDPOINT AUTHENTIKASI NO HP -> OTP WA
    // ==========================================

    public function request_otp()
    {
        $noHp       = trim((string)$this->input->post('no_hp'));
        $nama       = trim((string)$this->input->post('nama'));
        $tahunLulus = trim((string)$this->input->post('tahun_lulus'));

        if (empty($noHp)) {
            $this->outputJson(['status' => false, 'message' => 'Masukkan nomor WhatsApp aktif Anda.']);
            return;
        }

        $res = $this->alumni->requestOtp($noHp, $nama, $tahunLulus);
        $this->outputJson([
            'status'     => true,
            'message'    => 'Kode OTP verifikasi berhasil dikirimkan ke nomor WhatsApp ' . $res['clean_phone'] . '.',
            'otp_debug'  => $res['otp_debug'], // untuk memudahkan bila server testing
            'clean_phone'=> $res['clean_phone']
        ]);
    }

    public function verify_otp()
    {
        $noHp       = trim((string)$this->input->post('no_hp'));
        $otpCode    = trim((string)$this->input->post('otp_code'));
        $nama       = trim((string)$this->input->post('nama'));
        $tahunLulus = trim((string)$this->input->post('tahun_lulus'));

        if (empty($noHp) || empty($otpCode)) {
            $this->outputJson(['status' => false, 'message' => 'Nomor HP dan kode OTP 6-digit wajib diisi.']);
            return;
        }

        $profil = $this->alumni->verifyOtp($noHp, $otpCode, $nama, $tahunLulus);
        if ($profil === 'BLOCKED') {
            $this->outputJson(['status' => false, 'message' => 'Akun alumni Anda saat ini ditangguhkan oleh Administrator. Silakan hubungi admin sekolah.']);
            return;
        }
        if (!$profil) {
            $this->outputJson(['status' => false, 'message' => 'Kode OTP salah atau telah kadaluarsa. Silakan minta kode baru.']);
            return;
        }

        // Set session login alumni
        $this->session->set_userdata('alumni_logged_in', $profil);

        $this->outputJson([
            'status'  => true,
            'message' => 'Selamat datang kembali, Kak ' . $profil->nama_lengkap . '! Anda berhasil masuk.',
            'alumni'  => $profil
        ]);
    }

    public function logout_alumni()
    {
        $this->session->unset_userdata('alumni_logged_in');
        redirect('alumni');
    }

    // ==========================================
    // ENDPOINT FEED FORUM KOMUNITAS
    // ==========================================

    public function post_forum()
    {
        $post = $this->input->post(null, true);
        if (empty($post['isi_konten'])) {
            $this->outputJson(['status' => false, 'message' => 'Isi postingan tidak boleh kosong.']);
            return;
        }

        // Tentukan identitas penulis
        $namaPenulis = 'Alumni Berdedikasi';
        $tahunAngkatan = 'Umum';
        $idAlumni = null;

        $alumniSession = $this->session->userdata('alumni_logged_in');
        if ($alumniSession) {
            $namaPenulis = $alumniSession->nama_lengkap;
            $tahunAngkatan = $alumniSession->tahun_lulus;
            $idAlumni = $alumniSession->id;
        } elseif ($this->currentUser) {
            $namaPenulis = $this->currentUser->first_name ?: $this->currentUser->username;
            $tahunAngkatan = 'Staf/Guru';
        } elseif (!empty($post['nama_tamu'])) {
            $namaPenulis = trim($post['nama_tamu']);
            $tahunAngkatan = !empty($post['angkatan_tamu']) ? trim($post['angkatan_tamu']) : 'Alumni';
        }

        $data = [
            'id_alumni'            => $idAlumni,
            'nama_penulis'         => $namaPenulis,
            'tahun_angkatan'       => $tahunAngkatan,
            'kategori'             => !empty($post['kategori']) ? $post['kategori'] : 'kabar_alumni',
            'judul'                => !empty($post['judul']) ? trim($post['judul']) : 'Kabar Silaturahmi',
            'isi_konten'           => trim($post['isi_konten']),
            'link_lampiran_gdrive' => !empty($post['link_lampiran_gdrive']) ? trim($post['link_lampiran_gdrive']) : null,
            'kontak_wa_peluang'    => !empty($post['kontak_wa_peluang']) ? trim($post['kontak_wa_peluang']) : null,
            'total_suka'           => 0,
        ];

        $id = $this->alumni->saveForumPost($data);
        $this->outputJson([
            'status'  => true,
            'message' => 'Postingan Anda berhasil dibagikan ke seluruh keluarga besar alumni!',
            'id'      => $id
        ]);
    }

    public function kirim_komentar()
    {
        $post = $this->input->post(null, true);
        if (empty($post['id_post']) || empty($post['isi_komentar'])) {
            $this->outputJson(['status' => false, 'message' => 'Komentar tidak boleh kosong.']);
            return;
        }

        $namaKomentator = 'Sahabat Alumni';
        $tahunAngkatan = 'Alumni';
        $idAlumni = null;

        $alumniSession = $this->session->userdata('alumni_logged_in');
        if ($alumniSession) {
            $namaKomentator = $alumniSession->nama_lengkap;
            $tahunAngkatan = $alumniSession->tahun_lulus;
            $idAlumni = $alumniSession->id;
        } elseif ($this->currentUser) {
            $namaKomentator = $this->currentUser->first_name ?: $this->currentUser->username;
            $tahunAngkatan = 'Staf/Guru';
        } elseif (!empty($post['nama_komentator'])) {
            $namaKomentator = trim($post['nama_komentator']);
        }

        $data = [
            'id_post'         => (int)$post['id_post'],
            'id_alumni'       => $idAlumni,
            'nama_komentator' => $namaKomentator,
            'tahun_angkatan'  => $tahunAngkatan,
            'isi_komentar'    => trim($post['isi_komentar']),
        ];

        $id = $this->alumni->saveKomentar($data);
        $this->outputJson([
            'status'  => true,
            'message' => 'Komentar berhasil dikirim.',
            'id'      => $id
        ]);
    }

    public function suka_post()
    {
        $idPost = (int)$this->input->post('id_post');
        $totalSuka = $this->alumni->likePost($idPost);
        $this->outputJson(['status' => true, 'total_suka' => $totalSuka]);
    }

    // ==========================================
    // ENDPOINT RSVP REUNI
    // ==========================================

    public function submit_rsvp()
    {
        $post = $this->input->post(null, true);
        if (empty($post['id_reuni']) || empty($post['nama_peserta']) || empty($post['no_hp'])) {
            $this->outputJson(['status' => false, 'message' => 'Nama dan nomor WhatsApp wajib diisi untuk konfirmasi kehadiran.']);
            return;
        }

        $data = [
            'id_reuni'         => (int)$post['id_reuni'],
            'nama_peserta'     => trim($post['nama_peserta']),
            'tahun_angkatan'   => !empty($post['tahun_angkatan']) ? trim($post['tahun_angkatan']) : 'Umum',
            'no_hp'            => trim($post['no_hp']),
            'status_kehadiran' => !empty($post['status_kehadiran']) ? $post['status_kehadiran'] : 'hadir',
            'jumlah_orang'     => !empty($post['jumlah_orang']) ? (int)$post['jumlah_orang'] : 1,
            'pesan_kesan'      => trim($post['pesan_kesan'] ?? ''),
        ];

        $id = $this->alumni->saveRsvp($data);
        $this->outputJson([
            'status'  => true,
            'message' => 'Konfirmasi kehadiran reuni Anda berhasil dicatat. Sampai jumpa di acara temu kangen!',
            'id'      => $id
        ]);
    }

    // ==========================================
    // ENDPOINT PENGELOLAAN PENGURUS (ADMIN/GURU)
    // ==========================================

    public function save_organisasi()
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }

        $post = $this->input->post(null, true);
        $data = [
            'level_organisasi' => $post['level_organisasi'],
            'tahun_angkatan'   => $post['tahun_angkatan'] ?? null,
            'nama_organisasi'  => trim($post['nama_organisasi']),
            'periode_bakti'    => trim($post['periode_bakti']),
            'visi_misi'        => trim($post['visi_misi'] ?? ''),
            'kontak_resmi'     => trim($post['kontak_resmi'] ?? ''),
            'is_aktif'         => 1,
        ];
        if (!empty($post['id'])) {
            $data['id'] = (int)$post['id'];
        }

        $id = $this->alumni->saveOrganisasi($data);
        $this->outputJson(['status' => true, 'message' => 'Data struktur kepengurusan berhasil disimpan.', 'id' => $id]);
    }

    public function save_pengurus()
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            $this->outputJson(['status' => false, 'message' => 'Akses ditolak.'], 403);
            return;
        }

        $post = $this->input->post(null, true);
        $data = [
            'id_organisasi' => (int)$post['id_organisasi'],
            'nama_pejabat'  => trim($post['nama_pejabat']),
            'jabatan'       => trim($post['jabatan']),
            'departemen'    => trim($post['departemen'] ?? 'Pengurus Harian'),
            'no_hp'         => trim($post['no_hp'] ?? ''),
            'urutan'        => !empty($post['urutan']) ? (int)$post['urutan'] : 1,
        ];
        if (!empty($post['id'])) {
            $data['id'] = (int)$post['id'];
        }

        $id = $this->alumni->savePengurus($data);
        $this->outputJson(['status' => true, 'message' => 'Pejabat pengurus berhasil disimpan.', 'id' => $id]);
    }

    private function outputJson($data, $code = 200)
    {
        $this->output->set_status_header($code)
                     ->set_content_type('application/json')
                     ->set_output(json_encode($data));
    }
}
