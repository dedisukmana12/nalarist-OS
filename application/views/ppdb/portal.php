<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$logoKanan = !empty($setting->logo_kanan) ? base_url($setting->logo_kanan) : base_url('assets/img/brand-mark.svg');
$namaSekolah = !empty($setting->sekolah) ? html_escape($setting->sekolah) : 'MA BojongJati';
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $judul ?> — <?= $namaSekolah ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/fonts/plus-jakarta-sans/plus-jakarta-sans.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/fontawesome-free/css/all.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/adminlte/dist/css/adminlte.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/tokens.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/app/css/nos/modern-core.css?v=20261124') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/sweetalert2/sweetalert2.min.css') ?>">
    <script src="<?= base_url('assets/plugins/jquery/jquery.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?= base_url('assets/plugins/sweetalert2/sweetalert2.min.js') ?>"></script>
    <style>
        body { background: #f8fafc; font-family: 'Plus Jakarta Sans', sans-serif; color: #1e293b; }
        .portal-header { background: #fff; border-bottom: 1px solid #e2e8f0; padding: 0.85rem 1rem; }
    </style>
</head>
<body>
    <header class="portal-header shadow-sm sticky-top">
        <div class="container d-flex align-items-center justify-content-between">
            <a href="<?= base_url('ppdb') ?>" class="d-flex align-items-center text-dark" style="gap: 0.5rem; text-decoration: none;">
                <img src="<?= $logoKanan ?>" alt="Logo" style="height: 36px;">
                <strong style="color: #064e3b;"><?= $namaSekolah ?></strong>
            </a>
            <div>
                <?php if ($peserta): ?>
                    <a href="<?= base_url('ppdb') ?>" class="btn btn-sm btn-outline-danger">
                        <i class="fas fa-sign-out-alt mr-1"></i> Keluar
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('ppdb') ?>" class="btn btn-sm btn-outline-secondary">
                        &larr; Beranda PPDB
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <main class="py-4">
        <div class="container" style="max-width: 900px;">
            <?php if (!$peserta): ?>
                <!-- Login Box Peserta -->
                <div class="card border-0 shadow-sm mx-auto" style="max-width: 440px; border-radius: 16px;">
                    <div class="card-body p-4 text-center">
                        <div class="mb-3 text-success">
                            <i class="fas fa-id-card-alt fa-3x"></i>
                        </div>
                        <h4 class="font-weight-bold mb-1">Masuk Portal Calon Siswa</h4>
                        <p class="text-muted small mb-4">Masukkan Nomor Peserta dan PIN yang Anda terima saat mendaftar.</p>

                        <form id="formLoginPortal">
                            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                            <div class="form-group text-left">
                                <label class="small font-weight-bold text-muted">Nomor Peserta</label>
                                <input type="text" name="no_peserta" class="form-control nos-tabular font-weight-bold" placeholder="Misal: PPDB-2601-0001" required>
                            </div>
                            <div class="form-group text-left mb-4">
                                <label class="small font-weight-bold text-muted">PIN 4-Digit</label>
                                <input type="password" name="auth_pin" maxlength="6" class="form-control nos-tabular text-center font-weight-bold" placeholder="••••" required>
                            </div>
                            <button type="submit" class="btn btn-success btn-block py-2 font-weight-bold" id="btnLoginPortal">
                                <i class="fas fa-sign-in-alt mr-1"></i> Masuk ke Akun
                            </button>
                        </form>
                        <div class="mt-4 pt-3 border-top small text-muted">
                            Belum mendaftar? <a href="<?= base_url('ppdb/daftar') ?>" class="font-weight-bold text-success">Daftar Siswa Baru Sekarang</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- Dashboard Calon Siswa Terdaftar -->
                <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.5rem;">
                    <div>
                        <span class="badge badge-success px-2 py-1 mb-1 font-weight-bold">
                            <i class="fas fa-check-circle mr-1"></i> Terdaftar di <?= html_escape($peserta->nama_gelombang) ?>
                        </span>
                        <h2 class="font-weight-bold mb-0" style="font-size: 1.35rem; color: #064e3b;">
                            <?= html_escape($peserta->nama_lengkap) ?>
                        </h2>
                        <small class="text-muted nos-tabular">
                            No. Peserta: <strong><?= html_escape($peserta->no_peserta) ?></strong> &bull; Jalur: <strong><?= html_escape($peserta->nama_jalur) ?></strong>
                        </small>
                    </div>
                </div>

                <!-- Status Banner / Kelulusan -->
                <div class="card mb-3 border-0 shadow-sm" style="border-radius: 14px; overflow: hidden;">
                    <div class="card-body p-4 <?php
                        if ($peserta->status_kelulusan === 'lulus') echo 'bg-success text-white';
                        elseif ($peserta->status_kelulusan === 'tidak_lulus') echo 'bg-danger text-white';
                        else echo 'bg-light';
                    ?>">
                        <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 1rem;">
                            <div>
                                <small class="text-uppercase font-weight-bold" style="letter-spacing: 0.5px; opacity: 0.85;">Status Hasil Seleksi Akhir</small>
                                <h3 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                                    <?php
                                    if ($peserta->status_kelulusan === 'lulus') echo 'SELAMAT! ANDA DINYATAKAN DITERIMA';
                                    elseif ($peserta->status_kelulusan === 'cadangan') echo 'STATUS: CADANGAN';
                                    elseif ($peserta->status_kelulusan === 'tidak_lulus') echo 'MOHON MAAF, BELUM MEMENUHI SYARAT';
                                    else echo 'Tahap Seleksi & Verifikasi Berkas';
                                    ?>
                                </h3>
                                <p class="mb-0 small" style="opacity: 0.9;">
                                    <?php if ($peserta->status_kelulusan === 'lulus'): ?>
                                        Selamat bergabung menjadi keluarga besar <?= $namaSekolah ?>. Silakan selesaikan tahap registrasi / daftar ulang.
                                    <?php else: ?>
                                        Pastikan biaya pendaftaran lunas dan seluruh berkas persyaratan telah diunggah dengan lengkap.
                                    <?php endif; ?>
                                </p>
                            </div>
                            <?php if ($peserta->status_kelulusan === 'lulus'): ?>
                                <button type="button" class="btn btn-light text-success font-weight-bold shadow-sm" onclick="window.print()">
                                    <i class="fas fa-print mr-1"></i> Cetak Bukti Diterima
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- 3 Card Checklist Proses -->
                <div class="row mb-3">
                    <!-- 1. Biaya Pendaftaran -->
                    <div class="col-12 col-md-4 mb-3 mb-md-0">
                        <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="small font-weight-bold text-muted text-uppercase">1. Biaya Formulir</span>
                                    <?php if ($peserta->status_bayar === 'lunas' || $peserta->status_bayar === 'gratis'): ?>
                                        <span class="badge badge-success">Lunas</span>
                                    <?php elseif ($peserta->status_bayar === 'menunggu_verifikasi'): ?>
                                        <span class="badge badge-warning">Verifikasi</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Belum Lunas</span>
                                    <?php endif; ?>
                                </div>
                                <div class="font-weight-bold nos-tabular mb-1" style="font-size: 1.15rem;">
                                    <?= (float)$peserta->biaya_daftar > 0 ? 'Rp ' . number_format($peserta->biaya_daftar, 0, ',', '.') : 'GRATIS' ?>
                                </div>
                                <p class="small text-muted mb-3">
                                    <?php if ($peserta->status_bayar === 'lunas' || $peserta->status_bayar === 'gratis'): ?>
                                        Pembayaran pendaftaran telah disahkan oleh panitia.
                                    <?php else: ?>
                                        Unggah bukti transfer untuk mengaktifkan akun seleksi.
                                    <?php endif; ?>
                                </p>
                                <?php if ($peserta->status_bayar !== 'lunas' && $peserta->status_bayar !== 'gratis'): ?>
                                    <button type="button" class="btn btn-xs btn-outline-primary btn-block" data-toggle="modal" data-target="#modalBayarPpdb">
                                        <i class="fas fa-upload mr-1"></i> Upload Bukti Bayar
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Berkas Persyaratan -->
                    <div class="col-12 col-md-4 mb-3 mb-md-0">
                        <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="small font-weight-bold text-muted text-uppercase">2. Berkas Fisik</span>
                                    <?php if ($peserta->status_berkas === 'lengkap'): ?>
                                        <span class="badge badge-success">Lengkap</span>
                                    <?php elseif ($peserta->status_berkas === 'menunggu_verifikasi'): ?>
                                        <span class="badge badge-warning">Diperiksa</span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary"><?= count($berkas) ?> Terupload</span>
                                    <?php endif; ?>
                                </div>
                                <div class="font-weight-bold mb-1" style="font-size: 1.15rem;">
                                    <?= count($berkas) ?> Berkas Diunggah
                                </div>
                                <p class="small text-muted mb-3">Upload Kartu Keluarga, Akta Kelahiran, dan Ijazah/Rapor.</p>
                                <button type="button" class="btn btn-xs btn-outline-success btn-block" data-toggle="modal" data-target="#modalUploadBerkas">
                                    <i class="fas fa-file-upload mr-1"></i> Upload Berkas Baru
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Ujian Seleksi CBT -->
                    <div class="col-12 col-md-4">
                        <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px;">
                            <div class="card-body p-3">
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="small font-weight-bold text-muted text-uppercase">3. Tes Seleksi CBT</span>
                                    <?php if ($peserta->nilai_tes !== null): ?>
                                        <span class="badge badge-primary">Nilai: <?= (float)$peserta->nilai_tes ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-secondary">Terjadwal</span>
                                    <?php endif; ?>
                                </div>
                                <div class="font-weight-bold mb-1" style="font-size: 1.15rem;">
                                    Asesmen Online
                                </div>
                                <p class="small text-muted mb-3">Ujian online potensi minat bakat menggunakan mesin CBT NOS.</p>
                                <a href="<?= base_url('auth?mode=cbt') ?>" target="_blank" class="btn btn-xs btn-outline-dark btn-block">
                                    <i class="fas fa-external-link-alt mr-1"></i> Masuk Ruang CBT
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tabel Berkas Terupload -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                    <div class="card-header font-weight-bold bg-white d-flex align-items-center justify-content-between">
                        <span>Daftar Dokumen / Berkas Persyaratan Terupload</span>
                        <button type="button" class="btn btn-xs btn-success font-weight-bold" data-toggle="modal" data-target="#modalUploadBerkas">
                            <i class="fas fa-plus mr-1"></i> Tambah Berkas
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0">
                                <thead>
                                <tr>
                                    <th>Jenis Dokumen</th>
                                    <th>Nama Berkas</th>
                                    <th class="text-center">Status Validasi</th>
                                    <th class="text-right">Aksi</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php if (empty($berkas)): ?>
                                    <tr><td colspan="4" class="text-center text-muted py-4 small">Belum ada berkas yang diunggah. Silakan klik tombol "Tambah Berkas".</td></tr>
                                <?php else: ?>
                                    <?php foreach ($berkas as $b): ?>
                                        <tr>
                                            <td class="font-weight-bold text-capitalize small">
                                                <?= str_replace('_', ' ', html_escape($b->jenis_berkas)) ?>
                                            </td>
                                            <td class="small text-muted"><?= html_escape($b->nama_file) ?> (<?= round($b->ukuran_kb / 1024, 2) ?> MB)</td>
                                            <td class="text-center">
                                                <?php if ($b->status_verifikasi === 'valid'): ?>
                                                    <span class="badge badge-success"><i class="fas fa-check mr-1"></i> Valid</span>
                                                <?php elseif ($b->status_verifikasi === 'tidak_valid'): ?>
                                                    <span class="badge badge-danger">Tidak Valid</span>
                                                <?php else: ?>
                                                    <span class="badge badge-warning">Menunggu</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right">
                                                <a href="<?= base_url($b->path_file) ?>" target="_blank" class="btn btn-xs btn-outline-secondary">
                                                    Lihat Dokumen
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Modal Upload Bukti Bayar Pendaftaran -->
    <?php if ($peserta): ?>
    <div class="modal fade" id="modalBayarPpdb" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="formBuktiBayarPpdb" enctype="multipart/form-data">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="peserta_id" value="<?= (int)$peserta->id ?>">
                    <div class="modal-header">
                        <h5 class="modal-title font-weight-bold">Upload Bukti Pembayaran Formulir</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="p-3 bg-light rounded mb-3 border">
                            <div class="small text-muted">Nominal Biaya Pendaftaran:</div>
                            <h4 class="font-weight-bold text-success nos-tabular mb-0">
                                Rp <?= number_format((float)$peserta->biaya_daftar, 0, ',', '.') ?>
                            </h4>
                        </div>
                        <div class="form-group">
                            <label class="font-weight-bold small">Pilih Metode Pembayaran</label>
                            <select name="metode_id" class="form-control" required>
                                <?php foreach ($metodes as $m): if ($m->tipe === 'tunai') continue; ?>
                                    <option value="<?= (int)$m->id ?>"><?= html_escape($m->nama . ($m->nomor_tujuan ? ' - ' . $m->nomor_tujuan : '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-weight-bold small">Foto / Screenshot Struk Bukti Bayar (Max 3MB)</label>
                            <input type="file" name="bukti_bayar" class="form-control-file" accept="image/png,image/jpeg,application/pdf" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="btnKirimBuktiPpdb">Kirim Bukti ke Panitia</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Upload Berkas Persyaratan -->
    <div class="modal fade" id="modalUploadBerkas" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form id="formUploadBerkasPpdb" enctype="multipart/form-data">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="peserta_id" value="<?= (int)$peserta->id ?>">
                    <div class="modal-header">
                        <h5 class="modal-title font-weight-bold">Upload Berkas Persyaratan</h5>
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label class="font-weight-bold small">Pilih Jenis Dokumen</label>
                            <select name="jenis_berkas" class="form-control" required>
                                <option value="kartu_keluarga">Kartu Keluarga (KK)</option>
                                <option value="akta_kelahiran">Akta Kelahiran</option>
                                <option value="ijazah_skhun">Ijazah / SKHUN / SKL</option>
                                <option value="rapor">Buku Rapor Sekolah Asal</option>
                                <option value="pas_foto">Pas Foto Resmi (3x4)</option>
                                <option value="sertifikat_prestasi">Sertifikat / Piagam Prestasi</option>
                                <option value="kip_pkh">Kartu KIP / PKH (Jalur Afirmasi)</option>
                                <option value="lainnya">Dokumen Pendukung Lainnya</option>
                            </select>
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-weight-bold small">Pilih File Berkas (PNG, JPG, PDF max 4MB)</label>
                            <input type="file" name="file_berkas" class="form-control-file" accept="image/png,image/jpeg,application/pdf" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success" id="btnSimpanBerkas">Upload Dokumen</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script>
    $(function () {
        var base_url = '<?= base_url() ?>';

        $('#formLoginPortal').on('submit', function (e) {
            e.preventDefault();
            var $b = $('#btnLoginPortal').prop('disabled', true).text('Memeriksa...');
            $.post(base_url + 'ppdb/login_portal', $(this).serialize(), function (res) {
                $b.prop('disabled', false).html('<i class="fas fa-sign-in-alt mr-1"></i> Masuk ke Akun');
                if (res && res.status) {
                    window.location.reload();
                } else {
                    Swal.fire('Gagal Masuk', (res && res.message) || 'Data tidak cocok.', 'warning');
                }
            }, 'json');
        });

        $('#formBuktiBayarPpdb').on('submit', function (e) {
            e.preventDefault();
            var fd = new FormData(this);
            var $b = $('#btnKirimBuktiPpdb').prop('disabled', true).text('Mengunggah...');
            $.ajax({
                url: base_url + 'ppdb/upload_bukti_bayar',
                type: 'POST',
                data: fd,
                dataType: 'json',
                processData: false, contentType: false,
                success: function (res) {
                    $b.prop('disabled', false).text('Kirim Bukti ke Panitia');
                    if (res && res.status) {
                        Swal.fire('Berhasil', res.message, 'success').then(function () { location.reload(); });
                    } else {
                        Swal.fire('Perhatian', (res && res.message) || 'Gagal mengunggah.', 'warning');
                    }
                }
            });
        });

        $('#formUploadBerkasPpdb').on('submit', function (e) {
            e.preventDefault();
            var fd = new FormData(this);
            var $b = $('#btnSimpanBerkas').prop('disabled', true).text('Mengunggah...');
            $.ajax({
                url: base_url + 'ppdb/upload_berkas',
                type: 'POST',
                data: fd,
                dataType: 'json',
                processData: false, contentType: false,
                success: function (res) {
                    $b.prop('disabled', false).text('Upload Dokumen');
                    if (res && res.status) {
                        Swal.fire('Berhasil', res.message, 'success').then(function () { location.reload(); });
                    } else {
                        Swal.fire('Perhatian', (res && res.message) || 'Gagal mengunggah berkas.', 'warning');
                    }
                }
            });
        });
    });
    </script>
</body>
</html>
