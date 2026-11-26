<?php defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$doubleLock = !$policy || (int)$policy->double_lock_pengurus === 1;
?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-chalkboard-teacher text-primary mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('presensi/radar') ?>" class="btn btn-sm btn-outline-danger"><i class="fas fa-broadcast-tower mr-1"></i> Radar KBM Live</a>
                    <a href="<?= base_url('presensi/kartu?tab=kelas') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-qrcode mr-1"></i> Poster QR Kelas</a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if ($this->session->flashdata('presensi_flash')): ?>
                <div class="alert alert-success py-2 small"><?= html_escape($this->session->flashdata('presensi_flash')) ?></div>
            <?php endif; ?>

            <div class="row">
                <!-- Left Column: Double-Lock Classroom Check-In + Today's Sessions -->
                <div class="col-lg-5 mb-3">
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <strong><i class="fas fa-lock mr-1 text-primary"></i> Check-In Masuk Kelas (<?= $doubleLock ? 'Double-Lock' : 'QR Kelas' ?>)</strong>
                            <span class="badge badge-<?= $doubleLock ? 'success' : 'info' ?>"><?= $doubleLock ? 'QR Kelas + Pengurus' : 'QR Kelas Saja' ?></span>
                        </div>
                        <div class="card-body">
                            <div class="form-row">
                                <div class="col-7 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Pilih Kelas / Jadwal</label>
                                    <select id="chk_id_kelas" class="form-control form-control-sm">
                                        <?php foreach ($kelas_list as $k): ?>
                                            <option value="<?= (int)$k->id_kelas ?>" data-qr="<?= html_escape($k->qr_payload) ?>"><?= html_escape($k->nama_kelas) ?> (<?= count($k->pengurus) ?> pengurus)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-5 form-group mb-2">
                                    <label class="small font-weight-bold mb-1">Jam Pelajaran</label>
                                    <select id="chk_jam_ke" class="form-control form-control-sm">
                                        <?php foreach ($slots as $j => $sl): ?>
                                            <option value="<?= (int)$j ?>" <?= (int)$jam_aktif === (int)$j ? 'selected' : '' ?>><?= html_escape($sl['label']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Step 1: QR Dinding Kelas -->
                            <div class="form-group mb-2">
                                <label class="small font-weight-bold mb-1">1. Kode QR Dinding Ruang Kelas *</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="chk_qr_kelas" class="form-control" placeholder="Scan QR dinding kelas (NOS-K|...)" autocomplete="off">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-primary" onclick="openCamFor('chk_qr_kelas')"><i class="fas fa-camera"></i> Scan QR</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Step 2: Kartu Pelajar Pengurus Kelas -->
                            <?php if ($doubleLock): ?>
                                <div class="form-group mb-2">
                                    <label class="small font-weight-bold mb-1">2. Kartu Pelajar Pengurus Kelas (Ketua/Wakil/Sekretaris/Ketertiban) *</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" id="chk_qr_pengurus" class="form-control" placeholder="Scan kartu pengurus kelas (NOS-S|... atau NIS)" autocomplete="off">
                                        <div class="input-group-append">
                                            <button type="button" class="btn btn-outline-success" onclick="openCamFor('chk_qr_pengurus')"><i class="fas fa-camera"></i> Scan Kartu</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Camera container when scanning -->
                            <div id="kbmCamBox" class="border rounded p-2 text-center mb-2" style="display:none;">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small font-weight-bold" id="kbmCamTitle">Memindai QR...</span>
                                    <button type="button" class="btn btn-xs btn-danger" onclick="stopKbmCam()">Tutup Kamera</button>
                                </div>
                                <div id="kbm-qr-reader" style="width:100%;max-width:320px;margin:0 auto;"></div>
                            </div>

                            <div class="form-group mb-2">
                                <label class="small font-weight-bold mb-1">Topik / Materi Pembelajaran Hari Ini</label>
                                <input type="text" id="chk_topik" class="form-control form-control-sm" placeholder="Mis. Bab 3 — Hukum Islam & Muamalah">
                            </div>

                            <button type="button" class="btn btn-sm btn-primary btn-block font-weight-bold" onclick="submitCheckInKelas('double_lock')">
                                <i class="fas fa-door-open mr-1"></i> Buka Jurnal &amp; Absen Siswa Kelas Ini
                            </button>

                            <?php if ($can_override): ?>
                                <div class="border-top mt-3 pt-2 d-flex justify-content-between align-items-center">
                                    <span class="small text-muted">Guru berhalangan / tugas?</span>
                                    <button type="button" class="btn btn-xs btn-outline-warning" onclick="submitCheckInKelas('piket_tugas')">
                                        <i class="fas fa-user-shield mr-1"></i> Buka via Override Piket (Tugas/Izin)
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Sesi Jurnal KBM Hari Ini -->
                    <div class="card">
                        <div class="card-header"><strong>Jurnal KBM Terbuka Hari Ini (<?= count($today_jurnals) ?>)</strong></div>
                        <div class="card-body p-0">
                            <div class="list-group list-group-flush small">
                                <?php foreach ($today_jurnals as $tj): ?>
                                    <a href="<?= base_url('presensi/kelas?jurnal=' . (int)$tj->id) ?>"
                                       class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= (!empty($active_jurnal) && (int)$active_jurnal->id === (int)$tj->id) ? 'active' : '' ?>">
                                        <div>
                                            <strong><?= html_escape($tj->nama_kelas) ?> &bull; Jam ke-<?= (int)$tj->jam_ke ?></strong>
                                            <div><?= html_escape($tj->nama_mapel ?: 'KBM') ?> — <?= html_escape($tj->nama_guru ?: '-') ?></div>
                                        </div>
                                        <span class="badge badge-light"><?= date('H:i', strtotime($tj->waktu_checkin)) ?></span>
                                    </a>
                                <?php endforeach; ?>
                                <?php if (empty($today_jurnals)): ?>
                                    <div class="p-3 text-center text-muted">Belum ada kelas yang check-in hari ini.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Active Classroom Journal & 95% Auto-Prefilled Student Roster -->
                <div class="col-lg-7 mb-3">
                    <?php if (empty($active_jurnal)): ?>
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-qrcode fa-3x text-muted mb-3"></i>
                                <h5 class="font-weight-bold">Pilih atau Check-In Kelas untuk Membuka Absensi Siswa</h5>
                                <p class="text-muted small mb-0">
                                    Begitu Anda melakukan <strong>Check-In Kelas</strong>, daftar siswa otomatis terisi <strong>HADIR</strong> sesuai data scan gerbang pagi.<br>
                                    Anda cukup menandai siswa yang <strong>tidak ada di kelas setelah istirahat (Kabur/Bolos)</strong>.
                                </p>
                            </div>
                        </div>
                    <?php else: ?>
                        <form method="post" action="<?= base_url('presensi/save_jurnal_kelas') ?>" class="card">
                            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                            <input type="hidden" name="id_jurnal" value="<?= (int)$active_jurnal->id ?>">

                            <div class="card-header bg-light">
                                <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap:0.5rem;">
                                    <div>
                                        <h5 class="font-weight-bold mb-0">
                                            Kelas <?= html_escape($active_jurnal->nama_kelas) ?> &bull; Jam ke-<?= (int)$active_jurnal->jam_ke ?>
                                            (<?= html_escape($active_jurnal->nama_mapel ?: 'KBM') ?>)
                                        </h5>
                                        <div class="small text-muted">
                                            Guru: <strong><?= html_escape($active_jurnal->nama_guru ?: '-') ?></strong>
                                            &bull; Check-in: <strong><?= date('H:i', strtotime($active_jurnal->waktu_checkin)) ?> WIB</strong>
                                            <?php if (!empty($active_jurnal->verifier_nama)): ?>
                                                &bull; Validator: <span class="text-success font-weight-bold"><?= html_escape($active_jurnal->verifier_nama) ?> (<?= html_escape($active_jurnal->verifier_jabatan) ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Jurnal &amp; Absensi</button>
                                </div>
                            </div>

                            <div class="card-body border-bottom py-2">
                                <div class="form-row">
                                    <div class="col-md-7 form-group mb-1">
                                        <label class="small font-weight-bold mb-1">Topik / Materi Pembelajaran</label>
                                        <input type="text" name="topik" class="form-control form-control-sm" value="<?= html_escape($active_jurnal->topik) ?>" required placeholder="Isi materi/topik yang diajarkan...">
                                    </div>
                                    <div class="col-md-5 form-group mb-1">
                                        <label class="small font-weight-bold mb-1">Catatan KBM (Opsional)</label>
                                        <input type="text" name="catatan_kbm" class="form-control form-control-sm" value="<?= html_escape($active_jurnal->catatan_kbm) ?>" placeholder="Catatan situasi kelas...">
                                    </div>
                                </div>
                            </div>

                            <div class="card-body p-0">
                                <div class="px-3 py-2 bg-light border-bottom small text-muted">
                                    <i class="fas fa-info-circle text-primary mr-1"></i>
                                    Status siswa di bawah sudah <strong>diisi otomatis dari data scan gerbang pagi</strong>. Jika ada siswa yang pagi tercatat 🟢 <strong>Hadir Gerbang</strong> namun bangkunya kosong tanpa izin pulang cepat, ubah ke 🔴 <strong>BOLOS / KABUR</strong>.
                                </div>
                                <div class="table-responsive" style="max-height:480px;overflow-y:auto;">
                                    <table class="table table-sm table-hover mb-0 align-middle">
                                        <thead><tr><th>Nama Siswa</th><th>Status Gerbang Pagi</th><th style="width:210px;">Kehadiran di Kelas</th><th>Catatan</th></tr></thead>
                                        <tbody>
                                        <?php foreach ($active_jurnal->siswa_list as $s):
                                            $sid = (int)$s->id_siswa;
                                            ?>
                                            <tr class="<?= $s->status === 'bolos' ? 'table-danger' : '' ?>">
                                                <td>
                                                    <div class="font-weight-bold small"><?= html_escape($s->nama) ?></div>
                                                    <div class="text-muted" style="font-size:0.72rem;">NIS <?= html_escape($s->nis) ?></div>
                                                </td>
                                                <td class="small">
                                                    <?php if (!empty($s->gate_pulang_cepat)): ?>
                                                        <span class="badge badge-info">Izin Pulang Cepat <?= date('H:i', strtotime($s->gate_pulang_cepat->waktu)) ?></span>
                                                    <?php elseif (!empty($s->gate_masuk)): ?>
                                                        <?php if (in_array($s->gate_masuk->status, ['tepat_waktu', 'terlambat'], true)): ?>
                                                            <span class="badge badge-success">Hadir Gerbang <?= date('H:i', strtotime($s->gate_masuk->waktu)) ?></span>
                                                        <?php else: ?>
                                                            <span class="badge badge-info"><?= html_escape(strtoupper($s->gate_masuk->status)) ?></span>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="badge badge-secondary">Belum Scan Gerbang</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <select name="status_siswa[<?= $sid ?>]" class="form-control form-control-sm font-weight-bold">
                                                        <option value="hadir" <?= $s->status === 'hadir' ? 'selected' : '' ?>>🟢 HADIR DI KELAS</option>
                                                        <option value="bolos" <?= $s->status === 'bolos' ? 'selected' : '' ?>>🔴 BOLOS / TIDAK DI KELAS (KABUR)</option>
                                                        <option value="sakit" <?= $s->status === 'sakit' ? 'selected' : '' ?>>🔵 SAKIT (UKS)</option>
                                                        <option value="izin" <?= $s->status === 'izin' ? 'selected' : '' ?>>🟡 IZIN / PULANG CEPAT</option>
                                                        <option value="dispen" <?= $s->status === 'dispen' ? 'selected' : '' ?>>🟣 DISPENSASI</option>
                                                        <option value="alfa" <?= $s->status === 'alfa' ? 'selected' : '' ?>>⚪ ALFA (TIDAK MASUK)</option>
                                                    </select>
                                                    <?php if ($s->status === 'bolos'): ?>
                                                        <small class="d-block text-danger font-weight-bold mt-1">Status Piket: <?= html_escape(strtoupper(str_replace('_', ' ', $s->verifikasi_piket))) ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <input type="text" name="catatan_siswa[<?= $sid ?>]" class="form-control form-control-sm" value="<?= html_escape($s->catatan) ?>" placeholder="Keterangan...">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="card-footer text-right">
                                <button type="submit" class="btn btn-sm btn-primary font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Jurnal &amp; Kirim Laporan Bolos ke Piket</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="<?= base_url('assets/plugins/qrbarcode/html5-qrcode.min.js') ?>"></script>
<script>
var CSRF_NAME = '<?= $csrfName ?>';
var CSRF_HASH = '<?= $csrfHash ?>';
var kbmScanner = null;
var targetInputId = null;

function openCamFor(inputId) {
    targetInputId = inputId;
    $('#kbmCamTitle').text(inputId === 'chk_qr_kelas' ? 'Arahkan ke Poster QR Dinding Kelas' : 'Arahkan ke Kartu Pelajar Pengurus Kelas');
    $('#kbmCamBox').show();
    if (kbmScanner) {
        stopKbmCam();
    }
    kbmScanner = new Html5Qrcode('kbm-qr-reader');
    kbmScanner.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 220, height: 220 } },
        function (decoded) {
            $('#' + targetInputId).val(decoded);
            stopKbmCam();
        },
        function () {}
    ).catch(function (err) {
        alert('Tidak dapat membuka kamera: ' + err);
        stopKbmCam();
    });
}

function stopKbmCam() {
    if (kbmScanner) {
        kbmScanner.stop().then(function () { kbmScanner.clear(); }).catch(function () {});
        kbmScanner = null;
    }
    $('#kbmCamBox').hide();
}

function submitCheckInKelas(metode) {
    var d = {
        id_kelas: $('#chk_id_kelas').val(),
        jam_ke: $('#chk_jam_ke').val(),
        qr_kelas: $('#chk_qr_kelas').val(),
        qr_pengurus: $('#chk_qr_pengurus').val() || '',
        topik: $('#chk_topik').val() || '',
        metode_validasi: metode,
        status_kbm: metode === 'piket_tugas' ? 'tugas' : 'hadir'
    };
    d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/checkin_kelas', d, function (res) {
        if (res && res.status) {
            window.location.href = base_url + 'presensi/kelas?jurnal=' + res.id_jurnal;
        } else {
            alert(res && res.message ? res.message : 'Check-in gagal.');
        }
    }, 'json');
}
</script>
