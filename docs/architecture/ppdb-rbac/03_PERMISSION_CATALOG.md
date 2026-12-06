# 03 — Granular PPDB Permission Catalog

**Mode:** Specification (`INFERRED` target catalog replacing coarse `kesiswaan.manage`)

---

## 1. Permission Naming Convention

`<module>.<resource>.<action>` — all permissions default to **DENY** unless explicitly granted by an active, scope-matching PPDB role assignment.

---

## 2. Granular Permission Catalog

| Permission Key | Category | Description & Scope | Replaces |
| :--- | :--- | :--- | :--- |
| `ppdb.applicant.view_summary` | Applicant Data | View anonymized/aggregate counts and wave statistics (no PII). | `kesiswaan.manage` |
| `ppdb.applicant.view_pii` | Applicant Data | View applicant personal data (NIK, NISN, address, parent contacts) in `kelola` / detail views. | `kesiswaan.manage` |
| `ppdb.applicant.export` | Reporting / Data | Export full applicant lists containing PII (CSV/Excel/PDF). | `kesiswaan.manage` |
| `ppdb.document.view` | Document Verification | View/download uploaded applicant documents (`ppdb_berkas`). | `kesiswaan.manage` |
| `ppdb.document.verify` | Document Verification | Mark documents `valid` / `tidak_valid` and update `status_berkas`. | `kesiswaan.manage` |
| `ppdb.payment.view` | Payment | View registration fee status and uploaded payment proof (`bukti_bayar`). | `kesiswaan.manage` |
| `ppdb.payment.verify` | Payment | Approve or reject registration payment (`verifikasi_bayar`: `lunas` / `belum_bayar`). | `kesiswaan.manage` |
| `ppdb.payment.export` | Payment / Reporting | Export payment reconciliation & fee-status summary (without full applicant PII). | `kesiswaan.manage` |
| `ppdb.assessment.view` | Assessment | View test/interview scores (`nilai_tes`) and assessment notes. | `kesiswaan.manage` |
| `ppdb.assessment.score` | Assessment | Input or update applicant assessment/test scores (`nilai_tes`, `catatan_seleksi`). | `kesiswaan.manage` |
| `ppdb.selection.recommend` | Selection | Propose/recommend selection outcome (`lulus`, `cadangan`, `tidak_lulus`) without finalizing. | `kesiswaan.manage` |
| `ppdb.selection.approve` | Selection | Finalize/approve selection decision (`status_kelulusan`) — subject to SoD/dual-approval. | `kesiswaan.manage` |
| `ppdb.selection.publish` | Result Publication | Publish/unpublish finalized selection results to public applicant portal. | `kesiswaan.manage` |
| `ppdb.matriculation.execute` | Student Matriculation | Promote `lulus` applicant into `master_siswa` & `kelas_siswa` (`matrikulasi_siswa`). | `kesiswaan.manage` |
| `ppdb.report.view` | Reporting | View operational, financial-summary, and admission funnel reports. | `kesiswaan.manage` |
| `ppdb.config.manage` | Configuration | Create/edit `ppdb_gelombang`, `ppdb_jalur`, quotas, fees, and dates. | `kesiswaan.manage` |
| `ppdb.committee.manage` | Committee & RBAC Admin | Assign/revoke user PPDB roles, manage wave scope, and customize tenant PPDB roles. | `kesiswaan.manage` |
| `ppdb.audit.view` | Audit | View PPDB-scoped `audit_logs` and approval history. | (New) |

---

## 3. Non-Implication Guarantee

- Holding `ppdb.document.verify` or `ppdb.assessment.score` **never** implies `ppdb.payment.verify`, `ppdb.selection.approve`, or `ppdb.matriculation.execute`.
- Holding `ppdb.payment.verify` **never** implies `ppdb.selection.approve` or `ppdb.matriculation.execute`.
- Holding `ppdb.config.manage` or `ppdb.committee.manage` **never** automatically grants `ppdb.payment.verify` or `ppdb.selection.approve` unless explicitly assigned and permitted by SoD rules.
