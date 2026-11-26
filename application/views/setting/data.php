<?php
defined('BASEPATH') or exit('No direct script access allowed');

$satuan = [
    "1" => ["SD", "MI"],
    "2" => ["SMP", "MTS"],
    "3" => ["SMA", "MA", "SMK"]
];

$jenjang_val = !empty($setting->jenjang) ? (string)$setting->jenjang : "3";
$satuan_selected = $satuan[$jenjang_val] ?? ["SMA", "MA", "SMK"];
$satuan_val = !empty($setting->satuan_pendidikan) ? (string)$setting->satuan_pendidikan : "2";

$nama_aplikasi = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';
$nama_sekolah  = !empty($setting->sekolah) ? $setting->sekolah : '';
$nss           = !empty($setting->nss) ? $setting->nss : '';
$npsn          = !empty($setting->npsn) ? $setting->npsn : '';
$alamat        = !empty($setting->alamat) ? $setting->alamat : '';
$desa          = !empty($setting->desa) ? $setting->desa : '';
$kecamatan     = !empty($setting->kecamatan) ? $setting->kecamatan : '';
$kota          = !empty($setting->kota) ? $setting->kota : '';
$kode_pos      = !empty($setting->kode_pos) ? $setting->kode_pos : '';
$provinsi      = !empty($setting->provinsi) ? $setting->provinsi : '';
$fax           = !empty($setting->fax) ? $setting->fax : '';
$web           = !empty($setting->web) ? $setting->web : '';
$email         = !empty($setting->email) ? $setting->email : '';
$telp          = !empty($setting->telp) ? $setting->telp : '';
$kepsek        = !empty($setting->kepsek) ? $setting->kepsek : '';
$nip           = !empty($setting->nip) ? $setting->nip : '';

$logo_kanan_url = !empty($setting->logo_kanan) ? base_url($setting->logo_kanan) : '';
$logo_kiri_url  = !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : '';
$ttd_url        = !empty($setting->tanda_tangan) ? base_url($setting->tanda_tangan) : '';
?>

