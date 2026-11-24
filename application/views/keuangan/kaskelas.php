<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">
                        Kas Kelas <?= !empty($selected_kelas) ? '&mdash; ' . html_escape($selected_kelas->nama_kelas) : '' ?>
                    </h1>
                    <p class="text-muted small mb-0">Pembukuan kas kelas tersendiri &amp; terpisah total dari keuangan sekolah/SPP</p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.45rem;">
                    <?php if ($is_admin_or_bend && !empty($classes)): ?>
                        <form method="get" action="<?= base_url('kaskelas') ?>" class="form-inline">
                            <select name="id_kelas" class="form-control form-control-sm" onchange="this.form.submit()">
                                <?php foreach ($classes as $cl): ?>
                                    <option value="<?= (int)$cl->id_kelas ?>" <?= (int)$selected_kelas_id === (int)$cl->id_kelas ? 'selected' : '' ?>>
                                        Kelas <?= html_escape($cl->nama_kelas) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    <?php endif; ?>
                    <?php if ($kas_aktif && $selected_kelas_id > 0): ?>
                        <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalKasMutasi">
                            <i class="fas fa-plus mr-1"></i> Catat Pemasukan / Pengeluaran
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!$kas_aktif): ?>
                <div class="alert alert-default-warning">
                    <i class="fas fa-info-circle mr-1"></i>
                    Fitur <strong>Kas Kelas</strong> sedang dinonaktifkan oleh kebijakan sekolah (Admin dapat mengaktifkannya di <em>Keuangan Siswa &rarr; Master &amp; Kebijakan</em>).
                </div>
            <?php elseif ($selected_kelas_id <= 0): ?>
                <div class="card"><div class="card-body text-center text-muted py-5">Anda belum ditugaskan sebagai Wali Kelas pada semester aktif.</div></div>
            <?php else: ?>
                <!-- KPI Summary -->
                <div class="nos-kpi-grid mb-3">
                    <div class="nos-kpi-card">
                        <div class="nos-kpi-top"><span class="nos-kpi-icon tone-emerald"><?= nos_icon('trending-up', 19) ?></span></div>
                        <div>
                            <div class="nos-kpi-value">Rp <?= number_format($summary['total_masuk'], 0, ',', '.') ?></div>
                            <div class="nos-kpi-label">Total Kas Masuk</div>
                        </div>
                    </div>
                    <div class="nos-kpi-card">
                        <div class="nos-kpi-top"><span class="nos-kpi-icon tone-rose"><?= nos_icon('activity', 19) ?></span></div>
                        <div>
                            <div class="nos-kpi-value">Rp <?= number_format($summary['total_keluar'], 0, ',', '.') ?></div>
                            <div class="nos-kpi-label">Total Pengeluaran Kelas</div>
                        </div>
                    </div>
                    <div class="nos-kpi-card">
                        <div class="nos-kpi-top"><span class="nos-kpi-icon tone-blue"><?= nos_icon('briefcase', 19) ?></span></div>
                        <div>
                            <div class="nos-kpi-value">Rp <?= number_format($summary['saldo'], 0, ',', '.') ?></div>
                            <div class="nos-kpi-label">Saldo Kas Kelas Saat Ini</div>
                        </div>
                    </div>
                </div>

                <ul class="nav nav-pills mb-3" role="tablist">
                    <li class="nav-item"><a class="nav-link active" data-toggle="pill" href="#tabKasMutasi" role="tab">Buku Kas Kelas (<?= count($mutasi) ?>)</a></li>
                    <?php if ($is_admin_or_bend || $wali_lihat): ?>
                        <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#tabStatusTagihanKelas" role="tab">Status Keuangan Sekolah Kelas Ini (Read-Only)</a></li>
                    <?php endif; ?>
                    <?php if ($is_admin_or_bend && !empty($all_overview)): ?>
                        <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#tabRekapSemuaKelas" role="tab">Pantauan Saldo Semua Kelas</a></li>
                    <?php endif; ?>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabKasMutasi" role="tabpanel">
                        <div class="card">
                            <div class="card-header font-weight-bold">Riwayat Pemasukan &amp; Pengeluaran Kas Kelas</div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead>
                                        <tr>
                                            <th>Tanggal</th>
                                            <th>Jenis</th>
                                            <th>Keterangan / Siswa</th>
                                            <th class="text-right">Nominal</th>
                                            <th>Nota</th>
                                            <th class="text-right">Aksi</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php if (empty($mutasi)): ?>
                                            <tr><td colspan="6" class="text-center text-muted py-4">Belum ada mutasi kas kelas.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($mutasi as $m):
                                                $isOut = ($m->tipe === 'keluar');
                                                ?>
                                                <tr>
                                                    <td class="small text-muted nos-tabular text-nowrap"><?= html_escape($m->tanggal) ?></td>
                                                    <td>
                                                        <?php if ($m->tipe === 'masuk_iuran'): ?>
                                                            <span class="badge badge-success">Iuran Siswa</span>
                                                        <?php elseif ($m->tipe === 'masuk_lain'): ?>
                                                            <span class="badge badge-info">Pemasukan Lain</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-danger">Pengeluaran</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div class="font-weight-bold"><?= html_escape($m->keterangan) ?></div>
                                                        <?php if (!empty($m->nama_siswa)): ?>
                                                            <small class="text-muted">Siswa: <?= html_escape($m->nama_siswa) ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-right font-weight-bold nos-tabular <?= $isOut ? 'text-danger' : 'text-success' ?>">
                                                        <?= $isOut ? '-' : '+' ?>Rp <?= number_format((float)$m->nominal, 0, ',', '.') ?>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($m->bukti_file)): ?>
                                                            <a href="<?= base_url($m->bukti_file) ?>" target="_blank" class="btn btn-xs btn-default">Lihat Nota</a>
                                                        <?php else: ?>
                                                            <span class="text-muted small">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-right">
                                                        <button type="button" class="btn btn-xs btn-default text-danger btn-del-kas" data-id="<?= (int)$m->id ?>">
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

                    <?php if ($is_admin_or_bend || $wali_lihat): ?>
                        <div class="tab-pane fade" id="tabStatusTagihanKelas" role="tabpanel">
                            <div class="card">
                                <div class="card-header font-weight-bold">Status Pembayaran Keuangan Sekolah &mdash; Kelas <?= html_escape($selected_kelas->nama_kelas ?? '') ?> (Read-Only)</div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover mb-0">
                                            <thead>
                                            <tr>
                                                <th>Siswa</th>
                                                <th>Item &amp; Periode</th>
                                                <th class="text-right">Sisa Tagihan</th>
                                                <th>Status</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php if (empty($tagihan_kelas)): ?>
                                                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada data tagihan sekolah untuk kelas ini.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($tagihan_kelas as $tk):
                                                    $sisa = max(0, (float)$tk->nominal_netto - (float)$tk->total_terbayar);
                                                    $cls = $tk->status === 'lunas' ? 'badge-success' : ($tk->status === 'cicil' ? 'badge-warning' : 'badge-danger');
                                                    ?>
                                                    <tr>
                                                        <td class="font-weight-bold"><?= html_escape($tk->nama_siswa) ?></td>
                                                        <td><?= html_escape($tk->nama_item) ?> <small class="text-muted">(<?= html_escape($tk->periode_label) ?>)</small></td>
                                                        <td class="text-right nos-tabular font-weight-bold">Rp <?= number_format($sisa, 0, ',', '.') ?></td>
                                                        <td><span class="badge <?= $cls ?>"><?= html_escape($tk->status) ?></span></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($is_admin_or_bend && !empty($all_overview)): ?>
                        <div class="tab-pane fade" id="tabRekapSemuaKelas" role="tabpanel">
                            <div class="card">
                                <div class="card-header font-weight-bold">Transparansi Saldo Kas Seluruh Kelas</div>
                                <div class="card-body p-0">
                                    <div class="table-responsive">
                                        <table class="table table-sm mb-0">
                                            <thead>
                                            <tr>
                                                <th>Kelas</th>
                                                <th class="text-right">Total Masuk</th>
                                                <th class="text-right">Total Keluar</th>
                                                <th class="text-right">Saldo Kas</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            <?php foreach ($all_overview as $ov):
                                                $sld = (float)$ov->total_masuk - (float)$ov->total_keluar;
                                                ?>
                                                <tr>
                                                    <td class="font-weight-bold"><a href="<?= base_url('kaskelas?id_kelas=' . (int)$ov->id_kelas) ?>"><?= html_escape($ov->nama_kelas) ?></a></td>
                                                    <td class="text-right nos-tabular text-success">Rp <?= number_format((float)$ov->total_masuk, 0, ',', '.') ?></td>
                                                    <td class="text-right nos-tabular text-danger">Rp <?= number_format((float)$ov->total_keluar, 0, ',', '.') ?></td>
                                                    <td class="text-right nos-tabular font-weight-bold">Rp <?= number_format($sld, 0, ',', '.') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Modal Catat Mutasi Kas Kelas -->
