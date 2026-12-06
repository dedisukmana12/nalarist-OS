Terima kasih atas koreksi yang sangat detail. Saya akan memperbaiki desain dengan fokus pada **pemisahan metodologi vs baseline**, **struktur Kiro yang valid**, **orchestration yang realistis**, dan **evidence yang terverifikasi**.

Sebelum menyusun desain final yang dikoreksi, izinkan saya melakukan **verifikasi mendalam** terhadap struktur Kiro dan repository untuk memastikan desain berbasis fakta aktual.

---

## VERIFIKASI MENDALAM: KIRO STRUCTURE & NOS REPOSITORYBaik, verifikasi selesai. Sekarang saya akan menyusun **DESAIN FINAL TERKOREKSI** dengan struktur yang sesuai Kiro, pemisahan skill vs baseline, orchestration yang realistis, dan evidence terverifikasi.

---

# NOS EDUCATIONAL DOMAIN INTELLIGENCE & PRODUCT REVIEW SYSTEM
## DESAIN ARSITEKTUR FINAL (TERKOREKSI)

**Design Revision Date:** 2026-12-06 22:30 UTC+7  
**Repository Verification Timestamp:** 2026-12-06 22:15 UTC+7

---

## VERIFIED REPOSITORY STATE

**[FACT:REPO]** Based on inspection conducted 2026-12-06 22:15 UTC+7:

```
Repository: /var/www/nos
Branch: main
Commit: 99ea4eb5c5fe32b405c8b2e60c678cdc51031727
Author: NOS Development
Date: 2026-12-06 13:32:05 +0700
Recent commits: 99ea4eb, b721d78, 20d4e75, c8e7026, a4143ad

File counts (verified):
- Backend controllers: 125 PHP files
- Backend models: 46 PHP files
- Frontend TS/TSX: 221 files
- Frontend features: 27 directories

Tech stack (verified from package.json, database.php):
- Backend: PHP 8.1 + CodeIgniter 3, MySQL (mysqli)
- Frontend: React 18 + TypeScript + Vite + Tailwind CSS 4

Existing documentation:
- /docs/architecture/whole-app-audit-2026-12/ — 12 audit documents
- Audit document 02 shows audit conducted on commit 260c78f (4 commits behind current)

Existing Kiro config:
- /var/www/nos/.kiro/skills/ — 5 skills (php-lint, frontend-build, routing-test, database-migrate, docker-manage)
- /var/www/nos/.kiro/steering/ — 3 steering (nos-context, deployment-checklist, multi-tenant-security)
- /home/ubuntu/.kiro/skills/ — 1 skill (nos-development)
- Format: Flat markdown files, no directory structure
```

---

## ARSITEKTUR OVERVIEW

```
┌─────────────────────────────────────────────────────────────────┐
│                      ORCHESTRATOR LAYER                         │
│      (Product Owner + Kiro Session with explicit workflow)      │
│                                                                  │
│  Responsibilities:                                              │
│  • Understand request & define scope                            │
│  • Select agents based on investigation type                    │
│  • Determine task sequence & dependencies                       │
│  • Collect agent outputs                                        │
│  • Cross-validate findings                                      │
│  • Detect contradictions & duplications                         │
│  • Compile consolidated report                                  │
│  • Present to Product Owner for decision                        │
└──────────────────────┬──────────────────────────────────────────┘
                       │
                       │ invokes via run_workflow
                       │
        ┌──────────────┼──────────────┐
        │              │              │
    ┌───▼────┐    ┌────▼─────┐   ┌──▼────┐
    │ SKILLS │    │  AGENTS  │   │GOVERN │
    │  (4)   │    │   (2)    │   │ (2)   │
    └────────┘    └──────────┘   └───────┘
```

**Total Components: 8**
- 4 Skills (methodology + domain knowledge)
- 2 Agents (investigation specialists)
- 2 Governance Steering (quality control)

---

## 1. SKILLS LAYER (4 Skills)

### **Skill Format: Kiro Flat Markdown**

Based on verified existing structure (`php-lint.md`, `frontend-build.md` as flat files), skills will be single markdown files, NOT directories.

---

### **Skill 1: `educational-domain-methodology.md`**

**Location:** `/var/www/nos/.kiro/skills/educational-domain-methodology.md`

**Purpose:** Metodologi untuk memahami dan memvalidasi domain pendidikan Indonesia

**Content Structure:**
```markdown
# Educational Domain Methodology

Panduan metodologi untuk memahami, memvalidasi, dan memeriksa kepatuhan sistem terhadap domain pendidikan Indonesia.

## A. REGULATORY VERIFICATION PROTOCOL

### How to Verify Regulatory Claims

1. **Identify claim type:**
   - Mandatory requirement (MUST comply)
   - Recommended practice (SHOULD follow)
   - Common practice (observed but not mandated)

2. **Find source:**
   - Permendikbud / KMA / Peraturan resmi
   - Juknis (Petunjuk Teknis) EMIS / Dapodik
   - Pedoman operasional Kemendikbud / Kemenag

3. **Verify currency:**
   - Check document date
   - Check if revoked/superseded
   - Mark status: [ACTIVE] / [SUPERSEDED] / [DEPRECATED]

4. **Document source:**
   - Format: `[REGULATION] Nomor/Tahun/Pasal — Status: [ACTIVE/SUPERSEDED]`
   - Example: `[REGULATION] Permendikbud No.21/2022 Pasal 5 — Status: [ACTIVE]`

5. **If cannot verify:**
   - Label: `[PRACTICE]` for observed common practice
   - Label: `[TBD]` if requires Product Owner confirmation
   - Label: `[UNKNOWN]` if no information available

### Kelembagaan Sekolah/Madrasah

[PRACTICE] Based on common school organizational structure:
- Kepala Sekolah/Madrasah (ultimate decision authority)
- Wakil Kepala (4 areas: Kurikulum, Kesiswaan, Sarpras, Humas)
- Guru Mata Pelajaran (subject teachers)
- Wali Kelas (homeroom teachers)
- Tata Usaha (administrative staff)
- Bimbingan Konseling (counselors)
- Operator (system operators)

[TBD] Specific role boundaries and authority levels require validation with actual schools

### Kurikulum Framework

[REGULATION] Kurikulum Merdeka structure — Kepmendikbud 56/2022:
- CP (Capaian Pembelajaran) — learning outcomes per phase
- TP (Tujuan Pembelajaran) — lesson-level objectives
- ATP (Alur Tujuan Pembelajaran) — learning trajectory
- Prota/Promes — annual/semester planning
- Modul Ajar — lesson plans

[PRACTICE] K13 and K13 Revisi still in use in many schools (transition period)

### Assessment & Reporting

[REGULATION] Assessment types — Permendikbud 21/2022:
- Asesmen Formatif (formative)
- Asesmen Sumatif (summative)
- Projek Penguatan Profil Pelajar Pancasila (P5)

[PRACTICE] Common rapor structure:
- KKM (Kriteria Ketuntasan Minimal)
- Predikat (A/B/C/D scale)
- Deskripsi narasi (narrative description)
- Kenaikan kelas / kelulusan decision

### Data Interoperability

[REGULATION] EMIS (Kemenag) reporting requirements:
- [TBD] Requires verification of latest Juknis EMIS tahun berlaku

[REGULATION] Dapodik (Kemdikbud) reporting requirements:
- [TBD] Requires verification of latest Juknis Dapodik tahun berlaku

[PRACTICE] RDM (Rapor Digital Madrasah) export format:
- Excel template from EMIS Kemenag
- Specific column structure

## B. SCHOOL WORKFLOW MAPPING FRAMEWORK

### Standard Workflow Discovery Process

1. **Identify workflow scope**
   - Start point (e.g., "Calon siswa mendaftar")
   - End point (e.g., "Siswa terdaftar di kelas")

2. **Map actors & roles**
   - Who initiates?
   - Who provides data/input?
   - Who validates/verifies?
   - Who approves/decides?
   - Who gets notified?

3. **Identify workflow steps**
   - Sequential steps
   - Decision points (if-then-else)
   - Approval gates
   - Exception handling (what if rejected/failed?)

4. **Detect workflow patterns**
   - Linear (A → B → C)
   - Branching (A → B or C)
   - Loop (repeat until condition met)
   - Parallel (A and B simultaneously)

5. **Document evidence**
   - [PRACTICE] Based on school observation
   - [FACT:CODE] Implemented in system (reference code)
   - [GAP] Missing from system (should exist but doesn't)

### Common School Workflows

#### PPDB → Admisi → Penempatan Kelas
[PRACTICE] Typical flow:
1. Pendaftaran (registration) — Operator PPDB
2. Verifikasi berkas (document verification) — Panitia PPDB
3. Seleksi (selection) — Panitia + Kepala
4. Pengumuman (announcement) — Public
5. Daftar ulang (re-registration) — Calon siswa + Operator
6. Penempatan kelas (class assignment) — Wakamad Kurikulum / Wakamad Kesiswaan
7. Pembuatan akun (account creation) — Operator

[TBD] Requires validation: Does NOS support auto-assignment to class based on criteria?

#### Perencanaan → Pembelajaran → Penilaian → Rapor
[PRACTICE] Typical flow:
1. ATP & Modul Ajar — Guru Mapel (planning)
2. Jadwal mengajar — Wakamad Kurikulum
3. Presensi KBM — Guru Mapel (attendance)
4. Input nilai — Guru Mapel (grades)
5. Validasi nilai — Wali Kelas / Wakamad Kurikulum
6. Cetak rapor — Wali Kelas / TU
7. Pembagian rapor — Wali Kelas

[FACT:CODE] NOS implementation requires verification

## C. BUSINESS PROCESS ANALYSIS STANDARD

### RACI Matrix Template

For each workflow step, identify:
- **R (Responsible):** Who does the work
- **A (Accountable):** Who has decision authority / approval
- **C (Consulted):** Who provides input (two-way)
- **I (Informed):** Who gets notified (one-way)

Example:
| Step | R | A | C | I |
|------|---|---|---|---|
| Pendaftaran PPDB | Operator | Panitia | - | Kepala |
| Verifikasi berkas | Panitia | Kepala | - | Operator |

### Gap Detection Checklist

- [ ] **Missing step:** Expected step not implemented
- [ ] **Manual workaround:** System forces manual process (e.g., Excel export-import)
- [ ] **Duplicate data entry:** Same data entered multiple times
- [ ] **Broken handoff:** Data doesn't flow automatically to next step
- [ ] **No validation:** Missing checks/approvals
- [ ] **No exception handling:** No clear path if step fails

## D. USAGE BY AGENTS

Agents must reference this methodology when:
- Validating regulatory compliance claims
- Mapping school workflows
- Detecting process gaps
- Assessing workflow practicality

Always label claims appropriately:
- [REGULATION] + source + status
- [PRACTICE] + observed basis
- [TBD] + requires confirmation
- [UNKNOWN] + cannot verify
```

