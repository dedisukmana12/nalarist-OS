<?php
require_once(APPPATH . 'views/_templates/nos_icons.php');
$uri1 = strtolower((string)$this->uri->segment(1));
$logo_app = empty($setting->logo_kiri) ? base_url('assets/img/favicon.png') : base_url($setting->logo_kiri);
$app_name = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';

$need_dt_buttons = in_array($uri1, ['cbtbanksoal', 'users', 'useradmin', 'userguru', 'usersiswa', 'datasiswa', 'datamapel', 'dataguru', 'cbtnilai', 'cbtrekap', 'cbtanalisis', 'dataalumni'], true);
$need_summernote = in_array($uri1, ['cbtbanksoal', 'kelasmateri', 'kelastugas', 'pengumuman', 'cbtanalisis', 'cbtnilai', 'cbtstatus'], true);
$need_dropify    = in_array($uri1, ['settings', 'datasiswa', 'dataguru', 'cbtbanksoal', 'kelasmateri', 'kelastugas', 'pengumuman', 'useradmin', 'users', 'rapor', 'bukurapor', 'dataalumni'], true);
$need_dualselect = ($uri1 === 'datakelas');
$need_pignose    = ($uri1 === 'kelasmateri');
$need_banksoal   = ($uri1 === 'cbtbanksoal');
$need_katex      = in_array($uri1, ['cbtbanksoal', 'cbtanalisis', 'cbtnilai', 'cbtstatus', 'kelasmateri', 'kelastugas', 'aichat', 'aiknowledge'], true);
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?= html_escape($judul) ?> — <?= html_escape($app_name) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="<?= $logo_app ?>" type="image/x-icon">

    <!-- Prevent Dark Mode flash before first paint -->
    <script>
        (function(){try{var t=localStorage.getItem('nos.theme');if(t==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();
    </script>

    <!-- Self-hosted Modern Typography (100% Offline LAN Ready) -->
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">

    <!-- Core UI & Icons -->
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/v4-shims.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') ?>">
    <?php if ($need_dt_buttons): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/datatables-buttons/css/buttons.bootstrap4.min.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= base_url('assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/select2/css/select2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/overlayScrollbars/css/OverlayScrollbars.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/jquery-datetimepicker/jquery.datetimepicker.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/pace-progress/themes/silver/pace-theme-center-circle.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/ios-switch/component-custom-switch.min.css') ?>">

    <!-- Conditional Plugin CSS -->
    <?php if ($need_dropify): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/dropify/css/dropify.min.css') ?>">
    <?php endif; ?>
    <?php if ($need_summernote): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/summernote/summernote-bs4.css') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/plugins/summernote/plugin/audio/summernote-audio.css') ?>">
    <?php endif; ?>
    <?php if ($need_katex): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/katex/katex.css') ?>">
    <?php endif; ?>
    <?php if ($need_dualselect): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/multiselect/css/multi-select.css') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/plugins/DualSelectList/css/bala.DualSelectList.css') ?>">
    <?php endif; ?>
    <?php if ($need_pignose): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/pignose/css/pignose.calendar.css') ?>">
    <?php endif; ?>
    <?php if ($need_banksoal): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/bootstrap-icon/bootstrap-icons.css') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/plugins/fields-linker/fieldsLinker.css') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/app/css/stylised.css') ?>">
    <?php endif; ?>

    <!-- Base Bootstrap/AdminLTE Engine + Legacy Helpers -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/mystyle.css') ?>">

    <!-- NOS Executive Emerald Design System (Modular & Print-Safe) -->
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/tokens.css?v=20261125a') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-core.css?v=20261125a') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-components.css?v=20261125a') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/pages.css?v=20261125a') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/print-safe.css?v=20261125a') ?>">

    <!-- Core Head Scripts (jQuery must load before inline view scripts) -->
    <script src="<?= base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/jquery-ui/jquery-ui.min.js') ?>"></script>
    <?php if ($need_dualselect): ?>
        <script src="<?= base_url('assets/plugins/DualSelectList/js/bala.DualSelectList.jquery.js') ?>"></script>
    <?php endif; ?>
    <?php if ($need_katex): ?>
        <script defer src="<?= base_url('assets/plugins/katex/contrib/auto-render.min.js') ?>" onload="if(typeof renderMathInElement==='function')renderMathInElement(document.body);"></script>
    <?php endif; ?>

    <style>
        page {
            background: white;
            display: block;
            margin: 0 auto 0.5cm;
            box-shadow: none;
        }
        page[size="A4"][layout="potrait"] { width: 21cm; height: 29.7cm; }
        page[size="A4"] { width: 29.7cm; height: 21cm; }
        .linker-list p { margin-bottom: .5rem; margin-top: .5rem; }
    </style>
