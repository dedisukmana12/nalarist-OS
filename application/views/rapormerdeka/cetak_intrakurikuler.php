<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor Kurikulum Merdeka — <?= html_escape($siswa->nama ?? '') ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 20px; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 10px; margin-bottom: 16px; text-align: center; }
        .kop h2 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .kop p { margin: 2px 0; font-size: 11px; color: #475569; }
        .title { text-align: center; font-weight: 700; font-size: 14px; margin: 12px 0; text-transform: uppercase; }
        .meta { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .meta td { padding: 3px 6px; vertical-align: top; }
        table.nilai { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.nilai th, table.nilai td { border: 1px solid #334155; padding: 6px 8px; vertical-align: top; }
        table.nilai th { background: #f1f5f9; text-align: center; font-weight: 700; }
        .ttd { width: 100%; margin-top: 32px; border-collapse: collapse; }
        .ttd td { width: 33%; text-align: center; vertical-align: top; padding: 6px; }
        .no-print { margin-bottom: 14px; }
        @media print { .no-print { display: none; } body { margin: 8mm; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;background:#0d9488;color:#fff;border:none;border-radius:4px;cursor:pointer;">Cetak / Simpan PDF</button>
    </div>

    <div class="kop">
        <h2><?= html_escape($setting->sekolah ?? 'SEKOLAH / MADRASAH') ?></h2>
        <p><?= html_escape($setting->alamat ?? '') ?> <?= !empty($setting->kota) ? '— ' . html_escape($setting->kota) : '' ?></p>
    </div>

    <div class="title">Laporan Hasil Belajar (Rapor Kurikulum Merdeka)</div>

    <table class="meta">
        <tr>
            <td style="width:18%;">Nama Peserta Didik</td><td style="width:32%;">: <strong><?= html_escape($siswa->nama ?? '-') ?></strong></td>
            <td style="width:18%;">Kelas</td><td style="width:32%;">: <?= html_escape($kelas_info->nama_kelas ?? '-') ?></td>
        </tr>
        <tr>
            <td>NIS / NISN</td><td>: <?= html_escape(($siswa->nis ?: '-') . ' / ' . ($siswa->nisn ?: '-')) ?></td>
            <td>Semester</td><td>: <?= html_escape($smt->nama_smt ?? '-') ?></td>
        </tr>
        <tr>
            <td>Sekolah / Madrasah</td><td>: <?= html_escape($setting->sekolah ?? '-') ?></td>
            <td>Tahun Pelajaran</td><td>: <?= html_escape($tp->tahun ?? '-') ?></td>
        </tr>
    </table>

    <table class="nilai">
        <thead>
            <tr>
                <th style="width:35px;">No</th>
                <th style="width:24%;">Mata Pelajaran</th>
                <th style="width:10%;">Nilai Akhir</th>
                <th>Capaian Kompetensi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($nilai_list)): ?>
                <tr><td colspan="4" style="text-align:center;padding:18px;color:#64748b;">Belum ada nilai intrakurikuler yang diinput untuk semester ini.</td></tr>
            <?php else: ?>
                <?php foreach ($nilai_list as $i => $row): ?>
                    <tr>
                        <td style="text-align:center;"><?= $i + 1 ?></td>
                        <td><strong><?= html_escape($row->nama_mapel ?? '-') ?></strong></td>
                        <td style="text-align:center;font-weight:700;font-size:13px;"><?= number_format((float)$row->nilai_akhir, 0) ?></td>
                        <td>
                            <div><?= html_escape($row->deskripsi_tertinggi ?? '') ?></div>
                            <?php if (!empty($row->deskripsi_bimbingan)): ?>
                                <div style="margin-top:4px;color:#334155;"><?= html_escape($row->deskripsi_bimbingan) ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="ttd">
        <tr>
            <td>
                Mengetahui,<br>Orang Tua / Wali
                <div style="height:60px;"></div>
                <strong>( .................................... )</strong>
            </td>
            <td>
                Wali Kelas
                <div style="height:60px;"></div>
                <strong><?= html_escape($kelas_info->wali_kelas ?? '....................................') ?></strong><br>
                <span>NIP. <?= html_escape($kelas_info->nip_wali ?? '-') ?></span>
            </td>
            <td>
                <?= html_escape($setting->kota ?? 'Kota') ?>, <?= date('d F Y') ?><br>
                Kepala Sekolah / Madrasah
                <div style="height:60px;"></div>
                <strong><?= html_escape($setting->kepsek ?? '....................................') ?></strong><br>
                <span>NIP. <?= html_escape($setting->nip ?? '-') ?></span>
            </td>
        </tr>
    </table>
</body>
</html>
