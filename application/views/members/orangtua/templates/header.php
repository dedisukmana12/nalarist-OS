<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once(APPPATH . 'views/_templates/nos_icons.php');

$app_name    = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';
$school_name = !empty($setting->sekolah) ? $setting->sekolah : 'Portal Orang Tua';
$logo_app    = empty($setting->logo_kiri) ? base_url('assets/img/brand-mark.svg') : base_url($setting->logo_kiri);
$parent_name = !empty($user->first_name) ? trim($user->first_name . ' ' . ($user->last_name ?? '')) : ($user->username ?? 'Orang Tua');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <meta name="theme-color" content="#0f766e">
    <link rel="manifest" href="<?= base_url('manifest-parent.json') ?>">
    <title><?= html_escape($judul ?? 'Portal Orang Tua') ?> &mdash; <?= html_escape($app_name) ?></title>
    <link rel="shortcut icon" href="<?= empty($setting->logo_kiri) ? base_url('assets/img/favicon.png') : base_url($setting->logo_kiri) ?>" type="image/x-icon">

    <script>
        (function () {
            try {
                if (localStorage.getItem('nos.theme') === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css') ?>">

    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/tokens.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-core.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-components.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/pages.css') ?>">

    <script src="<?= base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
    <script>var base_url = '<?= base_url() ?>';</script>

    <style>
        .nos-parent-nav {
            position: sticky;
            top: 0;
            z-index: 1030;
            background: var(--nos-surface);
            border-bottom: 1px solid var(--nos-border);
            height: 62px;
            display: flex;
            align-items: center;
        }
        .nos-parent-brand {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            text-decoration: none !important;
            color: var(--nos-text);
            min-width: 0;
        }
        .nos-parent-brand img {
            width: 34px;
            height: 34px;
            object-fit: contain;
            border-radius: 9px;
            background: var(--nos-surface-subtle);
            padding: 3px;
            border: 1px solid var(--nos-border);
        }
        .nos-child-switcher-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.36rem 0.78rem;
            border-radius: var(--nos-radius-pill);
            border: 1px solid var(--nos-primary-border);
            background: var(--nos-primary-soft);
            color: var(--nos-primary);
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            max-width: 220px;
        }
        .nos-parent-body {
            min-height: calc(100vh - 122px);
            padding: 1.25rem 0 4.5rem;
            background: var(--nos-canvas);
        }
        .nos-parent-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 60px;
            background: var(--nos-surface);
            border-top: 1px solid var(--nos-border);
            display: flex;
            align-items: center;
            justify-content: space-around;
            z-index: 1025;
            box-shadow: 0 -2px 12px rgba(15, 23, 42, 0.05);
        }
        .nos-parent-bottom-nav a {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            color: var(--nos-text-muted);
            font-size: 0.7rem;
            font-weight: 600;
            text-decoration: none !important;
            padding: 0.25rem 0.6rem;
            border-radius: 10px;
        }
        .nos-parent-bottom-nav a.active {
            color: var(--nos-primary);
        }
        .nos-parent-bottom-nav a.is-soon {
            opacity: 0.52;
        }
        @media (min-width: 992px) {
            .nos-parent-bottom-nav { display: none; }
            .nos-parent-body { padding-bottom: 2rem; }
        }
        .nos-parent-desktop-nav {
            display: none;
            align-items: center;
            gap: 0.25rem;
        }
        @media (min-width: 992px) {
            .nos-parent-desktop-nav { display: inline-flex; }
        }
        .nos-parent-desktop-nav a {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.4rem 0.78rem;
            border-radius: 9px;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--nos-text-secondary);
            text-decoration: none !important;
            transition: background var(--nos-transition), color var(--nos-transition);
        }
        .nos-parent-desktop-nav a:hover,
        .nos-parent-desktop-nav a.active {
            background: var(--nos-primary-soft);
            color: var(--nos-primary);
        }
    </style>
</head>
<body class="hold-transition layout-top-nav">
<?php $curNav = $active_nav ?? 'beranda'; ?>
<header class="nos-parent-nav">
    <div class="container d-flex align-items-center justify-content-between" style="gap: 0.65rem;">
        <div class="d-flex align-items-center" style="gap: 1rem; min-width: 0;">
            <a href="<?= base_url('orangtua') ?>" class="nos-parent-brand">
                <img src="<?= $logo_app ?>" alt="<?= html_escape($app_name) ?>" onerror="this.src='<?= base_url('assets/img/brand-mark.svg') ?>'">
                <div style="min-width: 0;">
                    <div class="font-weight-bold text-truncate" style="font-size: 0.92rem; line-height: 1.2;"><?= html_escape($app_name) ?> Parent</div>
                    <div class="text-muted text-truncate d-none d-sm-block" style="font-size: 0.72rem;"><?= html_escape($school_name) ?></div>
                </div>
            </a>

            <nav class="nos-parent-desktop-nav" aria-label="Menu Utama Orang Tua">
                <a href="<?= base_url('orangtua') ?>" class="<?= $curNav === 'beranda' ? 'active' : '' ?>"><?= nos_icon('home', 15) ?> Beranda</a>
                <a href="<?= base_url('orangtua/kehadiran') ?>" class="<?= $curNav === 'kehadiran' ? 'active' : '' ?>"><?= nos_icon('user-check', 15) ?> Kehadiran</a>
                <a href="<?= base_url('orangtua/akademik') ?>" class="<?= $curNav === 'akademik' ? 'active' : '' ?>"><?= nos_icon('book-open', 15) ?> Akademik</a>
                <a href="<?= base_url('orangtua/ujian') ?>" class="<?= $curNav === 'ujian' ? 'active' : '' ?>"><?= nos_icon('graduation', 15) ?> Ujian &amp; Nilai</a>
                <a href="<?= base_url('orangtua/keuangan') ?>" class="<?= $curNav === 'keuangan' ? 'active' : '' ?>"><?= nos_icon('briefcase', 15) ?> Keuangan</a>
                <a href="<?= base_url('orangtua/kedisiplinan') ?>" class="<?= $curNav === 'kedisiplinan' ? 'active' : '' ?>"><?= nos_icon('shield', 15) ?> Kedisiplinan</a>
                <a href="<?= base_url('orangtua/layanan') ?>" class="<?= $curNav === 'layanan' ? 'active' : '' ?>"><?= nos_icon('sparkles', 15) ?> NOS Care</a>
                <a href="<?= base_url('orangtua/pengumuman') ?>" class="<?= $curNav === 'pengumuman' ? 'active' : '' ?>"><?= nos_icon('megaphone', 15) ?> Pengumuman</a>
            </nav>
        </div>

        <div class="d-flex align-items-center" style="gap: 0.45rem;">
            <button type="button" id="btnInstallParentPwa" class="btn btn-xs btn-outline-primary" style="display:none;border-radius:999px;font-weight:600;">
                <i class="fas fa-download mr-1"></i> Install App
            </button>
            <?php if (!empty($children)): ?>
                <div class="dropdown">
                    <button type="button" class="nos-child-switcher-btn dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                        <?= nos_icon('user', 14) ?>
                        <span class="text-truncate"><?= html_escape($active_child->nama ?? $children[0]->nama) ?></span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-right" style="min-width: 230px;">
                        <div class="px-3 py-1 text-muted" style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">Pilih Anak</div>
                        <?php foreach ($children as $ch): ?>
                            <a href="<?= base_url('orangtua/switch_child/' . (int)$ch->id_siswa) ?>"
                               class="dropdown-item <?= (!empty($active_child) && (int)$active_child->id_siswa === (int)$ch->id_siswa) ? 'active' : '' ?>">
                                <div class="d-flex flex-column" style="min-width: 0;">
                                    <span class="font-weight-bold text-truncate"><?= html_escape($ch->nama) ?></span>
                                    <small class="text-muted"><?= html_escape($ch->nama_kelas ?: 'Kelas belum diatur') ?> &bull; NIS <?= html_escape($ch->nis) ?></small>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <button type="button" class="nos-nav-icon-btn" data-nos-theme-toggle aria-label="Ganti Tema" title="Mode Gelap">
                <span class="nos-icon-moon" style="display:inline-flex;"><?= nos_icon('moon', 18) ?></span>
                <span class="nos-icon-sun" style="display:none;"><?= nos_icon('sun', 18) ?></span>
            </button>

            <div class="dropdown">
                <button type="button" class="nos-nav-icon-btn" data-toggle="dropdown" aria-label="Akun">
                    <?= nos_icon('user', 18) ?>
                </button>
                <div class="dropdown-menu dropdown-menu-right" style="min-width: 200px;">
                    <div class="px-3 py-2">
                        <div class="font-weight-bold" style="font-size: 0.84rem;"><?= html_escape($parent_name) ?></div>
                        <div class="text-muted" style="font-size: 0.73rem;">Orang Tua / Wali</div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item text-danger" href="<?= base_url('logout') ?>">
                        <?= nos_icon('logout', 15) ?> <span>Keluar</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</header>
