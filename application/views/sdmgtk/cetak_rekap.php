<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Kehadiran Bulanan GTK — <?= html_escape($bulan) ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 20px; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 8px; margin-bottom: 14px; text-align: center; }
        .kop h2 { margin: 0; font-size: 17px; text-transform: uppercase; }
        .title { text-align: center; font-weight: 700; font-size: 14px; margin: 10px 0 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #334155; padding: 5px 7px; }
        th { background: #f1f5f9; text-align: center; }
        td.num { text-align: center; }
        .no-print { margin-bottom: 12px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:7px 14px;background:#0d9488;color:#fff;border:none;border-radius:4px;cursor:pointer;">Cetak / PDF</button>
    </div>
    <div class="kop">
        <h2><?= html_escape($setting->sekolah ?? 'SEKOLAH / MADRASAH') ?></h2>
        <div><?= html_escape($setting->alamat ?? '') ?></div>
    </div>
    <div class="title">REKAPITULASI KEHADIRAN BULANAN GURU &amp; TENAGA KEPENDIDIKAN (<?= html_escape($bulan) ?>)</div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Nama Lengkap</th>
                <th>Kategori</th>
                <th>Jabatan</th>
                <th>Hadir</th>
                <th>Telat</th>
                <th>Izin</th>
                <th>Sakit</th>
                <th>Cuti</th>
                <th>Dinas</th>
                <th>Alpha</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td class="num"><?= $i + 1 ?></td>
                    <td><strong><?= html_escape($r->nama_lengkap) ?></strong></td>
                    <td class="num"><?= strtoupper($r->jenis_ptk) ?></td>
                    <td><?= html_escape($r->jabatan) ?></td>
                    <td class="num"><?= (int)$r->jml_hadir ?></td>
                    <td class="num"><?= (int)$r->jml_terlambat ?></td>
                    <td class="num"><?= (int)$r->jml_izin ?></td>
                    <td class="num"><?= (int)$r->jml_sakit ?></td>
                    <td class="num"><?= (int)$r->jml_cuti ?></td>
                    <td class="num"><?= (int)$r->jml_dinas ?></td>
                    <td class="num"><?= (int)$r->jml_alpha ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
