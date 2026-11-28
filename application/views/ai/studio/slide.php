<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 text-dark font-weight-bold">
                        <?= nos_icon('file-text', 24, 'text-primary mr-2') ?><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0 mt-1"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-sm-6 text-sm-right mt-2 mt-sm-0">
                    <a href="<?= base_url('aistudio') ?>" class="btn btn-outline-secondary btn-sm mr-1">
                        <i class="fas fa-arrow-left mr-1"></i> Dashboard
                    </a>
                    <a href="<?= base_url('aistudio/media?jenis=slide_pptx') ?>" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-folder mr-1"></i> Pustaka Slide Saya
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <!-- Form Generator Slide -->
                <div class="col-lg-5 mb-4">
                    <div class="card border shadow-sm rounded-lg">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="card-title font-weight-bold mb-0 text-dark">
                                <i class="fas fa-sliders-h mr-1 text-primary"></i> Parameter Bahan Tayang
                            </h6>
                        </div>
                        <div class="card-body">
                            <form id="formGenerateSlide">
                                <div class="form-group">
                                    <label class="font-weight-bold small text-muted">MATA PELAJARAN</label>
                                    <select class="form-control form-control-sm" id="slideMapel" required>
                                        <option value="">-- Pilih Mata Pelajaran --</option>
                                        <?php foreach ($mapel_list as $m): ?>
                                            <option value="<?= $m->id_mapel ?>"><?= html_escape($m->nama_mapel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold small text-muted">FASE</label>
                                            <select class="form-control form-control-sm" id="slideFase">
                                                <option value="A">Fase A (SD 1-2)</option>
                                                <option value="B">Fase B (SD 3-4)</option>
                                                <option value="C">Fase C (SD 5-6)</option>
                                                <option value="D">Fase D (SMP 7-9)</option>
                                                <option value="E" selected>Fase E (SMA/MA 10)</option>
                                                <option value="F">Fase F (SMA/MA 11-12)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold small text-muted">DURASI KBM</label>
                                            <select class="form-control form-control-sm" id="slideDurasi">
                                                <option value="1 JP (45 Menit)">1 JP (45 Menit)</option>
                                                <option value="2 JP (90 Menit)" selected>2 JP (90 Menit)</option>
                                                <option value="3 JP (135 Menit)">3 JP (135 Menit)</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold small text-muted">JUDUL / TOPIK PEMBAHASAN</label>
                                    <input type="text" class="form-control form-control-sm" id="slideTopik" placeholder="Contoh: Analisis Struktur Data & Algoritma Search" required>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold small text-muted">CATATAN KHUSUS / TUJUAN MATERI</label>
                                    <textarea class="form-control form-control-sm" id="slideNotes" rows="3" placeholder="Sertakan studi kasus nyata, contoh kode, atau analogi keseharian siswa..."></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary btn-block font-weight-bold shadow-sm" id="btnProsesSlide">
                                    <i class="fas fa-magic mr-1"></i> Generate Paket Slide (.pptx)
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Preview & Riwayat Slide -->
                <div class="col-lg-7 mb-4">
                    <div class="card border shadow-sm rounded-lg">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="card-title font-weight-bold mb-0 text-dark">
                                <i class="fas fa-history mr-1 text-teal"></i> Riwayat Slide PPTX Siap Unduh
                            </h6>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($media_slide)): ?>
                                <div class="text-center py-5 text-muted">
                                    <?= nos_icon('file-text', 48, 'text-muted mb-2 opacity-50') ?>
                                    <p class="small mb-0">Belum ada slide presentasi yang dihasilkan.</p>
                                    <small>Isi formulir di sebelah kiri untuk membuat bahan tayang perdana Anda.</small>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="bg-light small text-muted text-uppercase">
                                            <tr>
                                                <th>Bahan Tayang</th>
                                                <th>Ukuran</th>
                                                <th>Tanggal</th>
                                                <th class="text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($media_slide as $s): ?>
                                                <tr>
                                                    <td>
                                                        <div class="font-weight-bold text-dark"><?= html_escape($s->judul_media) ?></div>
                                                        <small class="badge badge-light border">Format .pptx Asli</small>
                                                    </td>
                                                    <td class="small text-muted"><?= round($s->file_size / 1024, 1) ?> KB</td>
                                                    <td class="small text-muted"><?= date('d/m/Y', strtotime($s->created_at)) ?></td>
                                                    <td class="text-right">
                                                        <a href="<?= base_url($s->file_path) ?>" class="btn btn-xs btn-primary mr-1" download>
                                                            <i class="fas fa-download mr-1"></i> Unduh
                                                        </a>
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
            </div>
        </div>
    </section>
</div>

<script>
$(document).ready(function() {
    $('#formGenerateSlide').on('submit', function(e) {
        e.preventDefault();

        var topik = $('#slideTopik').val().trim();
        if (!topik) {
            Swal.fire('Perhatian', 'Topik materi wajib diisi!', 'warning');
            return;
        }

        var btn = $('#btnProsesSlide');
        var originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Sedang Merancang Slide PPTX...');

        var postData = {
            topik: topik,
            id_mapel: $('#slideMapel').val(),
            fase: $('#slideFase').val(),
            durasi: $('#slideDurasi').val(),
            notes: $('#slideNotes').val()
        };

        // CSRF Token handling
        var csrfName = '<?= $this->security->get_csrf_token_name() ?>';
        var csrfHash = '<?= $this->security->get_csrf_hash() ?>';
        postData[csrfName] = csrfHash;

        $.ajax({
            url: '<?= base_url("aistudio/ajax_generate_slide") ?>',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(originalText);
                if (res.success) {
                    Swal.fire({
                        title: 'Berhasil!',
                        text: res.message + ' (' + res.data.slide_count + ' slide siap diunduh)',
                        icon: 'success',
                        confirmButtonText: '<i class="fas fa-download mr-1"></i> Unduh File .pptx Sekarang',
                        showCancelButton: true,
                        cancelButtonText: 'Tutup'
                    }).then(function(result) {
                        if (result.isConfirmed) {
                            window.location.href = res.data.file_url;
                        }
                        location.reload();
                    });
                } else {
                    Swal.fire('Gagal', res.message || 'Terjadi kesalahan sistem.', 'error');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(originalText);
                var msg = 'Gagal menghubungi server.';
                try {
                    var json = JSON.parse(xhr.responseText);
                    if (json.message) msg = json.message;
                } catch(e) {}
                Swal.fire('Kesalahan', msg, 'error');
            }
        });
    });
});
</script>
