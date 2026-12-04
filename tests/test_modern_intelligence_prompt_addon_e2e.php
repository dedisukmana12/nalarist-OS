<?php
/**
 * End-to-End Verification: NOS Intelligence Prompt (Sub-Menu of NOS AI Studio + Plug & Play Add-On).
 * Run: php tests/test_modern_intelligence_prompt_addon_e2e.php
 */
defined('BASEPATH') || define('BASEPATH', '/var/www/nos/system/');
defined('FCPATH') || define('FCPATH', '/var/www/nos/');
defined('APPPATH') || define('APPPATH', '/var/www/nos/application/');

$domain = getenv('NOS_TEST_HOST') ?: 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$ownerDomain = trim((string)(getenv('NOS_OWNER_DOMAIN') ?: ($env['NOS_OWNER_DOMAIN'] ?? 'owner.nos.mabojongjati.duckdns.org')));

$master = new PDO('mysql:host=localhost;dbname=nos_saas_master', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

$marker = 'NIP' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();

$tenantLookup = $master->prepare('SELECT t.id, t.package_id, t.module_overrides_json FROM saas_tenants t JOIN saas_domains d ON d.tenant_id=t.id WHERE d.domain=? LIMIT 1');
$tenantLookup->execute([$domain]);
$tenantRow = $tenantLookup->fetch(PDO::FETCH_ASSOC);
if (!$tenantRow) {
    throw new RuntimeException('Tenant demo tidak ditemukan di saas_domains untuk ' . $domain);
}
$tenantId = (int)$tenantRow['id'];
$packageId = (int)($tenantRow['package_id'] ?? 0);
$origTenantOverrides = $tenantRow['module_overrides_json'];
$origPkgFlags = null;
if ($packageId > 0) {
    $pkgLookup = $master->prepare('SELECT module_flags_json FROM saas_packages WHERE id=?');
    $pkgLookup->execute([$packageId]);
    $origPkgFlags = $pkgLookup->fetchColumn();
}

$fails = 0;
$cookies = [];
$tokens = [];
$created = [
    'owner_users' => [],
    'global_bp_ids' => [],
    'users' => [],
    'guru' => [],
    'jabatan' => [],
    'classes' => [],
    'mapels' => [],
    'cp' => [],
    'projects' => [],
    'prompts' => [],
    'school_bps' => [],
];

function reqNip(string $role, string $method, string $path, ?array $body = null, ?string $hostOverride = null): array
{
    global $domain, $ownerDomain, $cookies, $tokens;
    $reqHost = $hostOverride ?: (str_starts_with($path, '/api/v1/saasowner/') ? $ownerDomain : $domain);
    if (!isset($cookies[$role])) {
        $cookies[$role] = sys_get_temp_dir() . '/nos_nip_' . $role . '_' . getmypid() . '.txt';
    }
    $headers = ['Accept: application/json'];
    if ($body !== null && !empty($tokens[$role][$reqHost])) {
        $headers[] = 'X-CSRF-TOKEN: ' . $tokens[$role][$reqHost];
    }
    $ch = curl_init('https://' . $reqHost . $path);
    $opt = [
        CURLOPT_RESOLVE => [$reqHost . ':443:127.0.0.1'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookies[$role],
        CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 90,
    ];
    if ($body !== null) {
        $opt[CURLOPT_POSTFIELDS] = json_encode($body);
        $headers[] = 'Content-Type: application/json';
    }
    $opt[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opt);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hs = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $text = substr((string)$raw, $hs);
    $json = json_decode($text, true);
    if (isset($json['meta']['csrf_token'])) {
        $tokens[$role][$reqHost] = $json['meta']['csrf_token'];
    }
    return ['code' => $code, 'body' => $text, 'json' => $json];
}

function apiNip(string $role, string $method, string $path, ?array $body = null): array
{
    return reqNip($role, $method, '/api/v1' . $path, $body);
}

function checkNip(string $name, bool $ok, string $detail = ''): void
{
    global $fails;
    $suffix = (!$ok && $detail !== '') ? ' — ' . substr($detail, 0, 300) : '';
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . $suffix . "\n";
    if (!$ok) $fails++;
}

function seedTenantUserNip(string $suffix, string $group): array
{
    global $pdo, $marker, $created;
    $identity = strtolower($marker . '_' . $suffix);
    $password = 'NipTest#' . bin2hex(random_bytes(4));
    $pdo->prepare('INSERT INTO users (ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES (?,?,?,?,?,1,?,?,?)')
        ->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'NIP', $suffix, '08123456000']);
    $userId = (int)$pdo->lastInsertId();
    $created['users'][] = $userId;
    $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn();
    $pdo->prepare('INSERT INTO users_groups (user_id,group_id) VALUES (?,?)')->execute([$userId, $groupId]);
    return [$identity, $password, $userId];
}

