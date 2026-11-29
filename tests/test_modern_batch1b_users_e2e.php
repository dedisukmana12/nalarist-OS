<?php
/**
 * Batch 1B account-management regression suite.
 * Run: php tests/test_modern_batch1b_users_e2e.php
 */
$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B1B-' . strtoupper(bin2hex(random_bytes(5))) . '-' . getmypid();
$fails = 0;
$cookies = []; $tokens = []; $userIds = []; $guruIds = []; $siswaIds = []; $alumniIds = []; $parentIds = [];

function reqHost(string $host, string $cookieFile, string $method, string $path, array $opts = []): array {
    $ch = curl_init("https://$host$path"); $headers = $opts['headers'] ?? [];
    $options = [CURLOPT_RESOLVE => ["$host:443:127.0.0.1"], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cookieFile, CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 30];
    if (isset($opts['json'])) { $options[CURLOPT_POSTFIELDS] = json_encode($opts['json']); $headers[] = 'Content-Type: application/json'; $headers[] = 'Accept: application/json'; }
    elseif (isset($opts['form'])) $options[CURLOPT_POSTFIELDS] = http_build_query($opts['form']);
    $options[CURLOPT_HTTPHEADER] = $headers; curl_setopt_array($ch, $options);
    $response = curl_exec($ch); $status = curl_getinfo($ch, CURLINFO_HTTP_CODE); $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE); curl_close($ch);
    $body = substr($response, $headerSize);
    return ['code' => $status, 'body' => $body, 'json' => json_decode($body, true)];
}
function check(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail ? " — $detail" : '') . "\n"; if (!$ok) $fails++; }
function loginRole(string $role, string $identity, string $password): void {
    global $domainDemo, $cookies, $tokens;
    $cookie = sys_get_temp_dir() . '/nos_b1b_' . $role . '_' . getmypid() . '.txt'; $cookies[$role] = $cookie;
    $auth = reqHost($domainDemo, $cookie, 'GET', '/auth'); preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $m);
    reqHost($domainDemo, $cookie, 'POST', '/auth/cek_login', ['form' => ['identity' => $identity, 'password' => $password, 'csrf_token' => $m[1] ?? '']]);
    $boot = reqHost($domainDemo, $cookie, 'GET', '/api/v1/bootstrap'); $tokens[$role] = $boot['json']['meta']['csrf_token'] ?? '';
    check("$role login bootstrap -> 200", $boot['code'] === 200, "HTTP {$boot['code']}");
}
function api(string $role, string $method, string $path, ?array $body = null): array {
    global $domainDemo, $cookies, $tokens; $opts = [];
    if ($body !== null) { $opts['json'] = $body; $opts['headers'] = ['X-CSRF-TOKEN: ' . ($tokens[$role] ?? '')]; }
    $response = reqHost($domainDemo, $cookies[$role], $method, '/api/v1' . $path, $opts);
    if (isset($response['json']['meta']['csrf_token'])) $tokens[$role] = $response['json']['meta']['csrf_token'];
    return $response;
}
function seedGuru(string $suffix): int {
    global $pdo, $marker;
    $pdo->prepare('INSERT INTO master_guru (id_user, nip, nama_guru, username, status_aktif) VALUES (NULL, ?, ?, ?, ?)')
        ->execute([substr($marker . $suffix, 0, 30), 'Guru ' . $marker . ' ' . $suffix, strtolower($marker . '_' . $suffix), 'aktif']);
    return (int)$pdo->lastInsertId();
}
function seedSiswa(string $suffix): int {
    global $pdo, $marker; $nisn = random_int(1000000000, 2147483647);
    $pdo->prepare('INSERT INTO master_siswa (nisn, nis, nama, username, password, kelas_awal, nik, warga_negara, uid, hp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$nisn, 'B1B' . substr($marker . $suffix, -10), 'Siswa ' . $marker . ' ' . $suffix, strtolower($marker . '_' . $suffix), 'x', 1, substr($marker . $suffix, 0, 30), 'Indonesia', strtolower($marker . '_' . $suffix), '6281234567890']);
    return (int)$pdo->lastInsertId();
}

$cleanup = static function () use (&$userIds, &$guruIds, &$siswaIds, &$alumniIds, &$parentIds, &$cookies, &$marker, $pdo): void {
    $pdo->exec("DELETE FROM alumni_otp WHERE no_hp IN ('6281377778888', '081377778888')");
    foreach ($alumniIds as $id) $pdo->prepare('DELETE FROM alumni_profil WHERE id = ?')->execute([$id]);
    foreach ($parentIds as $id) $pdo->prepare('DELETE FROM parent_siswa WHERE user_id = ?')->execute([$id]);
    foreach ($userIds as $id) {
        $pdo->prepare('DELETE FROM parent_siswa WHERE user_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM users_groups WHERE user_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM log WHERE id_user = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }
    foreach ($guruIds as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru = ?')->execute([$id]);
    foreach ($siswaIds as $id) $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa = ?')->execute([$id]);
    foreach ($cookies as $file) @unlink($file);
};
register_shutdown_function($cleanup);

echo "== Batch 1B Users Management Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b1b_anon_' . getmypid() . '.txt'; $tokens['anon'] = '';
$anon = api('anon', 'GET', '/users/overview'); check('Anonymous users overview -> 401', $anon['code'] === 401);
loginRole('admin', 'admin', 'admin123');
$adminId = (int)api('admin', 'GET', '/bootstrap')['json']['data']['user']['id'];

$studentIdentity = strtolower($marker . '_student'); $studentPassword = bin2hex(random_bytes(12));
$pdo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')
    ->execute(['127.0.0.1', $studentIdentity, password_hash($studentPassword, PASSWORD_DEFAULT), $studentIdentity . '@example.invalid', time(), 'Nonadmin', 'Test']);
$nonAdminId = (int)$pdo->lastInsertId(); $userIds[] = $nonAdminId;
$pdo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$nonAdminId, 3]);
loginRole('siswa', $studentIdentity, $studentPassword);
foreach (['/users/unlinked?type=guru', '/users/generate-accounts', '/users/parent/save', '/users/alumni/overview'] as $path) {
    $method = strpos($path, 'generate') !== false || strpos($path, 'parent/save') !== false ? 'POST' : 'GET';
    $res = api('siswa', $method, $path, $method === 'POST' ? ['type' => 'guru'] : null);
    check("Non-admin denied $path -> 403", $res['code'] === 403, "HTTP {$res['code']}");
}

// Multi-group account lifecycle and safe profile metadata.
$res = api('admin', 'POST', '/users/create', ['username' => strtolower($marker . '_multi'), 'first_name' => 'Multi Group', 'password' => 'SecretPass123!', 'group_ids' => [2, 5], 'phone' => '081200001111']);
$multiId = (int)($res['json']['data']['id'] ?? 0); $userIds[] = $multiId;
check('Create multi-group account -> 201', $res['code'] === 201 && $multiId > 0, "HTTP {$res['code']}");
$res = api('admin', 'GET', '/users/overview?role=guru&search=' . urlencode($marker . '_multi'));
$item = $res['json']['data']['items'][0] ?? [];
$roleNames = array_column($item['roles'] ?? [], 'name');
check('Role filter and multi-group listing work', $res['code'] === 200 && in_array('guru', $roleNames, true) && in_array('kesiswaan', $roleNames, true));
check('User projection has no credential columns', !array_intersect(['password', 'salt', 'remember_code', 'otp', 'activation_code'], array_keys($item)));
$res = api('admin', 'POST', '/users/update', ['id' => $multiId, 'first_name' => 'Multi Updated', 'group_ids' => [2, 6], 'email' => strtolower($marker . '_multi@example.invalid')]);
check('Update account and groups -> 200', $res['code'] === 200 && in_array('bk', array_column($res['json']['data']['roles'] ?? [], 'name'), true));
$res = api('admin', 'POST', '/users/update', ['id' => $adminId, 'first_name' => 'Admin', 'group_ids' => [2]]);
check('Self admin-role removal blocked -> 422', $res['code'] === 422, "HTTP {$res['code']}");

// Teacher account generation, single and bulk.
$guruIds[] = seedGuru('single');
$res = api('admin', 'GET', '/users/unlinked?type=guru&search=' . urlencode($marker . '_single'));
check('Unlinked teacher list contains seeded profile', $res['code'] === 200 && (int)($res['json']['meta']['total'] ?? 0) >= 1 && is_int($res['json']['data']['items'][0]['profile_id'] ?? null));
$res = api('admin', 'POST', '/users/generate-account', ['type' => 'guru', 'id' => $guruIds[0]]);
$guruAccount = $res['json']['data'] ?? []; $guruUserId = (int)($guruAccount['user_id'] ?? 0); $userIds[] = $guruUserId;
$tempPassword = (string)($guruAccount['temporary_password'] ?? '');
check('Generate single teacher account -> 201', $res['code'] === 201 && $guruUserId > 0 && strlen($tempPassword) >= 12, "HTTP {$res['code']}");
$stmt = $pdo->prepare('SELECT password FROM users WHERE id = ?'); $stmt->execute([$guruUserId]); $hash = $stmt->fetchColumn();
check('Generated teacher password works and hash is not returned', password_verify($tempPassword, $hash) && strpos($res['body'], $hash) === false);
$linked = $pdo->prepare('SELECT id_user FROM master_guru WHERE id_guru = ?'); $linked->execute([$guruIds[0]]);
check('Teacher profile linked through id_user', (int)$linked->fetchColumn() === $guruUserId);
$guruIds[] = seedGuru('bulk1'); $guruIds[] = seedGuru('bulk2');
$res = api('admin', 'POST', '/users/generate-accounts', ['type' => 'guru', 'ids' => [$guruIds[1], $guruIds[2]]]);
check('Bulk generate teacher accounts -> 200', $res['code'] === 200 && (int)($res['json']['data']['summary']['created'] ?? 0) === 2, "HTTP {$res['code']}");
foreach ($res['json']['data']['accounts'] ?? [] as $account) $userIds[] = (int)$account['user_id'];

// Student account generation and profile metadata.
$siswaIds[] = seedSiswa('siswa1');
$res = api('admin', 'GET', '/users/unlinked?type=siswa&search=' . urlencode($marker . '_siswa1'));
check('Unlinked student list contains seeded profile', $res['code'] === 200 && (int)($res['json']['meta']['total'] ?? 0) >= 1 && is_int($res['json']['data']['items'][0]['profile_id'] ?? null), "HTTP {$res['code']}, total=" . ($res['json']['meta']['total'] ?? 0));
$res = api('admin', 'POST', '/users/generate-accounts', ['type' => 'siswa', 'ids' => [$siswaIds[0]]]);
$studentAccount = $res['json']['data']['accounts'][0] ?? []; $studentUserId = (int)($studentAccount['user_id'] ?? 0); $userIds[] = $studentUserId;
check('Generate student account -> 200', $res['code'] === 200 && $studentUserId > 0, "HTTP {$res['code']}, created=" . ($res['json']['data']['summary']['created'] ?? 0));
$res = api('admin', 'GET', '/users/overview?role=siswa&search=' . urlencode($studentAccount['username'] ?? ''));
$studentItem = $res['json']['data']['items'][0] ?? [];
check('Student account profile metadata linked by username', ($studentItem['profiles']['siswa']['id_siswa'] ?? 0) === $siswaIds[0]);

// Parent account and child relationships.
$siswaIds[] = seedSiswa('child2');
$res = api('admin', 'POST', '/users/parent/save', ['nama' => 'Parent ' . $marker, 'phone' => '081299998888', 'children' => [['id_siswa' => $siswaIds[0], 'hubungan' => 'ayah', 'is_primary' => true]]]);
$parent = $res['json']['data'] ?? []; $parentId = (int)($parent['user']['id'] ?? 0); $userIds[] = $parentId; $parentIds[] = $parentId;
check('Create parent account with child -> 201', $res['code'] === 201 && $parentId > 0 && count($parent['children'] ?? []) === 1, "HTTP {$res['code']}");
$res = api('admin', 'POST', '/users/parent/link', ['user_id' => $parentId, 'id_siswa' => $siswaIds[1], 'hubungan' => 'wali', 'is_primary' => true]);
check('Link second child and set primary -> 200', $res['code'] === 200 && count($res['json']['data']['children'] ?? []) === 2);
$res = api('admin', 'POST', '/users/parent/unlink', ['user_id' => $parentId, 'id_siswa' => $siswaIds[0]]);
check('Unlink child -> 200', $res['code'] === 200 && count($res['json']['data']['children'] ?? []) === 1);
$res = api('admin', 'POST', '/users/parent/save', ['id' => $parentId, 'nama' => 'Parent Updated ' . $marker, 'phone' => '081299998888']);
check('Edit parent account -> 200', $res['code'] === 200 && strpos($res['json']['data']['user']['nama'] ?? '', 'Updated') !== false);
$res = api('admin', 'POST', '/users/reset-password', ['id' => $parentId, 'generate' => true]);
check('Generate reset password for parent -> 200', $res['code'] === 200 && strlen($res['json']['data']['temporary_password'] ?? '') >= 12);

// Alumni profile moderation, student link, OTP reset, and deletion.
$res = api('admin', 'POST', '/users/alumni/save', ['nama_lengkap' => 'Alumni ' . $marker, 'no_hp' => '081377778888', 'tahun_lulus' => '2020', 'status_kegiatan' => 'kerja', 'instansi_kampus' => 'PT Test']);
$alumniId = (int)($res['json']['data']['id'] ?? 0); $alumniIds[] = $alumniId;
check('Create alumni profile -> 201', $res['code'] === 201 && $alumniId > 0, "HTTP {$res['code']}");
$res = api('admin', 'POST', '/users/alumni/toggle-verification', ['id' => $alumniId]);
check('Toggle alumni verification -> 200', $res['code'] === 200 && ($res['json']['data']['is_verified'] ?? null) === 0);
$res = api('admin', 'POST', '/users/alumni/toggle-status', ['id' => $alumniId]);
check('Toggle alumni active status -> 200', $res['code'] === 200 && ($res['json']['data']['is_active'] ?? null) === 0);
$res = api('admin', 'POST', '/users/alumni/link-siswa', ['id' => $alumniId, 'id_siswa' => $siswaIds[0]]);
check('Link alumni to student -> 200', $res['code'] === 200 && ($res['json']['data']['id_siswa'] ?? 0) === $siswaIds[0]);
$res = api('admin', 'POST', '/users/alumni/save', ['id' => $alumniId, 'nama_lengkap' => 'Alumni ' . $marker, 'no_hp' => '081377778888', 'tahun_lulus' => '2020', 'status_kegiatan' => 'kerja']);
check('Partial alumni edit preserves student link', $res['code'] === 200 && ($res['json']['data']['id_siswa'] ?? 0) === $siswaIds[0]);
$res = api('admin', 'GET', '/users/student-options?search=' . urlencode($marker));
check('Student options endpoint supports parent/alumni linking', $res['code'] === 200 && is_int($res['json']['data'][0]['id_siswa'] ?? null));
$pdo->prepare('INSERT INTO alumni_otp (no_hp, otp_code, expired_at, is_used) VALUES (?, ?, ?, 0)')->execute(['6281377778888', '123456', date('Y-m-d H:i:s', time() + 300)]);
$res = api('admin', 'POST', '/users/alumni/reset-access', ['id' => $alumniId]);
$otpCount = (int)$pdo->query("SELECT COUNT(*) FROM alumni_otp WHERE no_hp = '6281377778888'")->fetchColumn();
check('Reset alumni OTP access -> 200', $res['code'] === 200 && $otpCount === 0);
$res = api('admin', 'GET', '/users/alumni/overview?search=' . urlencode($marker));
check('Alumni overview lists profile', $res['code'] === 200 && (int)($res['json']['meta']['total'] ?? 0) >= 1);
$res = api('admin', 'POST', '/users/alumni/delete', ['id' => $alumniId]);
check('Delete alumni profile -> 200', $res['code'] === 200);

// Generic delete cleans parent relation and prevents self-delete.
$res = api('admin', 'POST', '/users/delete', ['id' => $parentId]);
$left = (int)$pdo->query("SELECT COUNT(*) FROM parent_siswa WHERE user_id = $parentId")->fetchColumn();
check('Delete parent account removes child relations', $res['code'] === 200 && $left === 0);
$res = api('admin', 'POST', '/users/delete', ['id' => $adminId]);
check('Self-delete remains blocked -> 422', $res['code'] === 422);

$cleanup();
$remaining = 0;
foreach ($userIds as $id) $remaining += (int)$pdo->query("SELECT COUNT(*) FROM users WHERE id = $id")->fetchColumn();
check('Cleanup removes all Batch 1B users', $remaining === 0, "users=$remaining");
echo $fails === 0 ? "\n== BATCH 1B USERS REGRESSION PASSED ==\n" : "\n== BATCH 1B USERS REGRESSION FAILED: $fails ==\n";
exit($fails === 0 ? 0 : 1);
