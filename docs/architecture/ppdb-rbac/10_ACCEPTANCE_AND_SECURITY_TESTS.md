# 10 — Acceptance & Security Test Criteria

**Mode:** Specification (`INFERRED` test gates required to close Phase 2B)

---

## 1. Functional & Authorization Acceptance Criteria

1. **Zero Unauthenticated Access:** Unauthenticated requests to all PPDB admin views/APIs return `401` (JSON) or `auth` redirect (`0` PII bytes).
2. **Waka Disambiguation:**
   - A guru with `id_jabatan = 2` (and NO `kesiswaan`/`waka_kesiswaan` group or PPDB assignment) is **DENIED (`403`)** on all PPDB admin endpoints.
   - Waka Kurikulum, Waka Sarpras, and Waka Humas cannot access `ppdb/kelola` or PPDB mutations unless explicitly assigned a PPDB committee role.
3. **Granular Least Privilege:**
   - `ppdb_verifikator_berkas` can verify documents (`ppdb.document.verify`) and view applicant PII, but receives `403` on `verifikasi_bayar`, `putusan_seleksi`, and `matrikulasi_siswa`.
   - `ppdb_bendahara` can execute `verifikasi_bayar` (`ppdb.payment.verify`), but receives `403` on `putusan_seleksi` and `matrikulasi_siswa`.
   - `ppdb_asesor` can score/recommend (`ppdb.assessment.score`, `ppdb.selection.recommend`), but receives `403` on `verifikasi_bayar` and `ppdb.selection.approve`.
4. **Scope Enforcement (Period, Wave, Validity, Revocation):**
   - Assignment for `id_tp = 3` cannot mutate `ppdb_gelombang` belonging to `id_tp = 4`.
   - Assignment for `gelombang_id = 1` cannot mutate applicants in `gelombang_id = 2`.
   - Expired (`valid_until < NOW()`) or revoked (`status = 'revoked'`) assignments fail closed (`403`).
5. **Separation of Duties & Dual Approval:**
   - Same user cannot both recommend (`ppdb.selection.recommend`) and finalize (`ppdb.selection.approve`) the same applicant.
   - Actor with `ppdb.committee.manage` cannot assign any PPDB role to **self** (`target_user_id === actor_user_id`) or assign an incompatible role pair (`403`/`409`).
   - `matrikulasi_siswa` (`Ppdb_model::migrateToMasterSiswa()`) rejects applicants whose `status_kelulusan !== 'lulus'` or `status_bayar NOT IN ('lunas', 'gratis')` with zero `master_siswa`/`kelas_siswa` inserts.
6. **Tenant Isolation & Audit Trail:**
   - Tenant A committee assignment has zero effect in Tenant B (`nos_t_b`).
   - Every mutation and `403` denial creates a corresponding `audit_logs` entry with `user_id`, `school_id`, `action`, `target_id`, and `metadata_json`.
   - `Audit_logger::log()` resolves `school_id > 0` from `nos_saas_master.saas_tenants` (`kode_tenant = NOS_TENANT_CODE`) when `session->userdata('school_id')` is `0`, and never throws an uncaught exception if master DB lookup fails.
7. **Public Portal Regression:** Public registration, applicant login, status check, document upload, and payment proof upload (`/api/v1/public/ppdb/*`) remain 100% operational.
