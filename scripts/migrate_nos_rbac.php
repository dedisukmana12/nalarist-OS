<?php
/**
 * Universal NOS Dynamic RBAC migration for ONE tenant database (dry-run by default).
 *
 * Usage:
 *   php scripts/migrate_nos_rbac.php --db=nos_t_demo            # dry-run
 *   php scripts/migrate_nos_rbac.php --db=nos_t_demo --apply    # apply + seed templates
 *   php scripts/migrate_nos_rbac.php --db=nos_t_demo --down --apply
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$opts = getopt('', ['db:', 'apply', 'down']);
$db = $opts['db'] ?? '';
$apply = isset($opts['apply']);
$down = isset($opts['down']);
if (!preg_match('/^nos_t_[a-z0-9_]+$/', $db)) {
    fwrite(STDERR, "Required: --db=nos_t_<kode> (tenant databases only)\n");
    exit(2);
}

$root = dirname(__DIR__);
define('BASEPATH', $root . '/system/');
require $root . '/application/libraries/Nos_rbac_schema.php';

$mode = $apply ? 'APPLY' : 'DRY-RUN';
echo "[$mode] " . ($down ? 'rollback' : 'migrate') . " Universal NOS RBAC on $db\n";

$pdo = null;
if ($apply) {
    $env = [];
    foreach (file($root . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if ($line[0] === '#' || strpos($line, '=') === false) continue;
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\"'");
    }
    $pdo = new PDO(
        'mysql:host=' . ($env['NOS_DB_HOST'] ?? 'localhost') . ';dbname=' . $db . ';charset=utf8mb4',
        $env['NOS_DB_USER'] ?? 'nos_app',
        $env['NOS_DB_PASS'] ?? '',
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    if ((int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")->fetchColumn() !== 1) {
        fwrite(STDERR, "Refusing: $db has no users table.\n");
        exit(2);
    }
}

if ($down) {
    foreach (Nos_rbac_schema::downStatements() as $sql) {
        echo "  $sql\n";
        if ($apply) $pdo->exec($sql);
    }
    echo $apply ? "Done.\n" : "Nothing executed (add --apply).\n";
    exit(0);
}

foreach (Nos_rbac_schema::upStatements() as $sql) {
    echo '  ' . preg_replace('/\s+/', ' ', substr($sql, 0, 90)) . "...\n";
    if ($apply) $pdo->exec($sql);
}

$existing = $apply ? $pdo->query('SELECT code FROM nos_roles')->fetchAll(PDO::FETCH_COLUMN) : [];
$newRoles = array_values(array_diff(array_keys(Nos_rbac_schema::ROLE_TEMPLATES), $existing));
echo '  roles to seed: ' . ($newRoles ? implode(', ', $newRoles) : '(none)') . "\n";

if ($apply) {
    $pdo->beginTransaction();
    try {
        foreach (Nos_rbac_schema::seedStatements() as [$sql, $binds]) {
            $pdo->prepare($sql)->execute($binds);
        }
        foreach ($newRoles as $code) {
            foreach (Nos_rbac_schema::seedPermissionStatementsFor($code) as [$sql, $binds]) {
                $pdo->prepare($sql)->execute($binds);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . "\n");
        exit(1);
    }
    foreach (Nos_rbac_schema::tables() as $t) {
        echo "  $t: " . (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn() . " rows\n";
    }
    echo "Done.\n";
} else {
    echo "Nothing executed (add --apply).\n";
}
