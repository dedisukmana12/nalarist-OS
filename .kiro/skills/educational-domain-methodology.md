# Educational Domain Methodology

Panduan metodologi untuk memahami, memvalidasi, dan memeriksa kepatuhan sistem terhadap domain pendidikan Indonesia.

## A. REGULATORY VERIFICATION PROTOCOL

### Cara Memverifikasi Klaim Regulasi

1. **Identifikasi jenis klaim:**
   - Mandatory requirement (WAJIB comply)
   - Recommended practice (SEBAIKNYA follow)
   - Common practice (diamati tapi tidak diwajibkan)

2. **Temukan sumber:**
   - Permendikbud / KMA / Peraturan resmi
   - Juknis (Petunjuk Teknis) EMIS / Dapodik
   - Pedoman operasional Kemendikbud / Kemenag

3. **Verifikasi kebaruan:**
   - Cek tanggal dokumen
   - Cek apakah dicabut/diganti
   - Tandai status: [ACTIVE] / [SUPERSEDED] / [DEPRECATED]

4. **Dokumentasikan sumber:**
   - Format: `[REGULATION] Nomor/Tahun/Pasal — Status: [ACTIVE/SUPERSEDED]`
   - Contoh: `[REGULATION] Permendikbud No.21/2022 Pasal 5 — Status: [ACTIVE]`

5. **Jika tidak dapat memverifikasi:**
   - Label: `[PRACTICE]` untuk praktik umum yang diamati
   - Label: `[TBD]` jika memerlukan konfirmasi Product Owner
   - Label: `[UNKNOWN]` jika tidak ada informasi tersedia

### Kelembagaan Sekolah/Madrasah

[PRACTICE] Berdasarkan struktur organisasi sekolah umum:
- Kepala Sekolah/Madrasah (otoritas keputusan tertinggi)
- Wakil Kepala (4 bidang: Kurikulum, Kesiswaan, Sarpras, Humas)
- Guru Mata Pelajaran (pengajar mata pelajaran)
- Wali Kelas (guru pembimbing kelas)
- Tata Usaha (staf administrasi)
- Bimbingan Konseling (konselor)
- Operator (operator sistem)

[TBD] Batas peran spesifik dan tingkat kewenangan memerlukan validasi dengan sekolah aktual

### Kurikulum Framework

[REGULATION] Struktur Kurikulum Merdeka — Kepmendikbud 56/2022:
- CP (Capaian Pembelajaran) — learning outcomes per fase
- TP (Tujuan Pembelajaran) — tujuan tingkat pelajaran
- ATP (Alur Tujuan Pembelajaran) — trajektori pembelajaran
- Prota/Promes — perencanaan tahunan/semester
- Modul Ajar — rencana pelajaran

[PRACTICE] K13 dan K13 Revisi masih digunakan di banyak sekolah (periode transisi)

### Penilaian & Pelaporan

[REGULATION] Jenis asesmen — Permendikbud 21/2022:
- Asesmen Formatif (formative)
- Asesmen Sumatif (summative)
- Projek Penguatan Profil Pelajar Pancasila (P5)

[PRACTICE] Struktur rapor umum:
- KKM (Kriteria Ketuntasan Minimal)
- Predikat (skala A/B/C/D)
- Deskripsi narasi (narrative description)
- Keputusan kenaikan kelas / kelulusan

### Interoperabilitas Data

[REGULATION] Persyaratan pelaporan EMIS (Kemenag):
- [TBD] Memerlukan verifikasi Juknis EMIS tahun berlaku terbaru

[REGULATION] Persyaratan pelaporan Dapodik (Kemdikbud):
- [TBD] Memerlukan verifikasi Juknis Dapodik tahun berlaku terbaru

[PRACTICE] Format ekspor RDM (Rapor Digital Madrasah):
- Template Excel dari EMIS Kemenag
- Struktur kolom spesifik

## B. SCHOOL WORKFLOW MAPPING FRAMEWORK

### Proses Penemuan Workflow Standar

