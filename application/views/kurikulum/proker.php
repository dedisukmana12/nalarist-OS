<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-clipboard-list text-primary mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('kurikulum') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-book mr-1"></i> Dokumen KURMA/KSP
                    </a>
                    <a href="<?= base_url('kurikulum/cetak_proker') ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-print mr-1"></i> Cetak Program Kerja
                    </a>
                    <button type="button" class="btn btn-sm btn-primary" onclick="openProkerModal()">
                        <i class="fas fa-plus mr-1"></i> Tambah Program Kerja
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Payung Regulasi Banner -->
            <div class="alert alert-light border d-flex flex-wrap align-items-center justify-content-between py-2 px-3 mb-3" style="gap:0.5rem;">
                <div class="small">
                    <span class="badge badge-primary mr-1">Regulasi Aktif 2025/2026</span>
                    <strong>KMA 1503/2025</strong> (Deep Learning &amp; KBC) &bull;
                    <strong>BSKAP 046/H/KR/2025</strong> (CP Mapel Umum) &bull;
                    <strong>Pendis 9941/2025</strong> (CP PAI &amp; B.Arab) &bull;
                    <strong>Pendis 6077/2025</strong> (KBC) &bull;
                    <strong>Pendis 4860/2026</strong> (Kaldik 2026/2027) &bull;
                    <strong>Permendikdasmen 9–13/2025 &amp; 1/2026</strong>
                </div>
                <span class="badge badge-success">TA <?= html_escape($tp_active->tahun ?? '-') ?></span>
            </div>

            <!-- 4 KPI Cards -->
            <div class="row">
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-primary"><i class="fas fa-tasks"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Total Program Kerja</span>
                            <span class="info-box-number"><?= (int)$proker_stats['total'] ?> Program</span>
                            <small class="text-muted">5 Siklus Operasional</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Tuntas / Selesai</span>
                            <span class="info-box-number"><?= (int)$proker_stats['selesai'] ?> <small class="text-muted">/ <?= (int)$proker_stats['berjalan'] ?> Berjalan</small></span>
                            <small class="text-success">Capaian rata-rata <?= (int)$proker_stats['avg_persen'] ?>%</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-book-open"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Kesiapan KURMA/KSP</span>
                            <span class="info-box-number"><?= (int)($progress['overall_pct'] ?? 0) ?>%</span>
                            <small class="text-muted">Status: <?= strtoupper(html_escape($dokumen->status ?? 'draft')) ?></small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-3">
                    <div class="info-box mb-0">
                        <span class="info-box-icon bg-warning"><i class="fas fa-users"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text">Cakupan Akademik</span>
                            <span class="info-box-number"><?= (int)($stats['jml_guru'] ?? 0) ?> Guru</span>
                            <small class="text-muted"><?= (int)($stats['jml_rombel'] ?? 0) ?> Rombel &bull; <?= (int)($stats['jml_siswa'] ?? 0) ?> Siswa</small>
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
                            $url = $key === '' ? base_url('kurikulum/proker') : base_url('kurikulum/proker?siklus=' . $key);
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
                                    <th style="width: 105px;">Siklus</th>
                                    <th>Program Kerja &amp; Indikator Mutu</th>
                                    <th style="width: 170px;">Regulasi Acuan</th>
                                    <th style="width: 140px;">Waktu &amp; PIC</th>
                                    <th style="width: 145px;">Realisasi</th>
                                    <th class="text-center" style="width: 90px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($proker_list)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            Belum ada program kerja pada siklus ini. Klik <strong>Tambah Program Kerja</strong> untuk menambahkan.
                                        </td>
                                    </tr>
                                <?php else:
                                    $siklusBadge = [
                                        'tahunan'  => 'badge-primary',
                                        'semester' => 'badge-info',
                                        'bulanan'  => 'badge-warning',
                                        'mingguan' => 'badge-secondary',
                                        'harian'   => 'badge-success',
                                    ];
                                    $statusBadge = [
                                        'selesai'  => ['badge-success', 'Selesai'],
                                        'berjalan' => ['badge-primary', 'Berjalan'],
                                        'tertunda' => ['badge-danger', 'Tertunda'],
                                        'belum'    => ['badge-secondary', 'Belum Mulai'],
                                    ];
                                    foreach ($proker_list as $p):
                                        $sb = $statusBadge[$p->status] ?? ['badge-secondary', $p->status];
                                        $pct = (int)$p->realisasi_persen;
                                        $barCls = $pct >= 100 ? 'bg-success' : ($pct >= 50 ? 'bg-primary' : 'bg-warning');
                                        $jsonRow = htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                ?>
                                    <tr>
                                        <td>
                                            <span class="badge <?= $siklusBadge[$p->siklus] ?? 'badge-secondary' ?> text-uppercase">
                                                <?= html_escape($p->siklus) ?>
                                            </span>
                                            <div class="small text-muted mt-1"><?= html_escape($p->bidang) ?></div>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold"><?= html_escape($p->nama_program) ?></div>
                                            <?php if (!empty($p->indikator_mutu)): ?>
                                                <div class="small text-muted mt-1">
                                                    <i class="fas fa-bullseye text-success mr-1"></i><strong>KPI:</strong> <?= html_escape($p->indikator_mutu) ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($p->catatan)): ?>
                                                <div class="small text-muted"><em>Catatan: <?= html_escape($p->catatan) ?></em></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="small font-weight-semibold"><?= html_escape($p->regulasi_acuan ?: '-') ?></span>
                                        </td>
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
                                        <td class="text-center">
                                            <button type="button" class="btn btn-xs btn-warning mr-1" title="Edit" onclick='openProkerModal(<?= $jsonRow ?>)'>
                                                <i class="fas fa-pencil-alt"></i>
                                            </button>
                                            <button type="button" class="btn btn-xs btn-danger" title="Hapus" onclick="deleteProker(<?= (int)$p->id ?>)">
                                                <i class="fas fa-trash"></i>
                                            </button>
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

