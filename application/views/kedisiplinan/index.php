<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();

$statusBadge = [
    'baru'           => ['label' => 'Baru',            'cls' => 'badge-warning'],
    'diproses_wali'  => ['label' => 'Diproses Wali',   'cls' => 'badge-info'],
    'diproses_bk'    => ['label' => 'Proses BK',       'cls' => 'badge-primary'],
    'panggilan_ortu' => ['label' => 'Panggilan Ortu',  'cls' => 'badge-danger'],
    'selesai'        => ['label' => 'Selesai',         'cls' => 'badge-success'],
];

$tindakanLabel = [
    'konseling_bk'   => 'Konseling BK',
    'pembinaan_wali' => 'Pembinaan Wali Kelas',
    'sp1'            => 'Surat Peringatan 1 (SP1)',
    'sp2'            => 'Surat Peringatan 2 (SP2)',
    'sp3'            => 'Surat Peringatan 3 (SP3)',
    'panggilan_ortu' => 'Panggilan Orang Tua',
    'penghargaan'    => 'Apresiasi / Penghargaan',
];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <!-- Header Action Bar -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Kedisiplinan, Prestasi &amp; Pembinaan BK</h1>
                    <p class="text-muted small mb-0">Terintegrasi untuk Waka Kesiswaan, Guru BK, Wali Kelas, Guru &amp; Portal Orang Tua</p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.45rem;">
                    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalCatatDisiplin">
                        <i class="fas fa-plus mr-1"></i> Catat Kejadian / Prestasi
                    </button>
                    <?php if ($can_follow_up): ?>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#modalTindakLanjut">
                            <i class="fas fa-user-shield mr-1"></i> Catat Tindak Lanjut BK
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Navigation Tabs -->
            <ul class="nav nav-pills mb-3" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-toggle="pill" href="#tabLogKejadian" role="tab">
                        Catatan Kejadian (<?= count($catatan_list) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabRadarSiswa" role="tab">
                        Radar Poin Siswa (<?= count($radar_siswa) ?>)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-toggle="pill" href="#tabTindakLanjut" role="tab">
                        Tindak Lanjut BK (<?= count($tindak_lanjut) ?>)
                    </a>
                </li>
                <?php if ($can_manage_master): ?>
                    <li class="nav-item">
                        <a class="nav-link" data-toggle="pill" href="#tabMasterKategori" role="tab">
                            Master Kategori (<?= count($kategori) ?>)
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="tab-content">
                <!-- TAB 1: Catatan Kejadian -->
                <div class="tab-pane fade show active" id="tabLogKejadian" role="tabpanel">
                    <div class="card">
                        <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.4rem;">
                            <div class="card-title mb-0 d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('clipboard', 17) ?>
                                <span>Riwayat Pelanggaran &amp; Prestasi</span>
                            </div>
                            <div class="btn-group btn-group-sm">
                                <a href="<?= base_url('kedisiplinan') ?>" class="btn <?= $filter_jenis === '' ? 'btn-primary' : 'btn-default' ?>">Semua</a>
                                <a href="<?= base_url('kedisiplinan?jenis=pelanggaran') ?>" class="btn <?= $filter_jenis === 'pelanggaran' ? 'btn-danger' : 'btn-default' ?>">Pelanggaran</a>
                                <a href="<?= base_url('kedisiplinan?jenis=prestasi') ?>" class="btn <?= $filter_jenis === 'prestasi' ? 'btn-success' : 'btn-default' ?>">Prestasi</a>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Siswa</th>
                                        <th>Kategori &amp; Kronologi</th>
                                        <th class="text-center">Poin</th>
                                        <th>Status</th>
                                        <th>Pelapor</th>
                                        <?php if ($can_manage_master): ?><th class="text-right">Aksi</th><?php endif; ?>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($catatan_list)): ?>
                                        <tr><td colspan="<?= $can_manage_master ? 7 : 6 ?>" class="text-center text-muted py-4">Belum ada catatan kedisiplinan atau prestasi.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($catatan_list as $c):
                                            $isPrs = ($c->jenis === 'prestasi');
                                            $sb = $statusBadge[$c->status] ?? ['label' => $c->status, 'cls' => 'badge-secondary'];
                                            ?>
                                            <tr>
                                                <td class="text-muted nos-tabular text-nowrap small"><?= html_escape($c->tanggal) ?></td>
                                                <td>
                                                    <div>
                                                        <a href="<?= base_url('profilsiswa/detail/' . $c->id_siswa) ?>" class="font-weight-bold text-dark" title="Buka Profil Siswa 360°">
                                                            <?= html_escape($c->nama_siswa) ?> <i class="fa fa-external-link-alt text-primary small ml-1"></i>
                                                        </a>
                                                    </div>
                                                    <small class="text-muted"><?= html_escape($c->nama_kelas ?: '-') ?> &bull; <?= html_escape($c->nis) ?></small>
                                                </td>
                                                <td>
                                                    <span class="badge <?= $isPrs ? 'badge-success' : 'badge-danger' ?> mr-1"><?= html_escape($c->kode_kategori) ?></span>
                                                    <span class="font-weight-bold"><?= html_escape($c->nama_kategori) ?></span>
                                                    <?php if (!empty($c->kronologi)): ?>
                                                        <div class="small text-muted mt-1"><?= html_escape($c->kronologi) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center font-weight-bold nos-tabular <?= $isPrs ? 'text-success' : 'text-danger' ?>">
                                                    <?= $isPrs ? '+' : '-' ?><?= (int)$c->poin ?>
                                                </td>
                                                <td>
                                                    <select class="form-control form-control-sm sel-disiplin-status" data-id="<?= (int)$c->id ?>" style="min-width: 125px;">
                                                        <?php foreach ($statusBadge as $k => $meta): ?>
                                                            <option value="<?= $k ?>" <?= $c->status === $k ? 'selected' : '' ?>><?= $meta['label'] ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </td>
                                                <td class="small text-muted"><?= html_escape($c->pelapor_nama ?: '-') ?></td>
                                                <?php if ($can_manage_master): ?>
                                                    <td class="text-right">
                                                        <button type="button" class="btn btn-xs btn-default text-danger btn-del-catatan" data-id="<?= (int)$c->id ?>" title="Hapus">
                                                            <i class="far fa-trash-alt"></i>
                                                        </button>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2: Radar Poin Siswa -->
                <div class="tab-pane fade" id="tabRadarSiswa" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title mb-0 d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('activity', 17) ?>
                                <span>Radar Akumulasi Poin Siswa (Waka Kesiswaan &amp; BK)</span>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Siswa</th>
                                        <th>Kelas</th>
                                        <th class="text-center">Poin Pelanggaran</th>
                                        <th class="text-center">Poin Prestasi</th>
                                        <th>Rekomendasi Pembinaan</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($radar_siswa)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada data akumulasi poin.</td></tr>
                                    <?php else: ?>
                                        <?php
                                        $sp1 = (int)($thresholds['sp1'] ?? 25);
                                        $sp2 = (int)($thresholds['sp2'] ?? 50);
                                        $sp3 = (int)($thresholds['sp3'] ?? 75);
                                        foreach ($radar_siswa as $r):
                                            $pPel = (int)$r->poin_pelanggaran;
                                            $pPrs = (int)$r->poin_prestasi;
                                            if ($pPel >= $sp3) { $rec = '<span class="badge badge-danger">SP3 / Panggilan Ortu (&ge;' . $sp3 . ')</span>'; }
                                            elseif ($pPel >= $sp2) { $rec = '<span class="badge badge-danger">SP2 / Konseling BK (&ge;' . $sp2 . ')</span>'; }
                                            elseif ($pPel >= $sp1) { $rec = '<span class="badge badge-warning">SP1 / Pembinaan Wali (&ge;' . $sp1 . ')</span>'; }
                                            elseif ($pPel > 0) { $rec = '<span class="badge badge-info">Pantauan Ringan</span>'; }
                                            else { $rec = '<span class="badge badge-success">Sangat Baik / Berprestasi</span>'; }
                                            ?>
                                            <tr>
                                                <td class="font-weight-bold">
                                                    <a href="<?= base_url('profilsiswa/detail/' . $r->id_siswa) ?>" class="text-dark" title="Buka Profil Siswa 360°">
                                                        <?= html_escape($r->nama_siswa) ?> <i class="fa fa-external-link-alt text-primary small ml-1"></i>
                                                    </a>
                                                    <small class="text-muted">(<?= html_escape($r->nis) ?>)</small>
                                                </td>
                                                <td><?= html_escape($r->nama_kelas ?: '-') ?></td>
                                                <td class="text-center font-weight-bold text-danger nos-tabular"><?= $pPel ?></td>
                                                <td class="text-center font-weight-bold text-success nos-tabular">+<?= $pPrs ?></td>
                                                <td><?= $rec ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: Tindak Lanjut BK -->
                <div class="tab-pane fade" id="tabTindakLanjut" role="tabpanel">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title mb-0 d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('shield', 17) ?>
                                <span>Log Konseling BK, SP &amp; Panggilan Orang Tua</span>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead>
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Siswa</th>
                                        <th>Jenis Tindakan</th>
                                        <th>Ringkasan &amp; Jadwal</th>
                                        <th>Privasi Ortu</th>
                                        <th>Petugas</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php if (empty($tindak_lanjut)): ?>
                                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada catatan tindak lanjut BK/Kesiswaan.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($tindak_lanjut as $tl): ?>
                                            <tr>
                                                <td class="text-muted nos-tabular text-nowrap small"><?= html_escape($tl->tanggal) ?></td>
                                                <td class="font-weight-bold"><?= html_escape($tl->nama_siswa) ?></td>
                                                <td><span class="badge badge-primary"><?= html_escape($tindakanLabel[$tl->jenis_tindakan] ?? $tl->jenis_tindakan) ?></span></td>
                                                <td>
                                                    <div class="small"><?= nl2br(html_escape($tl->ringkasan)) ?></div>
                                                    <?php if (!empty($tl->jadwal_pertemuan)): ?>
                                                        <small class="text-info"><i class="far fa-clock mr-1"></i>Jadwal: <?= html_escape($tl->jadwal_pertemuan) ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ((int)$tl->tampil_ke_ortu === 1): ?>
                                                        <span class="badge badge-success">Tampil ke Ortu</span>
                                                    <?php else: ?>
                                                        <span class="badge badge-warning">Rahasia Internal BK</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small text-muted"><?= html_escape($tl->petugas_nama ?: '-') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 4: Master Kategori & Ambang SP (Admin / Kesiswaan) -->
                <?php if ($can_manage_master): ?>
                    <div class="tab-pane fade" id="tabMasterKategori" role="tabpanel">
                        <div class="card mb-3">
                            <div class="card-header">
                                <div class="card-title mb-0">Pengaturan Dinamis Ambang Batas Poin SP1 / SP2 / SP3</div>
                            </div>
                            <div class="card-body">
                                <form id="formThresholds" class="form-row align-items-end">
                                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                    <div class="col-4 col-md-3 form-group mb-0">
                                        <label>Ambang SP1</label>
                                        <input type="number" name="sp1" class="form-control form-control-sm" min="1" value="<?= (int)($thresholds['sp1'] ?? 25) ?>" required>
                                    </div>
                                    <div class="col-4 col-md-3 form-group mb-0">
                                        <label>Ambang SP2</label>
                                        <input type="number" name="sp2" class="form-control form-control-sm" min="2" value="<?= (int)($thresholds['sp2'] ?? 50) ?>" required>
                                    </div>
                                    <div class="col-4 col-md-3 form-group mb-0">
                                        <label>Ambang SP3</label>
                                        <input type="number" name="sp3" class="form-control form-control-sm" min="3" value="<?= (int)($thresholds['sp3'] ?? 75) ?>" required>
                                    </div>
                                    <div class="col-12 col-md-3 mt-2 mt-md-0">
                                        <button type="submit" class="btn btn-sm btn-primary btn-block">Simpan Ambang SP</button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-header d-flex align-items-center justify-content-between">
                                <div class="card-title mb-0">Master Aturan &amp; Bobot Poin (Dinamis)</div>
                                <button type="button" class="btn btn-xs btn-primary" data-toggle="modal" data-target="#modalAddKategori">
                                    <i class="fas fa-plus mr-1"></i> Tambah Kategori
                                </button>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover mb-0">
                                        <thead>
                                        <tr>
                                            <th>Kode</th>
                                            <th>Nama Pelanggaran / Prestasi</th>
                                            <th>Jenis</th>
                                            <th>Tingkat</th>
                                            <th class="text-right">Poin</th>
                                            <th class="text-right" style="width: 110px;">Aksi</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php foreach ($kategori as $k): ?>
                                            <tr>
                                                <td class="font-weight-bold nos-tabular"><?= html_escape($k->kode) ?></td>
                                                <td><?= html_escape($k->nama) ?></td>
                                                <td>
                                                    <span class="badge <?= $k->jenis === 'prestasi' ? 'badge-success' : 'badge-danger' ?>">
                                                        <?= ucfirst($k->jenis) ?>
                                                    </span>
                                                </td>
                                                <td class="text-capitalize small"><?= html_escape($k->tingkat) ?></td>
                                                <td class="text-right font-weight-bold nos-tabular"><?= (int)$k->poin ?></td>
                                                <td class="text-right text-nowrap">
                                                    <button type="button" class="btn btn-xs btn-default btn-edit-kat"
                                                            data-id="<?= (int)$k->id ?>"
                                                            data-kode="<?= html_escape($k->kode) ?>"
                                                            data-nama="<?= html_escape($k->nama) ?>"
                                                            data-jenis="<?= html_escape($k->jenis) ?>"
                                                            data-tingkat="<?= html_escape($k->tingkat) ?>"
                                                            data-poin="<?= (int)$k->poin ?>"
                                                            title="Ubah Kategori &amp; Bobot Poin">
                                                        <i class="fas fa-pen"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-default text-danger btn-del-kat"
                                                            data-id="<?= (int)$k->id ?>"
                                                            data-nama="<?= html_escape($k->nama) ?>"
                                                            title="Hapus Kategori">
                                                        <i class="far fa-trash-alt"></i>
                                                    </button>
                                                </td>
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
        </div>
    </section>
