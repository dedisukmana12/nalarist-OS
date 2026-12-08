<?php
/**
 * Daily SaaS Billing & Trial Lifecycle Cron Script (NOS-P1-15)
 *
 * Usage:
 *   php scripts/run_saas_billing_cron.php --dry-run
 *   php scripts/run_saas_billing_cron.php
 *   php scripts/run_saas_billing_cron.php --grace-days=7 --tenant=sman1demo
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

/**
 * Pure lifecycle transition evaluator for a single tenant row.
 *
 * @param array $tenant Row from saas_tenants
 * @param string|null $earliestOverdueDueDate Earliest unpaid invoice due_date (< $today), or null
 * @param string $today YYYY-MM-DD
 * @param int $graceDays Grace window in days before soft_readonly / suspended
 * @return array|null ['from' => string, 'to' => string, 'reason' => string, 'overdue_days' => int] or null if unchanged
 */
function nos_billing_cron_evaluate_tenant(array $tenant, ?string $earliestOverdueDueDate, string $today, int $graceDays = 7): ?array
{
    if (!empty($tenant['is_demo'])) {
        return null;
    }

    $status = strtolower(trim((string)($tenant['status'] ?? '')));
    if (in_array($status, ['suspended', 'expired'], true)) {
        return null;
    }

    $todayTs = strtotime($today . ' 00:00:00');
    if ($todayTs === false) {
        return null;
    }

    $graceDays = max(1, $graceDays);
    $trialEndsAt = !empty($tenant['trial_ends_at']) ? substr((string)$tenant['trial_ends_at'], 0, 10) : null;
    $expiredAt = !empty($tenant['expired_at']) ? substr((string)$tenant['expired_at'], 0, 10) : null;

    $calcOverdueDays = static function (?string $dateStr) use ($todayTs): ?int {
        if (!$dateStr) return null;
        $ts = strtotime($dateStr . ' 00:00:00');
        if ($ts === false || $ts >= $todayTs) return null;
        return (int)floor(($todayTs - $ts) / 86400);
    };

    $trialOverdue = $calcOverdueDays($trialEndsAt);
    $contractOverdue = $calcOverdueDays($expiredAt);
    $invoiceOverdue = $calcOverdueDays($earliestOverdueDueDate);

    $maxPaidOverdue = max($contractOverdue ?? 0, $invoiceOverdue ?? 0);

    if ($status === 'trial') {
        if ($trialOverdue !== null && $trialOverdue > 0) {
            $target = $trialOverdue > $graceDays ? 'soft_readonly' : 'grace_warning';
            return [
                'from' => $status,
                'to' => $target,
                'reason' => "Masa trial berakhir pada {$trialEndsAt} ({$trialOverdue} hari lalu).",
                'overdue_days' => $trialOverdue,
            ];
        }
        return null;
    }

    if ($status === 'active') {
        if ($maxPaidOverdue > 0) {
            $target = $maxPaidOverdue > $graceDays ? 'suspended' : 'grace_warning';
            $ref = $contractOverdue && $contractOverdue >= ($invoiceOverdue ?? 0)
                ? "kontrak berakhir {$expiredAt}"
                : "tagihan jatuh tempo {$earliestOverdueDueDate}";
            return [
                'from' => $status,
                'to' => $target,
                'reason' => "Masa langganan melewati batas ({$ref}, {$maxPaidOverdue} hari).",
                'overdue_days' => $maxPaidOverdue,
            ];
        }
        return null;
    }

    if (in_array($status, ['grace_warning', 'grace_period'], true)) {
        if ($maxPaidOverdue > $graceDays) {
            return [
                'from' => $status,
                'to' => 'suspended',
                'reason' => "Masa tenggang ({$graceDays} hari) terlewati ({$maxPaidOverdue} hari menunggak).",
                'overdue_days' => $maxPaidOverdue,
            ];
        }
        if ($maxPaidOverdue === 0 && $trialOverdue !== null && $trialOverdue > $graceDays) {
            $target = $trialOverdue > ($graceDays * 2) ? 'suspended' : 'soft_readonly';
            return [
                'from' => $status,
                'to' => $target,
                'reason' => "Trial berakhir {$trialOverdue} hari lalu tanpa aktivasi langganan.",
                'overdue_days' => $trialOverdue,
            ];
        }
        return null;
    }

    if ($status === 'soft_readonly') {
        $effectiveOverdue = max($maxPaidOverdue, $trialOverdue ?? 0);
        if ($effectiveOverdue > ($graceDays * 2)) {
            return [
                'from' => $status,
                'to' => 'suspended',
                'reason' => "Tenant dalam mode baca-saja melebihi batas {$effectiveOverdue} hari tanpa perpanjangan.",
                'overdue_days' => $effectiveOverdue,
            ];
        }
        return null;
    }

    return null;
}

