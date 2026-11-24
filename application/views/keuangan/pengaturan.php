<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();

$periodeLabels = [
    'mingguan'     => 'Mingguan',
    'bulanan'      => 'Bulanan',
    'tahunan'      => 'Tahunan',
    'sekali_bayar' => 'Sekali Bayar',
    'bebas'        => 'Bebas / Event',
];

$tipeMetodeLabels = [
    'tunai'    => 'Tunai (Cash)',
    'transfer' => 'Transfer Bank',
    'qris'     => 'QRIS',
    'ewallet'  => 'E-Wallet (DANA/OVO/GoPay)',
    'gateway'  => 'Payment Gateway',
];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Keuangan Siswa &mdash; Konfigurasi &amp; Master</h1>
                    <p class="text-muted small mb-0">Atur item pembayaran, tarif per kelas, metode bayar (Cash/QRIS/DANA/Transfer), keringanan &amp; kebijakan akses</p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.4rem;">
                    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalAddItem">
                        <i class="fas fa-plus mr-1"></i> Tambah Item Pembayaran
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#modalAddMetode">
                        <i class="fas fa-qrcode mr-1"></i> Tambah Metode Bayar
                    </button>
                </div>
            </div>

            <ul class="nav nav-pills mb-3" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="pill" href="#tabMasterItem" role="tab">
                        Item Pembayaran (<?= count($items) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabMetodeBayar" role="tab">
                        Metode Bayar (<?= count($metodes) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabKeringanan" role="tab">
                        Keringanan / Beasiswa (<?= count($keringanan) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabKebijakan" role="tab">
                        Kebijakan &amp; Akses
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- TAB 1: Master Item Pembayaran -->
                <div class="tab-pane fade show active" id="tabMasterItem" role="tabpanel">
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span class="font-weight-bold">Master Pos / Item Pembayaran Siswa (Dinamis)</span>
                            <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#modalAddItem">
                                <i class="fas fa-plus mr-1"></i> Tambah Item
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama Item Pembayaran</th>
                                        <th>Periode</th>
                                        <th>Sifat</th>
                                        <th class="text-right">Nominal Default</th>
                                        <th class="text-center">Cicil</th>
                                        <th class="text-center">Tarif/Kelas</th>
                                        <th class="text-right" style="width: 130px;">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($items)): ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">
                                                Belum ada item pembayaran. Klik <strong>Tambah Item Pembayaran</strong> (mis. SPP Bulanan, Uang Gedung, Infaq Jumat, Event Maulid/Perpisahan).
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($items as $it): ?>
                                            <tr>
                                                <td class="font-weight-bold nos-tabular"><?= html_escape($it->kode) ?></td>
                                                <td>
                                                    <div class="font-weight-bold"><?= html_escape($it->nama) ?></div>
                                                    <?php if (!empty($it->keterangan)): ?>
                                                        <small class="text-muted"><?= html_escape($it->keterangan) ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="badge badge-primary"><?= html_escape($periodeLabels[$it->jenis_periode] ?? $it->jenis_periode) ?></span></td>
                                                <td>
                                                    <?php if ($it->sifat_tagihan === 'sukarela'): ?>
                                                        <span class="badge badge-info" title="Tidak memunculkan tunggakan">Sukarela / Bebas</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-warning">Wajib / Bertarget</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-right font-weight-bold nos-tabular">
                                                    <?= (float)$it->nominal_default > 0 ? 'Rp ' . number_format((float)$it->nominal_default, 0, ',', '.') : '<span class="text-muted">Bebas</span>' ?>
                                                </td>
                                                <td class="text-center">
                                                    <?= (int)$it->boleh_cicil === 1 ? '<span class="badge badge-success">Ya</span>' : '<span class="badge badge-secondary">Tidak</span>' ?>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-xs btn-outline-primary btn-tarif-kelas"
                                                            data-id="<?= (int)$it->id ?>"
                                                            data-nama="<?= html_escape($it->nama) ?>"
                                                            data-default="<?= (float)$it->nominal_default ?>">
                                                        <i class="fas fa-sliders-h mr-1"></i>
                                                        <?= (int)$it->tarif_kelas_count > 0 ? (int)$it->tarif_kelas_count . ' kelas' : 'Atur' ?>
                                                    </button>
                                                </td>
                                                <td class="text-right text-nowrap">
                                                    <button type="button" class="btn btn-xs btn-default btn-edit-item"
                                                            data-id="<?= (int)$it->id ?>"
                                                            data-kode="<?= html_escape($it->kode) ?>"
                                                            data-nama="<?= html_escape($it->nama) ?>"
                                                            data-periode="<?= html_escape($it->jenis_periode) ?>"
                                                            data-sifat="<?= html_escape($it->sifat_tagihan) ?>"
                                                            data-nominal="<?= (float)$it->nominal_default ?>"
                                                            data-jt="<?= (int)$it->jatuh_tempo_hari ?>"
                                                            data-cicil="<?= (int)$it->boleh_cicil ?>"
                                                            data-ket="<?= html_escape($it->keterangan ?? '') ?>">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-default text-danger btn-del-item"
                                                            data-id="<?= (int)$it->id ?>"
                                                            data-nama="<?= html_escape($it->nama) ?>">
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

                <!-- TAB 2: Master Metode Pembayaran -->
                <div class="tab-pane fade" id="tabMetodeBayar" role="tabpanel">
                    <div class="row">
                        <?php foreach ($metodes as $m): ?>
                            <div class="col-12 col-md-6 col-lg-4 mb-3">
                                <div class="card h-100 mb-0">
                                    <div class="card-body d-flex flex-column">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <div>
                                                <span class="badge badge-primary mb-1"><?= html_escape($tipeMetodeLabels[$m->tipe] ?? $m->tipe) ?></span>
                                                <div class="font-weight-bold" style="font-size: 0.96rem;"><?= html_escape($m->nama) ?></div>
                                            </div>
                                            <span class="badge <?= (int)$m->aktif === 1 ? 'badge-success' : 'badge-danger' ?>">
                                                <?= (int)$m->aktif === 1 ? 'Aktif' : 'Nonaktif' ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($m->nomor_tujuan)): ?>
                                            <div class="small mb-1"><strong>Tujuan:</strong> <span class="nos-tabular"><?= html_escape($m->nomor_tujuan) ?></span></div>
                                        <?php endif; ?>
                                        <?php if (!empty($m->atas_nama)): ?>
                                            <div class="small text-muted mb-2">a.n. <?= html_escape($m->atas_nama) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($m->qris_image)): ?>
                                            <div class="mb-2 text-center p-2" style="background: #fff; border: 1px solid var(--nos-border); border-radius: 10px;">
                                                <img src="<?= base_url($m->qris_image) ?>" alt="QRIS" style="max-height: 150px; max-width: 100%; object-fit: contain;">
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($m->instruksi)): ?>
                                            <p class="small text-muted mb-3" style="line-height: 1.45;"><?= html_escape($m->instruksi) ?></p>
                                        <?php endif; ?>
                                        <div class="mt-auto d-flex justify-content-between align-items-center pt-2" style="border-top: 1px solid var(--nos-divider);">
                                            <small class="text-muted"><?= (int)$m->tampil_di_ortu === 1 ? 'Tampil di Portal Ortu' : 'Internal Kasir' ?></small>
                                            <button type="button" class="btn btn-xs btn-default btn-edit-metode"
                                                    data-id="<?= (int)$m->id ?>"
                                                    data-nama="<?= html_escape($m->nama) ?>"
                                                    data-tipe="<?= html_escape($m->tipe) ?>"
                                                    data-nomor="<?= html_escape($m->nomor_tujuan ?? '') ?>"
                                                    data-an="<?= html_escape($m->atas_nama ?? '') ?>"
                                                    data-instruksi="<?= html_escape($m->instruksi ?? '') ?>"
                                                    data-ortu="<?= (int)$m->tampil_di_ortu ?>"
                                                    data-aktif="<?= (int)$m->aktif ?>">
                                                <i class="fas fa-pen mr-1"></i> Ubah
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- TAB 3: Keringanan / Beasiswa -->
                <div class="tab-pane fade" id="tabKeringanan" role="tabpanel">
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <span class="font-weight-bold">Daftar Keringanan / Beasiswa Siswa</span>
                            <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#modalAddKeringanan">
                                <i class="fas fa-plus mr-1"></i> Tambah Keringanan
                            </button>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Siswa</th>
                                        <th>Berlaku Untuk Item</th>
                                        <th>Potongan</th>
                                        <th>Keterangan / Alasan</th>
                                        <th class="text-right" style="width: 80px;">Aksi</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($keringanan)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data keringanan / beasiswa siswa.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($keringanan as $kr): ?>
                                            <tr>
                                                <td class="font-weight-bold"><?= html_escape($kr->nama_siswa) ?> <small class="text-muted">(<?= html_escape($kr->nis) ?>)</small></td>
                                                <td><?= !empty($kr->nama_item) ? html_escape($kr->nama_item) : '<span class="badge badge-info">Semua Item Wajib</span>' ?></td>
                                                <td class="font-weight-bold text-success nos-tabular">
                                                    <?= $kr->tipe_potongan === 'persen'
                                                        ? rtrim(rtrim(number_format((float)$kr->nilai, 2, '.', ''), '0'), '.') . '%'
                                                        : 'Rp ' . number_format((float)$kr->nilai, 0, ',', '.') ?>
                                                </td>
                                                <td class="small"><?= html_escape($kr->alasan) ?></td>
                                                <td class="text-right">
                                                    <button type="button" class="btn btn-xs btn-default text-danger btn-del-keringanan" data-id="<?= (int)$kr->id ?>">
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

                <!-- TAB 4: Kebijakan & Akses (Toggles ON/OFF) -->
                <div class="tab-pane fade" id="tabKebijakan" role="tabpanel">
                    <div class="card">
                        <div class="card-header font-weight-bold">Kebijakan Akses &amp; Tata Kelola Keuangan Sekolah</div>
                        <div class="card-body">
                            <form id="formKeuConfig">
                                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">

                                <div class="form-group pb-3 mb-3" style="border-bottom: 1px solid var(--nos-divider);">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="cfgWaliLihat" name="walikelas_lihat_tagihan" value="1"
                                               <?= ($config['walikelas_lihat_tagihan'] ?? '0') === '1' ? 'checked' : '' ?>>
                                        <label class="custom-control-label font-weight-bold" for="cfgWaliLihat">
                                            Izinkan Wali Kelas melihat status keuangan siswa di kelas binaannya (Read-Only)
                                        </label>
                                    </div>
                                    <small class="text-muted d-block mt-1">Jika OFF, data tagihan sekolah tertutup total bagi Wali Kelas dan hanya dapat dilihat Admin &amp; Bendahara.</small>
                                </div>

                                <div class="form-group pb-3 mb-3" style="border-bottom: 1px solid var(--nos-divider);">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="cfgKasKelas" name="kas_kelas_aktif" value="1"
                                               <?= ($config['kas_kelas_aktif'] ?? '1') === '1' ? 'checked' : '' ?>>
                                        <label class="custom-control-label font-weight-bold" for="cfgKasKelas">
                                            Aktifkan Fitur Kas Kelas Tersendiri (Pembukuan Terpisah dari Kas Sekolah)
                                        </label>
                                    </div>
                                    <small class="text-muted d-block mt-1">Wali Kelas dapat mencatat iuran kas kelas dan pengeluaran kelas tanpa bercampur dengan kas SPP/Yayasan.</small>
                                </div>

                                <div class="form-group pb-3 mb-3" style="border-bottom: 1px solid var(--nos-divider);">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="cfgOrtuKas" name="ortu_lihat_kas_kelas" value="1"
                                               <?= ($config['ortu_lihat_kas_kelas'] ?? '1') === '1' ? 'checked' : '' ?>>
                                        <label class="custom-control-label font-weight-bold" for="cfgOrtuKas">
                                            Tampilkan Transparansi Saldo &amp; Pengeluaran Kas Kelas di Portal Orang Tua
                                        </label>
                                    </div>
                                    <small class="text-muted d-block mt-1">Meningkatkan transparansi agar orang tua dapat melihat status iuran dan penggunaan kas kelas anaknya.</small>
                                </div>

                                <div class="form-group pb-3 mb-3" style="border-bottom: 1px solid var(--nos-divider);">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="cfgAutoDep" name="auto_apply_deposit" value="1"
                                               <?= ($config['auto_apply_deposit'] ?? '0') === '1' ? 'checked' : '' ?>>
                                        <label class="custom-control-label font-weight-bold" for="cfgAutoDep">
                                            Otomatis tawarkan pemotongan Saldo Kelebihan Bayar (Deposit) pada tagihan berikutnya
                                        </label>
                                    </div>
                                </div>

                                <div class="form-group" style="max-width: 280px;">
                                    <label>Prefix Nomor Kwitansi</label>
                                    <input type="text" name="kwitansi_prefix" class="form-control" value="<?= html_escape($config['kwitansi_prefix'] ?? 'KWT-NOS') ?>" required>
                                </div>

                                <button type="submit" class="btn btn-primary">Simpan Kebijakan Keuangan</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Tambah Item Pembayaran -->
