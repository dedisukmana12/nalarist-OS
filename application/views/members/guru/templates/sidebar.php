<?php
$page        = strtolower((string)$this->uri->segment(1));
$pageact     = strtolower((string)$this->uri->segment(2));
$jabatan_id  = (int)($guru->id_jabatan ?? 5);
$is_kepsek   = ($jabatan_id === 1);
$is_waka     = ($jabatan_id === 2);
$is_bk_jab   = ($jabatan_id === 3);
$is_wali     = ($jabatan_id === 4);
$is_katu     = ($jabatan_id === 6);
$is_grp_kes  = $this->ion_auth->in_group('kesiswaan');
$is_grp_bk   = $this->ion_auth->in_group('bk');
$is_grp_bend = $this->ion_auth->in_group('bendahara');

$can_wakil_kepala = $is_kepsek || $is_waka;
$can_kesiswaan    = $can_wakil_kepala || $is_bk_jab || $is_grp_kes || $is_grp_bk;
$can_sarpras      = $can_wakil_kepala || $is_katu;
$can_humas        = $can_wakil_kepala || $is_katu;
$can_kurikulum    = $can_wakil_kepala;
$can_keuangan     = $is_grp_bend;

$jabatan_labels = [
    1 => 'Kepala Sekolah',
    2 => 'Wakil Kepala Sekolah',
    3 => 'Guru BK',
    4 => 'Wali Kelas',
    5 => 'Guru Mata Pelajaran',
    6 => 'Kepala TU',
];
$logo_app    = empty($setting->logo_kiri) ? base_url('assets/img/brand-mark.svg') : base_url($setting->logo_kiri);
$app_name    = !empty($setting->nama_aplikasi) ? $setting->nama_aplikasi : 'NOS';
$school_name = !empty($setting->sekolah) ? $setting->sekolah : 'Portal Guru';
$guru_avatar = !empty($guru->foto) ? base_url($guru->foto) : base_url('assets/img/user.jpg');
$guru_name   = !empty($guru->nama_guru) ? $guru->nama_guru : (!empty($user->first_name) ? $user->first_name : 'Guru');
$guru_role   = $jabatan_labels[$jabatan_id] ?? 'Guru Mata Pelajaran';
if ($is_grp_kes && !$is_kepsek && !$is_waka) {
    $guru_role = 'Wakil Kepala Kesiswaan';
} elseif ($is_grp_bend && $jabatan_id === 5) {
    $guru_role = 'Bendahara Sekolah';
} elseif ($is_grp_bk && $jabatan_id === 5) {
    $guru_role = 'Guru BK';
}

