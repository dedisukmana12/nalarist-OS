<?php
$primary = $cfg->primary_color ?: '#059669';
$secondary = $cfg->secondary_color ?: '#0f766e';
$title = $cfg->site_title ?: $school_ctx['nama_sekolah'] . ' — Portal Resmi';
$seoDesc = $cfg->seo_description ?: $cfg->about_text;
$logoUrl = !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/favicon.png');
$brochureUrl = $this->webprofile->formatDriveUrl($cfg->gdrive_brochure_url);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- SEO Meta Tags -->
    <title><?= html_escape($title) ?></title>
    <meta name="description" content="<?= html_escape($seoDesc) ?>">
    <meta name="keywords" content="<?= html_escape($cfg->seo_keywords) ?>">
    <link rel="canonical" href="<?= base_url('portal') ?>">
    <link rel="shortcut icon" href="<?= $logoUrl ?>" type="image/x-icon">

    <!-- OpenGraph / Social Media -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= base_url('portal') ?>">
    <meta property="og:title" content="<?= html_escape($title) ?>">
    <meta property="og:description" content="<?= html_escape($seoDesc) ?>">
    <meta property="og:image" content="<?= html_escape($cfg->og_image_url ?: $logoUrl) ?>">

    <!-- Schema.org JSON-LD Structured Data for Google -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "EducationalOrganization",
      "name": "<?= html_escape($school_ctx['nama_sekolah']) ?>",
      "url": "<?= base_url('portal') ?>",
      "logo": "<?= $logoUrl ?>",
      "description": "<?= html_escape($seoDesc) ?>",
      "address": {
        "@type": "PostalAddress",
        "streetAddress": "<?= html_escape($school_ctx['alamat']) ?>",
        "addressLocality": "<?= html_escape($school_ctx['kota']) ?>",
        "addressRegion": "<?= html_escape($school_ctx['provinsi']) ?>",
        "addressCountry": "ID"
      }
    }
    </script>

    <!-- Typography & Icons -->
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">

    <style>
        :root {
            --brand-primary: <?= $primary ?>;
            --brand-secondary: <?= $secondary ?>;
            --brand-primary-soft: rgba(5, 150, 105, 0.08);
        }
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            color: #1e293b;
            background-color: #f8fafc;
            overflow-x: hidden;
        }
        .navbar-portal {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(226, 232, 240, 0.8);
            transition: all 0.3s ease;
        }
        .btn-brand {
            background-color: var(--brand-primary);
            color: #ffffff !important;
            border: none;
            font-weight: 600;
            border-radius: 9999px;
            padding: 0.6rem 1.4rem;
            transition: all 0.2s ease;
        }
        .btn-brand:hover {
            opacity: 0.92;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(5, 150, 105, 0.25);
        }
        .btn-brand-outline {
            border: 2px solid var(--brand-primary);
            color: var(--brand-primary) !important;
            font-weight: 600;
            border-radius: 9999px;
            padding: 0.55rem 1.35rem;
            transition: all 0.2s ease;
        }
        .btn-brand-outline:hover {
            background-color: var(--brand-primary-soft);
        }
        .hero-section {
            background: radial-gradient(circle at top right, rgba(5, 150, 105, 0.12), transparent 50%),
                        radial-gradient(circle at bottom left, rgba(15, 118, 110, 0.08), transparent 40%),
                        #ffffff;
            padding: 6.5rem 0 4.5rem;
            border-bottom: 1px solid #e2e8f0;
        }
        .kicker-badge {
            background-color: var(--brand-primary-soft);
            color: var(--brand-primary);
            font-size: 0.82rem;
            font-weight: 700;
            padding: 0.35rem 0.9rem;
            border-radius: 9999px;
            display: inline-flex;
            align-items: center;
            border: 1px solid rgba(5, 150, 105, 0.2);
            margin-bottom: 1rem;
        }
        .card-bento {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            overflow: hidden;
        }
        .card-bento:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 28px -6px rgba(15, 23, 42, 0.08);
            border-color: #cbd5e1;
        }
        .counter-pill {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1rem;
            padding: 1.25rem 1.5rem;
            text-align: center;
        }
        .section-header {
            margin-bottom: 3rem;
            text-align: center;
        }
        .section-title {
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0f172a;
        }
        .footer-portal {
            background: #0f172a;
            color: #94a3b8;
            padding: 4.5rem 0 2rem;
        }
    </style>
