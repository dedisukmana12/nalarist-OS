<?php defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$brandLogo = base_url('assets/img/brand-mark.svg');
$favicon   = base_url('assets/img/favicon.png');
$canonical = base_url('landing');
$waPrimaryUrl   = 'https://wa.me/6285175212285?text=' . rawurlencode('Halo Tim NOS (PT. Strazetta Teknologi Solusindo), kami ingin menjadwalkan demo dan konsultasi implementasi NOS untuk sekolah/madrasah kami.');
$waSecondaryUrl = 'https://wa.me/6285899936099?text=' . rawurlencode('Halo Tim NOS (PT. Strazetta Teknologi Solusindo), kami ingin berkonsultasi mengenai paket dan implementasi NOS.');
$screenBase     = base_url('assets/img/landing-screens/');
$demoHost       = defined('NOS_DEMO_HOST') && trim((string)NOS_DEMO_HOST) !== ''
    ? trim((string)NOS_DEMO_HOST)
    : (defined('NOS_DEMO_URL') && trim((string)NOS_DEMO_URL) !== ''
        ? (string)(parse_url((string)NOS_DEMO_URL, PHP_URL_HOST) ?: 'demo.yourdomain.com')
        : (defined('NOS_SAAS_BASE_DOMAIN') && trim((string)NOS_SAAS_BASE_DOMAIN) !== ''
            ? 'demo.' . trim((string)NOS_SAAS_BASE_DOMAIN)
            : 'demo.yourdomain.com'));
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>NOS (Nalarist Operating System) — Platform Operasional Sekolah &amp; Madrasah Terpadu</title>
    <meta name="description" content="NOS (Nalarist Operating System) oleh PT. Strazetta Teknologi Solusindo: sistem informasi sekolah &amp; madrasah terpadu, aplikasi Android berlogo sekolah, ExamBrowser CBT &amp; AI.">
    <meta name="keywords" content="aplikasi sekolah, sistem informasi sekolah, sistem informasi madrasah, aplikasi manajemen sekolah, software sekolah, aplikasi akademik sekolah, aplikasi CBT sekolah, exambrowser sekolah, aplikasi android sekolah, sistem absensi sekolah, digitalisasi sekolah">
    <link rel="canonical" href="<?= html_escape($canonical) ?>">
    <link rel="shortcut icon" href="<?= $favicon ?>" type="image/png">
    <meta property="og:type" content="website">
    <meta property="og:title" content="NOS (Nalarist Operating System) — Platform Operasional Sekolah & Madrasah Terpadu">
    <meta property="og:description" content="Kelola akademik, CBT + ExamBrowser siswa, aplikasi Android berlogo sekolah untuk sekolah & orang tua, presensi QR, keuangan, dan Managed AI bersama PT. Strazetta Teknologi Solusindo.">
    <meta property="og:url" content="<?= html_escape($canonical) ?>">
    <meta property="og:image" content="<?= $screenBase . 'demo-dashboard.png' ?>">

    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "Organization",
      "name": "PT. Strazetta Teknologi Solusindo",
      "brand": "NOS (Nalarist Operating System)",
      "url": <?= json_encode($canonical, JSON_UNESCAPED_SLASHES) ?>,
      "logo": <?= json_encode($brandLogo, JSON_UNESCAPED_SLASHES) ?>,
      "contactPoint": [
        {
          "@type": "ContactPoint",
          "telephone": "+62-851-7521-2285",
          "contactType": "sales",
          "areaServed": "ID",
          "availableLanguage": ["id"]
        },
        {
          "@type": "ContactPoint",
          "telephone": "+62-858-9993-6099",
          "contactType": "customer support",
          "areaServed": "ID",
          "availableLanguage": ["id"]
        }
      ]
    }
    </script>

    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/tokens.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/landing.css?v=20261126c') ?>">
</head>
<body class="nos-lp" id="beranda">
<a href="#main-content" class="lp-skip-link">Langsung ke konten utama</a>

<!-- SECTION 1: STICKY NAVIGATION HEADER -->
<header class="lp-header" role="banner">
    <div class="lp-container lp-header-inner">
        <a href="#beranda" class="lp-brand" aria-label="NOS Nalarist Operating System Beranda">
            <img src="<?= $brandLogo ?>" alt="Logo NOS Nalarist Operating System">
            <span>
                <span class="lp-brand-name">NOS</span>
                <span class="lp-brand-sub">Nalarist Operating System</span>
            </span>
        </a>

        <nav class="lp-nav" aria-label="Navigasi Utama">
            <a href="#beranda" class="is-active">Beranda</a>
            <a href="#platform">Platform</a>
            <a href="#ekosistem">Fitur</a>
            <a href="#solusi">Solusi</a>
            <a href="#implementasi">Implementasi</a>
            <a href="#harga">Harga</a>
            <a href="#tentang-nos">Tentang NOS</a>
            <a href="#faq">FAQ</a>
        </nav>

        <div class="lp-header-actions">
            <a href="<?= base_url('auth') ?>" class="lp-btn lp-btn-sm lp-btn-outline lp-hide-md">Login</a>
            <a href="#konsultasi-demo" class="lp-btn lp-btn-sm lp-btn-primary">Jadwalkan Demo</a>
            <button type="button" class="lp-menu-toggle" id="lpMenuBtn" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="lpMobileDrawer">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>

    <div class="lp-mobile-drawer" id="lpMobileDrawer">
        <nav aria-label="Navigasi Mobile">
            <a href="#beranda">Beranda</a>
            <a href="#platform">Platform</a>
            <a href="#ekosistem">Fitur</a>
            <a href="#solusi">Solusi</a>
            <a href="#implementasi">Implementasi</a>
            <a href="#harga">Harga</a>
            <a href="#tentang-nos">Tentang NOS</a>
            <a href="#faq">FAQ</a>
        </nav>
        <div class="lp-mobile-drawer-cta">
            <a href="<?= base_url('auth') ?>" class="lp-btn lp-btn-sm lp-btn-outline lp-btn-block">Login Portal</a>
            <a href="#konsultasi-demo" class="lp-btn lp-btn-sm lp-btn-primary lp-btn-block">Jadwalkan Demo</a>
        </div>
    </div>
</header>

<main id="main-content">

<!-- SECTION 2: HERO SECTION -->
<section class="lp-hero">
    <div class="lp-container lp-hero-grid">
        <div>
            <div class="lp-eyebrow"><i class="fas fa-layer-group"></i> Platform Operasional Sekolah &amp; Madrasah Terpadu</div>
            <h1 class="lp-h1">Digitalisasi Sekolah Tidak Harus Rumit. NOS Membantu dari Migrasi hingga Operasional.</h1>
            <p class="lp-lead">
                Seluruh operasional sekolah dan madrasah — akademik, CBT dengan <strong>ExamBrowser siswa</strong>, <strong>Aplikasi Android khusus berlogo sekolah</strong> untuk pihak sekolah &amp; orang tua, presensi QR <em>Double-Lock</em>, keuangan, hingga Managed AI — dalam satu ekosistem terpadu dengan pendampingan migrasi data, pelatihan online, dan layanan <em>after-sales</em>.
            </p>
            <div class="lp-hero-ctas">
                <a href="#konsultasi-demo" class="lp-btn lp-btn-primary"><i class="fas fa-calendar-check"></i> Jadwalkan Demo</a>
                <a href="#ekosistem" class="lp-btn lp-btn-outline"><i class="fas fa-th-large"></i> Lihat Fitur NOS</a>
            </div>
            <div class="lp-trust-line">
                <span><i class="fas fa-mobile-alt"></i> Aplikasi Android berlogo sekolah &amp; ExamBrowser</span>
                <span><i class="fas fa-database"></i> Database terisolasi per lembaga</span>
                <span><i class="fas fa-file-excel"></i> 1-Click Export RDM &amp; e-Rapor</span>
            </div>
        </div>

        <!-- Authentic Live Product Screenshot from NOS Demo Tenant -->
        <div class="lp-mockup-frame" aria-label="Tangkapan Layar Langsung Dashboard Utama NOS (Akun Demo)">
            <div class="lp-mockup-bar">
                <span class="lp-dots"><i></i><i></i><i></i></span>
                <span class="lp-mockup-url"><?= html_escape($demoHost) ?>/dashboard</span>
                <span class="lp-live-tag"><i class="fas fa-circle" style="font-size:0.5rem;margin-right:4px;"></i>Tangkapan Layar Live (Demo)</span>
            </div>
            <div class="lp-screen-img-wrap">
                <img src="<?= $screenBase . 'demo-dashboard.png' ?>" alt="Tangkapan layar langsung Dashboard Utama NOS (Akun Demo)" width="1440" height="900" class="lp-screen-img" fetchpriority="high">
            </div>
            <div class="lp-mock-caption">Tangkapan layar langsung antarmuka aktual dari akun Demo NOS (bukan data pelanggan nyata).</div>
        </div>
    </div>
</section>

