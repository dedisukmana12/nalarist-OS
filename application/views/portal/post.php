<?php
$primary = $cfg->primary_color ?: '#059669';
$secondary = $cfg->secondary_color ?: '#0f766e';
$title = ($post->seo_title ?: $post->title) . ' — ' . $school_ctx['nama_sekolah'];
$seoDesc = $post->seo_description ?: substr(strip_tags($post->summary ?: $post->content), 0, 155);
$logoUrl = !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/favicon.png');
$coverUrl = $this->webprofile->formatDriveUrl($post->cover_drive_url);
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
    <meta name="keywords" content="<?= html_escape($post->seo_keywords ?: $cfg->seo_keywords) ?>">
    <link rel="canonical" href="<?= base_url('portal/read/' . $post->slug) ?>">
    <link rel="shortcut icon" href="<?= $logoUrl ?>" type="image/x-icon">

    <!-- OpenGraph / Social Media Card -->
    <meta property="og:type" content="article">
    <meta property="og:url" content="<?= base_url('portal/read/' . $post->slug) ?>">
    <meta property="og:title" content="<?= html_escape($post->title) ?>">
    <meta property="og:description" content="<?= html_escape($seoDesc) ?>">
    <meta property="og:image" content="<?= html_escape($coverUrl ?: $logoUrl) ?>">

    <!-- Schema.org JSON-LD Article Schema for Google Search -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "NewsArticle",
      "headline": "<?= html_escape($post->title) ?>",
      "image": ["<?= $coverUrl ?: $logoUrl ?>"],
      "datePublished": "<?= date('c', strtotime($post->published_at)) ?>",
      "dateModified": "<?= date('c', strtotime($post->updated_at ?: $post->published_at)) ?>",
      "author": [{
          "@type": "Person",
          "name": "<?= html_escape($post->author_name) ?>"
      }],
      "publisher": {
          "@type": "Organization",
          "name": "<?= html_escape($school_ctx['nama_sekolah']) ?>",
          "logo": {
            "@type": "ImageObject",
            "url": "<?= $logoUrl ?>"
          }
      },
      "description": "<?= html_escape($seoDesc) ?>"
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
        }
        .navbar-portal {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }
        .article-content {
            font-size: 1.08rem;
            line-height: 1.85;
            color: #334155;
        }
        .article-content p {
            margin-bottom: 1.5rem;
        }
        .footer-portal {
            background: #0f172a;
            color: #94a3b8;
            padding: 4rem 0 2rem;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-light navbar-portal py-3">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="<?= base_url('portal') ?>">
                <img src="<?= $logoUrl ?>" alt="Logo" style="height: 38px;" class="mr-2 rounded">
                <span class="font-weight-bold text-dark" style="font-size: 1.05rem;"><?= html_escape($school_ctx['nama_sekolah']) ?></span>
            </a>
            <div class="ml-auto d-flex align-items-center">
                <a href="<?= base_url('portal') ?>" class="btn btn-outline-secondary btn-sm mr-2">&larr; Kembali ke Beranda</a>
                <a href="<?= base_url('auth') ?>" class="btn btn-success btn-sm font-weight-bold">Portal CBT</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Article Header -->
                <div class="mb-4">
                    <span class="badge badge-success px-3 py-1 mb-2 font-weight-bold"><?= html_escape($post->category) ?></span>
                    <h1 class="font-weight-800 text-dark display-5 mb-3" style="letter-spacing: -0.02em; line-height: 1.25;">
                        <?= html_escape($post->title) ?>
                    </h1>
                    <div class="d-flex align-items-center text-muted small pb-3 border-bottom">
                        <span class="mr-3"><i class="fas fa-user-edit mr-1"></i> <?= html_escape($post->author_name) ?></span>
                        <span class="mr-3"><i class="fas fa-calendar-alt mr-1"></i> <?= date('d F Y', strtotime($post->published_at)) ?></span>
                        <span><i class="fas fa-eye mr-1"></i> <?= (int)$post->views ?> pembaca</span>
                    </div>
                </div>

                <!-- Cover Image -->
                <?php if ($coverUrl): ?>
                    <div class="mb-4">
                        <img src="<?= $coverUrl ?>" alt="<?= html_escape($post->title) ?>" class="img-fluid rounded-lg shadow-sm w-100" style="max-height: 440px; object-fit: cover;">
                    </div>
                <?php endif; ?>

                <!-- Article Body -->
                <div class="article-content bg-white p-4 p-md-5 rounded-lg shadow-sm border mb-5">
                    <?= nl2br($post->content) ?>
                </div>

                <!-- Back to Portal Button -->
                <div class="text-center">
                    <a href="<?= base_url('portal') ?>" class="btn btn-outline-success font-weight-bold px-4 py-2 rounded-pill">
                        &larr; Lihat Warta & Berita Lainnya di Portal
                    </a>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer-portal mt-5">
        <div class="container text-center small">
            &copy; <?= date('Y') ?> <strong><?= html_escape($school_ctx['nama_sekolah']) ?></strong>. All rights reserved.
        </div>
    </footer>

</body>
</html>
