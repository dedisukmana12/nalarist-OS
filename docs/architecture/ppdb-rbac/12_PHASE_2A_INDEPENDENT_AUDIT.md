# 12 — Phase 2A Independent Architecture Document Audit

**Audit Mode:** Strict Read-Only Verification (No source code, DB schema, or migration changes)  
**Repository:** `/var/www/nos`  
**Audited Directory:** `docs/architecture/ppdb-rbac/` (`01` through `11`)  
**Audit Date:** 2026-12-06  

---

## 1. Executive Verdict

**Audit Verdict:** **PASS WITH CONDITIONS**

All 11 Phase 2A architecture documents exist, are readable, and accurately map the core NOS infrastructure (`Saas_bootstrap.php`, `Ion_auth`, `Api_v1_policy.php`, `Audit_logger.php`, `Ppdb_model.php`, `Ppdb.php`, `level_guru`, `jabatan_guru`, and React `permissions.ts`). However, independent source-code verification uncovered **3 cross-document inconsistencies**, **1 `Audit_logger` tenant-lookup bug risk**, and **8 additional legacy controllers** outside `Api_v1_policy.php` that also rely on the ambiguous `id_jabatan = 2`. These must be addressed or explicitly scoped before Phase 2B implementation begins.

---

## 2. Document Completeness Matrix

| Document | Exists & Readable | Technical Detail | Completeness Assessment | Classification |
| :--- | :---: | :---: | :--- | :--- |
| `01_CURRENT_STATE_ARCHITECTURE.md` | Yes (`644`) | High | Accurately maps tenant isolation, IonAuth groups, `level_guru`, `Api_v1_policy`, `Audit_logger`, and `Ppdb_model`. | `OBSERVED` |
| `02_TARGET_HYBRID_RBAC_ARCHITECTURE.md` | Yes (`644`) | High | Clearly defines `Ppdb_authorization` evaluation flow and reuse/extend/new boundaries. | `OBSERVED` / `INFERRED` |
| `03_PERMISSION_CATALOG.md` | Yes (`644`) | High | Covers all 17 granular `ppdb.*` permissions and non-implication rules. Missing `ppdb.view`/`ppdb.manage` top-level mapping used in doc `08`. | `INFERRED` |
| `04_ROLE_PERMISSION_MATRIX.md` | Yes (`644`) | Medium-High | Defines 7 role templates and matrix. Contains one unqualified sub-scope (`Y (pay only)` for export) not in doc `03`. | `INFERRED` |
| `05_COMMITTEE_ASSIGNMENT_MODEL.md` | Yes (`644`) | High | Justifies why `jabatan_guru` and `users_groups` cannot be reused; proposes 5 additive tenant tables with lifecycle states. | `OBSERVED` / `INFERRED` |
| `06_TENANT_PERIOD_SECURITY_MODEL.md` | Yes (`644`) | High | Correctly distinguishes `ppdb_gelombang.id_tp` from `master_smt` and isolates `id_jabatan = 2` collision. | `OBSERVED` / `INFERRED` |
| `07_SEPARATION_OF_DUTIES.md` | Yes (`644`) | High | Defines incompatible roles, maker-checker rules, and `audit_logs` metadata. Needs explicit anti-self-escalation rule for `ppdb.committee.manage`. | `INFERRED` |
| `08_API_AND_FRONTEND_AUTHORIZATION_CONTRACT.md` | Yes (`644`) | Medium | Defines HTTP `401`/`403`/`409`, `/bootstrap` JSON, and React `permissions.ts`. Uses underscored keys (`view_pii`) vs. dotted keys in doc `03` without an explicit mapping table. | `OBSERVED` / `INFERRED` |
| `09_MIGRATION_STRATEGY.md` | Yes (`644`) | Medium-High | Defines 4-step zero-downtime rollout and additive rollback. | `INFERRED` |
| `10_ACCEPTANCE_AND_SECURITY_TESTS.md` | Yes (`644`) | High | Covers unauthenticated, Waka disambiguation, least privilege, scope, SoD, tenant isolation, and public regression gates. | `INFERRED` |
| `11_ARCHITECTURE_DECISIONS.md` | Yes (`644`) | High | Summarizes 5 ADRs, reuse/extend/new, risks, sequence, and founder approvals. | `OBSERVED` / `INFERRED` |

---

## 3. Cross-Document Consistency Findings

