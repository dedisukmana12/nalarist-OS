# Dokumentasi Modul Website Profil Sekolah (CMS Dinamis), AI Copilot, & SEO Engine NOS

Dokumen ini menjelaskan arsitektur teknis, spesifikasi skema database, integrasi media cloud Google Drive, pemanfaatan AI Copilot berbasis data internal madrasah, serta optimasi SEO pada ekosistem platform NOS.

---

## 1. Ikhtisar Arsitektur & Filosofi Sistem

Platform NOS menerapkan prinsip **Single Source of Truth** untuk mengintegrasikan kebutuhan publik (Website Profil & PPDB) dengan operasional internal (CBT, Absensi, Penilaian, dan Rekapitulasi).

```mermaid
flowchart TD
    subgraph Core ["Ekosistem Internal NOS"]
        DB[(Database Tenant NOS)]
        DB --> Siswa[Master Data Siswa: 256]
        DB --> Guru[Master Data Guru: 26]
        DB --> Profil[Profil & Kepala Madrasah]
        DB --> Ekskul[Data Ekstrakurikuler]
    end

    subgraph AI ["AI Copilot Engine"]
        ContextInject["Context Injection Filter<br/>(Faktual & Anti-Halusinasi)"]
        MantaAI["Manta AI / Gemini Client"]
        Siswa --> ContextInject
        Guru --> ContextInject
        Profil --> ContextInject
        ContextInject --> MantaAI
    end

    subgraph CMS ["CMS Web Profile & Storage"]
        AdminCMS["Dashboard Webprofile CMS<br/>(/webprofile)"]
        GDrive["Google Drive & YouTube<br/>(Zero VPS Storage Bloat)"]
        MantaAI --> AdminCMS
        GDrive --> AdminCMS
    end

    subgraph Public ["Frontend Publik & Mesin Pencari"]
        Portal["Landing Page Sekolah<br/>(/portal)"]
        SEO["JSON-LD Schema & Sitemap.xml"]
        AdminCMS --> Portal
        Portal --> SEO
        Portal --> FastAuth["Gerbang Login CBT & Ortu"]
    end
```

---

## 2. Skema Basis Data (Database Schema)

Semua tabel dirancang multi-tenant dan otomatis terisolasi pada setiap database sekolah/madrasah.

### A. Tabel Konfigurasi Web Profil (`web_profile_config`)
Menyimpan pengaturan identitas visual, hero section, sambutan pimpinan, dan metadata SEO.

| Kolom | Tipe Data | Deskripsi |
| :--- | :--- | :--- |
| `id` | `INT (PK)` | Identifier konfigurasi (Default: 1) |
| `is_active` | `TINYINT(1)` | Status aktifasi website publik (1: Aktif, 0: Pemeliharaan) |
| `site_title` | `VARCHAR(255)` | Judul utama website (Tag `<title>` browser & Google Search) |
| `tagline` | `VARCHAR(255)` | Slogan / motto madrasah |
| `about_text` | `TEXT` | Ringkasan profil dan visi misi |
| `sambutan_kepala` | `TEXT` | Naskah sambutan resmi kepala madrasah / sekolah |
| `nama_kepala` | `VARCHAR(150)` | Nama dan gelar resmi kepala sekolah |
| `foto_kepala` | `VARCHAR(500)` | URL / Tautan Google Drive foto kepala sekolah |
| `hero_badge` | `VARCHAR(100)` | Label kecil di atas judul hero (misal: Info PPDB) |
| `hero_headline` | `VARCHAR(255)` | Headline besar di bagian atas halaman depan |
| `hero_subheadline` | `TEXT` | Penjelasan ringkas persuasif di bawah headline |
| `hero_cta_text` | `VARCHAR(100)` | Teks tombol aksi utama (misal: "Daftar PPDB Sekarang") |
| `hero_cta_url` | `VARCHAR(500)` | Link tujuan tombol aksi |
| `video_profil_url` | `VARCHAR(500)` | Tautan video profil YouTube resmi madrasah |
| `gdrive_brochure_url` | `VARCHAR(500)` | Tautan Google Drive PDF brosur pendaftaran |
| `banner_drive_urls` | `TEXT` | Daftar URL Google Drive foto banner (dipisahkan koma) |
| `seo_keywords` | `TEXT` | Kata kunci fokus mesin pencari (Focus Keywords) |
| `seo_description` | `TEXT` | Ringkasan meta description Google (maks 160 karakter) |
| `og_image_url` | `VARCHAR(500)` | Gambar pratinjau ketika tautan dibagikan ke WhatsApp / Sosmed |
| `primary_color` | `VARCHAR(30)` | Kode warna HEX tema utama (Default: `#059669` Emerald) |

