<?php
/**
 * Demo-only BK audit migration runner. Refuses every database except nos_t_demo.
 * Usage: php scripts/migrate_bk_audit_demo.php [--down]
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$root = dirname(__DIR__);
$env = parse_ini_file($root . '/.env');
$pdo = new PDO(
    'mysql:host=localhost;dbname=nos_t_demo',
    $env['NOS_DB_USER'] ?? 'nos_app',
    $env['NOS_DB_PASS'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$selected = $pdo->query('SELECT DATABASE()')->fetchColumn();
if ($selected !== 'nos_t_demo') {
    exit("Refusing to migrate database: $selected\n");
}

define('BASEPATH', $root . '/system/');
define('APPPATH', $root . '/application/');
require $root . '/application/libraries/Bk_audit_schema.php';
$down = in_array('--down', $argv, true);
foreach ($down ? Bk_audit_schema::downStatements() : Bk_audit_schema::upStatements() as $sql) {
    $pdo->exec($sql);
}
if ($down) {
    $table = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'bk_audit_log'")->fetchColumn();
    if ($table !== 0) { fwrite(STDERR, "BK audit rollback verification failed\n"); exit(1); }
} else {
    $triggers = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = DATABASE() AND event_object_table = 'bk_audit_log' AND trigger_name IN ('bk_audit_log_no_update', 'bk_audit_log_no_delete')")->fetchColumn();
    if ($triggers !== 2) { fwrite(STDERR, "BK audit trigger verification failed\n"); exit(1); }
}

echo $down ? "BK audit schema rolled back in nos_t_demo\n" : "BK audit schema applied in nos_t_demo\n";
