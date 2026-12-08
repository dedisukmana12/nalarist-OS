<?php
/**
 * Central multi-tenant schema migration runner.
 * Runs all additive tenant schemas idempotently across all tenant databases (nos_staging, nos_t_*).
 *
 * Usage:
 *   php scripts/migrate_all_tenants.php            # dry-run across all tenants
 *   php scripts/migrate_all_tenants.php --apply    # apply across all tenants
 *   php scripts/migrate_all_tenants.php --db=nos_t_demo --apply
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$opts = getopt('', ['db::', 'apply']);
$apply = isset($opts['apply']);
$targetDb = isset($opts['db']) ? trim((string)$opts['db']) : '';

$root = dirname(__DIR__);
define('BASEPATH', $root . '/system/');
define('FCPATH', $root . '/');
require $root . '/application/libraries/Tenant_migration_runner.php';

$runner = new Tenant_migration_runner();
$mode = $apply ? 'APPLY' : 'DRY-RUN';

if ($targetDb !== '') {
    echo "[$mode] Running all tenant migrations on {$targetDb}\n";
    $res = $runner->migrateDatabase($targetDb, $apply);
    if (empty($res['ok'])) {
        fwrite(STDERR, "ERROR: " . ($res['error'] ?? 'Unknown') . "\n");
        exit(1);
    }
    foreach ($res['steps'] as $key => $actions) {
        echo "  [$key] " . count($actions) . " action(s)\n";
    }
    echo "Done.\n";
    exit(0);
}

echo "[$mode] Running all tenant migrations across ALL tenant databases\n";
$report = $runner->migrateAllTenants($apply);
foreach ($report['tenants'] as $t) {
    if (empty($t['ok'])) {
        echo "  [FAIL] {$t['db']}: {$t['error']}\n";
    } else {
        echo "  [OK]   {$t['db']}: " . count($t['steps']) . " migration packs\n";
    }
}
echo "Summary: {$report['succeeded']}/{$report['total_tenants']} succeeded, {$report['failed']} failed.\n";
exit($report['failed'] === 0 ? 0 : 1);
