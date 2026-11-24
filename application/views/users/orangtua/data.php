<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <div class="card">
                <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.5rem;">
                    <div class="card-title d-flex align-items-center mb-0" style="gap: 0.45rem;">
                        <?= nos_icon('users', 18) ?>
                        <span>Manajemen Akun Orang Tua / Wali (NOS Parent)</span>
                    </div>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 0.4rem;">
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnAutoGenerateOrtu">
                            <i class="fas fa-magic mr-1"></i> Generate Otomatis dari Data Siswa
                        </button>
                        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalAddOrtu">
                            <i class="fas fa-plus mr-1"></i> Tambah Akun Orang Tua
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <div class="alert alert-default-info mb-3 py-2">
                        <i class="fas fa-info-circle mr-1"></i>
                        Orang tua juga dapat mengaktifkan akunnya sendiri melalui tautan
                        <a href="<?= base_url('orangtua/aktivasi') ?>" target="_blank" class="font-weight-bold"><?= base_url('orangtua/aktivasi') ?></a>
                        menggunakan <strong>Nomor HP</strong> yang terdata di Data Siswa dan <strong>NIS/NISN anak</strong>.
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover table-sm align-middle" id="tblOrangtua">
                            <thead>
                            <tr>
                                <th style="width: 44px;">No</th>
                                <th>Nama Orang Tua / Wali</th>
                                <th>Username / No. HP</th>
                                <th>Anak Terhubung</th>
                                <th>Status</th>
                                <th class="text-right" style="width: 170px;">Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($parents)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">
                                        Belum ada akun orang tua. Klik <strong>Tambah Akun Orang Tua</strong> atau <strong>Generate Otomatis</strong>.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($parents as $p): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td class="font-weight-bold"><?= html_escape(trim($p->first_name . ' ' . $p->last_name) ?: $p->username) ?></td>
                                        <td class="nos-tabular"><?= html_escape($p->username) ?></td>
                                        <td>
                                            <?php if (empty($p->children)): ?>
                                                <span class="text-muted small">Belum ada anak tertaut</span>
                                            <?php else: ?>
                                                <div class="d-flex flex-wrap" style="gap: 0.3rem;">
                                                    <?php foreach ($p->children as $ch): ?>
                                                        <span class="badge badge-primary">
                                                            <?= html_escape($ch->nama) ?> (<?= html_escape(ucfirst($ch->hubungan)) ?>)
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ((int)$p->active === 1): ?>
                                                <span class="badge badge-success">Aktif</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Nonaktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <button type="button" class="btn btn-xs btn-default btn-reset-ortu"
                                                    data-id="<?= (int)$p->id ?>"
                                                    data-name="<?= html_escape($p->first_name ?: $p->username) ?>"
                                                    title="Reset Password">
                                                <i class="fas fa-key"></i>
                                            </button>
                                            <button type="button" class="btn btn-xs btn-default btn-toggle-ortu"
                                                    data-id="<?= (int)$p->id ?>"
                                                    data-active="<?= (int)$p->active === 1 ? 0 : 1 ?>"
                                                    title="<?= (int)$p->active === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                <i class="fas <?= (int)$p->active === 1 ? 'fa-ban text-warning' : 'fa-check text-success' ?>"></i>
                                            </button>
                                            <button type="button" class="btn btn-xs btn-default text-danger btn-del-ortu"
                                                    data-id="<?= (int)$p->id ?>"
                                                    data-name="<?= html_escape($p->first_name ?: $p->username) ?>"
                                                    title="Hapus Akun">
                                                <i class="far fa-trash-alt"></i>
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

