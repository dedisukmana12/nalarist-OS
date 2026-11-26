<?php defined('BASEPATH') OR exit('No direct script access allowed');
$logo = empty($setting->logo_kiri) ? base_url('assets/img/brand-mark.svg') : base_url($setting->logo_kiri);
$sekolah = !empty($setting->sekolah) ? $setting->sekolah : 'MA Bojongjati';
$tpLabel = $tp_active->tahun ?? '';
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Cetak Kartu Pelajar — <?= html_escape($sekolah) ?></title>
<style>
    @page { size: A4 portrait; margin: 8mm; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Arial, Helvetica, sans-serif; background: #e5e7eb; color: #0f172a; }
    .toolbar { position: sticky; top: 0; background: #0f766e; color: #fff; padding: 8px 14px; display: flex; gap: 10px; align-items: center; z-index: 10; font-size: 13px; }
    .toolbar button { padding: 5px 12px; border: 0; border-radius: 6px; cursor: pointer; font-weight: 700; }
    .sheet { width: 194mm; margin: 8px auto; background: #fff; padding: 4mm; page-break-after: always; display: flex; flex-direction: column; gap: 4mm; }
    .row { display: flex; gap: 3mm; }
    .card { width: 85.6mm; height: 54mm; border: 0.3mm solid #94a3b8; border-radius: 3mm; overflow: hidden; position: relative; background: #fff; }
    body.cut .card { border: 0.3mm dashed #475569; }
    .front-head { background: linear-gradient(135deg, #0f766e, #14b8a6); color: #fff; padding: 2mm 3mm; display: flex; align-items: center; gap: 2mm; height: 12mm; }
    .front-head img { width: 8mm; height: 8mm; object-fit: contain; background: #fff; border-radius: 1.5mm; padding: 0.5mm; }
    .front-head .t1 { font-size: 7pt; font-weight: 700; line-height: 1.1; }
    .front-head .t2 { font-size: 5.5pt; opacity: .9; }
    .front-body { display: flex; gap: 3mm; padding: 2.5mm 3mm; }
    .photo { width: 20mm; height: 26mm; object-fit: cover; border-radius: 1.5mm; border: 0.3mm solid #cbd5e1; }
    .info { font-size: 6.5pt; line-height: 1.35; min-width: 0; }
    .info .nm { font-size: 8.5pt; font-weight: 800; text-transform: uppercase; line-height: 1.15; margin-bottom: 1mm; }
    .info .lb { color: #64748b; display: inline-block; width: 11mm; }
    .qr-front { position: absolute; right: 3mm; bottom: 8mm; width: 15mm; height: 15mm; }
    .qr-front svg { width: 100%; height: 100%; }
    .foot { position: absolute; bottom: 0; left: 0; right: 0; background: #f1f5f9; text-align: center; font-size: 5.5pt; padding: 1mm; color: #475569; }
    .back { padding: 3mm 4mm; font-size: 6pt; line-height: 1.4; }
    .back h4 { margin: 0 0 1.5mm; font-size: 7pt; color: #0f766e; }
    .back ol { margin: 0 0 2mm; padding-left: 4mm; }
    .barcode { text-align: center; margin-top: 1mm; }
    .barcode svg { width: 62mm; height: 12mm; }
    .sign { position: absolute; right: 4mm; bottom: 4mm; text-align: center; font-size: 5.5pt; }
    @media print { body { background: #fff; } .toolbar { display: none; } .sheet { margin: 0; padding: 0; width: auto; box-shadow: none; } }
</style>
</head>
<body>
<div class="toolbar">
    <strong>Cetak Kartu Pelajar (<?= count($students) ?> siswa)</strong>
    <button onclick="window.print()">Cetak</button>
    <label><input type="checkbox" onchange="document.body.classList.toggle('cut', this.checked)"> Garis potong putus-putus</label>
    <span>Ukuran CR80 85,6×54 mm · depan &amp; belakang berdampingan · 4 siswa per halaman A4</span>
</div>
<?php
$chunks = array_chunk($students, 4);
if (empty($chunks)) { echo '<div class="sheet">Tidak ada siswa untuk dicetak.</div>'; }
foreach ($chunks as $chunk): ?>
    <div class="sheet">
        <?php foreach ($chunk as $s):
            $foto = (!empty($s->foto) && strpos($s->foto, '/') !== false) ? base_url($s->foto) : base_url('assets/img/siswa.png');
            ?>
            <div class="row">
                <div class="card">
                    <div class="front-head">
                        <img src="<?= $logo ?>" onerror="this.style.display='none'">
                        <div><div class="t1">KARTU PELAJAR</div><div class="t2"><?= html_escape(strtoupper($sekolah)) ?></div></div>
                    </div>
                    <div class="front-body">
                        <img class="photo" src="<?= $foto ?>" onerror="this.src='<?= base_url('assets/img/siswa.png') ?>'">
                        <div class="info">
                            <div class="nm"><?= html_escape($s->nama) ?></div>
                            <div><span class="lb">NIS</span>: <?= html_escape($s->nis) ?></div>
                            <div><span class="lb">NISN</span>: <?= (int)$s->nisn ?: '-' ?></div>
                            <div><span class="lb">Kelas</span>: <?= html_escape($s->nama_kelas ?: '-') ?></div>
                            <div><span class="lb">TTL</span>: <?= html_escape(trim(($s->tempat_lahir ?: '') . ', ' . ($s->tanggal_lahir ?: ''), ', ')) ?></div>
                        </div>
                    </div>
                    <div class="qr-front" data-qr="<?= html_escape($s->qr_payload) ?>"></div>
                    <div class="foot">TP <?= html_escape($tpLabel) ?> · Tunjukkan kartu ini saat presensi di gerbang</div>
                </div>
                <div class="card back">
                    <h4>Ketentuan Kartu</h4>
                    <ol>
                        <li>Kartu wajib dibawa dan dipindai saat datang &amp; pulang.</li>
                        <li>Kartu hilang segera lapor ke Tata Usaha.</li>
                        <li>Kartu tidak boleh dipinjamkan kepada siswa lain.</li>
                    </ol>
                    <div class="barcode"><svg class="jsb" data-code="<?= html_escape($s->barcode_value) ?>"></svg></div>
                    <div class="sign">Kepala Madrasah<br><br><br><strong><?= html_escape($setting->kepsek ?? '') ?></strong></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endforeach; ?>
<script src="<?= base_url('assets/plugins/qrbarcode/qrcode.js') ?>"></script>
<script src="<?= base_url('assets/plugins/qrbarcode/JsBarcode.all.min.js') ?>"></script>
<script>
document.querySelectorAll('.qr-front').forEach(function (el) {
    var q = qrcode(0, 'M'); q.addData(el.getAttribute('data-qr')); q.make();
    el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 0, scalable: true });
});
document.querySelectorAll('svg.jsb').forEach(function (el) {
    try { JsBarcode(el, el.getAttribute('data-code'), { format: 'CODE128', height: 40, displayValue: true, fontSize: 14, margin: 0 }); } catch (e) {}
});
</script>
</body>
</html>