### B. Tabel Seksi Dinamis (`web_sections`)
Mendukung modular bento blocks bebas konfigurasi tanpa batasan jenjang (MA/SMK/SMA/SMP/SD).

| Kolom | Tipe Data | Deskripsi |
| :--- | :--- | :--- |
| `id` | `INT (PK)` | Identifier seksi |
| `section_key` | `VARCHAR(60)` | Unique slug seksi (`signature_program`, `dudi_partners`, dll) |
| `title` | `VARCHAR(200)` | Judul blok seksi |
| `subtitle` | `VARCHAR(255)` | Keterangan tambahan atau penjelas |
| `badge` | `VARCHAR(80)` | Label badge kecil di atas judul seksi |
| `section_type` | `ENUM(...)` | Jenis seksi: `signature_program`, `dudi_partners`, `counter_stats`, `gallery_drive`, `downloads`, `faq` |
| `sort_order` | `INT` | Urutan penataan posisi seksi di frontend |
| `is_active` | `TINYINT(1)` | Status tampil/sembunyi |

### C. Tabel Item Seksi (`web_section_items`)
Item-item program khas atau kartu bento di dalam setiap seksi.

| Kolom | Tipe Data | Deskripsi |
| :--- | :--- | :--- |
| `id` | `INT (PK)` | Identifier item |
| `section_id` | `INT (FK)` | Relasi ke `web_sections.id` (Cascade on Delete) |
| `title` | `VARCHAR(200)` | Nama program / kegiatan / pencapaian |
| `subtitle` | `VARCHAR(255)` | Subjudul capaian atau deskripsi singkat |
| `content` | `TEXT` | Narasi penjelasan mendalam tentang program |
| `icon_class` | `VARCHAR(80)` | Ikon FontAwesome (misal: `fas fa-kaaba`, `fas fa-laptop-code`) |
| `badge` | `VARCHAR(80)` | Label penanda status (misal: "Internasional", "Kerjasama Industri") |
| `media_url` | `VARCHAR(500)` | Tautan Google Drive foto dokumentasi item |
| `sort_order` | `INT` | Urutan posisi item |

### D. Tabel Artikel & Warta Madrasah (`web_posts`)
Penerbitan berita, artikel opini guru, dan dokumentasi prestasi santri.

| Kolom | Tipe Data | Deskripsi |
| :--- | :--- | :--- |
| `id` | `INT (PK)` | Identifier artikel |
| `title` | `VARCHAR(255)` | Judul berita |
| `slug` | `VARCHAR(255)` | URL ramah SEO unik (`/portal/read/{slug}`) |
| `category` | `VARCHAR(80)` | Kategori artikel (Berita, Prestasi, Opini, Kegiatan) |
| `summary` | `TEXT` | Ringkasan pembuka (lead berita) |
| `content` | `LONGTEXT` | Naskah artikel lengkap |
| `cover_drive_url` | `VARCHAR(500)` | Tautan Google Drive gambar sampul berita |
| `author_name` | `VARCHAR(120)` | Nama penulis atau "Humas Madrasah" |
| `views` | `INT` | Counter jumlah pembaca artikel |
| `published_at` | `DATETIME` | Tanggal dan jam terbit resmi |

---

## 3. Mekanisme AI Copilot (Context-Injected Generator)

