<?php
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$snpList = [
    '1. Standar Kompetensi Lulusan',
    '2. Standar Isi',
    '3. Standar Proses',
    '4. Standar Penilaian Pendidikan',
    '5. Standar Pendidik & Tenaga Kependidikan',
    '6. Standar Sarana & Prasarana',
    '7. Standar Pengelolaan',
    '8. Standar Pembiayaan',
];
$sumberList = ['BOS', 'BOP', 'Komite', 'Yayasan', 'Hibah', 'Lainnya'];
$fmtRp = function ($n) { return 'Rp ' . number_format((int)$n, 0, ',', '.'); };
?>
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-md-7">
                    <h1 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-landmark text-teal mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-md-5 text-md-right mt-2 mt-md-0">
                    <?php if (!empty($can_manage)): ?>
                        <button class="btn btn-teal btn-sm shadow-sm mr-1" data-toggle="modal" data-target="#modalRkas">
                            <i class="fas fa-plus-circle mr-1"></i> Pos RKAS
                        </button>
                        <button class="btn btn-outline-primary btn-sm shadow-sm mr-1" data-toggle="modal" data-target="#modalBku">
                            <i class="fas fa-exchange-alt mr-1"></i> Catat BKU
                        </button>
                    <?php endif; ?>
                    <a href="<?= base_url('keuanganinstitusi/cetak_bku?tahun=' . (int)$tahun_aktif) ?>" target="_blank" class="btn btn-outline-secondary btn-sm shadow-sm">
                        <i class="fas fa-print mr-1"></i> Cetak BKU
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- KPI -->
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-file-invoice-dollar"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Pagu RKAS (<?= (int)$tahun_aktif ?>)</span>
                            <span class="info-box-number"><?= $fmtRp($summary['total_pagu'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-arrow-down"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Penerimaan BOS/Lainnya</span>
                            <span class="info-box-number"><?= $fmtRp($summary['total_masuk'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-danger"><i class="fas fa-arrow-up"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Pengeluaran Disetujui</span>
                            <span class="info-box-number"><?= $fmtRp($summary['total_keluar'] ?? 0) ?> <small class="text-muted">(<?= $summary['serapan_persen'] ?? 0 ?>%)</small></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-teal"><i class="fas fa-wallet"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Saldo Kas Institusi</span>
                            <span class="info-box-number"><?= $fmtRp($summary['saldo_kas'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="card card-teal card-outline card-tabs shadow-sm">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs">
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'rkas' ? 'active' : '' ?>" href="<?= base_url('keuanganinstitusi?tab=rkas&tahun=' . (int)$tahun_aktif) ?>">
                                <i class="fas fa-chart-pie mr-1"></i> 1. RKAS / e-RKAM (8 SNP)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'bku' ? 'active' : '' ?>" href="<?= base_url('keuanganinstitusi?tab=bku&tahun=' . (int)$tahun_aktif) ?>">
                                <i class="fas fa-book mr-1"></i> 2. Buku Kas Umum (BKU)
                                <?php if (!empty($summary['pending_count'])): ?>
                                    <span class="badge badge-warning ml-1"><?= (int)$summary['pending_count'] ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'payroll' ? 'active' : '' ?>" href="<?= base_url('keuanganinstitusi?tab=payroll&bulan=' . urlencode($bulan_aktif)) ?>">
                                <i class="fas fa-money-check-alt mr-1"></i> 3. Payroll &amp; Honorarium GTK
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <?php if ($tab_aktif === 'rkas'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Standar SNP</th>
                                        <th>Kode / Uraian Kegiatan</th>
                                        <th>Sumber</th>
                                        <th class="text-right">Pagu Anggaran</th>
                                        <th class="text-right">Realisasi</th>
                                        <th class="text-center">Serapan</th>
                                        <?php if (!empty($can_manage)): ?><th class="text-center">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rkas_list)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pos anggaran RKAS untuk tahun <?= (int)$tahun_aktif ?>. Klik <strong>Pos RKAS</strong>.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($rkas_list as $r):
                                            $pct = (int)$r->pagu_anggaran > 0 ? round(((int)$r->realisasi / (int)$r->pagu_anggaran) * 100, 1) : 0;
                                        ?>
                                            <tr>
                                                <td class="small font-weight-bold"><?= html_escape($r->standar_snp) ?></td>
                                                <td>
                                                    <?php if (!empty($r->kode_rekening)): ?><code class="mr-1"><?= html_escape($r->kode_rekening) ?></code><?php endif; ?>
                                                    <?= html_escape($r->uraian_kegiatan) ?>
                                                </td>
                                                <td><span class="badge badge-info"><?= html_escape($r->sumber_dana) ?></span></td>
                                                <td class="text-right font-weight-bold"><?= $fmtRp($r->pagu_anggaran) ?></td>
                                                <td class="text-right text-danger"><?= $fmtRp($r->realisasi) ?></td>
                                                <td class="text-center" style="min-width:110px;">
                                                    <div class="progress progress-xs mb-1">
                                                        <div class="progress-bar bg-<?= $pct > 100 ? 'danger' : 'teal' ?>" style="width:<?= min(100, $pct) ?>%"></div>
                                                    </div>
                                                    <small><?= $pct ?>%</small>
                                                </td>
                                                <?php if (!empty($can_manage)): ?>
                                                    <td class="text-center">
                                                        <button class="btn btn-xs btn-outline-danger" onclick="hapusRkas(<?= (int)$r->id ?>)"><i class="fas fa-trash"></i></button>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($tab_aktif === 'bku'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Tanggal &amp; Bukti</th>
                                        <th>Jenis</th>
                                        <th>Sumber &amp; Pos RKAS</th>
                                        <th>Uraian Transaksi</th>
                                        <th class="text-right">Nominal</th>
                                        <th>Approval</th>
                                        <?php if (!empty($can_manage)): ?><th class="text-right">Aksi</th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($bku_list)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada transaksi Buku Kas Umum pada tahun <?= (int)$tahun_aktif ?>.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($bku_list as $b): ?>
                                            <tr>
                                                <td class="small"><strong><?= html_escape($b->tanggal) ?></strong><br><code><?= html_escape($b->nomor_bukti) ?></code></td>
                                                <td><span class="badge badge-<?= $b->jenis === 'masuk' ? 'success' : 'danger' ?>"><?= strtoupper($b->jenis) ?></span></td>
                                                <td class="small">
                                                    <span class="badge badge-info"><?= html_escape($b->sumber_dana) ?></span>
                                                    <div><?= html_escape($b->rkas_uraian ?: $b->kategori_beban) ?></div>
                                                </td>
                                                <td class="font-weight-bold"><?= html_escape($b->uraian) ?></td>
                                                <td class="text-right font-weight-bold text-<?= $b->jenis === 'masuk' ? 'success' : 'danger' ?>"><?= $fmtRp($b->nominal) ?></td>
                                                <td>
                                                    <?php $cls = $b->status_approval === 'disetujui' ? 'success' : ($b->status_approval === 'ditolak' ? 'danger' : 'warning'); ?>
                                                    <span class="badge badge-<?= $cls ?>"><?= ucfirst($b->status_approval) ?></span>
                                                </td>
                                                <?php if (!empty($can_manage)): ?>
                                                    <td class="text-right">
                                                        <?php if ($b->status_approval === 'menunggu'): ?>
                                                            <button class="btn btn-xs btn-success" onclick="approveBku(<?= (int)$b->id ?>, 'disetujui')">Setujui</button>
                                                            <button class="btn btn-xs btn-outline-warning" onclick="approveBku(<?= (int)$b->id ?>, 'ditolak')">Tolak</button>
                                                        <?php endif; ?>
                                                        <button class="btn btn-xs btn-outline-danger" onclick="hapusBku(<?= (int)$b->id ?>)"><i class="fas fa-trash"></i></button>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($tab_aktif === 'payroll'): ?>
                        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
                            <form method="get" action="<?= base_url('keuanganinstitusi') ?>" class="form-inline">
                                <input type="hidden" name="tab" value="payroll">
                                <label class="small font-weight-bold mr-2">Bulan Payroll:</label>
                                <input type="month" name="bulan" value="<?= html_escape($bulan_aktif) ?>" class="form-control form-control-sm mr-2">
                                <button type="submit" class="btn btn-sm btn-primary">Muat</button>
                            </form>
                            <?php if (!empty($can_manage)): ?>
                                <button class="btn btn-teal btn-sm" onclick="generatePayroll('<?= html_escape($bulan_aktif) ?>')">
                                    <i class="fas fa-magic mr-1"></i> Generate Draft Payroll GTK (<?= html_escape($bulan_aktif) ?>)
                                </button>
                            <?php endif; ?>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Nama GTK &amp; Jabatan</th>
                                        <th class="text-right">Gaji Pokok</th>
                                        <th class="text-right">Tunjangan</th>
                                        <th class="text-right">Honor Mengajar</th>
                                        <th class="text-right">Potongan</th>
                                        <th class="text-right">Total Bersih</th>
                                        <th>Status</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($payroll_list)): ?>
                                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada draft payroll untuk bulan <?= html_escape($bulan_aktif) ?>. Klik <strong>Generate Draft Payroll GTK</strong>.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($payroll_list as $p): ?>
                                            <tr>
                                                <td><strong><?= html_escape($p->nama_pegawai) ?></strong><div class="small text-muted"><?= html_escape($p->jabatan) ?></div></td>
                                                <td class="text-right"><?= $fmtRp($p->gaji_pokok) ?></td>
                                                <td class="text-right"><?= $fmtRp($p->tunjangan_jabatan) ?></td>
                                                <td class="text-right"><?= $fmtRp($p->honor_mengajar) ?></td>
                                                <td class="text-right text-danger"><?= $fmtRp($p->potongan) ?></td>
                                                <td class="text-right font-weight-bold text-teal"><?= $fmtRp($p->total_bersih) ?></td>
                                                <td><span class="badge badge-<?= $p->status_bayar === 'dibayar' ? 'success' : 'warning' ?>"><?= ucfirst($p->status_bayar) ?></span></td>
                                                <td class="text-right">
                                                    <?php if (!empty($can_manage) && $p->status_bayar !== 'dibayar'): ?>
                                                        <button class="btn btn-xs btn-outline-primary" onclick='editPayroll(<?= json_encode($p) ?>)'>Edit</button>
                                                        <button class="btn btn-xs btn-success" onclick="bayarPayroll(<?= (int)$p->id ?>)">Bayar</button>
                                                    <?php endif; ?>
                                                    <a href="<?= base_url('keuanganinstitusi/cetak_slip/' . (int)$p->id) ?>" target="_blank" class="btn btn-xs btn-outline-secondary" title="Cetak Slip"><i class="fas fa-print"></i></a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Pos RKAS -->
<div class="modal fade" id="modalRkas" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formRkas" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <input type="hidden" name="tahun_anggaran" value="<?= (int)$tahun_aktif ?>">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold">Tambah Pos Anggaran RKAS / e-RKAM</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Standar Nasional Pendidikan (SNP)</label>
                        <select name="standar_snp" class="form-control form-control-sm">
                            <?php foreach ($snpList as $s): ?><option value="<?= html_escape($s) ?>"><?= html_escape($s) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label class="small font-weight-bold">Sumber Dana</label>
                        <select name="sumber_dana" class="form-control form-control-sm">
                            <?php foreach ($sumberList as $sd): ?><option value="<?= $sd ?>"><?= $sd ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label class="small font-weight-bold">Kode Rekening</label>
                        <input type="text" name="kode_rekening" class="form-control form-control-sm" placeholder="5.1.02.01">
                    </div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Uraian Kegiatan / Belanja</label><input type="text" name="uraian_kegiatan" class="form-control form-control-sm" required placeholder="Contoh: Pengadaan Buku Perpustakaan & Perangkat Ajar"></div>
                <div class="form-group"><label class="small font-weight-bold">Pagu Anggaran (Rp)</label><input type="number" name="pagu_anggaran" min="0" class="form-control form-control-sm" required placeholder="15000000"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal btn-sm">Simpan RKAS</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Transaksi BKU -->
<div class="modal fade" id="modalBku" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formBku" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold">Catat Transaksi Buku Kas Umum (BKU)</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Tanggal</label><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Jenis Transaksi</label>
                        <select name="jenis" class="form-control form-control-sm">
                            <option value="keluar">Pengeluaran Operasional</option>
                            <option value="masuk">Penerimaan (BOS / BOP / Hibah / Komite)</option>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Sumber Dana</label>
                        <select name="sumber_dana" class="form-control form-control-sm">
                            <?php foreach ($sumberList as $sd): ?><option value="<?= $sd ?>"><?= $sd ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Kaitkan ke Pos RKAS (Opsional)</label>
                        <select name="id_rkas" class="form-control form-control-sm">
                            <option value="">-- Tidak dikaitkan --</option>
                            <?php foreach ($rkas_list as $r): ?>
                                <option value="<?= (int)$r->id ?>"><?= html_escape($r->sumber_dana . ' — ' . $r->uraian_kegiatan) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-6"><label class="small font-weight-bold">Nominal (Rp)</label><input type="number" name="nominal" min="1" class="form-control form-control-sm" required></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Uraian Transaksi</label><input type="text" name="uraian" class="form-control form-control-sm" required placeholder="Contoh: Pencairan Dana BOS Tahap 1 / Pembayaran Listrik & Internet"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan BKU</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Slip Payroll -->
<div class="modal fade" id="modalEditPayroll" tabindex="-1">
    <div class="modal-dialog">
        <form id="formEditPayroll" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <input type="hidden" name="id" id="payId">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold">Edit Komponen Gaji: <span id="payNama"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group"><label class="small font-weight-bold">Gaji Pokok (Rp)</label><input type="number" name="gaji_pokok" id="payGp" class="form-control form-control-sm"></div>
                <div class="form-group"><label class="small font-weight-bold">Tunjangan Jabatan (Rp)</label><input type="number" name="tunjangan_jabatan" id="payTj" class="form-control form-control-sm"></div>
                <div class="form-group"><label class="small font-weight-bold">Honor Mengajar / Ekskul (Rp)</label><input type="number" name="honor_mengajar" id="payHm" class="form-control form-control-sm"></div>
                <div class="form-group"><label class="small font-weight-bold">Potongan (Rp)</label><input type="number" name="potongan" id="payPt" class="form-control form-control-sm"></div>
                <div class="form-group"><label class="small font-weight-bold">Catatan</label><input type="text" name="catatan" id="payCat" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal btn-sm">Simpan Nominal</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const csrfName = '<?= $csrfName ?>';
    let csrfHash = '<?= $csrfHash ?>';

    function postForm(url, formEl) {
        const fd = new FormData(formEl);
        fd.set(csrfName, csrfHash);
        fetch(url, { method: 'POST', body: fd }).then(r => r.json()).then(res => {
            if (res.csrf_hash) csrfHash = res.csrf_hash;
            alert(res.message || 'Selesai.');
            if (res.status) window.location.reload();
        });
    }
    function postData(url, obj) {
        const fd = new FormData();
        Object.keys(obj).forEach(k => fd.append(k, obj[k]));
        fd.append(csrfName, csrfHash);
        fetch(url, { method: 'POST', body: fd }).then(r => r.json()).then(res => {
            if (res.csrf_hash) csrfHash = res.csrf_hash;
            alert(res.message || 'Selesai.');
            if (res.status) window.location.reload();
        });
    }

    const bind = (id, url) => { const el = document.getElementById(id); if (el) el.addEventListener('submit', e => { e.preventDefault(); postForm(url, el); }); };
    bind('formRkas', '<?= base_url("keuanganinstitusi/save_rkas") ?>');
    bind('formBku', '<?= base_url("keuanganinstitusi/save_bku") ?>');
    bind('formEditPayroll', '<?= base_url("keuanganinstitusi/save_payroll_item") ?>');

    window.hapusRkas = id => { if (confirm('Hapus pos RKAS ini?')) postData('<?= base_url("keuanganinstitusi/delete_rkas") ?>', { id }); };
    window.approveBku = (id, status) => postData('<?= base_url("keuanganinstitusi/approve_bku") ?>', { id, status });
    window.hapusBku = id => { if (confirm('Hapus transaksi BKU ini?')) postData('<?= base_url("keuanganinstitusi/delete_bku") ?>', { id }); };
    window.generatePayroll = bulan => postData('<?= base_url("keuanganinstitusi/generate_payroll") ?>', { bulan });
    window.bayarPayroll = id => { if (confirm('Tandai slip gaji ini DIBAYAR dan catat otomatis ke BKU Pengeluaran?')) postData('<?= base_url("keuanganinstitusi/bayar_payroll") ?>', { id }); };
    window.editPayroll = p => {
        document.getElementById('payId').value = p.id;
        document.getElementById('payNama').innerText = p.nama_pegawai;
        document.getElementById('payGp').value = p.gaji_pokok;
        document.getElementById('payTj').value = p.tunjangan_jabatan;
        document.getElementById('payHm').value = p.honor_mengajar;
        document.getElementById('payPt').value = p.potongan;
        document.getElementById('payCat').value = p.catatan || '';
        $('#modalEditPayroll').modal('show');
    };
})();
</script>
