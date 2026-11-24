<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();

$namaHari = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <!-- Header Bar -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Generator Jadwal Pelajaran (Anti-Bentrok)</h1>
                    <p class="text-muted small mb-0">Mesin penjadwalan otomatis cerdas dengan deteksi bentrok guru &amp; rombel real-time</p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('jadwalgenerator/cetak_induk') ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-print mr-1"></i> Cetak Jadwal Induk
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#modalBebanMapel">
                        <i class="fas fa-book-open mr-1"></i> Beban JP Mapel (Kurikulum)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info" data-toggle="modal" data-target="#modalConfigSekolah">
                        <i class="fas fa-school mr-1"></i> Jam Sekolah &amp; Hari (<?= $config->jml_jam_hari ?> Jam / <?= $config->durasi_mapel_menit ?>m)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-warning" data-toggle="modal" data-target="#modalSlotGuru">
                        <i class="fas fa-user-clock mr-1"></i> Request Slot Guru (<?= count($availabilities) ?>)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="btnResetJadwal">
                        <i class="fas fa-trash-alt mr-1"></i> Kosongkan Jadwal
                    </button>
                    <button type="button" class="btn btn-sm btn-success shadow-sm font-weight-bold" id="btnTriggerGenerate">
                        <i class="fas fa-magic mr-1"></i> Generate / Kocok Ulang
                    </button>
                </div>
            </div>

            <!-- Conflict Notification Box -->
            <?php if ($conflicts['total_conflicts'] > 0): ?>
                <div class="alert alert-danger shadow-sm mb-3">
                    <div class="d-flex align-items-center mb-1">
                        <i class="fas fa-exclamation-triangle mr-2 fa-lg"></i>
                        <strong style="font-size: 1.05rem;">Terdeteksi <?= (int)$conflicts['total_conflicts'] ?> Jadwal Bentrok!</strong>
                    </div>
                    <ul class="mb-0 pl-3 small">
                        <?php foreach (array_slice($conflicts['conflicts'], 0, 5) as $c): ?>
                            <li><?= html_escape($c['pesan']) ?></li>
                        <?php endforeach; ?>
                        <?php if ($conflicts['total_conflicts'] > 5): ?>
                            <li><em>...dan <?= ($conflicts['total_conflicts'] - 5) ?> bentrok lainnya.</em></li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php else: ?>
                <div class="alert alert-success py-2 small mb-3 border-0 shadow-sm" style="background: #ecfdf5; color: #065f46;">
                    <i class="fas fa-check-circle text-success mr-1"></i>
                    <strong>Validasi Sukses:</strong> 0 bentrok guru &amp; 0 bentrok kelas terdeteksi pada seluruh rombel.
                </div>
            <?php endif; ?>

            <!-- Switcher Kelas & Navigasi -->
            <div class="card mb-3 no-print">
                <div class="card-body p-3 d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.75rem;">
                    <div class="d-flex align-items-center" style="gap: 0.75rem;">
                        <span class="font-weight-bold small text-muted text-uppercase">Pilih Kelas:</span>
                        <div class="btn-group btn-group-sm flex-wrap" role="group">
                            <?php foreach ($classes as $c): ?>
                                <a href="<?= base_url('jadwalgenerator?id_kelas=' . $c->id_kelas) ?>" 
                                   class="btn <?= (int)$id_kelas === (int)$c->id_kelas ? 'btn-primary' : 'btn-outline-secondary' ?>">
                                    <?= html_escape($c->nama_kelas) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div>
                        <span class="badge badge-light border nos-tabular px-2 py-1">
                            Tahun Ajaran <?= html_escape($tp_active->tahun ?? '2026/2027') ?> &bull; Semester <?= html_escape($smt_active->nama_smt ?? 'I') ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Visual Matriks Jadwal Pelajaran Kelas -->
            <div class="card">
                <div class="card-header font-weight-bold d-flex align-items-center justify-content-between">
                    <span>Matriks Jadwal Pelajaran: Kelas <?= !empty($classes) ? html_escape(array_column($classes, 'nama_kelas', 'id_kelas')[$id_kelas] ?? '-') : '-' ?></span>
                    <small class="text-muted">Senin s.d Sabtu (Jam ke-1 s.d ke-8)</small>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm text-center mb-0" style="font-size: 0.84rem;">
                            <thead class="thead-light">
                            <tr>
                                <th style="width: 70px;">Jam Ke</th>
                                <?php for ($h = 1; $h <= 6; $h++): ?>
                                    <th style="width: 15.5%;"><?= $namaHari[$h] ?></th>
                                <?php endfor; ?>
                            </tr>
                            </thead>
                            <tbody>
                            <?php for ($j = 1; $j <= 8; $j++): ?>
                                <tr>
                                    <td class="font-weight-bold bg-light nos-tabular align-middle">Jam <?= $j ?></td>
                                    <?php for ($h = 1; $h <= 6; $h++):
                                        $cell = $matrix[$h][$j] ?? null;
                                        $guru = ($cell && isset($teacher_map[$id_kelas][$cell->id_mapel])) ? $teacher_map[$id_kelas][$cell->id_mapel]['nama_guru'] : null;
                                        $isUpacara = ($h === 1 && $j === 1);
                                    ?>
                                        <td class="align-middle p-2 <?= $isUpacara ? 'bg-light text-muted' : ($cell ? 'bg-white' : 'text-muted') ?>" style="min-height: 54px;">
                                            <?php if ($isUpacara && !$cell): ?>
                                                <span class="badge badge-secondary mb-1">UPACARA</span>
                                                <small class="d-block text-muted">Upacara Bendera</small>
                                            <?php elseif ($cell): ?>
                                                <div class="font-weight-bold text-primary mb-1">
                                                    <?= html_escape($cell->nama_mapel) ?>
                                                </div>
                                                <small class="text-muted d-block" style="font-size: 0.72rem; line-height: 1.2;">
                                                    <i class="far fa-user mr-1"></i> <?= html_escape($guru ?: 'Guru Pengampu') ?>
                                                </small>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endfor; ?>
                                </tr>
                            <?php endfor; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Aturan & Preferensi Guru -->
