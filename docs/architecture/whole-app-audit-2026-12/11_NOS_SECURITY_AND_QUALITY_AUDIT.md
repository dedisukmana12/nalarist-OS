# 11 — NOS Security and Quality Audit

- **Audit Date:** 2026-12-06
- **Commit Inspected:** `260c78f`
- **Scope:** Security controls, error handling, test suite inventory, dependency health, and documentation freshness (`OBSERVED`).

---

## 1. Security Controls Assessment (`OBSERVED`)
- **Strengths:**
  - Global CSRF enabled (`config.php:187-198`) with narrow exclusions.
  - Deny-by-default `Api_v1_policy` + domain `*_authorization.php` row/class ownership checks.
  - UU PDP 27/2022 & Permendikdasmen 6/2026 compliance in `Bk_authorization.php`, `Pdp_crypto.php`, `Bk_audit_schema.php` (immutable triggers), and `Ai_authorization.php` (zero-trust prompt context excluding finance/BK).
  - Tenant-isolated file uploads for `Keuangan_files` (`GAP-001`) and `Cbt_files` (`GAP-002`).
  - PPDB P0 broken-access-control closed (`84fa92b`), `BL-002` essay HTML normalization fixed (`56414fb`), and financial void/verify audit logging added (`3d70035`).
- **Active Security Risks (`OBSERVED`):**
  1. **`id_jabatan = 2` Over-Privilege (`Api_v1_policy.php:222-225`):** Grants all Waka roles across Kurikulum, Kesiswaan, Sarpras, Humas, Webprofile, and (pre-migration) PPDB.
  2. **Predictable Password (`Ppdb_model.php:300`):** `'123456'` assigned to matriculated students.
  3. **Fallback Tenant on Unknown Host (`Saas_bootstrap.php:38-41`):** Defaults `$tenantCode = 'mabojongjati'` before SaaS host lookup; if SaaS lookup is bypassed or misconfigured, requests could land on a real tenant instead of failing closed.
  4. **65 Obfuscated Legacy PHP Files:** Cannot be statically audited or patched safely (`BL-016` CBT race condition remains deferred to `cbt_v2`).

---

## 2. Test Coverage & Quality Assessment (`OBSERVED` / `VERIFIED`)

| Test / Tooling Area | Observed Status | Gap |
|---|---|---|
| **PHPUnit (`composer.json`)** | `phpunit/phpunit: 4.* \|\| 5.*` in `require-dev`, **`vendor/` is not installed** (`VERIFIED`). | No composer-managed unit test runner available. |
| **Pure-Logic Unit Tests** | `tests/test_ppdb_authorization.php` (29 assertions, ran & passed at `260c78f`); `tests/test_p0_p1_compliance_negative.php` (mocked DB negative tests). | **Zero** unit tests for `Cbt_authorization`, `Rapor_authorization`, `Keuangan_authorization`, `Elearning_authorization`, `Operasional_authorization`, `Kurikulum_authorization`, `Ai_authorization`, `School_terminology`, or `Saas_bootstrap`. |
| **E2E & Isolation Scripts** | 30+ PHP E2E scripts (`test_modern_batch1a`–`18`, domain E2E) + `tests/cbt_v2/` + `scripts/test_*_isolation.php`. (**Not executed** in this audit: `BLOCKED` by DB/session boundary). | `tests/test_modern_batch13_settings_wizard_branding_e2e.php` is **0 bytes** (empty). |
| **Frontend Build / Typecheck** | `npm run build` runs `tsc --noEmit && vite build` (`frontend/package.json:8`). | No frontend unit/component tests (Vitest/Playwright) observed in `frontend/package.json`. |
| **Documentation Freshness** | Rich specs in `docs/architecture/ppdb-rbac/` & `docs/audit-2026-12/`. | Checklists in `IMPLEMENTATION_ROADMAP_2026-12.md` and `ARCHITECTURE_BLUEPRINT_ADJUSTED.md` lag behind actual git commits. |
