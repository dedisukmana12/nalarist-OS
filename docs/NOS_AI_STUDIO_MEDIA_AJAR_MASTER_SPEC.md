# DOKUMEN SPESIFIKASI MASTER & ROADMAP ARSITEKTUR
# "STUDIO AI GURU & GENERATOR MEDIA AJAR TERPADU"
**Aplikasi:** NOS (School Management System, LMS & CBT Engine)  
**Status Dokumen:** Master Architectural Specification & Developer Handover Guide  
**Tanggal Rilis:** 28 November 2026  
**Penulis/Inisiator:** Tim Arsitektur Sistem NOS & Pengembang AI  

---

## 1. Latar Belakang & Filosofi Perubahan

### 1.1. Masalah pada Fitur AI Eksisting (The Pain Points)
Sebelumnya, modul AI pada aplikasi NOS berorientasi pada **"Chatbot-Centric"** generik:
1. Menunya hanya berisi obrolan teks (*chat interface*) bergaya ChatGPT biasa yang menuntut guru melakukan *prompt engineering* rumit.
2. Tidak ada sarana produksi langsung untuk **Media Ajar Nyata** (seperti slide presentasi kelas, diagram/gambar materi, maupun video/audio ajar).
3. Modul bank soal AI (`aigenerator`) terisolir di dalam menu CBT tanpa keterhubungan dengan alur Capaian Pembelajaran (CP) dan Rencana Pembelajaran guru di kelas.
4. Tampilan sidebar masih memuat residu istilah lama dari era Kurikulum 2013 (K13) seperti KKM dan KI/KD, serta istilah transisi awal (P5 6 dimensi) yang membingungkan pendidik.

### 1.2. Filosofi Baru: "Teacher's Creative Studio & Cascading Pipeline"
Pendidik di ruang kelas tidak membutuhkan teman mengobrol, melainkan **asisten produksi administrasi dan media ajar yang dapat memotong beban kerja administratif dari berhari-hari menjadi hitungan menit**.
AI di aplikasi NOS ditransformasikan menjadi **Studio AI Guru**:
* **Berorientasi Deliverables:** Menghasilkan dokumen administrasi resmi (.docx), bahan tayang kelas (.pptx), gambar/ilustrasi materi, audio penjelasan (TTS), dan butir soal CBT siap uji.
* **Estafet Terpadu (Cascading Workflow):** Satu alur kerja berjenjang yang logis dan saling mewariskan data:
  $$\mathbf{CP \longrightarrow TP / ATP \longrightarrow Prota \longrightarrow Promes \longrightarrow Modul\ Ajar \longrightarrow \begin{cases} Media\ Ajar\ (PPTX/Visual) \\ LKPD\ Siswa \end{cases} \longrightarrow Kisi\text{-}Kisi \longrightarrow Bank\ Soal\ CBT}$$

---

## 2. Landasan Hukum & Regulasi Resmi (The Pedagogical Constitution)

Sistem AI NOS **DILARANG BERASUMSI ATAU MENGGUNAKAN SUMBER KEDALUWARSA**. Seluruh *prompt engine*, skema validasi, dan bank data wajib mengunci regulasi resmi berikut:

### 2.1. Jalur Sekolah Umum (Kemendikdasmen)
1. **Kepka BSKAP No. 046/H/KR/2025 (Capaian Pembelajaran):**
   * *Status:* **BERLAKU AKTIF**.
   * *Catatan Wajib:* Resmi **mencabut dan menggantikan** Kepka BSKAP No. 032/H/KR/2024. CP mencakup Fase Fondasi (PAUD), Fase A (Kelas 1–2), B (Kelas 3–4), C (Kelas 5–6), D (Kelas 7–9), E (Kelas 10), dan F (Kelas 11–12).
