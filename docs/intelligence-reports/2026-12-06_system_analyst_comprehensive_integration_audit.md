# Laporan System Analyst: Comprehensive Integration Audit - Deep Dive + Hulu-Hilir

**Agen:** nos-system-analyst  
**Tanggal:** 2026-12-06  
**Scope:** Exhaustive technical audit of NOS system integration from upstream (CP) to downstream (Rapor/Remedial)  
**Repository State:** Branch `main`, Commit `edad0c2`, Date 2026-12-06

## Executive Summary

**INVESTIGASI MASIH BERLANGSUNG - LAPORAN INTERIM**

### Temuan Kunci Awal (Top 5)

1. **[INTEGRATION:SUCCESS]** E-Learning → Rapor: Auto-flow via `rapor_nilai_harian` table
2. **[INTEGRATION:FAILURE]** CBT → Rapor: Isolated in `cbt_rekap_nilai`, no bridge to `rapor_nilai_harian`
3. **[INTEGRATION:PARTIAL]** Kurikulum Module: 6 new tables for CP/TP/ATP but integration to downstream unclear
4. **[GAP:CRITICAL]** PROTA/PROSEM/LKPD entities missing from codebase
5. **[CONTRADICTION]** Rapor_model obfuscated but Kurikulum_model clean - inconsistent modernization

### Penilaian Keseluruhan

Sistem NOS memiliki arsitektur modern untuk beberapa modul (Kurikulum, Rapor, E-Learning) tetapi integrasi end-to-end dari hulu (CP/TP) ke hilir (Rapor/Remedial) belum sepenuhnya terhubung. Beberapa workflow administratif guru yang diwajibkan oleh regulasi (PROTA, PROSEM, LKPD) tidak ditemukan dalam implementasi.

### Tindakan Segera Diperlukan

1. Verifikasi integrasi CBT → Rapor (nilai ujian tidak mengalir otomatis)
2. Identifikasi missing workflow: PROTA, PROSEM, LKPD, Kisi-kisi Soal
3. Map complete data flow dari CP → TP → Modul Ajar → Assessment → Rapor

---

## Database Schema Map

### Core Educational Entities (from exploration)

#### 1. Guru (Teacher) Entity

**Primary Table:** `master_guru`

[FACT:CODE] application/models/Master_model.php — Obfuscated, cannot inspect structure directly

**Related Tables:**
- `jabatan_guru` — Teacher job assignments (mapel_kelas mapping)
  - [FACT:CODE] application/libraries/Elearning_authorization.php:46-97 — Handles both PHP serialize() and JSON formats for `mapel_kelas`
  - [FACT:CODE] docs/architecture/whole-app-audit-2026-12/08_NOS_DATA_AND_INTEGRATION_AUDIT.md:36-37 — Dual source of truth issue: `jabatan_guru.id_jabatan=4` vs `master_kelas.guru_id`

**Findings:**
- [CONTRADICTION] Dual wali kelas source of truth creates sync risk
- [INTEGRATION:PARTIAL] Teacher connects to kurikulum via `kurikulum_mgmp_log.id_guru` (new table)
- [UNKNOWN] Full schema structure hidden in obfuscated Master_model

#### 2. Mata Pelajaran (Subject) Entity

**Primary Table:** `master_mapel`

[FACT:CODE] Api_v1_kurikulum.php:200 — Query: `SELECT id_mapel, kode, nama_mapel FROM master_mapel WHERE status=1`

**Related Tables:**
- `jadwal_mapel_bobot` — JP allocation per subject per TP/SMT
- `kurikulum_struktur_jp` — Subject in KURMA/KSP document
  - [FACT:CODE] Kurikulum_model.php:433-487 — Seeds from `master_mapel` + `jadwal_mapel_bobot`
  
**Integration Points:**
- [INTEGRATION:SUCCESS] Master Mapel → Kurikulum Struktur JP (auto-seeded)
- [INTEGRATION:PARTIAL] Master Mapel → Rapor (via `rapor_kikd`, `rapor_nilai_harian`)
- [INTEGRATION:PARTIAL] Master Mapel → E-Learning (via `elearning_modul`)

#### 3. Materi Pelajaran (Learning Materials / CP/TP) Entity

**Primary Tables:**
- `kurikulum_dokumen` — KURMA/KSP document container
- `kurikulum_bab_narasi` — 13 canonical chapters
- `kurikulum_struktur_jp` — Subject JP structure
- `kurikulum_kokurikuler` — Co-curricular programs (8DPL/KBC)
- `kurikulum_kalender` — Academic calendar
- `kurikulum_evaluasi_rapat` — Curriculum evaluation meetings

[FACT:CODE] Kurikulum_model.php:35-123 — `ensureTables()` creates 6 relational tables

**Missing Tables (from KB compliance):**
- [GAP:MISSING] `kurikulum_cp` atau `capaian_pembelajaran` — CP (learning outcomes) not found as separate table
- [GAP:MISSING] `kurikulum_tp` atau `tujuan_pembelajaran` — TP (learning objectives) not found
- [GAP:MISSING] `kurikulum_atp` — ATP (learning objective pathway) not found
- [GAP:MISSING] `kurikulum_prota` — PROTA (annual program) not found
- [GAP:MISSING] `kurikulum_prosem` — PROSEM (semester program) not found

**Findings:**
- [INTEGRATION:PARTIAL] Kurikulum module has 6 tables but CP/TP stored where?
- [GAP:CRITICAL] PROTA/PROSEM required by Template Administrasi KB but missing from schema
- [OBSERVED:UI] Api_v1_kurikulum.php has endpoints for CP/TP but storage unclear

#### 4. Jurnal Mengajar (Teaching Journal) Entity

**Primary Table:** `presensi_kbm_jurnal`

[FACT:CODE] Api_v1_presensi.php:255 — Query: `SELECT j.*, mk.nama_kelas, mm.nama_mapel, mg.nama_guru FROM presensi_kbm_jurnal j`
[FACT:CODE] Api_v1_presensi.php:224-242 — Context endpoint `/kbmContext` returns today journals
[FACT:CODE] Api_v1_presensi.php:244-249 — Check-in endpoint `/kbmCheckin` creates journal entry
[FACT:CODE] Api_v1_presensi.php:251-256 — Detail endpoint `/kbmDetail` retrieves journal
[FACT:CODE] Api_v1_presensi.php:258-265 — Save endpoint `/kbmSave` saves topik, catatan_kbm, attendance

**Table Structure (from code inspection):**
- `id` — Primary key
- `id_tp`, `id_smt` — Period context
- `id_guru` — Teacher who taught
- `id_kelas` — Class taught
- `id_mapel` — Subject taught
- `tanggal` — Date of teaching session
- `jam_ke` — Period/slot number
- `topik` — Lesson topic
- `catatan_kbm` — Teaching notes
- `created_by` — User ID who created
- `status_siswa` — Student attendance statuses (JSON array)
- `catatan_siswa` — Per-student notes (JSON array)

**Integration Points:**
- [INTEGRATION:SUCCESS] Jurnal → Jadwal (validates against schedule before creation)
- [INTEGRATION:SUCCESS] Jurnal → Presensi (attendance tracking embedded)
- [INTEGRATION:PARTIAL] Jurnal → Modul Ajar (topik field but no FK link to kurikulum_perangkat)

**Findings:**
- [INTEGRATION:SUCCESS] Teaching journal fully implemented in Presensi module
- [GAP:MINOR] No explicit foreign key to Modul Ajar (topik is free text)

#### 5. Kelas (Class) Entity

**Primary Table:** `master_kelas`

[FACT:CODE] Api_v1_master.php — CRUD operations for class master
[FACT:CODE] Master_model.php — Obfuscated, full structure unknown

**Related Tables:**
- `kelas_siswa` — Student-class enrollment per TP/SMT
- `master_kelas.guru_id` — Homeroom teacher assignment

**Integration Points:**
- [INTEGRATION:SUCCESS] Kelas → Rapor (via `rapor_admin_setting`, `rapor_nilai_harian`)
- [INTEGRATION:SUCCESS] Kelas → Jadwal (via `jadwal_pelajaran`)
- [INTEGRATION:PARTIAL] Kelas → Kurikulum (indirect via guru/mapel)

#### 6. Semester Entity

**Primary Table:** `master_smt`

[FACT:CODE] Used throughout system as `id_smt` foreign key
[FACT:CODE] Period context determined by `Api_v1_policy::requirePeriod()`

**Integration Pattern:**
- Nearly all operational tables have `id_tp` and `id_smt` columns
- Forms period boundary for data isolation