1. **Identifikasi ruang lingkup workflow**
   - Titik awal (mis: "Calon siswa mendaftar")
   - Titik akhir (mis: "Siswa terdaftar di kelas")

2. **Petakan aktor & peran**
   - Siapa yang memulai?
   - Siapa yang menyediakan data/input?
   - Siapa yang memvalidasi/verifikasi?
   - Siapa yang menyetujui/memutuskan?
   - Siapa yang diberitahu?

3. **Identifikasi langkah-langkah workflow**
   - Langkah berurutan
   - Titik keputusan (if-then-else)
   - Gerbang persetujuan
   - Penanganan pengecualian (apa jika ditolak/gagal?)

4. **Deteksi pola workflow**
   - Linear (A → B → C)
   - Bercabang (A → B atau C)
   - Loop (ulangi sampai kondisi terpenuhi)
   - Paralel (A dan B bersamaan)

5. **Dokumentasikan bukti**
   - [PRACTICE] Berdasarkan observasi sekolah
   - [FACT:CODE] Diimplementasikan di sistem (referensi kode)
   - [GAP] Hilang dari sistem (seharusnya ada tapi tidak)

### Workflow Sekolah Umum

#### PPDB → Admisi → Penempatan Kelas
[PRACTICE] Alur tipikal:
1. Pendaftaran (registration) — Operator PPDB
2. Verifikasi berkas (document verification) — Panitia PPDB
3. Seleksi (selection) — Panitia + Kepala
4. Pengumuman (announcement) — Publik
5. Daftar ulang (re-registration) — Calon siswa + Operator
6. Penempatan kelas (class assignment) — Wakamad Kurikulum / Wakamad Kesiswaan
7. Pembuatan akun (account creation) — Operator

[TBD] Memerlukan validasi: Apakah NOS mendukung auto-assignment ke kelas berdasarkan kriteria?

#### Perencanaan → Pembelajaran → Penilaian → Rapor
[PRACTICE] Alur tipikal:
1. ATP & Modul Ajar — Guru Mapel (planning)
2. Jadwal mengajar — Wakamad Kurikulum
3. Presensi KBM — Guru Mapel (attendance)
4. Input nilai — Guru Mapel (grades)
5. Validasi nilai — Wali Kelas / Wakamad Kurikulum
6. Cetak rapor — Wali Kelas / TU
7. Pembagian rapor — Wali Kelas

[FACT:CODE] Implementasi NOS memerlukan verifikasi

## C. BUSINESS PROCESS ANALYSIS STANDARD

### Template Matriks RACI

Untuk setiap langkah workflow, identifikasi:
- **R (Responsible):** Siapa yang melakukan pekerjaan
- **A (Accountable):** Siapa yang memiliki otoritas keputusan / persetujuan
- **C (Consulted):** Siapa yang memberikan input (dua arah)
- **I (Informed):** Siapa yang diberitahu (satu arah)

Contoh:
| Langkah | R | A | C | I |
|---------|---|---|---|---|
| Pendaftaran PPDB | Operator | Panitia | - | Kepala |
| Verifikasi berkas | Panitia | Kepala | - | Operator |

### Checklist Deteksi Gap

- [ ] **Missing step:** Langkah yang diharapkan tidak diimplementasikan
- [ ] **Manual workaround:** Sistem memaksa proses manual (mis: ekspor-impor Excel)
- [ ] **Duplicate data entry:** Data sama diinput berkali-kali
- [ ] **Broken handoff:** Data tidak mengalir otomatis ke langkah berikutnya
- [ ] **No validation:** Tidak ada pemeriksaan/persetujuan
- [ ] **No exception handling:** Tidak ada jalur jelas jika langkah gagal

## D. USAGE BY AGENTS

Agen harus mereferensikan metodologi ini ketika:
- Memvalidasi klaim kepatuhan regulasi
- Memetakan workflow sekolah
- Mendeteksi gap proses
- Menilai praktikalitas workflow

Selalu label klaim dengan tepat:
- [REGULATION] + sumber + status
- [PRACTICE] + basis observasi
- [TBD] + memerlukan konfirmasi
- [UNKNOWN] + tidak dapat diverifikasi
