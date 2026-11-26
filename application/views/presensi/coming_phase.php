<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-qrcode text-primary mr-2"></i><?= html_escape($judul) ?></h1>
            <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
        </div>
    </section>
    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-body text-center py-5">
                    <span class="badge badge-info mb-2"><?= html_escape($subjudul) ?></span>
                    <h4 class="font-weight-bold"><?= html_escape($judul) ?> segera hadir</h4>
                    <p class="text-muted mb-3"><?= html_escape($deskripsi) ?></p>
                    <a href="<?= base_url('presensi/kartu') ?>" class="btn btn-sm btn-primary">Buka Kartu Pelajar &amp; QR Kelas</a>
                </div>
            </div>
        </div>
    </section>
</div>
