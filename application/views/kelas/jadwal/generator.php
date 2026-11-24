<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();

$namaHari = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <!-- Header Bar -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Generator Jadwal Pelajaran (Anti-Bentrok)</h1>
                    <p class="text-muted small mb-0">Mesin penjadwalan otomatis cerdas dengan deteksi bentrok guru &amp; rombel real-time</p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('jadwalgenerator/cetak_induk') ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-print mr-1"></i> Cetak Jadwal Induk
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#modalRuleJadwal">
                        <i class="fas fa-sliders-h mr-1"></i> Aturan &amp; Preferensi Guru (<?= count($rules) ?>)
                    </button>
                    <button type="button" class="btn btn-sm btn-success shadow-sm font-weight-bold" id="btnTriggerGenerate">
                        <i class="fas fa-magic mr-1"></i> Generate Jadwal Otomatis
                    </button>
                </div>
            </div>

            <!-- Conflict Notification Box -->
            <?php if ($conflicts['total_conflicts'] > 0): ?>
                <div class="alert alert-danger shadow-sm mb-3">
                    <div class="d-flex align-items-center mb-1">
                        <i class="fas fa-exclamation-triangle mr-2 fa-lg"></i>
                        <strong style="font-size: 1.05rem;">Terdeteksi <?= (int)$conflicts['total_conflicts'] ?> Jadwal Bentrok!</strong>
                    </div>
                    <ul class="mb-0 pl-3 small">
                        <?php foreach (array_slice($conflicts['conflicts'], 0, 5) as $c): ?>
                            <li><?= html_escape($c['pesan']) ?></li>
                        <?php endforeach; ?>
                        <?php if ($conflicts['total_conflicts'] > 5): ?>
                            <li><em>...dan <?= ($conflicts['total_conflicts'] - 5) ?> bentrok lainnya.</em></li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php else: ?>
                <div class="alert alert-success py-2 small mb-3 border-0 shadow-sm" style="background: #ecfdf5; color: #065f46;">
                    <i class="fas fa-check-circle text-success mr-1"></i>
                    <strong>Validasi Sukses:</strong> 0 bentrok guru &amp; 0 bentrok kelas terdeteksi pada seluruh rombel.
                </div>
            <?php endif; ?>

            <!-- Switcher Kelas & Navigasi -->
            <div class="card mb-3 no-print">
                <div class="card-body p-3 d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.75rem;">
                    <div class="d-flex align-items-center" style="gap: 0.75rem;">
                        <span class="font-weight-bold small text-muted text-uppercase">Pilih Kelas:</span>
                        <div class="btn-group btn-group-sm flex-wrap" role="group">
                            <?php foreach ($classes as $c): ?>
                                <a href="<?= base_url('jadwalgenerator?id_kelas=' . $c->id_kelas) ?>" 
                                   class="btn <?= (int)$id_kelas === (int)$c->id_kelas ? 'btn-primary' : 'btn-outline-secondary' ?>">
                                    <?= html_escape($c->nama_kelas) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div>
                        <span class="badge badge-light border nos-tabular px-2 py-1">
                            Tahun Ajaran <?= html_escape($tp_active->tahun ?? '2026/2027') ?> &bull; Semester <?= html_escape($smt_active->nama_smt ?? 'I') ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Visual Matriks Jadwal Pelajaran Kelas -->
            <div class="card">
                <div class="card-header font-weight-bold d-flex align-items-center justify-content-between">
                    <span>Matriks Jadwal Pelajaran: Kelas <?= !empty($classes) ? html_escape(array_column($classes, 'nama_kelas', 'id_kelas')[$id_kelas] ?? '-') : '-' ?></span>
                    <small class="text-muted">Senin s.d Sabtu (Jam ke-1 s.d ke-8)</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm text-center mb-0" style="font-size: 0.84rem;">
                            <thead class="thead-light">
                            <tr>
                                <th style="width: 70px;">Jam Ke</th>
                                <?php for ($h = 1; $h <= 6; $h++): ?>
                                    <th style="width: 15.5%;"><?= $namaHari[$h] ?></th>
                                <?php endfor; ?>
                            </tr>
                            </thead>
                            <tbody>
                            <?php for ($j = 1; $j <= 8; $j++): ?>
                                <tr>
                                    <td class="font-weight-bold bg-light nos-tabular align-middle">Jam <?= $j ?></td>
                                    <?php for ($h = 1; $h <= 6; $h++):
                                        $cell = $matrix[$h][$j] ?? null;
                                        $guru = ($cell && isset($teacher_map[$id_kelas][$cell->id_mapel])) ? $teacher_map[$id_kelas][$cell->id_mapel]['nama_guru'] : null;
                                        $isUpacara = ($h === 1 && $j === 1);
                                    ?>
                                        <td class="align-middle p-2 <?= $isUpacara ? 'bg-light text-muted' : ($cell ? 'bg-white' : 'text-muted') ?>" style="min-height: 54px;">
                                            <?php if ($isUpacara && !$cell): ?>
                                                <span class="badge badge-secondary mb-1">UPACARA</span>
                                                <small class="d-block text-muted">Upacara Bendera</small>
                                            <?php elseif ($cell): ?>
                                                <div class="font-weight-bold text-primary mb-1">
                                                    <?= html_escape($cell->nama_mapel) ?>
                                                </div>
                                                <small class="text-muted d-block" style="font-size: 0.72rem; line-height: 1.2;">
                                                    <i class="far fa-user mr-1"></i> <?= html_escape($guru ?: 'Guru Pengampu') ?>
                                                </small>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endfor; ?>
                                </tr>
                            <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Aturan & Preferensi Guru -->
