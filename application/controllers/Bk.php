<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Bk extends CI_Controller
{
    protected $currentUser;
    protected $bkAccess;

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
        $this->load->library('Bk_authorization', null, 'bk_auth');
        $this->load->model('Bk_audit_model', 'bk_audit');
        $this->bkAccess = $this->bk_auth->forUser($this->currentUser);
        if (!$this->bkAccess['can_access']) {
            show_error('Akses Bimbingan Konseling ditolak.', 403, 'Forbidden');
            return;
        }
    }

    public function index()
    {
        $isAdmin = $this->ion_auth->is_admin();
        $isGuru  = $this->ion_auth->in_group('guru') || $this->ion_auth->in_group('bk') || $this->ion_auth->in_group('kesiswaan') || $this->bkAccess['is_leadership'] || $this->bkAccess['is_guru_bk'];
        $isSiswa = false;
        $canViewConfidential = $this->bkAccess['can_read_confidential'];
        $canWrite = $this->bkAccess['can_write'];

        $tp  = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $siswaProfile = null;
        $idSiswa = null;

        $guruProfile = null;
        if ($isGuru && !$isAdmin) {
            $guruProfile = $this->dashboard->getDataGuruByUserId($this->currentUser->id, $idTp, $idSmt)
                ?: $this->db->get_where('master_guru', ['username' => $this->currentUser->username])->row();
        }

        // Hak akses sesi rahasia mengikuti kebijakan bersama BK.
        $konselingList = $this->bk->getKonselingList(null, $idSiswa, $canViewConfidential, 100);
        $prestasiList  = $this->bk->getPrestasiList($idSiswa, 100);
        $radarKerentanan = $canViewConfidential ? $this->bk->getRadarKerentanan(15) : [];
        $kategoriPrestasi = $this->bk->getKategoriPrestasi();
        $bkStats = $this->bk->getBkStatsForApi($canViewConfidential);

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
            'can_write'           => $canWrite,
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
        if ($this->input->method() !== 'post') {
            $this->output->set_status_header(405)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Gunakan metode POST.'
            ]));
            return;
        }
        if (!$this->bkAccess['can_write']) {
            $this->bk_audit->record('write_denied', null, 'legacy', [
                'reason_code' => 'BK_WRITE_FORBIDDEN', 'http_status' => 403,
                'route' => 'bk/save_konseling', 'method' => 'POST', 'jabatan_id' => $this->bkAccess['jabatan_id'],
            ]);
            $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Hanya Guru BK / Admin yang berwenang mencatat konseling.'
            ]));
            return;
        }

        $post = $this->input->post(null, true);
        $idSiswa = (int)($post['id_siswa'] ?? 0);
        $topik = trim((string)($post['topik_bahasan'] ?? ''));
        if ($idSiswa <= 0 || $this->db->where('id_siswa', $idSiswa)->count_all_results('master_siswa') === 0) {
            $this->output->set_status_header(422)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Siswa tidak ditemukan pada tenant ini.'
            ]));
            return;
        }
        if (mb_strlen($topik) < 3 || mb_strlen($topik) > 255) {
            $this->output->set_status_header(422)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Topik bahasan harus berisi 3-255 karakter.'
            ]));
            return;
        }

        $tp = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $guru = null;
        if ($this->bkAccess['is_admin']) {
            $idGuruBk = (int)($post['id_guru_bk'] ?? 0);
            if ($idGuruBk > 0) {
                $guru = $this->db->where('id_guru', $idGuruBk)->get('master_guru')->row();
                if (!$guru) {
                    $this->output->set_status_header(422)->set_content_type('application/json')->set_output(json_encode([
                        'status' => 'error', 'message' => 'Guru BK tidak ditemukan pada tenant ini.'
                    ]));
                    return;
                }
            }
        } else {
            $guru = $this->dashboard->getDataGuruByUserId((int)$this->currentUser->id, $tp ? (int)$tp->id_tp : 1, $smt ? (int)$smt->id_smt : 1)
                ?: $this->db->where('username', $this->currentUser->username)->get('master_guru')->row();
            if (!$guru) {
                $this->output->set_status_header(422)->set_content_type('application/json')->set_output(json_encode([
                    'status' => 'error', 'message' => 'Profil Guru BK belum terhubung dengan akun ini.'
                ]));
                return;
            }
        }

        $jenisLayanan = (string)($post['jenis_layanan'] ?? 'konseling_pribadi');
        $statusKasus = (string)($post['status_kasus'] ?? 'dalam_proses');
        $urgensi = (string)($post['tingkat_urgensi'] ?? 'sedang');
        $isRahasia = filter_var($post['is_rahasia'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if (!in_array($jenisLayanan, ['bimbingan_karir_kuliah', 'konseling_pribadi', 'bimbingan_belajar', 'konseling_sosial', 'penjuruan_timteng_ptn', 'pemanggilan_ortu'], true)
            || !in_array($statusKasus, ['dalam_proses', 'tuntas_selesai', 'alih_tangan_ahli', 'pantau_lanjutan'], true)
            || !in_array($urgensi, ['rendah', 'sedang', 'tinggi_kritis'], true)
            || $isRahasia === null) {
            $this->output->set_status_header(422)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Data catatan konseling tidak valid.'
            ]));
            return;
        }

        $data = [
            'id_siswa'                => $idSiswa,
            'id_guru_bk'              => $guru ? (int)$guru->id_guru : 0,
            'tanggal_konseling'       => !empty($post['tanggal_konseling']) ? (string)$post['tanggal_konseling'] : date('Y-m-d'),
            'jenis_layanan'           => $jenisLayanan,
            'topik_bahasan'           => $topik,
            'gejala_masalah'          => trim((string)($post['gejala_masalah'] ?? '')),
            'analisis_latar_belakang' => trim((string)($post['analisis_latar_belakang'] ?? '')),
            'tindakan_solusi'         => trim((string)($post['tindakan_solusi'] ?? '')),
            'rencana_tindak_lanjut'   => trim((string)($post['rencana_tindak_lanjut'] ?? '')),
            'status_kasus'            => $statusKasus,
            'tingkat_urgensi'         => $urgensi,
            'is_rahasia'              => $isRahasia ? 1 : 0,
        ];
        $id = (int)($post['id'] ?? 0);
        $this->db->trans_begin();
        $existing = $id > 0 ? $this->bk->lockKonselingById($id) : null;
        if ($id > 0 && !$existing) {
            $this->db->trans_rollback();
            $this->output->set_status_header(404)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Catatan konseling tidak ditemukan.'
            ]));
            return;
        }
        if ($id > 0) $data['id'] = $id;
        $changedFields = [];
        if ($existing) {
            foreach ($data as $field => $value) {
                if ((string)($existing->$field ?? '') !== (string)$value) $changedFields[] = $field;
            }
        } else {
            $changedFields = array_keys($data);
        }

        $id = (int)$this->bk->saveKonseling($data);
        $auditId = $id > 0 ? $this->bk_audit->record($existing ? 'update' : 'create', $id, 'legacy', [
            'route' => 'bk/save_konseling', 'method' => 'POST', 'jabatan_id' => $this->bkAccess['jabatan_id'],
        ], [
            'changed_fields' => $changedFields,
            'from_status' => $existing->status_kasus ?? null,
            'to_status' => $statusKasus,
            'is_confidential' => $isRahasia,
        ]) : 0;
        if ($id <= 0 || $auditId <= 0) {
            $this->db->trans_rollback();
            $this->output->set_status_header(500)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Catatan gagal disimpan atau audit tidak tersedia.'
            ]));
            return;
        }
        $this->db->trans_commit();

        $this->output->set_content_type('application/json')->set_output(json_encode([
            'status' => 'success',
            'message' => 'Catatan konseling psikopedagogik berhasil disimpan secara aman.',
            'id' => $id,
            'audit_id' => $auditId,
        ]));
    }

    public function delete_konseling($id)
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_status_header(405)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Penghapusan catatan wajib menggunakan POST.'
            ]));
            return;
        }
        if (!$this->bkAccess['can_delete']) {
            $this->bk_audit->record('delete_denied', (int)$id > 0 ? (int)$id : null, 'legacy', [
                'reason_code' => 'BK_DELETE_FORBIDDEN', 'http_status' => 403,
                'route' => 'bk/delete_konseling', 'method' => 'POST', 'jabatan_id' => $this->bkAccess['jabatan_id'],
            ]);
            $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Anda tidak berwenang menghapus catatan konseling.'
            ]));
            return;
        }

        $id = (int)$id;
        $this->db->trans_begin();
        $row = $id > 0 ? $this->bk->lockKonselingById($id) : null;
        if (!$row) {
            $this->db->trans_rollback();
            $this->output->set_status_header(404)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Catatan konseling tidak ditemukan.'
            ]));
            return;
        }

        $deleted = (bool)$this->bk->deleteKonseling($id);
        $auditId = $deleted ? $this->bk_audit->record('delete', $id, 'legacy', [
            'route' => 'bk/delete_konseling', 'method' => 'POST', 'jabatan_id' => $this->bkAccess['jabatan_id'],
        ], [
            'was_confidential' => (bool)$row->is_rahasia,
        ]) : 0;
        if (!$deleted || $auditId <= 0) {
            $this->db->trans_rollback();
            $this->output->set_status_header(500)->set_content_type('application/json')->set_output(json_encode([
                'status' => 'error', 'message' => 'Catatan gagal dihapus atau audit tidak tersedia.'
            ]));
            return;
        }
        $this->db->trans_commit();
        $this->session->set_flashdata('message', 'Catatan konseling berhasil dihapus.');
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
