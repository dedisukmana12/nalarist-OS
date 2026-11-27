<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Kesiapan Akreditasi BAN-PDM — <?= (int)$tahun ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 20px; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 8px; margin-bottom: 14px; text-align: center; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #334155; padding: 6px 8px; vertical-align: top; }
        th { background: #f1f5f9; }
        .no-print { margin-bottom: 12px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()" style="padding:7px 14px;background:#0d9488;color:#fff;border:none;border-radius:4px;cursor:pointer;">Cetak / PDF</button></div>
    <div class="kop">
        <h2 style="margin:0;"><?= html_escape($setting->sekolah ?? 'SEKOLAH / MADRASAH') ?></h2>
        <div>REKAPITULASI KESIAPAN VISITASI AKREDITASI BAN-PDM &amp; PBD — TAHUN <?= (int)$tahun ?></div>
        <div style="margin-top:4px;font-weight:700;">Indeks Kesiapan: <?= (float)$audit['skor_siap'] ?>% (<?= (int)$audit['siap_butir'] ?> / <?= (int)$audit['total_butir'] ?> Butir Siap)</div>
    </div>
    <table>
        <thead><tr><th>Kode</th><th>Indikator</th><th>Rekam Otomatis NOS</th><th>Bukti Fisik Terunggah</th><th>Status</th></tr></thead>
        <tbody>
            <?php foreach ($audit['items'] as $it): ?>
                <tr>
                    <td style="text-align:center;font-weight:700;"><?= html_escape($it->butir->kode_butir) ?></td>
                    <td><?= html_escape($it->butir->indikator) ?></td>
                    <td style="text-align:center;"><?= (int)$it->auto_records ?> data</td>
                    <td><?= count($it->bukti_list) ?> dokumen</td>
                    <td style="text-align:center;font-weight:700;"><?= $it->is_ready ? 'SIAP' : 'BELUM' ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
