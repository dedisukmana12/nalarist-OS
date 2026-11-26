<div class="content-wrapper bg-light pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                <div>
                    <h1 class="h3 font-weight-bold text-dark mb-1">
                        <i class="fas fa-book-reader text-success mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="mt-2 mt-sm-0">
                    <button type="button" class="btn btn-success btn-sm font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalAddBuku">
                        <i class="fas fa-plus mr-1"></i> Tambah Katalog Buku Baru
                    </button>
                </div>
            </div>

            <!-- Bento Stats Header -->
            <div class="row mb-4">
                <div class="col-md-3 col-6 mb-2">
                    <div class="card border-0 shadow-sm rounded-lg p-3 bg-white">
                        <div class="d-flex align-items-center">
                            <div class="bg-success-soft rounded p-3 text-success mr-3" style="background: rgba(5,150,105,0.1);">
                                <i class="fas fa-book fa-2x"></i>
                            </div>
                            <div>
                                <div class="h4 font-weight-bold mb-0 text-dark"><?= (int)$stats['total_judul'] ?></div>
                                <div class="text-muted text-xs uppercase font-weight-bold">Total Judul Buku</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-2">
                    <div class="card border-0 shadow-sm rounded-lg p-3 bg-white">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary-soft rounded p-3 text-primary mr-3" style="background: rgba(14,165,233,0.1);">
                                <i class="fas fa-cubes fa-2x"></i>
                            </div>
                            <div>
                                <div class="h4 font-weight-bold mb-0 text-dark"><?= (int)$stats['total_fisik'] ?></div>
                                <div class="text-muted text-xs uppercase font-weight-bold">Eksemplar Fisik</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-2">
                    <div class="card border-0 shadow-sm rounded-lg p-3 bg-white">
                        <div class="d-flex align-items-center">
                            <div class="bg-warning-soft rounded p-3 text-warning mr-3" style="background: rgba(245,158,11,0.1);">
                                <i class="fas fa-graduation-cap fa-2x"></i>
                            </div>
                            <div>
                                <div class="h4 font-weight-bold mb-0 text-dark"><?= (int)$stats['total_karya_guru'] ?></div>
                                <div class="text-muted text-xs uppercase font-weight-bold">Karya Guru NOS</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-6 mb-2">
                    <div class="card border-0 shadow-sm rounded-lg p-3 bg-white">
                        <div class="d-flex align-items-center">
                            <div class="bg-danger-soft rounded p-3 text-danger mr-3" style="background: rgba(239,68,68,0.1);">
                                <i class="fas fa-exchange-alt fa-2x"></i>
                            </div>
                            <div>
                                <div class="h4 font-weight-bold mb-0 text-dark"><?= (int)$stats['sedang_dipinjam'] ?></div>
                                <div class="text-muted text-xs uppercase font-weight-bold">Sedang Dipinjam</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?= $this->session->flashdata('pesan') ?>

            <!-- Navigation Tabs -->
            <ul class="nav nav-pills mb-4 bg-white p-2 rounded-lg shadow-sm border">
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'katalog' ? 'active bg-success' : 'text-dark' ?> font-weight-600" href="<?= base_url('perpustakaan?tab=katalog') ?>">
                        <i class="fas fa-th-list mr-1"></i> Katalog Buku
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'scan' ? 'active bg-success' : 'text-dark' ?> font-weight-600" href="<?= base_url('perpustakaan?tab=scan') ?>">
                        <i class="fas fa-barcode mr-1"></i> Sirkulasi Barcode Kilat
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'sirkulasi' ? 'active bg-success' : 'text-dark' ?> font-weight-600" href="<?= base_url('perpustakaan?tab=sirkulasi') ?>">
                        <i class="fas fa-history mr-1"></i> Riwayat Peminjaman
                    </a>
                </li>
            </ul>
        </div>
    </section>

    <section class="content pb-5">
        <div class="container-fluid">

            <?php if ($tab === 'katalog'): ?>
            <!-- TAB 1: KATALOG BUKU -->
            <div class="card shadow-sm border-0 rounded-lg">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small font-weight-bold">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th>Barcode / ISBN</th>
                                    <th>Judul Buku & Kategori</th>
                                    <th>Pengarang / Penerbit</th>
                                    <th>Format</th>
                                    <th>Stok</th>
                                    <th>Lokasi Rak</th>
                                    <th class="text-right" style="width: 100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($buku_list)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted small">
                                        Belum ada katalog buku. Klik tombol <strong>+ Tambah Katalog Buku Baru</strong>.
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($buku_list as $b): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <span class="badge badge-dark font-mono px-2 py-1"><i class="fas fa-barcode mr-1"></i><?= html_escape($b->barcode_buku) ?></span>
                                            <?php if ($b->isbn): ?>
                                                <div class="text-muted text-xs mt-1">ISBN: <?= html_escape($b->isbn) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?= html_escape($b->judul) ?></div>
                                            <span class="badge badge-light border text-xs"><?= html_escape($b->kategori) ?></span>
                                            <?php if ($b->sumber_karya === 'karya_guru_nos'): ?>
                                                <span class="badge badge-success text-xs"><i class="fas fa-award mr-1"></i>Karya Guru NOS</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="small">
                                            <div><strong><?= html_escape($b->pengarang) ?></strong></div>
                                            <div class="text-muted"><?= html_escape($b->penerbit) ?> (<?= (int)$b->tahun_terbit ?>)</div>
                                        </td>
                                        <td>
                                            <span class="badge <?= $b->format_buku === 'digital' ? 'badge-info' : ($b->format_buku === 'hybrid' ? 'badge-primary' : 'badge-secondary') ?>">
                                                <?= strtoupper($b->format_buku) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="font-weight-bold text-<?= $b->stok_tersedia > 0 ? 'success' : 'danger' ?>">
                                                <?= (int)$b->stok_tersedia ?> / <?= (int)$b->stok_total ?>
                                            </span>
                                        </td>
                                        <td class="small text-muted font-weight-bold"><?= html_escape($b->lokasi_rak ?: '-') ?></td>
                                        <td class="text-right">
                                            <?php if ($b->file_gdrive_url): ?>
                                                <a href="<?= html_escape($b->file_gdrive_url) ?>" target="_blank" class="btn btn-outline-info btn-xs mr-1" title="Buka e-Book"><i class="fas fa-book-open"></i></a>
                                            <?php endif; ?>
                                            <?php if ($can_manage): ?>
                                                <a href="<?= base_url('perpustakaan/delete_buku/' . $b->id) ?>" class="btn btn-outline-danger btn-xs" onclick="return confirm('Hapus buku ini dari perpustakaan?')" title="Hapus"><i class="fas fa-trash"></i></a>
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

            <?php elseif ($tab === 'scan'): ?>
            <!-- TAB 2: SIRKULASI BARCODE KILAT -->
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card shadow-sm border-0 rounded-lg">
                        <div class="card-header bg-success text-white py-3">
                            <h6 class="m-0 font-weight-bold"><i class="fas fa-barcode mr-2"></i> Transaksi Peminjaman Kilat (Barcode Scanner)</h6>
                        </div>
                        <div class="card-body p-4">
                            <div class="form-group mb-4">
                                <label class="font-weight-bold text-dark"><i class="fas fa-book mr-1 text-success"></i> 1. Scan Barcode Buku</label>
                                <div class="input-group input-group-lg">
                                    <div class="input-group-prepend">
                                        <span class="input-group-text bg-light"><i class="fas fa-barcode text-success"></i></span>
                                    </div>
                                    <input type="text" id="scanBarcodeBuku" class="form-control font-weight-bold font-mono" placeholder="Arahkan scanner ke barcode buku atau ketik BK-2026-..." autofocus>
                                </div>
                                <small class="text-muted">Coba ketik salah satu barcode: <code>BK-2026-001</code>, <code>BK-2026-002</code>, atau <code>BK-2026-003</code>.</small>
                            </div>

                            <div class="form-group mb-4">
                                <label class="font-weight-bold text-dark"><i class="fas fa-user-graduate mr-1 text-success"></i> 2. Pilih Santri / Siswa Peminjam</label>
                                <select id="scanSelectSiswa" class="form-control select2" style="width: 100%;">
                                    <option value="">-- Pilih Siswa atau Cari Nama / NISN --</option>
                                    <?php foreach ($siswa_list as $sw): ?>
                                        <option value="<?= $sw->id_siswa ?>"><?= html_escape($sw->nama) ?> (NISN: <?= html_escape($sw->nisn) ?> / NIS: <?= html_escape($sw->nis) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label class="font-weight-bold text-dark">Durasi Peminjaman (Hari)</label>
                                    <input type="number" id="scanDurasi" class="form-control" value="7" min="1" max="30">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label class="font-weight-bold text-dark">Catatan Khusus (Opsional)</label>
                                    <input type="text" id="scanCatatan" class="form-control" placeholder="Misal: Untuk tugas makalah fiqih">
                                </div>
                            </div>

                            <button type="button" class="btn btn-success btn-lg btn-block font-weight-bold shadow-sm mt-3" onclick="prosesPinjamBarcode()">
                                <i class="fas fa-check-circle mr-1"></i> Proses Peminjaman & Kirim Notifikasi WA
                            </button>

                            <div id="pinjamAlert" class="mt-4 d-none"></div>
                        </div>
                    </div>
                </div>
            </div>

            <?php elseif ($tab === 'sirkulasi'): ?>
            <!-- TAB 3: RIWAYAT SIRKULASI -->
            <div class="card shadow-sm border-0 rounded-lg">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small font-weight-bold">
                                <tr>
                                    <th>Kode Transaksi</th>
                                    <th>Judul Buku</th>
                                    <th>Peminjam (Siswa)</th>
                                    <th>Tgl Pinjam</th>
                                    <th>Batas Kembali</th>
                                    <th>Status</th>
                                    <th>Denda</th>
                                    <th class="text-right">Aksi Pengembalian</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($sirkulasi)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted small">
                                        Belum ada riwayat transaksi peminjaman.
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($sirkulasi as $s): ?>
                                    <tr>
                                        <td><code class="font-weight-bold"><?= html_escape($s->kode_transaksi) ?></code></td>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?= html_escape($s->judul) ?></div>
                                            <span class="badge badge-light border text-xxs font-mono"><?= html_escape($s->barcode_buku) ?></span>
                                        </td>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?= html_escape($s->nama_siswa) ?></div>
                                            <small class="text-muted">NISN: <?= html_escape($s->nisn) ?></small>
                                        </td>
                                        <td class="small"><?= date('d M Y', strtotime($s->tanggal_pinjam)) ?></td>
                                        <td class="small font-weight-bold text-<?= (strtotime($s->batas_kembali) < time() && $s->status === 'dipinjam') ? 'danger' : 'dark' ?>">
                                            <?= date('d M Y', strtotime($s->batas_kembali)) ?>
                                        </td>
                                        <td>
                                            <span class="badge <?= $s->status === 'kembali' ? 'badge-success' : ($s->status === 'dipinjam' ? 'badge-warning text-dark' : 'badge-danger') ?>">
                                                <?= strtoupper($s->status) ?>
                                            </span>
                                        </td>
                                        <td class="small font-weight-bold text-danger">
                                            <?= (float)$s->denda > 0 ? ('Rp ' . number_format($s->denda, 0, ',', '.')) : '-' ?>
                                        </td>
                                        <td class="text-right">
                                            <?php if ($s->status === 'dipinjam'): ?>
                                                <button type="button" class="btn btn-outline-success btn-xs font-weight-bold" onclick="prosesKembalikan(<?= $s->id ?>, '<?= html_escape($s->judul) ?>')">
                                                    <i class="fas fa-check mr-1"></i> Kembalikan
                                                </button>
                                            <?php else: ?>
                                                <span class="text-success small font-weight-bold"><i class="fas fa-check-double mr-1"></i>Tuntas</span>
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
            <?php endif; ?>

        </div>
    </section>
</div>

<!-- MODAL: ADD BUKU -->
<div class="modal fade" id="modalAddBuku" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg">
            <?= form_open('perpustakaan/save_buku') ?>
            <div class="modal-header bg-success text-white py-3">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-book mr-2"></i> Tambah Katalog Buku Perpustakaan</h6>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <div class="form-group">
                    <label class="small font-weight-bold">Judul Buku</label>
                    <input type="text" name="judul" class="form-control font-weight-bold" placeholder="Judul buku lengkap..." required>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Pengarang / Penulis</label>
                        <input type="text" name="pengarang" class="form-control" placeholder="Nama penulis..." required>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Penerbit</label>
                        <input type="text" name="penerbit" class="form-control" placeholder="Penerbit...">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Kode Barcode Buku</label>
                        <input type="text" name="barcode_buku" class="form-control font-mono" placeholder="BK-2026-004">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Nomor ISBN</label>
                        <input type="text" name="isbn" class="form-control" placeholder="978-...">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Kategori / Klasifikasi</label>
                        <input type="text" name="kategori" class="form-control" value="Umum" placeholder="Sains, Agama, Bahasa...">
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Format Buku</label>
                        <select name="format_buku" class="form-control">
                            <option value="fisik">Fisik Saja</option>
                            <option value="digital">Digital (e-Book Drive)</option>
                            <option value="hybrid">Hybrid (Fisik & Digital)</option>
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Total Stok Eksemplar</label>
                        <input type="number" name="stok_total" class="form-control" value="5" min="1">
                    </div>
                    <div class="col-md-4 form-group">
                        <label class="small font-weight-bold">Lokasi Rak Perpustakaan</label>
                        <input type="text" name="lokasi_rak" class="form-control" placeholder="Rak B1 / Lemari 2">
                    </div>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Link e-Book PDF (Google Drive)</label>
                    <input type="text" name="file_gdrive_url" class="form-control" placeholder="https://drive.google.com/file/d/...">
                    <small class="text-muted">Simpan file e-book di Google Drive madrasah agar server VPS tetap lega.</small>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Sinopsis Ringkas</label>
                    <textarea name="sinopsis" rows="3" class="form-control" placeholder="Ringkasan isi buku..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm font-weight-bold">Simpan Buku</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<script>
function prosesPinjamBarcode() {
    const barcode = $('#scanBarcodeBuku').val().trim();
    const idSiswa = $('#scanSelectSiswa').val();
    const durasi  = $('#scanDurasi').val();
    const catatan = $('#scanCatatan').val();

    if (!barcode || !idSiswa) {
        alert('Mohon scan/isi Barcode Buku dan pilih Siswa peminjam.');
        return;
    }

    $('#pinjamAlert').removeClass('d-none').html('<div class="alert alert-info py-2"><i class="fas fa-spinner fa-spin mr-2"></i> Memproses transaksi sirkulasi...</div>');

    $.ajax({
        url: '<?= base_url('perpustakaan/pinjam_ajax') ?>',
        type: 'POST',
        dataType: 'json',
        data: {
            barcode_buku: barcode,
            id_siswa: idSiswa,
            durasi: durasi,
            catatan: catatan,
            nos_csrf_token: '<?= $this->security->get_csrf_hash() ?>'
        },
        success: function(res) {
            if (res.ok) {
                $('#pinjamAlert').html('<div class="alert alert-success py-2 font-weight-bold"><i class="fas fa-check-circle mr-2"></i> Peminjaman berhasil! Buku: ' + res.judul + ' untuk ' + res.nama_siswa + ' (Batas kembali: ' + res.batas_kembali + '). Notifikasi WA dikirimkan.</div>');
                $('#scanBarcodeBuku').val('').focus();
            } else {
                $('#pinjamAlert').html('<div class="alert alert-danger py-2"><i class="fas fa-exclamation-triangle mr-2"></i> ' + res.error + '</div>');
            }
        },
        error: function() {
            $('#pinjamAlert').html('<div class="alert alert-danger py-2">Gagal menghubungi server.</div>');
        }
    });
}

function prosesKembalikan(sirkulasiId, judulBuku) {
    if (!confirm('Konfirmasi pengembalian buku: ' + judulBuku + '?')) return;

    $.ajax({
        url: '<?= base_url('perpustakaan/kembali_ajax') ?>',
        type: 'POST',
        dataType: 'json',
        data: {
            sirkulasi_id: sirkulasiId,
            kondisi: 'baik',
            nos_csrf_token: '<?= $this->security->get_csrf_hash() ?>'
        },
        success: function(res) {
            if (res.ok) {
                alert('Buku berhasil dikembalikan.' + (res.denda > 0 ? (' Denda keterlambatan: Rp ' + res.denda) : ''));
                window.location.reload();
            } else {
                alert(res.error || 'Gagal memproses pengembalian');
            }
        }
    });
}
</script>
