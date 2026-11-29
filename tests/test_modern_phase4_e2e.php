<?php
/**
 * E2E Security, RBAC, Tenant Isolation & Functional Suite:
 * Fase 4 — Presensi (/app/presensi), Keuangan (/app/keuangan), Kurikulum (/app/kurikulum)
 * Run: php tests/test_modern_phase4_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$studentDomain = getenv('NOS_TEST_STUDENT_HOST') ?: $domainMain;
$studentIdentity = getenv('NOS_TEST_STUDENT_IDENTITY') ?: 'MASBojongjati123';
$studentPassword = getenv('NOS_TEST_STUDENT_PASSWORD') ?: '0115063121';
$cookieDemo = sys_get_temp_dir() . '/nos_p4_demo_' . getmypid() . '.txt';
$cookieSiswa = sys_get_temp_dir() . '/nos_p4_siswa_' . getmypid() . '.txt';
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

echo "== Fase 4: Presensi, Keuangan & Kurikulum Modern E2E ==\n";

// 1. Unauthenticated checks
foreach (['/api/v1/presensi/overview', '/api/v1/keuangan/overview', '/api/v1/kurikulum/overview'] as $ep) {
    $r = req('GET', $ep);
    $j = json_decode($r['body'], true);
    check("Anon $ep -> 401 JSON", $r['code'] === 401 && ($j['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$r['code']}");
}

// 2. Login admin on demo tenant
$rAuth = req('GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rAuth['body'], $m);
if (empty($m[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rAuth['body'], $m);
req('POST', '/auth/cek_login', ['form' => ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $m[1] ?? '']]);

// 3. Cross-tenant isolation
foreach (['/api/v1/presensi/overview', '/api/v1/keuangan/overview', '/api/v1/kurikulum/overview'] as $ep) {
    $rCross = reqHost($domainMain, $cookieDemo, 'GET', $ep);
    check("Cross-tenant isolation $ep -> 401", $rCross['code'] === 401, "HTTP {$rCross['code']}");
}

// 4. Siswa RBAC checks (must be 403 FORBIDDEN on all 3 modules)
$rSAuth = reqHost($studentDomain, $cookieSiswa, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rSAuth['body'], $ms);
if (empty($ms[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rSAuth['body'], $ms);
reqHost($studentDomain, $cookieSiswa, 'POST', '/auth/cek_login', ['form' => ['identity' => $studentIdentity, 'password' => $studentPassword, 'csrf_token' => $ms[1] ?? '']]);
foreach (['/api/v1/presensi/overview', '/api/v1/keuangan/overview', '/api/v1/kurikulum/overview'] as $ep) {
    $rs = reqHost($studentDomain, $cookieSiswa, 'GET', $ep);
    $js = json_decode($rs['body'], true);
    check("Siswa RBAC blocked $ep -> 403 FORBIDDEN", $rs['code'] === 403 && ($js['code'] ?? '') === 'FORBIDDEN', "HTTP {$rs['code']}");
}

// 5. SPA routes return 200 HTML shell
foreach (['/app/presensi', '/app/keuangan', '/app/kurikulum'] as $route) {
    $r = req('GET', $route);
    check("Auth $route -> 200 SPA shell", $r['code'] === 200 && strpos($r['body'], 'id="root"') !== false, "HTTP {$r['code']}");
}

// 6. Overview endpoints return 200 with expected schema
$rPre = req('GET', '/api/v1/presensi/overview');
$jPre = json_decode($rPre['body'], true);
check('GET /api/v1/presensi/overview -> 200', $rPre['code'] === 200 && isset($jPre['data']['gate_stats'], $jPre['data']['radar'], $jPre['data']['izin_ortu']), "HTTP {$rPre['code']}");
$token = $jPre['meta']['csrf_token'] ?? '';

$rKeu = req('GET', '/api/v1/keuangan/overview');
$jKeu = json_decode($rKeu['body'], true);
check('GET /api/v1/keuangan/overview -> 200', $rKeu['code'] === 200 && isset($jKeu['data']['buku_kas'], $jKeu['data']['pending_verifikasi'], $jKeu['data']['tagihan']), "HTTP {$rKeu['code']}");

$rKur = req('GET', '/api/v1/kurikulum/overview');
$jKur = json_decode($rKur['body'], true);
check('GET /api/v1/kurikulum/overview -> 200', $rKur['code'] === 200 && isset($jKur['data']['dokumen'], $jKur['data']['babs'], $jKur['data']['perangkat_list']), "HTTP {$rKur['code']}");

// 7. CSRF & validation checks on POST endpoints
foreach ([
    ['/api/v1/presensi/izin/review', ['id' => 999999, 'keputusan' => 'disetujui']],
    ['/api/v1/keuangan/verifikasi', ['id' => 999999, 'approve' => true]],
    ['/api/v1/kurikulum/perangkat/verify', ['id' => 999999, 'status_verifikasi' => 'disahkan']],
] as [$ep, $body]) {
    $rBad = req('POST', $ep, ['json' => $body, 'headers' => ['X-CSRF-TOKEN: invalid']]);
    $jBad = json_decode($rBad['body'], true);
    check("POST $ep without CSRF -> 403 CSRF_MISMATCH", $rBad['code'] === 403 && ($jBad['code'] ?? '') === 'CSRF_MISMATCH', "HTTP {$rBad['code']}");

    $r404 = req('POST', $ep, ['json' => $body, 'headers' => ["X-CSRF-TOKEN: $token"]]);
    check("POST $ep non-existent ID -> 404", $r404['code'] === 404, "HTTP {$r404['code']}");
}

@unlink($cookieDemo);
@unlink($cookieSiswa);
echo $fails === 0 ? "\n== FASE 4 E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
