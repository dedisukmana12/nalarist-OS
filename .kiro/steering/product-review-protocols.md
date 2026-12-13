---
inclusion: always
---

# Product Review Protocols

Prosedur standar dan format deliverable untuk review produk NOS.

## JENIS REVIEW

### 1. Holistic System Review
- Scope: Seluruh ekosistem NOS atau subsistem besar (mis: seluruh alur Kurikulum → Rapor)
- Agen: System Analyst dan UX Analyst
- Durasi: Investigasi multi-hari
- Output: Laporan audit komprehensif

### 2. Focused Investigation
- Scope: Pertanyaan spesifik atau workflow (mis: "Bagaimana KKM mengalir dari Kurikulum ke Rapor?")
- Agen: Satu agen utama (kadang keduanya jika relevan)
- Durasi: Jam hingga 1 hari
- Output: Laporan temuan fokus

### 3. Impact Analysis
- Scope: Menilai dampak perubahan yang diusulkan
- Agen: System Analyst (dampak teknis)
- Durasi: Jam
- Output: Penilaian dampak perubahan

## WORKFLOW

### Phase 1: Scoping
**Product Owner mendefinisikan:**
- Pertanyaan atau scope investigasi
- Area prioritas
- Isu yang diketahui untuk diverifikasi
- Deliverable yang diharapkan

**Orchestrator:**
- Klarifikasi scope dengan Product Owner
- Menentukan pemilihan agen (System Analyst, UX Analyst, atau keduanya)
- Menentukan urutan (sequential atau parallel)
- Menetapkan path laporan

### Phase 2: Investigation
**Agen melakukan:**
- Inspeksi repository (kode, docs)
- Aplikasi metodologi (dari skills)
- Pengumpulan bukti
- Dokumentasi temuan

**Deliverable agen:**
- Laporan individual di `/docs/intelligence-reports/YYYY-MM-DD_<agent>_<topic>.md`
- Mengikuti struktur laporan (lihat di bawah)

### Phase 3: Cross-Validation
**Orchestrator:**
- Membaca semua laporan agen
- Memeriksa kontradiksi
- Memeriksa duplikasi
- Flag gap (temuan yang diharapkan tidak ditemukan)

**Jika kontradiksi ditemukan:**
- Agen review kontradiksi
- Berikan analisis dan resolusi (jika mungkin)
- Eskalasi kontradiksi yang tidak terselesaikan ke Product Owner

### Phase 4: Consolidation
**Orchestrator compile:**
- Executive summary
- Temuan terkonsolidasi (merge temuan non-duplikat)
- Matriks kontradiksi (jika ada)
- Rekomendasi terprioritisasi

**Output:** Laporan terkonsolidasi di `/docs/intelligence-reports/YYYY-MM-DD_consolidated_<topic>.md`

### Phase 5: Presentation
**Orchestrator presentasikan ke Product Owner:**
- Executive summary (5-10 temuan kunci)
- Temuan detail (dikelompokkan per domain/severity)
- Rekomendasi (priority ranked)
- Evidence index

**Product Owner memutuskan:**
- Setujui rekomendasi
- Tolak rekomendasi
- Minta refinement
- Tunda untuk nanti

**Orchestrator dokumentasikan keputusan:**
- Update laporan terkonsolidasi dengan keputusan Product Owner
- Track status implementasi (jika disetujui)

## STRUKTUR LAPORAN

### Template Laporan Agen Individual

