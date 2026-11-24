<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$isKemenag = ($dokumen->mode_naungan === 'kemenag');
$statusBadge = [
    'draft'    => ['class' => 'badge-warning', 'label' => 'DRAFT'],
    'reviu'    => ['class' => 'badge-info',    'label' => 'REVIU TPK / PENGAWAS'],
    'disahkan' => ['class' => 'badge-success', 'label' => 'DISAHKAN'],
][$dokumen->status] ?? ['class' => 'badge-secondary', 'label' => strtoupper($dokumen->status)];
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <!-- Header Bar -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.75rem;">
                <div>
                    <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                        <h1 class="font-weight-bold mb-0" style="font-size: 1.3rem;">
                            <?= $isKemenag ? 'Kurikulum Madrasah (KURMA)' : 'Kurikulum Satuan Pendidikan (KSP)' ?>
                        </h1>
                        <span class="badge <?= $isKemenag ? 'badge-success' : 'badge-primary' ?> px-2 py-1">
                            <?= $isKemenag ? 'Mode Kemenag · ' . html_escape($dokumen->jenjang_label) : 'Mode Dinas · ' . html_escape($dokumen->jenjang_label) ?>
                        </span>
                        <span class="badge <?= $statusBadge['class'] ?> px-2 py-1"><?= $statusBadge['label'] ?></span>
                    </div>
                    <p class="text-muted small mb-0 mt-1">
                        <?= html_escape($dokumen->judul_dokumen) ?>
                        &bull; Kerangka: <strong><?= $isKemenag ? '8 DPL + Kurikulum Berbasis Cinta (Panca Cinta) &amp; Deep Learning' : '8 Dimensi Profil Lulusan (8 DPL) &amp; Deep Learning' ?></strong>
                    </p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btnRefreshStats">
                        <i class="fas fa-sync-alt mr-1"></i> Tarik Ulang Data DB
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-info" data-toggle="modal" data-target="#modalMetaDokumen">
                        <i class="fas fa-sliders-h mr-1"></i> Identitas &amp; Naungan
                    </button>
                    <a href="<?= base_url('kurikulum/discovery') ?>" class="btn btn-sm btn-primary shadow-sm font-weight-bold">
                        <i class="fas fa-compass mr-1"></i> Guided Discovery (<?= $progress['discovery_pct'] ?>%)
                    </a>
                </div>
            </div>

            <!-- Regulatory Grounding Banner -->
            <div class="alert border-0 shadow-sm mb-3 py-2 px-3 small d-flex align-items-center justify-content-between flex-wrap" style="background: <?= $isKemenag ? '#ecfdf5' : '#eff6ff' ?>; color: <?= $isKemenag ? '#065f46' : '#1e40af' ?>; gap: 0.5rem;">
                <div>
                    <i class="fas fa-balance-scale mr-1"></i>
                    <strong>Payung Hukum Kanonis Aktif:</strong>
                    <?php if ($isKemenag): ?>
                        KMA No. 450/2024 jo. KMA No. 1503/2025 &bull; Kepdirjen Pendis No. 3302/2024 &amp; No. 6077/2025 (KBC) &bull; Permendikdasmen No. 10/2025 (8 DPL) &amp; No. 1/2026.
                    <?php else: ?>
                        Permendikbudristek No. 12/2024 jo. Permendikdasmen No. 10, 12, 13/2025 &amp; No. 1/2026 &bull; SK Kepala BSKAP No. 046 &amp; 058/H/KR/2025.
                    <?php endif; ?>
                </div>
                <span class="badge badge-light border">AI Knowledge Base &amp; Skill Siap</span>
            </div>

            <!-- Auto-Pull Database Snapshot Cards -->
            <div class="row mb-3">
                <div class="col-6 col-lg-3 mb-2">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body p-3">
                            <div class="text-muted small font-weight-bold text-uppercase">Peserta Didik (Auto-Pull)</div>
                            <div class="h4 font-weight-bold mb-1 nos-tabular text-primary"><?= number_format((int)$stats['total_siswa']) ?> Siswa</div>
                            <div class="small text-muted">L: <?= (int)$stats['siswa_laki'] ?> &bull; P: <?= (int)$stats['siswa_perempuan'] ?> &bull; <?= (int)$stats['total_rombel'] ?> Rombel</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-2">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body p-3">
                            <div class="text-muted small font-weight-bold text-uppercase">Pendidik &amp; Rasio</div>
                            <div class="h4 font-weight-bold mb-1 nos-tabular text-success"><?= (int)$stats['total_guru'] ?> PTK</div>
                            <div class="small text-muted">Aktif mengajar: <?= (int)$stats['guru_mengajar_aktif'] ?> &bull; Rasio 1:<?= html_escape((string)$stats['rasio_guru_siswa']) ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-2">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body p-3">
                            <div class="text-muted small font-weight-bold text-uppercase">Struktur Waktu &amp; Mapel</div>
                            <div class="h4 font-weight-bold mb-1 nos-tabular text-info"><?= (int)$progress['struktur_jp_count'] ?> Mapel</div>
                            <div class="small text-muted"><?= (int)$stats['durasi_jp_menit'] ?>m/JP &bull; <?= (int)$stats['jml_jam_hari'] ?> JP/hari (Jum: <?= (int)$stats['jml_jam_jumat'] ?>)</div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3 mb-2">
                    <div class="card h-100 shadow-sm border-0">
                        <div class="card-body p-3">
                            <div class="text-muted small font-weight-bold text-uppercase">Progres Penyusunan</div>
                            <div class="h4 font-weight-bold mb-1 nos-tabular text-warning"><?= $progress['bab_filled'] ?> / <?= $progress['bab_total'] ?> Sub-Bab</div>
                            <div class="small text-muted">Discovery: <?= $progress['discovery_filled'] ?>/<?= $progress['discovery_total'] ?> poin &bull; Ekstra: <?= count($stats['ekstrakurikuler'] ?? []) ?></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main 2-Column Workspace Overview -->
            <div class="row">
                <!-- Left: Kerangka Bab I - V -->
                <div class="col-lg-8 mb-3">
                    <div class="card shadow-sm border-0">
                        <div class="card-header d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="mb-0 font-weight-bold" style="font-size: 1rem;">Struktur Dokumen Kanonis (Bab I s.d. Bab V)</h5>
                                <small class="text-muted">Setiap sub-bab akan dirangkai dari Auto-Pull DB + poin Discovery + bantuan AI Humanis (Fase 2)</small>
                            </div>
                            <span class="badge badge-light border nos-tabular"><?= $progress['bab_pct'] ?>% Terisi</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0">
                                    <thead class="thead-light">
                                    <tr>
                                        <th style="width: 75px;" class="text-center">Kode</th>
                                        <th>Judul Sub-Bab</th>
                                        <th style="width: 130px;" class="text-center">Status</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    <?php
                                    $babNames = [
                                        1 => 'BAB I — Karakteristik ' . ($isKemenag ? 'Madrasah' : 'Satuan Pendidikan'),
                                        2 => 'BAB II — Visi, Misi, dan Tujuan',
                                        3 => 'BAB III — Pengorganisasian Pembelajaran',
                                        4 => 'BAB IV — Perencanaan Pembelajaran & Asesmen',
                                        5 => 'BAB V — Pendampingan, Evaluasi, & Pengembangan Profesional',
                                    ];
                                    $lastBab = 0;
                                    foreach ($babs as $b):
                                        if ((int)$b->bab_utama !== $lastBab):
                                            $lastBab = (int)$b->bab_utama;
                                    ?>
                                        <tr class="bg-light">
                                            <td colspan="3" class="font-weight-bold small text-dark py-2 px-3">
                                                <?= html_escape($babNames[$lastBab] ?? ('BAB ' . $lastBab)) ?>
                                            </td>
                                        </tr>
                                    <?php endif;
                                        $hasContent = trim(strip_tags((string)$b->konten_html)) !== '';
                                    ?>
                                        <tr>
                                            <td class="text-center font-weight-bold small nos-tabular align-middle"><?= html_escape($b->kode_subbab) ?></td>
                                            <td class="small align-middle">
                                                <a href="<?= base_url('kurikulum/editor?bab=' . (int)$b->id) ?>" class="text-dark font-weight-medium">
                                                    <?= html_escape($b->judul_subbab) ?>
                                                </a>
                                            </td>
                                            <td class="text-center align-middle">
                                                <a href="<?= base_url('kurikulum/editor?bab=' . (int)$b->id) ?>" class="badge <?= $hasContent ? 'badge-success' : 'badge-light border text-muted' ?>">
                                                    <?= $hasContent ? ($b->sumber_penulisan === 'ai_assisted' ? 'AI + Editor' : 'Terisi') : 'Edit / AI' ?>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right: Checklist Alur & Integrasi -->
                <div class="col-lg-4 mb-3">
                    <div class="card shadow-sm border-0 mb-3">
                        <div class="card-header font-weight-bold" style="font-size: 0.95rem;">
                            <i class="fas fa-route text-primary mr-1"></i> Alur Penyusunan Kurikulum
                        </div>
                        <div class="card-body p-3">
                            <div class="mb-3 pb-2 border-bottom">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="small">1. Guided Discovery Konteks</strong>
                                    <span class="badge <?= $progress['discovery_pct'] >= 60 ? 'badge-success' : 'badge-warning' ?>"><?= $progress['discovery_pct'] ?>%</span>
                                </div>
                                <p class="text-muted small mb-2">Input poin-poin inti kondisi wilayah, sosial-budaya, SWOT, visi-misi, dan kebijakan lembaga.</p>
                                <a href="<?= base_url('kurikulum/discovery') ?>" class="btn btn-xs btn-primary font-weight-bold">
                                    <i class="fas fa-edit mr-1"></i> Buka Discovery Wizard
                                </a>
                            </div>

                            <div class="mb-3 pb-2 border-bottom">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="small">2. Editor Bab + AI, Struktur JP &amp; Kokurikuler</strong>
                                    <span class="badge badge-success"><?= $progress['bab_pct'] ?>%</span>
                                </div>
                                <p class="text-muted small mb-2">Rangkai narasi Bab I–V berbasis data riil + sinkronkan alokasi JP ke Generator Jadwal &amp; desain Kokurikuler.</p>
                                <div class="d-flex flex-wrap" style="gap: 0.35rem;">
                                    <a href="<?= base_url('kurikulum/editor') ?>" class="btn btn-xs btn-success font-weight-bold"><i class="fas fa-feather-alt mr-1"></i> Editor Bab + AI</a>
                                    <a href="<?= base_url('kurikulum/struktur') ?>" class="btn btn-xs btn-outline-info font-weight-bold"><i class="fas fa-table mr-1"></i> Struktur JP (<?= $progress['struktur_jp_count'] ?>)</a>
                                    <a href="<?= base_url('kurikulum/kokurikuler') ?>" class="btn btn-xs btn-outline-success font-weight-bold"><i class="fas fa-hands-helping mr-1"></i> Kokurikuler (<?= $progress['kokurikuler_count'] ?>)</a>
                                    <a href="<?= base_url('kurikulum/kalender') ?>" class="btn btn-xs btn-outline-warning font-weight-bold"><i class="fas fa-calendar-alt mr-1"></i> Kalender (<?= $progress['kalender_count'] ?>)</a>
                                </div>
                            </div>

                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="small">3. Rapat Evaluasi, Rollover &amp; Ekspor Dokumen</strong>
                                    <span class="badge badge-info"><?= $progress['evaluasi_count'] ?> Log</span>
                                </div>
                                <p class="text-muted small mb-2">Catat hasil rapat evaluasi tahunan, salin TP sebelumnya, pengesahan, serta cetak siap jilid (PDF &amp; Word .docx).</p>
                                <div class="d-flex flex-wrap" style="gap: 0.35rem;">
                                    <a href="<?= base_url('kurikulum/evaluasi') ?>" class="btn btn-xs btn-outline-primary font-weight-bold"><i class="fas fa-clipboard-check mr-1"></i> Evaluasi &amp; Rollover</a>
                                    <a href="<?= base_url('kurikulum/cetak') ?>" target="_blank" class="btn btn-xs btn-outline-dark font-weight-bold"><i class="fas fa-print mr-1"></i> Cetak PDF</a>
                                    <a href="<?= base_url('kurikulum/export_docx') ?>" class="btn btn-xs btn-primary font-weight-bold"><i class="fas fa-file-word mr-1"></i> Unduh .docx</a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Auto-Pull Detail Ringkas -->
                    <div class="card shadow-sm border-0">
                        <div class="card-header font-weight-bold" style="font-size: 0.95rem;">
                            <i class="fas fa-database text-success mr-1"></i> Data Terintegrasi dari Database
                        </div>
                        <div class="card-body p-3 small">
                            <div class="mb-2"><strong>Lembaga:</strong> <?= html_escape($stats['sekolah'] ?: '-') ?></div>
                            <div class="mb-2"><strong>NPSN / NSM:</strong> <span class="nos-tabular"><?= html_escape($stats['npsn'] ?: '-') ?> / <?= html_escape($stats['nss_nsm'] ?: '-') ?></span></div>
                            <div class="mb-2"><strong>Kepala:</strong> <?= html_escape($dokumen->nama_kepala ?: ($stats['kepala_lembaga'] ?: '-')) ?></div>
                            <div class="mb-2"><strong>Ekstrakurikuler Aktif:</strong>
                                <?php if (!empty($stats['ekstrakurikuler'])): ?>
                                    <div class="mt-1">
                                        <?php foreach ($stats['ekstrakurikuler'] as $ek): ?>
                                            <span class="badge badge-light border mr-1 mb-1"><?= html_escape($ek['nama_ekstra']) ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </div>
                            <div class="text-muted mt-2" style="font-size: 0.72rem;">
                                Terakhir ditarik: <?= html_escape($stats['pulled_at'] ?? '-') ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Identitas Dokumen, Mode Naungan & Pengesahan -->
