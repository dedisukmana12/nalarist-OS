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
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('dataekstra') ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-award mr-1"></i> Master Ekskul</a>
                    <a href="<?= base_url('kesiswaan/cetak_sk_osim') ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-print mr-1"></i> Cetak SK OSIM &amp; Ekskul</a>
                    <button type="button" class="btn btn-sm btn-success" onclick="openJurnalModal()"><i class="fas fa-book mr-1"></i> Isi Jurnal Ekskul</button>
                    <?php if ($can_manage): ?>
                        <button type="button" class="btn btn-sm btn-primary" onclick="openOsimModal()"><i class="fas fa-plus mr-1"></i> Tambah Data OSIM</button>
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
                        <span class="info-box-icon bg-primary"><i class="fas fa-user-tie"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Pengurus OSIM</span>
                            <span class="info-box-number"><?= (int)$global_stats['osim_pengurus'] ?> Pengurus</span>
                            <small class="text-muted">Periode aktif</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-calendar-check"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Program OSIM / LDKS</span>
                            <span class="info-box-number"><?= (int)$global_stats['osim_kegiatan'] ?> Agenda</span>
                            <small class="text-muted">PHBI, PHBN &amp; LDKS</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-award"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Cabang Ekskul</span>
                            <span class="info-box-number"><?= (int)$global_stats['ekstra_total'] ?> Cabang</span>
                            <small class="text-muted">Aktif di master data</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-warning"><i class="fas fa-clipboard-list"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Jurnal Pembina Ekskul</span>
                            <span class="info-box-number"><?= (int)$global_stats['jurnal_ekskul'] ?> Pertemuan</span>
                            <small class="text-muted">Terdokumentasi</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header p-2">
                    <ul class="nav nav-pills">
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'pengurus' ? 'active' : '' ?>" href="<?= base_url('kesiswaan/osim?tab=pengurus') ?>"><i class="fas fa-sitemap mr-1"></i> Struktur Pengurus OSIM</a></li>
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'kegiatan' ? 'active' : '' ?>" href="<?= base_url('kesiswaan/osim?tab=kegiatan') ?>"><i class="fas fa-flag mr-1"></i> Program Kegiatan OSIM &amp; LDKS</a></li>
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'jurnal' ? 'active' : '' ?>" href="<?= base_url('kesiswaan/osim?tab=jurnal') ?>"><i class="fas fa-book-open mr-1"></i> Jurnal Pembina Ekstrakurikuler</a></li>
                    </ul>
                </div>
                <div class="card-body">
                    <?php if ($tab_aktif === 'pengurus'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:45px;" class="text-center">No</th>
                                        <th>Jabatan / Sekbid</th>
                                        <th>Nama Siswa &amp; NIS</th>
                                        <th>Keterangan</th>
                                        <?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no = 1; foreach ($pengurus_list as $p): $jsonP = htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                        <tr>
                                            <td class="text-center"><?= $no++ ?></td>
                                            <td class="font-weight-bold text-primary"><?= html_escape($p->jabatan_sekbid) ?></td>
                                            <td>
                                                <?php if (!empty($p->id_siswa)): ?>
                                                    <a href="<?= base_url('profilsiswa/detail/' . (int)$p->id_siswa) ?>" class="font-weight-bold text-dark">
                                                        <?= html_escape($p->nama_siswa) ?> <i class="fas fa-external-link-alt text-primary small ml-1"></i>
                                                    </a>
                                                    <div class="small text-muted">NIS: <?= html_escape($p->nis) ?></div>
                                                <?php else: ?>-<?php endif; ?>
                                            </td>
                                            <td class="small text-muted"><?= html_escape($p->catatan ?: '-') ?></td>
                                            <?php if ($can_manage): ?>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openOsimModal(<?= $jsonP ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                    <button type="button" class="btn btn-xs btn-danger" onclick="deleteOsim(<?= (int)$p->id ?>)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($tab_aktif === 'kegiatan'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:120px;">Tanggal</th>
                                        <th style="width:140px;">Bidang</th>
                                        <th>Nama Kegiatan OSIM / LDKS</th>
                                        <th class="text-center" style="width:105px;">Status</th>
                                        <?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($kegiatan_list as $k): $jsonK = htmlspecialchars(json_encode($k, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                        <tr>
                                            <td class="small font-weight-bold"><?= !empty($k->tanggal) ? date('d/m/Y', strtotime($k->tanggal)) : '-' ?></td>
                                            <td><span class="badge badge-info"><?= html_escape($k->jabatan_sekbid ?: 'Umum') ?></span></td>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($k->nama_kegiatan) ?></div>
                                                <?php if (!empty($k->catatan)): ?><div class="small text-muted mt-1"><?= html_escape($k->catatan) ?></div><?php endif; ?>
                                            </td>
                                            <td class="text-center"><span class="badge <?= $k->status === 'selesai' ? 'badge-success' : 'badge-warning' ?> text-uppercase"><?= html_escape($k->status) ?></span></td>
                                            <?php if ($can_manage): ?>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openOsimModal(<?= $jsonK ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                    <button type="button" class="btn btn-xs btn-danger" onclick="deleteOsim(<?= (int)$k->id ?>)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php else: ?>
                        <div class="mb-3">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= base_url('kesiswaan/osim?tab=jurnal') ?>" class="btn <?= $ekstra_aktif === 0 ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua Ekskul</a>
                                <?php foreach ($ekstra_list as $ek): ?>
                                    <a href="<?= base_url('kesiswaan/osim?tab=jurnal&id_ekstra=' . (int)$ek->id_ekstra) ?>" class="btn <?= $ekstra_aktif === (int)$ek->id_ekstra ? 'btn-success' : 'btn-outline-secondary' ?>"><?= html_escape($ek->nama_ekstra) ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:110px;">Tanggal</th>
                                        <th style="width:160px;">Cabang &amp; Pembina</th>
                                        <th>Materi Latihan &amp; Catatan</th>
                                        <th class="text-center" style="width:90px;">Hadir</th>
                                        <?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($jurnal_list as $j): $jsonJ = htmlspecialchars(json_encode($j, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                        <tr>
                                            <td class="small font-weight-bold"><?= date('d/m/Y', strtotime($j->tanggal)) ?></td>
                                            <td class="small">
                                                <span class="badge badge-success"><?= html_escape($j->nama_ekstra) ?></span>
                                                <div class="text-muted mt-1"><?= html_escape($j->pembina_nama) ?></div>
                                            </td>
                                            <td class="small">
                                                <div class="font-weight-bold"><?= html_escape($j->materi_latihan) ?></div>
                                                <?php if (!empty($j->catatan)): ?><div class="text-muted mt-1"><?= html_escape($j->catatan) ?></div><?php endif; ?>
                                            </td>
                                            <td class="text-center font-weight-bold"><?= (int)$j->jumlah_hadir ?> Siswa</td>
                                            <?php if ($can_manage): ?>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openJurnalModal(<?= $jsonJ ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                    <button type="button" class="btn btn-xs btn-danger" onclick="deleteJurnal(<?= (int)$j->id ?>)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            <?php endif; ?>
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

<!-- Modal OSIM -->
<?php if ($can_manage): ?>
<div class="modal fade" id="modalOsim" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formOsim" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalOsimTitle">Tambah Data OSIM</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="os_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Tipe Data *</label>
                        <select name="jenis" id="os_jenis" class="form-control form-control-sm" onchange="toggleOsimFields()">
                            <option value="pengurus">Pengurus OSIM / MPK</option>
                            <option value="kegiatan">Program Kegiatan OSIM / LDKS</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Jabatan / Bidang *</label>
                        <input type="text" name="jabatan_sekbid" id="os_jabatan" class="form-control form-control-sm" placeholder="mis. Ketua OSIM / PHBI" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Status</label>
                        <select name="status" id="os_status" class="form-control form-control-sm">
                            <option value="aktif">Aktif</option>
                            <option value="terjadwal">Terjadwal</option>
                            <option value="berjalan">Berjalan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" id="wrapOsSiswa">
                    <label class="small font-weight-bold">Nama Siswa Pengurus</label>
                    <select name="id_siswa" id="os_siswa" class="form-control form-control-sm">
                        <option value="">-- Pilih Siswa --</option>
                        <?php foreach ($siswa_list as $s): ?>
                            <option value="<?= (int)$s->id_siswa ?>"><?= html_escape($s->nama) ?> (<?= html_escape($s->nis) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group d-none" id="wrapOsKegiatan">
                    <label class="small font-weight-bold">Nama Kegiatan OSIM / LDKS</label>
                    <input type="text" name="nama_kegiatan" id="os_kegiatan" class="form-control form-control-sm">
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Tanggal Pelantikan / Pelaksanaan</label>
                        <input type="date" name="tanggal" id="os_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Urutan</label>
                        <input type="number" name="urutan" id="os_urutan" class="form-control form-control-sm" value="1" min="1">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan</label>
                    <textarea name="catatan" id="os_catatan" rows="2" class="form-control form-control-sm"></textarea>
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

<!-- Modal Jurnal Ekskul -->
<div class="modal fade" id="modalJurnal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formJurnal" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalJurnalTitle">Isi Jurnal Pembina Ekstrakurikuler</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="jr_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Cabang Ekstrakurikuler *</label>
                        <select name="id_ekstra" id="jr_ekstra" class="form-control form-control-sm" required>
                            <?php foreach ($ekstra_list as $ek): ?>
                                <option value="<?= (int)$ek->id_ekstra ?>"><?= html_escape($ek->nama_ekstra) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Nama Pembina *</label>
                        <input type="text" name="pembina_nama" id="jr_pembina" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label class="small font-weight-bold">Tanggal *</label>
                        <input type="date" name="tanggal" id="jr_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-2 form-group">
                        <label class="small font-weight-bold">Jml Hadir</label>
                        <input type="number" name="jumlah_hadir" id="jr_hadir" class="form-control form-control-sm" value="25" min="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Materi Latihan / Pembinaan *</label>
                    <input type="text" name="materi_latihan" id="jr_materi" class="form-control form-control-sm" required>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan Pembina</label>
                    <textarea name="catatan" id="jr_catatan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save mr-1"></i> Simpan Jurnal</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleOsimFields() {
    var j = $('#os_jenis').val();
    $('#wrapOsSiswa').toggleClass('d-none', j !== 'pengurus');
    $('#wrapOsKegiatan').toggleClass('d-none', j !== 'kegiatan');
}
function openOsimModal(row) {
    $('#formOsim')[0].reset();
    if (row && row.id) {
        $('#modalOsimTitle').text('Edit Data OSIM');
        $('#os_id').val(row.id);
        $('#os_jenis').val(row.jenis);
        $('#os_jabatan').val(row.jabatan_sekbid || '');
        $('#os_status').val(row.status || 'aktif');
        $('#os_siswa').val(row.id_siswa || '');
        $('#os_kegiatan').val(row.nama_kegiatan || '');
        $('#os_tgl').val(row.tanggal || '');
        $('#os_urutan').val(row.urutan || 1);
        $('#os_catatan').val(row.catatan || '');
    } else {
        $('#modalOsimTitle').text('Tambah Data OSIM');
        $('#os_id').val(0);
    }
    toggleOsimFields();
    $('#modalOsim').modal('show');
}
$('#formOsim').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kesiswaan/save_osim', $(this).serialize(), function(res) {
        if (res.status) { $('#modalOsim').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});
function deleteOsim(id) {
    if (!confirm('Hapus data OSIM ini?')) return;
    $.post(base_url + 'kesiswaan/delete_osim', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}
function openJurnalModal(row) {
    $('#formJurnal')[0].reset();
    if (row && row.id) {
        $('#modalJurnalTitle').text('Edit Jurnal Ekstrakurikuler');
        $('#jr_id').val(row.id);
        $('#jr_ekstra').val(row.id_ekstra);
        $('#jr_pembina').val(row.pembina_nama || '');
        $('#jr_tgl').val(row.tanggal);
        $('#jr_hadir').val(row.jumlah_hadir || 0);
        $('#jr_materi').val(row.materi_latihan || '');
        $('#jr_catatan').val(row.catatan || '');
    } else {
        $('#modalJurnalTitle').text('Isi Jurnal Pembina Ekstrakurikuler');
        $('#jr_id').val(0);
    }
    $('#modalJurnal').modal('show');
}
$('#formJurnal').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kesiswaan/save_jurnal_ekskul', $(this).serialize(), function(res) {
        if (res.status) { $('#modalJurnal').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});
function deleteJurnal(id) {
    if (!confirm('Hapus jurnal ekstrakurikuler ini?')) return;
    $.post(base_url + 'kesiswaan/delete_jurnal_ekskul', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}
</script>
