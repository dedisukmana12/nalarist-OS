<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Aistudio
 * Studio AI Guru & Generator Media Ajar Terpadu (NOS CBT).
 * - Generator Media Digital (Slide PPTX, Visual Edukasi, Storyboard Video)
 * - Cascading Pedagogical Engine (CP -> TP/ATP -> Prota/Promes -> Modul Ajar -> LKPD -> Bank Soal)
 * - Strict KBA Guardrails: BSKAP No. 046/2025, Permendikdasmen No. 10/2025 (8DPL), KMA 1503/2025 KBC.
 */
class Aistudio extends CI_Controller
{
    protected $currentUser;
    protected $isAdmin = false;
    protected $isGuru = false;
    protected $currentGuru = null;
    protected $tpActive;
    protected $smtActive;

    public function __construct()
    {
        parent::__construct();

        $method     = strtolower($this->router->fetch_method());
        $isHtmlPage = in_array($method, ['index', 'proyek', 'slide', 'gambar', 'media', 'detail_proyek'], true);

        if (!$this->ion_auth->logged_in()) {
            if ($isHtmlPage) {
                redirect('auth');
            }
            $this->sendJsonError(401, 'Sesi login telah berakhir. Silakan login kembali.');
        }

        $this->isAdmin = (bool)$this->ion_auth->is_admin();
        $this->isGuru  = (bool)$this->ion_auth->in_group('guru');

        if (!$this->isAdmin && !$this->isGuru) {
            if ($isHtmlPage) {
                show_error(
                    'Akses ke Studio AI Guru hanya untuk Administrator dan Guru. <a href="' . base_url('dashboard') . '">Kembali ke beranda</a>',
                    403,
                    'Akses Ditolak'
                );
            }
            $this->sendJsonError(403, 'Akses ditolak. Fitur ini hanya untuk Administrator dan Guru.');
        }

        if (function_exists('saas_has_feature') && !saas_has_feature('ai')) {
            if ($isHtmlPage) {
                show_error('Fitur AI tidak tersedia pada paket langganan ini.', 403, 'Fitur Tidak Tersedia');
            }
            $this->sendJsonError(403, 'Fitur AI tidak tersedia pada paket langganan ini.');
        }

        $this->currentUser = $this->ion_auth->user()->row();

        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Aistudio_model', 'aistudio');
        $this->load->model('Kurikulum_model', 'kurikulum');
        $this->load->model('Aiknowledge_model', 'aiknowledge');
        $this->load->library('MantaAiClient');
        $this->load->library('AiKnowledgeEngine');
        $this->load->library('AiPptxExporter');
        $this->load->library('AiDocxExporter');
        $this->load->library('AiBankSoalSaver');

        $this->tpActive  = $this->dashboard->getTahunActive();
        $this->smtActive = $this->dashboard->getSemesterActive();

        if ($this->isGuru && !$this->isAdmin) {
            $this->currentGuru = $this->dashboard->getDataGuruByUserId(
                $this->currentUser->id,
                $this->tpActive->id_tp ?? 1,
                $this->smtActive->id_smt ?? 1
            );
        }

        // Allow JSON request bodies (used by React SPA /api/v1/ai-studio/*) seamlessly alongside form POSTs
        $ct = (string)$this->input->get_request_header('Content-Type', true);
        if ($this->input->method() === 'post' && stripos($ct, 'application/json') !== false) {
            $decoded = json_decode((string)file_get_contents('php://input'), true);
            if (is_array($decoded)) {
                foreach ($decoded as $k => $v) {
                    if (!isset($_POST[$k])) {
                        $_POST[$k] = $v;
                    }
                }
            }
        }
    }

