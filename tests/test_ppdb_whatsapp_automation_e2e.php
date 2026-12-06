<?php
/**
 * E2E Test — NOS PPDB WhatsApp Automation & Autoblast (Sandbox Mode — ZERO real WhatsApp sends).
 * Run: php tests/test_ppdb_whatsapp_automation_e2e.php
 */
define('BASEPATH', __DIR__ . '/../system/');
require_once __DIR__ . '/helpers/env_loader.php';

$env = load_nos_env();
$domain = getenv('NOS_TEST_HOST') ?: 'demo.nos.mabojongjati.duckdns.org';
$pdo = new PDO(
    'mysql:host=' . ($env['NOS_DB_HOST'] ?? 'localhost') . ';dbname=nos_t_demo;charset=utf8mb4',
    $env['NOS_DB_USER'] ?? 'nos_app',
    $env['NOS_DB_PASS'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$marker = 'PWA' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$fails = 0;
$cookies = [];
$tokens = [];
$created = ['user' => [], 'peserta' => [], 'gelombang' => [], 'jalur' => [], 'assign' => [], 'tpl' => [], 'camp' => []];
$waCfgBefore = $pdo->query('SELECT * FROM wa_config WHERE id=1')->fetch(PDO::FETCH_ASSOC);
$auditStartId = (int)$pdo->query('SELECT COALESCE(MAX(id_log), 0) FROM audit_logs')->fetchColumn();
$msgStartId = (int)$pdo->query('SELECT COALESCE(MAX(id), 0) FROM ppdb_wa_messages')->fetchColumn();

function reqWa(string $role, string $method, string $path, ?array $body = null, array $extraHeaders = [], bool $withCsrf = true): array
{
    global $domain, $cookies, $tokens;
    if (!isset($cookies[$role])) $cookies[$role] = sys_get_temp_dir() . '/nos_pwa_' . $role . '_' . getmypid() . '.txt';
    $headers = array_merge(['Accept: application/json'], $extraHeaders);
    if ($body !== null && $withCsrf && !empty($tokens[$role])) $headers[] = 'X-CSRF-TOKEN: ' . $tokens[$role];
    $ch = curl_init('https://' . $domain . $path);
    $opts = [
        CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookies[$role],
        CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 60,
    ];
    if ($body !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($body);
        $headers[] = 'Content-Type: application/json';
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $text = substr((string)$raw, $hSize);
    $json = json_decode($text, true);
    if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $code, 'body' => $text, 'json' => $json];
}

function apiWa(string $role, string $method, string $path, ?array $body = null, array $extraHeaders = [], bool $withCsrf = true): array
{
    return reqWa($role, $method, '/api/v1' . $path, $body, $extraHeaders, $withCsrf);
}

function checkWa(string $label, bool $ok, string $detail = ''): void
{
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $label . ($detail !== '' ? " — $detail" : '') . "\n";
    if (!$ok) $fails++;
}

function loginWa(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_pwa_' . $role . '_' . getmypid() . '.txt';
    $tokens[$role] = '';
    $auth = reqWa($role, 'GET', '/auth');
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $m);
    $tokens[$role] = $m[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login');
    curl_setopt_array($ch, [
        CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookies[$role],
        CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]]),
    ]);
    curl_exec($ch);
    curl_close($ch);
    $boot = apiWa($role, 'GET', '/bootstrap');
    checkWa("$role login/bootstrap -> 200", $boot['code'] === 200, 'HTTP ' . $boot['code']);
}

function seedUserWa(string $suffix, string $group): array
{
    global $pdo, $marker, $created;
    $identity = strtolower($marker . '_' . $suffix);
    $password = bin2hex(random_bytes(8));
    $pdo->prepare('INSERT INTO users (ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES (?,?,?,?,?,1,?,?,?)')
        ->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Test', $suffix, '081234567890']);
    $uid = (int)$pdo->lastInsertId();
    $created['user'][] = $uid;
    $gid = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn();
    $pdo->prepare('INSERT INTO users_groups (user_id,group_id) VALUES (?,?)')->execute([$uid, $gid]);
    return [$identity, $password, $uid];
}

