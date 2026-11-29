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

// 4. Siswa Dashboard
runTest("4. GET /api/siswa/dashboard/4 (Mode 1 Harian)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/siswa/dashboard/4");
    if ($res['code'] !== 200) return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    if (empty($res['json']['data']['nama']) || !isset($res['json']['data']['presensi_hari_ini'])) {
        return ['ok' => false, 'error' => "Dashboard data incomplete"];
    }
    return ['ok' => true, 'detail' => "Class: " . $res['json']['data']['kelas']];
});

// 5. Siswa Ujian CBT
runTest("5. GET /api/siswa/ujian/4 (Mode 2 Kiosk Trigger)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/siswa/ujian/4");
    if ($res['code'] !== 200) return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    if (!isset($res['json']['count'])) return ['ok' => false, 'error' => "Invalid count format"];
    return ['ok' => true, 'detail' => "Found " . $res['json']['count'] . " exams"];
});

// 6. Log Kiosk Pelanggaran
runTest("6. POST /api/siswa/log_kiosk (Anti-Cheat Logger)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/siswa/log_kiosk", 'POST', [
        'id_siswa'  => 4,
        'id_jadwal' => 17,
        'event'     => 'kiosk_exit_attempt',
        'detail'    => 'Uji coba penekanan tombol home pada mode kiosk'
    ]);
    if ($res['code'] !== 200 || empty($res['json']['status'])) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => $res['json']['message']];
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

// 11. Orang Tua Anak List
runTest("11. GET /api/orangtua/anak/1 (Parent Children List)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/orangtua/anak/1");
    if ($res['code'] !== 200 || !isset($res['json']['data'])) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => "Children count: " . $res['json']['count']];
});

// 12. Orang Tua Kehadiran Anak
runTest("12. GET /api/orangtua/kehadiran/4 (Child Attendance Log)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/orangtua/kehadiran/4");
    if ($res['code'] !== 200 || !isset($res['json']['data'])) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => "Attendance logs verified"];
});

// 13. Orang Tua Nilai Anak
runTest("13. GET /api/orangtua/nilai/4 (Child CBT & Rapor)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/orangtua/nilai/4");
    if ($res['code'] !== 200 || !isset($res['json']['data'])) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => "Grades retrieved"];
});

// 14. Orang Tua Keuangan Anak
runTest("14. GET /api/orangtua/keuangan/4 (Child Tuition & Bills)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/orangtua/keuangan/4");
    if ($res['code'] !== 200 || !isset($res['json']['data'])) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => "Tuition verified"];
});

// 15. Orang Tua Izin
runTest("15. POST /api/orangtua/izin (Parent Sick/Permission Request)", function() use ($baseUrl) {
    $res = httpReq("$baseUrl/api/orangtua/izin", 'POST', [
        'id_siswa'    => 4,
        'jenis'       => 'izin',
        'keterangan'  => 'Keperluan keluarga penting',
        'tgl_mulai'   => date('Y-m-d'),
        'tgl_selesai' => date('Y-m-d')
    ]);
    if ($res['code'] !== 200 || empty($res['json']['status'])) {
        return ['ok' => false, 'error' => "HTTP {$res['code']}"];
    }
    return ['ok' => true, 'detail' => $res['json']['message']];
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
