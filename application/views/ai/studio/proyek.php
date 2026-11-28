<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 text-dark font-weight-bold">
                        <?= nos_icon('layers', 24, 'text-teal mr-2') ?><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0 mt-1"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-sm-6 text-sm-right mt-2 mt-sm-0">
                    <a href="<?= base_url('aistudio') ?>" class="btn btn-outline-secondary btn-sm mr-1">
                        <i class="fas fa-arrow-left mr-1"></i> Dashboard
                    </a>
                    <button type="button" class="btn btn-teal btn-sm shadow-sm" data-toggle="modal" data-target="#modalProyekBaru">
                        <i class="fas fa-plus-circle mr-1"></i> Mulai Proyek Estafet Baru
                    </button>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">

            <!-- Banner Alur Estafet 2025/2026 -->
            <div class="card border shadow-sm rounded-lg mb-4">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center justify-content-between flex-wrap text-center" style="gap: 10px;">
                        <div class="p-2 border rounded bg-light flex-fill">
                            <span class="badge badge-teal mb-1">1. CP Database</span>
                            <div class="font-weight-bold small">BSKAP 046/2025</div>
                        </div>
                        <div class="text-muted font-weight-bold">&rarr;</div>
                        <div class="p-2 border rounded bg-light flex-fill">
                            <span class="badge badge-primary mb-1">2. Rumusan TP & ATP</span>
                            <div class="font-weight-bold small">Kompetensi + Materi</div>
                        </div>
                        <div class="text-muted font-weight-bold">&rarr;</div>
                        <div class="p-2 border rounded bg-light flex-fill">
                            <span class="badge badge-info mb-1">3. Prota & Promes</span>
                            <div class="font-weight-bold small">Hitung JP Kaldik</div>
                        </div>
                        <div class="text-muted font-weight-bold">&rarr;</div>
                        <div class="p-2 border rounded bg-light flex-fill">
                            <span class="badge text-white mb-1" style="background: #7e22ce;">4. Modul Ajar</span>
                            <div class="font-weight-bold small">Deep Learning (.docx)</div>
                        </div>
                        <div class="text-muted font-weight-bold">&rarr;</div>
                        <div class="p-2 border rounded bg-light flex-fill">
                            <span class="badge badge-success mb-1">5. Media & CBT</span>
                            <div class="font-weight-bold small">Slide PPTX & Soal</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Daftar Proyek Pembelajaran -->
            <div class="card border shadow-sm rounded-lg">
                <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                    <h6 class="card-title font-weight-bold mb-0 text-dark">
                        <i class="fas fa-folder-open text-teal mr-1"></i> Proyek Pembelajaran Aktif Anda
                    </h6>
                    <span class="badge badge-light border">Total: <?= count($proyek_list) ?> Proyek</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($proyek_list)): ?>
                        <div class="text-center py-5 text-muted">
                            <?= nos_icon('layers', 48, 'text-muted mb-2 opacity-50') ?>
                            <h6 class="font-weight-bold text-dark mb-1">Belum Ada Proyek Pembelajaran</h6>
                            <p class="small text-muted mb-3">Mulai paket ajar baru untuk mengestafetkan Capaian Pembelajaran resmi ke seluruh dokumen Anda.</p>
                            <button type="button" class="btn btn-sm btn-teal" data-toggle="modal" data-target="#modalProyekBaru">
                                <i class="fas fa-plus mr-1"></i> Buat Proyek Estafet Pertama
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light small text-muted text-uppercase">
                                    <tr>
                                        <th>Judul Proyek Pembelajaran</th>
                                        <th>Mapel & Sasaran</th>
                                        <th>Tahapan Estafet Saat Ini</th>
                                        <th>Pembaruan</th>
                                        <th class="text-right">Aksi Studio</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($proyek_list as $p): ?>
                                        <tr>
                                            <td>
                                                <div class="font-weight-bold text-dark" style="font-size: 0.95rem;">
                                                    <?= html_escape($p->judul_proyek) ?>
                                                </div>
                                                <small class="text-muted">ID Proyek: #<?= $p->id ?></small>
                                            </td>
                                            <td>
                                                <span class="badge badge-light border font-weight-bold"><?= html_escape($p->nama_mapel ?: 'Umum') ?></span>
                                                <span class="badge badge-info">Fase <?= html_escape($p->fase) ?> (Kelas <?= html_escape($p->tingkat) ?>)</span>
                                            </td>
                                            <td>
                                                <?php
                                                $badgeClass = 'badge-secondary';
                                                $badgeText  = 'Draft Proyek';
                                                if ($p->status_tahap === 'tp_done') {
                                                    $badgeClass = 'badge-warning';
                                                    $badgeText  = 'TP & ATP Siap';
                                                } elseif ($p->status_tahap === 'prota_done') {
                                                    $badgeClass = 'badge-info';
                                                    $badgeText  = 'Prota & Promes Siap';
                                                } elseif ($p->status_tahap === 'modul_done') {
                                                    $badgeClass = 'badge-primary';
                                                    $badgeText  = 'Modul Ajar Siap (.docx)';
                                                } elseif ($p->status_tahap === 'complete') {
                                                    $badgeClass = 'badge-success';
                                                    $badgeText  = 'Paket Lengkap Siap';
                                                }
                                                ?>
                                                <span class="badge <?= $badgeClass ?> px-2 py-1"><?= $badgeText ?></span>
                                            </td>
                                            <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($p->updated_at)) ?></td>
                                            <td class="text-right">
                                                <button type="button" class="btn btn-xs btn-outline-teal btnAksiProyek mr-1"
                                                        data-id="<?= $p->id ?>"
                                                        data-judul="<?= html_escape($p->judul_proyek) ?>"
                                                        data-mapel="<?= html_escape($p->nama_mapel) ?>"
                                                        data-fase="<?= html_escape($p->fase) ?>"
                                                        data-tahap="<?= html_escape($p->status_tahap) ?>">
                                                    <i class="fas fa-play-circle mr-1"></i> Buka Alur
                                                </button>
                                                <?php if ($p->status_tahap === 'complete' || $p->status_tahap === 'modul_done'): ?>
                                                    <a href="<?= base_url('aistudio/export_bundle?id_proyek=' . $p->id) ?>" class="btn btn-xs btn-success mr-1" title="Unduh Paket Supervisi (ZIP)">
                                                        <i class="fas fa-file-archive mr-1"></i> Unduh ZIP
                                                    </a>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-xs btn-outline-danger btnHapusProyek" data-id="<?= $p->id ?>" title="Hapus Proyek">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </section>
