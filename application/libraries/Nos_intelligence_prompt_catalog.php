<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Canonical catalog of external platform profiles, categories, rubric weights,
 * and default global blueprints for NOS Intelligence Prompt.
 */
class Nos_intelligence_prompt_catalog
{
    public const ADDON_KEY = 'intelligence_prompt';
    public const PROVISIONAL_THRESHOLD = 85;

    public static function externalPlatforms(): array
    {
        return [
            [
                'code' => 'canva',
                'name' => 'Canva (Presentasi, Infografis & Lembar Kerja Visual)',
                'short_name' => 'Canva',
                'artifact_types' => ['Slide Presentasi Canva', 'Infografis Materi', 'Poster Edukasi Kelas', 'Lembar Kerja Visual'],
                'best_for' => 'Membuat slide ajar visual, infografis ringkasan konsep, poster kelas, dan lembar aktivitas visual di Canva Magic Design / Docs to Deck.',
                'format_contract' => 'Susun output per halaman/slide bernomor dengan Judul Ringkas (maks. 8 kata), Poin Inti Siswa (maks. 35 kata/slide), Arahan Elemen Visual/Ikon Pendidikan, Hierarki Warna Ramah Kelas, serta Catatan Penjelasan Guru.',
            ],
            [
                'code' => 'capcut',
                'name' => 'CapCut (Video Tutorial & Micro-Learning Guru)',
                'short_name' => 'CapCut',
                'artifact_types' => ['Video Tutorial Pembelajaran', 'Reels/Shorts Edukasi Konsep', 'Video Eksperimen / Demonstrasi'],
                'best_for' => 'Menghasilkan naskah AI Writer, storyboard scene-by-scene, voiceover guru, teks layar, dan arahan B-roll untuk video tutorial pembelajaran di CapCut.',
                'format_contract' => 'Susun tabel/blok Scene-by-Scene berurutan memuat: Durasi (detik), Hook/Tujuan Adegan, Naskah Voiceover Guru (bahasa lisan natural), Visual/B-Roll/Rekam Layar, Teks Highlight di Layar (maks. 6 kata), dan Pertanyaan Refleksi Penutup.',
            ],
            [
                'code' => 'omni_llm',
                'name' => 'Omni / ChatGPT / Claude / Gemini (Materi DOCX & LKPD)',
                'short_name' => 'Omni / LLM',
                'artifact_types' => ['Materi Ajar Mendalam (.docx)', 'Modul Ajar Lengkap', 'LKPD & Aktivitas Siswa', 'Studi Kasus & Rubrik Penilaian'],
                'best_for' => 'Menghasilkan dokumen bahan ajar komprehensif siap salin ke Microsoft Word (.docx) atau Google Docs melalui Omni, ChatGPT, Claude, atau Gemini.',
                'format_contract' => 'Susun dokumen terstruktur dengan Heading H1–H3 siap konversi .docx, mencakup Identitas Kurikulum, Pemantik Kontekstual, Uraian Materi Bertahap, Contoh Nyata, Aktivitas/Latihan Terukur sesuai TP, dan Rubrik Penilaian.',
            ],
            [
                'code' => 'slides_ppt',
                'name' => 'Gamma / Copilot PPT / Slides AI (Deck Presentasi .pptx)',
                'short_name' => 'PPT / Gamma',
                'artifact_types' => ['Deck Presentasi .pptx per Pertemuan', 'Slide Review & Pengayaan', 'Presentasi Proyek 8DPL'],
                'best_for' => 'Menghasilkan kerangka deck presentasi .pptx terstruktur sesuai alokasi JP, alur Apersepsi–Inti–Refleksi, dan Speaker Notes Guru.',
                'format_contract' => 'Susun outline Slide 1 s.d. N menggunakan pemisah "---" antar-slide; setiap slide memiliki Judul Konseptual, 3–4 Bullet Padat, Saran Diagram/Tabel, dan Speaker Notes Guru untuk memandu diskusi kelas.',
            ],
            [
                'code' => 'visual_edu',
                'name' => 'Visual & Diagram Edu AI (Ilustrasi & Peta Konsep)',
                'short_name' => 'Visual Edu',
                'artifact_types' => ['Ilustrasi Konsep Sains/Sosial', 'Diagram Alur Pembelajaran', 'Peta Konsep Materi'],
                'best_for' => 'Menghasilkan prompt visual presisi tinggi untuk membuat gambar ilustrasi materi, diagram proses, atau peta konsep yang aman bagi peserta didik.',
                'format_contract' => 'Susun Deskripsi Subjek Pendidikan Utama, Komposisi & Tata Letak Edukatif, Gaya Visual Bersih (flat educational diagram / textbook illustration), Label Kunci yang Perlu Ditampilkan, serta Batasan Keamanan Visual Sekolah.',
            ],
        ];
    }