<!-- SECTION 3: PROBLEM & SOLUTION (BEFORE vs AFTER) -->
<section id="platform" class="lp-section lp-section-white">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">Masalah Operasional &amp; Solusi</div>
            <h2 class="lp-h2">Dari Administrasi Terpecah Menuju Operasional Sekolah yang Terkendali</h2>
            <p class="lp-lead">Sekolah dan madrasah sering terhambat bukan karena kurang aplikasi, melainkan karena sistem yang terpisah-pisah dan minim pendampingan implementasi.</p>
        </div>

        <div class="lp-grid-2">
            <div class="lp-compare-col lp-compare-before">
                <div class="lp-h3" style="color:#991B1B;"><i class="fas fa-times-circle" style="margin-right:6px;"></i> Kondisi Umum Sebelum NOS</div>
                <ul class="lp-check-list">
                    <li><i class="fas fa-minus-circle" style="color:#DC2626;"></i><span><strong>Data tersebar di banyak spreadsheet:</strong> data siswa, kelas, nilai, dan tagihan harus diinput berulang kali.</span></li>
                    <li><i class="fas fa-minus-circle" style="color:#DC2626;"></i><span><strong>Akademik &amp; CBT terpisah:</strong> nilai ujian harus disalin manual ke rekap nilai, RDM, atau e-Rapor.</span></li>
                    <li><i class="fas fa-minus-circle" style="color:#DC2626;"></i><span><strong>Pantauan presensi terbatas di gerbang:</strong> sulit mendeteksi siswa keluar tanpa izin atau kelas kosong tanpa guru.</span></li>
                    <li><i class="fas fa-minus-circle" style="color:#DC2626;"></i><span><strong>Beban dokumentasi pimpinan tinggi:</strong> laporan Wakil Kepala, inventaris, dan administrasi masih manual.</span></li>
                    <li><i class="fas fa-minus-circle" style="color:#DC2626;"></i><span><strong>Komunikasi orang tua lambat:</strong> orang tua baru mengetahui keterlambatan atau ketidakhadiran saat evaluasi bulanan.</span></li>
                    <li><i class="fas fa-minus-circle" style="color:#DC2626;"></i><span><strong>Migrasi &amp; pelatihan membingungkan:</strong> operator sering dilepas sendiri setelah membeli software.</span></li>
                </ul>
            </div>

            <div class="lp-compare-col lp-compare-after">
                <div class="lp-h3" style="color:#047857;"><i class="fas fa-check-circle" style="margin-right:6px;"></i> Operasional Terpadu Bersama NOS</div>
                <ul class="lp-check-list">
                    <li><i class="fas fa-check-circle" style="color:#047857;"></i><span><strong>Satu database terisolasi per lembaga:</strong> biodata siswa, rombel, guru, dan akun terhubung di seluruh modul.</span></li>
                    <li><i class="fas fa-check-circle" style="color:#047857;"></i><span><strong>CBT, nilai &amp; 1-Click Export .xlsx:</strong> hasil ujian CBT dan rapor dapat langsung diekspor ke format RDM &amp; e-Rapor.</span></li>
                    <li><i class="fas fa-check-circle" style="color:#047857;"></i><span><strong>Presensi QR Gerbang + Check-In Double-Lock:</strong> guru validasi hadir di kelas, siswa kabur &amp; kelas kosong terpantau di Radar KBM.</span></li>
                    <li><i class="fas fa-check-circle" style="color:#047857;"></i><span><strong>4 Menu Wakil Kepala terstruktur:</strong> program kerja, supervisi, kesiswaan, KIR sarpras, dan humas dalam satu portal.</span></li>
                    <li><i class="fas fa-check-circle" style="color:#047857;"></i><span><strong>Aplikasi Android berlogo sekolah &amp; ExamBrowser siswa:</strong> pihak sekolah dan orang tua mengakses aplikasi Android khusus beridentitas sekolah, sementara ujian CBT siswa diamankan melalui ExamBrowser.</span></li>
                    <li><i class="fas fa-check-circle" style="color:#047857;"></i><span><strong>Pendampingan implementasi menyeluruh:</strong> mulai dari assessment, migrasi Excel, pelatihan online, hingga <em>after-sales</em>.</span></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 4: NOS INTEGRATED ECOSYSTEM (12 MODULE CATEGORIES) -->
<section id="ekosistem" class="lp-section lp-section-subtle">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">Ekosistem Terpadu NOS</div>
            <h2 class="lp-h2">12 Kategori Modul Operasional dalam Satu Platform</h2>
            <p class="lp-lead">Setiap modul di bawah ini telah tersedia pada codebase NOS dan saling terhubung dalam arsitektur multi-tenant terisolasi.</p>
        </div>

        <div class="lp-grid-3">
            <?php
            $modules = [
                ['icon' => 'fa-book-open', 'name' => '1. Academic Management', 'prob' => 'Jadwal, mapel, dan beban mengajar terpisah.', 'fn' => 'Pengelolaan tahun pelajaran, jadwal KBM, rombel, dan struktur mata pelajaran.', 'ben' => 'Penjadwalan dan administrasi akademik rapi dalam satu acuan.'],
                ['icon' => 'fa-id-card', 'name' => '2. Student Information System', 'prob' => 'Riwayat siswa tercecer di berbagai berkas.', 'fn' => 'Profil Siswa Terpadu 360°, NIS/NISN, riwayat kelas, disiplin, dan cetak dossier.', 'ben' => 'Kepala sekolah dan wali kelas melihat kondisi siswa secara utuh.'],
                ['icon' => 'fa-chalkboard-teacher', 'name' => '3. Teacher & Staff Management', 'prob' => 'Pendataan PTK, jabatan, dan jam mengajar manual.', 'fn' => 'Master guru, pemetaan mapel-kelas, wali kelas, dan rekap ketertiban mengajar.', 'ben' => 'Memudahkan distribusi tugas dan evaluasi kinerja mengajar.'],
                ['icon' => 'fa-laptop-code', 'name' => '4. CBT & ExamBrowser Siswa', 'prob' => 'Pelaksanaan ujian memakan biaya cetak, koreksi lama, dan rawan kecurangan tab browser.', 'fn' => 'Bank soal, sesi & ruang ujian, token, analisis butir, serta ExamBrowser khusus untuk perangkat siswa.', 'ben' => 'Ujian CBT lebih tertib, aman, dan hasil nilai langsung tersinkron ke rapor.'],
                ['icon' => 'fa-qrcode', 'name' => '5. Attendance & Discipline', 'prob' => 'Sulit memantau kehadiran gerbang sekaligus ruang kelas.', 'fn' => 'Kartu Pelajar QR/Barcode, Scanner HP/USB, Check-In Double-Lock, Radar KBM, dan buku poin BK.', 'ben' => 'Disiplin siswa dan kehadiran guru di kelas lebih terkontrol.'],
                ['icon' => 'fa-file-excel', 'name' => '6. School Admin & Export RDM', 'prob' => 'Operator mengetik ulang nilai ke RDM atau e-Rapor.', 'fn' => '1-Click Export .xlsx format RDM Kemenag, e-Rapor Kurikulum Merdeka, dan master siswa.', 'ben' => 'Mengurangi pekerjaan ganda guru dan operator akhir semester.'],
                ['icon' => 'fa-wallet', 'name' => '7. Financial Management', 'prob' => 'Pencatatan SPP dan tunggakan rawan selisih.', 'fn' => 'Tagihan siswa, loket kasir, verifikasi bukti bayar, laporan tunggakan, buku kas, dan kas kelas.', 'ben' => 'Transparansi arus kas bagi bendahara, yayasan, dan orang tua.'],
                ['icon' => 'fa-mobile-alt', 'name' => '8. Aplikasi Android Sekolah & Orang Tua', 'prob' => 'Orang tua & guru enggan mengakses sistem lewat tautan browser yang mudah lupa.', 'fn' => 'Aplikasi Android khusus dengan logo sekolah untuk pihak sekolah & orang tua, plus PWA dan WhatsApp Multi-Mode.', 'ben' => 'Meningkatkan citra digital lembaga, adopsi guru, serta keterlibatan wali murid.'],
                ['icon' => 'fa-graduation-cap', 'name' => '9. Learning Management', 'prob' => 'Distribusi materi dan tugas tidak terdokumentasi.', 'fn' => 'Jadwal materi, pengumpulan tugas online, nilai harian, dan catatan guru.', 'ben' => 'Mendukung KBM tatap muka maupun pembelajaran daring terstruktur.'],
                ['icon' => 'fa-robot', 'name' => '10. AI Education Assistant', 'prob' => 'Guru kewalahan menyusun soal dan perangkat ajar.', 'fn' => 'Managed NOS AI dengan kuota bulanan untuk draf soal CBT, modul ajar, dan pustaka KBA.', 'ben' => 'Menghemat waktu persiapan guru dengan kontrol biaya terukur.'],
                ['icon' => 'fa-university', 'name' => '11. Madrasah & Four Wakil Kepala', 'prob' => 'Administrasi 4 Wakil Kepala belum terdigitalisasi.', 'fn' => 'Modul khusus Kurikulum, Kesiswaan (PPDB/TPPK/OSIM/OMI), Sarpras (KIR), dan Humas (Komite/MoU/PPID).', 'ben' => 'Mendukung ketertiban dokumentasi dan pelaporan pimpinan madrasah.'],
                ['icon' => 'fa-chart-bar', 'name' => '12. Reporting & Analytics', 'prob' => 'Pimpinan lambat memperoleh rekap operasional.', 'fn' => 'Rekap presensi bulanan, rekonsiliasi sore, ketertiban guru, ledger rapor, dan cetak A4.', 'ben' => 'Pengambilan keputusan pimpinan berbasis data aktual.'],
            ];
            foreach ($modules as $m): ?>
                <article class="lp-card">
                    <div class="lp-icon-box"><i class="fas <?= $m['icon'] ?>"></i></div>
                    <h3 class="lp-h3"><?= html_escape($m['name']) ?></h3>
                    <div class="lp-mod-meta">
                        <div><strong>Masalah:</strong> <?= html_escape($m['prob']) ?></div>
                        <div><strong>Fungsi:</strong> <?= html_escape($m['fn']) ?></div>
                        <div><strong>Manfaat:</strong> <?= html_escape($m['ben']) ?></div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SECTION 5: INTERACTIVE DASHBOARD EXPERIENCE -->