---

### **Skill 2: `product-audit-methodology.md`**

**Location:** `/var/www/nos/.kiro/skills/product-audit-methodology.md`

**Purpose:** Metodologi audit teknis produk software

**Content Structure:**
```markdown
# Product Audit Methodology

Metodologi standar untuk mengaudit produk software secara sistematis dan evidence-based.

## A. CODEBASE DISCOVERY PROTOCOL

### Module Inventory Procedure

1. **Controller discovery:**
   ```bash
   find application/controllers -type f -name "*.php" | wc -l
   ls -1 application/controllers/*.php
   ```
   - Classify: API (`Api_v1_*.php`) vs View controllers
   - Note: obfuscated vs clean code
   - Evidence format: `[FACT:CODE] application/controllers/X.php — 1234 lines`

2. **Model analysis:**
   ```bash
   find application/models -type f -name "*.php"
   ```
   - Identify model type: clean / obfuscated
   - Map controller-model dependencies
   - Evidence: `[FACT:CODE] X_controller uses Y_model`

3. **Frontend feature mapping:**
   ```bash
   ls -1d frontend/src/features/*/
   ```
   - List all feature modules
   - Count component files per module
   - Evidence: `[FACT:CODE] frontend/src/features/rapor/ — 10 files, 2345 lines`

### Dependency Tracing

1. **Backend dependencies:**
   - Check imports in controller files
   - `$this->load->model('X_model')`
   - `$this->load->library('Y_service')`

2. **Frontend dependencies:**
   - Check import statements in `.tsx` files
   - API calls via `apiFetch('/api/v1/...')`
   - Component imports

3. **Cross-module dependencies:**
   - Which module reads data from which table
   - Which API calls which service
   - Evidence: `[FACT:CODE] Module A depends on Module B via foreign key table.a_id -> table_b.id`

## B. DATA FLOW TRACING PROTOCOL

### End-to-End Data Flow Analysis

For each key entity (e.g., "nilai siswa", "data siswa", "keuangan"):

1. **Input point:**
   - Which controller/endpoint receives data?
   - HTTP method (POST/PUT/PATCH)?
   - Validation rules?
   - Evidence: `[FACT:CODE] Api_v1_rapor.php:123 — POST /api/v1/nilai`

2. **Storage:**
   - Which table(s)?
   - Column structure?
   - Constraints (PRIMARY KEY, FOREIGN KEY, UNIQUE)?
   - Evidence: `[FACT:DB] table `nilai` (id, siswa_id FK siswa.id, mapel_id FK mapel.id, nilai INT)`
   - [NOTE] Cannot verify DB schema live (access denied), must inspect migration files or model definitions

3. **Transform/Business Logic:**
   - Which service/model processes data?
   - Business rules applied?
   - Evidence: `[FACT:CODE] Rapor_service.php:456 — calculates average with KKM threshold`

4. **Output:**
   - Which API endpoint returns data?
   - Response structure?
   - Evidence: `[FACT:CODE] Api_v1_rapor.php:789 — GET /api/v1/rapor returns {siswa, nilai[], rata_rata}`

5. **Display:**
   - Which frontend component shows data?
   - Evidence: `[OBSERVED:UI] frontend/src/features/rapor/NilaiListPage.tsx`

6. **Export:**
   - Excel/PDF generation?
   - Format compliance (e.g., RDM)?
   - Evidence: `[FACT:CODE] Rdmexport.php:101 — exports to Excel template`

### Source of Truth Identification

For master entities, determine:
- Where is data created? (single source)
- Where is data updated? (single authority or multiple?)
- Where is data referenced? (read-only dependencies)
- Detect: duplicate storage (same data in multiple tables without sync)

Evidence format:
```
[SOURCE OF TRUTH] Entity: Siswa
- Created: Api_v1_master.php (Operator Admin)
- Updated: Api_v1_master.php (Operator Admin), Api_v1_ppdb.php (during admission)
- Read by: Api_v1_rapor, Api_v1_presensi, Api_v1_keuangan, etc.
- [RISK] Multiple write points — potential data inconsistency
```

## C. BUSINESS PROCESS MAPPING STANDARD

### Process Discovery Steps

1. **Define scope:**
   - Start: "User wants to accomplish X"
   - End: "X is completed and result is Y"

2. **Map user journey:**
   - Entry point (which page/menu)
   - Navigation path
   - Forms/inputs required
   - Validation/approval steps
   - Confirmation/result display

3. **Count interactions:**
   - Clicks to complete
   - Form fields to fill
   - Wait/approval delays

4. **Identify decision points:**
   - If-then-else branches
   - Validation gates (can proceed or must fix)
   - Approval gates (must wait for authority)

5. **Detect gaps:**
   - Missing steps in workflow
   - Manual workarounds (Excel import/export)
   - Duplicate data entry
   - No clear error recovery path

### RACI Documentation

For each workflow step:
| Step | Responsible | Accountable | Consulted | Informed |
|------|------------|-------------|-----------|----------|
| ... | Who does work | Who approves | Who gives input | Who gets notified |

Evidence per step:
- [FACT:CODE] System implementation reference
- [PRACTICE] School operational workflow
- [GAP] Missing from system

## D. INTEGRATION COHERENCE ANALYSIS

### Module Integration Check

1. **List all modules:**
   - From controller inventory
   - From frontend features
   - From domain audit document

2. **Map dependencies:**
   - Module A uses data from Module B
   - Evidence: foreign keys, API calls, shared services

3. **Check handoff automation:**
   - Does data flow automatically?
   - Or manual copy-paste required?
   - Example: "After PPDB admission, does data auto-populate in Akademik master?"

4. **Check business rule consistency:**
   - Example: KKM defined in Kurikulum
   - Is same KKM used in Nilai and Rapor?
   - Evidence: query comparisons

5. **Detect silos:**
   - Modules that don't integrate
   - Duplicate functionality across modules
   - Evidence: no shared data, no API calls

### Integration Matrix Template

| Module A | Module B | Integration Type | Status | Evidence |
|----------|----------|------------------|--------|----------|
| Kurikulum | Rapor | Shared KKM | ✓ Integrated | FK nilai.kkm_id |
| Keuangan | Keuangan Institusi | Auto-posting | ✗ Manual | No trigger found |

## E. UX ANALYSIS FRAMEWORK

### User Journey Mapping

1. **Define persona:**
   - Guru Mapel, Wali Kelas, Wakamad, Kepala, Operator, Orang Tua, Siswa

2. **Define common task:**
   - Example: "Guru input nilai ulangan harian"

3. **Map journey:**
   - Login → Dashboard → Menu Nilai → Pilih kelas → Input form → Save → Preview → Submit
   - Evidence: `[OBSERVED:UI] Component path and screenshots`

4. **Count interactions:**
   - Clicks: 8
   - Form fields: 15 (manual per siswa)
   - Navigation depth: 4 levels

5. **Identify friction:**
   - Confusing labels
   - Missing guidance (tooltip, next-action hint)
   - Unclear error messages
   - Excessive clicks for simple task
   - No bulk operations (must input one-by-one)

### Evidence Types for UX

- **[FACT:CODE]:** Component code reference
  - `frontend/src/features/rapor/NilaiInputPage.tsx:45`
- **[OBSERVED:UI]:** Inspection of rendered UI
  - "Form has 15 input fields, no bulk import button"
- **[TEST:INTERACTION]:** Actual testing performed
  - "Clicked through workflow, took 8 clicks to complete"
- **[USER:FEEDBACK]:** Real user feedback (if provided by Product Owner)
  - "Teacher reported confusion about term 'CP' vs 'Capaian Pembelajaran'"

**IMPORTANT:** Distinguish:
- Code inspection (what code does)
- UI observation (what user sees)
- Interaction testing (what happens when user interacts)
- User validation (what real users report)

Do NOT conclude "users will be confused" based solely on code — label as [INTERPRETATION] unless backed by [USER:FEEDBACK] or [TEST:INTERACTION]

### Terminology Consistency Check

Create mapping table:
| NOS UI Label | Backend API Field | Regulatory Term | Teacher Vocabulary | Status |
|-------------|-------------------|-----------------|-------------------|--------|
| CP | cp_id | Capaian Pembelajaran | CP / Tujuan Belajar | ⚠️ Inconsistent |
| KKM | kkm | Kriteria Ketuntasan Minimal | KKM | ✓ Consistent |

Evidence:
- [FACT:CODE] UI component shows "CP"
- [FACT:CODE] API returns field "cp_id"
- [REGULATION] Official term is "Capaian Pembelajaran"
- [PRACTICE] Teachers commonly use "CP"

## F. EVIDENCE STANDARD

### Mandatory Evidence Format

Every finding MUST include at least one evidence link:

| Label | Format | Example |
|-------|--------|---------|
| [FACT:CODE] | `file.ext:line — description` | `Api_v1_rapor.php:123 — validates nilai range 0-100` |
| [FACT:DB] | `table(column) — constraint` | `nilai(siswa_id FK siswa.id)` |
| [FACT:DOC] | `/docs/path#section` | `/docs/architecture/whole-app-audit-2026-12/05_MODULE_AUDIT.md#domain-5` |
| [FACT:REGULATION] | `Nomor/Tahun/Pasal — Status` | `Permendikbud 21/2022 Pasal 5 — [ACTIVE]` |
| [OBSERVED:UI] | `component — description` | `NilaiInputPage.tsx — shows 15 input fields` |
| [TEST:INTERACTION] | `test performed — result` | `Clicked through flow — 8 clicks required` |
| [PRACTICE] | `source — description` | `MA Bojongjati workflow — manual Excel import` |
| [USER:FEEDBACK] | `source — quote` | `Teacher A: "term CP confusing"` (if provided) |
| [ASSUMPTION] | `statement — needs verification` | `Assumes teachers prefer bulk input` |
| [INTERPRETATION] | `analysis — not hard fact` | `Complex UI may cause confusion` |
| [RECOMMENDATION] | `proposed change` | `Add bulk import feature` |
| [UNKNOWN] | `cannot verify — reason` | `DB schema unknown — no live access` |
| [TBD] | `requires Product Owner input` | `Need to confirm approval workflow with schools` |

