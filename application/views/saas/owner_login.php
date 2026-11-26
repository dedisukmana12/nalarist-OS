<?php defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login SaaS Owner — NOS Platform</title>
<link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
</head>
<body class="hold-transition login-page" style="background:#0f172a;">
<div class="login-box">
    <div class="card card-outline card-teal">
        <div class="card-header text-center"><strong>NOS SaaS Owner</strong><div class="small text-muted">Multi-Tenant Control Panel</div></div>
        <div class="card-body">
            <?php if (!empty($error)): ?><div class="alert alert-danger py-2 small"><?= html_escape($error) ?></div><?php endif; ?>
            <form method="post" action="<?= base_url('saasowner/login') ?>">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <div class="form-group"><label class="small font-weight-bold">Username</label><input type="text" name="username" class="form-control form-control-sm" required autofocus></div>
                <div class="form-group"><label class="small font-weight-bold">Password</label><input type="password" name="password" class="form-control form-control-sm" required></div>
                <button type="submit" class="btn btn-sm btn-primary btn-block font-weight-bold">Masuk ke Panel Owner</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
