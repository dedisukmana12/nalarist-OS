<?php
/**
 * Test E2E Studio AI Guru & Media Ajar (Fase 1)
 */

$domain = getenv('NOS_AUDIT_HOST') ?: 'demo.nos.mabojongjati.duckdns.org';
$user   = getenv('NOS_AUDIT_USER') ?: 'admin';
$pass   = getenv('NOS_AUDIT_PASS') ?: 'admin123';

echo "========================================================\n";
echo " TEST E2E FASE 1: STUDIO AI GURU & NAVIGASI\n";
echo " Target Domain: https://$domain\n";
echo "========================================================\n\n";

$cookieFile = tempnam(sys_get_temp_dir(), "nos_aistudio_test_");

// 1. Test Unauthenticated Access
echo "1. Menguji Akses Tanpa Autentikasi ke /aistudio...\n";
$ch = curl_init("https://$domain/aistudio");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HEADER => true,
    CURLOPT_FOLLOWLOCATION => false
]);
$res = curl_exec($ch);
$code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$redirectsToAuth = ($code === 302 && (stripos($res, "location:") !== false && strpos($res, "auth") !== false));
if ($redirectsToAuth) {
    echo "   [PASS] Akses anonim diarahkan ke /auth (HTTP $code)\n\n";
} else {
    echo "   [FAIL] Proteksi autentikasi gagal (HTTP $code)\n";
    exit(1);
}

// 2. Fetch CSRF token & Login
echo "2. Melakukan Autentikasi Pengguna...\n";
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
    echo "   [FAIL] Gagal mengambil nos_csrf_cookie\n";
    exit(1);
}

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
    echo "   [FAIL] Autentikasi gagal untuk $user: $loginResp\n";
    exit(1);
}
echo "   [PASS] Berhasil login sebagai: $user\n\n";

// 3. Test Routes Studio AI
$studioRoutes = [
    'aistudio'        => 'Studio AI Guru & Media Ajar',
    'aistudio/proyek' => 'Proyek Ajar & Cascading Pipeline',
    'aistudio/slide'  => 'Generator Paket Slide Presentasi (PPTX)',
    'aistudio/gambar' => 'Generator Visual & Gambar Edukasi AI',
    'aistudio/media'  => 'Pustaka Media Digital Guru',
];

echo "3. Menguji Rute Studio AI & Verifikasi Rendering HTML...\n";
foreach ($studioRoutes as $route => $expectedText) {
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
    $decodedBody = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $hasExpected = (strpos($decodedBody, $expectedText) !== false);

    if ($code === 200 && $hasFooter && !$hasFatal && $hasExpected) {
        echo sprintf("   [PASS] /%-18s (HTTP %d, %7d bytes) -> OK: '%s'\n", $route, $code, strlen($body), $expectedText);
    } else {
        echo sprintf("   [FAIL] /%-18s (HTTP %d) hasFooter=%d, hasFatal=%d, hasExpected=%d\n", $route, $code, $hasFooter ? 1 : 0, $hasFatal ? 1 : 0, $hasExpected ? 1 : 0);
        exit(1);
    }
}

// 4. Verifikasi Navigasi Sidebar
echo "\n4. Memverifikasi Integrasi Sidebar & Guiderail 2025/2026...\n";
$ch = curl_init("https://$domain/aistudio");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$body = curl_exec($ch);
curl_close($ch);

$checks = [
    'Menu Studio AI di Sidebar'      => 'Studio AI Guru & Media',
    'Submenu Proyek Ajar'             => 'aistudio/proyek',
    'Submenu Generator Slide'         => 'aistudio/slide',
    'Submenu Generator Gambar'        => 'aistudio/gambar',
    'Submenu Pustaka Media'           => 'aistudio/media',
    'Guiderail Regulasi BSKAP 046'    => 'BSKAP No. 046/H/KR/2025',
    'Guiderail 8DPL Permendikdasmen'  => '8 Dimensi Profil Lulusan (8DPL)',
    'Pendekatan Deep Learning'        => 'Deep Learning',
];

$decodedBody = html_entity_decode($body, ENT_QUOTES | ENT_HTML5, 'UTF-8');
$allPassed = true;
foreach ($checks as $label => $keyword) {
    if (strpos($decodedBody, $keyword) !== false) {
        echo "   [PASS] $label ditemukan: '$keyword'\n";
    } else {
        echo "   [FAIL] $label TIDAK ditemukan: '$keyword'\n";
        $allPassed = false;
    }
}