</div>

<!-- Modal Catat Pelanggaran / Prestasi -->
<div class="modal fade" id="modalCatatDisiplin" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formCatatDisiplin">
                <div class="modal-header">
                    <h5 class="modal-title">Catat Pelanggaran / Prestasi Siswa</h5>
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
                        <label>Kategori Pelanggaran / Prestasi</label>
                        <select name="id_kategori" class="form-control" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategori as $k): ?>
                                <option value="<?= (int)$k->id ?>">
                                    [<?= html_escape($k->kode) ?>] <?= html_escape($k->nama) ?> (<?= $k->jenis === 'prestasi' ? '+' : '-' ?><?= (int)$k->poin ?> poin)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal Kejadian</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Kronologi / Keterangan</label>
                        <textarea name="kronologi" class="form-control" rows="3" placeholder="Tuliskan detail singkat kejadian atau prestasi..."></textarea>
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="chkOrtuCatatan" name="tampil_ke_ortu" value="1" checked>
                        <label class="custom-control-label" for="chkOrtuCatatan">Tampilkan di Portal Orang Tua (NOS Parent)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Catat Tindak Lanjut BK / Kesiswaan -->
<div class="modal fade" id="modalTindakLanjut" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formTindakLanjut">
                <div class="modal-header">
                    <h5 class="modal-title">Catat Tindak Lanjut BK / Kesiswaan</h5>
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
                                    <?= html_escape($st->nama) ?> (<?= html_escape($st->nama_kelas ?: '-') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Jenis Tindakan</label>
                        <select name="jenis_tindakan" class="form-control" required>
                            <?php foreach ($tindakanLabel as $k => $lbl): ?>
                                <option value="<?= $k ?>"><?= $lbl ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Jadwal Pertemuan / Panggilan (opsional)</label>
                        <input type="text" name="jadwal_pertemuan" class="form-control" placeholder="Contoh: Kamis, 27 Nov pukul 09.00 di Ruang BK">
                    </div>
                    <div class="form-group">
                        <label>Ringkasan Pembinaan / Pesan</label>
                        <textarea name="ringkasan" class="form-control" rows="3" required placeholder="Tuliskan hasil konseling atau informasi panggilan..."></textarea>
                    </div>
                    <div class="custom-control custom-switch">
                        <input type="checkbox" class="custom-control-input" id="chkOrtuTL" name="tampil_ke_ortu" value="1">
                        <label class="custom-control-label" for="chkOrtuTL">Tampilkan ke Portal Orang Tua (nonaktifkan jika catatan konseling rahasia BK)</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Tindak Lanjut</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php if ($can_manage_master): ?>
<!-- Modal Tambah Kategori Poin -->
<div class="modal fade" id="modalAddKategori" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formAddKategori">
                <div class="modal-header">
                    <h5 class="modal-title">Tambah Master Kategori Poin</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <div class="form-group">
                        <label>Kode</label>
                        <input type="text" name="kode" class="form-control" placeholder="Contoh: PLG-07 atau PRS-04" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Pelanggaran / Prestasi</label>
                        <input type="text" name="nama" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label>Jenis</label>
                            <select name="jenis" class="form-control">
                                <option value="pelanggaran">Pelanggaran</option>
                                <option value="prestasi">Prestasi</option>
                            </select>
                        </div>
                        <div class="col-6 form-group">
                            <label>Tingkat</label>
                            <select name="tingkat" class="form-control">
                                <option value="ringan">Ringan</option>
                                <option value="sedang">Sedang</option>
                                <option value="berat">Berat</option>
                                <option value="penghargaan">Penghargaan</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label>Bobot Poin</label>
                        <input type="number" name="poin" class="form-control" min="1" max="100" value="10" required>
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

<!-- Modal Edit Kategori Poin -->
<div class="modal fade" id="modalEditKategori" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formEditKategori">
                <div class="modal-header">
                    <h5 class="modal-title">Ubah Kategori &amp; Bobot Poin</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <input type="hidden" name="id" id="editKatId">
                    <div class="form-group">
                        <label>Kode</label>
                        <input type="text" name="kode" id="editKatKode" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Pelanggaran / Prestasi</label>
                        <input type="text" name="nama" id="editKatNama" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-6 form-group">
                            <label>Jenis</label>
                            <select name="jenis" id="editKatJenis" class="form-control">
                                <option value="pelanggaran">Pelanggaran</option>
                                <option value="prestasi">Prestasi</option>
                            </select>
                        </div>
                        <div class="col-6 form-group">
                            <label>Tingkat</label>
                            <select name="tingkat" id="editKatTingkat" class="form-control">
                                <option value="ringan">Ringan</option>
                                <option value="sedang">Sedang</option>
                                <option value="berat">Berat</option>
                                <option value="penghargaan">Penghargaan</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group mb-0">
                        <label>Bobot Poin</label>
                        <input type="number" name="poin" id="editKatPoin" class="form-control" min="1" max="500" required>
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
<?php endif; ?>

<script>
$(function () {
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';

    if ($.fn.select2) {
        $('#modalCatatDisiplin .select2').select2({ dropdownParent: $('#modalCatatDisiplin') });
        $('#modalTindakLanjut .select2').select2({ dropdownParent: $('#modalTindakLanjut') });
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

    function bindAjaxForm(sel, url) {
        $(sel).on('submit', function (e) {
            e.preventDefault();
            var $btn = $(this).find('[type="submit"]').prop('disabled', true);
            $.post(base_url + url, $(this).serialize(), function (res) {
                $btn.prop('disabled', false);
                if (res && res.status) {
                    showSuccessToast(res.message || 'Berhasil disimpan.');
                    setTimeout(function () { location.reload(); }, 650);
                } else {
                    showDangerToast((res && res.message) || 'Gagal menyimpan.');
                }
            }, 'json').fail(function () {
                $btn.prop('disabled', false);
                showDangerToast('Terjadi kesalahan jaringan.');
            });
        });
    }

    bindAjaxForm('#formCatatDisiplin', 'kedisiplinan/store_catatan');
    bindAjaxForm('#formTindakLanjut', 'kedisiplinan/store_tindak_lanjut');
    bindAjaxForm('#formAddKategori', 'kedisiplinan/store_kategori');
    bindAjaxForm('#formEditKategori', 'kedisiplinan/update_kategori');
    bindAjaxForm('#formThresholds', 'kedisiplinan/save_thresholds');

    $(document).on('click', '.btn-edit-kat', function () {
        $('#editKatId').val($(this).data('id'));
        $('#editKatKode').val($(this).data('kode'));
        $('#editKatNama').val($(this).data('nama'));
        $('#editKatJenis').val($(this).data('jenis'));
        $('#editKatTingkat').val($(this).data('tingkat'));
        $('#editKatPoin').val($(this).data('poin'));
        $('#modalEditKategori').modal('show');
    });

    $(document).on('click', '.btn-del-kat', function () {
        var id = $(this).data('id');
        var nama = $(this).data('nama');
        Swal.fire({
            title: 'Hapus Kategori?',
            text: nama + ' akan dinonaktifkan dari daftar pilihan (riwayat lama tetap aman).',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var p = csrfObj();
                p.id = id;
                $.post(base_url + 'kedisiplinan/delete_kategori', p, function (res) {
                    if (res && res.status) location.reload();
                    else showDangerToast((res && res.message) || 'Gagal menghapus kategori.');
                }, 'json');
            }
        });
    });

    $(document).on('change', '.sel-disiplin-status', function () {
        var p = csrfObj();
        p.id = $(this).data('id');
        p.status = $(this).val();
        $.post(base_url + 'kedisiplinan/update_status', p, function (res) {
            if (res && res.status) showSuccessToast(res.message);
            else showDangerToast((res && res.message) || 'Gagal memperbarui status.');
        }, 'json');
    });

    $(document).on('click', '.btn-del-catatan', function () {
        var id = $(this).data('id');
        Swal.fire({
            title: 'Hapus catatan ini?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Hapus',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var p = csrfObj();
                p.id = id;
                $.post(base_url + 'kedisiplinan/delete_catatan', p, function (res) {
                    if (res && res.status) location.reload();
                    else showDangerToast((res && res.message) || 'Gagal menghapus.');
                }, 'json');
            }
        });
    });
});
</script>
