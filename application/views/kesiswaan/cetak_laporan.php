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
    <meta charset="utf-8">
    <title>Laporan Wakil Kepala Bidang Kesiswaan — <?= html_escape($school) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px; font-size: 11.5px; line-height: 1.45; }
        .sheet { max-width: 880px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 30px 38px; }
        .no-print { max-width: 880px; margin: 0 auto 14px; display: flex; justify-content: space-between; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; font-weight: 600; font-size: 12.5px; cursor: pointer; text-decoration: none; }
        .btn-back { background: #64748b; color: #fff; }
        .btn-print { background: #047857; color: #fff; }
        .kop { display: flex; align-items: center; border-bottom: 2.5px solid #0f172a; padding-bottom: 12px; margin-bottom: 16px; }
        .kop img { width: 64px; height: 64px; object-fit: contain; margin-right: 16px; }
        .kop-text { flex: 1; text-align: center; padding-right: 64px; }
        .kop-title { font-size: 17px; font-weight: 800; color: #047857; text-transform: uppercase; }
        .sec { font-size: 12px; font-weight: 700; color: #047857; text-transform: uppercase; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; margin: 16px 0 8px; }
        .kpi-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 14px; }
        .kpi { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px; background: #f8fafc; text-align: center; }
        .kpi-num { font-size: 16px; font-weight: 800; color: #047857; }
        .kpi-lbl { font-size: 10px; color: #475569; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 11px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: top; }
        th { background: #f8fafc; font-weight: 700; text-align: left; }
        .text-center { text-align: center; }
        .ttd { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 28px; text-align: center; }
        .ttd-space { height: 60px; }
        @media print { body { background: #fff; padding: 0; } .no-print { display: none; } .sheet { border: none; padding: 0; max-width: 100%; } @page { size: A4; margin: 1.5cm; } }
    </style>
</head>
<body>
<div class="no-print">
    <a href="<?= base_url('kesiswaan/laporan') ?>" class="btn btn-back">&larr; Kembali</a>
    <button type="button" class="btn btn-print" onclick="window.print()">Cetak Laporan Lengkap / PDF</button>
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
        <h2 style="margin:0 0 4px;font-size:14.5px;text-transform:uppercase;">LAPORAN PELAKSANAAN PROGRAM KERJA BIDANG KESISWAAN</h2>
        <div>Semester <?= $smtTxt ?> &bull; Tahun Pelajaran <?= html_escape($tp->tahun ?? '-') ?></div>
        <div style="font-size:10.5px;color:#475569;margin-top:3px;">
            Dokumen Pertanggungjawaban Kinerja Wakil Kepala Kesiswaan (Evidence PKKM &amp; Akreditasi BAN-PDM)
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi">
            <div class="kpi-num"><?= (int)($proker_stats['avg_persen'] ?? 0) ?>%</div>
            <div class="kpi-lbl">Realisasi Proker (<?= (int)($proker_stats['total'] ?? 0) ?> Program)</div>
        </div>
        <div class="kpi">
            <div class="kpi-num"><?= (int)($global_stats['siswa_aktif'] ?? 0) ?></div>
            <div class="kpi-lbl">Peserta Didik Aktif (<?= (int)($global_stats['alumni_total'] ?? 0) ?> Alumni)</div>
        </div>
        <div class="kpi">
            <div class="kpi-num"><?= (int)($global_stats['prestasi_juara'] ?? 0) ?> / <?= (int)($global_stats['prestasi_total'] ?? 0) ?></div>
            <div class="kpi-lbl">Juara / Delegasi OMI &amp; Lomba</div>
        </div>
        <div class="kpi">
            <div class="kpi-num"><?= (int)($global_stats['tppk_selesai'] ?? 0) ?> / <?= (int)($global_stats['tppk_total'] ?? 0) ?></div>
            <div class="kpi-lbl">Penanganan Kasus TPPK</div>
        </div>
    </div>

    <div class="sec">I. Ringkasan Capaian 6 Pilar Pembinaan Kesiswaan</div>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width:28px;">No</th>
                <th style="width:28%;">Pilar / Layanan Kesiswaan</th>
                <th style="width:26%;">Regulasi Acuan</th>
                <th>Capaian &amp; Bukti Fisik di Sistem NOS</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1</td>
                <td><strong>PMBM / PPDB &amp; MATSAMA</strong></td>
                <td>Juknis PMBM &amp; MATSAMA Pendis</td>
                <td><?= (int)($global_stats['ppdb']['total'] ?? 0) ?> pendaftar (<?= (int)($global_stats['ppdb']['diterima'] ?? 0) ?> lulus seleksi) &amp; <?= (int)($global_stats['matsama_total'] ?? 0) ?> sesi MATSAMA anti-perploncoan terlaksana.</td>
            </tr>
            <tr>
                <td class="text-center">2</td>
                <td><strong>Kedisiplinan, BK &amp; TPPK</strong></td>
                <td>PMA 73/2022 &amp; Permendikbudristek 46/2023</td>
                <td><?= (int)($global_stats['disiplin_total'] ?? 0) ?> catatan disiplin/karakter, <?= (int)($global_stats['bk_total'] ?? 0) ?> tindak lanjut konseling BK, serta <?= (int)($global_stats['tppk_total'] ?? 0) ?> register TPPK tertangani secara rahasia.</td>
            </tr>
            <tr>
                <td class="text-center">3</td>
                <td><strong>OSIM, LDKS &amp; Ekstrakurikuler</strong></td>
                <td>Permendiknas 39/2008 &amp; KBC 6077/2025</td>
                <td><?= (int)($global_stats['osim_pengurus'] ?? 0) ?> pengurus OSIM aktif, <?= (int)($global_stats['osim_kegiatan'] ?? 0) ?> agenda OSIM/LDKS/PHBI, <?= (int)($global_stats['ekstra_total'] ?? 0) ?> cabang ekskul, dan <?= (int)($global_stats['jurnal_ekskul'] ?? 0) ?> jurnal pembina.</td>
            </tr>
            <tr>
                <td class="text-center">4</td>
                <td><strong>Talenta &amp; Prestasi (OMI)</strong></td>
                <td>Kepdirjen Pendis 4657/2025</td>
                <td><?= (int)($global_stats['prestasi_total'] ?? 0) ?> delegasi terbina pada ajang OMI (KSM/MYRES), OSN, AKSIOMA, &amp; POSPEDA dengan <?= (int)($global_stats['prestasi_juara'] ?? 0) ?> capaian juara/finalis.</td>
            </tr>
            <tr>
                <td class="text-center">5</td>
                <td><strong>PIP Madrasah, Beasiswa &amp; UKS</strong></td>
                <td>Kepdirjen Pendis 60/2025</td>
                <td><?= (int)($global_stats['pip_total'] ?? 0) ?> penerima PIP/beasiswa terverifikasi (privasi terlindungi) dan <?= (int)($global_stats['uks_total'] ?? 0) ?> layanan kesehatan UKS/Puskesmas tercatat.</td>
            </tr>
            <tr>
                <td class="text-center">6</td>
                <td><strong>Mutasi, Buku Induk &amp; Alumni</strong></td>
                <td>PMA 58/2017</td>
                <td><?= (int)($global_stats['mutasi_total'] ?? 0) ?> pencatatan Buku Mutasi Siswa (masuk/keluar) bersurat resmi dan <?= (int)($global_stats['alumni_total'] ?? 0) ?> lulusan terdata pada Buku Induk &amp; Alumni.</td>
            </tr>
        </tbody>
    </table>

    <div class="sec">II. Rekapitulasi Capaian Prestasi &amp; Delegasi Siswa (OMI / OSN / AKSIOMA)</div>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width:28px;">No</th>
                <th style="width:16%;">Ajang</th>
                <th style="width:22%;">Nama Siswa</th>
                <th>Lomba &amp; Bidang</th>
                <th style="width:18%;">Peringkat &amp; Tingkat</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($prestasi_list as $pr): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><strong><?= str_replace('_', ' / ', html_escape($pr->ajang)) ?></strong></td>
                    <td><?= html_escape($pr->nama_siswa) ?></td>
                    <td><?= html_escape($pr->nama_lomba) ?> — <?= html_escape($pr->bidang) ?></td>
                    <td><strong><?= html_escape($pr->peringkat ?: '-') ?></strong> (<?= ucfirst(html_escape($pr->tingkat)) ?>)</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="ttd">
        <div>Mengetahui / Menyetujui,<br>Kepala Madrasah<div class="ttd-space"></div><strong><u><?= html_escape($kepsek) ?></u></strong></div>
        <div><?= html_escape($kota) ?>, <?= date('d F Y') ?><br>Wakil Kepala Bidang Kesiswaan<div class="ttd-space"></div><strong><u>( ............................... )</u></strong></div>
    </div>
</div>
</body>
</html>
