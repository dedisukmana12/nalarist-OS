<?php defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
$qs = function (array $extra) use ($filter_kelas, $search) {
    return http_build_query(array_filter(array_merge(['kelas' => $filter_kelas ?: null, 'q' => $search ?: null], $extra), function ($v) { return $v !== null && $v !== ''; }));
};
?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;"><i class="fas fa-id-card text-primary mr-2"></i><?= html_escape($judul) ?></h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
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
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-primary"><i class="fas fa-user-graduate"></i></span><div class="info-box-content"><span class="info-box-text">Siswa Aktif</span><span class="info-box-number"><?= (int)$stats['total_siswa'] ?></span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-success"><i class="fab fa-whatsapp"></i></span><div class="info-box-content"><span class="info-box-text">Nomor WA Ortu Siap</span><span class="info-box-number"><?= (int)$stats['siswa_wa'] ?> / <?= (int)$stats['total_siswa'] ?></span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-info"><i class="fas fa-door-open"></i></span><div class="info-box-content"><span class="info-box-text">Rombel Ber-QR</span><span class="info-box-number"><?= (int)$stats['total_kelas'] ?></span></div></div></div>
                <div class="col-md-3 col-6 mb-3"><div class="info-box mb-0"><span class="info-box-icon bg-warning"><i class="fas fa-user-shield"></i></span><div class="info-box-content"><span class="info-box-text">Kelas Punya Pengurus</span><span class="info-box-number"><?= (int)$stats['kelas_pengurus'] ?> / <?= (int)$stats['total_kelas'] ?></span></div></div></div>
            </div>

            <div class="card">
                <div class="card-header">
                    <ul class="nav nav-pills">
                        <li class="nav-item mr-1"><a class="nav-link py-1 px-3 small <?= $tab === 'siswa' ? 'active' : '' ?>" href="<?= base_url('presensi/kartu') ?>">Kartu Pelajar QR &amp; Barcode</a></li>
                        <li class="nav-item"><a class="nav-link py-1 px-3 small <?= $tab === 'kelas' ? 'active' : '' ?>" href="<?= base_url('presensi/kartu?tab=kelas') ?>">Poster QR Dinding Kelas</a></li>
                    </ul>
                </div>

                <?php if ($tab === 'siswa'): ?>
                    <div class="card-body border-bottom">
                        <form method="get" action="<?= base_url('presensi/kartu') ?>" class="form-inline" style="gap: 0.5rem;">
                            <select name="kelas" class="form-control form-control-sm">
                                <option value="">Semua Rombel</option>
                                <?php foreach ($kelas_list as $k): ?>
                                    <option value="<?= (int)$k->id_kelas ?>" <?= (int)$filter_kelas === (int)$k->id_kelas ? 'selected' : '' ?>><?= html_escape($k->nama_kelas) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <input type="text" name="q" value="<?= html_escape($search) ?>" class="form-control form-control-sm" placeholder="Cari nama / NIS">
                            <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-search mr-1"></i> Filter</button>
                            <a target="_blank" class="btn btn-sm btn-outline-primary" href="<?= base_url('presensi/cetak_kartu?' . $qs([])) ?>"><i class="fas fa-print mr-1"></i> Cetak Kartu Terfilter (<?= count($students) ?>)</a>
                        </form>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm mb-0 align-middle">
                                <thead><tr><th style="width:56px;">Foto</th><th>Nama &amp; Kelas</th><th>NIS / NISN</th><th>WA Orang Tua</th><th class="text-center" style="width:90px;">QR</th><th class="text-center" style="width:90px;">Aksi</th></tr></thead>
                                <tbody>
                                <?php foreach ($students as $s):
                                    $foto = (!empty($s->foto) && strpos($s->foto, '/') !== false) ? base_url($s->foto) : base_url('assets/img/siswa.png');
                                    ?>
                                    <tr>
                                        <td><img src="<?= $foto ?>" onerror="this.src='<?= base_url('assets/img/siswa.png') ?>'" style="width:38px;height:38px;object-fit:cover;border-radius:8px;"></td>
                                        <td><div class="font-weight-bold"><?= html_escape($s->nama) ?></div><div class="small text-muted"><?= html_escape($s->nama_kelas ?: '-') ?></div></td>
                                        <td class="small"><?= html_escape($s->nis) ?><div class="text-muted"><?= (int)$s->nisn ?: '-' ?></div></td>
                                        <td class="small">
                                            <?php if (!empty($s->wa_ortu)): ?>
                                                <span class="badge badge-success"><?= html_escape($s->wa_ortu[0]) ?></span>
                                            <?php else: ?>
                                                <span class="badge badge-warning">Belum ada nomor WA ortu</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center"><span class="nos-mini-qr" data-qr="<?= html_escape($s->qr_payload) ?>"></span></td>
                                        <td class="text-center"><a target="_blank" class="btn btn-xs btn-outline-primary" href="<?= base_url('presensi/cetak_kartu?siswa=' . (int)$s->id_siswa) ?>"><i class="fas fa-print"></i> Cetak</a></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($students)): ?><tr><td colspan="6" class="text-center text-muted py-4">Tidak ada siswa ditemukan.</td></tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card-body border-bottom d-flex flex-wrap" style="gap:0.5rem;">
                        <a target="_blank" class="btn btn-sm btn-outline-primary" href="<?= base_url('presensi/cetak_qr_kelas') ?>"><i class="fas fa-print mr-1"></i> Cetak Semua Poster QR Kelas (A4)</a>
                        <?php if ($can_manage): ?>
                            <form method="post" action="<?= base_url('presensi/regenerate_token_kelas') ?>" onsubmit="return confirm('Acak ulang SEMUA token QR kelas? Poster lama tidak berlaku lagi.');">
                                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fas fa-random mr-1"></i> Acak Ulang Semua Token</button>
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-sm mb-0 align-middle">
                                <thead><tr><th>Kelas</th><th>Wali Kelas</th><th class="text-center">Siswa</th><th>Pengurus Validator</th><th>Token Aktif</th><th class="text-center" style="width:190px;">Aksi</th></tr></thead>
                                <tbody>
                                <?php foreach ($kelas_list as $k): ?>
                                    <tr>
                                        <td class="font-weight-bold"><?= html_escape($k->nama_kelas) ?></td>
                                        <td class="small"><?= html_escape($k->wali_kelas ?: '-') ?></td>
                                        <td class="text-center"><?= (int)$k->jumlah_siswa ?></td>
                                        <td class="small">
                                            <?php if (empty($k->pengurus)): ?>
                                                <span class="badge badge-warning">Belum diatur</span>
                                            <?php else: foreach ($k->pengurus as $p): ?>
                                                <span class="badge badge-light border"><?= html_escape($p['jabatan']) ?>: <?= html_escape($p['nama']) ?></span>
                                            <?php endforeach; endif; ?>
                                        </td>
                                        <td class="small"><code><?= html_escape($k->token) ?></code><div class="text-muted"><?= html_escape($k->regenerated_at) ?></div></td>
                                        <td class="text-center">
                                            <a target="_blank" class="btn btn-xs btn-outline-primary" href="<?= base_url('presensi/cetak_qr_kelas?kelas=' . (int)$k->id_kelas) ?>"><i class="fas fa-print"></i> Poster</a>
                                            <?php if ($can_manage): ?>
                                                <form method="post" action="<?= base_url('presensi/regenerate_token_kelas') ?>" class="d-inline" onsubmit="return confirm('Acak ulang token kelas ini?');">
                                                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                                                    <input type="hidden" name="id_kelas" value="<?= (int)$k->id_kelas ?>">
                                                    <button class="btn btn-xs btn-outline-danger" type="submit"><i class="fas fa-random"></i> Acak</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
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
document.querySelectorAll('.nos-mini-qr').forEach(function (el) {
    try {
        var q = qrcode(0, 'M'); q.addData(el.getAttribute('data-qr')); q.make();
        el.innerHTML = q.createSvgTag({ cellSize: 2, margin: 0, scalable: true });
        var svg = el.querySelector('svg'); if (svg) { svg.style.width = '44px'; svg.style.height = '44px'; }
    } catch (e) {}
});
</script>