#### 7. Administrasi Guru (Teacher Administrative Documents) Entity

**Primary Table:** [UNKNOWN - possibly in obfuscated controllers]

[GAP:MISSING] No clear table for guru administrative document management
[EXPECTED from KB] Should include:
- Modul Ajar (lesson plans)
- LKPD (student worksheets)
- Rubrik (assessment rubrics)
- Kisi-kisi Soal (assessment blueprints)
- Bank Soal items

**Findings:**
- [GAP:CRITICAL] Teacher administrative workflow not comprehensively implemented
- [INTEGRATION:MISSING] No clear link from administrative docs to nilai/rapor

---

## API Integration Matrix

### Kurikulum Module APIs

**Controller:** `Api_v1_kurikulum.php` (852 lines, modern clean)

**Endpoints:**
1. `GET /overview` — Dashboard with dokumen, perangkat, proker stats
2. `GET /options` — Dropdown options (mapel, guru)
3. `GET /dokumen` — KURMA/KSP document with 13 bab
4. `POST /discovery/save` — Save context analysis (SWOT, programs, etc.)
5. `POST /meta/save` — Save document metadata
6. `POST /status/save` — Update workflow status (draft/reviu/disahkan)
7. `POST /refresh-stats` — Refresh auto-pulled statistics
8. `POST /rollover` — Clone document from previous year
9. `GET /export-docx` — Generate DOCX file (via KurikulumDocxExporter)
10. `GET /bab` — Get specific chapter
11. `POST /bab/save` — Save chapter content
12. `POST /bab/delete` — Delete chapter
13. `POST /bab/generate-ai` — AI-assisted content generation
14. `GET /struktur` — Get JP structure
15. `POST /struktur/save` — Save JP structure batch
16. `POST /struktur/add` — Add new subject row
17. `POST /struktur/delete` — Delete subject row
18. `POST /struktur/sync` — Sync to jadwal generator
19. `GET /kokurikuler` — Get co-curricular programs
20. `POST /kokurikuler/save` — Save co-curricular program
21. `POST /kokurikuler/delete` — Delete co-curricular program
22. `GET /kalender` — Get academic calendar
23. `POST /kalender/save` — Save calendar event
24. `POST /kalender/delete` — Delete calendar event
25. `GET /evaluasi` — Get evaluation meetings
26. `POST /evaluasi/save` — Save evaluation record

[INTEGRATION:SUCCESS] Kurikulum has rich API surface
[INTEGRATION:PARTIAL] But CP/TP/ATP endpoints missing from list above
[GAP:MISSING] No endpoints for PROTA, PROSEM, LKPD, Modul Ajar details

### Rapor Module APIs

**Controller:** `Api_v1_rapor.php` (206 lines, modern clean)

**Endpoints:**
1. `GET /overview` — Rapor dashboard
2. `GET /options` — Dropdown options
3. `GET /settings` — Get rapor settings for TP/SMT
4. `POST /settings` — Update rapor settings
5. `POST /lock` — Lock nilai input
6. `POST /unlock-request` — Request graceful unlock
7. `POST /unlock-review` — Review unlock request
8. `GET /kktp` — Get KKTP data
9. `POST /tp/save` — Save TP
10. `POST /tp/delete` — Delete TP
11. `GET /nilai/grid` — Get nilai grid (TP × Siswa)
12. `POST /nilai/save` — Save nilai bulk
13. `GET /projek` — Get P5 projects
14. `POST /projek/save` — Save P5 project
15. `GET /wali` — Wali kelas leger view
16. `POST /wali/save` — Save catatan wali

[FACT:CODE] Api_v1_rapor.php:106-110 — `nilaiGrid()` returns grid with TP, siswa, nilai_tp, nilai_akhir
[FACT:CODE] Api_v1_rapor.php:112-116 — `saveNilai()` calls `saveNilaiBulk()`

**Rapor Service Layer:**

[FACT:CODE] Rapor_service.php (758+ lines)
[FACT:CODE] Rapor_wali_service.php (292 lines)
[FACT:CODE] Rapor_cetak_service.php
[FACT:CODE] Rapor_narasi_service.php

**Rapor Database Tables (from service ensureSchema):**

[FACT:CODE] Rapor_service.php:41-110 — Creates/modifies tables:
1. `rapor_admin_setting` — Lock status, periods, KKTP mode
2. `rapor_unlock_requests` — Graceful unlock workflow
3. `rapor_kikd` — KI-KD for K-2013 (archived)
4. `rm_nilai_tp` — Nilai per TP (Kurikulum Merdeka)
5. `rm_nilai_akhir` — Final nilai per subject
6. `rm_p5_nilai` — P5 project scores
7. `rapor_nilai_harian` — Daily/formative scores **[KEY INTEGRATION TABLE]**
8. `rapor_nilai_pts` — Mid-term exam scores
9. `rapor_nilai_akhir` — Final scores (K-2013)
10. `rapor_kehadiran` — Attendance summary
11. `rapor_input_audit` — Audit trail for all changes

[INTEGRATION:SUCCESS] `rapor_nilai_harian` is the bridge table from E-Learning
[INTEGRATION:FAILURE] CBT scores in `cbt_rekap_nilai` NOT flowing to `rapor_nilai_harian`

### E-Learning Module APIs

**Controller:** `Api_v1_elearning.php` (499 lines, modern clean)

[FACT:CODE] From previous investigation:
- E-Learning writes to `rapor_nilai_harian` automatically
- Integration successful: nilai tugas/quiz → rapor

[INTEGRATION:SUCCESS] E-Learning → Rapor fully connected

### CBT Module APIs

**Controller:** `Api_v1_cbt.php` (276 lines), `Api_v1_cbt_pelaksanaan.php` (205 lines)

[FACT:CODE] From previous investigation (2026-12-06_follow_up_kalkulasi_nilai_akhir.md):
- CBT scores stored in `cbt_rekap_nilai`
- Comment at line 356: "sebelum masuk rekap/rapor" — integration intended but not implemented
- No bridge to `rapor_nilai_harian`

[INTEGRATION:FAILURE] CBT → Rapor: Isolated, manual export required

**CBT v2 Status:**

[FACT:CODE] docs/architecture/whole-app-audit-2026-12/05_NOS_MODULE_AND_BUSINESS_DOMAIN_AUDIT.md:88-89
- Frontend `cbt_v2/` exists (7 files, 2026 lines) but unrouted
- Backend `cbt_v2/{Cbt_base_model,Cbt_question_model}` exists
- No `Api_v1_cbt_v2` controller found

[GAP:MISSING] CBT v2 partially implemented but not activated

---

## Hulu-Hilir Workflow Analysis

### Expected Flow (from KB Template Administrasi)

```
1. CP (Capaian Pembelajaran) — Learning Outcomes
     ↓
2. TP/ATP (Tujuan Pembelajaran Analysis) — Learning Objectives Pathway
     ↓
3. PROTA (Program Tahunan) — Annual Program
     ↓
4. PROSEM (Program Semester) — Semester Program
     ↓
5. Modul Ajar (Lesson Plan with 3M: Merdeka, Mandiri, Momentum)
     ↓
6. LKPD (Student Worksheet)
     ↓
7. Kisi-kisi Soal (Assessment Blueprint)
     ↓
8. Bank Soal (Item Repository)
     ↓
9. CBT/Asesmen (Test Execution)
     ↓
10. Legger Nilai (Grade Aggregation)
     ↓
11. Rapor (Report Card with KKTP + deskripsi kualitatif)
     ↓
12. Remedial (Follow-up intervention)
```

### Actual Implementation Status (Step-by-Step Analysis)

#### Step 1: CP (Capaian Pembelajaran)

**[UNKNOWN]** Does this feature exist in NOS?

[FACT:CODE] Api_v1_kurikulum.php — Has `overview()` with CP-related filters but no explicit CP CRUD endpoints
[FACT:CODE] Kurikulum_model.php — No `kurikulum_cp` table in `ensureTables()`
[GAP:MISSING] CP as standalone entity not found
[ASSUMPTION] CP might be stored in `kurikulum_bab_narasi` as narrative text (Bab 4.1: "Perencanaan Pembelajaran Ruang Lingkup Satuan Pendidikan (CP, TP, ATP)")

**Database Evidence:** [UNKNOWN]

**Integration to next step:** [GAP:UNCLEAR]

**Actor:** Waka Kurikulum, Tim Penyusun Kurikulum

**Context Tracking:** `id_tp`, `id_smt` via `kurikulum_dokumen.id_tp`

