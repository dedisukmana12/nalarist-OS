<?php
/**
 * Batch 13 pipeline navigation, settings hub, onboarding and AI white-label regression.
 * Run: php tests/test_modern_batch13_ux_settings_whitelabel_e2e.php
 */
$domain = getenv('NOS_TEST_HOST') ?: 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B13' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$fails = 0; $cookies = []; $tokens = [];
$created = ['user' => [], 'guru' => [], 'jabatan' => [], 'file' => []];
$settingBefore = null; $metaBefore = null; $savedSetting = null; $savedMeta = null; $originalFiles = []; $uploadedFiles = [];

function requestB13(string $role, string $method, string $path, ?array $body = null, array $files = [], bool $withCsrf = true): array
{
    global $domain, $cookies, $tokens;
    if (!isset($cookies[$role])) $cookies[$role] = sys_get_temp_dir() . '/nos_b13_' . $role . '_' . getmypid() . '.txt';
    $headers = ['Accept: application/json'];
    if (($body !== null || $files) && $withCsrf && isset($tokens[$role]) && $tokens[$role] !== '') $headers[] = 'X-CSRF-TOKEN: ' . $tokens[$role];
    $ch = curl_init('https://' . $domain . $path);
    $options = [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 120];
    if ($body !== null && !$files) { $options[CURLOPT_POSTFIELDS] = json_encode($body); $headers[] = 'Content-Type: application/json'; }
    elseif ($files) { $options[CURLOPT_POSTFIELDS] = array_merge($body ?? [], $files); }
    $options[CURLOPT_HTTPHEADER] = $headers; curl_setopt_array($ch, $options); $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE); $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE); curl_close($ch);
    $headersRaw = substr((string)$response, 0, $headerSize); $text = substr((string)$response, $headerSize); $json = json_decode($text, true);
    if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $status, 'headers' => $headersRaw, 'body' => $text, 'json' => $json, 'type' => $type];
}
function apiB13(string $role, string $method, string $path, ?array $body = null, array $files = [], bool $withCsrf = true): array { return requestB13($role, $method, '/api/v1' . $path, $body, $files, $withCsrf); }
function checkB13(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n"; if (!$ok) $fails++; }
function loginB13(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_b13_' . $role . '_' . getmypid() . '.txt'; $tokens[$role] = '';
    $auth = requestB13($role, 'GET', '/auth'); preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match); $tokens[$role] = $match[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login'); curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]); curl_exec($ch); curl_close($ch);
    $boot = apiB13($role, 'GET', '/bootstrap'); checkB13("$role login/bootstrap -> 200", $boot['code'] === 200, 'HTTP ' . $boot['code']);
}
function seedUserB13(string $suffix, string $group): array
{
    global $pdo, $marker, $created; $identity = strtolower($marker . '_' . $suffix); $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES (?,?,?,?,?,1,?,?,?)')->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Batch13', $suffix, '081234567890']);
    $userId = (int)$pdo->lastInsertId(); $created['user'][] = $userId; $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn(); $pdo->prepare('INSERT INTO users_groups (user_id,group_id) VALUES (?,?)')->execute([$userId, $groupId]); return [$identity, $password, $userId];
}
function seedGuruB13(string $suffix, int $position): array
{
    global $pdo, $marker, $created, $tp, $smt; [$identity, $password, $userId] = seedUserB13($suffix, 'guru');
    $pdo->prepare('INSERT INTO master_guru (id_user,nip,nama_guru,username,no_hp,status_aktif) VALUES (?,?,?,?,?,?)')->execute([$userId, substr($marker . $suffix, 0, 30), $marker . ' ' . $suffix, $identity, '081234567890', '1']);
    $guruId = (int)$pdo->lastInsertId(); $created['guru'][] = $guruId; $assignment = bin2hex(random_bytes(16));
    $pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru,id_guru,id_jabatan,id_kelas,id_tp,id_smt) VALUES (?,?,?,0,?,?)')->execute([$assignment, $guruId, $position, $tp, $smt]); $created['jabatan'][] = $assignment;
    return [$identity, $password, $userId, $guruId];
}
function tempFileB13(string $prefix, string $content): string { $path = tempnam(sys_get_temp_dir(), $prefix); file_put_contents($path, $content); return $path; }
function noLegacyAiBranding(string $text): bool { return stripos($text, 'mantahost') === false && stripos($text, 'api.mantahost.com') === false && stripos($text, 'gpt-5-6-terra') === false && stripos($text, 'gpt-6-luna') === false; }

