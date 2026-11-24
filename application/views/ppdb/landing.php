<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$logoKanan = !empty($setting->logo_kanan) ? base_url($setting->logo_kanan) : base_url('assets/img/brand-mark.svg');
$namaSekolah = !empty($setting->sekolah) ? html_escape($setting->sekolah) : 'MA BojongJati';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $judul ?> — <?= $namaSekolah ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/tokens.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-core.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-components.css?v=20261124') ?>">
    <style>
        body { background: #f8fafc; font-family: 'Plus Jakarta Sans', sans-serif; color: #1e293b; }
        .ppdb-hero {
            background: linear-gradient(135deg, #064e3b 0%, #047857 50%, #0f766e 100%);
            color: #fff; padding: 4.5rem 1rem 3.5rem; text-align: center; position: relative; overflow: hidden;
        }
        .ppdb-hero::after {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(circle at 80% 20%, rgba(255,255,255,0.1) 0%, transparent 50%);
            pointer-events: none;
        }
        .ppdb-badge {
            display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(255,255,255,0.18);
            border: 1px solid rgba(255,255,255,0.3); padding: 0.35rem 1rem; border-radius: 999px;
            font-size: 0.82rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;
        }
        .ppdb-card-jalur {
            border: 1px solid #e2e8f0; border-radius: 14px; transition: all 0.25s ease;
            background: #fff; height: 100%; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.04);
        }
        .ppdb-card-jalur:hover {
            transform: translateY(-4px); box-shadow: 0 10px 15px -3px rgba(0,0,0,0.08);
            border-color: #10b981;
        }
        .ppdb-btn-cta {
            background: #10b981; color: #fff; font-weight: 700; border-radius: 10px;
            padding: 0.75rem 2rem; font-size: 1.05rem; box-shadow: 0 4px 12px rgba(16,185,129,0.35);
            transition: all 0.2s;
        }
        .ppdb-btn-cta:hover { background: #059669; color: #fff; transform: translateY(-2px); }
    </style>
</head>
<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom py-2 shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="<?= base_url('ppdb') ?>" style="gap: 0.6rem;">
                <img src="<?= $logoKanan ?>" alt="Logo" style="height: 38px; width: auto; object-fit: contain;">
                <div>
                    <strong style="font-size: 1.05rem; display: block; line-height: 1.1; color: #064e3b;"><?= $namaSekolah ?></strong>
                    <small class="text-muted" style="font-size: 0.75rem; letter-spacing: 0.3px;">PPDB ONLINE RESMI</small>
                </div>
            </a>
            <div class="ml-auto d-flex align-items-center" style="gap: 0.5rem;">
                <a href="<?= base_url('ppdb/portal') ?>" class="btn btn-sm btn-outline-success font-weight-bold">
                    <i class="fas fa-sign-in-alt mr-1"></i> Masuk Akun Peserta
                </a>
                <a href="<?= base_url('auth') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-user-shield mr-1"></i> Panitia / Guru
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <header class="ppdb-hero">
        <div class="container" style="position: relative; z-index: 2;">
            <div class="ppdb-badge mb-3">
                <i class="fas fa-sparkles"></i> Tahun Ajaran 2026/2027
            </div>
            <h1 class="font-weight-bold mb-3" style="font-size: 2.2rem; letter-spacing: -0.5px;">
                Penerimaan Peserta Didik Baru (PPDB Online)
            </h1>
            <p class="mx-auto mb-4" style="max-width: 680px; font-size: 1.05rem; opacity: 0.9; line-height: 1.6;">
                Bergabunglah bersama keluarga besar <strong><?= $namaSekolah ?></strong>. Nikmati kemudahan pendaftaran digital, verifikasi berkas terpadu, dan asesmen mandiri berbasis teknologi modern.
            </p>

            <?php if (!empty($gelombang)): ?>
                <div class="card d-inline-block border-0 shadow-lg text-dark mx-auto text-left mb-4" style="border-radius: 16px; max-width: 580px; width: 100%;">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center justify-content-between flex-wrap mb-2" style="gap: 0.5rem;">
                            <span class="badge badge-success px-3 py-1 font-weight-bold text-uppercase" style="font-size: 0.8rem;">
                                <i class="fas fa-check-circle mr-1"></i> Pendaftaran Dibuka
                            </span>
                            <span class="text-muted small nos-tabular">
                                <i class="far fa-calendar-alt mr-1"></i> s.d <?= date('d M Y', strtotime($gelombang->tgl_selesai)) ?>
                            </span>
                        </div>
                        <h4 class="font-weight-bold mb-1" style="font-size: 1.25rem; color: #064e3b;"><?= html_escape($gelombang->nama) ?></h4>
                        <p class="small text-muted mb-3"><?= html_escape($gelombang->keterangan ?: 'Pendaftaran reguler calon peserta didik baru.') ?></p>
                        <div class="d-flex align-items-center justify-content-between pt-3 border-top flex-wrap" style="gap: 0.75rem;">
                            <div>
                                <small class="text-muted d-block" style="font-size: 0.72rem; text-transform: uppercase;">Biaya Formulir</small>
                                <strong class="text-success nos-tabular" style="font-size: 1.25rem;">
                                    <?= (float)$gelombang->biaya_daftar > 0 ? 'Rp ' . number_format($gelombang->biaya_daftar, 0, ',', '.') : 'GRATIS' ?>
                                </strong>
                            </div>
                            <a href="<?= base_url('ppdb/daftar') ?>" class="btn ppdb-btn-cta">
                                <i class="fas fa-edit mr-1"></i> Daftar Sekarang &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-warning d-inline-block px-4 py-3" style="border-radius: 12px;">
                    <i class="fas fa-info-circle mr-1"></i> Saat ini belum ada gelombang pendaftaran yang dibuka. Silakan hubungi panitia sekolah.
                </div>
            <?php endif; ?>
        </div>
    </header>

    <!-- Jalur Pendaftaran -->
    <section class="py-5">
        <div class="container">
            <div class="text-center mb-5">
                <span class="text-success font-weight-bold small text-uppercase" style="letter-spacing: 1px;">Pilihan Masuk</span>
                <h2 class="font-weight-bold mb-2" style="font-size: 1.6rem;">Jalur Penerimaan Peserta Didik</h2>
                <p class="text-muted small mx-auto" style="max-width: 500px;">Pilih jalur pendaftaran yang paling sesuai dengan bakat, minat, dan kualifikasi calon siswa.</p>
            </div>

            <div class="row">
                <?php foreach ($jalur as $j): ?>
                    <div class="col-12 col-md-6 col-lg-3 mb-4">
                        <div class="card ppdb-card-jalur p-3">
                            <div class="mb-2">
                                <span class="badge badge-light text-primary font-weight-bold"><?= html_escape($j->kode) ?></span>
                            </div>
                            <h5 class="font-weight-bold mb-2" style="font-size: 1.05rem;"><?= html_escape($j->nama) ?></h5>
                            <p class="small text-muted mb-3" style="line-height: 1.5; flex-grow: 1;"><?= html_escape($j->deskripsi) ?></p>
                            <?php if (!empty($j->syarat_khusus)): ?>
                                <div class="p-2 rounded bg-light small mb-2 border">
                                    <strong class="d-block text-muted" style="font-size: 0.72rem;">Syarat Khusus:</strong>
                                    <span><?= html_escape($j->syarat_khusus) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Alur Pendaftaran -->
    <section class="py-5 bg-white border-top border-bottom">
        <div class="container">
            <div class="text-center mb-5">
                <span class="text-success font-weight-bold small text-uppercase" style="letter-spacing: 1px;">Tahapan Mudah</span>
                <h2 class="font-weight-bold mb-2" style="font-size: 1.6rem;">Alur Pendaftaran 5 Langkah</h2>
                <p class="text-muted small">Seluruh proses pendaftaran dilakukan secara transparan dan terdata secara digital.</p>
            </div>

            <div class="row text-center">
                <div class="col-12 col-md-2 mb-3">
                    <div class="p-3 bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px;">
                        <i class="fas fa-file-alt text-success" style="font-size: 1.4rem;"></i>
                    </div>
                    <h6 class="font-weight-bold mb-1">1. Isi Formulir</h6>
                    <small class="text-muted">Isi biodata calon siswa &amp; orang tua</small>
                </div>
                <div class="col-12 col-md-2 mb-3">
                    <div class="p-3 bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px;">
                        <i class="fas fa-qrcode text-success" style="font-size: 1.4rem;"></i>
                    </div>
                    <h6 class="font-weight-bold mb-1">2. Biaya Formulir</h6>
                    <small class="text-muted">Bayar via QRIS / Bank jika berbayar</small>
                </div>
                <div class="col-12 col-md-2 mb-3">
                    <div class="p-3 bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px;">
                        <i class="fas fa-upload text-success" style="font-size: 1.4rem;"></i>
                    </div>
                    <h6 class="font-weight-bold mb-1">3. Unggah Berkas</h6>
                    <small class="text-muted">Upload KK, Akta, Rapor / Ijazah</small>
                </div>
                <div class="col-12 col-md-2 mb-3">
                    <div class="p-3 bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px;">
                        <i class="fas fa-laptop-code text-success" style="font-size: 1.4rem;"></i>
                    </div>
                    <h6 class="font-weight-bold mb-1">4. Tes Asesmen</h6>
                    <small class="text-muted">Ujian pemetaan bakat &amp; potensi CBT</small>
                </div>
                <div class="col-12 col-md-4 mb-3">
                    <div class="p-3 bg-light rounded-circle d-inline-flex align-items-center justify-content-center mb-2" style="width: 56px; height: 56px;">
                        <i class="fas fa-award text-success" style="font-size: 1.4rem;"></i>
                    </div>
                    <h6 class="font-weight-bold mb-1">5. Pengumuman &amp; Registrasi</h6>
                    <small class="text-muted">Cek kelulusan &amp; langsung jadi Siswa Aktif</small>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="py-4 text-center text-muted small bg-light">
        <div class="container">
            &copy; 2026 <strong><?= $namaSekolah ?></strong> &bull; NOS Admission Ecosystem
        </div>
    </footer>
</body>
</html>