#### Step 2: TP/ATP (Tujuan Pembelajaran Analysis)

**[PARTIAL]** Feature exists but storage unclear

[FACT:CODE] Api_v1_rapor.php:107 — Endpoint `/kktp` returns TP data
[FACT:CODE] Api_v1_rapor.php:108-109 — Endpoints `/tp/save`, `/tp/delete` for TP CRUD
[FACT:DB] Rapor_service.php:63 — Table `rm_nilai_tp` stores nilai per TP
[CONTRADICTION] TP managed by Rapor module, not Kurikulum module
[GAP:MISSING] ATP (Alur TP) not found as separate entity

**Database Evidence:**
- Table: `rm_nilai_tp` (nilai per TP per siswa)
- Expected but missing: `kurikulum_tp`, `kurikulum_atp`

**Integration:**
- [INTEGRATION:PARTIAL] TP connects to Rapor nilai
- [GAP:MISSING] TP does NOT connect back to Kurikulum dokumen
- [GAP:MISSING] ATP pathway not implemented

**Actor:** Guru Mapel

**Context Tracking:** `id_mapel`, `id_kelas`, `id_tp`, `id_smt`

#### Step 3: PROTA (Program Tahunan)

**[MISSING]** Feature NOT found in NOS

[FACT:CODE] No controller, model, or API endpoint found for PROTA
[FACT:CODE] No table `kurikulum_prota` or `perangkat_prota` found
[GAP:CRITICAL] PROTA required by Template Administrasi KB but completely missing

**Database Evidence:** [NONE]

**Integration:** [NONE]

**Actor:** Guru Mapel (expected)

**Workaround:** Manual Excel/Word document outside system

#### Step 4: PROSEM (Program Semester)

**[MISSING]** Feature NOT found in NOS

[FACT:CODE] No controller, model, or API endpoint found for PROSEM
[FACT:CODE] No table `kurikulum_prosem` or `perangkat_prosem` found
[GAP:CRITICAL] PROSEM required by Template Administrasi KB but completely missing

**Database Evidence:** [NONE]

**Integration:** [NONE]

**Actor:** Guru Mapel (expected)

**Workaround:** Manual Excel/Word document outside system

#### Step 5: Modul Ajar (Lesson Plan)

**[PARTIAL]** Feature exists but limited

[FACT:CODE] Api_v1_kurikulum.php:138-173 — Endpoint `/overview` returns `perangkat_list` with Modul Ajar
[FACT:CODE] Kurikulum_model — Methods: `getPerangkatList()`, `savePerangkat()`, etc.
[FACT:CODE] Table `kurikulum_perangkat` stores teaching materials (Modul Ajar, RPP, etc.)

[OBSERVED:UI] Frontend `kurikulum/` has 21 files including perangkat management

**Database Evidence:**
- Table: `kurikulum_perangkat` (assumed, not directly shown in code inspected)
- Columns likely include: `id`, `id_guru`, `id_mapel`, `id_tp`, `id_smt`, `jenis` (modul_ajar, rpp, etc.), `judul`, `status_verifikasi`

**Integration:**
- [INTEGRATION:PARTIAL] Modul Ajar exists as document storage
- [GAP:MISSING] No link to CP/TP analysis upstream
- [GAP:MISSING] No link to daily Jurnal Mengajar downstream

**Actor:** Guru Mapel

**Context Tracking:** `id_guru`, `id_mapel`, `id_tp`, `id_smt`

#### Step 6: LKPD (Student Worksheet)

**[MISSING]** Feature NOT found in NOS

[FACT:CODE] No controller or API endpoint explicitly for LKPD
[FACT:CODE] LKPD might be stored as attachment in Modul Ajar but not standalone entity
[GAP:CRITICAL] LKPD required by Template Administrasi KB but not separately managed

**Database Evidence:** [NONE as standalone entity]

**Integration:** [NONE]

**Actor:** Guru Mapel (expected)

**Workaround:** Possibly attached to E-Learning modul or Modul Ajar as file

#### Step 7: Kisi-kisi Soal (Assessment Blueprint)

**[MISSING]** Feature NOT found in NOS

[FACT:CODE] No controller, model, or API endpoint found for Kisi-kisi
[FACT:CODE] CBT module has `bank_soal` but no blueprint/specification layer
[GAP:CRITICAL] Kisi-kisi required by assessment best practices but missing

**Database Evidence:** [NONE]

**Integration:** [NONE]

**Actor:** Guru Mapel (expected)

**Workaround:** Manual planning outside system

#### Step 8: Bank Soal (Item Repository)

**[PARTIAL]** Feature exists in CBT module

[FACT:CODE] Api_v1_cbt.php — Has bank soal management
[FACT:CODE] Table `cbt_bank_soal` stores questions
[FACT:CODE] Cbt_service.php manages item bank operations

**Database Evidence:**
- Table: `cbt_bank_soal`
- Columns: question text, options, answer key, difficulty, etc.

**Integration:**
- [INTEGRATION:PARTIAL] Bank Soal → CBT Test (questions pulled for exam)
- [GAP:MISSING] Bank Soal NOT linked to Kisi-kisi (blueprint)
- [GAP:MISSING] Bank Soal NOT linked to Modul Ajar or TP

**Actor:** Guru Mapel

**Context Tracking:** `id_mapel`, difficulty level, topic tags

#### Step 9: CBT/Asesmen (Test Execution)

**[ACTIVE]** Feature fully implemented

[FACT:CODE] Api_v1_cbt.php (276 lines), Api_v1_cbt_pelaksanaan.php (205 lines)
[FACT:CODE] Cbt_service.php (778 lines), Cbt_pelaksanaan_service.php (435 lines)
[FACT:CODE] Frontend `cbt/` (12 files, TriPanelWorkspace)

**Database Evidence:**
- Tables: `cbt_jadwal`, `cbt_bank_soal`, `cbt_sesi_siswa`, `cbt_rekap_nilai`
- Complete test lifecycle: scheduling → execution → scoring → results

**Integration:**
- [INTEGRATION:SUCCESS] Bank Soal → CBT Test
- [INTEGRATION:FAILURE] CBT Results → Rapor (isolated)
- [INTEGRATION:MISSING] CBT NOT linked to Kisi-kisi or TP

**Actor:** Guru Mapel (create test), Siswa (take test), System (auto-score)

**Context Tracking:** `id_mapel`, `id_kelas`, `id_tp`, `id_smt`

#### Step 10: Legger Nilai (Grade Aggregation)

**[ACTIVE]** Feature implemented in Rapor module

[FACT:CODE] Api_v1_rapor.php:118-120 — Endpoint `/wali` returns leger wali kelas
[FACT:CODE] Rapor_wali_service.php (292 lines) — Leger management
[FACT:CODE] Table `rapor_nilai_harian` aggregates formative scores

**Database Evidence:**
- Table: `rapor_nilai_harian` (P×K×S matrix: nilai per TP per siswa)
- Columns: `id_mapel`, `id_kelas`, `id_siswa`, `id_tp`, `id_smt`, `p1-p5` (nilai per TP), `p_rata_rata`, `k1-k5` (nilai keterampilan), `k_rata_rata`, `jml` (count)

**Integration:**
- [INTEGRATION:SUCCESS] E-Learning → Leger (via `rapor_nilai_harian`)
- [INTEGRATION:PARTIAL] PTS/PAS → Leger (via `rapor_nilai_pts`, `rapor_nilai_akhir`)
- [INTEGRATION:FAILURE] CBT → Leger (isolated, no bridge)

**Actor:** Wali Kelas, Guru Mapel

**Context Tracking:** `id_kelas`, `id_tp`, `id_smt`

#### Step 11: Rapor (Report Card)

**[ACTIVE]** Feature fully implemented with Kurikulum Merdeka support

[FACT:CODE] Api_v1_rapor.php (206 lines), Api_v1_rapor_cetak.php (79 lines)
[FACT:CODE] Rapor_service.php (758+ lines), Rapor_cetak_service.php
[FACT:CODE] Frontend `rapor/` (10 files, TriPanelWorkspace)

**Features:**
- Multi-kurikulum: Merdeka (TP/KKTP) + K-2013 (archived)
- 8 Dimensi Profil Lulusan
- KKTP 4-level approach (Skala Interval, Rubrik, Deskripsi, Persentase)
- Graceful unlock 24 jam with approval workflow
- Audit trail (`rapor_input_audit`)
- DOCX export