<section class="lp-section lp-section-white">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">Pengalaman Produk</div>
            <h2 class="lp-h2">Antarmuka Disesuaikan untuk Setiap Peran di Sekolah</h2>
            <p class="lp-lead">Pilih peran di bawah untuk melihat bagaimana NOS menyederhanakan alur kerja harian tanpa membuat pengguna bingung oleh menu yang tidak relevan.</p>
        </div>

        <div class="lp-tabs" role="tablist" aria-label="Pratinjau Dashboard Live Akun Demo">
            <button type="button" role="tab" aria-selected="true" class="lp-tab-btn is-active" data-tab-group="dash" data-tab="kepsek">Radar KBM &amp; Presensi</button>
            <button type="button" role="tab" aria-selected="false" class="lp-tab-btn" data-tab-group="dash" data-tab="kurikulum">Kurikulum &amp; Wakil Kepala</button>
            <button type="button" role="tab" aria-selected="false" class="lp-tab-btn" data-tab-group="dash" data-tab="operator">Operator &amp; Export RDM</button>
            <button type="button" role="tab" aria-selected="false" class="lp-tab-btn" data-tab-group="dash" data-tab="ai">Managed NOS AI</button>
            <button type="button" role="tab" aria-selected="false" class="lp-tab-btn" data-tab-group="dash" data-tab="cbt">CBT &amp; ExamBrowser</button>
            <button type="button" role="tab" aria-selected="false" class="lp-tab-btn" data-tab-group="dash" data-tab="keuangan">Keuangan &amp; Kasir</button>
        </div>

        <?php
        $dashPanels = [
            'kepsek' => [
                'title'  => 'Radar KBM Live & Monitor Kelas Kosong',
                'desc'   => 'Pantau kehadiran harian siswa, status pelaksanaan KBM tiap ruang kelas secara real-time, guru terlambat masuk, hingga laporan siswa meninggalkan kelas dari satu layar.',
                'points' => ['Radar KBM Live menampilkan kelas aktif, guru terlambat, tugas mandiri, dan kelas kosong.', 'Didukung Scanner Gerbang QR/Barcode, Check-In Double-Lock kelas, dan WhatsApp Center.', 'Terhubung langsung ke Aplikasi Android khusus berlogo sekolah bagi pimpinan, guru, & orang tua.'],
                'url'    => $demoHost . '/presensi/radar',
                'img'    => 'demo-presensi-radar.png',
                'alt'    => 'Tangkapan layar langsung Radar KBM Live NOS (Akun Demo)',
            ],
            'kurikulum' => [
                'title'  => 'Ekosistem 4 Menu Wakil Kepala & Kurikulum Satuan Pendidikan',
                'desc'   => 'Mendigitalkan program kerja, penyusunan dokumen KSP/KURMA terstruktur Bab I–V, bank perangkat ajar, beban kerja/SK tugas, supervisi guru, kesiswaan, sarpras (KIR), hingga humas.',
                'points' => ['Struktur dokumen kanonis Bab I s.d. Bab V dengan Guided Discovery dan dukungan AI.', 'Mencakup 4 bidang: Kurikulum, Kesiswaan (PPDB/TPPK/OSIM), Sarpras (KIR), dan Humas (MoU/PPID).', 'Ekspor dokumen rapi siap jilid untuk kebutuhan tata kelola dan pelaporan pimpinan.'],
                'url'    => $demoHost . '/kurikulum',
                'img'    => 'demo-kurikulum.png',
                'alt'    => 'Tangkapan layar langsung Kurikulum Satuan Pendidikan NOS (Akun Demo)',
            ],
            'operator' => [
                'title'  => '1-Click Export Excel RDM Kemenag & e-Rapor',
                'desc'   => 'Operator dan guru tidak perlu mengetik ulang nilai ujian atau rapor. Ekspor langsung nilai CBT dan rapor ke format OpenXML .xlsx dengan NISN aman sebagai teks dalam satu klik.',
                'points' => ['Mendukung format template RDM Kemenag dan e-Rapor Kurikulum Merdeka.', 'Validasi otomatis kelengkapan nilai dan format NISN sebelum berkas diunduh.', 'Dilengkapi cetak massal Kartu Pelajar QR+Barcode CR80 & Poster QR Dinding Kelas.'],
                'url'    => $demoHost . '/rdmexport',
                'img'    => 'demo-rdm-export.png',
                'alt'    => 'Tangkapan layar langsung 1-Click Export Excel RDM & e-Rapor NOS (Akun Demo)',
            ],
            'ai' => [
                'title'  => 'Managed NOS AI dengan Kontrol Kuota Kredit Transparan',
                'desc'   => 'Sekolah langsung menikmati asisten AI untuk draf soal CBT, perangkat ajar, dan Pustaka KBA tanpa perlu mengurus atau membayar API Key secara terpisah.',
                'points' => ['Kuota kredit bulanan jelas sesuai paket, dapat ditambah melalui top-up kredit.', 'Setiap keluaran AI tetap bersifat draf yang ditinjau dan disetujui oleh guru.', 'Tersedia opsi BYOK (Bring Your Own Key) bagi sekolah/yayasan skala Enterprise.'],
                'url'    => $demoHost . '/aigenerator',
                'img'    => 'demo-managed-ai.png',
                'alt'    => 'Tangkapan layar langsung Managed NOS AI Kuota Kredit (Akun Demo)',
            ],
            'cbt' => [
                'title'  => 'Pelaksanaan Ujian CBT & ExamBrowser Khusus Siswa',
                'desc'   => 'Kelola bank soal, sesi, ruang ujian, token dinamis, pengawas, dan analisis butir. Untuk keamanan saat ujian berlangsung, siswa menggunakan aplikasi ExamBrowser khusus.',
                'points' => ['ExamBrowser khusus siswa membantu menjaga ketertiban dan fokus selama ujian CBT.', 'Mendukung pilihan ganda, kompleks, menjodohkan, isian singkat, dan esai.', 'Hasil ujian langsung tersambung ke rekap nilai dan modul Export RDM/e-Rapor.'],
                'url'    => $demoHost . '/cbtjadwal',
                'img'    => 'demo-cbt-jadwal.png',
                'alt'    => 'Tangkapan layar langsung Jadwal Penilaian CBT NOS (Akun Demo)',
            ],
            'keuangan' => [
                'title'  => 'Loket Kasir Pembayaran Siswa & Transparansi Tagihan',
                'desc'   => 'Bendahara mengelola pos tarif, tagihan massal, pembayaran lunas maupun cicilan di loket kasir, cetak kwitansi, audit pembatalan (void), dan verifikasi transfer orang tua.',
                'points' => ['Pencarian cepat siswa berdasarkan nama/NIS pada loket kasir sekolah.', 'Verifikasi bukti bayar dari Aplikasi Android berlogo sekolah & NOS Parent.', 'Rekap buku kas, laporan tunggakan per kelas, dan transparansi kas kelas.'],
                'url'    => $demoHost . '/keuangan',
                'img'    => 'demo-keuangan.png',
                'alt'    => 'Tangkapan layar langsung Loket Kasir Pembayaran Siswa NOS (Akun Demo)',
            ],
        ];
        foreach ($dashPanels as $key => $dp): ?>
            <div role="tabpanel" class="lp-tab-panel <?= $key === 'kepsek' ? 'is-active' : '' ?>" data-panel-group="dash" data-panel="<?= $key ?>">
                <div class="lp-showcase-grid">
                    <div>
                        <span class="lp-eyebrow">Tangkapan Layar Akun Demo</span>
                        <h3 class="lp-h2" style="font-size:1.55rem;"><?= html_escape($dp['title']) ?></h3>
                        <p style="color:var(--nos-text-secondary);font-size:0.95rem;"><?= html_escape($dp['desc']) ?></p>
                        <ul class="lp-check-list">
                            <?php foreach ($dp['points'] as $pt): ?>
                                <li><i class="fas fa-check-circle" style="color:var(--nos-primary);"></i><span><?= html_escape($pt) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="lp-mockup-frame">
                        <div class="lp-mockup-bar">
                            <span class="lp-dots"><i></i><i></i><i></i></span>
                            <span class="lp-mockup-url"><?= html_escape($dp['url']) ?></span>
                            <span class="lp-live-tag">Live Demo UI</span>
                        </div>
                        <div class="lp-screen-img-wrap">
                            <img src="<?= $screenBase . $dp['img'] ?>" alt="<?= html_escape($dp['alt']) ?>" width="1440" height="900" loading="lazy" class="lp-screen-img">
                        </div>
                        <div class="lp-mock-caption">Tangkapan layar langsung dari akun Demo NOS (<?= html_escape($demoHost) ?>).</div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- SECTION 6: SOLUTIONS BY INSTITUTION TYPE -->
