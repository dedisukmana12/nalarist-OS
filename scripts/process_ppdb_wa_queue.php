<?php
/**
 * Background Queue Worker for PPDB WhatsApp Notifications (cron-ready).
 *
 * Usage:
 *   php scripts/process_ppdb_wa_queue.php --db=nos_t_demo --limit=20
 * Cron example (every minute):
 *   * * * * * php /var/www/nos/scripts/process_ppdb_wa_queue.php --db=nos_t_demo --limit=20 >> /var/www/nos/storage/logs/ppdb_wa_worker.log 2>&1
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only\n");
}

$opts = getopt('', ['db:', 'limit::']);
$db = $opts['db'] ?? '';
$limit = max(1, min(100, (int)($opts['limit'] ?? 20)));
if (!preg_match('/^nos_(t_[a-z0-9_]+|staging)$/', $db)) {
    fwrite(STDERR, "Required: --db=nos_t_<kode> or --db=nos_staging\n");
    exit(2);
}

$root = dirname(__DIR__);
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

$hasTbl = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'ppdb_wa_messages'")->fetchColumn();
if ($hasTbl !== 1) {
    echo "[" . date('c') . "] $db: ppdb_wa_messages not migrated, skipping.\n";
    exit(0);
}

$cfg = $pdo->query("SELECT * FROM wa_config WHERE id = 1")->fetch(PDO::FETCH_OBJ);
$mode = $cfg ? (string)$cfg->mode : 'app_only';
$provider = $cfg ? (string)$cfg->provider : 'fonnte';
$rateLimit = ($cfg && isset($cfg->rate_limit_per_minute) && (int)$cfg->rate_limit_per_minute > 0) ? (int)$cfg->rate_limit_per_minute : 30;

$sentLastMin = (int)$pdo->query("SELECT COUNT(*) FROM ppdb_wa_messages WHERE sent_at >= DATE_SUB(NOW(), INTERVAL 60 SECOND)")->fetchColumn();
$slots = max(0, $rateLimit - $sentLastMin);
if ($slots === 0) {
    echo "[" . date('c') . "] $db: rate limit reached ($rateLimit/min).\n";
    exit(0);
}

$batch = min($limit, $slots);
$pdo->beginTransaction();
$rows = $pdo->query("SELECT * FROM ppdb_wa_messages WHERE delivery_status IN ('queued','failed') AND attempts < max_attempts AND next_retry_at <= NOW() ORDER BY next_retry_at ASC, id ASC LIMIT $batch FOR UPDATE")->fetchAll(PDO::FETCH_OBJ);
if ($rows) {
    $ids = implode(',', array_map(static function ($r) { return (int)$r->id; }, $rows));
    $pdo->exec("UPDATE ppdb_wa_messages SET delivery_status = 'processing' WHERE id IN ($ids)");
}
$pdo->commit();

$sent = 0; $failed = 0; $dead = 0;
foreach ($rows as $row) {
    $attempts = (int)$row->attempts + 1;
    $ok = false; $msgId = null; $err = null; $usedMode = $mode;

    if ($mode === 'sandbox' || ($mode === 'cloud_api' && $provider === 'sandbox')) {
        $ok = true; $usedMode = 'sandbox'; $msgId = 'sandbox_' . bin2hex(random_bytes(8));
    } elseif ($mode === 'app_only') {
        $err = 'Mode WA nonaktif (app_only).';
    } elseif ($mode === 'cloud_api' && $provider === 'meta_cloud_api') {
        $phoneId = trim((string)($cfg->phone_number_id ?? ''));
        $token = trim((string)($cfg->api_token ?? ''));
        if ($phoneId === '' || $token === '') {
            $err = 'Phone Number ID / Access Token belum diisi.';
        } else {
            $url = 'https://graph.facebook.com/v20.0/' . rawurlencode($phoneId) . '/messages';
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode(['messaging_product' => 'whatsapp', 'recipient_type' => 'individual', 'to' => $row->phone, 'type' => 'text', 'text' => ['preview_url' => false, 'body' => $row->message_body]], JSON_UNESCAPED_UNICODE),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $token],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 12,
            ]);
            $raw = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $cErr = curl_error($ch);
            curl_close($ch);
            $json = json_decode((string)$raw, true);
            if ($raw !== false && $code >= 200 && $code < 300 && !empty($json['messages'][0]['id'])) {
                $ok = true; $msgId = (string)$json['messages'][0]['id']; $usedMode = 'cloud_api:meta_cloud_api';
            } else {
                $err = $raw === false ? ('cURL: ' . $cErr) : ("HTTP $code: " . ($json['error']['message'] ?? substr((string)$raw, 0, 180)));
            }
        }
    } else {
        $err = 'Jalankan via API/WhatsappGateway untuk mode ' . $mode . ':' . $provider;
    }

    if ($ok) {
        $sent++;
        $pdo->prepare("UPDATE ppdb_wa_messages SET delivery_status='sent', provider_mode=?, provider_message_id=?, attempts=?, sent_at=NOW(), failed_reason=NULL WHERE id=?")
            ->execute([$usedMode, $msgId, $attempts, (int)$row->id]);
    } else {
        $isDead = $attempts >= (int)$row->max_attempts;
        if ($isDead) $dead++; else $failed++;
        $backoff = (int)(60 * pow(2, max(0, $attempts - 1)));
        $pdo->prepare("UPDATE ppdb_wa_messages SET delivery_status=?, provider_mode=?, attempts=?, next_retry_at=DATE_ADD(NOW(), INTERVAL ? SECOND), failed_reason=? WHERE id=?")
            ->execute([$isDead ? 'dead_letter' : 'failed', $usedMode, $attempts, $backoff, substr((string)$err, 0, 255), (int)$row->id]);
    }
}

echo "[" . date('c') . "] $db: processed=" . count($rows) . " sent=$sent failed=$failed dead_letter=$dead\n";
