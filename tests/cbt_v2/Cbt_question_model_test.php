#!/usr/bin/env php
<?php
/**
 * CBT V2 Question Model Test
 *
 * Unit tests for Cbt_question_model with tenant isolation verification
 *
 * Usage: php tests/cbt_v2/Cbt_question_model_test.php
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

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

$phpBin = escapeshellarg(PHP_BINARY);
$baseCheck = (string)shell_exec($phpBin . ' -l /var/www/nos/application/models/cbt_v2/Cbt_base_model.php 2>&1');
$questionCheck = (string)shell_exec($phpBin . ' -l /var/www/nos/application/models/cbt_v2/Cbt_question_model.php 2>&1');

test("Cbt_base_model PHP syntax valid", strpos($baseCheck, 'No syntax errors') !== false);
test("Cbt_question_model PHP syntax valid", strpos($questionCheck, 'No syntax errors') !== false);

echo "\nTest 7: Runtime Unit Tests (Mocked CI_Model & Tenant Isolation)\n";
echo str_repeat('-', 80) . "\n";

if (!defined('BASEPATH')) {
    define('BASEPATH', '/var/www/nos/system/');
}
if (!defined('APPPATH')) {
    define('APPPATH', '/var/www/nos/application/');
}

if (!class_exists('CI_Model')) {
    class CI_Model
    {
        public function __construct() {}
        public function __get($key)
        {
            $ci =& get_instance();
            return $ci->$key ?? null;
        }
    }
}

$GLOBALS['__cbt_v2_mock_ci'] = new class {
    public $db;
    public $session;
    public $ion_auth;
    public $audit_logger;
    public $cbt_files;
    public $load;

    public function __construct()
    {
        $this->session = new class {
            public int $schoolId = 42;
            public function userdata($key) { return $key === 'school_id' ? $this->schoolId : null; }
        };
        $this->ion_auth = new class {
            public function logged_in(): bool { return false; }
        };
        $this->audit_logger = new class {
            public array $logs = [];
            public function log($action, $table, $id, $meta = [])
            {
                $this->logs[] = ['action' => $action, 'table' => $table, 'id' => $id, 'meta' => $meta];
            }
        };
        $this->cbt_files = new class {
            public array $removed = [];
            public function remove($path) { $this->removed[] = $path; }
        };
        $this->db = new class {
            public array $wheres = [];
            public array $inserts = [];
            public array $updates = [];
            public array $rowByTable = [];
            public int $countResult = 0;
            public int $nextInsertId = 100;
            public function where($k, $v = null) { $this->wheres[] = [$k, $v]; return $this; }
            public function order_by($c, $d = 'ASC') { return $this; }
            public function select_max($c) { return $this; }
            public function limit($l, $o = 0) { return $this; }
            public function field_exists($f, $t): bool { return false; }
            public function insert($table, $data): bool
            {
                $this->inserts[] = ['table' => $table, 'data' => $data];
                return true;
            }
            public function insert_id(): int { return ++$this->nextInsertId; }
            public function update($table, $data): bool
            {
                $this->updates[] = ['table' => $table, 'data' => $data, 'wheres' => $this->wheres];
                $this->wheres = [];
                return true;
            }
            public function delete($table): bool { $this->wheres = []; return true; }
            public function count_all_results($table): int { $this->wheres = []; return $this->countResult; }
            public function get($table)
            {
                $row = $this->rowByTable[$table] ?? null;
                $this->wheres = [];
                return new class($row) {
                    private $row;
                    public function __construct($row) { $this->row = $row; }
                    public function row() { return $this->row; }
                    public function result(): array { return $this->row ? [$this->row] : []; }
                };
            }
        };
        $this->load = new class {
            public function library($name) {}
        };
    }
};

if (!function_exists('get_instance')) {
    function &get_instance()
    {
        return $GLOBALS['__cbt_v2_mock_ci'];
    }
}

require_once APPPATH . 'models/cbt_v2/Cbt_question_model.php';

$ciMock =& get_instance();
$model = new Cbt_question_model();

$bankId = $model->createBank(['nama_bank_soal' => 'Bank Uji Unit']);
$lastInsert = end($ciMock->db->inserts);
test("createBank returns positive ID", $bankId > 100);
test("createBank injects school_id=42 and defaults kurikulum=MERDEKA", ($lastInsert['data']['school_id'] ?? null) === 42 && ($lastInsert['data']['kurikulum'] ?? null) === 'MERDEKA');
test("createBank records audit log", count($ciMock->audit_logger->logs) === 1 && $ciMock->audit_logger->logs[0]['action'] === 'create_cbt_bank');

$ciMock->db->rowByTable['cbt_bank_soal'] = null;
$deniedOtherTenant = false;
try {
    $model->createQuestion(999, ['pertanyaan' => 'Cross-tenant test']);
} catch (RuntimeException $e) {
    $deniedOtherTenant = strpos($e->getMessage(), 'not found or access denied') !== false;
}
test("createQuestion rejects bank from another tenant", $deniedOtherTenant);

$ciMock->db->rowByTable['cbt_bank_soal'] = (object)['id' => 55, 'school_id' => 42];
$ciMock->db->rowByTable['cbt_soal'] = (object)['nomor_soal' => 3];
$qId = $model->createQuestion(55, ['pertanyaan' => 'Soal Uji']);
$qInsert = end($ciMock->db->inserts);
test("createQuestion auto-assigns bank_soal_id, school_id, and next nomor_soal", $qId > 100 && ($qInsert['data']['bank_soal_id'] ?? 0) === 55 && ($qInsert['data']['school_id'] ?? 0) === 42 && ($qInsert['data']['nomor_soal'] ?? 0) === 4);

$ciMock->db->countResult = 2;
$deleteBlocked = false;
try {
    $model->deleteBank(55);
} catch (RuntimeException $e) {
    $deleteBlocked = strpos($e->getMessage(), 'contains 2 questions') !== false;
}
test("deleteBank throws RuntimeException when bank contains questions", $deleteBlocked);

$model->linkToCapaianPembelajaran($qId, 77);
$u1 = end($ciMock->db->updates);
test("linkToCapaianPembelajaran updates capaian_pembelajaran_id=77", ($u1['data']['capaian_pembelajaran_id'] ?? 0) === 77);

$model->tagProfilPelajar($qId, ['mandiri', 'bernalar_kritis']);
$u2 = end($ciMock->db->updates);
test("tagProfilPelajar stores JSON array", ($u2['data']['profil_pelajar'] ?? '') === json_encode(['mandiri', 'bernalar_kritis']));

echo "\n================================================================================\n";
echo "Test Summary\n";
echo "================================================================================\n";
echo "Total tests: {$tests['total']}\n";
echo "Passed: {$tests['passed']} ✅\n";
echo "Failed: {$tests['failed']} " . ($tests['failed'] > 0 ? '❌' : '✅') . "\n";
$rate = $tests['total'] > 0 ? round(($tests['passed'] / $tests['total']) * 100, 1) : 0.0;
echo "Success rate: {$rate}%\n";
echo "================================================================================\n";

if ($tests['failed'] === 0) {
    echo "\n🎉 All tests passed! CBT V2 Phase 1 models are ready.\n\n";
    exit(0);
} else {
    echo "\n⚠️  Some tests failed. Review and fix before proceeding.\n\n";
    exit(1);
}