<div class="modal fade" id="modalAddItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formAddItem">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Item Pembayaran</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <div class="row">
                        <div class="col-4 form-group">
                            <label>Kode</label>
                            <input type="text" name="kode" class="form-control" placeholder="SPP / UGD / MAULID" required>
                        </div>
                        <div class="col-8 form-group">
                            <label>Nama Item Pembayaran</label>
                            <input type="text" name="nama" class="form-control" placeholder="Contoh: SPP Bulanan, Peringatan Maulid" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label>Jenis Periode</label>
                            <select name="jenis_periode" class="form-control">
                                <?php foreach ($periodeLabels as $k => $lbl): ?>
                                    <option value="<?= $k ?>"><?= $lbl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 form-group">
                            <label>Sifat Tagihan</label>
                            <select name="sifat_tagihan" class="form-control">
                                <option value="wajib">Wajib / Bertarget (Ada Tunggakan)</option>
                                <option value="sukarela">Sukarela / Partisipatif (Tanpa Tunggakan)</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-7 form-group">
                            <label>Nominal Default (Rp)</label>
                            <input type="number" name="nominal_default" class="form-control" min="0" step="500" value="0" placeholder="0 jika bebas/sukarela">
                        </div>
                        <div class="col-5 form-group">
                            <label>Tgl Jatuh Tempo</label>
                            <input type="number" name="jatuh_tempo_hari" class="form-control" min="1" max="28" value="10">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Keterangan (opsional)</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Catatan aturan atau peruntukan biaya">
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="addBolehCicil" name="boleh_cicil" value="1" checked>
                        <label class="custom-control-label" for="addBolehCicil">Boleh dicicil / dibayar bertahap</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Item</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Item Pembayaran -->
