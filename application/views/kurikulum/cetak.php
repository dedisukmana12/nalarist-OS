<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$satpen   = $is_kemenag ? 'MADRASAH' : 'SATUAN PENDIDIKAN';
$tahunStr = $tp ? $tp->tahun : date('Y') . '/' . (date('Y') + 1);
$logoUrl  = !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : base_url('assets/img/brand-mark.svg');
$babTitles = [
    1 => 'BAB I — KARAKTERISTIK ' . $satpen,
    2 => 'BAB II — VISI, MISI, DAN TUJUAN',
    3 => 'BAB III — PENGORGANISASIAN PEMBELAJARAN',
    4 => 'BAB IV — PERENCANAAN PEMBELAJARAN DAN ASESMEN',
    5 => 'BAB V — PENDAMPINGAN, EVALUASI, DAN PENGEMBANGAN PROFESIONAL',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?= html_escape($dokumen->judul_dokumen) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 3cm 3cm 3cm 4cm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 12pt;
            line-height: 1.55;
            color: #111827;
            margin: 0;
            background: #e5e7eb;
        }
        .no-print-bar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #064e3b;
            color: #fff;
            padding: 10px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 13px;
        }
        .no-print-bar a, .no-print-bar button {
            background: #10b981;
            color: #fff;
            border: 0;
            padding: 7px 14px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            margin-left: 8px;
        }
        .no-print-bar a.btn-word { background: #2563eb; }
        .no-print-bar a.btn-back { background: #475569; }
        .sheet {
            width: 21cm;
            min-height: 29.7cm;
            margin: 20px auto;
            padding: 3cm 3cm 3cm 4cm;
            background: #fff;
            box-shadow: 0 4px 20px rgba(0,0,0,0.12);
        }
        .page-break { page-break-before: always; break-before: page; }
        .cover {
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 23.5cm;
        }
        .cover h1 { font-size: 18pt; margin: 0 0 8px; letter-spacing: 0.5px; }
        .cover h2 { font-size: 16pt; color: #065f46; margin: 0 0 8px; }
        .cover .logo { max-width: 140px; max-height: 140px; margin: 28px auto; }
        h1.bab-title {
            text-align: center;
            font-size: 14pt;
            margin: 0 0 18px;
            text-transform: uppercase;
            border-bottom: 2px solid #065f46;
            padding-bottom: 6px;
        }
        h2.subbab-title {
            font-size: 12pt;
            margin: 18px 0 8px;
            color: #0f172a;
        }
        .narasi p { text-align: justify; margin: 0 0 10px; }
        .narasi ul, .narasi ol { margin: 0 0 10px; padding-left: 24px; text-align: justify; }
        table.official {
            width: 100%;
            border-collapse: collapse;
            margin: 12px 0 16px;
            font-size: 10pt;
        }
        table.official th, table.official td {
            border: 1px solid #475569;
            padding: 5px 7px;
            vertical-align: top;
        }
        table.official th { background: #f1f5f9; text-align: center; font-weight: bold; }
        .ttd-grid { width: 100%; margin-top: 24px; border-collapse: collapse; }
        .ttd-grid td { width: 50%; text-align: center; vertical-align: top; padding: 6px; }
        .ttd-space { height: 70px; }
        .toc-list { list-style: none; padding-left: 0; }
        .toc-list li { padding: 4px 0; border-bottom: 1px dotted #cbd5e1; }
        .toc-bab { font-weight: bold; margin-top: 10px; }
        .toc-sub { padding-left: 20px; font-size: 11pt; }
        @media print {
            body { background: #fff; }
            .no-print-bar { display: none !important; }
            .sheet { width: auto; min-height: auto; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
<div class="no-print-bar">
    <div><strong>Pratinjau Cetak Siap Jilid (A4 · Margin 4-3-3-3 cm)</strong> — <?= html_escape($dokumen->judul_dokumen) ?></div>
    <div>
        <a href="<?= base_url('kurikulum') ?>" class="btn-back">&larr; Kembali</a>
        <a href="<?= base_url('kurikulum/export_docx') ?>" class="btn-word">Unduh Word (.docx)</a>
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
</div>

<!-- COVER -->
<div class="sheet cover">
    <div>
        <h1><?= $is_kemenag ? 'KURIKULUM MADRASAH (KURMA)' : 'KURIKULUM SATUAN PENDIDIKAN (KSP)' ?></h1>
        <h2><?= html_escape(strtoupper((string)($stats['sekolah'] ?: ($setting->sekolah ?? '')))) ?></h2>
        <div style="font-weight:bold; font-size:13pt;">TAHUN PELAJARAN <?= html_escape($tahunStr) ?></div>
        <?php if (!empty($dokumen->nomor_sk)): ?>
            <div style="margin-top:8px; font-size:11pt; font-style:italic;">Nomor SK: <?= html_escape($dokumen->nomor_sk) ?></div>
        <?php endif; ?>
    </div>

    <div>
        <img src="<?= $logoUrl ?>" alt="Logo" class="logo" onerror="this.style.display='none'">
        <div style="font-weight:bold; font-size:11pt; margin-top:8px;">
            NPSN: <?= html_escape($stats['npsn'] ?: '-') ?> &nbsp;|&nbsp; NSM/NSS: <?= html_escape($stats['nss_nsm'] ?: '-') ?>
        </div>
        <div style="font-size:10.5pt; color:#334155; margin-top:6px;">
            <?= $is_kemenag
                ? 'Berbasis 8 Dimensi Profil Lulusan (8 DPL), Kurikulum Berbasis Cinta (KBC), &amp; Pembelajaran Mendalam'
                : 'Berbasis 8 Dimensi Profil Lulusan (8 DPL) &amp; Pembelajaran Mendalam (Deep Learning)' ?>
        </div>
    </div>

    <div>
        <div style="font-weight:bold; font-size:12pt;"><?= $is_kemenag ? 'KEMENTERIAN AGAMA REPUBLIK INDONESIA' : 'DINAS PENDIDIKAN' ?></div>
        <div style="font-size:10.5pt; margin-top:4px;"><?= html_escape($stats['alamat_lengkap'] ?? '') ?></div>
    </div>
</div>

<!-- LEMBAR PENGESAHAN -->
<div class="sheet page-break">
    <h1 class="bab-title">LEMBAR PENGESAHAN</h1>
    <p style="text-align:justify;">
        Berdasarkan hasil musyawarah Tim Pengembang Kurikulum bersama Dewan Pendidik dan Komite <?= $is_kemenag ? 'Madrasah' : 'Sekolah' ?>,
        dengan ini <strong><?= html_escape($dokumen->judul_dokumen) ?></strong> ditetapkan dan disahkan untuk diberlakukan pada
        Tahun Pelajaran <?= html_escape($tahunStr) ?>.
    </p>
    <p style="text-align:right; margin-top:24px;">
        Ditetapkan di <?= html_escape($dokumen->kota_pengesahan ?: ($setting->kota ?? 'Cianjur')) ?>,
        <?= !empty($dokumen->tanggal_pengesahan) ? date('d F Y', strtotime($dokumen->tanggal_pengesahan)) : date('d F Y') ?>
    </p>

    <table class="ttd-grid">
        <tr>
            <td>
                Menyetujui,<br><strong>Ketua Komite <?= $is_kemenag ? 'Madrasah' : 'Sekolah' ?></strong>
                <div class="ttd-space"></div>
                <strong><u><?= html_escape($dokumen->nama_komite ?: '( _______________________ )') ?></u></strong>
            </td>
            <td>
                Menetapkan,<br><strong>Kepala <?= $is_kemenag ? 'Madrasah' : 'Sekolah' ?></strong>
                <div class="ttd-space"></div>
                <strong><u><?= html_escape($dokumen->nama_kepala ?: '( _______________________ )') ?></u></strong>
                <?php if (!empty($dokumen->nip_kepala)): ?><br><span style="font-size:10pt;">NIP. <?= html_escape($dokumen->nip_kepala) ?></span><?php endif; ?>
            </td>
        </tr>
    </table>

    <div style="text-align:center; margin-top:36px;">
        Mengetahui / Mengesahkan,<br>
        <strong><?= html_escape($dokumen->jabatan_pengesah ?: ($is_kemenag ? 'Kepala Kantor Kementerian Agama Kab./Kota' : 'Kepala Dinas Pendidikan')) ?></strong>
        <div class="ttd-space"></div>
        <strong><u><?= html_escape($dokumen->nama_pengesah ?: '( _______________________________ )') ?></u></strong>
        <?php if (!empty($dokumen->nip_pengesah)): ?><br><span style="font-size:10pt;">NIP. <?= html_escape($dokumen->nip_pengesah) ?></span><?php endif; ?>
    </div>
</div>

<!-- DAFTAR ISI -->
<div class="sheet page-break">
    <h1 class="bab-title">DAFTAR ISI</h1>
    <ul class="toc-list">
        <li class="toc-bab">HALAMAN SAMPUL</li>
        <li class="toc-bab">LEMBAR PENGESAHAN</li>
        <?php
        $lastTocBab = 0;
        foreach ($babs as $b):
            if ((int)$b->bab_utama !== $lastTocBab):
                $lastTocBab = (int)$b->bab_utama;
        ?>
            <li class="toc-bab"><?= html_escape($babTitles[$lastTocBab] ?? ('BAB ' . $lastTocBab)) ?></li>
        <?php endif; ?>
            <li class="toc-sub"><?= html_escape($b->kode_subbab . ' ' . $b->judul_subbab) ?></li>
        <?php endforeach; ?>
        <li class="toc-bab">LAMPIRAN 1 — KALENDER PENDIDIKAN</li>
        <li class="toc-bab">LAMPIRAN 2 — BERITA ACARA &amp; LOG RAPAT EVALUASI KURIKULUM (TPK)</li>
    </ul>
</div>

<!-- BAB I - V -->
<?php
$lastBab = 0;
foreach ($babs as $b):
    $bNum = (int)$b->bab_utama;
    if ($bNum !== $lastBab):
        if ($lastBab > 0) echo '</div>';
        $lastBab = $bNum;
        echo '<div class="sheet page-break">';
        echo '<h1 class="bab-title">' . html_escape($babTitles[$bNum] ?? ('BAB ' . $bNum)) . '</h1>';
    endif;
?>
    <h2 class="subbab-title"><?= html_escape($b->kode_subbab . ' ' . $b->judul_subbab) ?></h2>
    <div class="narasi">
        <?php if (trim(strip_tags((string)$b->konten_html)) !== ''): ?>
            <?= $b->konten_html ?>
        <?php else: ?>
            <p style="font-style:italic; color:#64748b;">(Narasi sub-bab belum diisi.)</p>
        <?php endif; ?>
    </div>

    <?php if ($b->kode_subbab === '1.1' && !empty($stats['rombel_detail'])): ?>
        <div style="font-weight:bold; font-size:10.5pt; margin-top:10px;">Tabel 1.1 Rekapitulasi Data Peserta Didik &amp; Rombongan Belajar (Data Aktual Sistem)</div>
        <table class="official">
            <thead><tr><th>No</th><th>Kelas / Rombel</th><th>L</th><th>P</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($stats['rombel_detail'] as $i => $rd): ?>
                <tr>
                    <td style="text-align:center;"><?= $i + 1 ?></td>
                    <td><?= html_escape($rd['nama_kelas']) ?></td>
                    <td style="text-align:center;"><?= (int)$rd['l'] ?></td>
                    <td style="text-align:center;"><?= (int)$rd['p'] ?></td>
                    <td style="text-align:center; font-weight:bold;"><?= (int)$rd['total'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if ($b->kode_subbab === '3.1' && !empty($struktur_jp)): ?>
        <div style="font-weight:bold; font-size:10.5pt; margin-top:10px;">Tabel 3.1 Matriks Struktur Kurikulum &amp; Alokasi Jam Pelajaran (JP)</div>
        <table class="official">
            <thead><tr><th>No</th><th>Mata Pelajaran</th><th>Kelompok</th><th>JP/Mgg</th><th>Kokurikuler/Th</th><th>Total/Th</th></tr></thead>
            <tbody>
            <?php foreach ($struktur_jp as $i => $jp): ?>
                <tr>
                    <td style="text-align:center;"><?= $i + 1 ?></td>
                    <td><?= html_escape($jp->nama_mapel) ?></td>
                    <td style="text-align:center;"><?= strtoupper(html_escape($jp->kelompok)) ?></td>
                    <td style="text-align:center;"><?= (int)$jp->jp_intra_minggu ?></td>
                    <td style="text-align:center;"><?= (int)$jp->jp_kokurikuler_tahun ?></td>
                    <td style="text-align:center; font-weight:bold;"><?= (int)$jp->total_jp_tahun ?> JP</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <?php if ($b->kode_subbab === '3.2' && !empty($kokurikuler)): ?>
        <div style="font-weight:bold; font-size:10.5pt; margin-top:10px;">Tabel 3.2 Program Kokurikuler (<?= $is_kemenag ? '8 DPL &amp; Panca Cinta KBC' : '8 Dimensi Profil Lulusan' ?>)</div>
        <table class="official">
            <thead><tr><th>No</th><th>Program &amp; Tema</th><th>Dimensi Profil<?= $is_kemenag ? ' &amp; Panca Cinta' : '' ?></th><th>Mapel Terkait</th><th>JP</th></tr></thead>
            <tbody>
            <?php foreach ($kokurikuler as $i => $kr):
                $dpls = json_decode((string)$kr->dimensi_dpl_json, true) ?: [];
                $kbcs = json_decode((string)$kr->panca_cinta_json, true) ?: [];
            ?>
                <tr>
                    <td style="text-align:center;"><?= $i + 1 ?></td>
                    <td><strong><?= html_escape($kr->nama_program) ?></strong><?= $kr->tema ? '<br><small>' . html_escape($kr->tema) . '</small>' : '' ?></td>
                    <td>
                        <?= html_escape(implode(', ', $dpls)) ?>
                        <?php if ($is_kemenag && !empty($kbcs)): ?><br><em>KBC: <?= html_escape(implode(', ', $kbcs)) ?></em><?php endif; ?>
                    </td>
                    <td><?= html_escape($kr->mapel_terkait ?: '-') ?></td>
                    <td style="text-align:center; font-weight:bold;"><?= (int)$kr->alokasi_jp ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endforeach; if ($lastBab > 0) echo '</div>'; ?>

<!-- LAMPIRAN -->
<div class="sheet page-break">
    <h1 class="bab-title">LAMPIRAN-LAMPIRAN</h1>

    <h2 class="subbab-title">Lampiran 1. Kalender Pendidikan Tahun Pelajaran <?= html_escape($tahunStr) ?></h2>
    <?php if (!empty($kalender)): ?>
        <table class="official">
            <thead><tr><th>Smt</th><th>Tanggal</th><th>Kategori</th><th>Uraian Kegiatan</th></tr></thead>
            <tbody>
            <?php foreach ($kalender as $kl):
                $tgl = date('d M Y', strtotime($kl->tanggal_mulai));
                if (!empty($kl->tanggal_selesai) && $kl->tanggal_selesai !== $kl->tanggal_mulai) {
                    $tgl .= ' s.d. ' . date('d M Y', strtotime($kl->tanggal_selesai));
                }
            ?>
                <tr>
                    <td style="text-align:center;">Smt <?= html_escape($kl->semester) ?></td>
                    <td><?= html_escape($tgl) ?></td>
                    <td><?= strtoupper(str_replace('_', ' ', html_escape($kl->kategori))) ?></td>
                    <td><?= html_escape($kl->uraian) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="font-style:italic; color:#64748b;">Belum ada agenda kalender pendidikan yang dicatat.</p>
    <?php endif; ?>

    <h2 class="subbab-title" style="margin-top:24px;">Lampiran 2. Berita Acara &amp; Log Rapat Evaluasi Kurikulum (TPK)</h2>
    <?php if (!empty($evaluasi)): ?>
        <table class="official">
            <thead><tr><th>Tanggal</th><th>Komponen</th><th>Keputusan</th><th>Uraian Evaluasi &amp; Tindak Lanjut</th></tr></thead>
            <tbody>
            <?php foreach ($evaluasi as $ev): ?>
                <tr>
                    <td><?= date('d M Y', strtotime($ev->tanggal_rapat)) ?></td>
                    <td><?= html_escape($ev->komponen_terdampak) ?></td>
                    <td style="text-align:center; font-weight:bold;"><?= strtoupper(html_escape($ev->jenis_tindakan)) ?></td>
                    <td>
                        <?= html_escape($ev->uraian_evaluasi) ?>
                        <?php if ($ev->tindak_lanjut): ?><br><em>Tindak lanjut: <?= html_escape($ev->tindak_lanjut) ?></em><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="font-style:italic; color:#64748b;">Belum ada catatan rapat evaluasi pada tahun pelajaran ini.</p>
    <?php endif; ?>
</div>
</body>
</html>
