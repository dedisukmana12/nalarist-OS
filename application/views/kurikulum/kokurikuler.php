<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$isKemenag = ($dokumen->mode_naungan === 'kemenag');
$dplList = [
    'Keimanan & Ketakwaan kepada Tuhan YME',
    'Kewargaan',
    'Penalaran Kritis',
    'Kreativitas',
    'Kolaborasi',
    'Kemandirian',
    'Kesehatan',
    'Komunikasi',
];
$pancaCintaList = [
    'Cinta Allah SWT & Rasul-Nya',
    'Cinta Ilmu',
    'Cinta Lingkungan',
    'Cinta Diri & Sesama',
    'Cinta Tanah Air',
];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.5rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">
                        <i class="fas fa-hands-helping text-success mr-1"></i> Desain Program Kokurikuler
                    </h1>
                    <p class="text-muted small mb-0">
                        <?= $isKemenag
                            ? 'Integrasi 8 Dimensi Profil Lulusan (8 DPL) &amp; Kurikulum Berbasis Cinta (Panca Cinta)'
                            : 'Penguatan 8 Dimensi Profil Lulusan (8 DPL) Lintas Disiplin Ilmu' ?>
                    </p>
                </div>
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <a href="<?= base_url('kurikulum') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Dashboard
                    </a>
                    <button type="button" class="btn btn-sm btn-success font-weight-bold" data-toggle="modal" data-target="#modalAddKok">
                        <i class="fas fa-plus mr-1"></i> Tambah Program Kokurikuler
                    </button>
                </div>
            </div>

            <div class="row">
                <?php if (empty($items)): ?>
                    <div class="col-12">
                        <div class="card shadow-sm border-0">
                            <div class="card-body text-center py-5 text-muted">
                                <i class="fas fa-seedling fa-3x mb-3 text-success opacity-50"></i>
                                <h6 class="font-weight-bold">Belum Ada Program Kokurikuler Terdaftar</h6>
                                <p class="small mb-3">Tambahkan projek lintas mapel, aksi sosial, atau kegiatan kokurikuler yang menguatkan 8 DPL<?= $isKemenag ? ' &amp; Panca Cinta KBC' : '' ?>.</p>
                                <button type="button" class="btn btn-sm btn-success" data-toggle="modal" data-target="#modalAddKok">
                                    <i class="fas fa-plus mr-1"></i> Buat Program Pertama
                                </button>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($items as $it):
                        $dpls = json_decode((string)$it->dimensi_dpl_json, true) ?: [];
                        $kbcs = json_decode((string)$it->panca_cinta_json, true) ?: [];
                    ?>
                        <div class="col-md-6 mb-3">
                            <div class="card shadow-sm border-0 h-100">
                                <div class="card-header bg-white d-flex justify-content-between align-items-start">
                                    <div>
                                        <span class="badge badge-info mr-1">Smt <?= html_escape($it->semester) ?> · <?= (int)$it->alokasi_jp ?> JP</span>
                                        <span class="badge badge-light border"><?= html_escape($it->tingkat_sasaran) ?></span>
                                        <h6 class="font-weight-bold mt-2 mb-0"><?= html_escape($it->nama_program) ?></h6>
                                        <?php if ($it->tema): ?><small class="text-muted">Tema: <?= html_escape($it->tema) ?></small><?php endif; ?>
                                    </div>
                                    <button type="button" class="btn btn-xs btn-outline-danger btn-del-kok" data-id="<?= (int)$it->id ?>"><i class="fas fa-trash"></i></button>
                                </div>
                                <div class="card-body small">
                                    <?php if (!empty($dpls)): ?>
                                        <div class="mb-2">
                                            <strong class="d-block text-muted mb-1">8 Dimensi Profil Lulusan:</strong>
                                            <?php foreach ($dpls as $d): ?><span class="badge badge-primary mr-1 mb-1"><?= html_escape($d) ?></span><?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($isKemenag && !empty($kbcs)): ?>
                                        <div class="mb-2">
                                            <strong class="d-block text-muted mb-1">Panca Cinta (KBC):</strong>
                                            <?php foreach ($kbcs as $k): ?><span class="badge badge-success mr-1 mb-1"><?= html_escape($k) ?></span><?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($it->mapel_terkait): ?>
                                        <div class="mb-1"><strong>Kolaborasi Mapel:</strong> <?= html_escape($it->mapel_terkait) ?></div>
                                    <?php endif; ?>
                                    <?php if ($it->bentuk_kegiatan): ?>
                                        <div class="mb-1"><strong>Bentuk Kegiatan:</strong> <?= nl2br(html_escape($it->bentuk_kegiatan)) ?></div>
                                    <?php endif; ?>
                                    <?php if ($it->asesmen_ringkas): ?>
                                        <div class="text-muted"><strong>Asesmen:</strong> <?= html_escape($it->asesmen_ringkas) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<!-- Modal Tambah Program Kokurikuler -->