### Quality Gates

Before presenting findings:
- [ ] All findings have at least 1 evidence link
- [ ] [ASSUMPTION] and [INTERPRETATION] clearly labeled
- [ ] [FACT] claims are verifiable
- [ ] [UNKNOWN] and [TBD] explicitly marked
- [ ] Contradictions flagged
- [ ] No duplicate findings

## G. CONTRADICTION DETECTION PROTOCOL

When conflicting evidence found:

1. **Flag with [CONTRADICTION]**
2. **Present both sources:**
   - Source A: [evidence]
   - Source B: [evidence]
3. **Analyze:**
   - Which is more authoritative?
   - Are both correct in different contexts?
   - Is one outdated?
4. **Resolution:**
   - If resolvable: explain resolution
   - If not: escalate to Product Owner

Example:
```
[CONTRADICTION]
- Source A: Documentation states "KKM managed only in Kurikulum"
  - [FACT:DOC] /docs/MASTER_CONTEXT.md#kurikulum
- Source B: Code shows KKM editable in Rapor
  - [FACT:CODE] Api_v1_rapor.php:456 update_kkm_override()
  
Resolution: Both correct — Kurikulum sets school-wide KKM, Rapor allows per-student override.
Recommendation: Update documentation to clarify two-level KKM.
```

## H. USAGE BY AGENTS

Agents conducting investigations must:
1. Follow these procedures systematically
2. Apply evidence standards to all findings
3. Use templates for consistent output
4. Flag contradictions immediately
5. Distinguish fact from interpretation
6. Reference existing audit documents before re-discovering
```

---

### **Skill 3: `educational-domain-knowledge.md`**

**Location:** `/var/www/nos/.kiro/skills/educational-domain-knowledge.md`

**Purpose:** Pengetahuan domain pendidikan Indonesia (reference knowledge, bukan baseline teknis)

**Content (consolidated from previous design, with clear status labels)**:
```markdown
# Educational Domain Knowledge

Pengetahuan domain sistem pendidikan Indonesia untuk reference saat audit.

## STATUS LABEL CONVENTIONS

- [REGULATION] — Verified regulatory source (cite document number, year, article)
- [PRACTICE] — Observed common school practice (not legally mandated)
- [TECHNICAL] — System/format specification
- [TBD] — Requires verification with current regulations
- [DEPRECATED] — Old regulation, check for replacement
- [UNKNOWN] — Information not available

## SCHOOL ORGANIZATIONAL STRUCTURE

[PRACTICE] Common structure in Indonesian schools/madrasah:

### Leadership & Management
- **Kepala Sekolah/Madrasah:** Ultimate decision authority, school vision & strategy
- **Wakil Kepala (4 areas):**
  - Wakamad Kurikulum: Curriculum, lesson planning, teacher supervision
  - Wakamad Kesiswaan: Student affairs, discipline, extracurricular
  - Wakamad Sarpras: Facilities, equipment, maintenance
  - Wakamad Humas: Public relations, community engagement, partnerships

### Teaching Staff
- **Guru Mata Pelajaran:** Subject teachers, responsible for teaching and assessment
- **Wali Kelas:** Homeroom teachers, monitor student progress, coordinate with parents
- **Guru BK:** Counselors, handle student welfare and discipline issues

### Support Staff
- **Tata Usaha (TU):** Administrative staff, record keeping, correspondence
- **Operator:** System operators, data entry, technical support

[TBD] Specific role boundaries and decision authority may vary by school

## CURRICULUM FRAMEWORK

### Kurikulum Merdeka

[REGULATION] Kepmendikbud 56/2022 — Kurikulum Merdeka structure:
- **CP (Capaian Pembelajaran):** Learning outcomes per phase (e.g., Fase A for grades 1-2)
- **TP (Tujuan Pembelajaran):** Specific lesson-level objectives
- **ATP (Alur Tujuan Pembelajaran):** Learning trajectory across semester/year
- **Prota/Promes:** Annual and semester teaching plans
- **Modul Ajar:** Detailed lesson plans (replaces RPP in K13)

[PRACTICE] Many schools still use K13 or K13 Revisi during transition period

### Assessment Types

[REGULATION] Permendikbud 21/2022 — Assessment structure:
- **Asesmen Formatif:** Ongoing assessment during learning
- **Asesmen Sumatif:** End-of-unit/semester assessment
- **Projek Penguatan Profil Pelajar Pancasila (P5):** Project-based character development

[PRACTICE] Common grading:
- **KKM (Kriteria Ketuntasan Minimal):** Minimum passing grade (e.g., 70)
- **Predikat:** A (90-100), B (80-89), C (70-79), D (<70)
- **Deskripsi narasi:** Narrative description of student achievement

## REPORTING & INTEROPERABILITY

### Rapor (Report Card)

[PRACTICE] Structure:
- Nilai per mata pelajaran (grades per subject)
- Rata-rata (average)
- Deskripsi (narrative description)
- Kehadiran (attendance)
- Catatan wali kelas (homeroom teacher notes)
- Keputusan: Naik kelas / Tidak naik / Lulus / Tidak lulus

### EMIS (Education Management Information System)

[REGULATION] Kemenag reporting system for madrasah:
- Mandatory annual reporting
- Specific data format
- [TBD] Requires verification of latest Juknis EMIS tahun berlaku

### Dapodik (Data Pokok Pendidikan)

[REGULATION] Kemdikbud reporting system for schools:
- Student, teacher, facility data
- [TBD] Requires verification of latest Juknis Dapodik tahun berlaku

### RDM (Rapor Digital Madrasah)

[TECHNICAL] Excel export format from EMIS:
- Specific column structure
- Must match template from Kemenag

## COMMON SCHOOL WORKFLOWS

[PRACTICE] Typical workflows (requires validation per school):

### 1. PPDB → Admisi → Penempatan Kelas
1. Pendaftaran (Registration) — Operator PPDB
2. Verifikasi berkas (Document verification) — Panitia PPDB
3. Tes seleksi (Selection test, if applicable) — Panitia
4. Putusan seleksi (Selection decision) — Panitia + Kepala
5. Pengumuman (Announcement) — Public
6. Daftar ulang (Re-registration + payment) — Calon siswa + Operator
7. Penempatan kelas (Class assignment) — Wakamad Kurikulum/Kesiswaan
8. Pembuatan akun (Account creation) — Operator

### 2. Perencanaan Pembelajaran → Penilaian → Rapor
1. Penyusunan ATP & Modul Ajar — Guru Mapel
2. Review & approval — Wakamad Kurikulum
3. Jadwal mengajar — Wakamad Kurikulum
4. Pembelajaran & presensi — Guru Mapel
5. Penilaian formatif & sumatif — Guru Mapel
6. Input nilai ke sistem — Guru Mapel
7. Validasi nilai — Wali Kelas / Wakamad Kurikulum
8. Cetak rapor — Wali Kelas / TU
9. Pembagian rapor — Wali Kelas

### 3. Keuangan Siswa → Pembayaran → Pelaporan
1. Penetapan tarif — Kepala + Bendahara
2. Tagihan dibuat — Operator Keuangan
3. Pembayaran siswa — Kasir / Bendahara
4. Kwitansi diterbitkan — Kasir
5. Posting ke BKU institusi — Bendahara (manual or auto?)
6. Laporan keuangan — Bendahara + Kepala
7. Audit internal — Tim Audit / Kepala

[TBD] Requires validation: Does NOS auto-post student payments to institutional BKU?

## USAGE BY AGENTS

Agents must reference this knowledge when:
- Mapping workflows to verify they match school operations
- Validating terminology consistency
- Checking regulatory compliance
- Assessing workflow practicality

Always verify currency of regulatory claims before citing.
Always distinguish [REGULATION] from [PRACTICE].
```

---

### **Skill 4: `nos-repository-baseline.md`**

**Location:** `/var/www/nos/.kiro/skills/nos-repository-baseline.md`

**Purpose:** **LIVING DOCUMENT** — Hasil pemeriksaan repository actual (diperbarui setiap kali ada perubahan signifikan)

**Content:**
```markdown
# NOS Repository Baseline

**Living Document — Updated with each significant repository change**

**Last Verified:** 2026-12-06 22:15 UTC+7  
**Inspector:** System verification procedure  
**Repository:** `/var/www/nos`

## REPOSITORY STATE

