<?php
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$dimensiStandar = [
    'Beriman, Bertakwa kepada Tuhan YME & Berakhlak Mulia',
    'Berkebinekaan Global',
    'Bergotong Royong',
    'Mandiri',
    'Bernalar Kritis',
    'Kreatif',
    'P5RA: Berkeadaban (Ta\'addub) & Keteladanan (Qudwah)',
    'P5RA: Toleransi (Tasamuh) & Musyawarah (Syura)',
];
$temaStandar = [
    'Gaya Hidup Berkelanjutan',
    'Kearifan Lokal',
    'Bhinneka Tunggal Ika',
    'Bangunlah Jiwa dan Raganya',
    'Suara Demokrasi',
    'Rekayasa dan Teknologi',
    'Kewirausahaan',
];
$projekDimensi = [];
if (!empty($selected_projek) && !empty($selected_projek->dimensi_json)) {
    $dec = json_decode((string)$selected_projek->dimensi_json, true);
    if (is_array($dec)) $projekDimensi = $dec;
}
?>
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-md-7">
                    <h1 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-graduation-cap text-teal mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-md-5 text-md-right mt-2 mt-md-0">
                    <button class="btn btn-teal btn-sm shadow-sm mr-1" data-toggle="modal" data-target="#modalTp">
                        <i class="fas fa-plus-circle mr-1"></i> Tambah TP &amp; KKTP
                    </button>
                    <button class="btn btn-outline-primary btn-sm shadow-sm" data-toggle="modal" data-target="#modalProjek">
                        <i class="fas fa-project-diagram mr-1"></i> Tambah Projek P5/P5RA
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- KPI Cards -->
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-teal"><i class="fas fa-bullseye"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Tujuan Pembelajaran (TP)</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['total_tp'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-clipboard-check"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Nilai Intrakurikuler</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['total_nilai'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-warning text-white"><i class="fas fa-cubes"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Projek P5 / P5RA</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['total_projek'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-award"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Rubrik P5 Dinilai</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['total_p5_nilai'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="card card-teal card-outline card-tabs shadow-sm">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs">
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'tp' ? 'active' : '' ?>" href="<?= base_url('rapormerdeka?tab=tp') ?>">
                                <i class="fas fa-list-ol mr-1"></i> 1. Bank TP &amp; KKTP
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'nilai' ? 'active' : '' ?>" href="<?= base_url('rapormerdeka?tab=nilai&kelas=' . (int)$id_kelas . '&mapel=' . (int)$id_mapel) ?>">
                                <i class="fas fa-edit mr-1"></i> 2. Input Nilai Intrakurikuler
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'p5' ? 'active' : '' ?>" href="<?= base_url('rapormerdeka?tab=p5&kelas=' . (int)$id_kelas . '&projek=' . (int)$id_projek) ?>">
                                <i class="fas fa-project-diagram mr-1"></i> 3. Projek &amp; Rubrik P5 / P5RA
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'cetak' ? 'active' : '' ?>" href="<?= base_url('rapormerdeka?tab=cetak&kelas=' . (int)$id_kelas) ?>">
                                <i class="fas fa-print mr-1"></i> 4. Cetak Rapor Merdeka &amp; P5
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <?php if ($tab_aktif === 'tp'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:45px;">No</th>
                                        <th>Mapel</th>
                                        <th>Tingkat / Fase</th>
                                        <th>Kode TP</th>
                                        <th>Deskripsi Tujuan Pembelajaran</th>
                                        <th class="text-center">KKTP</th>
                                        <th class="text-center" style="width:90px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($tp_list)): ?>
                                        <tr>
                                            <td colspan="7" class="text-center text-muted py-4">
                                                Belum ada Tujuan Pembelajaran (TP) pada semester aktif. Klik <strong>Tambah TP &amp; KKTP</strong> untuk memulai.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($tp_list as $idx => $t): ?>
                                            <tr>
                                                <td><?= $idx + 1 ?></td>
                                                <td class="font-weight-bold"><?= html_escape($t->nama_mapel ?? '-') ?></td>
                                                <td><span class="badge badge-info">Kls <?= html_escape($t->tingkat) ?> / Fase <?= html_escape($t->fase) ?></span></td>
                                                <td><code><?= html_escape($t->kode_tp) ?></code></td>
                                                <td>
                                                    <?= html_escape($t->deskripsi_tp) ?>
                                                    <?php if (!empty($t->kktp_deskripsi)): ?>
                                                        <div class="small text-muted mt-1">Kriteria: <?= html_escape($t->kktp_deskripsi) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center"><span class="badge badge-teal"><?= (int)$t->kktp_nilai ?></span></td>
                                                <td class="text-center">
                                                    <button class="btn btn-xs btn-outline-danger" onclick="hapusTp(<?= (int)$t->id ?>)" title="Hapus">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php elseif ($tab_aktif === 'nilai'): ?>
                        <form method="get" action="<?= base_url('rapormerdeka') ?>" class="form-row align-items-end mb-3">
                            <input type="hidden" name="tab" value="nilai">
                            <div class="col-md-4">
                                <label class="small font-weight-bold">Pilih Kelas / Rombel</label>
                                <select name="kelas" class="form-control form-control-sm">
                                    <?php foreach ($kelas_list as $k): ?>
                                        <option value="<?= (int)$k->id_kelas ?>" <?= (int)$k->id_kelas === (int)$id_kelas ? 'selected' : '' ?>>
                                            <?= html_escape($k->nama_kelas) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-5">
                                <label class="small font-weight-bold">Pilih Mata Pelajaran</label>
                                <select name="mapel" class="form-control form-control-sm">
                                    <?php foreach ($mapel_list as $m): ?>
                                        <option value="<?= (int)$m->id_mapel ?>" <?= (int)$m->id_mapel === (int)$id_mapel ? 'selected' : '' ?>>
                                            <?= html_escape($m->nama_mapel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button type="submit" class="btn btn-sm btn-primary btn-block"><i class="fas fa-filter mr-1"></i> Tampilkan</button>
                            </div>
                        </form>

                        <?php if (empty($tp_for_nilai)): ?>
                            <div class="alert alert-warning small">
                                <i class="fas fa-exclamation-triangle mr-1"></i>
                                Belum ada <strong>Tujuan Pembelajaran (TP)</strong> untuk mata pelajaran ini. Silakan tambahkan TP pada tab <strong>1. Bank TP &amp; KKTP</strong> terlebih dahulu agar deskripsi capaian dapat digenerate otomatis.
                            </div>
                        <?php endif; ?>

                        <form id="formNilaiBulk">
                            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                            <input type="hidden" name="id_kelas" value="<?= (int)$id_kelas ?>">
                            <input type="hidden" name="id_mapel" value="<?= (int)$id_mapel ?>">

                            <div class="table-responsive">
                                <table class="table table-bordered table-sm align-middle">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width:40px;">No</th>
                                            <th style="min-width:180px;">Nama Siswa</th>
                                            <?php foreach ($tp_for_nilai as $tpRow): ?>
                                                <th class="text-center" style="min-width:110px;" title="<?= html_escape($tpRow->deskripsi_tp) ?>">
                                                    <div><?= html_escape($tpRow->kode_tp) ?></div>
                                                    <div class="small font-weight-normal text-muted">Sumatif (KKTP <?= (int)$tpRow->kktp_nilai ?>)</div>
                                                </th>
                                            <?php endforeach; ?>
                                            <th class="text-center" style="width:90px;">SAS</th>
                                            <th class="text-center" style="width:90px;">Nilai Akhir</th>
                                            <th style="min-width:240px;">Deskripsi Capaian Otomatis</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($siswa_kelas)): ?>
                                            <tr><td colspan="<?= 5 + count($tp_for_nilai) ?>" class="text-center text-muted py-4">Tidak ada siswa di kelas terpilih.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($siswa_kelas as $idx => $s):
                                                $sid = (int)$s->id_siswa;
                                                $na = $nilai_akhir_map[$sid] ?? null;
                                            ?>
                                                <tr>
                                                    <td><?= $idx + 1 ?></td>
                                                    <td>
                                                        <input type="hidden" name="siswa_ids[]" value="<?= $sid ?>">
                                                        <div class="font-weight-bold"><?= html_escape($s->nama) ?></div>
                                                        <div class="small text-muted">NIS: <?= html_escape($s->nis ?: '-') ?></div>
                                                    </td>
                                                    <?php foreach ($tp_for_nilai as $tpRow):
                                                        $tpId = (int)$tpRow->id;
                                                        $nt = $nilai_tp_map[$sid][$tpId] ?? null;
                                                    ?>
                                                        <td class="text-center">
                                                            <input type="number" min="0" max="100" step="0.5"
                                                                   name="sumatif[<?= $sid ?>][<?= $tpId ?>]"
                                                                   value="<?= $nt && $nt->nilai_sumatif !== null ? (float)$nt->nilai_sumatif : '' ?>"
                                                                   class="form-control form-control-sm text-center"
                                                                   placeholder="0-100">
                                                        </td>
                                                    <?php endforeach; ?>
                                                    <td>
                                                        <input type="number" min="0" max="100" step="0.5"
                                                               name="sas[<?= $sid ?>]"
                                                               value="<?= $na && $na->nilai_sas !== null ? (float)$na->nilai_sas : '' ?>"
                                                               class="form-control form-control-sm text-center font-weight-bold"
                                                               placeholder="SAS">
                                                    </td>
                                                    <td class="text-center font-weight-bold text-teal">
                                                        <?= $na && $na->nilai_akhir !== null ? number_format((float)$na->nilai_akhir, 1) : '-' ?>
                                                    </td>
                                                    <td class="small">
                                                        <?php if ($na): ?>
                                                            <div class="text-success"><?= html_escape($na->deskripsi_tertinggi) ?></div>
                                                            <div class="text-muted mt-1"><?= html_escape($na->deskripsi_bimbingan) ?></div>
                                                        <?php else: ?>
                                                            <span class="text-muted font-italic">Otomatis terisi setelah disimpan</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (!empty($siswa_kelas)): ?>
                                <div class="text-right mt-2">
                                    <button type="submit" class="btn btn-teal btn-sm shadow-sm">
                                        <i class="fas fa-save mr-1"></i> Simpan Nilai &amp; Generate Deskripsi Otomatis
                                    </button>
                                </div>
                            <?php endif; ?>
                        </form>

                    <?php elseif ($tab_aktif === 'p5'): ?>
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <h6 class="font-weight-bold text-dark mb-2">Daftar Projek P5 / P5RA Semester Aktif</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover border">
                                        <thead class="thead-light">
                                            <tr>
                                                <th>Tema</th>
                                                <th>Judul Projek</th>
                                                <th>Tingkat / Fase</th>
                                                <th>Dimensi Profil</th>
                                                <th>Status</th>
                                                <th class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($projek_list)): ?>
                                                <tr><td colspan="6" class="text-center text-muted py-3">Belum ada projek P5/P5RA. Klik <strong>Tambah Projek P5/P5RA</strong>.</td></tr>
                                            <?php else: ?>
                                                <?php foreach ($projek_list as $p):
                                                    $dims = json_decode((string)$p->dimensi_json, true);
                                                    $dims = is_array($dims) ? $dims : [];
                                                ?>
                                                    <tr class="<?= (int)$p->id === (int)$id_projek ? 'table-active' : '' ?>">
                                                        <td><span class="badge badge-warning"><?= html_escape($p->tema) ?></span></td>
                                                        <td class="font-weight-bold"><?= html_escape($p->judul_projek) ?></td>
                                                        <td>Kls <?= html_escape($p->tingkat) ?> / Fase <?= html_escape($p->fase) ?></td>
                                                        <td class="small"><?= html_escape(implode(', ', $dims)) ?></td>
                                                        <td><span class="badge badge-info"><?= html_escape(ucfirst($p->status)) ?></span></td>
                                                        <td class="text-center">
                                                            <a href="<?= base_url('rapormerdeka?tab=p5&kelas=' . (int)$id_kelas . '&projek=' . (int)$p->id) ?>" class="btn btn-xs btn-teal">Nilai</a>
                                                            <button class="btn btn-xs btn-outline-danger" onclick="hapusProjek(<?= (int)$p->id ?>)"><i class="fas fa-trash"></i></button>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <?php if ($selected_projek && !empty($projekDimensi)): ?>
                            <hr>
                            <form method="get" action="<?= base_url('rapormerdeka') ?>" class="form-row align-items-end mb-3">
                                <input type="hidden" name="tab" value="p5">
                                <input type="hidden" name="projek" value="<?= (int)$id_projek ?>">
                                <div class="col-md-5">
                                    <label class="small font-weight-bold">Pilih Kelas untuk Penilaian Rubrik: <?= html_escape($selected_projek->judul_projek) ?></label>
                                    <select name="kelas" class="form-control form-control-sm">
                                        <?php foreach ($kelas_list as $k): ?>
                                            <option value="<?= (int)$k->id_kelas ?>" <?= (int)$k->id_kelas === (int)$id_kelas ? 'selected' : '' ?>>
                                                <?= html_escape($k->nama_kelas) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-sm btn-primary btn-block">Muat Kelas</button>
                                </div>
                                <div class="col-md-5 text-right small text-muted">
                                    <strong>Rubrik:</strong> BB = Belum Berkembang | MB = Mulai Berkembang | BSH = Berkembang Sesuai Harapan | SB = Sangat Berkembang
                                </div>
                            </form>

                            <form id="formP5Bulk">
                                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                <input type="hidden" name="id_projek" value="<?= (int)$id_projek ?>">
                                <input type="hidden" name="id_kelas" value="<?= (int)$id_kelas ?>">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-sm align-middle">
                                        <thead class="thead-light">
                                            <tr>
                                                <th style="width:40px;">No</th>
                                                <th style="min-width:180px;">Nama Siswa</th>
                                                <?php foreach ($projekDimensi as $dim): ?>
                                                    <th class="small text-center" style="min-width:130px;"><?= html_escape($dim) ?></th>
                                                <?php endforeach; ?>
                                                <th style="min-width:220px;">Catatan Proses</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($siswa_kelas as $idx => $s):
                                                $sid = (int)$s->id_siswa;
                                                $firstNote = '';
                                                if (!empty($p5_nilai_map[$sid])) {
                                                    $firstRow = reset($p5_nilai_map[$sid]);
                                                    $firstNote = $firstRow ? (string)$firstRow->catatan_proses : '';
                                                }
                                            ?>
                                                <tr>
                                                    <td><?= $idx + 1 ?></td>
                                                    <td class="font-weight-bold">
                                                        <input type="hidden" name="siswa_ids[]" value="<?= $sid ?>">
                                                        <?= html_escape($s->nama) ?>
                                                    </td>
                                                    <?php foreach ($projekDimensi as $dim):
                                                        $cur = isset($p5_nilai_map[$sid][$dim]) ? (string)$p5_nilai_map[$sid][$dim]->capaian : 'BSH';
                                                    ?>
                                                        <td>
                                                            <select name="capaian[<?= $sid ?>][<?= html_escape($dim) ?>]" class="form-control form-control-sm">
                                                                <?php foreach (['BB', 'MB', 'BSH', 'SB'] as $opt): ?>
                                                                    <option value="<?= $opt ?>" <?= $cur === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </td>
                                                    <?php endforeach; ?>
                                                    <td>
                                                        <input type="text" name="catatan[<?= $sid ?>]" value="<?= html_escape($firstNote) ?>"
                                                               class="form-control form-control-sm" placeholder="Catatan perkembangan projek...">
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <?php if (!empty($siswa_kelas)): ?>
                                    <div class="text-right mt-2">
                                        <button type="submit" class="btn btn-teal btn-sm shadow-sm">
                                            <i class="fas fa-save mr-1"></i> Simpan Penilaian Rubrik P5 / P5RA
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>

                    <?php elseif ($tab_aktif === 'cetak'): ?>
                        <form method="get" action="<?= base_url('rapormerdeka') ?>" class="form-row align-items-end mb-3">
                            <input type="hidden" name="tab" value="cetak">
                            <div class="col-md-5">
                                <label class="small font-weight-bold">Pilih Kelas untuk Cetak Rapor</label>
                                <select name="kelas" class="form-control form-control-sm">
                                    <?php foreach ($kelas_list as $k): ?>
                                        <option value="<?= (int)$k->id_kelas ?>" <?= (int)$k->id_kelas === (int)$id_kelas ? 'selected' : '' ?>>
                                            <?= html_escape($k->nama_kelas) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-primary btn-block">Tampilkan</button>
                            </div>
                        </form>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:45px;">No</th>
                                        <th>NIS / NISN</th>
                                        <th>Nama Siswa</th>
                                        <th class="text-right">Cetak Dokumen Rapor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($siswa_kelas as $idx => $s): ?>
                                        <tr>
                                            <td><?= $idx + 1 ?></td>
                                            <td class="small"><?= html_escape(($s->nis ?: '-') . ' / ' . ($s->nisn ?: '-')) ?></td>
                                            <td class="font-weight-bold"><?= html_escape($s->nama) ?></td>
                                            <td class="text-right">
                                                <a href="<?= base_url('rapormerdeka/cetak_intrakurikuler/' . (int)$s->id_siswa) ?>" target="_blank" class="btn btn-xs btn-teal mr-1">
                                                    <i class="fas fa-print mr-1"></i> Rapor Intrakurikuler
                                                </a>
                                                <a href="<?= base_url('rapormerdeka/cetak_p5/' . (int)$s->id_siswa) ?>" target="_blank" class="btn btn-xs btn-outline-primary">
                                                    <i class="fas fa-award mr-1"></i> Rapor Projek P5/P5RA
                                                </a>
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
    </section>
</div>

<!-- Modal Tambah TP & KKTP -->
<div class="modal fade" id="modalTp" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formTp" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-bullseye mr-2"></i>Tambah Tujuan Pembelajaran (TP) &amp; KKTP</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Mata Pelajaran</label>
                        <select name="id_mapel" class="form-control form-control-sm" required>
                            <?php foreach ($mapel_list as $m): ?>
                                <option value="<?= (int)$m->id_mapel ?>"><?= html_escape($m->nama_mapel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label class="small font-weight-bold">Tingkat</label>
                        <input type="text" name="tingkat" class="form-control form-control-sm" value="7" required>
                    </div>
                    <div class="form-group col-md-2">
                        <label class="small font-weight-bold">Fase</label>
                        <select name="fase" class="form-control form-control-sm">
                            <?php foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $f): ?>
                                <option value="<?= $f ?>" <?= $f === 'D' ? 'selected' : '' ?>>Fase <?= $f ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label class="small font-weight-bold">Kode TP</label>
                        <input type="text" name="kode_tp" class="form-control form-control-sm" placeholder="TP-1" required>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Deskripsi Tujuan Pembelajaran (TP)</label>
                    <textarea name="deskripsi_tp" rows="3" class="form-control form-control-sm" placeholder="Contoh: Menganalisis struktur teks laporan hasil observasi secara sistematis dan kritis" required></textarea>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Interval KKTP Minimal (0-100)</label>
                        <input type="number" name="kktp_nilai" min="0" max="100" value="75" class="form-control form-control-sm" required>
                    </div>
                    <div class="form-group col-md-8">
                        <label class="small font-weight-bold">Deskripsi Kriteria Ketercapaian (Opsional)</label>
                        <input type="text" name="kktp_deskripsi" class="form-control form-control-sm" placeholder="Mis. Mampu menjawab minimal 3 dari 4 indikator rubrik">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal btn-sm">Simpan TP</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Projek P5/P5RA -->
<div class="modal fade" id="modalProjek" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formProjek" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-project-diagram mr-2"></i>Tambah Projek P5 / P5RA</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-5">
                        <label class="small font-weight-bold">Tema Projek</label>
                        <select name="tema" class="form-control form-control-sm">
                            <?php foreach ($temaStandar as $tm): ?>
                                <option value="<?= html_escape($tm) ?>"><?= html_escape($tm) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-2">
                        <label class="small font-weight-bold">Tingkat</label>
                        <input type="text" name="tingkat" class="form-control form-control-sm" value="7">
                    </div>
                    <div class="form-group col-md-2">
                        <label class="small font-weight-bold">Fase</label>
                        <select name="fase" class="form-control form-control-sm">
                            <?php foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $f): ?>
                                <option value="<?= $f ?>" <?= $f === 'D' ? 'selected' : '' ?>>Fase <?= $f ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label class="small font-weight-bold">Koordinator</label>
                        <select name="koordinator_guru_id" class="form-control form-control-sm">
                            <option value="">-- Pilih Guru --</option>
                            <?php foreach ($guru_list as $g): ?>
                                <option value="<?= (int)$g->id_guru ?>"><?= html_escape($g->nama_guru) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Judul Projek</label>
                    <input type="text" name="judul_projek" class="form-control form-control-sm" placeholder="Contoh: Sampahku Tanggung Jawabku — Ekosistem Hijau Sekolah" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Deskripsi Singkat Projek</label>
                    <textarea name="deskripsi_projek" rows="2" class="form-control form-control-sm" placeholder="Tujuan dan aktivitas utama projek..."></textarea>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold d-block">Pilih Dimensi Profil Pelajar Pancasila / P5RA (Minimal 2)</label>
                    <div class="row">
                        <?php foreach ($dimensiStandar as $idx => $d): ?>
                            <div class="col-md-6">
                                <div class="custom-control custom-checkbox mb-1">
                                    <input type="checkbox" class="custom-control-input" id="dim_<?= $idx ?>" name="dimensi[]" value="<?= html_escape($d) ?>" <?= $idx < 3 ? 'checked' : '' ?>>
                                    <label class="custom-control-label small" for="dim_<?= $idx ?>"><?= html_escape($d) ?></label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Simpan Projek</button>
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
        fetch(url, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.csrf_hash) csrfHash = res.csrf_hash;
                alert(res.message || 'Selesai.');
                if (res.status) window.location.reload();
            })
            .catch(() => alert('Gagal terhubung ke server.'));
    }

    const fTp = document.getElementById('formTp');
    if (fTp) fTp.addEventListener('submit', e => { e.preventDefault(); postForm('<?= base_url("rapormerdeka/save_tp") ?>', fTp); });

    const fNilai = document.getElementById('formNilaiBulk');
    if (fNilai) fNilai.addEventListener('submit', e => { e.preventDefault(); postForm('<?= base_url("rapormerdeka/save_nilai_bulk") ?>', fNilai); });

    const fProj = document.getElementById('formProjek');
    if (fProj) fProj.addEventListener('submit', e => { e.preventDefault(); postForm('<?= base_url("rapormerdeka/save_projek") ?>', fProj); });

    const fP5 = document.getElementById('formP5Bulk');
    if (fP5) fP5.addEventListener('submit', e => { e.preventDefault(); postForm('<?= base_url("rapormerdeka/save_p5_nilai_bulk") ?>', fP5); });

    window.hapusTp = function(id) {
        if (!confirm('Hapus Tujuan Pembelajaran ini beserta nilainya?')) return;
        const fd = new FormData();
        fd.append('id', id);
        fd.append(csrfName, csrfHash);
        fetch('<?= base_url("rapormerdeka/delete_tp") ?>', { method: 'POST', body: fd })
            .then(r => r.json()).then(res => { if (res.status) window.location.reload(); });
    };

    window.hapusProjek = function(id) {
        if (!confirm('Hapus Projek P5/P5RA ini beserta seluruh nilai rubriknya?')) return;
        const fd = new FormData();
        fd.append('id', id);
        fd.append(csrfName, csrfHash);
        fetch('<?= base_url("rapormerdeka/delete_projek") ?>', { method: 'POST', body: fd })
            .then(r => r.json()).then(res => { if (res.status) window.location.reload(); });
    };
})();
</script>
