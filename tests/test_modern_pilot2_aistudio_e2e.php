<?php
/**
 * E2E Security, Tenant Isolation & Functional Suite:
 * Pilot 2 — Studio AI Guru (/app/ai-studio & /api/v1/ai-studio/*)
 * Run: php tests/test_modern_pilot2_aistudio_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$cookieDemo = sys_get_temp_dir() . '/nos_p2_demo_' . getmypid() . '.txt';
$cookieSiswa = sys_get_temp_dir() . '/nos_p2_siswa_' . getmypid() . '.txt';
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

echo "== Pilot 2: Studio AI Guru (/app/ai-studio & /api/v1/ai-studio/*) E2E ==\n";

// 1. Unauthenticated checks
$r = req('GET', '/app/ai-studio');
check('Anon /app/ai-studio -> 302 /auth', $r['code'] === 302 && stripos($r['headers'], 'location:') !== false, "HTTP {$r['code']}");
$r = req('GET', '/api/v1/ai-studio/overview');
$j = json_decode($r['body'], true);
check('Anon /api/v1/ai-studio/overview -> 401 JSON', $r['code'] === 401 && ($j['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$r['code']}");

// 2. Login admin on demo tenant
$rAuth = req('GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rAuth['body'], $m);
if (empty($m[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rAuth['body'], $m);
$csrf = $m[1] ?? '';
req('POST', '/auth/cek_login', ['form' => ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $csrf]]);

// 3. Cross-tenant isolation
$rCross = reqHost($domainMain, $cookieDemo, 'GET', '/api/v1/ai-studio/overview');
check('Cross-tenant isolation (demo cookie rejected on main -> 401)', $rCross['code'] === 401, "HTTP {$rCross['code']}");

// 4. Siswa RBAC check
$rSAuth = reqHost($domainMain, $cookieSiswa, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rSAuth['body'], $ms);
if (empty($ms[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rSAuth['body'], $ms);
reqHost($domainMain, $cookieSiswa, 'POST', '/auth/cek_login', ['form' => ['identity' => 'MASBojongjati123', 'password' => '0115063121', 'csrf_token' => $ms[1] ?? '']]);
$rSiswa = reqHost($domainMain, $cookieSiswa, 'GET', '/api/v1/ai-studio/overview');
check('Siswa blocked from /api/v1/ai-studio/overview -> 403', $rSiswa['code'] === 403, "HTTP {$rSiswa['code']}");

// 5. SPA route & API overview
$rSpa = req('GET', '/app/ai-studio');
check('Auth /app/ai-studio -> 200 SPA shell', $rSpa['code'] === 200 && strpos($rSpa['body'], 'id="root"') !== false, "HTTP {$rSpa['code']}");

$rOv = req('GET', '/api/v1/ai-studio/overview');
$jOv = json_decode($rOv['body'], true);
check('GET /api/v1/ai-studio/overview -> 200', $rOv['code'] === 200 && ($jOv['success'] ?? false) === true && isset($jOv['data']['stats'], $jOv['data']['mapel_list']), "HTTP {$rOv['code']}");
$token = $jOv['meta']['csrf_token'] ?? '';

// 6. CSRF enforcement on JSON POST
$rBadCsrf = req('POST', '/api/v1/ai-studio/proyek', [
    'json' => ['judul_proyek' => 'No CSRF', 'id_mapel' => 1, 'fase' => 'E', 'tingkat' => 'X'],
    'headers' => ['X-CSRF-TOKEN: invalid'],
]);
$jBad = json_decode($rBadCsrf['body'], true);
check('POST /api/v1/ai-studio/proyek without valid CSRF -> 403 CSRF_MISMATCH', $rBadCsrf['code'] === 403 && ($jBad['code'] ?? '') === 'CSRF_MISMATCH', "HTTP {$rBadCsrf['code']}");

// 7. Create Proyek via JSON + CSRF header
$rProy = req('POST', '/api/v1/ai-studio/proyek', [
    'json' => ['judul_proyek' => 'Pilot 2 JSON Proyek E2E', 'id_mapel' => 1, 'fase' => 'E', 'tingkat' => 'X'],
    'headers' => ["X-CSRF-TOKEN: $token"],
]);
$jProy = json_decode($rProy['body'], true);
$proyekId = (int)($jProy['data']['id'] ?? 0);
check('POST /api/v1/ai-studio/proyek (JSON + CSRF) -> 200', $rProy['code'] === 200 && $proyekId > 0, "id=$proyekId");
$token = $jProy['meta']['csrf_token'] ?? $token;

// 8. Derive TP via JSON
$rTp = req('POST', '/api/v1/ai-studio/proyek/derive-tp', [
    'json' => ['id_proyek' => $proyekId],
    'headers' => ["X-CSRF-TOKEN: $token"],
]);
$jTp = json_decode($rTp['body'], true);
check('POST /api/v1/ai-studio/proyek/derive-tp (JSON) -> 200', $rTp['code'] === 200 && ($jTp['success'] ?? false) === true);

// 9. Generate Slide PPTX via JSON
$rSlide = req('POST', '/api/v1/ai-studio/slide', [
    'json' => ['topik' => 'Pilot 2 Slide E2E', 'id_mapel' => 1, 'fase' => 'E', 'durasi' => '2 JP', 'gaya' => 'modern_emerald'],
    'headers' => ["X-CSRF-TOKEN: $token"],
]);
$jSlide = json_decode($rSlide['body'], true);
$slideId = (int)($jSlide['data']['id'] ?? 0);
check('POST /api/v1/ai-studio/slide (JSON) -> 200 (.pptx)', $rSlide['code'] === 200 && $slideId > 0 && !empty($jSlide['data']['file_url']), "id=$slideId");

// 10. Generate Visual SVG via JSON
$rImg = req('POST', '/api/v1/ai-studio/gambar', [
    'json' => ['deskripsi' => 'Diagram Pilot 2 E2E', 'id_mapel' => 1, 'gaya' => 'diagram_schematic', 'rasio' => '16:9', 'target_kelas' => 'sma'],
    'headers' => ["X-CSRF-TOKEN: $token"],
]);
$jImg = json_decode($rImg['body'], true);
$imgId = (int)($jImg['data']['id'] ?? 0);
check('POST /api/v1/ai-studio/gambar (JSON) -> 200 (.svg)', $rImg['code'] === 200 && $imgId > 0 && !empty($jImg['data']['image_url']), "id=$imgId");

// 11. Publish media to E-Learning via JSON
$rPub = req('POST', '/api/v1/ai-studio/media/publish', [
    'json' => ['id_media' => $imgId, 'judul_materi' => 'Pilot 2 Publish Test'],
    'headers' => ["X-CSRF-TOKEN: $token"],
]);
$jPub = json_decode($rPub['body'], true);
$materiId = (int)($jPub['data']['id_materi'] ?? 0);
check('POST /api/v1/ai-studio/media/publish (JSON) -> 200', $rPub['code'] === 200 && $materiId > 0, "id_materi=$materiId");

// 12. Cleanup via JSON API + DB cleanup for published kelas_materi
if ($proyekId > 0) {
    $rd = req('POST', '/api/v1/ai-studio/proyek/delete', ['json' => ['id' => $proyekId], 'headers' => ["X-CSRF-TOKEN: $token"]]);
    check('POST /api/v1/ai-studio/proyek/delete -> 200', $rd['code'] === 200);
}
if ($slideId > 0) {
    $rd = req('POST', '/api/v1/ai-studio/media/delete', ['json' => ['id_media' => $slideId], 'headers' => ["X-CSRF-TOKEN: $token"]]);
    check('POST /api/v1/ai-studio/media/delete (slide) -> 200', $rd['code'] === 200);
}
if ($imgId > 0) {
    $rd = req('POST', '/api/v1/ai-studio/media/delete', ['json' => ['id_media' => $imgId], 'headers' => ["X-CSRF-TOKEN: $token"]]);
    check('POST /api/v1/ai-studio/media/delete (svg) -> 200', $rd['code'] === 200);
}
$env = [];
foreach (@file('/var/www/nos/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ln) {
    if (strpos($ln, '=') !== false && $ln[0] !== '#') { [$k, $v] = explode('=', $ln, 2); $env[trim($k)] = trim($v, " \"'"); }
}
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '');
if ($materiId > 0) {
    $pdo->prepare('DELETE FROM kelas_materi WHERE id_materi = ?')->execute([$materiId]);
}
$leftProy = (int)$pdo->query('SELECT COUNT(*) FROM ai_studio_proyek')->fetchColumn();
$leftMed  = (int)$pdo->query('SELECT COUNT(*) FROM ai_studio_media')->fetchColumn();
$leftMat  = (int)$pdo->query('SELECT COUNT(*) FROM kelas_materi')->fetchColumn();
check('Zero leftover rows in nos_t_demo after Pilot 2 E2E', $leftProy === 0 && $leftMed === 0 && $leftMat === 0, "proyek=$leftProy, media=$leftMed, materi=$leftMat");

@unlink($cookieDemo);
@unlink($cookieSiswa);
echo $fails === 0 ? "\n== PILOT 2 E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
