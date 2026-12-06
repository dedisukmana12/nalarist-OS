<?php
/**
 * PPDB dynamic RBAC migration for ONE tenant database (explicit, idempotent, dry-run by default).
 *
 * Usage:
 *   php scripts/migrate_ppdb_rbac.php --db=nos_t_demo            # dry-run: prints what would run
 *   php scripts/migrate_ppdb_rbac.php --db=nos_t_demo --apply    # create tables + seed role templates
 *   php scripts/migrate_ppdb_rbac.php --db=nos_t_demo --down --apply   # drop the 4 additive tables
 *
 * Rollout order (docs/architecture/ppdb-rbac/14): nos_t_demo first, verify, then other tenants one by one.
 * Re-running never overwrites role checklists that an admin has edited.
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
require $root . '/application/libraries/Ppdb_rbac_schema.php';

$mode = $apply ? 'APPLY' : 'DRY-RUN';
echo "[$mode] " . ($down ? 'rollback' : 'migrate') . " PPDB RBAC on $db\n";

$pdo = null;
if ($apply) {
    // .env is KEY=VALUE (not always valid INI), so read it line by line.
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
    // Safety: the target must be a real tenant DB (has the users table the RBAC refers to).
    $hasUsers = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'users'")->fetchColumn();
    if ($hasUsers !== 1) {
        fwrite(STDERR, "Refusing: $db has no users table, not a tenant database.\n");
        exit(2);
    }
}

if ($down) {
    foreach (Ppdb_rbac_schema::downStatements() as $sql) {
        echo "  $sql\n";
        if ($apply) $pdo->exec($sql);
    }
    echo $apply ? "Done.\n" : "Nothing executed (add --apply).\n";
    exit(0);
}

foreach (Ppdb_rbac_schema::upStatements() as $sql) {
    echo '  ' . preg_replace('/\s+/', ' ', substr($sql, 0, 90)) . "...\n";
    if ($apply) $pdo->exec($sql);
}

$existing = [];
if ($apply) {
    $existing = $pdo->query('SELECT code FROM ppdb_roles')->fetchAll(PDO::FETCH_COLUMN);
}
$newRoles = array_values(array_diff(array_keys(Ppdb_rbac_schema::ROLE_TEMPLATES), $existing));
echo '  roles to seed: ' . ($newRoles ? implode(', ', $newRoles) : '(none, all exist)') . "\n";

if ($apply) {
    $pdo->beginTransaction();
    try {
        foreach (Ppdb_rbac_schema::seedStatements() as [$sql, $binds]) {
            $pdo->prepare($sql)->execute($binds);
        }
        foreach ($newRoles as $code) {
            foreach (Ppdb_rbac_schema::seedPermissionStatementsFor($code) as [$sql, $binds]) {
                $pdo->prepare($sql)->execute($binds);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        fwrite(STDERR, 'Seed failed, rolled back: ' . $e->getMessage() . "\n");
        exit(1);
    }
    foreach (Ppdb_rbac_schema::tables() as $t) {
        $n = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        echo "  $t: $n rows\n";
    }
    echo "Done. No users were assigned: appoint the committee from the admin screen.\n";
} else {
    echo "Nothing executed (add --apply).\n";
}