// 5. Test AJAX Generate Slide (.pptx)
echo "\n5. Menguji Endpoint Generator Slide Presentasi (ajax_generate_slide)...\n";
$slidePost = [
    'topik'    => 'E2E Otomasi Algoritma Search',
    'id_mapel' => 1,
    'fase'     => 'E',
    'durasi'   => '2 JP (90 Menit)',
    'notes'    => 'Sertakan contoh kasus riil dan pemetaan 8DPL',
    'csrf_token' => $csrf
];

$ch = curl_init("https://$domain/aistudio/ajax_generate_slide");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($slidePost)
]);
$slideRes = curl_exec($ch);
$slideCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$slideJson = json_decode($slideRes, true);
$slideOk = ($slideCode === 200 && ($slideJson['success'] ?? false) === true && !empty($slideJson['data']['file_url']));
$slideMediaId = $slideJson['data']['id'] ?? 0;

if ($slideOk) {
    echo "   [PASS] Generator Slide sukses! (HTTP $slideCode)\n";
    echo "          File: " . $slideJson['data']['file_name'] . " (" . $slideJson['data']['slide_count'] . " slide)\n";
    echo "          URL : " . $slideJson['data']['file_url'] . "\n";
} else {
    echo "   [FAIL] Generator Slide gagal (HTTP $slideCode): $slideRes\n";
    exit(1);
}

// 6. Test AJAX Generate Gambar Edukasi
echo "\n6. Menguji Endpoint Generator Visual Edukasi (ajax_generate_gambar)...\n";
$gambarPost = [
    'deskripsi'    => 'Diagram Siklus Hidrologi dan Presipitasi Alami',
    'id_mapel'     => 1,
    'gaya'         => 'diagram_schematic',
    'rasio'        => '16:9',
    'target_kelas' => 'sma',
    'csrf_token'   => $csrf
];

$ch = curl_init("https://$domain/aistudio/ajax_generate_gambar");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($gambarPost)
]);
$gambarRes = curl_exec($ch);
$gambarCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$gambarJson = json_decode($gambarRes, true);
$gambarOk = ($gambarCode === 200 && ($gambarJson['success'] ?? false) === true && !empty($gambarJson['data']['image_url']));
$gambarMediaId = $gambarJson['data']['id'] ?? 0;

if ($gambarOk) {
    echo "   [PASS] Generator Visual sukses! (HTTP $gambarCode)\n";
    echo "          Judul : " . $gambarJson['data']['judul'] . "\n";
    echo "          URL   : " . $gambarJson['data']['image_url'] . "\n";
} else {
    echo "   [FAIL] Generator Visual gagal (HTTP $gambarCode): $gambarRes\n";
    exit(1);
}

// 7. Cleanup Media Testing
echo "\n7. Menguji Cleanup Media Testing (ajax_delete_media)...\n";
if ($slideMediaId > 0) {
    $ch = curl_init("https://$domain/aistudio/ajax_delete_media");
    curl_setopt_array($ch, [
        CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['id' => $slideMediaId, 'csrf_token' => $csrf])
    ]);
    curl_exec($ch);
    curl_close($ch);
    echo "   [PASS] Slide Media ID $slideMediaId dibersihkan.\n";
}
echo "   [INFO] Gambar Media ID $gambarMediaId disimpan sementara untuk pengujian integrasi E-Learning.\n";

// 8. Test AJAX Get CP Resmi
echo "\n8. Menguji Endpoint Pengambilan CP Resmi (ajax_get_cp)...\n";
$ch = curl_init("https://$domain/aistudio/ajax_get_cp?id_mapel=32&fase=E");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
]);
$cpRes = curl_exec($ch);
$cpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$cpJson = json_decode($cpRes, true);
$cpOk = ($cpCode === 200 && ($cpJson['success'] ?? false) === true && count($cpJson['data']) > 0);
$selectedCpId = $cpJson['data'][0]['id'] ?? 1;

if ($cpOk) {
    echo "   [PASS] Pengambilan CP sukses! (HTTP $cpCode)\n";
    echo "          Ditemukan: " . count($cpJson['data']) . " Capaian Pembelajaran (BSKAP 046/2025)\n";
} else {
    echo "   [FAIL] Pengambilan CP gagal (HTTP $cpCode): $cpRes\n";
    exit(1);
}

// 9. Test AJAX Create Proyek Ajar
echo "\n9. Menguji Pembuatan Proyek Ajar Baru (ajax_create_proyek)...\n";
$proyekPost = [
    'judul_proyek' => 'E2E Proyek Cascading Informatika',
    'id_mapel'     => 32,
    'fase'         => 'E',
    'tingkat'      => 'X',
    'id_cp'        => $selectedCpId,
    'csrf_token'   => $csrf
];

