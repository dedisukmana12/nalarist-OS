<?php
require_once(APPPATH . 'views/_templates/nos_icons.php');
$app_name = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';
$logo_app = empty($setting->logo_kiri) ? base_url('assets/img/favicon.png') : base_url($setting->logo_kiri);
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>Masuk — <?= html_escape($app_name) ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="shortcut icon" href="<?= $logo_app ?>" type="image/x-icon">

    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/tokens.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-core.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-components.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/pages.css?v=20261124') ?>">

    <script src="<?= base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
</head>
<body class="hold-transition nos-auth-page">
