# Template Administrasi Guru dan Kurikulum Madrasah 2025

**Skill ID:** template-administrasi-guru-madrasah-2025  
**Version:** 1.0.0  
**Last Updated:** 2026-12-07  
**Status:** Active  
**Compliance:** 
- Panduan Pembelajaran dan Asesmen (PPA) Edisi Revisi Tahun 2025
- Keputusan Kepala BSKAP Nomor 046/H/KR/2025 (CP)
- Keputusan Kepala BSKAP Nomor 058/H/KR/2025 (Alur Perkembangan Karakter)
- KMA Nomor 1503 Tahun 2025 (Struktur Kurikulum Madrasah)

---

## Purpose

Skill ini menyediakan **template standar** untuk **dokumen output administrasi guru** yang deterministik dan compliant dengan regulasi terbaru.

**Use Cases:**
- Generate Modul Ajar / RPP otomatis
- Export dokumen administrasi guru (ATP, PROTA, PROSEM, LKPD, KKTP, Rapor)
- Validasi struktur dokumen terhadap regulasi
- Backend schema design untuk penyimpanan data administrasi

**Key Feature:**
- **Hulu-Hilir Integration**: Dari CP → TP → ATP → PROTA → PROSEM → Modul Ajar → LKPD → Asesmen → Rapor
- **Deterministik**: Template terlocking, tidak ada ambiguitas
- **Export 1-Click**: Format Microsoft Word (.docx) dengan layout perfect

---

## Context: Hulu-Hilir Workflow

**Hulu (Upstream):**
```
1. CP (Capaian Pembelajaran) dari BSKAP/KMA
   ↓
2. Analisis CP → Dekonstruksi menjadi TP (Tujuan Pembelajaran)
   ↓
3. ATP (Alur Tujuan Pembelajaran) → Urutan logis TP
   ↓
4. PROTA (Program Tahunan) → Distribusi JP per semester
   ↓
5. PROSEM (Program Semester) → Grid mingguan (Chronos Engine)
```

**Tengah (Midstream):**
```
6. Modul Ajar / RPP → Desain pembelajaran per pertemuan
   ↓
7. LKPD (Lembar Kerja Peserta Didik) → Aktivitas kontekstual
   ↓
8. KKTP (Kriteria Ketuntasan TP) → Rubrik penilaian
```

**Hilir (Downstream):**
```
9. Asesmen Formatif → Nilai proses (harian)
   ↓
10. Asesmen Sumatif → Nilai akhir (per TP, per semester)
   ↓
11. Rapor → Agregasi semua nilai + deskripsi kualitatif
```

**Mapping ke NOS:**

| Template | NOS Module | Status | Gap |
|----------|-----------|--------|-----|
| **1. CP** | Kurikulum (master data) | ✅ Ada | Perlu cek: Import CP dari BSKAP |
| **2. TP** | `rm_tujuan_pembelajaran` table | ✅ Ada | Perlu cek: Analisis CP → TP otomatis |
| **3. ATP** | Kurikulum (alur TP) | ✅ Ada | Perlu cek: Urutan & prasyarat logic |
| **4. PROTA** | Kurikulum (distribusi JP) | ❓ Unknown | Perlu investigasi |
| **5. PROSEM** | Kurikulum (grid mingguan) | ❓ Unknown | Perlu investigasi (Chronos Engine) |
| **6. Modul Ajar** | E-Learning (materi) | ✅ Ada | Gap: Export to .docx format |
| **7. LKPD** | E-Learning (tugas) | ✅ Ada | Gap: Template LKPD dengan tabel observasi |
| **8. KKTP** | Rapor (rubrik) | ✅ Ada | Gap: 4-tingkat rubrik (BB, Layak, Cakap, Mahir) |
| **9. Asesmen Formatif** | E-Learning nilai harian | ✅ Ada | UI hidden di Rapor |
| **10. Asesmen Sumatif** | CBT / Rapor nilai TP | ⚠️ Partial | CBT not integrated |
| **11. Rapor** | Rapor module | ✅ Ada | Gap: Deskripsi kualitatif otomatis |

---

## Template 1: Analisis CP dan Perumusan TP

