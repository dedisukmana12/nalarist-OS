<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 text-dark font-weight-bold">
                        <?= nos_icon('image', 24, 'text-purple mr-2') ?><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0 mt-1"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-sm-6 text-sm-right mt-2 mt-sm-0">
                    <a href="<?= base_url('aistudio') ?>" class="btn btn-outline-secondary btn-sm mr-1">
                        <i class="fas fa-arrow-left mr-1"></i> Dashboard
                    </a>
                    <a href="<?= base_url('aistudio/media?jenis=gambar_diagram') ?>" class="btn btn-outline-purple btn-sm">
                        <i class="fas fa-folder mr-1"></i> Pustaka Visual
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <!-- Form Generator Gambar -->
                <div class="col-lg-5 mb-4">
                    <div class="card border shadow-sm rounded-lg">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="card-title font-weight-bold mb-0 text-dark">
                                <i class="fas fa-paint-brush mr-1" style="color: #7e22ce;"></i> Konfigurasi Media Visual
                            </h6>
                        </div>
                        <div class="card-body">
                            <form id="formGenerateGambar">
                                <div class="form-group">
                                    <label class="font-weight-bold small text-muted">MATA PELAJARAN</label>
                                    <select class="form-control form-control-sm" id="imgMapel">
                                        <option value="">-- Umum / Lintas Mapel --</option>
                                        <?php foreach ($mapel_list as $m): ?>
                                            <option value="<?= $m->id_mapel ?>"><?= html_escape($m->nama_mapel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold small text-muted">GAYA VISUAL / ARTIFAK</label>
                                    <select class="form-control form-control-sm" id="imgStyle">
                                        <option value="vector_edu" selected>Ilustrasi Vektor Edukasi Bersih</option>
                                        <option value="diagram_schematic">Diagram Skematik Ilmiah & Berlabel</option>
                                        <option value="cartoon_infographic">Infografis & Kartun Pembelajaran Anak</option>
                                        <option value="coloring_sheet">Lembar Aktivitas / Gambar Hitam Putih (B/W)</option>
                                        <option value="realistic_historical">Ilustrasi Realistis Sejarah & Sains</option>
                                    </select>
                                </div>
                                <div class="row">
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold small text-muted">RASIO ASPEK</label>
                                            <select class="form-control form-control-sm" id="imgRatio">
                                                <option value="16:9" selected>16:9 (Layar / Slide)</option>
                                                <option value="1:1">1:1 (Kartu / Flashcard)</option>
                                                <option value="4:3">4:3 (Buku Teks)</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold small text-muted">SASARAN KELAS</label>
                                            <select class="form-control form-control-sm" id="imgTarget">
                                                <option value="sd">PAUD / SD / MI</option>
                                                <option value="smp">SMP / MTs</option>
                                                <option value="sma" selected>SMA / MA / SMK</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold small text-muted">DESKRIPSI OBJEK / KONSEP AJAR</label>
                                    <textarea class="form-control form-control-sm" id="imgPrompt" rows="4" placeholder="Contoh: Diagram proses fotosintesis pada daun hijau, memperlihatkan aliran cahaya matahari, air, CO2, dan pelepasan oksigen..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-purple btn-block font-weight-bold shadow-sm" style="background: #7e22ce; color: #fff;" id="btnProsesGambar">
                                    <i class="fas fa-magic mr-1"></i> Generate Gambar Edukasi
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Galeri Hasil Gambar -->
                <div class="col-lg-7 mb-4">
                    <div class="card border shadow-sm rounded-lg">
                        <div class="card-header bg-white border-bottom py-3">
                            <h6 class="card-title font-weight-bold mb-0 text-dark">
                                <i class="fas fa-images mr-1 text-purple"></i> Galeri Visual Edukasi
                            </h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($media_images)): ?>
                                <div class="text-center py-5 text-muted">
                                    <?= nos_icon('image', 48, 'text-muted mb-2 opacity-50') ?>
                                    <p class="small mb-0">Belum ada gambar yang dihasilkan.</p>
                                    <small>Gunakan panel di sebelah kiri untuk menghasilkan gambar pertama.</small>
                                </div>
                            <?php else: ?>
                                <div class="row">
                                    <?php foreach ($media_images as $img): ?>
                                        <div class="col-6 col-md-4 mb-3">
                                            <div class="card h-100 border rounded overflow-hidden shadow-none hover-shadow">
                                                <img src="<?= base_url($img->file_path) ?>" alt="<?= html_escape($img->judul_media) ?>" class="img-fluid" style="height: 120px; object-fit: cover;">
                                                <div class="p-2 small">
                                                    <div class="font-weight-bold text-truncate" title="<?= html_escape($img->judul_media) ?>">
                                                        <?= html_escape($img->judul_media) ?>
                                                    </div>
                                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                                        <a href="<?= base_url($img->file_path) ?>" target="_blank" class="btn btn-xs btn-light border" download>
                                                            <i class="fas fa-download"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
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
    $('#formGenerateGambar').on('submit', function(e) {
        e.preventDefault();

        var deskripsi = $('#imgPrompt').val().trim();
        if (!deskripsi) {
            Swal.fire('Perhatian', 'Deskripsi konsep ajar wajib diisi!', 'warning');
            return;
        }

        var btn = $('#btnProsesGambar');
        var originalText = btn.html();
        btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Sedang Mensintesis Visual...');

        var postData = {
            deskripsi: deskripsi,
            id_mapel: $('#imgMapel').val(),
            gaya: $('#imgStyle').val(),
            rasio: $('#imgRatio').val(),
            target_kelas: $('#imgTarget').val()
        };

        var csrfName = '<?= $this->security->get_csrf_token_name() ?>';
        var csrfHash = '<?= $this->security->get_csrf_hash() ?>';
        postData[csrfName] = csrfHash;

        $.ajax({
            url: '<?= base_url("aistudio/ajax_generate_gambar") ?>',
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html(originalText);
                if (res.success) {
                    Swal.fire({
                        title: 'Visual Berhasil Dibuat!',
                        html: '<div class="text-center"><img src="' + res.data.image_url + '" class="img-fluid rounded border mb-2" style="max-height: 250px;"><p class="small text-muted font-weight-bold">' + res.data.judul + '</p></div>',
                        icon: 'success',
                        confirmButtonText: '<i class="fas fa-download mr-1"></i> Unduh Gambar',
                        showCancelButton: true,
                        cancelButtonText: 'Tutup'
                    }).then(function(result) {
                        if (result.isConfirmed) {
                            window.open(res.data.image_url, '_blank');
                        }
                        location.reload();
                    });
                } else {
                    Swal.fire('Gagal', res.message || 'Terjadi kesalahan sistem.', 'error');
                }
            },
            error: function(xhr) {
                btn.prop('disabled', false).html(originalText);
                var msg = 'Gagal memproses visual.';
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
