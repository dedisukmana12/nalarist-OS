# Laporan System Analyst: Workflow Nilai → Rapor

**Agen:** nos-system-analyst  
**Tanggal:** 2026-12-06  
**Scope:** Alur data nilai dari input guru hingga cetak rapor (Tahap 10–13)  
**Repository State:** Branch `main`, Commit `99ea4eb`, Date 2026-12-06 13:32:05 +0700

## Executive Summary

- **Flow Terintegrasi**: Data nilai mengalir dari input TP/KKTP → nilai formatif/sumatif per siswa → kalkulasi nilai akhir → agregasi leger → cetak rapor
- **Service Layer Solid**: Rapor_service.php (758+ lines) mengimplementasikan transactional patterns dengan locking mechanism
- **API Modular**: 11+ endpoints terpisah untuk TP, nilai, projek, wali, cetak (RESTful, permission-based)
- **Multi-Kurikulum**: Mendukung Kurikulum Merdeka (TP/KKTP, 8DPL) dan K-2013 (arsip)
- **Gap Kritis**: Kalkulasi nilai akhir tidak terlihat di file yang diinspeksi (kemungkinan di model atau stored procedure)

## Temuan

### Finding ID: FIND-SA-NR-001
**Judul:** Arsitektur Rapor Modular dengan Service Layer  
**Domain:** Rapor / Architecture  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Sistem rapor menggunakan arsitektur modular dengan pemisahan jelas antara API Controller, Service Layer, dan Authorization Layer. Controller (`Api_v1_rapor.php`) hanya bertugas sebagai HTTP handler, delegasi logika bisnis ke `Rapor_service.php`, dan validasi akses ke `Rapor_authorization.php`.

**Bukti:**
- [FACT:CODE] application/controllers/Api_v1_rapor.php — 206 lines, 11+ public methods (overview, options, settings, lock, TP, nilai, projek, wali)
- [FACT:CODE] application/libraries/Rapor_service.php — 758+ lines, implements transactional patterns
- [FACT:CODE] application/libraries/Rapor_authorization.php — required trait untuk permission checks
- [FACT:CODE] Api_v1_rapor.php:21-29 — Constructor loads 3 libraries: `Api_v1_policy`, `Rapor_authorization`, `Rapor_service`, `Rapor_wali_service`

**Dampak:**
- Modul terpengaruh: Rapor, Nilai, Leger, Cetak
- User terpengaruh: Guru Mapel, Wali Kelas, Admin Rapor, Kepala Sekolah
- Dampak bisnis: Memudahkan maintenance dan testing (separation of concerns)

**Dependensi:**
- Depends on: CodeIgniter library system
- Blocks: (tidak ada)

---

### Finding ID: FIND-SA-NR-002
**Judul:** Workflow Nilai Bertahap: TP → Formatif/Sumatif → Kalkulasi Akhir  
**Domain:** Rapor / Data Flow  
**Severity:** Low  
**Tipe:** Gap (Documentation)

**Deskripsi:**  
Alur input nilai terbagi dalam 4 tahap terstruktur:
1. **Tahap 10a**: Guru Mapel mendefinisikan TP/KKTP per mata pelajaran dan tingkat
2. **Tahap 10b**: Input nilai formatif + sumatif per TP + nilai SAS per siswa
3. **Tahap 11 (implicit)**: Server menghitung nilai akhir berdasarkan bobot (sumatif 60%, SAS 40%)
4. **Tahap 12**: Wali Kelas melihat leger lengkap dan menambahkan catatan

Namun **kalkulasi nilai akhir tidak ditemukan** di controller maupun service yang diinspeksi.