</div>

<!-- Modal Proyek Baru -->
<div class="modal fade" id="modalProyekBaru" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold">
                    <i class="fas fa-plus-circle mr-2"></i> Mulai Proyek Estafet Ajar Baru
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formProyekBaru">
                <div class="modal-body">
                    <div class="alert alert-light border small text-muted mb-3" style="border-left: 3px solid #00897b !important;">
                        <i class="fas fa-shield-alt text-teal mr-1"></i> Data Capaian Pembelajaran ditarik langsung secara literal dari basis data resmi BSKAP No. 046/2025 dan KMA 1503/2025 tanpa halusinasi.
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold small text-muted">JUDUL PROYEK PEMBELAJARAN</label>
                        <input type="text" class="form-control" id="inpJudulProyek" placeholder="Contoh: Paket Ajar Analisis Data & Visualisasi Informasi" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="font-weight-bold small text-muted">MATA PELAJARAN</label>
                                <select class="form-control" id="inpMapelProyek" required>
                                    <option value="">-- Pilih Mata Pelajaran --</option>
                                    <?php foreach ($mapel_list as $m): ?>
                                        <option value="<?= $m->id_mapel ?>"><?= html_escape($m->nama_mapel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold small text-muted">FASE</label>
                                <select class="form-control" id="inpFaseProyek">
                                    <option value="A">Fase A (SD 1-2)</option>
                                    <option value="B">Fase B (SD 3-4)</option>
                                    <option value="C">Fase C (SD 5-6)</option>
                                    <option value="D">Fase D (SMP 7-9)</option>
                                    <option value="E" selected>Fase E (SMA/MA 10)</option>
                                    <option value="F">Fase F (SMA/MA 11-12)</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="font-weight-bold small text-muted">KELAS / TINGKAT</label>
                                <select class="form-control" id="inpTingkatProyek">
                                    <option value="X" selected>Kelas X</option>
                                    <option value="XI">Kelas XI</option>
                                    <option value="XII">Kelas XII</option>
                                    <option value="VII">Kelas VII</option>
                                    <option value="VIII">Kelas VIII</option>
                                    <option value="IX">Kelas IX</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold small text-muted d-flex justify-content-between">
                            <span>PILIH CAPAIAN PEMBELAJARAN (CP) RESMI DARI DATABASE</span>
                            <span class="text-teal" id="lblLoadingCp" style="display: none;"><i class="fas fa-spinner fa-spin mr-1"></i> Memuat CP...</span>
                        </label>
                        <select class="form-control" id="inpCpProyek">
                            <option value="">-- Pilih Mapel & Fase Terlebih Dahulu --</option>
                        </select>
                        <small class="form-text text-muted" id="txtNarasiCpPreview"></small>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-teal btn-sm font-weight-bold" id="btnSimpanProyek">
                        <i class="fas fa-check-circle mr-1"></i> Buat Proyek & Mulai Estafet
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Workflow Estafet Proyek -->
<div class="modal fade" id="modalWorkflow" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl" role="document">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <div>
                    <h5 class="modal-title font-weight-bold mb-0" id="wfJudulProyek">Alur Estafet Proyek</h5>
                    <small class="text-teal" id="wfSubInfo">Mapel • Fase</small>
                </div>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body p-4 bg-light">
                <input type="hidden" id="wfActiveProyekId">

                <!-- 4 Action Cards Stepper -->
                <div class="row">
                    <!-- Step 1: TP & ATP -->
                    <div class="col-md-4 mb-3">
                        <div class="card h-100 border rounded-lg shadow-sm">
                            <div class="card-body">
                                <span class="badge badge-primary mb-2">Tahap 1</span>
                                <h6 class="font-weight-bold text-dark">Rumusan TP & ATP</h6>
                                <p class="small text-muted">Dekonstruksi Capaian Pembelajaran (CP) menjadi Kompetensi terukur dan Lingkup Materi sesuai Alternatif 2 PPA.</p>
                                <button type="button" class="btn btn-outline-primary btn-sm btn-block font-weight-bold" id="btnDeriveTp">
                                    <i class="fas fa-cogs mr-1"></i> Rumuskan TP & ATP
                                </button>
                                <div id="resTpBlock" class="mt-2 small text-success font-weight-bold" style="display: none;">
                                    <i class="fas fa-check-circle"></i> TP & ATP Siap!
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2: Prota & Promes -->
                    <div class="col-md-4 mb-3">
                        <div class="card h-100 border rounded-lg shadow-sm">
                            <div class="card-body">
                                <span class="badge badge-info mb-2">Tahap 2</span>
                                <h6 class="font-weight-bold text-dark">Prota & Promes</h6>
                                <p class="small text-muted">Kalkulasi Jam Pelajaran riil (JP) berbasis kalender akademik dan distribusi matriks mingguan semester.</p>
                                <button type="button" class="btn btn-outline-info btn-sm btn-block font-weight-bold" id="btnCalcProta">
                                    <i class="fas fa-calendar-alt mr-1"></i> Hitung Prota & Promes
                                </button>
                                <div id="resProtaBlock" class="mt-2 small text-info font-weight-bold" style="display: none;">
                                    <i class="fas fa-check-circle"></i> Prota & Promes Siap!
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Modul Ajar Deep Learning -->
                    <div class="col-md-4 mb-3">
                        <div class="card h-100 border rounded-lg shadow-sm">
                            <div class="card-body">
                                <span class="badge text-white mb-2" style="background: #7e22ce;">Tahap 3</span>
                                <h6 class="font-weight-bold text-dark">Modul Ajar Deep Learning</h6>
                                <p class="small text-muted">Susun Modul Ajar lengkap (Mindful, Meaningful, Joyful, KKTP, & 8DPL) dan ekspor ke Word (.docx) resmi.</p>
                                <button type="button" class="btn btn-sm btn-block text-white font-weight-bold" style="background: #7e22ce;" id="btnGenModul">
                                    <i class="fas fa-file-word mr-1"></i> Susun Modul Ajar (.docx)
                                </button>
                                <div id="resModulBlock" class="mt-2" style="display: none;">
                                    <a href="#" id="linkDownloadModul" class="btn btn-xs btn-success btn-block" download>
                                        <i class="fas fa-download mr-1"></i> Unduh Modul Ajar (.docx)
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Row 2: LKPD, Kisi-Kisi, Injeksi CBT -->
                <div class="row">
                    <!-- Step 4: LKPD -->
                    <div class="col-md-4 mb-3">
                        <div class="card h-100 border rounded-lg shadow-sm">
                            <div class="card-body">
                                <span class="badge badge-warning mb-2">Tahap 4</span>
                                <h6 class="font-weight-bold text-dark">Lembar Kerja (LKPD)</h6>
                                <p class="small text-muted">Format aktivitas peserta didik, studi kasus kontekstual, petunjuk kerja kelompok, dan rubrik penilaian diri.</p>
                                <button type="button" class="btn btn-outline-warning btn-sm btn-block font-weight-bold text-dark" id="btnGenLkpd">
                                    <i class="fas fa-file-alt mr-1"></i> Susun LKPD (.docx)
                                </button>
                                <div id="resLkpdBlock" class="mt-2" style="display: none;">
                                    <a href="#" id="linkDownloadLkpd" class="btn btn-xs btn-warning btn-block text-dark font-weight-bold" download>
                                        <i class="fas fa-download mr-1"></i> Unduh LKPD (.docx)
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 5: Kisi-Kisi HOTS -->
                    <div class="col-md-4 mb-3">
                        <div class="card h-100 border rounded-lg shadow-sm">
                            <div class="card-body">
                                <span class="badge badge-secondary mb-2">Tahap 5</span>
                                <h6 class="font-weight-bold text-dark">Kisi-Kisi Asesmen HOTS</h6>
                                <p class="small text-muted">Matriks pemetaan TP ke Indikator Soal, Level Kognitif (L1, L2, L3/HOTS), dan bentuk soal evaluasi.</p>
                                <button type="button" class="btn btn-outline-secondary btn-sm btn-block font-weight-bold" id="btnGenKisiKisi">
                                    <i class="fas fa-table mr-1"></i> Susun Kisi-Kisi
                                </button>
                                <div id="resKisiBlock" class="mt-2 small text-secondary font-weight-bold" style="display: none;">
                                    <i class="fas fa-check-circle"></i> Kisi-Kisi Asesmen Siap!
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 6: Injeksi Bank Soal CBT -->
                    <div class="col-md-4 mb-3">
                        <div class="card h-100 border rounded-lg shadow-sm" style="border-color: #10b981 !important;">
                            <div class="card-body">
                                <span class="badge badge-success mb-2">Tahap 6</span>
                                <h6 class="font-weight-bold text-dark">Injeksi Bank Soal CBT</h6>
                                <p class="small text-muted">Generate butir soal nyata (PG, PG Kompleks, Esai) dengan stimulus dan langsung masukkan ke Bank Soal CBT NOS.</p>
                                <button type="button" class="btn btn-success btn-sm btn-block font-weight-bold shadow-sm" id="btnInjectCbt">
                                    <i class="fas fa-bolt mr-1"></i> Injeksi ke Bank Soal CBT
                                </button>
                                <div id="resCbtBlock" class="mt-2 small text-success font-weight-bold" style="display: none;">
                                    <i class="fas fa-check-double mr-1"></i> Soal Terinjeksi di CBT!
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Result Detail Panel -->
                <div class="card border rounded-lg shadow-sm mt-3" id="panelDetailHasil" style="display: none;">
                    <div class="card-header bg-white font-weight-bold small text-uppercase" id="titleDetailHasil">
                        Hasil Pemrosesan
                    </div>
                    <div class="card-body" id="bodyDetailHasil" style="max-height: 300px; overflow-y: auto;">
                    </div>
                </div>

            </div>
            <div class="modal-footer bg-white d-flex justify-content-between">
                <div>
                    <a href="#" id="btnDownloadZipBundle" class="btn btn-sm btn-success font-weight-bold" style="display: none;" target="_blank">
                        <i class="fas fa-file-archive mr-1"></i> Unduh Paket Supervisi Guru Lengkap (.ZIP)
                    </a>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup Alur</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    var csrfName = '<?= $this->security->get_csrf_token_name() ?>';
    var csrfHash = '<?= $this->security->get_csrf_hash() ?>';

    // Auto load CP saat mapel / fase berganti
    $('#inpMapelProyek, #inpFaseProyek').on('change', function() {
        var mapel = $('#inpMapelProyek').val();
        var fase  = $('#inpFaseProyek').val();
        if (!mapel) return;

        $('#lblLoadingCp').show();
        $.getJSON('<?= base_url("aistudio/ajax_get_cp") ?>', { id_mapel: mapel, fase: fase }, function(res) {
            $('#lblLoadingCp').hide();
            var select = $('#inpCpProyek');
            select.empty();
            if (res.success && res.data.length > 0) {
                $.each(res.data, function(i, cp) {
                    select.append($('<option>', {
                        value: cp.id,
                        text: '[' + cp.sumber_regulasi + '] ' + cp.elemen,
                        'data-narasi': cp.narasi_cp
                    }));
                });
                $('#txtNarasiCpPreview').text(res.data[0].narasi_cp);
            } else {
                select.append($('<option>', {
                    value: '',
                    text: '-- Gunakan Rumusan Standar Nasional --'
                }));
                $('#txtNarasiCpPreview').text('Capaian Pembelajaran umum standar Kemendikdasmen BSKAP 046/2025.');
            }
        });
    });

    $('#inpCpProyek').on('change', function() {
        var narasi = $(this).find(':selected').data('narasi') || '';
        $('#txtNarasiCpPreview').text(narasi);
    });

    // Submit Buat Proyek Baru
    $('#formProyekBaru').on('submit', function(e) {
        e.preventDefault();
        var btn = $('#btnSimpanProyek');
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');

        var data = {
            judul_proyek: $('#inpJudulProyek').val().trim(),
            id_mapel: $('#inpMapelProyek').val(),
            fase: $('#inpFaseProyek').val(),
            tingkat: $('#inpTingkatProyek').val(),
            id_cp: $('#inpCpProyek').val()
        };
        data[csrfName] = csrfHash;

        $.post('<?= base_url("aistudio/ajax_create_proyek") ?>', data, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-check-circle mr-1"></i> Buat Proyek & Mulai Estafet');
            if (res.success) {
                $('#modalProyekBaru').modal('hide');
                Swal.fire({
                    title: 'Proyek Berhasil Dibuat!',
                    text: 'Proyek ' + res.data.judul_proyek + ' siap diestafetkan.',
                    icon: 'success',
                    timer: 1500,
                    showConfirmButton: false
                }).then(function() {
                    location.reload();
                });
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false).html('<i class="fas fa-check-circle mr-1"></i> Buat Proyek & Mulai Estafet');
            Swal.fire('Error', 'Gagal menghubungi server.', 'error');
        });
    });

    // Buka Modal Workflow
    $('.btnAksiProyek').on('click', function() {
        var id    = $(this).data('id');
        var judul = $(this).data('judul');
        var mapel = $(this).data('mapel');
        var fase  = $(this).data('fase');
        var tahap = $(this).data('tahap');

        $('#wfActiveProyekId').val(id);
        $('#wfJudulProyek').text(judul);
        $('#wfSubInfo').text(mapel + ' • Fase ' + fase);

        // Reset display
        $('#resTpBlock').toggle(tahap === 'tp_done' || tahap === 'prota_done' || tahap === 'modul_done' || tahap === 'complete');
        $('#resProtaBlock').toggle(tahap === 'prota_done' || tahap === 'modul_done' || tahap === 'complete');
        $('#panelDetailHasil').hide();

        if (tahap === 'complete' || tahap === 'modul_done') {
            $('#btnDownloadZipBundle').attr('href', '<?= base_url("aistudio/export_bundle?id_proyek=") ?>' + id).show();
        } else {
            $('#btnDownloadZipBundle').hide();
        }

        $('#modalWorkflow').modal('show');
    });

    // Tahap 1: Rumuskan TP & ATP
    $('#btnDeriveTp').on('click', function() {
        var id = $('#wfActiveProyekId').val();
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Membedah CP...');

        var data = { id_proyek: id };
        data[csrfName] = csrfHash;

        $.post('<?= base_url("aistudio/ajax_derive_tp") ?>', data, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-cogs mr-1"></i> Rumuskan TP & ATP');
            if (res.success) {
                $('#resTpBlock').show();
                var html = '<ul class="list-group list-group-flush small">';
                $.each(res.data.tp_list, function(i, tp) {
                    html += '<li class="list-group-item"><strong>' + tp.kode_tp + ':</strong> ' + tp.rumusan_tp + '<br><span class="badge badge-light border">Kompetensi: ' + tp.kompetensi + '</span> <span class="badge badge-info">8DPL: ' + (tp.dimensi_8dpl ? tp.dimensi_8dpl.join(', ') : 'Penalaran Kritis') + '</span></li>';
                });
                html += '</ul>';

                $('#titleDetailHasil').html('<i class="fas fa-check text-success mr-1"></i> Hasil Rumusan Tujuan Pembelajaran (Alternatif 2 PPA)');
                $('#bodyDetailHasil').html(html);
                $('#panelDetailHasil').slideDown();
                Swal.fire('Sukses', res.message, 'success');
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    // Tahap 2: Hitung Prota & Promes
    $('#btnCalcProta').on('click', function() {
        var id = $('#wfActiveProyekId').val();
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menghitung Kaldik...');

        var data = { id_proyek: id };
        data[csrfName] = csrfHash;

        $.post('<?= base_url("aistudio/ajax_calculate_prota_promes") ?>', data, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-calendar-alt mr-1"></i> Hitung Prota & Promes');
            if (res.success) {
                $('#resProtaBlock').show();
                var html = '<div class="small"><strong>Total Jam Efektif Semester Gasal:</strong> ' + res.data.prota.semester_gasal.total_jp + ' JP (' + res.data.prota.semester_gasal.minggu_efektif + ' Minggu Efektif)<br><strong>Total Jam Efektif Semester Genap:</strong> ' + res.data.prota.semester_genap.total_jp + ' JP (' + res.data.prota.semester_genap.minggu_efektif + ' Minggu Efektif)</div>';
                $('#titleDetailHasil').html('<i class="fas fa-check text-info mr-1"></i> Hasil Perhitungan Prota & Promes');
                $('#bodyDetailHasil').html(html);
                $('#panelDetailHasil').slideDown();
                Swal.fire('Sukses', res.message, 'success');
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    // Tahap 3: Susun Modul Ajar (.docx)
    $('#btnGenModul').on('click', function() {
        var id = $('#wfActiveProyekId').val();
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengompilasi Modul Word...');

        var data = { id_proyek: id };
        data[csrfName] = csrfHash;

        $.post('<?= base_url("aistudio/ajax_generate_modul_ajar") ?>', data, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-file-word mr-1"></i> Susun Modul Ajar (.docx)');
            if (res.success) {
                $('#linkDownloadModul').attr('href', res.data.file_url);
                $('#resModulBlock').show();
                Swal.fire({
                    title: 'Modul Ajar Siap!',
                    text: res.message,
                    icon: 'success',
                    confirmButtonText: '<i class="fas fa-download mr-1"></i> Unduh File .docx Sekarang',
                    showCancelButton: true,
                    cancelButtonText: 'Tutup'
                }).then(function(r) {
                    if (r.isConfirmed) {
                        window.location.href = res.data.file_url;
                    }
                });
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    // Tahap 4: Susun LKPD (.docx)
    $('#btnGenLkpd').on('click', function() {
        var id = $('#wfActiveProyekId').val();
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengompilasi LKPD...');

        var data = { id_proyek: id };
        data[csrfName] = csrfHash;

        $.post('<?= base_url("aistudio/ajax_generate_lkpd") ?>', data, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-file-alt mr-1"></i> Susun LKPD (.docx)');
            if (res.success) {
                $('#linkDownloadLkpd').attr('href', res.data.file_url);
                $('#resLkpdBlock').show();
                Swal.fire({
                    title: 'LKPD Siswa Siap!',
                    text: res.message,
                    icon: 'success',
                    confirmButtonText: '<i class="fas fa-download mr-1"></i> Unduh LKPD (.docx)',
                    showCancelButton: true,
                    cancelButtonText: 'Tutup'
                }).then(function(r) {
                    if (r.isConfirmed) {
                        window.location.href = res.data.file_url;
                    }
                });
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    // Tahap 5: Susun Kisi-Kisi HOTS
    $('#btnGenKisiKisi').on('click', function() {
        var id = $('#wfActiveProyekId').val();
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyusun Matriks...');

        var data = { id_proyek: id };
        data[csrfName] = csrfHash;

        $.post('<?= base_url("aistudio/ajax_generate_kisi_kisi") ?>', data, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-table mr-1"></i> Susun Kisi-Kisi');
            if (res.success) {
                $('#resKisiBlock').show();
                var html = '<div class="table-responsive"><table class="table table-sm table-bordered mb-0 small"><thead class="bg-light"><tr><th>No</th><th>TP</th><th>Indikator Soal</th><th>Level</th><th>Bentuk</th></tr></thead><tbody>';
                $.each(res.data.kisi_kisi, function(i, k) {
                    html += '<tr><td>' + k.nomor + '</td><td>' + k.kode_tp + '</td><td>' + k.indikator_soal + '</td><td><span class="badge badge-info">' + k.level_kognitif + '</span></td><td>' + k.bentuk_soal + '</td></tr>';
                });
                html += '</tbody></table></div>';
                $('#titleDetailHasil').html('<i class="fas fa-check text-secondary mr-1"></i> Matriks Kisi-Kisi Asesmen HOTS');
                $('#bodyDetailHasil').html(html);
                $('#panelDetailHasil').slideDown();
                Swal.fire('Sukses', res.message, 'success');
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    // Tahap 6: Injeksi Bank Soal CBT
    $('#btnInjectCbt').on('click', function() {
        var id = $('#wfActiveProyekId').val();
        var btn = $(this);
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menginjeksi CBT...');

        var data = { id_proyek: id };
        data[csrfName] = csrfHash;

        $.post('<?= base_url("aistudio/ajax_inject_cbt") ?>', data, function(res) {
            btn.prop('disabled', false).html('<i class="fas fa-bolt mr-1"></i> Injeksi ke Bank Soal CBT');
            if (res.success) {
                $('#resCbtBlock').show();
                $('#btnDownloadZipBundle').attr('href', '<?= base_url("aistudio/export_bundle?id_proyek=") ?>' + id).fadeIn();
                Swal.fire({
                    title: 'Soal Terinjeksi ke CBT!',
                    text: res.message,
                    icon: 'success',
                    confirmButtonText: '<i class="fas fa-external-link-alt mr-1"></i> Buka Bank Soal CBT',
                    showCancelButton: true,
                    cancelButtonText: 'Tutup'
                }).then(function(r) {
                    if (r.isConfirmed) {
                        window.location.href = res.data.bank_url;
                    }
                });
            } else {
                Swal.fire('Gagal', res.message, 'error');
            }
        }, 'json');
    });

    // Hapus Proyek
    $('.btnHapusProyek').on('click', function() {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Hapus Proyek?',
            text: 'Proyek pembelajaran ini akan dihapus secara permanen.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Hapus'
        }).then(function(result) {
            if (result.isConfirmed) {
                var data = { id: id };
                data[csrfName] = csrfHash;
                $.post('<?= base_url("aistudio/ajax_delete_proyek") ?>', data, function(res) {
                    if (res.success) {
                        location.reload();
                    } else {
                        Swal.fire('Gagal', res.message, 'error');
                    }
                }, 'json');
            }
        });
    });
});
</script>
