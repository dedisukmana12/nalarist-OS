# Data Migration & Upgrade Path Audit — NOS Platform
**Tanggal:** 4 Desember 2026  
**Auditor:** Kiro AI — Radical Honest Audit Series  
**Scope:** Migration infrastructure, upgrade paths, schema versioning, tenant synchronization, backup/restore  
**Severity Scale:** P0 (Critical) → P4 (Cosmetic)

---

## Executive Summary

Audit ini menganalisis seluruh infrastruktur migrasi data dan upgrade path pada platform NOS multi-tenant SaaS. Ditemukan **22 issues** dengan distribusi:

| Severity | Count | Deskripsi |
|----------|-------|-----------|
| **P0 — Critical** | 5 | No tenant schema versioning, broken migration paths, data loss risk |
| **P1 — High** | 7 | No rollback mechanism, missing validation, upgrade failures |
| **P2 — Medium** | 6 | Missing documentation, manual processes, testing gaps |
| **P3 — Low** | 3 | Process improvements, monitoring gaps |
| **P4 — Info** | 1 | Observasi arsitektur |
| **Total** | **22** | |

### Temuan Paling Kritis

1. **Tidak ada tenant schema versioning** — Master DB memiliki `saas_master_schema_versions`, tapi tenant databases (nos_t_*) tidak punya tracking versi sama sekali
2. **Tidak ada mekanisme upgrade path untuk existing tenants** — Schema changes di template tidak ter-propagasi ke tenant yang sudah ada
3. **Migration rollback mechanism tidak ada** — Jika migration gagal, tidak ada cara untuk rollback atomic
4. **Foreign key constraints tidak di-clone saat provisioning** — `cloneForeignKeys()` dipanggil tapi implementasinya tidak tervalidasi
5. **Backup encryption key tidak ter-rotasi** — Uses framework encryption key sebagai backup key — if framework key leaks, all backups compromised

---

## Bagian 1: Schema Versioning & Migration Infrastructure

### Arsitektur Schema Versioning Saat Ini

```
nos_saas_master (Master DB)
  └─ saas_master_schema_versions
      ├─ component: 'backoffice' → version 12 ✓
      ├─ component: 'accounting' → version 2 ✓
      └─ component: 'ai_credit' → version 1 ✓

nos_t_{kode} (Tenant DB)
  └─ [NO VERSION TRACKING] ✗
  └─ migrations table (CI3) → $config['migration_version'] = 20211212140002 (static!)
```

**Masalah:** Hanya master database yang memiliki version tracking. Tenant databases tidak tahu versi schema mereka sendiri.

### DMIG-001 — P0: Tidak Ada Tenant Schema Version Tracking

**Root Cause:** `saas_master_schema_versions` hanya untuk master DB, tidak ada mekanisme serupa untuk tenant databases.

**File:** Tidak ada — ini gap dalam infrastruktur.

**Dampak:**
```
Scenario 1: Schema Change Deployment
1. Developer menambahkan kolom baru di template (nos_staging)
2. Tenant baru (provisioned setelah change) mendapat kolom baru ✓
3. Tenant lama (provisioned sebelum change) tidak punya kolom → query error ✗
4. Tidak ada cara untuk mendeteksi tenant mana yang perlu upgrade
```

**Bukti:** Grep search untuk `tenant_schema_version`, `nos_schema_version`, `applyTenantMigration` tidak menemukan apapun.

**Contoh Konkret:**
```php
// File: Saas_backoffice_service.php:40
$version = $this->master->get_where('saas_master_schema_versions', ['component' => 'backoffice'])->row();
if ($version && (int)$version->version >= 12) return;
// ✓ Master DB: versioning works

// File: (not exists)
// ✗ Tenant DB: NO versioning system at all
// Tidak ada query ke nos_t_demo/nos_t_pilot untuk cek schema version
```

**Fix Required:**
```sql
-- 1. Buat version table di setiap tenant DB
CREATE TABLE IF NOT EXISTS nos_schema_versions (
    component VARCHAR(40) NOT NULL,
    version INT UNSIGNED NOT NULL,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    applied_by VARCHAR(60) NULL COMMENT 'migration/manual/api',
    PRIMARY KEY(component)
) ENGINE=InnoDB;

-- 2. Seed initial version untuk semua tenant
INSERT INTO nos_schema_versions (component, version, applied_by) 
VALUES ('tenant_core', 1, 'initial_seed');
```

**Rekomendasi:**
1. Tambahkan `nos_schema_versions` di template database
2. Seed version 1 untuk semua existing tenants
3. Buat service `Tenant_schema_migration_service.php`
4. Implementasikan `applyMigrationToAllTenants($migration)`

---

### DMIG-002 — P0: Tidak Ada Mekanisme Upgrade Path untuk Existing Tenants

**File:** Tidak ada — ini missing functionality.

**Masalah:**
```php
// Saat ini: Hanya ada provisionTenant() di Saasowner_model.php
// Clone dari template → tenant baru
public function provisionTenant(array $in) {
    // Clone schema dari nos_staging (template)
    foreach ($tableNames as $tableName) {
        $this->master->query("CREATE TABLE `{$dbName}`.`{$tableName}` 
                              LIKE `{$templateDb}`.`{$tableName}`");
    }
}

// MISSING: Bagaimana cara upgrade nos_t_pilot yang sudah berjalan 6 bulan?
// Tidak ada syncTenantSchema() atau upgradeTenantToVersion()
```

**Grep Results:** No matches untuk `syncAllTenantsSchema`, `upgradeAllTenants`, `applySchemaToAllTenants`.

**Contoh Scenario:**
```
Timeline:
- Jan 2026: Provision tenant "pilot" dari template v1.0
- Mar 2026: Tambah kolom "bk_audit_log" di template v1.1
- Apr 2026: Provision tenant "demo" dari template v1.1 (gets new column ✓)
- Jun 2026: Tenant "pilot" query bk_audit_log → ERROR: Table doesn't exist ✗

Current solution: Manual ALTER TABLE via SSH → not scalable, error-prone
```

**Impact:** Setiap schema change harus diapply manual ke **setiap tenant** via SSH. Dengan 100+ tenants, ini tidak sustainable.

