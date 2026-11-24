<?php
$dash = strtolower((string)$this->uri->segment(1));
$cbt  = strtolower((string)$this->uri->segment(2));
$is_exam_page    = ($cbt === 'penilaian');
$need_summernote = in_array($cbt, ['penilaian', 'bukamateri', 'bukatugas', 'materi', 'tugas'], true);
$need_datatables = !$is_exam_page && $cbt !== 'konfirmasi';
$need_dropify    = in_array($cbt, ['bukamateri', 'bukatugas'], true);
$has_ticker      = !$is_exam_page && !empty($running_text);
?>
</div>
<!-- /.content-wrapper -->

<?php if ($has_ticker): ?>
    <div class="nos-ticker-bar">
        <span class="nos-ticker-badge">Info</span>
        <div id="running-text-siswa" class="marquee flex-grow-1" style="overflow: hidden;"></div>
    </div>
<?php endif; ?>

<?php if (!$is_exam_page): ?>
    <!-- Mobile Bottom Navigation Bar (Siswa) -->
    <nav class="nos-bottom-nav" id="nosSiswaBottomNav" aria-label="Navigasi Siswa">
        <a href="<?= base_url('dashboard') ?>" class="nos-bottom-nav-item <?= $dash === 'dashboard' ? 'active' : '' ?>" data-cbt="0">
            <?= nos_icon('home', 19) ?><span>Beranda</span>
        </a>
        <a href="<?= base_url('siswa/jadwalpelajaran') ?>" class="nos-bottom-nav-item <?= $cbt === 'jadwalpelajaran' ? 'active' : '' ?>" data-cbt="0">
            <?= nos_icon('calendar', 19) ?><span>Jadwal</span>
        </a>
        <a href="<?= base_url('siswa/materi') ?>" class="nos-bottom-nav-item <?= in_array($cbt, ['materi', 'bukamateri', 'tugas', 'bukatugas'], true) ? 'active' : '' ?>" data-cbt="0">
            <?= nos_icon('book-open', 19) ?><span>Materi</span>
        </a>
        <a href="<?= base_url('siswa/cbt') ?>" class="nos-bottom-nav-item <?= in_array($cbt, ['cbt', 'konfirmasi'], true) ? 'active' : '' ?>" data-cbt="1">
            <?= nos_icon('graduation', 19) ?><span>Ujian</span>
        </a>
        <a href="<?= base_url('siswa/hasil') ?>" class="nos-bottom-nav-item <?= $cbt === 'hasil' ? 'active' : '' ?>" data-cbt="1">
            <?= nos_icon('award', 19) ?><span>Nilai</span>
        </a>
    </nav>
<?php endif; ?>

<footer class="main-footer d-none">
    <strong><?= !empty($setting->sekolah) ? html_escape($setting->sekolah) : (!empty($setting->nama_aplikasi) ? html_escape($setting->nama_aplikasi) : 'NOS') ?></strong>
    <div class="float-right d-none d-sm-inline-block">&copy; <?= date('Y') ?></div>
</footer>

<aside class="control-sidebar control-sidebar-dark"></aside>

</div>

<!-- Core Runtime JS -->
<script>
    if ($.widget && $.ui && $.ui.button) {
        $.widget.bridge('uibutton', $.ui.button);
    }
</script>
<script src="<?= base_url('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>

<?php if ($has_ticker): ?>
    <script src="<?= base_url('assets/app/js/jquery.marquee.min.js') ?>"></script>
    <script>
        (function () {
            try {
                var runningText = <?= json_encode($running_text) ?>;
                var teks = '';
                $.each(runningText || [], function (i, v) {
                    if (v && v.text) teks += '<span class="mx-3">' + v.text + '</span> &bull; ';
                });
                if (teks) {
                    $('#running-text-siswa').html(teks).marquee({
                        duration: 18000, gap: 24, delayBeforeStart: 1, direction: 'left', duplicated: true
                    });
                }
            } catch (e) {}
        })();
    </script>
<?php endif; ?>

<?php if ($need_datatables): ?>
    <script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/datatables-responsive/js/dataTables.responsive.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/select2/js/select2.full.min.js') ?>"></script>
<?php endif; ?>

<?php if ($need_summernote): ?>
    <script src="<?= base_url('assets/plugins/summernote/summernote-bs4.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/summernote/plugin/audio/summernote-audio.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/summernote/plugin/file/summernote-file.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/summernote/plugin/gallery/dist/summernote-gallery.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/summernote/plugin/math/summernote-math.js') ?>"></script>
<?php endif; ?>

<?php if ($need_dropify): ?>
    <script src="<?= base_url('assets/plugins/dropify/js/dropify.min.js') ?>"></script>
<?php endif; ?>

<script src="<?= base_url('assets/plugins/jquery-timeago/jquery.timeago.js') ?>"></script>
<script src="<?= base_url('assets/adminlte/dist/js/adminlte.min.js') ?>"></script>
<script src="<?= base_url('assets/app/js/nos-ui.js?v=20261124') ?>"></script>

<script type="text/javascript">
    if ($.fn.dataTableExt && $.fn.dataTableExt.oApi) {
        $.fn.dataTableExt.oApi.fnPagingInfo = function (oSettings) {
            return {
                "iStart": oSettings._iDisplayStart,
                "iEnd": oSettings.fnDisplayEnd(),
                "iLength": oSettings._iDisplayLength,
                "iTotal": oSettings.fnRecordsTotal(),
                "iFilteredTotal": oSettings.fnRecordsDisplay(),
                "iPage": Math.ceil(oSettings._iDisplayStart / oSettings._iDisplayLength),
                "iTotalPages": Math.ceil(oSettings.fnRecordsDisplay() / oSettings._iDisplayLength)
            };
        };
    }

    function ajaxcsrf() {
        var csrfname = '<?= $this->security->get_csrf_token_name() ?>';
        var csrfhash = '<?= $this->security->get_csrf_hash() ?>';
        var csrf = {};
        csrf[csrfname] = csrfhash;
        $.ajaxSetup({ "data": csrf });
    }

    function reload_ajax() {
        if (typeof table !== 'undefined' && table && table.ajax) {
            table.ajax.reload();
        }
    }

    $(document).ready(function () {
        ajaxcsrf();
        if (localStorage.getItem('nos.cbtMode') === '1') {
            var nav = document.getElementById('nosSiswaBottomNav');
            if (nav) {
                var hidden = nav.querySelectorAll('[data-cbt="0"]');
                for (var i = 0; i < hidden.length; i++) hidden[i].style.display = 'none';
                nav.style.gridTemplateColumns = 'repeat(2, 1fr)';
            }
        }
    });
</script>

</body>
</html>
