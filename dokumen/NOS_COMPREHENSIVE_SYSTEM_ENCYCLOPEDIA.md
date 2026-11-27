# 📖 ENSIKLOPEDIA & BUKU PUTIH ARSITEKTUR SISTEM NOS (NALARIST OPERATING SYSTEM)

> **Dokumen Resmi Arsitektur & Direktori Modul Menyeluruh (End-to-End)**  
> **Platform:** NOS Madrasah Management & Smart Education Operating System  
> **Versi:** 2.4-LTS (Multi-Tenant, PHP 8.1 Hardened, AI-Assisted, WhatsApp-Integrated)  
> **Total Modul Inti:** 82 Controller, 31 Model, 16 Endpoint Mobile REST API  

---

## 🗺️ PETA EKOSISTEM UTAMA (ECOSYSTEM MATRIX)

Aplikasi NOS dirancang dengan pendekatan modular terintegrasi yang melayani **7 Entitas Pengguna (Multi-Stakeholder)**:
1. **Super Admin / SaaS Owner & Administrator Madrasah**
2. **Dewan Guru & Pendidik (KBM & Riset)**
3. **Guru Bimbingan Konseling (BK) & Wali Kelas**
4. **Waka Kesiswaan, Waka Kurikulum, Waka Sarpras, Waka Humas**
5. **Siswa & Santri (Belajar, Ujian Kiosk, Portofolio & PBL)**
6. **Orang Tua / Wali Santri (Monitoring Real-time via Web & Mobile)**
7. **Masyarakat Umum & Calon Santri Baru (Website Profil CMS & PPDB)**

```
┌─────────────────────────────────────────────────────────────────────────────────┐
│                          PORTAL PUBLIK & CALON SANTRI                            │
│           [Website Profil CMS] ── [PPDB Online] ── [Brosur Digital]             │
└────────────────────────────────────────┬────────────────────────────────────────┘
                                         ▼
┌─────────────────────────────────────────────────────────────────────────────────┐
│                      CORE OPERATING SYSTEM MADRASAH (NOS)                       │
├───────────────────────┬─────────────────────────┬───────────────────────────────┤
│    MANAJEMEN KBM      │    KESISWAAN & KARAKTER │     AKADEMIK & ASESMEN        │
│ • Jadwal Generator    │ • Kedisiplinan & Poin   │ • Bank Soal & CBT Online      │
│ • Materi & Tugas      │ • Bimbingan Konseling   │ • Kiosk Anti-Cheat Lock       │
│ • Presensi QR Gerbang │ • Portofolio Prestasi   │ • Rekap Nilai & Analisis      │
│ • Jurnal Mengajar     │ • Studio Siswa PBL/P5   │ • Rapor Digital Madrasah      │
├───────────────────────┼─────────────────────────┼───────────────────────────────┤
│  RISET & LITERASI     │    KEUANGAN & SARPRAS   │     KOLABORASI & PARENTING    │
│ • Studio Riset Guru   │ • SPP & Tagihan Siswa   │ • Portal / App Mobile Ortu    │
│ • E-Perpustakaan      │ • Kas Kelas Real-time   │ • WhatsApp Gateway Broadcast  │
│ • Sirkulasi Barcode   │ • Inventaris & Sarpras  │ • Pengumuman Terjadwal        │
└───────────────────────┴─────────────────────────┴───────────────────────────────┘
                                         ▲
┌─────────────────────────────────────────────────────────────────────────────────┐
│                      AI INTEGRATION & KNOWLEDGE ENGINE                          │
│     [AI Copilot Guru] ── [AI Socratic Mentor] ── [AI Counselor Advisor]         │
└─────────────────────────────────────────────────────────────────────────────────┘
```

---

## 🏛️ KLASIFIKASI & DOKUMENTASI LENGKAP 82 MODUL CONTROLLER

Berikut adalah dokumentasi fungsional dari seluruh controller yang ada di platform NOS:

### 1. Modul Manajemen Akademik, Kurikulum & Jadwal Otomatis
| Controller | File Path | Fungsi & Cakupan Sistem |
| :--- | :--- | :--- |
| `Kurikulum.php` | `application/controllers/Kurikulum.php` | Manajemen struktur kurikulum K13 & Kurikulum Merdeka, Capaian Pembelajaran (CP), Tujuan Pembelajaran (TP), dan Alur Tujuan Pembelajaran (ATP). |
| `Jadwalgenerator.php` | `application/controllers/Jadwalgenerator.php` | Algoritma *genetic/constraint-based* penjadwalan KBM otomatis: menghindari bentrok jam mengajar guru, ketersediaan ruang kelas, dan distribusi mapel proporsional. |
| `Kelasjadwal.php` | `application/controllers/Kelasjadwal.php` | Tampilan jadwal pelajaran mingguan per kelas, per guru, dan unduhan PDF jadwal kelas. |
| `Datamapel.php` | `application/controllers/Datamapel.php` | Master data mata pelajaran, kategori kelompok mapel (Pendidikan Agama Islam, Umum, Mulok, Peminatan), dan Kriteria Ketuntasan Minimal (KKM). |
| `Jurusanmapel.php` | `application/controllers/Jurusanmapel.php` | Pemetaan alokasi mata pelajaran khusus per peminatan/jurusan (IPA, IPS, Keagamaan/MAK). |
| `Datakelas.php` | `application/controllers/Datakelas.php` | Master rombongan belajar (rombel), penetapan wali kelas, tingkat kelas, dan kuota ruang kelas. |
| `Datatahun.php` | `application/controllers/Datatahun.php` | Pengaturan Tahun Pelajaran (TP) aktif dan Semester (Ganjil/Genap) yang mengontrol status transaksi data global. |
| `Datajurusan.php` | `application/controllers/Datajurusan.php` | Master data peminatan keahlian/jurusan madrasah. |

---

### 2. Modul Pembelajaran Digital, Materi & Presensi KBM (Learning Management)
| Controller | File Path | Fungsi & Cakupan Sistem |
| :--- | :--- | :--- |
| `Kelasmateri.php` | `application/controllers/Kelasmateri.php` | Manajemen bahan ajar digital guru (modul teks, slide, link YouTube/Drive) dan penugasan terstruktur untuk siswa. |
| `Kelasmaterijadwal.php` | `application/controllers/Kelasmaterijadwal.php` | Penjadwalan buka-tutup akses materi otomatis sesuai jam pelajaran berlangsung. |
| `Kelasabsensiharian.php` | `application/controllers/Kelasabsensiharian.php` | Presensi siswa harian per jam pelajaran (Hadir, Sakit, Izin, Alpa) yang diisi oleh guru pengampu saat KBM. |
| `Kelasabsensibulanan.php` | `application/controllers/Kelasabsensibulanan.php` | Rekapitulasi presensi bulanan dan semesteran siswa untuk dasar penilaian sikap dan kehadiran rapor. |
| `Kelascatatan.php` | `application/controllers/Kelascatatan.php` | Jurnal catatan guru mengenai interaksi belajar siswa di kelas dan observasi sikap. |
| `Kelasnilai.php` | `application/controllers/Kelasnilai.php` | Penginputan nilai tugas harian, PR, dan portofolio materi ajar. |
| `Kelasstatus.php` | `application/controllers/Kelasstatus.php` | Monitoring real-time aktivitas belajar siswa di kelas virtual (sudah membaca materi / belum). |
| `Presensi.php` | `application/controllers/Presensi.php` | Modul presensi gerbang sekolah berbasis Scan Barcode/QR Code (Kartu Pelajar/Santri & Guru Piket) dengan integrasi notifikasi WA otomatis ke orang tua saat siswa tiba atau pulang. |

---

### 3. Modul Asesmen & Computer-Based Testing (CBT Engine)
NOS memiliki sistem CBT mandiri berskala besar yang mendukung puluhan ribu butir soal dan tahan gangguan koneksi:

| Controller | File Path | Fungsi & Cakupan Sistem |
| :--- | :--- | :--- |
| `Cbtbanksoal.php` | `application/controllers/Cbtbanksoal.php` | Bank soal ujian: mendukung pilihan ganda biasa, pilihan ganda kompleks (multi-jawaban), menjodohkan (*matching*), isian singkat, dan esai dengan gambar/audio embed. |
| `Cbtjadwal.php` | `application/controllers/Cbtjadwal.php` | Penjadwalan ujian, durasi menit pengerjaan, batas keterlambatan, pengacakan soal, dan pengacakan opsi jawaban. |
| `Cbtruang.php` | `application/controllers/Cbtruang.php` | Manajemen ruang ujian fisik laboratorium komputer atau kelas. |
| `Cbtsesi.php` | `application/controllers/Cbtsesi.php` | Pembagian sesi ujian bertahap (Sesi 1, 2, 3) untuk efisiensi perangkat komputer/laptop madrasah. |
| `Cbtsesisiswa.php` | `application/controllers/Cbtsesisiswa.php` | Alokasi penempatan siswa ke kombinasi Ruang, Sesi, dan Nomor Meja. |
| `Cbtnomorpeserta.php` | `application/controllers/Cbtnomorpeserta.php` | Generator dan pencetak Kartu Peserta Ujian resmi dilengkapi foto dan QR autentikasi. |
| `Cbtpengawas.php` | `application/controllers/Cbtpengawas.php` | Penugasan guru pengawas ruang ujian dan berita acara pengawasan. |
| `Cbtstatus.php` | `application/controllers/Cbtstatus.php` | **Live Radar Ujian:** Monitoring status siswa yang sedang login, durasi tersisa, jawaban terkirim, serta fitur reset login jika siswa terkendala perangkat. |
| `Cbttoken.php` | `application/controllers/Cbttoken.php` | Generator token dinamis untuk keamanan pembukaan ujian di ruang kelas. |
| `Cbtnilai.php` | `application/controllers/Cbtnilai.php` | Penilaian otomatis untuk soal objektif dan koreksi cepat esai oleh guru mapel. |
| `Cbtrekap.php` | `application/controllers/Cbtrekap.php` | Rekapitulasi nilai per kelas dan ekspor ke format Excel / Spreadsheet. |
| `Cbtanalisis.php` | `application/controllers/Cbtanalisis.php` | Analisis butir soal psikometrik: tingkat kesukaran (*difficulty index*), daya beda, dan efektivitas pengecoh. |
| `Cbtcetak.php` | `application/controllers/Cbtcetak.php` | Cetak Berita Acara Pelaksanaan, Daftar Hadir Peserta, dan Leger Nilai Ujian. |
| `Cbtalokasi.php` | `application/controllers/Cbtalokasi.php` | Pengaturan alokasi butir soal per jadwal ujian. |
| `Cbtjenis.php` | `application/controllers/Cbtjenis.php` | Master jenis asesmen (Penilaian Harian, PTS, PAS, PAT, Asesmen Madrasah / AM, Gladi Bersih). |
| `Hasilujian.php` | `application/controllers/Hasilujian.php` | Antarmuka siswa untuk mereview hasil ujian yang telah diselesaikan (jika diizinkan oleh guru). |

---

### 4. Modul Kesiswaan, Kedisiplinan, Karakter & Bimbingan Konseling (BK)
| Controller | File Path | Fungsi & Cakupan Sistem |
| :--- | :--- | :--- |
| `Kesiswaan.php` | `application/controllers/Kesiswaan.php` | Pusat operasional Waka Kesiswaan: Program Kerja, MATSAMA, Ekstrakurikuler, OSIM/LDKS, Talenta (OMI), dan Layanan Kesejahteraan (PIP & UKS). |
| `Kedisiplinan.php` | `application/controllers/Kedisiplinan.php` | Sistem tata tertib madrasah: pencatatan pelanggaran, bobot poin pelanggaran, ambang batas SP1/SP2/SP3, dan panggilan wali santri. |
| `Bk.php` | `application/controllers/Bk.php` | **Modul BK & Portofolio Apresiasi Prestasi Siswa:** Rekam konseling rahasia (*is_rahasia*), apresiasi prestasi (Tahfidz, Sains, Olahraga), notifikasi WA orang tua, Radar Kerentanan Siswa, dan AI Counselor Copilot. |
| `Siswakarya.php` | `application/controllers/Siswakarya.php` | **Studio Proyek Inovasi Siswa (PBL / P5-PPRA):** Tempat siswa mendokumentasikan riset ilmiah/proyek karya, didampingi AI Socratic Mentor, dikurasi guru, dan terbit di e-perpustakaan. |
| `Profilsiswa.php` | `application/controllers/Profilsiswa.php` | Rekam biodata lengkap santri, riwayat keluarga, latar belakang sosial, dan rekap capaian akademik. |
| `Dataalumni.php` | `application/controllers/Dataalumni.php` | Penelusuran lulusan (*tracer study*), data alumni yang melanjutkan ke PTN/Timur Tengah/Dunia Kerja. |