    public static function categories(): array
    {
        return [
            ['code' => 'bahan_ajar_docx', 'label' => 'Bahan & Materi Ajar (.docx)'],
            ['code' => 'slide_presentasi', 'label' => 'Slide Presentasi Ajar (.pptx / Canva)'],
            ['code' => 'video_tutorial', 'label' => 'Video Tutorial Pembelajaran (CapCut)'],
            ['code' => 'lkpd_aktivitas', 'label' => 'LKPD & Lembar Aktivitas Siswa'],
            ['code' => 'infografis_visual', 'label' => 'Infografis & Visual Konsep'],
            ['code' => 'asesmen_rubrik', 'label' => 'Kisi-Kisi, Studi Kasus & Rubrik'],
            ['code' => 'perencanaan_kbm', 'label' => 'Diferensiasi KBM (CP/TP/ATP/Promes)'],
        ];
    }

    public static function rubricCriteria(): array
    {
        return [
            ['key' => 'intent_alignment', 'label' => 'Kesesuaian Tujuan Ajar (Intent Alignment)', 'weight' => 20],
            ['key' => 'educational_accuracy', 'label' => 'Ketepatan Pedagogis & Kurikulum', 'weight' => 20],
            ['key' => 'context_completeness', 'label' => 'Kelengkapan Konteks (CP/TP/ATP/Prota/Promes)', 'weight' => 15],
            ['key' => 'clarity', 'label' => 'Kejelasan & Keterukuran Instruksi', 'weight' => 15],
            ['key' => 'output_contract', 'label' => 'Kontrak Format Platform Eksternal', 'weight' => 15],
            ['key' => 'constraints', 'label' => 'Batasan Etika, Bahasa & Privasi Siswa', 'weight' => 10],
            ['key' => 'reusability', 'label' => 'Kemudahan Pakai Ulang (Reusability)', 'weight' => 5],
        ];
    }

