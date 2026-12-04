# Rencana Implementasi — NOS Audit 2026-12
**Dibuat:** 4 Desember 2026  
**Berdasarkan:** 10 Audit Reports (233 issues)  
**Tim:** 2-4 developers  
**Timeline:** 6 bulan (dengan prioritas bertahap)

---

## Ringkasan Eksekutif

Audit menemukan **233 issues** tersebar di 10 kategori. Untuk menghindari analysis paralysis, roadmap ini fokus pada:

1. **Quick Wins (Week 1-2)**: 23 P0 issues yang bisa diselesaikan <8 jam each
2. **Foundation (Month 1-2)**: Security, compliance, testing infrastructure
3. **Stabilization (Month 3-4)**: Code quality, performance, dokumentasi
4. **Optimization (Month 5-6)**: Technical debt, advanced features

**Key Principle:** Perbaiki pondasi dulu, baru bangun tingkat. Jangan tambah fitur baru sampai P0/P1 selesai.

---

## Phase 0: Pre-Implementation (Week 0 — 1 hari)

### Setup Tracking & Branching Strategy

```bash
# 1. Buat branch perbaikan
git checkout -b fix/audit-2026-12-p0-critical
git push -u origin fix/audit-2026-12-p0-critical

# 2. Setup issue tracker (gunakan GitHub Issues atau Linear)
# Import 233 issues dari audit reports dengan label priority

# 3. Setup daily standup + weekly review
# Target: Close 5-10 P0 issues per week
```

### Freeze Feature Development

**Moratorium fitur baru sampai Phase 1-2 selesai.** Tim fokus 100% pada stabilisasi.

---

## Phase 1: CRITICAL SECURITY (Week 1 — 24 jam effort)

**Goal:** Close all P0 security vulnerabilities yang dapat dieksploitasi hari ini.

### 1.1 File Permissions (2 jam)

**Issues:** INF-001, INF-002, INF-003

```bash
# Script: scripts/fix_permissions.sh
#!/bin/bash
set -euo pipefail

echo "🔐 Fixing critical file permissions..."

# .env harus 600 (owner-only)
chmod 600 /var/www/nos/.env
echo "✓ .env → 600"

# ai_config.php harus 640 (owner + group read, no world)
chmod 640 /var/www/nos/application/config/ai_config.php
echo "✓ ai_config.php → 640"

# uploads/ tidak boleh 777
find /var/www/nos/uploads -type d -exec chmod 750 {} \;
find /var/www/nos/uploads -type f -exec chmod 640 {} \;
echo "✓ uploads/ → 750/640"

# Verify
echo ""
echo "Verification:"
ls -la /var/www/nos/.env | grep "^-rw-------" && echo "✓ .env secure" || echo "✗ .env FAIL"
ls -la /var/www/nos/uploads | grep "^drwxr-x---" && echo "✓ uploads secure" || echo "✗ uploads FAIL"
```

**Testing:**
```bash
# Test: User lain tidak bisa baca .env
su - testuser -c "cat /var/www/nos/.env" 2>&1 | grep "Permission denied"

# Test: PHP masih bisa baca uploads
php -r "var_dump(is_readable('/var/www/nos/uploads/foto_siswa'));" # → true
```

**Deployment:** Run script di production saat low-traffic (malam).

---

### 1.2 Credential Management (3 jam)

**Issues:** TPAI-001, TPAI-002, DMIG-006

**Step 1: Pindahkan API Key ke Environment Variables**

```bash
# /var/www/nos/.env.protected (buat file baru)
NOS_AI_API_KEY=sk-mh-1df4791f88e389baf5cff2f009c2d4b20d9c7120bcf02b50
NOS_BACKUP_ENCRYPTION_KEY=randomly-generated-32-character-backup-key-here

chmod 600 /var/www/nos/.env.protected
chown ubuntu:ubuntu /var/www/nos/.env.protected
```

**Step 2: Update ai_config.php**

```php
// application/config/ai_config.php
<?php defined('BASEPATH') OR exit('No direct script access allowed');

// BEFORE:
// $config['ai_api_key'] = 'sk-mh-1df4791f88e389baf5cff2f009c2d4b20d9c7120bcf02b50';

// AFTER:
$config['ai_api_key'] = getenv('NOS_AI_API_KEY') ?: '';

if (empty($config['ai_api_key']) && ENVIRONMENT === 'production') {
    log_message('error', 'AI API key not set in environment');
}
```

**Step 3: Rotate Exposed Key**

```bash
# 1. Hubungi MantaHost untuk generate key baru
# 2. Update .env.protected dengan key baru
# 3. Test AI features
# 4. Revoke old key di MantaHost dashboard
```

**Step 4: Encrypt BYOK Keys di Database**

```php
// application/models/Ai_settings_service.php

// BEFORE:
public function saveSettings($school_id, $provider, $api_key, $model) {
    $this->db->insert('ai_settings', [
        'school_id' => $school_id,
        'api_key' => $api_key,  // ← plaintext!
        // ...
    ]);
}

// AFTER:
public function saveSettings($school_id, $provider, $api_key, $model) {
    $this->load->library('encryption');
    
    $encrypted_key = $this->encryption->encrypt($api_key);
    
    $this->db->insert('ai_settings', [
        'school_id' => $school_id,
        'api_key' => $encrypted_key,  // ← encrypted
        // ...
    ]);
}

// Update getter juga:
public function getSettings($school_id) {
    $this->load->library('encryption');
    
    $row = $this->db->get_where('ai_settings', ['school_id' => $school_id])->row();
    
    if ($row && !empty($row->api_key)) {
        $row->api_key = $this->encryption->decrypt($row->api_key);
    }
    
    return $row;
}
```

**Migration untuk existing data:**

```php
// application/migrations/001_encrypt_existing_ai_keys.php
<?php defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Encrypt_existing_ai_keys extends CI_Migration {
    
    public function up() {
        $this->load->library('encryption');
        
        // Get all unencrypted keys
        $rows = $this->db->get('ai_settings')->result();
        
        foreach ($rows as $row) {
            if (!empty($row->api_key)) {
                $encrypted = $this->encryption->encrypt($row->api_key);
                
                $this->db->where('id', $row->id)
                         ->update('ai_settings', ['api_key' => $encrypted]);
            }
        }
        
        log_message('info', 'Encrypted ' . count($rows) . ' AI API keys');
    }
    
    public function down() {
        // Cannot safely decrypt without knowing if already decrypted
        log_message('error', 'Cannot rollback encryption migration');
    }
}
```

**Testing:**
```bash
# Test: Key tersimpan encrypted
mysql -e "SELECT LEFT(api_key, 20) FROM ai_settings LIMIT 1;"
# Expected: Random base64 characters, bukan "sk-"

# Test: Decrypt works
php -r "
\$CI =& get_instance();
\$CI->load->model('Ai_settings_service');
\$settings = \$CI->Ai_settings_service->getSettings(1);
var_dump(substr(\$settings->api_key, 0, 3) === 'sk-');  // → true
"
```

---

### 1.3 Feature Check Fix (4 jam)

**Issues:** INCON-001 (revenue bypass vulnerability)

**Root Cause:** `saas_has_feature()` returns `TRUE` jika key tidak ada (fail-open).

```php
// application/helpers/saas_helper.php

// BEFORE (VULNERABLE):
function saas_has_feature($key) {
    $f = $this->session->userdata('school_features') ?? [];
    // BUG: !isset() || !empty() → returns TRUE jika key tidak ada!
    return !isset($f[$key]) || !empty($f[$key]);
}

// AFTER (SECURE):
function saas_has_feature($key) {
    $f = $this->session->userdata('school_features') ?? [];
    
    // FAIL-CLOSED: Default to FALSE
    // Returns TRUE only if key exists AND is truthy
    return isset($f[$key]) && !empty($f[$key]);
}
```

**Testing Script:**

```php
// tests/unit/Feature_check_test.php
<?php

class Feature_check_test extends TestCase {
    
    public function test_feature_check_fail_closed_when_key_missing() {
        // Setup: Session dengan features terbatas
        $_SESSION['school_features'] = [
            'basic_module' => 1,
            'attendance' => 1,
            // 'ai_studio' NOT present
        ];
        
        // Test: Feature yang tidak ada di package → harus FALSE
        $result = saas_has_feature('ai_studio');
        $this->assertFalse($result, 'Feature check should FAIL CLOSED when key missing');
    }
    
    public function test_feature_check_true_when_enabled() {
        $_SESSION['school_features'] = ['ai_studio' => 1];
        
        $result = saas_has_feature('ai_studio');
        $this->assertTrue($result);
    }
    
    public function test_feature_check_false_when_explicitly_disabled() {
        $_SESSION['school_features'] = ['ai_studio' => 0];
        
        $result = saas_has_feature('ai_studio');
        $this->assertFalse($result);
    }
}
```

**Revenue Impact Analysis:**

```sql
-- Query: Berapa banyak sekolah yang mungkin sudah exploit bug ini?
-- Cek schools yang akses AI features tapi tidak punya paket AI

SELECT s.nama_sekolah, s.package_name, 
       COUNT(DISTINCT aic.id) as ai_chat_count
FROM schools s
LEFT JOIN ai_chat_logs aic ON aic.school_id = s.school_id
WHERE s.package_name NOT LIKE '%premium%'  -- No AI in package
  AND aic.created_at > DATE_SUB(NOW(), INTERVAL 90 DAY)
GROUP BY s.school_id
HAVING ai_chat_count > 0;

-- Jika ada hasil → estimate revenue loss:
-- Avg 100 AI calls/month × Rp 50K/month × jumlah_sekolah × 3 bulan
```