---

### 5. Modul Riset Pendidik & Perpustakaan Digital (Knowledge & Literacy)
| Controller | File Path | Fungsi & Cakupan Sistem |
| :--- | :--- | :--- |
| `Gurukarya.php` | `application/controllers/Gurukarya.php` | **Studio Karya Tulis & Riset Guru:** Pendampingan pembuatan Penelitian Tindakan Kelas (PTK), Modul Ajar Kurikulum Merdeka, Jurnal Ilmiah, dengan AI Academic Coach & auto-publish ke perpustakaan. |
| `Perpustakaan.php` | `application/controllers/Perpustakaan.php` | **E-Perpustakaan & Sirkulasi Barcode:** Katalog buku fisik & digital (E-Book), peminjaman instan scan barcode, pelacakan stok, dan pengingat jatuh tempo via WhatsApp. |
| `Aiknowledge.php` | `application/controllers/Aiknowledge.php` | Basis pengetahuan (Knowledge Base) AI: dokumen visi-misi sekolah, SOP, kalender akademik, dan pedoman santri untuk rujukan AI. |
| `Aichat.php` | `application/controllers/Aichat.php` | Antarmuka interaksi asisten AI terpadu untuk staf madrasah dalam merumuskan kebijakan atau bahan pembelajaran. |
| `Aigenerator.php` | `application/controllers/Aigenerator.php` | Generator instan teks pidato, surat dinas, silabus ajar, dan draf sambutan berbasis data madrasah. |

---

### 6. Modul Penilaian, Buku Induk & Rapor Digital (RDM Sync)
| Controller | File Path | Fungsi & Cakupan Sistem |
| :--- | :--- | :--- |
| `Rapor.php` | `application/controllers/Rapor.php` | Pengolahan nilai rapor: nilai akhir pengetahuan, keterampilan, deskripsi capaian kompetensi otomatis, predikat, dan nilai ekstrakurikuler. |
| `Bukurapor.php` | `application/controllers/Bukurapor.php` | Desain layout dan cetak Lembar Rapor Digital resmi madrasah (A4/Folio) lengkap dengan tanda tangan kepala madrasah dan barcode validasi. |
| `Bukuinduk.php` | `application/controllers/Bukuinduk.php` | Buku Induk Siswa Digital: arsip abadi data peserta didik dari mulai diterima hingga lulus, memenuhi standar akreditasi BAN-S/M. |
| `Rdmexport.php` | `application/controllers/Rdmexport.php` | Jembatan sinkronisasi data nilai ke Rapor Digital Madrasah (RDM Kemenag RI) via template Excel kompatibel. |
| `Walisiswa.php` | `application/controllers/Walisiswa.php` | Dashboard kerja Wali Kelas: mengelola rekap kelas binaan, absensi kolektif, dan pengesahan kenaikan kelas. |
| `Walicatatan.php` | `application/controllers/Walicatatan.php` | Catatan narasi perkembangan karakter siswa dari wali kelas yang tampil di rapor. |
| `Walistruktur.php` | `application/controllers/Walistruktur.php` | Susunan pengurus kelas (Ketua Kelas, Sekretaris, Bendahara) di bawah bimbingan wali kelas. |

---

### 7. Modul Hubungan Masyarakat (Humas), Sarpras & Keuangan
| Controller | File Path | Fungsi & Cakupan Sistem |
| :--- | :--- | :--- |
| `Humas.php` | `application/controllers/Humas.php` | Hubungan Masyarakat: publikasi warta madrasah, kerja sama kemitraan/MoU, dan penyusunan agenda kegiatan eksternal. |
| `Sarpras.php` | `application/controllers/Sarpras.php` | Sarana dan Prasarana: inventaris aset gedung, ruang kelas, laboratorium, pencatatan kondisi barang (baik/rusak), dan pengadaan. |
| `Keuangan.php` | `application/controllers/Keuangan.php` | Manajemen pos pembayaran keuangan sekolah (SPP bulanan, uang gedung, seragam, kegiatan) dan riwayat mutasi kas. |
| `Kaskelas.php` | `application/controllers/Kaskelas.php` | Pembukuan kas kelas santri yang transparan, dapat dipantau oleh bendahara kelas, wali kelas, dan orang tua. |
| `Komunikasi.php` | `application/controllers/Komunikasi.php` | Manajemen pusat pengiriman pesan broadcast (WhatsApp & Notifikasi App) ke kelompok guru, siswa, atau wali santri. |
| `Pengumuman.php` | `application/controllers/Pengumuman.php` | Papan pengumuman internal madrasah berbasis role dan penargetan audiens. |

