<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-boxes text-primary mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('cbtruang') ?>" class="btn btn-sm btn-outline-secondary">Ruang CBT (<?= (int)$global_stats['ruang_cbt'] ?>)</a>
                    <a href="<?= base_url('sarpras/cetak_kir') ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-print mr-1"></i> Cetak KIR (Kartu Inventaris Ruangan)</a>
                    <?php if ($can_manage): ?><button type="button" class="btn btn-sm btn-primary" onclick="openInvModal()"><i class="fas fa-plus mr-1"></i> Tambah Aset / Barang</button><?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <div class="btn-group btn-group-sm">
                        <?php foreach (['' => 'Semua', 'ruang_bangunan' => 'Ruang/Gedung', 'elektronik_it' => 'IT & CBT', 'mebel' => 'Mebel', 'lab_peraga' => 'Lab/Peraga', 'buku_perpus' => 'Perpus'] as $k => $l): ?>
                            <a href="<?= $k === '' ? base_url('sarpras/inventaris') : base_url('sarpras/inventaris?kategori=' . $k) ?>" class="btn <?= $kategori_aktif === $k ? 'btn-primary' : 'btn-outline-secondary' ?>"><?= $l ?></a>
                        <?php endforeach; ?>
                    </div>
                    <div class="btn-group btn-group-sm">
                        <a href="<?= base_url('sarpras/inventaris') ?>" class="btn <?= $kondisi_aktif === '' ? 'btn-dark' : 'btn-outline-secondary' ?>">Semua Kondisi</a>
                        <a href="<?= base_url('sarpras/inventaris?kondisi=baik') ?>" class="btn <?= $kondisi_aktif === 'baik' ? 'btn-success' : 'btn-outline-secondary' ?>">Baik</a>
                        <a href="<?= base_url('sarpras/inventaris?kondisi=rusak_ringan') ?>" class="btn <?= $kondisi_aktif === 'rusak_ringan' ? 'btn-warning' : 'btn-outline-secondary' ?>">Rusak Ringan</a>
                        <a href="<?= base_url('sarpras/inventaris?kondisi=rusak_berat') ?>" class="btn <?= $kondisi_aktif === 'rusak_berat' ? 'btn-danger' : 'btn-outline-secondary' ?>">Rusak Berat</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0">
                            <thead><tr><th style="width:115px;">Kode Aset</th><th>Nama Barang &amp; Lokasi Ruang</th><th class="text-center" style="width:90px;">Jumlah</th><th style="width:155px;">Tahun, Sumber &amp; Nilai</th><th class="text-center" style="width:110px;">Kondisi</th><?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?></tr></thead>
                            <tbody>
                                <?php foreach ($inv_list as $i):
                                    $kCls = $i->kondisi === 'baik' ? 'badge-success' : ($i->kondisi === 'rusak_ringan' ? 'badge-warning' : 'badge-danger');
                                    $jsonI = htmlspecialchars(json_encode($i, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <tr>
                                        <td class="small font-weight-bold text-primary"><?= html_escape($i->kode_barang) ?></td>
                                        <td>
                                            <div class="font-weight-bold"><?= html_escape($i->nama_barang) ?></div>
                                            <div class="small text-muted"><i class="fas fa-door-open mr-1"></i><?= html_escape($i->lokasi_ruang) ?> &bull; <?= str_replace('_', ' ', html_escape($i->kategori)) ?></div>
                                            <?php if (!empty($i->keterangan)): ?><div class="small text-muted"><em><?= html_escape($i->keterangan) ?></em></div><?php endif; ?>
                                        </td>
                                        <td class="text-center font-weight-bold"><?= (int)$i->jumlah ?> <small class="text-muted"><?= html_escape($i->satuan) ?></small></td>
                                        <td class="small"><div><?= (int)$i->tahun_perolehan ?> &bull; <?= html_escape($i->sumber_dana) ?></div><div class="font-weight-bold text-success">Rp <?= number_format((float)$i->nilai_perolehan, 0, ',', '.') ?></div></td>
                                        <td class="text-center"><span class="badge <?= $kCls ?> text-uppercase"><?= str_replace('_', ' ', html_escape($i->kondisi)) ?></span></td>
                                        <?php if ($can_manage): ?><td class="text-center"><button type="button" class="btn btn-xs btn-warning mr-1" onclick='openInvModal(<?= $jsonI ?>)'><i class="fas fa-pencil-alt"></i></button><button type="button" class="btn btn-xs btn-danger" onclick="deleteInv(<?= (int)$i->id ?>)"><i class="fas fa-trash"></i></button></td><?php endif; ?>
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
<div class="modal fade" id="modalInv" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formInv" class="modal-content">
            <div class="modal-header"><h5 class="modal-title font-weight-bold">Data Aset &amp; Inventaris Madrasah</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="in_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Kode Barang / BMN *</label><input type="text" name="kode_barang" id="in_kode" class="form-control form-control-sm" required></div>
                    <div class="col-md-8 form-group"><label class="small font-weight-bold">Nama Barang / Fasilitas *</label><input type="text" name="nama_barang" id="in_nama" class="form-control form-control-sm" required></div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Kategori</label><select name="kategori" id="in_kat" class="form-control form-control-sm"><option value="ruang_bangunan">Ruang / Bangunan</option><option value="elektronik_it">Elektronik &amp; IT/CBT</option><option value="mebel">Mebelair</option><option value="lab_peraga">Alat Lab / Peraga</option><option value="buku_perpus">Buku Perpustakaan</option><option value="habis_pakai">Barang Habis Pakai</option></select></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Lokasi Ruang *</label><input type="text" name="lokasi_ruang" id="in_ruang" class="form-control form-control-sm" required></div>
                    <div class="col-md-2 form-group"><label class="small font-weight-bold">Jumlah</label><input type="number" name="jumlah" id="in_jml" class="form-control form-control-sm" value="1" min="1"></div>
                    <div class="col-md-2 form-group"><label class="small font-weight-bold">Satuan</label><input type="text" name="satuan" id="in_sat" class="form-control form-control-sm" value="Unit"></div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Tahun</label><input type="number" name="tahun_perolehan" id="in_thn" class="form-control form-control-sm" value="<?= date('Y') ?>"></div>
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Sumber Dana</label><input type="text" name="sumber_dana" id="in_sumber" class="form-control form-control-sm" value="BOS Madrasah"></div>
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Nilai Perolehan (Rp)</label><input type="number" name="nilai_perolehan" id="in_nilai" class="form-control form-control-sm" value="0"></div>
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Kondisi</label><select name="kondisi" id="in_knd" class="form-control form-control-sm"><option value="baik">Baik</option><option value="rusak_ringan">Rusak Ringan</option><option value="rusak_berat">Rusak Berat</option></select></div>
                </div>
                <div class="form-group mb-0"><label class="small font-weight-bold">Keterangan</label><textarea name="keterangan" id="in_ket" rows="2" class="form-control form-control-sm"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-sm btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
<?php endif; ?>
<script>
function openInvModal(r){$('#formInv')[0].reset();if(r&&r.id){$('#in_id').val(r.id);$('#in_kode').val(r.kode_barang);$('#in_nama').val(r.nama_barang);$('#in_kat').val(r.kategori);$('#in_ruang').val(r.lokasi_ruang);$('#in_jml').val(r.jumlah);$('#in_sat').val(r.satuan);$('#in_thn').val(r.tahun_perolehan);$('#in_sumber').val(r.sumber_dana);$('#in_nilai').val(r.nilai_perolehan);$('#in_knd').val(r.kondisi);$('#in_ket').val(r.keterangan||'');}else{$('#in_id').val(0);}$('#modalInv').modal('show');}
$('#formInv').on('submit',function(e){e.preventDefault();$.post(base_url+'sarpras/save_inventaris',$(this).serialize(),function(res){if(res.status)location.reload();else alert(res.message);},'json');});
function deleteInv(id){if(!confirm('Hapus aset ini?'))return;$.post(base_url+'sarpras/delete_inventaris',{id:id},function(res){if(res.status)location.reload();},'json');}
</script>
