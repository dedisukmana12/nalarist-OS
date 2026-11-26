<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$school  = !empty($setting->sekolah) ? $setting->sekolah : 'MADRASAH ALIYAH';
$alamat  = !empty($setting->alamat) ? $setting->alamat : '';
$kota    = !empty($setting->kota) ? $setting->kota : 'Cianjur';
$kepsek  = !empty($setting->kepsek) ? $setting->kepsek : 'Kepala Madrasah';
$logo    = !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/brand-mark.svg');
$isMasuk = ($mutasi->jenis_layanan === 'mutasi_masuk');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Keterangan Mutasi — <?= html_escape($mutasi->nama_siswa) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px; font-size: 12px; line-height: 1.65; }
        .sheet { max-width: 800px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 36px 46px; }
        .no-print { max-width: 800px; margin: 0 auto 14px; display: flex; justify-content: space-between; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; font-weight: 600; font-size: 12.5px; cursor: pointer; text-decoration: none; }
        .btn-back { background: #64748b; color: #fff; }
        .btn-print { background: #047857; color: #fff; }
        .kop { display: flex; align-items: center; border-bottom: 2.5px solid #0f172a; padding-bottom: 12px; margin-bottom: 22px; }
        .kop img { width: 64px; height: 64px; object-fit: contain; margin-right: 16px; }
        .kop-text { flex: 1; text-align: center; padding-right: 64px; }
        .kop-title { font-size: 17px; font-weight: 800; color: #047857; text-transform: uppercase; }
        table.bio { width: 100%; border-collapse: collapse; margin: 14px 0 18px; }
        table.bio td { padding: 4px 6px; vertical-align: top; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } .sheet { border: none; padding: 0; max-width: 100%; } @page { size: A4; margin: 2cm; } }
    </style>
</head>
<body>
<div class="no-print">
    <a href="<?= base_url('kesiswaan/layanan?tab=mutasi') ?>" class="btn btn-back">&larr; Kembali</a>
    <button type="button" class="btn btn-print" onclick="window.print()">Cetak Surat Mutasi / PDF</button>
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

    <div style="text-align:center;margin-bottom:20px;">
        <h2 style="margin:0 0 4px;font-size:15px;text-transform:uppercase;text-decoration:underline;">
            SURAT KETERANGAN <?= $isMasuk ? 'PENERIMAAN MUTASI SISWA' : 'PINDAH / MUTASI SISWA' ?>
        </h2>
        <div>Nomor: <strong><?= html_escape($mutasi->nomor_surat ?: '-') ?></strong></div>
    </div>

    <p>Yang bertanda tangan di bawah ini, Kepala <?= html_escape($school) ?>, menerangkan bahwa peserta didik berikut:</p>

    <table class="bio">
        <tr><td style="width:170px;">Nama Lengkap</td><td style="width:12px;">:</td><td><strong><?= html_escape($mutasi->nama_siswa) ?></strong></td></tr>
        <tr><td>NIS / NISN</td><td>:</td><td><?= html_escape($mutasi->nis) ?> / <?= html_escape($mutasi->nisn ?: '-') ?></td></tr>
        <tr><td>Tempat, Tanggal Lahir</td><td>:</td><td><?= html_escape($mutasi->tempat_lahir ?: '-') ?>, <?= !empty($mutasi->tanggal_lahir) ? date('d F Y', strtotime($mutasi->tanggal_lahir)) : '-' ?></td></tr>
        <tr><td>Jenis Kelamin</td><td>:</td><td><?= ($mutasi->jenis_kelamin ?? '') === 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
        <tr><td>Nama Orang Tua / Ayah</td><td>:</td><td><?= html_escape($mutasi->nama_ayah ?: '-') ?></td></tr>
        <tr><td><?= $isMasuk ? 'Madrasah / Sekolah Asal' : 'Madrasah / Sekolah Tujuan' ?></td><td>:</td><td><strong><?= html_escape($mutasi->nominal_atau_tujuan ?: '-') ?></strong></td></tr>
        <tr><td>Keterangan / Alasan</td><td>:</td><td><?= html_escape($mutasi->judul_keterangan) ?></td></tr>
    </table>

    <p>
        <?= $isMasuk
            ? 'Telah diterima secara resmi sebagai peserta didik pindahan pada ' . html_escape($school) . ' Tahun Pelajaran ' . html_escape($tp->tahun ?? '-') . ' dan tercatat dalam Buku Induk serta sistem EMIS Madrasah.'
            : 'Telah mengajukan permohonan pindah/mutasi keluar dari ' . html_escape($school) . ' Tahun Pelajaran ' . html_escape($tp->tahun ?? '-') . ' dengan seluruh berkas rapor dan administrasi diselesaikan sesuai ketentuan.'
        ?>
    </p>
    <p>Demikian surat keterangan ini dibuat dengan sebenarnya untuk dapat dipergunakan sebagaimana mestinya.</p>

    <div style="width:260px;margin-left:auto;margin-top:32px;text-align:center;">
        <?= html_escape($kota) ?>, <?= date('d F Y', strtotime($mutasi->tanggal)) ?><br>
        Kepala Madrasah,<br><br><br><br>
        <strong><u><?= html_escape($kepsek) ?></u></strong>
    </div>
</div>
</body>
</html>