<div class="modal fade" id="modalRuleJadwal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">Aturan &amp; Preferensi Jadwal Mengajar</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <!-- Form Tambah Rule -->
                <form id="formAddRule" class="p-3 bg-light rounded border mb-3">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <h6 class="font-weight-bold mb-2">Tambah Aturan Baru</h6>
                    <div class="form-row">
                        <div class="col-12 col-md-4 form-group mb-2">
                            <label class="small font-weight-bold">Guru Pengampu</label>
                            <select name="id_guru" class="form-control form-control-sm" required>
                                <option value="">-- Pilih Guru --</option>
                                <?php foreach ($gurus as $g): ?>
                                    <option value="<?= (int)$g->id_guru ?>"><?= html_escape($g->nama_guru) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 form-group mb-2">
                            <label class="small font-weight-bold">Jenis Aturan</label>
                            <select name="rule_type" class="form-control form-control-sm" required>
                                <option value="guru_hari_off">Tidak Boleh Mengajar di Hari Tertentu</option>
                                <option value="guru_max_jam_hari">Batas Maksimal Jam per Hari</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 form-group mb-2">
                            <label class="small font-weight-bold">Nilai / Hari</label>
                            <select name="target_value" class="form-control form-control-sm" required>
                                <option value="1">Senin</option>
                                <option value="2">Selasa</option>
                                <option value="3">Rabu</option>
                                <option value="4">Kamis</option>
                                <option value="5">Jumat</option>
                                <option value="6">Sabtu</option>
                            </select>
                        </div>
                    </div>
                    <div class="text-right">
                        <button type="submit" class="btn btn-xs btn-primary font-weight-bold" id="btnSaveRule">
                            <i class="fas fa-plus mr-1"></i> Tambah Preferensi
                        </button>
                    </div>
                </form>

                <!-- Daftar Rule Tersimpan -->
                <h6 class="font-weight-bold mb-2">Aturan Aktif:</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                        <tr>
                            <th>Guru</th>
                            <th>Aturan</th>
                            <th>Nilai</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($rules)): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3 small">Belum ada aturan preferensi khusus. Generator menggunakan aturan standar anti-bentrok.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rules as $r): ?>
                                <tr>
                                    <td class="font-weight-bold small"><?= html_escape($r->nama_guru ?: 'Semua Guru') ?></td>
                                    <td class="small"><?= html_escape($r->rule_type) ?></td>
                                    <td class="small"><?= html_escape($namaHari[$r->target_value] ?? $r->target_value) ?></td>
                                    <td class="text-right">
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-del-rule" data-id="<?= (int)$r->id ?>">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfigurasi Jam Sekolah & Hari Efektif -->
<div class="modal fade" id="modalConfigSekolah" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formConfigSekolah">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Konfigurasi Jam &amp; Hari Efektif KBM</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="font-weight-bold small">Hari Efektif Belajar (Pilih Hari KBM Sekolah)</label>
                        <?php 
                        $activeDays = array_map('intval', explode(',', $config->hari_aktif));
                        ?>
                        <div class="d-flex flex-wrap" style="gap: 0.75rem;">
                            <?php for ($d = 1; $d <= 6; $d++): ?>
                                <div class="custom-control custom-checkbox">
                                    <input type="checkbox" name="hari_aktif[]" class="custom-control-input" id="chkHari<?= $d ?>" value="<?= $d ?>" <?= in_array($d, $activeDays, true) ? 'checked' : '' ?>>
                                    <label class="custom-control-label small" for="chkHari<?= $d ?>"><?= $namaHari[$d] ?></label>
                                </div>
                            <?php endfor; ?>
                        </div>
                        <small class="text-muted d-block mt-1">Centang hari sekolah (Senin-Jumat untuk 5 hari kerja, atau Senin-Sabtu untuk 6 hari kerja).</small>
                    </div>

                    <div class="form-row">
                        <div class="col-6 form-group">
                            <label class="font-weight-bold small">Jam Mulai KBM (Masuk)</label>
                            <input type="time" name="jam_masuk" class="form-control" value="<?= html_escape($config->jam_masuk) ?>" required>
                        </div>
                        <div class="col-6 form-group">
                            <label class="font-weight-bold small">Durasi 1 JP (Menit)</label>
                            <input type="number" name="durasi_mapel_menit" class="form-control" min="20" max="90" value="<?= (int)$config->durasi_mapel_menit ?>" required>
                            <small class="text-muted">SD: 35m, SMP: 40m, SMA/SMK: 45m</small>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="col-4 form-group">
                            <label class="font-weight-bold small">Jumlah JP per Hari</label>
                            <input type="number" name="jml_jam_hari" class="form-control" min="4" max="12" value="<?= (int)$config->jml_jam_hari ?>" required>
                            <small class="text-muted">Senin - Kamis &amp; Sabtu</small>
                        </div>
                        <div class="col-4 form-group">
                            <label class="font-weight-bold small">Maks JP Hari Jumat</label>
                            <input type="number" name="jml_jam_jumat" class="form-control" min="3" max="8" value="<?= (int)($config->jml_jam_jumat ?? 5) ?>" required>
                            <small class="text-muted">Sebelum Sholat Jum'at</small>
                        </div>
                        <div class="col-4 form-group">
                            <label class="font-weight-bold small">Slot Istirahat</label>
                            <input type="text" name="istirahat_slots" class="form-control" placeholder="4:20,7:30" value="<?= html_escape($config->istirahat_slots) ?>">
                            <small class="text-muted">Format jam:durasi (4:20)</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveConfigSekolah">Simpan Konfigurasi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Beban JP Kurikulum (Mata Pelajaran) -->