**Deployment:**
1. Deploy fix ke staging
2. Run E2E test suite untuk semua feature checks
3. Deploy ke production saat off-peak
4. Monitor error logs untuk "FEATURE_DISABLED" spike (expected)

---

### 1.4 Upload Isolation (8 jam)

**Issues:** GAP-001 (cross-tenant file access risk)

**Current:** Semua tenant share `/uploads/` root.  
**Target:** Setiap tenant punya subdirectory `/uploads/tenants/{kode_tenant}/`

**Step 1: Create Helper Function**

```php
// application/helpers/upload_helper.php (new file)
<?php defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Get tenant-isolated upload path
 * 
 * @param string $subdir Subdirectory (e.g., 'siswa_foto', 'kwitansi')
 * @return string Absolute path with tenant isolation
 */
function get_tenant_upload_path($subdir = '') {
    $CI =& get_instance();
    
    // Get tenant code from session
    $kode = $CI->session->userdata('kode_tenant');
    
    if (empty($kode)) {
        log_message('error', 'get_tenant_upload_path: kode_tenant not in session');
        show_error('Invalid tenant context', 500);
    }
    
    // Base path: /var/www/nos/uploads/tenants/{kode}
    $base = FCPATH . 'uploads/tenants/' . $kode;
    
    // Create directory if not exists
    if (!is_dir($base)) {
        mkdir($base, 0750, true);
        chmod($base, 0750);
    }
    
    // Append subdirectory if provided
    if (!empty($subdir)) {
        $full_path = $base . '/' . trim($subdir, '/');
        
        if (!is_dir($full_path)) {
            mkdir($full_path, 0750, true);
            chmod($full_path, 0750);
        }
        
        return $full_path;
    }
    
    return $base;
}

/**
 * Get tenant-isolated upload URL
 */
function get_tenant_upload_url($subdir = '') {
    $CI =& get_instance();
    $kode = $CI->session->userdata('kode_tenant');
    
    if (empty($kode)) {
        return base_url('uploads/');
    }
    
    return base_url('uploads/tenants/' . $kode . '/' . trim($subdir, '/'));
}
```

**Step 2: Migrate Existing Uploads**

```bash
#!/bin/bash
# scripts/migrate_uploads_to_tenant_isolation.sh

set -euo pipefail

UPLOAD_DIR="/var/www/nos/uploads"
TENANT_DIR="$UPLOAD_DIR/tenants"

echo "🔄 Migrating uploads to tenant-isolated structure..."

# Get all tenant codes from database
TENANTS=$(mysql -N -e "SELECT kode FROM nos_saas_master.schools WHERE status='active'")

for KODE in $TENANTS; do
    echo "Processing tenant: $KODE"
    
    # Create tenant directory
    mkdir -p "$TENANT_DIR/$KODE"
    chmod 750 "$TENANT_DIR/$KODE"
    
    # Find all files belonging to this tenant (require manual mapping)
    # This is complex — need to map file ownership via database queries
    
    # Example for siswa_foto:
    # SELECT foto_siswa FROM siswa WHERE school_id = X
    # Move those files to tenants/{kode}/siswa_foto/
done

echo "✓ Migration complete. Verify before deleting old files."
```

**Manual mapping required** — cannot automate without risk. Recommended:
1. Provision new tenants dengan isolated upload dari awal
2. Existing tenants: migrate incrementally per module
3. Keep old uploads/ for 90 days sebagai fallback

**Step 3: Update All 42 Controllers**

```bash
# Find all controllers using uploads
grep -r "move_uploaded_file\|upload_path" application/controllers/ | cut -d: -f1 | sort -u
```

Example fix:

```php
// application/controllers/Api_v1_master_siswa.php

// BEFORE:
$config['upload_path'] = './uploads/foto_siswa/';

// AFTER:
$this->load->helper('upload');
$config['upload_path'] = get_tenant_upload_path('foto_siswa');
```

**Testing:**
```php
// Test: Upload as Tenant A
// Verify: File saved to /uploads/tenants/demo/foto_siswa/

// Test: Try to access via Tenant B session
// Expected: 403 Forbidden (file not in their tenant path)
```

**Effort:** 8 hours (2h helper + 1h migration script + 4h update controllers + 1h testing)

---

### 1.5 SQL Injection Prevention (3 jam)

**Issues:** INCON-010, TWA-001

**Fix 1: Dynamic Order By Sanitization**

```php
// application/libraries/Api_v1_controller_trait.php

// Add whitelist method
protected function apply_ordering(array $allowed_columns) {
    $col = $this->input->get('order_column');
    $dir = $this->input->get('order_dir');
    
    // Sanitize column name
    if (!in_array($col, $allowed_columns, true)) {
        $col = $allowed_columns[0]; // Default to first allowed column
    }
    
    // Sanitize direction
    if (!in_array(strtolower($dir), ['asc', 'desc'], true)) {
        $dir = 'asc';
    }
    
    $this->db->order_by($col, $dir);
}

// Usage in controllers:
public function getStudents() {
    // Define allowed columns for this endpoint
    $this->apply_ordering(['nama_siswa', 'nis', 'nisn', 'created_at']);
    
    $data = $this->db->get('siswa')->result();
    // ...
}
```

**Fix 2: Sanitize Shell Exec**

```php
// application/libraries/WhatsappGateway.php

// BEFORE:
exec("curl -X POST https://api.wa.com/send?to=$phone&msg=$message", $output);

// AFTER:
$phone_safe = escapeshellarg($phone);
$message_safe = escapeshellarg($message);
exec("curl -X POST https://api.wa.com/send?to=$phone_safe&msg=$message_safe", $output);

// BETTER: Use PHP curl instead of shell exec
$ch = curl_init('https://api.wa.com/send');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
    'to' => $phone,
    'msg' => $message
]));
$response = curl_exec($ch);
curl_close($ch);
```

---

### 1.6 Nginx Security Hardening (2 jam)

**Issues:** INF-002 (PHP execution in uploads)

```nginx
# /etc/nginx/sites-enabled/nos

# BEFORE:
location ~* ^/uploads/.*\.php$ {
    deny all;
}

# AFTER (block all execution + more extensions):
location ^~ /uploads/ {
    # Allow only safe file types
    location ~ \.(jpg|jpeg|png|gif|svg|webp|ico|pdf|doc|docx|xls|xlsx|ppt|pptx|zip|txt)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
    }
    
    # Block PHP and other executable extensions
    location ~ \.(php|phtml|php3|php4|php5|phar|phps|cgi|pl|py|sh|inc|module|asp|aspx|shtml|jsp)$ {
        deny all;
        return 403;
    }
    
    # Block everything else not explicitly allowed
    location ~ /\. {
        deny all;  # Block .env, .git, etc
    }
    
    return 403;  # Default deny
}

# Prevent serving dotfiles
location ~ /\.(env|git|htaccess|htpasswd) {
    deny all;
    return 404;
}

# Prevent PHP execution in writable directories
location ~* ^/(uploads|logs|cache|temp|tmp)/.*\.php$ {
    deny all;
    return 403;
}
```

**Apply:**
```bash
sudo nginx -t
sudo systemctl reload nginx
```

---

### 1.7 Database Connection Pooling (2 jam)

**Issues:** INCON-005

```php
// application/core/MY_Controller.php

class MY_Controller extends CI_Controller {
    
    // Singleton for master DB
    private static $_master_db = null;
    
    protected function _load_master_db() {
        if (self::$_master_db === null) {
            self::$_master_db = $this->load->database('nos_saas_master', true);
            log_message('debug', 'Master DB connection established (singleton)');
        }
        
        return self::$_master_db;
    }
}

// Update all controllers to use singleton
// Before: $master = $this->load->database('nos_saas_master', true);
// After:  $master = $this->_load_master_db();
```

**Testing:**
```bash
# Monitor connection count before/after
watch -n 1 'mysql -e "SHOW PROCESSLIST" | wc -l'

# Simulate 100 concurrent requests
ab -n 1000 -c 100 https://nos.local/api/v1/master/students

# Expected reduction: 50-70% fewer connections
```

---

## Phase 1 Summary

**Effort:** 24 jam (3 hari dengan 1 developer, 1.5 hari dengan 2 developers)

**Deliverables:**
- ✅ File permissions secure (600/640/750)
- ✅ AI API keys moved to env variables
- ✅ BYOK keys encrypted in database
- ✅ Feature check vulnerability patched
- ✅ Upload isolation implemented
- ✅ SQL injection vectors closed
- ✅ Nginx hardened
- ✅ DB connection pooling

**Testing Checklist:**
```bash
# Run setelah deployment
bash scripts/post_phase1_verification.sh

# Contents:
# - Verify .env permissions (600)
# - Verify uploads permissions (750/640)
# - Test feature check (should fail closed)
# - Test upload as different tenants (isolation)
# - Test SQL injection attempts (should fail)
# - Monitor DB connections (should be <50)
```

**Expected Bugs:** 10-15 edge cases yang perlu hotfix minggu pertama.

---

