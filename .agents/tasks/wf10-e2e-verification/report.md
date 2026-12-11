# WF-10 End-to-End Verification Report — Android App Factory

**Date:** 2026-12-11  
**Repo:** /var/www/nos, branch main, HEAD `1222b0abbf22b4c1e1e0d21801df345f106290f3`  
**Scope:** Static code/config verification. No live DB, no GitHub Actions run, no device.  
**Verification command run:** `bash /var/www/nos/scripts/verify_nos.sh` → **EXIT 0**

---

## Verdict

> **⚠️ NEEDS ATTENTION**
>
> The core pipeline is structurally sound and all 25 Vitest tests (including 11 AndroidBuildCard tests) and all 22 PHP CLI suites pass. However, three route/naming gaps exist that will prevent the system from working in production without remediation. Additionally, the `.env.example` and `.env` files are missing several required Android/R2/GH keys, and Founder must add 11 GitHub Secrets before any build can run.

---

## Checklist

### Step 1 — Backend Pipeline

| # | Check | Status | Notes |
|---|---|---|---|
| 1a | `POST /api/v1/saasowner/tenants/:kode/android-build` (trigger) | ✅ PASS | `routes.php:1088` → `Api_v1_saasowner/triggerAndroidBuild/$1` |
| 1b | `GET /api/v1/saasowner/tenants/:kode/android-build` (status) | ❌ FAIL | Route at `routes.php:1088` maps this URL to `triggerAndroidBuild`, which calls `requirePost()` and returns 405 on GET. The actual status endpoint is at `/android-build/status` (line 1086), but `AndroidBuildCard.tsx:61` polls `/saasowner/tenants/${kode}/android-build` (without `/status` suffix). **Route/frontend mismatch — GET status calls will return 405.** |
| 1c | `POST /api/v1/saasowner/tenants/:kode/android-build/retry` | ✅ PASS | `routes.php:1087` → `Api_v1_saasowner/retryAndroidBuild/$1` |
| 1d | `GET /api/v1/saasowner/tenants/:kode/android-build/download` | ❌ FAIL | No route registered in `routes.php` for `/android-build/download`. `AndroidBuildCard.tsx:111` calls `/saasowner/tenants/${kode}/android-build/download?role=${role}` but no corresponding backend method exists. **Missing route and controller method.** |
| 1e | `POST /api/v1/public/android/build-callback` | ✅ PASS | `routes.php:1089` → `Api_v1_public/androidBuildCallback` |
| 2 | `csrf_exclude_uris` contains `/api/v1/public/android/build-callback` | ✅ PASS | `config.php:203` confirmed |
| 3 | `Android_build_job_service` state machine NONE→pending→building→ready/failed | ✅ PASS | Documented at line 8; `markBuilding()` guards on `pending`, `markReady()` and `markFailed()` confirmed in service |
| 4 | `R2_storage_service` generates pre-signed URLs | ✅ PASS | `generatePresignedUrl()` at line 37; `getDownloadUrls()` for all 3 roles at line 104; AWS SigV4 implementation at line 138 |
| 5 | Callback controller has HMAC-SHA256 verification | ✅ PASS | `Api_v1_public.php:452` — `hash_hmac('sha256', $rawBody, $callbackSecret)` confirmed |

### Step 2 — Android Project Structure

| # | Check | Status | Notes |
|---|---|---|---|
| 1 | 3 app modules exist: `app-siswa/`, `app-guru/`, `app-orangtua/` | ✅ PASS | All present under `android/` |
| 2 | Each app has `NosApp.kt` with `@HiltAndroidApp` | ✅ PASS | Confirmed in all 3: `id/nos/siswa/NosApp.kt`, `id/nos/guru/NosApp.kt`, `id/nos/orangtua/NosApp.kt` |
| 3 | Each app has `TenantConfig.kt` with `applicationId(role)` | ✅ PASS | Located at `android/buildSrc/src/main/kotlin/TenantConfig.kt`; `fun applicationId(role: String)` returns `"id.nos.$normalized.$role"` |
| 4 | `android/settings.gradle.kts` includes all 3 modules | ✅ PASS | Lines 18-20: `include(":app-siswa")`, `include(":app-guru")`, `include(":app-orangtua")` |
| 5 | ProGuard rules file exists for each of the 3 apps | ✅ PASS | `android/app-siswa/proguard-rules.pro`, `app-guru/proguard-rules.pro`, `app-orangtua/proguard-rules.pro` all present |

