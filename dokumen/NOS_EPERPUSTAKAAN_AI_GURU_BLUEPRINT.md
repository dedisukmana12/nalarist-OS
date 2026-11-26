# Cetak Biru (Blueprint) E-Perpustakaan, Sirkulasi Barcode, & AI Copilot Karya Ilmiah Guru

Dokumen ini memuat spesifikasi rancangan alur terintegrasi antara **E-Perpustakaan Sekolah**, **Sirkulasi Fisik & Digital**, serta **Studio Karya Tulis Ilmiah / Bahan Ajar Guru** yang didampingi oleh **AI Research & Writing Assistant** di platform NOS.

---

## 1. Filosofi & Visi Integrasi

Di banyak sekolah, perpustakaan hanya menjadi gudang buku mati, dan guru sering terjebak dalam beban administratif sehingga tidak sempat menulis karya ilmiah atau modul ajar berkualitas.

Integrasi ini menghubungkan 2 ekosistem dalam satu siklus berkesinambungan:
1. **Guru sebagai Produsen Ilmu**: Guru didampingi AI Copilot untuk meneliti, menyusun modul ajar, Penelitian Tindakan Kelas (PTK), lembar kerja siswa (LKPD), atau buku pengayaan ber-ISBN/e-book.
2. **Perpustakaan sebagai Etalase & Distributor**: Karya guru yang telah diverifikasi otomatis diterbitkan ke E-Perpustakaan sekolah, dapat dipinjam/dibaca oleh seluruh siswa dan rekan guru lain, serta diakui dalam portofolio PKG (Penilaian Kinerja Guru) dan akreditasi madrasah.

```mermaid
flowchart LR
    subgraph GuruStudio ["1. Ruang Karya Guru & AI Copilot"]
        G[Guru / Tenaga Pendidik] -->|Ide Penelitian / Modul| AICopilot["AI Co-Author Assistant<br/>(Pendamping Penulis Ilmiah)"]
        AICopilot -->|Drafting & Sitasi APA| Draft[Draft Karya Tulis]
        Draft -->|Review Tim Kurikulum| Approved[Karya Terverifikasi]
    end

    subgraph PerpusCore ["2. Core E-Perpustakaan"]
        Approved -->|Auto-Publish e-Book| RepoDigital[(Repositori Digital Sekolah)]
        Fisik[Katalog Buku Fisik & Barcode] --> Katalog[(Katalog Induk Perpustakaan)]
        RepoDigital --> Katalog
    end

    subgraph SirkulasiPublic ["3. Pemanfaatan Siswa & Publik"]
        Katalog --> ScanBarcode["Sirkulasi Fisik<br/>(Scan Barcode Kartu Pelajar)"]
        Katalog --> MobileBaca["Baca Digital Siswa / Santri<br/>(Mobile & Web Portal)"]
        Katalog --> WebProfil["Etalase Karya Guru di Web Profil"]
    end
```

---

## 2. Alur Kerja Modul E-Perpustakaan & Sirkulasi Barcode

### A. Katalogisasi Cerdas (Fisik & Digital)
* **Buku Fisik**: Mendukung kode ISBN, nomor panggil (DDC), kode barcode buku, lokasi rak, dan jumlah stok eksemplar.
* **E-Book & Kitab Digital**: Buku digital disimpan langsung di **Google Drive madrasah** (Zero VPS Storage Bloat). Sistem hanya menyimpan link stream baca terproteksi (*in-app PDF reader* tanpa izin unduh bebas bagi siswa).
* **Klasifikasi Koleksi**:
  1. Buku Teks Pelajaran & Kitab Kuning
  2. Karya Tulis & Modul Guru NOS
  3. Buku Fiksi / Sastra / Pengayaan Karakter
  4. Majalah / Buletin Santri

### B. Sirkulasi Peminjaman Kilat (Instant Barcode Scan)
1. **Peminjaman (10 Detik)**:
   - Petugas perpustakaan scan **Barcode Kartu Pelajar Siswa** (yang sudah dicetak dari NOS).
   - Petugas scan **Barcode Buku Fisik**.
   - Sistem mencatat tanggal pinjam, batas kembali (misal 7 hari), dan langsung mengirim notifikasi WhatsApp ke siswa/orang tua: *"Buku [Judul] berhasil dipinjam, batas pengembalian: [Tanggal]"*.
