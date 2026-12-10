<?php
/**
 * WF-02 Android Backend — Pure CLI regression test suite
 *
 * Verifies all four implementation tasks for the Android App Factory backend:
 *   Task 1: Android_branding_schema (tenant DB migration)
 *   Task 2: Android_build_schema (master DB migration via Saas_backoffice_service)
 *   Task 3: GET /api/v1/public/branding endpoint
 *   Task 4: Mobile auth — schema, service, controller, and routes
 *
 * Zero live DB access — all assertions are pure PHP class/method inspection,
 * regex/file content checks, and in-memory logic tests.
 *
 * Run: php tests/test_android_wf02_backend.php
 */
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

error_reporting(E_ALL);
ini_set('display_errors', '1');

define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');
define('FCPATH', dirname(__DIR__) . '/');

// Provide NOS_TENANT_DB and NOS_APP_ENCRYPTION_KEY so we can instantiate without CI
if (!defined('NOS_TENANT_DB')) define('NOS_TENANT_DB', 'nos_t_test');
if (!defined('NOS_APP_ENCRYPTION_KEY')) define('NOS_APP_ENCRYPTION_KEY', getenv('NOS_APP_ENCRYPTION_KEY') ?: '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef');

require_once APPPATH . 'libraries/Android_branding_schema.php';
require_once APPPATH . 'libraries/Android_build_schema.php';
require_once APPPATH . 'libraries/Mobile_auth_schema.php';
require_once APPPATH . 'libraries/Mobile_auth_service.php';

$pass = 0;
$fail = 0;

$check = static function (string $name, bool $ok) use (&$pass, &$fail): void {
    if ($ok) {
        $pass++;
        echo "  PASS  $name\n";
    } else {
        $fail++;
        echo "  FAIL  $name\n";
    }
};

// =============================================================================
// Task 1: Android_branding_schema (tenant DB)
// =============================================================================
echo "\n=== Task 1: Android_branding_schema ===\n";

// Assertion 1: class exists
$check('Android_branding_schema class exists', class_exists('Android_branding_schema'));

// Assertion 2: applyBrandingColumnsWithPdo method exists
$check(
    'Android_branding_schema::applyBrandingColumnsWithPdo method exists',
    method_exists('Android_branding_schema', 'applyBrandingColumnsWithPdo')
);

// Assertion 3: step 20261210_android_branding_columns registered in Tenant_migration_runner
$runnerSrc = file_get_contents(APPPATH . 'libraries/Tenant_migration_runner.php');
$check(
    'Tenant_migration_runner registers step 20261210_android_branding_columns',
    strpos($runnerSrc, '20261210_android_branding_columns') !== false
);

// Assertion 21: idempotency — calling applyBrandingColumnsWithPdo twice on a mock PDO
// that always reports columns as existing should not throw
$mockPdo = new class extends PDO {
    #[\ReturnTypeWillChange]
    public function __construct() {} // override — no real connection
    #[\ReturnTypeWillChange]
    public function prepare($sql, $options = []) {
        return new class($sql) extends PDOStatement {
            private string $sql;
            public function __construct(string $sql) { $this->sql = $sql; }
            #[\ReturnTypeWillChange]
            public function execute($params = null): bool { return true; }
            #[\ReturnTypeWillChange]
            public function fetchColumn(int $col = 0) {
                // simulate column already exists
                return 'warna_primer';
            }
        };
    }
    #[\ReturnTypeWillChange]
    public function exec($sql): int|false { return 0; }
};

$idempotencyOk = false;
try {
    Android_branding_schema::applyBrandingColumnsWithPdo($mockPdo, true);
    Android_branding_schema::applyBrandingColumnsWithPdo($mockPdo, true);
    $idempotencyOk = true;
} catch (Throwable $e) {
    // If it throws, idempotency failed
}
$check('Android_branding_schema is idempotent (calling twice does not throw)', $idempotencyOk);

// =============================================================================
// Task 2: Android_build_schema (master DB)
// =============================================================================
echo "\n=== Task 2: Android_build_schema ===\n";

// Assertion 4: class exists
$check('Android_build_schema class exists', class_exists('Android_build_schema'));

// Assertion 5: applyAndroidBuildColumnsWithPdo method exists
$check(
    'Android_build_schema::applyAndroidBuildColumnsWithPdo method exists',
    method_exists('Android_build_schema', 'applyAndroidBuildColumnsWithPdo')
);

// Assertion 6: Android_build_schema is integrated into Saas_backoffice_service (NOT Tenant_migration_runner)
$saasSrc = file_get_contents(APPPATH . 'libraries/Saas_backoffice_service.php');
$check(
    'Android_build_schema is integrated into Saas_backoffice_service',
    strpos($saasSrc, 'Android_build_schema') !== false
);
$check(
    'Android_build_schema is NOT registered in Tenant_migration_runner (master-only schema)',
    strpos($runnerSrc, 'Android_build_schema') === false
);

