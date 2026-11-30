<?php
/**
 * NOS Mobile REST API & Portal E2E Test Suite
 */

$baseUrl = getenv('NOS_TEST_BASE_URL') ?: 'https://localhost';
$host = getenv('NOS_TEST_HOST') ?: 'nos.mabojongjati.duckdns.org';
$studentUsername = getenv('NOS_TEST_STUDENT_IDENTITY') ?: 'MASBojongjati123';
$studentPassword = getenv('NOS_TEST_STUDENT_PASSWORD') ?: '0115063121';

function httpReq($url, $method = 'GET', $data = null, $headers = []) {
    global $host;
    $ch = curl_init($url);
    $defaultHeaders = [
        'Host: ' . $host,
        'Content-Type: application/json',
        'Accept: application/json'
    ];
    $mergedHeaders = array_merge($defaultHeaders, $headers);

    curl_setopt($ch, CURLOPT_HTTPHEADER, $mergedHeaders);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

    if ($data !== null) {
        $body = is_string($data) ? $data : json_encode($data);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return [
        'code' => $httpCode,
        'raw'  => $response,
        'json' => json_decode($response, true)
    ];
}

$tests = [];
$totalPassed = 0;

function runTest($name, $closure) {
    global $tests, $totalPassed;
    try {
        $res = $closure();
        if ($res['ok']) {
            echo " [PASS] $name\n";
            $totalPassed++;
            $tests[] = ['name' => $name, 'status' => 'PASS', 'detail' => $res['detail'] ?? ''];
        } else {
            echo " [FAIL] $name: " . ($res['error'] ?? 'Unknown error') . "\n";
            $tests[] = ['name' => $name, 'status' => 'FAIL', 'detail' => $res['error'] ?? ''];
        }
    } catch (Exception $e) {
        echo " [ERROR] $name: " . $e->getMessage() . "\n";
        $tests[] = ['name' => $name, 'status' => 'ERROR', 'detail' => $e->getMessage()];
    }
}

echo "========================================================\n";
echo "    NOS MOBILE REST API & PORTAL E2E TEST RUNNER\n";
echo "========================================================\n\n";

// 1. Branding
runTest("1. GET /api/branding (White-label & Logo)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/branding");
    if ($res['code'] !== 200) return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    if (empty($res['json']['status']) || empty($res['json']['data']['logo_url'])) {
        return ['ok' => false, 'error' => "Invalid payload structure"];
    }
    return ['ok' => true, 'detail' => "School: " . $res['json']['data']['nama_sekolah']];
});

// 2. Login Siswa
$token = '';
runTest("2. POST /api/login (Siswa Auth & Token)", function() use ($baseUrl, &$token, $studentUsername, $studentPassword) {
    $res = httpReq("$baseUrl/api/login", 'POST', [
        'username' => $studentUsername,
        'password' => $studentPassword
    ]);
    if ($res['code'] !== 200) return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    if (empty($res['json']['token']) || empty($res['json']['data']['siswa'])) {
        return ['ok' => false, 'error' => "Token/Siswa data missing"];
    }
    $token = $res['json']['token'];
    return ['ok' => true, 'detail' => "Student: " . $res['json']['data']['siswa']['nama']];
});

// 3. FCM Device Token Registration
runTest("3. POST /api/device/register (FCM Token Registration)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/device/register", 'POST', [
        'user_id'      => 273,
        'device_token' => 'test_fcm_token_device_dummy_' . time(),
        'device_type'  => 'android',
        'app_role'     => 'siswa'
    ]);
    if ($res['code'] !== 200 || empty($res['json']['status'])) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => $res['json']['message']];
});

// 4. Legacy Siswa Dashboard is retired in favor of the authenticated modern portal.
runTest("4. GET /api/siswa/dashboard/4 retired -> 410", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/siswa/dashboard/4");
    if ($res['code'] !== 410 || ($res['json']['code'] ?? '') !== 'LEGACY_ENDPOINT_DISABLED') return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    return ['ok' => true, 'detail' => 'Legacy student dashboard disabled'];
});

// 5. Legacy Siswa CBT trigger is retired; modern CBT resolves identity server-side.
runTest("5. GET /api/siswa/ujian/4 retired -> 410", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/siswa/ujian/4");
    if ($res['code'] !== 410 || ($res['json']['code'] ?? '') !== 'LEGACY_ENDPOINT_DISABLED') return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    return ['ok' => true, 'detail' => 'Legacy student exam trigger disabled'];
});