<div class="modal fade" id="modalBebanMapel" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="formBebanMapel">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title font-weight-bold mb-0">Beban JP Mata Pelajaran (Kurikulum)</h5>
                        <small class="text-muted">Atur alokasi jam mingguan per mapel (misal 4 JP [2+2 di 2 hari berbeda] atau 2 JP [1 pertemuan])</small>
                    </div>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body p-0">
                    <div class="p-3 bg-light border-bottom d-flex align-items-center justify-content-between flex-wrap" style="gap: 0.5rem;">
                        <span class="small text-muted">
                            <i class="fas fa-info-circle mr-1 text-primary"></i>
                            Mapel <strong>4 JP (2+2)</strong> akan otomatis dipecah menjadi 2 kali pertemuan pada hari yang berbeda agar siswa tidak jenuh.
                        </span>
                        <button type="button" class="btn btn-xs btn-outline-danger" id="btnResetBobot">
                            <i class="fas fa-undo mr-1"></i> Reset Standar Kurikulum
                        </button>
                    </div>
                    <div class="table-responsive" style="max-height: 480px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="thead-light" style="position: sticky; top: 0; z-index: 2;">
                            <tr>
                                <th style="width: 50px;" class="text-center">#</th>
                                <th>Mata Pelajaran</th>
                                <th style="width: 100px;">Kode</th>
                                <th style="width: 220px;">Beban &amp; Alokasi Pertemuan</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($bobot_mapel as $idx => $bm): ?>
                                <tr>
                                    <td class="text-center align-middle small text-muted"><?= $idx + 1 ?></td>
                                    <td class="align-middle font-weight-bold small">
                                        <?= html_escape($bm->nama_mapel) ?>
                                        <input type="hidden" name="bobot[<?= $idx ?>][id_mapel]" value="<?= (int)$bm->id_mapel ?>">
                                    </td>
                                    <td class="align-middle small text-muted nos-tabular"><?= html_escape($bm->kode) ?></td>
                                    <td class="align-middle">
                                        <select name="bobot[<?= $idx ?>][alokasi_combo]" class="form-control form-control-sm select-alokasi" data-idx="<?= $idx ?>">
                                            <option value="4|2+2" <?= ($bm->beban_jp == 4 && $bm->alokasi_blok === '2+2') ? 'selected' : '' ?>>4 JP (2+2 JP di 2 Hari Berbeda)</option>
                                            <option value="4|4" <?= ($bm->beban_jp == 4 && $bm->alokasi_blok === '4') ? 'selected' : '' ?>>4 JP (1 Hari Blok Penuh 4 JP)</option>
                                            <option value="3|2+1" <?= ($bm->beban_jp == 3 && $bm->alokasi_blok === '2+1') ? 'selected' : '' ?>>3 JP (2+1 JP di 2 Hari Berbeda)</option>
                                            <option value="3|3" <?= ($bm->beban_jp == 3 && $bm->alokasi_blok === '3') ? 'selected' : '' ?>>3 JP (1 Hari Blok 3 JP)</option>
                                            <option value="2|2" <?= ($bm->beban_jp == 2 && $bm->alokasi_blok === '2') ? 'selected' : '' ?>>2 JP (1 Hari Blok 2 JP)</option>
                                            <option value="1|1" <?= ($bm->beban_jp == 1 && $bm->alokasi_blok === '1') ? 'selected' : '' ?>>1 JP (1 Hari 1 JP)</option>
                                        </select>
                                        <input type="hidden" name="bobot[<?= $idx ?>][beban_jp]" id="jp_<?= $idx ?>" value="<?= (int)$bm->beban_jp ?>">
                                        <input type="hidden" name="bobot[<?= $idx ?>][alokasi_blok]" id="blok_<?= $idx ?>" value="<?= html_escape($bm->alokasi_blok) ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary" id="btnSaveBobot">
                        <i class="fas fa-save mr-1"></i> Simpan Beban Mapel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Request Slot / Ketersediaan Guru (Mengajar di Sekolah Lain) -->
