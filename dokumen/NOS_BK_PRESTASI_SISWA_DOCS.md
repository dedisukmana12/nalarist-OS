# Dokumentasi Teknis & Panduan Operasional: Modul BK & Prestasi Siswa

> **Aplikasi:** NOS (Nalarist Operating System) Madrasah Management Ecosystem  
> **Modul:** Bimbingan Konseling (BK) & Portofolio Apresiasi Prestasi Siswa  
> **Route URL:** `/bk`  
> **Status:** Production Ready (Lolos Uji Web Audit 55/55 & Mobile REST API 16/16)  
> **Arsitektur:** CodeIgniter 3, PHP 8.1 Defensive Null-Safety, MySQL Multi-Tenant, WhatsApp Bridge Daemon  

---

## 1. Latar Belakang & Urgensi Pedagogis

Di lingkungan pendidikan madrasah/pesantren modern, ekosistem sekolah tidak hanya bertumpu pada aspek kognitif dan administratif (seperti CBT dan nilai rapor), melainkan sangat dipengaruhi oleh **kesehatan mental, bimbingan akhlak, pendampingan karir, serta apresiasi pencapaian positif santri**.

Modul ini dirancang untuk menjawab 3 tantangan utama:
1. **Pemisahan Paradigma Hukuman vs. Pembinaan:** BK bukan sekadar tempat siswa "bermasalah", melainkan wadah konsultasi pedagogik rahasia (*confidential*) dan ruang apresiasi talenta santri.
2. **Keterlibatan Orang Tua secara Positif:** Apresiasi prestasi (tahfidz, sains, adab) secara otomatis disiarkan langsung ke WhatsApp orang tua untuk membangun rasa bangga (*positive reinforcement*).
3. **Deteksi Dini Masalah Siswa (Early-Warning Radar):** Menggabungkan data konseling, urgensi kasus, dan catatan ketertiban sekolah agar guru BK serta wali kelas dapat proaktif mendampingi siswa sebelum terjadi eskalasi masalah atau putus sekolah (*drop out*).

---

## 2. Arsitektur Database & Struktur Tabel

Modul ini mengimplementasikan 3 tabel relasional di database multi-tenant (`nos_staging` & `nos_t_demo`):

```mermaid
erDiagram
    MASTER_SISWA ||--o{ BK_KONSELING : "memiliki sesi"
    MASTER_SISWA ||--o{ BK_PRESTASI_SISWA : "meraih"
    MASTER_GURU ||--o{ BK_KONSELING : "membimbing"
    MASTER_GURU ||--o{ BK_PRESTASI_SISWA : "mencatat"
    BK_KATEGORI_PRESTASI ||--o{ BK_PRESTASI_SISWA : "dikategorikan"

    BK_KONSELING {
        int id PK
        int id_siswa FK
        int id_guru_bk FK
        date tanggal_konseling
        enum jenis_layanan
        varchar topik_bahasan
        text gejala_masalah
        text analisis_latar_belakang
        text tindakan_solusi
        text rencana_tindak_lanjut
        enum status_kasus
        enum tingkat_urgensi
        tinyint is_rahasia
        datetime created_at
    }

    BK_PRESTASI_SISWA {
        int id PK
        int id_siswa FK
        int id_kategori FK
        varchar nama_prestasi
        enum bidang
        varchar tingkat
        varchar peringkat
        int poin_prestasi
        date tanggal_perolehan
        varchar penyelenggara
        varchar bukti_sertifikat_gdrive
        varchar foto_penghargaan_gdrive
        int id_guru_pencatat FK
        text catatan_apresiasi
        tinyint is_tampil_web
        datetime created_at
    }

    BK_KATEGORI_PRESTASI {
        int id PK
        varchar nama_kategori
        enum tingkat
        int poin_penghargaan
        varchar keterangan
    }
```

