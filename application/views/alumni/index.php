<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 font-weight-bold text-dark"><i class="fas fa-users-cog text-primary mr-2"></i><?= htmlspecialchars($judul ?? 'Induk Alumni & Komunitas', ENT_QUOTES, 'UTF-8') ?></h1>
                    <p class="text-muted small mb-0"><?= htmlspecialchars($subjudul ?? 'Struktur Pengurus Umum & Angkatan, Reuni & Feed Komunitas Saling Membantu', ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <div class="col-sm-6 text-right">
                    <?php if ($is_admin || $is_guru): ?>
                        <button class="btn btn-outline-primary btn-sm shadow-sm mr-2" data-toggle="modal" data-target="#modalOrganisasi">
                            <i class="fas fa-sitemap mr-1"></i> Kelola Struktur
                        </button>
                    <?php endif; ?>
                    <button class="btn btn-primary btn-sm shadow-sm" data-toggle="modal" data-target="#modalPost">
                        <i class="fas fa-edit mr-1"></i> Buat Postingan Baru
                    </button>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <!-- Metrik Ringkas Alumni -->
            <div class="row">
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-primary elevation-1"><i class="fas fa-user-graduate"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Alumni Terdata</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= number_format($stats['total_alumni'] ?? 0) ?> Orang</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-success elevation-1"><i class="fas fa-calendar-check"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Agenda Reuni</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= number_format($stats['total_reuni'] ?? 0) ?> Agenda</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-warning elevation-1 text-white"><i class="fas fa-briefcase"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Peluang Karir & Loker</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= number_format($stats['total_loker'] ?? 0) ?> Peluang</span>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6 col-12">
                    <div class="info-box shadow-sm border-0 rounded-lg">
                        <span class="info-box-icon bg-info elevation-1"><i class="fas fa-comments"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text text-muted font-weight-bold">Postingan Beranda</span>
                            <span class="info-box-number text-lg font-weight-bold"><?= number_format($stats['total_post'] ?? 0) ?> Diskusi</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bento Tabs Navigasi 4 Pilar -->
            <div class="card card-primary card-outline card-tabs shadow-sm">
                <div class="card-header p-0 pt-1 border-bottom-0">
                    <ul class="nav nav-tabs" id="alumniTab" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active font-weight-bold" id="tab-feed-link" data-toggle="pill" href="#tab-feed" role="tab">
                                <i class="fas fa-stream text-primary mr-1"></i> Forum & Beranda Silaturahmi
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-pengurus-link" data-toggle="pill" href="#tab-pengurus" role="tab">
                                <i class="fas fa-university text-info mr-1"></i> Pengurus Umum (IKAMA Pusat)
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-angkatan-link" data-toggle="pill" href="#tab-angkatan" role="tab">
                                <i class="fas fa-layer-group text-success mr-1"></i> Pengurus Angkatan & Direktori
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link font-weight-bold" id="tab-reuni-link" data-toggle="pill" href="#tab-reuni" role="tab">
                                <i class="fas fa-glass-cheers text-warning mr-1"></i> Agenda Reuni & RSVP
                            </a>
                        </li>
                    </ul>
                </div>
                <div class="card-body">
                    <div class="tab-content" id="alumniTabContent">
                        
                        <!-- TAB 1: FEED FORUM KOMUNITAS (ALA FACEBOOK / LINKEDIN) -->
                        <div class="tab-pane fade show active" id="tab-feed" role="tabpanel">
                            <div class="row">
                                <!-- Kolom Utama Feed -->
                                <div class="col-lg-8">
                                    <!-- Kotak Input Status Cepat -->
                                    <div class="card shadow-sm mb-4 border border-light">
                                        <div class="card-body">
                                            <div class="d-flex align-items-center mb-3">
                                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mr-3" style="width: 44px; height: 44px; font-weight: bold; font-size: 18px;">
                                                    <i class="fas fa-user-edit"></i>
                                                </div>
                                                <input type="text" class="form-control rounded-pill bg-light border-0 cursor-pointer" placeholder="Ada peluang karir, kabar bahagia, atau santunan yang ingin dibagikan?" data-toggle="modal" data-target="#modalPost" readonly>
                                            </div>
                                            <div class="d-flex justify-content-around border-top pt-2">
                                                <button class="btn btn-sm btn-link text-muted font-weight-bold text-decoration-none" data-toggle="modal" data-target="#modalPost">
                                                    <i class="fas fa-briefcase text-success mr-1"></i> Info Loker & Usaha
                                                </button>
                                                <button class="btn btn-sm btn-link text-muted font-weight-bold text-decoration-none" data-toggle="modal" data-target="#modalPost">
                                                    <i class="fas fa-bullhorn text-primary mr-1"></i> Kabar Alumni
                                                </button>
                                                <button class="btn btn-sm btn-link text-muted font-weight-bold text-decoration-none" data-toggle="modal" data-target="#modalPost">
                                                    <i class="fas fa-hands-helping text-danger mr-1"></i> Baksos & Donasi
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Daftar Postingan Feed -->
                                    <div id="feedContainer">
                                        <?php if (empty($forum_feed)): ?>
                                            <div class="text-center py-5 text-muted card shadow-sm border-0">
                                                <i class="fas fa-comments fa-3x mb-2 text-secondary d-block"></i>
                                                Belum ada postingan di beranda alumni. Jadilah yang pertama menyapa sahabat alumni!
                                            </div>
                                        <?php else: ?>
                                            <?php foreach ($forum_feed as $p): ?>
                                                <div class="card shadow-sm mb-3 border border-light rounded-lg">
                                                    <div class="card-body">
                                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                                            <div class="d-flex align-items-center">
                                                                <div class="rounded-circle bg-light border text-primary d-flex align-items-center justify-content-center mr-2 font-weight-bold" style="width: 42px; height: 42px;">
                                                                    <?= strtoupper(substr($p->nama_penulis, 0, 1)) ?>
                                                                </div>
                                                                <div>
                                                                    <h6 class="mb-0 font-weight-bold text-dark"><?= htmlspecialchars($p->nama_penulis, ENT_QUOTES, 'UTF-8') ?></h6>
                                                                    <small class="text-muted">
                                                                        <span class="badge badge-light border">Angkatan <?= htmlspecialchars($p->tahun_angkatan, ENT_QUOTES, 'UTF-8') ?></span>
                                                                        • <?= date('d M Y, H:i', strtotime($p->created_at)) ?>
                                                                    </small>
                                                                </div>
                                                            </div>
                                                            <?php
                                                                $kBadge = 'badge-secondary';
                                                                if ($p->kategori === 'loker_karir') $kBadge = 'badge-success';
                                                                elseif ($p->kategori === 'kabar_alumni') $kBadge = 'badge-primary';
                                                                elseif ($p->kategori === 'baksos_donasi') $kBadge = 'badge-danger';
                                                                elseif ($p->kategori === 'diskusi_santai') $kBadge = 'badge-info';
                                                            ?>
                                                            <span class="badge <?= $kBadge ?>"><?= ucwords(str_replace('_', ' ', $p->kategori)) ?></span>
                                                        </div>

                                                        <h5 class="font-weight-bold text-dark mb-2"><?= htmlspecialchars($p->judul, ENT_QUOTES, 'UTF-8') ?></h5>
                                                        <p class="text-dark mb-3" style="white-space: pre-line; line-height: 1.6;"><?= htmlspecialchars($p->isi_konten, ENT_QUOTES, 'UTF-8') ?></p>

                                                        <?php if (!empty($p->link_lampiran_gdrive) || !empty($p->kontak_wa_peluang)): ?>
                                                            <div class="mb-3 p-2 bg-light rounded d-flex flex-wrap align-items-center">
                                                                <?php if (!empty($p->kontak_wa_peluang)): ?>
                                                                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $p->kontak_wa_peluang) ?>?text=Halo%20Kak,%20saya%20tertarik%20dengan%20info%20di%20Portal%20Alumni" target="_blank" class="btn btn-sm btn-success mr-2 mb-1">
                                                                        <i class="fab fa-whatsapp mr-1"></i> Hubungi Pengirim (WA)
                                                                    </a>
                                                                <?php endif; ?>
                                                                <?php if (!empty($p->link_lampiran_gdrive)): ?>
                                                                    <a href="<?= htmlspecialchars($p->link_lampiran_gdrive, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-sm btn-outline-info mb-1">
                                                                        <i class="fab fa-google-drive mr-1"></i> Lampiran Berkas / Dokumen
                                                                    </a>
                                                                <?php endif; ?>
                                                            </div>
                                                        <?php endif; ?>

                                                        <!-- Interaksi Suka & Komentar -->
                                                        <div class="d-flex justify-content-between align-items-center border-top pt-2">
                                                            <button class="btn btn-sm btn-outline-danger" onclick="sukaPost(<?= $p->id ?>)">
                                                                <i class="fas fa-heart mr-1"></i> Dukung (<span id="like-count-<?= $p->id ?>"><?= (int)$p->total_suka ?></span>)
                                                            </button>
                                                            <small class="text-muted font-weight-bold">
                                                                <i class="fas fa-comment mr-1"></i> <?= (int)$p->total_komentar ?> Komentar
                                                            </small>
                                                        </div>

                                                        <!-- List Komentar -->
                                                        <div class="mt-3 bg-light p-3 rounded" id="comments-box-<?= $p->id ?>">
                                                            <?php if (!empty($p->komentar_list)): ?>
                                                                <?php foreach ($p->komentar_list as $k): ?>
                                                                    <div class="mb-2 pb-2 border-bottom">
                                                                        <strong><?= htmlspecialchars($k->nama_komentator, ENT_QUOTES, 'UTF-8') ?></strong>
                                                                        <small class="badge badge-light border ml-1">Angkatan <?= htmlspecialchars($k->tahun_angkatan, ENT_QUOTES, 'UTF-8') ?></small>
                                                                        <div class="small text-dark mt-1"><?= htmlspecialchars($k->isi_komentar, ENT_QUOTES, 'UTF-8') ?></div>
                                                                    </div>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>

                                                            <!-- Form Balas Komentar -->
                                                            <div class="input-group input-group-sm mt-2">
                                                                <input type="text" class="form-control" id="input-komen-<?= $p->id ?>" placeholder="Tulis komentar atau tanggapan...">
                                                                <div class="input-group-append">
                                                                    <button class="btn btn-primary" onclick="kirimKomentar(<?= $p->id ?>)">
                                                                        <i class="fas fa-paper-plane"></i> Kirim
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Sidebar Kanan: Info Cepat & Login OTP -->
                                <div class="col-lg-4">
                                    <!-- Kotak Status Akun Alumni -->
                                    <div class="card shadow-sm border-0 mb-3 bg-gradient-light">
                                        <div class="card-body">
                                            <h6 class="font-weight-bold text-dark mb-2"><i class="fas fa-id-badge text-primary mr-2"></i>Akses Alumni Lintas Generasi</h6>
                                            <?php if ($alumni_session): ?>
                                                <div class="p-3 bg-white rounded border">
                                                    <span class="badge badge-success mb-1">Masuk via OTP WhatsApp</span>
                                                    <h6 class="font-weight-bold text-primary mb-1"><?= htmlspecialchars($alumni_session->nama_lengkap, ENT_QUOTES, 'UTF-8') ?></h6>
                                                    <p class="small text-muted mb-2">Angkatan: <strong><?= htmlspecialchars($alumni_session->tahun_lulus, ENT_QUOTES, 'UTF-8') ?></strong> • WA: <?= htmlspecialchars($alumni_session->no_hp, ENT_QUOTES, 'UTF-8') ?></p>
                                                    <a href="<?= base_url('alumni/logout_alumni') ?>" class="btn btn-xs btn-outline-danger">Keluar Sesi</a>
                                                </div>
                                            <?php else: ?>
                                                <p class="small text-muted mb-3">Lupa NISN/Akun sekolah lama? Masuk atau daftar mandiri cukup dengan Nomor WhatsApp aktif Anda!</p>
                                                <button class="btn btn-success btn-sm btn-block font-weight-bold" data-toggle="modal" data-target="#modalOtpLogin">
                                                    <i class="fab fa-whatsapp mr-1"></i> Masuk / Daftar Cepat (OTP WA)
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Agenda Reuni Terdekat -->
                                    <div class="card shadow-sm border-0 mb-3">
                                        <div class="card-header bg-white font-weight-bold">
                                            <i class="fas fa-calendar-alt text-warning mr-1"></i> Agenda Silaturahmi Terdekat
                                        </div>
                                        <div class="card-body p-0">
                                            <?php if (empty($reuni_list)): ?>
                                                <div class="p-3 text-muted small text-center">Belum ada agenda reuni terdekat.</div>
                                            <?php else: ?>
                                                <ul class="list-group list-group-flush">
                                                    <?php foreach (array_slice($reuni_list, 0, 3) as $r): ?>
                                                        <li class="list-group-item">
                                                            <span class="badge badge-primary float-right"><?= date('d M Y', strtotime($r->tanggal_acara)) ?></span>
                                                            <strong class="d-block text-dark"><?= htmlspecialchars($r->judul_reuni, ENT_QUOTES, 'UTF-8') ?></strong>
                                                            <small class="text-muted d-block"><i class="fas fa-map-marker-alt text-danger mr-1"></i><?= htmlspecialchars($r->lokasi_tempat, ENT_QUOTES, 'UTF-8') ?></small>
                                                            <button class="btn btn-xs btn-outline-warning font-weight-bold mt-2" onclick="bukaModalRsvp(<?= $r->id ?>, '<?= htmlspecialchars(addslashes($r->judul_reuni), ENT_QUOTES, 'UTF-8') ?>')">
                                                                <i class="fas fa-check mr-1"></i> Konfirmasi Hadir (RSVP)
                                                            </button>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 2: PENGURUS UMUM (IKAMA PUSAT) -->
                        <div class="tab-pane fade" id="tab-pengurus" role="tabpanel">
                            <?php if (!empty($organisasi_umum)): ?>
                                <?php $org = $organisasi_umum[0]; ?>
                                <div class="jumbotron bg-light p-4 rounded shadow-sm border mb-4">
                                    <span class="badge badge-primary mb-2">Organisasi Induk Resmi</span>
                                    <h3 class="font-weight-bold text-dark"><?= htmlspecialchars($org->nama_organisasi, ENT_QUOTES, 'UTF-8') ?></h3>
                                    <p class="lead text-secondary mb-2">Masa Bakti: <strong><?= htmlspecialchars($org->periode_bakti, ENT_QUOTES, 'UTF-8') ?></strong></p>
                                    <p class="text-muted small mb-0"><i class="fas fa-quote-left mr-1"></i><?= htmlspecialchars($org->visi_misi, ENT_QUOTES, 'UTF-8') ?></p>
                                </div>

                                <h5 class="font-weight-bold text-dark mb-3"><i class="fas fa-user-tie text-teal mr-2"></i>Susunan Pengurus Pusat Ikatan Alumni</h5>
                                <div class="row">
                                    <?php if (empty($pengurus_umum)): ?>
                                        <div class="col-12 text-muted">Belum ada daftar pengurus yang ditambahkan.</div>
                                    <?php else: ?>
                                        <?php foreach ($pengurus_umum as $pejabat): ?>
                                            <div class="col-md-4 mb-3">
                                                <div class="card h-100 shadow-sm border border-light">
                                                    <div class="card-body">
                                                        <span class="badge badge-light border text-primary mb-1"><?= htmlspecialchars($pejabat->departemen, ENT_QUOTES, 'UTF-8') ?></span>
                                                        <h6 class="font-weight-bold text-dark mb-1"><?= htmlspecialchars($pejabat->nama_pejabat, ENT_QUOTES, 'UTF-8') ?></h6>
                                                        <p class="small text-secondary mb-2"><strong><?= htmlspecialchars($pejabat->jabatan, ENT_QUOTES, 'UTF-8') ?></strong></p>
                                                        <?php if (!empty($pejabat->no_hp)): ?>
                                                            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $pejabat->no_hp) ?>" target="_blank" class="btn btn-xs btn-outline-success">
                                                                <i class="fab fa-whatsapp mr-1"></i> Hubungi Pengurus
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-5 text-muted">Belum ada struktur organisasi umum yang aktif.</div>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 3: PENGURUS ANGKATAN & DIREKTORI -->
                        <div class="tab-pane fade" id="tab-angkatan" role="tabpanel">
                            <div class="alert alert-info border-0 shadow-sm mb-4">
                                <i class="fas fa-info-circle mr-1"></i> <strong>Jejaring Antar Angkatan:</strong> Setiap angkatan memiliki koordinator untuk memudahkan konsolidasi kawan sekelas, pendataan karir/kampus, dan saling berbagi info peluang usaha.
                            </div>
                            <div class="row">
                                <div class="col-12">
                                    <h5 class="font-weight-bold text-dark mb-3"><i class="fas fa-address-book text-success mr-2"></i>Direktori Alumni Terdaftar</h5>
                                    <div class="table-responsive bg-white rounded shadow-sm border">
                                        <table class="table table-hover align-middle mb-0">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th>No</th>
                                                    <th>Nama Lengkap</th>
                                                    <th>Tahun Kelulusan</th>
                                                    <th>Aktivitas Terkini</th>
                                                    <th>Instansi / Kampus / Perusahaan</th>
                                                    <th>Kota / Domisili</th>
                                                    <th>Kontak Silaturahmi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($direktori)): ?>
                                                    <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data alumni di direktori.</td></tr>
                                                <?php else: ?>
                                                    <?php $no = 1; foreach ($direktori as $d): ?>
                                                        <tr>
                                                            <td><?= $no++ ?></td>
                                                            <td><strong><?= htmlspecialchars($d->nama_lengkap, ENT_QUOTES, 'UTF-8') ?></strong></td>
                                                            <td><span class="badge badge-light border font-weight-bold">Angkatan <?= htmlspecialchars($d->tahun_lulus, ENT_QUOTES, 'UTF-8') ?></span></td>
                                                            <td><span class="badge badge-info"><?= ucwords($d->status_kegiatan) ?></span></td>
                                                            <td><?= htmlspecialchars($d->instansi_kampus ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                                                            <td><?= htmlspecialchars($d->kota_domisili ?? 'Indonesia', ENT_QUOTES, 'UTF-8') ?></td>
                                                            <td>
                                                                <?php if (!empty($d->no_hp)): ?>
                                                                    <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $d->no_hp) ?>" target="_blank" class="btn btn-xs btn-outline-success">
                                                                        <i class="fab fa-whatsapp mr-1"></i> WhatsApp
                                                                    </a>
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

                        <!-- TAB 4: REUNI & RSVP -->
                        <div class="tab-pane fade" id="tab-reuni" role="tabpanel">
                            <div class="row">
                                <?php if (empty($reuni_list)): ?>
                                    <div class="col-12 text-center py-5 text-muted">Belum ada jadwal reuni yang dipublikasikan.</div>
                                <?php else: ?>
                                    <?php foreach ($reuni_list as $r): ?>
                                        <div class="col-md-6 mb-4">
                                            <div class="card h-100 shadow-sm border border-light rounded-lg">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                                        <span class="badge badge-warning text-dark font-weight-bold"><?= ucwords(str_replace('_', ' ', $r->skala)) ?></span>
                                                        <span class="badge badge-light border"><i class="far fa-calendar-alt mr-1"></i><?= date('d M Y', strtotime($r->tanggal_acara)) ?></span>
                                                    </div>
                                                    <h5 class="card-title font-weight-bold text-dark mb-2"><?= htmlspecialchars($r->judul_reuni, ENT_QUOTES, 'UTF-8') ?></h5>
                                                    <p class="text-muted small mb-2"><i class="fas fa-clock mr-1 text-teal"></i><?= htmlspecialchars($r->waktu_acara, ENT_QUOTES, 'UTF-8') ?></p>
                                                    <p class="text-muted small mb-2"><i class="fas fa-map-marker-alt mr-1 text-danger"></i><strong><?= htmlspecialchars($r->lokasi_tempat, ENT_QUOTES, 'UTF-8') ?></strong></p>
                                                    <p class="text-dark small mb-3" style="line-height: 1.6;"><?= htmlspecialchars($r->deskripsi_acara, ENT_QUOTES, 'UTF-8') ?></p>
                                                    
                                                    <div class="d-flex justify-content-between align-items-center border-top pt-3">
                                                        <span class="font-weight-bold text-primary">Biaya: <?= ($r->biaya_kontribusi > 0) ? 'Rp ' . number_format($r->biaya_kontribusi) : 'Gratis' ?></span>
                                                        <button class="btn btn-sm btn-primary font-weight-bold" onclick="bukaModalRsvp(<?= $r->id ?>, '<?= htmlspecialchars(addslashes($r->judul_reuni), ENT_QUOTES, 'UTF-8') ?>')">
                                                            <i class="fas fa-check-circle mr-1"></i> Konfirmasi Kehadiran
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Modal Postingan Baru -->
<div class="modal fade" id="modalPost" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <form id="formPostForum">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-edit mr-2"></i>Bagikan Peluang atau Kabar Silaturahmi</h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <?php if (!$alumni_session && !$this->currentUser): ?>
                        <div class="row">
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold small">Nama Anda *</label>
                                <input type="text" name="nama_tamu" class="form-control" placeholder="Contoh: Muhammad Ihsan" required>
                            </div>
                            <div class="col-md-6 form-group">
                                <label class="font-weight-bold small">Tahun Kelulusan / Angkatan *</label>
                                <input type="text" name="angkatan_tamu" class="form-control" placeholder="Contoh: 2012" required>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Kategori Postingan *</label>
                            <select name="kategori" class="form-control" required>
                                <option value="kabar_alumni">Kabar Silaturahmi & Warta Bahagia</option>
                                <option value="loker_karir">Peluang Karir, Lowongan Kerja & Usaha</option>
                                <option value="baksos_donasi">Bakti Sosial & Bantuan / Beasiswa Santri</option>
                                <option value="diskusi_santai">Diskusi Santai & Temu Kangen</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Judul Postingan *</label>
                            <input type="text" name="judul" class="form-control" placeholder="Contoh: Lowongan Staf IT untuk Alumni / Info Beasiswa" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Isi Pesan / Keterangan Lengkap *</label>
                        <textarea name="isi_konten" class="form-control" rows="4" placeholder="Ceritakan detail peluang, kabar, atau hal yang ingin dikoordinasikan..." required></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Nomor WhatsApp Anda (Agar Mudah Dihubungi Peminat)</label>
                            <input type="text" name="kontak_wa_peluang" class="form-control" placeholder="Contoh: 081234567890">
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Link Lampiran Brosur / Berkas (Google Drive)</label>
                            <input type="url" name="link_lampiran_gdrive" class="form-control" placeholder="https://drive.google.com/...">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary btn-sm font-weight-bold"><i class="fas fa-paper-plane mr-1"></i> Publikasikan ke Beranda</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal OTP Login WhatsApp -->
