<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$school = !empty($setting->sekolah) ? $setting->sekolah : 'SEKOLAH';
$alamat = !empty($setting->alamat) ? $setting->alamat : '';
$kota   = !empty($setting->kota) ? $setting->kota : 'Kota';
$logo   = !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/brand-mark.svg');
$kepsek = !empty($setting->kepsek) ? $setting->kepsek : 'Kepala Sekolah';

$fotoSrc = !empty($siswa->foto) && file_exists(FCPATH . $siswa->foto) 
    ? base_url($siswa->foto) 
    : base_url('assets/img/siswa.png');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dossier Siswa - <?= html_escape($siswa->nama) ?> (<?= html_escape($siswa->nis) ?>)</title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            margin: 0;
            padding: 24px;
            font-size: 12px;
            line-height: 1.4;
        }
        .page-container {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 32px 36px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .no-print {
            max-width: 820px;
            margin: 0 auto 16px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            text-decoration: none;
            border: none;
        }
        .btn-print { background: #047857; color: #fff; }
        .btn-print:hover { background: #065f46; }
        .btn-back { background: #64748b; color: #fff; }
        .btn-back:hover { background: #475569; }

        /* KOP SURAT */
        .kop {
            display: flex;
            align-items: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 12px;
            margin-bottom: 16px;
            position: relative;
        }
        .kop-logo {
            width: 68px;
            height: 68px;
            object-fit: contain;
            margin-right: 16px;
        }
        .kop-text {
            flex: 1;
            text-align: center;
            padding-right: 68px;
        }
        .kop-instansi { font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; color: #475569; }
        .kop-title { font-size: 18px; font-weight: 800; color: #047857; text-transform: uppercase; margin: 2px 0; }
        .kop-sub { font-size: 11px; color: #64748b; }

        .doc-badge {
            text-align: center;
            margin-bottom: 18px;
        }
        .doc-badge h2 {
            font-size: 15px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin: 0 0 4px 0;
            color: #0f172a;
        }
        .doc-badge span {
            font-size: 11px;
            background: #e2e8f0;
            padding: 2px 10px;
            border-radius: 4px;
            font-weight: 600;
        }

        .sec-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            color: #047857;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin: 14px 0 8px 0;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        /* IDENTITAS GRID */
        .id-card-layout {
            display: flex;
            gap: 20px;
            margin-bottom: 14px;
        }
        .id-photo {
            width: 100px;
            text-align: center;
        }
        .id-photo img {
            width: 95px;
            height: 120px;
            object-fit: cover;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 2px;
            background: #fff;
        }
        .id-table {
            flex: 1;
            border-collapse: collapse;
            width: 100%;
        }
        .id-table td {
            padding: 3px 6px;
            vertical-align: top;
        }
        .id-label { width: 140px; color: #64748b; font-weight: 600; }
        .id-colon { width: 10px; text-align: center; }
        .id-val { font-weight: 600; color: #0f172a; }

        /* DATA TABLES */
        .tbl-data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            font-size: 11px;
        }
        .tbl-data th, .tbl-data td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
        }
        .tbl-data th {
            background: #f8fafc;
            font-weight: 700;
            color: #334155;
            text-transform: uppercase;
            font-size: 10.5px;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }

        .catatan-box {
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            border-radius: 6px;
            padding: 10px 14px;
            font-style: italic;
            color: #334155;
            margin-bottom: 14px;
        }

        /* SIGNATURES */
        .ttd-grid {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 16px;
            margin-top: 24px;
            text-align: center;
        }
        .ttd-box {
            font-size: 11px;
        }
        .ttd-space {
            height: 60px;
        }
        .ttd-name {
            font-weight: 700;
            text-decoration: underline;
        }

        @media print {
            body { background: #fff; padding: 0; }
            .no-print { display: none !important; }
            .page-container {
                border: none;
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
            .kop { border-bottom: 2px solid #000; }
            .sec-title { border-bottom: 1px solid #000; color: #000; }
            .tbl-data th, .tbl-data td { border: 1px solid #666; }
            @page {
                size: A4;
                margin: 1.5cm 1.5cm 1.5cm 1.5cm;
            }
        }
    </style>
</head>
<body>

<div class="no-print">
    <a href="<?= base_url('profilsiswa/detail/' . $siswa->id_siswa) ?>" class="btn btn-back">
        <i class="fa fa-arrow-left"></i> Kembali ke Profil 360°
    </a>
    <button type="button" class="btn btn-print" onclick="window.print()">
        <i class="fa fa-print"></i> Cetak / Simpan PDF
    </button>
</div>

<div class="page-container">
    <!-- KOP SURAT -->
    <div class="kop">
        <img src="<?= $logo ?>" alt="Logo" class="kop-logo">
        <div class="kop-text">
            <div class="kop-instansi">KEMENTERIAN AGAMA / DINAS PENDIDIKAN</div>
            <div class="kop-title"><?= html_escape($school) ?></div>
            <div class="kop-sub"><?= html_escape($alamat) ?> &bull; <?= html_escape($kota) ?></div>
        </div>
    </div>

    <!-- DOCUMENT HEADER -->
    <div class="doc-badge">
        <h2>DOSSIER / RESUME REKAM JEJAK SISWA</h2>
        <span>Tahun Pelajaran: <?= html_escape($tp->tahun ?? '-') ?> | Semester: <?= ($smt->smt ?? 1) == 1 ? 'Ganjil' : 'Genap' ?></span>
    </div>

    <!-- BIODATA UTAMA -->
    <div class="sec-title"><i class="fa fa-user"></i> I. Identitas Pribadi & Keluarga</div>
    <div class="id-card-layout">
        <div class="id-photo">
            <img src="<?= $fotoSrc ?>" alt="Foto Siswa">
            <div style="font-size: 10px; color: #64748b; margin-top: 4px;">Foto Resmi</div>
        </div>
        <table class="id-table">
            <tr>
                <td class="id-label">Nama Lengkap</td>
                <td class="id-colon">:</td>
                <td class="id-val"><?= html_escape($siswa->nama) ?></td>
            </tr>
            <tr>
                <td class="id-label">NIS / NISN</td>
                <td class="id-colon">:</td>
                <td class="id-val"><?= html_escape($siswa->nis) ?> / <?= html_escape($siswa->nisn ?? '-') ?></td>
            </tr>
            <tr>
                <td class="id-label">Kelas Saat Ini</td>
                <td class="id-colon">:</td>
                <td class="id-val"><?= html_escape($siswa->nama_kelas ?? 'Belum ada kelas') ?></td>
            </tr>
            <tr>
                <td class="id-label">Tempat, Tanggal Lahir</td>
                <td class="id-colon">:</td>
                <td class="id-val">
                    <?= html_escape($siswa->tempat_lahir ?? '-') ?>, 
                    <?= !empty($siswa->tanggal_lahir) ? date('d F Y', strtotime($siswa->tanggal_lahir)) : '-' ?>
                </td>
            </tr>
            <tr>
                <td class="id-label">Jenis Kelamin / Agama</td>
                <td class="id-colon">:</td>
                <td class="id-val"><?= $siswa->jenis_kelamin == 'L' ? 'Laki-laki' : 'Perempuan' ?> / <?= html_escape($siswa->agama ?? 'Islam') ?></td>
            </tr>
            <tr>
                <td class="id-label">Alamat Lengkap</td>
                <td class="id-colon">:</td>
                <td class="id-val"><?= html_escape($siswa->alamat ?? '-') ?></td>
            </tr>
            <tr>
                <td class="id-label">Nama Orang Tua / Wali</td>
                <td class="id-colon">:</td>
                <td class="id-val">Ayah: <?= html_escape($siswa->nama_ayah ?? '-') ?> | Ibu: <?= html_escape($siswa->nama_ibu ?? '-') ?></td>
            </tr>
        </table>
    </div>

    <!-- REKAPITULASI NILAI AKADEMIK -->
    <div class="sec-title"><i class="fa fa-graduation-cap"></i> II. Ringkasan Capaian Nilai Akademik (Semester Berjalan)</div>
    <table class="tbl-data">
        <thead>
            <tr>
                <th class="text-center" style="width: 35px;">No</th>
                <th>Mata Pelajaran</th>
                <th class="text-center" style="width: 60px;">KKM</th>
                <th class="text-center" style="width: 70px;">Nilai Akhir</th>
                <th class="text-center" style="width: 70px;">Predikat</th>
                <th>Keterangan / Capaian Kompetensi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($nilaiRapor)): 
                $no = 1;
                $totNilai = 0;
                foreach ($nilaiRapor as $nr): 
                    $totNilai += (float)$nr->nilai;
            ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><strong><?= html_escape($nr->nama_mapel) ?></strong></td>
                    <td class="text-center"><?= $nr->kkm ?? 75 ?></td>
                    <td class="text-center" style="font-weight: 700;"><?= $nr->nilai ?? 0 ?></td>
                    <td class="text-center"><strong><?= html_escape($nr->predikat ?? '-') ?></strong></td>
                    <td><?= html_escape($nr->deskripsi ?? 'Tercapai dengan predikat ' . ($nr->predikat ?? '-')) ?></td>
                </tr>
            <?php endforeach; ?>
                <tr style="background: #f8fafc; font-weight: 700;">
                    <td colspan="3" class="text-right">Rata-rata Nilai Akademik:</td>
                    <td class="text-center"><?= count($nilaiRapor) > 0 ? round($totNilai / count($nilaiRapor), 1) : 0 ?></td>
                    <td colspan="2"></td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="6" class="text-center" style="color: #64748b; font-style: italic;">Belum ada data nilai akhir rapor yang dipublikasikan pada semester ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- KEDISIPLINAN & PRESTASI -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
        <div>
            <div class="sec-title"><i class="fa fa-award"></i> III. Prestasi & Penghargaan</div>
            <table class="tbl-data">
                <thead>
                    <tr>
                        <th>Bidang / Nama Lomba</th>
                        <th class="text-center">Peringkat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($prestasi) && (!empty($prestasi->deskripsi_1) || !empty($prestasi->deskripsi_2))): ?>
                        <?php if (!empty($prestasi->deskripsi_1)): ?>
                            <tr>
                                <td><?= html_escape($prestasi->deskripsi_1) ?></td>
                                <td class="text-center"><span style="font-weight: 600;"><?= html_escape($prestasi->nilai_1 ?? 'Juara') ?></span></td>
                            </tr>
                        <?php endif; ?>
                        <?php if (!empty($prestasi->deskripsi_2)): ?>
                            <tr>
                                <td><?= html_escape($prestasi->deskripsi_2) ?></td>
                                <td class="text-center"><span style="font-weight: 600;"><?= html_escape($prestasi->nilai_2 ?? 'Juara') ?></span></td>
                            </tr>
                        <?php endif; ?>
                    <?php else: ?>
                        <tr><td colspan="2" class="text-center" style="color: #64748b; font-style: italic;">Tidak ada catatan prestasi khusus</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div>
            <div class="sec-title"><i class="fa fa-shield-alt"></i> IV. Kedisiplinan & Karakter</div>
            <table class="tbl-data">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Peristiwa / Catatan</th>
                        <th class="text-center">Poin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($disiplin)): 
                        foreach (array_slice($disiplin, 0, 3) as $d):
                            $isBonus = ($d->jenis ?? '') == 'penghargaan';
                    ?>
                        <tr>
                            <td><?= date('d/m/y', strtotime($d->tanggal)) ?></td>
                            <td><?= html_escape($d->keterangan ?? $d->nama_kategori) ?></td>
                            <td class="text-center" style="font-weight: 700; color: <?= $isBonus ? '#047857' : '#dc2626' ?>;">
                                <?= $isBonus ? '+' : '-' ?><?= abs($d->poin) ?>
                            </td>
                        </tr>
                    <?php endforeach; else: ?>
                        <tr><td colspan="3" class="text-center" style="color: #64748b; font-style: italic;">Perilaku disiplin dan tertib</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- CATATAN WALI KELAS -->
    <div class="sec-title"><i class="fa fa-comment-dots"></i> V. Catatan & Rekomendasi Perkembangan Siswa</div>
    <div class="catatan-box">
        "<?= !empty($catatanWali->catatan) ? html_escape($catatanWali->catatan) : 'Siswa menunjukkan sikap yang baik, rajin, dan mampu bekerjasama dengan kawan-kawannya di sekolah. Terus tingkatkan motivasi belajar dan pertahankan akhlak terpuji.' ?>"
    </div>

    <!-- TANDA TANGAN -->
    <div class="ttd-grid">
        <div class="ttd-box">
            Mengetahui,<br>
            Orang Tua / Wali Siswa
            <div class="ttd-space"></div>
            <div class="ttd-name">( <?= html_escape($siswa->nama_ayah ?? '...............................') ?> )</div>
        </div>

        <div class="ttd-box">
            <?= html_escape($kota) ?>, <?= date('d F Y') ?><br>
            Wali Kelas
            <div class="ttd-space"></div>
            <div class="ttd-name">( ............................... )</div>
        </div>

        <div class="ttd-box">
            Mengetahui,<br>
            Kepala Madrasah / Sekolah
            <div class="ttd-space"></div>
            <div class="ttd-name"><?= html_escape($kepsek) ?></div>
        </div>
    </div>
</div>

</body>
</html>