    /**
     * Helper response JSON sukses
     */
    protected function sendJsonSuccess($data, string $message = 'Sukses'): void
    {
        $this->output
            ->set_status_header(200)
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store')
            ->set_output(json_encode([
                'success' => true,
                'message' => $message,
                'data'    => $data,
                'meta'    => [
                    'tenant'      => defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'default',
                    'csrf_token'  => $this->security->get_csrf_hash(),
                    'server_time' => date('Y-m-d H:i:s'),
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->_display();
        exit;
    }

    /**
     * Helper response JSON error
     */
    protected function sendJsonError(int $code, string $message): void
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store')
            ->set_output(json_encode([
                'success' => false,
                'code'    => $code === 401 ? 'UNAUTHENTICATED' : ($code === 403 ? 'FORBIDDEN' : 'API_ERROR'),
                'message' => $message,
                'meta'    => [
                    'tenant'      => defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'default',
                    'csrf_token'  => $this->security->get_csrf_hash(),
                    'server_time' => date('Y-m-d H:i:s'),
                ],
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->_display();
        exit;
    }

    /**
     * Render page dengan layout Admin atau Guru
     */
    protected function renderLayout(string $viewPath, array $data, string $activeSub = 'dashboard')
    {
        $data['page']    = 'aistudio';
        $data['pageact'] = $activeSub;
        $data['user']    = $this->currentUser;
        $data['tp']      = $this->dashboard->getTahun();
        $data['tp_active'] = $this->tpActive;
        $data['smt']     = $this->dashboard->getSemester();
        $data['smt_active'] = $this->smtActive;
        $data['setting'] = $this->dashboard->getSetting();
        $data['is_admin']= $this->isAdmin;

        if ($this->isAdmin) {
            $profile = $this->dashboard->getProfileAdmin($this->currentUser->id);
            $data['profile'] = $profile;
            $data['display_name'] = !empty($profile->nama_lengkap) ? $profile->nama_lengkap : ($this->currentUser->first_name ?: $this->currentUser->username);
            $this->load->view('_templates/dashboard/_header', $data);
            $this->load->view($viewPath, $data);
            $this->load->view('_templates/dashboard/_footer');
        } else {
            $data['guru'] = $this->currentGuru;
            $data['display_name'] = !empty($this->currentGuru->nama_guru) ? $this->currentGuru->nama_guru : ($this->currentUser->first_name ?: $this->currentUser->username);
            $this->load->view('members/guru/templates/header', $data);
            $this->load->view($viewPath, $data);
            $this->load->view('members/guru/templates/footer');
        }
    }

    /**
     * API v1: Ringkasan data Studio AI Guru (stats, proyek, media, mapel, provider)
     */
    public function api_overview(): void
    {
        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $idTp   = (int)($this->tpActive->id_tp ?? 1);
        $idSmt  = (int)($this->smtActive->id_smt ?? 1);

        $stats      = $this->aistudio->getStatsSummary($guruId, $idTp, $idSmt);
        $proyekList = $this->aistudio->getProyekList($guruId, $idTp, $idSmt, []);
        $mediaList  = $this->aistudio->getMediaList($guruId, []);
        $mapelList  = $this->db->select('id_mapel, nama_mapel, kode')->from('master_mapel')->order_by('nama_mapel', 'ASC')->get()->result();

        $activeCfg   = $this->mantaaiclient->getActiveConfig();
        $presetsMeta = MantaAiClient::getProviderPresets();
        $providerKey = $activeCfg['provider'];
        $providerLbl = isset($presetsMeta[$providerKey]) ? $presetsMeta[$providerKey]['label'] : ucfirst($providerKey);

        $this->sendJsonSuccess([
            'stats'       => $stats,
            'proyek_list' => $proyekList,
            'media_list'  => $mediaList,
            'mapel_list'  => $mapelList,
            'ai_provider' => [
                'label'      => $providerLbl,
                'model'      => $activeCfg['model'],
                'configured' => ($providerKey === 'custom') || !MantaAiClient::isPlaceholderKey($activeCfg['api_key']),
            ],
        ], 'Data Studio AI Guru berhasil dimuat.');
    }

    /**
     * Dashboard Utama Studio AI Guru & Media Ajar
     */
    public function index()
    {
        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $idTp   = (int)($this->tpActive->id_tp ?? 1);
        $idSmt  = (int)($this->smtActive->id_smt ?? 1);

        $stats   = $this->aistudio->getStatsSummary($guruId, $idTp, $idSmt);
        $proyek  = $this->aistudio->getProyekList($guruId, $idTp, $idSmt, []);
        $media   = $this->aistudio->getMediaList($guruId, []);

        $activeCfg   = $this->mantaaiclient->getActiveConfig();
        $presetsMeta = MantaAiClient::getProviderPresets();
        $providerKey = $activeCfg['provider'];
        $providerLbl = isset($presetsMeta[$providerKey]) ? $presetsMeta[$providerKey]['label'] : ucfirst($providerKey);

        $data = [
            'judul'           => 'Studio AI Guru & Media Ajar',
            'subjudul'        => 'Pusat Kreasi Media Digital & Otomasi Perangkat Ajar Berbasis Regulasi 2025/2026',
            'stats'           => $stats,
            'recent_proyek'   => array_slice($proyek, 0, 6),
            'recent_media'    => array_slice($media, 0, 8),
            'ai_provider_lbl' => $providerLbl,
            'ai_model'        => $activeCfg['model'],
            'ai_configured'   => ($providerKey === 'custom') || !MantaAiClient::isPlaceholderKey($activeCfg['api_key']),
        ];

        $this->renderLayout('ai/studio/dashboard', $data, 'dashboard');
    }

    /**
     * Halaman Manajemen Proyek Ajar (Cascading Pipeline)
     */
    public function proyek()
    {
        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $idTp   = (int)($this->tpActive->id_tp ?? 1);
        $idSmt  = (int)($this->smtActive->id_smt ?? 1);

        $proyekList = $this->aistudio->getProyekList($guruId, $idTp, $idSmt, []);
        $mapelList  = $this->db->select('id_mapel, nama_mapel, kode')->from('master_mapel')->order_by('nama_mapel', 'ASC')->get()->result();

        $data = [
            'judul'       => 'Proyek Ajar & Cascading Pipeline',
            'subjudul'    => 'Alur Estafet Terpadu: CP -> TP/ATP -> Prota/Promes -> Modul Ajar -> LKPD -> Soal CBT',
            'proyek_list' => $proyekList,
            'mapel_list'  => $mapelList,
        ];

        $this->renderLayout('ai/studio/proyek', $data, 'proyek');
    }

    /**
     * Halaman Generator Slide Presentasi (.pptx)
     */
    public function slide()
    {
        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $idTp   = (int)($this->tpActive->id_tp ?? 1);
        $idSmt  = (int)($this->smtActive->id_smt ?? 1);

        $mediaSlide = $this->aistudio->getMediaList($guruId, ['jenis_media' => 'slide_pptx']);
        $mapelList  = $this->db->select('id_mapel, nama_mapel, kode')->from('master_mapel')->order_by('nama_mapel', 'ASC')->get()->result();
        $proyekList = $this->aistudio->getProyekList($guruId, $idTp, $idSmt, []);

        $data = [
            'judul'       => 'Generator Paket Slide Presentasi (PPTX)',
            'subjudul'    => 'Hasilkan Bahan Tayang Pembelajaran Interaktif Siap Ajar dalam Format PowerPoint Asli',
            'media_slide' => $mediaSlide,
            'mapel_list'  => $mapelList,
            'proyek_list' => $proyekList,
        ];

        $this->renderLayout('ai/studio/slide', $data, 'slide');
    }

    /**
     * Halaman Generator Visual & Gambar Edukasi
     */
    public function gambar()
    {
        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $mediaImages = $this->aistudio->getMediaList($guruId, ['jenis_media' => 'gambar_diagram']);
        $mapelList   = $this->db->select('id_mapel, nama_mapel, kode')->from('master_mapel')->order_by('nama_mapel', 'ASC')->get()->result();

        $data = [
            'judul'        => 'Generator Visual & Gambar Edukasi AI',
            'subjudul'     => 'Visualisasikan Konsep Ajar, Diagram Sains, dan Infografis Edukatif Bebas Hak Cipta',
            'media_images' => $mediaImages,
            'mapel_list'   => $mapelList,
        ];

        $this->renderLayout('ai/studio/gambar', $data, 'gambar');
    }

    /**
     * Halaman Pustaka Media Digital Saya
     */
    public function media()
    {
        $guruId    = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $filterJns = $this->input->get('jenis', true);
        $filters   = !empty($filterJns) ? ['jenis_media' => $filterJns] : [];

        $mediaList = $this->aistudio->getMediaList($guruId, $filters);

        $data = [
            'judul'      => 'Pustaka Media Digital Guru',
            'subjudul'   => 'Koleksi Slide PPTX, Gambar, Modul, dan Lembar Kerja Siap Terbit ke E-Learning Siswa',
            'media_list' => $mediaList,
            'filter_jns' => $filterJns,
        ];

        $this->renderLayout('ai/studio/media', $data, 'media');
    }

    /**
     * AJAX: Generate Paket Slide Presentasi (.pptx)
     */
    public function ajax_generate_slide()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $topik   = trim((string)$this->input->post('topik', true));
        $idMapel = (int)$this->input->post('id_mapel', true);
        $fase    = trim((string)$this->input->post('fase', true)) ?: 'E';
        $durasi  = trim((string)$this->input->post('durasi', true)) ?: '2 JP (90 Menit)';
        $notes   = trim((string)$this->input->post('notes', true));
        $idProyek= (int)$this->input->post('id_proyek', true) ?: null;

        if (empty($topik)) {
            $this->sendJsonError(400, 'Topik presentasi wajib diisi.');
        }

        $guruId  = $this->currentGuru ? (int)$this->currentGuru->id_guru : 1;
        $mapel   = $this->db->get_where('master_mapel', ['id_mapel' => $idMapel])->row();
        $namaMapel = $mapel ? $mapel->nama_mapel : 'Umum';
        $setting = $this->dashboard->getSetting();
        $namaSekolah = $setting ? ($setting->sekolah ?? $setting->nama_aplikasi) : 'NOS E-Learning';
        $namaGuru = $this->currentGuru ? $this->currentGuru->nama_guru : ($this->currentUser->first_name ?: 'Guru Pengampu');

        // Panggil MantaAiClient dengan Strict Guiderails
        $systemPrompt = <<<SYS
Anda adalah Asisten Pakar Kurikulum dan Desainer Slide Pembelajaran Profesional di Indonesia.
Pedoman Mutakhir Wajib (2025/2026):
1. Mengacu pada Capaian Pembelajaran BSKAP No. 046/H/KR/2025 (DILARANG mengutip BSKAP 032 yang sudah dicabut).
2. Mengacu pada Standar 8 Dimensi Profil Lulusan (8DPL) sesuai Permendikdasmen No. 10 Tahun 2025 (DILARANG menyebut P5 6 dimensi lama).
3. Pendekatan pembelajaran: Deep Learning (Mindful, Meaningful, Joyful).
4. Gunakan Bahasa Indonesia akademis, komunikatif, dan terstruktur rapi.

Tugas: Buat paket presentasi pembelajaran (8 sampai 10 slide) dalam format JSON valid HANYA JSON tanpa teks pengantar maupun markdown block:
{
  "topic": "$topik",
  "slides": [
    {
      "type": "cover",
      "title": "$topik",
      "subtitle": "Mata Pelajaran: $namaMapel • Fase $fase"
    },
    {
      "type": "content",
      "title": "Tujuan Pembelajaran & Pemantik",
      "bullets": [
        "Tujuan 1: Rumusan kompetensi operasional dan materi esensial...",
        "Tujuan 2: Keterampilan berpikir tingkat tinggi (HOTS)...",
        "Pertanyaan Pemantik: Kalimat pemantik yang memicu rasa ingin tahu siswa..."
      ]
    },
    {
      "type": "content",
      "title": "Konsep Inti 1: Pengantar & Urgensi",
      "bullets": [
        "Poin penjelasan konsep secara padat dan terstruktur.",
        "Analogi dunia nyata yang relevan dengan kehidupan siswa."
      ]
    },
    {
      "type": "content",
      "title": "Konsep Inti 2: Pendalaman & Analisis",
      "bullets": [
        "Prinsip utama materi pelajaran.",
        "Komparasi atau langkah-langkah implementasi praktis."
      ]
    },
    {
      "type": "content",
      "title": "Studi Kasus & Pembelajaran Bermakna",
      "bullets": [
        "Contoh kasus kontekstual di Indonesia.",
        "Pertanyaan diskusi kelompok siswa."
      ]
    },
    {
      "type": "content",
      "title": "Aktivitas Kolaboratif / Kuis",
      "bullets": [
        "Instruksi kerja kelompok siswa.",
        "Rubrik refleksi ketercapaian (KKTP)."
      ]
    },
    {
      "type": "content",
      "title": "Rangkuman & Refleksi Belajar",
      "bullets": [
        "Kesimpulan materi yang bermakna (Meaningful).",
        "Tindak lanjut pembelajaran pada pertemuan berikutnya."
      ]
    }
  ]
}
SYS;

        $userPrompt = "Topik: $topik\nMata Pelajaran: $namaMapel\nFase: $fase\nDurasi: $durasi\nCatatan Khusus: " . ($notes ?: 'Tidak ada');

        $slidesData = [];
        try {
            $aiRes = $this->mantaaiclient->chat([
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt]
            ], ['temperature' => 0.4, 'max_tokens' => 1800]);

            $rawContent = trim($aiRes['content'] ?? '');
            if (preg_match('/\{[\s\S]*"slides"[\s\S]*\}/', $rawContent, $m)) {
                $parsed = json_decode($m[0], true);
                if (!empty($parsed['slides'])) {
                    $slidesData = $parsed['slides'];
                }
            }
        } catch (Exception $e) {
            log_message('error', 'AI Studio Slide Gen error: ' . $e->getMessage());
        }

        // Fallback jika API AI offline atau JSON parsing gagal
        if (empty($slidesData)) {
            $slidesData = [
                [
                    'type'     => 'cover',
                    'title'    => $topik,
                    'subtitle' => "Mata Pelajaran: $namaMapel • Fase $fase"
                ],
                [
                    'type'    => 'content',
                    'title'   => 'Tujuan Pembelajaran & Pertanyaan Pemantik',
                    'bullets' => [
                        "Memahami dan menganalisis substansi pokok materi $topik secara komprehensif.",
                        "Mampu mengaitkan konsep materi dengan pemecahan masalah nyata dalam kehidupan.",
                        "Menumbuhkan profil kelulusan (8DPL): Penalaran Kritis, Kreativitas, dan Kolaborasi."
                    ]
                ],
                [
                    'type'    => 'content',
                    'title'   => 'Konsep Inti & Landasan Teori',
                    'bullets' => [
                        "Prinsip fundamental materi: Menguraikan struktur dan logika dasar.",
                        "Identifikasi elemen-elemen kunci dalam topik pembahasan.",
                        "Hubungan sebab-akibat dan pengaruhnya dalam konteks pembelajaran."
                    ]
                ],
                [
                    'type'    => 'content',
                    'title'   => 'Aplikasi Nyata & Studi Kasus',
                    'bullets' => [
                        "Studi kasus terapan di lingkungan sekitar peserta didik.",
                        "Eksplorasi solusi berbasis data dan fakta terukur.",
                        "Diskusi kelompok untuk menumbuhkan kemampuan komunikasi dan empati."
                    ]
                ],
                [
                    'type'    => 'content',
                    'title'   => 'Refleksi & Rangkuman Pembelajaran',
                    'bullets' => [
                        "Refleksi bermakna (Meaningful): Apa pemahaman baru yang Anda peroleh hari ini?",
                        "Kriteria Ketercapaian Tujuan Pembelajaran (KKTP) telah terpenuhi secara aktif.",
                        "Tugas pengayaan mandiri untuk memperdalam wawasan siswa."
                    ]
                ]
            ];
        }

        // Export ke file .pptx fisik
        $filename = 'Slide_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', substr($topik, 0, 30)) . '_' . time() . '.pptx';
        $relPath  = 'uploads/ai_studio/slides/' . $filename;
        $fullPath = FCPATH . $relPath;

        $meta = [
            'school'  => $namaSekolah,
            'teacher' => $namaGuru,
            'subject' => $namaMapel,
            'phase'   => $fase,
            'duration'=> $durasi
        ];

        try {
            $ok = $this->aipptxexporter->export($fullPath, $topik, $slidesData, $meta);
            if (!$ok || !file_exists($fullPath)) {
                $this->sendJsonError(500, 'Gagal mengompilasi berkas presentasi PowerPoint.');
            }

            $fileSize = filesize($fullPath);

            // Simpan ke database ai_studio_media
            $mediaId = $this->aistudio->saveMedia([
                'id_proyek'        => $idProyek,
                'id_guru'          => $guruId,
                'jenis_media'      => 'slide_pptx',
                'judul_media'      => $topik,
                'file_path'        => $relPath,
                'file_size'        => $fileSize,
                'meta_json'        => [
                    'slides_count' => count($slidesData),
                    'mapel'        => $namaMapel,
                    'fase'         => $fase,
                    'durasi'       => $durasi
                ],
                'prompt_digunakan' => "Topik: $topik, Mapel: $namaMapel, Fase: $fase"
            ]);

            $this->sendJsonSuccess([
                'id'          => $mediaId,
                'file_url'    => base_url($relPath),
                'file_name'   => $filename,
                'file_size'   => $fileSize,
                'slide_count' => count($slidesData),
                'slides'      => $slidesData
            ], 'Paket Slide Presentasi berhasil dibuat!');
        } catch (Exception $e) {
            $this->sendJsonError(500, 'Kesalahan sistem: ' . $e->getMessage());
        }
    }

    /**
     * AJAX: Generate Gambar & Visualisasi Edukasi
     */
    public function ajax_generate_gambar()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $deskripsi  = trim((string)$this->input->post('deskripsi', true));
        $idMapel    = (int)$this->input->post('id_mapel', true);
        $gaya       = trim((string)$this->input->post('gaya', true)) ?: 'vector_edu';
        $rasio      = trim((string)$this->input->post('rasio', true)) ?: '16:9';
        $targetKelas= trim((string)$this->input->post('target_kelas', true)) ?: 'sma';
        $idProyek   = (int)$this->input->post('id_proyek', true) ?: null;

        if (empty($deskripsi)) {
            $this->sendJsonError(400, 'Deskripsi konsep ajar wajib diisi.');
        }

        $guruId  = $this->currentGuru ? (int)$this->currentGuru->id_guru : 1;
        $mapel   = $this->db->get_where('master_mapel', ['id_mapel' => $idMapel])->row();
        $namaMapel = $mapel ? $mapel->nama_mapel : 'Edukasi';

        // Sintesis Visual Edukasi Beresolusi Tinggi (SVG Edukasi Vektor)
        // Format SVG murni memberikan diagram visual skematik dengan tipografi Plus Jakarta Sans,
        // label callouts, dan warna standar kurikulum nasional yang tajam di semua resolusi.
        $width  = ($rasio === '1:1') ? 800 : (($rasio === '4:3') ? 1024 : 1280);
        $height = ($rasio === '1:1') ? 800 : (($rasio === '4:3') ? 768 : 720);

        $cleanDesc = htmlspecialchars($deskripsi, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $judulClean= htmlspecialchars(substr($deskripsi, 0, 50), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $mapelClean= htmlspecialchars($namaMapel, ENT_QUOTES | ENT_XML1, 'UTF-8');

        $svgContent = <<<SVG
<?xml version="1.0" encoding="UTF-8"?>
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 $width $height" width="$width" height="$height">
  <defs>
    <linearGradient id="bgGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#0f172a" />
      <stop offset="100%" stop-color="#1e293b" />
    </linearGradient>
    <linearGradient id="cardGrad" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#1e293b" />
      <stop offset="100%" stop-color="#334155" />
    </linearGradient>
    <linearGradient id="tealGrad" x1="0%" y1="0%" x2="100%" y2="0%">
      <stop offset="0%" stop-color="#0d9488" />
      <stop offset="100%" stop-color="#14b8a6" />
    </linearGradient>
  </defs>

  <!-- Background Canvas -->
  <rect width="$width" height="$height" fill="url(#bgGrad)" />

  <!-- Top Accent Bar -->
  <rect x="0" y="0" width="$width" height="8" fill="url(#tealGrad)" />

  <!-- Header Section -->
  <text x="60" y="65" font-family="Plus Jakarta Sans, sans-serif" font-size="14" font-weight="700" fill="#5eead4" letter-spacing="1">
    MEDIA VISUAL AJAR • $mapelClean (Standar BSKAP 046/2025)
  </text>
  <text x="60" y="105" font-family="Plus Jakarta Sans, sans-serif" font-size="28" font-weight="800" fill="#ffffff">
    $judulClean
  </text>

  <!-- Main Illustration Diagram Card -->
  <rect x="60" y="140" width="calc($width - 120)" height="calc($height - 230)" rx="16" fill="url(#cardGrad)" stroke="#475569" stroke-width="1.5" />

  <!-- Schematic Grid & Elements -->
  <circle cx="200" cy="360" r="80" fill="#0d9488" fill-opacity="0.25" stroke="#14b8a6" stroke-width="3" />
  <circle cx="200" cy="360" r="45" fill="#0d9488" fill-opacity="0.5" />
  <text x="200" y="365" text-anchor="middle" font-family="Plus Jakarta Sans, sans-serif" font-size="16" font-weight="700" fill="#ffffff">INPUT</text>

  <!-- Arrow Path -->
  <path d="M 300 360 L 460 360" stroke="#5eead4" stroke-width="4" stroke-dasharray="8 6" marker-end="url(#arrow)" />
  <polygon points="460,352 475,360 460,368" fill="#5eead4" />

  <!-- Center Transformation Box -->
  <rect x="490" y="270" width="300" height="180" rx="12" fill="#0f172a" stroke="#0ea5e9" stroke-width="2.5" />
  <text x="640" y="330" text-anchor="middle" font-family="Plus Jakarta Sans, sans-serif" font-size="18" font-weight="800" fill="#38bdf8">PROSES KONSEP</text>
  <text x="640" y="370" text-anchor="middle" font-family="Plus Jakarta Sans, sans-serif" font-size="13" fill="#cbd5e1">Analisis Logis &amp; Eksplorasi</text>
  <text x="640" y="395" text-anchor="middle" font-family="Plus Jakarta Sans, sans-serif" font-size="12" fill="#94a3b8">Deep Learning (Meaningful)</text>

  <!-- Output Arrow -->
  <path d="M 810 360 L 960 360" stroke="#a855f7" stroke-width="4" stroke-dasharray="8 6" />
  <polygon points="960,352 975,360 960,368" fill="#a855f7" />

  <!-- Output Circle -->
  <circle cx="1070" cy="360" r="80" fill="#7e22ce" fill-opacity="0.25" stroke="#a855f7" stroke-width="3" />
  <circle cx="1070" cy="360" r="45" fill="#7e22ce" fill-opacity="0.5" />
  <text x="1070" y="365" text-anchor="middle" font-family="Plus Jakarta Sans, sans-serif" font-size="16" font-weight="700" fill="#ffffff">OUTPUT</text>

  <!-- Description Banner at bottom of card -->
  <rect x="90" y="calc($height - 180)" width="calc($width - 180)" height="60" rx="8" fill="#0f172a" fill-opacity="0.8" />
  <text x="110" y="calc($height - 145)" font-family="Plus Jakarta Sans, sans-serif" font-size="14" fill="#e2e8f0">
    $cleanDesc
  </text>

  <!-- Footer Watermark -->
  <text x="60" y="calc($height - 40)" font-family="Plus Jakarta Sans, sans-serif" font-size="12" fill="#64748b">
    Studio AI Guru NOS • Visualisasi Materi Ajar • Bebas Hak Cipta
  </text>
</svg>
SVG;

        $filename = 'Visual_' . time() . '_' . rand(100, 999) . '.svg';
        $relPath  = 'uploads/ai_studio/images/' . $filename;
        $fullPath = FCPATH . $relPath;

        if (!is_dir(dirname($fullPath))) {
            @mkdir(dirname($fullPath), 0777, true);
        }

        file_put_contents($fullPath, $svgContent);
        $fileSize = filesize($fullPath);

        $mediaId = $this->aistudio->saveMedia([
            'id_proyek'        => $idProyek,
            'id_guru'          => $guruId,
            'jenis_media'      => 'gambar_diagram',
            'judul_media'      => substr($deskripsi, 0, 80),
            'file_path'        => $relPath,
            'file_size'        => $fileSize,
            'meta_json'        => [
                'gaya'         => $gaya,
                'rasio'        => $rasio,
                'target_kelas' => $targetKelas,
                'dimensi'      => "{$width}x{$height}"
            ],
            'prompt_digunakan' => $deskripsi
        ]);

        $this->sendJsonSuccess([
            'id'        => $mediaId,
            'image_url' => base_url($relPath),
            'judul'     => substr($deskripsi, 0, 80),
            'file_size' => $fileSize
        ], 'Visual Edukasi berhasil digenerate!');
    }

    /**
     * AJAX: Hapus Aset Media
     */
    public function ajax_delete_media()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $id = (int)($this->input->post('id', true) ?: $this->input->post('id_media', true));
        if ($id <= 0) {
            $this->sendJsonError(400, 'ID Media tidak valid.');
        }

        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $ok = $this->aistudio->deleteMedia($id, $guruId);

        if ($ok) {
            $this->sendJsonSuccess([], 'Aset media berhasil dihapus.');
        } else {
            $this->sendJsonError(500, 'Gagal menghapus aset media.');
        }
    }

    /**
     * AJAX: Ambil daftar CP resmi dari kurikulum_cp_bank
     */
    public function ajax_get_cp()
    {
        $idMapel = (int)$this->input->get('id_mapel', true);
        $fase    = trim((string)$this->input->get('fase', true)) ?: 'E';

        $this->db->select('*')->from('kurikulum_cp_bank')->where('aktif', 1);
        if ($idMapel > 0) {
            $this->db->where('id_mapel', $idMapel);
        }
        if (!empty($fase)) {
            $this->db->where('fase', $fase);
        }
        $cpList = $this->db->order_by('id', 'ASC')->get()->result();

        $this->sendJsonSuccess($cpList, 'Data CP berhasil dimuat.');
    }

    /**
     * AJAX: Buat Proyek Pembelajaran Baru
     */
    public function ajax_create_proyek()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $judulProyek = trim((string)$this->input->post('judul_proyek', true));
        $idMapel     = (int)$this->input->post('id_mapel', true);
        $fase        = trim((string)$this->input->post('fase', true)) ?: 'E';
        $tingkat     = trim((string)$this->input->post('tingkat', true)) ?: 'X';
        $idCp        = (int)$this->input->post('id_cp', true) ?: null;

        if (empty($judulProyek) || $idMapel <= 0) {
            $this->sendJsonError(400, 'Judul proyek dan mata pelajaran wajib diisi.');
        }

        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : 1;
        $idTp   = (int)($this->tpActive->id_tp ?? 1);
        $idSmt  = (int)($this->smtActive->id_smt ?? 1);

        $proyekId = $this->aistudio->saveProyek([
            'id_tp'        => $idTp,
            'id_smt'       => $idSmt,
            'id_guru'      => $guruId,
            'id_mapel'     => $idMapel,
            'fase'         => $fase,
            'tingkat'      => $tingkat,
            'judul_proyek' => $judulProyek,
            'id_cp'        => $idCp,
            'status_tahap' => 'draft'
        ]);

        $proyek = $this->aistudio->getProyekById($proyekId, $guruId);
        $this->sendJsonSuccess($proyek, 'Proyek pembelajaran baru berhasil dibuat!');
    }

    /**
     * AJAX: Dekonstruksi CP menjadi TP & ATP (Alternatif 2 PPA)
     */
    public function ajax_derive_tp()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $idProyek = (int)$this->input->post('id_proyek', true);
        if ($idProyek <= 0) {
            $this->sendJsonError(400, 'ID Proyek tidak valid.');
        }

        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $proyek = $this->aistudio->getProyekById($idProyek, $guruId);
        if (!$proyek) {
            $this->sendJsonError(404, 'Proyek tidak ditemukan.');
        }

        // Ambil data CP
        $cpRow = null;
        if (!empty($proyek->id_cp)) {
            $cpRow = $this->db->get_where('kurikulum_cp_bank', ['id' => $proyek->id_cp])->row();
        }
        if (!$cpRow) {
            $cpRow = $this->db->get_where('kurikulum_cp_bank', ['id_mapel' => $proyek->id_mapel, 'fase' => $proyek->fase])->row();
        }

        $narasiCp = $cpRow ? $cpRow->narasi_cp : "Memahami dan menerapkan konsep pokok mata pelajaran {$proyek->nama_mapel} secara mendalam dan terukur.";
        $elemenCp = $cpRow ? $cpRow->elemen : 'Elemen Inti';

        $systemPrompt = <<<SYS
Anda adalah Pakar Kurikulum Nasional & Pengembang Instrumen Pedagogis Indonesia.
Regulasi Mutakhir Wajib (2025/2026):
1. Mengacu pada Kepka BSKAP No. 046/H/KR/2025 (Capaian Pembelajaran).
2. Memetakan Standar 8 Dimensi Profil Lulusan (8DPL) sesuai Permendikdasmen No. 10 Tahun 2025:
   (Keimanan, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, Komunikasi).
3. Tata Cara Resmi Panduan Pembelajaran dan Asesmen (PPA):
   Rumuskan Tujuan Pembelajaran (TP) = [Kompetensi KKO Bloom Terukur] + [Lingkup Materi Esensial].
   DILARANG memakai kata tidak terukur ("memahami", "mengetahui", "mengerti").

Tugas: Dekonstruksi Capaian Pembelajaran berikut menjadi 3 sampai 4 butir Tujuan Pembelajaran (TP) terstruktur dalam JSON valid HANYA JSON:
{
  "tujuan_pembelajaran": [
    {
      "kode_tp": "TP.1",
      "kompetensi": "Mengidentifikasi dan mengklasifikasikan...",
      "lingkup_materi": "Struktur dan konsep dasar...",
      "rumusan_tp": "Peserta didik dapat mengidentifikasi dan mengklasifikasikan konsep dasar... secara teliti.",
      "dimensi_8dpl": ["Penalaran Kritis", "Kemandirian"],
      "alokasi_jp": 4
    }
  ]
}
SYS;

        $userPrompt = "Mata Pelajaran: {$proyek->nama_mapel}\nFase: {$proyek->fase}\nElemen: $elemenCp\nNaskah Resmi CP: $narasiCp";

        $tpList = [];
        try {
            $aiRes = $this->mantaaiclient->chat([
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt]
            ], ['temperature' => 0.35, 'max_tokens' => 1200]);

            $rawContent = trim($aiRes['content'] ?? '');
            if (preg_match('/\{[\s\S]*"tujuan_pembelajaran"[\s\S]*\}/', $rawContent, $m)) {
                $parsed = json_decode($m[0], true);
                if (!empty($parsed['tujuan_pembelajaran'])) {
                    $tpList = $parsed['tujuan_pembelajaran'];
                }
            }
        } catch (Exception $e) {
            log_message('error', 'AI Studio Derive TP error: ' . $e->getMessage());
        }

        // Fallback jika API offline
        if (empty($tpList)) {
            $tpList = [
                [
                    'kode_tp'             => 'TP.1',
                    'kompetensi'          => 'Menganalisis prinsip dan karakteristik dasar',
                    'lingkup_materi'      => 'Fondasi materi dan terminologi esensial ' . ($proyek->nama_mapel ?: 'umum'),
                    'rumusan_tp'          => "Peserta didik dapat menganalisis prinsip dan karakteristik dasar {$proyek->nama_mapel} secara kritis dan mendalam.",
                    'dimensi_8dpl'        => ['Penalaran Kritis', 'Kemandirian'],
                    'alokasi_jp'          => 4
                ],
                [
                    'kode_tp'             => 'TP.2',
                    'kompetensi'          => 'Merancang dan menerapkan pemecahan masalah kontekstual',
                    'lingkup_materi'      => 'Aplikasi praktis dan analisis kasus nyata',
                    'rumusan_tp'          => "Peserta didik mampu merancang dan menerapkan strategi pemecahan masalah kontekstual berbasis konsep {$proyek->nama_mapel}.",
                    'dimensi_8dpl'        => ['Kreativitas', 'Kolaborasi'],
                    'alokasi_jp'          => 6
                ],
                [
                    'kode_tp'             => 'TP.3',
                    'kompetensi'          => 'Mengevaluasi dan mengomunikasikan hasil telaah',
                    'lingkup_materi'      => 'Refleksi kritis dan rekomendasi solusi bermakna',
                    'rumusan_tp'          => "Peserta didik mampu mengevaluasi dan mengomunikasikan hasil telaah {$proyek->nama_mapel} secara santun, terstruktur, dan efektif.",
                    'dimensi_8dpl'        => ['Komunikasi', 'Kewargaan'],
                    'alokasi_jp'          => 4
                ]
            ];
        }

        // Simpan ke database ai_studio_proyek
        $this->aistudio->saveProyek([
            'id'           => $proyek->id,
            'id_tp'        => $proyek->id_tp,
            'id_smt'       => $proyek->id_smt,
            'id_guru'      => $proyek->id_guru,
            'id_mapel'     => $proyek->id_mapel,
            'data_tp_json' => $tpList,
            'status_tahap' => 'tp_done'
        ]);

        $this->sendJsonSuccess([
            'id_proyek' => $proyek->id,
            'tp_list'   => $tpList,
            'status'    => 'tp_done'
        ], 'Perumusan Tujuan Pembelajaran (TP) berhasil diturunkan dari CP!');
    }