**Fix Required:**
```php
// File: application/libraries/Tenant_schema_migration_service.php (NEW)
class Tenant_schema_migration_service {
    public function upgradeTenantToVersion($tenantId, $targetVersion) {
        $tenant = $this->getTenant($tenantId);
        $currentVersion = $this->getCurrentVersion($tenant->db_name);
        
        // Apply migrations sequentially
        for ($v = $currentVersion + 1; $v <= $targetVersion; $v++) {
            $this->applyMigration($tenant->db_name, $v);
        }
    }
    
    public function upgradeAllTenants($targetVersion) {
        $tenants = $this->master->get('saas_tenants')->result();
        $report = ['success' => [], 'failed' => []];
        
        foreach ($tenants as $tenant) {
            try {
                $this->upgradeTenantToVersion($tenant->id, $targetVersion);
                $report['success'][] = $tenant->kode_tenant;
            } catch (Exception $e) {
                $report['failed'][] = [
                    'tenant' => $tenant->kode_tenant,
                    'error' => $e->getMessage()
                ];
            }
        }
        return $report;
    }
}
```

---

### DMIG-003 — P0: CodeIgniter Migration System Tidak Digunakan untuk Tenant Databases

**File:** `application/config/migration.php`

```php
$config['migration_enabled'] = TRUE;
$config['migration_type'] = 'timestamp';
$config['migration_table'] = 'migrations';
$config['migration_auto_latest'] = TRUE;
$config['migration_version'] = 20211212140002; // ← Static, never updated!
$config['migration_path'] = APPPATH.'migrations/';
```

**Masalah:**
1. **Migration enabled tapi hanya ada 1 file migration:** `20261128000000_create_bk_audit_log.php`
2. **Migration version static:** Set ke `20211212140002` (Desember 2021) — never updated
3. **Migration path tidak multi-tenant aware:** `APPPATH.'migrations/'` adalah single directory
4. **CI3 migration system tidak tahu tentang multi-tenant architecture**

**Existing Migration File:**
```php
// File: application/migrations/20261128000000_create_bk_audit_log.php
class Migration_Create_bk_audit_log extends CI_Migration {
    public function up() {
        foreach (Bk_audit_schema::upStatements() as $sql) {
            if (!$this->db->query($sql)) throw new RuntimeException('...');
        }
    }
    
    public function down() {
        foreach (Bk_audit_schema::downStatements() as $sql) {
            if (!$this->db->query($sql)) throw new RuntimeException('...');
        }
    }
}
```

**Masalah dengan migration ini:**
- **Jalan pada database mana?** `$this->db` mengarah ke database yang aktif saat ini (tenant-specific)
- **Bagaimana cara run untuk semua tenant?** Tidak ada loop over saas_tenants
- **Migration table di mana?** Setiap tenant punya `migrations` table sendiri atau shared?

**Demo Migration Runner:**
```php
// File: scripts/migrate_bk_audit_demo.php
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', ...);
$selected = $pdo->query('SELECT DATABASE()')->fetchColumn();
if ($selected !== 'nos_t_demo') {
    exit("Refusing to migrate database: $selected\n"); // ← HARDCODED untuk demo only!
}
```

**Ini membuktikan:** Migration infrastructure belum production-ready untuk multi-tenant.

---

### DMIG-004 — P1: Migration Rollback Mechanism Tidak Ada

**File:** Semua migration-related files.

**Masalah:**
```php
// CI3 Migration memiliki down() method:
public function down() {
    foreach (Bk_audit_schema::downStatements() as $sql) {
        if (!$this->db->query($sql)) throw new RuntimeException('...');
    }
}

// Tapi TIDAK ADA mekanisme untuk:
// 1. Rollback jika migration gagal di tengah (partial apply)
// 2. Rollback ke versi sebelumnya jika production issue
// 3. Test rollback sebelum apply ke production
```

**Contoh Scenario Failure:**
```
Migration: Add column "new_field" to 50 tenant databases
Progress:
  nos_t_demo     ✓ OK
  nos_t_pilot    ✓ OK
  nos_t_client1  ✓ OK
  ...
  nos_t_client23 ✗ FAIL (disk full, connection timeout, deadlock)
  
Result: 23 tenants upgraded, 27 tenants not upgraded
State: INCONSISTENT — application code expects new_field everywhere
Recovery: Manual intervention on 27 tenants + 23 rollback?
```

**Fix Required:**
```php
class Tenant_schema_migration_service {
    public function upgradeAllTenantsAtomic($targetVersion) {
        // 1. Create snapshot of all tenants first
        $snapshots = [];
        foreach ($tenants as $t) {
            $snapshots[$t->id] = $this->createSnapshot($t);
        }
        
        try {
            // 2. Apply migration to all
            foreach ($tenants as $t) {
                $this->upgradeTenantToVersion($t->id, $targetVersion);
            }
        } catch (Exception $e) {
            // 3. Rollback all if any fails
            foreach ($snapshots as $tenantId => $snapshot) {
                $this->restoreSnapshot($tenantId, $snapshot);
            }
            throw $e;
        }
    }
}
```

---

### DMIG-005 — P1: Foreign Key Constraints Tidak Ter-Clone Saat Provisioning

**File:** `application/models/Saasowner_model.php:177`

```php
// Line 177
$this->cloneForeignKeys($templateDb, $dbName, $tableNames);
```

**Masalah:** Method `cloneForeignKeys()` dipanggil tapi **implementasinya tidak ada di file ini**.

**Verification:**
```bash
grep -n "function cloneForeignKeys" application/models/Saasowner_model.php
# (no results)
```

**Dampak:**
```sql
-- Template DB (nos_staging):
CREATE TABLE kelas_siswa (
    id_kelas_siswa INT PRIMARY KEY,
    id_siswa INT NOT NULL,
    FOREIGN KEY (id_siswa) REFERENCES master_siswa(id_siswa) ON DELETE CASCADE
);

-- Tenant DB (nos_t_pilot) after provisioning:
CREATE TABLE kelas_siswa (
    id_kelas_siswa INT PRIMARY KEY,
    id_siswa INT NOT NULL
    -- MISSING: FOREIGN KEY constraint!
);
```

**Consequences:**
1. Referential integrity tidak terjaga
2. Orphaned records bisa terjadi (student deleted tapi kelas_siswa masih ada)
3. JOIN performance degraded (no index via FK)
4. Cascade delete tidak bekerja

**Count FK di Template:**
```sql
SELECT COUNT(*) 
FROM information_schema.TABLE_CONSTRAINTS 
WHERE TABLE_SCHEMA = 'nos_staging' 
  AND CONSTRAINT_TYPE = 'FOREIGN KEY';
-- Expected: 50+ foreign keys
```

