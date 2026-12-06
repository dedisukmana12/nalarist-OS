# Product Audit Methodology

Metodologi standar untuk mengaudit produk software secara sistematis dan evidence-based.

## A. CODEBASE DISCOVERY PROTOCOL

### Prosedur Inventarisasi Modul

1. **Penemuan controller:**
   ```bash
   find application/controllers -type f -name "*.php" | wc -l
   ls -1 application/controllers/*.php
   ```
   - Klasifikasi: API (`Api_v1_*.php`) vs View controllers
   - Catat: obfuscated vs clean code
   - Format bukti: `[FACT:CODE] application/controllers/X.php — 1234 lines`

2. **Analisis model:**
   ```bash
   find application/models -type f -name "*.php"
   ```
   - Identifikasi tipe model: clean / obfuscated
   - Petakan dependensi controller-model
   - Bukti: `[FACT:CODE] X_controller menggunakan Y_model`

3. **Pemetaan fitur frontend:**
   ```bash
   ls -1d frontend/src/features/*/
   ```
   - List semua modul fitur
   - Hitung file komponen per modul
   - Bukti: `[FACT:CODE] frontend/src/features/rapor/ — 10 files, 2345 lines`

### Penelusuran Dependensi

1. **Dependensi backend:**
   - Periksa imports di file controller
   - `$this->load->model('X_model')`
   - `$this->load->library('Y_service')`

2. **Dependensi frontend:**
   - Periksa import statements di file `.tsx`
   - API calls via `apiFetch('/api/v1/...')`
   - Imports komponen

3. **Dependensi lintas-modul:**
   - Modul mana yang membaca data dari tabel mana
   - API mana yang memanggil service mana
   - Bukti: `[FACT:CODE] Module A depends on Module B via foreign key table.a_id -> table_b.id`

## B. DATA FLOW TRACING PROTOCOL

### Analisis Data Flow End-to-End

Untuk setiap entitas kunci (mis: "nilai siswa", "data siswa", "keuangan"):

1. **Titik input:**
   - Controller/endpoint mana yang menerima data?
   - HTTP method (POST/PUT/PATCH)?
   - Aturan validasi?
   - Bukti: `[FACT:CODE] Api_v1_rapor.php:123 — POST /api/v1/nilai`

2. **Penyimpanan:**
   - Tabel mana?
   - Struktur kolom?
   - Constraints (PRIMARY KEY, FOREIGN KEY, UNIQUE)?
   - Bukti: `[FACT:DB] table `nilai` (id, siswa_id FK siswa.id, mapel_id FK mapel.id, nilai INT)`
   - [CATATAN] Tidak dapat memverifikasi DB schema live (akses ditolak), harus inspeksi file migrasi atau definisi model

3. **Transform/Business Logic:**
   - Service/model mana yang memproses data?
   - Business rules yang diterapkan?
   - Bukti: `[FACT:CODE] Rapor_service.php:456 — menghitung rata-rata dengan threshold KKM`

4. **Output:**
   - Endpoint API mana yang mengembalikan data?
   - Struktur response?
   - Bukti: `[FACT:CODE] Api_v1_rapor.php:789 — GET /api/v1/rapor returns {siswa, nilai[], rata_rata}`

5. **Display:**
   - Komponen frontend mana yang menampilkan data?
   - Bukti: `[OBSERVED:UI] frontend/src/features/rapor/NilaiListPage.tsx`

6. **Export:**
   - Generasi Excel/PDF?
   - Kepatuhan format (mis: RDM)?
   - Bukti: `[FACT:CODE] Rdmexport.php:101 — exports to Excel template`

### Identifikasi Source of Truth

Untuk master entities, tentukan:
- Di mana data dibuat? (single source)
- Di mana data diupdate? (single authority atau multiple?)
- Di mana data direferensikan? (read-only dependencies)
- Deteksi: penyimpanan duplikat (data sama di multiple tables tanpa sync)

Format bukti:
```
[SOURCE OF TRUTH] Entity: Siswa
- Created: Api_v1_master.php (Operator Admin)
- Updated: Api_v1_master.php (Operator Admin), Api_v1_ppdb.php (selama admission)
- Read by: Api_v1_rapor, Api_v1_presensi, Api_v1_keuangan, dll.
- [RISK] Multiple write points — potensi inkonsistensi data
```

## C. BUSINESS PROCESS MAPPING STANDARD

### Langkah Penemuan Proses

1. **Definisikan scope:**
   - Mulai: "User ingin mencapai X"
   - Akhir: "X selesai dan hasilnya Y"

