<?php defined('BASEPATH') OR exit('No direct script access allowed');
$sekolah = !empty($setting->sekolah) ? $setting->sekolah : 'MA Bojongjati';
$alamat  = !empty($setting->alamat) ? $setting->alamat : '';
$kepsek  = !empty($setting->kepsek) ? $setting->kepsek : 'Kepala Madrasah';
$logo    = empty($setting->logo_kiri) ? base_url('assets/img/brand-mark.svg') : base_url($setting->logo_kiri);
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Cetak Rekap Presensi &amp; PKKM — <?= html_escape($sekolah) ?></title>
<style>
    @page { size: A4 portrait; margin: 12mm; }
    body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; margin: 0; font-size: 9.5pt; }
    .toolbar { background: #0f766e; color: #fff; padding: 8px 14px; display: flex; gap: 10px; align-items: center; }
    .toolbar button { padding: 5px 12px; border: 0; border-radius: 6px; cursor: pointer; font-weight: 700; }
    .page { max-width: 190mm; margin: 10px auto; background: #fff; }
    .kop { display: flex; align-items: center; gap: 4mm; border-bottom: 0.7mm solid #0f766e; padding-bottom: 3mm; margin-bottom: 4mm; }
    .kop img { width: 16mm; height: 16mm; object-fit: contain; }
    .kop h2 { margin: 0; font-size: 14pt; color: #0f766e; }
    .kop p { margin: 1mm 0 0; font-size: 8.5pt; color: #475569; }
    h3 { text-align: center; margin: 2mm 0 4mm; font-size: 11pt; text-decoration: underline; }
    table { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
    th, td { border: 0.3mm solid #94a3b8; padding: 1.6mm 2mm; }
    th { background: #f1f5f9; }
    .text-center { text-align: center; }
    .signs { display: flex; justify-content: space-between; margin-top: 10mm; font-size: 9pt; }
    @media print { .toolbar { display: none; } .page { margin: 0; max-width: none; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong>Laporan Rekap <?= $jenis === 'guru' ? 'Ketertiban Mengajar Guru (PKKM)' : 'Kehadiran Siswa' ?> — Periode <?= html_escape($ym) ?></strong>
    <button onclick="window.print()">Cetak A4</button>
</div>
<div class="page">
    <div class="kop">
        <img src="<?= $logo ?>" onerror="this.style.display='none'">
        <div>
            <h2><?= html_escape(strtoupper($sekolah)) ?></h2>
            <p><?= html_escape($alamat) ?></p>
        </div>
    </div>

    <?php if ($jenis === 'guru'): ?>
        <h3>LAPORAN KETERTIBAN MENGAJAR GURU DI KELAS (EVIDENCE SUPERVISI &amp; PKKM)<br><small>Periode Bulan: <?= html_escape($ym) ?></small></h3>
        <table>
            <thead>
            <tr>
                <th>No</th><th>Nama Guru</th><th>Total Sesi Check-In</th><th>Tepat Waktu</th><th>Terlambat</th><th>Rata-rata Telat</th><th>Double-Lock</th><th>Izin/Tugas</th><th>% Ketertiban</th>
            </tr>
            </thead>
            <tbody>
            <?php $no = 1; foreach ($rekap_guru as $g): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><?= html_escape($g->nama_guru) ?></td>
                    <td class="text-center"><?= (int)$g->total_sesi ?></td>
                    <td class="text-center"><?= (int)$g->hadir_tepat ?></td>
                    <td class="text-center"><?= (int)$g->hadir_telat ?></td>
                    <td class="text-center"><?= $g->rata_menit_telat ?> mnt</td>
                    <td class="text-center"><?= (int)$g->double_lock_count ?></td>
                    <td class="text-center"><?= (int)$g->izin_tugas ?></td>
                    <td class="text-center"><strong><?= $g->persen_ketertiban ?>%</strong></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <h3>REKAPITULASI PRESENSI GERBANG &amp; KBM SISWA<br><small>Periode Bulan: <?= html_escape($ym) ?></small></h3>
        <table>
            <thead>
            <tr>
                <th>No</th><th>NIS</th><th>Nama Siswa</th><th>Kelas</th><th>Tepat Waktu</th><th>Terlambat</th><th>Sakit/Izin</th><th>Pulang Cepat</th><th>Kabur KBM</th><th>Alfa</th>
            </tr>
            </thead>
            <tbody>
            <?php $no = 1; foreach ($rekap_siswa as $s): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><?= html_escape($s->nis) ?></td>
                    <td><?= html_escape($s->nama) ?></td>
                    <td class="text-center"><?= html_escape($s->nama_kelas ?: '-') ?></td>
                    <td class="text-center"><?= (int)$s->rekap_tepat ?></td>
                    <td class="text-center"><?= (int)$s->rekap_telat ?></td>
                    <td class="text-center"><?= (int)$s->rekap_izin ?></td>
                    <td class="text-center"><?= (int)$s->rekap_pulang_cepat ?></td>
                    <td class="text-center"><?= (int)$s->rekap_bolos_kbm ?></td>
                    <td class="text-center"><?= (int)$s->rekap_alfa ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="signs">
        <div>Mengetahui,<br>Kepala Madrasah<br><br><br><br><strong><?= html_escape($kepsek) ?></strong></div>
        <div>Cianjur, <?= date('d/m/Y') ?><br>Wakil Kepala Madrasah<br><br><br><br><strong>( .................................... )</strong></div>
    </div>
</div>
</body>
</html>
