<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-handshake text-success mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <?php if ($can_manage): ?><button type="button" class="btn btn-sm btn-primary" onclick="openMitraModal()"><i class="fas fa-plus mr-1"></i> Tambah Mitra / MoU</button><?php endif; ?>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <h3 class="card-title font-weight-bold mb-0">Register Kerja Sama (MoU / PKS) Madrasah</h3>
                    <div class="btn-group btn-group-sm">
                        <?php foreach (['' => 'Semua', 'kemenag_pemerintah' => 'Pemerintah', 'kesehatan' => 'Kesehatan', 'perguruan_tinggi' => 'PTKIN/Kampus', 'pesantren' => 'Pesantren', 'lembaga_sosial' => 'Sosial/BAZNAS', 'dudi' => 'DUDI'] as $k => $l): ?>
                            <a href="<?= $k === '' ? base_url('humas/kemitraan') : base_url('humas/kemitraan?kategori=' . $k) ?>" class="btn <?= $kategori_aktif === $k ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= $l ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead><tr><th>Nama Mitra &amp; Nomor MoU</th><th>Ruang Lingkup Kerja Sama</th><th style="width:160px;">Masa Berlaku &amp; PIC</th><th class="text-center" style="width:95px;">Status</th><?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?></tr></thead>
                            <tbody>
                                <?php foreach ($mitra_list as $m): $jsonM = htmlspecialchars(json_encode($m, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                    <tr>
                                        <td><div class="font-weight-bold"><?= html_escape($m->nama_mitra) ?></div><div class="small text-muted">No: <strong><?= html_escape($m->nomor_mou ?: '-') ?></strong> &bull; <span class="badge badge-info"><?= str_replace('_', ' ', html_escape($m->kategori)) ?></span></div></td>
                                        <td class="small"><?= html_escape($m->ruang_lingkup ?: '-') ?></td>
                                        <td class="small"><div><?= date('d/m/Y', strtotime($m->tanggal_mulai)) ?> s.d. <?= !empty($m->tanggal_berakhir) ? date('d/m/Y', strtotime($m->tanggal_berakhir)) : 'Seterusnya' ?></div><div class="text-muted">PIC: <?= html_escape($m->pic_mitra ?: '-') ?></div></td>
                                        <td class="text-center"><span class="badge <?= $m->status === 'aktif' ? 'badge-success' : 'badge-warning' ?> text-uppercase"><?= html_escape($m->status) ?></span></td>
                                        <?php if ($can_manage): ?><td class="text-center"><button type="button" class="btn btn-xs btn-warning mr-1" onclick='openMitraModal(<?= $jsonM ?>)'><i class="fas fa-pencil-alt"></i></button><button type="button" class="btn btn-xs btn-danger" onclick="deleteMitra(<?= (int)$m->id ?>)"><i class="fas fa-trash"></i></button></td><?php endif; ?>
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

<?php if ($can_manage): ?>
<div class="modal fade" id="modalMitra" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formMitra" class="modal-content">
            <div class="modal-header"><h5 class="modal-title font-weight-bold">Register Kemitraan / MoU</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="mt_id" value="0">
                <div class="row">
                    <div class="col-md-6 form-group"><label class="small font-weight-bold">Nama Instansi / Mitra *</label><input type="text" name="nama_mitra" id="mt_nama" class="form-control form-control-sm" required></div>
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Kategori</label><select name="kategori" id="mt_kat" class="form-control form-control-sm"><option value="kemenag_pemerintah">Pemerintah/Kemenag</option><option value="kesehatan">Kesehatan/Puskesmas</option><option value="perguruan_tinggi">PTKIN / Kampus</option><option value="pesantren">Pesantren</option><option value="lembaga_sosial">BAZNAS / Sosial</option><option value="dudi">DUDI</option></select></div>
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Nomor MoU</label><input type="text" name="nomor_mou" id="mt_no" class="form-control form-control-sm"></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Ruang Lingkup Kerja Sama</label><textarea name="ruang_lingkup" id="mt_ruang" rows="2" class="form-control form-control-sm"></textarea></div>
                <div class="row">
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Tgl Mulai</label><input type="date" name="tanggal_mulai" id="mt_mulai" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Tgl Berakhir</label><input type="date" name="tanggal_berakhir" id="mt_akhir" class="form-control form-control-sm"></div>
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">PIC Mitra</label><input type="text" name="pic_mitra" id="mt_pic" class="form-control form-control-sm"></div>
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Status</label><select name="status" id="mt_status" class="form-control form-control-sm"><option value="aktif">Aktif</option><option value="segera_berakhir">Segera Berakhir</option><option value="selesai">Selesai</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-sm btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
<?php endif; ?>
<script>
function openMitraModal(r){$('#formMitra')[0].reset();if(r&&r.id){$('#mt_id').val(r.id);$('#mt_nama').val(r.nama_mitra);$('#mt_kat').val(r.kategori);$('#mt_no').val(r.nomor_mou||'');$('#mt_ruang').val(r.ruang_lingkup||'');$('#mt_mulai').val(r.tanggal_mulai);$('#mt_akhir').val(r.tanggal_berakhir||'');$('#mt_pic').val(r.pic_mitra||'');$('#mt_status').val(r.status);}else{$('#mt_id').val(0);}$('#modalMitra').modal('show');}
$('#formMitra').on('submit',function(e){e.preventDefault();$.post(base_url+'humas/save_kemitraan',$(this).serialize(),function(res){if(res.status)location.reload();else alert(res.message);},'json');});
function deleteMitra(id){if(!confirm('Hapus data kemitraan ini?'))return;$.post(base_url+'humas/delete_kemitraan',{id:id},function(res){if(res.status)location.reload();},'json');}
</script>
