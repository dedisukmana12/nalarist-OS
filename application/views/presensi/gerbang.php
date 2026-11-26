<?php defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$batasTepat = isset($today_cfg->batas_tepat_waktu) ? substr($today_cfg->batas_tepat_waktu, 0, 5) : '07:00';
$jamPulang  = isset($today_cfg->jam_mulai_pulang) ? substr($today_cfg->jam_mulai_pulang, 0, 5) : '14:00';
?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-camera text-primary mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0">
                        <?= html_escape($subjudul) ?> &bull;
                        <strong>Batas Tepat Waktu: <?= html_escape($batasTepat) ?> WIB</strong> &bull;
                        <strong>Mulai Pulang: <?= html_escape($jamPulang) ?> WIB</strong>
                    </p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('presensi/izin_ortu') ?>" class="btn btn-sm btn-outline-info"><i class="fas fa-file-medical mr-1"></i> Izin / Sakit Ortu</a>
                    <a href="<?= base_url('presensi/kartu') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-id-card mr-1"></i> Cetak Kartu QR</a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- KPI Row -->
            <div class="row">
                <div class="col-md-2 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-success"><i class="fas fa-user-check"></i></span><div class="info-box-content"><span class="info-box-text">Tepat Waktu</span><span class="info-box-number" id="kpi_tepat"><?= (int)$stats['hadir_tepat'] ?></span></div></div></div>
                <div class="col-md-2 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-warning"><i class="fas fa-clock"></i></span><div class="info-box-content"><span class="info-box-text">Terlambat</span><span class="info-box-number" id="kpi_telat"><?= (int)$stats['hadir_telat'] ?></span></div></div></div>
                <div class="col-md-2 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-info"><i class="fas fa-notes-medical"></i></span><div class="info-box-content"><span class="info-box-text">Izin / Sakit</span><span class="info-box-number" id="kpi_izin"><?= (int)$stats['izin_sakit'] ?></span></div></div></div>
                <div class="col-md-2 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-purple" style="background:#7c3aed;color:#fff;"><i class="fas fa-running"></i></span><div class="info-box-content"><span class="info-box-text">Pulang Cepat</span><span class="info-box-number" id="kpi_pulang_cepat"><?= (int)$stats['izin_pulang'] ?></span></div></div></div>
                <div class="col-md-2 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-primary"><i class="fas fa-home"></i></span><div class="info-box-content"><span class="info-box-text">Sudah Pulang</span><span class="info-box-number" id="kpi_pulang"><?= (int)$stats['sudah_pulang'] ?></span></div></div></div>
                <div class="col-md-2 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-danger"><i class="fas fa-user-clock"></i></span><div class="info-box-content"><span class="info-box-text">Belum Scan</span><span class="info-box-number" id="kpi_belum"><?= (int)$stats['belum_scan'] ?></span></div></div></div>
            </div>

            <div class="row">
                <!-- Left Column: Mode + Camera + Barcode/Manual Input -->
                <div class="col-lg-5 mb-3">
                    <div class="card">
                        <div class="card-header">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong>1. Pilih Mode Presensi Gerbang</strong>
                                <span class="badge badge-primary" id="activeModeBadge">Mode Aktif</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="btn-group btn-group-toggle d-flex mb-3" data-toggle="buttons">
                                <label class="btn btn-outline-success flex-fill <?= $default_mode === 'masuk' ? 'active' : '' ?>" onclick="setScanMode('masuk')">
                                    <input type="radio" name="scan_mode" value="masuk" <?= $default_mode === 'masuk' ? 'checked' : '' ?>>
                                    <i class="fas fa-sign-in-alt mr-1"></i> Masuk Pagi
                                </label>
                                <label class="btn btn-outline-warning flex-fill" onclick="setScanMode('izin_pulang')">
                                    <input type="radio" name="scan_mode" value="izin_pulang">
                                    <i class="fas fa-first-aid mr-1"></i> Izin Pulang Cepat
                                </label>
                                <label class="btn btn-outline-primary flex-fill <?= $default_mode === 'pulang' ? 'active' : '' ?>" onclick="setScanMode('pulang')">
                                    <input type="radio" name="scan_mode" value="pulang" <?= $default_mode === 'pulang' ? 'checked' : '' ?>>
                                    <i class="fas fa-sign-out-alt mr-1"></i> Pulang Sore
                                </label>
                            </div>

                            <!-- Extra fields for Izin Pulang Cepat -->
                            <div id="boxIzinPulang" class="border rounded p-2 mb-3 bg-light" style="display:none;">
                                <div class="small font-weight-bold text-warning mb-2"><i class="fas fa-info-circle mr-1"></i>Detail Izin Meninggalkan Madrasah</div>
                                <div class="form-row">
                                    <div class="col-6 form-group mb-2">
                                        <label class="small mb-1">Kategori Izin</label>
                                        <select id="inp_status_izin" class="form-control form-control-sm">
                                            <option value="izin_sakit">Sakit / UKS</option>
                                            <option value="izin_keluarga">Dijemput Keluarga</option>
                                            <option value="dispensasi">Dispensasi Tugas/Lomba</option>
                                        </select>
                                    </div>
                                    <div class="col-6 form-group mb-2">
                                        <label class="small mb-1">Penjemput / Pendamping</label>
                                        <input type="text" id="inp_penjemput" class="form-control form-control-sm" placeholder="Mis. Ayah / Wali / Sendiri">
                                    </div>
                                </div>
                                <div class="form-group mb-0">
                                    <label class="small mb-1">Alasan / Keluhan Singkat</label>
                                    <input type="text" id="inp_alasan" class="form-control form-control-sm" placeholder="Mis. Demam & pusing dari jam ke-3">
                                </div>
                            </div>

                            <!-- USB Barcode Gun / Fast NIS Input -->
                            <form id="formBarcodeInput" class="mb-3" onsubmit="return submitRawCode(event);">
                                <label class="small font-weight-bold mb-1"><i class="fas fa-barcode mr-1"></i>Scan USB Barcode / Tempel Kode QR / Ketik NIS:</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="inp_raw_code" class="form-control" placeholder="Arahkan USB scanner atau ketik NIS lalu Enter..." autocomplete="off" autofocus>
                                    <div class="input-group-append">
                                        <button type="submit" class="btn btn-primary"><i class="fas fa-check mr-1"></i> Proses</button>
                                    </div>
                                </div>
                            </form>

                            <!-- HTML5 Camera Scanner -->
                            <div class="border rounded p-2 text-center mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="small font-weight-bold"><i class="fas fa-camera mr-1"></i>Kamera HP / Webcam</span>
                                    <div>
                                        <button type="button" id="btnStartCam" class="btn btn-xs btn-success" onclick="startCameraScanner()"><i class="fas fa-play mr-1"></i> Aktifkan Kamera</button>
                                        <button type="button" id="btnStopCam" class="btn btn-xs btn-danger" style="display:none;" onclick="stopCameraScanner()"><i class="fas fa-stop mr-1"></i> Matikan</button>
                                    </div>
                                </div>
                                <div id="qr-reader" style="width:100%;max-width:360px;margin:0 auto;"></div>
                                <div id="camHint" class="small text-muted py-2">Klik <strong>Aktifkan Kamera</strong> untuk memindai QR/Barcode Kartu Pelajar lewat kamera HP Guru Piket.</div>
                            </div>

                            <!-- Lupa Bawa Kartu: Cari Nama Siswa -->
                            <div class="border-top pt-2">
                                <label class="small font-weight-bold mb-1"><i class="fas fa-search mr-1"></i>Siswa Lupa Bawa Kartu? Cari Nama / NIS:</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" id="inp_search_nama" class="form-control" placeholder="Ketik minimal 2 huruf nama siswa..." autocomplete="off">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" onclick="doManualSearch()">Cari</button>
                                    </div>
                                </div>
                                <div id="manualSearchResults" class="list-group list-group-flush small mt-2" style="max-height:180px;overflow-y:auto;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Instant Feedback Card + Live Logs & Cut-Off Tab -->
                <div class="col-lg-7 mb-3">
                    <!-- Instant Scan Result Card -->
                    <div class="card mb-3" id="scanResultCard" style="border-left: 5px solid #0f766e;">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center" style="gap: 1rem;">
                                <img id="res_foto" src="<?= base_url('assets/img/siswa.png') ?>" alt="Siswa"
                                     style="width:68px;height:68px;border-radius:14px;object-fit:cover;border:2px solid #cbd5e1;">
                                <div class="flex-fill" style="min-width:0;">
                                    <div class="d-flex align-items-center flex-wrap" style="gap:0.4rem;">
                                        <span id="res_badge" class="badge badge-secondary px-2 py-1">SIAP MEMINDAI</span>
                                        <span id="res_wa_badge" class="badge badge-light border" style="display:none;"></span>
                                        <span id="res_disiplin_badge" class="badge badge-danger" style="display:none;">+Poin PLG-01 Tercatat</span>
                                    </div>
                                    <h4 id="res_nama" class="font-weight-bold mb-0 mt-1 text-truncate">Silakan Scan Kartu Pelajar</h4>
                                    <div id="res_meta" class="small text-muted">Kamera HP Guru Piket atau USB Barcode Scanner siap digunakan.</div>
                                </div>
                                <div id="res_actions" style="display:none;">
                                    <a id="btnCetakSlip" href="#" target="_blank" class="btn btn-sm btn-warning font-weight-bold"><i class="fas fa-print mr-1"></i> Cetak Surat Izin</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tabs: Log Hari Ini vs Belum Hadir (Cut-Off) -->
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap" style="gap:0.5rem;">
                            <ul class="nav nav-pills nav-sm" role="tablist">
                                <li class="nav-item mr-1"><a class="nav-link py-1 px-3 small active" data-toggle="pill" href="#tabLogHariIni">Log Scan Hari Ini (<span id="cntLog"><?= count($recent_logs) ?></span>)</a></li>
                                <li class="nav-item"><a class="nav-link py-1 px-3 small" data-toggle="pill" href="#tabBelumHadir">Belum Hadir / Cut-Off Pagi (<span id="cntBelum"><?= count($unscanned) ?></span>)</a></li>
                            </ul>
                            <form method="get" action="<?= base_url('presensi/gerbang') ?>" class="form-inline">
                                <select name="kelas" class="form-control form-control-sm" onchange="this.form.submit()">
                                    <option value="">Semua Kelas</option>
                                    <?php foreach ($kelas_list as $k): ?>
                                        <option value="<?= (int)$k->id_kelas ?>" <?= (int)$filter_kelas === (int)$k->id_kelas ? 'selected' : '' ?>><?= html_escape($k->nama_kelas) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </form>
                        </div>

                        <div class="tab-content">
                            <!-- Tab 1: Live Gate Logs -->
                            <div class="tab-pane fade show active" id="tabLogHariIni">
                                <div class="table-responsive" style="max-height:420px;overflow-y:auto;">
                                    <table class="table table-sm table-hover mb-0 align-middle">
                                        <thead><tr><th>Jam</th><th>Nama Siswa</th><th>Kelas</th><th>Jenis &amp; Status</th><th>Metode / WA</th><th class="text-center">Aksi</th></tr></thead>
                                        <tbody id="tbodyGateLogs">
                                        <?php foreach ($recent_logs as $l):
                                            $bClass = 'badge-success';
                                            if ($l->status === 'terlambat') $bClass = 'badge-warning';
                                            elseif ($l->status === 'tanpa_keterangan') $bClass = 'badge-danger';
                                            elseif ($l->jenis === 'izin_pulang') $bClass = 'badge-info';
                                            elseif ($l->jenis === 'pulang') $bClass = 'badge-primary';
                                            ?>
                                            <tr>
                                                <td class="small font-weight-bold"><?= date('H:i', strtotime($l->waktu)) ?></td>
                                                <td><div class="font-weight-bold small"><?= html_escape($l->nama) ?></div><div class="text-muted" style="font-size:0.72rem;"><?= html_escape($l->nis) ?></div></td>
                                                <td class="small"><?= html_escape($l->nama_kelas ?: '-') ?></td>
                                                <td>
                                                    <span class="badge <?= $bClass ?>"><?= html_escape(strtoupper(str_replace('_', ' ', $l->status))) ?></span>
                                                    <?php if ((int)$l->menit_telat > 0): ?><small class="text-danger d-block">+<?= (int)$l->menit_telat ?> mnt</small><?php endif; ?>
                                                    <?php if (!empty($l->alasan)): ?><small class="text-muted d-block"><?= html_escape($l->alasan) ?></small><?php endif; ?>
                                                </td>
                                                <td class="small">
                                                    <span class="text-muted"><?= html_escape($l->metode) ?></span>
                                                    <?php if ((int)$l->wa_queued === 1): ?><span class="badge badge-light border text-success ml-1"><i class="fab fa-whatsapp"></i> WA</span><?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($l->jenis === 'izin_pulang'): ?>
                                                        <a href="<?= base_url('presensi/cetak_izin_keluar/' . (int)$l->id) ?>" target="_blank" class="btn btn-xs btn-outline-warning" title="Cetak Surat Izin Keluar"><i class="fas fa-print"></i></a>
                                                    <?php else: ?>-<?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($recent_logs)): ?><tr id="rowEmptyLog"><td colspan="6" class="text-center text-muted py-4 small">Belum ada presensi gerbang hari ini.</td></tr><?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Tab 2: Belum Hadir / Cut-Off Pagi -->
                            <div class="tab-pane fade" id="tabBelumHadir">
                                <div class="p-2 border-bottom bg-light d-flex justify-content-between align-items-center flex-wrap" style="gap:0.5rem;">
                                    <label class="small mb-0"><input type="checkbox" id="chkAllCutoff" onchange="$('.chk-cutoff').prop('checked', this.checked)"> Pilih Semua</label>
                                    <div>
                                        <button type="button" class="btn btn-xs btn-danger" onclick="submitBulkCutoff()"><i class="fab fa-whatsapp mr-1"></i> Konfirmasi Belum Hadir &amp; Kirim WA Ortu Terpilih</button>
                                    </div>
                                </div>
                                <div class="table-responsive" style="max-height:400px;overflow-y:auto;">
                                    <table class="table table-sm table-hover mb-0 align-middle">
                                        <thead><tr><th style="width:32px;"></th><th>Nama Siswa</th><th>Kelas</th><th>Keterangan Izin Ortu</th><th class="text-right">Aksi Piket</th></tr></thead>
                                        <tbody>
                                        <?php foreach ($unscanned as $u): ?>
                                            <tr id="rowUnscanned_<?= (int)$u->id_siswa ?>">
                                                <td>
                                                    <?php if (empty($u->izin_ortu)): ?>
                                                        <input type="checkbox" class="chk-cutoff" value="<?= (int)$u->id_siswa ?>">
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="font-weight-bold small"><?= html_escape($u->nama) ?></div>
                                                    <div class="text-muted" style="font-size:0.72rem;">NIS <?= html_escape($u->nis) ?> <?= $u->punya_wa ? '&bull; <span class="text-success">WA Ortu Siap</span>' : '' ?></div>
                                                </td>
                                                <td class="small"><?= html_escape($u->nama_kelas ?: '-') ?></td>
                                                <td class="small">
                                                    <?php if (!empty($u->izin_ortu)): ?>
                                                        <span class="badge badge-info"><?= html_escape(strtoupper($u->izin_ortu->jenis_izin)) ?> (<?= html_escape($u->izin_ortu->status_persetujuan) ?>)</span>
                                                        <div class="text-muted"><?= html_escape($u->izin_ortu->keterangan) ?></div>
                                                    <?php else: ?>
                                                        <span class="text-muted">Belum ada kabar</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-right">
                                                    <button type="button" class="btn btn-xs btn-outline-success" onclick="scanManualStudent(<?= (int)$u->id_siswa ?>)" title="Hadir Lupa Kartu"><i class="fas fa-check"></i> Hadir</button>
                                                    <button type="button" class="btn btn-xs btn-outline-info" onclick="markPiketIzin(<?= (int)$u->id_siswa ?>, '<?= html_escape($u->nama) ?>')" title="Tandai Sakit/Izin"><i class="fas fa-notes-medical"></i> Izin</button>
                                                    <button type="button" class="btn btn-xs btn-outline-danger" onclick="confirmSingleCutoff(<?= (int)$u->id_siswa ?>)" title="Konfirmasi Tanpa Keterangan & WA Ortu"><i class="fab fa-whatsapp"></i> Alfa</button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($unscanned)): ?><tr><td colspan="5" class="text-center text-success py-4 small">Seluruh siswa sudah tercatat kehadirannya hari ini.</td></tr><?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script src="<?= base_url('assets/plugins/qrbarcode/html5-qrcode.min.js') ?>"></script>
