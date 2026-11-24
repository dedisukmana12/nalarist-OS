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
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Loket Kasir Pembayaran Siswa</h1>
                    <p class="text-muted small mb-0">Terima pembayaran lunas, cicilan, pembayaran sukarela/event, kelola kelebihan bayar (deposit), cetak kwitansi &amp; audit Void</p>
                </div>
                <a href="<?= base_url('keuangan/tagihan') ?>" class="btn btn-sm btn-outline-primary">
                    <i class="fas fa-file-invoice mr-1"></i> Kelola Tagihan Massal
                </a>
            </div>

            <!-- Student Picker Card -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="row align-items-end">
                        <div class="col-12 col-md-8 form-group mb-md-0">
                            <label class="font-weight-bold">Cari &amp; Pilih Siswa</label>
                            <select id="kasirSelectSiswa" class="form-control select2" style="width: 100%;">
                                <option value="">-- Ketik nama atau NIS siswa --</option>
                                <?php foreach ($students as $st): ?>
                                    <option value="<?= (int)$st->id_siswa ?>">
                                        <?= html_escape($st->nama) ?> &mdash; <?= html_escape($st->nama_kelas ?: 'Tanpa Kelas') ?> (NIS: <?= html_escape($st->nis) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 text-md-right">
                            <button type="button" class="btn btn-sm btn-success d-none" id="btnBayarSukarela">
                                <i class="fas fa-hand-holding-heart mr-1"></i> Catat Bayar Sukarela / Event
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Selected Student Card -->
            <div id="studentFinanceWrap" class="d-none">
                <div class="row mb-3">
                    <div class="col-12 col-md-8">
                        <div class="card mb-0">
                            <div class="card-body py-3 d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.5rem;">
                                <div>
                                    <div class="font-weight-bold" style="font-size: 1.05rem;" id="scNama">-</div>
                                    <div class="small text-muted" id="scMeta">-</div>
                                </div>
                                <div class="text-right">
                                    <div class="small text-muted">Saldo Kelebihan Bayar (Deposit)</div>
                                    <div class="font-weight-bold text-success nos-tabular" style="font-size: 1.15rem;" id="scDeposit">Rp 0</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <!-- Tagihan Siswa -->
                    <div class="col-12 col-lg-7 mb-3">
                        <div class="card">
                            <div class="card-header font-weight-bold">Daftar Tagihan Siswa</div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead>
                                        <tr>
                                            <th>Item &amp; Periode</th>
                                            <th class="text-right">Netto</th>
                                            <th class="text-right">Sisa</th>
                                            <th>Status</th>
                                            <th class="text-right">Aksi</th>
                                        </tr>
                                        </thead>
                                        <tbody id="scTagihanBody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Riwayat Transaksi Siswa -->
                    <div class="col-12 col-lg-5 mb-3">
                        <div class="card">
                            <div class="card-header font-weight-bold">Riwayat Pembayaran Siswa</div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0">
                                        <thead>
                                        <tr>
                                            <th>Kwitansi &amp; Item</th>
                                            <th class="text-right">Nominal</th>
                                            <th class="text-right">Aksi</th>
                                        </tr>
                                        </thead>
                                        <tbody id="scTxBody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Global Cashier Log -->
            <div class="card">
                <div class="card-header font-weight-bold">Transaksi Loket Terbaru (30 Terakhir)</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>No. Kwitansi</th>
                                <th>Siswa</th>
                                <th>Item / Metode</th>
                                <th class="text-right">Nominal Masuk</th>
                                <th>Status</th>
                                <th class="text-right">Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($recent_tx)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi pembayaran tercatat.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recent_tx as $tx): ?>
                                    <tr>
                                        <td class="small text-muted nos-tabular text-nowrap"><?= html_escape($tx->tanggal_bayar) ?></td>
                                        <td class="small font-weight-bold nos-tabular"><?= html_escape($tx->no_kwitansi) ?></td>
                                        <td class="font-weight-bold"><?= html_escape($tx->nama_siswa) ?></td>
                                        <td class="small">
                                            <?= html_escape($tx->nama_item) ?><?= !empty($tx->periode_label) ? ' (' . html_escape($tx->periode_label) . ')' : '' ?>
                                            <br><span class="text-muted"><?= html_escape($tx->nama_metode) ?></span>
                                        </td>
                                        <td class="text-right font-weight-bold nos-tabular">
                                            Rp <?= number_format((float)$tx->nominal_bayar, 0, ',', '.') ?>
                                            <?php if ((float)$tx->nominal_kelebihan > 0): ?>
                                                <div class="small text-info">+Rp <?= number_format((float)$tx->nominal_kelebihan, 0, ',', '.') ?> deposit</div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($tx->status === 'sah'): ?>
                                                <span class="badge badge-success">Sah</span>
                                            <?php elseif ($tx->status === 'void'): ?>
                                                <span class="badge badge-danger" title="<?= html_escape($tx->void_reason ?? '') ?>">VOID</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning"><?= html_escape($tx->status) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <a href="<?= base_url('keuangan/kwitansi/' . (int)$tx->id) ?>" target="_blank" class="btn btn-xs btn-default" title="Cetak Kwitansi">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <?php if ($tx->status === 'sah'): ?>
                                                <button type="button" class="btn btn-xs btn-default text-danger btn-void-tx" data-id="<?= (int)$tx->id ?>" data-kwt="<?= html_escape($tx->no_kwitansi) ?>" title="Batalkan (Void)">
                                                    <i class="fas fa-ban"></i>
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

