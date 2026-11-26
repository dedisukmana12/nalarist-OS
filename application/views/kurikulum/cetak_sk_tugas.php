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
    <title>SK Pembagian Tugas Mengajar — <?= html_escape($school) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 24px; font-size: 11.5px; line-height: 1.5; }
        .sheet { max-width: 860px; margin: 0 auto; background: #fff; border: 1px solid #cbd5e1; border-radius: 8px; padding: 32px 40px; }
        .no-print { max-width: 860px; margin: 0 auto 14px; display: flex; justify-content: space-between; }
        .btn { padding: 8px 16px; border: none; border-radius: 6px; font-weight: 600; font-size: 12.5px; cursor: pointer; text-decoration: none; }
        .btn-back { background: #64748b; color: #fff; }
        .btn-print { background: #047857; color: #fff; }
        .kop { display: flex; align-items: center; border-bottom: 2.5px solid #0f172a; padding-bottom: 12px; margin-bottom: 18px; }
        .kop img { width: 64px; height: 64px; object-fit: contain; margin-right: 16px; }
        .kop-text { flex: 1; text-align: center; padding-right: 64px; }
        .kop-title { font-size: 17px; font-weight: 800; color: #047857; text-transform: uppercase; }
        .sk-head { text-align: center; margin-bottom: 16px; }
        .sk-head h2 { margin: 0; font-size: 13.5px; text-transform: uppercase; }
        .sk-grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .sk-grid td { vertical-align: top; padding: 3px 4px; }
        .tbl-lamp { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: 11px; }
        .tbl-lamp th, .tbl-lamp td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .tbl-lamp th { background: #f8fafc; font-weight: 700; }
        .text-center { text-align: center; }
        .page-break { page-break-before: always; margin-top: 28px; padding-top: 20px; border-top: 2px dashed #cbd5e1; }
        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none; }
            .sheet { border: none; padding: 0; max-width: 100%; }
            .page-break { border-top: none; margin-top: 0; padding-top: 0; }
            @page { size: A4; margin: 1.5cm; }
        }
    </style>
</head>
<body>
<div class="no-print">
    <a href="<?= base_url('kurikulum/beban_kerja') ?>" class="btn btn-back">&larr; Kembali</a>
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

    <div class="sk-head">
        <h2>KEPUTUSAN KEPALA <?= strtoupper(html_escape($school)) ?></h2>
        <div style="font-weight:600;">Nomor: ....... /Ma.10.03/PP.00.6/<?= date('m/Y') ?></div>
        <div style="margin-top:8px;font-weight:700;">TENTANG<br>PEMBAGIAN TUGAS GURU DALAM KEGIATAN BELAJAR MENGAJAR DAN TUGAS TAMBAHAN<br>SEMESTER <?= strtoupper($smtTxt) ?> TAHUN PELAJARAN <?= html_escape($tp->tahun ?? '-') ?></div>
    </div>

    <table class="sk-grid">
        <tr>
            <td style="width:110px;font-weight:700;">Menimbang</td>
            <td style="width:12px;">:</td>
            <td>Bahwa dalam rangka memperlancar pelaksanaan proses pembelajaran dan pemenuhan beban kerja guru pada <?= html_escape($school) ?> Semester <?= $smtTxt ?> Tahun Pelajaran <?= html_escape($tp->tahun ?? '-') ?>, perlu ditetapkan pembagian tugas mengajar dan tugas tambahan guru.</td>
        </tr>
        <tr>
            <td style="font-weight:700;">Mengingat</td>
            <td>:</td>
            <td>
                1. Undang-Undang Nomor 20 Tahun 2003 tentang Sistem Pendidikan Nasional;<br>
                2. Peraturan Menteri Pendidikan Dasar dan Menengah Nomor 11 Tahun 2025 tentang Pemenuhan Beban Kerja Guru;<br>
                3. Keputusan Menteri Agama Nomor 1503 Tahun 2025 tentang Perubahan atas KMA Nomor 450 Tahun 2024 tentang Pedoman Implementasi Kurikulum Madrasah;<br>
                4. Keputusan Dirjen Pendis Nomor 4860 Tahun 2026 tentang Pedoman Kalender Pendidikan Madrasah TA 2026/2027.
            </td>
        </tr>
        <tr>
            <td colspan="3" style="text-align:center;font-weight:700;padding:10px 0;">MEMUTUSKAN</td>
        </tr>
        <tr>
            <td style="font-weight:700;">KESATU</td>
            <td>:</td>
            <td>Menetapkan pembagian tugas mengajar guru dan ekuivalensi tugas tambahan pada Semester <?= $smtTxt ?> Tahun Pelajaran <?= html_escape($tp->tahun ?? '-') ?> sebagaimana tercantum pada Lampiran Keputusan ini.</td>
        </tr>
        <tr>
            <td style="font-weight:700;">KEDUA</td>
            <td>:</td>
            <td>Masing-masing guru melaporkan pelaksanaan tugasnya secara tertulis dan berkala kepada Kepala Madrasah melalui Wakil Kepala Bidang Kurikulum.</td>
        </tr>
        <tr>
            <td style="font-weight:700;">KETIGA</td>
            <td>:</td>
            <td>Keputusan ini berlaku sejak tanggal ditetapkan dengan ketentuan apabila terdapat kekeliruan akan diperbaiki sebagaimana mestinya.</td>
        </tr>
    </table>

    <div style="width:260px;margin-left:auto;margin-top:24px;text-align:center;">
        Ditetapkan di <?= html_escape($kota) ?><br>
        Pada tanggal <?= date('d F Y') ?><br>
        Kepala Madrasah,<br><br><br><br>
        <strong><u><?= html_escape($kepsek) ?></u></strong>
    </div>

    <!-- LAMPIRAN TABEL BEBAN KERJA -->
    <div class="page-break">
        <div style="font-weight:700;margin-bottom:8px;">
            LAMPIRAN KEPUTUSAN KEPALA <?= strtoupper(html_escape($school)) ?><br>
            DAFTAR PEMBAGIAN BEBAN KERJA &amp; TUGAS TAMBAHAN GURU (TA <?= html_escape($tp->tahun ?? '-') ?>)
        </div>
        <table class="tbl-lamp">
            <thead>
                <tr>
                    <th class="text-center" style="width:32px;">No</th>
                    <th>Nama Guru &amp; NIP</th>
                    <th>Jabatan / Tugas Tambahan</th>
                    <th class="text-center" style="width:65px;">JTM</th>
                    <th class="text-center" style="width:80px;">Ekuivalensi</th>
                    <th class="text-center" style="width:75px;">Total JP</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; foreach ($beban_list as $b): ?>
                    <tr>
                        <td class="text-center"><?= $no++ ?></td>
                        <td><strong><?= html_escape($b->nama_guru) ?></strong><br><span style="color:#64748b;font-size:10px;">NIP: <?= html_escape($b->nip) ?></span></td>
                        <td><?= html_escape($b->nama_jabatan) ?><?= $b->kelas_wali !== '-' ? ' (Wali ' . html_escape($b->kelas_wali) . ')' : '' ?></td>
                        <td class="text-center"><?= (int)$b->jtm ?></td>
                        <td class="text-center"><?= (int)$b->ekuivalensi ?></td>
                        <td class="text-center"><strong><?= (int)$b->total_jp ?> JP</strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
