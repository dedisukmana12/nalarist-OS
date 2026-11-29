<?php
/**
 * E2E Security, RBAC & Functional Suite:
 * Fase 6 — CBT Command Center (/app/cbt) & Rapor Merdeka 8DPL (/app/rapor)
 * Run: php tests/test_modern_phase6_cbt_rapor_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$studentDomain = getenv('NOS_TEST_STUDENT_HOST') ?: $domainMain;
$studentIdentity = getenv('NOS_TEST_STUDENT_IDENTITY') ?: 'MASBojongjati123';
$studentPassword = getenv('NOS_TEST_STUDENT_PASSWORD') ?: '0115063121';
$cookieDemo = sys_get_temp_dir() . '/nos_p6_demo_' . getmypid() . '.txt';
$cookieSiswa = sys_get_temp_dir() . '/nos_p6_siswa_' . getmypid() . '.txt';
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

echo "== Fase 6: CBT Command Center & Rapor Merdeka 8DPL E2E ==\n";

// 1. Unauthenticated
foreach (['/api/v1/cbt/overview', '/api/v1/rapor/overview'] as $ep) {
    $r = req('GET', $ep);
    check("Anon $ep -> 401", $r['code'] === 401, "HTTP {$r['code']}");
}

// 2. Login admin on demo tenant
$rAuth = req('GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rAuth['body'], $m);
if (empty($m[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rAuth['body'], $m);
req('POST', '/auth/cek_login', ['form' => ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $m[1] ?? '']]);

// 3. Cross-tenant isolation
foreach (['/api/v1/cbt/overview', '/api/v1/rapor/overview'] as $ep) {
    $rc = reqHost($domainMain, $cookieDemo, 'GET', $ep);
    check("Cross-tenant isolation $ep -> 401", $rc['code'] === 401, "HTTP {$rc['code']}");
}

// 4. Siswa RBAC blocked
$rSAuth = reqHost($studentDomain, $cookieSiswa, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rSAuth['body'], $ms);
if (empty($ms[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rSAuth['body'], $ms);
reqHost($studentDomain, $cookieSiswa, 'POST', '/auth/cek_login', ['form' => ['identity' => $studentIdentity, 'password' => $studentPassword, 'csrf_token' => $ms[1] ?? '']]);
foreach (['/api/v1/cbt/overview', '/api/v1/rapor/overview'] as $ep) {
    $rs = reqHost($studentDomain, $cookieSiswa, 'GET', $ep);
    check("Siswa RBAC blocked $ep -> 403", $rs['code'] === 403, "HTTP {$rs['code']}");
}

// 5. SPA routes
foreach (['/app/cbt', '/app/rapor'] as $rt) {
    $r = req('GET', $rt);
    check("Auth $rt -> 200 SPA shell", $r['code'] === 200 && strpos($r['body'], 'id="root"') !== false);
}

// 6. CBT & Rapor overview endpoints
$rCbt = req('GET', '/api/v1/cbt/overview?page=1&per_page=10');
$jCbt = json_decode($rCbt['body'], true);
check('GET /api/v1/cbt/overview -> 200', $rCbt['code'] === 200 && isset($jCbt['data']['stats'], $jCbt['data']['bank_list'], $jCbt['data']['jadwal_list']));
$token = $jCbt['meta']['csrf_token'] ?? '';

$rRap = req('GET', '/api/v1/rapor/overview?page=1&per_page=10');
$jRap = json_decode($rRap['body'], true);
check('GET /api/v1/rapor/overview -> 200', $rRap['code'] === 200 && isset($jRap['data']['stats'], $jRap['data']['nilai_list'], $jRap['data']['projek_list']));

// 7. Token refresh CSRF enforcement + valid refresh
$rBad = req('POST', '/api/v1/cbt/token/refresh', ['json' => [], 'headers' => ['X-CSRF-TOKEN: invalid']]);
check('POST /api/v1/cbt/token/refresh without CSRF -> 403', $rBad['code'] === 403);

$rRef = req('POST', '/api/v1/cbt/token/refresh', ['json' => [], 'headers' => ["X-CSRF-TOKEN: $token"]]);
$jRef = json_decode($rRef['body'], true);
check('POST /api/v1/cbt/token/refresh -> 200 (6-char token)', $rRef['code'] === 200 && strlen($jRef['data']['token'] ?? '') === 6, 'token=' . ($jRef['data']['token'] ?? ''));

@unlink($cookieDemo);
@unlink($cookieSiswa);
echo $fails === 0 ? "\n== FASE 6 E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