<div class="modal fade" id="modalSlotGuru" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold">Request Slot &amp; Ketersediaan Guru</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 small mb-3">
                    <i class="fas fa-info-circle mr-1"></i>
                    Catat hari atau jam di mana guru <strong>berhalangan hadir</strong> (misalnya karena mengajar di sekolah/kampus lain, tugas dinas, atau cuti berkala). Mesin generator otomatis tidak akan menempatkan jadwal pada slot tersebut.
                </div>

                <!-- Form Tambah Slot Request -->
                <form id="formAddAvailability" class="p-3 bg-light rounded border mb-3">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                    <h6 class="font-weight-bold mb-2">Tambah Slot Berhalangan Guru:</h6>
                    <div class="form-row">
                        <div class="col-12 col-md-4 form-group mb-2">
                            <label class="small font-weight-bold">Pilih Guru</label>
                            <select name="id_guru" class="form-control form-control-sm" required>
                                <option value="">-- Pilih Guru --</option>
                                <?php foreach ($gurus as $g): ?>
                                    <option value="<?= (int)$g->id_guru ?>"><?= html_escape($g->nama_guru) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-3 form-group mb-2">
                            <label class="small font-weight-bold">Hari Berhalangan</label>
                            <select name="id_hari" class="form-control form-control-sm" required>
                                <?php for ($h = 1; $h <= 6; $h++): ?>
                                    <option value="<?= $h ?>"><?= $namaHari[$h] ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-2 form-group mb-2">
                            <label class="small font-weight-bold">Jam Ke</label>
                            <select name="jam_ke" class="form-control form-control-sm">
                                <option value="">Seharian Penuh</option>
                                <?php for ($j = 1; $j <= (int)$config->jml_jam_hari; $j++): ?>
                                    <option value="<?= $j ?>">Jam <?= $j ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-3 form-group mb-2">
                            <label class="small font-weight-bold">Alasan / Catatan</label>
                            <input type="text" name="alasan" class="form-control form-control-sm" placeholder="Mis. Mengajar di SMA Negeri 1...">
                        </div>
                    </div>
                    <div class="text-right">
                        <button type="submit" class="btn btn-xs btn-warning font-weight-bold" id="btnSaveAvail">
                            <i class="fas fa-plus mr-1"></i> Simpan Slot Berhalangan
                        </button>
                    </div>
                </form>

                <!-- Daftar Slot Request Tersimpan -->
                <h6 class="font-weight-bold mb-2">Daftar Slot Berhalangan Aktif:</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                        <tr>
                            <th>Guru Pengampu</th>
                            <th>Hari</th>
                            <th>Waktu / Jam</th>
                            <th>Alasan</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($availabilities)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3 small">Belum ada guru yang mengajukan slot berhalangan. Semua guru dianggap siap mengajar penuh.</td></tr>
                        <?php else: ?>
                            <?php foreach ($availabilities as $av): ?>
                                <tr>
                                    <td class="font-weight-bold small"><?= html_escape($av->nama_guru) ?></td>
                                    <td class="small"><?= $namaHari[$av->id_hari] ?? $av->id_hari ?></td>
                                    <td class="small">
                                        <?= !empty($av->jam_ke) ? 'Jam ke-' . (int)$av->jam_ke : '<span class="badge badge-secondary">Seharian Penuh</span>' ?>
                                    </td>
                                    <td class="small text-muted font-italic"><?= html_escape($av->alasan ?: '-') ?></td>
                                    <td class="text-right">
                                        <button type="button" class="btn btn-xs btn-outline-danger btn-del-avail" data-id="<?= (int)$av->id ?>">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
