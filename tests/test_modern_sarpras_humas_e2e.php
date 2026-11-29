<?php
/**
 * E2E Security, RBAC, Tenant Isolation & Functional Suite:
 * Wave 2 — Standalone Sarpras (/app/sarpras & /api/v1/sarpras/*)
 *          & Standalone Humas (/app/humas & /api/v1/humas/*)
 * Run: php tests/test_modern_sarpras_humas_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$studentDomain = getenv('NOS_TEST_STUDENT_HOST') ?: $domainMain;
$studentIdentity = getenv('NOS_TEST_STUDENT_IDENTITY') ?: 'MASBojongjati123';
$studentPassword = getenv('NOS_TEST_STUDENT_PASSWORD') ?: '0115063121';
$cookieDemo = sys_get_temp_dir() . '/nos_sarpras_demo_' . getmypid() . '.txt';
$cookieSiswa = sys_get_temp_dir() . '/nos_sarpras_siswa_' . getmypid() . '.txt';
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

echo "== Wave 2: Standalone Sarpras (/app/sarpras) & Standalone Humas (/app/humas) E2E ==\n";

// 1. Unauthenticated checks
foreach (['/api/v1/sarpras/overview', '/api/v1/humas/overview'] as $ep) {
    $rAnon = req('GET', $ep);
    $jAnon = json_decode($rAnon['body'], true);
    check("Anon $ep -> 401 JSON", $rAnon['code'] === 401 && ($jAnon['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$rAnon['code']}");
}

// 2. Admin login on demo
$rAuth = req('GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rAuth['body'], $m);
if (empty($m[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rAuth['body'], $m);
$rLogin = req('POST', '/auth/cek_login', ['form' => ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $m[1] ?? '']]);
check('Admin login on demo tenant', $rLogin['code'] === 200, "HTTP {$rLogin['code']}");

// 3. Cross-tenant isolation
foreach (['/api/v1/sarpras/overview', '/api/v1/humas/overview'] as $ep) {
    $rCross = reqHost($domainMain, $cookieDemo, 'GET', $ep);
    check("Cross-tenant isolation $ep -> 401", $rCross['code'] === 401, "HTTP {$rCross['code']}");
}

// 4. Siswa RBAC blocked
$rSAuth = reqHost($studentDomain, $cookieSiswa, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $rSAuth['body'], $ms);
if (empty($ms[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $rSAuth['body'], $ms);
reqHost($studentDomain, $cookieSiswa, 'POST', '/auth/cek_login', ['form' => ['identity' => $studentIdentity, 'password' => $studentPassword, 'csrf_token' => $ms[1] ?? '']]);
foreach (['/api/v1/sarpras/overview', '/api/v1/humas/overview'] as $ep) {
    $rSiswa = reqHost($studentDomain, $cookieSiswa, 'GET', $ep);
    $jSiswa = json_decode($rSiswa['body'], true);
    check("Siswa RBAC blocked $ep -> 403 FORBIDDEN", $rSiswa['code'] === 403 && ($jSiswa['code'] ?? '') === 'FORBIDDEN', "HTTP {$rSiswa['code']}");
}

// 5. SPA Routes & Separate Overviews
$rSpa = req('GET', '/app/sarpras');
check('Auth /app/sarpras -> 200 SPA shell', $rSpa['code'] === 200 && strpos($rSpa['body'], 'id="root"') !== false, "HTTP {$rSpa['code']}");
$rSpa2 = req('GET', '/app/humas');
check('Auth /app/humas -> 200 SPA shell', $rSpa2['code'] === 200 && strpos($rSpa2['body'], 'id="root"') !== false, "HTTP {$rSpa2['code']}");

$rBoot = req('GET', '/api/v1/bootstrap');
$jBoot = json_decode($rBoot['body'], true);
$csrf = $jBoot['meta']['csrf_token'] ?? '';

$rOvSarpras = req('GET', '/api/v1/sarpras/overview');
$jOvSarpras = json_decode($rOvSarpras['body'], true);
check('GET /api/v1/sarpras/overview -> 200 (isolated Sarpras schema)', $rOvSarpras['code'] === 200 && isset($jOvSarpras['data']['stats'], $jOvSarpras['data']['inventaris_list'], $jOvSarpras['data']['proker_list']) && !isset($jOvSarpras['data']['kemitraan_list']), "HTTP {$rOvSarpras['code']}");

$rOvHumas = req('GET', '/api/v1/humas/overview');
$jOvHumas = json_decode($rOvHumas['body'], true);
check('GET /api/v1/humas/overview -> 200 (isolated Humas schema)', $rOvHumas['code'] === 200 && isset($jOvHumas['data']['stats'], $jOvHumas['data']['kemitraan_list'], $jOvHumas['data']['komite_list']) && !isset($jOvHumas['data']['inventaris_list']), "HTTP {$rOvHumas['code']}");

// 6. CSRF & Validation
$rNoCsrf = req('POST', '/api/v1/sarpras/inventaris/save', ['json' => ['nama_barang' => 'No CSRF Item']]);
$jNoCsrf = json_decode($rNoCsrf['body'], true);
check('POST /api/v1/sarpras/inventaris/save without CSRF -> 403 CSRF_MISMATCH', $rNoCsrf['code'] === 403 && ($jNoCsrf['code'] ?? '') === 'CSRF_MISMATCH', "HTTP {$rNoCsrf['code']}");

$rInvalidInv = req('POST', '/api/v1/sarpras/inventaris/save', [
    'json' => ['nama_barang' => 'X'],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('Invalid inventaris validation -> 422', $rInvalidInv['code'] === 422, "HTTP {$rInvalidInv['code']}");

// 7. CRUD Lifecycle for Sarpras & Humas independently
$testKode = 'INV-E2E-' . getmypid();
$rCreateInv = req('POST', '/api/v1/sarpras/inventaris/save', [
    'json' => [
        'kode_barang' => $testKode,
        'nama_barang' => 'Proyektor Test E2E',
        'kategori' => 'elektronik_it',
        'lokasi_ruang' => 'Lab Komputer',
        'jumlah' => 2,
        'nilai_perolehan' => 5500000,
        'kondisi' => 'baik',
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jCreateInv = json_decode($rCreateInv['body'], true);
$invId = (int)($jCreateInv['data']['id'] ?? 0);
check('POST /api/v1/sarpras/inventaris/save -> 201', $rCreateInv['code'] === 201 && $invId > 0, "HTTP {$rCreateInv['code']}, id=$invId");

$rCreateMaint = req('POST', '/api/v1/sarpras/pemeliharaan/save', [
    'json' => [
        'jenis' => 'perbaikan',
        'pelapor' => 'Guru Piket E2E',
        'uraian' => 'Pembersihan Lensa Proyektor E2E',
        'biaya' => 150000,
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jCreateMaint = json_decode($rCreateMaint['body'], true);
$maintId = (int)($jCreateMaint['data']['id'] ?? 0);
check('POST /api/v1/sarpras/pemeliharaan/save -> 201', $rCreateMaint['code'] === 201 && $maintId > 0, "HTTP {$rCreateMaint['code']}, id=$maintId");

$rCreateProker = req('POST', '/api/v1/sarpras/proker/save', [
    'json' => [
        'nama_program' => 'Proker Sarpras E2E',
        'siklus' => 'semester',
        'indikator_mutu' => 'KIR Lengkap',
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jCreateProker = json_decode($rCreateProker['body'], true);
$prokerId = (int)($jCreateProker['data']['id'] ?? 0);
check('POST /api/v1/sarpras/proker/save -> 201', $rCreateProker['code'] === 201 && $prokerId > 0, "HTTP {$rCreateProker['code']}, id=$prokerId");

$rCreateMitra = req('POST', '/api/v1/humas/kemitraan/save', [
    'json' => [
        'nama_mitra' => 'Puskesmas E2E Test',
        'kategori' => 'kesehatan',
        'nomor_mou' => 'MOU-E2E-' . getmypid(),
        'ruang_lingkup' => 'UKS & Pemeriksaan Berkala',
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jCreateMitra = json_decode($rCreateMitra['body'], true);
$mitraId = (int)($jCreateMitra['data']['id'] ?? 0);
check('POST /api/v1/humas/kemitraan/save -> 201', $rCreateMitra['code'] === 201 && $mitraId > 0, "HTTP {$rCreateMitra['code']}, id=$mitraId");

$rCreateTamu = req('POST', '/api/v1/humas/tamu/save', [
    'json' => [
        'jenis' => 'buku_tamu',
        'nama_tamu_pemohon' => 'Tamu E2E Test',
        'instansi' => 'Kemenag Kab',
        'keperluan_informasi' => 'Monitoring E2E',
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jCreateTamu = json_decode($rCreateTamu['body'], true);
$tamuId = (int)($jCreateTamu['data']['id'] ?? 0);
check('POST /api/v1/humas/tamu/save -> 201', $rCreateTamu['code'] === 201 && $tamuId > 0, "HTTP {$rCreateTamu['code']}, id=$tamuId");

$rCreateKomite = req('POST', '/api/v1/humas/komite/save', [
    'json' => [
        'jenis' => 'aspirasi',
        'nama_atau_agenda' => 'Aspirasi Wali E2E',
        'jabatan_atau_pengirim' => 'Wali Murid X',
        'uraian' => 'Usulan kegiatan ekstrakurikuler',
    ],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
$jCreateKomite = json_decode($rCreateKomite['body'], true);
$komiteId = (int)($jCreateKomite['data']['id'] ?? 0);
check('POST /api/v1/humas/komite/save -> 201', $rCreateKomite['code'] === 201 && $komiteId > 0, "HTTP {$rCreateKomite['code']}, id=$komiteId");

$rDelInv = req('POST', '/api/v1/sarpras/inventaris/delete', [
    'json' => ['id' => $invId],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('POST /api/v1/sarpras/inventaris/delete -> 200', $rDelInv['code'] === 200, "HTTP {$rDelInv['code']}");

$rDelMitra = req('POST', '/api/v1/humas/kemitraan/delete', [
    'json' => ['id' => $mitraId],
    'headers' => ["X-CSRF-TOKEN: $csrf"],
]);
check('POST /api/v1/humas/kemitraan/delete -> 200', $rDelMitra['code'] === 200, "HTTP {$rDelMitra['code']}");

// Cleanup remaining test rows & verify zero residue
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if ($maintId > 0) $pdo->prepare('DELETE FROM sarpras_pemeliharaan WHERE id = ?')->execute([$maintId]);
if ($prokerId > 0) $pdo->prepare('DELETE FROM sarpras_proker WHERE id = ?')->execute([$prokerId]);
if ($tamuId > 0) $pdo->prepare('DELETE FROM humas_tamu_ppid WHERE id = ?')->execute([$tamuId]);
if ($komiteId > 0) $pdo->prepare('DELETE FROM humas_komite WHERE id = ?')->execute([$komiteId]);

$remInv = (int)$pdo->query("SELECT COUNT(*) FROM sarpras_inventaris WHERE kode_barang = " . $pdo->quote($testKode))->fetchColumn();
$remMaint = $maintId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM sarpras_pemeliharaan WHERE id = $maintId")->fetchColumn() : 0;
$remProker = $prokerId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM sarpras_proker WHERE id = $prokerId")->fetchColumn() : 0;
$remMitra = $mitraId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM humas_kemitraan WHERE id = $mitraId")->fetchColumn() : 0;
$remTamu = $tamuId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM humas_tamu_ppid WHERE id = $tamuId")->fetchColumn() : 0;
$remKomite = $komiteId > 0 ? (int)$pdo->query("SELECT COUNT(*) FROM humas_komite WHERE id = $komiteId")->fetchColumn() : 0;
check('Zero leftover rows in nos_t_demo after Sarpras & Humas E2E', $remInv === 0 && $remMaint === 0 && $remProker === 0 && $remMitra === 0 && $remTamu === 0 && $remKomite === 0, "inv=$remInv, maint=$remMaint, proker=$remProker, mitra=$remMitra, tamu=$remTamu, komite=$remKomite");

@unlink($cookieDemo);
@unlink($cookieSiswa);
echo $fails === 0 ? "\n== SARPRAS & HUMAS E2E ALL PASSED (0 FAILED) ==\n" : "\n== SARPRAS & HUMAS E2E FAILED: $fails ==\n";
exit($fails === 0 ? 0 : 1);