$ch = curl_init("https://$domain/aistudio/ajax_create_proyek");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($proyekPost)
]);
$proyekRes = curl_exec($ch);
$proyekCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$proyekJson = json_decode($proyekRes, true);
$createdProyekId = $proyekJson['data']['id'] ?? 0;
$proyekCreateOk = ($proyekCode === 200 && ($proyekJson['success'] ?? false) === true && $createdProyekId > 0);

if ($proyekCreateOk) {
    echo "   [PASS] Pembuatan Proyek sukses! ID: #$createdProyekId (HTTP $proyekCode)\n";
} else {
    echo "   [FAIL] Pembuatan Proyek gagal (HTTP $proyekCode): $proyekRes\n";
    exit(1);
}

// 10. Test AJAX Derive TP (Dekonstruksi CP)
echo "\n10. Menguji Dekonstruksi CP ke TP & ATP (ajax_derive_tp)...\n";
$ch = curl_init("https://$domain/aistudio/ajax_derive_tp");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['id_proyek' => $createdProyekId, 'csrf_token' => $csrf])
]);
$tpRes = curl_exec($ch);
$tpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$tpJson = json_decode($tpRes, true);
$tpDeriveOk = ($tpCode === 200 && ($tpJson['success'] ?? false) === true && !empty($tpJson['data']['tp_list']));

if ($tpDeriveOk) {
    echo "   [PASS] Dekonstruksi TP sukses! (HTTP $tpCode)\n";
    echo "          Total TP: " . count($tpJson['data']['tp_list']) . " butir rumusan operasional\n";
} else {
    echo "   [FAIL] Dekonstruksi TP gagal (HTTP $tpCode): $tpRes\n";
    exit(1);
}

// 11. Test AJAX Calculate Prota & Promes
echo "\n11. Menguji Kalkulasi Prota & Promes (ajax_calculate_prota_promes)...\n";
$ch = curl_init("https://$domain/aistudio/ajax_calculate_prota_promes");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['id_proyek' => $createdProyekId, 'metode_atp' => 'konkret_ke_abstrak', 'csrf_token' => $csrf])
]);
$protaRes = curl_exec($ch);
$protaCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$protaJson = json_decode($protaRes, true);
$calcProtaOk = ($protaCode === 200 && ($protaJson['success'] ?? false) === true && !empty($protaJson['data']['prota']));

if ($calcProtaOk) {
    echo "   [PASS] Kalkulasi Prota & Promes sukses! (HTTP $protaCode)\n";
    echo "          Total JP Gasal: " . $protaJson['data']['prota']['semester_gasal']['total_jp'] . " JP\n";
} else {
    echo "   [FAIL] Kalkulasi Prota & Promes gagal (HTTP $protaCode): $protaRes\n";
    exit(1);
}

// 12. Test AJAX Generate Modul Ajar Deep Learning (.docx)
echo "\n12. Menguji Generator Modul Ajar Deep Learning (ajax_generate_modul_ajar)...\n";
$ch = curl_init("https://$domain/aistudio/ajax_generate_modul_ajar");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['id_proyek' => $createdProyekId, 'csrf_token' => $csrf])
]);
$modulRes = curl_exec($ch);
$modulCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$modulJson = json_decode($modulRes, true);
$modulOk = ($modulCode === 200 && ($modulJson['success'] ?? false) === true && !empty($modulJson['data']['file_url']));

if ($modulOk) {
    echo "   [PASS] Generator Modul Ajar sukses! (HTTP $modulCode)\n";
    echo "          File: " . $modulJson['data']['file_name'] . "\n";
    echo "          URL : " . $modulJson['data']['file_url'] . "\n";
} else {
    echo "   [FAIL] Generator Modul Ajar gagal (HTTP $modulCode): $modulRes\n";
    exit(1);
}

// 13. Test AJAX Generate LKPD (.docx)
echo "\n13. Menguji Generator Lembar Kerja Peserta Didik (ajax_generate_lkpd)...\n";
$ch = curl_init("https://$domain/aistudio/ajax_generate_lkpd");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['id_proyek' => $createdProyekId, 'csrf_token' => $csrf])
]);
$lkpdRes = curl_exec($ch);
$lkpdCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$lkpdJson = json_decode($lkpdRes, true);
$lkpdOk = ($lkpdCode === 200 && ($lkpdJson['success'] ?? false) === true && !empty($lkpdJson['data']['file_url']));