<div class="modal fade" id="modalKasMutasi" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formKasMutasi" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title">Catat Mutasi Kas Kelas</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="id_kelas" value="<?= (int)$selected_kelas_id ?>">
                    <div class="form-group">
                        <label>Jenis Mutasi</label>
                        <select name="tipe" id="kasTipeSelect" class="form-control">
                            <option value="masuk_iuran">Pemasukan — Iuran Kas Siswa</option>
                            <option value="masuk_lain">Pemasukan Lainnya</option>
                            <option value="keluar">Pengeluaran Kelas (Beli Spidol, Jenguk Sakit, dll.)</option>
                        </select>
                    </div>
                    <div class="form-group" id="wrapKasSiswa">
                        <label>Siswa Pembayar</label>
                        <select name="id_siswa" class="form-control">
                            <option value="">-- Pilih Siswa (opsional) --</option>
                            <?php foreach ($students as $st): ?>
                                <option value="<?= (int)$st->id_siswa ?>"><?= html_escape($st->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label>Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-6 form-group">
                            <label>Nominal (Rp)</label>
                            <input type="number" name="nominal" class="form-control" min="500" step="500" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Contoh: Iuran Kas Pekan 3 / Beli 2 Spidol Papan Tulis" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>Upload Foto Nota / Struk (opsional, max 2MB)</label>
                        <input type="file" name="bukti_file" class="form-control-file" accept="image/png,image/jpeg,image/webp,application/pdf">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Mutasi</button>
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

    $('#kasTipeSelect').on('change', function () {
        $('#wrapKasSiswa').toggleClass('d-none', $(this).val() !== 'masuk_iuran');
    });

    $('#formKasMutasi').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.set(CSRF_NAME, csrfObj()[CSRF_NAME]);
        var $b = $(this).find('[type="submit"]').prop('disabled', true);
        $.ajax({
            url: base_url + 'kaskelas/store',
            type: 'POST',
            dataType: 'json',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                $b.prop('disabled', false);
                if (res && res.status) {
                    showSuccessToast(res.message);
                    setTimeout(function () { location.reload(); }, 600);
                } else {
                    showDangerToast((res && res.message) || 'Gagal menyimpan.');
                }
            },
            error: function () { $b.prop('disabled', false); showDangerToast('Kesalahan jaringan.'); }
        });
    });

    $(document).on('click', '.btn-del-kas', function () {
        var id = $(this).data('id');
        Swal.fire({ title: 'Hapus mutasi kas ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
            .then(function (r) {
                if (r.value) {
                    var p = csrfObj(); p.id = id;
                    $.post(base_url + 'kaskelas/delete', p, function (res) { if (res && res.status) location.reload(); }, 'json');
                }
            });
    });
});
</script>
