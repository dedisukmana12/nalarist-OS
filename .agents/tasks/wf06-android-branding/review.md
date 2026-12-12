# Code Review — WF-06: Android App Factory: Tenant-Specific Branding & Package Generation

**Commit:** b209cdd  
**Reviewer:** Code Review Agent  
**Files changed:** 13 (918 insertions, 21 deletions)

---

## Evidence Summary

### Check 1 — Credentials only via `getenv()`

All secrets are read exclusively through `getenv()`:

- `Api_v1_saasowner.php:804-806`: `NOS_GH_PAT_ANDROID_BUILD`, `NOS_GH_OWNER`, `NOS_GH_REPO` via `(string)getenv(...)`.
- `Api_v1_saasowner.php:899-902`: `NOS_R2_ENDPOINT`, `NOS_R2_ACCESS_KEY_ID`, `NOS_R2_SECRET_ACCESS_KEY`, `NOS_R2_BUCKET_NAME` via `(string)getenv(...)`.
- `Api_v1_public.php:443`: `NOS_CALLBACK_SECRET` via `(string)getenv(...)`.

No hardcoded credential value found in any changed file. **PASS**

---

### Check 2 — `androidBuildCallback` HMAC verification before DB mutation

`Api_v1_public.php` (lines ~436–517):

1. Reads raw body via `file_get_contents('php://input')` before JSON decode.
2. Reads `NOS_CALLBACK_SECRET` from env; rejects immediately (401) if empty.
3. Reads `X-NOS-Build-Secret` header; rejects immediately (401) if empty.
4. Computes `hash_hmac('sha256', $rawBody, $callbackSecret)` and compares via `hash_equals`.
5. Only after signature passes does it parse JSON and perform `masterDb->update('saas_tenants', ...)`.

Fail-closed: empty secret or missing header both cause 401 before any DB work. **PASS**

---

### Check 3 — 409 guard for existing pending/building status

`Api_v1_saasowner.php` (triggerAndroidBuild): queries `saas_tenants` with `where_in('android_build_status', ['pending', 'building'])` and returns HTTP 409 `BUILD_IN_PROGRESS` before the GitHub API call and before the pending status update. **PASS**

---

### Check 4 — `requireOwnerAuth()` / `requireBackofficeRole()` on both methods

The constructor calls `authorizeEndpointRole()`, which looks up the method name in a `$roles` map:

- `'triggerAndroidBuild' => ['owner']` (line 147)
- `'androidBuildStatus'  => ['owner']` (line 148)

Both methods also call `$this->requireBackofficeRole(['owner'])` explicitly at the top of each method body — belt-and-suspenders. Auth gates are present in two layers. **PASS**

---

### Check 5 — No legacy goto-obfuscated controllers modified

`git diff HEAD~1..HEAD --name-only` shows only:
- `application/libraries/Android_tenant_config_service.php` (new)
- `application/libraries/Saas_backoffice_service.php` (9-line getMasterDb() addition)
- `application/controllers/Api_v1_saasowner.php` (new methods only)
- `application/controllers/Api_v1_public.php` (new method only)
- `application/config/routes.php`, `application/config/config.php`
- `android/buildSrc/…`, `android/app-*/build.gradle.kts`
- `.github/scripts/upload_apk_to_r2.py`
- `scripts/verify_nos.sh`, `tests/test_android_wf06_tenant_config.php`

None of the 53 legacy obfuscated controllers appear. **PASS**

---

### Check 6 — `normalizePackageSegment` correctness

`Android_tenant_config_service.php` lines 36–39:

```php
$lower   = strtolower($kodeSekolah);
$stripped = preg_replace('/[^a-z0-9]/', '', $lower);
return substr($stripped, 0, 50);
```

- Lowercases input.
- Strips all non-alphanumeric characters.
- Truncates to 50 chars.
- Returns empty string for blank input (preg_replace on `''` returns `''`, substr of `''` is `''`).

Test assertions 1–4 in `test_android_wf06_tenant_config.php` confirm expected outputs for `"MA BojongJati"`, `"SDN 01 Test!"`, `""`, and long inputs. **PASS**

---

### Check 7 — All three routes in `routes.php` and callback in `csrf_exclude_uris`

`application/config/routes.php` lines 1085–1087:

```
api/v1/saasowner/tenants/(:any)/android-build/status → androidBuildStatus/$1
api/v1/saasowner/tenants/(:any)/android-build        → triggerAndroidBuild/$1
api/v1/public/android/build-callback                 → androidBuildCallback
```

Route ordering: `android-build/status` appears before `android-build`, so the more-specific route is matched first. **PASS**

`application/config/config.php` csrf_exclude_uris: `'api/v1/public/android/build-callback'` added. **PASS**

---

### Check 8 — Test count ≥ 20 and suite registered in `verify_nos.sh`

`grep -c '\$check(' tests/test_android_wf06_tenant_config.php` → **27** assertions.

`scripts/verify_nos.sh` has `"tests/test_android_wf06_tenant_config.php"` added to `SUITES` array.

Commit message records: `verify_nos.sh EXIT 0`, 18 suites (27 new + 355 existing assertions). **PASS**

---

### Check 9 — Upload script outputs `APK_URL_{ROLE}=…` and exits 1 on failure

`.github/scripts/upload_apk_to_r2.py` (new code):

```python
print(f"APK_URL_{role.upper()}={key}")
```
Printed after each successful `s3.upload_file()`.

On upload exception: sets `success = False`, prints to stderr.  
At end:
```python
if not success:
    return 1
```
Main calls `sys.exit(main())`, so exit code 1 propagates. **PASS**

---

### Check 10 — No hardcoded domain, tenant, or credential in changed files

- `api.github.com` in `Api_v1_saasowner.php:809` is the fixed GitHub public API endpoint (not an NOS infrastructure domain), required to call workflow_dispatch.
- `"https://demo.nos.id"` appears in `TenantConfig.kt:40` as a Gradle property fallback default; this was **pre-existing** before this commit (confirmed via `git show HEAD~1:android/buildSrc/src/main/kotlin/TenantConfig.kt`). The diff did not introduce it.
- No NOS business domain literals, tenant codes, or credentials appear in any file introduced by this commit.

**PASS**

---

## Verdict

All 10 required checks pass. No blockers found.
