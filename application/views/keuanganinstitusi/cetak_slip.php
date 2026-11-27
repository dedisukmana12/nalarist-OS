<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Slip Gaji GTK — <?= html_escape($slip->nama_pegawai ?? '') ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 13px; color: #1e293b; margin: 24px; }
        .box { max-width: 560px; margin: auto; border: 1px solid #334155; padding: 20px; border-radius: 6px; }
        .kop { text-align: center; border-bottom: 2px solid #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        td { padding: 6px 4px; border-bottom: 1px dashed #cbd5e1; }
        .r { text-align: right; }
        .no-print { text-align: center; margin-bottom: 12px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()" style="padding:7px 14px;background:#0d9488;color:#fff;border:none;border-radius:4px;cursor:pointer;">Cetak Slip Gaji</button></div>
    <div class="box">
        <div class="kop">
            <strong><?= html_escape($setting->sekolah ?? 'SEKOLAH / MADRASAH') ?></strong><br>
            <span>SLIP GAJI &amp; HONORARIUM GTK — PERIODE <?= html_escape($slip->bulan) ?></span>
        </div>
        <div><strong>Nama:</strong> <?= html_escape($slip->nama_pegawai) ?></div>
        <div><strong>Jabatan:</strong> <?= html_escape($slip->jabatan) ?></div>
        <div><strong>Status Pembayaran:</strong> <?= strtoupper($slip->status_bayar) ?> <?= $slip->tanggal_bayar ? '(' . html_escape($slip->tanggal_bayar) . ')' : '' ?></div>
        <table>
            <tr><td>Gaji Pokok</td><td class="r">Rp <?= number_format((int)$slip->gaji_pokok, 0, ',', '.') ?></td></tr>
            <tr><td>Tunjangan Jabatan</td><td class="r">Rp <?= number_format((int)$slip->tunjangan_jabatan, 0, ',', '.') ?></td></tr>
            <tr><td>Honor Mengajar / Ekskul</td><td class="r">Rp <?= number_format((int)$slip->honor_mengajar, 0, ',', '.') ?></td></tr>
            <tr><td>Potongan</td><td class="r" style="color:#b91c1c;">- Rp <?= number_format((int)$slip->potongan, 0, ',', '.') ?></td></tr>
            <tr style="font-weight:700;font-size:15px;"><td>TOTAL DITERIMA</td><td class="r">Rp <?= number_format((int)$slip->total_bersih, 0, ',', '.') ?></td></tr>
        </table>
        <?php if (!empty($slip->catatan)): ?>
            <p style="font-size:11px;color:#475569;margin-top:10px;">Catatan: <?= html_escape($slip->catatan) ?></p>
        <?php endif; ?>
    </div>
</body>
</html>