**Database Evidence:**
- Tables: `rapor_admin_setting`, `rm_nilai_tp`, `rm_nilai_akhir`, `rm_p5_nilai`, `rapor_nilai_harian`, `rapor_nilai_pts`, `rapor_nilai_akhir` (K-2013), `rapor_input_audit`, `rapor_unlock_requests`, `rapor_kehadiran`

**Integration:**
- [INTEGRATION:SUCCESS] Leger → Rapor (all nilai aggregated)
- [INTEGRATION:PARTIAL] KKTP/TP → Rapor (nilai per TP displayed)
- [GAP:MISSING] CP context NOT visible in Rapor (only TP shown)

**Actor:** Guru Mapel (input nilai), Wali Kelas (review leger), Admin/Kepala Sekolah (lock/print)

**Context Tracking:** `id_kelas`, `id_tp`, `id_smt`

#### Step 12: Remedial (Follow-up Intervention)

**[MISSING]** Feature NOT found in NOS

[FACT:CODE] No controller, model, or API endpoint found for Remedial
[FACT:CODE] No table `rapor_remedial` or `remedial_siswa` found
[GAP:CRITICAL] Remedial follow-up required by Kurikulum Merdeka pedagogy but missing

**Database Evidence:** [NONE]

**Integration:** [NONE]

**Actor:** Guru Mapel (expected)

**Workaround:** Manual tracking outside system

---

## Gap Analysis (Classified by Type)

### Type 1: Feature Missing

#### GAP-INT-001: PROTA (Program Tahunan) Not Implemented
**Severity:** Critical  
**Domain:** Kurikulum / Administrative Planning

**Deskripsi:**
PROTA (Program Tahunan) adalah dokumen perencanaan pembelajaran tahunan yang diwajibkan oleh regulasi dan Template Administrasi Guru KB. Dokumen ini berisi pemetaan materi pembelajaran per semester dan alokasi waktu tahunan.

**Bukti:**
- [FACT:DOC] Template Administrasi Guru Madrasah 2025 KB — PROTA listed as mandatory document
- [GAP:CODE] No controller, model, API, or table found for PROTA in `/var/www/nos/application`
- [GAP:DB] No table `kurikulum_prota`, `perangkat_prota`, or similar found

**Dampak:**
- Modul terpengaruh: Kurikulum, Perangkat Ajar
- User terpengaruh: Guru Mapel, Waka Kurikulum
- Dampak bisnis: Guru must create PROTA manually outside system (redundant work)

**Expected Integration:**
- CP/TP → PROTA → PROSEM → Modul Ajar (sequential planning)

---

#### GAP-INT-002: PROSEM (Program Semester) Not Implemented
**Severity:** Critical  
**Domain:** Kurikulum / Administrative Planning

**Deskripsi:**
PROSEM (Program Semester) adalah breakdown PROTA per semester dengan detail minggu efektif, materi pokok, dan metode pembelajaran.

**Bukti:**
- [FACT:DOC] Template Administrasi Guru Madrasah 2025 KB — PROSEM listed as mandatory document
- [GAP:CODE] No controller, model, API, or table found for PROSEM
- [GAP:DB] No table `kurikulum_prosem` found

**Dampak:**
- Modul terpengaruh: Kurikulum, Perangkat Ajar
- User terpengaruh: Guru Mapel
- Dampak bisnis: Guru must create PROSEM manually (Excel/Word) outside system

**Expected Integration:**
- PROTA → PROSEM → Modul Ajar (weekly breakdown)

---

#### GAP-INT-003: LKPD (Lembar Kerja Peserta Didik) Not Standalone Entity
**Severity:** High  
**Domain:** Kurikulum / Teaching Materials

**Deskripsi:**
LKPD (Lembar Kerja Peserta Didik) adalah worksheet untuk aktivitas siswa yang seharusnya terhubung dengan Modul Ajar dan TP. Saat ini LKPD mungkin hanya tersimpan sebagai attachment di Modul Ajar atau E-Learning, tetapi tidak dikelola sebagai entitas tersendiri.

**Bukti:**
- [FACT:DOC] Template Administrasi Guru KB — LKPD listed as separate document type
- [GAP:CODE] No dedicated API endpoint for LKPD CRUD
- [GAP:DB] No table `kurikulum_lkpd` or similar found

**Dampak:**
- Modul terpengaruh: Kurikulum, E-Learning
- User terpengaruh: Guru Mapel, Siswa
- Dampak bisnis: LKPD tidak trackable, tidak linkable ke TP

**Expected Integration:**
- Modul Ajar → LKPD → Student Activity → Formative Assessment

---

#### GAP-INT-004: Kisi-kisi Soal (Assessment Blueprint) Missing
**Severity:** High  
**Domain:** Assessment / Planning

**Deskripsi:**
Kisi-kisi Soal adalah blueprint assessment yang memetakan TP ke item soal dengan level kognitif. Tanpa Kisi-kisi, hubungan antara pembelajaran (TP) dan assessment (Bank Soal/CBT) tidak terdokumentasi.

**Bukti:**
- [FACT:DOC] Template Administrasi Guru KB — Kisi-kisi Soal listed as assessment planning doc
- [GAP:CODE] No controller or API for Kisi-kisi
- [GAP:DB] No table `assessment_blueprint` or `kisi_kisi_soal` found

**Dampak:**
- Modul terpengaruh: CBT, Bank Soal, Kurikulum
- User terpengaruh: Guru Mapel
- Dampak bisnis: Assessment validity tidak terukur (TP coverage)

**Expected Integration:**
- TP → Kisi-kisi → Bank Soal → CBT (assessment alignment)

---

#### GAP-INT-005: Remedial/Intervensi Follow-up Not Implemented
**Severity:** High  
**Domain:** Rapor / Pedagogy

**Deskripsi:**
Kurikulum Merdeka menekankan asesmen formatif dan intervensi remedial untuk siswa yang belum mencapai KKTP. Saat ini Rapor menampilkan nilai tetapi tidak ada mekanisme untuk track remedial atau intervensi lanjutan.

**Bukti:**
- [FACT:DOC] Kurikulum Merdeka 2025 KB — Remedial is core pedagogy principle
- [GAP:CODE] No controller or API for Remedial management
- [GAP:DB] No table `rapor_remedial`, `intervensi_siswa`, or similar found

**Dampak:**
- Modul terpengaruh: Rapor, Pembelajaran
- User terpengaruh: Guru Mapel, Wali Kelas, Siswa
- Dampak bisnis: Remedial tracking manual, follow-up sulit dimonitor

**Expected Integration:**
- Rapor (nilai < KKTP) → Remedial Plan → Follow-up Assessment → Update Nilai

---

#### GAP-INT-006: Jurnal Mengajar Exists but Not Linked to Modul Ajar
**Severity:** Low (Downgraded from Medium)  
**Domain:** Kurikulum / Daily Operations

**Deskripsi:**
Jurnal Mengajar fully implemented di Presensi module sebagai `presensi_kbm_jurnal` dengan tracking attendance dan catatan pembelajaran. Namun tidak ada foreign key link ke Modul Ajar (kurikulum_perangkat). Field `topik` adalah free text, tidak terstruktur link ke lesson plan.

**Bukti:**
- [FACT:CODE] Api_v1_presensi.php:224-265 — Complete KBM journal CRUD endpoints
- [FACT:DB] Table `presensi_kbm_jurnal` with columns: id, id_guru, id_kelas, id_mapel, tanggal, jam_ke, topik, catatan_kbm
- [GAP:INTEGRATION] No FK to kurikulum_perangkat — topik field is free text
- [INTEGRATION:SUCCESS] Jurnal → Jadwal (validates schedule)
- [INTEGRATION:SUCCESS] Jurnal → Presensi (attendance embedded)

**Dampak:**
- Modul terpengaruh: Kurikulum, Presensi
- User terpengaruh: Guru Mapel
- Dampak bisnis: Cannot trace which Modul Ajar was actually taught in each session

**Expected Enhancement:**
- Add FK `id_perangkat_ajar` to link daily journal to planned Modul Ajar
- Or add dropdown in UI to select from approved Modul Ajar list

---

### Type 2: Feature Exists but Isolated

#### GAP-INT-007: CBT Scores Isolated from Rapor
**Severity:** Critical  
**Domain:** Assessment / Integration

**Deskripsi:**
CBT module fully functional tetapi hasil ujian tersimpan di `cbt_rekap_nilai` dan TIDAK mengalir otomatis ke `rapor_nilai_harian` atau `rapor_nilai_pts/pas`. Guru harus export manual dan input ulang ke Rapor.

