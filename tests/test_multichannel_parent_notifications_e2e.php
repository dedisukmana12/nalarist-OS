<?php
/**
 * E2E Test — NOS Multi-Channel Parent Notification & Admission Tracking
 * (WhatsApp + Android FCM Sandbox Push + In-App + Parent Web Portal).
 * Run: php tests/test_multichannel_parent_notifications_e2e.php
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

$marker = 'MCH' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$fails = 0;
$cookies = [];
$tokens = [];
$created = ['user' => [], 'peserta' => [], 'gelombang' => [], 'jalur' => [], 'assign' => [], 'fcm' => []];
$auditStartId = (int)$pdo->query('SELECT COALESCE(MAX(id_log), 0) FROM audit_logs')->fetchColumn();

function reqM(string $role, string $method, string $path, ?array $body = null, bool $withCsrf = true): array
{
    global $domain, $cookies, $tokens;
    if (!isset($cookies[$role])) $cookies[$role] = sys_get_temp_dir() . '/nos_mch_' . $role . '_' . getmypid() . '.txt';
    $headers = ['Accept: application/json'];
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

function apiM(string $role, string $method, string $path, ?array $body = null, bool $withCsrf = true): array
{
    return reqM($role, $method, '/api/v1' . $path, $body, $withCsrf);
}

function checkM(string $label, bool $ok, string $detail = ''): void
{
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $label . ($detail !== '' ? " — $detail" : '') . "\n";
    if (!$ok) $fails++;
}

function loginM(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_mch_' . $role . '_' . getmypid() . '.txt';
    $tokens[$role] = '';
    $auth = reqM($role, 'GET', '/auth');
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
    $boot = apiM($role, 'GET', '/bootstrap');
    checkM("$role login/bootstrap -> 200", $boot['code'] === 200, 'HTTP ' . $boot['code']);
}

function seedUserM(string $suffix, string $group): array
{
    global $pdo, $marker, $created;
    $identity = strtolower($marker . '_' . $suffix);
    $password = bin2hex(random_bytes(8));
    $pdo->prepare('INSERT INTO users (ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES (?,?,?,?,?,1,?,?,?)')
        ->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Parent', $suffix, '081234567890']);
    $uid = (int)$pdo->lastInsertId();
    $created['user'][] = $uid;
    $gid = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn();
    $pdo->prepare('INSERT INTO users_groups (user_id,group_id) VALUES (?,?)')->execute([$uid, $gid]);
    return [$identity, $password, $uid];
}

$cleanup = static function () use (&$created, &$cookies, $pdo, $auditStartId): void {
    foreach ($created['fcm'] as $tok) {
        $pdo->prepare('DELETE FROM fcm_device_tokens WHERE device_token=?')->execute([$tok]);
    }
    foreach ($created['peserta'] as $pid) {
        $pdo->exec("DELETE FROM ppdb_parent_notifications WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_notification_preferences WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_wa_messages WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_promotion_history WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_peserta WHERE id=$pid");
    }
    foreach ($created['assign'] as $aid) $pdo->exec("DELETE FROM ppdb_committee_assignments WHERE id=$aid");
    foreach ($created['gelombang'] as $gid) $pdo->exec("DELETE FROM ppdb_gelombang WHERE id=$gid");
    foreach ($created['jalur'] as $jid) $pdo->exec("DELETE FROM ppdb_jalur WHERE id=$jid");
    foreach ($created['user'] as $uid) {
        $pdo->exec("DELETE FROM fcm_device_tokens WHERE user_id=$uid");
        $pdo->exec("DELETE FROM users_groups WHERE user_id=$uid");
        $pdo->exec("DELETE FROM log WHERE id_user=$uid");
        $pdo->exec("DELETE FROM users WHERE id=$uid");
    }
    $pdo->exec("DELETE FROM audit_logs WHERE id_log > $auditStartId");
    foreach ($cookies as $c) if (is_file($c)) @unlink($c);
};
register_shutdown_function($cleanup);

echo "== NOS Multi-Channel Parent Notification & Admission Tracking E2E ==\n";

// Seed Parent A, Parent B, and PPDB Penentu
[$parentAId, $parentAPass, $parentAUid] = seedUserM('ortu_a', 'orangtua');
[$parentBId, $parentBPass, $parentBUid] = seedUserM('ortu_b', 'orangtua');
[$penentuId, $penentuPass, $penentuUid] = seedUserM('penentu', 'guru');
$roleId = (int)$pdo->query("SELECT id FROM ppdb_roles WHERE code='ppdb_penentu_kelulusan'")->fetchColumn();
$pdo->prepare('INSERT INTO ppdb_committee_assignments (user_id, role_id, id_tp, status, assigned_by) VALUES (?,?,?,?,1)')
    ->execute([$penentuUid, $roleId, $tp, 'active']);
$created['assign'][] = (int)$pdo->lastInsertId();

loginM('parentA', $parentAId, $parentAPass);
loginM('parentB', $parentBId, $parentBPass);
loginM('penentu', $penentuId, $penentuPass);

// Seed wave, jalur, Applicant A (linked to Parent A), Applicant B (linked to Parent B)
$pdo->prepare('INSERT INTO ppdb_gelombang (nama,id_tp,tgl_mulai,tgl_selesai,jadwal_seleksi,batas_daftar_ulang,kuota,biaya_daftar,aktif) VALUES (?,?,?,?,?,?,100,0,1)')
    ->execute([$marker . ' Gel 1', $tp, date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+10 days')), 'Rabu, 24 Juni 2026', '2026-07-05']);
$waveId = (int)$pdo->lastInsertId();
$created['gelombang'][] = $waveId;

$pdo->prepare('INSERT INTO ppdb_jalur (kode,nama,aktif) VALUES (?,?,1)')->execute([$marker . '-J1', 'Jalur Zonasi']);
$jalurId = (int)$pdo->lastInsertId();
$created['jalur'][] = $jalurId;

$pinA = '5678';
$pdo->prepare('INSERT INTO ppdb_peserta (no_peserta,gelombang_id,jalur_id,nisn,nik,nama_lengkap,jenis_kelamin,no_hp,nama_ayah,nohp_ayah,biaya_daftar,status_bayar,status_berkas,status_kelulusan,status_daftar_ulang,parent_user_id,auth_pin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
    ->execute([$marker . '-A', $waveId, $jalurId, (string)random_int(1000000000, 1999999999), '3201010101120001', $marker . ' Anak A', 'L', '081200000001', 'Ayah A', '081200000011', 0, 'gratis', 'lengkap', 'proses', 'belum', $parentAUid, password_hash($pinA, PASSWORD_BCRYPT)]);
$pA = (int)$pdo->lastInsertId();
$created['peserta'][] = $pA;

$pdo->prepare('INSERT INTO ppdb_peserta (no_peserta,gelombang_id,jalur_id,nisn,nik,nama_lengkap,jenis_kelamin,no_hp,nama_ayah,nohp_ayah,biaya_daftar,status_bayar,status_berkas,status_kelulusan,status_daftar_ulang,parent_user_id,auth_pin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
    ->execute([$marker . '-B', $waveId, $jalurId, (string)random_int(1000000000, 1999999999), '3201010101120002', $marker . ' Anak B', 'P', '081200000002', 'Ayah B', '081200000022', 0, 'gratis', 'lengkap', 'proses', 'belum', $parentBUid, password_hash('9999', PASSWORD_BCRYPT)]);
$pB = (int)$pdo->lastInsertId();
$created['peserta'][] = $pB;

// 1. Android Parent App registers FCM token (sandbox_) -> refresh -> bound to Parent A
$tok1 = 'sandbox_fcm_' . bin2hex(random_bytes(6));
$tok2 = 'sandbox_fcm_' . bin2hex(random_bytes(6));
$created['fcm'][] = $tok1;
$created['fcm'][] = $tok2;

$regTok = apiM('parentA', 'POST', '/mobile/device/register', ['device_token' => $tok1, 'device_type' => 'android', 'app_role' => 'orangtua']);
checkM('Android Parent A registers FCM token -> 200', $regTok['code'] === 200 && !empty($regTok['json']['data']['registered']));

$refTok = apiM('parentA', 'POST', '/mobile/token/refresh', ['old_device_token' => $tok1, 'new_device_token' => $tok2]);
checkM('Android Parent A refreshes FCM token -> 200', $refTok['code'] === 200 && !empty($refTok['json']['data']['refreshed']));

// 2. Penentu approves selection (lulus) for Anak A -> fans out to ALL 3 channels (In-App/Web + WhatsApp + Android Push)
$selA = apiM('penentu', 'POST', '/ppdb/selection/decide', ['peserta_id' => $pA, 'status_kelulusan' => 'lulus', 'catatan_seleksi' => 'Lulus Zonasi']);
$selADup = apiM('penentu', 'POST', '/ppdb/selection/decide', ['peserta_id' => $pA, 'status_kelulusan' => 'lulus', 'catatan_seleksi' => 'Lulus Zonasi']);
checkM('Selection LULUS succeeds -> 200', $selA['code'] === 200);

$inAppRows = $pdo->query("SELECT * FROM ppdb_parent_notifications WHERE peserta_id=$pA ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
$waRows = $pdo->query("SELECT * FROM ppdb_wa_messages WHERE peserta_id=$pA")->fetchAll(PDO::FETCH_ASSOC);
$chJson = !empty($inAppRows[0]['channel_results_json']) ? json_decode($inAppRows[0]['channel_results_json'], true) : [];

checkM('Single status change fans out to In-App + WhatsApp + Android Push without duplicates on repeat',
    count($inAppRows) === 2 &&
    count($waRows) === 2 &&
    ($chJson['in_app']['status'] ?? '') === 'delivered' &&
    ($chJson['push']['status'] ?? '') === 'sent' &&
    (int)($chJson['push']['sent_count'] ?? 0) === 1 &&
    strpos((string)$inAppRows[0]['body'], '3201010101120001') === false &&
    strpos((string)$inAppRows[0]['deep_link'], 'nos://ppdb/admission/' . $pA) === 0
);

// 3. Authenticated Parent App API: Parent A sees Anak A, Parent B is DENIED (403) on Anak A!
$listA = apiM('parentA', 'GET', '/orangtua/admission/list');
checkM('Parent A admission list shows Anak A with canonical stage, timeline, unread badge',
    $listA['code'] === 200 &&
    count($listA['json']['data']['items'] ?? []) === 1 &&
    ($listA['json']['data']['items'][0]['stage'] ?? '') === 'menunggu_daftar_ulang' &&
    count($listA['json']['data']['items'][0]['timeline'] ?? []) === 6 &&
    (int)($listA['json']['data']['total_unread'] ?? 0) === 2
);

$crossAccess = apiM('parentB', 'GET', '/orangtua/admission/detail?peserta_id=' . $pA);
checkM('Cross-parent isolation: Parent B DENIED on Anak A detail -> 403', $crossAccess['code'] === 403);

$crossNotif = apiM('parentB', 'GET', '/orangtua/admission/notifications?peserta_id=' . $pA);
checkM('Cross-parent isolation: Parent B DENIED on Anak A notifications -> 403', $crossNotif['code'] === 403);

// 4. Mark notification read -> unread count drops to 0
$markAll = apiM('parentA', 'POST', '/orangtua/admission/notifications/read', ['peserta_id' => $pA, 'notification_id' => 0]);
checkM('Parent A marks all notifications read -> unread_count=0', $markAll['code'] === 200 && (int)($markAll['json']['data']['unread_count'] ?? -1) === 0);

// 5. Parent Web Admission Portal authentication (no_peserta + PIN required) & consistent status
$overview = apiM('webA', 'GET', '/public/ppdb/overview'); // gets CSRF token
$badPin = apiM('webA', 'POST', '/public/ppdb/login', ['no_peserta' => $marker . '-A', 'auth_pin' => '0000']);
checkM('Parent Web rejects wrong PIN -> 401', $badPin['code'] === 401);

$goodPin = apiM('webA', 'POST', '/public/ppdb/login', ['no_peserta' => $marker . '-A', 'auth_pin' => $pinA]);
checkM('Parent Web login with valid no_peserta + PIN -> 200', $goodPin['code'] === 200);

$webStatus = apiM('webA', 'GET', '/public/ppdb/status');
checkM('Parent Web status matches Single Source of Truth (stage, timeline, jadwal, batas daftar ulang)',
    $webStatus['code'] === 200 &&
    ($webStatus['json']['data']['stage'] ?? '') === 'menunggu_daftar_ulang' &&
    ($webStatus['json']['data']['jadwal_seleksi'] ?? '') === 'Rabu, 24 Juni 2026' &&
    ($webStatus['json']['data']['batas_daftar_ulang'] ?? '') === '2026-07-05' &&
    count($webStatus['json']['data']['timeline'] ?? []) === 6 &&
    strpos($webStatus['body'], '3201010101120001') === false
);

// 6. Channel preferences sync (disable WhatsApp -> pref_whatsapp=false & wa_opt_out=1) & unregister FCM token
$prefSave = apiM('webA', 'POST', '/public/ppdb/preferences', ['pref_whatsapp' => false, 'pref_push' => true, 'pref_in_app' => true]);
$optOutCol = (int)$pdo->query("SELECT wa_opt_out FROM ppdb_peserta WHERE id=$pA")->fetchColumn();
checkM('Disabling WhatsApp preference syncs wa_opt_out=1 while keeping Push & In-App active',
    $prefSave['code'] === 200 && $optOutCol === 1 && ($prefSave['json']['data']['preferences']['pref_push'] ?? false) === true
);

$unreg = apiM('parentA', 'POST', '/mobile/token/unregister', ['device_token' => $tok2]);
$isActive = (int)$pdo->query("SELECT is_active FROM fcm_device_tokens WHERE device_token=" . $pdo->quote($tok2))->fetchColumn();
checkM('Android Parent A unregisters FCM token -> is_active=0', $unreg['code'] === 200 && $isActive === 0);

echo $fails === 0 ? "\nALL MULTI-CHANNEL PARENT NOTIFICATION E2E CHECKS PASSED!\n" : "\nFAILED CHECKS: $fails\n";
exit($fails === 0 ? 0 : 1);
