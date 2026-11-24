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
                    <div class="card-header font-weight-bold d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.5rem;">
                        <span>Daftar Tagihan Ananda</span>
                        <div class="d-flex align-items-center" style="gap: 0.5rem;">
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnSelectAllBills">
                                <i class="far fa-check-square mr-1"></i> Pilih Semua Belum Lunas
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btnUnselectAllBills">
                                Reset Pilihan
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($fin['tagihan'])): ?>
                            <p class="text-muted text-center py-4 mb-0 small">Belum ada tagihan yang diterbitkan untuk ananda.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0" id="tblOrtuTagihan">
                                    <thead>
                                    <tr>
                                        <th style="width: 38px;" class="text-center">
                                            <input type="checkbox" id="chkMasterTagihan" title="Pilih Semua">
                                        </th>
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
                                        $isOpen = ($t->status !== 'lunas' && $t->status !== 'bebas' && $sisa > 0);
                                        $cls = $t->status === 'lunas' ? 'badge-success' : ($t->status === 'cicil' ? 'badge-warning' : ($t->status === 'bebas' ? 'badge-info' : 'badge-danger'));
                                        ?>
                                        <tr class="<?= $isOpen ? 'row-open-bill' : '' ?>" data-tid="<?= (int)$t->id ?>">
                                            <td class="text-center align-middle">
                                                <?php if ($isOpen): ?>
                                                    <input type="checkbox" class="chk-bill-item"
                                                           value="<?= (int)$t->id ?>"
                                                           data-tid="<?= (int)$t->id ?>"
                                                           data-item="<?= (int)$t->item_id ?>"
                                                           data-label="<?= html_escape($t->nama_item . ' (' . $t->periode_label . ')') ?>"
                                                           data-sisa="<?= (float)$sisa ?>">
                                                <?php else: ?>
                                                    <i class="fas fa-check text-muted small" title="Lunas / Bebas"></i>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($t->nama_item) ?></div>
                                                <small class="text-muted"><?= html_escape($t->periode_label) ?><?= !empty($t->jatuh_tempo) ? ' • JT ' . html_escape($t->jatuh_tempo) : '' ?></small>
                                            </td>
                                            <td class="text-right nos-tabular">Rp <?= number_format((float)$t->nominal_netto, 0, ',', '.') ?></td>
                                            <td class="text-right nos-tabular font-weight-bold <?= $sisa > 0 ? 'text-danger' : 'text-muted' ?>">
                                                Rp <?= number_format($sisa, 0, ',', '.') ?>
                                            </td>
                                            <td><span class="badge <?= $cls ?>"><?= html_escape($t->status) ?></span></td>
                                            <td class="text-right align-middle">
                                                <?php if ($isOpen): ?>
                                                    <button type="button" class="btn btn-xs btn-primary btn-ortu-pay"
                                                            data-tid="<?= (int)$t->id ?>"
                                                            data-item="<?= (int)$t->item_id ?>"
                                                            data-label="<?= html_escape($t->nama_item . ' — ' . $t->periode_label) ?>"
                                                            data-sisa="<?= $sisa ?>">
                                                        <i class="fas fa-upload mr-1"></i> Bayar
                                                    </button>
                                                <?php else: ?>
                                                    <span class="text-success small"><i class="fas fa-check-circle mr-1"></i> Lunas</span>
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

                <!-- Sticky Bottom Bar untuk Multi-Item Selection & Live Total -->
                <div id="barSelectedBills" class="nos-selection-bar shadow-lg d-none" style="position: sticky; bottom: 1rem; z-index: 1020; margin-top: 1rem; background: linear-gradient(135deg, #0f4c3a 0%, #1e7e5d 100%); color: #fff; border-radius: 12px; padding: 0.85rem 1.25rem;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.75rem;">
                        <div class="d-flex align-items-center" style="gap: 0.75rem;">
                            <span class="badge badge-light text-dark font-weight-bold px-2 py-1" id="lblSelectedCount" style="font-size: 0.9rem;">0 item dipilih</span>
                            <div>
                                <small class="d-block" style="opacity: 0.85; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;">Total Yang Harus Dibayar</small>
                                <span class="font-weight-bold nos-tabular" id="lblSelectedTotal" style="font-size: 1.25rem;">Rp 0</span>
                            </div>
                        </div>
                        <div class="d-flex align-items-center" style="gap: 0.5rem;">
                            <button type="button" class="btn btn-sm btn-light font-weight-bold text-success shadow-sm" id="btnBayarTerpilih">
                                <i class="fas fa-file-upload mr-1"></i> Bayar Item Terpilih (1 Bukti)
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-light" id="btnBatalPilihan" title="Batalkan Pilihan">
                                &times;
                            </button>
                        </div>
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
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="formOrtuBukti" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="ortuBuktiTitle">Kirim Bukti Pembayaran</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <!-- Mode single bill / direct backward compat -->
                    <input type="hidden" name="tagihan_id" id="ortuTagihanId" value="0">
                    <input type="hidden" name="item_id" id="ortuItemId" value="0">

                    <!-- Ringkasan Item yang Akan Dibayar (Batch / Multi-item) -->
                    <div id="wrapSelectedSummary" class="card bg-light border-0 mb-3 d-none">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="font-weight-bold small text-uppercase" style="letter-spacing: 0.5px;">Rincian Item yang Dipilih:</span>
                                <span class="badge badge-success" id="badgeModalCount">0 Item</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered bg-white mb-2" style="font-size: 0.85rem;" id="tblModalItems">
                                    <thead class="thead-light">
                                    <tr>
                                        <th>Nama Item &amp; Periode</th>
                                        <th class="text-right" style="width: 140px;">Sisa Tagihan</th>
                                    </tr>
                                    </thead>
                                    <tbody id="tbodyModalItems">
                                    <!-- injected dynamically -->
                                    </tbody>
                                    <tfoot>
                                    <tr class="font-weight-bold bg-light">
                                        <td class="text-right">Total Tagihan Terpilih:</td>
                                        <td class="text-right text-danger nos-tabular" id="tdModalTotalTagihan">Rp 0</td>
                                    </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <div id="hiddenTagihanInputs"></div>
                            <small class="text-muted d-block"><i class="fas fa-info-circle mr-1"></i> Satu foto bukti transfer/QRIS ini akan dipakai oleh Bendahara untuk memverifikasi seluruh item di atas sekaligus.</small>
                        </div>
                    </div>

                    <div id="wrapOrtuSukarela" class="form-group d-none">
                        <label class="font-weight-bold">Pilih Kegiatan / Partisipasi Sukarela</label>
                        <select id="selOrtuSukarela" class="form-control">
                            <?php foreach ($sukarela_items as $si): ?>
                                <option value="<?= (int)$si->id ?>"><?= html_escape($si->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Metode Pembayaran yang Digunakan</label>
                            <select name="metode_id" class="form-control" required>
                                <?php foreach ($metodes as $m): if ($m->tipe === 'tunai') continue; ?>
                                    <option value="<?= (int)$m->id ?>"><?= html_escape($m->nama . ($m->nomor_tujuan ? ' (' . $m->nomor_tujuan . ')' : '')) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6 form-group">
                            <label class="font-weight-bold">Total Nominal yang Ditransfer (Rp)</label>
                            <input type="number" name="nominal_bayar" id="ortuNominal" class="form-control font-weight-bold nos-tabular" min="1000" step="500" required>
                            <small class="text-muted" id="helpNominal">Nominal sesuai total item yang dipilih atau jumlah transfer aktual.</small>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold">Upload Foto / Screenshot Bukti Bayar <span class="text-danger">*</span></label>
                        <div class="custom-file">
                            <input type="file" name="bukti_file" class="custom-file-input" id="buktiFileInput" accept="image/png,image/jpeg,image/webp,application/pdf" required>
                            <label class="custom-file-label" for="buktiFileInput" id="buktiFileLabel">Pilih file foto struk / transfer (PNG/JPG/PDF, max 3MB)...</label>
                        </div>
                        <small class="form-text text-muted">
                            <i class="fas fa-shield-alt text-success mr-1"></i>
                            Setelah diunggah, sistem akan otomatis mengirimkan tanda terima pesan dan notifikasi langsung kepada Bendahara untuk divalidasi.
                        </small>
                    </div>

                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Catatan Tambahan (opsional)</label>
                        <input type="text" name="catatan" class="form-control" placeholder="Mis. Transfer dari Bank BCA a.n Ibu Fatimah / gabungan SPP 2 bulan...">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnKirimBukti">
                        <i class="fas fa-paper-plane mr-1"></i> Kirim ke Bendahara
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

    function formatRupiah(num) {
        return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
    }

    // Custom file input label update
    $('#buktiFileInput').on('change', function () {
        var fileName = $(this).val().split('\\').pop();
        $('#buktiFileLabel').text(fileName || 'Pilih file foto struk / transfer...');
    });

    // Update bottom floating bar selection status
    function recalculateSelected() {
        var selected = [];
        var total = 0;
        $('.chk-bill-item:checked').each(function () {
            var sisa = parseFloat($(this).data('sisa')) || 0;
            var tid = $(this).data('tid');
            var label = $(this).data('label');
            selected.push({ tid: tid, sisa: sisa, label: label });
            total += sisa;
        });

        if (selected.length > 0) {
            $('#lblSelectedCount').text(selected.length + ' item dipilih');
            $('#lblSelectedTotal').text(formatRupiah(total));
            $('#barSelectedBills').removeClass('d-none');
        } else {
            $('#barSelectedBills').addClass('d-none');
            $('#chkMasterTagihan').prop('checked', false);
        }

        var totalCheckboxes = $('.chk-bill-item').length;
        if (totalCheckboxes > 0 && selected.length === totalCheckboxes) {
            $('#chkMasterTagihan').prop('checked', true);
        } else if (selected.length === 0) {
            $('#chkMasterTagihan').prop('checked', false);
        }
    }

    $(document).on('change', '.chk-bill-item', function () {
        recalculateSelected();
    });

    $('#chkMasterTagihan').on('change', function () {
        var isChecked = $(this).is(':checked');
        $('.chk-bill-item').prop('checked', isChecked);
        recalculateSelected();
    });

    $('#btnSelectAllBills').on('click', function () {
        $('.chk-bill-item').prop('checked', true);
        $('#chkMasterTagihan').prop('checked', true);
        recalculateSelected();
    });

    $('#btnUnselectAllBills, #btnBatalPilihan').on('click', function () {
        $('.chk-bill-item').prop('checked', false);
        $('#chkMasterTagihan').prop('checked', false);
        recalculateSelected();
    });

    // Modal populate helper
    function openModalForItems(items, title) {
        $('#formOrtuBukti')[0].reset();
        $('#buktiFileLabel').text('Pilih file foto struk / transfer (PNG/JPG/PDF, max 3MB)...');
        $('#ortuBuktiTitle').text(title || 'Kirim Bukti Pembayaran');
        $('#wrapOrtuSukarela').addClass('d-none');
        $('#hiddenTagihanInputs').empty();
        $('#tbodyModalItems').empty();

        if (items.length > 1) {
            var total = 0;
            items.forEach(function (it) {
                total += it.sisa;
                $('#hiddenTagihanInputs').append('<input type="hidden" name="tagihan_ids[]" value="' + it.tid + '">');
                $('#tbodyModalItems').append(
                    '<tr><td><div class="font-weight-bold">' + it.label + '</div></td>' +
                    '<td class="text-right nos-tabular font-weight-bold text-danger">' + formatRupiah(it.sisa) + '</td></tr>'
                );
            });
            $('#ortuTagihanId').val(0);
            $('#ortuItemId').val(0);
            $('#badgeModalCount').text(items.length + ' Item');
            $('#tdModalTotalTagihan').text(formatRupiah(total));
            $('#wrapSelectedSummary').removeClass('d-none');
            $('#ortuNominal').val(total);
            $('#helpNominal').text('Total akumulasi ' + items.length + ' tagihan yang dipilih. Anda dapat menyesuaikan jika transfer sebagian/lebih.');
        } else if (items.length === 1) {
            var it = items[0];
            $('#ortuTagihanId').val(it.tid);
            $('#ortuItemId').val(it.item_id || 0);
            $('#hiddenTagihanInputs').append('<input type="hidden" name="tagihan_ids[]" value="' + it.tid + '">');
            $('#tbodyModalItems').append(
                '<tr><td><div class="font-weight-bold">' + it.label + '</div></td>' +
                '<td class="text-right nos-tabular font-weight-bold text-danger">' + formatRupiah(it.sisa) + '</td></tr>'
            );
            $('#badgeModalCount').text('1 Item');
            $('#tdModalTotalTagihan').text(formatRupiah(it.sisa));
            $('#wrapSelectedSummary').removeClass('d-none');
            $('#ortuNominal').val(it.sisa);
            $('#helpNominal').text('Boleh dicicil sesuai kemampuan; kelebihan otomatis masuk Saldo Deposit.');
        } else {
            $('#wrapSelectedSummary').addClass('d-none');
        }

        $('#modalOrtuUploadBukti').modal('show');
    }

    // Click single item "Bayar"
    $(document).on('click', '.btn-ortu-pay', function () {
        var tid = $(this).data('tid');
        var itemId = $(this).data('item');
        var label = $(this).data('label');
        var sisa = parseFloat($(this).data('sisa')) || 0;

        openModalForItems([{ tid: tid, item_id: itemId, label: label, sisa: sisa }], 'Kirim Bukti: ' + label);
    });

    // Click bottom bar "Bayar Item Terpilih (1 Bukti)"
    $('#btnBayarTerpilih').on('click', function () {
        var items = [];
        $('.chk-bill-item:checked').each(function () {
            items.push({
                tid: $(this).data('tid'),
                item_id: $(this).data('item'),
                label: $(this).data('label'),
                sisa: parseFloat($(this).data('sisa')) || 0
            });
        });

        if (items.length === 0) {
            showWarningToast('Pilih minimal satu tagihan terlebih dahulu.');
            return;
        }

        openModalForItems(items, 'Pembayaran Gabungan (' + items.length + ' Tagihan)');
    });

    // Sukarela / Event
    $('#btnOrtuSukarela').on('click', function () {
        $('#formOrtuBukti')[0].reset();
        $('#buktiFileLabel').text('Pilih file foto struk / transfer (PNG/JPG/PDF, max 3MB)...');
        $('#ortuBuktiTitle').text('Partisipasi / Pembayaran Sukarela');
        $('#ortuTagihanId').val(0);
        $('#ortuItemId').val($('#selOrtuSukarela').val());
        $('#wrapSelectedSummary').addClass('d-none');
        $('#hiddenTagihanInputs').empty();
        $('#wrapOrtuSukarela').removeClass('d-none');
        $('#ortuNominal').val('');
        $('#helpNominal').text('Nominal partisipasi sukarela sesuai kesiapan orang tua.');
        $('#modalOrtuUploadBukti').modal('show');
    });

    $('#selOrtuSukarela').on('change', function () {
        $('#ortuItemId').val($(this).val());
    });

    // Submit form upload bukti
    $('#formOrtuBukti').on('submit', function (e) {
        e.preventDefault();
        var fd = new FormData(this);
        fd.set(CSRF_NAME, getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH);
        var $b = $('#btnKirimBukti').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengunggah...');
        $.ajax({
            url: base_url + 'orangtua/keuangan_upload_bukti',
            type: 'POST',
            dataType: 'json',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                $b.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Kirim ke Bendahara');
                if (res && res.status) {
                    Swal.fire({
                        title: 'Bukti Berhasil Dikirim!',
                        html: res.message + '<br><small class="text-muted">Pesan terima kasih telah dikirimkan ke pesan chat Anda.</small>',
                        icon: 'success'
                    }).then(function () { location.reload(); });
                } else {
                    showDangerToast((res && res.message) || 'Gagal mengunggah bukti.');
                }
            },
            error: function () {
                $b.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Kirim ke Bendahara');
                showDangerToast('Kesalahan jaringan.');
            }
        });
    });
});
</script>
