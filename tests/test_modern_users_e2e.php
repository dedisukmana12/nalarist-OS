<?php
/**
 * E2E Security, RBAC, Tenant Isolation & Functional Suite:
 * Wave 2 — Manajemen Akun User (/app/users & /api/v1/users/*)
 * Run: php tests/test_modern_users_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$studentDomain = getenv('NOS_TEST_STUDENT_HOST') ?: $domainMain;
$studentIdentity = getenv('NOS_TEST_STUDENT_IDENTITY') ?: 'MASBojongjati123';
$studentPassword = getenv('NOS_TEST_STUDENT_PASSWORD') ?: '0115063121';
$cookieDemo = sys_get_temp_dir() . '/nos_users_demo_' . getmypid() . '.txt';
$cookieSiswa = sys_get_temp_dir() . '/nos_users_siswa_' . getmypid() . '.txt';
@unlink($cookieDemo);
@unlink($cookieSiswa);
$fails = 0;

function reqHost(string $host, string $cookieFile, string $method, string $path, array $opts = []): array {
    $ch = curl_init("https://$host$path");
    $headers = $opts['headers'] ?? [];
    $o = [
        CURLOPT_RESOLVE => ["$host:443:127.0.0.1"],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method,
    ];
    if (isset($opts['json'])) {
        $o[CURLOPT_POSTFIELDS] = json_encode($opts['json']);
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Accept: application/json';
    } elseif (isset($opts['form'])) {
        $o[CURLOPT_POSTFIELDS] = http_build_query($opts['form']);
    }
    $o[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $o);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return ['code' => $code, 'headers' => substr($res, 0, $hs), 'body' => substr($res, $hs)];
}

function req(string $method, string $path, array $opts = []): array {
    global $domainDemo, $cookieDemo;
    return reqHost($domainDemo, $cookieDemo, $method, $path, $opts);
}

function check(string $name, bool $ok, string $detail = ''): void {
    global $fails;
    echo ($ok ? "  [PASS] " : "  [FAIL] ") . $name . ($detail !== '' ? " — $detail" : '') . "\n";
    if (!$ok) $fails++;
}

echo "== Wave 2: Manajemen Akun User (/app/users & /api/v1/users/*) E2E ==\n";

// 1. Unauthenticated checks
$rAnon = req('GET', '/api/v1/users/overview');
$jAnon = json_decode($rAnon['body'], true);
check('Anon /api/v1/users/overview -> 401 JSON', $rAnon['code'] === 401 && ($jAnon['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$rAnon['code']}");

// 2. Admin login on demo
$rAuth = req('GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rAuth['body'], $m);
if (empty($m[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rAuth['body'], $m);
$rLogin = req('POST', '/auth/cek_login', ['form' => ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $m[1] ?? '']]);
check('Admin login on demo tenant', $rLogin['code'] === 200, "HTTP {$rLogin['code']}");

// 3. Cross-tenant isolation
$rCross = reqHost($domainMain, $cookieDemo, 'GET', '/api/v1/users/overview');
check('Cross-tenant isolation /api/v1/users/overview -> 401', $rCross['code'] === 401, "HTTP {$rCross['code']}");

// 4. Siswa RBAC blocked
$rSAuth = reqHost($studentDomain, $cookieSiswa, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rSAuth['body'], $ms);
if (empty($ms[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rSAuth['body'], $ms);
reqHost($studentDomain, $cookieSiswa, 'POST', '/auth/cek_login', ['form' => ['identity' => $studentIdentity, 'password' => $studentPassword, 'csrf_token' => $ms[1] ?? '']]);
$rSiswa = reqHost($studentDomain, $cookieSiswa, 'GET', '/api/v1/users/overview');
$jSiswa = json_decode($rSiswa['body'], true);
check('Siswa RBAC blocked /api/v1/users/overview -> 403 FORBIDDEN', $rSiswa['code'] === 403 && ($jSiswa['code'] ?? '') === 'FORBIDDEN', "HTTP {$rSiswa['code']}");

// 5. SPA Route & Overview + Sensitive Projection Check
$rSpa = req('GET', '/app/users');
check('Auth /app/users -> 200 SPA shell', $rSpa['code'] === 200 && strpos($rSpa['body'], 'id="root"') !== false, "HTTP {$rSpa['code']}");

$rBoot = req('GET', '/api/v1/bootstrap');
$jBoot = json_decode($rBoot['body'], true);
$csrf = $jBoot['meta']['csrf_token'] ?? '';
$adminId = (int)($jBoot['data']['user']['id'] ?? 1);

$rOv = req('GET', '/api/v1/users/overview');
$jOv = json_decode($rOv['body'], true);
check('GET /api/v1/users/overview -> 200', $rOv['code'] === 200 && isset($jOv['data']['stats'], $jOv['data']['groups'], $jOv['data']['items']), "HTTP {$rOv['code']}");

$firstUser = $jOv['data']['items'][0] ?? [];
$leakedKeys = array_intersect(array_keys($firstUser), ['password', 'activation_code', 'forgotten_password_code', 'remember_code', 'ip_address']);
check('User projection leaks zero sensitive credential columns', count($leakedKeys) === 0, 'leaked=' . count($leakedKeys));

// 6. CSRF & Validation & Self-Lockout Protection
$rNoCsrf = req('POST', '/api/v1/users/create', ['json' => ['username' => 'nocsrf_user']]);
$jNoCsrf = json_decode($rNoCsrf['body'], true);
check('POST /api/v1/users/create without CSRF -> 403 CSRF_MISMATCH', $rNoCsrf['code'] === 403 && ($jNoCsrf['code'] ?? '') === 'CSRF_MISMATCH', "HTTP {$rNoCsrf['code']}");

$rInvalid = req('POST', '/api/v1/users/create', [
    'json' => ['username' => 'ab', 'first_name' => 'A', 'password' => '123', 'group_id' => 999],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('Invalid user creation -> 422 VALIDATION_ERROR', $rInvalid['code'] === 422, "HTTP {$rInvalid['code']}");

$rSelfDeact = req('POST', '/api/v1/users/toggle-active', [
    'json' => ['id' => $adminId, 'active' => 0],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('Self-deactivation blocked -> 422', $rSelfDeact['code'] === 422, "HTTP {$rSelfDeact['code']}");

$rSelfDel = req('POST', '/api/v1/users/delete', [
    'json' => ['id' => $adminId],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('Self-deletion blocked -> 422', $rSelfDel['code'] === 422, "HTTP {$rSelfDel['code']}");

// 7. Full Account Lifecycle: Create -> Toggle Active -> Reset Password -> Delete
$testUsername = 'e2e_user_' . getmypid();
$rCreate = req('POST', '/api/v1/users/create', [
    'json' => [
        'username' => $testUsername,
        'first_name' => 'Guru E2E Test',
        'password' => 'SecretPass123!',
        'group_id' => 2,
        'phone' => '081200001111',
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jCreate = json_decode($rCreate['body'], true);
$newUserId = (int)($jCreate['data']['id'] ?? 0);
check('POST /api/v1/users/create -> 201', $rCreate['code'] === 201 && $newUserId > 0, "HTTP {$rCreate['code']}, id=$newUserId");

$rDeact = req('POST', '/api/v1/users/toggle-active', [
    'json' => ['id' => $newUserId, 'active' => 0],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('POST /api/v1/users/toggle-active (deactivate) -> 200', $rDeact['code'] === 200, "HTTP {$rDeact['code']}");

$rReact = req('POST', '/api/v1/users/toggle-active', [
    'json' => ['id' => $newUserId, 'active' => 1],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('POST /api/v1/users/toggle-active (activate) -> 200', $rReact['code'] === 200, "HTTP {$rReact['code']}");

$rPwd = req('POST', '/api/v1/users/reset-password', [
    'json' => ['id' => $newUserId, 'new_password' => 'NewSecret456!'],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('POST /api/v1/users/reset-password -> 200', $rPwd['code'] === 200, "HTTP {$rPwd['code']}");

$rDel = req('POST', '/api/v1/users/delete', [
    'json' => ['id' => $newUserId],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('POST /api/v1/users/delete -> 200', $rDel['code'] === 200, "HTTP {$rDel['code']}");

// Verify zero leftover rows in nos_t_demo
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$remUser = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE username = " . $pdo->quote($testUsername))->fetchColumn();
$remUg = $newUserId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM users_groups WHERE user_id = $newUserId")->fetchColumn() : 0;
check('Zero leftover rows in nos_t_demo after Users E2E', $remUser === 0 && $remUg === 0, "user=$remUser, ug=$remUg");

@unlink($cookieDemo);
@unlink($cookieSiswa);
echo $fails === 0 ? "\n== USERS E2E ALL PASSED (0 FAILED) ==\n" : "\n== USERS E2E FAILED: $fails ==\n";
exit($fails === 0 ? 0 : 1);
