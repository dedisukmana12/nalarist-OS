<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-file-invoice-dollar text-success mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <button type="button" class="btn btn-sm btn-primary" onclick="openUsulanModal()"><i class="fas fa-plus mr-1"></i> Tambah Usulan Pengadaan / Penghapusan</button>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header p-2">
                    <ul class="nav nav-pills">
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'pengadaan' ? 'active' : '' ?>" href="<?= base_url('sarpras/pengadaan?tab=pengadaan') ?>">Usulan Pengadaan Sarana (RKAM / RKBMN)</a></li>
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'penghapusan' ? 'active' : '' ?>" href="<?= base_url('sarpras/pengadaan?tab=penghapusan') ?>">Usulan Penghapusan Aset Rusak Berat</a></li>
                    </ul>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead><tr><th style="width:130px;">Nomor &amp; Tanggal</th><th>Item &amp; Spesifikasi / Alasan</th><th class="text-center" style="width:70px;">Jml</th><th style="width:140px;">Estimasi Nilai</th><th class="text-center" style="width:105px;">Status</th><th class="text-center" style="width:115px;">Aksi</th></tr></thead>
                            <tbody>
                                <?php foreach ($usulan_list as $u): $jsonU = htmlspecialchars(json_encode($u, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                    <tr>
                                        <td class="small"><div class="font-weight-bold text-primary"><?= html_escape($u->nomor_dokumen ?: '-') ?></div><div class="text-muted"><?= date('d/m/Y', strtotime($u->tanggal)) ?></div></td>
                                        <td class="small"><div class="font-weight-bold"><?= html_escape($u->nama_item) ?></div><div class="text-muted"><?= html_escape($u->spesifikasi_alasan ?: '-') ?></div></td>
                                        <td class="text-center font-weight-bold"><?= (int)$u->jumlah ?></td>
                                        <td class="small font-weight-bold">Rp <?= number_format((float)$u->estimasi_nilai, 0, ',', '.') ?></td>
                                        <td class="text-center"><span class="badge <?= $u->status === 'disetujui' || $u->status === 'terealisasi' ? 'badge-success' : 'badge-warning' ?> text-uppercase"><?= html_escape($u->status) ?></span></td>
                                        <td class="text-center">
                                            <?php if ($u->jenis === 'penghapusan'): ?>
                                                <a href="<?= base_url('sarpras/cetak_ba_hapus/' . (int)$u->id) ?>" target="_blank" class="btn btn-xs btn-info mr-1" title="Cetak Berita Acara Penghapusan"><i class="fas fa-print"></i></a>
                                            <?php endif; ?>
                                            <?php if ($can_manage): ?>
                                                <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openUsulanModal(<?= $jsonU ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                <button type="button" class="btn btn-xs btn-danger" onclick="deleteUsulan(<?= (int)$u->id ?>)"><i class="fas fa-trash"></i></button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="modal fade" id="modalUsulan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formUsulan" class="modal-content">
            <div class="modal-header"><h5 class="modal-title font-weight-bold">Usulan Pengadaan / Penghapusan Aset</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="us_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Jenis</label><select name="jenis" id="us_jenis" class="form-control form-control-sm"><option value="pengadaan">Usulan Pengadaan (RKAM)</option><option value="penghapusan">Usulan Penghapusan Aset</option></select></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Nomor Dokumen</label><input type="text" name="nomor_dokumen" id="us_no" class="form-control form-control-sm"></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Tanggal</label><input type="date" name="tanggal" id="us_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Nama Barang / Fasilitas *</label><input type="text" name="nama_item" id="us_nama" class="form-control form-control-sm" required></div>
                <div class="form-group"><label class="small font-weight-bold">Spesifikasi / Alasan Pengadaan atau Penghapusan</label><textarea name="spesifikasi_alasan" id="us_spek" rows="2" class="form-control form-control-sm"></textarea></div>
                <div class="row">
                    <div class="col-md-3 form-group mb-0"><label class="small font-weight-bold">Jumlah</label><input type="number" name="jumlah" id="us_jml" class="form-control form-control-sm" value="1" min="1"></div>
                    <div class="col-md-3 form-group mb-0"><label class="small font-weight-bold">Estimasi Nilai (Rp)</label><input type="number" name="estimasi_nilai" id="us_nilai" class="form-control form-control-sm" value="0"></div>
                    <div class="col-md-3 form-group mb-0"><label class="small font-weight-bold">Prioritas</label><select name="prioritas" id="us_prio" class="form-control form-control-sm"><option value="tinggi">Tinggi</option><option value="sedang" selected>Sedang</option><option value="rendah">Rendah</option></select></div>
                    <div class="col-md-3 form-group mb-0"><label class="small font-weight-bold">Status</label><select name="status" id="us_status" class="form-control form-control-sm"><option value="diusulkan">Diusulkan</option><option value="disetujui">Disetujui</option><option value="terealisasi">Terealisasi</option><option value="ditolak">Ditolak</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-sm btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
<script>
function openUsulanModal(r){$('#formUsulan')[0].reset();if(r&&r.id){$('#us_id').val(r.id);$('#us_jenis').val(r.jenis);$('#us_no').val(r.nomor_dokumen||'');$('#us_tgl').val(r.tanggal);$('#us_nama').val(r.nama_item);$('#us_spek').val(r.spesifikasi_alasan||'');$('#us_jml').val(r.jumlah);$('#us_nilai').val(r.estimasi_nilai);$('#us_prio').val(r.prioritas);$('#us_status').val(r.status);}else{$('#us_id').val(0);$('#us_jenis').val('<?= html_escape($tab_aktif) ?>');}$('#modalUsulan').modal('show');}
$('#formUsulan').on('submit',function(e){e.preventDefault();$.post(base_url+'sarpras/save_usulan',$(this).serialize(),function(res){if(res.status)location.reload();else alert(res.message);},'json');});
function deleteUsulan(id){if(!confirm('Hapus usulan ini?'))return;$.post(base_url+'sarpras/delete_usulan',{id:id},function(res){if(res.status)location.reload();},'json');}
</script>
