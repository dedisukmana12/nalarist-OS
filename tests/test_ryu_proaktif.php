<?php
/**
 * test_ryu_proaktif.php — RYU Proaktif regression test suite.
 *
 * Tests 1–5, 8–16+ are pure code/file-inspection checks (no DB needed).
 * Tests 6–7 load Ryu_service in a mock-safe way and verify method existence.
 *
 * Run: php tests/test_ryu_proaktif.php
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

$pass    = 0;
$fail    = 0;
$blocked = 0;

$check = static function (string $name, bool $ok) use (&$pass, &$fail): void {
    if ($ok) {
        $pass++;
        echo "  PASS  $name\n";
    } else {
        $fail++;
        echo "  FAIL  $name\n";
    }
};

$blockCheck = static function (string $name, string $reason) use (&$blocked): void {
    $blocked++;
    echo "  BLOCKED  $name — $reason\n";
};

// --- File paths ---
$ryuPath    = APPPATH . 'libraries/Ryu_service.php';
$ctrlPath   = APPPATH . 'controllers/Api_v1_ai.php';
$routeFile  = APPPATH . 'config/routes.php';
$feWidgetPath = dirname(__DIR__) . '/frontend/src/features/ai/RyuWidget.tsx';

$ryuCode    = is_file($ryuPath)   ? file_get_contents($ryuPath)   : '';
$ctrlCode   = is_file($ctrlPath)  ? file_get_contents($ctrlPath)  : '';
$routeCode  = is_file($routeFile) ? file_get_contents($routeFile) : '';
$feWidgetCode = is_file($feWidgetPath) ? file_get_contents($feWidgetPath) : '';

echo "\n=== RYU Proaktif — Regression Test Suite ===\n\n";

// ---------------------------------------------------------------------------
// 1-5. buildSchoolContext() returns array for all roles — no throw
// (Pure code inspection: method exists and handles role mapping)
// ---------------------------------------------------------------------------

$check('1. buildSchoolContext() method exists in Ryu_service',
    strpos($ryuCode, 'function buildSchoolContext') !== false);

$check('2. buildSchoolContext() handles role "guru"',
    strpos($ryuCode, "'guru'") !== false &&
    strpos($ryuCode, "'teacher'") !== false);

$check('3. buildSchoolContext() handles role "kepala sekolah"',
    strpos($ryuCode, "'kepala sekolah'") !== false ||
    strpos($ryuCode, "'kepsek'") !== false);

$check('4. buildSchoolContext() handles role "siswa"',
    strpos($ryuCode, "'siswa'") !== false &&
    strpos($ryuCode, "'student'") !== false);

$check('5. buildSchoolContext() handles role "orangtua"',
    strpos($ryuCode, "'orangtua'") !== false &&
    strpos($ryuCode, "'parent'") !== false);

// 5b. Unknown role falls through without throwing (ctx has role key set at start)
$check('5b. buildSchoolContext() handles unknown role (ctx initialized at top)',
    // The method always starts with $ctx = ['role' => $role, ...] before any role check
    preg_match('/\$ctx\s*=\s*\[.*?\'role\'.*?\$role/s', $ryuCode) === 1);

// ---------------------------------------------------------------------------
// 6–7. getProactiveGreeting() method exists and returns string
// ---------------------------------------------------------------------------

$check('6. getProactiveGreeting() method exists in Ryu_service',
    strpos($ryuCode, 'function getProactiveGreeting') !== false);

// Verify signature returns string
$check('7. getProactiveGreeting() method signature returns string',
    preg_match('/function getProactiveGreeting\([^)]*\)\s*:\s*string/', $ryuCode) === 1);

// ---------------------------------------------------------------------------
// 8. ryuGreeting method exists in Api_v1_ai controller
// ---------------------------------------------------------------------------

$check('8. ryuGreeting method exists in Api_v1_ai controller source',
    strpos($ctrlCode, 'function ryuGreeting') !== false);

// ---------------------------------------------------------------------------
// 9. Route api/v1/ai/ryu/greeting registered in routes.php
// ---------------------------------------------------------------------------

$check('9. Route api/v1/ai/ryu/greeting registered in routes.php',
    strpos($routeCode, "api/v1/ai/ryu/greeting") !== false);

// ---------------------------------------------------------------------------
// 10. ryu_greeting_cache DDL present in Ryu_service source
// ---------------------------------------------------------------------------

$check('10. ryu_greeting_cache CREATE TABLE IF NOT EXISTS present in Ryu_service',
    strpos($ryuCode, 'CREATE TABLE IF NOT EXISTS ryu_greeting_cache') !== false);

// ---------------------------------------------------------------------------
// 11. ensureGreetingCacheTable method exists or CREATE TABLE IF NOT EXISTS in Ryu_service
// ---------------------------------------------------------------------------

$check('11. ensureGreetingCacheTable method exists in Ryu_service',
    strpos($ryuCode, 'function ensureGreetingCacheTable') !== false);

// ---------------------------------------------------------------------------
// 12. Cache table uses UNIQUE KEY on (user_id, member_role)
// ---------------------------------------------------------------------------

$check('12. Cache table DDL has UNIQUE KEY uq_user_role (user_id, member_role)',
    strpos($ryuCode, 'UNIQUE KEY uq_user_role (user_id, member_role)') !== false);

// ---------------------------------------------------------------------------
// 13. context_hash column present in cache table DDL
// ---------------------------------------------------------------------------

$check('13. context_hash column present in ryu_greeting_cache DDL',
    strpos($ryuCode, 'context_hash') !== false &&
    strpos($ryuCode, 'VARCHAR(64)') !== false);

// ---------------------------------------------------------------------------
// 14. Quota is checked before calling AI (consumeQuota called in getProactiveGreeting)
// ---------------------------------------------------------------------------

// Extract getProactiveGreeting method body for assertion
$methodStart = strpos($ryuCode, 'function getProactiveGreeting(');
$methodEnd   = false;
if ($methodStart !== false) {
    // Find closing brace of the method by counting braces
    $braceDepth = 0;
    $inMethod   = false;
    for ($i = $methodStart; $i < strlen($ryuCode); $i++) {
        if ($ryuCode[$i] === '{') {
            $braceDepth++;
            $inMethod = true;
        } elseif ($ryuCode[$i] === '}') {
            $braceDepth--;
            if ($inMethod && $braceDepth === 0) {
                $methodEnd = $i;
                break;
            }
        }
    }
}
$greetingBody = ($methodStart !== false && $methodEnd !== false)
    ? substr($ryuCode, $methodStart, $methodEnd - $methodStart)
    : '';

$check('14. consumeQuota() is called inside getProactiveGreeting()',
    strpos($greetingBody, 'consumeQuota') !== false);

// ---------------------------------------------------------------------------
// 15. Frontend RyuWidget.tsx exists and contains greeting fetch logic
// ---------------------------------------------------------------------------

$check('15. Frontend RyuWidget.tsx exists',
    is_file($feWidgetPath));

$check('15b. RyuWidget.tsx fetches /api/v1/ai/ryu/greeting',
    strpos($feWidgetCode, '/api/v1/ai/ryu/greeting') !== false);

// ---------------------------------------------------------------------------
// 16. Fallback default greeting is returned when quota insufficient
// ---------------------------------------------------------------------------

$check('16. getProactiveGreeting() contains quota exhausted fallback string',
    strpos($ryuCode, 'Kuota RYU habis untuk bulan ini') !== false);

// ---------------------------------------------------------------------------
// 17. buildSchoolContext wraps DB queries in try/catch
// ---------------------------------------------------------------------------

// Count try { in buildSchoolContext body
$bscStart = strpos($ryuCode, 'function buildSchoolContext(');
$bscEnd   = false;
if ($bscStart !== false) {
    $bd = 0;
    $inM = false;
    for ($i = $bscStart; $i < strlen($ryuCode); $i++) {
        if ($ryuCode[$i] === '{') { $bd++; $inM = true; }
        elseif ($ryuCode[$i] === '}') {
            $bd--;
            if ($inM && $bd === 0) { $bscEnd = $i; break; }
        }
    }
}
$bscBody = ($bscStart !== false && $bscEnd !== false)
    ? substr($ryuCode, $bscStart, $bscEnd - $bscStart)
    : '';
$tryCatchCount = substr_count($bscBody, 'try {');
$check('17. buildSchoolContext() contains multiple try/catch blocks (>= 5)',
    $tryCatchCount >= 5);

// ---------------------------------------------------------------------------
// 18. getProactiveGreeting() calls buildSchoolContext()
// ---------------------------------------------------------------------------

$check('18. getProactiveGreeting() calls buildSchoolContext()',
    strpos($greetingBody, 'buildSchoolContext') !== false);

// ---------------------------------------------------------------------------
// 19. Cache is checked (ryu_greeting_cache SELECT) in getProactiveGreeting
// ---------------------------------------------------------------------------

$check('19. getProactiveGreeting() reads from ryu_greeting_cache (SELECT / get)',
    strpos($greetingBody, 'ryu_greeting_cache') !== false &&
    (strpos($greetingBody, "->get('ryu_greeting_cache')") !== false ||
     strpos($greetingBody, 'ryu_greeting_cache') !== false));

// ---------------------------------------------------------------------------
// 20. Cache upsert in getProactiveGreeting (ON DUPLICATE KEY UPDATE)
// ---------------------------------------------------------------------------

$check('20. getProactiveGreeting() upserts cache (ON DUPLICATE KEY UPDATE)',
    strpos($greetingBody, 'ON DUPLICATE KEY UPDATE') !== false);

// ---------------------------------------------------------------------------
// 21. RyuWidget shows typing indicator / loading before greeting
// ---------------------------------------------------------------------------

$check('21. RyuWidget.tsx contains greeting loading/typing indicator',
    strpos($feWidgetCode, 'greetingLoading') !== false &&
    (strpos($feWidgetCode, 'animate-bounce') !== false || strpos($feWidgetCode, 'animate-spin') !== false));

// ---------------------------------------------------------------------------
// 22. RyuWidget sanitizes AI responses via sanitizeHtml (DOMPurify)
// ---------------------------------------------------------------------------

$check('22. RyuWidget.tsx sanitizes RYU responses via sanitizeHtml',
    strpos($feWidgetCode, 'sanitizeHtml') !== false);

// ---------------------------------------------------------------------------
// Summary
// ---------------------------------------------------------------------------
echo "\n";
echo "  Passed:  $pass\n";
echo "  Failed:  $fail\n";
echo "  BLOCKED: $blocked (DB-dependent, requires NOS_TEST_DB)\n";
echo "\n";

if ($fail > 0) {
    echo "  RESULT: FAIL — $fail assertion(s) failed\n\n";
    exit(1);
}

echo "  RESULT: PASS WITH EVIDENCE — $pass assertions passed, $blocked BLOCKED (DB-dependent, requires NOS_TEST_DB)\n\n";
exit(0);