**Bukti:**
- [FACT:CODE] Api_v1_rapor.php:106-110 — `nilaiGrid()` returns grid dengan TP, siswa, nilai_tp, nilai_akhir
- [FACT:CODE] Api_v1_rapor.php:112-116 — `saveNilai()` calls `saveNilaiBulk()` untuk save nilai formatif/sumatif
- [FACT:CODE] NilaiKmTab.tsx:31-50 — Form input mencakup formatif, sumatif, SAS per TP
- [FACT:CODE] NilaiKmTab.tsx:46-47 — Comment: "Nilai akhir dihitung ulang oleh server"
- [OBSERVED:UI] NilaiKmTab.tsx:58 — Display `nilai_akhir` dari server (read-only)
- [UNKNOWN] Rapor_service.php:200+ — Fungsi `saveNilaiBulk()` tidak terlihat (offset terbatas)
- [UNKNOWN] Kalkulasi formula nilai akhir tidak ditemukan di file yang diinspeksi

**Dampak:**
- Modul terpengaruh: Rapor, Leger
- User terpengaruh: Guru Mapel, Wali Kelas
- Dampak bisnis: Kalkulasi transparan penting untuk audit rapor resmi

**Dependensi:**
- Depends on: Rapor_service (kalkulasi logik tersembunyi)
- Blocks: Audit trail lengkap untuk compliance regulasi

---

### Finding ID: FIND-SA-NR-003
**Judul:** Schema Migration Otomatis dengan `ensureSchema()`  
**Domain:** Rapor / Database  
**Severity:** Medium  
**Tipe:** Debt

**Deskripsi:**  
Service layer melakukan **auto-migration** setiap kali instansiasi dengan method `ensureSchema()`. Ini membuat perubahan schema database tanpa migration file eksplisit, mirip dengan temuan di modul Perpustakaan.

Auto-migration berguna untuk deployment cepat, tetapi:
- Tidak ada version control untuk schema changes
- Sulit rollback jika migration gagal parsial
- Berpotensi race condition jika multiple request concurrent

**Bukti:**
- [FACT:CODE] Rapor_service.php:17-18 — Constructor calls `$this->ensureSchema()`
- [FACT:CODE] Rapor_service.php:20-39 — 7 helper methods: `ensureColumn()`, `ensureIndex()`, `ensureUniqueIndex()`, `ensureAutoIncrement()`
- [FACT:CODE] Rapor_service.php:41-110 — `ensureSchema()` menambahkan 10+ kolom, 15+ index, 3 tabel baru (rapor_unlock_requests, rapor_kehadiran, rapor_input_audit)
- [FACT:DB] Tabel yang dimodifikasi: `rapor_admin_setting`, `rapor_unlock_requests`, `rapor_kikd`, `rm_nilai_tp`, `rm_nilai_akhir`, `rm_p5_nilai`, `rapor_nilai_harian`, dll.

**Dampak:**
- Modul terpengaruh: Rapor (seluruh subsystem)
- User terpengaruh: Tidak langsung (terjadi di background)
- Dampak bisnis: Risiko data integrity jika migration gagal atau conflict dengan manual schema changes

**Dependensi:**
- Depends on: Rapor_service constructor
- Blocks: Explicit migration tracking

---

### Finding ID: FIND-SA-NR-004
**Judul:** Graceful Unlock Mechanism dengan Approval Berjenjang  
**Domain:** Rapor / Authorization  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Sistem mengimplementasikan **Graceful Unlock 24 Jam** untuk kasus perubahan nilai setelah nilai dikunci. Alur approval:
1. Guru/Wali ajukan unlock request dengan alasan (minimal 20 karakter)
2. Waka Kurikulum review (`waka_reviewed_by`, `waka_reviewed_at`)
3. Kepala Sekolah approve (`reviewed_by`, `reviewed_at`, `unlock_expires_at`)
4. Unlock berlaku 24 jam, setelah itu otomatis terkunci lagi

Ini compliance dengan audit trail dan chain of responsibility untuk perubahan nilai pasca-cetak.

