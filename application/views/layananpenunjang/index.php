<?php
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$fmtRp = function ($n) { return 'Rp ' . number_format((int)$n, 0, ',', '.'); };
?>
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-md-7">
                    <h1 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-briefcase-medical text-teal mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-md-5 text-md-right mt-2 mt-md-0">
                    <button class="btn btn-teal btn-sm shadow-sm mr-1" data-toggle="modal" data-target="#modalKunjungan">
                        <i class="fas fa-notes-medical mr-1"></i> Catat Kunjungan UKS
                    </button>
                    <button class="btn btn-outline-primary btn-sm shadow-sm" data-toggle="modal" data-target="#modalTopup">
                        <i class="fas fa-wallet mr-1"></i> Top-Up Saldo Kartu
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-heartbeat"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Rekam Medis Siswa</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['total_rekam'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-warning text-white"><i class="fas fa-first-aid"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Kunjungan UKS Hari Ini</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['kunj_today'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-cash-register"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Omset Kantin Hari Ini</span>
                            <span class="info-box-number"><?= $fmtRp($stats['omset_today'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-teal"><i class="fas fa-credit-card"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Total Deposit Kartu</span>
                            <span class="info-box-number"><?= $fmtRp($stats['total_saldo'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-teal card-outline card-tabs shadow-sm">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs">
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'uks' ? 'active' : '' ?>" href="<?= base_url('layananpenunjang?tab=uks') ?>">
                                <i class="fas fa-notes-medical mr-1"></i> 1. UKS &amp; Rekam Medis Siswa
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'kantin' ? 'active' : '' ?>" href="<?= base_url('layananpenunjang?tab=kantin') ?>">
                                <i class="fas fa-store mr-1"></i> 2. POS Kantin / Koperasi Cashless
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <?php if ($tab_aktif === 'uks'): ?>
                        <div class="row">
                            <div class="col-lg-7">
                                <h6 class="font-weight-bold mb-2">Log Kunjungan Ruang UKS</h6>
                                <div class="table-responsive">
                                    <table class="table table-hover table-sm border align-middle">
                                        <thead class="thead-light">
                                            <tr><th>Tanggal</th><th>Siswa</th><th>Keluhan &amp; Tindakan</th><th>Status</th><th></th></tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($kunjungan_list)): ?>
                                                <tr><td colspan="5" class="text-center text-muted py-3">Belum ada kunjungan UKS tercatat.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($kunjungan_list as $kj): ?>
                                                    <tr>
                                                        <td class="small"><?= html_escape($kj->tanggal) ?></td>
                                                        <td class="font-weight-bold small"><?= html_escape($kj->nama_siswa ?? '-') ?></td>
                                                        <td class="small"><strong><?= html_escape($kj->keluhan) ?></strong><div class="text-muted"><?= html_escape($kj->tindakan_obat ?: '-') ?></div></td>
                                                        <td><span class="badge badge-info"><?= html_escape(str_replace('_', ' ', $kj->status_pulang)) ?></span></td>
                                                        <td><button class="btn btn-xs btn-outline-danger" onclick="hapusKunj(<?= (int)$kj->id ?>)"><i class="fas fa-trash"></i></button></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="col-lg-5">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <h6 class="font-weight-bold mb-0">Profil Kesehatan &amp; Alergi</h6>
                                    <button class="btn btn-xs btn-outline-teal" data-toggle="modal" data-target="#modalRekam">+ Update Rekam Medis</button>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-sm border align-middle">
                                        <thead class="thead-light"><tr><th>Siswa</th><th>Gol. Darah / TB-BB</th><th>Alergi / Kronis</th></tr></thead>
                                        <tbody>
                                            <?php if (empty($rekam_list)): ?>
                                                <tr><td colspan="3" class="text-center text-muted py-3">Belum ada data rekam medis.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($rekam_list as $rm): ?>
                                                    <tr>
                                                        <td class="small font-weight-bold"><?= html_escape($rm->nama_siswa ?? '-') ?></td>
                                                        <td class="small"><?= html_escape($rm->golongan_darah) ?> / <?= $rm->tinggi_cm ? $rm->tinggi_cm . 'cm' : '-' ?> - <?= $rm->berat_kg ? $rm->berat_kg . 'kg' : '-' ?></td>
                                                        <td class="small text-danger"><?= html_escape(trim(($rm->riwayat_alergi ?: '') . ' ' . ($rm->penyakit_kronis ?: '')) ?: 'Normal') ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                    <?php else: ?>
                        <div class="row">
                            <div class="col-lg-5">
                                <div class="card border shadow-none mb-3">
                                    <div class="card-header bg-light font-weight-bold py-2">Kasir Cepat Kantin Cashless</div>
                                    <form id="formCheckout" class="card-body">
                                        <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                        <div class="form-group">
                                            <label class="small font-weight-bold">Pilih Siswa (Saldo Kartu Pelajar)</label>
                                            <select name="id_siswa" class="form-control form-control-sm" required>
                                                <?php foreach ($all_siswa as $sw): ?>
                                                    <option value="<?= (int)$sw->id_siswa ?>"><?= html_escape($sw->nama . ' — Saldo: ' . $fmtRp($sw->saldo)) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="form-row">
                                            <div class="form-group col-md-8">
                                                <label class="small font-weight-bold">Produk / Menu</label>
                                                <select name="id_produk" class="form-control form-control-sm" required>
                                                    <?php foreach ($produk_list as $pr): ?>
                                                        <option value="<?= (int)$pr->id ?>"><?= html_escape($pr->nama_produk . ' (' . $fmtRp($pr->harga) . ')') ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label class="small font-weight-bold">Qty</label>
                                                <input type="number" name="qty" min="1" value="1" class="form-control form-control-sm" required>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label class="small font-weight-bold">Metode Bayar</label>
                                            <select name="metode" class="form-control form-control-sm">
                                                <option value="saldo_deposit">Potong Saldo Kartu Pelajar (Cashless)</option>
                                                <option value="tunai">Tunai</option>
                                            </select>
                                        </div>
                                        <button type="submit" class="btn btn-teal btn-sm btn-block font-weight-bold">
                                            <i class="fas fa-check-circle mr-1"></i> Proses Transaksi Kantin
                                        </button>
                                    </form>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <h6 class="font-weight-bold mb-0">Katalog Produk Kantin</h6>
                                    <button class="btn btn-xs btn-outline-primary" data-toggle="modal" data-target="#modalProduk">+ Produk</button>
                                </div>
                                <table class="table table-sm border">
                                    <thead class="thead-light"><tr><th>Menu</th><th class="text-right">Harga</th><th class="text-center">Stok</th><th></th></tr></thead>
                                    <tbody>
                                        <?php foreach ($produk_list as $pr): ?>
                                            <tr>
                                                <td class="small"><?= html_escape($pr->nama_produk) ?></td>
                                                <td class="small text-right"><?= $fmtRp($pr->harga) ?></td>
                                                <td class="small text-center"><?= (int)$pr->stok ?></td>
                                                <td><button class="btn btn-xs btn-outline-danger" onclick="hapusProduk(<?= (int)$pr->id ?>)"><i class="fas fa-times"></i></button></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="col-lg-7">
                                <h6 class="font-weight-bold mb-2">Riwayat Transaksi Kantin Terbaru</h6>
                                <div class="table-responsive">
                                    <table class="table table-hover table-sm border align-middle">
                                        <thead class="thead-light"><tr><th>Kode &amp; Tanggal</th><th>Siswa</th><th>Item</th><th>Metode</th><th class="text-right">Total</th></tr></thead>
                                        <tbody>
                                            <?php if (empty($transaksi_list)): ?>
                                                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada transaksi kantin.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($transaksi_list as $tr): ?>
                                                    <tr>
                                                        <td class="small"><code><?= html_escape($tr->kode_trx) ?></code><br><?= html_escape($tr->tanggal) ?></td>
                                                        <td class="small font-weight-bold"><?= html_escape($tr->nama_siswa ?? '-') ?></td>
                                                        <td class="small"><?= html_escape($tr->ringkasan_item) ?></td>
                                                        <td><span class="badge badge-<?= $tr->metode === 'saldo_deposit' ? 'teal' : 'secondary' ?>"><?= $tr->metode === 'saldo_deposit' ? 'Cashless' : 'Tunai' ?></span></td>
                                                        <td class="text-right font-weight-bold"><?= $fmtRp($tr->total_belanja) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Kunjungan UKS -->
<div class="modal fade" id="modalKunjungan" tabindex="-1">
    <div class="modal-dialog">
        <form id="formKunjungan" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-teal text-white"><h5 class="modal-title font-weight-bold">Catat Kunjungan Ruang UKS</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Siswa</label>
                    <select name="id_siswa" class="form-control form-control-sm" required>
                        <?php foreach ($all_siswa as $sw): ?><option value="<?= (int)$sw->id_siswa ?>"><?= html_escape($sw->nama) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Keluhan</label><input type="text" name="keluhan" class="form-control form-control-sm" required placeholder="Pusing / Demam / Luka ringan"></div>
                <div class="form-group"><label class="small font-weight-bold">Tindakan &amp; Obat Diberikan</label><input type="text" name="tindakan_obat" class="form-control form-control-sm" placeholder="Kompres hangat, paracetamol 500mg"></div>
                <div class="form-group">
                    <label class="small font-weight-bold">Tindak Lanjut</label>
                    <select name="status_pulang" class="form-control form-control-sm">
                        <option value="kembali_kelas">Kembali ke Kelas</option>
                        <option value="istirahat_uks">Istirahat di UKS</option>
                        <option value="dijemput_ortu">Dijemput Orang Tua</option>
                        <option value="rujuk_faskes">Rujuk Puskesmas / RS</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-teal btn-sm">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Modal Rekam Medis -->
<div class="modal fade" id="modalRekam" tabindex="-1">
    <div class="modal-dialog">
        <form id="formRekam" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-info text-white"><h5 class="modal-title font-weight-bold">Update Rekam Medis Siswa</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Siswa</label>
                    <select name="id_siswa" class="form-control form-control-sm" required>
                        <?php foreach ($all_siswa as $sw): ?><option value="<?= (int)$sw->id_siswa ?>"><?= html_escape($sw->nama) ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Gol. Darah</label><input type="text" name="golongan_darah" class="form-control form-control-sm" placeholder="O / A / B / AB"></div>
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Tinggi (cm)</label><input type="number" step="0.1" name="tinggi_cm" class="form-control form-control-sm"></div>
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Berat (kg)</label><input type="number" step="0.1" name="berat_kg" class="form-control form-control-sm"></div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Riwayat Alergi</label><input type="text" name="riwayat_alergi" class="form-control form-control-sm" placeholder="Alergi obat / makanan tertentu"></div>
                <div class="form-group"><label class="small font-weight-bold">Penyakit Kronis / Khusus</label><input type="text" name="penyakit_kronis" class="form-control form-control-sm" placeholder="Asma / Maag / dll"></div>
                <div class="form-group"><label class="small font-weight-bold">Kontak Darurat Ortu</label><input type="text" name="kontak_darurat" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-info btn-sm">Simpan</button></div>
        </form>
    </div>
</div>

<!-- Modal Top-up Saldo -->
<div class="modal fade" id="modalTopup" tabindex="-1">
    <div class="modal-dialog">
        <form id="formTopup" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-primary text-white"><h5 class="modal-title font-weight-bold">Top-Up Saldo Kartu Pelajar</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Siswa</label>
                    <select name="id_siswa" class="form-control form-control-sm" required>
                        <?php foreach ($all_siswa as $sw): ?><option value="<?= (int)$sw->id_siswa ?>"><?= html_escape($sw->nama . ' (' . $fmtRp($sw->saldo) . ')') ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Nominal Top-Up (Rp)</label><input type="number" name="nominal" min="1000" value="50000" class="form-control form-control-sm" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary btn-sm">Proses Top-Up</button></div>
        </form>
    </div>
</div>

<!-- Modal Tambah Produk -->
<div class="modal fade" id="modalProduk" tabindex="-1">
    <div class="modal-dialog">
        <form id="formProduk" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-teal text-white"><h5 class="modal-title font-weight-bold">Tambah Produk Kantin / Koperasi</h5><button type="button" class="close text-white" data-dismiss="modal">&times;</button></div>
            <div class="modal-body">
                <div class="form-group"><label class="small font-weight-bold">Nama Produk</label><input type="text" name="nama_produk" class="form-control form-control-sm" required></div>
                <div class="form-row">
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Kategori</label><select name="kategori" class="form-control form-control-sm"><option value="makanan">Makanan</option><option value="minuman">Minuman</option><option value="atk_koperasi">ATK/Koperasi</option></select></div>
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Harga (Rp)</label><input type="number" name="harga" min="500" class="form-control form-control-sm" required></div>
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Stok Awal</label><input type="number" name="stok" value="50" class="form-control form-control-sm"></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-teal btn-sm">Simpan</button></div>
        </form>
    </div>
</div>

<script>
(function() {
    const csrfName = '<?= $csrfName ?>';
    let csrfHash = '<?= $csrfHash ?>';
    function postForm(url, el) {
        const fd = new FormData(el); fd.set(csrfName, csrfHash);
        fetch(url, { method: 'POST', body: fd }).then(r => r.json()).then(res => {
            if (res.csrf_hash) csrfHash = res.csrf_hash;
            alert(res.message || 'Selesai.');
            if (res.status) window.location.reload();
        });
    }
    const bind = (id, url) => { const el = document.getElementById(id); if (el) el.addEventListener('submit', e => { e.preventDefault(); postForm(url, el); }); };
    bind('formKunjungan', '<?= base_url("layananpenunjang/save_kunjungan") ?>');
    bind('formRekam', '<?= base_url("layananpenunjang/save_rekam_medis") ?>');
    bind('formTopup', '<?= base_url("layananpenunjang/topup_saldo") ?>');
    bind('formProduk', '<?= base_url("layananpenunjang/save_produk") ?>');
    bind('formCheckout', '<?= base_url("layananpenunjang/checkout_kantin") ?>');

    window.hapusKunj = id => { if (confirm('Hapus log kunjungan ini?')) { const fd = new FormData(); fd.append('id', id); fd.append(csrfName, csrfHash); fetch('<?= base_url("layananpenunjang/delete_kunjungan") ?>', { method: 'POST', body: fd }).then(() => window.location.reload()); } };
    window.hapusProduk = id => { if (confirm('Nonaktifkan produk ini?')) { const fd = new FormData(); fd.append('id', id); fd.append(csrfName, csrfHash); fetch('<?= base_url("layananpenunjang/delete_produk") ?>', { method: 'POST', body: fd }).then(() => window.location.reload()); } };
})();
</script>
