<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfHash = $this->security->get_csrf_hash();
?>
<div class="content-wrapper pt-3">
    <section class="content">
        <div class="container-fluid">
            <!-- Header Bar -->
            <div class="d-flex align-items-center justify-content-between flex-wrap mb-3" style="gap: 0.6rem;">
                <div>
                    <h1 class="font-weight-bold mb-0" style="font-size: 1.25rem;">Laporan Tunggakan Siswa</h1>
                    <p class="text-muted small mb-0">Daftar siswa dengan tagihan SPP &amp; administrasi terbuka serta pengingat cepat ke orang tua</p>
                </div>
                <div class="d-flex align-items-center flex-wrap" style="gap: 0.5rem;">
                    <a href="<?= base_url('keuangan/export_csv?type=tunggakan&' . http_build_query($filters)) ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-file-csv mr-1"></i> Ekspor CSV
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                        <i class="fas fa-print mr-1"></i> Cetak Rekap
                    </button>
                    <?php if (!empty($report['students'])): ?>
                        <button type="button" class="btn btn-sm btn-primary shadow-sm" id="btnBlastAllTunggakan">
                            <i class="fas fa-paper-plane mr-1"></i> Kirim Pengingat ke <?= $report['total_students'] ?> Siswa
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- KPI Summary Cards -->
            <div class="nos-kpi-grid mb-3">
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top"><span class="nos-kpi-icon tone-rose"><?= nos_icon('file-text', 19) ?></span></div>
                    <div>
                        <div class="nos-kpi-value text-danger">Rp <?= number_format($report['total_tunggakan'], 0, ',', '.') ?></div>
                        <div class="nos-kpi-label">Total Akumulasi Tunggakan</div>
                    </div>
                </div>
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top"><span class="nos-kpi-icon tone-amber"><?= nos_icon('users', 19) ?></span></div>
                    <div>
                        <div class="nos-kpi-value"><?= (int)$report['total_students'] ?> Siswa</div>
                        <div class="nos-kpi-label">Siswa Memiliki Tunggakan</div>
                    </div>
                </div>
                <div class="nos-kpi-card">
                    <div class="nos-kpi-top"><span class="nos-kpi-icon tone-blue"><?= nos_icon('layers', 19) ?></span></div>
                    <div>
                        <div class="nos-kpi-value"><?= (int)$report['total_items'] ?> Item</div>
                        <div class="nos-kpi-label">Tagihan Belum Lunas</div>
                    </div>
                </div>
            </div>

            <!-- Filter Panel -->
            <div class="card mb-3 no-print">
                <div class="card-body p-3">
                    <form method="get" action="<?= base_url('keuangan/tunggakan') ?>" class="form-row align-items-center">
                        <div class="col-12 col-md-3 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Filter Kelas</label>
                            <select name="id_kelas" class="form-control form-control-sm">
                                <option value="">-- Semua Kelas --</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?= (int)$c->id_kelas ?>" <?= (int)$filters['id_kelas'] === (int)$c->id_kelas ? 'selected' : '' ?>>
                                        <?= html_escape($c->nama_kelas) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Pos / Item Pembayaran</label>
                            <select name="item_id" class="form-control form-control-sm">
                                <option value="">-- Semua Item --</option>
                                <?php foreach ($items as $it): ?>
                                    <option value="<?= (int)$it->id ?>" <?= (int)$filters['item_id'] === (int)$it->id ? 'selected' : '' ?>>
                                        <?= html_escape($it->nama . ' (' . ucfirst($it->jenis_periode) . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-3 mb-2 mb-md-0">
                            <label class="small text-muted mb-1">Cari Siswa / NIS</label>
                            <input type="text" name="q" class="form-control form-control-sm" placeholder="Nama / NIS siswa..." value="<?= html_escape($filters['q']) ?>">
                        </div>
                        <div class="col-12 col-md-2 mt-md-4">
                            <button type="submit" class="btn btn-sm btn-dark btn-block">
                                <i class="fas fa-filter mr-1"></i> Terapkan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Tabel Tunggakan per Siswa -->
            <div class="card">
                <div class="card-header font-weight-bold d-flex align-items-center justify-content-between">
                    <span>Daftar Siswa &amp; Rincian Tunggakan</span>
                    <span class="small text-muted">Menampilkan <?= count($report['students']) ?> siswa</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-hover mb-0">
                            <thead>
                            <tr>
                                <th style="width: 40px;" class="text-center">#</th>
                                <th>Siswa &amp; Kelas</th>
                                <th>Kontak Ortu / Akun</th>
                                <th>Rincian Item Tunggakan</th>
                                <th class="text-right">Total Sisa</th>
                                <th class="text-right no-print" style="width: 140px;">Aksi</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php if (empty($report['students'])): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-5">
                                        <i class="fas fa-check-circle text-success mr-1"></i> Tidak ada siswa yang menunggak pada filter yang dipilih.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($report['students'] as $st): ?>
                                    <tr>
                                        <td class="text-center align-top nos-tabular text-muted"><?= $no++ ?></td>
                                        <td class="align-top">
                                            <div class="font-weight-bold"><?= html_escape($st['nama_siswa']) ?></div>
                                            <small class="text-muted">NIS: <?= html_escape($st['nis'] ?: '-') ?> &bull; Kelas <?= html_escape($st['nama_kelas']) ?></small>
                                        </td>
                                        <td class="align-top small">
                                            <?php if ($st['parent_count'] > 0): ?>
                                                <span class="badge badge-success mb-1"><i class="fas fa-link mr-1"></i> <?= $st['parent_count'] ?> Akun Ortu</span>
                                                <div class="text-muted"><?= html_escape($st['parents'][0]->first_name . ' (' . ($st['parents'][0]->phone ?: 'No HP -') . ')') ?></div>
                                            <?php else: ?>
                                                <span class="badge badge-secondary mb-1">Belum Ada Akun</span>
                                                <div class="text-muted font-italic">Orang tua belum klaim akun</div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="align-top small">
                                            <ul class="list-unstyled mb-0 pl-0">
                                                <?php foreach ($st['items'] as $it): ?>
                                                    <li class="d-flex align-items-center justify-content-between py-1 border-bottom" style="gap: 0.5rem;">
                                                        <span>&bull; <?= html_escape($it['nama_item'] . ' (' . $it['periode_label'] . ')') ?></span>
                                                        <strong class="nos-tabular text-danger">Rp <?= number_format($it['sisa'], 0, ',', '.') ?></strong>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </td>
                                        <td class="align-top text-right font-weight-bold nos-tabular text-danger" style="font-size: 1rem;">
                                            Rp <?= number_format($st['total_sisa'], 0, ',', '.') ?>
                                            <div class="small text-muted font-weight-normal"><?= count($st['items']) ?> tagihan</div>
                                        </td>
                                        <td class="align-top text-right no-print">
                                            <button type="button" class="btn btn-xs btn-outline-primary btn-blast-single"
                                                    data-sid="<?= (int)$st['id_siswa'] ?>"
                                                    data-nama="<?= html_escape($st['nama_siswa']) ?>"
                                                    data-kelas="<?= html_escape($st['nama_kelas']) ?>"
                                                    data-sisa="Rp <?= number_format($st['total_sisa'], 0, ',', '.') ?>"
                                                    title="Kirim Pesan Pengingat ke Orang Tua">
                                                <i class="fas fa-bell mr-1"></i> Ingatkan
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

<!-- Modal Blast Pengingat Tunggakan -->
<div class="modal fade" id="modalBlastTunggakan" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="formBlastTunggakan">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfHash ?>">
                <input type="hidden" name="id_siswa" id="blastSiswaId" value="0">
                <input type="hidden" name="id_kelas" value="<?= (int)$filters['id_kelas'] ?>">
                <input type="hidden" name="item_id" value="<?= (int)$filters['item_id'] ?>">

                <div class="modal-header">
                    <h5 class="modal-title font-weight-bold" id="blastModalTitle">Kirim Pengingat SPP &amp; Tunggakan</h5>
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info py-2 small mb-3">
                        <i class="fas fa-info-circle mr-1"></i>
                        Pesan pengingat otomatis akan dikirimkan ke <strong>Broadcast Pengumuman Orang Tua</strong> dan ruang obrolan <strong>NOS Care</strong> orang tua siswa terkait.
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold">Target Penerima</label>
                        <input type="text" id="blastTargetDesc" class="form-control" readonly style="background: #f8f9fa;">
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold">Catatan Tambahan Sekolah (Opsional)</label>
                        <textarea name="catatan_sekolah" class="form-control" rows="3" placeholder="Mis. Pembayaran mohon diselesaikan sebelum tanggal 10 sebelum pelaksanaan Penilaian Akhir Semester..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitBlast">
                        <i class="fas fa-paper-plane mr-1"></i> Kirim Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
$(function () {
    var CSRF_NAME = '<?= $csrfName ?>';
    var CSRF_HASH = '<?= $csrfHash ?>';
    function getCookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([.$?*|{}()[\]\\/+^])/g, '\\$1') + '=([^;]*)'));
        return m ? decodeURIComponent(m[1]) : '';
    }

    // Single student reminder
    $(document).on('click', '.btn-blast-single', function () {
        var sid = $(this).data('sid');
        var nama = $(this).data('nama');
        var kelas = $(this).data('kelas');
        var sisa = $(this).data('sisa');

        $('#blastSiswaId').val(sid);
        $('#blastModalTitle').text('Kirim Pengingat: ' + nama);
        $('#blastTargetDesc').val('Ananda ' + nama + ' (Kelas ' + kelas + ') — Total Tunggakan: ' + sisa);
        $('#modalBlastTunggakan').modal('show');
    });

    // Blast all filtered students
    $('#btnBlastAllTunggakan').on('click', function () {
        $('#blastSiswaId').val(0);
        $('#blastModalTitle').text('Kirim Pengingat Masal Tunggakan');
        $('#blastTargetDesc').val('Seluruh <?= (int)$report['total_students'] ?> siswa menunggak pada filter saat ini (Total: Rp <?= number_format($report['total_tunggakan'], 0, ',', '.') ?>)');
        $('#modalBlastTunggakan').modal('show');
    });

    $('#formBlastTunggakan').on('submit', function (e) {
        e.preventDefault();
        var fd = $(this).serializeArray();
        fd.push({ name: CSRF_NAME, value: getCookie('<?= $this->config->item('csrf_cookie_name') ?>') || CSRF_HASH });

        var $b = $('#btnSubmitBlast').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim...');
        $.post(base_url + 'keuangan/blast_tunggakan', fd, function (res) {
            $b.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Kirim Sekarang');
            if (res && res.status) {
                $('#modalBlastTunggakan').modal('hide');
                Swal.fire('Terkirim!', res.message, 'success');
            } else {
                showDangerToast((res && res.message) || 'Gagal mengirim pengingat.');
            }
        }, 'json').fail(function () {
            $b.prop('disabled', false).html('<i class="fas fa-paper-plane mr-1"></i> Kirim Sekarang');
            showDangerToast('Kesalahan jaringan.');
        });
    });
});
</script>