</head>
<body>

    <!-- Top Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light fixed-top navbar-portal">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="<?= base_url('portal') ?>">
                <img src="<?= $logoUrl ?>" alt="Logo" style="height: 40px;" class="mr-2 rounded">
                <div>
                    <span class="font-weight-bold text-dark d-block" style="font-size: 1.05rem; line-height: 1.1;"><?= html_escape($school_ctx['nama_sekolah']) ?></span>
                    <span class="text-muted" style="font-size: 0.75rem;"><?= html_escape($school_ctx['satuan_pend']) ?></span>
                </div>
            </a>
            <button class="navbar-toggler border-0" type="button" data-toggle="collapse" data-target="#navContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navContent">
                <ul class="navbar-nav mx-auto">
                    <li class="nav-item"><a class="nav-link font-weight-600 px-3" href="#beranda">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link font-weight-600 px-3" href="#program">Program Khas</a></li>
                    <li class="nav-item"><a class="nav-link font-weight-600 px-3" href="#sambutan">Sambutan</a></li>
                    <li class="nav-item"><a class="nav-link font-weight-600 px-3" href="#berita">Berita</a></li>
                    <li class="nav-item"><a class="nav-link font-weight-600 px-3" href="#kontak">Kontak</a></li>
                </ul>
                <div class="d-flex align-items-center gap-2 mt-2 mt-lg-0">
                    <a href="<?= base_url('auth') ?>" class="btn btn-brand-outline mr-2 text-sm">
                        <i class="fas fa-sign-in-alt mr-1"></i> Portal CBT / Login
                    </a>
                    <?php if ($brochureUrl): ?>
                    <a href="<?= $brochureUrl ?>" target="_blank" class="btn btn-brand text-sm shadow-sm">
                        <i class="fab fa-google-drive mr-1"></i> Brosur PPDB
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="beranda" class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-7 pr-lg-5">
                    <?php if ($cfg->hero_badge): ?>
                        <div class="kicker-badge">
                            <i class="fas fa-sparkles mr-2"></i> <?= html_escape($cfg->hero_badge) ?>
                        </div>
                    <?php endif; ?>

                    <h1 class="font-weight-800 display-4 text-dark mb-3" style="letter-spacing: -0.03em; line-height: 1.15;">
                        <?= html_escape($cfg->hero_headline ?: 'Membentuk Generasi Pemimpin Berkarakter & Unggul') ?>
                    </h1>

                    <p class="lead text-secondary mb-4" style="font-size: 1.1rem; line-height: 1.6;">
                        <?= nl2br(html_escape($cfg->hero_subheadline ?: $cfg->about_text)) ?>
                    </p>

                    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
                        <a href="<?= html_escape($cfg->hero_cta_url ?: '#kontak') ?>" class="btn btn-brand shadow-sm mr-2 mb-2">
                            <?= html_escape($cfg->hero_cta_text ?: 'Daftar Sekarang') ?> &rarr;
                        </a>
                        <a href="#sambutan" class="btn btn-brand-outline mb-2">
                            <i class="fas fa-book-reader mr-1"></i> Sambutan Kepala
                        </a>
                    </div>

                    <!-- Fast Facts Live Metrics -->
                    <div class="row mt-4 pt-2">
                        <div class="col-4">
                            <div class="counter-pill">
                                <div class="h3 font-weight-bold text-dark mb-0"><?= (int)$school_ctx['total_siswa'] ?>+</div>
                                <div class="text-muted text-xs font-weight-bold uppercase">Santri Aktif</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="counter-pill">
                                <div class="h3 font-weight-bold text-dark mb-0"><?= (int)$school_ctx['total_guru'] ?></div>
                                <div class="text-muted text-xs font-weight-bold uppercase">Asatidz & Guru</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="counter-pill">
                                <div class="h3 font-weight-bold text-dark mb-0"><?= (int)$school_ctx['total_kelas'] ?></div>
                                <div class="text-muted text-xs font-weight-bold uppercase">Rombel Kelas</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-5 mt-5 mt-lg-0">
                    <div class="card-bento shadow-lg border-0 p-3 bg-white">
                        <?php if ($cfg->video_profil_url && (strpos($cfg->video_profil_url, 'youtube.com') !== false || strpos($cfg->video_profil_url, 'youtu.be') !== false)): 
                            preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $cfg->video_profil_url, $match);
                            $ytId = $match[1] ?? '';
                        ?>
                            <div class="embed-responsive embed-responsive-16by9 rounded-lg">
                                <iframe class="embed-responsive-item" src="https://www.youtube.com/embed/<?= $ytId ?>" allowfullscreen></iframe>
                            </div>
                        <?php else: ?>
                            <div class="p-4 text-center bg-light rounded-lg">
                                <img src="<?= $logoUrl ?>" alt="Logo" style="max-height: 120px;" class="mb-3">
                                <h5 class="font-weight-bold text-dark mb-1"><?= html_escape($school_ctx['nama_sekolah']) ?></h5>
                                <p class="text-muted small mb-0"><?= html_escape($school_ctx['alamat']) ?>, <?= html_escape($school_ctx['kota']) ?></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Dynamic Modular Sections (Signature Programs, DU/DI, Tahfidz, dsb) -->
    <section id="program" class="py-5 bg-light">
        <div class="container py-4">
            <?php foreach ($sections as $sec): ?>
                <div class="section-header">
                    <?php if ($sec->badge): ?>
                        <span class="kicker-badge mb-2"><?= html_escape($sec->badge) ?></span>
                    <?php endif; ?>
                    <h2 class="section-title"><?= html_escape($sec->title) ?></h2>
                    <?php if ($sec->subtitle): ?>
                        <p class="text-muted lead small max-w-xl mx-auto"><?= html_escape($sec->subtitle) ?></p>
                    <?php endif; ?>
                </div>

                <div class="row mb-5">
                    <?php if (!empty($sec->items)): ?>
                        <?php foreach ($sec->items as $it): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card-bento h-100 p-4 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-3">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: var(--brand-primary-soft); color: var(--brand-primary);">
                                            <i class="<?= html_escape($it->icon_class ?: 'fas fa-star') ?> fa-lg"></i>
                                        </div>
                                        <?php if ($it->badge): ?>
                                            <span class="badge badge-success px-2 py-1"><?= html_escape($it->badge) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <h5 class="font-weight-bold text-dark mb-1"><?= html_escape($it->title) ?></h5>
                                    <?php if ($it->subtitle): ?>
                                        <div class="small font-weight-600 text-secondary mb-2"><?= html_escape($it->subtitle) ?></div>
                                    <?php endif; ?>
                                    <p class="text-muted small mb-0" style="line-height: 1.6;"><?= nl2br(html_escape($it->content)) ?></p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Sambutan Kepala Sekolah -->
    <section id="sambutan" class="py-5 bg-white border-top border-bottom">
        <div class="container py-4">
            <div class="row align-items-center">
                <div class="col-md-4 text-center mb-4 mb-md-0">
                    <div class="position-relative d-inline-block">
                        <?php $fotoKepala = $this->webprofile->formatDriveUrl($cfg->foto_kepala); ?>
                        <img src="<?= $fotoKepala ?: $logoUrl ?>" alt="Kepala Sekolah" class="rounded-circle shadow-lg border p-1" style="width: 220px; height: 220px; object-fit: cover;">
                        <div class="bg-success text-white small font-weight-bold py-1 px-3 rounded-pill position-absolute" style="bottom: 5px; left: 50%; transform: translateX(-50%); white-space: nowrap;">
                            Kepala Madrasah
                        </div>
                    </div>
                </div>
                <div class="col-md-8 pl-md-5">
                    <span class="kicker-badge mb-2">Sambutan Resmi</span>
                    <h3 class="font-weight-800 text-dark mb-3">Membangun Peradaban Melalui Pendidikan Bermutu</h3>
                    <div class="text-secondary lead small mb-4" style="line-height: 1.75; font-size: 1.05rem;">
                        <?= nl2br(html_escape($cfg->sambutan_kepala ?: 'Selamat datang di portal resmi madrasah. Bersama kami, putra-putri Anda dipersiapkan menjadi pribadi berwawasan luas dan berakhlak mulia.')) ?>
                    </div>
                    <div class="font-weight-bold text-dark h6 mb-0"><?= html_escape($cfg->nama_kepala ?: $school_ctx['kepala_sekolah']) ?></div>
                    <div class="text-muted small">Kepala <?= html_escape($school_ctx['satuan_pend']) ?> <?= html_escape($school_ctx['nama_sekolah']) ?></div>
                </div>
            </div>
        </div>
    </section>

    <!-- Berita & Publikasi -->
    <section id="berita" class="py-5 bg-light">
        <div class="container py-4">
            <div class="section-header">
                <span class="kicker-badge mb-2">Kabar & Opini</span>
                <h2 class="section-title">Warta & Prestasi Santri</h2>
                <p class="text-muted lead small">Dokumentasi kegiatan dan prestasi terkini seputar madrasah</p>
            </div>

            <div class="row">
                <?php if (empty($posts)): ?>
                    <div class="col-12 text-center text-muted small py-4">
                        Belum ada warta terbaru yang diterbitkan.
                    </div>
                <?php else: ?>
                    <?php foreach ($posts as $p): ?>
                    <div class="col-md-4 mb-4">
                        <div class="card-bento h-100 d-flex flex-column">
                            <?php $coverUrl = $this->webprofile->formatDriveUrl($p->cover_drive_url); ?>
                            <?php if ($coverUrl): ?>
                                <img src="<?= $coverUrl ?>" alt="<?= html_escape($p->title) ?>" class="card-img-top" style="height: 180px; object-fit: cover;">
                            <?php endif; ?>
                            <div class="p-4 d-flex flex-column flex-fill justify-content-between">
                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="badge badge-light border text-xs"><?= html_escape($p->category) ?></span>
                                        <small class="text-muted"><?= date('d M Y', strtotime($p->published_at)) ?></small>
                                    </div>
                                    <h6 class="font-weight-bold text-dark mb-2">
                                        <a href="<?= base_url('portal/read/' . $p->slug) ?>" class="text-dark text-decoration-none"><?= html_escape($p->title) ?></a>
                                    </h6>
                                    <p class="text-muted small mb-0"><?= html_escape(substr(strip_tags($p->summary ?: $p->content), 0, 110)) ?>...</p>
                                </div>
                                <div class="mt-3 pt-3 border-top d-flex justify-content-between align-items-center">
                                    <span class="text-muted text-xs"><i class="fas fa-user-edit mr-1"></i> <?= html_escape($p->author_name) ?></span>
                                    <a href="<?= base_url('portal/read/' . $p->slug) ?>" class="font-weight-bold small text-success text-decoration-none">Baca &rarr;</a>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer id="kontak" class="footer-portal">
        <div class="container">
            <div class="row mb-5">
                <div class="col-lg-5 mb-4 mb-lg-0">
                    <div class="d-flex align-items-center mb-3">
                        <img src="<?= $logoUrl ?>" alt="Logo" style="height: 48px;" class="mr-2 rounded bg-white p-1">
                        <div>
                            <h5 class="text-white font-weight-bold mb-0"><?= html_escape($school_ctx['nama_sekolah']) ?></h5>
                            <small class="text-muted">NPSN: <?= html_escape($school_ctx['npsn']) ?></small>
                        </div>
                    </div>
                    <p class="small text-muted mb-3 pr-lg-4"><?= html_escape($cfg->about_text) ?></p>
                    <div class="small text-muted"><i class="fas fa-map-marker-alt text-success mr-2"></i> <?= html_escape($school_ctx['alamat']) ?>, <?= html_escape($school_ctx['kota']) ?>, <?= html_escape($school_ctx['provinsi']) ?></div>
                </div>
                <div class="col-lg-3 col-6 mb-4 mb-lg-0">
                    <h6 class="text-white font-weight-bold mb-3">Akses Cepat</h6>
                    <ul class="list-unstyled small">
                        <li class="mb-2"><a href="<?= base_url('auth') ?>" class="text-muted text-decoration-none">Login Portal CBT / Siswa</a></li>
                        <li class="mb-2"><a href="<?= base_url('orangtua/aktivasi') ?>" class="text-muted text-decoration-none">Aktivasi Akun Wali Siswa</a></li>
                        <li class="mb-2"><a href="<?= base_url('portal/sitemap') ?>" class="text-muted text-decoration-none">Sitemap SEO XML</a></li>
                    </ul>
                </div>
                <div class="col-lg-4 col-6">
                    <h6 class="text-white font-weight-bold mb-3">Penerimaan Siswa (PPDB)</h6>
                    <p class="small text-muted mb-3">Hubungi tim panitia PPDB untuk konsultasi pendaftaran dan informasi program bimbingan khusus.</p>
                    <?php if ($brochureUrl): ?>
                        <a href="<?= $brochureUrl ?>" target="_blank" class="btn btn-sm btn-outline-light rounded-pill mb-2">
                            <i class="fab fa-google-drive mr-1"></i> Unduh Brosur PDF
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="pt-4 border-top border-secondary text-center small text-muted">
                &copy; <?= date('Y') ?> <strong><?= html_escape($school_ctx['nama_sekolah']) ?></strong>. Didukung oleh Sistem Ekosistem NOS.
            </div>
        </div>
    </footer>

    <script src="<?= base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
