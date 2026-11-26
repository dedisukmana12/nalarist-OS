<?php defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$dis = $can_manage ? '' : 'disabled';
$curMode = $wa_cfg->mode ?? 'app_only';
$curProv = $wa_cfg->provider ?? 'fonnte';
?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fab fa-whatsapp text-success mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="d-flex flex-wrap" style="gap: 0.5rem;">
                    <button type="button" class="btn btn-sm btn-outline-success" onclick="processQueueNow()"><i class="fas fa-paper-plane mr-1"></i> Proses Antrean Sekarang</button>
                    <a href="<?= base_url('presensi/gerbang') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-camera mr-1"></i> Scanner Gerbang</a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if ($this->session->flashdata('presensi_flash')): ?>
                <div class="alert alert-success py-2 small"><?= html_escape($this->session->flashdata('presensi_flash')) ?></div>
            <?php endif; ?>

            <!-- KPI Outbox Cards -->
            <div class="row">
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-warning"><i class="fas fa-hourglass-half"></i></span><div class="info-box-content"><span class="info-box-text">Antri Dikirim</span><span class="info-box-number" id="wa_kpi_antri"><?= (int)$outbox_stats['antri'] ?></span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-success"><i class="fas fa-check-double"></i></span><div class="info-box-content"><span class="info-box-text">Terkirim</span><span class="info-box-number" id="wa_kpi_terkirim"><?= (int)$outbox_stats['terkirim'] ?></span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-danger"><i class="fas fa-exclamation-circle"></i></span><div class="info-box-content"><span class="info-box-text">Gagal / Retry</span><span class="info-box-number" id="wa_kpi_gagal"><?= (int)$outbox_stats['gagal'] ?></span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-info"><i class="fas fa-mobile-alt"></i></span><div class="info-box-content"><span class="info-box-text">Log Mode App-Only</span><span class="info-box-number" id="wa_kpi_dilewati"><?= (int)$outbox_stats['dilewati'] ?></span></div></div></div>
            </div>

            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-pills nav-sm">
                        <li class="nav-item mr-1"><a class="nav-link py-1 px-3 small <?= $tab === 'mode' ? 'active' : '' ?>" href="<?= base_url('presensi/whatsapp?tab=mode') ?>">1. Mode Pengiriman &amp; Koneksi WA</a></li>
                        <li class="nav-item mr-1"><a class="nav-link py-1 px-3 small <?= $tab === 'template' ? 'active' : '' ?>" href="<?= base_url('presensi/whatsapp?tab=template') ?>">2. Template Pesan Otomatis</a></li>
                        <li class="nav-item"><a class="nav-link py-1 px-3 small <?= $tab === 'outbox' ? 'active' : '' ?>" href="<?= base_url('presensi/whatsapp?tab=outbox') ?>">3. Antrean &amp; Log Outbox (<?= (int)$outbox_stats['total'] ?>)</a></li>
                    </ul>
                </div>

                <?php if ($tab === 'mode'): ?>
                    <div class="card-body">
                        <div class="row">
                            <!-- Left Column: Mode & Provider Form -->
                            <div class="col-lg-7">
                                <form method="post" action="<?= base_url('presensi/save_whatsapp') ?>">
                                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                    <input type="hidden" name="return_tab" value="mode">

                                    <h6 class="font-weight-bold mb-2">Pilih Mode Pengiriman Notifikasi</h6>

                                    <!-- Mode 1 -->
                                    <label class="d-block border rounded p-3 mb-2" style="cursor:pointer;">
                                        <div class="d-flex align-items-start" style="gap:0.65rem;">
                                            <input type="radio" name="mode" value="app_only" <?= $curMode === 'app_only' ? 'checked' : '' ?> onchange="toggleModePanels(this.value)" <?= $dis ?> style="margin-top:4px;">
                                            <div>
                                                <div class="font-weight-bold">Mode 1: Hanya Aplikasi / Portal NOS Parent (WA Nonaktif)</div>
                                                <div class="small text-muted">Setiap scan langsung tampil real-time di beranda NOS Parent orang tua dan log disimpan di outbox tanpa mengirim pesan WhatsApp keluar.</div>
                                            </div>
                                        </div>
                                    </label>

                                    <!-- Mode 2 -->
                                    <label class="d-block border rounded p-3 mb-2" style="cursor:pointer;">
                                        <div class="d-flex align-items-start" style="gap:0.65rem;">
                                            <input type="radio" name="mode" value="self_hosted_bridge" <?= $curMode === 'self_hosted_bridge' ? 'checked' : '' ?> onchange="toggleModePanels(this.value)" <?= $dis ?> style="margin-top:4px;">
                                            <div>
                                                <div class="font-weight-bold text-success">Mode 2: WhatsApp Mandiri Server NOS (Gratis Rp 0/Bulan — Scan QR)</div>
                                                <div class="small text-muted">Menggunakan engine WhatsApp Web Bridge lokal di server NOS ini. Cukup scan QR Code di panel kanan menggunakan 1 nomor WA khusus Admin/Informasi Madrasah.</div>
                                            </div>
                                        </div>
                                    </label>

                                    <!-- Mode 3 -->
                                    <label class="d-block border rounded p-3 mb-3" style="cursor:pointer;">
                                        <div class="d-flex align-items-start" style="gap:0.65rem;">
                                            <input type="radio" name="mode" value="cloud_api" <?= $curMode === 'cloud_api' ? 'checked' : '' ?> onchange="toggleModePanels(this.value)" <?= $dis ?> style="margin-top:4px;">
                                            <div>
                                                <div class="font-weight-bold text-primary">Mode 3: Layanan WA Gateway Berlangganan (Fonnte / Wablas / WooWA / Custom API)</div>
                                                <div class="small text-muted">Siap pakai kapan saja madrasah berlangganan layanan WA Gateway pihak ketiga. Cukup pilih provider dan tempel Token API.</div>
                                            </div>
                                        </div>
                                    </label>

                                    <!-- Cloud API Settings Box -->
                                    <div id="boxCloudApi" class="border rounded p-3 mb-3 bg-light" style="<?= $curMode === 'cloud_api' ? '' : 'display:none;' ?>">
                                        <h6 class="font-weight-bold text-primary mb-2"><i class="fas fa-cloud mr-1"></i> Konfigurasi Koneksi WA Gateway Berlangganan</h6>
                                        <div class="form-row">
                                            <div class="col-md-4 form-group">
                                                <label class="small font-weight-bold">Provider Gateway</label>
                                                <select name="provider" id="sel_provider" class="form-control form-control-sm" onchange="applyProviderPreset(this.value)" <?= $dis ?>>
                                                    <option value="fonnte" <?= $curProv === 'fonnte' ? 'selected' : '' ?>>Fonnte</option>
                                                    <option value="wablas" <?= $curProv === 'wablas' ? 'selected' : '' ?>>Wablas</option>
                                                    <option value="woowa" <?= $curProv === 'woowa' ? 'selected' : '' ?>>WooWA</option>
                                                    <option value="custom_http" <?= $curProv === 'custom_http' ? 'selected' : '' ?>>Custom HTTP Webhook</option>
                                                </select>
                                            </div>
                                            <div class="col-md-8 form-group">
                                                <label class="small font-weight-bold">Endpoint API URL</label>
                                                <input type="text" name="api_url" id="inp_api_url" class="form-control form-control-sm" value="<?= html_escape($wa_cfg->api_url ?? 'https://api.fonnte.com/send') ?>" <?= $dis ?>>
                                            </div>
                                        </div>
                                        <div class="form-row">
                                            <div class="col-md-8 form-group mb-0">
                                                <label class="small font-weight-bold">API Token / Secret Key</label>
                                                <input type="password" name="api_token" class="form-control form-control-sm" value="<?= html_escape($wa_cfg->api_token ?? '') ?>" placeholder="Tempel Token API dari dashboard provider..." <?= $dis ?>>
                                            </div>
                                            <div class="col-md-4 form-group mb-0">
                                                <label class="small font-weight-bold">Nomor Pengirim (Opsional)</label>
                                                <input type="text" name="sender_number" class="form-control form-control-sm" value="<?= html_escape($wa_cfg->sender_number ?? '') ?>" placeholder="628..." <?= $dis ?>>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Anti-Spam Throttling Box -->
                                    <div class="border rounded p-3 mb-3">
                                        <h6 class="font-weight-bold mb-2"><i class="fas fa-shield-alt text-success mr-1"></i> Pengaman Anti-Blokir &amp; Jeda Antrean (Smart Throttling)</h6>
                                        <div class="form-row">
                                            <div class="col-md-4 form-group mb-0">
                                                <label class="small font-weight-bold">Jeda Minimum (detik)</label>
                                                <input type="number" min="1" max="60" name="jeda_min_detik" class="form-control form-control-sm" value="<?= (int)($wa_cfg->jeda_min_detik ?? 3) ?>" <?= $dis ?>>
                                            </div>
                                            <div class="col-md-4 form-group mb-0">
                                                <label class="small font-weight-bold">Jeda Maksimum (detik)</label>
                                                <input type="number" min="2" max="120" name="jeda_maks_detik" class="form-control form-control-sm" value="<?= (int)($wa_cfg->jeda_maks_detik ?? 6) ?>" <?= $dis ?>>
                                            </div>
                                            <div class="col-md-4 form-group mb-0">
                                                <label class="small font-weight-bold">Maksimal Percobaan Ulang</label>
                                                <input type="number" min="1" max="10" name="maks_percobaan" class="form-control form-control-sm" value="<?= (int)($wa_cfg->maks_percobaan ?? 3) ?>" <?= $dis ?>>
                                            </div>
                                        </div>
                                    </div>

                                    <?php if ($can_manage): ?>
                                        <button type="submit" class="btn btn-sm btn-primary font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Mode &amp; Pengaturan WhatsApp</button>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <!-- Right Column: Self-Hosted QR Bridge Panel + Test Send -->
                            <div class="col-lg-5 mt-3 mt-lg-0">
                                <div class="card mb-3 border-success">
                                    <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                                        <strong><i class="fas fa-qrcode mr-1"></i> Panel WhatsApp Mandiri (Scan QR)</strong>
                                        <span class="badge badge-light text-success" id="bridgeStateBadge"><?= html_escape(strtoupper($bridge_status['state'] ?? 'stopped')) ?></span>
                                    </div>
                                    <div class="card-body text-center">
                                        <div id="bridgeQrContainer" class="my-2 d-flex justify-content-center align-items-center" style="min-height:190px;">
                                            <div class="text-muted small">Klik <strong>Tampilkan QR / Hubungkan</strong> untuk menautkan WhatsApp Madrasah.</div>
                                        </div>
                                        <div id="bridgeInfoText" class="small text-muted mb-3">
                                            Gunakan 1 nomor WA khusus Admin/Informasi Madrasah. Buka WhatsApp di HP &rarr; <strong>Perangkat Tertaut</strong> &rarr; <strong>Tautkan Perangkat</strong>.
                                        </div>
                                        <div class="d-flex justify-content-center flex-wrap" style="gap:0.45rem;">
                                            <button type="button" class="btn btn-xs btn-success font-weight-bold" onclick="triggerBridgeAction('connect')"><i class="fas fa-qrcode mr-1"></i> Tampilkan QR / Hubungkan</button>
                                            <button type="button" class="btn btn-xs btn-outline-primary" onclick="refreshBridgeStatus()"><i class="fas fa-sync-alt mr-1"></i> Cek Status</button>
                                            <button type="button" class="btn btn-xs btn-outline-danger" onclick="triggerBridgeAction('logout')"><i class="fas fa-unlink mr-1"></i> Putuskan</button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Uji Kirim WA -->
                                <div class="card mb-0">
                                    <div class="card-header"><strong><i class="fas fa-vial mr-1 text-primary"></i> Uji Coba Kirim Pesan WhatsApp</strong></div>
                                    <div class="card-body">
                                        <div class="form-group mb-2">
                                            <label class="small font-weight-bold mb-1">Nomor WA Tujuan Uji</label>
                                            <input type="text" id="test_wa_phone" class="form-control form-control-sm" placeholder="Mis. 085798040001">
                                        </div>
                                        <div class="form-group mb-2">
                                            <label class="small font-weight-bold mb-1">Pesan Uji</label>
                                            <textarea id="test_wa_msg" class="form-control form-control-sm" rows="2">Assalamu'alaikum, ini pesan uji coba sistem Presensi & Notifikasi WhatsApp NOS MA Bojongjati.</textarea>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-success btn-block font-weight-bold" onclick="sendTestWa()"><i class="fab fa-whatsapp mr-1"></i> Kirim Pesan Uji Sekarang</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php elseif ($tab === 'template'): ?>
                    <form method="post" action="<?= base_url('presensi/save_whatsapp') ?>" class="card-body">
                        <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                        <input type="hidden" name="return_tab" value="template">
                        <input type="hidden" name="mode" value="<?= html_escape($curMode) ?>">
                        <input type="hidden" name="provider" value="<?= html_escape($curProv) ?>">
                        <input type="hidden" name="api_url" value="<?= html_escape($wa_cfg->api_url ?? '') ?>">
                        <input type="hidden" name="api_token" value="<?= html_escape($wa_cfg->api_token ?? '') ?>">
                        <input type="hidden" name="sender_number" value="<?= html_escape($wa_cfg->sender_number ?? '') ?>">
                        <input type="hidden" name="jeda_min_detik" value="<?= (int)($wa_cfg->jeda_min_detik ?? 3) ?>">
                        <input type="hidden" name="jeda_maks_detik" value="<?= (int)($wa_cfg->jeda_maks_detik ?? 6) ?>">
                        <input type="hidden" name="maks_percobaan" value="<?= (int)($wa_cfg->maks_percobaan ?? 3) ?>">

                        <div class="alert alert-info py-2 small">
                            <strong>Variabel Otomatis yang Tersedia:</strong>
                            <code>{nama}</code>, <code>{nis}</code>, <code>{kelas}</code>, <code>{sekolah}</code>, <code>{hari_tanggal}</code>, <code>{jam}</code>, <code>{menit}</code>, <code>{alasan}</code>, <code>{penjemput}</code>, <code>{jam_ke}</code>
                        </div>

                        <?php
                        $tplList = [
                            'tpl_masuk_tepat' => '1. Scan Masuk Pagi (Tepat Waktu)',
                            'tpl_masuk_telat' => '2. Scan Masuk Pagi (Terlambat)',
                            'tpl_izin_pulang' => '3. Izin Pulang Cepat (Sakit / Dijemput / Dispensasi)',
                            'tpl_pulang'      => '4. Scan Pulang Sore',
                            'tpl_cutoff_alfa' => '5. Konfirmasi Belum Hadir Pagi (Cut-Off)',
                            'tpl_bolos_kbm'   => '6. Peringatan Darurat Siswa Meninggalkan KBM / Kabur (Lapis 1)',
                            'tpl_guru_kosong' => '7. Pengingat WA ke Guru Mapel (Kelas Kosong Belum Check-In)',
                        ];
                        foreach ($tplList as $field => $label): ?>
                            <div class="form-group">
                                <label class="small font-weight-bold"><?= html_escape($label) ?></label>
                                <textarea name="<?= $field ?>" class="form-control form-control-sm" rows="2" <?= $dis ?>><?= html_escape($wa_cfg->$field ?? '') ?></textarea>
                            </div>
                        <?php endforeach; ?>

                        <?php if ($can_manage): ?>
                            <button type="submit" class="btn btn-sm btn-primary font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Semua Template Pesan</button>
                        <?php endif; ?>
                    </form>

                <?php else: ?>
                    <div class="card-body border-bottom d-flex justify-content-between align-items-center flex-wrap" style="gap:0.5rem;">
                        <div class="btn-group btn-group-sm">
                            <?php foreach (['' => 'Semua', 'antri' => 'Antri', 'terkirim' => 'Terkirim', 'gagal' => 'Gagal', 'dilewati_mode_off' => 'Mode App-Only'] as $k => $lbl): ?>
                                <a href="<?= base_url('presensi/whatsapp?tab=outbox' . ($k ? '&status=' . $k : '')) ?>" class="btn btn-outline-secondary <?= $filter_status === $k ? 'active' : '' ?>"><?= $lbl ?></a>
                            <?php endforeach; ?>
                        </div>
                        <div class="d-flex flex-wrap" style="gap:0.4rem;">
                            <button type="button" class="btn btn-xs btn-success font-weight-bold" onclick="processQueueNow()"><i class="fas fa-play mr-1"></i> Proses Antrean</button>
                            <button type="button" class="btn btn-xs btn-warning font-weight-bold" onclick="retryAllOutbox(1)"><i class="fas fa-redo mr-1"></i> Jadwalkan Ulang Gagal &amp; Tertunda</button>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0 align-middle">
                                <thead><tr><th>Jadwal Kirim</th><th>Tujuan</th><th>Kategori</th><th>Isi Pesan</th><th>Status</th><th class="text-center">Aksi</th></tr></thead>
                                <tbody>
                                <?php foreach ($outbox_list as $o):
                                    $b = $o->status === 'terkirim' ? 'badge-success' : ($o->status === 'gagal' ? 'badge-danger' : ($o->status === 'antri' ? 'badge-warning' : 'badge-secondary'));
                                    ?>
                                    <tr>
                                        <td class="small"><?= html_escape($o->jadwal_kirim) ?></td>
                                        <td class="small"><strong><?= html_escape($o->tujuan) ?></strong><div class="text-muted"><?= html_escape($o->nama_penerima ?: '-') ?></div></td>
                                        <td class="small"><code><?= html_escape($o->jenis) ?></code></td>
                                        <td class="small" style="max-width:360px;"><?= html_escape($o->pesan) ?><?php if (!empty($o->error)): ?><div class="text-danger" style="font-size:0.72rem;"><?= html_escape($o->error) ?></div><?php endif; ?></td>
                                        <td><span class="badge <?= $b ?>"><?= html_escape(strtoupper($o->status)) ?></span></td>
                                        <td class="text-center">
                                            <?php if ($o->status !== 'terkirim'): ?>
                                                <button type="button" class="btn btn-xs btn-outline-primary" onclick="retrySingleOutbox(<?= (int)$o->id ?>)" title="Jadwalkan Kirim Ulang"><i class="fas fa-redo"></i></button>
                                            <?php else: ?>
                                                <span class="text-success small"><i class="fas fa-check"></i></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($outbox_list)): ?><tr><td colspan="6" class="text-center text-muted py-4 small">Belum ada pesan di antrean outbox.</td></tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</div>

