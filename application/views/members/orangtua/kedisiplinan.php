<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$tindakanLabel = [
    'konseling_bk'   => 'Konseling BK',
    'pembinaan_wali' => 'Pembinaan Wali Kelas',
    'sp1'            => 'Surat Peringatan 1 (SP1)',
    'sp2'            => 'Surat Peringatan 2 (SP2)',
    'sp3'            => 'Surat Peringatan 3 (SP3)',
    'panggilan_ortu' => 'Undangan / Panggilan Orang Tua',
    'penghargaan'    => 'Apresiasi / Penghargaan',
];
$pPel = (int)($disiplin['poin_pelanggaran'] ?? 0);
$pPrs = (int)($disiplin['poin_prestasi'] ?? 0);
?>
<main class="nos-parent-body">
    <div class="container">
        <div class="mb-3">
            <h2 class="font-weight-bold mb-0" style="font-size: 1.2rem;">Kedisiplinan, Prestasi &amp; Pembinaan</h2>
            <p class="text-muted small mb-0">
                <?= !empty($active_child) ? html_escape($active_child->nama . ' • ' . ($active_child->nama_kelas ?: '-')) : 'Belum ada data anak' ?>
            </p>
        </div>

        <!-- Summary KPI Row -->
        <div class="nos-kpi-grid mb-3">
            <div class="nos-kpi-card">
                <div class="nos-kpi-top"><span class="nos-kpi-icon tone-rose"><?= nos_icon('shield', 19) ?></span></div>
                <div>
                    <div class="nos-kpi-value"><?= $pPel ?></div>
                    <div class="nos-kpi-label">Poin Pelanggaran Semester Ini</div>
                </div>
            </div>
            <div class="nos-kpi-card">
                <div class="nos-kpi-top"><span class="nos-kpi-icon tone-emerald"><?= nos_icon('award', 19) ?></span></div>
                <div>
                    <div class="nos-kpi-value">+<?= $pPrs ?></div>
                    <div class="nos-kpi-label">Poin Prestasi &amp; Penghargaan</div>
                </div>
            </div>
            <div class="nos-kpi-card">
                <div class="nos-kpi-top"><span class="nos-kpi-icon tone-blue"><?= nos_icon('clipboard', 19) ?></span></div>
                <div>
                    <div class="nos-kpi-value"><?= count($disiplin['tindak_lanjut'] ?? []) ?></div>
                    <div class="nos-kpi-label">Informasi Pembinaan / Panggilan</div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- Riwayat Kejadian & Prestasi -->
            <div class="col-12 col-lg-7 mb-3">
                <div class="card">
                    <div class="card-header">
                        <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                            <?= nos_icon('activity', 17) ?>
                            <span>Riwayat Kedisiplinan &amp; Prestasi</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($disiplin['catatan'])): ?>
                            <p class="text-muted text-center py-4 mb-0 small">Belum ada catatan pelanggaran maupun prestasi pada semester ini.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Keterangan</th>
                                        <th class="text-right">Poin</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($disiplin['catatan'] as $c):
                                        $isPrs = ($c->jenis === 'prestasi');
                                        ?>
                                        <tr>
                                            <td class="text-muted nos-tabular text-nowrap small"><?= html_escape($c->tanggal) ?></td>
                                            <td>
                                                <span class="badge <?= $isPrs ? 'badge-success' : 'badge-danger' ?> mr-1"><?= $isPrs ? 'Prestasi' : 'Pelanggaran' ?></span>
                                                <span class="font-weight-bold"><?= html_escape($c->nama_kategori) ?></span>
                                                <?php if (!empty($c->kronologi)): ?>
                                                    <div class="small text-muted mt-1"><?= html_escape($c->kronologi) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right font-weight-bold nos-tabular <?= $isPrs ? 'text-success' : 'text-danger' ?>">
                                                <?= $isPrs ? '+' : '-' ?><?= (int)$c->poin ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Tindak Lanjut BK / Kesiswaan & Catatan Wali -->
            <div class="col-12 col-lg-5 mb-3">
                <div class="card mb-3">
                    <div class="card-header">
                        <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                            <?= nos_icon('shield', 17) ?>
                            <span>Pemberitahuan BK &amp; Kesiswaan</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($disiplin['tindak_lanjut'])): ?>
                            <p class="text-muted text-center py-3 mb-0 small">Tidak ada pemberitahuan pembinaan atau panggilan orang tua.</p>
                        <?php else: ?>
                            <div class="d-flex flex-column" style="gap: 0.85rem;">
                                <?php foreach ($disiplin['tindak_lanjut'] as $tl): ?>
                                    <div class="pb-3" style="border-bottom: 1px solid var(--nos-divider);">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="badge badge-primary"><?= html_escape($tindakanLabel[$tl->jenis_tindakan] ?? $tl->jenis_tindakan) ?></span>
                                            <small class="text-muted nos-tabular"><?= html_escape($tl->tanggal) ?></small>
                                        </div>
                                        <div class="small" style="line-height: 1.55;"><?= nl2br(html_escape($tl->ringkasan)) ?></div>
                                        <?php if (!empty($tl->jadwal_pertemuan)): ?>
                                            <div class="small text-info mt-1 font-weight-bold">
                                                <i class="far fa-clock mr-1"></i>Jadwal: <?= html_escape($tl->jadwal_pertemuan) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($disiplin['catatan_wali'])): ?>
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                                <?= nos_icon('message', 17) ?>
                                <span>Catatan Wali Kelas</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php foreach ($disiplin['catatan_wali'] as $cw): ?>
                                <div class="pb-2 mb-2" style="border-bottom: 1px solid var(--nos-divider);">
                                    <div class="small"><?= nl2br(html_escape($cw->text ?? '')) ?></div>
                                    <small class="text-muted"><?= html_escape($cw->tgl ?? '') ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>
