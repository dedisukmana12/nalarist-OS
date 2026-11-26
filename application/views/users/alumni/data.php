<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">

            <!-- Header Title & Action Toolbar -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.75rem;">
                <div>
                    <h3 class="font-weight-bold text-dark m-0 d-flex align-items-center">
                        <i class="fas fa-user-graduate text-teal mr-2"></i> User Management Alumni
                    </h3>
                    <p class="text-muted small mb-0">Pengawasan, Validasi Identitas (Centang Biru), Tautan Buku Induk, dan Moderasi Akun Komunitas Alumni</p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.4rem;">
                    <a href="<?= base_url('alumni') ?>" target="_blank" class="btn btn-sm btn-outline-info shadow-sm">
                        <i class="fas fa-external-link-alt mr-1"></i> Buka Portal Alumni
                    </a>
                    <a href="<?= base_url('useralumni/export_csv') ?>" class="btn btn-sm btn-outline-success shadow-sm">
                        <i class="fas fa-file-excel mr-1"></i> Ekspor CSV / Tracer
                    </a>
                    <button type="button" class="btn btn-sm btn-teal shadow-sm text-white font-weight-bold" data-toggle="modal" data-target="#modalAddAlumni">
                        <i class="fas fa-plus mr-1"></i> Daftarkan Alumni Manual
                    </button>
                </div>
            </div>

            <!-- Bento Metric Summary Cards -->
            <div class="row mb-3">
                <div class="col-md-3 col-sm-6 mb-2">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-info elevation-1"><i class="fas fa-users"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Total Alumni</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= (int)($metrics['total_alumni'] ?? 0) ?> Pengguna</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-teal text-white elevation-1"><i class="fas fa-check-circle"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Terverifikasi (Resmi)</span>
                            <span class="info-box-number text-lg font-weight-bold text-teal"><?= (int)($metrics['total_verified'] ?? 0) ?> Terverifikasi</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-purple text-white elevation-1"><i class="fas fa-link"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Tertaut Buku Induk</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= (int)($metrics['total_linked'] ?? 0) ?> Siswa</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-warning text-dark elevation-1"><i class="fas fa-user-slash"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Ditangguhkan / Suspend</span>
                            <span class="info-box-number text-lg font-weight-bold <?= ($metrics['total_blocked'] ?? 0) > 0 ? 'text-danger' : 'text-muted' ?>">
                                <?= (int)($metrics['total_blocked'] ?? 0) ?> Akun
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filter & Table Card -->
            <div class="card shadow-sm border-0 rounded-lg">
                <div class="card-header bg-white py-3 border-bottom">
                    <form method="GET" action="<?= base_url('useralumni') ?>" class="row align-items-center" style="gap: 0.5rem 0;">
                        <div class="col-md-4">
                            <div class="input-group input-group-sm">
                                <div class="input-group-prepend">
                                    <span class="input-group-text bg-light border-right-0"><i class="fas fa-search text-muted"></i></span>
                                </div>
                                <input type="text" name="q" class="form-control border-left-0" placeholder="Cari nama, WhatsApp, kampus, domisili..." value="<?= html_escape($filter_q ?? '') ?>">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select name="angkatan" class="form-control form-control-sm select2">
                                <option value="">Semua Tahun Angkatan</option>
                                <?php foreach ($angkatan_list as $th): ?>
                                    <option value="<?= html_escape($th) ?>" <?= ($filter_angk == $th) ? 'selected' : '' ?>>
                                        Angkatan / Lulus <?= html_escape($th) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="verif" class="form-control form-control-sm">
                                <option value="">Semua Status Verifikasi</option>
                                <option value="1" <?= ($filter_verif === '1') ? 'selected' : '' ?>>Terverifikasi (Centang Biru)</option>
                                <option value="0" <?= ($filter_verif === '0') ? 'selected' : '' ?>>Belum Diverifikasi</option>
                            </select>
                        </div>
                        <div class="col-md-2 text-right">
                            <button type="submit" class="btn btn-sm btn-primary btn-block">
                                <i class="fas fa-filter mr-1"></i> Terapkan
                            </button>
                        </div>
                    </form>
                </div>

                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="thead-light">
                                <tr>
                                    <th style="width: 45px;" class="text-center">No</th>
                                    <th>Profil Alumni</th>
                                    <th>Kontak WhatsApp</th>
                                    <th>Angkatan & Karir</th>
                                    <th>Tautan Buku Induk</th>
                                    <th class="text-center">Verifikasi</th>
                                    <th class="text-center">Status Akun</th>
                                    <th class="text-center" style="width: 140px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($alumni_list)): ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5 text-muted">
                                            <i class="fas fa-user-friends fa-3x mb-2 text-muted-light d-block"></i>
                                            Belum ada data alumni yang cocok dengan pencarian atau filter.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($alumni_list as $a): ?>
                                        <tr>
                                            <td class="text-center text-muted"><?= $no++ ?></td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <div class="avatar-circle mr-2 bg-light-teal text-teal font-weight-bold d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; border-radius: 50%;">
                                                        <?= strtoupper(substr($a->nama_lengkap, 0, 1)) ?>
                                                    </div>
                                                    <div>
                                                        <strong class="text-dark d-block"><?= html_escape($a->nama_lengkap) ?></strong>
                                                        <small class="text-muted"><i class="fas fa-map-marker-alt text-danger mr-1"></i><?= html_escape($a->kota_domisili ?: 'Domisili belum diisi') ?></small>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <a href="https://wa.me/<?= html_escape($a->no_hp) ?>" target="_blank" class="badge badge-light border text-success font-weight-bold px-2 py-1">
                                                    <i class="fab fa-whatsapp mr-1 text-success"></i> +<?= html_escape($a->no_hp) ?>
                                                </a>
                                            </td>
                                            <td>
                                                <span class="badge badge-primary mr-1">Angkatan <?= html_escape($a->tahun_lulus) ?></span>
                                                <span class="badge badge-info text-capitalize"><?= html_escape($a->status_kegiatan ?? 'kuliah') ?></span>
                                                <?php if (!empty($a->instansi_kampus)): ?>
                                                    <small class="d-block text-muted mt-1 font-italic"><?= html_escape($a->instansi_kampus) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($a->id_siswa)): ?>
                                                    <span class="badge badge-success px-2 py-1">
                                                        <i class="fas fa-link mr-1"></i> NIS: <?= html_escape($a->nis ?: '-') ?> (<?= html_escape($a->nama_siswa ?: 'Siswa Terpaut') ?>)
                                                    </span>
                                                    <button class="btn btn-link btn-xs text-danger p-0 ml-1" title="Lepas tautan" onclick="unlinkSiswa(<?= (int)$a->id ?>)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button class="btn btn-outline-secondary btn-xs rounded-pill" onclick="openLinkModal(<?= (int)$a->id ?>, '<?= html_escape(addslashes($a->nama_lengkap)) ?>')">
                                                        <i class="fas fa-plus mr-1"></i> Tautkan Siswa
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <button class="btn btn-xs <?= ((int)$a->is_verified === 1) ? 'btn-teal' : 'btn-outline-secondary' ?> font-weight-bold rounded-pill"
                                                        onclick="toggleVerif(<?= (int)$a->id ?>)"
                                                        id="btn-verif-<?= $a->id ?>"
                                                        title="Klik untuk ubah verifikasi">
                                                    <?php if ((int)$a->is_verified === 1): ?>
                                                        <i class="fas fa-check-circle mr-1"></i> Verified
                                                    <?php else: ?>
                                                        <i class="far fa-circle mr-1"></i> Belum
                                                    <?php endif; ?>
                                                </button>
                                            </td>
                                            <td class="text-center">
                                                <button class="btn btn-xs <?= ((int)($a->is_active ?? 1) === 1) ? 'btn-outline-success' : 'btn-danger' ?> font-weight-bold rounded-pill"
                                                        onclick="toggleStatus(<?= (int)$a->id ?>)"
                                                        id="btn-status-<?= $a->id ?>"
                                                        title="Klik untuk aktifkan / suspend akun">
                                                    <?php if ((int)($a->is_active ?? 1) === 1): ?>
                                                        <i class="fas fa-check mr-1"></i> Aktif
                                                    <?php else: ?>
                                                        <i class="fas fa-ban mr-1"></i> Ditangguhkan
                                                    <?php endif; ?>
                                                </button>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <button class="btn btn-outline-danger btn-xs font-weight-bold" onclick="hapusAlumni(<?= (int)$a->id ?>, '<?= html_escape(addslashes($a->nama_lengkap)) ?>')" title="Hapus Akun">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<!-- Modal Daftarkan Alumni Manual -->
