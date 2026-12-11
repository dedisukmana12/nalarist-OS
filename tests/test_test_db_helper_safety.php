<?php
require_once __DIR__ . '/helpers/test_db_helper.php';

$passed = 0;
$failed = 0;

function assert_test_db_safety(bool $condition, string $label): void
{
    global $passed, $failed;
    if ($condition) {
        echo "[PASS] {$label}\n";
        $passed++;
    } else {
        echo "[FAIL] {$label}\n";
        $failed++;
    }
}

putenv('NOS_ALLOW_DEMO_DB=1');
putenv('NOS_TEST_DB');

foreach ([
    'nos_t_demo',
    'NOS_T_DEMO',
    'nos_t_customer01',
    'nos_staging',
    'nos_saas_master',
    'customer_production',
    'mysql',
    'information_schema',
    'performance_schema',
    'sys',
    'nos_test',
    '',
] as $database) {
    $blocked = false;
    try {
        nos_assert_safe_test_db($database);
    } catch (RuntimeException $exception) {
        $blocked = true;
    }
    assert_test_db_safety($blocked, "refuses protected or empty target: " . ($database === '' ? '(empty)' : $database));
}

assert_test_db_safety(
    nos_assert_safe_test_db('nos_test_isolated') === 'nos_test_isolated',
    'accepts a named isolated test database without connecting to it'
);
assert_test_db_safety(
    nos_assert_safe_test_db('nos_ci_runner_42') === 'nos_ci_runner_42',
    'accepts a named isolated CI database without connecting to it'
);

putenv('NOS_TEST_DB=nos_test_explicit');
assert_test_db_safety(
    nos_test_db_name() === 'nos_test_explicit',
    'reads an explicitly provided process environment test database'
);
putenv('NOS_TEST_DB');
assert_test_db_safety(
    nos_test_db_name() === '',
    'does not load a database target implicitly from .env'
);

putenv('NOS_ALLOW_DEMO_DB');

echo "Passed: {$passed}; Failed: {$failed}\n";
exit($failed === 0 ? 0 : 1);