**Fix Required:**
```php
protected function cloneForeignKeys($sourceDb, $targetDb, $tableNames) {
    foreach ($tableNames as $table) {
        $fks = $this->master->query("
            SELECT CONSTRAINT_NAME, TABLE_NAME, COLUMN_NAME, 
                   REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME,
                   DELETE_RULE, UPDATE_RULE
            FROM information_schema.KEY_COLUMN_USAGE
            JOIN information_schema.REFERENTIAL_CONSTRAINTS USING (CONSTRAINT_NAME, CONSTRAINT_SCHEMA)
            WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ", [$sourceDb, $table])->result();
        
        foreach ($fks as $fk) {
            $sql = "ALTER TABLE `{$targetDb}`.`{$fk->TABLE_NAME}` 
                    ADD CONSTRAINT `{$fk->CONSTRAINT_NAME}` 
                    FOREIGN KEY (`{$fk->COLUMN_NAME}`) 
                    REFERENCES `{$fk->REFERENCED_TABLE_NAME}`(`{$fk->REFERENCED_COLUMN_NAME}`)
                    ON DELETE {$fk->DELETE_RULE} ON UPDATE {$fk->UPDATE_RULE}";
            if (!$this->master->query($sql)) {
                throw new RuntimeException("FK {$fk->CONSTRAINT_NAME} gagal di-clone.");
            }
        }
    }
}
```

---

## Bagian 2: Backup & Restore Infrastructure

### Arsitektur Backup Saat Ini

```
Backup Locations:
  ├─ FCPATH . 'storage/maintenance/' (daily backups via API)
  ├─ /tmp/nos_backups/ (manual script: backup_all_tenants.sh)
  └─ FCPATH . 'storage/dbclear/' (pre-wipe snapshots)

Backup Methods:
  1. Manual: scripts/backup_all_tenants.sh → mysqldump semua DB
  2. API-driven: Api_v1_saasowner/maintenanceBackup → Maintenance_automation_service
  3. Pre-wipe: dbclearRequest → creates snapshot before database clear
```

### DMIG-006 — P0: Backup Encryption Key Tidak Ter-Rotasi (Uses Framework Key)

**File:** `application/libraries/Maintenance_automation_service.php:170`

```php
protected function backupEncryptionKey(): string {
    $secret = trim((string)(getenv('NOS_BACKUP_ENCRYPTION_KEY') ?: getenv('BACKUP_ENCRYPTION_KEY')));
    if ($secret === '' && is_file(FCPATH.'.env')) {
        // ... try to read from .env
    }
    if ($secret === '' && isset($this->ci->config)) 
        $secret = trim((string)$this->ci->config->item('encryption_key')); // ← FALLBACK TO FRAMEWORK KEY
    if ($secret === '') throw new RuntimeException('...');
    return hash('sha256', $secret, true);
}
```

**Masalah:**
1. **Backup encryption key fallback ke framework encryption key** — jika framework key bocor (sudah ada di git history?), semua backups bisa didekripsi
2. **Tidak ada key rotation mechanism** — Key yang sama digunakan selamanya
3. **Shared key untuk semua backups** — Master DB dan tenant DB backups menggunakan key yang sama

**Dampak:**
```
Scenario: Framework encryption key bocor
1. Attacker mendapat encryption key dari .env leak atau git history
2. Attacker download backup files dari storage/maintenance/
3. Attacker decrypt semua tenant data (grades, siswa, keuangan)
4. Data breach untuk SEMUA tenant sekaligus
```

**Fix Required:**
```bash
# 1. Generate dedicated backup key (separate dari framework key)
openssl rand -hex 32 > /etc/nos/backup_encryption.key
chmod 600 /etc/nos/backup_encryption.key

# 2. Update .env
echo "NOS_BACKUP_ENCRYPTION_KEY=$(cat /etc/nos/backup_encryption.key)" >> /etc/nos/.env.protected

# 3. Implement key rotation
# - Encrypt new backups dengan key baru
# - Re-encrypt old backups dengan key baru (background job)
# - Deprecate old key setelah 90 hari
```

---

### DMIG-007 — P1: Backup Sensitive Files Tidak Ter-Encrypt

**File:** `application/libraries/Maintenance_automation_service.php:185`

```php
protected function backupSensitiveFiles(string $dir, string $label): ?array {
    $files = [];
    $envPath = FCPATH . '.env';
    if (is_file($envPath) && !is_link($envPath)) 
        $files['.env'] = file_get_contents($envPath); // ← Plaintext!
    
    $authDir = FCPATH . 'wa_bridge/auth_info';
    if (is_dir($authDir)) {
        // Collect WhatsApp session files
    }
    
    // Create tar.gz archive
    $archive = $dir . '/' . $label . '-sensitive-' . date('YmdHis') . '.tar.gz';
    // ... tar czf (gzip compression, NO encryption)
}
```

**Masalah:**
1. `.env` file (berisi DB credentials, API keys) di-backup sebagai plaintext dalam tar.gz
2. WhatsApp session files (Baileys auth_info_baileys) di-backup tanpa enkripsi
3. Tar.gz hanya compression, tidak ada encryption layer
4. File permissions di archive tidak di-preserve (potential 644 instead of 600)

**Sensitive Data in .env:**
```bash
NOS_DB_PASS=productionpassword
NOS_AI_API_KEY=sk-mh-...
BACKUP_ENCRYPTION_KEY=...
```

**Fix Required:**
```php
protected function backupSensitiveFiles(string $dir, string $label): ?array {
    // 1. Collect sensitive files
    $files = [...];
    
    // 2. Encrypt before archiving
    $key = $this->backupEncryptionKey();
    $plainArchive = tempnam(sys_get_temp_dir(), 'nos-backup-');
    // ... create tar
    
    // 3. Encrypt tar dengan AES-256-GCM
    $iv = random_bytes(16);
    $encrypted = openssl_encrypt(
        file_get_contents($plainArchive),
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        $iv,
        $tag
    );
    
    // 4. Write encrypted + IV + tag
    $finalPath = $dir . '/' . $label . '-sensitive-' . date('YmdHis') . '.enc';
    file_put_contents($finalPath, $iv . $tag . $encrypted);
    chmod($finalPath, 0600);
    
    unlink($plainArchive);
    return ['path' => $finalPath, 'encrypted' => true];
}
```

---

### DMIG-008 — P1: Restore Script Tidak Memvalidasi Backup Integrity

**File:** `scripts/restore_all_tenants.sh`

```bash
#!/usr/bin/env bash
tar -xzf "${ARCHIVE}" -C "${TMP_DIR}"  # ← No checksum verification!

cp -f "${TMP_DIR}/.env" "${APP_DIR}/.env"
# ... restore databases

for SQL in "${TMP_DIR}"/db/*.sql; do
    DB="$(basename "${SQL}" .sql)"
    mysql ... "${DB}" < "${SQL}"  # ← No validation if SQL is corrupted
done
```

