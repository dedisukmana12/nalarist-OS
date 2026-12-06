# 14 — Phase 2B Implementation, Authorization & Migration Plan

**Status:** Pending Founder Approval (NO code or migration files created yet)

---

## 1. Backend Authorization Contract (Step 2)

1. **Dedicated SaaS Feature Flag (`ppdb`):**
   - Add `'ppdb'` to `Saas_bootstrap.php` L91 (`$allModKeys`) and `Api_v1_policy.php` `$featureMap` (`'ppdb' => 'ppdb'`).
   - `Ppdb_authorization::can()` checks `saas_has_feature('ppdb')` independently of `kesiswaan`/`wakamad`.
2. **Waka Disambiguation (`Api_v1_policy.php` L222–L225):**
   - Remove `|| $this->hasJabatan($jabatanIds, [2])` from `$isWakaKurikulum`, `$isWakaKesiswaan`, `$isWakaSarpras`, and `$isWakaHumas`.
   - Use explicit IonAuth department groups (`waka_kurikulum`, `waka_kesiswaan`/`kesiswaan`, `waka_sarpras`, `waka_humas`) or explicit `ppdb_committee_assignments`.
   - Keep the 8 legacy MVC controllers (`Kesiswaan.php`, `Kurikulum.php`, etc.) out of Phase 2B scope (tracked separately).
3. **Committee Assignment Validation & Period Scoping (`Ppdb_authorization`):**
   - Resolve `id_tp` and `gelombang_id` from the target `ppdb_gelombang` / `ppdb_peserta` DB record (never from client input).
   - Active assignment condition: `status = 'active' AND (valid_from IS NULL OR valid_from <= NOW()) AND (valid_until IS NULL OR valid_until >= NOW()) AND (gelombang_id IS NULL OR gelombang_id = :gelombang_id)`.
4. **Anti-Self-Assignment & SoD Enforcement:**
   - `ppdb.committee.manage` rejects `target_user_id === actor_user_id` (`403 SOD_SELF_ASSIGNMENT`) and rejects incompatible role combinations on assignment creation (`409 SOD_INCOMPATIBLE_ROLE`).
5. **Conditional Dual Approval (Per Founder Decision #3):**
   - Track `payment_verified_by` and `selection_approved_by` (via `audit_logs` / `ppdb_approval_requests` or recorded actor metadata).
   - Before `migrateToMasterSiswa()`:
     - Enforce `status_kelulusan === 'lulus'` **and** `in_array($peserta->status_bayar, ['lunas', 'gratis'], true)`.
     - If the **same `user_id`** performed both `payment.verify` and `selection.approve` for that `peserta_id`, require an `approved` `ppdb_approval_requests` row (`action_type = 'matriculation_dual_approve'`) with `decided_by <> requested_by` (a second authorized user).
     - If **different users** performed payment verification and selection approval (no SoD conflict), matriculation proceeds without extra dual-approval friction.
   - Both actors and approval events are recorded in `audit_logs`.

---

## 2. Migration Safety & Tenant-by-Tenant Rollout (Step 3)

1. **Pre-Migration (`Audit_logger` Fix):** Fix `Audit_logger.php` L80–L86 (`saas_tenants.kode_tenant` + `try/catch`) before enabling PPDB audit logging.
2. **Idempotent Schema Provisioner:** Create a tenant-safe migration/ensure helper that runs `CREATE TABLE IF NOT EXISTS` for the 4 tables, seeds the 7 system role templates (`INSERT IGNORE` / upsert on `ppdb_roles.code`), and seeds `ppdb_role_permissions`.
3. **Tenant-by-Tenant Deployment Order:**
   - **Step A:** Deploy to staging/demo tenant (`nos_t_demo`) first; run onboarding backfill (`kesiswaan`/`waka_kesiswaan` -> `ppdb_ketua`, `bendahara` -> `ppdb_bendahara`, `id_jabatan=1` -> `ppdb_penentu_kelulusan`, `admin` -> `ppdb_ketua`; **no** bare `id_jabatan=2` backfill).
   - **Step B:** Verify all acceptance & SoD tests on `nos_t_demo`.
   - **Step C:** Roll out tenant-by-tenant across production tenants (`saas_tenants` where `status = 'active'`), enabling `ppdb` feature flag per package/tenant override.
4. **Backward Compatibility & Rollback:**
   - Keep `Ppdb.php` P0 guard as fallback behind a clean switch during shadow verification; rollback simply reverts `Ppdb.php` / `Api_v1_policy.php` and optionally drops the 4 additive tables.

---

## 3. Independently Testable Implementation Tasks (Step 4)

| Task | File Scope | Acceptance Criteria |
| :--- | :--- | :--- |
| **T1: Audit Logger Tenant Fix** | `application/libraries/Audit_logger.php` | `log()` resolves `school_id > 0` from `saas_tenants.kode_tenant` when session lacks `school_id`; wrapped in `try/catch`. |
| **T2: Dedicated `ppdb` Feature Flag** | `application/core/Saas_bootstrap.php`, `application/libraries/Api_v1_policy.php`, `frontend/src/lib/permissions.ts` | `saas_has_feature('ppdb')` gates PPDB independently of `kesiswaan`/`wakamad`. |
| **T3: Schema & Template Seeder** | `application/models/Ppdb_rbac_model.php` (or migration script) | Creates 4 tables idempotently in tenant DB; seeds 7 system roles + permissions; passes rollback test. |
| **T4: `Ppdb_authorization` Library** | `application/libraries/Ppdb_authorization.php` | Evaluates scoped assignments (`id_tp`, `gelombang_id`, validity, revocation), anti-self-assignment, SoD, and conditional dual approval. Unit-tested via PHP CLI. |
| **T5: Waka Disambiguation** | `application/libraries/Api_v1_policy.php` | Removes `hasJabatan([2])` from Waka booleans; `id_jabatan=2` alone returns `false` for `kesiswaan.manage` and PPDB permissions. |
| **T6: Controller & Model Enforcement** | `application/controllers/Ppdb.php`, `application/models/Ppdb_model.php` | Wires `Ppdb_authorization` into `kelola`, `verifikasi_bayar`, `putusan_seleksi`, `matrikulasi_siswa`; adds `status_bayar` check to `migrateToMasterSiswa()`; logs via `Audit_logger`. |
| **T7: `/bootstrap` & Frontend Contract** | `application/libraries/Api_v1_policy.php`, `frontend/src/types/api.ts` | `/api/v1/bootstrap` emits `permissions.ppdb` matching Doc `08` mapping table; TypeScript types compile (`tsc --noEmit`). |
| **T8: Staging Security & Regression Suite** | `tests/` (staging test suite) | Verifies all 7 acceptance criteria in Doc `10` including conditional dual approval, Waka `id_jabatan=2` denial, and public PPDB regression. |

---

## 4. Founder Approval Gate

Implementation (creating migrations or editing PHP/TS files) is **PAUSED** pending Founder approval of `13_PHASE_2B_SCHEMA_SPECIFICATION.md` and this `14_PHASE_2B_IMPLEMENTATION_AND_MIGRATION_PLAN.md`.