function assignRoleWa(int $userId, string $roleCode, int $tp): void
{
    global $pdo, $created;
    $roleId = (int)$pdo->query('SELECT id FROM ppdb_roles WHERE code=' . $pdo->quote($roleCode))->fetchColumn();
    if ($roleId > 0) {
        $pdo->prepare('INSERT INTO ppdb_committee_assignments (user_id, role_id, id_tp, status, assigned_by) VALUES (?,?,?,?,1)')
            ->execute([$userId, $roleId, $tp, 'active']);
        $created['assign'][] = (int)$pdo->lastInsertId();
    }
}

$cleanup = static function () use (&$created, &$cookies, $pdo, $waCfgBefore, $auditStartId, $msgStartId): void {
    $pdo->exec("DELETE FROM ppdb_wa_messages WHERE id > $msgStartId");
    foreach ($created['camp'] as $cid) $pdo->exec("DELETE FROM ppdb_wa_campaigns WHERE id=$cid");
    foreach ($created['tpl'] as $tid) $pdo->exec("DELETE FROM ppdb_wa_templates WHERE id=$tid");
    foreach ($created['peserta'] as $pid) {
        $pdo->exec("DELETE FROM ppdb_parent_notifications WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_notification_preferences WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_promotion_history WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_berkas WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_peserta WHERE id=$pid");
    }
    foreach ($created['assign'] as $aid) $pdo->exec("DELETE FROM ppdb_committee_assignments WHERE id=$aid");
    foreach ($created['gelombang'] as $gid) $pdo->exec("DELETE FROM ppdb_gelombang WHERE id=$gid");
    foreach ($created['jalur'] as $jid) $pdo->exec("DELETE FROM ppdb_jalur WHERE id=$jid");
    foreach ($created['user'] as $uid) {
        $pdo->exec("DELETE FROM users_groups WHERE user_id=$uid");
        $pdo->exec("DELETE FROM log WHERE id_user=$uid");
        $pdo->exec("DELETE FROM users WHERE id=$uid");
    }
    $pdo->exec("DELETE FROM audit_logs WHERE id_log > $auditStartId");
    if ($waCfgBefore) {
        $cols = array_keys($waCfgBefore);
        $set = implode(',', array_map(static function ($c) { return "`$c`=?"; }, $cols));
        $pdo->prepare("UPDATE wa_config SET $set WHERE id=1")->execute(array_values($waCfgBefore));
    }
    foreach ($cookies as $c) if (is_file($c)) @unlink($c);
};
register_shutdown_function($cleanup);

echo "== NOS PPDB WhatsApp Automation & Autoblast E2E (Sandbox) ==\n";

[$guruId, $guruPass, $guruUid] = seedUserWa('guru_unauth', 'guru');
[$penentuId, $penentuPass, $penentuUid] = seedUserWa('ppdb_penentu', 'guru');
[$sekrId, $sekrPass, $sekrUid] = seedUserWa('ppdb_sekr', 'guru');
assignRoleWa($penentuUid, 'ppdb_penentu_kelulusan', $tp);
assignRoleWa($sekrUid, 'ppdb_sekretaris', $tp);

loginWa('admin', 'admin', 'admin123');
loginWa('guru', $guruId, $guruPass);
loginWa('penentu', $penentuId, $penentuPass);
loginWa('sekretaris', $sekrId, $sekrPass);

// 1. Role & Permission check
checkWa('Unauthorized user denied on /api/v1/ppdb/wa/overview -> 403', apiWa('guru', 'GET', '/ppdb/wa/overview')['code'] === 403);
$ov = apiWa('admin', 'GET', '/ppdb/wa/overview');
checkWa('Authorized admin loads WA Center overview with 12 default templates', $ov['code'] === 200 && count($ov['json']['data']['templates'] ?? []) >= 12);

