<?php
/**
 * Multi-identifier Login (Username / Email / Phone) & Password Reset OTP E2E suite.
 * Run: php tests/test_auth_multilogin_reset_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$env = [];
foreach (file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
    [$k, $v] = explode('=', $line, 2);
    $env[trim($k)] = trim($v, " \t\"'");
}
$pdo = new PDO(
    'mysql:host=' . ($env['NOS_DB_HOST'] ?? 'localhost') . ';dbname=nos_t_demo;charset=utf8mb4',
    $env['NOS_DB_USER'] ?? 'nos_app',
    $env['NOS_DB_PASS'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$marker = 'au_' . strtolower(bin2hex(random_bytes(4)));
$fails = 0;
$testUserId = 0;
$origWaMode = null;

function httpReq(string $cookieFile, string $method, string $path, ?array $form = null): array {
    global $domainDemo;
    $ch = curl_init("https://{$domainDemo}{$path}");
    $opts = [
        CURLOPT_RESOLVE => ["{$domainDemo}:443:127.0.0.1"],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 30,
    ];
    if ($form !== null) {
        $opts[CURLOPT_POSTFIELDS] = http_build_query($form);
    }
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $body = substr($resp, $hSize);
    return ['code' => $code, 'body' => $body, 'json' => json_decode($body, true)];
}

function getCsrf(string $cookieFile): string {
    $res = httpReq($cookieFile, 'GET', '/auth');
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $res['body'], $m);
    return $m[1] ?? '';
}

function check(string $name, bool $ok, string $detail = ''): void {
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail ? " — {$detail}" : '') . "\n";
    if (!$ok) $fails++;
}

$tmpCookies = [];
function newCookie(string $tag): string {
    global $tmpCookies;
    $f = sys_get_temp_dir() . '/nos_auth_' . $tag . '_' . getmypid() . '.txt';
    @unlink($f);
    $tmpCookies[] = $f;
    return $f;
}

try {
    echo "=== Multi-Identifier Login & OTP Reset E2E ===\n";

    // 1. Render /auth
    $c1 = newCookie('render');
    $page = httpReq($c1, 'GET', '/auth');
    check('GET /auth -> 200 with multi-identifier & forgot-password UI', $page['code'] === 200 && strpos($page['body'], 'Username / Email / No. HP') !== false && strpos($page['body'], 'Lupa kata sandi?') !== false);

    // 2. Admin login by username
    $csrf = getCsrf($c1);
    $loginAdmin = httpReq($c1, 'POST', '/auth/cek_login', ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $csrf]);
    check('Admin login by username -> status true', !empty($loginAdmin['json']['status']) && $loginAdmin['json']['role'] === 'admin');

    // 3. Seed test user directly in DB with known password, email, and phone
    $uName = $marker . '_usr';
    $uEmail = $marker . '@example.org';
    $uPhone = '0812' . str_pad((string)random_int(10000000, 99999999), 8, '0', STR_PAD_LEFT);
    $uPass1 = 'InitPass#123';
    $uPass2 = 'NewPass#456';
    $hash = password_hash($uPass1, PASSWORD_BCRYPT);
    $pdo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name, phone) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?)')
        ->execute(['127.0.0.1', $uName, $hash, $uEmail, time(), 'Tester ' . $marker, '', $uPhone]);
    $testUserId = (int)$pdo->lastInsertId();
    $guruGroupId = (int)$pdo->query("SELECT id FROM groups WHERE name = 'guru'")->fetchColumn();
    $pdo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$testUserId, $guruGroupId]);

    // 4. Login by EMAIL
    $cEmail = newCookie('email');
    $rEmail = httpReq($cEmail, 'POST', '/auth/cek_login', ['identity' => $uEmail, 'password' => $uPass1, 'csrf_token' => getCsrf($cEmail)]);
    check('Login by email -> status true', !empty($rEmail['json']['status']) && $rEmail['json']['username'] === $uName, $rEmail['body']);

    // 5. Login by PHONE (08...)
    $cPhone1 = newCookie('phone08');
    $rPhone1 = httpReq($cPhone1, 'POST', '/auth/cek_login', ['identity' => $uPhone, 'password' => $uPass1, 'csrf_token' => getCsrf($cPhone1)]);
    check('Login by phone (08...) -> status true', !empty($rPhone1['json']['status']) && $rPhone1['json']['username'] === $uName);

    // 6. Login by PHONE (+628...)
    $cPhone2 = newCookie('phone62');
    $intlPhone = '+62' . substr($uPhone, 1);
    $rPhone2 = httpReq($cPhone2, 'POST', '/auth/cek_login', ['identity' => $intlPhone, 'password' => $uPass1, 'csrf_token' => getCsrf($cPhone2)]);
    check('Login by phone (+628...) -> status true', !empty($rPhone2['json']['status']) && $rPhone2['json']['username'] === $uName);

    // 7. Login with wrong password -> status false
    $cBad = newCookie('bad');
    $rBad = httpReq($cBad, 'POST', '/auth/cek_login', ['identity' => $uEmail, 'password' => 'WrongPass999', 'csrf_token' => getCsrf($cBad)]);
    check('Wrong password rejected -> status false', empty($rBad['json']['status']) && !empty($rBad['json']['failed']));

    // 8. Temporarily set wa_config.mode = sandbox so WA OTP sendDirect succeeds cleanly in test
    $origWaMode = $pdo->query('SELECT mode FROM wa_config WHERE id = 1')->fetchColumn();
    if ($origWaMode !== false) {
        $pdo->exec("UPDATE wa_config SET mode = 'sandbox' WHERE id = 1");
    }

    // 9. Lookup reset channels by email
    $cReset = newCookie('reset');
    $csrf = getCsrf($cReset);
    $lookup = httpReq($cReset, 'POST', '/auth/forgot_lookup', ['identity' => $uEmail, 'csrf_token' => $csrf]);
    $csrf = $lookup['json']['csrf_token'] ?? $csrf;
    $hasWa = false;
    foreach (($lookup['json']['channels'] ?? []) as $ch) {
        if (($ch['channel'] ?? '') === 'whatsapp' && strpos((string)$ch['masked'], '*') !== false) $hasWa = true;
    }
    check('Forgot lookup returns masked WhatsApp channel', !empty($lookup['json']['ok']) && $hasWa, $lookup['body']);

    // 10. Request OTP via WhatsApp -> 200, no otp_debug leaked, hashed in DB
    $reqOtp = httpReq($cReset, 'POST', '/auth/forgot_request', ['identity' => $uPhone, 'channel' => 'whatsapp', 'csrf_token' => $csrf]);
    $csrf = $reqOtp['json']['csrf_token'] ?? $csrf;
    check('Forgot request via WhatsApp -> 200 without leaking OTP', $reqOtp['code'] === 200 && !empty($reqOtp['json']['ok']) && !isset($reqOtp['json']['otp_debug']), $reqOtp['body']);

    $resetRow = $pdo->query("SELECT id, code_hash, attempts FROM auth_password_resets WHERE user_id = {$testUserId} ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
    check('OTP stored as bcrypt/password_hash in DB', $resetRow && strlen($resetRow['code_hash']) >= 50 && strpos($resetRow['code_hash'], '$2') === 0);

    // 11. Immediate second request blocked by 60s cooldown (429)
    $reqCooldown = httpReq($cReset, 'POST', '/auth/forgot_request', ['identity' => $uPhone, 'channel' => 'whatsapp', 'csrf_token' => $csrf]);
    $csrf = $reqCooldown['json']['csrf_token'] ?? $csrf;
    check('60s cooldown blocks immediate retry -> 429', $reqCooldown['code'] === 429, "HTTP {$reqCooldown['code']}");

    // 12. Verify with wrong code -> 422 and increments attempts
    $badVerify = httpReq($cReset, 'POST', '/auth/forgot_verify', ['identity' => $uPhone, 'code' => '000000', 'new_password' => $uPass2, 'confirm_password' => $uPass2, 'csrf_token' => $csrf]);
    $csrf = $badVerify['json']['csrf_token'] ?? $csrf;
    $attAfter = (int)$pdo->query("SELECT attempts FROM auth_password_resets WHERE id = " . (int)$resetRow['id'])->fetchColumn();
    check('Wrong OTP code -> 422 & increments attempts', $badVerify['code'] === 422 && $attAfter === 1);

    // 13. Replace code_hash with known test code 654321 and verify password reset
    $pdo->prepare('UPDATE auth_password_resets SET code_hash = ? WHERE id = ?')->execute([password_hash('654321', PASSWORD_DEFAULT), (int)$resetRow['id']]);
    $okVerify = httpReq($cReset, 'POST', '/auth/forgot_verify', ['identity' => $uPhone, 'code' => '654321', 'new_password' => $uPass2, 'confirm_password' => $uPass2, 'csrf_token' => $csrf]);
    $csrf = $okVerify['json']['csrf_token'] ?? $csrf;
    check('Valid OTP resets password -> 200', $okVerify['code'] === 200 && !empty($okVerify['json']['ok']), $okVerify['body']);

    // 14. Replay of same OTP must fail -> 422
    $replay = httpReq($cReset, 'POST', '/auth/forgot_verify', ['identity' => $uPhone, 'code' => '654321', 'new_password' => 'Another#789', 'confirm_password' => 'Another#789', 'csrf_token' => $csrf]);
    check('Used OTP replay rejected -> 422', $replay['code'] === 422);

    // 15. Login with NEW password via email -> status true!
    $cNew = newCookie('newpass');
    $rNew = httpReq($cNew, 'POST', '/auth/cek_login', ['identity' => $uEmail, 'password' => $uPass2, 'csrf_token' => getCsrf($cNew)]);
    check('Login with newly reset password via email -> status true', !empty($rNew['json']['status']) && $rNew['json']['username'] === $uName);

    // 16. Unified /api/login accepts email & phone (+62...) with newly reset password
    $ch = curl_init("https://{$domainDemo}/api/login");
    curl_setopt_array($ch, [
        CURLOPT_RESOLVE => ["{$domainDemo}:443:127.0.0.1"],
        CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['identity' => $intlPhone, 'password' => $uPass2]),
    ]);
    $apiLoginRaw = curl_exec($ch);
    $apiLoginCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $apiLoginJson = json_decode((string)$apiLoginRaw, true);
    check('POST /api/login works with +62 phone + new password', $apiLoginCode === 200 && !empty($apiLoginJson['status']) && !empty($apiLoginJson['token']), "HTTP {$apiLoginCode} {$apiLoginRaw}");

    echo "\nResult: " . ($fails === 0 ? "ALL PASSED" : "{$fails} FAILED") . "\n";
} finally {
    if ($origWaMode !== null && $origWaMode !== false) {
        $pdo->prepare('UPDATE wa_config SET mode = ? WHERE id = 1')->execute([$origWaMode]);
    }
    if ($testUserId > 0) {
        $pdo->exec("DELETE FROM auth_password_resets WHERE user_id = {$testUserId}");
        $pdo->exec("DELETE FROM users_groups WHERE user_id = {$testUserId}");
        $pdo->exec("DELETE FROM users WHERE id = {$testUserId}");
    }
    foreach ($tmpCookies as $f) @unlink($f);
}

exit($fails === 0 ? 0 : 1);