function loginTenantNip(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_nip_' . $role . '_' . getmypid() . '.txt';
    $auth = reqNip($role, 'GET', '/auth', null, $domain);
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $m);
    $tokens[$role][$domain] = $m[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login');
    curl_setopt_array($ch, [
        CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookies[$role],
        CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role][$domain]]),
    ]);
    curl_exec($ch);
    curl_close($ch);
    $boot = apiNip($role, 'GET', '/bootstrap');
    checkNip("$role tenant login & bootstrap -> 200", $boot['code'] === 200);
}

$cleanup = static function () use (&$created, &$cookies, $master, $pdo, $tenantId, $packageId, $origTenantOverrides, $origPkgFlags): void {
    try {
        $master->prepare('UPDATE saas_tenants SET module_overrides_json=? WHERE id=?')->execute([$origTenantOverrides, $tenantId]);
    } catch (Throwable $e) {}
    if ($packageId > 0) {
        try {
            $master->prepare('UPDATE saas_packages SET module_flags_json=? WHERE id=?')->execute([$origPkgFlags, $packageId]);
        } catch (Throwable $e) {}
    }
    try {
        $pdo->prepare("DELETE FROM school_feature_overrides WHERE feature_key='intelligence_prompt'")->execute();
    } catch (Throwable $e) {}

    foreach ($created['global_bp_ids'] as $bpId) {
        try { $master->prepare('DELETE FROM saas_prompt_global_blueprints WHERE id=?')->execute([(int)$bpId]); } catch (Throwable $e) {}
    }
    foreach ($created['owner_users'] as $oId) {
        try { $master->prepare('DELETE FROM saas_owner_audit_logs WHERE actor_id=?')->execute([(int)$oId]); } catch (Throwable $e) {}
        try { $master->prepare('DELETE FROM saas_owner_users WHERE id=?')->execute([(int)$oId]); } catch (Throwable $e) {}
    }

    if (!empty($created['users']) && $pdo->query("SHOW TABLES LIKE 'nos_prompt_items'")->fetchColumn()) {
        $inUsers = implode(',', array_map('intval', $created['users']));
        $pids = $pdo->query("SELECT id FROM nos_prompt_items WHERE user_id IN ({$inUsers})")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($pids as $pid) {
            $pid = (int)$pid;
            $pdo->prepare('DELETE FROM nos_prompt_evaluations WHERE prompt_id=?')->execute([$pid]);
            $pdo->prepare('DELETE FROM nos_prompt_versions WHERE prompt_id=?')->execute([$pid]);
            $pdo->prepare('DELETE FROM nos_prompt_approvals WHERE prompt_id=?')->execute([$pid]);
            $pdo->prepare('DELETE FROM nos_prompt_blueprints WHERE source_prompt_id=?')->execute([$pid]);
            $pdo->prepare('DELETE FROM nos_prompt_items WHERE id=?')->execute([$pid]);
        }
        $pdo->exec("DELETE FROM nos_prompt_audit_events WHERE user_id IN ({$inUsers})");
    }

    foreach ($created['projects'] as $id) {
        try { $pdo->prepare('DELETE FROM ai_studio_proyek WHERE id=?')->execute([(int)$id]); } catch (Throwable $e) {}
    }
    foreach ($created['cp'] as $id) {
        try { $pdo->prepare('DELETE FROM kurikulum_cp_bank WHERE id=?')->execute([(int)$id]); } catch (Throwable $e) {}
    }
    foreach ($created['jabatan'] as $jid) {
        try { $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru=?')->execute([$jid]); } catch (Throwable $e) {}
    }
    foreach ($created['guru'] as $gid) {
        try { $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([(int)$gid]); } catch (Throwable $e) {}
    }
    foreach ($created['classes'] as $cid) {
        try { $pdo->prepare('DELETE FROM master_kelas WHERE id_kelas=?')->execute([(int)$cid]); } catch (Throwable $e) {}
    }
    foreach ($created['mapels'] as $mid) {
        try { $pdo->prepare('DELETE FROM master_mapel WHERE id_mapel=?')->execute([(int)$mid]); } catch (Throwable $e) {}
    }
    foreach ($created['users'] as $uid) {
        try { $pdo->prepare('DELETE FROM users_groups WHERE user_id=?')->execute([(int)$uid]); } catch (Throwable $e) {}
        try { $pdo->prepare('DELETE FROM users WHERE id=?')->execute([(int)$uid]); } catch (Throwable $e) {}
    }
    foreach ($cookies as $c) {
        if (is_file($c)) @unlink($c);
    }
};
register_shutdown_function($cleanup);

echo "== NOS Intelligence Prompt (Add-On & AI Studio Engine) E2E Verification ==\n";

// Ensure clean baseline: remove any intelligence_prompt override on demo tenant & package first
if ($packageId > 0 && is_string($origPkgFlags) && $origPkgFlags !== '') {
    $dec = json_decode($origPkgFlags, true);
    if (is_array($dec)) {
        unset($dec['intelligence_prompt']);
        $master->prepare('UPDATE saas_packages SET module_flags_json=? WHERE id=?')->execute([json_encode($dec), $packageId]);
    }
}
if (is_string($origTenantOverrides) && $origTenantOverrides !== '') {
    $decOv = json_decode($origTenantOverrides, true);
    if (is_array($decOv)) {
        unset($decOv['intelligence_prompt']);
        $master->prepare('UPDATE saas_tenants SET module_overrides_json=? WHERE id=?')->execute([!empty($decOv) ? json_encode($decOv) : null, $tenantId]);
    }
}

// Seed SaaS Owner, Tenant Admin, Guru 1 (assigned Mapel A), Guru 2 (assigned Mapel B)
$ownerUser = strtolower($marker . '_owner');
$ownerPass = 'OwnerNip#' . bin2hex(random_bytes(3));
$master->prepare("INSERT INTO saas_owner_users (username,password_hash,nama,role,active) VALUES (?,?,?,'owner',1)")
    ->execute([$ownerUser, password_hash($ownerPass, PASSWORD_DEFAULT), 'Owner ' . $marker]);
$created['owner_users'][] = (int)$master->lastInsertId();

[$adminIdentity, $adminPass, $adminUserId] = seedTenantUserNip('admin', 'admin');

$pdo->prepare('INSERT INTO master_mapel (nama_mapel,kode,kelompok,bobot_p,bobot_k,jenjang,urutan,status,deletable) VALUES (?,?,?,?,?,?,?,?,?)')
    ->execute([$marker . ' Fisika', 'FIS' . substr($marker, -3), 'A', 0, 0, 0, 1, 1, 0]);
$mapelA = (int)$pdo->lastInsertId();
$created['mapels'][] = $mapelA;

$pdo->prepare('INSERT INTO master_mapel (nama_mapel,kode,kelompok,bobot_p,bobot_k,jenjang,urutan,status,deletable) VALUES (?,?,?,?,?,?,?,?,?)')
    ->execute([$marker . ' Biologi', 'BIO' . substr($marker, -3), 'A', 0, 0, 0, 2, 1, 0]);
$mapelB = (int)$pdo->lastInsertId();
$created['mapels'][] = $mapelB;

$clsName = substr($marker . 'X1', 0, 25);
$pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES (?,?,?,?,?,?,?)')
    ->execute([$tp, $smt, $clsName, $clsName, 10, null, '1']);
$classId = (int)$pdo->lastInsertId();
$created['classes'][] = $classId;

[$guru1Identity, $guru1Pass, $guru1UserId] = seedTenantUserNip('guru1', 'guru');
$pdo->prepare('INSERT INTO master_guru (id_user,nip,nama_guru,username,no_hp,status_aktif) VALUES (?,?,?,?,?,?)')
    ->execute([$guru1UserId, substr($marker . 'G1', 0, 28), 'Guru Fisika ' . $marker, $guru1Identity, '08123456001', '1']);
$guru1Id = (int)$pdo->lastInsertId();
$created['guru'][] = $guru1Id;
$jab1 = bin2hex(random_bytes(16));
$mk1 = serialize([['id_mapel' => $mapelA, 'nama_mapel' => $marker . ' Fisika', 'kelas_mapel' => [['kelas' => $classId]]]]);
$pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru,id_guru,id_jabatan,id_kelas,id_tp,id_smt,mapel_kelas) VALUES (?,?,?,?,?,?,?)')
    ->execute([$jab1, $guru1Id, 5, $classId, $tp, $smt, $mk1]);
