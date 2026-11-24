<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<main class="nos-parent-body">
    <div class="container">
        <div class="mb-3">
            <h2 class="font-weight-bold mb-0" style="font-size: 1.2rem;">Ujian CBT &amp; Rekap Nilai</h2>
            <p class="text-muted small mb-0">
                <?= !empty($active_child) ? html_escape($active_child->nama . ' • ' . ($active_child->nama_kelas ?: '-')) : 'Belum ada data anak' ?>
            </p>
        </div>

        <div class="row">
            <!-- Jadwal Ujian Aktif -->
            <div class="col-12 col-lg-5 mb-3">
                <div class="card h-100">
                    <div class="card-header">
                        <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                            <?= nos_icon('calendar', 17) ?>
                            <span>Jadwal Ujian CBT</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($upcoming_exams)): ?>
                            <p class="text-muted text-center py-4 mb-0 small">Belum ada jadwal ujian CBT aktif untuk kelas ananda.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Mata Pelajaran</th>
                                        <th>Tanggal</th>
                                        <th class="text-right">Durasi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($upcoming_exams as $ex): ?>
                                        <tr>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($ex->nama_mapel ?: $ex->bank_kode ?: 'Ujian') ?></div>
                                                <span class="badge badge-primary"><?= html_escape($ex->nama_jenis ?: 'CBT') ?></span>
                                            </td>
                                            <td class="text-muted nos-tabular small">
                                                <?= html_escape($ex->tgl_mulai ?: '-') ?>
                                                <?php if (!empty($ex->tgl_selesai) && $ex->tgl_selesai !== $ex->tgl_mulai): ?>
                                                    <br><span class="text-muted">s.d. <?= html_escape($ex->tgl_selesai) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right nos-tabular small"><?= (int)$ex->durasi_ujian ?> mnt</td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Riwayat Hasil CBT -->
            <div class="col-12 col-lg-7 mb-3">
                <div class="card h-100">
                    <div class="card-header">
                        <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                            <?= nos_icon('award', 17) ?>
                            <span>Riwayat Hasil Ujian CBT</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($cbt_results)): ?>
                            <p class="text-muted text-center py-4 mb-0 small">Belum ada hasil ujian CBT yang tercatat.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Mata Pelajaran</th>
                                        <th>Jenis</th>
                                        <th>Tanggal</th>
                                        <th class="text-right">Total Nilai</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($cbt_results as $row):
                                        $total = round(
                                            (float)($row->pg_nilai ?? 0) +
                                            (float)($row->kompleks_nilai ?? 0) +
                                            (float)($row->jodohkan_nilai ?? 0) +
                                            (float)($row->isian_nilai ?? 0) +
                                            (float)($row->essai_nilai ?? 0),
                                            1
                                        );
                                        $showScore = ((string)($row->hasil_tampil ?? '1') !== '0');
                                        ?>
                                        <tr>
                                            <td class="font-weight-bold"><?= html_escape($row->nama_mapel ?: 'Ujian') ?></td>
                                            <td><span class="badge badge-primary"><?= html_escape($row->nama_jenis ?: 'CBT') ?></span></td>
                                            <td class="text-muted nos-tabular small"><?= html_escape($row->tgl_mulai ?: '-') ?></td>
                                            <td class="text-right font-weight-bold nos-tabular">
                                                <?= $showScore ? $total : '<span class="badge badge-warning">Menunggu Rilis</span>' ?>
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
        </div>

        <!-- Rekap Nilai Rapor (PTS & Nilai Akhir) -->
        <?php if (!empty($rapor_scores['pts']) || !empty($rapor_scores['akhir'])): ?>
            <div class="row">
                <?php if (!empty($rapor_scores['pts'])): ?>
                    <div class="col-12 col-md-6 mb-3">
                        <div class="card">
                            <div class="card-header">
                                <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                                    <?= nos_icon('file-text', 17) ?>
                                    <span>Nilai Rapor PTS</span>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                        <tr>
                                            <th>Mata Pelajaran</th>
                                            <th class="text-right">Nilai</th>
                                            <th class="text-center">Predikat</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($rapor_scores['pts'] as $rp): ?>
                                            <tr>
                                                <td class="font-weight-bold"><?= html_escape($rp->nama_mapel ?: '-') ?></td>
                                                <td class="text-right nos-tabular font-weight-bold"><?= html_escape($rp->nilai) ?></td>
                                                <td class="text-center"><span class="badge badge-success"><?= html_escape($rp->predikat ?: '-') ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($rapor_scores['akhir'])): ?>
                    <div class="col-12 col-md-6 mb-3">
                        <div class="card">
                            <div class="card-header">
                                <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                                    <?= nos_icon('book', 17) ?>
                                    <span>Nilai Rapor Akhir Semester</span>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                        <tr>
                                            <th>Mata Pelajaran</th>
                                            <th class="text-right">Nilai Akhir</th>
                                            <th class="text-center">Predikat</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($rapor_scores['akhir'] as $ra): ?>
                                            <tr>
                                                <td class="font-weight-bold"><?= html_escape($ra->nama_mapel ?: '-') ?></td>
                                                <td class="text-right nos-tabular font-weight-bold"><?= html_escape($ra->akhir !== null && $ra->akhir !== '' ? $ra->akhir : $ra->nilai) ?></td>
                                                <td class="text-center"><span class="badge badge-primary"><?= html_escape($ra->predikat ?: '-') ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</main>
