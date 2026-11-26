<?php defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-broadcast-tower text-danger mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <form method="get" action="<?= base_url('presensi/radar') ?>" class="form-inline" style="gap: 0.45rem;">
                    <input type="date" name="tanggal" value="<?= html_escape($tanggal) ?>" class="form-control form-control-sm" onchange="this.form.submit()">
                    <select name="jam" class="form-control form-control-sm" onchange="this.form.submit()">
                        <?php foreach ($slots as $j => $sl): ?>
                            <option value="<?= (int)$j ?>" <?= (int)$jam_ke === (int)$j ? 'selected' : '' ?>><?= html_escape($sl['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-sync-alt mr-1"></i> Segarkan</button>
                </form>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- KPI Row -->
            <div class="row">
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-success"><i class="fas fa-check-circle"></i></span><div class="info-box-content"><span class="info-box-text">Aktif KBM (Tepat Waktu)</span><span class="info-box-number"><?= (int)$counts['aktif_hadir'] ?> Kelas</span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-warning"><i class="fas fa-user-clock"></i></span><div class="info-box-content"><span class="info-box-text">Guru Terlambat Masuk</span><span class="info-box-number"><?= (int)$counts['aktif_telat'] ?> Kelas</span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-info"><i class="fas fa-book-reader"></i></span><div class="info-box-content"><span class="info-box-text">Tugas Mandiri / Izin</span><span class="info-box-number"><?= (int)$counts['izin_tugas'] ?> Kelas</span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-danger"><i class="fas fa-exclamation-triangle"></i></span><div class="info-box-content"><span class="info-box-text">Belum Check-In / Kosong</span><span class="info-box-number"><?= (int)$counts['kelas_kosong'] ?> Kelas</span></div></div></div>
            </div>

            <!-- Panel Lapis 1: Verifikasi Laporan Siswa Kabur (Bolos KBM) -->
            <div class="card mb-3 border-danger">
                <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
                    <strong><i class="fas fa-user-slash mr-1"></i> Verifikasi Piket — Laporan Siswa Meninggalkan Kelas / Kabur (Lapis 1)</strong>
                    <span class="badge badge-light text-danger"><?= count($bolos_list) ?> Laporan Hari Ini</span>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($bolos_list)): ?>
                        <div class="p-3 text-center text-muted small">Tidak ada laporan siswa meninggalkan KBM tanpa izin pada tanggal ini.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0 align-middle">
                                <thead><tr><th>Nama Siswa &amp; Kelas</th><th>Dilaporkan Pada</th><th>Guru Pelapor</th><th>Status Verifikasi Piket</th><th class="text-right">Tindakan Guru Piket / BK</th></tr></thead>
                                <tbody>
                                <?php foreach ($bolos_list as $b): ?>
                                    <tr>
                                        <td><div class="font-weight-bold"><?= html_escape($b->nama) ?> (<?= html_escape($b->nama_kelas ?: '-') ?>)</div><small class="text-muted">NIS <?= html_escape($b->nis) ?></small></td>
                                        <td class="small">Jam ke-<?= (int)$b->jam_ke ?> &bull; <strong><?= html_escape($b->nama_mapel ?: 'KBM') ?></strong></td>
                                        <td class="small"><?= html_escape($b->nama_guru ?: '-') ?></td>
                                        <td>
                                            <?php if ($b->verifikasi_piket === 'terkonfirmasi_kabur'): ?>
                                                <span class="badge badge-danger">TERKONFIRMASI KABUR (PLG-04 + WA ORTU)</span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">MENUNGGU VERIFIKASI PIKET</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <?php if ($b->verifikasi_piket !== 'terkonfirmasi_kabur'): ?>
                                                <button type="button" class="btn btn-xs btn-danger font-weight-bold" onclick="verifikasiBolos(<?= (int)$b->id ?>, 'konfirmasi_kabur')">
                                                    <i class="fab fa-whatsapp mr-1"></i> Konfirmasi Kabur (Poin + WA Ortu)
                                                </button>
                                                <button type="button" class="btn btn-xs btn-outline-secondary" onclick="verifikasiBolos(<?= (int)$b->id ?>, 'bukan_kabur')">
                                                    Bukan Kabur (UKS/Izin)
                                                </button>
                                            <?php else: ?>
                                                <span class="small text-success font-weight-bold"><i class="fas fa-check"></i> Tercatat</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Live Classroom Radar Grid -->
            <div class="row">
                <?php foreach ($cards as $c):
                    $borderColor = $c->badge === 'success' ? '#10b981' : ($c->badge === 'warning' ? '#f59e0b' : ($c->badge === 'info' ? '#0ea5e9' : '#ef4444'));
                    ?>
                    <div class="col-lg-4 col-md-6 mb-3">
                        <div class="card h-100 mb-0" style="border-top: 4px solid <?= $borderColor ?>;">
                            <div class="card-body d-flex flex-column justify-content-between">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <h5 class="font-weight-bold mb-0">Kelas <?= html_escape($c->nama_kelas) ?></h5>
                                        <span class="badge badge-<?= html_escape($c->badge) ?>"><?= html_escape($c->label) ?></span>
                                    </div>
                                    <div class="font-weight-bold text-primary mb-1"><?= html_escape($c->nama_mapel) ?></div>
                                    <div class="small text-muted mb-2">
                                        <i class="fas fa-user-tie mr-1"></i> <?= html_escape($c->nama_guru) ?> &bull;
                                        Jadwal <?= html_escape($c->jadwal_mulai) ?>–<?= html_escape($c->jadwal_selesai) ?>
                                    </div>
                                    <?php if (!empty($c->jurnal)): ?>
                                        <div class="p-2 rounded bg-light small mb-2">
                                            <div><strong>Check-In:</strong> <?= date('H:i', strtotime($c->jurnal->waktu_checkin)) ?> WIB</div>
                                            <?php if (!empty($c->jurnal->verifier_nama)): ?>
                                                <div><strong>Validator:</strong> <?= html_escape($c->jurnal->verifier_nama) ?> (<?= html_escape($c->jurnal->verifier_jabatan) ?>)</div>
                                            <?php endif; ?>
                                            <div><strong>Topik:</strong> <?= html_escape($c->jurnal->topik ?: '-') ?></div>
                                        </div>
                                    <?php else: ?>
                                        <div class="p-2 rounded bg-light small text-danger mb-2">
                                            <i class="fas fa-exclamation-circle mr-1"></i> Guru belum melakukan scan QR check-in di ruang kelas ini pada Jam ke-<?= (int)$jam_ke ?>.
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex justify-content-between align-items-center pt-2 border-top" style="gap:0.4rem;">
                                    <?php if (!empty($c->jurnal)): ?>
                                        <a href="<?= base_url('presensi/kelas?jurnal=' . (int)$c->jurnal->id) ?>" class="btn btn-xs btn-outline-primary flex-fill"><i class="fas fa-eye mr-1"></i> Lihat Jurnal &amp; Absen</a>
                                    <?php else: ?>
                                        <button type="button" class="btn btn-xs btn-danger flex-fill" onclick="ingatkanGuru(<?= (int)$c->id_kelas ?>, <?= (int)$jam_ke ?>)">
                                            <i class="fab fa-whatsapp mr-1"></i> WA Pengingat Guru
                                        </button>
                                        <a href="<?= base_url('presensi/kelas?jam=' . (int)$jam_ke) ?>" class="btn btn-xs btn-outline-secondary">Override Piket</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</div>

<script>
var CSRF_NAME = '<?= $csrfName ?>';
var CSRF_HASH = '<?= $csrfHash ?>';

function verifikasiBolos(id, keputusan) {
    var msg = keputusan === 'konfirmasi_kabur'
        ? 'Konfirmasi siswa ini meninggalkan KBM tanpa izin? Sistem akan otomatis mencatat poin PLG-04 & menjadwalkan WA darurat ke orang tua.'
        : 'Koreksi status siswa menjadi Izin (bukan kabur)?';
    if (!confirm(msg)) return;
    var d = { id: id, keputusan: keputusan }; d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/verifikasi_bolos', d, function (res) {
        alert(res && res.message ? res.message : 'Selesai');
        location.reload();
    }, 'json');
}

function ingatkanGuru(idKelas, jamKe) {
    var d = { id_kelas: idKelas, jam_ke: jamKe, tanggal: '<?= html_escape($tanggal) ?>' }; d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/ingatkan_guru_kosong', d, function (res) {
        alert(res && res.message ? res.message : 'Pengingat dijadwalkan.');
    }, 'json');
}
</script>