**Purpose:** Dekonstruksi paragraf CP kementerian → TP terukur

**Table Structure:**

| Field | Type | Description | Example |
|-------|------|-------------|---------|
| `elemen` | VARCHAR(255) | Nama Elemen CP | "Aljabar" |
| `cp_text` | TEXT | Paragraf CP literal dari BSKAP/KMA | "Peserta didik mampu..." |
| `kko` | VARCHAR(500) | Kata Kerja Operasional (Bloom) | "Mengurutkan, Menganalisis" |
| `lingkup_materi` | VARCHAR(500) | Konten esensial | "Bilangan Rasional" |
| `tp_draft` | TEXT[] | Array rumusan TP | ["KKO + Materi + Konteks", ...] |

**Mapping ke NOS:**

```sql
-- Table: rm_capaian_pembelajaran (master)
CREATE TABLE rm_capaian_pembelajaran (
  id_cp SERIAL PRIMARY KEY,
  elemen VARCHAR(255),
  fase CHAR(1), -- A, B, C, D, E, F
  mapel_id INT,
  cp_text TEXT, -- Literal dari BSKAP 046 / KMA 1503
  created_at TIMESTAMP DEFAULT NOW()
);

-- Table: rm_tujuan_pembelajaran (derived from CP)
CREATE TABLE rm_tujuan_pembelajaran (
  id_tp SERIAL PRIMARY KEY,
  id_cp INT REFERENCES rm_capaian_pembelajaran(id_cp),
  kode_tp VARCHAR(50), -- TP.01, TP.02, ...
  kko VARCHAR(500), -- Extracted from CP
  lingkup_materi VARCHAR(500), -- Extracted from CP
  rumusan_tp TEXT, -- Full TP statement
  alokasi_jp INT, -- Jam Pelajaran
  urutan INT, -- Sequence in ATP
  created_at TIMESTAMP DEFAULT NOW()
);
```

**AI-Assisted Dekonstruksi:**
- Input: `cp_text` (paragraph)
- AI Extract: `kko` (verbs), `lingkup_materi` (nouns)
- AI Generate: `rumusan_tp` (KKO + Materi + Konteks)
- Human Review: Guru approve/edit draft

---

## Template 2: Alur Tujuan Pembelajaran (ATP)

**Purpose:** Urutan logis TP dalam satu Fase

**Table Structure:**

| Field | Type | Description | Example |
|-------|------|-------------|---------|
| `no` | INT | Urutan | 1, 2, 3, ... |
| `kode_tp` | VARCHAR(50) | Kode TP | "TP.01" |
| `rumusan_tp` | TEXT | Tujuan Pembelajaran | "Siswa mampu menganalisis..." |
| `alokasi_jp` | INT | Jam Pelajaran | 8 |
| `metode_urutan` | VARCHAR(255) | Logic pengurutan | "Deduktif (TP.01 prasyarat TP.02)" |
| `target_karakter` | VARCHAR(500) | 8 Dimensi SKL / Panca Cinta | "Penalaran Kritis & Kolaborasi" |

**Mapping ke NOS:**

```sql
-- Add fields to rm_tujuan_pembelajaran
ALTER TABLE rm_tujuan_pembelajaran
ADD COLUMN prasyarat_tp_ids INT[], -- Array of prerequisite TP IDs
ADD COLUMN metode_urutan VARCHAR(255), -- Scaffolding, Deduktif, dll.
ADD COLUMN target_dimensi_profil VARCHAR(500), -- 8 Dimensi SKL
ADD COLUMN target_panca_cinta VARCHAR(100); -- Khusus Madrasah
```

**UI Flow:**
1. Guru drag-and-drop TP untuk reorder
2. Guru pilih prasyarat (TP.01 → TP.02)
3. Guru tag dimensi karakter (checklist 8 dimensi)
4. System validate: Circular dependency prevention

---

## Template 3: Program Tahunan (PROTA)

**Purpose:** Distribusi JP dalam 1 tahun ajaran (36 minggu efektif)

**Table Structure:**

