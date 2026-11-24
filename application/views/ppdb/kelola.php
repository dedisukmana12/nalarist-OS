<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <!-- Header Bar -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Manajemen PPDB Online</h1>
                    <p class="text-muted small mb-0">Verifikasi berkas, pengesahan biaya pendaftaran, seleksi kelulusan &amp; matrikulasi siswa baru</p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('ppdb') ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-external-link-alt mr-1"></i> Buka Landing Page Publik
                    </a>
                </div>
            </div>

            <!-- KPI Summary Cards -->
            <div class="nos-kpi-grid mb-3">
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top"><span class="nos-kpi-icon tone-blue"><?= nos_icon('users', 19) ?></span></div>
                    <div>
                        <div class="nos-kpi-value"><?= (int)$summary['total_pendaftar'] ?></div>
                        <div class="nos-kpi-label">Total Calon Siswa Mendaftar</div>
                    </div>
                </div>
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top"><span class="nos-kpi-icon tone-emerald"><?= nos_icon('check-circle', 19) ?></span></div>
                    <div>
                        <div class="nos-kpi-value text-success"><?= (int)$summary['lunas_bayar'] ?></div>
                        <div class="nos-kpi-label">Formulir Lunas / Gratis</div>
                    </div>
                </div>
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top"><span class="nos-kpi-icon tone-amber"><?= nos_icon('award', 19) ?></span></div>
                    <div>
                        <div class="nos-kpi-value text-primary"><?= (int)$summary['lulus_seleksi'] ?></div>
                        <div class="nos-kpi-label">Dinyatakan Lulus / Diterima</div>
                    </div>
                </div>
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top"><span class="nos-kpi-icon tone-purple"><?= nos_icon('user-plus', 19) ?></span></div>
                    <div>
                        <div class="nos-kpi-value"><?= (int)$summary['sudah_migrasi'] ?></div>
                        <div class="nos-kpi-label">Matrikulasi ke Siswa Aktif</div>
                    </div>
                </div>
            </div>

            <!-- Filter Card -->
            <div class="card mb-3">
                <div class="card-body p-3">
                    <form method="get" action="<?= base_url('ppdb/kelola') ?>" class="form-row align-items-center">
                        <div class="col-12 col-md-3 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Gelombang</label>
                            <select name="gelombang_id" class="form-control form-control-sm">
                                <option value="">-- Semua Gelombang --</option>
                                <?php foreach ($gelombang as $g): ?>
                                    <option value="<?= (int)$g->id ?>" <?= (int)$filters['gelombang_id'] === (int)$g->id ? 'selected' : '' ?>>
                                        <?= html_escape($g->nama) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Jalur Pendaftaran</label>
                            <select name="jalur_id" class="form-control form-control-sm">
                                <option value="">-- Semua Jalur --</option>
                                <?php foreach ($jalur as $j): ?>
                                    <option value="<?= (int)$j->id ?>" <?= (int)$filters['jalur_id'] === (int)$j->id ? 'selected' : '' ?>>
                                        <?= html_escape($j->nama) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Status Pembayaran</label>
                            <select name="status_bayar" class="form-control form-control-sm">
                                <option value="">-- Semua Status --</option>
                                <option value="belum_bayar" <?= $filters['status_bayar'] === 'belum_bayar' ? 'selected' : '' ?>>Belum Bayar</option>
                                <option value="menunggu_verifikasi" <?= $filters['status_bayar'] === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                                <option value="lunas" <?= $filters['status_bayar'] === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-3 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Cari Nama / NISN / No. Peserta</label>
                            <input type="text" name="q" class="form-control form-control-sm" placeholder="Nama / NISN / Sekolah..." value="<?= html_escape($filters['q']) ?>">
                        </div>
                        <div class="col-12 col-md-2 mt-md-4">
                            <button type="submit" class="btn btn-sm btn-dark btn-block">
                                <i class="fas fa-filter mr-1"></i> Terapkan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Data Peserta PPDB -->
            <div class="card">
                <div class="card-header font-weight-bold d-flex align-items-center justify-content-between">
                    <span>Daftar Calon Peserta Didik Baru</span>
                    <span class="small text-muted">Menampilkan <?= count($peserta) ?> peserta</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                            <tr>
                                <th>No. Peserta &amp; Tanggal</th>
                                <th>Calon Siswa &amp; Asal Sekolah</th>
                                <th>Jalur &amp; Gelombang</th>
                                <th>Biaya Formulir</th>
                                <th>Hasil Seleksi</th>
                                <th class="text-right" style="width: 170px;">Aksi Panitia</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($peserta)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-5">Belum ada pendaftar yang cocok dengan filter yang dipilih.</td></tr>
                            <?php else: ?>
                                <?php foreach ($peserta as $p): ?>
                                    <tr>
                                        <td class="small align-top">
                                            <div class="font-weight-bold nos-tabular text-primary"><?= html_escape($p->no_peserta) ?></div>
                                            <div class="text-muted nos-tabular"><?= date('d M Y H:i', strtotime($p->created_at)) ?></div>
                                            <span class="badge badge-light border">PIN: <?= html_escape($p->auth_pin) ?></span>
                                        </td>
                                        <td class="align-top">
                                            <div class="font-weight-bold"><?= html_escape($p->nama_lengkap) ?> (<?= $p->jenis_kelamin ?>)</div>
                                            <small class="text-muted">
                                                NISN: <?= html_escape($p->nisn) ?> &bull; Asal: <?= html_escape($p->sekolah_asal ?: '-') ?>
                                                <br>HP: <?= html_escape($p->no_hp) ?> &bull; Ortu: <?= html_escape($p->nama_ibu ?: $p->nama_ayah ?: '-') ?>
                                            </small>
                                        </td>
                                        <td class="small align-top">
                                            <span class="badge badge-info mb-1"><?= html_escape($p->nama_jalur) ?></span>
                                            <div class="text-muted"><?= html_escape($p->nama_gelombang) ?></div>
                                            <span class="small text-muted"><i class="fas fa-paperclip mr-1"></i> <?= (int)$p->total_berkas ?> berkas</span>
                                        </td>
                                        <td class="align-top small">
                                            <div class="font-weight-bold nos-tabular">
                                                <?= (float)$p->biaya_daftar > 0 ? 'Rp ' . number_format($p->biaya_daftar, 0, ',', '.') : 'GRATIS' ?>
                                            </div>
                                            <?php if ($p->status_bayar === 'lunas' || $p->status_bayar === 'gratis'): ?>
                                                <span class="badge badge-success">Lunas</span>
                                            <?php elseif ($p->status_bayar === 'menunggu_verifikasi'): ?>
                                                <span class="badge badge-warning">Periksa Bukti</span>
                                                <?php if (!empty($p->bukti_bayar)): ?>
                                                    <a href="<?= base_url($p->bukti_bayar) ?>" target="_blank" class="d-block mt-1 text-primary">Lihat Bukti</a>
                                                    <button type="button" class="btn btn-xs btn-success mt-1 btn-verif-bayar" data-id="<?= (int)$p->id ?>" data-approve="1">
                                                        <i class="fas fa-check mr-1"></i> Sahkan
                                                    </button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Belum Bayar</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="align-top small">
                                            <?php if ($p->status_kelulusan === 'lulus'): ?>
                                                <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> LULUS</span>
                                            <?php elseif ($p->status_kelulusan === 'cadangan'): ?>
                                                <span class="badge badge-warning px-2 py-1">CADANGAN</span>
                                            <?php elseif ($p->status_kelulusan === 'tidak_lulus'): ?>
                                                <span class="badge badge-danger px-2 py-1">TIDAK LULUS</span>
                                            <?php else: ?>
                                                <span class="badge badge-secondary px-2 py-1">PROSES</span>
                                            <?php endif; ?>

                                            <?php if (!empty($p->id_siswa_migrasi)): ?>
                                                <div class="text-success font-weight-bold mt-1">
                                                    <i class="fas fa-user-check mr-1"></i> Siswa Aktif (<?= html_escape($p->kelas_diterima ?: 'Kelas') ?>)
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="align-top text-right no-print">
                                            <!-- Tombol Seleksi / Putusan -->
                                            <button type="button" class="btn btn-xs btn-outline-primary btn-modal-seleksi"
                                                    data-id="<?= (int)$p->id ?>"
                                                    data-nama="<?= html_escape($p->nama_lengkap) ?>"
                                                    data-status="<?= html_escape($p->status_kelulusan) ?>"
                                                    data-nilai="<?= html_escape($p->nilai_tes) ?>"
                                                    data-catatan="<?= html_escape($p->catatan_seleksi) ?>">
                                                <i class="fas fa-clipboard-check mr-1"></i> Seleksi
                                            </button>

                                            <!-- Tombol 1-Click Matrikulasi ke Master Siswa -->
                                            <?php if ($p->status_kelulusan === 'lulus' && empty($p->id_siswa_migrasi)): ?>
                                                <button type="button" class="btn btn-xs btn-success btn-modal-promosikan mt-1"
                                                        data-id="<?= (int)$p->id ?>"
                                                        data-nama="<?= html_escape($p->nama_lengkap) ?>">
                                                    <i class="fas fa-user-plus mr-1"></i> Promosikan
                                                </button>
                                            <?php endif; ?>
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

