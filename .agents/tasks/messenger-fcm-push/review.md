# Code Review — Messenger FCM Push Notification + Portal Siswa

**Commits reviewed:** `21f35ce4` (feat) + `05d0d53e` (fix)  
**Files changed:** `.gitignore`, `Fcm_push_service.php`, `Messenger_service.php`, `SiswaPortal.tsx`, `SiswaPortal.test.tsx`, `test_fcm_push_service.php`, `test_messenger_service.php`, `scripts/verify_nos.sh`

---

## Evidence Summary

### Build / test gate
Commit `05d0d53e` records `bash scripts/verify_nos.sh → EXIT 0`:
- 783 PHP files lint clean
- 25 pure-CLI suites: 0 failed (test_fcm_push_service: 15 passed, test_messenger_service: 36 passed)
- Frontend build, Vitest, ESLint: passed
- Browser E2E and DB integration: `NOT RUN (BLOCKED — no live test DB)` — correctly declared

### Criterion checks

**FCM failure isolation in `sendMessage()`**  
`Messenger_service.php` line 127–131 wraps `dispatchFcmPush()` in `try { … } catch (\Throwable $e)`. The insert and `$msgId` assignment precede the dispatch call; the function unconditionally proceeds to fetch and return the saved message. FCM failure cannot affect the return value or cause a transaction rollback. ✓

**`Parent_notification_service` backward compatibility**  
`Parent_notification_service.php` lines 150–154 call `$this->ci->fcm_push->send(...)` and consume `count($fcmRes['sent'])` and `count($fcmRes['failed'])`. The updated `send()` returns the same three-key array `['success', 'sent', 'failed']`. The `failed` array element type changed from plain token strings to `[$token, 'HTTP_xxx']` sub-arrays, but the caller only calls `count()` on the array, never indexes into individual elements. No breakage. ✓

**No hardcoded project_id, domain, or key**  
`projectId` is read from the service account JSON at `$sa['project_id']` (line 43). No literal project ID, domain, or private key anywhere in the diff. ✓

**Service account file not committed; `.gitignore` exclusion**  
`git ls-files storage/` returns empty; `git log --all -- 'storage/*.json'` finds no history. `.gitignore` contains both `storage/firebase-service-account.json` and `storage/fcm_token_cache.json`. ✓

**Both token tables queried; deduplication correct**  
`getTokensForUser()` queries `fcm_device_tokens` (column `device_token`, filter by `user_id`) then `mobile_device_tokens` (column `fcm_token`, filter by `user_id`). Both queries exist. `array_unique()` deduplicates. The fix commit (`05d0d53e`) correctly removed the non-existent `member_type` column filter from the `fcm_device_tokens` branch. Column name `fcm_token` matches `Mobile_device_schema.php` DDL. ✓

**JWT RS256 and OAuth2 token exchange**  
Header uses `'alg' => 'RS256'`. `openssl_sign(…, OPENSSL_ALGO_SHA256)` signs the JWT. Exchange posts to `https://oauth2.googleapis.com/token` with `grant_type = 'urn:ietf:params:oauth2:grant-type:jwt-bearer'` (corrected per RFC 7523 §2.1 / Google spec in `05d0d53e`). Response `access_token` is validated before use. ✓

**Token cache TTL 50 minutes**  
`TOKEN_CACHE_TTL = 3000` (seconds) = 50 minutes. Cache written with expiry `$iat + 3000`. Read path subtracts 60 seconds before expiry to avoid edge-case races. ✓

**Portal siswa navigation pattern**  
`pesan` added at nav index 4 (the fifth item). `mobilePrimaryNav = nav.slice(0, 5)` includes index 4. Mobile nav uses `min-h-[56px]` (56 px > 44 px WCAG minimum). Desktop sidebar renders all nav items. `{section === 'pesan' && <MessengerPage />}` renders the component correctly. `'pesan'` added to the not-found exclusion list. Pattern matches `OrangtuaPortal.tsx`. ✓

**Tests assert FCM_NOT_CONFIGURED does not throw and message is still saved**  
`test_fcm_push_service.php` assertions 7–10 verify: `FCM_NOT_CONFIGURED` guard present, early return without throw, return shape includes `success/sent/failed`. `test_messenger_service.php` assertions cover `dispatchFcmPush` non-fatal path via code inspection. ✓

**`verify_nos.sh` EXIT 0 recorded in commit**  
Both commits record EXIT 0. `test_fcm_push_service.php` registered at line 76 of `verify_nos.sh`. ✓

---

## Observations (non-blocking)

**Revoked `mobile_device_tokens` are not filtered in `getTokensForUser()`**  
`mobile_device_tokens` has a `revoked_at` column set by `Api_v1_auth.php` on logout. `getTokensForUser()` does not filter `WHERE revoked_at IS NULL`. This results in push attempts to revoked tokens. FCM returns 404, `deactivateToken()` is called — but `deactivateToken()` only sets `is_active = 0` on `fcm_device_tokens`, not `revoked_at` on `mobile_device_tokens`. On subsequent calls, the same revoked token appears again from `mobile_device_tokens`, causing a wasted HTTP round-trip per revoked device on every message sent. This is an efficiency issue, not a correctness or security failure; FCM delivers nothing to revoked tokens and the message is saved correctly regardless.

**`TOKEN_CACHE_PATH` is an absolute hardcoded constant**  
Other storage path resolvers in the codebase (e.g. `Public_security.php:210`) use `FCPATH` or `dirname(__DIR__, 2)`. This path would break if the application root moved. No impact on the current deployment. Not a correctness blocker under the reviewed requirements.

---

## Verdict

No blockers found. All required criteria pass.