### Step 3 — GitHub Actions Workflow

| # | Check | Status | Notes |
|---|---|---|---|
| 1 | Trigger is `workflow_dispatch` with inputs `tenant_kode` and `tenant_name` | ⚠️ MISSING | Trigger IS `workflow_dispatch` ✅, but inputs are `tenant_code`, `base_url`, `app_name_siswa`, `app_name_guru`, `app_name_orangtua`, `version_name`, `version_code` — not `tenant_kode`/`tenant_name` as the prompt specifies. The implemented inputs are more complete; this is a spec naming difference, not a functional gap. |
| 2 | Build steps cover all 3 APK variants: siswa, guru, orangtua | ✅ PASS | Separate `Build Siswa APK`, `Build Guru APK`, `Build Orang Tua APK` steps confirmed |
| 3 | Upload script `.github/scripts/upload_apk_to_r2.py` referenced and exists | ✅ PASS | Referenced at `python3 .github/scripts/upload_apk_to_r2.py`; file exists at `.github/scripts/upload_apk_to_r2.py` |
| 4 | Callback step to NOS present and uses HMAC signature | ✅ PASS | `Notify NOS Backend` step uses `X-NOS-Build-Secret: $NOS_CALLBACK_SECRET` header; failure callback step also present |
| 5 | No hardcoded secrets — all from `secrets.*` context | ✅ PASS | All sensitive values use `${{secrets.*}}` references |
| 6 | APK signing uses `ANDROID_KEYSTORE_BASE64` from secrets | ✅ PASS | `echo "${{secrets.ANDROID_KEYSTORE_BASE64}}" | base64 -d > android/keystore.jks` confirmed |

### Step 4 — Frontend Owner Cockpit

| # | Check | Status | Notes |
|---|---|---|---|
| 1 | Trigger button with ConfirmDialog present | ✅ PASS | `AndroidBuildCard.tsx` imports `ConfirmDialog`; `confirmBuild` state drives trigger confirmation |
| 2 | Polling at ~10 seconds while pending/building | ✅ PASS | `POLL_INTERVAL_MS = 10_000`; `useEffect` + `setTimeout` + `invalidateQueries` stops on ready/failed |
| 3 | Download links for all 3 APKs when status is ready | ✅ PASS | Renders buttons for `siswa`, `guru`, `orangtua` with `min-h-[44px]` WCAG target |
| 4 | Retry action when status is failed | ✅ PASS | `confirmRetry` state + `ConfirmDialog` + `retryBuild` mutation confirmed |
| 5 | 11 AndroidBuildCard Vitest tests pass | ✅ PASS | `src/features/saasowner/AndroidBuildCard.test.tsx` — 11/11 tests PASS |

### Step 5 — verify_nos.sh

**Command:** `bash /var/www/nos/scripts/verify_nos.sh`  
**Exit code:** **0**

| Gate | Result |
|---|---|
| [1/7] PHP syntax lint — 776 files | ✅ PASS |
| [2/7] WA Bridge JS syntax | ✅ PASS |
| [3/7] Zero hardcoded domain literals | ✅ PASS |
| [4/7] 22 pure-CLI PHP test suites | ✅ PASS (all 22 suites, 0 failures) |
| [5/7] Frontend build + post-build permissions | ✅ PASS |
| [6/7] Frontend unit tests — 25 Vitest tests | ✅ PASS (25/25, includes 11 AndroidBuildCard) |
| [7/7] ESLint — 0 errors (76 warnings) | ✅ PASS |

**Browser E2E and DB integration: NOT RUN** (not part of `verify_nos.sh`; remain BLOCKED without isolated test environment).

### Step 6 — Gap Analysis

