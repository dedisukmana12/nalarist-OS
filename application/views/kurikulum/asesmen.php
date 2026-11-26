<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-award text-primary mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('cbtbanksoal') ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-folder mr-1"></i> Bank Soal CBT</a>
                    <a href="<?= base_url('cbtjadwal') ?>" class="btn btn-sm btn-outline-secondary"><i class="fas fa-calendar-check mr-1"></i> Jadwal Ujian</a>
                    <a href="<?= base_url('rapor') ?>" class="btn btn-sm btn-outline-success"><i class="fas fa-file-invoice mr-1"></i> Modul Rapor</a>
                    <?php if ($can_verify): ?>
                        <button type="button" class="btn btn-sm btn-primary" onclick="openPlenoModal()">
                            <i class="fas fa-plus mr-1"></i> Buat Berita Acara / Pleno
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- 4 Live KPI Cards -->
            <div class="row">
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-primary"><i class="fas fa-database"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Bank Soal &amp; Jadwal CBT</span>
                            <span class="info-box-number"><?= (int)$asesmen_stats['bank_soal'] ?> <small class="text-muted">/ <?= (int)$asesmen_stats['jadwal_cbt'] ?> Jadwal</small></span>
                            <small class="text-muted">Tersinkron ke Modul Ujian</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-chart-line"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Nilai Akhir &amp; KKM/KKTP</span>
                            <span class="info-box-number"><?= (int)$asesmen_stats['nilai_akhir'] ?> Nilai</span>
                            <small class="text-success"><?= (int)$asesmen_stats['kkm_count'] ?> KKM/KKTP Terdaftar</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-user-graduate"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Peserta TKA (Sukarela)</span>
                            <span class="info-box-number"><?= (int)$asesmen_stats['tka_peserta'] ?> Siswa</span>
                            <small class="text-muted">Permendikdasmen 9/2025</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-warning"><i class="fas fa-gavel"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Berita Acara Pleno</span>
                            <span class="info-box-number"><?= (int)$asesmen_stats['pleno_disahkan'] ?> <small class="text-muted">/ <?= (int)$asesmen_stats['pleno_total'] ?> BA</small></span>
                            <small class="text-muted">Terdokumentasi &amp; Siap Cetak</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Berita Acara Pleno & TKA -->
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                    <h3 class="card-title font-weight-bold mb-0">Berita Acara Rapat Pleno, Pemetaan Mapel Pilihan &amp; Pendataan TKA</h3>
                    <div class="btn-group btn-group-sm">
                        <?php
                        $jTabs = [
                            ''                 => 'Semua',
                            'tka'              => 'TKA (9/2025)',
                            'asesmen_madrasah' => 'ASAS / AM',
                            'mapel_pilihan'    => 'Mapel Pilihan MA',
                            'kenaikan_kelas'   => 'Kenaikan',
                            'kelulusan'        => 'Kelulusan',
                        ];
                        foreach ($jTabs as $k => $lbl):
                            $act = ($jenis_aktif === $k) ? 'btn-primary' : 'btn-outline-secondary';
                            $url = $k === '' ? base_url('kurikulum/asesmen') : base_url('kurikulum/asesmen?jenis=' . $k);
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
                                    <th style="width:140px;">Tanggal &amp; Jenis</th>
                                    <th style="width:28%;">Judul &amp; Nomor Berita Acara</th>
                                    <th>Ringkasan Keputusan &amp; Tindak Lanjut</th>
                                    <th class="text-center" style="width:110px;">Status</th>
                                    <th class="text-center" style="width:120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pleno_list)): ?>
                                    <tr><td colspan="5" class="text-center py-4 text-muted">Belum ada berita acara pleno pada kategori ini.</td></tr>
                                <?php else:
                                    $jBadge = [
                                        'tka'              => ['badge-info', 'TKA 9/2025'],
                                        'asesmen_madrasah' => ['badge-primary', 'ASAS / AM'],
                                        'mapel_pilihan'    => ['badge-success', 'Mapel Pilihan'],
                                        'kenaikan_kelas'   => ['badge-warning', 'Kenaikan Kelas'],
                                        'kelulusan'        => ['badge-dark', 'Kelulusan'],
                                    ];
                                    foreach ($pleno_list as $pl):
                                        $jb = $jBadge[$pl->jenis] ?? ['badge-secondary', $pl->jenis];
                                        $jsonPl = htmlspecialchars(json_encode($pl, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <tr>
                                        <td class="small">
                                            <div class="font-weight-bold"><?= date('d/m/Y', strtotime($pl->tanggal)) ?></div>
                                            <span class="badge <?= $jb[0] ?> mt-1"><?= $jb[1] ?></span>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold"><?= html_escape($pl->judul) ?></div>
                                            <div class="small text-muted mt-1">
                                                No: <strong><?= html_escape($pl->nomor_ba ?: '-') ?></strong> &bull;
                                                Hadir: <?= (int)$pl->jumlah_hadir ?> Guru &bull;
                                                Cakupan: <?= (int)$pl->total_peserta_siswa ?> Siswa
                                            </div>
                                        </td>
                                        <td class="small">
                                            <div><?= html_escape($pl->ringkasan_keputusan ?: '-') ?></div>
                                            <?php if (!empty($pl->tindak_lanjut)): ?>
                                                <div class="text-primary mt-1"><strong>RTL:</strong> <?= html_escape($pl->tindak_lanjut) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?= $pl->status === 'disahkan' ? 'badge-success' : 'badge-secondary' ?>">
                                                <?= $pl->status === 'disahkan' ? 'Disahkan' : 'Draft' ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <a href="<?= base_url('kurikulum/cetak_pleno/' . (int)$pl->id) ?>" target="_blank" class="btn btn-xs btn-info mr-1" title="Cetak Berita Acara PDF">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <?php if ($can_verify): ?>
                                                <button type="button" class="btn btn-xs btn-warning mr-1" title="Edit" onclick='openPlenoModal(<?= $jsonPl ?>)'><i class="fas fa-pencil-alt"></i></button>
                                                <button type="button" class="btn btn-xs btn-danger" title="Hapus" onclick="deletePleno(<?= (int)$pl->id ?>)"><i class="fas fa-trash"></i></button>
                                            <?php endif; ?>
                                        </td>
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

<?php if ($can_verify): ?>
<!-- Modal Berita Acara Pleno -->
<div class="modal fade" id="modalPleno" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPleno" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalPlenoTitle">Buat Berita Acara Rapat Pleno</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="pl_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Kategori Pleno / Asesmen *</label>
                        <select name="jenis" id="pl_jenis" class="form-control form-control-sm" required>
                            <option value="tka">Pendataan TKA (Permendikdasmen 9/2025)</option>
                            <option value="asesmen_madrasah">ASAS / Asesmen Madrasah (AM)</option>
                            <option value="mapel_pilihan">Pemetaan Mapel Pilihan Fase F (MA)</option>
                            <option value="kenaikan_kelas">Rapat Pleno Kenaikan Kelas</option>
                            <option value="kelulusan">Rapat Pleno Kelulusan</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Nomor Berita Acara</label>
                        <input type="text" name="nomor_ba" id="pl_nomor" class="form-control form-control-sm" placeholder="mis. BA-05/KUR/MA-BJ/XII/2026">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Tanggal Rapat *</label>
                        <input type="date" name="tanggal" id="pl_tgl" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Judul Berita Acara / Agenda Rapat *</label>
                    <input type="text" name="judul" id="pl_judul" class="form-control form-control-sm" required>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Pimpinan Rapat</label>
                        <input type="text" name="pimpinan_rapat" id="pl_pimpinan" class="form-control form-control-sm" value="Kepala Madrasah">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Jumlah Guru Hadir</label>
                        <input type="number" name="jumlah_hadir" id="pl_hadir" class="form-control form-control-sm" min="0" value="25">
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Cakupan Siswa</label>
                        <input type="number" name="total_peserta_siswa" id="pl_siswa" class="form-control form-control-sm" min="0" value="0">
                    </div>
                    <div class="col-md-2 form-group">
                        <label class="small font-weight-bold">Status</label>
                        <select name="status" id="pl_status" class="form-control form-control-sm">
                            <option value="draft">Draft</option>
                            <option value="disahkan">Disahkan</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Ringkasan Keputusan Rapat</label>
                    <textarea name="ringkasan_keputusan" id="pl_keputusan" rows="3" class="form-control form-control-sm"></textarea>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Rencana Tindak Lanjut</label>
                    <textarea name="tindak_lanjut" id="pl_rtl" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save mr-1"></i> Simpan Berita Acara</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
function openPlenoModal(row) {
    $('#formPleno')[0].reset();
    if (row && row.id) {
        $('#modalPlenoTitle').text('Edit Berita Acara Pleno');
        $('#pl_id').val(row.id);
        $('#pl_jenis').val(row.jenis);
        $('#pl_nomor').val(row.nomor_ba || '');
        $('#pl_tgl').val(row.tanggal);
        $('#pl_judul').val(row.judul);
        $('#pl_pimpinan').val(row.pimpinan_rapat || 'Kepala Madrasah');
        $('#pl_hadir').val(row.jumlah_hadir || 0);
        $('#pl_siswa').val(row.total_peserta_siswa || 0);
        $('#pl_status').val(row.status || 'draft');
        $('#pl_keputusan').val(row.ringkasan_keputusan || '');
        $('#pl_rtl').val(row.tindak_lanjut || '');
    } else {
        $('#modalPlenoTitle').text('Buat Berita Acara Rapat Pleno');
        $('#pl_id').val(0);
    }
    $('#modalPleno').modal('show');
}

$('#formPleno').on('submit', function(e) {
    e.preventDefault();
    $.post(base_url + 'kurikulum/save_pleno', $(this).serialize(), function(res) {
        if (res.status) { $('#modalPleno').modal('hide'); location.reload(); }
        else alert(res.message);
    }, 'json');
});

function deletePleno(id) {
    if (!confirm('Hapus berita acara ini?')) return;
    $.post(base_url + 'kurikulum/delete_pleno', { id: id }, function(res) {
        if (res.status) location.reload(); else alert(res.message);
    }, 'json');
}
</script>
