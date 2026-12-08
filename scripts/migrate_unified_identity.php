<?php
/**
 * Phase 1 Unified Identity (Satu Data) migration.
 * Explicit, idempotent, non-destructive, dry-run by default.
 *
 * Usage:
 *   php scripts/migrate_unified_identity.php --db=nos_t_demo
 *   php scripts/migrate_unified_identity.php --db=nos_t_demo --apply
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
require $root . '/application/libraries/Identity_schema.php';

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

$hasUsers = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")->fetchColumn();
if ($hasUsers !== 1) {
    fwrite(STDERR, "Refusing: $db has no users table.\n");
    exit(2);
}

$mode = $apply ? 'APPLY' : 'DRY-RUN';
echo "[$mode] Phase 1 Unified Identity (Satu Data) migration on $db\n";

$actions = Identity_schema::applyWithPdo($pdo, $apply);
foreach ($actions as $a) {
    echo "  $a\n";
}

echo $apply ? "Done.\n" : "Nothing executed (add --apply).\n";