<div class="modal fade" id="modalOtpLogin" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title font-weight-bold"><i class="fab fa-whatsapp mr-2"></i>Masuk Cepat via WhatsApp OTP</h5>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body">
                <div id="step-request-otp">
                    <p class="text-muted small">Cukup masukkan Nama Lengkap, Tahun Angkatan, dan Nomor WhatsApp aktif Anda untuk menerima kode masuk.</p>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nama Lengkap Anda *</label>
                        <input type="text" id="otp_nama" class="form-control" placeholder="Contoh: Ahmad Hidayat">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Tahun Kelulusan / Angkatan *</label>
                        <input type="number" id="otp_angkatan" class="form-control" placeholder="Contoh: 2014">
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nomor WhatsApp Aktif *</label>
                        <input type="text" id="otp_nohp" class="form-control" placeholder="Contoh: 081234567890">
                    </div>
                    <button type="button" class="btn btn-success btn-block font-weight-bold" id="btnKirimOtp">
                        <i class="fab fa-whatsapp mr-1"></i> Kirim Kode OTP ke WhatsApp
                    </button>
                </div>

                <div id="step-verify-otp" style="display:none;">
                    <div class="alert alert-light border small text-dark mb-3">
                        Kode 6-digit verifikasi telah dikirim ke nomor <strong id="display_clean_phone"></strong>. Silakan periksa chat WhatsApp Anda.
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Masukkan 6-Digit Kode OTP *</label>
                        <input type="text" id="otp_input_code" class="form-control text-center font-weight-bold" style="font-size: 24px; letter-spacing: 5px;" maxlength="6" placeholder="______">
                    </div>
                    <button type="button" class="btn btn-primary btn-block font-weight-bold" id="btnVerifikasiOtp">
                        <i class="fas fa-sign-in-alt mr-1"></i> Verifikasi & Masuk
                    </button>
                    <button type="button" class="btn btn-link btn-block btn-sm text-muted mt-2" onclick="kembaliKeInputOtp()">Ubah Nomor WhatsApp</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal RSVP Reuni -->
