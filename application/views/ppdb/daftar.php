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
    <script src="<?= base_url('assets/plugins/sweetalert2/sweetalert2.min.js') ?>"></script>
    <style>
        body { background: #f1f5f9; font-family: 'Plus Jakarta Sans', sans-serif; color: #1e293b; }
        .form-section-title {
            font-size: 0.95rem; font-weight: 700; color: #064e3b; text-transform: uppercase;
            letter-spacing: 0.5px; border-bottom: 2px solid #e2e8f0; padding-bottom: 0.5rem; margin-bottom: 1rem;
        }
    </style>
</head>
<body class="py-4">
    <div class="container" style="max-width: 820px;">
        <div class="text-center mb-4">
            <a href="<?= base_url('ppdb') ?>" class="d-inline-flex align-items-center mb-2" style="gap: 0.5rem; text-decoration: none;">
                <img src="<?= $logoKanan ?>" alt="Logo" style="height: 48px;">
                <span class="font-weight-bold text-dark" style="font-size: 1.25rem;"><?= $namaSekolah ?></span>
            </a>
            <h2 class="font-weight-bold mb-1" style="font-size: 1.5rem;">Formulir Pendaftaran Siswa Baru</h2>
            <p class="text-muted small">
                Gelombang: <strong><?= html_escape($gelombang->nama) ?></strong> &bull; Biaya Formulir: 
                <strong class="text-success"><?= (float)$gelombang->biaya_daftar > 0 ? 'Rp ' . number_format($gelombang->biaya_daftar, 0, ',', '.') : 'GRATIS' ?></strong>
            </p>
        </div>

        <div class="card border-0 shadow-sm" style="border-radius: 16px;">
            <div class="card-body p-4 p-md-5">
                <form id="formPendaftaranPpdb">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="gelombang_id" value="<?= (int)$gelombang->id ?>">

                    <!-- 1. Pilihan Jalur Masuk -->
                    <div class="form-section-title"><i class="fas fa-route mr-1"></i> 1. Pilihan Jalur Pendaftaran</div>
                    <div class="form-group mb-4">
                        <label class="font-weight-bold">Pilih Jalur Masuk <span class="text-danger">*</span></label>
                        <select name="jalur_id" class="form-control" required>
                            <?php foreach ($jalur as $j): ?>
                                <option value="<?= (int)$j->id ?>">
                                    <?= html_escape($j->nama) ?><?= !empty($j->syarat_khusus) ? ' (Syarat: ' . html_escape($j->syarat_khusus) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 2. Data Calon Peserta Didik -->
                    <div class="form-section-title"><i class="fas fa-user-graduate mr-1"></i> 2. Data Calon Siswa</div>
                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Nama Lengkap Siswa <span class="text-danger">*</span></label>
                            <input type="text" name="nama_lengkap" class="form-control" placeholder="Sesuai Akta Kelahiran / Ijazah" required>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">NISN (10 Digit) <span class="text-danger">*</span></label>
                            <input type="number" name="nisn" class="form-control nos-tabular" placeholder="Contoh: 0071234567" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Jenis Kelamin <span class="text-danger">*</span></label>
                            <select name="jenis_kelamin" class="form-control" required>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">NIK Siswa (Opsional)</label>
                            <input type="number" name="nik" class="form-control nos-tabular" placeholder="16 digit NIK di KK">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" class="form-control" placeholder="Kota/Kabupaten kelahiran">
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" class="form-control">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Asal Sekolah Sebelumnya <span class="text-danger">*</span></label>
                            <input type="text" name="sekolah_asal" class="form-control" placeholder="Misal: MTs Negeri 1 / SMPN 2" required>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Nomor WhatsApp / HP Siswa <span class="text-danger">*</span></label>
                            <input type="tel" name="no_hp" class="form-control nos-tabular" placeholder="Misal: 081234567890" required>
                        </div>
                    </div>

                    <!-- 3. Data Orang Tua / Wali -->
                    <div class="form-section-title mt-3"><i class="fas fa-users mr-1"></i> 3. Data Orang Tua / Wali</div>
                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Nama Ayah Kandung</label>
                            <input type="text" name="nama_ayah" class="form-control" placeholder="Nama ayah">
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Nomor WhatsApp / HP Ayah</label>
                            <input type="tel" name="nohp_ayah" class="form-control nos-tabular" placeholder="08...">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Nama Ibu Kandung <span class="text-danger">*</span></label>
                            <input type="text" name="nama_ibu" class="form-control" placeholder="Nama ibu" required>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Nomor WhatsApp / HP Ibu</label>
                            <input type="tel" name="nohp_ibu" class="form-control nos-tabular" placeholder="08...">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Alamat Lengkap Tempat Tinggal</label>
                        <textarea name="alamat_lengkap" class="form-control" rows="2" placeholder="Nama jalan, RT/RW, Dusun, Desa, Kecamatan..."></textarea>
                    </div>

                    <div class="p-3 bg-light rounded border mb-4 small text-muted">
                        <i class="fas fa-shield-alt text-success mr-1"></i>
                        Setelah formulir disimpan, Anda akan mendapatkan <strong>Nomor Peserta</strong> dan <strong>PIN Masuk</strong> untuk mengakses Portal Calon Siswa (unggah berkas, tes online CBT, dan pantau pengumuman kelulusan).
                    </div>

                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 1rem;">
                        <a href="<?= base_url('ppdb') ?>" class="btn btn-outline-secondary">
                            &larr; Batal &amp; Kembali
                        </a>
                        <button type="submit" class="btn btn-success px-4 py-2 font-weight-bold" id="btnSubmitDaftar">
                            <i class="fas fa-paper-plane mr-1"></i> Kirim Pendaftaran Sekarang
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    $(function () {
        var base_url = '<?= base_url() ?>';
        $('#formPendaftaranPpdb').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#btnSubmitDaftar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan Data...');

            $.ajax({
                url: base_url + 'ppdb/proses_daftar',
                type: 'POST',
                dataType: 'json',
                data: $(this).serialize(),
                success: function (res) {
                    $btn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Kirim Pendaftaran Sekarang');
                    if (res && res.status) {
                        Swal.fire({
                            title: 'Pendaftaran Berhasil!',
                            html: '<p class="mb-2">Simpan informasi akun peserta Anda:</p>' +
                                  '<div class="p-3 bg-light rounded text-left border mb-3">' +
                                  '<div>Nomor Peserta: <strong class="text-primary nos-tabular" style="font-size: 1.15rem;">' + res.no_peserta + '</strong></div>' +
                                  '<div>PIN Masuk: <strong class="text-danger nos-tabular" style="font-size: 1.15rem;">' + res.auth_pin + '</strong></div>' +
                                  '</div>' +
                                  '<small class="text-muted">Gunakan Nomor Peserta dan PIN ini untuk masuk ke portal seleksi dan pengumuman.</small>',
                            icon: 'success',
                            confirmButtonText: 'Buka Portal Calon Siswa &rarr;'
                        }).then(function () {
                            window.location.href = base_url + 'ppdb/portal?no=' + encodeURIComponent(res.no_peserta) + '&pin=' + encodeURIComponent(res.auth_pin);
                        });
                    } else {
                        Swal.fire('Perhatian', (res && res.message) || 'Terjadi kesalahan.', 'warning');
                    }
                },
                error: function () {
                    $btn.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Kirim Pendaftaran Sekarang');
                    Swal.fire('Kesalahan Jaringan', 'Gagal menghubungi server.', 'error');
                }
            });
        });
    });
    </script>
</body>
</html>
