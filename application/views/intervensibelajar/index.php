<?php
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-md-7">
                    <h1 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-book-reader text-teal mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-md-5 text-md-right mt-2 mt-md-0">
                    <button class="btn btn-outline-warning btn-sm shadow-sm mr-1" onclick="pullRemedial()">
                        <i class="fas fa-magic mr-1"></i> Auto-Deteksi Remedial
                    </button>
                    <button class="btn btn-teal btn-sm shadow-sm" data-toggle="modal" data-target="#modalProgram">
                        <i class="fas fa-plus-circle mr-1"></i> Tambah Remedial / Pengayaan
                    </button>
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
                        <span class="info-box-icon bg-info"><i class="fas fa-brain"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Profil Diagnostik Terisi</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['total_diagnostik'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-warning text-white"><i class="fas fa-hourglass-half"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Remedial Berjalan</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['remedial_aktif'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Remedial Tuntas</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['remedial_tuntas'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-teal"><i class="fas fa-rocket"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Peserta Pengayaan</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['total_pengayaan'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="card card-teal card-outline card-tabs shadow-sm">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs">
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'diagnostik' ? 'active' : '' ?>" href="<?= base_url('intervensibelajar?tab=diagnostik&kelas=' . (int)$id_kelas) ?>">
                                <i class="fas fa-brain mr-1"></i> 1. Asesmen Diagnostik &amp; Diferensiasi
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'remedial' ? 'active' : '' ?>" href="<?= base_url('intervensibelajar?tab=remedial') ?>">
                                <i class="fas fa-tools mr-1"></i> 2. Program Remedial
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'pengayaan' ? 'active' : '' ?>" href="<?= base_url('intervensibelajar?tab=pengayaan') ?>">
                                <i class="fas fa-rocket mr-1"></i> 3. Program Pengayaan
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <?php if ($tab_aktif === 'diagnostik'): ?>
                        <form method="get" action="<?= base_url('intervensibelajar') ?>" class="form-row align-items-end mb-3">
                            <input type="hidden" name="tab" value="diagnostik">
                            <div class="col-md-4">
                                <label class="small font-weight-bold">Pilih Kelas / Rombel</label>
                                <select name="kelas" class="form-control form-control-sm">
                                    <?php foreach ($kelas_list as $k): ?>
                                        <option value="<?= (int)$k->id_kelas ?>" <?= (int)$k->id_kelas === (int)$id_kelas ? 'selected' : '' ?>><?= html_escape($k->nama_kelas) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-primary btn-block">Muat Kelas</button>
                            </div>
                        </form>

                        <form id="formDiagBulk">
                            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                            <input type="hidden" name="id_kelas" value="<?= (int)$id_kelas ?>">
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm align-middle">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width:40px;">No</th>
                                            <th>Nama Siswa</th>
                                            <th style="width:150px;">Gaya Belajar</th>
                                            <th style="width:165px;">Kesiapan Belajar</th>
                                            <th>Minat / Bakat</th>
                                            <th>Strategi Diferensiasi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($siswa_kelas)): ?>
                                            <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada siswa di kelas terpilih.</td></tr>
                                        <?php else: ?>
                                            <?php foreach ($siswa_kelas as $idx => $s):
                                                $sid = (int)$s->id_siswa;
                                                $dg = $diag_map[$sid] ?? null;
                                            ?>
                                                <tr>
                                                    <td><?= $idx + 1 ?></td>
                                                    <td class="font-weight-bold">
                                                        <input type="hidden" name="siswa_ids[]" value="<?= $sid ?>">
                                                        <?= html_escape($s->nama) ?>
                                                    </td>
                                                    <td>
                                                        <select name="gaya_belajar[<?= $sid ?>]" class="form-control form-control-sm">
                                                            <?php foreach (['Visual', 'Auditori', 'Kinestetik', 'Campuran'] as $opt): ?>
                                                                <option value="<?= $opt ?>" <?= ($dg && $dg->gaya_belajar === $opt) ? 'selected' : '' ?>><?= $opt ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                    <td>
                                                        <select name="kesiapan_belajar[<?= $sid ?>]" class="form-control form-control-sm">
                                                            <?php foreach (['Perlu Bimbingan', 'Cukup Siap', 'Sangat Siap'] as $opt): ?>
                                                                <option value="<?= $opt ?>" <?= ($dg && $dg->kesiapan_belajar === $opt) ? 'selected' : '' ?>><?= $opt ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                    <td><input type="text" name="minat_bakat[<?= $sid ?>]" value="<?= html_escape($dg->minat_bakat ?? '') ?>" class="form-control form-control-sm" placeholder="Sains / Seni / Tahfidz"></td>
                                                    <td><input type="text" name="catatan_diferensiasi[<?= $sid ?>]" value="<?= html_escape($dg->catatan_diferensiasi ?? '') ?>" class="form-control form-control-sm" placeholder="Contoh: Gunakan infografis & tutor sebaya"></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (!empty($siswa_kelas)): ?>
                                <div class="text-right mt-2">
                                    <button type="submit" class="btn btn-teal btn-sm shadow-sm">
                                        <i class="fas fa-save mr-1"></i> Simpan Profil Diagnostik Kelas
                                    </button>
                                </div>
                            <?php endif; ?>
                        </form>

                    <?php else:
                        $rows = $tab_aktif === 'remedial' ? $remedial_list : $pengayaan_list;
                    ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Siswa &amp; Kelas</th>
                                        <th>Mata Pelajaran</th>
                                        <th>Bentuk Layanan &amp; Jadwal</th>
                                        <th class="text-center">Awal / Target</th>
                                        <th class="text-center">Nilai Akhir</th>
                                        <th>Status</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rows)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data pada tab ini.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($rows as $r): ?>
                                            <tr>
                                                <td><strong><?= html_escape($r->nama_siswa ?? '-') ?></strong><div class="small text-muted"><?= html_escape($r->nama_kelas ?? '-') ?></div></td>
                                                <td class="small font-weight-bold"><?= html_escape($r->nama_mapel ?? '-') ?><div class="text-muted font-weight-normal"><?= html_escape($r->sumber_nilai) ?></div></td>
                                                <td class="small"><?= html_escape($r->bentuk_layanan) ?><div class="text-muted">Jadwal: <?= html_escape($r->jadwal_pelaksanaan ?: '-') ?></div></td>
                                                <td class="text-center small"><?= $r->nilai_awal !== null ? (float)$r->nilai_awal : '-' ?> / <strong><?= (float)$r->kktp_target ?></strong></td>
                                                <td class="text-center font-weight-bold text-teal"><?= $r->nilai_akhir !== null ? (float)$r->nilai_akhir : '-' ?></td>
                                                <td><span class="badge badge-<?= $r->status === 'tuntas' ? 'success' : ($r->status === 'proses' ? 'warning' : 'secondary') ?>"><?= ucfirst($r->status) ?></span></td>
                                                <td class="text-right">
                                                    <button class="btn btn-xs btn-teal" onclick="inputHasil(<?= (int)$r->id ?>, <?= (float)($r->nilai_akhir ?? $r->kktp_target) ?>)">Input Hasil</button>
                                                    <button class="btn btn-xs btn-outline-danger" onclick="hapusProgram(<?= (int)$r->id ?>)"><i class="fas fa-trash"></i></button>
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