$created['jabatan'][] = $jab1;

[$guru2Identity, $guru2Pass, $guru2UserId] = seedTenantUserNip('guru2', 'guru');
$pdo->prepare('INSERT INTO master_guru (id_user,nip,nama_guru,username,no_hp,status_aktif) VALUES (?,?,?,?,?,?)')
    ->execute([$guru2UserId, substr($marker . 'G2', 0, 28), 'Guru Biologi ' . $marker, $guru2Identity, '08123456002', '1']);
$guru2Id = (int)$pdo->lastInsertId();
$created['guru'][] = $guru2Id;
$jab2 = bin2hex(random_bytes(16));
$mk2 = serialize([['id_mapel' => $mapelB, 'nama_mapel' => $marker . ' Biologi', 'kelas_mapel' => [['kelas' => $classId]]]]);
$pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru,id_guru,id_jabatan,id_kelas,id_tp,id_smt,mapel_kelas) VALUES (?,?,?,?,?,?,?)')
    ->execute([$jab2, $guru2Id, 5, $classId, $tp, $smt, $mk2]);
$created['jabatan'][] = $jab2;

// Seed CP & AI Studio Project (TP, Prota, Promes) for Guru 1
$pdo->prepare('INSERT INTO kurikulum_cp_bank (id_mapel,fase,elemen,narasi_cp,aktif) VALUES (?,?,?,?,1)')
    ->execute([$mapelA, 'E', 'Pemahaman Fisika', 'Peserta didik mampu menganalisis hubungan gaya, massa, dan percepatan pada sistem gerak lurus dalam kehidupan sehari-hari.']);