$cleanup = static function () use (&$created, &$cookies, &$settingBefore, &$metaBefore, &$originalFiles, &$uploadedFiles, $pdo): void {
    if ($settingBefore) {
        $fields = array_keys($settingBefore); $set = implode(',', array_map(static function ($field) { return "`$field`=?"; }, $fields));
        $pdo->prepare("UPDATE setting SET $set WHERE id_setting=?")->execute([...array_values($settingBefore), $settingBefore['id_setting']]);
        if ($metaBefore) {
            $columns = implode(',', array_map(static function ($field) { return "`$field`"; }, array_keys($metaBefore)));
            $placeholders = implode(',', array_fill(0, count($metaBefore), '?'));
            $pdo->prepare("REPLACE INTO school_settings_meta ($columns) VALUES ($placeholders)")->execute(array_values($metaBefore));
        } else {
            $pdo->prepare('DELETE FROM school_settings_meta WHERE id_setting=?')->execute([$settingBefore['id_setting']]);
        }
    }
    foreach ($uploadedFiles as $file) if (is_file($file)) @unlink($file);
    foreach ($originalFiles as $backup) {
        if (!empty($backup['path']) && !empty($backup['backup']) && is_file($backup['backup'])) {
            if (!is_dir(dirname(__DIR__ . '/' . $backup['path']))) @mkdir(dirname(__DIR__ . '/' . $backup['path']), 0775, true);
            @copy($backup['backup'], __DIR__ . '/' . $backup['path']);
        }
    }
    foreach ($originalFiles as $backup) if (!empty($backup['backup']) && is_file($backup['backup'])) @unlink($backup['backup']);
    foreach ($created['jabatan'] as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru=?')->execute([$id]);
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([$id]);
    foreach ($created['user'] as $id) { $pdo->exec('DELETE FROM users_groups WHERE user_id=' . (int)$id); $pdo->exec('DELETE FROM log WHERE id_user=' . (int)$id); $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]); }
    foreach ($created['file'] as $file) if (is_file($file)) @unlink($file);
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 13 UX, Settings & AI White-Label Regression ==\n";
checkB13('Anonymous settings profile -> 401', apiB13('anon', 'GET', '/settings/profile')['code'] === 401);
checkB13('Anonymous onboarding status -> 401', apiB13('anon', 'GET', '/settings/onboarding-status')['code'] === 401);

[$kepsekIdentity, $kepsekPassword, $kepsekUser] = seedGuruB13('kepsek', 1);
[$guruIdentity, $guruPassword, $guruUser] = seedGuruB13('guru', 5);
loginB13('admin', 'admin', 'admin123'); loginB13('kepsek', $kepsekIdentity, $kepsekPassword); loginB13('guru', $guruIdentity, $guruPassword);
$adminBoot = apiB13('admin', 'GET', '/bootstrap')['json']['data']['user']['permissions'] ?? [];
$kepsekBoot = apiB13('kepsek', 'GET', '/bootstrap')['json']['data']['user']['permissions'] ?? [];
$guruBoot = apiB13('guru', 'GET', '/bootstrap')['json']['data']['user']['permissions'] ?? [];
checkB13('Admin bootstrap grants settings view/manage', ($adminBoot['settings']['view'] ?? false) && ($adminBoot['settings']['manage'] ?? false));
checkB13('Kepsek bootstrap grants settings view/manage', ($kepsekBoot['settings']['view'] ?? false) && ($kepsekBoot['settings']['manage'] ?? false));
checkB13('Regular guru bootstrap denies settings', !($guruBoot['settings']['view'] ?? true) && !($guruBoot['settings']['manage'] ?? true));

