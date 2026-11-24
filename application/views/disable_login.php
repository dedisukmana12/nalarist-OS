<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <?php
    $app_name = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';
    $school_name = !empty($setting->sekolah) ? $setting->sekolah : $app_name;
    $logo_app = empty($setting->logo_kiri) ? base_url('assets/img/favicon.png') : base_url($setting->logo_kiri);
    ?>
    <title>Akses Ditangguhkan — <?= html_escape($app_name) ?></title>
    <link rel="shortcut icon" href="<?= $logo_app ?>" type="image/x-icon">
    <link rel="stylesheet" href="<?= base_url() ?>/assets/adminlte/dist/css/poppins.css">
    <link rel="stylesheet" href="<?= base_url() ?>/assets/adminlte/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="<?= base_url() ?>/assets/plugins/fontawesome-free/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #F7F9F8;
            color: #0F172A;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
        }
        .suspend-card {
            width: 100%;
            max-width: 520px;
            background: #FFFFFF;
            border: 1px solid #E2E8E5;
            border-radius: 18px;
            box-shadow: 0 12px 32px -12px rgba(6, 78, 59, 0.14);
            overflow: hidden;
        }
        .suspend-header {
            padding: 20px 24px;
            border-bottom: 1px solid #E2E8E5;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .suspend-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }
        .suspend-brand img {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            object-fit: contain;
        }
        .suspend-body {
            padding: 24px;
        }
        .suspend-notice {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #991B1B;
            border-radius: 12px;
            padding: 18px 20px;
        }
    </style>
</head>

<script type="text/javascript">
    let base_url = '<?= base_url(); ?>';
    function logout() {
        location.href = base_url + "logout";
    }
</script>

<body id="page-top">
<div class="suspend-card">
    <div class="suspend-header">
        <div class="suspend-brand">
            <img src="<?= $logo_app ?>" alt="Logo <?= html_escape($app_name) ?>">
            <div>
                <div class="font-weight-bold" style="font-size: 1rem; line-height: 1.2;"><?= html_escape($app_name) ?></div>
                <small class="text-muted"><?= html_escape($school_name) ?></small>
            </div>
        </div>
        <button class="btn btn-sm btn-outline-danger font-weight-bold" onclick="logout()">
            <i class="fas fa-sign-out-alt mr-1"></i> Keluar
        </button>
    </div>
    <div class="suspend-body">
        <div class="suspend-notice">
            <h5 class="font-weight-bold mb-2"><i class="fas fa-shield-alt mr-2"></i>Akun Ditangguhkan</h5>
            <ol class="pl-3 mb-0" style="line-height: 1.65;">
                <li>Pastikan username dan password Anda telah sesuai.</li>
                <li>Anda mungkin telah mengganti username/password atau akun dinonaktifkan sementara — silakan hubungi administrator sekolah.</li>
            </ol>
        </div>
    </div>
</div>
<script src="<?= base_url() ?>/assets/plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
