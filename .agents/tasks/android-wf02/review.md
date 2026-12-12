# Code Review — WF-02 Android Backend Foundation

**Commit:** `9ebfcc8`  
**Branch:** `main`  
**Files changed:** 13 (1763 insertions)

---

## Evidence summary

### Security checklist

| Item | Result |
|---|---|
| `NOS_APP_ENCRYPTION_KEY` from env only | ✅ `readSigningKey()` reads env → constant → `.env` file; throws `RuntimeException` if still empty (fail-closed). No hardcoded value. |
| `token_hash` stores SHA-256, never raw | ✅ `storeRefreshToken()` stores `hash('sha256', $rawToken)`; `refresh()` and `logout()` compute the hash before every query. |
| Tenant isolation in `verifyAccessToken` | ✅ Compares `$payload['tenant_db']` to `NOS_TENANT_DB`; throws `TENANT_MISMATCH` on mismatch. Test exercises this path with a crafted cross-tenant token. |
| `Android_build_schema` uses master DB | ✅ `ensureAndroidBuildSchema()` creates its own PDO connection using `NOS_MASTER_DB`/`NOS_DB_HOST`/`NOS_DB_USER`/`NOS_DB_PASS` constants (populated from `.env` by `Saas_bootstrap.php`). |
| No invented `WHERE school_id` | ✅ Not present in any new code. |
| No cross-DB queries | ✅ No hardcoded DB names in queries. |
| No legacy `goto` controllers touched | ✅ Only new files and existing non-obfuscated files edited. |
| Routes registered explicitly | ✅ 4 entries added to `application/config/routes.php`. |

### Task completeness

| Task | Status |
|---|---|
| `Android_branding_schema` — idempotent tenant migration, registered in runner | ✅ |
| `Android_build_schema` — idempotent master migration via `Saas_backoffice_service` | ✅ |
| `brandingV1()` — public GET, graceful column fallback | ✅ |
| `Mobile_auth_service` + `Api_v1_auth` — login/refresh/logout | ✅ (but see blocker) |
| Test suite ≥20 assertions, in verify_nos.sh | ✅ 36 assertions |
| `docs/EXECUTION_STATE.md` updated, existing STEP entries untouched | ✅ |
| `docs/NOS_ANDROID_MASTER_SPEC.md` updated | ✅ |

---

## Blocker

### B-01 — Auth POST endpoints blocked by CI3 CSRF middleware

**File:** `application/config/config.php:194`  
**Trigger path:** Any mobile client POSTing to `/api/v1/auth/login`, `/api/v1/auth/refresh`, or `/api/v1/auth/logout` without a valid CI3 CSRF cookie+token.

**Evidence:**

`application/config/config.php` lines 194–202:
```php
$config['csrf_exclude_uris'] = array(
    'api',
    'api/v1/saasowner/login',
    'api/v1/saasowner/forgot-password/(request|reset)',
    'api/v1/public/payment-webhook/(.*)',
    'api/v1/public/ppdb/wa/webhook',
    'api/(?!v1/)(.*)' // legacy Android API (Bearer); /api/v1/* (web session) MUST keep CSRF
);
```

The comment is explicit: `/api/v1/*` retains CSRF. The three new routes — `api/v1/auth/login`, `api/v1/auth/refresh`, `api/v1/auth/logout` — fall under `/api/v1/*` and are **not listed** in `csrf_exclude_uris`.

The analogous case of `api/v1/saasowner/login` (a session-less POST that must bypass CSRF) is excluded with the comment "no school session yet, so CSRF will fail." The same applies to mobile Bearer-token auth: an Android APK making a first login request has no browser session and therefore cannot supply a CSRF cookie or token.

**User-visible consequence:** Every call to these three endpoints from an Android client returns a CI3 CSRF failure (HTTP 403, HTML error page) before the controller runs. The mobile auth system is entirely unreachable in production.

**Correction:** Add the three routes to `csrf_exclude_uris` in `application/config/config.php`:
```php
'api/v1/auth/login',
'api/v1/auth/refresh',
'api/v1/auth/logout',
```

No other changes are required for these endpoints.

---

## Non-blocking observations (informational only)

- `Api_v1_auth::logout()` instantiates `Mobile_auth_service` twice — once to verify the access token, once to revoke the refresh token. Both succeed; this is wasteful but not incorrect.
- `Mobile_auth_service::logout()` does `update` then `get_where` on the same hash to find `user_id` for audit. After `update` sets `revoked_at`, the row still exists (no filter on `revoked_at`), so the audit fires correctly.
- The `ensureMasterSchema()` early-return at version ≥14 now calls both `ensureYayasanGroupSchema()` and `ensureAndroidBuildSchema()` unconditionally on every request. Each has its own version guard (≥15 and ≥16 respectively) so the overhead is one DB query each after they have run once. This is the established pattern for post-v14 incremental upgrades and is acceptable.