<div class="modal fade" id="modalEditItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formEditItem">
                <div class="modal-header">
                    <h5 class="modal-title">Ubah Item Pembayaran</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="id" id="editItemId">
                    <div class="row">
                        <div class="col-4 form-group">
                            <label>Kode</label>
                            <input type="text" name="kode" id="editItemKode" class="form-control" required>
                        </div>
                        <div class="col-8 form-group">
                            <label>Nama Item Pembayaran</label>
                            <input type="text" name="nama" id="editItemNama" class="form-control" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label>Jenis Periode</label>
                            <select name="jenis_periode" id="editItemPeriode" class="form-control">
                                <?php foreach ($periodeLabels as $k => $lbl): ?>
                                    <option value="<?= $k ?>"><?= $lbl ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6 form-group">
                            <label>Sifat Tagihan</label>
                            <select name="sifat_tagihan" id="editItemSifat" class="form-control">
                                <option value="wajib">Wajib / Bertarget</option>
                                <option value="sukarela">Sukarela / Partisipatif</option>
                            </select>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-7 form-group">
                            <label>Nominal Default (Rp)</label>
                            <input type="number" name="nominal_default" id="editItemNominal" class="form-control" min="0" step="500">
                        </div>
                        <div class="col-5 form-group">
                            <label>Tgl Jatuh Tempo</label>
                            <input type="number" name="jatuh_tempo_hari" id="editItemJt" class="form-control" min="1" max="28">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Keterangan</label>
                        <input type="text" name="keterangan" id="editItemKet" class="form-control">
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="editBolehCicil" name="boleh_cicil" value="1">
                        <label class="custom-control-label" for="editBolehCicil">Boleh dicicil / dibayar bertahap</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tarif Khusus Per Kelas -->