### Tabel Detail:
1. **`bk_kategori_prestasi`**: Master acuan standar capaian (Tahfidz Al-Qur'an per juz mutqin, Sains/KSM, pidato bilingual, karya inovasi/MYRES, dan adab akhlakul karimah).
2. **`bk_prestasi_siswa`**: Rekam jejak portofolio prestasi dengan tautan sertifikat/piagam berbasis Google Drive (mencegah beban disk VPS).
3. **`bk_konseling`**: Rekam bimbingan psikopedagogik dengan enkapsulasi hak akses (`is_rahasia = 1`) yang hanya dapat dibuka oleh Guru BK dan Pimpinan Madrasah.

---

## 3. Fitur Utama & Alur Kerja

```mermaid
flowchart TD
    A[Guru / Guru BK / Wali Kelas] -->|Akses Menu /bk| B{Pilih Operasi}
    
    B -->|Rekam Bimbingan| C[Input Sesi Konseling]
    C -->|Asas Kerahasiaan| D[Enkripsi/Filter Hak Akses is_rahasia]
    D -->|Simpan ke DB| E[(Tabel bk_konseling)]
    
    B -->|Catat Prestasi Siswa| F[Input Portofolio Prestasi]
    F -->|Lampirkan Bukti| G[Link Google Drive Sertifikat]
    G -->|Simpan ke DB| H[(Tabel bk_prestasi_siswa)]
    H -->|Event Trigger| I[WhatsApp Gateway Bridge]
    I -->|Pesan Apresiasi Otomatis| J[WhatsApp Ayah / Ibu Siswa]
    
    B -->|Pantau Siswa Rentan| K[Radar Deteksi Dini AI]
    K -->|Agregasi Urgensi & Sesi BK| L[Tampilkan Kartu Siswa Butuh Pendampingan]
    
    B -->|Konsultasi Kasus| M[AI Counselor Copilot]
    M -->|Analisis Pedagogis| N[Rekomendasi Langkah Bimbingan Madrasah]
```

### A. Rekam Konseling Psikopedagogik (Confidentiality Protected)
- **Kategori Layanan:** Bimbingan Karir & Studi Lanjut (PTN / Timur Tengah), Konseling Pribadi & Karakter, Bimbingan Kesulitan Belajar, Konseling Sosial & Adaptasi Santri/Asrama, serta Konferensi Kasus Orang Tua.
- **Tingkat Urgensi:** Rendah (Rutin), Sedang, dan Tinggi/Kritis.
- **Status Penanganan:** Dalam Proses, Tuntas Selesai, Pantau Lanjutan, atau Alih Tangan Ahli (*Referral* Psikolog/Medis).

### B. Portofolio Prestasi & Notifikasi Otomatis WhatsApp Orang Tua
- Saat guru menginput prestasi siswa (misalnya *Juara 1 Tahfidz 5 Juz* atau *Medali Emas KSM Fisika*), sistem secara otomatis mengomposisi pesan resmi:
  > *"🌟 APRESIASI PRESTASI SANTRI / SISWA 🌟  
  > Assalamu'alaikum Wr. Wb. Kabar membanggakan dari MA Bojongjati! Ananda [Nama Siswa] (NIS: [NIS]) telah meraih [Nama Prestasi] - [Peringkat] - Tingkat [Tingkat] (+[Poin] Poin Karakter)..."*
- Pesan dikirimkan secara langsung tanpa biaya SMS ke nomor WhatsApp orang tua (Ayah/Ibu) melalui daemon internal `nos-wa-bridge` (port 3105).

### C. Radar Deteksi Dini & Kerentanan Siswa (Early-Warning Engine)
- Menghubungkan frekuensi sesi konseling, status kasus yang belum tuntas, tingkat urgensi kritis, dan akumulasi poin kedisiplinan.
- Menyajikan indikator visual peringatan (*Perhatian Mendesak* vs *Pendampingan Rutin*) dengan tombol aksi cepat **"Bimbing Segera"**.

### D. AI Counselor Copilot (`ai_counseling_advisor`)
- Asisten cerdas untuk guru BK berbasis pendekatan psikologis madrasah:
  1. **Rapport Building:** Teknik membangun rasa aman dan kepercayaan santri tanpa menghakimi.
  2. **Eksplorasi Akar Masalah:** Membedakan antara tekanan asrama, konflik pertemanan, kecemasan masa depan, atau kesulitan adaptasi akademik.
  3. **Action Plan Terukur:** Penyusunan target kecil mingguan (*small wins*) dan pelibatan keluarga yang saling menguatkan.

---

## 4. Struktur Kode & Implementasi

| Komponen | Lokasi File | Fungsi Utama |
| :--- | :--- | :--- |
| **Model** | [Bk_model.php](file:///var/www/nos/application/models/Bk_model.php) | ORM DB, migrasi mandiri `ensureTables()`, query radar kerentanan, dan integrasi WhatsApp. |
| **Controller** | [Bk.php](file:///var/www/nos/application/controllers/Bk.php) | Validasi sesi, manajemen akses rahasia, endpoint AJAX simpan konseling/prestasi, dan AI Advisor. |
| **View** | [application/views/bk/index.php](file:///var/www/nos/application/views/bk/index.php) | Antarmuka Bento 4 tab, KPI cards, form modal, integrasi Select2, dan skrip AJAX. |
| **Sidebar Menu** | [sidebar.php](file:///var/www/nos/application/views/_templates/dashboard/sidebar.php#L84) | Tautan navigasi di bawah grup *Kesiswaan & Proyek*. |
| **Audit Test** | [test_web_views_audit.php](file:///var/www/nos/tests/test_web_views_audit.php#L79) | Pengujian otomasi integritas HTML dan kompatibilitas PHP 8.1. |

---

## 5. Keamanan & Efisiensi Penyimpanan

1. **Efisiensi Disk Server (Zero Storage Bloat):**
   - Piagam dan sertifikat penghargaan menggunakan tautan Google Drive / Cloud Storage, bukan upload file mentah ke server VPS, sehingga kapasitas penyimpanan server tetap terjaga aman.
2. **Perlindungan Data Rahasia (Confidentiality by Design):**
   - Field `is_rahasia` pada tabel `bk_konseling` disaring di tingkat query SQL model. Akun siswa dan orang tua tidak akan dapat melihat detail catatan konseling sensitif.
3. **Defensive Programming PHP 8.1:**
   - Semua fungsi model dan view menggunakan *null-safe coalescing* (`??`), sanitasi teks dengan `htmlspecialchars()`, dan pengecekan tipe array eksplisit.
