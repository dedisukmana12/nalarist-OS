# Audit Logging Integration Guide

**Created:** 2026-12-04 (Phase 3 — GAP-009)  
**Library:** `application/libraries/Audit_logger.php`  
**Purpose:** Track sensitive operations for compliance (UU PDP, internal audit)

---

## Overview

Audit logging tracks:
- **Student/Teacher management** (create, update, delete)
- **Grade modifications** (nilai rapor, CBT scores)
- **Financial transactions** (void, refund, correction)
- **Permission changes** (role assignments, feature grants)

---

## Usage Examples

### 1. Student Deletion

**File:** `application/controllers/Api_v1_master.php`

**Current code (line ~820-830):**
```php
public function deleteSiswa()
{
    $this->writePermission();
    $in = $this->getJsonInput(); 
    $id = (int)($in['id_siswa'] ?? 0);
    $row = $id > 0 ? $this->db->get_where('master_siswa', ['id_siswa' => $id])->row() : null;
    
    if (!$row) $this->sendError(404, 'NOT_FOUND', 'Siswa tidak ditemukan.');
    
    // ... validation checks ...
    
    $this->db->trans_begin();
    $this->db->where('id_siswa', $id)->delete('kelas_siswa'); 
    $this->db->where('id_siswa', $id)->delete('master_siswa');
    
    if ($this->db->trans_status() === FALSE) { 
        $this->db->trans_rollback(); 
        $this->sendError(500, 'DELETE_FAILED', 'Siswa gagal dihapus.'); 
    }
    
    $this->db->trans_commit(); 
    $this->removeOldPhoto($row->foto ?? '', 'siswa');
    $this->sendSuccess(['id_siswa' => $id], 'Siswa berhasil dihapus.');
}
```

**With audit logging:**
```php
public function deleteSiswa()
{
    $this->writePermission();
    $in = $this->getJsonInput(); 
    $id = (int)($in['id_siswa'] ?? 0);
    $row = $id > 0 ? $this->db->get_where('master_siswa', ['id_siswa' => $id])->row() : null;
    
    if (!$row) $this->sendError(404, 'NOT_FOUND', 'Siswa tidak ditemukan.');
    
    // ... validation checks ...
    
    $this->db->trans_begin();
    $this->db->where('id_siswa', $id)->delete('kelas_siswa'); 
    $this->db->where('id_siswa', $id)->delete('master_siswa');
    
    if ($this->db->trans_status() === FALSE) { 
        $this->db->trans_rollback(); 
        $this->sendError(500, 'DELETE_FAILED', 'Siswa gagal dihapus.'); 
    }
    
    // NEW: Audit log BEFORE commit
    $this->load->library('Audit_logger');
    $this->audit_logger->log('delete', 'student', $id, [
        'nama' => $row->nama,
        'nis' => $row->nis,
        'nisn' => $row->nisn,
        'reason' => $in['reason'] ?? 'Not specified'
    ]);
    
    $this->db->trans_commit(); 
    $this->removeOldPhoto($row->foto ?? '', 'siswa');
    $this->sendSuccess(['id_siswa' => $id], 'Siswa berhasil dihapus.');
}
```

---

### 2. Grade Modification

**File:** `application/libraries/Rapor_wali_service.php`

```php
public function saveWaliBulk($user, array $input): array
{
    // ... existing validation ...
    
    $saved = $this->transactional(function () use ($user, $items, $classId, $period) {
        // Load audit logger
        $this->ci->load->library('Audit_logger');
        
        $count = 0;
        foreach ($items as $item) {
            $sid = (int)$item['id_siswa'];
            
            // Get existing value for audit trail
            $existing = $this->ci->db->get_where('rapor_naik', [
                'id_tp' => $period['id_tp'],
                'id_smt' => $period['id_smt'],
                'id_siswa' => $sid
            ])->row();
            
            $old_naik = $existing ? (int)$existing->naik : null;
            $new_naik = !empty($item['naik']) ? 1 : 0;
            
            // ... save logic (SELECT FOR UPDATE, etc) ...
            
            // Audit log if value changed
            if ($old_naik !== $new_naik) {
                $this->ci->audit_logger->logChange(
                    'promote_decision', 
                    'student', 
                    $sid, 
                    ['naik' => $old_naik], 
                    ['naik' => $new_naik]
                );
            }
            
            $count++;
        }
        return $count;
    });
    
    return ['saved' => $saved];
}
```

---

### 3. Financial Transaction Void

**File:** `application/services/Keuangan_siswa_service.php`

