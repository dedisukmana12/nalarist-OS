<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-users-cog text-primary mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('komunikasi') ?>" class="btn btn-sm btn-outline-success"><i class="fas fa-comments mr-1"></i> Portal Komunikasi Ortu (<?= (int)$global_stats['ortu_threads'] ?>)</a>
                    <?php if ($can_manage): ?><button type="button" class="btn btn-sm btn-primary" onclick="openKomiteModal()"><i class="fas fa-plus mr-1"></i> Tambah Data Komite/Aspirasi</button><?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header p-2">
                    <ul class="nav nav-pills">
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'pengurus' ? 'active' : '' ?>" href="<?= base_url('humas/komite?tab=pengurus') ?>">Pengurus Komite (<?= (int)$global_stats['komite_pengurus'] ?>)</a></li>
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'rapat' ? 'active' : '' ?>" href="<?= base_url('humas/komite?tab=rapat') ?>">Notulen Rapat Komite (<?= (int)$global_stats['komite_rapat'] ?>)</a></li>
                        <li class="nav-item"><a class="nav-link <?= $tab_aktif === 'aspirasi' ? 'active' : '' ?>" href="<?= base_url('humas/komite?tab=aspirasi') ?>">Aspirasi &amp; Saran Wali Murid (<?= (int)$global_stats['komite_aspirasi'] ?>)</a></li>
                    </ul>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead><tr><th style="width:110px;">Tanggal</th><th><?= $tab_aktif === 'pengurus' ? 'Nama Pengurus & Unsur' : 'Agenda / Aspirasi' ?></th><th>Uraian &amp; Tindak Lanjut</th><th class="text-center" style="width:100px;">Status</th><?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?></tr></thead>
                            <tbody>
                                <?php foreach ($komite_list as $k): $jsonK = htmlspecialchars(json_encode($k, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                    <tr>
                                        <td class="small font-weight-bold"><?= !empty($k->tanggal) ? date('d/m/Y', strtotime($k->tanggal)) : '-' ?></td>
                                        <td><div class="font-weight-bold"><?= html_escape($k->nama_atau_agenda) ?></div><div class="small text-primary"><?= html_escape($k->jabatan_atau_pengirim ?: '-') ?></div></td>
                                        <td class="small"><div><?= html_escape($k->uraian ?: '-') ?></div><?php if (!empty($k->tindak_lanjut)): ?><div class="text-success mt-1"><strong>RTL:</strong> <?= html_escape($k->tindak_lanjut) ?></div><?php endif; ?></td>
                                        <td class="text-center"><span class="badge <?= $k->status === 'selesai' || $k->status === 'aktif' ? 'badge-success' : 'badge-warning' ?> text-uppercase"><?= html_escape($k->status) ?></span></td>
                                        <?php if ($can_manage): ?><td class="text-center"><button type="button" class="btn btn-xs btn-warning mr-1" onclick='openKomiteModal(<?= $jsonK ?>)'><i class="fas fa-pencil-alt"></i></button><button type="button" class="btn btn-xs btn-danger" onclick="deleteKomite(<?= (int)$k->id ?>)"><i class="fas fa-trash"></i></button></td><?php endif; ?>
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
<div class="modal fade" id="modalKomite" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formKomite" class="modal-content">
            <div class="modal-header"><h5 class="modal-title font-weight-bold">Data Komite Madrasah / Aspirasi</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="km_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Kategori *</label><select name="jenis" id="km_jenis" class="form-control form-control-sm"><option value="pengurus">Pengurus Komite</option><option value="rapat">Notulen Rapat Komite</option><option value="aspirasi">Aspirasi / Saran Ortu</option></select></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Tanggal</label><input type="date" name="tanggal" id="km_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>"></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Status</label><select name="status" id="km_status" class="form-control form-control-sm"><option value="aktif">Aktif</option><option value="diproses">Diproses</option><option value="selesai">Selesai</option></select></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Nama Pengurus / Agenda Rapat / Isi Aspirasi *</label><input type="text" name="nama_atau_agenda" id="km_nama" class="form-control form-control-sm" required></div>
                <div class="form-group"><label class="small font-weight-bold">Jabatan &amp; Unsur / Pengirim Aspirasi</label><input type="text" name="jabatan_atau_pengirim" id="km_jab" class="form-control form-control-sm"></div>
                <div class="form-group"><label class="small font-weight-bold">Uraian</label><textarea name="uraian" id="km_uraian" rows="2" class="form-control form-control-sm"></textarea></div>
                <div class="form-group mb-0"><label class="small font-weight-bold">Tindak Lanjut</label><textarea name="tindak_lanjut" id="km_rtl" rows="2" class="form-control form-control-sm"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-sm btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
<?php endif; ?>
<script>
function openKomiteModal(r){$('#formKomite')[0].reset();if(r&&r.id){$('#km_id').val(r.id);$('#km_jenis').val(r.jenis);$('#km_tgl').val(r.tanggal);$('#km_status').val(r.status);$('#km_nama').val(r.nama_atau_agenda);$('#km_jab').val(r.jabatan_atau_pengirim||'');$('#km_uraian').val(r.uraian||'');$('#km_rtl').val(r.tindak_lanjut||'');}else{$('#km_id').val(0);$('#km_jenis').val('<?= html_escape($tab_aktif) ?>');}$('#modalKomite').modal('show');}
$('#formKomite').on('submit',function(e){e.preventDefault();$.post(base_url+'humas/save_komite',$(this).serialize(),function(res){if(res.status)location.reload();else alert(res.message);},'json');});
function deleteKomite(id){if(!confirm('Hapus data ini?'))return;$.post(base_url+'humas/delete_komite',{id:id},function(res){if(res.status)location.reload();},'json');}
</script>