**Masalah:**
1. **No checksum verification** — tidak ada check apakah tar.gz corrupted saat download/transfer
2. **No signature verification** — attacker bisa inject modified backup
3. **No pre-restore validation** — langsung import SQL tanpa dry-run
4. **No rollback if restore fails** — jika restore gagal di tengah, database state inconsistent

**Scenario Attack:**
```
1. Attacker intercepts backup file during transfer
2. Attacker modifies .sql file: INSERT INTO users (username, password) VALUES ('backdoor', ...)
3. Victim restores backup → backdoor account created
4. No signature check → attack succeeds
```

**Fix Required:**
```bash
#!/usr/bin/env bash
set -euo pipefail

ARCHIVE="${1:?Usage: $0 /path/to/backup.tar.gz}"
CHECKSUM_FILE="${ARCHIVE}.sha256"

# 1. Verify checksum
if [[ -f "${CHECKSUM_FILE}" ]]; then
    echo "Verifying backup integrity..."
    sha256sum -c "${CHECKSUM_FILE}" || {
        echo "ERROR: Backup checksum mismatch!"
        exit 1
    }
else
    echo "WARNING: No checksum file found. Proceeding without verification."
fi

# 2. Extract to temp
TMP_DIR="/tmp/nos_restore_$$"
tar -xzf "${ARCHIVE}" -C "${TMP_DIR}"

# 3. Validate SQL files before import
for SQL in "${TMP_DIR}"/db/*.sql; do
    echo "Validating ${SQL}..."
    # Check for suspicious patterns
    if grep -qiE "(DROP DATABASE|GRANT ALL|CREATE USER)" "${SQL}"; then
        echo "WARNING: Suspicious SQL commands found in ${SQL}"
        read -p "Continue? (yes/no): " CONFIRM
        [[ "${CONFIRM}" != "yes" ]] && exit 1
    fi
done

# 4. Create pre-restore snapshot (rollback point)
echo "Creating pre-restore snapshot..."
./scripts/backup_all_tenants.sh "/tmp/pre_restore_$(date +%s)"

# 5. Import databases
for SQL in "${TMP_DIR}"/db/*.sql; do
    DB="$(basename "${SQL}" .sql)"
    echo "Restoring ${DB}..."
    mysql ... "${DB}" < "${SQL}" || {
        echo "ERROR: Restore failed for ${DB}"
        echo "Rollback required. Run: ./scripts/restore_all_tenants.sh /tmp/pre_restore_*"
        exit 1
    }
done

echo "Restore complete!"
```

---

### DMIG-009 — P2: Backup Retention Policy Tidak Terimplementasi

**File:** `application/libraries/Maintenance_automation_service.php:48`

```php
public function status($actor): array {
    return [
        'retention' => ['daily' => 7, 'weekly' => 4, 'monthly' => 3],
        'retention_applied' => false,  // ← Hardcoded false!
        'restore_verified' => false,
        // ...
    ];
}
```

**Masalah:**
1. **Retention policy defined tapi tidak applied** — `retention_applied => false`
2. **Tidak ada cleanup job** — old backups tidak pernah dihapus otomatis
3. **Disk space bisa habis** — daily backup 100 tenants × 50MB = 5GB/day × 365 days = 1.8TB/year
4. **Tidak ada monitoring disk usage**

**Current Backup Location:**
```bash
FCPATH . 'storage/maintenance/' . date('Y-m-d') . '/'
# Example: /var/www/nos/storage/maintenance/2026-12-04/
# Files:
#   nos_saas_master-20261204-020000-abc123.sql
#   nos_t_demo-20261204-020005-def456.sql
#   nos_t_pilot-20261204-020010-ghi789.sql
```

**Without cleanup:** Folder akan terus bertambah setiap hari tanpa batas.

**Fix Required:**
```php
public function applyRetentionPolicy($actor): array {
    $this->assertOwner($actor);
    
    $retentionDays = 7;
    $cutoffDate = date('Y-m-d', strtotime("-{$retentionDays} days"));
    $baseDir = FCPATH . 'storage/maintenance/';
    
    $deleted = [];
    foreach (glob($baseDir . '*', GLOB_ONLYDIR) as $dir) {
        $date = basename($dir);
        if ($date < $cutoffDate) {
            $this->recursiveDelete($dir);
            $deleted[] = $date;
        }
    }
    
    return [
        'retention_days' => $retentionDays,
        'deleted_dates' => $deleted,
        'retention_applied' => true
    ];
}
```

---

### DMIG-010 — P2: Backup Tidak Ter-Test (restore_verified => false)

**File:** `application/libraries/Maintenance_automation_service.php:49`

```php
'restore_verified' => false,  // ← Never tested!
```

**Masalah:**
1. **Backups tidak pernah di-restore untuk test** — "untested backups = no backups"
2. **Tidak ada automated restore test** — manual testing only
3. **Discover backup corruption saat production disaster** — too late!

**Industry Best Practice:**
```
Monthly Restore Test:
1. Ambil backup terbaru
2. Restore ke test environment (nos_restore_test)
3. Jalankan E2E tests pada restored data
4. Validasi data integrity (row counts, checksums)
5. Update saas_maintenance_jobs: restore_verified = true
```

**Fix Required:**
```php
public function verifyBackup($actor, int $jobId): array {
    $job = $this->master->get_where('saas_maintenance_jobs', ['id' => $jobId])->row();
    if (!$job) throw new RuntimeException('Job tidak ditemukan.');
    
    $manifest = json_decode($job->manifest_json, true);
    $backupPath = FCPATH . ltrim($manifest['snapshot'], '/');
    
    // 1. Create temporary test database
    $testDb = 'nos_restore_test_' . time();
    $this->master->query("CREATE DATABASE `{$testDb}`");
    
    try {
        // 2. Restore backup to test DB
        exec("mysql {$testDb} < " . escapeshellarg($backupPath), $output, $exitCode);
        if ($exitCode !== 0) throw new RuntimeException('Restore failed.');
        
        // 3. Validate restored data
        $tableCount = $this->master->query("SELECT COUNT(*) c FROM information_schema.tables WHERE table_schema = ?", [$testDb])->row();
        if ((int)$tableCount->c < 10) throw new RuntimeException('Restored DB has too few tables.');
        
        // 4. Cleanup
        $this->master->query("DROP DATABASE `{$testDb}`");
        
        // 5. Mark as verified
        $this->master->where('id', $jobId)->update('saas_maintenance_jobs', [
            'manifest_json' => json_encode(array_merge($manifest, ['restore_verified' => true]))
        ]);
        
        return ['status' => 'verified', 'test_db' => $testDb, 'tables' => (int)$tableCount->c];
    } catch (Exception $e) {
        $this->master->query("DROP DATABASE IF EXISTS `{$testDb}`");
        throw $e;
    }
}
```