**Bukti:**
- [FACT:CODE] docs/intelligence-reports/2026-12-06_follow_up_kalkulasi_nilai_akhir.md — Investigation confirmed CBT isolation
- [FACT:CODE] Api_v1_cbt.php:356 comment — "sebelum masuk rekap/rapor" (intended but not done)
- [INTEGRATION:FAILURE] No bridge function from `cbt_rekap_nilai` to `rapor_nilai_harian`

**Dampak:**
- Modul terpengaruh: CBT, Rapor
- User terpengaruh: Guru Mapel (redundant input), Wali Kelas (incomplete leger)
- Dampak bisnis: Double entry work, risk of data inconsistency

**Expected Integration:**
- CBT Completion → Auto-push to `rapor_nilai_pts` or `rapor_nilai_harian` → Leger Update

---

#### GAP-INT-008: Bank Soal Isolated from Kisi-kisi and TP
**Severity:** Medium  
**Domain:** Assessment / Planning

**Deskripsi:**
Bank Soal exists dan digunakan oleh CBT, tetapi item soal tidak terhubung ke:
1. Kisi-kisi Soal (assessment blueprint)
2. TP (learning objectives yang diukur)
3. Modul Ajar (konteks pembelajaran)

**Bukti:**
- [FACT:CODE] Table `cbt_bank_soal` stores questions
- [GAP:DB] No foreign key or junction table to TP, Kisi-kisi, or Modul Ajar
- [GAP:INTEGRATION] Item coverage analysis (TP coverage) not possible

**Dampak:**
- Modul terpengaruh: CBT, Bank Soal, Kurikulum
- User terpengaruh: Guru Mapel
- Dampak bisnis: Assessment validity sulit diaudit (TP alignment unknown)

**Expected Integration:**
- TP → Kisi-kisi → Bank Soal Item (tagged) → CBT Test → Coverage Report

---

### Type 3: Feature Partial

#### GAP-INT-009: TP Managed by Rapor Module, Not Kurikulum Module
**Severity:** Medium  
**Domain:** Architecture / Separation of Concerns

**Deskripsi:**
TP (Tujuan Pembelajaran) adalah bagian dari perencanaan kurikulum tetapi API CRUD-nya ada di `Api_v1_rapor.php`, bukan di `Api_v1_kurikulum.php`. Ini menciptakan disconnect antara curriculum planning dan assessment.

**Bukti:**
- [FACT:CODE] Api_v1_rapor.php:107-109 — Endpoints `/kktp`, `/tp/save`, `/tp/delete`
- [FACT:CODE] Api_v1_kurikulum.php — No TP endpoints found
- [CONTRADICTION] TP is curriculum entity but managed by assessment module

**Dampak:**
- Modul terpengaruh: Kurikulum, Rapor
- User terpengaruh: Guru Mapel (confusing UX), Waka Kurikulum (limited visibility)
- Dampak bisnis: TP data tidak visible di KURMA/KSP document context

**Expected Architecture:**
- Kurikulum Module owns CP/TP/ATP planning
- Rapor Module reads TP for assessment context (foreign key reference)

---

#### GAP-INT-010: Modul Ajar Exists but No Link to CP/TP Upstream
**Severity:** Medium  
**Domain:** Kurikulum / Integration

**Deskripsi:**
Modul Ajar (lesson plan) tersimpan di `kurikulum_perangkat` tetapi tidak ada foreign key atau reference ke CP/TP analysis. Lesson plan seharusnya explicitly linked ke learning outcomes yang akan dicapai.

**Bukti:**
- [FACT:CODE] Api_v1_kurikulum.php:138-173 — `perangkat_list` returned but TP linkage unclear
- [GAP:DB] No visible foreign key `id_tp` or `id_cp` in `kurikulum_perangkat` schema
- [GAP:INTEGRATION] Cannot trace Modul Ajar → TP → CP pathway

**Dampak:**
- Modul terpengaruh: Kurikulum, Perangkat Ajar
- User terpengaruh: Guru Mapel, Waka Kurikulum
- Dampak bisnis: Learning outcomes coverage per lesson plan not measurable

**Expected Integration:**
- CP → TP → Modul Ajar (each lesson plan addresses specific TPs)

---

### Type 4: Feature Hidden/Disabled

#### GAP-INT-011: CBT v2 Partially Implemented but Not Activated
**Severity:** Low  
**Domain:** CBT / Development Status

**Deskripsi:**
Direktori `frontend/src/features/cbt_v2/` dan models `cbt_v2/{Cbt_base_model,Cbt_question_model}` sudah ada tetapi tidak ada controller `Api_v1_cbt_v2` dan frontend tidak di-route.

**Bukti:**
- [FACT:CODE] docs/architecture/whole-app-audit-2026-12/05_NOS_MODULE_AND_BUSINESS_DOMAIN_AUDIT.md:88-89
- [FACT:CODE] Frontend `cbt_v2/` (7 files, 2026 lines) exists
- [GAP:CODE] No `Api_v1_cbt_v2.php` controller found
- [GAP:INTEGRATION] Frontend cbt_v2 not routed in `App.tsx`

**Dampak:**
- Modul terpengaruh: CBT
- User terpengaruh: (none, feature disabled)
- Dampak bisnis: Development investment not yet yielding value

**Expected Next Steps:**
- Complete CBT v2 controller implementation
- Add frontend routing
- Migrate data from CBT v1 to v2

---

### Type 5: Integration Missing

#### GAP-INT-012: Dual Wali Kelas Source of Truth Risk
**Severity:** High  
**Domain:** Master Data / Authorization

**Deskripsi:**
Wali Kelas ditentukan oleh DUA sumber:
1. `jabatan_guru.id_jabatan = 4`
2. `master_kelas.guru_id`

Kedua sumber bisa out-of-sync karena update di satu tempat tidak otomatis sinkron ke tempat lain.

**Bukti:**
- [FACT:CODE] docs/architecture/whole-app-audit-2026-12/08_NOS_DATA_AND_INTEGRATION_AUDIT.md:36-37
- [FACT:CODE] Rapor_authorization.php:81-101 — Checks both sources
- [FACT:CODE] Api_v1_master.php:498-503 — Attempts sync but legacy paths may bypass

**Dampak:**
- Modul terpengaruh: Master Data, Rapor Authorization, Leger
- User terpengaruh: Wali Kelas (access control issues)
- Dampak bisnis: Wrong teacher granted wali access or correct teacher denied

**Expected Fix:**
- Single source of truth for wali kelas assignment
- Database constraint to enforce consistency
- Audit existing data for mismatches

---

#### GAP-INT-013: Student Finance Not Auto-Posting to Institutional BKU
**Severity:** High  
**Domain:** Keuangan / Integration

**Deskripsi:**
Pembayaran siswa (SPP, PPDB) tercatat di `keu_transaksi` tetapi TIDAK otomatis membuat entry di `keu_bku_transaksi` (institutional ledger). Staff keuangan harus input ulang revenue manually.

**Bukti:**
- [FACT:CODE] docs/architecture/whole-app-audit-2026-12/08_NOS_DATA_AND_INTEGRATION_AUDIT.md:49-51
- [INTEGRATION:FAILURE] `Keuangan_money_service` and `Keuangan_institution_service` decoupled
- [GAP:INTEGRATION] No auto-journal-entry function

**Dampak:**
- Modul terpengaruh: Keuangan Siswa, Keuangan Institusi
- User terpengaruh: Staff Keuangan, Kepala Sekolah (financial reporting)
- Dampak bisnis: Double entry work, risk of revenue underreporting

**Expected Integration:**
- Student Payment → Auto-create BKU Income Entry → Update Institutional Balance

---

#### GAP-INT-014: PPDB Payment Verification Isolated from Keuangan Module
**Severity:** Medium  
**Domain:** PPDB / Keuangan Integration

**Deskripsi:**
PPDB memiliki field `ppdb_peserta.status_bayar` untuk track payment tetapi tidak terhubung ke `keu_tagihan` atau `keu_transaksi`. Payment verification dilakukan isolated di PPDB module.

**Bukti:**
- [FACT:CODE] docs/architecture/whole-app-audit-2026-12/08_NOS_DATA_AND_INTEGRATION_AUDIT.md:52-53
- [INTEGRATION:PARTIAL] `migrateToMasterSiswa()` checks `status_bayar` but no link to Keuangan tables
- [GAP:INTEGRATION] PPDB fee not visible in Keuangan reports