<div class="modal fade" id="modalRuleJadwal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">Aturan &amp; Preferensi Jadwal Mengajar</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <!-- Form Tambah Rule -->
                <form id="formAddRule" class="p-3 bg-light rounded border mb-3">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <h6 class="font-weight-bold mb-2">Tambah Aturan Baru</h6>
                    <div class="form-row">
                        <div class="col-12 col-md-4 form-group mb-2">
                            <label class="small font-weight-bold">Guru Pengampu</label>
                            <select name="id_guru" class="form-control form-control-sm" required>
                                <option value="">-- Pilih Guru --</option>
                                <?php foreach ($gurus as $g): ?>
                                    <option value="<?= (int)$g->id_guru ?>"><?= html_escape($g->nama_guru) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 form-group mb-2">
                            <label class="small font-weight-bold">Jenis Aturan</label>
                            <select name="rule_type" class="form-control form-control-sm" required>
                                <option value="guru_hari_off">Tidak Boleh Mengajar di Hari Tertentu</option>
                                <option value="guru_max_jam_hari">Batas Maksimal Jam per Hari</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 form-group mb-2">
                            <label class="small font-weight-bold">Nilai / Hari</label>
                            <select name="target_value" class="form-control form-control-sm" required>
                                <option value="1">Senin</option>
                                <option value="2">Selasa</option>
                                <option value="3">Rabu</option>
                                <option value="4">Kamis</option>
                                <option value="5">Jumat</option>
                                <option value="6">Sabtu</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-right">
                        <button type="submit" class="btn btn-xs btn-primary font-weight-bold" id="btnSaveRule">
                            <i class="fas fa-plus mr-1"></i> Tambah Preferensi
                        </button>
                    </div>
                </form>

                <!-- Daftar Rule Tersimpan -->
                <h6 class="font-weight-bold mb-2">Aturan Aktif:</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                        <tr>
                            <th>Guru</th>
                            <th>Aturan</th>
                            <th>Nilai</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($rules)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3 small">Belum ada aturan preferensi khusus. Generator menggunakan aturan standar anti-bentrok.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rules as $r): ?>
                                <tr>
                                    <td class="font-weight-bold small"><?= html_escape($r->nama_guru ?: 'Semua Guru') ?></td>
                                    <td class="small"><?= html_escape($r->rule_type) ?></td>
                                    <td class="small"><?= html_escape($namaHari[$r->target_value] ?? $r->target_value) ?></td>
                                    <td class="text-right">
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-del-rule" data-id="<?= (int)$r->id ?>">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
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
    function csrfObj() {
        var o = {};
        o[CSRF_NAME] = getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH;
        return o;
    }

    // Trigger Generator Otomatis
    $('#btnTriggerGenerate').on('click', function () {
        Swal.fire({
            title: 'Generate Jadwal Otomatis?',
            text: 'Mesin cerdas akan menyusun jadwal seluruh rombel dan guru secara otomatis tanpa bentrok.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Jalankan Generator',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var p = csrfObj();
                p.max_jam_hari = 8;
                p.hari_aktif = [1, 2, 3, 4, 5, 6];

                Swal.fire({
                    title: 'Memproses Penjadwalan...',
                    html: '<i class="fas fa-spinner fa-spin fa-2x text-primary my-3"></i><br>Menghitung kecocokan slot guru & rombel...',
                    showConfirmButton: false,
                    allowOutsideClick: false
                });

                $.post(base_url + 'jadwalgenerator/generate', p, function (res) {
                    if (res && res.status) {
                        Swal.fire('Berhasil!', res.message + '<br><small class="text-muted">Total: ' + res.total_generated + ' jam pelajaran terisi pada ' + res.total_classes + ' kelas.</small>', 'success').then(function () {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Gagal', (res && res.message) || 'Terjadi kesalahan.', 'error');
                    }
                }, 'json').fail(function () {
                    Swal.fire('Kesalahan Jaringan', 'Gagal memproses generator.', 'error');
                });
            }
        });
    });

    // Tambah Rule
    $('#formAddRule').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH });
        $.post(base_url + 'jadwalgenerator/add_rule', fd, function (res) {
            if (res && res.status) location.reload();
            else showDangerToast((res && res.message) || 'Gagal menyimpan aturan.');
        }, 'json');
    });

    // Hapus Rule
    $(document).on('click', '.btn-del-rule', function () {
        var id = $(this).data('id');
        var p = csrfObj(); p.id = id;
        $.post(base_url + 'jadwalgenerator/delete_rule', p, function (res) {
            if (res && res.status) location.reload();
            else showDangerToast((res && res.message) || 'Gagal menghapus.');
        }, 'json');
    });
});
</script>
