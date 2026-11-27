<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Siswakarya extends CI_Controller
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
            redirect('orangtua');
            return;
        }
        $this->currentUser = $this->ion_auth->user()->row();
        $this->load->model('Siswakarya_model', 'siswakarya');
        $this->load->model('Dashboard_model', 'dashboard');
    }

    public function index()
    {
        $isAdmin = $this->ion_auth->is_admin();
        $isGuru  = $this->ion_auth->in_group('guru') || $this->ion_auth->in_group('kesiswaan') || $this->ion_auth->in_group('bk');
        $isSiswa = $this->ion_auth->in_group('siswa') && !$isAdmin && !$isGuru;

        $tp  = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        $idTp  = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;

        $siswaProfile = $isSiswa ? $this->dashboard->getDataSiswa($this->currentUser->username, $idTp, $idSmt) : null;
        if ($isSiswa && !$siswaProfile) {
            $siswaProfile = $this->db->get_where('master_siswa', ['username' => $this->currentUser->username])->row();
        }
        $idSiswa = $siswaProfile ? $siswaProfile->id_siswa : null;

        // Jika siswa, hanya lihat karya miliknya. Jika guru/admin, lihat semua untuk kurasi
        $proyekList = $this->siswakarya->getProyekList(($isSiswa && $idSiswa) ? $idSiswa : null);
        $allGurus   = $this->db->select('id_guru, nama_guru')->get('master_guru')->result();
        $allSiswas  = $this->db->select('id_siswa, nama, nis, nisn')->order_by('nama', 'ASC')->limit(300)->get('master_siswa')->result();

        $data = [
            'user'          => $this->currentUser,
            'judul'         => 'Studio Proyek Inovasi & Portofolio Siswa (PBL / P5-PPRA)',
            'subjudul'      => 'Wadah Karya Nyata, Riset Siswa, Problem-Based Learning, dan AI Student Mentor',
            'setting'       => $this->dashboard->getSetting(),
            'tp'            => $this->dashboard->getTahun(),
            'tp_active'     => $tp,
            'smt'           => $this->dashboard->getSemester(),
            'smt_active'    => $smt,
            'proyek_list'   => $proyekList,
            'is_admin'      => $isAdmin,
            'is_guru'       => $isGuru,
            'is_siswa'      => $isSiswa,
            'current_siswa' => $siswaProfile,
            'all_gurus'     => $allGurus,
            'all_siswas'    => $allSiswas,
        ];

        if ($isAdmin) {
            $data['profile'] = $this->dashboard->getProfileAdmin($this->currentUser->id);
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view('siswakarya/index', $data);
            $this->load->view('_templates/dashboard/_footer', $data);
        } elseif ($isGuru) {
            $data['guru'] = $this->dashboard->getDataGuruByUserId($this->currentUser->id, $idTp, $idSmt);
            $this->load->view('members/guru/templates/header', $data);
            $this->load->view('siswakarya/index', $data);
            $this->load->view('members/guru/templates/footer', $data);
        } else {
            $data['siswa'] = $siswaProfile;
            $this->load->view('members/siswa/templates/header', $data);
            $this->load->view('siswakarya/index', $data);
            $this->load->view('members/siswa/templates/footer', $data);
        }
    }

    public function save()
    {
        $post = $this->input->post(null, false);
        if (!empty($post['judul'])) {
            if ($this->ion_auth->in_group('siswa') && !$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
                $siswaProfile = $this->db->get_where('master_siswa', ['username' => $this->currentUser->username])->row();
                $post['id_siswa'] = $siswaProfile ? (int)$siswaProfile->id_siswa : 0;
            }
            $this->siswakarya->saveProyek($post);
            $this->session->set_flashdata('pesan', '<div class="alert alert-success">Proyek inovasi / portofolio siswa berhasil disimpan.</div>');
        }
        redirect('siswakarya');
    }

    public function delete($id)
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru') && !$this->ion_auth->in_group('kesiswaan')) {
            $siswaProfile = $this->db->get_where('master_siswa', ['username' => $this->currentUser->username])->row();
            $existing = $this->db->get_where('siswa_proyek_portofolio', ['id' => (int)$id])->row();
            if (!$existing || !$siswaProfile || (int)$existing->id_siswa !== (int)$siswaProfile->id_siswa) {
                show_error('Akses ditolak.', 403);
                return;
            }
        }
        $this->siswakarya->deleteProyek((int)$id);
        $this->session->set_flashdata('pesan', '<div class="alert alert-info">Proyek siswa berhasil dihapus.</div>');
        redirect('siswakarya');
    }

    /**
     * AI Student Mentor — Socratic & Problem-Based Learning Coach
     */
    public function ai_mentor()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['ok' => false, 'error' => 'Method not allowed'], 405);
            return;
        }

        $mode        = trim((string)$this->input->post('mode', true)); // ide_pbl, rumusan_solusi, refleksi_p5
        $topik       = trim((string)$this->input->post('topik', true));
        $tema        = trim((string)$this->input->post('tema', true));
        $mapel       = trim((string)$this->input->post('mapel', true));

        $sysPrompt = "Anda adalah AI Student Mentor & Coach PBL/P5-PPRA yang ramah, memotivasi, dan mendidik untuk santri/siswa madrasah dan sekolah di Indonesia.\n"
                   . "METODE BIMBINGAN:\n"
                   . "1. Gunakan pendekatan Socrates dan Problem-Based Learning: Ajari santri berpikir kritis, mengidentifikasi akar masalah di sekitar mereka, dan merancang solusi aplikatif.\n"
                   . "2. Integrasikan nilai akhlak Islami (Rahmatan Lil Alamin, peduli lingkungan, anti-mubazir, gotong royong).\n"
                   . "3. Gunakan bahasa yang mudah dipahami remaja/santri (hangat, inspiratif, jelas, dan memantik rasa ingin tahu).\n";

        $userPrompt = "";
        switch ($mode) {
            case 'ide_pbl':
                $userPrompt = "Saya santri/siswa yang ingin membuat proyek nyata bertema '{$tema}' untuk mata pelajaran {$mapel}.\n"
                            . "Kendala atau hal yang menarik minat saya: '{$topik}'.\n"
                            . "Berikan 3 ide proyek kreatif yang bisa saya kerjakan bersama kelompok, lengkap dengan:\n"
                            . "- Judul Proyek Keren\n- Masalah Nyata yang Ingin Diselesaikan\n- Bentuk Produk/Karya Akhir (Prototipe, Video Kampanye, Laporan Riset, atau Aplikasi Sederhana).";
                break;
            case 'rumusan_solusi':
                $userPrompt = "Proyek kami berjudul: '{$topik}'. Masalah yang kami temukan adalah: '{$tema}'.\n"
                            . "Bantu kami menyusun narasi 'Rencana Solusi dan Langkah-Langkah Inovasi' yang terstruktur (3-4 langkah praktis) agar kami mudah membagi tugas dalam kelompok.";
                break;
            case 'refleksi_p5':
            default:
                $userPrompt = "Bantu kami menulis draf 'Refleksi Diri & Nilai Karakter' dari proyek kami tentang: '{$topik}'.\n"
                            . "Jelaskan apa pelajaran berharga yang kami peroleh, bagaimana kami belajar bekerjasama dalam tim, dan nilai profil pelajar pancasila / rahmatan lil alamin yang kami amalkan.";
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
                'max_tokens'    => 1000,
            ]);
            if (!empty($res['content'])) {
                $resultText = trim($res['content']);
            }
        } catch (\Throwable $e) {
            $resultText = $this->generateFallbackStudent($mode, $topik, $tema);
        }

        if (empty($resultText)) {
            $resultText = $this->generateFallbackStudent($mode, $topik, $tema);
        }

        $this->outputJson([
            'ok'     => true,
            'mode'   => $mode,
            'result' => $resultText,
        ]);
    }

    private function generateFallbackStudent($mode, $topik, $tema)
    {
        if ($mode === 'ide_pbl') {
            return "Rekomendasi Ide Proyek Siswa Hebat:\n\n"
                 . "1. Judul: 'Eco-Santri: Inovasi Daur Ulang Sisa Organik Dapur Menjadi Pupuk Kompos Cair'\n"
                 . "   - Masalah: Sampah sisa sayuran asrama sering menumpuk dan menimbulkan bau.\n"
                 . "   - Produk: Botol pupuk kompos cair organik siap pakai untuk tanaman madrasah.\n\n"
                 . "2. Judul: 'Smart-Reminder Wudhu Hemat Air Berbasis Infografis & Sensor IoT'\n"
                 . "   - Masalah: Pemborosan air saat wudhu berjamaah.\n"
                 . "   - Produk: Kampanye video edukasi pendek dan poster interaktif di tempat wudhu.\n\n"
                 . "3. Judul: 'E-Kamus Mufradat Digital Tematik Karya Santri'\n"
                 . "   - Masalah: Hafalan kosakata santri baru sering terlupa tanpa pengelompokan yang seru.\n"
                 . "   - Produk: Buku saku digital interaktif berisi kosakata bergambar.";
        }
        return "Refleksi Pembelajaran Berharga:\nMelalui proyek {$topik}, kami belajar bahwa sebuah masalah besar di lingkungan sekitar bisa diselesaikan jika kami mau bergotong royong, saling mendengarkan pendapat rekan sekelompok, dan pantang menyerah saat uji coba pertama gagal. Pengalaman ini melatih kami berpikir kritis dan bersyukur atas nikmat ilmu pengetahuan yang bermanfaat bagi sesama.";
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
