# 🗄️ Dokumentasi Arsitektur Database & Maintenance NOS (Nalarist Operating System)

Dokumentasi ini menjelaskan pembaruan menyeluruh sistem manajemen database NOS (`/dbclear` & `/dbmanager`), transformasi dari warisan lama (legacy CBT 2020) menuju **Pusat Manajemen Database Terintegrasi Ekosistem Modern**.

---

## 🌟 1. Latar Belakang & Masalah Sistem Lama

Pada versi warisan terdahulu:
1. **Daftar Tabel Statis & Ketinggalan Zaman**: Halaman `dbclear` mengandalkan berkas JSON statis (`assets/app/db/database.json`) yang dibuat pada tahun 2020, hanya mendaftarkan ~17 tabel transaksi CBT lama.
2. **Ketiadaan Modul Baru**: Seluruh tabel modul modern (KBM Digital, Presensi Gerbang & Kelas, Rapor Kurikulum Merdeka & RDM, Riset & Perpustakaan Digital, Bimbingan Konseling & Prestasi, Induk Alumni & Komunitas, CMS Web Profil & Portal) tidak terakomodasi dan tidak dapat dipelihara dari UI.
3. **Risiko Integritas**: Tidak ada pengelompokan yang jelas antara tabel transaksi seasonal (yang aman dikosongkan saat pergantian semester/tahun ajaran) dan tabel master inti sekolah.

---

## 🚀 2. Solusi & Inovasi Baru: Pusat Manajemen Database Bento

Melalui controller [Dbclear.php](file:///var/www/nos/application/controllers/Dbclear.php) dan antarmuka [manage_modern.php](file:///var/www/nos/application/views/setting/manage_modern.php), sistem database kini mengadopsi standar Enterprise:

### 🧩 A. Pembagian 8 Klaster Modul Terpadu
Sistem mengelompokkan 50+ tabel aktif ke dalam 8 kategori fungsional:
1. **Asesmen & CBT (`cbt`)**: Bank soal, jadwal ujian, durasi pengerjaan siswa, nilai CBT, log jawaban, dan rekap nilai.
2. **Kegiatan Belajar Mengajar (`kbm`)**: Materi pelajaran, tugas siswa, rekap presensi KBM harian, dan jurnal guru.
3. **Penilaian & Rapor Madrasah (`rapor`)**: Catatan wali kelas, rekap nilai semester, rapor K13, dan Kurikulum Merdeka.
4. **Perpustakaan & Riset Sekolah (`riset_literasi`)**: Sirkulasi barcode buku, direktori e-book, portofolio karya tulis guru (PTK), dan riset proyek siswa (PBL/P5-PPRA).
5. **Karakter, Disiplin & BK (`karakter_bk`)**: Konseling siswa, pemanggilan orang tua, rekam poin disiplin santri, dan penghargaan prestasi siswa.
6. **Induk Alumni & Komunitas (`alumni`)**: Struktur pengurus ikatan alumni, profil alumni lintas generasi, agenda reuni & RSVP, postingan loker, dan forum kabar alumni.
7. **Portal & Sistem Log (`portal_sistem`)**: Berita portal sekolah, galeri kegiatan, log audit trail, dan log pengiriman notifikasi WhatsApp/FCM.
8. **Master Inti & Konfigurasi Abadi (`master_inti`)**: Data master siswa, guru, kelas, mapel, tahun pelajaran, pengaturan sekolah, dan buku induk.

---

### 🛡️ B. Safety Guard & Proteksi Berlapis (Zero Risk)
1. **Imunitas Data Master Abadi**:
   Tabel bertipe `master_terproteksi` seperti `users`, `groups`, `master_guru`, `master_siswa`, `buku_induk`, `setting`, `master_kelas`, `master_mapel` **secara mutlak dikunci dan diblokir dari aksi Truncate/Hapus**. Tombol aksi dimatikan (`disabled`) pada antarmuka dan divalidasi ganda di level controller.
2. **Otomatisasi Backup Sebelum Truncate**:
   Ketika administrator menekan tombol **"Bersihkan"** pada tabel transaksi seasonal (misalnya `cbt_durasi_siswa`), sistem secara otomatis menjalankan `mysqldump` lokal ke folder `backups/` sesaat sebelum eksekusi `TRUNCATE TABLE`. Riwayat cadangan langsung dapat diakses dan dipulihkan di menu Backup.
3. **Optimasi & Defragmentasi Indeks 1-Klik**:
   Tersedia fitur `optimize_database()` yang menjalankan perintah `OPTIMIZE TABLE` secara otomatis ke seluruh tabel untuk me-reclaim ruang disk VPS yang terfragmentasi setelah transaksi ujian massal selesai.

---

## 🧭 3. Restrukturisasi Navigasi Sidebar

Menu pada navigasi bilah sisi (Sidebar) diperbarui agar representatif dan ramah pengguna:
- **Menu Utama**: `Database & Maintenance` (ikon `fas fa-database`)
  - Submenu 1: `Pusat Manajemen Database` &rarr; mengarah ke `/dbclear`
  - Submenu 2: `Cadangan & Pemulihan (Backup)` &rarr; mengarah ke `/dbmanager`

---

## 🧪 4. Standar Pengujian & Kualitas

Modul ini telah divalidasi melalui 2 instrumen pengujian komprehensif:
1. **Web Views Audit Suite** (`php tests/test_web_views_audit.php`):
   - **56 / 56 Rute PASSED** (HTTP 200, bebas error PHP 8.1, termasuk rute `/dbclear` dan `/dbmanager`).
2. **Mobile REST API E2E Suite** (`php tests/test_mobile_api_e2e.php`):
   - **16 / 16 Endpoint PASSED** (Siswa Kiosk, Guru Radar, Orang Tua, FCM Device Registration, Presensi Gerbang).
