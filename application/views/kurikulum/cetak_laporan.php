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
    <title>Laporan Wakil Kepala Bidang Kurikulum — <?= html_escape($school) ?></title>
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
    <a href="<?= base_url('kurikulum/laporan') ?>" class="btn btn-back">&larr; Kembali</a>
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
        <h2 style="margin:0 0 4px;font-size:14.5px;text-transform:uppercase;">LAPORAN PELAKSANAAN PROGRAM KERJA BIDANG KURIKULUM</h2>
        <div>Semester <?= $smtTxt ?> &bull; Tahun Pelajaran <?= html_escape($tp->tahun ?? '-') ?></div>
        <div style="font-size:10.5px;color:#475569;margin-top:3px;">
            Dokumen Pertanggungjawaban Kinerja Wakil Kepala Kurikulum (Evidence PKKM &amp; Akreditasi BAN-PDM)
        </div>
    </div>

    <!-- RINGKASAN EKSEKUTIF KPI -->
    <div class="kpi-grid">
        <div class="kpi">
            <div class="kpi-num"><?= (int)($proker_stats['avg_persen'] ?? 0) ?>%</div>
            <div class="kpi-lbl">Realisasi Program Kerja (<?= (int)($proker_stats['total'] ?? 0) ?> Program)</div>
        </div>
        <div class="kpi">
            <div class="kpi-num"><?= (int)($progress['overall_pct'] ?? 0) ?>%</div>
            <div class="kpi-lbl">Kesiapan Dokumen KURMA/KSP</div>
        </div>
        <div class="kpi">
            <div class="kpi-num"><?= number_format((float)($sup_stats['avg_nilai'] ?? 0), 1) ?></div>
            <div class="kpi-lbl">Rata-Rata Supervisi (<?= (int)($sup_stats['selesai'] ?? 0) ?> Selesai)</div>
        </div>
        <div class="kpi">
            <div class="kpi-num"><?= (int)($perangkat_stats['disahkan'] ?? 0) ?> / <?= (int)($perangkat_stats['total'] ?? 0) ?></div>
            <div class="kpi-lbl">Perangkat Ajar Disahkan</div>
        </div>
    </div>

    <div class="sec">I. Ringkasan Capaian 6 Pilar Pengelolaan Kurikulum</div>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width:28px;">No</th>
                <th style="width:28%;">Pilar / Komponen</th>
                <th style="width:26%;">Regulasi Acuan</th>
                <th>Capaian &amp; Bukti Fisik di Sistem NOS</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1</td>
                <td><strong>Dokumen Induk KURMA / KSP</strong></td>
                <td>KMA 1503/2025 &amp; Pendis 6077/2025</td>
                <td>Kelengkapan <?= (int)($progress['overall_pct'] ?? 0) ?>% (Status: <?= strtoupper(html_escape($dokumen->status ?? 'draft')) ?>), mengintegrasikan Deep Learning &amp; Panca Cinta KBC.</td>
            </tr>
            <tr>
                <td class="text-center">2</td>
                <td><strong>Bank CP &amp; Perangkat Ajar Guru</strong></td>
                <td>BSKAP 046/H/KR/2025 &amp; Pendis 9941/2025</td>
                <td><?= (int)($perangkat_stats['total_cp_bskap'] + $perangkat_stats['total_cp_pendis']) ?> butir CP resmi tersedia; <?= (int)$perangkat_stats['disahkan'] ?> perangkat ajar guru disahkan dari <?= (int)$perangkat_stats['total'] ?> dokumen terunggah.</td>
            </tr>
            <tr>
                <td class="text-center">3</td>
                <td><strong>Beban Kerja &amp; SK Tugas Guru</strong></td>
                <td>Permendikdasmen 11/2025</td>
                <td><?= count($beban_list) ?> guru telah terpetakan JTM dan ekuivalensi tugas tambahannya serta siap cetak SK Pembagian Tugas.</td>
            </tr>
            <tr>
                <td class="text-center">4</td>
                <td><strong>Supervisi Akademik &amp; Kombel</strong></td>
                <td>Permendikdasmen 1/2026 &amp; PMA 58/2017</td>
                <td><?= (int)$sup_stats['selesai'] ?> dari <?= (int)$sup_stats['total'] ?> sesi supervisi terlaksana (rata-rata <?= number_format((float)$sup_stats['avg_nilai'], 1) ?>) dan <?= count($mgmp_list) ?> kegiatan MGMP/Kombel/IHT terdokumentasi.</td>
            </tr>
            <tr>
                <td class="text-center">5</td>
                <td><strong>Asesmen, TKA &amp; Pleno Akademik</strong></td>
                <td>Permendikdasmen 9/2025 &amp; 21/2022</td>
                <td><?= (int)$asesmen_stats['bank_soal'] ?> Bank Soal CBT, <?= (int)$asesmen_stats['nilai_akhir'] ?> nilai akhir rapor, <?= (int)$asesmen_stats['tka_peserta'] ?> peserta TKA terdata, dan <?= (int)$asesmen_stats['pleno_disahkan'] ?> Berita Acara Pleno disahkan.</td>
            </tr>
        </tbody>
    </table>

    <div class="sec">II. Rekapitulasi Berita Acara Pleno &amp; Keputusan Akademik</div>
    <table>
        <thead>
            <tr>
                <th class="text-center" style="width:28px;">No</th>
                <th style="width:18%;">Nomor &amp; Tanggal</th>
                <th style="width:32%;">Agenda Rapat Pleno</th>
                <th>Ringkasan Keputusan</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($pleno_list as $pl): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><strong><?= html_escape($pl->nomor_ba ?: '-') ?></strong><br><span style="color:#64748b;font-size:10px;"><?= date('d/m/Y', strtotime($pl->tanggal)) ?></span></td>
                    <td><strong><?= html_escape($pl->judul) ?></strong></td>
                    <td><?= html_escape($pl->ringkasan_keputusan ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="ttd">
        <div>Mengetahui / Menyetujui,<br>Kepala Madrasah<div class="ttd-space"></div><strong><u><?= html_escape($kepsek) ?></u></strong></div>
        <div><?= html_escape($kota) ?>, <?= date('d F Y') ?><br>Wakil Kepala Bidang Kurikulum<div class="ttd-space"></div><strong><u>( ............................... )</u></strong></div>
    </div>
</div>
</body>
</html>
