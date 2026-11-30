<?php
/**
 * Batch 14 multi-jenjang, smart import, narrative report, PKL and supervisor package regression.
 * Run: php tests/test_modern_batch14_multijenjang_smartimport_e2e.php
 */
define('BASEPATH', __DIR__ . '/../system/');
require_once __DIR__ . '/../application/libraries/SimpleXlsxWriter.php';
$domain = getenv('NOS_TEST_HOST') ?: 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B14' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$fails = 0; $cookies = []; $tokens = [];
$created = ['user' => [], 'guru' => [], 'student' => [], 'class' => [], 'file' => [], 'narasi' => [], 'pkl' => [], 'dokumen' => []];
$settingBefore = null; $metaBefore = null; $featuresBefore = [];

function requestB14(string $role, string $method, string $path, ?array $body = null, array $files = [], bool $withCsrf = true): array
{
    global $domain, $cookies, $tokens;
    if (!isset($cookies[$role])) $cookies[$role] = sys_get_temp_dir() . '/nos_b14_' . $role . '_' . getmypid() . '.txt';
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
function apiB14(string $role, string $method, string $path, ?array $body = null, array $files = [], bool $withCsrf = true): array { return requestB14($role, $method, '/api/v1' . $path, $body, $files, $withCsrf); }
function checkB14(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n"; if (!$ok) $fails++; }
function loginB14(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_b14_' . $role . '_' . getmypid() . '.txt'; $tokens[$role] = '';
    $auth = requestB14($role, 'GET', '/auth'); preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match); $tokens[$role] = $match[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login'); curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]); curl_exec($ch); curl_close($ch);
    $boot = apiB14($role, 'GET', '/bootstrap'); checkB14("$role login/bootstrap -> 200", $boot['code'] === 200, 'HTTP ' . $boot['code']);
}
function seedUserB14(string $suffix, string $group): array
{
    global $pdo, $marker, $created; $identity = strtolower($marker . '_' . $suffix); $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES (?,?,?,?,?,1,?,?,?)')->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Batch14', $suffix, '081234567890']);
    $userId = (int)$pdo->lastInsertId(); $created['user'][] = $userId; $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn(); $pdo->prepare('INSERT INTO users_groups (user_id,group_id) VALUES (?,?)')->execute([$userId, $groupId]); return [$identity, $password, $userId];
}
function seedClassB14(string $suffix): int
{
    global $pdo, $marker, $created, $tp, $smt; $level = (int)$pdo->query('SELECT id_level FROM level_kelas ORDER BY id_level LIMIT 1')->fetchColumn(); $name = substr($marker . $suffix, 0, 30);
    $pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES (?,?,?,?,?,?,?)')->execute([$tp, $smt, $name, $name, $level, null, '1']); $id = (int)$pdo->lastInsertId(); $created['class'][] = $id; return $id;
}
function seedStudentB14(string $suffix, int $classId): int
{
    global $pdo, $marker, $created, $tp, $smt; $nisn = (string)random_int(1000000000, 2147483647); $nis = substr($marker . $suffix, 0, 20); $username = strtolower($marker . '_' . $suffix);
    $pdo->prepare('INSERT INTO master_siswa (nisn,nis,nama,username,password,kelas_awal,nik,warga_negara,uid,nohp_ayah) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([$nisn, $nis, $marker . ' ' . $suffix, $username, password_hash(bin2hex(random_bytes(10)), PASSWORD_DEFAULT), 1, substr($marker . $suffix, 0, 16), 'Indonesia', $username, '081234567891']);
    $id = (int)$pdo->lastInsertId(); $created['student'][] = $id; $max = (int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa),0) FROM kelas_siswa')->fetchColumn(); $pdo->prepare('INSERT INTO kelas_siswa (id_kelas_siswa,id_tp,id_smt,id_siswa,id_kelas) VALUES (?,?,?,?,?)')->execute([$max + 1, $tp, $smt, $id, $classId]); $pdo->prepare('INSERT INTO buku_induk (id_siswa,uid,status) VALUES (?,?,1)')->execute([$id, $username]); return $id;
}
function tempFileB14(string $prefix, string $content): string { $path = tempnam(sys_get_temp_dir(), $prefix); file_put_contents($path, $content); return $path; }
function replaceRowB14(string $table, array $row): void { global $pdo; $columns = implode(',', array_map(static function ($field) { return "`$field`"; }, array_keys($row))); $placeholders = implode(',', array_fill(0, count($row), '?')); $pdo->prepare("REPLACE INTO $table ($columns) VALUES ($placeholders)")->execute(array_values($row)); }
function setProfileB14(string $code, string $network, string $label): array
{
    $current = apiB14('admin', 'GET', '/settings/profile'); $body = $current['json']['data'] ?? [];
    $body['jenjang_code'] = $code; $body['network_preset'] = $network; $body['jenjang_label'] = $label; $body['naungan'] = $body['naungan'] ?: 'Kemenag'; $body['sekolah'] = $body['sekolah'] ?: 'Sekolah Uji B14'; $body['kepsek'] = $body['kepsek'] ?: 'Kepala Sekolah B14';
    return apiB14('admin', 'POST', '/settings/profile/save', $body);
}

