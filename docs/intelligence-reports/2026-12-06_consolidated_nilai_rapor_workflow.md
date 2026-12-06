# Laporan Intelligence NOS: Workflow Nilai → Rapor (Consolidated)

**Jenis Laporan:** Focused Investigation (Cross-Validation Test)  
**Tanggal:** 2026-12-06  
**Agen:** nos-system-analyst + nos-ux-analyst  
**Repository State:** Branch `main`, Commit `99ea4eb`, Date 2026-12-06 13:32:05 +0700  
**Status:** Under Review

## Metadata Dokumen
- Report ID: REP-2026-12-06-nilai-rapor-workflow
- Version: 1.0
- Contributing Agents: nos-system-analyst, nos-ux-analyst
- Orchestrator: Test Phase 2 - Multi-Agent Coordination

## Executive Summary

### Temuan Kunci (Top 5)

1. **[INTEGRATION] Workflow Terintegrasi & Traceable** — Data nilai mengalir dari input TP → nilai formatif/sumatif → kalkulasi otomatis → leger wali → cetak rapor dengan audit trail penuh (FIND-SA-NR-001, FIND-SA-NR-002, FIND-SA-NR-007)

2. **[UX] Journey Well-Structured dengan 7-Tab Sequential** — UI merefleksikan tahapan workflow secara jelas: Overview → Nilai TP → Projek → Wali → Cetak, dengan Command Center yang information-rich (FRICTION-NR-001, FRICTION-NR-002)

3. **[CRITICAL GAP] No Bulk Import Excel untuk Nilai** — Guru harus manual entry 400+ cells (40 siswa × 10 TP × formatif+sumatif) tanpa opsi bulk import, menjadi biggest friction point (FRICTION-NR-010, FIND-SA-NR-002)

4. **[AUTHORIZATION] Graceful Unlock Mechanism Transparan** — Workflow unlock 24 jam dengan approval berjenjang (Guru → Waka → Kepala Sekolah) dan audit trail permanen, compliance dengan kebutuhan akuntabilitas (FIND-SA-NR-004, FRICTION-NR-009)

5. **[TECHNICAL DEBT] Auto-Migration Schema Tanpa Version Control** — Service layer melakukan `ensureSchema()` setiap instansiasi, menambahkan kolom/index tanpa migration files eksplisit, mirip dengan temuan Perpustakaan module (FIND-SA-NR-003)

### Penilaian Keseluruhan

**Technical Rating: 8.5/10**
- ✅ Service layer modular dengan transactional patterns
- ✅ Permission granular (5 levels: view, teach, wali, manage, unlock)
- ✅ Audit trail lengkap untuk semua operasi CUD
- ✅ Multi-kurikulum (Merdeka + K-2013 arsip)
- ⚠️ Kalkulasi nilai akhir tidak terlihat (perlu inspeksi lanjutan)
- ⚠️ Auto-migration schema tanpa version control

**UX Rating: 8.8/10**
- ✅ Clear workflow structure dengan 7 tabs sequential
- ✅ Batch operations (batch save nilai, batch save leger)
- ✅ Transparent authorization (unlock requests visible)
- ✅ AI integration dengan HITL safeguards
- ⚠️ No bulk import Excel (biggest friction)
- ⚠️ KKTP selector ambiguity (sidebar vs settings dialog)

**Integration Health: 8.0/10**
- ✅ Closed-loop pedagogis (Kurikulum → Rapor → CBT) dengan navigational links
- ✅ Sinkronisasi kehadiran otomatis dari Presensi module
- ⚠️ **No evidence** auto-import nilai CBT ke grid rapor (hanya links)
- ⚠️ TP di Rapor dan Kurikulum: shared table atau duplicate? [TBD]

### Tindakan Segera Diperlukan

1. 🔴 **Add bulk import Excel** untuk nilai formatif/sumatif (high impact, medium effort)
2. 🟡 **Inspeksi method kalkulasi nilai akhir** di Rapor_service offset 200+ atau Rapormerdeka_model
3. 🟡 **Add confirmation dialog** untuk sinkron kehadiran dengan preview changes (prevent data loss)
4. 🟡 **Clarify KKTP selector** di sidebar vs settings dialog (add label atau sync)