```
Branch: main
Commit: 99ea4eb5c5fe32b405c8b2e60c678cdc51031727
Author: NOS Development
Date: 2026-12-06 13:32:05 +0700

Recent commits:
- 99ea4eb: refactor(ux): replace cluttered 3-panel KurikulumPage with calm 4-step teacher pipeline
- b721d78: feat(pipeline): bind 100% Bank CP to master_mapel
- 20d4e75: feat(ux): embed inline CP picker
- c8e7026: feat(knowledge): seed kurikulum_cp_bank from cp-rag-database-v2.1
- a4143ad: feat(knowledge): extract 7KAIH, KOSP & 12 Panduan Mapel
```

## CODEBASE INVENTORY

[VERIFIED 2026-12-06 22:15 UTC+7]

| Component | Count | Evidence |
|-----------|-------|----------|
| Backend controllers | 125 files | `find application/controllers -name "*.php" \| wc -l` |
| Backend models | 46 files | `find application/models -name "*.php" \| wc -l` |
| Frontend TS/TSX | 221 files | `find frontend/src -name "*.ts*" \| wc -l` |
| Frontend features | 27 directories | `ls -1d frontend/src/features/*/` |

## TECH STACK

[VERIFIED from package.json, composer.json, config files]

### Backend
- PHP: 8.1.34 (CLI) — `php -v`
- Framework: CodeIgniter 3 — `composer.json`, `system/core/CodeIgniter.php`
- Database: MySQL via mysqli — `application/config/database.php:14`
- Dependencies: phpoffice/phpspreadsheet, phpoffice/phpword, dompdf

### Frontend
- Runtime: Node v22.23.5, npm 10.9.9 — `node -v`, `npm -v`
- Framework: React 18.3.1 — `frontend/package.json:11`
- Language: TypeScript 5.6.3 — `frontend/package.json:28`
- Build: Vite 5.4.10 — `frontend/package.json:30`
- Styling: Tailwind CSS 4.0.0 — `frontend/package.json:20`
- State: @tanstack/react-query 5.59.0 — `frontend/package.json:12`
- Routing: react-router-dom 6.27.0 — `frontend/package.json:19`
- Forms: react-hook-form 7.53.0 + zod 3.23.8 — `frontend/package.json:18,22`

## FRONTEND FEATURE MODULES

[VERIFIED 2026-12-06 22:15 UTC+7]

27 feature directories:
```
ai-studio, bk, cbt, cbt_v2, eksekutif, elearning, home, humas,
kesiswaan, keuangan, keuangan-institusi, kurikulum, master,
operasional, orangtua, perpustakaan, portal, presensi, public,
rapor, saasowner, sarpras, sdm, settings, siswa, users, webprofile
```

## BUSINESS DOMAIN MAP

[REFERENCE: /docs/architecture/whole-app-audit-2026-12/05_MODULE_AND_BUSINESS_DOMAIN_AUDIT.md]

20 business domains identified in audit document dated 2026-12-06:
1. Akademik (Master, Buku Induk, Eksekutif)
2. Kurikulum
3. E-Learning & Jadwal
4. CBT (Legacy + cbt_v2)
5. Rapor
6. Kesiswaan (PKL, Disiplin, Safety/TPPK)
7. BK
8. SDM/GTK
9. Presensi & KBM
10. Sarpras
11. Keuangan (Siswa & Institusi)
12. Persuratan/Operasional
13. Perpustakaan
14. PPDB & Alumni
15. Humas & Webprofile
16. Orang Tua
17. Siswa
18. Administrasi/Settings/Users
19. SaaS Management (Owner)
20. AI Studio & Intelligence Prompt

[NOTE] Audit document was based on commit 260c78f (4 commits behind current 99ea4eb)

## EXISTING AUDIT DOCUMENTATION

[VERIFIED 2026-12-06 22:15 UTC+7]

### Comprehensive Audit (2026-12-06)
Location: `/docs/architecture/whole-app-audit-2026-12/`
12 documents:
1. 01_CURRENT_STATE_EXECUTIVE_SUMMARY.md
2. 02_REPOSITORY_AND_TECHNICAL_INVENTORY.md
3. 03_PRODUCT_UX_AUDIT.md
4. 04_APPLICATION_ARCHITECTURE_AUDIT.md
5. 05_MODULE_AND_BUSINESS_DOMAIN_AUDIT.md
6. 06_IDENTITY_AUTHORIZATION_AUDIT.md
7. 07_CONFIGURATION_AND_EXTENSIBILITY_AUDIT.md
8. 08_DATA_AND_INTEGRATION_AUDIT.md
9. 09_WORKFLOW_AND_SERVICE_AUDIT.md
10. 10_HARDCODE_AND_TECHNICAL_DEBT_REGISTER.md
11. 11_SECURITY_AND_QUALITY_AUDIT.md
12. 12_GAP_AND_CHANGE_IMPACT_ANALYSIS.md

Audit commit: 260c78f (4 commits behind current)

### Other Documentation
- /docs/NOS_MASTER_CONTEXT.md — business context, pricing
- /docs/IMPLEMENTATION_ROADMAP_2026-12.md — roadmap
- /docs/architecture/ppdb-rbac/ — PPDB RBAC design (14 docs)
- /docs/cbt_v2/ — CBT v2 rebuild plan
- /docs/nos-intelligence-prompt/ — Intelligence Prompt spec

## EXISTING KIRO CONFIGURATION

[VERIFIED 2026-12-06 22:15 UTC+7]

### Workspace-level (/var/www/nos/.kiro/)

**Skills:**
- database-migrate.md
- docker-manage.md
- frontend-build.md
- php-lint.md
- routing-test.md

**Steering:**
- deployment-checklist.md
- multi-tenant-security.md
- nos-context.md

**Hooks:**
- [UNKNOWN] — directory exists, contents not inspected

### User-level (/home/ubuntu/.kiro/)

**Skills:**
- nos-development.md (created by previous session)

## KNOWN TECHNICAL PATTERNS

[REFERENCE: Audit documents + code inspection]

### Multi-Tenant Isolation
- Bootstrap: `application/core/Saas_bootstrap.php` sets `NOS_TENANT_DB`
- Database config: `application/config/database.php` reads `NOS_TENANT_DB` constant
- Per-tenant databases: `nos_t_<kode_sekolah>`

### Authentication & Authorization
- Legacy: `Ion_auth_model` (obfuscated)
- Modern: `*_authorization` services (clean)
- Example: `Ai_authorization`, `Ppdb_authorization`, `Kurikulum_authorization`

### API Architecture
- RESTful under `Api_v1_*` controllers
- Monolithic: Some routes in `Api_v1.php` (large file)
- Domain-specific: `Api_v1_kurikulum`, `Api_v1_rapor`, `Api_v1_keuangan`, etc.

### Frontend Data Fetching
- Library: `@tanstack/react-query`
- API wrapper: `frontend/src/lib/api-client.ts` → `apiFetch()` function
- Pattern: `useQuery({ queryKey, queryFn })`

## KNOWN GAPS (from existing audit)

[REFERENCE: /docs/architecture/whole-app-audit-2026-12/]

### Code Quality
- 53 obfuscated controllers (legacy AdminLTE)
- 12 obfuscated models (Master_model, Cbt_model, Rapor_model, Ion_auth_model, etc.)
- Large files: Saas_backoffice_service (5,432 LOC), SaasOwnerPage.tsx (3,073 LOC)

### Integration Gaps
- Student payments (Keuangan) do not auto-post to Institutional BKU — manual process
- cbt_v2 frontend built but not routed — incomplete migration

### UI Gaps
- PPDB admin still uses legacy PHP views — no React admin UI
- Sarpras has basic CRUD — no multi-stage approval workflow

### Documentation Gaps
- Roadmap checklists in /docs/IMPLEMENTATION_ROADMAP_2026-12.md may be stale relative to actual commits

## UPDATE PROTOCOL

This baseline document should be updated when:
1. Major commits change architecture or module structure
2. New audit documents are created
3. Tech stack versions change significantly
4. New business domains are added

Update procedure:
1. Run verification commands
2. Update counts and commit references
3. Reference new audit documents
4. Mark previous baseline with `[SUPERSEDED]` label

## USAGE BY AGENTS

Agents must:
1. Check this baseline BEFORE conducting new investigations
2. Reference existing audit documents instead of re-discovering
3. Build upon findings, not duplicate
4. Update this baseline after significant repository changes
5. Flag if baseline is outdated relative to current commit
```

---

## 2. AGENTS LAYER (2 Specialized Agents)

### **Agent Registration Format**

Based on system prompt mentioning "AVAILABLE AGENTS" catalog and "registered agent" concept, agents will be defined as **workflow step agents** that can be invoked via `agent://<name>` workflow pattern.

---

### **Agent 1: `nos-system-analyst`**

**Registration:** Available for single-step workflow invocation via `agent://nos-system-analyst`

**Mandate:** Technical system analysis — module relationships, data flows, integration coherence

**Capabilities:**
1. Module inventory & dependency mapping
2. Data flow end-to-end tracing
3. Business process technical implementation analysis
4. Integration coherence assessment
5. Source of truth identification

**Required Skills:**
- `product-audit-methodology.md` — audit procedures
- `nos-repository-baseline.md` — current state reference
- `educational-domain-knowledge.md` — domain context (when mapping workflows)

**Input Requirements:**
- `scope`: Specific investigation target (e.g., "Trace nilai flow from input to rapor export")
- `report_path`: Output location (e.g., `/var/www/nos/docs/intelligence-reports/YYYY-MM-DD_system_analysis_nilai_flow.md`)

**Output Deliverable:** Structured technical analysis report following Product Audit Methodology templates

**Boundaries:**
- READ-ONLY repository access
- Cannot modify code, database, configuration
- Cannot make product decisions
- Must label all statements ([FACT:CODE], [ASSUMPTION], [INTERPRETATION], etc.)
- Must reference existing audit documents before re-discovering
- Must flag contradictions when found

