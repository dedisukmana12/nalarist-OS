<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-bullhorn text-info mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('pengumuman') ?>" class="btn btn-sm btn-outline-success"><i class="fas fa-megaphone mr-1"></i> Kelola Pengumuman NOS (<?= (int)$global_stats['post_total'] ?>)</a>
                    <?php if ($can_manage): ?><button type="button" class="btn btn-sm btn-primary" onclick="openPubModal()"><i class="fas fa-plus mr-1"></i> Catat Publikasi Media</button><?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <h3 class="card-title font-weight-bold mb-0">Log Publikasi Berita &amp; Media Madrasah</h3>
                    <div class="btn-group btn-group-sm">
                        <?php foreach (['' => 'Semua', 'portal_kemenag' => 'Portal Kemenag', 'website' => 'Website', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'media_lokal' => 'Media Lokal'] as $k => $l): ?>
                            <a href="<?= $k === '' ? base_url('humas/publikasi') : base_url('humas/publikasi?kanal=' . $k) ?>" class="btn <?= $kanal_aktif === $k ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= $l ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead><tr><th style="width:130px;">Tanggal &amp; Kanal</th><th>Judul Konten / Berita &amp; Tautan</th><th style="width:155px;">Penulis</th><th class="text-center" style="width:90px;">Status</th><?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?></tr></thead>
                            <tbody>
                                <?php foreach ($pub_list as $p): $jsonP = htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                    <tr>
                                        <td class="small"><span class="badge badge-info text-uppercase"><?= str_replace('_', ' ', html_escape($p->kanal)) ?></span><div class="text-muted mt-1"><?= date('d/m/Y', strtotime($p->tanggal)) ?></div></td>
                                        <td>
                                            <div class="font-weight-bold"><?= html_escape($p->judul_konten) ?></div>
                                            <?php if (!empty($p->tautan_url)): ?><a href="<?= html_escape($p->tautan_url) ?>" target="_blank" class="small text-primary"><i class="fas fa-link mr-1"></i><?= html_escape($p->tautan_url) ?></a><?php endif; ?>
                                            <?php if (!empty($p->catatan)): ?><div class="small text-muted"><?= html_escape($p->catatan) ?></div><?php endif; ?>
                                        </td>
                                        <td class="small"><?= html_escape($p->penulis ?: '-') ?></td>
                                        <td class="text-center"><span class="badge <?= $p->status === 'terbit' ? 'badge-success' : 'badge-secondary' ?> text-uppercase"><?= html_escape($p->status) ?></span></td>
                                        <?php if ($can_manage): ?><td class="text-center"><button type="button" class="btn btn-xs btn-warning mr-1" onclick='openPubModal(<?= $jsonP ?>)'><i class="fas fa-pencil-alt"></i></button><button type="button" class="btn btn-xs btn-danger" onclick="deletePub(<?= (int)$p->id ?>)"><i class="fas fa-trash"></i></button></td><?php endif; ?>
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
<div class="modal fade" id="modalPub" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPub" class="modal-content">
            <div class="modal-header"><h5 class="modal-title font-weight-bold">Catat Publikasi Media</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="pb_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Tanggal</label><input type="date" name="tanggal" id="pb_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Kanal</label><select name="kanal" id="pb_kanal" class="form-control form-control-sm"><option value="portal_kemenag">Portal Kemenag</option><option value="website">Website Madrasah</option><option value="instagram">Instagram</option><option value="youtube">YouTube</option><option value="media_lokal">Media Lokal</option><option value="buletin">Buletin/Mading</option></select></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Status</label><select name="status" id="pb_status" class="form-control form-control-sm"><option value="terbit">Terbit</option><option value="draft">Draft</option></select></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Judul Berita / Konten *</label><input type="text" name="judul_konten" id="pb_judul" class="form-control form-control-sm" required></div>
                <div class="row">
                    <div class="col-md-7 form-group"><label class="small font-weight-bold">URL / Tautan</label><input type="text" name="tautan_url" id="pb_url" class="form-control form-control-sm" placeholder="https://..."></div>
                    <div class="col-md-5 form-group"><label class="small font-weight-bold">Penulis</label><input type="text" name="penulis" id="pb_penulis" class="form-control form-control-sm" value="Tim Humas Madrasah"></div>
                </div>
                <div class="form-group mb-0"><label class="small font-weight-bold">Catatan</label><textarea name="catatan" id="pb_catatan" rows="2" class="form-control form-control-sm"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-sm btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
<?php endif; ?>
<script>
function openPubModal(r){$('#formPub')[0].reset();if(r&&r.id){$('#pb_id').val(r.id);$('#pb_tgl').val(r.tanggal);$('#pb_kanal').val(r.kanal);$('#pb_status').val(r.status);$('#pb_judul').val(r.judul_konten);$('#pb_url').val(r.tautan_url||'');$('#pb_penulis').val(r.penulis||'');$('#pb_catatan').val(r.catatan||'');}else{$('#pb_id').val(0);}$('#modalPub').modal('show');}
$('#formPub').on('submit',function(e){e.preventDefault();$.post(base_url+'humas/save_publikasi',$(this).serialize(),function(res){if(res.status)location.reload();else alert(res.message);},'json');});
function deletePub(id){if(!confirm('Hapus publikasi ini?'))return;$.post(base_url+'humas/delete_publikasi',{id:id},function(res){if(res.status)location.reload();},'json');}
</script>