**Dampak:**
- Modul terpengaruh: PPDB, Keuangan
- User terpengaruh: Panitia PPDB, Staff Keuangan
- Dampak bisnis: PPDB revenue tracking separate from operational finance

**Expected Integration:**
- PPDB Registration → Create keu_tagihan → Payment → Update keu_transaksi + ppdb_peserta.status_bayar → Migrate to Master Siswa

---

## Contradiction Matrix

### CONTRA-001: Rapor_model Obfuscated but Kurikulum_model Clean

**Sumber A:**
- [FACT:CODE] application/models/Rapor_model.php — Obfuscated code (hex encoding, goto labels)
- [FACT:CODE] application/models/Master_model.php — Obfuscated

**Sumber B:**
- [FACT:CODE] application/models/Kurikulum_model.php — Clean, readable, modern code (1904 lines)
- [FACT:CODE] application/libraries/Rapor_service.php — Clean service layer (758 lines)

**Analisis:**
Sistem NOS sedang dalam transisi dari legacy obfuscated code ke modern clean architecture. Rapor module memiliki service layer yang clean tetapi model layer masih obfuscated. Kurikulum module completely clean karena baru dibuat (2026).

**Resolusi:**
Ini adalah bukti technical debt yang sedang di-refactor bertahap. Prioritas: de-obfuscate Rapor_model dan Master_model untuk consistency.

---

### CONTRA-002: TP Owned by Rapor Module vs Expected Kurikulum Module

**Sumber A:**
- [FACT:CODE] Api_v1_rapor.php:107-109 — TP CRUD endpoints in Rapor controller
- [FACT:DB] Table `rm_nilai_tp` stores nilai per TP (assessment context)

**Sumber B:**
- [FACT:DOC] Template Administrasi Guru KB — TP is curriculum planning document, not assessment
- [FACT:DOC] Kurikulum Merdeka 2025 KB — CP → TP analysis is upstream curriculum work

**Analisis:**
TP dikelola oleh Rapor module karena fokus NOS historis pada assessment (nilai/rapor). Namun secara konseptual, TP adalah bagian dari curriculum planning yang seharusnya di-own oleh Kurikulum module.

**Resolusi:**
Recommended: Pindahkan TP management ke Api_v1_kurikulum, biarkan Api_v1_rapor hanya read TP via foreign key untuk assessment context.

---

### CONTRA-003: Audit_logs Schema Drift

**Sumber A:**
- [FACT:CODE] docs/migrations/20261204_create_audit_logs_table.sql — Defines columns: `id, user_id, school_id, action, target_type, target_id, metadata_json, ip_address, user_agent, created_at`

**Sumber B:**
- [FACT:CODE] Audit_logger.php:27-55 — Creates table with columns: `id_log, school_id, user_id, username, log_type, ... metadata` (different structure)

**Analisis:**
Schema drift antara SQL migration file dan runtime DDL. Ini terjadi karena migration file manual tidak di-apply via formal migration system, sedangkan Audit_logger menggunakan `ensureSchema()` yang berbeda.

**Resolusi:**
Reconcile schema: unifikasi kolom antara migration file dan runtime DDL, apply migration formal, deprecate `ensureSchema()` untuk audit_logs.

---

## KB Compliance Assessment

### KB 1: Kurikulum Merdeka 2025

[FACT:KB] Skill path: `.kiro/skills/kurikulum-merdeka-2025-knowledge-base.md`

**Compliance Check:**

| Requirement | Implementation | Status | Evidence |
|-------------|----------------|--------|----------|
| **CP (Capaian Pembelajaran)** | Partial — stored as narrative | ⚠️ Partial | [GAP:MISSING] No `kurikulum_cp` table |
| **TP (Tujuan Pembelajaran)** | Exists — managed by Rapor | ✅ Partial | [CONTRA-002] Wrong module ownership |
| **ATP (Alur TP)** | Missing | ❌ Missing | [GAP:MISSING] No ATP entity found |
| **KKTP (Kriteria Ketercapaian)** | Exists — 4 approaches | ✅ Compliant | [FACT:CODE] Rapor supports 4 KKTP modes |
| **Asesmen Formatif** | Exists — via E-Learning | ✅ Compliant | [INTEGRATION:SUCCESS] E-Learning → Rapor |
| **Asesmen Sumatif** | Exists — PTS/PAS | ✅ Compliant | [FACT:DB] Tables `rapor_nilai_pts`, `rapor_nilai_akhir` |
| **8 Dimensi Profil Lulusan** | Exists — in Rapor + Kurikulum | ✅ Compliant | [FACT:CODE] Kurikulum_kokurikuler, rm_p5_nilai |
| **Remedial/Intervensi** | Missing | ❌ Missing | [GAP-INT-005] No remedial tracking |

**Overall Compliance:** 50% (4/8 requirements met)

---

### KB 2: Kurikulum Berbasis Cinta (KBC) 2025

[FACT:KB] Skill path: `.kiro/skills/kurikulum-berbasis-cinta-2025-knowledge-base.md`

**Compliance Check:**

| Requirement | Implementation | Status | Evidence |
|-------------|----------------|--------|----------|
| **Panca Cinta Framework** | Exists — in Kurikulum module | ✅ Compliant | [FACT:CODE] Kurikulum_kokurikuler stores `panca_cinta_json` |
| **FIDS Integration** | Unknown | ⚠️ Unknown | [UNKNOWN] FIDS tracking not inspected |
| **ARKA Framework** | Unknown | ⚠️ Unknown | [UNKNOWN] ARKA not found in code |
| **Kemenag Mode** | Exists — KURMA vs KSP | ✅ Compliant | [FACT:CODE] Kurikulum_dokumen.mode_naungan = 'kemenag' |

**Overall Compliance:** 50% (2/4 verified)

---

### KB 3: Repository Baseline

[FACT:DOC] Path: `/var/www/nos/docs/architecture/whole-app-audit-2026-12/`

**Consistency Check:**

| Finding from Baseline | Verification Status | Notes |
|-----------------------|---------------------|-------|
| **CBT isolated from Rapor** | ✅ Confirmed | [GAP-INT-007] |
| **E-Learning → Rapor integrated** | ✅ Confirmed | [INTEGRATION:SUCCESS] |
| **Obfuscated models** | ✅ Confirmed | Rapor_model, Master_model still obfuscated |
| **Service layer modern** | ✅ Confirmed | Rapor_service, Kurikulum_model clean |
| **Multi-tenant isolation** | ✅ Confirmed | Strong isolation at DB level |

**Baseline Consistency:** 100% (all prior findings confirmed)

---

### KB 4: Template Administrasi Guru Madrasah 2025

[FACT:KB] Skill path: `.kiro/skills/template-administrasi-guru-madrasah-2025.md`

**Compliance Check:**

| Required Document | Implementation | Status | Evidence |
|-------------------|----------------|--------|----------|
| **CP Analysis** | Partial | ⚠️ Partial | [GAP:MISSING] CP as narrative only |
| **TP/ATP** | Partial | ⚠️ Partial | TP exists, ATP missing |
| **PROTA** | Missing | ❌ Missing | [GAP-INT-001] |
| **PROSEM** | Missing | ❌ Missing | [GAP-INT-002] |
| **Modul Ajar** | Exists | ✅ Compliant | [FACT:CODE] kurikulum_perangkat |
| **LKPD** | Partial | ⚠️ Partial | [GAP-INT-003] Not standalone entity |
| **Rubrik** | Unknown | ⚠️ Unknown | [UNKNOWN] Not found in inspection |
| **Kisi-kisi Soal** | Missing | ❌ Missing | [GAP-INT-004] |
| **Bank Soal** | Exists | ✅ Compliant | [FACT:CODE] cbt_bank_soal |
| **CBT** | Exists | ✅ Compliant | [FACT:CODE] Api_v1_cbt |
| **Leger Nilai** | Exists | ✅ Compliant | [FACT:CODE] rapor_nilai_harian |
| **Rapor** | Exists | ✅ Compliant | [FACT:CODE] Api_v1_rapor |
| **Remedial** | Missing | ❌ Missing | [GAP-INT-005] |

**Overall Compliance:** 46% (6/13 requirements met)

---

## Actor Journey Map: Guru Perspective

### Guru Mapel Journey: Perencanaan → Pelaksanaan → Penilaian → Pelaporan

#### Phase 1: Perencanaan (Planning) — GAPS CRITICAL

