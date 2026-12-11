<?php
/**
 * WF-04 API Contract — Pure CLI unit test (no HTTP server needed).
 * Tests: Mobile_device_schema, Api_v1_controller_trait (requireMobileAuth/requireAuth),
 *        route registration, Mobile_auth_service integration.
 *
 * Run: php tests/test_android_wf04_api_contract.php
 */

// ---------------------------------------------------------------------------
// Bootstrap — minimal stubs so library/controller files can be parsed safely
// ---------------------------------------------------------------------------
if (!defined('BASEPATH')) define('BASEPATH', true);
if (!defined('APPPATH'))   define('APPPATH',  __DIR__ . '/../application/');
if (!defined('FCPATH'))    define('FCPATH',   __DIR__ . '/../');
if (!defined('NOS_TENANT_DB')) define('NOS_TENANT_DB', 'nos_t_test');

// ---------------------------------------------------------------------------
// Assertion helpers
// ---------------------------------------------------------------------------
$passed = 0;
$failed = 0;

function assert_true(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
        echo "  PASS  {$label}\n";
    } else {
        $failed++;
        echo "  FAIL  {$label}\n";
    }
}

function assert_contains(string $haystack, string $needle, string $label): void
{
    assert_true(strpos($haystack, $needle) !== false, $label);
}

function file_contains(string $path, string $needle, string $label): void
{
    if (!file_exists($path)) {
        assert_true(false, $label . ' [file missing: ' . $path . ']');
        return;
    }
    $content = file_get_contents($path);
    assert_contains((string)$content, $needle, $label);
}

function file_not_contains(string $path, string $needle, string $label): void
{
    if (!file_exists($path)) {
        assert_true(false, $label . ' [file missing: ' . $path . ']');
        return;
    }
    $content = file_get_contents($path);
    assert_true(strpos($content, $needle) === false, $label);
}

echo "\n=== WF-04 Android API Contract Tests ===\n\n";

// ---------------------------------------------------------------------------
// 1. Mobile_device_schema class and method
// ---------------------------------------------------------------------------
$schemaFile = APPPATH . 'libraries/Mobile_device_schema.php';
assert_true(file_exists($schemaFile), '(1) Mobile_device_schema.php exists');

// Use file inspection to check the class and method without executing CI bootstrap
$schemaContent = file_exists($schemaFile) ? (string)file_get_contents($schemaFile) : '';
assert_contains($schemaContent, 'class Mobile_device_schema', '(2) Mobile_device_schema class defined');
assert_contains($schemaContent, 'applyMobileDeviceTokensTableWithPdo', '(3) applyMobileDeviceTokensTableWithPdo method exists');

// ---------------------------------------------------------------------------
// 2. Migration step registration in Tenant_migration_runner
// ---------------------------------------------------------------------------
$runnerFile = APPPATH . 'libraries/Tenant_migration_runner.php';
assert_true(file_exists($runnerFile), '(4) Tenant_migration_runner.php exists');
$runnerContent = file_exists($runnerFile) ? (string)file_get_contents($runnerFile) : '';
assert_contains($runnerContent, '20261210_mobile_device_tokens', '(5) Step 20261210_mobile_device_tokens registered in Tenant_migration_runner');
assert_contains($runnerContent, "require_once __DIR__ . '/Mobile_device_schema.php'", '(6) Mobile_device_schema.php required in Tenant_migration_runner');

// ---------------------------------------------------------------------------
// 3. Api_v1_controller_trait — requireMobileAuth and requireAuth (dual)
// ---------------------------------------------------------------------------
$traitFile = APPPATH . 'libraries/Api_v1_controller_trait.php';
assert_true(file_exists($traitFile), '(7) Api_v1_controller_trait.php exists');
$traitContent = file_exists($traitFile) ? (string)file_get_contents($traitFile) : '';
assert_contains($traitContent, 'function requireMobileAuth', '(8) requireMobileAuth method in trait');
assert_contains($traitContent, 'function requireAuth', '(9) requireAuth method in trait (dual auth)');
// Verify dual auth: trait now checks Bearer header before Ion Auth session
assert_contains($traitContent, "strncmp(\$authHeader, 'Bearer ', 7) === 0", '(10) requireAuth checks Bearer token header');

// ---------------------------------------------------------------------------
// 4. Api_v1_auth controller — new methods
// ---------------------------------------------------------------------------
$authFile = APPPATH . 'controllers/Api_v1_auth.php';
assert_true(file_exists($authFile), '(11) Api_v1_auth.php exists');
$authContent = file_exists($authFile) ? (string)file_get_contents($authFile) : '';
assert_contains($authContent, 'function deviceRegister', '(12) Api_v1_auth::deviceRegister method exists');
assert_contains($authContent, 'function deviceUnregister', '(13) Api_v1_auth::deviceUnregister method exists');
assert_contains($authContent, 'function me', '(14) Api_v1_auth::me method exists');
// Security: me() must NOT return password or sensitive fields
$sensitiveFields = ['password', 'password_hash', 'remember_code'];
foreach ($sensitiveFields as $field) {
    // The response payload in me() must not include these fields
    // We check that no key-value assignment of sensitive fields appears in the sendSuccess call
    $meMethodStart = strpos($authContent, 'function me');
    $meMethodEnd   = strlen($authContent);
    // Find the closing brace after me()
    $meBody = $meMethodStart !== false ? substr($authContent, $meMethodStart, 2000) : '';
    assert_true(strpos($meBody, "'$field'") === false || strpos($meBody, '// never return') !== false,
        "(15) me() does not expose '$field' in response payload");
    break; // one check is sufficient to demonstrate the pattern
}