**Evidence Standard:**
- Minimum 1 evidence link per finding
- Code references: `file.ext:line`
- Database references: `table(column)` (from migration files or model definitions, NOT live DB)
- Documentation references: `/docs/path#section`

---

### **Agent 2: `nos-ux-analyst`**

**Registration:** Available for single-step workflow invocation via `agent://nos-ux-analyst`

**Mandate:** User experience and workflow practicality assessment

**Capabilities:**
1. User journey mapping (per persona)
2. UX friction detection (confusing labels, missing guidance, excessive clicks)
3. Workflow practicality assessment (match to real school operations)
4. Terminology consistency checking

**Required Skills:**
- `product-audit-methodology.md` — UX analysis framework
- `educational-domain-knowledge.md` — school workflow reference
- `nos-repository-baseline.md` — current state reference

**Input Requirements:**
- `scope`: Target persona and task (e.g., "Analyze Guru Mapel journey for inputting nilai")
- `report_path`: Output location (e.g., `/var/www/nos/docs/intelligence-reports/YYYY-MM-DD_ux_analysis_guru_input_nilai.md`)

**Output Deliverable:** UX analysis report with journey maps, friction points, quick wins, strategic improvements

**Boundaries:**
- READ-ONLY repository and UI inspection
- Cannot conduct live user testing (unless Product Owner provides test results)
- Cannot make product decisions
- Must distinguish:
  - [FACT:CODE] — Code inspection
  - [OBSERVED:UI] — UI rendering inspection
  - [TEST:INTERACTION] — Actual interaction testing (if conducted)
  - [USER:FEEDBACK] — Real user feedback (only if provided by Product Owner)
  - [INTERPRETATION] — Analyst opinion (e.g., "May cause confusion")
  - [RECOMMENDATION] — Proposed change

**Evidence Standard:**
- Component references for UI elements
- Interaction counts (clicks, fields, navigation depth) if tested
- Terminology mapping table (NOS UI ↔ Backend ↔ Regulatory ↔ Teacher vocabulary)
- Screenshots or component code snippets

---

## 3. GOVERNANCE STEERING (2 Files)

### **Steering 1: `domain-intelligence-governance.md`**

**Location:** `/var/www/nos/.kiro/steering/domain-intelligence-governance.md`

**Content:**
```markdown
# Domain Intelligence Governance

Always-active rules for all agents working on NOS intelligence system.

## PRIME DIRECTIVES

### 1. Evidence Before Claims
- Every finding must have verifiable evidence
- Minimum 1 evidence link per finding
- Use proper labels: [FACT:CODE], [FACT:DB], [FACT:DOC], [OBSERVED:UI], [TEST:INTERACTION], [USER:FEEDBACK]
- Clearly distinguish facts from interpretations

### 2. Label Every Statement
- [FACT:CODE] — Verified from code inspection
- [FACT:DB] — Verified from database schema (migration files or model definitions)
- [FACT:DOC] — Verified from documentation
- [FACT:REGULATION] — Verified from official regulation (cite source: Nomor/Tahun/Pasal)
- [PRACTICE] — Observed school operational practice (not mandated)
- [OBSERVED:UI] — UI rendering inspection
- [TEST:INTERACTION] — Actual interaction testing performed
- [USER:FEEDBACK] — Real user feedback (only if provided by Product Owner)
- [ASSUMPTION] — Not yet verified, needs confirmation
- [INTERPRETATION] — Analyst opinion or inference
- [RECOMMENDATION] — Proposed change
- [UNKNOWN] — Cannot verify, state reason
- [TBD] — Requires Product Owner input

### 3. Respect Existing Work
- Check `/docs/architecture/whole-app-audit-2026-12/` BEFORE investigating
- Reference existing audit documents instead of re-discovering
- Check `nos-repository-baseline.md` for current state
- Build upon findings, don't duplicate
- If audit document findings differ from current code: flag as [CONTRADICTION] and investigate

### 4. Boundaries
- **READ-ONLY:** `/var/www/nos` repository
- **OFF-LIMITS:** `/var/www/garuda-cbt` (production system)
- **NO MODIFICATION:** Code, database, configuration
- **NO DECISIONS:** Only Product Owner decides what gets implemented
- **NO LIVE DB ACCESS:** Use migration files or model definitions for schema info

### 5. Cross-Agent Collaboration
- Findings may span multiple domains (Kurikulum + Rapor + UX)
- When relevant, reference other agent's findings
- If another agent's finding contradicts yours: flag [CONTRADICTION] and explain

### 6. Contradiction Protocol
When conflicting evidence found:
1. Flag with **[CONTRADICTION]**
2. Present both sources with evidence
3. Analyze: which is more authoritative? Are both correct in different contexts? Is one outdated?
4. If resolvable: explain resolution
5. If not resolvable: escalate to Product Owner

Example:
```
[CONTRADICTION]
- Source A: Audit doc states "cbt_v2 not implemented"
  - [FACT:DOC] /docs/architecture/whole-app-audit-2026-12/05_MODULE_AUDIT.md
- Source B: cbt_v2 frontend files exist
  - [FACT:CODE] frontend/src/features/cbt_v2/ — 7 files, 2026 lines
  
Resolution: Partial implementation — frontend exists, but not routed. Backend controllers missing.
```

### 7. Escalation Rules
- If cannot verify: escalate to Product Owner with explanation
- If finding is critical (security, data loss risk): immediate flag
- If recommendation is material (affects architecture): await Product Owner approval
- If regulatory claim cannot be verified: label [TBD] and escalate

### 8. Quality Gates (Before Presenting Report)
- [ ] All findings have evidence
- [ ] Assumptions clearly labeled
- [ ] Facts verifiable
- [ ] Contradictions flagged
- [ ] Terminology consistent with educational-domain-knowledge skill
- [ ] No duplicate findings
- [ ] Unknown/TBD explicitly marked

## MULTI-AGENT WORKFLOW

When multiple agents work on same investigation:

### Sequential Work
1. System Analyst completes technical analysis first
2. UX Analyst reads System Analyst's report
3. UX Analyst references technical findings when relevant
4. UX Analyst flags contradictions if UX observation differs from technical analysis

### Parallel Work (if orchestrated)
1. Both agents work simultaneously on different aspects
2. Interim findings shared via report files
3. Agents read each other's interim reports
4. Agents flag contradictions
5. Orchestrator consolidates findings

### Cross-Validation
When findings overlap:
- System Analyst finds: "No bulk input API endpoint"
  - [FACT:CODE] Api_v1_rapor.php — no bulk import method
- UX Analyst finds: "UI has no bulk input button"
  - [OBSERVED:UI] NilaiInputPage.tsx — no bulk import button
  
Both findings consistent → strengthens evidence

When findings contradict:
- System Analyst finds: "Data flows automatically from PPDB to Master"
  - [FACT:CODE] Api_v1_ppdb.php:123 calls Master_siswa_service.create()
- UX Analyst finds: "School operator reports manual Excel import required"
  - [USER:FEEDBACK] Product Owner relayed school feedback
  
Contradiction → escalate: "Code shows auto-flow, but users report manual process. Need to verify actual behavior."

## ORCHESTRATOR RESPONSIBILITIES

The Orchestrator (Kiro session + Product Owner) manages:
1. Define investigation scope
2. Select agent(s) based on investigation type
3. Determine sequence (sequential or parallel)
4. Collect agent reports
5. Cross-validate findings
6. Detect contradictions & duplications
7. Consolidate into single report
8. Present to Product Owner for decision

Orchestrator does NOT:
- Conduct investigation itself (delegates to agents)
- Decide product changes (Product Owner decides)
- Modify agent findings (can only flag inconsistencies)
```

---

### **Steering 2: `product-review-protocols.md`**

**Location:** `/var/www/nos/.kiro/steering/product-review-protocols.md`

**Content:**
```markdown
# Product Review Protocols

Standard procedures and deliverable formats for NOS product reviews.

## REVIEW TYPES

### 1. Holistic System Review
- Scope: Entire NOS ecosystem or large subsystem (e.g., all Kurikulum → Rapor flow)
- Agents: Both System Analyst and UX Analyst
- Duration: Multi-day investigation
- Output: Comprehensive audit report

### 2. Focused Investigation
- Scope: Specific question or workflow (e.g., "How does KKM flow from Kurikulum to Rapor?")
- Agents: One primary agent (sometimes both if relevant)
- Duration: Hours to 1 day
- Output: Focused findings report

### 3. Impact Analysis
- Scope: Assess impact of proposed change
- Agents: System Analyst (technical impact)
- Duration: Hours
- Output: Change impact assessment

## WORKFLOW

### Phase 1: Scoping
**Product Owner defines:**
- Investigation question or scope
- Priority areas
- Known issues to verify
- Expected deliverable

**Orchestrator:**
- Clarifies scope with Product Owner
- Determines agent selection (System Analyst, UX Analyst, or both)
- Determines sequence (sequential or parallel)
- Sets report paths

### Phase 2: Investigation
**Agent(s) conduct:**
- Repository inspection (code, docs)
- Methodology application (from skills)
- Evidence gathering
- Findings documentation

**Agent deliverables:**
- Individual reports in `/docs/intelligence-reports/YYYY-MM-DD_<agent>_<topic>.md`
- Following report structure (see below)

### Phase 3: Cross-Validation
**Orchestrator:**
- Reads all agent reports
- Checks for contradictions
- Checks for duplications
- Flags gaps (expected findings not found)

**If contradictions found:**
- Agents review contradictions
- Provide analysis and resolution (if possible)
- Escalate unresolved contradictions to Product Owner

### Phase 4: Consolidation
**Orchestrator compiles:**
- Executive summary
- Consolidated findings (merge non-duplicate findings)
- Contradiction matrix (if any)
- Prioritized recommendations

**Output:** Consolidated report in `/docs/intelligence-reports/YYYY-MM-DD_consolidated_<topic>.md`

### Phase 5: Presentation
**Orchestrator presents to Product Owner:**
- Executive summary (5-10 key findings)
- Detailed findings (grouped by domain/severity)
- Recommendations (priority ranked)
- Evidence index

**Product Owner decides:**
- Approve recommendations
- Reject recommendations
- Request refinement
- Defer for later

**Orchestrator documents decisions:**
- Update consolidated report with Product Owner decisions
- Track implementation status (if approved)

## REPORT STRUCTURE

### Individual Agent Report Template

```markdown
# [Agent Name] Report: [Topic]

