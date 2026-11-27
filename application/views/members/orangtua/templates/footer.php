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
        <span>Hadir</span>
    </a>
    <a href="<?= base_url('orangtua/akademik') ?>" class="<?= $curNav === 'akademik' ? 'active' : '' ?>">
        <?= nos_icon('book-open', 19) ?>
        <span>Akademik</span>
    </a>
    <a href="<?= base_url('orangtua/ujian') ?>" class="<?= $curNav === 'ujian' ? 'active' : '' ?>">
        <?= nos_icon('graduation', 19) ?>
        <span>Ujian</span>
    </a>
    <a href="<?= base_url('orangtua/keuangan') ?>" class="<?= $curNav === 'keuangan' ? 'active' : '' ?>">
        <?= nos_icon('briefcase', 19) ?>
        <span>Keuangan</span>
    </a>
    <a href="javascript:void(0)" class="<?= in_array($curNav, ['kedisiplinan', 'layanan', 'pengumuman'], true) ? 'active' : '' ?>" data-toggle="modal" data-target="#nosParentMoreModal">
        <?= nos_icon('layers', 19) ?>
        <span>Lainnya</span>
    </a>
</nav>

<!-- Mobile More Menu Modal -->
<div class="modal fade" id="nosParentMoreModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header py-2 px-3">
                <h6 class="modal-title font-weight-bold">Menu Lainnya</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="list-group list-group-flush">
                <a href="<?= base_url('orangtua/kedisiplinan') ?>" class="list-group-item list-group-item-action d-flex align-items-center <?= $curNav === 'kedisiplinan' ? 'active' : '' ?>" style="gap:0.6rem;">
                    <?= nos_icon('shield', 18) ?> <span>Kedisiplinan &amp; Prestasi</span>
                </a>
                <a href="<?= base_url('orangtua/layanan') ?>" class="list-group-item list-group-item-action d-flex align-items-center <?= $curNav === 'layanan' ? 'active' : '' ?>" style="gap:0.6rem;">
                    <?= nos_icon('sparkles', 18) ?> <span>NOS Care &amp; Chat Sekolah</span>
                </a>
                <a href="<?= base_url('orangtua/pengumuman') ?>" class="list-group-item list-group-item-action d-flex align-items-center <?= $curNav === 'pengumuman' ? 'active' : '' ?>" style="gap:0.6rem;">
                    <?= nos_icon('megaphone', 18) ?> <span>Pengumuman Sekolah</span>
                </a>
            </div>
        </div>
    </div>
</div>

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
