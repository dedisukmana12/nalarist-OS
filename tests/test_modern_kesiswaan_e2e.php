<?php
/**
 * E2E Security, RBAC, Tenant Isolation & Functional Suite:
 * Wave 2 — Kesiswaan (/app/kesiswaan & /api/v1/kesiswaan/*)
 * Run: php tests/test_modern_kesiswaan_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$studentDomain = getenv('NOS_TEST_STUDENT_HOST') ?: $domainMain;
$studentIdentity = getenv('NOS_TEST_STUDENT_IDENTITY') ?: 'MASBojongjati123';
$studentPassword = getenv('NOS_TEST_STUDENT_PASSWORD') ?: '0115063121';
$cookieDemo = sys_get_temp_dir() . '/nos_kesiswaan_demo_' . getmypid() . '.txt';
$cookieSiswa = sys_get_temp_dir() . '/nos_kesiswaan_siswa_' . getmypid() . '.txt';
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

echo "== Wave 2: Kesiswaan, Talenta & OSIM (/app/kesiswaan & /api/v1/kesiswaan/*) E2E ==\n";

// 1. Unauthenticated checks
$rAnon = req('GET', '/api/v1/kesiswaan/overview');
$jAnon = json_decode($rAnon['body'], true);
check('Anon /api/v1/kesiswaan/overview -> 401 JSON', $rAnon['code'] === 401 && ($jAnon['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$rAnon['code']}");

// 2. Admin login on demo
$rAuth = req('GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rAuth['body'], $m);
if (empty($m[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rAuth['body'], $m);
$rLogin = req('POST', '/auth/cek_login', ['form' => ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $m[1] ?? '']]);
check('Admin login on demo tenant', $rLogin['code'] === 200, "HTTP {$rLogin['code']}");

// 3. Cross-tenant isolation
$rCross = reqHost($domainMain, $cookieDemo, 'GET', '/api/v1/kesiswaan/overview');
check('Cross-tenant isolation /api/v1/kesiswaan/overview -> 401', $rCross['code'] === 401, "HTTP {$rCross['code']}");

// 4. Siswa RBAC blocked
$rSAuth = reqHost($studentDomain, $cookieSiswa, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rSAuth['body'], $ms);
if (empty($ms[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rSAuth['body'], $ms);
reqHost($studentDomain, $cookieSiswa, 'POST', '/auth/cek_login', ['form' => ['identity' => $studentIdentity, 'password' => $studentPassword, 'csrf_token' => $ms[1] ?? '']]);
$rSiswa = reqHost($studentDomain, $cookieSiswa, 'GET', '/api/v1/kesiswaan/overview');
$jSiswa = json_decode($rSiswa['body'], true);
check('Siswa RBAC blocked /api/v1/kesiswaan/overview -> 403 FORBIDDEN', $rSiswa['code'] === 403 && ($jSiswa['code'] ?? '') === 'FORBIDDEN', "HTTP {$rSiswa['code']}");

// 5. SPA Route & Overview
$rSpa = req('GET', '/app/kesiswaan');
check('Auth /app/kesiswaan -> 200 SPA shell', $rSpa['code'] === 200 && strpos($rSpa['body'], 'id="root"') !== false, "HTTP {$rSpa['code']}");

$rBoot = req('GET', '/api/v1/bootstrap');
$jBoot = json_decode($rBoot['body'], true);
$csrf = $jBoot['meta']['csrf_token'] ?? '';

$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$rOv = req('GET', '/api/v1/kesiswaan/overview');
$jOv = json_decode($rOv['body'], true);
check('GET /api/v1/kesiswaan/overview -> 200', $rOv['code'] === 200 && isset($jOv['data']['stats'], $jOv['data']['prestasi_list'], $jOv['data']['osim_list'], $jOv['data']['layanan_list']), "HTTP {$rOv['code']}");

$siswaId = (int)($jOv['data']['siswa_options'][0]['id_siswa'] ?? 0);
$seededSiswaId = 0;
if ($siswaId <= 0) {
    $pdo->exec("INSERT INTO master_siswa (nisn, nis, nama, jenis_kelamin, username, password, agama, kelas_awal, nik, warga_negara, uid) VALUES ('99990002', '99990002', 'Siswa Test Kesiswaan', 'L', 'kesiswaan_test_siswa', 'x', 'Islam', 1, '0000000000000002', 'WNI', 'kesiswaan_test_uid')");
    $seededSiswaId = (int)$pdo->lastInsertId();
    $siswaId = $seededSiswaId;
}

// 6. CSRF & Validation
$rNoCsrf = req('POST', '/api/v1/kesiswaan/prestasi/save', ['json' => ['id_siswa' => $siswaId, 'nama_lomba' => 'No CSRF']]);
$jNoCsrf = json_decode($rNoCsrf['body'], true);
check('POST /api/v1/kesiswaan/prestasi/save without CSRF -> 403 CSRF_MISMATCH', $rNoCsrf['code'] === 403 && ($jNoCsrf['code'] ?? '') === 'CSRF_MISMATCH', "HTTP {$rNoCsrf['code']}");

$rInvalid = req('POST', '/api/v1/kesiswaan/prestasi/save', [
    'json' => ['id_siswa' => 0, 'nama_lomba' => 'X'],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('Invalid prestasi validation -> 422', $rInvalid['code'] === 422, "HTTP {$rInvalid['code']}");

// 7. CRUD Lifecycle: Prestasi, OSIM, Layanan, Proker -> Delete & Cleanup
$rPrestasi = req('POST', '/api/v1/kesiswaan/prestasi/save', [
    'json' => [
        'id_siswa' => $siswaId,
        'ajang' => 'OMI_KSM',
        'nama_lomba' => 'KSM Matematika E2E',
        'tingkat' => 'kabupaten',
        'peringkat' => 'Juara 1',
        'status' => 'juara',
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jPrestasi = json_decode($rPrestasi['body'], true);
$prestasiId = (int)($jPrestasi['data']['id'] ?? 0);
check('POST /api/v1/kesiswaan/prestasi/save -> 201', $rPrestasi['code'] === 201 && $prestasiId > 0, "HTTP {$rPrestasi['code']}, id=$prestasiId");

$rOsim = req('POST', '/api/v1/kesiswaan/osim/save', [
    'json' => [
        'jenis' => 'kegiatan',
        'nama_kegiatan' => 'LDKS Kepemimpinan E2E',
        'jabatan_sekbid' => 'Sekbid 1',
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jOsim = json_decode($rOsim['body'], true);
$osimId = (int)($jOsim['data']['id'] ?? 0);
check('POST /api/v1/kesiswaan/osim/save -> 201', $rOsim['code'] === 201 && $osimId > 0, "HTTP {$rOsim['code']}, id=$osimId");

$rLayanan = req('POST', '/api/v1/kesiswaan/layanan/save', [
    'json' => [
        'jenis_layanan' => 'pip',
        'id_siswa' => $siswaId,
        'judul_keterangan' => 'Pencairan PIP Tahap 1 E2E',
        'nominal_atau_tujuan' => 'Rp 1.000.000',
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jLayanan = json_decode($rLayanan['body'], true);
$layananId = (int)($jLayanan['data']['id'] ?? 0);
check('POST /api/v1/kesiswaan/layanan/save -> 201', $rLayanan['code'] === 201 && $layananId > 0, "HTTP {$rLayanan['code']}, id=$layananId");

$rProker = req('POST', '/api/v1/kesiswaan/proker/save', [
    'json' => [
        'nama_program' => 'Proker Kesiswaan E2E',
        'siklus' => 'semester',
        'indikator_mutu' => '5 Juara KSM',
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jProker = json_decode($rProker['body'], true);
$prokerId = (int)($jProker['data']['id'] ?? 0);
check('POST /api/v1/kesiswaan/proker/save -> 201', $rProker['code'] === 201 && $prokerId > 0, "HTTP {$rProker['code']}, id=$prokerId");

$rDelPrestasi = req('POST', '/api/v1/kesiswaan/prestasi/delete', [
    'json' => ['id' => $prestasiId],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('POST /api/v1/kesiswaan/prestasi/delete -> 200', $rDelPrestasi['code'] === 200, "HTTP {$rDelPrestasi['code']}");

// Cleanup remaining test rows & verify zero residue
if ($osimId > 0) $pdo->prepare('DELETE FROM kesiswaan_osim WHERE id = ?')->execute([$osimId]);
if ($layananId > 0) $pdo->prepare('DELETE FROM kesiswaan_layanan WHERE id = ?')->execute([$layananId]);
if ($prokerId > 0) $pdo->prepare('DELETE FROM kesiswaan_proker WHERE id = ?')->execute([$prokerId]);
if ($seededSiswaId > 0) $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa = ?')->execute([$seededSiswaId]);

$remPrestasi = $prestasiId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM kesiswaan_prestasi WHERE id = $prestasiId")->fetchColumn() : 0;
$remOsim = $osimId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM kesiswaan_osim WHERE id = $osimId")->fetchColumn() : 0;
$remLayanan = $layananId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM kesiswaan_layanan WHERE id = $layananId")->fetchColumn() : 0;
$remProker = $prokerId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM kesiswaan_proker WHERE id = $prokerId")->fetchColumn() : 0;
$remSiswa = $seededSiswaId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM master_siswa WHERE id_siswa = $seededSiswaId")->fetchColumn() : 0;
check('Zero leftover rows in nos_t_demo after Kesiswaan E2E', $remPrestasi === 0 && $remOsim === 0 && $remLayanan === 0 && $remProker === 0 && $remSiswa === 0, "prestasi=$remPrestasi, osim=$remOsim, layanan=$remLayanan, proker=$remProker, siswa=$remSiswa");

@unlink($cookieDemo);
@unlink($cookieSiswa);
echo $fails === 0 ? "\n== KESISWAAN E2E ALL PASSED (0 FAILED) ==\n" : "\n== KESISWAAN E2E FAILED: $fails ==\n";
exit($fails === 0 ? 0 : 1);
