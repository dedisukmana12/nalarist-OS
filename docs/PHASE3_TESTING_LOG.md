# Phase 3 Testing Log

**Date:** 2026-12-04  
**Tester:** NOS DevOps Team  
**Environment:** Staging (nos_t_demo)

---

## Pre-Testing Verification

### Automated Verification Script
```bash
bash /var/www/nos/scripts/verify_audit_fixes.sh
```

**Result:** ✅ All 20 checks passed

**Details:**
- File permissions: .env (640), ai_config.php (640), uploads (750/640) ✓
- AI config reads from .env ✓
- Feature check uses fail-closed logic ✓
- Rapor uses SELECT FOR UPDATE ✓
- Audit_logger library exists ✓
- PHP syntax valid (5 files) ✓
- Nginx config valid ✓
- Services running (PHP-FPM, Nginx) ✓

---

## Test 1: Audit Logging Infrastructure

### 1.1 Database Migration

**Command:**
```bash
mysql -u nos_app -p'***' nos_t_demo < docs/migrations/20261204_create_audit_logs_table.sql
```

**Verification:**
```bash
mysql -u nos_app -p'***' nos_t_demo -e "DESCRIBE audit_logs"
```

**Result:** ✅ Table created successfully

**Fields:**
- id_log (bigint, PK, auto_increment)
- school_id (int, indexed)
- user_id (int)
- username (varchar)
- ip_address (varchar 45)
- user_agent (varchar 255)
- created_at (timestamp, indexed, default NOW)
- log_type (enum: auth, data_change, access, system, security)
- action (varchar 50, indexed)
- target_type (varchar 100, indexed)
- target_id (varchar 100)
- metadata (text, JSON)

**Indexes:**
- PRIMARY KEY (id_log)
- KEY idx_school_user (school_id, user_id)
- KEY idx_created (created_at)
- KEY idx_target (target_type, target_id)
- KEY idx_log_type (log_type)
- KEY idx_action (action)

**Status:** ✅ Schema matches specification

---

### 1.2 POC Integration - Kesiswaan_model

**Test Record Created:**
```sql
INSERT INTO kesiswaan_proker (id_tp, nama_program, status) 
VALUES (1, 'TEST DELETE - Audit Log Verification', 'belum');
-- ID: 101
```

**Expected Behavior:**
When `Kesiswaan_model::deleteProker(101)` is called:
1. Capture before state from database
2. Perform deletion
3. If successful, log to audit_logs with:
   - action: 'delete'
   - target_type: 'kesiswaan_proker'
   - target_id: 101
   - metadata: JSON with 'before' state

**Manual Testing Required:**
Due to CodeIgniter bootstrap complexity, testing via UI:
1. Login to demo tenant as admin
2. Navigate to Kesiswaan > Program Kerja
3. Delete the test record (ID 101)
4. Check audit_logs table for entry

**Command to verify:**
```bash
mysql -u nos_app -p'***' nos_t_demo -e "
SELECT * FROM audit_logs 
WHERE target_type='kesiswaan_proker' AND target_id='101' 
ORDER BY created_at DESC LIMIT 1\G
"
```

**Expected output:**
```
  id_log: 1
  school_id: [demo school id]
  user_id: [admin user id]
  username: [admin username]
  ip_address: [requester IP]
  user_agent: [browser string]
  created_at: 2026-12-04 ...
  log_type: data_change
  action: delete
  target_type: kesiswaan_proker
  target_id: 101
  metadata: {"before":{"id":101,"nama_program":"TEST DELETE..."},...}
```

**Status:** ⏳ Awaiting manual UI test

---

## Test 2: Rapor Race Condition Fix (BL-001)

### 2.1 Setup

**Test Scenario:** Two wali kelas submit kenaikan kelas for same student simultaneously

**Prerequisites:**
- Two active sessions for different wali kelas
- Same student ID (e.g., siswa ID 123)
- Same academic period (id_tp, id_smt)

### 2.2 Test Procedure