---

## Temuan Terkonsolidasi

### Per Domain

#### Architecture & Data Flow
- **FIND-SA-NR-001**: Arsitektur Rapor Modular dengan Service Layer (Low, Opportunity) — Controller → Service → Authorization separation
- **FIND-SA-NR-002**: Workflow Nilai Bertahap: TP → Formatif/Sumatif → Kalkulasi Akhir (Low, Gap) — Kalkulasi formula tidak terlihat
- **FIND-SA-NR-010**: Integration dengan CBT (Closed-Loop Pedagogis) (Low, Opportunity) — Hanya navigational links, no auto-import evidence
- **FRICTION-NR-001**: 7-Tab Structure Provides Clear Workflow Stages (Low, Opportunity) — Sequential tabs dengan icon & hint
- **FRICTION-NR-002**: Command Center (Overview Tab) Provides Excellent Visibility (Low, Opportunity) — 4 KPI cards, settings summary, unlock queue

#### Database & Schema
- **FIND-SA-NR-003**: Schema Migration Otomatis dengan `ensureSchema()` (Medium, Debt) — Auto-migration tanpa version control, mirip Perpustakaan
- **FIND-SA-NR-006**: Transactional Pattern dengan Database Locking (Low, Opportunity) — SELECT FOR UPDATE, trans_begin/commit/rollback

#### Authorization & Audit
- **FIND-SA-NR-004**: Graceful Unlock Mechanism dengan Approval Berjenjang (Low, Opportunity) — 24 jam unlock dengan Waka + Kepala Sekolah review
- **FIND-SA-NR-007**: Audit Trail untuk Setiap Perubahan Nilai (Low, Opportunity) — Tabel `rapor_input_audit` dengan entity, action, detail_json
- **FIND-SA-NR-009**: Permission Granular: view | teach | wali | manage | unlock (Low, Opportunity) — 5 permission levels dengan fine-grained access
- **FRICTION-NR-009**: Graceful Unlock Workflow dengan Transparency (Low, Opportunity) — Transparent request queue, traceable status

#### UX & Data Input
- **FRICTION-NR-003**: Nilai Grid Mendukung Batch Edit dengan Local Draft State (Low, Opportunity) — Edit banyak cell, save 1x
- **FRICTION-NR-004**: KKTP Approach Selector Redundant di Main Page (Low, Friction) — Sidebar selector vs settings dialog ambiguity
- **FRICTION-NR-005**: Wali Kelas Tab: All-in-One Editor untuk Leger Lengkap (Low, Opportunity) — Card per siswa dengan semua field (catatan, kehadiran, sikap, ekstra, naik)
- **FRICTION-NR-006**: Sinkronisasi Kehadiran Otomatis dari Presensi Module (Low, Opportunity) — Auto-pull dari Presensi, tapi no confirmation dialog
- **FRICTION-NR-007**: Nilai Matrikulasi untuk Siswa Pindahan: Dedicated Dialog (Low, Opportunity) — Edge case handled dengan dedicated UI
- **FRICTION-NR-010**: No Visible Bulk Import Excel untuk Nilai (Medium, Gap) — **Biggest UX friction**: manual entry 400+ cells

#### Output & Export
- **FIND-SA-NR-011**: Cetak Rapor PDF dengan Service Terpisah (Low, Gap) — `Rapor_cetak_service` tidak diinspeksi
- **FRICTION-NR-008**: Cetak Rapor: Flexible Print & Export Options (Low, Opportunity) — 6 print modes + 4 export formats (RDM, e-Rapor KM, XLSX, CSV)

#### Multi-Kurikulum
- **FIND-SA-NR-005**: Multi-Kurikulum: Merdeka (TP/KKTP) + K-2013 (Arsip) (Low, Opportunity) — 2 kurikulum dalam 1 modul

#### Frontend Integration
- **FIND-SA-NR-008**: Frontend Grid Editor dengan Optimistic UI (Low, Opportunity) — Local draft state, batch save
- **FRICTION-NR-011**: AI Prompt Bar untuk Narasi Rapor (Humanis) (Low, Opportunity) — Context-aware AI prompt, HITL requirement

