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
    <meta charset="utf-8"><title>Kartu Inventaris Ruangan (KIR) — <?= html_escape($school) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <style>*{box-sizing:border-box}body{font-family:'Plus Jakarta Sans',Arial,sans-serif;background:#f1f5f9;color:#0f172a;margin:0;padding:24px;font-size:11.5px;line-height:1.45}.sheet{max-width:900px;margin:0 auto;background:#fff;border:1px solid #cbd5e1;border-radius:8px;padding:30px 36px}.no-print{max-width:900px;margin:0 auto 14px;display:flex;justify-content:space-between}.btn{padding:8px 16px;border:none;border-radius:6px;font-weight:600;cursor:pointer;text-decoration:none;color:#fff}.btn-back{background:#64748b}.btn-print{background:#047857}.kop{display:flex;align-items:center;border-bottom:2.5px solid #0f172a;padding-bottom:12px;margin-bottom:16px}.kop img{width:64px;height:64px;object-fit:contain;margin-right:16px}.kop-text{flex:1;text-align:center;padding-right:64px}.kop-title{font-size:17px;font-weight:800;color:#047857;text-transform:uppercase}table{width:100%;border-collapse:collapse;margin:12px 0;font-size:11px}th,td{border:1px solid #cbd5e1;padding:6px 8px;vertical-align:top}th{background:#f8fafc;font-weight:700;text-align:left}.text-center{text-align:center}.text-right{text-align:right}.ttd{display:grid;grid-template-columns:1fr 1fr;gap:40px;margin-top:28px;text-align:center}.ttd-space{height:60px}@media print{body{background:#fff;padding:0}.no-print{display:none}.sheet{border:none;padding:0;max-width:100%}@page{size:A4 landscape;margin:1.2cm}}</style>
</head>
<body>
<div class="no-print"><a href="<?= base_url('sarpras/inventaris') ?>" class="btn btn-back">&larr; Kembali</a><button type="button" class="btn btn-print" onclick="window.print()">Cetak KIR / PDF</button></div>
<div class="sheet">
    <div class="kop"><img src="<?= $logo ?>" alt="Logo"><div class="kop-text"><div style="font-size:11px;font-weight:700;color:#475569;">KEMENTERIAN AGAMA REPUBLIK INDONESIA</div><div class="kop-title"><?= html_escape($school) ?></div><div style="font-size:11px;color:#475569;"><?= html_escape($alamat) ?></div></div></div>
    <div style="text-align:center;margin-bottom:14px;"><h2 style="margin:0 0 4px;font-size:14.5px;">DAFTAR &amp; KARTU INVENTARIS RUANGAN (KIR) MADRASAH</h2><div>Tahun Pelajaran <?= html_escape($tp->tahun ?? '-') ?></div></div>
    <table>
        <thead><tr><th class="text-center" style="width:28px;">No</th><th style="width:11%;">Kode Aset</th><th>Nama Barang / Fasilitas</th><th style="width:18%;">Lokasi Ruang</th><th class="text-center" style="width:8%;">Jml</th><th class="text-center" style="width:7%;">Thn</th><th style="width:13%;">Sumber Dana</th><th class="text-right" style="width:13%;">Nilai (Rp)</th><th class="text-center" style="width:11%;">Kondisi</th></tr></thead>
        <tbody>
            <?php $no=1; $tot=0; foreach ($inv_list as $i): $tot += (int)$i->nilai_perolehan; ?>
                <tr><td class="text-center"><?= $no++ ?></td><td><strong><?= html_escape($i->kode_barang) ?></strong></td><td><?= html_escape($i->nama_barang) ?></td><td><?= html_escape($i->lokasi_ruang) ?></td><td class="text-center"><?= (int)$i->jumlah ?> <?= html_escape($i->satuan) ?></td><td class="text-center"><?= (int)$i->tahun_perolehan ?></td><td><?= html_escape($i->sumber_dana) ?></td><td class="text-right"><?= number_format((float)$i->nilai_perolehan, 0, ',', '.') ?></td><td class="text-center" style="text-transform:uppercase;"><?= str_replace('_', ' ', html_escape($i->kondisi)) ?></td></tr>
            <?php endforeach; ?>
            <tr style="background:#f8fafc;font-weight:700;"><td colspan="7" class="text-right">Total Nilai Perolehan Aset:</td><td class="text-right">Rp <?= number_format($tot, 0, ',', '.') ?></td><td></td></tr>
        </tbody>
    </table>
    <div class="ttd"><div>Mengetahui,<br>Kepala Madrasah<div class="ttd-space"></div><strong><u><?= html_escape($kepsek) ?></u></strong></div><div><?= html_escape($kota) ?>, <?= date('d F Y') ?><br>Wakil Kepala Bidang Sarpras<div class="ttd-space"></div><strong><u>( ............................... )</u></strong></div></div>
</div>
</body>
</html>
