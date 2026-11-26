<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-user-plus text-primary mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('ppdb/kelola') ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-external-link-alt mr-1"></i> Kelola PMBM / PPDB Online
                    </a>
                    <?php if ($can_manage): ?>
                        <button type="button" class="btn btn-sm btn-primary" onclick="openMatsamaModal()">
                            <i class="fas fa-plus mr-1"></i> Tambah Agenda MATSAMA
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- 4 Live KPI Cards PMBM & MATSAMA -->
            <div class="row">
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-primary"><i class="fas fa-users"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Pendaftar PMBM/PPDB</span>
                            <span class="info-box-number"><?= (int)$ppdb_stats['total'] ?> Calon Siswa</span>
                            <small class="text-muted"><?= (int)$ppdb_stats['gelombang'] ?> Gelombang</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-check-double"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Berkas Lengkap</span>
                            <span class="info-box-number"><?= (int)$ppdb_stats['lengkap'] ?> Peserta</span>
                            <small class="text-success">Terverifikasi panitia</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-user-check"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Dinyatakan Diterima</span>
                            <span class="info-box-number"><?= (int)$ppdb_stats['diterima'] ?> Siswa Baru</span>
                            <small class="text-muted">Peserta MATSAMA</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-warning"><i class="fas fa-calendar-day"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Agenda MATSAMA</span>
                            <span class="info-box-number"><?= count($matsama_list) ?> Sesi</span>
                            <small class="text-muted">Bebas perploncoan</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jadwal & Materi MATSAMA -->
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <h3 class="card-title font-weight-bold mb-0">Jadwal &amp; Materi MATSAMA (Masa Ta'aruf Siswa Madrasah)</h3>
                    <div class="btn-group btn-group-sm">
                        <a href="<?= base_url('kesiswaan/matsama') ?>" class="btn <?= $hari_aktif === 0 ? 'btn-primary' : 'btn-outline-secondary' ?>">Semua Hari</a>
                        <a href="<?= base_url('kesiswaan/matsama?hari=1') ?>" class="btn <?= $hari_aktif === 1 ? 'btn-primary' : 'btn-outline-secondary' ?>">Hari ke-1</a>
                        <a href="<?= base_url('kesiswaan/matsama?hari=2') ?>" class="btn <?= $hari_aktif === 2 ? 'btn-primary' : 'btn-outline-secondary' ?>">Hari ke-2</a>
                        <a href="<?= base_url('kesiswaan/matsama?hari=3') ?>" class="btn <?= $hari_aktif === 3 ? 'btn-primary' : 'btn-outline-secondary' ?>">Hari ke-3</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover table-striped mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th style="width:130px;">Hari &amp; Waktu</th>
                                    <th style="width:165px;">Kategori Materi</th>
                                    <th>Materi MATSAMA &amp; Catatan</th>
                                    <th style="width:180px;">Pemateri &amp; Tempat</th>
                                    <th class="text-center" style="width:95px;">Status</th>
                                    <?php if ($can_manage): ?><th class="text-center" style="width:85px;">Aksi</th><?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($matsama_list)): ?>
                                    <tr><td colspan="<?= $can_manage ? 6 : 5 ?>" class="text-center py-4 text-muted">Belum ada agenda MATSAMA.</td></tr>
                                <?php else:
                                    $katBadge = [
                                        'moderasi_beragama' => ['badge-success', 'Moderasi Beragama'],
                                        'budaya_madrasah'   => ['badge-primary', 'Budaya Madrasah'],
                                        'anti_kekerasan'    => ['badge-danger', 'Anti-Kekerasan / TPPK'],
                                        'kurikulum_kbc'     => ['badge-info', 'KURMA & KBC'],
                                        'osim_ekskul'       => ['badge-warning', 'OSIM & Ekskul'],
                                        'ibadah_karakter'   => ['badge-secondary', 'Ibadah & Karakter'],
                                    ];
                                    foreach ($matsama_list as $mt):
                                        $kb = $katBadge[$mt->kategori] ?? ['badge-secondary', $mt->kategori];
                                        $jsonMt = htmlspecialchars(json_encode($mt, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <tr>
                                        <td class="small">
                                            <span class="badge badge-dark">Hari ke-<?= (int)$mt->hari_ke ?></span>
                                            <div class="font-weight-bold mt-1"><?= date('d/m/Y', strtotime($mt->tanggal)) ?></div>
                                            <div class="text-muted"><?= html_escape($mt->waktu) ?></div>
                                        </td>
                                        <td><span class="badge <?= $kb[0] ?>"><?= $kb[1] ?></span></td>
                                        <td>
                                            <div class="font-weight-bold"><?= html_escape($mt->materi) ?></div>
                                            <?php if (!empty($mt->catatan)): ?>
                                                <div class="small text-muted mt-1"><?= html_escape($mt->catatan) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small">
                                            <div class="font-weight-semibold"><i class="fas fa-chalkboard-teacher mr-1 text-muted"></i><?= html_escape($mt->pemateri ?: '-') ?></div>
                                            <div class="text-muted mt-1"><i class="fas fa-map-marker-alt mr-1"></i><?= html_escape($mt->tempat ?: '-') ?></div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= $mt->status === 'selesai' ? 'badge-success' : 'badge-warning' ?>">
                                                <?= $mt->status === 'selesai' ? 'Terlaksana' : 'Terjadwal' ?>
                                            </span>
                                        </td>
                                        <?php if ($can_manage): ?>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-warning mr-1" onclick='openMatsamaModal(<?= $jsonMt ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                <button type="button" class="btn btn-xs btn-danger" onclick="deleteMatsama(<?= (int)$mt->id ?>)"><i class="fas fa-trash"></i></button>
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
<div class="modal fade" id="modalMatsama" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formMatsama" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalMatsamaTitle">Tambah Agenda MATSAMA</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="mt_id" value="0">
                <div class="row">
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Hari ke- *</label>
                        <input type="number" name="hari_ke" id="mt_hari" class="form-control form-control-sm" value="1" min="1" max="7" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Tanggal *</label>
                        <input type="date" name="tanggal" id="mt_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-5 form-group">
                        <label class="small font-weight-bold">Waktu</label>
                        <input type="text" name="waktu" id="mt_waktu" class="form-control form-control-sm" value="07.30 - 09.00">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Kategori Materi Kemenag *</label>
                        <select name="kategori" id="mt_kat" class="form-control form-control-sm" required>
                            <option value="budaya_madrasah">Budaya &amp; Sejarah Madrasah</option>
                            <option value="moderasi_beragama">Moderasi Beragama &amp; Kebangsaan</option>
                            <option value="anti_kekerasan">Anti-Kekerasan / Anti-Perundungan (TPPK)</option>
                            <option value="kurikulum_kbc">Pengenalan KURMA &amp; Panca Cinta (KBC)</option>
                            <option value="osim_ekskul">OSIM &amp; Expo Ekstrakurikuler</option>
                            <option value="ibadah_karakter">Ibadah &amp; Pembiasaan Karakter</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Status</label>
                        <select name="status" id="mt_status" class="form-control form-control-sm">
                            <option value="terjadwal">Terjadwal</option>
                            <option value="selesai">Terlaksana</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Judul Materi / Kegiatan *</label>
                    <input type="text" name="materi" id="mt_materi" class="form-control form-control-sm" required>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Pemateri / Narasumber</label>
                        <input type="text" name="pemateri" id="mt_pemateri" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Tempat</label>
                        <input type="text" name="tempat" id="mt_tempat" class="form-control form-control-sm" value="Aula Madrasah">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan</label>
                    <textarea name="catatan" id="mt_catatan" rows="2" class="form-control form-control-sm"></textarea>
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
function openMatsamaModal(row) {
    $('#formMatsama')[0].reset();
    if (row && row.id) {
        $('#modalMatsamaTitle').text('Edit Agenda MATSAMA');
        $('#mt_id').val(row.id);
        $('#mt_hari').val(row.hari_ke);
        $('#mt_tgl').val(row.tanggal);
        $('#mt_waktu').val(row.waktu);
        $('#mt_kat').val(row.kategori);
        $('#mt_status').val(row.status);
        $('#mt_materi').val(row.materi);
        $('#mt_pemateri').val(row.pemateri || '');
        $('#mt_tempat').val(row.tempat || '');
        $('#mt_catatan').val(row.catatan || '');
    } else {
        $('#modalMatsamaTitle').text('Tambah Agenda MATSAMA');
        $('#mt_id').val(0);
    }
    $('#modalMatsama').modal('show');
}
$('#formMatsama').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kesiswaan/save_matsama', $(this).serialize(), function(res) {
        if (res.status) { $('#modalMatsama').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});
function deleteMatsama(id) {
    if (!confirm('Hapus agenda MATSAMA ini?')) return;
    $.post(base_url + 'kesiswaan/delete_matsama', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}
</script>