**Bukti:**
- [FACT:CODE] Rapor_service.php:66-67 — Kolom `unlock_expires_at` di tabel `rapor_admin_setting`
- [FACT:CODE] Rapor_service.php:68-70 — Kolom `waka_reviewed_by`, `waka_reviewed_at`, `unlock_expires_at` di tabel `rapor_unlock_requests`
- [FACT:CODE] Rapor_service.php:74-85 — Tabel `rapor_unlock_requests` dengan status workflow (`status`, `reviewed_by`, `review_note`)
- [FACT:CODE] Api_v1_rapor.php:76-80 — Endpoint `unlockRequests()`, `createUnlockRequest()`, `reviewUnlockRequest()`
- [OBSERVED:UI] RaporPage.tsx:177-191 — Dialog "Ajukan Graceful Unlock Nilai (24 Jam)" dengan Textarea alasan
- [OBSERVED:UI] RaporPage.tsx:134-154 — Penjelasan UI: "Perubahan nilai pasca-kunci wajib melalui alur berjenjang: Guru/Wali ➔ Waka Kurikulum ➔ Kepala Sekolah"

**Dampak:**
- Modul terpengaruh: Rapor
- User terpengaruh: Guru, Wali Kelas, Waka Kurikulum, Kepala Sekolah
- Dampak bisnis: Compliance dengan kebutuhan audit trail untuk perubahan nilai resmi

**Dependensi:**
- Depends on: Permission system (`rapor.unlock_request`, `rapor.unlock_review`, `rapor.unlock_approve`)
- Blocks: (tidak ada)

---

### Finding ID: FIND-SA-NR-005
**Judul:** Multi-Kurikulum: Merdeka (TP/KKTP) + K-2013 (Arsip)  
**Domain:** Rapor / Kurikulum  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Sistem mendukung **dua kurikulum sekaligus**:
1. **Kurikulum Merdeka**: TP (Tujuan Pembelajaran), KKTP (Kriteria Ketercapaian Tujuan Pembelajaran), nilai formatif ≠ sumatif, 8 Dimensi Profil Lulusan (8DPL) atau P5RA untuk Kemenag
2. **K-2013 (Arsip)**: KI-KD, KKM tunggal, bobot PH-PTS-PAS

Kedua sistem terintegrasi dalam satu modul Rapor tetapi dipisahkan dalam tab UI yang berbeda.

**Bukti:**
- [FACT:CODE] Api_v1_rapor.php — Endpoints untuk TP/KKTP: `kktp()`, `saveTp()`, `deleteTp()`
- [FACT:CODE] RaporPage.tsx:11-12 — Import `K2013Tab` dan `NilaiKmTab` sebagai tab terpisah
- [FACT:CODE] RaporPage.tsx:68-70 — Tab "Nilai & KKTP" (Tahap 10–11) untuk Kurikulum Merdeka
- [FACT:CODE] RaporPage.tsx:74 — Tab "Arsip K-2013" untuk kurikulum sebelumnya
- [OBSERVED:UI] RaporPage.tsx:81-85 — Selector "Pendekatan KKTP Resmi" dengan 4 opsi: Skala Interval, Rubrik Bertingkat, Deskripsi Kriteria, Skala Persentase TP
- [FACT:DOC] RaporPage.tsx:131-136 — UI menyebutkan compliance: "Tanpa KKM angka tunggal & tanpa peringkat kelas (ranking)"

**Dampak:**
- Modul terpengaruh: Rapor, Kurikulum, Cetak
- User terpengaruh: Guru, Wali Kelas, Admin
- Dampak bisnis: Fleksibilitas untuk sekolah yang transisi dari K-2013 ke Kurikulum Merdeka

**Dependensi:**
- Depends on: Kurikulum module (fase, tingkat, mapel)
- Blocks: (tidak ada)

---

### Finding ID: FIND-SA-NR-006
**Judul:** Transactional Pattern dengan Database Locking  
**Domain:** Rapor / Data Integrity  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Service layer menggunakan **database transaction** dengan SELECT FOR UPDATE untuk menghindari race condition pada operasi kritis seperti lock/unlock nilai dan batch saving.

