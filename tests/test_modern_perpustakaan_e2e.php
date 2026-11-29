<?php
/**
 * E2E Security, RBAC, Tenant Isolation & Functional Suite:
 * Wave 2 — E-Perpustakaan (/app/perpustakaan & /api/v1/perpustakaan/*)
 * Run: php tests/test_modern_perpustakaan_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$studentDomain = getenv('NOS_TEST_STUDENT_HOST') ?: $domainMain;
$studentIdentity = getenv('NOS_TEST_STUDENT_IDENTITY') ?: 'MASBojongjati123';
$studentPassword = getenv('NOS_TEST_STUDENT_PASSWORD') ?: '0115063121';
$cookieDemo = sys_get_temp_dir() . '/nos_perpus_demo_' . getmypid() . '.txt';
$cookieSiswa = sys_get_temp_dir() . '/nos_perpus_siswa_' . getmypid() . '.txt';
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

echo "== Wave 2: E-Perpustakaan (/app/perpustakaan & /api/v1/perpustakaan/*) E2E ==\n";

// 1. Unauthenticated checks
$rAnon = req('GET', '/api/v1/perpustakaan/overview');
$jAnon = json_decode($rAnon['body'], true);
check('Anon /api/v1/perpustakaan/overview -> 401 JSON', $rAnon['code'] === 401 && ($jAnon['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$rAnon['code']}");

// 2. Admin login on demo
$rAuth = req('GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rAuth['body'], $m);
if (empty($m[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rAuth['body'], $m);
$rLogin = req('POST', '/auth/cek_login', ['form' => ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $m[1] ?? '']]);
check('Admin login on demo tenant', $rLogin['code'] === 200, "HTTP {$rLogin['code']}");

// 3. Cross-tenant isolation
$rCross = reqHost($domainMain, $cookieDemo, 'GET', '/api/v1/perpustakaan/overview');
check('Cross-tenant isolation /api/v1/perpustakaan/overview -> 401', $rCross['code'] === 401, "HTTP {$rCross['code']}");

// 4. Siswa RBAC blocked
$rSAuth = reqHost($studentDomain, $cookieSiswa, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rSAuth['body'], $ms);
if (empty($ms[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rSAuth['body'], $ms);
reqHost($studentDomain, $cookieSiswa, 'POST', '/auth/cek_login', ['form' => ['identity' => $studentIdentity, 'password' => $studentPassword, 'csrf_token' => $ms[1] ?? '']]);
$rSiswa = reqHost($studentDomain, $cookieSiswa, 'GET', '/api/v1/perpustakaan/overview');
$jSiswa = json_decode($rSiswa['body'], true);
check('Siswa RBAC blocked /api/v1/perpustakaan/overview -> 403 FORBIDDEN', $rSiswa['code'] === 403 && ($jSiswa['code'] ?? '') === 'FORBIDDEN', "HTTP {$rSiswa['code']}");

// 5. SPA & Overview
$rSpa = req('GET', '/app/perpustakaan');
check('Auth /app/perpustakaan -> 200 SPA shell', $rSpa['code'] === 200 && strpos($rSpa['body'], 'id="root"') !== false, "HTTP {$rSpa['code']}");

$rBoot = req('GET', '/api/v1/bootstrap');
$jBoot = json_decode($rBoot['body'], true);
$csrf = $jBoot['meta']['csrf_token'] ?? '';

$rOv = req('GET', '/api/v1/perpustakaan/overview');
$jOv = json_decode($rOv['body'], true);
check('GET /api/v1/perpustakaan/overview -> 200', $rOv['code'] === 200 && ($jOv['success'] ?? false) === true && isset($jOv['data']['stats']), "HTTP {$rOv['code']}");

$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$siswaId = (int)($jOv['data']['siswa_options'][0]['id_siswa'] ?? 0);
$seededSiswaId = 0;
if ($siswaId <= 0) {
    $pdo->exec("INSERT INTO master_siswa (nisn, nis, nama, jenis_kelamin, username, password, agama, kelas_awal, nik, warga_negara, uid) VALUES ('99990001', '99990001', 'Siswa Test Perpus', 'L', 'perpus_test_siswa', 'x', 'Islam', 1, '0000000000000001', 'WNI', 'perpus_test_uid')");
    $seededSiswaId = (int)$pdo->lastInsertId();
    $siswaId = $seededSiswaId;
    $rOv2 = req('GET', '/api/v1/perpustakaan/overview');
    $jOv2 = json_decode($rOv2['body'], true);
    $siswaId = (int)($jOv2['data']['siswa_options'][0]['id_siswa'] ?? $seededSiswaId);
}
check('Overview provides siswa_options for quick loan', $siswaId > 0, "id_siswa=$siswaId");

// 6. CSRF & Validation
$rNoCsrf = req('POST', '/api/v1/perpustakaan/buku/save', ['json' => ['judul' => 'Test No CSRF', 'pengarang' => 'Tester']]);
$jNoCsrf = json_decode($rNoCsrf['body'], true);
check('POST /api/v1/perpustakaan/buku/save without CSRF -> 403 CSRF_MISMATCH', $rNoCsrf['code'] === 403 && ($jNoCsrf['code'] ?? '') === 'CSRF_MISMATCH', "HTTP {$rNoCsrf['code']}");

$rInvalid = req('POST', '/api/v1/perpustakaan/buku/save', [
    'json' => ['judul' => 'A', 'pengarang' => 'B'],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('Invalid book validation -> 422 VALIDATION_ERROR', $rInvalid['code'] === 422, "HTTP {$rInvalid['code']}");

// 7. Full lifecycle: Create book -> Borrow -> Prevent delete while borrowed -> Return -> Delete book
$testBarcode = 'TEST-E2E-' . getmypid();
$rCreate = req('POST', '/api/v1/perpustakaan/buku/save', [
    'json' => [
        'judul' => 'E2E Test Book Modern',
        'pengarang' => 'QA Engineer',
        'barcode_buku' => $testBarcode,
        'format_buku' => 'fisik',
        'stok_total' => 2,
        'stok_tersedia' => 2,
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jCreate = json_decode($rCreate['body'], true);
$bookId = (int)($jCreate['data']['id'] ?? 0);
check('POST /api/v1/perpustakaan/buku/save -> 201', $rCreate['code'] === 201 && $bookId > 0, "HTTP {$rCreate['code']}, id=$bookId");

$rPinjam = req('POST', '/api/v1/perpustakaan/pinjam', [
    'json' => ['barcode_buku' => $testBarcode, 'id_siswa' => $siswaId, 'durasi' => 7, 'catatan' => 'E2E Test Loan'],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jPinjam = json_decode($rPinjam['body'], true);
$sirkulasiId = (int)($jPinjam['data']['sirkulasi_id'] ?? 0);
check('POST /api/v1/perpustakaan/pinjam -> 201', $rPinjam['code'] === 201 && $sirkulasiId > 0, "HTTP {$rPinjam['code']}, trx=$sirkulasiId");

$rDelBorrowed = req('POST', '/api/v1/perpustakaan/buku/delete', [
    'json' => ['id' => $bookId],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('Delete borrowed book blocked -> 422', $rDelBorrowed['code'] === 422, "HTTP {$rDelBorrowed['code']}");

$rKembali = req('POST', '/api/v1/perpustakaan/kembali', [
    'json' => ['sirkulasi_id' => $sirkulasiId, 'kondisi' => 'baik'],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('POST /api/v1/perpustakaan/kembali -> 200', $rKembali['code'] === 200, "HTTP {$rKembali['code']}");

$rDelBook = req('POST', '/api/v1/perpustakaan/buku/delete', [
    'json' => ['id' => $bookId],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('POST /api/v1/perpustakaan/buku/delete -> 200', $rDelBook['code'] === 200, "HTTP {$rDelBook['code']}");

// Cleanup circulation test row & verify zero residue
$pdo->prepare('DELETE FROM perpustakaan_sirkulasi WHERE id = ?')->execute([$sirkulasiId]);
if ($seededSiswaId > 0) {
    $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa = ?')->execute([$seededSiswaId]);
}
$remBuku = (int)$pdo->query("SELECT COUNT(*) FROM perpustakaan_buku WHERE barcode_buku = " . $pdo->quote($testBarcode))->fetchColumn();
$stmtRemTrx = $pdo->prepare('SELECT COUNT(*) FROM perpustakaan_sirkulasi WHERE id = ?');
$stmtRemTrx->execute([$sirkulasiId]);
$remTrx = (int)$stmtRemTrx->fetchColumn();
$remSeeded = $seededSiswaId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM master_siswa WHERE id_siswa = $seededSiswaId")->fetchColumn() : 0;
check('Zero leftover rows in nos_t_demo after Perpustakaan E2E', $remBuku === 0 && $remTrx === 0 && $remSeeded === 0, "buku=$remBuku, trx=$remTrx, siswa=$remSeeded");

@unlink($cookieDemo);
@unlink($cookieSiswa);
echo $fails === 0 ? "\n== PERPUSTAKAAN E2E ALL PASSED (0 FAILED) ==\n" : "\n== PERPUSTAKAAN E2E FAILED: $fails ==\n";
exit($fails === 0 ? 0 : 1);