1. **Permission Key Format Mismatch (`03_PERMISSION_CATALOG.md` vs. `08_API_AND_FRONTEND_AUTHORIZATION_CONTRACT.md` — Medium):**
   - Doc `03` defines 3-part dotted keys (`ppdb.applicant.view_pii`, `ppdb.payment.verify`, `ppdb.selection.approve`), whereas Doc `08` Section 2 exposes flat underscored keys under `permissions.ppdb` (`view`, `manage`, `view_pii`, `payment_verify`, `selection_approve`).
   - Additionally, Doc `08` includes `view` and `manage` (required by `ModulePermission` in `frontend/src/types/api.ts`), which are not listed in Doc `03`.
   - **Required Fix:** Define a canonical 1:1 mapping in Doc `08` (e.g., `ppdb.applicant.view_summary` -> `ppdb.view` / `ppdb.view_summary`, and clarify whether `ppdb.manage` is `false` or derived).
2. **Unmodeled Sub-Scope in Matrix (`04_ROLE_PERMISSION_MATRIX.md` vs. `03_PERMISSION_CATALOG.md` — Low):**
   - Doc `04` grants `ppdb_bendahara` `Y (pay only)` for `ppdb.applicant.export`, which has no corresponding permission key or filter contract in Doc `03` or Doc `08`.
   - **Required Fix:** Either add `ppdb.payment.export` to Doc `03` or remove the special-case qualifier.
3. **Self-Assignment Privilege Escalation Gap (`04_ROLE_PERMISSION_MATRIX.md` vs. `07_SEPARATION_OF_DUTIES.md` — Medium):**
   - Doc `04` grants `ppdb_ketua` both `ppdb.selection.recommend` and `ppdb.committee.manage`. Doc `07` blocks `ppdb_ketua` from self-assigning `ppdb.payment.verify`, but does not explicitly forbid `ppdb_ketua` from assigning `ppdb_penentu_kelulusan` (`ppdb.selection.approve`) to themselves.
   - **Required Fix:** Explicitly enforce in `Ppdb_authorization` / assignment service that `ppdb.committee.manage` cannot assign any role to **self** (`target_user_id === actor_user_id`) or assign any role incompatible with the target user's existing active roles.

---

## 4. Evidence Verification Matrix

| Claim in Phase 2A Docs | Independent Verification Result | Exact Source / DB Evidence | Classification |
| :--- | :--- | :--- | :--- |
| DB-per-tenant isolation via `HTTP_HOST` | Confirmed | `application/core/Saas_bootstrap.php` L34–L138 (`NOS_TENANT_DB`, `saas_domains` + `saas_tenants`) | `OBSERVED` |
| `level_guru` has only 6 rows; `2` = generic Waka | Confirmed in `nos_t_demo` | `nos_t_demo.level_guru`: `1=Kepala Sekolah`, `2=Wakil Kepala Sekolah`, `3=BK`, `4=Walikelas`, `5=Guru`, `6=KA TU` | `OBSERVED` |
| `nos_t_demo.groups` has 7 default groups | Confirmed in `nos_t_demo` | `admin`, `guru`, `siswa`, `orangtua`, `kesiswaan`, `bk`, `bendahara` (`waka_*` not seeded by default) | `OBSERVED` |
| `jabatan_guru` is `(id_tp, id_smt)` & guru-only | Confirmed | `application/controllers/Api_v1_master.php` L652–L682 (`id_guru`, `id_tp`, `id_smt`) | `OBSERVED` |
| `ppdb_gelombang` uses `id_tp` and has no `id_smt` | Confirmed | `application/models/Ppdb_model.php` L15–L27 | `OBSERVED` |
| `Ppdb_model::migrateToMasterSiswa` checks `lulus` but NOT `status_bayar` | Confirmed | `application/models/Ppdb_model.php` L288–L293 (checks `status_kelulusan === 'lulus'` and `empty($peserta->id_siswa_migrasi)` only) | `OBSERVED` |
| `Audit_logger` provides `audit_logs` table | Confirmed, **with bug risk** | `application/libraries/Audit_logger.php` L34–L87 (`schools` vs `saas_tenants` mismatch — see Section 6) | `OBSERVED` |
| Frontend `UserPermissions` / `canAccessModule` | Confirmed | `frontend/src/types/api.ts` L56–L97; `frontend/src/lib/permissions.ts` L55–L64 | `OBSERVED` |

---

## 5. Waka Authorization Investigation Results

The prior `grep` command exited with code `2` solely because `grep` traversed `application/cache/sessions/*` (`Permission denied`). Re-running with `--exclude-dir=cache --exclude-dir=logs` exited with code `0` (`OBSERVED`).

