<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Webprofile extends CI_Controller
{
    protected $currentUser;

    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
        }
        if (!$this->ion_auth->is_admin()) {
            show_error('Hanya Administrator yang memiliki akses ke modul ini.', 403, 'Akses Ditolak');
        }
        $this->currentUser = $this->ion_auth->user()->row();
        $this->load->model('Webprofile_model', 'webprofile');
        $this->load->model('Dashboard_model', 'dashboard');
    }

    public function index()
    {
        $tab = $this->input->get('tab') ?: 'general';
        $validTabs = ['general', 'sections', 'posts', 'seo', 'ai_tools'];
        if (!in_array($tab, $validTabs, true)) {
            $tab = 'general';
        }

        $config   = $this->webprofile->getConfig();
        $sections = $this->webprofile->getSections(false);
        $posts    = $this->webprofile->getPosts(30, false);
        $context  = $this->webprofile->getInternalSchoolContext();

        $data = [
            'user'         => $this->currentUser,
            'judul'        => 'Website Profil Sekolah & AI Copilot CMS',
            'subjudul'     => 'Kelola Tampilan Publik, Block Unggulan Khas, SEO Google, dan Narasi Berbasis Data Internal',
            'profile'      => $this->dashboard->getProfileAdmin($this->currentUser->id),
            'setting'      => $this->dashboard->getSetting(),
            'tab'          => $tab,
            'cfg'          => $config,
            'sections'     => $sections,
            'posts'        => $posts,
            'school_ctx'   => $context,
        ];

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('webprofile/index', $data);
        $this->load->view('_templates/dashboard/_footer', $data);
    }

    public function save_config()
    {
        $post = $this->input->post(null, true);
        if ($post) {
            $this->webprofile->saveConfig($post);
            $this->session->set_flashdata('pesan', '<div class="alert alert-success">Pengaturan Website Profil Sekolah berhasil disimpan.</div>');
        }
        redirect('webprofile?tab=' . ($this->input->post('current_tab') ?: 'general'));
    }

    public function save_section()
    {
        $post = $this->input->post(null, true);
        if (!empty($post['title'])) {
            $this->webprofile->saveSection($post);
            $this->session->set_flashdata('pesan', '<div class="alert alert-success">Seksi/Blok Unggulan berhasil diperbarui.</div>');
        }
        redirect('webprofile?tab=sections');
    }

    public function delete_section($id)
    {
        $this->webprofile->deleteSection((int)$id);
        $this->session->set_flashdata('pesan', '<div class="alert alert-info">Seksi/Blok berhasil dihapus.</div>');
        redirect('webprofile?tab=sections');
    }

    public function save_section_item()
    {
        $post = $this->input->post(null, true);
        if (!empty($post['title']) && !empty($post['section_id'])) {
            $this->webprofile->saveSectionItem($post);
            $this->session->set_flashdata('pesan', '<div class="alert alert-success">Item program/konten berhasil disimpan.</div>');
        }
        redirect('webprofile?tab=sections');
    }

    public function delete_section_item($id)
    {
        $this->webprofile->deleteSectionItem((int)$id);
        $this->session->set_flashdata('pesan', '<div class="alert alert-info">Item konten berhasil dihapus.</div>');
        redirect('webprofile?tab=sections');
    }

    public function save_post()
    {
        $post = $this->input->post(null, false); // allow safe rich HTML for post body
        if (!empty($post['title'])) {
            $this->webprofile->savePost($post);
            $this->session->set_flashdata('pesan', '<div class="alert alert-success">Artikel / Berita berhasil diterbitkan.</div>');
        }
        redirect('webprofile?tab=posts');
    }

    public function delete_post($id)
    {
        $this->webprofile->deletePost((int)$id);
        $this->session->set_flashdata('pesan', '<div class="alert alert-info">Artikel / Berita berhasil dihapus.</div>');
        redirect('webprofile?tab=posts');
    }

    /**
     * AI Copilot Engine — Context-Injected Pure Narrative Generator
     */
    public function generate_ai_content()
    {
        if ($this->input->method() !== 'post') {
            $this->outputJson(['status' => false, 'message' => 'Method not allowed'], 405);
            return;
        }

        $type   = trim((string)$this->input->post('type', true));
        $prompt = trim((string)$this->input->post('prompt', true));
        $ctx    = $this->webprofile->getInternalSchoolContext();

        $systemInstruction = "Anda adalah AI Copilot Senior Humas dan Publikasi untuk {$ctx['nama_sekolah']} (Jenjang: {$ctx['jenjang']}, {$ctx['satuan_pend']}).\n"
            . "DATA INTERNAL RESMI MADRASAH SAAT INI:\n"
            . "- Nama Lembaga: {$ctx['nama_sekolah']}\n"
            . "- Kepala Madrasah/Sekolah: {$ctx['kepala_sekolah']}\n"
            . "- Lokasi: {$ctx['alamat']}, {$ctx['kota']}, {$ctx['provinsi']}\n"
            . "- Total Peserta Didik: {$ctx['total_siswa']} siswa aktif\n"
            . "- Total Tenaga Pendidik & Staf: {$ctx['total_guru']} guru\n"
            . "- Ruang/Rombel: {$ctx['total_kelas']} kelas\n"
            . "- Ekstrakurikuler: {$ctx['ekstrakurikuler']}\n"
            . "- Program Unggulan Khas: {$ctx['program_khas']}\n\n"
            . "ATURAN PENULISAN:\n"
            . "1. Selalu gunakan fakta data internal di atas. Jangan mengarang nama kepala sekolah atau program di luar data.\n"
            . "2. Gunakan gaya bahasa Indonesia baku, santun, inspiratif, edukatif, dan ramah SEO Google.\n"
            . "3. Output harus bersih dan siap pakai (tanpa tanda kutip berlebih atau pembuka percakapan AI seperti 'Tentu, ini hasilnya...'). Langsung ke naskah konten.\n";

        $userPrompt = "";
        switch ($type) {
            case 'sambutan_kepsek':
                $userPrompt = "Tuliskan sambutan resmi Kepala Madrasah ({$ctx['kepala_sekolah']}) untuk halaman utama website sekolah. Sambut calon wali santri dan siswa baru. Tekankan komitmen mutu, perpaduan kurikulum, dan kesiapan era digital. Panjang 2-3 paragraf inspiratif.";
                break;
            case 'hero_headline':
                $userPrompt = "Buatkan 3 opsi pasangan Hero Headline (maks 10 kata) dan Sub-headline (maks 25 kata) yang memikat, persuasif untuk pendaftaran PPDB, dan ramah SEO.";
                break;
            case 'program_unggulan':
                $topic = $prompt ?: 'Program Unggulan Madrasah';
                $userPrompt = "Buatkan narasi deskripsi program unggulan mengenai: '{$topic}'. Jelaskan tujuan, manfaat bagi masa depan siswa, dan keunikan program ini di {$ctx['nama_sekolah']}. Sekitar 100-150 kata.";
                break;
            case 'seo_meta':
                $topic = $prompt ?: $ctx['nama_sekolah'];
                $userPrompt = "Buatkan optimasi SEO untuk halaman/konten tentang: '{$topic}'. Format output:\n- SEO Title (maks 60 karakter)\n- Meta Description (maks 155 karakter persuasif)\n- 5-8 Focus Keywords (pisahkan dengan koma)";
                break;
            case 'artikel_berita':
            default:
                $userPrompt = "Tuliskan artikel berita/liputan kegiatan yang menarik dan informatif berdasarkan catatan berikut: '{$prompt}'. Buatkan judul yang eye-catching, lead berita (5W+1H), dan penutup yang mencerminkan semangat belajar di {$ctx['nama_sekolah']}.";
                break;
        }

        // Try calling internal MantaAiClient / Saas AI
        $resultText = "";
        try {
            $this->load->library('MantaAiClient', null, 'manta_ai');
            $messages = [
                ['role' => 'user', 'content' => $userPrompt]
            ];
            $res = $this->manta_ai->chatCompletion($messages, [
                'system_prompt' => $systemInstruction,
                'temperature'   => 0.7,
                'max_tokens'    => 1000,
            ]);
            if (!empty($res['content'])) {
                $resultText = trim($res['content']);
            }
        } catch (\Throwable $e) {
            // Fallback graceful deterministic narrative if external API quota offline
            $resultText = $this->generateFallbackNarrative($type, $ctx, $prompt);
        }

        if (empty($resultText)) {
            $resultText = $this->generateFallbackNarrative($type, $ctx, $prompt);
        }

        $this->outputJson([
            'status' => true,
            'type'   => $type,
            'result' => $resultText,
            'school' => $ctx['nama_sekolah'],
        ]);
    }

    private function generateFallbackNarrative($type, $ctx, $prompt)
    {
        if ($type === 'sambutan_kepsek') {
            return "Assalamu’alaikum Warahmatullahi Wabarakatuh.\n\nSelamat datang di portal resmi {$ctx['nama_sekolah']}. Kami meyakini bahwa pendidikan adalah investasi peradaban. Di {$ctx['nama_sekolah']}, kami memadukan keunggulan akademik, sains modern, dan penguatan nilai-nilai luhur budi pekerti Islam. Didukung oleh {$ctx['total_guru']} tenaga pendidik berdedikasi serta ekosistem belajar yang adaptif dan inklusif, kami berkomitmen mendampingi {$ctx['total_siswa']} peserta didik kami meraih potensi terbaiknya dan siap bersaing di kancah nasional maupun global.\n\nWassalamu’alaikum Warahmatullahi Wabarakatuh.\n\n{$ctx['kepala_sekolah']}\nKepala {$ctx['satuan_pend']} {$ctx['nama_sekolah']}";
        }
        if ($type === 'seo_meta') {
            return "SEO Title: {$ctx['nama_sekolah']} — Madrasah Aliyah Unggulan & Berprestasi\nMeta Description: Portal resmi {$ctx['nama_sekolah']}. Informasi akademik, pendaftaran PPDB online, program unggulan tahfidz, sains digital, dan bimbingan studi internasional.\nFocus Keywords: {$ctx['nama_sekolah']}, PPDB {$ctx['nama_sekolah']}, madrasah aliyah terbaik {$ctx['kota']}, sekolah islam unggulan {$ctx['provinsi']}";
        }
        if ($type === 'hero_headline') {
            return "Headline: Wujudkan Generasi Unggul Berkarakter Qurani Bersama {$ctx['nama_sekolah']}\nSubheadline: Pendidikan terpadu kurikulum nasional, penguatan literasi sains digital, dan pembinaan akhlak mulia.";
        }
        return "Alhamdulillah, {$ctx['nama_sekolah']} terus berkomitmen mengukir prestasi dan memperkuat kualitas pendidikan. Melalui kegiatan {$prompt}, seluruh santri dan tenaga pendidik berkolaborasi menciptakan atmosfer belajar yang inspiratif demi terwujudnya visi madrasah berdaya saing global.";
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