2. **Permendikdasmen No. 10 Tahun 2025 (Standar Kompetensi Lulusan - SKL):**
   * *Status:* **BERLAKU AKTIF** (menggantikan Permendikbudristek No. 5 Tahun 2022).
   * *Kerangka Profil:* Menetapkan **8 Dimensi Profil Lulusan (8DPL)**:
     1. Keimanan dan Ketakwaan terhadap Tuhan YME (Akhlak Mulia)
     2. Kewargaan (Cinta Tanah Air, Sadar Hukum, Kebinekaan Global, Lingkungan)
     3. Penalaran Kritis (Logis, Analitis, Berbasis Bukti)
     4. Kreativitas (Inovatif, Solutif, Fleksibel)
     5. Kolaborasi (Gotong Royong, Empati, Kerja Tim)
     6. Kemandirian (Regulasi Diri, Bertanggung Jawab)
     7. Kesehatan (*Well-being*, Jasmani, dan Kesehatan Mental)
     8. Komunikasi (Interpersonal, Multimodal, Santun & Efektif)
   * *Catatan:* Istilah 6 Dimensi P5 lama sudah usang. Dokumen baru wajib merujuk ke **8DPL**.
3. **BSKAP No. 058/H/KR/2025 & Permendikdasmen 12-13/2025:**
   * Pendekatan pembelajaran wajib mengadopsi prinsip **Deep Learning (Pembelajaran Mendalam)**: *Mindful* (Berkesadaran), *Meaningful* (Bermakna), dan *Joyful* (Menggembirakan).
4. **Panduan Pembelajaran dan Asesmen (PPA) 2024/2025:**
   * Acuan baku penurunan CP menjadi TP, penyusunan ATP, dan kriteria evaluasi KKTP.

### 2.2. Jalur Madrasah (Kementerian Agama RI)
1. **KMA No. 450 Tahun 2024 & KMA No. 1503 Tahun 2025 (Kurikulum Madrasah):**
   * Memayungi integrasi kekhasan madrasah dengan Capaian Pembelajaran PAI & Bahasa Arab (Kepdirjen Pendis 9941/2025 & 6077/2025).
2. **Kurikulum Berbasis Cinta (KBC):**
   * Mewajibkan insersi nilai moderasi beragama, cinta sesama, nilai ilahiah/spiritualitas, dan pembiasaan adab Islami di setiap modul ajar madrasah.

---

## 3. Pembagian 5 Track Pengembangan (Developer Tracks)

