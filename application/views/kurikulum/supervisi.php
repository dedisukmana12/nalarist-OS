<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-chalkboard-teacher text-primary mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('kurikulum/cetak_supervisi') ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-print mr-1"></i> Cetak Rekap Supervisi
                    </a>
                    <?php if ($can_verify): ?>
                        <button type="button" class="btn btn-sm btn-outline-success" onclick="openMgmpModal()">
                            <i class="fas fa-users mr-1"></i> Catat Kegiatan MGMP/Kombel
                        </button>
                        <button type="button" class="btn btn-sm btn-primary" onclick="openSupModal()">
                            <i class="fas fa-plus mr-1"></i> Jadwalkan / Input Supervisi
                        </button>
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
                        <span class="info-box-icon bg-primary"><i class="fas fa-clipboard-check"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Supervisi</span>
                            <span class="info-box-number"><?= (int)$sup_stats['total'] ?> Sesi</span>
                            <small class="text-muted"><?= (int)$sup_stats['terjadwal'] ?> Terjadwal</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Supervisi Selesai</span>
                            <span class="info-box-number"><?= (int)$sup_stats['selesai'] ?> Guru</span>
                            <small class="text-success">Sudah diobservasi &amp; dibina</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-star"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Rata-Rata Mutu KBM</span>
                            <span class="info-box-number"><?= number_format((float)$sup_stats['avg_nilai'], 1) ?></span>
                            <small class="text-muted">Skala 0–100 (DL &amp; KBC)</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-warning"><i class="fas fa-users-cog"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">MGMP / Kombel / IHT</span>
                            <span class="info-box-number"><?= (int)$sup_stats['total_mgmp'] ?> Kegiatan</span>
                            <small class="text-muted">Pengembangan profesi guru</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header p-2">
                    <ul class="nav nav-pills">
                        <li class="nav-item">
                            <a class="nav-link <?= $tab_aktif === 'supervisi' ? 'active' : '' ?>" href="<?= base_url('kurikulum/supervisi?tab=supervisi') ?>">
                                <i class="fas fa-search-plus mr-1"></i> Supervisi Akademik (Deep Learning &amp; KBC)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= $tab_aktif === 'mgmp' ? 'active' : '' ?>" href="<?= base_url('kurikulum/supervisi?tab=mgmp') ?>">
                                <i class="fas fa-users mr-1"></i> Log MGMP Internal / Kombel / IHT (<?= count($mgmp_list) ?>)
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <?php if ($tab_aktif === 'supervisi'): ?>
                        <div class="mb-3">
                            <div class="btn-group btn-group-sm">
                                <a href="<?= base_url('kurikulum/supervisi?tab=supervisi') ?>" class="btn <?= $status_aktif === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua</a>
                                <a href="<?= base_url('kurikulum/supervisi?tab=supervisi&status=selesai') ?>" class="btn <?= $status_aktif === 'selesai' ? 'btn-success' : 'btn-outline-secondary' ?>">Selesai</a>
                                <a href="<?= base_url('kurikulum/supervisi?tab=supervisi&status=terjadwal') ?>" class="btn <?= $status_aktif === 'terjadwal' ? 'btn-warning' : 'btn-outline-secondary' ?>">Terjadwal</a>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th style="width:110px;">Tanggal &amp; Tahap</th>
                                        <th>Guru, Mapel &amp; Supervisor</th>
                                        <th class="text-center" style="width:210px;">Skor 4 Aspek (Per / DL / KBC / Ase)</th>
                                        <th class="text-center" style="width:120px;">Nilai &amp; Predikat</th>
                                        <th>Catatan Pembinaan &amp; Tindak Lanjut</th>
                                        <?php if ($can_verify): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($supervisi_list)): ?>
                                        <tr><td colspan="<?= $can_verify ? 6 : 5 ?>" class="text-center py-4 text-muted">Belum ada data supervisi akademik.</td></tr>
                                    <?php else:
                                        $tahapLabel = [
                                            'pra_observasi'   => ['badge-secondary', 'Pra-Observasi'],
                                            'observasi_kelas' => ['badge-info', 'Observasi Kelas'],
                                            'pasca_observasi' => ['badge-success', 'Pasca-Observasi'],
                                        ];
                                        foreach ($supervisi_list as $sp):
                                            $tl = $tahapLabel[$sp->tahap] ?? ['badge-secondary', $sp->tahap];
                                            $predBadge = $sp->predikat === 'Amat Baik' ? 'badge-success' : ($sp->predikat === 'Baik' ? 'badge-primary' : ($sp->predikat === 'Cukup' ? 'badge-warning' : 'badge-secondary'));
                                            $jsonSp = htmlspecialchars(json_encode($sp, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    ?>
                                        <tr>
                                            <td class="small">
                                                <div class="font-weight-bold"><?= date('d/m/Y', strtotime($sp->tanggal)) ?></div>
                                                <span class="badge <?= $tl[0] ?> mt-1"><?= $tl[1] ?></span>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($sp->nama_guru) ?></div>
                                                <div class="small text-muted">
                                                    <?= html_escape($sp->nama_mapel ?: '-') ?> &bull; Kelas <?= html_escape($sp->kelas_observasi ?: '-') ?>
                                                </div>
                                                <div class="small text-muted"><i class="fas fa-user-tie mr-1"></i>Supervisor: <?= html_escape($sp->supervisor_nama) ?></div>
                                            </td>
                                            <td class="text-center small">
                                                <?php if ($sp->status === 'selesai'): ?>
                                                    <span class="badge badge-light border mr-1" title="Perencanaan">P: <?= (int)$sp->skor_perencanaan ?></span>
                                                    <span class="badge badge-light border mr-1" title="Deep Learning">DL: <?= (int)$sp->skor_deep_learning ?></span>
                                                    <span class="badge badge-light border mr-1" title="Insersi KBC">KBC: <?= (int)$sp->skor_kbc ?></span>
                                                    <span class="badge badge-light border" title="Asesmen">A: <?= (int)$sp->skor_asesmen ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted font-italic">Menunggu observasi</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($sp->status === 'selesai'): ?>
                                                    <div class="font-weight-bold text-primary" style="font-size:1.05rem;"><?= number_format((float)$sp->nilai_akhir, 1) ?></div>
                                                    <span class="badge <?= $predBadge ?>"><?= html_escape($sp->predikat) ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Terjadwal</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small">
                                                <?php if (!empty($sp->catatan_pembinaan)): ?>
                                                    <div><strong>Catatan:</strong> <?= html_escape($sp->catatan_pembinaan) ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($sp->tindak_lanjut)): ?>
                                                    <div class="text-success mt-1"><i class="fas fa-arrow-right mr-1"></i><strong>RTL:</strong> <?= html_escape($sp->tindak_lanjut) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <?php if ($can_verify): ?>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openSupModal(<?= $jsonSp ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                    <button type="button" class="btn btn-xs btn-danger" onclick="deleteSup(<?= (int)$sp->id ?>)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php else: ?>
                        <!-- TAB 2: LOG MGMP / KOMBEL / IHT -->
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:125px;">Tanggal &amp; Jenis</th>
                                        <th style="width:26%;">Topik &amp; Pemateri</th>
                                        <th class="text-center" style="width:80px;">Peserta</th>
                                        <th>Notulen &amp; Rencana Tindak Lanjut</th>
                                        <?php if ($can_verify): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($mgmp_list)): ?>
                                        <tr><td colspan="<?= $can_verify ? 5 : 4 ?>" class="text-center py-4 text-muted">Belum ada catatan kegiatan MGMP / Kombel.</td></tr>
                                    <?php else:
                                        $jBadge = [
                                            'iht_workshop'    => ['badge-primary', 'IHT / Workshop'],
                                            'kombel'          => ['badge-success', 'Komunitas Belajar'],
                                            'mgmp_internal'   => ['badge-info', 'MGMP Internal'],
                                            'rakor_kurikulum' => ['badge-warning', 'Rakor Kurikulum'],
                                        ];
                                        foreach ($mgmp_list as $m):
                                            $jb = $jBadge[$m->jenis] ?? ['badge-secondary', $m->jenis];
                                            $jsonM = htmlspecialchars(json_encode($m, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    ?>
                                        <tr>
                                            <td class="small">
                                                <div class="font-weight-bold"><?= date('d/m/Y', strtotime($m->tanggal)) ?></div>
                                                <span class="badge <?= $jb[0] ?> mt-1"><?= $jb[1] ?></span>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($m->topik) ?></div>
                                                <div class="small text-muted mt-1"><i class="fas fa-microphone mr-1"></i><?= html_escape($m->pemateri ?: '-') ?></div>
                                            </td>
                                            <td class="text-center font-weight-bold"><?= (int)$m->jumlah_peserta ?></td>
                                            <td class="small">
                                                <div><?= html_escape($m->notulen ?: '-') ?></div>
                                                <?php if (!empty($m->rencana_tindak_lanjut)): ?>
                                                    <div class="text-primary mt-1"><strong>RTL:</strong> <?= html_escape($m->rencana_tindak_lanjut) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <?php if ($can_verify): ?>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openMgmpModal(<?= $jsonM ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                    <button type="button" class="btn btn-xs btn-danger" onclick="deleteMgmp(<?= (int)$m->id ?>)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<?php if ($can_verify): ?>
<!-- Modal Supervisi -->
<div class="modal fade" id="modalSup" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formSup" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalSupTitle">Jadwalkan / Input Supervisi Akademik</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="sp_id" value="0">
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label class="small font-weight-bold">Guru yang Disupervisi *</label>
                        <select name="id_guru" id="sp_guru" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Guru --</option>
                            <?php foreach ($guru_list as $g): ?>
                                <option value="<?= (int)$g->id_guru ?>"><?= html_escape($g->nama_guru) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Mata Pelajaran</label>
                        <select name="id_mapel" id="sp_mapel" class="form-control form-control-sm">
                            <option value="">-- Pilih Mapel --</option>
                            <?php foreach ($mapel_list as $m): ?>
                                <option value="<?= (int)$m->id_mapel ?>"><?= html_escape($m->nama_mapel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Kelas Observasi</label>
                        <input type="text" name="kelas_observasi" id="sp_kelas" class="form-control form-control-sm" placeholder="mis. X-A">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Supervisor</label>
                        <input type="text" name="supervisor_nama" id="sp_supervisor" class="form-control form-control-sm" value="Wakil Kepala Kurikulum">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Tanggal</label>
                        <input type="date" name="tanggal" id="sp_tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Tahap</label>
                        <select name="tahap" id="sp_tahap" class="form-control form-control-sm">
                            <option value="pra_observasi">Pra-Observasi</option>
                            <option value="observasi_kelas">Observasi Kelas</option>
                            <option value="pasca_observasi">Pasca-Observasi</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label class="small font-weight-bold">Status</label>
                        <select name="status" id="sp_status" class="form-control form-control-sm">
                            <option value="terjadwal">Terjadwal</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Skor Perencanaan (0–100)</label>
                        <input type="number" name="skor_perencanaan" id="sp_sper" class="form-control form-control-sm" min="0" max="100" value="0">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Skor Deep Learning (0–100)</label>
                        <input type="number" name="skor_deep_learning" id="sp_sdl" class="form-control form-control-sm" min="0" max="100" value="0">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Skor Insersi KBC (0–100)</label>
                        <input type="number" name="skor_kbc" id="sp_skbc" class="form-control form-control-sm" min="0" max="100" value="0">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Skor Asesmen (0–100)</label>
                        <input type="number" name="skor_asesmen" id="sp_sase" class="form-control form-control-sm" min="0" max="100" value="0">
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Catatan Pembinaan / Umpan Balik</label>
                    <textarea name="catatan_pembinaan" id="sp_catatan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Rencana Tindak Lanjut (Coaching / Kombel)</label>
                    <textarea name="tindak_lanjut" id="sp_rtl" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save mr-1"></i> Simpan Supervisi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal MGMP / Kombel -->
<div class="modal fade" id="modalMgmp" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formMgmp" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalMgmpTitle">Catat Kegiatan MGMP / Kombel / IHT</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="mg_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Tanggal *</label>
                        <input type="date" name="tanggal" id="mg_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-5 form-group">
                        <label class="small font-weight-bold">Jenis Kegiatan *</label>
                        <select name="jenis" id="mg_jenis" class="form-control form-control-sm" required>
                            <option value="kombel">Komunitas Belajar (Kombel)</option>
                            <option value="mgmp_internal">MGMP Internal Madrasah</option>
                            <option value="iht_workshop">IHT / Workshop Kurikulum</option>
                            <option value="rakor_kurikulum">Rakor Bulanan Kurikulum</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Jumlah Peserta</label>
                        <input type="number" name="jumlah_peserta" id="mg_peserta" class="form-control form-control-sm" min="0" value="20">
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Topik / Agenda Kegiatan *</label>
                    <input type="text" name="topik" id="mg_topik" class="form-control form-control-sm" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Pemateri / Narasumber</label>
                    <input type="text" name="pemateri" id="mg_pemateri" class="form-control form-control-sm">
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Ringkasan Notulen</label>
                    <textarea name="notulen" id="mg_notulen" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Rencana Tindak Lanjut</label>
                    <textarea name="rencana_tindak_lanjut" id="mg_rtl" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save mr-1"></i> Simpan Kegiatan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openSupModal(row) {
    $('#formSup')[0].reset();
    if (row && row.id) {
        $('#modalSupTitle').text('Edit Data Supervisi Akademik');
        $('#sp_id').val(row.id);
        $('#sp_guru').val(row.id_guru);
        $('#sp_mapel').val(row.id_mapel || '');
        $('#sp_kelas').val(row.kelas_observasi || '');
        $('#sp_supervisor').val(row.supervisor_nama || 'Wakil Kepala Kurikulum');
        $('#sp_tanggal').val(row.tanggal);
        $('#sp_tahap').val(row.tahap);
        $('#sp_status').val(row.status);
        $('#sp_sper').val(row.skor_perencanaan || 0);
        $('#sp_sdl').val(row.skor_deep_learning || 0);
        $('#sp_skbc').val(row.skor_kbc || 0);
        $('#sp_sase').val(row.skor_asesmen || 0);
        $('#sp_catatan').val(row.catatan_pembinaan || '');
        $('#sp_rtl').val(row.tindak_lanjut || '');
    } else {
        $('#modalSupTitle').text('Jadwalkan / Input Supervisi Akademik');
        $('#sp_id').val(0);
    }
    $('#modalSup').modal('show');
}

$('#formSup').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kurikulum/save_supervisi', $(this).serialize(), function(res) {
        if (res.status) { $('#modalSup').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});

function deleteSup(id) {
    if (!confirm('Hapus data supervisi ini?')) return;
    $.post(base_url + 'kurikulum/delete_supervisi', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}

function openMgmpModal(row) {
    $('#formMgmp')[0].reset();
    if (row && row.id) {
        $('#modalMgmpTitle').text('Edit Kegiatan MGMP / Kombel');
        $('#mg_id').val(row.id);
        $('#mg_tgl').val(row.tanggal);
        $('#mg_jenis').val(row.jenis);
        $('#mg_peserta').val(row.jumlah_peserta || 0);
        $('#mg_topik').val(row.topik);
        $('#mg_pemateri').val(row.pemateri || '');
        $('#mg_notulen').val(row.notulen || '');
        $('#mg_rtl').val(row.rencana_tindak_lanjut || '');
    } else {
        $('#modalMgmpTitle').text('Catat Kegiatan MGMP / Kombel / IHT');
        $('#mg_id').val(0);
    }
    $('#modalMgmp').modal('show');
}

$('#formMgmp').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kurikulum/save_mgmp', $(this).serialize(), function(res) {
        if (res.status) { $('#modalMgmp').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});

function deleteMgmp(id) {
    if (!confirm('Hapus catatan kegiatan ini?')) return;
    $.post(base_url + 'kurikulum/delete_mgmp', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}
</script>
