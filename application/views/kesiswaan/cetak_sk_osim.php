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
    <title>SK Pengurus OSIM &amp; Ekstrakurikuler — <?= html_escape($school) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px; font-size: 11.5px; line-height: 1.5; }
        .sheet { max-width: 840px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 32px 40px; }
        .no-print { max-width: 840px; margin: 0 auto 14px; display: flex; justify-content: space-between; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; font-weight: 600; font-size: 12.5px; cursor: pointer; text-decoration: none; }
        .btn-back { background: #64748b; color: #fff; }
        .btn-print { background: #047857; color: #fff; }
        .kop { display: flex; align-items: center; border-bottom: 2.5px solid #0f172a; padding-bottom: 12px; margin-bottom: 18px; }
        .kop img { width: 64px; height: 64px; object-fit: contain; margin-right: 16px; }
        .kop-text { flex: 1; text-align: center; padding-right: 64px; }
        .kop-title { font-size: 17px; font-weight: 800; color: #047857; text-transform: uppercase; }
        table.tbl { width: 100%; border-collapse: collapse; margin: 10px 0 18px; font-size: 11px; }
        table.tbl th, table.tbl td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        table.tbl th { background: #f8fafc; font-weight: 700; text-align: left; }
        .text-center { text-align: center; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } .sheet { border: none; padding: 0; max-width: 100%; } @page { size: A4; margin: 1.5cm; } }
    </style>
</head>
<body>
<div class="no-print">
    <a href="<?= base_url('kesiswaan/osim') ?>" class="btn btn-back">&larr; Kembali</a>
    <button type="button" class="btn btn-print" onclick="window.print()">Cetak SK / Simpan PDF</button>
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

    <div style="text-align:center;margin-bottom:16px;">
        <h2 style="margin:0;font-size:14px;text-transform:uppercase;">KEPUTUSAN KEPALA <?= strtoupper(html_escape($school)) ?></h2>
        <div style="font-weight:600;">Nomor: ....... /Ma.10.03/KS.01/<?= date('m/Y') ?></div>
        <div style="margin-top:6px;font-weight:700;">TENTANG<br>SUSUNAN PENGURUS OSIM &amp; CABANG EKSTRAKURIKULER TAHUN PELAJARAN <?= html_escape($tp->tahun ?? '-') ?></div>
    </div>

    <p>Mengingat Permendiknas No. 39 Tahun 2008 tentang Pembinaan Kesiswaan serta KMA No. 1503 Tahun 2025 &amp; Kepdirjen Pendis No. 6077 Tahun 2025 tentang Kurikulum Berbasis Cinta (KBC), dengan ini menetapkan:</p>

    <div style="font-weight:700;color:#047857;margin-top:12px;">I. SUSUNAN PENGURUS INTI OSIM PERIODE <?= html_escape($tp->tahun ?? '-') ?></div>
    <table class="tbl">
        <thead>
            <tr>
                <th class="text-center" style="width:32px;">No</th>
                <th>Jabatan / Sekbid</th>
                <th>Nama Siswa</th>
                <th>NIS</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($pengurus_list as $p): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><strong><?= html_escape($p->jabatan_sekbid) ?></strong></td>
                    <td><?= html_escape($p->nama_siswa ?: '-') ?></td>
                    <td><?= html_escape($p->nis ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="font-weight:700;color:#047857;margin-top:12px;">II. DAFTAR CABANG EKSTRAKURIKULER AKTIF</div>
    <table class="tbl">
        <thead>
            <tr>
                <th class="text-center" style="width:32px;">No</th>
                <th style="width:110px;">Kode</th>
                <th>Nama Ekstrakurikuler</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($ekstra_list as $e): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><?= html_escape($e->kode_ekstra) ?></td>
                    <td><strong><?= html_escape($e->nama_ekstra) ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div style="width:260px;margin-left:auto;margin-top:24px;text-align:center;">
        Ditetapkan di <?= html_escape($kota) ?><br>
        Pada tanggal <?= date('d F Y') ?><br>
        Kepala Madrasah,<br><br><br><br>
        <strong><u><?= html_escape($kepsek) ?></u></strong>
    </div>
</div>
</body>
</html>