| Field | Type | Description | Example |
|-------|------|-------------|---------|
| `semester` | VARCHAR(10) | Ganjil / Genap | "GANJIL" |
| `no` | INT | Urutan dalam semester | 1, 2, 3, ... |
| `tp_atau_kegiatan` | VARCHAR(500) | TP atau Asesmen/Remedial | "TP.01: Materi A" |
| `alokasi_jp` | INT | Jam Pelajaran | 8 |
| `keterangan` | TEXT | Catatan | "Termasuk asesmen formatif harian" |

**Validation Rules:**
- Total JP Semester Ganjil + Genap = Total JP per tahun (sesuai struktur kurikulum resmi)
- Alokasi asesmen sumatif: 2-4 JP
- Cadangan remedial: 2-4 JP
- Example: MI Kelas I = 72 JP per tahun

**Mapping ke NOS:**

```sql
-- Table: rm_prota
CREATE TABLE rm_prota (
  id_prota SERIAL PRIMARY KEY,
  id_tp INT REFERENCES rm_tujuan_pembelajaran(id_tp),
  id_tp_tahun INT, -- Tahun pelajaran
  semester VARCHAR(10), -- GANJIL / GENAP
  urutan INT,
  jenis_kegiatan VARCHAR(50), -- 'tp' | 'asesmen_sumatif' | 'remedial' | 'cadangan'
  alokasi_jp INT,
  keterangan TEXT,
  created_at TIMESTAMP DEFAULT NOW()
);
```

---

## Template 4: Program Semester (PROSEM) — Chronos Engine

**Purpose:** Grid mingguan dinamis yang lock tanggal tidak efektif (libur, proyek)

**Table Structure:**

| Field | Type | Description | Example |
|-------|------|-------------|---------|
| `no` | INT | Urutan | 1, 2, 3, ... |
| `tp_atau_kegiatan` | VARCHAR(500) | TP atau Asesmen | "TP.01: Materi A" |
| `alokasi_jp` | INT | Total JP | 8 |
| `minggu_1` | INT | JP di minggu 1 | 4 |
| `minggu_2` | INT | JP di minggu 2 | 4 |
| `minggu_3` | INT | JP di minggu 3 | 0 |
| `minggu_N` | INT | JP di minggu N | ... |
| `keterangan` | TEXT | Catatan | "Diajarkan 2 minggu (4 JP/minggu)" |

**Chronos Engine Logic:**
1. Input: Kalender akademik (libur, ujian, proyek)
2. Process: Lock minggu tidak efektif (arsir abu-abu, read-only)
3. Auto-distribute: Alokasi JP dari PROTA → grid minggu yang available
4. Validation: Total JP per minggu ≤ alokasi mapel per minggu

**Mapping ke NOS:**

```sql
-- Table: rm_prosem
CREATE TABLE rm_prosem (
  id_prosem SERIAL PRIMARY KEY,
  id_prota INT REFERENCES rm_prota(id_prota),
  tahun_ajaran VARCHAR(20),
  semester VARCHAR(10),
  bulan INT, -- 1-12
  minggu_ke INT, -- 1-5
  jp_dialokasikan INT,
  status VARCHAR(20), -- 'available' | 'locked_holiday' | 'locked_exam' | 'locked_project'
  created_at TIMESTAMP DEFAULT NOW()
);

-- Table: kalender_akademik
CREATE TABLE kalender_akademik (
  id_event SERIAL PRIMARY KEY,
  id_sekolah INT,
  tanggal DATE,
  jenis_event VARCHAR(50), -- 'libur' | 'ujian' | 'proyek' | 'hari_efektif'
  deskripsi VARCHAR(255),
  created_at TIMESTAMP DEFAULT NOW()
);
```

**UI Flow:**
1. Admin input kalender akademik (libur nasional, libur sekolah, ujian, proyek)
2. System auto-lock minggu yang ada event non-efektif
3. Guru lihat grid PROSEM dengan minggu locked (arsir abu-abu)
4. System auto-suggest distribusi JP ke minggu available
5. Guru approve/adjust manual

---

## Template 5: Lembar Kerja Peserta Didik (LKPD)

**Purpose:** Aktivitas kontekstual harian siswa (eksplorasi mandiri + pemecahan masalah)

**Structure:**

### A. Identifikasi Aktivitas
- Mata Pelajaran
- Fase / Kelas
- Tujuan Pembelajaran (TP)
- Judul Lembar Aktivitas (Eros-Oriented: menarik, kontekstual)