$(function () {
    var base_url = '<?= base_url() ?>';
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';
    function getCookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }
    function csrfObj() {
        var o = {};
        o[CSRF_NAME] = getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH;
        return o;
    }

    // Combo Change untuk Beban JP
    $(document).on('change', '.select-alokasi', function () {
        var idx = $(this).data('idx');
        var val = $(this).val();
        var parts = val.split('|');
        if (parts.length === 2) {
            $('#jp_' + idx).val(parts[0]);
            $('#blok_' + idx).val(parts[1]);
        }
    });

    // Simpan Beban JP Mapel
    $('#formBebanMapel').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH });
        var $b = $('#btnSaveBobot').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...');
        $.post(base_url + 'jadwalgenerator/save_bobot', fd, function (res) {
            $b.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Beban Mapel');
            if (res && res.status) {
                Swal.fire('Berhasil!', res.message, 'success').then(function () {
                    location.reload();
                });
            } else {
                showDangerToast((res && res.message) || 'Gagal menyimpan.');
            }
        }, 'json').fail(function () {
            $b.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Beban Mapel');
            showDangerToast('Gagal terhubung ke server.');
        });
    });

    // Reset Beban JP Mapel
    $('#btnResetBobot').on('click', function () {
        Swal.fire({
            title: 'Reset Beban JP?',
            text: 'Kembalikan beban JP semua mapel ke standar kurikulum (4 JP [2+2] untuk mapel utama & 2 JP untuk lainnya)?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ya, Reset',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var p = csrfObj();
                $.post(base_url + 'jadwalgenerator/reset_bobot', p, function (res) {
                    if (res && res.status) {
                        Swal.fire('Direset!', res.message, 'success').then(function () {
                            location.reload();
                        });
                    } else {
                        showDangerToast((res && res.message) || 'Gagal mereset.');
                    }
                }, 'json');
            }
        });
    });

    // Kosongkan Seluruh Jadwal
    $('#btnResetJadwal').on('click', function () {
        Swal.fire({
            title: 'Kosongkan Semua Jadwal?',
            text: 'Seluruh jadwal pelajaran pada tahun ajaran ini akan dihapus bersih (grid akan kosong). Anda bisa menyusun jadwal baru kapan saja.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Ya, Kosongkan Jadwal',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var p = csrfObj();
                $.post(base_url + 'jadwalgenerator/clear_jadwal', p, function (res) {
                    if (res && res.status) {
                        Swal.fire('Dikosongkan!', res.message, 'success').then(function () {
                            location.reload();
                        });
                    } else {
                        showDangerToast((res && res.message) || 'Gagal mengosongkan.');
                    }
                }, 'json').fail(function () {
                    showDangerToast('Gagal terhubung ke server.');
                });
            }
        });
    });

    // Trigger Generator Otomatis / Kocok Ulang
    $('#btnTriggerGenerate').on('click', function () {
        Swal.fire({
            title: 'Generate / Kocok Ulang Jadwal?',
            text: 'Mesin cerdas akan menyusun ulang variasi jadwal baru untuk seluruh rombel dan guru secara optimal, bebas bentrok, dan padat tanpa jam bolong.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Jalankan Generator',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var p = csrfObj();
                p.max_jam_hari = <?= (int)$config->jml_jam_hari ?>;
                p.jml_jam_jumat = <?= (int)($config->jml_jam_jumat ?? 5) ?>;
                p.hari_aktif = [<?= $config->hari_aktif ?>];

                Swal.fire({
                    title: 'Memproses Penjadwalan...',
                    html: '<i class="fas fa-spinner fa-spin fa-2x text-primary my-3"></i><br>Menghitung variasi slot guru & rombel secara padat anti-bentrok...',
                    showConfirmButton: false,
                    allowOutsideClick: false
                });

                $.post(base_url + 'jadwalgenerator/generate', p, function (res) {
                    if (res && res.status) {
                        Swal.fire('Berhasil!', res.message + '<br><small class="text-muted">Total: ' + res.total_generated + ' jam pelajaran terisi pada ' + res.total_classes + ' kelas.</small>', 'success').then(function () {
                            location.reload();
                        });
                    } else {
                        Swal.fire('Gagal', (res && res.message) || 'Terjadi kesalahan.', 'error');
                    }
                }, 'json').fail(function () {
                    Swal.fire('Kesalahan Jaringan', 'Gagal memproses generator.', 'error');
                });
            }
        });
    });

    // Simpan Konfigurasi Jam Sekolah
    $('#formConfigSekolah').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH });
        var $b = $('#btnSaveConfigSekolah').prop('disabled', true).text('Menyimpan...');
        $.post(base_url + 'jadwalgenerator/save_config', fd, function (res) {
            $b.prop('disabled', false).text('Simpan Konfigurasi');
            if (res && res.status) location.reload();
            else showDangerToast((res && res.message) || 'Gagal menyimpan.');
        }, 'json');
    });

    // Tambah Slot Guru
    $('#formAddAvailability').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH });
        var $b = $('#btnSaveAvail').prop('disabled', true).text('Menyimpan...');
        $.post(base_url + 'jadwalgenerator/add_availability', fd, function (res) {
            $b.prop('disabled', false).html('<i class="fas fa-plus mr-1"></i> Simpan Slot Berhalangan');
            if (res && res.status) location.reload();
            else showDangerToast((res && res.message) || 'Gagal menyimpan.');
        }, 'json');
    });

    // Hapus Slot Guru
    $(document).on('click', '.btn-del-avail', function () {
        var id = $(this).data('id');
        var p = csrfObj(); p.id = id;
        $.post(base_url + 'jadwalgenerator/delete_availability', p, function (res) {
            if (res && res.status) location.reload();
            else showDangerToast((res && res.message) || 'Gagal menghapus.');
        }, 'json');
    });

    // Tambah Rule
    $('#formAddRule').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH });
        $.post(base_url + 'jadwalgenerator/add_rule', fd, function (res) {
            if (res && res.status) location.reload();
            else showDangerToast((res && res.message) || 'Gagal menyimpan aturan.');
        }, 'json');
    });

    // Hapus Rule
    $(document).on('click', '.btn-del-rule', function () {
        var id = $(this).data('id');
        var p = csrfObj(); p.id = id;
        $.post(base_url + 'jadwalgenerator/delete_rule', p, function (res) {
            if (res && res.status) location.reload();
            else showDangerToast((res && res.message) || 'Gagal menghapus.');
        }, 'json');
    });
});
</script>