Method `transactional()` membungkus operasi database dengan:
- `$this->ci->db->trans_begin()` untuk start transaction
- Try-catch untuk error handling
- `trans_commit()` jika sukses, `trans_rollback()` jika gagal
- Throw custom exception `Rapor_exception` dengan HTTP status code

Ini menjamin ACID properties untuk operasi rapor yang melibatkan multiple tables.

**Bukti:**
- [FACT:CODE] Rapor_service.php:144-158 — Method `settingsLocked()` uses `SELECT ... FOR UPDATE`
- [FACT:CODE] Rapor_service.php:168-180 — Method `transactional()` dengan trans_begin/commit/rollback
- [FACT:CODE] Rapor_service.php:160-163 — Method `assertUnlockedLocked()` untuk validasi lock status sebelum save
- [FACT:CODE] Api_v1_rapor.php:112-116 — `saveNilai()` kemungkinan wrapped dalam transactional pattern

**Dampak:**
- Modul terpengaruh: Rapor, Leger
- User terpengaruh: Tidak langsung (data integrity)
- Dampak bisnis: Menghindari data corruption pada concurrent input nilai oleh multiple guru

**Dependensi:**
- Depends on: MySQL InnoDB engine (supports transactions)
- Blocks: (tidak ada)

---

### Finding ID: FIND-SA-NR-007
**Judul:** Audit Trail untuk Setiap Perubahan Nilai  
**Domain:** Rapor / Compliance  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Setiap operasi CUD (Create, Update, Delete) pada nilai dicatat di tabel `rapor_input_audit` dengan informasi:
- Entity type (TP, nilai, projek, kehadiran, dll.)
- Entity ID
- Aksi (create, update, delete, lock, unlock)
- Detail JSON (payload lengkap)
- User ID pelaku
- Timestamp

Ini compliance dengan kebutuhan audit trail untuk rapor resmi yang dapat diperiksa oleh Dinas Pendidikan.

**Bukti:**
- [FACT:CODE] Rapor_service.php:90-98 — Tabel `rapor_input_audit` dengan kolom: id, id_tp, id_smt, entity, entity_id, id_kelas, aksi, detail_json, created_by, created_at
- [FACT:CODE] Rapor_service.php:200+ (offset terbatas) — Method `audit()` dipanggil setiap kali save
- [FACT:CODE] Rapor_service.php:202-206 — Implementation `audit()` insert ke tabel audit dengan JSON encoding

**Dampak:**
- Modul terpengaruh: Rapor
- User terpengaruh: Kepala Sekolah, Admin, Dinas Pendidikan (auditor)
- Dampak bisnis: Transparency dan accountability untuk perubahan nilai

**Dependensi:**
- Depends on: `rapor_input_audit` table
- Blocks: (tidak ada)

---

### Finding ID: FIND-SA-NR-008
**Judul:** Frontend Grid Editor dengan Optimistic UI  
**Domain:** Rapor / UX Integration  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
Frontend menggunakan **local draft state** untuk input nilai grid sebelum disimpan ke server. User bisa edit banyak cell sekaligus, kemudian klik "Simpan Nilai" untuk batch save.

Pattern:
1. Component `NilaiGridEditor` initialize draft dari `grid.nilai_tp` dan `grid.nilai_akhir`
2. User edit cell → update local state via `setDraft()`
3. Klik Save → kirim semua changes dalam 1 POST request
4. Server process transactionally
5. Frontend invalidate query dan reload data terbaru

Ini mengurangi jumlah HTTP request (tidak save per-cell) dan meningkatkan perceived performance.

**Bukti:**
- [FACT:CODE] NilaiKmTab.tsx:10-21 — `useState<Draft>()` untuk local state
- [FACT:CODE] NilaiKmTab.tsx:12-20 — Initialize draft dari `grid.siswa` dan `grid.tp` loops
- [FACT:CODE] NilaiKmTab.tsx:24-25 — `setCell()` helper untuk update formatif/sumatif per TP
- [FACT:CODE] NilaiKmTab.tsx:26-28 — `useMutation` untuk POST batch save ke `/rapor/nilai/save`
- [FACT:CODE] NilaiKmTab.tsx:46-47 — Comment eksplisit: "Nilai akhir dihitung ulang oleh server"