$profile = apiB13('admin', 'GET', '/settings/profile');
checkB13('Admin loads school profile and options', $profile['code'] === 200 && isset($profile['json']['data']['jenjang_options'], $profile['json']['data']['naungan_options']) && array_key_exists('logo_url', $profile['json']['data'] ?? []), $profile['body']);
$settingBefore = $pdo->query('SELECT * FROM setting ORDER BY id_setting LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$metaBefore = $pdo->query('SELECT * FROM school_settings_meta WHERE id_setting=' . (int)$settingBefore['id_setting'])->fetch(PDO::FETCH_ASSOC) ?: null;
foreach (['logo_kiri' => $settingBefore['logo_kiri'] ?? '', 'kop_surat' => $metaBefore['kop_surat'] ?? '', 'stempel' => $metaBefore['stempel'] ?? ''] as $column => $path) {
    if ($path && strpos($path, '..') === false && strpos($path, 'uploads/') === 0 && is_file(__DIR__ . '/../' . $path)) {
        $backup = tempnam(sys_get_temp_dir(), 'b13_original_'); copy(__DIR__ . '/../' . $path, $backup); $originalFiles[$column] = ['path' => $path, 'backup' => $backup];
    }
}
checkB13('Kepsek loads school profile', apiB13('kepsek', 'GET', '/settings/profile')['code'] === 200);
checkB13('Regular guru cannot read settings', apiB13('guru', 'GET', '/settings/profile')['code'] === 403);
checkB13('Regular guru cannot save settings', apiB13('guru', 'POST', '/settings/profile/save', ['sekolah' => 'Forbidden'])['code'] === 403);
checkB13('Settings save rejects missing CSRF', apiB13('admin', 'POST', '/settings/profile/save', ['sekolah' => 'No CSRF'], [], false)['code'] === 403);
checkB13('Settings save validates required identity', apiB13('admin', 'POST', '/settings/profile/save', ['sekolah' => '', 'jenjang_label' => '', 'naungan' => '', 'kepsek' => ''])['code'] === 422);
checkB13('Settings profile rejects non-GET method', apiB13('admin', 'POST', '/settings/profile', [])['code'] === 405);

$profileBody = [
    'kode_sekolah' => substr($marker, 0, 10), 'sekolah' => 'Sekolah Uji Batch 13', 'nama_aplikasi' => 'NOS Batch 13',
    'jenjang_label' => 'SMA/MA', 'naungan' => 'Kemenag', 'npsn' => '1234567890', 'nss' => '2010123456789',
    'alamat' => 'Jl. Pendidikan No. 13', 'desa' => 'Sukamaju', 'kecamatan' => 'Cibodas', 'kabupaten' => 'Tangerang',
    'kota' => 'Tangerang', 'provinsi' => 'Banten', 'kode_pos' => '15138', 'telp' => '02112345678',
    'email' => 'school@example.com', 'web' => 'https://school.example.com', 'kepsek' => 'Kepala Sekolah B13',
    'nip' => '198001012010011001', 'kota_rapor' => 'Tangerang', 'tanggal_rapor' => date('Y-m-d'),
];
$invalidWeb = $profileBody; $invalidWeb['web'] = 'sekolah.example.com';
checkB13('Settings save requires absolute http/https website', apiB13('admin', 'POST', '/settings/profile/save', $invalidWeb)['code'] === 422);
$png = tempFileB13('b13logo', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')); $created['file'][] = $png;
$save = apiB13('admin', 'POST', '/settings/profile/save', $profileBody, ['logo' => new CURLFile($png, 'image/png', 'logo.png')]);
$savedSetting = $pdo->query('SELECT * FROM setting ORDER BY id_setting LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$savedMeta = $pdo->query('SELECT * FROM school_settings_meta WHERE id_setting=' . (int)$savedSetting['id_setting'])->fetch(PDO::FETCH_ASSOC);
$logoPath = $savedSetting['logo_kiri'] ?? '';
if ($logoPath && strpos($logoPath, '..') === false && strpos($logoPath, 'uploads/') === 0) $uploadedFiles[] = __DIR__ . '/../' . $logoPath;
checkB13('Admin saves identity, letterhead metadata and validated logo', $save['code'] === 200 && ($savedSetting['sekolah'] ?? '') === $profileBody['sekolah'] && ($savedSetting['jenjang'] ?? 0) === 4 && ($savedMeta['jenjang_label'] ?? '') === 'SMA/MA' && ($savedMeta['naungan'] ?? '') === 'Kemenag' && ($savedMeta['tanggal_rapor'] ?? '') === $profileBody['tanggal_rapor'] && $logoPath && is_file(__DIR__ . '/../' . $logoPath), $save['body']);
checkB13('Saved profile projects safe logo URL', (bool)preg_match('~uploads/(?:portal/)?tenants/~', $save['json']['data']['logo_url'] ?? ''));
checkB13('Kepsek can save school profile', apiB13('kepsek', 'POST', '/settings/profile/save', $profileBody)['code'] === 200);

$badFile = tempFileB13('b13bad', 'This is not a PNG image'); $created['file'][] = $badFile;
$badUpload = apiB13('admin', 'POST', '/settings/profile/save', $profileBody, ['logo' => new CURLFile($badFile, 'image/png', 'fake.png')]);
checkB13('Settings upload rejects mismatched MIME and extension', $badUpload['code'] === 422, $badUpload['body']);

$onboarding = apiB13('admin', 'GET', '/settings/onboarding-status');
$onboardingData = $onboarding['json']['data'] ?? [];
checkB13('Onboarding evaluator returns five real-data steps', $onboarding['code'] === 200 && count($onboardingData['steps'] ?? []) === 5 && (int)($onboardingData['total'] ?? 0) === 5 && isset($onboardingData['counts']['mapel'], $onboardingData['counts']['guru'], $onboardingData['counts']['kelas'], $onboardingData['counts']['siswa']), $onboarding['body']);
checkB13('Onboarding percentage matches completed steps', (int)($onboardingData['percent'] ?? -1) === (int)round((int)($onboardingData['completed'] ?? 0) / 5 * 100));
$profileStep = null; foreach ($onboardingData['steps'] ?? [] as $step) if ($step['key'] === 'profile') $profileStep = $step;
checkB13('Completed school identity marks profile step complete', $profileStep && $profileStep['completed'] === true);
$pdo->prepare('UPDATE setting SET sekolah=? WHERE id_setting=?')->execute(['', $settingBefore['id_setting']]);
$incomplete = apiB13('admin', 'GET', '/settings/onboarding-status'); $incompleteProfile = null; foreach ($incomplete['json']['data']['steps'] ?? [] as $step) if ($step['key'] === 'profile') $incompleteProfile = $step;
checkB13('Onboarding evaluator detects incomplete profile from database', $incomplete['code'] === 200 && $incompleteProfile && $incompleteProfile['completed'] === false);
if ($savedSetting) { $fields = array_keys($savedSetting); $set = implode(',', array_map(static function ($field) { return "`$field`=?"; }, $fields)); $pdo->prepare("UPDATE setting SET $set WHERE id_setting=?")->execute([...array_values($savedSetting), $savedSetting['id_setting']]); }
if ($savedMeta) { $columns = implode(',', array_map(static function ($field) { return "`$field`"; }, array_keys($savedMeta))); $placeholders = implode(',', array_fill(0, count($savedMeta), '?')); $pdo->prepare("REPLACE INTO school_settings_meta ($columns) VALUES ($placeholders)")->execute(array_values($savedMeta)); }

$spa = requestB13('admin', 'GET', '/app/pengaturan');
checkB13('Settings Hub SPA route is served', $spa['code'] === 200 && strpos($spa['body'], 'id="root"') !== false);

$overview = apiB13('admin', 'GET', '/ai/studio/overview');
checkB13('AI Studio overview is white-labeled', $overview['code'] === 200 && noLegacyAiBranding($overview['body']) && strpos($overview['body'], 'NOS AI Engine') !== false, substr($overview['body'], 0, 400));
$settings = apiB13('admin', 'GET', '/ai/settings'); $settingsData = $settings['json']['data'] ?? [];
checkB13('AI settings API is white-labeled and redacts managed endpoint/key', $settings['code'] === 200 && noLegacyAiBranding($settings['body']) && ($settingsData['engine_label'] ?? '') === 'NOS AI Engine' && !isset($settingsData['presets']['mantahost']) && isset($settingsData['presets']['nos_managed'], $settingsData['presets']['openai'], $settingsData['presets']['gemini'], $settingsData['presets']['deepseek'], $settingsData['presets']['groq'], $settingsData['presets']['openrouter'], $settingsData['presets']['custom']), substr($settings['body'], 0, 500));
if (($settingsData['mode'] ?? '') === 'managed') {
    checkB13('Managed AI uses NOS provider id and friendly model label', ($settingsData['provider'] ?? '') === 'nos_managed' && ($settingsData['api_url'] ?? 'x') === '' && ($settingsData['masked_api_key'] ?? 'x') === '' && in_array($settingsData['model'] ?? '', ['NOS Flash AI', 'NOS Pro AI'], true));
}
$sessions = apiB13('admin', 'GET', '/ai/chat/sessions');
checkB13('AI chat session projection is white-labeled', $sessions['code'] === 200 && noLegacyAiBranding($sessions['body']) && strpos($sessions['body'], 'NOS AI Engine') !== false, substr($sessions['body'], 0, 400));

define('BASEPATH', __DIR__ . '/../system/');
require_once __DIR__ . '/../application/libraries/Nos_ai_branding.php';
$projected = Nos_ai_branding::project(['provider' => 'mantahost', 'model' => 'gpt-6-luna', 'message' => 'https://api.mantahost.com/v1', 'usage_logs' => [['provider' => 'NOS Managed AI Cloud (Rekomendasi)', 'model' => 'NOS Flash AI']]]);
$projectedJson = json_encode($projected);
checkB13('Branding helper maps legacy provider/model/endpoint safely', ($projected['provider'] ?? '') === 'nos_managed' && ($projected['model'] ?? '') === 'NOS Pro AI' && noLegacyAiBranding($projectedJson));
checkB13('Branding helper preserves friendly display labels', ($projected['usage_logs'][0]['provider'] ?? '') === 'NOS Managed AI Cloud (Rekomendasi)' && ($projected['usage_logs'][0]['model'] ?? '') === 'NOS Flash AI');

$shellSource = file_get_contents(__DIR__ . '/../frontend/src/app/AppShell.tsx');
$navigationSource = file_get_contents(__DIR__ . '/../frontend/src/app/navigation.ts');
$settingsSource = file_get_contents(__DIR__ . '/../frontend/src/features/settings/SettingsHubPage.tsx');
$dashboardSource = file_get_contents(__DIR__ . '/../frontend/src/features/eksekutif/ExecutiveDashboardPage.tsx');
$pipelineLabels = ['Persiapan & Master', 'KBM & Operasional Harian', 'Evaluasi & Pelaporan', 'Keuangan & Tata Kelola', 'Pimpinan & Pengaturan'];
$pipelineOk = true; foreach ($pipelineLabels as $label) $pipelineOk = $pipelineOk && strpos($navigationSource, $label) !== false;
checkB13('Sidebar defines all five school-pipeline groups', $pipelineOk);
checkB13('App Shell implements Ctrl+K quick search and nine-dot launcher', strpos($shellSource, "event.key.toLowerCase() === 'k'") !== false && strpos($shellSource, '<LayoutGrid') !== false && strpos($shellSource, 'CommandPalette') !== false);
checkB13('Settings Hub implements profile, wizard and shortcut tabs', strpos($settingsSource, 'Setup Wizard 5 Langkah') !== false && strpos($settingsSource, 'Shortcut & Panduan') !== false && strpos($settingsSource, 'Panduan 2 Menit') !== false);
checkB13('Executive dashboard mounts onboarding banner', strpos($dashboardSource, '<OnboardingBanner') !== false);

$frontendSource = ''; foreach (array_merge(glob(__DIR__ . '/../frontend/src/*.ts') ?: [], glob(__DIR__ . '/../frontend/src/**/*.ts') ?: [], glob(__DIR__ . '/../frontend/src/**/*.tsx') ?: []) as $file) $frontendSource .= file_get_contents($file);
checkB13('Modern frontend contains no legacy AI brand or model strings', noLegacyAiBranding($frontendSource));
$builtSource = ''; foreach (glob(__DIR__ . '/../app/assets/*.js') ?: [] as $file) $builtSource .= file_get_contents($file);
checkB13('Production bundle contains no legacy AI brand or model strings', noLegacyAiBranding($builtSource));
$builtUiOk = strpos($builtSource, 'Persiapan & Master') !== false && strpos($builtSource, 'Pimpinan & Pengaturan') !== false && strpos($builtSource, 'NOS AI Engine') !== false && strpos($builtSource, 'Setup Wizard 5 Langkah') !== false;
checkB13('Production bundle includes Batch 13 navigation, settings and NOS AI UI', $builtUiOk);

echo $fails === 0 ? "\n== BATCH 13 UX, SETTINGS & WHITE-LABEL E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