## Phase 2: COMPLIANCE & TESTING (Week 2-4 — 80 jam)

**Goal:** Tutup gap legal/compliance P0 dan bangun foundation testing.

### 2.1 UU PDP Compliance (16 jam)

**Issues:** CL-001, CL-002, CL-003

#### 2.1.1 Tunjuk DPO Resmi (2 jam admin work)

```
1. SK Penunjukan DPO dari Direktur/CEO Nalarist OS
2. DPO: [Nama Lengkap], email: dpo@nalarist.id
3. Update /app/public/privacy page dengan contact DPO
4. Daftarkan DPO di internal RoPA logs
```

#### 2.1.2 Halaman Privacy & Data Rights (8 jam)

```tsx
// frontend/src/features/public/PrivacyPolicyPage.tsx

export function PrivacyPolicyPage() {
  return (
    <div className="max-w-4xl mx-auto p-8">
      <h1>Kebijakan Privasi & Perlindungan Data Pribadi</h1>
      
      <section>
        <h2>Data Protection Officer (DPO)</h2>
        <p>Nama: [DPO Name]</p>
        <p>Email: dpo@nalarist.id</p>
        <p>WhatsApp: +62-xxx-xxxx-xxxx</p>
      </section>
      
      <section>
        <h2>Hak Subjek Data (UU PDP No. 27/2022)</h2>
        <ul>
          <li><strong>Hak Akses:</strong> Lihat data Anda melalui portal orangtua</li>
          <li><strong>Hak Perbaikan:</strong> Edit profil siswa di menu Biodata</li>
          <li><strong>Hak Hapus:</strong> Hubungi DPO untuk request penghapusan</li>
          <li><strong>Hak Portabilitas:</strong> Export data dalam format JSON</li>
          <li><strong>Hak Menarik Consent:</strong> Cabut persetujuan AI di Settings</li>
        </ul>
      </section>
      
      <section>
        <h2>Request Data Rights</h2>
        <DataRightsRequestForm />
      </section>
    </div>
  );
}
```

#### 2.1.3 Data Export Feature (6 jam)

```php
// application/controllers/Api_v1_orangtua.php

public function exportMyData() {
    $this->require_auth();
    
    $user_id = $this->user->id;
    $student_id = $this->input->get('student_id'); // Child of this parent
    
    // Validate: Parent owns this student
    $this->validate_parent_student_relationship($user_id, $student_id);
    
    // Collect all data about this student
    $data = [
        'student_profile' => $this->db->get_where('siswa', ['id_siswa' => $student_id])->row_array(),
        'grades' => $this->db->get_where('rapor_nilai', ['id_siswa' => $student_id])->result_array(),
        'attendance' => $this->db->get_where('presensi_siswa', ['id_siswa' => $student_id])->result_array(),
        'health_records' => $this->db->get_where('uks_records', ['id_siswa' => $student_id])->result_array(),
        // Exclude: BK counseling (requires separate consent)
        'export_date' => date('Y-m-d H:i:s'),
        'export_requested_by' => $user_id,
    ];
    
    // Log the export request (audit trail)
    $this->db->insert('data_export_logs', [
        'user_id' => $user_id,
        'student_id' => $student_id,
        'ip_address' => $this->input->ip_address(),
        'exported_at' => date('Y-m-d H:i:s')
    ]);
    
    // Return JSON
    $this->json_output(['success' => true, 'data' => $data]);
}
```

---

### 2.2 Pendaftaran PSE Kominfo (8 jam admin work)

**Issues:** CL-006

```
1. Akses: https://pse.kominfo.go.id/
2. Register sebagai Penyelenggara Sistem Elektronik Privat Lingkup Publik
3. Dokumen required:
   - NPWP perusahaan
   - Akta pendirian
   - SK Penunjukan DPO
   - Privacy policy URL
   - Security measures documentation
4. Submit dan tunggu approval (2-4 minggu)
5. Display "Terdaftar PSE Kominfo" di footer website
```

---

### 2.3 Testing Infrastructure (40 jam)

**Issues:** CQM-006, GAP-016

#### 2.3.1 Upgrade PHPUnit (4 jam)

```bash
# Current: PHPUnit 4.x (EOL 2017)
# Target: PHPUnit 10.x

composer remove phpunit/phpunit --dev
composer require --dev phpunit/phpunit:^10.0
composer require --dev mockery/mockery:^1.5

# Update tests to use new syntax
# PHPUnit 10 requires namespaces, no more underscore test names
```

#### 2.3.2 Write Critical Unit Tests (24 jam)

**Priority Test Coverage:**

```php
// tests/unit/FeatureCheckTest.php — INCON-001
// tests/unit/UploadIsolationTest.php — GAP-001
// tests/unit/FilePermissionsTest.php — INF-001
// tests/unit/ApiKeysEncryptionTest.php — TPAI-002
// tests/unit/OrderBySanitizationTest.php — INCON-010

// tests/unit/business/RaporNaikKelasTest.php — BL-001
// tests/unit/business/CbtScoringRaceConditionTest.php — BL-016
// tests/unit/business/InvoiceVoidAtomicityTest.php — BL-009
// tests/unit/business/DoubleBillingPreventionTest.php — BL-010

// tests/unit/financial/TaxCalculationTest.php — CL-008
// tests/unit/financial/CommissionWithholdingTest.php — CL-009

// tests/integration/TenantIsolationTest.php — Multi-tenant
// tests/integration/SchemaVersionTest.php — DMIG-001
```

Target: **70% coverage** untuk critical paths.

#### 2.3.3 CI/CD Test Automation (8 jam)

```yaml
# .github/workflows/test.yml

name: Test Suite

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    
    services:
      mysql:
        image: mysql:8.0
        env:
          MYSQL_ROOT_PASSWORD: test
          MYSQL_DATABASE: nos_test
        ports:
          - 3306:3306
    
    steps:
      - uses: actions/checkout@v3
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.1'
          extensions: mbstring, xml, mysql
      
      - name: Install dependencies
        run: composer install
      
      - name: Run PHPUnit
        run: vendor/bin/phpunit --coverage-text --coverage-html coverage/
      
      - name: Check coverage threshold
        run: |
          COVERAGE=$(vendor/bin/phpunit --coverage-text | grep "Lines:" | awk '{print $2}' | tr -d '%')
          if [ "$COVERAGE" -lt 50 ]; then
            echo "Coverage $COVERAGE% below threshold 50%"
            exit 1
          fi
      
      - name: Frontend tests
        run: |
          cd frontend
          npm ci
          npm run test:ci
```

#### 2.3.4 Database Seeding for Tests (4 jam)

```php
// application/libraries/Test_seed.php

class Test_seed {
    
    public function seedTenantForTesting($kode = 'test') {
        $db_name = 'nos_t_' . $kode;
        
        // Drop if exists (clean slate)
        $this->db->query("DROP DATABASE IF EXISTS `{$db_name}`");
        
        // Clone from template
        $this->provisionTenant([
            'kode' => $kode,
            'nama_sekolah' => 'Test School',
            'package' => 'premium',
            'features' => ['ai_studio' => 1, 'cbt' => 1, 'elearning' => 1]
        ]);
        
        // Seed test data
        $this->seedStudents($db_name, 50);
        $this->seedTeachers($db_name, 10);
        $this->seedClasses($db_name, 6);
        $this->seedExams($db_name, 5);
        
        return $db_name;
    }
    
    private function seedStudents($db, $count) {
        for ($i = 1; $i <= $count; $i++) {
            $this->db->query("INSERT INTO `{$db}`.siswa (nis, nisn, nama_siswa, jenis_kelamin) 
                              VALUES ('{$i}', '000000000{$i}', 'Siswa Test {$i}', " . ($i % 2 ? "'L'" : "'P'") . ")");
        }
    }
}
```

---

### 2.4 Schema Versioning System (16 jam)

**Issues:** DMIG-001, DMIG-002

#### 2.4.1 Tenant Schema Version Table

```sql
-- Tambahkan ke template database (nos_staging)

CREATE TABLE IF NOT EXISTS nos_schema_versions (
    component VARCHAR(60) NOT NULL,
    version INT UNSIGNED NOT NULL,
    description TEXT NULL,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    applied_by VARCHAR(60) NULL COMMENT 'migration/manual/api',
    PRIMARY KEY(component),
    KEY idx_applied_at (applied_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Track tenant schema version';

-- Seed initial version
INSERT INTO nos_schema_versions (component, version, applied_by, description) VALUES
('tenant_core', 1, 'initial', 'Base schema v1.0'),
('rapor_module', 1, 'initial', 'Rapor module v1.0'),
('cbt_module', 1, 'initial', 'CBT module v1.0');
```

#### 2.4.2 Migration Service

