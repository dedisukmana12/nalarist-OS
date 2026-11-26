<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-chart-bar text-primary mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a target="_blank" href="<?= base_url('presensi/cetak_rekap?jenis=siswa&bulan=' . urlencode($ym) . '&kelas=' . (int)$filter_kelas) ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-print mr-1"></i> Cetak Rekap Siswa (A4)</a>
                    <a target="_blank" href="<?= base_url('presensi/cetak_rekap?jenis=guru&bulan=' . urlencode($ym)) ?>" class="btn btn-sm btn-primary"><i class="fas fa-print mr-1"></i> Cetak Rekap Ketertiban Guru (PKKM)</a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
                    <ul class="nav nav-pills nav-sm">
                        <li class="nav-item mr-1"><a class="nav-link py-1 px-3 small <?= $tab === 'siswa' ? 'active' : '' ?>" href="<?= base_url('presensi/rekap?tab=siswa&bulan=' . urlencode($ym) . '&kelas=' . (int)$filter_kelas) ?>">1. Rekap Bulanan Siswa</a></li>
                        <li class="nav-item mr-1"><a class="nav-link py-1 px-3 small <?= $tab === 'sore' ? 'active' : '' ?>" href="<?= base_url('presensi/rekap?tab=sore&tanggal=' . urlencode($tanggal) . '&kelas=' . (int)$filter_kelas) ?>">2. Rekonsiliasi Sore (Lapis 2)</a></li>
                        <li class="nav-item"><a class="nav-link py-1 px-3 small <?= $tab === 'guru' ? 'active' : '' ?>" href="<?= base_url('presensi/rekap?tab=guru&bulan=' . urlencode($ym)) ?>">3. Ketertiban Mengajar Guru (PKKM)</a></li>
                    </ul>

                    <form method="get" action="<?= base_url('presensi/rekap') ?>" class="form-inline" style="gap: 0.45rem;">
                        <input type="hidden" name="tab" value="<?= html_escape($tab) ?>">
                        <?php if ($tab === 'sore'): ?>
                            <input type="date" name="tanggal" value="<?= html_escape($tanggal) ?>" class="form-control form-control-sm" onchange="this.form.submit()">
                        <?php else: ?>
                            <input type="month" name="bulan" value="<?= html_escape($ym) ?>" class="form-control form-control-sm" onchange="this.form.submit()">
                        <?php endif; ?>
                        <?php if ($tab !== 'guru'): ?>
                            <select name="kelas" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="">Semua Kelas</option>
                                <?php foreach ($kelas_list as $k): ?>
                                    <option value="<?= (int)$k->id_kelas ?>" <?= (int)$filter_kelas === (int)$k->id_kelas ? 'selected' : '' ?>><?= html_escape($k->nama_kelas) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </form>
                </div>

                <div class="card-body p-0">
                    <?php if ($tab === 'siswa'): ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover table-striped mb-0 align-middle">
                                <thead>
                                <tr>
                                    <th>Nama Siswa</th><th>Kelas</th><th class="text-center">Tepat Waktu</th><th class="text-center">Terlambat (Menit)</th>
                                    <th class="text-center">Sakit / Izin</th><th class="text-center">Pulang Cepat</th><th class="text-center text-danger">Kabur KBM (Lapis 1)</th><th class="text-center">Tanpa Ket. (Alfa)</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($rekap_siswa as $s): ?>
                                    <tr>
                                        <td><div class="font-weight-bold small"><?= html_escape($s->nama) ?></div><div class="text-muted" style="font-size:0.72rem;">NIS <?= html_escape($s->nis) ?></div></td>
                                        <td class="small"><?= html_escape($s->nama_kelas ?: '-') ?></td>
                                        <td class="text-center font-weight-bold text-success"><?= (int)$s->rekap_tepat ?></td>
                                        <td class="text-center"><?= (int)$s->rekap_telat ?> <small class="text-muted">(<?= (int)$s->rekap_menit_telat ?>m)</small></td>
                                        <td class="text-center"><?= (int)$s->rekap_izin ?></td>
                                        <td class="text-center"><?= (int)$s->rekap_pulang_cepat ?></td>
                                        <td class="text-center font-weight-bold <?= (int)$s->rekap_bolos_kbm > 0 ? 'text-danger' : 'text-muted' ?>"><?= (int)$s->rekap_bolos_kbm ?></td>
                                        <td class="text-center <?= (int)$s->rekap_alfa > 0 ? 'text-danger font-weight-bold' : '' ?>"><?= (int)$s->rekap_alfa ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($tab === 'sore'): ?>
                        <div class="p-3 bg-light border-bottom small">
                            <strong>Lapis 2 (Cross-Check Sore):</strong> Daftar siswa yang pada tanggal <strong><?= html_escape($tanggal) ?></strong> tercatat <strong>Scan Masuk Pagi</strong> dan <strong>Tidak Punya Izin Pulang Cepat</strong>, namun belum melakukan <strong>Scan Pulang Sore</strong>.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0 align-middle">
                                <thead><tr><th>Nama Siswa</th><th>Kelas</th><th>Jam Scan Masuk Pagi</th><th>Status Pagi</th><th>Indikasi Rekonsiliasi Sore</th></tr></thead>
                                <tbody>
                                <?php foreach ($lapis2_sore as $r): ?>
                                    <tr>
                                        <td><div class="font-weight-bold small"><?= html_escape($r->nama) ?></div><small class="text-muted">NIS <?= html_escape($r->nis) ?></small></td>
                                        <td class="small"><?= html_escape($r->nama_kelas ?: '-') ?></td>
                                        <td class="small font-weight-bold"><?= date('H:i', strtotime($r->waktu_masuk)) ?> WIB</td>
                                        <td><span class="badge badge-<?= $r->status_masuk === 'tepat_waktu' ? 'success' : 'warning' ?>"><?= html_escape(strtoupper($r->status_masuk)) ?></span></td>
                                        <td><span class="badge badge-warning">BELUM SCAN PULANG / CEK KEBERADAAN</span></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($lapis2_sore)): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4 small">Tidak ada selisih Scan Masuk vs Scan Pulang pada tanggal ini.</td></tr>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover table-striped mb-0 align-middle">
                                <thead>
                                <tr>
                                    <th>Nama Guru</th><th class="text-center">Total Sesi Check-In</th><th class="text-center">Tepat Waktu</th>
                                    <th class="text-center">Terlambat Masuk</th><th class="text-center">Rata-rata Telat</th>
                                    <th class="text-center">Validasi Double-Lock</th><th class="text-center">Tugas / Izin</th><th class="text-center">% Ketertiban</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($rekap_guru as $g): ?>
                                    <tr>
                                        <td class="font-weight-bold small"><?= html_escape($g->nama_guru) ?></td>
                                        <td class="text-center font-weight-bold"><?= (int)$g->total_sesi ?></td>
                                        <td class="text-center text-success font-weight-bold"><?= (int)$g->hadir_tepat ?></td>
                                        <td class="text-center text-warning font-weight-bold"><?= (int)$g->hadir_telat ?></td>
                                        <td class="text-center small"><?= $g->rata_menit_telat ?> mnt</td>
                                        <td class="text-center"><span class="badge badge-info"><?= (int)$g->double_lock_count ?> sesi</span></td>
                                        <td class="text-center"><?= (int)$g->izin_tugas ?></td>
                                        <td class="text-center font-weight-bold"><?= $g->persen_ketertiban ?>%</td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>