    public static function defaultGlobalBlueprints(): array
    {
        return [
            [
                'blueprint_code' => 'BP-CANVA-SLIDE-AJAR',
                'title' => 'Canva Deck Bahan Ajar Interaktif Berbasis TP & 8DPL',
                'category' => 'slide_presentasi',
                'target_platform' => 'canva',
                'jenjang_scope' => 'all',
                'description' => 'Menghasilkan prompt siap tempel ke Canva untuk menyusun slide materi ajar visual lengkap dengan pemantik, eksplorasi konsep, kuis cepat, dan refleksi.',
                'system_instruction' => 'Fokus pada keterbacaan proyektor kelas, maksimal 35 kata per slide, dan petunjuk visual konkret di setiap slide.',
                'output_contract' => '8–12 Slide bernomor: [Judul Slide] | [3 Poin Inti] | [Saran Visual/Diagram Canva] | [Catatan Guru].',
            ],
            [
                'blueprint_code' => 'BP-CANVA-INFOGRAFIS',
                'title' => 'Canva Infografis Ringkasan Materi & Peta Konsep',
                'category' => 'infografis_visual',
                'target_platform' => 'canva',
                'jenjang_scope' => 'all',
                'description' => 'Menyusun prompt infografis vertikal/poster kelas di Canva yang merangkum konsep esensial CP/TP secara sistematis dan mudah diingat siswa.',
                'system_instruction' => 'Bagi infografis menjadi 5 zona visual berurutan dari definisi inti hingga contoh penerapan nyata.',
                'output_contract' => 'Header Judul + 5 Blok Zona Visual + Callout Fakta Kunci + Checklist Pemahaman Siswa.',
            ],
            [
                'blueprint_code' => 'BP-CAPCUT-TUTORIAL',
                'title' => 'CapCut Naskah & Storyboard Video Tutorial Pembelajaran',
                'category' => 'video_tutorial',
                'target_platform' => 'capcut',
                'jenjang_scope' => 'all',
                'description' => 'Menyusun naskah voiceover dan storyboard detik-demi-detik untuk video tutorial guru berdurasi 2–5 menit di CapCut yang selaras dengan TP/ATP.',
                'system_instruction' => 'Gunakan bahasa tutur guru yang hangat, jelas, bertempo terukur, dengan pembuka kontekstual 15 detik pertama.',
                'output_contract' => 'Tabel Scene-by-Scene: [Waktu] | [Tujuan Pedagogis] | [Naskah Voiceover] | [Visual/B-Roll/Layar] | [Teks Highlight CapCut].',
            ],
            [
                'blueprint_code' => 'BP-CAPCUT-MICRO',
                'title' => 'CapCut Micro-Learning 60–90 Detik Penguatan Konsep Sulit',
                'category' => 'video_tutorial',
                'target_platform' => 'capcut',
                'jenjang_scope' => 'all',
                'description' => 'Prompt video pendek vertikal (60–90 detik) untuk meluruskan miskonsepsi siswa pada topik tertentu di CapCut.',
                'system_instruction' => 'Mulai dari miskonsepsi umum siswa, tunjukkan pembuktian singkat, lalu tutup dengan 1 tantangan cepat.',
                'output_contract' => '5 Adegan Padat (Hook Miskonsepsi -> Fakta Konsep -> Contoh Kilat -> Rangkuman 1 Kalimat -> Tantangan Komentar/Kelas).',
            ],
            [
                'blueprint_code' => 'BP-OMNI-MATERI-DOCX',
                'title' => 'Omni/LLM Dokumen Materi Ajar Mendalam Siap Word (.docx)',
                'category' => 'bahan_ajar_docx',
                'target_platform' => 'omni_llm',
                'jenjang_scope' => 'all',
                'description' => 'Master prompt untuk menghasilkan naskah bahan ajar/modul bacaan lengkap siap konversi .docx yang tersambung ke CP, TP, ATP, Prota, dan Promes.',
                'system_instruction' => 'Susun uraian mendalam, akurat secara keilmuan, bertahap dari konkret ke abstrak, dilengkapi glosarium dan contoh lokal Indonesia.',
                'output_contract' => 'Dokumen Heading H1–H3: Identitas Ajar, Peta Konsep Teks, Pertanyaan Pemantik, Uraian Materi Mendalam, Contoh Kontekstual, Latihan Berjenjang, dan Glosarium.',
            ],
            [
                'blueprint_code' => 'BP-OMNI-LKPD-8DPL',
                'title' => 'Omni/LLM Lembar Kerja Peserta Didik (LKPD) Kontekstual',
                'category' => 'lkpd_aktivitas',
                'target_platform' => 'omni_llm',
                'jenjang_scope' => 'all',
                'description' => 'Menghasilkan prompt penyusunan LKPD kolaboratif/mandiri berbasis pemecahan masalah nyata beserta pedoman penskoran guru.',
                'system_instruction' => 'Pastikan instruksi kerja siswa operasional, memiliki ruang jawaban jelas, dan mengukur ketercapaian TP secara langsung.',
                'output_contract' => 'Dokumen LKPD: Petunjuk Belajar, Stimulus Masalah Kontekstual, Langkah Eksplorasi Siswa, Tabel/Pertanyaan Analisis, Kesimpulan Siswa, dan Rubrik Guru.',
            ],
            [
                'blueprint_code' => 'BP-PPT-GAMMA-DECK',
                'title' => 'Gamma / Copilot PPT Deck Presentasi KBM per Pertemuan',
                'category' => 'slide_presentasi',
                'target_platform' => 'slides_ppt',
                'jenjang_scope' => 'all',
                'description' => 'Prompt penyusunan slide .pptx siap pakai untuk 1 pertemuan penuh sesuai alokasi JP pada Promes/ATP lengkap dengan Speaker Notes.',
                'system_instruction' => 'Selaraskan alur slide dengan tahapan KBM (Pendahuluan/Apersepsi, Kegiatan Inti, Cek Pemahaman, Refleksi Penutup).',
                'output_contract' => 'Outline Slide dipisahkan "---" lengkap dengan Judul, Poin Materi, Aktivitas Interaktif Kelas, dan Speaker Notes Guru.',
            ],
            [
                'blueprint_code' => 'BP-OMNI-RUBRIK-HOTS',
                'title' => 'Omni/LLM Studi Kasus HOTS & Rubrik Penilaian Analitik',
                'category' => 'asesmen_rubrik',
                'target_platform' => 'omni_llm',
                'jenjang_scope' => 'all',
                'description' => 'Prompt untuk merancang soal studi kasus/proyek HOTS beserta rubrik penilaian analitik 4 level yang terikat indikator TP.',
                'system_instruction' => 'Hindari soal hafalan dangkal; gunakan stimulus autentik yang menuntut penalaran kritis sesuai level kognitif fase siswa.',
                'output_contract' => 'Kisi-kisi Indikator TP + Naskah Studi Kasus + Pertanyaan Berjenjang + Tabel Rubrik Analitik (Skor 1–4) + Pedoman Umpan Balik.',
            ],
            [
                'blueprint_code' => 'BP-VISUAL-DIAGRAM-KONSEP',
                'title' => 'Visual AI Ilustrasi Sains & Diagram Proses Pembelajaran',
                'category' => 'infografis_visual',
                'target_platform' => 'visual_edu',
                'jenjang_scope' => 'all',
                'description' => 'Prompt penghasil ilustrasi edukatif bersih untuk memperjelas mekanisme/siklus/konsep abstrak pada bahan ajar atau slide guru.',
                'system_instruction' => 'Utamakan akurasi representasi ilmiah, latar bersih untuk bahan cetak/proyektor, dan proporsi ramah anak sekolah.',
                'output_contract' => 'Prompt Visual Utama (ID & EN) + Komposisi Objek & Panah Alur + Gaya Ilustrasi Buku Ajar + Negative Constraints.',
            ],
        ];
    }

