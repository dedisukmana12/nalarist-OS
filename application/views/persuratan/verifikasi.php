<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Keaslian Surat — <?= html_escape($setting->sekolah ?? 'NOS') ?></title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f1f5f9; margin: 0; padding: 24px; color: #0f172a; }
        .card { max-width: 560px; margin: 24px auto; background: #fff; border-radius: 12px; box-shadow: 0 10px 25px rgba(15,23,42,0.08); padding: 24px; }
        .badge-ok { display: inline-block; background: #dcfce7; color: #166534; padding: 6px 12px; border-radius: 999px; font-weight: 700; font-size: 12px; }
        .badge-err { display: inline-block; background: #fee2e2; color: #991b1b; padding: 6px 12px; border-radius: 999px; font-weight: 700; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; font-size: 13px; }
        td { padding: 8px 4px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        td.lbl { color: #64748b; width: 36%; }
    </style>
</head>
<body>
    <div class="card">
        <div style="font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:0.6px;">Verifikasi Dokumen Resmi</div>
        <h2 style="margin:4px 0 14px;"><?= html_escape($setting->sekolah ?? 'NOS (Nalarist Operating System)') ?></h2>

        <?php if ($surat): ?>
            <span class="badge-ok">&#10003; DOKUMEN TERVERIFIKASI ASLI</span>
            <table>
                <tr><td class="lbl">Nomor Surat</td><td><strong><?= html_escape($surat->nomor_surat) ?></strong></td></tr>
                <tr><td class="lbl">Tanggal Surat</td><td><?= html_escape($surat->tanggal_surat) ?></td></tr>
                <tr><td class="lbl">Jenis Agenda</td><td>Surat <?= html_escape(ucfirst($surat->jenis)) ?></td></tr>
                <tr><td class="lbl">Perihal</td><td><?= html_escape($surat->perihal) ?></td></tr>
                <tr><td class="lbl">Pengirim / Tujuan</td><td><?= html_escape($surat->pengirim_tujuan) ?></td></tr>
                <tr><td class="lbl">Status Arsip</td><td><?= html_escape(ucfirst($surat->status)) ?></td></tr>
            </table>
        <?php else: ?>
            <span class="badge-err">&#10007; DOKUMEN TIDAK DITEMUKAN</span>
            <p style="font-size:13px;color:#475569;margin-top:14px;">
                Token verifikasi tidak terdaftar pada sistem Tata Usaha digital kami. Pastikan Anda memindai QR Code dari dokumen resmi.
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