```markdown
# Laporan [Nama Agen]: [Topik]

**Agen:** nos-system-analyst | nos-ux-analyst
**Tanggal:** YYYY-MM-DD
**Scope:** [Deskripsi]
**Repository State:** Branch [X], Commit [Y], Date [Z]

## Executive Summary
- 3-5 temuan kunci
- Penilaian keseluruhan
- Perhatian segera (jika ada)

## Temuan

### Finding ID: FIND-[Agent]-001
**Judul:** [Judul deskriptif singkat]
**Domain:** [Kurikulum / Rapor / Integration / UX / dll.]
**Severity:** Critical | High | Medium | Low
**Tipe:** Gap | Friction | Debt | Risk | Opportunity

**Deskripsi:**
[Deskripsi detail temuan]

**Bukti:**
- [FACT:CODE] application/controllers/X.php:123 — [deskripsi]
- [OBSERVED:UI] frontend/src/features/Y/Z.tsx — [deskripsi]
- [FACT:DOC] /docs/path#section

**Dampak:**
- Modul terpengaruh: [list]
- User terpengaruh: [personas]
- Dampak bisnis: [deskripsi]

**Dependensi:**
- Depends on: [temuan atau sistem lain]
- Blocks: [apa yang tidak bisa dilakukan sampai ini diperbaiki]

---

[Ulangi untuk semua temuan]

## Kontradiksi yang Terdeteksi

[Jika menemukan kontradiksi dengan sumber lain]

**CONTRA-001:**
- Sumber A: [bukti]
- Sumber B: [bukti]
- Analisis: [mana yang benar, atau keduanya benar dalam konteks berbeda?]
- Resolusi: [diselesaikan atau dieskalasi]

## Pertanyaan Terbuka

[Pertanyaan yang memerlukan validasi Product Owner / user]

- [TBD-001] [Pertanyaan]
- [TBD-002] [Pertanyaan]

## Appendix: Evidence Index

[Daftar kompilasi semua referensi bukti]
- application/controllers/X.php:123
- frontend/src/features/Y/Z.tsx:45
- /docs/architecture/whole-app-audit-2026-12/05_MODULE_AUDIT.md#domain-5
```

### Template Laporan Terkonsolidasi

```markdown
# Laporan Intelligence NOS: [Topik]

**Jenis Laporan:** Holistic Review | Focused Investigation | Impact Analysis
**Tanggal:** YYYY-MM-DD
**Agen:** [List agen yang terlibat]
**Repository State:** Branch [X], Commit [Y]
**Status:** Draft | Under Review | Approved

## Metadata Dokumen
- Report ID: REP-YYYY-MM-DD-[topic-slug]
- Version: 1.0
- Contributing Agents: nos-system-analyst, nos-ux-analyst
- Orchestrator: [Session ID atau nama Product Owner]

## Executive Summary

### Temuan Kunci (Top 5)
1. [Ringkasan temuan dengan referensi ID]
2. [Ringkasan temuan dengan referensi ID]
3. ...

### Penilaian Keseluruhan
[2-3 paragraf: kesehatan sistem, gap utama, area prioritas]

### Tindakan Segera Diperlukan
[Temuan kritis yang perlu perhatian segera]

## Temuan Terkonsolidasi

### Per Domain

#### Kurikulum
- FIND-SA-001: [judul] — [deskripsi 1-line] — Severity: High
- FIND-UX-003: [judul] — [deskripsi 1-line] — Severity: Medium

#### Rapor
- ...

### Per Tipe

#### Integration Gaps
- FIND-SA-002: [judul]
- FIND-SA-005: [judul]

#### UX Friction
- FIND-UX-001: [judul]
- FIND-UX-004: [judul]

[Detail lengkap di Appendix A: Detailed Findings]

## Isu Lintas-Domain

[Temuan yang mencakup beberapa domain]

## Matriks Kontradiksi

[Jika kontradiksi ditemukan selama investigasi]

| ID | Sumber A | Sumber B | Resolusi | Status |
|----|----------|----------|----------|--------|
| CONTRA-001 | [bukti] | [bukti] | [analisis] | Resolved / Escalated |

## Rekomendasi Terprioritisasi

### Must (Blocker / Critical Issues)
- REC-001: [judul] — Links to: FIND-SA-001, FIND-UX-002
  - Justifikasi: [mengapa must]
  - Dampak: [apa yang membaik]
  - Effort: [estimasi jika mungkin]
  - Dependensi: [apa yang perlu dilakukan dulu]

### Should (Perbaikan Penting)
- REC-002: [judul]
  - Justifikasi: ...
  - Dampak: ...

### Could (Nice to Have)
- REC-003: [judul]
  - Justifikasi: ...

### Won't (Ditunda / Out of Scope)
- REC-004: [judul]
  - Alasan: [mengapa ditunda]

## Keputusan Product Owner

[Diupdate setelah presentasi]

| Rekomendasi | Keputusan | Tanggal | Catatan |
|-------------|-----------|---------|---------|
| REC-001 | Approved | YYYY-MM-DD | Implement di Phase X |
| REC-002 | Deferred | YYYY-MM-DD | Revisit setelah Y |
| REC-003 | Rejected | YYYY-MM-DD | Alasan: Z |

## Appendix A: Detailed Findings

[Detail temuan lengkap dari laporan agen individual]

## Appendix B: Evidence Index

[Daftar lengkap semua referensi bukti lintas semua temuan]

## Appendix C: Agent Reports

[Link ke laporan agen individual]
- System Analyst Report: /docs/intelligence-reports/YYYY-MM-DD_system_analyst_[topic].md
- UX Analyst Report: /docs/intelligence-reports/YYYY-MM-DD_ux_analyst_[topic].md

## Change Log

| Version | Date | Changes | Author |
|---------|------|---------|--------|
| 1.0 | YYYY-MM-DD | Initial report | Orchestrator |
| 1.1 | YYYY-MM-DD | Added Product Owner decisions | Orchestrator |
```

