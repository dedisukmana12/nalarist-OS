<div class="content-wrapper bg-light pt-4">
    <section class="content-header">
        <div class="container-fluid">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
                <div>
                    <h1 class="h3 font-weight-bold text-dark mb-1">
                        <i class="fas fa-globe text-success mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="mt-2 mt-sm-0 d-flex gap-2">
                    <a href="<?= base_url('portal') ?>" target="_blank" class="btn btn-outline-success btn-sm font-weight-bold shadow-sm">
                        <i class="fas fa-external-link-alt mr-1"></i> Pratinjau Website Publik &rarr;
                    </a>
                </div>
            </div>

            <!-- Operational Insights Pill -->
            <div class="alert alert-light border shadow-sm rounded-lg d-flex flex-wrap align-items-center justify-content-between py-2 px-3 mb-3">
                <div class="d-flex align-items-center">
                    <span class="badge badge-success px-2 py-1 mr-2"><i class="fas fa-shield-alt mr-1"></i> Data Internal Aktif</span>
                    <span class="small text-dark font-weight-600">
                        <?= html_escape($school_ctx['nama_sekolah']) ?> &bull; Kepala: <?= html_escape($school_ctx['kepala_sekolah']) ?> &bull; <?= (int)$school_ctx['total_siswa'] ?> Siswa &bull; <?= (int)$school_ctx['total_guru'] ?> Guru
                    </span>
                </div>
                <div class="small text-muted mt-1 mt-md-0">
                    <i class="fas fa-sparkles text-warning mr-1"></i> AI Copilot aktif membaca data internal madrasah
                </div>
            </div>

            <?= $this->session->flashdata('pesan') ?>

            <!-- Navigation Tabs -->
            <ul class="nav nav-pills mb-4 bg-white p-2 rounded-lg shadow-sm border">
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'general' ? 'active bg-success' : 'text-dark' ?> font-weight-600" href="<?= base_url('webprofile?tab=general') ?>">
                        <i class="fas fa-sliders-h mr-1"></i> Beranda & Hero
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'sections' ? 'active bg-success' : 'text-dark' ?> font-weight-600" href="<?= base_url('webprofile?tab=sections') ?>">
                        <i class="fas fa-cubes mr-1"></i> Blok Khas & Program Unggulan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'posts' ? 'active bg-success' : 'text-dark' ?> font-weight-600" href="<?= base_url('webprofile?tab=posts') ?>">
                        <i class="fas fa-newspaper mr-1"></i> Berita & Artikel
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?= $tab === 'seo' ? 'active bg-success' : 'text-dark' ?> font-weight-600" href="<?= base_url('webprofile?tab=seo') ?>">
                        <i class="fas fa-search mr-1"></i> Optimasi SEO Google
                    </a>
                </li>
            </ul>
        </div>
    </section>

    <section class="content pb-5">
        <div class="container-fluid">

            <?php if ($tab === 'general'): ?>
            <!-- TAB 1: GENERAL & HERO -->
            <?= form_open('webprofile/save_config', ['id' => 'formGeneral']) ?>
            <input type="hidden" name="current_tab" value="general">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Hero Section Setup -->
                    <div class="card shadow-sm border-0 rounded-lg mb-4">
                        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-bullhorn text-success mr-2"></i> Hero Banner & Tagline Utama</h6>
                            <button type="button" class="btn btn-outline-primary btn-xs font-weight-bold" onclick="openAiCopilot('hero_headline', '')">
                                <i class="fas fa-magic mr-1"></i> Rekomendasikan via AI
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="small font-weight-bold">Badge Kicker (Label Mini di Atas Judul)</label>
                                <input type="text" name="hero_badge" class="form-control" value="<?= html_escape($cfg->hero_badge) ?>" placeholder="Contoh: Penerimaan Santri Baru (PPDB) 2026/2027">
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold">Headline Judul Besar Web Profil</label>
                                <input type="text" id="inputHeadline" name="hero_headline" class="form-control form-control-lg font-weight-bold" value="<?= html_escape($cfg->hero_headline) ?>" placeholder="Wujudkan Potensi Terbaik Putra-Putri Anda...">
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold">Sub-headline / Penjelasan Singkat</label>
                                <textarea id="inputSubheadline" name="hero_subheadline" rows="3" class="form-control" placeholder="Pendidikan holistik dengan bimbingan Timur Tengah, sains modern, dan akhlak mulia..."><?= html_escape($cfg->hero_subheadline) ?></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label class="small font-weight-bold">Teks Tombol Aksi Utama (CTA)</label>
                                    <input type="text" name="hero_cta_text" class="form-control" value="<?= html_escape($cfg->hero_cta_text) ?>" placeholder="Daftar PPDB Sekarang">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label class="small font-weight-bold">Tujuan Link Tombol Aksi</label>
                                    <input type="text" name="hero_cta_url" class="form-control" value="<?= html_escape($cfg->hero_cta_url) ?>" placeholder="https://... atau #ppdb">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sambutan Kepala Sekolah -->
                    <div class="card shadow-sm border-0 rounded-lg mb-4">
                        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-user-tie text-success mr-2"></i> Sambutan Resmi Kepala Madrasah / Sekolah</h6>
                            <button type="button" class="btn btn-outline-primary btn-xs font-weight-bold" onclick="openAiCopilot('sambutan_kepsek', '')">
                                <i class="fas fa-magic mr-1"></i> Tulis Sambutan via AI
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label class="small font-weight-bold">Nama Kepala Sekolah (Beserta Gelar)</label>
                                    <input type="text" name="nama_kepala" class="form-control" value="<?= html_escape($cfg->nama_kepala ?: $school_ctx['kepala_sekolah']) ?>">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label class="small font-weight-bold">Link Foto Kepala Sekolah (Google Drive / URL)</label>
                                    <input type="text" name="foto_kepala" class="form-control" value="<?= html_escape($cfg->foto_kepala) ?>" placeholder="https://drive.google.com/file/d/...">
                                </div>
                            </div>
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold">Naskah Sambutan</label>
                                <textarea id="inputSambutan" name="sambutan_kepala" rows="6" class="form-control" placeholder="Tuliskan kata sambutan untuk pengunjung website..."><?= html_escape($cfg->sambutan_kepala) ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Tentang Sekolah & Visi Misi -->
                    <div class="card shadow-sm border-0 rounded-lg mb-4">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-info-circle text-success mr-2"></i> Profil Singkat Lembaga</h6>
                        </div>
                        <div class="card-body">
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold">Deskripsi Ringkas Tentang Sekolah</label>
                                <textarea name="about_text" rows="4" class="form-control"><?= html_escape($cfg->about_text) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <!-- Cloud Storage & Media Integration -->
                    <div class="card shadow-sm border-0 rounded-lg mb-4 border-left-success">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fab fa-google-drive text-warning mr-2"></i> Media Cloud (Bebas Beban Server)</h6>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="small font-weight-bold">Link Brosur PPDB (Google Drive PDF)</label>
                                <input type="text" name="gdrive_brochure_url" class="form-control form-control-sm" value="<?= html_escape($cfg->gdrive_brochure_url) ?>" placeholder="https://drive.google.com/file/d/...">
                                <span class="text-muted text-xs">Pengunjung dapat mengunduh langsung dari Drive tanpa membebani bandwidth VPS.</span>
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold">Video Profil Sekolah (YouTube)</label>
                                <input type="text" name="video_profil_url" class="form-control form-control-sm" value="<?= html_escape($cfg->video_profil_url) ?>" placeholder="https://www.youtube.com/watch?v=...">
                            </div>
                            <div class="form-group mb-0">
                                <label class="small font-weight-bold">Link Foto Slider (Google Drive, pisahkan koma)</label>
                                <textarea name="banner_drive_urls" rows="3" class="form-control form-control-sm" placeholder="https://drive.google.com/file/d/AAA/view, https://..."><?= html_escape($cfg->banner_drive_urls) ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Visual & Status -->
                    <div class="card shadow-sm border-0 rounded-lg mb-4">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-palette text-info mr-2"></i> Identitas Visual</h6>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="small font-weight-bold">Warna Aksen Utama</label>
                                <div class="input-group">
                                    <input type="color" name="primary_color" class="form-control form-control-color" value="<?= html_escape($cfg->primary_color ?: '#059669') ?>" style="max-width: 50px;">
                                    <input type="text" class="form-control font-weight-bold" value="<?= html_escape($cfg->primary_color ?: '#059669') ?>" readonly>
                                </div>
                                <span class="text-muted text-xs">Rekomendasi: Hijau Emerald (#059669) untuk Madrasah, Biru Navy (#0284c7) untuk SMK/SMA.</span>
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold">Status Website Publik</label>
                                <select name="is_active" class="form-control">
                                    <option value="1" <?= $cfg->is_active ? 'selected' : '' ?>>Aktif (Bisa Diakses Publik)</option>
                                    <option value="0" <?= !$cfg->is_active ? 'selected' : '' ?>>Nonaktif (Sedang Pemeliharaan)</option>
                                </select>
                            </div>
                            <button type="submit" class="btn btn-success btn-block font-weight-bold shadow-sm">
                                <i class="fas fa-save mr-1"></i> Simpan Pengaturan Beranda
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <?= form_close() ?>

            <?php elseif ($tab === 'sections'): ?>
            <!-- TAB 2: MODULAR SECTIONS BUILDER -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="font-weight-bold text-dark mb-0"><i class="fas fa-cubes text-success mr-2"></i> Blok Seksi & Program Unggulan Bebas Rancang</h5>
                <button type="button" class="btn btn-success btn-sm font-weight-bold" data-toggle="modal" data-target="#modalAddSection">
                    <i class="fas fa-plus mr-1"></i> Tambah Blok Seksi Baru
                </button>
            </div>

            <?php foreach ($sections as $sec): ?>
            <div class="card shadow-sm border-0 rounded-lg mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between">
                    <div>
                        <span class="badge badge-primary px-2 py-1 mr-2"><?= strtoupper($sec->section_type) ?></span>
                        <strong class="text-dark h6 font-weight-bold mb-0"><?= html_escape($sec->title) ?></strong>
                        <?php if ($sec->subtitle): ?>
                            <small class="text-muted ml-2">&bull; <?= html_escape($sec->subtitle) ?></small>
                        <?php endif; ?>
                    </div>
                    <div class="mt-2 mt-sm-0">
                        <button type="button" class="btn btn-outline-success btn-xs font-weight-bold mr-1" onclick="openAddSecItemModal(<?= $sec->id ?>, '<?= html_escape($sec->title) ?>')">
                            <i class="fas fa-plus mr-1"></i> Tambah Item
                        </button>
                        <a href="<?= base_url('webprofile/delete_section/' . $sec->id) ?>" class="btn btn-outline-danger btn-xs" onclick="return confirm('Hapus blok seksi ini beserta seluruh item di dalamnya?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <?php if (empty($sec->items)): ?>
                        <div class="text-center py-4 text-muted small">
                            <i class="fas fa-inbox fa-2x mb-2 text-gray-300 d-block"></i>
                            Belum ada item di blok ini. Klik tombol <strong>+ Tambah Item</strong> untuk menambahkan program khas / data.
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($sec->items as $it): ?>
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100 border rounded-lg shadow-none bg-light p-3 position-relative">
                                    <div class="d-flex align-items-start justify-content-between mb-2">
                                        <div class="d-flex align-items-center">
                                            <div class="bg-white border rounded p-2 text-success mr-2 shadow-xs">
                                                <i class="<?= html_escape($it->icon_class ?: 'fas fa-star') ?> fa-lg"></i>
                                            </div>
                                            <div>
                                                <h6 class="font-weight-bold mb-0 text-dark"><?= html_escape($it->title) ?></h6>
                                                <?php if ($it->badge): ?>
                                                    <span class="badge badge-success text-xxs"><?= html_escape($it->badge) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <a href="<?= base_url('webprofile/delete_section_item/' . $it->id) ?>" class="text-danger small ml-2" onclick="return confirm('Hapus item ini?')">
                                            <i class="fas fa-times-circle"></i>
                                        </a>
                                    </div>
                                    <?php if ($it->subtitle): ?>
                                        <div class="small font-weight-600 text-secondary mb-1"><?= html_escape($it->subtitle) ?></div>
                                    <?php endif; ?>
                                    <p class="small text-muted mb-0"><?= nl2br(html_escape($it->content)) ?></p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>

            <?php elseif ($tab === 'posts'): ?>
            <!-- TAB 3: POSTS & ARTIKEL -->
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="font-weight-bold text-dark mb-0"><i class="fas fa-newspaper text-success mr-2"></i> Publikasi Artikel, Opini & Berita Madrasah</h5>
                <button type="button" class="btn btn-success btn-sm font-weight-bold" data-toggle="modal" data-target="#modalAddPost">
                    <i class="fas fa-plus mr-1"></i> Tulis Berita Baru
                </button>
            </div>

            <div class="card shadow-sm border-0 rounded-lg">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light text-muted small font-weight-bold">
                                <tr>
                                    <th style="width: 50px;">No</th>
                                    <th>Judul Artikel & SEO Slug</th>
                                    <th>Kategori</th>
                                    <th>Penulis</th>
                                    <th>Tanggal</th>
                                    <th>Status</th>
                                    <th class="text-right" style="width: 100px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($posts)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted small">
                                        Belum ada artikel publikasi. Klik tombol <strong>+ Tulis Berita Baru</strong> untuk menerbitkan konten.
                                    </td>
                                </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($posts as $p): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <div class="font-weight-bold text-dark"><?= html_escape($p->title) ?></div>
                                            <div class="text-muted text-xs">Slug: <code>/portal/read/<?= html_escape($p->slug) ?></code> &bull; <?= (int)$p->views ?> views</div>
                                        </td>
                                        <td><span class="badge badge-light border"><?= html_escape($p->category) ?></span></td>
                                        <td class="small"><?= html_escape($p->author_name) ?></td>
                                        <td class="small text-muted"><?= date('d M Y', strtotime($p->published_at)) ?></td>
                                        <td>
                                            <span class="badge <?= $p->is_published ? 'badge-success' : 'badge-secondary' ?>">
                                                <?= $p->is_published ? 'Terbit' : 'Draft' ?>
                                            </span>
                                        </td>
                                        <td class="text-right">
                                            <a href="<?= base_url('portal/read/' . $p->slug) ?>" target="_blank" class="btn btn-outline-info btn-xs mr-1"><i class="fas fa-eye"></i></a>
                                            <a href="<?= base_url('webprofile/delete_post/' . $p->id) ?>" class="btn btn-outline-danger btn-xs" onclick="return confirm('Hapus artikel ini?')"><i class="fas fa-trash"></i></a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <?php elseif ($tab === 'seo'): ?>
            <!-- TAB 4: SEO GOOGLE OPTIMIZATION -->
            <?= form_open('webprofile/save_config') ?>
            <input type="hidden" name="current_tab" value="seo">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card shadow-sm border-0 rounded-lg mb-4">
                        <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fas fa-search text-success mr-2"></i> Pengaturan Search Engine Optimization (SEO Google)</h6>
                            <button type="button" class="btn btn-outline-primary btn-xs font-weight-bold" onclick="openAiCopilot('seo_meta', '')">
                                <i class="fas fa-magic mr-1"></i> Optimalkan SEO via AI
                            </button>
                        </div>
                        <div class="card-body">
                            <div class="form-group">
                                <label class="small font-weight-bold">Site Title Resmi (Tampil di Tab Browser & Google Search)</label>
                                <input type="text" id="inputSeoTitle" name="site_title" class="form-control" value="<?= html_escape($cfg->site_title) ?>" placeholder="MA Bojongjati — Madrasah Unggulan & Bimbingan Kairo">
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold">Meta Description (Maks. 160 Karakter Ringkasan di Google)</label>
                                <textarea id="inputSeoDesc" name="seo_description" rows="3" class="form-control" placeholder="Tulis deskripsi memikat yang merangkum keunggulan sekolah..."><?= html_escape($cfg->seo_description) ?></textarea>
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold">Focus Keywords (Kata Kunci Google, pisahkan koma)</label>
                                <input type="text" id="inputSeoKeywords" name="seo_keywords" class="form-control" value="<?= html_escape($cfg->seo_keywords) ?>" placeholder="MA Bojongjati, PPDB MA Bojongjati, madrasah cianjur, sekolah bimbingan mesir">
                            </div>
                            <div class="form-group">
                                <label class="small font-weight-bold">OpenGraph Share Image URL (Muncul saat Link Dishare ke WA/FB)</label>
                                <input type="text" name="og_image_url" class="form-control" value="<?= html_escape($cfg->og_image_url) ?>" placeholder="https://drive.google.com/file/d/... atau https://...">
                            </div>
                            <button type="submit" class="btn btn-success font-weight-bold shadow-sm">
                                <i class="fas fa-save mr-1"></i> Simpan Optimasi SEO
                            </button>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <!-- Google Preview Snippet Simulation -->
                    <div class="card shadow-sm border-0 rounded-lg mb-4">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h6 class="m-0 font-weight-bold text-dark"><i class="fab fa-google text-danger mr-2"></i> Simulasi Tampilan di Google</h6>
                        </div>
                        <div class="card-body p-3 bg-white">
                            <div class="p-3 border rounded-lg bg-white" style="font-family: Arial, sans-serif;">
                                <div class="text-muted small mb-1" style="font-size: 0.75rem;">
                                    <?= base_url() ?> &rsaquo; portal
                                </div>
                                <div class="text-primary font-weight-bold mb-1" style="font-size: 1.05rem; line-height: 1.3;">
                                    <?= html_escape($cfg->site_title ?: $school_ctx['nama_sekolah']) ?>
                                </div>
                                <div class="text-dark small" style="font-size: 0.8rem; line-height: 1.4;">
                                    <?= html_escape($cfg->seo_description ?: 'Portal resmi ' . $school_ctx['nama_sekolah'] . '. Informasi pendaftaran santri baru, program bimbingan studi internasional, tahfidz, dan prestasi madrasah.') ?>
                                </div>
                            </div>
                            <div class="mt-3 small text-muted">
                                <i class="fas fa-check-circle text-success mr-1"></i> Standar JSON-LD EducationalOrganization aktif.
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?= form_close() ?>
            <?php endif; ?>

        </div>
    </section>
</div>

<!-- MODAL: ADD SECTION -->
<div class="modal fade" id="modalAddSection" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg">
            <?= form_open('webprofile/save_section') ?>
            <div class="modal-header bg-success text-white py-3">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-cubes mr-2"></i> Tambah Blok Seksi Baru</h6>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <div class="form-group">
                    <label class="small font-weight-bold">Tipe Blok Seksi</label>
                    <select name="section_type" class="form-control" required>
                        <option value="signature_program">Program Unggulan Khas (Signature Program)</option>
                        <option value="dudi_partners">Kemitraan Industri / Kampus (DU/DI & Mitra)</option>
                        <option value="counter_stats">Statistik & Indikator Prestasi Sekolah</option>
                        <option value="gallery_drive">Galeri Foto Kegiatan (Google Drive)</option>
                        <option value="downloads">Pusat Download Dokumen & Brosur</option>
                        <option value="faq">Tanya Jawab Seputar Sekolah (FAQ)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Judul Seksi</label>
                    <input type="text" name="title" class="form-control" placeholder="Contoh: Kemitraan Dunia Usaha & Industri (DU/DI)" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Sub-judul / Penjelasan Singkat</label>
                    <input type="text" name="subtitle" class="form-control" placeholder="Contoh: Bekerja sama dengan 20+ perusahaan terkemuka">
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Badge Label</label>
                    <input type="text" name="badge" class="form-control" placeholder="Contoh: Kolaborasi Unggulan">
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm font-weight-bold">Simpan Seksi</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- MODAL: ADD SECTION ITEM -->
<div class="modal fade" id="modalAddSecItem" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg">
            <?= form_open('webprofile/save_section_item') ?>
            <input type="hidden" id="itemSecId" name="section_id" value="">
            <div class="modal-header bg-success text-white py-3">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-plus-circle mr-2"></i> Tambah Item pada: <span id="itemSecTitle"></span></h6>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <div class="form-group">
                    <label class="small font-weight-bold">Nama Program / Judul Item</label>
                    <input type="text" id="itemTitle" name="title" class="form-control" placeholder="Contoh: Program Bimbingan Al-Azhar Kairo" required>
                </div>
                <div class="form-group">
                    <label class="small font-weight-bold">Sub-judul / Target Capaian</label>
                    <input type="text" name="subtitle" class="form-control" placeholder="Contoh: Persiapan Bahasa Arab & Kitab Turats">
                </div>
                <div class="form-group">
                    <div class="d-flex justify-content-between align-items-center">
                        <label class="small font-weight-bold mb-1">Deskripsi Narasi</label>
                        <button type="button" class="btn btn-link btn-xs text-primary p-0" onclick="aiFillItemDescription()">
                            <i class="fas fa-magic mr-1"></i> Narasi Otomatis via AI
                        </button>
                    </div>
                    <textarea id="itemContent" name="content" rows="4" class="form-control" placeholder="Jelaskan keistimewaan program ini..."></textarea>
                </div>
                <div class="row">
                    <div class="col-6 form-group">
                        <label class="small font-weight-bold">Ikon (FontAwesome)</label>
                        <input type="text" name="icon_class" class="form-control form-control-sm" value="fas fa-star" placeholder="fas fa-star">
                    </div>
                    <div class="col-6 form-group">
                        <label class="small font-weight-bold">Badge Mini</label>
                        <input type="text" name="badge" class="form-control form-control-sm" placeholder="Internasional / Unggulan">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm font-weight-bold">Simpan Item</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- MODAL: ADD POST -->
<div class="modal fade" id="modalAddPost" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg">
            <?= form_open('webprofile/save_post') ?>
            <div class="modal-header bg-success text-white py-3">
                <h6 class="modal-title font-weight-bold"><i class="fas fa-feather-alt mr-2"></i> Tulis Berita / Artikel Baru</h6>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <div class="form-group">
                    <label class="small font-weight-bold">Judul Artikel</label>
                    <input type="text" id="postTitle" name="title" class="form-control font-weight-bold" placeholder="Judul berita yang informatif dan menarik..." required>
                </div>
                <div class="row">
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Kategori</label>
                        <select name="category" class="form-control">
                            <option value="Berita">Berita Madrasah</option>
                            <option value="Prestasi">Prestasi Santri</option>
                            <option value="Opini">Opini Guru & Asatidz</option>
                            <option value="Kegiatan">Dokumentasi Kegiatan</option>
                        </select>
                    </div>
                    <div class="col-md-6 form-group">
                        <label class="small font-weight-bold">Link Foto Sampul (Google Drive / URL)</label>
                        <input type="text" name="cover_drive_url" class="form-control" placeholder="https://drive.google.com/file/d/...">
                    </div>
                </div>
                <div class="form-group">
                    <div class="d-flex justify-content-between align-items-center">
                        <label class="small font-weight-bold mb-1">Isi Berita / Artikel</label>
                        <button type="button" class="btn btn-link btn-xs text-primary p-0" onclick="aiFillPostArticle()">
                            <i class="fas fa-magic mr-1"></i> Tulis Draf Artikel Lengkap via AI
                        </button>
                    </div>
                    <textarea id="postContent" name="content" rows="8" class="form-control" placeholder="Tuliskan berita lengkap..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm font-weight-bold">Terbitkan Artikel</button>
            </div>
            <?= form_close() ?>
        </div>
    </div>
</div>

<!-- MODAL: AI COPILOT INTERACTIVE ASSISTANT -->
<div class="modal fade" id="modalAiCopilot" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg rounded-lg">
            <div class="modal-header bg-gradient-primary text-white py-3" style="background: linear-gradient(135deg, #059669 0%, #0f766e 100%);">
                <h6 class="modal-title font-weight-bold text-white"><i class="fas fa-sparkles mr-2"></i> AI Copilot — Konten Berbasis Internal</h6>
                <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" id="aiType" value="">
                <div class="form-group">
                    <label class="small font-weight-bold">Konteks / Catatan Tambahan (Opsional):</label>
                    <textarea id="aiPromptInput" rows="2" class="form-control form-control-sm" placeholder="Misal: Tambahkan fokus pada pembinaan adab santri dan target tahfidz..."></textarea>
                </div>
                <button type="button" id="btnRunAi" class="btn btn-success btn-block font-weight-bold mb-3" onclick="executeAiGeneration()">
                    <i class="fas fa-magic mr-1"></i> Jalankan Pembuatan Konten AI
                </button>
                <div id="aiLoading" class="text-center py-3 d-none">
                    <div class="spinner-border text-success spinner-border-sm mr-2" role="status"></div>
                    <span class="small text-muted">AI sedang membaca data internal dan menyusun naskah...</span>
                </div>
                <div class="form-group mb-0">
                    <label class="small font-weight-bold">Hasil Naskah AI:</label>
                    <textarea id="aiResultArea" rows="7" class="form-control small bg-light" readonly></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light py-2">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Tutup</button>
                <button type="button" class="btn btn-success btn-sm font-weight-bold" onclick="applyAiResult()">
                    <i class="fas fa-check mr-1"></i> Terapkan ke Formulir
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentAiType = '';

function openAiCopilot(type, defaultPrompt) {
    currentAiType = type;
    $('#aiType').val(type);
    $('#aiPromptInput').val(defaultPrompt || '');
    $('#aiResultArea').val('');
    $('#modalAiCopilot').modal('show');
}

function executeAiGeneration() {
    const type = $('#aiType').val();
    const prompt = $('#aiPromptInput').val();
    $('#aiLoading').removeClass('d-none');
    $('#btnRunAi').prop('disabled', true);

    $.ajax({
        url: '<?= base_url('webprofile/generate_ai_content') ?>',
        type: 'POST',
        dataType: 'json',
        data: {
            type: type,
            prompt: prompt,
            nos_csrf_token: '<?= $this->security->get_csrf_hash() ?>'
        },
        success: function(res) {
            $('#aiLoading').addClass('d-none');
            $('#btnRunAi').prop('disabled', false);
            if (res.status) {
                $('#aiResultArea').val(res.result);
            } else {
                alert('Gagal menghasilkan narasi: ' + (res.message || 'Error'));
            }
        },
        error: function() {
            $('#aiLoading').addClass('d-none');
            $('#btnRunAi').prop('disabled', false);
            alert('Koneksi terputus ke server.');
        }
    });
}

function applyAiResult() {
    const text = $('#aiResultArea').val();
    if (!text) return;

    if (currentAiType === 'sambutan_kepsek') {
        $('#inputSambutan').val(text);
    } else if (currentAiType === 'seo_meta') {
        const lines = text.split('\n');
        lines.forEach(l => {
            if (l.includes('SEO Title:')) $('#inputSeoTitle').val(l.replace('SEO Title:', '').trim());
            if (l.includes('Meta Description:')) $('#inputSeoDesc').val(l.replace('Meta Description:', '').trim());
            if (l.includes('Focus Keywords:')) $('#inputSeoKeywords').val(l.replace('Focus Keywords:', '').trim());
        });
    } else if (currentAiType === 'hero_headline') {
        const lines = text.split('\n');
        lines.forEach(l => {
            if (l.includes('Headline:')) $('#inputHeadline').val(l.replace('Headline:', '').trim());
            if (l.includes('Subheadline:')) $('#inputSubheadline').val(l.replace('Subheadline:', '').trim());
        });
    }
    $('#modalAiCopilot').modal('hide');
}

function openAddSecItemModal(secId, secTitle) {
    $('#itemSecId').val(secId);
    $('#itemSecTitle').text(secTitle);
    $('#modalAddSecItem').modal('show');
}

function aiFillItemDescription() {
    const title = $('#itemTitle').val();
    if (!title) {
        alert('Tuliskan nama program terlebih dahulu.');
        return;
    }
    openAiCopilot('program_unggulan', title);
}

function aiFillPostArticle() {
    const title = $('#postTitle').val();
    if (!title) {
        alert('Tuliskan judul berita terlebih dahulu.');
        return;
    }
    openAiCopilot('artikel_berita', title);
}
</script>
