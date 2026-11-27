<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-shield-alt text-primary mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('kedisiplinan') ?>" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-external-link-alt mr-1"></i> Modul Kedisiplinan &amp; BK
                    </a>
                    <?php if ($can_sensitive): ?>
                        <button type="button" class="btn btn-sm btn-danger" onclick="openTppkModal()">
                            <i class="fas fa-lock mr-1"></i> Catat Kasus Rahasia TPPK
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
                        <span class="info-box-icon bg-primary"><i class="fas fa-clipboard-list"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Catatan Disiplin</span>
                            <span class="info-box-number"><?= (int)$global_stats['disiplin_total'] ?> Catatan</span>
                            <small class="text-muted">Pelanggaran &amp; Prestasi</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-hands-helping"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Konseling BK</span>
                            <span class="info-box-number"><?= (int)$global_stats['bk_total'] ?> Tindak Lanjut</span>
                            <small class="text-muted">Layanan bimbingan aktif</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-danger"><i class="fas fa-user-shield"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Laporan TPPK</span>
                            <span class="info-box-number"><?= $can_sensitive ? (int)$global_stats['tppk_total'] . ' Kasus' : 'Terproteksi' ?></span>
                            <small class="text-muted">PMA 73/2022 &amp; 46/2023</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Kasus TPPK Selesai</span>
                            <span class="info-box-number"><?= $can_sensitive ? (int)$global_stats['tppk_selesai'] . ' Selesai' : 'Terproteksi' ?></span>
                            <small class="text-success">Madrasah Ramah Anak</small>
                        </div>
                    </div>
                </div>
            </div>

            <?php if (!$can_sensitive): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-lock text-secondary mb-3" style="font-size: 2.5rem;"></i>
                        <h5 class="font-weight-bold">Akses Terbatas — Catatan Rahasia Tim TPPK &amp; BK</h5>
                        <p class="text-muted small mx-auto" style="max-width: 560px;">
                            Sesuai <strong>PMA No. 73 Tahun 2022</strong> dan <strong>Permendikbudristek No. 46 Tahun 2023</strong>, rincian laporan dan penanganan kasus kekerasan/perundungan bersifat rahasia dan hanya dapat diakses oleh Kepala Madrasah, Wakil Kepala Kesiswaan, Guru BK, dan Tim TPPK.
                        </p>
                        <a href="<?= base_url('kedisiplinan') ?>" class="btn btn-sm btn-primary">Buka Modul Kedisiplinan Umum</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                        <div>
                            <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-lock text-danger mr-2"></i>Register Kasus Rahasia TPPK (Madrasah Ramah Anak)</h3>
                        </div>
                        <div class="btn-group btn-group-sm">
                            <a href="<?= base_url('kesiswaan/tppk') ?>" class="btn <?= $status_aktif === '' ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua</a>
                            <a href="<?= base_url('kesiswaan/tppk?status=investigasi') ?>" class="btn <?= $status_aktif === 'investigasi' ? 'btn-danger' : 'btn-outline-secondary' ?>">Investigasi</a>
                            <a href="<?= base_url('kesiswaan/tppk?status=pendampingan') ?>" class="btn <?= $status_aktif === 'pendampingan' ? 'btn-warning' : 'btn-outline-secondary' ?>">Pendampingan</a>
                            <a href="<?= base_url('kesiswaan/tppk?status=selesai') ?>" class="btn <?= $status_aktif === 'selesai' ? 'btn-success' : 'btn-outline-secondary' ?>">Selesai</a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0 align-middle">
                                <thead>
                                    <tr>
                                        <th style="width:140px;">Kode &amp; Tanggal</th>
                                        <th style="width:165px;">Kategori &amp; Siswa</th>
                                        <th>Ringkasan Rahasia &amp; Langkah Penanganan</th>
                                        <th class="text-center" style="width:115px;">Status</th>
                                        <th class="text-center" style="width:85px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($tppk_list)): ?>
                                        <tr><td colspan="5" class="text-center py-4 text-muted">Tidak ada catatan kasus TPPK pada filter ini.</td></tr>
                                    <?php else:
                                        $stBadge = ['investigasi' => ['badge-danger', 'Investigasi'], 'pendampingan' => ['badge-warning', 'Pendampingan'], 'selesai' => ['badge-success', 'Selesai']];
                                        foreach ($tppk_list as $t):
                                            $sb = $stBadge[$t->status] ?? ['badge-secondary', $t->status];
                                            $jsonT = htmlspecialchars(json_encode($t, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    ?>
                                        <tr>
                                            <td class="small">
                                                <div class="font-weight-bold text-danger"><?= html_escape($t->kode_kasus) ?></div>
                                                <div class="text-muted"><?= date('d/m/Y', strtotime($t->tanggal_lapor)) ?></div>
                                            </td>
                                            <td class="small">
                                                <span class="badge badge-dark text-uppercase"><?= html_escape($t->kategori_kekerasan) ?></span>
                                                <?php if (!empty($t->nama_siswa)): ?>
                                                    <div class="font-weight-bold mt-1">
                                                        <a href="<?= base_url('profilsiswa/detail/' . (int)$t->id_siswa_terlapor) ?>" class="text-primary">
                                                            <?= html_escape($t->nama_siswa) ?>
                                                        </a>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small">
                                                <div><strong>Ringkasan:</strong> <?= html_escape($t->ringkasan_rahasia) ?></div>
                                                <?php if (!empty($t->langkah_penanganan)): ?>
                                                    <div class="text-success mt-1"><strong>Penanganan:</strong> <?= html_escape($t->langkah_penanganan) ?></div>
                                                <?php endif; ?>
                                                <div class="text-muted mt-1"><i class="fas fa-user-shield mr-1"></i>Tim: <?= html_escape($t->ditangani_oleh) ?></div>
                                            </td>
                                            <td class="text-center"><span class="badge <?= $sb[0] ?>"><?= $sb[1] ?></span></td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openTppkModal(<?= $jsonT ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                <button type="button" class="btn btn-xs btn-danger" onclick="deleteTppk(<?= (int)$t->id ?>)"><i class="fas fa-trash"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php if ($can_sensitive): ?>
<div class="modal fade" id="modalTppk" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formTppk" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalTppkTitle">Catat Kasus Rahasia TPPK</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="tp_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Kode Kasus</label>
                        <input type="text" name="kode_kasus" id="tp_kode" class="form-control form-control-sm" placeholder="Otomatis jika kosong">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Tanggal Laporan *</label>
                        <input type="date" name="tanggal_lapor" id="tp_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Kategori Kekerasan *</label>
                        <select name="kategori_kekerasan" id="tp_kat" class="form-control form-control-sm" required>
                            <option value="perundungan">Perundungan (Bullying)</option>
                            <option value="verbal">Kekerasan Verbal</option>
                            <option value="digital">Kekerasan Digital / Cyberbullying</option>
                            <option value="fisik">Kekerasan Fisik</option>
                            <option value="seksual">Kekerasan Seksual (PMA 73/2022)</option>
                            <option value="intoleransi">Intoleransi / Diskriminasi</option>
                        </select>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-5 form-group">
                        <label class="small font-weight-bold">Siswa Terkait (Opsional)</label>
                        <select name="id_siswa_terlapor" id="tp_siswa" class="form-control form-control-sm">
                            <option value="">-- Anonim / Umum --</option>
                            <?php foreach ($siswa_list as $s): ?>
                                <option value="<?= (int)$s->id_siswa ?>"><?= html_escape($s->nama) ?> (<?= html_escape($s->nis) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Tim Penanganan</label>
                        <input type="text" name="ditangani_oleh" id="tp_tim" class="form-control form-control-sm" value="Tim TPPK & Guru BK">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Status</label>
                        <select name="status" id="tp_status" class="form-control form-control-sm">
                            <option value="investigasi">Investigasi</option>
                            <option value="pendampingan">Pendampingan</option>
                            <option value="selesai">Selesai</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Ringkasan Rahasia Laporan *</label>
                    <textarea name="ringkasan_rahasia" id="tp_ringkasan" rows="2" class="form-control form-control-sm" required></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Langkah Penanganan &amp; Pendampingan</label>
                    <textarea name="langkah_penanganan" id="tp_penanganan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-save mr-1"></i> Simpan Rahasia</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openTppkModal(row) {
    $('#formTppk')[0].reset();
    if (row && row.id) {
        $('#modalTppkTitle').text('Edit Kasus TPPK');
        $('#tp_id').val(row.id);
        $('#tp_kode').val(row.kode_kasus);
        $('#tp_tgl').val(row.tanggal_lapor);
        $('#tp_kat').val(row.kategori_kekerasan);
        $('#tp_siswa').val(row.id_siswa_terlapor || '');
        $('#tp_tim').val(row.ditangani_oleh || '');
        $('#tp_status').val(row.status);
        $('#tp_ringkasan').val(row.ringkasan_rahasia || '');
        $('#tp_penanganan').val(row.langkah_penanganan || '');
    } else {
        $('#modalTppkTitle').text('Catat Kasus Rahasia TPPK');
        $('#tp_id').val(0);
    }
    $('#modalTppk').modal('show');
}
$('#formTppk').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kesiswaan/save_tppk', $(this).serialize(), function(res) {
        if (res.status) { $('#modalTppk').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});
function deleteTppk(id) {
    if (!confirm('Hapus catatan kasus TPPK ini?')) return;
    $.post(base_url + 'kesiswaan/delete_tppk', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}
</script>