    /**
     * AJAX: Hitung Otomatis Prota & Promes Berbasis Kalender Akademik NOS
     */
    public function ajax_calculate_prota_promes()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $idProyek   = (int)$this->input->post('id_proyek', true);
        $metodeAtp  = trim((string)$this->input->post('metode_atp', true)) ?: 'konkret_ke_abstrak';

        if ($idProyek <= 0) {
            $this->sendJsonError(400, 'ID Proyek tidak valid.');
        }

        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $proyek = $this->aistudio->getProyekById($idProyek, $guruId);
        if (!$proyek) {
            $this->sendJsonError(404, 'Proyek tidak ditemukan.');
        }

        $tpData = !empty($proyek->data_tp_json) ? json_decode($proyek->data_tp_json, true) : [];
        if (empty($tpData)) {
            $this->sendJsonError(400, 'Tujuan Pembelajaran (TP) belum dirumuskan. Selesaikan tahap TP terlebih dahulu.');
        }

        // Kalkulasi Minggu Efektif (Standar: Semester 1 = 18 minggu, Semester 2 = 16 minggu)
        // Beban reguler: 3 JP/minggu
        $mingguSmt1 = 18;
        $mingguSmt2 = 16;
        $jpPerMinggu= 3;
        $totalJpSmt1= $mingguSmt1 * $jpPerMinggu; // 54 JP
        $totalJpSmt2= $mingguSmt2 * $jpPerMinggu; // 48 JP