Modul AI Copilot ([application/controllers/Webprofile.php](file:///var/www/nos/application/controllers/Webprofile.php)) bekerja secara unik dengan menyuntikkan data operasional internal madrasah secara real-time ke dalam prompt AI:

1. **Injeksi Data Otomatis**:
   - `nama_sekolah` diambil langsung dari data master setting.
   - `kepala_sekolah` membaca nama resmi kepala yang sedang menjabat.
   - `total_siswa` menghitung jumlah peserta didik aktif real-time di tabel `master_siswa`.
   - `total_guru` menghitung jumlah tenaga pendidik di tabel `master_guru`.
   - `total_kelas` menghitung jumlah rombel aktif di tabel `master_kelas`.
   - `program_khas` dan `ekstrakurikuler` merangkum daftar program yang sedang berjalan.
2. **Aturan Penulisan Bebas Halusinasi**:
   - AI dilarang mengarang nama kepala sekolah atau angka statistik fiktif.
   - Narasi disajikan dalam gaya bahasa Indonesia baku, santun, inspiratif, dan persuasif.
3. **Fitur AI Bawaan**:
   - **Pembuat Sambutan Kepala Sekolah**: Menghasilkan 2-3 paragraf sambutan hangat menyapa calon wali santri dan masyarakat.
   - **Pembuat Headline & Slogan PPDB**: Menghasilkan kombinasi headline dan subheadline yang memikat.
   - **Narator Program Unggulan**: Mengubah nama program menjadi naskah penjelasan manfaat masa depan siswa.
   - **Generator Berita Acara**: Mengembangkan poin singkat kegiatan menjadi artikel 400 kata dengan kaidah 5W+1H.
   - **AI SEO Meta Suggester**: Menyarankan Title, Meta Description (155 karakter), dan 5-8 Focus Keywords Google.

---

## 4. Integrasi Media Cloud (Google Drive & YouTube)

Untuk menjaga kinerja server VPS tetap ringan dan terhindar dari pembengkakan penyimpanan disk:

* **Pustaka Konversi URL**:
  Fungsi `Webprofile_model::formatDriveUrl($url)` mendeteksi tautan Google Drive publik (`drive.google.com/file/d/{FILE_ID}/view`) dan secara cerdas mengubahnya menjadi direct stream link `https://lh3.googleusercontent.com/d/{FILE_ID}`.
* **Format Video**:
  Video profil disematkan langsung menggunakan iframe YouTube responsif tanpa memakan bandwidth transfer data server lokal.
* **Dokumen Publik**:
  Brosur PPDB dan laporan publik berformat PDF langsung dihubungkan ke tautan Google Drive sehingga proses unduh dilayani langsung oleh infrastruktur Google.

---

## 5. Spesifikasi Teknis SEO Google

Website profil dibangun dengan mematuhi standar *Technical SEO*:

1. **Semantic HTML5 & OpenGraph Meta**:
   - `<meta property="og:title">`, `<meta property="og:description">`, dan `<meta property="og:image">` otomatis terpasang untuk pratinjau tautan media sosial.
2. **Schema.org Structured Data (JSON-LD)**:
   - Halaman utama menerapkan skema `EducationalOrganization` yang memuat nama resmi, logo, NPSN, dan koordinat alamat.
   - Halaman artikel berita menerapkan skema `NewsArticle` yang memuat `headline`, `image`, `datePublished`, `dateModified`, dan `author`.
3. **Dynamic XML Sitemap**:
   - Endpoint [`/portal/sitemap`](https://nos.mabojongjati.duckdns.org/portal/sitemap) menghasilkan file XML standar mesin pencari yang memuat URL beranda dan seluruh artikel terbit secara otomatis.

---

## 6. Panduan Penggunaan untuk Administrator Sekolah

1. Masuk ke dashboard admin NOS &rarr; menu **Pengaturan** &rarr; **Website Profil (CMS)**.
2. Pada tab **Beranda & Hero**:
   - Atur Judul Website, Tagline, dan Sambutan Kepala Sekolah.
   - Klik tombol **"Tulis Sambutan via AI"** untuk menyusun naskah sambutan instan berbasis data kepala sekolah saat ini.
   - Masukkan link Google Drive brosur PDF dan link video YouTube.
3. Pada tab **Blok Khas & Program Unggulan**:
   - Tambah atau ubah program khas madrasah (misal: Bimbingan Kairo, Tahfidz, Kemitraan DU/DI).
   - Gunakan fitur **"Narasi Otomatis via AI"** untuk memperkaya penjelasan program.
4. Pada tab **Berita & Artikel**:
   - Buat artikel atau warta kegiatan madrasah baru.
   - Gunakan tombol **"Tulis Draf Artikel Lengkap via AI"** untuk mempermudah tugas staf humas.
5. Pada tab **Optimasi SEO Google**:
   - Masukkan kata kunci pencarian dan ringkasan meta deskripsi.
   - Klik **"Optimalkan SEO via AI"** untuk saran meta tag otomatis.
6. Akses website profil publik melalui URL: `https://[domain-sekolah]/portal`.