<!-- Modal Putusan Seleksi -->
<div class="modal fade" id="modalPutusanSeleksi" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formPutusanSeleksi">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <input type="hidden" name="peserta_id" id="selPesertaId" value="0">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="selModalTitle">Keputusan Seleksi Peserta</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold small">Status Kelulusan</label>
                        <select name="status_kelulusan" id="selStatusKelulusan" class="form-control" required>
                            <option value="proses">Dalam Proses Seleksi</option>
                            <option value="lulus">LULUS / DITERIMA</option>
                            <option value="cadangan">CADANGAN</option>
                            <option value="tidak_lulus">TIDAK DITERIMA</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nilai Tes Asesmen / CBT (Opsional)</label>
                        <input type="number" step="0.01" name="nilai_tes" id="selNilaiTes" class="form-control" placeholder="0 - 100">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Catatan Panitia Seleksi (Opsional)</label>
                        <textarea name="catatan_seleksi" id="selCatatan" class="form-control" rows="2" placeholder="Catatan minat bakat, wawancara, dsb..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSimpanSeleksi">Simpan Keputusan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal 1-Click Promosikan ke Master Siswa -->
<div class="modal fade" id="modalPromosikanSiswa" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formPromosikanSiswa">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <input type="hidden" name="peserta_id" id="promPesertaId" value="0">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Promosikan ke Siswa Aktif</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="fas fa-info-circle mr-1"></i>
                        Data calon siswa <strong><span id="promNamaSiswa"></span></strong> akan langsung disalin ke daftar siswa aktif (<code>master_siswa</code>) dan dibuatkan akun login portal siswa &amp; orang tua secara otomatis.
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold small">Pilih Kelas Masuk / Kelas Penempatan <span class="text-danger">*</span></label>
                        <select name="id_kelas" class="form-control" required>
                            <option value="">-- Pilih Kelas --</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?= (int)$c->id_kelas ?>"><?= html_escape($c->nama_kelas) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success font-weight-bold" id="btnDoPromote">
                        <i class="fas fa-user-plus mr-1"></i> Promosikan Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(function () {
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

    // Modal Seleksi
    $(document).on('click', '.btn-modal-seleksi', function () {
        var id = $(this).data('id');
        $('#selPesertaId').val(id);
        $('#selModalTitle').text('Keputusan Seleksi: ' + $(this).data('nama'));
        $('#selStatusKelulusan').val($(this).data('status') || 'proses');
        $('#selNilaiTes').val($(this).data('nilai') || '');
        $('#selCatatan').val($(this).data('catatan') || '');
        $('#modalPutusanSeleksi').modal('show');
    });

    $('#formPutusanSeleksi').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH });
        var $b = $('#btnSimpanSeleksi').prop('disabled', true).text('Menyimpan...');
        $.post(base_url + 'ppdb/putusan_seleksi', fd, function (res) {
            $b.prop('disabled', false).text('Simpan Keputusan');
            if (res && res.status) {
                $('#modalPutusanSeleksi').modal('hide');
                Swal.fire('Berhasil', res.message, 'success').then(function () { location.reload(); });
            } else {
                showDangerToast((res && res.message) || 'Gagal menyimpan.');
            }
        }, 'json');
    });

    // Verifikasi Bayar
    $(document).on('click', '.btn-verif-bayar', function () {
        var id = $(this).data('id');
        var p = csrfObj(); p.peserta_id = id; p.aksi = 'setuju';
        $.post(base_url + 'ppdb/verifikasi_bayar', p, function (res) {
            if (res && res.status) Swal.fire('Disahkan', res.message, 'success').then(function () { location.reload(); });
            else showDangerToast((res && res.message) || 'Gagal mengesahkan.');
        }, 'json');
    });

    // Modal Promosikan
    $(document).on('click', '.btn-modal-promosikan', function () {
        var id = $(this).data('id');
        var nama = $(this).data('nama');
        $('#promPesertaId').val(id);
        $('#promNamaSiswa').text(nama);
        $('#modalPromosikanSiswa').modal('show');
    });

    $('#formPromosikanSiswa').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH });
        var $b = $('#btnDoPromote').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Memproses...');
        $.post(base_url + 'ppdb/matrikulasi_siswa', fd, function (res) {
            $b.prop('disabled', false).html('<i class="fas fa-user-plus mr-1"></i> Promosikan Sekarang');
            if (res && res.status) {
                $('#modalPromosikanSiswa').modal('hide');
                Swal.fire('Siswa Berhasil Dipromosikan!', res.message, 'success').then(function () { location.reload(); });
            } else {
                showDangerToast((res && res.message) || 'Gagal mempromosikan.');
            }
        }, 'json');
    });
});
</script>