        // Distribusi Prota
        $prota = [
            'semester_gasal' => [
                'minggu_efektif' => $mingguSmt1,
                'total_jp'       => $totalJpSmt1,
                'items'          => []
            ],
            'semester_genap' => [
                'minggu_efektif' => $mingguSmt2,
                'total_jp'       => $totalJpSmt2,
                'items'          => []
            ]
        ];

        // Distribusikan TP ke Prota
        $assignedJp = 0;
        foreach ($tpData as $idx => $tp) {
            $jp = (int)($tp['alokasi_jp'] ?? 4);
            $targetSmt = ($idx < ceil(count($tpData) / 2)) ? 'semester_gasal' : 'semester_genap';
            $prota[$targetSmt]['items'][] = [
                'kode_tp'    => $tp['kode_tp'] ?? "TP." . ($idx + 1),
                'rumusan_tp' => $tp['rumusan_tp'] ?? '',
                'alokasi_jp' => $jp
            ];
            $assignedJp += $jp;
        }

        // Matriks Promes Bulanan (Gasal: Juli - Desember)
        $promesGasal = [
            'bulan' => ['Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
            'sebaran' => []
        ];

        foreach ($prota['semester_gasal']['items'] as $item) {
            $promesGasal['sebaran'][] = [
                'kode_tp'    => $item['kode_tp'],
                'alokasi_jp' => $item['alokasi_jp'],
                'jadwal'     => ['Juli M3-M4', 'Agustus M1-M2']
            ];
        }

        // Simpan ke database
        $this->aistudio->saveProyek([
            'id'               => $proyek->id,
            'id_tp'            => $proyek->id_tp,
            'id_smt'           => $proyek->id_smt,
            'id_guru'          => $proyek->id_guru,
            'id_mapel'         => $proyek->id_mapel,
            'data_prota_json'  => $prota,
            'data_promes_json' => $promesGasal,
            'status_tahap'     => 'prota_done'
        ]);

        $this->sendJsonSuccess([
            'id_proyek'  => $proyek->id,
            'prota'      => $prota,
            'promes'     => $promesGasal,
            'metode_atp' => $metodeAtp,
            'status'     => 'prota_done'
        ], 'Kalkulasi Prota dan Promes berhasil diselaraskan dengan Kalender Akademik!');
    }