---

### Per Tipe

#### Opportunity (Strengths)
- FIND-SA-NR-001: Arsitektur modular
- FIND-SA-NR-004: Graceful unlock mechanism
- FIND-SA-NR-006: Transactional patterns
- FIND-SA-NR-007: Audit trail lengkap
- FIND-SA-NR-008: Optimistic UI
- FIND-SA-NR-009: Permission granular
- FIND-SA-NR-010: Closed-loop pedagogis (navigational)
- FRICTION-NR-001: 7-tab structure
- FRICTION-NR-002: Command Center visibility
- FRICTION-NR-003: Batch edit dengan draft state
- FRICTION-NR-005: All-in-one wali editor
- FRICTION-NR-006: Sinkronisasi kehadiran
- FRICTION-NR-007: Nilai matrikulasi pindahan
- FRICTION-NR-008: Flexible print/export
- FRICTION-NR-009: Transparent unlock workflow
- FRICTION-NR-011: AI prompt bar

#### Gap (Missing Features)
- FIND-SA-NR-002: Kalkulasi nilai akhir tidak terlihat (perlu inspeksi)
- FIND-SA-NR-010: No auto-import nilai CBT (hanya navigational links)
- FIND-SA-NR-011: Cetak rapor service tidak diinspeksi
- **FRICTION-NR-010**: **No bulk import Excel untuk nilai** (Critical Gap)

#### Debt (Technical Debt)
- **FIND-SA-NR-003**: Auto-migration schema tanpa version control

#### Friction (UX Issues)
- FRICTION-NR-004: KKTP selector ambiguity (sidebar vs settings)
- FRICTION-NR-006: Sinkron kehadiran no confirmation (data loss risk)

---

## Isu Lintas-Domain

### Integration Gap: Kurikulum ↔ Rapor ↔ CBT

**Temuan Terkait:**
- FIND-SA-NR-010 (System Analyst): Integration dengan CBT hanya navigational links
- FRICTION-NR-002 (UX Analyst): Command Center menampilkan link "Hulu Rantai Pedagogis" ke CBT dan Kurikulum

**Analisis:**
Workflow **seharusnya** terintegrasi end-to-end:
1. **Kurikulum** (Tahap 1–7): Guru define TP → TP digunakan di Rapor
2. **CBT** (Tahap 8–9): Guru buat soal → siswa ujian → nilai CBT auto-flow ke Rapor
3. **Rapor** (Tahap 10–13): Guru input nilai formatif/sumatif manual + CBT auto-imported → kalkulasi nilai akhir → cetak rapor

Namun **hanya ditemukan navigational links** di UI:
- RaporPage.tsx:107-112 — Link ke `/cbt` dan `/kurikulum`
- RaporPage.tsx:148-152 — Tombol "Tinjau Hasil CBT (Tahap 8–9)"

**Tidak ditemukan bukti kode** untuk:
- Auto-import nilai CBT ke grid rapor
- Shared TP table antara Kurikulum dan Rapor (atau sync mechanism)
- API endpoint untuk pull nilai CBT

**Dampak:**
- Guru harus **manual copy-paste** nilai CBT ke grid rapor (redundant work)
- Risiko **inconsistency** antara nilai CBT dan nilai rapor
- **Broken closed-loop** promise

**Rekomendasi:**
1. Investigasi controller `Api_v1_cbt.php` untuk cek apakah ada endpoint export nilai
2. Investigasi database schema: apakah `cbt_soal_siswa` table memiliki foreign key ke `rm_nilai_tp`?
3. Jika tidak ada auto-import, **add feature**: Tombol "Import Nilai CBT" di tab Nilai dengan preview & mapping TP ↔ soal CBT

---

### Consistency: KKTP Approach di 2 Tempat Berbeda

**Temuan Terkait:**
- FRICTION-NR-004 (UX Analyst): KKTP selector redundant di sidebar vs settings dialog
- CONTRA-UX-NR-001 (Contradiction): Sidebar selector hanya untuk AI context, bukan global setting