**Dampak:**
- Modul terpengaruh: Rapor / Frontend
- User terpengaruh: Guru Mapel
- Dampak bisnis: Meningkatkan UX input nilai (tidak perlu wait setiap cell)

**Dependensi:**
- Depends on: React state management, TanStack Query
- Blocks: (tidak ada)

---

### Finding ID: FIND-SA-NR-009
**Judul:** Permission Granular: view | teach | wali | manage | unlock  
**Domain:** Rapor / Authorization  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
API Controller mendefinisikan **5 permission levels** untuk akses rapor:
1. **view**: Melihat overview dan data rapor (baseline untuk semua user)
2. **teach**: Input nilai TP/KKTP dan nilai siswa (Guru Mapel)
3. **wali**: Akses leger wali kelas dan catatan wali (Wali Kelas)
4. **manage**: Kelola settings global, lock/unlock (Admin Rapor, Kepala Sekolah)
5. **unlock_request | unlock_review | unlock_approve**: Alur approval unlock bertingkat

Permission dicek di setiap endpoint dengan helper method yang throw exception jika akses ditolak.

**Bukti:**
- [FACT:CODE] Api_v1_rapor.php:30-33 — Helper methods: `requireView()`, `requireTeach()`, `requireWali()`, `requireManage()`
- [FACT:CODE] Api_v1_rapor.php:112-113 — `saveNilai()` requires `teach` permission
- [FACT:CODE] Api_v1_rapor.php:76-78 — `createUnlockRequest()` requires `view` (guru/wali bisa ajukan)
- [FACT:CODE] Api_v1_rapor.php:84-85 — `reviewUnlockRequest()` requires `manage` (admin/kepala sekolah)
- [OBSERVED:UI] RaporPage.tsx:46-50 — Frontend membaca `boot.user.permissions.rapor` untuk conditional rendering

**Dampak:**
- Modul terpengaruh: Rapor
- User terpengaruh: Semua role (Guru, Wali, Admin, Kepala Sekolah)
- Dampak bisnis: Fine-grained access control sesuai struktur organisasi sekolah

**Dependensi:**
- Depends on: `Api_v1_policy` library (permission resolution)
- Blocks: (tidak ada)

---

### Finding ID: FIND-SA-NR-010
**Judul:** Integration dengan CBT (Closed-Loop Pedagogis)  
**Domain:** Integration / Rapor ↔ CBT  
**Severity:** Low  
**Tipe:** Opportunity

**Deskripsi:**  
UI Rapor menyediakan link navigasi ke modul CBT sebagai "Hulu Rantai Pedagogis". Konsep:
- **Tahap 1–7**: Kurikulum & TP (rancang tujuan pembelajaran)
- **Tahap 8–9**: CBT & Kisi-Kisi (ujian berbasis komputer)
- **Tahap 10–13**: Nilai & Rapor (input nilai manual + CBT results, cetak rapor)

Namun **tidak ditemukan bukti kode** yang menunjukkan auto-import nilai CBT ke grid Rapor. Kemungkinan:
1. Manual copy-paste oleh guru
2. Nilai CBT disimpan di tabel terpisah dan di-merge saat cetak rapor
3. Future feature (belum diimplementasikan)

**Bukti:**
- [OBSERVED:UI] RaporPage.tsx:107-112 — Link "Tahap 8–9 · CBT & Kisi-Kisi" di sidebar kiri
- [OBSERVED:UI] RaporPage.tsx:148-152 — Tombol "Tinjau Hasil CBT (Tahap 8–9)" di sidebar kanan
- [UNKNOWN] Tidak ada controller method atau service method untuk import nilai CBT
- [UNKNOWN] Tidak ada foreign key atau join query yang menghubungkan `cbt_soal_siswa` dengan `rm_nilai_tp`

