<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<main class="nos-parent-body">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.5rem;">
            <div>
                <h2 class="font-weight-bold mb-0" style="font-size: 1.2rem;">Akademik &amp; Kehadiran</h2>
                <p class="text-muted small mb-0">
                    <?= !empty($active_child) ? html_escape($active_child->nama . ' • ' . ($active_child->nama_kelas ?: '-')) : 'Belum ada data anak' ?>
                </p>
            </div>
            <ul class="nav nav-pills" id="parentAkademikTabs" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="pill" href="#tabTugas" role="tab">
                        Tugas (<?= count($tugas_list) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabMateri" role="tab">
                        Materi (<?= count($materi_list) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabKehadiran" role="tab">
                        Kehadiran (<?= count($attendance_logs) ?>)
                    </a>
                </li>
            </ul>
        </div>

        <div class="tab-content">
            <!-- Tab Tugas -->
            <div class="tab-pane fade show active" id="tabTugas" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                            <?= nos_icon('clipboard', 17) ?>
                            <span>Daftar Tugas Belajar</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($tugas_list)): ?>
                            <p class="text-muted text-center py-4 mb-0 small">Belum ada tugas yang dijadwalkan untuk kelas ananda.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Mata Pelajaran &amp; Judul Tugas</th>
                                        <th>Guru</th>
                                        <th>Status</th>
                                        <th class="text-right">Nilai</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($tugas_list as $t):
                                        $done = !empty($t->finish_time);
                                        $opened = !empty($t->log_time);
                                        ?>
                                        <tr>
                                            <td class="text-muted nos-tabular text-nowrap"><?= html_escape($t->jadwal_materi ?: '-') ?></td>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($t->judul_materi ?: $t->kode_materi ?: 'Tugas') ?></div>
                                                <small class="text-muted"><?= html_escape($t->nama_mapel ?: '-') ?></small>
                                                <?php if (!empty($t->catatan)): ?>
                                                    <div class="small text-info mt-1">Catatan guru: <?= html_escape($t->catatan) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small"><?= html_escape($t->nama_guru ?: '-') ?></td>
                                            <td>
                                                <?php if ($done): ?>
                                                    <span class="badge badge-success">Selesai</span>
                                                <?php elseif ($opened): ?>
                                                    <span class="badge badge-warning">Dibuka</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger">Belum</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right font-weight-bold nos-tabular">
                                                <?= ($t->nilai !== null && $t->nilai !== '') ? html_escape($t->nilai) : '-' ?>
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

            <!-- Tab Materi -->
            <div class="tab-pane fade" id="tabMateri" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                            <?= nos_icon('book-open', 17) ?>
                            <span>Daftar Materi Pelajaran</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($materi_list)): ?>
                            <p class="text-muted text-center py-4 mb-0 small">Belum ada materi yang dijadwalkan untuk kelas ananda.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Mata Pelajaran &amp; Materi</th>
                                        <th>Guru</th>
                                        <th>Status</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($materi_list as $m):
                                        $done = !empty($m->finish_time);
                                        $opened = !empty($m->log_time);
                                        ?>
                                        <tr>
                                            <td class="text-muted nos-tabular text-nowrap"><?= html_escape($m->jadwal_materi ?: '-') ?></td>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($m->judul_materi ?: $m->kode_materi ?: 'Materi') ?></div>
                                                <small class="text-muted"><?= html_escape($m->nama_mapel ?: '-') ?></small>
                                            </td>
                                            <td class="small"><?= html_escape($m->nama_guru ?: '-') ?></td>
                                            <td>
                                                <?php if ($done): ?>
                                                    <span class="badge badge-success">Selesai</span>
                                                <?php elseif ($opened): ?>
                                                    <span class="badge badge-info">Dibaca</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Belum Dibuka</span>
                                                <?php endif; ?>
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

            <!-- Tab Kehadiran -->
            <div class="tab-pane fade" id="tabKehadiran" role="tabpanel">
                <div class="card">
                    <div class="card-header">
                        <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                            <?= nos_icon('user-check', 17) ?>
                            <span>Riwayat Kehadiran &amp; Aktivitas Belajar</span>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($attendance_logs)): ?>
                            <p class="text-muted text-center py-4 mb-0 small">Belum ada log kehadiran belajar yang tercatat.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Waktu Masuk</th>
                                        <th>Mata Pelajaran</th>
                                        <th>Keterangan</th>
                                        <th>Selesai</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($attendance_logs as $log): ?>
                                        <tr>
                                            <td class="text-muted nos-tabular text-nowrap"><?= html_escape($log->log_time ?: '-') ?></td>
                                            <td class="font-weight-bold"><?= html_escape($log->nama_mapel ?: '-') ?></td>
                                            <td class="small"><?= html_escape($log->log_desc ?: 'Hadir mengikuti pembelajaran') ?></td>
                                            <td class="text-muted nos-tabular text-nowrap"><?= html_escape($log->finish_time ?: '-') ?></td>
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
    </div>
</main>