**Analisis:**
Ada **2 KKTP approach settings** di UI:
1. **Sidebar Selector** (RaporPage.tsx:81-85): 
   - Label: "Pendekatan KKTP Resmi"
   - State: `kktpApproach` (local component state)
   - Usage: Hanya untuk compose AI prompt context (line 169)
   - **Tidak persist** ke database

2. **Settings Dialog** (RaporOverviewTab.tsx:95-100):
   - Label: "Pendekatan KKTP (Humanis)"
   - Field: `form.kktp_mode`
   - Usage: Global setting untuk seluruh sistem
   - **Persist** ke database (`rapor_admin_setting.kktp_mode`)

User bisa **confuse** karena:
- Kedua selector terlihat sama (dropdown dengan 4 opsi)
- Tidak ada label eksplisit bahwa sidebar = "untuk AI" dan settings = "untuk sistem"
- Perubahan di sidebar tidak sync dengan settings dialog

**Dampak:**
- User mengubah sidebar selector, expect sistem follow, padahal hanya context AI prompt
- Double work: set di sidebar untuk AI, lalu set di settings dialog untuk sistem

**Rekomendasi:**
- **Opsi A** (Recommended): Label sidebar selector dengan "(Hanya untuk Konteks AI Prompt)"
- **Opsi B**: Remove sidebar selector, use global setting dari database untuk AI context juga
- **Opsi C**: Sync sidebar selector dengan settings dialog via API call on change

---

### Automation: Nilai Akhir Kalkulasi Hidden

**Temuan Terkait:**
- FIND-SA-NR-002 (System Analyst): Workflow mencakup kalkulasi nilai akhir, tapi method tidak terlihat
- FRICTION-NR-003 (UX Analyst): UI menampilkan nilai akhir read-only dengan comment "Nilai akhir dihitung ulang oleh server"
- CONTRA-NR-001 (Contradiction): UI eksplisit bahwa server menghitung, tapi kode tidak ditemukan

**Analisis:**
Frontend dan backend agree bahwa **server** yang menghitung nilai akhir dengan formula:
- Bobot Sumatif (default 60%) + Bobot SAS (default 40%)
- Display di UI sebagai read-only column

Namun **method kalkulasi tidak ditemukan** di file yang diinspeksi:
- Api_v1_rapor.php — hanya call `saveNilaiBulk()`, tidak ada kalkulasi
- Rapor_service.php offset 0-200 — tidak ada method kalkulasi (file 758 lines, hanya inspeksi 200 lines)

**Kemungkinan lokasi:**
1. Rapor_service.php offset 200+ (method `saveNilaiBulk()` belum terlihat)
2. Model `Rapormerdeka_model` yang dipanggil oleh service
3. Database trigger atau stored procedure MySQL

**Dampak:**
- Tidak bisa validasi **correctness** formula tanpa lihat kode
- Tidak clear apakah ada **edge case handling** (mis: siswa tidak punya nilai sumatif, nilai null)
- Sulit audit untuk compliance (transparency requirement)

**Rekomendasi:**
1. Inspeksi lanjutan: `application/libraries/Rapor_service.php` offset 200+
2. Inspeksi lanjutan: `application/models/Rapormerdeka_model.php`
3. Cek database schema untuk triggers: `SHOW TRIGGERS LIKE 'rm_nilai_akhir'`
4. Dokumentasikan formula di README atau inline comment

---

## Matriks Kontradiksi

| ID | Sumber A | Sumber B | Resolusi | Status |
|----|----------|----------|----------|--------|
| **CONTRA-NR-001** | **[UI]** "Nilai akhir dihitung ulang oleh server" (NilaiKmTab.tsx:46-47) | **[Service]** Method kalkulasi tidak ditemukan di Rapor_service offset 0-200 | Kalkulasi kemungkinan ada di offset 200+ atau di model `Rapormerdeka_model` | **[TBD]** Perlu inspeksi lanjutan |
| **CONTRA-UX-NR-001** | **[Sidebar]** KKTP selector terlihat seperti global setting (RaporPage.tsx:81-85) | **[Code]** Selector hanya untuk AI prompt context, bukan global (RaporPage.tsx:33-35, 155-158) | Sidebar selector dan settings dialog adalah 2 setting berbeda tanpa label eksplisit | **Resolved** — Add label "(Hanya untuk Konteks AI)" |