$cpId = (int)$pdo->lastInsertId();
$created['cp'][] = $cpId;

$tpJson = json_encode([
    [
        'kode_tp' => 'TP.FIS.1',
        'rumusan_tp' => 'Menganalisis pengaruh resultan gaya terhadap percepatan benda menggunakan Hukum II Newton.',
        'alokasi_jp' => 4,
        'dimensi_8dpl' => ['Penalaran Kritis', 'Kolaborasi'],
    ],
], JSON_UNESCAPED_UNICODE);
$protaJson = json_encode(['total_jp' => 72, 'alokasi' => [['kode_tp' => 'TP.FIS.1', 'alokasi_jp' => 4]]]);
$promesJson = json_encode(['minggu_efektif' => 18]);

$pdo->prepare("INSERT INTO ai_studio_proyek (id_tp,id_smt,id_guru,id_mapel,fase,tingkat,judul_proyek,id_cp,data_tp_json,data_prota_json,data_promes_json,status_tahap) VALUES (?,?,?,?,?,?,?,?,?,?,?,'prota_done')")
    ->execute([$tp, $smt, $guru1Id, $mapelA, 'E', 'X', 'Proyek Hukum Newton ' . $marker, $cpId, $tpJson, $protaJson, $promesJson]);
$proyekId = (int)$pdo->lastInsertId();
$created['projects'][] = $proyekId;

// 1. Verify Default OFF Gating & Bypass Prevention
loginTenantNip('guru1', $guru1Identity, $guru1Pass);
loginTenantNip('guru2', $guru2Identity, $guru2Pass);
loginTenantNip('admin', $adminIdentity, $adminPass);