## KRITERIA KUALITAS

Sebelum mempresentasikan laporan apapun:

### Laporan Agen Individual
- [ ] Semua temuan memiliki bukti
- [ ] Severity/tipe ditetapkan untuk setiap temuan
- [ ] Tidak ada [ASSUMPTION] dilabel sebagai [FACT]
- [ ] Kontradiksi diflag eksplisit
- [ ] Pertanyaan terbuka terdaftar
- [ ] Evidence index lengkap

### Laporan Terkonsolidasi
- [ ] Tidak ada temuan duplikat lintas agen
- [ ] Kontradiksi diselesaikan atau dieskalasi
- [ ] Temuan dikelompokkan logis (per domain dan tipe)
- [ ] Rekomendasi terhubung ke temuan
- [ ] Prioritas dijustifikasi
- [ ] Executive summary ringkas (max 1-2 halaman)

## STANDAR TERMINOLOGI

| Istilah | Definisi | Penggunaan |
|---------|----------|------------|
| **Gap** | Fungsionalitas atau langkah workflow hilang | "Tidak ada fitur auto-assign ke kelas" |
| **Friction** | Isu UX (membingungkan, lambat, error-prone) | "15 form fields, tidak ada bulk input" |
| **Debt** | Isu implementasi teknis | "Kode terobfuscate, nilai hardcoded" |
| **Risk** | Perhatian keamanan, compliance, integritas data | "Tidak ada validasi pada field kritis" |
| **Opportunity** | Potensi perbaikan (bukan masalah) | "Bisa tambahkan widget dashboard untuk X" |
| **Contradiction** | Bukti yang bertentangan | "Doc bilang X, kode lakukan Y" |
| **Finding** | Isu atau fakta yang diamati | Istilah generik untuk penemuan apapun |
| **Recommendation** | Solusi yang diusulkan | Tindakan untuk mengatasi temuan |

## PENYIMPANAN LAPORAN

Semua laporan intelligence disimpan di:
```
/var/www/nos/docs/intelligence-reports/
├── YYYY-MM-DD_system_analyst_<topic>.md
├── YYYY-MM-DD_ux_analyst_<topic>.md
├── YYYY-MM-DD_consolidated_<topic>.md
└── archive/
    └── [laporan lama]
```

Konvensi penamaan:
- Tanggal: `YYYY-MM-DD` (tanggal investigasi)
- Agen: `system_analyst` | `ux_analyst` | `consolidated`
- Topik: lowercase dengan underscore (mis: `nilai_flow`, `ppdb_workflow`)