Untuk memastikan developer lain dapat bekerja secara paralel dan terstruktur, sistem dipecah menjadi 5 Track mandiri:

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                       ARSITEKTUR STUDIO AI GURU                             │
├─────────────────────────────────────────────────────────────────────────────┤
│  TRACK 1: Guardrail & Knowledge Engine (KBA Regulasi & Anti-Halusinasi)    │
│  TRACK 2: Generator Media Ajar Digital (Slide PPTX, Visual & Audio/Video)   │
│  TRACK 3: Cascading Engine Pedagogis (CP -> TP/ATP -> Prota/Promes -> Modul)│
│  TRACK 4: Evaluasi & Asesmen Terintegrasi (LKPD -> Kisi-Kisi -> CBT Soal)  │
│  TRACK 5: UI/UX, Restrukturisasi Menu, & One-Click Publisher                │
└─────────────────────────────────────────────────────────────────────────────┘
```

---

### TRACK 1: Guardrail & Knowledge Engine (KBA Regulasi & Anti-Halusinasi)
**Owner/Fokus:** Backend AI Engineer & Data Integrity  
**Tujuan:** Menjamin AI tidak mengarang regulasi, tidak menggunakan KKO terlarang, dan tidak mengambil CP kedaluwarsa.

#### Spesifikasi Teknis:
1. **Zero-Hallucination Source of Truth:**
   * Teks CP **ditarik $100\%$ literal dari tabel `kurikulum_cp_bank`** (field `narasi_cp`). AI tidak diizinkan membuat teks CP sendiri.
2. **Metadata Status Regulasi:**
   * Dokumen regulasi memiliki flag: `is_active = 1` untuk regulasi berlaku, dan `is_active = 0` / `deprecated_by` untuk yang dicabut.
   * Query konteks hanya menyaring regulasi aktif (`BSKAP_046_2025`, `PERMENDIKDASMEN_10_2025`, `KMA_1503_2025`).
3. **Negative Constraint System Prompt:**
   * Menanamkan prompt pencegah:
     ```text
     [PEDAGOGICAL CONSTRAINT]
     1. DILARANG mengutip Kepka BSKAP No. 032/H/KR/2024 (STATUS: DICABUT).
     2. DILARANG menggunakan 6 Dimensi Profil Pelajar Pancasila (P5) lama. Gunakan 8 Dimensi Profil Lulusan (8DPL).
     3. DILARANG menggunakan kata kerja tidak terukur (contoh terlarang: "memahami", "mengetahui", "mengerti"). Gunakan KKO Taksonomi Bloom revisi yang terukur.
     ```
4. **Pedagogical Linter (Validator Pasca-Generate):**
   * Script regex sebelum simpan ke database yang memeriksa:
     * Ketiadaan kata kunci kedaluwarsa (*"BSKAP 032"*, *"Dimensi P5"*).
     * Kelengkapan 2 unsur baku TP (*Kompetensi + Lingkup Materi*).

---

### TRACK 2: Generator Media Ajar Digital (PPTX, Visual & Audio)
**Owner/Fokus:** Media Generation & File Export Specialist  
**Tujuan:** Memproduksi artefak media ajar yang langsung dapat dipakai guru saat mengajar di kelas.

#### Spesifikasi Teknis:
1. **Generator Presentasi (Slide Deck .pptx):**
   * **Struktur Slide Baku (8–12 Slide):**
     * Slide 1: Cover Judul Materi, Mapel, Nama Guru, & Logo Sekolah.
     * Slide 2: Tujuan Pembelajaran & Pertanyaan Pemantik.
     * Slide 3–7: Pembahasan Konsep Inti (Poin padat + catatan guru / *speaker notes*).
     * Slide 8: Contoh Kasus / Latihan Terbimbing.
     * Slide 9: Kuis Singkat / Aktivitas Siswa.
     * Slide 10: Refleksi Pembelajaran & Penutup.
   * **Engine Pembuat File:** Menggunakan library PHP `PHPOffice/PhpPresentation` (kompatibel penuh dengan Microsoft PowerPoint, Google Slides, dan LibreOffice) dengan layout bersih dan tipografi profesional.
2. **Generator Gambar & Diagram Edukatif:**
   * Menggunakan endpoint model image gen via `MantaAiClient` (Google Imagen 3 via Gemini API / DALL-E 3 / Flux via OpenRouter).
   * Otomasi *Prompt Enrichment:* Backend menambahkan kata kunci kualitas pendidikan: `"clean educational vector illustration, white background, scientific diagram, child-friendly, high resolution"`.
3. **Generator Audio Narator / Storyboard:**
   * Pembuatan skrip video 3 kolom: *Visual Scene*, *Instruksi Guru*, dan *Teks Narasi*.
   * Ekspor audio narasi suara guru AI (.mp3) menggunakan Text-to-Speech (Google Cloud TTS / Edge-TTS).

---

### TRACK 3: Cascading Engine Pedagogis (CP $\rightarrow$ Modul Ajar)
**Owner/Fokus:** Curriculum Logic & Document Automation  
**Tujuan:** Mengotomatiskan penyusunan administrasi guru sesuai Juknis PPA dan format Deep Learning.

#### Spesifikasi Tahapan & Prosedur Baku:
1. **Langkah 1: Perumusan TP dari CP (Metode Alternatif 2 PPA)**
   * AI menerima teks CP dari tabel `kurikulum_cp_bank`.
   * AI mendekomposisi teks CP ke dalam matriks:
     * $\text{Kompetensi}$ (KKO Taksonomi Bloom C1–C6 / 6 Aspek Pemahaman Tighe & Wiggins).
     * $\text{Lingkup Materi}$ (Konsep utama/konten esensial).
   * AI menyusun butir-butir TP yang terukur dan operasional.
2. **Langkah 2: Penyusunan Alur Tujuan Pembelajaran (ATP)**
   * Menerapkan 1 dari 6 metode pengurutan resmi PPA:
     * *Konkret ke Abstrak* | *Deduktif* | *Hierarkis/Prasyarat* | *Mudah ke Sulit* | *Prosedural* | *Scaffolding*.
   * Mengunci kaidah: Tuntas dalam 1 fase, urutan linear, alokasi jam pelajaran (JP), dan pemetaan 2–4 dimensi **8DPL** yang relevan.
3. **Langkah 3: Kalkulator Otomatis Prota & Promes**
   * Mengambil data **Minggu Efektif** dari Kalender Akademik NOS (`kurikulum_kalender` / setting TP/SMT aktif).
   * Mengambil data **Beban JP Mingguan** dari struktur kurikulum sekolah (`kurikulum_struktur_jp`).
   * Menghitung total JP tersedia dan mendistribusikan alokasi waktu per TP secara matematis ke dalam tabel Program Tahunan dan Program Semester (termasuk jam cadangan asesmen).
4. **Langkah 4: Generator Modul Ajar Lengkap (Deep Learning Format)**
   * Menghasilkan dokumen lengkap siap supervisi:
     * **Identitas:** Nama Sekolah, Guru, Mapel, Fase/Kelas, Alokasi Waktu, Model Pembelajaran, Dimensi 8DPL.
     * **Kompetensi Awal & Pertanyaan Pemantik.**
     * **Langkah Pembelajaran Berdiferensiasi:**
       * *Pendahuluan:* Orientasi, Apersepsi, Motivasi.
       * *Inti:* Prinsip Deep Learning (*Mindful, Meaningful, Joyful*) dengan diferensiasi proses/produk.
       * *Penutup:* Refleksi siswa dan guru, tindak lanjut.
     * **Asesmen:** Asesmen Awal (Diagnostik), Formatif (Proses), dan Sumatif (Lingkup Materi).
     * **Kriteria Ketercapaian (KKTP):** 3 opsi resmi (Deskripsi Kriteria, Rubrik Skala 4 Tingkat, atau Interval Nilai).
     * **Pengayaan & Remedial.**

---

### TRACK 4: Evaluasi & Asesmen Terintegrasi (LKPD $\rightarrow$ CBT)
**Owner/Fokus:** Assessment & CBT Engine Integration  
**Tujuan:** Menyambungkan bahan ajar ke aktivitas siswa dan ujian CBT sekolah secara otomatis.

#### Spesifikasi Teknis:
1. **Generator Lembar Kerja Peserta Didik (LKPD .docx):**
   * Terbit beriringan dengan Modul Ajar.
   * Berisi: Judul Aktivitas, Tujuan, Petunjuk Kerja, Kasus/Data Kontekstual, Ruang Eksplorasi Siswa, dan Rubrik Penilaian Diri/Kelompok.
2. **Generator Matriks Kisi-Kisi Soal (Blue-Print):**
   * Format tabel matriks standar dinas/kemenag:
     * *Kolom:* No | Tujuan Pembelajaran (TP) | Lingkup Materi | Indikator Soal | Level Kognitif (L1: Pengetahuan/Pemahaman, L2: Aplikasi, L3: Penalaran/HOTS) | Bentuk Soal | No. Soal.
   * Standar HOTS: Butir soal L3 wajib menyertakan stimulus otentik (narasi kasus, infografis data, tabel, atau kutipan bacaan).
3. **Direct Injection ke Bank Soal CBT (`cbt_soal`):**
   * Mengonversi hasil generate kisi-kisi menjadi butir soal riil.
   * Langsung melakukan `INSERT` ke database tabel `cbt_soal` aplikasi NOS melalui library `AiBankSoalSaver`:
     * `id_bank`: ID Bank Soal aktif guru pengampu.
     * `jenis_soal`: 1 (Pilihan Ganda), 2 (PG Kompleks), 3 (Menjodohkan), 4 (Isian Singkat), 5 (Esai/Uraian).
     * `nomor_soal`, `soal` (HTML stimulus + pertanyaan), `opsi_a` s/d `opsi_e`, `jawaban` (kunci), `bobot`.

---

### TRACK 5: UI/UX, Restrukturisasi Menu, & One-Click Publisher
**Owner/Fokus:** Frontend, Navigation, & Workflow Coordinator  
**Tujuan:** Menyajikan antarmuka yang elegan, jelas, dan mempermudah kerja guru.

#### 1. Penataan Menu Sidebar Baru:
* **Admin & Guru Sidebar:**
  ```text
  📁 STUDIO AI GURU & MEDIA AJAR (Icon: sparkles / magic)
  ├── 🚀 Buat Proyek Ajar Baru (Full Pipeline Wizard)
  ├── 📊 Generator Slide Presentasi (PPTX)
  ├── 🎨 Generator Media Visual & Diagram
  ├── 📝 Generator Modul Ajar & LKPD
  ├── 🎯 Generator Kisi-Kisi & Bank Soal CBT
  ├── 📂 Galeri Proyek & Media Saya
  └── 💬 Asisten Konsultasi Guru (Pendamping)
  ```
* **Isolasi Menu Warisan K13:**
  * Di bagian menu Rapor, submenu lawas seperti KKM, KI/KD, Sikap Spiritual/Sosial tetap dipertahankan untuk arsip namun dikelompokkan ke dalam kategori **"Arsip & Konversi K-2013"** agar tidak membingungkan pengguna baru.

#### 2. Tombol Aksi Satu-Klik (One-Click Actions):
* **"Terbitkan ke Kelas Siswa":** Mengunggah slide presentasi dan LKPD langsung ke tabel `kelas_materi` sehingga otomatis muncul di E-Learning siswa.
* **"Kirim ke Bank Soal CBT":** Mengaktifkan butir soal menjadi paket ujian di ruang CBT.
* **"Unduh Paket Supervisi (.zip / .docx)":** Mengunduh bundel seluruh dokumen resmi ber-kop surat sekolah lengkap dengan tanda tangan pengesahan.

---

## 4. Skema Database & Relasi Data

### 4.1. Tabel Eksisting yang Dimanfaatkan
| Nama Tabel | Peran dalam Studio AI |
|---|---|
| `kurikulum_cp_bank` | *Source of Truth* narasi CP resmi BSKAP 046/2025 dan KMA 1503/2025 |
| `kurikulum_perangkat_ajar` | Menyimpan dokumen hasil generate (atp, prota, promes, modul_ajar, kktp) |
| `kurikulum_struktur_jp` | Sumber alokasi Jam Pelajaran riil untuk kalkulator Prota/Promes |
| `kurikulum_kalender` | Sumber perhitungan minggu efektif sekolah |
| `cbt_bank_soal` & `cbt_soal` | Wadah injeksi langsung soal hasil generate kisi-kisi asesmen |
| `kelas_materi` | Wadah penerbitan slide presentasi & LKPD ke e-learning siswa |
| `aiknowledge_docs` | Rujukan kanonik regulasi dan dokumen kurikulum sekolah |

### 4.2. Tabel Pendukung Baru yang Direkomendasikan
Untuk mencatat proyek ajar guru dan riwayat aset media yang digenerate:

```sql
-- 1. Tabel Proyek Ajar Guru (Cascading Master)
CREATE TABLE IF NOT EXISTS `ai_studio_proyek` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_tp` INT NOT NULL,
  `id_smt` INT NOT NULL,
  `id_guru` INT NOT NULL,
  `id_mapel` INT NOT NULL,
  `fase` VARCHAR(5) NOT NULL DEFAULT 'E',
  `tingkat` VARCHAR(10) NOT NULL DEFAULT 'X',
  `judul_proyek` VARCHAR(255) NOT NULL,
  `id_cp` INT NULL,
  `data_tp_json` LONGTEXT NULL COMMENT 'Array rumusan TP & ATP',
  `data_prota_json` LONGTEXT NULL COMMENT 'Matriks Prota & alokasi JP',
  `data_promes_json` LONGTEXT NULL COMMENT 'Matriks sebaran mingguan Promes',
  `data_modul_json` LONGTEXT NULL COMMENT 'Konten Modul Ajar Deep Learning',
  `data_kisi_json` LONGTEXT NULL COMMENT 'Matriks kisi-kisi asesmen',
  `status_tahap` ENUM('draft', 'tp_done', 'prota_done', 'modul_done', 'complete') DEFAULT 'draft',
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY `idx_guru_mapel` (`id_guru`, `id_mapel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabel Pustaka Media Ajar Digital
CREATE TABLE IF NOT EXISTS `ai_studio_media` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `id_proyek` INT NULL,
  `id_guru` INT NOT NULL,
  `jenis_media` ENUM('slide_pptx', 'gambar_diagram', 'audio_tts', 'video_storyboard', 'lkpd_docx') NOT NULL,
  `judul_media` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `file_size` INT DEFAULT 0,
  `prompt_digunakan` TEXT NULL,
  `terbit_ke_materi` TINYINT(1) DEFAULT 0,
  `id_materi_terkait` INT NULL,
  `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  KEY `idx_guru_media` (`id_guru`, `jenis_media`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

---

## 5. Roadmap Eksekusi Bertahap (Implementation Milestones)

| Fase | Target Milestone | Deliverables Utama | Perkiraan Dependensi |
|---|---|---|---|
| **Fase 1** | **Fondasi Navigasi & Setup Controller** | - Restrukturisasi Sidebar Admin & Guru<br>- Controller `Aistudio.php`<br>- Dashboard Studio AI Guru<br>- Migrasi tabel pendukung proyek | Tidak ada (dapat langsung dieksekusi) |
| **Fase 2** | **Generator Media Ajar (Slide PPTX & Gambar)** | - Integrasi generator slide PPTX (`PHPOffice/PhpPresentation`)<br>- Generator Gambar Edukasi via `MantaAiClient`<br>- Galeri Media Guru & preview viewer | Memerlukan vendor library PHPOffice |
| **Fase 3** | **Cascading Engine (CP $\rightarrow$ TP $\rightarrow$ Prota/Promes $\rightarrow$ Modul)** | - Wizard pemilihan CP BSKAP 046 / KMA 1503<br>- Parser TP/ATP (Alternatif 2 PPA)<br>- Penghitung Prota/Promes otomatis berbasis Kaldik<br>- Generator Modul Ajar Deep Learning (Word .docx) | Database `kurikulum_cp_bank` & `kurikulum_struktur_jp` |
| **Fase 4** | **Asesmen Terintegrasi & Injeksi CBT** | - Generator LKPD (.docx)<br>- Generator Kisi-Kisi Asesmen HOTS<br>- Direct injection butir soal ke tabel `cbt_soal` | Library `AiBankSoalSaver` |
| **Fase 5** | **Integrasi Penuh & Ekspor Bundel Supervisi** | - Tombol "Terbitkan ke Kelas Siswa" (`kelas_materi`)<br>- Tombol "Unduh Bundel Supervisi" (ZIP/Word resmi ber-kop)<br>- Isolasi submenu legacy K13 di sidebar | Semua fase sebelumnya selesai |

---

## 6. Petunjuk untuk Pengembang Penerus (Handover Guide)

Jika Anda adalah developer yang melanjutkan proyek ini:
1. **Jangan mengubah file inti tanpa backward compatibility:** Seluruh controller kurikulum yang ada (`Kurikulum.php`, `Kelasmateri.php`, `Aigenerator.php`, `Cbtbanksoal.php`) memiliki relasi luas dengan database. Bangun fitur baru secara modular melalui controller khusus `Aistudio.php`.
2. **Kunci Selalu Regulasi di Context Window:** Selalu muat dokumen kanonik dari `AiKnowledgeEngine` saat memanggil model LLM agar prompt tidak melenceng ke regulasi lama.
3. **Penyimpanan File:** Simpan seluruh aset media hasil generate di direktori `uploads/ai_studio/` dengan pengamanan `.htaccess` dan hak akses login guru/admin.
4. **Verifikasi Output JSON:** Setiap panggilan LLM untuk perumusan TP, Promes, Modul Ajar, atau Kisi-Kisi **wajib memvalidasi skema JSON** sebelum melakukan *save* ke database.

---
*Dokumen ini merupakan spesifikasi arsitektur resmi aplikasi NOS. Setiap pembaruan kode selanjutnya wajib merujuk dan memperbarui dokumen ini.*
