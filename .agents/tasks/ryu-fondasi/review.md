# Code Review: RYU AI Companion — Fondasi

**Branch:** ryu-fondasi  
**HEAD:** 5cb69ef2  
**Reviewer:** wf-code-reviewer  
**Date:** 2026-12-15  

---

## Evidence Summary

Test suite run (`php tests/test_ryu_fondasi.php`):  
- **36 PASS**, **0 FAIL**, **2 BLOCKED** (tests 9–10 require `NOS_TEST_DB`, correctly labeled per AGENTS.md 2.1)  
- verify_nos.sh: EXIT 0, 29 suites, PHP lint clean, Vite build PASS per commit message c68c302c

---

## Criteria Evaluation

### 1. Multi-provider constraint ✅
`'gemini'` as a bare provider slug does not appear in `Ai_quota_service.php` or `Ryu_service.php`. Both files are provider-agnostic — `Ryu_service::ask()` delegates to `$this->providerService->chat()` without naming any provider. Provider dispatch is entirely within `Ai_provider_service.php`.

### 2. API key security ✅
`NOS_GEMINI_API_KEY` is read only via `getenv('NOS_GEMINI_API_KEY')` at `Ai_provider_service.php:146`. No literal key patterns (`AIza…`, `sk-…`) appear in any new file. The key appears in the outgoing cURL URL query string (Gemini's required format), which is not logged to PHP app logs — `_curlPost` logs only HTTP status and curl error, not the URL.

### 3. Zero hardcoded domains/literals ✅
No literal domain names, school names, or hardcoded pricing appear in any new backend or frontend file. `NOS_TENANT_NAME` and `NOS_TENANT_CODE` constants are read from the runtime environment.

### 4. Quota tables in nos_saas_master only ✅
All `saas_ai_quotas`, `saas_ai_quota_logs`, and `saas_ryu_config` operations in every new library file use `$this->master`, which is an explicit connection constructed against `NOS_MASTER_DB` (defaults to `nos_saas_master`). No `$this->db` (tenant connection) access occurs in `Ai_quota_service`, `Ai_provider_service`, or `Ryu_service`.

The migration file (`20261215000000_create_ryu_ai_tables.php`) uses `$this->db` and is NOT registered in `Tenant_migration_runner`, so it cannot be accidentally run against tenant databases via `migrate_all_tenants.php`. The migration comment incorrectly says "Run via `migrate_all_tenants.php`" — that runner targets only tenant DBs — but the actual DDL is applied at runtime by the `ensureXxx()` methods in the service constructors, which correctly target `$this->master`. This is a documentation inaccuracy on the migration file, not a data-safety failure.

### 5. Fail gracefully ✅
`Ai_provider_service::chat()` wraps all provider dispatch in `try/catch(Throwable)` and returns `'[RYU tidak tersedia saat ini. Silakan coba lagi.]'` on any exception. `_chatGemini` returns a fallback string when `NOS_GEMINI_API_KEY` is empty, when cURL fails twice, or when the response JSON lacks the expected key. No fatal errors are reachable through the chat path.

### 6. RBAC enforcement ✅
- `POST /api/v1/ai/ryu/chat`: calls `$this->requireAuth()` as the first statement — `Api_v1_ai.php:302`.
- `GET /api/v1/ai/ryu/quota`: calls `$this->requireAuth()` as the first statement — `Api_v1_ai.php:347`.
- `GET /api/v1/saasowner/ai/quota/:id` and `POST /api/v1/saasowner/ai/quota/topup`: both call `$this->requireBackofficeRole(['owner'])`, which performs session lookup against `nos_saas_master.saas_owner_users` and throws `UNAUTHENTICATED` / `FORBIDDEN` before any service call — `Api_v1_saasowner.php:1205, 1220`.

### 7. DOMPurify ✅
`RyuWidget.tsx` renders RYU responses via `dangerouslySetInnerHTML={{ __html: sanitizeHtml(msg.text) }}` at line ~176. `sanitizeHtml` is imported from `../../lib/sanitize` which wraps DOMPurify. User messages are rendered as plain text (`<span>{msg.text}</span>`), so only RYU output is passed through DOMPurify.

### 8. Routes registered ✅
All 4 routes appear in `routes.php`:
- `api/v1/ai/ryu/chat` → `Api_v1_ai/ryuChat` [POST]
- `api/v1/ai/ryu/quota` → `Api_v1_ai/ryuQuota` [GET]
- `api/v1/saasowner/ai/quota/topup` → `Api_v1_saasowner/aiQuotaTopup` [POST]
- `api/v1/saasowner/ai/quota/(:num)` → `Api_v1_saasowner/aiQuotaByTenant/$1` [GET]

### 9. Test suite registered ✅
`"tests/test_ryu_fondasi.php"` appears at line 81 of `scripts/verify_nos.sh`.

### 10. Test count ✅
The file contains 42 `$check`/`$blockCheck` calls (36 assertions + 2 blocked = 38 executable checks, plus 4 bonus checks). Well above the 20-assertion minimum.

### 11. DB-dependent tests labeled BLOCKED ✅
Tests 9 and 10 are labeled `BLOCKED` with the reason `NOS_TEST_DB not set`, per AGENTS.md 2.1 rules. They skip entirely rather than attempting live DB access.

### 12. OpenAI/Anthropic stubs ✅
`_chatOpenai` returns `'[Provider OpenAI belum dikonfigurasi]'` and `_chatAnthropic` returns `'[Provider Anthropic belum dikonfigurasi]'`. Both are plain string returns with no exception-throwing code paths.

### 13. Migration idempotent ✅
All three `CREATE TABLE` statements use `IF NOT EXISTS`. Seed inserts use `INSERT IGNORE`. Verified in `Ai_quota_service.php:40,50`, `Ai_provider_service.php:43`, and `migration:20,41,54`.

### 14. No legacy controller edits ✅
`git diff --name-only` shows only `Api_v1_ai.php` and `Api_v1_saasowner.php` among controllers — neither is an obfuscated goto controller.

### 15. Frontend mobile-friendliness ✅
The floating trigger button has `min-h-[44px]` (line ~116), the close button has `min-h-[44px] min-w-[44px]` (line ~149), the textarea has `min-h-[44px]` (line ~198), and the send button has `min-h-[44px] min-w-[44px]` (line ~214). All interactive elements meet the 44px minimum.

---

## Non-blocking Observations (not blockers)

**`ryuChat` always returns `quota_remaining: 0`**  
`Api_v1_ai::ryuChat` constructs `$tenantId = 0` and never reassigns it before calling `getRemainingQuota(0)`. This field is returned in the JSON response but the frontend ignores it (the `onSuccess` handler calls `qc.invalidateQueries` instead), so there is no visible user impact. It is dead code with a misleading comment `// Re-resolve tenant id via Ryu_service internal (not exposed; use direct approach)`. This can be cleaned up in a follow-up step.

**`ryuQuota` can create a phantom `saas_ai_quotas` row for `tenant_id=0`**  
If the master DB lookup of `saas_tenants` fails while resolving a tenant, `tenantId` stays 0 and `getQuotaUsage(0)` triggers `initQuotaIfNeeded(0)`, inserting one phantom row per month in `nos_saas_master.saas_ai_quotas`. This does not affect real tenants (their rows use their actual IDs) and is harmless in practice since `NOS_TENANT_CODE` is always set by `Saas_bootstrap.php` for authenticated requests. But it represents a logical gap worth fixing in the next iteration.

**Migration comment inaccurate**  
`20261215000000_create_ryu_ai_tables.php` says "Run via `migrate_all_tenants.php`" but that runner only targets tenant DBs. The actual DDL is applied at runtime by the service constructors. The comment should say "Applied automatically at runtime by service constructors; migration file is provided for documentation and manual apply against `nos_saas_master`."

---

## Verdict

All 15 required criteria pass. No blockers found.