<script src="<?= base_url('assets/plugins/qrbarcode/qrcode.js') ?>"></script>
<script>
var CSRF_NAME = '<?= $csrfName ?>';
var CSRF_HASH = '<?= $csrfHash ?>';
var INITIAL_BRIDGE = <?= json_encode($bridge_status, JSON_UNESCAPED_UNICODE) ?>;

function toggleModePanels(mode) {
    $('#boxCloudApi').toggle(mode === 'cloud_api');
}

function applyProviderPreset(prov) {
    var urls = {
        fonnte: 'https://api.fonnte.com/send',
        wablas: 'https://pati.wablas.com/api/send-message',
        woowa: 'https://notifapi.com/send_message',
        custom_http: 'https://example.com/api/whatsapp/send'
    };
    if (urls[prov]) $('#inp_api_url').val(urls[prov]);
}

function renderBridgeUi(b) {
    if (!b) return;
    var state = (b.state || 'stopped').toUpperCase();
    $('#bridgeStateBadge').text(state);
    var box = $('#bridgeQrContainer').empty();
    if (b.state === 'connected') {
        var uid = (b.user && b.user.id) ? b.user.id : 'Perangkat Tertaut';
        box.html('<div class="p-3 text-success"><i class="fas fa-check-circle fa-3x mb-2"></i><div class="font-weight-bold">WhatsApp Mandiri Terhubung</div><small>' + $('<div>').text(uid).html() + '</small></div>');
    } else if (b.qr) {
        try {
            var q = qrcode(0, 'M'); q.addData(b.qr); q.make();
            box.html(q.createSvgTag({ cellSize: 4, margin: 2, scalable: true }));
            var svg = box.find('svg')[0];
            if (svg) { svg.style.width = '200px'; svg.style.height = '200px'; }
        } catch (e) {
            box.text('Gagal merender QR.');
        }
    } else if (b.state === 'connecting') {
        box.html('<div class="p-3 text-info"><i class="fas fa-spinner fa-spin fa-2x mb-2"></i><div>Menyiapkan sesi QR WhatsApp Web...</div></div>');
        setTimeout(refreshBridgeStatus, 2500);
    } else {
        box.html('<div class="p-3 text-muted small">' + $('<div>').text(b.last_error || 'Klik Tampilkan QR / Hubungkan untuk memulai sesi WhatsApp Mandiri.').html() + '</div>');
    }
}
renderBridgeUi(INITIAL_BRIDGE);

