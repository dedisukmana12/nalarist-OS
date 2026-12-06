# 01 — NOS Current State Executive Summary

- **Audit Date:** 2026-12-06
- **Inspected Repository:** `/var/www/nos`
- **Active Branch / HEAD:** `main` @ `260c78f1b7c53e9b33dfae42c5c49cf3fe2a2de5` (4 commits ahead of `origin/main`)
- **Working Tree Status:** Clean on tracked files after `260c78f` (`application/` & `scripts/` & `tests/` committed; `storage/{archives,maintenance,dbclear}` unreadable by `ubuntu` user — marked `BLOCKED` for inspection)
- **Audit Scope & Mode:** Strictly **READ-ONLY** whole-application architecture, product, UX, security, data, and workflow audit. No code, database, migration, or server configuration was modified.

---

## 1. Evidence & Verification Standards Used
- **`OBSERVED`**: Directly read in source files, manifests, or configuration.
- **`VERIFIED`**: Confirmed via non-mutating CLI inspection (`git`, `php -v`, `node -v`, `grep`, `wc`).
- **`INFERRED`**: Architectural conclusion derived from observed patterns.
- **`UNKNOWN`**: Cannot be confirmed without runtime DB/session access.
- **`BLOCKED`**: Execution or inspection prevented by read-only boundary or OS permissions (e.g., live DB queries, `storage/{archives,maintenance,dbclear}`, `/var/www/garuda-cbt`).

---

## 2. Executive Verdict: What NOS Actually Is Today

NOS is **no longer a raw legacy CodeIgniter clone**, nor is it yet a fully unified **Integrated School Operating System**. It is a **hybrid transition-stage SaaS platform** (`OBSERVED`):

1. **Strong Modern Core Emerging:**
   - **28 clean REST API controllers** (`Api_v1*.php`) sharing `Api_v1_controller_trait` (consistent JSON envelope, CSRF, soft-readonly guard, feature gating) (`OBSERVED`).
   - **94 clean domain libraries** encapsulating business logic, authorization, crypto (`Pdp_crypto`), exports, and multi-provider AI (`MantaAiClient`) (`OBSERVED`).
   - **Modern React 18 + TypeScript 5 + Vite 5 + Tailwind v4 SPA** (`/app/*`) with NotebookLM-inspired `AppShell`, `WaffleLauncher`, `CommandPalette`, `HomeLauncherPage` multi-role task composer, and `TriPanelWorkspace` (`OBSERVED`).
   - **Database-per-tenant SaaS isolation** (`Saas_bootstrap.php`) with package feature flags, tenant overrides, and SaaS Owner backoffice (`OBSERVED`).

2. **Core Structural Friction Holding NOS Back:**
   - **Hardcoded Identity & Authorization:** `Api_v1_policy.php` hardcodes 68 `inGroup(...)` checks and numeric `id_jabatan` IDs (`[1,2,4,5,6]`), causing `id_jabatan=2` collisions across all Waka roles and preventing schools from assigning temporary/cross-role committees (e.g., Waka Sarpras + Wali Kelas as PPDB committee) without code changes (`OBSERVED`). A data-driven checklist RBAC was just built for PPDB (`Ppdb_authorization.php`, `Ppdb_rbac_schema.php`), but is not yet migrated or generalized (`OBSERVED`).
   - **Three-Way Module/Feature/Navigation Duplication:** Module definitions and feature keys are maintained separately across `Saas_bootstrap.php`, `Api_v1_policy.php`, `frontend/src/lib/permissions.ts`, and `frontend/src/app/navigation.ts` — with active discrepancies between the two frontend maps (`OBSERVED`).
   - **Hybrid Legacy Boundary (65 Obfuscated PHP Files):** 53 controllers and 12 core models (`Master_model`, `Cbt_model`, `Rapor_model`, `Users_model`, `Ion_auth_model`, `Settings_model`, `Kelas_model`) remain `goto`-obfuscated (`OBSERVED`). Parallel `cbt_v2` exists in `application/models/cbt_v2/` and `frontend/src/features/cbt_v2/`, but is **unrouted and unused** (`OBSERVED`).
   - **Siloed Workflows & UI Shells:** 7 pages use `TriPanelWorkspace` while 14 use `ModuleHub`; student finance (`keu_transaksi`) and institutional BKU (`keu_bku_transaksi`) are decoupled; several monolithic files (`Saas_backoffice_service.php` 5,432 lines; `SaasOwnerPage.tsx` 3,073 lines; `Api_v1.php` 2,215 lines) concentrate high coupling (`OBSERVED`).
   - **Hardcoded Hosts & Magic Defaults:** Platform domains (`nalarist-os.duckdns.org`), fallback tenant (`mabojongjati`), default password `'123456'` (`Ppdb_model.php:300`), and static KKM (`75`/`70`) remain embedded in code (`OBSERVED`).

---

## 3. Strategic Direction Summary

Do **not** rewrite NOS or replace CodeIgniter/React (`INFERRED`). Instead:
1. **Preserve** the database-per-tenant `Saas_bootstrap`, `Api_v1_controller_trait`, clean domain services, `TriPanelWorkspace`, and `HomeLauncherPage` task-first composition.
2. **Unify** configuration and authorization around a single backend-driven source of truth (`/api/v1/bootstrap` + tenant-configurable role/permission checklists generalizing the PPDB RBAC pattern only after staging validation).
3. **Connect** decoupled cross-domain workflows (Student Billing -> BKU, Sarpras Borrow -> Maintenance, Kurikulum -> CBT -> Rapor) via shared service contracts and event/audit hooks rather than raw CRUD silos.
