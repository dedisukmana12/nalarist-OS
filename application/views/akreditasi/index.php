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
                        <i class="fas fa-shield-alt text-teal mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-md-5 text-md-right mt-2 mt-md-0">
                    <button class="btn btn-teal btn-sm shadow-sm mr-1" data-toggle="modal" data-target="#modalBukti">
                        <i class="fas fa-plus-circle mr-1"></i> Tambah Bukti Fisik
                    </button>
                    <a href="<?= base_url('akreditasi/cetak_kesiapan?tahun=' . (int)$tahun_aktif) ?>" target="_blank" class="btn btn-outline-secondary btn-sm shadow-sm">
                        <i class="fas fa-print mr-1"></i> Cetak Rekap Visitasi
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Skor Kesiapan -->
            <div class="card card-teal card-outline shadow-sm mb-3">
                <div class="card-body py-3">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <div class="small text-muted font-weight-bold text-uppercase">Indeks Kesiapan Bukti Visitasi Akreditasi BAN-PDM (<?= (int)$tahun_aktif ?>)</div>
                            <div class="progress mt-2" style="height: 16px;">
                                <div class="progress-bar bg-teal font-weight-bold" style="width: <?= (float)$audit['skor_siap'] ?>%">
                                    <?= (float)$audit['skor_siap'] ?>%
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 text-md-right mt-2 mt-md-0">
                            <h3 class="m-0 font-weight-bold text-teal"><?= (int)$audit['siap_butir'] ?> / <?= (int)$audit['total_butir'] ?> <small class="text-muted" style="font-size:14px;">Butir Siap</small></h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Butir Akreditasi -->
            <div class="card shadow-sm">
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover table-sm mb-0 align-middle">
                        <thead class="thead-light">
                            <tr>
                                <th style="width:70px;">Kode</th>
                                <th>Komponen &amp; Indikator BAN-PDM</th>
                                <th class="text-center" style="width:150px;">Bukti Otomatis NOS</th>
                                <th>Bukti Fisik Terunggah</th>
                                <th class="text-center" style="width:110px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($audit['items'] as $it):
                                $bt = $it->butir;
                            ?>
                                <tr>
                                    <td><span class="badge badge-primary"><?= html_escape($bt->kode_butir) ?></span></td>
                                    <td>
                                        <div class="small text-muted"><?= html_escape($bt->komponen) ?></div>
                                        <div class="font-weight-bold"><?= html_escape($bt->indikator) ?></div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($it->auto_records > 0): ?>
                                            <a href="<?= base_url($bt->modul_sumber) ?>" class="badge badge-success"><?= (int)$it->auto_records ?> Rekam Data</a>
                                        <?php else: ?>
                                            <a href="<?= base_url($bt->modul_sumber) ?>" class="badge badge-light border">0 (Isi Modul)</a>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small">
                                        <?php if (empty($it->bukti_list)): ?>
                                            <span class="text-muted font-italic">Belum ada tautan dokumen tambahan</span>
                                        <?php else: ?>
                                            <?php foreach ($it->bukti_list as $bk): ?>
                                                <div class="mb-1">
                                                    <i class="fas fa-file-alt text-teal mr-1"></i>
                                                    <?php if (!empty($bk->tautan_url)): ?>
                                                        <a href="<?= html_escape($bk->tautan_url) ?>" target="_blank" rel="noopener"><?= html_escape($bk->judul_dokumen) ?></a>
                                                    <?php else: ?>
                                                        <?= html_escape($bk->judul_dokumen) ?>
                                                    <?php endif; ?>
                                                    <span class="badge badge-<?= $bk->status_verifikasi === 'terverifikasi' ? 'success' : 'warning' ?> ml-1"><?= html_escape($bk->status_verifikasi) ?></span>
                                                    <?php if ($bk->status_verifikasi !== 'terverifikasi'): ?>
                                                        <button class="btn btn-xs btn-link text-success p-0 ml-1" onclick="verifBukti(<?= (int)$bk->id ?>)" title="Verifikasi"><i class="fas fa-check"></i></button>
                                                    <?php endif; ?>
                                                    <button class="btn btn-xs btn-link text-danger p-0 ml-1" onclick="hapusBukti(<?= (int)$bk->id ?>)" title="Hapus"><i class="fas fa-times"></i></button>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge badge-<?= $it->is_ready ? 'success' : 'warning' ?>"><?= $it->is_ready ? 'SIAP' : 'PERLU LENGKAPI' ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Tambah Bukti Fisik -->
<div class="modal fade" id="modalBukti" tabindex="-1">
    <div class="modal-dialog">
        <form id="formBukti" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <input type="hidden" name="tahun" value="<?= (int)$tahun_aktif ?>">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold">Tambah Bukti Fisik Akreditasi</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Butir Instrumen BAN-PDM</label>
                    <select name="id_butir" class="form-control form-control-sm" required>
                        <?php foreach ($audit['items'] as $it): ?>
                            <option value="<?= (int)$it->butir->id ?>"><?= html_escape($it->butir->kode_butir . ' — ' . $it->butir->indikator) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Judul Dokumen Bukti Fisik</label><input type="text" name="judul_dokumen" class="form-control form-control-sm" required placeholder="Contoh: SK Tim Pengembang Kurikulum & Foto Visitasi"></div>
                <div class="form-group"><label class="small font-weight-bold">Tautan Google Drive / Dokumen Digital</label><input type="url" name="tautan_url" class="form-control form-control-sm" placeholder="https://drive.google.com/..."></div>
                <div class="form-group"><label class="small font-weight-bold">Catatan</label><input type="text" name="catatan" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal btn-sm">Simpan Bukti</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const csrfName = '<?= $csrfName ?>';
    let csrfHash = '<?= $csrfHash ?>';
    const fBk = document.getElementById('formBukti');
    if (fBk) fBk.addEventListener('submit', e => {
        e.preventDefault();
        const fd = new FormData(fBk); fd.set(csrfName, csrfHash);
        fetch('<?= base_url("akreditasi/save_bukti") ?>', { method: 'POST', body: fd }).then(r => r.json()).then(res => {
            if (res.csrf_hash) csrfHash = res.csrf_hash;
            alert(res.message || 'Selesai.');
            if (res.status) window.location.reload();
        });
    });
    window.verifBukti = id => {
        const fd = new FormData(); fd.append('id', id); fd.append(csrfName, csrfHash);
        fetch('<?= base_url("akreditasi/verifikasi_bukti") ?>', { method: 'POST', body: fd }).then(() => window.location.reload());
    };
    window.hapusBukti = id => {
        if (!confirm('Hapus bukti fisik ini?')) return;
        const fd = new FormData(); fd.append('id', id); fd.append(csrfName, csrfHash);
        fetch('<?= base_url("akreditasi/delete_bukti") ?>', { method: 'POST', body: fd }).then(() => window.location.reload());
    };
})();
</script>
