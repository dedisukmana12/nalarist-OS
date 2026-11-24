<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$tindakanBadge = [
    'dipertahankan' => ['badge-secondary', 'Dipertahankan'],
    'disempurnakan' => ['badge-info',      'Disempurnakan'],
    'ditambahkan'   => ['badge-success',   'Ditambahkan'],
    'dihapus'       => ['badge-danger',    'Dihapus'],
];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.5rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">
                        <i class="fas fa-clipboard-check text-primary mr-1"></i> Rapat Evaluasi Tahunan, Rollover &amp; Pengesahan
                    </h1>
                    <p class="text-muted small mb-0">
                        Catat hasil rapat evaluasi TPK tahun lalu sebagai dasar pembaruan dokumen, kelola status pengesahan, atau salin dari Tahun Pelajaran sebelumnya.
                    </p>
                </div>
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <a href="<?= base_url('kurikulum') ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left mr-1"></i> Dashboard
                    </a>
                    <a href="<?= base_url('kurikulum/cetak') ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                        <i class="fas fa-print mr-1"></i> Cetak PDF
                    </a>
                    <a href="<?= base_url('kurikulum/export_docx') ?>" class="btn btn-sm btn-primary font-weight-bold">
                        <i class="fas fa-file-word mr-1"></i> Unduh Word (.docx)
                    </a>
                </div>
            </div>

            <div class="row">
                <!-- Left Column: Status Workflow & Rollover -->
                <div class="col-lg-4 mb-3">
                    <!-- Workflow Persetujuan -->
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-header font-weight-bold small">
                            <i class="fas fa-stamp text-success mr-1"></i> Workflow Persetujuan Dokumen
                        </div>
                        <div class="card-body">
                            <form id="formStatusWorkflow">
                                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                <div class="form-group">
                                    <label class="small font-weight-bold">Status Dokumen Saat Ini</label>
                                    <select name="status" class="form-control form-control-sm">
                                        <option value="draft" <?= $dokumen->status === 'draft' ? 'selected' : '' ?>>DRAFT (Sedang Disusun TPK)</option>
                                        <option value="reviu" <?= $dokumen->status === 'reviu' ? 'selected' : '' ?>>REVIU (Penelaahan Kepala / Pengawas)</option>
                                        <option value="disahkan" <?= $dokumen->status === 'disahkan' ? 'selected' : '' ?>>DISAHKAN (Berlaku Resmi)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="small font-weight-bold">Catatan Reviu Pengawas / Kepala</label>
                                    <textarea name="catatan_reviu" rows="3" class="form-control form-control-sm" placeholder="Catatan perbaikan minor dari pengawas atau kepala..."><?= html_escape((string)$dokumen->catatan_reviu) ?></textarea>
                                </div>
                                <button type="submit" class="btn btn-sm btn-success btn-block font-weight-bold">
                                    <i class="fas fa-check-circle mr-1"></i> Perbarui Status Dokumen
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Rollover dari TP Sebelumnya -->
                    <div class="card shadow-sm border-0">
                        <div class="card-header font-weight-bold small">
                            <i class="fas fa-copy text-info mr-1"></i> Salin (Rollover) dari Tahun Ajaran Lain
                        </div>
                        <div class="card-body small">
                            <p class="text-muted mb-2">
                                Salin draf Discovery, Bab I–V, Struktur JP &amp; Kokurikuler dari tahun pelajaran sebelumnya. Statistik siswa, rombel &amp; PTK akan tetap otomatis ditarik dari data tahun aktif.
                            </p>
                            <?php if (empty($other_docs)): ?>
                                <div class="alert alert-light border small text-muted mb-0">
                                    Belum ada dokumen kurikulum pada Tahun Pelajaran lain yang tersimpan untuk disalin.
                                </div>
                            <?php else: ?>
                                <form id="formRollover">
                                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                    <div class="form-group">
                                        <select name="source_dokumen_id" class="form-control form-control-sm" required>
                                            <option value="">-- Pilih Dokumen Sumber --</option>
                                            <?php foreach ($other_docs as $od): ?>
                                                <option value="<?= (int)$od->id ?>">TP <?= html_escape($od->tahun ?: $od->id_tp) ?> — <?= html_escape($od->judul_dokumen) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-outline-info btn-block font-weight-bold">
                                        <i class="fas fa-clone mr-1"></i> Salin ke Tahun Aktif
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Log Rapat Evaluasi Tahunan -->
                <div class="col-lg-8 mb-3">
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-header font-weight-bold small">
                            <i class="fas fa-users text-primary mr-1"></i> Tambah Catatan Hasil Rapat Evaluasi Tahunan TPK
                        </div>
                        <div class="card-body">
                            <form id="formAddEvaluasi">
                                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                <div class="form-row">
                                    <div class="col-md-3 form-group">
                                        <label class="small font-weight-bold">Tanggal Rapat</label>
                                        <input type="date" name="tanggal_rapat" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label class="small font-weight-bold">Pimpinan Rapat</label>
                                        <input type="text" name="pimpinan_rapat" class="form-control form-control-sm" value="<?= html_escape($dokumen->nama_kepala) ?>" placeholder="Kepala / Wakakur">
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label class="small font-weight-bold">Komponen Terdampak</label>
                                        <select name="komponen_terdampak" class="form-control form-control-sm">
                                            <option value="Bab I - Karakteristik">Bab I - Karakteristik</option>
                                            <option value="Bab II - Visi Misi Tujuan">Bab II - Visi Misi Tujuan</option>
                                            <option value="Bab III - Struktur JP & Mulok">Bab III - Struktur JP &amp; Mulok</option>
                                            <option value="Bab III - Kokurikuler">Bab III - Kokurikuler</option>
                                            <option value="Bab III - Ekstrakurikuler">Bab III - Ekstrakurikuler</option>
                                            <option value="Bab IV - Pembelajaran & Asesmen">Bab IV - Pembelajaran &amp; Asesmen</option>
                                            <option value="Bab V - Supervisi & Evaluasi">Bab V - Supervisi &amp; Evaluasi</option>
                                            <option value="Kalender Pendidikan">Kalender Pendidikan</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 form-group">
                                        <label class="small font-weight-bold">Keputusan Rapat</label>
                                        <select name="jenis_tindakan" class="form-control form-control-sm">
                                            <option value="disempurnakan">Disempurnakan</option>
                                            <option value="ditambahkan">Ditambahkan</option>
                                            <option value="dipertahankan">Dipertahankan</option>
                                            <option value="dihapus">Dihapus</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold">Uraian Temuan / Evaluasi Tahun Lalu</label>
                                        <textarea name="uraian_evaluasi" rows="2" class="form-control form-control-sm" required placeholder="Contoh: Alokasi jam literasi pagi dan projek ekoteologi perlu diperkuat karena partisipasi siswa sangat positif..."></textarea>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label class="small font-weight-bold">Tindak Lanjut Penyesuaian Dokumen</label>
                                        <textarea name="tindak_lanjut" rows="2" class="form-control form-control-sm" placeholder="Contoh: Menambahkan program kokurikuler Ekoteologi 36 JP/tahun dan memperkuat pembiasaan tadarus 15 menit..."></textarea>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <button type="submit" class="btn btn-sm btn-primary font-weight-bold">
                                        <i class="fas fa-plus mr-1"></i> Simpan Catatan Rapat
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card shadow-sm border-0">
                        <div class="card-header font-weight-bold small d-flex justify-content-between align-items-center">
                            <span>Daftar Keputusan Rapat Evaluasi (Otomatis Menjadi Konteks AI &amp; Lampiran Berita Acara)</span>
                            <span class="badge badge-light border"><?= count($items) ?> Butir</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0" style="font-size: 0.84rem;">
                                    <thead class="thead-light">
                                    <tr>
                                        <th style="width: 105px;">Tanggal</th>
                                        <th style="width: 155px;">Komponen</th>
                                        <th style="width: 115px;" class="text-center">Keputusan</th>
                                        <th>Uraian &amp; Tindak Lanjut</th>
                                        <th style="width: 42px;" class="text-center">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($items)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-4 small">Belum ada catatan rapat evaluasi. Tambahkan poin hasil musyawarah TPK di atas.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($items as $ev):
                                            $tb = $tindakanBadge[$ev->jenis_tindakan] ?? ['badge-secondary', $ev->jenis_tindakan];
                                        ?>
                                            <tr>
                                                <td class="align-middle nos-tabular small"><?= date('d M Y', strtotime($ev->tanggal_rapat)) ?></td>
                                                <td class="align-middle font-weight-bold small"><?= html_escape($ev->komponen_terdampak) ?></td>
                                                <td class="align-middle text-center"><span class="badge <?= $tb[0] ?>"><?= $tb[1] ?></span></td>
                                                <td class="align-middle small">
                                                    <div><?= html_escape($ev->uraian_evaluasi) ?></div>
                                                    <?php if ($ev->tindak_lanjut): ?>
                                                        <div class="text-success mt-1"><strong>Tindak lanjut:</strong> <?= html_escape($ev->tindak_lanjut) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <button type="button" class="btn btn-xs btn-outline-danger btn-del-eval" data-id="<?= (int)$ev->id ?>"><i class="fas fa-trash"></i></button>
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

    $('#formStatusWorkflow').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: csrfToken() });
        $.post(base_url + 'kurikulum/update_status', fd, function (res) {
            if (res && res.status) Swal.fire('Berhasil!', res.message, 'success').then(function () { location.reload(); });
            else Swal.fire('Gagal', (res && res.message) || 'Gagal memperbarui status.', 'error');
        }, 'json');
    });

    $('#formRollover').on('submit', function (e) {
        e.preventDefault();
        var $f = $(this);
        Swal.fire({
            title: 'Salin Dokumen Tahun Lalu?',
            text: 'Isi narasi Bab I–V, Discovery, Struktur JP, dan Kokurikuler pada tahun aktif akan ditimpa dari dokumen sumber, namun data statistik siswa/PTK tetap menggunakan data tahun aktif.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Salin Sekarang'
        }).then(function (r) {
            if (r.value) {
                var fd = $f.serializeArray();
                fd.push({ name: CSRF_NAME, value: csrfToken() });
                $.post(base_url + 'kurikulum/rollover', fd, function (res) {
                    if (res && res.status) Swal.fire('Berhasil!', res.message, 'success').then(function () { location.reload(); });
                    else Swal.fire('Gagal', (res && res.message) || 'Gagal menyalin.', 'error');
                }, 'json');
            }
        });
    });

    $('#formAddEvaluasi').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: csrfToken() });
        $.post(base_url + 'kurikulum/save_evaluasi', fd, function (res) {
            if (res && res.status) location.reload();
            else Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan.', 'error');
        }, 'json');
    });

    $(document).on('click', '.btn-del-eval', function () {
        var id = $(this).data('id');
        var p = { id: id }; p[CSRF_NAME] = csrfToken();
        $.post(base_url + 'kurikulum/delete_evaluasi', p, function (res) {
            if (res && res.status) location.reload();
        }, 'json');
    });
});
</script>
