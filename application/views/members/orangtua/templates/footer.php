<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<!-- Mobile Bottom Navigation (NOS Parent) -->
<nav class="nos-parent-bottom-nav" aria-label="Navigasi Orang Tua">
    <a href="<?= base_url('orangtua') ?>" class="active">
        <?= nos_icon('home', 19) ?>
        <span>Beranda</span>
    </a>
    <a href="javascript:void(0)" class="is-soon" title="Hadir di Tahap 2">
        <?= nos_icon('book-open', 19) ?>
        <span>Akademik</span>
    </a>
    <a href="javascript:void(0)" class="is-soon" title="Hadir di Tahap 3">
        <?= nos_icon('shield', 19) ?>
        <span>Disiplin</span>
    </a>
    <a href="javascript:void(0)" class="is-soon" title="Hadir di Tahap 4">
        <?= nos_icon('sparkles', 19) ?>
        <span>NOS Care</span>
    </a>
</nav>

<script src="<?= base_url('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/sweetalert2/sweetalert2.min.js') ?>"></script>
<script src="<?= base_url('assets/app/js/nos-ui.js') ?>"></script>
</body>
</html>
