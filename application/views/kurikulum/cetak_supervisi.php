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
    <meta charset="utf-8">
    <title>Rekap Supervisi Akademik — <?= html_escape($school) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px; font-size: 11.5px; line-height: 1.45; }
        .sheet { max-width: 900px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 30px 36px; }
        .no-print { max-width: 900px; margin: 0 auto 14px; display: flex; justify-content: space-between; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; font-weight: 600; font-size: 12.5px; cursor: pointer; text-decoration: none; }
        .btn-back { background: #64748b; color: #fff; }
        .btn-print { background: #047857; color: #fff; }
        .kop { display: flex; align-items: center; border-bottom: 2.5px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        .kop img { width: 64px; height: 64px; object-fit: contain; margin-right: 16px; }
        .kop-text { flex: 1; text-align: center; padding-right: 64px; }
        .kop-title { font-size: 17px; font-weight: 800; color: #047857; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin: 14px 0; font-size: 11px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: top; }
        th { background: #f8fafc; font-weight: 700; }
        .text-center { text-align: center; }
        .ttd { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 28px; text-align: center; }
        .ttd-space { height: 60px; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } .sheet { border: none; padding: 0; max-width: 100%; } @page { size: A4; margin: 1.5cm; } }
    </style>
</head>
<body>
<div class="no-print">
    <a href="<?= base_url('kurikulum/supervisi') ?>" class="btn btn-back">&larr; Kembali</a>
    <button type="button" class="btn btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
</div>
<div class="sheet">
    <div class="kop">
        <img src="<?= $logo ?>" alt="Logo">
        <div class="kop-text">
            <div style="font-size:11px;font-weight:700;color:#475569;">KEMENTERIAN AGAMA REPUBLIK INDONESIA</div>
            <div class="kop-title"><?= html_escape($school) ?></div>
            <div style="font-size:11px;color:#475569;"><?= html_escape($alamat) ?></div>
        </div>
    </div>
    <div style="text-align:center;margin-bottom:14px;">
        <h2 style="margin:0 0 4px;font-size:14.5px;text-transform:uppercase;">REKAPITULASI HASIL SUPERVISI AKADEMIK GURU</h2>
        <div>Tahun Pelajaran <?= html_escape($tp->tahun ?? '-') ?> &bull; Semester <?= ($smt->smt ?? 1) == 1 ? 'Ganjil' : 'Genap' ?></div>
        <div style="font-size:10.5px;color:#475569;margin-top:3px;">Acuan: Permendikdasmen No. 1/2026 (Pembelajaran Mendalam) &amp; KMA No. 1503/2025 (Kurikulum Berbasis Cinta)</div>
    </div>

    <table>
        <thead>
            <tr>
                <th class="text-center" style="width:28px;">No</th>
                <th>Nama Guru &amp; Mapel</th>
                <th class="text-center">Tanggal</th>
                <th class="text-center">Perenc.</th>
                <th class="text-center">Deep Learning</th>
                <th class="text-center">KBC</th>
                <th class="text-center">Asesmen</th>
                <th class="text-center">Nilai &amp; Predikat</th>
                <th>Tindak Lanjut (RTL)</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($supervisi_list as $sp): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><strong><?= html_escape($sp->nama_guru) ?></strong><br><span style="color:#64748b;font-size:10px;"><?= html_escape($sp->nama_mapel ?: '-') ?> (<?= html_escape($sp->kelas_observasi ?: '-') ?>)</span></td>
                    <td class="text-center"><?= date('d/m/Y', strtotime($sp->tanggal)) ?></td>
                    <td class="text-center"><?= $sp->status === 'selesai' ? (int)$sp->skor_perencanaan : '-' ?></td>
                    <td class="text-center"><?= $sp->status === 'selesai' ? (int)$sp->skor_deep_learning : '-' ?></td>
                    <td class="text-center"><?= $sp->status === 'selesai' ? (int)$sp->skor_kbc : '-' ?></td>
                    <td class="text-center"><?= $sp->status === 'selesai' ? (int)$sp->skor_asesmen : '-' ?></td>
                    <td class="text-center"><strong><?= $sp->status === 'selesai' ? number_format((float)$sp->nilai_akhir, 1) : '-' ?></strong><br><span style="font-size:10px;"><?= html_escape($sp->predikat) ?></span></td>
                    <td><?= html_escape($sp->tindak_lanjut ?: $sp->catatan_pembinaan) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="ttd">
        <div>Mengetahui,<br>Kepala Madrasah<div class="ttd-space"></div><strong><u><?= html_escape($kepsek) ?></u></strong></div>
        <div><?= html_escape($kota) ?>, <?= date('d F Y') ?><br>Wakil Kepala Bidang Kurikulum<div class="ttd-space"></div><strong><u>( ............................... )</u></strong></div>
    </div>
</div>
</body>
</html>