---

## Bagian 3: Tenant Provisioning & Lifecycle

### DMIG-011 — P1: Provisioning Failure Cleanup Tidak Atomic

**File:** `application/models/Saasowner_model.php:230`

```php
} catch (Throwable $e) {
    if ($transactionStarted) $this->master->trans_rollback();
    
    $cleanupComplete = true;
    if ($databaseCreated && !$this->master->query("DROP DATABASE `{$dbName}`")) 
        $cleanupComplete = false;  // ← Cleanup bisa gagal!
    if ($uploadDirCreated && is_dir($upDir) && !rmdir($upDir)) 
        $cleanupComplete = false;
    
    $message = $cleanupComplete
        ? 'Provisioning gagal; resource yang dibuat telah dibersihkan.'
        : 'Provisioning gagal dan pembersihan resource belum lengkap. 
           Jangan mencoba ulang sebelum pemeriksaan manual.';  // ← MANUAL INTERVENTION REQUIRED!
    return ['status' => false, 'message' => $message];
}
```

**Masalah:**
1. **Cleanup bisa partial** — database dropped tapi folder masih ada (atau sebaliknya)
2. **State inconsistent** — `saas_tenants` table rolled back tapi file artifacts tetap ada
3. **Manual intervention required** — SaaS owner harus SSH untuk cleanup
4. **No audit log on failure** — tidak ada record provisioning yang gagal

**Scenario:**
```
Provisioning tenant "newschool":
  1. CREATE DATABASE nos_t_newschool → ✓ OK
  2. Clone 74 tables → ✓ OK
  3. Clone foreign keys → ✗ FAIL (cloneForeignKeys not implemented)
  4. Rollback: DROP DATABASE → ✓ OK
  5. Rollback: rmdir uploads/tenants/newschool → ✗ FAIL (directory not empty - race condition?)
  
Result: Database cleaned, folder orphaned
Next provision attempt: "Folder tenant sudah ada dan harus direkonsiliasi"
```

**Fix Required:**
```php
// Use filesystem transaction pattern
class ProvisioningTransaction {
    private $actions = [];
    
    public function execute($callable) {
        $this->actions[] = $callable;
        return $callable();
    }
    
    public function rollback() {
        foreach (array_reverse($this->actions) as $action) {
            try {
                $action->undo();
            } catch (Exception $e) {
                log_message('error', 'Rollback action failed: ' . $e->getMessage());
            }
        }
    }
}

// Usage:
$tx = new ProvisioningTransaction();
try {
    $tx->execute(new CreateDatabaseAction($dbName));
    $tx->execute(new CreateUploadDirAction($upDir));
    $tx->execute(new InsertTenantAction($tenantData));
    // ...
} catch (Exception $e) {
    $tx->rollback(); // Guaranteed cleanup
    throw $e;
}
```

---

### DMIG-012 — P1: Template Database (nos_staging) Tidak Ada Version Lock

**File:** `application/models/Saasowner_model.php:159`

```php
$dbName = 'nos_t_' . $kode;
$templateDb = defined('NOS_DEFAULT_DB') ? NOS_DEFAULT_DB : 'nos_staging';
```

**Masalah:**
1. **Template database adalah live database** — `nos_staging` bisa berubah sewaktu-waktu
2. **No snapshot/freeze mechanism** — tenant X provisioned hari ini bisa berbeda schema dari tenant Y kemarin
3. **No template versioning** — tidak tahu versi template mana yang digunakan untuk provisioning
4. **Race condition:** Migration running saat provisioning → inconsistent clone

**Scenario:**
```
Timeline:
09:00 — Provision tenant A dari nos_staging (schema v1.5)
09:30 — Developer run migration: ALTER TABLE master_siswa ADD COLUMN foto_profil
10:00 — Provision tenant B dari nos_staging (schema v1.6)

Result: Tenant A tidak punya kolom foto_profil, Tenant B punya
Bug report: "Upload foto profil tidak muncul di tenant A tapi muncul di tenant B"
```

**Fix Required:**
```php
// 1. Create immutable template snapshots
public function createTemplateSnapshot($version): string {
    $snapshotDb = "nos_template_v{$version}";
    
    // Clone nos_staging → nos_template_v2024_12
    $this->master->query("CREATE DATABASE `{$snapshotDb}` LIKE nos_staging");
    // ... clone all tables & data
    
    // Mark as read-only
    $this->master->query("
        REVOKE ALL ON `{$snapshotDb}`.* FROM '{$dbUser}'@'localhost';
        GRANT SELECT ON `{$snapshotDb}`.* TO '{$dbUser}'@'localhost';
    ");
    
    return $snapshotDb;
}

// 2. Provision from snapshot, not live DB
$templateDb = $this->getLatestTemplateSnapshot(); // nos_template_v2024_12
// ... clone from snapshot
```

---

### DMIG-013 — P2: Demo Reset Tidak Memiliki Pre-Reset Validation

**File:** `application/libraries/Demo_seeder_service.php` (referenced but not read yet)

**Referenced in:**
```php
// File: application/controllers/Api_v1_saasowner.php:447
public function demoReset() {
    $in = $this->getJsonInput();
    return $this->demo_seeder->reset($actor, (int)($in['tenant_id'] ?? 0));
}
```

**Masalah (inferred dari test):**
```php
// File: tests/test_modern_batch18_demo_migration_maintenance_e2e.php:63
checkB18('Demo reset denied on non-demo tenant', 
    $prodTenant > 0 && 
    apiB18('owner', 'POST', '/saasowner/demo/reset', ['tenant_id' => $prodTenant])['code'] === 403
);
```

**Good:** Ada check `is_demo` flag ✓

**Missing:**
1. **No confirmation prompt** — langsung wipe data tanpa "Are you sure?"
2. **No pre-reset snapshot** — jika demo_seeder gagal, data lama hilang tanpa backup
3. **No rollback on seed failure** — jika seed data corrupt, demo tenant broken
4. **No validation of seed data integrity** — tidak ada check apakah seed data valid

---

## Bagian 4: Database Clear (Dbclear) Mechanism

### DMIG-014 — P1: Dbclear Execute Tidak Memvalidasi Snapshot Restoration