    public static function ensureGlobalBlueprintsTable($db): void
    {
        if (!$db) return;
        $db->query("CREATE TABLE IF NOT EXISTS `saas_prompt_global_blueprints` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `blueprint_code` VARCHAR(64) NOT NULL,
            `title` VARCHAR(190) NOT NULL,
            `category` VARCHAR(64) NOT NULL,
            `target_platform` VARCHAR(40) NOT NULL,
            `jenjang_scope` VARCHAR(40) NOT NULL DEFAULT 'all',
            `description` TEXT NULL,
            `system_instruction` TEXT NULL,
            `output_contract` TEXT NULL,
            `version` INT UNSIGNED NOT NULL DEFAULT 1,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_saas_prompt_bp_code` (`blueprint_code`),
            KEY `idx_saas_prompt_bp_active` (`is_active`, `target_platform`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $count = (int)$db->count_all('saas_prompt_global_blueprints');
        if ($count === 0) {
            foreach (self::defaultGlobalBlueprints() as $bp) {
                $db->insert('saas_prompt_global_blueprints', [
                    'blueprint_code' => $bp['blueprint_code'],
                    'title' => $bp['title'],
                    'category' => $bp['category'],
                    'target_platform' => $bp['target_platform'],
                    'jenjang_scope' => $bp['jenjang_scope'],
                    'description' => $bp['description'],
                    'system_instruction' => $bp['system_instruction'],
                    'output_contract' => $bp['output_contract'],
                    'version' => 1,
                    'is_active' => 1,
                ]);
            }
        }
    }
}