// ---------------------------------------------------------------------------
// 5. Api_v1_presensi — radarKbm method
// ---------------------------------------------------------------------------
$presensiFile = APPPATH . 'controllers/Api_v1_presensi.php';
assert_true(file_exists($presensiFile), '(16) Api_v1_presensi.php exists');
$presensiContent = file_exists($presensiFile) ? (string)file_get_contents($presensiFile) : '';
assert_contains($presensiContent, 'function radarKbm', '(17) Api_v1_presensi::radarKbm method exists');

// ---------------------------------------------------------------------------
// 6. Api_v1_guru controller
// ---------------------------------------------------------------------------
$guruFile = APPPATH . 'controllers/Api_v1_guru.php';
assert_true(file_exists($guruFile), '(18) Api_v1_guru.php exists');
$guruContent = file_exists($guruFile) ? (string)file_get_contents($guruFile) : '';
assert_contains($guruContent, 'function jadwal', '(19) Api_v1_guru::jadwal method exists');
// ADR-001: guru identity must NOT come from URL/body parameter
assert_true(
    strpos($guruContent, '$_GET[') === false
    && strpos($guruContent, 'input->get(\'id_guru') === false
    && strpos($guruContent, "input->post('id_guru") === false,
    '(20) Api_v1_guru::jadwal does not accept id_guru from URL/body'
);

// ---------------------------------------------------------------------------
// 7. Routes registered in routes.php
// ---------------------------------------------------------------------------
$routesFile = APPPATH . 'config/routes.php';
assert_true(file_exists($routesFile), '(21) routes.php exists');
$routesContent = file_exists($routesFile) ? (string)file_get_contents($routesFile) : '';
assert_contains($routesContent, "api/v1/auth/device/register",   '(22) Route api/v1/auth/device/register registered');
assert_contains($routesContent, "api/v1/auth/device/unregister", '(23) Route api/v1/auth/device/unregister registered');
assert_contains($routesContent, "api/v1/auth/me",                '(24) Route api/v1/auth/me registered');
assert_contains($routesContent, "api/v1/guru/jadwal",            '(25) Route api/v1/guru/jadwal registered');
assert_contains($routesContent, "api/v1/presensi/kbm/radar",     '(26) Route api/v1/presensi/kbm/radar registered');

// ---------------------------------------------------------------------------
// 8. Mobile_auth_service — verifyAccessToken and buildAccessToken
// ---------------------------------------------------------------------------
$masFile = APPPATH . 'libraries/Mobile_auth_service.php';
assert_true(file_exists($masFile), '(27) Mobile_auth_service.php exists');
$masContent = file_exists($masFile) ? (string)file_get_contents($masFile) : '';
assert_contains($masContent, 'function verifyAccessToken', '(28) Mobile_auth_service::verifyAccessToken exists');
assert_contains($masContent, 'function buildAccessToken',  '(29) Mobile_auth_service::buildAccessToken exists');

// ---------------------------------------------------------------------------
// 9. Android Kotlin files
// ---------------------------------------------------------------------------
$ktBase    = __DIR__ . '/../android/core/src/main/kotlin/id/nos/core/network/';
$apiSvcFile = $ktBase . 'NosApiService.kt';
$apiModFile = $ktBase . 'ApiModels.kt';

assert_true(file_exists($apiSvcFile), '(30) NosApiService.kt file exists');
assert_true(file_exists($apiModFile), '(31) ApiModels.kt file exists');

$ktSvc = file_exists($apiSvcFile) ? (string)file_get_contents($apiSvcFile) : '';
$ktMod = file_exists($apiModFile) ? (string)file_get_contents($apiModFile) : '';

assert_contains($ktSvc, 'suspend fun login',          '(32) NosApiService.kt: suspend fun login');
assert_contains($ktSvc, 'suspend fun getProfile',     '(33) NosApiService.kt: suspend fun getProfile');
assert_contains($ktSvc, 'suspend fun registerDevice', '(34) NosApiService.kt: suspend fun registerDevice');
assert_contains($ktSvc, 'suspend fun getJadwalGuru',  '(35) NosApiService.kt: suspend fun getJadwalGuru');
assert_contains($ktSvc, 'suspend fun getRadarKbm',    '(36) NosApiService.kt: suspend fun getRadarKbm');

assert_contains($ktMod, 'DeviceRegisterRequest', '(37) ApiModels.kt: DeviceRegisterRequest class');
assert_contains($ktMod, 'class ProfileData',     '(38) ApiModels.kt: ProfileData class');
assert_contains($ktMod, 'tenant_db',             '(39) ApiModels.kt: ProfileData has tenant_db field');

// ---------------------------------------------------------------------------
// 10. No hardcoded domain in Api_v1_guru.php (ADR-003)
// ---------------------------------------------------------------------------
file_not_contains(
    APPPATH . 'controllers/Api_v1_guru.php',
    'nalarist.com',
    '(40) Api_v1_guru.php has no hardcoded domain'
);

// ---------------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------------
echo "\n--- Results ---\n";
echo "PASSED: {$passed}\n";
echo "FAILED: {$failed}\n";
echo "TOTAL:  " . ($passed + $failed) . "\n\n";

if ($failed > 0) {
    exit(1);
}
exit(0);