<section id="solusi" class="lp-section lp-section-subtle">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">Solusi Berdasarkan Jenjang</div>
            <h2 class="lp-h2">Dirancang Fleksibel untuk Berbagai Jenis Lembaga Pendidikan</h2>
            <p class="lp-lead">Setiap jenjang memiliki dinamika operasional berbeda. Konfigurasi modul dan implementasi NOS disesuaikan dengan struktur sekolah Anda.</p>
        </div>

        <div class="lp-grid-5">
            <?php
            $insts = [
                ['jenjang' => 'SD / MI', 'icon' => 'fa-child', 'chall' => 'Komunikasi intensif dengan orang tua & rekap presensi harian.', 'mods' => 'SIS, Presensi Gerbang QR, NOS Parent PWA, Keuangan SPP, Rapor.', 'ben' => 'Orang tua lebih tenang memantau kedatangan dan kepulangan anak.'],
                ['jenjang' => 'SMP / MTs', 'icon' => 'fa-user-graduate', 'chall' => 'Pengawasan disiplin jam pelajaran dan persiapan ujian CBT.', 'mods' => 'CBT, Presensi Double-Lock, Radar KBM, Buku Poin BK, Export RDM/e-Rapor.', 'ben' => 'Meminimalkan siswa keluar kelas tanpa izin dan mempercepat penilaian.'],
                ['jenjang' => 'SMA / MA', 'icon' => 'fa-school', 'chall' => 'Kompleksitas penjurusan, supervisi guru, dan dokumentasi 4 Wakil Kepala.', 'mods' => 'Ekosistem Lengkap + 4 Wakil Kepala + Managed NOS AI + CBT + Presensi.', 'ben' => 'Koordinasi antar-Wakil Kepala dan arsip laporan pimpinan lebih tertib.'],
                ['jenjang' => 'SMK', 'icon' => 'fa-tools', 'chall' => 'Pengelolaan banyak kompetensi keahlian, aset sarpras, dan humas DUDI.', 'mods' => 'Akademik, CBT, Sarpras Inventaris/KIR, Humas MoU/Kemitraan, Keuangan.', 'ben' => 'Inventaris alat praktik dan kemitraan industri terdokumentasi rapi.'],
                ['jenjang' => 'Yayasan / Multi-Unit', 'icon' => 'fa-sitemap', 'chall' => 'Standardisasi sistem lintas unit dengan data yang tetap terpisah.', 'mods' => 'Arsitektur Multi-Tenant (Database terpisah per unit), Paket Custom & BYOK AI.', 'ben' => 'Satu standar teknologi untuk seluruh unit pendidikan di bawah yayasan.'],
            ];
            foreach ($insts as $in): ?>
                <div class="lp-card" style="display:flex;flex-direction:column;justify-content:space-between;">
                    <div>
                        <div class="lp-icon-box"><i class="fas <?= $in['icon'] ?>"></i></div>
                        <h3 class="lp-h3"><?= html_escape($in['jenjang']) ?></h3>
                        <p style="font-size:0.83rem;color:var(--nos-text-secondary);margin:0 0 10px;"><strong>Tantangan:</strong> <?= html_escape($in['chall']) ?></p>
                        <p style="font-size:0.82rem;color:var(--nos-text-secondary);margin:0 0 10px;"><strong>Modul relevan:</strong> <?= html_escape($in['mods']) ?></p>
                        <p style="font-size:0.82rem;color:var(--nos-primary);margin:0 0 14px;font-weight:600;"><?= html_escape($in['ben']) ?></p>
                    </div>
                    <a href="#konsultasi-demo" class="lp-btn lp-btn-sm lp-btn-outline lp-btn-block" onclick="prefillJenjang('<?= html_escape($in['jenjang']) ?>')">Diskusikan Implementasi</a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SECTION 7: SOLUTIONS BY USER ROLE (10 ROLES) -->
<section class="lp-section lp-section-white">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">Solusi per Peran Pengguna</div>
            <h2 class="lp-h2">Manfaat Nyata bagi Seluruh Pemangku Kepentingan Sekolah</h2>
            <p class="lp-lead">Hak akses berbasis peran memastikan setiap pengguna bekerja lebih cepat sesuai tanggung jawabnya masing-masing.</p>
        </div>

        <div class="lp-grid-2" style="gap:16px;">
            <?php
            $roles = [
                ['Kepala Sekolah / Kepala Madrasah', 'fa-user-tie', 'Memantau Radar KBM kelas secara real-time, meninjau progres program kerja 4 Wakil Kepala, dan mengambil keputusan berbasis rekap operasional.'],
                ['Wakil Kepala Kurikulum', 'fa-book', 'Mengelola program kerja, perangkat ajar, beban kerja/SK tugas, supervisi guru, jadwal pelajaran, hingga rekap ketertiban mengajar.'],
                ['Wakil Kepala Kesiswaan', 'fa-users', 'Mengelola PPDB/MATSAMA, pembinaan kedisiplinan & TPPK, OSIM/ekstrakurikuler, prestasi siswa, layanan UKS/mutasi, serta Profil Siswa 360°.'],
                ['Wakil Kepala Sarpras', 'fa-boxes', 'Mendata inventaris aset, mencetak Kartu Inventaris Ruangan (KIR), tiket pemeliharaan, peminjaman fasilitas, hingga usulan pengadaan.'],
                ['Wakil Kepala Humas', 'fa-bullhorn', 'Mengelola komite & aspirasi orang tua, register MoU/kemitraan, publikasi pengumuman, buku tamu dinas, serta register informasi publik (PPID).'],
                ['Operator / Staf TU', 'fa-desktop', 'Mengelola master data siswa & guru, mencetak Kartu Pelajar QR/Barcode, membantu scanner gerbang, serta mengekspor nilai ke format RDM/e-Rapor.'],
                ['Guru & Wali Kelas', 'fa-chalkboard-teacher', 'Akses harian via web maupun Aplikasi Android khusus berlogo sekolah untuk Check-In kelas Double-Lock, penyusunan draf soal dibantu NOS AI, dan catatan wali kelas.'],
                ['Bendahara', 'fa-file-invoice-dollar', 'Mengatur tarif tagihan, menerima pembayaran di loket kasir, memverifikasi bukti bayar orang tua, dan memantau laporan tunggakan serta buku kas.'],
                ['Siswa', 'fa-user-graduate', 'Mengikuti ujian CBT secara tertib menggunakan ExamBrowser khusus siswa, mengakses materi & tugas E-Learning, serta membawa Kartu Pelajar QR/Barcode untuk presensi gerbang.'],
                ['Orang Tua / Wali', 'fa-home', 'Memantau kehadiran anak secara real-time, mengajukan izin digital, melihat nilai & tagihan melalui Aplikasi Android khusus berlogo sekolah, NOS Parent PWA, dan WhatsApp.'],
            ];
            foreach ($roles as $rl): ?>
                <div class="lp-card" style="display:flex;gap:14px;align-items:flex-start;padding:18px;">
                    <div class="lp-icon-box" style="margin:0;flex-shrink:0;"><i class="fas <?= $rl[1] ?>"></i></div>
                    <div>
                        <h3 class="lp-h3" style="font-size:1rem;margin-bottom:4px;"><?= html_escape($rl[0]) ?></h3>
                        <p style="margin:0;font-size:0.87rem;color:var(--nos-text-secondary);"><?= html_escape($rl[2]) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SECTION 8: PROFESSIONAL IMPLEMENTATION SERVICES -->
<section id="implementasi" class="lp-section lp-section-subtle">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow lp-eyebrow-gold"><i class="fas fa-hands-helping"></i> Layanan Pendampingan Profesional</div>
            <h2 class="lp-h2">Lebih dari Sekadar Aplikasi. Kami Dampingi Digitalisasi Sekolah Anda.</h2>
            <p class="lp-lead">Keberhasilan digitalisasi ditentukan oleh adopsi di lapangan. NOS menyediakan layanan implementasi terstruktur agar sistem benar-benar dipakai sehari-hari.</p>
        </div>

        <div class="lp-grid-3">
            <div class="lp-card">
                <div class="lp-icon-box lp-icon-box-gold"><i class="fas fa-database"></i></div>
                <h3 class="lp-h3">A. Layanan Migrasi Data</h3>
                <ul class="lp-check-list">
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Migrasi data dari Excel (Dapodik/EMIS) dan sistem lama yang didukung.</span></li>
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Pemetaan struktur kelas, rombel, siswa, dan guru.</span></li>
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Pembersihan data sesuai ruang lingkup paket implementasi.</span></li>
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Validasi, verifikasi impor, dan berita acara serah terima data.</span></li>
                </ul>
            </div>

            <div class="lp-card">
                <div class="lp-icon-box"><i class="fas fa-video"></i></div>
                <h3 class="lp-h3">B. Pelatihan Berbasis Peran</h3>
                <ul class="lp-check-list">
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Pelatihan online khusus administrator &amp; operator sekolah.</span></li>
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Pelatihan online guru mapel, wali kelas, dan guru piket.</span></li>
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Panduan operasional dan dokumentasi penggunaan sistem.</span></li>
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Sesi pelatihan tambahan tersedia sesuai paket implementasi yang disepakati.</span></li>
                </ul>
            </div>

            <div class="lp-card">
                <div class="lp-icon-box lp-icon-box-slate"><i class="fas fa-headset"></i></div>
                <h3 class="lp-h3">C. Layanan After-Sales Service</h3>
                <ul class="lp-check-list">
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Dukungan teknis operasional dan saluran pelaporan kendala.</span></li>
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Pendampingan pasca-aktivasi untuk memastikan adopsi pengguna.</span></li>
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Eskalasi teknis terukur sesuai ketentuan layanan berlangganan.</span></li>
                    <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Kunjungan langsung &amp; migrasi kompleks dikuotasi transparan berdasarkan kompleksitas sekolah.</span></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 9: AI-POWERED EDUCATION (MANAGED NOS AI) -->