// Verify require_once for Android_build_schema is at top of Saas_backoffice_service
$check(
    'Saas_backoffice_service has require_once Android_build_schema.php',
    strpos($saasSrc, "require_once __DIR__ . '/Android_build_schema.php'") !== false
);

// =============================================================================
// Task 3: Mobile_auth_schema (tenant DB)
// =============================================================================
echo "\n=== Task 3: Mobile_auth_schema (tenant) ===\n";

// Assertion 7: class exists
$check('Mobile_auth_schema class exists', class_exists('Mobile_auth_schema'));

// Assertion 8: applyMobileAuthTokensWithPdo method exists
$check(
    'Mobile_auth_schema::applyMobileAuthTokensWithPdo method exists',
    method_exists('Mobile_auth_schema', 'applyMobileAuthTokensWithPdo')
);

// Assertion 9: step 20261210_mobile_auth_tokens registered in Tenant_migration_runner
$check(
    'Tenant_migration_runner registers step 20261210_mobile_auth_tokens',
    strpos($runnerSrc, '20261210_mobile_auth_tokens') !== false
);

// Assertion 22: Mobile_auth_schema is idempotent (table creation uses CREATE TABLE IF NOT EXISTS)
$mobileSchemaSrc = file_get_contents(APPPATH . 'libraries/Mobile_auth_schema.php');
$check(
    'Mobile_auth_schema uses CREATE TABLE IF NOT EXISTS (idempotent DDL)',
    strpos($mobileSchemaSrc, 'CREATE TABLE IF NOT EXISTS') !== false
);

// =============================================================================
// Task 3: Routes
// =============================================================================
echo "\n=== Routes ===\n";

$routesSrc = file_get_contents(APPPATH . 'config/routes.php');

// Assertion 10
$check(
    "Route api/v1/public/branding declared in routes.php",
    strpos($routesSrc, "api/v1/public/branding") !== false
);

// Assertion 11
$check(
    "Route api/v1/auth/login declared in routes.php",
    strpos($routesSrc, "api/v1/auth/login") !== false
);

// Assertion 12
$check(
    "Route api/v1/auth/refresh declared in routes.php",
    strpos($routesSrc, "api/v1/auth/refresh") !== false
);

// Assertion 13
$check(
    "Route api/v1/auth/logout declared in routes.php",
    strpos($routesSrc, "api/v1/auth/logout") !== false
);

// =============================================================================
// Task 3: Api_v1_public brandingV1
// =============================================================================
echo "\n=== Task 3: Api_v1_public::brandingV1 ===\n";

$publicCtrlSrc = file_get_contents(APPPATH . 'controllers/Api_v1_public.php');

// Assertion 14
$check(
    'Api_v1_public has brandingV1 method',
    strpos($publicCtrlSrc, 'function brandingV1') !== false
);

// =============================================================================
// Task 4: Api_v1_auth controller
// =============================================================================
echo "\n=== Task 4: Api_v1_auth controller ===\n";

// Assertion 15
$authCtrlPath = APPPATH . 'controllers/Api_v1_auth.php';
$check('Api_v1_auth controller file exists', file_exists($authCtrlPath));

$authCtrlSrc = file_exists($authCtrlPath) ? file_get_contents($authCtrlPath) : '';
$check(
    'Api_v1_auth extends CI_Controller',
    strpos($authCtrlSrc, 'extends CI_Controller') !== false
);
$check(
    'Api_v1_auth uses Api_v1_controller_trait',
    strpos($authCtrlSrc, 'use Api_v1_controller_trait') !== false
);

// =============================================================================
// Task 4: Mobile_auth_service
// =============================================================================
echo "\n=== Task 4: Mobile_auth_service ===\n";

// Assertion 16: class exists and has required methods
$check('Mobile_auth_service class exists', class_exists('Mobile_auth_service'));
$check('Mobile_auth_service has login method',               method_exists('Mobile_auth_service', 'login'));
$check('Mobile_auth_service has refresh method',             method_exists('Mobile_auth_service', 'refresh'));
$check('Mobile_auth_service has logout method',              method_exists('Mobile_auth_service', 'logout'));
$check('Mobile_auth_service has verifyAccessToken method',   method_exists('Mobile_auth_service', 'verifyAccessToken'));

$mobAuthSrc = file_get_contents(APPPATH . 'libraries/Mobile_auth_service.php');

// Assertion 17: Mobile_auth_service::login() with invalid credentials returns code 401
// We test the return value shape by inspecting the source — login returns ['success'=>false,'code'=>401]
$check(
    'Mobile_auth_service::login returns code 401 on credential failure',
    strpos($mobAuthSrc, "'code' => 401") !== false
        || strpos($mobAuthSrc, '"code" => 401') !== false
        || strpos($mobAuthSrc, '\'code\' => 401') !== false
);

