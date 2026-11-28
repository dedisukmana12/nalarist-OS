<?php
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$fmtRp = function ($n) { return 'Rp ' . number_format((int)$n, 0, ',', '.'); };
?>
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-md-8">
                    <h1 class="m-0 font-weight-bold text-dark">
                        <i class="fas fa-chart-line text-teal mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-md-4 text-md-right mt-2 mt-md-0">
                    <a href="<?= base_url('app/eksekutif') ?>" class="btn btn-xs btn-teal mr-1"><i class="fas fa-bolt mr-1"></i> Tampilan Modern</a>
                    <a href="<?= base_url('rapormerdeka') ?>" class="btn btn-xs btn-outline-teal mr-1">Rapor Merdeka</a>
                    <a href="<?= base_url('keuanganinstitusi') ?>" class="btn btn-xs btn-outline-primary mr-1">RKAS/BKU</a>
                    <a href="<?= base_url('sdmgtk') ?>" class="btn btn-xs btn-outline-secondary">SDM GTK</a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Executive KPI Row 1 -->
            <div class="row">
                <div class="col-lg-3 col-sm-6">
                    <div class="small-box bg-teal shadow-sm">
                        <div class="inner">
                            <h3><?= number_format((int)($kpis['total_siswa'] ?? 0)) ?></h3>
                            <p>Peserta Didik Aktif</p>
                        </div>
                        <div class="icon"><i class="fas fa-user-graduate"></i></div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="small-box bg-info shadow-sm">
                        <div class="inner">
                            <h3><?= (int)($kpis['gtk_hadir_hari_ini'] ?? 0) ?> <small style="font-size:16px;">/ <?= (int)(($kpis['total_guru'] ?? 0) + ($kpis['total_tendik'] ?? 0)) ?></small></h3>
                            <p>Kehadiran GTK Hari Ini</p>
                        </div>
                        <div class="icon"><i class="fas fa-user-tie"></i></div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="small-box bg-success shadow-sm">
                        <div class="inner">
                            <h3><?= number_format((float)($kpis['rata_nilai_rm'] ?? 0), 1) ?></h3>
                            <p>Rata-Rata Nilai Merdeka (<?= (int)($kpis['projek_p5'] ?? 0) ?> Projek P5)</p>
                        </div>
                        <div class="icon"><i class="fas fa-award"></i></div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="small-box bg-danger shadow-sm">
                        <div class="inner">
                            <h3><?= count($ews_radar) ?></h3>
                            <p>Siswa Terdeteksi Radar EWS</p>
                        </div>
                        <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
                    </div>
                </div>
            </div>

            <!-- Executive KPI Row 2 -->
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-primary"><i class="fas fa-wallet"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text small text-muted font-weight-bold">Saldo Kas Institusi</span>
                            <span class="info-box-number"><?= $fmtRp($kpis['saldo_institusi'] ?? 0) ?></span>
                            <span class="small text-muted">Serapan RKAS: <?= $kpis['serapan_rkas'] ?? 0 ?>%</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-warning text-white"><i class="fas fa-book-reader"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text small text-muted font-weight-bold">Remedial Berjalan</span>
                            <span class="info-box-number"><?= number_format((int)($kpis['remedial_aktif'] ?? 0)) ?></span>
                            <span class="small text-muted">TP Bimbingan: <?= (int)($kpis['tp_perlu_bimbingan'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-purple"><i class="fas fa-hands-helping"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text small text-muted font-weight-bold">Kasus BK Aktif</span>
                            <span class="info-box-number"><?= number_format((int)($kpis['bk_aktif'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-secondary"><i class="fas fa-share-square"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text small text-muted font-weight-bold">Disposisi Surat Aktif</span>
                            <span class="info-box-number"><?= number_format((int)($kpis['disposisi_aktif'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- EWS Radar & Tindak Lanjut -->
            <div class="row">
                <div class="col-lg-7">
                    <div class="card card-danger card-outline shadow-sm">
                        <div class="card-header">
                            <h3 class="card-title font-weight-bold"><i class="fas fa-radar mr-1"></i> Early Warning System (EWS) — Prioritas Intervensi Siswa</h3>
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-hover table-sm mb-0 align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Siswa &amp; Kelas</th>
                                        <th>Sinyal Risiko Lintas Modul</th>
                                        <th class="text-center">Skor</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($ews_radar)): ?>
                                        <tr>
                                            <td colspan="4" class="text-center text-muted py-4">
                                                <i class="fas fa-check-circle text-success fa-2x d-block mb-2"></i>
                                                Tidak ada siswa dengan sinyal risiko kritis saat ini.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($ews_radar as $ew):
                                            $badge = $ew->level_risiko === 'kritis' ? 'danger' : ($ew->level_risiko === 'sedang' ? 'warning' : 'info');
                                        ?>
                                            <tr>
                                                <td>
                                                    <strong><?= html_escape($ew->nama_siswa) ?></strong>
                                                    <div class="small text-muted"><?= html_escape($ew->nama_kelas) ?></div>
                                                </td>
                                                <td class="small"><?= html_escape($ew->sinyal_text) ?></td>
                                                <td class="text-center">
                                                    <span class="badge badge-<?= $badge ?>"><?= (int)$ew->skor_risiko ?> (<?= strtoupper($ew->level_risiko) ?>)</span>
                                                </td>
                                                <td class="text-right">
                                                    <button class="btn btn-xs btn-outline-danger" onclick='bukaIntervensi(<?= json_encode($ew) ?>)'>
                                                        <i class="fas fa-first-aid mr-1"></i> Intervensi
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

                <div class="col-lg-5">
                    <div class="card card-teal card-outline shadow-sm">
                        <div class="card-header">
                            <h3 class="card-title font-weight-bold"><i class="fas fa-clipboard-list mr-1"></i> Log Tindak Lanjut Intervensi EWS</h3>
                        </div>
                        <div class="card-body p-0 table-responsive">
                            <table class="table table-hover table-sm mb-0 align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Siswa &amp; PIC</th>
                                        <th>Rencana Intervensi</th>
                                        <th class="text-right">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($intervensi_list)): ?>
                                        <tr><td colspan="3" class="text-center text-muted py-4">Belum ada log tindak lanjut intervensi.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($intervensi_list as $iv): ?>
                                            <tr>
                                                <td class="small">
                                                    <strong><?= html_escape($iv->nama_siswa ?? '-') ?></strong>
                                                    <div class="text-muted"><?= html_escape($iv->penanggung_jawab) ?></div>
                                                </td>
                                                <td class="small"><?= html_escape($iv->rencana_intervensi) ?></td>
                                                <td class="text-right">
                                                    <?php if ($iv->status !== 'selesai'): ?>
                                                        <button class="btn btn-xs btn-success" onclick="selesaiIntervensi(<?= (int)$iv->id ?>)">Tuntas</button>
                                                    <?php else: ?>
                                                        <span class="badge badge-success">Selesai</span>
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
        </div>
    </section>
</div>

<!-- Modal Intervensi EWS -->
<div class="modal fade" id="modalIntervensi" tabindex="-1">
    <div class="modal-dialog">
        <form id="formIntervensi" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <input type="hidden" name="id_siswa" id="ewsSiswaId">
            <input type="hidden" name="level_risiko" id="ewsLevel">
            <input type="hidden" name="ringkasan_sinyal" id="ewsSinyal">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title font-weight-bold">Tindak Lanjut Intervensi: <span id="ewsNama"></span></h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small" id="ewsSinyalBox"></div>
                <div class="form-group">
                    <label class="small font-weight-bold">Penanggung Jawab (PIC)</label>
                    <input type="text" name="penanggung_jawab" value="Wali Kelas & Guru BK" class="form-control form-control-sm" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Rencana Intervensi / Pendampingan</label>
                    <textarea name="rencana_intervensi" rows="3" class="form-control form-control-sm" required placeholder="Contoh: Home visit orang tua, penjadwalan remedial intensif, dan pendampingan konseling BK"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger btn-sm">Simpan Rencana</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const csrfName = '<?= $csrfName ?>';
    let csrfHash = '<?= $csrfHash ?>';

    window.bukaIntervensi = function(ew) {
        document.getElementById('ewsSiswaId').value = ew.id_siswa;
        document.getElementById('ewsLevel').value = ew.level_risiko;
        document.getElementById('ewsSinyal').value = ew.sinyal_text;
        document.getElementById('ewsNama').innerText = ew.nama_siswa;
        document.getElementById('ewsSinyalBox').innerText = 'Sinyal Terdeteksi: ' + ew.sinyal_text;
        $('#modalIntervensi').modal('show');
    };

    const fIv = document.getElementById('formIntervensi');
    if (fIv) fIv.addEventListener('submit', e => {
        e.preventDefault();
        const fd = new FormData(fIv);
        fd.set(csrfName, csrfHash);
        fetch('<?= base_url("eksekutif/save_intervensi") ?>', { method: 'POST', body: fd })
            .then(r => r.json()).then(res => {
                if (res.csrf_hash) csrfHash = res.csrf_hash;
                alert(res.message || 'Selesai.');
                if (res.status) window.location.reload();
            });
    });

    window.selesaiIntervensi = function(id) {
        const fd = new FormData();
        fd.append('id', id);
        fd.append('status', 'selesai');
        fd.append(csrfName, csrfHash);
        fetch('<?= base_url("eksekutif/update_intervensi") ?>', { method: 'POST', body: fd })
            .then(r => r.json()).then(res => { if (res.status) window.location.reload(); });
    };
})();
</script>