<section class="lp-section lp-section-dark">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow lp-eyebrow-dark"><i class="fas fa-robot"></i> Managed NOS AI</div>
            <h2 class="lp-h2" style="color:#FFFFFF;">Asisten AI Terkelola untuk Produktivitas Guru &amp; Administrasi</h2>
            <p class="lp-lead" style="color:#CBD5E1;">NOS AI hadir sebagai lapisan produktivitas yang terintegrasi langsung di semua paket dengan kuota kredit bulanan transparan — tanpa sekolah perlu mengurus API Key sendiri.</p>
        </div>

        <div class="lp-grid-4">
            <div class="lp-card" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.12);color:#F8FAFC;">
                <div class="lp-icon-box" style="background:rgba(16,185,129,0.18);color:#6EE7B7;"><i class="fas fa-file-signature"></i></div>
                <h3 class="lp-h3" style="color:#FFFFFF;">Bantuan Penyusunan Soal CBT</h3>
                <p style="font-size:0.86rem;color:#CBD5E1;margin:0;">Membantu guru menyusun draf soal ujian sesuai topik dan tingkat kesulitan untuk ditinjau sebelum diterbitkan ke Bank Soal.</p>
            </div>
            <div class="lp-card" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.12);color:#F8FAFC;">
                <div class="lp-icon-box" style="background:rgba(16,185,129,0.18);color:#6EE7B7;"><i class="fas fa-book-reader"></i></div>
                <h3 class="lp-h3" style="color:#FFFFFF;">Draf Perangkat &amp; Materi Ajar</h3>
                <p style="font-size:0.86rem;color:#CBD5E1;margin:0;">Mempercepat penyusunan draf modul ajar, ringkasan materi, dan latihan siswa berbasis pustaka dokumen sekolah (KBA).</p>
            </div>
            <div class="lp-card" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.12);color:#F8FAFC;">
                <div class="lp-icon-box" style="background:rgba(16,185,129,0.18);color:#6EE7B7;"><i class="fas fa-user-check"></i></div>
                <h3 class="lp-h3" style="color:#FFFFFF;">Kendali Penuh di Tangan Guru</h3>
                <p style="font-size:0.86rem;color:#CBD5E1;margin:0;">Setiap keluaran AI bersifat draf bantu yang wajib diperiksa dan disetujui guru/staf sebelum digunakan — bukan pengganti pendidik.</p>
            </div>
            <div class="lp-card" style="background:rgba(255,255,255,0.05);border-color:rgba(255,255,255,0.12);color:#F8FAFC;">
                <div class="lp-icon-box" style="background:rgba(217,119,6,0.22);color:#FCD34D;"><i class="fas fa-sliders-h"></i></div>
                <h3 class="lp-h3" style="color:#FFFFFF;">Kuota Terkontrol &amp; BYOK Enterprise</h3>
                <p style="font-size:0.86rem;color:#CBD5E1;margin:0;">Setiap paket memiliki kuota kredit bulanan terukur (tanpa skema unlimited). Tersedia top-up kredit tambahan serta opsi BYOK untuk institusi Enterprise.</p>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 10: SPECIAL VERIFIED DIFFERENTIATORS -->
<section class="lp-section lp-section-white">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">Keunggulan Operasional NOS</div>
            <h2 class="lp-h2">Dirancang untuk Menjawab Tantangan Nyata di Lapangan</h2>
        </div>

        <div class="lp-grid-4">
            <div class="lp-card">
                <div class="lp-icon-box lp-icon-box-gold"><i class="fas fa-mobile-alt"></i></div>
                <h3 class="lp-h3">Aplikasi Android Berlogo Sekolah &amp; ExamBrowser</h3>
                <p style="font-size:0.86rem;color:var(--nos-text-secondary);margin:0;">Tersedia Aplikasi Android khusus dengan logo sekolah untuk pihak sekolah dan orang tua, serta ExamBrowser khusus untuk keamanan ujian CBT siswa.</p>
            </div>
            <div class="lp-card">
                <div class="lp-icon-box"><i class="fas fa-shield-alt"></i></div>
                <h3 class="lp-h3">Isolasi Database per Sekolah</h3>
                <p style="font-size:0.86rem;color:var(--nos-text-secondary);margin:0;">Setiap lembaga memiliki database, folder berkas, dan sesi login terpisah — data akademik dan keuangan sekolah tidak bercampur dengan sekolah lain.</p>
            </div>
            <div class="lp-card">
                <div class="lp-icon-box"><i class="fas fa-lock"></i></div>
                <h3 class="lp-h3">Presensi Double-Lock &amp; Radar Kelas</h3>
                <p style="font-size:0.86rem;color:var(--nos-text-secondary);margin:0;">Check-in guru memadukan QR dinding ruang kelas dan kartu pengurus kelas, disertai Radar KBM Live untuk memantau kelas yang belum berjalan.</p>
            </div>
            <div class="lp-card">
                <div class="lp-icon-box"><i class="fas fa-exchange-alt"></i></div>
                <h3 class="lp-h3">Interoperabilitas RDM &amp; e-Rapor</h3>
                <p style="font-size:0.86rem;color:var(--nos-text-secondary);margin:0;">Nilai CBT dan harian dapat langsung diekspor ke berkas .xlsx terstruktur dengan NISN aman sebagai teks untuk mempercepat impor ke RDM atau e-Rapor.</p>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 11: PRICING & PACKAGES (SUBSCRIPTION vs IMPLEMENTATION SEPARATED) -->
<section id="harga" class="lp-section lp-section-subtle">
    <div class="lp-container">
        <div class="lp-section-head" style="margin-bottom:28px;">
            <div class="lp-eyebrow">Skema Berlangganan &amp; Implementasi</div>
            <h2 class="lp-h2">Struktur Paket Transparan &amp; Terpisah dari Biaya Implementasi</h2>
            <p class="lp-lead">Estimasi paket berlangganan di bawah merupakan acuan awal untuk diskusi penawaran. Biaya implementasi awal dinilai terpisah berdasarkan kompleksitas sekolah.</p>
        </div>

        <div style="text-align:center;">
            <div class="lp-billing-toggle" role="group" aria-label="Pilih periode estimasi langganan">
                <button type="button" class="lp-billing-opt is-active" data-billing="monthly">Estimasi Bulanan</button>
                <button type="button" class="lp-billing-opt" data-billing="annual">Estimasi Tahunan (10× Bulanan)</button>
            </div>
        </div>

        <div class="lp-grid-3">
            <?php
            $pkgDisplay = !empty($packages) ? $packages : [
                (object)['kode' => 'starter', 'nama' => 'Paket Starter', 'harga_bulanan' => 249000, 'harga_tahunan' => 2490000, 'ai_quota_monthly' => 100, 'max_siswa' => 250],
                (object)['kode' => 'pro', 'nama' => 'Paket Pro', 'harga_bulanan' => 449000, 'harga_tahunan' => 4490000, 'ai_quota_monthly' => 300, 'max_siswa' => 750],
                (object)['kode' => 'unggulan', 'nama' => 'Paket Unggulan', 'harga_bulanan' => 799000, 'harga_tahunan' => 7990000, 'ai_quota_monthly' => 800, 'max_siswa' => 99999],
            ];
            foreach ($pkgDisplay as $p):
                $isPro = ($p->kode === 'pro');
                $mo    = (int)$p->harga_bulanan;
                $yr    = !empty($p->harga_tahunan) ? (int)$p->harga_tahunan : ($mo * 10);
                $maxS  = (int)($p->max_siswa ?? 250);
                ?>
                <div class="lp-price-card <?= $isPro ? 'is-featured' : '' ?>">
                    <div class="lp-price-head">
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <strong style="font-size:1.05rem;"><?= html_escape($p->nama) ?></strong>
                            <?php if ($isPro): ?><span class="lp-pill-ok">Rekomendasi</span><?php endif; ?>
                        </div>
                        <div class="lp-price-val" data-price-mo="Rp <?= number_format($mo, 0, ',', '.') ?>" data-price-yr="Rp <?= number_format($yr, 0, ',', '.') ?>">
                            <span class="js-price-num">Rp <?= number_format($mo, 0, ',', '.') ?></span>
                            <small class="js-price-unit">/ bulan (estimasi)</small>
                        </div>
                        <div style="font-size:0.82rem;color:var(--nos-text-secondary);">
                            Kapasitas acuan: <strong><?= $maxS >= 99999 ? 'Disesuaikan kebutuhan' : ('hingga ' . number_format($maxS, 0, ',', '.') . ' siswa') ?></strong> &middot;
                            <strong><?= (int)$p->ai_quota_monthly ?> kredit Managed AI/bln</strong>
                        </div>
                    </div>
                    <div class="lp-price-body">
                        <ul class="lp-check-list" style="margin-top:0;">
                            <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Akademik, E-Learning, CBT + <strong>ExamBrowser Siswa</strong> &amp; Rapor</span></li>
                            <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>1-Click Export .xlsx RDM &amp; e-Rapor</span></li>
                            <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Managed NOS AI (<?= (int)$p->ai_quota_monthly ?> kredit/bln, bisa top-up)</span></li>
                            <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Database &amp; subdomain terisolasi</span></li>
                            <?php if ($p->kode !== 'starter'): ?>
                                <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span><strong>Aplikasi Android khusus berlogo sekolah</strong> (Sekolah &amp; Orang Tua)</span></li>
                                <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span><strong>Presensi QR Gerbang, Double-Lock &amp; Radar KBM</strong></span></li>
                                <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>NOS Parent PWA, WhatsApp Center &amp; Keuangan Siswa</span></li>
                            <?php endif; ?>
                            <?php if ($p->kode === 'unggulan'): ?>
                                <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span><strong>Ekosistem 4 Menu Wakil Kepala</strong> (Kurikulum, Kesiswaan, Sarpras, Humas)</span></li>
                                <li><i class="fas fa-check" style="color:var(--nos-primary);"></i><span>Dukungan Custom Domain .sch.id / .com sesuai ketentuan</span></li>
                            <?php endif; ?>
                        </ul>
                    </div>
                    <div class="lp-price-foot">
                        <a href="#konsultasi-demo" class="lp-btn <?= $isPro ? 'lp-btn-primary' : 'lp-btn-outline' ?> lp-btn-block" onclick="prefillPaket('<?= html_escape($p->kode) ?>')">Diskusikan <?= html_escape($p->nama) ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Separated Setup / Implementation Fee Block -->
        <div class="lp-setup-box">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;margin-bottom:16px;">
                <div>
                    <span class="lp-eyebrow lp-eyebrow-gold" style="margin-bottom:6px;">Biaya Implementasi Awal (Terpisah dari Langganan)</span>
                    <h3 class="lp-h3" style="margin:0;">Paket Setup &amp; Migrasi Data Berdasarkan Kompleksitas Sekolah</h3>
                </div>
                <a href="#konsultasi-demo" class="lp-btn lp-btn-sm lp-btn-primary" onclick="prefillKebutuhan('Konsultasi Implementasi & Migrasi')">Konsultasikan Kebutuhan Implementasi</a>
            </div>
            <div class="lp-grid-3">
                <div style="background:#FAFDFB;border:1px solid var(--nos-border);border-radius:10px;padding:16px;">
                    <strong>1. Basic Implementation</strong>
                    <p style="font-size:0.84rem;color:var(--nos-text-secondary);margin:6px 0 0;">Untuk sekolah dengan sumber data relatif rapi, konfigurasi standar, dan pelatihan online dasar. <em>Harga ditentukan setelah assessment.</em></p>
                </div>
                <div style="background:#FAFDFB;border:1px solid var(--nos-border);border-radius:10px;padding:16px;">
                    <strong>2. Intermediate / Professional</strong>
                    <p style="font-size:0.84rem;color:var(--nos-text-secondary);margin:6px 0 0;">Untuk beberapa sumber data yang perlu pemetaan &amp; pembersihan, konfigurasi beberapa modul, dan pelatihan per kelompok peran. <em>Harga setelah assessment.</em></p>
                </div>
                <div style="background:#FAFDFB;border:1px solid var(--nos-border);border-radius:10px;padding:16px;">
                    <strong>3. Advanced / Enterprise</strong>
                    <p style="font-size:0.84rem;color:var(--nos-text-secondary);margin:6px 0 0;">Untuk yayasan multi-unit, migrasi historis kompleks, pelatihan regional, kunjungan langsung, dan opsi AI BYOK. <em>Penawaran khusus.</em></p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 12: LEAD QUALIFICATION & DEMO REQUEST FORM -->
