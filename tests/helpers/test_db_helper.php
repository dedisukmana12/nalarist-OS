<?php
/**
 * Isolated Test Database Helper (NOS-P1-14)
 *
 * Resolves NOS_TEST_DB and fails closed against protected databases
 * (nos_t_demo, nos_staging, nos_saas_master) unless NOS_ALLOW_DEMO_DB=1.
 */

require_once __DIR__ . '/env_loader.php';

function nos_test_env(string $key, ?array $envFileVars = null): string
{
    $val = getenv($key);
    if (is_string($val) && trim($val) !== '') {
        return trim($val);
    }
    if (isset($_ENV[$key]) && trim((string)$_ENV[$key]) !== '') {
        return trim((string)$_ENV[$key]);
    }
    if ($envFileVars === null) {
        $envFileVars = load_nos_env('/var/www/nos/.env');
    }
    return isset($envFileVars[$key]) ? trim((string)$envFileVars[$key]) : '';
}

function nos_test_db_name(?array $envFileVars = null): string
{
    return nos_test_env('NOS_TEST_DB', $envFileVars);
}

function nos_is_protected_db(string $dbName): bool
{
    $normalized = strtolower(trim($dbName));
    if ($normalized === '') {
        return true;
    }
    return in_array($normalized, ['nos_t_demo', 'nos_staging', 'nos_saas_master', 'mysql', 'information_schema', 'performance_schema', 'sys'], true);
}

function nos_assert_safe_test_db(?string $dbName = null): string
{
    $env = load_nos_env('/var/www/nos/.env');
    $resolved = $dbName !== null ? trim($dbName) : nos_test_db_name($env);

    if ($resolved === '') {
        throw new RuntimeException('NOS_TEST_DB is not set. Provision an isolated test database and set NOS_TEST_DB before running DB integration tests.');
    }

    if (nos_is_protected_db($resolved) && nos_test_env('NOS_ALLOW_DEMO_DB', $env) !== '1') {
        throw new RuntimeException("Refusing to run integration tests against protected database '{$resolved}'. Set NOS_TEST_DB to a dedicated test database (or set NOS_ALLOW_DEMO_DB=1 explicitly).");
    }

    return $resolved;
}

function nos_test_pdo(?string $dbName = null): PDO
{
    $env = load_nos_env('/var/www/nos/.env');
    $safeDb = nos_assert_safe_test_db($dbName);
    $host = nos_test_env('NOS_DB_HOST', $env);
    if ($host === '') {
        $host = '127.0.0.1';
    }
    $user = nos_test_env('NOS_DB_USER', $env);
    $pass = nos_test_env('NOS_DB_PASS', $env);

    return new PDO(
        "mysql:host={$host};dbname={$safeDb};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}
