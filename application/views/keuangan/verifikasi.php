<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Verifikasi Bukti Pembayaran Orang Tua</h1>
                    <p class="text-muted small mb-0">Periksa bukti transfer Bank / QRIS / DANA dari Portal Orang Tua sebelum disahkan menjadi kwitansi digital</p>
                </div>
                <span class="badge badge-warning px-3 py-2" style="font-size: 0.8rem;">
                    <?= count($pending) ?> Menunggu Verifikasi
                </span>
            </div>

            <div class="card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                            <tr>
                                <th>Waktu &amp; Ref</th>
                                <th>Siswa &amp; Orang Tua</th>
                                <th>Item &amp; Metode</th>
                                <th class="text-right">Nominal Dikirim</th>
                                <th>Bukti</th>
                                <th class="text-right" style="width: 170px;">Keputusan</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($pending)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-5">Tidak ada bukti pembayaran yang menunggu verifikasi.</td></tr>
                            <?php else: ?>
                                <?php foreach ($pending as $p): ?>
                                    <tr>
                                        <td class="small">
                                            <div class="font-weight-bold nos-tabular"><?= html_escape($p->no_kwitansi) ?></div>
                                            <div class="text-muted nos-tabular"><?= html_escape($p->tanggal_bayar) ?></div>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold"><?= html_escape($p->nama_siswa) ?></div>
                                            <small class="text-muted"><?= html_escape($p->nama_kelas ?: '-') ?> &bull; Ortu: <?= html_escape($p->pengirim_nama ?: $p->pengirim_hp ?: '-') ?></small>
                                        </td>
                                        <td class="small">
                                            <div class="font-weight-bold"><?= html_escape($p->nama_item) ?><?= !empty($p->periode_label) ? ' (' . html_escape($p->periode_label) . ')' : ' (Sukarela)' ?></div>
                                            <span class="badge badge-primary"><?= html_escape($p->nama_metode) ?></span>
                                            <?php if (!empty($p->catatan)): ?>
                                                <div class="text-muted mt-1">Catatan: <?= html_escape($p->catatan) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right font-weight-bold nos-tabular text-primary">
                                            Rp <?= number_format((float)$p->nominal_bayar, 0, ',', '.') ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($p->bukti_file)): ?>
                                                <a href="<?= base_url($p->bukti_file) ?>" target="_blank" class="btn btn-xs btn-outline-primary">
                                                    <i class="far fa-image mr-1"></i> Lihat Bukti
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right text-nowrap">
                                            <button type="button" class="btn btn-xs btn-success btn-verif-approve"
                                                    data-id="<?= (int)$p->id ?>"
                                                    data-kwt="<?= html_escape($p->no_kwitansi) ?>">
                                                <i class="fas fa-check mr-1"></i> Setujui
                                            </button>
                                            <button type="button" class="btn btn-xs btn-outline-danger btn-verif-reject"
                                                    data-id="<?= (int)$p->id ?>"
                                                    data-kwt="<?= html_escape($p->no_kwitansi) ?>">
                                                Tolak
                                            </button>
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

    $(document).on('click', '.btn-verif-approve', function () {
        var id = $(this).data('id');
        var kwt = $(this).data('kwt');
        Swal.fire({
            title: 'Setujui Pembayaran ' + kwt + '?',
            text: 'Pastikan dana telah masuk ke rekening / DANA / QRIS sekolah. Status tagihan & kwitansi digital akan otomatis aktif.',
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

    $(document).on('click', '.btn-verif-reject', function () {
        var id = $(this).data('id');
        var kwt = $(this).data('kwt');
        Swal.fire({
            title: 'Tolak Bukti ' + kwt + '?',
            input: 'text',
            inputPlaceholder: 'Alasan penolakan (tampil di Portal Ortu)...',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Tolak Bukti',
            cancelButtonText: 'Batal'
        }).then(function (r) {
            if (r.value !== undefined && r.value !== false) {
                var p = csrfObj(); p.id = id; p.aksi = 'tolak'; p.catatan = r.value || '';
                $.post(base_url + 'keuangan/proses_verifikasi', p, function (res) {
                    if (res && res.status) location.reload();
                    else showDangerToast((res && res.message) || 'Gagal menolak.');
                }, 'json');
            }
        });
    });
});
</script>