```php
public function voidTransaction($transaction_id, $reason, $user_id)
{
    $this->db->trans_begin();
    
    try {
        // Lock transaction
        $trx = $this->db->query(
            'SELECT * FROM keuangan_transaksi WHERE id_transaksi=? FOR UPDATE',
            [$transaction_id]
        )->row();
        
        if (!$trx) {
            throw new Exception('Transaction not found');
        }
        
        if ($trx->status === 'void') {
            throw new Exception('Already voided');
        }
        
        // Reverse jurnal entries
        $this->reverseJournalEntries($transaction_id);
        
        // Mark as void
        $this->db->where('id_transaksi', $transaction_id)
                 ->update('keuangan_transaksi', [
                     'status' => 'void',
                     'void_reason' => $reason,
                     'voided_by' => $user_id,
                     'voided_at' => date('Y-m-d H:i:s')
                 ]);
        
        // NEW: Audit log
        $this->load->library('Audit_logger');
        $this->audit_logger->log('void', 'financial_transaction', $transaction_id, [
            'amount' => $trx->amount,
            'reason' => $reason,
            'original_date' => $trx->created_at
        ]);
        
        $this->db->trans_commit();
        
        return ['success' => true];
        
    } catch (Exception $e) {
        $this->db->trans_rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}
```

---

### 4. Permission Changes

**File:** `application/controllers/Api_v1_users.php`

```php
public function assignRole()
{
    $user_id = $this->input->post('user_id');
    $old_role = $this->ion_auth->get_users_groups($user_id)->row();
    $new_role = $this->input->post('role');
    
    // Update role
    $this->ion_auth->remove_from_group('', $user_id);
    $this->ion_auth->add_to_group($new_role, $user_id);
    
    // Audit log
    $this->load->library('Audit_logger');
    $this->audit_logger->logChange(
        'role_change', 
        'user', 
        $user_id, 
        ['role' => $old_role->name ?? null], 
        ['role' => $new_role]
    );
    
    $this->sendSuccess([], 'Role updated');
}
```

---

## Querying Audit Logs

### From Controller (Admin UI)

```php
// application/controllers/Api_v1_audit.php
public function getLogs()
{
    $this->requireAdmin();
    $this->load->library('Audit_logger');
    
    $filters = [
        'action' => $this->input->get('action'),
        'target_type' => $this->input->get('target_type'),
        'date_from' => $this->input->get('date_from'),
        'date_to' => $this->input->get('date_to'),
    ];
    
    // Remove empty filters
    $filters = array_filter($filters);
    
    $page = max(1, (int)$this->input->get('page'));
    $per_page = 50;
    $offset = ($page - 1) * $per_page;
    
    $logs = $this->audit_logger->query($filters, $per_page, $offset);
    
    $this->sendSuccess([
        'logs' => $logs,
        'page' => $page,
        'per_page' => $per_page
    ]);
}

public function getTrail()
{
    $this->requireAuth();
    $this->load->library('Audit_logger');
    
    $target_type = $this->input->get('target_type'); // e.g., 'student'
    $target_id = $this->input->get('target_id');     // e.g., 123
    
    if (!$target_type || !$target_id) {
        $this->sendError(400, 'INVALID_INPUT', 'target_type and target_id required');
    }
    
    $trail = $this->audit_logger->getTrail($target_type, $target_id);
    
    $this->sendSuccess(['trail' => $trail]);
}
```

### From CLI (Maintenance Script)

```php
// scripts/cleanup_old_audit_logs.php
<?php
defined('BASEPATH') OR define('BASEPATH', TRUE);
define('FCPATH', __DIR__ . '/../');

require_once FCPATH . 'index.php';

$CI =& get_instance();
$CI->load->library('Audit_logger');

// Keep logs for 365 days (1 year)
$deleted = $CI->audit_logger->cleanup(365);

echo "Deleted {$deleted} old audit logs.\n";
```

---

## Frontend Integration (React)

### Audit Trail Component

```tsx
// frontend/src/features/audit/AuditTrailPanel.tsx
import { useQuery } from '@tanstack/react-query';
import { apiFetch } from '@/lib/api';

interface AuditLog {
  id: number;
  user_id: number;
  action: string;
  target_type: string;
  target_id: string;
  metadata: Record<string, any> | null;
  ip_address: string;
  created_at: string;
}

export function AuditTrailPanel({ targetType, targetId }: { targetType: string; targetId: string }) {
  const { data, isLoading } = useQuery({
    queryKey: ['audit-trail', targetType, targetId],
    queryFn: () => apiFetch<{ trail: AuditLog[] }>(
      `/api/v1/audit/trail?target_type=${targetType}&target_id=${targetId}`
    )
  });

  if (isLoading) return <div>Loading audit trail...</div>;

  const logs = data?.trail || [];

  if (logs.length === 0) {
    return <div className="text-gray-500">No audit logs found</div>;
  }

  return (
    <div className="space-y-2">
      <h3 className="font-semibold">Audit Trail</h3>
      {logs.map((log) => (
        <div key={log.id} className="border-l-2 border-blue-500 pl-4 py-2">
          <div className="text-sm font-medium">{log.action}</div>
          <div className="text-xs text-gray-600">
            {new Date(log.created_at).toLocaleString('id-ID')}
          </div>
          {log.metadata && (
            <pre className="text-xs bg-gray-100 p-2 mt-1 rounded">
              {JSON.stringify(log.metadata, null, 2)}
            </pre>
          )}
        </div>
      ))}
    </div>
  );
}
```