<div class="content-wrapper nos-page-wrapper">
    <!-- Executive Header -->
    <div class="nos-page-header">
        <div class="nos-page-header-body">
            <div class="nos-header-title-wrap">
                <div class="nos-header-icon-box">
                    <svg class="nos-svg-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                </div>
                <div>
                    <div class="nos-header-badge">
                        <span class="nos-badge nos-badge-emerald">PENGATURAN LEMBAGA</span>
                        <span class="text-muted small">Versi <?= html_escape($setting->versi ?? '2.0') ?></span>
                    </div>
                    <h1 class="nos-page-title">Profil &amp; Konfigurasi Sekolah</h1>
                    <p class="nos-page-subtitle">Kelola identitas resmi, legalitas kementerian, alamat administratif, pimpinan, dan atribut visual kop surat.</p>
                </div>
            </div>
            <div class="nos-header-actions">
                <button type="button" class="btn btn-primary shadow-sm" onclick="submitSetting()">
                    <i class="fas fa-save mr-1"></i> Simpan Perubahan
                </button>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container-fluid px-3 px-md-4 py-3">
        <?= form_open('', ['id' => 'savesetting']) ?>
        <div class="row">
            <!-- Left Column: Core Identity & Organization -->
            <div class="col-lg-8">
                <!-- Identitas Pokok & Legalitas -->
                <div class="card nos-bento-card mb-4 shadow-sm border-0">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                        <div class="mr-2 text-primary">
                            <i class="fas fa-university fa-lg"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 font-weight-bold text-dark">Identitas &amp; Legalitas Sekolah / Madrasah</h6>
                            <small class="text-muted">Data ini dicantumkan pada kop surat, kartu ujian, buku induk, dan rapor siswa.</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-600 small text-dark">Nama Aplikasi / Portal <span class="text-danger">*</span></label>
                                <input type="text" name="nama_aplikasi" class="form-control required" value="<?= html_escape($nama_aplikasi) ?>" placeholder="Contoh: NOS" required>
                                <small class="form-text text-muted">Ditampilkan pada judul browser, tab pwa, dan header mobile.</small>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-600 small text-dark">Nama Lembaga Pendidikan <span class="text-danger">*</span></label>
                                <input type="text" name="nama_sekolah" class="form-control required" value="<?= html_escape($nama_sekolah) ?>" placeholder="Contoh: MA Bojongjati" required>
                                <small class="form-text text-muted">Nama resmi sekolah/madrasah lengkap.</small>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="font-weight-600 small text-dark">Jenjang <span class="text-danger">*</span></label>
                                <select id="jenjang" class="form-control required" name="jenjang" required>
                                    <option value="" disabled>Pilih Jenjang</option>
                                    <option value="1" <?= $jenjang_val == '1' ? 'selected' : '' ?>>SD / MI</option>
                                    <option value="2" <?= $jenjang_val == '2' ? 'selected' : '' ?>>SMP / MTs</option>
                                    <option value="3" <?= $jenjang_val == '3' ? 'selected' : '' ?>>SMA / MA / SMK</option>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="font-weight-600 small text-dark">Satuan Pendidikan <span class="text-danger">*</span></label>
                                <select id="satuan-pend" class="form-control required" name="satuan_pendidikan" required>
                                    <option value="0" disabled>Pilih Satuan</option>
                                    <?php
                                    foreach ($satuan_selected as $idx => $sVal) :
                                        $optKey = (string)($idx + 1);
                                        $selected = $satuan_val === $optKey ? 'selected' : '';
                                    ?>
                                        <option value="<?= $optKey ?>" <?= $selected ?>><?= html_escape($sVal) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="font-weight-600 small text-dark">NPSN</label>
                                <input type="number" name="npsn" class="form-control" value="<?= html_escape($npsn) ?>" placeholder="8 digit NPSN">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="font-weight-600 small text-dark">NSS / NSM</label>
                                <input type="number" name="nss" class="form-control" value="<?= html_escape($nss) ?>" placeholder="12 digit NSS/NSM">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alamat & Wilayah Administratif -->
                <div class="card nos-bento-card mb-4 shadow-sm border-0">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                        <div class="mr-2 text-info">
                            <i class="fas fa-map-marked-alt fa-lg"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 font-weight-bold text-dark">Alamat &amp; Wilayah Administratif</h6>
                            <small class="text-muted">Koordinat dan alamat domisili operasional gedung sekolah.</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-12 mb-3">
                                <label class="font-weight-600 small text-dark">Alamat Jalan / Gedung <span class="text-danger">*</span></label>
                                <textarea class="form-control required" name="alamat" rows="2" placeholder="Jl. Raya..., Kp..., RT/RW..." required><?= html_escape($alamat) ?></textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-600 small text-dark">Desa / Kelurahan <span class="text-danger">*</span></label>
                                <input type="text" name="desa" class="form-control required" value="<?= html_escape($desa) ?>" placeholder="Nama Desa/Kelurahan" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-600 small text-dark">Kecamatan <span class="text-danger">*</span></label>
                                <input type="text" name="kec" class="form-control required" value="<?= html_escape($kecamatan) ?>" placeholder="Nama Kecamatan" required>
                            </div>
                            <div class="col-md-5 mb-3">
                                <label class="font-weight-600 small text-dark">Kabupaten / Kota <span class="text-danger">*</span></label>
                                <input type="text" name="kota" class="form-control required" value="<?= html_escape($kota) ?>" placeholder="Contoh: Kab. Cianjur" required>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="font-weight-600 small text-dark">Provinsi <span class="text-danger">*</span></label>
                                <input type="text" name="provinsi" class="form-control required" value="<?= html_escape($provinsi) ?>" placeholder="Contoh: Jawa Barat" required>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="font-weight-600 small text-dark">Kode Pos</label>
                                <input type="number" name="kode_pos" class="form-control" value="<?= html_escape($kode_pos) ?>" placeholder="5 digit">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kontak & Komunikasi -->
                <div class="card nos-bento-card mb-4 shadow-sm border-0">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                        <div class="mr-2 text-success">
                            <i class="fas fa-phone-alt fa-lg"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 font-weight-bold text-dark">Kontak Resmi &amp; Media Komunikasi</h6>
                            <small class="text-muted">Saluran informasi yang dicantumkan pada kartu pelajar dan rapor.</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-600 small text-dark">Nomor Telepon Kantor / WA</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-light">+62</span>
                                    </div>
                                    <input type="number" name="tlp" class="form-control" value="<?= html_escape($telp) ?>" placeholder="8123456789">
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-600 small text-dark">Email Resmi</label>
                                <input type="email" name="email" class="form-control" value="<?= html_escape($email) ?>" placeholder="admin@sekolah.sch.id">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-600 small text-dark">Website Lembaga</label>
                                <input type="text" name="web" class="form-control" value="<?= html_escape($web) ?>" placeholder="https://sekolah.sch.id">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-600 small text-dark">Faksimili</label>
                                <input type="text" name="fax" class="form-control" value="<?= html_escape($fax) ?>" placeholder="Nomor Fax (opsional)">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Leadership & Visual Identity -->
            <div class="col-lg-4">
                <!-- Pimpinan Lembaga -->
                <div class="card nos-bento-card mb-4 shadow-sm border-0">
                    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                        <div class="mr-2 text-warning">
                            <i class="fas fa-user-tie fa-lg"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 font-weight-bold text-dark">Kepala Sekolah / Madrasah</h6>
                            <small class="text-muted">Penandatangan dokumen legal &amp; rapor.</small>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="form-group mb-3">
                            <label class="font-weight-600 small text-dark">Nama Kepala Sekolah <span class="text-danger">*</span></label>
                            <input type="text" name="kepsek" class="form-control required" value="<?= html_escape($kepsek) ?>" placeholder="Nama lengkap dengan gelar" required>
                        </div>
                        <div class="form-group mb-0">
                            <label class="font-weight-600 small text-dark">NIP / NIK Kepala Sekolah</label>
                            <input type="text" name="nip" class="form-control" value="<?= html_escape($nip) ?>" placeholder="19XXXXXXXXXXXXXX atau strip (-)">
                        </div>
                    </div>
                </div>

                <!-- Petunjuk Simpan Cepat -->
                <div class="card nos-bento-card mb-4 shadow-sm border-0 bg-light">
                    <div class="card-body py-3">
                        <div class="d-flex align-items-center mb-2">
                            <i class="fas fa-shield-alt text-emerald mr-2"></i>
                            <strong class="small text-dark">Multi-Tenant Terisolasi</strong>
                        </div>
                        <p class="small text-muted mb-3">Setiap perubahan pengaturan tersimpan aman di database instansi Anda dan langsung aktif di seluruh sesi guru, siswa, dan orang tua.</p>
                        <button type="button" class="btn btn-primary btn-block shadow-sm font-weight-bold" onclick="submitSetting()">
                            <i class="fas fa-check mr-1"></i> Simpan Semua Pengaturan
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?= form_close() ?>

        <!-- Visual Identity Row (Separate Dropify Forms) -->
        <div class="card nos-bento-card mb-4 shadow-sm border-0">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center">
                <div class="mr-2 text-indigo">
                    <i class="fas fa-image fa-lg"></i>
                </div>
                <div>
                    <h6 class="mb-0 font-weight-bold text-dark">Identitas Visual, Logo Kop Surat &amp; Stempel</h6>
                    <small class="text-muted">Format yang didukung: PNG transparan, JPG, JPEG (Maks. 2MB). Rekomendasi: Gunakan rasio 1:1.</small>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <!-- Logo Utama / Kiri -->
                    <div class="col-md-4 mb-4 mb-md-0">
                        <div class="border rounded p-3 bg-white h-100 d-flex flex-column justify-content-between">
                            <div>
                                <h6 class="font-weight-bold text-dark mb-1">Logo Kiri (Logo Lembaga)</h6>
                                <p class="small text-muted mb-2">Ditampilkan di sisi kiri kop surat, favicon, dan halaman login.</p>
                            </div>
                            <?= form_open_multipart('', ['id' => 'set-logo-kiri']) ?>
                            <input type="file" id="logo-kiri" name="logo" class="dropify"
                                   data-height="160"
                                   data-max-file-size-preview="2M"
                                   data-allowed-file-extensions="jpg jpeg png"
                                   data-default-file="<?= html_escape($logo_kiri_url) ?>"/>
                            <?= form_close() ?>
                        </div>
                    </div>

                    <!-- Logo Pendamping / Kanan -->
                    <div class="col-md-4 mb-4 mb-md-0">
                        <div class="border rounded p-3 bg-white h-100 d-flex flex-column justify-content-between">
                            <div>
                                <h6 class="font-weight-bold text-dark mb-1">Logo Kanan (Kemenag / Pemda)</h6>
                                <p class="small text-muted mb-2">Ditampilkan di sisi kanan kop surat resmi dan piagam.</p>
                            </div>
                            <?= form_open_multipart('', ['id' => 'set-logo-kanan']) ?>
                            <input type="file" id="logo-kanan" name="logo" class="dropify"
                                   data-height="160"
                                   data-max-file-size-preview="2M"
                                   data-allowed-file-extensions="jpg jpeg png"
                                   data-default-file="<?= html_escape($logo_kanan_url) ?>"/>
                            <?= form_close() ?>
                        </div>
                    </div>

                    <!-- Tanda Tangan & Cap Digital -->
                    <div class="col-md-4">
                        <div class="border rounded p-3 bg-white h-100 d-flex flex-column justify-content-between">
                            <div>
                                <h6 class="font-weight-bold text-dark mb-1">Tanda Tangan &amp; Cap Digital</h6>
                                <p class="small text-muted mb-2">Ditampilkan pada cetak kartu peserta CBT dan surat keterangan otomatis.</p>
                            </div>
                            <?= form_open_multipart('', ['id' => 'set-tandatangan']) ?>
                            <input type="file" id="tanda-tangan" name="logo" class="dropify"
                                   data-height="160"
                                   data-max-file-size-preview="2M"
                                   data-allowed-file-extensions="jpg jpeg png"
                                   data-default-file="<?= html_escape($ttd_url) ?>"/>
                            <?= form_close() ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    var logoKanan = '<?= !empty($setting->logo_kanan) ? base_url($setting->logo_kanan) : '' ?>';
    var logoKiri = '<?= !empty($setting->logo_kiri) ? base_url($setting->logo_kiri) : '' ?>';
    var tandatangan = '<?= !empty($setting->tanda_tangan) ? base_url($setting->tanda_tangan) : '' ?>';
    var satuanPend = <?= json_encode($satuan) ?>;

    function submitSetting() {
        $('#savesetting').submit();
    }

    $(document).ready(function () {
        ajaxcsrf();

        var drEvent = $('.dropify').dropify({
            messages: {
                'default': 'Seret logo kesini atau klik',
                'replace': 'Seret atau klik untuk mengganti logo',
                'remove': 'Hapus',
                'error': 'Ooops, terjadi kesalahan file.'
            },
            error: {
                'fileSize': 'Ukuran file terlalu besar (maksimal {{ value }}).',
                'imageFormat': 'Format gambar tidak diizinkan (hanya {{ value }}).'
            }
        });

        drEvent.on('dropify.afterClear', function (event, element) {
            var defaultFile = $(event.currentTarget).data('default-file');
            if (defaultFile) {
                deleteImage(defaultFile);
            }
            if (element.element.id === 'logo-kanan') {
                logoKanan = '';
            } else if (element.element.id === 'logo-kiri') {
                logoKiri = '';
            } else if (element.element.id === 'tanda-tangan') {
                tandatangan = '';
            }
        });

        $('#jenjang').change(function () {
            var htmlOptions = '<option value="0" disabled>Pilih Satuan</option>\n';
            var satSelected = satuanPend[$(this).val()] || ["SMA", "MA", "SMK"];
            for (let i = 0; i < satSelected.length; i++) {
                htmlOptions += '<option value="' + (i + 1) + '">' + satSelected[i] + '</option>';
            }
            $('#satuan-pend').html(htmlOptions);
        });

        $('#savesetting').on('submit', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var hasInput = true;
            $('.required').each(function () {
                if ($(this).val() === "" || $(this).val() === null) {
                    hasInput = false;
                    $(this).addClass('is-invalid');
                } else {
                    $(this).removeClass('is-invalid');
                }
            });

            if (!hasInput) {
                Swal.fire({
                    title: "Perhatian",
                    text: "Mohon lengkapi semua kolom yang bertanda bintang (*)",
                    icon: "warning"
                });
                return;
            }

            Swal.fire({
                text: "Menyimpan pengaturan lembaga...",
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            $.ajax({
                url: base_url + 'settings/savesetting',
                type: 'POST',
                data: $(this).serialize() + '&logo_kanan=' + encodeURIComponent(logoKanan) + '&logo_kiri=' + encodeURIComponent(logoKiri) + '&tanda_tangan=' + encodeURIComponent(tandatangan),
                success: function (response) {
                    Swal.fire({
                        title: "Berhasil",
                        text: "Pengaturan lembaga berhasil disimpan.",
                        icon: "success",
                        confirmButtonText: "Selesai"
                    }).then(result => {
                        window.location.href = base_url + 'settings';
                    });
                },
                error: function (xhr) {
                    var msg = "Terjadi kesalahan saat menyimpan pengaturan.";
                    try {
                        var err = JSON.parse(xhr.responseText);
                        if (err && err.Message) msg = err.Message;
                    } catch(e) {}
                    Swal.fire({
                        title: "Gagal Menyimpan",
                        text: msg,
                        icon: "error"
                    });
                }
            });
        });

        $("#logo-kanan").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var form = new FormData($('#set-logo-kanan')[0]);
                uploadAttach(base_url + 'settings/uploadfile/logo_kanan', form);
            }
        });

        $("#logo-kiri").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var form = new FormData($('#set-logo-kiri')[0]);
                uploadAttach(base_url + 'settings/uploadfile/logo_kiri', form);
            }
        });

        $("#tanda-tangan").change(function () {
            var input = $(this)[0];
            if (input.files && input.files[0]) {
                var form = new FormData($('#set-tandatangan')[0]);
                uploadAttach(base_url + 'settings/uploadfile/tandatangan', form);
            }
        });

        function uploadAttach(action, data) {
            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: action,
                data: data,
                processData: false,
                contentType: false,
                cache: false,
                success: function (data) {
                    if (data && data.src) {
                        if (data.src.includes('kanan')) {
                            logoKanan = data.src;
                        } else if (data.src.includes('kiri')) {
                            logoKiri = data.src;
                        } else if (data.src.includes('tanda')) {
                            tandatangan = data.src;
                        }
                    }
                },
                error: function (e) {
                    Swal.fire({
                        title: "Gagal Mengunggah",
                        text: "File gambar tidak dapat diproses atau ukuran melebihi batas.",
                        icon: "error"
                    });
                }
            });
        }

        function deleteImage(src) {
            $.ajax({
                data: {src: src},
                type: "POST",
                url: base_url + "settings/deletefile",
                cache: false
            });
        }
    });
</script>
