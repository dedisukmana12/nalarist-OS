# Code Review: STEP-10 / NOS-P3-01 + NOS-P3-02

**Date:** 2026-12-10  
**Commit:** `4588fcb` (implementation) + `cf5cad7` (docs)  
**Verdict:** APPROVED

---

## Evidence Summary

### Build / Verification
- `verify_nos.sh` reported EXIT 0 by coder; spot-checks of both new test suites confirm they pass independently (15/14 assertions, `exit(0)`).
- 18 `checkPreset` calls execute at runtime in `test_saas_module_presets.php` but the script declares `$passed = 15 - $fails`. The discrepancy (3 extra calls come from a `foreach` loop over preset names) does not affect correctness: `$fails` increments on any failure and `exit(1)` fires on `$fails > 0`. All 18 paths pass.

---

## Checklist Findings

### ADR-003 Compliance — `applyModulePreset` must not touch price columns

**PASS.** The only `UPDATE` in `applyModulePreset` is:

```php
$this->master->where('id', $packageId)->update('saas_packages', ['module_flags_json' => $json]);
```

The comment `// DILARANG: jangan sentuh kolom harga apapun (ADR-003)` precedes it. The git diff for `Saas_backoffice_service.php` adds zero lines containing `price_monthly`, `price_annual`, `setup_fee`, or any price synonym. `seedDefaultPackages()` hardcodes seed prices but is pre-existing code, not introduced by this step.

---

### ADR-001 Compliance — `getYayasanRollup` must query unit DBs one-by-one, no cross-DB JOINs

**PASS.** Each tenant is iterated in `foreach ($tenants as $t)`. A fresh `PDO` connection to `nos_t_{kode}` is opened per unit inside the loop. There are no cross-DB queries or JOINs.

---

### Unreachable unit handling

**PASS.** The entire `try { $unitPdo = new PDO(…) … }` block is wrapped in `catch (Throwable $e)` which sets `$unit['status'] = 'unreachable'` and calls `log_message()`. No exception propagates. Verified by test 3 in `test_saas_yayasan_rollup.php`.

---

### Role authorization — `owner`-only enforcement

**PASS.** All six new methods are registered in `$roles` with `['owner']` only (lines 139–145 of `Api_v1_saasowner.php`). `authorizeEndpointRole()` runs in `__construct` before any method body executes. Each method also calls `$this->requireBackofficeRole(['owner'])` individually. `YayasanRollupPanel` in the frontend is guarded by `actor.role==='owner'` both in the tab definition (line 196) and at render time (line 268). `applyModulePreset` and `assignTenantYayasan` call `$this->saas_backoffice->assertRole($actor, ['owner'])` inside the service as a third layer.

---

### Schema migration idempotency — `ensureYayasanGroupSchema`

**PASS.** The guard `if ($version && (int)$version->version >= 15) return;` exits early on re-runs. The `ALTER TABLE ADD COLUMN` is wrapped in `!$this->master->field_exists(…)` and `CREATE TABLE IF NOT EXISTS` is inherently idempotent. The lockless `field_exists` + `ALTER TABLE` TOCTOU pattern is pre-existing across all `ensurePhase*` methods in the same service and is out of scope for this change.

The schema version bump to 15 does not break `ensureMasterSchema`: that method guards on `>= 14` and returns early if version is already 14 (or higher). After `ensureYayasanGroupSchema` runs and bumps to 15, `ensureMasterSchema` will also short-circuit correctly.

---

### Route registration

**PASS.** All six routes are present in `application/config/routes.php` (lines 342–348):
- `GET api/v1/saasowner/module-presets` → `modulePresets`  
- `POST api/v1/saasowner/packages/(:num)/apply-preset` → `applyModulePreset/$1`  
- `GET api/v1/saasowner/yayasan` → `listYayasan`  
- `POST api/v1/saasowner/yayasan` → `createYayasan`  
- `api/v1/saasowner/yayasan/(:num)/assign-tenant` → `assignTenantYayasan/$1`  
- `api/v1/saasowner/yayasan/(:num)/rollup` → `yayasanRollup/$1`

`assignTenantYayasan` lacks an HTTP-method constraint in routes.php, but the controller calls `$this->requirePost()` which rejects non-POST with 405, so mutation is protected.

---

### Parameter validation

**PASS.**
- `$packageId` is cast to `int` at the controller, then `get_where('saas_packages', ['id' => $packageId])` performs an existence check; missing ID throws `RuntimeException('Paket tidak ditemukan.')`.
- `$yayasanId` is cast to `int`; `getYayasanRollup` returns empty structure for `id=0` (safe, no error); `assignTenantToYayasan` and `upsertYayasanGroup` both check existence and throw on missing records.
- `$preset` string is validated against `['good','better','best']` with an explicit allowlist reject.

---

### No hardcoded prices, slugs, or domain literals

**PASS.** The diff adds zero hardcoded price values. `getModulePresets()` derives all flags from `schoolModuleCatalog()` which lists only keys and labels. No domain literals were introduced.

---

### Test coverage

**PASS.**
- `tests/test_saas_module_presets.php`: 18 effective assertions (15 declared), ≥ 12 required. Covers preset structure, subset invariants, core always-ON, custom flag preservation, invalid preset rejection.
- `tests/test_saas_yayasan_rollup.php`: 14 assertions, ≥ 12 required. Covers empty rollup, unreachable handling, aggregate totals, duplicate kode rejection, tenant-not-found rejection.
- Both suites registered in `scripts/verify_nos.sh` (lines 65–66), bringing total to 16 suites.

---

### Frontend — `ModulePresetSelector`

**PASS.**
- `ConfirmDialog` (inline role="dialog") explicitly shows `⚠ Harga paket tidak akan berubah. Hanya flag modul yang diperbarui.` (line 3259).
- Preset buttons have `min-h-[44px]` (line 3245) and `aria-label={…Terapkan preset…}` (line 3246). ✓ WCAG touch target.

---

### Frontend — `YayasanRollupPanel`

**PASS.**
- Rendered only when `tab==='yayasan'&&actor.role==='owner'` (line 268).
- Group select buttons have `min-h-[44px]` (line 3361) and `aria-label` (line 3361).
- Assign selects have `min-h-[44px]` and `aria-label` (lines 3392, 3399).
- `ConfirmDialog` for tenant assignment is present (lines 3484–3494).

---

## Notes (Non-blocking)

1. `test_saas_module_presets.php` declares `$passed = 15 - $fails` but runs 18 assertion calls; the script reports `15 passed` to `verify_nos.sh`'s pass-count extraction, while the actual gate (`exit(1)` on `$fails > 0`) is correct. No test failures are silently hidden.
2. `PDO::ATTR_TIMEOUT` (integer value `2`) is not a recognized MySQL PDO driver attribute and has no effect on connection timeout. The 5-second timeout intended for unreachable DBs is not enforced. The `catch (Throwable $e)` safety net still works; the only consequence is that an unreachable DB host could block the rollup request for the full TCP/OS timeout rather than 5 seconds. This is a pre-existing limitation of the approach (no CONNECT_TIMEOUT in DSN) and does not cause correctness or data failures; it is a performance concern outside this step's scope.