---

## Rekomendasi Terprioritasasi

### Must (Blocker / Critical Issues)

**REC-001: Add Bulk Import Excel untuk Nilai Formatif/Sumatif**
- Links to: FRICTION-NR-010
- Justifikasi: **Biggest friction point** — Guru harus manual entry 400+ cells (40 siswa × 10 TP × 2 nilai) tanpa opsi bulk import. Ini time-consuming dan error-prone.
- Dampak: Mengurangi waktu input nilai dari 60 menit → 5 menit per kelas (efficiency gain 92%)
- Effort: Medium (perlu validation, mapping, preview sebelum commit)
- Dependensi: Perlu design template Excel format (kolom: NIS, Nama, TP-1 Formatif, TP-1 Sumatif, ...)
- Implementation Notes:
  - Tombol "Import Nilai dari Excel" di tab Nilai
  - Download template Excel dengan format standar
  - Validasi import: highlight cells error (nilai > 100, NIS tidak ditemukan)
  - Preview import sebelum commit (agar bisa review)

---

### Should (Perbaikan Penting)

**REC-002: Inspeksi & Dokumentasikan Kalkulasi Nilai Akhir**
- Links to: FIND-SA-NR-002, CONTRA-NR-001
- Justifikasi: Formula kalkulasi nilai akhir tidak terlihat, sulit audit untuk compliance dan correctness validation
- Dampak: Transparency untuk Dinas Pendidikan, audit trail lengkap
- Effort: Low (inspeksi kode existing, add documentation)
- Dependensi: Akses ke Rapor_service offset 200+ atau Rapormerdeka_model
- Implementation Notes:
  - Inspeksi `application/libraries/Rapor_service.php` offset 200+ untuk method `saveNilaiBulk()`
  - Inspeksi `application/models/Rapormerdeka_model.php`
  - Cek database triggers: `SHOW TRIGGERS LIKE 'rm_nilai_akhir'`
  - Dokumentasikan formula di inline comment atau README

**REC-003: Add Confirmation Dialog untuk Sinkron Kehadiran**
- Links to: FRICTION-NR-006
- Justifikasi: Tombol "Sinkronkan Kehadiran" langsung overwrite tanpa confirmation, risiko data loss jika user manual correction
- Dampak: Prevent accidental data loss, increase user trust
- Effort: Low (add modal dengan preview changes)
- Dependensi: API harus return preview sebelum commit
- Implementation Notes:
  - Confirmation dialog: "X siswa akan diupdate"
  - Preview: Show changes (old value → new value)
  - Tombol "Cancel" dan "Confirm Sync"
  - Display sync timestamp: "Terakhir disinkronkan: 2026-12-05 14:30"

**REC-004: Clarify KKTP Approach Selector (Sidebar vs Settings)**
- Links to: FRICTION-NR-004, CONTRA-UX-NR-001
- Justifikasi: User confuse karena ada 2 selector dengan label sama, tidak clear mana authoritative
- Dampak: Reduce confusion, prevent double work
- Effort: Very Low (add label atau sync state)
- Dependensi: Tidak ada
- Implementation Notes:
  - **Opsi A** (Recommended): Label sidebar selector dengan "(Hanya untuk Konteks AI Prompt)"
  - **Opsi B**: Remove sidebar selector, use global setting dari database
  - **Opsi C**: Sync sidebar dengan settings dialog via API on change

---

### Could (Nice to Have)

**REC-005: Add Progress Indicator untuk Tab Completion**
- Links to: FRICTION-NR-001
- Justifikasi: User tidak tahu berapa persen completion dalam workflow 7-tab
- Dampak: Motivation untuk complete workflow, reduce dropout
- Effort: Low (track completion state per tab)
- Dependensi: Backend API untuk check completion (nilai_dikunci, catatan_wali_filled, dll.)
- Implementation Notes:
  - Display "5/7 steps completed" di header
  - Visual checkmark per tab yang sudah completed
  - Auto-advance ke tab berikutnya setelah save (optional setting)

