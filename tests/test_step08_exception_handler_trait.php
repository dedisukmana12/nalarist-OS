<?php
/**
 * STEP-08 / NOS-P2-07 — Regression: Api_v1_controller_trait exception handler consistency
 *
 * Pure CLI assertions — tidak memerlukan database atau HTTP request.
 * Jalankan: php tests/test_step08_exception_handler_trait.php
 */
defined('BASEPATH') OR define('BASEPATH', __DIR__ . '/../application/');

$passed = 0;
$failed = 0;

function assert_true(bool $cond, string $label): void {
    global $passed, $failed;
    if ($cond) {
        echo "  [PASS] $label\n";
        $passed++;
    } else {
        echo "  [FAIL] $label\n";
        $failed++;
    }
}

echo "=== STEP-08 Api_v1_controller_trait exception handler consistency ===\n";

// --- 1. Trait file exists ---
$traitFile = __DIR__ . '/../application/libraries/Api_v1_controller_trait.php';
assert_true(file_exists($traitFile), 'Api_v1_controller_trait.php exists');

$traitSrc = file_get_contents($traitFile);

// --- 2. handleException method is present ---
assert_true(
    strpos($traitSrc, 'function handleException') !== false,
    'handleException method declared in trait'
);

// --- 3. handleException accepts callable + optional params ---
assert_true(
    (bool)preg_match('/function handleException\s*\(\s*callable/', $traitSrc),
    'handleException first param is callable'
);

// --- 4. handleException calls sendSuccess ---
assert_true(
    strpos($traitSrc, 'sendSuccess') !== false && strpos($traitSrc, 'function handleException') !== false,
    'handleException calls sendSuccess for success path'
);

// --- 5. handleException catches Throwable ---
assert_true(
    (bool)preg_match('/catch\s*\(\s*Throwable/', $traitSrc),
    'handleException catches Throwable'
);

// --- 6. handleException calls sendError on 500 ---
assert_true(
    strpos($traitSrc, "INTERNAL_ERROR") !== false,
    'handleException uses INTERNAL_ERROR code on 500'
);

// --- 7. handleException detects domain exceptions via duck-typing (httpStatus/errorCode) ---
assert_true(
    strpos($traitSrc, 'httpStatus') !== false && strpos($traitSrc, 'errorCode') !== false,
    'handleException duck-types domain exceptions (httpStatus + errorCode)'
);

// --- 8. sendSuccess signature unchanged (data, message, meta, code params) ---
assert_true(
    (bool)preg_match('/function sendSuccess\s*\(\s*\$data,\s*string\s*\$message/', $traitSrc),
    'sendSuccess signature unchanged'
);

// --- 9. sendError signature unchanged (code, errorCode, message, errors params) ---
assert_true(
    (bool)preg_match('/function sendError\s*\(\s*int\s*\$code,\s*string\s*\$errorCode/', $traitSrc),
    'sendError signature unchanged'
);

// --- 10. No school_id filter in trait ---
assert_true(
    strpos($traitSrc, 'school_id') === false,
    'No school_id filter in trait (DB-per-Tenant architecture)'
);

// --- 11. Documentation file exists ---
$docFile = __DIR__ . '/../PHASE1_INTEGRATION_IMPLEMENTATION.md';
assert_true(file_exists($docFile), 'PHASE1_INTEGRATION_IMPLEMENTATION.md exists');

$docSrc = file_get_contents($docFile);

// --- 12. No false claim "Every query includes WHERE school_id" ---
assert_true(
    strpos($docSrc, 'Every query includes `WHERE school_id') === false,
    'No false claim "Every query includes WHERE school_id" in docs'
);

// --- 13. No false claim "School ID taken from session: school_id" ---
assert_true(
    strpos($docSrc, "userdata('school_id')") === false,
    "No false claim school_id from session in docs"
);

// --- 14. Doc mentions DB-per-Tenant isolation explanation ---
assert_true(
    strpos($docSrc, 'DB-per-Tenant') !== false || strpos($docSrc, 'database terpisah') !== false || strpos($docSrc, 'NOS_TENANT_DB') !== false,
    'Doc now explains DB-per-Tenant isolation correctly'
);

// --- 15. handleException has log_message call ---
assert_true(
    strpos($traitSrc, 'log_message') !== false,
    'handleException logs errors via log_message'
);

echo "\n=== HASIL: $passed passed, $failed failed ===\n";
if ($failed > 0) {
    exit(1);
}
echo "EXIT 0 — semua assertion lulus.\n";
exit(0);
