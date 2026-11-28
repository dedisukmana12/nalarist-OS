<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2 align-items-center">
                <div class="col-sm-6">
                    <h1 class="m-0 text-dark font-weight-bold" style="letter-spacing: -0.5px;">
                        <?= nos_icon('sparkles', 24, 'text-teal mr-2') ?><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0 mt-1"><?= html_escape($subjudul) ?></p>
                </div>
                <div class="col-sm-6 text-sm-right mt-2 mt-sm-0">
                    <span class="badge badge-light border px-3 py-2 mr-2" title="Provider AI aktif saat ini">
                        <i class="fas fa-microchip text-primary mr-1"></i> <?= html_escape($ai_provider_lbl) ?> (<?= html_escape($ai_model) ?>)
                    </span>
                    <a href="<?= base_url('app/ai-studio') ?>" class="btn btn-outline-teal btn-sm mr-1">
                        <i class="fas fa-bolt mr-1"></i> Tampilan Modern
                    </a>
                    <a href="<?= base_url('aistudio/proyek') ?>" class="btn btn-teal btn-sm shadow-sm">
                        <i class="fas fa-plus-circle mr-1"></i> Buat Paket Ajar Baru
                    </a>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">

            <!-- Banner Guiderail Resmi 2025/2026 -->
            <div class="alert alert-light border-teal shadow-sm mb-4" style="border-left: 4px solid #00897b; background: #f0fdfa;">
                <div class="d-flex align-items-center justify-content-between flex-wrap">
                    <div class="d-flex align-items-center mb-2 mb-md-0">
                        <div class="mr-3 text-teal">
                            <?= nos_icon('shield', 32) ?>
                        </div>
                        <div>
                            <div class="font-weight-bold text-dark" style="font-size: 0.95rem;">
                                Pengamanan Pedagogis & Guiderail Regulasi Mutakhir (2025/2026) Aktif
                            </div>
                            <div class="text-muted small">
                                Seluruh generator terkunci pada <strong>BSKAP No. 046/H/KR/2025</strong> (CP Baru), Standar <strong>8 Dimensi Profil Lulusan (8DPL)</strong> sesuai Permendikdasmen No. 10/2025, dan pendekatan <strong>Deep Learning</strong>.
                            </div>
                        </div>
                    </div>
                    <div>
                        <span class="badge badge-success px-2 py-1"><i class="fas fa-check-circle mr-1"></i> Anti-Halusinasi KBA</span>
                    </div>
                </div>
            </div>

            <!-- Kartu Statistik -->
            <div class="row">
                <div class="col-6 col-lg-3">
                    <div class="small-box bg-white border shadow-sm rounded-lg p-3">
                        <div class="inner">
                            <h3 class="font-weight-bold text-teal mb-1"><?= (int)$stats['total_proyek'] ?></h3>
                            <p class="text-muted text-uppercase font-weight-bold small mb-0">Total Proyek Ajar</p>
                        </div>
                        <div class="icon text-muted opacity-25" style="top: 15px; right: 15px; position: absolute;">
                            <?= nos_icon('layers', 42) ?>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="small-box bg-white border shadow-sm rounded-lg p-3">
                        <div class="inner">
                            <h3 class="font-weight-bold text-primary mb-1"><?= (int)$stats['total_slide'] ?></h3>
                            <p class="text-muted text-uppercase font-weight-bold small mb-0">Slide Presentasi (PPTX)</p>
                        </div>
                        <div class="icon text-muted opacity-25" style="top: 15px; right: 15px; position: absolute;">
                            <?= nos_icon('file-text', 42) ?>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="small-box bg-white border shadow-sm rounded-lg p-3">
                        <div class="inner">
                            <h3 class="font-weight-bold text-purple mb-1" style="color: #6f42c1;"><?= (int)$stats['total_gambar'] ?></h3>
                            <p class="text-muted text-uppercase font-weight-bold small mb-0">Gambar & Diagram</p>
                        </div>
                        <div class="icon text-muted opacity-25" style="top: 15px; right: 15px; position: absolute;">
                            <?= nos_icon('image', 42) ?>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <div class="small-box bg-white border shadow-sm rounded-lg p-3">
                        <div class="inner">
                            <h3 class="font-weight-bold text-success mb-1"><?= (int)$stats['total_terbit'] ?></h3>
                            <p class="text-muted text-uppercase font-weight-bold small mb-0">Terbit ke Siswa</p>
                        </div>
                        <div class="icon text-muted opacity-25" style="top: 15px; right: 15px; position: absolute;">
                            <?= nos_icon('award', 42) ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pusat Aksi Cepat Guru (Quick Studio Actions) -->
            <div class="row mt-2">
                <div class="col-12">
                    <h5 class="font-weight-bold text-dark mb-3">
                        <?= nos_icon('activity', 18, 'text-primary mr-1') ?> Pilihan Generator Media & Perangkat Ajar
                    </h5>
                </div>

                <!-- Card 1: Slide PPTX -->
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border shadow-sm rounded-lg hover-shadow transition">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-center mb-3">
                                <div class="p-3 rounded-circle bg-light-primary text-primary mr-3" style="background: #e8f0fe; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                                    <?= nos_icon('file-text', 26) ?>
                                </div>
                                <div>
                                    <h6 class="font-weight-bold text-dark mb-0">Paket Slide Presentasi</h6>
                                    <span class="badge badge-primary font-weight-normal">Format .pptx Asli</span>
                                </div>
                            </div>
                            <p class="text-muted small flex-grow-1">
                                Hasilkan paket bahan tayang kelas 8-12 slide lengkap dengan tujuan pembelajaran, poin konsep, studi kasus interaktif, speaker notes, dan template sekolah siap pakai.
                            </p>
                            <a href="<?= base_url('aistudio/slide') ?>" class="btn btn-outline-primary btn-block font-weight-bold mt-2">
                                <i class="fas fa-magic mr-1"></i> Buka Generator Slide
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Visual & Gambar -->
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border shadow-sm rounded-lg hover-shadow transition">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-center mb-3">
                                <div class="p-3 rounded-circle text-purple mr-3" style="background: #f3e8ff; color: #7e22ce; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                                    <?= nos_icon('image', 26) ?>
                                </div>
                                <div>
                                    <h6 class="font-weight-bold text-dark mb-0">Visual & Gambar Edukatif</h6>
                                    <span class="badge badge-purple font-weight-normal" style="background: #7e22ce; color: #fff;">AI Image Engine</span>
                                </div>
                            </div>
                            <p class="text-muted small flex-grow-1">
                                Ciptakan ilustrasi konsep sains, infografis sejarah, diagram skematik berlabel, atau flashcard tematik yang bebas hak cipta dan sesuai materi pelajaran.
                            </p>
                            <a href="<?= base_url('aistudio/gambar') ?>" class="btn btn-outline-purple btn-block font-weight-bold mt-2" style="border-color: #7e22ce; color: #7e22ce;">
                                <i class="fas fa-paint-brush mr-1"></i> Buka Generator Visual
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Full Pipeline -->
                <div class="col-md-4 mb-4">
                    <div class="card h-100 border shadow-sm rounded-lg hover-shadow transition" style="border-color: #00897b !important;">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex align-items-center mb-3">
                                <div class="p-3 rounded-circle text-teal mr-3" style="background: #e6fffa; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                                    <?= nos_icon('layers', 26) ?>
                                </div>
                                <div>
                                    <h6 class="font-weight-bold text-dark mb-0">Paket Administrasi Lengkap</h6>
                                    <span class="badge badge-teal text-white font-weight-normal" style="background: #00897b;">Full Cascading Pipeline</span>
                                </div>
                            </div>
                            <p class="text-muted small flex-grow-1">
                                Alur estafet otomatis dari Capaian Pembelajaran (CP) &rarr; TP/ATP &rarr; Prota & Promes &rarr; Modul Ajar Deep Learning &rarr; LKPD &rarr; Kisi-kisi &rarr; Bank Soal CBT.
                            </p>
                            <a href="<?= base_url('aistudio/proyek') ?>" class="btn btn-teal btn-block font-weight-bold mt-2" style="background: #00897b; color: #fff;">
                                <i class="fas fa-layer-group mr-1"></i> Mulai Proyek Estafet
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Proyek Ajar Terbaru & Pustaka Media -->
            <div class="row mt-2">
                <!-- Tabel Proyek Terbaru -->
                <div class="col-lg-7 mb-4">
                    <div class="card border shadow-sm rounded-lg">
                        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                            <h6 class="card-title font-weight-bold mb-0 text-dark">
                                <?= nos_icon('folder', 18, 'text-teal mr-1') ?> Proyek Pembelajaran Terbaru
                            </h6>
                            <a href="<?= base_url('aistudio/proyek') ?>" class="btn btn-xs btn-outline-teal">Lihat Semua</a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recent_proyek)): ?>
                                <div class="text-center py-5 text-muted">
                                    <?= nos_icon('layers', 48, 'text-muted mb-2 opacity-50') ?>
                                    <p class="small mb-2">Belum ada proyek ajar yang dibuat.</p>
                                    <a href="<?= base_url('aistudio/proyek') ?>" class="btn btn-xs btn-teal">
                                        <i class="fas fa-plus mr-1"></i> Buat Proyek Pertama
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle mb-0">
                                        <thead class="bg-light small text-muted text-uppercase">
                                            <tr>
                                                <th>Judul Proyek</th>
                                                <th>Mapel & Fase</th>
                                                <th>Status</th>
                                                <th class="text-right">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recent_proyek as $p): ?>
                                                <tr>
                                                    <td>
                                                        <div class="font-weight-bold text-dark"><?= html_escape($p->judul_proyek) ?></div>
                                                        <small class="text-muted"><?= date('d M Y H:i', strtotime($p->updated_at)) ?></small>
                                                    </td>
                                                    <td>
                                                        <span class="badge badge-light border"><?= html_escape($p->nama_mapel ?: 'Umum') ?></span>
                                                        <span class="badge badge-info">Fase <?= html_escape($p->fase) ?></span>
                                                    </td>
                                                    <td>
                                                        <?php
                                                        $badge = 'badge-secondary';
                                                        $label = 'Draft';
                                                        if ($p->status_tahap === 'tp_done') { $badge = 'badge-warning'; $label = 'TP Selesai'; }
                                                        elseif ($p->status_tahap === 'prota_done') { $badge = 'badge-info'; $label = 'Promes Selesai'; }
                                                        elseif ($p->status_tahap === 'modul_done') { $badge = 'badge-primary'; $label = 'Modul Siap'; }
                                                        elseif ($p->status_tahap === 'complete') { $badge = 'badge-success'; $label = 'Lengkap'; }
                                                        ?>
                                                        <span class="badge <?= $badge ?>"><?= $label ?></span>
                                                    </td>
                                                    <td class="text-right">
                                                        <a href="<?= base_url('aistudio/proyek?id=' . $p->id) ?>" class="btn btn-xs btn-outline-primary">
                                                            Lanjutkan &rarr;
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Media Digital Terbaru -->
                <div class="col-lg-5 mb-4">
                    <div class="card border shadow-sm rounded-lg">
                        <div class="card-header bg-white border-bottom d-flex align-items-center justify-content-between py-3">
                            <h6 class="card-title font-weight-bold mb-0 text-dark">
                                <?= nos_icon('image', 18, 'text-purple mr-1') ?> Media Ajar Siap Pakai
                            </h6>
                            <a href="<?= base_url('aistudio/media') ?>" class="btn btn-xs btn-outline-secondary">Pustaka Media</a>
                        </div>
                        <div class="card-body p-0">
                            <?php if (empty($recent_media)): ?>
                                <div class="text-center py-5 text-muted">
                                    <?= nos_icon('image', 48, 'text-muted mb-2 opacity-50') ?>
                                    <p class="small mb-2">Belum ada slide atau gambar yang digenerate.</p>
                                    <a href="<?= base_url('aistudio/slide') ?>" class="btn btn-xs btn-primary mr-1">Buat Slide</a>
                                    <a href="<?= base_url('aistudio/gambar') ?>" class="btn btn-xs btn-outline-secondary">Buat Gambar</a>
                                </div>
                            <?php else: ?>
                                <ul class="list-group list-group-flush">
                                    <?php foreach ($recent_media as $m): ?>
                                        <li class="list-group-item d-flex align-items-center justify-content-between py-2">
                                            <div class="d-flex align-items-center">
                                                <div class="mr-2 text-muted">
                                                    <?php if ($m->jenis_media === 'slide_pptx'): ?>
                                                        <?= nos_icon('file-text', 20, 'text-primary') ?>
                                                    <?php elseif ($m->jenis_media === 'gambar_diagram'): ?>
                                                        <?= nos_icon('image', 20, 'text-purple') ?>
                                                    <?php else: ?>
                                                        <?= nos_icon('folder', 20, 'text-teal') ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <div class="font-weight-bold text-dark small text-truncate" style="max-width: 200px;">
                                                        <?= html_escape($m->judul_media) ?>
                                                    </div>
                                                    <span class="badge badge-light border" style="font-size: 0.7rem;">
                                                        <?= strtoupper(str_replace('_', ' ', $m->jenis_media)) ?>
                                                    </span>
                                                </div>
                                            </div>
                                            <div>
                                                <a href="<?= base_url($m->file_path) ?>" target="_blank" class="btn btn-xs btn-light border" download>
                                                    <i class="fas fa-download"></i>
                                                </a>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </section>
</div>