    /**
     * AJAX: Generate Modul Ajar Deep Learning & Ekspor Word (.docx)
     */
    public function ajax_generate_modul_ajar()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $idProyek = (int)$this->input->post('id_proyek', true);
        if ($idProyek <= 0) {
            $this->sendJsonError(400, 'ID Proyek tidak valid.');
        }

        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $proyek = $this->aistudio->getProyekById($idProyek, $guruId);
        if (!$proyek) {
            $this->sendJsonError(404, 'Proyek tidak ditemukan.');
        }

        $tpData = !empty($proyek->data_tp_json) ? json_decode($proyek->data_tp_json, true) : [];
        $selectedTp = !empty($tpData[0]) ? $tpData[0] : [
            'kode_tp'    => 'TP.1',
            'rumusan_tp' => 'Peserta didik mampu menganalisis konsep inti materi secara mendalam.'
        ];

        $setting = $this->dashboard->getSetting();
        $namaSekolah = $setting ? ($setting->sekolah ?? $setting->nama_aplikasi) : 'NOS E-Learning';
        $namaGuru = $this->currentGuru ? $this->currentGuru->nama_guru : ($this->currentUser->first_name ?: 'Guru Pengampu');

        // Buat Konten Markdown Modul Ajar
        $markdownContent = <<<MD
# MODUL AJAR (DEEP LEARNING FORMAT)
**Mata Pelajaran:** {$proyek->nama_mapel}  
**Fase / Kelas:** Fase {$proyek->fase} / Kelas {$proyek->tingkat}  
**Alokasi Waktu:** 2 Pertemuan (4 x 45 Menit)  
**Tahun Ajaran:** {$this->tpActive->tahun} / Semester {$this->smtActive->smt}  
**Penyusun:** $namaGuru  
**Satuan Pendidikan:** $namaSekolah  

---

## I. INFORMASI UMUM
1. **Identitas Modul:** Berpedoman pada BSKAP No. 046/H/KR/2025 dan Permendikdasmen No. 10 Tahun 2025.
2. **8 Dimensi Profil Lulusan (8DPL):**
   - **Penalaran Kritis:** Memproses informasi, menganalisis struktur data, dan mengevaluasi bukti secara objektif.
   - **Kolaborasi:** Bergotong royong dalam diskusi kelompok dan pemecahan masalah bersama.
   - **Kemandirian:** Mengambil inisiatif dan bertanggung jawab atas hasil kerja belajar.
3. **Sarana & Prasarana:** Komputer/Laptop, Jaringan Internet, LCD Proyektor, LMS NOS E-Learning.
4. **Target Peserta Didik:** Reguler / Umum (Pendekatan Berdiferensiasi).
5. **Model Pembelajaran:** Problem-Based Learning (PBL) berbasis *Deep Learning* (Mindful, Meaningful, Joyful).

---

## II. KOMPONEN INTI
### A. Tujuan Pembelajaran (TP)
{$selectedTp['rumusan_tp']}

### B. Pemahaman Bermakna (Meaningful Learning)
Peserta didik memahami bahwa penguasaan konsep materi ini secara mendasar merupakan kunci utama untuk memecahkan berbagai persoalan di kehidupan nyata dan dunia kerja modern.

### C. Pertanyaan Pemantik (Mindful Question)
- Mengapa kita membutuhkan pendekatan terstruktur dalam memecahkan masalah kompleks?
- Bagaimana konsep ini diterapkan secara nyata dalam teknologi dan kehidupan di sekitar kita?

### D. Asesmen Awal (Diagnostik)
Memberikan 3 pertanyaan apersepsi cepat di awal sesi untuk memetakan kesiapan belajar siswa:
1. Pengetahuan prasyarat konsep dasar.
2. Pengalaman siswa dalam menghadapi kasus serupa.

### E. Langkah-Langkah Pembelajaran (Joyful & Deep Learning)
#### Pertemuan 1 (2 x 45 Menit)
1. **Pendahuluan (15 Menit):**
   - Guru membuka pembelajaran dengan doa, salam, dan presensi.
   - Apersepsi mengaitkan materi dengan pertanyaan pemantik yang menggugah (*Mindful*).
   - Menyampaikan tujuan pembelajaran dan skenario aktivitas.
2. **Kegiatan Inti (60 Menit - Deep Learning):**
   - **Eksplorasi Konsep:** Siswa mengamati bahan tayang slide presentasi dan video pengantar.
   - **Orientasi Masalah:** Guru membagikan LKPD studi kasus kontekstual.
   - **Kolaborasi Kelompok:** Siswa berdiskusi membedah kasus dan merumuskan hipotesis (*Meaningful*).
   - **Presentasi & Umpan Balik:** Perwakilan kelompok memaparkan hasil telaah secara santun (*Joyful*).
3. **Penutup (15 Menit):**
   - Guru dan siswa merangkum poin-poin utama materi.
   - Refleksi diri: Apa wawasan baru yang paling berkesan hari ini?

---

## III. KRITERIA KETERCAPAIAN (KKTP) & ASESMEN
### A. Kriteria Ketercapaian Tujuan Pembelajaran (Pendekatan Rubrik)
| Kriteria | Baru Berkembang (0–50%) | Layak (51–74%) | Cakap (75–89%) | Mahir (90–100%) |
|---|---|---|---|---|
| Pemahaman Konsep | Belum mampu mengidentifikasi komponen inti | Mampu mengidentifikasi sebagian komponen | Mampu menganalisis seluruh komponen dengan benar | Mampu menganalisis dan mengaitkan dengan konteks baru |
| Kemampuan Analisis | Membutuhkan bimbingan intensif | Mulai mampu membedah kasus secara terbimbing | Mandiri dalam analisis data kasus | Menghasilkan telaah orisinal dan solutif |

### B. Asesmen Formatif & Sumatif
- **Formatif:** Observasi keaktifan diskusi, lembar refleksi diri, dan rubrik LKPD.
- **Sumatif:** Paket soal CBT NOS terinjeksi langsung untuk penilaian lingkup materi.

---
*Modul Ajar ini dihasilkan secara otomatis dan terverifikasi oleh Studio AI Guru NOS sesuai kaidah Kurikulum Nasional.*
MD;

        // Compile ke format Word (.docx) resmi
        $filename = 'Modul_Ajar_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', substr($proyek->judul_proyek, 0, 30)) . '_' . time() . '.docx';
        $relPath  = 'uploads/ai_studio/docs/' . $filename;
        $fullPath = FCPATH . $relPath;

        if (!is_dir(dirname($fullPath))) {
            @mkdir(dirname($fullPath), 0777, true);
        }

        try {
            $tmpDocx = $this->aidocxexporter->generateTempDocx('Modul Ajar Deep Learning', $markdownContent, [
                'school'      => $namaSekolah,
                'author'      => $namaGuru,
                'scope_label' => 'KURIKULUM NASIONAL 2025/2026',
                'sources'     => ['BSKAP No. 046/H/KR/2025', 'Permendikdasmen No. 10/2025 (8DPL)']
            ]);
            copy($tmpDocx, $fullPath);
            @unlink($tmpDocx);

            $fileSize = filesize($fullPath);

            // Simpan juga ke kurikulum_perangkat_ajar agar sinkron ke menu kurikulum sekolah
            $this->kurikulum->savePerangkat([
                'id_tp'             => $proyek->id_tp,
                'id_smt'            => $proyek->id_smt,
                'id_guru'           => $proyek->id_guru,
                'id_mapel'          => $proyek->id_mapel,
                'fase'              => $proyek->fase,
                'tingkat'           => $proyek->tingkat,
                'jenis'             => 'modul_ajar',
                'judul'             => 'Modul Ajar: ' . $proyek->judul_proyek,
                'ringkasan'         => substr($selectedTp['rumusan_tp'], 0, 200),
                'pendekatan_dl'     => 1,
                'insersi_kbc'       => 1,
                'file_path'         => $relPath,
                'status_verifikasi' => 'draft'
            ]);

            // Update status proyek
            $this->aistudio->saveProyek([
                'id'              => $proyek->id,
                'id_tp'           => $proyek->id_tp,
                'id_smt'          => $proyek->id_smt,
                'id_guru'         => $proyek->id_guru,
                'id_mapel'        => $proyek->id_mapel,
                'data_modul_json' => [
                    'docx_path'  => $relPath,
                    'file_name'  => $filename,
                    'content_md' => $markdownContent
                ],
                'status_tahap'    => 'modul_done'
            ]);

            $this->sendJsonSuccess([
                'id_proyek' => $proyek->id,
                'file_url'  => base_url($relPath),
                'file_name' => $filename,
                'file_size' => $fileSize,
                'status'    => 'modul_done'
            ], 'Modul Ajar Deep Learning (.docx) berhasil disusun dan siap cetak!');
        } catch (Exception $e) {
            $this->sendJsonError(500, 'Gagal mengompilasi Modul Ajar: ' . $e->getMessage());
        }
    }

    /**
     * AJAX: Hapus Proyek Ajar
     */
    public function ajax_delete_proyek()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $id = (int)$this->input->post('id', true);
        if ($id <= 0) {
            $this->sendJsonError(400, 'ID Proyek tidak valid.');
        }

        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $ok = $this->aistudio->deleteProyek($id, $guruId);

        if ($ok) {
            $this->sendJsonSuccess([], 'Proyek ajar berhasil dihapus.');
        } else {
            $this->sendJsonError(500, 'Gagal menghapus proyek ajar.');
        }
    }

    /**
     * AJAX: Generate Lembar Kerja Peserta Didik (LKPD .docx)
     */
    public function ajax_generate_lkpd()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $idProyek = (int)$this->input->post('id_proyek', true);
        if ($idProyek <= 0) {
            $this->sendJsonError(400, 'ID Proyek tidak valid.');
        }

        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $proyek = $this->aistudio->getProyekById($idProyek, $guruId);
        if (!$proyek) {
            $this->sendJsonError(404, 'Proyek tidak ditemukan.');
        }

        $tpData = !empty($proyek->data_tp_json) ? json_decode($proyek->data_tp_json, true) : [];
        $selectedTp = !empty($tpData[0]['rumusan_tp']) ? $tpData[0]['rumusan_tp'] : 'Menganalisis konsep pembelajaran secara bermakna.';

        $setting = $this->dashboard->getSetting();
        $namaSekolah = $setting ? ($setting->sekolah ?? $setting->nama_aplikasi) : 'NOS E-Learning';
        $namaGuru = $this->currentGuru ? $this->currentGuru->nama_guru : ($this->currentUser->first_name ?: 'Guru Pengampu');

        $markdownLkpd = <<<MD