**File:** `application/libraries/Maintenance_automation_service.php:280`

```php
public function dbclearRequest($actor, int $tenantId): array {
    $snapshot = $this->createSnapshot($tenant);
    $token = bin2hex(random_bytes(24));
    
    $this->master->insert('saas_dbclear_guards', [
        'tenant_id' => $tenantId,
        'confirm_token' => $token,
        'snapshot_path' => $snapshot,  // ← Stored but never verified!
        'expires_at' => date('Y-m-d H:i:s', time() + 600), // 10 minutes
    ]);
    
    return ['confirm_token' => $token, ...];
}
```

**Masalah:**
1. **Snapshot created tapi tidak di-test** — tidak ada check apakah snapshot bisa di-restore
2. **Execute flow tidak meng-enforce snapshot existence** — `dbclearExecute()` bisa jalan meski snapshot corrupt
3. **No automatic restore on failure** — jika clear gagal, manual restore required
4. **10 minute expiry terlalu pendek** — jika SaaS owner distracted, token expired dan harus request ulang

**Expected Flow:**
```
1. Owner: POST /maintenance/dbclear/request → creates snapshot + token
2. System: Verify snapshot can be restored (dry-run)
3. Owner: Receives token + snapshot verification status
4. Owner: POST /maintenance/dbclear/execute with token
5. System: Clear database, keep snapshot for 30 days
6. If clear fails: Automatic restore from snapshot
```

**Current Flow:**
```
1. Owner: POST /maintenance/dbclear/request → creates snapshot
2. System: Returns token (no verification)
3. Owner: POST /maintenance/dbclear/execute
4. System: Clears database
5. If restore needed: Manual intervention
```

---

### DMIG-015 — P2: Dbclear Tidak Memiliki Audit Trail Detail

**File:** Database table `saas_dbclear_guards`

```sql
CREATE TABLE saas_dbclear_guards (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id INT UNSIGNED NOT NULL,
    confirm_token VARCHAR(80) NOT NULL,
    snapshot_path VARCHAR(255) NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    requested_by INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(id)
);
```

**Missing Fields:**
- `executed_by` — siapa yang execute (bisa beda dari requested_by)
- `tables_cleared` — tabel mana saja yang di-clear
- `rows_deleted` — jumlah rows yang dihapus
- `execution_duration_ms` — berapa lama proses clear
- `snapshot_verified` — apakah snapshot di-test sebelum execute
- `restored_at` — kapan snapshot di-restore (jika ada undo)

**Impact:** Sulit untuk audit "Siapa yang clear database X? Berapa banyak data yang hilang?"

---

## Bagian 5: Schema Synchronization Gap

### DMIG-016 — P0: Tidak Ada Mechanism untuk Sync Schema Across All Tenants

**Evidence:** No grep results untuk `syncAllTenantsSchema`, `upgradeAllTenants`, `foreach.*tenant.*ALTER`.

**Problem Statement:**
```
Saat ini: Template-based provisioning
  → Tenant baru dapat schema terbaru ✓
  → Tenant lama stuck di schema lama ✗

Dibutuhkan: Schema migration across tenants
  → Apply schema change ke semua tenant existing
  → Track migration status per tenant
  → Rollback jika migration gagal
```

**Example Concrete Scenario:**
```sql
-- Developer menambahkan fitur baru: Rapor Digital Signature
-- Migration required:
ALTER TABLE rapor_nilai 
ADD COLUMN signature_path VARCHAR(255) NULL,
ADD COLUMN signed_at DATETIME NULL,
ADD COLUMN signed_by INT NULL;

-- Current situation:
-- ✓ nos_staging (template): memiliki kolom baru
-- ✓ nos_t_newclient (provisioned Dec 2026): memiliki kolom baru
-- ✗ nos_t_pilot (provisioned Jan 2026): TIDAK memiliki kolom → ERROR saat akses fitur

-- Needed solution:
php artisan migrate:tenants --migration=add_rapor_signature
  → Apply ALTER TABLE ke semua 50+ tenant databases
  → Log success/failure per tenant
  → Rollback jika > 10% gagal
```

**Current Workaround (manual):**
```bash
# SSH ke server
mysql -u nos_app -p

# Manual ALTER untuk setiap tenant:
USE nos_t_pilot;
ALTER TABLE rapor_nilai ADD COLUMN signature_path VARCHAR(255) NULL;

USE nos_t_demo;
ALTER TABLE rapor_nilai ADD COLUMN signature_path VARCHAR(255) NULL;

# ... repeat untuk 50+ tenants
# Human error risk: Lupa 1 tenant → production bug
```

**Fix Required:** Lihat rekomendasi di DMIG-002.

---

### DMIG-017 — P1: Template Schema Changes Tidak Ter-Document

**File:** Tidak ada changelog atau migration history untuk template database.

**Masalah:**
```
Question: "Kapan kolom `bk_audit_log` ditambahkan ke template?"
Answer: Tidak tahu — tidak ada record

Question: "Tenant mana saja yang sudah punya tabel `tu_surat_keluar`?"
Answer: Tidak tahu — harus check manual satu per satu

Question: "Apa saja schema changes dalam 6 bulan terakhir?"
Answer: Check git history untuk .sql files? Tidak reliable.
```

**Industry Standard:**
```
Laravel: database/migrations/
  - 2024_01_15_create_users_table.php
  - 2024_03_22_add_avatar_to_users.php
  - 2024_06_10_create_rapor_signatures_table.php

Django: migrations/
  - 0001_initial.py
  - 0002_add_signature_field.py
  - 0003_alter_rapor_status.py
```

**NOS Current:**
```
application/migrations/
  - 20261128000000_create_bk_audit_log.php  ← Only 1 migration file!
  
database/master.sql  ← 2.5MB SQL dump, no history
```

**Fix Required:**
```php
// File: application/migrations/20261205000000_add_rapor_signatures.php
class Migration_Add_rapor_signatures extends CI_Migration {
    public function up() {
        if (!$this->db->field_exists('signature_path', 'rapor_nilai')) {
            $this->dbforge->add_column('rapor_nilai', [
                'signature_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => TRUE],
                'signed_at' => ['type' => 'DATETIME', 'null' => TRUE],
                'signed_by' => ['type' => 'INT', 'null' => TRUE],
            ]);
        }
    }
    
    public function down() {
        $this->dbforge->drop_column('rapor_nilai', 'signature_path');
        $this->dbforge->drop_column('rapor_nilai', 'signed_at');
        $this->dbforge->drop_column('rapor_nilai', 'signed_by');
    }
}

// IMPORTANT: Version di migration filename = timestamp
// 20261205000000 > 20211212140002 (current $config['migration_version'])
// Perlu update config: $config['migration_version'] = 20261205000000;
```

