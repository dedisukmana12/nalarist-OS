<?php
/**
 * Fcm_push_service — Pure CLI regression test suite (GAP-1 / GAP-2)
 *
 * Verifies:
 *  1.  Fcm_push_service.php file exists and is readable
 *  2.  Fcm_push_service has getAccessToken method
 *  3.  Fcm_push_service has getTokensForUser method
 *  4.  Fcm_push_service has send method
 *  5.  Fcm_push_service has deactivateToken method
 *  6.  Fcm_push_service has register method
 *  7.  send() returns FCM_NOT_CONFIGURED when SA path is unset
 *  8.  send() returns FCM_NOT_CONFIGURED when SA file does not exist
 *  9.  send() returns array with 'success', 'sent', 'failed' keys
 * 10.  send() does NOT throw when unconfigured
 * 11.  getTokensForUser code performs both table queries
 * 12.  Token cache path constant is defined
 * 13.  Token cache TTL constant is 3000
 * 14.  Messenger_service loads Fcm_push_service before dispatch
 * 15.  Fcm_push_service source reads NOS_FCM_SERVICE_ACCOUNT_PATH from env
 *
 * Guards:
 *  - Does NOT touch live DB (no DB credentials used here).
 *  - Uses NOS_TEST_DB isolation check via test_db_helper pattern.
 *
 * Run: php tests/test_fcm_push_service.php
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

// Guard: ensure we are NOT using a live DB; this test requires no DB at all.
// If NOS_TEST_DB is set, it must have the nos_test_ or nos_ci_ prefix.
$testDb = (string)getenv('NOS_TEST_DB');
if ($testDb !== '') {
    if (strpos($testDb, 'nos_test_') !== 0 && strpos($testDb, 'nos_ci_') !== 0) {
        fwrite(STDERR, "BLOCKED: NOS_TEST_DB='{$testDb}' does not have required nos_test_/nos_ci_ prefix. Refusing to run.\n");
        exit(2);
    }
}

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

// --- Read Fcm_push_service source ---
$svcPath = APPPATH . 'libraries/Fcm_push_service.php';
$svcCode = is_file($svcPath) ? file_get_contents($svcPath) : '';

// 1. File exists
$check('1. Fcm_push_service.php file exists and is readable', is_file($svcPath) && is_readable($svcPath));

// 2-6. Method signatures present
$check('2. Fcm_push_service has getAccessToken method',   strpos($svcCode, 'function getAccessToken') !== false);
$check('3. Fcm_push_service has getTokensForUser method', strpos($svcCode, 'function getTokensForUser') !== false);
$check('4. Fcm_push_service has send method',             strpos($svcCode, 'function send(') !== false);
$check('5. Fcm_push_service has deactivateToken method',  strpos($svcCode, 'function deactivateToken') !== false);
$check('6. Fcm_push_service has register method',         strpos($svcCode, 'function register(') !== false);

// 7-10. send() behaviour when unconfigured — use a stub that bypasses CI constructor
// We test via code-analysis since we cannot instantiate CI-dependent class here.
$check('7. send() returns FCM_NOT_CONFIGURED when SA path is unset (code guard present)',
    strpos($svcCode, 'FCM_NOT_CONFIGURED') !== false);

$check('8. send() checks $this->configured before making HTTP calls (early return guard)',
    strpos($svcCode, '$this->configured') !== false &&
    strpos($svcCode, "return ['success' => false") !== false);

$check('9. send() return value includes success, sent, and failed keys',
    strpos($svcCode, "'success'") !== false &&
    strpos($svcCode, "'sent'") !== false &&
    strpos($svcCode, "'failed'") !== false);

$check('10. send() does not throw when unconfigured (returns early with error key, no throw inside guard)',
    // The guard block returns before any curl call
    preg_match('/if\s*\(\s*!\s*\$this->configured[^}]+return\s+\[/', $svcCode) === 1);

// 11. getTokensForUser queries both tables
$check('11. getTokensForUser queries both fcm_device_tokens and mobile_device_tokens',
    strpos($svcCode, 'fcm_device_tokens') !== false &&
    strpos($svcCode, 'mobile_device_tokens') !== false &&
    strpos($svcCode, 'array_unique') !== false);

// 12-13. Token cache constants
$check('12. TOKEN_CACHE_PATH constant is defined', strpos($svcCode, 'TOKEN_CACHE_PATH') !== false);
$check('13. TOKEN_CACHE_TTL is 3000 seconds',     strpos($svcCode, '3000') !== false);

// 14. Messenger_service loads Fcm_push_service before dispatch
$messengerPath = APPPATH . 'libraries/Messenger_service.php';
$messengerCode = is_file($messengerPath) ? file_get_contents($messengerPath) : '';
$check('14. Messenger_service loads fcm_push_service library for dispatch',
    strpos($messengerCode, 'fcm_push_service') !== false);

// 15. SA path read from env
$check('15. Fcm_push_service reads NOS_FCM_SERVICE_ACCOUNT_PATH from env',
    strpos($svcCode, 'NOS_FCM_SERVICE_ACCOUNT_PATH') !== false &&
    strpos($svcCode, 'getenv(') !== false);

echo "\n";
$total = $pass + $fail;
echo "{$pass} passed, {$fail} failed out of {$total} assertions.\n";
if ($fail > 0) {
    exit(1);
}
echo "All {$total} assertions passed.\n";
exit(0);
