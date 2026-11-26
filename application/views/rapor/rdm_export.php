<?php defined('BASEPATH') OR exit('No direct script access allowed');
$dlQuery = http_build_query(['kelas' => $id_kelas, 'mapel' => $id_mapel, 'source' => $source, 'format' => $format]);
?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-file-excel text-success mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <a href="<?= base_url('rdmexport/download?' . $dlQuery) ?>" class="btn btn-sm btn-success font-weight-bold">
                    <i class="fas fa-download mr-1"></i> 1-Click Download Excel (.xlsx) Siap Impor
                </a>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- KPI Row -->
            <div class="row">
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-primary"><i class="fas fa-users"></i></span><div class="info-box-content"><span class="info-box-text">Siswa di Rombel</span><span class="info-box-number"><?= count($rows) ?></span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span><div class="info-box-content"><span class="info-box-text">Nilai Terisi</span><span class="info-box-number"><?= (int)$filled_count ?> / <?= count($rows) ?></span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-info"><i class="fas fa-id-badge"></i></span><div class="info-box-content"><span class="info-box-text">NISN Valid (10 Digit)</span><span class="info-box-number"><?= (int)$nisn_ok ?> / <?= count($rows) ?></span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-warning"><i class="fas fa-file-export"></i></span><div class="info-box-content"><span class="info-box-text">Format Ekspor</span><span class="info-box-number" style="font-size:0.95rem;"><?= html_escape(strtoupper(str_replace('_', ' ', $format))) ?></span></div></div></div>
            </div>

            <!-- Filter Bar -->
            <div class="card mb-3">
                <form method="get" action="<?= base_url('rdmexport') ?>" class="card-body py-3">
                    <div class="form-row align-items-end">
                        <div class="col-md-3 form-group mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Format Template Tujuan</label>
                            <select name="format" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="rdm_pas" <?= $format === 'rdm_pas' ? 'selected' : '' ?>>RDM Kemenag — Nilai PAS / Akhir</option>
                                <option value="rdm_harian" <?= $format === 'rdm_harian' ? 'selected' : '' ?>>RDM Kemenag — Nilai Harian / Sumatif</option>
                                <option value="erapor_km" <?= $format === 'erapor_km' ? 'selected' : '' ?>>e-Rapor Kurikulum Merdeka (Kemendikdasmen)</option>
                                <option value="rdm_master_siswa" <?= $format === 'rdm_master_siswa' ? 'selected' : '' ?>>Master Siswa &amp; Rombel (Rekonsiliasi RDM/EMIS)</option>
                            </select>
                        </div>
                        <div class="col-md-2 form-group mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Kelas / Rombel</label>
                            <select name="kelas" class="form-control form-control-sm" onchange="this.form.submit()">
                                <?php foreach ($kelas_list as $k): ?>
                                    <option value="<?= (int)$k->id_kelas ?>" <?= (int)$id_kelas === (int)$k->id_kelas ? 'selected' : '' ?>><?= html_escape($k->nama_kelas) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 form-group mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Mata Pelajaran</label>
                            <select name="mapel" class="form-control form-control-sm" onchange="this.form.submit()">
                                <?php foreach ($mapel_list as $m): ?>
                                    <option value="<?= (int)$m->id_mapel ?>" <?= (int)$id_mapel === (int)$m->id_mapel ? 'selected' : '' ?>><?= html_escape($m->nama_mapel) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2 form-group mb-2 mb-md-0">
                            <label class="small font-weight-bold mb-1">Sumber Nilai NOS</label>
                            <select name="source" class="form-control form-control-sm" onchange="this.form.submit()">
                                <option value="gabungan" <?= $source === 'gabungan' ? 'selected' : '' ?>>Gabungan Rapor + CBT</option>
                                <option value="rapor" <?= $source === 'rapor' ? 'selected' : '' ?>>Khusus Rapor NOS</option>
                                <option value="cbt" <?= $source === 'cbt' ? 'selected' : '' ?>>Khusus Ujian CBT</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <a href="<?= base_url('rdmexport/download?' . $dlQuery) ?>" class="btn btn-sm btn-success btn-block font-weight-bold"><i class="fas fa-file-excel mr-1"></i> Unduh .xlsx</a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Live Preview Table -->
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <strong>Pratinjau Data Ekspor (Format OpenXML .xlsx — NISN Aman Sebagai Teks)</strong>
                    <span class="small text-muted">Nol ketik ulang: tinggal unggah hasil file .xlsx ini ke RDM atau e-Rapor.</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover table-striped mb-0 align-middle">
                            <thead>
                            <tr>
                                <th class="text-center" style="width:45px;">No</th>
                                <th>NISN / NIS</th>
                                <th>Nama Siswa</th>
                                <th class="text-center">Harian</th>
                                <th class="text-center">PTS/STS</th>
                                <th class="text-center">PAS/CBT</th>
                                <th class="text-center">Nilai Akhir</th>
                                <th class="text-center">Predikat</th>
                                <th>Deskripsi Capaian</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $i => $r): ?>
                                <tr>
                                    <td class="text-center small"><?= $i + 1 ?></td>
                                    <td class="small">
                                        <strong><?= html_escape($r->nisn ?: '-') ?></strong>
                                        <div class="text-muted" style="font-size:0.72rem;"><?= html_escape($r->nis) ?></div>
                                    </td>
                                    <td class="font-weight-bold small"><?= html_escape($r->nama) ?></td>
                                    <td class="text-center small"><?= $r->rata_harian !== '' ? $r->rata_harian : '-' ?></td>
                                    <td class="text-center small"><?= $r->nilai_pts !== '' ? $r->nilai_pts : '-' ?></td>
                                    <td class="text-center small"><?= $r->nilai_pas !== '' ? $r->nilai_pas : '-' ?></td>
                                    <td class="text-center font-weight-bold text-primary"><?= $r->nilai_akhir !== '' ? $r->nilai_akhir : '-' ?></td>
                                    <td class="text-center"><span class="badge badge-<?= $r->predikat === 'A' ? 'success' : ($r->predikat === 'B' ? 'info' : 'secondary') ?>"><?= html_escape($r->predikat) ?></span></td>
                                    <td class="small text-muted" style="max-width:300px;"><?= html_escape($r->deskripsi ?: '-') ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($rows)): ?>
                                <tr><td colspan="9" class="text-center text-muted py-4 small">Belum ada data siswa pada kelas yang dipilih.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