// 2. Configure Sandbox mode + Webhook Secret (NEVER real WA sends) & verify secrets are not leaked
$webhookSecret = 'whsec_' . bin2hex(random_bytes(8));
$cfgSave = apiWa('admin', 'POST', '/ppdb/wa/config/save', [
    'mode' => 'sandbox',
    'provider' => 'sandbox',
    'api_url' => '',
    'api_token' => 'secret_token_should_not_leak',
    'webhook_secret' => $webhookSecret,
    'webhook_verify_token' => 'verify_nos_123',
    'maks_percobaan' => 3,
    'rate_limit_per_minute' => 50,
]);
checkWa('Config saved in sandbox mode without leaking api_token/webhook_secret',
    $cfgSave['code'] === 200 &&
    ($cfgSave['json']['data']['config']['has_api_token'] ?? false) === true &&
    strpos($cfgSave['body'], 'secret_token_should_not_leak') === false &&
    strpos($cfgSave['body'], $webhookSecret) === false
);

$connTest = apiWa('admin', 'POST', '/ppdb/wa/connection/test', []);
checkWa('Sandbox connection test -> connected', $connTest['code'] === 200 && ($connTest['json']['data']['ok'] ?? false) === true);

// 3. Template Manager & PII Protection
$piiTpl = apiWa('admin', 'POST', '/ppdb/wa/templates/save', [
    'name' => 'Bad PII Template', 'category' => 'bulk_blast', 'body' => 'Halo {{nama_siswa}}, NIK anda {{nik}}',
]);
checkWa('Template containing {{nik}} is BLOCKED -> 422 PII_BLOCKED', $piiTpl['code'] === 422 && ($piiTpl['json']['code'] ?? '') === 'PII_BLOCKED');

$goodTpl = apiWa('admin', 'POST', '/ppdb/wa/templates/save', [
    'name' => $marker . ' Blast Custom',
    'category' => 'bulk_blast',
    'body' => 'Yth {{nama_orang_tua}}, info untuk {{nama_siswa}} ({{nomor_pendaftaran}}) di {{nama_sekolah}}: {{status_pendaftaran}}.',
    'is_active' => true,
]);
$tplId = (int)($goodTpl['json']['data']['id'] ?? 0);
if ($tplId > 0) $created['tpl'][] = $tplId;
checkWa('Custom blast template saved -> 200', $goodTpl['code'] === 200 && $tplId > 0);

