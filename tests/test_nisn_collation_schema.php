<?php
/**
 * NISN Collation Schema Consistency Test (Pure CLI / Zero Live DB)
 *
 * Verifies that all schema definitions for master_siswa.nisn consistently
 * target utf8mb4_unicode_ci — covering master.sql and Student_nisn_schema.php.
 *
 * Run: php tests/test_nisn_collation_schema.php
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

echo "=== NISN Collation Schema Consistency ===\n";

// --- master.sql ---
$masterSqlPath = FCPATH . 'assets/app/db/master.sql';
$masterSql = (string)file_get_contents($masterSqlPath);

// Extract the master_siswa CREATE TABLE block to avoid false positives from other tables.
preg_match('/CREATE TABLE `master_siswa`\s*\(.*?\)\s*ENGINE=/s', $masterSql, $m);
$masterSiswaBlock = $m[0] ?? '';

$check(
    'master.sql: master_siswa table block found',
    $masterSiswaBlock !== ''
);

$check(
    'master.sql: master_siswa.nisn explicitly declares CHARACTER SET utf8mb4',
    preg_match('/`nisn`\s+varchar\([0-9]+\)\s+CHARACTER SET utf8mb4/i', $masterSiswaBlock) === 1
);

$check(
    'master.sql: master_siswa.nisn uses COLLATE utf8mb4_unicode_ci',
    preg_match('/`nisn`\s+varchar\([0-9]+\)\s+CHARACTER SET utf8mb4\s+COLLATE utf8mb4_unicode_ci/i', $masterSiswaBlock) === 1
);

// --- Student_nisn_schema.php ---
$schemaSrc = (string)file_get_contents(APPPATH . 'libraries/Student_nisn_schema.php');

$check(
    'Student_nisn_schema.php: applyWithPdo uses utf8mb4_unicode_ci in MODIFY',
    strpos($schemaSrc, "COLLATE utf8mb4_unicode_ci NOT NULL") !== false
);

$check(
    'Student_nisn_schema.php: applyNullableWithPdo uses utf8mb4_unicode_ci in MODIFY',
    preg_match('/applyNullableWithPdo.*?utf8mb4_unicode_ci.*?NULL DEFAULT NULL/s', $schemaSrc) === 1
);

$check(
    'Student_nisn_schema.php: applyCollationWithPdo method exists',
    strpos($schemaSrc, 'function applyCollationWithPdo') !== false
);

$check(
    'Student_nisn_schema.php: applyCollationWithPdo targets utf8mb4_unicode_ci',
    preg_match('/function\s+applyCollationWithPdo[\s\S]*?utf8mb4_unicode_ci/s', $schemaSrc) === 1
);

$check(
    'Student_nisn_schema.php: applyCollationWithPdo is idempotent (skips when already utf8mb4_unicode_ci)',
    strpos($schemaSrc, "'OK master_siswa.nisn already utf8mb4_unicode_ci'") !== false
);

// --- Tenant_migration_runner.php: collation step registered ---
$runnerSrc = (string)file_get_contents(APPPATH . 'libraries/Tenant_migration_runner.php');

$check(
    'Tenant_migration_runner.php: 20261209_master_siswa_nisn_collation step registered',
    strpos($runnerSrc, '20261209_master_siswa_nisn_collation') !== false
);

$check(
    'Tenant_migration_runner.php: collation step calls Student_nisn_schema::applyCollationWithPdo',
    strpos($runnerSrc, 'Student_nisn_schema::applyCollationWithPdo') !== false
);

// --- No utf8mb4_general_ci on nisn in Student_nisn_schema.php ---
$check(
    'Student_nisn_schema.php: zero utf8mb4_general_ci references (all ALTER statements use unicode_ci)',
    strpos($schemaSrc, 'utf8mb4_general_ci') === false
);

// --- master.sql: nisn column does NOT use general_ci ---
$check(
    'master.sql: master_siswa.nisn does not use utf8mb4_general_ci',
    preg_match('/`nisn`\s+varchar\([0-9]+\)\s+CHARACTER SET utf8mb4\s+COLLATE utf8mb4_general_ci/i', $masterSiswaBlock) === 0
);

echo "\n== NISN COLLATION SCHEMA SUMMARY: {$pass} passed, {$fail} failed ==\n";
exit($fail === 0 ? 0 : 1);