<section id="konsultasi-demo" class="lp-section lp-section-white">
    <div class="lp-container lp-form-wrap">
        <div>
            <div class="lp-eyebrow"><i class="fas fa-comments"></i> Konsultasi &amp; Demo Produk</div>
            <h2 class="lp-h2">Jadwalkan Demo &amp; Dapatkan Assessment Implementasi Sekolah Anda</h2>
            <p style="color:var(--nos-text-secondary);font-size:0.95rem;">
                Ceritakan skala dan kebutuhan utama lembaga Anda. Tim NOS akan menghubungi Anda untuk menjadwalkan sesi demo langsung serta menyusun estimasi paket langganan dan implementasi yang sesuai.
            </p>
            <ul class="lp-check-list">
                <li><i class="fas fa-check-circle" style="color:var(--nos-primary);"></i><span><strong>Demo langsung antarmuka NOS</strong> sesuai jenjang sekolah atau madrasah Anda.</span></li>
                <li><i class="fas fa-check-circle" style="color:var(--nos-primary);"></i><span><strong>Assessment awal migrasi data</strong> dari berkas Excel Dapodik/EMIS Anda.</span></li>
                <li><i class="fas fa-check-circle" style="color:var(--nos-primary);"></i><span><strong>Rincian biaya transparan</strong> (memisahkan langganan bulanan/tahunan dan setup fee).</span></li>
            </ul>

            <div class="lp-wa-contact-box">
                <div style="font-weight:700;font-size:0.9rem;color:var(--nos-primary);"><i class="fab fa-whatsapp" style="margin-right:6px;"></i>Kontak Resmi PT. Strazetta Teknologi Solusindo</div>
                <div style="font-size:0.82rem;color:var(--nos-text-secondary);margin-top:3px;">Ingin berbicara langsung dengan tim konsultan implementasi NOS? Hubungi nomor WhatsApp bisnis resmi kami:</div>
                <div class="lp-wa-contact-links">
                    <a href="<?= $waPrimaryUrl ?>" target="_blank" rel="noopener noreferrer" class="lp-btn lp-btn-sm lp-btn-primary"><i class="fab fa-whatsapp"></i> +62 851-7521-2285</a>
                    <a href="<?= $waSecondaryUrl ?>" target="_blank" rel="noopener noreferrer" class="lp-btn lp-btn-sm lp-btn-outline"><i class="fab fa-whatsapp"></i> +62 858-9993-6099</a>
                </div>
            </div>
        </div>

        <div class="lp-form-card">
            <div id="lpFormAlert" style="display:<?= !empty($flash) ? 'block' : 'none' ?>;" class="lp-alert <?= !empty($flash_ok) ? 'lp-alert-ok' : 'lp-alert-err' ?>">
                <?= !empty($flash) ? html_escape($flash) : '' ?>
            </div>

            <form id="lpLeadForm" method="post" action="<?= base_url('landing/submit_trial') ?>" novalidate>
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <input type="hidden" name="ref" value="<?= html_escape($ref) ?>">
                <input type="hidden" name="paket_minat" id="inpPaketMinat" value="konsultasi">

                <div class="lp-form-grid">
                    <div class="lp-field">
                        <label for="f_nama">Nama Lengkap *</label>
                        <input type="text" id="f_nama" name="nama_pic" required placeholder="Nama Anda">
                    </div>
                    <div class="lp-field">
                        <label for="f_jabatan">Jabatan *</label>
                        <select id="f_jabatan" name="jabatan" required>
                            <option value="Kepala Sekolah / Madrasah">Kepala Sekolah / Madrasah</option>
                            <option value="Pengurus Yayasan">Pengurus Yayasan</option>
                            <option value="Wakil Kepala / Wakil Kepala">Wakil Kepala / Wakil Kepala</option>
                            <option value="Operator / Staf TU">Operator / Staf TU</option>
                            <option value="Guru / Tim IT">Guru / Tim IT</option>
                            <option value="Mitra / Lainnya">Mitra / Lainnya</option>
                        </select>
                    </div>
                    <div class="lp-field lp-field-full">
                        <label for="f_sekolah">Nama Sekolah / Madrasah / Yayasan *</label>
                        <input type="text" id="f_sekolah" name="nama_sekolah" required placeholder="Contoh: MA Al-Falah / Yayasan Pendidikan ...">
                    </div>
                    <div class="lp-field">
                        <label for="f_jenjang">Jenjang Pendidikan *</label>
                        <select id="f_jenjang" name="jenjang" required>
                            <option value="SD / MI">SD / MI</option>
                            <option value="SMP / MTs">SMP / MTs</option>
                            <option value="SMA / MA" selected>SMA / MA</option>
                            <option value="SMK">SMK</option>
                            <option value="Yayasan / Multi-Unit">Yayasan / Multi-Unit</option>
                        </select>
                    </div>
                    <div class="lp-field">
                        <label for="f_kab">Kabupaten / Kota *</label>
                        <input type="text" id="f_kab" name="kabupaten_kota" required placeholder="Contoh: Kab. Cianjur / Kota Bandung">
                    </div>
                    <div class="lp-field">
                        <label for="f_siswa">Rentang Jumlah Siswa *</label>
                        <select id="f_siswa" name="rentang_siswa" required>
                            <option value="< 150 siswa">&lt; 150 siswa</option>
                            <option value="150 - 300 siswa" selected>150 – 300 siswa</option>
                            <option value="301 - 600 siswa">301 – 600 siswa</option>
                            <option value="601 - 1.000 siswa">601 – 1.000 siswa</option>
                            <option value="> 1.000 siswa">&gt; 1.000 siswa</option>
                        </select>
                    </div>
                    <div class="lp-field">
                        <label for="f_wa">Nomor WhatsApp Aktif *</label>
                        <input type="tel" id="f_wa" name="no_wa" required placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="lp-field lp-field-full">
                        <label for="f_kebutuhan">Kebutuhan Utama *</label>
                        <select id="f_kebutuhan" name="kebutuhan_utama" required>
                            <option value="Jadwalkan Demo Produk">Jadwalkan Demo Produk</option>
                            <option value="Konsultasi Implementasi & Migrasi">Konsultasi Implementasi &amp; Migrasi Data</option>
                            <option value="Permintaan Uji Coba (Trial)">Permintaan Uji Coba (Trial)</option>
                            <option value="Penawaran Yayasan / Multi-Unit">Penawaran Yayasan / Multi-Unit</option>
                            <option value="Kemitraan Regional / Reseller">Kemitraan Regional / Reseller</option>
                        </select>
                    </div>
                    <div class="lp-field lp-field-full" style="flex-direction:row;align-items:center;gap:8px;">
                        <input type="checkbox" id="f_domain" name="butuh_custom_domain" value="1" style="width:16px;height:16px;flex-shrink:0;">
                        <label for="f_domain" style="font-weight:500;font-size:0.84rem;color:var(--nos-text-secondary);margin:0;">Sekolah kami juga tertarik menggunakan Custom Domain resmi (.sch.id / .com)</label>
                    </div>
                </div>

                <button type="submit" id="lpSubmitBtn" class="lp-btn lp-btn-primary lp-btn-block" style="margin-top:18px;">
                    <i class="fas fa-paper-plane"></i> Kirim Permintaan Demo &amp; Konsultasi
                </button>
                <div style="font-size:0.76rem;color:var(--nos-text-muted);text-align:center;margin-top:10px;">
                    Data Anda hanya digunakan oleh tim NOS untuk menindaklanjuti permintaan demo dan tidak dibagikan ke pihak ketiga.
                </div>
            </form>
        </div>
    </div>
</section>

