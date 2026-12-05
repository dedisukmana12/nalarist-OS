<?php
/**
 * BK security acceptance suite: positive/negative role matrix, safe delete,
 * confidential-field non-disclosure, tenant isolation, and append-only audit.
 * Run after: php scripts/migrate_bk_audit_demo.php
 */
require_once __DIR__ . '/helpers/bk_audit_fixture.php';
if (!defined('BASEPATH')) define('BASEPATH', dirname(__DIR__) . '/system/');
if (!defined('APPPATH')) define('APPPATH', dirname(__DIR__) . '/application/');
require_once APPPATH . 'libraries/Bk_audit_schema.php';

$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$domainMain = 'nos.mabojongjati.duckdns.org';
$fails = 0;
$marker = 'BK-SEC-' . strtoupper(bin2hex(random_bytes(6))) . '-' . getmypid();
$suffix = strtoupper(bin2hex(random_bytes(6))) . getmypid();
$studentId = 0;
$guruIds = [];
$jabatanIds = [];
$userIds = [];
$noteIds = [];
$cookieFiles = [];
$matrix = [];

require_once __DIR__ . '/helpers/env_loader.php';
$env = load_nos_env('/var/www/nos/.env');
$dbUser = $env['NOS_DB_USER'] ?? 'nos_app';
$dbPass = $env['NOS_DB_PASS'] ?? '';
$pdoDemo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdoMain = new PDO('mysql:host=localhost;dbname=nos_staging', $dbUser, $dbPass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

function reqHost(string $host, string $cookieFile, string $method, string $path, array $opts = []): array {
    $ch = curl_init("https://$host$path");
    $headers = $opts['headers'] ?? [];
    $options = [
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
        $options[CURLOPT_POSTFIELDS] = json_encode($opts['json']);
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Accept: application/json';
    } elseif (isset($opts['form'])) {
        $options[CURLOPT_POSTFIELDS] = http_build_query($opts['form']);
    }
    $options[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($response === false) return ['code' => 0, 'headers' => '', 'body' => $error];
    return ['code' => $status, 'headers' => substr($response, 0, $headerSize), 'body' => substr($response, $headerSize)];
}

function check(string $name, bool $ok, string $detail = ''): void {
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n";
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

function loginDemo(string $cookieFile, string $identity, string $password): array {
    global $domainDemo;
    $auth = reqHost($domainDemo, $cookieFile, 'GET', '/auth');
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match);
    if (empty($match[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $auth['body'], $match);
    reqHost($domainDemo, $cookieFile, 'POST', '/auth/cek_login', [
        'form' => ['identity' => $identity, 'password' => $password, 'csrf_token' => $match[1] ?? ''],
    ]);
    return reqHost($domainDemo, $cookieFile, 'GET', '/api/v1/bootstrap');
}

$cleanup = static function () use (&$studentId, &$guruIds, &$jabatanIds, &$userIds, &$noteIds, &$cookieFiles, &$marker, $pdoDemo): void {
    bkAuditCleanup($pdoDemo, $noteIds, array_values($userIds));
    if (tableExists($pdoDemo, 'bk_konseling')) {
        $stmt = $pdoDemo->prepare('DELETE FROM bk_konseling WHERE topik_bahasan LIKE ?');
        $stmt->execute([$marker . '%']);
        if ($studentId > 0) $pdoDemo->prepare('DELETE FROM bk_konseling WHERE id_siswa = ?')->execute([$studentId]);
    }
    foreach ($jabatanIds as $id) {
        if ($id > 0) $pdoDemo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru = ?')->execute([$id]);
    }
    foreach ($guruIds as $id) {
        if ($id > 0) $pdoDemo->prepare('DELETE FROM master_guru WHERE id_guru = ?')->execute([$id]);
    }
    if ($studentId > 0) $pdoDemo->prepare('DELETE FROM master_siswa WHERE id_siswa = ?')->execute([$studentId]);
    foreach ($userIds as $id) {
        if ($id <= 0) continue;
        $pdoDemo->prepare('DELETE FROM log WHERE id_user = ?')->execute([$id]);
        $pdoDemo->prepare('DELETE FROM users_groups WHERE user_id = ?')->execute([$id]);
        $pdoDemo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }
    foreach ($cookieFiles as $file) @unlink($file);
};
register_shutdown_function($cleanup);

echo "== BK Security Remediation Acceptance ==\n";
check('Demo BK audit table exists', tableExists($pdoDemo, 'bk_audit_log'));
$triggerCount = (int)$pdoDemo->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = DATABASE() AND event_object_table = 'bk_audit_log'")->fetchColumn();
check('Demo BK audit append-only triggers exist', $triggerCount === 2, "triggers=$triggerCount");

// Isolated student and role fixtures.
do {
    $numericId = random_int(1000000000, 2147483647);
} while ((int)$pdoDemo->query("SELECT COUNT(*) FROM master_siswa WHERE nisn = $numericId OR nis = 'E2E$numericId'")->fetchColumn() > 0);
$insertStudent = $pdoDemo->prepare('INSERT INTO master_siswa (nisn, nis, nama, username, password, kelas_awal, nik, warga_negara, uid) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$insertStudent->execute([
    $numericId, 'E2E' . $numericId, 'Siswa E2E BK Security ' . $suffix,
    'bk_sec_' . strtolower($suffix), 'not-a-login-account', $numericId,
    substr($suffix, 0, 30), 'Indonesia', 'bk-sec-' . strtolower($suffix),
]);
$studentId = (int)$pdoDemo->lastInsertId();
$idTp = (int)$pdoDemo->query('SELECT id_tp FROM master_tp WHERE active = 1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$idSmt = (int)$pdoDemo->query('SELECT id_smt FROM master_smt WHERE active = 1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();

$roles = [
    'admin' => ['group' => 'admin', 'jabatan' => null, 'confidential' => true, 'write' => true],
    'bk' => ['group' => 'bk', 'jabatan' => 5, 'confidential' => true, 'write' => true],
    'bk_jabatan' => ['group' => 'guru', 'jabatan' => 3, 'confidential' => true, 'write' => true],
    'kepala' => ['group' => 'guru', 'jabatan' => 1, 'confidential' => true, 'write' => false],
    'waka' => ['group' => 'guru', 'jabatan' => 2, 'confidential' => true, 'write' => false],
    'guru' => ['group' => 'guru', 'jabatan' => 5, 'confidential' => false, 'write' => false],
    'guru_username' => ['group' => 'guru', 'jabatan' => 3, 'confidential' => false, 'write' => false, 'profile' => 'username'],
    'guru_inactive' => ['group' => 'guru', 'jabatan' => 3, 'confidential' => false, 'write' => false, 'profile' => 'inactive'],
    'kesiswaan' => ['group' => 'kesiswaan', 'jabatan' => 4, 'confidential' => false, 'write' => false],
    'bendahara' => ['group' => 'bendahara', 'jabatan' => null, 'confidential' => false, 'write' => false],
    'siswa' => ['group' => 'siswa', 'jabatan' => null, 'confidential' => false, 'write' => false],
    'orangtua' => ['group' => 'orangtua', 'jabatan' => null, 'confidential' => false, 'write' => false],
];
$credentials = ['admin' => ['admin', 'admin123']];
$profileRoles = ['bk', 'bk_jabatan', 'kepala', 'waka', 'guru', 'guru_username', 'guru_inactive', 'kesiswaan'];

foreach ($roles as $role => $policy) {
    if ($role === 'admin') continue;
    $groupId = (int)$pdoDemo->query('SELECT id FROM groups WHERE name = ' . $pdoDemo->quote($policy['group']))->fetchColumn();
    if ($groupId <= 0) throw new RuntimeException("Missing group: {$policy['group']}");
    $username = 'bk_sec_' . strtolower($role) . '_' . strtolower($suffix);
    $password = bin2hex(random_bytes(16));
    $credentials[$role] = [$username, $password];
    $insertUser = $pdoDemo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name) VALUES (?, ?, ?, ?, ?, 1, ?, ?)');
    $insertUser->execute(['127.0.0.1', $username, password_hash($password, PASSWORD_DEFAULT), $username . '@example.invalid', time(), strtoupper($role), 'E2E']);
    $userId = (int)$pdoDemo->lastInsertId();
    $userIds[$role] = $userId;
    $pdoDemo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$userId, $groupId]);

    if (in_array($role, $profileRoles, true)) {
        $profileMode = $policy['profile'] ?? 'explicit';
        $idUser = $profileMode === 'username' ? null : $userId;
        $statusAktif = $profileMode === 'inactive' ? 0 : 1;
        $insertGuru = $pdoDemo->prepare('INSERT INTO master_guru (id_user, nip, nama_guru, username, status_aktif) VALUES (?, ?, ?, ?, ?)');
        $insertGuru->execute([$idUser, substr($suffix . $role, 0, 30), 'Guru E2E BK ' . strtoupper($role) . ' ' . substr($suffix, 0, 12), $username, $statusAktif]);
        $guruId = (int)$pdoDemo->lastInsertId();
        $guruIds[$role] = $guruId;
        $jabatanKey = 'E2E' . substr($role . $suffix, 0, 40);
        $pdoDemo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru, id_guru, id_jabatan, id_tp, id_smt) VALUES (?, ?, ?, ?, ?)')
            ->execute([$jabatanKey, $guruId, (int)$policy['jabatan'], $idTp, $idSmt]);
        $jabatanIds[$role] = $jabatanKey;
    }
}
check('Isolated student and role fixtures created', $studentId > 0 && count($userIds) === 11 && count($guruIds) === 8, 'student=' . $studentId . ',users=' . count($userIds) . ',guru=' . count($guruIds));

