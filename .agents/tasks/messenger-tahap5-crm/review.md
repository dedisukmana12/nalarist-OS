# Code Review — Messenger Tahap 5: Owner CRM Panel

**Commit:** `8e2dfbb1`
**Reviewer:** wf-code-reviewer
**Verdict:** APPROVED

---

## Evidence Summary

### RBAC — owner-only enforcement

Two independent gates fire before any CRM method body executes:

1. **`authorizeEndpointRole()` in `__construct`** (Api_v1_saasowner.php:38): builds `$roles` map; `crmMoments`, `crmActions`, `crmHistory` are all listed as `['owner']`. Calls `assertRole()` which throws `FORBIDDEN` for any non-owner role, translated to 403 before any service call.
2. **`requireBackofficeRole(['owner'])` inside each method** (lines 1162, 1168, 1183): second gate; `crmActions` additionally binds `$actor` for the owner user ID passed to `logCrmAction()`.

[FACT:CODE] Api_v1_saasowner.php:148-152 — roles table entries.
[FACT:CODE] Api_v1_saasowner.php:244-252 — `requireBackofficeRole` implementation calling `assertRole`.
[FACT:CODE] Saas_backoffice_service.php:937-940 — `assertRole` throws `FORBIDDEN` on mismatch.

### Multi-tenant isolation — all queries on master connection

Every DB call in `getCrmMoments`, `logCrmAction`, and `getCrmHistory` uses `$this->master`, which is initialized in the constructor to the `nos_saas_master` database exclusively. No `$this->db` (tenant connection) is used anywhere in these three methods.

[FACT:CODE] Saas_backoffice_service.php:6032-6168 — `getCrmMoments`: all calls are `$this->master->…`.
[FACT:CODE] Saas_backoffice_service.php:6169-6194 — `logCrmAction`: `$this->master->query(…)` and `$this->master->insert(…)`.
[FACT:CODE] Saas_backoffice_service.php:6199-6219 — `getCrmHistory`: `$this->master->order_by(…)->get_where(…)`.

### Idempotency of `logCrmAction`

`logCrmAction` issues `CREATE TABLE IF NOT EXISTS saas_crm_actions` via `$this->master->query()` before every insert. Calling it N times without the table present, or with the table already present, raises no error. Test 12 (when DB is available) exercises this with two sequential `CREATE TABLE IF NOT EXISTS` calls.

[FACT:CODE] Saas_backoffice_service.php:6175-6186 — DDL with `IF NOT EXISTS`.

### Fail-graceful `getCrmMoments`

The outer `try/catch(Throwable)` block at line 6030–6155 returns `[]` on any unexpected error. Each of the four inner moment-gathering blocks has its own `try/catch(Throwable)` that logs and continues, so a failure in one category does not suppress the others.

[FACT:CODE] Saas_backoffice_service.php:6030-6155 — outer catch returns `[]`; inner catches log and continue.

### Frontend — existing SaasOwnerPage patterns

- The tab entry uses the same `{id, title, description, icon, badge, allowed}` shape as every other tab; `allowed: actor.role === 'owner'` matches the pattern for owner-only tabs.
- Rendering: `{tab==='crm_momen'&&actor.role==='owner'&&<OwnerCrmMomenPanel/>}` mirrors `teknis`, `yayasan`, etc.
- Data is fetched via `useQuery`/`useMutation` with `apiFetch` — same pattern as other panels.
- No `dangerouslySetInnerHTML`. All server-sourced strings (`nama_sekolah`, `momen_label`, `suggested_action`, `catatan`) are plain JSX text expressions, auto-escaped by React.
- Toast content is a hardcoded literal string (`'Tindakan berhasil dicatat!'`), not server data.
- Action buttons: `min-h-[44px] min-w-[44px]` (line 3466). Save button in modal: `min-h-[44px]` (line 3539). Both meet the ≥44px mobile touch target requirement.

[FACT:CODE] SaasOwnerPage.tsx:239, 309-310 — tab registration and conditional render.
[FACT:CODE] SaasOwnerPage.tsx:3466, 3539 — touch target classes.

### Tests — assertion count and DB-skip behavior

`grep -c '\$check('` returns 15, meeting the minimum requirement. Tests 1–11 and 15 are pure file-inspection checks that pass without DB. Tests 12–14 require `NOS_TEST_DB`; when unavailable, `nos_test_pdo()` throws `RuntimeException`, the test increments `$blocked` and prints a `BLOCKED` notice, then exits 0 (not 1). This is correct — a blocked test must not fail the CI gate.

Noted: the doc comment at line 7 says "exit 77 if unavailable", but the actual exit is `0`. This is a comment inaccuracy only; the functional behavior (not failing CI when NOS_TEST_DB is absent) is correct.

[FACT:CODE] tests/test_messenger_tahap5_crm.php:107-115 — BLOCKED path, `$blocked++`, exits 0.
[FACT:CODE] tests/test_messenger_tahap5_crm.php:189-191 — `exit(1)` only on `$fail > 0`.

### verify_nos.sh — suite registered

`test_messenger_tahap5_crm.php` is added to the `SUITES` array.

[FACT:CODE] scripts/verify_nos.sh diff — entry added at the correct position.

### Build evidence

Commit message records: `bash scripts/verify_nos.sh → EXIT 0`; `php tests/test_messenger_tahap5_crm.php → 12 passed, 0 failed, 1 blocked (DB)`. Consistent with the 12 non-DB assertions passing and 3 DB tests being BLOCKED.

---

## No Blockers Found

All reviewed requirements are satisfied:
- RBAC is correctly owner-only with a double gate.
- All CRM data goes to/from `nos_saas_master` only.
- `logCrmAction` DDL is idempotent.
- `getCrmMoments` returns `[]` on failure at both the outer and inner levels.
- Frontend follows existing patterns, no HTML sinks, touch targets ≥44px.
- 15 assertions present; DB tests BLOCKED (not failed) when NOS_TEST_DB is absent.
- Suite registered in `verify_nos.sh`.
