<?php
$nav_avatar = empty($profile->foto) ? base_url('assets/img/user.jpg') : base_url($profile->foto);
$nav_name   = empty($profile->nama_lengkap) ? 'Administrator' : $profile->nama_lengkap;
$nav_role   = empty($profile->jabatan) ? 'Administrator' : $profile->jabatan;
$can_modern_spa = isset($this->ion_auth) && ($this->ion_auth->is_admin() || !$this->ion_auth->in_group(['siswa', 'orangtua', 'alumni']));
?>
<!-- Executive Top Navbar -->
<nav class="main-header navbar navbar-expand navbar-light">
    <!-- Left controls -->
    <ul class="navbar-nav align-items-center" style="gap: 0.45rem;">
        <li class="nav-item">
            <a class="nos-nav-icon-btn" data-widget="pushmenu" href="#" role="button" aria-label="Toggle Menu">
                <?= nos_icon('menu', 19) ?>
            </a>
        </li>

        <li class="nav-item d-none d-md-flex align-items-center">
            <div class="nos-page-crumb">
                <span class="nos-page-crumb-title"><?= html_escape($judul ?? 'Dashboard') ?></span>
            </div>
        </li>

        <li class="nav-item">
            <span class="nos-term-pill" title="Tahun Pelajaran &amp; Semester Aktif">
                <span class="nos-term-dot"></span>
                <span>TP <?= isset($tp_active) ? html_escape($tp_active->tahun) : '-' ?> &bull; <?= isset($smt_active) ? html_escape($smt_active->nama_smt) : '-' ?></span>
            </span>
        </li>
    </ul>

    <!-- Right controls -->
    <ul class="navbar-nav ml-auto align-items-center" style="gap: 0.45rem;">
        <?php if ($can_modern_spa): ?>
        <!-- Switch to Modern React SPA -->
        <li class="nav-item d-none d-md-block">
            <a href="<?= base_url('app/eksekutif') ?>"
               class="d-inline-flex align-items-center"
               title="Buka Antarmuka Baru NOS Modern (Beta)"
               style="gap: 0.4rem; padding: 0.36rem 0.85rem; border-radius: 9999px; background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%); color: #ffffff; font-size: 0.78rem; font-weight: 600; text-decoration: none; box-shadow: 0 2px 6px rgba(13, 148, 136, 0.28); white-space: nowrap;">
                <?= nos_icon('sparkles', 14) ?>
                <span>Coba NOS Modern</span>
            </a>
        </li>
        <?php endif; ?>

        <!-- Command Palette Quick Search -->
        <li class="nav-item d-none d-lg-block">
            <button type="button" class="nos-cmd-trigger" data-nos-cmd-open title="Cari Menu Cepat (Ctrl+K)">
                <?= nos_icon('search', 15) ?>
                <span>Cari menu...</span>
                <span class="nos-cmd-kbd">Ctrl K</span>
            </button>
        </li>
        <li class="nav-item d-lg-none">
            <button type="button" class="nos-nav-icon-btn" data-nos-cmd-open aria-label="Cari Menu" title="Cari Menu">
                <?= nos_icon('search', 18) ?>
            </button>
        </li>

        <!-- Live Tabular Clock -->
        <li class="nav-item d-none d-sm-block">
            <div class="nos-clock-pill" title="Waktu Lokal">
                <?= nos_icon('clock', 14) ?>
                <div id="live-clock">--:--</div>
            </div>
        </li>

        <!-- Light / Dark Theme Toggle -->
        <li class="nav-item">
            <button type="button" class="nos-nav-icon-btn" data-nos-theme-toggle aria-label="Ganti Tema" title="Mode Gelap">
                <span class="nos-icon-moon" style="display:inline-flex;"><?= nos_icon('moon', 18) ?></span>
                <span class="nos-icon-sun" style="display:none;"><?= nos_icon('sun', 18) ?></span>
            </button>
        </li>

        <!-- User Profile Dropdown -->
        <li class="nav-item dropdown">
            <a class="nos-user-trigger" href="#" data-toggle="dropdown" aria-expanded="false">
                <img src="<?= $nav_avatar ?>" class="nos-user-avatar" alt="<?= html_escape($nav_name) ?>" onerror="this.src='<?= base_url('assets/img/user.jpg') ?>'">
                <div class="nos-user-meta d-none d-md-flex">
                    <span class="nos-user-name"><?= html_escape($nav_name) ?></span>
                    <span class="nos-user-role"><?= html_escape($nav_role) ?></span>
                </div>
                <span class="d-none d-md-inline-flex text-muted"><?= nos_icon('chevron-down', 14) ?></span>
            </a>
            <div class="dropdown-menu dropdown-menu-right" style="min-width: 215px;">
                <div class="px-3 py-2">
                    <div class="font-weight-bold" style="font-size: 0.85rem;"><?= html_escape($nav_name) ?></div>
                    <div class="text-muted" style="font-size: 0.74rem;"><?= html_escape($nav_role) ?></div>
                </div>
                <div class="dropdown-divider"></div>
                <?php if ($can_modern_spa): ?>
                <a class="dropdown-item font-weight-bold" href="<?= base_url('app/eksekutif') ?>" style="color: #0d9488;">
                    <?= nos_icon('sparkles', 15) ?> <span>Buka NOS Modern</span>
                </a>
                <?php endif; ?>
                <a class="dropdown-item" href="<?= base_url('settings') ?>">
                    <?= nos_icon('school', 15) ?> <span>Profil Sekolah</span>
                </a>
                <a class="dropdown-item" href="<?= base_url('aichat') ?>">
                    <?= nos_icon('sparkles', 15) ?> <span>NOS AI</span>
                </a>
                <a class="dropdown-item" href="#" data-nos-theme-toggle>
                    <?= nos_icon('moon', 15) ?> <span class="nos-theme-label">Mode Gelap</span>
                </a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item text-danger" href="javascript:void(0)" onclick="logout()">
                    <?= nos_icon('logout', 15) ?> <span>Keluar</span>
                </a>
            </div>
        </li>
    </ul>
</nav>
