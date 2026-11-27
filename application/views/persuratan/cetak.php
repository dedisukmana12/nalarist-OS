<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cetak Surat — <?= html_escape($surat->nomor_surat ?? '') ?></title>
    <style>
        body { font-family: 'Times New Roman', Georgia, serif; font-size: 13px; color: #111827; margin: 24px 36px; line-height: 1.55; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 10px; margin-bottom: 18px; text-align: center; }
        .kop h2 { margin: 0; font-size: 19px; text-transform: uppercase; letter-spacing: 0.5px; }
        .kop p { margin: 2px 0; font-size: 12px; color: #334155; }
        .meta { width: 100%; margin-bottom: 16px; border-collapse: collapse; }
        .meta td { padding: 2px 4px; vertical-align: top; }
        .body-content { margin: 14px 0 24px; text-align: justify; }
        .footer-grid { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 32px; }
        .qr-box { border: 1px solid #cbd5e1; padding: 8px; border-radius: 6px; font-family: Arial, sans-serif; font-size: 10px; color: #475569; max-width: 240px; }
        .ttd-box { text-align: center; min-width: 220px; }
        .no-print { margin-bottom: 16px; font-family: Arial, sans-serif; }
        @media print { .no-print { display: none; } body { margin: 12mm 16mm; } }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" style="padding:8px 16px;background:#0d9488;color:#fff;border:none;border-radius:4px;cursor:pointer;">Cetak / Simpan PDF</button>
        <a href="<?= html_escape($verify_url) ?>" target="_blank" style="margin-left:10px;font-size:12px;color:#0d9488;">Buka Halaman Verifikasi Publik</a>
    </div>

    <div class="kop">
        <h2><?= html_escape($setting->sekolah ?? 'SEKOLAH / MADRASAH') ?></h2>
        <p><?= html_escape($setting->alamat ?? '') ?> <?= !empty($setting->kota) ? '— ' . html_escape($setting->kota) : '' ?></p>
    </div>

    <table class="meta">
        <tr>
            <td style="width:14%;">Nomor</td><td style="width:52%;">: <?= html_escape($surat->nomor_surat) ?></td>
            <td style="text-align:right;"><?= html_escape($setting->kota ?? '') ?>, <?= html_escape($surat->tanggal_surat) ?></td>
        </tr>
        <tr>
            <td>Sifat</td><td colspan="2">: <?= html_escape(ucfirst($surat->sifat)) ?></td>
        </tr>
        <tr>
            <td>Perihal</td><td colspan="2">: <strong><?= html_escape($surat->perihal) ?></strong></td>
        </tr>
        <tr>
            <td>Kepada Yth.</td><td colspan="2">: <?= html_escape($surat->pengirim_tujuan) ?></td>
        </tr>
    </table>

    <div class="body-content">
        <?php if (!empty($surat->isi_surat_html)): ?>
            <?= $surat->isi_surat_html ?>
        <?php else: ?>
            <p><?= nl2br(html_escape($surat->ringkasan ?: 'Dokumen tercatat dalam buku agenda Tata Usaha digital.')) ?></p>
        <?php endif; ?>
    </div>

    <div class="footer-grid">
        <div class="qr-box">
            <strong>Verifikasi Keaslian Dokumen</strong><br>
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=84x84&data=<?= rawurlencode($verify_url) ?>" alt="QR Verifikasi" style="margin:6px 0;display:block;">
            Kode Token: <code><?= html_escape(substr((string)$surat->verify_token, 0, 12)) ?>...</code><br>
            Pindai QR untuk memvalidasi keaslian surat pada sistem NOS.
        </div>

        <div class="ttd-box">
            Kepala Sekolah / Madrasah,<br>
            <div style="height:64px;"></div>
            <strong><?= html_escape($setting->kepsek ?? '....................................') ?></strong><br>
            <span>NIP. <?= html_escape($setting->nip ?? '-') ?></span>
        </div>
    </div>
</body>
</html>