<!-- SECTION 13: TRUST & ARCHITECTURAL CREDIBILITY (ZERO FABRICATED CLAIMS) -->
<section id="tentang-nos" class="lp-section lp-section-subtle">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">Tentang NOS (Nalarist Operating System)</div>
            <h2 class="lp-h2">Dibangun dengan Prinsip Tata Kelola, Keamanan Data &amp; Transparansi</h2>
            <p class="lp-lead">Kami memilih membuktikan kualitas melalui keterbukaan arsitektur dan pendampingan implementasi nyata — bukan angka klaim yang dibuat-buat.</p>
        </div>

        <div class="lp-grid-4">
            <div class="lp-card">
                <div class="lp-icon-box"><i class="fas fa-server"></i></div>
                <h3 class="lp-h3">Isolasi Tenant Penuh</h3>
                <p style="font-size:0.85rem;color:var(--nos-text-secondary);margin:0;">Arsitektur database-per-tenant memastikan data setiap sekolah tersimpan pada basis data dan penyimpanan terpisah.</p>
            </div>
            <div class="lp-card">
                <div class="lp-icon-box"><i class="fas fa-file-download"></i></div>
                <h3 class="lp-h3">Kepemilikan Data Sekolah</h3>
                <p style="font-size:0.85rem;color:var(--nos-text-secondary);margin:0;">Data siswa, nilai, dan laporan tetap milik lembaga Anda dan dapat diekspor ke format standar seperti Excel (.xlsx) maupun dokumen cetak A4.</p>
            </div>
            <div class="lp-card">
                <div class="lp-icon-box"><i class="fas fa-user-lock"></i></div>
                <h3 class="lp-h3">Kontrol Akses Berbasis Peran</h3>
                <p style="font-size:0.85rem;color:var(--nos-text-secondary);margin:0;">Pemisahan hak akses jelas antara Administrator, Kepala Sekolah, Wakil Kepala, Guru, Bendahara, Siswa, dan Orang Tua.</p>
            </div>
            <div class="lp-card">
                <div class="lp-icon-box lp-icon-box-gold"><i class="fas fa-handshake"></i></div>
                <h3 class="lp-h3">Kemitraan Terbuka</h3>
                <p style="font-size:0.85rem;color:var(--nos-text-secondary);margin:0;">Terbuka untuk kerja sama jaringan organisasi pendidikan, reseller, dan mitra implementasi regional dengan perjanjian tertulis yang transparan.</p>
            </div>
        </div>
    </div>
</section>

<!-- SECTION 14: IMPLEMENTATION PROCESS (8-STAGE CUSTOMER JOURNEY) -->
<section class="lp-section lp-section-white">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">Tahapan Implementasi</div>
            <h2 class="lp-h2">Alur Penerapan Terstruktur dari Konsultasi hingga Go-Live</h2>
            <p class="lp-lead">Setiap tahap memiliki keluaran yang jelas sehingga pihak sekolah selalu mengetahui progres dan kesiapan sistem.</p>
        </div>

        <div class="lp-timeline">
            <?php
            $journey = [
                ['1', 'Konsultasi', 'Diskusi kebutuhan sekolah, tantangan administrasi, dan demo langsung modul relevan.'],
                ['2', 'Assessment', 'Penilaian jumlah siswa, sumber data lama, modul aktif, dan klasifikasi kompleksitas setup.'],
                ['3', 'Kesepakatan', 'Penetapan paket berlangganan, ruang lingkup implementasi, jadwal, dan perjanjian kerja sama.'],
                ['4', 'Migrasi Data', 'Inventarisasi, pemetaan, pembersihan, impor data dari Excel/sistem lama, dan validasi bersama.'],
                ['5', 'Konfigurasi', 'Penyiapan database tenant, identitas/kop sekolah, rombel, akun peran, dan subdomain/domain.'],
                ['6', 'Pelatihan', 'Sesi pelatihan online berbasis peran bagi operator, guru, wali kelas, dan pimpinan.'],
                ['7', 'Go-Live', 'Aktivasi operasional harian, pendampingan awal penggunaan, dan berita acara serah terima.'],
                ['8', 'After-Sales', 'Dukungan teknis berkelanjutan, pemantauan adopsi, dan evaluasi pengembangan fitur.'],
            ];
            foreach ($journey as $st): ?>
                <div class="lp-step-card">
                    <span class="lp-step-num"><?= $st[0] ?></span>
                    <h3 class="lp-h3" style="font-size:1rem;"><?= html_escape($st[1]) ?></h3>
                    <p style="font-size:0.84rem;color:var(--nos-text-secondary);margin:0;"><?= html_escape($st[2]) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SECTION 15: FAQ (14 QUESTIONS) -->
<section id="faq" class="lp-section lp-section-subtle">
    <div class="lp-container">
        <div class="lp-section-head">
            <div class="lp-eyebrow">Pertanyaan Umum (FAQ)</div>
            <h2 class="lp-h2">Jawaban Jujur atas Pertanyaan yang Sering Diajukan Sekolah</h2>
        </div>

        <div class="lp-faq-list">
            <?php
            $faqs = [
                ['Apa itu NOS (Nalarist Operating System)?', 'NOS adalah platform SaaS operasional sekolah dan madrasah terpadu yang menggabungkan pengelolaan akademik, ujian CBT, presensi QR (gerbang & kelas), keuangan siswa, portal orang tua, administrasi 4 Wakil Kepala, ekspor RDM/e-Rapor, dan Managed AI dalam satu sistem.'],
                ['NOS cocok untuk sekolah dan madrasah apa saja?', 'NOS dirancang untuk jenjang SD/MI, SMP/MTs, SMA/MA, SMK, hingga yayasan yang mengelola lebih dari satu unit pendidikan.'],
                ['Apakah NOS mendukung migrasi data dari Excel?', 'Ya. Tim NOS membantu proses pemetaan dan impor data awal dari format Excel (seperti ekspor Dapodik/EMIS) sesuai ruang lingkup paket implementasi yang disepakati setelah assessment.'],
                ['Apakah tersedia pelatihan online?', 'Ya. Pelatihan online berbasis peran (administrator, operator, guru, wali kelas) merupakan bagian dari rangkaian implementasi NOS.'],
                ['Apakah tersedia layanan kunjungan langsung ke sekolah?', 'Kunjungan langsung (on-site) dapat dijadwalkan sebagai bagian dari paket implementasi atau layanan profesional tambahan sesuai kesepakatan dan lokasi sekolah.'],
                ['Bagaimana proses implementasi di sekolah baru?', 'Proses berjalan melalui 8 tahap terstruktur: Konsultasi, Assessment, Kesepakatan, Migrasi Data, Konfigurasi, Pelatihan, Go-Live, dan layanan After-Sales.'],
                ['Apakah sekolah bisa melihat demo terlebih dahulu?', 'Ya. Silakan isi formulir Jadwalkan Demo pada halaman ini dan tim kami akan menghubungi Anda untuk sesi demo langsung.'],
                ['Bagaimana sistem biaya berlangganan NOS?', 'Biaya berlangganan menggunakan model SaaS berkala (bulanan atau tahunan) per sekolah sesuai paket modul dan kuota yang dipilih. Penawaran resmi disampaikan setelah diskusi kebutuhan.'],
                ['Apakah ada biaya implementasi awal (setup fee)?', 'Ya, biaya implementasi awal bersifat satu kali dan dipisahkan secara transparan dari biaya langganan. Besarannya ditentukan berdasarkan hasil assessment kompleksitas data dan kebutuhan pelatihan sekolah (Basic, Intermediate, atau Advanced).'],
                ['Bagaimana layanan bantuan teknis setelah sistem aktif?', 'Dukungan teknis standar tersedia melalui kanal dukungan resmi NOS untuk membantu kendala operasional, sementara pekerjaan tambahan di luar kontrak disepakati secara terpisah.'],
                ['Apakah data dan nilai sekolah dapat diekspor?', 'Ya. NOS menyediakan fitur 1-Click Export ke format Excel (.xlsx) untuk template RDM Kemenag, e-Rapor Kurikulum Merdeka, dan data master siswa, serta laporan cetak A4.'],
                ['Bagaimana keamanan dan isolasi data antar-sekolah?', 'NOS menggunakan arsitektur database-per-tenant, sehingga basis data, sesi login, dan berkas unggahan setiap sekolah dipisahkan satu sama lain serta didukung mekanisme backup berkala.'],
                ['Apakah NOS memiliki fitur AI dan bagaimana batasannya?', 'Ya. NOS AI tersedia di semua paket dengan pengelolaan terpusat (Managed AI) dan kuota kredit bulanan terukur — tanpa skema unlimited. Hasil AI bersifat draf bantu yang tetap ditinjau oleh guru. Untuk institusi Enterprise tersedia opsi BYOK.'],
                ['Apakah NOS menyediakan aplikasi Android khusus untuk sekolah, orang tua, dan siswa?', 'Ya. NOS telah menyediakan Aplikasi Android khusus dengan logo sekolah untuk pihak sekolah (pimpinan, guru, operator) dan orang tua, di samping akses web/PWA. Sementara untuk siswa, pelaksanaan ujian CBT menggunakan aplikasi ExamBrowser khusus agar ujian lebih tertib dan aman.'],
                ['Bagaimana jika sekolah masih menggunakan aplikasi atau file lama?', 'Pada tahap assessment awal, tim kami menginventarisasi berkas dan alur kerja lama sekolah Anda agar transisi menuju NOS berlangsung bertahap tanpa mengganggu KBM berjalan.'],
            ];
            foreach ($faqs as $idx => $f): ?>
                <div class="lp-faq-item <?= $idx === 0 ? 'is-open' : '' ?>">
                    <button type="button" class="lp-faq-btn" aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>">
                        <span><?= html_escape($f[0]) ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="lp-faq-ans"><?= html_escape($f[1]) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- SECTION 16: FINAL CTA -->
