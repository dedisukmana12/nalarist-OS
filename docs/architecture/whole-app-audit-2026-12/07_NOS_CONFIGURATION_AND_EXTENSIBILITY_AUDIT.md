# 07 — NOS Configuration and Extensibility Audit

- **Audit Date:** 2026-12-06
- **Commit Inspected:** `260c78f`
- **Scope:** `Saas_bootstrap.php`, `Api_v1_policy.php`, `School_terminology.php`, `routes.php`, `constants.php`, `ai_config.php`, `.env.example`, `frontend/src/lib/permissions.ts`, `frontend/src/app/navigation.ts` (`OBSERVED`).

---

## 1. Configuration Classification

| Configuration Item | Current Location (`OBSERVED`) | Target Classification | Assessment |
|---|---|---|---|
| **Admin TI zero-access to BK/TPPK & no physical delete of counseling records** | `Api_v1_policy.php:306-319`, `Bk_authorization.php:45-55`, `Bk_audit_schema.php` | **1. Platform Invariant** | Correct in code; required by UU PDP 27/2022 & Permendikdasmen 6/2026. Must never be tenant-configurable. |
| **CSRF rules, JSON envelope, tenant DB isolation** | `config.php:187-198`, `Api_v1_controller_trait.php`, `Saas_bootstrap.php` | **1. Platform Invariant** | Correct in code. |
| **Module-to-feature map & navigation registry** | Duplicated in `Saas_bootstrap.php:42`, `Api_v1_policy.php:20-44`, `lib/permissions.ts:3-27`, `app/navigation.ts:90-108` | **1. Platform Invariant (Catalog)** + **2. Tenant Configurable (Activation)** | Currently fragmented and inconsistent (`sdm`, `bk`, `kurikulum`, `ai_studio`, `eksekutif` differ between `permissions.ts` and `navigation.ts`). Backend `/bootstrap` should be the single source of truth. |
| **Role permissions & committee assignments** | Hardcoded in `Api_v1_policy.php:200-379` (except `Ppdb_authorization` when migrated) | **2. Tenant Configurable** (within Platform SoD/Compliance guardrails) | Currently rigid; schools cannot grant custom/temporary checkbox permissions without code edits. |
| **School terminology & jenjang presets** | `School_terminology.php:7-109` + string checks in `RaporPage.tsx:66`, `BkPage.tsx:156`, `KurikulumPage.tsx:86`, `OperasionalPage.tsx:32` | **2. Tenant Configurable** | `School_terminology` is a good foundation, but frontend components still duplicate `.includes('kemenag')` string checks instead of reading structured `boot.school.terminology` capabilities. |
| **KKM / KKTP defaults** | Hardcoded `75` in `Ai_studio_service.php:299`, `Aistudio.php:1403`; `70` in `views/cbt/rekap/ekspor.php:214` | **2. Tenant Configurable** (school/subject default) | Should resolve from tenant settings / mapel config, with `75` only as final fallback if unset. |
| **Default initial student password** | `'123456'` in `Ppdb_model.php:300` | **2. Tenant Configurable / Security Policy** | Must be replaced with random generation (matching `Api_v1_master.php:793`) + forced first-login reset. |
| **Theme (dark/light), Waffle pinned/recent modules, home duty filter** | `SettingsDropdown.tsx`, `WaffleLauncher.tsx:35-36` (`localStorage`) | **3. User Configurable** | Appropriate client-side preference; optional sync to user profile later. |
| **Platform hosts, demo URLs, fallback tenant, WA bridge port** | `Saas_bootstrap.php:36-41` (`nalarist-os.duckdns.org`, `mabojongjati`), `routes.php:58`, `SaasLandingPage.tsx:138-165`, `PublicApp.tsx:14-15`, `SaasOwnerPage.tsx:151`, `WhatsappGateway.php:8` | **4. Runtime / Environment Configuration** | Currently hardcoded to staging DuckDNS domain and `mabojongjati`. Must move to `.env` (`NOS_PLATFORM_HOSTS`, `NOS_DEMO_URL`, `NOS_WA_BRIDGE_URL`) and injected boot config. |
| **Academic periods, waves, quotas, fees, billing items** | Tenant DB tables (`master_tp`, `ppdb_gelombang`, `keu_item`) | **5. Business Data** | Correctly stored as operational tenant data. |

---

## 2. Key Extensibility Defect (`OBSERVED`)
- `application/config/constants.php:44` calls `_nos_getenv('NOS_CBT_V2_ENABLED')`, while `_nos_getenv()` is only defined in `application/config/ai_config.php:13-33`. And `.env.example` omits `NOS_AI_*` and `NOS_CBT_V2_ENABLED`, making deployment configuration incomplete by inspection.
