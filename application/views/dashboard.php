<?php
$kpi_map = [
    'Siswa'           => ['icon' => 'users',      'tone' => 'emerald'],
    'Rombel'          => ['icon' => 'school',     'tone' => 'blue'],
    'Guru'            => ['icon' => 'user-check', 'tone' => 'green'],
    'Wali Kelas'      => ['icon' => 'briefcase',  'tone' => 'purple'],
    'Mapel'           => ['icon' => 'book',       'tone' => 'gold'],
    'Ekstrakurikuler' => ['icon' => 'award',      'tone' => 'rose'],
];
$admin_name = !empty($profile->nama_lengkap) ? $profile->nama_lengkap : 'Administrator';
?>
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
    <section class="content pt-3">
        <div class="container-fluid">
            <!-- Executive Greeting Banner -->
            <div class="nos-welcome-banner">
                <div>
                    <h1 class="nos-welcome-title">Selamat Datang, <?= html_escape($admin_name) ?></h1>
                    <p class="nos-welcome-sub">
                        <?= html_escape($setting->sekolah ?? 'Portal Akademik') ?> &bull;
                        Tahun Pelajaran <?= html_escape($tp_active->tahun ?? '-') ?> (<?= html_escape($smt_active->nama_smt ?? '-') ?>)
                    </p>
                </div>
                <div class="nos-welcome-actions">
                    <a href="<?= base_url('cbtbanksoal') ?>" class="nos-welcome-btn"><?= nos_icon('folder', 15) ?> Bank Soal</a>
                    <a href="<?= base_url('cbtjadwal') ?>" class="nos-welcome-btn"><?= nos_icon('calendar', 15) ?> Jadwal Ujian</a>
                    <a href="<?= base_url('cbtstatus') ?>" class="nos-welcome-btn"><?= nos_icon('activity', 15) ?> Monitor Ujian</a>
                    <a href="<?= base_url('aichat') ?>" class="nos-welcome-btn"><?= nos_icon('sparkles', 15) ?> AI Asisten</a>
                </div>
            </div>

            <!-- Bento KPI Grid -->
            <div class="nos-kpi-grid">
                <?php foreach ($info_box as $info) :
                    $meta = $kpi_map[$info->title] ?? ['icon' => 'layers', 'tone' => 'emerald'];
                    ?>
                    <a href="<?= base_url($info->url) ?>" class="nos-kpi-card">
                        <div class="nos-kpi-top">
                            <span class="nos-kpi-icon tone-<?= $meta['tone'] ?>">
                                <?= nos_icon($meta['icon'], 19) ?>
                            </span>
                            <span class="text-muted" style="font-size: 0.74rem;"><?= nos_icon('trending-up', 14) ?></span>
                        </div>
                        <div>
                            <div class="nos-kpi-value"><?= $info->total ?></div>
                            <div class="nos-kpi-label"><?= html_escape($info->title) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="row">
                <!-- Left Column: Jadwal Hari Ini + Aktivitas -->
                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('calendar', 17) ?>
                                <span>Jadwal Hari Ini</span>
                            </div>
                            <div class="card-tools">
                                <a href="<?= base_url('kelasjadwal') ?>" class="btn btn-sm btn-default">
                                    Kelola
                                </a>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <?php if (!empty($kelases)): ?>
                                <ul class="nav nav-pills nos-pill-scroll">
                                    <?php $no = 1; foreach ($kelases as $ky => $kelas) : ?>
                                        <li class="nav-item">
                                            <a class="nav-link <?= $no == 1 ? 'active' : '' ?>" href="#tab_<?= $ky ?>" data-toggle="tab"><?= html_escape($kelas) ?></a>
                                        </li>
                                    <?php $no++; endforeach; ?>
                                </ul>
                            <?php endif; ?>

                            <?php if (count($jadwals) > 0 && count($kbms) > 0): ?>
                                <div class="tab-content">
                                    <?php $no = 1; foreach ($kelases as $ky => $kelas) :
                                        $arrIst = [];
                                        $arrDur = [];
                                        if (isset($kbms[$ky]->istirahat)) {
                                            foreach ($kbms[$ky]->istirahat as $istirahat) {
                                                $arrIst[] = $istirahat['ist'];
                                                $arrDur[$istirahat['ist']] = $istirahat['dur'];
                                            }
                                        }
                                        ?>
                                        <div class="tab-pane <?= $no == 1 ? 'active' : '' ?>" id="tab_<?= $ky ?>">
                                            <?php if (isset($kbms[$ky])) : ?>
                                                <div class="table-responsive">
                                                    <table class="w-100 table table-sm mb-0">
                                                        <tbody>
                                                        <?php
                                                        $jamMulai = new DateTime($kbms[$ky]->kbm_jam_mulai);
                                                        $jamSampai = new DateTime($kbms[$ky]->kbm_jam_mulai);
                                                        for ($i = 0; $i < $kbms[$ky]->kbm_jml_mapel_hari; $i++) :
                                                            $jamke = $i + 1;
                                                            if (in_array($jamke, $arrIst)) :
                                                                $jamSampai->add(new DateInterval('PT' . $arrDur[$jamke] . 'M'));
                                                                ?>
                                                                <tr class="jam" data-jamke="<?= $jamke ?>">
                                                                    <td class="align-middle text-muted nos-tabular" style="width: 130px;">
                                                                        <?= $jamMulai->format('H:i') ?> - <?= $jamSampai->format('H:i') ?>
                                                                    </td>
                                                                    <td class="align-middle"><span class="badge badge-warning">ISTIRAHAT</span></td>
                                                                </tr>
                                                                <?php $jamMulai->add(new DateInterval('PT' . $arrDur[$jamke] . 'M'));
                                                            else :
                                                                $jamSampai->add(new DateInterval('PT' . $kbms[$ky]->kbm_jam_pel . 'M'));
                                                                ?>
                                                                <tr class="jam" data-jamke="<?= $jamke ?>">
                                                                    <td class="align-middle text-muted nos-tabular" style="width: 130px;">
                                                                        <?= $jamMulai->format('H:i') ?> - <?= $jamSampai->format('H:i') ?>
                                                                    </td>
                                                                    <td class="align-middle font-weight-bold">
                                                                        <?= isset($jadwals[$ky][$jamke]) && $jadwals[$ky][$jamke]->kode != null ? html_escape($jadwals[$ky][$jamke]->kode) : '<span class="text-muted">--</span>' ?>
                                                                    </td>
                                                                </tr>
                                                                <?php $jamMulai->add(new DateInterval('PT' . $kbms[$ky]->kbm_jam_pel . 'M'));
                                                            endif;
                                                        endfor; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            <?php else: ?>
                                                <div class="p-4 text-center text-muted small">
                                                    Jadwal untuk kelas <?= html_escape($kelas) ?> belum dibuat.
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php $no++; endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="p-4 text-center text-muted small">Tidak ada jadwal hari ini.</div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-header">
                            <div class="card-title d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('activity', 17) ?>
                                <span>Aktivitas Terbaru</span>
                            </div>
                            <div class="card-tools">
                                <button type="button" onclick="hapusLogAktivitas()" class="btn btn-sm btn-default text-danger" title="Bersihkan Log Aktivitas">
                                    <i class="fa fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body">
                            <div id="log-list" class="nos-log-list"></div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Penilaian & Live Token + Pengumuman -->
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-header">
                            <div class="card-title d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('graduation', 17) ?>
                                <span>Ringkasan Penilaian &amp; CBT</span>
                            </div>
                            <div class="card-tools">
                                <a href="<?= base_url('cbttoken') ?>" class="btn btn-sm btn-primary">
                                    <?= nos_icon('key', 14) ?> Kelola Token
                                </a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($ujian_box as $info) : ?>
                                    <div class="col-md-4 col-6 mb-3">
                                        <a href="<?= base_url($info->url) ?>" class="text-decoration-none">
                                            <div class="info-box p-2 mb-0">
                                                <div class="info-box-content p-1">
                                                    <span class="info-box-text"><?= html_escape($info->title) ?></span>
                                                    <span class="info-box-number"><?= $info->total ?></span>
                                                </div>
                                            </div>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                                <div class="col-md-4 col-12 mb-3">
                                    <div class="nos-token-tile">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <span style="font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--nos-accent-hover);">Token Ujian</span>
                                            <small class="d-none text-muted nos-tabular" id="interval">-- : -- : --</small>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between">
                                            <span class="nos-token-code" id="token-view"><?= $token->token != null ? html_escape($token->token) : '------' ?></span>
                                            <button type="button" class="btn btn-xs btn-default" onclick="copyDashToken()" title="Salin Token">
                                                <i class="far fa-copy"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <hr class="mt-1 mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="font-weight-bold mb-0">Penilaian Hari Ini</h6>
                                <span class="badge badge-primary"><?= buat_tanggal(date('D, d M Y')) ?></span>
                            </div>
                            <div class="table-responsive">
                                <?php
                                $no = 1;
                                $jadwal_ujian = $jadwals_ujian[date('Y-m-d')] ?? [];
                                if (count($jadwal_ujian) > 0) : ?>
                                    <table id="tbl-penilaian" class="table table-bordered table-sm mb-0">
                                        <thead>
                                        <tr>
                                            <th class="text-center align-middle">No</th>
                                            <th class="text-center align-middle">Ruang</th>
                                            <th class="text-center align-middle">Sesi</th>
                                            <th class="text-center align-middle">Mata Pelajaran</th>
                                            <th class="align-middle">Pengawas</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php
                                        foreach ($ruangs as $ruang => $sesis) :
                                            foreach ($sesis as $sesi) :
                                                foreach ($jadwal_ujian as $jadwal) :
                                                    $id_guru = isset($pengawas[$jadwal[0]->id_jadwal][$ruang][$sesi->sesi_id])
                                                        ? explode(',', $pengawas[$jadwal[0]->id_jadwal][$ruang][$sesi->sesi_id]->id_guru ?? '')
                                                        : [];
                                                    $total_peserta = 0;
                                                    foreach ($jadwal as $jdw) {
                                                        foreach ($jdw->bank_kelas as $bank_kelas) {
                                                            foreach ($jdw->peserta as $peserta) {
                                                                $cnt = isset($peserta[$ruang][$sesi->sesi_id]) ? count($peserta[$ruang][$sesi->sesi_id]) : 0;
                                                                if ($bank_kelas['kelas_id'] != null && $cnt > 0) {
                                                                    $total_peserta += $cnt;
                                                                }
                                                            }
                                                        }
                                                    }
                                                    if ($total_peserta > 0) : ?>
                                                        <tr>
                                                            <td class="text-center align-middle"><?= $no ?></td>
                                                            <td class="text-center align-middle font-weight-bold"><?= html_escape($sesi->nama_ruang) ?></td>
                                                            <td class="text-center align-middle"><?= html_escape($sesi->nama_sesi) ?></td>
                                                            <td class="text-center align-middle"><span class="badge badge-info"><?= html_escape($jadwal[0]->kode) ?></span></td>
                                                            <td class="align-middle crop-text-table">
                                                                <?php foreach ($id_guru as $ig) {
                                                                    echo isset($gurus[$ig]) ? '<p class="p-0 m-0">' . html_escape($gurus[$ig]) . '</p>' : '';
                                                                } ?>
                                                            </td>
                                                        </tr>
                                                    <?php endif;
                                                endforeach;
                                            endforeach;
                                            $no++;
                                        endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php else: ?>
                                    <div class="alert alert-default-info text-center mb-0 py-3">
                                        Tidak ada jadwal penilaian yang berlangsung hari ini.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-3">
                        <div class="card-header">
                            <div class="card-title d-flex align-items-center" style="gap: 0.45rem;">
                                <?= nos_icon('megaphone', 17) ?>
                                <span>Info &amp; Pengumuman</span>
                            </div>
                            <div class="card-tools">
                                <a href="<?= base_url('pengumuman') ?>" class="btn btn-sm btn-default">Buat Pengumuman</a>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="konten-pengumuman">
                                <div id="pengumuman"></div>
                                <p id="loading-post" class="text-center d-none">
                                    <br/><i class="fa fa-spin fa-circle-o-notch"></i> Memuat...
                                </p>
                                <div id="loadmore-post" onclick="getPosts()" class="text-center mt-4 loadmore d-none">
                                    <div class="btn btn-default">Muat Pengumuman lainnya ...</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="modal fade" id="komentarModal" tabindex="-1" role="dialog" aria-labelledby="komentarLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="komentarLabel">Tulis Komentar</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <img class="img-fluid img-circle img-sm" src="<?= base_url('assets/img/siswa.png') ?>" alt="Avatar">
                <div class="img-push">
                    <?= form_open('create', array('id' => 'komentar')) ?>
                    <input type="hidden" id="id-post" name="id_post" value="">
                    <div class="input-group">
                        <input type="text" name="text" placeholder="Tulis komentar ..." class="form-control" required>
                        <span class="input-group-append">
                            <button type="submit" class="btn btn-primary">Kirim</button>
                        </span>
                    </div>
                    <?= form_close() ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="balasanModal" tabindex="-1" role="dialog" aria-labelledby="balasanLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="balasanLabel">Tulis Balasan</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <img class="img-fluid img-circle img-sm" src="<?= base_url('assets/img/siswa.png') ?>" alt="Avatar">
                <div class="img-push">
                    <?= form_open('create', array('id' => 'balasan')) ?>
                    <input type="hidden" id="id-comment" name="id_comment" value="">
                    <div class="input-group">
                        <input type="text" name="text" placeholder="Tulis balasan ..." class="form-control" required>
                        <span class="input-group-append">
                            <button type="submit" class="btn btn-primary">Balas</button>
                        </span>
                    </div>
                    <?= form_close() ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
            </div>
        </div>
    </div>
</div>

<script>
    adaJadwalUjian = '<?= !empty($ada_ujian) && is_countable($ada_ujian) ? count($ada_ujian) : 0 ?>';
    localStorage.setItem('ada_jadwal_ujian', adaJadwalUjian);
    function copyDashToken() {
        var t = $('#token-view').text().trim();
        if (!t || t.indexOf('-') !== -1) return;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(t).then(function () {
                showSuccessToast('Token <b>' + t + '</b> disalin.');
            });
        }
    }
</script>
<script src="<?= base_url('assets/app/js/jquery.rowspanizer.js') ?>"></script>
<script src="<?= base_url('assets/app/js/dashboard.js') ?>"></script>
