<?php defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-file-medical text-primary mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalIzinManual"><i class="fas fa-plus mr-1"></i> Catat Izin / Sakit Manual</button>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if ($this->session->flashdata('presensi_flash')): ?>
                <div class="alert alert-success py-2 small"><?= html_escape($this->session->flashdata('presensi_flash')) ?></div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.5rem;">
                    <ul class="nav nav-pills nav-sm">
                        <?php foreach (['' => 'Semua', 'menunggu' => 'Menunggu Verifikasi', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'] as $k => $lbl): ?>
                            <li class="nav-item mr-1"><a class="nav-link py-1 px-3 small <?= $filter_status === $k ? 'active' : '' ?>" href="<?= base_url('presensi/izin_ortu' . ($k ? '?status=' . $k : '')) ?>"><?= $lbl ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                    <form method="get" action="<?= base_url('presensi/izin_ortu') ?>" class="form-inline">
                        <input type="hidden" name="status" value="<?= html_escape($filter_status) ?>">
                        <select name="kelas" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="">Semua Kelas</option>
                            <?php foreach ($kelas_list as $k): ?>
                                <option value="<?= (int)$k->id_kelas ?>" <?= (int)$filter_kelas === (int)$k->id_kelas ? 'selected' : '' ?>><?= html_escape($k->nama_kelas) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0 align-middle">
                            <thead><tr><th>Tanggal Izin</th><th>Nama Siswa &amp; Kelas</th><th>Jenis</th><th>Keterangan &amp; Lampiran</th><th>Status</th><th class="text-center" style="width:170px;">Verifikasi</th></tr></thead>
                            <tbody>
                            <?php foreach ($izin_list as $z):
                                $b = $z->status_persetujuan === 'disetujui' ? 'badge-success' : ($z->status_persetujuan === 'ditolak' ? 'badge-danger' : 'badge-warning');
                                ?>
                                <tr>
                                    <td class="small font-weight-bold"><?= html_escape($z->tanggal_mulai) ?><?= $z->tanggal_selesai !== $z->tanggal_mulai ? ' s/d ' . html_escape($z->tanggal_selesai) : '' ?></td>
                                    <td><div class="font-weight-bold small"><?= html_escape($z->nama) ?></div><div class="text-muted small"><?= html_escape($z->nama_kelas ?: '-') ?> &bull; NIS <?= html_escape($z->nis) ?></div></td>
                                    <td><span class="badge badge-info"><?= html_escape(strtoupper($z->jenis_izin)) ?></span></td>
                                    <td class="small">
                                        <?= html_escape($z->keterangan ?: '-') ?>
                                        <?php if (!empty($z->lampiran_foto)): ?>
                                            <div><a href="<?= base_url($z->lampiran_foto) ?>" target="_blank" class="text-primary font-weight-bold"><i class="fas fa-paperclip"></i> Lihat Surat/Lampiran</a></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= $b ?>"><?= html_escape(strtoupper($z->status_persetujuan)) ?></span></td>
                                    <td class="text-center">
                                        <?php if ($z->status_persetujuan === 'menunggu'): ?>
                                            <form method="post" action="<?= base_url('presensi/review_izin_ortu') ?>" class="d-inline">
                                                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                                <input type="hidden" name="id" value="<?= (int)$z->id ?>">
                                                <input type="hidden" name="keputusan" value="disetujui">
                                                <button type="submit" class="btn btn-xs btn-success"><i class="fas fa-check"></i> Setujui</button>
                                            </form>
                                            <form method="post" action="<?= base_url('presensi/review_izin_ortu') ?>" class="d-inline">
                                                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                                <input type="hidden" name="id" value="<?= (int)$z->id ?>">
                                                <input type="hidden" name="keputusan" value="ditolak">
                                                <button type="submit" class="btn btn-xs btn-danger"><i class="fas fa-times"></i> Tolak</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="small text-muted">Selesai</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($izin_list)): ?><tr><td colspan="6" class="text-center text-muted py-4 small">Belum ada pengajuan izin/sakit.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Catat Izin Manual -->
<div class="modal fade" id="modalIzinManual" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form method="post" action="<?= base_url('presensi/store_izin_manual') ?>" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header"><h5 class="modal-title font-weight-bold">Catat Izin / Sakit Siswa Manual</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Pilih Siswa *</label>
                    <select name="id_siswa" class="form-control form-control-sm" required>
                        <option value="">-- Pilih Siswa --</option>
                        <?php foreach ($students as $s): ?>
                            <option value="<?= (int)$s->id_siswa ?>"><?= html_escape($s->nama_kelas ?: '-') ?> — <?= html_escape($s->nama) ?> (<?= html_escape($s->nis) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="col-6 form-group"><label class="small font-weight-bold">Dari Tanggal</label><input type="date" name="tanggal_mulai" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                    <div class="col-6 form-group"><label class="small font-weight-bold">Sampai Tanggal</label><input type="date" name="tanggal_selesai" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required></div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Jenis Izin</label>
                    <select name="jenis_izin" class="form-control form-control-sm">
                        <option value="sakit">Sakit</option>
                        <option value="izin_keluarga">Izin Keperluan Keluarga</option>
                        <option value="dispensasi">Dispensasi Lomba / Tugas</option>
                    </select>
                </div>
                <div class="form-group mb-0"><label class="small font-weight-bold">Keterangan</label><textarea name="keterangan" class="form-control form-control-sm" rows="2" required placeholder="Mis. Surat dokter / telepon orang tua ke Wali Kelas"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-sm btn-primary">Simpan &amp; Sinkron Gerbang</button></div>
        </form>
    </div>
</div>
