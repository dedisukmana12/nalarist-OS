<?php
$page     = strtolower((string)$this->uri->segment(1));
$pageact  = strtolower((string)$this->uri->segment(2));
$logo_app = empty($setting->logo_kiri) ? base_url('assets/img/brand-mark.svg') : base_url($setting->logo_kiri);
$app_name = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';
$school_name = !empty($setting->sekolah) ? $setting->sekolah : 'Portal Akademik';
$avatar   = empty($profile->foto) ? base_url('assets/img/user.jpg') : base_url($profile->foto);
$prof_name = empty($profile->nama_lengkap) ? 'Administrator' : $profile->nama_lengkap;
$prof_role = empty($profile->jabatan) ? 'Administrator' : $profile->jabatan;

$admin_menus = [
    [
        'header' => 'UTAMA', 'cbt' => '1',
        'menu' => [
            ['name' => 'Dashboard', 'link' => 'dashboard', 'icon' => 'dashboard', 'cbt' => '1'],
            ['name' => 'Eksekutif & Radar EWS', 'link' => 'eksekutif', 'icon' => 'trending-up', 'cbt' => '1'],
            [
                'name' => 'Presensi & KBM', 'icon' => 'qrcode', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'Scanner Gerbang (Piket)', 'link' => 'presensi/gerbang', 'icon' => 'camera'],
                    ['name' => 'Check-In & Jurnal Kelas', 'link' => 'presensi/kelas', 'icon' => 'user-check'],
                    ['name' => 'Radar KBM Live', 'link' => 'presensi/radar', 'icon' => 'activity'],
                    ['name' => 'Izin / Sakit Orang Tua', 'link' => 'presensi/izin_ortu', 'icon' => 'clipboard'],
                    ['name' => 'Rekap Kehadiran & PKKM', 'link' => 'presensi/rekap', 'icon' => 'chart'],
                    ['name' => 'Kartu Pelajar & QR Kelas', 'link' => 'presensi/kartu', 'icon' => 'id-card'],
                    ['name' => 'Pengaturan Jam & Aturan', 'link' => 'presensi/pengaturan', 'icon' => 'sliders'],
                    ['name' => 'WhatsApp Center', 'link' => 'presensi/whatsapp', 'icon' => 'message'],
                ],
            ],
            [
                'name' => 'Data Umum', 'icon' => 'layers', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'Tahun Pelajaran', 'link' => 'datatahun', 'icon' => 'calendar'],
                    ['name' => 'Mata Pelajaran', 'link' => 'datamapel', 'icon' => 'book'],
                    ['name' => 'Jurusan', 'link' => 'datajurusan', 'icon' => 'flask'],
                    ['name' => 'Siswa', 'link' => 'datasiswa', 'icon' => 'users'],
                    ['name' => 'Buku Induk Siswa', 'link' => 'bukuinduk', 'icon' => 'book'],
                    ['name' => 'Kelas / Rombel', 'link' => 'datakelas', 'icon' => 'school'],
                    ['name' => 'Ekstrakurikuler', 'link' => 'dataekstra', 'icon' => 'award'],
                    ['name' => 'Guru', 'link' => 'dataguru', 'icon' => 'user-check'],
                ],
            ],
            [
                'name' => 'Kurikulum & Karya', 'icon' => 'book', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'Program Kerja Kurikulum', 'link' => 'kurikulum/proker', 'icon' => 'clipboard'],
                    ['name' => 'Dokumen KURMA / KSP', 'link' => 'kurikulum', 'icon' => 'book'],
                    ['name' => 'Bank CP & Perangkat Ajar', 'link' => 'kurikulum/perangkat', 'icon' => 'file-text'],
                    ['name' => 'Studio Karya & Riset Guru', 'link' => 'gurukarya', 'icon' => 'edit'],
                    ['name' => 'Beban Kerja & SK Tugas', 'link' => 'kurikulum/beban_kerja', 'icon' => 'briefcase'],
                    ['name' => 'Supervisi & MGMP', 'link' => 'kurikulum/supervisi', 'icon' => 'check-square'],
                    ['name' => 'Asesmen, TKA & Pleno', 'link' => 'kurikulum/asesmen', 'icon' => 'award'],
                    ['name' => 'Laporan & PKKM', 'link' => 'kurikulum/laporan', 'icon' => 'archive'],
                ],
            ],
            [
                'name' => 'Data E-Learning', 'icon' => 'book-open', 'cbt' => '0',
                'submenu' => [
                    ['name' => 'Jadwal Pelajaran', 'link' => 'kelasjadwal', 'icon' => 'calendar'],
                    ['name' => 'Generator Jadwal', 'link' => 'jadwalgenerator', 'icon' => 'sliders'],
                    ['name' => 'Materi', 'link' => 'kelasmateri/materi', 'icon' => 'file-text'],
                    ['name' => 'Tugas', 'link' => 'kelasmateri/tugas', 'icon' => 'clipboard'],
                    ['name' => 'Jadwal Materi/Tugas', 'link' => 'kelasmaterijadwal', 'icon' => 'clock'],
                ],
            ],
            [
                'name' => 'Data Ujian', 'icon' => 'graduation', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'Jenis Ujian', 'link' => 'cbtjenis', 'icon' => 'layers'],
                    ['name' => 'Sesi', 'link' => 'cbtsesi', 'icon' => 'clock'],
                    ['name' => 'Ruang', 'link' => 'cbtruang', 'icon' => 'door'],
                    ['name' => 'Atur Ruang/Sesi', 'link' => 'cbtsesisiswa', 'icon' => 'sliders'],
                    ['name' => 'Nomor Peserta', 'link' => 'cbtnomorpeserta', 'icon' => 'id-card'],
                    ['name' => 'Bank Soal', 'link' => 'cbtbanksoal', 'icon' => 'folder'],
                    ['name' => 'Jadwal Ujian', 'link' => 'cbtjadwal', 'icon' => 'calendar'],
                    ['name' => 'Alokasi Waktu', 'link' => 'cbtalokasi', 'icon' => 'clock'],
                    ['name' => 'Pengawas', 'link' => 'cbtpengawas', 'icon' => 'briefcase'],
                    ['name' => 'Token', 'link' => 'cbttoken', 'icon' => 'key'],
                ],
            ],
            ['name' => 'Pengumuman', 'link' => 'pengumuman', 'icon' => 'megaphone', 'cbt' => '1'],
            [
                'name' => 'Kesiswaan & Proyek', 'icon' => 'users', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'Studio Proyek & Riset Siswa', 'link' => 'siswakarya', 'icon' => 'award'],
                    ['name' => 'Bimbingan Konseling & Prestasi', 'link' => 'bk', 'icon' => 'hands-helping'],
                    ['name' => 'Kedisiplinan & Poin Siswa', 'link' => 'kedisiplinan', 'icon' => 'shield'],
                    ['name' => 'PPDB / SPMB Online', 'link' => 'ppdb/kelola', 'icon' => 'user-plus'],
                    ['name' => 'Program Kerja Kesiswaan', 'link' => 'kesiswaan/proker', 'icon' => 'clipboard'],
                    ['name' => 'PMBM / PPDB & MATSAMA', 'link' => 'kesiswaan/matsama', 'icon' => 'user-plus'],
                    ['name' => 'Kedisiplinan, BK & TPPK', 'link' => 'kesiswaan/tppk', 'icon' => 'shield'],
                    ['name' => 'OSIM, LDKS & Ekskul', 'link' => 'kesiswaan/osim', 'icon' => 'users'],
                    ['name' => 'Talenta & Prestasi (OMI)', 'link' => 'kesiswaan/prestasi', 'icon' => 'award'],
                    ['name' => 'PIP, UKS, Mutasi & Alumni', 'link' => 'kesiswaan/layanan', 'icon' => 'briefcase'],
                    ['name' => 'Laporan & PKKM Kesiswaan', 'link' => 'kesiswaan/laporan', 'icon' => 'archive'],
                ],
            ],
            [
                'name' => 'Sarana & Prasarana', 'icon' => 'layers', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'E-Perpustakaan & Barcode', 'link' => 'perpustakaan', 'icon' => 'book-open'],
                    ['name' => 'Program Kerja Sarpras', 'link' => 'sarpras/proker', 'icon' => 'clipboard'],
                    ['name' => 'Inventaris Aset & KIR', 'link' => 'sarpras/inventaris', 'icon' => 'folder'],
                    ['name' => 'Pemeliharaan & 7K', 'link' => 'sarpras/pemeliharaan', 'icon' => 'sliders'],
                    ['name' => 'Peminjaman Fasilitas', 'link' => 'sarpras/peminjaman', 'icon' => 'calendar'],
                    ['name' => 'Pengadaan & Penghapusan', 'link' => 'sarpras/pengadaan', 'icon' => 'file-text'],
                    ['name' => 'Laporan & PKKM Sarpras', 'link' => 'sarpras/laporan', 'icon' => 'archive'],
                ],
            ],
            [
                'name' => 'Humas & Kemitraan', 'icon' => 'megaphone', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'Program Kerja Humas', 'link' => 'humas/proker', 'icon' => 'clipboard'],
                    ['name' => 'Komite & Aspirasi Ortu', 'link' => 'humas/komite', 'icon' => 'users'],
                    ['name' => 'Kemitraan & MoU', 'link' => 'humas/kemitraan', 'icon' => 'briefcase'],
                    ['name' => 'Publikasi & Pengumuman', 'link' => 'humas/publikasi', 'icon' => 'megaphone'],
                    ['name' => 'Buku Tamu & PPID', 'link' => 'humas/tamu_ppid', 'icon' => 'book'],
                    ['name' => 'Laporan & PKKM Humas', 'link' => 'humas/laporan', 'icon' => 'archive'],
                ],
            ],
            ['name' => 'Induk Alumni & Komunitas', 'link' => 'alumni', 'icon' => 'users', 'cbt' => '1'],
            ['name' => 'Tata Usaha & E-Surat', 'link' => 'persuratan', 'icon' => 'file-text', 'cbt' => '1'],
            ['name' => 'SDM & Presensi GTK', 'link' => 'sdmgtk', 'icon' => 'briefcase', 'cbt' => '1'],
            ['name' => 'Diagnostik & Remedial', 'link' => 'intervensibelajar', 'icon' => 'book-open', 'cbt' => '1'],
            ['name' => 'Keuangan Institusi (RKAS)', 'link' => 'keuanganinstitusi', 'icon' => 'layers', 'cbt' => '1'],
            ['name' => 'Tahfidz & Karakter', 'link' => 'tahfidz', 'icon' => 'book', 'cbt' => '1'],
            ['name' => 'UKS & Kantin Cashless', 'link' => 'layananpenunjang', 'icon' => 'heart', 'cbt' => '1'],
            ['name' => 'Akreditasi BAN-PDM', 'link' => 'akreditasi', 'icon' => 'shield', 'cbt' => '1'],
            ['name' => 'Komunikasi Ortu', 'link' => 'komunikasi', 'icon' => 'message', 'cbt' => '1'],
            [
                'name' => 'Keuangan Siswa', 'icon' => 'briefcase', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'Loket Kasir', 'link' => 'keuangan/kasir', 'icon' => 'clipboard'],
                    ['name' => 'Tagihan Siswa', 'link' => 'keuangan/tagihan', 'icon' => 'file-text'],
                    ['name' => 'Verifikasi Bayar', 'link' => 'keuangan/verifikasi', 'icon' => 'check-square'],
                    ['name' => 'Laporan Tunggakan', 'link' => 'keuangan/tunggakan', 'icon' => 'alert-circle'],
                    ['name' => 'Rekap & Buku Kas', 'link' => 'keuangan/rekap', 'icon' => 'trending-up'],
                    ['name' => 'Kas Kelas', 'link' => 'kaskelas', 'icon' => 'layers'],
                    ['name' => 'Master & Kebijakan', 'link' => 'keuangan/pengaturan', 'icon' => 'sliders'],
                ],
            ],
            [
                'name' => 'Studio AI Guru & Media', 'icon' => 'sparkles', 'cbt' => '1', 'is_ai' => true,
                'submenu' => [
                    ['name' => 'Dashboard Studio', 'link' => 'aistudio', 'icon' => 'activity'],
                    ['name' => 'Proyek Ajar Baru', 'link' => 'aistudio/proyek', 'icon' => 'layers'],
                    ['name' => 'Generator Slide (PPTX)', 'link' => 'aistudio/slide', 'icon' => 'file-text'],
                    ['name' => 'Generator Visual & Gambar', 'link' => 'aistudio/gambar', 'icon' => 'image'],
                    ['name' => 'Pustaka Media Digital', 'link' => 'aistudio/media', 'icon' => 'folder'],
                    ['name' => 'Asisten Obrolan Guru', 'link' => 'aichat', 'icon' => 'message'],
                    ['name' => 'Pustaka KBA (Regulasi)', 'link' => 'aiknowledge', 'icon' => 'brain'],
                    ['name' => 'Pengaturan Provider AI', 'link' => 'aigenerator', 'icon' => 'settings'],
                ],
            ],
        ],
    ],
    [
        'header' => 'PELAKSANAAN', 'cbt' => '1',
        'menu' => [
            [
                'name' => 'Hasil E-Learning', 'icon' => 'activity', 'cbt' => '0',
                'submenu' => [
                    ['name' => 'Nilai Harian', 'link' => 'kelasstatus', 'icon' => 'clipboard'],
                    ['name' => 'Kehadiran Harian', 'link' => 'kelasabsensiharian', 'icon' => 'user-check'],
                    ['name' => 'Kehadiran Bulanan', 'link' => 'kelasabsensibulanan', 'icon' => 'calendar'],
                    ['name' => 'Rekap Nilai', 'link' => 'kelasnilai', 'icon' => 'award'],
                ],
            ],
            [
                'name' => 'Pelaksanaan Ujian', 'icon' => 'check-square', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'Cetak Administrasi', 'link' => 'cbtcetak', 'icon' => 'printer'],
                    ['name' => 'Status Siswa', 'link' => 'cbtstatus', 'icon' => 'activity'],
                    ['name' => 'Hasil Ujian', 'link' => 'cbtnilai', 'icon' => 'file-text'],
                    ['name' => 'Analisis Soal', 'link' => 'cbtanalisis', 'icon' => 'chart'],
                    ['name' => 'Rekap Nilai', 'link' => 'cbtrekap', 'icon' => 'award'],
                ],
            ],
        ],
    ],
    [
        'header' => 'PENILAIAN & RAPOR', 'cbt' => '1',
        'menu' => [
            ['name' => 'Rapor Merdeka & 8DPL', 'link' => 'rapormerdeka', 'icon' => 'award', 'cbt' => '1'],
            ['name' => 'Setting Rapor', 'link' => 'rapor', 'icon' => 'book', 'cbt' => '1'],
            ['name' => 'Export RDM & e-Rapor', 'link' => 'rdmexport', 'icon' => 'file-text', 'cbt' => '1'],
            ['name' => 'Buku Induk & Nilai Rapor', 'link' => 'bukurapor', 'icon' => 'archive', 'cbt' => '0'],
            ['name' => 'Alumni', 'link' => 'dataalumni', 'icon' => 'graduation', 'cbt' => '0'],
            [
                'name' => 'Arsip & Nilai K-2013', 'icon' => 'layers', 'cbt' => '0',
                'submenu' => [
                    ['name' => 'KKM & Bobot K13', 'link' => 'rapor/raporkkm', 'icon' => 'scale'],
                    ['name' => 'Kompetensi Inti & Dasar', 'link' => 'rapor/raporkikd', 'icon' => 'book'],
                    ['name' => 'Input Nilai K13', 'link' => 'rapor/rapornilai', 'icon' => 'edit'],
                ],
            ],
        ],
    ],
    [
        'header' => 'PENGATURAN', 'cbt' => '1',
        'menu' => [
            ['name' => 'Profil Sekolah', 'link' => 'settings', 'icon' => 'school', 'cbt' => '1'],
            ['name' => 'Website Profil (CMS)', 'link' => 'webprofile', 'icon' => 'globe', 'cbt' => '1'],
            ['name' => 'Pengaturan AI', 'link' => 'aigenerator', 'icon' => 'sparkles', 'cbt' => '1'],
            ['name' => 'Perpustakaan AI (KBA)', 'link' => 'aiknowledge', 'icon' => 'brain', 'cbt' => '1'],
            [
                'name' => 'User Management', 'icon' => 'shield', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'Administrator', 'link' => 'useradmin', 'icon' => 'settings'],
                    ['name' => 'Guru', 'link' => 'userguru', 'icon' => 'user-check'],
                    ['name' => 'Siswa', 'link' => 'usersiswa', 'icon' => 'users'],
                    ['name' => 'Orang Tua', 'link' => 'userorangtua', 'icon' => 'user'],
                    ['name' => 'Alumni', 'link' => 'useralumni', 'icon' => 'user-plus'],
                ],
            ],
            [
                'name' => 'Database & Maintenance', 'icon' => 'database', 'cbt' => '1',
                'submenu' => [
                    ['name' => 'Pusat Manajemen Database', 'link' => 'dbclear', 'icon' => 'database'],
                    ['name' => 'Cadangan & Pemulihan (Backup)', 'link' => 'dbmanager', 'icon' => 'archive'],
                ],
            ],
        ],
    ],
];
?>
<!-- Main Sidebar Container -->
<aside class="main-sidebar sidebar-light-teal">
    <!-- Brand Logo -->
    <a href="<?= base_url('dashboard') ?>" class="brand-link">
        <img src="<?= $logo_app ?>" alt="<?= html_escape($app_name) ?>" class="brand-image" onerror="this.src='<?= base_url('assets/img/brand-mark.svg') ?>'">
        <div class="nos-brand-stack">
            <span class="brand-text"><?= html_escape($app_name) ?></span>
            <span class="nos-brand-sub"><?= html_escape($school_name) ?></span>
        </div>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <!-- Executive User Card -->
        <div class="nos-sidebar-user-card">
            <img src="<?= $avatar ?>" alt="<?= html_escape($prof_name) ?>" onerror="this.src='<?= base_url('assets/img/user.jpg') ?>'">
            <div class="nos-sidebar-user-info">
                <div class="nos-sidebar-user-name"><?= html_escape($prof_name) ?></div>
                <div class="nos-sidebar-user-role"><?= html_escape($prof_role) ?></div>
            </div>
        </div>

        <!-- Server-Rendered Sidebar Menu (Zero FOUC) -->
        <nav class="mb-4">
            <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent"
                id="tree-menus" data-widget="treeview" role="menu" data-accordion="false">
                <?php foreach ($admin_menus as $group): ?>
                    <li class="nav-header" data-cbt="<?= $group['cbt'] ?>"><?= html_escape($group['header']) ?></li>
                    <?php foreach ($group['menu'] as $item): ?>
                        <?php if (!empty($item['submenu'])):
                            $is_open = !empty($item['is_ai']) && in_array($page, ['aistudio', 'aichat', 'aiknowledge', 'aigenerator'], true);
                            if (!$is_open) {
                                foreach ($item['submenu'] as $sub) {
                                    $sub_link = strtolower(strtok($sub['link'], '?'));
                                    $sub_parts = explode('/', $sub_link);
                                    if (($page . '/' . $pageact) === $sub_link || $page === $sub_link || (count($sub_parts) > 1 && $pageact === $sub_parts[1] && $page === $sub_parts[0])) {
                                        $is_open = true;
                                        break;
                                    }
                                }
                            }
                            ?>
                            <li class="nav-item has-treeview <?= $is_open ? 'menu-open' : '' ?>" data-cbt="<?= $item['cbt'] ?>">
                                <a href="#" class="nav-link <?= $is_open ? 'active' : '' ?>">
                                    <?= nos_icon($item['icon'], 17) ?>
                                    <p><?= html_escape($item['name']) ?><i class="fas fa-angle-left right"></i></p>
                                </a>
                                <ul class="nav nav-treeview">
                                    <?php foreach ($item['submenu'] as $sub):
                                        $sub_link = strtolower(strtok($sub['link'], '?'));
                                        $has_query = strpos($sub['link'], '?') !== false;
                                        $sub_active = !$has_query && (
                                            ($pageact !== '' && ($page . '/' . $pageact) === $sub_link) ||
                                            ($pageact === '' && $page === $sub_link) ||
                                            ($sub_link === 'kurikulum' && $page === 'kurikulum' && in_array($pageact, ['', 'index', 'discovery', 'editor', 'struktur', 'kokurikuler', 'kalender', 'evaluasi'], true)) ||
                                            (strpos($sub_link, '/') === false && $sub_link !== 'kurikulum' && $page === $sub_link)
                                        );
                                        $ai_action_attr = !empty($sub['ai_action']) ? ' data-ai-action="' . html_escape($sub['ai_action']) . '"' : '';
                                        ?>
                                        <li class="nav-item">
                                            <a href="<?= base_url($sub['link']) ?>"
                                               class="nav-link <?= $sub_active ? 'active' : '' ?>"
                                               data-group="<?= html_escape($item['name']) ?>"<?= $ai_action_attr ?>>
                                                <?= nos_icon($sub['icon'], 15) ?>
                                                <p><?= html_escape($sub['name']) ?></p>
                                            </a>
                                        </li>
                                    <?php endforeach; ?>
                                    <?php if (!empty($item['is_ai']) && $page === 'aichat'): ?>
                                        <li class="nav-item nos-ai-nav-history-block" id="nosSidebarAiBlock">
                                            <div class="nos-ai-sb-search-row">
                                                <input type="text" class="form-control form-control-sm" id="aiSessionSearch" placeholder="Cari obrolan...">
                                                <button type="button" class="nos-ai-sb-clear-btn" id="btnClearAllChats" title="Bersihkan seluruh riwayat">
                                                    <i class="far fa-trash-alt"></i>
                                                </button>
                                            </div>
                                            <div class="nos-ai-sessions" id="aiSessionList">
                                                <div class="text-center text-muted py-2 small">
                                                    <i class="fas fa-spinner fa-spin mr-1"></i> Memuat...
                                                </div>
                                            </div>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </li>
                        <?php else:
                            $item_active = ($page === strtolower($item['link']));
                            ?>
                            <li class="nav-item" data-cbt="<?= $item['cbt'] ?>">
                                <a href="<?= base_url($item['link']) ?>"
                                   class="nav-link <?= $item_active ? 'active' : '' ?>"
                                   data-group="<?= html_escape($group['header']) ?>">
                                    <?= nos_icon($item['icon'], 17) ?>
                                    <p><?= html_escape($item['name']) ?></p>
                                </a>
                            </li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endforeach; ?>

                <li class="nos-sidebar-divider"></li>
                <li class="nav-item">
                    <a href="javascript:void(0)" onclick="logout()" class="nav-link nos-sidebar-logout">
                        <?= nos_icon('logout', 17) ?>
                        <p>Keluar</p>
                    </a>
                </li>
            </ul>
        </nav>
    </div>
</aside>

<!-- Command Palette Quick Search Modal (Ctrl+K) -->
<div class="nos-cmd-backdrop" id="nosCmdBackdrop" role="dialog" aria-modal="true" aria-label="Pencarian Cepat Menu">
    <div class="nos-cmd-dialog">
        <div class="nos-cmd-input-wrap">
            <?= nos_icon('search', 18) ?>
            <input type="text" id="nosCmdInput" class="nos-cmd-input" placeholder="Ketik nama menu, mis. Bank Soal, Siswa, Token..." autocomplete="off">
            <span class="nos-cmd-kbd">ESC</span>
        </div>
        <div class="nos-cmd-list" id="nosCmdList"></div>
        <div class="nos-cmd-footer">
            <span>Gunakan panah atas/bawah &amp; Enter</span>
            <span>Navigasi Cepat</span>
        </div>
    </div>
</div>

<script>
    (function () {
        const isLogin = localStorage.getItem('nos.cbtMode');
        if (isLogin === '1') {
            var nodes = document.querySelectorAll('#tree-menus [data-cbt="0"]');
            for (var i = 0; i < nodes.length; i++) nodes[i].style.display = 'none';
        }
    })();
</script>