<div class="modal fade" id="modalRsvp" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <form id="formRsvp">
            <input type="hidden" name="id_reuni" id="rsvp_id_reuni">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
            <div class="modal-content">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title font-weight-bold"><i class="fas fa-glass-cheers mr-2"></i>Konfirmasi Hadir Reuni</h5>
                    <button type="button" class="close text-dark" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-2">Acara: <strong id="rsvp_judul_reuni" class="text-dark"></strong></p>
                    <div class="form-group">
                        <label class="font-weight-bold small">Nama Peserta *</label>
                        <input type="text" name="nama_peserta" class="form-control" value="<?= $alumni_session ? htmlspecialchars($alumni_session->nama_lengkap) : '' ?>" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Tahun Angkatan *</label>
                            <input type="text" name="tahun_angkatan" class="form-control" value="<?= $alumni_session ? htmlspecialchars($alumni_session->tahun_lulus) : '' ?>" required>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Nomor WhatsApp *</label>
                            <input type="text" name="no_hp" class="form-control" value="<?= $alumni_session ? htmlspecialchars($alumni_session->no_hp) : '' ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Status Kehadiran</label>
                            <select name="status_kehadiran" class="form-control">
                                <option value="hadir">Insya Allah Hadir</option>
                                <option value="ragu">Masih Ragu / Menyesuaikan</option>
                                <option value="tidak_hadir">Belum Bisa Hadir</option>
                            </select>
                        </div>
                        <div class="col-md-6 form-group">
                            <label class="font-weight-bold small">Jumlah Hadir (Orang)</label>
                            <input type="number" name="jumlah_orang" class="form-control" value="1" min="1" max="10">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="font-weight-bold small">Pesan / Harapan Temu Kangen</label>
                        <textarea name="pesan_kesan" class="form-control" rows="2" placeholder="Tuliskan sapaan untuk kawan-kawan seangkatan"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-warning btn-sm font-weight-bold"><i class="fas fa-save mr-1"></i> Simpan Konfirmasi</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Form Post Forum
    const formPostForum = document.getElementById('formPostForum');
    if (formPostForum) {
        formPostForum.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(formPostForum);
            fetch('<?= base_url("alumni/post_forum") ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status) {
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message || 'Gagal memposting.');
                }
            })
            .catch(err => alert('Terjadi kendala jaringan.'));
        });
    }

    // Form RSVP Reuni
    const formRsvp = document.getElementById('formRsvp');
    if (formRsvp) {
        formRsvp.addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(formRsvp);
            fetch('<?= base_url("alumni/submit_rsvp") ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status) {
                    alert(data.message);
                    $('#modalRsvp').modal('hide');
                } else {
                    alert(data.message || 'Gagal menyimpan konfirmasi.');
                }
            })
            .catch(err => alert('Terjadi kendala jaringan.'));
        });
    }

    // Alur OTP WhatsApp
    const btnKirimOtp = document.getElementById('btnKirimOtp');
    if (btnKirimOtp) {
        btnKirimOtp.addEventListener('click', function() {
            const noHp = document.getElementById('otp_nohp').value.trim();
            const nama = document.getElementById('otp_nama').value.trim();
            const angkatan = document.getElementById('otp_angkatan').value.trim();

            if (!noHp) {
                alert('Silakan masukkan nomor WhatsApp Anda.');
                return;
            }

            btnKirimOtp.disabled = true;
            btnKirimOtp.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Mengirim OTP...';

            const payload = new FormData();
            payload.append('no_hp', noHp);
            payload.append('nama', nama);
            payload.append('tahun_lulus', angkatan);
            payload.append('<?= $this->security->get_csrf_token_name(); ?>', '<?= $this->security->get_csrf_hash(); ?>');

            fetch('<?= base_url("alumni/request_otp") ?>', {
                method: 'POST',
                body: payload
            })
            .then(res => res.json())
            .then(data => {
                btnKirimOtp.disabled = false;
                btnKirimOtp.innerHTML = '<i class="fab fa-whatsapp mr-1"></i> Kirim Kode OTP ke WhatsApp';
                if (data.status) {
                    document.getElementById('step-request-otp').style.display = 'none';
                    document.getElementById('step-verify-otp').style.display = 'block';
                    document.getElementById('display_clean_phone').innerText = data.clean_phone;
                    if (data.otp_debug) {
                        console.log('OTP Debug Code:', data.otp_debug);
                    }
                } else {
                    alert(data.message || 'Gagal mengirim OTP.');
                }
            })
            .catch(err => {
                btnKirimOtp.disabled = false;
                btnKirimOtp.innerHTML = '<i class="fab fa-whatsapp mr-1"></i> Kirim Kode OTP ke WhatsApp';
                alert('Terjadi kesalahan jaringan.');
            });
        });
    }

    const btnVerifikasiOtp = document.getElementById('btnVerifikasiOtp');
    if (btnVerifikasiOtp) {
        btnVerifikasiOtp.addEventListener('click', function() {
            const noHp = document.getElementById('otp_nohp').value.trim();
            const otpCode = document.getElementById('otp_input_code').value.trim();
            const nama = document.getElementById('otp_nama').value.trim();
            const angkatan = document.getElementById('otp_angkatan').value.trim();

            if (!otpCode || otpCode.length < 6) {
                alert('Masukkan 6-digit kode OTP dengan benar.');
                return;
            }

            btnVerifikasiOtp.disabled = true;
            btnVerifikasiOtp.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memvalidasi...';

            const payload = new FormData();
            payload.append('no_hp', noHp);
            payload.append('otp_code', otpCode);
            payload.append('nama', nama);
            payload.append('tahun_lulus', angkatan);
            payload.append('<?= $this->security->get_csrf_token_name(); ?>', '<?= $this->security->get_csrf_hash(); ?>');

            fetch('<?= base_url("alumni/verify_otp") ?>', {
                method: 'POST',
                body: payload
            })
            .then(res => res.json())
            .then(data => {
                btnVerifikasiOtp.disabled = false;
                btnVerifikasiOtp.innerHTML = '<i class="fas fa-sign-in-alt mr-1"></i> Verifikasi & Masuk';
                if (data.status) {
                    alert(data.message);
                    window.location.reload();
                } else {
                    alert(data.message || 'Verifikasi gagal.');
                }
            })
            .catch(err => {
                btnVerifikasiOtp.disabled = false;
                btnVerifikasiOtp.innerHTML = '<i class="fas fa-sign-in-alt mr-1"></i> Verifikasi & Masuk';
                alert('Terjadi kesalahan jaringan.');
            });
        });
    }
});

