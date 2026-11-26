<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-calendar-check text-info mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <button type="button" class="btn btn-sm btn-primary" onclick="openPinjamModal()"><i class="fas fa-plus mr-1"></i> Ajukan / Catat Peminjaman</button>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <h3 class="card-title font-weight-bold mb-0">Log Peminjaman Alat &amp; Booking Ruang Fasilitas</h3>
                    <div class="btn-group btn-group-sm">
                        <a href="<?= base_url('sarpras/peminjaman') ?>" class="btn <?= $status_aktif === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua</a>
                        <a href="<?= base_url('sarpras/peminjaman?status=diajukan') ?>" class="btn <?= $status_aktif === 'diajukan' ? 'btn-warning' : 'btn-outline-secondary' ?>">Diajukan</a>
                        <a href="<?= base_url('sarpras/peminjaman?status=dipinjam') ?>" class="btn <?= $status_aktif === 'dipinjam' ? 'btn-info' : 'btn-outline-secondary' ?>">Dipinjam</a>
                        <a href="<?= base_url('sarpras/peminjaman?status=dikembalikan') ?>" class="btn <?= $status_aktif === 'dikembalikan' ? 'btn-success' : 'btn-outline-secondary' ?>">Dikembalikan</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead><tr><th style="width:120px;">Tanggal</th><th>Fasilitas / Ruang &amp; Keperluan</th><th style="width:170px;">Peminjam &amp; Jumlah</th><th class="text-center" style="width:110px;">Status</th><?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?></tr></thead>
                            <tbody>
                                <?php foreach ($pinjam_list as $p): $jsonP = htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                    <tr>
                                        <td class="small"><div><strong><?= date('d/m/Y', strtotime($p->tanggal_pinjam)) ?></strong></div><?php if (!empty($p->tanggal_kembali)): ?><div class="text-muted">s.d. <?= date('d/m/Y', strtotime($p->tanggal_kembali)) ?></div><?php endif; ?></td>
                                        <td class="small"><div class="font-weight-bold"><?= html_escape($p->nama_fasilitas) ?></div><div class="text-muted"><?= html_escape($p->keperluan) ?></div><?php if (!empty($p->catatan)): ?><div class="text-info"><em><?= html_escape($p->catatan) ?></em></div><?php endif; ?></td>
                                        <td class="small"><div class="font-weight-bold"><?= html_escape($p->peminjam_nama) ?></div><div class="text-muted">Jumlah: <?= (int)$p->jumlah ?></div></td>
                                        <td class="text-center"><span class="badge <?= $p->status === 'dikembalikan' ? 'badge-success' : ($p->status === 'dipinjam' ? 'badge-info' : 'badge-warning') ?> text-uppercase"><?= html_escape($p->status) ?></span></td>
                                        <?php if ($can_manage): ?><td class="text-center"><button type="button" class="btn btn-xs btn-warning mr-1" onclick='openPinjamModal(<?= $jsonP ?>)'><i class="fas fa-pencil-alt"></i></button><button type="button" class="btn btn-xs btn-danger" onclick="deletePinjam(<?= (int)$p->id ?>)"><i class="fas fa-trash"></i></button></td><?php endif; ?>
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

<div class="modal fade" id="modalPinjam" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPinjam" class="modal-content">
            <div class="modal-header"><h5 class="modal-title font-weight-bold">Peminjaman Alat / Booking Fasilitas</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="pj_id" value="0">
                <div class="row">
                    <div class="col-md-6 form-group"><label class="small font-weight-bold">Nama Fasilitas / Ruang *</label><input type="text" name="nama_fasilitas" id="pj_fas" class="form-control form-control-sm" required placeholder="mis. LCD Proyektor / Lab IPA / Aula"></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Nama Peminjam *</label><input type="text" name="peminjam_nama" id="pj_nama" class="form-control form-control-sm" required></div>
                    <div class="col-md-2 form-group"><label class="small font-weight-bold">Jumlah</label><input type="number" name="jumlah" id="pj_jml" class="form-control form-control-sm" value="1" min="1"></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Keperluan *</label><input type="text" name="keperluan" id="pj_kep" class="form-control form-control-sm" required></div>
                <div class="row">
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Tgl Pinjam</label><input type="date" name="tanggal_pinjam" id="pj_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Tgl Kembali</label><input type="date" name="tanggal_kembali" id="pj_kembali" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Status</label><select name="status" id="pj_status" class="form-control form-control-sm"><option value="diajukan">Diajukan</option><option value="dipinjam">Dipinjam</option><option value="dikembalikan">Dikembalikan</option></select></div>
                </div>
                <div class="form-group mb-0"><label class="small font-weight-bold">Catatan</label><input type="text" name="catatan" id="pj_cat" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-sm btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
<script>
function openPinjamModal(r){$('#formPinjam')[0].reset();if(r&&r.id){$('#pj_id').val(r.id);$('#pj_fas').val(r.nama_fasilitas);$('#pj_nama').val(r.peminjam_nama);$('#pj_jml').val(r.jumlah);$('#pj_kep').val(r.keperluan);$('#pj_tgl').val(r.tanggal_pinjam);$('#pj_kembali').val(r.tanggal_kembali||'');$('#pj_status').val(r.status);$('#pj_cat').val(r.catatan||'');}else{$('#pj_id').val(0);}$('#modalPinjam').modal('show');}
$('#formPinjam').on('submit',function(e){e.preventDefault();$.post(base_url+'sarpras/save_peminjaman',$(this).serialize(),function(res){if(res.status)location.reload();else alert(res.message);},'json');});
function deletePinjam(id){if(!confirm('Hapus data peminjaman ini?'))return;$.post(base_url+'sarpras/delete_peminjaman',{id:id},function(res){if(res.status)location.reload();},'json');}
</script>