---

## Compliance Benefits

### UU PDP No. 27/2022 Compliance
- **Hak Subjek Data:** User can request "who accessed my data?"
- **Data Breach Response:** Audit trail shows what data was accessed/modified
- **DPO Requirements:** Audit logs support data protection officer investigations

### Internal Audit
- **Financial reconciliation:** Track all void/refund operations
- **Grade disputes:** Prove who changed nilai and when
- **User accountability:** Identify unauthorized actions

### Forensics
- **Security incidents:** IP address + user agent tracking
- **Data corruption:** Find when/how data was modified
- **Compliance investigations:** Full trail of sensitive operations

---

## Performance Considerations

### Table Size Estimation
- 1000 operations/day × 365 days = 365K rows/year
- Average row size: ~500 bytes
- Annual storage: ~180 MB/year
- 5-year retention: ~900 MB (manageable)

### Indexing Strategy
```sql
-- Primary access patterns:
KEY idx_user_action (user_id, action)       -- "Show all deletes by user X"
KEY idx_target (target_type, target_id)     -- "Show audit trail for student 123"
KEY idx_school_created (school_id, created_at) -- "Show today's logs for this school"
KEY idx_created_at (created_at)             -- Cleanup old logs
```

### Cleanup Policy
```bash
# Cron job (monthly)
0 2 1 * * cd /var/www/nos && php scripts/cleanup_old_audit_logs.php
```

---

## Migration Plan

### Phase 1: Infrastructure (Done ✅)
- Create `Audit_logger` library
- Auto-create table on first use
- Document integration patterns

### Phase 2: High-Priority Operations (Phase 3-4)
1. Student deletion (high impact)
2. Teacher deletion
3. Grade modifications (rapor, CBT)
4. Financial voids
5. Permission changes

### Phase 3: Gradual Rollout (Phase 4-5)
- Add logging to remaining critical operations
- Monitor table growth
- Tune cleanup policy

---

## Testing

### Unit Test

```php
// tests/unit/Audit_logger_test.php
public function test_log_action()
{
    $this->load->library('Audit_logger');
    
    // Mock session
    $_SESSION['user_id'] = 1;
    $_SESSION['school_id'] = 100;
    
    $result = $this->audit_logger->log('delete', 'student', 123, [
        'nama' => 'Test Student',
        'reason' => 'Test deletion'
    ]);
    
    $this->assertTrue($result);
    
    // Verify log was created
    $logs = $this->audit_logger->getTrail('student', 123);
    $this->assertCount(1, $logs);
    $this->assertEquals('delete', $logs[0]->action);
}
```

### Integration Test

```bash
# Manual test via curl
curl -X POST https://nos.local/api/v1/master/siswa/delete \
  -H "Cookie: session_id=ADMIN_SESSION" \
  -d '{"id_siswa": 999, "reason": "Test audit logging"}'

# Check audit log
curl https://nos.local/api/v1/audit/trail?target_type=student&target_id=999 \
  -H "Cookie: session_id=ADMIN_SESSION"

# Expected: Audit log entry with delete action
```

---

## Troubleshooting

### "Table 'audit_logs' doesn't exist"
- Table is auto-created on first use
- If permission error: Run `CREATE TABLE` manually

### "Audit log failed but operation succeeded"
- By design: audit failure doesn't rollback transaction
- Check error logs: `tail -f application/logs/log-YYYY-MM-DD.php`
- Fix: Ensure database user has INSERT permission

### "Query too slow"
- Add index: `CREATE INDEX idx_X ON audit_logs(column)`
- Review query patterns in slow query log
- Consider partitioning table by year

---

## References

- GAP-009: No audit log for sensitive operations
- UU PDP No. 27/2022: Data protection requirements
- Internal Audit Policy: (to be defined)

**Last Updated:** 2026-12-04  
**Status:** Infrastructure complete, integration in progress
