# Code Review: STEP-03 / NOS-P2-08 — Session Hardening & Audit_logger Coverage

**Reviewer:** Kiro wf-code-reviewer  
**Commit:** `9a0e1e4`  
**Date:** 2026-12-09  
**Verdict:** CHANGES_REQUESTED

---

## Evidence Summary

### Files Changed
- `application/config/config.php` — `sess_regenerate_destroy` TRUE, `sess_samesite`/`cookie_samesite` = `Lax`, `cookie_httponly` = TRUE
- `application/libraries/Auth_service.php` — `auditEvent()` helper, login/login_failed/password_reset events
- `application/libraries/Rapor_service.php` — Audit_logger loaded, `rapor.lock`/`rapor.unlock` events
- `application/controllers/Api_v1_users.php` — Audit_logger in constructor, `iam.user_created`/`iam.user_updated` events
- `tests/test_step03_session_audit_hardening.php` — 22 pure-CLI assertions
- `scripts/verify_nos.sh` — 12th suite added

### Verification Evidence
Commit message records: `bash scripts/verify_nos.sh → EXIT 0 (12 suites, 275+ assertions, Vite build PASS)`

---

## Requirements Check

| Requirement | Status | Notes |
|---|---|---|
| `sess_regenerate_destroy = TRUE` | ✅ PASS | `config.php` line confirmed |
| Cookie `SameSite=Lax` | ✅ PASS | Both `sess_samesite` and `cookie_samesite` set |
| `cookie_httponly = TRUE` | ✅ PASS | Present in config |
| Audit: auth.login | ✅ PASS | `Auth_service:237` |
| **Audit: auth.logout** | ❌ MISSING | See blocker below |
| Audit: auth.login_failed | ✅ PASS | `Auth_service:253` |
| Audit: auth.password_reset | ✅ PASS | `Auth_service:744` |
| Audit: IAM role/permission changes | ✅ PASS | `iam.user_created`, `iam.user_updated` with `groups` in meta |
| Audit: rapor lock/unlock | ✅ PASS | `Rapor_service:398-405` |
| No passwords/tokens/secrets in audit logs | ✅ PASS | All `auditEvent()` calls verified |
| No edits to 53 legacy obfuscated controllers | ✅ PASS | No `goto` in any changed file |
| No `WHERE school_id = ?` on standard tenant tables | ✅ PASS | None found in diff |
| No hardcoded prices or domains | ✅ PASS | None found |
| CLI tests added | ✅ PASS | 22 assertions |
| `verify_nos.sh` gate updated | ✅ PASS | 12th suite registered |

---

## Blocker

### B-01: `auth.logout` event not implemented

**Requirement (verbatim):** "Audit_logger ou mecanismo de auditoria existente deve registrar eventos Auth (login, **logout**, failed login, password reset)"

**Triggering paths (all reachable):**

1. `application/controllers/Auth.php::logout()` (line 137–144): calls `$this->ion_auth->logout()` with no audit call.
2. `application/controllers/Api_v1.php::enforceImpersonationExpiry()` (line 34–35): calls `$this->ion_auth->logout()` + `sess_destroy()` with no audit call.
3. `application/controllers/Appspa.php` (line 20–21): calls `$this->ion_auth->logout()` + `sess_destroy()` with no audit call.
4. `application/controllers/Api_v1_public.php` (line 157): calls `$this->ion_auth->logout()`.

**Guard check:** No existing audit mechanism covers any of these paths. `Auth_service::auditEvent()` is not called at any logout site. The test file (`test_step03_session_audit_hardening.php`) contains no assertion for `auth.logout`, confirming the event is not tested.

**User-visible consequence:** Logout events are not recorded in `audit_logs`, leaving the compliance audit trail incomplete against the stated task requirement.

**Required correction:** Add `auth.logout` audit event emission at the primary user-facing logout path. The minimum correct fix is in `Auth.php::logout()` — load `Audit_logger` and emit `auth.logout` with the user ID before `ion_auth->logout()` destroys the session. `Auth_service` should also expose a `logoutAudit(int $userId)` helper so the other logout callsites (`Api_v1`, `Appspa`) can emit the event consistently. Add a corresponding CLI test assertion.

---

## Non-Blocking Observations (informational only, not blockers)

- **`revokeUserSessionsOnPasswordChange()` on admin reset has no audit event.** `Api_v1_users::resetPassword()` calls `revokeUserSessionsOnPasswordChange($id, 'admin_reset')` but emits no `iam.password_reset` or `auth.password_reset` event. The requirement covers "password reset" under Auth events; the user-facing self-service flow in `Auth_service::verifyAndResetPassword` is covered, but admin-initiated resets are not. This is a gap but is not an explicitly itemised requirement in the task spec, so not raised as a blocker here.

- **`Audit_logger` stores `audit_logs` on the tenant DB.** The `school_id` column is populated from session data or `NOS_TENANT_ID`, not from client input — correct per multi-tenant invariants. The auth.login_failed event passes `$targetUsername` (a string, not a user ID) as `$target_id`; the column is `VARCHAR(60)` and the value is an attacker-supplied username. This is bounded to 60 chars via `substr($action, 0, 50)` on the action field; `target_id` has no truncation guard in `Audit_logger::log()` but the column is `VARCHAR(60)` which MySQL will silently truncate. No plaintext password is stored. Not a correctness blocker for this change.
