<?php
$guru_avatar = !empty($guru->foto) ? base_url($guru->foto) : base_url('assets/img/user.jpg');
$guru_name   = !empty($guru->nama_guru) ? $guru->nama_guru : 'Guru';
$guru_role   = ((string)($guru->id_jabatan ?? '') === '4') ? 'Wali Kelas' : 'Guru Mata Pelajaran';
?>
<!-- Executive Top Navbar (Guru) -->
<nav class="main-header navbar navbar-expand navbar-light">
    <ul class="navbar-nav align-items-center" style="gap: 0.45rem;">
        <li class="nav-item">
            <a class="nos-nav-icon-btn" data-widget="pushmenu" href="#" role="button" aria-label="Toggle Menu">
                <?= nos_icon('menu', 19) ?>
            </a>
        </li>

        <li class="nav-item d-none d-md-flex align-items-center">
            <div class="nos-page-crumb">
                <span class="nos-page-crumb-title"><?= html_escape($judul ?? 'Beranda') ?></span>
            </div>
        </li>

        <li class="nav-item">
            <span class="nos-term-pill" title="Tahun Pelajaran &amp; Semester Aktif">
                <span class="nos-term-dot"></span>
                <span>TP <?= isset($tp_active) ? html_escape($tp_active->tahun) : '-' ?> &bull; <?= isset($smt_active) ? html_escape($smt_active->nama_smt) : '-' ?></span>
            </span>
        </li>
    </ul>

    <ul class="navbar-nav ml-auto align-items-center" style="gap: 0.45rem;">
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

        <li class="nav-item d-none d-sm-block">
            <div class="nos-clock-pill" title="Waktu Lokal">
                <?= nos_icon('clock', 14) ?>
                <div id="live-clock">--:--</div>
            </div>
        </li>

        <li class="nav-item">
            <button type="button" class="nos-nav-icon-btn" data-nos-theme-toggle aria-label="Ganti Tema" title="Mode Gelap">
                <span class="nos-icon-moon" style="display:inline-flex;"><?= nos_icon('moon', 18) ?></span>
                <span class="nos-icon-sun" style="display:none;"><?= nos_icon('sun', 18) ?></span>
            </button>
        </li>

        <li class="nav-item dropdown">
            <a class="nos-user-trigger" href="#" data-toggle="dropdown" aria-expanded="false">
                <img src="<?= $guru_avatar ?>" class="nos-user-avatar" alt="<?= html_escape($guru_name) ?>" onerror="this.src='<?= base_url('assets/img/user.jpg') ?>'">
                <div class="nos-user-meta d-none d-md-flex">
                    <span class="nos-user-name"><?= html_escape($guru_name) ?></span>
                    <span class="nos-user-role"><?= html_escape($guru_role) ?></span>
                </div>
                <span class="d-none d-md-inline-flex text-muted"><?= nos_icon('chevron-down', 14) ?></span>
            </a>
            <div class="dropdown-menu dropdown-menu-right" style="min-width: 215px;">
                <div class="px-3 py-2">
                    <div class="font-weight-bold" style="font-size: 0.85rem;"><?= html_escape($guru_name) ?></div>
                    <div class="text-muted" style="font-size: 0.74rem;"><?= html_escape($guru_role) ?></div>
                </div>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="<?= base_url('guruview') ?>">
                    <?= nos_icon('user', 15) ?> <span>Profil Saya</span>
                </a>
                <a class="dropdown-item" href="<?= base_url('aichat') ?>">
                    <?= nos_icon('sparkles', 15) ?> <span>AI Asisten</span>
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