</head>
<script>
    let base_url = '<?= base_url() ?>';
    let globalToken;
    let adaJadwalUjian;
</script>
<script src="<?= base_url('assets/app/js/generate.js') ?>"></script>
<script type="text/javascript">
    let tp_active = '<?= $tp_active->tahun ?>';
    let smt_active = '<?= $smt_active->smt ?>';
    let id_tp_active = '<?= $tp_active->id_tp ?>';
    let id_smt_active = '<?= $smt_active->id_smt ?>';

    function startTime() {
        var today = new Date();
        var h = checkTime(today.getHours());
        var m = checkTime(today.getMinutes());
        var s = checkTime(today.getSeconds());
        $('#live-clock').html('<span class="text-lg">' + h + ':' + m + '</span>:' + s);
        setTimeout(startTime, 1000);
    }

    function checkTime(i) {
        return i < 10 ? "0" + i : i;
    }

    function buat_tanggal_indonesia(str) {
        var map = {
            Jan:'Januari', Feb:'Februari', Mar:'Maret', Apr:'April', May:'Mei', Jun:'Juni',
            Jul:'Juli', Aug:'Agustus', Sep:'September', Oct:'Oktober', Nov:'Nopember', Dec:'Desember',
            Mon:'Senin', Tue:'Selasa', Wed:'Rabu', Thu:'Kamis', Fri:'Jumat', Sat:'Sabtu', Sun:'Minggu'
        };
        for (var k in map) { str = str.replace(k, map[k]); }
        return str;
    }

    function sanitizeJSON(unsanitized) {
        return unsanitized.replace(/\\/g, "\\\\").replace(/\n/g, "\\n").replace(/\r/g, "\\r").replace(/\t/g, "\\t").replace(/\f/g, "\\f").replace(/"/g, "\\\"").replace(/'/g, "\\\'").replace(/\&/g, "\\&");
    }

    var bulans = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var arrhari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jum\'at', 'Sabtu'];

    function stringToDate(dateStr) {
        var parts = dateStr.split("-");
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }

    function dateToString(date) {
        return date.getDate().toString().padStart(2, '0') + ' ' + bulans[date.getMonth()] + ' ' + date.getFullYear();
    }

    function dateToStringDay(date) {
        return arrhari[date.getDay()] + ', ' + date.getDate().toString().padStart(2, '0') + ' ' + bulans[date.getMonth()] + ' ' + date.getFullYear();
    }
</script>

<?php
if (!function_exists('buat_tanggal')) {
    function buat_tanggal($str)
    {
        $map = [
            'Jan'=>'Januari','Feb'=>'Februari','Mar'=>'Maret','Apr'=>'April','May'=>'Mei','Jun'=>'Juni',
            'Jul'=>'Juli','Aug'=>'Agustus','Sep'=>'September','Oct'=>'Oktober','Nov'=>'Nopember','Dec'=>'Desember',
            'Mon'=>'Senin','Tue'=>'Selasa','Wed'=>'Rabu','Thu'=>'Kamis','Fri'=>"Jum'at",'Sat'=>'Sabtu','Sun'=>'Minggu'
        ];
        return strtr($str, $map);
    }
}

if (!function_exists('singkat_tanggal')) {
    function singkat_tanggal($str)
    {
        $map = [
            'May'=>'Mei','Aug'=>'Agt','Oct'=>'Okt','Dec'=>'Des',
            'Mon'=>'Senin','Tue'=>'Selasa','Wed'=>'Rabu','Thu'=>'Kamis','Fri'=>"Jum'at",'Sat'=>'Sabtu','Sun'=>'Minggu'
        ];
        return strtr($str, $map);
    }
}
?>
<body class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed" onload="startTime()">
<div class="wrapper">

    <!-- Navbar -->
    <?php require_once("navbar.php"); ?>

    <!-- Sidebar -->
    <?php require_once("sidebar.php"); ?>
    <!-- /.sidebar -->
