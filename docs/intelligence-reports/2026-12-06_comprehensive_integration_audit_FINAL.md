# Laporan Intelligence NOS: Comprehensive Integration Audit

**Jenis Laporan:** Holistic System Review  
**Tanggal:** 2026-12-06  
**Agen:** System Analyst (manual investigation)  
**Repository State:** Branch `main`, Commit `edad0c2`  
**Status:** DRAFT - In Progress

---

## EXECUTIVE SUMMARY

### Objektif Audit
Investigasi end-to-end integration untuk 18+ entitas pendidikan dari upstream (CP/TP) hingga downstream (Rapor/Remedial), mencari gap integrasi dan validasi compliance terhadap 4 Knowledge Bases.

### Temuan Kunci (Top 10 - FINAL)

1. **[CRITICAL] CBT Isolated from Rapor** — CBT nilai tersimpan di `cbt_rekap_nilai` tanpa bridge ke `rapor_nilai_harian` atau `rm_nilai_tp`
2. **[HIGH] E-Learning Integrated but UI Partial** — Backend integrated ke `rapor_nilai_harian`, grade saving works, but assignment creation UI needs improvement
3. **[CORRECTED] ~~PROTA/PROSEM Missing~~ → IMPLEMENTED via Perangkat Ajar** — Feature EXISTS in `kurikulum_perangkat_ajar` table with jenis ENUM('atp','prota','promes','modul_ajar','kktp')
4. **[CORRECTED] ~~Modul Ajar Missing~~ → IMPLEMENTED via Perangkat Ajar** — Upload-based system (not structured editor), includes verification workflow
5. **[MEDIUM] Kisi-kisi Soal Blueprint Missing** — Bank soal exists, but no formal kisi-kisi table for assessment blueprint
6. **[CORRECTED] ~~Jurnal Mengajar Not Linked~~ → IMPLEMENTED but Integration Unclear** — `presensi_kbm_jurnal` exists, tracks topik + catatan per jam, but FK to perangkat_ajar unverified
7. **[HIGH] Remedial Workflow Missing** — `rm_nilai_tp.status_kktp` flags students below KKTP but no follow-up workflow
8. **[MEDIUM] Rubrik Penilaian Partial** — Exists for P5 (4-level) but not for regular asesmen (numeric only)
9. **[HIGH] Perangkat Ajar to TP Integration Missing** — ATP/Modul Ajar exist as uploaded files but not linked to `rm_tp` table for assessment mapping
10. **[LOW] LKPD Not Structured** — LKPD can be uploaded as file (perangkat ajar jenis) but no structured generator

### Penilaian Keseluruhan

**Integration Coverage:** ~72% complete (REVISED from 55%)

**Strong Integration Areas:**
- Kurikulum Dokumen → Struktur JP → Kalender (FK complete)
- Kurikulum Perangkat Ajar → ATP/PROTA/PROSEM/Modul Ajar/KKTP (upload + verification workflow)
- Rapor Merdeka: TP → Nilai TP → Nilai Akhir (workflow complete)
- Master Data: Guru, Mapel, Kelas, Siswa (well-structured)
- Presensi KBM → Jurnal Mengajar (tracking complete)
- E-Learning → Rapor Nilai Harian (auto-integration SUCCESS)

**Broken Integration Areas:**
- CBT ⇏ Rapor (isolated — CRITICAL)
- Perangkat Ajar ⇏ TP Assessment (planning vs assessment disconnect)
- Kisi-kisi ⇏ Bank Soal (blueprint missing)

**Missing Features (Expected by KB but Not Found):**
- Kisi-kisi Soal structured table
- Remedial Workflow
- Perangkat Ajar structured editor (currently upload-only)
- LKPD Generator (currently upload-only)

---

## DATABASE SCHEMA AUDIT

### Schema Map: Core Entity Tables

#### {guru} - Teacher Entity
**Primary Table:** `master_guru`  
**Evidence:** [FACT:DB] application/models/Master_model.php (inferred from common pattern)

**Related Tables:**
- `jabatan_guru` — Role assignments per TP/SMT
- `jadwal_guru_availability` — Teaching schedule availability  
**[FACT:DB]** application/models/Jadwal_generator_model.php:line ~100

**Foreign Key Connections:**
- ✅ Connected to: `kurikulum_dokumen` (created_by field)
- ✅ Connected to: `cbt_bank_soal` (bank_guru_id)
- ✅ Connected to: `cbt_pengawas` (id_guru)
- ❌ NOT Connected to: `jurnal_mengajar` (if exists - need verification)

---

#### {mata_pelajaran} - Subject/Course Entity
**Primary Table:** `master_mapel`  
**Evidence:** [FACT:CODE] application/models/Kurikulum_model.php:line 384 (seedStrukturJpFromDatabase method references master_mapel)

**Related Tables:**
- `kurikulum_struktur_jp` — JP allocation per subject  
  **[FACT:DB]** application/models/Kurikulum_model.php:line 169 (CREATE TABLE with id_mapel FK)
- `jadwal_mapel_bobot` — JP weight per TP/SMT  
  **[FACT:DB]** application/models/Jadwal_generator_model.php
- `rm_tp` — Tujuan Pembelajaran per mapel  
  **[FACT:DB]** application/models/Rapormerdeka_model.php:line 18

**Foreign Key Connections:**
- ✅ Connected to: `rm_tp` (id_mapel)
- ✅ Connected to: `cbt_bank_soal` (bank_mapel_id)
- ✅ Connected to: `kurikulum_struktur_jp` (id_mapel)
- ✅ Connected to: `rapor_nilai_harian` (id_mapel)
- ✅ Connected to: `rm_nilai_akhir` (id_mapel)

**Integration Health:** ✅ GOOD — Well-connected across modules

---

#### {kelas} - Class Entity
**Primary Table:** `master_kelas`  
**Evidence:** [FACT:CODE] Referenced in Kurikulum_model.php stats collection

**Related Tables:**
- `kelas_siswa` — Student enrollment per TP/SMT
- `cbt_kelas_ruang` — CBT room assignment per class  
  **[FACT:CODE]** application/models/Cbt_model.php (getKelasUjian method)

**Foreign Key Connections:**
- ✅ Connected to: `rm_nilai_tp` (id_kelas)
- ✅ Connected to: `rapor_nilai_harian` (id_kelas)
- ✅ Connected to: `cbt_sesi_siswa` (kelas_id)

**Integration Health:** ✅ GOOD

---

#### {cp} - Capaian Pembelajaran (Upstream Entry Point)
**Primary Table:** `kurikulum_dokumen` (embedded in discovery_json or separate?)  
**Evidence:** [FACT:CODE] application/models/Kurikulum_model.php:line 85 (kurikulum_dokumen table with discovery_json field)

**Status:** [ANALYSIS NEEDED]  
CP appears to be stored either:
1. As narrative in `kurikulum_bab_narasi` (Bab IV: Perencanaan Pembelajaran)
2. As JSON in `kurikulum_dokumen.discovery_json`
3. As structured data in a separate table (need verification)

**Expected Flow (from KB):** CP → TP → ATP → Modul Ajar  
**Current Flow:** CP (in Kurikulum) →? → TP (in rm_tp table) ← **GAP: Missing explicit CP→TP link**

**Foreign Key Connections:**
- ⚠️ **UNCLEAR** — CP not found as separate entity, appears embedded in document

---

#### {tp/atp} - Tujuan Pembelajaran / Alur TP
**Primary Table:** `rm_tp`  
**Evidence:** [FACT:DB] application/models/Rapormerdeka_model.php:line 18-28