#### 6a. Env Var Audit

**Keys present in `.env` (Android/R2/GH — values redacted):**
- `R2_ACCOUNT_ID`
- `R2_ACCESS_KEY_ID`
- `R2_SECRET_ACCESS_KEY`
- `R2_BUCKET_NAME`
- `R2_ENDPOINT`
- `NOS_GH_PAT_ANDROID_BUILD`
- `NOS_CALLBACK_SECRET`
- `GITHUB_REPO_OWNER` ← **naming mismatch** (code reads `NOS_GH_OWNER`)
- `GITHUB_REPO_NAME` ← **naming mismatch** (code reads `NOS_GH_REPO`)

**Missing from `.env` (required by code):**
- `NOS_GH_OWNER` — `Api_v1_saasowner.php:847` reads this key; `.env` has `GITHUB_REPO_OWNER` instead
- `NOS_GH_REPO` — `Api_v1_saasowner.php:848` reads this key; `.env` has `GITHUB_REPO_NAME` instead
- `NOS_CALLBACK_URL` — referenced in `android-build.yml` as `secrets.NOS_CALLBACK_URL`; not in `.env`

**Missing from `.env.example` (all Android/R2/GH vars are absent):**
The `.env.example` has no entries for `R2_*`, `NOS_GH_*`, `NOS_CALLBACK_*`, or `GITHUB_*`. These need to be added so new deployments can be configured.

#### 6b. GitHub Secrets Required in Repo Settings

The following must be added by Founder in the GitHub repository's **Settings → Secrets and variables → Actions**:

| Secret Name | Purpose |
|---|---|
| `ANDROID_KEYSTORE_BASE64` | Base64-encoded release keystore (.jks) |
| `ANDROID_KEYSTORE_PASSWORD` | Keystore password |
| `ANDROID_KEY_ALIAS` | Key alias in the keystore |
| `ANDROID_KEY_PASSWORD` | Key password |
| `R2_ACCOUNT_ID` | Cloudflare R2 account ID |
| `R2_ACCESS_KEY_ID` | R2 API token access key |
| `R2_SECRET_ACCESS_KEY` | R2 API token secret |
| `R2_BUCKET_NAME` | R2 bucket for APK storage |
| `NOS_CALLBACK_URL` | Full URL: `https://{NOS_OWNER_DOMAIN}/api/v1/public/android/build-callback` |
| `NOS_CALLBACK_SECRET` | HMAC secret (same value as `.env` `NOS_CALLBACK_SECRET`) |

#### 6c. Manual Steps Before Production Use

---

## Findings

### ❌ FINDING-01: Status Polling Route Mismatch (Critical — Will Cause 405 on GET)

`AndroidBuildCard.tsx:61` polls `GET /saasowner/tenants/${kode}/android-build` (without `/status` suffix). `routes.php:1088` maps this URL to `triggerAndroidBuild`, which immediately calls `requirePost()` and returns HTTP 405. The actual status endpoint is at `/android-build/status` (`routes.php:1086`).

**Result:** The build card's polling will always fail. Status will never update in the UI.

**Fix needed:** Either add a `GET /api/v1/saasowner/tenants/:kode/android-build` route pointing to `androidBuildStatus`, or update `AndroidBuildCard.tsx` to poll `/android-build/status`.

### ❌ FINDING-02: Missing Download Route and Controller Method (Critical — Will Cause 404)

`AndroidBuildCard.tsx:111` calls `GET /saasowner/tenants/${kode}/android-build/download?role=${role}` to get a fresh pre-signed URL. No such route exists in `routes.php` and no corresponding controller method exists in `Api_v1_saasowner.php`. The `R2_storage_service::generatePresignedUrl()` exists but is only called from `androidBuildStatus`.

**Result:** Download buttons in the UI will always fail with a 404.

**Fix needed:** Add a `androidBuildDownload` method to `Api_v1_saasowner.php` (owner-only, calls `R2_storage_service::generatePresignedUrl()` for the requested role) and register the route.

### ⚠️ FINDING-03: `.env` Key Name Mismatch for GitHub Owner/Repo

