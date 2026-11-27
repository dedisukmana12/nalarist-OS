<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-handshake text-primary mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('humas/cetak_proker') ?>" target="_blank" class="btn btn-sm btn-outline-primary"><i class="fas fa-print mr-1"></i> Cetak Program Kerja</a>
                    <?php if ($can_manage): ?><button type="button" class="btn btn-sm btn-primary" onclick="openHProkerModal()"><i class="fas fa-plus mr-1"></i> Tambah Program Kerja</button><?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-primary"><i class="fas fa-tasks"></i></span><div class="info-box-content"><span class="info-box-text">Program Kerja Humas</span><span class="info-box-number"><?= (int)$proker_stats['total'] ?> Program</span><small class="text-success">Realisasi rata-rata <?= (int)$proker_stats['avg_persen'] ?>%</small></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-success"><i class="fas fa-handshake"></i></span><div class="info-box-content"><span class="info-box-text">Kemitraan &amp; MoU Aktif</span><span class="info-box-number"><?= (int)$global_stats['mou_aktif'] ?> Mitra</span><small class="text-muted">Instansi, PTKIN, Pesantren</small></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-info"><i class="fas fa-bullhorn"></i></span><div class="info-box-content"><span class="info-box-text">Publikasi Terbit</span><span class="info-box-number"><?= (int)$global_stats['pub_terbit'] ?> Berita</span><small class="text-muted"><?= (int)$global_stats['post_total'] ?> Pengumuman NOS</small></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-warning"><i class="fas fa-address-book"></i></span><div class="info-box-content"><span class="info-box-text">Tamu Dinas &amp; PPID</span><span class="info-box-number"><?= (int)$global_stats['tamu_total'] + (int)$global_stats['ppid_total'] ?> Log</span><small class="text-muted">UU 14/2008 KIP</small></div></div></div>
            </div>

            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-pills nav-sm">
                        <?php
                        $tabs = ['' => 'Semua (' . (int)$proker_stats['total'] . ')', 'tahunan' => 'Tahunan', 'semester' => 'Semesteran', 'bulanan' => 'Bulanan', 'mingguan' => 'Mingguan', 'harian' => 'Harian'];
                        foreach ($tabs as $k => $lbl):
                            $url = $k === '' ? base_url('humas/proker') : base_url('humas/proker?siklus=' . $k);
                        ?>
                            <li class="nav-item mr-1"><a class="nav-link py-1 px-2 small <?= $siklus_aktif === $k ? 'active' : '' ?>" href="<?= $url ?>"><?= $lbl ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead><tr><th style="width:115px;">Siklus</th><th>Program Kerja &amp; Indikator Mutu</th><th style="width:165px;">Regulasi Acuan</th><th style="width:140px;">Waktu &amp; PIC</th><th style="width:130px;">Realisasi</th><?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?></tr></thead>
                            <tbody>
                                <?php foreach ($proker_list as $p): $pct = (int)$p->realisasi_persen; $jsonP = htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>
                                    <tr>
                                        <td><span class="badge badge-primary text-uppercase"><?= html_escape($p->siklus) ?></span><div class="small text-muted mt-1"><?= html_escape($p->bidang) ?></div></td>
                                        <td><div class="font-weight-bold"><?= html_escape($p->nama_program) ?></div><div class="small text-muted mt-1"><strong>KPI:</strong> <?= html_escape($p->indikator_mutu ?: '-') ?></div></td>
                                        <td class="small"><?= html_escape($p->regulasi_acuan ?: '-') ?></td>
                                        <td class="small"><div><?= html_escape($p->target_waktu ?: '-') ?></div><div class="text-muted"><?= html_escape($p->pic_nama ?: '-') ?></div></td>
                                        <td><div class="d-flex justify-content-between small mb-1"><span class="badge <?= $p->status === 'selesai' ? 'badge-success' : 'badge-info' ?>"><?= html_escape($p->status) ?></span><strong><?= $pct ?>%</strong></div><div class="progress progress-xs" style="height:6px;"><div class="progress-bar <?= $pct >= 100 ? 'bg-success' : 'bg-primary' ?>" style="width:<?= $pct ?>%;"></div></div></td>
                                        <?php if ($can_manage): ?><td class="text-center"><button type="button" class="btn btn-xs btn-warning mr-1" onclick='openHProkerModal(<?= $jsonP ?>)'><i class="fas fa-pencil-alt"></i></button><button type="button" class="btn btn-xs btn-danger" onclick="deleteHProker(<?= (int)$p->id ?>)"><i class="fas fa-trash"></i></button></td><?php endif; ?>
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
<div class="modal fade" id="modalHProker" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formHProker" class="modal-content">
            <div class="modal-header"><h5 class="modal-title font-weight-bold">Program Kerja Humas</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <input type="hidden" name="id" id="hp_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Siklus</label><select name="siklus" id="hp_siklus" class="form-control form-control-sm"><option value="tahunan">Tahunan</option><option value="semester" selected>Semesteran</option><option value="bulanan">Bulanan</option><option value="mingguan">Mingguan</option><option value="harian">Harian</option></select></div>
                    <div class="col-md-5 form-group"><label class="small font-weight-bold">Bidang</label><input type="text" name="bidang" id="hp_bidang" class="form-control form-control-sm" required></div>
                    <div class="col-md-3 form-group"><label class="small font-weight-bold">Realisasi %</label><input type="number" name="realisasi_persen" id="hp_persen" class="form-control form-control-sm" min="0" max="100" value="0"></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Nama Program *</label><input type="text" name="nama_program" id="hp_nama" class="form-control form-control-sm" required></div>
                <div class="row">
                    <div class="col-md-6 form-group"><label class="small font-weight-bold">Indikator Mutu (KPI)</label><input type="text" name="indikator_mutu" id="hp_kpi" class="form-control form-control-sm"></div>
                    <div class="col-md-6 form-group"><label class="small font-weight-bold">Regulasi Acuan</label><input type="text" name="regulasi_acuan" id="hp_reg" class="form-control form-control-sm" placeholder="PMA 16/2020 / UU 14/2008"></div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Target Waktu</label><input type="text" name="target_waktu" id="hp_waktu" class="form-control form-control-sm"></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">PIC</label><input type="text" name="pic_nama" id="hp_pic" class="form-control form-control-sm" value="Wakil Kepala Humas"></div>
                    <div class="col-md-4 form-group"><label class="small font-weight-bold">Status</label><select name="status" id="hp_status" class="form-control form-control-sm"><option value="belum">Belum</option><option value="berjalan">Berjalan</option><option value="selesai">Selesai</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-sm btn-primary">Simpan</button></div>
        </form>
    </div>
</div>
<?php endif; ?>
<script>
function openHProkerModal(r){$('#formHProker')[0].reset();if(r&&r.id){$('#hp_id').val(r.id);$('#hp_siklus').val(r.siklus);$('#hp_bidang').val(r.bidang);$('#hp_persen').val(r.realisasi_persen);$('#hp_nama').val(r.nama_program);$('#hp_kpi').val(r.indikator_mutu||'');$('#hp_reg').val(r.regulasi_acuan||'');$('#hp_waktu').val(r.target_waktu||'');$('#hp_pic').val(r.pic_nama||'');$('#hp_status').val(r.status);}else{$('#hp_id').val(0);}$('#modalHProker').modal('show');}
$('#formHProker').on('submit',function(e){e.preventDefault();$.post(base_url+'humas/save_proker',$(this).serialize(),function(res){if(res.status)location.reload();else alert(res.message);},'json');});
function deleteHProker(id){if(!confirm('Hapus program ini?'))return;$.post(base_url+'humas/delete_proker',{id:id},function(res){if(res.status)location.reload();},'json');}
</script>
