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
                ['Program Kerja & RKAM Sarana Prasarana', 'Permendikbudristek 22/2023 & Permendikdasmen 11/2025', ($proker_stats['total'] ?? 0) . ' Program (' . ($proker_stats['avg_persen'] ?? 0) . '%)', ($proker_stats['total'] ?? 0) > 0, base_url('sarpras/cetak_proker'), 'Cetak Proker'],
                ['Buku Induk Inventaris & Kartu Inventaris Ruangan (KIR)', 'PP 28/2020 & Standar Sarpras 22/2023', ($global_stats['inv_total'] ?? 0) . ' Item Aset (' . ($global_stats['inv_baik'] ?? 0) . ' Baik)', ($global_stats['inv_total'] ?? 0) > 0, base_url('sarpras/cetak_kir'), 'Cetak KIR'],
                ['Log Pemeliharaan, Perbaikan & Inspeksi 7K', 'KBC 6077/2025 (Ekoteologi)', ($global_stats['maint_selesai'] ?? 0) . ' Selesai / ' . ($global_stats['maint_total'] ?? 0) . ' Laporan', ($global_stats['maint_total'] ?? 0) > 0, base_url('sarpras/pemeliharaan'), 'Buka Pemeliharaan'],
                ['Log Peminjaman & Pemanfaatan Fasilitas', 'SOP Pemanfaatan Fasilitas', ($global_stats['pinjam_total'] ?? 0) . ' Transaksi Peminjaman', ($global_stats['pinjam_total'] ?? 0) > 0, base_url('sarpras/peminjaman'), 'Buka Peminjaman'],
                ['Usulan Pengadaan (RKAM) & BA Penghapusan Aset', 'PP 28/2020 & RKAM Madrasah', ($global_stats['usulan_pengadaan'] ?? 0) . ' Pengadaan & ' . ($global_stats['usulan_hapus'] ?? 0) . ' Penghapusan', ($global_stats['usulan_pengadaan'] + $global_stats['usulan_hapus']) > 0, base_url('sarpras/pengadaan'), 'Buka Usulan'],
            ];
            ?>
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <h3 class="card-title font-weight-bold mb-0">Matriks Bukti Fisik (Evidence) PKKM &amp; Akreditasi Bidang Sarpras</h3>
                    <a href="<?= base_url('sarpras/cetak_laporan') ?>" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-print mr-1"></i> Cetak Laporan Komprehensif Wakil Kepala Sarpras (PDF)</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Komponen Bukti Fisik Sarpras</th><th>Dasar Regulasi</th><th>Status di Sistem NOS</th><th class="text-center" style="width:140px;">Tindakan</th></tr></thead>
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
