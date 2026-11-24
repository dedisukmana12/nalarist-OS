<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$statusMap = [
    'belum_bayar' => ['label' => 'Belum Bayar', 'cls' => 'badge-danger'],
    'cicil'       => ['label' => 'Dicicil',     'cls' => 'badge-warning'],
    'lunas'       => ['label' => 'Lunas',       'cls' => 'badge-success'],
    'bebas'       => ['label' => 'Bebas Biaya', 'cls' => 'badge-info'],
];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Tagihan Siswa &amp; Generator Massal</h1>
                    <p class="text-muted small mb-0">Generate tagihan wajib per periode (bulanan/mingguan/tahunan/event bertarget) dengan potongan beasiswa &amp; tarif kelas otomatis</p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.4rem;">
                    <a href="<?= base_url('keuangan/kasir') ?>" class="btn btn-sm btn-outline-primary">
                        <i class="fas fa-cash-register mr-1"></i> Buka Loket Kasir
                    </a>
                    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalGenTagihan">
                        <i class="fas fa-bolt mr-1"></i> Generate Tagihan Massal
                    </button>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="card mb-3">
                <div class="card-body py-2">
                    <form method="get" action="<?= base_url('keuangan/tagihan') ?>" class="form-row align-items-end">
                        <div class="col-6 col-md-3 form-group mb-1">
                            <label class="small mb-1">Kelas</label>
                            <select name="id_kelas" class="form-control form-control-sm">
                                <option value="">Semua Kelas</option>
                                <?php foreach ($classes as $cl): ?>
                                    <option value="<?= (int)$cl->id_kelas ?>" <?= (int)$filters['id_kelas'] === (int)$cl->id_kelas ? 'selected' : '' ?>>
                                        <?= html_escape($cl->nama_kelas) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 form-group mb-1">
                            <label class="small mb-1">Item Pembayaran</label>
                            <select name="item_id" class="form-control form-control-sm">
                                <option value="">Semua Item</option>
                                <?php foreach ($items as $it): if ($it->sifat_tagihan === 'sukarela') continue; ?>
                                    <option value="<?= (int)$it->id ?>" <?= (int)$filters['item_id'] === (int)$it->id ? 'selected' : '' ?>>
                                        <?= html_escape($it->nama) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 form-group mb-1">
                            <label class="small mb-1">Status</label>
                            <select name="status" class="form-control form-control-sm">
                                <option value="">Semua Status</option>
                                <?php foreach ($statusMap as $k => $m): ?>
                                    <option value="<?= $k ?>" <?= $filters['status'] === $k ? 'selected' : '' ?>><?= $m['label'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 form-group mb-1">
                            <button type="submit" class="btn btn-sm btn-primary btn-block">Terapkan Filter</button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tagihan Table -->
            <div class="card">
                <div class="card-header font-weight-bold">Daftar Tagihan Siswa (<?= count($tagihan) ?>)</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                            <tr>
                                <th>Siswa</th>
                                <th>Item &amp; Periode</th>
                                <th class="text-right">Tagihan Netto</th>
                                <th class="text-right">Terbayar</th>
                                <th class="text-right">Sisa</th>
                                <th>Jatuh Tempo</th>
                                <th>Status</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($tagihan)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada tagihan. Klik <strong>Generate Tagihan Massal</strong> di atas.</td></tr>
                            <?php else: ?>
                                <?php foreach ($tagihan as $t):
                                    $sisa = max(0, (float)$t->nominal_netto - (float)$t->total_terbayar);
                                    $sm = $statusMap[$t->status] ?? ['label' => $t->status, 'cls' => 'badge-secondary'];
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="font-weight-bold"><?= html_escape($t->nama_siswa) ?></div>
                                            <small class="text-muted"><?= html_escape($t->nama_kelas ?: '-') ?> &bull; <?= html_escape($t->nis) ?></small>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold"><?= html_escape($t->nama_item) ?></div>
                                            <small class="text-muted"><?= html_escape($t->periode_label) ?>
                                                <?php if ((float)$t->potongan > 0): ?>
                                                    &bull; <span class="text-success">Diskon Rp <?= number_format((float)$t->potongan, 0, ',', '.') ?></span>
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                        <td class="text-right nos-tabular">Rp <?= number_format((float)$t->nominal_netto, 0, ',', '.') ?></td>
                                        <td class="text-right nos-tabular text-success">Rp <?= number_format((float)$t->total_terbayar, 0, ',', '.') ?></td>
                                        <td class="text-right nos-tabular font-weight-bold <?= $sisa > 0 ? 'text-danger' : 'text-muted' ?>">
                                            Rp <?= number_format($sisa, 0, ',', '.') ?>
                                        </td>
                                        <td class="small text-muted nos-tabular"><?= html_escape($t->jatuh_tempo ?: '-') ?></td>
                                        <td><span class="badge <?= $sm['cls'] ?>"><?= $sm['label'] ?></span></td>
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

<!-- Modal Generate Tagihan Massal -->
<div class="modal fade" id="modalGenTagihan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formGenTagihan">
                <div class="modal-header">
                    <h5 class="modal-title">Generate Tagihan Massal</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <div class="alert alert-default-info py-2 small">
                        Hanya item bersifat <strong>Wajib / Bertarget</strong> yang dapat di-generate menjadi tagihan. Tarif khusus kelas dan keringanan beasiswa diterapkan otomatis.
                    </div>
                    <div class="form-group">
                        <label>Pilih Item Pembayaran (Wajib)</label>
                        <select name="item_id" class="form-control" required>
                            <option value="">-- Pilih Item --</option>
                            <?php foreach ($items as $it): if ($it->sifat_tagihan === 'sukarela') continue; ?>
                                <option value="<?= (int)$it->id ?>">
                                    [<?= html_escape($it->kode) ?>] <?= html_escape($it->nama) ?> &mdash; Rp <?= number_format((float)$it->nominal_default, 0, ',', '.') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Target Kelas</label>
                        <select name="id_kelas" class="form-control">
                            <option value="">Semua Kelas Aktif</option>
                            <?php foreach ($classes as $cl): ?>
                                <option value="<?= (int)$cl->id_kelas ?>"><?= html_escape($cl->nama_kelas) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Label Periode / Event</label>
                        <input type="text" name="periode_label" class="form-control" placeholder="Contoh: November 2026 / Pekan 3 Nov / Perpisahan 2026" required>
                    </div>
                    <div class="form-group mb-0">
                        <label>Tanggal Jatuh Tempo (opsional)</label>
                        <input type="date" name="jatuh_tempo" class="form-control" value="<?= date('Y-m-10') ?>">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnGenNow">Generate Sekarang</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(function () {
    $('#formGenTagihan').on('submit', function (e) {
        e.preventDefault();
        var $b = $('#btnGenNow').prop('disabled', true).text('Memproses...');
        $.post(base_url + 'keuangan/generate_tagihan', $(this).serialize(), function (res) {
            $b.prop('disabled', false).text('Generate Sekarang');
            if (res && res.status) {
                Swal.fire('Berhasil', res.message, 'success').then(function () { location.reload(); });
            } else {
                showDangerToast((res && res.message) || 'Gagal generate tagihan.');
            }
        }, 'json').fail(function () {
            $b.prop('disabled', false).text('Generate Sekarang');
            showDangerToast('Terjadi kesalahan jaringan.');
        });
    });
});
</script>