<script>
var CSRF_NAME = '<?= $csrfName ?>';
var CSRF_HASH = '<?= $csrfHash ?>';
var CURRENT_MODE = '<?= html_escape($default_mode) ?>';
var html5QrScanner = null;
var scanLockedUntil = 0;

function playBeep(type) {
    try {
        var ctx = new (window.AudioContext || window.webkitAudioContext)();
        var osc = ctx.createOscillator();
        var gain = ctx.createGain();
        osc.connect(gain); gain.connect(ctx.destination);
        if (type === 'ok') { osc.frequency.value = 1046; gain.gain.value = 0.16; osc.start(); osc.stop(ctx.currentTime + 0.14); }
        else if (type === 'warn') { osc.frequency.value = 520; gain.gain.value = 0.18; osc.start(); osc.stop(ctx.currentTime + 0.25); }
        else { osc.frequency.value = 240; gain.gain.value = 0.22; osc.start(); osc.stop(ctx.currentTime + 0.35); }
    } catch (e) {}
}

function setScanMode(mode) {
    CURRENT_MODE = mode;
    $('#boxIzinPulang').toggle(mode === 'izin_pulang');
    var labels = { masuk: 'Mode: Masuk Pagi', izin_pulang: 'Mode: Izin Pulang Cepat', pulang: 'Mode: Pulang Sore' };
    $('#activeModeBadge').text(labels[mode] || mode);
    $('#inp_raw_code').focus();
}
setScanMode(CURRENT_MODE);

