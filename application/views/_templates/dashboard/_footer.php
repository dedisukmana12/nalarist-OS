<?php
$uri1 = strtolower((string)$this->uri->segment(1));
$need_dt_buttons = in_array($uri1, ['cbtbanksoal', 'users', 'useradmin', 'userguru', 'usersiswa', 'datasiswa', 'datamapel', 'dataguru', 'cbtnilai', 'cbtrekap', 'cbtanalisis', 'dataalumni'], true);
$need_chartjs    = ($uri1 === 'cbtanalisis');
$need_summernote = in_array($uri1, ['cbtbanksoal', 'kelasmateri', 'kelastugas', 'pengumuman', 'cbtanalisis', 'cbtnilai', 'cbtstatus'], true);
$need_dropify    = in_array($uri1, ['settings', 'datasiswa', 'dataguru', 'cbtbanksoal', 'kelasmateri', 'kelastugas', 'pengumuman', 'useradmin', 'users', 'rapor', 'bukurapor', 'dataalumni'], true);
$need_dualselect = ($uri1 === 'datakelas');
?>
</div>
<!-- /.content-wrapper -->

<!-- Main Footer -->
<footer class="main-footer">
    <strong><?= !empty($setting->sekolah) ? html_escape($setting->sekolah) : (!empty($setting->nama_aplikasi) ? html_escape($setting->nama_aplikasi) : 'NOS') ?></strong>
    <div class="float-right d-none d-sm-inline-block text-muted">
        &copy; <?= date('Y') ?> <?= !empty($setting->nama_aplikasi) ? html_escape($setting->nama_aplikasi) : 'NOS' ?>
    </div>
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
<script src="<?= base_url('assets/plugins/datatables/jquery.dataTables.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables-responsive/js/dataTables.responsive.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/datatables-responsive/js/responsive.bootstrap4.min.js') ?>"></script>

<?php if ($need_dt_buttons): ?>
    <script src="<?= base_url('assets/plugins/datatables-buttons/js/dataTables.buttons.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/datatables-buttons/js/buttons.bootstrap4.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/jszip/jszip.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/pdfmake/pdfmake.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/pdfmake/vfs_fonts.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/datatables-buttons/js/buttons.html5.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/datatables-buttons/js/buttons.print.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/datatables-buttons/js/buttons.colVis.min.js') ?>"></script>
<?php endif; ?>

<script src="<?= base_url('assets/plugins/pace-progress/pace.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/moment/moment-with-locales.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/sweetalert2/sweetalert2.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/select2/js/select2.full.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/bs-custom-file-input/bs-custom-file-input.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/jquery-datetimepicker/jquery.datetimepicker.full.js') ?>"></script>
<script src="<?= base_url('assets/plugins/jquery-timeago/jquery.timeago.js') ?>"></script>

<?php if ($need_chartjs): ?>
    <script src="<?= base_url('assets/plugins/chart.js/Chart.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/chart.js/chartjs-plugin-labels.min.js') ?>"></script>
<?php endif; ?>

<?php if ($need_summernote): ?>
    <script src="<?= base_url('assets/plugins/summernote/summernote-bs4.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/summernote/plugin/audio/summernote-audio.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/summernote/plugin/file/summernote-file.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/summernote/plugin/gallery/dist/summernote-gallery.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/summernote/plugin/math/summernote-math.js') ?>"></script>
<?php endif; ?>

<?php if ($need_dualselect): ?>
    <script src="<?= base_url('assets/plugins/multiselect/js/jquery.multi-select.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/multiselect/js/jquery.quicksearch.js') ?>"></script>
<?php endif; ?>

<?php if ($need_dropify): ?>
    <script src="<?= base_url('assets/plugins/dropify/js/dropify.min.js') ?>"></script>
<?php endif; ?>

<!-- Core Shell Engine + NOS Modern UI Runtime -->
<script src="<?= base_url('assets/adminlte/dist/js/adminlte.min.js') ?>"></script>
<script src="<?= base_url('assets/app/js/jquery-thumbnail-cut.js') ?>"></script>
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

    (function () {
        var counter = 0;
        var refreshIntervalId = setInterval(function () {
            var progress;
            if (typeof $('.pace-progress').attr('data-progress-text') !== 'undefined') {
                progress = Number($('.pace-progress').attr('data-progress-text').replace("%", ''));
            }
            if (progress === 99) counter++;
            if (counter > 50) {
                clearInterval(refreshIntervalId);
                if (typeof Pace !== 'undefined') Pace.stop();
            }
        }, 100);
    })();
</script>

<?php $this->load->view('ai/floating_widget'); ?>

</body>
</html>