<!-- Modal Tambah Akun Orang Tua -->
<div class="modal fade" id="modalAddOrtu" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formAddOrtu">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Akun Orang Tua / Wali</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <div class="form-group">
                        <label>Nama Orang Tua / Wali</label>
                        <input type="text" name="nama" class="form-control" placeholder="Contoh: Budi Santoso" required>
                    </div>
                    <div class="form-group">
                        <label>Nomor HP (digunakan sebagai Username Login)</label>
                        <input type="tel" name="phone" class="form-control" placeholder="Contoh: 081234567890" required>
                    </div>
                    <div class="form-group">
                        <label>Hubungan</label>
                        <select name="hubungan" class="form-control">
                            <option value="ayah">Ayah</option>
                            <option value="ibu">Ibu</option>
                            <option value="wali">Wali</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Pilih Anak (bisa lebih dari satu)</label>
                        <select name="siswa_ids[]" class="form-control select2" multiple required style="width: 100%;">
                            <?php foreach ($students as $st): ?>
                                <option value="<?= (int)$st->id_siswa ?>">
                                    <?= html_escape($st->nama) ?> &mdash; NIS <?= html_escape($st->nis) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group mb-0">
                        <label>Password Awal</label>
                        <input type="text" name="password" class="form-control" placeholder="Minimal 6 karakter" required minlength="6">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveOrtu">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(function () {
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';

    if ($.fn.select2) {
        $('#modalAddOrtu .select2').select2({ dropdownParent: $('#modalAddOrtu'), placeholder: 'Cari nama / NIS siswa...' });
    }

    function getCookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }

    function csrfObj() {
        var o = {};
        o[CSRF_NAME] = getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH;
        return o;
    }

    $('#formAddOrtu').on('submit', function (e) {
        e.preventDefault();
        var $btn = $('#btnSaveOrtu').prop('disabled', true);
        $.post(base_url + 'userorangtua/create', $(this).serialize(), function (res) {
            $btn.prop('disabled', false);
            if (res && res.status) {
                showSuccessToast(res.message || 'Berhasil.');
                setTimeout(function () { location.reload(); }, 700);
            } else {
                showDangerToast((res && res.message) ? res.message : 'Gagal membuat akun.');
            }
        }, 'json').fail(function () {
            $btn.prop('disabled', false);
            showDangerToast('Terjadi kesalahan jaringan.');
        });
    });

    $('#btnAutoGenerateOrtu').on('click', function () {
        Swal.fire({
            title: 'Generate Akun Orang Tua Otomatis?',
            text: 'Sistem akan memindai nomor HP Ayah/Ibu/Wali pada Data Siswa dan membuatkan akun otomatis (password awal = Nomor HP).',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Generate',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                $.post(base_url + 'userorangtua/auto_generate', csrfObj(), function (res) {
                    if (res && res.status) {
                        Swal.fire('Berhasil', res.message, 'success').then(function () { location.reload(); });
                    } else {
                        Swal.fire('Informasi', (res && res.message) ? res.message : 'Tidak ada akun dibuat.', 'info');
                    }
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-toggle-ortu', function () {
        var p = csrfObj();
        p.user_id = $(this).data('id');
        p.active  = $(this).data('active');
        $.post(base_url + 'userorangtua/toggle_active', p, function (res) {
            if (res && res.status) location.reload();
            else showDangerToast((res && res.message) || 'Gagal mengubah status.');
        }, 'json');
    });

    $(document).on('click', '.btn-reset-ortu', function () {
        var uid = $(this).data('id');
        var uname = $(this).data('name');
        Swal.fire({
            title: 'Reset Password: ' + uname,
            input: 'text',
            inputPlaceholder: 'Masukkan password baru (min. 6 karakter)',
            showCancelButton: true,
            confirmButtonText: 'Simpan',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value && r.value.length >= 6) {
                var p = csrfObj();
                p.user_id = uid;
                p.password = r.value;
                $.post(base_url + 'userorangtua/reset_password', p, function (res) {
                    if (res && res.status) showSuccessToast(res.message);
                    else showDangerToast((res && res.message) || 'Gagal reset password.');
                }, 'json');
            }
        });
    });

    $(document).on('click', '.btn-del-ortu', function () {
        var uid = $(this).data('id');
        var uname = $(this).data('name');
        Swal.fire({
            title: 'Hapus Akun ' + uname + '?',
            text: 'Akun orang tua dan tautannya akan dihapus.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var p = csrfObj();
                p.user_id = uid;
                $.post(base_url + 'userorangtua/delete', p, function (res) {
                    if (res && res.status) location.reload();
                    else showDangerToast((res && res.message) || 'Gagal menghapus akun.');
                }, 'json');
            }
        });
    });
});
</script>
