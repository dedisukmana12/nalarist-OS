<?php
/**
 * E2E Security, Tenant Isolation & Functional Suite:
 * Bimbingan Konseling & Kedisiplinan (/app/bk, /api/v1/bk/*)
 * Run: php tests/test_modern_bk_e2e.php
 */
require_once __DIR__ . '/helpers/bk_audit_fixture.php';
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$cookieDemo = sys_get_temp_dir() . '/nos_bk_demo_' . getmypid() . '.txt';
$cookieSiswa = sys_get_temp_dir() . '/nos_bk_siswa_' . getmypid() . '.txt';
$fails = 0;
$studentId = 0;
$guruId = 0;
$testUserId = 0;
$noteId = 0;
$marker = 'BK-E2E-' . strtoupper(bin2hex(random_bytes(6))) . '-' . getmypid();
$suffix = strtoupper(bin2hex(random_bytes(6))) . getmypid();
$testUsername = 'bk_e2e_' . strtolower($suffix);
$testPassword = bin2hex(random_bytes(16));
@unlink($cookieDemo);
@unlink($cookieSiswa);

$env = parse_ini_file('/var/www/nos/.env');
$dbUser = $env['NOS_DB_USER'] ?? 'nos_app';
$dbPass = $env['NOS_DB_PASS'] ?? '';
$pdoDemo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdoMain = new PDO('mysql:host=localhost;dbname=nos_staging', $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
do {
    $numericId = random_int(1000000000, 2147483647);
} while ((int)$pdoDemo->query("SELECT COUNT(*) FROM master_siswa WHERE nisn = $numericId OR nis = 'E2E$numericId'")->fetchColumn() > 0);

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
        CURLOPT_TIMEOUT => 30,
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
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($res === false) {
        return ['code' => 0, 'headers' => '', 'body' => $curlError];
    }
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

function tableExists(PDO $pdo, string $table): bool {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
    $stmt->execute([$table]);
    return (int)$stmt->fetchColumn() > 0;
}

function markerCount(PDO $pdo, string $marker): int {
    if (!tableExists($pdo, 'bk_konseling')) return 0;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM bk_konseling WHERE topik_bahasan LIKE ?');
    $stmt->execute([$marker . '%']);
    return (int)$stmt->fetchColumn();
}

$cleanup = static function () use (&$studentId, &$guruId, &$testUserId, &$noteId, &$marker, $pdoDemo, $cookieDemo, $cookieSiswa): void {
    bkAuditCleanup($pdoDemo, [$noteId], [$testUserId]);
    if (tableExists($pdoDemo, 'bk_konseling')) {
        $stmt = $pdoDemo->prepare('DELETE FROM bk_konseling WHERE topik_bahasan LIKE ?');
        $stmt->execute([$marker . '%']);
        if ($studentId > 0) {
            $pdoDemo->prepare('DELETE FROM bk_konseling WHERE id_siswa = ?')->execute([$studentId]);
        }
    }
    if ($guruId > 0) {
        $pdoDemo->prepare('DELETE FROM master_guru WHERE id_guru = ?')->execute([$guruId]);
    }
    if ($studentId > 0) {
        $pdoDemo->prepare('DELETE FROM master_siswa WHERE id_siswa = ?')->execute([$studentId]);
    }
    if ($testUserId > 0) {
        $pdoDemo->prepare('DELETE FROM log WHERE id_user = ?')->execute([$testUserId]);
        $pdoDemo->prepare('DELETE FROM users_groups WHERE user_id = ?')->execute([$testUserId]);
        $pdoDemo->prepare('DELETE FROM users WHERE id = ?')->execute([$testUserId]);
    }
    @unlink($cookieDemo);
    @unlink($cookieSiswa);
};
register_shutdown_function($cleanup);

echo "== BK & Kedisiplinan Modern E2E ==\n";

// 1. Authentication is required for the overview.
$r = req('GET', '/api/v1/bk/overview');
$j = json_decode($r['body'], true);
check('Anon GET /api/v1/bk/overview -> 401 JSON', $r['code'] === 401 && ($j['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$r['code']}");

// 2. Login as demo tenant administrator.
$rAuth = req('GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rAuth['body'], $m);
if (empty($m[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rAuth['body'], $m);
$rLogin = req('POST', '/auth/cek_login', ['form' => ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $m[1] ?? '']]);
$rDash = req('GET', '/dashboard');
check('Admin login on demo tenant', $rDash['code'] === 200, "HTTP {$rDash['code']}");

// 3. A demo session must not authenticate against the main tenant.
$rCross = reqHost($domainMain, $cookieDemo, 'GET', '/api/v1/bk/overview');
$jCross = json_decode($rCross['body'], true);
check('Cross-tenant session isolation -> 401', $rCross['code'] === 401 && ($jCross['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$rCross['code']}");

// 4. Create an isolated student account so RBAC tests never use live credentials.
$siswaGroupId = (int)$pdoDemo->query("SELECT id FROM groups WHERE name = 'siswa'")->fetchColumn();
if ($siswaGroupId <= 0) throw new RuntimeException('Siswa group is missing in nos_t_demo.');
$insertUser = $pdoDemo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name) VALUES (?, ?, ?, ?, ?, 1, ?, ?)');
$insertUser->execute([
    '127.0.0.1',
    $testUsername,
    password_hash($testPassword, PASSWORD_DEFAULT),
    $testUsername . '@example.invalid',
    time(),
    'BK',
    'E2E',
]);
$testUserId = (int)$pdoDemo->lastInsertId();
$pdoDemo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$testUserId, $siswaGroupId]);
check('Isolated student account created', $testUserId > 0, "user=$testUserId");

$rSAuth = reqHost($domainDemo, $cookieSiswa, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rSAuth['body'], $ms);
if (empty($ms[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rSAuth['body'], $ms);
reqHost($domainDemo, $cookieSiswa, 'POST', '/auth/cek_login', ['form' => ['identity' => $testUsername, 'password' => $testPassword, 'csrf_token' => $ms[1] ?? '']]);
$rSBoot = reqHost($domainDemo, $cookieSiswa, 'GET', '/api/v1/bootstrap');
$jSBoot = json_decode($rSBoot['body'], true);
$siswaToken = $jSBoot['meta']['csrf_token'] ?? '';
check('Isolated siswa login bootstrap -> 200 (role=siswa)', $rSBoot['code'] === 200 && ($jSBoot['data']['user']['role'] ?? '') === 'siswa', "HTTP {$rSBoot['code']}");
$rSiswaRead = reqHost($domainDemo, $cookieSiswa, 'GET', '/api/v1/bk/overview');
$jSiswaRead = json_decode($rSiswaRead['body'], true);
check('Siswa blocked from BK overview -> 403', $rSiswaRead['code'] === 403 && ($jSiswaRead['code'] ?? '') === 'FORBIDDEN', "HTTP {$rSiswaRead['code']}");
$rSiswaWrite = reqHost($domainDemo, $cookieSiswa, 'POST', '/api/v1/bk/catatan/save', [
    'json' => ['id_siswa' => 999999, 'topik_bahasan' => $marker . ' unauthorized BK write'],
    'headers' => ["X-CSRF-TOKEN: $siswaToken"],
]);
$jSiswaWrite = json_decode($rSiswaWrite['body'], true);
check('Siswa blocked from saving BK note -> 403', $rSiswaWrite['code'] === 403 && ($jSiswaWrite['code'] ?? '') === 'FORBIDDEN', "HTTP {$rSiswaWrite['code']}");
reqHost($domainDemo, $cookieSiswa, 'GET', '/logout');

// 5. SPA shell and overview contract.
$rSpa = req('GET', '/app/bk');
check('Auth /app/bk -> 200 SPA shell', $rSpa['code'] === 200 && strpos($rSpa['body'], 'id="root"') !== false, "HTTP {$rSpa['code']}");
$rOverview = req('GET', '/api/v1/bk/overview');
$jOverview = json_decode($rOverview['body'], true);
$data = $jOverview['data'] ?? [];
check('GET /api/v1/bk/overview -> 200 with BK schema', $rOverview['code'] === 200
    && isset($data['catatan_konseling'], $data['rekap_kedisiplinan'], $data['siswa_options'], $data['guru_options'], $data['thresholds']), "HTTP {$rOverview['code']}");
$token = $jOverview['meta']['csrf_token'] ?? '';

// 6. CSRF is enforced by MY_Security before controller validation.
$rBad = req('POST', '/api/v1/bk/catatan/save', [
    'json' => ['id_siswa' => 999999, 'topik_bahasan' => $marker . ' no CSRF'],
    'headers' => ['X-CSRF-TOKEN: invalid-token'],
]);
$jBad = json_decode($rBad['body'], true);
check('POST /api/v1/bk/catatan/save without CSRF -> 403 CSRF_MISMATCH', $rBad['code'] === 403 && ($jBad['code'] ?? '') === 'CSRF_MISMATCH', "HTTP {$rBad['code']}");

// 7. Server-side validation rejects unknown students and non-POST methods.
$rInvalid = req('POST', '/api/v1/bk/catatan/save', [
    'json' => ['id_siswa' => 999999, 'topik_bahasan' => $marker . ' unknown student'],
    'headers' => ["X-CSRF-TOKEN: $token"],
]);
$jInvalid = json_decode($rInvalid['body'], true);
check('Unknown tenant student -> 422 VALIDATION_ERROR', $rInvalid['code'] === 422 && ($jInvalid['code'] ?? '') === 'VALIDATION_ERROR', "HTTP {$rInvalid['code']}");
$token = $jInvalid['meta']['csrf_token'] ?? $token;
$rMethod = req('GET', '/api/v1/bk/catatan/save');
$jMethod = json_decode($rMethod['body'], true);
check('GET save endpoint -> 405 METHOD_NOT_ALLOWED', $rMethod['code'] === 405 && ($jMethod['code'] ?? '') === 'METHOD_NOT_ALLOWED', "HTTP {$rMethod['code']}");

// 8. Seed isolated student/counselor rows for a real functional write.
$insertStudent = $pdoDemo->prepare('INSERT INTO master_siswa (nisn, nis, nama, username, password, kelas_awal, nik, warga_negara, uid) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$insertStudent->execute([
    $numericId,
    'E2E' . $numericId,
    'Siswa E2E BK ' . $suffix,
    'bk_e2e_' . strtolower($suffix),
    'not-a-login-account',
    $numericId,
    substr($suffix, 0, 30),
    'Indonesia',
    'bk-e2e-' . strtolower($suffix),
]);
$studentId = (int)$pdoDemo->lastInsertId();
$insertGuru = $pdoDemo->prepare('INSERT INTO master_guru (nip, nama_guru, status_aktif) VALUES (?, ?, 1)');
$insertGuru->execute([substr($suffix, 0, 30), 'Guru BK E2E ' . $suffix]);
$guruId = (int)$pdoDemo->lastInsertId();
check('Isolated student and counselor fixtures created', $studentId > 0 && $guruId > 0, "student=$studentId,guru=$guruId");

$rInvalidGuru = req('POST', '/api/v1/bk/catatan/save', [
    'json' => ['id_siswa' => $studentId, 'id_guru_bk' => 999999, 'topik_bahasan' => $marker . ' unknown counselor'],
    'headers' => ["X-CSRF-TOKEN: $token"],
]);
$jInvalidGuru = json_decode($rInvalidGuru['body'], true);
check('Unknown tenant counselor -> 422 VALIDATION_ERROR', $rInvalidGuru['code'] === 422 && ($jInvalidGuru['code'] ?? '') === 'VALIDATION_ERROR', "HTTP {$rInvalidGuru['code']}");
$token = $jInvalidGuru['meta']['csrf_token'] ?? $token;

// 9. Hostile tenant fields must be ignored; only NOS_TENANT_DB may select the DB.
$payload = [
    'id_siswa' => $studentId,
    'id_guru_bk' => $guruId,
    'tanggal_konseling' => date('Y-m-d'),
    'jenis_layanan' => 'penjuruan_timteng_ptn',
    'topik_bahasan' => $marker . ' pendampingan siswa',
    'gejala_masalah' => 'Gejala E2E',
    'analisis_latar_belakang' => 'Latar belakang E2E',
    'tindakan_solusi' => 'Solusi E2E',
    'rencana_tindak_lanjut' => 'Tindak lanjut E2E',
    'status_kasus' => 'dalam_proses',
    'tingkat_urgensi' => 'sedang',
    'is_rahasia' => true,
    'tenant_id' => 'main',
    'db_name' => 'nos_staging',
];
$rSave = req('POST', '/api/v1/bk/catatan/save', ['json' => $payload, 'headers' => ["X-CSRF-TOKEN: $token"]]);
$jSave = json_decode($rSave['body'], true);
$noteId = (int)($jSave['data']['id'] ?? 0);
check('Valid CSRF note save -> 201', $rSave['code'] === 201 && $noteId > 0, "HTTP {$rSave['code']}, id=$noteId");
check('Hostile tenant fields ignored (meta tenant remains demo)', ($jSave['meta']['tenant'] ?? '') === 'demo', (string)($jSave['meta']['tenant'] ?? ''));
$token = $jSave['meta']['csrf_token'] ?? $token;

// 10. Saved note is visible through the API and exists only in the demo DB.
$rAfter = req('GET', '/api/v1/bk/overview');
$jAfter = json_decode($rAfter['body'], true);
$found = false;
foreach (($jAfter['data']['catatan_konseling'] ?? []) as $row) {
    if ((int)($row['id'] ?? 0) === $noteId && strpos((string)($row['topik_bahasan'] ?? ''), $marker) === 0 && ($row['jenis_layanan'] ?? '') === 'penjuruan_timteng_ptn') $found = true;
}
check('Saved counseling note appears in overview', $found);
check('Test note exists exactly once in nos_t_demo', markerCount($pdoDemo, $marker) === 1, 'count=' . markerCount($pdoDemo, $marker));
check('Test note never written to nos_staging', markerCount($pdoMain, $marker) === 0, 'count=' . markerCount($pdoMain, $marker));

// 11. Explicit cleanup, including a shutdown fallback above.
$cleanup();
check('Cleanup removes counseling note from demo', markerCount($pdoDemo, $marker) === 0, 'count=' . markerCount($pdoDemo, $marker));
check('Cleanup leaves main tenant untouched', markerCount($pdoMain, $marker) === 0, 'count=' . markerCount($pdoMain, $marker));
$studentLeft = (int)$pdoDemo->query('SELECT COUNT(*) FROM master_siswa WHERE id_siswa = ' . (int)$studentId)->fetchColumn();
$guruLeft = (int)$pdoDemo->query('SELECT COUNT(*) FROM master_guru WHERE id_guru = ' . (int)$guruId)->fetchColumn();
$userLeft = $testUserId > 0 ? (int)$pdoDemo->query('SELECT COUNT(*) FROM users WHERE id = ' . (int)$testUserId)->fetchColumn() : 0;
$membershipLeft = $testUserId > 0 ? (int)$pdoDemo->query('SELECT COUNT(*) FROM users_groups WHERE user_id = ' . (int)$testUserId)->fetchColumn() : 0;
$logLeft = $testUserId > 0 ? (int)$pdoDemo->query('SELECT COUNT(*) FROM `log` WHERE id_user = ' . (int)$testUserId)->fetchColumn() : 0;
check('Cleanup removes seeded student and counselor', $studentLeft === 0 && $guruLeft === 0, "student=$studentLeft,guru=$guruLeft");
check('Cleanup removes isolated user, group membership, and login log', $userLeft === 0 && $membershipLeft === 0 && $logLeft === 0, "user=$userLeft,membership=$membershipLeft,log=$logLeft");

echo $fails === 0 ? "\n== BK E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
