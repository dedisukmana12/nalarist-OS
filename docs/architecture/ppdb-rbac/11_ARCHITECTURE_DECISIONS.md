# 11 — Architecture Decisions & Phase 2A Final Review

**Mode:** Read-Only Specification & Decision Summary

---

## 1. Key Architecture Decisions (ADRs)

| ADR | Decision | Rationale (`OBSERVED` / `INFERRED`) |
| :--- | :--- | :--- |
| **ADR-01** | Do **not** reuse `jabatan_guru` or `level_guru` for PPDB committee assignments. | `jabatan_guru` is guru-only, `(id_tp, id_smt)`-scoped, and suffers from `id_jabatan = 2` Waka collision (`OBSERVED`). |
| **ADR-02** | Scope PPDB assignments to `(id_tp, optional gelombang_id, valid_from, valid_until)` rather than `master_smt`. | `ppdb_gelombang` is scoped to `id_tp` and has no `id_smt` (`Ppdb_model.php` L18, `OBSERVED`). |
| **ADR-03** | Build `Ppdb_authorization.php` following `Bk_authorization` / `Rapor_authorization` pattern. | Matches NOS modular deny-by-default architecture (`OBSERVED`). |
| **ADR-04** | Reuse `Audit_logger` (`audit_logs`) for PPDB mutations and authorization denials. | Avoids duplicate audit tables; already tenant-aware (`Audit_logger.php`, `OBSERVED`). |
| **ADR-05** | Enforce Separation of Duties and Dual Approval server-side for `selection.approve`, `matriculation.execute`, and `payment` reversals. | Meets canonical security requirements and mirrors NOS `rapor`/`keuangan_institusi` maker-checker (`OBSERVED`). |

---

## 2. Infrastructure Reuse & Extension Summary

- **Reuse as-is (`OBSERVED`):** `Saas_bootstrap.php`, `Ion_auth`, `Audit_logger`, `master_tp`, `ppdb_gelombang`, `ppdb_jalur`, `ppdb_peserta`, `ppdb_berkas`, `Public_service.php`, `Api_v1_public.php`.
- **Extend (`OBSERVED` targets):** `Api_v1_policy.php` (remove `id_jabatan=2` Waka collision; add `ppdb` block to `permissions()`), `Ppdb.php` (replace temporary `kesiswaan.manage` with `Ppdb_authorization`), `frontend/src/types/api.ts` & `permissions.ts`.
- **Genuinely New (`INFERRED`):** `application/libraries/Ppdb_authorization.php`, PPDB RBAC tables (`ppdb_roles`, `ppdb_role_permissions`, `ppdb_committee_assignments`, `ppdb_approval_requests`), PPDB Admin SPA views.

---

## 3. Unresolved Decisions & Risks

1. **Tenant Feature Flag (`UNKNOWN`):** Should `ppdb` become its own `module_flags_json` key in `Saas_bootstrap.php` L91, or remain bundled under `kesiswaan`/`wakamad`?
2. **Legacy MVC vs. React SPA Cutover (`INFERRED`):** Whether Phase 2B builds the React PPDB Admin SPA immediately or secures `Ppdb.php` first and migrates UI in Phase 2C.
3. **Bootstrap Auto-Mapping Risk (`INFERRED`):** Tenants that previously relied on `id_jabatan = 2` without a `kesiswaan` group will need explicit committee assignment during Phase 2B-1 onboarding.

---

## 4. Recommended Implementation Sequence (Phase 2B)

1. Founder approves proposed schema (`ppdb_roles`, `ppdb_role_permissions`, `ppdb_committee_assignments`, `ppdb_approval_requests`) and ADRs.
2. Create tenant DB migration + idempotent template seeder + onboarding backfill script.
3. Implement `Ppdb_authorization.php` + unit/integration test suite in staging.
4. Wire `Ppdb_authorization` into `Ppdb.php` and `Api_v1_policy::permissions()`.
5. Remove `id_jabatan = 2` Waka collision in `Api_v1_policy.php`.
6. Execute full authenticated + SoD + multi-tenant + public regression test suite.

---

## 5. Explicit List of Actions Requiring Founder Approval

1. **Approve new tenant DB tables:** `ppdb_roles`, `ppdb_role_permissions`, `ppdb_committee_assignments`, `ppdb_approval_requests` (and optional `ppdb_permissions` table vs. PHP registry).
2. **Approve `Api_v1_policy.php` Waka fix:** Removing `id_jabatan = 2` from `$isWakaKurikulum`, `$isWakaKesiswaan`, `$isWakaSarpras`, `$isWakaHumas` (breaking change for tenants that have not yet assigned explicit `waka_*` / `kesiswaan` groups).
3. **Approve Dual-Approval Policy:** Confirm whether `matriculation.execute` requires dual approval in all schools or only when `status_bayar` / `status_kelulusan` was approved by the same user.
4. **Approve SaaS Feature Flag Policy:** Confirm whether `ppdb` stays under `kesiswaan` or gets an independent `saas_packages` module flag.