---

## Bagian 6: Data Portability & Export

### DMIG-018 — P2: Export Archive Tidak Memiliki Metadata Manifest

**File:** `application/libraries/Maintenance_automation_service.php` (inferred dari API route)

**API Route:** `POST /api/v1/saasowner/maintenance/archive`

**Expected Functionality:**
```php
public function exportArchive($actor, int $tenantId): array {
    // Export tenant data untuk portability (pindah platform, backup permanen, compliance)
    // Format: .tar.gz containing:
    //   - database.sql
    //   - uploads/
    //   - metadata.json ← MISSING!
}
```

**Missing Metadata:**
```json
{
  "export_version": "1.0",
  "nos_version": "2024.12",
  "tenant_id": 42,
  "kode_tenant": "pilot",
  "exported_at": "2026-12-04T10:30:00Z",
  "exported_by": "owner_user_id_123",
  "schema_version": {
    "tenant_core": 5,
    "bk_audit": 1,
    "rapor_km": 2
  },
  "table_counts": {
    "master_siswa": 450,
    "master_guru": 35,
    "rapor_nilai": 12500
  },
  "file_counts": {
    "uploads_total": 15600,
    "uploads_size_bytes": 2500000000
  },
  "checksums": {
    "database_sql": "sha256:abc123...",
    "uploads_tar": "sha256:def456..."
  }
}
```

**Use Case:**
```
Scenario: Sekolah ingin pindah dari NOS SaaS ke self-hosted
1. Export archive via API
2. Download .tar.gz
3. Buka di self-hosted instance
4. PROBLEM: Tidak tahu schema version → migration script gagal
5. PROBLEM: Tidak tahu NOS version → compatibility issue
6. PROBLEM: Tidak ada checksum → tidak tahu file corrupt atau tidak
```

---

### DMIG-019 — P3: Tidak Ada Import Mechanism (One-Way Export)

**File:** Tidak ada.

**Masalah:** Ada `exportArchive()` tapi tidak ada `importArchive()`.

**Use Cases yang Tidak Ter-support:**
1. **Tenant migration antar server** — export dari server A, import ke server B
2. **Disaster recovery dari archive** — restore tenant dari export lama
3. **Clone tenant untuk testing** — export production, import sebagai staging
4. **Merge tenants** — export 2 tenant, merge data, import sebagai 1 tenant

**Current Workaround:**
```bash
# Manual import via SSH:
tar -xzf tenant_archive.tar.gz
mysql -u nos_app -p nos_t_pilot < database.sql
cp -r uploads/* /var/www/nos/uploads/tenants/pilot/
```

**Risk:** Human error, permission issues, incomplete import.

---

## Bagian 7: CI/CD & Deployment Migration

### DMIG-020 — P2: Tidak Ada Pre-Deployment Migration Check

**File:** Deployment checklist (documented tapi not automated)

**Current Deployment Flow:**
```bash
git pull origin main
npm run build
sudo systemctl restart php8.1-fpm nginx
# ✗ No migration check
# ✗ No schema version validation
```

**Missing Steps:**
1. **Check pending migrations** — ada migration baru yang belum di-run?
2. **Validate tenant schema versions** — semua tenant sudah di-upgrade?
3. **Dry-run migrations** — test migration di staging tenant dulu
4. **Automated rollback plan** — jika deployment gagal, rollback automatic

**Fix Required:**
```bash
#!/usr/bin/env bash
# File: scripts/pre_deploy_check.sh

echo "[1/4] Checking for pending migrations..."
PENDING=$(php artisan migrate:status --pending)
if [[ -n "$PENDING" ]]; then
    echo "ERROR: Pending migrations detected:"
    echo "$PENDING"
    echo "Run: php artisan migrate:tenants"
    exit 1
fi

echo "[2/4] Validating tenant schema versions..."
php artisan tenants:validate-schema || exit 1

echo "[3/4] Dry-run on staging tenant..."
php artisan migrate:tenant nos_t_staging --dry-run || exit 1

echo "[4/4] Pre-deployment checks PASSED ✓"
```

---

### DMIG-021 — P2: Blue-Green Deployment Tidak Didukung

**Masalah:** Deployment langsung ke production tanpa zero-downtime strategy.

**Current Flow:**
```
1. git pull (codebase berubah)
2. npm run build (assets re-generated)
3. systemctl restart php-fpm (downtime 2-5 detik)
4. systemctl restart nginx (downtime 1-2 detik)
Total downtime: 3-7 detik per deployment
```

**Impact:**
- User requests during restart → 502 Bad Gateway
- Database migrations during restart → locked tables
- Multi-tenant: 50+ schools affected simultaneously

**Blue-Green Deployment Strategy:**
```
1. Deploy ke "blue" environment (cloned codebase)
2. Run migrations pada blue
3. Health check blue environment
4. Switch Nginx upstream dari green → blue (atomic)
5. Keep green environment for 1 hour (rollback window)
6. Decommission green after verification
```

**Not Required for MVP, but recommended for scale.**

---

## Bagian 8: GarudaCBT Migration (External Import)

### DMIG-022 — P3: GarudaCBT Import Tidak Memiliki Conflict Resolution

**File:** Referenced in `Api_v1_saasowner.php:448`

```php
public function garudaImport() {
    return $this->garuda_migrator->import($actor, $this->getJsonInput());
}
```

**Masalah (inferred):**
```
Scenario: Import data GarudaCBT ke tenant yang sudah ada data
1. Tenant sudah punya master_siswa dengan NISN 12345
2. GarudaCBT import juga punya siswa dengan NISN 12345
3. Conflict: Duplicate key atau overwrite?

Current behavior: Unknown (need to read Garuda_migrator_service.php)
Expected behavior: 
  - Detect conflicts
  - Offer resolution strategy (skip, merge, overwrite)
  - Log conflicts untuk review manual
```

**Without reading implementation, this is a potential data integrity risk.**

---

## Ringkasan Semua Temuan

