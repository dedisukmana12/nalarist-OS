# 04 — Role Templates & Role-Permission Matrix

**Mode:** Specification (`INFERRED` standard templates + tenant-customizable role support)

---

## 1. Standard PPDB Role Templates

| Role Code | Template Name | Intended Organizational Actor |
| :--- | :--- | :--- |
| `ppdb_ketua` | Ketua Panitia PPDB | Waka Kesiswaan (explicitly assigned, NOT via `id_jabatan=2`) or appointed committee chair. |
| `ppdb_sekretaris` | Sekretaris / Operator PPDB | TU / Operator managing applicant intake, exports, and matriculation execution. |
| `ppdb_verifikator_berkas` | Verifikator Berkas | Staff/teachers assigned to check `ppdb_berkas` completeness & validity. |
| `ppdb_bendahara` | Bendahara PPDB | `bendahara` group or designated finance officer verifying `bukti_bayar`. |
| `ppdb_asesor` | Tim Asesor / Penguji | Teachers/BK assigned to interview/test applicants and record `nilai_tes`. |
| `ppdb_penentu_kelulusan` | Pengesah Kelulusan | Kepala Sekolah (`id_jabatan=1`) or designated final selection approver. |
| `ppdb_pengawas` | Pengawas / Auditor Internal | Read-only oversight (`ppdb.applicant.view_summary`, `ppdb.report.view`, `ppdb.audit.view`). |

Tenant-customizable roles (`is_system = 0`) may clone any template and toggle non-conflicting permissions within SoD guardrails.

---

## 2. Role-Permission Matrix

Legend: `Y` = Granted, `-` = Denied, `DA` = Granted with Dual-Approval / SoD constraint.

| Permission Key | `ppdb_ketua` | `ppdb_sekretaris` | `ppdb_verifikator_berkas` | `ppdb_bendahara` | `ppdb_asesor` | `ppdb_penentu_kelulusan` | `ppdb_pengawas` |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| `ppdb.applicant.view_summary` | Y | Y | Y | Y | Y | Y | Y |
| `ppdb.applicant.view_pii` | Y | Y | Y | Y | Y | Y | - |
| `ppdb.applicant.export` | Y | Y | - | - | - | Y | - |
| `ppdb.document.view` | Y | Y | Y | - | Y | Y | - |
| `ppdb.document.verify` | - | - | Y | - | - | - | - |
| `ppdb.payment.view` | Y | - | - | Y | - | Y | - |
| `ppdb.payment.verify` | - | - | - | Y | - | - | - |
| `ppdb.payment.export` | Y | - | - | Y | - | Y | Y |
| `ppdb.assessment.view` | Y | Y | - | - | Y | Y | - |
| `ppdb.assessment.score` | - | - | - | - | Y | - | - |
| `ppdb.selection.recommend` | Y | - | - | - | Y | - | - |
| `ppdb.selection.approve` | - | - | - | - | - | DA | - |
| `ppdb.selection.publish` | Y | Y | - | - | - | Y | - |
| `ppdb.matriculation.execute` | - | DA | - | - | - | - | - |
| `ppdb.report.view` | Y | Y | - | Y | - | Y | Y |
| `ppdb.config.manage` | Y | Y | - | - | - | Y | - |
| `ppdb.committee.manage` | Y | - | - | - | - | Y | - |
| `ppdb.audit.view` | Y | - | - | - | - | Y | Y |

*Note:* `admin` (Admin TI) has `ppdb.committee.manage` and `ppdb.config.manage` by default for system administration, but **must not** hold `ppdb.payment.verify` or `ppdb.selection.approve` silently without explicit assignment and audit logging.
