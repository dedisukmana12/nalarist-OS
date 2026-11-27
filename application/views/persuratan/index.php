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
                        <i class="fas fa-envelope-open-text text-teal mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-md-5 text-md-right mt-2 mt-md-0">
                    <?php if (!empty($can_manage)): ?>
                        <button class="btn btn-teal btn-sm shadow-sm mr-1" data-toggle="modal" data-target="#modalSurat">
                            <i class="fas fa-plus-circle mr-1"></i> Catat Surat Baru
                        </button>
                        <button class="btn btn-outline-primary btn-sm shadow-sm" data-toggle="modal" data-target="#modalTemplate">
                            <i class="fas fa-magic mr-1"></i> Buat Surat Otomatis
                        </button>
                    <?php endif; ?>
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
                        <span class="info-box-icon bg-teal"><i class="fas fa-paper-plane"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Surat Keluar (<?= (int)$tahun_aktif ?>)</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['surat_keluar'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-info"><i class="fas fa-inbox"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Surat Masuk (<?= (int)$tahun_aktif ?>)</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['surat_masuk'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-warning text-white"><i class="fas fa-share-square"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Disposisi Berjalan</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['disposisi_aktif'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="info-box shadow-sm border-0">
                        <span class="info-box-icon bg-success"><i class="fas fa-check-double"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted small font-weight-bold">Disposisi Tuntas</span>
                            <span class="info-box-number text-lg"><?= number_format((int)($stats['disposisi_selesai'] ?? 0)) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="card card-teal card-outline card-tabs shadow-sm">
                <div class="card-header p-0 pt-1 border-bottom-0 d-flex justify-content-between align-items-center flex-wrap pr-3">
                    <ul class="nav nav-tabs">
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'keluar' ? 'active' : '' ?>" href="<?= base_url('persuratan?tab=keluar&tahun=' . (int)$tahun_aktif) ?>">
                                <i class="fas fa-paper-plane mr-1"></i> Agenda Surat Keluar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'masuk' ? 'active' : '' ?>" href="<?= base_url('persuratan?tab=masuk&tahun=' . (int)$tahun_aktif) ?>">
                                <i class="fas fa-inbox mr-1"></i> Agenda Surat Masuk
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold <?= $tab_aktif === 'disposisi' ? 'active' : '' ?>" href="<?= base_url('persuratan?tab=disposisi&tahun=' . (int)$tahun_aktif) ?>">
                                <i class="fas fa-share-square mr-1"></i> Lembar Disposisi
                            </a>
                        </li>
                    </ul>
                    <form method="get" action="<?= base_url('persuratan') ?>" class="form-inline py-1">
                        <input type="hidden" name="tab" value="<?= html_escape($tab_aktif) ?>">
                        <input type="text" name="q" value="<?= html_escape($search_q) ?>" class="form-control form-control-sm mr-1" placeholder="Cari nomor / perihal...">
                        <button type="submit" class="btn btn-xs btn-outline-secondary">Cari</button>
                    </form>
                </div>

                <div class="card-body">
                    <?php if ($tab_aktif === 'keluar' || $tab_aktif === 'masuk'):
                        $rows = $tab_aktif === 'keluar' ? $surat_keluar : $surat_masuk;
                    ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:45px;">No</th>
                                        <th>Nomor Surat</th>
                                        <th>Tanggal</th>
                                        <th><?= $tab_aktif === 'keluar' ? 'Tujuan' : 'Pengirim' ?></th>
                                        <th>Perihal</th>
                                        <th>Sifat</th>
                                        <th>Status</th>
                                        <th class="text-right" style="width:180px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($rows)): ?>
                                        <tr><td colspan="8" class="text-center text-muted py-4">Belum ada catatan surat pada tab ini.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($rows as $idx => $s): ?>
                                            <tr>
                                                <td><?= $idx + 1 ?></td>
                                                <td><code><?= html_escape($s->nomor_surat) ?></code></td>
                                                <td class="small"><?= html_escape($s->tanggal_surat) ?></td>
                                                <td><?= html_escape($s->pengirim_tujuan) ?></td>
                                                <td class="font-weight-bold"><?= html_escape($s->perihal) ?></td>
                                                <td><span class="badge badge-secondary"><?= html_escape(ucfirst($s->sifat)) ?></span></td>
                                                <td><span class="badge badge-info"><?= html_escape(ucfirst($s->status)) ?></span></td>
                                                <td class="text-right">
                                                    <a href="<?= base_url('persuratan/cetak/' . (int)$s->id) ?>" target="_blank" class="btn btn-xs btn-teal" title="Cetak & QR Verifikasi">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                    <?php if (!empty($can_manage)): ?>
                                                        <button class="btn btn-xs btn-outline-warning" onclick="bukaDisposisi(<?= (int)$s->id ?>, '<?= html_escape(addslashes($s->nomor_surat . ' — ' . $s->perihal)) ?>')" title="Terbitkan Disposisi">
                                                            <i class="fas fa-share"></i>
                                                        </button>
                                                        <button class="btn btn-xs btn-outline-danger" onclick="hapusSurat(<?= (int)$s->id ?>)" title="Hapus">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover table-sm align-middle">
                                <thead class="thead-light">
                                    <tr>
                                        <th style="width:45px;">No</th>
                                        <th>Nomor &amp; Perihal Surat</th>
                                        <th>Diteruskan Kepada</th>
                                        <th>Instruksi Pimpinan</th>
                                        <th>Batas Waktu</th>
                                        <th>Status</th>
                                        <th class="text-right">Tindak Lanjut</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($disposisi_list)): ?>
                                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada lembar disposisi.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($disposisi_list as $idx => $d): ?>
                                            <tr>
                                                <td><?= $idx + 1 ?></td>
                                                <td>
                                                    <code><?= html_escape($d->nomor_surat) ?></code>
                                                    <div class="small font-weight-bold"><?= html_escape($d->perihal) ?></div>
                                                </td>
                                                <td>
                                                    <div><?= html_escape($d->kepada_jabatan) ?></div>
                                                    <?php if (!empty($d->nama_penerima)): ?>
                                                        <div class="small text-muted"><?= html_escape($d->nama_penerima) ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="small"><?= html_escape($d->instruksi) ?></td>
                                                <td class="small"><?= html_escape($d->batas_waktu ?: '-') ?></td>
                                                <td>
                                                    <?php $cls = $d->status_tindak_lanjut === 'selesai' ? 'success' : ($d->status_tindak_lanjut === 'diproses' ? 'warning' : 'secondary'); ?>
                                                    <span class="badge badge-<?= $cls ?>"><?= html_escape(ucfirst($d->status_tindak_lanjut)) ?></span>
                                                </td>
                                                <td class="text-right">
                                                    <?php if ($d->status_tindak_lanjut !== 'selesai'): ?>
                                                        <button class="btn btn-xs btn-success" onclick="selesaikanDisposisi(<?= (int)$d->id ?>)">
                                                            <i class="fas fa-check mr-1"></i> Tandai Selesai
                                                        </button>
                                                    <?php else: ?>
                                                        <span class="small text-muted"><?= html_escape($d->catatan_pelaksana ?: 'Tuntas') ?></span>
                                                    <?php endif; ?>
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

<!-- Modal Catat Surat Baru -->
<div class="modal fade" id="modalSurat" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formSurat" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-teal text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-envelope mr-2"></i>Catat Surat Masuk / Keluar</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-row">
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Jenis Agenda</label>
                        <select name="jenis" id="suratJenis" class="form-control form-control-sm">
                            <option value="keluar">Surat Keluar</option>
                            <option value="masuk">Surat Masuk</option>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Klasifikasi Arsip</label>
                        <select name="kode_klasifikasi" id="suratKlasifikasi" class="form-control form-control-sm">
                            <?php foreach ($klasifikasi_list as $kl): ?>
                                <option value="<?= html_escape($kl->kode) ?>"><?= html_escape($kl->kode . ' — ' . $kl->nama_klasifikasi) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-4">
                        <label class="small font-weight-bold">Tanggal Surat</label>
                        <input type="date" name="tanggal_surat" value="<?= date('Y-m-d') ?>" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Nomor Surat <span class="text-muted">(kosongkan untuk otomatis saat Surat Keluar)</span></label>
                        <input type="text" name="nomor_surat" id="suratNomor" class="form-control form-control-sm" placeholder="<?= html_escape($next_nomor['nomor_surat'] ?? '') ?>">
                    </div>
                    <div class="form-group col-md-3">
                        <label class="small font-weight-bold">Sifat Surat</label>
                        <select name="sifat" class="form-control form-control-sm">
                            <option value="biasa">Biasa</option>
                            <option value="penting">Penting</option>
                            <option value="segera">Segera</option>
                            <option value="rahasia">Rahasia</option>
                        </select>
                    </div>
                    <div class="form-group col-md-3">
                        <label class="small font-weight-bold">Link Lampiran (Opsional)</label>
                        <input type="url" name="file_lampiran_url" class="form-control form-control-sm" placeholder="https://drive.google.com/...">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Pengirim / Tujuan Instansi</label>
                        <input type="text" name="pengirim_tujuan" class="form-control form-control-sm" required placeholder="Contoh: Kemenag / Dinas Pendidikan / Orang Tua Siswa">
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Perihal Surat</label>
                        <input type="text" name="perihal" class="form-control form-control-sm" required placeholder="Perihal utama surat">
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Isi / Ringkasan Surat</label>
                    <textarea name="isi_surat_html" rows="4" class="form-control form-control-sm" placeholder="Tuliskan isi surat atau ringkasan pokok..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-teal btn-sm">Simpan ke Buku Agenda</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Generator Surat Otomatis -->
<div class="modal fade" id="modalTemplate" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form id="formTemplate" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-magic mr-2"></i>Generator Surat Resmi Otomatis + QR Verifikasi</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label class="small font-weight-bold">Pilih Template Surat</label>
                    <select name="id_template" class="form-control form-control-sm" required>
                        <?php foreach ($template_list as $tpl): ?>
                            <option value="<?= (int)$tpl->id ?>"><?= html_escape($tpl->nama_template . ' (' . $tpl->kode_klasifikasi . ')') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Pilih Siswa Terkait (untuk Surat Siswa)</label>
                        <select name="id_siswa" class="form-control form-control-sm">
                            <option value="">-- Tidak dipilih --</option>
                            <?php foreach ($siswa_list as $sw): ?>
                                <option value="<?= (int)$sw->id_siswa ?>"><?= html_escape($sw->nama . ' (' . ($sw->nis ?: '-') . ')') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group col-md-6">
                        <label class="small font-weight-bold">Pilih Guru Terkait (untuk Surat Tugas)</label>
                        <select name="id_guru" class="form-control form-control-sm">
                            <option value="">-- Tidak dipilih --</option>
                            <?php foreach ($guru_list as $gr): ?>
                                <option value="<?= (int)$gr->id_guru ?>"><?= html_escape($gr->nama_guru) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Keterangan / Agenda Tambahan</label>
                    <textarea name="keterangan_tambahan" rows="3" class="form-control form-control-sm" placeholder="Contoh: Rapat Sosialisasi Program Semester Genap, Sabtu 5 Desember 2026 pukul 08.00 WIB di Aula"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary btn-sm">Generate &amp; Cetak Surat</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Disposisi -->
<div class="modal fade" id="modalDisposisi" tabindex="-1">
    <div class="modal-dialog">
        <form id="formDisposisi" class="modal-content">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
            <input type="hidden" name="id_surat" id="dispIdSurat" value="0">
            <div class="modal-header bg-warning">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-share-square mr-2"></i>Lembar Disposisi Digital</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light border small mb-2" id="dispSuratLabel"></div>
                <div class="form-group">
                    <label class="small font-weight-bold">Diteruskan Kepada (Jabatan / Unit)</label>
                    <input type="text" name="kepada_jabatan" class="form-control form-control-sm" placeholder="Contoh: Waka Kurikulum / Waka Kesiswaan / Bendahara" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Personil Penerima (Opsional)</label>
                    <select name="kepada_guru_id" class="form-control form-control-sm">
                        <option value="">-- Pilih Guru / Staf --</option>
                        <?php foreach ($guru_list as $gr): ?>
                            <option value="<?= (int)$gr->id_guru ?>"><?= html_escape($gr->nama_guru) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Instruksi / Catatan Pimpinan</label>
                    <textarea name="instruksi" rows="3" class="form-control form-control-sm" required placeholder="Mohon ditindaklanjuti dan dilaporkan hasilnya..."></textarea>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Batas Waktu Tindak Lanjut</label>
                    <input type="date" name="batas_waktu" class="form-control form-control-sm">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning btn-sm font-weight-bold">Kirim Disposisi</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const csrfName = '<?= $csrfName ?>';
    let csrfHash = '<?= $csrfHash ?>';

    function postForm(url, formEl, onSuccess) {
        const fd = new FormData(formEl);
        fd.set(csrfName, csrfHash);
        fetch(url, { method: 'POST', body: fd })
            .then(r => r.json())
            .then(res => {
                if (res.csrf_hash) csrfHash = res.csrf_hash;
                alert(res.message || 'Selesai.');
                if (res.status) {
                    if (onSuccess) onSuccess(res);
                    else window.location.reload();
                }
            })
            .catch(() => alert('Gagal terhubung ke server.'));
    }

    const fSurat = document.getElementById('formSurat');
    if (fSurat) fSurat.addEventListener('submit', e => { e.preventDefault(); postForm('<?= base_url("persuratan/save_surat") ?>', fSurat); });

    const fTpl = document.getElementById('formTemplate');
    if (fTpl) fTpl.addEventListener('submit', e => {
        e.preventDefault();
        postForm('<?= base_url("persuratan/generate_from_template") ?>', fTpl, res => {
            if (res.cetak_url) window.open(res.cetak_url, '_blank');
            window.location.reload();
        });
    });

    const fDisp = document.getElementById('formDisposisi');
    if (fDisp) fDisp.addEventListener('submit', e => { e.preventDefault(); postForm('<?= base_url("persuratan/save_disposisi") ?>', fDisp); });

    window.bukaDisposisi = function(id, label) {
        document.getElementById('dispIdSurat').value = id;
        document.getElementById('dispSuratLabel').innerText = label;
        $('#modalDisposisi').modal('show');
    };

    window.hapusSurat = function(id) {
        if (!confirm('Hapus surat ini dari buku agenda?')) return;
        const fd = new FormData();
        fd.append('id', id);
        fd.append(csrfName, csrfHash);
        fetch('<?= base_url("persuratan/delete_surat") ?>', { method: 'POST', body: fd })
            .then(r => r.json()).then(res => { if (res.status) window.location.reload(); });
    };

    window.selesaikanDisposisi = function(id) {
        const catatan = prompt('Catatan tindak lanjut (opsional):', 'Telah ditindaklanjuti sesuai instruksi.');
        if (catatan === null) return;
        const fd = new FormData();
        fd.append('id', id);
        fd.append('status_tindak_lanjut', 'selesai');
        fd.append('catatan_pelaksana', catatan);
        fd.append(csrfName, csrfHash);
        fetch('<?= base_url("persuratan/update_disposisi") ?>', { method: 'POST', body: fd })
            .then(r => r.json()).then(res => { if (res.status) window.location.reload(); });
    };
})();
</script>