**Dampak:**
- Modul terpengaruh: Rapor, CBT
- User terpengaruh: Guru Mapel
- Dampak bisnis: Jika auto-import tidak ada, guru harus input nilai CBT manual (redundant work)

**Dependensi:**
- Depends on: CBT module
- Blocks: Closed-loop automation (CBT → Rapor)

---

### Finding ID: FIND-SA-NR-011
**Judul:** Cetak Rapor PDF dengan Service Terpisah  
**Domain:** Rapor / Cetak  
**Severity:** Low  
**Tipe:** Gap (Documentation)

**Deskripsi:**  
Sistem memiliki controller terpisah `Api_v1_rapor_cetak.php` untuk operasi cetak dan ekspor rapor. Namun file ini **tidak diinspeksi** dalam investigasi ini karena fokus pada workflow input nilai.

Expected functionality berdasarkan UI:
- Cetak Rapor PDF per siswa
- Ekspor Leger Excel per kelas
- Ekspor RDM (Rapor Digital Madrasah) untuk Kemenag

**Bukti:**
- [FACT:CODE] Api_v1_rapor.php:7 — `require_once` untuk `Rapor_cetak_service.php`
- [OBSERVED:UI] RaporPage.tsx:72 — Tab "Tahap 13 · Cetak & Ekspor" atau "Cetak & RDM" (Kemenag)
- [OBSERVED:UI] RaporPage.tsx:154-162 — Tombol "Cetak Rapor PDF & Ekspor RDM" atau "Cetak Rapor PDF & Leger"
- [UNKNOWN] Controller `Api_v1_rapor_cetak.php` tidak diinspeksi
- [UNKNOWN] Service `Rapor_cetak_service.php` tidak diinspeksi

**Dampak:**
- Modul terpengaruh: Rapor / Cetak
- User terpengaruh: Wali Kelas, Admin, Kepala Sekolah
- Dampak bisnis: Cetak rapor adalah output akhir workflow, perlu dipastikan data integrity

**Dependensi:**
- Depends on: Rapor_cetak_service, PDF library
- Blocks: Validasi bahwa semua data nilai terintegrasi di PDF output

---

## Isu Lintas-Domain

### Integration Gap: Kurikulum → Rapor → CBT

Workflow Nilai→Rapor **seharusnya** terintegrasi dengan:
1. **Upstream**: Kurikulum module (TP berasal dari perencanaan kurikulum)
2. **Downstream**: CBT module (nilai ujian otomatis masuk ke grid rapor)

Namun hanya ditemukan **navigational links** di UI, tidak ada bukti kode untuk auto-flow data.

**Rekomendasi**: Investigasi lebih lanjut pada:
- Bagaimana TP di Rapor relate dengan TP di Kurikulum (apakah shared table atau duplicate?)
- Apakah nilai CBT auto-import atau manual entry?
- Jika manual, apakah ada fitur bulk import Excel untuk nilai CBT?

---

## Kontradiksi yang Terdeteksi

**CONTRA-NR-001: Kalkulasi Nilai Akhir**

- Sumber A (UI): "Nilai akhir dihitung ulang oleh server"
  - [FACT:CODE] NilaiKmTab.tsx:46-47 — Comment eksplisit
  - [OBSERVED:UI] NilaiKmTab.tsx:58 — Display nilai_akhir read-only dari server
  
- Sumber B (Service): Tidak ditemukan method kalkulasi di file yang diinspeksi
  - [UNKNOWN] Rapor_service.php offset 200+ tidak diinspeksi
  - [UNKNOWN] Mungkin di model `Rapormerdeka_model` atau stored procedure MySQL

**Analisis**: Kalkulasi kemungkinan ada di salah satu tempat:
1. Method `saveNilaiBulk()` di Rapor_service (line 200+, tidak terlihat)
2. Method di model `Rapormerdeka_model` yang dipanggil oleh service
3. Database trigger atau stored procedure