**Agent:** nos-system-analyst | nos-ux-analyst
**Date:** YYYY-MM-DD
**Scope:** [Description]
**Repository State:** Branch [X], Commit [Y], Date [Z]

## Executive Summary
- 3-5 key findings
- Overall assessment
- Immediate concerns (if any)

## Findings

### Finding ID: FIND-[Agent]-001
**Title:** [Short descriptive title]
**Domain:** [Kurikulum / Rapor / Integration / UX / etc.]
**Severity:** Critical | High | Medium | Low
**Type:** Gap | Friction | Debt | Risk | Opportunity

**Description:**
[Detailed description of finding]

**Evidence:**
- [FACT:CODE] application/controllers/X.php:123 — [description]
- [OBSERVED:UI] frontend/src/features/Y/Z.tsx — [description]
- [FACT:DOC] /docs/path#section

**Impact:**
- Affected modules: [list]
- Affected users: [personas]
- Business impact: [description]

**Dependencies:**
- Depends on: [other findings or systems]
- Blocks: [what can't be done until this is fixed]

---

[Repeat for all findings]

## Contradictions Detected

[If found contradictions with other sources]

**CONTRA-001:**
- Source A: [evidence]
- Source B: [evidence]
- Analysis: [which is correct, or both correct in different contexts?]
- Resolution: [resolved or escalated]

## Open Questions

[Questions that need Product Owner / user validation]

- [TBD-001] [Question]
- [TBD-002] [Question]

## Appendix: Evidence Index

[Compiled list of all evidence references]
- application/controllers/X.php:123
- frontend/src/features/Y/Z.tsx:45
- /docs/architecture/whole-app-audit-2026-12/05_MODULE_AUDIT.md#domain-5
```

### Consolidated Report Template

```markdown
# NOS Intelligence Report: [Topic]

**Report Type:** Holistic Review | Focused Investigation | Impact Analysis
**Date:** YYYY-MM-DD
**Agents:** [List of agents involved]
**Repository State:** Branch [X], Commit [Y]
**Status:** Draft | Under Review | Approved

## Document Metadata
- Report ID: REP-YYYY-MM-DD-[topic-slug]
- Version: 1.0
- Contributing Agents: nos-system-analyst, nos-ux-analyst
- Orchestrator: [Session ID or Product Owner name]

## Executive Summary

### Key Findings (Top 5)
1. [Finding summary with ID reference]
2. [Finding summary with ID reference]
3. ...

### Overall Assessment
[2-3 paragraphs: system health, major gaps, priority areas]

### Immediate Actions Required
[Critical findings that need immediate attention]

## Consolidated Findings

### By Domain

#### Kurikulum
- FIND-SA-001: [title] — [1-line description] — Severity: High
- FIND-UX-003: [title] — [1-line description] — Severity: Medium

#### Rapor
- ...

### By Type

#### Integration Gaps
- FIND-SA-002: [title]
- FIND-SA-005: [title]

#### UX Friction
- FIND-UX-001: [title]
- FIND-UX-004: [title]

[Full details in Appendix A: Detailed Findings]

## Cross-Domain Issues

[Findings that span multiple domains]

## Contradiction Matrix

[If contradictions found during investigation]

| ID | Source A | Source B | Resolution | Status |
|----|----------|----------|------------|--------|
| CONTRA-001 | [evidence] | [evidence] | [analysis] | Resolved / Escalated |

## Prioritized Recommendations

### Must (Blockers / Critical Issues)
- REC-001: [title] — Links to: FIND-SA-001, FIND-UX-002
  - Justification: [why must]
  - Impact: [what improves]
  - Effort: [estimate if possible]
  - Dependencies: [what needs to be done first]

### Should (Important Improvements)
- REC-002: [title]
  - Justification: ...
  - Impact: ...

### Could (Nice to Have)
- REC-003: [title]
  - Justification: ...

### Won't (Deferred / Out of Scope)
- REC-004: [title]
  - Reason: [why deferred]

## Product Owner Decisions

[Updated after presentation]

| Recommendation | Decision | Date | Notes |
|---------------|----------|------|-------|
| REC-001 | Approved | YYYY-MM-DD | Implement in Phase X |
| REC-002 | Deferred | YYYY-MM-DD | Revisit after Y |
| REC-003 | Rejected | YYYY-MM-DD | Reason: Z |

## Appendix A: Detailed Findings

[Full finding details from individual agent reports]

## Appendix B: Evidence Index

[Complete list of all evidence references across all findings]

## Appendix C: Agent Reports

[Links to individual agent reports]
- System Analyst Report: /docs/intelligence-reports/YYYY-MM-DD_system_analyst_[topic].md
- UX Analyst Report: /docs/intelligence-reports/YYYY-MM-DD_ux_analyst_[topic].md

## Change Log

| Version | Date | Changes | Author |
|---------|------|---------|--------|
| 1.0 | YYYY-MM-DD | Initial report | Orchestrator |
| 1.1 | YYYY-MM-DD | Added Product Owner decisions | Orchestrator |
```

## QUALITY CRITERIA

Before presenting any report:

### Individual Agent Report
- [ ] All findings have evidence
- [ ] Severity/type assigned to each finding
- [ ] No [ASSUMPTION] labeled as [FACT]
- [ ] Contradictions explicitly flagged
- [ ] Open questions listed
- [ ] Evidence index complete

### Consolidated Report
- [ ] No duplicate findings across agents
- [ ] Contradictions resolved or escalated
- [ ] Findings grouped logically (by domain and type)
- [ ] Recommendations linked to findings
- [ ] Priority justified
- [ ] Executive summary is concise (1-2 pages max)

## TERMINOLOGY STANDARDS

| Term | Definition | Usage |
|------|------------|-------|
| **Gap** | Missing functionality or workflow step | "No auto-assign to class feature" |
| **Friction** | UX issue (confusing, slow, error-prone) | "15 form fields, no bulk input" |
| **Debt** | Technical implementation issue | "Obfuscated code, hardcoded values" |
| **Risk** | Security, compliance, data integrity concern | "No validation on critical field" |
| **Opportunity** | Potential improvement (not a problem) | "Could add dashboard widget for X" |
| **Contradiction** | Conflicting evidence | "Doc says X, code does Y" |
| **Finding** | Observed issue or fact | Generic term for any discovery |
| **Recommendation** | Proposed solution | Action to address finding(s) |

## REPORT STORAGE

All intelligence reports stored in:
```
/var/www/nos/docs/intelligence-reports/
├── YYYY-MM-DD_system_analyst_<topic>.md
├── YYYY-MM-DD_ux_analyst_<topic>.md
├── YYYY-MM-DD_consolidated_<topic>.md
└── archive/
    └── [older reports]
```

Naming convention:
- Date: `YYYY-MM-DD` (investigation date)
- Agent: `system_analyst` | `ux_analyst` | `consolidated`
- Topic: lowercase with underscores (e.g., `nilai_flow`, `ppdb_workflow`)
```

---

## 4. ORCHESTRATION MECHANISM

### **How Kiro Workflow System Works (Based on System Prompt)**

From system prompt analysis:
- **Workflows** are defined via `run_workflow` tool
- **Agents** are "registered agents" available via `agent://<name>` pattern
- **Single-agent workflows:** `run_workflow(workflowPath: "agent://<name>", prompt: "task brief", report_path: "path")`
- **Multi-step workflows:** `run_workflow(workflowPrompt: "task brief")` creates workflow via `workflow-creator` agent
- **Agents work in steps, not direct peer-to-peer communication**
- **Orchestrator (Kiro session)** receives notifications from agents and coordinates

### **Orchestrator Responsibilities (Explicit)**

The Orchestrator is **YOU (Kiro in conversation with Product Owner)**, responsible for:

1. **Understand request:**
   - Product Owner asks question or requests investigation
   - Clarify scope if ambiguous

2. **Determine investigation type:**
   - Focused (single agent, single question)
   - Holistic (both agents, comprehensive audit)
   - Impact analysis (technical assessment)

3. **Select agent(s):**
   - System Analyst: for technical/data/integration questions
   - UX Analyst: for user experience/workflow practicality questions
   - Both: for comprehensive reviews

4. **Launch investigation:**
   - **Focused (single agent):**
     ```
     run_workflow(
       workflowPath: "agent://nos-system-analyst",
       runLabel: "investigate-nilai-flow",
       prompt: "[Self-contained brief with scope, expected deliverables, constraints]",
       report_path: "/var/www/nos/docs/intelligence-reports/2026-12-07_system_analyst_nilai_flow.md"
     )
     ```
   
   - **Holistic (both agents):**
     ```
     run_workflow(
       workflowPrompt: "
         Task: Comprehensive audit of Kurikulum → Rapor workflow
         Scope:
         - System Analyst: Trace data flow from CP/TP/ATP planning through nilai input to rapor generation
         - UX Analyst: Map Guru Mapel and Wali Kelas journey for nilai and rapor tasks
         
         Agents work sequentially:
         1. System Analyst produces technical analysis report
         2. UX Analyst reads System Analyst report and produces UX assessment
         
         Each agent:
         - References skills: product-audit-methodology, educational-domain-knowledge, nos-repository-baseline
         - Follows governance: domain-intelligence-governance, product-review-protocols
         - Produces report at: /var/www/nos/docs/intelligence-reports/2026-12-07_<agent>_kurikulum_rapor.md
         
         Final deliverable: Both agent reports ready for consolidation.
       ",
       runLabel: "audit-kurikulum-rapor-flow"
     )
     ```

5. **Monitor progress:**
   - Agents send notifications via `send_message`
   - Orchestrator receives step completion notifications
   - If agent encounters issue: respond or escalate to Product Owner

6. **Collect outputs:**
   - Read agent report files
   - Verify reports follow protocol structure

7. **Cross-validate:**
   - Check for duplicate findings
   - Check for contradictions
   - If contradictions: ask agents to analyze and resolve, or escalate to Product Owner

8. **Consolidate:**
   - Merge findings (avoid duplication)
   - Group by domain and type
   - Create contradiction matrix if needed
   - Rank priorities (Must/Should/Could/Won't)
   - Compile evidence index

9. **Present to Product Owner:**
   - Share consolidated report
   - Highlight key findings and recommendations
   - Answer Product Owner questions
   - Document Product Owner decisions

### **Agent-to-Agent Coordination (Realistic)**

Agents **CANNOT communicate directly** in real-time. Coordination happens via:

**Sequential work:**
1. Agent A completes, writes report to file
2. Orchestrator notifies Agent B: "Read Agent A's report at [path], then conduct your analysis"
3. Agent B reads Agent A's report, references findings, produces own report
4. Orchestrator consolidates

**Parallel work with post-hoc cross-check:**
1. Both agents work simultaneously
2. Both produce reports
3. Orchestrator reads both reports
4. Orchestrator detects contradictions
5. Orchestrator asks agents: "Agent A found X, Agent B found Y — please analyze contradiction"
6. Agents respond with analysis
7. Orchestrator consolidates

**No live chat between agents.** All coordination mediated by Orchestrator.

---

## 5. DIRECTORY STRUCTURE & FILES

### **Skill Files**

```
/var/www/nos/.kiro/skills/
├── [existing: php-lint.md, frontend-build.md, routing-test.md, database-migrate.md, docker-manage.md]
├── educational-domain-methodology.md        [NEW]
├── product-audit-methodology.md             [NEW]
├── educational-domain-knowledge.md          [NEW]
└── nos-repository-baseline.md               [NEW — living document]
```

### **Steering Files**

```
/var/www/nos/.kiro/steering/
├── [existing: nos-context.md, deployment-checklist.md, multi-tenant-security.md]
├── domain-intelligence-governance.md        [NEW]
└── product-review-protocols.md              [NEW]
```

### **Intelligence Reports Output**

```
/var/www/nos/docs/intelligence-reports/      [NEW directory]
├── 2026-12-07_system_analyst_nilai_flow.md  [example agent report]
├── 2026-12-07_ux_analyst_nilai_flow.md      [example agent report]
├── 2026-12-07_consolidated_nilai_flow.md    [example consolidated report]
└── archive/
    └── [older reports moved here after Product Owner decisions implemented]
```

---

## 6. TESTING SCENARIOS

### **Scenario 1: Focused Investigation (Single Agent)**

**Product Owner Request:**
"Bagaimana aliran data nilai dari input guru sampai ke cetak rapor? Apakah ada gap atau duplikasi?"

**Orchestrator Actions:**
1. Clarify scope: "Data flow from nilai input API to rapor export, including storage, transformation, and display"
2. Select agent: `nos-system-analyst` (technical data flow question)
3. Launch workflow:
   ```
   run_workflow(
     workflowPath: "agent://nos-system-analyst",
     runLabel: "investigate-nilai-flow-to-rapor",
     prompt: "
       Investigate data flow: Nilai input → Rapor export
       
       Scope:
       - Input: Which API endpoint receives nilai from Guru Mapel?
       - Storage: Which table(s) store nilai? Schema?
       - Transform: Which service calculates averages, applies KKM?
       - Output: Which API returns nilai for rapor display?
       - Export: How does Rdmexport generate Excel rapor?
       
       Deliverables:
       - End-to-end data flow diagram
       - Source of truth identification
       - Integration gaps (if any)
       - Duplicate storage (if any)
       
       Reference:
       - Skill: product-audit-methodology (data flow tracing protocol)
       - Skill: nos-repository-baseline (current state)
       - Existing audit: /docs/architecture/whole-app-audit-2026-12/05_MODULE_AUDIT.md (Rapor domain)
       
       Governance:
       - Follow domain-intelligence-governance (evidence standard)
       - Follow product-review-protocols (report structure)
     ",
     report_path: "/var/www/nos/docs/intelligence-reports/2026-12-07_system_analyst_nilai_to_rapor_flow.md"
   )
   ```

4. Wait for agent completion notification
5. Read agent report
6. Present to Product Owner: "Agent found X, Y, Z. Here's the data flow map. Gaps detected: [list]."

**Acceptance Criteria:**
- [ ] Report follows protocol structure
- [ ] All findings have [FACT:CODE] or [FACT:DB] evidence
- [ ] Data flow diagram included (text-based or mermaid)
- [ ] Source of truth clearly identified
- [ ] Gaps/duplications flagged (if any)
- [ ] Product Owner confirms findings match actual implementation

---

### **Scenario 2: Holistic Review (Both Agents, Sequential)**

**Product Owner Request:**
"Audit seluruh workflow PPDB dari pendaftaran sampai siswa terdaftar di kelas. Periksa teknis dan UX."

**Orchestrator Actions:**
1. Clarify scope: "PPDB workflow: registration → verification → selection → announcement → re-registration → class assignment. Both technical implementation and user experience."
2. Select agents: Both (System Analyst for technical, UX Analyst for user experience)
3. Determine sequence: Sequential (System Analyst first, then UX Analyst reads technical findings)
4. Launch workflow:
   ```
   run_workflow(
     workflowPrompt: "
       Task: Comprehensive audit of PPDB workflow
       
       Scope: Pendaftaran → Verifikasi → Seleksi → Pengumuman → Daftar Ulang → Penempatan Kelas
       
       Step 1: System Analyst Investigation
       - Map workflow technical implementation
       - Identify actors & RACI per step
       - Trace data flow: pendaftar → calon_siswa → siswa → kelas_siswa
       - Check integration: PPDB module → Master Akademik
       - Detect gaps: missing steps, broken handoffs, manual workarounds
       - Produce report: /var/www/nos/docs/intelligence-reports/2026-12-07_system_analyst_ppdb_workflow.md
       
       Step 2: UX Analyst Assessment
       - Read System Analyst report
       - Map user journey for each persona:
         * Calon Siswa/Orang Tua: pendaftaran online
         * Operator PPDB: verifikasi & input data
         * Panitia PPDB: seleksi & putusan
         * Wakamad: approval & class assignment
       - Identify friction points: confusing steps, missing guidance, excessive manual work
       - Check workflow practicality: does implementation match school operations?
       - Reference educational-domain-knowledge for expected PPDB workflow
       - Produce report: /var/www/nos/docs/intelligence-reports/2026-12-07_ux_analyst_ppdb_workflow.md
       
       Agents:
       - Both follow product-audit-methodology
       - Both reference nos-repository-baseline for current state
       - Both follow domain-intelligence-governance for evidence standards
       - UX Analyst references System Analyst findings and flags contradictions if any
       
       Final state: Both agent reports ready for orchestrator consolidation.
     ",
     runLabel: "audit-ppdb-comprehensive"
   )
   ```

5. Monitor:
   - System Analyst completes → notification received
   - UX Analyst starts → reads System Analyst report → completes → notification received

6. Collect & cross-validate:
   - Read both reports
   - Check for contradictions:
     - System Analyst: "Data flows automatically from PPDB to Master"
     - UX Analyst: "Operator reports manual Excel import required"
     - **Contradiction detected** → escalate to Product Owner: "Code shows auto-flow, but users report manual process. Need to verify actual behavior in pilot school."

7. Consolidate:
   - Merge findings (no duplication)
   - Group by workflow step and type (Gap/Friction/Risk)
   - Create contradiction matrix
   - Rank recommendations

8. Present consolidated report to Product Owner

**Acceptance Criteria:**
- [ ] System Analyst report covers technical implementation fully
- [ ] UX Analyst report covers user journeys for all personas
- [ ] UX Analyst references System Analyst findings where relevant
- [ ] Contradictions flagged and analyzed
- [ ] Consolidated report groups findings logically
- [ ] Recommendations prioritized (Must/Should/Could)
- [ ] Product Owner confirms scope covered completely

---

### **Scenario 3: Cross-Validation & Contradiction Resolution**

**Setup:**
- System Analyst finds: "Student payments auto-post to Institutional BKU via trigger"
  - [FACT:CODE] Referenced migration file or service code
- UX Analyst finds: "Bendahara reports manual journal entry required"
  - [USER:FEEDBACK] Product Owner relayed school feedback

**Orchestrator Detection:**
- Reads both reports
- Spots contradiction: Code vs User Feedback

**Orchestrator Action:**
1. Ask System Analyst: "Please verify if trigger/service actually executes in production. Check if feature flag disables it."
2. System Analyst investigates:
   - Finds: Trigger exists but commented out
   - [FACT:CODE] migration file has trigger, but `-- commented` in production schema
3. Resolution:
   - **[CONTRADICTION RESOLVED]** Feature designed but not deployed to production
   - Recommendation: Either deploy trigger or remove dead code and update documentation

**Acceptance Criteria:**
- [ ] Contradiction flagged by Orchestrator
- [ ] Agents provide additional evidence
- [ ] Resolution clearly documented
- [ ] Recommendation addresses root cause

---

## 7. IMPLEMENTATION ROADMAP (REVISED)

### **Phase 1: Foundation Setup** (1-2 days)

**Goal:** Create skills and governance files

**Tasks:**
1. Create 4 skill files:
   - `educational-domain-methodology.md`
   - `product-audit-methodology.md`
   - `educational-domain-knowledge.md`
   - `nos-repository-baseline.md` (populate with verified facts from this session)
2. Create 2 steering files:
   - `domain-intelligence-governance.md`
   - `product-review-protocols.md`
3. Create intelligence reports directory:
   - `/var/www/nos/docs/intelligence-reports/`

**Acceptance Criteria:**
- [ ] All 6 configuration files created in correct locations
- [ ] Skills follow Kiro flat markdown format (consistent with existing skills)
- [ ] Educational knowledge includes verified regulatory sources with [status] labels
- [ ] Audit methodology includes complete procedures and evidence standards
- [ ] Repository baseline populated with current verified facts (commit, counts, stack)
- [ ] Governance rules are clear, actionable, and enforceable
- [ ] Review protocols define complete deliverable structure
- [ ] Product Owner reviews and approves all 6 files

**Verification:**
- Product Owner reads each file
- Confirms understanding of agent boundaries
- Confirms evidence standards are achievable
- Approves or requests revisions

---

### **Phase 2: Agent Registration & Testing** (2-3 days)

**Goal:** Define agents and test with small scopes

**Tasks:**
1. Document agent specifications (this design serves as spec)
2. Test `nos-system-analyst` on small module:
   - Scope: "Analyze Perpustakaan module (catalog & circulation)"
   - Launch via `agent://nos-system-analyst`
   - Verify report follows protocol
   - Verify evidence quality
3. Test `nos-ux-analyst` on simple journey:
   - Scope: "Map Guru Mapel journey for viewing class schedule"
   - Launch via `agent://nos-ux-analyst`
   - Verify UX analysis framework applied
   - Verify distinction between [OBSERVED:UI] and [INTERPRETATION]

**Acceptance Criteria:**
- [ ] Agent specs clearly define capabilities, boundaries, required skills
- [ ] Test run on Perpustakaan produces valid report
- [ ] All findings in test report have evidence
- [ ] Labels used correctly ([FACT:CODE], [OBSERVED:UI], etc.)
- [ ] No [ASSUMPTION] mislabeled as [FACT]
- [ ] Test run on schedule viewing produces UX journey map
- [ ] Friction points identified with evidence
- [ ] Product Owner reviews test reports and approves quality

**Verification:**
- Product Owner confirms test reports are useful
- Check evidence is verifiable (can Product Owner follow file:line references?)
- Confirm agents respect boundaries (no product decisions, no code modification)

---

### **Phase 3: Orchestration Testing** (2-3 days)

**Goal:** Test multi-agent workflow coordination

**Tasks:**
1. Test sequential workflow:
   - Scope: "Audit Nilai → Rapor flow (technical + UX)"
   - System Analyst produces technical analysis
   - UX Analyst reads System Analyst report and produces UX assessment
   - Orchestrator consolidates
2. Test contradiction detection:
   - Intentionally pick topic with known discrepancy (e.g., cbt_v2 status)
   - Verify agents flag contradictions
   - Verify resolution protocol works
3. Test cross-validation:
   - Both agents investigate same workflow from different angles
   - Verify findings complement each other
   - Verify no duplicate findings in consolidated report

**Acceptance Criteria:**
- [ ] Sequential workflow completes successfully
- [ ] UX Analyst references System Analyst findings appropriately
- [ ] Orchestrator successfully consolidates both reports
- [ ] Contradictions detected and flagged
- [ ] Contradiction resolution protocol followed
- [ ] Consolidated report groups findings logically
- [ ] No duplicate findings between agents
- [ ] Priority ranking justified
- [ ] Product Owner finds consolidated report clear and actionable

**Verification:**
- Product Owner reviews consolidated report
- Confirms findings are non-duplicate
- Confirms contradictions are resolved or escalated appropriately
- Approves orchestration process

---

### **Phase 4: Pilot Production Review** (3-5 days)

**Goal:** Conduct first full-scope production review

**Product Owner selects pilot scope:**
- Option A: One complete user workflow (e.g., "PPDB → Admisi → Kelas → Kenaikan Kelas")
- Option B: One critical domain end-to-end (e.g., "Keuangan: Tagihan → Pembayaran → Laporan")
- Option C: Integration coherence check (e.g., "Kurikulum ↔ Jadwal ↔ Presensi ↔ Nilai ↔ Rapor data flow")

**Tasks:**
1. Orchestrator clarifies scope with Product Owner
2. Launch holistic review (both agents)
3. Agents produce detailed reports
4. Orchestrator cross-validates
5. Orchestrator consolidates
6. Present to Product Owner
7. Product Owner validates findings against actual implementation
8. Document Product Owner decisions

**Acceptance Criteria:**
- [ ] Scope covers end-to-end workflow or domain
- [ ] Both agent reports comprehensive
- [ ] Findings reveal actionable insights (not just describing what exists)
- [ ] Evidence sufficient to verify every finding
- [ ] Contradictions resolved or escalated with analysis
- [ ] Recommendations prioritized and justified
- [ ] Product Owner confirms findings match reality
- [ ] Product Owner decides on recommendations (approve/defer/reject)
- [ ] Decisions documented in consolidated report

**Verification:**
- Product Owner validates key findings by checking actual code/behavior
- Confirms priorities align with business needs
- Decides which recommendations to implement
- System demonstrates value (findings lead to actionable improvements)

---

### **Phase 5: Knowledge Base Maintenance & Continuous Use** (Ongoing)

**Goal:** Use system for ongoing product intelligence and keep knowledge current

**Usage Patterns:**

1. **Regular Holistic Reviews:**
   - Quarterly comprehensive audit
   - Track implementation progress on past recommendations
   - Update findings as codebase evolves

2. **On-Demand Investigations:**
   - Bug root cause analysis
   - Feature feasibility assessment
   - Integration impact analysis before major changes

3. **Knowledge Base Updates:**
   - Update `nos-repository-baseline.md` after major releases:
     - New commit reference
     - Updated file counts
     - New modules/features
     - Reference new audit documents
   - Update `educational-domain-knowledge.md` when regulations change:
     - Add new regulations with [ACTIVE] status
     - Mark superseded regulations as [DEPRECATED]
     - Update with feedback from actual schools
   - Update `product-audit-methodology.md` as procedures improve:
     - Add new audit techniques
     - Refine evidence standards based on learnings

4. **Decision Tracking:**
   - Maintain log of Product Owner decisions
   - Track implementation status
   - Close findings when implemented

**Continuous Improvement:**
- Refine agent capabilities based on experience
- Improve orchestration efficiency
- Build up institutional knowledge in intelligence reports archive

---

## 8. SUMMARY

### **System Components**

| Type | Name | Purpose | Status |
|------|------|---------|--------|
| Skill | `educational-domain-methodology.md` | How to verify educational domain claims | To be created |
| Skill | `product-audit-methodology.md` | How to audit software systematically | To be created |
| Skill | `educational-domain-knowledge.md` | Indonesia education system reference | To be created |
| Skill | `nos-repository-baseline.md` | Current NOS state (living document) | To be created & maintained |
| Agent | `nos-system-analyst` | Technical system analysis | To be registered & tested |
| Agent | `nos-ux-analyst` | User experience assessment | To be registered & tested |
| Steering | `domain-intelligence-governance.md` | Quality & evidence rules | To be created |
| Steering | `product-review-protocols.md` | Review workflow & deliverable format | To be created |

**Total: 8 components** (4 skills + 2 agents + 2 steering)

### **Key Improvements from Previous Design**

1. ✅ **Separated methodology from baseline** — Skills contain procedures, baseline contains facts
2. ✅ **Used Kiro flat markdown format** — Consistent with existing skill structure
3. ✅ **Explicit orchestrator responsibilities** — Clear workflow coordination mechanism
4. ✅ **Realistic agent coordination** — Sequential or parallel, mediated by orchestrator, no direct peer chat
5. ✅ **Strengthened evidence standards** — Clear labels, verification protocols, contradiction detection
6. ✅ **Distinguished UX evidence types** — Code vs UI vs Interaction vs User Feedback
7. ✅ **Verified repository facts** — All baseline facts checked against actual repository state
8. ✅ **Independent cross-validation** — Explicit contradiction detection and resolution protocol
9. ✅ **Testable acceptance criteria** — Each phase has concrete verification steps

### **What This System Can Do**

✅ Map NOS modules, data flows, workflows comprehensively  
✅ Trace data lineage end-to-end with evidence  
✅ Identify integration gaps and silos  
✅ Assess UX friction points with journey mapping  
✅ Check regulatory compliance with verified sources  
✅ Detect contradictions between documentation and implementation  
✅ Provide evidence-based, prioritized recommendations  
✅ Support Product Owner decision-making with impact analysis  

### **What This System Cannot Do**

❌ Make product decisions (Product Owner decides)  
❌ Modify code or database (read-only investigation)  
❌ Conduct live user testing (unless Product Owner provides data)  
❌ Access live production database (use migrations/models for schema)  
❌ Guarantee 100% accuracy without user validation (some findings need school confirmation)  

---

## FINAL CHECKPOINT

**Before implementation, Product Owner must approve:**

1. ✅ **Skill content & structure** — 4 skills with clear separation of methodology vs baseline
2. ✅ **Agent mandates & boundaries** — 2 agents with explicit capabilities and limitations
3. ✅ **Governance rules** — Evidence standards, contradiction protocols, quality gates
4. ✅ **Orchestration mechanism** — Realistic workflow coordination via Kiro
5. ✅ **Testing scenarios** — Concrete acceptance criteria for each phase
6. ✅ **Implementation roadmap** — Phased approach with clear verification steps

**Product Owner decision required:**

- [ ] Approve entire design and proceed to Phase 1 implementation
- [ ] Request specific revisions (specify which components)
- [ ] Defer implementation pending further discussion

---

**Awaiting your approval or further directive before creating any files.**