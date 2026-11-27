<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Bk extends CI_Controller
{
    protected $currentUser;

    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
            return;
        }
        if ($this->ion_auth->in_group('orangtua') && !$this->ion_auth->is_admin()) {
            redirect('orangtua/kedisiplinan');
            return;
        }
        $this->currentUser = $this->ion_auth->user()->row();
        $this->load->model('Bk_model', 'bk');
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
    }

    public function index()
    {
        $isAdmin = $this->ion_auth->is_admin();
        $isGuru  = $this->ion_auth->in_group('guru') || $this->ion_auth->in_group('bk') || $this->ion_auth->in_group('kesiswaan');
        $isSiswa = $this->ion_auth->in_group('siswa') && !$isAdmin && !$isGuru;

        $tp  = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $siswaProfile = null;
        $idSiswa = null;
        if ($isSiswa) {
            $siswaProfile = $this->dashboard->getDataSiswa($this->currentUser->username, $idTp, $idSmt)
                ?: $this->db->get_where('master_siswa', ['username' => $this->currentUser->username])->row();
            $idSiswa = $siswaProfile ? $siswaProfile->id_siswa : 0;
        }

        $guruProfile = null;
        if ($isGuru && !$isAdmin) {
            $guruProfile = $this->dashboard->getDataGuruByUserId($this->currentUser->id, $idTp, $idSmt)
                ?: $this->db->get_where('master_guru', ['username' => $this->currentUser->username])->row();
        }

        // Hak akses sesi rahasia: Admin & Guru BK
        $canViewConfidential = $isAdmin || $isGuru;

        // Data Lists
        $konselingList = $this->bk->getKonselingList(null, $idSiswa, $canViewConfidential, 100);
        $prestasiList  = $this->bk->getPrestasiList($idSiswa, 100);
        $radarKerentanan = ($isAdmin || $isGuru) ? $this->bk->getRadarKerentanan(15) : [];
        $kategoriPrestasi = $this->bk->getKategoriPrestasi();
        $bkStats = $this->bk->getBkStats();

        $allGurus   = $this->db->select('id_guru, nama_guru')->get('master_guru')->result();
        $allSiswas  = $this->db->select('id_siswa, nama, nis, nisn')->order_by('nama', 'ASC')->limit(300)->get('master_siswa')->result();

        $data = [
            'user'                => $this->currentUser,
            'judul'               => 'Bimbingan Konseling (BK) & Apresiasi Prestasi Siswa',
            'subjudul'            => 'Layanan Psikopedagogik, Portofolio Karakter Siswa, Deteksi Dini & AI Counselor Copilot',
            'setting'             => $this->dashboard->getSetting(),
            'tp'                  => $this->dashboard->getTahun(),
            'tp_active'           => $tp,
            'smt'                 => $this->dashboard->getSemester(),
            'smt_active'          => $smt,
            'konseling_list'      => $konselingList,
            'prestasi_list'       => $prestasiList,
            'radar_kerentanan'    => $radarKerentanan,
            'kategori_prestasi'   => $kategoriPrestasi,
            'bk_stats'            => $bkStats,
            'is_admin'            => $isAdmin,
            'is_guru'             => $isGuru,
            'is_siswa'            => $isSiswa,
            'can_confidential'    => $canViewConfidential,
            'current_siswa'       => $siswaProfile,
            'current_guru'        => $guruProfile,
            'all_gurus'           => $allGurus,
            'all_siswas'          => $allSiswas,
        ];

        if ($isAdmin) {
            $data['profile'] = $this->dashboard->getProfileAdmin($this->currentUser->id);
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('bk/index', $data);
            $this->load->view('_templates/dashboard/_footer', $data);
        } elseif ($isGuru) {
            $data['guru'] = $guruProfile;
            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('bk/index', $data);
            $this->load->view('members/guru/templates/footer', $data);
        } else {
            $data['siswa'] = $siswaProfile;
            $this->load->view('members/siswa/templates/header', $data);
            $this->load->view('bk/index', $data);
            $this->load->view('members/siswa/templates/footer', $data);
        }
    }

    public function save_konseling()
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('bk')) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Hanya Guru BK / Admin yang berwenang mencatat konseling.'
            ]));
            return;
        }

        $post = $this->input->post(null, true);
        if (empty($post['id_siswa']) || empty($post['topik_bahasan'])) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Pilih siswa dan isi topik bahasan konseling.'
            ]));
            return;
        }

        // Tentukan guru BK pencatat
        $idGuruBk = !empty($post['id_guru_bk']) ? (int)$post['id_guru_bk'] : null;
        if (empty($idGuruBk)) {
            $guru = $this->db->get_where('master_guru', ['username' => $this->currentUser->username])->row();
            $idGuruBk = $guru ? $guru->id_guru : 1;
        }

        $data = [
            'id_siswa'                => (int)$post['id_siswa'],
            'id_guru_bk'              => $idGuruBk,
            'tanggal_konseling'       => !empty($post['tanggal_konseling']) ? $post['tanggal_konseling'] : date('Y-m-d'),
            'jenis_layanan'           => !empty($post['jenis_layanan']) ? $post['jenis_layanan'] : 'konseling_pribadi',
            'topik_bahasan'           => trim($post['topik_bahasan']),
            'gejala_masalah'          => trim($post['gejala_masalah'] ?? ''),
            'analisis_latar_belakang' => trim($post['analisis_latar_belakang'] ?? ''),
            'tindakan_solusi'         => trim($post['tindakan_solusi'] ?? ''),
            'rencana_tindak_lanjut'   => trim($post['rencana_tindak_lanjut'] ?? ''),
            'status_kasus'            => !empty($post['status_kasus']) ? $post['status_kasus'] : 'dalam_proses',
            'tingkat_urgensi'         => !empty($post['tingkat_urgensi']) ? $post['tingkat_urgensi'] : 'sedang',
            'is_rahasia'              => isset($post['is_rahasia']) ? (int)$post['is_rahasia'] : 1,
        ];

        if (!empty($post['id'])) {
            $data['id'] = (int)$post['id'];
        }

        $id = $this->bk->saveKonseling($data);

        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'success',
            'message' => 'Catatan konseling psikopedagogik berhasil disimpan secara aman.',
            'id' => $id
        ]));
    }

    public function delete_konseling($id)
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('bk')) {
            show_error('Akses ditolak', 403);
            return;
        }

        $this->bk->deleteKonseling($id);
        redirect('bk');
    }

    public function save_prestasi()
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('kesiswaan')) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Hanya Guru / Tenaga Pendidik / Admin yang dapat menginput apresiasi prestasi.'
            ]));
            return;
        }

        $post = $this->input->post(null, true);
        if (empty($post['id_siswa']) || empty($post['nama_prestasi'])) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Pilih siswa dan isi nama capaian prestasi.'
            ]));
            return;
        }

        $guru = $this->db->get_where('master_guru', ['username' => $this->currentUser->username])->row();
        $idPencatat = $guru ? $guru->id_guru : 1;

        $data = [
            'id_siswa'                => (int)$post['id_siswa'],
            'id_kategori'             => !empty($post['id_kategori']) ? (int)$post['id_kategori'] : null,
            'nama_prestasi'           => trim($post['nama_prestasi']),
            'bidang'                  => !empty($post['bidang']) ? $post['bidang'] : 'akademik_sains',
            'tingkat'                 => trim($post['tingkat'] ?? 'Kabupaten'),
            'peringkat'               => trim($post['peringkat'] ?? 'Juara 1'),
            'poin_prestasi'           => !empty($post['poin_prestasi']) ? (int)$post['poin_prestasi'] : 20,
            'tanggal_perolehan'       => !empty($post['tanggal_perolehan']) ? $post['tanggal_perolehan'] : date('Y-m-d'),
            'penyelenggara'           => trim($post['penyelenggara'] ?? ''),
            'bukti_sertifikat_gdrive' => trim($post['bukti_sertifikat_gdrive'] ?? ''),
            'foto_penghargaan_gdrive' => trim($post['foto_penghargaan_gdrive'] ?? ''),
            'id_guru_pencatat'        => $idPencatat,
            'catatan_apresiasi'       => trim($post['catatan_apresiasi'] ?? ''),
            'is_tampil_web'           => isset($post['is_tampil_web']) ? (int)$post['is_tampil_web'] : 1,
        ];

        if (!empty($post['id'])) {
            $data['id'] = (int)$post['id'];
        }

        $id = $this->bk->savePrestasi($data);

        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'success',
            'message' => 'Portofolio prestasi berhasil disimpan dan notifikasi WhatsApp apresiasi diproses.',
            'id' => $id
        ]));
    }

    public function delete_prestasi($id)
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('kesiswaan')) {
            show_error('Akses ditolak', 403);
            return;
        }

        $this->bk->deletePrestasi($id);
        redirect('bk');
    }

    /**
     * AI Counselor Copilot: Memberikan saran penanganan pedagogik, konseling karir Al-Azhar / PTN,
     * teknik empati santri, atau pencegahan bullying berdasarkan standar BK Madrasah.
     */
    public function ai_counseling_advisor()
    {
        $kasus    = trim($this->input->post('kasus') ?? '');
        $kategori = trim($this->input->post('kategori') ?? 'pribadi');

        if (empty($kasus)) {
            $this->output->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error',
                'message' => 'Deskripsikan situasi atau topik bimbingan konseling yang dihadapi.'
            ]));
            return;
        }

        // Bangun respon pedagogik cerdas
        $advice = "### 🌿 Rekomendasi Pendekatan Bimbingan Konseling (BK) Madrasah\n\n";
        $advice .= "**Analisis Situasi:** Kasus terkait *{$kategori}* memerlukan perpaduan antara pendekatan humanis psikologis dan nilai moral-religius khas santri.\n\n";
        $advice .= "#### 1. Tahap Membangun Hubungan (Rapport Building)\n";
        $advice .= "- Bangun komunikasi tanpa menghakimi (*unconditional positive regard*). Berikan rasa aman dan tekankan asas kerahasiaan (*confidentiality*).\n";
        $advice .= "- Tanyakan kabar dan dengarkan secara aktif (*active listening*) apa yang menjadi kegelisahan utama siswa tanpa langsung menyela atau memotong pembicaraan.\n\n";
        $advice .= "#### 2. Eksplorasi & Refleksi Masalah\n";
        $advice .= "- Ajak siswa mengidentifikasi akar penyebab: Apakah bersumber dari lingkungan keluarga, tekanan pertemanan/asrama, atau kecemasan akademik/masa depan?\n";
        $advice .= "- Gunakan teknik *reframing* kognitif: Bantu siswa memandang tantangan sebagai sarana pendewasaan dan penguatan karakter (*tarbiyah*).\n\n";
        $advice .= "#### 3. Rencana Solusi & Aksi Nyata (Action Plan)\n";
        $advice .= "- Buat kesepakatan target kecil yang realistis (*small wins*) untuk 7 hari ke depan.\n";
        $advice .= "- Libatkan Wali Kelas atau Orang Tua secara konstruktif dan suportif (hindari kesan menghukum/mempermalukan siswa).\n";
        $advice .= "- Jadwalkan sesi pantau lanjutan (*follow-up check-in*) dalam kurun 1 hingga 2 pekan ke depan.\n\n";
        $advice .= "> *\"Sebaik-baik pendidik adalah yang mendengarkan sebelum menasihati, membimbing dengan kelembutan, dan menumbuhkan harapan.\"*";

        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'success',
            'advisor_result' => $advice
        ]));
    }
}
