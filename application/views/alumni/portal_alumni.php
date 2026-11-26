<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($judul ?? 'Induk Alumni & Komunitas') ?> — <?= htmlspecialchars($setting->nama_sekolah ?? 'Madrasah') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/css/adminlte.min.css') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f4f6f9; }
        .hero-banner { background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%); color: white; padding: 40px 0; margin-bottom: 25px; }
    </style>
</head>
<body>
    <div class="hero-banner shadow-sm">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <span class="badge badge-light text-primary font-weight-bold mb-2">Portal Resmi Alumni</span>
                    <h2 class="font-weight-bold mb-1"><?= htmlspecialchars($setting->nama_sekolah ?? 'MA Bojongjati') ?></h2>
                    <p class="lead mb-0 text-white-50"><?= htmlspecialchars($subjudul ?? 'Jejaring Silaturahmi, Struktur Pengurus Lintas Generasi & Peluang Karir') ?></p>
                </div>
                <div class="col-md-4 text-md-right mt-3 mt-md-0">
                    <a href="<?= base_url('portal') ?>" class="btn btn-outline-light btn-sm mr-2"><i class="fas fa-home mr-1"></i> Website Utama</a>
                    <a href="<?= base_url('auth') ?>" class="btn btn-light btn-sm font-weight-bold text-primary"><i class="fas fa-lock mr-1"></i> Login Staf/Guru</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container pb-5">
        <?php $this->load->view('alumni/index'); ?>
    </div>

    <footer class="bg-white py-4 border-top text-center text-muted small">
        <div class="container">
            &copy; <?= date('Y') ?> <strong><?= htmlspecialchars($setting->nama_sekolah ?? 'MA Bojongjati') ?></strong>. Induk Alumni & Komunitas Silaturahmi.
        </div>
    </footer>

    <script src="<?= base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
