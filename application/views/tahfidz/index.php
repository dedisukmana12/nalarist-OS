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
                        <i class="fas fa-quran text-teal mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-md-5 text-md-right mt-2 mt-md-0">
                    <button class="btn btn-teal btn-sm shadow-sm" data-toggle="modal" data-target="#modalSetoran">
                        <i class="fas fa-plus-circle mr-1"></i> Catat Setoran Hafalan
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
                        <span class="info-box-icon bg-teal"><i class="fas fa-book-open"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Total Setoran Semester</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['total_setoran'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-star"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Predikat Mumtaz</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['total_mumtaz'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-users"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Siswa Aktif Setoran</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['santri_aktif'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-warning text-white"><i class="fas fa-heart"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Jurnal Karakter (<?= html_escape($tanggal_aktif) ?>)</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['pemb_hari_ini'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-teal card-outline card-tabs shadow-sm">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs">
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'setoran' ? 'active' : '' ?>" href="<?= base_url('tahfidz?tab=setoran') ?>">
                                <i class="fas fa-book-reader mr-1"></i> Mutaba'ah Setoran Tahfidz
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'pembiasaan' ? 'active' : '' ?>" href="<?= base_url('tahfidz?tab=pembiasaan&kelas=' . (int)$id_kelas . '&tanggal=' . urlencode($tanggal_aktif)) ?>">
                                <i class="fas fa-check-double mr-1"></i> Jurnal Pembiasaan Karakter Harian
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <?php if ($tab_aktif === 'setoran'): ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th>Tanggal</th>
                                        <th>Nama Siswa / Santri</th>
                                        <th>Jenis</th>
                                        <th>Juz &amp; Surah / Ayat</th>
                                        <th>Predikat</th>
                                        <th>Penguji</th>
                                        <th class="text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($setoran_list)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada catatan setoran tahfidz pada semester aktif.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($setoran_list as $st): ?>
                                            <tr>
                                                <td class="small"><?= html_escape($st->tanggal) ?></td>
                                                <td class="font-weight-bold"><?= html_escape($st->nama_siswa ?? '-') ?></td>
                                                <td><span class="badge badge-<?= $st->jenis === 'ziyadah' ? 'teal' : ($st->jenis === 'murojaah' ? 'info' : 'warning') ?>"><?= ucfirst($st->jenis) ?></span></td>
                                                <td><strong>Juz <?= (int)$st->juz ?></strong> — QS. <?= html_escape($st->surah) ?> (<?= (int)$st->ayat_mulai ?>–<?= (int)$st->ayat_selesai ?>)</td>
                                                <td><span class="badge badge-<?= $st->predikat === 'Mumtaz' ? 'success' : 'secondary' ?>"><?= html_escape($st->predikat) ?></span></td>
                                                <td class="small"><?= html_escape($st->nama_penguji ?: '-') ?></td>
                                                <td class="text-right">
                                                    <a href="<?= base_url('tahfidz/cetak_rapor/' . (int)$st->id_siswa) ?>" target="_blank" class="btn btn-xs btn-outline-teal" title="Cetak Rapor Tahfidz"><i class="fas fa-print"></i></a>
                                                    <button class="btn btn-xs btn-outline-danger" onclick="hapusSetoran(<?= (int)$st->id ?>)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php else: ?>
                        <form method="get" action="<?= base_url('tahfidz') ?>" class="form-row align-items-end mb-3">
                            <input type="hidden" name="tab" value="pembiasaan">
                            <div class="col-md-4">
                                <label class="small font-weight-bold">Kelas</label>
                                <select name="kelas" class="form-control form-control-sm">
                                    <?php foreach ($kelas_list as $k): ?><option value="<?= (int)$k->id_kelas ?>" <?= (int)$k->id_kelas === (int)$id_kelas ? 'selected' : '' ?>><?= html_escape($k->nama_kelas) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="small font-weight-bold">Tanggal</label>
                                <input type="date" name="tanggal" value="<?= html_escape($tanggal_aktif) ?>" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary btn-block">Muat</button></div>
                        </form>

                        <form id="formPembiasaan">
                            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                            <input type="hidden" name="id_kelas" value="<?= (int)$id_kelas ?>">
                            <input type="hidden" name="tanggal" value="<?= html_escape($tanggal_aktif) ?>">
                            <div class="table-responsive">
                                <table class="table table-bordered table-sm align-middle">
                                    <thead class="thead-light">
                                        <tr>
                                            <th>Nama Siswa</th>
                                            <th class="text-center">Dhuha</th>
                                            <th class="text-center">Berjamaah</th>
                                            <th class="text-center">Tadarus / Literasi</th>
                                            <th class="text-center">Infaq / Peduli</th>
                                            <th class="text-center">Adab &amp; Disiplin</th>
                                            <th>Catatan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($siswa_kelas as $s):
                                            $sid = (int)$s->id_siswa;
                                            $pb = $pembiasaan_map[$sid] ?? null;
                                        ?>
                                            <tr>
                                                <td class="font-weight-bold"><input type="hidden" name="siswa_ids[]" value="<?= $sid ?>"><?= html_escape($s->nama) ?></td>
                                                <td class="text-center"><input type="checkbox" name="dhuha[<?= $sid ?>]" value="1" <?= ($pb && $pb->sholat_dhuha) ? 'checked' : '' ?>></td>
                                                <td class="text-center"><input type="checkbox" name="jamaah[<?= $sid ?>]" value="1" <?= ($pb && $pb->sholat_berjamaah) ? 'checked' : '' ?>></td>
                                                <td class="text-center"><input type="checkbox" name="tadarus[<?= $sid ?>]" value="1" <?= ($pb && $pb->tadarus_literasi) ? 'checked' : '' ?>></td>
                                                <td class="text-center"><input type="checkbox" name="infaq[<?= $sid ?>]" value="1" <?= ($pb && $pb->infaq_peduli) ? 'checked' : '' ?>></td>
                                                <td class="text-center"><input type="checkbox" name="adab[<?= $sid ?>]" value="1" <?= (!$pb || $pb->adab_disiplin) ? 'checked' : '' ?>></td>
                                                <td><input type="text" name="catatan[<?= $sid ?>]" value="<?= html_escape($pb->catatan ?? '') ?>" class="form-control form-control-sm"></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php if (!empty($siswa_kelas)): ?>
                                <div class="text-right mt-2"><button type="submit" class="btn btn-teal btn-sm"><i class="fas fa-save mr-1"></i> Simpan Jurnal Pembiasaan</button></div>
                            <?php endif; ?>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Setoran -->
<div class="modal fade" id="modalSetoran" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formSetoran" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold">Catat Setoran Tahfidz / Tahsin</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Siswa / Santri</label>
                        <select name="id_siswa" class="form-control form-control-sm" required>
                            <?php foreach ($all_siswa as $sw): ?><option value="<?= (int)$sw->id_siswa ?>"><?= html_escape($sw->nama . ' (' . ($sw->nis ?: '-') . ')') ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-3"><label class="small font-weight-bold">Tanggal</label><input type="date" name="tanggal" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required></div>
                    <div class="form-group col-md-3">
                        <label class="small font-weight-bold">Jenis</label>
                        <select name="jenis" class="form-control form-control-sm">
                            <option value="ziyadah">Ziyadah (Hafalan Baru)</option>
                            <option value="murojaah">Murojaah (Mengulang)</option>
                            <option value="tahsin">Tahsin (Tajwid/Bacaan)</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-2"><label class="small font-weight-bold">Juz</label><input type="number" name="juz" min="1" max="30" value="30" class="form-control form-control-sm"></div>
                    <div class="form-group col-md-4"><label class="small font-weight-bold">Nama Surah</label><input type="text" name="surah" class="form-control form-control-sm" placeholder="An-Naba" required></div>
                    <div class="form-group col-md-3"><label class="small font-weight-bold">Ayat Mulai</label><input type="number" name="ayat_mulai" min="1" value="1" class="form-control form-control-sm"></div>
                    <div class="form-group col-md-3"><label class="small font-weight-bold">Ayat Selesai</label><input type="number" name="ayat_selesai" min="1" value="15" class="form-control form-control-sm"></div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-5">
                        <label class="small font-weight-bold">Predikat</label>
                        <select name="predikat" class="form-control form-control-sm">
                            <option value="Mumtaz">Mumtaz (Sangat Lancar)</option>
                            <option value="Jayyid Jiddan" selected>Jayyid Jiddan (Lancar)</option>
                            <option value="Jayyid">Jayyid (Cukup Lancar)</option>
                            <option value="Perlu Pembinaan">Perlu Pembinaan</option>
                        </select>
                    </div>
                    <div class="form-group col-md-7">
                        <label class="small font-weight-bold">Ustadz / Guru Penguji</label>
                        <select name="id_guru_penguji" class="form-control form-control-sm">
                            <option value="">-- Pilih Penguji --</option>
                            <?php foreach ($guru_list as $g): ?><option value="<?= (int)$g->id_guru ?>"><?= html_escape($g->nama_guru) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group"><label class="small font-weight-bold">Catatan Tajwid / Makhorijul Huruf</label><input type="text" name="catatan_ustadz" class="form-control form-control-sm"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal btn-sm">Simpan Setoran</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const csrfName = '<?= $csrfName ?>';
    let csrfHash = '<?= $csrfHash ?>';
    function postForm(url, el) {
        const fd = new FormData(el);
        fd.set(csrfName, csrfHash);
        fetch(url, { method: 'POST', body: fd }).then(r => r.json()).then(res => {
            if (res.csrf_hash) csrfHash = res.csrf_hash;
            alert(res.message || 'Selesai.');
            if (res.status) window.location.reload();
        });
    }
    const fSet = document.getElementById('formSetoran');
    if (fSet) fSet.addEventListener('submit', e => { e.preventDefault(); postForm('<?= base_url("tahfidz/save_setoran") ?>', fSet); });
    const fPemb = document.getElementById('formPembiasaan');
    if (fPemb) fPemb.addEventListener('submit', e => { e.preventDefault(); postForm('<?= base_url("tahfidz/save_pembiasaan_bulk") ?>', fPemb); });
    window.hapusSetoran = id => {
        if (!confirm('Hapus catatan setoran ini?')) return;
        const fd = new FormData(); fd.append('id', id); fd.append(csrfName, csrfHash);
        fetch('<?= base_url("tahfidz/delete_setoran") ?>', { method: 'POST', body: fd }).then(r => r.json()).then(res => { if (res.status) window.location.reload(); });
    };
})();
</script>
