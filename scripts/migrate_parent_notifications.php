<?php
/**
 * Multi-Channel Parent Notification & Admission Tracking migration (idempotent, dry-run by default).
 *
 * Usage:
 *   php scripts/migrate_parent_notifications.php --db=nos_t_demo
 *   php scripts/migrate_parent_notifications.php --db=nos_t_demo --apply
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$opts = getopt('', ['db:', 'apply']);
$db = $opts['db'] ?? '';
$apply = isset($opts['apply']);
if (!preg_match('/^nos_(t_[a-z0-9_]+|staging)$/', $db)) {
    fwrite(STDERR, "Required: --db=nos_t_<kode> or --db=nos_staging\n");
    exit(2);
}

$root = dirname(__DIR__);
define('BASEPATH', $root . '/system/');
require $root . '/application/libraries/Parent_notification_schema.php';

$env = [];
foreach (file($root . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
    [$k, $v] = explode('=', $line, 2);
    $env[trim($k)] = trim($v, " \t\"'");
}

$pdo = new PDO(
    'mysql:host=' . ($env['NOS_DB_HOST'] ?? 'localhost') . ';dbname=' . $db . ';charset=utf8mb4',
    $env['NOS_DB_USER'] ?? 'nos_app',
    $env['NOS_DB_PASS'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$mode = $apply ? 'APPLY' : 'DRY-RUN';
echo "[$mode] Multi-Channel Parent Notification migration on $db\n";
foreach (Parent_notification_schema::applyWithPdo($pdo, $apply) as $line) {
    echo "  $line\n";
}

if ($apply) {
    foreach (Parent_notification_schema::tables() as $t) {
        $n = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "  table $t: $n rows\n";
    }
    echo "Done.\n";
} else {
    echo "Nothing executed (add --apply).\n";
}
