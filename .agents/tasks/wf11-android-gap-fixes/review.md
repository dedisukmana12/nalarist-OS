# Code Review: WF-11 Android App Factory — 3 Critical Gap Fixes

**Commit:** `a732840c`
**Files changed:** 5 (`routes.php`, `Api_v1_saasowner.php`, `AndroidBuildCard.tsx`, `scripts/verify_nos.sh`, `tests/test_android_wf11_gaps.php`)
**Verdict:** APPROVED

---

## Evidence Report

### FINDING-01: Status Polling 405 Fix

`AndroidBuildCard.tsx` line 61 now reads:
```ts
apiFetch<BuildState>(`/saasowner/tenants/${kode}/android-build/status`)
```
Previously it used the bare `/android-build` path, which CI3 routed to `triggerAndroidBuild` (a POST-only handler), causing a 405. The fix is correct and confirmed by both the diff and `test_android_wf11_gaps.php` assertion 3.

### FINDING-02: Download 404 Fix

`Api_v1_saasowner::androidBuildDownload()` added at line 989:

- **Owner-only gate:** `$this->requireBackofficeRole(['owner'])` — first line of the method.
- **Role validation:** `$validRoles = ['siswa', 'guru', 'orangtua']` with `in_array(..., true)` strict check; returns `INVALID_ROLE` (422) on failure.
- **Build status guard:** `$buildStatus !== 'ready'` → `BUILD_NOT_READY` (409).
- **R2 presigned URL:** calls `$r2Service->generatePresignedUrl($urlKey, $ttl)` when R2 is configured and `validateObjectKey` passes; falls back to raw stored URL key otherwise (safe — stored server-side, not user-supplied).
- **Response shape:** `['url' => $url, 'expires_at' => time() + $ttl]` — matches requirements exactly.
- **Column name construction:** `'android_apk_url_' . $role` where `$role` is validated against the whitelist before use — no SQL injection path.

Route in `routes.php` line 1088:
```php
$route['api/v1/saasowner/tenants/(:any)/android-build/download'] = 'Api_v1_saasowner/androidBuildDownload/$1';
```
Inserted at line 1088, before the bare catch-all at line 1089 — ordering is correct for CodeIgniter's first-match routing.

`R2_storage_service` is already `require_once`'d at line 15 (pre-existing) and `getMasterDb()` is confirmed in `Saas_backoffice_service` (line 947).

### FINDING-03: Env Var Name Mismatch Fix

Both `triggerAndroidBuild` (line 847–848) and `retryAndroidBuild` (line 1088–1089) now use the fallback pattern:
```php
$ghOwner = (string)(getenv('NOS_GH_OWNER') ?: getenv('GITHUB_REPO_OWNER'));
$ghRepo  = (string)(getenv('NOS_GH_REPO')  ?: getenv('GITHUB_REPO_NAME'));
```
No hardcoding; two occurrences confirmed by `test_android_wf11_gaps.php` assertion 4.

### Additional Route Added (Outside the 3 Findings)

`routes.php` line 257 adds `api/v1/saasowner/forgot-password/status` → `forgotPasswordStatus`. This method pre-existed in the controller (confirmed at HEAD~1 line 308) and was already listed in the auth-bypass whitelist (line 43). The route was simply missing, so this is a pre-existing omission fix bundled into the commit. The method itself uses `requirePost()` and validates via session challenge token — no security regression introduced. This change is unrelated to the 3 approved findings but is harmless and does not alter any approved behavior.

`require_once` for `Public_exception.php` was added (line 6). The `forgotPasswordStatus` method uses `Public_exception`, so this was a latent missing include that was not surfaced before because CI3 may have loaded it via another path. No behavioral impact on the 3 findings.

### Verification Evidence

Commit message records: `bash scripts/verify_nos.sh → EXIT 0`, `777 PHP files lint clean`, `20+ CLI suites pass`, `Vite build + Vitest pass`. New PHP test suite `test_android_wf11_gaps.php` registered in `verify_nos.sh` with 10 assertions covering all 3 findings.

### No Issues Found

- No hardcoded domains or credentials.
- No unrelated refactors to production logic.
- No `WHERE school_id` queries added.
- No cross-DB queries.
- Env fallback pattern applied in both call sites, not just one.
- Download route ordering is correct (more specific before catch-all).
