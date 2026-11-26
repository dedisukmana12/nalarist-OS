<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-trophy text-warning mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <?php if ($can_manage): ?>
                    <button type="button" class="btn btn-sm btn-primary" onclick="openPrestasiModal()">
                        <i class="fas fa-plus mr-1"></i> Tambah Delegasi / Prestasi
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- 3 KPI Cards -->
            <div class="row">
                <div class="col-md-4 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-primary"><i class="fas fa-medal"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Delegasi &amp; Prestasi</span>
                            <span class="info-box-number"><?= (int)$global_stats['prestasi_total'] ?> Catatan</span>
                            <small class="text-muted">OMI (KSM/MYRES), OSN &amp; AKSIOMA</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-trophy"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Meraih Juara / Finalis</span>
                            <span class="info-box-number"><?= (int)$global_stats['prestasi_juara'] ?> Prestasi</span>
                            <small class="text-success">Terhubung ke Profil Siswa 360°</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4 col-12 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-flask"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Payung Ajang Kemenag</span>
                            <span class="info-box-number">OMI 2025/2026</span>
                            <small class="text-muted">Kepdirjen Pendis No. 4657/2025</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <h3 class="card-title font-weight-bold mb-0">Daftar Delegasi Pembinaan &amp; Capaian Prestasi Siswa</h3>
                    <div class="btn-group btn-group-sm">
                        <?php
                        $aTabs = ['' => 'Semua', 'OMI_KSM' => 'OMI Sains (KSM)', 'OMI_MYRES' => 'OMI Riset (MYRES)', 'OSN' => 'OSN', 'AKSIOMA' => 'AKSIOMA', 'POSPEDA' => 'POSPEDA'];
                        foreach ($aTabs as $k => $lbl):
                            $act = ($ajang_aktif === $k) ? 'btn-primary' : 'btn-outline-secondary';
                            $url = $k === '' ? base_url('kesiswaan/prestasi') : base_url('kesiswaan/prestasi?ajang=' . $k);
                        ?>
                            <a href="<?= $url ?>" class="btn <?= $act ?>"><?= $lbl ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th style="width:130px;">Ajang &amp; Tanggal</th>
                                    <th style="width:190px;">Nama Siswa</th>
                                    <th>Nama Lomba, Bidang &amp; Pembina</th>
                                    <th class="text-center" style="width:135px;">Tingkat &amp; Peringkat</th>
                                    <th class="text-center" style="width:95px;">Status</th>
                                    <?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($prestasi_list)): ?>
                                    <tr><td colspan="<?= $can_manage ? 6 : 5 ?>" class="text-center py-4 text-muted">Belum ada data prestasi pada kategori ini.</td></tr>
                                <?php else:
                                    $ajBadge = ['OMI_KSM' => 'badge-success', 'OMI_MYRES' => 'badge-info', 'OSN' => 'badge-primary', 'AKSIOMA' => 'badge-warning', 'POSPEDA' => 'badge-secondary', 'LAINNYA' => 'badge-dark'];
                                    $stBadge = ['juara' => 'badge-success', 'pembinaan' => 'badge-warning', 'berangkat' => 'badge-info', 'partisipasi' => 'badge-secondary'];
                                    foreach ($prestasi_list as $p):
                                        $jsonP = htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <tr>
                                        <td class="small">
                                            <span class="badge <?= $ajBadge[$p->ajang] ?? 'badge-dark' ?>"><?= str_replace('_', ' / ', html_escape($p->ajang)) ?></span>
                                            <div class="text-muted mt-1"><?= date('d/m/Y', strtotime($p->tanggal)) ?></div>
                                        </td>
                                        <td>
                                            <a href="<?= base_url('profilsiswa/detail/' . (int)$p->id_siswa) ?>" class="font-weight-bold text-dark">
                                                <?= html_escape($p->nama_siswa) ?> <i class="fas fa-external-link-alt text-primary small ml-1"></i>
                                            </a>
                                            <div class="small text-muted">NIS: <?= html_escape($p->nis) ?></div>
                                        </td>
                                        <td class="small">
                                            <div class="font-weight-bold"><?= html_escape($p->nama_lomba) ?></div>
                                            <div class="text-primary">Bidang: <?= html_escape($p->bidang ?: '-') ?></div>
                                            <div class="text-muted">Pembina: <?= html_escape($p->pembina_nama ?: '-') ?></div>
                                            <?php if (!empty($p->catatan)): ?><div class="text-muted"><em><?= html_escape($p->catatan) ?></em></div><?php endif; ?>
                                        </td>
                                        <td class="text-center small">
                                            <span class="badge badge-light border text-uppercase"><?= html_escape($p->tingkat) ?></span>
                                            <div class="font-weight-bold text-success mt-1"><?= html_escape($p->peringkat ?: '-') ?></div>
                                        </td>
                                        <td class="text-center"><span class="badge <?= $stBadge[$p->status] ?? 'badge-secondary' ?> text-uppercase"><?= html_escape($p->status) ?></span></td>
                                        <?php if ($can_manage): ?>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openPrestasiModal(<?= $jsonP ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                <button type="button" class="btn btn-xs btn-danger" onclick="deletePrestasi(<?= (int)$p->id ?>)"><i class="fas fa-trash"></i></button>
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
<div class="modal fade" id="modalPrestasi" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPrestasi" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalPrestasiTitle">Tambah Delegasi / Prestasi Siswa</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="pr_id" value="0">
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Nama Siswa *</label>
                        <select name="id_siswa" id="pr_siswa" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Siswa --</option>
                            <?php foreach ($siswa_list as $s): ?>
                                <option value="<?= (int)$s->id_siswa ?>"><?= html_escape($s->nama) ?> (<?= html_escape($s->nis) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Ajang *</label>
                        <select name="ajang" id="pr_ajang" class="form-control form-control-sm" required>
                            <option value="OMI_KSM">OMI Sains (KSM)</option>
                            <option value="OMI_MYRES">OMI Riset (MYRES)</option>
                            <option value="OSN">OSN</option>
                            <option value="AKSIOMA">AKSIOMA</option>
                            <option value="POSPEDA">POSPEDA</option>
                            <option value="LAINNYA">Lainnya</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Tanggal *</label>
                        <input type="date" name="tanggal" id="pr_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-7 form-group">
                        <label class="small font-weight-bold">Nama Lomba / Kompetisi *</label>
                        <input type="text" name="nama_lomba" id="pr_lomba" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-5 form-group">
                        <label class="small font-weight-bold">Bidang / Cabang</label>
                        <input type="text" name="bidang" id="pr_bidang" class="form-control form-control-sm" placeholder="mis. Matematika Terintegrasi / Riset KBC">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Tingkat</label>
                        <select name="tingkat" id="pr_tingkat" class="form-control form-control-sm">
                            <option value="madrasah">Madrasah</option>
                            <option value="kabupaten" selected>Kabupaten/Kota</option>
                            <option value="provinsi">Provinsi</option>
                            <option value="nasional">Nasional</option>
                            <option value="internasional">Internasional</option>
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Peringkat / Medali</label>
                        <input type="text" name="peringkat" id="pr_peringkat" class="form-control form-control-sm" placeholder="mis. Juara 1 / Finalis">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Guru Pembina</label>
                        <input type="text" name="pembina_nama" id="pr_pembina" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Status</label>
                        <select name="status" id="pr_status" class="form-control form-control-sm">
                            <option value="pembinaan">Pembinaan (TC)</option>
                            <option value="berangkat">Berangkat</option>
                            <option value="juara">Juara / Finalis</option>
                            <option value="partisipasi">Partisipasi</option>
                        </select>
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan</label>
                    <textarea name="catatan" id="pr_catatan" rows="2" class="form-control form-control-sm"></textarea>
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
function openPrestasiModal(row) {
    $('#formPrestasi')[0].reset();
    if (row && row.id) {
        $('#modalPrestasiTitle').text('Edit Data Prestasi');
        $('#pr_id').val(row.id);
        $('#pr_siswa').val(row.id_siswa);
        $('#pr_ajang').val(row.ajang);
        $('#pr_tgl').val(row.tanggal);
        $('#pr_lomba').val(row.nama_lomba);
        $('#pr_bidang').val(row.bidang || '');
        $('#pr_tingkat').val(row.tingkat);
        $('#pr_peringkat').val(row.peringkat || '');
        $('#pr_pembina').val(row.pembina_nama || '');
        $('#pr_status').val(row.status);
        $('#pr_catatan').val(row.catatan || '');
    } else {
        $('#modalPrestasiTitle').text('Tambah Delegasi / Prestasi Siswa');
        $('#pr_id').val(0);
    }
    $('#modalPrestasi').modal('show');
}
$('#formPrestasi').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kesiswaan/save_prestasi', $(this).serialize(), function(res) {
        if (res.status) { $('#modalPrestasi').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});
function deletePrestasi(id) {
    if (!confirm('Hapus data prestasi ini?')) return;
    $.post(base_url + 'kesiswaan/delete_prestasi', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}
</script>