function kembaliKeInputOtp() {
    document.getElementById('step-request-otp').style.display = 'block';
    document.getElementById('step-verify-otp').style.display = 'none';
}

function bukaModalRsvp(idReuni, judul) {
    document.getElementById('rsvp_id_reuni').value = idReuni;
    document.getElementById('rsvp_judul_reuni').innerText = judul;
    $('#modalRsvp').modal('show');
}

function sukaPost(idPost) {
    const payload = new FormData();
    payload.append('id_post', idPost);
    payload.append('<?= $this->security->get_csrf_token_name(); ?>', '<?= $this->security->get_csrf_hash(); ?>');

    fetch('<?= base_url("alumni/suka_post") ?>', {
        method: 'POST',
        body: payload
    })
    .then(res => res.json())
    .then(data => {
        if (data.status) {
            document.getElementById('like-count-' + idPost).innerText = data.total_suka;
        }
    });
}

function kirimKomentar(idPost) {
    const input = document.getElementById('input-komen-' + idPost);
    const komentar = input.value.trim();
    if (!komentar) return;

    const payload = new FormData();
    payload.append('id_post', idPost);
    payload.append('isi_komentar', komentar);
    payload.append('<?= $this->security->get_csrf_token_name(); ?>', '<?= $this->security->get_csrf_hash(); ?>');

    fetch('<?= base_url("alumni/kirim_komentar") ?>', {
        method: 'POST',
        body: payload
    })
    .then(res => res.json())
    .then(data => {
        if (data.status) {
            alert('Komentar berhasil dikirim.');
            window.location.reload();
        } else {
            alert(data.message || 'Gagal mengirim komentar.');
        }
    });
}
</script>