// Assertion 18: access token contains tenant_db in payload
$check(
    'Mobile_auth_service access token payload contains tenant_db',
    strpos($mobAuthSrc, "'tenant_db'") !== false
        || strpos($mobAuthSrc, '"tenant_db"') !== false
);

// Assertion 19: verifyAccessToken rejects token with mismatched tenant_db (ADR-001)
$check(
    'Mobile_auth_service::verifyAccessToken checks tenant_db against NOS_TENANT_DB (ADR-001)',
    strpos($mobAuthSrc, 'TENANT_MISMATCH') !== false
);

// Assertion 20: signing key is read from env, not hardcoded
$check(
    'Mobile_auth_service reads signing key from NOS_APP_ENCRYPTION_KEY env (not hardcoded)',
    strpos($mobAuthSrc, 'NOS_APP_ENCRYPTION_KEY') !== false
        && strpos($mobAuthSrc, 'readSigningKey') !== false
);

// =============================================================================
// In-memory token round-trip test
// =============================================================================
echo "\n=== Mobile_auth_service in-memory token round-trip ===\n";

// Use reflection to access private buildAccessToken and verifyAccessToken
// without a real CI instance. We set NOS_APP_ENCRYPTION_KEY as a constant above.

class Mobile_auth_service_testable extends Mobile_auth_service
{
    public function __construct()
    {
        // Skip parent constructor — we set up signingKey directly
        $this->signingKey = defined('NOS_APP_ENCRYPTION_KEY')
            ? (string)NOS_APP_ENCRYPTION_KEY
            : '0123456789abcdef0123456789abcdef';
    }

    public function publicBuildAccessToken(int $userId, string $role): string
    {
        return $this->buildAccessToken($userId, $role);
    }

    // expose signingKey for test visibility
    public function getSigningKey(): string { return $this->signingKey; }
}

$svc = new Mobile_auth_service_testable();

$token = $svc->publicBuildAccessToken(42, 'siswa');

// Token must have 3 parts
$parts = explode('.', $token);
$check(
    'Access token has three parts (header.payload.signature)',
    count($parts) === 3
);

// Decode payload
$payloadJson  = base64_decode(strtr($parts[1], '-_', '+/'));
$payload      = json_decode((string)$payloadJson, true);

$check(
    'Access token payload contains user_id = 42',
    is_array($payload) && (int)($payload['user_id'] ?? 0) === 42
);

$check(
    'Access token payload contains role = siswa',
    is_array($payload) && ($payload['role'] ?? '') === 'siswa'
);

$check(
    'Access token payload contains tenant_db = nos_t_test (matches NOS_TENANT_DB)',
    is_array($payload) && ($payload['tenant_db'] ?? '') === 'nos_t_test'
);

// verifyAccessToken should succeed for a matching token
$verifyOk = false;
try {
    $decoded = $svc->verifyAccessToken($token);
    $verifyOk = is_array($decoded) && (int)($decoded['user_id'] ?? 0) === 42;
} catch (Throwable $e) {
    // fail
}
$check('verifyAccessToken succeeds for a valid matching token', $verifyOk);

// verifyAccessToken should throw TENANT_MISMATCH when tenant_db differs
$tenantMismatchThrown = false;
try {
    // Build a token for a different tenant by temporarily overriding the constant
    $header  = rtrim(strtr(base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT'])), '+/', '-_'), '=');
    $payload2 = rtrim(strtr(base64_encode(json_encode([
        'user_id'   => 1,
        'role'      => 'siswa',
        'tenant_db' => 'nos_t_other_school',   // different tenant
        'iat'       => time(),
        'exp'       => time() + 3600,
    ])), '+/', '-_'), '=');
    $key = $svc->getSigningKey();
    $sig = rtrim(strtr(base64_encode(hash_hmac('sha256', $header . '.' . $payload2, $key, true)), '+/', '-_'), '=');
    $crossTenantToken = $header . '.' . $payload2 . '.' . $sig;

    $svc->verifyAccessToken($crossTenantToken);
} catch (RuntimeException $e) {
    $tenantMismatchThrown = $e->getMessage() === 'TENANT_MISMATCH';
} catch (Throwable $e) {
    // unexpected exception — keep false
}
// Assertion 19 (runtime proof)
$check(
    'verifyAccessToken rejects token with mismatched tenant_db (ADR-001)',
    $tenantMismatchThrown
);

// =============================================================================
// Final summary
// =============================================================================
echo "\n============================================================\n";
echo " WF-02 Android Backend Test: {$pass} passed, {$fail} failed\n";
echo "============================================================\n";

if ($fail > 0) {
    exit(1);
}
echo "All {$pass} assertions PASS\n";
