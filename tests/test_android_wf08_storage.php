<?php
/**
 * WF-08 Android APK Signing, Artifact Storage & Download Security — Pure CLI regression test suite
 *
 * Verifies all implementation tasks for WF-08:
 *   Task 1: R2_storage_service.php (pre-signed URL generation, path validation)
 *   Task 2: androidBuildStatus updated to use R2_storage_service
 *   Task 3: Android_build_job_service (listExpiredBuilds, markArtifactDeleted)
 *   Task 4: upload_apk_to_r2.py hardening (SHA-256, head_object, retry)
 *   Task 5: androidBuildCallback updated to store SHA-256 checksums
 *
 * Zero live DB access — all assertions use pure PHP logic, reflection, and file/regex checks.
 *
 * Run: php tests/test_android_wf08_storage.php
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
// Task 1: R2_storage_service.php — file existence and method presence
// =============================================================================
echo "\n=== Task 1: R2_storage_service.php ===\n";

// Assertion 1: File exists
$r2ServiceFile = APPPATH . 'libraries/R2_storage_service.php';
$check('R2_storage_service.php exists', file_exists($r2ServiceFile));

// Assertion 2: Can be required (source-level parse check)
$r2RequireOk = false;
try {
    if (!class_exists('R2_storage_service', false)) {
        require_once $r2ServiceFile;
    }
    $r2RequireOk = class_exists('R2_storage_service', false);
} catch (Throwable $e) {
    // ignore constructor issues for parse check
    $r2RequireOk = class_exists('R2_storage_service', false);
}
$check('R2_storage_service.php requires without error', $r2RequireOk);

// Assertion 3: isConfigured() method exists
$check('R2_storage_service::isConfigured() exists', method_exists('R2_storage_service', 'isConfigured'));

// Assertion 4: generatePresignedUrl() method exists
$check('R2_storage_service::generatePresignedUrl() exists', method_exists('R2_storage_service', 'generatePresignedUrl'));

// Assertion 5: validateObjectKey() method exists
$check('R2_storage_service::validateObjectKey() exists', method_exists('R2_storage_service', 'validateObjectKey'));

// Assertion 6: getDownloadUrls() method exists
$check('R2_storage_service::getDownloadUrls() exists', method_exists('R2_storage_service', 'getDownloadUrls'));

// =============================================================================
// Task 1a: R2_storage_service::isConfigured() — test when all env vars are set
// =============================================================================
echo "\n=== Task 1a: isConfigured() logic ===\n";

// Mock env vars for test
$originalEnv = [];
$envKeys = ['R2_ACCOUNT_ID', 'R2_ACCESS_KEY_ID', 'R2_SECRET_ACCESS_KEY', 'R2_BUCKET_NAME', 'R2_ENDPOINT'];
foreach ($envKeys as $key) {
    $originalEnv[$key] = getenv($key);
}

// Assertion 7: isConfigured() returns true when all env vars present
putenv('R2_ACCOUNT_ID=test_account');
putenv('R2_ACCESS_KEY_ID=test_key');
putenv('R2_SECRET_ACCESS_KEY=test_secret');
putenv('R2_BUCKET_NAME=test_bucket');
putenv('R2_ENDPOINT=https://test.r2.cloudflarestorage.com');

$service = new R2_storage_service();
$check('isConfigured() → true when all env vars set', $service->isConfigured() === true);

// Assertion 8: isConfigured() returns false when one env var missing
putenv('R2_ACCESS_KEY_ID=');
$service2 = new R2_storage_service();
$check('isConfigured() → false when one env var empty', $service2->isConfigured() === false);

// Restore env vars
foreach ($originalEnv as $k => $v) {
    if ($v === false) {
        putenv($k);
    } else {
        putenv("$k=$v");
    }
}

// =============================================================================
// Task 1b: validateObjectKey() — test valid and invalid keys
// =============================================================================
echo "\n=== Task 1b: validateObjectKey() logic ===\n";

// Re-mock env vars so constructor doesn't throw
putenv('R2_ACCOUNT_ID=test_account');
putenv('R2_ACCESS_KEY_ID=test_key');
putenv('R2_SECRET_ACCESS_KEY=test_secret');
putenv('R2_BUCKET_NAME=test_bucket');
putenv('R2_ENDPOINT=https://test.r2.cloudflarestorage.com');
$service3 = new R2_storage_service();

// Assertion 9: Valid key with lowercase tenant → true
$validKey = 'builds/mabojongjati/siswa/1.0.0/nos-siswa-mabojongjati-1.0.0.apk';
$check('validateObjectKey(valid key) → true', $service3->validateObjectKey($validKey) === true);

// Assertion 10: Path traversal "../" → false
$check('validateObjectKey("../../../etc/passwd") → false', $service3->validateObjectKey('../../../etc/passwd') === false);

// Assertion 11: Path traversal "../../" in middle → false
$check('validateObjectKey("builds/../../secret") → false', $service3->validateObjectKey('builds/../../secret') === false);

// Assertion 12: Empty string → false
$check('validateObjectKey("") → false', $service3->validateObjectKey('') === false);

// Assertion 13: Uppercase tenant code → false (regex allows only lowercase)
$upperKey = 'builds/UPPER/siswa/1.0.0/nos-siswa-UPPER-1.0.0.apk';
$check('validateObjectKey(uppercase tenant) → false', $service3->validateObjectKey($upperKey) === false);

// Assertion 14: Double slash "//" → false
$doubleSlash = 'builds//mabojongjati/siswa/1.0.0/nos-siswa-mabojongjati-1.0.0.apk';
$check('validateObjectKey(double slash) → false', $service3->validateObjectKey($doubleSlash) === false);

// Assertion 15: Leading slash → false
$leadingSlash = '/builds/mabojongjati/siswa/1.0.0/nos-siswa-mabojongjati-1.0.0.apk';
$check('validateObjectKey(leading slash) → false', $service3->validateObjectKey($leadingSlash) === false);

// =============================================================================
// Task 1c: generatePresignedUrl() — test URL structure
// =============================================================================
echo "\n=== Task 1c: generatePresignedUrl() URL structure ===\n";

// Assertion 16: generatePresignedUrl returns a string containing "X-Amz-Signature"
try {
    $presignedUrl = $service3->generatePresignedUrl($validKey, 900);
    $check('generatePresignedUrl() contains X-Amz-Signature', strpos($presignedUrl, 'X-Amz-Signature=') !== false);
} catch (Throwable $e) {
    $check('generatePresignedUrl() contains X-Amz-Signature', false);
}

// Assertion 17: generatePresignedUrl returns a string containing "X-Amz-Expires=900"
try {
    $presignedUrl2 = $service3->generatePresignedUrl($validKey, 900);
    $check('generatePresignedUrl() contains X-Amz-Expires=900', strpos($presignedUrl2, 'X-Amz-Expires=900') !== false);
} catch (Throwable $e) {
    $check('generatePresignedUrl() contains X-Amz-Expires=900', false);
}

// =============================================================================
// Task 1d: getDownloadUrls() — returns array with 3 role keys
// =============================================================================
echo "\n=== Task 1d: getDownloadUrls() structure ===\n";

// Assertion 18: getDownloadUrls returns array with keys siswa, guru, orangtua
try {
    $urls = $service3->getDownloadUrls('mabojongjati', '1.0.0');
    $hasAllKeys = isset($urls['siswa'], $urls['guru'], $urls['orangtua']);
    $check('getDownloadUrls() returns array with siswa/guru/orangtua keys', $hasAllKeys);
} catch (Throwable $e) {
    $check('getDownloadUrls() returns array with siswa/guru/orangtua keys', false);
}

// Restore env vars
foreach ($originalEnv as $k => $v) {
    if ($v === false) {
        putenv($k);
    } else {
        putenv("$k=$v");
    }
}

// =============================================================================
// Task 2: Api_v1_saasowner::androidBuildStatus() uses R2_storage_service
// =============================================================================
echo "\n=== Task 2: androidBuildStatus() integration ===\n";

$saasownerFile = APPPATH . 'controllers/Api_v1_saasowner.php';
$saasownerSource = file_get_contents($saasownerFile);

// Assertion 19: Api_v1_saasowner.php requires R2_storage_service
$check('Api_v1_saasowner.php requires R2_storage_service', strpos($saasownerSource, "require_once __DIR__ . '/../libraries/R2_storage_service.php") !== false);

// Assertion 20: androidBuildStatus uses "new R2_storage_service()"
$check('androidBuildStatus() uses new R2_storage_service()', strpos($saasownerSource, 'new R2_storage_service()') !== false);

// Assertion 21: androidBuildStatus includes download_expires_at in response
$check('androidBuildStatus() includes download_expires_at', strpos($saasownerSource, 'download_expires_at') !== false);

// Assertion 22: Old generateR2PresignedUrl method removed from controller
$check('Old generateR2PresignedUrl() removed from controller', strpos($saasownerSource, 'private function generateR2PresignedUrl(') === false);

// =============================================================================
// Task 3: Android_build_job_service — retention methods
// =============================================================================
echo "\n=== Task 3: Android_build_job_service retention methods ===\n";

$jobServiceFile = APPPATH . 'libraries/Android_build_job_service.php';
$jobServiceSource = file_get_contents($jobServiceFile);

// Assertion 23: listExpiredBuilds() method exists
$check('Android_build_job_service has listExpiredBuilds() method', strpos($jobServiceSource, 'public function listExpiredBuilds(') !== false);

// Assertion 24: markArtifactDeleted() method exists
$check('Android_build_job_service has markArtifactDeleted() method', strpos($jobServiceSource, 'public function markArtifactDeleted(') !== false);

// Assertion 25: listExpiredBuilds() returns array type-hint in docblock or return type
$hasArrayReturn = (strpos($jobServiceSource, 'listExpiredBuilds(int $retentionDays = 90): array') !== false);
$check('listExpiredBuilds() returns array', $hasArrayReturn);

// Assertion 26: ENUM definition includes "artifact_deleted"
$check('android_build_status ENUM includes artifact_deleted', strpos($jobServiceSource, "artifact_deleted") !== false);

// =============================================================================
// Task 4: upload_apk_to_r2.py hardening
// =============================================================================
echo "\n=== Task 4: upload_apk_to_r2.py hardening ===\n";

$uploadScript = dirname(__DIR__) . '/.github/scripts/upload_apk_to_r2.py';
$uploadSource = file_get_contents($uploadScript);

// Assertion 27: Script imports hashlib
$check('upload_apk_to_r2.py imports hashlib', strpos($uploadSource, 'import hashlib') !== false);

// Assertion 28: Script prints APK_SHA256_{ROLE_UPPER}=
$check('upload_apk_to_r2.py prints APK_SHA256_', strpos($uploadSource, 'APK_SHA256_') !== false);

// Assertion 29: Script calls head_object for verification
$check('upload_apk_to_r2.py calls head_object', strpos($uploadSource, 'head_object') !== false);

// Assertion 30: Script implements retry logic
$check('upload_apk_to_r2.py implements retry (max_attempts)', strpos($uploadSource, 'max_attempts') !== false);

// Assertion 31: Script implements exponential backoff
$check('upload_apk_to_r2.py implements exponential backoff (time.sleep)', strpos($uploadSource, 'time.sleep') !== false);

// =============================================================================
// Task 5: androidBuildCallback() stores SHA-256
// =============================================================================
echo "\n=== Task 5: androidBuildCallback() SHA-256 storage ===\n";

$publicFile = APPPATH . 'controllers/Api_v1_public.php';
$publicSource = file_get_contents($publicFile);

// Assertion 32: Callback extracts apk_sha256_siswa
$check('androidBuildCallback() extracts apk_sha256_siswa', strpos($publicSource, "apk_sha256_siswa") !== false);

// Assertion 33: Callback extracts apk_sha256_guru
$check('androidBuildCallback() extracts apk_sha256_guru', strpos($publicSource, "apk_sha256_guru") !== false);

// Assertion 34: Callback extracts apk_sha256_orangtua
$check('androidBuildCallback() extracts apk_sha256_orangtua', strpos($publicSource, "apk_sha256_orangtua") !== false);

// Assertion 35: Callback validates SHA-256 format (64 hex chars)
$check('androidBuildCallback() validates SHA-256 format (preg_match)', strpos($publicSource, "preg_match('/^[0-9a-f]{64}$/") !== false);

// Assertion 36: Android_build_schema.php includes apk_sha256_* columns
$schemaFile = APPPATH . 'libraries/Android_build_schema.php';
$schemaSource = file_get_contents($schemaFile);
$check('Android_build_schema.php has apk_sha256_siswa column', strpos($schemaSource, "apk_sha256_siswa") !== false);

// Assertion 37: Android_build_schema.php has apk_sha256_guru column
$check('Android_build_schema.php has apk_sha256_guru column', strpos($schemaSource, "apk_sha256_guru") !== false);

// Assertion 38: Android_build_schema.php has apk_sha256_orangtua column
$check('Android_build_schema.php has apk_sha256_orangtua column', strpos($schemaSource, "apk_sha256_orangtua") !== false);

// Assertion 39: Saas_backoffice_service bumps schema version to 17
$saasBackofficeFile = APPPATH . 'libraries/Saas_backoffice_service.php';
$saasBackofficeSource = file_get_contents($saasBackofficeFile);
$check('Saas_backoffice_service bumps schema to v17', strpos($saasBackofficeSource, "'version'    => 17") !== false);

// Assertion 40: ENUM in Android_build_schema.php includes artifact_deleted
$check('Android_build_schema.php ENUM includes artifact_deleted', strpos($schemaSource, "artifact_deleted") !== false);

// =============================================================================
// Summary
// =============================================================================
echo "\n============================================================\n";
echo "WF-08 Android Storage & Security Test Results:\n";
echo "  Passed: $pass\n";
echo "  Failed: $fail\n";
echo "============================================================\n";

exit($fail > 0 ? 1 : 0);