function refreshBridgeStatus() {
    $.getJSON(base_url + 'presensi/wa_bridge_status', function (res) {
        if (res && res.bridge) renderBridgeUi(res.bridge);
        if (res && res.stats) {
            $('#wa_kpi_antri').text(res.stats.antri);
            $('#wa_kpi_terkirim').text(res.stats.terkirim);
            $('#wa_kpi_gagal').text(res.stats.gagal);
            $('#wa_kpi_dilewati').text(res.stats.dilewati);
        }
    });
}

function triggerBridgeAction(aksi) {
    var d = { aksi: aksi }; d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/wa_bridge_action', d, function (res) {
        if (res && res.bridge) renderBridgeUi(res.bridge);
        setTimeout(refreshBridgeStatus, 2200);
    }, 'json');
}

function sendTestWa() {
    var d = { tujuan: $('#test_wa_phone').val(), pesan: $('#test_wa_msg').val() };
    d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/wa_test_send', d, function (res) {
        alert(res && res.message ? res.message : 'Selesai');
        refreshBridgeStatus();
    }, 'json');
}

function processQueueNow() {
    var d = {}; d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/wa_process_queue', d, function (res) {
        alert(res && res.message ? res.message : 'Antrean diproses.');
        location.reload();
    }, 'json');
}

function retrySingleOutbox(id) {
    var d = { id: id, include_mode_off: 1 }; d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/wa_retry', d, function (res) {
        alert(res && res.message ? res.message : 'Dijadwalkan ulang.');
        location.reload();
    }, 'json');
}

function retryAllOutbox(incOff) {
    var d = { include_mode_off: incOff ? 1 : 0 }; d[CSRF_NAME] = CSRF_HASH;
    $.post(base_url + 'presensi/wa_retry', d, function (res) {
        alert(res && res.message ? res.message : 'Dijadwalkan ulang.');
        location.reload();
    }, 'json');
}
</script>
