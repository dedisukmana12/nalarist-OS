<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<main class="nos-parent-body">
    <div class="container">
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
            <div>
                <h2 class="font-weight-bold mb-0" style="font-size: 1.2rem;">Keuangan &amp; Pembayaran</h2>
                <p class="text-muted small mb-0">
                    <?= !empty($active_child) ? html_escape($active_child->nama . ' • ' . ($active_child->nama_kelas ?: '-')) : 'Belum ada data anak' ?>
                </p>
            </div>
            <?php if (!empty($sukarela_items)): ?>
                <button type="button" class="btn btn-sm btn-outline-primary" id="btnOrtuSukarela">
                    <i class="fas fa-hand-holding-heart mr-1"></i> Bayar Partisipasi / Event
                </button>
            <?php endif; ?>
        </div>

        <!-- KPI Summary -->
        <div class="nos-kpi-grid mb-3">
            <div class="nos-kpi-card">
                <div class="nos-kpi-top"><span class="nos-kpi-icon tone-rose"><?= nos_icon('file-text', 19) ?></span></div>
                <div>
                    <div class="nos-kpi-value">Rp <?= number_format((float)$fin['total_tunggakan'], 0, ',', '.') ?></div>
                    <div class="nos-kpi-label">Total Sisa Tagihan (<?= (int)$fin['open_count'] ?> item)</div>
                </div>
            </div>
            <div class="nos-kpi-card">
                <div class="nos-kpi-top"><span class="nos-kpi-icon tone-emerald"><?= nos_icon('award', 19) ?></span></div>
                <div>
                    <div class="nos-kpi-value">Rp <?= number_format((float)$fin['saldo_deposit'], 0, ',', '.') ?></div>
                    <div class="nos-kpi-label">Saldo Kelebihan Bayar (Deposit)</div>
                </div>
            </div>
            <div class="nos-kpi-card">
                <div class="nos-kpi-top"><span class="nos-kpi-icon tone-blue"><?= nos_icon('check-square', 19) ?></span></div>
                <div>
                    <div class="nos-kpi-value"><?= (int)$fin['lunas_count'] ?></div>
                    <div class="nos-kpi-label">Tagihan Lunas / Bebas</div>
                </div>
            </div>
        </div>

        <ul class="nav nav-pills mb-3" role="tablist">
            <li class="nav-item"><a class="nav-link active" data-toggle="pill" href="#tabOrtuTagihan" role="tab">Tagihan (<?= count($fin['tagihan']) ?>)</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#tabOrtuCaraBayar" role="tab">QRIS &amp; Cara Bayar</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#tabOrtuRiwayat" role="tab">Riwayat &amp; Kwitansi (<?= count($transactions) ?>)</a></li>
            <?php if ($show_kas_kelas): ?>
                <li class="nav-item"><a class="nav-link" data-toggle="pill" href="#tabOrtuKasKelas" role="tab">Kas Kelas</a></li>
            <?php endif; ?>
        </ul>

        <div class="tab-content">
            <!-- TAB 1: Tagihan Anak -->
            <div class="tab-pane fade show active" id="tabOrtuTagihan" role="tabpanel">
                <div class="card">
                    <div class="card-header font-weight-bold">Daftar Tagihan Ananda</div>
                    <div class="card-body p-0">
                        <?php if (empty($fin['tagihan'])): ?>
                            <p class="text-muted text-center py-4 mb-0 small">Belum ada tagihan yang diterbitkan untuk ananda.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Item &amp; Periode</th>
                                        <th class="text-right">Tagihan</th>
                                        <th class="text-right">Sisa</th>
                                        <th>Status</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($fin['tagihan'] as $t):
                                        $sisa = max(0, (float)$t->nominal_netto - (float)$t->total_terbayar);
                                        $cls = $t->status === 'lunas' ? 'badge-success' : ($t->status === 'cicil' ? 'badge-warning' : ($t->status === 'bebas' ? 'badge-info' : 'badge-danger'));
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($t->nama_item) ?></div>
                                                <small class="text-muted"><?= html_escape($t->periode_label) ?><?= !empty($t->jatuh_tempo) ? ' • JT ' . html_escape($t->jatuh_tempo) : '' ?></small>
                                            </td>
                                            <td class="text-right nos-tabular">Rp <?= number_format((float)$t->nominal_netto, 0, ',', '.') ?></td>
                                            <td class="text-right nos-tabular font-weight-bold <?= $sisa > 0 ? 'text-danger' : 'text-muted' ?>">
                                                Rp <?= number_format($sisa, 0, ',', '.') ?>
                                            </td>
                                            <td><span class="badge <?= $cls ?>"><?= html_escape($t->status) ?></span></td>
                                            <td class="text-right">
                                                <?php if ($t->status !== 'lunas' && $t->status !== 'bebas'): ?>
                                                    <button type="button" class="btn btn-xs btn-primary btn-ortu-pay"
                                                            data-tid="<?= (int)$t->id ?>"
                                                            data-item="<?= (int)$t->item_id ?>"
                                                            data-label="<?= html_escape($t->nama_item . ' — ' . $t->periode_label) ?>"
                                                            data-sisa="<?= $sisa ?>">
                                                        <i class="fas fa-upload mr-1"></i> Kirim Bukti
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-success small"><i class="fas fa-check-circle"></i></span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TAB 2: QRIS, DANA & Rekening Sekolah -->
            <div class="tab-pane fade" id="tabOrtuCaraBayar" role="tabpanel">
                <div class="row">
                    <?php foreach ($metodes as $m): ?>
                        <div class="col-12 col-md-6 mb-3">
                            <div class="card h-100 mb-0">
                                <div class="card-body">
                                    <span class="badge badge-primary mb-1 text-uppercase"><?= html_escape($m->tipe) ?></span>
                                    <h5 class="font-weight-bold mb-1" style="font-size: 1rem;"><?= html_escape($m->nama) ?></h5>
                                    <?php if (!empty($m->nomor_tujuan)): ?>
                                        <div class="font-weight-bold text-primary nos-tabular mb-1" style="font-size: 1.05rem;"><?= html_escape($m->nomor_tujuan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($m->atas_nama)): ?>
                                        <div class="small text-muted mb-2">a.n. <?= html_escape($m->atas_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($m->qris_image)): ?>
                                        <div class="text-center p-2 mb-2" style="background: #fff; border: 1px solid var(--nos-border); border-radius: 10px;">
                                            <img src="<?= base_url($m->qris_image) ?>" alt="QRIS Sekolah" style="max-height: 220px; max-width: 100%; object-fit: contain;">
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($m->instruksi)): ?>
                                        <p class="small text-muted mb-0" style="line-height: 1.5;"><?= html_escape($m->instruksi) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- TAB 3: Riwayat Pembayaran & Kwitansi Digital -->
            <div class="tab-pane fade" id="tabOrtuRiwayat" role="tabpanel">
                <div class="card">
                    <div class="card-header font-weight-bold">Riwayat Transaksi &amp; Kwitansi Digital</div>
                    <div class="card-body p-0">
                        <?php if (empty($transactions)): ?>
                            <p class="text-muted text-center py-4 mb-0 small">Belum ada riwayat transaksi pembayaran.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Tanggal &amp; Ref</th>
                                        <th>Uraian &amp; Metode</th>
                                        <th class="text-right">Nominal</th>
                                        <th>Status</th>
                                        <th class="text-right">Kwitansi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($transactions as $tx): ?>
                                        <tr>
                                            <td class="small">
                                                <div class="font-weight-bold nos-tabular"><?= html_escape($tx->no_kwitansi) ?></div>
                                                <div class="text-muted nos-tabular"><?= html_escape($tx->tanggal_bayar) ?></div>
                                            </td>
                                            <td class="small">
                                                <div class="font-weight-bold"><?= html_escape($tx->nama_item) ?><?= !empty($tx->periode_label) ? ' (' . html_escape($tx->periode_label) . ')' : '' ?></div>
                                                <span class="text-muted"><?= html_escape($tx->nama_metode) ?></span>
                                                <?php if ($tx->status === 'ditolak' && !empty($tx->void_reason)): ?>
                                                    <div class="text-danger mt-1">Alasan tolak: <?= html_escape($tx->void_reason) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right font-weight-bold nos-tabular">Rp <?= number_format((float)$tx->nominal_bayar, 0, ',', '.') ?></td>
                                            <td>
                                                <?php if ($tx->status === 'sah'): ?>
                                                    <span class="badge badge-success">Sah / Lunas</span>
                                                <?php elseif ($tx->status === 'menunggu_verifikasi'): ?>
                                                    <span class="badge badge-warning">Menunggu Verifikasi</span>
                                                <?php elseif ($tx->status === 'ditolak'): ?>
                                                    <span class="badge badge-danger">Ditolak</span>
                                                <?php else: ?>
                                                    <span class="badge badge-secondary">VOID</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right">
                                                <?php if ($tx->status === 'sah'): ?>
                                                    <a href="<?= base_url('orangtua/keuangan_kwitansi/' . (int)$tx->id) ?>" target="_blank" class="btn btn-xs btn-default">
                                                        <i class="fas fa-print mr-1"></i> Kwitansi
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small">-</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- TAB 4: Transparansi Kas Kelas (if enabled by school policy) -->
            <?php if ($show_kas_kelas): ?>
                <div class="tab-pane fade" id="tabOrtuKasKelas" role="tabpanel">
                    <div class="alert alert-default-info py-2 small mb-3">
                        <i class="fas fa-info-circle mr-1"></i>
                        <strong>Kas Kelas</strong> adalah dana kas internal kelas <?= html_escape($active_child->nama_kelas) ?> yang dikelola terpisah oleh Wali Kelas dan bukan bagian dari SPP/keuangan sekolah.
                    </div>
                    <div class="nos-kpi-grid mb-3">
                        <div class="nos-kpi-card">
                            <div class="nos-kpi-top"><span class="nos-kpi-icon tone-emerald"><?= nos_icon('trending-up', 18) ?></span></div>
                            <div>
                                <div class="nos-kpi-value">Rp <?= number_format($kas_summary['total_masuk'], 0, ',', '.') ?></div>
                                <div class="nos-kpi-label">Total Kas Kelas Masuk</div>
                            </div>
                        </div>
                        <div class="nos-kpi-card">
                            <div class="nos-kpi-top"><span class="nos-kpi-icon tone-rose"><?= nos_icon('activity', 18) ?></span></div>
                            <div>
                                <div class="nos-kpi-value">Rp <?= number_format($kas_summary['total_keluar'], 0, ',', '.') ?></div>
                                <div class="nos-kpi-label">Total Pengeluaran Kelas</div>
                            </div>
                        </div>
                        <div class="nos-kpi-card">
                            <div class="nos-kpi-top"><span class="nos-kpi-icon tone-blue"><?= nos_icon('briefcase', 18) ?></span></div>
                            <div>
                                <div class="nos-kpi-value">Rp <?= number_format($kas_summary['saldo'], 0, ',', '.') ?></div>
                                <div class="nos-kpi-label">Saldo Kas Kelas</div>
                            </div>
                        </div>
                    </div>
                    <div class="card">
                        <div class="card-header font-weight-bold">Transparansi Mutasi Kas Kelas <?= html_escape($active_child->nama_kelas) ?></div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm mb-0">
                                    <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Keterangan</th>
                                        <th class="text-right">Nominal</th>
                                        <th>Nota</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($kas_mutasi)): ?>
                                        <tr><td colspan="4" class="text-center text-muted py-4 small">Belum ada catatan mutasi kas kelas.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($kas_mutasi as $km):
                                            $isOut = ($km->tipe === 'keluar');
                                            ?>
                                            <tr>
                                                <td class="small text-muted nos-tabular text-nowrap"><?= html_escape($km->tanggal) ?></td>
                                                <td class="small">
                                                    <span class="badge <?= $isOut ? 'badge-danger' : 'badge-success' ?> mr-1"><?= $isOut ? 'Keluar' : 'Masuk' ?></span>
                                                    <?= html_escape($km->keterangan) ?>
                                                </td>
                                                <td class="text-right font-weight-bold nos-tabular <?= $isOut ? 'text-danger' : 'text-success' ?>">
                                                    <?= $isOut ? '-' : '+' ?>Rp <?= number_format((float)$km->nominal, 0, ',', '.') ?>
                                                </td>
                                                <td>
                                                    <?php if (!empty($km->bukti_file)): ?>
                                                        <a href="<?= base_url($km->bukti_file) ?>" target="_blank" class="btn btn-xs btn-default">Nota</a>
                                                    <?php else: ?>
                                                        <span class="text-muted small">-</span>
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
            <?php endif; ?>
        </div>
    </div>