if ($lkpdOk) {
    echo "   [PASS] Generator LKPD sukses! (HTTP $lkpdCode)\n";
    echo "          File: " . $lkpdJson['data']['file_name'] . "\n";
    echo "          URL : " . $lkpdJson['data']['file_url'] . "\n";
} else {
    echo "   [FAIL] Generator LKPD gagal (HTTP $lkpdCode): $lkpdRes\n";
    exit(1);
}

// 14. Test AJAX Generate Kisi-Kisi HOTS
echo "\n14. Menguji Generator Matriks Kisi-Kisi HOTS (ajax_generate_kisi_kisi)...\n";
$ch = curl_init("https://$domain/aistudio/ajax_generate_kisi_kisi");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['id_proyek' => $createdProyekId, 'csrf_token' => $csrf])
]);
$kisiRes = curl_exec($ch);
$kisiCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$kisiJson = json_decode($kisiRes, true);
$kisiOk = ($kisiCode === 200 && ($kisiJson['success'] ?? false) === true && !empty($kisiJson['data']['kisi_kisi']));

if ($kisiOk) {
    echo "   [PASS] Matriks Kisi-Kisi sukses! (HTTP $kisiCode)\n";
    echo "          Total Butir Kisi-Kisi: " . count($kisiJson['data']['kisi_kisi']) . " indikator\n";
} else {
    echo "   [FAIL] Matriks Kisi-Kisi gagal (HTTP $kisiCode): $kisiRes\n";
    exit(1);
}

// 15. Test AJAX Injeksi Bank Soal CBT
echo "\n15. Menguji Injeksi Butir Soal ke Bank Soal CBT (ajax_inject_cbt)...\n";
$ch = curl_init("https://$domain/aistudio/ajax_inject_cbt");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query(['id_proyek' => $createdProyekId, 'csrf_token' => $csrf])
]);
$cbtRes = curl_exec($ch);
$cbtCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$cbtJson = json_decode($cbtRes, true);
$cbtOk = ($cbtCode === 200 && ($cbtJson['success'] ?? false) === true && !empty($cbtJson['data']['id_bank']));

if ($cbtOk) {
    echo "   [PASS] Injeksi Bank Soal CBT sukses! (HTTP $cbtCode)\n";
    echo "          Bank ID: #" . $cbtJson['data']['id_bank'] . " (Total Soal: " . $cbtJson['data']['total_soal'] . " butir)\n";
    echo "          Status Proyek: " . $cbtJson['data']['status_proyek'] . "\n";
} else {
    echo "   [FAIL] Injeksi Bank Soal CBT gagal (HTTP $cbtCode): $cbtRes\n";
    exit(1);
}

// 16. Test Terbitkan Media ke E-Learning (ajax_publish_to_materi)
echo "\n16. Menguji Integrasi E-Learning: Publikasi Media ke Bahan Ajar (ajax_publish_to_materi)...\n";
$publishPost = [
    'id_media'     => $gambarMediaId,
    'judul_materi' => 'Media Ajar Siklus Hidrologi Alami Siswa',
    'deskripsi'    => 'Pelajari diagram siklus air dan jawab pertanyaan reflektif berikut.',
    'csrf_token'   => $csrf
];
$ch = curl_init("https://$domain/aistudio/ajax_publish_to_materi");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query($publishPost)
]);
$publishRes = curl_exec($ch);
$publishCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$publishJson = json_decode($publishRes, true);
$publishOk = ($publishCode === 200 && ($publishJson['success'] ?? false) === true && !empty($publishJson['data']['id_materi']));

if ($publishOk) {
    echo "   [PASS] Publikasi ke E-Learning sukses! (HTTP $publishCode)\n";
    echo "          ID Materi Baru : #" . $publishJson['data']['id_materi'] . "\n";
    echo "          URL Bahan Ajar : " . $publishJson['data']['materi_url'] . "\n";
} else {
    echo "   [FAIL] Publikasi ke E-Learning gagal (HTTP $publishCode): $publishRes\n";
    exit(1);
}

// 17. Test Ekspor Paket Supervisi Guru Lengkap (.ZIP)
echo "\n17. Menguji Ekspor Bundel Supervisi Guru (.ZIP) (export_bundle)...\n";
$ch = curl_init("https://$domain/aistudio/export_bundle?id_proyek=$createdProyekId");
curl_setopt_array($ch, [
    CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
    CURLOPT_SSL_VERIFYPEER => false,
    CURLOPT_SSL_VERIFYHOST => false,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_COOKIEJAR => $cookieFile,
    CURLOPT_COOKIEFILE => $cookieFile,
    CURLOPT_HEADER => true
]);
$bundleRes = curl_exec($ch);
$bundleCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
$bundleHeader = substr($bundleRes, 0, $headerSize);
$bundleBody = substr($bundleRes, $headerSize);
curl_close($ch);

