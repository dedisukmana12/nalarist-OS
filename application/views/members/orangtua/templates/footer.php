<?php defined('BASEPATH') OR exit('No direct script access allowed');
$curNav = $active_nav ?? 'beranda';
?>

<!-- Mobile Bottom Navigation (NOS Parent) -->
<nav class="nos-parent-bottom-nav" aria-label="Navigasi Orang Tua">
    <a href="<?= base_url('orangtua') ?>" class="<?= $curNav === 'beranda' ? 'active' : '' ?>">
        <?= nos_icon('home', 19) ?>
        <span>Beranda</span>
    </a>
    <a href="<?= base_url('orangtua/kehadiran') ?>" class="<?= $curNav === 'kehadiran' ? 'active' : '' ?>">
        <?= nos_icon('user-check', 19) ?>
        <span>Kehadiran</span>
    </a>
    <a href="<?= base_url('orangtua/akademik') ?>" class="<?= $curNav === 'akademik' ? 'active' : '' ?>">
        <?= nos_icon('book-open', 19) ?>
        <span>Akademik</span>
    </a>
    <a href="<?= base_url('orangtua/keuangan') ?>" class="<?= $curNav === 'keuangan' ? 'active' : '' ?>">
        <?= nos_icon('briefcase', 19) ?>
        <span>Keuangan</span>
    </a>
    <a href="<?= base_url('orangtua/kedisiplinan') ?>" class="<?= $curNav === 'kedisiplinan' ? 'active' : '' ?>">
        <?= nos_icon('shield', 19) ?>
        <span>Disiplin</span>
    </a>
</nav>

<script src="<?= base_url('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/sweetalert2/sweetalert2.min.js') ?>"></script>
<script src="<?= base_url('assets/app/js/nos-ui.js') ?>"></script>
<script>
(function () {
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('<?= base_url('sw-parent.js') ?>').catch(function () {});
    }
    var deferredPrompt = null;
    var btn = document.getElementById('btnInstallParentPwa');
    window.addEventListener('beforeinstallprompt', function (e) {
        e.preventDefault();
        deferredPrompt = e;
        if (btn) btn.style.display = 'inline-block';
    });
    if (btn) {
        btn.addEventListener('click', function () {
            if (!deferredPrompt) return;
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then(function () { btn.style.display = 'none'; deferredPrompt = null; });
        });
    }
})();
</script>
</body>
</html>
