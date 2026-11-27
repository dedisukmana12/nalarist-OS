<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-hand-holding-heart text-primary mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('bukuinduk') ?>" class="btn btn-sm btn-outline-secondary">Buku Induk</a>
                    <a href="<?= base_url('dataalumni') ?>" class="btn btn-sm btn-outline-success">Data Alumni</a>
                    <?php if ($can_manage): ?>
                        <button type="button" class="btn btn-sm btn-primary" onclick="openLayananModal()">
                            <i class="fas fa-plus mr-1"></i> Catat Layanan / Mutasi
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- 4 KPI Cards -->
            <div class="row">
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-primary"><i class="fas fa-id-card"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">PIP &amp; Beasiswa</span>
                            <span class="info-box-number"><?= $can_sensitive ? (int)$global_stats['pip_total'] . ' Penerima' : 'Terproteksi' ?></span>
                            <small class="text-muted">Pendis 60/2025</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-danger"><i class="fas fa-medkit"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Log Layanan UKS</span>
                            <span class="info-box-number"><?= (int)$global_stats['uks_total'] ?> Kunjungan</span>
                            <small class="text-muted">Kesehatan &amp; Puskesmas</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-warning"><i class="fas fa-exchange-alt"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Buku Mutasi Siswa</span>
                            <span class="info-box-number"><?= (int)$global_stats['mutasi_total'] ?> Mutasi</span>
                            <small class="text-muted">Masuk &amp; Keluar</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-graduation-cap"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Alumni Terdata</span>
                            <span class="info-box-number"><?= (int)$global_stats['alumni_total'] ?> Alumni</span>
                            <small class="text-success">Sinkron Buku Induk</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header p-2">
                    <ul class="nav nav-pills">
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'pip' ? 'active' : '' ?>" href="<?= base_url('kesiswaan/layanan?tab=pip') ?>"><i class="fas fa-lock mr-1"></i> PIP Madrasah &amp; Beasiswa</a></li>
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'uks' ? 'active' : '' ?>" href="<?= base_url('kesiswaan/layanan?tab=uks') ?>"><i class="fas fa-medkit mr-1"></i> Log Layanan UKS</a></li>
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'mutasi' ? 'active' : '' ?>" href="<?= base_url('kesiswaan/layanan?tab=mutasi') ?>"><i class="fas fa-exchange-alt mr-1"></i> Buku Mutasi Siswa (Masuk / Keluar)</a></li>
                    </ul>
                </div>
                <div class="card-body">
                    <?php if ($tab_aktif === 'pip'): ?>
                        <?php if (!$can_sensitive): ?>
                            <div class="text-center py-4">
                                <i class="fas fa-lock text-secondary mb-2" style="font-size:2rem;"></i>
                                <h6 class="font-weight-bold">Data PIP &amp; Beasiswa Terproteksi</h6>
                                <p class="small text-muted mb-0">Data ekonomi penerima PIP Madrasah (Pendis 60/2025) &amp; beasiswa hanya dapat dilihat oleh Pimpinan Madrasah, Wakil Kepala Kesiswaan, dan BK.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width:110px;">Tanggal &amp; Jenis</th>
                                            <th style="width:190px;">Nama Siswa &amp; NISN</th>
                                            <th>Program Bantuan &amp; Nomor SK</th>
                                            <th style="width:140px;">Nominal / Bentuk</th>
                                            <th style="width:140px;">Status Pencairan</th>
                                            <?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pip_list as $r): $jsonR = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                            <tr>
                                                <td class="small">
                                                    <span class="badge <?= $r->jenis_layanan === 'pip' ? 'badge-primary' : 'badge-success' ?> text-uppercase"><?= html_escape($r->jenis_layanan) ?></span>
                                                    <div class="text-muted mt-1"><?= date('d/m/Y', strtotime($r->tanggal)) ?></div>
                                                </td>
                                                <td class="small">
                                                    <a href="<?= base_url('profilsiswa/detail/' . (int)$r->id_siswa) ?>" class="font-weight-bold text-dark"><?= html_escape($r->nama_siswa) ?></a>
                                                    <div class="text-muted">NISN: <?= html_escape($r->nisn ?: '-') ?></div>
                                                </td>
                                                <td class="small">
                                                    <div class="font-weight-bold"><?= html_escape($r->judul_keterangan) ?></div>
                                                    <div class="text-muted">SK/Ref: <?= html_escape($r->nomor_surat ?: '-') ?></div>
                                                    <?php if (!empty($r->catatan)): ?><div class="text-muted"><em><?= html_escape($r->catatan) ?></em></div><?php endif; ?>
                                                </td>
                                                <td class="small font-weight-bold text-success"><?= html_escape($r->nominal_atau_tujuan ?: '-') ?></td>
                                                <td><span class="badge badge-info"><?= html_escape($r->tahap_atau_status ?: '-') ?></span></td>
                                                <?php if ($can_manage): ?>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openLayananModal(<?= $jsonR ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                        <button type="button" class="btn btn-xs btn-danger" onclick="deleteLayanan(<?= (int)$r->id ?>)"><i class="fas fa-trash"></i></button>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>

                    <?php elseif ($tab_aktif === 'uks'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:110px;">Tanggal</th>
                                        <th style="width:190px;">Nama Siswa</th>
                                        <th>Keluhan / Agenda Kesehatan</th>
                                        <th>Tindakan / Rujukan</th>
                                        <th>Status</th>
                                        <?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($uks_list as $r): $jsonR = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                        <tr>
                                            <td class="small font-weight-bold"><?= date('d/m/Y', strtotime($r->tanggal)) ?></td>
                                            <td class="small font-weight-bold"><?= html_escape($r->nama_siswa) ?></td>
                                            <td class="small"><?= html_escape($r->judul_keterangan) ?></td>
                                            <td class="small text-primary"><?= html_escape($r->nominal_atau_tujuan ?: '-') ?></td>
                                            <td><span class="badge badge-success"><?= html_escape($r->tahap_atau_status ?: 'Selesai') ?></span></td>
                                            <?php if ($can_manage): ?>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openLayananModal(<?= $jsonR ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                    <button type="button" class="btn btn-xs btn-danger" onclick="deleteLayanan(<?= (int)$r->id ?>)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:125px;">Jenis &amp; Tanggal</th>
                                        <th style="width:185px;">Nama Siswa &amp; NIS</th>
                                        <th>Keterangan &amp; Nomor Surat</th>
                                        <th>Madrasah Asal / Tujuan</th>
                                        <th class="text-center" style="width:115px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($mutasi_list as $r): $jsonR = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                        <tr>
                                            <td class="small">
                                                <span class="badge <?= $r->jenis_layanan === 'mutasi_masuk' ? 'badge-success' : 'badge-warning' ?>">
                                                    <?= $r->jenis_layanan === 'mutasi_masuk' ? 'MUTASI MASUK' : 'MUTASI KELUAR' ?>
                                                </span>
                                                <div class="text-muted mt-1"><?= date('d/m/Y', strtotime($r->tanggal)) ?></div>
                                            </td>
                                            <td class="small">
                                                <div class="font-weight-bold"><?= html_escape($r->nama_siswa) ?></div>
                                                <div class="text-muted">NIS: <?= html_escape($r->nis) ?></div>
                                            </td>
                                            <td class="small">
                                                <div class="font-weight-bold"><?= html_escape($r->judul_keterangan) ?></div>
                                                <div class="text-muted">No. Surat: <strong><?= html_escape($r->nomor_surat ?: '-') ?></strong></div>
                                            </td>
                                            <td class="small font-weight-semibold text-primary"><?= html_escape($r->nominal_atau_tujuan ?: '-') ?></td>
                                            <td class="text-center">
                                                <a href="<?= base_url('kesiswaan/cetak_mutasi/' . (int)$r->id) ?>" target="_blank" class="btn btn-xs btn-info mr-1" title="Cetak Surat Keterangan Mutasi"><i class="fas fa-print"></i></a>
                                                <?php if ($can_manage): ?>
                                                    <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openLayananModal(<?= $jsonR ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                    <button type="button" class="btn btn-xs btn-danger" onclick="deleteLayanan(<?= (int)$r->id ?>)"><i class="fas fa-trash"></i></button>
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
    </section>
</div>

<?php if ($can_manage): ?>
<div class="modal fade" id="modalLayanan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formLayanan" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalLayananTitle">Catat Layanan Kesiswaan / Mutasi</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="ly_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Jenis Layanan *</label>
                        <select name="jenis_layanan" id="ly_jenis" class="form-control form-control-sm" required>
                            <option value="pip">PIP Madrasah (Pendis 60/2025)</option>
                            <option value="beasiswa">Beasiswa Prestasi / Baznas</option>
                            <option value="uks">Log Layanan UKS</option>
                            <option value="mutasi_masuk">Buku Mutasi Masuk</option>
                            <option value="mutasi_keluar">Buku Mutasi Keluar</option>
                        </select>
                    </div>
                    <div class="col-md-5 form-group">
                        <label class="small font-weight-bold">Nama Siswa *</label>
                        <select name="id_siswa" id="ly_siswa" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Siswa --</option>
                            <?php foreach ($siswa_list as $s): ?>
                                <option value="<?= (int)$s->id_siswa ?>"><?= html_escape($s->nama) ?> (<?= html_escape($s->nis) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Tanggal *</label>
                        <input type="date" name="tanggal" id="ly_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Judul / Keterangan / Keluhan *</label>
                    <input type="text" name="judul_keterangan" id="ly_judul" class="form-control form-control-sm" required>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Nominal / Tindakan / Sekolah Tujuan</label>
                        <input type="text" name="nominal_atau_tujuan" id="ly_nom" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Nomor SK / Surat Pindah</label>
                        <input type="text" name="nomor_surat" id="ly_surat" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Tahap / Status</label>
                        <input type="text" name="tahap_atau_status" id="ly_status" class="form-control form-control-sm" placeholder="mis. Sudah Cair / Disahkan / Pulih">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan Tambahan</label>
                    <textarea name="catatan" id="ly_catatan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save mr-1"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openLayananModal(row) {
    $('#formLayanan')[0].reset();
    if (row && row.id) {
        $('#modalLayananTitle').text('Edit Data Layanan Kesiswaan');
        $('#ly_id').val(row.id);
        $('#ly_jenis').val(row.jenis_layanan);
        $('#ly_siswa').val(row.id_siswa);
        $('#ly_tgl').val(row.tanggal);
        $('#ly_judul').val(row.judul_keterangan);
        $('#ly_nom').val(row.nominal_atau_tujuan || '');
        $('#ly_surat').val(row.nomor_surat || '');
        $('#ly_status').val(row.tahap_atau_status || '');
        $('#ly_catatan').val(row.catatan || '');
    } else {
        $('#modalLayananTitle').text('Catat Layanan Kesiswaan / Mutasi');
        $('#ly_id').val(0);
    }
    $('#modalLayanan').modal('show');
}
$('#formLayanan').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kesiswaan/save_layanan', $(this).serialize(), function(res) {
        if (res.status) { $('#modalLayanan').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});
function deleteLayanan(id) {
    if (!confirm('Hapus data layanan ini?')) return;
    $.post(base_url + 'kesiswaan/delete_layanan', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}
</script>