### B. Stimulus Kontekstual
- Teks multi-modal (cerita pemantik, infografis, grafik, kasus riil)

### C. Tabel Pengamatan / Pencatatan Data

| No. | Variabel / Aspek yang Diamati | Hasil Pengamatan / Bukti Fisik | Catatan Analisis Mandiri Siswa |
|-----|-------------------------------|--------------------------------|----------------------------------|
| 1 | Aspek pengamatan 1 | [Diisi siswa] | [Diisi kesimpulan siswa] |
| 2 | Aspek pengamatan 2 | [Diisi siswa] | [Diisi kesimpulan siswa] |

### D. Pertanyaan Reflektif (Higher Order Thinking)
1. Mengapa fenomena tersebut dapat terjadi? Jelaskan hubungan sebab-akibatnya!
2. Bagaimana solusi kreatif kelompokmu untuk mengatasi permasalahan tersebut?

**Mapping ke NOS:**

```sql
-- Table: elearning_lkpd_template (store as JSONB for flexibility)
CREATE TABLE elearning_lkpd_template (
  id_lkpd SERIAL PRIMARY KEY,
  id_materi INT, -- FK to kelas_materi (E-Learning)
  judul VARCHAR(255),
  stimulus_text TEXT,
  stimulus_media_url VARCHAR(500),
  tabel_observasi JSONB, -- Dynamic table structure
  pertanyaan_reflektif TEXT[],
  created_at TIMESTAMP DEFAULT NOW()
);

-- Example JSONB for tabel_observasi:
{
  "columns": ["Variabel", "Hasil Pengamatan", "Catatan Analisis"],
  "rows": [
    {"variabel": "Karakter bahan", "hasil": "", "catatan": ""},
    {"variabel": "Alat pembuatan", "hasil": "", "catatan": ""}
  ]
}
```

**UI Flow:**
1. Guru create LKPD via template builder
2. Upload stimulus (image/video)
3. Define tabel observasi (add/remove columns & rows)
4. Add pertanyaan reflektif HOTS
5. Publish → Siswa akses & fill LKPD digital
6. Submit → Guru review submission

---

## Template 6: Kriteria Ketuntasan Tujuan Pembelajaran (KKTP)

**Purpose:** Rubrik kualitatif-deskriptif (menggantikan KKM angka tunggal)

### Pendekatan 1: Deskripsi Kriteria (Binary Checklist)

| No. | Kriteria Kelayakan | Belum Tercapai | Tercapai |
|-----|-------------------|----------------|----------|
| 1 | Kriteria 1 | ☐ | ☑ |
| 2 | Kriteria 2 | ☑ | ☐ |
| 3 | Kriteria 3 | ☐ | ☑ |

**Kesimpulan:** Murid mencapai TP jika minimal N kriteria "Tercapai"

### Pendekatan 2: Rubrik Kualitatif (4-Tingkat)

**Sesuai BSKAP 058/2025 & KB-ATOM-007:**

| Subdimensi | Baru Berkembang (BB) | Layak | Cakap | Mahir |
|-----------|---------------------|-------|-------|-------|
| Indikator | Belum mampu... | Mampu 1 contoh terbatas | Mampu 2 contoh mandiri | Mampu >2 + rancang model |

### Pendekatan 3: Interval Nilai Deskriptif

| Kriteria | Skala 1 (Belum) | Skala 2 (1 unsur) | Skala 3 (2 unsur) | Skala 4 (3 unsur) | Skala 5 (Lengkap + rekomendasi) |
|----------|----------------|-------------------|-------------------|-------------------|----------------------------------|
| Kriteria A | ☐ | ☐ | ☑ | ☐ | ☐ |
| Kriteria B | ☐ | ☐ | ☐ | ☑ | ☐ |

**Interval Ketuntasan:**
- 0-40%: Remedial total
- 41-65%: Remedial kriteria tertentu
- 66-85%: Tuntas tanpa remedial
- 86-100%: Tuntas + Pengayaan

**Mapping ke NOS:**

