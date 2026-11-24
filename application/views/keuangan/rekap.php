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
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Rekapitulasi Keuangan &amp; Buku Kas</h1>
                    <p class="text-muted small mb-0">Laporan arus kas penerimaan, rincian pembayaran per metode &amp; saldo deposit siswa</p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('keuangan/export_csv?type=rekap&' . http_build_query($filters)) ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-file-csv mr-1"></i> Ekspor CSV
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                        <i class="fas fa-print mr-1"></i> Cetak Rekap
                    </button>
                </div>
            </div>

            <!-- KPI Ringkasan Penerimaan -->
            <div class="nos-kpi-grid mb-3">
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top"><span class="nos-kpi-icon tone-emerald"><?= nos_icon('trending-up', 19) ?></span></div>
                    <div>
                        <div class="nos-kpi-value text-success">Rp <?= number_format($buku_kas['grand_total'], 0, ',', '.') ?></div>
                        <div class="nos-kpi-label">Total Penerimaan Kas (<?= (int)$buku_kas['grand_tx'] ?> Kwitansi Sah)</div>
                    </div>
                </div>
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top"><span class="nos-kpi-icon tone-blue"><?= nos_icon('layers', 19) ?></span></div>
                    <div>
                        <div class="nos-kpi-value"><?= count($transactions) ?> Data</div>
                        <div class="nos-kpi-label">Rincian Transaksi Tampil</div>
                    </div>
                </div>
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top"><span class="nos-kpi-icon tone-amber"><?= nos_icon('award', 19) ?></span></div>
                    <div>
                        <div class="nos-kpi-value"><?= count($deposits) ?> Siswa</div>
                        <div class="nos-kpi-label">Memiliki Saldo Deposit Aktif</div>
                    </div>
                </div>
            </div>

            <!-- TAB Navigation: Buku Kas / Rincian Transaksi / Deposit Siswa -->
            <ul class="nav nav-pills mb-3 no-print" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="pill" href="#tabRekapTransaksi" role="tab">
                        <i class="fas fa-list-alt mr-1"></i> Rincian Transaksi (<?= count($transactions) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabBukuKas" role="tab">
                        <i class="fas fa-wallet mr-1"></i> Buku Kas per Metode Bayar
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabDepositSiswa" role="tab">
                        <i class="fas fa-piggy-bank mr-1"></i> Saldo Deposit Siswa (<?= count($deposits) ?>)
                    </a>
                </li>
            </ul>

            <!-- Filter Card -->
            <div class="card mb-3 no-print">
                <div class="card-body p-3">
                    <form method="get" action="<?= base_url('keuangan/rekap') ?>" class="form-row align-items-center">
                        <div class="col-12 col-md-2 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Dari Tanggal</label>
                            <input type="date" name="tgl_mulai" class="form-control form-control-sm" value="<?= html_escape($filters['tgl_mulai']) ?>">
                        </div>
                        <div class="col-12 col-md-2 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Sampai Tanggal</label>
                            <input type="date" name="tgl_akhir" class="form-control form-control-sm" value="<?= html_escape($filters['tgl_akhir']) ?>">
                        </div>
                        <div class="col-12 col-md-2 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Metode Bayar</label>
                            <select name="metode_id" class="form-control form-control-sm">
                                <option value="">-- Semua Metode --</option>
                                <?php foreach ($metodes as $m): ?>
                                    <option value="<?= (int)$m->id ?>" <?= (int)$filters['metode_id'] === (int)$m->id ? 'selected' : '' ?>>
                                        <?= html_escape($m->nama . ' (' . strtoupper($m->tipe) . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Pos Item</label>
                            <select name="item_id" class="form-control form-control-sm">
                                <option value="">-- Semua Item --</option>
                                <?php foreach ($items as $it): ?>
                                    <option value="<?= (int)$it->id ?>" <?= (int)$filters['item_id'] === (int)$it->id ? 'selected' : '' ?>>
                                        <?= html_escape($it->nama) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Cari No Kwitansi / Siswa</label>
                            <input type="text" name="q" class="form-control form-control-sm" placeholder="No Kwitansi / Nama..." value="<?= html_escape($filters['q']) ?>">
                        </div>
                        <div class="col-12 col-md-2 mt-md-4">
                            <button type="submit" class="btn btn-sm btn-dark btn-block">
                                <i class="fas fa-filter mr-1"></i> Terapkan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tab Content -->
            <div class="tab-content">
                <!-- TAB 1: Rincian Transaksi Sah -->
                <div class="tab-pane fade show active" id="tabRekapTransaksi" role="tabpanel">
                    <div class="card">
                        <div class="card-header font-weight-bold d-flex align-items-center justify-content-between">
                            <span>Daftar Kwitansi &amp; Transaksi Masuk Sah</span>
                            <span class="small text-muted nos-tabular">Periode: <?= html_escape($filters['tgl_mulai']) ?> s.d <?= html_escape($filters['tgl_akhir']) ?></span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Tanggal &amp; No Kwitansi</th>
                                        <th>Siswa &amp; Kelas</th>
                                        <th>Pos Pembayaran</th>
                                        <th>Metode</th>
                                        <th class="text-right">Nominal Masuk</th>
                                        <th class="text-right">Diterapkan</th>
                                        <th class="text-right">Kelebihan</th>
                                        <th class="text-right no-print">Kwitansi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($transactions)): ?>
                                        <tr><td colspan="8" class="text-center text-muted py-5">Tidak ada transaksi pembayaran pada filter ini.</td></tr>
                                    <?php else: ?>
                                        <?php 
                                        $totMasuk = 0; $totTerapan = 0; $totLebih = 0;
                                        foreach ($transactions as $tx): 
                                            $totMasuk += (float)$tx->nominal_bayar;
                                            $totTerapan += (float)$tx->nominal_diterapkan;
                                            $totLebih += (float)$tx->nominal_kelebihan;
                                        ?>
                                            <tr>
                                                <td class="small">
                                                    <div class="font-weight-bold nos-tabular"><?= html_escape($tx->no_kwitansi) ?></div>
                                                    <div class="text-muted nos-tabular"><?= html_escape($tx->tanggal_bayar) ?></div>
                                                </td>
                                                <td>
                                                    <div class="font-weight-bold"><?= html_escape($tx->nama_siswa) ?></div>
                                                    <small class="text-muted">NIS: <?= html_escape($tx->nis ?: '-') ?> &bull; Kelas <?= html_escape($tx->nama_kelas ?: '-') ?></small>
                                                </td>
                                                <td class="small">
                                                    <div class="font-weight-bold"><?= html_escape($tx->nama_item) ?></div>
                                                    <span class="text-muted"><?= html_escape($tx->periode_label ?: 'Partisipasi Sukarela') ?></span>
                                                </td>
                                                <td>
                                                    <span class="badge badge-primary text-uppercase"><?= html_escape($tx->nama_metode) ?></span>
                                                </td>
                                                <td class="text-right font-weight-bold nos-tabular text-success">
                                                    Rp <?= number_format((float)$tx->nominal_bayar, 0, ',', '.') ?>
                                                </td>
                                                <td class="text-right nos-tabular">
                                                    Rp <?= number_format((float)$tx->nominal_diterapkan, 0, ',', '.') ?>
                                                </td>
                                                <td class="text-right nos-tabular <?= (float)$tx->nominal_kelebihan > 0 ? 'text-primary font-weight-bold' : 'text-muted' ?>">
                                                    Rp <?= number_format((float)$tx->nominal_kelebihan, 0, ',', '.') ?>
                                                </td>
                                                <td class="text-right no-print">
                                                    <a href="<?= base_url('keuangan/kwitansi/' . $tx->id) ?>" target="_blank" class="btn btn-xs btn-outline-secondary">
                                                        <i class="fas fa-print mr-1"></i> Cetak
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr class="font-weight-bold bg-light" style="font-size: 0.95rem;">
                                            <td colspan="4" class="text-right">TOTAL PENERIMAAN:</td>
                                            <td class="text-right nos-tabular text-success">Rp <?= number_format($totMasuk, 0, ',', '.') ?></td>
                                            <td class="text-right nos-tabular">Rp <?= number_format($totTerapan, 0, ',', '.') ?></td>
                                            <td class="text-right nos-tabular text-primary">Rp <?= number_format($totLebih, 0, ',', '.') ?></td>
                                            <td class="no-print"></td>
                                        </tr>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: Buku Kas per Metode Pembayaran -->
                <div class="tab-pane fade" id="tabBukuKas" role="tabpanel">
                    <div class="card">
                        <div class="card-header font-weight-bold">Buku Kas &amp; Saldo Masuk Berdasarkan Metode Bayar</div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Metode Pembayaran</th>
                                        <th>Tipe Saluran</th>
                                        <th class="text-center">Jumlah Transaksi</th>
                                        <th class="text-right">Diterapkan ke Tagihan</th>
                                        <th class="text-right">Kelebihan (Deposit)</th>
                                        <th class="text-right">Total Kas Masuk</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($buku_kas['methods'] as $bm): ?>
                                        <tr>
                                            <td class="font-weight-bold"><?= html_escape($bm->nama_metode) ?></td>
                                            <td><span class="badge badge-secondary text-uppercase"><?= html_escape($bm->tipe_metode) ?></span></td>
                                            <td class="text-center nos-tabular"><?= (int)$bm->total_transaksi ?> kwitansi</td>
                                            <td class="text-right nos-tabular">Rp <?= number_format((float)$bm->total_diterapkan, 0, ',', '.') ?></td>
                                            <td class="text-right nos-tabular text-primary">Rp <?= number_format((float)$bm->total_kelebihan, 0, ',', '.') ?></td>
                                            <td class="text-right font-weight-bold nos-tabular text-success" style="font-size: 1rem;">
                                                Rp <?= number_format((float)$bm->total_masuk, 0, ',', '.') ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <tr class="font-weight-bold bg-light" style="font-size: 1.05rem;">
                                        <td colspan="2" class="text-right">GRAND TOTAL:</td>
                                        <td class="text-center nos-tabular"><?= (int)$buku_kas['grand_tx'] ?> kwitansi</td>
                                        <td colspan="2"></td>
                                        <td class="text-right nos-tabular text-success">Rp <?= number_format((float)$buku_kas['grand_total'], 0, ',', '.') ?></td>
                                    </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: Saldo Kelebihan Bayar / Deposit Siswa -->
                <div class="tab-pane fade" id="tabDepositSiswa" role="tabpanel">
                    <div class="card">
                        <div class="card-header font-weight-bold">Monitoring Saldo Deposit / Kelebihan Bayar Siswa</div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>NIS</th>
                                        <th>Nama Siswa</th>
                                        <th>Kelas</th>
                                        <th class="text-right">Saldo Deposit Aktif</th>
                                        <th>Update Terakhir</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($deposits)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-5">Saat ini tidak ada siswa yang memiliki saldo deposit aktif.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($deposits as $dp): ?>
                                            <tr>
                                                <td class="nos-tabular small"><?= html_escape($dp->nis ?: '-') ?></td>
                                                <td class="font-weight-bold"><?= html_escape($dp->nama_siswa) ?></td>
                                                <td><?= html_escape($dp->nama_kelas ?: '-') ?></td>
                                                <td class="text-right font-weight-bold nos-tabular text-primary" style="font-size: 1rem;">
                                                    Rp <?= number_format((float)$dp->saldo, 0, ',', '.') ?>
                                                </td>
                                                <td class="text-muted small nos-tabular"><?= html_escape($dp->updated_at) ?></td>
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