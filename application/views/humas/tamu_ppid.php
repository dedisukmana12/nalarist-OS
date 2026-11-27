<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-address-book text-warning mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <button type="button" class="btn btn-sm btn-primary" onclick="openTamuModal()"><i class="fas fa-plus mr-1"></i> Catat Tamu / Permohonan PPID</button>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header p-2">
                    <ul class="nav nav-pills">
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'buku_tamu' ? 'active' : '' ?>" href="<?= base_url('humas/tamu_ppid?tab=buku_tamu') ?>">Buku Tamu Dinas &amp; Umum (<?= (int)$global_stats['tamu_total'] ?>)</a></li>
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'ppid' ? 'active' : '' ?>" href="<?= base_url('humas/tamu_ppid?tab=ppid') ?>">Register Layanan Informasi Publik / PPID (<?= (int)$global_stats['ppid_total'] ?>)</a></li>
                    </ul>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead><tr><th style="width:110px;">Tanggal</th><th style="width:210px;"><?= $tab_aktif === 'ppid' ? 'Pemohon & Instansi' : 'Nama Tamu & Instansi' ?></th><th>Keperluan / Informasi Diminta</th><th style="width:155px;">Petugas Penerima</th><th class="text-center" style="width:95px;">Status</th><th class="text-center" style="width:85px;">Aksi</th></tr></thead>
                            <tbody>
                                <?php foreach ($rows_list as $r): $jsonR = htmlspecialchars(json_encode($r, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                    <tr>
                                        <td class="small font-weight-bold"><?= date('d/m/Y', strtotime($r->tanggal)) ?></td>
                                        <td class="small"><div class="font-weight-bold"><?= html_escape($r->nama_tamu_pemohon) ?></div><div class="text-muted"><?= html_escape($r->instansi ?: '-') ?></div></td>
                                        <td class="small"><div><?= html_escape($r->keperluan_informasi) ?></div><?php if (!empty($r->catatan)): ?><div class="text-success mt-1"><em><?= html_escape($r->catatan) ?></em></div><?php endif; ?></td>
                                        <td class="small"><?= html_escape($r->penerima_petugas ?: '-') ?></td>
                                        <td class="text-center"><span class="badge <?= $r->status === 'selesai' ? 'badge-success' : 'badge-warning' ?> text-uppercase"><?= html_escape($r->status) ?></span></td>
                                        <td class="text-center"><button type="button" class="btn btn-xs btn-warning mr-1" onclick='openTamuModal(<?= $jsonR ?>)'><i class="fas fa-pencil-alt"></i></button><button type="button" class="btn btn-xs btn-danger" onclick="deleteTamu(<?= (int)$r->id ?>)"><i class="fas fa-trash"></i></button></td>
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

<div class="modal fade" id="modalTamu" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formTamu" class="modal-content">
            <div class="modal-header"><h5 class="modal-title font-weight-bold">Catat Buku Tamu / Layanan PPID</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="tm_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Jenis</label><select name="jenis" id="tm_jenis" class="form-control form-control-sm"><option value="buku_tamu">Buku Tamu Dinas/Umum</option><option value="ppid">Permohonan Informasi (PPID)</option></select></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Tanggal</label><input type="date" name="tanggal" id="tm_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Status</label><select name="status" id="tm_status" class="form-control form-control-sm"><option value="tercatat">Tercatat</option><option value="diproses">Diproses</option><option value="selesai" selected>Selesai</option></select></div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group"><label class="small font-weight-bold">Nama Tamu / Pemohon *</label><input type="text" name="nama_tamu_pemohon" id="tm_nama" class="form-control form-control-sm" required></div>
                    <div class="col-md-6 form-group"><label class="small font-weight-bold">Instansi / Asal</label><input type="text" name="instansi" id="tm_instansi" class="form-control form-control-sm"></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Keperluan / Informasi yang Diminta *</label><textarea name="keperluan_informasi" id="tm_kep" rows="2" class="form-control form-control-sm" required></textarea></div>
                <div class="row">
                    <div class="col-md-6 form-group mb-0"><label class="small font-weight-bold">Petugas Penerima</label><input type="text" name="penerima_petugas" id="tm_petugas" class="form-control form-control-sm" value="Wakil Kepala Humas / Piket"></div>
                    <div class="col-md-6 form-group mb-0"><label class="small font-weight-bold">Catatan / Hasil Layanan</label><input type="text" name="catatan" id="tm_catatan" class="form-control form-control-sm"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-sm btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
<script>
function openTamuModal(r){$('#formTamu')[0].reset();if(r&&r.id){$('#tm_id').val(r.id);$('#tm_jenis').val(r.jenis);$('#tm_tgl').val(r.tanggal);$('#tm_status').val(r.status);$('#tm_nama').val(r.nama_tamu_pemohon);$('#tm_instansi').val(r.instansi||'');$('#tm_kep').val(r.keperluan_informasi);$('#tm_petugas').val(r.penerima_petugas||'');$('#tm_catatan').val(r.catatan||'');}else{$('#tm_id').val(0);$('#tm_jenis').val('<?= html_escape($tab_aktif) ?>');}$('#modalTamu').modal('show');}
$('#formTamu').on('submit',function(e){e.preventDefault();$.post(base_url+'humas/save_tamu_ppid',$(this).serialize(),function(res){if(res.status)location.reload();else alert(res.message);},'json');});
function deleteTamu(id){if(!confirm('Hapus data ini?'))return;$.post(base_url+'humas/delete_tamu_ppid',{id:id},function(res){if(res.status)location.reload();},'json');}
</script>