<div class="modal fade" id="modalMetaDokumen" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form id="formMetaDokumen">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold">Identitas Dokumen, Mode Naungan &amp; Pejabat Pengesah</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Mode Naungan Lembaga</label>
                            <select name="mode_naungan" class="form-control form-control-sm">
                                <option value="kemenag" <?= $dokumen->mode_naungan === 'kemenag' ? 'selected' : '' ?>>Kementerian Agama — KURMA (8 DPL + KBC / Panca Cinta)</option>
                                <option value="dinas" <?= $dokumen->mode_naungan === 'dinas' ? 'selected' : '' ?>>Dinas Pendidikan — KSP (8 DPL + Deep Learning)</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="small font-weight-bold">Jenjang</label>
                            <select name="jenjang_label" class="form-control form-control-sm">
                                <?php foreach (['RA','MI','MTs','MA','MAK','PAUD','SD','SMP','SMA','SMK'] as $jOpt): ?>
                                    <option value="<?= $jOpt ?>" <?= $dokumen->jenjang_label === $jOpt ? 'selected' : '' ?>><?= $jOpt ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="small font-weight-bold">Tanggal Pengesahan</label>
                            <input type="date" name="tanggal_pengesahan" class="form-control form-control-sm" value="<?= html_escape((string)$dokumen->tanggal_pengesahan) ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="col-md-8 form-group">
                            <label class="small font-weight-bold">Judul Lengkap Dokumen</label>
                            <input type="text" name="judul_dokumen" class="form-control form-control-sm" value="<?= html_escape($dokumen->judul_dokumen) ?>" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Nomor SK Penetapan</label>
                            <input type="text" name="nomor_sk" class="form-control form-control-sm" placeholder="Mis. 042/SK-KURMA/VII/2026" value="<?= html_escape($dokumen->nomor_sk) ?>">
                        </div>
                    </div>

                    <hr class="my-2">
                    <h6 class="font-weight-bold small text-uppercase text-muted mb-2">Blok Tanda Tangan Lembar Pengesahan</h6>
                    <div class="form-row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Nama Kepala Madrasah / Sekolah</label>
                            <input type="text" name="nama_kepala" class="form-control form-control-sm" value="<?= html_escape($dokumen->nama_kepala) ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">NIP Kepala</label>
                            <input type="text" name="nip_kepala" class="form-control form-control-sm" value="<?= html_escape($dokumen->nip_kepala) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Nama Ketua Komite</label>
                            <input type="text" name="nama_komite" class="form-control form-control-sm" value="<?= html_escape($dokumen->nama_komite) ?>">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Kota / Kabupaten Pengesahan</label>
                            <input type="text" name="kota_pengesahan" class="form-control form-control-sm" value="<?= html_escape($dokumen->kota_pengesahan) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="col-md-6 form-group">
                            <label class="small font-weight-bold">Jabatan Pejabat Pengesah (Kemenag / Dinas)</label>
                            <input type="text" name="jabatan_pengesah" class="form-control form-control-sm" value="<?= html_escape($dokumen->jabatan_pengesah) ?>">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="small font-weight-bold">Nama Pejabat Pengesah</label>
                            <input type="text" name="nama_pengesah" class="form-control form-control-sm" value="<?= html_escape($dokumen->nama_pengesah) ?>">
                        </div>
                        <div class="col-md-2 form-group">
                            <label class="small font-weight-bold">NIP</label>
                            <input type="text" name="nip_pengesah" class="form-control form-control-sm" value="<?= html_escape($dokumen->nip_pengesah) ?>">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold" id="btnSaveMeta">
                        <i class="fas fa-save mr-1"></i> Simpan Perubahan
                    </button>
                </div>
            </form>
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
    function csrfToken() {
        return getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH;
    }

    $('#btnRefreshStats').on('click', function () {
        var $b = $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Menarik data...');
        var p = {}; p[CSRF_NAME] = csrfToken();
        $.post(base_url + 'kurikulum/refresh_stats', p, function (res) {
            $b.prop('disabled', false).html('<i class="fas fa-sync-alt mr-1"></i> Tarik Ulang Data DB');
            if (res && res.status) {
                Swal.fire('Berhasil!', res.message, 'success').then(function () { location.reload(); });
            } else {
                Swal.fire('Gagal', (res && res.message) || 'Gagal menarik data.', 'error');
            }
        }, 'json');
    });

    $('#formMetaDokumen').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: csrfToken() });
        var $b = $('#btnSaveMeta').prop('disabled', true).text('Menyimpan...');
        $.post(base_url + 'kurikulum/save_meta', fd, function (res) {
            $b.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Simpan Perubahan');
            if (res && res.status) {
                Swal.fire('Tersimpan!', res.message, 'success').then(function () { location.reload(); });
            } else {
                Swal.fire('Gagal', (res && res.message) || 'Gagal menyimpan.', 'error');
            }
        }, 'json');
    });
});
</script>
