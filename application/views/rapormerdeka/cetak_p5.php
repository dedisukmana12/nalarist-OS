<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor Projek P5 / P5RA — <?= html_escape($siswa->nama ?? '') ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 20px; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 10px; margin-bottom: 16px; text-align: center; }
        .kop h2 { margin: 0; font-size: 18px; text-transform: uppercase; }
        .kop p { margin: 2px 0; font-size: 11px; color: #475569; }
        .title { text-align: center; font-weight: 700; font-size: 14px; margin: 12px 0; text-transform: uppercase; }
        .meta { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .meta td { padding: 3px 6px; }
        .projek-box { border: 1px solid #334155; padding: 10px; margin-bottom: 16px; border-radius: 4px; }
        table.rubrik { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.rubrik th, table.rubrik td { border: 1px solid #334155; padding: 6px 8px; }
        table.rubrik th { background: #f1f5f9; text-align: center; }
        .legend { font-size: 11px; background: #f8fafc; border: 1px solid #cbd5e1; padding: 8px; margin-bottom: 14px; }
        .ttd { width: 100%; margin-top: 28px; border-collapse: collapse; }
        .ttd td { width: 33%; text-align: center; vertical-align: top; }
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
        <p><?= html_escape($setting->alamat ?? '') ?></p>
    </div>

    <div class="title">Rapor Projek Penguatan Profil Pelajar Pancasila (P5 / P5RA)</div>

    <table class="meta">
        <tr>
            <td style="width:18%;">Nama Peserta Didik</td><td style="width:32%;">: <strong><?= html_escape($siswa->nama ?? '-') ?></strong></td>
            <td style="width:18%;">Kelas</td><td style="width:32%;">: <?= html_escape($kelas_info->nama_kelas ?? '-') ?></td>
        </tr>
        <tr>
            <td>NIS / NISN</td><td>: <?= html_escape(($siswa->nis ?: '-') . ' / ' . ($siswa->nisn ?: '-')) ?></td>
            <td>Tahun Pelajaran</td><td>: <?= html_escape(($tp->tahun ?? '-') . ' (' . ($smt->nama_smt ?? '-') . ')') ?></td>
        </tr>
    </table>

    <div class="legend">
        <strong>Keterangan Tingkat Pencapaian:</strong>
        <strong>BB</strong> (Belum Berkembang) &bull;
        <strong>MB</strong> (Mulai Berkembang) &bull;
        <strong>BSH</strong> (Berkembang Sesuai Harapan) &bull;
        <strong>SB</strong> (Sangat Berkembang)
    </div>

    <?php if (empty($p5_groups)): ?>
        <p style="text-align:center;color:#64748b;padding:20px;border:1px dashed #cbd5e1;">Belum ada penilaian projek P5 / P5RA pada semester ini.</p>
    <?php else: ?>
        <?php foreach ($p5_groups as $idx => $grp):
            $proj = $grp['projek'];
        ?>
            <div class="projek-box">
                <div><strong>Projek <?= $idx + 1 ?>: <?= html_escape($proj->judul_projek) ?></strong></div>
                <div style="color:#475569;font-size:11px;margin-top:2px;">
                    Tema: <?= html_escape($proj->tema) ?> &bull; Fase <?= html_escape($proj->fase) ?>
                </div>
                <?php if (!empty($proj->deskripsi_projek)): ?>
                    <p style="margin:6px 0;"><?= html_escape($proj->deskripsi_projek) ?></p>
                <?php endif; ?>

                <table class="rubrik">
                    <thead>
                        <tr>
                            <th>Dimensi Profil Pelajar Pancasila / P5RA</th>
                            <th style="width:9%;">BB</th>
                            <th style="width:9%;">MB</th>
                            <th style="width:9%;">BSH</th>
                            <th style="width:9%;">SB</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grp['dimensi'] as $d): ?>
                            <tr>
                                <td><?= html_escape($d->dimensi) ?></td>
                                <?php foreach (['BB', 'MB', 'BSH', 'SB'] as $code): ?>
                                    <td style="text-align:center;font-weight:700;"><?= $d->capaian === $code ? '&#10003;' : '' ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div style="margin-top:8px;">
                    <strong>Catatan Proses:</strong>
                    <?= html_escape($grp['catatan'] ?: 'Peserta didik berpartisipasi aktif dan menunjukkan perkembangan positif selama pelaksanaan projek.') ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <table class="ttd">
        <tr>
            <td>Mengetahui,<br>Orang Tua / Wali<div style="height:55px;"></div><strong>( .................................... )</strong></td>
            <td>Wali Kelas<div style="height:55px;"></div><strong><?= html_escape($kelas_info->wali_kelas ?? '....................................') ?></strong></td>
            <td>Kepala Sekolah / Madrasah<div style="height:55px;"></div><strong><?= html_escape($setting->kepsek ?? '....................................') ?></strong></td>
        </tr>
    </table>
</body>
</html>