```sql
-- Table: rm_kktp_rubrik
CREATE TABLE rm_kktp_rubrik (
  id_kktp SERIAL PRIMARY KEY,
  id_tp INT REFERENCES rm_tujuan_pembelajaran(id_tp),
  pendekatan VARCHAR(50), -- 'deskripsi' | 'rubrik_4_tingkat' | 'interval_nilai'
  kriteria JSONB, -- Dynamic rubrik structure
  created_at TIMESTAMP DEFAULT NOW()
);

-- Example JSONB for Pendekatan 2 (Rubrik 4-Tingkat):
{
  "subdimensi": "Kemampuan menguraikan manfaat energi",
  "tingkat": {
    "baru_berkembang": "Belum mampu menjelaskan konsep manfaat energi alternatif.",
    "layak": "Mampu menguraikan 1 contoh manfaat energi secara terbatas.",
    "cakap": "Mampu menjelaskan 2 ragam sumber energi alternatif secara mandiri.",
    "mahir": "Mampu menjelaskan >2 contoh dan merancang model energi mandiri."
  }
}
```

**UI Flow:**
1. Guru pilih pendekatan KKTP (1, 2, atau 3)
2. System generate template rubrik
3. Guru customize deskripsi per tingkat
4. Save → Rubrik linked ke TP
5. Saat penilaian: Guru pilih tingkat per siswa → System auto-calculate ketuntasan

---

## Template 7: Buku Penilaian & Pengolahan Rapor

**Purpose:** Isolasi nilai formatif (rekam saja) + pengolahan nilai sumatif → rapor akhir

### A. Tabel Pengolahan Nilai Sumatif

| Nama Siswa | Sumatif 1 (TP.01) | Sumatif 2 (TP.02) | Sumatif 3 (TP.03) | SAS (Sumatif Akhir Semester) | Nilai Rapor Akhir |
|------------|-------------------|-------------------|-------------------|------------------------------|-------------------|
| Ahmad | 85 | 83 | 60 | 84 | **78** (rata-rata murni) |
| Baim | 64 | 68 | 80 | 96 | **77** |

**Kalkulasi:** Nilai Rapor Akhir = AVG(Sumatif 1, Sumatif 2, Sumatif 3, SAS)

**Alternative:** Weighted average (mis: SAS 40%, TP.01-03 each 20%)

### B. Template Rapor Resmi (Format e-Rapor PPA 2025)

**Data Identitas:**
- Nama Murid | Kelas / Fase
- Sekolah | Tahun Ajaran

| No. | Mata Pelajaran | Nilai Akhir | Capaian Kompetensi (Deskripsi Kalimat Positif) |
|-----|---------------|-------------|------------------------------------------------|
| 1 | Bahasa Indonesia | 87 | **Menunjukkan penguasaan sangat baik** dalam memahami struktur teks deskripsi. **Perlu bimbingan** dalam pengelolaan berkas digital. |
| 2 | Matematika | 85 | **Menunjukkan penguasaan sangat baik** dalam konsep bilangan bulat. **Perlu peningkatan** dalam pemecahan masalah kontekstual kompleks. |

**Deskripsi Kualitatif Otomatis (AI-Generated):**
- **Highest TP (>= 85):** "Menunjukkan penguasaan sangat baik dalam [lingkup materi TP dengan nilai tertinggi]"
- **Lowest TP (< 70):** "Perlu bimbingan dalam [lingkup materi TP dengan nilai terendah]"

**Mapping ke NOS:**

```sql
-- Table: rapor_nilai_akhir_semester
CREATE TABLE rapor_nilai_akhir_semester (
  id_nilai_akhir SERIAL PRIMARY KEY,
  id_siswa INT,
  id_mapel INT,
  id_tp INT, -- Tahun pelajaran
  id_smt INT, -- Semester
  sumatif_tp JSONB, -- {"tp_01": 85, "tp_02": 83, "tp_03": 60}
  sumatif_sas INT, -- Sumatif Akhir Semester
  nilai_rapor_akhir DECIMAL(5,2), -- Calculated average
  deskripsi_kualitatif TEXT, -- AI-generated
  created_at TIMESTAMP DEFAULT NOW()
);
```

