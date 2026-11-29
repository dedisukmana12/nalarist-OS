<?php
/**
 * E2E Security, Pagination, RBAC & CRUD Suite:
 * Fase 5 — Data Master (/app/master & /api/v1/master/*)
 * Run: php tests/test_modern_phase5_master_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$studentDomain = getenv('NOS_TEST_STUDENT_HOST') ?: $domainMain;
$studentIdentity = getenv('NOS_TEST_STUDENT_IDENTITY') ?: 'MASBojongjati123';
$studentPassword = getenv('NOS_TEST_STUDENT_PASSWORD') ?: '0115063121';
$cookieDemo = sys_get_temp_dir() . '/nos_p5_demo_' . getmypid() . '.txt';
$cookieSiswa = sys_get_temp_dir() . '/nos_p5_siswa_' . getmypid() . '.txt';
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

echo "== Fase 5: Data Master Server-Side Pagination & CRUD E2E ==\n";

// 1. Unauthenticated
$r = req('GET', '/api/v1/master/stats');
check('Anon /api/v1/master/stats -> 401', $r['code'] === 401, "HTTP {$r['code']}");

// 2. Login admin on demo tenant
$rAuth = req('GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rAuth['body'], $m);
if (empty($m[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rAuth['body'], $m);
req('POST', '/auth/cek_login', ['form' => ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $m[1] ?? '']]);

// 3. Cross-tenant isolation
$rCross = reqHost($domainMain, $cookieDemo, 'GET', '/api/v1/master/siswa');
check('Cross-tenant isolation /api/v1/master/siswa -> 401', $rCross['code'] === 401, "HTTP {$rCross['code']}");

// 4. Siswa RBAC blocked
$rSAuth = reqHost($studentDomain, $cookieSiswa, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rSAuth['body'], $ms);
if (empty($ms[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rSAuth['body'], $ms);
reqHost($studentDomain, $cookieSiswa, 'POST', '/auth/cek_login', ['form' => ['identity' => $studentIdentity, 'password' => $studentPassword, 'csrf_token' => $ms[1] ?? '']]);
$rSiswa = reqHost($studentDomain, $cookieSiswa, 'GET', '/api/v1/master/siswa');
check('Siswa blocked from /api/v1/master/siswa -> 403', $rSiswa['code'] === 403, "HTTP {$rSiswa['code']}");

// 5. SPA route & stats
$rSpa = req('GET', '/app/master');
check('Auth /app/master -> 200 SPA shell', $rSpa['code'] === 200 && strpos($rSpa['body'], 'id="root"') !== false);

$rStats = req('GET', '/api/v1/master/stats');
$jStats = json_decode($rStats['body'], true);
check('GET /api/v1/master/stats -> 200', $rStats['code'] === 200 && isset($jStats['data']['total_siswa'], $jStats['data']['total_mapel']));
$token = $jStats['meta']['csrf_token'] ?? '';

// 6. Server-side pagination endpoints & no password leakage
foreach (['siswa', 'guru', 'kelas', 'mapel'] as $t) {
    $rt = req('GET', "/api/v1/master/$t?page=1&per_page=10");
    $jt = json_decode($rt['body'], true);
    $noPwd = strpos($rt['body'], '"password"') === false;
    check("GET /api/v1/master/$t (paginated, no password leak)", $rt['code'] === 200 && isset($jt['data']['items'], $jt['meta']['total'], $jt['meta']['total_pages']) && $noPwd, "total=" . ($jt['meta']['total'] ?? '?'));
}

// 7. CRUD on Mapel (CSRF + Create + Search + Delete + Cleanup)
$rBad = req('POST', '/api/v1/master/mapel/save', ['json' => ['nama_mapel' => 'NoCSRF', 'kode' => 'NC'], 'headers' => ['X-CSRF-TOKEN: invalid']]);
check('POST /api/v1/master/mapel/save without CSRF -> 403', $rBad['code'] === 403);

$rCreate = req('POST', '/api/v1/master/mapel/save', [
    'json' => ['nama_mapel' => 'E2E Koding AI Test', 'kode' => 'E2EKAI', 'kelompok' => 'B'],
    'headers' => ["X-CSRF-TOKEN: $token"],
]);
$jCreate = json_decode($rCreate['body'], true);
$newId = (int)($jCreate['data']['id_mapel'] ?? 0);
check('POST /api/v1/master/mapel/save -> 201', $rCreate['code'] === 201 && $newId > 0, "id=$newId");

$rSearch = req('GET', '/api/v1/master/mapel?search=E2EKAI');
$jSearch = json_decode($rSearch['body'], true);
check('Server-side search finds newly created mapel', $rSearch['code'] === 200 && ($jSearch['meta']['total'] ?? 0) === 1);

$rDel = req('POST', '/api/v1/master/mapel/delete', [
    'json' => ['id_mapel' => $newId],
    'headers' => ["X-CSRF-TOKEN: $token"],
]);
check('POST /api/v1/master/mapel/delete -> 200 (cleanup complete)', $rDel['code'] === 200);

@unlink($cookieDemo);
@unlink($cookieSiswa);
echo $fails === 0 ? "\n== FASE 5 E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
