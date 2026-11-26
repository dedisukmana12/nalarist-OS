<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$parentName = !empty($user->first_name) ? trim($user->first_name . ' ' . ($user->last_name ?? '')) : ($user->username ?? 'Orang Tua');
$childFoto  = (!empty($active_child) && !empty($active_child->foto)) ? base_url($active_child->foto) : base_url('assets/img/siswa.png');
?>
<main class="nos-parent-body">
    <div class="container">
        <?php if (empty($active_child)): ?>
            <div class="card">
                <div class="card-body text-center py-5">
                    <div class="mb-3 text-muted"><?= nos_icon('users', 42) ?></div>
                    <h4 class="font-weight-bold">Belum Ada Data Anak Tertaut</h4>
                    <p class="text-muted mb-0">Akun Anda belum terhubung dengan data siswa. Silakan hubungi Tata Usaha / Administrator sekolah.</p>
                </div>
            </div>
        <?php else: ?>
            <!-- Executive Parent Welcome Banner -->
            <div class="nos-welcome-banner mb-3">
                <div class="d-flex align-items-center" style="gap: 0.9rem;">
                    <img src="<?= $childFoto ?>" alt="<?= html_escape($active_child->nama) ?>"
                         onerror="this.src='<?= base_url('assets/img/siswa.png') ?>'"
                         style="width: 54px; height: 54px; border-radius: 14px; object-fit: cover; border: 2px solid rgba(255,255,255,0.45); background: #fff;">
                    <div>
                        <div style="font-size: 0.76rem; opacity: 0.88;">Halo, <?= html_escape($parentName) ?> &bull; Memantau Ananda</div>
                        <h1 class="nos-welcome-title mb-0" style="font-size: 1.28rem;"><?= html_escape($active_child->nama) ?></h1>
                        <p class="nos-welcome-sub mb-0">
                            <?= html_escape($active_child->nama_kelas ?: 'Kelas belum diatur') ?>
                            &bull; NIS <?= html_escape($active_child->nis ?: '-') ?>
                            &bull; TP <?= html_escape($tp_active->tahun ?? '-') ?> (<?= html_escape($smt_active->nama_smt ?? '-') ?>)
                        </p>
                    </div>
                </div>
                <?php if (count($children) > 1): ?>
                    <div class="nos-welcome-actions">
                        <span class="badge badge-light px-3 py-2" style="font-size: 0.76rem;">
                            <?= count($children) ?> Anak Terhubung
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (!empty($gate_today)): ?>
                <!-- Live Gate Attendance Card (Fase 2) -->
                <div class="card mb-3" style="border-left: 5px solid #0f766e;">
                    <div class="card-body py-3">
                        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                            <div>
                                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                                    <span class="badge badge-<?= html_escape($gate_today['badge_class']) ?> px-2 py-1"><?= html_escape(strtoupper($gate_today['headline'])) ?></span>
                                    <small class="text-muted"><i class="far fa-calendar-alt mr-1"></i>Presensi Gerbang Hari Ini (<?= html_escape($gate_today['tanggal']) ?>)</small>
                                </div>
                                <div class="font-weight-bold mt-1" style="font-size: 0.98rem;"><?= html_escape($gate_today['subtext']) ?></div>
                                <div class="small text-muted mt-1">
                                    Jam Masuk: <strong><?= !empty($gate_today['masuk']) && substr($gate_today['masuk']->waktu, 11, 5) !== '00:00' ? date('H:i', strtotime($gate_today['masuk']->waktu)) . ' WIB' : '-' ?></strong>
                                    &bull; Jam Pulang: <strong><?= !empty($gate_today['pulang']) ? date('H:i', strtotime($gate_today['pulang']->waktu)) . ' WIB' : (!empty($gate_today['izin_pulang']) ? date('H:i', strtotime($gate_today['izin_pulang']->waktu)) . ' WIB (Izin)' : '-') ?></strong>
                                    <?php if (!empty($gate_month)): ?>
                                        &bull; Bulan Ini: <span class="text-success font-weight-bold"><?= (int)$gate_month['tepat_waktu'] ?> Tepat</span> / <span class="text-warning font-weight-bold"><?= (int)$gate_month['terlambat'] ?> Telat</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="d-flex" style="gap: 0.45rem;">
                                <a href="<?= base_url('orangtua/kehadiran') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-history mr-1"></i> Riwayat</a>
                                <a href="<?= base_url('orangtua/kehadiran#form-izin') ?>" class="btn btn-sm btn-primary"><i class="fas fa-paper-plane mr-1"></i> Ajukan Izin/Sakit</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Bento KPI Grid -->
            <div class="nos-kpi-grid mb-3">
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top">
                        <span class="nos-kpi-icon tone-emerald"><?= nos_icon('user-check', 19) ?></span>
                    </div>
                    <div>
                        <div class="nos-kpi-value"><?= (int)$stats['kehadiran_log'] ?></div>
                        <div class="nos-kpi-label">Log Kehadiran &amp; Materi</div>
                    </div>
                </div>

                <div class="nos-kpi-card">
                    <div class="nos-kpi-top">
                        <span class="nos-kpi-icon tone-blue"><?= nos_icon('clipboard', 19) ?></span>
                    </div>
                    <div>
                        <div class="nos-kpi-value"><?= (int)$stats['tugas_selesai'] ?></div>
                        <div class="nos-kpi-label">Materi / Tugas Selesai</div>
                    </div>
                </div>

                <div class="nos-kpi-card">
                    <div class="nos-kpi-top">
                        <span class="nos-kpi-icon tone-gold"><?= nos_icon('graduation', 19) ?></span>
                    </div>
                    <div>
                        <div class="nos-kpi-value"><?= $stats['rata_nilai_cbt'] !== null ? $stats['rata_nilai_cbt'] : '-' ?></div>
                        <div class="nos-kpi-label">Rata-rata CBT (<?= (int)$stats['ujian_selesai'] ?> ujian)</div>
                    </div>
                </div>

                <div class="nos-kpi-card">
                    <div class="nos-kpi-top">
                        <span class="nos-kpi-icon tone-purple"><?= nos_icon('message', 19) ?></span>
                    </div>
                    <div>
                        <div class="nos-kpi-value"><?= (int)$stats['catatan_count'] ?></div>
                        <div class="nos-kpi-label">Catatan Wali &amp; Guru</div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Left Column: Recent CBT Results + Announcements -->
                <div class="col-12 col-lg-7">
                    <div class="card mb-3">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                                <?= nos_icon('award', 17) ?>
                                <span>Hasil Ujian CBT Terbaru</span>
                            </div>
                            <a href="<?= base_url('orangtua/ujian') ?>" class="btn btn-xs btn-default">Lihat Semua</a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recent_cbt)): ?>
                                <p class="text-muted text-center py-4 mb-0 small">Belum ada hasil ujian CBT yang tercatat.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead>
                                        <tr>
                                            <th>Mata Pelajaran</th>
                                            <th>Jenis</th>
                                            <th class="text-right">Nilai</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($recent_cbt as $row):
                                            $total = round(
                                                (float)($row->pg_nilai ?? 0) +
                                                (float)($row->kompleks_nilai ?? 0) +
                                                (float)($row->jodohkan_nilai ?? 0) +
                                                (float)($row->isian_nilai ?? 0) +
                                                (float)($row->essai_nilai ?? 0),
                                                1
                                            );
                                            ?>
                                            <tr>
                                                <td class="font-weight-bold"><?= html_escape($row->nama_mapel ?: 'Ujian') ?></td>
                                                <td><span class="badge badge-primary"><?= html_escape($row->nama_jenis ?: 'CBT') ?></span></td>
                                                <td class="text-right font-weight-bold nos-tabular"><?= $total ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div class="card-title d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('megaphone', 17) ?>
                                <span>Pengumuman Sekolah Terbaru</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <?php if (empty($announcements)): ?>
                                <p class="text-muted text-center py-3 mb-0 small">Belum ada pengumuman sekolah.</p>
                            <?php else: ?>
                                <div class="d-flex flex-column" style="gap: 0.85rem;">
                                    <?php foreach ($announcements as $ann): ?>
                                        <div class="pb-3" style="border-bottom: 1px solid var(--nos-divider);">
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="font-weight-bold" style="font-size: 0.85rem;">
                                                    <?= html_escape(trim(($ann->first_name ?? '') . ' ' . ($ann->last_name ?? '')) ?: 'Sekolah') ?>
                                                </span>
                                                <small class="text-muted"><?= html_escape($ann->tanggal ?? '') ?></small>
                                            </div>
                                            <div class="text-muted small" style="line-height: 1.55;">
                                                <?= nl2br(html_escape(strip_tags((string)$ann->text))) ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Today's Schedule + Roadmap Info -->
                <div class="col-12 col-lg-5">
                    <div class="card mb-3">
                        <div class="card-header">
                            <div class="card-title d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('calendar', 17) ?>
                                <span>Jadwal Pelajaran Hari Ini</span>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($today_schedule)): ?>
                                <p class="text-muted text-center py-4 mb-0 small">Tidak ada jadwal pelajaran untuk hari ini.</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                        <tr>
                                            <th style="width: 72px;">Jam Ke</th>
                                            <th>Mata Pelajaran</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($today_schedule as $j): ?>
                                            <tr>
                                                <td class="text-muted nos-tabular">Jam <?= (int)$j->jam_ke ?></td>
                                                <td class="font-weight-bold"><?= html_escape($j->nama_mapel ?: ($j->kode ?: '-')) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-2" style="gap: 0.5rem;">
                                <span class="nos-kpi-icon tone-emerald" style="width: 34px; height: 34px;"><?= nos_icon('sparkles', 16) ?></span>
                                <div>
                                    <div class="font-weight-bold" style="font-size: 0.9rem;">Layanan Orang Tua NOS</div>
                                    <div class="text-muted" style="font-size: 0.76rem;">Modul lanjutan sedang disiapkan bertahap</div>
                                </div>
                            </div>
                            <ul class="small text-muted pl-3 mb-0" style="line-height: 1.7;">
                                <li><strong>Tahap 2:</strong> Detail Materi, Tugas, &amp; Riwayat Nilai Lengkap</li>
                                <li><strong>Tahap 3:</strong> Pantauan Poin Kedisiplinan &amp; Pembinaan BK</li>
                                <li><strong>Tahap 4:</strong> NOS Care AI CS &amp; Chat Resmi ke Sekolah</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>
