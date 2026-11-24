<?php
require_once(APPPATH . 'views/_templates/nos_icons.php');
$dash = strtolower((string)$this->uri->segment(1));
$cbt  = strtolower((string)$this->uri->segment(2));
$is_exam_page = ($cbt === 'penilaian');
$need_summernote = in_array($cbt, ['penilaian', 'bukamateri', 'bukatugas', 'materi', 'tugas'], true);
$need_datatables = !$is_exam_page && $cbt !== 'konfirmasi';
$need_dropify    = in_array($cbt, ['bukamateri', 'bukatugas'], true);
$need_katex      = in_array($cbt, ['penilaian', 'bukamateri', 'bukatugas', 'hasil'], true);

$logo_app = empty($setting->logo_kiri) ? base_url('assets/img/brand-mark.svg') : base_url($setting->logo_kiri);
$app_name = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title><?= html_escape($judul) ?> — <?= html_escape($app_name) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="<?= empty($setting->logo_kiri) ? base_url('assets/img/favicon.png') : base_url($setting->logo_kiri) ?>" type="image/x-icon">

    <!-- Self-hosted Modern Typography -->
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">

    <!-- Core UI & Icons -->
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/v4-shims.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/icheck-bootstrap/icheck-bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css') ?>">

    <?php if ($need_datatables): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/plugins/datatables-responsive/css/responsive.bootstrap4.min.css') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/plugins/select2/css/select2.min.css') ?>">
        <link rel="stylesheet" href="<?= base_url('assets/plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') ?>">
    <?php endif; ?>
    <?php if ($need_dropify): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/dropify/css/dropify.min.css') ?>">
    <?php endif; ?>
    <?php if ($need_summernote): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/summernote/summernote-bs4.css') ?>">
    <?php endif; ?>
    <?php if ($need_katex): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/katex/katex.css') ?>">
    <?php endif; ?>
    <?php if ($is_exam_page): ?>
        <link rel="stylesheet" href="<?= base_url('assets/plugins/fields-linker/fieldsLinker.css') ?>">
    <?php endif; ?>

    <!-- Base Engine + NOS Executive Emerald Design System -->
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/mystyle.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/tokens.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-core.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-components.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/pages.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/print-safe.css?v=20261124') ?>">

    <!-- Core Head Scripts -->
    <script src="<?= base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/jquery-ui/jquery-ui.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/sweetalert2/sweetalert2.min.js') ?>"></script>
    <?php if ($need_katex): ?>
        <script defer src="<?= base_url('assets/plugins/katex/contrib/auto-render.min.js') ?>" onload="if(typeof renderMathInElement==='function')renderMathInElement(document.body);"></script>
    <?php endif; ?>

    <style>
        .linker-list p { margin-bottom: .5rem; margin-top: .5rem; }
    </style>
</head>

<script type="text/javascript">
    let base_url = '<?= base_url() ?>';
</script>

<?php
if (!function_exists('buat_tanggal')) {
    function buat_tanggal($str)
    {
        $map = [
            'Jan'=>'Januari','Feb'=>'Februari','Mar'=>'Maret','Apr'=>'April','May'=>'Mei','Jun'=>'Juni',
            'Jul'=>'Juli','Aug'=>'Agustus','Sep'=>'September','Oct'=>'Oktober','Nov'=>'Nopember','Dec'=>'Desember',
            'Mon'=>'Senin','Tue'=>'Selasa','Wed'=>'Rabu','Thu'=>'Kamis','Fri'=>'Jumat','Sat'=>'Sabtu','Sun'=>'Minggu'
        ];
        return strtr($str, $map);
    }
}

if (!function_exists('singkat_tanggal')) {
    function singkat_tanggal($str)
    {
        $map = [
            'May'=>'Mei','Oct'=>'Okt','Dec'=>'Des',
            'Mon'=>'Sen','Tue'=>'Sel','Wed'=>'Rab','Thu'=>'Kam','Fri'=>'Jum','Sat'=>'Sab','Sun'=>'Min'
        ];
        return strtr($str, $map);
    }
}

$exludes = ["dashboard", "penilaian"];
$dnone = in_array($dash, $exludes) || in_array($cbt, $exludes) ? 'invisible' : '';
$display_clock  = $is_exam_page ? '' : 'd-none';
$display_logout = $is_exam_page ? 'd-none' : '';
?>

<body class="layout-top-nav layout-navbar-fixed <?= $is_exam_page ? '' : 'nos-has-bottom-nav' ?>">
<div class="wrapper">
    <nav class="main-header navbar navbar-expand-md navbar-light nos-siswa-navbar">
        <div class="nos-siswa-navbar-inner">
            <div class="d-flex align-items-center" style="gap: 0.5rem;">
                <div class="<?= $dnone ?>" id="back">
                    <a href="<?= base_url('dashboard') ?>" class="btn btn-sm btn-default" id="url-back">
                        <?= nos_icon('arrow-left', 15) ?>
                        <span class="d-none d-sm-inline-block">Beranda</span>
                    </a>
                </div>
                <a href="<?= base_url($is_exam_page ? '#' : 'dashboard') ?>" class="nos-siswa-brand" <?= $is_exam_page ? 'onclick="return false;"' : '' ?>>
                    <img src="<?= $logo_app ?>" alt="<?= html_escape($app_name) ?>" onerror="this.src='<?= base_url('assets/img/brand-mark.svg') ?>'">
                    <div style="min-width:0;">
                        <div class="nos-siswa-brand-title"><?= html_escape($app_name) ?></div>
                        <span class="nos-siswa-brand-sub">TP <?= html_escape($tp_active->tahun) ?> &bull; Smt <?= html_escape($smt_active->smt) ?></span>
                    </div>
                </a>
            </div>

            <div class="d-flex align-items-center" style="gap: 0.45rem;">
                <div class="nos-clock-pill <?= $display_clock ?>">
                    <?= nos_icon('clock', 14) ?>
                    <div id="live-clock">--:--</div>
                </div>
                <div class="<?= $display_logout ?>">
                    <button type="button" onclick="logout()" class="btn btn-sm btn-outline-danger font-weight-bold">
                        <?= nos_icon('logout', 15) ?>
                        <span class="d-none d-sm-inline-block">Keluar</span>
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <script type="text/javascript">
        const isLogin = localStorage.getItem('nos.cbtMode');
        const isCbtMode = isLogin ? isLogin === '1' : false;
        if (isCbtMode) {
            $("a#url-back").attr("href", base_url + 'siswa/cbt');
            if ('<?= $cbt ?>' === 'cbt') {
                $('#back').addClass('d-none');
            }
        }
    </script>
