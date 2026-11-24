<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$logoKanan = !empty($setting->logo_kanan) ? base_url($setting->logo_kanan) : base_url('assets/img/brand-mark.svg');
$namaSekolah = !empty($setting->sekolah) ? html_escape($setting->sekolah) : 'MA BojongJati';

$namaHari = [
    1 => 'SENIN',
    2 => 'SELASA',
    3 => 'RABU',
    4 => 'KAMIS',
    5 => 'JUMAT',
    6 => 'SABTU',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?= $judul ?> — <?= $namaSekolah ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
    <style>
        body { font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #000; background: #fff; font-size: 11px; }
        .table-induk th, .table-induk td { border: 1px solid #333 !important; padding: 4px 6px; }
        @media print {
            .no-print { display: none !important; }
            @page { size: landscape; margin: 8mm; }
        }
    </style>
</head>
<body class="p-3">
    <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
        <div class="d-flex align-items-center" style="gap: 0.75rem;">
            <img src="<?= $logoKanan ?>" alt="Logo" style="height: 48px;">
            <div>
                <h4 class="font-weight-bold mb-0" style="font-size: 1.15rem;"><?= $namaSekolah ?></h4>
                <div class="small text-muted">JADWAL INDUK KEGIATAN BELAJAR MENGAJAR (KBM) TAHUN PELAJARAN <?= html_escape($tp_active->tahun ?? '2026/2027') ?> - SEMESTER <?= html_escape($smt_active->nama_smt ?? 'I') ?></div>
            </div>
        </div>
        <div class="no-print">
            <button type="button" class="btn btn-sm btn-dark" onclick="window.print()">
                Cetak Dokumen
            </button>
        </div>
    </div>

    <?php for ($h = 1; $h <= 6; $h++): ?>
        <div class="mb-4">
            <div class="bg-light font-weight-bold p-1 px-2 border mb-1" style="font-size: 12px; letter-spacing: 0.5px;">
                HARI: <?= $namaHari[$h] ?>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered table-sm table-induk text-center mb-0">
                    <thead class="bg-light">
                    <tr>
                        <th style="width: 100px;">Jam Ke</th>
                        <?php foreach ($classes as $c): ?>
                            <th><?= html_escape($c->nama_kelas) ?></th>
                        <?php endforeach; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php for ($j = 1; $j <= 8; $j++): ?>
                        <tr>
                            <td class="font-weight-bold bg-light">Jam <?= $j ?></td>
                            <?php foreach ($classes as $c):
                                $cell = $all_matrix[$c->id_kelas][$h][$j] ?? null;
                                $isUpacara = ($h === 1 && $j === 1);
                            ?>
                                <td>
                                    <?php if ($isUpacara && !$cell): ?>
                                        <span class="text-muted">UPACARA</span>
                                    <?php elseif ($cell): ?>
                                        <strong><?= html_escape($cell->kode ?: $cell->nama_mapel) ?></strong>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endfor; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endfor; ?>
</body>
</html>