function submitRawCode(e) {
    if (e) e.preventDefault();
    var code = $.trim($('#inp_raw_code').val());
    if (!code) return false;
    $('#inp_raw_code').val('');
    executeGateScan({ raw_code: code, metode: code.indexOf('NOS-S|') === 0 ? 'qr_scan' : 'barcode_scan' });
    return false;
}

function scanManualStudent(idSiswa) {
    executeGateScan({ id_siswa: idSiswa, metode: 'manual_piket', alasan: CURRENT_MODE === 'izin_pulang' ? $('#inp_alasan').val() : 'Hadir (Lupa Bawa Kartu)' });
}

function executeGateScan(payload) {
    var postData = {
        jenis: CURRENT_MODE,
        metode: payload.metode || 'qr_scan',
        raw_code: payload.raw_code || '',
        id_siswa: payload.id_siswa || 0,
        status_izin: $('#inp_status_izin').val() || 'izin_sakit',
        alasan: payload.alasan !== undefined ? payload.alasan : ($('#inp_alasan').val() || ''),
        penjemput: $('#inp_penjemput').val() || ''
    };
    postData[CSRF_NAME] = CSRF_HASH;

    $.post(base_url + 'presensi/scan_gerbang', postData, function (res) {
        if (!res || !res.status) {
            playBeep('err');
            $('#res_badge').attr('class', 'badge badge-danger px-2 py-1').text('TIDAK DIKENALI');
            $('#res_nama').text(res && res.message ? res.message : 'Kartu tidak dikenali');
            $('#res_meta').text('Pastikan kartu pelajar terdaftar pada tahun pelajaran aktif.');
            $('#res_actions, #res_wa_badge, #res_disiplin_badge').hide();
            return;
        }

        var st = res.student || {};
        var foto = (st.foto && st.foto.indexOf('/') !== -1) ? (base_url + st.foto) : (base_url + 'assets/img/siswa.png');
        $('#res_foto').attr('src', foto);
        $('#res_nama').text((st.nama || '-') + ' (' + (st.nama_kelas || '-') + ')');
        $('#res_meta').text('NIS ' + (st.nis || '-') + ' • ' + (res.message || ''));

        if (res.code === 'duplicate') {
            playBeep('warn');
            $('#res_badge').attr('class', 'badge badge-warning px-2 py-1').text('SUDAH TERCATAT (ANTI-DOUBLE SCAN)');
            $('#res_wa_badge, #res_disiplin_badge, #res_actions').hide();
        } else {
            playBeep('ok');
            var bClass = res.row_status === 'terlambat' ? 'badge-warning' : (res.jenis === 'izin_pulang' ? 'badge-info' : (res.jenis === 'pulang' ? 'badge-primary' : 'badge-success'));
            $('#res_badge').attr('class', 'badge ' + bClass + ' px-2 py-1').text((res.row_status || '').toUpperCase().replace('_', ' ') + ' • ' + (res.waktu_hm || ''));
            if (res.wa_queued_count > 0) {
                $('#res_wa_badge').show().html('<i class="fab fa-whatsapp text-success"></i> WA Ortu Dijadwalkan');
            } else {
                $('#res_wa_badge').hide();
            }
            $('#res_disiplin_badge').toggle(!!res.disiplin_recorded);
            if (res.jenis === 'izin_pulang' && res.id_log) {
                $('#btnCetakSlip').attr('href', base_url + 'presensi/cetak_izin_keluar/' + res.id_log);
                $('#res_actions').show();
            } else {
                $('#res_actions').hide();
            }

            $('#rowEmptyLog').remove();
            var slipBtn = (res.jenis === 'izin_pulang' && res.id_log) ? '<a href="' + base_url + 'presensi/cetak_izin_keluar/' + res.id_log + '" target="_blank" class="btn btn-xs btn-outline-warning"><i class="fas fa-print"></i></a>' : '-';
            var tr = '<tr>' +
                '<td class="small font-weight-bold">' + (res.waktu_hm || '') + '</td>' +
                '<td><div class="font-weight-bold small">' + $('<div>').text(st.nama || '').html() + '</div><div class="text-muted" style="font-size:0.72rem;">' + $('<div>').text(st.nis || '').html() + '</div></td>' +
                '<td class="small">' + $('<div>').text(st.nama_kelas || '-').html() + '</td>' +
                '<td><span class="badge ' + bClass + '">' + $('<div>').text((res.row_status || '').toUpperCase().replace('_', ' ')).html() + '</span></td>' +
                '<td class="small">' + $('<div>').text(postData.metode).html() + (res.wa_queued_count > 0 ? ' <span class="badge badge-light border text-success"><i class="fab fa-whatsapp"></i> WA</span>' : '') + '</td>' +
                '<td class="text-center">' + slipBtn + '</td></tr>';
            $('#tbodyGateLogs').prepend(tr);
            $('#rowUnscanned_' + st.id_siswa).remove();
        }

        if (res.stats) {
            $('#kpi_tepat').text(res.stats.hadir_tepat);
            $('#kpi_telat').text(res.stats.hadir_telat);
            $('#kpi_izin').text(res.stats.izin_sakit);
            $('#kpi_pulang_cepat').text(res.stats.izin_pulang);
            $('#kpi_pulang').text(res.stats.sudah_pulang);
            $('#kpi_belum, #cntBelum').text(res.stats.belum_scan);
        }
    }, 'json');
}

