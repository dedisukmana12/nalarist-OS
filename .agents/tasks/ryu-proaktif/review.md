# Code Review: RYU AI Companion Proaktif

**Branch:** `ryu-proaktif`  
**Commit:** `e1dd9b67`  
**Verdict:** APPROVED  
**Date:** 2026-12-15

---

## Evidence Summary

### Verification Evidence (from commit)
- `bash scripts/verify_nos.sh --quick` EXIT 0
- 31 PHP CLI suites PASS
- `test_ryu_proaktif.php` 24 assertions PASS (0 failed, 0 blocked)
- `test_ryu_fondasi.php` 36 PASS + 2 BLOCKED (NOS_TEST_DB)
- Browser E2E and DB integration: NOT RUN (correctly reported as such)

### Files Changed
- `application/libraries/Ryu_service.php` — +515 lines
- `application/controllers/Api_v1_ai.php` — +21 lines
- `application/config/routes.php` — +1 line
- `frontend/src/features/ai/RyuWidget.tsx` — +41 lines
- `tests/test_ryu_proaktif.php` — new file, 264 lines, 24 assertions
- `scripts/verify_nos.sh` — +1 line (suite registration)
- `tests/test_ryu_fondasi.php` — 1 line updated (assertion 14 broadened for new return pattern)
- `docs/EXECUTION_STATE.md` — NEXT_UP advanced to RYU Generatif

---

## Constraint Verification

### 1. `buildSchoolContext()` — DB queries wrapped in try/catch
**PASS.** Test assertion 17 counts ≥5 try/catch blocks in the method body. Inspection confirms every individual DB query block (master_tp, master_smt, guru lookup, jadwal_hari_ini, jadwal_besok, atp_modul_status, unfilled_kbm, siswa_sering_absen, siswa_bawah_kkm, deadline_rapor, kehadiran_guru, siswa_aktif, tagihan, pengumuman, siswa lookup, kelas_siswa, nilai_terbaru, tugas, parent lookup, kehadiran_anak, nilai_anak, tagihan_anak) has its own `try { … } catch (Throwable $e)`. Failures assign safe empty defaults and log the error; they never throw. `Ryu_service.php:186–640`.

### 2. `getProactiveGreeting()` — quota checked and consumed before AI call
**PASS.** `consumeQuota()` is called at line 725, which is after the cache-hit early return at line 706. A cache hit bypasses quota consumption entirely (correct). On a cache miss, quota is checked before `$this->providerService->chat()`. `Ryu_service.php:720–740`.

### 3. 30-minute cache with UNIQUE KEY on (user_id, member_role)
**PASS.** `ensureGreetingCacheTable()` creates the table with `UNIQUE KEY uq_user_role (user_id, member_role)`. TTL check: `$cacheAge = time() - strtotime($cached->cached_at); if ($cacheAge <= 1800 …)`. `Ryu_service.php:645–665, 700–707`.

### 4. context_hash (sha256, 64 chars) in cache table
**PASS.** Column: `context_hash VARCHAR(64) NOT NULL`. Value: `substr(hash('sha256', json_encode($context)), 0, 64)`. SHA-256 produces exactly 64 hex characters, so `substr(…, 0, 64)` is a no-op but harmless. Test assertion 13 verifies both. `Ryu_service.php:657, 695`.

### 5. API endpoint authenticated via `requireAuth()`
**PASS.** `ryuGreeting()` calls `$this->requireAuth()` as its first statement. The trait implementation at `Api_v1_controller_trait.php:178` enforces Bearer token or Ion Auth session, sending 401 on failure. `Api_v1_ai.php:345`.

### 6. Frontend sanitizes AI response via DOMPurify
**PASS.** `RyuWidget.tsx:5` imports `sanitizeHtml` from `../../lib/sanitize` (DOMPurify wrapper). Line 244–245 applies `sanitizeHtml(msg.text)` to `dangerouslySetInnerHTML`. Test assertion 22 covers this. `RyuWidget.tsx:5, 244–245`.

### 7. Route registered in routes.php
**PASS.** `$route['api/v1/ai/ryu/greeting'] = 'Api_v1_ai/ryuGreeting';` at `routes.php:1111`. The route uses a bare string rather than `['GET']`, which matches the dominant project convention (900 bare routes vs 6 method-constrained ones). `ryuGreeting()` does not perform state mutation, so accepting all HTTP methods is consistent with existing read-only endpoints in this codebase (e.g., `api/v1/ai/context`, `api/branding`).

### 8. Test suite registered in verify_nos.sh SUITES array
**PASS.** `"tests/test_ryu_proaktif.php"` added to the SUITES array. Total suite count is now 31. `scripts/verify_nos.sh:85`.

### 9. Zero hardcoded domain/school data
**PASS.** School name uses `defined('NOS_TENANT_NAME') ? NOS_TENANT_NAME : 'Sekolah'`. No literal domain names or school codes appear in new code. `Api_v1_ai.php:351`.

### 10. DB-per-tenant isolation
**PASS.** All `buildSchoolContext()` and `ensureGreetingCacheTable()` queries use `$this->ci->db` (the tenant connection resolved by `Saas_bootstrap.php`). `getTenantId()` and quota operations use `$this->master` (nos_saas_master). No cross-DB query syntax (`rdm_db.*`, literal DB names) in new code.

---

## Additional Observations (non-blocking)

- **SQL interpolation of `$idGuru` and `$today`:** Both variables are server-controlled. `$idGuru` is always `(int)` cast from a DB query result (`Ryu_service.php:194`); `$today` is from `date('Y-m-d')` (`Ryu_service.php:174`). Neither originates from user input, so there is no injection path.
- **Context hash and cache TTL interaction:** When context data changes within the 30-minute window (e.g., a teacher's class ends), the hash mismatch correctly bypasses the stale cache and re-calls AI. This is a reasonable design choice; the task spec says "cache result per user/role for 30 minutes" and the hash check is an extra freshness guard.
- **Typing indicator appears only before first message:** `greetingLoading` state drives the dot animation. Once greeting arrives (or fails to), `greetingLoading` is set false and the normal empty-state message appears on fall-through. The fallback correctly defaults to `FALLBACK_GREETING`. `RyuWidget.tsx:47–70, 201–218`.
- **EXECUTION_STATE.md minor discrepancy:** The entry says "22 PHP suites" but the actual count is 31. This is a documentation inaccuracy in the state log entry, not in the code.
- **Test count discrepancy:** Test file contains 24 `$check()` calls (assertions 1–5b, 5b, 6–22). The EXECUTION_STATE log entry says 22, the commit message says 24. The commit message is accurate; the state doc is off by 2. No impact on test validity.

---

## Conclusion

All ten required constraints are satisfied. The implementation is consistent with the project's DB-per-tenant architecture, authentication pattern, and test evidence standards. No correctness, security, or data failures are introduced by this change.