<!-- Modal Tambah / Edit Program Kerja -->
<div class="modal fade" id="modalProker" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formProker" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold" id="modalProkerTitle">Tambah Program Kerja Kurikulum</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="pk_id" value="0">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Siklus Pelaksanaan *</label>
                        <select name="siklus" id="pk_siklus" class="form-control form-control-sm" required>
                            <option value="tahunan">Tahunan</option>
                            <option value="semester" selected>Semesteran</option>
                            <option value="bulanan">Bulanan</option>
                            <option value="mingguan">Mingguan</option>
                            <option value="harian">Harian</option>
                        </select>
                    </div>
                    <div class="col-md-5 form-group">
                        <label class="small font-weight-bold">Bidang / Klaster *</label>
                        <input type="text" name="bidang" id="pk_bidang" class="form-control form-control-sm" placeholder="mis. Perangkat Ajar / Supervisi" required>
                    </div>
                    <div class="col-md-3 form-group">
                        <label class="small font-weight-bold">Urutan</label>
                        <input type="number" name="urutan" id="pk_urutan" class="form-control form-control-sm" value="1" min="1">
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Nama Program Kerja *</label>
                    <input type="text" name="nama_program" id="pk_nama" class="form-control form-control-sm" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Tujuan Program</label>
                    <textarea name="tujuan" id="pk_tujuan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Indikator Mutu (KPI)</label>
                        <input type="text" name="indikator_mutu" id="pk_indikator" class="form-control form-control-sm" placeholder="mis. 100% guru kumpul Modul Ajar tepat waktu">
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Regulasi Acuan</label>
                        <input type="text" name="regulasi_acuan" id="pk_regulasi" class="form-control form-control-sm" placeholder="mis. KMA 1503/2025 & BSKAP 046/2025">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Target Waktu</label>
                        <input type="text" name="target_waktu" id="pk_waktu" class="form-control form-control-sm" placeholder="mis. Juli - Agustus 2026">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Penanggung Jawab (PIC)</label>
                        <input type="text" name="pic_nama" id="pk_pic" class="form-control form-control-sm" value="Wakil Kepala Kurikulum">
                    </div>
                    <div class="col-md-2 form-group">
                        <label class="small font-weight-bold">Status</label>
                        <select name="status" id="pk_status" class="form-control form-control-sm">
                            <option value="belum">Belum</option>
                            <option value="berjalan">Berjalan</option>
                            <option value="selesai">Selesai</option>
                            <option value="tertunda">Tertunda</option>
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label class="small font-weight-bold">Realisasi %</label>
                        <input type="number" name="realisasi_persen" id="pk_persen" class="form-control form-control-sm" value="0" min="0" max="100">
                    </div>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Catatan / Progres</label>
                    <textarea name="catatan" id="pk_catatan" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-sm btn-primary" id="btnSaveProker">
                    <i class="fas fa-save mr-1"></i> Simpan Program Kerja
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openProkerModal(row) {
    $('#formProker')[0].reset();
    if (row && row.id) {
        $('#modalProkerTitle').text('Edit Program Kerja Kurikulum');
        $('#pk_id').val(row.id);
        $('#pk_siklus').val(row.siklus);
        $('#pk_bidang').val(row.bidang);
        $('#pk_urutan').val(row.urutan);
        $('#pk_nama').val(row.nama_program);
        $('#pk_tujuan').val(row.tujuan || '');
        $('#pk_indikator').val(row.indikator_mutu || '');
        $('#pk_regulasi').val(row.regulasi_acuan || '');
        $('#pk_waktu').val(row.target_waktu || '');
        $('#pk_pic').val(row.pic_nama || '');
        $('#pk_status').val(row.status || 'belum');
        $('#pk_persen').val(row.realisasi_persen || 0);
        $('#pk_catatan').val(row.catatan || '');
    } else {
        $('#modalProkerTitle').text('Tambah Program Kerja Kurikulum');
        $('#pk_id').val(0);
    }
    $('#modalProker').modal('show');
}

$('#formProker').on('submit', function(e) {
    e.preventDefault();
    var btn = $('#btnSaveProker');
    btn.prop('disabled', true);
    $.ajax({
        url: base_url + 'kurikulum/save_proker',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(res) {
            if (res.status) {
                $('#modalProker').modal('hide');
                location.reload();
            } else {
                alert(res.message || 'Gagal menyimpan.');
                btn.prop('disabled', false);
            }
        },
        error: function() {
            alert('Terjadi kesalahan koneksi.');
            btn.prop('disabled', false);
        }
    });
});

function deleteProker(id) {
    if (!confirm('Hapus program kerja ini?')) return;
    $.post(base_url + 'kurikulum/delete_proker', { id: id }, function(res) {
        if (res.status) location.reload();
        else alert(res.message || 'Gagal menghapus.');
    }, 'json');
}
</script>