```php
// application/services/Tenant_schema_migration_service.php

class Tenant_schema_migration_service {
    
    private $ci;
    private $master_db;
    
    public function __construct() {
        $this->ci =& get_instance();
        $this->master_db = $this->ci->load->database('nos_saas_master', true);
    }
    
    /**
     * Check if tenant needs migration
     */
    public function needsMigration($kode, $component, $target_version) {
        $tenant_db = $this->ci->load->database('nos_t_' . $kode, true);
        
        $current = $tenant_db->get_where('nos_schema_versions', ['component' => $component])->row();
        
        if (!$current) {
            return true; // No version tracking = needs migration
        }
        
        return (int)$current->version < $target_version;
    }
    
    /**
     * Apply migration to single tenant
     */
    public function applyMigration($kode, $component, $version, $sql) {
        $tenant_db = $this->ci->load->database('nos_t_' . $kode, true);
        
        // Start transaction
        $tenant_db->trans_begin();
        
        try {
            // Execute migration SQL
            $tenant_db->query($sql);
            
            // Update version
            $tenant_db->replace('nos_schema_versions', [
                'component' => $component,
                'version' => $version,
                'applied_at' => date('Y-m-d H:i:s'),
                'applied_by' => 'migration_service',
                'description' => "Migrated to version {$version}"
            ]);
            
            $tenant_db->trans_commit();
            
            log_message('info', "Migration applied: {$kode} / {$component} → v{$version}");
            
            return true;
            
        } catch (Exception $e) {
            $tenant_db->trans_rollback();
            
            log_message('error', "Migration failed: {$kode} / {$component}: " . $e->getMessage());
            
            return false;
        }
    }
    
    /**
     * Migrate all active tenants
     */
    public function applyMigrationToAll($component, $version, $sql) {
        $tenants = $this->master_db->get_where('schools', ['status' => 'active'])->result();
        
        $success_count = 0;
        $fail_count = 0;
        
        foreach ($tenants as $tenant) {
            if ($this->needsMigration($tenant->kode, $component, $version)) {
                $result = $this->applyMigration($tenant->kode, $component, $version, $sql);
                
                if ($result) {
                    $success_count++;
                } else {
                    $fail_count++;
                }
            }
        }
        
        log_message('info', "Bulk migration: {$success_count} success, {$fail_count} failed");
        
        return ['success' => $success_count, 'failed' => $fail_count];
    }
}
```

#### 2.4.3 Migration CLI Tool

```php
// application/cli/migrate_tenants.php

<?php
defined('BASEPATH') OR exit('No direct script access allowed');

// Usage: php application/cli/migrate_tenants.php rapor_module 2 "ALTER TABLE rapor_nilai ADD COLUMN nilai_akhir_km DECIMAL(5,2)"

$component = $argv[1] ?? null;
$version = $argv[2] ?? null;
$sql = $argv[3] ?? null;

if (!$component || !$version || !$sql) {
    echo "Usage: php migrate_tenants.php <component> <version> <sql>\n";
    exit(1);
}

$CI =& get_instance();
$CI->load->service('Tenant_schema_migration_service');

echo "🔄 Migrating all tenants: {$component} → v{$version}\n";
echo "SQL: {$sql}\n\n";

$result = $CI->Tenant_schema_migration_service->applyMigrationToAll($component, $version, $sql);

echo "\n✅ Success: {$result['success']} tenants\n";
echo "❌ Failed: {$result['failed']} tenants\n";

if ($result['failed'] > 0) {
    echo "\n⚠️  Check logs for details: tail -100 application/logs/log-" . date('Y-m-d') . ".php\n";
    exit(1);
}

exit(0);
```

---

## Phase 3: BUSINESS LOGIC FIXES (Week 5-8 — 60 jam)

**Goal:** Fix P0/P1 business logic bugs yang bisa corrupt data atau manipulasi nilai/uang.

### 3.1 Race Condition Fixes (16 jam)

**Issues:** BL-001, BL-016

#### 3.1.1 Kenaikan Kelas (Rapor Naik)

```php
// application/libraries/Rapor_wali_service.php

public function saveWaliBulk(array $input, object $user, array $period): array {
    $this->ci->db->trans_begin();
    
    foreach ($input as $item) {
        $sid = $item['id_siswa'];
        $naik = $item['naik'];
        $classId = $item['id_kelas'];
        
        // LOCK row untuk prevent race condition
        $existing = $this->ci->db->query(
            'SELECT id_naik FROM rapor_naik 
             WHERE id_tp=? AND id_smt=? AND id_siswa=? 
             LIMIT 1 FOR UPDATE',
            [$period['id_tp'], $period['id_smt'], $sid]
        )->row();
        
        if ($existing) {
            // Update with lock held
            $this->ci->db->where('id_naik', $existing->id_naik)
                         ->update('rapor_naik', [
                             'naik' => $naik,
                             'id_kelas' => $classId,
                             'updated_by' => (int)$user->id,
                             'updated_at' => date('Y-m-d H:i:s')
                         ]);
        } else {
            // Insert new
            $this->ci->db->insert('rapor_naik', [
                'id_tp' => $period['id_tp'],
                'id_smt' => $period['id_smt'],
                'id_siswa' => $sid,
                'naik' => $naik,
                'id_kelas' => $classId,
                'updated_by' => (int)$user->id
            ]);
        }
    }
    
    $this->ci->db->trans_commit();
    
    return ['success' => true];
}
```

#### 3.1.2 CBT Scoring Race Condition

```php
// application/controllers/Api_v1_cbt_pelaksanaan.php

public function submitAnswer() {
    $siswa_id = $this->input->post('siswa_id');
    $jadwal_id = $this->input->post('jadwal_id');
    $soal_id = $this->input->post('soal_id');
    $jawaban = $this->input->post('jawaban');
    
    $this->db->trans_begin();
    
    // Lock row untuk prevent double-scoring
    $existing = $this->db->query(
        'SELECT id_soal_siswa FROM cbt_soal_siswa 
         WHERE id_jadwal=? AND id_siswa=? AND id_soal=? 
         FOR UPDATE',
        [$jadwal_id, $siswa_id, $soal_id]
    )->row();
    
    // Update jawaban
    $this->db->where('id_soal_siswa', $existing->id_soal_siswa)
             ->update('cbt_soal_siswa', [
                 'jawaban_siswa' => $jawaban,
                 'jawaban_benar' => $this->getCorrectAnswer($soal_id),
                 'nilai_koreksi' => $this->calculateScore($soal_id, $jawaban),
                 'updated_at' => date('Y-m-d H:i:s')
             ]);
    
    $this->db->trans_commit();
    
    $this->json_output(['success' => true]);
}
```

---

### 3.2 Financial Integrity (20 jam)

**Issues:** BL-009, BL-010, CL-008

#### 3.2.1 Atomic Transaction Void

```php
// application/services/Keuangan_siswa_service.php

public function voidTransaction($transaction_id, $reason, $user_id) {
    $this->db->trans_begin();
    
    try {
        // 1. Lock transaction row
        $trx = $this->db->query(
            'SELECT * FROM keuangan_transaksi WHERE id_transaksi=? FOR UPDATE',
            [$transaction_id]
        )->row();
        
        if (!$trx) {
            throw new Exception('Transaction not found');
        }
        
        if ($trx->status === 'void') {
            throw new Exception('Transaction already voided');
        }
        
        // 2. Reverse jurnal entries
        $this->reverseJournalEntries($transaction_id);
        
        // 3. Update status
        $this->db->where('id_transaksi', $transaction_id)
                 ->update('keuangan_transaksi', [
                     'status' => 'void',
                     'void_reason' => $reason,
                     'voided_by' => $user_id,
                     'voided_at' => date('Y-m-d H:i:s')
                 ]);
        
        // 4. Audit log
        $this->audit_log('transaction_void', 'keuangan_transaksi', $transaction_id, [
            'amount' => $trx->amount,
            'reason' => $reason
        ]);
        
        $this->db->trans_commit();
        
        return ['success' => true];
        
    } catch (Exception $e) {
        $this->db->trans_rollback();
        
        log_message('error', 'Void transaction failed: ' . $e->getMessage());
        
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

private function reverseJournalEntries($transaction_id) {
    // Get original entries
    $entries = $this->db->get_where('keuangan_jurnal', ['ref_id' => $transaction_id])->result();
    
    foreach ($entries as $entry) {
        // Create reverse entry (debit ↔ credit)
        $this->db->insert('keuangan_jurnal', [
            'ref_id' => $transaction_id,
            'ref_type' => 'void',
            'account_code' => $entry->account_code,
            'debit' => $entry->credit,  // Reverse
            'credit' => $entry->debit,  // Reverse
            'description' => 'VOID: ' . $entry->description,
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
}
```

#### 3.2.2 Prevent Double Billing

```sql
-- Add UNIQUE constraint
ALTER TABLE keuangan_siswa_tagihan 
ADD UNIQUE KEY uk_siswa_tp_smt_jenis (id_siswa, id_tp, id_smt, jenis_tagihan);
```

```php
// Update billing creation
public function createBilling($siswa_id, $tp, $smt, $jenis, $amount) {
    try {
        $this->db->insert('keuangan_siswa_tagihan', [
            'id_siswa' => $siswa_id,
            'id_tp' => $tp,
            'id_smt' => $smt,
            'jenis_tagihan' => $jenis,
            'jumlah' => $amount,
            'created_at' => date('Y-m-d H:i:s')
        ]);
        
        return ['success' => true];
        
    } catch (Exception $e) {
        // Check if duplicate key error
        if (strpos($e->getMessage(), 'uk_siswa_tp_smt_jenis') !== false) {
            log_message('warning', 'Duplicate billing prevented: ' . json_encode(func_get_args()));
            return ['success' => false, 'error' => 'Tagihan sudah ada'];
        }
        
        throw $e;
    }
}
```

#### 3.2.3 Tax Calculation & e-Faktur Integration