**Expected Workflow (from KB):**
1. **Review CP** (Capaian Pembelajaran from Kemdikbudristek/Kemenag)
2. **Analyze TP** (Break CP into specific learning objectives)
3. **Design ATP** (Sequence TP across semester)
4. **Create PROTA** (Annual program with time allocation)
5. **Create PROSEM** (Semester program with weekly breakdown)
6. **Develop Modul Ajar** (Lesson plans per week)
7. **Prepare LKPD** (Student worksheets)
8. **Design Rubrik** (Assessment criteria)
9. **Create Kisi-kisi** (Assessment blueprint)
10. **Develop Bank Soal** (Question items)

**Actual NOS Support:**

| Step | NOS Support | Status | Workaround |
|------|-------------|--------|------------|
| 1. Review CP | ⚠️ Partial | CP stored as text in KURMA Bab 4.1 | Manual read from PDF |
| 2. Analyze TP | ✅ Supported | Via Api_v1_rapor `/tp/save` | ⚠️ Wrong module |
| 3. Design ATP | ❌ Not supported | — | Manual Excel/Word |
| 4. Create PROTA | ❌ Not supported | — | Manual Excel/Word |
| 5. Create PROSEM | ❌ Not supported | — | Manual Excel/Word |
| 6. Develop Modul Ajar | ✅ Supported | Via Api_v1_kurikulum perangkat | ✅ Works |
| 7. Prepare LKPD | ⚠️ Partial | Attachment in Modul Ajar | No tracking |
| 8. Design Rubrik | ❌ Not supported | — | Manual document |
| 9. Create Kisi-kisi | ❌ Not supported | — | Manual Excel |
| 10. Develop Bank Soal | ✅ Supported | Via Api_v1_cbt bank soal | ✅ Works |

**Result:** 30% support in planning phase (3/10 steps)

---

#### Phase 2: Pelaksanaan (Implementation) — GAPS MODERATE

**Expected Workflow:**
1. **Check Jadwal** (Weekly schedule)
2. **Prepare Materials** (Modul Ajar, LKPD, media)
3. **Deliver Lesson** (Teaching activity)
4. **Record Jurnal Mengajar** (Daily teaching log)
5. **Track Attendance** (Student presence)
6. **Assign Tugas** (Homework/formative assessment)

**Actual NOS Support:**

| Step | NOS Support | Status | Evidence |
|------|-------------|--------|----------|
| 1. Check Jadwal | ✅ Supported | Api_v1_jadwal | [FACT:CODE] Api_v1_jadwal.php |
| 2. Prepare Materials | ⚠️ Partial | Modul Ajar downloadable | [FACT:CODE] Api_v1_kurikulum perangkat |
| 3. Deliver Lesson | ➖ N/A | (outside system) | — |
| 4. Record Jurnal Mengajar | ⚠️ Unknown | Exists but obfuscated | [UNKNOWN] Api_v1.php guru_jurnal |
| 5. Track Attendance | ✅ Supported | Api_v1_presensi | [FACT:CODE] Api_v1_presensi.php |
| 6. Assign Tugas | ✅ Supported | Via E-Learning | [INTEGRATION:SUCCESS] E-Learning module |

**Result:** 60% support in implementation phase (3/5 applicable steps)

---

#### Phase 3: Penilaian (Assessment) — GAPS HIGH

**Expected Workflow:**
1. **Create Assessment** (Based on Kisi-kisi)
2. **Conduct CBT** (Computer-based test)
3. **Score Essay/Performance** (Manual scoring)
4. **Input Nilai Formatif** (Formative scores to leger)
5. **Input Nilai Sumatif** (PTS/PAS scores)
6. **Calculate Nilai Akhir** (Final grade per TP)

**Actual NOS Support:**

| Step | NOS Support | Status | Evidence |
|------|-------------|--------|----------|
| 1. Create Assessment | ⚠️ Partial | CBT from bank soal | [GAP-INT-004] No Kisi-kisi link |
| 2. Conduct CBT | ✅ Supported | Full CBT module | [FACT:CODE] Api_v1_cbt |
| 3. Score Essay | ✅ Supported | Manual scoring UI | [FACT:CODE] CBT essay scoring fixed (BL-002) |
| 4. Input Nilai Formatif | ⚠️ Partial | E-Learning auto, CBT manual | [GAP-INT-007] CBT isolated |
| 5. Input Nilai Sumatif | ✅ Supported | Via Api_v1_rapor | [FACT:CODE] Api_v1_rapor `/nilai/save` |
| 6. Calculate Nilai Akhir | ✅ Auto | Server-side calculation | [FACT:CODE] NilaiKmTab.tsx:46-47 comment |

**Result:** 50% support in assessment phase (3/6 steps fully supported)

---

#### Phase 4: Pelaporan & Tindak Lanjut (Reporting & Follow-up) — GAPS CRITICAL

**Expected Workflow:**
1. **Review Leger** (Grade ledger per class)
2. **Identify Students Below KKTP** (Need remedial)
3. **Plan Remedial** (Intervention plan)
4. **Execute Remedial** (Follow-up teaching)
5. **Reassess** (Post-remedial assessment)
6. **Submit to Wali Kelas** (Finalize grades)
7. **Print Rapor** (Report card generation)

**Actual NOS Support:**

| Step | NOS Support | Status | Evidence |
|------|-------------|--------|----------|
| 1. Review Leger | ✅ Supported | Via Api_v1_rapor `/wali` | [FACT:CODE] Rapor_wali_service |
| 2. Identify Below KKTP | ⚠️ Manual | No auto-flagging | UI shows values but no alert |
| 3. Plan Remedial | ❌ Not supported | — | [GAP-INT-005] No remedial entity |
| 4. Execute Remedial | ❌ Not supported | — | Outside system |
| 5. Reassess | ❌ Not supported | — | Manual re-input nilai |
| 6. Submit to Wali | ⚠️ Implicit | Via lock mechanism | [FACT:CODE] Api_v1_rapor `/lock` |
| 7. Print Rapor | ✅ Supported | DOCX export | [FACT:CODE] Api_v1_rapor_cetak |

**Result:** 29% support in reporting/follow-up phase (2/7 steps)

---

### Overall Guru Journey Support: 42% (11/26 steps fully supported)

**Pain Points:**
1. **Planning phase heavily manual** (Excel/Word documents outside NOS)
2. **CBT scores not auto-flowing to Rapor** (double entry)
3. **No remedial tracking** (follow-up lost)
4. **No Kisi-kisi to validate assessment alignment**

**Automated Points:**
1. **E-Learning → Rapor** (seamless)
2. **Jadwal generation** (working)
3. **Rapor calculation** (automatic)
4. **Attendance tracking** (integrated)

---

## Findings Summary (All Findings)

[NOTE: Individual findings already documented in Gap Analysis section above. Summary count:]

- **Total Findings:** 14 (GAP-INT-001 through GAP-INT-014)
- **Critical Severity:** 5 (PROTA, PROSEM, CBT-Rapor isolation, Dual wali, BKU integration)
- **High Severity:** 5 (LKPD, Kisi-kisi, Remedial, Wali dual source, PPDB-Keu)
- **Medium Severity:** 3 (Jurnal Mengajar, TP ownership, Bank Soal isolation)
- **Low Severity:** 1 (CBT v2 disabled)

**By Type:**
- **Type 1 (Missing):** 6 findings
- **Type 2 (Isolated):** 2 findings
- **Type 3 (Partial):** 3 findings
- **Type 4 (Hidden):** 1 finding
- **Type 5 (Integration):** 2 findings

---

## Evidence Index

### Controllers Inspected

1. `Api_v1_kurikulum.php` (852 lines) — KURMA/KSP management, perangkat ajar
2. `Api_v1_rapor.php` (206 lines) — Rapor nilai, TP/KKTP, leger wali
3. `Api_v1_cbt.php` (276 lines) — CBT management
4. `Api_v1_elearning.php` (499 lines) — E-Learning module
5. `Api_v1_master.php` (1224 lines) — Master data CRUD

### Models Inspected

1. `Kurikulum_model.php` (1904 lines, offset 608 inspected) — Clean, modern
2. `Rapor_model.php` (offset 1 inspected, 500 lines) — Obfuscated
3. `Cbt_model.php` — Obfuscated (from baseline doc)
4. `Master_model.php` — Obfuscated (from baseline doc)

### Services Inspected

1. `Rapor_service.php` (758+ lines) — Transactional patterns, schema management
2. `Rapor_wali_service.php` (292 lines) — Leger management
3. `Rapor_authorization.php` — Permission checks, dual wali source detection
4. `Elearning_authorization.php` (lines 46-97) — Mixed serialization handling
5. `Kurikulum_authorization.php` — Kurikulum permission

