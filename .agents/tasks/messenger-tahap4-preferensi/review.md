# Code Review: Messenger Tahap 4 — Preferensi Individual, Piket, dan Mode Darurat

**Commits reviewed:** `5196b9a1` (initial implementation) + `e29afaa6` (fix for prior review findings)  
**Reviewer:** wf-code-reviewer  
**Date:** 2026-12-14 (pass 1) / 2026-12-14 (pass 2 — fix verification)  
**Verdict:** APPROVED

---

## Evidence Summary

### Build / Test Evidence (from fix commit message `e29afaa6`)

- PHP lint: 786 files clean
- verify_nos.sh: EXIT 0, 28 pure-CLI suites passed — `test_messenger_tahap4_preferensi`: **44/44 assertions PASS** (up from 40)
- Frontend build + ESLint (0 errors) + Vitest: PASS
- Browser E2E / DB integration: NOT RUN — BLOCKED (no isolated NOS_TEST_DB)

---

## Checklist Results (Final State at HEAD `e29afaa6`)

| Item | Result |
|------|--------|
| Migrasi idempoten (IF NOT EXISTS / cek kolom) | ✅ `Messenger_schema::applyMessengerPreferencesWithPdo()` uses `CREATE TABLE IF NOT EXISTS` + early-return via `tableExists()` |
| DB-per-tenant: semua query ke `$this->db` | ✅ All new methods in `Messenger_service` use `$this->db` assigned from `$this->ci->db` |
| Enkripsi body pesan tetap `Pdp_crypto enc:v2:` | ✅ No regression — `sendMessage()` still encrypts via `Pdp_crypto::encrypt()` |
| `shouldNotifyNow()` logic benar untuk semua kasus | ✅ All 5 paths correct: disabled+non-emergency → false; emergency+bypass=1 → true; window logic with overnight support |
| `getPiketGuruForNow()` fail gracefully | ✅ Wrapped in try/catch, returns `null` on any failure, table-existence check via `information_schema` |
| FCM emergency: payload memiliki `priority=high` dan `apns-priority=10` | ✅ **FIXED** — `Fcm_push_service::send()` now accepts `bool $highPriority=false` (5th param); injects `message.android.priority='high'` and `message.apns.headers.apns-priority='10'` when true; both `send()` call sites in `dispatchFcmPush()` pass `$isEmergency` (lines 973, 987) |
| RBAC divalidasi di server | ✅ `requireAuth()` + `enforceTenantWritePolicy()` on both preference endpoints; `userId` derived from authenticated session |
| Tidak ada 53 controller legacy yang diedit | ✅ No legacy controller files in diff |
| Zero hardcoded jam default di kode PHP | ✅ **FIXED** — `getDefaultJamMulai()` / `getDefaultJamSelesai()` helpers read from `NOS_MESSENGER_DEFAULT_JAM_MULAI` / `NOS_MESSENGER_DEFAULT_JAM_SELESAI` env vars with `\d{2}:\d{2}` format validation, falling back to `'06:00:00'`/`'21:00:00'` only when env is unset or malformed |
| Frontend: validasi Zod/inline, target sentuh ≥ 44px, label DARURAT jelas | ✅ Inline regex validation on time fields; all controls have `min-h-[44px]`; `DARURAT` badge present |
| Test suite: min 20 assertions, diregistrasi di verify_nos.sh | ✅ 44 assertions; registered in `scripts/verify_nos.sh` SUITES array (line 79) |
| verify_nos.sh EXIT 0 | ✅ Reported in fix commit message |

---

## Prior Findings — Resolution Status

### Finding 1 (HIGH): FCM emergency priority was dead code — RESOLVED

**Commit `e29afaa6` changes:**
- `Fcm_push_service::send()` signature extended to `send(array $deviceIds, string $title, string $body, array $data = [], bool $highPriority = false)` (line 226).
- When `$highPriority` is `true`, the method injects `$payload['message']['android'] = ['priority' => 'high']` and `$payload['message']['apns'] = ['headers' => ['apns-priority' => '10']]` into the FCM HTTP v1 payload (lines 280–283).
- Both call sites in `dispatchFcmPush()` now pass `$isEmergency` as the 5th argument (lines 973 and 987).
- Tests 41 and 42 verify the call site passes `$isEmergency` and that `Fcm_push_service` has the `$highPriority` parameter with `'priority' => 'high'` injection.

**Residual observation (non-blocking):** The `$fcmOptions` local array (lines 940–943) is still built but never used — `$isEmergency` is passed directly instead. This is dead code, causes no incorrect behavior, and is not a blocker. It can be removed in a future cleanup pass.

### Finding 2 (MEDIUM): Hardcoded default notification hours — RESOLVED

**Commit `e29afaa6` changes:**
- `getUserPreferences()` defaults now use `$this->getDefaultJamMulai()` / `$this->getDefaultJamSelesai()` (lines 645–646).
- `savePreferences()` fallback also uses the helpers (lines 691–692).
- Helpers read from env, validate format with `preg_match('/^\d{2}:\d{2}(:\d{2})?$/')`, and fall back to constants only when env is absent or invalid (lines 833–852).
- Tests 43 and 44 verify the helper indirection and env-variable reading.

---

## Non-blocking Observations

- **Dead `$fcmOptions` variable:** Lines 940–943 build an array that is never passed anywhere. The comment accurately describes the intent but the variable itself is now vestigial. Remove in a future cleanup.
- **Overnight-window behavior when `notif_enabled=0` with emergency and `emergency_bypass=0`:** If a user sets `notif_enabled=0` and `emergency_bypass=0`, but an emergency arrives during their configured jam window, `shouldNotifyNow()` returns `true`. This may be intentional per spec (emergency "must arrive, must ring"), but creates a scenario where `notif_enabled=0` does not fully silence emergency messages when in-window. Design ambiguity, not a bug given spec text. No action required unless the Founder clarifies intent.
- **Piket redirect always uses `'guru'` memberType** (`$fcm->getTokensForUser($piketUserId, 'guru')`): correct since piket is always a guru, but tokens registered under a different role for the same `user_id` won't be found. Acceptable for current scope.