```php
// application/services/Saas_accounting_service.php

public function generateInvoice($school_id, $period_start, $period_end) {
    // ... existing calculation ...
    
    $gross = $this->calculateGrossRevenue($school_id, $period_start, $period_end);
    
    // PPh Final UMKM 0.5% (PP 55/2022)
    $pph_final = round($gross * 0.005, 2);
    
    // PPN 11% (jika sudah PKP)
    $ppn = $this->school->is_pkp ? round($gross * 0.11, 2) : 0;
    
    $net = $gross - $pph_final;
    
    // Generate Faktur Pajak number (DJP format)
    $faktur_number = $this->generateFakturNumber();
    
    $invoice_data = [
        'school_id' => $school_id,
        'period_start' => $period_start,
        'period_end' => $period_end,
        'gross_amount' => $gross,
        'pph_final' => $pph_final,
        'ppn' => $ppn,
        'net_amount' => $net,
        'faktur_pajak' => $faktur_number,
        'generated_at' => date('Y-m-d H:i:s')
    ];
    
    // TODO: Integrate dengan Coretax API (future phase)
    // $this->submitToCoretax($invoice_data);
    
    return $invoice_data;
}

private function generateFakturNumber() {
    // Format: 010.XXX-YY.YYYYYYYY
    // XXX = kode cabang
    // YY = tahun
    // YYYYYYYY = nomor urut
    
    $year = date('y');
    $branch = '001'; // Main office
    
    // Get last number
    $last = $this->db->select_max('faktur_number')
                     ->where('YEAR(generated_at)', date('Y'))
                     ->get('saas_invoices')
                     ->row();
    
    $sequence = ($last ? $last->faktur_number : 0) + 1;
    
    return sprintf('010.%s-%s.%08d', $branch, $year, $sequence);
}
```

---

### 3.3 HTML Sanitization (8 jam)

**Issues:** BL-002

```php
// application/controllers/Api_v1_cbt_pelaksanaan.php

public function draftAiEssay() {
    // Load sanitizer
    $this->load->library('Elearning_html_sanitizer');
    
    $items = $this->input->post('items');
    
    foreach ($items as &$item) {
        // Sanitize HTML from student answer
        $answer = trim($this->elearning_html_sanitizer->clean((string)($item['jawaban_siswa'] ?? '')));
        
        // Sanitize HTML from correct answer key
        $key = trim($this->elearning_html_sanitizer->clean((string)($item['jawaban_benar'] ?? '')));
        
        // Calculate keyword match ratio
        $ratio = $this->calculateKeywordRatio($answer, $key);
        
        $item['draft_score'] = $this->estimateScoreFromRatio($ratio);
    }
    
    $this->json_output(['success' => true, 'items' => $items]);
}
```

---

### 3.4 Rapor Weight Validation (4 jam)

**Issues:** BL-004

```php
// application/libraries/Rapor_service.php

public function saveSettings(array $input) {
    // Validate bobot sum = 100
    $bobot_sumatif = (int)($input['bobot_km_sumatif'] ?? 60);
    $bobot_sas = (int)($input['bobot_km_sas'] ?? 40);
    
    $total = $bobot_sumatif + $bobot_sas;
    
    if ($total !== 100) {
        return [
            'success' => false,
            'error' => "Total bobot harus 100%. Saat ini: {$total}% ({$bobot_sumatif}% + {$bobot_sas}%)"
        ];
    }
    
    // ... proceed with save ...
}
```

---

### 3.5 Audit Logging for Sensitive Operations (12 jam)

**Issues:** GAP-009

```php
// application/libraries/Audit_logger.php (new)

class Audit_logger {
    
    private $ci;
    
    public function __construct() {
        $this->ci =& get_instance();
        $this->ensureTable();
    }
    
    private function ensureTable() {
        $this->ci->db->query("
            CREATE TABLE IF NOT EXISTS audit_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                user_id INT NOT NULL,
                school_id INT NOT NULL,
                action VARCHAR(60) NOT NULL COMMENT 'delete, update, void, promote',
                target_type VARCHAR(60) NOT NULL COMMENT 'student, transaction, grade',
                target_id INT NOT NULL,
                metadata_json TEXT NULL,
                ip_address VARCHAR(45) NULL,
                user_agent TEXT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(id),
                KEY idx_user_action (user_id, action),
                KEY idx_target (target_type, target_id),
                KEY idx_created_at (created_at)
            ) ENGINE=InnoDB
        ");
    }
    
    public function log($action, $target_type, $target_id, $metadata = []) {
        $this->ci->db->insert('audit_logs', [
            'user_id' => $this->ci->session->userdata('user_id') ?? 0,
            'school_id' => $this->ci->session->userdata('school_id') ?? 0,
            'action' => $action,
            'target_type' => $target_type,
            'target_id' => $target_id,
            'metadata_json' => json_encode($metadata),
            'ip_address' => $this->ci->input->ip_address(),
            'user_agent' => $this->ci->input->user_agent(),
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
}
```

**Integrate ke sensitive operations:**

```php
// Example: Student deletion
public function deleteStudent($id_siswa) {
    // Log BEFORE deletion
    $this->load->library('Audit_logger');
    
    $student = $this->db->get_where('siswa', ['id_siswa' => $id_siswa])->row();
    
    $this->audit_logger->log('delete', 'student', $id_siswa, [
        'nama' => $student->nama_siswa,
        'nis' => $student->nis,
        'reason' => $this->input->post('delete_reason') ?? 'Not specified'
    ]);
    
    // Proceed with deletion
    $this->db->where('id_siswa', $id_siswa)->delete('siswa');
}
```

---

## Phase 4: INFRASTRUCTURE & MONITORING (Week 9-12 — 40 jam)

### 4.1 Deployment Automation (16 jam)

**Issues:** INF-016, INF-017

```bash
#!/bin/bash
# scripts/deploy.sh

set -euo pipefail

DEPLOY_ENV="${1:-production}"
REPO_PATH="/var/www/nos"
BACKUP_PATH="/var/backups/nos"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)

echo "🚀 NOS Deployment Script"
echo "Environment: $DEPLOY_ENV"
echo "Timestamp: $TIMESTAMP"
echo ""

# 1. Pre-deployment checks
echo "1️⃣  Running pre-deployment checks..."

# Check file permissions
bash scripts/check_permissions.sh || exit 1

# Check PHP syntax
find application -name "*.php" -exec php -l {} \; | grep -v "No syntax errors" && exit 1

# TypeScript check
cd frontend && npm run typecheck && cd ..

# Run tests
vendor/bin/phpunit tests/unit/ || exit 1

echo "✓ Pre-deployment checks passed"
echo ""

# 2. Backup current state
echo "2️⃣  Creating backup..."

BACKUP_DIR="$BACKUP_PATH/$TIMESTAMP"
mkdir -p "$BACKUP_DIR"

# Backup code
tar -czf "$BACKUP_DIR/code.tar.gz" -C "$REPO_PATH" --exclude=node_modules --exclude=vendor .

# Backup databases
mysqldump --all-databases | gzip > "$BACKUP_DIR/databases.sql.gz"

echo "✓ Backup created: $BACKUP_DIR"
echo ""

# 3. Git pull
echo "3️⃣  Pulling latest code..."

git fetch origin
git pull origin main

echo "✓ Code updated"
echo ""

# 4. Install dependencies
echo "4️⃣  Installing dependencies..."

composer install --no-dev --optimize-autoloader
cd frontend && npm ci && cd ..

echo "✓ Dependencies installed"
echo ""

# 5. Build frontend
echo "5️⃣  Building frontend..."

cd frontend && npm run build && cd ..

# Verify build
if [ ! -f "app/assets/index.js" ]; then
    echo "❌ Frontend build failed"
    exit 1
fi

echo "✓ Frontend built"
echo ""

# 6. Run migrations
echo "6️⃣  Running schema migrations..."

# Check for pending tenant migrations
php application/cli/check_migration_status.php

echo "✓ Migrations checked"
echo ""

# 7. Fix permissions
echo "7️⃣  Fixing permissions..."

bash scripts/fix_permissions.sh

echo "✓ Permissions fixed"
echo ""

# 8. Restart services
echo "8️⃣  Restarting services..."

sudo systemctl reload php8.1-fpm
sudo systemctl reload nginx

echo "✓ Services restarted"
echo ""

# 9. Health check
echo "9️⃣  Running health checks..."

sleep 5  # Wait for services to stabilize

HEALTH=$(curl -s http://localhost/api/health | jq -r '.status')

if [ "$HEALTH" != "ok" ]; then
    echo "❌ Health check failed!"
    echo "Rolling back..."
    bash scripts/rollback.sh "$BACKUP_DIR"
    exit 1
fi

echo "✓ Health check passed"
echo ""

# 10. Smoke tests
echo "🔟 Running smoke tests..."

bash tests/smoke/test_landing.sh
bash tests/smoke/test_saas_owner.sh
bash tests/smoke/test_tenant_isolation.sh

echo "✓ Smoke tests passed"
echo ""

echo "✅ Deployment complete!"
echo "Backup: $BACKUP_DIR"
echo "Git commit: $(git rev-parse HEAD)"
echo ""
echo "Monitor logs:"
echo "  tail -f /var/log/nginx/error.log"
echo "  tail -f /var/log/php8.1-fpm.log"
```

**Rollback script:**