<div class="modal fade" id="modalAddAlumni" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-user-plus mr-2"></i> Daftarkan Akun Alumni Baru</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form id="formAddAlumni">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <div class="modal-body">
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Nama Lengkap Alumni <span class="text-danger">*</span></label>
                        <input type="text" name="nama_lengkap" class="form-control" required placeholder="Contoh: Muhammad Farhan">
                    </div>
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Nomor WhatsApp Aktif <span class="text-danger">*</span></label>
                        <input type="text" name="no_hp" class="form-control" required placeholder="Contoh: 081234567890">
                        <small class="text-muted">Nomor ini yang digunakan untuk menerima OTP saat login mandiri.</small>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group mb-2">
                            <label class="small font-weight-bold">Tahun Lulus / Angkatan <span class="text-danger">*</span></label>
                            <input type="text" name="tahun_lulus" class="form-control" required placeholder="Contoh: 2018" value="<?= date('Y') ?>">
                        </div>
                        <div class="col-6 form-group mb-2">
                            <label class="small font-weight-bold">Status Kegiatan</label>
                            <select name="status_kegiatan" class="form-control">
                                <option value="kuliah">Kuliah / Mahasiswa</option>
                                <option value="kerja">Bekerja / Karyawan</option>
                                <option value="wirausaha">Wirausaha / Bisnis</option>
                                <option value="mencari_kerja">Mencari Peluang</option>
                                <option value="lainnya">Lainnya</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Nama Kampus / Kantor / Usaha</label>
                        <input type="text" name="instansi_kampus" class="form-control" placeholder="Contoh: UIN Syarif Hidayatullah Jakarta">
                    </div>
                    <div class="form-group mb-2">
                        <label class="small font-weight-bold">Kota Domisili Saat Ini</label>
                        <input type="text" name="kota_domisili" class="form-control" placeholder="Contoh: Jakarta Selatan">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-teal btn-sm font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Alumni</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tautkan ke Siswa / Buku Induk -->
