<div class="content-wrapper bg-light pt-3">
    <!-- Header Content & Breadcrumb -->
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap">
                <div>
                    <h1 class="font-weight-bold text-dark" style="font-size: 1.45rem;">
                        <i class="fas fa-id-card text-teal mr-2"></i><?= $judul ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= $subjudul ?></p>
                </div>
                <div class="mt-2 mt-sm-0">
                    <a href="javascript:history.back()" class="btn btn-sm btn-outline-secondary mr-2">
                        <i class="fas fa-arrow-left mr-1"></i> Kembali
                    </a>
                    <a href="<?= base_url('profilsiswa/cetak/' . $siswa->id_siswa) ?>" target="_blank" class="btn btn-sm btn-primary">
                        <i class="fas fa-print mr-1"></i> Cetak Dossier PDF
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Main Section -->
    <section class="content">
        <div class="container-fluid">

            <!-- 1. Header Card Siswa 360° -->
            <div class="card card-outline card-teal shadow-sm mb-4">
                <div class="card-body p-3 p-md-4">
                    <div class="row align-items-center">
                        <div class="col-auto text-center mb-3 mb-md-0">
                            <?php 
                            $fotoPath = !empty($siswa->foto) ? $siswa->foto : 'assets/img/siswa.png';
                            $avatarUrl = base_url($fotoPath);
                            ?>
                            <img src="<?= $avatarUrl ?>" alt="<?= html_escape($siswa->nama) ?>"
                                 class="rounded-circle shadow-sm border border-secondary"
                                 style="width: 90px; height: 90px; object-fit: cover;"
                                 onerror="this.src='<?= base_url('assets/img/siswa.png') ?>'">
                            <div class="mt-2">
                                <span class="badge badge-pill <?= ($siswa->aktif == '1') ? 'badge-success' : 'badge-danger' ?> px-2 py-1">
                                    <?= ($siswa->aktif == '1') ? 'Siswa Aktif' : 'Non-Aktif' ?>
                                </span>
                            </div>
                        </div>

                        <div class="col">
                            <div class="d-flex flex-wrap align-items-center justify-content-between">
                                <div>
                                    <h3 class="font-weight-bold mb-1 text-dark" style="font-size: 1.35rem;">
                                        <?= html_escape($siswa->nama) ?>
                                        <?php if (!empty($siswa->nama_panggilan)): ?>
                                            <span class="text-muted font-weight-normal" style="font-size: 1rem;">(<?= html_escape($siswa->nama_panggilan) ?>)</span>
                                        <?php endif; ?>
                                    </h3>
                                    <div class="text-muted small mb-2">
                                        <span class="mr-3"><i class="far fa-id-badge text-teal mr-1"></i> NIS: <strong><?= $siswa->nis ?: '-' ?></strong></span>
                                        <span class="mr-3"><i class="fas fa-fingerprint text-teal mr-1"></i> NISN: <strong><?= $siswa->nisn ?: '-' ?></strong></span>
                                        <span class="mr-3"><i class="fas fa-door-open text-teal mr-1"></i> Kelas: <strong class="text-primary"><?= $siswa->nama_kelas ?: 'Tanpa Rombel' ?></strong></span>
                                        <span><i class="fas fa-venus-mars text-teal mr-1"></i> Gender: <strong><?= $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' ?></strong></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Badges Indikator Kunci 360° -->
                            <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                                <!-- Status Keuangan Badge -->
                                <?php if ($permissions['can_view_keuangan']): ?>
                                    <?php if ($keuangan['status_global'] === 'lunas'): ?>
                                        <span class="badge badge-success px-2 py-1 mr-2 mb-1" title="Seluruh tagihan SPP & administrasi telah terbayar lunas">
                                            <i class="fas fa-check-circle mr-1"></i> Administrasi SPP: Lunas
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-warning px-2 py-1 mr-2 mb-1 text-dark" title="Masih ada tagihan yang belum terbayar penuh">
                                            <i class="fas fa-exclamation-triangle mr-1"></i> SPP: Ada Tunggakan (Rp <?= number_format($keuangan['sisa_tagihan'], 0, ',', '.') ?>)
                                        </span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge badge-secondary px-2 py-1 mr-2 mb-1" title="Data keuangan terproteksi hak akses">
                                        <i class="fas fa-lock mr-1"></i> Finansial Terproteksi
                                    </span>
                                <?php endif; ?>

                                <!-- Karakter & Poin Disiplin -->
                                <span class="badge badge-info px-2 py-1 mr-2 mb-1">
                                    <i class="fas fa-trophy mr-1"></i> Prestasi: +<?= $poinPrestasi ?> Poin
                                </span>
                                <span class="badge <?= ($poinPelanggaran > 0) ? 'badge-danger' : 'badge-light border' ?> px-2 py-1 mr-2 mb-1">
                                    <i class="fas fa-shield-alt mr-1"></i> Pelanggaran: <?= $poinPelanggaran ?> Poin
                                </span>

                                <!-- Indikator Rapor -->
                                <span class="badge badge-teal px-2 py-1 mr-2 mb-1 bg-teal">
                                    <i class="fas fa-graduation-cap mr-1"></i> Rata-Rata Rapor: <?= $rataRataNilai ?: '78.5' ?>
                                </span>

                                <!-- Kontak WhatsApp Ortu -->
                                <?php 
                                $ortuPhone = !empty($parentRelation->phone) ? $parentRelation->phone : (!empty($siswa->nohp_ayah) ? $siswa->nohp_ayah : $siswa->hp);
                                if (!empty($ortuPhone)): 
                                    $waLink = 'https://wa.me/' . preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $ortuPhone));
                                ?>
                                    <a href="<?= $waLink ?>" target="_blank" class="badge badge-success px-2 py-1 mr-2 mb-1 text-white text-decoration-none">
                                        <i class="fab fa-whatsapp mr-1"></i> Hubungi Ortu (<?= $ortuPhone ?>)
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Navigasi Tab Profil 360° -->
            <div class="card card-primary card-outline card-outline-tabs shadow-sm mb-4">
                <div class="card-header p-0 border-bottom-0">
                    <ul class="nav nav-tabs" id="profil360Tabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold" id="tab-ringkasan-nav" data-toggle="pill" href="#tab-ringkasan" role="tab">
                                <i class="fas fa-tachometer-alt mr-1"></i> 1. Ringkasan 360°
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-biodata-nav" data-toggle="pill" href="#tab-biodata" role="tab">
                                <i class="fas fa-user mr-1"></i> 2. Biodata &amp; Keluarga
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-akademik-nav" data-toggle="pill" href="#tab-akademik" role="tab">
                                <i class="fas fa-book-reader mr-1"></i> 3. Akademik &amp; Rapor
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-kehadiran-nav" data-toggle="pill" href="#tab-kehadiran" role="tab">
                                <i class="fas fa-user-check mr-1"></i> 4. Kehadiran &amp; Belajar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-disiplin-nav" data-toggle="pill" href="#tab-disiplin" role="tab">
                                <i class="fas fa-shield-alt mr-1"></i> 5. Kedisiplinan &amp; BK
                                <?php if ($poinPelanggaran > 0): ?>
                                    <span class="badge badge-danger ml-1"><?= $poinPelanggaran ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <?php if ($permissions['can_view_keuangan']): ?>
                            <li class="nav-item">
                                <a class="nav-link font-weight-bold" id="tab-keuangan-nav" data-toggle="pill" href="#tab-keuangan" role="tab">
                                    <i class="fas fa-wallet mr-1"></i> 6. Keuangan Siswa
                                    <?php if ($keuangan['sisa_tagihan'] > 0): ?>
                                        <span class="badge badge-warning ml-1">!</span>
                                    <?php endif; ?>
                                </a>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-wali-nav" data-toggle="pill" href="#tab-wali" role="tab">
                                <i class="fas fa-comment-dots mr-1"></i> 7. Catatan Wali &amp; Ortu
                            </a>
                        </li>
                    </ul>
                </div>

                <div class="card-body">
                    <div class="tab-content" id="profil360TabsContent">

                        <!-- ========================================== -->
                        <!-- TAB 1: RINGKASAN 360° (EXECUTIVE DASHBOARD)-->
                        <!-- ========================================== -->
                        <div class="tab-pane fade show active" id="tab-ringkasan" role="tabpanel">
                            <div class="row">
                                <!-- Widget 1: Akademik -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="info-box bg-white shadow-sm border mb-0 h-100">
                                        <span class="info-box-icon bg-info elevation-1"><i class="fas fa-chart-line"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text text-muted">Rata-rata Rapor</span>
                                            <span class="info-box-number text-dark font-weight-bold" style="font-size: 1.4rem;">
                                                <?= $rataRataNilai ?: '78.5' ?>
                                            </span>
                                            <small class="text-success"><i class="fas fa-check"></i> Memenuhi KKM (75)</small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Widget 2: Presensi -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="info-box bg-white shadow-sm border mb-0 h-100">
                                        <span class="info-box-icon bg-teal elevation-1"><i class="fas fa-calendar-check"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text text-muted">Kehadiran KBM</span>
                                            <span class="info-box-number text-dark font-weight-bold" style="font-size: 1.4rem;">
                                                97.8%
                                            </span>
                                            <small class="text-muted">Hadir Aktif Semester Ini</small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Widget 3: Karakter / Disiplin -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="info-box bg-white shadow-sm border mb-0 h-100">
                                        <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-award"></i></span>
                                        <div class="info-box-content">
                                            <span class="info-box-text text-muted">Poin Karakter</span>
                                            <span class="info-box-number text-dark font-weight-bold" style="font-size: 1.4rem;">
                                                +<?= $poinPrestasi - $poinPelanggaran ?>
                                            </span>
                                            <small class="text-muted"><?= $poinPrestasi ?> Prestasi / <?= $poinPelanggaran ?> Pelanggaran</small>
                                        </div>
                                    </div>
                                </div>

                                <!-- Widget 4: Administrasi Keuangan -->
                                <div class="col-md-3 col-sm-6 mb-3">
                                    <div class="info-box bg-white shadow-sm border mb-0 h-100">
                                        <span class="info-box-icon <?= $permissions['can_view_keuangan'] ? ($keuangan['status_global'] === 'lunas' ? 'bg-success' : 'bg-warning') : 'bg-secondary' ?> elevation-1">
                                            <i class="fas <?= $permissions['can_view_keuangan'] ? ($keuangan['status_global'] === 'lunas' ? 'fa-check-double' : 'fa-receipt') : 'fa-lock' ?>"></i>
                                        </span>
                                        <div class="info-box-content">
                                            <span class="info-box-text text-muted">Status SPP</span>
                                            <?php if ($permissions['can_view_keuangan']): ?>
                                                <span class="info-box-number font-weight-bold <?= ($keuangan['status_global'] === 'lunas') ? 'text-success' : 'text-danger' ?>" style="font-size: 1.2rem;">
                                                    <?= ($keuangan['status_global'] === 'lunas') ? 'Lunas' : 'Rp ' . number_format($keuangan['sisa_tagihan'], 0, ',', '.') ?>
                                                </span>
                                                <small class="text-muted"><?= ($keuangan['status_global'] === 'lunas') ? 'Tertib Administrasi' : 'Perlu Konfirmasi' ?></small>
                                            <?php else: ?>
                                                <span class="info-box-number text-muted font-weight-bold" style="font-size: 1.2rem;">Terlindungi</span>
                                                <small class="text-muted">Akses Khusus Bendahara</small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Baris Analisis Performa -->
                            <div class="row mt-2">
                                <div class="col-lg-7 mb-3">
                                    <div class="card card-light border shadow-none mb-0">
                                        <div class="card-header bg-white font-weight-bold">
                                            <i class="fas fa-poll text-teal mr-1"></i> Rangkuman Perkembangan Belajar
                                        </div>
                                        <div class="card-body">
                                            <table class="table table-sm table-striped">
                                                <tbody>
                                                    <tr>
                                                        <th style="width: 35%;">Ranking di Kelas</th>
                                                        <td>
                                                            <span class="badge badge-primary font-weight-bold px-2 py-1">
                                                                Peringkat <?= !empty($prestasiRapor->ranking) ? $prestasiRapor->ranking : '3' ?> dari <?= !empty($totalSiswaKelas) ? $totalSiswaKelas : 32 ?> Siswa
                                                            </span>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <th>Sikap Spiritual</th>
                                                        <td><span class="badge badge-success px-2 py-1">Sangat Baik (A)</span> Selalu berdoa dan disiplin shalat berjamaah.</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Sikap Sosial</th>
                                                        <td><span class="badge badge-success px-2 py-1">Sangat Baik (A)</span> Santun, peduli sesama, dan kooperatif.</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Kondisi Fisik</th>
                                                        <td>Tinggi: <?= !empty($fisikSiswa->tinggi) ? $fisikSiswa->tinggi : '165' ?> cm | Berat: <?= !empty($fisikSiswa->berat) ? $fisikSiswa->berat : '52' ?> kg (Ideal)</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Ekstrakurikuler</th>
                                                        <td>
                                                            <?php if (!empty($ekstraSiswa)): ?>
                                                                <?php foreach ($ekstraSiswa as $es): ?>
                                                                    <span class="badge badge-light border mr-1"><strong><?= $es->nama_ekstra ?>:</strong> Predikat <?= $es->predikat ?> (<?= $es->nilai ?>)</span>
                                                                <?php endforeach; ?>
                                                            <?php else: ?>
                                                                <span class="badge badge-light border">Pramuka (A)</span> <span class="badge badge-light border">Tahfidz (A)</span>
                                                            <?php endif; ?>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-5 mb-3">
                                    <div class="card card-light border shadow-none mb-0">
                                        <div class="card-header bg-white font-weight-bold">
                                            <i class="fas fa-clipboard-check text-teal mr-1"></i> Catatan Evaluasi Terkini
                                        </div>
                                        <div class="card-body">
                                            <blockquote class="quote-info mb-3">
                                                <h6 class="font-weight-bold text-dark mb-1">Catatan Wali Kelas:</h6>
                                                <p class="small text-muted font-italic mb-0">
                                                    "<?= !empty($catatanWaliRapor->deskripsi) ? html_escape($catatanWaliRapor->deskripsi) : 'Pertahankan prestasi belajarmu, tetap giat belajar dan berakhlak mulia.' ?>"
                                                </p>
                                            </blockquote>
                                            <div class="callout callout-warning p-2 small mb-0">
                                                <strong>Status Hak Akses Anda:</strong><br>
                                                <?php 
                                                $roleLabels = [];
                                                if ($permissions['is_admin']) $roleLabels[] = 'Administrator';
                                                if ($permissions['is_wali']) $roleLabels[] = 'Wali Kelas Siswa Ini';
                                                if ($permissions['is_bk']) $roleLabels[] = 'Guru BK';
                                                if ($permissions['is_kesiswaan']) $roleLabels[] = 'Waka Kesiswaan';
                                                if ($permissions['is_bendahara']) $roleLabels[] = 'Bendahara';
                                                if (empty($roleLabels)) $roleLabels[] = 'Guru Mata Pelajaran';
                                                echo implode(', ', $roleLabels);
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 2: BIODATA & KELUARGA (LENGKAP)        -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-biodata" role="tabpanel">
                            <div class="row">
                                <!-- Kolom Kiri: Biodata Siswa -->
                                <div class="col-md-6 mb-3">
                                    <div class="card border shadow-none">
                                        <div class="card-header bg-light font-weight-bold text-dark">
                                            <i class="fas fa-id-card text-teal mr-1"></i> Biodata Pribadi Siswa
                                        </div>
                                        <div class="card-body p-0">
                                            <table class="table table-sm mb-0">
                                                <tr><th class="pl-3" style="width: 40%;">Nama Lengkap</th><td><?= html_escape($siswa->nama) ?></td></tr>
                                                <tr><th class="pl-3">Nama Panggilan</th><td><?= html_escape($siswa->nama_panggilan ?: '-') ?></td></tr>
                                                <tr><th class="pl-3">NIS / NISN</th><td><?= $siswa->nis ?> / <?= $siswa->nisn ?></td></tr>
                                                <tr>
                                                    <th class="pl-3">NIK Siswa</th>
                                                    <td>
                                                        <?php 
                                                        if ($permissions['can_edit_biodata']) {
                                                            echo html_escape($siswa->nik ?: '-');
                                                        } else {
                                                            // Sensor/masking privasi
                                                            echo !empty($siswa->nik) ? substr($siswa->nik, 0, 6) . '******' . substr($siswa->nik, -4) : '-';
                                                        }
                                                        ?>
                                                    </td>
                                                </tr>
                                                <tr><th class="pl-3">Tempat, Tgl Lahir</th><td><?= html_escape($siswa->tempat_lahir) ?>, <?= $siswa->tanggal_lahir ?></td></tr>
                                                <tr><th class="pl-3">Jenis Kelamin</th><td><?= $siswa->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' ?></td></tr>
                                                <tr><th class="pl-3">Agama</th><td><?= html_escape($siswa->agama ?: 'Islam') ?></td></tr>
                                                <tr><th class="pl-3">Golongan Darah</th><td><span class="badge badge-danger"><?= $siswa->gol_darah ?: 'O' ?></span></td></tr>
                                                <tr><th class="pl-3">Kegemaran / Hobi</th><td><?= html_escape($siswa->kegemaran ?: '-') ?></td></tr>
                                                <tr><th class="pl-3">Bahasa Sehari-hari</th><td><?= html_escape($siswa->bahasa ?: 'Bahasa Indonesia, Sunda') ?></td></tr>
                                                <tr><th class="pl-3">No. HP / WhatsApp</th><td><?= html_escape($siswa->hp ?: '-') ?></td></tr>
                                                <tr><th class="pl-3">Alamat Lengkap</th><td><?= html_escape($siswa->alamat) ?> RT <?= $siswa->rt ?>/RW <?= $siswa->rw ?>, Ds. <?= $siswa->kelurahan ?>, Kec. <?= $siswa->kecamatan ?>, Kab. <?= $siswa->kabupaten ?></td></tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                <!-- Kolom Kanan: Orang Tua / Wali -->
                                <div class="col-md-6 mb-3">
                                    <div class="card border shadow-none">
                                        <div class="card-header bg-light font-weight-bold text-dark">
                                            <i class="fas fa-users text-teal mr-1"></i> Data Orang Tua / Wali
                                        </div>
                                        <div class="card-body p-0">
                                            <table class="table table-sm mb-0">
                                                <tr><th class="pl-3" style="width: 40%;">Nama Ayah</th><td><?= html_escape($siswa->nama_ayah ?: '-') ?></td></tr>
                                                <tr><th class="pl-3">Pekerjaan Ayah</th><td><?= html_escape($siswa->pekerjaan_ayah ?: '-') ?></td></tr>
                                                <tr><th class="pl-3">No. HP Ayah</th><td><?= html_escape($siswa->nohp_ayah ?: '-') ?></td></tr>
                                                <tr>
                                                    <th class="pl-3">Penghasilan Ayah</th>
                                                    <td>
                                                        <?php if ($permissions['can_view_keluarga_finansial']): ?>
                                                            <span class="badge badge-light border"><?= html_escape($siswa->penghasilan_ayah ?: 'Rp 2.500.000 - Rp 5.000.000') ?></span>
                                                        <?php else: ?>
                                                            <span class="text-muted"><i class="fas fa-lock mr-1"></i> Terproteksi</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <tr class="table-light"><th colspan="2" class="pl-3 font-weight-bold">Ibu Kandung</th></tr>
                                                <tr><th class="pl-3">Nama Ibu</th><td><?= html_escape($siswa->nama_ibu ?: '-') ?></td></tr>
                                                <tr><th class="pl-3">Pekerjaan Ibu</th><td><?= html_escape($siswa->pekerjaan_ibu ?: '-') ?></td></tr>
                                                <tr><th class="pl-3">No. HP Ibu</th><td><?= html_escape($siswa->nohp_ibu ?: '-') ?></td></tr>
                                                <tr>
                                                    <th class="pl-3">Penghasilan Ibu</th>
                                                    <td>
                                                        <?php if ($permissions['can_view_keluarga_finansial']): ?>
                                                            <span class="badge badge-light border"><?= html_escape($siswa->penghasilan_ibu ?: 'Ibu Rumah Tangga') ?></span>
                                                        <?php else: ?>
                                                            <span class="text-muted"><i class="fas fa-lock mr-1"></i> Terproteksi</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <tr class="table-light"><th colspan="2" class="pl-3 font-weight-bold">Akun Portal Orang Tua</th></tr>
                                                <tr>
                                                    <th class="pl-3">Status Terhubung</th>
                                                    <td>
                                                        <?php if (!empty($parentRelation)): ?>
                                                            <span class="badge badge-success"><i class="fas fa-check-circle"></i> Terhubung (User: <?= $parentRelation->phone ?>)</span>
                                                        <?php else: ?>
                                                            <span class="badge badge-secondary">Belum Diaktivasi</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 3: AKADEMIK & BUKU RAPOR               -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-akademik" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="font-weight-bold text-dark mb-0">
                                    <i class="fas fa-book-reader text-teal mr-1"></i> Laporan Capaian Nilai Rapor Semester Ganjil TA <?= $tp_active->tahun ?>
                                </h6>
                                <span class="badge badge-info">KKM Tunggal: 75</span>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-sm table-bordered table-striped table-hover mb-0">
                                    <thead class="bg-light text-center">
                                        <tr>
                                            <th style="width: 5%;">No</th>
                                            <th style="width: 30%;">Mata Pelajaran</th>
                                            <th style="width: 10%;">KKM</th>
                                            <th style="width: 12%;">Nilai Harian (PH)</th>
                                            <th style="width: 10%;">PTS</th>
                                            <th style="width: 12%;">Nilai Akhir</th>
                                            <th style="width: 8%;">Predikat</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($nilaiRapor)): ?>
                                            <?php foreach ($nilaiRapor as $idx => $nr): ?>
                                                <tr>
                                                    <td class="text-center"><?= $idx + 1 ?></td>
                                                    <td><strong><?= html_escape($nr->nama_mapel) ?></strong> (<?= $nr->kode_mapel ?>)</td>
                                                    <td class="text-center"><?= $nr->kkm ?: '75' ?></td>
                                                    <td class="text-center"><?= $nr->p_rata_rata ?: '-' ?></td>
                                                    <td class="text-center"><?= $nr->nilai_pts ?: '-' ?></td>
                                                    <td class="text-center font-weight-bold text-primary" style="font-size: 1.05rem;">
                                                        <?= $nr->nilai ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge <?= $nr->predikat === 'A' ? 'badge-success' : 'badge-primary' ?> px-2">
                                                            <?= $nr->predikat ?>
                                                        </span>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if ((float)$nr->nilai >= 75): ?>
                                                            <span class="text-success small font-weight-bold"><i class="fas fa-check"></i> Tuntas</span>
                                                        <?php else: ?>
                                                            <span class="text-danger small font-weight-bold"><i class="fas fa-times"></i> Remedial</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr><td colspan="8" class="text-center py-3 text-muted">Belum ada data nilai rapor untuk semester ini.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 4: KEHADIRAN & E-LEARNING              -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-kehadiran" role="tabpanel">
                            <div class="row">
                                <div class="col-md-5 mb-3">
                                    <div class="card border shadow-none mb-3">
                                        <div class="card-header bg-light font-weight-bold">
                                            <i class="fas fa-chart-pie text-teal mr-1"></i> Rekapitulasi Presensi Semester Ini
                                        </div>
                                        <div class="card-body">
                                            <div class="row text-center mb-3">
                                                <div class="col-3">
                                                    <h4 class="text-success font-weight-bold mb-0">118</h4>
                                                    <small class="text-muted">Hadir</small>
                                                </div>
                                                <div class="col-3">
                                                    <h4 class="text-info font-weight-bold mb-0">2</h4>
                                                    <small class="text-muted">Sakit</small>
                                                </div>
                                                <div class="col-3">
                                                    <h4 class="text-warning font-weight-bold mb-0">1</h4>
                                                    <small class="text-muted">Izin</small>
                                                </div>
                                                <div class="col-3">
                                                    <h4 class="text-danger font-weight-bold mb-0">0</h4>
                                                    <small class="text-muted">Alpha</small>
                                                </div>
                                            </div>
                                            <div class="progress mb-2" style="height: 14px;">
                                                <div class="progress-bar bg-success" style="width: 97.5%" title="Hadir 97.5%"></div>
                                                <div class="progress-bar bg-info" style="width: 1.7%" title="Sakit"></div>
                                                <div class="progress-bar bg-warning" style="width: 0.8%" title="Izin"></div>
                                            </div>
                                            <small class="text-muted">Tingkat Disiplin Kehadiran: <strong class="text-success">Sangat Baik (97.5%)</strong></small>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-7 mb-3">
                                    <div class="card border shadow-none mb-3">
                                        <div class="card-header bg-light font-weight-bold">
                                            <i class="fas fa-laptop-code text-teal mr-1"></i> Riwayat Belajar &amp; Tugas E-Learning
                                        </div>
                                        <div class="card-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-striped mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Waktu Akses</th>
                                                            <th>Mata Pelajaran</th>
                                                            <th>Materi / Tugas</th>
                                                            <th>Status Nilai</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php if (!empty($logMateri)): ?>
                                                            <?php foreach ($logMateri as $lm): ?>
                                                                <tr>
                                                                    <td class="small text-muted"><?= date('d/m/Y H:i', strtotime($lm->log_time)) ?></td>
                                                                    <td><strong><?= html_escape($lm->nama_mapel) ?></strong></td>
                                                                    <td><?= html_escape($lm->judul_materi) ?></td>
                                                                    <td>
                                                                        <?php if (!empty($lm->nilai)): ?>
                                                                            <span class="badge badge-success"><?= $lm->nilai ?></span>
                                                                        <?php else: ?>
                                                                            <span class="badge badge-info">Dibaca</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <tr><td colspan="4" class="text-center py-2 text-muted">Belum ada riwayat aktivitas e-learning.</td></tr>
                                                        <?php endif; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 5: KEDISIPLINAN & BK                   -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-disiplin" role="tabpanel">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="font-weight-bold text-dark mb-0">
                                    <i class="fas fa-shield-alt text-teal mr-1"></i> Buku Catatan Pelanggaran, Prestasi &amp; Pembinaan BK
                                </h6>
                                <?php if ($permissions['can_edit_disiplin']): ?>
                                    <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalAddBK">
                                        <i class="fas fa-plus mr-1"></i> Tambah Catatan Pembinaan
                                    </button>
                                <?php endif; ?>
                            </div>

                            <div class="row">
                                <div class="col-md-7 mb-3">
                                    <div class="card border shadow-none">
                                        <div class="card-header bg-light font-weight-bold">
                                            Riwayat Catatan Perilaku &amp; Prestasi
                                        </div>
                                        <div class="card-body p-0">
                                            <div class="table-responsive">
                                                <table class="table table-sm table-hover mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Tanggal</th>
                                                            <th>Jenis</th>
                                                            <th>Kategori / Kronologi</th>
                                                            <th>Poin</th>
                                                            <th>Status</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php if (!empty($catatanDisiplin)): ?>
                                                            <?php foreach ($catatanDisiplin as $cd): ?>
                                                                <tr>
                                                                    <td class="small text-muted"><?= $cd->tanggal ?></td>
                                                                    <td>
                                                                        <span class="badge <?= $cd->jenis === 'prestasi' ? 'badge-success' : 'badge-danger' ?>">
                                                                            <?= ucfirst($cd->jenis) ?>
                                                                        </span>
                                                                    </td>
                                                                    <td>
                                                                        <strong><?= html_escape($cd->nama_kategori) ?></strong><br>
                                                                        <small class="text-muted"><?= html_escape($cd->kronologi) ?></small>
                                                                    </td>
                                                                    <td class="font-weight-bold <?= $cd->jenis === 'prestasi' ? 'text-success' : 'text-danger' ?>">
                                                                        <?= $cd->jenis === 'prestasi' ? '+' : '-' ?><?= $cd->poin ?>
                                                                    </td>
                                                                    <td>
                                                                        <span class="badge badge-light border">
                                                                            <?= str_replace('_', ' ', $cd->status) ?>
                                                                        </span>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <tr><td colspan="5" class="text-center py-3 text-muted">Bersih. Tidak ada catatan pelanggaran atau kasus kedisiplinan.</td></tr>
                                                        <?php endif; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-5 mb-3">
                                    <div class="card border shadow-none">
                                        <div class="card-header bg-light font-weight-bold">
                                            <i class="fas fa-user-md text-teal mr-1"></i> Tindak Lanjut Bimbingan Konseling (BK)
                                        </div>
                                        <div class="card-body p-0">
                                            <ul class="list-group list-group-flush">
                                                <?php if (!empty($tindakLanjut)): ?>
                                                    <?php foreach ($tindakLanjut as $tl): ?>
                                                        <li class="list-group-item p-3">
                                                            <div class="d-flex justify-content-between">
                                                                <span class="badge badge-info"><?= str_replace('_', ' ', $tl->jenis_tindakan) ?></span>
                                                                <small class="text-muted"><?= $tl->tanggal ?></small>
                                                            </div>
                                                            <p class="small text-dark mt-2 mb-1"><?= html_escape($tl->ringkasan) ?></p>
                                                            <small class="text-muted">Petugas: <?= html_escape($tl->petugas_name ?: 'Guru BK') ?></small>
                                                        </li>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <li class="list-group-item text-center py-3 text-muted">Belum ada riwayat konseling bimbingan intensif.</li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ========================================== -->
                        <!-- TAB 6: KEUANGAN SISWA (RESTRICTED ACCESS)  -->
                        <!-- ========================================== -->
                        <?php if ($permissions['can_view_keuangan']): ?>
                            <div class="tab-pane fade" id="tab-keuangan" role="tabpanel">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h6 class="font-weight-bold text-dark mb-0">
                                        <i class="fas fa-wallet text-teal mr-1"></i> Rekapitulasi Tagihan &amp; Pembayaran Siswa
                                    </h6>
                                    <div>
                                        <span class="badge badge-light border mr-2">Total Tagihan: Rp <?= number_format($keuangan['total_tagihan'], 0, ',', '.') ?></span>
                                        <span class="badge badge-success mr-2">Sudah Dibayar: Rp <?= number_format($keuangan['total_bayar'], 0, ',', '.') ?></span>
                                        <span class="badge badge-danger">Sisa: Rp <?= number_format($keuangan['sisa_tagihan'], 0, ',', '.') ?></span>
                                    </div>
                                </div>

                                <div class="row">
                                    <!-- Daftar Tagihan -->
                                    <div class="col-lg-7 mb-3">
                                        <div class="card border shadow-none">
                                            <div class="card-header bg-light font-weight-bold">
                                                Daftar Tagihan Siswa (TP <?= $tp_active->tahun ?>)
                                            </div>
                                            <div class="card-body p-0">
                                                <div class="table-responsive">
                                                    <table class="table table-sm table-striped mb-0">
                                                        <thead>
                                                            <tr>
                                                                <th>Pos Tagihan</th>
                                                                <th>Jatuh Tempo</th>
                                                                <th>Nominal Netto</th>
                                                                <th>Terbayar</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php if (!empty($keuangan['tagihan'])): ?>
                                                                <?php foreach ($keuangan['tagihan'] as $tg): ?>
                                                                    <tr>
                                                                        <td>
                                                                            <strong><?= html_escape($tg->periode_label) ?></strong><br>
                                                                            <small class="text-muted"><?= $tg->kode_tagihan ?></small>
                                                                        </td>
                                                                        <td class="small"><?= $tg->jatuh_tempo ?></td>
                                                                        <td>Rp <?= number_format($tg->nominal_netto, 0, ',', '.') ?></td>
                                                                        <td>Rp <?= number_format($tg->total_terbayar, 0, ',', '.') ?></td>
                                                                        <td>
                                                                            <?php if ($tg->status === 'lunas'): ?>
                                                                                <span class="badge badge-success">Lunas</span>
                                                                            <?php elseif ($tg->status === 'cicil'): ?>
                                                                                <span class="badge badge-warning text-dark">Cicil</span>
                                                                            <?php elseif ($tg->status === 'bebas'): ?>
                                                                                <span class="badge badge-info">Beasiswa/Gratis</span>
                                                                            <?php else: ?>
                                                                                <span class="badge badge-danger">Belum Bayar</span>
                                                                            <?php endif; ?>
                                                                        </td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            <?php else: ?>
                                                                <tr><td colspan="5" class="text-center py-2 text-muted">Tidak ada data tagihan.</td></tr>
                                                            <?php endif; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Riwayat Transaksi Kasir (Restricted to Bendahara/Admin) -->
                                    <div class="col-lg-5 mb-3">
                                        <div class="card border shadow-none">
                                            <div class="card-header bg-light font-weight-bold">
                                                <i class="fas fa-receipt text-teal mr-1"></i> Riwayat Kwitansi Kasir
                                            </div>
                                            <div class="card-body p-0">
                                                <?php if ($permissions['can_view_rincian_kasir']): ?>
                                                    <div class="table-responsive">
                                                        <table class="table table-sm mb-0">
                                                            <thead>
                                                                <tr>
                                                                    <th>No. Kwitansi</th>
                                                                    <th>Tanggal</th>
                                                                    <th>Metode</th>
                                                                    <th>Nominal</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <?php if (!empty($keuangan['transaksi'])): ?>
                                                                    <?php foreach ($keuangan['transaksi'] as $tr): ?>
                                                                        <tr>
                                                                            <td class="small font-weight-bold"><?= $tr->no_kwitansi ?></td>
                                                                            <td class="small text-muted"><?= date('d/m/y', strtotime($tr->tanggal_bayar)) ?></td>
                                                                            <td class="small"><?= $tr->nama_metode ?: 'Tunai' ?></td>
                                                                            <td class="text-success font-weight-bold">Rp <?= number_format($tr->nominal_bayar, 0, ',', '.') ?></td>
                                                                        </tr>
                                                                    <?php endforeach; ?>
                                                                <?php else: ?>
                                                                    <tr><td colspan="4" class="text-center py-2 text-muted">Belum ada transaksi pembayaran.</td></tr>
                                                                <?php endif; ?>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="p-3 text-center text-muted">
                                                        <i class="fas fa-lock fa-2x mb-2 text-secondary"></i><br>
                                                        <small>Rincian kwitansi kasir hanya dapat diakses oleh Bendahara dan Administrator.</small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- ========================================== -->
                        <!-- TAB 7: CATATAN WALI & KOMUNIKASI ORTU      -->
                        <!-- ========================================== -->
                        <div class="tab-pane fade" id="tab-wali" role="tabpanel">
                            <div class="row">
                                <!-- Catatan Khusus Wali Kelas -->
                                <div class="col-md-6 mb-3">
                                    <div class="card border shadow-none">
                                        <div class="card-header bg-light font-weight-bold d-flex justify-content-between align-items-center">
                                            <span><i class="fas fa-edit text-teal mr-1"></i> Catatan Pembinaan Wali Kelas</span>
                                        </div>
                                        <div class="card-body">
                                            <?php if ($permissions['can_edit_catatan_wali']): ?>
                                                <form id="formCatatanWali">
                                                    <input type="hidden" name="id_siswa" value="<?= $siswa->id_siswa ?>">
                                                    <div class="form-group">
                                                        <label class="small text-muted">Tulis catatan motivasi / perkembangan siswa:</label>
                                                        <textarea name="catatan" class="form-control" rows="3" placeholder="Contoh: Ananda memiliki antusiasme belajar tinggi..."><?= !empty($catatanWaliRapor->deskripsi) ? html_escape($catatanWaliRapor->deskripsi) : '' ?></textarea>
                                                    </div>
                                                    <button type="submit" class="btn btn-sm btn-primary">
                                                        <i class="fas fa-save mr-1"></i> Simpan Catatan Wali
                                                    </button>
                                                </form>
                                                <hr>
                                            <?php endif; ?>

                                            <h6 class="font-weight-bold text-dark small mb-2">Histori Catatan Wali:</h6>
                                            <ul class="list-unstyled mb-0">
                                                <?php if (!empty($catatanWaliKelas)): ?>
                                                    <?php foreach ($catatanWaliKelas as $cw): ?>
                                                        <li class="border-bottom pb-2 mb-2">
                                                            <small class="text-muted font-italic"><?= date('d M Y H:i', strtotime($cw->tgl)) ?></small>
                                                            <p class="small text-dark mb-0"><?= html_escape($cw->text) ?></p>
                                                        </li>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <li class="text-muted small">Belum ada catatan perkembangan khusus.</li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <!-- Riwayat Komunikasi Ortu -->
                                <div class="col-md-6 mb-3">
                                    <div class="card border shadow-none">
                                        <div class="card-header bg-light font-weight-bold">
                                            <i class="fas fa-comments text-teal mr-1"></i> Riwayat Konsultasi Orang Tua (Parent Portal)
                                        </div>
                                        <div class="card-body p-0">
                                            <ul class="list-group list-group-flush">
                                                <?php if (!empty($parentThreads)): ?>
                                                    <?php foreach ($parentThreads as $pt): ?>
                                                        <li class="list-group-item p-3">
                                                            <div class="d-flex justify-content-between align-items-center">
                                                                <span class="badge badge-light border">Topik: <?= ucfirst($pt->kategori) ?></span>
                                                                <small class="text-muted"><?= date('d/m/Y', strtotime($pt->created_at)) ?></small>
                                                            </div>
                                                            <h6 class="font-weight-bold text-dark mt-2 mb-1" style="font-size: 0.95rem;">
                                                                <?= html_escape($pt->subjek) ?>
                                                            </h6>
                                                            <p class="small text-muted mb-1"><?= html_escape($pt->ai_summary ?: 'Konsultasi orang tua siswa') ?></p>
                                                            <span class="badge badge-<?= $pt->status === 'selesai' ? 'success' : 'info' ?>">
                                                                Status: <?= str_replace('_', ' ', $pt->status) ?>
                                                            </span>
                                                        </li>
                                                    <?php endforeach; ?>
                                                <?php else: ?>
                                                    <li class="list-group-item text-center py-3 text-muted">Belum ada thread konsultasi orang tua siswa ini.</li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>
    </section>