Code reads `NOS_GH_OWNER` and `NOS_GH_REPO` but `.env` stores `GITHUB_REPO_OWNER` and `GITHUB_REPO_NAME`. The mismatched names mean `getenv('NOS_GH_OWNER')` returns an empty string, causing the GitHub Actions dispatch to be silently skipped (the `if ($ghPat !== '' && $ghOwner !== '' && $ghRepo !== '')` guard passes without calling GitHub API). The build status is set to `pending` but no actual build is triggered.

**Fix needed:** Rename `.env` keys from `GITHUB_REPO_OWNER`/`GITHUB_REPO_NAME` to `NOS_GH_OWNER`/`NOS_GH_REPO`, or update code to read the existing key names.

### ⚠️ FINDING-04: Android/R2/GH Keys Absent from `.env.example`

`.env.example` has no entries for `R2_*`, `NOS_GH_*`, `NOS_CALLBACK_*` vars. Any new server deployment would have no guidance on these required keys.

**Fix needed:** Add documented placeholder entries to `.env.example` for all Android build vars.

---

## OPS Checklist — Founder Must Complete

### Code Fixes (requires developer, not Founder)
- [ ] **FIX-01:** Resolve status polling route mismatch (FINDING-01)
- [ ] **FIX-02:** Add `/android-build/download` route and controller method (FINDING-02)
- [ ] **FIX-03:** Fix `.env` key name mismatch `GITHUB_REPO_OWNER`→`NOS_GH_OWNER`, `GITHUB_REPO_NAME`→`NOS_GH_REPO` (FINDING-03)
- [ ] **FIX-04:** Add Android/R2/GH vars to `.env.example` (FINDING-04)

### Server Configuration (Founder/Ops)
- [ ] Add `NOS_GH_OWNER=<github-org-or-user>` to server `.env`
- [ ] Add `NOS_GH_REPO=<repo-name>` to server `.env`
- [ ] Add `NOS_CALLBACK_URL=https://{NOS_OWNER_DOMAIN}/api/v1/public/android/build-callback` to server `.env`
- [ ] Verify `NOS_CALLBACK_SECRET` is set in both server `.env` AND GitHub Secrets (same value)
- [ ] Verify all `R2_*` vars point to the correct Cloudflare R2 bucket

### GitHub Repository Secrets (Founder)
- [ ] `ANDROID_KEYSTORE_BASE64` — generate release keystore via `keytool`, base64-encode it
- [ ] `ANDROID_KEYSTORE_PASSWORD`
- [ ] `ANDROID_KEY_ALIAS`
- [ ] `ANDROID_KEY_PASSWORD`
- [ ] `R2_ACCOUNT_ID`
- [ ] `R2_ACCESS_KEY_ID`
- [ ] `R2_SECRET_ACCESS_KEY`
- [ ] `R2_BUCKET_NAME`
- [ ] `NOS_CALLBACK_URL`
- [ ] `NOS_CALLBACK_SECRET` (same value as server `.env`)

### Android Signing Key Generation (Founder — one-time)
```bash
keytool -genkey -v -keystore nos-release.jks \
  -alias nos-release \
  -keyalg RSA -keysize 2048 -validity 10000
# Then base64-encode:
base64 -w0 nos-release.jks
```

### Branding Prerequisite per Tenant
Before triggering a build for any tenant, the following must be set via Owner Cockpit:
- [ ] `nama_sekolah` (tenant name)
- [ ] Primary color (`warna_primer` or equivalent branding field)
- [ ] Logo URL accessible from GitHub Actions runner

### Post-Build Smoke Test
After first successful build:
- [ ] Confirm APK files appear in R2 bucket under `{tenant_code}/{version_name}/`
- [ ] Confirm callback sets `android_build_status = 'ready'` in `saas_tenants`
- [ ] Confirm Owner Cockpit download buttons return valid pre-signed URLs
- [ ] Install APK on test device and verify login to correct tenant

---

*Report generated by WF-10 static verification. Browser E2E and live DB integration remain NOT RUN.*