<div class="modal fade" id="modalLinkSiswa" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content shadow border-0">
            <div class="modal-header bg-purple text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-link mr-2"></i> Tautkan ke Data Buku Induk Siswa</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <form id="formLinkSiswa">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <input type="hidden" name="id_alumni" id="linkIdAlumni">
                <div class="modal-body">
                    <p class="small text-muted mb-2">
                        Menghubungkan akun alumni <strong id="linkNamaAlumni" class="text-dark"></strong> dengan arsip identitas siswa (NIS/NISN) di database madrasah.
                    </p>
                    <div class="form-group">
                        <label class="small font-weight-bold">Pilih Siswa / Buku Induk</label>
                        <select name="id_siswa" id="selectSiswaCandidate" class="form-control select2" style="width: 100%;">
                            <option value="">-- Pilih Rekaman Siswa --</option>
                            <?php foreach ($candidates as $c): ?>
                                <option value="<?= (int)$c->id_siswa ?>">
                                    <?= html_escape($c->nama) ?> (NIS: <?= html_escape($c->nis ?: '-') ?>, NISN: <?= html_escape($c->nisn ?: '-') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-purple btn-sm font-weight-bold text-white"><i class="fas fa-check mr-1"></i> Simpan Tautan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
var csrfName = '<?= $csrfName ?>';
var csrfHash = '<?= $csrfHash ?>';

function toggleVerif(id) {
    $.ajax({
        url: '<?= base_url('useralumni/toggle_verification') ?>',
        type: 'POST',
        data: { id: id, [csrfName]: csrfHash },
        dataType: 'json',
        success: function(res) {
            if (res.status) {
                var btn = $('#btn-verif-' + id);
                if (res.is_verified == 1) {
                    btn.removeClass('btn-outline-secondary').addClass('btn-teal').html('<i class="fas fa-check-circle mr-1"></i> Verified');
                } else {
                    btn.removeClass('btn-teal').addClass('btn-outline-secondary').html('<i class="far fa-circle mr-1"></i> Belum');
                }
                toastr.success(res.message);
            } else {
                toastr.error(res.message);
            }
        }
    });
}

function toggleStatus(id) {
    $.ajax({
        url: '<?= base_url('useralumni/toggle_status') ?>',
        type: 'POST',
        data: { id: id, [csrfName]: csrfHash },
        dataType: 'json',
        success: function(res) {
            if (res.status) {
                var btn = $('#btn-status-' + id);
                if (res.is_active == 1) {
                    btn.removeClass('btn-danger').addClass('btn-outline-success').html('<i class="fas fa-check mr-1"></i> Aktif');
                } else {
                    btn.removeClass('btn-outline-success').addClass('btn-danger').html('<i class="fas fa-ban mr-1"></i> Ditangguhkan');
                }
                toastr.success(res.message);
            } else {
                toastr.error(res.message);
            }
        }
    });
}

function openLinkModal(idAlumni, nama) {
    $('#linkIdAlumni').val(idAlumni);
    $('#linkNamaAlumni').text(nama);
    $('#modalLinkSiswa').modal('show');
}

function unlinkSiswa(idAlumni) {
    if (!confirm('Lepaskan tautan akun alumni ini dari data buku induk?')) return;
    $.ajax({
        url: '<?= base_url('useralumni/unlink_siswa') ?>',
        type: 'POST',
        data: { id_alumni: idAlumni, [csrfName]: csrfHash },
        dataType: 'json',
        success: function(res) {
            if (res.status) {
                location.reload();
            } else {
                toastr.error(res.message);
            }
        }
    });
}

function hapusAlumni(id, nama) {
    if (!confirm('Hapus permanen akun alumni "' + nama + '"? Seluruh postingan dan komentarnya juga akan dibersihkan.')) return;
    $.ajax({
        url: '<?= base_url('useralumni/delete') ?>',
        type: 'POST',
        data: { id: id, [csrfName]: csrfHash },
        dataType: 'json',
        success: function(res) {
            if (res.status) {
                toastr.success(res.message);
                setTimeout(function() { location.reload(); }, 600);
            } else {
                toastr.error(res.message);
            }
        }
    });
}

$('#formAddAlumni').on('submit', function(e) {
    e.preventDefault();
    $.ajax({
        url: '<?= base_url('useralumni/save') ?>',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(res) {
            if (res.status) {
                toastr.success(res.message);
                $('#modalAddAlumni').modal('hide');
                setTimeout(function() { location.reload(); }, 600);
            } else {
                toastr.error(res.message);
            }
        }
    });
});

$('#formLinkSiswa').on('submit', function(e) {
    e.preventDefault();
    $.ajax({
        url: '<?= base_url('useralumni/link_siswa') ?>',
        type: 'POST',
        data: $(this).serialize(),
        dataType: 'json',
        success: function(res) {
            if (res.status) {
                toastr.success(res.message);
                $('#modalLinkSiswa').modal('hide');
                setTimeout(function() { location.reload(); }, 600);
            } else {
                toastr.error(res.message);
            }
        }
    });
});
</script>
