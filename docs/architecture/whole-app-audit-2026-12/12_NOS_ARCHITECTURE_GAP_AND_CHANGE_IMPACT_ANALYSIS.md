# 12 — NOS Architecture Gap and Change Impact Analysis (Evolution Blueprint)

- **Audit Date:** 2026-12-06
- **Commit Inspected:** `260c78f`
- **Purpose:** Actionable evolution plan to transform NOS into a unified, flexible, configurable, and user-centric Integrated School Operating System **without premature rewrites**.

---

## Recommendation 1: Dynamic Role-Checklist & Scoped Assignment RBAC (Solving Hardcoded Roles/Jabatan)
1. **Current State:** `Api_v1_policy.php` hardcodes 68 `inGroup(...)` checks and `hasJabatan([1,2,4,5,6])` (`id_jabatan=2` collides across all 4 Waka roles); 10+ clean controllers also check `id_jabatan` directly. `Ppdb_authorization` + `Ppdb_rbac_schema` implement data-driven checklist RBAC for PPDB only, unmigrated and without a React UI.
2. **Target State:** School admins/Kepsek configure role permission checklists via UI and appoint any staff member (regardless of `jabatan_guru`) to temporary, period/wave/unit-scoped committees with optional time windows and audited SoD overrides. Compliance invariants (Admin TI zero-access to `bk`/`tppk_confidential`) remain locked at platform level.
3. **Gap:** Unapplied PPDB migration, missing React checklist/assignment UI, `id_jabatan=2` collision in `Api_v1_policy`, and direct `id_jabatan` checks in controllers.
4. **Existing Components to Reuse:** `Ppdb_rbac_schema.php`, `Ppdb_authorization.php`, `Bk_authorization.php`, `Rapor_authorization.php` / `Cbt_authorization.php` (keep data-scope ownership!).
5. **Components to Fix:** Remove `hasJabatan([2])` fallback from Waka booleans in `Api_v1_policy.php:222-225`; route `Keuanganinstitusi`, `Sdmgtk`, `Presensi`, `Sarpras`, `Persuratan`, `Kesiswaan`, `Kurikulum`, `Humas` through `Api_v1_policy`.
6. **Components to Add:** Staging React UI for PPDB committee checklists; later, generalized `nos_roles` / `nos_role_permissions` / `nos_user_assignments` (`scope_type`, `scope_id`) backing `Api_v1_policy`.
7. **Change Risks:** Locking out existing Waka users if `id_jabatan=2` is removed before schools appoint committees; mitigated by explicit onboarding backfill + Admin/Kepsek implicit `committee.manage` non-lockout guard.
8. **Dependencies:** Run `scripts/migrate_ppdb_rbac.php --db=nos_t_demo --apply` and validate in staging before generalizing.
9. **Implementation Order:** (1) PPDB migration on demo + React checklist UI -> (2) Fix `id_jabatan=2` collision -> (3) Generalize checklist RBAC to other modules -> (4) Retire direct controller `id_jabatan` checks.
10. **Acceptance Criteria:** A Waka Sarpras + Wali Kelas can be appointed to PPDB/UKS/Sarpras via UI checklists without touching PHP/TS code; `id_jabatan=2` alone grants zero cross-Waka privileges.

---

## Recommendation 2: Single Source of Truth for Module Registry, Features & Configuration
1. **Current State:** Module/feature maps are duplicated across `Saas_bootstrap.php:42`, `Api_v1_policy.php:20-44`, `frontend/src/lib/permissions.ts:3-27`, and `frontend/src/app/navigation.ts:90-108` (with active mismatches). Platform hosts (`nalarist-os.duckdns.org`), fallback tenant (`mabojongjati`), and KKM (`75`/`70`) are hardcoded.
2. **Target State:** Backend `/api/v1/bootstrap` is the sole authority for active modules, routes, terminology capabilities, and user permissions. All environment hosts/URLs live in `.env`; school defaults (KKM/KKTP, terminology overrides) live in tenant settings.
3. **Gap:** Frontend maintains two conflicting feature maps and hardcoded host strings; `constants.php:44` calls `_nos_getenv()` defined in `ai_config.php`.
4. **Existing Components to Reuse:** `Saas_bootstrap.php`, `School_terminology.php`, `Settings_service.php`.
5. **Components to Fix:** Consolidate `permissions.ts` + `navigation.ts` to read `boot`; move `platformHosts` & demo URLs to `.env`; fail closed on unknown host in production; fix `ExecutiveDashboardPage.tsx:129` `/app/app/*` link bug.
6. **Components to Add:** Canonical module metadata array in backend `/bootstrap` response; `_nos_getenv()` in bootstrap.
7. **Change Risks:** Breaking route visibility if feature keys rename; mitigated by keeping backward-compatible feature aliases during transition.
8. **Dependencies:** None (can start immediately after PPDB UI).
9. **Implementation Order:** Fix `/app/app/*` bug & `_nos_getenv` -> Move hosts/KKM/password `'123456'` -> Unify `/bootstrap` module registry.
10. **Acceptance Criteria:** Zero `duckdns` or `'123456'` literals in app/frontend source; single module-feature map shared by backend & frontend.

---

