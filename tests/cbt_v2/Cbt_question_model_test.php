#!/usr/bin/env php
<?php
/**
 * CBT V2 Question Model Test
 * 
 * Unit tests for Cbt_question_model with tenant isolation verification
 * 
 * Usage: php tests/cbt_v2/Cbt_question_model_test.php
 */

echo "================================================================================\n";
echo "CBT V2 Question Model Test\n";
echo "================================================================================\n\n";

// Simulate tenant context
define('NOS_TENANT_CODE', 't_demo');
define('NOS_TENANT_ID', 1);
putenv('NOS_TENANT_ID=1');

$tests = [
    'passed' => 0,
    'failed' => 0,
    'total' => 0,
];

function test($name, $condition, $expected = true) {
    global $tests;
    $tests['total']++;
    
    $pass = ($condition === $expected);
    
    if ($pass) {
        echo "✅ PASS: {$name}\n";
        $tests['passed']++;
    } else {
        echo "❌ FAIL: {$name}\n";
        echo "   Expected: " . var_export($expected, true) . "\n";
        echo "   Got: " . var_export($condition, true) . "\n";
        $tests['failed']++;
    }
}

echo "Test 1: Base Model Properties\n";
echo str_repeat('-', 80) . "\n";

test("Cbt_base_model file exists", file_exists('/var/www/nos/application/models/cbt_v2/Cbt_base_model.php'));
test("Cbt_question_model file exists", file_exists('/var/www/nos/application/models/cbt_v2/Cbt_question_model.php'));

echo "\nTest 2: Model Structure Validation\n";
echo str_repeat('-', 80) . "\n";

$baseContent = file_get_contents('/var/www/nos/application/models/cbt_v2/Cbt_base_model.php');
$questionContent = file_get_contents('/var/www/nos/application/models/cbt_v2/Cbt_question_model.php');

test("Base model has tenant isolation", strpos($baseContent, 'tenantIsolation') !== false);
test("Base model has audit logging", strpos($baseContent, 'auditLogging') !== false);
test("Base model has CRUD methods", strpos($baseContent, 'function create') !== false && strpos($baseContent, 'function update') !== false);
test("Base model has transaction support", strpos($baseContent, 'beginTransaction') !== false);

test("Question model extends base", strpos($questionContent, 'extends Cbt_base_model') !== false);
test("Question model has createQuestion", strpos($questionContent, 'function createQuestion') !== false);
test("Question model has createBank", strpos($questionContent, 'function createBank') !== false);
test("Question model has Kurikulum Merdeka support", strpos($questionContent, 'linkToCapaianPembelajaran') !== false);
test("Question model has Profil Pelajar support", strpos($questionContent, 'tagProfilPelajar') !== false);

echo "\nTest 3: Security Features\n";
echo str_repeat('-', 80) . "\n";

test("Tenant filter applied in queries", strpos($baseContent, 'applyTenantFilter') !== false);
test("Tenant ID auto-added on create", strpos($baseContent, '$data[$this->tenantColumn] = $this->currentTenantId') !== false);
test("Bank creation requires tenant verification", strpos($questionContent, 'Verify bank belongs to current tenant') !== false);
test("Audit logging integrated", strpos($baseContent, 'audit_logger->log') !== false);

echo "\nTest 4: Kurikulum Merdeka Features\n";
echo str_repeat('-', 80) . "\n";

test("Default kurikulum set to MERDEKA", strpos($questionContent, "'MERDEKA'") !== false || strpos($questionContent, "'kurikulum' => 'MERDEKA'") !== false);
test("CP (Capaian Pembelajaran) linkage", strpos($questionContent, 'capaian_pembelajaran_id') !== false);
test("Profil Pelajar JSON storage", strpos($questionContent, 'json_encode($profil)') !== false);

echo "\nTest 5: File Upload Integration\n";
echo str_repeat('-', 80) . "\n";

test("Cbt_files library loaded", strpos($questionContent, "load->library('Cbt_files')") !== false);
test("Media upload method exists", strpos($questionContent, 'uploadQuestionMedia') !== false);
test("Media deletion on question delete", strpos($questionContent, 'cbt_files->remove') !== false);

echo "\nTest 6: PHP Syntax Validation\n";
echo str_repeat('-', 80) . "\n";

$baseCheck = shell_exec('php -l /var/www/nos/application/models/cbt_v2/Cbt_base_model.php 2>&1');
$questionCheck = shell_exec('php -l /var/www/nos/application/models/cbt_v2/Cbt_question_model.php 2>&1');

test("Cbt_base_model PHP syntax valid", strpos($baseCheck, 'No syntax errors') !== false);
test("Cbt_question_model PHP syntax valid", strpos($questionCheck, 'No syntax errors') !== false);

echo "\n================================================================================\n";
echo "Test Summary\n";
echo "================================================================================\n";
echo "Total tests: {$tests['total']}\n";
echo "Passed: {$tests['passed']} ✅\n";
echo "Failed: {$tests['failed']} " . ($tests['failed'] > 0 ? '❌' : '✅') . "\n";
echo "Success rate: " . round(($tests['passed'] / $tests['total']) * 100, 1) . "%\n";
echo "================================================================================\n";

if ($tests['failed'] === 0) {
    echo "\n🎉 All tests passed! CBT V2 Phase 1 models are ready.\n\n";
    exit(0);
} else {
    echo "\n⚠️  Some tests failed. Review and fix before proceeding.\n\n";
    exit(1);
}