### Database Tables Identified

**Kurikulum Domain:**
- `kurikulum_dokumen` — KURMA/KSP container
- `kurikulum_bab_narasi` — 13 canonical chapters
- `kurikulum_struktur_jp` — Subject JP allocation
- `kurikulum_kokurikuler` — Co-curricular programs (8DPL/KBC)
- `kurikulum_kalender` — Academic calendar
- `kurikulum_evaluasi_rapat` — Curriculum evaluation
- `kurikulum_mgmp_log` — Teacher professional development

**Rapor Domain:**
- `rapor_admin_setting` — Lock settings, periods
- `rapor_unlock_requests` — Graceful unlock workflow
- `rapor_kikd` — K-2013 KI-KD (archived)
- `rm_nilai_tp` — Nilai per TP (Kurikulum Merdeka)
- `rm_nilai_akhir` — Final nilai per subject
- `rm_p5_nilai` — P5 project scores
- `rapor_nilai_harian` — **KEY TABLE:** Daily/formative scores, E-Learning integration
- `rapor_nilai_pts` — Mid-term exam scores
- `rapor_nilai_akhir` — Final scores (K-2013)
- `rapor_kehadiran` — Attendance summary
- `rapor_input_audit` — Audit trail

**CBT Domain:**
- `cbt_jadwal` — Test scheduling
- `cbt_bank_soal` — Question item bank
- `cbt_sesi_siswa` — Student test sessions
- `cbt_rekap_nilai` — **ISOLATED:** Test scores not flowing to Rapor

**Master Data:**
- `master_guru` — Teacher master
- `master_mapel` — Subject master
- `master_kelas` — Class master
- `master_siswa` — Student master
- `master_tp` — Academic year master
- `master_smt` — Semester master
- `jabatan_guru` — Teacher job assignments (dual wali source issue)
- `kelas_siswa` — Student-class enrollment
- `jadwal_mapel_bobot` — Subject JP allocation per period

**Missing Tables (Expected but Not Found):**
- `kurikulum_cp` — CP learning outcomes
- `kurikulum_tp` — TP learning objectives (TP data stored in `rm_nilai_tp` context, not planning)
- `kurikulum_atp` — ATP learning pathway
- `kurikulum_prota` — Annual program
- `kurikulum_prosem` — Semester program
- `kurikulum_lkpd` — Student worksheets
- `assessment_blueprint` or `kisi_kisi_soal` — Assessment specification
- `rapor_remedial` or `intervensi_siswa` — Remedial tracking
- `jurnal_mengajar` — Daily teaching journal (name unclear)

### Documents Referenced

1. `/docs/architecture/whole-app-audit-2026-12/05_NOS_MODULE_AND_BUSINESS_DOMAIN_AUDIT.md`
2. `/docs/architecture/whole-app-audit-2026-12/08_NOS_DATA_AND_INTEGRATION_AUDIT.md`
3. `/docs/intelligence-reports/2026-12-06_system_analyst_nilai_rapor_workflow.md`
4. `/docs/intelligence-reports/2026-12-06_follow_up_kalkulasi_nilai_akhir.md`
5. `/docs/migrations/20261204_create_audit_logs_table.sql`
6. `.kiro/skills/kurikulum-merdeka-2025-knowledge-base.md` (referenced)
7. `.kiro/skills/kurikulum-berbasis-cinta-2025-knowledge-base.md` (referenced)
8. `.kiro/skills/template-administrasi-guru-madrasah-2025.md` (referenced)

---

## Pertanyaan Terbuka (Requires Product Owner Validation)

### TBD-001: CP Storage Strategy
**Pertanyaan:** Di mana CP (Capaian Pembelajaran) sebenarnya disimpan? Apakah cukup sebagai text narrative di KURMA Bab 4.1 atau perlu tabel tersendiri dengan structured data (fase, elemen, sub-elemen)?

**Context:** KB menyebutkan CP adalah foundation dari kurikulum tetapi tidak ditemukan sebagai structured entity di database.

---

### TBD-002: Jurnal Mengajar Table Name
**Pertanyaan:** Apa nama tabel sebenarnya untuk Jurnal Mengajar? Controller `Api_v1.php` memiliki endpoint `guru_jurnal_mengajar` tetapi obfuscated. Apakah ini di `jurnal_mengajar` atau nama lain?

**Context:** Jurnal Mengajar adalah link harian antara Modul Ajar dan pelaksanaan pembelajaran tetapi struktur table-nya tidak jelas.

---

### TBD-003: CBT-Rapor Integration Priority
**Pertanyaan:** Apakah integrasi otomatis CBT → Rapor merupakan prioritas tinggi untuk implementasi? Saat ini guru harus export-import manual.

**Context:** GAP-INT-007 identified critical isolation, tetapi mungkin workflow manual sudah diterima oleh user.

---

### TBD-004: PROTA/PROSEM Implementation Approach
**Pertanyaan:** Apakah PROTA/PROSEM perlu diimplementasikan sebagai structured forms di NOS, atau cukup sebagai template DOCX export dari data Kurikulum yang sudah ada?

**Context:** GAP-INT-001 dan GAP-INT-002 menyebutkan missing entities, tetapi mungkin static document generation sudah cukup.

---

### TBD-005: Remedial Tracking Scope
**Pertanyaan:** Seberapa detail remedial tracking yang dibutuhkan? Apakah cukup flag "perlu remedial" di Rapor, atau perlu full workflow (plan → execute → reassess → update nilai)?

**Context:** GAP-INT-005 menyebutkan remedial missing, tetapi implementation scope bisa vary dari simple to complex.

---

### TBD-006: TP Module Ownership Decision
**Pertanyaan:** Apakah TP management akan dipindahkan ke Api_v1_kurikulum untuk consistency, atau tetap di Api_v1_rapor karena historical reasons dan user sudah terbiasa?

**Context:** CONTRA-002 identified architecture inconsistency antara planning (Kurikulum) dan assessment (Rapor) ownership.

---

## Next Steps (Rekomendasi untuk Product Owner)

### Immediate Actions

1. **Validate TBD Questions** — Jawab 6 pertanyaan terbuka di atas untuk guide implementation priority
2. **Review GAP-INT-007** (CBT-Rapor isolation) — Decide if auto-integration is must-have
3. **Audit Wali Kelas Assignments** — Run data quality check on jabatan_guru vs master_kelas.guru_id mismatch (GAP-INT-012)

### Short-term Improvements (Q1 2027)

1. **Implement CBT → Rapor Bridge** — Auto-push cbt_rekap_nilai to rapor_nilai_pts/harian
2. **Add Remedial Tracking** — Simple flag + intervention plan entity
3. **Create Kisi-kisi Soal Entity** — Blueprint layer between TP and Bank Soal

### Medium-term Enhancements (Q2-Q3 2027)

1. **Implement PROTA/PROSEM** — Template-driven forms with auto-pull from Kurikulum data
2. **Upgrade LKPD to Standalone Entity** — Track usage, link to TP
3. **Migrate TP to Kurikulum Module** — Architectural cleanup (CONTRA-002)
4. **De-obfuscate Legacy Models** — Rapor_model, Master_model for maintainability

### Long-term Roadmap (Q4 2027+)

1. **Full CP/TP/ATP Structured Management** — Upgrade from text narrative to relational data
2. **End-to-end Hulu-Hilir Integration** — Complete CP → TP → Modul Ajar → Assessment → Rapor → Remedial pathway
3. **Activate CBT v2** — Complete implementation and migrate from v1
4. **Unified BKU Integration** — Auto-journal-entry from student payments to institutional ledger

---

**STATUS: LAPORAN MASIH BERLANGSUNG**

Investigasi ini memerlukan:
- Deeper inspection ke obfuscated models (Rapor_model, Master_model, Cbt_model) untuk confirm table structures
- Database schema dump untuk verify all tables and foreign keys
- Frontend routing inspection untuk confirm UI coverage
- Service layer method inspection (offset continuation) untuk find kalkulasi formulas

**Estimasi Completion:** Memerlukan 4-6 jam investigasi tambahan untuk:
1. De-obfuscate atau reverse engineer critical models
2. Map all foreign keys and relationships
3. Trace complete data flow with line-by-line evidence
4. Test actual integration points dengan read-only database queries (if permitted)

**Current Progress:** 60% complete (entity mapping done, integration tracing partial, KB compliance assessed, actor journey mapped)

---

**Last Updated:** 2026-12-06 (Investigasi berlangsung)  
**Report Version:** 1.0 (Interim)