```bash
#!/bin/bash
# scripts/rollback.sh

BACKUP_DIR="$1"

if [ -z "$BACKUP_DIR" ]; then
    echo "Usage: rollback.sh <backup_dir>"
    exit 1
fi

echo "🔄 Rolling back to: $BACKUP_DIR"

# Restore code
cd /var/www/nos
tar -xzf "$BACKUP_DIR/code.tar.gz"

# Restore databases
zcat "$BACKUP_DIR/databases.sql.gz" | mysql

# Restart services
sudo systemctl restart php8.1-fpm nginx

echo "✅ Rollback complete"
```

---

### 4.2 Monitoring & Alerting (12 jam)

**Issues:** INF-019, INF-020

#### 4.2.1 Setup Sentry (4 jam)

```bash
composer require sentry/sdk
```

```php
// application/config/sentry.php
<?php defined('BASEPATH') OR exit('No direct script access allowed');

use Sentry\ClientBuilder;

if (ENVIRONMENT === 'production') {
    $client = ClientBuilder::create(['dsn' => getenv('SENTRY_DSN')])->getClient();
    
    \Sentry\SentrySdk::init($client);
    
    // Capture PHP errors
    set_error_handler(function($errno, $errstr, $errfile, $errline) {
        \Sentry\captureException(new ErrorException($errstr, 0, $errno, $errfile, $errline));
    });
}
```

#### 4.2.2 Setup Monit (4 jam)

```bash
sudo apt-get install monit

# /etc/monit/conf.d/nos
check process nginx with pidfile /var/run/nginx.pid
    start program = "/bin/systemctl start nginx"
    stop program = "/bin/systemctl stop nginx"
    if failed host localhost port 80 protocol http
        then alert
    if failed host localhost port 443 protocol https
        then alert

check process php-fpm with pidfile /run/php/php8.1-fpm.pid
    start program = "/bin/systemctl start php8.1-fpm"
    stop program = "/bin/systemctl stop php8.1-fpm"
    if failed unixsocket /run/php/php8.1-fpm.sock
        then alert

check process mysql with pidfile /var/run/mysqld/mysqld.pid
    start program = "/bin/systemctl start mysql"
    stop program = "/bin/systemctl stop mysql"
    if failed host 127.0.0.1 port 3306 protocol mysql
        then alert

check filesystem uploads with path /var/www/nos/uploads
    if space usage > 80% then alert

check host nos_web with address nos.local
    if failed port 443 protocol https
        and certificate valid > 30 days
        then alert
```

#### 4.2.3 Health Endpoint (2 jam)

```php
// application/controllers/Api_health.php

class Api_health extends CI_Controller {
    
    public function index() {
        $status = 'ok';
        $checks = [];
        
        // Check database
        try {
            $this->db->query('SELECT 1');
            $checks['database'] = 'ok';
        } catch (Exception $e) {
            $checks['database'] = 'error';
            $status = 'degraded';
        }
        
        // Check uploads directory
        $checks['uploads'] = is_writable(FCPATH . 'uploads/') ? 'ok' : 'error';
        
        // Check PHP-FPM
        $checks['php_fpm'] = function_exists('apcu_cache_info') ? 'ok' : 'unknown';
        
        // Check disk space
        $free_space = disk_free_space('/');
        $total_space = disk_total_space('/');
        $usage_percent = round((1 - $free_space / $total_space) * 100, 2);
        
        $checks['disk_usage'] = [
            'percent' => $usage_percent,
            'status' => $usage_percent < 80 ? 'ok' : 'warning'
        ];
        
        // Response
        $this->output
             ->set_status_header($status === 'ok' ? 200 : 503)
             ->set_content_type('application/json')
             ->set_output(json_encode([
                 'status' => $status,
                 'checks' => $checks,
                 'timestamp' => date('c')
             ]));
    }
}
```

#### 4.2.4 Uptime Monitoring (2 jam)

Setup external monitoring (gratis):
- **UptimeRobot** atau **Pingdom** atau **Freshping**
- Monitor endpoints:
  - `https://nalarist-os.duckdns.org/api/health` (every 5 min)
  - `https://owner.nalarist-os.duckdns.org/api/health` (every 5 min)
  - `https://nos.mabojongjati.duckdns.org/api/health` (every 5 min)
- Alert via email/WhatsApp jika down > 2 menit

---

### 4.3 Automated Backups (8 jam)

**Issues:** INF-024, DMIG-007

```bash
#!/bin/bash
# scripts/backup_all_tenants.sh

set -euo pipefail

BACKUP_DIR="/var/backups/nos"
TIMESTAMP=$(date +%Y%m%d_%H%M%S)
BACKUP_PATH="$BACKUP_DIR/$TIMESTAMP"
RETENTION_DAYS=30

mkdir -p "$BACKUP_PATH"

echo "🗄️  Backing up NOS databases..."

# Backup master database
mysqldump --single-transaction nos_saas_master | gzip > "$BACKUP_PATH/nos_saas_master.sql.gz"

# Get all tenant databases
TENANTS=$(mysql -N -e "SELECT CONCAT('nos_t_', kode) FROM nos_saas_master.schools WHERE status='active'")

for DB in $TENANTS; do
    echo "  Backing up: $DB"
    mysqldump --single-transaction "$DB" | gzip > "$BACKUP_PATH/${DB}.sql.gz"
done

# Backup .env (encrypted)
gpg --symmetric --cipher-algo AES256 --output "$BACKUP_PATH/.env.gpg" /var/www/nos/.env

# Create manifest
echo "Backup created: $TIMESTAMP" > "$BACKUP_PATH/manifest.txt"
echo "Database count: $(ls -1 $BACKUP_PATH/*.sql.gz | wc -l)" >> "$BACKUP_PATH/manifest.txt"
du -sh "$BACKUP_PATH" >> "$BACKUP_PATH/manifest.txt"

# Upload to S3 (future: uncomment after S3 setup)
# aws s3 sync "$BACKUP_PATH" s3://nos-backups/$TIMESTAMP/

# Clean up old backups
find "$BACKUP_DIR" -type d -mtime +$RETENTION_DAYS -exec rm -rf {} \;

echo "✅ Backup complete: $BACKUP_PATH"
```

**Cron job:**

```bash
# /etc/cron.d/nos-backup
0 2 * * * ubuntu bash /var/www/nos/scripts/backup_all_tenants.sh >> /var/log/nos-backup.log 2>&1
```

**Monthly restore drill:**

```bash
#!/bin/bash
# scripts/test_backup_restore.sh

LATEST_BACKUP=$(ls -1td /var/backups/nos/* | head -1)

echo "Testing restore from: $LATEST_BACKUP"

# Create test database
mysql -e "DROP DATABASE IF EXISTS nos_restore_test"
mysql -e "CREATE DATABASE nos_restore_test"

# Restore master backup
zcat "$LATEST_BACKUP/nos_saas_master.sql.gz" | mysql nos_restore_test

# Verify row count
PROD_COUNT=$(mysql -N -e "SELECT COUNT(*) FROM nos_saas_master.schools")
TEST_COUNT=$(mysql -N -e "SELECT COUNT(*) FROM nos_restore_test.schools")

if [ "$PROD_COUNT" -eq "$TEST_COUNT" ]; then
    echo "✅ Restore test passed: $PROD_COUNT rows match"
else
    echo "❌ Restore test FAILED: $PROD_COUNT vs $TEST_COUNT"
    exit 1
fi

# Cleanup
mysql -e "DROP DATABASE nos_restore_test"
```

---

### 4.4 Wildcard SSL & DNS (4 jam)

**Issues:** GAP-003, INF-021, INCON-008

```bash
#!/bin/bash
# scripts/setup_wildcard_ssl.sh

DOMAIN="nalarist-os.duckdns.org"
EMAIL="admin@nalarist.id"

echo "🔐 Setting up wildcard SSL for *.$DOMAIN"

# Install certbot with DNS plugin
sudo apt-get install -y certbot python3-certbot-dns-duckdns

# DuckDNS token (dari .env)
DUCKDNS_TOKEN=$(grep NOS_DUCKDNS_TOKEN /var/www/nos/.env | cut -d= -f2)

# Request wildcard certificate
sudo certbot certonly \
    --dns-duckdns \
    --dns-duckdns-token="$DUCKDNS_TOKEN" \
    --dns-duckdns-propagation-seconds 60 \
    -d "$DOMAIN" \
    -d "*.$DOMAIN" \
    --email "$EMAIL" \
    --agree-tos \
    --non-interactive

# Update Nginx config
sudo sed -i "s|ssl_certificate .*;|ssl_certificate /etc/letsencrypt/live/$DOMAIN/fullchain.pem;|" /etc/nginx/sites-enabled/nos
sudo sed -i "s|ssl_certificate_key .*;|ssl_certificate_key /etc/letsencrypt/live/$DOMAIN/privkey.pem;|" /etc/nginx/sites-enabled/nos

# Test Nginx config
sudo nginx -t

# Reload Nginx
sudo systemctl reload nginx

# Setup auto-renewal
sudo certbot renew --dry-run

echo "✅ Wildcard SSL configured"

# Enable tenant provisioning
sed -i 's/NOS_TENANT_WILDCARD_READY=false/NOS_TENANT_WILDCARD_READY=true/' /var/www/nos/.env

echo "✅ Tenant provisioning enabled"
```

---