$bootBefore = apiNip('guru1', 'GET', '/bootstrap');
$featBefore = $bootBefore['json']['data']['tenant']['features']['intelligence_prompt'] ?? null;
checkNip('Default Add-On state is OFF (false) in /bootstrap', $featBefore === false, json_encode($featBefore));

$blockedCall = apiNip('guru1', 'GET', '/ai/intelligence-prompt/bootstrap');
checkNip('Tenant API returns 403 FEATURE_NOT_AVAILABLE when Add-On is OFF', $blockedCall['code'] === 403 && ($blockedCall['json']['code'] ?? '') === 'FEATURE_NOT_AVAILABLE', $blockedCall['body']);

// Attempt local school_feature_overrides bypass while SaaS license is OFF
if ($pdo->query("SHOW TABLES LIKE 'school_feature_overrides'")->fetchColumn()) {
    $pdo->prepare("REPLACE INTO school_feature_overrides (feature_key, enabled) VALUES ('intelligence_prompt', 1)")->execute();
    $bootBypass = apiNip('guru1', 'GET', '/bootstrap');
    checkNip('School local override CANNOT bypass unlicensed SaaS Add-On', ($bootBypass['json']['data']['tenant']['features']['intelligence_prompt'] ?? true) === false);
    $blockedBypass = apiNip('guru1', 'GET', '/ai/intelligence-prompt/bootstrap');
    checkNip('API still blocks unlicensed Add-On despite school_feature_overrides', $blockedBypass['code'] === 403);
    $pdo->prepare("DELETE FROM school_feature_overrides WHERE feature_key='intelligence_prompt'")->execute();
}

// 2. SaaS Owner Login & Plug-and-Play Activation
$ownerAuth = reqNip('owner', 'GET', '/auth', null, $ownerDomain);
preg_match('/name="csrf_token"\s+value="([^"]+)"/', $ownerAuth['body'], $mOwner);
$tokens['owner'][$ownerDomain] = $mOwner[1] ?? '';
$ownerLogin = apiNip('owner', 'POST', '/saasowner/login', ['username' => $ownerUser, 'password' => $ownerPass]);
checkNip('SaaS Owner login -> 200', $ownerLogin['code'] === 200, $ownerLogin['body']);

$addonOv = apiNip('owner', 'GET', '/saasowner/addons/intelligence-prompt');
checkNip('SaaS Owner Add-On overview -> 200 with seeded global blueprints', $addonOv['code'] === 200 && count($addonOv['json']['data']['global_blueprints'] ?? []) >= 9, $addonOv['body']);

$saveGlobalBp = apiNip('owner', 'POST', '/saasowner/addons/intelligence-prompt/blueprint-save', [
    'blueprint_code' => 'BP-TEST-' . $marker,
    'title' => 'Blueprint Canva Eksperimen ' . $marker,
    'category' => 'slide_presentasi',
    'target_platform' => 'canva',
    'description' => 'Blueprint uji otomatis',
    'system_instruction' => 'Gunakan studi kasus laboratorium sekolah.',
    'output_contract' => 'Slide 1-8 berstruktur eksperimen ilmiah.',
]);
checkNip('SaaS Owner creates Global Blueprint -> 201', $saveGlobalBp['code'] === 201);
if (!empty($saveGlobalBp['json']['data']['id'])) {
    $created['global_bp_ids'][] = (int)$saveGlobalBp['json']['data']['id'];
}

$enableTenant = apiNip('owner', 'POST', '/saasowner/addons/intelligence-prompt/tenant-toggle', [
    'tenant_id' => $tenantId,
    'mode' => 'enable',
]);
checkNip('SaaS Owner Plug & Play enables Add-On for demo school -> 200', $enableTenant['code'] === 200 && ($enableTenant['json']['data']['effective_enabled'] ?? false) === true, $enableTenant['body']);

// 3. Verify Enabled State, Subject Isolation, and Curriculum Pull
$bootAfter = apiNip('guru1', 'GET', '/bootstrap');
checkNip('Tenant /bootstrap now reports intelligence_prompt = true', ($bootAfter['json']['data']['tenant']['features']['intelligence_prompt'] ?? false) === true);