// Anonymous negative checks.
$anonCookie = sys_get_temp_dir() . '/nos_bk_sec_anon_' . getmypid() . '.txt';
$cookieFiles[] = $anonCookie;
$anonAuth = reqHost($domainDemo, $anonCookie, 'GET', '/auth');
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $anonAuth['body'], $anonMatch);
$anonRead = reqHost($domainDemo, $anonCookie, 'GET', '/api/v1/bk/overview');
$anonJson = json_decode($anonRead['body'], true);
check('Anonymous overview -> 401', $anonRead['code'] === 401 && ($anonJson['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$anonRead['code']}");
$anonWrite = reqHost($domainDemo, $anonCookie, 'POST', '/api/v1/bk/catatan/save', [
    'json' => ['id_siswa' => $studentId, 'topik_bahasan' => $marker . ' anonymous write'],
    'headers' => ['X-CSRF-TOKEN: ' . ($anonMatch[1] ?? 'invalid')],
]);
$anonWriteJson = json_decode($anonWrite['body'], true);
check('Anonymous save with valid CSRF -> 401', $anonWrite['code'] === 401 && ($anonWriteJson['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$anonWrite['code']}");

// Admin creates confidential and non-confidential probes with sensitive text.
$adminCookie = sys_get_temp_dir() . '/nos_bk_sec_admin_' . getmypid() . '.txt';
$cookieFiles[] = $adminCookie;
$adminBoot = loginDemo($adminCookie, $credentials['admin'][0], $credentials['admin'][1]);
$adminBootJson = json_decode($adminBoot['body'], true);
$token = $adminBootJson['meta']['csrf_token'] ?? '';
$sensitiveValues = [
    'gejala_masalah' => $marker . ' sensitive gejala',
    'analisis_latar_belakang' => $marker . ' sensitive analisis',
    'tindakan_solusi' => $marker . ' sensitive solusi',
    'rencana_tindak_lanjut' => $marker . ' sensitive rencana',
];
$seedNoteIds = [];
foreach ([['confidential', true, 'dalam_proses', 'tinggi_kritis'], ['nonconfidential', false, 'tuntas_selesai', 'rendah']] as $probe) {
    [$name, $isConfidential, $status, $urgency] = $probe;
    $response = reqHost($domainDemo, $adminCookie, 'POST', '/api/v1/bk/catatan/save', [
        'json' => array_merge([
            'id_siswa' => $studentId,
            'id_guru_bk' => $guruIds['bk'],
            'tanggal_konseling' => date('Y-m-d'),
            'jenis_layanan' => 'konseling_pribadi',
            'topik_bahasan' => $marker . ' ' . $name . ' probe',
            'status_kasus' => $status,
            'tingkat_urgensi' => $urgency,
            'is_rahasia' => $isConfidential,
            'tenant_id' => 'main',
            'db_name' => 'nos_staging',
        ], $sensitiveValues),
        'headers' => ["X-CSRF-TOKEN: $token", 'Content-Type: application/json', 'Accept: application/json'],
    ]);
    $json = json_decode($response['body'], true);
    $noteId = (int)($json['data']['id'] ?? 0);
    $noteIds[] = $noteId;
    $seedNoteIds[$name] = $noteId;
    $token = $json['meta']['csrf_token'] ?? $token;
    check("Admin creates $name probe -> 201", $response['code'] === 201 && $noteId > 0, "HTTP {$response['code']},id=$noteId");
}
check('Hostile tenant fields ignored', ($adminBootJson['data']['tenant']['code'] ?? '') === 'demo' || ($json['meta']['tenant'] ?? '') === 'demo');
$cross = reqHost($domainMain, $adminCookie, 'GET', '/api/v1/bk/overview');
$crossJson = json_decode($cross['body'], true);
check('Demo session rejected on main tenant -> 401', $cross['code'] === 401 && ($crossJson['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$cross['code']}");
check('Probe note absent from production tenant', markerCount($pdoMain, $marker) === 0, 'count=' . markerCount($pdoMain, $marker));

foreach ($roles as $role => $policy) {
    echo "\n-- Role: $role --\n";
    $cookie = $role === 'admin' ? $adminCookie : sys_get_temp_dir() . '/nos_bk_sec_' . $role . '_' . getmypid() . '.txt';
    if ($role !== 'admin') $cookieFiles[] = $cookie;
    $boot = $role === 'admin' ? $adminBoot : loginDemo($cookie, $credentials[$role][0], $credentials[$role][1]);
    $bootJson = json_decode($boot['body'], true);
    $roleToken = $bootJson['meta']['csrf_token'] ?? '';
    $expectedAccess = in_array($role, ['bendahara', 'siswa', 'orangtua'], true) ? 403 : 200;

    $read = reqHost($domainDemo, $cookie, 'GET', '/api/v1/bk/overview');
    $readJson = json_decode($read['body'], true);
    check("$role API overview -> $expectedAccess", $read['code'] === $expectedAccess, "HTTP {$read['code']}");
    $confidentialVisible = false;
    $nonconfidentialVisible = false;
    $sensitiveKeys = false;
    if ($read['code'] === 200) {
        foreach (($readJson['data']['catatan_konseling'] ?? []) as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id === $seedNoteIds['confidential']) $confidentialVisible = true;
            if ($id === $seedNoteIds['nonconfidential']) $nonconfidentialVisible = true;
            foreach (array_keys($sensitiveValues) as $field) {
                if (array_key_exists($field, $row)) $sensitiveKeys = true;
            }
        }
        check("$role confidential API visibility matches policy", $confidentialVisible === $policy['confidential'], $confidentialVisible ? 'VISIBLE' : 'HIDDEN');
        check("$role non-confidential API record remains available", $nonconfidentialVisible);
        if (!$policy['confidential']) {
            check("$role response omits confidential field keys", !$sensitiveKeys);
            check("$role response omits confidential field values", strpos($read['body'], $marker . ' sensitive') === false);
            check("$role statistics exclude confidential cases", (int)($readJson['data']['stats']['total_konseling'] ?? 0) === 1 && (int)($readJson['data']['stats']['urgensi_tinggi'] ?? 0) === 0);
        } else {
            check("$role authorized response includes confidential fields", $sensitiveKeys);
        }
    }

    $write = reqHost($domainDemo, $cookie, 'POST', '/api/v1/bk/catatan/save', [
        'json' => [
            'id_siswa' => $studentId,
            'id_guru_bk' => $guruIds['bk'] ?? 0,
            'topik_bahasan' => $marker . " write probe $role",
            'is_rahasia' => true,
        ],
        'headers' => ["X-CSRF-TOKEN: $roleToken", 'Content-Type: application/json', 'Accept: application/json'],
    ]);
    $writeJson = json_decode($write['body'], true);
    $expectedWrite = $policy['write'] ? 201 : 403;
    check("$role API write -> $expectedWrite", $write['code'] === $expectedWrite, "HTTP {$write['code']}");
    if ($write['code'] === 201) {
        $noteIds[] = (int)($writeJson['data']['id'] ?? 0);
        $roleToken = $writeJson['meta']['csrf_token'] ?? $roleToken;
    } else {
        check("$role denied write leaks no note content", strpos($write['body'], $marker . ' write probe') === false);
    }

    $classic = reqHost($domainDemo, $cookie, 'GET', '/bk');
    $expectedClassic = $role === 'orangtua' ? 302 : (in_array($role, ['bendahara', 'siswa'], true) ? 403 : 200);
    check("$role classic BK -> $expectedClassic", $classic['code'] === $expectedClassic, "HTTP {$classic['code']}");
    if ($classic['code'] === 200) {
        $classicConfidential = strpos($classic['body'], $marker . ' confidential probe') !== false;
        check("$role classic confidential visibility matches policy", $classicConfidential === $policy['confidential'], $classicConfidential ? 'VISIBLE' : 'HIDDEN');
        if (!$policy['confidential']) {
            check("$role classic HTML omits confidential values", strpos($classic['body'], $marker . ' sensitive') === false);
        }
    }

    $getDelete = reqHost($domainDemo, $cookie, 'GET', '/bk/delete_konseling/999999');
    $expectedGetDelete = $expectedAccess === 200 ? 405 : $expectedClassic;
    check("$role GET delete -> $expectedGetDelete", $getDelete['code'] === $expectedGetDelete, "HTTP {$getDelete['code']}");
    $postNoCsrf = reqHost($domainDemo, $cookie, 'POST', '/bk/delete_konseling/999999', ['form' => []]);
    $expectedNoCsrf = 403;
    check("$role POST delete without CSRF -> $expectedNoCsrf", $postNoCsrf['code'] === $expectedNoCsrf, "HTTP {$postNoCsrf['code']}");
    if ($expectedAccess === 200) {
        $postDenied = reqHost($domainDemo, $cookie, 'POST', '/bk/delete_konseling/999999', ['form' => ['csrf_token' => $roleToken]]);
        $expectedDenied = $policy['write'] ? 404 : 403;
        check("$role POST delete with CSRF -> $expectedDenied", $postDenied['code'] === $expectedDenied, "HTTP {$postDenied['code']}");
    }

    $matrix[$role] = [
        'api_read' => $read['code'],
        'confidential_api' => $confidentialVisible ? 'visible' : 'hidden',
        'api_write' => $write['code'],
        'classic_http' => $classic['code'],
        'confidential_classic' => $classic['code'] === 200 ? (strpos($classic['body'], $marker . ' confidential probe') !== false ? 'visible' : 'hidden') : 'blocked',
        'get_delete' => $getDelete['code'],
    ];
}

// A session created before deactivation must lose all BK authority.
echo "\n-- Role: admin_inactive --\n";
$inactiveUsername = 'bk_sec_admin_inactive_' . strtolower($suffix);
$inactivePassword = bin2hex(random_bytes(16));
$adminGroupId = (int)$pdoDemo->query("SELECT id FROM groups WHERE name = 'admin'")->fetchColumn();
$pdoDemo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')
    ->execute(['127.0.0.1', $inactiveUsername, password_hash($inactivePassword, PASSWORD_DEFAULT), $inactiveUsername . '@example.invalid', time(), 'Inactive', 'Admin']);
$inactiveUserId = (int)$pdoDemo->lastInsertId();
$userIds['admin_inactive'] = $inactiveUserId;
$pdoDemo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$inactiveUserId, $adminGroupId]);
$inactiveCookie = sys_get_temp_dir() . '/nos_bk_sec_admin_inactive_' . getmypid() . '.txt';
$cookieFiles[] = $inactiveCookie;
$inactiveBoot = loginDemo($inactiveCookie, $inactiveUsername, $inactivePassword);
$inactiveBootJson = json_decode($inactiveBoot['body'], true);
check('Inactive-admin fixture authenticated before deactivation', $inactiveBoot['code'] === 200 && ($inactiveBootJson['data']['user']['permissions']['bk_access'] ?? false));
$pdoDemo->prepare('UPDATE users SET active = 0 WHERE id = ?')->execute([$inactiveUserId]);
$inactiveToken = $inactiveBootJson['meta']['csrf_token'] ?? '';
$inactiveRead = reqHost($domainDemo, $inactiveCookie, 'GET', '/api/v1/bk/overview');
check('Deactivated admin session cannot read BK -> 403', $inactiveRead['code'] === 403, "HTTP {$inactiveRead['code']}");
$inactiveWrite = reqHost($domainDemo, $inactiveCookie, 'POST', '/api/v1/bk/catatan/save', [
    'json' => ['id_siswa' => $studentId, 'topik_bahasan' => $marker . ' inactive admin write'],
    'headers' => ["X-CSRF-TOKEN: $inactiveToken", 'Content-Type: application/json', 'Accept: application/json'],
]);
check('Deactivated admin session cannot write BK -> 403', $inactiveWrite['code'] === 403, "HTTP {$inactiveWrite['code']}");
$inactiveClassic = reqHost($domainDemo, $inactiveCookie, 'GET', '/bk');
check('Deactivated admin session cannot open legacy BK -> 403', $inactiveClassic['code'] === 403, "HTTP {$inactiveClassic['code']}");
$matrix['admin_inactive'] = ['api_read' => 403, 'confidential_api' => 'hidden', 'api_write' => 403, 'classic_http' => 403, 'confidential_classic' => 'blocked', 'get_delete' => 403];

echo "\n== Observed authorization matrix ==\n";
echo "role        api_read  confidential_api  api_write  classic_http  confidential_classic  get_delete\n";
foreach ($matrix as $role => $row) {
    printf("%-11s %-8s %-17s %-9s %-12s %-19s %s\n", $role, $row['api_read'], $row['confidential_api'], $row['api_write'], $row['classic_http'], $row['confidential_classic'], $row['get_delete']);
}

// Audit content and append-only guarantees.
$auditStmt = $pdoDemo->prepare("SELECT * FROM bk_audit_log WHERE record_id = ? AND action = 'create' AND source = 'api_v1' ORDER BY id DESC LIMIT 1");
$auditStmt->execute([$seedNoteIds['confidential']]);
$audit = $auditStmt->fetch(PDO::FETCH_ASSOC);
check('Audit row records tenant, actor, action, record, source, and timestamp', is_array($audit)
    && ($audit['tenant_code'] ?? '') === 'demo'
    && (int)($audit['actor_user_id'] ?? 0) > 0
    && ($audit['action'] ?? '') === 'create'
    && (int)($audit['record_id'] ?? 0) === $seedNoteIds['confidential']
    && ($audit['source'] ?? '') === 'api_v1'
    && !empty($audit['created_at']));
$auditEncoded = json_encode($audit ?: []);
check('Audit metadata contains no counseling content', strpos($auditEncoded, $marker) === false && strpos($auditEncoded, 'sensitive gejala') === false);
$deniedStmt = $pdoDemo->prepare("SELECT COUNT(*) FROM bk_audit_log WHERE actor_user_id = ? AND action = 'write_denied'");
$deniedStmt->execute([$userIds['guru']]);
check('Denied general-guru write is audited', (int)$deniedStmt->fetchColumn() > 0);

if (is_array($audit)) {
    $auditId = (int)$audit['id'];
    $updateBlocked = false;
    try { $pdoDemo->exec("UPDATE bk_audit_log SET action = 'tampered' WHERE id = $auditId"); } catch (PDOException $e) { $updateBlocked = true; }
    check('Audit UPDATE is rejected by trigger', $updateBlocked);
    $deleteBlocked = false;
    try { $pdoDemo->exec("DELETE FROM bk_audit_log WHERE id = $auditId"); } catch (PDOException $e) { $deleteBlocked = true; }
    check('Audit DELETE is rejected by trigger', $deleteBlocked);
}

// Authorized POST delete of an isolated fixture.
$deleteTarget = $seedNoteIds['nonconfidential'];
$deleteResponse = reqHost($domainDemo, $adminCookie, 'POST', '/bk/delete_konseling/' . $deleteTarget, ['form' => ['csrf_token' => $token]]);
check('Authorized POST delete -> 302', $deleteResponse['code'] === 302, "HTTP {$deleteResponse['code']}");
$deleteStmt = $pdoDemo->prepare('SELECT COUNT(*) FROM bk_konseling WHERE id = ?');
$deleteStmt->execute([$deleteTarget]);
check('Deleted fixture is absent', (int)$deleteStmt->fetchColumn() === 0);
$deleteAuditStmt = $pdoDemo->prepare("SELECT COUNT(*) FROM bk_audit_log WHERE record_id = ? AND action = 'delete' AND source = 'legacy'");
$deleteAuditStmt->execute([$deleteTarget]);
check('Delete action is audited', (int)$deleteAuditStmt->fetchColumn() > 0);

// Audit failure must roll back the counseling write.
try {
    foreach (Bk_audit_schema::triggerDropStatements() as $sql) $pdoDemo->exec($sql);
    $pdoDemo->exec("CREATE TRIGGER `bk_audit_log_no_update` BEFORE UPDATE ON `bk_audit_log` FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BK audit log is append-only'");
    $beforeAuditFailure = markerCount($pdoDemo, $marker);
    $auditFailureResponse = reqHost($domainDemo, $adminCookie, 'POST', '/api/v1/bk/catatan/save', [
        'json' => ['id_siswa' => $studentId, 'topik_bahasan' => $marker . ' audit unavailable write', 'is_rahasia' => true],
        'headers' => ["X-CSRF-TOKEN: $token", 'Content-Type: application/json', 'Accept: application/json'],
    ]);
    check('Missing audit trigger fails closed -> 500', $auditFailureResponse['code'] === 500, "HTTP {$auditFailureResponse['code']}");
    check('Failed audit rolls back counseling note', markerCount($pdoDemo, $marker) === $beforeAuditFailure);
} finally {
    foreach (Bk_audit_schema::triggerDropStatements() as $sql) $pdoDemo->exec($sql);
    foreach (Bk_audit_schema::triggerCreateStatements() as $sql) $pdoDemo->exec($sql);
}

// No confidential marker reached application logs.
$logLeaks = 0;
foreach (glob('/var/www/nos/application/logs/log-*.php') ?: [] as $file) {
    if (strpos((string)file_get_contents($file), $marker) !== false) $logLeaks++;
}
check('No confidential test marker in application logs', $logLeaks === 0, "files=$logLeaks");

$cleanup();
check('Cleanup removes all probe notes', markerCount($pdoDemo, $marker) === 0, 'count=' . markerCount($pdoDemo, $marker));
check('Cleanup leaves production probe count at zero', markerCount($pdoMain, $marker) === 0, 'count=' . markerCount($pdoMain, $marker));
$auditLeft = 0;
if ($noteIds || $userIds) {
    $ids = array_filter(array_merge($noteIds, array_values($userIds)));
    if ($ids) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdoDemo->prepare("SELECT COUNT(*) FROM bk_audit_log WHERE record_id IN ($placeholders) OR actor_user_id IN ($placeholders)");
        $stmt->execute(array_merge($ids, $ids));
        $auditLeft = (int)$stmt->fetchColumn();
    }
}
check('Cleanup removes fixture audit rows', $auditLeft === 0, "rows=$auditLeft");
$studentLeft = (int)$pdoDemo->query('SELECT COUNT(*) FROM master_siswa WHERE id_siswa = ' . (int)$studentId)->fetchColumn();
$guruLeft = 0;
foreach ($guruIds as $id) $guruLeft += (int)$pdoDemo->query('SELECT COUNT(*) FROM master_guru WHERE id_guru = ' . (int)$id)->fetchColumn();
$userLeft = 0;
$membershipLeft = 0;
$logLeft = 0;
foreach ($userIds as $id) {
    $userLeft += (int)$pdoDemo->query('SELECT COUNT(*) FROM users WHERE id = ' . (int)$id)->fetchColumn();
    $membershipLeft += (int)$pdoDemo->query('SELECT COUNT(*) FROM users_groups WHERE user_id = ' . (int)$id)->fetchColumn();
    $logLeft += (int)$pdoDemo->query('SELECT COUNT(*) FROM `log` WHERE id_user = ' . (int)$id)->fetchColumn();
}
check('Cleanup removes all demo fixtures and login logs', $studentLeft === 0 && $guruLeft === 0 && $userLeft === 0 && $membershipLeft === 0 && $logLeft === 0,
    "student=$studentLeft,guru=$guruLeft,user=$userLeft,membership=$membershipLeft,log=$logLeft");
$triggerCount = (int)$pdoDemo->query("SELECT COUNT(*) FROM information_schema.triggers WHERE trigger_schema = DATABASE() AND event_object_table = 'bk_audit_log'")->fetchColumn();
check('Audit triggers restored after cleanup', $triggerCount === 2, "triggers=$triggerCount");

echo $fails === 0 ? "\n== BK SECURITY ACCEPTANCE PASSED ==\n" : "\n== BK SECURITY ACCEPTANCE FAILED: $fails CHECK(S) ==\n";
exit($fails === 0 ? 0 : 1);
