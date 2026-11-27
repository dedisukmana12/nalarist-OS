<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$school = !empty($setting->sekolah) ? $setting->sekolah : 'MADRASAH ALIYAH';
$alamat = !empty($setting->alamat) ? $setting->alamat : '';
$kota   = !empty($setting->kota) ? $setting->kota : 'Cianjur';
$kepsek = !empty($setting->kepsek) ? $setting->kepsek : 'Kepala Madrasah';
$logo   = !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/brand-mark.svg');
$smtTxt = ($smt->smt ?? 1) == 1 ? 'Ganjil' : 'Genap';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><title>Laporan Wakil Kepala Sarpras — <?= html_escape($school) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <style>*{box-sizing:border-box}body{font-family:'Plus Jakarta Sans',Arial,sans-serif;background:#f1f5f9;color:#0f172a;margin:0;padding:24px;font-size:11.5px;line-height:1.45}.sheet{max-width:880px;margin:0 auto;background:#fff;border:1px solid #cbd5e1;border-radius:8px;padding:30px 38px}.no-print{max-width:880px;margin:0 auto 14px;display:flex;justify-content:space-between}.btn{padding:8px 16px;border:none;border-radius:6px;font-weight:600;cursor:pointer;text-decoration:none;color:#fff}.btn-back{background:#64748b}.btn-print{background:#047857}.kop{display:flex;align-items:center;border-bottom:2.5px solid #0f172a;padding-bottom:12px;margin-bottom:16px}.kop img{width:64px;height:64px;object-fit:contain;margin-right:16px}.kop-text{flex:1;text-align:center;padding-right:64px}.kop-title{font-size:17px;font-weight:800;color:#047857;text-transform:uppercase}.sec{font-size:12px;font-weight:700;color:#047857;text-transform:uppercase;border-bottom:1px solid #cbd5e1;padding-bottom:3px;margin:16px 0 8px}.kpi-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-bottom:14px}.kpi{border:1px solid #cbd5e1;border-radius:6px;padding:10px;background:#f8fafc;text-align:center}.kpi-num{font-size:16px;font-weight:800;color:#047857}.kpi-lbl{font-size:10px;color:#475569;margin-top:2px}table{width:100%;border-collapse:collapse;margin-bottom:12px;font-size:11px}th,td{border:1px solid #cbd5e1;padding:6px 8px;vertical-align:top}th{background:#f8fafc;font-weight:700;text-align:left}.text-center{text-align:center}.text-right{text-align:right}.ttd{display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:28px;text-align:center}.ttd-space{height:60px}@media print{body{background:#fff;padding:0}.no-print{display:none}.sheet{border:none;padding:0;max-width:100%}@page{size:A4;margin:1.5cm}}</style>
</head>
<body>
<div class="no-print"><a href="<?= base_url('sarpras/laporan') ?>" class="btn btn-back">&larr; Kembali</a><button type="button" class="btn btn-print" onclick="window.print()">Cetak Laporan Lengkap / PDF</button></div>
<div class="sheet">
    <div class="kop"><img src="<?= $logo ?>" alt="Logo"><div class="kop-text"><div style="font-size:11px;font-weight:700;color:#475569;">KEMENTERIAN AGAMA REPUBLIK INDONESIA</div><div class="kop-title"><?= html_escape($school) ?></div><div style="font-size:11px;color:#475569;"><?= html_escape($alamat) ?></div></div></div>
    <div style="text-align:center;margin-bottom:16px;"><h2 style="margin:0 0 4px;font-size:14.5px;">LAPORAN PELAKSANAAN PROGRAM KERJA BIDANG SARANA &amp; PRASARANA</h2><div>Semester <?= $smtTxt ?> &bull; Tahun Pelajaran <?= html_escape($tp->tahun ?? '-') ?> (Evidence PKKM &amp; Akreditasi BAN-PDM)</div></div>
    <div class="kpi-grid">
        <div class="kpi"><div class="kpi-num"><?= (int)$proker_stats['avg_persen'] ?>%</div><div class="kpi-lbl">Realisasi Proker Sarpras</div></div>
        <div class="kpi"><div class="kpi-num"><?= (int)$global_stats['inv_total'] ?></div><div class="kpi-lbl">Item Aset (<?= (int)$global_stats['inv_baik'] ?> Baik)</div></div>
        <div class="kpi"><div class="kpi-num">Rp <?= number_format((float)$global_stats['inv_nilai'] / 1000000, 1) ?> Jt</div><div class="kpi-lbl">Total Nilai Aset Tercatat</div></div>
        <div class="kpi"><div class="kpi-num"><?= (int)$global_stats['maint_selesai'] ?> / <?= (int)$global_stats['maint_total'] ?></div><div class="kpi-lbl">Pemeliharaan &amp; 7K Selesai</div></div>
    </div>
    <div class="sec">I. Rekapitulasi Aset Utama Madrasah (Permendikbudristek 22/2023)</div>
    <table>
        <thead><tr><th class="text-center" style="width:28px;">No</th><th style="width:13%;">Kode</th><th>Nama Barang &amp; Lokasi</th><th class="text-center" style="width:10%;">Jml</th><th class="text-right" style="width:16%;">Nilai (Rp)</th><th class="text-center" style="width:13%;">Kondisi</th></tr></thead>
        <tbody>
            <?php $no=1; foreach ($inv_list as $i): ?>
                <tr><td class="text-center"><?= $no++ ?></td><td><strong><?= html_escape($i->kode_barang) ?></strong></td><td><?= html_escape($i->nama_barang) ?> (<?= html_escape($i->lokasi_ruang) ?>)</td><td class="text-center"><?= (int)$i->jumlah ?> <?= html_escape($i->satuan) ?></td><td class="text-right"><?= number_format((float)$i->nilai_perolehan, 0, ',', '.') ?></td><td class="text-center" style="text-transform:uppercase;"><?= str_replace('_', ' ', html_escape($i->kondisi)) ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="sec">II. Daftar Usulan Pengadaan (RKAM) &amp; Penghapusan Aset</div>
    <table>
        <thead><tr><th class="text-center" style="width:28px;">No</th><th style="width:15%;">Jenis</th><th>Item &amp; Alasan</th><th class="text-right" style="width:16%;">Estimasi (Rp)</th><th class="text-center" style="width:13%;">Status</th></tr></thead>
        <tbody>
            <?php $no=1; foreach ($usulan_list as $u): ?>
                <tr><td class="text-center"><?= $no++ ?></td><td style="text-transform:uppercase;font-weight:700;"><?= html_escape($u->jenis) ?></td><td><strong><?= html_escape($u->nama_item) ?></strong> — <?= html_escape($u->spesifikasi_alasan) ?></td><td class="text-right"><?= number_format((float)$u->estimasi_nilai, 0, ',', '.') ?></td><td class="text-center" style="text-transform:uppercase;"><?= html_escape($u->status) ?></td></tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="ttd"><div>Mengetahui / Menyetujui,<br>Kepala Madrasah<div class="ttd-space"></div><strong><u><?= html_escape($kepsek) ?></u></strong></div><div><?= html_escape($kota) ?>, <?= date('d F Y') ?><br>Wakil Kepala Bidang Sarpras<div class="ttd-space"></div><strong><u>( ............................... )</u></strong></div></div>
</div>
</body>
</html>