$guru_menus = [
    [
        'header' => 'UTAMA', 'cbt' => '1', 'wali' => false,
        'menu' => [
            ['name' => 'Beranda', 'link' => 'dashboard', 'icon' => 'dashboard', 'cbt' => '1', 'wali' => false],
            ['name' => 'Eksekutif & Radar EWS', 'link' => 'eksekutif', 'icon' => 'trending-up', 'cbt' => '1', 'wali' => false, 'show' => $can_wakil_kepala],
            ['name' => 'Profil', 'link' => 'guruview', 'icon' => 'user', 'cbt' => '1', 'wali' => false],
            ['name' => 'Pengumuman', 'link' => 'pengumuman', 'icon' => 'megaphone', 'cbt' => '1', 'wali' => false],
            [
                'name' => 'Presensi & KBM', 'icon' => 'qrcode', 'cbt' => '1', 'wali' => false,
                'submenu' => [
                    ['name' => 'Scanner Gerbang (Piket)', 'link' => 'presensi/gerbang', 'icon' => 'camera'],
                    ['name' => 'Check-In & Jurnal Kelas', 'link' => 'presensi/kelas', 'icon' => 'user-check'],
                    ['name' => 'Radar KBM Live', 'link' => 'presensi/radar', 'icon' => 'activity'],
                    ['name' => 'Izin / Sakit Orang Tua', 'link' => 'presensi/izin_ortu', 'icon' => 'clipboard'],
                    ['name' => 'Rekap Kehadiran & PKKM', 'link' => 'presensi/rekap', 'icon' => 'chart'],
                    ['name' => 'Kartu Pelajar & QR Kelas', 'link' => 'presensi/kartu', 'icon' => 'id-card'],
                ],
            ],
            [
                'name' => 'Kesiswaan (Wakil Kepala)', 'icon' => 'users', 'cbt' => '1', 'wali' => false, 'show' => $can_kesiswaan,
                'submenu' => [
                    ['name' => 'Program Kerja Kesiswaan', 'link' => 'kesiswaan/proker', 'icon' => 'clipboard'],
                    ['name' => 'PMBM / PPDB & MATSAMA', 'link' => 'kesiswaan/matsama', 'icon' => 'user-plus'],
                    ['name' => 'Kedisiplinan & Poin Siswa', 'link' => 'kedisiplinan', 'icon' => 'shield'],
                    ['name' => 'Kedisiplinan, BK & TPPK', 'link' => 'kesiswaan/tppk', 'icon' => 'shield'],
                    ['name' => 'OSIM, LDKS & Ekskul', 'link' => 'kesiswaan/osim', 'icon' => 'users'],
                    ['name' => 'Talenta & Prestasi (OMI)', 'link' => 'kesiswaan/prestasi', 'icon' => 'award'],
                    ['name' => 'PIP, UKS, Mutasi & Alumni', 'link' => 'kesiswaan/layanan', 'icon' => 'briefcase'],
                    ['name' => 'Laporan & PKKM Kesiswaan', 'link' => 'kesiswaan/laporan', 'icon' => 'archive'],
                ],
            ],
            [
                'name' => 'Sarana & Prasarana', 'icon' => 'layers', 'cbt' => '1', 'wali' => false, 'show' => $can_sarpras,
                'submenu' => [
                    ['name' => 'Program Kerja Sarpras', 'link' => 'sarpras/proker', 'icon' => 'clipboard'],
                    ['name' => 'Inventaris Aset & KIR', 'link' => 'sarpras/inventaris', 'icon' => 'folder'],
                    ['name' => 'Pemeliharaan & 7K', 'link' => 'sarpras/pemeliharaan', 'icon' => 'sliders'],
                    ['name' => 'Peminjaman Fasilitas', 'link' => 'sarpras/peminjaman', 'icon' => 'calendar'],
                    ['name' => 'Pengadaan & Penghapusan', 'link' => 'sarpras/pengadaan', 'icon' => 'file-text'],
                    ['name' => 'Laporan & PKKM Sarpras', 'link' => 'sarpras/laporan', 'icon' => 'archive'],
                ],
            ],
            [
                'name' => 'Humas & Kemitraan', 'icon' => 'megaphone', 'cbt' => '1', 'wali' => false, 'show' => $can_humas,
                'submenu' => [
                    ['name' => 'Program Kerja Humas', 'link' => 'humas/proker', 'icon' => 'clipboard'],
                    ['name' => 'Komite & Aspirasi Ortu', 'link' => 'humas/komite', 'icon' => 'users'],
                    ['name' => 'Kemitraan & MoU', 'link' => 'humas/kemitraan', 'icon' => 'briefcase'],
                    ['name' => 'Publikasi & Pengumuman', 'link' => 'humas/publikasi', 'icon' => 'megaphone'],
                    ['name' => 'Buku Tamu & PPID', 'link' => 'humas/tamu_ppid', 'icon' => 'book'],
                    ['name' => 'Laporan & PKKM Humas', 'link' => 'humas/laporan', 'icon' => 'archive'],
                ],
            ],
            [
                'name' => 'Kurikulum (Wakil Kepala)', 'icon' => 'book', 'cbt' => '1', 'wali' => false, 'show' => $can_kurikulum,
                'submenu' => [
                    ['name' => 'Program Kerja Kurikulum', 'link' => 'kurikulum/proker', 'icon' => 'clipboard'],
                    ['name' => 'Dokumen KURMA / KSP', 'link' => 'kurikulum', 'icon' => 'book'],
                    ['name' => 'Bank CP & Perangkat Ajar', 'link' => 'kurikulum/perangkat', 'icon' => 'file-text'],
                    ['name' => 'Beban Kerja & SK Tugas', 'link' => 'kurikulum/beban_kerja', 'icon' => 'briefcase'],
                    ['name' => 'Supervisi & MGMP', 'link' => 'kurikulum/supervisi', 'icon' => 'check-square'],
                    ['name' => 'Asesmen, TKA & Pleno', 'link' => 'kurikulum/asesmen', 'icon' => 'award'],
                    ['name' => 'Laporan & PKKM', 'link' => 'kurikulum/laporan', 'icon' => 'archive'],
                ],
            ],
            [
                'name' => 'Keuangan Siswa', 'icon' => 'briefcase', 'cbt' => '1', 'wali' => false, 'show' => $can_keuangan,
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
                'name' => 'Karya, BK & Literasi', 'icon' => 'book-open', 'cbt' => '1', 'wali' => false,
                'submenu' => [
                    ['name' => 'Studio Karya & Riset Guru', 'link' => 'gurukarya', 'icon' => 'edit'],
                    ['name' => 'Studio Proyek Siswa', 'link' => 'siswakarya', 'icon' => 'award'],
                    ['name' => 'BK & Prestasi Siswa', 'link' => 'bk', 'icon' => 'shield'],
                    ['name' => 'E-Perpustakaan & Barcode', 'link' => 'perpustakaan', 'icon' => 'book-open'],
                    ['name' => 'Induk Alumni & Komunitas', 'link' => 'alumni', 'icon' => 'users'],
                ],
            ],
            ['name' => 'SDM & Presensi GTK', 'link' => 'sdmgtk', 'icon' => 'briefcase', 'cbt' => '1', 'wali' => false],
            ['name' => 'Diagnostik & Remedial', 'link' => 'intervensibelajar', 'icon' => 'book-open', 'cbt' => '1', 'wali' => false],
            ['name' => 'Keuangan Institusi (RKAS)', 'link' => 'keuanganinstitusi', 'icon' => 'layers', 'cbt' => '1', 'wali' => false, 'show' => ($can_keuangan || $is_kepsek || $is_katu)],
            ['name' => 'Tahfidz & Karakter', 'link' => 'tahfidz', 'icon' => 'book', 'cbt' => '1', 'wali' => false],
            ['name' => 'UKS & Kantin Cashless', 'link' => 'layananpenunjang', 'icon' => 'heart', 'cbt' => '1', 'wali' => false],
            ['name' => 'Akreditasi BAN-PDM', 'link' => 'akreditasi', 'icon' => 'shield', 'cbt' => '1', 'wali' => false, 'show' => ($can_wakil_kepala || $is_katu)],
            ['name' => 'Tata Usaha & E-Surat', 'link' => 'persuratan', 'icon' => 'file-text', 'cbt' => '1', 'wali' => false, 'show' => ($can_wakil_kepala || $is_katu)],
            ['name' => 'Komunikasi Ortu', 'link' => 'komunikasi', 'icon' => 'message', 'cbt' => '1', 'wali' => false],
            [
                'name' => 'Studio AI Guru & Media', 'icon' => 'sparkles', 'cbt' => '1', 'wali' => false, 'is_ai' => true,
                'submenu' => [
                    ['name' => 'Dashboard Studio', 'link' => 'aistudio', 'icon' => 'activity'],
                    ['name' => 'Proyek Ajar Baru', 'link' => 'aistudio/proyek', 'icon' => 'layers'],
                    ['name' => 'Generator Slide (PPTX)', 'link' => 'aistudio/slide', 'icon' => 'file-text'],
                    ['name' => 'Generator Visual & Gambar', 'link' => 'aistudio/gambar', 'icon' => 'image'],
                    ['name' => 'Pustaka Media Saya', 'link' => 'aistudio/media', 'icon' => 'folder'],
                    ['name' => 'Asisten Obrolan Guru', 'link' => 'aichat', 'icon' => 'message'],
                ],
            ],
            [
                'name' => 'Wali Kelas', 'icon' => 'school', 'cbt' => '1', 'wali' => true,
                'submenu' => [
                    ['name' => 'Siswa', 'link' => 'walisiswa', 'icon' => 'users'],
                    ['name' => 'Struktur Kelas', 'link' => 'walistruktur', 'icon' => 'layers'],
                    ['name' => 'Catatan Wali', 'link' => 'walicatatan', 'icon' => 'edit'],
                    ['name' => 'Kas Kelas', 'link' => 'kaskelas', 'icon' => 'briefcase'],
                ],
            ],
            [
                'name' => 'E-Learning', 'icon' => 'book-open', 'cbt' => '0', 'wali' => false,
                'submenu' => [
                    ['name' => 'Jadwal Pelajaran', 'link' => 'kelasjadwal', 'icon' => 'calendar'],
                    ['name' => 'Materi', 'link' => 'kelasmateri/materi', 'icon' => 'file-text'],
                    ['name' => 'Tugas', 'link' => 'kelasmateri/tugas', 'icon' => 'clipboard'],
                    ['name' => 'Jadwal Materi/Tugas', 'link' => 'kelasmaterijadwal', 'icon' => 'clock'],
                    ['name' => 'Nilai Harian', 'link' => 'kelasstatus', 'icon' => 'check-square'],
                    ['name' => 'Kehadiran Harian', 'link' => 'kelasabsensiharian', 'icon' => 'user-check'],
                    ['name' => 'Kehadiran Bulanan', 'link' => 'kelasabsensibulanan', 'icon' => 'calendar'],
                    ['name' => 'Rekap Nilai', 'link' => 'kelasnilai', 'icon' => 'award'],
                    ['name' => 'Catatan Guru', 'link' => 'kelascatatan', 'icon' => 'edit'],
                ],
            ],
            [
                'name' => 'Ulangan / Ujian', 'icon' => 'graduation', 'cbt' => '1', 'wali' => false,
                'submenu' => [
                    ['name' => 'Bank Soal', 'link' => 'cbtbanksoal', 'icon' => 'folder'],
                    ['name' => 'Jadwal Ujian', 'link' => 'cbtjadwal', 'icon' => 'calendar'],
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
        'header' => 'PENILAIAN', 'cbt' => '0', 'wali' => false,
        'menu' => [
            ['name' => 'Rapor Merdeka & 8DPL', 'link' => 'rapormerdeka', 'icon' => 'award', 'cbt' => '1', 'wali' => false],
            ['name' => 'Export RDM & e-Rapor', 'link' => 'rdmexport', 'icon' => 'file-text', 'cbt' => '1', 'wali' => false],
            ['name' => 'Periksa Nilai', 'link' => 'rapor/rapornilaiguru', 'icon' => 'check-square', 'cbt' => '0', 'wali' => true],
            [
                'name' => 'Input Wali Kelas', 'icon' => 'clipboard', 'cbt' => '0', 'wali' => true,
                'submenu' => [
                    ['name' => 'Prestasi', 'link' => 'rapor/raporprestasi', 'icon' => 'award'],
                    ['name' => 'Kehadiran', 'link' => 'rapor/raporcatatan', 'icon' => 'user-check'],
                    ['name' => 'Kenaikan Kelas', 'link' => 'rapor/rapornaik', 'icon' => 'trending-up'],
                ],
            ],
            [
                'name' => 'Arsip & Nilai K-2013', 'icon' => 'layers', 'cbt' => '0', 'wali' => false,
                'submenu' => [
                    ['name' => 'KKM dan Bobot K13', 'link' => 'rapor/raporkkm', 'icon' => 'scale'],
                    ['name' => 'Indikator KI/KD', 'link' => 'rapor/raporkikd', 'icon' => 'book'],
                    ['name' => 'Input Nilai K13', 'link' => 'rapor/rapornilai', 'icon' => 'edit'],
                    ['name' => 'Sikap Spiritual (K13)', 'link' => 'rapor/raporspiritual', 'icon' => 'heart'],
                    ['name' => 'Sikap Sosial (K13)', 'link' => 'rapor/raporsosial', 'icon' => 'users'],
                ],
            ],
        ],
    ],
    [
        'header' => 'CETAK', 'cbt' => '0', 'wali' => true,
        'menu' => [
            ['name' => 'Rapor PTS', 'link' => 'rapor/cetakpts', 'icon' => 'printer', 'cbt' => '0', 'wali' => true],
            ['name' => 'Rapor Akhir', 'link' => 'rapor/cetakakhir', 'icon' => 'book', 'cbt' => '0', 'wali' => true],
            ['name' => 'Ledger', 'link' => 'rapor/cetakleger', 'icon' => 'file-text', 'cbt' => '0', 'wali' => true],
            ['name' => 'DKN', 'link' => 'rapor/dkn', 'icon' => 'layers', 'cbt' => '0', 'wali' => true],
        ],
    ],
    [
        'header' => 'ARSIP', 'cbt' => '0', 'wali' => true,
        'menu' => [
            ['name' => 'Arsip Rapor', 'link' => 'bukurapor', 'icon' => 'archive', 'cbt' => '0', 'wali' => true],
        ],
    ],
];
?>
<!-- Main Sidebar Container (Guru) -->
<aside class="main-sidebar sidebar-light-teal">
    <a href="<?= base_url('dashboard') ?>" class="brand-link">
        <img src="<?= $logo_app ?>" alt="<?= html_escape($app_name) ?>" class="brand-image" onerror="this.src='<?= base_url('assets/img/brand-mark.svg') ?>'">
        <div class="nos-brand-stack">
            <span class="brand-text"><?= html_escape($app_name) ?></span>
            <span class="nos-brand-sub"><?= html_escape($school_name) ?></span>
        </div>
    </a>

    <div class="sidebar">
        <div class="nos-sidebar-user-card">
            <img src="<?= $guru_avatar ?>" alt="<?= html_escape($guru_name) ?>" onerror="this.src='<?= base_url('assets/img/user.jpg') ?>'">
            <div class="nos-sidebar-user-info">
                <div class="nos-sidebar-user-name"><?= html_escape($guru_name) ?></div>
                <div class="nos-sidebar-user-role"><?= html_escape($guru_role) ?></div>
            </div>
        </div>

        <nav class="mb-4">
            <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent"
                data-widget="treeview" role="menu" id="tree-menus" data-accordion="false">
                <?php foreach ($guru_menus as $group):
                    if (!empty($group['wali']) && !$is_wali) continue;
                    ?>
                    <li class="nav-header" data-cbt="<?= $group['cbt'] ?>"><?= html_escape($group['header']) ?></li>
                    <?php foreach ($group['menu'] as $item):
                        if (!empty($item['wali']) && !$is_wali) continue;
                        if (array_key_exists('show', $item) && !$item['show']) continue;
                        if (!empty($item['submenu'])):
                            $is_open = !empty($item['is_ai']) && in_array($page, ['aistudio', 'aichat'], true);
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
                                        $sub_active = !$has_query && (($page . '/' . $pageact) === $sub_link || $page === $sub_link);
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
                            $item_link = strtolower($item['link']);
                            $item_active = (($page . '/' . $pageact) === $item_link || $page === $item_link);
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
            <input type="text" id="nosCmdInput" class="nos-cmd-input" placeholder="Ketik nama menu, mis. Bank Soal, Jadwal, Rapor..." autocomplete="off">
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