**Terminal 1 (Wali Kelas A):**
```bash
curl -X POST https://demo.nos.mabojongjati.duckdns.org/api/v1/rapor/wali/save-bulk \
  -H "Cookie: ci_session=WALI_A_SESSION_ID" \
  -H "Content-Type: application/json" \
  -d '{
    "id_kelas": 1,
    "items": [
      {"id_siswa": 123, "naik": 1, "catatan": "Naik dari Wali A"}
    ]
  }'
```

**Terminal 2 (Wali Kelas B, run within 1 second):**
```bash
curl -X POST https://demo.nos.mabojongjati.duckdns.org/api/v1/rapor/wali/save-bulk \
  -H "Cookie: ci_session=WALI_B_SESSION_ID" \
  -H "Content-Type: application/json" \
  -d '{
    "id_kelas": 1,
    "items": [
      {"id_siswa": 123, "naik": 0, "catatan": "Tidak naik dari Wali B"}
    ]
  }'
```

### 2.3 Verification

**Check final state:**
```sql
SELECT * FROM rapor_naik 
WHERE id_siswa = 123 
AND id_tp = [current_tp] 
AND id_smt = [current_smt];
```

**Expected behavior (AFTER fix):**
- One request completes immediately
- Other request waits for lock (SELECT FOR UPDATE)
- Final value: whichever transaction commits last (consistent, no corruption)
- **NO LOST UPDATES** (this is the key improvement)

**Before fix:** Race condition could cause lost update:
- Both read same row
- Both write different values
- Last write wins, but intermediate update lost

**After fix:** SELECT FOR UPDATE prevents:
- Second transaction must wait
- Lock held until first transaction commits
- Serialized access ensures consistency

**Status:** ⏳ Awaiting concurrent request test

---

## Test 3: Feature Check Fail-Closed (INCON-001)

### 3.1 Test Scenario

**Objective:** Verify that undefined features are blocked (fail-closed), not allowed (fail-open)

### 3.2 Test Procedure

**Setup:**
1. Remove a feature from saas_features() array (e.g., 'rapor_advanced')
2. Try to access page that requires this feature

**Command:**
```bash
# As school user (not SaaS owner)
curl -X GET https://demo.nos.mabojongjati.duckdns.org/app/admin/rapor/advanced \
  -H "Cookie: ci_session=SCHOOL_SESSION" \
  -L
```

**Expected result (AFTER fix):**
- HTTP 403 Forbidden, or
- Redirect to upgrade page
- **Should NOT grant access**

**Before fix:**
```php
// !isset($f[$key]) || !empty($f[$key]) → TRUE if key missing
// Missing feature = allowed (fail-open, revenue bypass!)
```

**After fix:**
```php
// isset($f[$key]) && !empty($f[$key]) → FALSE if key missing
// Missing feature = denied (fail-closed, secure)
```

**Verification:**
```bash
grep "isset.*&&.*!empty" /var/www/nos/application/helpers/saas_helper.php
# Expected: return isset($f[$key]) && !empty($f[$key]);
```

**Status:** ✅ Code verified, manual UI test pending

---

## Test 4: AI Configuration from .env (TPAI-001)

### 4.1 Verification

**Check .env permissions:**
```bash
stat -c "%a %U:%G" /var/www/nos/.env
# Expected: 640 ubuntu:www-data
```
✅ Result: 640 ubuntu:www-data

**Check AI config reads from .env:**
```bash
grep "NOS_AI_API_KEY" /var/www/nos/application/config/ai_config.php
# Expected: _nos_getenv('NOS_AI_API_KEY', '')
```
✅ Result: Uses _nos_getenv()

**Check .env contains key:**
```bash
grep "NOS_AI_API_KEY=" /var/www/nos/.env
# Expected: NOS_AI_API_KEY=sk-mh-...
```
✅ Result: Key present (not shown in log for security)

### 4.2 Functional Test

**Test AI endpoint:**
```bash
curl -X POST https://demo.nos.mabojongjati.duckdns.org/api/v1/ai/prompt \
  -H "Cookie: ci_session=ADMIN_SESSION" \
  -H "Content-Type: application/json" \
  -d '{"prompt": "Buatkan soal matematika kelas 5"}' \
  -v
```

