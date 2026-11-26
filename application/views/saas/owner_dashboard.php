<?php defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Panel Super-Admin SaaS — NOS Platform</title>
<link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark" style="background:#0f766e;">
    <span class="navbar-brand font-weight-bold"><i class="fas fa-layer-group mr-2"></i>NOS SaaS Owner Panel</span>
    <div class="text-white small">
        Halo, <strong><?= html_escape($owner_nama) ?></strong>
        <a href="<?= base_url('saasowner/logout') ?>" class="btn btn-xs btn-outline-light ml-2">Keluar</a>
    </div>
</nav>

<div class="container-fluid py-4">
    <?php if ($this->session->flashdata('owner_flash')): ?>
        <div class="alert alert-info py-2 small"><?= html_escape($this->session->flashdata('owner_flash')) ?></div>
    <?php endif; ?>

    <!-- KPI Row -->
    <div class="row mb-3">
        <div class="col-md-3 col-6 mb-2"><div class="info-box mb-0"><span class="info-box-icon bg-primary"><i class="fas fa-school"></i></span><div class="info-box-content"><span class="info-box-text">Total Sekolah</span><span class="info-box-number"><?= (int)$stats['total_tenants'] ?></span></div></div></div>
        <div class="col-md-3 col-6 mb-2"><div class="info-box mb-0"><span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span><div class="info-box-content"><span class="info-box-text">Aktif Berlangganan</span><span class="info-box-number"><?= (int)$stats['active_tenants'] ?> <small>(<?= (int)$stats['trial_tenants'] ?> Trial)</small></span></div></div></div>
        <div class="col-md-3 col-6 mb-2"><div class="info-box mb-0"><span class="info-box-icon bg-info"><i class="fas fa-globe"></i></span><div class="info-box-content"><span class="info-box-text">Custom Domain Terjual</span><span class="info-box-number"><?= (int)$stats['custom_domains'] ?></span></div></div></div>
        <div class="col-md-3 col-6 mb-2"><div class="info-box mb-0"><span class="info-box-icon bg-warning"><i class="fas fa-coins"></i></span><div class="info-box-content"><span class="info-box-text">Estimasi MRR</span><span class="info-box-number">Rp <?= number_format($stats['mrr'], 0, ',', '.') ?></span></div></div></div>
    </div>

    <div class="row">
        <!-- Left: 1-Click Provisioning -->
        <div class="col-lg-4 mb-3">
            <div class="card">
                <div class="card-header bg-primary text-white font-weight-bold"><i class="fas fa-bolt mr-1"></i> 1-Click Provisioning Sekolah Baru</div>
                <form method="post" action="<?= base_url('saasowner/provision') ?>" class="card-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <div class="form-row">
                        <div class="col-5 form-group"><label class="small font-weight-bold">Kode Unik *</label><input type="text" name="kode_tenant" class="form-control form-control-sm" placeholder="sman1cijati" required></div>
                        <div class="col-7 form-group"><label class="small font-weight-bold">Nama Sekolah *</label><input type="text" name="nama_sekolah" class="form-control form-control-sm" placeholder="SMAN 1 Cijati" required></div>
                    </div>
                    <div class="form-group"><label class="small font-weight-bold">Subdomain Akses *</label><input type="text" name="subdomain" class="form-control form-control-sm" placeholder="sman1.<?= html_escape($base_domain) ?>" required></div>
                    <div class="form-row">
                        <div class="col-8 form-group"><label class="small font-weight-bold">Custom Domain (Opsional)</label><input type="text" name="custom_domain" class="form-control form-control-sm" placeholder="portal.sman1.sch.id"></div>
                        <div class="col-4 form-group"><label class="small font-weight-bold">Harga Domain</label><input type="number" name="domain_price_sell" class="form-control form-control-sm" value="450000"></div>
                    </div>
                    <div class="form-row">
                        <div class="col-6 form-group">
                            <label class="small font-weight-bold">Paket TDW</label>
                            <select name="package_id" class="form-control form-control-sm">
                                <?php foreach ($packages as $p): ?>
                                    <option value="<?= (int)$p->id ?>"><?= html_escape($p->nama) ?> (Rp <?= number_format($p->harga_bulanan/1000, 0) ?>rb)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 form-group">
                            <label class="small font-weight-bold">Status Awal</label>
                            <select name="status" class="form-control form-control-sm"><option value="trial">Trial 30 Hari</option><option value="active">Active</option></select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="col-4 form-group"><label class="small font-weight-bold">Expired</label><input type="date" name="expired_at" class="form-control form-control-sm" value="<?= date('Y-m-d', strtotime('+30 days')) ?>"></div>
                        <div class="col-4 form-group"><label class="small font-weight-bold">Admin User</label><input type="text" name="admin_username" class="form-control form-control-sm" value="admin"></div>
                        <div class="col-4 form-group"><label class="small font-weight-bold">Admin Pass</label><input type="text" name="admin_password" class="form-control form-control-sm" value="admin123"></div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary btn-block font-weight-bold"><i class="fas fa-plus-circle mr-1"></i> Buat Database &amp; Aktifkan Sekolah</button>
                </form>
            </div>

            <!-- Managed AI Terpusat -->
            <div class="card mt-3">
                <div class="card-header bg-dark text-white font-weight-bold"><i class="fas fa-robot mr-1"></i> Managed AI Center (Terpusat)</div>
                <form method="post" action="<?= base_url('saasowner/save_ai_config') ?>" class="card-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <div class="form-row">
                        <div class="col-5 form-group"><label class="small font-weight-bold">Provider</label><input type="text" name="provider" class="form-control form-control-sm" value="<?= html_escape($ai_cfg->provider ?? 'mantahost') ?>"></div>
                        <div class="col-7 form-group"><label class="small font-weight-bold">Model</label><input type="text" name="model" class="form-control form-control-sm" value="<?= html_escape($ai_cfg->model ?? 'gpt-4o-mini') ?>"></div>
                    </div>
                    <div class="form-group"><label class="small font-weight-bold">API URL</label><input type="text" name="api_url" class="form-control form-control-sm" value="<?= html_escape($ai_cfg->api_url ?? '') ?>"></div>
                    <div class="form-group"><label class="small font-weight-bold">API Key Pusat (Kosongkan jika tidak diubah)</label><input type="password" name="api_key" class="form-control form-control-sm" placeholder="sk-..."></div>
                    <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="aiAct" name="is_active" value="1" <?= !empty($ai_cfg->is_active) ? 'checked' : '' ?>><label class="custom-control-label small" for="aiAct">Aktifkan Managed AI untuk semua tenant</label></div>
                    <button type="submit" class="btn btn-sm btn-dark btn-block font-weight-bold">Simpan Konfigurasi AI Pusat</button>
                </form>
            </div>
        </div>

        <!-- Right: Tenant List -->
        <div class="col-lg-8 mb-3">
            <div class="card">
                <div class="card-header font-weight-bold">Daftar Sekolah Terdaftar (Tenants)</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead><tr><th>Sekolah &amp; DB</th><th>Domain</th><th>Paket &amp; Expired</th><th>Status &amp; Aksi</th></tr></thead>
                            <tbody>
                            <?php foreach ($tenants as $t): ?>
                                <tr>
                                    <td class="small">
                                        <strong><?= html_escape($t->nama_sekolah) ?></strong>
                                        <div class="text-muted"><code><?= html_escape($t->kode_tenant) ?></code> &bull; DB: <code><?= html_escape($t->db_name) ?></code></div>
                                    </td>
                                    <td class="small">
                                        <?php foreach ($t->domains as $d): ?>
                                            <div>
                                                <span class="badge badge-<?= $d->is_custom_domain ? 'info' : 'light border' ?>"><?= html_escape($d->domain) ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </td>
                                    <td class="small">
                                        <span class="badge badge-primary"><?= html_escape($t->nama_paket) ?></span>
                                        <div class="text-muted">Exp: <?= html_escape($t->expired_at ?: '-') ?></div>
                                        <div class="mt-1">
                                            <span class="badge badge-<?= ($t->ai_mode ?? 'managed') === 'byok' ? 'dark' : 'success' ?>">AI: <?= strtoupper($t->ai_mode ?? 'managed') ?></span>
                                            <small class="text-muted"><?= (int)($t->ai_used_this_month ?? 0) ?> / <?= (int)($t->ai_quota_monthly ?? 0) + (int)($t->ai_quota_bonus ?? 0) ?> kredit</small>
                                        </div>
                                        <form method="post" action="<?= base_url('saasowner/topup_ai') ?>" class="d-inline mt-1">
                                            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                            <input type="hidden" name="tenant_id" value="<?= (int)$t->id ?>">
                                            <input type="hidden" name="amount" value="100">
                                            <button type="submit" class="btn btn-xs btn-outline-success">+100 Kredit AI</button>
                                        </form>
                                    </td>
                                    <td>
                                        <form method="post" action="<?= base_url('saasowner/update_tenant') ?>" class="form-inline" style="gap:4px;">
                                            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                            <input type="hidden" name="id" value="<?= (int)$t->id ?>">
                                            <select name="status" class="form-control form-control-sm">
                                                <?php foreach (['trial', 'active', 'grace_period', 'suspended', 'expired'] as $st): ?>
                                                    <option value="<?= $st ?>" <?= $t->status === $st ? 'selected' : '' ?>><?= strtoupper($st) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-xs btn-outline-primary">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="<?= base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