<!-- Modal Tambah Remedial / Pengayaan -->
<div class="modal fade" id="modalProgram" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formProgram" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold">Tambah Jadwal Remedial / Pengayaan</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Jenis Program</label>
                        <select name="jenis" class="form-control form-control-sm">
                            <option value="remedial">Remedial (Perbaikan)</option>
                            <option value="pengayaan">Pengayaan (Pendalaman)</option>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Kelas</label>
                        <select name="id_kelas" class="form-control form-control-sm" required>
                            <?php foreach ($kelas_list as $k): ?><option value="<?= (int)$k->id_kelas ?>"><?= html_escape($k->nama_kelas) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Mata Pelajaran</label>
                        <select name="id_mapel" class="form-control form-control-sm" required>
                            <?php foreach ($mapel_list as $m): ?><option value="<?= (int)$m->id_mapel ?>"><?= html_escape($m->nama_mapel) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Peserta Didik</label>
                        <select name="id_siswa" class="form-control form-control-sm" required>
                            <?php foreach ($all_siswa as $sw): ?><option value="<?= (int)$sw->id_siswa ?>"><?= html_escape($sw->nama . ' (' . ($sw->nis ?: '-') . ')') ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3"><label class="small font-weight-bold">Nilai Awal</label><input type="number" step="0.5" name="nilai_awal" class="form-control form-control-sm" placeholder="60"></div>
                    <div class="form-group col-md-3"><label class="small font-weight-bold">Target KKTP</label><input type="number" step="0.5" name="kktp_target" value="75" class="form-control form-control-sm"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-8"><label class="small font-weight-bold">Bentuk Layanan</label><input type="text" name="bentuk_layanan" value="Bimbingan Perorangan & Tugas Ulang" class="form-control form-control-sm"></div>
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Jadwal Pelaksanaan</label><input type="date" name="jadwal_pelaksanaan" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal btn-sm">Simpan Program</button>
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

    const fDiag = document.getElementById('formDiagBulk');
    if (fDiag) fDiag.addEventListener('submit', e => { e.preventDefault(); postForm('<?= base_url("intervensibelajar/save_diagnostik_bulk") ?>', fDiag); });

    const fProg = document.getElementById('formProgram');
    if (fProg) fProg.addEventListener('submit', e => { e.preventDefault(); postForm('<?= base_url("intervensibelajar/save_program") ?>', fProg); });

    window.pullRemedial = () => {
        const kktp = prompt('Masukkan ambang KKTP default untuk auto-deteksi dari Rapor Merdeka:', '75');
        if (kktp === null) return;
        postData('<?= base_url("intervensibelajar/pull_remedial") ?>', { kktp });
    };
    window.inputHasil = (id, defVal) => {
        const nilai = prompt('Masukkan Nilai Hasil Perbaikan / Pengayaan (0-100):', defVal);
        if (nilai === null) return;
        const cat = prompt('Catatan guru (opsional):', 'Telah menyelesaikan tugas perbaikan dengan baik.');
        postData('<?= base_url("intervensibelajar/update_hasil") ?>', { id, nilai_akhir: nilai, catatan_guru: cat || '' });
    };
    window.hapusProgram = id => { if (confirm('Hapus data program ini?')) postData('<?= base_url("intervensibelajar/delete_program") ?>', { id }); };
})();
</script>
