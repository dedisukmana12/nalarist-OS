<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark"><i class="fas fa-hands-helping text-teal mr-2"></i><?= htmlspecialchars($judul ?? 'Bimbingan Konseling & Prestasi', ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="text-muted small mb-0"><?= htmlspecialchars($subjudul ?? 'Layanan Psikopedagogik, Apresiasi Karakter, Deteksi Dini & AI Counselor Copilot', ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="col-sm-6 text-right">
                    <?php if ($can_write): ?>
                        <button class="btn btn-teal btn-sm shadow-sm mr-2" data-toggle="modal" data-target="#modalKonseling">
                            <i class="fas fa-plus-circle mr-1"></i> Rekam Sesi Konseling
                        </button>
                    <?php endif; ?>
                    <?php if ($is_admin || $is_guru): ?>
                        <button class="btn btn-outline-primary btn-sm shadow-sm" data-toggle="modal" data-target="#modalPrestasi">
                            <i class="fas fa-award mr-1"></i> Catat Prestasi Siswa
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Stat KPI Cards -->
            <div class="row">
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-info elevation-1"><i class="fas fa-comments"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Total Sesi Konseling</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= number_format($bk_stats['total_konseling'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-success elevation-1"><i class="fas fa-check-circle"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Kasus Tuntas Selesai</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= number_format($bk_stats['total_tuntas'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-warning elevation-1 text-white"><i class="fas fa-trophy"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Portofolio Prestasi</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= number_format($bk_stats['total_prestasi'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-purple elevation-1 text-white"><i class="fas fa-star"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Akumulasi Poin Karakter</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= number_format($bk_stats['total_poin_prestasi'] ?? 0) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bento Tabs Navigation -->
            <div class="card card-teal card-outline card-tabs shadow-sm">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs" id="bkTab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold" id="tab-konseling-link" data-toggle="pill" href="#tab-konseling" role="tab">
                                <i class="fas fa-user-shield text-teal mr-1"></i> Rekam Konseling Psikopedagogik
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-prestasi-link" data-toggle="pill" href="#tab-prestasi" role="tab">
                                <i class="fas fa-medal text-warning mr-1"></i> Portofolio & Apresiasi Prestasi Siswa
                            </a>
                        </li>
                        <?php if ($can_confidential): ?>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-radar-link" data-toggle="pill" href="#tab-radar" role="tab">
                                <i class="fas fa-radar text-danger mr-1"></i> Radar Deteksi Dini & Kerentanan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-ai-link" data-toggle="pill" href="#tab-ai" role="tab">
                                <i class="fas fa-robot text-purple mr-1"></i> AI Counselor Copilot
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="bkTabContent">
                        <!-- TAB 1: KONSELING -->
                        <div class="tab-pane fade show active" id="tab-konseling" role="tabpanel">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 50px;">No</th>
                                            <th>Tanggal</th>
                                            <th>Nama Siswa / Santri</th>
                                            <th>Layanan & Topik</th>
                                            <th>Status</th>
                                            <th>Urgensi</th>
                                            <th>Guru BK</th>
                                            <?php if ($can_write): ?>
                                            <th class="text-center" style="width: 120px;">Aksi</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($konseling_list)): ?>
                                            <tr>
                                                <td colspan="8" class="text-center py-4 text-muted">
                                                    <i class="fas fa-folder-open fa-2x mb-2 text-secondary d-block"></i>
                                                    Belum ada catatan konseling yang tersimpan.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php $no = 1; foreach ($konseling_list as $k): ?>
                                                <tr>
                                                    <td><?= $no++ ?></td>
                                                    <td><small class="badge badge-light border"><i class="far fa-calendar-alt mr-1"></i><?= date('d/m/Y', strtotime($k->tanggal_konseling)) ?></small></td>
                                                    <td>
                                                        <strong class="text-primary"><?= htmlspecialchars($k->nama_siswa ?? '-', ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <span class="text-muted d-block small">NIS: <?= htmlspecialchars($k->nis ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-info mb-1"><?= ucwords(str_replace('_', ' ', $k->jenis_layanan)) ?></span>
                                                        <div class="font-weight-bold text-dark"><?= htmlspecialchars($k->topik_bahasan, ENT_QUOTES, 'UTF-8') ?></div>
                                                        <?php if ($can_confidential && !empty($k->tindakan_solusi)): ?>
                                                            <small class="text-muted d-block text-truncate" style="max-width: 320px;">
                                                                <i class="fas fa-lightbulb text-warning mr-1"></i><?= htmlspecialchars($k->tindakan_solusi, ENT_QUOTES, 'UTF-8') ?>
                                                            </small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php
                                                            $badgeClass = 'badge-secondary';
                                                            if ($k->status_kasus === 'tuntas_selesai') $badgeClass = 'badge-success';
                                                            elseif ($k->status_kasus === 'dalam_proses') $badgeClass = 'badge-warning';
                                                            elseif ($k->status_kasus === 'pantau_lanjutan') $badgeClass = 'badge-info';
                                                            elseif ($k->status_kasus === 'alih_tangan_ahli') $badgeClass = 'badge-danger';
                                                        ?>
                                                        <span class="badge <?= $badgeClass ?>"><?= ucwords(str_replace('_', ' ', $k->status_kasus)) ?></span>
                                                    </td>
                                                    <td>
                                                        <?php if ($k->tingkat_urgensi === 'tinggi_kritis'): ?>
                                                            <span class="badge badge-danger"><i class="fas fa-exclamation-triangle mr-1"></i>Kritis</span>
                                                        <?php elseif ($k->tingkat_urgensi === 'sedang'): ?>
                                                            <span class="badge badge-warning text-white">Sedang</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-light border text-muted">Rendah</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><small class="text-muted"><?= htmlspecialchars($k->nama_guru_bk ?? 'Guru BK', ENT_QUOTES, 'UTF-8') ?></small></td>
                                                    <?php if ($can_write): ?>
                                                    <td class="text-center">
                                                        <form method="post" action="<?= base_url('bk/delete_konseling/' . $k->id) ?>" onsubmit="return confirm('Hapus catatan konseling ini?')" class="d-inline">
                                                            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
                                                            <button type="submit" class="btn btn-outline-danger btn-xs"><i class="fas fa-trash"></i></button>
                                                        </form>
                                                    </td>
                                                    <?php endif; ?>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 2: PRESTASI -->
                        <div class="tab-pane fade" id="tab-prestasi" role="tabpanel">
                            <div class="row">
                                <?php if (empty($prestasi_list)): ?>
                                    <div class="col-12 text-center py-5 text-muted">
                                        <i class="fas fa-award fa-3x mb-2 text-secondary d-block"></i>
                                        Belum ada data prestasi santri / siswa yang dicatat.
                                    </div>
                                <?php else: ?>
                                    <?php foreach ($prestasi_list as $p): ?>
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="card h-100 shadow-sm border border-light rounded-lg">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <span class="badge badge-primary"><i class="fas fa-certificate mr-1"></i><?= htmlspecialchars($p->peringkat, ENT_QUOTES, 'UTF-8') ?></span>
                                                        <span class="badge badge-warning font-weight-bold text-dark">+<?= (int)$p->poin_prestasi ?> Poin</span>
                                                    </div>
                                                    <h5 class="card-title font-weight-bold text-dark mb-1"><?= htmlspecialchars($p->nama_prestasi, ENT_QUOTES, 'UTF-8') ?></h5>
                                                    <p class="text-muted small mb-2">
                                                        <i class="fas fa-user-graduate mr-1 text-teal"></i><strong><?= htmlspecialchars($p->nama_siswa ?? '-', ENT_QUOTES, 'UTF-8') ?></strong> (NIS: <?= htmlspecialchars($p->nis ?? '-', ENT_QUOTES, 'UTF-8') ?>)
                                                    </p>
                                                    <p class="small text-secondary mb-2">
                                                        <span class="badge badge-light border mr-1"><i class="fas fa-map-marker-alt mr-1"></i><?= htmlspecialchars($p->tingkat, ENT_QUOTES, 'UTF-8') ?></span>
                                                        <span class="badge badge-light border"><i class="far fa-calendar-alt mr-1"></i><?= date('d M Y', strtotime($p->tanggal_perolehan)) ?></span>
                                                    </p>
                                                    <?php if (!empty($p->catatan_apresiasi)): ?>
                                                        <div class="p-2 bg-light rounded small text-dark mb-2">
                                                            <i class="fas fa-quote-left text-muted mr-1"></i><?= htmlspecialchars($p->catatan_apresiasi, ENT_QUOTES, 'UTF-8') ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <?php if (!empty($p->bukti_sertifikat_gdrive)): ?>
                                                        <a href="<?= htmlspecialchars($p->bukti_sertifikat_gdrive, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-xs btn-outline-info mr-1">
                                                            <i class="fab fa-google-drive mr-1"></i> Sertifikat Drive
                                                        </a>
                                                    <?php endif; ?>
                                                    <?php if ($is_admin || $is_guru): ?>
                                                        <a href="<?= base_url('bk/delete_prestasi/' . $p->id) ?>" class="btn btn-xs btn-outline-danger float-right" onclick="return confirm('Hapus rekam prestasi ini?')">
                                                            <i class="fas fa-trash"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- TAB 3: RADAR DETEKSI DINI -->
                        <?php if ($can_confidential): ?>
                        <div class="tab-pane fade" id="tab-radar" role="tabpanel">
                            <div class="alert alert-info border-0 shadow-sm">
                                <i class="fas fa-info-circle mr-1"></i> <strong>Radar Deteksi Dini & Kerentanan Siswa:</strong> Algoritma pemantauan otomatis yang mendeteksi santri/siswa dengan konseling berulang, eskalasi urgensi kritis, atau catatan pelanggaran untuk segera diintervensi oleh Guru BK dan Wali Kelas secara suportif.
                            </div>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover">
                                    <thead class="bg-light">
                                        <tr>
                                            <th>Siswa / Santri</th>
                                            <th class="text-center">Total Sesi BK</th>
                                            <th class="text-center">Poin Pelanggaran</th>
                                            <th class="text-center">Tingkat Urgensi</th>
                                            <th class="text-center">Status Rekomendasi</th>
                                            <th class="text-center">Aksi Proaktif</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($radar_kerentanan)): ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-4 text-muted">
                                                    <i class="fas fa-shield-alt fa-2x text-success mb-2 d-block"></i>
                                                    Kondisi kondusif! Belum ada santri/siswa yang masuk dalam radar kerentanan kritis.
                                                </td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($radar_kerentanan as $r): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?= htmlspecialchars($r->nama, ENT_QUOTES, 'UTF-8') ?></strong>
                                                        <span class="d-block small text-muted">NIS: <?= htmlspecialchars($r->nis, ENT_QUOTES, 'UTF-8') ?></span>
                                                    </td>
                                                    <td class="text-center font-weight-bold"><?= (int)$r->total_sesi_bk ?></td>
                                                    <td class="text-center font-weight-bold text-danger"><?= (int)$r->poin_pelanggaran ?></td>
                                                    <td class="text-center">
                                                        <?php if ($r->urgensi === 'tinggi_kritis'): ?>
                                                            <span class="badge badge-danger">Tinggi / Kritis</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-warning text-white">Sedang</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge badge-pill badge-<?= ($r->status_warning === 'Perhatian Mendesak') ? 'danger' : 'warning' ?>">
                                                            <?= $r->status_warning ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        <button class="btn btn-xs btn-teal" onclick="bukaKonselingCepat(<?= (int)$r->id_siswa ?>, '<?= htmlspecialchars(addslashes($r->nama), ENT_QUOTES, 'UTF-8') ?>')">
                                                            <i class="fas fa-hand-holding-heart mr-1"></i> Bimbing Segera
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- TAB 4: AI COUNSELOR COPILOT -->
                        <div class="tab-pane fade" id="tab-ai" role="tabpanel">
                            <div class="card shadow-sm border-0 bg-light">
                                <div class="card-body">
                                    <h5 class="font-weight-bold text-dark"><i class="fas fa-brain text-purple mr-2"></i>AI Pedagogic & Counselor Advisor</h5>
                                    <p class="text-muted small">Konsultasikan skenario bimbingan belajar, karir perguruan tinggi (PTN/Al-Azhar), atau penyelesaian konflik santri untuk mendapatkan rujukan pendekatan psikologis dan nilai akhlakul karimah.</p>

                                    <div class="row">
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <label class="font-weight-bold small">Kategori Bimbingan:</label>
                                                <select id="aiKategori" class="form-control form-control-sm">
                                                    <option value="konseling_pribadi_santri">Konseling Pribadi & Adab Santri</option>
                                                    <option value="bimbingan_karir_ptn_timteng">Bimbingan Karir Kuliah (PTN / Timur Tengah)</option>
                                                    <option value="motivasi_belajar_kejenuhan">Mengatasi Kejenuhan Belajar (Burnout)</option>
                                                    <option value="pencegahan_perundungan">Mediasi Perundungan & Empati Rekan</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="form-group">
                                                <label class="font-weight-bold small">Deskripsi Situasi / Pertanyaan Guru BK:</label>
                                                <textarea id="aiKasus" class="form-control form-control-sm" rows="3" placeholder="Contoh: Siswa kelas 12 cemas menghadapi seleksi beasiswa Al-Azhar Kairo dan merasa nilainya pas-pasan, bagaimana tahapan konselingnya?"></textarea>
                                            </div>
                                            <button type="button" class="btn btn-purple btn-sm font-weight-bold text-white shadow-sm" id="btnTanyaAi">
                                                <i class="fas fa-magic mr-1"></i> Dapatkan Panduan Konseling AI
                                            </button>
                                        </div>
                                    </div>

                                    <div id="aiAdvisorResultBox" class="mt-4 p-3 bg-white rounded border shadow-sm" style="display:none;">
                                        <h6 class="font-weight-bold text-teal"><i class="fas fa-clipboard-check mr-2"></i>Panduan Intervensi Guru BK:</h6>
                                        <div id="aiAdvisorResultText" class="text-dark small" style="white-space: pre-wrap; line-height: 1.6;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Rekam Konseling -->
<?php if ($can_write): ?>
<div class="modal fade" id="modalKonseling" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formKonseling">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
            <div class="modal-content">
                <div class="modal-header bg-teal text-white">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-user-shield mr-2"></i>Rekam Sesi Konseling Psikopedagogik</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Pilih Siswa / Santri *</label>
                            <select name="id_siswa" id="modal_id_siswa" class="form-control select2" required style="width: 100%;">
                                <option value="">-- Cari Siswa --</option>
                                <?php foreach ($all_siswas as $s): ?>
                                    <option value="<?= $s->id_siswa ?>"><?= htmlspecialchars($s->nama, ENT_QUOTES, 'UTF-8') ?> (NIS: <?= $s->nis ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Tanggal Konseling *</label>
                            <input type="date" name="tanggal_konseling" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Jenis Layanan BK</label>
                            <select name="jenis_layanan" class="form-control">
                                <option value="bimbingan_karir_kuliah">Bimbingan Karir & Studi Lanjut (PTN/LN)</option>
                                <option value="konseling_pribadi" selected>Konseling Pribadi & Karakter</option>
                                <option value="bimbingan_belajar">Bimbingan Belajar & Kesulitan Belajar</option>
                                <option value="konseling_sosial">Konseling Sosial & Adaptasi Santri</option>
                                <option value="penjuruan_timteng_ptn">Konseling Penjuruan / Timur Tengah</option>
                                <option value="pemanggilan_ortu">Konferensi Kasus & Orang Tua</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="font-weight-bold small">Tingkat Urgensi</label>
                            <select name="tingkat_urgensi" class="form-control">
                                <option value="rendah">Rendah (Rutin)</option>
                                <option value="sedang" selected>Sedang</option>
                                <option value="tinggi_kritis">Tinggi / Kritis</option>
                            </select>
                        </div>
                        <div class="col-md-3 form-group">
                            <label class="font-weight-bold small">Status Kasus</label>
                            <select name="status_kasus" class="form-control">
                                <option value="dalam_proses">Dalam Proses</option>
                                <option value="tuntas_selesai" selected>Tuntas Selesai</option>
                                <option value="pantau_lanjutan">Pantau Lanjutan</option>
                                <option value="alih_tangan_ahli">Alih Tangan Ahli (Referral)</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Topik Bahasan Sesi *</label>
                        <input type="text" name="topik_bahasan" class="form-control" placeholder="Contoh: Konsultasi penjurusan kuliah dan adaptasi asrama" required>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Gejala / Situasi Permasalahan</label>
                        <textarea name="gejala_masalah" class="form-control" rows="2" placeholder="Catatan observasi awal guru/wali kelas"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Tindakan Solusi & Arahan Pedagogik</label>
                        <textarea name="tindakan_solusi" class="form-control" rows="2" placeholder="Arahan bimbingan yang disepakati bersama siswa"></textarea>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Rencana Tindak Lanjut</label>
                        <textarea name="rencana_tindak_lanjut" class="form-control" rows="2" placeholder="Target perbaikan atau jadwal sesi lanjutan"></textarea>
                    </div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="isRahasia" name="is_rahasia" value="1" checked>
                        <label class="custom-control-label small font-weight-bold" for="isRahasia">Asas Kerahasiaan BK: Hanya dapat diakses oleh Guru BK dan Pimpinan Madrasah</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-teal btn-sm font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Catatan Konseling</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Catat Prestasi -->
<div class="modal fade" id="modalPrestasi" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPrestasi">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-award mr-2"></i>Rekam Apresiasi & Prestasi Santri</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Pilih Siswa Berprestasi *</label>
                            <select name="id_siswa" class="form-control select2" required style="width: 100%;">
                                <option value="">-- Pilih Siswa --</option>
                                <?php foreach ($all_siswas as $s): ?>
                                    <option value="<?= $s->id_siswa ?>"><?= htmlspecialchars($s->nama, ENT_QUOTES, 'UTF-8') ?> (NIS: <?= $s->nis ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Kategori Prestasi</label>
                            <select name="id_kategori" class="form-control">
                                <option value="">-- Pilih Standar Kategori --</option>
                                <?php foreach ($kategori_prestasi as $kp): ?>
                                    <option value="<?= $kp->id ?>"><?= htmlspecialchars($kp->nama_kategori, ENT_QUOTES, 'UTF-8') ?> (+<?= $kp->poin_penghargaan ?> Poin)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nama Kejuaraan / Capaian Prestasi *</label>
                        <input type="text" name="nama_prestasi" class="form-control" placeholder="Contoh: Juara 1 Tahfidz 5 Juz Musabaqah Hifdzil Qur'an" required>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small">Bidang Prestasi</label>
                            <select name="bidang" class="form-control">
                                <option value="keagamaan_tahfidz">Keagamaan / Tahfidz Al-Qur'an</option>
                                <option value="akademik_sains" selected>Akademik & Sains (KSM/OSN)</option>
                                <option value="seni_sastra">Seni, Budaya & Bahasa</option>
                                <option value="olahraga">Olahraga & Bela Diri</option>
                                <option value="kepemimpinan_organisasi">Kepemimpinan & Organisasi</option>
                                <option value="akhlak_teladan">Adab & Keteladanan Akhlak</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small">Tingkat</label>
                            <select name="tingkat" class="form-control">
                                <option value="Madrasah">Madrasah / Internal</option>
                                <option value="Kecamatan">Kecamatan</option>
                                <option value="Kabupaten" selected>Kabupaten</option>
                                <option value="Provinsi">Provinsi</option>
                                <option value="Nasional">Nasional</option>
                                <option value="Internasional">Internasional</option>
                            </select>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small">Peringkat / Capaian</label>
                            <input type="text" name="peringkat" class="form-control" value="Juara 1" placeholder="Contoh: Juara 1, Medali Emas, Mutqin">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small">Poin Karakter / Apresiasi</label>
                            <input type="number" name="poin_prestasi" class="form-control" value="25" min="5" max="100">
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small">Tanggal Perolehan</label>
                            <input type="date" name="tanggal_perolehan" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-4 form-group">
                            <label class="font-weight-bold small">Penyelenggara</label>
                            <input type="text" name="penyelenggara" class="form-control" placeholder="Contoh: Kemenag Kab. Tegal">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Link Bukti Sertifikat (Google Drive)</label>
                        <input type="url" name="bukti_sertifikat_gdrive" class="form-control" placeholder="https://drive.google.com/file/d/...">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Catatan Apresiasi Guru / Madrasah</label>
                        <textarea name="catatan_apresiasi" class="form-control" rows="2" placeholder="Pesan bangga madrasah yang akan dikirim via WhatsApp ke orang tua"></textarea>
                    </div>
                    <div class="alert alert-light border small text-muted">
                        <i class="fab fa-whatsapp text-success mr-1"></i> Menyimpan rekam prestasi ini secara otomatis memicu pesan apresiasi resmi WhatsApp ke nomor orang tua siswa yang terdaftar.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Prestasi & Kirim Apresiasi</button>
                </div>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form Konseling Submit
    const formKonseling = document.getElementById('formKonseling');
    if (formKonseling) {
        formKonseling.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(formKonseling);
            fetch('<?= base_url("bk/save_konseling") ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message || 'Gagal menyimpan konseling.');
                }
            })
            .catch(err => {
                alert('Terjadi kesalahan jaringan.');
            });
        });
    }

    // Form Prestasi Submit
    const formPrestasi = document.getElementById('formPrestasi');
    if (formPrestasi) {
        formPrestasi.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(formPrestasi);
            fetch('<?= base_url("bk/save_prestasi") ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message || 'Gagal menyimpan prestasi.');
                }
            })
            .catch(err => {
                alert('Terjadi kesalahan jaringan.');
            });
        });
    }

    // AI Advisor
    const btnTanyaAi = document.getElementById('btnTanyaAi');
    if (btnTanyaAi) {
        btnTanyaAi.addEventListener('click', function() {
            const kasus = document.getElementById('aiKasus').value.trim();
            const kategori = document.getElementById('aiKategori').value;
            if (!kasus) {
                alert('Silakan tuliskan deskripsi situasi/permasalahan konseling terlebih dahulu.');
                return;
            }

            btnTanyaAi.disabled = true;
            btnTanyaAi.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menghubungi AI Counselor...';

            const payload = new FormData();
            payload.append('kasus', kasus);
            payload.append('kategori', kategori);
            payload.append('<?= $this->security->get_csrf_token_name(); ?>', '<?= $this->security->get_csrf_hash(); ?>');

            fetch('<?= base_url("bk/ai_counseling_advisor") ?>', {
                method: 'POST',
                body: payload
            })
            .then(res => res.json())
            .then(res => {
                btnTanyaAi.disabled = false;
                btnTanyaAi.innerHTML = '<i class="fas fa-magic mr-1"></i> Dapatkan Panduan Konseling AI';
                if (res.status === 'success') {
                    document.getElementById('aiAdvisorResultBox').style.display = 'block';
                    document.getElementById('aiAdvisorResultText').innerText = res.advisor_result;
                } else {
                    alert(res.message || 'Gagal mendapatkan panduan AI.');
                }
            })
            .catch(err => {
                btnTanyaAi.disabled = false;
                btnTanyaAi.innerHTML = '<i class="fas fa-magic mr-1"></i> Dapatkan Panduan Konseling AI';
                alert('Terjadi kendala saat konsultasi AI.');
            });
        });
    }
});

function bukaKonselingCepat(idSiswa, namaSiswa) {
    $('#modalKonseling').modal('show');
    const selectSiswa = document.getElementById('modal_id_siswa');
    if (selectSiswa) {
        selectSiswa.value = idSiswa;
        if ($(selectSiswa).data('select2')) {
            $(selectSiswa).trigger('change');
        }
    }
}
</script>
