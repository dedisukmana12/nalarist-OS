<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 text-dark font-weight-bold">
                        <?= nos_icon('folder', 24, 'text-teal mr-2') ?><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0 mt-1"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-sm-6 text-sm-right mt-2 mt-sm-0">
                    <a href="<?= base_url('aistudio') ?>" class="btn btn-outline-secondary btn-sm mr-1">
                        <i class="fas fa-arrow-left mr-1"></i> Dashboard Studio
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <!-- Filter Kategori Media -->
            <div class="card border shadow-sm rounded-lg mb-4">
                <div class="card-body p-2 d-flex align-items-center justify-content-between flex-wrap">
                    <div class="btn-group btn-group-sm m-1" role="group">
                        <a href="<?= base_url('aistudio/media') ?>" class="btn <?= empty($filter_jns) ? 'btn-teal' : 'btn-light border' ?>">
                            Semua Media
                        </a>
                        <a href="<?= base_url('aistudio/media?jenis=slide_pptx') ?>" class="btn <?= $filter_jns === 'slide_pptx' ? 'btn-primary' : 'btn-light border' ?>">
                            Slide Presentasi (.pptx)
                        </a>
                        <a href="<?= base_url('aistudio/media?jenis=gambar_diagram') ?>" class="btn <?= $filter_jns === 'gambar_diagram' ? 'btn-purple text-white' : 'btn-light border' ?>">
                            Gambar & Diagram
                        </a>
                        <a href="<?= base_url('aistudio/media?jenis=lkpd_docx') ?>" class="btn <?= $filter_jns === 'lkpd_docx' ? 'btn-info' : 'btn-light border' ?>">
                            LKPD & Dokumen (.docx)
                        </a>
                    </div>
                </div>
            </div>

            <!-- List Media -->
            <div class="card border shadow-sm rounded-lg">
                <div class="card-body p-0">
                    <?php if (empty($media_list)): ?>
                        <div class="text-center py-5 text-muted">
                            <?= nos_icon('folder', 48, 'text-muted mb-2 opacity-50') ?>
                            <p class="small mb-2">Belum ada aset media digital yang tersimpan.</p>
                            <a href="<?= base_url('aistudio/slide') ?>" class="btn btn-xs btn-primary mr-1">Buat Slide</a>
                            <a href="<?= base_url('aistudio/gambar') ?>" class="btn btn-xs btn-outline-secondary">Buat Gambar</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-light small text-muted text-uppercase">
                                    <tr>
                                        <th>Nama Aset Media</th>
                                        <th>Jenis & Format</th>
                                        <th>Proyek Terkait</th>
                                        <th>Status Terbit</th>
                                        <th>Ukuran</th>
                                        <th>Dibuat</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($media_list as $m): ?>
                                        <tr>
                                            <td>
                                                <div class="font-weight-bold text-dark"><?= html_escape($m->judul_media) ?></div>
                                                <small class="text-muted font-italic"><?= html_escape(substr($m->prompt_digunakan ?: '', 0, 60)) ?>...</small>
                                            </td>
                                            <td>
                                                <span class="badge badge-light border">
                                                    <?= strtoupper(str_replace('_', ' ', $m->jenis_media)) ?>
                                                </span>
                                            </td>
                                            <td><?= html_escape($m->judul_proyek ?: 'Mandiri (Tanpa Proyek)') ?></td>
                                            <td>
                                                <?php if (!empty($m->terbit_ke_materi)): ?>
                                                    <span class="badge badge-success"><i class="fas fa-check-circle mr-1"></i> Terbit di E-Learning</span>
                                                <?php else: ?>
                                                    <span class="badge badge-light border text-muted">Belum Terbit</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="small text-muted"><?= round($m->file_size / 1024, 1) ?> KB</td>
                                            <td class="small text-muted"><?= date('d/m/Y', strtotime($m->created_at)) ?></td>
                                            <td class="text-right">
                                                <a href="<?= base_url($m->file_path) ?>" class="btn btn-xs btn-light border mr-1" download title="Unduh Berkas">
                                                    <i class="fas fa-download"></i>
                                                </a>
                                                <?php if (empty($m->terbit_ke_materi)): ?>
                                                    <button type="button" class="btn btn-xs btn-outline-success btnTerbitMateri mr-1"
                                                            data-id="<?= $m->id ?>"
                                                            data-judul="<?= html_escape($m->judul_media) ?>"
                                                            title="Terbitkan ke E-Learning Siswa">
                                                        <i class="fas fa-paper-plane mr-1"></i> Terbitkan
                                                    </button>
                                                <?php else: ?>
                                                    <a href="<?= base_url('kelasmateri/materi') ?>" class="btn btn-xs btn-outline-info mr-1" title="Buka di E-Learning">
                                                        <i class="fas fa-external-link-alt mr-1"></i> Lihat Materi
                                                    </a>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-xs btn-outline-danger btnHapusMedia" data-id="<?= $m->id ?>" title="Hapus Media">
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

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Tombol Terbitkan ke E-Learning
    document.querySelectorAll('.btnTerbitMateri').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var mediaId = this.dataset.id;
            var judul = this.dataset.judul;

            Swal.fire({
                title: 'Terbitkan ke E-Learning?',
                html: 'Media pembelajaran <strong>' + judul + '</strong> akan disematkan ke modul bahan ajar siswa aktif.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#00897b',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="fas fa-paper-plane mr-1"></i> Ya, Terbitkan Sekarang',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: 'Menerbitkan Media...',
                        text: 'Menghubungkan ke basis data kelas dan e-learning...',
                        allowOutsideClick: false,
                        didOpen: function() { Swal.showLoading(); }
                    });

                    var formData = new FormData();
                    formData.append('id_media', mediaId);
                    formData.append('judul_materi', judul);

                    fetch('<?= base_url("aistudio/ajax_publish_to_materi") ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(function(res) { return res.json(); })
                    .then(function(res) {
                        if (res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil Diterbitkan!',
                                text: res.message,
                                confirmButtonColor: '#00897b'
                            }).then(function() {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Menerbitkan',
                                text: res.message || 'Terjadi kesalahan sistem.',
                                confirmButtonColor: '#00897b'
                            });
                        }
                    })
                    .catch(function(err) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Error Jaringan',
                            text: err.message,
                            confirmButtonColor: '#00897b'
                        });
                    });
                }
            });
        });
    });

    // Tombol Hapus Media
    document.querySelectorAll('.btnHapusMedia').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var mediaId = this.dataset.id;

            Swal.fire({
                title: 'Hapus Media Ini?',
                text: 'Berkas fisik dan data media digital ini akan dihapus permanen.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e53935',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal'
            }).then(function(result) {
                if (result.isConfirmed) {
                    var formData = new FormData();
                    formData.append('id_media', mediaId);

                    fetch('<?= base_url("aistudio/ajax_delete_media") ?>', {
                        method: 'POST',
                        body: formData
                    })
                    .then(function(res) { return res.json(); })
                    .then(function(res) {
                        if (res.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Terhapus!',
                                text: res.message,
                                timer: 1500,
                                showConfirmButton: false
                            }).then(function() {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Hapus',
                                text: res.message,
                                confirmButtonColor: '#00897b'
                            });
                        }
                    });
                }
            });
        });
    });
});
</script>
