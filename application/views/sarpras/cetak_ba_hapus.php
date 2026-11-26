<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$school = !empty($setting->sekolah) ? $setting->sekolah : 'MADRASAH ALIYAH';
$alamat = !empty($setting->alamat) ? $setting->alamat : '';
$kota   = !empty($setting->kota) ? $setting->kota : 'Cianjur';
$kepsek = !empty($setting->kepsek) ? $setting->kepsek : 'Kepala Madrasah';
$logo   = !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/brand-mark.svg');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><title>Berita Acara Penghapusan Aset — <?= html_escape($usulan->nomor_dokumen ?: $usulan->nama_item) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <style>*{box-sizing:border-box}body{font-family:'Plus Jakarta Sans',Arial,sans-serif;background:#f1f5f9;color:#0f172a;margin:0;padding:24px;font-size:12px;line-height:1.6}.sheet{max-width:800px;margin:0 auto;background:#fff;border:1px solid #cbd5e1;border-radius:8px;padding:34px 44px}.no-print{max-width:800px;margin:0 auto 14px;display:flex;justify-content:space-between}.btn{padding:8px 16px;border:none;border-radius:6px;font-weight:600;cursor:pointer;text-decoration:none;color:#fff}.btn-back{background:#64748b}.btn-print{background:#047857}.kop{display:flex;align-items:center;border-bottom:2.5px solid #0f172a;padding-bottom:12px;margin-bottom:20px}.kop img{width:64px;height:64px;object-fit:contain;margin-right:16px}.kop-text{flex:1;text-align:center;padding-right:64px}.kop-title{font-size:17px;font-weight:800;color:#047857;text-transform:uppercase}.box{border:1px solid #cbd5e1;background:#f8fafc;border-radius:6px;padding:12px 16px;margin:12px 0}.ttd{display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:34px;text-align:center}.ttd-space{height:64px}@media print{body{background:#fff;padding:0}.no-print{display:none}.sheet{border:none;padding:0;max-width:100%}@page{size:A4;margin:1.8cm}}</style>
</head>
<body>
<div class="no-print"><a href="<?= base_url('sarpras/pengadaan?tab=penghapusan') ?>" class="btn btn-back">&larr; Kembali</a><button type="button" class="btn btn-print" onclick="window.print()">Cetak Berita Acara / PDF</button></div>
<div class="sheet">
    <div class="kop"><img src="<?= $logo ?>" alt="Logo"><div class="kop-text"><div style="font-size:11px;font-weight:700;color:#475569;">KEMENTERIAN AGAMA REPUBLIK INDONESIA</div><div class="kop-title"><?= html_escape($school) ?></div><div style="font-size:11px;color:#475569;"><?= html_escape($alamat) ?></div></div></div>
    <div style="text-align:center;margin-bottom:18px;"><h2 style="margin:0 0 4px;font-size:15px;text-decoration:underline;">BERITA ACARA PEMERIKSAAN &amp; USULAN PENGHAPUSAN ASET</h2><div>Nomor: <strong><?= html_escape($usulan->nomor_dokumen ?: '-') ?></strong></div></div>
    <p>Pada hari ini tanggal <strong><?= date('d F Y', strtotime($usulan->tanggal)) ?></strong>, Tim Inventarisasi dan Sarana Prasarana <?= html_escape($school) ?> telah melaksanakan pemeriksaan fisik terhadap barang inventaris berikut:</p>
    <div class="box">
        <strong>Nama Barang:</strong> <?= html_escape($usulan->nama_item) ?><br>
        <strong>Jumlah:</strong> <?= (int)$usulan->jumlah ?> Unit &bull; <strong>Nilai Perolehan Tercatat:</strong> Rp <?= number_format((float)$usulan->estimasi_nilai, 0, ',', '.') ?><br>
        <strong>Kondisi / Alasan Penghapusan:</strong> <?= html_escape($usulan->spesifikasi_alasan ?: '-') ?>
    </div>
    <p>Berdasarkan hasil pemeriksaan fisik tersebut, barang dinyatakan <strong>Rusak Berat / Tidak Ekonomis</strong> untuk diperbaiki sehingga diusulkan untuk dihapuskan dari daftar Buku Induk Inventaris sesuai ketentuan pengelolaan aset madrasah.</p>
    <div class="ttd"><div>Mengetahui / Menyetujui,<br>Kepala Madrasah<div class="ttd-space"></div><strong><u><?= html_escape($kepsek) ?></u></strong></div><div><?= html_escape($kota) ?>, <?= date('d F Y', strtotime($usulan->tanggal)) ?><br>Wakil Kepala Bidang Sarpras<div class="ttd-space"></div><strong><u>( ............................... )</u></strong></div></div>
</div>
</body>
</html>