2. **Pengembalian & Denda Otomatis**:
   - Scan barcode buku saat kembali &rarr; stok buku bertambah otomatis.
   - Jika terlambat, sistem otomatis mengkalkulasi denda sesuai aturan madrasah dan terhubung ke modul `Keuangan` (Kas Perpustakaan).

---

## 3. Studio Karya Ilmiah Guru & AI Copilot Pendamping Penulis

### A. Karakteristik & Aturan AI Copilot (Strict Academic Rules)
AI bukan bertindak sebagai *ghostwriter* instan yang mengarang tanpa dasar, melainkan sebagai **Academic Research Partner & Writing Coach**:

```
[PRINSIP KERJA AI COPILOT GURU]
1. Pendamping Metodologi: Membantu merumuskan latar belakang masalah, identifikasi masalah, dan kajian pustaka berbasis Kurikulum Merdeka / Capaian Pembelajaran (CP).
2. Pengecekan Koherensi & Gaya Bahasa: Menyelaraskan tata bahasa baku sesuai EBI (Ejaan Bahasa Indonesia) dan struktur akademik (IMRAD: Introduction, Methods, Results, and Discussion).
3. Discovery & Sintesis Ide: Guru memasukkan temuan di kelas (misal: "Siswa kelas X kesulitan memahami hukum waris/kinematika"), AI merekomendasikan strategi PTK (misal: Model Pembelajaran Problem Based Learning berbantuan media interaktif).
4. Asisten Sitasi & Referensi: Membantu memformat kutipan dan daftar pustaka berstandar APA 7th Edition.
```

### B. Jenis Karya Tulis yang Didukung
1. **Modul Ajar & LKPD Inovatif**:
   - Terintegrasi dengan modul `Kurikulum` NOS (langsung menarik Tujuan Pembelajaran dan Alur Capaian).
2. **Laporan Penelitian Tindakan Kelas (PTK)**:
   - Terstruktur bab demi bab: Bab I (Pendahuluan), Bab II (Kajian Teori), Bab III (Metodologi), Bab IV (Hasil Siklus I & II), Bab V (Penutup).
3. **Buku Pengayaan & Karya Populer Edukasi**:
   - Kolom opini edukatif, antologi cerpen/esai santri-guru, warta madrasah.

---

## 4. Rencana Skema Basis Data (Database Design)

```mermaid
erDiagram
    perpustakaan_buku ||--o{ perpustakaan_sirkulasi : dipinjam
    perpustakaan_buku ||--o{ guru_karya_ilmiah : bersumber_dari
    master_siswa ||--o{ perpustakaan_sirkulasi : meminjam
    master_guru ||--o{ guru_karya_ilmiah : menulis

    perpustakaan_buku {
        int id PK
        string judul
        string pengarang
        string isbn
        string barcode_buku
        enum format_buku "fisik, digital, hybrid"
        string file_gdrive_url
        int stok_total
        int stok_tersedia
        string lokasi_rak
    }

    perpustakaan_sirkulasi {
        int id PK
        int id_buku FK
        int id_siswa FK
        date tanggal_pinjam
        date batas_kembali
        date tanggal_kembali
        enum status "dipinjam, kembali, terlambat, hilang"
        decimal denda
    }

    guru_karya_ilmiah {
        int id PK
        int id_guru FK
        string judul
        enum jenis_karya "modul_ajar, ptk, buku_referensi, opini_ilmiah"
        longtext konten_draft
        string file_gdrive_pdf
        enum status_review "draft, review_kurikulum, diterbitkan"
        string reviewer_notes
        datetime published_at
    }
```

---

## 5. Dampak Strategis bagi Ekosistem Sekolah

1. **Bagi Siswa**: Budaya literasi meningkat pesat karena buku fisik mudah dipinjam via barcode dan bahan ajar buatan guru sendiri bisa diakses lewat smartphone kapan saja.
2. **Bagi Guru**: Beban menyusun modul ajar dan laporan PTK untuk kenaikan pangkat / sertifikasi (PPG & PKG) menjadi jauh lebih ringan dan bermutu tinggi berkat pendampingan AI Copilot.
3. **Bagi Madrasah/Sekolah**: 
   - Skor Akreditasi melonjak drastis pada butir Penilaian Kinerja Guru (publikasi ilmiah) dan butir Sarana Prasarana (pengelolaan perpustakaan digital).
   - Website profil sekolah (`/portal`) memiliki etalase eksklusif: *"Pojok Literasi & Karya Guru"*, menjadi bukti keunggulan intelektual lembaga di mata masyarakat luas.