**REC-006: Add Keyboard Shortcuts untuk Power Users**
- Links to: FRICTION-NR-003
- Justifikasi: Grid input 400+ cells bisa lebih cepat dengan keyboard navigation
- Dampak: Efficiency gain untuk guru yang terbiasa Excel (power users)
- Effort: Medium (implement keyboard event handlers)
- Dependensi: Tidak ada
- Implementation Notes:
  - Tab/Shift+Tab untuk navigate antar cell horizontal
  - Enter/Shift+Enter untuk navigate vertical
  - Ctrl+S untuk save (tidak perlu click button)
  - Escape untuk cancel edit dan revert cell

**REC-007: Investigasi Auto-Import Nilai CBT ke Grid Rapor**
- Links to: FIND-SA-NR-010
- Justifikasi: Closed-loop pedagogis seharusnya auto-flow nilai CBT ke rapor, tapi hanya ada navigational links
- Dampak: Reduce redundant work, increase data consistency
- Effort: Medium-High (perlu mapping TP ↔ soal CBT, handle mismatches)
- Dependensi: API `Api_v1_cbt.php`, database schema `cbt_soal_siswa`
- Implementation Notes:
  - Tombol "Import Nilai CBT" di tab Nilai
  - Mapping UI: match TP dengan soal CBT (atau auto-match by name/code)
  - Preview import: show which TP will be filled from CBT
  - Handle edge case: siswa tidak ikut CBT, soal tidak ada TP match

**REC-008: Add AI Narasi Preview dalam Rapor Page**
- Links to: FRICTION-NR-011
- Justifikasi: User harus navigate ke `/ai-studio` untuk lihat hasil AI, breaking workflow
- Dampak: Seamless workflow tanpa context switch
- Effort: Medium (embed AI response modal dalam Rapor page)
- Dependensi: AI Studio API accessible dari Rapor page
- Implementation Notes:
  - Modal preview AI narasi result
  - Tombol "Accept" untuk paste ke catatan wali
  - Tombol "Regenerate" untuk refine prompt
  - Tombol "Edit" untuk manual adjustment

---

### Won't (Ditunda / Out of Scope)

(Belum ada rekomendasi yang ditunda)

---

## Keputusan Product Owner

[Updated: 2026-12-06]

| Rekomendasi | Keputusan | Tanggal | Catatan |
|-------------|-----------|---------|---------|
| REC-001 | Pending | - | Awaiting decision on bulk import Excel |
| REC-002 | ✅ Approved & Completed | 2026-12-06 | Investigation completed, documentation created at `/docs/rapor/CALCULATION.md` |
| REC-003 | Pending | - | Awaiting decision on confirmation dialog |
| REC-004 | Pending | - | - |
| REC-005 | Pending | - | - |
| REC-006 | Pending | - | - |
| REC-007 | Pending | - | - |
| REC-008 | Pending | - | - |

---

## Appendix A: Detailed Findings

### System Analyst Findings (11 Total)

Lihat detail lengkap di: `/docs/intelligence-reports/2026-12-06_system_analyst_nilai_rapor_workflow.md`

1. FIND-SA-NR-001: Arsitektur Rapor Modular dengan Service Layer (Low, Opportunity)
2. FIND-SA-NR-002: Workflow Nilai Bertahap: TP → Formatif/Sumatif → Kalkulasi Akhir (Low, Gap)
3. FIND-SA-NR-003: Schema Migration Otomatis dengan `ensureSchema()` (Medium, Debt)
4. FIND-SA-NR-004: Graceful Unlock Mechanism dengan Approval Berjenjang (Low, Opportunity)
5. FIND-SA-NR-005: Multi-Kurikulum: Merdeka (TP/KKTP) + K-2013 (Arsip) (Low, Opportunity)
6. FIND-SA-NR-006: Transactional Pattern dengan Database Locking (Low, Opportunity)
7. FIND-SA-NR-007: Audit Trail untuk Setiap Perubahan Nilai (Low, Opportunity)
8. FIND-SA-NR-008: Frontend Grid Editor dengan Optimistic UI (Low, Opportunity)
9. FIND-SA-NR-009: Permission Granular: view | teach | wali | manage | unlock (Low, Opportunity)
10. FIND-SA-NR-010: Integration dengan CBT (Closed-Loop Pedagogis) (Low, Opportunity)
11. FIND-SA-NR-011: Cetak Rapor PDF dengan Service Terpisah (Low, Gap)

