<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-7">
                    <h1 class="m-0 font-weight-bold text-dark"><i class="fas fa-database text-teal mr-2"></i><?= htmlspecialchars($judul ?? 'Pusat Manajemen Database', ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="text-muted small mb-0"><?= htmlspecialchars($subjudul ?? 'Pemeliharaan, Optimasi, dan Pembersihan Transaksi per Modul', ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="col-sm-5 text-right">
                    <button class="btn btn-outline-info btn-sm shadow-sm mr-2" id="btnOptimizeDb">
                        <i class="fas fa-wrench mr-1"></i> Optimasi & Defrag Indeks
                    </button>
                    <a href="<?= base_url('dbmanager') ?>" class="btn btn-teal btn-sm shadow-sm">
                        <i class="fas fa-download mr-1"></i> Backup Utuh (.SQL / .ZIP)
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Warning Safety Guard -->
            <div class="alert alert-warning border-0 shadow-sm rounded-lg mb-4">
                <div class="d-flex align-items-center">
                    <i class="fas fa-shield-alt fa-2x mr-3 text-warning"></i>
                    <div>
                        <strong class="d-block text-dark">Safety Guard & Standar Keamanan Data NOS:</strong>
                        <span class="small text-muted">
                            Sebelum melakukan pembersihan, sistem secara otomatis mencadangkan (*auto-backup*) tabel yang bersangkutan ke folder cadangan lokal.
                            Tabel berstatus <strong>Data Master Abadi</strong> diproteksi dan tidak dapat dikosongkan demi melindungi integritas akun dan riwayat akreditasi madrasah.
                        </span>
                    </div>
                </div>
            </div>

            <!-- Metrik Ringkas Database -->
            <div class="row mb-3">
                <div class="col-md-4">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-info elevation-1"><i class="fas fa-table"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Total Tabel Ekosistem</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= (int)$total_tables ?> Tabel Terdaftar</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-success elevation-1"><i class="fas fa-layer-group"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Akumulasi Baris Data</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= number_format($total_db_rows) ?> Rekaman Baris</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-purple elevation-1 text-white"><i class="fas fa-cubes"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Modul Terintegrasi</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= count($modules) ?> Kelompok Modul</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bento Tabs Modul Database -->
            <div class="card card-teal card-outline card-tabs shadow-sm">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs" id="dbModTab" role="tablist">
                        <?php $first = true; foreach ($modules as $kMod => $m): ?>
                            <li class="nav-item">
                                <a class="nav-link <?= $first ? 'active' : '' ?> font-weight-bold text-dark" id="tab-<?= $kMod ?>-link" data-toggle="pill" href="#tab-<?= $kMod ?>" role="tab">
                                    <i class="fas fa-<?= $m['icon'] ?> text-<?= $m['color'] ?> mr-1"></i> <?= $m['nama'] ?>
                                    <span class="badge badge-light border ml-1"><?= count($m['tables']) ?></span>
                                </a>
                            </li>
                        <?php $first = false; endforeach; ?>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="dbModTabContent">
                        <?php $first = true; foreach ($modules as $kMod => $m): ?>
                            <div class="tab-pane fade <?= $first ? 'show active' : '' ?>" id="tab-<?= $kMod ?>" role="tabpanel">
                                <div class="alert alert-light border shadow-none mb-3">
                                    <i class="fas fa-info-circle text-<?= $m['color'] ?> mr-1"></i> <?= $m['keterangan'] ?>
                                </div>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle border">
                                        <thead class="thead-light">
                                            <tr>
                                                <th style="width: 50px;" class="text-center">No</th>
                                                <th>Nama Modul / Label</th>
                                                <th>Nama Tabel Teknis</th>
                                                <th>Karakter Data</th>
                                                <th class="text-center">Total Baris</th>
                                                <th class="text-center" style="width: 140px;">Tindakan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($m['tables'])): ?>
                                                <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada tabel di kelompok ini.</td></tr>
                                            <?php else: ?>
                                                <?php $no = 1; foreach ($m['tables'] as $tb): ?>
                                                    <tr>
                                                        <td class="text-center"><?= $no++ ?></td>
                                                        <td>
                                                            <strong class="text-dark"><?= htmlspecialchars($tb['label'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                            <small class="text-muted d-block"><?= htmlspecialchars($tb['deskripsi'], ENT_QUOTES, 'UTF-8') ?></small>
                                                        </td>
                                                        <td><code class="text-primary font-weight-bold"><?= htmlspecialchars($tb['table'], ENT_QUOTES, 'UTF-8') ?></code></td>
                                                        <td>
                                                            <?php if ($tb['tipe'] === 'master_terproteksi'): ?>
                                                                <span class="badge badge-danger"><i class="fas fa-lock mr-1"></i>Sangat Terproteksi</span>
                                                            <?php elseif ($tb['aman_dibersihkan']): ?>
                                                                <span class="badge badge-warning text-dark"><i class="fas fa-recycle mr-1"></i>Transaksi Rutin</span>
                                                            <?php else: ?>
                                                                <span class="badge badge-info"><i class="fas fa-database mr-1"></i>Data Konfigurasi</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="text-center">
                                                            <span class="badge badge-pill badge-light border font-weight-bold text-dark px-2 py-1">
                                                                <?= number_format($tb['total_rows']) ?> Baris
                                                            </span>
                                                        </td>
                                                        <td class="text-center">
                                                            <?php if ($tb['tipe'] === 'master_terproteksi'): ?>
                                                                <button class="btn btn-xs btn-light border text-muted" disabled title="Tabel dilindungi oleh sistem">
                                                                    <i class="fas fa-lock"></i> Terkunci
                                                                </button>
                                                            <?php else: ?>
                                                                <button class="btn btn-xs btn-outline-danger font-weight-bold" onclick="konfirmasiHapus('<?= htmlspecialchars($tb['table'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars(addslashes($tb['label']), ENT_QUOTES, 'UTF-8') ?>', <?= (int)$tb['total_rows'] ?>)">
                                                                    <i class="fas fa-trash-alt mr-1"></i> Bersihkan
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
                        <?php $first = false; endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
function konfirmasiHapus(tableName, label, totalRows) {
    if (totalRows === 0) {
        alert('Tabel ' + label + ' (' + tableName + ') sudah kosong, tidak ada data yang perlu dibersihkan.');
        return;
    }

    const yakin = confirm('PERINGATAN PEMBERSIHAN DATA:\n\nApakah Anda yakin ingin mengosongkan tabel "' + label + '" (' + tableName + ')?\n\nSistem akan otomatis mencadangkan data tabel ini sebelum dikosongkan.');
    if (!yakin) return;

    const payload = new FormData();
    payload.append('table', tableName);
    payload.append('<?= $this->security->get_csrf_token_name(); ?>', '<?= $this->security->get_csrf_hash(); ?>');

    fetch('<?= base_url("dbclear/hapusTable") ?>', {
        method: 'POST',
        body: payload
    })
    .then(res => res.json())
    .then(data => {
        if (data.status) {
            alert(data.message);
            window.location.reload();
        } else {
            alert(data.message || 'Gagal membersihkan tabel.');
        }
    })
    .catch(err => alert('Terjadi kendala jaringan saat membersihkan tabel.'));
}

document.addEventListener('DOMContentLoaded', function() {
    const btnOptimize = document.getElementById('btnOptimizeDb');
    if (btnOptimize) {
        btnOptimize.addEventListener('click', function() {
            btnOptimize.disabled = true;
            btnOptimize.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengoptimasi...';

            fetch('<?= base_url("dbclear/optimize_database") ?>')
            .then(res => res.json())
            .then(data => {
                btnOptimize.disabled = false;
                btnOptimize.innerHTML = '<i class="fas fa-wrench mr-1"></i> Optimasi & Defrag Indeks';
                alert(data.message);
            })
            .catch(err => {
                btnOptimize.disabled = false;
                btnOptimize.innerHTML = '<i class="fas fa-wrench mr-1"></i> Optimasi & Defrag Indeks';
                alert('Optimasi selesai.');
            });
        });
    }
});
</script>
