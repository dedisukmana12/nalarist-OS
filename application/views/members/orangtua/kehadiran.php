<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<main class="nos-parent-body">
    <div class="container">
        <?php if (empty($active_child)): ?>
            <div class="card"><div class="card-body text-center py-5"><h4>Belum Ada Data Anak Tertaut</h4></div></div>
        <?php else: ?>
            <?php if ($this->session->flashdata('parent_flash')): ?>
                <div class="alert alert-success py-2 small"><?= html_escape($this->session->flashdata('parent_flash')) ?></div>
            <?php endif; ?>

            <!-- Today Live Status Banner -->
            <?php if (!empty($gate_today)): ?>
                <div class="card mb-3" style="border-left: 5px solid #0f766e;">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:0.75rem;">
                            <div>
                                <span class="badge badge-<?= html_escape($gate_today['badge_class']) ?> px-2 py-1 mb-1"><?= html_escape(strtoupper($gate_today['headline'])) ?></span>
                                <h5 class="font-weight-bold mb-1"><?= html_escape($active_child->nama) ?> (<?= html_escape($active_child->nama_kelas ?: '-') ?>)</h5>
                                <div class="text-muted small"><?= html_escape($gate_today['subtext']) ?></div>
                            </div>
                            <div class="text-right small">
                                <div>Jam Masuk: <strong><?= !empty($gate_today['masuk']) && substr($gate_today['masuk']->waktu, 11, 5) !== '00:00' ? date('H:i', strtotime($gate_today['masuk']->waktu)) . ' WIB' : '-' ?></strong></div>
                                <div>Izin Pulang Cepat: <strong><?= !empty($gate_today['izin_pulang']) ? date('H:i', strtotime($gate_today['izin_pulang']->waktu)) . ' WIB' : '-' ?></strong></div>
                                <div>Jam Pulang Sore: <strong><?= !empty($gate_today['pulang']) ? date('H:i', strtotime($gate_today['pulang']->waktu)) . ' WIB' : '-' ?></strong></div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Monthly Summary KPIs -->
            <?php if (!empty($gate_month)): ?>
                <div class="nos-kpi-grid mb-3">
                    <div class="nos-kpi-card"><div class="nos-kpi-value text-success"><?= (int)$gate_month['tepat_waktu'] ?></div><div class="nos-kpi-label">Hadir Tepat Waktu (Bulan Ini)</div></div>
                    <div class="nos-kpi-card"><div class="nos-kpi-value text-warning"><?= (int)$gate_month['terlambat'] ?></div><div class="nos-kpi-label">Terlambat</div></div>
                    <div class="nos-kpi-card"><div class="nos-kpi-value text-info"><?= (int)$gate_month['izin_sakit'] ?></div><div class="nos-kpi-label">Sakit / Izin</div></div>
                    <div class="nos-kpi-card"><div class="nos-kpi-value text-danger"><?= (int)$gate_month['tanpa_keterangan'] ?></div><div class="nos-kpi-label">Tanpa Keterangan</div></div>
                </div>
            <?php endif; ?>

            <div class="row">
                <!-- Left Column:Gate History -->
                <div class="col-lg-7 mb-3">
                    <div class="card">
                        <div class="card-header"><strong><i class="fas fa-history mr-1"></i> Riwayat Presensi Gerbang (60 Log Terakhir)</strong></div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead><tr><th>Tanggal</th><th>Jam</th><th>Jenis</th><th>Status &amp; Keterangan</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($gate_history as $h):
                                        $b = $h->status === 'tepat_waktu' ? 'badge-success' : ($h->status === 'terlambat' ? 'badge-warning' : ($h->status === 'tanpa_keterangan' ? 'badge-danger' : 'badge-info'));
                                        ?>
                                        <tr>
                                            <td class="small font-weight-bold"><?= html_escape($h->tanggal) ?></td>
                                            <td class="small"><?= substr($h->waktu, 11, 5) !== '00:00' ? date('H:i', strtotime($h->waktu)) . ' WIB' : '-' ?></td>
                                            <td class="small"><?= html_escape(strtoupper(str_replace('_', ' ', $h->jenis))) ?></td>
                                            <td class="small">
                                                <span class="badge <?= $b ?>"><?= html_escape(strtoupper(str_replace('_', ' ', $h->status))) ?></span>
                                                <?php if ((int)$h->menit_telat > 0): ?><span class="text-danger ml-1">(+<?= (int)$h->menit_telat ?> mnt)</span><?php endif; ?>
                                                <?php if (!empty($h->alasan)): ?><div class="text-muted"><?= html_escape($h->alasan) ?></div><?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($gate_history)): ?><tr><td colspan="4" class="text-center text-muted py-4 small">Belum ada riwayat presensi gerbang.</td></tr><?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Form Ajukan Izin/Sakit + Status Pengajuan -->
                <div class="col-lg-5 mb-3" id="form-izin">
                    <div class="card mb-3">
                        <div class="card-header"><strong><i class="fas fa-paper-plane mr-1"></i> Ajukan Izin / Sakit Ananda</strong></div>
                        <form method="post" action="<?= base_url('orangtua/ajukan_izin') ?>" enctype="multipart/form-data" class="card-body">
                            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                            <div class="form-row">
                                <div class="col-6 form-group"><label class="small font-weight-bold">Mulai Tanggal</label><input type="date" name="tanggal_mulai" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                                <div class="col-6 form-group"><label class="small font-weight-bold">Sampai Tanggal</label><input type="date" name="tanggal_selesai" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold">Kategori Izin</label>
                                <select name="jenis_izin" class="form-control form-control-sm">
                                    <option value="sakit">Sakit</option>
                                    <option value="izin_keluarga">Izin Keperluan Keluarga</option>
                                    <option value="dispensasi">Dispensasi Kegiatan</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold">Keterangan / Alasan *</label>
                                <textarea name="keterangan" class="form-control form-control-sm" rows="2" required placeholder="Tuliskan alasan singkat izin/sakit ananda..."></textarea>
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold">Foto Surat Dokter / Keterangan (Opsional, Maks 3MB)</label>
                                <input type="file" name="lampiran_foto" class="form-control-file small" accept=".jpg,.jpeg,.png,.webp,.pdf">
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary btn-block"><i class="fas fa-check mr-1"></i> Kirim Pengajuan Izin</button>
                        </form>
                    </div>

                    <div class="card">
                        <div class="card-header"><strong>Status Pengajuan Izin Ananda</strong></div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead><tr><th>Tanggal</th><th>Jenis</th><th>Status</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($izin_list as $z):
                                        $b = $z->status_persetujuan === 'disetujui' ? 'badge-success' : ($z->status_persetujuan === 'ditolak' ? 'badge-danger' : 'badge-warning');
                                        ?>
                                        <tr>
                                            <td class="small"><?= html_escape($z->tanggal_mulai) ?></td>
                                            <td class="small"><?= html_escape(strtoupper($z->jenis_izin)) ?></td>
                                            <td><span class="badge <?= $b ?>"><?= html_escape(strtoupper($z->status_persetujuan)) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($izin_list)): ?><tr><td colspan="3" class="text-center text-muted py-3 small">Belum ada pengajuan izin.</td></tr><?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>