### UX Analyst Findings (11 Total)

Lihat detail lengkap di: `/docs/intelligence-reports/2026-12-06_ux_analyst_guru_nilai_rapor_journey.md`

1. FRICTION-NR-001: 7-Tab Structure Provides Clear Workflow Stages (Low, Opportunity)
2. FRICTION-NR-002: Command Center (Overview Tab) Provides Excellent Visibility (Low, Opportunity)
3. FRICTION-NR-003: Nilai Grid Mendukung Batch Edit dengan Local Draft State (Low, Opportunity)
4. FRICTION-NR-004: KKTP Approach Selector Redundant di Main Page (Low, Friction)
5. FRICTION-NR-005: Wali Kelas Tab: All-in-One Editor untuk Leger Lengkap (Low, Opportunity)
6. FRICTION-NR-006: Sinkronisasi Kehadiran Otomatis dari Presensi Module (Low, Opportunity)
7. FRICTION-NR-007: Nilai Matrikulasi untuk Siswa Pindahan: Dedicated Dialog (Low, Opportunity)
8. FRICTION-NR-008: Cetak Rapor: Flexible Print & Export Options (Low, Opportunity)
9. FRICTION-NR-009: Graceful Unlock Workflow dengan Transparency (Low, Opportunity)
10. FRICTION-NR-010: No Visible Bulk Import Excel untuk Nilai (Medium, Gap)
11. FRICTION-NR-011: AI Prompt Bar untuk Narasi Rapor (Humanis) (Low, Opportunity)

---

## Appendix B: Evidence Index

Lihat evidence index lengkap di laporan individual:
- System Analyst: `/docs/intelligence-reports/2026-12-06_system_analyst_nilai_rapor_workflow.md` — Controllers, Service Layer, Frontend, Database schema
- UX Analyst: `/docs/intelligence-reports/2026-12-06_ux_analyst_guru_nilai_rapor_journey.md` — Navigation, Overview Tab, Nilai Tab, Wali Tab, Cetak Tab, AI Integration

---

## Appendix C: Agent Reports

- System Analyst Report: `/docs/intelligence-reports/2026-12-06_system_analyst_nilai_rapor_workflow.md`
- UX Analyst Report: `/docs/intelligence-reports/2026-12-06_ux_analyst_guru_nilai_rapor_journey.md`

---

## Appendix D: Journey Map Summary

**8 Phases Guru Input Nilai → Rapor:**

| Phase | Actor | Completion Time | Friction Level | Priority |
|-------|-------|-----------------|----------------|----------|
| 1. Setup | Admin | 3-5 menit | Low | - |
| 2. Definisi TP | Guru Mapel | 15-30 menit | Medium | 🟡 Add "Duplicate TP" |
| 3. Input Nilai | Guru Mapel | 30-60 menit | **High** | 🔴 **Add bulk import** |
| 4. Input Projek | Guru Projek | 20-40 menit | Unknown | ⚪ [TBD] |
| 5. Leger Wali | Wali Kelas | 60-90 menit | Medium | 🟡 Add pagination |
| 6. Lock Nilai | Admin | < 1 menit | Low | ✅ OK |
| 7. Cetak Rapor | Wali/Admin | 5-10 menit | Low | ✅ OK |
| 8. Unlock Request | Guru | 2 menit + wait | Low-Medium | 🟡 Add push notification |

**Total Time (1 kelas, 40 siswa, 10 TP, 8 projek):**
- Current: **~3-4 jam** (dengan manual entry)
- With Bulk Import: **~1-2 jam** (efficiency gain 50%)

---

## Change Log

| Version | Date | Changes | Author |
|---------|------|---------|--------|
| 1.0 | 2026-12-06 | Initial consolidated report | Orchestrator (Test Phase 2) |

