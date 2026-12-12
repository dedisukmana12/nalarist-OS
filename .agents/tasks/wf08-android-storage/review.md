# Code Review: WF-08 — Android App Factory Signing, Artifact Storage & Download Security

**Commit:** 62257a0  
**Base:** 2250378  
**Reviewer pass:** 1 (initial)  
**Verdict:** APPROVED

---

## Verification Evidence

Commit message records `bash scripts/verify_nos.sh EXIT 0`:
- 776 PHP files lint clean
- 22 pure-CLI test suites, all PASS (40 WF-08 assertions in `tests/test_android_wf08_storage.php`)
- Frontend build, 12 Vitest tests, ESLint 0 errors
- Browser E2E and DB integration: NOT RUN — reported as BLOCKED (no isolated test DB), correctly labelled

Spot-check run of `php tests/test_android_wf08_storage.php`: **40 PASS, 0 FAIL** (confirmed by running the suite in this session).

---

## Findings by Security Requirement

### 1. `validateObjectKey` path traversal prevention
**Result: PASS**

Explicit guards before the regex:
- `strpos($objectKey, '..')` → false
- `strpos($objectKey, '//')` → false
- `$objectKey[0] === '/'` → false

The strict regex `^builds\/[a-z0-9_]+\/(siswa|guru|orangtua)\/[0-9]+\.[0-9]+\.[0-9]+\/nos-(siswa|guru|orangtua)-[a-z0-9_]+-[0-9]+\.[0-9]+\.[0-9]+\.apk$` additionally blocks:
- Uppercase tenant codes
- URL-encoded traversal (`%2e%2e` — not matching `[a-z0-9_]+`)
- Null bytes (not matching any character class in the pattern)
- Backslash traversal
- Invalid roles

Spot-check confirmed all traversal vectors return false. The regex does not enforce that the role in the directory segment matches the role in the filename (e.g. `builds/t/siswa/1.0.0/nos-guru-t-1.0.0.apk` passes). This is a cosmetic correctness gap, not a security issue: keys are stored from HMAC-authenticated GitHub Actions callbacks and no client can choose which stored key to sign — the controller queries the correct per-role column from the DB and presigns that specific key. No cross-tenant or cross-role access path exists.

### 2. R2 credentials — no hardcoding
**Result: PASS**

`R2_storage_service::generatePresignedUrl` reads credentials exclusively via `getenv('R2_ENDPOINT')`, `getenv('R2_ACCESS_KEY_ID')`, `getenv('R2_SECRET_ACCESS_KEY')`, `getenv('R2_BUCKET_NAME')`.  
`isConfigured()` checks all five env vars including `R2_ACCOUNT_ID`.  
The Python upload script uses `os.environ["R2_*"]` with hard failures if unset.  
The old inline `generateR2PresignedUrl` private method (which read `NOS_R2_*` env vars) has been removed. No hardcoded credentials appear anywhere in the diff.

### 3. SHA-256 validation in callback
**Result: PASS**

`Api_v1_public::androidBuildCallback()` (line 506): `preg_match('/^[0-9a-f]{64}$/', $sha256)` — rejects uppercase, wrong length (40-char SHA-1, 65+ chars), non-hex characters. Fields are optional (null skips validation and storage). Spot-check confirmed the regex is correct.

### 4. No legacy `goto` controller edited
**Result: PASS**

`git diff --name-only` shows only `Api_v1_public.php` and `Api_v1_saasowner.php` among controllers — both are modern `Api_v1_*` controllers, not in the 53-controller legacy list.

### 5. No DB mutations on live/demo databases
**Result: PASS**

- `Android_build_job_service` uses PDO connecting to `nos_saas_master` (via `NOS_MASTER_DB` constant). `markArtifactDeleted` and `listExpiredBuilds` target `saas_tenants` in `nos_saas_master` only. No `nos_t_*` or `nos_t_demo` access.
- `androidBuildCallback` writes to `saas_tenants` in `nos_saas_master` (same as before this PR). The new SHA-256 columns are added to `Android_build_schema.php` via idempotent `ADD COLUMN IF NOT EXISTS`-style schema runner; no test script triggers DDL.
- Test suite is pure CLI with zero DB connections.

---

## Additional Review Points

**`forgotPasswordStatus` new endpoint:** Added to `authorizeEndpointRole` bypass list (unauthenticated, like `forgotPasswordRequest`). Protected by session-bound challenge token with `hash_equals` comparison and 300-second expiry. The challenge token is a 64-char hex string from `bin2hex(random_bytes(32))`. Route registered at `api/v1/saasowner/forgot-password/status`. No concern.

**`download_expires_at` in response:** Returns `time() + 900` unconditionally when `build_status = 'ready'`, even in the DB-URL fallback branch. This is slightly misleading since static URLs do not expire, but it is a minor UX documentation issue, not a correctness or security failure.

**`listExpiredBuilds` SQL:** Uses parameterized PDO query with `:days` bound to `(int)$retentionDays`. No injection vector.

**Upload retry logic:** Exponential backoff: sleep `2^(attempt-1)` seconds (1s, 2s), `head_object` verification after each upload. Correct.

**`getDownloadUrls` error propagation:** If any single key fails `validateObjectKey` (e.g. tenant code has uppercase), `generatePresignedUrl` throws `InvalidArgumentException`. The caller in `androidBuildStatus` does not call `getDownloadUrls` — it iterates the three DB-sourced keys individually with per-key `validateObjectKey` checks and silently returns `null` for invalid ones. So `getDownloadUrls` is currently not called from any controller path; it exists as a utility. No reachable failure.

---

## Blockers

None.