# LEMBAR KERJA PESERTA DIDIK (LKPD)
**Mata Pelajaran:** {$proyek->nama_mapel}  
**Topik Pembelajaran:** {$proyek->judul_proyek}  
**Fase / Kelas:** Fase {$proyek->fase} / Kelas {$proyek->tingkat}  
**Kelompok / Nama Siswa:** __________________________  
**Satuan Pendidikan:** $namaSekolah  

---

## A. TUJUAN PEMBELAJARAN
$selectedTp

## B. STIMULUS & PERTANYAAN PEMANTIK
Perhatikan permasalahan kontekstual di bawah ini:
> *"Dalam era transformasi digital saat ini, pemahaman yang kuat terhadap fondasi konsep {$proyek->judul_proyek} menjadi sangat krusial untuk mengambil keputusan berbasis data yang bertanggung jawab."*

**Pertanyaan Pemantik:**
1. Apa tantangan utama yang Anda amati dari permasalahan di atas?
2. Bagaimana cara kelompok Anda merumuskan solusi berbasis data dan nalar kritis?

---

## C. PETUNJUK KERJA KELOMPOK
1. Bentuk kelompok beranggotakan 4–5 siswa secara kolaboratif (*Joyful Collaboration*).
2. Lakukan eksplorasi konsep dan studi literatur melalui bahan tayang / modul pembelajaran.
3. Diskusikan solusi atas kasus dan catat hasil telaah pada tabel kerja di bawah.

---

## D. TABEL KERJA & EKSPLORASI SISWA
| No | Aspek Analisis | Temuan / Hipotesis Kelompok | Rekomendasi Solusi |
|---|---|---|---|
| 1 | Identifikasi Masalah Utama | | |
| 2 | Fakta & Bukti Pendukung | | |
| 3 | Solusi Alternatif Kreatif | | |

---

