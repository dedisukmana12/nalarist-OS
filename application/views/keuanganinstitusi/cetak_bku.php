<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Buku Kas Umum Institusi — <?= (int)$tahun ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 20px; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 8px; margin-bottom: 14px; text-align: center; }
        .kop h2 { margin: 0; font-size: 17px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #334155; padding: 5px 7px; }
        th { background: #f1f5f9; }
        .r { text-align: right; }
        .no-print { margin-bottom: 12px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()" style="padding:7px 14px;background:#0d9488;color:#fff;border:none;border-radius:4px;cursor:pointer;">Cetak / PDF</button></div>
    <div class="kop">
        <h2><?= html_escape($setting->sekolah ?? 'SEKOLAH / MADRASAH') ?></h2>
        <div>BUKU KAS UMUM (BKU) INSTITUSI — TAHUN ANGGARAN <?= (int)$tahun ?></div>
    </div>
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>No. Bukti</th>
                <th>Sumber</th>
                <th>Uraian</th>
                <th class="r">Penerimaan (Rp)</th>
                <th class="r">Pengeluaran (Rp)</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($bku_list as $i => $b): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= html_escape($b->tanggal) ?></td>
                    <td><?= html_escape($b->nomor_bukti) ?></td>
                    <td><?= html_escape($b->sumber_dana) ?></td>
                    <td><?= html_escape($b->uraian) ?></td>
                    <td class="r"><?= $b->jenis === 'masuk' ? number_format((int)$b->nominal, 0, ',', '.') : '-' ?></td>
                    <td class="r"><?= $b->jenis === 'keluar' ? number_format((int)$b->nominal, 0, ',', '.') : '-' ?></td>
                    <td><?= ucfirst($b->status_approval) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5" class="r">TOTAL DISETUJUI (SALDO: Rp <?= number_format((int)($summary['saldo_kas'] ?? 0), 0, ',', '.') ?>)</th>
                <th class="r"><?= number_format((int)($summary['total_masuk'] ?? 0), 0, ',', '.') ?></th>
                <th class="r"><?= number_format((int)($summary['total_keluar'] ?? 0), 0, ',', '.') ?></th>
                <th></th>
            </tr>
        </tfoot>
    </table>
</body>
</html>