1. **Computation & Propagation of `waka_bidang` (`OBSERVED`):**
   - `application/controllers/Api_v1.php` L198–L215 computes `waka_bidang` **only** inside `elseif ($guru)` via `array_values(array_intersect(['waka_kurikulum', 'waka_kesiswaan', 'waka_sarpras', 'waka_humas'], $groups))`.
   - Note: `nos_t_demo.groups` uses `kesiswaan` (id `5`), **not** `waka_kesiswaan` (`OBSERVED`).
2. **Consumers of `waka_bidang` (`OBSERVED`):**
   - `frontend/src/types/api.ts` L95 (`waka_bidang?: string[]`).
   - `frontend/src/features/home/HomeLauncherPage.tsx` L75 & L84 (`const wakaBidang = boot.user.jabatan?.waka_bidang ?? []`).
   - **Zero** backend authorization libraries or controllers consume `waka_bidang` (`OBSERVED`).
3. **Privilege Escalation via Generic Waka (`OBSERVED`):**
   - `application/libraries/Api_v1_policy.php` L222–L225 ORs `$this->hasJabatan($jabatanIds, [2])` into `$isWakaKurikulum`, `$isWakaKesiswaan`, `$isWakaSarpras`, and `$isWakaHumas`. Any `id_jabatan = 2` user passes `kesiswaan.manage`, `cbt.manage`, `rapor.manage`, `sarpras`, `humas`, and `webprofile`.
4. **Frontend vs. Backend Alignment (`OBSERVED`):**
   - Backend `Api_v1_policy::permissions($user)` drives `boot.user.permissions` (`Api_v1.php` L231), so frontend `canAccessModule()` mirrors the same over-broad `id_jabatan = 2` grant.
5. **Other Endpoints Using Ambiguous `id_jabatan = 2` Directly (`OBSERVED`):**
   - `application/controllers/Kesiswaan.php` L43 (`in_array(..., [1, 2])`)
   - `application/controllers/Kurikulum.php` L727 (`in_array(..., [1, 2])`)
   - `application/controllers/Humas.php` L39 (`in_array(..., [1, 2])`)
   - `application/controllers/Sarpras.php` L39 (`in_array(..., [1, 2, 6])`)
   - `application/controllers/Sdmgtk.php` L39 (`in_array(..., [1, 2, 6])`)
   - `application/controllers/Presensi.php` L47 (`in_array(..., [1, 2, 6])`)
   - `application/controllers/Persuratan.php` L47 (`in_array(..., [1, 2, 6])`)
   - `application/controllers/Api_v1.php` L469 (`in_array(..., [1, 2])`)
   - `application/controllers/Dashboard.php` L124 (assigns `'id_jabatan' => '2'` for `kesiswaan` group)

---

## 6. Tenant and Period Model Verification

- **Tenant Isolation (`OBSERVED`):** All proposed PPDB RBAC tables live in `NOS_TENANT_DB` (`nos_t_<kode>`), matching `ppdb_*` and `users` isolation. No cross-tenant conflict exists with `Api_v1_policy` or `Ion_auth`.
- **Period Model (`OBSERVED`):** Scoping PPDB assignments to `(id_tp, optional gelombang_id)` aligns with `ppdb_gelombang.id_tp` and avoids `jabatan_guru`'s `(id_tp, id_smt)` semester coupling.
- **`Audit_logger` Tenant Lookup Risk (`OBSERVED`):** `Audit_logger.php` L76 reads `session->userdata('school_id')` (which is not set by `Auth.php` / `Ion_auth.php`, `OBSERVED`), then falls back at L80–L86 to `$master->get_where('schools', ['kode' => NOS_TENANT_CODE])`. However, `Saas_bootstrap.php` L66 queries `saas_tenants` (`kode_tenant`), **not** `schools` (`kode`), and L82–L83 are outside the `try/catch` at L119. If `nos_saas_master.schools` does not exist, calling `Audit_logger::log()` without `school_id` in session could fail.

---

## 7. Security Gaps

