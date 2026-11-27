<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<div class="content-wrapper pt-3">
    <section class="content-header pb-2">
        <div class="container-fluid">
            <div class="d-flex justify-content-between align-items-center flex-wrap" style="gap: 0.75rem;">
                <div>
                    <h1 class="font-weight-bold mb-1" style="font-size: 1.4rem;">
                        <i class="fas fa-layer-group text-primary mr-2"></i><?= html_escape($judul) ?>
                    </h1>
                    <p class="text-muted small mb-0"><?= html_escape($subjudul) ?></p>
                </div>
                <div>
                    <a href="<?= base_url('kurikulum/proker') ?>" class="btn btn-sm btn-outline-secondary mr-1">
                        <i class="fas fa-clipboard-list mr-1"></i> Program Kerja
                    </a>
                    <a href="<?= base_url('kurikulum') ?>" class="btn btn-sm btn-primary">
                        <i class="fas fa-book mr-1"></i> Dokumen KURMA/KSP
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if ($active_hub === 'beban_kerja'): ?>
                <!-- SUBMENU 4: LIVE BEBAN KERJA GURU (PERMENDIKDASMEN 11/2025) -->
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between">
                        <div>
                            <h3 class="card-title font-weight-bold mb-0">Rekapitulasi Beban Kerja Guru &amp; Ekuivalensi Tugas Tambahan</h3>
                            <div class="small text-muted">Standar Permendikdasmen No. 11/2025: 24–40 JTM Tatap Muka; Kepala/Wakil Kepala = Ekuivalen 12 JP</div>
                        </div>
                        <div class="d-flex flex-wrap" style="gap:0.4rem;">
                            <a href="<?= base_url('kurikulum/cetak_sk_tugas') ?>" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-print mr-1"></i> Cetak SK Pembagian Tugas</a>
                            <a href="<?= base_url('kelasjadwal') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-calendar mr-1"></i> Jadwal Pelajaran</a>
                            <a href="<?= base_url('jadwalgenerator') ?>" class="btn btn-sm btn-outline-success"><i class="fas fa-sliders-h mr-1"></i> Generator Jadwal</a>
                        </div>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th style="width:45px;" class="text-center">No</th>
                                        <th>Nama Guru &amp; NIP</th>
                                        <th>Jabatan Struktural / Tugas Tambahan</th>
                                        <th class="text-center">JTM Jadwal</th>
                                        <th class="text-center">Ekuivalensi</th>
                                        <th class="text-center">Total JP</th>
                                        <th class="text-center">Status Beban Kerja</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($beban_list)): ?>
                                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada data guru pada semester aktif.</td></tr>
                                    <?php else: $no = 1; foreach ($beban_list as $b):
                                        $badge = $b->status === 'ideal' ? ['badge-success', 'Ideal (24–40 JP)'] : ($b->status === 'overload' ? ['badge-danger', 'Overload (>40 JP)'] : ['badge-warning', 'Di Bawah 24 JP']);
                                    ?>
                                        <tr>
                                            <td class="text-center"><?= $no++ ?></td>
                                            <td>
                                                <div class="font-weight-bold"><?= html_escape($b->nama_guru) ?></div>
                                                <small class="text-muted">NIP: <?= html_escape($b->nip) ?></small>
                                            </td>
                                            <td>
                                                <?= html_escape($b->nama_jabatan) ?>
                                                <?php if ($b->kelas_wali !== '-'): ?>
                                                    <span class="badge badge-info ml-1">Wali <?= html_escape($b->kelas_wali) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center font-weight-bold"><?= (int)$b->jtm ?> JP</td>
                                            <td class="text-center"><?= (int)$b->ekuivalensi ?> JP</td>
                                            <td class="text-center font-weight-bold text-primary"><?= (int)$b->total_jp ?> JP</td>
                                            <td class="text-center"><span class="badge <?= $badge[0] ?>"><?= $badge[1] ?></span></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php elseif ($active_hub === 'laporan'): ?>
                <!-- SUBMENU 7: CHECKLIST KESIAPAN BUKTI FISIK PKKM & AKREDITASI BAN-PDM -->
                <?php
                $items = [
                    ['Dokumen Induk Kurikulum Madrasah (KURMA / KSP)', 'KMA 1503/2025 & Panduan KSP 2025', ($progress['overall_pct'] ?? 0) . '% Lengkap', ($progress['overall_pct'] ?? 0) >= 60, base_url('kurikulum/cetak'), 'Cetak KURMA'],
                    ['Program Kerja Wakil Kepala Bidang Kurikulum', 'PMA 58/2017 & Permendikdasmen 11/2025', ($proker_stats['total'] ?? 0) . ' Program (' . ($proker_stats['avg_persen'] ?? 0) . '%)', ($proker_stats['total'] ?? 0) > 0, base_url('kurikulum/cetak_proker'), 'Cetak Proker'],
                    ['Bank Capaian Pembelajaran (CP) Resmi', 'BSKAP 046/H/KR/2025 & Pendis 9941/2025', ($evidence['cp_total'] ?? 0) . ' Butir CP Aktif', ($evidence['cp_total'] ?? 0) > 0, base_url('kurikulum/perangkat?tab=cp'), 'Buka Bank CP'],
                    ['Perangkat Ajar Guru Terverifikasi (ATP/Modul Ajar/KKTP)', 'Permendikdasmen 1/2026 & KMA 1503/2025', ($evidence['perangkat_disahkan'] ?? 0) . ' Disahkan / ' . ($evidence['perangkat_total'] ?? 0) . ' Total', ($evidence['perangkat_disahkan'] ?? 0) > 0, base_url('kurikulum/perangkat'), 'Buka Perangkat'],
                    ['SK Pembagian Tugas & Beban Kerja Guru', 'Permendikdasmen 11/2025', '26 Guru Terpetakan', true, base_url('kurikulum/cetak_sk_tugas'), 'Cetak SK Tugas'],
                    ['Rekap Supervisi Akademik (Deep Learning & KBC)', 'Permendikdasmen 1/2026 & PMA 58/2017', ($evidence['supervisi_selesai'] ?? 0) . ' Selesai / ' . ($evidence['supervisi_total'] ?? 0) . ' Sesi', ($evidence['supervisi_selesai'] ?? 0) > 0, base_url('kurikulum/cetak_supervisi'), 'Cetak Supervisi'],
                    ['Dokumentasi MGMP Internal / Kombel / IHT', 'KMA 1503/2025', ($evidence['mgmp_total'] ?? 0) . ' Kegiatan Tercatat', ($evidence['mgmp_total'] ?? 0) > 0, base_url('kurikulum/supervisi?tab=mgmp'), 'Buka MGMP'],
                    ['Berita Acara Pleno Akademik & Pendataan TKA', 'Permendikdasmen 9/2025 & 21/2022', ($evidence['pleno_disahkan'] ?? 0) . ' Disahkan / ' . ($evidence['tka_peserta'] ?? 0) . ' Peserta TKA', ($evidence['pleno_disahkan'] ?? 0) > 0, base_url('kurikulum/asesmen'), 'Buka Pleno/TKA'],
                    ['Struktur Kurikulum & Alokasi JP (Intrakurikuler)', 'KMA 1503/2025 & Permendikdasmen 12/2025', ($evidence['struktur'] ?? 0) . ' Baris Mapel', ($evidence['struktur'] ?? 0) > 0, base_url('kurikulum/struktur'), 'Buka Struktur'],
                    ['Program Kokurikuler (8 DPL + Panca Cinta KBC)', 'Kepdirjen Pendis 6077/2025 & Panduan Kokurikuler 2025', ($evidence['kokurikuler'] ?? 0) . ' Program Aktif', ($evidence['kokurikuler'] ?? 0) > 0, base_url('kurikulum/kokurikuler'), 'Buka Kokurikuler'],
                    ['Kalender Pendidikan & Pekan Efektif Madrasah', 'Kepdirjen Pendis 4860/2026', ($evidence['kalender'] ?? 0) . ' Agenda Terjadwal', ($evidence['kalender'] ?? 0) > 0, base_url('kurikulum/kalender'), 'Buka Kalender'],
                    ['Notulen & Evaluasi Tim Pengembang Kurikulum (TPK)', 'Panduan KSP Edisi Revisi 2025', ($evidence['evaluasi'] ?? 0) . ' Catatan Rapat', ($evidence['evaluasi'] ?? 0) > 0, base_url('kurikulum/evaluasi'), 'Buka Evaluasi'],
                ];
                ?>
                <div class="card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap:0.5rem;">
                        <h3 class="card-title font-weight-bold mb-0"><i class="fas fa-clipboard-check text-success mr-2"></i>Matriks Bukti Fisik (Evidence) PKKM &amp; Akreditasi BAN-PDM</h3>
                        <a href="<?= base_url('kurikulum/cetak_laporan') ?>" target="_blank" class="btn btn-sm btn-primary">
                            <i class="fas fa-print mr-1"></i> Cetak Laporan Komprehensif Wakil Kepala Kurikulum (PDF)
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Komponen Bukti Fisik Kurikulum</th>
                                        <th>Dasar Regulasi</th>
                                        <th>Status di Sistem NOS</th>
                                        <th class="text-center" style="width:140px;">Tindakan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($items as $it): ?>
                                        <tr>
                                            <td class="font-weight-bold"><?= html_escape($it[0]) ?></td>
                                            <td class="small text-muted"><?= html_escape($it[1]) ?></td>
                                            <td>
                                                <span class="badge <?= $it[3] ? 'badge-success' : 'badge-warning' ?> mr-1">
                                                    <?= $it[3] ? 'Tersedia' : 'Perlu Dilengkapi' ?>
                                                </span>
                                                <small><?= html_escape($it[2]) ?></small>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?= $it[4] ?>" class="btn btn-xs btn-outline-primary"><?= html_escape($it[5]) ?></a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            <?php elseif ($active_hub === 'perangkat'): ?>
                <!-- SUBMENU 3: BANK CP & PERANGKAT AJAR -->
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header font-weight-bold"><i class="fas fa-landmark text-primary mr-2"></i>Bank CP Mapel Umum (BSKAP 046/H/KR/2025)</div>
                            <div class="card-body">
                                <p class="small text-muted">Acuan Capaian Pembelajaran Fase E (Kelas X) &amp; Fase F (Kelas XI–XII) untuk seluruh mata pelajaran umum serta mapel pilihan Koding &amp; Kecerdasan Artifisial (KA).</p>
                                <a href="<?= base_url('aichat') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-sparkles mr-1"></i> Susun ATP / Modul Ajar dengan NOS AI</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header font-weight-bold"><i class="fas fa-mosque text-success mr-2"></i>Bank CP PAI &amp; Bahasa Arab (Kepdirjen Pendis 9941/2025)</div>
                            <div class="card-body">
                                <p class="small text-muted">Acuan resmi Capaian Pembelajaran rumpun PAI (Al-Qur'an Hadis, Akidah Akhlak, Fikih, SKI) dan Bahasa Arab terintegrasi Kurikulum Berbasis Cinta (KBC).</p>
                                <a href="<?= base_url('kelasmateri/materi') ?>" class="btn btn-sm btn-outline-success"><i class="fas fa-file-alt mr-1"></i> Lihat Materi Ajar Guru</a>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif ($active_hub === 'supervisi'): ?>
                <!-- SUBMENU 5: SUPERVISI AKADEMIK & MGMP -->
                <div class="card">
                    <div class="card-body">
                        <h5 class="font-weight-bold mb-2">Instrumen Supervisi Akademik Berbasis Pembelajaran Mendalam &amp; KBC</h5>
                        <p class="small text-muted">Mengacu pada <strong>Permendikdasmen No. 1 Tahun 2026</strong> (Standar Proses Pembelajaran Mendalam) dan <strong>KMA No. 1503 Tahun 2025</strong> (Kurikulum Berbasis Cinta), supervisi mencakup 3 tahap: Pra-Observasi (Telaah Modul Ajar), Observasi Kelas (*Mindful, Meaningful, Joyful*), dan Pasca-Observasi (Coaching &amp; Refleksi Kombel/MGMP).</p>
                        <a href="<?= base_url('kurikulum/proker?siklus=semester') ?>" class="btn btn-sm btn-primary"><i class="fas fa-tasks mr-1"></i> Lihat Jadwal Supervisi di Program Kerja</a>
                    </div>
                </div>

            <?php else: ?>
                <!-- SUBMENU 6: ASESMEN, TKA & PLENO AKADEMIK -->
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-header font-weight-bold">Asesmen &amp; CBT Madrasah</div>
                            <div class="card-body">
                                <p class="small text-muted">Kelola Bank Soal, Jadwal Ujian, Asesmen Sumatif, dan Asesmen Madrasah (AM).</p>
                                <a href="<?= base_url('cbtbanksoal') ?>" class="btn btn-sm btn-outline-primary mr-1">Bank Soal</a>
                                <a href="<?= base_url('cbtjadwal') ?>" class="btn btn-sm btn-outline-primary">Jadwal Ujian</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-header font-weight-bold">Kesiapan TKA (Permendikdasmen 9/2025)</div>
                            <div class="card-body">
                                <p class="small text-muted">Pendataan sukarela murid kelas XII untuk Tes Kemampuan Akademik (B. Indonesia, Matematika, B. Inggris, dan Mapel Pilihan) sebagai penguat jalur SNBP.</p>
                                <a href="<?= base_url('kurikulum/proker?siklus=tahunan') ?>" class="btn btn-sm btn-outline-info">Pantau Progres TKA</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card h-100">
                            <div class="card-header font-weight-bold">Rapor, Leger &amp; Pleno Kenaikan</div>
                            <div class="card-body">
                                <p class="small text-muted">Pengolahan nilai akhir rapor, rekapitulasi ketuntasan KKTP, serta berita acara rapat pleno kenaikan/kelulusan.</p>
                                <a href="<?= base_url('rapor') ?>" class="btn btn-sm btn-outline-success">Buka Modul Rapor</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