2. **Petakan user journey:**
   - Entry point (halaman/menu mana)
   - Navigation path
   - Forms/inputs yang diperlukan
   - Langkah validasi/persetujuan
   - Tampilan konfirmasi/hasil

3. **Hitung interaksi:**
   - Clicks untuk menyelesaikan
   - Form fields yang harus diisi
   - Waktu tunggu/approval delays

4. **Identifikasi decision points:**
   - Cabang if-then-else
   - Validation gates (bisa lanjut atau harus perbaiki)
   - Approval gates (harus tunggu otoritas)

5. **Deteksi gaps:**
   - Langkah hilang dalam workflow
   - Manual workarounds (Excel import/export)
   - Duplikasi data entry
   - Tidak ada jalur error recovery yang jelas

### Dokumentasi RACI

Untuk setiap langkah workflow:
| Langkah | Responsible | Accountable | Consulted | Informed |
|---------|-------------|-------------|-----------|----------|
| ... | Siapa melakukan kerja | Siapa menyetujui | Siapa memberi input | Siapa diberitahu |

Bukti per langkah:
- [FACT:CODE] Referensi implementasi sistem
- [PRACTICE] Workflow operasional sekolah
- [GAP] Hilang dari sistem

## D. INTEGRATION COHERENCE ANALYSIS

### Pemeriksaan Integrasi Modul

1. **List semua modul:**
   - Dari inventarisasi controller
   - Dari fitur frontend
   - Dari dokumen audit domain

2. **Petakan dependensi:**
   - Modul A menggunakan data dari Modul B
   - Bukti: foreign keys, API calls, shared services

3. **Periksa otomasi handoff:**
   - Apakah data mengalir otomatis?
   - Atau copy-paste manual diperlukan?
   - Contoh: "Setelah admisi PPDB, apakah data auto-populate di Akademik master?"

4. **Periksa konsistensi business rule:**
   - Contoh: KKM didefinisikan di Kurikulum
   - Apakah KKM yang sama digunakan di Nilai dan Rapor?
   - Bukti: perbandingan query

5. **Deteksi silo:**
   - Modul yang tidak terintegrasi
   - Duplikasi fungsi lintas modul
   - Bukti: tidak ada shared data, tidak ada API calls

### Template Matriks Integrasi

| Modul A | Modul B | Tipe Integrasi | Status | Bukti |
|---------|---------|----------------|--------|-------|
| Kurikulum | Rapor | Shared KKM | ✓ Terintegrasi | FK nilai.kkm_id |
| Keuangan | Keuangan Institusi | Auto-posting | ✗ Manual | Tidak ada trigger ditemukan |

## E. UX ANALYSIS FRAMEWORK

### User Journey Mapping

1. **Definisikan persona:**
   - Guru Mapel, Wali Kelas, Wakamad, Kepala, Operator, Orang Tua, Siswa

2. **Definisikan common task:**
   - Contoh: "Guru input nilai ulangan harian"

3. **Petakan journey:**
   - Login → Dashboard → Menu Nilai → Pilih kelas → Input form → Save → Preview → Submit
   - Bukti: `[OBSERVED:UI] Component path and screenshots`

4. **Hitung interaksi:**
   - Clicks: 8
   - Form fields: 15 (manual per siswa)
   - Navigation depth: 4 levels

5. **Identifikasi friction:**
   - Label membingungkan
   - Guidance hilang (tooltip, next-action hint)
   - Error messages tidak jelas
   - Excessive clicks untuk task sederhana
   - Tidak ada bulk operations (harus input satu-satu)

### Tipe Bukti untuk UX

- **[FACT:CODE]:** Referensi kode komponen
  - `frontend/src/features/rapor/NilaiInputPage.tsx:45`
- **[OBSERVED:UI]:** Inspeksi UI yang dirender
  - "Form memiliki 15 input fields, tidak ada tombol bulk import"
- **[TEST:INTERACTION]:** Testing aktual dilakukan
  - "Diklik melalui workflow, butuh 8 clicks untuk menyelesaikan"
- **[USER:FEEDBACK]:** Feedback user nyata (jika disediakan Product Owner)
  - "Guru melaporkan kebingungan tentang istilah 'CP' vs 'Capaian Pembelajaran'"

**PENTING:** Bedakan:
- Code inspection (apa yang dilakukan kode)
- UI observation (apa yang dilihat user)
- Interaction testing (apa yang terjadi ketika user berinteraksi)
- User validation (apa yang dilaporkan user nyata)

JANGAN simpulkan "users will be confused" hanya berdasarkan kode — label sebagai [INTERPRETATION] kecuali didukung [USER:FEEDBACK] atau [TEST:INTERACTION]