function startCameraScanner() {
    if (typeof Html5Qrcode === 'undefined') { alert('Library kamera belum dimuat.'); return; }
    $('#camHint').hide(); $('#btnStartCam').hide(); $('#btnStopCam').show();
    html5QrScanner = new Html5Qrcode('qr-reader');
    html5QrScanner.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 230, height: 230 } },
        function (decodedText) {
            var now = Date.now();
            if (now < scanLockedUntil) return;
            scanLockedUntil = now + 1800;
            executeGateScan({ raw_code: decodedText, metode: 'qr_scan' });
        },
        function () {}
    ).catch(function (err) {
        alert('Kamera tidak dapat diakses: ' + err);
        stopCameraScanner();
    });
}

function stopCameraScanner() {
    if (html5QrScanner) {
        html5QrScanner.stop().then(function () { html5QrScanner.clear(); }).catch(function () {});
        html5QrScanner = null;
    }
    $('#btnStopCam').hide(); $('#btnStartCam').show(); $('#camHint').show();
}

function doManualSearch() {
    var q = $.trim($('#inp_search_nama').val());
    if (q.length < 2) return;
    $.getJSON(base_url + 'presensi/search_siswa', { q: q }, function (res) {
        var box = $('#manualSearchResults').empty();
        if (!res.items || !res.items.length) {
            box.append('<div class="list-group-item text-muted">Tidak ditemukan.</div>');
            return;
        }
        res.items.forEach(function (it) {
            var btn = $('<button type="button" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-1"></button>');
            btn.append('<span><strong>' + $('<div>').text(it.nama).html() + '</strong> <small class="text-muted">(' + $('<div>').text(it.nama_kelas).html() + ' • ' + $('<div>').text(it.nis).html() + ')</small></span>');
            btn.append('<span class="badge badge-primary">Catat ' + CURRENT_MODE.replace('_', ' ') + '</span>');
            btn.on('click', function () { scanManualStudent(it.id_siswa); box.empty(); $('#inp_search_nama').val(''); });
            box.append(btn);
        });
    });
}
$('#inp_search_nama').on('keyup', function (e) { if (e.key === 'Enter' || this.value.length >= 3) doManualSearch(); });

