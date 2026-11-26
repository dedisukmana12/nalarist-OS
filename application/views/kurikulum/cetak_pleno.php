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
    <title>Berita Acara Pleno — <?= html_escape($pleno->nomor_ba ?: $pleno->judul) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px; font-size: 12px; line-height: 1.6; }
        .sheet { max-width: 820px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 34px 42px; }
        .no-print { max-width: 820px; margin: 0 auto 14px; display: flex; justify-content: space-between; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; font-weight: 600; font-size: 12.5px; cursor: pointer; text-decoration: none; }
        .btn-back { background: #64748b; color: #fff; }
        .btn-print { background: #047857; color: #fff; }
        .kop { display: flex; align-items: center; border-bottom: 2.5px solid #0f172a; padding-bottom: 12px; margin-bottom: 20px; }
        .kop img { width: 64px; height: 64px; object-fit: contain; margin-right: 16px; }
        .kop-text { flex: 1; text-align: center; padding-right: 64px; }
        .kop-title { font-size: 17px; font-weight: 800; color: #047857; text-transform: uppercase; }
        .box { border: 1px solid #cbd5e1; background: #f8fafc; border-radius: 6px; padding: 12px 16px; margin: 12px 0; }
        .ttd { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 34px; text-align: center; }
        .ttd-space { height: 64px; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } .sheet { border: none; padding: 0; max-width: 100%; } @page { size: A4; margin: 1.8cm; } }
    </style>
</head>
<body>
<div class="no-print">
    <a href="<?= base_url('kurikulum/asesmen') ?>" class="btn btn-back">&larr; Kembali</a>
    <button type="button" class="btn btn-print" onclick="window.print()">Cetak Berita Acara / PDF</button>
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

    <div style="text-align:center;margin-bottom:18px;">
        <h2 style="margin:0 0 4px;font-size:15px;text-transform:uppercase;text-decoration:underline;">BERITA ACARA RAPAT PLENO AKADEMIK</h2>
        <div>Nomor: <strong><?= html_escape($pleno->nomor_ba ?: '-') ?></strong></div>
    </div>

    <p>
        Pada hari ini tanggal <strong><?= date('d F Y', strtotime($pleno->tanggal)) ?></strong>, bertempat di <strong><?= html_escape($school) ?></strong>, telah diselenggarakan rapat pleno bidang kurikulum dengan agenda:
    </p>
    <div class="box">
        <strong><?= html_escape($pleno->judul) ?></strong><br>
        <span style="font-size:11px;color:#475569;">
            Tahun Pelajaran <?= html_escape($tp->tahun ?? '-') ?> &bull;
            Pimpinan Rapat: <?= html_escape($pleno->pimpinan_rapat) ?> &bull;
            Jumlah Guru Hadir: <?= (int)$pleno->jumlah_hadir ?> orang &bull;
            Cakupan Peserta Didik: <?= (int)$pleno->total_peserta_siswa ?> siswa
        </span>
    </div>

    <p><strong>Hasil Keputusan Rapat:</strong></p>
    <div class="box"><?= nl2br(html_escape($pleno->ringkasan_keputusan ?: '-')) ?></div>

    <p><strong>Rencana Tindak Lanjut:</strong></p>
    <div class="box"><?= nl2br(html_escape($pleno->tindak_lanjut ?: '-')) ?></div>

    <p>Demikian Berita Acara ini dibuat dengan sebenar-benarnya untuk dipergunakan sebagaimana mestinya sebagai bukti fisik administrasi kurikulum madrasah.</p>

    <div class="ttd">
        <div>Mengetahui,<br>Kepala Madrasah<div class="ttd-space"></div><strong><u><?= html_escape($kepsek) ?></u></strong></div>
        <div><?= html_escape($kota) ?>, <?= date('d F Y', strtotime($pleno->tanggal)) ?><br>Wakil Kepala Bidang Kurikulum<div class="ttd-space"></div><strong><u>( ............................... )</u></strong></div>
    </div>
</div>
</body>
</html>