## Recommendation 3: Task-Centric UX & Unified Workspace Shell
1. **Current State:** `HomeLauncherPage` is task-centric, but `navigation.ts` / `WaffleLauncher` expose 19 org-chart modules (e.g., Tahfidz/UKS/Kantin hidden inside `Operasional`). 7 pages use `TriPanelWorkspace`, 14 use `ModuleHub`, and `components/ui/` lacks shared `FormField`/`QueryError` primitives.
2. **Target State:** Navigation organized by user jobs-to-be-done alongside quick search (`CommandPalette`); unified `TriPanelWorkspace` or `ModuleHub` conventions; shared form/error/confirm primitives with full modal focus-trapping & scroll-lock.
3. **Gap:** Duplicated `*Shared.tsx` helpers across 12+ files; `SaasOwnerPage.tsx` (3,073 lines) & `SettingsModal.tsx` lack `zod` and use `window.confirm`.
4. **Existing Components to Reuse:** `HomeLauncherPage.tsx`, `TriPanelWorkspace.tsx`, `CommandPalette.tsx`, `ConfirmDialog.tsx`, `Toast.tsx`.
5. **Components to Fix:** Add scroll-lock & focus-trap to `CommandPalette`/`SettingsModal`; replace `window.confirm`; extract shared `FormField`/`QueryError` to `components/ui/`.
6. **Components to Add:** React PPDB Admin & Committee Checklist page.
7. **Change Risks:** Visual regressions on dense tables; mitigated by incremental per-module adoption.
8. **Dependencies:** Recommendation 1 (for PPDB UI).
9. **Implementation Order:** Accessibility & shared UI primitives -> PPDB Admin UI -> Progressive `TriPanelWorkspace` / `SaasOwnerPage` modularization.
10. **Acceptance Criteria:** Zero `window.confirm`, zero duplicated `*Shared.tsx` form classes, all modals pass keyboard/Escape/scroll-lock checks.

---

## Recommendation 4: Cross-Domain Workflow & Data Integrity
1. **Current State:** Student billing (`keu_transaksi`) is disconnected from BKU (`keu_bku_transaksi`); Sarpras borrowing lacks approval/handover/damage-to-maintenance flow; `audit_logs` has schema drift between `Audit_logger.php` and `20261204_create_audit_logs_table.sql`; 35+ files run `ensureSchema()` at request time.
2. **Target State:** Connected cross-domain handoffs (Student Payment -> BKU ledger option, Sarpras Damaged Return -> Maintenance ticket), reconciled formal tenant migrations, and a shared lightweight Maker-Checker approval service.
3. **Gap:** Missing service hooks between Keuangan/BKU and Sarpras borrow/maintenance; unmigrated `cbt_v2` controllers.
4. **Existing Components to Reuse:** `Keuangan_money_service`, `Keuangan_institution_service`, `Sarpras_model`, `Audit_logger`, `models/cbt_v2/*`, `features/cbt_v2/*`.
5. **Components to Fix:** Reconcile `20261204_create_audit_logs_table.sql` with `Audit_logger.php`; enforce `Ppdb_model.php:300` random password.
6. **Components to Add:** Tenant migration runner pattern (like `scripts/migrate_ppdb_rbac.php`) replacing ad-hoc runtime `ensureSchema()`; `controllers/cbt_v2/` when ready for CBT V2 Phase 2.
7. **Change Risks:** Double-posting financial entries if Student->BKU sync is not idempotent; mitigated by unique `source_tx_id` + `FOR UPDATE` transactions.
8. **Dependencies:** Staging DB testing.
9. **Implementation Order:** (1) Reconcile `audit_logs` + random PPDB password -> (2) Sarpras borrow->maintenance workflow -> (3) Student Payment->BKU bridge -> (4) CBT V2 Phase 2 controllers/cutover.
10. **Acceptance Criteria:** Zero schema drift, idempotent cross-domain handoffs, and all critical auth/financial/workflow paths covered by automated tests.

---

## Prioritization Matrix

| Priority | Initiative | User/Business Impact | Security | Complexity / Risk |
|---|---|---|---|---|
| **P0 (Immediate)** | Fix `Ppdb_model.php:300` `'123456'` password; fix `ExecutiveDashboardPage.tsx:129` `/app/app/*`; reconcile `audit_logs` SQL drift | High | High | Low / Very Low |
| **P1 (Next)** | Migrate PPDB RBAC on demo + build React Checklist/Assignment UI; disambiguate `id_jabatan=2` in `Api_v1_policy.php` | Very High | Very High | Medium |
| **P1 (Next)** | Unify `/bootstrap` module/feature map & move hardcoded hosts/KKM to `.env`/tenant config | High | Medium | Low–Medium |
| **P2 (Mid-Term)** | Generalize Checklist RBAC to `Api_v1_policy` & retire controller `id_jabatan` checks; connect Sarpras & Keuangan->BKU workflows | Very High | High | Medium–High |
| **P2 (Mid-Term)** | Decompose `Saas_backoffice_service.php`, `SaasOwnerPage.tsx`, `Api_v1.php`; add unit tests for `*_authorization.php`; advance `cbt_v2` Phase 2 | High (Dev Velocity) | Medium | Medium |
