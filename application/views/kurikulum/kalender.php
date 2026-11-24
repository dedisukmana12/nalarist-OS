<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$katBadge = [
    'kbm_efektif' => ['badge-primary', 'KBM Efektif'],
    'asesmen'     => ['badge-warning', 'Asesmen / Ujian'],
    'kokurikuler' => ['badge-success', 'Kokurikuler / Projek'],
    'libur'       => ['badge-danger',  'Libur Semester/Khusus'],
    'hari_besar'  => ['badge-secondary','Hari Besar'],
    'rapor'       => ['badge-info',    'Pembagian Rapor'],
];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.5rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">
                        <i class="fas fa-calendar-alt text-warning mr-1"></i> Kalender Pendidikan &amp; Pekan Efektif
                    </h1>
                    <p class="text-muted small mb-0">Agenda resmi tahunan yang menjadi lampiran wajib dokumen <?= $is_kemenag ? 'KURMA' : 'KSP' ?></p>
                </div>
                <a href="<?= base_url('kurikulum') ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-arrow-left mr-1"></i> Dashboard
                </a>
            </div>

            <div class="row">
                <div class="col-lg-4 mb-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-header font-weight-bold small">Tambah Agenda Kalender</div>
                        <div class="card-body">
                            <form id="formAddKalender">
                                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                <div class="form-row">
                                    <div class="col-6 form-group">
                                        <label class="small font-weight-bold">Semester</label>
                                        <select name="semester" class="form-control form-control-sm">
                                            <option value="1">Semester 1 (Ganjil)</option>
                                            <option value="2">Semester 2 (Genap)</option>
                                        </select>
                                    </div>
                                    <div class="col-6 form-group">
                                        <label class="small font-weight-bold">Kategori</label>
                                        <select name="kategori" class="form-control form-control-sm">
                                            <?php foreach ($katBadge as $k => $v): ?>
                                                <option value="<?= $k ?>"><?= $v[1] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-6 form-group">
                                        <label class="small font-weight-bold">Tanggal Mulai</label>
                                        <input type="date" name="tanggal_mulai" class="form-control form-control-sm" required>
                                    </div>
                                    <div class="col-6 form-group">
                                        <label class="small font-weight-bold">Tgl Selesai (Opsional)</label>
                                        <input type="date" name="tanggal_selesai" class="form-control form-control-sm">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Uraian Kegiatan</label>
                                    <input type="text" name="uraian" class="form-control form-control-sm" required placeholder="Mis. Asesmen Sumatif Akhir Semester Ganjil">
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary btn-block font-weight-bold">
                                    <i class="fas fa-plus mr-1"></i> Tambahkan ke Kalender
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-8 mb-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-header font-weight-bold small">Daftar Agenda Kalender Pendidikan</div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0" style="font-size: 0.85rem;">
                                    <thead class="thead-light">
                                    <tr>
                                        <th style="width: 70px;" class="text-center">Smt</th>
                                        <th style="width: 175px;">Tanggal</th>
                                        <th style="width: 140px;">Kategori</th>
                                        <th>Uraian Kegiatan</th>
                                        <th style="width: 45px;" class="text-center">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($items)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-4 small">Belum ada agenda kalender pendidikan. Tambahkan dari formulir di samping.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($items as $it):
                                            $kb = $katBadge[$it->kategori] ?? ['badge-secondary', $it->kategori];
                                            $tgl = date('d M Y', strtotime($it->tanggal_mulai));
                                            if (!empty($it->tanggal_selesai) && $it->tanggal_selesai !== $it->tanggal_mulai) {
                                                $tgl .= ' – ' . date('d M Y', strtotime($it->tanggal_selesai));
                                            }
                                        ?>
                                            <tr>
                                                <td class="text-center align-middle font-weight-bold">Smt <?= html_escape($it->semester) ?></td>
                                                <td class="align-middle nos-tabular small"><?= html_escape($tgl) ?></td>
                                                <td class="align-middle"><span class="badge <?= $kb[0] ?>"><?= $kb[1] ?></span></td>
                                                <td class="align-middle"><?= html_escape($it->uraian) ?></td>
                                                <td class="text-center align-middle">
                                                    <button type="button" class="btn btn-xs btn-outline-danger btn-del-kal" data-id="<?= (int)$it->id ?>"><i class="fas fa-trash"></i></button>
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
            </div>
        </div>
    </section>
</div>

<script>
$(function () {
    var base_url = '<?= base_url() ?>';
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';
    function getCookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }
    function csrfToken() {
        return getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH;
    }

    $('#formAddKalender').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: csrfToken() });
        $.post(base_url + 'kurikulum/save_kalender', fd, function (res) {
            if (res && res.status) location.reload();
            else Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan.', 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-del-kal', function () {
        var id = $(this).data('id');
        var p = { id: id }; p[CSRF_NAME] = csrfToken();
        $.post(base_url + 'kurikulum/delete_kalender', p, function (res) {
            if (res && res.status) location.reload();
        }, 'json');
    });
});
</script>
