# 02 — NOS Repository and Technical Inventory

- **Audit Date:** 2026-12-06
- **Commit Inspected:** `260c78f1b7c53e9b33dfae42c5c49cf3fe2a2de5` (`main`, 4 commits ahead of `origin/main`)
- **Remote:** `git@github.com:dedisukmana12/nalarist-OS.git` (`VERIFIED`)

---

## 1. Git & Working Tree Baseline (`VERIFIED`)
- **Branch:** `main`
- **Last 4 local commits ahead of `origin/main`:**
  1. `260c78f` — `feat(ppdb): dynamic committee RBAC (role checklists, temporary appointments, SoD, dual approval); migration not applied`
  2. `3d70035` — `feat(audit): log financial void and payment verification decisions (GAP-009)`
  3. `56414fb` — `fix(cbt): normalise essay answers/keys to plain text before scoring (BL-002)`
  4. `84fa92b` — `fix(ppdb): enforce server-side auth/RBAC on kelola, verifikasi_bayar, putusan_seleksi, matrikulasi_siswa (P0)`
- **Unreadable Directories (`BLOCKED`):** `storage/archives/`, `storage/maintenance/`, `storage/dbclear/` (owned by `www-data`, permission denied to `ubuntu`).

---

## 2. Runtime & Technology Stack (`VERIFIED` / `OBSERVED`)

| Layer | Technology / Version | Source / Evidence |
|---|---|---|
| Backend Runtime | PHP `8.1.34` (CLI) (`VERIFIED`), CodeIgniter 3 (`OBSERVED`) | `php -v`, `composer.json` (`php >= 7.3`) |
| PHP Dependencies | `phpoffice/phpspreadsheet` `1.*`, `phpoffice/phpword` `^0.18.1`, `alhimik1986/php-excel-templator` `^1.0`, `dompdf/dompdf` `^1.0` (`OBSERVED`) | `composer.json:13-28` |
| PHP Dev Dependencies | `mikey179/vfsstream` `1.1.*`, `phpunit/phpunit` `4.* \|\| 5.*` — **`vendor/` not installed** (`OBSERVED`) | `composer.json:32-35`; `ls vendor` missing |
| Frontend Runtime | Node `v22.23.5`, npm `10.9.9` (`VERIFIED`) | `node -v`, `npm -v` |
| Frontend Stack | React `^18.3.1`, TypeScript `^5.6.3`, Vite `^5.4.10`, Tailwind CSS `^4.0.0` (`@tailwindcss/vite`), React Router `^6.27.0`, TanStack Query `^5.59.0`, TanStack Table `^8.20.5`, React Hook Form `^7.53.0`, Zod `^3.23.8`, Lucide React `^0.454.0`, KaTeX `^0.16.47` (`OBSERVED`) | `frontend/package.json:11-34` |
| WhatsApp Bridge | Node.js + `@whiskeysockets/baileys` `^7.0.0-rc14`, `pino` `^10.4.0` (`OBSERVED`) | `wa_bridge/package.json:12-15` |
| Database | MySQL / MariaDB (`nos_saas_master` + `nos_t_<kode>` per-tenant DBs) (`OBSERVED`; live queries `BLOCKED` for `ubuntu`) | `application/core/Saas_bootstrap.php` |

---

## 3. Codebase File Inventory (`VERIFIED`)

| Area | Total | Clean | Obfuscated (`goto `) | Notes |
|---|---:|---:|---:|---|
| `application/controllers/` | 123 | 70 | 53 | 28 `Api_v1*.php` + 42 clean web/API controllers; 53 legacy obfuscated (`Auth.php`, `Dashboard.php`, 51 AdminLTE controllers). `controllers/cbt_v2/` does **not** exist. |
| `application/models/` | 46 | 34 | 12 | Includes `cbt_v2/Cbt_base_model.php` (317) & `Cbt_question_model.php` (428). Core models (`Master_model`, `Cbt_model`, `Rapor_model`, `Ion_auth_model`, `Users_model`, `Settings_model`, `Kelas_model`, `Dashboard_model`, `Dropdown_model`, `Log_model`, `Post_model`, `Install_model`) are obfuscated. |
| `application/libraries/` | 94 | 94 | 0 | 100% clean PHP. Contains all domain services, `*_authorization.php`, `Api_v1_policy`, `Api_v1_controller_trait`, `Audit_logger`, AI & export engines. |
| `frontend/src/app/` | 9 | 9 | 0 | 1,714 lines (`App.tsx`, `AppShell.tsx`, `WaffleLauncher.tsx`, `CommandPalette.tsx`, `SettingsModal.tsx`, `SettingsDropdown.tsx`, `ProtectedRoute.tsx`, `navigation.ts`, `permissions.ts`). |
| `frontend/src/components/ui/` | 6 | 6 | 0 | 721 lines (`ui.tsx`, `TriPanelWorkspace.tsx`, `ModuleHub.tsx`, `DataTable.tsx`, `ConfirmDialog.tsx`, `Toast.tsx`). |
| `frontend/src/features/` | 26 dirs | All | 0 | Covers all school, parent, student, public, and SaaS owner domains; includes unrouted `cbt_v2/` (7 files, 2,026 lines). |
| `tests/` | 40+ | All | 0 | Modern batch E2E scripts (`batch1a`–`batch18`), domain E2E scripts, `test_ppdb_authorization.php`, `test_p0_p1_compliance_negative.php`, `tests/cbt_v2/`. |
| `scripts/` | 11 | All | 0 | Tenant migration, isolation test, backup/restore, and demo seeder scripts. |

---

## 4. Existing Audit & Architecture Documentation (`OBSERVED`)
- `docs/audit-2026-12/`: 11 audit reports dated 2026-12-04 (pre-Tri-Panel UI & pre-PPDB RBAC).
- `docs/architecture/ppdb-rbac/`: 14 design/audit/DDL docs (`01`–`14`) for PPDB dynamic RBAC.
- `docs/modernization/` (`01`–`06`), `docs/cbt_v2/`, `docs/ARCHITECTURE_BLUEPRINT_ADJUSTED.md`, `docs/IMPLEMENTATION_ROADMAP_2026-12.md`.
- **Gap:** Many roadmap checklists in `docs/IMPLEMENTATION_ROADMAP_2026-12.md` and `docs/ARCHITECTURE_BLUEPRINT_ADJUSTED.md` are stale relative to actual commits (`b0af9ee`–`260c78f`).
