<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-users text-primary mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div>
                    <a href="<?= base_url('kesiswaan/proker') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-clipboard-list mr-1"></i> Program Kerja Kesiswaan
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if ($active_hub === 'tppk'): ?>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header font-weight-bold"><i class="fas fa-shield-alt text-primary mr-2"></i>Kedisiplinan, Poin &amp; Konseling BK (Aktif)</div>
                            <div class="card-body">
                                <p class="small text-muted">Tercatat <strong><?= (int)$global_stats['disiplin_total'] ?> catatan kedisiplinan/prestasi</strong> dan <strong><?= (int)$global_stats['bk_total'] ?> tindak lanjut konseling BK</strong> pada tahun pelajaran aktif.</p>
                                <a href="<?= base_url('kedisiplinan') ?>" class="btn btn-sm btn-primary"><i class="fas fa-external-link-alt mr-1"></i> Buka Modul Kedisiplinan &amp; BK</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header font-weight-bold"><i class="fas fa-lock text-danger mr-2"></i>Tim PPK / Anti-Kekerasan (PMA 73/2022 &amp; 46/2023)</div>
                            <div class="card-body">
                                <?php if (!empty($can_sensitive)): ?>
                                    <p class="small text-muted">Modul pencatatan kasus rahasia TPPK (perundungan, kekerasan fisik/verbal/digital/seksual) &amp; SK Tim TPPK akan diaktifkan penuh pada <strong>Fase 2</strong> dengan proteksi privasi khusus Kepala Madrasah, Wakil Kepala Kesiswaan, dan BK.</p>
                                <?php else: ?>
                                    <div class="alert alert-secondary small mb-0"><i class="fas fa-lock mr-1"></i> Data kasus TPPK terproteksi hak akses khusus Tim TPPK / BK / Pimpinan Madrasah.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($active_hub === 'osim'): ?>
                <div class="card">
                    <div class="card-body">
                        <h5 class="font-weight-bold mb-2">OSIM, LDKS &amp; Ekstrakurikuler Madrasah</h5>
                        <p class="small text-muted">Saat ini tercatat <strong><?= (int)$global_stats['ekstra_total'] ?> cabang ekstrakurikuler</strong> di master data. Pengelolaan struktur pengurus OSIM/MPK, jurnal latihan pembina ekskul, serta cetak SK Pembina Ekskul akan diaktifkan pada <strong>Fase 2</strong>.</p>
                        <a href="<?= base_url('dataekstra') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-award mr-1"></i> Lihat Master Ekstrakurikuler</a>
                    </div>
                </div>

            <?php elseif ($active_hub === 'prestasi'): ?>
                <div class="card">
                    <div class="card-body">
                        <h5 class="font-weight-bold mb-2">Manajemen Talenta &amp; Prestasi — OMI (KSM &amp; MYRES)</h5>
                        <p class="small text-muted">Mengacu pada <strong>Kepdirjen Pendis No. 4657 Tahun 2025</strong> tentang Olimpiade Madrasah Indonesia (OMI), modul pendataan delegasi, jadwal Training Center (TC), dan portofolio medali (sinkron ke <strong>Profil Siswa 360°</strong>) akan diaktifkan pada <strong>Fase 3</strong>.</p>
                        <a href="<?= base_url('kesiswaan/proker?siklus=tahunan') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-trophy mr-1"></i> Lihat Target OMI di Program Kerja</a>
                    </div>
                </div>

            <?php elseif ($active_hub === 'layanan'): ?>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header font-weight-bold">PIP Madrasah (Pendis 60/2025), Beasiswa &amp; UKS</div>
                            <div class="card-body">
                                <p class="small text-muted">Pendataan nominasi PIP berbasis DTKS/EMIS, beasiswa internal/Baznas, dan log layanan UKS akan dibangun pada <strong>Fase 3</strong>.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header font-weight-bold">Buku Induk, Mutasi Siswa &amp; Tracer Study Alumni</div>
                            <div class="card-body">
                                <p class="small text-muted">Tercatat <strong><?= (int)$global_stats['alumni_total'] ?> alumni</strong> pada Buku Induk. Buku Mutasi Masuk/Keluar &amp; Cetak Surat Pindah akan ditambahkan pada <strong>Fase 3</strong>.</p>
                                <a href="<?= base_url('bukuinduk') ?>" class="btn btn-sm btn-outline-primary mr-1">Buku Induk</a>
                                <a href="<?= base_url('dataalumni') ?>" class="btn btn-sm btn-outline-success">Data Alumni</a>
                            </div>
                        </div>
                    </div>
                </div>

            <?php else: ?>
                <!-- SUBMENU 7: LAPORAN & PKKM KESISWAAN -->
                <?php
                $items = [
                    ['Program Kerja Wakil Kepala Bidang Kesiswaan', 'PMA 58/2017 & Permendikdasmen 11/2025', ($proker_stats['total'] ?? 0) . ' Program (' . ($proker_stats['avg_persen'] ?? 0) . '%)', ($proker_stats['total'] ?? 0) > 0, base_url('kesiswaan/cetak_proker'), 'Cetak Proker'],
                    ['Dokumentasi PMBM / PPDB & MATSAMA', 'Juknis PMBM & MATSAMA Ditjen Pendis', ($global_stats['ppdb']['total'] ?? 0) . ' Pendaftar & ' . ($global_stats['matsama_total'] ?? 0) . ' Sesi MATSAMA', ($global_stats['matsama_total'] ?? 0) > 0, base_url('kesiswaan/matsama'), 'Buka MATSAMA'],
                    ['Catatan Kedisiplinan & Layanan Konseling BK', 'Permendikbud 111/2014 & KBC 6077/2025', ($global_stats['disiplin_total'] ?? 0) . ' Catatan & ' . ($global_stats['bk_total'] ?? 0) . ' Konseling', ($global_stats['disiplin_total'] ?? 0) > 0, base_url('kedisiplinan'), 'Buka Disiplin/BK'],
                    ['Register Tim PPK / Anti-Kekerasan (Madrasah Ramah Anak)', 'PMA 73/2022 & Permendikbudristek 46/2023', ($global_stats['tppk_selesai'] ?? 0) . ' Selesai / ' . ($global_stats['tppk_total'] ?? 0) . ' Kasus Tercatat', ($global_stats['tppk_total'] ?? 0) > 0, base_url('kesiswaan/tppk'), 'Buka TPPK'],
                    ['SK Pengurus OSIM, LDKS & Jurnal Pembina Ekskul', 'Permendiknas 39/2008 & KMA 1503/2025', ($global_stats['osim_pengurus'] ?? 0) . ' Pengurus & ' . ($global_stats['jurnal_ekskul'] ?? 0) . ' Jurnal Ekskul', ($global_stats['osim_pengurus'] ?? 0) > 0, base_url('kesiswaan/cetak_sk_osim'), 'Cetak SK OSIM'],
                    ['Portofolio Talenta & Prestasi (OMI: KSM & MYRES)', 'Kepdirjen Pendis 4657/2025', ($global_stats['prestasi_juara'] ?? 0) . ' Juara / ' . ($global_stats['prestasi_total'] ?? 0) . ' Delegasi', ($global_stats['prestasi_total'] ?? 0) > 0, base_url('kesiswaan/prestasi'), 'Buka Prestasi'],
                    ['Layanan PIP Madrasah, Beasiswa & UKS', 'Kepdirjen Pendis 60/2025 (PIP)', ($global_stats['pip_total'] ?? 0) . ' PIP/Beasiswa & ' . ($global_stats['uks_total'] ?? 0) . ' UKS', ($global_stats['pip_total'] ?? 0) > 0, base_url('kesiswaan/layanan'), 'Buka Layanan'],
                    ['Buku Mutasi Siswa, Buku Induk & Alumni', 'PMA 58/2017', ($global_stats['mutasi_total'] ?? 0) . ' Mutasi & ' . ($global_stats['alumni_total'] ?? 0) . ' Alumni', ($global_stats['siswa_aktif'] ?? 0) > 0, base_url('kesiswaan/layanan?tab=mutasi'), 'Buka Mutasi'],
                ];
                ?>
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                        <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-clipboard-check text-success mr-2"></i>Matriks Bukti Fisik (Evidence) PKKM &amp; Akreditasi Bidang Kesiswaan</h3>
                        <a href="<?= base_url('kesiswaan/cetak_laporan') ?>" target="_blank" class="btn btn-sm btn-primary">
                            <i class="fas fa-print mr-1"></i> Cetak Laporan Komprehensif Wakil Kepala Kesiswaan (PDF)
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Komponen Bukti Fisik Kesiswaan</th>
                                        <th>Dasar Regulasi</th>
                                        <th>Status di Sistem NOS</th>
                                        <th class="text-center" style="width:140px;">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $it): ?>
                                        <tr>
                                            <td class="font-weight-bold"><?= html_escape($it[0]) ?></td>
                                            <td class="small text-muted"><?= html_escape($it[1]) ?></td>
                                            <td>
                                                <span class="badge <?= $it[3] ? 'badge-success' : 'badge-warning' ?> mr-1"><?= $it[3] ? 'Tersedia' : 'Perlu Dilengkapi' ?></span>
                                                <small><?= html_escape($it[2]) ?></small>
                                            </td>
                                            <td class="text-center"><a href="<?= $it[4] ?>" class="btn btn-xs btn-outline-primary"><?= html_escape($it[5]) ?></a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