$cleanup = static function () use (&$created, &$cookies, &$settingBefore, &$metaBefore, &$featuresBefore, $pdo): void {
    foreach ($created['narasi'] as $id) { foreach ($pdo->query("SELECT file_path FROM rapor_narasi_lampiran WHERE rapor_id=$id")->fetchAll(PDO::FETCH_COLUMN) as $file) if ($file && is_file(__DIR__ . '/../' . $file)) @unlink(__DIR__ . '/../' . $file); $pdo->exec("DELETE FROM rapor_narasi_item WHERE rapor_id=$id"); $pdo->exec("DELETE FROM rapor_narasi_lampiran WHERE rapor_id=$id"); $pdo->exec("DELETE FROM rapor_narasi WHERE id=$id"); }
    foreach ($created['pkl'] as $id) { $pdo->exec("DELETE FROM smk_pkl_grade WHERE placement_id=$id"); $pdo->exec("DELETE FROM smk_pkl_placement WHERE id=$id"); }
    foreach ($created['dokumen'] as $id) { $pdo->exec("DELETE FROM kurikulum_bab_narasi WHERE dokumen_id=$id"); $pdo->exec("DELETE FROM kurikulum_dokumen WHERE id=$id"); }
    foreach ($created['student'] as $id) { $pdo->exec("DELETE FROM parent_siswa WHERE id_siswa=$id"); $pdo->exec("DELETE FROM kelas_siswa WHERE id_siswa=$id"); $pdo->exec("DELETE FROM buku_induk WHERE id_siswa=$id"); $pdo->exec("DELETE FROM master_siswa WHERE id_siswa=$id"); }
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([$id]);
    foreach ($created['class'] as $id) { $pdo->exec("DELETE FROM jabatan_guru WHERE id_kelas=$id"); $pdo->exec("DELETE FROM master_kelas WHERE id_kelas=$id"); }
    foreach ($created['user'] as $id) { $pdo->exec("DELETE FROM users_groups WHERE user_id=$id"); $pdo->exec("DELETE FROM parent_siswa WHERE user_id=$id"); $pdo->exec("DELETE FROM log WHERE id_user=$id"); $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]); }
    if ($settingBefore) { $fields = array_keys($settingBefore); $set = implode(',', array_map(static function ($field) { return "`$field`=?"; }, $fields)); $pdo->prepare("UPDATE setting SET $set WHERE id_setting=?")->execute([...array_values($settingBefore), $settingBefore['id_setting']]); }
    if ($settingBefore) { if ($metaBefore) replaceRowB14('school_settings_meta', $metaBefore); else $pdo->prepare('DELETE FROM school_settings_meta WHERE id_setting=?')->execute([$settingBefore['id_setting']]); }
    $pdo->exec('DELETE FROM school_feature_overrides'); foreach ($featuresBefore as $row) replaceRowB14('school_feature_overrides', $row);
    foreach ($created['file'] as $file) if (is_file($file)) @unlink($file);
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 14 Multi-Jenjang & Smart Import Regression ==\n";
checkB14('Anonymous multi-jenjang API -> 401', apiB14('anon', 'GET', '/rapor/narasi')['code'] === 401);
[$guruIdentity, $guruPassword, $guruUser] = seedUserB14('guru', 'guru');
loginB14('admin', 'admin', 'admin123'); loginB14('guru', $guruIdentity, $guruPassword);
$boot = apiB14('admin', 'GET', '/bootstrap'); checkB14('Bootstrap exposes jenjang and network preset', $boot['code'] === 200 && isset($boot['json']['data']['school']['jenjang'], $boot['json']['data']['school']['network_preset'], $boot['json']['data']['school']['terminology']), substr($boot['body'], 0, 300));
$settingBefore = $pdo->query('SELECT * FROM setting ORDER BY id_setting LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$metaBefore = $pdo->query('SELECT * FROM school_settings_meta WHERE id_setting=' . (int)$settingBefore['id_setting'])->fetch(PDO::FETCH_ASSOC) ?: null;
$featuresBefore = $pdo->query('SELECT * FROM school_feature_overrides')->fetchAll(PDO::FETCH_ASSOC);

foreach ([['ma', 'kemenag', 'SMA/MA', 'OSIM', 'MATSAMA', 'RDM', 'PKKM'], ['sma', 'umum', 'SMA/MA', 'OSIS', 'MPLS', 'e-Rapor / Dapodik', 'PKKS'], ['paud', 'jsan', 'PAUD/TK/RA', 'Kegiatan Siswa', 'MPLS', 'e-Rapor / Dapodik', 'PKKS'], ['smk', 'kemenag', 'SMK/MAK', 'OSIM', 'MATSAMA', 'RDM', 'PKKM'], ['bimbel', 'yayasan', 'Bimbel', 'Kegiatan Siswa', 'Orientasi Peserta', 'Laporan Tryout & Progress', 'PKKS']] as [$code, $network, $label, $org, $orientation, $report, $supervision]) {
    $saved = setProfileB14($code, $network, $label); $profile = $saved['json']['data'] ?? [];
    checkB14("Jenjang $code produces accurate terminology", $saved['code'] === 200 && ($profile['jenjang_code'] ?? '') === $code && ($profile['network_preset'] ?? '') === $network && ($profile['terminology']['student_organization'] ?? '') === $org && ($profile['terminology']['orientation'] ?? '') === $orientation && ($profile['terminology']['report_export'] ?? '') === $report && ($profile['terminology']['supervision'] ?? '') === $supervision, $saved['body']);
}
checkB14('Non-admin cannot change school profile', apiB14('guru', 'POST', '/settings/profile/save', ['sekolah' => 'Forbidden'])['code'] === 403);

setProfileB14('paud', 'jsan', 'PAUD/TK/RA');
$preset = apiB14('admin', 'POST', '/settings/feature-preset', ['jenjang_code' => 'paud', 'network_preset' => 'jsan']);
$bootAfterPreset = apiB14('admin', 'GET', '/bootstrap')['json']['data'] ?? [];
checkB14('PAUD preset disables CBT and enables narrative mode', $preset['code'] === 200 && ($bootAfterPreset['tenant']['features']['cbt'] ?? true) === false && ($bootAfterPreset['tenant']['features']['narasi'] ?? false) === true, $preset['body']);

$classId = seedClassB14('Fixture'); $studentId = seedStudentB14('Fixture', $classId);
$png = tempFileB14('b14narasi', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')); $created['file'][] = $png;
$narasiBody = ['id' => 0, 'id_siswa' => $studentId, 'status' => 'final', 'tanggal' => date('Y-m-d'), 'refleksi_ortu' => 'Anak senang belajar di rumah.', 'catatan_guru' => 'Observasi kelas PAUD', 'items[0][domain]' => 'agama_budi_pekerti', 'items[0][status]' => 'sangat_baik', 'items[0][deskripsi]' => 'Membantu teman dan berdoa sebelum belajar.', 'items[1][domain]' => 'jati_diri', 'items[1][status]' => 'berkembang', 'items[1][deskripsi]' => 'Mulai percaya diri saat bercerita.', 'items[2][domain]' => 'literasi_matematika_sains_teknologi_rekayasa_seni', 'items[2][status]' => 'sesuai', 'items[2][deskripsi]' => 'Mengenal warna, angka, dan karya seni.'];
$narasi = apiB14('admin', 'POST', '/rapor/narasi/save', $narasiBody, ['lampiran[]' => new CURLFile($png, 'image/png', 'karya.png')]); $narasiId = (int)($narasi['json']['data']['report']['id'] ?? 0); if ($narasiId) $created['narasi'][] = $narasiId;
checkB14('PAUD narrative report CRUD saves domains and attachment', $narasi['code'] === 201 && $narasiId > 0 && count($narasi['json']['data']['items'] ?? []) === 3 && count($narasi['json']['data']['lampiran'] ?? []) === 1, $narasi['body']);
$print = requestB14('admin', 'GET', '/api/v1/rapor/narasi/print?id=' . $narasiId);
checkB14('PAUD narrative print view is clean HTML', $print['code'] === 200 && stripos($print['body'], 'Rapor Narasi Perkembangan Anak') !== false && stripos($print['body'], 'Budi Pekerti') !== false && stripos($print['body'], '<script') === false, substr($print['body'], 0, 200));
checkB14('Regular guru cannot write PAUD narrative report', apiB14('guru', 'POST', '/rapor/narasi/save', $narasiBody)['code'] === 403);
checkB14('Admin deletes PAUD narrative report', apiB14('admin', 'POST', '/rapor/narasi/delete', ['id' => $narasiId])['code'] === 200); $created['narasi'] = array_values(array_diff($created['narasi'], [$narasiId]));

setProfileB14('smk', 'kemenag', 'SMK/MAK');
$pklBody = ['id' => 0, 'id_siswa' => $studentId, 'perusahaan' => 'Industri B14', 'lokasi' => 'Kawasan Industri', 'bidang' => 'Rekayasa Perangkat Lunak', 'pembimbing_sekolah' => 'Guru B14', 'pembimbing_industri' => 'Pembimbing B14', 'tanggal_mulai' => date('Y-m-d'), 'tanggal_selesai' => date('Y-m-d', strtotime('+30 days')), 'status' => 'berlangsung', 'catatan' => 'Penempatan PKL uji', 'grades' => [['aspek' => 'Disiplin', 'nilai' => 90, 'deskripsi' => 'Sangat disiplin'], ['aspek' => 'Kompetensi Teknis', 'nilai' => 85, 'deskripsi' => 'Menguasai dasar pemrograman']]];
$pkl = apiB14('admin', 'POST', '/kesiswaan/pkl/save', $pklBody); $pklId = (int)($pkl['json']['data']['id'] ?? 0); if ($pklId) $created['pkl'][] = $pklId;
checkB14('SMK PKL placement and grades save correctly', $pkl['code'] === 201 && $pklId > 0 && count($pkl['json']['data']['grades'] ?? []) === 2, $pkl['body']);
checkB14('SMK PKL overview lists placement', apiB14('admin', 'GET', '/kesiswaan/pkl')['code'] === 200);
checkB14('Regular guru cannot manage SMK PKL', apiB14('guru', 'POST', '/kesiswaan/pkl/save', $pklBody)['code'] === 403);
checkB14('Admin deletes SMK PKL placement', apiB14('admin', 'POST', '/kesiswaan/pkl/delete', ['id' => $pklId])['code'] === 200); $created['pkl'] = array_values(array_diff($created['pkl'], [$pklId]));

$docBefore = $pdo->query('SELECT id FROM kurikulum_dokumen WHERE id_tp=' . $tp . ' ORDER BY id DESC LIMIT 1')->fetchColumn();
$package = apiB14('admin', 'GET', '/kurikulum/supervisi-package');
$docAfter = $pdo->query('SELECT id FROM kurikulum_dokumen WHERE id_tp=' . $tp . ' ORDER BY id DESC LIMIT 1')->fetchColumn();
if ($docAfter && (int)$docAfter !== (int)$docBefore) $created['dokumen'][] = (int)$docAfter;
checkB14('Supervisor package aggregates readiness and documents', $package['code'] === 200 && isset($package['json']['data']['readiness'], $package['json']['data']['perangkat_stats'], $package['json']['data']['supervisi']), substr($package['body'], 0, 300));
$packageHtml = requestB14('admin', 'GET', '/api/v1/kurikulum/supervisi-package?format=html');
checkB14('Supervisor package printable HTML is generated', $packageHtml['code'] === 200 && stripos($packageHtml['body'], 'Paket Supervisi Pengawas') !== false && stripos($packageHtml['body'], '<script') === false);
checkB14('Regular guru cannot generate supervisor package', apiB14('guru', 'GET', '/kurikulum/supervisi-package')['code'] === 403);

setProfileB14('sd', 'umum', 'SD/MI');
$excelDate = date('Y-m-d', (40042 - 25569) * 86400);
$csv = "Judul Ekspor Dapodik\nNama,NIPD,NISN,NIK,JK,Tempat Lahir,Tanggal Lahir,Agama,Alamat,Nama Ayah,Nama Ibu,No HP,Rombel Saat Ini,No HP Ayah,No HP Ibu\n" . $marker . " Siswa,DAP" . substr($marker, -5) . ",1234567890,1234567890123456,L,Kota,40042,Islam,Alamat B14,Ayah B14,Ibu B14,812345678901," . $marker . " Rombel,812345678902,812345678903\n";
$csvPath = tempFileB14('b14dapodik', $csv); $created['file'][] = $csvPath;
$preview = apiB14('admin', 'POST', '/master/import/preview', ['entity_type' => 'siswa', 'source_mode' => 'dapodik'], ['file' => new CURLFile($csvPath, 'text/csv', 'dapodik.csv')]);
checkB14('Dapodik preview detects headers and mapping', $preview['code'] === 200 && ($preview['json']['data']['suggested_mapping']['nama'] ?? '') === 'Nama' && ($preview['json']['data']['suggested_mapping']['rombel'] ?? '') === 'Rombel Saat Ini', $preview['body']);
$mapping = json_encode($preview['json']['data']['suggested_mapping'] ?? []);
$dry = apiB14('admin', 'POST', '/master/import/run', ['entity_type' => 'siswa', 'source_mode' => 'dapodik', 'mapping' => $mapping, 'dry_run' => '1', 'auto_create_rombel' => '1', 'auto_generate_accounts' => '1'], ['file' => new CURLFile($csvPath, 'text/csv', 'dapodik.csv')]);
checkB14('Dapodik dry-run normalizes Excel date and phone', $dry['code'] === 200 && ($dry['json']['data']['valid_count'] ?? 0) === 1 && ($dry['json']['data']['normalized_preview'][0]['values']['tanggal_lahir'] ?? '') === $excelDate && ($dry['json']['data']['normalized_preview'][0]['values']['hp'] ?? '') === '0812345678901', $dry['body']);
$import = apiB14('admin', 'POST', '/master/import/run', ['entity_type' => 'siswa', 'source_mode' => 'dapodik', 'mapping' => $mapping, 'dry_run' => '0', 'auto_create_rombel' => '1', 'auto_generate_accounts' => '1'], ['file' => new CURLFile($csvPath, 'text/csv', 'dapodik.csv')]);
$importedStudent = $pdo->query('SELECT * FROM master_siswa WHERE nis=' . $pdo->quote('DAP' . substr($marker, -5)))->fetch(PDO::FETCH_ASSOC);
$importedClass = $pdo->query('SELECT * FROM master_kelas WHERE nama_kelas=' . $pdo->quote($marker . ' Rombel') . ' AND id_tp=' . $tp . ' AND id_smt=' . $smt)->fetch(PDO::FETCH_ASSOC);
if ($importedStudent) { $created['student'][] = (int)$importedStudent['id_siswa']; $studentUser = $pdo->query('SELECT id FROM users WHERE username=' . $pdo->quote($importedStudent['username']))->fetchColumn(); if ($studentUser) $created['user'][] = (int)$studentUser; $parentUser = $pdo->query('SELECT id FROM users WHERE username="0812345678902"')->fetchColumn(); if ($parentUser) $created['user'][] = (int)$parentUser; $motherUser = $pdo->query('SELECT id FROM users WHERE username="0812345678903"')->fetchColumn(); if ($motherUser) $created['user'][] = (int)$motherUser; }
if ($importedClass) $created['class'][] = (int)$importedClass['id_kelas'];
$placement = $importedStudent ? $pdo->query('SELECT id_kelas FROM kelas_siswa WHERE id_siswa=' . (int)$importedStudent['id_siswa'] . ' AND id_tp=' . $tp . ' AND id_smt=' . $smt)->fetchColumn() : null;
$parentLink = $importedStudent ? (int)$pdo->query('SELECT COUNT(*) FROM parent_siswa WHERE id_siswa=' . (int)$importedStudent['id_siswa'])->fetchColumn() : 0;
checkB14('Dapodik import creates student, rombel, placement, accounts and parent link', $import['code'] === 200 && $importedStudent && $importedClass && (int)$placement === (int)$importedClass['id_kelas'] && ($importedStudent['tanggal_lahir'] ?? '') === $excelDate && ($importedStudent['hp'] ?? '') === '0812345678901' && $parentLink >= 1 && count($import['json']['data']['accounts'] ?? []) >= 2, $import['body']);
$emisSiswa = apiB14('admin', 'POST', '/master/import/run', ['entity_type' => 'siswa', 'source_mode' => 'emis', 'mapping' => $mapping, 'dry_run' => '1'], ['file' => new CURLFile($csvPath, 'text/csv', 'dapodik.csv')]);
checkB14('EMIS student mode recognizes Dapodik PD headers', $emisSiswa['code'] === 200 && ($emisSiswa['json']['data']['valid_count'] ?? 0) === 1, $emisSiswa['body']);

$writer = new SimpleXlsxWriter();
$headers = ['Nama', 'NIP', 'NUPTK', 'NIK', 'JK', 'Tempat Lahir', 'Tanggal Lahir', 'Email', 'No HP'];
$row = [$marker . ' Guru', '198001012010011001', '1234567890123456', '1234567890123456', 'P', 'Kota', '01/02/1980', 'guru.b14@example.com', '+6281234567890'];
$xlsxPath = tempFileB14('b14emis', $writer->buildXlsx('Data GTK', [['EMIS Kemenag']], $headers, [$row])); $created['file'][] = $xlsxPath;
$guruPreview = apiB14('admin', 'POST', '/master/import/preview', ['entity_type' => 'guru', 'source_mode' => 'emis'], ['file' => new CURLFile($xlsxPath, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'emis-gtk.xlsx')]);
checkB14('EMIS XLSX preview detects PTK headers', $guruPreview['code'] === 200 && ($guruPreview['json']['data']['suggested_mapping']['nama_guru'] ?? '') === 'Nama' && ($guruPreview['json']['data']['suggested_mapping']['nip'] ?? '') === 'NIP', $guruPreview['body']);
$guruMapping = json_encode($guruPreview['json']['data']['suggested_mapping'] ?? []);
$guruImport = apiB14('admin', 'POST', '/master/import/run', ['entity_type' => 'guru', 'source_mode' => 'emis', 'mapping' => $guruMapping, 'dry_run' => '0', 'auto_generate_accounts' => '1'], ['file' => new CURLFile($xlsxPath, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'emis-gtk.xlsx')]);
$importedGuru = $pdo->query('SELECT * FROM master_guru WHERE nip="198001012010011001" AND nama_guru=' . $pdo->quote($marker . ' Guru'))->fetch(PDO::FETCH_ASSOC);
if ($importedGuru) { $created['guru'][] = (int)$importedGuru['id_guru']; if (!empty($importedGuru['id_user'])) $created['user'][] = (int)$importedGuru['id_user']; }
checkB14('EMIS XLSX import normalizes teacher date/phone and creates linked account', $guruImport['code'] === 200 && $importedGuru && $importedGuru['tgl_lahir'] === '1980-02-01' && $importedGuru['no_hp'] === '081234567890' && !empty($importedGuru['id_user']), $guruImport['body']);
$dapodikGuru = apiB14('admin', 'POST', '/master/import/run', ['entity_type' => 'guru', 'source_mode' => 'dapodik', 'mapping' => $guruMapping, 'dry_run' => '1'], ['file' => new CURLFile($xlsxPath, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'emis-gtk.xlsx')]);
checkB14('Dapodik teacher mode recognizes EMIS GTK headers', $dapodikGuru['code'] === 200 && ($dapodikGuru['json']['data']['valid_count'] ?? 0) === 1, $dapodikGuru['body']);

$customCsv = tempFileB14('b14custom', "Kolom Nama,Kolom NIS,Kolom NISN,Kolom NIK\n" . $marker . " Custom,CUS123,1234567891,1234567890123457\n"); $created['file'][] = $customCsv;
$customMapping = json_encode(['nama' => 'Kolom Nama', 'nis' => 'Kolom NIS', 'nisn' => 'Kolom NISN', 'nik' => 'Kolom NIK']);
$custom = apiB14('admin', 'POST', '/master/import/run', ['entity_type' => 'siswa', 'source_mode' => 'custom', 'mapping' => $customMapping, 'dry_run' => '1'], ['file' => new CURLFile($customCsv, 'text/csv', 'custom.csv')]);
checkB14('Custom column mapper dry-run works', $custom['code'] === 200 && ($custom['json']['data']['valid_count'] ?? 0) === 1, $custom['body']);
$badCsv = tempFileB14('b14scientific', "Nama,NIPD,NISN,NIK\n" . $marker . " Bad,BAD123,1234567892,3.27E+15\n"); $created['file'][] = $badCsv;
$bad = apiB14('admin', 'POST', '/master/import/run', ['entity_type' => 'siswa', 'source_mode' => 'dapodik', 'dry_run' => '1'], ['file' => new CURLFile($badCsv, 'text/csv', 'scientific.csv')]);
checkB14('Scientific-notation identifier is rejected with clear warning', $bad['code'] === 200 && ($bad['json']['data']['invalid_count'] ?? 0) === 1 && stripos($bad['body'], 'notasi ilmiah') !== false, $bad['body']);
checkB14('Regular guru cannot run smart import', apiB14('guru', 'POST', '/master/import/preview', ['entity_type' => 'siswa', 'source_mode' => 'dapodik'], ['file' => new CURLFile($csvPath, 'text/csv', 'dapodik.csv')])['code'] === 403);
$template = requestB14('admin', 'GET', '/api/v1/master/import/template?type=guru&format=xlsx');
checkB14('NOS template XLSX downloads successfully', $template['code'] === 200 && strlen($template['body']) > 500 && stripos($template['type'], 'spreadsheet') !== false);

echo $fails === 0 ? "\n== BATCH 14 MULTI-JENJANG & SMART IMPORT E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