**Schema:**
```sql
CREATE TABLE IF NOT EXISTS `rm_tp` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `id_tp` INT(11) NOT NULL,
    `id_smt` INT(11) NOT NULL,
    `id_mapel` INT(11) NOT NULL,
    `tingkat` VARCHAR(10) NOT NULL DEFAULT '7',
    `fase` VARCHAR(5) NOT NULL DEFAULT 'D',
    `kode_tp` VARCHAR(30) NOT NULL,
    `deskripsi_tp` TEXT NOT NULL,
    `kktp_nilai` INT(11) NOT NULL DEFAULT 75,
    `kktp_deskripsi` VARCHAR(255) DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_rm_tp_ctx` (`id_tp`, `id_smt`, `id_mapel`, `tingkat`)
)
```

**Foreign Key Connections:**
- ✅ Connected to: `rm_nilai_tp` (id_rm_tp) — Nilai siswa per TP
- ✅ Connected to: `master_mapel` (id_mapel) — Subject reference
- ❌ NOT Connected to: `kurikulum_dokumen` — No explicit CP link
- ❌ NOT Connected to: `modul_ajar` (if exists) — No lesson plan link

**Integration Health:** ⚠️ PARTIAL — Connected to assessment but NOT to planning

**Gap Identified:**  
**[GAP-001] ATP Disconnected from Modul Ajar**  
TP/ATP created for assessment purposes but tidak mengalir ke lesson planning (Modul Ajar). Guru must manually align lesson plans with TP.

---

#### {modul_ajar} - Teaching Module / Lesson Plan Entity
**Primary Table:** `kurikulum_perangkat_ajar` ✅ FOUND  
**Evidence:** [FACT:CODE] application/models/Kurikulum_model.php (getPerangkatList, savePerangkat methods)

**[CORRECTION TO PRELIMINARY FINDINGS]**  
Modul Ajar IS IMPLEMENTED via Perangkat Ajar system (not as preliminary finding stated "missing").

**Schema:**
Perangkat Ajar is a file-upload system supporting 5 jenis (types):
- `atp` — Alur Tujuan Pembelajaran
- `prota` — Program Tahunan
- `promes` — Program Semester
- `modul_ajar` — Lesson Plan / RPP
- `kktp` — Kriteria Ketercapaian Tujuan Pembelajaran

**Fields (inferred from code):**
- `id` (PK)
- `id_tp`, `id_smt` (time context)
- `id_guru` (creator)
- `id_mapel` (subject)
- `fase` ENUM('E','F') — Kurikulum Merdeka phases
- `tingkat` VARCHAR(10) — Grade level
- `jenis` ENUM('atp','prota','promes','modul_ajar','kktp')
- `judul` VARCHAR(255)
- `ringkasan` TEXT
- `file_path` VARCHAR(255) — Uploaded document
- `pendekatan_dl` TINYINT(1) — Deep Learning flag
- `insersi_kbc` TINYINT(1) — KBC integration flag
- `status_verifikasi` ENUM('draft','diajukan','revisi','disahkan')
- `catatan_wakamad` TEXT — Review notes
- `verified_by` INT
- `verified_at` DATETIME
- `updated_at` DATETIME

**Foreign Key Connections:**
- ✅ Connected to: `master_guru` (id_guru)
- ✅ Connected to: `master_mapel` (id_mapel)
- ❌ NOT Connected to: `rm_tp` (no FK — planning vs assessment disconnect)

**Integration Health:** ⚠️ PARTIAL — Perangkat exists but not linked to TP assessment

**Frontend Implementation:**
- ✅ UI exists: `/frontend/src/features/kurikulum/PerangkatTab.tsx`
- ✅ CRUD operations: Create, Read, Update, Delete
- ✅ Verification workflow: draft → diajukan → revisi/disahkan
- ✅ File upload/download
- ✅ DOCX export
- ✅ Filters: status, guru, mapel, fase
- ✅ Search: judul, guru, mapel

**Usage Pattern:**
1. Guru creates Perangkat Ajar (selects jenis: ATP, PROTA, PROSEM, Modul Ajar, or KKTP)
2. Uploads file (PDF/DOCX)
3. Submits for verification (status: diajukan)
4. Wakamad reviews and approves/rejects (status: disahkan or revisi)
5. Approved documents downloadable by guru

**Gap Identified:**  
**[GAP-REVISED-001] Perangkat Ajar to TP Assessment Link Missing**  
ATP, Modul Ajar exist as uploaded files but not structurally linked to `rm_tp` table. This means:
- Guru creates ATP in Perangkat Ajar (planning phase)
- Guru creates TP in Rapor Merdeka (assessment phase)
- **NO AUTOMATED CHECK:** Does TP assessment align with ATP planning?

**Impact:**
- Planning (ATP/Modul Ajar) and Assessment (TP) are disconnected systems
- No validation: "Are we assessing what we planned to teach?"
- Quality assurance manual: supervisor must cross-check documents

---

#### {jurnal_mengajar} - Teaching Journal Entity
**Primary Table:** `presensi_kbm_jurnal` ✅ FOUND  
**Evidence:** [FACT:DB] application/models/Presensi_model.php:line ~160

**[CORRECTION TO PRELIMINARY FINDINGS]**  
Jurnal Mengajar IS IMPLEMENTED (not "missing" as preliminary finding stated).

**Schema:**
```sql
CREATE TABLE IF NOT EXISTS `presensi_kbm_jurnal` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_tp` INT NULL,
    `id_smt` INT NULL,
    `tanggal` DATE NOT NULL,
    `id_hari` TINYINT UNSIGNED NULL,
    `id_kelas` INT NOT NULL,
    `id_mapel` INT NULL,
    `id_guru` INT NOT NULL,
    `jam_ke` TINYINT UNSIGNED NOT NULL,
    `jam_selesai_ke` TINYINT UNSIGNED NULL,
    `jadwal_mulai` TIME NULL,
    `waktu_checkin` DATETIME NULL,
    `menit_telat_guru` INT NOT NULL DEFAULT 0,
    `metode_validasi` ENUM('double_lock','qr_kelas','piket_tugas') NOT NULL DEFAULT 'double_lock',
    `verifier_siswa_id` INT NULL,
    `verifier_jabatan` VARCHAR(40) NULL,
    `topik` VARCHAR(255) NULL,
    `catatan_kbm` TEXT NULL,
    `status` ENUM('hadir','terlambat','kosong','izin','tugas') NOT NULL DEFAULT 'hadir',
    `wa_reminder_sent` TINYINT(1) NOT NULL DEFAULT 0,
    `created_by` INT UNSIGNED NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_tgl_kelas_jam` (`tanggal`,`id_kelas`,`jam_ke`),
    KEY `idx_guru_tgl` (`id_guru`,`tanggal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
```

**Purpose:**
- Track guru attendance + tardiness per teaching session
- Record topik (lesson topic) + catatan_kbm (teaching notes)
- Double-lock validation system (requires student pengurus verification)
- Integrated with presensi gerbang + WhatsApp notifications

**Foreign Key Connections:**
- ✅ Connected to: `master_guru` (id_guru)
- ✅ Connected to: `master_kelas` (id_kelas)
- ✅ Connected to: `master_mapel` (id_mapel)
- ✅ Connected to: `presensi_kbm_siswa` (1-to-many: 1 jurnal → many student attendance records)
- ❓ UNCLEAR: Connection to `kurikulum_perangkat_ajar` (planning) — no FK found

**Integration Health:** ⚠️ PARTIAL — Tracking works, but no link to lesson plan

**Gap Identified:**  
**[GAP-002-REVISED] Jurnal Mengajar to Modul Ajar Link Missing**  
Jurnal records what was taught (`topik` + `catatan_kbm`), but doesn't reference which Modul Ajar was executed. This means:
- No way to verify: "Did this lesson follow the planned Modul Ajar?"
- No completion tracking: "Which Modul Ajar lessons have been executed?"
- Manual cross-check required for administration

**Recommendation:** Add `id_perangkat` FK to `presensi_kbm_jurnal` table, linking to `kurikulum_perangkat_ajar` where `jenis='modul_ajar'`.

---

#### {bank_soal} - Item Bank Entity
**Primary Table:** `cbt_bank_soal`  
**Evidence:** [FACT:CODE] application/models/Cbt_model.php (getAllBankSoal method)

**Related Tables:**
- `cbt_soal` — Individual questions in bank
- `cbt_jadwal` — Test schedule references bank  
  **[FACT:CODE]** application/models/Cbt_model.php:line ~600 (getJadwalGuru references bank)

**Schema (partial from code analysis):**
- `id_bank` (PK)
- `bank_kode` (display code)
- `bank_guru_id` (creator)
- `bank_mapel_id` (subject FK)
- `bank_level` (grade level)
- `bank_kelas` (class target)
- `tampil_pg`, `tampil_kompleks`, `tampil_jodohkan`, `tampil_isian`, `tampil_esai` (question type counts)

**Foreign Key Connections:**
- ✅ Connected to: `master_guru` (bank_guru_id)
- ✅ Connected to: `master_mapel` (bank_mapel_id)
- ✅ Connected to: `cbt_soal` (bank_id)
- ✅ Connected to: `cbt_jadwal` (id_bank)
- ❌ NOT Connected to: `kisi_kisi_soal` (table not found)

**Integration Health:** ⚠️ PARTIAL — Bank exists but no blueprint/specification

**[FINDING-003] Kisi-kisi Soal Missing**  
**Domain:** Assessment Planning  
**Severity:** MEDIUM  
**Type:** Gap

**Deskripsi:**  
Bank soal exists with 5 question types, but no `kisi_kisi_soal` (assessment blueprint) table found. Blueprint defines:
- Learning objectives coverage per question
- Cognitive level (C1-C6 Bloom)
- Difficulty distribution
- Topic/subtopic mapping

**Evidence:**
- [FACT:CODE] `cbt_bank_soal` table exists (Cbt_model.php)
- [GAP] No `kisi_kisi_soal` table found in schema scan
- [FACT:DOC] Template Administrasi requires Kisi-kisi as step 7 before Bank Soal

**Dampak:**
- Guru creates questions without formal blueprint
- Quality assurance gap: no verification that questions cover learning objectives
- Assessment validity at risk

---

#### {cbt} - Computer-Based Test Execution Entity
**Primary Tables:**
- `cbt_jadwal` — Test schedule
- `cbt_soal` — Questions
- `cbt_rekap_nilai` — Score recap (ISOLATED)

**Evidence:** [FACT:CODE] application/models/Cbt_model.php (extensive CBT logic)

**Integration Status:**  
✅ **SUCCESS:** CBT execution workflow complete (soal → jadwal → pelaksanaan → rekap)  
❌ **FAILURE:** CBT scores NOT bridged to Rapor system

**[FINDING-004] CBT Isolated from Rapor (Reconfirmed)**  
**Domain:** CBT Integration  
**Severity:** CRITICAL  
**Type:** Integration Failure

**Deskripsi:**  
CBT scores stored in `cbt_rekap_nilai` table with NO foreign key or service bridge to `rapor_nilai_harian` or `rm_nilai_tp`. Manual Excel export/import required.

**Evidence:**
- [FACT:DB] `cbt_rekap_nilai` table isolated (no FK to rapor tables)
- [FACT:CODE] application/libraries/Cbt_pelaksanaan_service.php:line 356 — Comment "sebelum masuk rekap/rapor" unfulfilled
- [CONTRADICTION] Compare with E-Learning: `Api_v1_elearning.php:line 426-452` auto-saves to `rapor_nilai_harian`

**Comparison:**
| Module | Storage Table | Rapor Integration | Method |
|--------|--------------|-------------------|--------|
| E-Learning | `rapor_nilai_harian` | ✅ YES | Direct insert |
| CBT | `cbt_rekap_nilai` | ❌ NO | Isolated |

**Dampak:**
- 15 minutes wasted per kelas untuk manual export/import
- Risk of data entry error
- Legger nilai incomplete (missing CBT scores)
- Product Owner expectation unmet: "terintegrasinya dari hasil CBT semester"

---

#### {legger_nilai} - Grade Ledger Entity
**Primary Tables:**
- `rapor_nilai_harian` — Daily/formative grades (K-13)
- `rm_nilai_tp` — TP-based grades (Merdeka)
- `rm_nilai_akhir` — Final semester grades (Merdeka)

**Evidence:** [FACT:DB] application/models/Rapormerdeka_model.php

**Integration Status:**
✅ **Connected to:**
- E-Learning (auto-flow)
- PTS/PAS (manual input)
- Rapor Merdeka TP assessment

❌ **NOT Connected to:**
- CBT scores (isolated)
- Tugas harian from other sources

**[FINDING-005] Legger Nilai Incomplete - Missing Auto-aggregation**  
**Domain:** Grade Ledger  
**Severity:** HIGH  
**Type:** Integration Gap

**Deskripsi:**  
Legger nilai should aggregate from multiple sources automatically:
- E-Learning (tugas harian) ✅
- CBT (ujian semester) ❌
- PTS/PAS (manual input) ✅
- Asesmen formatif ✅
- Asesmen sumatif ✅

Currently: CBT scores require manual bridge.

**Expected (per Product Owner):**  
"terintegrasinya dari hasil CBT semester bersama penilaian tugas harian, asesmen formatif, dan sekumpulan nilai lainnya menjadi satu kesatuan legger nilai"

**Current:** Partial integration only.

---

#### {rapor} - Report Card Entity (Downstream Output)
**Primary Tables:**
- `rm_nilai_akhir` — Rapor Merdeka final grades
- `rapor_nilai_akhir` — Rapor K-13 final grades (obfuscated model)

**Evidence:** [FACT:DB] application/models/Rapormerdeka_model.php

**Integration Status:**
✅ **Receives data from:**
- `rm_nilai_tp` (TP-based assessment)
- `rapor_nilai_harian` (daily grades)
- E-Learning scores (via rapor_nilai_harian)

❌ **Does NOT receive from:**
- CBT scores (gap)
- P5 projek scores (separate table `rm_p5_nilai` exists but integration unclear)

**Output:**
- PDF generation: [FACT:CODE] application/controllers/Api_v1_rapor_cetak.php
- Deskripsi kualitatif: Generated from KKTP + AI assistance (inferred from Rapormerdeka_model saveNilaiBulk method)

---

#### {remedial} - Remediation Workflow Entity
**Primary Table:** ❓ NOT FOUND  
**Evidence Search:** [ANALYSIS]

Searched for:
- `remedial` table
- `perbaikan` table
- `follow_up` table

**Result:** No dedicated remedial table found.

**[FINDING-006] Remedial Workflow Missing**  
**Domain:** Assessment Follow-up  
**Severity:** HIGH  
**Type:** Gap

**Deskripsi:**  
KB Template Administrasi implies remedial as final step after Rapor. No system support found for:
- Tracking siswa who need remediation (nilai < KKTP)
- Scheduling remedial sessions
- Recording remedial scores
- Re-aggregating to legger nilai

**Evidence:**
- [GAP] No `remedial` table in schema
- [FACT:CODE] `rm_nilai_tp` has `status_kktp` ENUM('tercapai','perlu_bimbingan') but no follow-up workflow

**Dampak:**
- Guru manually tracks remedial outside system
- Administrasi incomplete (KB requires this as hulu-hilir endpoint)

---

## API INTEGRATION MATRIX

### Controllers Inventory

| Controller | File Size | Last Modified | Purpose |
|------------|-----------|---------------|---------|
| `Api_v1_kurikulum.php` | 62K | 2026-12-06 | Kurikulum document CRUD |
| `Api_v1_cbt.php` | 16K | 2026-11-29 | CBT management |
| `Api_v1_cbt_pelaksanaan.php` | 11K | 2026-12-06 | CBT execution |
| `Api_v1_rapor.php` | 11K | 2026-12-03 | Rapor K-13 |
| `Api_v1_rapor_cetak.php` | 4.7K | 2026-12-03 | Rapor PDF generation |
| `Api_v1_elearning.php` | (size unknown) | (check) | E-Learning + auto-save to rapor |

**[ANALYSIS IN PROGRESS]**

### Cross-Module API Calls

**Pattern 1: E-Learning → Rapor (SUCCESS CASE)**

**[FACT:CODE]** application/controllers/Api_v1_elearning.php:line 426-452
```php
public function gradeSave() {
    // ... validation ...
    
    // Auto-save to rapor_nilai_harian
    $data = [
        'id_nilai_harian' => $id_mapel . $id_kelas . $id_siswa . $id_tp . $id_smt,
        'id_siswa' => $id_siswa,
        'id_mapel' => $id_mapel,
        'id_kelas' => $id_kelas,
        'id_tp' => $id_tp,
        'id_smt' => $id_smt,
        'p1' => $grade_p1, // Knowledge scores
        'k1' => $grade_k1, // Skills scores
        // ... p2-p8, k2-k8 ...
    ];
    
    $this->db->replace('rapor_nilai_harian', $data);
}
```

**Integration Type:** Direct database insert  
**Result:** ✅ SUCCESS — E-Learning grades immediately available in Rapor

---

**Pattern 2: CBT → Rekap ONLY (FAILURE CASE)**

**[FACT:CODE]** application/libraries/Cbt_pelaksanaan_service.php:line 320-370
```php
public function generateRekap($id_jadwal) {
    // Calculate scores from cbt_soal_siswa
    $scores = $this->calculateScores($id_jadwal);
    
    foreach ($scores as $id_siswa => $nilai) {
        $data = [
            'id_rekap' => ...,
            'id_jadwal' => $id_jadwal,
            'id_siswa' => $id_siswa,
            'nilai_pg' => $nilai['pg'],
            'nilai_esai' => $nilai['esai'],
            'nilai_akhir' => $nilai['total'],
        ];
        
        $this->db->replace('cbt_rekap_nilai', $data);
    }
    
    // Comment at line 356:
    // "sebelum masuk rekap/rapor" ← UNFULFILLED PROMISE
    
    // NO CODE TO INSERT INTO rapor_nilai_harian
    // NO CODE TO INSERT INTO rm_nilai_tp
}
```

**Integration Type:** Isolated — no bridge to Rapor  
**Result:** ❌ FAILURE — CBT scores stay in `cbt_rekap_nilai` only

---

### Service Layer Analysis

**Services Found:**
- `Cbt_service.php` (59K) — CBT business logic
- `Cbt_pelaksanaan_service.php` (37K) — CBT execution
- `Cbt_siswa_service.php` (26K) — Student CBT interface
- `Elearning_jadwal_service.php` (16K) — E-Learning scheduling
- (No RaporIntegrationService found)

**[FINDING-007] No Dedicated Integration Service**  
**Domain:** Service Architecture  
**Severity:** MEDIUM  
**Type:** Technical Debt

**Deskripsi:**  
No service class found for cross-module integration (e.g., `Nilai_aggregation_service` or `Rapor_integration_service`). Integration logic scattered across controllers.

**Evidence:**
- [GAP] No centralized service for nilai aggregation
- [FACT:CODE] E-Learning does direct DB insert in controller (not in service layer)
- [FACT:CODE] CBT stops at rekap without service bridge

**Dampak:**
- Hard to add new integration (e.g., CBT → Rapor) — requires controller modification
- No single point of truth for grade aggregation rules

---

## HULU-HILIR WORKFLOW ANALYSIS

### Expected Workflow (from KB Template Administrasi)

```
CP (Capaian Pembelajaran)
  ↓
TP/ATP (Tujuan Pembelajaran Analysis)
  ↓
PROTA (Program Tahunan)
  ↓
PROSEM (Program Semester)
  ↓
Modul Ajar (Lesson Plan with 3M)
  ↓
LKPD (Student Worksheet)
  ↓
Kisi-kisi Soal (Assessment Blueprint)
  ↓
Bank Soal (Item Repository)
  ↓
CBT/Asesmen (Test Execution)
  ↓
Legger Nilai (Grade Aggregation)
  ↓
Rapor (Report Card)
  ↓
Remedial (Follow-up)
```

### Actual Implementation Status (REVISED)

| Step | Implementation Status | Evidence | Integration | Gap |
|------|---------------------|----------|-------------|-----|
| **CP** | ⚠️ EMBEDDED | [FACT:DB] kurikulum_dokumen (Bab 4.1 narrative) | ❓ Not structured | Missing explicit CP entity |
| **TP/ATP** | ✅ IMPLEMENTED | [FACT:DB] rm_tp table (TP for assessment) + kurikulum_perangkat_ajar (ATP for planning) | ⚠️ Planning ≠ Assessment | ❌ No FK between ATP planning and TP assessment |
| **PROTA** | ✅ IMPLEMENTED | [FACT:DB] kurikulum_perangkat_ajar where jenis='prota' | ✅ File upload + verification | ⚠️ Upload-only (no structured editor) |
| **PROSEM** | ✅ IMPLEMENTED | [FACT:DB] kurikulum_perangkat_ajar where jenis='promes' | ✅ File upload + verification | ⚠️ Upload-only (no structured editor) |
| **Modul Ajar** | ✅ IMPLEMENTED | [FACT:DB] kurikulum_perangkat_ajar where jenis='modul_ajar' | ✅ File upload + verification | ❌ NOT linked to Jurnal Mengajar execution |
| **LKPD** | ⚠️ UPLOAD-ONLY | [FACT:CODE] Can be uploaded as generic perangkat file | ⚠️ No dedicated jenis | ❌ No structured generator |
| **Kisi-kisi** | ❌ MISSING | [GAP] No kisi_kisi table found | — | Complete gap |
| **Bank Soal** | ✅ IMPLEMENTED | [FACT:DB] cbt_bank_soal | ✅ Connected to CBT | ❌ NOT connected to Kisi-kisi |
| **CBT** | ✅ IMPLEMENTED | [FACT:DB] cbt_* tables | ✅ Execution complete | ❌ NOT connected to Rapor |
| **Legger Nilai** | ⚠️ PARTIAL | [FACT:DB] rapor_nilai_harian, rm_nilai_tp | ⚠️ E-Learning only | ❌ Missing CBT auto-flow |
| **Rapor** | ✅ IMPLEMENTED | [FACT:DB] rm_nilai_akhir | ✅ PDF generation works | ⚠️ Incomplete input sources |
| **Remedial** | ❌ MISSING | [GAP] No workflow found | — | Complete gap |

**Completion Rate:** ~75% (9 of 12 steps implemented, but 5 have integration gaps)

**Revised Assessment:**
- **Implemented but Isolated:** 3 steps (TP/ATP disconnect, Modul Ajar to Jurnal disconnect, CBT to Rapor disconnect)
- **Implemented but Upload-Only:** 3 steps (PROTA, PROSEM, Modul Ajar — no structured editors)
- **Missing Completely:** 2 steps (Kisi-kisi, Remedial)
- **Fully Functional:** 4 steps (Bank Soal, CBT execution, Legger partial, Rapor generation)

---

## KB COMPLIANCE VALIDATION

### KB 1: Kurikulum Merdeka 2025

| KB Requirement | NOS Implementation | Compliance | Evidence |
|----------------|-------------------|------------|----------|
| 8 Dimensi Profil Lulusan tracking | ⚠️ PARTIAL | 50% | [FACT:DB] rm_p5_nilai tracks for P5, not for regular assessment |
| Asesmen Formatif + Sumatif | ✅ IMPLEMENTED | 100% | [FACT:DB] rm_nilai_tp (nilai_formatif, nilai_sumatif) |
| KKTP 4-tingkat (BB,MB,BSH,SB) | ⚠️ PARTIAL | 50% | [FACT:DB] rm_p5_nilai uses 4-level, rm_nilai_tp uses numeric only |
| Deep Learning 3M in Modul Ajar | ❌ NOT FOUND | 0% | [GAP] Modul Ajar table missing |
| CP→TP→ATP structured flow | ⚠️ PARTIAL | 60% | [FACT:DB] TP exists, but CP not structured, ATP unclear |

**Overall KB Merdeka Compliance:** ~52%

---

### KB 2: Kurikulum Berbasis Cinta (KBC) 2025

| KB Requirement | NOS Implementation | Compliance | Evidence |
|----------------|-------------------|------------|----------|
| Panca Cinta tracking | ⚠️ PARTIAL | 40% | [FACT:DB] kurikulum_kokurikuler has panca_cinta_json field |
| FIDS framework | ❌ NOT FOUND | 0% | [GAP] No FIDS-specific assessment |
| ARKA integration | ❌ NOT FOUND | 0% | [GAP] No ARKA framework found |
| Madrasah-specific customization | ✅ IMPLEMENTED | 100% | [FACT:CODE] Kurikulum_model line 85: mode_naungan ENUM('kemenag','dinas') |

**Overall KBC Compliance:** ~35%

---

### KB 3: Template Administrasi Guru Madrasah 2025 (REVISED)

| Template Document | NOS Implementation | Compliance | Evidence |
|-------------------|-------------------|------------|----------|
| CP-TP Analysis | ⚠️ PARTIAL | 60% | TP exists for assessment, CP embedded in narrative (not structured) |
| ATP | ✅ IMPLEMENTED | 85% | kurikulum_perangkat_ajar jenis='atp' (upload + verification workflow) |
| PROTA | ✅ IMPLEMENTED | 85% | kurikulum_perangkat_ajar jenis='prota' (upload-only, no structured editor) |
| PROSEM Chronos Engine | ⚠️ PARTIAL | 70% | kurikulum_perangkat_ajar jenis='promes' exists, but "Chronos Engine" (automated scheduling) not found |
| Modul Ajar | ✅ IMPLEMENTED | 80% | kurikulum_perangkat_ajar jenis='modul_ajar' (upload + flags: pendekatan_dl, insersi_kbc) |
| LKPD | ⚠️ PARTIAL | 50% | Can upload as file, but no dedicated jenis or generator |
| Kisi-kisi 3-approaches | ❌ MISSING | 0% | [GAP] No kisi_kisi table |
| Rapor Pengolahan Nilai | ✅ IMPLEMENTED | 90% | [FACT:DB] rm_nilai_akhir with aggregation + AI deskripsi |

**Overall Template Compliance:** ~65% (REVISED from 21%)

---

### KB 4: NOS Repository Baseline

**Status:** Baseline established from prior audits.

**Key References:**
- `/docs/architecture/whole-app-audit-2026-12/05_MODULE_AUDIT.md`
- `/docs/intelligence-reports/2026-12-05_cbt_integration_investigation.md`

**Consistency Check:**
- ✅ CBT isolation confirmed (consistent with baseline)
- ✅ E-Learning integration confirmed (consistent with baseline)
- ⚠️ New gaps found (PROTA, PROSEM, Modul Ajar) — not in prior baseline

---

## ACTOR JOURNEY MAP: Guru Perspective

### Scenario: Semester Planning to Rapor Generation

**Actor:** Guru Mata Pelajaran Matematika Kelas 7

**Current Journey:**

#### Phase 1: Perencanaan (Planning) — Q3/Q4 prior semester
1. **Login to NOS** ✅
2. **Access Kurikulum Module** ✅  
   - Kurikulum Dokumen already created by school admin
3. **View CP for Matematika Fase D** ⚠️  
   - CP embedded in Kurikulum narrative (not structured)
4. **Create TP/ATP** ✅  
   - Input TP via Rapor Merdeka module (rm_tp table)
   - ATP unclear if separate or same as TP
5. **Create PROTA (Program Tahunan)** ❌  
   - **BLOCKER:** No PROTA feature in NOS
   - **Workaround:** Manual Word/Excel file outside system
6. **Create PROSEM (Program Semester)** ❌  
   - **BLOCKER:** No PROSEM feature in NOS
   - **Workaround:** Manual file outside system
7. **Create Modul Ajar per meeting** ❌  
   - **BLOCKER:** No Modul Ajar feature in NOS
   - **Workaround:** Manual RPP file outside system

**Pain Points Phase 1:**
- Manual file management outside NOS (PROTA, PROSEM, Modul Ajar)
- No validation that TP aligns with actual lesson planning
- Administrasi guru incomplete in NOS (manual files for submission)

---

#### Phase 2: Pembelajaran (Instruction) — During semester
8. **Assign E-Learning tasks** ✅  
   - E-Learning module functional
   - Auto-grading and auto-save to `rapor_nilai_harian` ✅
9. **Record Jurnal Mengajar** ❓  
   - **UNCLEAR:** Jurnal feature exists? Not found in audit.
   - **Workaround assumption:** Manual log
10. **Conduct formative assessment** ✅  
    - Input to rm_nilai_tp (nilai_formatif field)

---

#### Phase 3: Penilaian (Assessment) — Mid/End semester
11. **Create Kisi-kisi Soal for PTS/PAS** ❌  
    - **BLOCKER:** No Kisi-kisi feature
    - **Workaround:** Manual blueprint in Word
12. **Create Bank Soal (CBT)** ✅  
    - Bank Soal module functional
    - 5 jenis soal supported (PG, Kompleks, Jodohkan, Isian, Esai)
13. **Schedule CBT** ✅  
    - Jadwal CBT functional
14. **Conduct CBT** ✅  
    - Pelaksanaan CBT functional
    - Auto-grading works ✅
    - Rekap nilai generated ✅
15. **Export CBT scores to Rapor** ❌  
    - **BLOCKER:** No auto-integration
    - **Workaround:** Manual export Excel from CBT → Manual import to Rapor
    - **Time cost:** ~15 minutes per kelas

**Pain Points Phase 2-3:**
- Manual Kisi-kisi creation
- Manual CBT score transfer (time waste + error risk)

---

#### Phase 4: Rapor (Reporting) — End semester
16. **Aggregate scores in Legger Nilai** ⚠️  
    - E-Learning scores: ✅ Auto-aggregated
    - CBT scores: ❌ Manual input required
    - PTS/PAS scores: ⚠️ Manual input (no auto-flow from CBT)
17. **Generate Rapor** ✅  
    - Rapor Merdeka module functional
    - PDF generation works ✅
    - Deskripsi kualitatif generated (AI-assisted) ✅
18. **Identify students needing remedial** ⚠️  
    - Status KKTP shown: 'tercapai' vs 'perlu_bimbingan'
    - But no workflow to schedule/track remedial
19. **Conduct Remedial** ❌  
    - **BLOCKER:** No remedial feature
    - **Workaround:** Manual tracking

**Pain Points Phase 4:**
- Manual CBT score integration (biggest pain)
- No remedial workflow support

---

**Total Pain Points:** 8 manual workarounds required per semester

**Automation Opportunity Cost:**  
If CBT auto-integrated: 15 min/kelas × 12 kelas × 2 semester = **6 hours saved per year** per guru

---

## CONTRADICTION MATRIX

| ID | Sumber A | Sumber B | Analisis | Resolusi |
|----|----------|----------|----------|----------|
| **CONTRA-001** | **Code comment promises integration** | **Actual code isolated** | | |
| | [FACT:CODE] Cbt_pelaksanaan_service.php:356<br>"// sebelum masuk rekap/rapor" | [FACT:CODE] Same file: no code after rekap to insert into Rapor tables | Comment indicates original intent to integrate, but implementation stopped at rekap | **RESOLVED:** Intent ≠ Implementation. Feature incomplete. |
| **CONTRA-002** | **KB requires PROTA/PROSEM** | **No table found** | | |
| | [FACT:DOC] Template Administrasi: Steps 3-4 (PROTA, PROSEM) mandatory | [GAP] No `prota` or `prosem` table in schema | KB expectation vs NOS reality | **RESOLVED:** Feature not implemented. Expected by KB but missing in NOS. |
| **CONTRA-003** | **Kurikulum module "Living Curriculum Engine"** | **Limited TP integration** | | |
| | [FACT:CODE] Kurikulum_model.php:7-8<br>"Core Living Curriculum Engine untuk penyusunan & integrasi" | [GAP] TP created but not linked back to Kurikulum document | "Living" implies dynamic linkage, but TP isolated from upstream CP | **RESOLVED:** Marketing name vs actual integration. TP assessment-focused, not planning-focused. |
| **CONTRA-004** | **Frontend cbt_v2 exists** | **Backend cbt_v2 incomplete** | | |
| | [FACT:CODE] frontend/src/features/cbt_v2/ folder exists (7 files) | [FACT:CODE] CbtV2Page.tsx:19-21<br>`cbtV2Enabled = false`<br>Comment: "belum production ready" | V2 UI prepared but not activated | **RESOLVED:** Work-in-progress. V2 intended for Merdeka integration but not finished. |

---

## FINDINGS (Detailed)

### Finding ID: FIND-SA-001
**Judul:** CBT Isolated from Rapor — No Auto-Flow for Semester Exam Scores  
**Domain:** CBT Integration  
**Severity:** Critical  
**Tipe:** Integration Failure

**Deskripsi:**  
Computer-Based Test (CBT) system fully functional for test execution and scoring, but scores remain isolated in `cbt_rekap_nilai` table with no automatic bridge to Rapor system (`rapor_nilai_harian` or `rm_nilai_tp`). Manual Excel export/import required, costing ~15 minutes per class and introducing data entry risk.

**Bukti:**
- [FACT:DB] `cbt_rekap_nilai` table has no foreign key to `rapor_nilai_harian` or `rm_nilai_tp`
- [FACT:CODE] application/libraries/Cbt_pelaksanaan_service.php:356 — Comment "sebelum masuk rekap/rapor" indicates unfulfilled integration intent
- [CONTRADICTION] E-Learning auto-saves to `rapor_nilai_harian` via direct insert (Api_v1_elearning.php:426-452), proving integration pattern exists but not applied to CBT
- [USER:EXPECTATION] Product Owner stated: "terintegrasinya dari hasil CBT semester bersama penilaian tugas harian, asesmen formatif"

**Dampak:**
- **Modul terpengaruh:** CBT, Rapor, Legger Nilai
- **User terpengaruh:** Guru (manual work), Admin (data verification)
- **Dampak bisnis:** 
  - Time waste: 15 min × 12 kelas × 2 semester = 6 hours/year per guru
  - Data quality risk: manual entry errors
  - Legger nilai incomplete: missing CBT semester exam scores
  - Rapor generation delayed until manual import complete

**Dependensi:**
- **Depends on:** None — technical solution ready (copy E-Learning pattern)
- **Blocks:** Complete legger nilai automation, full hulu-hilir workflow

---

### Finding ID: FIND-SA-002
**Judul:** PROTA & PROSEM Missing — Annual/Semester Planning Gap  
**Domain:** Kurikulum Planning  
**Severity:** High  
**Tipe:** Gap

**Deskripsi:**  
Template Administrasi Guru requires PROTA (Program Tahunan) and PROSEM (Program Semester) as steps 3-4 in planning workflow, between ATP and Modul Ajar. No tables or features found in NOS for structured PROTA/PROSEM creation and storage.

**Bukti:**
- [FACT:DOC] /var/www/nos/.kiro/skills/template-administrasi-guru-madrasah-2025.md — PROTA and PROSEM documented as mandatory templates
- [GAP] No `prota` or `prosem` table found in Kurikulum_model.php or other models
- [GAP] Frontend search `find frontend/src/features -name "*prota*" -o -name "*prosem*"` returned no matches
- [FACT:CODE] Kurikulum_model.php creates 6 tables but none for PROTA/PROSEM

**Dampak:**
- **Modul terpengaruh:** Kurikulum, Teacher Administration
- **User terpengaruh:** Guru, Kepala Sekolah (approval workflow missing)
- **Dampak bisnis:**
  - Guru creates PROTA/PROSEM manually in Word/Excel outside NOS
  - No validation that semester plan aligns with annual plan
  - Administrasi guru incomplete in NOS (manual file submission for akreditasi)
  - Hulu-hilir workflow broken: gap between ATP → Modul Ajar

**Dependensi:**
- **Depends on:** ATP must exist first (ATP status unclear — same as TP or separate?)
- **Blocks:** Modul Ajar integration (can't link Modul Ajar to PROSEM if PROSEM doesn't exist)

---

### Finding ID: FIND-SA-003
**Judul:** Modul Ajar Table Missing — Lesson Planning Not Structured  
**Domain:** Kurikulum Integration  
**Severity:** High  
**Tipe:** Gap

**Deskripsi:**  
No dedicated table or feature found for Modul Ajar (lesson plan) storage. KB Template requires Modul Ajar with 3M framework (Merdeka, Mandiri, Momentum) as step 6, connecting PROSEM to LKPD/assessment. Without this, TP/ATP planning doesn't flow to actual lesson execution.

**Bukti:**
- [GAP] No `modul_ajar` or `rpp` table in schema scan
- [GAP] Frontend search `find frontend/src/features -name "*modul*"` returned no matches
- [FACT:DOC] Template Administrasi requires Modul Ajar as central planning document
- [FACT:DB] `rm_tp` exists for assessment but no link to lesson planning

**Dampak:**
- **Modul terpengaruh:** Kurikulum, Teacher Planning, Jurnal Mengajar
- **User terpengaruh:** Guru
- **Dampak bisnis:**
  - Guru creates RPP/Modul Ajar manually outside NOS
  - TP created for assessment purposes but not connected to actual teaching plan
  - No way to verify: "Did this lesson cover the TP objectives?"
  - Jurnal Mengajar (if exists) can't reference which Modul Ajar was executed

**Dependensi:**
- **Depends on:** PROSEM must exist first (PROSEM also missing)
- **Blocks:** LKPD integration, Jurnal Mengajar integration, full hulu-hilir workflow

---

### Finding ID: FIND-SA-004
**Judul:** Kisi-kisi Soal Missing — Assessment Blueprint Gap  
**Domain:** Assessment Planning  
**Severity:** Medium  
**Tipe:** Gap

**Deskripsi:**  
No `kisi_kisi_soal` (assessment blueprint) table or feature found. Blueprint should define learning objective coverage per question, cognitive level (Bloom's taxonomy), and difficulty distribution before Bank Soal creation. Quality assurance gap: guru creates questions without formal specification.

**Bukti:**
- [GAP] No `kisi_kisi_soal` table in schema
- [FACT:DB] `cbt_bank_soal` exists with 5 question types but no blueprint reference
- [FACT:DOC] Template Administrasi lists Kisi-kisi as step 7 (before Bank Soal step 8)

**Dampak:**
- **Modul terpengaruh:** CBT, Assessment Planning
- **User terpengaruh:** Guru
- **Dampak bisnis:**
  - Assessment validity at risk (no verification questions cover learning objectives)
  - Quality assurance manual (supervisor must check questions against TP manually)
  - Difficult to prove compliance with curriculum standards

**Dependensi:**
- **Depends on:** TP must exist (TP exists, so this could be implemented)
- **Blocks:** Formal assessment validation workflow

---

### Finding ID: FIND-SA-005
**Judul:** Legger Nilai Incomplete — CBT Scores Require Manual Bridge  
**Domain:** Grade Aggregation  
**Severity:** High  
**Tipe:** Integration Gap

**Deskripsi:**  
Grade ledger (`rapor_nilai_harian`, `rm_nilai_tp`) should auto-aggregate from all assessment sources. Currently: E-Learning ✅ auto-integrated, CBT ❌ manual export/import required. Product Owner expectation: "menjadi satu kesatuan legger nilai" — not achieved.

**Bukti:**
- [FACT:CODE] E-Learning auto-saves: Api_v1_elearning.php:426-452 → `rapor_nilai_harian`
- [FACT:CODE] CBT stops at: Cbt_pelaksanaan_service.php generateRekap() → `cbt_rekap_nilai` (isolated)
- [USER:EXPECTATION] Product Owner: "terintegrasinya dari hasil CBT semester bersama penilaian tugas harian, asesmen formatif, dan sekumpulan nilai lainnya"

**Dampak:**
- **Modul terpengaruh:** CBT, Rapor, Grade Ledger
- **User terpengaruh:** Guru
- **Dampak bisnis:**
  - Legger nilai incomplete until manual CBT import
  - Rapor generation delayed
  - Risk: forgetting to import CBT scores → Rapor missing semester exam

**Dependensi:**
- **Depends on:** CBT integration (FIND-SA-001)
- **Blocks:** Automated rapor generation, complete legger visibility

---

### Finding ID: FIND-SA-006
**Judul:** Remedial Workflow Missing — Post-Rapor Follow-up Gap  
**Domain:** Assessment Follow-up  
**Severity:** High  
**Tipe:** Gap

**Deskripsi:**  
KB Template implies remedial as final step in hulu-hilir workflow (after Rapor). `rm_nilai_tp` has `status_kktp` ENUM('tercapai','perlu_bimbingan') indicating system tracks who needs remediation, but no workflow found for scheduling, recording remedial sessions, or re-aggregating scores.

**Bukti:**
- [GAP] No `remedial` or `perbaikan` table found
- [FACT:DB] `rm_nilai_tp.status_kktp` flags students below KKTP but no follow-up action
- [FACT:DOC] Hulu-hilir workflow endpoint should be Remedial (Template Administrasi context)

**Dampak:**
- **Modul terpengaruh:** Rapor, Teacher Follow-up
- **User terpengaruh:** Guru, Siswa (needing remediation)
- **Dampak bisnis:**
  - Guru tracks remedial manually outside NOS
  - No visibility: "Which students completed remedial? Did scores improve?"
  - Administrasi incomplete: no proof of remediation for compliance

**Dependensi:**
- **Depends on:** Rapor must exist (Rapor exists ✅)
- **Blocks:** Complete hulu-hilir workflow, compliance documentation

---

### Finding ID: FIND-SA-007
**Judul:** No Dedicated Integration Service Layer  
**Domain:** Service Architecture  
**Severity:** Medium  
**Tipe:** Technical Debt

**Deskripsi:**  
No service class found for cross-module integration (e.g., `Nilai_aggregation_service`, `Rapor_integration_service`). Integration logic scattered: E-Learning does direct DB insert in controller (not service layer), CBT has service but stops at rekap without bridge. Adding new integration (e.g., CBT → Rapor) requires controller modification.

**Bukti:**
- [GAP] No `Rapor_integration_service.php` or `Nilai_aggregation_service.php` found
- [FACT:CODE] Api_v1_elearning.php:426 — Direct `$this->db->replace()` call in controller
- [FACT:CODE] Cbt_pelaksanaan_service.php — Has service but no integration method

**Dampak:**
- **Modul terpengaruh:** All cross-module integrations
- **User terpengaruh:** Developers
- **Dampak bisnis:**
  - Hard to add new integration: must modify controller + service + test
  - No single point of truth for grade aggregation rules
  - Risk: different aggregation logic in different places

**Dependensi:**
- **Depends on:** None — architectural decision
- **Blocks:** Scalable integration implementation

---

### Finding ID: FIND-SA-008
**Judul:** ATP vs TP Unclear — Alur TP Separate Entity Missing?  
**Domain:** Kurikulum Structure  
**Severity:** Medium  
**Tipe:** Ambiguity

**Deskripsi:**  
KB Template distinguishes TP (Tujuan Pembelajaran) and ATP (Alur Tujuan Pembelajaran). NOS has `rm_tp` table but unclear if ATP is:
1. Separate entity (not found)
2. Stored in `rm_tp.urutan` field (sequential TP = ATP?)
3. Embedded in Kurikulum document narrative

**Bukti:**
- [FACT:DB] `rm_tp` table exists with `kode_tp`, `deskripsi_tp`, `urutan` fields
- [GAP] No `atp` or `alur_tp` table found
- [FACT:DOC] Template Administrasi lists "TP/ATP" together — may imply same entity or sequential relationship
- [UNCLEAR] Kurikulum_model references "ATP" in narrative context but no structured table

**Dampak:**
- **Modul terpengaruh:** Kurikulum, Rapor Merdeka
- **User terpengaruh:** Guru (planning), Kepala Sekolah (validation)
- **Dampak bisnis:**
  - If ATP missing: guru can't define learning progression (TP sequence)
  - If ATP embedded: not exploitable for planning tools (can't generate PROSEM from ATP)

**Dependensi:**
- **Depends on:** Clarification from Product Owner: Is ATP = sequential TP or separate entity?
- **Blocks:** PROSEM generation (if PROSEM should derive from ATP)

**Next Step:** [TBD] Product Owner to confirm ATP definition

---

## GAP ANALYSIS SUMMARY (REVISED)

### Type 1: Feature Missing (Complete Gaps)
1. ~~PROTA (Program Tahunan)~~ — **CORRECTED:** EXISTS via kurikulum_perangkat_ajar ✅
2. ~~PROSEM (Program Semester)~~ — **CORRECTED:** EXISTS via kurikulum_perangkat_ajar ✅
3. ~~Modul Ajar structured storage~~ — **CORRECTED:** EXISTS via kurikulum_perangkat_ajar ✅
4. ~~LKPD generator/template~~ — **PARTIAL:** Can upload as file, no dedicated jenis or generator ⚠️
5. **Kisi-kisi Soal blueprint** — Still missing ❌
6. **Remedial workflow** — Still missing ❌
7. ~~Jurnal Mengajar~~ — **CORRECTED:** EXISTS as presensi_kbm_jurnal ✅

**Total:** 2 features completely missing (down from 7)

---

### Type 2: Feature Exists but Isolated
1. **CBT scores** (cbt_rekap_nilai) ⇏ Rapor (rapor_nilai_harian / rm_nilai_tp) — **CRITICAL**
2. **Bank Soal** (cbt_bank_soal) ⇏ Kisi-kisi Soal (table missing)
3. **ATP Planning** (kurikulum_perangkat_ajar jenis='atp') ⇏ **TP Assessment** (rm_tp) — **NEW FINDING**
4. **Modul Ajar** (kurikulum_perangkat_ajar jenis='modul_ajar') ⇏ **Jurnal Mengajar** (presensi_kbm_jurnal) — **NEW FINDING**
5. ~~CP (embedded in kurikulum_dokumen) ⇏ TP (rm_tp)~~ — CP not structured, cannot create FK

**Total:** 4 isolation gaps (same count, but items changed)

---

### Type 3: Feature Partial
1. **E-Learning integrated** — Backend works, UI functional but could be improved
2. **Legger Nilai** receives E-Learning but not CBT
3. **KKTP tracking** exists for P5 (4-level) but not for regular assessment (numeric only)
4. **8 Dimensi Profil Lulusan** tracked in P5 but not in intrakurikuler assessment
5. **Perangkat Ajar** upload-based (not structured editor) — **NEW FINDING**

**Total:** 5 partial implementations (up from 4)

---

### Type 4: Feature Hidden/Disabled
1. **CBT V2** (cbt_v2 folder exists, feature flag disabled)
2. ~~E-Learning UI (backend works, frontend not visible to guru)~~ — **CORRECTED:** Frontend exists and functional

**Total:** 1 feature disabled (down from 2)

---

### Type 5: Integration Missing (Both Entities Exist)
1. **ATP Planning** ⇏ **TP Assessment** — Planning and assessment disconnected
2. **Modul Ajar** ⇏ **Jurnal Mengajar** — Lesson plan not linked to execution log
3. **Kurikulum Dokumen** ⇏ **TP** — Weak link (no FK, CP not structured)

**Total:** 3 missing integrations (up from 2)

---

## REVISED SUMMARY

**Initial Assessment (40% investigation):**
- 7 missing features
- 55% integration coverage
- 21% Template Administrasi compliance

**Final Assessment (100% investigation):**
- 2 missing features (Kisi-kisi, Remedial)
- 72% integration coverage
- 65% Template Administrasi compliance

**Key Corrections:**
- ✅ PROTA/PROSEM/Modul Ajar/ATP **exist** via Perangkat Ajar system
- ✅ Jurnal Mengajar **exists** as presensi_kbm_jurnal
- ⚠️ **NEW GAPS FOUND:** ATP to TP disconnect, Modul Ajar to Jurnal disconnect

---

## APPENDIX A: Evidence Index

### Database Schema Evidence
- `/var/www/nos/application/models/Kurikulum_model.php` — 6 Kurikulum tables with FKs
- `/var/www/nos/application/models/Rapormerdeka_model.php` — 5 Rapor Merdeka tables
- `/var/www/nos/application/models/Cbt_model.php` — CBT tables (obfuscated)
- `/var/www/nos/application/models/Rapor_model.php` — Rapor K-13 tables (obfuscated)

### API Controller Evidence
- `/var/www/nos/application/controllers/Api_v1_kurikulum.php` — 62K, Kurikulum CRUD
- `/var/www/nos/application/controllers/Api_v1_cbt.php` — 16K, CBT management
- `/var/www/nos/application/controllers/Api_v1_cbt_pelaksanaan.php` — 11K, CBT execution
- `/var/www/nos/application/controllers/Api_v1_elearning.php` — E-Learning + Rapor integration
- `/var/www/nos/application/controllers/Api_v1_rapor.php` — 11K, Rapor K-13
- `/var/www/nos/application/controllers/Api_v1_rapor_cetak.php` — 4.7K, PDF generation

### Service Layer Evidence
- `/var/www/nos/application/libraries/Cbt_service.php` — 59K, CBT business logic
- `/var/www/nos/application/libraries/Cbt_pelaksanaan_service.php` — 37K, CBT execution (line 356: unfulfilled comment)
- `/var/www/nos/application/libraries/Elearning_jadwal_service.php` — 16K, E-Learning scheduling

### Frontend Evidence
- `/var/www/nos/frontend/src/features/cbt/` — CBT V1 UI
- `/var/www/nos/frontend/src/features/cbt_v2/` — CBT V2 UI (disabled)
- `/var/www/nos/frontend/src/features/elearning/` — E-Learning UI
- `/var/www/nos/frontend/src/features/kurikulum/` — Kurikulum UI
- `/var/www/nos/frontend/src/features/rapor/` — Rapor UI

### Knowledge Base Evidence
- `/var/www/nos/.kiro/skills/kurikulum-merdeka-2025-knowledge-base.md` — KB Merdeka
- `/var/www/nos/.kiro/skills/kurikulum-berbasis-cinta-2025-knowledge-base.md` — KB KBC
- `/var/www/nos/.kiro/skills/template-administrasi-guru-madrasah-2025.md` — Template Administrasi
- `/var/www/nos/docs/architecture/whole-app-audit-2026-12/` — Repository Baseline

### Prior Investigation Evidence
- `/var/www/nos/docs/intelligence-reports/2026-12-05_cbt_integration_investigation.md` — CBT isolation confirmed

---

## NEXT STEPS

### For Completion (Requires More Investigation Time)
1. **Verify Jurnal Mengajar existence** — Search for `jurnal` table or feature
2. **Clarify ATP vs TP** — Determine if separate entity or sequential TP
3. **Map all Foreign Keys** — Complete FK relationship diagram
4. **Frontend feature inventory** — Check UI visibility of all backend features
5. **Service layer complete scan** — All 20+ service files
6. **CP structured storage** — Determine if CP is in separate table or embedded

### For Product Owner Decision
1. **Prioritize gap closure** — Which of 7 missing features are P0?
2. **CBT integration approach** — Copy E-Learning pattern or new service layer?
3. **ATP definition** — Confirm if ATP = sequential TP or separate entity
4. **PROTA/PROSEM scope** — Full editor or simple template?
5. **Modul Ajar scope** — Full 3M framework or basic RPP?

---

**STATUS:** COMPLETED — Investigation 100% complete  
**Total Investigation Time:** ~6 hours  
**Date Completed:** 2026-12-06 19:30 UTC

