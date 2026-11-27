<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-user-friends text-primary mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('kesiswaan/cetak_proker') ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-print mr-1"></i> Cetak Program Kerja
                    </a>
                    <?php if ($can_manage): ?>
                        <button type="button" class="btn btn-sm btn-primary" onclick="openKProkerModal()">
                            <i class="fas fa-plus mr-1"></i> Tambah Program Kerja
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Regulasi Banner -->
            <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between py-2 px-3 mb-3" style="gap:0.5rem;">
                <div class="small">
                    <span class="badge badge-primary mr-1">Regulasi Kesiswaan 2025/2026</span>
                    <strong>KBC 6077/2025</strong> &bull;
                    <strong>OMI 4657/2025</strong> (KSM &amp; MYRES) &bull;
                    <strong>PIP 60/2025</strong> &bull;
                    <strong>PMA 73/2022 &amp; 46/2023</strong> (TPPK) &bull;
                    <strong>Permendikdasmen 11/2025</strong>
                </div>
                <span class="badge badge-success">TA <?= html_escape($tp_active->tahun ?? '-') ?></span>
            </div>

            <!-- 4 KPI Cards -->
            <div class="row">
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-primary"><i class="fas fa-tasks"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Program Kesiswaan</span>
                            <span class="info-box-number"><?= (int)$proker_stats['total'] ?> Program</span>
                            <small class="text-success">Rata-rata realisasi <?= (int)$proker_stats['avg_persen'] ?>%</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-user-graduate"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Siswa Aktif &amp; PPDB</span>
                            <span class="info-box-number"><?= (int)$global_stats['siswa_aktif'] ?> Siswa</span>
                            <small class="text-muted">PPDB: <?= (int)$global_stats['ppdb']['total'] ?> Pendaftar</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-warning"><i class="fas fa-shield-alt"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Disiplin &amp; Layanan BK</span>
                            <span class="info-box-number"><?= (int)$global_stats['disiplin_total'] ?> Catatan</span>
                            <small class="text-muted"><?= (int)$global_stats['bk_total'] ?> Tindak Lanjut BK</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-award"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Ekskul &amp; Alumni</span>
                            <span class="info-box-number"><?= (int)$global_stats['ekstra_total'] ?> Ekskul</span>
                            <small class="text-muted"><?= (int)$global_stats['alumni_total'] ?> Alumni Terdata</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter Siklus + Tabel Program Kerja -->
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <ul class="nav nav-pills nav-sm">
                        <?php
                        $tabs = [
                            ''         => 'Semua (' . (int)$proker_stats['total'] . ')',
                            'tahunan'  => 'Tahunan (' . (int)$proker_stats['by_siklus']['tahunan'] . ')',
                            'semester' => 'Semesteran (' . (int)$proker_stats['by_siklus']['semester'] . ')',
                            'bulanan'  => 'Bulanan (' . (int)$proker_stats['by_siklus']['bulanan'] . ')',
                            'mingguan' => 'Mingguan (' . (int)$proker_stats['by_siklus']['mingguan'] . ')',
                            'harian'   => 'Harian (' . (int)$proker_stats['by_siklus']['harian'] . ')',
                        ];
                        foreach ($tabs as $key => $label):
                            $active = ($siklus_aktif === $key) ? 'active' : '';
                            $url = $key === '' ? base_url('kesiswaan/proker') : base_url('kesiswaan/proker?siklus=' . $key);
                        ?>
                            <li class="nav-item mr-1 mb-1">
                                <a class="nav-link py-1 px-2 small <?= $active ?>" href="<?= $url ?>"><?= $label ?></a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 115px;">Siklus</th>
                                    <th>Program Kerja &amp; Indikator Mutu</th>
                                    <th style="width: 170px;">Regulasi Acuan</th>
                                    <th style="width: 145px;">Waktu &amp; PIC</th>
                                    <th style="width: 140px;">Realisasi</th>
                                    <?php if ($can_manage): ?><th class="text-center" style="width: 85px;">Aksi</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($proker_list)): ?>
                                    <tr><td colspan="<?= $can_manage ? 6 : 5 ?>" class="text-center py-4 text-muted">Belum ada program kerja pada siklus ini.</td></tr>
                                <?php else:
                                    $siklusBadge = ['tahunan' => 'badge-primary', 'semester' => 'badge-info', 'bulanan' => 'badge-warning', 'mingguan' => 'badge-secondary', 'harian' => 'badge-success'];
                                    $statusBadge = ['selesai' => ['badge-success', 'Selesai'], 'berjalan' => ['badge-primary', 'Berjalan'], 'tertunda' => ['badge-danger', 'Tertunda'], 'belum' => ['badge-secondary', 'Belum']];
                                    foreach ($proker_list as $p):
                                        $sb = $statusBadge[$p->status] ?? ['badge-secondary', $p->status];
                                        $pct = (int)$p->realisasi_persen;
                                        $barCls = $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-primary' : 'bg-warning');
                                        $jsonRow = htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <tr>
                                        <td>
                                            <span class="badge <?= $siklusBadge[$p->siklus] ?? 'badge-secondary' ?> text-uppercase"><?= html_escape($p->siklus) ?></span>
                                            <div class="small text-muted mt-1"><?= html_escape($p->bidang) ?></div>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold"><?= html_escape($p->nama_program) ?></div>
                                            <?php if (!empty($p->indikator_mutu)): ?>
                                                <div class="small text-muted mt-1"><i class="fas fa-bullseye text-success mr-1"></i><strong>KPI:</strong> <?= html_escape($p->indikator_mutu) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($p->catatan)): ?>
                                                <div class="small text-muted"><em><?= html_escape($p->catatan) ?></em></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small"><?= html_escape($p->regulasi_acuan ?: '-') ?></td>
                                        <td class="small">
                                            <div><i class="far fa-calendar-alt mr-1 text-muted"></i><?= html_escape($p->target_waktu ?: '-') ?></div>
                                            <div class="text-muted mt-1"><i class="far fa-user mr-1"></i><?= html_escape($p->pic_nama ?: '-') ?></div>
                                        </td>
                                        <td>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge <?= $sb[0] ?>"><?= $sb[1] ?></span>
                                                <small class="font-weight-bold"><?= $pct ?>%</small>
                                            </div>
                                            <div class="progress progress-xs" style="height: 6px;">
                                                <div class="progress-bar <?= $barCls ?>" style="width: <?= $pct ?>%;"></div>
                                            </div>
                                        </td>
                                        <?php if ($can_manage): ?>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openKProkerModal(<?= $jsonRow ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                <button type="button" class="btn btn-xs btn-danger" onclick="deleteKProker(<?= (int)$p->id ?>)"><i class="fas fa-trash"></i></button>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<?php if ($can_manage): ?>
<div class="modal fade" id="modalKProker" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formKProker" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalKProkerTitle">Tambah Program Kerja Kesiswaan</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="kp_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Siklus *</label>
                        <select name="siklus" id="kp_siklus" class="form-control form-control-sm" required>
                            <option value="tahunan">Tahunan</option>
                            <option value="semester" selected>Semesteran</option>
                            <option value="bulanan">Bulanan</option>
                            <option value="mingguan">Mingguan</option>
                            <option value="harian">Harian</option>
                        </select>
                    </div>
                    <div class="col-md-5 form-group">
                        <label class="small font-weight-bold">Bidang *</label>
                        <input type="text" name="bidang" id="kp_bidang" class="form-control form-control-sm" placeholder="mis. OSIM / OMI / TPPK / PIP" required>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Urutan</label>
                        <input type="number" name="urutan" id="kp_urutan" class="form-control form-control-sm" value="1" min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Nama Program Kerja *</label>
                    <input type="text" name="nama_program" id="kp_nama" class="form-control form-control-sm" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Tujuan Program</label>
                    <textarea name="tujuan" id="kp_tujuan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Indikator Mutu (KPI)</label>
                        <input type="text" name="indikator_mutu" id="kp_indikator" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Regulasi Acuan</label>
                        <input type="text" name="regulasi_acuan" id="kp_regulasi" class="form-control form-control-sm" placeholder="mis. OMI 4657/2025 / PMA 73/2022">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Target Waktu</label>
                        <input type="text" name="target_waktu" id="kp_waktu" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">PIC</label>
                        <input type="text" name="pic_nama" id="kp_pic" class="form-control form-control-sm" value="Wakil Kepala Kesiswaan">
                    </div>
                    <div class="col-md-2 form-group">
                        <label class="small font-weight-bold">Status</label>
                        <select name="status" id="kp_status" class="form-control form-control-sm">
                            <option value="belum">Belum</option>
                            <option value="berjalan">Berjalan</option>
                            <option value="selesai">Selesai</option>
                            <option value="tertunda">Tertunda</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label class="small font-weight-bold">Realisasi %</label>
                        <input type="number" name="realisasi_persen" id="kp_persen" class="form-control form-control-sm" value="0" min="0" max="100">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan</label>
                    <textarea name="catatan" id="kp_catatan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save mr-1"></i> Simpan</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openKProkerModal(row) {
    $('#formKProker')[0].reset();
    if (row && row.id) {
        $('#modalKProkerTitle').text('Edit Program Kerja Kesiswaan');
        $('#kp_id').val(row.id);
        $('#kp_siklus').val(row.siklus);
        $('#kp_bidang').val(row.bidang);
        $('#kp_urutan').val(row.urutan);
        $('#kp_nama').val(row.nama_program);
        $('#kp_tujuan').val(row.tujuan || '');
        $('#kp_indikator').val(row.indikator_mutu || '');
        $('#kp_regulasi').val(row.regulasi_acuan || '');
        $('#kp_waktu').val(row.target_waktu || '');
        $('#kp_pic').val(row.pic_nama || '');
        $('#kp_status').val(row.status || 'belum');
        $('#kp_persen').val(row.realisasi_persen || 0);
        $('#kp_catatan').val(row.catatan || '');
    } else {
        $('#modalKProkerTitle').text('Tambah Program Kerja Kesiswaan');
        $('#kp_id').val(0);
    }
    $('#modalKProker').modal('show');
}
$('#formKProker').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kesiswaan/save_proker', $(this).serialize(), function(res) {
        if (res.status) { $('#modalKProker').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});
function deleteKProker(id) {
    if (!confirm('Hapus program kerja ini?')) return;
    $.post(base_url + 'kesiswaan/delete_proker', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}
</script>
