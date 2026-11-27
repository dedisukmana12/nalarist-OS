<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Gurukarya extends CI_Controller
{
    protected $currentUser;

    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
            return;
        }
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('kesiswaan') && !$this->ion_auth->in_group('bk') && !$this->ion_auth->in_group('bendahara')) {
            redirect($this->ion_auth->in_group('orangtua') ? 'orangtua' : 'dashboard');
            return;
        }
        $this->currentUser = $this->ion_auth->user()->row();
        $this->load->model('Gurukarya_model', 'gurukarya');
        $this->load->model('Dashboard_model', 'dashboard');
    }

    private function findCurrentGuru()
    {
        $g = $this->db->get_where('master_guru', ['id_user' => $this->currentUser->id])->row();
        if (!$g && !empty($this->currentUser->username)) {
            $g = $this->db->get_where('master_guru', ['username' => $this->currentUser->username])->row();
        }
        if (!$g && !empty($this->currentUser->email)) {
            $g = $this->db->get_where('master_guru', ['email' => $this->currentUser->email])->row();
        }
        return $g;
    }

    public function index()
    {
        $isAdmin = $this->ion_auth->is_admin();
        $tp      = $this->dashboard->getTahunActive();
        $smt     = $this->dashboard->getSemesterActive();
        $guruProfile = $this->findCurrentGuru();
        $guruId = $guruProfile ? $guruProfile->id_guru : ($isAdmin ? null : 0);

        $karyaList = $this->gurukarya->getKaryaList($isAdmin ? null : $guruId);
        $allGurus  = $this->db->select('id_guru, nama_guru, nip')->get('master_guru')->result();

        $data = [
            'user'         => $this->currentUser,
            'judul'        => 'Studio Karya Tulis & Penelitian Guru',
            'subjudul'     => 'Penyusunan Modul Ajar, Laporan PTK, dan Publikasi Ilmiah Berbantuan AI Academic Coach',
            'setting'      => $this->dashboard->getSetting(),
            'tp'           => $this->dashboard->getTahun(),
            'tp_active'    => $tp,
            'smt'          => $this->dashboard->getSemester(),
            'smt_active'   => $smt,
            'karya_list'   => $karyaList,
            'is_admin'     => $isAdmin,
            'current_guru' => $guruProfile,
            'all_gurus'    => $allGurus,
        ];

        if ($isAdmin) {
            $data['profile'] = $this->dashboard->getProfileAdmin($this->currentUser->id);
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('gurukarya/index', $data);
            $this->load->view('_templates/dashboard/_footer', $data);
        } else {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($this->currentUser->id, $tp ? (int)$tp->id_tp : 0, $smt ? (int)$smt->id_smt : 0) ?: $guruProfile;
            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('gurukarya/index', $data);
            $this->load->view('members/guru/templates/footer', $data);
        }
    }

    public function save()
    {
        $post = $this->input->post(null, false); // allow rich HTML/markdown content
        if (!empty($post['judul'])) {
            if (!$this->ion_auth->is_admin()) {
                $guruProfile = $this->findCurrentGuru();
                $post['id_guru'] = $guruProfile ? (int)$guruProfile->id_guru : 0;
                if (!empty($post['id'])) {
                    $existing = $this->gurukarya->getKaryaById((int)$post['id']);
                    if ($existing && (int)$existing->id_guru !== (int)$post['id_guru']) {
                        show_error('Anda tidak berhak mengubah karya guru lain.', 403);
                        return;
                    }
                }
            }
            $this->gurukarya->saveKarya($post);
            $this->session->set_flashdata('pesan', '<div class="alert alert-success">Karya tulis / modul ajar berhasil disimpan.</div>');
        }
        redirect('gurukarya');
    }

    public function delete($id)
    {
        $existing = $this->gurukarya->getKaryaById((int)$id);
        if (!$this->ion_auth->is_admin()) {
            $guruProfile = $this->findCurrentGuru();
            if (!$existing || !$guruProfile || (int)$existing->id_guru !== (int)$guruProfile->id_guru) {
                show_error('Akses ditolak.', 403);
                return;
            }
        }
        $this->gurukarya->deleteKarya((int)$id);
        $this->session->set_flashdata('pesan', '<div class="alert alert-info">Karya tulis berhasil dihapus.</div>');
        redirect('gurukarya');
    }

    /**
     * AI Copilot Engine — Academic Research & Writing Assistant
     */
    public function ai_assist()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['ok' => false, 'error' => 'Method not allowed'], 405);
            return;
        }

        $task        = trim((string)$this->input->post('task', true)); // ptk_idea, latar_belakang, modul_ajar, sitasi_apa
        $topik       = trim((string)$this->input->post('topik', true));
        $bidangStudi = trim((string)$this->input->post('bidang_studi', true));
        $targetKelas = trim((string)$this->input->post('target_kelas', true));
        $catatan     = trim((string)$this->input->post('catatan', true));

        $sysPrompt = "Anda adalah AI Senior Academic Research Advisor dan Konsultan Penulisan Ilmiah Guru untuk madrasah/sekolah di Indonesia.\n"
                   . "ATURAN UTAMA PENULISAN:\n"
                   . "1. Gunakan Bahasa Indonesia baku, bernas, berstruktur ilmiah (IMRAD / standar PTK Kemdikbudristek & Kemenag).\n"
                   . "2. Integrasikan prinsip Kurikulum Merdeka (Pembelajaran Berdiferensiasi, Profil Pelajar Pancasila & Rahmatan Lil Alamin).\n"
                   . "3. Jangan hanya menjawab secara abstrak; berikan draf teks nyata yang kaya substansi, terstruktur jelas, dan siap diadopsi guru ke dokumen karyanya.\n";

        $userPrompt = "";
        switch ($task) {
            case 'ptk_idea':
                $userPrompt = "Guru mata pelajaran {$bidangStudi} di {$targetKelas} menghadapi kendala: '{$topik}'.\n"
                            . "Berikan 3 rekomendasi judul Penelitian Tindakan Kelas (PTK) inovatif lengkap dengan:\n"
                            . "- Rumusan Masalah Utama\n- Model/Metode Pembelajaran yang disarankan (misal: PBL, PjBL, Flipped Classroom, Talking Stick)\n- Indikator Ketercapaian Keberhasilan Tindakan.";
                break;
            case 'latar_belakang':
                $userPrompt = "Tuliskan naskah draf 'Latar Belakang Masalah' (sekitar 3-4 paragraf runtut) untuk karya/penelitian berjudul: '{$topik}' pada bidang {$bidangStudi} {$targetKelas}.\n"
                            . "Susun dengan alur deduktif: Kondisi Ideal (Harapan kurikulum) -> Fakta Empiris di Kelas -> Urgensi Solusi Tindakan.";
                break;
            case 'modul_ajar':
                $userPrompt = "Susunkan kerangka komprehensif Modul Ajar berdiferensiasi untuk materi: '{$topik}' ({$bidangStudi} - {$targetKelas}).\n"
                            . "Format:\n1. Tujuan Pembelajaran\n2. Pertanyaan Pemantik\n3. Rencana Kegiatan Pembelajaran (Pendahuluan, Inti Diferensiasi Konten/Proses, Penutup)\n4. Asesmen Formatif & Sumatif\n5. Lembar Refleksi Santri/Siswa.";
                break;
            case 'sitasi_apa':
            default:
                $userPrompt = "Buatkan rekomendasi 5 rujukan literatur akademik / teori ahli pendidikan terpercaya yang relevan dengan topik '{$topik}' dalam format standar APA 7th Edition beserta ulasan sintesis singkatnya.";
                break;
        }

        $resultText = "";
        try {
            $this->load->library('MantaAiClient', null, 'manta_ai');
            $messages = [
                ['role' => 'user', 'content' => $userPrompt]
            ];
            $res = $this->manta_ai->chatCompletion($messages, [
                'system_prompt' => $sysPrompt,
                'temperature'   => 0.7,
                'max_tokens'    => 1200,
            ]);
            if (!empty($res['content'])) {
                $resultText = trim($res['content']);
            }
        } catch (\Throwable $e) {
            $resultText = $this->generateFallbackAcademic($task, $topik, $bidangStudi, $targetKelas);
        }

        if (empty($resultText)) {
            $resultText = $this->generateFallbackAcademic($task, $topik, $bidangStudi, $targetKelas);
        }

        $this->outputJson([
            'ok'     => true,
            'task'   => $task,
            'result' => $resultText,
        ]);
    }

    private function generateFallbackAcademic($task, $topik, $bidang, $kelas)
    {
        if ($task === 'ptk_idea') {
            return "Rekomendasi Judul PTK:\n"
                 . "1. Penerapan Model Problem-Based Learning (PBL) Berbantuan Media Digital untuk Meningkatkan Pemahaman Konsep {$topik} pada Santri {$kelas}.\n"
                 . "2. Peningkatan Partisipasi Aktif dan Hasil Belajar {$bidang} Materi {$topik} Melalui Metode Kolaboratif Berdiferensiasi di {$kelas}.\n"
                 . "3. Efektivitas Media Interaktif Terintegrasi Nilai Qurani dalam Mengatasi Kesulitan Belajar {$topik} Santri {$kelas}.";
        }
        if ($task === 'latar_belakang') {
            return "Pendidikan pada era transformasi digital menuntut peserta didik tidak hanya menguasai materi secara teoritis, tetapi juga memiliki kemampuan bernalar kritis dan memecahkan masalah kontekstual. Berdasarkan capaian pembelajaran {$bidang}, pemahaman mendalam terhadap materi {$topik} menjadi fondasi penting bagi keberhasilan belajar santri di tingkat {$kelas}.\n\nNamun, berdasarkan observasi proses pembelajaran di kelas, masih ditemukan kesenjangan antara target kurikulum dan realitas empiris. Sebagian santri mengalami kesulitan dalam menginternalisasi konsep {$topik}, yang berdampak pada rendahnya ketuntasan belajar dan partisipasi aktif dalam diskusi kelas.\n\nMenyikapi tantangan tersebut, diperlukan inovasi pembelajaran terstruktur yang adaptif terhadap karakteristik santri. Penerapan strategi pembelajaran kontekstual dan berdiferensiasi diharapkan mampu menciptakan suasana belajar yang bermakna dan memotivasi santri menguasai kompetensi secara optimal.";
        }
        return "Kerangka Modul Ajar: {$topik} ({$bidang})\n1. Tujuan Pembelajaran: Peserta didik mampu menganalisis dan menerapkan konsep {$topik} dengan penuh tanggung jawab dan nalar kritis.\n2. Pertanyaan Pemantik: Bagaimana konsep {$topik} mempengaruhi kehidupan sehari-hari kita?\n3. Kegiatan Inti: Eksplorasi materi secara mandiri, diskusi kelompok pemecahan masalah nyata, dan presentasi hasil kerja kelompok.\n4. Asesmen: Observasi unjuk kerja dan tes pemahaman formatif.";
    }

    private function outputJson($data, $code = 200)
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->_display();
        exit;
    }
}