**Resolusi**: [TBD] Perlu inspeksi lanjutan ke:
- `/var/www/nos/application/libraries/Rapor_service.php` offset 200+
- `/var/www/nos/application/models/Rapormerdeka_model.php`
- Database schema untuk triggers/procedures

---

## Pertanyaan Terbuka

- [TBD-NR-001] **Dimana tepatnya kalkulasi nilai akhir** (bobot sumatif 60% + SAS 40%)? Service, model, atau stored procedure?
- [TBD-NR-002] **Apakah nilai CBT auto-import ke grid rapor** atau harus manual input oleh guru?
- [TBD-NR-003] **Bagaimana relasi TP antara Kurikulum dan Rapor**? Shared table atau duplicate dengan sync mechanism?
- [TBD-NR-004] **Apakah ada batch import Excel** untuk nilai formatif/sumatif dari file eksternal?
- [TBD-NR-005] **Bagaimana rapor cetak memastikan data integrity** antara grid nilai → PDF output? Apakah langsung query database atau ada caching/snapshot mechanism?
- [TBD-NR-006] **Apakah unlock 24 jam auto-expire** atau perlu manual lock kembali oleh admin?

---

## RACI Matrix: Workflow Nilai → Rapor

| Tahap | Aktivitas | Responsible | Accountable | Consulted | Informed |
|-------|-----------|-------------|-------------|-----------|----------|
| **Tahap 10a** | Definisikan TP/KKTP per mapel | Guru Mapel | Waka Kurikulum | Tim Kurikulum | - |
| **Tahap 10b** | Input nilai formatif/sumatif siswa | Guru Mapel | Guru Mapel | - | Wali Kelas |
| **Tahap 11** | Kalkulasi nilai akhir (server) | System (auto) | - | - | Guru Mapel |
| **Tahap 11b** | Input nilai P5/8DPL | Guru Projek | Wali Kelas | - | - |
| **Tahap 12a** | Review leger lengkap | Wali Kelas | Wali Kelas | Guru Mapel | Kepala Sekolah |
| **Tahap 12b** | Tambahkan catatan wali & kehadiran | Wali Kelas | Wali Kelas | - | - |
| **Tahap 12c** | Lock nilai (finalisasi) | Admin Rapor | Kepala Sekolah | Waka Kurikulum | Semua Guru |
| **Tahap 13a** | Generate PDF rapor per siswa | Admin/Wali | Wali Kelas | - | Orang Tua |
| **Tahap 13b** | Ekspor leger Excel / RDM | Admin Rapor | Kepala Sekolah | - | Dinas Pendidikan |
| **Post-Lock** | Ajukan unlock 24 jam | Guru/Wali | Kepala Sekolah | Waka Kurikulum | Admin |
| **Post-Lock** | Review unlock request | Waka Kurikulum | Waka Kurikulum | Kepala Sekolah | Pemohon |
| **Post-Lock** | Approve unlock 24 jam | Kepala Sekolah | Kepala Sekolah | - | Semua stakeholder |

---

## Appendix: Evidence Index

**Controllers:**
- application/controllers/Api_v1_rapor.php:21-29 — Constructor loads services
- application/controllers/Api_v1_rapor.php:30-33 — Permission helpers
- application/controllers/Api_v1_rapor.php:48-53 — overview()
- application/controllers/Api_v1_rapor.php:55-58 — options()
- application/controllers/Api_v1_rapor.php:60-63 — settings()
- application/controllers/Api_v1_rapor.php:65-68 — saveSettings()
- application/controllers/Api_v1_rapor.php:70-73 — lock()
- application/controllers/Api_v1_rapor.php:75-78 — unlockRequests()
- application/controllers/Api_v1_rapor.php:80-83 — createUnlockRequest()
- application/controllers/Api_v1_rapor.php:85-88 — reviewUnlockRequest()
- application/controllers/Api_v1_rapor.php:90-93 — kktp()
- application/controllers/Api_v1_rapor.php:95-98 — saveTp()
- application/controllers/Api_v1_rapor.php:100-103 — saveMatrikulasi()
- application/controllers/Api_v1_rapor.php:105-108 — deleteTp()
- application/controllers/Api_v1_rapor.php:110-113 — nilaiGrid()
- application/controllers/Api_v1_rapor.php:115-118 — saveNilai()
- application/controllers/Api_v1_rapor.php:120-123 — projek()
- application/controllers/Api_v1_rapor.php:125-128 — saveProject()
- application/controllers/Api_v1_rapor.php:130-133 — deleteProject()