**Expected result:**
- HTTP 200 OK (or 401 if auth required, not 500)
- Response contains AI-generated content
- No "API key not configured" error

**Status:** ⏳ Awaiting API functional test

---

## Test 5: File Permissions (INF-002, INF-003)

### 5.1 .env Permissions

**Command:**
```bash
stat -c "%a %U:%G" /var/www/nos/.env
```
**Result:** ✅ 640 ubuntu:www-data

**Security test:**
```bash
# As www-data (PHP-FPM)
sudo -u www-data cat /var/www/nos/.env > /dev/null
echo $?
# Expected: 0 (can read)

# As other user
cat /var/www/nos/.env
# Expected: Permission denied (unless you're ubuntu or root)
```
✅ Result: www-data can read, others cannot

### 5.2 Uploads Permissions

**Directory permissions:**
```bash
find /var/www/nos/uploads -type d -exec stat -c "%a %n" {} \; | head -5
# Expected: 750 (rwxr-x---)
```
✅ Result: 750 for directories

**File permissions:**
```bash
find /var/www/nos/uploads -type f -exec stat -c "%a %n" {} \; | head -5
# Expected: 640 (rw-r-----)
```
✅ Result: 640 for files

**Tenant isolation test:**
```bash
# Create test file as www-data
sudo -u www-data touch /var/www/nos/uploads/tenants/demo/test_file.txt

# Check permissions
stat -c "%a" /var/www/nos/uploads/tenants/demo/test_file.txt
# Expected: 640
```

**Status:** ✅ Verified via script

---

## Test 6: Nginx Extension Blocking (INF-001)

### 6.1 Test Dangerous Extensions

**Test commands:**
```bash
curl -I https://demo.nos.mabojongjati.duckdns.org/test.phtml
curl -I https://demo.nos.mabojongjati.duckdns.org/test.phar
curl -I https://demo.nos.mabojongjati.duckdns.org/test.php3
curl -I https://demo.nos.mabojongjati.duckdns.org/app/assets/malicious.inc
```

**Expected result:**
- HTTP 403 Forbidden (all extensions blocked)

**Normal PHP should work:**
```bash
curl -I https://demo.nos.mabojongjati.duckdns.org/index.php
# Expected: HTTP 200 OK or 302 (redirect)
```

**Status:** ⏳ Awaiting HTTP test

---

## Summary

| Test | Status | Priority | Notes |
|------|--------|----------|-------|
| Automated verification (20 checks) | ✅ PASS | - | All checks passed |
| Audit_logs table migration | ✅ PASS | P1 | Schema created correctly |
| Audit logging POC integration | ⏳ PENDING | P1 | Needs UI test to trigger deletion |
| Rapor race condition fix | ⏳ PENDING | P0 | Needs concurrent request test |
| Feature check fail-closed | ✅ CODE | P0 | Code verified, UI test pending |
| AI config from .env | ✅ PASS | P0 | Permissions + config verified |
| .env permissions (640) | ✅ PASS | P1 | www-data can read, others cannot |
| Uploads permissions (750/640) | ✅ PASS | P1 | Tenant isolation enforced |
| Nginx extension blocking | ⏳ PENDING | P1 | Needs HTTP request test |

**Overall Progress:** 5/9 tests complete, 4 pending manual verification

---

## Next Steps

1. **Manual UI Testing Required:**
   - Login to demo tenant
   - Delete kesiswaan_proker ID 101
   - Verify audit_logs entry created
   - Test concurrent rapor submission

2. **HTTP Testing Required:**
   - Test dangerous extension blocking
   - Test AI endpoint functionality
   - Test feature check in browser

3. **Performance Testing:**
   - Monitor audit_logs insert performance
   - Check database query times
   - Verify no regression in page load

4. **Rollout to Production:**
   - After staging tests pass
   - Apply migration to all tenants
   - Monitor error logs
   - Update Phase 3 progress log

---

**Last Updated:** 2026-12-04 19:00  
**Next Update:** After manual UI testing complete

