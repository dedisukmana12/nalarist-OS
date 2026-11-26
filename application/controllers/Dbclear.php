<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Dbclear Controller — Pusat Manajemen Database, Pembersihan & Perawatan NOS
 * Memodernisasi sistem pengelolaan database madrasah:
 * - Pengelompokan modul cerdas (CBT, Riset/Literasi, BK/Karakter, Alumni, Profil Web, KBM)
 * - Safety Guard (Membedakan data transaksi semesteran vs data abadi master)
 * - Backup instan otomatis sebelum truncate
 * - Optimasi & analisis ukuran tabel real-time
 */
class Dbclear extends CI_Controller
{
    protected $currentUser;

    public function __construct()
    {
        parent::__construct();
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
        }
        if (!$this->ion_auth->is_admin()) {
            show_error('Hanya Administrator yang memiliki wewenang mengelola dan membersihkan database.', 403, 'Akses Terlarang');
        }

        $this->currentUser = $this->ion_auth->user()->row();
        $this->load->dbforge();
        $this->load->dbutil();
        $this->load->helper(['file', 'directory']);
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Settings_model', 'settings');
    }

    public function index()
    {
        $allTables = $this->db->list_tables();
        $catalog = $this->getTableCatalog();

        $modules = [
            'cbt' => [
                'nama' => 'Asesmen, Bank Soal & CBT Online',
                'icon' => 'laptop-code',
                'color' => 'primary',
                'keterangan' => 'Tabel log jawaban dan sesi ujian aman dibersihkan setiap pergantian semester/tahun ajaran.',
                'tables' => []
            ],
            'kbm' => [
                'nama' => 'KBM, Bahan Ajar & Presensi',
                'icon' => 'chalkboard-teacher',
                'color' => 'info',
                'keterangan' => 'Jadwal pelajaran, materi harian, dan riwayat presensi jam mengajar.',
                'tables' => []
            ],
            'rapor' => [
                'nama' => 'Penilaian & Rapor Digital',
                'icon' => 'file-signature',
                'color' => 'indigo',
                'keterangan' => 'Nilai harian, PTS, PAS, dan catatan wali kelas.',
                'tables' => []
            ],
            'riset_literasi' => [
                'nama' => 'Perpustakaan & Studio Riset (Guru/Siswa)',
                'icon' => 'book-reader',
                'color' => 'teal',
                'keterangan' => 'Katalog e-perpustakaan, karya tulis PTK guru, dan proyek inovasi PBL/P5 siswa.',
                'tables' => []
            ],
            'karakter_bk' => [
                'nama' => 'Karakter, Bimbingan Konseling & Prestasi',
                'icon' => 'hands-helping',
                'color' => 'warning',
                'keterangan' => 'Rekam konseling rahasia, portofolio apresiasi santri, dan tata tertib.',
                'tables' => []
            ],
            'alumni' => [
                'nama' => 'Induk Alumni & Komunitas Silaturahmi',
                'icon' => 'user-friends',
                'color' => 'purple',
                'keterangan' => 'Struktur kepengurusan, alumni terdaftar, agenda reuni, dan feed komunitas.',
                'tables' => []
            ],
            'portal_sistem' => [
                'nama' => 'Website Profil, AI & Sistem Inti',
                'icon' => 'sliders-h',
                'color' => 'secondary',
                'keterangan' => 'Konten CMS portal, basis pengetahuan AI, dan log aktivitas pengguna.',
                'tables' => []
            ],
            'master_inti' => [
                'nama' => 'Data Master Abadi (Sangat Terproteksi)',
                'icon' => 'shield-alt',
                'color' => 'danger',
                'keterangan' => 'Data identitas siswa, guru, akun, buku induk, dan pengaturan sekolah yang tidak boleh dihapus sembarangan.',
                'tables' => []
            ]
        ];

        $totalDbRows = 0;

        foreach ($allTables as $t) {
            $cat = $catalog[$t] ?? [
                'module' => 'portal_sistem',
                'label' => ucwords(str_replace('_', ' ', $t)),
                'tipe' => 'transaksi',
                'aman_dibersihkan' => true,
                'deskripsi' => 'Tabel pelengkap sistem'
            ];

            $modKey = $cat['module'] ?? 'portal_sistem';
            if (!isset($modules[$modKey])) {
                $modKey = 'portal_sistem';
            }

            $count = $this->db->count_all($t);
            $totalDbRows += $count;

            $modules[$modKey]['tables'][] = [
                'table'            => $t,
                'label'            => $cat['label'] ?? ucwords(str_replace('_', ' ', $t)),
                'total_rows'       => $count,
                'tipe'             => $cat['tipe'] ?? 'transaksi',
                'aman_dibersihkan' => $cat['aman_dibersihkan'] ?? true,
                'deskripsi'        => $cat['deskripsi'] ?? '-'
            ];
        }

        $data = [
            'judul'          => 'Pusat Manajemen Database & Pemeliharaan',
            'subjudul'       => 'Pembersihan Data Transaksi, Optimasi Tabel, dan Pemeliharaan Ekosistem Sekolah',
            'user'           => $this->currentUser,
            'profile'        => $this->dashboard->getProfileAdmin($this->currentUser->id),
            'setting'        => $this->dashboard->getSetting(),
            'tp'             => $this->dashboard->getTahun(),
            'tp_active'      => $this->dashboard->getTahunActive(),
            'smt'            => $this->dashboard->getSemester(),
            'smt_active'     => $this->dashboard->getSemesterActive(),
            'modules'        => $modules,
            'total_tables'   => count($allTables),
            'total_db_rows'  => $totalDbRows,
        ];

        $this->load->view('_templates/dashboard/_header', $data);
        $this->load->view('setting/manage_modern', $data);
        $this->load->view('_templates/dashboard/_footer', $data);
    }

    public function hapusTable()
    {
        $table = trim((string)$this->input->post('table', true));
        if (empty($table) || !$this->db->table_exists($table)) {
            $this->outputJson(['status' => false, 'message' => 'Tabel tidak ditemukan.'], 404);
            return;
        }

        // Safety Guard: Lindungi tabel master abadi
        $protectedTables = [
            'users', 'groups', 'users_groups', 'users_profile', 'setting',
            'master_guru', 'master_siswa', 'buku_induk', 'master_tp', 'master_smt',
            'master_kelas', 'master_jurusan', 'master_mapel'
        ];

        if (in_array($table, $protectedTables)) {
            $this->outputJson([
                'status' => false,
                'message' => "Tabel '{$table}' adalah tabel master abadi yang sangat terproteksi dan tidak diizinkan untuk dikosongkan!"
            ], 403);
            return;
        }

        // Backup otomatis sebelum dikosongkan
        $backupDir = './backups/';
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }

        $prefs = [
            'tables'      => [$table],
            'ignore'      => [],
            'format'      => 'txt',
            'filename'    => $table . '.sql',
            'add_drop'    => true,
            'add_insert'  => true,
            'newline'     => "\n"
        ];
        $backup = $this->dbutil->backup($prefs);
        $backupFilename = 'backup_' . $table . '_' . date('Y_m_d_H_i_s') . '.sql';
        write_file($backupDir . $backupFilename, $backup);

        // Truncate tabel
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->db->truncate($table);
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');

        $this->outputJson([
            'status'  => true,
            'message' => "Tabel '{$table}' berhasil dikosongkan. Salinan cadangan aman tersimpan di {$backupFilename}."
        ]);
    }

    public function optimize_database()
    {
        $res = $this->dbutil->optimize_database();
        $this->outputJson([
            'status'  => true,
            'message' => 'Seluruh indeks tabel database berhasil dioptimasi dan didefragmentasi.'
        ]);
    }

    private function outputJson($data, $code = 200)
    {
        $this->output->set_status_header($code)
                     ->set_content_type('application/json')
                     ->set_output(json_encode($data));
    }

    private function getTableCatalog()
    {
        return [
            // 1. CBT & Asesmen
            'cbt_bank_soal'         => ['module' => 'cbt', 'label' => 'Bank Soal Ujian', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Daftar butir soal yang diinput oleh dewan guru'],
            'cbt_durasi_siswa'      => ['module' => 'cbt', 'label' => 'Log Durasi Pengerjaan', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Waktu pengerjaan dan countdown timer siswa'],
            'cbt_jadwal'            => ['module' => 'cbt', 'label' => 'Jadwal Asesmen/Ujian', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Pengaturan waktu pelaksanaan ujian'],
            'cbt_jadwal_ujian'      => ['module' => 'cbt', 'label' => 'Alokasi Jadwal Ujian', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Relasi jadwal dan ruang ujian'],
            'cbt_kelas_ruang'       => ['module' => 'cbt', 'label' => 'Alokasi Ruang Kelas CBT', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Plotting kelas ke laboratorium/ruangan'],
            'cbt_kop_absensi'       => ['module' => 'cbt', 'label' => 'Kop Absensi Ujian', 'tipe' => 'konfigurasi', 'aman_dibersihkan' => false, 'deskripsi' => 'Header cetak daftar hadir'],
            'cbt_kop_berita'        => ['module' => 'cbt', 'label' => 'Kop Berita Acara', 'tipe' => 'konfigurasi', 'aman_dibersihkan' => false, 'deskripsi' => 'Header cetak berita acara'],
            'cbt_kop_kartu'         => ['module' => 'cbt', 'label' => 'Kop Kartu Peserta', 'tipe' => 'konfigurasi', 'aman_dibersihkan' => false, 'deskripsi' => 'Header cetak kartu ujian'],
            'cbt_nilai'             => ['module' => 'cbt', 'label' => 'Hasil Nilai CBT', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Perolehan skor ujian pilihan ganda dan esai'],
            'cbt_nomor_peserta'     => ['module' => 'cbt', 'label' => 'Nomor Peserta Ujian', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Nomor peserta ujian yang dicetak di kartu'],
            'cbt_pengawas'          => ['module' => 'cbt', 'label' => 'Jadwal Pengawas CBT', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Daftar guru pengawas ruang ujian'],
            'cbt_rekap'             => ['module' => 'cbt', 'label' => 'Rekapitulasi Ujian', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Arsip rekapitulasi nilai per jadwal'],
            'cbt_rekap_nilai'       => ['module' => 'cbt', 'label' => 'Rekap Skor Ujian', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Statistik nilai kelas'],
            'cbt_ruang'             => ['module' => 'cbt', 'label' => 'Master Ruang CBT', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Daftar laboratorium komputer fisik'],
            'cbt_sesi'              => ['module' => 'cbt', 'label' => 'Master Sesi Ujian', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Pengaturan Sesi 1, 2, 3'],
            'cbt_sesi_siswa'        => ['module' => 'cbt', 'label' => 'Plotting Sesi Siswa', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Penempatan siswa ke sesi tertentu'],
            'cbt_soal'              => ['module' => 'cbt', 'label' => 'Butir Soal & Kunci', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Isi naskah soal dan pilihan jawaban'],
            'cbt_soal_siswa'        => ['module' => 'cbt', 'label' => 'Lembar Jawaban Siswa', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Rekam jawaban siswa saat tes'],
            'cbt_token'             => ['module' => 'cbt', 'label' => 'Token Dinamis Ujian', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Kode token pembuka tes'],
            'cbt_jenis'             => ['module' => 'cbt', 'label' => 'Master Jenis Ujian', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Jenis asesmen (PTS, PAS, PAT, dll)'],

            // 2. KBM & Bahan Ajar
            'kelas_materi'          => ['module' => 'kbm', 'label' => 'Bahan Ajar & Tugas', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Materi guru dan lembar tugas'],
            'kelas_jadwal_kbm'      => ['module' => 'kbm', 'label' => 'Plot Jadwal KBM', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Jadwal tatap muka harian'],
            'kelas_jadwal_mapel'    => ['module' => 'kbm', 'label' => 'Plot Mapel Kelas', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Alokasi mapel per rombel'],
            'kelas_jadwal_materi'   => ['module' => 'kbm', 'label' => 'Jadwal Buka Materi', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Waktu publikasi bahan ajar'],
            'kelas_jadwal_tugas'    => ['module' => 'kbm', 'label' => 'Jadwal Batas Tugas', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Deadline pengumpulan tugas'],
            'kelas_catatan_mapel'   => ['module' => 'kbm', 'label' => 'Jurnal Guru di Kelas', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Observasi kegiatan belajar siswa'],
            'kelas_catatan_wali'    => ['module' => 'kbm', 'label' => 'Jurnal Binaan Wali', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Catatan bimbingan wali kelas'],
            'kelas_struktur'        => ['module' => 'kbm', 'label' => 'Susunan Pengurus Kelas', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Ketua kelas, bendahara, sekretaris'],
            'kelas_siswa'           => ['module' => 'kbm', 'label' => 'Penempatan Rombel Siswa', 'tipe' => 'transaksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Anggota kelas pada tahun pelajaran berjalan'],
            'kelas_ekstra'          => ['module' => 'kbm', 'label' => 'Peserta Ekstrakurikuler', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Pendaftaran ekskul santri'],
            'kelas_tugas'           => ['module' => 'kbm', 'label' => 'Daftar Tugas Siswa', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Penugasan harian guru'],
            'kurikulum_dokumen'     => ['module' => 'kbm', 'label' => 'Dokumen Kurikulum (CP/ATP)', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Perangkat ajar Kurikulum Merdeka'],
            'presensi_kbm_siswa'    => ['module' => 'kbm', 'label' => 'Presensi Scan Gerbang', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Log barcode scan gerbang siswa'],

            // 3. Rapor & Nilai
            'rapor_nilai_harian'    => ['module' => 'rapor', 'label' => 'Nilai Harian / Tugas', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Nilai formatif semester berjalan'],
            'rapor_nilai_pts'       => ['module' => 'rapor', 'label' => 'Nilai PTS / Sumatif Tengah', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Nilai tengah semester'],
            'rapor_nilai_akhir'     => ['module' => 'rapor', 'label' => 'Nilai Rapor Akhir', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Nilai raport tercetak'],
            'rapor_nilai_ekstra'    => ['module' => 'rapor', 'label' => 'Nilai Ekstrakurikuler', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Predikat nilai ekskul'],
            'rapor_nilai_sikap'     => ['module' => 'rapor', 'label' => 'Nilai Sikap Spiritual/Sosial', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Deskripsi karakter santri'],
            'rapor_catatan_wali'    => ['module' => 'rapor', 'label' => 'Catatan Rapor Wali Kelas', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Pesan kenaikan kelas di rapor'],
            'rapor_prestasi'        => ['module' => 'rapor', 'label' => 'Lampiran Prestasi Rapor', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Prestasi yang tercantum di buku rapor'],
            'rapor_naik'            => ['module' => 'rapor', 'label' => 'Status Kenaikan Kelas', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Keputusan naik/lulus siswa'],
            'rapor_kkm'             => ['module' => 'rapor', 'label' => 'Kriteria Ketuntasan (KKM)', 'tipe' => 'konfigurasi', 'aman_dibersihkan' => false, 'deskripsi' => 'Batas tuntas nilai mata pelajaran'],

            // 4. Riset & Literasi
            'perpustakaan_buku'      => ['module' => 'riset_literasi', 'label' => 'Katalog Buku Perpustakaan', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Koleksi buku fisik & e-book perpustakaan'],
            'perpustakaan_sirkulasi' => ['module' => 'riset_literasi', 'label' => 'Sirkulasi Peminjaman Buku', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Log peminjaman scan barcode & WA reminder'],
            'guru_karya_ilmiah'      => ['module' => 'riset_literasi', 'label' => 'Studio Riset & PTK Guru', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Naskah ilmiah dan modul ajar guru'],
            'siswa_proyek_portofolio'=> ['module' => 'riset_literasi', 'label' => 'Studio Proyek Siswa PBL/P5', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Karya inovasi dan portofolio santri'],

            // 5. Karakter, BK & Prestasi
            'bk_konseling'           => ['module' => 'karakter_bk', 'label' => 'Rekam Konseling Psikopedagogik', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Sesi bimbingan rahasia siswa & guru BK'],
            'bk_prestasi_siswa'      => ['module' => 'karakter_bk', 'label' => 'Portofolio Prestasi Siswa', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Capaian tahfidz, sains, olahraga & WA apresiasi'],
            'bk_kategori_prestasi'   => ['module' => 'karakter_bk', 'label' => 'Master Kategori Prestasi', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Standar poin penghargaan karakter'],
            'disiplin_catatan'       => ['module' => 'karakter_bk', 'label' => 'Catatan Pelanggaran Kedisiplinan', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Log ketertiban dan poin pelanggaran'],

            // 6. Induk Alumni & Komunitas
            'alumni_organisasi'      => ['module' => 'alumni', 'label' => 'Struktur Ikatan Alumni (IKAMA)', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Pengurus umum & pengurus angkatan'],
            'alumni_pengurus'        => ['module' => 'alumni', 'label' => 'Daftar Pejabat Pengurus Alumni', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Pejabat harian & koordinator wilayah'],
            'alumni_profil'          => ['module' => 'alumni', 'label' => 'Direktori Profil Alumni', 'tipe' => 'master', 'aman_dibersihkan' => false, 'deskripsi' => 'Data karir, kampus & domisili alumni'],
            'alumni_reuni'           => ['module' => 'alumni', 'label' => 'Agenda Reuni & Silaturahmi', 'tipe' => 'transaksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Temu kangen akbar & angkatan'],
            'alumni_reuni_rsvp'      => ['module' => 'alumni', 'label' => 'Konfirmasi Kehadiran (RSVP)', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Pendaftaran peserta reuni'],
            'alumni_forum_post'      => ['module' => 'alumni', 'label' => 'Feed Beranda Komunitas Alumni', 'tipe' => 'transaksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Postingan loker, warta, & baksos'],
            'alumni_forum_komentar'  => ['module' => 'alumni', 'label' => 'Komentar Komunitas Alumni', 'tipe' => 'transaksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Tanggapan diskusi alumni'],
            'alumni_otp'             => ['module' => 'alumni', 'label' => 'Log OTP WhatsApp Alumni', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Token verifikasi masuk cepat'],

            // 7. Master Abadi & Sistem
            'users'                  => ['module' => 'master_inti', 'label' => 'Akun Pengguna Sistem', 'tipe' => 'master_terproteksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Login admin, guru, siswa, dan orang tua'],
            'master_guru'            => ['module' => 'master_inti', 'label' => 'Master Data Dewan Guru', 'tipe' => 'master_terproteksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Biodata dan NIP tenaga pendidik'],
            'master_siswa'           => ['module' => 'master_inti', 'label' => 'Master Data Siswa Aktif', 'tipe' => 'master_terproteksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Biodata santri / peserta didik'],
            'buku_induk'             => ['module' => 'master_inti', 'label' => 'Buku Induk Siswa Abadi', 'tipe' => 'master_terproteksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Arsip abadi akreditasi sekolah'],
            'master_kelas'           => ['module' => 'master_inti', 'label' => 'Master Rombongan Belajar', 'tipe' => 'master_terproteksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Data rombel kelas'],
            'master_mapel'           => ['module' => 'master_inti', 'label' => 'Master Mata Pelajaran', 'tipe' => 'master_terproteksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Kurikulum mata pelajaran sekolah'],
            'master_tp'              => ['module' => 'master_inti', 'label' => 'Master Tahun Pelajaran', 'tipe' => 'master_terproteksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Tahun ajaran aktif'],
            'master_smt'             => ['module' => 'master_inti', 'label' => 'Master Semester', 'tipe' => 'master_terproteksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Semester ganjil/genap'],
            'setting'                => ['module' => 'master_inti', 'label' => 'Pengaturan Global Sekolah', 'tipe' => 'master_terproteksi', 'aman_dibersihkan' => false, 'deskripsi' => 'Identitas madrasah, logo, dan kepala sekolah'],
            'log'                    => ['module' => 'portal_sistem', 'label' => 'Audit Trail Aktivitas Sistem', 'tipe' => 'transaksi', 'aman_dibersihkan' => true, 'deskripsi' => 'Rekam jejak login dan operasi pengguna'],
        ];
    }
}
