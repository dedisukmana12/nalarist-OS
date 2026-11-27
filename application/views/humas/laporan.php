<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-clipboard-check text-success mr-2"></i><?= html_escape($judul) ?></h1>
            <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php
            $items = [
                ['Program Kerja Wakil Kepala Bidang Humas', 'PMA 58/2017 & Permendikdasmen 11/2025', ($proker_stats['total'] ?? 0) . ' Program (' . ($proker_stats['avg_persen'] ?? 0) . '%)', ($proker_stats['total'] ?? 0) > 0, base_url('humas/cetak_proker'), 'Cetak Proker'],
                ['Kepengurusan & Notulen Rapat Komite Madrasah', 'PMA No. 16 Tahun 2020', ($global_stats['komite_pengurus'] ?? 0) . ' Pengurus & ' . ($global_stats['komite_rapat'] ?? 0) . ' Rapat', ($global_stats['komite_pengurus'] ?? 0) > 0, base_url('humas/komite'), 'Buka Komite'],
                ['Register Kemitraan & MoU Stakeholder', 'PMA 58/2017 & KBC 6077/2025', ($global_stats['mou_aktif'] ?? 0) . ' MoU Aktif', ($global_stats['mou_aktif'] ?? 0) > 0, base_url('humas/kemitraan'), 'Buka MoU'],
                ['Publikasi Berita Positif & Pengumuman Madrasah', 'SOP Publikasi Humas Kemenag', ($global_stats['pub_terbit'] ?? 0) . ' Berita Terbit & ' . ($global_stats['post_total'] ?? 0) . ' Pengumuman', ($global_stats['pub_terbit'] ?? 0) > 0, base_url('humas/publikasi'), 'Buka Publikasi'],
                ['Buku Tamu Dinas & Register Layanan PPID', 'UU No. 14/2008 (KIP / PPID)', ($global_stats['tamu_total'] ?? 0) . ' Tamu & ' . ($global_stats['ppid_total'] ?? 0) . ' Layanan PPID', ($global_stats['tamu_total'] + $global_stats['ppid_total']) > 0, base_url('humas/tamu_ppid'), 'Buka Tamu/PPID'],
            ];
            ?>
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <h3 class="card-title font-weight-bold mb-0">Matriks Bukti Fisik (Evidence) PKKM &amp; Akreditasi Bidang Humas</h3>
                    <a href="<?= base_url('humas/cetak_laporan') ?>" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-print mr-1"></i> Cetak Laporan Komprehensif Wakil Kepala Humas (PDF)</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Komponen Bukti Fisik Humas</th><th>Dasar Regulasi</th><th>Status di Sistem NOS</th><th class="text-center" style="width:140px;">Tindakan</th></tr></thead>
                            <tbody>
                                <?php foreach ($items as $it): ?>
                                    <tr>
                                        <td class="font-weight-bold"><?= html_escape($it[0]) ?></td>
                                        <td class="small text-muted"><?= html_escape($it[1]) ?></td>
                                        <td><span class="badge <?= $it[3] ? 'badge-success' : 'badge-warning' ?> mr-1"><?= $it[3] ? 'Tersedia' : 'Perlu Dilengkapi' ?></span><small><?= html_escape($it[2]) ?></small></td>
                                        <td class="text-center"><a href="<?= $it[4] ?>" class="btn btn-xs btn-outline-primary"><?= html_escape($it[5]) ?></a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
