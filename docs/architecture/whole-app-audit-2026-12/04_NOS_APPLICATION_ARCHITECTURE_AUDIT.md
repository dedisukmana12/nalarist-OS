# 04 — NOS Application Architecture Audit

- **Audit Date:** 2026-12-06
- **Commit Inspected:** `260c78f`
- **Scope:** Backend (`application/`), Frontend (`frontend/src/`), Routing, API Contracts, Error Handling, Logging (`OBSERVED`)

---

## 1. High-Level Architecture (`OBSERVED`)

NOS runs a **modular monolith** in CodeIgniter 3 (PHP 8.1) paired with a **React 18 SPA** built into `/var/www/nos/app/`:

```text
HTTP Request
  ├── Saas_bootstrap.php (pre-CI: .env, HTTP_HOST -> nos_saas_master -> NOS_TENANT_DB / features)
  └── CodeIgniter Router (application/config/routes.php)
        ├── /app/*                 -> Appspa::index (serves /app/index.html React SPA)
        ├── /api/v1/*              -> 28 Api_v1*.php controllers (Api_v1_controller_trait)
        ├── /api/* (legacy mobile) -> Api.php (790 lines)
        ├── /ppdb, /auth, /portal  -> Clean or legacy CI controllers
        └── Legacy AdminLTE paths  -> Redirected via $__nos_legacy_module_routes -> /app/<module>
```

---

## 2. Backend Architecture & API Contracts (`OBSERVED`)

- **Modern REST API Engine (`28 Api_v1*.php` controllers + `Api_v1_controller_trait.php`):**
  - Standard JSON envelope: `{success: true, message, data, meta}` (`L45-59`) and `{success: false, code, message, errors, meta}` (`L61-76`), always returning `Cache-Control: no-store` and fresh `csrf_token` in `meta`.
  - Standard guard pipeline: `requireAuth()` (`L78-91`) -> `requirePermission($mod, $ability)` (`L93-110`) -> `enforceTenantWritePolicy()` (`L112-130`, blocks writes on `soft_readonly` tenants) -> `requireFeature()` (`L137-146`).
  - Domain exceptions (`Keuangan_exception`, `Rapor_exception`, `Cbt_exception`, `Operasional_exception`, `Public_exception`, `Portal_exception`, `Ai_exception`) are caught by `respond()` wrappers to map clean HTTP status codes without leaking stack traces.
- **Global CSRF Protection (`application/config/config.php:187-198`):**
  - `csrf_protection = TRUE` (`csrf_token` / `nos_csrf_cookie`, `csrf_regenerate = FALSE`), enforced across `/api/v1/*` except explicit webhook/login/forgot-password/legacy-mobile exclusions.
- **Legacy Boundary (53 Obfuscated Controllers, 12 Obfuscated Models):**
  - Core legacy files (`Auth.php`, `Dashboard.php`, `Master_model.php`, `Cbt_model.php`, `Rapor_model.php`, `Users_model.php`, `Ion_auth_model.php`, `Settings_model.php`, `Kelas_model.php`) use `goto` + hex/octal obfuscation.
  - **Architectural Risk:** Modern services (`Api_v1_master`, `Cbt_service`, `Rapor_service`) still read/write tables owned by obfuscated models, and `Auth.php` / `Dashboard.php` still control web login & session group redirects.

---

## 3. Single Points of Failure, Monoliths & High Coupling (`OBSERVED`)

| Component | Size / Scope | Coupling / Risk |
|---|---|---|
| `application/libraries/Saas_backoffice_service.php` | **5,432 lines** | Combines SaaS tenant provisioning, package/add-on flags, CRM, quotations, invoices, receipts, payroll, GL accounting, legal/PDP, server telemetry, and AI worker management in one class. |
| `frontend/src/features/saasowner/SaasOwnerPage.tsx` | **3,073 lines** | Single React component file holding ~40 TypeScript interfaces and all SaaS Owner tabs/panels. |
| `application/controllers/Api_v1.php` | **2,215 lines** | Catch-all API controller still hosting `eksekutif`, `bk`, `perpustakaan`, `sarpras`, `humas`, and `kesiswaan` endpoints (while newer domains were extracted to dedicated `Api_v1_*` controllers). |
| `application/models/Presensi_model.php` | **1,970 lines** | Mixes attendance queries, gate check-in, KBM radar, WA outbox queue, and `ensureTables()` DDL. |
| `application/models/Kurikulum_model.php` | **1,904 lines** | Mixes CP/TP/ATP, perangkat ajar, proker, supervision, and `jabatan_guru` queries. |
| `application/models/Keuangan_model.php` | **1,593 lines** | Mixes student billing/payments, deposit, and `ensureTables()` DDL. |
| `application/libraries/Nos_intelligence_prompt_service.php` | **1,300 lines** | Large AI prompt orchestration service. |
| `application/core/Saas_bootstrap.php` | **188 lines** | **Critical SPOF:** Runs before CI on every HTTP request; opens a raw `mysqli` connection to `nos_saas_master` (`L58-83`) and defines tenant DB/features. |

---

## 4. Parallel / Unconnected Subsystems (`OBSERVED`)
- **`cbt_v2` Partial Build:** `application/models/cbt_v2/{Cbt_base_model,Cbt_question_model}.php` (745 lines) and `frontend/src/features/cbt_v2/` (7 files, 2,026 lines) exist in the repo, but `application/controllers/cbt_v2/` does not exist and `App.tsx` never routes `cbt_v2`. Active CBT runs on `Api_v1_cbt*` + `Cbt_service` + `frontend/src/features/cbt/`.

---

## 5. Error Handling, Logging & Background Jobs (`OBSERVED`)
- **Error Handling:** Clean `Api_v1_*` controllers use `respond()` + domain exceptions; however, `Audit_logger.php:125-129` silently swallows audit DB errors (intended so business ops don't fail, but lacks alerting).
- **Background Jobs:** No dedicated queue daemon (Redis/Supervisor) for general tasks. WhatsApp outbox (`WhatsappGateway.php`) uses a background PHP CLI worker triggered on-demand (`triggerBackgroundWaWorker` in `Presensi_model.php`) plus Node.js `wa_bridge/server.js` on `127.0.0.1:3105`.
