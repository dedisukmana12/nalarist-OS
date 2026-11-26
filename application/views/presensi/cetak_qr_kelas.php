<?php defined('BASEPATH') OR exit('No direct script access allowed');
$logo = empty($setting->logo_kiri) ? base_url('assets/img/brand-mark.svg') : base_url($setting->logo_kiri);
$sekolah = !empty($setting->sekolah) ? $setting->sekolah : 'MA Bojongjati';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Poster QR Kelas — <?= html_escape($sekolah) ?></title>
<style>
    @page { size: A4 portrait; margin: 10mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #e5e7eb; color: #0f172a; }
    .toolbar { position: sticky; top: 0; background: #0f766e; color: #fff; padding: 8px 14px; display: flex; gap: 10px; align-items: center; z-index: 10; font-size: 13px; }
    .toolbar button { padding: 5px 12px; border: 0; border-radius: 6px; cursor: pointer; font-weight: 700; }
    .page { width: 190mm; min-height: 275mm; margin: 8px auto; background: #fff; padding: 10mm; page-break-after: always; text-align: center; border: 0.3mm solid #e2e8f0; }
    .kop { display: flex; align-items: center; justify-content: center; gap: 4mm; border-bottom: 0.6mm solid #0f766e; padding-bottom: 4mm; margin-bottom: 6mm; }
    .kop img { width: 20mm; height: 20mm; object-fit: contain; }
    .kop .n { font-size: 18pt; font-weight: 800; color: #0f766e; }
    .kop .s { font-size: 9pt; color: #475569; }
    .badge { display: inline-block; background: #0f766e; color: #fff; font-size: 30pt; font-weight: 800; padding: 3mm 12mm; border-radius: 4mm; margin: 2mm 0 6mm; }
    .qr { width: 105mm; height: 105mm; margin: 0 auto; border: 1mm solid #0f766e; border-radius: 4mm; padding: 4mm; }
    .qr svg { width: 100%; height: 100%; }
    .tok { margin-top: 3mm; font-size: 10pt; color: #475569; }
    .steps { text-align: left; margin: 6mm auto 0; width: 150mm; font-size: 11pt; line-height: 1.6; }
    .steps h4 { margin: 0 0 2mm; color: #0f766e; }
    .officers { margin-top: 4mm; font-size: 9.5pt; color: #334155; }
    @media print { body { background: #fff; } .toolbar { display: none; } .page { margin: 0; border: 0; width: auto; padding: 0; } }
</style>
</head>
<body>
<div class="toolbar"><strong>Poster QR Dinding Kelas (<?= count($kelas_list) ?> kelas)</strong><button onclick="window.print()">Cetak</button><span>1 poster A4 per kelas · laminasi dan tempel di dinding kelas</span></div>
<?php foreach ($kelas_list as $k): ?>
    <div class="page">
        <div class="kop">
            <img src="<?= $logo ?>" onerror="this.style.display='none'">
            <div><div class="n"><?= html_escape(strtoupper($sekolah)) ?></div><div class="s">Presensi Terpadu NOS · Check-In Mengajar Guru</div></div>
        </div>
        <div style="font-size:12pt;color:#475569;">RUANG KELAS</div>
        <div class="badge"><?= html_escape($k->nama_kelas) ?></div>
        <div class="qr" data-qr="<?= html_escape($k->qr_payload) ?>"></div>
        <div class="tok">Kode: <strong><?= html_escape($k->token) ?></strong> · Diterbitkan <?= html_escape($k->regenerated_at) ?></div>
        <div class="steps">
            <h4>Cara Check-In Mengajar (Guru Mata Pelajaran)</h4>
            <ol>
                <li>Masuk ke kelas, buka menu <strong>Presensi &amp; KBM → Check-In &amp; Jurnal Kelas</strong> di HP.</li>
                <li>Pindai <strong>QR poster ini</strong> yang tertempel di dinding kelas.</li>
                <li>Pindai <strong>kartu pelajar pengurus kelas</strong> (Ketua/Wakil/Sekretaris/Ketertiban) yang hadir di kelas.</li>
            </ol>
        </div>
        <div class="officers">
            <strong>Pengurus validator:</strong>
            <?php if (empty($k->pengurus)): ?>belum diatur<?php else: ?>
                <?= html_escape(implode(' · ', array_map(function ($p) { return $p['jabatan'] . ': ' . $p['nama']; }, $k->pengurus))) ?>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php if (empty($kelas_list)): ?><div class="page">Tidak ada kelas.</div><?php endif; ?>
<script src="<?= base_url('assets/plugins/qrbarcode/qrcode.js') ?>"></script>
<script>
document.querySelectorAll('.qr').forEach(function (el) {
    var q = qrcode(0, 'M'); q.addData(el.getAttribute('data-qr')); q.make();
    el.innerHTML = q.createSvgTag({ cellSize: 6, margin: 0, scalable: true });
});
</script>
</body>
</html>