function confirmSingleCutoff(idSiswa) {
    if (!confirm('Konfirmasi siswa ini belum hadir tanpa keterangan & jadwalkan WA ke orang tua?')) return;
    var d = { aksi: 'alfa', id_siswa: idSiswa, kirim_wa: 1 }; d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/konfirmasi_cutoff', d, function (res) { if (res.status) location.reload(); }, 'json');
}

function submitBulkCutoff() {
    var ids = [];
    $('.chk-cutoff:checked').each(function () { ids.push($(this).val()); });
    if (!ids.length) { alert('Pilih minimal 1 siswa yang belum hadir.'); return; }
    if (!confirm('Konfirmasi ' + ids.length + ' siswa belum hadir & jadwalkan WA ke orang tua?')) return;
    var d = { aksi: 'alfa', 'siswa_ids[]': ids, kirim_wa: 1 }; d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/konfirmasi_cutoff', d, function (res) { alert(res.message); location.reload(); }, 'json');
}

function markPiketIzin(idSiswa, nama) {
    var ket = prompt('Masukkan keterangan Sakit/Izin untuk ' + nama + ' (mis. Sakit demam / Izin keluarga):', 'Sakit (konfirmasi orang tua)');
    if (ket === null) return;
    var d = { aksi: 'izin_manual', id_siswa: idSiswa, status_izin: 'izin_sakit', alasan: ket }; d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/konfirmasi_cutoff', d, function (res) { if (res.status) location.reload(); else alert(res.message); }, 'json');
}
</script>