---

### 8. Modul Publik, CMS Profil Sekolah & PPDB Online
| Controller | File Path | Fungsi & Cakupan Sistem |
| :--- | :--- | :--- |
| `Webprofile.php` | `application/controllers/Webprofile.php` | CMS Pengelola Website Profil: Profil, Visi-Misi, Tenaga Pendidik, Galeri Prestasi, Berita, dan AI Content Copilot (berbasis data riil internal). |
| `Portal.php` | `application/controllers/Portal.php` | Halaman depan publik madrasah dengan performa tinggi, responsive mobile, Technical SEO lengkap (JSON-LD, OpenGraph, Sitemap XML). |
| `Ppdb.php` | `application/controllers/Ppdb.php` | Penerimaan Peserta Didik Baru (PPDB/PMBM) online: formulir pendaftaran, upload berkas persyaratan, cetak kartu tes, dan pengumuman kelulusan. |
| `Landing.php` | `application/controllers/Landing.php` | Landing page promosi utama ekosistem NOS SaaS untuk menarik madrasah baru. |

---

### 9. Modul Khusus Peran Pengguna (Role-Specific Portals)
| Controller | File Path | Fungsi & Cakupan Sistem |
| :--- | :--- | :--- |
| `Useradmin.php` | `application/controllers/Useradmin.php` | Manajemen akun administrator madrasah dan hak akses sistem. |
| `Userguru.php` | `application/controllers/Userguru.php` | Manajemen profil akun dewan guru dan tenaga kependidikan. |
| `Usersiswa.php` | `application/controllers/Usersiswa.php` | Manajemen akun siswa, generator username & password acak massal. |
| `Userorangtua.php` | `application/controllers/Userorangtua.php` | Pemetaan relasi akun orang tua/wali ke data anak santri di madrasah. |
| `Orangtua.php` | `application/controllers/Orangtua.php` | **Portal Khusus Orang Tua:** Melihat presensi kehadiran anak hari ini, tagihan SPP, nilai ujian, catatan kedisiplinan, dan pengajuan izin/sakit. |
| `Siswa.php` | `application/controllers/Siswa.php` | Portal siswa: akses tugas, materi ajar, pengumuman, dan riwayat nilai. |
| `Guruview.php` | `application/controllers/Guruview.php` | Antarmuka ringkas khusus guru saat mengajar di kelas. |

---

### 10. Modul REST API, SaaS Multi-Tenant & Utilitas Sistem
| Controller | File Path | Fungsi & Cakupan Sistem |
| :--- | :--- | :--- |
| `Api.php` | `application/controllers/Api.php` | **Mobile REST API Suite (16 Endpoint):** Auth JWT, FCM Device Token, CBT Kiosk Lock, Barcode Gerbang, Radar KBM Guru, dan Portofolio Ortu. |
| `Saasowner.php` | `application/controllers/Saasowner.php` | Panel Super Admin: manajemen penyewa (*tenant madrasah*), pemantauan kuota penyimpanan, dan lisensi langganan. |
| `Settings.php` | `application/controllers/Settings.php` | Konfigurasi global sekolah: nama madrasah, logo, NSM/NPSN, kepala madrasah, alamat, dan tema visual. |
| `Dbmanager.php` | `application/controllers/Dbmanager.php` | Backup & restore database, perbaikan indeks tabel, dan perawatan performa query. |
| `Dbclear.php` | `application/controllers/Dbclear.php` | Utilitas pembersihan data transaksi ujian lama / reset semesteran secara aman. |
| `Auth.php` | `application/controllers/Auth.php` | Sistem autentikasi multifungsi (Ion Auth) dengan proteksi anti brute-force dan CSRF token. |
| `Update.php` | `application/controllers/Update.php` | Skrip migrasi skema database otomatis saat rilis versi baru diterapkan. |
| `Install.php` | `application/controllers/Install.php` | Wizard instalasi awal madrasah baru pada arsitektur multi-tenant. |
| `Compare.php` | `application/controllers/Compare.php` | Alat audit perbandingan skema tabel database staging vs produksi. |

