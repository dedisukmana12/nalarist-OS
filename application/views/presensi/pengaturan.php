<?php defined('BASEPATH') OR exit('No direct script access allowed');
$hariAktifLabel = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$dis = $can_manage ? '' : 'disabled';
$pol = function ($f) use ($policy) { return !empty($policy->$f) ? 'checked' : ''; };
?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-sliders-h text-primary mr-2"></i><?= html_escape($judul) ?></h1>
            <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
        </div>
    </section>
    <section class="content">
        <div class="container-fluid">
            <?php if ($this->session->flashdata('presensi_flash')): ?>
                <div class="alert alert-success py-2 small"><?= html_escape($this->session->flashdata('presensi_flash')) ?></div>
            <?php endif; ?>
            <form method="post" action="<?= base_url('presensi/save_pengaturan') ?>">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">

                <div class="card">
                    <div class="card-header"><strong>Jam Operasional Harian</strong> <span class="text-muted small">(hari aktif default Senin–Jumat)</span></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0 text-center">
                                <thead>
                                <tr>
                                    <th class="text-left">Hari</th><th>Aktif</th><th>Mulai Scan Masuk</th><th>Batas Tepat Waktu</th>
                                    <th>Cut-Off Pagi</th><th>Mulai Scan Pulang</th><th>Batas Akhir Pulang</th><th>Wajib Scan Pulang</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($config as $c): $h = (int)$c->hari_ke; ?>
                                    <tr>
                                        <td class="text-left font-weight-bold"><?= html_escape($hariAktifLabel[$h]) ?></td>
                                        <td><input type="checkbox" name="hari[<?= $h ?>][is_aktif]" value="1" <?= $c->is_aktif ? 'checked' : '' ?> <?= $dis ?>></td>
                                        <td><input type="time" class="form-control form-control-sm" name="hari[<?= $h ?>][jam_mulai_masuk]" value="<?= substr($c->jam_mulai_masuk, 0, 5) ?>" <?= $dis ?>></td>
                                        <td><input type="time" class="form-control form-control-sm" name="hari[<?= $h ?>][batas_tepat_waktu]" value="<?= substr($c->batas_tepat_waktu, 0, 5) ?>" <?= $dis ?>></td>
                                        <td><input type="time" class="form-control form-control-sm" name="hari[<?= $h ?>][batas_cutoff_pagi]" value="<?= substr($c->batas_cutoff_pagi, 0, 5) ?>" <?= $dis ?>></td>
                                        <td><input type="time" class="form-control form-control-sm" name="hari[<?= $h ?>][jam_mulai_pulang]" value="<?= substr($c->jam_mulai_pulang, 0, 5) ?>" <?= $dis ?>></td>
                                        <td><input type="time" class="form-control form-control-sm" name="hari[<?= $h ?>][jam_batas_pulang]" value="<?= substr($c->jam_batas_pulang, 0, 5) ?>" <?= $dis ?>></td>
                                        <td><input type="checkbox" name="hari[<?= $h ?>][wajib_scan_pulang]" value="1" <?= $c->wajib_scan_pulang ? 'checked' : '' ?> <?= $dis ?>></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header"><strong>Kebijakan Otomatisasi, Kelas &amp; Notifikasi</strong></div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 form-group">
                                <label class="small font-weight-bold">Cooldown Anti-Double Scan (menit)</label>
                                <input type="number" min="0" class="form-control form-control-sm" name="policy[cooldown_menit]" value="<?= (int)$policy->cooldown_menit ?>" <?= $dis ?>>
                            </div>
                            <div class="col-md-3 form-group">
                                <label class="small font-weight-bold">Ambang Kelas Kosong (menit)</label>
                                <input type="number" min="1" class="form-control form-control-sm" name="policy[ambang_kelas_kosong_menit]" value="<?= (int)$policy->ambang_kelas_kosong_menit ?>" <?= $dis ?>>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="small font-weight-bold">Tujuan WA Orang Tua</label>
                                <select class="form-control form-control-sm" name="policy[mode_tujuan_ortu]" <?= $dis ?>>
                                    <option value="prioritas_satu" <?= $policy->mode_tujuan_ortu === 'prioritas_satu' ? 'selected' : '' ?>>1 nomor prioritas (Ayah → Ibu → Wali)</option>
                                    <option value="semua_aktif" <?= $policy->mode_tujuan_ortu === 'semua_aktif' ? 'selected' : '' ?>>Semua nomor orang tua yang terisi</option>
                                </select>
                            </div>
                        </div>
                        <div class="row small">
                            <div class="col-md-6">
                                <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="p1" name="policy[double_lock_pengurus]" value="1" <?= $pol('double_lock_pengurus') ?> <?= $dis ?>><label class="custom-control-label" for="p1">Double-Lock: guru wajib scan kartu pengurus kelas</label></div>
                                <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="p2" name="policy[auto_poin_terlambat]" value="1" <?= $pol('auto_poin_terlambat') ?> <?= $dis ?>><label class="custom-control-label" for="p2">Auto-poin kedisiplinan saat terlambat (PLG-01)</label></div>
                                <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="p3" name="policy[auto_poin_bolos]" value="1" <?= $pol('auto_poin_bolos') ?> <?= $dis ?>><label class="custom-control-label" for="p3">Auto-poin kedisiplinan saat kabur KBM (PLG-04)</label></div>
                            </div>
                            <div class="col-md-6">
                                <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="n1" name="policy[notif_ortu_masuk]" value="1" <?= $pol('notif_ortu_masuk') ?> <?= $dis ?>><label class="custom-control-label" for="n1">Notifikasi ortu: scan masuk</label></div>
                                <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="n2" name="policy[notif_ortu_pulang]" value="1" <?= $pol('notif_ortu_pulang') ?> <?= $dis ?>><label class="custom-control-label" for="n2">Notifikasi ortu: scan pulang</label></div>
                                <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="n3" name="policy[notif_ortu_izin_pulang]" value="1" <?= $pol('notif_ortu_izin_pulang') ?> <?= $dis ?>><label class="custom-control-label" for="n3">Notifikasi ortu: izin pulang cepat</label></div>
                                <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="n4" name="policy[notif_ortu_bolos]" value="1" <?= $pol('notif_ortu_bolos') ?> <?= $dis ?>><label class="custom-control-label" for="n4">Notifikasi ortu: peringatan kabur KBM</label></div>
                                <div class="custom-control custom-switch mb-2"><input type="checkbox" class="custom-control-input" id="n5" name="policy[notif_guru_kelas_kosong]" value="1" <?= $pol('notif_guru_kelas_kosong') ?> <?= $dis ?>><label class="custom-control-label" for="n5">Pengingat WA ke guru: kelas kosong</label></div>
                            </div>
                        </div>
                    </div>
                    <?php if ($can_manage): ?>
                        <div class="card-footer text-right"><button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save mr-1"></i> Simpan Pengaturan</button></div>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </section>
</div>
