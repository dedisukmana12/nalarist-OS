<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Fitur Memerlukan Upgrade Paket — <?= html_escape(defined('NOS_TENANT_NAME') ? NOS_TENANT_NAME : 'NOS') ?></title>
<style>
    body { font-family: Arial, Helvetica, sans-serif; background: #f1f5f9; color: #0f172a; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; padding: 16px; }
    .box { max-width: 480px; background: #fff; border-radius: 12px; padding: 28px; box-shadow: 0 10px 25px rgba(15,23,42,.08); text-align: center; }
    .badge { display: inline-block; background: #fef3c7; color: #92400e; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 700; margin-bottom: 12px; }
    h2 { margin: 0 0 10px; font-size: 20px; }
    p { color: #475569; font-size: 14px; line-height: 1.6; margin: 0 0 20px; }
    .btn { display: inline-block; background: #0f766e; color: #fff; text-decoration: none; padding: 10px 18px; border-radius: 8px; font-weight: 700; font-size: 14px; }
</style>
</head>
<body>
<div class="box">
    <div class="badge">UPGRADE PAKET SAAS</div>
    <h2>Modul <?= html_escape($feature_label) ?> Belum Aktif</h2>
    <p>Paket langganan sekolah Anda saat ini belum mencakup modul <strong><?= html_escape($feature_label) ?></strong>. Hubungi tim SaaS Owner untuk mengaktifkan modul ini.</p>
    <a href="<?= base_url('dashboard') ?>" class="btn">Kembali ke Dashboard</a>
</div>
</body>
</html>