---

## 💾 DIREKTORI 31 MODEL (DATABASE LAYER)

Setiap model bertanggung jawab atas isolasi query SQL, integritas skema mandiri (`ensureTables()`), dan efisiensi indexing:

1. `Aiknowledge_model.php` — Vektor pencarian & knowledge base internal sekolah.
2. `Aichat_model.php` — Log sesi percakapan asisten AI sekolah.
3. `Bk_model.php` — Transaksi konseling psikopedagogik, portofolio prestasi & notifikasi WA.
4. `Cbt_model.php` — Engine pemrosesan butir soal, kalkulasi skor objektif & esai CBT.
5. `Dashboard_model.php` — Agregasi metrik KPI untuk ringkasan beranda pengguna.
6. `Dropdown_model.php` — Penyedia data hierarkis cepat untuk elemen UI (kelas, mapel, jurusan).
7. `Gurukarya_model.php` — Manajemen naskah PTK, modul ajar & publikasi buku guru.
8. `Humas_model.php` — Transaksi kemitraan, warta publikasi, dan kehumasan madrasah.
9. `Install_model.php` — Inisialisasi skema tabel awal tenant baru.
10. `Ion_auth_model.php` — Manajemen kredensial, role, grup wewenang pengguna.
11. `Jadwal_generator_model.php` — Logika komputasi penjadwalan KBM bebas bentrok.
12. `Kedisiplinan_model.php` — Akumulasi poin pelanggaran, batas SP, dan tindak lanjut wali.
13. `Kelas_model.php` — Relasi rombel, penugasan guru mapel, dan keterlibatan siswa.
14. `Kesiswaan_model.php` — Program kerja, kegiatan OSIM, ekstrakurikuler, dan beasiswa.
15. `Keuangan_model.php` — Tagihan biaya pendidikan santri, pembayaran, dan buku kas.
16. `Komunikasi_model.php` — Antrean pesan WhatsApp dan riwayat pengiriman notifikasi.
17. `Kurikulum_model.php` — Struktur kurikulum K13 & Kurikulum Merdeka (CP/TP/ATP).
18. `Log_model.php` — Pencatatan audit trail aktivitas sistem dan rekam jejak pengguna.
19. `Master_model.php` — Master siswa, guru, kelas, mapel, dan kalender pendidikan.
20. `Orangtua_model.php` — Query agregasi data anak khusus tampilan akun wali santri.
21. `Perpustakaan_model.php` — Sirkulasi barcode buku, katalog e-book, dan stok buku.
22. `Post_model.php` — Pengelolaan artikel dan pengumuman website profil.
23. `Ppdb_model.php` — Jalur seleksi, berkas pendaftar, dan status verifikasi calon siswa.
24. `Presensi_model.php` — Log presensi scan barcode gerbang dan GPS sekolah.
25. `Rapor_model.php` — Kalkulasi nilai rapor, bobot KD, dan deskripsi capaian otomatis.
26. `Saasowner_model.php` — Database routing multi-tenant dan lisensi madrasah.
27. `Sarpras_model.php` — Pencatatan aset ruang, perlengkapan, dan status kelayakan.
28. `Settings_model.php` — Key-value konfigurasi madrasah dan identitas sekolah.
29. `Siswakarya_model.php` — Riset proyek PBL siswa, kurasi guru & portofolio santri.
30. `Users_model.php` — Operasi CRUD profil akun pengguna.
31. `Webprofile_model.php` — Manajemen konten web profil, metadata SEO & data riil sekolah.

---

## 🔒 STANDAR KEAMANAN & KETAHANAN TEKNIS

- **PHP 8.1 Defensive Hardening:** Bebas dari ancaman *TypeError* pada data kosong/null; seluruh array diverifikasi dengan `is_iterable()` / `is_array()` sebelum diakses.
- **Efisiensi Penyimpanan VPS:** Mengalihkan file dokumen berat (sertifikat, piagam, video, karya tulis ilmiah) ke tautan Google Drive / Cloud Storage untuk menjaga konsumsi disk server tetap ringan.
- **Asas Kerahasiaan (Privacy by Design):** Data sensitif (seperti sesi bimbingan konseling pribadi dan riwayat psikologis siswa) diproteksi pada tingkat query SQL sehingga tidak dapat bocor ke akun yang tidak berhak.
