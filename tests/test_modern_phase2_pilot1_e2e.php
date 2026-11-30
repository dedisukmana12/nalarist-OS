<?php
/**
 * E2E Security, Tenant Isolation & Functional Suite:
 * Modern SPA (/app) + API v1 + Pilot 1 (Dashboard Eksekutif)
 * Run: php tests/test_modern_phase2_pilot1_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$studentDomain = getenv('NOS_TEST_STUDENT_HOST') ?: $domainMain;
$studentIdentity = getenv('NOS_TEST_STUDENT_IDENTITY') ?: 'MASBojongjati123';
$studentPassword = getenv('NOS_TEST_STUDENT_PASSWORD') ?: '0115063121';
$cookieDemo = sys_get_temp_dir() . '/nos_modern_demo_' . getmypid() . '.txt';
$cookieSiswa = sys_get_temp_dir() . '/nos_modern_siswa_' . getmypid() . '.txt';
@unlink($cookieDemo);
@unlink($cookieSiswa);
$fails = 0;
$envPilot = parse_ini_file(__DIR__.'/../.env');
$pdoPilot = new PDO('mysql:host=localhost;dbname=nos_t_demo',$envPilot['NOS_DB_USER']??'nos_app',$envPilot['NOS_DB_PASS']??'');
$pilotStudentId=(int)$pdoPilot->query('SELECT id_siswa FROM master_siswa ORDER BY id_siswa LIMIT 1')->fetchColumn();
$pilotStudentSeeded=false;
if($pilotStudentId<=0){
    $pdoPilot->prepare("INSERT INTO master_siswa(nisn,nis,nama,username,password,kelas_awal,nik,warga_negara,uid) VALUES (?,?,?,?,?,?,?,?,?)")->execute([999900001,'PILOT1','Pilot Student','pilot_student_1','x',1,'PILOT-NIK','Indonesia','pilot_student_1']);
    $pilotStudentId=(int)$pdoPilot->lastInsertId();
    $pilotStudentSeeded=true;
}
// Pilot fixture: do not assume a legacy fixed student ID (demo tenants differ).
$envPilot = parse_ini_file(__DIR__ . '/../.env');
$pdoPilot = new PDO('mysql:host=localhost;dbname=nos_t_demo', $envPilot['NOS_DB_USER'] ?? 'nos_app', $envPilot['NOS_DB_PASS'] ?? '');
$pilotStudentId = (int)$pdoPilot->query('SELECT id_siswa FROM master_siswa ORDER BY id_siswa LIMIT 1')->fetchColumn();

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

echo "== Modern Phase 2/3 + Pilot 1 Verification Suite ==\n";

// 1. Unauthenticated checks (first request establishes initial session cookie)
$rFirst = req('GET', '/app/eksekutif');
check('Anon /app/eksekutif -> 302 /auth', $rFirst['code'] === 302 && stripos($rFirst['headers'], 'location:') !== false, "HTTP {$rFirst['code']}");
$r = req('GET', '/api/v1/bootstrap');
$j = json_decode($r['body'], true);
check('Anon /api/v1/bootstrap -> 401 JSON', $r['code'] === 401 && ($j['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$r['code']}");
$r = req('GET', '/api/v1/eksekutif/summary');
$j = json_decode($r['body'], true);
check('Anon /api/v1/eksekutif/summary -> 401 JSON', $r['code'] === 401 && ($j['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$r['code']}");

// 2. Cookie attribute verification (REAL assertions — zero `|| true`)
$rAuth = req('GET', '/auth');
$combinedCookieHeaders = $rFirst['headers'] . "\n" . $rAuth['headers'];
$hasSessSecure   = (bool)preg_match('/^set-cookie:\s*nos_sess_demo=[^;\r\n]+(?=[^\r\n]*;\s*secure)(?=[^\r\n]*;\s*HttpOnly)(?=[^\r\n]*;\s*SameSite=Lax)/im', $combinedCookieHeaders);
$hasCsrfStrict   = (bool)preg_match('/^set-cookie:\s*nos_csrf_cookie=[^;\r\n]+(?=[^\r\n]*;\s*secure)(?=[^\r\n]*;\s*SameSite=Strict)/im', $combinedCookieHeaders);
$csrfNotHttpOnly = !preg_match('/^set-cookie:\s*nos_csrf_cookie=[^\r\n]*HttpOnly/im', $combinedCookieHeaders);

check('nos_sess_demo has Secure + HttpOnly + SameSite=Lax', $hasSessSecure);
check('nos_csrf_cookie has Secure + SameSite=Strict (and readable by same-origin JS)', $hasCsrfStrict && $csrfNotHttpOnly);

// 3. Login as admin on demo tenant
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rAuth['body'], $m);
if (empty($m[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rAuth['body'], $m);
$csrf = $m[1] ?? '';
$rLogin = req('POST', '/auth/cek_login', ['form' => ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $csrf]]);
$rDash = req('GET', '/dashboard');
check('Login admin on demo tenant', $rDash['code'] === 200, "HTTP {$rDash['code']}");

// 4. Cross-Tenant Session Isolation: demo cookie MUST NOT authenticate on mabojongjati tenant
$rCross = reqHost($domainMain, $cookieDemo, 'GET', '/api/v1/bootstrap');
$jCross = json_decode($rCross['body'], true);
check('Cross-tenant isolation (demo cookie rejected on main tenant -> 401)', $rCross['code'] === 401 && ($jCross['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$rCross['code']}");

// 5. Role-based Authorization (RBAC): Siswa role MUST get 403 FORBIDDEN on /api/v1/eksekutif/*
$rSiswaAuth = reqHost($studentDomain, $cookieSiswa, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rSiswaAuth['body'], $ms);
if (empty($ms[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rSiswaAuth['body'], $ms);
$csrfSiswa = $ms[1] ?? '';
reqHost($studentDomain, $cookieSiswa, 'POST', '/auth/cek_login', ['form' => ['identity' => $studentIdentity, 'password' => $studentPassword, 'csrf_token' => $csrfSiswa]]);
$rSiswaBoot = reqHost($studentDomain, $cookieSiswa, 'GET', '/api/v1/bootstrap');
$jSiswaBoot = json_decode($rSiswaBoot['body'], true);
check('Siswa login bootstrap -> 200 (role=siswa)', $rSiswaBoot['code'] === 200 && ($jSiswaBoot['data']['user']['role'] ?? '') === 'siswa', 'role=' . ($jSiswaBoot['data']['user']['role'] ?? 'none'));
check('Siswa bootstrap groups and Users permission', in_array('siswa', $jSiswaBoot['data']['user']['groups'] ?? [], true) && empty($jSiswaBoot['data']['user']['permissions']['users']['view']));

$rSiswaEks = reqHost($studentDomain, $cookieSiswa, 'GET', '/api/v1/eksekutif/summary');
$jSiswaEks = json_decode($rSiswaEks['body'], true);
check('Siswa blocked from /api/v1/eksekutif/summary -> 403 FORBIDDEN', $rSiswaEks['code'] === 403 && ($jSiswaEks['code'] ?? '') === 'FORBIDDEN', "HTTP {$rSiswaEks['code']}");

$siswaToken = $jSiswaBoot['meta']['csrf_token'] ?? '';
$rSiswaPost = reqHost($studentDomain, $cookieSiswa, 'POST', '/api/v1/eksekutif/intervensi', [
    'json' => ['id_siswa' => 4, 'rencana_intervensi' => 'Unauthorized attempt'],
    'headers' => ["X-CSRF-TOKEN: $siswaToken"],
]);
$jSiswaPost = json_decode($rSiswaPost['body'], true);
check('Siswa blocked from POST /api/v1/eksekutif/intervensi -> 403 FORBIDDEN', $rSiswaPost['code'] === 403 && ($jSiswaPost['code'] ?? '') === 'FORBIDDEN', "HTTP {$rSiswaPost['code']}");

// 6. SPA shell + Vite production assets
$r = req('GET', '/app/eksekutif');
check('Auth /app/eksekutif -> 200 SPA shell', $r['code'] === 200 && strpos($r['body'], 'id="root"') !== false, "HTTP {$r['code']}");
preg_match_all('#(/app/assets/[A-Za-z0-9._-]+\.(?:js|css))#', $r['body'], $am);
$assets = array_unique($am[1] ?? []);
check('SPA references built assets', count($assets) >= 2, count($assets) . ' assets');
foreach ($assets as $a) {
    $ra = req('GET', $a);
    check("Asset $a", $ra['code'] === 200 && strlen($ra['body']) > 100, 'HTTP ' . $ra['code'] . ', ' . round(strlen($ra['body']) / 1024, 1) . ' KB');
}

// 7. API bootstrap & summary on demo tenant
$r = req('GET', '/api/v1/bootstrap');
$j = json_decode($r['body'], true);
check('GET /api/v1/bootstrap 200', $r['code'] === 200 && ($j['success'] ?? false) === true, "HTTP {$r['code']}");
check('Bootstrap tenant = demo', ($j['data']['tenant']['code'] ?? '') === 'demo', (string)($j['data']['tenant']['code'] ?? ''));
check('Bootstrap role = admin', ($j['data']['user']['role'] ?? '') === 'admin');
check('Bootstrap groups and structured module permissions', in_array('admin', $j['data']['user']['groups'] ?? [], true) && !empty($j['data']['user']['permissions']['users']['view']) && !empty($j['data']['user']['permissions']['users']['manage']) && isset($j['data']['user']['permissions']['master']['view_sensitive']));
$token = $j['meta']['csrf_token'] ?? '';

$r = req('GET', '/api/v1/eksekutif/summary');
$j = json_decode($r['body'], true);
check('GET /api/v1/eksekutif/summary 200', $r['code'] === 200 && isset($j['data']['kpis'], $j['data']['ews_radar'], $j['data']['intervensi_list']), "HTTP {$r['code']}");

// 8. CSRF enforcement on POST and PUT
$payload = ['id_siswa' => $pilotStudentId > 0 ? $pilotStudentId : 0, 'level_risiko' => 'sedang', 'ringkasan_sinyal' => 'E2E', 'penanggung_jawab' => 'Tester', 'rencana_intervensi' => 'E2E intervensi test'];
$r = req('POST', '/api/v1/eksekutif/intervensi', ['json' => $payload, 'headers' => ['X-CSRF-TOKEN: invalid-token']]);
$j = json_decode($r['body'], true);
check('POST without valid CSRF -> 403 CSRF_MISMATCH JSON', $r['code'] === 403 && ($j['code'] ?? '') === 'CSRF_MISMATCH', "HTTP {$r['code']}");

$rPut = req('PUT', '/api/v1/eksekutif/intervensi', ['json' => $payload]);
$jPut = json_decode($rPut['body'], true);
check('PUT without valid CSRF -> 403 CSRF_MISMATCH JSON', $rPut['code'] === 403 && ($jPut['code'] ?? '') === 'CSRF_MISMATCH', "HTTP {$rPut['code']}");

// 9. Create with valid CSRF header + validation + 404 + status update + cleanup
$r = req('POST', '/api/v1/eksekutif/intervensi', ['json' => $payload, 'headers' => ["X-CSRF-TOKEN: $token"]]);
$j = json_decode($r['body'], true);
check('POST intervensi (valid CSRF header) -> 201', $r['code'] === 201 && !empty($j['data']['id']), "HTTP {$r['code']}");
$newId = (int)($j['data']['id'] ?? 0);
$token = $j['meta']['csrf_token'] ?? $token;

$r = req('POST', '/api/v1/eksekutif/intervensi', ['json' => ['id_siswa' => 0, 'rencana_intervensi' => ''], 'headers' => ["X-CSRF-TOKEN: $token"]]);
$j = json_decode($r['body'], true);
check('Validation error -> 422 VALIDATION_ERROR', $r['code'] === 422 && ($j['code'] ?? '') === 'VALIDATION_ERROR', "HTTP {$r['code']}");

$r404 = req('POST', '/api/v1/eksekutif/intervensi/status', ['json' => ['id' => 999999, 'status' => 'selesai'], 'headers' => ["X-CSRF-TOKEN: $token"]]);
$j404 = json_decode($r404['body'], true);
check('Non-existent intervensi status update -> 404 NOT_FOUND', $r404['code'] === 404 && ($j404['code'] ?? '') === 'NOT_FOUND', "HTTP {$r404['code']}");

$r = req('GET', '/api/v1/eksekutif/summary');
$j = json_decode($r['body'], true);
$found = false;
foreach (($j['data']['intervensi_list'] ?? []) as $iv) if ((int)$iv['id'] === $newId) $found = true;
check('New intervensi listed in summary', $found);

$r = req('POST', '/api/v1/eksekutif/intervensi/status', ['json' => ['id' => $newId, 'status' => 'selesai'], 'headers' => ["X-CSRF-TOKEN: $token"]]);
$j = json_decode($r['body'], true);
check('POST status selesai -> 200', $r['code'] === 200 && ($j['data']['status'] ?? '') === 'selesai', "HTTP {$r['code']}");

// 10. Cleanup created test row in nos_t_demo
if ($newId > 0) {
    $cfg = [];
    foreach (@file('/var/www/nos/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) {
        if (strpos($l, '=') !== false && $l[0] !== '#') { [$k, $v] = explode('=', $l, 2); $cfg[trim($k)] = trim($v, " \"'"); }
    }
    $pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $cfg['NOS_DB_USER'] ?? 'nos_app', $cfg['NOS_DB_PASS'] ?? '');
    $pdo->prepare('DELETE FROM ews_tindak_lanjut WHERE id = ?')->execute([$newId]);
    $remMarker = (int)$pdo->query("SELECT COUNT(*) FROM ews_tindak_lanjut WHERE ringkasan_sinyal='E2E'")->fetchColumn();
    check('Cleanup left 0 pilot-marker ews_tindak_lanjut rows', $remMarker === 0, "remaining_markers=$remMarker");
    if ($pilotStudentSeeded && $pilotStudentId > 0) {
        $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa=?')->execute([$pilotStudentId]);
    }
}

@unlink($cookieDemo);
@unlink($cookieSiswa);
echo $fails === 0 ? "\n== ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