<div class="modal fade" id="modalTarifKelas" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <form id="formTarifKelas">
                <div class="modal-header">
                    <h5 class="modal-title" id="tarifKelasTitle">Tarif Khusus per Kelas</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="item_id" id="tarifItemId">
                    <p class="small text-muted">Kosongkan kolom jika kelas mengikuti nominal default item. Isi nominal jika kelas tertentu memiliki tarif berbeda.</p>
                    <?php foreach ($classes as $cl): ?>
                        <div class="form-group row align-items-center mb-2">
                            <label class="col-5 col-form-label font-weight-bold mb-0"><?= html_escape($cl->nama_kelas) ?></label>
                            <div class="col-7">
                                <input type="number" name="tarif[<?= (int)$cl->id_kelas ?>]" data-kelas="<?= (int)$cl->id_kelas ?>"
                                       class="form-control form-control-sm tarif-kelas-input" min="0" step="500" placeholder="Ikut default">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Tarif Kelas</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Metode Bayar -->
<div class="modal fade" id="modalAddMetode" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formAddMetode" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Metode Pembayaran</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <div class="row">
                        <div class="col-4 form-group">
                            <label>Kode</label>
                            <input type="text" name="kode" class="form-control" placeholder="BRI / OVO" required>
                        </div>
                        <div class="col-8 form-group">
                            <label>Nama Metode</label>
                            <input type="text" name="nama" class="form-control" placeholder="Contoh: Bank BRI / DANA Sekolah" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Tipe</label>
                        <select name="tipe" class="form-control">
                            <?php foreach ($tipeMetodeLabels as $k => $lbl): ?>
                                <option value="<?= $k ?>"><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label>No. Rekening / No. HP E-Wallet</label>
                            <input type="text" name="nomor_tujuan" class="form-control" placeholder="Nomor rekening / HP">
                        </div>
                        <div class="col-6 form-group">
                            <label>Atas Nama</label>
                            <input type="text" name="atas_nama" class="form-control" placeholder="Nama penerima">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Upload Gambar QRIS (opsional, PNG/JPG max 2MB)</label>
                        <input type="file" name="qris_file" class="form-control-file" accept="image/png,image/jpeg,image/webp">
                    </div>
                    <div class="form-group">
                        <label>Instruksi Pembayaran untuk Orang Tua</label>
                        <textarea name="instruksi" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="addMetOrtu" name="tampil_di_ortu" value="1" checked>
                        <label class="custom-control-label" for="addMetOrtu">Tampilkan di Portal Orang Tua (NOS Parent)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Metode</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Metode Bayar -->