// 4. Seed wave, jalur, 2 applicants (1 consented with parent phone, 1 opted-out)
$pdo->prepare('INSERT INTO ppdb_gelombang (nama,id_tp,tgl_mulai,tgl_selesai,jadwal_seleksi,batas_daftar_ulang,kuota,biaya_daftar,aktif) VALUES (?,?,?,?,?,?,100,0,1)')
    ->execute([$marker . ' Gel 1', $tp, date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+10 days')), 'Sabtu, 20 Juni 2026', '2026-06-30']);
$waveId = (int)$pdo->lastInsertId();
$created['gelombang'][] = $waveId;

$pdo->prepare('INSERT INTO ppdb_jalur (kode,nama,aktif) VALUES (?,?,1)')->execute([$marker . '-J1', 'Jalur Prestasi']);
$jalurId = (int)$pdo->lastInsertId();
$created['jalur'][] = $jalurId;

$pdo->prepare('INSERT INTO ppdb_peserta (no_peserta,gelombang_id,jalur_id,nisn,nama_lengkap,jenis_kelamin,no_hp,nama_ayah,nohp_ayah,biaya_daftar,status_bayar,status_berkas,status_kelulusan,status_daftar_ulang,wa_consent,wa_opt_out,auth_pin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
    ->execute([$marker . '-001', $waveId, $jalurId, (string)random_int(1000000000, 1999999999), $marker . ' Siswa Satu', 'L', '081111111111', 'Bapak Budi', '081234560001', 0, 'gratis', 'belum_lengkap', 'proses', 'belum', 1, 0, '1234']);
$p1 = (int)$pdo->lastInsertId();
$created['peserta'][] = $p1;

$pdo->prepare('INSERT INTO ppdb_peserta (no_peserta,gelombang_id,jalur_id,nisn,nama_lengkap,jenis_kelamin,no_hp,nama_ayah,nohp_ayah,biaya_daftar,status_bayar,status_berkas,status_kelulusan,status_daftar_ulang,wa_consent,wa_opt_out,auth_pin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
    ->execute([$marker . '-002', $waveId, $jalurId, (string)random_int(1000000000, 1999999999), $marker . ' Siswa OptOut', 'P', '081111111112', 'Bapak Andi', '081234560002', 0, 'gratis', 'belum_lengkap', 'proses', 'belum', 1, 1, '1234']);
$p2 = (int)$pdo->lastInsertId();
$created['peserta'][] = $p2;

// 5. Real status change triggers automatic WhatsApp notification to parent phone (6281234560001)
$sel1 = apiWa('penentu', 'POST', '/ppdb/selection/decide', ['peserta_id' => $p1, 'status_kelulusan' => 'lulus', 'catatan_seleksi' => 'Lulus']);
$sel1Repeat = apiWa('penentu', 'POST', '/ppdb/selection/decide', ['peserta_id' => $p1, 'status_kelulusan' => 'lulus', 'catatan_seleksi' => 'Lulus ulang']);
$qMsgs = $pdo->query("SELECT * FROM ppdb_wa_messages WHERE peserta_id=$p1 AND event_key IN ('accepted','awaiting_reregistration')")->fetchAll(PDO::FETCH_ASSOC);
checkWa('Selection LULUS queues accepted + awaiting_reregistration to parent phone (deduped on repeat)',
    $sel1['code'] === 200 && count($qMsgs) === 2 && $qMsgs[0]['phone'] === '6281234560001' && $qMsgs[0]['recipient_role'] === 'ayah'
);

// Opted-out applicant gets skipped_opt_out (NOT queued for delivery)
$sel2 = apiWa('penentu', 'POST', '/ppdb/selection/decide', ['peserta_id' => $p2, 'status_kelulusan' => 'lulus']);
$optMsgs = $pdo->query("SELECT delivery_status FROM ppdb_wa_messages WHERE peserta_id=$p2 AND event_key='accepted'")->fetchAll(PDO::FETCH_COLUMN);
checkWa('Opt-out respected: opted-out parent is recorded as skipped_opt_out', count($optMsgs) === 1 && $optMsgs[0] === 'skipped_opt_out');

// Daftar Ulang completed triggers reregistration_completed
$du1 = apiWa('sekretaris', 'POST', '/ppdb/daftar-ulang/verify', ['peserta_id' => $p1, 'status_daftar_ulang' => 'selesai', 'catatan' => 'OK']);
$duMsg = $pdo->query("SELECT * FROM ppdb_wa_messages WHERE peserta_id=$p1 AND event_key='reregistration_completed'")->fetch(PDO::FETCH_ASSOC);
checkWa('Daftar Ulang selesai triggers reregistration_completed notification', $du1['code'] === 200 && $duMsg && $duMsg['delivery_status'] === 'queued');

// 6. Bulk Blast: filter + preview + confirm + duplicate blast protection
$prev = apiWa('admin', 'POST', '/ppdb/wa/blast/preview', [
    'filters' => ['gelombang_id' => $waveId],
    'template_id' => $tplId,
    'message_body' => '',
]);
$blastIdem = (string)($prev['json']['data']['idempotency_key'] ?? '');
checkWa('Bulk blast preview filters wave, excludes opt-out, renders personalized sample',
    $prev['code'] === 200 &&
    (int)($prev['json']['data']['total_matched'] ?? 0) === 2 &&
    (int)($prev['json']['data']['eligible_count'] ?? 0) === 1 &&
    (int)($prev['json']['data']['skipped_opt_out'] ?? 0) === 1 &&
    strpos((string)($prev['json']['data']['sample_previews'][0]['rendered_message'] ?? ''), 'Bapak Budi') !== false
);

$noConfirm = apiWa('admin', 'POST', '/ppdb/wa/blast/execute', [
    'name' => $marker . ' Blast', 'filters' => ['gelombang_id' => $waveId], 'template_id' => $tplId, 'idempotency_key' => $blastIdem, 'confirm_blast' => false,
]);
checkWa('Bulk blast BLOCKED without operator confirmation -> 422 CONFIRMATION_REQUIRED', $noConfirm['code'] === 422 && ($noConfirm['json']['code'] ?? '') === 'CONFIRMATION_REQUIRED');

$exec = apiWa('admin', 'POST', '/ppdb/wa/blast/execute', [
    'name' => $marker . ' Blast', 'filters' => ['gelombang_id' => $waveId], 'template_id' => $tplId, 'idempotency_key' => $blastIdem, 'confirm_blast' => true,
]);
$campId = (int)($exec['json']['data']['campaign_id'] ?? 0);
if ($campId > 0) $created['camp'][] = $campId;
checkWa('Confirmed bulk blast queued -> 201', $exec['code'] === 201 && $campId > 0 && (int)($exec['json']['data']['queued_count'] ?? 0) === 1);

$dupBlast = apiWa('admin', 'POST', '/ppdb/wa/blast/execute', [
    'name' => $marker . ' Blast', 'filters' => ['gelombang_id' => $waveId], 'template_id' => $tplId, 'idempotency_key' => $blastIdem, 'confirm_blast' => true,
]);
checkWa('Duplicate bulk blast submission BLOCKED -> 409 DUPLICATE_BLAST', $dupBlast['code'] === 409 && ($dupBlast['json']['code'] ?? '') === 'DUPLICATE_BLAST');

// 7. Process Queue in Sandbox Mode -> queued becomes sent with sandbox provider_message_id
$proc = apiWa('admin', 'POST', '/ppdb/wa/queue/process', ['limit' => 20, 'ignore_schedule' => true]);
checkWa('Queue worker dispatches queued messages in sandbox mode -> sent',
    $proc['code'] === 200 && (int)($proc['json']['data']['sent'] ?? 0) >= 4
);

// 8. Authenticated Webhook updates delivery status: sent -> delivered -> read (invalid signature rejected 401)
$sentRow = $pdo->query("SELECT id, provider_message_id FROM ppdb_wa_messages WHERE peserta_id=$p1 AND delivery_status='sent' AND provider_message_id IS NOT NULL LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$badWh = apiWa('anon', 'POST', '/public/ppdb/wa/webhook', ['provider_message_id' => $sentRow['provider_message_id'], 'status' => 'delivered'], ['X-Hub-Signature-256: sha256=invalid'], false);
checkWa('Webhook with invalid HMAC signature REJECTED -> 401', $badWh['code'] === 401);

$whPayload = ['provider_message_id' => $sentRow['provider_message_id'], 'status' => 'read'];
$whRaw = json_encode($whPayload);
$validSig = 'sha256=' . hash_hmac('sha256', $whRaw, $webhookSecret);
$goodWh = apiWa('anon', 'POST', '/public/ppdb/wa/webhook', $whPayload, ['X-Hub-Signature-256: ' . $validSig], false);
$afterWhStatus = (string)$pdo->query("SELECT delivery_status FROM ppdb_wa_messages WHERE id=" . (int)$sentRow['id'])->fetchColumn();
checkWa('Webhook with valid HMAC-SHA256 updates delivery_status -> read', $goodWh['code'] === 200 && $afterWhStatus === 'read');

// 9. Delivery monitoring endpoint returns history & stats
$hist = apiWa('admin', 'GET', '/ppdb/wa/messages?per_page=20');
checkWa('Delivery monitoring endpoint returns messages & stats', $hist['code'] === 200 && count($hist['json']['data']['items'] ?? []) >= 4);

echo $fails === 0 ? "\nALL PPDB WHATSAPP E2E CHECKS PASSED!\n" : "\nFAILED CHECKS: $fails\n";
exit($fails === 0 ? 0 : 1);