if (!defined('NOS_BILLING_CRON_LIB_ONLY')) {
    $opts = getopt('', ['dry-run', 'grace-days::', 'tenant::', 'date::']);
    $dryRun = isset($opts['dry-run']);
    $graceDays = isset($opts['grace-days']) ? max(1, (int)$opts['grace-days']) : 7;
    $tenantFilter = isset($opts['tenant']) ? trim((string)$opts['tenant']) : '';
    $today = isset($opts['date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$opts['date'])
        ? (string)$opts['date']
        : date('Y-m-d');

    $root = dirname(__DIR__);
    $env = [];
    $envPath = $root . '/.env';
    if (is_file($envPath)) {
        foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$k, $v] = explode('=', $line, 2);
            $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
        }
    }
    $getEnv = static function (string $key, string $default = '') use ($env): string {
        $v = getenv($key);
        if ($v !== false && trim((string)$v) !== '') return trim((string)$v);
        return isset($env[$key]) && $env[$key] !== '' ? $env[$key] : $default;
    };

    $host = $getEnv('NOS_DB_HOST', 'localhost');
    $port = $getEnv('NOS_DB_PORT', '3306');
    $user = $getEnv('NOS_DB_USER', 'nos_app');
    $pass = $getEnv('NOS_DB_PASS', '');
    $masterDb = $getEnv('NOS_MASTER_DB', 'nos_saas_master');

    try {
        $pdo = new PDO(
            "mysql:host={$host};port={$port};dbname={$masterDb};charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
    } catch (Throwable $e) {
        fwrite(STDERR, "[ERROR] Gagal terhubung ke master DB {$masterDb}: " . $e->getMessage() . "\n");
        exit(1);
    }

    $sql = 'SELECT * FROM saas_tenants';
    $params = [];
    if ($tenantFilter !== '') {
        if (ctype_digit($tenantFilter)) {
            $sql .= ' WHERE id = ?';
            $params[] = (int)$tenantFilter;
        } else {
            $sql .= ' WHERE kode_tenant = ?';
            $params[] = $tenantFilter;
        }
    }
    $sql .= ' ORDER BY id ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tenants = $stmt->fetchAll();

    $hasInvoicesTable = (bool)$pdo->query("SHOW TABLES LIKE 'saas_invoices_b2b'")->fetchColumn();
    $hasAuditTable = (bool)$pdo->query("SHOW TABLES LIKE 'saas_owner_audit_logs'")->fetchColumn();

    $overdueByTenant = [];
    if ($hasInvoicesTable) {
        $invStmt = $pdo->prepare(
            "SELECT tenant_id, MIN(due_date) AS earliest_due
             FROM saas_invoices_b2b
             WHERE tenant_id IS NOT NULL
               AND status IN ('unpaid', 'partial', 'sent')
               AND due_date IS NOT NULL
               AND due_date < ?
             GROUP BY tenant_id"
        );
        $invStmt->execute([$today]);
        foreach ($invStmt->fetchAll() as $row) {
            $overdueByTenant[(int)$row['tenant_id']] = (string)$row['earliest_due'];
        }
    }

    $modeLabel = $dryRun ? 'DRY-RUN' : 'APPLY';
    echo "[{$modeLabel}] NOS SaaS Billing Cron (date={$today}, grace_days={$graceDays}, tenants=" . count($tenants) . ")\n";

    $checked = 0;
    $transitioned = 0;
    $skipped = 0;

    $updateStmt = $pdo->prepare('UPDATE saas_tenants SET status = ? WHERE id = ? AND status = ?');
    $auditStmt = $hasAuditTable
        ? $pdo->prepare(
            'INSERT INTO saas_owner_audit_logs (actor_id, actor_role, action, target_type, target_id, reason, details_json)
             VALUES (NULL, ?, ?, ?, ?, ?, ?)'
        )
        : null;

    foreach ($tenants as $tenant) {
        $checked++;
        $tid = (int)$tenant['id'];
        $kode = (string)($tenant['kode_tenant'] ?? '');
        $eval = nos_billing_cron_evaluate_tenant(
            $tenant,
            $overdueByTenant[$tid] ?? null,
            $today,
            $graceDays
        );

        if ($eval === null) {
            $skipped++;
            continue;
        }

        $transitioned++;
        echo "  [{$modeLabel}] #{$tid} ({$kode}): {$eval['from']} -> {$eval['to']} | {$eval['reason']}\n";

        if (!$dryRun) {
            $pdo->beginTransaction();
            try {
                $updateStmt->execute([$eval['to'], $tid, $eval['from']]);
                if ($updateStmt->rowCount() > 0 && $auditStmt !== null) {
                    $details = json_encode([
                        'from' => $eval['from'],
                        'to' => $eval['to'],
                        'overdue_days' => $eval['overdue_days'],
                        'cron_date' => $today,
                    ], JSON_UNESCAPED_UNICODE);
                    $auditStmt->execute([
                        'system',
                        'cron_billing_lifecycle',
                        'tenant',
                        (string)$tid,
                        $eval['reason'],
                        $details ?: '{}',
                    ]);
                }
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                fwrite(STDERR, "  [ERROR] Gagal memperbarui tenant #{$tid} ({$kode}): " . $e->getMessage() . "\n");
                exit(1);
            }
        }
    }

    echo "Summary: checked={$checked}, transitions={$transitioned}, unchanged={$skipped}, dry_run=" . ($dryRun ? 'true' : 'false') . "\n";
    exit(0);
}