<div class="modal fade" id="modalEditMetode" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formEditMetode" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title">Ubah Metode Pembayaran</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="id" id="editMetId">
                    <div class="form-group">
                        <label>Nama Metode</label>
                        <input type="text" name="nama" id="editMetNama" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Tipe</label>
                        <select name="tipe" id="editMetTipe" class="form-control">
                            <?php foreach ($tipeMetodeLabels as $k => $lbl): ?>
                                <option value="<?= $k ?>"><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label>No. Rekening / No. HP E-Wallet</label>
                            <input type="text" name="nomor_tujuan" id="editMetNomor" class="form-control">
                        </div>
                        <div class="col-6 form-group">
                            <label>Atas Nama</label>
                            <input type="text" name="atas_nama" id="editMetAn" class="form-control">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Ganti / Upload Gambar QRIS (opsional)</label>
                        <input type="file" name="qris_file" class="form-control-file" accept="image/png,image/jpeg,image/webp">
                    </div>
                    <div class="form-group">
                        <label>Instruksi Pembayaran</label>
                        <textarea name="instruksi" id="editMetInstruksi" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="d-flex" style="gap: 1.5rem;">
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="editMetOrtu" name="tampil_di_ortu" value="1">
                            <label class="custom-control-label" for="editMetOrtu">Tampil di Portal Ortu</label>
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="checkbox" class="custom-control-input" id="editMetAktif" name="aktif" value="1">
                            <label class="custom-control-label" for="editMetAktif">Aktif</label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Keringanan / Beasiswa -->
