<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-tools text-warning mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <button type="button" class="btn btn-sm btn-primary" onclick="openMaintModal()"><i class="fas fa-plus mr-1"></i> Lapor Kerusakan / Catat Servis</button>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <h3 class="card-title font-weight-bold mb-0">Log Pemeliharaan, Perbaikan &amp; Inspeksi 7K</h3>
                    <div class="btn-group btn-group-sm">
                        <a href="<?= base_url('sarpras/pemeliharaan') ?>" class="btn <?= $status_aktif === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua</a>
                        <a href="<?= base_url('sarpras/pemeliharaan?status=dilaporkan') ?>" class="btn <?= $status_aktif === 'dilaporkan' ? 'btn-danger' : 'btn-outline-secondary' ?>">Dilaporkan</a>
                        <a href="<?= base_url('sarpras/pemeliharaan?status=diproses') ?>" class="btn <?= $status_aktif === 'diproses' ? 'btn-warning' : 'btn-outline-secondary' ?>">Diproses</a>
                        <a href="<?= base_url('sarpras/pemeliharaan?status=selesai') ?>" class="btn <?= $status_aktif === 'selesai' ? 'btn-success' : 'btn-outline-secondary' ?>">Selesai</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead><tr><th style="width:130px;">Tanggal &amp; Jenis</th><th>Uraian Pemeliharaan / Kerusakan &amp; Aset</th><th style="width:130px;">Biaya</th><th class="text-center" style="width:105px;">Status</th><?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?></tr></thead>
                            <tbody>
                                <?php foreach ($maint_list as $m): $jsonM = htmlspecialchars(json_encode($m, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                    <tr>
                                        <td class="small"><span class="badge badge-info text-uppercase"><?= str_replace('_', ' ', html_escape($m->jenis)) ?></span><div class="text-muted mt-1"><?= date('d/m/Y', strtotime($m->tanggal_lapor)) ?></div></td>
                                        <td class="small">
                                            <div class="font-weight-bold"><?= html_escape($m->uraian) ?></div>
                                            <div class="text-muted">Pelapor: <?= html_escape($m->pelapor ?: '-') ?><?php if (!empty($m->nama_barang)): ?> &bull; Aset: <strong><?= html_escape($m->nama_barang) ?></strong><?php endif; ?></div>
                                            <?php if (!empty($m->catatan_penyelesaian)): ?><div class="text-success mt-1"><strong>Hasil:</strong> <?= html_escape($m->catatan_penyelesaian) ?></div><?php endif; ?>
                                        </td>
                                        <td class="small font-weight-bold">Rp <?= number_format((float)$m->biaya, 0, ',', '.') ?></td>
                                        <td class="text-center"><span class="badge <?= $m->status === 'selesai' ? 'badge-success' : ($m->status === 'diproses' ? 'badge-warning' : 'badge-danger') ?> text-uppercase"><?= html_escape($m->status) ?></span></td>
                                        <?php if ($can_manage): ?><td class="text-center"><button type="button" class="btn btn-xs btn-warning mr-1" onclick='openMaintModal(<?= $jsonM ?>)'><i class="fas fa-pencil-alt"></i></button><button type="button" class="btn btn-xs btn-danger" onclick="deleteMaint(<?= (int)$m->id ?>)"><i class="fas fa-trash"></i></button></td><?php endif; ?>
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

<div class="modal fade" id="modalMaint" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formMaint" class="modal-content">
            <div class="modal-header"><h5 class="modal-title font-weight-bold">Laporan Pemeliharaan / Kerusakan / 7K</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="mn_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Jenis</label><select name="jenis" id="mn_jenis" class="form-control form-control-sm"><option value="perbaikan">Laporan Kerusakan / Perbaikan</option><option value="perawatan_berkala">Perawatan Berkala</option><option value="inspeksi_7k">Inspeksi / Aksi 7K</option></select></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Tanggal</label><input type="date" name="tanggal_lapor" id="mn_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Status</label><select name="status" id="mn_status" class="form-control form-control-sm"><option value="dilaporkan">Dilaporkan</option><option value="diproses">Diproses</option><option value="selesai">Selesai</option></select></div>
                </div>
                <div class="row">
                    <div class="col-md-5 form-group"><label class="small font-weight-bold">Aset Terkait (Opsional)</label><select name="id_inventaris" id="mn_inv" class="form-control form-control-sm"><option value="">-- Umum / Lingkungan --</option><?php foreach ($inv_list as $iv): ?><option value="<?= (int)$iv->id ?>">[<?= html_escape($iv->kode_barang) ?>] <?= html_escape($iv->nama_barang) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Pelapor</label><input type="text" name="pelapor" id="mn_pelapor" class="form-control form-control-sm"></div>
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Biaya (Rp)</label><input type="number" name="biaya" id="mn_biaya" class="form-control form-control-sm" value="0"></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Uraian Kerusakan / Pekerjaan *</label><textarea name="uraian" id="mn_uraian" rows="2" class="form-control form-control-sm" required></textarea></div>
                <div class="form-group mb-0"><label class="small font-weight-bold">Catatan Penyelesaian</label><textarea name="catatan_penyelesaian" id="mn_hasil" rows="2" class="form-control form-control-sm"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-sm btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
<script>
function openMaintModal(r){$('#formMaint')[0].reset();if(r&&r.id){$('#mn_id').val(r.id);$('#mn_jenis').val(r.jenis);$('#mn_tgl').val(r.tanggal_lapor);$('#mn_status').val(r.status);$('#mn_inv').val(r.id_inventaris||'');$('#mn_pelapor').val(r.pelapor||'');$('#mn_biaya').val(r.biaya||0);$('#mn_uraian').val(r.uraian);$('#mn_hasil').val(r.catatan_penyelesaian||'');}else{$('#mn_id').val(0);}$('#modalMaint').modal('show');}
$('#formMaint').on('submit',function(e){e.preventDefault();$.post(base_url+'sarpras/save_pemeliharaan',$(this).serialize(),function(res){if(res.status)location.reload();else alert(res.message);},'json');});
function deleteMaint(id){if(!confirm('Hapus data ini?'))return;$.post(base_url+'sarpras/delete_pemeliharaan',{id:id},function(res){if(res.status)location.reload();},'json');}
</script>