// 6. Legacy kiosk logger accepted client identities and is retired.
runTest("6. POST /api/siswa/log_kiosk retired -> 410", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/siswa/log_kiosk", 'POST', [
        'id_siswa'  => 4,
        'id_jadwal' => 17,
        'event'     => 'kiosk_exit_attempt',
        'detail'    => 'Uji coba penekanan tombol home pada mode kiosk'
    ]);
    if ($res['code'] !== 410 || ($res['json']['code'] ?? '') !== 'LEGACY_ENDPOINT_DISABLED') return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    return ['ok' => true, 'detail' => 'Legacy kiosk logger disabled'];
});

// 7. Guru Scan Gerbang
runTest("7. POST /api/guru/scan_gerbang (Barcode Piket)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/guru/scan_gerbang", 'POST', [
        'barcode'         => '131232030008260044', // NIS Alisya
        'jenis'           => 'masuk',
        'petugas_user_id' => 1
    ]);
    if ($res['code'] !== 200 && $res['code'] !== 422) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => "Response: " . ($res['json']['message'] ?? 'OK')];
});

// 8. Guru Radar KBM Live
runTest("8. GET /api/guru/radar_kbm/1 (Real-time Class Radar)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/guru/radar_kbm/1");
    if ($res['code'] !== 200 || !isset($res['json']['cards'])) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => "Active classes: " . count($res['json']['cards'])];
});

// 9. Guru Check-In KBM
runTest("9. POST /api/guru/checkin_kbm (Teacher Class Checkin)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/guru/checkin_kbm", 'POST', [
        'id_kelas' => 3,
        'id_guru'  => 1,
        'id_mapel' => 1,
        'jam_ke'   => 1,
        'materi'   => 'E2E Testing Check-in KBM Otomatis'
    ]);
    if ($res['code'] !== 200 || empty($res['json']['status'])) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => "Jurnal ID: " . $res['json']['jurnal_id']];
});

// 10. Guru Jadwal
runTest("10. GET /api/guru/jadwal/1 (Teaching Timetable)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/guru/jadwal/1");
    if ($res['code'] !== 200 || !isset($res['json']['data'])) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => "Total schedules: " . $res['json']['count']];
});

// 11. Legacy parent child list is retired; modern parent APIs resolve parent_siswa server-side.
runTest("11. GET /api/orangtua/anak/1 retired -> 410", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/orangtua/anak/1");
    if ($res['code'] !== 410 || ($res['json']['code'] ?? '') !== 'LEGACY_ENDPOINT_DISABLED') return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    return ['ok' => true, 'detail' => 'Legacy parent children endpoint disabled'];
});

// 12. Legacy parent attendance accepted a client child id and is retired.
runTest("12. GET /api/orangtua/kehadiran/4 retired -> 410", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/orangtua/kehadiran/4");
    if ($res['code'] !== 410 || ($res['json']['code'] ?? '') !== 'LEGACY_ENDPOINT_DISABLED') return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    return ['ok' => true, 'detail' => 'Legacy parent attendance endpoint disabled'];
});

// 13. Legacy parent grades accepted a client child id and is retired.
runTest("13. GET /api/orangtua/nilai/4 retired -> 410", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/orangtua/nilai/4");
    if ($res['code'] !== 410 || ($res['json']['code'] ?? '') !== 'LEGACY_ENDPOINT_DISABLED') return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    return ['ok' => true, 'detail' => 'Legacy parent grades endpoint disabled'];
});

// 14. Legacy parent finance accepted a client child id and is retired.
runTest("14. GET /api/orangtua/keuangan/4 retired -> 410", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/orangtua/keuangan/4");
    if ($res['code'] !== 410 || ($res['json']['code'] ?? '') !== 'LEGACY_ENDPOINT_DISABLED') return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    return ['ok' => true, 'detail' => 'Legacy parent finance endpoint disabled'];
});

// 15. Legacy parent leave accepted a client child id and is retired.
runTest("15. POST /api/orangtua/izin retired -> 410", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/orangtua/izin", 'POST', [
        'id_siswa'    => 4,
        'jenis'       => 'izin',
        'keterangan'  => 'Keperluan keluarga penting',
        'tgl_mulai'   => date('Y-m-d'),
        'tgl_selesai' => date('Y-m-d')
    ]);
    if ($res['code'] !== 410 || ($res['json']['code'] ?? '') !== 'LEGACY_ENDPOINT_DISABLED') return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    return ['ok' => true, 'detail' => 'Legacy parent leave endpoint disabled'];
});

// 16. Web Portal Core Sanity
runTest("16. GET / (Landing & Login Pages)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/");
    if ($res['code'] !== 200 && $res['code'] !== 302) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => "Portal root responded HTTP {$res['code']}"];
});

echo "\n========================================================\n";
echo "    SUMMARY: $totalPassed / " . count($tests) . " TESTS PASSED\n";
echo "========================================================\n";

if ($totalPassed === count($tests)) {
    exit(0);
} else {
    exit(1);
}
