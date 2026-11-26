<?php
/**
 * NOS Web Views & Multi-Tenant Resiliency Audit Suite
 * Simulates authenticated sessions and sweeps all major platform routes
 * ensuring PHP 8.1 safety, complete HTML rendering, and no fatal errors.
 */

$domain = getenv('NOS_AUDIT_HOST') ?: 'demo.nos.mabojongjati.duckdns.org';
$user   = getenv('NOS_AUDIT_USER') ?: 'admin';
$pass   = getenv('NOS_AUDIT_PASS') ?: 'admin123';

echo "========================================================\n";
echo " NOS Comprehensive Web Views Audit Suite\n";
echo " Target Domain: https://$domain\n";
echo "========================================================\n";

$cookieFile = tempnam(sys_get_temp_dir(), "nos_audit_");

// 1. Fetch CSRF token from login page
$ch = curl_init("https://$domain/auth");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_HEADER => true,
]);
$res = curl_exec($ch);
$hSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$headers = substr($res, 0, $hSize);
curl_close($ch);

preg_match("/nos_csrf_cookie=([a-f0-9]+)/", $headers, $mc);
$csrf = $mc[1] ?? "";
if (empty($csrf)) {
    echo " [FAIL] Could not retrieve nos_csrf_cookie from /auth\n";
    exit(1);
}

// 2. Authenticate
$ch = curl_init("https://$domain/auth/cek_login");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        "identity" => $user,
        "password" => $pass,
        "csrf_token" => $csrf
    ])
]);
$loginResp = curl_exec($ch);
curl_close($ch);

$authJson = json_decode($loginResp, true);
if (!($authJson["status"] ?? false)) {
    echo " [FAIL] Authentication failed for $user: $loginResp\n";
    exit(1);
}
echo " [OK] Authenticated successfully as $user.\n\n";

// 3. Test Routes
$routes = [
    "dashboard", "settings", "useradmin", "userguru", "usersiswa", "userorangtua", "useralumni",
    "dataguru", "datasiswa", "datakelas", "datamapel", "dataekstra", "datajurusan",
    "dataalumni", "datatahun", "cbtbanksoal", "cbtjadwal", "cbtruang", "cbtsesi",
    "cbtsesisiswa", "cbtnomorpeserta", "cbtpengawas", "cbtstatus", "cbtnilai",
    "cbtrekap", "cbtanalisis", "cbttoken", "cbtcetak", "kelasmateri",
    "kelasabsensiharian", "kelasabsensibulanan", "kelascatatan", "kelasjadwal",
    "kesiswaan/proker", "kedisiplinan", "humas/proker", "sarpras/proker", "presensi/gerbang", "kurikulum",
    "keuangan", "kaskelas", "bukuinduk", "bukurapor", "rapor", "pengumuman",
    "dbmanager", "datasiswa", "rdmexport", "aichat", "aiknowledge",
    "perpustakaan", "gurukarya", "siswakarya", "bk", "alumni", "webprofile", "portal"
];

$passed = 0;
$failed = 0;

foreach ($routes as $route) {
    $ch = curl_init("https://$domain/$route");
    curl_setopt_array($ch, [
        CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_FOLLOWLOCATION => true,
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $hasFooter = (strpos($body, "</html>") !== false) || (strpos($body, "</body>") !== false);
    $hasFatal  = (strpos($body, "Fatal error") !== false) 
              || (strpos($body, "An Error Was Encountered") !== false) 
              || (strpos($body, "A PHP Error was encountered") !== false)
              || (strpos($body, "TypeError") !== false);

    $ok = ($code === 200 && $hasFooter && !$hasFatal);
    if ($ok) {
        $passed++;
        echo sprintf("  [PASS] %-28s (HTTP %d, %7d bytes)\n", "/$route", $code, strlen($body));
    } else {
        $failed++;
        echo sprintf("  [FAIL] %-28s (HTTP %d, %7d bytes, footer %s, fatal %s)\n", 
            "/$route", $code, strlen($body), $hasFooter ? "Y" : "N", $hasFatal ? "Y" : "N"
        );
    }
}

@unlink($cookieFile);

echo "\n========================================================\n";
echo " Result: $passed/" . count($routes) . " PASSED, $failed FAILED\n";
echo "========================================================\n";

if ($failed > 0) {
    exit(1);
}