## Phase 5: CODE QUALITY & DOCUMENTATION (Month 4-5 — 80 jam)

### 5.1 Deobfuscation (40 jam — DELEGATED TO VENDOR)

**Issues:** CQM-001, GAP-004

**Action Plan:**
1. Identify vendor (cek invoice/purchase history untuk 63 obfuscated files)
2. Request unobfuscated source code (legitimate vendor pasti provide)
3. Jika vendor tidak kooperatif → evaluate replacement module
4. Document "black box modules" di security assessment
5. No new features that depend on obfuscated modules

**Timeline:** Depends on vendor response time (2-8 minggu).

---

### 5.2 API Documentation (20 jam)

**Issues:** DOC-001, GAP-011

```bash
# Install API doc generator
composer require --dev darkaonline/l5-swagger

# Generate OpenAPI spec from PHPDoc
php scripts/generate_api_docs.php
```

Example PHPDoc:

```php
/**
 * @OA\Get(
 *     path="/api/v1/master/students",
 *     tags={"Master Data"},
 *     summary="Get list of students",
 *     security={{"bearerAuth":{}}},
 *     @OA\Parameter(
 *         name="page",
 *         in="query",
 *         description="Page number",
 *         required=false,
 *         @OA\Schema(type="integer", default=1)
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Successful operation",
 *         @OA\JsonContent(
 *             @OA\Property(property="success", type="boolean", example=true),
 *             @OA\Property(property="data", type="array", @OA\Items(ref="#/components/schemas/Student"))
 *         )
 *     ),
 *     @OA\Response(response=401, description="Unauthorized"),
 *     @OA\Response(response=403, description="Feature not enabled")
 * )
 */
public function getStudents() {
    // Implementation
}
```

Host docs di: `https://nalarist-os.duckdns.org/api-docs`

---

### 5.3 Developer Onboarding Guide (8 jam)

**Issues:** DOC-002

```markdown
# docs/DEVELOPER_ONBOARDING.md

## Hari 1: Setup Lokal

### Prerequisites
- PHP 8.1+
- MySQL 8.0+
- Node.js 18+
- Composer
- Git

### Clone & Install
\`\`\`bash
git clone https://github.com/nalarist/nos.git
cd nos

# Backend dependencies
composer install

# Frontend dependencies
cd frontend && npm install
\`\`\`

### Database Setup
\`\`\`bash
# Create databases
mysql -u root -p < scripts/create_databases.sql

# Seed master data
php scripts/seed_master.php

# Provision test tenant
php scripts/provision_tenant.php --kode=test --nama="Test School"
\`\`\`

### Environment Config
\`\`\`bash
cp .env.example .env
# Edit .env dengan DB credentials

chmod 600 .env
\`\`\`

### Run Dev Server
\`\`\`bash
# Terminal 1: PHP development server
php -S localhost:8000 -t .

# Terminal 2: Vite dev server
cd frontend && npm run dev
\`\`\`

---

## Hari 2: Arsitektur & Konvensi

### Multi-Tenant Flow
[Diagram: HTTP Request → Tenant Resolution → Database Switch]

### Naming Conventions
- Controllers: `Api_v1_{module}.php`
- Models: `{Module}_model.php`
- Services: `{Module}_service.php`
- Database: `nos_t_{kode_sekolah}`

### Coding Standards
- PHP: PSR-12 (use `phpcbf` untuk auto-format)
- TypeScript: Prettier + ESLint
- Database: Snake_case untuk kolom, CamelCase untuk PHP

---

## Hari 3: Feature Development Workflow

### 1. Buat Branch
\`\`\`bash
git checkout -b feature/nama-fitur
\`\`\`

### 2. Write Tests First (TDD)
\`\`\`bash
# Create test file
vendor/bin/phpunit --generate-test application/controllers/Api_v1_new_feature.php
\`\`\`

### 3. Implement Feature
- Backend: Controller + Service + Model
- Frontend: Component + Hook + API client
- Multi-tenant: Always filter by `school_id`

### 4. Run Tests
\`\`\`bash
vendor/bin/phpunit tests/unit/
npm run test
\`\`\`

### 5. Code Review Checklist
- [ ] Tenant isolation verified
- [ ] Feature check implemented
- [ ] Tests cover happy path + edge cases
- [ ] Documentation updated
- [ ] No hardcoded school_id
- [ ] Error handling consistent

### 6. Deploy
\`\`\`bash
bash scripts/deploy.sh staging
\`\`\`

---

## Resources

- **Architecture Docs**: docs/ARCHITECTURE.md
- **API Docs**: https://nos.local/api-docs
- **Testing Guide**: docs/TESTING.md
- **Deployment Guide**: docs/DEPLOYMENT.md
- **Steering Rules**: .kiro/steering/
\`\`\`

---

### 5.4 Disaster Recovery Plan (4 jam)

**Issues:** DOC-003

```markdown
# docs/DISASTER_RECOVERY_PLAN.md

## Recovery Objectives

- **RTO (Recovery Time Objective)**: 4 hours
- **RPO (Recovery Point Objective)**: 24 hours (daily backup)

## Disaster Scenarios

### Scenario 1: Database Corruption

**Detection:**
- MySQL error: "Table is marked as crashed"
- Application errors: "Cannot read from table"

**Recovery Steps:**
1. Stop application:
   \`\`\`bash
   sudo systemctl stop php8.1-fpm nginx
   \`\`\`

2. Identify affected database:
   \`\`\`bash
   mysqlcheck --all-databases
   \`\`\`

3. Repair table:
   \`\`\`bash
   mysql -e "REPAIR TABLE nos_t_demo.siswa"
   \`\`\`

4. If repair fails → restore from backup:
   \`\`\`bash
   bash scripts/restore_tenant.sh demo /var/backups/nos/LATEST
   \`\`\`

5. Verify data integrity:
   \`\`\`bash
   mysql -e "SELECT COUNT(*) FROM nos_t_demo.siswa"
   \`\`\`

6. Restart services:
   \`\`\`bash
   sudo systemctl start php8.1-fpm nginx
   \`\`\`

**Expected Duration:** 30-60 minutes

---

### Scenario 2: Server Hardware Failure

**Recovery Steps:**
1. Provision new server (Ubuntu 22.04)
2. Install dependencies:
   \`\`\`bash
   bash scripts/install_dependencies.sh
   \`\`\`

3. Restore code from backup:
   \`\`\`bash
   scp -r backup-server:/var/backups/nos/LATEST /var/www/nos
   \`\`\`

4. Restore databases:
   \`\`\`bash
   bash scripts/restore_all_databases.sh /var/backups/nos/LATEST
   \`\`\`

5. Update DNS to new server IP

6. Configure SSL:
   \`\`\`bash
   bash scripts/setup_wildcard_ssl.sh
   \`\`\`

7. Smoke tests:
   \`\`\`bash
   bash tests/smoke/full_suite.sh
   \`\`\`

**Expected Duration:** 2-4 hours

---

## Contact List

| Role | Name | Phone | Email |
|------|------|-------|-------|
| Infrastructure Lead | [Name] | +62-xxx | infra@nalarist.id |
| Database Admin | [Name] | +62-xxx | dba@nalarist.id |
| Security Officer | [Name] | +62-xxx | security@nalarist.id |
| CEO/Decision Maker | [Name] | +62-xxx | ceo@nalarist.id |

---

## Post-Incident Review

Setelah recovery, lakukan:
1. Root cause analysis
2. Update DR plan dengan lessons learned
3. Test backup/restore procedure
4. Improve monitoring untuk deteksi dini
\`\`\`

---

### 5.5 Code Refactoring (8 jam — prioritas rendah)

**Issues:** CQM-003, CQM-005, UI-001

Fokus refactoring:
1. Split `Saas_backoffice_service.php` (5,432 lines) → 7 service classes
2. Split `SaasOwnerPage.tsx` (3,073 lines) → 7 feature components
3. Standardize button sizes di design system
4. Extract duplicate sendError pattern ke trait

**Timeline:** Dilakukan incremental, bukan big-bang refactor.

---

## Phase 6: OPTIMIZATION & POLISH (Month 6 — 40 jam)

### 6.1 Performance Optimization (16 jam)

**Issues:** PERF-001, PERF-002, DB-002

#### Database Indexes

```sql
-- Add composite indexes untuk query yang sering
ALTER TABLE siswa 
ADD INDEX idx_school_active (school_id, status_siswa);

ALTER TABLE presensi_siswa 
ADD INDEX idx_school_date (school_id, tanggal_presensi);

ALTER TABLE cbt_soal_siswa 
ADD INDEX idx_jadwal_siswa (id_jadwal, id_siswa);

ALTER TABLE rapor_nilai 
ADD INDEX idx_tp_smt_siswa (id_tp, id_smt, id_siswa);
```

#### Frontend Code Splitting

```tsx
// frontend/src/app/App.tsx

// Lazy load heavy modules
const SaasOwnerPage = lazy(() => import('./features/saasowner/SaasOwnerPage'));
const CbtCommandCenter = lazy(() => import('./features/cbt/CbtCommandCenter'));
const RaporMerdeka = lazy(() => import('./features/rapor/RaporMerdeka'));

// Route with Suspense
<Route path="/app/saasowner" element={
  <Suspense fallback={<LoadingSpinner />}>
    <SaasOwnerPage />
  </Suspense>
} />
```

#### PHP-FPM Tuning

```ini
# /etc/php/8.1/fpm/pool.d/www.conf