**AI Prompt for Deskripsi Kualitatif:**
```
Input:
- Mapel: Matematika
- Nilai per TP: TP.01 (85), TP.02 (83), TP.03 (60), SAS (84)
- Lingkup materi per TP: TP.01 (Bilangan Bulat), TP.02 (Pecahan), TP.03 (Aljabar Dasar)

Generate:
Deskripsi 2 kalimat:
1. [Kalimat positif] untuk TP dengan nilai tertinggi (TP.01: 85)
2. [Kalimat perbaikan] untuk TP dengan nilai terendah (TP.03: 60)

Format:
"Menunjukkan penguasaan sangat baik dalam [materi TP.01]. Perlu peningkatan dalam [materi TP.03]."
```

---

## Template 8: Modul Ajar / RPP (Format PPA 2025)

**Purpose:** Desain pembelajaran per pertemuan dengan Deep Learning (3M: Mindful, Meaningful, Joyful)

### Struktur Dokumen:

**I. INFORMASI IDENTITAS UMUM**
- Nama Penyusun / Guru
- Satuan Pendidikan
- Mata Pelajaran
- Fase / Tingkat Kelas
- Alokasi Waktu (JP × Menit)
- Rujukan Regulasi CP (BSKAP 046 / KMA 1503)
- Pedoman Asesmen & SKL (BSKAP 058)
- Paradigma: Pembelajaran Mendalam / KBC

**II. IDENTIFIKASI RUANG LINGKUP & DESAIN PEMBELAJARAN**

**A. Target Capaian Pembelajaran (CP) Elemen Terpilih**
- Nama Elemen CP
- Naskah Paragraf CP Asli (literal from BSKAP/KMA)

**B. Rumusan Tujuan Pembelajaran (TP) & Alur (ATP)**
- TP 1.1: [KKO Bloom C4-C6] + [Lingkup Materi Esensial]
- TP 1.2: ...

**C. Target Perkembangan Karakter Lulusan (8 Dimensi SKL / Panca Cinta)**
- Checklist: 8 Dimensi Profil Lulusan (KB-ATOM-001)
- Khusus Madrasah: Panca Cinta (KB-KBC-MAT-001)

**D. Desain Pengalaman & Pemanfaatan Lingkungan Digital**

| Komponen | Keterangan | Sumber / Alat |
|----------|-----------|---------------|
| Praktik Pedagogis | PBL / PjBL / Inquiry | Sintaks model |
| Kemitraan | Kolaborasi lintas mapel, orang tua, DUDI | ... |
| Lingkungan | Ruang kelas, laboratorium, outdoor | ... |
| Pemanfaatan Digital | AI, media digital, teknologi asistif | Youtube, Excel, Quizizz |

**III. SIKLUS LANGKAH PEMBELAJARAN (DEEP LEARNING TIMELINE)**

**A. Asesmen Awal & Tindak Lanjut Kesiapan Belajar**
- Metode: Pertanyaan pemantik / kuis singkat
- Tindak Lanjut:
  - Skenario A (Paham): Aktivitas mandiri tinggi
  - Skenario B (Belum paham): Pendampingan terbimbing

**B. Aktivitas Pembelajaran Utama (3M & 4 Olah)**

**1. Tahap MEMAHAMI (Mindful) — [15 Menit]**
- Olah Hati & Rasa: Ice breaking, pertanyaan pemantik
- Aktivitas: Siswa amati stimulus (gambar/video)

**2. Tahap MENGAPLIKASIKAN (Meaningful) — [45 Menit]**
- Olah Pikir: Eksplorasi LKPD dalam kelompok heterogen
- Diferensiasi:
  - Konten: Bahan bacaan tingkat kerumitan bervariasi
  - Proses: Scaffolding untuk kelompok lambat
  - Produk: Kemerdekaan format hasil (poster, video, audio)

**3. Tahap MEREFLEKSIKAN (Joyful) — [20 Menit]**
- Olah Raga & Rasa: Presentasi hasil dengan apresiasi
- Refleksi: Jurnal singkat / emoji perasaan

**IV. ASESMEN DAN PENILAIAN AUTENTIK**

**A. Tabel Rencana Strategi Asesmen**