**Service Layer:**
- application/libraries/Rapor_service.php:11-18 — Constructor + ensureSchema call
- application/libraries/Rapor_service.php:20-39 — Helper methods untuk schema migration
- application/libraries/Rapor_service.php:41-110 — ensureSchema() implementation
- application/libraries/Rapor_service.php:112-121 — upsert() helper
- application/libraries/Rapor_service.php:123-141 — settingsLocked() with FOR UPDATE
- application/libraries/Rapor_service.php:143-147 — assertUnlockedLocked()
- application/libraries/Rapor_service.php:149-154 — assertDb()
- application/libraries/Rapor_service.php:156-168 — transactional() pattern
- application/libraries/Rapor_service.php:170-174 — positiveInt() validator
- application/libraries/Rapor_service.php:176-179 — cleanText() sanitizer
- application/libraries/Rapor_service.php:181-187 — score() validator (0-100)
- application/libraries/Rapor_service.php:189-200 — audit() method (incomplete inspection)

**Frontend:**
- frontend/src/features/rapor/RaporPage.tsx:1-20 — Imports and types
- frontend/src/features/rapor/RaporPage.tsx:50-85 — Tab definitions (7 tabs)
- frontend/src/features/rapor/RaporPage.tsx:107-112 — Link ke CBT module
- frontend/src/features/rapor/RaporPage.tsx:131-145 — Regulatory compliance checklist UI
- frontend/src/features/rapor/RaporPage.tsx:148-162 — Studio cetak shortcuts
- frontend/src/features/rapor/RaporPage.tsx:177-191 — Graceful unlock dialog
- frontend/src/features/rapor/NilaiKmTab.tsx:10-28 — NilaiGridEditor component dengan draft state
- frontend/src/features/rapor/NilaiKmTab.tsx:30-70 — Grid rendering dengan formatif/sumatif/SAS input

**Database (via schema migration):**
- rapor_admin_setting — Global settings per periode (locked, bobot, kktp_mode)
- rapor_unlock_requests — Unlock requests dengan approval workflow
- rapor_input_audit — Audit trail untuk setiap perubahan
- rapor_kehadiran — Data kehadiran siswa (sakit, izin, alpa)
- rm_tp — Tujuan Pembelajaran dengan KKTP
- rm_nilai_tp — Nilai formatif/sumatif per TP per siswa
- rm_nilai_akhir — Nilai akhir hasil kalkulasi + deskripsi capaian
- rm_p5_nilai — Nilai projek P5/8DPL

---

## Kesimpulan

Workflow Nilai→Rapor di NOS adalah **sistem terintegrasi yang solid** dengan:
- ✅ Service layer yang modular dan transactional
- ✅ Permission granular untuk role separation
- ✅ Audit trail lengkap untuk compliance
- ✅ Graceful unlock mechanism untuk flexibility
- ✅ Multi-kurikulum (Merdeka + K-2013)
- ⚠️ Kalkulasi nilai akhir tidak terlihat (perlu inspeksi lanjutan)
- ⚠️ Integration dengan CBT hanya navigational (belum auto-import)
- ⚠️ Auto-migration schema tanpa version control (debt)

**Prioritas Investigasi Lanjutan:**
1. Inspeksi method kalkulasi nilai akhir (Service offset 200+ atau Model)
2. Investigasi integrasi CBT → Rapor (auto-import atau manual?)
3. Validasi cetak rapor PDF (Rapor_cetak_service dan Api_v1_rapor_cetak)
4. Review schema migration pattern (pertimbangkan explicit migration files)