<div class="modal fade" id="modalAddKeringanan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formAddKeringanan">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Keringanan / Beasiswa Siswa</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <div class="form-group">
                        <label>Pilih Siswa</label>
                        <select name="id_siswa" class="form-control select2" required style="width: 100%;">
                            <option value="">-- Pilih Siswa --</option>
                            <?php foreach ($students as $st): ?>
                                <option value="<?= (int)$st->id_siswa ?>">
                                    <?= html_escape($st->nama) ?> (<?= html_escape($st->nama_kelas ?: '-') ?> &bull; <?= html_escape($st->nis) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Berlaku Untuk Item</label>
                        <select name="item_id" class="form-control">
                            <option value="">Semua Item Wajib</option>
                            <?php foreach ($items as $it): ?>
                                <option value="<?= (int)$it->id ?>"><?= html_escape($it->nama) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label>Tipe Potongan</label>
                            <select name="tipe_potongan" class="form-control">
                                <option value="persen">Persentase (%)</option>
                                <option value="nominal">Nominal Tetap (Rp)</option>
                            </select>
                        </div>
                        <div class="col-6 form-group">
                            <label>Nilai Potongan</label>
                            <input type="number" name="nilai" class="form-control" min="1" required placeholder="Mis. 50 atau 50000">
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label>Alasan / Jenis Beasiswa</label>
                        <input type="text" name="alasan" class="form-control" placeholder="Contoh: Beasiswa Yatim, Prestasi Akademik, Keringanan Ekonomi" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(function () {
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';

    if ($.fn.select2) {
        $('#modalAddKeringanan .select2').select2({ dropdownParent: $('#modalAddKeringanan') });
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

    function bindForm(sel, url, isMultipart) {
        $(sel).on('submit', function (e) {
            e.preventDefault();
            var $b = $(this).find('[type="submit"]').prop('disabled', true);
            var opts = {
                url: base_url + url,
                type: 'POST',
                dataType: 'json',
                success: function (res) {
                    $b.prop('disabled', false);
                    if (res && res.status) {
                        showSuccessToast(res.message || 'Berhasil disimpan.');
                        setTimeout(function () { location.reload(); }, 650);
                    } else {
                        showDangerToast((res && res.message) || 'Gagal menyimpan.');
                    }
                },
                error: function () {
                    $b.prop('disabled', false);
                    showDangerToast('Terjadi kesalahan jaringan.');
                }
            };
            if (isMultipart) {
                var fd = new FormData(this);
                fd.set(CSRF_NAME, csrfObj()[CSRF_NAME]);
                opts.data = fd;
                opts.processData = false;
                opts.contentType = false;
            } else {
                opts.data = $(this).serialize();
            }
            $.ajax(opts);
        });
    }

    bindForm('#formAddItem', 'keuangan/store_item', false);
    bindForm('#formEditItem', 'keuangan/update_item', false);
    bindForm('#formTarifKelas', 'keuangan/save_tarif_kelas', false);
    bindForm('#formAddMetode', 'keuangan/store_metode', true);
    bindForm('#formEditMetode', 'keuangan/update_metode', true);
    bindForm('#formAddKeringanan', 'keuangan/store_keringanan', false);
    bindForm('#formKeuConfig', 'keuangan/save_config', false);

    $(document).on('click', '.btn-edit-item', function () {
        $('#editItemId').val($(this).data('id'));
        $('#editItemKode').val($(this).data('kode'));
        $('#editItemNama').val($(this).data('nama'));
        $('#editItemPeriode').val($(this).data('periode'));
        $('#editItemSifat').val($(this).data('sifat'));
        $('#editItemNominal').val($(this).data('nominal'));
        $('#editItemJt').val($(this).data('jt'));
        $('#editItemKet').val($(this).data('ket'));
        $('#editBolehCicil').prop('checked', String($(this).data('cicil')) === '1');
        $('#modalEditItem').modal('show');
    });

    $(document).on('click', '.btn-del-item', function () {
        var id = $(this).data('id');
        var nama = $(this).data('nama');
        Swal.fire({ title: 'Nonaktifkan Item ' + nama + '?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya', cancelButtonText: 'Batal' })
            .then(function (r) {
                if (r.value) {
                    var p = csrfObj(); p.id = id;
                    $.post(base_url + 'keuangan/delete_item', p, function (res) { if (res && res.status) location.reload(); }, 'json');
                }
            });
    });

    $(document).on('click', '.btn-tarif-kelas', function () {
        var id = $(this).data('id');
        $('#tarifItemId').val(id);
        $('#tarifKelasTitle').text('Tarif Khusus per Kelas — ' + $(this).data('nama'));
        $('.tarif-kelas-input').val('');
        $.getJSON(base_url + 'keuangan/get_tarif_kelas/' + id, function (res) {
            if (res && res.status && res.tarifs) {
                $.each(res.tarifs, function (kid, val) {
                    $('.tarif-kelas-input[data-kelas="' + kid + '"]').val(val);
                });
            }
            $('#modalTarifKelas').modal('show');
        });
    });

    $(document).on('click', '.btn-edit-metode', function () {
        $('#editMetId').val($(this).data('id'));
        $('#editMetNama').val($(this).data('nama'));
        $('#editMetTipe').val($(this).data('tipe'));
        $('#editMetNomor').val($(this).data('nomor'));
        $('#editMetAn').val($(this).data('an'));
        $('#editMetInstruksi').val($(this).data('instruksi'));
        $('#editMetOrtu').prop('checked', String($(this).data('ortu')) === '1');
        $('#editMetAktif').prop('checked', String($(this).data('aktif')) === '1');
        $('#modalEditMetode').modal('show');
    });

    $(document).on('click', '.btn-del-keringanan', function () {
        var id = $(this).data('id');
        Swal.fire({ title: 'Hapus Keringanan ini?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
            .then(function (r) {
                if (r.value) {
                    var p = csrfObj(); p.id = id;
                    $.post(base_url + 'keuangan/delete_keringanan', p, function (res) { if (res && res.status) location.reload(); }, 'json');
                }
            });
    });
});
</script>