| Jenis | Bentuk | Instrumen | Target Kriteria |
|-------|--------|-----------|----------------|
| Asesmen Awal | Tes lisan | Panduan tanya jawab | Deteksi kesiapan |
| Formatif (Proses) | Observasi kinerja | Rubrik observasi | Kolaborasi, komunikasi |
| Sumatif (Akhir) | Tes tertulis HOTS | Soal pilihan kompleks/esai | Penguasaan TP |

**B. Rubrik KKTP**
- (Reference: Template 6 — KKTP)

**V. LAMPIRAN PENDUKUNG**
- A. LKPD (Reference: Template 5)
- B. Lembar Bimbingan Remedial

**VI. VALIDASI DAN PENGESAHAN**
- Kepala Sekolah: [Tanda tangan]
- Guru Mata Pelajaran: [Tanda tangan]

**Khusus Madrasah (KBC Integration):**
- Apersepsi: Tadabbur ayat Al-Qur'an / Hadis
- Sintaks: FIDS (Feel, Imagine, Do, Share) / ARKA (Aktivitas, Refleksi, Konsep, Aplikasi)
- Komunikasi: Compassionate Communication (Koneksi Sebelum Koreksi)

**Mapping ke NOS:**

```sql
-- Table: elearning_modul_ajar
CREATE TABLE elearning_modul_ajar (
  id_modul_ajar SERIAL PRIMARY KEY,
  id_tp INT REFERENCES rm_tujuan_pembelajaran(id_tp),
  id_guru INT,
  judul VARCHAR(255),
  metadata JSONB, -- Identitas umum (fase, alokasi waktu, dll.)
  cp_referensi TEXT, -- Literal CP text
  target_karakter VARCHAR(500), -- 8 Dimensi / Panca Cinta
  desain_pengalaman JSONB, -- Praktik pedagogis, kemitraan, dll.
  langkah_pembelajaran JSONB, -- 3M (Mindful, Meaningful, Joyful) steps
  asesmen JSONB, -- Rencana asesmen awal, formatif, sumatif
  lampiran_lkpd_id INT, -- FK to elearning_lkpd_template
  lampiran_kktp_id INT, -- FK to rm_kktp_rubrik
  export_docx_path VARCHAR(500), -- Path to exported .docx file
  created_at TIMESTAMP DEFAULT NOW()
);
```

**Export 1-Click Logic:**
1. User klik "Export Modul Ajar"
2. Backend fetch data from `elearning_modul_ajar` + related tables
3. Populate .docx template with data (using library like `python-docx` or `PHPWord`)
4. Apply layout rules:
   - Margin: Atas 3cm, Bawah 3cm, Kiri 4cm, Kanan 3cm
   - Kertas: A4
   - Font: Arial/Times New Roman 11-12pt
   - Tabel: Auto-fit, no row split across pages, repeat header rows
5. Return .docx file for download

---

## Backend Integration Guidance

### Database Schema Recommendation

**Use PostgreSQL with JSONB** for flexible document structures:

```sql
-- Example: Flexible LKPD storage
CREATE TABLE elearning_lkpd_template (
  id_lkpd SERIAL PRIMARY KEY,
  id_materi INT,
  judul VARCHAR(255),
  stimulus_text TEXT,
  stimulus_media_url VARCHAR(500),
  tabel_observasi JSONB, -- Dynamic columns & rows
  pertanyaan_reflektif TEXT[],
  created_at TIMESTAMP DEFAULT NOW()
);
```

**Benefits:**
- Schema evolution without ALTER TABLE
- Fast export to Microsoft Word (JSON → .docx template)
- Query flexibility (JSONB operators)

### Export Engine Specification

**Tech Stack:**
- PHP: `PHPWord` library
- Python: `python-docx` library
- Node.js: `docxtemplater` library

**Workflow:**
1. User request: "Export Modul Ajar untuk TP.01"
2. Backend fetch: 
   - Modul Ajar metadata
   - CP literal text
   - TP rumusan
   - LKPD content
   - KKTP rubrik
3. Populate .docx template:
   - Replace placeholders: `{{judul_modul}}`, `{{cp_text}}`, `{{tp_rumusan}}`
   - Generate tables dynamically (tabel observasi, rubrik KKTP)
   - Insert images/charts if needed