### Pemeriksaan Konsistensi Terminologi

Buat tabel mapping:
| Label UI NOS | Field API Backend | Istilah Regulasi | Kosakata Guru | Status |
|--------------|-------------------|------------------|---------------|--------|
| CP | cp_id | Capaian Pembelajaran | CP / Tujuan Belajar | ⚠️ Tidak konsisten |
| KKM | kkm | Kriteria Ketuntasan Minimal | KKM | ✓ Konsisten |

Bukti:
- [FACT:CODE] Komponen UI menampilkan "CP"
- [FACT:CODE] API mengembalikan field "cp_id"
- [REGULATION] Istilah resmi adalah "Capaian Pembelajaran"
- [PRACTICE] Guru umumnya menggunakan "CP"

## F. EVIDENCE STANDARD

### Format Bukti Wajib

Setiap temuan HARUS menyertakan minimal satu link bukti:

| Label | Format | Contoh |
|-------|--------|---------|
| [FACT:CODE] | `file.ext:line — description` | `Api_v1_rapor.php:123 — memvalidasi range nilai 0-100` |
| [FACT:DB] | `table(column) — constraint` | `nilai(siswa_id FK siswa.id)` |
| [FACT:DOC] | `/docs/path#section` | `/docs/architecture/whole-app-audit-2026-12/05_MODULE_AUDIT.md#domain-5` |
| [FACT:REGULATION] | `Nomor/Tahun/Pasal — Status` | `Permendikbud 21/2022 Pasal 5 — [ACTIVE]` |
| [OBSERVED:UI] | `component — description` | `NilaiInputPage.tsx — menampilkan 15 input fields` |
| [TEST:INTERACTION] | `test performed — result` | `Diklik melalui flow — memerlukan 8 clicks` |
| [PRACTICE] | `source — description` | `MA Bojongjati workflow — Excel import manual` |
| [USER:FEEDBACK] | `source — quote` | `Guru A: "istilah CP membingungkan"` (jika disediakan) |
| [ASSUMPTION] | `statement — needs verification` | `Mengasumsikan guru lebih suka bulk input` |
| [INTERPRETATION] | `analysis — not hard fact` | `UI kompleks mungkin menyebabkan kebingungan` |
| [RECOMMENDATION] | `proposed change` | `Tambahkan fitur bulk import` |
| [UNKNOWN] | `cannot verify — reason` | `DB schema tidak diketahui — tidak ada akses live` |
| [TBD] | `requires Product Owner input` | `Perlu konfirmasi approval workflow dengan sekolah` |

### Quality Gates

Sebelum mempresentasikan temuan:
- [ ] Semua temuan memiliki minimal 1 link bukti
- [ ] [ASSUMPTION] dan [INTERPRETATION] dilabel dengan jelas
- [ ] Klaim [FACT] dapat diverifikasi
- [ ] [UNKNOWN] dan [TBD] ditandai eksplisit
- [ ] Kontradiksi diflag
- [ ] Tidak ada temuan duplikat

## G. CONTRADICTION DETECTION PROTOCOL

Ketika bukti yang bertentangan ditemukan:

1. **Flag dengan [CONTRADICTION]**
2. **Presentasikan kedua sumber:**
   - Sumber A: [bukti]
   - Sumber B: [bukti]
3. **Analisis:**
   - Mana yang lebih otoritatif?
   - Apakah keduanya benar dalam konteks berbeda?
   - Apakah salah satu sudah usang?
4. **Resolusi:**
   - Jika dapat diselesaikan: jelaskan resolusi
   - Jika tidak: eskalasi ke Product Owner

Contoh:
```
[CONTRADICTION]
- Sumber A: Dokumentasi menyatakan "KKM hanya dikelola di Kurikulum"
  - [FACT:DOC] /docs/MASTER_CONTEXT.md#kurikulum
- Sumber B: Kode menunjukkan KKM dapat diedit di Rapor
  - [FACT:CODE] Api_v1_rapor.php:456 update_kkm_override()
  
Resolusi: Keduanya benar — Kurikulum menetapkan KKM sekolah, Rapor mengizinkan override per-siswa.
Rekomendasi: Update dokumentasi untuk menjelaskan KKM dua tingkat.
```

## H. USAGE BY AGENTS

Agen yang melakukan investigasi harus:
1. Ikuti prosedur ini secara sistematis
2. Terapkan standar bukti ke semua temuan
3. Gunakan template untuk output yang konsisten
4. Flag kontradiksi segera
5. Bedakan fakta dari interpretasi
6. Referensikan dokumen audit yang ada sebelum menemukan ulang
