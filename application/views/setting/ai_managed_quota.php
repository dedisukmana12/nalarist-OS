<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-robot text-primary mr-2"></i>NOS AI — Managed Service &amp; Kuota</h1>
            <p class="text-muted small mb-0">Layanan AI dikelola terpusat oleh platform NOS SaaS tanpa perlu mengatur API Key.</p>
        </div>
    </section>
    <section class="content">
        <div class="container-fluid">
            <div class="card" style="max-width:640px;">
                <div class="card-header bg-primary text-white font-weight-bold">Status Kuota NOS AI Bulan Ini (<?= date('M Y') ?>)</div>
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="font-weight-bold">Sisa Kuota Kredit AI</span>
                        <span class="badge badge-success px-3 py-2" style="font-size:0.95rem;"><?= (int)$quota['remaining'] ?> / <?= (int)$quota['limit'] ?> Kredit</span>
                    </div>
                    <?php $pct = $quota['limit'] > 0 ? min(100, round(($quota['used'] / $quota['limit']) * 100)) : 0; ?>
                    <div class="progress mb-3" style="height:10px;">
                        <div class="progress-bar bg-primary" style="width:<?= $pct ?>%;"></div>
                    </div>
                    <div class="small text-muted">
                        <div>&bull; Kuota Paket Bulanan: <strong><?= (int)$quota['monthly'] ?> kredit</strong></div>
                        <div>&bull; Kredit Tambahan (Top-Up): <strong><?= (int)$quota['bonus'] ?> kredit</strong></div>
                        <div>&bull; Terpakai Bulan Ini: <strong><?= (int)$quota['used'] ?> kredit</strong></div>
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <span class="small text-muted">Butuh kredit tambahan atau mode BYOK Enterprise?</span>
                    <a href="<?= base_url('aichat') ?>" class="btn btn-sm btn-primary"><i class="fas fa-comments mr-1"></i> Buka NOS AI Chat</a>
                </div>
            </div>
        </div>
    </section>
</div>