4. Apply layout constraints:
   - Lock margin, font, spacing
   - Table properties: no-split, repeat-header
5. Return .docx file

**Template File Structure:**
```
template/
  ├── modul_ajar_template.docx (with placeholders)
  ├── lkpd_template.docx
  ├── kktp_template.docx
  └── rapor_template.docx
```

---

## Validation Checklist

### Template Compliance

- [ ] CP text literal dari BSKAP 046 / KMA 1503 (tidak diubah)
- [ ] TP menggunakan KKO Bloom (C1-C6)
- [ ] ATP mengurutkan TP secara logis (prasyarat clear)
- [ ] PROTA total JP sesuai struktur kurikulum resmi
- [ ] PROSEM lock minggu tidak efektif (Chronos Engine)
- [ ] LKPD include stimulus kontekstual + tabel observasi + HOTS questions
- [ ] KKTP menggunakan rubrik 4-tingkat (BB, Layak, Cakap, Mahir) atau interval deskriptif
- [ ] Modul Ajar follow Deep Learning (3M: Mindful, Meaningful, Joyful)
- [ ] Rapor include deskripsi kualitatif (AI-generated)

### Export Quality

- [ ] .docx margin correct (Atas 3cm, Bawah 3cm, Kiri 4cm, Kanan 3cm)
- [ ] Font consistent (Arial/Times 11-12pt)
- [ ] Table tidak terpotong di tengah halaman
- [ ] Header table repeat di halaman berikutnya
- [ ] No placeholder left unfilled (`{{...}}`)

---

## Integration Roadmap untuk NOS

### Phase 1: Backend Schema (1-2 minggu)
- [ ] Create tables: `rm_capaian_pembelajaran`, `rm_prota`, `rm_prosem`, `kalender_akademik`
- [ ] Add fields to existing tables: `rm_tujuan_pembelajaran` (prasyarat, metode urutan, target karakter)
- [ ] Create JSONB tables: `elearning_lkpd_template`, `rm_kktp_rubrik`, `elearning_modul_ajar`

### Phase 2: UI for Template Management (2-3 minggu)
- [ ] CP → TP Dekonstruksi (AI-assisted)
- [ ] ATP Drag-and-drop editor (urutan TP + prasyarat)
- [ ] PROTA Calculator (distribusi JP)
- [ ] PROSEM Chronos Engine (kalender akademik + auto-lock)
- [ ] LKPD Template Builder
- [ ] KKTP Rubrik Editor (3 pendekatan)
- [ ] Modul Ajar Form (3M steps, asesmen plan)

### Phase 3: Export Engine (1-2 minggu)
- [ ] Setup .docx template files
- [ ] Implement export logic (PHPWord / python-docx)
- [ ] Layout validation (margin, font, table properties)
- [ ] Test export untuk semua template (Modul Ajar, LKPD, KKTP, Rapor)

### Phase 4: Hulu-Hilir Validation (1 minggu)
- [ ] End-to-end test: CP → TP → ATP → PROTA → PROSEM → Modul Ajar → LKPD → Asesmen → Rapor
- [ ] Data flow validation: Semua data connect tanpa manual re-entry
- [ ] Compliance check: Template output match regulasi (PPA 2025, BSKAP 046/058, KMA 1503)

---

## Related Skills

**Related Skills:**
- `kurikulum-merdeka-2025-knowledge-base.md` — CP, TP, KKTP framework
- `kurikulum-berbasis-cinta-2025-knowledge-base.md` — KBC for Madrasah (FIDS, ARKA, Panca Cinta)
- `educational-domain-knowledge.md` — Terminologi pendidikan
- `product-audit-methodology.md` — Validation framework

---

## Changelog

**Version 1.0.0 (2026-12-07):**
- Initial creation from Product Owner's template export
- 8 templates documented (CP-TP, ATP, PROTA, PROSEM, LKPD, KKTP, Rapor, Modul Ajar)
- Database schema recommendations (PostgreSQL + JSONB)
- Export engine specification (.docx 1-click export)
- Integration roadmap untuk NOS (4 phases)
- Hulu-Hilir workflow mapping

---

**End of Template Knowledge Base Skill**