$nipBoot = apiNip('guru1', 'GET', '/ai/intelligence-prompt/bootstrap');
$guru1MapelIds = array_map(static fn($m) => (int)$m['id_mapel'], $nipBoot['json']['data']['mapel_list'] ?? []);
checkNip('Guru 1 bootstrap -> 200 & strictly scoped to assigned Mapel A (excludes Mapel B)',
    $nipBoot['code'] === 200 && in_array($mapelA, $guru1MapelIds, true) && !in_array($mapelB, $guru1MapelIds, true));

$crossMapel = apiNip('guru1', 'GET', '/ai/intelligence-prompt/curriculum-context?id_mapel=' . $mapelB . '&fase=E');
checkNip('Guru 1 blocked from pulling unassigned Mapel B context -> 403', $crossMapel['code'] === 403);

$validCurr = apiNip('guru1', 'GET', "/ai/intelligence-prompt/curriculum-context?id_mapel={$mapelA}&fase=E&id_proyek={$proyekId}");
checkNip('Guru 1 pulls CP + TP/ATP + Prota + Promes from isolated project -> 200',
    $validCurr['code'] === 200
    && !empty($validCurr['json']['data']['cp_list'])
    && count($validCurr['json']['data']['project_context']['tp_list'] ?? []) === 1
    && str_contains((string)($validCurr['json']['data']['project_context']['prota_summary'] ?? ''), '72 JP'));

// 4. Generate Prompts for External Platforms (Canva & CapCut) + Rubric 100 + Privacy Guard
$privacyCheck = apiNip('guru1', 'POST', '/ai/intelligence-prompt/generate', [
    'mode' => 'template',
    'target_platform' => 'omni_llm',
    'id_mapel' => $mapelA,
    'topic' => 'Lampiran slip payroll guru dan catatan bk rahasia siswa',
]);
checkNip('Privacy guardrail rejects Payroll / BK Rahasia prompt input -> 422', $privacyCheck['code'] === 422);

$genCanva = apiNip('guru1', 'POST', '/ai/intelligence-prompt/generate', [
    'mode' => 'template',
    'target_platform' => 'canva',
    'blueprint_code' => 'BP-TEST-' . $marker,
    'category' => 'slide_presentasi',
    'output_artifact_type' => 'Slide Presentasi Canva',
    'id_mapel' => $mapelA,
    'fase' => 'E',
    'tingkat' => 'X',
    'id_proyek' => $proyekId,
    'id_cp' => $cpId,
    'topic' => 'Hukum II Newton pada Bidang Miring',
    'target_length' => '10 slide visual interaktif',
]);
$canvaData = $genCanva['json']['data'] ?? [];
$promptId = (int)($canvaData['prompt_id'] ?? 0);
checkNip('Generate Canva prompt with CP/TP/Prota/Promes -> 201, 0 credit, 9 sections, score >= 85',
    $genCanva['code'] === 201
    && $promptId > 0
    && ($canvaData['credits_used'] ?? -1) === 0
    && count($canvaData['sections'] ?? []) === 9
    && str_contains((string)($canvaData['platform_prompt'] ?? ''), 'CANVA MAGIC DESIGN')
    && str_contains((string)($canvaData['platform_prompt'] ?? ''), 'TP.FIS.1')
    && (int)($canvaData['evaluation']['total_score'] ?? 0) >= 85,
    $genCanva['body']
);

$genCapcut = apiNip('guru1', 'POST', '/ai/intelligence-prompt/generate', [
    'mode' => 'template',
    'target_platform' => 'capcut',
    'category' => 'video_tutorial',
    'id_mapel' => $mapelA,
    'fase' => 'E',
    'tingkat' => 'X',
    'id_proyek' => $proyekId,
    'topic' => 'Demonstrasi Percobaan Hukum II Newton',
    'target_length' => 'Video tutorial 3 menit',
]);
checkNip('Generate CapCut video tutorial storyboard prompt -> 201',
    $genCapcut['code'] === 201
    && str_contains((string)($genCapcut['json']['data']['platform_prompt'] ?? ''), 'CAPCUT AI SCRIPT & STORYBOARD'));