<!-- Modal Bayar / Cicil Tagihan -->
<div class="modal fade" id="modalBayarTagihan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formBayarTagihan">
                <div class="modal-header">
                    <h5 class="modal-title" id="bayarModalTitle">Proses Pembayaran</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="id_siswa" id="paySiswaId">
                    <input type="hidden" name="tagihan_id" id="payTagihanId">
                    <input type="hidden" name="item_id" id="payItemId">

                    <div id="wrapPayItemSelect" class="form-group d-none">
                        <label>Pilih Item Sukarela / Event Bebas</label>
                        <select id="paySukarelaItem" class="form-control">
                            <?php foreach ($items as $it): ?>
                                <option value="<?= (int)$it->id ?>">[<?= html_escape($it->kode) ?>] <?= html_escape($it->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div id="paySisaInfo" class="alert alert-default-info py-2 small"></div>

                    <div class="form-group">
                        <label>Metode Pembayaran</label>
                        <select name="metode_id" class="form-control" required>
                            <?php foreach ($metodes as $m): ?>
                                <option value="<?= (int)$m->id ?>"><?= html_escape($m->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Nominal Pembayaran Diterima (Rp)</label>
                        <input type="number" name="nominal_bayar" id="payNominal" class="form-control" min="0" step="500" required>
                        <small class="text-muted">Boleh lebih kecil dari sisa (dicatat <strong>Cicil</strong>) atau lebih besar (kelebihan otomatis masuk <strong>Saldo Deposit</strong> siswa).</small>
                    </div>

                    <div class="form-group d-none" id="wrapPakaiDeposit">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="chkPakaiDeposit" name="pakai_deposit" value="1">
                            <label class="custom-control-label" for="chkPakaiDeposit" id="lblPakaiDeposit">Potong dari Saldo Deposit Siswa</label>
                        </div>
                    </div>

                    <div class="form-group mb-0">
                        <label>Catatan (opsional)</label>
                        <input type="text" name="catatan" class="form-control" placeholder="Mis. Cicilan ke-1, titip orang tua, dsb.">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitPay">Simpan &amp; Terbitkan Kwitansi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(function () {
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';
    var AUTO_DEP  = '<?= $config['auto_apply_deposit'] ?? '0' ?>' === '1';
    var activeSiswaId = 0;
    var activeDeposit = 0;

    if ($.fn.select2) {
        $('#kasirSelectSiswa').select2({ placeholder: 'Ketik nama atau NIS siswa...' });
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
    function rp(n) { return 'Rp ' + Math.round(parseFloat(n || 0)).toLocaleString('id-ID'); }
    function esc(s) { return $('<div/>').text(s || '').html(); }

    function loadStudentCard(id) {
        if (!id) {
            $('#studentFinanceWrap').addClass('d-none');
            $('#btnBayarSukarela').addClass('d-none');
            return;
        }
        activeSiswaId = parseInt(id, 10);
        $.getJSON(base_url + 'keuangan/student_card/' + activeSiswaId, function (res) {
            if (!res || !res.status) return;
            activeDeposit = parseFloat(res.deposit || 0);
            $('#scNama').text(res.siswa.nama);
            $('#scMeta').text((res.siswa.nama_kelas || 'Tanpa Kelas') + ' • NIS ' + (res.siswa.nis || '-'));
            $('#scDeposit').text(rp(activeDeposit));
            $('#studentFinanceWrap').removeClass('d-none');
            $('#btnBayarSukarela').removeClass('d-none');

            var tHtml = '';
            (res.tagihan || []).forEach(function (t) {
                var sisa = Math.max(0, parseFloat(t.nominal_netto) - parseFloat(t.total_terbayar));
                var bCls = t.status === 'lunas' ? 'badge-success' : (t.status === 'cicil' ? 'badge-warning' : (t.status === 'bebas' ? 'badge-info' : 'badge-danger'));
                var btn = (t.status === 'lunas' || t.status === 'bebas')
                    ? '<span class="text-muted small">-</span>'
                    : '<button type="button" class="btn btn-xs btn-primary btn-open-pay" data-tid="' + t.id + '" data-item="' + t.item_id + '" data-label="' + esc(t.nama_item + ' — ' + t.periode_label) + '" data-sisa="' + sisa + '">Bayar</button>';
                tHtml += '<tr>' +
                    '<td><div class="font-weight-bold">' + esc(t.nama_item) + '</div><small class="text-muted">' + esc(t.periode_label) + '</small></td>' +
                    '<td class="text-right nos-tabular">' + rp(t.nominal_netto) + '</td>' +
                    '<td class="text-right nos-tabular font-weight-bold ' + (sisa > 0 ? 'text-danger' : 'text-muted') + '">' + rp(sisa) + '</td>' +
                    '<td><span class="badge ' + bCls + '">' + esc(t.status) + '</span></td>' +
                    '<td class="text-right">' + btn + '</td>' +
                '</tr>';
            });
            $('#scTagihanBody').html(tHtml || '<tr><td colspan="5" class="text-center text-muted py-3 small">Belum ada tagihan untuk siswa ini.</td></tr>');

            var txHtml = '';
            (res.transactions || []).forEach(function (x) {
                var st = x.status === 'sah' ? '' : ' <span class="badge badge-danger">VOID</span>';
                txHtml += '<tr>' +
                    '<td class="small"><div class="font-weight-bold">' + esc(x.no_kwitansi) + st + '</div><div class="text-muted">' + esc(x.nama_item) + ' &bull; ' + esc(x.nama_metode) + '</div></td>' +
                    '<td class="text-right nos-tabular font-weight-bold">' + rp(x.nominal_bayar) + '</td>' +
                    '<td class="text-right text-nowrap">' +
                        '<a href="' + base_url + 'keuangan/kwitansi/' + x.id + '" target="_blank" class="btn btn-xs btn-default"><i class="fas fa-print"></i></a> ' +
                        (x.status === 'sah' ? '<button type="button" class="btn btn-xs btn-default text-danger btn-void-tx" data-id="' + x.id + '" data-kwt="' + esc(x.no_kwitansi) + '"><i class="fas fa-ban"></i></button>' : '') +
                    '</td>' +
                '</tr>';
            });
            $('#scTxBody').html(txHtml || '<tr><td colspan="3" class="text-center text-muted py-3 small">Belum ada riwayat transaksi.</td></tr>');
        });
    }

    $('#kasirSelectSiswa').on('change', function () {
        loadStudentCard($(this).val());
    });

    $(document).on('click', '.btn-open-pay', function () {
        var sisa = parseFloat($(this).data('sisa') || 0);
        $('#bayarModalTitle').text('Bayar Tagihan: ' + $(this).data('label'));
        $('#paySiswaId').val(activeSiswaId);
        $('#payTagihanId').val($(this).data('tid'));
        $('#payItemId').val($(this).data('item'));
        $('#wrapPayItemSelect').addClass('d-none');
        $('#paySisaInfo').removeClass('d-none').html('Sisa Tagihan: <strong>' + rp(sisa) + '</strong>');
        $('#payNominal').val(sisa);
        if (activeDeposit > 0) {
            $('#wrapPakaiDeposit').removeClass('d-none');
            $('#lblPakaiDeposit').text('Potong dari Saldo Deposit Siswa (tersedia ' + rp(activeDeposit) + ')');
            $('#chkPakaiDeposit').prop('checked', AUTO_DEP);
        } else {
            $('#wrapPakaiDeposit').addClass('d-none');
            $('#chkPakaiDeposit').prop('checked', false);
        }
        $('#modalBayarTagihan').modal('show');
    });

    $('#btnBayarSukarela').on('click', function () {
        $('#bayarModalTitle').text('Catat Pembayaran Sukarela / Event Bebas');
        $('#paySiswaId').val(activeSiswaId);
        $('#payTagihanId').val(0);
        $('#payItemId').val($('#paySukarelaItem').val());
        $('#wrapPayItemSelect').removeClass('d-none');
        $('#paySisaInfo').addClass('d-none');
        $('#wrapPakaiDeposit').addClass('d-none');
        $('#payNominal').val('');
        $('#modalBayarTagihan').modal('show');
    });

    $('#paySukarelaItem').on('change', function () {
        $('#payItemId').val($(this).val());
    });

    $('#formBayarTagihan').on('submit', function (e) {
        e.preventDefault();
        var $b = $('#btnSubmitPay').prop('disabled', true);
        $.post(base_url + 'keuangan/bayar', $(this).serialize(), function (res) {
            $b.prop('disabled', false);
            if (res && res.status) {
                $('#modalBayarTagihan').modal('hide');
                Swal.fire({
                    title: 'Pembayaran Tercatat',
                    text: res.message,
                    icon: 'success',
                    showCancelButton: true,
                    confirmButtonText: 'Cetak Kwitansi',
                    cancelButtonText: 'Tutup'
                }).then(function (r) {
                    if (r.value && res.transaksi_id) {
                        window.open(base_url + 'keuangan/kwitansi/' + res.transaksi_id, '_blank');
                    }
                    loadStudentCard(activeSiswaId);
                });
            } else {
                showDangerToast((res && res.message) || 'Gagal memproses pembayaran.');
            }
        }, 'json').fail(function () {
            $b.prop('disabled', false);
            showDangerToast('Terjadi kesalahan jaringan.');
        });
    });

    $(document).on('click', '.btn-void-tx', function () {
        var txId = $(this).data('id');
        var kwt  = $(this).data('kwt');
        Swal.fire({
            title: 'Batalkan (VOID) ' + kwt + '?',
            text: 'Transaksi tidak dihapus permanen, melainkan ditandai VOID dengan audit trail. Masukkan alasan:',
            input: 'text',
            inputPlaceholder: 'Alasan pembatalan (wajib)...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Void Transaksi',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var p = csrfObj();
                p.id = txId;
                p.reason = r.value;
                $.post(base_url + 'keuangan/void_transaksi', p, function (res) {
                    if (res && res.status) {
                        showSuccessToast(res.message);
                        if (activeSiswaId) loadStudentCard(activeSiswaId);
                        else location.reload();
                    } else {
                        showDangerToast((res && res.message) || 'Gagal melakukan void.');
                    }
                }, 'json');
            }
        });
    });
});
</script>