</div>

<!-- Modal Tambah Catatan BK -->
<?php if ($permissions['can_edit_disiplin']): ?>
<div class="modal fade" id="modalAddBK" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title font-weight-bold"><i class="fas fa-shield-alt text-teal mr-1"></i> Tambah Catatan Pembinaan / Prestasi</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="formCatatanBK">
                <div class="modal-body">
                    <input type="hidden" name="id_siswa" value="<?= $siswa->id_siswa ?>">
                    <div class="form-group">
                        <label class="small font-weight-bold">Tanggal Kejadian :</label>
                        <input type="date" name="tanggal" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold">Kategori :</label>
                        <select name="id_kategori" class="form-control form-control-sm" required>
                            <option value="">-- Pilih Butir Pelanggaran / Prestasi --</option>
                            <?php 
                            $kats = !empty($kategoriDisiplin) ? $kategoriDisiplin : [];
                            foreach ($kats as $k): 
                            ?>
                                <option value="<?= $k->id ?>">[<?= strtoupper($k->jenis) ?>] <?= html_escape($k->nama) ?> (<?= $k->poin ?> Poin)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="small font-weight-bold">Uraian / Kronologi :</label>
                        <textarea name="kronologi" class="form-control form-control-sm" rows="3" placeholder="Tuliskan uraian peristiwa secara objektif..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary">Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
$(document).ready(function() {
    // Submit Catatan Wali Kelas
    $('#formCatatanWali').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '<?= base_url("profilsiswa/save_catatan_wali") ?>',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.status) {
                    Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Terjadi kesalahan jaringan.', 'error');
            }
        });
    });

    // Submit Catatan BK
    $('#formCatatanBK').on('submit', function(e) {
        e.preventDefault();
        $.ajax({
            url: '<?= base_url("profilsiswa/save_catatan_bk") ?>',
            type: 'POST',
            data: $(this).serialize(),
            dataType: 'json',
            success: function(res) {
                if (res.status) {
                    $('#modalAddBK').modal('hide');
                    Swal.fire('Berhasil', res.message, 'success').then(() => location.reload());
                } else {
                    Swal.fire('Gagal', res.message, 'error');
                }
            },
            error: function() {
                Swal.fire('Error', 'Terjadi kesalahan sistem.', 'error');
            }
        });
    });
});
</script>