<section class="lp-section lp-section-white">
    <div class="lp-container">
        <div class="lp-cta-banner">
            <h2 class="lp-h2" style="color:#FFFFFF;max-width:680px;margin:0 auto 12px;">Mulai Digitalisasi Sekolah Anda Bersama NOS.</h2>
            <p style="color:#D1FAE5;max-width:640px;margin:0 auto 28px;font-size:1.02rem;">
                Konsultasikan kebutuhan sekolah atau madrasah Anda. Tim NOS membantu menilai kebutuhan, menyiapkan migrasi data, dan merencanakan implementasi secara terstruktur.
            </p>
            <div style="display:flex;justify-content:center;flex-wrap:wrap;gap:12px;">
                <a href="#konsultasi-demo" class="lp-btn" style="background:#FFFFFF;color:#047857;"><i class="fas fa-calendar-check"></i> Jadwalkan Demo</a>
                <a href="#konsultasi-demo" class="lp-btn lp-btn-ghost-light" onclick="prefillKebutuhan('Konsultasi Implementasi & Migrasi')"><i class="fas fa-clipboard-list"></i> Konsultasi Implementasi</a>
                <a href="<?= $waPrimaryUrl ?>" target="_blank" rel="noopener noreferrer" class="lp-btn lp-btn-ghost-light"><i class="fab fa-whatsapp"></i> WhatsApp Tim NOS</a>
            </div>
        </div>
    </div>
</section>

</main>

<!-- SECTION 17: FOOTER -->
<footer class="lp-footer" role="contentinfo">
    <div class="lp-container">
        <div class="lp-footer-grid">
            <div>
                <div class="lp-brand" style="margin-bottom:12px;">
                    <img src="<?= $brandLogo ?>" alt="Logo NOS">
                    <span>
                        <span class="lp-brand-name" style="color:#FFFFFF;">NOS</span>
                        <span class="lp-brand-sub" style="color:#94A3B8;">Nalarist Operating System</span>
                    </span>
                </div>
                <p style="margin:0;color:#94A3B8;font-size:0.84rem;line-height:1.6;">
                    Platform operasional sekolah dan madrasah terpadu oleh <strong style="color:#E2E8F0;">PT. Strazetta Teknologi Solusindo</strong>, lengkap dengan aplikasi Android berlogo sekolah, ExamBrowser siswa, migrasi data, pelatihan online, dan pendampingan berkelanjutan.
                </p>
            </div>
            <div>
                <h4>Platform</h4>
                <ul>
                    <li><a href="#beranda">Beranda</a></li>
                    <li><a href="#platform">Masalah &amp; Solusi</a></li>
                    <li><a href="#ekosistem">Ekosistem Modul</a></li>
                    <li><a href="#implementasi">Implementasi</a></li>
                    <li><a href="#harga">Estimasi Paket</a></li>
                </ul>
            </div>
            <div>
                <h4>Modul Utama</h4>
                <ul>
                    <li><a href="#ekosistem">Akademik, CBT &amp; ExamBrowser</a></li>
                    <li><a href="#ekosistem">Aplikasi Android Berlogo Sekolah</a></li>
                    <li><a href="#ekosistem">Presensi QR Double-Lock</a></li>
                    <li><a href="#ekosistem">4 Menu Wakil Kepala</a></li>
                    <li><a href="#ekosistem">Export RDM &amp; Managed AI</a></li>
                </ul>
            </div>
            <div>
                <h4>Solusi</h4>
                <ul>
                    <li><a href="#solusi">SD / MI &amp; SMP / MTs</a></li>
                    <li><a href="#solusi">SMA / MA &amp; SMK</a></li>
                    <li><a href="#solusi">Yayasan / Multi-Unit</a></li>
                    <li><a href="#faq">FAQ</a></li>
                    <li><a href="<?= base_url('auth') ?>">Login Portal</a></li>
                </ul>
            </div>
            <div>
                <h4>Kontak Resmi</h4>
                <ul>
                    <li><strong style="color:#FFFFFF;">PT. Strazetta Teknologi Solusindo</strong></li>
                    <li><a href="<?= $waPrimaryUrl ?>" target="_blank" rel="noopener noreferrer"><i class="fab fa-whatsapp" style="color:#4ADE80;margin-right:6px;"></i>+62 851-7521-2285</a></li>
                    <li><a href="<?= $waSecondaryUrl ?>" target="_blank" rel="noopener noreferrer"><i class="fab fa-whatsapp" style="color:#4ADE80;margin-right:6px;"></i>+62 858-9993-6099</a></li>
                    <li><a href="#konsultasi-demo">Formulir Konsultasi &amp; Demo</a></li>
                    <li><a href="#tentang-nos">Tata Kelola &amp; Keamanan Data</a></li>
                </ul>
            </div>
        </div>
        <div class="lp-footer-bottom">
            <span>&copy; <?= date('Y') ?> PT. Strazetta Teknologi Solusindo — NOS (Nalarist Operating System). Seluruh hak cipta dilindungi.</span>
            <span>Integrated Digital Operations Platform for Schools &amp; Madrasahs</span>
        </div>
    </div>
</footer>

<a href="<?= $waPrimaryUrl ?>" target="_blank" rel="noopener noreferrer" class="lp-wa-float" aria-label="Chat WhatsApp Resmi Tim NOS">
    <i class="fab fa-whatsapp" style="font-size:1.15rem;"></i>
    <span>Chat Tim NOS</span>
</a>

<script>
(function () {
    // Mobile Drawer Toggle
    var menuBtn = document.getElementById('lpMenuBtn');
    var drawer  = document.getElementById('lpMobileDrawer');
    if (menuBtn && drawer) {
        menuBtn.addEventListener('click', function () {
            var open = drawer.classList.toggle('is-open');
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        drawer.querySelectorAll('a').forEach(function (a) {
            a.addEventListener('click', function () {
                drawer.classList.remove('is-open');
                menuBtn.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Scroll-Spy for Sticky Header Active State
    var navLinks = document.querySelectorAll('.lp-nav a[href^="#"]');
    if ('IntersectionObserver' in window && navLinks.length) {
        var secMap = {};
        navLinks.forEach(function (lnk) {
            var id = lnk.getAttribute('href').slice(1);
            var el = document.getElementById(id);
            if (el) secMap[id] = lnk;
        });
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting && secMap[entry.target.id]) {
                    navLinks.forEach(function (l) { l.classList.remove('is-active'); });
                    secMap[entry.target.id].classList.add('is-active');
                }
            });
        }, { rootMargin: '-25% 0px -65% 0px' });
        Object.keys(secMap).forEach(function (id) {
            if (id !== 'beranda') io.observe(document.getElementById(id));
        });
    }

    // Dashboard Tabs
    document.querySelectorAll('.lp-tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var grp = btn.getAttribute('data-tab-group');
            var key = btn.getAttribute('data-tab');
            document.querySelectorAll('.lp-tab-btn[data-tab-group="' + grp + '"]').forEach(function (b) {
                b.classList.remove('is-active');
                b.setAttribute('aria-selected', 'false');
            });
            document.querySelectorAll('.lp-tab-panel[data-panel-group="' + grp + '"]').forEach(function (p) { p.classList.remove('is-active'); });
            btn.classList.add('is-active');
            btn.setAttribute('aria-selected', 'true');
            var target = document.querySelector('.lp-tab-panel[data-panel-group="' + grp + '"][data-panel="' + key + '"]');
            if (target) target.classList.add('is-active');
        });
    });

    // Monthly / Annual Pricing Toggle
    document.querySelectorAll('.lp-billing-opt').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var mode = btn.getAttribute('data-billing');
            document.querySelectorAll('.lp-billing-opt').forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            document.querySelectorAll('.lp-price-val').forEach(function (box) {
                var numEl  = box.querySelector('.js-price-num');
                var unitEl = box.querySelector('.js-price-unit');
                if (mode === 'annual') {
                    numEl.textContent  = box.getAttribute('data-price-yr');
                    unitEl.textContent = '/ tahun (estimasi)';
                } else {
                    numEl.textContent  = box.getAttribute('data-price-mo');
                    unitEl.textContent = '/ bulan (estimasi)';
                }
            });
        });
    });

    // FAQ Accordion
    document.querySelectorAll('.lp-faq-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var item = btn.closest('.lp-faq-item');
            var open = item.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });

    // AJAX Lead Qualification Form Submission
    var form = document.getElementById('lpLeadForm');
    var alertBox = document.getElementById('lpFormAlert');
    var submitBtn = document.getElementById('lpSubmitBtn');
    if (form && window.fetch) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var nama = form.querySelector('#f_nama').value.trim();
            var sek  = form.querySelector('#f_sekolah').value.trim();
            var wa   = form.querySelector('#f_wa').value.replace(/[^0-9]/g, '');
            if (!nama || !sek || wa.length < 9) {
                alertBox.className = 'lp-alert lp-alert-err';
                alertBox.textContent = 'Mohon lengkapi Nama, Nama Sekolah/Yayasan, dan Nomor WhatsApp aktif (minimal 9 digit).';
                alertBox.style.display = 'block';
                return;
            }
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim Permintaan...';
            fetch(form.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form)
            })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                alertBox.className = 'lp-alert ' + (res && res.status ? 'lp-alert-ok' : 'lp-alert-err');
                alertBox.textContent = (res && res.message) ? res.message : 'Terjadi kesalahan saat memproses permintaan.';
                alertBox.style.display = 'block';
                if (res && res.status) { form.reset(); }
            })
            .catch(function () {
                alertBox.className = 'lp-alert lp-alert-err';
                alertBox.textContent = 'Koneksi bermasalah. Silakan coba lagi.';
                alertBox.style.display = 'block';
            })
            .finally(function () {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="fas fa-paper-plane"></i> Kirim Permintaan Demo &amp; Konsultasi';
            });
        });
    }
})();

function prefillJenjang(j) {
    var el = document.getElementById('f_jenjang');
    if (el) el.value = j;
}
function prefillPaket(p) {
    var el = document.getElementById('inpPaketMinat');
    if (el) el.value = p;
}
function prefillKebutuhan(k) {
    var el = document.getElementById('f_kebutuhan');
    if (el) el.value = k;
}
</script>
</body>
</html>