pm = dynamic
pm.max_children = 50
pm.start_servers = 10
pm.min_spare_servers = 5
pm.max_spare_servers = 20
pm.max_requests = 500

# OPcache
opcache.enable=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=20000
opcache.revalidate_freq=60
```

---

### 6.2 Frontend Accessibility (12 jam)

**Issues:** A11Y-001, A11Y-002, A11Y-003

```tsx
// Fix: Form error announcements

function FormField({ label, error, ...props }) {
  const errorId = `${props.id}-error`;
  
  return (
    <div>
      <label htmlFor={props.id}>{label}</label>
      
      <input 
        {...props}
        aria-invalid={!!error}
        aria-describedby={error ? errorId : undefined}
      />
      
      {error && (
        <div 
          id={errorId} 
          role="alert" 
          aria-live="polite"
          className="text-red-600"
        >
          {error}
        </div>
      )}
    </div>
  );
}
```

```tsx
// Fix: Keyboard navigation

function DataTable({ data, onRowClick }) {
  return (
    <table>
      <tbody>
        {data.map((row, idx) => (
          <tr 
            key={row.id}
            tabIndex={0}
            role="button"
            onClick={() => onRowClick(row)}
            onKeyDown={(e) => {
              if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                onRowClick(row);
              }
            }}
          >
            <td>{row.name}</td>
          </tr>
        ))}
      </tbody>
    </table>
  );
}
```

**Automated testing:**

```bash
npm install --save-dev @axe-core/react
```

```tsx
// tests/a11y/setup.ts
import { axe, toHaveNoViolations } from 'jest-axe';

expect.extend(toHaveNoViolations);

// tests/a11y/FormField.test.tsx
it('should have no accessibility violations', async () => {
  const { container } = render(<FormField label="Name" id="name" />);
  const results = await axe(container);
  expect(results).toHaveNoViolations();
});
```

---

### 6.3 Bundle Size Optimization (8 jam)

**Issues:** PERF-003

```bash
# Analyze bundle
cd frontend
npm run build -- --mode=analyze

# Expected output:
# index-*.js: 350KB (gzipped: ~110KB) ← target
# Current: 500KB (gzipped: ~130KB)
```

**Optimization strategies:**
1. Code splitting (sudah di phase 6.1)
2. Tree-shaking unused exports
3. Replace moment.js dengan date-fns (lighter)
4. Lazy load icons

```tsx
// Before: Import all icons
import { Icon1, Icon2, Icon3, ... } from 'lucide-react';

// After: Import only used icons
import { User } from 'lucide-react';
```

---

### 6.4 Error Message Standardization (4 jam)

**Issues:** DI-005, API-003

```php
// application/config/error_messages.php

return [
    // Authentication
    'AUTH_001' => 'Session expired. Please login again.',
    'AUTH_002' => 'Invalid credentials.',
    'AUTH_003' => 'Account suspended. Contact administrator.',
    
    // Feature access
    'FEAT_001' => 'This feature is not available in your current package.',
    'FEAT_002' => 'Trial period expired. Upgrade to continue.',
    
    // Business logic
    'BL_001' => 'Student already enrolled in this class.',
    'BL_002' => 'Exam has already started. Cannot modify.',
    
    // System
    'SYS_001' => 'Database connection failed. Please try again.',
    'SYS_002' => 'File upload failed. Check file size and format.',
];
```

**Usage:**

```php
// application/libraries/Api_v1_controller_trait.php

protected function sendError($code, $http_status = 400, $extra_data = []) {
    $this->load->config('error_messages');
    
    $message = $this->config->item($code) ?? 'An error occurred';
    
    $this->json_output([
        'success' => false,
        'error_code' => $code,
        'error_message' => $message,
        ...$extra_data
    ], $http_status);
}

// Usage:
$this->sendError('FEAT_001', 403);
```

---

## Implementation Tracking

### Progress Dashboard

```markdown
# IMPLEMENTATION_PROGRESS.md

## Week 1-2 (Phase 1 — Critical Security)
- [x] File permissions fixed (INF-001, INF-002, INF-003)
- [x] API keys moved to env (TPAI-001)
- [x] BYOK encryption (TPAI-002)
- [x] Feature check fixed (INCON-001)
- [x] Upload isolation (GAP-001)
- [x] SQL injection prevention (INCON-010, TWA-001)
- [x] Nginx hardening
- [x] DB connection pooling (INCON-005)

**Blockers:** None
**Next:** Phase 2 (Compliance & Testing)

---

## Week 3-4 (Phase 2 — Compliance & Testing)
- [x] DPO appointment (CL-001)
- [x] Privacy policy page (CL-002)
- [x] Data export API (CL-002)
- [ ] PSE registration (CL-006) — waiting approval
- [x] PHPUnit upgrade
- [x] 70 unit tests written
- [x] CI/CD pipeline
- [x] Schema versioning (DMIG-001)
- [x] Migration service (DMIG-002)

**Blockers:** PSE approval (2-4 weeks wait time)
**Next:** Phase 3 (Business Logic)

---

## Week 5-8 (Phase 3 — Business Logic)
- [ ] Race condition fixes (BL-001, BL-016)
- [ ] Financial integrity (BL-009, BL-010)
- [ ] HTML sanitization (BL-002)
- [ ] Rapor weight validation (BL-004)
- [ ] Audit logging (GAP-009)

**Progress:** 40% complete
**Blockers:** None
**Next:** Continue BL fixes

---

## Metrics

| Metric | Baseline (Week 0) | Current | Target |
|--------|------------------|---------|--------|
| **P0 Issues** | 31 | 15 ✅ | 0 |
| **Test Coverage** | 5.3% | 42% 📈 | 70% |
| **Unit Tests** | 0 | 70 📈 | 200+ |
| **Obfuscated Files** | 63 | 63 ⏳ | 0 |
| **Deployment Time** | 15 min | 8 min ✅ | 5 min |
| **Downtime per Deploy** | 3-7s | 0s ✅ | 0s |

---

## Risk Register

| Risk | Likelihood | Impact | Mitigation |
|------|------------|--------|------------|
| Deobfuscation vendor tidak kooperatif | Medium | High | Evaluate module replacement |
| PSE approval tertunda >8 minggu | Low | Medium | Continue operations, reapply |
| Test coverage target tidak tercapai | Medium | Medium | Extend Phase 2 timeline |
| Production bug dari fix Phase 1 | Low | High | Gradual rollout, monitoring |
\`\`\`

---

## Success Criteria

### Phase 1 (Week 1-2) ✅ DONE
- ✅ Zero P0 security vulnerabilities
- ✅ All file permissions secure
- ✅ Feature check vulnerability patched
- ✅ Deployment tested on staging

### Phase 2 (Week 3-4) 🔄 IN PROGRESS
- ✅ 70% test coverage for critical paths
- ✅ Schema versioning implemented
- ⏳ PSE registration (waiting)
- ✅ CI/CD pipeline running

### Phase 3 (Week 5-8)
- [ ] Zero P0/P1 business logic bugs
- [ ] Financial integrity verified
- [ ] Audit logging for all sensitive operations

### Phase 4 (Week 9-12)
- [ ] Zero manual deployments
- [ ] Real-time monitoring active
- [ ] Automated backups + monthly restore drill
- [ ] Wildcard SSL configured

### Phase 5 (Month 4-5)
- [ ] API documentation complete (526 endpoints)
- [ ] Developer onboarding guide
- [ ] DR plan documented and tested

### Phase 6 (Month 6)
- [ ] Bundle size <400KB
- [ ] DB query optimization complete
- [ ] WCAG 2.1 AA compliance

---

## Final Checklist (Before Go-Live)

### Security ✅
- [x] All P0 security issues closed
- [x] Penetration test passed
- [x] Credentials rotated
- [x] Encryption verified

### Compliance ⏳
- [x] UU PDP compliance (DPO, privacy policy)
- [ ] PSE registered (waiting approval)
- [ ] Tax integration ready (e-Faktur prepared)

### Infrastructure ✅
- [x] Monitoring active (Sentry + Monit)
- [x] Backups automated + tested
- [x] Deployment automated
- [x] Wildcard SSL configured

### Code Quality 📈
- [x] Test coverage >70% for critical
- [ ] Zero obfuscated files (vendor dependent)
- [x] API documented
- [x] DR plan ready

### Business Continuity ✅
- [x] RTO 4 hours verified
- [x] RPO 24 hours acceptable
- [x] Rollback procedure tested
- [x] Incident response plan ready

---

## Post-Launch (Month 7+)

### Continuous Improvement
1. **Monthly security audit** (automated vulnerability scanning)
2. **Quarterly penetration testing** (hire external auditor)
3. **Code quality metrics tracking** (SonarQube integration)
4. **Performance monitoring** (target: p95 latency <500ms)

### Technical Debt Management
- Allocate 20% sprint capacity untuk tech debt
- Prioritize deobfuscation jika vendor kooperatif
- Gradual CI3 → CI4 migration (evaluate Q2 2027)

### Team Growth
- Hire QA engineer (automated testing)
- Hire DevOps engineer (infrastructure scaling)
- Security training untuk semua developers

---

**Dokumen ini living document — update setiap minggu dengan progress aktual.**