</main>

<!-- Modal Upload Bukti Pembayaran -->
<div class="modal fade" id="modalOrtuUploadBukti" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formOrtuBukti" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="ortuBuktiTitle">Kirim Bukti Pembayaran</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="tagihan_id" id="ortuTagihanId" value="0">
                    <input type="hidden" name="item_id" id="ortuItemId" value="0">

                    <div id="wrapOrtuSukarela" class="form-group d-none">
                        <label>Pilih Kegiatan / Partisipasi Sukarela</label>
                        <select id="selOrtuSukarela" class="form-control">
                            <?php foreach ($sukarela_items as $si): ?>
                                <option value="<?= (int)$si->id ?>"><?= html_escape($si->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Metode Pembayaran yang Digunakan</label>
                        <select name="metode_id" class="form-control" required>
                            <?php foreach ($metodes as $m): if ($m->tipe === 'tunai') continue; ?>
                                <option value="<?= (int)$m->id ?>"><?= html_escape($m->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nominal yang Ditransfer (Rp)</label>
                        <input type="number" name="nominal_bayar" id="ortuNominal" class="form-control" min="1000" step="500" required>
                        <small class="text-muted">Boleh dicicil sesuai kemampuan; jika lebih dari sisa tagihan, kelebihan otomatis tersimpan sebagai Saldo Deposit ananda.</small>
                    </div>
                    <div class="form-group">
                        <label>Upload Foto / Screenshot Bukti Bayar (PNG/JPG/PDF, max 3MB)</label>
                        <input type="file" name="bukti_file" class="form-control-file" accept="image/png,image/jpeg,image/webp,application/pdf" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>Catatan (opsional)</label>
                        <input type="text" name="catatan" class="form-control" placeholder="Mis. Transfer dari DANA atas nama Ibu...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnKirimBukti">Kirim ke Bendahara</button>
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

    $(document).on('click', '.btn-ortu-pay', function () {
        $('#ortuBuktiTitle').text('Kirim Bukti: ' + $(this).data('label'));
        $('#ortuTagihanId').val($(this).data('tid'));
        $('#ortuItemId').val($(this).data('item'));
        $('#wrapOrtuSukarela').addClass('d-none');
        $('#ortuNominal').val($(this).data('sisa'));
        $('#modalOrtuUploadBukti').modal('show');
    });

    $('#btnOrtuSukarela').on('click', function () {
        $('#ortuBuktiTitle').text('Partisipasi / Pembayaran Sukarela');
        $('#ortuTagihanId').val(0);
        $('#ortuItemId').val($('#selOrtuSukarela').val());
        $('#wrapOrtuSukarela').removeClass('d-none');
        $('#ortuNominal').val('');
        $('#modalOrtuUploadBukti').modal('show');
    });

    $('#selOrtuSukarela').on('change', function () {
        $('#ortuItemId').val($(this).val());
    });

    $('#formOrtuBukti').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.set(CSRF_NAME, getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH);
        var $b = $('#btnKirimBukti').prop('disabled', true).text('Mengunggah...');
        $.ajax({
            url: base_url + 'orangtua/keuangan_upload_bukti',
            type: 'POST',
            dataType: 'json',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                $b.prop('disabled', false).text('Kirim ke Bendahara');
                if (res && res.status) {
                    Swal.fire('Terkirim', res.message, 'success').then(function () { location.reload(); });
                } else {
                    showDangerToast((res && res.message) || 'Gagal mengunggah bukti.');
                }
            },
            error: function () {
                $b.prop('disabled', false).text('Kirim ke Bendahara');
                showDangerToast('Kesalahan jaringan.');
            }
        });
    });
});
</script>