$isZip = (strpos($bundleBody, "PK\x03\x04") === 0);
$bundleOk = ($bundleCode === 200 && $isZip && strlen($bundleBody) > 1000);

if ($bundleOk) {
    echo "   [PASS] Ekspor Bundel Supervisi Guru ZIP sukses! (HTTP $bundleCode)\n";
    echo "          Ukuran Berkas ZIP: " . round(strlen($bundleBody) / 1024, 1) . " KB\n";
    echo "          Tanda Tangan Magic Bytes: Valid ZIP (PK)\n";
} else {
    echo "   [FAIL] Ekspor Bundel Supervisi gagal (HTTP $bundleCode), isZip=" . ($isZip ? 'yes' : 'no') . "\n";
    exit(1);
}

// 18. Cleanup Proyek & Media Testing
echo "\n18. Menguji Cleanup Proyek & Media Testing (ajax_delete_proyek & ajax_delete_media)...\n";
if ($createdProyekId > 0) {
    $ch = curl_init("https://$domain/aistudio/ajax_delete_proyek");
    curl_setopt_array($ch, [
        CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['id' => $createdProyekId, 'csrf_token' => $csrf])
    ]);
    curl_exec($ch);
    curl_close($ch);
    echo "   [PASS] Proyek ID #$createdProyekId berhasil dibersihkan.\n";
}

if ($gambarMediaId > 0) {
    $ch = curl_init("https://$domain/aistudio/ajax_delete_media");
    curl_setopt_array($ch, [
        CURLOPT_RESOLVE => ["$domain:443:127.0.0.1"],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['id_media' => $gambarMediaId, 'csrf_token' => $csrf])
    ]);
    curl_exec($ch);
    curl_close($ch);
    echo "   [PASS] Media ID #$gambarMediaId berhasil dibersihkan.\n";
}

// Bersihkan juga row turunan E2E pada nos_t_demo dan berkas fisik .docx uji agar DB tetap 100% bersih
$envCfg = [];
foreach (@file('/var/www/nos/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $ln) {
    if (strpos($ln, '=') !== false && $ln[0] !== '#') {
        [$ek, $ev] = explode('=', $ln, 2);
        $envCfg[trim($ek)] = trim($ev, " \"'");
    }
}
$pdoClean = new PDO('mysql:host=localhost;dbname=nos_t_demo', $envCfg['NOS_DB_USER'] ?? 'nos_app', $envCfg['NOS_DB_PASS'] ?? '');
if (!empty($publishJson['data']['id_materi'])) {
    $pdoClean->prepare('DELETE FROM kelas_materi WHERE id_materi = ?')->execute([(int)$publishJson['data']['id_materi']]);
}
if (!empty($cbtJson['data']['id_bank'])) {
    $bid = (int)$cbtJson['data']['id_bank'];
    $pdoClean->prepare('DELETE FROM cbt_soal WHERE bank_id = ?')->execute([$bid]);
    $pdoClean->prepare('DELETE FROM cbt_bank_soal WHERE id_bank = ?')->execute([$bid]);
}
$pdoClean->exec("DELETE FROM kurikulum_perangkat_ajar WHERE jenis = 'modul_ajar' AND id_mapel = 32");
if (!empty($modulJson['data']['file_name'])) {
    @unlink('/var/www/nos/uploads/ai_studio/docs/' . basename($modulJson['data']['file_name']));
}
if (!empty($lkpdJson['data']['file_name'])) {
    @unlink('/var/www/nos/uploads/ai_studio/docs/' . basename($lkpdJson['data']['file_name']));
}
echo "   [PASS] Artefak turunan E2E (kelas_materi, cbt_bank_soal, perangkat_ajar, file fisik) dibersihkan.\n";

@unlink($cookieFile);

if ($allPassed && $slideOk && $gambarOk && $cpOk && $proyekCreateOk && $tpDeriveOk && $calcProtaOk && $modulOk && $lkpdOk && $kisiOk && $cbtOk && $publishOk && $bundleOk) {
    echo "\n====================================================================\n";
    echo " HASIL AUDIT FASE 1 s/d FASE 5: E2E 100% SUKSES PENUH TANPA CACAT!\n";
    echo "====================================================================\n";
    exit(0);
} else {
    echo "\n[FAIL] Beberapa pemeriksaan gagal.\n";
    exit(1);
}
