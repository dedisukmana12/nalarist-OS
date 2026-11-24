<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();

// Kelompokkan pending verifikasi berdasarkan batch_ref jika ada (multi-item dalam 1 bukti transfer)
$grouped = [];
foreach ($pending as $p) {
    $groupKey = !empty($p->batch_ref) ? $p->batch_ref : ('single_' . $p->id);
    if (!isset($grouped[$groupKey])) {
        $grouped[$groupKey] = [
            'is_batch'       => !empty($p->batch_ref),
            'batch_ref'      => $p->batch_ref ?: '',
            'first_id'       => (int)$p->id,
            'nama_siswa'     => $p->nama_siswa,
            'nis'            => $p->nis,
            'nama_kelas'     => $p->nama_kelas,
            'pengirim_nama'  => $p->pengirim_nama,
            'pengirim_hp'    => $p->pengirim_hp,
            'nama_metode'    => $p->nama_metode,
            'bukti_file'     => $p->bukti_file,
            'catatan'        => $p->catatan,
            'tanggal_bayar'  => $p->tanggal_bayar,
            'total_nominal'  => 0,
            'items'          => [],
        ];
    }
    $grouped[$groupKey]['total_nominal'] += (float)$p->nominal_bayar;
    $grouped[$groupKey]['items'][] = $p;
}
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Verifikasi Bukti Pembayaran Orang Tua</h1>
                    <p class="text-muted small mb-0">Periksa bukti transfer Bank / QRIS / DANA dari Portal Orang Tua sebelum disahkan menjadi kwitansi digital</p>
                </div>
                <div class="d-flex align-items-center" style="gap: 0.5rem;">
                    <span class="badge badge-warning px-3 py-2" style="font-size: 0.8rem;">
                        <?= count($grouped) ?> Pengajuan (<?= count($pending) ?> Item Transaksi)
                    </span>
                </div>
            </div>

            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                            <tr>
                                <th>Waktu &amp; Ref / Batch</th>
                                <th>Siswa &amp; Orang Tua</th>
                                <th>Item &amp; Rincian Bayar</th>
                                <th class="text-right">Total Transfer</th>
                                <th>Bukti Transfer</th>
                                <th class="text-right" style="width: 180px;">Aksi Verifikasi</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($grouped)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-5">Tidak ada bukti pembayaran yang menunggu verifikasi saat ini.</td></tr>
                            <?php else: ?>
                                <?php foreach ($grouped as $gKey => $g): ?>
                                    <tr>
                                        <td class="small align-top">
                                            <?php if ($g['is_batch']): ?>
                                                <span class="badge badge-info nos-tabular mb-1"><i class="fas fa-layer-group mr-1"></i> BATCH</span>
                                                <div class="font-weight-bold nos-tabular"><?= html_escape($g['batch_ref']) ?></div>
                                            <?php else: ?>
                                                <div class="font-weight-bold nos-tabular"><?= html_escape($g['items'][0]->no_kwitansi) ?></div>
                                            <?php endif; ?>
                                            <div class="text-muted nos-tabular"><?= html_escape($g['tanggal_bayar']) ?></div>
                                        </td>
                                        <td class="align-top">
                                            <div class="font-weight-bold"><?= html_escape($g['nama_siswa']) ?></div>
                                            <small class="text-muted">
                                                <?= html_escape($g['nama_kelas'] ?: '-') ?> &bull; NIS: <?= html_escape($g['nis'] ?: '-') ?>
                                                <br>Ortu: <?= html_escape($g['pengirim_nama'] ?: $g['pengirim_hp'] ?: '-') ?>
                                            </small>
                                        </td>
                                        <td class="small align-top">
                                            <div class="mb-1">
                                                <span class="badge badge-primary font-weight-bold"><?= html_escape($g['nama_metode']) ?></span>
                                            </div>
                                            <?php if (count($g['items']) > 1): ?>
                                                <ul class="list-unstyled mb-1 pl-0">
                                                    <?php foreach ($g['items'] as $it): ?>
                                                        <li class="d-flex align-items-center justify-content-between py-1 border-bottom" style="gap: 0.5rem;">
                                                            <span>&bull; <?= html_escape($it->nama_item) ?><?= !empty($it->periode_label) ? ' (' . html_escape($it->periode_label) . ')' : '' ?></span>
                                                            <strong class="nos-tabular text-dark">Rp <?= number_format((float)$it->nominal_bayar, 0, ',', '.') ?></strong>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php else: 
                                                $single = $g['items'][0];
                                            ?>
                                                <div class="font-weight-bold"><?= html_escape($single->nama_item) ?><?= !empty($single->periode_label) ? ' (' . html_escape($single->periode_label) . ')' : ' (Sukarela)' ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($g['catatan'])): ?>
                                                <div class="text-muted font-italic mt-1"><i class="far fa-comment-dots mr-1"></i><?= html_escape($g['catatan']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right font-weight-bold nos-tabular text-primary align-top" style="font-size: 1rem;">
                                            Rp <?= number_format((float)$g['total_nominal'], 0, ',', '.') ?>
                                            <?php if (count($g['items']) > 1): ?>
                                                <div class="small text-muted font-weight-normal"><?= count($g['items']) ?> item sekaligus</div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="align-top">
                                            <?php if (!empty($g['bukti_file'])): ?>
                                                <a href="<?= base_url($g['bukti_file']) ?>" target="_blank" class="btn btn-xs btn-outline-primary">
                                                    <i class="far fa-image mr-1"></i> Lihat Bukti
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right text-nowrap align-top">
                                            <?php if ($g['is_batch']): ?>
                                                <button type="button" class="btn btn-xs btn-success btn-verif-approve-batch"
                                                        data-batch="<?= html_escape($g['batch_ref']) ?>"
                                                        data-count="<?= count($g['items']) ?>"
                                                        data-total="Rp <?= number_format((float)$g['total_nominal'], 0, ',', '.') ?>"
                                                        data-siswa="<?= html_escape($g['nama_siswa']) ?>">
                                                    <i class="fas fa-check-double mr-1"></i> Sahkan Semua
                                                </button>
                                                <button type="button" class="btn btn-xs btn-outline-danger btn-verif-reject-batch"
                                                        data-batch="<?= html_escape($g['batch_ref']) ?>"
                                                        data-count="<?= count($g['items']) ?>"
                                                        data-siswa="<?= html_escape($g['nama_siswa']) ?>">
                                                    Tolak Semua
                                                </button>
                                            <?php else: 
                                                $single = $g['items'][0];
                                            ?>
                                                <button type="button" class="btn btn-xs btn-success btn-verif-approve"
                                                        data-id="<?= (int)$single->id ?>"
                                                        data-kwt="<?= html_escape($single->no_kwitansi) ?>">
                                                    <i class="fas fa-check mr-1"></i> Setujui
                                                </button>
                                                <button type="button" class="btn btn-xs btn-outline-danger btn-verif-reject"
                                                        data-id="<?= (int)$single->id ?>"
                                                        data-kwt="<?= html_escape($single->no_kwitansi) ?>">
                                                    Tolak
                                                </button>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
$(function () {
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

    // Single item approve
    $(document).on('click', '.btn-verif-approve', function () {
        var id = $(this).data('id');
        var kwt = $(this).data('kwt');
        Swal.fire({
            title: 'Setujui Pembayaran ' + kwt + '?',
            text: 'Pastikan dana telah masuk ke rekening / QRIS sekolah. Tagihan & kwitansi digital akan otomatis aktif dan orang tua mendapatkan pesan konfirmasi otomatis.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Sah & Setujui',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var p = csrfObj(); p.id = id; p.aksi = 'setuju';
                $.post(base_url + 'keuangan/proses_verifikasi', p, function (res) {
                    if (res && res.status) Swal.fire('Disetujui', res.message, 'success').then(function () { location.reload(); });
                    else showDangerToast((res && res.message) || 'Gagal memproses.');
                }, 'json');
            }
        });
    });

    // Single item reject
    $(document).on('click', '.btn-verif-reject', function () {
        var id = $(this).data('id');
        var kwt = $(this).data('kwt');
        Swal.fire({
            title: 'Tolak Bukti ' + kwt + '?',
            input: 'text',
            inputPlaceholder: 'Alasan penolakan (mis. nominal kurang, mutasi belum masuk)...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Tolak Bukti',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value !== undefined && r.value !== false) {
                var p = csrfObj(); p.id = id; p.aksi = 'tolak'; p.catatan = r.value || '';
                $.post(base_url + 'keuangan/proses_verifikasi', p, function (res) {
                    if (res && res.status) Swal.fire('Ditolak', res.message, 'info').then(function () { location.reload(); });
                    else showDangerToast((res && res.message) || 'Gagal menolak.');
                }, 'json');
            }
        });
    });

    // Batch item approve
    $(document).on('click', '.btn-verif-approve-batch', function () {
        var batch = $(this).data('batch');
        var count = $(this).data('count');
        var total = $(this).data('total');
        var siswa = $(this).data('siswa');
        Swal.fire({
            title: 'Sahkan ' + count + ' Pembayaran Sekaligus?',
            html: 'Total transfer: <b>' + total + '</b> untuk ananda <b>' + siswa + '</b>.<br>Seluruh item di bawah kode batch <code>' + batch + '</code> akan disahkan menjadi kwitansi digital resmi.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Ya, Sahkan Seluruh Batch',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value) {
                var p = csrfObj(); p.batch_ref = batch; p.aksi = 'setuju';
                $.post(base_url + 'keuangan/proses_verifikasi', p, function (res) {
                    if (res && res.status) Swal.fire('Batch Disetujui', res.message, 'success').then(function () { location.reload(); });
                    else showDangerToast((res && res.message) || 'Gagal memproses batch.');
                }, 'json');
            }
        });
    });

    // Batch item reject
    $(document).on('click', '.btn-verif-reject-batch', function () {
        var batch = $(this).data('batch');
        var count = $(this).data('count');
        var siswa = $(this).data('siswa');
        Swal.fire({
            title: 'Tolak Seluruh Batch (' + count + ' Item)?',
            text: 'Pembayaran ananda ' + siswa + ' di bawah kode ' + batch + ' akan dibatalkan.',
            input: 'text',
            inputPlaceholder: 'Alasan penolakan (tampil di portal orang tua)...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Tolak Seluruh Batch',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value !== undefined && r.value !== false) {
                var p = csrfObj(); p.batch_ref = batch; p.aksi = 'tolak'; p.catatan = r.value || '';
                $.post(base_url + 'keuangan/proses_verifikasi', p, function (res) {
                    if (res && res.status) Swal.fire('Batch Ditolak', res.message, 'info').then(function () { location.reload(); });
                    else showDangerToast((res && res.message) || 'Gagal menolak batch.');
                }, 'json');
            }
        });
    });
});
</script>