<div class="modal fade" id="modalAddKok" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="formAddKok">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Tambah Program Kokurikuler</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="col-md-7 form-group">
                            <label class="small font-weight-bold">Nama Program / Projek Kokurikuler</label>
                            <input type="text" name="nama_program" class="form-control form-control-sm" required placeholder="Mis. Ekoteologi Madrasah Hijau & Pengolahan Kompos Lokal">
                        </div>
                        <div class="col-md-5 form-group">
                            <label class="small font-weight-bold">Tema Utama</label>
                            <input type="text" name="tema" class="form-control form-control-sm" placeholder="Mis. Gaya Hidup Berkelanjutan">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Tingkat Sasaran</label>
                            <input type="text" name="tingkat_sasaran" class="form-control form-control-sm" value="Semua Tingkat">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Semester Pelaksanaan</label>
                            <select name="semester" class="form-control form-control-sm">
                                <option value="1">Semester 1 (Ganjil)</option>
                                <option value="2">Semester 2 (Genap)</option>
                                <option value="1 & 2" selected>Semester 1 &amp; 2</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Alokasi Waktu (JP/Tahun)</label>
                            <input type="number" name="alokasi_jp" class="form-control form-control-sm" min="2" max="500" value="36">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold">Dimensi Profil Lulusan (8 DPL — Permendikdasmen 10/2025)</label>
                        <div class="d-flex flex-wrap" style="gap: 0.6rem;">
                            <?php foreach ($dplList as $idx => $dpl): ?>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" name="dimensi_dpl[]" class="custom-control-input" id="dpl<?= $idx ?>" value="<?= html_escape($dpl) ?>">
                                    <label class="custom-control-label small" for="dpl<?= $idx ?>"><?= html_escape($dpl) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($isKemenag): ?>
                    <div class="form-group p-2 rounded" style="background: #ecfdf5;">
                        <label class="small font-weight-bold text-success">Integrasi Nilai Panca Cinta — Kurikulum Berbasis Cinta (KMA 1503/2025 &amp; Dirjen 6077/2025)</label>
                        <div class="d-flex flex-wrap" style="gap: 0.6rem;">
                            <?php foreach ($pancaCintaList as $idx => $pc): ?>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" name="panca_cinta[]" class="custom-control-input" id="pc<?= $idx ?>" value="<?= html_escape($pc) ?>">
                                    <label class="custom-control-label small" for="pc<?= $idx ?>"><?= html_escape($pc) ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="small font-weight-bold">Lintas Mata Pelajaran Terkait</label>
                        <input type="text" name="mapel_terkait" class="form-control form-control-sm" placeholder="Mis. Biologi, Fikih, Bahasa Indonesia, Informatika">
                    </div>
                    <div class="form-row">
                        <div class="col-md-6 form-group mb-0">
                            <label class="small font-weight-bold">Bentuk Kegiatan / Aksi Nyata</label>
                            <textarea name="bentuk_kegiatan" rows="2" class="form-control form-control-sm" placeholder="Observasi lingkungan, pembuatan produk/karya, pameran panen karya..."></textarea>
                        </div>
                        <div class="col-md-6 form-group mb-0">
                            <label class="small font-weight-bold">Bentuk Asesmen Kokurikuler</label>
                            <textarea name="asesmen_ringkas" rows="2" class="form-control form-control-sm" placeholder="Rubrik observasi proses, jurnal refleksi murid, presentasi produk..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm font-weight-bold">Simpan Program</button>
                </div>
            </form>
        </div>
    </div>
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

    $('#formAddKok').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: csrfToken() });
        $.post(base_url + 'kurikulum/save_kokurikuler', fd, function (res) {
            if (res && res.status) location.reload();
            else Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan.', 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-del-kok', function () {
        var id = $(this).data('id');
        Swal.fire({ title: 'Hapus program kokurikuler ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus' }).then(function (r) {
            if (r.value) {
                var p = { id: id }; p[CSRF_NAME] = csrfToken();
                $.post(base_url + 'kurikulum/delete_kokurikuler', p, function (res) {
                    if (res && res.status) location.reload();
                }, 'json');
            }
        });
    });
});
</script>
