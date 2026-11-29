<?php
/**
 * Runs the mobile regression suite against a disposable clone of nos_staging.
 * Production is read-only; the clone and temporary PHP server are removed.
 */
if (PHP_SAPI !== 'cli') exit("CLI only\n");

$root = dirname(__DIR__, 2);
$env = parse_ini_file($root . '/.env');
$dbUser = $env['NOS_DB_USER'] ?? 'nos_app';
$dbPass = $env['NOS_DB_PASS'] ?? '';
$database = 'nos_t_mobile_' . getmypid();
$port = 18000 + (getmypid() % 1000);
$server = null;
$serverLog = sys_get_temp_dir() . '/nos_bk_mobile_server_' . getmypid() . '.log';
$dumpFile = tempnam(sys_get_temp_dir(), 'nos_mobile_dump_');
$exitCode = 1;
$pdo = new PDO('mysql:host=localhost', $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

try {
    $pdo->exec('CREATE DATABASE `' . $database . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci');
    $processEnv = array_merge(getenv(), ['MYSQL_PWD' => $dbPass]);
    $dump = proc_open(
        ['mysqldump', '--host=localhost', '--user=' . $dbUser, '--single-transaction', '--quick', '--routines', '--triggers', '--no-tablespaces', 'nos_staging'],
        [0 => ['file', '/dev/null', 'r'], 1 => ['file', $dumpFile, 'w'], 2 => ['pipe', 'w']],
        $dumpPipes,
        $root,
        $processEnv
    );
    if (!is_resource($dump)) throw new RuntimeException('Unable to start mysqldump.');
    $dumpError = stream_get_contents($dumpPipes[2]);
    fclose($dumpPipes[2]);
    $dumpCode = proc_close($dump);
    if ($dumpCode !== 0) throw new RuntimeException('mysqldump failed: ' . trim($dumpError));

    $import = proc_open(
        ['mysql', '--host=localhost', '--user=' . $dbUser, $database],
        [0 => ['file', $dumpFile, 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $importPipes,
        $root,
        $processEnv
    );
    if (!is_resource($import)) throw new RuntimeException('Unable to start mysql import.');
    $importError = stream_get_contents($importPipes[2]);
    fclose($importPipes[2]);
    $importCode = proc_close($import);
    if ($importCode !== 0) throw new RuntimeException('mysql import failed: ' . trim($importError));

    $serverEnv = array_merge(getenv(), ['NOS_TEST_DB' => $database]);
    $server = proc_open(
        [PHP_BINARY, '-S', '127.0.0.1:' . $port, $root . '/tests/helpers/mobile_regression_router.php'],
        [0 => ['pipe', 'r'], 1 => ['file', $serverLog, 'a'], 2 => ['file', $serverLog, 'a']],
        $serverPipes,
        $root,
        $serverEnv
    );
    if (!is_resource($server)) throw new RuntimeException('Unable to start temporary PHP server.');
    fclose($serverPipes[0]);

    $ready = false;
    for ($i = 0; $i < 50; $i++) {
        $connection = @fsockopen('127.0.0.1', $port, $errno, $errstr, 0.2);
        if ($connection) {
            fclose($connection);
            $ready = true;
            break;
        }
        usleep(200000);
    }
    if (!$ready) throw new RuntimeException('Temporary PHP server did not become ready.');

    putenv('NOS_TEST_BASE_URL=http://127.0.0.1:' . $port);
    putenv('NOS_TEST_HOST=nos.mabojongjati.duckdns.org');
    passthru(PHP_BINARY . ' ' . escapeshellarg($root . '/tests/test_mobile_api_e2e.php'), $exitCode);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    $exitCode = 1;
} finally {
    if (is_resource($server)) {
        proc_terminate($server);
        proc_close($server);
    }
    try {
        $pdo->exec('DROP DATABASE IF EXISTS `' . $database . '`');
    } catch (Throwable $cleanupError) {
        fwrite(STDERR, 'Clone cleanup failed: ' . $cleanupError->getMessage() . "\n");
        $exitCode = 1;
    }
    @unlink($serverLog);
    @unlink($dumpFile);
}

exit($exitCode === 0 ? 0 : 1);
