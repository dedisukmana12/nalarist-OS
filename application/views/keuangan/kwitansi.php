<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$school = !empty($setting->sekolah) ? $setting->sekolah : 'Sekolah';
$alamat = !empty($setting->alamat) ? $setting->alamat : '';
$logo   = !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/brand-mark.svg');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kwitansi <?= html_escape($tx->no_kwitansi) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <style>
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; background: #f5f7f6; color: #0f172a; margin: 0; padding: 24px; }
        .kwt-box { max-width: 720px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 28px 32px; position: relative; }
        .kwt-head { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #047857; padding-bottom: 14px; margin-bottom: 18px; }
        .kwt-brand { display: flex; align-items: center; gap: 12px; }
        .kwt-brand img { width: 48px; height: 48px; object-fit: contain; }
        .kwt-title { font-size: 18px; font-weight: 800; color: #047857; text-transform: uppercase; letter-spacing: 0.04em; }
        .kwt-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 8px 20px; font-size: 13px; margin-bottom: 18px; }
        .kwt-tbl { width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 13px; }
        .kwt-tbl th, .kwt-tbl td { border: 1px solid #e2e8f0; padding: 9px 12px; text-align: left; }
        .kwt-tbl th { background: #f8fafc; font-weight: 700; }
        .text-right { text-align: right !important; }
        .kwt-stamp-void { position: absolute; top: 42%; left: 50%; transform: translate(-50%, -50%) rotate(-18deg); font-size: 54px; font-weight: 900; color: rgba(220, 38, 38, 0.22); border: 6px solid rgba(220, 38, 38, 0.25); padding: 6px 24px; border-radius: 10px; pointer-events: none; }
        .kwt-foot { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 24px; font-size: 12px; }
        .no-print { text-align: center; margin-bottom: 16px; }
        .btn-print { background: #047857; color: #fff; border: none; padding: 9px 18px; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 13px; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none; }
            .kwt-box { border: none; box-shadow: none; padding: 12px; }
        }
    </style>
</head>
<body>
<div class="no-print">
    <button type="button" class="btn-print" onclick="window.print()">Cetak Kwitansi</button>
</div>
<div class="kwt-box">
    <?php if ($tx->status === 'void'): ?>
        <div class="kwt-stamp-void">VOID / BATAL</div>
    <?php endif; ?>

    <div class="kwt-head">
        <div class="kwt-brand">
            <img src="<?= $logo ?>" alt="Logo">
            <div>
                <div style="font-weight: 800; font-size: 16px;"><?= html_escape($school) ?></div>
                <div style="font-size: 12px; color: #64748b;"><?= html_escape($alamat) ?></div>
            </div>
        </div>
        <div style="text-align: right;">
            <div class="kwt-title">Kwitansi Pembayaran</div>
            <div style="font-size: 12px; font-weight: 700;"><?= html_escape($tx->no_kwitansi) ?></div>
        </div>
    </div>

    <div class="kwt-meta">
        <div><strong>Nama Siswa:</strong> <?= html_escape($tx->nama_siswa) ?></div>
        <div><strong>Tanggal Bayar:</strong> <?= html_escape($tx->tanggal_bayar) ?></div>
        <div><strong>NIS / Kelas:</strong> <?= html_escape($tx->nis) ?> / <?= html_escape($tx->nama_kelas ?: '-') ?></div>
        <div><strong>Metode Bayar:</strong> <?= html_escape($tx->nama_metode) ?></div>
    </div>

    <table class="kwt-tbl">
        <thead>
        <tr>
            <th>Uraian Pembayaran</th>
            <th class="text-right" style="width: 170px;">Nominal</th>
        </tr>
        </thead>
        <tbody>
        <tr>
            <td>
                <strong><?= html_escape($tx->nama_item) ?></strong>
                <?= !empty($tx->periode_label) ? ' &mdash; ' . html_escape($tx->periode_label) : '' ?>
                <?php if (!empty($tx->catatan)): ?>
                    <div style="font-size: 12px; color: #64748b; margin-top: 3px;">Catatan: <?= html_escape($tx->catatan) ?></div>
                <?php endif; ?>
            </td>
            <td class="text-right"><strong>Rp <?= number_format((float)$tx->nominal_bayar, 0, ',', '.') ?></strong></td>
        </tr>
        <?php if ((float)$tx->pakai_deposit > 0): ?>
            <tr>
                <td>Pemotongan Saldo Deposit Siswa</td>
                <td class="text-right">Rp <?= number_format((float)$tx->pakai_deposit, 0, ',', '.') ?></td>
            </tr>
        <?php endif; ?>
        <?php if ((float)$tx->nominal_kelebihan > 0): ?>
            <tr>
                <td>Kelebihan Bayar (Disimpan ke Saldo Deposit Siswa)</td>
                <td class="text-right">Rp <?= number_format((float)$tx->nominal_kelebihan, 0, ',', '.') ?></td>
            </tr>
        <?php endif; ?>
        <tr>
            <th>Total Diterapkan ke Tagihan</th>
            <th class="text-right">Rp <?= number_format((float)$tx->nominal_diterapkan, 0, ',', '.') ?></th>
        </tr>
        </tbody>
    </table>

    <div class="kwt-foot">
        <div style="color: #64748b; max-width: 60%;">
            Status Transaksi: <strong><?= strtoupper(html_escape($tx->status)) ?></strong><br>
            <?php if ($tx->status === 'void' && !empty($tx->void_reason)): ?>
                Alasan Void: <?= html_escape($tx->void_reason) ?><br>
            <?php endif; ?>
            Kwitansi ini diterbitkan secara elektronik oleh sistem keuangan sekolah.
        </div>
        <div style="text-align: center; min-width: 160px;">
            <div>Petugas / Bendahara</div>
            <div style="height: 44px;"></div>
            <div style="font-weight: 700; border-top: 1px solid #94a3b8; padding-top: 4px;"><?= html_escape($tx->kasir_nama ?: 'Bendahara') ?></div>
        </div>
    </div>
</div>
</body>
</html>