1. **High — `Audit_logger` `school_id` Fallback Risk (`OBSERVED`):** Must verify/fix `Audit_logger.php` L80–L86 (`saas_tenants` vs `schools`) before relying on it for PPDB security audit trails.
2. **Medium — `ppdb.committee.manage` Self-Assignment (`INFERRED`):** Doc `04` + Doc `07` need an explicit rule forbidding `committee.manage` from assigning roles to self or bypassing SoD.
3. **Medium — Legacy Controllers Still Use `id_jabatan = 2` (`OBSERVED`):** Fixing `Api_v1_policy.php` alone leaves 8 legacy MVC controllers (`Kesiswaan.php`, `Kurikulum.php`, `Humas.php`, `Sarpras.php`, etc.) still trusting `id_jabatan = 2`. (Out of PPDB scope, but must be tracked.)
4. **Low — `migrateToMasterSiswa` Lacks Payment Gate (`OBSERVED`):** `Ppdb_model.php` L292 checks `status_kelulusan === 'lulus'` but not `status_bayar IN ('lunas', 'gratis')`.

---

## 8. Migration Risks

- **Breaking Existing `id_jabatan = 2` Access (`INFERRED`):** Removing `hasJabatan([2])` from `Api_v1_policy.php` without first running the Phase 2B-1 onboarding assignment backfill will lock out legitimate Waka Kesiswaan users who lack the `kesiswaan` / `waka_kesiswaan` group.
- **Dual-Group Naming (`kesiswaan` vs `waka_kesiswaan`, `OBSERVED`):** `nos_t_demo.groups` has `kesiswaan`, while `Api_v1.php` L214 checks `waka_kesiswaan`. Phase 2B-1 backfill must recognize **both** `kesiswaan` and `waka_kesiswaan` when seeding `ppdb_ketua`.

---

## 9. Corrections Required Before Implementation

1. **[RESOLVED]** Add an explicit **Permission Key Mapping Table** (`ppdb.*` dotted backend keys <-> `/bootstrap` `permissions.ppdb.*` flat keys including `view` and `manage`) in Doc `08` (`08_API_AND_FRONTEND_AUTHORIZATION_CONTRACT.md` Section 2).
2. **[RESOLVED]** Reconcile `ppdb.applicant.export` (`Y (pay only)`) between Doc `03` and Doc `04` (added `ppdb.payment.export` to `03_PERMISSION_CATALOG.md` Section 2 and updated `04_ROLE_PERMISSION_MATRIX.md` Section 2 + `08` mapping table).
3. **[RESOLVED]** Add explicit **anti-self-assignment** and **SoD check on assignment creation** to Doc `07` (`ppdb.committee.manage`) (`07_SEPARATION_OF_DUTIES.md` Section 1 & `10_ACCEPTANCE_AND_SECURITY_TESTS.md` Section 1 item 5).
4. **[RESOLVED (Specification)]** Documented required Phase 2B implementation behavior and acceptance criteria for `Audit_logger.php` L80–L86 (`saas_tenants.kode_tenant` fallback + `try/catch` guard) in `07_SEPARATION_OF_DUTIES.md` Section 3 and `10_ACCEPTANCE_AND_SECURITY_TESTS.md` Section 1 item 6 (no application code modified in Phase 2A).
5. **[RESOLVED (Specification)]** Documented required Phase 2B implementation behavior and acceptance criteria for `status_bayar IN ('lunas', 'gratis')` precondition in `Ppdb_model::migrateToMasterSiswa()` in `07_SEPARATION_OF_DUTIES.md` Section 2 item 2 and `10_ACCEPTANCE_AND_SECURITY_TESTS.md` Section 1 item 5 (no application code modified in Phase 2A).

---

## 10. Explicit Founder Decisions Still Required

1. **Schema Approval:** Approve creation of `ppdb_roles`, `ppdb_role_permissions`, `ppdb_committee_assignments`, `ppdb_approval_requests` in tenant DBs (`nos_t_*`).
2. **`Api_v1_policy.php` Waka Scope:** Approve removing `hasJabatan([2])` from Waka booleans in `Api_v1_policy.php` (and confirm whether the 8 legacy MVC controllers will be remediated in a separate track).
3. **Dual-Approval Strictness:** Confirm whether `ppdb.matriculation.execute` requires two-person approval for every student or only when `selection.approve` / `payment.verify` was performed by the same user.
4. **SaaS Feature Flag:** Confirm whether `ppdb` remains under `kesiswaan` (`wakamad`) or gets a dedicated `ppdb` flag in `Saas_bootstrap.php`.

---

## 11. Final Readiness Verdict

**VERDICT: PASS WITH CONDITIONS**

Phase 2A deliverables are **READY FOR FOUNDER APPROVAL** to proceed to Phase 2B, subject to incorporating the 5 pre-implementation corrections in Section 9 and obtaining the 4 founder decisions in Section 10.
