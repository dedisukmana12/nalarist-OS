<?php
/**
 * Phase 1 Unified Identity (Satu Data) E2E verification suite.
 * Tests bidirectional sync across users <-> master_guru <-> sdm_pegawai_profil and users <-> master_siswa,
 * cross-table username uniqueness, id_user links, and clean deletion.
 *
 * Run: php tests/test_phase1_unified_identity_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$env = [];
foreach (file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
    [$k, $v] = explode('=', $line, 2);
    $env[trim($k)] = trim($v, " \t\"'");
}
$pdo = new PDO(
    'mysql:host=' . ($env['NOS_DB_HOST'] ?? 'localhost') . ';dbname=nos_t_demo;charset=utf8mb4',
    $env['NOS_DB_USER'] ?? 'nos_app',
    $env['NOS_DB_PASS'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$marker = 'u1_' . strtolower(bin2hex(random_bytes(4)));
$fails = 0;
$cookieFile = sys_get_temp_dir() . '/nos_p1_identity_' . getmypid() . '.txt';
$csrf = '';
$createdGuruId = 0;
$createdSiswaId = 0;
$createdUserIds = [];

function req(string $method, string $path, ?array $json = null, ?array $form = null): array {
    global $domainDemo, $cookieFile, $csrf;
    $ch = curl_init("https://{$domainDemo}{$path}");
    $headers = [];
    $opts = [
        CURLOPT_RESOLVE => ["{$domainDemo}:443:127.0.0.1"],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 30,
    ];
    if ($json !== null) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($json);
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Accept: application/json';
        if ($csrf !== '') $headers[] = 'X-CSRF-TOKEN: ' . $csrf;
    } elseif ($form !== null) {
        $opts[CURLOPT_POSTFIELDS] = http_build_query($form);
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $body = substr($resp, $hSize);
    $decoded = json_decode($body, true);
    if (isset($decoded['meta']['csrf_token'])) $csrf = $decoded['meta']['csrf_token'];
    return ['code' => $code, 'body' => $body, 'json' => $decoded];
}

function check(string $name, bool $ok, string $detail = ''): void {
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail ? " — {$detail}" : '') . "\n";
    if (!$ok) $fails++;
}

try {
    echo "=== Phase 1 Unified Identity (Satu Data) E2E ===\n";

    // Login as admin
    $auth = req('GET', '/auth');
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $m);
    req('POST', '/auth/cek_login', null, ['identity' => 'admin', 'password' => 'admin123', 'csrf_token' => $m[1] ?? '']);
    $boot = req('GET', '/api/v1/bootstrap');
    check('Admin login bootstrap -> 200', $boot['code'] === 200, "HTTP {$boot['code']}");
    if ($boot['code'] !== 200) exit(1);

    // 1. Create Guru + auto_create_account
    $guruUsername1 = $marker . '_guru1';
    $guruNip = '99' . substr(preg_replace('/\D/', '', md5($marker)), 0, 12);
    $res = req('POST', '/api/v1/master/guru/save', [
        'nama_guru' => 'Guru Uji ' . $marker,
        'nip' => $guruNip,
        'username' => $guruUsername1,
        'email' => $guruUsername1 . '@example.com',
        'no_hp' => '08123450001',
        'status_aktif' => 1,
        'auto_create_account' => true,
    ]);
    check('Create guru + auto_create_account -> 201', $res['code'] === 201 && !empty($res['json']['data']['account']['ok']), "HTTP {$res['code']} {$res['body']}");
    $createdGuruId = (int)($res['json']['data']['id_guru'] ?? 0);
    $guruUserId = (int)($res['json']['data']['account']['user_id'] ?? 0);
    if ($guruUserId > 0) $createdUserIds[] = $guruUserId;

    $guruRow = $pdo->query("SELECT id_guru, id_user, nama_guru, username, no_hp, status_aktif FROM master_guru WHERE id_guru = {$createdGuruId}")->fetch(PDO::FETCH_ASSOC);
    $sdmRow = $pdo->query("SELECT id, id_guru, id_user, nama_lengkap, nip, no_hp, status_aktif FROM sdm_pegawai_profil WHERE id_guru = {$createdGuruId}")->fetch(PDO::FETCH_ASSOC);
    $userRow = $pdo->query("SELECT id, username, first_name, phone, active FROM users WHERE id = {$guruUserId}")->fetch(PDO::FETCH_ASSOC);
    check('master_guru.id_user linked', (int)($guruRow['id_user'] ?? 0) === $guruUserId);
    check('sdm_pegawai_profil auto-created & id_user linked', $sdmRow && (int)$sdmRow['id_user'] === $guruUserId && $sdmRow['nama_lengkap'] === 'Guru Uji ' . $marker);
    check('users row matches guru', $userRow && $userRow['username'] === $guruUsername1 && $userRow['first_name'] === 'Guru Uji ' . $marker);

    // 2. Update Guru username & nama -> verify sync to users & sdm_pegawai_profil
    $guruUsername2 = $marker . '_guru2';
    $res = req('POST', '/api/v1/master/guru/save', [
        'id_guru' => $createdGuruId,
        'nama_guru' => 'Guru Rev ' . $marker,
        'nip' => $guruNip,
        'username' => $guruUsername2,
        'email' => $guruUsername1 . '@example.com',
        'no_hp' => '08123450002',
        'status_aktif' => 1,
    ]);
    check('Update guru username & nama -> 200', $res['code'] === 200, "HTTP {$res['code']}");
    $sdmRow = $pdo->query("SELECT id, nama_lengkap, no_hp FROM sdm_pegawai_profil WHERE id_guru = {$createdGuruId}")->fetch(PDO::FETCH_ASSOC);
    $userRow = $pdo->query("SELECT username, first_name, phone FROM users WHERE id = {$guruUserId}")->fetch(PDO::FETCH_ASSOC);
    check('Guru update synced to users (username + first_name + phone)', $userRow['username'] === $guruUsername2 && $userRow['first_name'] === 'Guru Rev ' . $marker && $userRow['phone'] === '08123450002');
    check('Guru update synced to sdm_pegawai_profil', $sdmRow['nama_lengkap'] === 'Guru Rev ' . $marker && $sdmRow['no_hp'] === '08123450002');

    // 3. Update via /sdm/pegawai/save -> verify sync back to master_guru & users
    $sdmId = (int)$sdmRow['id'];
    $res = req('POST', '/api/v1/sdm/pegawai/save', [
        'id' => $sdmId,
        'id_guru' => $createdGuruId,
        'jenis_ptk' => 'guru',
        'nama_lengkap' => 'Guru SDM ' . $marker,
        'nip' => $guruNip,
        'jabatan' => 'Wali Kelas',
        'unit_kerja' => 'Pendidik',
        'status_kepegawaian' => 'GTY',
        'sertifikasi' => 'sudah',
        'no_hp' => '08123450003',
        'email' => $guruUsername1 . '@example.com',
        'status_aktif' => 1,
    ]);
    check('Update via /sdm/pegawai/save -> 200', $res['code'] === 200, "HTTP {$res['code']} {$res['body']}");
    $guruRow = $pdo->query("SELECT nama_guru, no_hp FROM master_guru WHERE id_guru = {$createdGuruId}")->fetch(PDO::FETCH_ASSOC);
    $userRow = $pdo->query("SELECT first_name, phone FROM users WHERE id = {$guruUserId}")->fetch(PDO::FETCH_ASSOC);
    check('SDM update synced to master_guru', $guruRow['nama_guru'] === 'Guru SDM ' . $marker && $guruRow['no_hp'] === '08123450003');
    check('SDM update synced to users', $userRow['first_name'] === 'Guru SDM ' . $marker && $userRow['phone'] === '08123450003');

    // 4. Toggle active on user -> verify sync to master_guru & sdm_pegawai_profil
    $res = req('POST', '/api/v1/users/toggle-active', ['id' => $guruUserId, 'active' => 0]);
    check('Toggle user inactive -> 200', $res['code'] === 200);
    $gAct = $pdo->query("SELECT status_aktif FROM master_guru WHERE id_guru = {$createdGuruId}")->fetchColumn();
    $sAct = $pdo->query("SELECT status_aktif FROM sdm_pegawai_profil WHERE id = {$sdmId}")->fetchColumn();
    check('User toggle inactive synced to master_guru & SDM', (string)$gAct === '0' && (int)$sAct === 0);

    // 5. Cross-table username uniqueness: creating user with guru's username must fail 422
    $resDup = req('POST', '/api/v1/users/create', [
        'username' => $guruUsername2,
        'first_name' => 'Duplicate Test',
        'password' => 'Secret123!',
        'group_ids' => [2],
    ]);
    check('Cross-table duplicate username blocked on /users/create -> 422', $resDup['code'] === 422, "HTTP {$resDup['code']}");

    // 6. Create Siswa + auto_create_account
    $siswaUsername1 = $marker . '_siswa1';
    $siswaNis = '88' . substr(preg_replace('/\D/', '', md5($marker . 's')), 0, 8);
    $siswaNisn = str_pad(substr(preg_replace('/\D/', '', md5($marker . 'n')), 0, 10), 10, '1');
    $res = req('POST', '/api/v1/master/siswa/save', [
        'nisn' => $siswaNisn,
        'nis' => $siswaNis,
        'nama' => 'Siswa Uji ' . $marker,
        'username' => $siswaUsername1,
        'nik' => '3201010101010001',
        'warga_negara' => 'Indonesia',
        'hp' => '08123450011',
        'auto_create_account' => true,
    ]);
    check('Create siswa + auto_create_account -> 201', $res['code'] === 201 && !empty($res['json']['data']['account']['ok']), "HTTP {$res['code']} {$res['body']}");
    $createdSiswaId = (int)($res['json']['data']['id_siswa'] ?? 0);
    $siswaUserId = (int)($res['json']['data']['account']['user_id'] ?? 0);
    if ($siswaUserId > 0) $createdUserIds[] = $siswaUserId;

    $siswaRow = $pdo->query("SELECT id_siswa, id_user, username, nama FROM master_siswa WHERE id_siswa = {$createdSiswaId}")->fetch(PDO::FETCH_ASSOC);
    check('master_siswa.id_user linked', (int)($siswaRow['id_user'] ?? 0) === $siswaUserId);

    // 7. Update Siswa username -> verify users.username updates & id_user link stays intact
    $siswaUsername2 = $marker . '_siswa2';
    $res = req('POST', '/api/v1/master/siswa/save', [
        'id_siswa' => $createdSiswaId,
        'nisn' => $siswaNisn,
        'nis' => $siswaNis,
        'nama' => 'Siswa Rev ' . $marker,
        'username' => $siswaUsername2,
        'nik' => '3201010101010001',
        'warga_negara' => 'Indonesia',
        'hp' => '08123450012',
    ]);
    check('Update siswa username & nama -> 200', $res['code'] === 200, "HTTP {$res['code']}");
    $uSiswa = $pdo->query("SELECT username, first_name, phone FROM users WHERE id = {$siswaUserId}")->fetch(PDO::FETCH_ASSOC);
    check('Siswa update synced to users (username + first_name + phone)', $uSiswa['username'] === $siswaUsername2 && $uSiswa['first_name'] === 'Siswa Rev ' . $marker && $uSiswa['phone'] === '08123450012');

    // 8. Update via /users/update (including username) -> verify sync back to master_siswa
    $siswaGroupId = (int)$pdo->query("SELECT id FROM groups WHERE name = 'siswa'")->fetchColumn();
    $siswaUsername3 = $marker . '_siswa3';
    $res = req('POST', '/api/v1/users/update', [
        'id' => $siswaUserId,
        'username' => $siswaUsername3,
        'first_name' => 'Siswa UserUpd',
        'last_name' => '',
        'email' => $siswaUsername3 . '@nos.local',
        'phone' => '08123450013',
        'group_ids' => [$siswaGroupId],
    ]);
    check('Update via /users/update (with username) -> 200', $res['code'] === 200, "HTTP {$res['code']} {$res['body']}");
    $siswaRow = $pdo->query("SELECT id_user, username, nama, hp FROM master_siswa WHERE id_siswa = {$createdSiswaId}")->fetch(PDO::FETCH_ASSOC);
    check('User update synced back to master_siswa', (int)$siswaRow['id_user'] === $siswaUserId && $siswaRow['username'] === $siswaUsername3 && $siswaRow['nama'] === 'Siswa UserUpd' && $siswaRow['hp'] === '08123450013');

    // 9. Delete user -> verify id_user cleared across master_guru, sdm_pegawai_profil, master_siswa
    $resDelG = req('POST', '/api/v1/users/delete', ['id' => $guruUserId]);
    $resDelS = req('POST', '/api/v1/users/delete', ['id' => $siswaUserId]);
    check('Delete guru & siswa users -> 200', $resDelG['code'] === 200 && $resDelS['code'] === 200);
    $gUid = $pdo->query("SELECT id_user FROM master_guru WHERE id_guru = {$createdGuruId}")->fetchColumn();
    $sdmUid = $pdo->query("SELECT id_user FROM sdm_pegawai_profil WHERE id = {$sdmId}")->fetchColumn();
    $sUid = $pdo->query("SELECT id_user FROM master_siswa WHERE id_siswa = {$createdSiswaId}")->fetchColumn();
    check('Deleted users cleared id_user on master_guru, SDM, and master_siswa', $gUid === null && $sdmUid === null && $sUid === null);

    // 10. Delete guru via /master/guru/delete -> verify empty synced SDM row is also removed
    $resDelGuru = req('POST', '/api/v1/master/guru/delete', ['id_guru' => $createdGuruId]);
    check('Delete guru cleans up synced SDM profile -> 200', $resDelGuru['code'] === 200, "HTTP {$resDelGuru['code']} {$resDelGuru['body']}");
    $sdmLeft = (int)$pdo->query("SELECT COUNT(*) FROM sdm_pegawai_profil WHERE id_guru = {$createdGuruId}")->fetchColumn();
    check('No orphan sdm_pegawai_profil row left', $sdmLeft === 0);
    if ($resDelGuru['code'] === 200) $createdGuruId = 0;

    // 11. Unified GTK single-entry: create brand-new Guru directly from /sdm/pegawai/save + auto_create_account
    $gtkUsername = $marker . '_gtk1';
    $resGtk = req('POST', '/api/v1/sdm/pegawai/save', [
        'jenis_ptk' => 'guru',
        'id_guru' => 0,
        'nama_lengkap' => 'GTK Baru ' . $marker,
        'kode_guru' => 'G99',
        'username' => $gtkUsername,
        'nip' => '',
        'nuptk_pegid' => '',
        'jabatan' => 'Guru Informatika',
        'unit_kerja' => 'Pendidik',
        'status_kepegawaian' => 'GTY',
        'sertifikasi' => 'belum',
        'no_hp' => '08123450099',
        'email' => $gtkUsername . '@example.com',
        'status_aktif' => 1,
        'auto_create_account' => true,
    ]);
    check('Unified GTK create via /sdm/pegawai/save + auto_create_account -> 201', $resGtk['code'] === 201 && !empty($resGtk['json']['data']['id_guru']) && !empty($resGtk['json']['data']['account']['ok']), "HTTP {$resGtk['code']} {$resGtk['body']}");
    $createdGuruId = (int)($resGtk['json']['data']['id_guru'] ?? 0);
    $gtkUserId = (int)($resGtk['json']['data']['account']['user_id'] ?? 0);
    if ($gtkUserId > 0) $createdUserIds[] = $gtkUserId;
    $listPeg = req('GET', '/api/v1/sdm/pegawai');
    $foundGtk = null;
    foreach (($listPeg['json']['data']['items'] ?? []) as $item) {
        if ((int)($item['id_guru'] ?? 0) === $createdGuruId) { $foundGtk = $item; break; }
    }
    check('/sdm/pegawai returns enriched username, has_account, kode_guru, jabatan_labels', $foundGtk && $foundGtk['username'] === $gtkUsername && !empty($foundGtk['has_account']) && $foundGtk['kode_guru'] === 'G99' && is_array($foundGtk['jabatan_labels']));

    // 12. Phase 3 Live JOIN check: direct legacy update on master_guru immediately reflects in /sdm/pegawai without sync loop
    $legacyName = 'LegacyEdit ' . $marker;
    $pdo->prepare('UPDATE master_guru SET nama_guru = ? WHERE id_guru = ?')->execute([$legacyName, $createdGuruId]);
    $listPeg2 = req('GET', '/api/v1/sdm/pegawai');
    $foundGtk2 = null;
    foreach (($listPeg2['json']['data']['items'] ?? []) as $item) {
        if ((int)($item['id_guru'] ?? 0) === $createdGuruId) { $foundGtk2 = $item; break; }
    }
    check('Live JOIN reflects direct master_guru edit in /sdm/pegawai without sync', $foundGtk2 && $foundGtk2['nama_lengkap'] === $legacyName);

    echo "\nResult: " . ($fails === 0 ? "ALL PASSED" : "{$fails} FAILED") . "\n";
} finally {
    foreach ($createdUserIds as $uid) {
        $pdo->exec("DELETE FROM users_groups WHERE user_id = " . (int)$uid);
        $pdo->exec("DELETE FROM users WHERE id = " . (int)$uid);
    }
    if ($createdGuruId > 0) {
        $pdo->exec("DELETE FROM sdm_pegawai_profil WHERE id_guru = {$createdGuruId}");
        $pdo->exec("DELETE FROM master_guru WHERE id_guru = {$createdGuruId}");
    }
    if ($createdSiswaId > 0) {
        $pdo->exec("DELETE FROM buku_induk WHERE id_siswa = {$createdSiswaId}");
        $pdo->exec("DELETE FROM master_siswa WHERE id_siswa = {$createdSiswaId}");
    }
    @unlink($cookieFile);
}

exit($fails === 0 ? 0 : 1);
