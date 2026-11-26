<?php defined('BASEPATH') OR exit('No direct script access allowed');
$sekolah = !empty($setting->sekolah) ? $setting->sekolah : 'MA Bojongjati';
$alamat  = !empty($setting->alamat) ? $setting->alamat : '';
$logo    = empty($setting->logo_kiri) ? base_url('assets/img/brand-mark.svg') : base_url($setting->logo_kiri);
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Izin Meninggalkan Madrasah — <?= html_escape($log->nama) ?></title>
<style>
    @page { size: A5 landscape; margin: 8mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #e2e8f0; color: #0f172a; }
    .toolbar { background: #0f766e; color: #fff; padding: 8px 14px; display: flex; gap: 10px; align-items: center; font-size: 13px; }
    .toolbar button { padding: 5px 12px; border: 0; border-radius: 6px; cursor: pointer; font-weight: 700; }
    .slip { width: 190mm; margin: 10px auto; background: #fff; padding: 8mm 10mm; border: 0.4mm solid #94a3b8; border-radius: 3mm; }
    body.thermal .slip { width: 78mm; padding: 4mm; font-size: 9pt; }
    .kop { display: flex; align-items: center; gap: 4mm; border-bottom: 0.6mm solid #0f766e; padding-bottom: 3mm; margin-bottom: 4mm; }
    .kop img { width: 14mm; height: 14mm; object-fit: contain; }
    .kop h2 { margin: 0; font-size: 13pt; color: #0f766e; }
    .kop p { margin: 1mm 0 0; font-size: 8.5pt; color: #475569; }
    .title { text-align: center; font-weight: 800; font-size: 11pt; text-decoration: underline; margin-bottom: 4mm; }
    table.meta { width: 100%; font-size: 9.5pt; border-collapse: collapse; margin-bottom: 4mm; }
    table.meta td { padding: 1.4mm 1mm; vertical-align: top; }
    table.meta td.lb { width: 42mm; color: #475569; font-weight: 700; }
    .signs { display: flex; justify-content: space-between; margin-top: 6mm; font-size: 9pt; text-align: center; }
    @media print { body { background: #fff; } .toolbar { display: none; } .slip { margin: 0; border: 0; width: 100%; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong>Surat Izin Keluar / Pulang Cepat</strong>
    <button onclick="window.print()">Cetak</button>
    <label><input type="checkbox" onchange="document.body.classList.toggle('thermal', this.checked)"> Mode Struk Thermal 80mm</label>
</div>
<div class="slip">
    <div class="kop">
        <img src="<?= $logo ?>" onerror="this.style.display='none'">
        <div>
            <h2><?= html_escape(strtoupper($sekolah)) ?></h2>
            <p><?= html_escape($alamat) ?></p>
        </div>
    </div>
    <div class="title">SURAT IZIN MENINGGALKAN MADRASAH (PULANG CEPAT)</div>
    <table class="meta">
        <tr><td class="lb">Nomor Log / Tanggal</td><td>: #<?= (int)$log->id ?> &bull; <?= date('d/m/Y H:i', strtotime($log->waktu)) ?> WIB</td></tr>
        <tr><td class="lb">Nama Siswa</td><td>: <strong><?= html_escape($log->nama) ?></strong></td></tr>
        <tr><td class="lb">NIS / Kelas</td><td>: <?= html_escape($log->nis) ?> / <?= html_escape($log->nama_kelas ?: '-') ?></td></tr>
        <tr><td class="lb">Kategori Izin</td><td>: <?= html_escape(strtoupper(str_replace('_', ' ', $log->status))) ?></td></tr>
        <tr><td class="lb">Alasan / Keperluan</td><td>: <?= html_escape($log->alasan ?: '-') ?></td></tr>
        <tr><td class="lb">Penjemput / Pendamping</td><td>: <?= html_escape($log->penjemput ?: '-') ?></td></tr>
    </table>
    <div style="font-size:8.5pt;color:#475569;">Siswa tersebut di atas telah mendapatkan izin resmi dari Guru Piket untuk meninggalkan lingkungan madrasah lebih awal dan notifikasi telah dikirimkan ke orang tua/wali.</div>
    <div class="signs">
        <div>Siswa / Penjemput<br><br><br>( <?= html_escape($log->penjemput ?: $log->nama) ?> )</div>
        <div>Guru Piket / Petugas<br><br><br>( <?= html_escape($log->petugas_nama ?: 'Guru Piket') ?> )</div>
    </div>
</div>
</body>
</html>