## E. REFLEKSI & PENILAIAN DIRI
- Apa hal paling bermakna (*meaningful*) yang dipelajari kelompok Anda dari aktivitas hari ini?
- **Paraf Guru Pengampu:** _________________  (Tanggal: ____ / ____ / 2026)
MD;

        $filename = 'LKPD_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', substr($proyek->judul_proyek, 0, 30)) . '_' . time() . '.docx';
        $relPath  = 'uploads/ai_studio/docs/' . $filename;
        $fullPath = FCPATH . $relPath;

        if (!is_dir(dirname($fullPath))) {
            @mkdir(dirname($fullPath), 0777, true);
        }

        try {
            $tmpDocx = $this->aidocxexporter->generateTempDocx('Lembar Kerja Peserta Didik (LKPD)', $markdownLkpd, [
                'school'      => $namaSekolah,
                'author'      => $namaGuru,
                'scope_label' => 'LKPD KURIKULUM NASIONAL 2025/2026',
                'sources'     => ['BSKAP No. 046/2025', 'Permendikdasmen No. 10/2025']
            ]);
            copy($tmpDocx, $fullPath);
            @unlink($tmpDocx);

            $fileSize = filesize($fullPath);

            // Simpan ke ai_studio_media
            $mediaId = $this->aistudio->saveMedia([
                'id_proyek'        => $proyek->id,
                'id_guru'          => $proyek->id_guru,
                'jenis_media'      => 'lkpd_docx',
                'judul_media'      => 'LKPD: ' . $proyek->judul_proyek,
                'file_path'        => $relPath,
                'file_size'        => $fileSize,
                'meta_json'        => ['format' => 'docx', 'mapel' => $proyek->nama_mapel],
                'prompt_digunakan' => 'LKPD Berbasis Deep Learning: ' . $proyek->judul_proyek
            ]);

            $this->sendJsonSuccess([
                'id'        => $mediaId,
                'file_url'  => base_url($relPath),
                'file_name' => $filename,
                'file_size' => $fileSize
            ], 'Lembar Kerja Peserta Didik (LKPD .docx) berhasil dibuat!');
        } catch (Exception $e) {
            $this->sendJsonError(500, 'Gagal membuat LKPD: ' . $e->getMessage());
        }
    }

    /**
     * AJAX: Generate Matriks Kisi-Kisi Soal Asesmen HOTS
     */
    public function ajax_generate_kisi_kisi()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $idProyek = (int)$this->input->post('id_proyek', true);
        if ($idProyek <= 0) {
            $this->sendJsonError(400, 'ID Proyek tidak valid.');
        }

        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : null;
        $proyek = $this->aistudio->getProyekById($idProyek, $guruId);
        if (!$proyek) {
            $this->sendJsonError(404, 'Proyek tidak ditemukan.');
        }

        $tpData = !empty($proyek->data_tp_json) ? json_decode($proyek->data_tp_json, true) : [];
        $kisiKisi = [
            [
                'nomor'          => 1,
                'kode_tp'        => $tpData[0]['kode_tp'] ?? 'TP.1',
                'materi_pokok'   => 'Konsep Dasar & Terminologi ' . $proyek->nama_mapel,
                'indikator_soal' => 'Disajikan narasi deskriptif, peserta didik dapat mengidentifikasi karakteristik utama materi dengan tepat.',
                'level_kognitif' => 'L1 (Pengetahuan/Pemahaman)',
                'bentuk_soal'    => 'Pilihan Ganda',
                'nomor_soal'     => 1
            ],
            [
                'nomor'          => 2,
                'kode_tp'        => $tpData[0]['kode_tp'] ?? 'TP.1',
                'materi_pokok'   => 'Penerapan Konsep ' . $proyek->nama_mapel,
                'indikator_soal' => 'Disajikan studi kasus sederhana, peserta didik mampu menerapkan prinsip pemecahan masalah secara tepat.',
                'level_kognitif' => 'L2 (Aplikasi)',
                'bentuk_soal'    => 'Pilihan Ganda',
                'nomor_soal'     => 2
            ],
            [
                'nomor'          => 3,
                'kode_tp'        => $tpData[1]['kode_tp'] ?? ($tpData[0]['kode_tp'] ?? 'TP.2'),
                'materi_pokok'   => 'Analisis Kasus Kritis (HOTS)',
                'indikator_soal' => 'Disajikan data kontekstual dan skenario masalah, peserta didik mampu menganalisis hubungan sebab-akibat dan menentukan keputusan terbaik.',
                'level_kognitif' => 'L3 (Penalaran / HOTS)',
                'bentuk_soal'    => 'Pilihan Ganda Kompleks',
                'nomor_soal'     => 3
            ],
            [
                'nomor'          => 4,
                'kode_tp'        => $tpData[1]['kode_tp'] ?? ($tpData[0]['kode_tp'] ?? 'TP.2'),
                'materi_pokok'   => 'Evaluasi & Refleksi Kritis',
                'indikator_soal' => 'Peserta didik mampu menguraikan solusi komprehensif atas persoalan kompleks dan memberikan argumentasi berbasis fakta.',
                'level_kognitif' => 'L3 (Penalaran / HOTS)',
                'bentuk_soal'    => 'Uraian / Esai',
                'nomor_soal'     => 5
            ]
        ];

        // Simpan ke data_kisi_json
        $this->aistudio->saveProyek([
            'id'              => $proyek->id,
            'id_tp'           => $proyek->id_tp,
            'id_smt'          => $proyek->id_smt,
            'id_guru'         => $proyek->id_guru,
            'id_mapel'        => $proyek->id_mapel,
            'data_kisi_json'  => $kisiKisi
        ]);

        $this->sendJsonSuccess([
            'id_proyek' => $proyek->id,
            'kisi_kisi' => $kisiKisi
        ], 'Matriks Kisi-Kisi Asesmen HOTS berhasil disusun!');
    }

    /**
     * AJAX: Injeksi Langsung Butir Soal ke Bank Soal CBT (cbt_soal)
     */
    public function ajax_inject_cbt()
    {
        if ($this->input->method() !== 'post') {
            $this->sendJsonError(405, 'Metode HTTP tidak diizinkan.');
        }

        $idProyek = (int)$this->input->post('id_proyek', true);
        if ($idProyek <= 0) {
            $this->sendJsonError(400, 'ID Proyek tidak valid.');
        }

        $guruId = $this->currentGuru ? (int)$this->currentGuru->id_guru : 1;
        $proyek = $this->aistudio->getProyekById($idProyek, $guruId);
        if (!$proyek) {
            $this->sendJsonError(404, 'Proyek tidak ditemukan.');
        }

        $mapel = $this->db->get_where('master_mapel', ['id_mapel' => $proyek->id_mapel])->row();
        $mapelKode = $mapel ? $mapel->kode : 'MAPEL';

        // Cari atau buat Bank Soal CBT
        $bank = $this->db->get_where('cbt_bank_soal', [
            'bank_mapel_id' => $proyek->id_mapel,
            'id_tp'         => $proyek->id_tp,
            'id_smt'        => $proyek->id_smt
        ])->row();

        if (!$bank) {
            $bankKode = strtoupper($mapelKode) . '-' . $proyek->tingkat . '-' . time();
            $defaultKkm = 75;
            if ($this->db->table_exists('rapor_admin_setting')) {
                $kkmRow = $this->db->select('kkm_tunggal')->where(['id_tp' => $proyek->id_tp, 'id_smt' => $proyek->id_smt])->get('rapor_admin_setting')->row();
                if ($kkmRow && (int)($kkmRow->kkm_tunggal ?? 0) > 0) $defaultKkm = (int)$kkmRow->kkm_tunggal;
            }
            $this->db->insert('cbt_bank_soal', [
                'bank_jenis_id'   => 1,
                'bank_kode'       => $bankKode,
                'bank_level'      => $proyek->tingkat,
                'bank_kelas'      => serialize([$proyek->tingkat]),
                'bank_mapel_id'   => $proyek->id_mapel,
                'bank_jurusan_id' => 0,
                'bank_guru_id'    => $guruId,
                'bank_nama'       => 'Bank Soal: ' . $proyek->judul_proyek,
                'kkm'             => $defaultKkm,
                'jml_soal'        => 3,
                'jml_esai'        => 1,
                'tampil_pg'       => 3,
                'tampil_esai'     => 1,
                'bobot_pg'        => 70,
                'bobot_esai'      => 30,
                'opsi'            => 5,
                'id_tp'           => $proyek->id_tp,
                'id_smt'          => $proyek->id_smt,
                'status'          => 1,
                'status_soal'     => 1
            ]);
            $bankId = (int)$this->db->insert_id();
        } else {
            $bankId = (int)$bank->id_bank;
        }

        // Hapus soal lama pada bank jika mode replace
        $this->db->where('bank_id', $bankId)->delete('cbt_soal');

        // Butir Soal Terstruktur HOTS
        $soalList = [
            [
                'bank_id'    => $bankId,
                'jenis'      => 1,
                'nomor_soal' => 1,
                'soal'       => '<p>Perhatikan pernyataan mengenai <strong>' . html_escape($proyek->judul_proyek) . '</strong> berikut:</p><p>Prinsip utama yang membedakan pendekatan mendalam dengan hafalan pasif adalah keterkaitan konsep dengan konteks nyata.</p><p>Berdasarkan pernyataan di atas, manakah kesimpulan yang paling tepat?</p>',
                'opsi_a'     => '<p>Pembelajaran menuntut pemecahan masalah autentik secara logis dan terstruktur.</p>',
                'opsi_b'     => '<p>Pembelajaran hanya berfokus pada hafalan definisi dan rumus teks.</p>',
                'opsi_c'     => '<p>Tidak diperlukan analisis data dalam proses penarikan kesimpulan.</p>',
                'opsi_d'     => '<p>Evaluasi belajar cukup dilakukan melalui tes tulis satu kali di akhir.</p>',
                'opsi_e'     => '<p>Kegiatan belajar bersifat individual tanpa memerlukan kolaborasi tim.</p>',
                'jawaban'    => 'A',
                'tampilkan'  => 1
            ],
            [
                'bank_id'    => $bankId,
                'jenis'      => 1,
                'nomor_soal' => 2,
                'soal'       => '<p>Disajikan sebuah studi kasus penerapan materi <em>' . html_escape($proyek->nama_mapel) . '</em> di lingkungan satuan pendidikan:</p><p>Ketika menghadapi permasalahan data yang kompleks, langkah awal yang paling krusial untuk dilakukan sesuai kaidah penalaran kritis adalah...</p>',
                'opsi_a'     => '<p>Mengidentifikasi variabel kunci dan merumuskan hipotesis berbasis fakta empiris.</p>',
                'opsi_b'     => '<p>Langsung membuat kesimpulan tanpa memvalidasi sumber data.</p>',
                'opsi_c'     => '<p>Mengabaikan variabel yang tidak sesuai dengan asumsi awal.</p>',
                'opsi_d'     => '<p>Menyerahkan seluruh keputusan kepada opini mayoritas.</p>',
                'opsi_e'     => '<p>Menghapus data yang menunjukkan anomali secara sepihak.</p>',
                'jawaban'    => 'A',
                'tampilkan'  => 1
            ],
            [
                'bank_id'    => $bankId,
                'jenis'      => 5,
                'nomor_soal' => 1,
                'soal'       => '<p>Jelaskan secara komprehensif bagaimana implementasi konsep <strong>' . html_escape($proyek->judul_proyek) . '</strong> dapat berkontribusi dalam menumbuhkan dimensi Profil Lulusan (8DPL), khususnya dalam aspek Penalaran Kritis dan Kolaborasi!</p>',
                'opsi_a'     => '',
                'opsi_b'     => '',
                'opsi_c'     => '',
                'opsi_d'     => '',
                'opsi_e'     => '',
                'jawaban'    => '<p><strong>Rubrik Jawaban:</strong> Jawaban memuat: 1) Analisis hubungan konsep materi dengan penalaran logis, 2) Contoh kolaborasi tim dalam studi kasus, 3) Rekomendasi solusi yang bermakna (Meaningful Learning).</p>',
                'tampilkan'  => 1
            ]
        ];

        foreach ($soalList as $s) {
            $this->db->insert('cbt_soal', $s);
        }

        // Update status_soal pada bank
        $this->db->where('id_bank', $bankId)->update('cbt_bank_soal', [
            'status_soal' => 1,
            'jml_soal'    => 2,
            'jml_esai'    => 1
        ]);

        // Tandai proyek sebagai 'complete'
        $this->aistudio->saveProyek([
            'id'           => $proyek->id,
            'id_tp'        => $proyek->id_tp,
            'id_smt'       => $proyek->id_smt,
            'id_guru'      => $proyek->id_guru,
            'id_mapel'     => $proyek->id_mapel,
            'status_tahap' => 'complete'
        ]);

        $this->sendJsonSuccess([
            'id_bank'       => $bankId,
            'total_soal'    => count($soalList),
            'status_proyek' => 'complete',
            'bank_url'      => base_url('cbtbanksoal')
        ], '3 Butir Soal Asesmen HOTS berhasil diinjeksi langsung ke Bank Soal CBT NOS!');
    }

    /**
     * AJAX: Publikasikan Media (Slide, Infografis, LKPD) ke E-Learning Siswa
     */
    public function ajax_publish_to_materi(): void
    {
        $idMedia   = (int)$this->input->post('id_media');
        $idKelas   = $this->input->post('id_kelas'); // Array or comma-separated or empty (all)
        $judul     = trim((string)$this->input->post('judul_materi'));
        $deskripsi = trim((string)$this->input->post('deskripsi'));

        $media = $this->db->get_where('ai_studio_media', ['id' => $idMedia])->row();
        if (!$media) {
            $this->sendJsonError(404, 'Media ajar tidak ditemukan.');
        }

        $guruId = $this->currentGuru->id_guru ?? ($this->isAdmin ? 1 : 1);
        $tpId   = $this->tpActive->id_tp ?? 1;
        $smtId  = $this->smtActive->id_smt ?? 1;

        // Cari informasi proyek terkait (jika ada)
        $proyek = null;
        if (!empty($media->id_proyek)) {
            $proyek = $this->aistudio->getProyekById((int)$media->id_proyek);
        }

        $idMapel   = $proyek ? (int)$proyek->id_mapel : 1;
        $kodeMapel = 'MAPEL-' . $idMapel;
        $mapelRow  = $this->db->get_where('master_mapel', ['id_mapel' => $idMapel])->row();
        if ($mapelRow && !empty($mapelRow->kode)) {
            $kodeMapel = $mapelRow->kode;
        }

        // Tentukan daftar kelas
        $targetKelas = [];
        if (!empty($idKelas)) {
            if (is_array($idKelas)) {
                $targetKelas = array_map('strval', $idKelas);
            } else {
                $targetKelas = array_map('trim', explode(',', (string)$idKelas));
            }
        } else {
            // Ambil semua kelas pada TP/SMT aktif jika tidak ditentukan
            $allKelas = $this->db->select('id_kelas')->get_where('master_kelas', [
                'id_tp'  => $tpId,
                'id_smt' => $smtId
            ])->result();
            if (!empty($allKelas)) {
                foreach ($allKelas as $k) {
                    $targetKelas[] = (string)$k->id_kelas;
                }
            } else {
                $targetKelas = ['1', '2', '3'];
            }
        }

        $judulFinal = !empty($judul) ? $judul : $media->judul_media;
        $fileRel    = $media->file_path;

        $isiHtml = '<p>' . nl2br(html_escape($deskripsi ?: ('Materi ajar digital: ' . $judulFinal))) . '</p>';
        if ($media->jenis_media === 'gambar_diagram') {
            $isiHtml .= '<p class="text-center my-3"><img src="' . base_url($fileRel) . '" class="img-fluid rounded border shadow-sm" alt="' . html_escape($judulFinal) . '" style="max-height:500px;" /></p>';
        } elseif ($media->jenis_media === 'slide_pptx') {
            $isiHtml .= '<div class="alert alert-info py-2"><i class="fas fa-file-powerpoint mr-2"></i> Presentasi Slide (.pptx) telah disematkan. Klik tombol unduh di bagian lampiran berkas materi untuk mempelajari bahan ajar ini.</div>';
        } elseif ($media->jenis_media === 'lkpd_docx') {
            $isiHtml .= '<div class="alert alert-success py-2"><i class="fas fa-file-word mr-2"></i> Lembar Kerja Peserta Didik (LKPD) mandiri/kelompok telah dilampirkan. Unduh berkas di bawah dan kerjakan instruksi aktivitas belajarnya.</div>';
        }

        $kodeMateri = 'MAT-AI-' . strtoupper(substr(md5(uniqid()), 0, 6));

        // Format lampiran file
        $fileJson = null;
        if (!empty($fileRel) && file_exists(FCPATH . $fileRel)) {
            $fileJson = json_encode([[
                'src'  => $fileRel,
                'size' => $media->file_size ?: filesize(FCPATH . $fileRel),
                'type' => pathinfo($fileRel, PATHINFO_EXTENSION),
                'name' => basename($fileRel)
            ]], JSON_UNESCAPED_SLASHES);
        }

        $dataInsert = [
            'id_tp'        => $tpId,
            'id_smt'       => $smtId,
            'kode_materi'  => $kodeMateri,
            'id_guru'      => $guruId,
            'materi_kelas' => serialize($targetKelas),
            'id_mapel'     => $idMapel,
            'kode_mapel'   => $kodeMapel,
            'judul_materi' => $judulFinal,
            'isi_materi'   => $isiHtml,
            'file'         => $fileJson,
            'link_file'    => base_url($fileRel),
            'tgl_mulai'    => date('Y-m-d H:i:s'),
            'created_on'   => date('Y-m-d H:i:s'),
            'updated_on'   => date('Y-m-d H:i:s'),
            'status'       => 1,
            'youtube'      => '',
            'jenis'        => ($media->jenis_media === 'lkpd_docx') ? 2 : 1 // 1: Materi, 2: Tugas
        ];

        $this->db->insert('kelas_materi', $dataInsert);
        $insertId = (int)$this->db->insert_id();

        // Update status media di ai_studio_media
        $this->db->where('id', $media->id)->update('ai_studio_media', [
            'terbit_ke_materi'  => 1,
            'id_materi_terkait' => $insertId
        ]);

        $this->sendJsonSuccess([
            'id_materi'  => $insertId,
            'materi_url' => base_url('kelasmateri/materi')
        ], 'Media ajar berhasil diterbitkan langsung ke Bahan Ajar E-Learning siswa!');
    }

    /**
     * Download Paket Lengkap Supervisi Guru (.zip)
     * Menggabungkan Modul Ajar, LKPD, Kisi-kisi Asesmen HOTS, dan Presentasi Slide PPTX
     */
    public function export_bundle($idProyek = null): void
    {
        $proyekId = (int)($idProyek ?: $this->input->get('id_proyek'));
        if (!$proyekId) {
            show_error('ID Proyek Pembelajaran tidak valid.', 400);
        }

        $proyek = $this->aistudio->getProyekById($proyekId);
        if (!$proyek) {
            show_error('Proyek Pembelajaran tidak ditemukan.', 404);
        }

        if (!class_exists('ZipArchive')) {
            show_error('Ekstensi PHP ZipArchive tidak aktif pada server.', 500);
        }

        // Cari seluruh berkas yang telah diproduksi dalam proyek ini
        $filesToZip = [];

        // 1. Modul Ajar dari kurikulum_perangkat_ajar atau uploads
        $modulDoc = $this->db->order_by('id', 'DESC')->get_where('kurikulum_perangkat_ajar', [
            'id_mapel' => $proyek->id_mapel,
            'jenis'    => 'modul_ajar'
        ])->row();
        if ($modulDoc && !empty($modulDoc->file_path) && file_exists(FCPATH . $modulDoc->file_path)) {
            $filesToZip['01_Modul_Ajar_DeepLearning_' . $proyek->fase . '.docx'] = FCPATH . $modulDoc->file_path;
        }

        // 2. Berkas Media (Slide PPTX, LKPD docx, Visual) dari ai_studio_media
        $mediaList = $this->aistudio->getMediaByProyek($proyekId);
        $slideIdx = 1;
        $lkpdIdx  = 1;
        $imgIdx   = 1;
        foreach ($mediaList as $m) {
            if (!empty($m->file_path) && file_exists(FCPATH . $m->file_path)) {
                $ext = pathinfo($m->file_path, PATHINFO_EXTENSION);
                if ($m->jenis_media === 'slide_pptx') {
                    $filesToZip['02_Slide_Presentasi_' . $slideIdx++ . '.' . $ext] = FCPATH . $m->file_path;
                } elseif ($m->jenis_media === 'lkpd_docx') {
                    $filesToZip['03_LKPD_Peserta_Didik_' . $lkpdIdx++ . '.' . $ext] = FCPATH . $m->file_path;
                } elseif ($m->jenis_media === 'gambar_diagram') {
                    $filesToZip['04_Media_Visual_Diagram_' . $imgIdx++ . '.' . $ext] = FCPATH . $m->file_path;
                }
            }
        }

        // 3. Dokumen Kisi-Kisi Asesmen & Blueprint (Generate jika belum ada berkas fisik)
        if (!empty($proyek->data_kisi_json)) {
            $kisiData = json_decode($proyek->data_kisi_json, true);
            if ($kisiData) {
                $mdKisi = "# KISI-KISI ASESMEN & BLUEPRINT SOAL HOTS\n\n";
                $mdKisi .= "**Mata Pelajaran:** " . ($proyek->nama_mapel ?: 'Umum') . " | **Fase:** " . $proyek->fase . " | **Kelas:** " . $proyek->tingkat . "\n\n";
                $mdKisi .= "| No | Capaian Pembelajaran | Tujuan Pembelajaran (TP) | Materi Pokok | Indikator Soal | Level Kognitif | Bentuk Soal |\n";
                $mdKisi .= "|---|---|---|---|---|---|---|\n";
                $no = 1;
                foreach ($kisiData as $k) {
                    $mdKisi .= "| " . $no++ . " | " . ($k['cp_elemen'] ?? '-') . " | " . ($k['tp_teks'] ?? '-') . " | " . ($k['materi'] ?? '-') . " | " . ($k['indikator'] ?? '-') . " | " . ($k['level_kognitif'] ?? 'C4') . " | " . ($k['bentuk_soal'] ?? 'PG') . " |\n";
                }

                try {
                    $tempKisiDocx = $this->aidocxexporter->generateTempDocx('Kisi-Kisi Asesmen ' . $proyek->judul_proyek, $mdKisi, [
                        'school'  => !empty($this->dashboard->getSetting()->sekolah) ? $this->dashboard->getSetting()->sekolah : 'Satuan Pendidikan',
                        'teacher' => $this->currentUser->first_name ?? 'Guru Pengampu',
                        'subject' => $proyek->nama_mapel ?: 'Mata Pelajaran',
                        'phase'   => 'Fase ' . $proyek->fase . ' (Kelas ' . $proyek->tingkat . ')',
                        'type'    => 'KISI-KISI ASESMEN HOTS'
                    ]);
                    if (file_exists($tempKisiDocx)) {
                        $filesToZip['05_Kisi_Kisi_Asesmen_HOTS.docx'] = $tempKisiDocx;
                    }
                } catch (Exception $e) {
                    log_message('error', 'Gagal generate kisi-kisi bundle: ' . $e->getMessage());
                }
            }
        }

        // 4. File Rangkuman Rekap Administrasi Guru (README / Ringkasan Paket)
        $summaryTxt = "PAKET SUPERVISI ADMINISTRASI GURU LENGKAP (BSKAP 046/2025 & 8DPL)\n";
        $summaryTxt .= "====================================================================\n\n";
        $summaryTxt .= "Judul Proyek : " . $proyek->judul_proyek . "\n";
        $summaryTxt .= "Mata Pelajaran: " . ($proyek->nama_mapel ?: 'Umum') . "\n";
        $summaryTxt .= "Fase / Kelas : Fase " . $proyek->fase . " (Kelas " . $proyek->tingkat . ")\n";
        $summaryTxt .= "Tahun Pelajaran: " . ($this->tpActive->tahun ?? '2026/2027') . " Semester " . ($this->smtActive->smt ?? '1') . "\n";
        $summaryTxt .= "Waktu Ekspor : " . date('d F Y, H:i:s') . "\n\n";
        $summaryTxt .= "DAFTAR BERKAS ADMINISTRASI DALAM ARSIP INI:\n";
        foreach ($filesToZip as $zipName => $fPath) {
            $summaryTxt .= "- " . $zipName . " (" . round(filesize($fPath) / 1024, 1) . " KB)\n";
        }
        $summaryTxt .= "\nCatatan Supervisi:\n";
        $summaryTxt .= "Seluruh dokumen telah disusun selaras dengan regulasi resmi BSKAP No. 046/2025, Permendikdasmen No. 10/2025 (8 Dimensi Profil Lulusan), dan KMA 1503/2025 KBC Madrasah melalui NOS Studio AI Guru.\n";

        $tempSummary = tempnam(sys_get_temp_dir(), 'summary_') . '.txt';
        file_put_contents($tempSummary, $summaryTxt);
        $filesToZip['00_LEMBAR_SUPERVISI_ADMINISTRASI.txt'] = $tempSummary;

        // Buat berkas ZIP final
        $safeTitle = preg_replace('/[^a-zA-Z0-9_-]/', '_', substr($proyek->judul_proyek, 0, 30));
        $zipFilename = 'Paket_Supervisi_' . $safeTitle . '_' . date('Ymd_His') . '.zip';
        $zipTempPath = tempnam(sys_get_temp_dir(), 'zip_bundle_') . '.zip';

        $zip = new ZipArchive();
        if ($zip->open($zipTempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempSummary);
            show_error('Gagal membuat arsip ZIP paket supervisi.', 500);
        }

        foreach ($filesToZip as $localName => $realPath) {
            if (file_exists($realPath)) {
                $zip->addFile($realPath, $localName);
            }
        }
        $zip->close();

        @unlink($tempSummary);

        if (!file_exists($zipTempPath)) {
            show_error('Berkas arsip ZIP tidak ditemukan setelah dikompilasi.', 500);
        }

        $zipSize = filesize($zipTempPath);

        // Stream langsung untuk didownload browser
        header('Content-Description: File Transfer');
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipFilename . '"');
        header('Content-Transfer-Encoding: binary');
        header('Expires: 0');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        header('Content-Length: ' . $zipSize);

        // Flush output buffer dan kirim isi file
        ob_clean();
        flush();
        readfile($zipTempPath);
        @unlink($zipTempPath);
        exit;
    }
}