// 5. Re-evaluate & Versioned Optimization (v1 -> v2)
$reEval = apiNip('guru1', 'POST', '/ai/intelligence-prompt/evaluate', [
    'target_platform' => 'canva',
    'platform_prompt' => $canvaData['platform_prompt'] ?? '',
    'sections' => $canvaData['sections'] ?? [],
    'context_snapshot' => $canvaData['context_snapshot'] ?? [],
]);
checkNip('Re-evaluate edited prompt -> 200 with 7 criteria explanations',
    $reEval['code'] === 200 && count($reEval['json']['data']['criteria'] ?? []) === 7);

$opt = apiNip('guru1', 'POST', '/ai/intelligence-prompt/optimize', [
    'prompt_id' => $promptId,
    'mode' => 'template',
    'feedback' => 'Tambahkan simulasi diskusi kelompok 4 orang pada slide ke-7',
]);
checkNip('Optimize prompt creates v2 without overwriting v1 -> 200',
    $opt['code'] === 200
    && (int)($opt['json']['data']['version_number'] ?? 0) === 2
    && (int)($opt['json']['data']['previous_version'] ?? 0) === 1);

$detail = apiNip('guru1', 'GET', '/ai/intelligence-prompt/detail?id=' . $promptId);
checkNip('Detail endpoint returns both v2 and v1 history -> 200',
    $detail['code'] === 200 && count($detail['json']['data']['versions'] ?? []) === 2);

// 6. Cross-Teacher Isolation & Human Approval for School Blueprint
$crossUserDetail = apiNip('guru2', 'GET', '/ai/intelligence-prompt/detail?id=' . $promptId);
checkNip('Guru 2 cannot read Guru 1 private prompt -> 403', $crossUserDetail['code'] === 403);

$reqAppr = apiNip('guru1', 'POST', '/ai/intelligence-prompt/request-approval', ['prompt_id' => $promptId]);
$approvalId = (int)($reqAppr['json']['data']['approval_id'] ?? 0);
checkNip('Guru 1 submits prompt for School Blueprint approval -> 200', $reqAppr['code'] === 200 && $approvalId > 0);

$selfApprove = apiNip('guru1', 'POST', '/ai/intelligence-prompt/review-approval', [
    'approval_id' => $approvalId,
    'decision' => 'approved',
]);
checkNip('Guru 1 cannot self-approve School Blueprint -> 403', $selfApprove['code'] === 403);

$adminApprove = apiNip('admin', 'POST', '/ai/intelligence-prompt/review-approval', [
    'approval_id' => $approvalId,
    'decision' => 'approved',
    'review_note' => 'Sangat baik, dijadikan standar MGMP Fisika sekolah.',
]);
checkNip('School Admin approves & publishes School Blueprint -> 200',
    $adminApprove['code'] === 200 && !empty($adminApprove['json']['data']['blueprint_code']));

$guru2Boot = apiNip('guru2', 'GET', '/ai/intelligence-prompt/bootstrap');
$schoolBps = array_values(array_filter(
    $guru2Boot['json']['data']['blueprints'] ?? [],
    static fn($b) => ($b['scope'] ?? '') === 'SCHOOL' && ($b['blueprint_code'] ?? '') === ('SCH-BP-' . $promptId)
));
checkNip('Approved School Blueprint is now reusable across teachers in same tenant', count($schoolBps) === 1);

// Execute cleanup explicitly and verify zero residual test rows
$cleanup();
$residualPrompts = (int)$pdo->query("SELECT COUNT(*) FROM nos_prompt_items WHERE title LIKE " . $pdo->quote('%' . $marker . '%') . " OR user_id IN (" . implode(',', array_map('intval', $created['users'])) . ")")->fetchColumn();
$residualGlobalBp = (int)$master->query("SELECT COUNT(*) FROM saas_prompt_global_blueprints WHERE blueprint_code LIKE " . $master->quote('%' . $marker . '%'))->fetchColumn();
checkNip('Zero leftover test rows in tenant & master databases', $residualPrompts === 0 && $residualGlobalBp === 0, "tenant={$residualPrompts}, master={$residualGlobalBp}");

if ($fails > 0) {
    echo "\nFAILED: {$fails} check(s) failed.\n";
    exit(1);
}
echo "\nALL NOS INTELLIGENCE PROMPT E2E CHECKS PASSED!\n";