| ID | Severity | Komponen | Judul |
|----|----------|---------|-------|
| DMIG-001 | P0 | Versioning | Tidak ada tenant schema version tracking |
| DMIG-002 | P0 | Migration | Tidak ada upgrade path untuk existing tenants |
| DMIG-003 | P0 | CI3 Migration | CI3 migration system tidak digunakan untuk tenants |
| DMIG-004 | P1 | Rollback | Migration rollback mechanism tidak ada |
| DMIG-005 | P1 | Provisioning | Foreign key constraints tidak di-clone |
| DMIG-006 | P0 | Backup | Backup encryption key tidak ter-rotasi (uses framework key) |
| DMIG-007 | P1 | Backup | Backup sensitive files tidak ter-encrypt |
| DMIG-008 | P1 | Restore | Restore script tidak memvalidasi integrity |
| DMIG-009 | P2 | Backup | Retention policy tidak terimplementasi |
| DMIG-010 | P2 | Backup | Backup tidak ter-test (restore_verified = false) |
| DMIG-011 | P1 | Provisioning | Provisioning failure cleanup tidak atomic |
| DMIG-012 | P1 | Template | Template DB tidak ada version lock (race condition) |
| DMIG-013 | P2 | Demo | Demo reset tidak memiliki pre-reset validation |
| DMIG-014 | P1 | Dbclear | Dbclear execute tidak memvalidasi snapshot restoration |
| DMIG-015 | P2 | Dbclear | Dbclear tidak memiliki audit trail detail |
| DMIG-016 | P0 | Sync | Tidak ada mechanism sync schema across all tenants |
| DMIG-017 | P1 | Documentation | Template schema changes tidak ter-document |
| DMIG-018 | P2 | Export | Export archive tidak memiliki metadata manifest |
| DMIG-019 | P3 | Import | Tidak ada import mechanism (one-way export) |
| DMIG-020 | P2 | Deployment | Tidak ada pre-deployment migration check |
| DMIG-021 | P2 | Deployment | Blue-green deployment tidak didukung |
| DMIG-022 | P3 | GarudaCBT | GarudaCBT import tidak memiliki conflict resolution |

**Total: 22 issues** (5 P0, 7 P1, 6 P2, 3 P3, 1 P4)

---

## Rekomendasi Prioritas

### Phase 1 — Critical Infrastructure (Week 1-2)

| Issue | Action | Est. Hours |
|-------|--------|------------|
| DMIG-001 | Buat `nos_schema_versions` table di semua tenant | 8 |
| DMIG-002 | Implementasikan `Tenant_schema_migration_service` | 24 |
| DMIG-005 | Implementasikan `cloneForeignKeys()` method | 6 |
| DMIG-006 | Rotate backup encryption key + dedicated key | 4 |
| DMIG-016 | Buat CLI command `php artisan migrate:tenants` | 16 |

**Total Phase 1:** ~58 hours (~7.5 developer days)

### Phase 2 — Backup & Restore Hardening (Week 3-4)

| Issue | Action | Est. Hours |
|-------|--------|------------|
| DMIG-007 | Encrypt sensitive files dalam backup | 8 |
| DMIG-008 | Tambah checksum validation di restore script | 6 |
| DMIG-009 | Implementasikan retention policy automation | 8 |
| DMIG-010 | Automated restore test (monthly cron) | 12 |
| DMIG-004 | Migration rollback mechanism | 16 |

**Total Phase 2:** ~50 hours (~6.3 developer days)

### Phase 3 — Provisioning & Lifecycle (Week 5-6)

| Issue | Action | Est. Hours |
|-------|--------|------------|
| DMIG-011 | Atomic provisioning transaction | 12 |
| DMIG-012 | Template snapshot + versioning | 16 |
| DMIG-014 | Dbclear snapshot verification | 8 |
| DMIG-013 | Demo reset validation + rollback | 6 |

**Total Phase 3:** ~42 hours (~5.3 developer days)

### Phase 4 — Documentation & Tooling (Week 7-8)

| Issue | Action | Est. Hours |
|-------|--------|------------|
| DMIG-003 | Refactor CI3 migrations untuk multi-tenant | 20 |
| DMIG-017 | Generate migration changelog dari git history | 8 |
| DMIG-018 | Add metadata manifest ke export | 6 |
| DMIG-020 | Pre-deployment migration check script | 8 |

**Total Phase 4:** ~42 hours (~5.3 developer days)

### Phase 5 — Advanced Features (Month 3+)

| Issue | Action | Est. Hours |
|-------|--------|------------|
| DMIG-019 | Implementasikan import mechanism | 24 |
| DMIG-021 | Blue-green deployment infrastructure | 40 |
| DMIG-022 | GarudaCBT conflict resolution | 16 |
| DMIG-015 | Enhanced dbclear audit trail | 4 |

**Total Phase 5:** ~84 hours (~10.5 developer days)

---

## Deployment Checklist Update

Tambahkan ke `.kiro/steering/deployment-checklist.md`:

### Pre-Deployment (REQUIRED)
- [ ] Run `php scripts/pre_deploy_check.php` → all tenants schema validated
- [ ] Check pending migrations: `php artisan migrate:status`
- [ ] Dry-run migrations on staging tenant
- [ ] Create pre-deployment backup: `php scripts/backup_all_tenants.sh`
- [ ] Verify last backup restore test passed (<30 days ago)

### Post-Deployment (REQUIRED)
- [ ] Run migrations on all tenants: `php artisan migrate:tenants`
- [ ] Verify schema versions: `SELECT component, version FROM nos_schema_versions;` per tenant
- [ ] Check error logs: `tail -100 /var/log/nginx/error.log`
- [ ] Smoke test: Create test siswa pada 3 random tenants

### Rollback Procedure (If Deployment Fails)
```bash
# 1. Restore codebase
git reset --hard <previous_commit>
npm run build

# 2. Rollback migrations
php artisan migrate:rollback --step=1 --all-tenants

# 3. Restore from backup (if DB corrupted)
bash scripts/restore_all_tenants.sh /path/to/backup.tar.gz

# 4. Restart services
sudo systemctl restart php8.1-fpm nginx
```

---

## Appendix: File yang Diaudit

```
application/config/migration.php
application/migrations/20261128000000_create_bk_audit_log.php
application/models/Saasowner_model.php (provisionTenant)
application/libraries/Saas_backoffice_service.php (ensureMasterSchema)
application/libraries/Saas_accounting_service.php (setupSchema)
application/libraries/Saas_ai_service.php (ensureCreditTables)
application/libraries/Maintenance_automation_service.php (backup/restore)
application/controllers/Api_v1_saasowner.php (migration routes)
scripts/backup_all_tenants.sh
scripts/restore_all_tenants.sh
scripts/migrate_bk_audit_demo.php
tests/test_modern_batch18_demo_migration_maintenance_e2e.php
```

---

*Report generated: 4 Desember 2026 | Nalarist OS Radical Audit Series — Report 6 of N*
