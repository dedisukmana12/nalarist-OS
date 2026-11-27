<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor Tahfidz &amp; Pembiasaan Karakter — <?= html_escape($siswa->nama ?? '') ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 20px; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 8px; margin-bottom: 14px; text-align: center; }
        .kop h2 { margin: 0; font-size: 17px; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #334155; padding: 5px 7px; }
        th { background: #f1f5f9; }
        .no-print { margin-bottom: 12px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="no-print"><button onclick="window.print()" style="padding:7px 14px;background:#0d9488;color:#fff;border:none;border-radius:4px;cursor:pointer;">Cetak Rapor Tahfidz</button></div>
    <div class="kop">
        <h2><?= html_escape($setting->sekolah ?? 'SEKOLAH / MADRASAH') ?></h2>
        <div>RAPOR MUTABA'AH TAHFIDZ AL-QUR'AN &amp; PEMBIASAAN KARAKTER</div>
    </div>
    <div><strong>Nama Siswa:</strong> <?= html_escape($siswa->nama ?? '-') ?> (NIS: <?= html_escape($siswa->nis ?: '-') ?>)</div>
    <div><strong>Tahun Pelajaran:</strong> <?= html_escape(($tp->tahun ?? '-') . ' / ' . ($smt->nama_smt ?? '-')) ?></div>

    <h4 style="margin:14px 0 4px;">A. Rekap Pembiasaan Karakter &amp; Ibadah Harian (<?= (int)$rekap_karakter['total_hari'] ?> Hari Tercatat)</h4>
    <table>
        <tr>
            <th>Sholat Dhuha</th><th>Sholat Berjamaah</th><th>Tadarus / Literasi</th><th>Infaq / Peduli</th><th>Adab &amp; Disiplin</th>
        </tr>
        <tr style="text-align:center;font-weight:700;">
            <td><?= (int)$rekap_karakter['dhuha'] ?>x</td>
            <td><?= (int)$rekap_karakter['jamaah'] ?>x</td>
            <td><?= (int)$rekap_karakter['tadarus'] ?>x</td>
            <td><?= (int)$rekap_karakter['infaq'] ?>x</td>
            <td><?= (int)$rekap_karakter['adab'] ?>x</td>
        </tr>
    </table>

    <h4 style="margin:14px 0 4px;">B. Riwayat Setoran Tahfidz &amp; Tahsin</h4>
    <table>
        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Juz</th><th>Surah &amp; Ayat</th><th>Predikat</th><th>Catatan</th></tr></thead>
        <tbody>
            <?php foreach ($setoran_list as $st): ?>
                <tr>
                    <td><?= html_escape($st->tanggal) ?></td>
                    <td><?= ucfirst($st->jenis) ?></td>
                    <td style="text-align:center;"><?= (int)$st->juz ?></td>
                    <td><?= html_escape($st->surah) ?> (<?= (int)$st->ayat_mulai ?>–<?= (int)$st->ayat_selesai ?>)</td>
                    <td><?= html_escape($st->predikat) ?></td>
                    <td><?= html_escape($st->catatan_ustadz ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
