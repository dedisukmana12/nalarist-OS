<?php
/**
 * Batch 4 E-Learning & Scheduling regression suite.
 * Run: php tests/test_modern_batch4_elearning_e2e.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B4-' . strtoupper(bin2hex(random_bytes(4))) . '-' . getmypid();
$fails = 0;
$cookies = [];
$tokens = [];
$created = ['user' => [], 'guru' => [], 'student' => [], 'class' => [], 'mapel' => [], 'level' => [], 'jabatan' => [], 'schedule' => [], 'kbm' => [], 'material' => [], 'log' => [], 'note' => [], 'rule' => [], 'availability' => [], 'file' => []];
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$originalConfig = $pdo->query("SELECT * FROM jadwal_config WHERE id_tp=$tp AND id_smt=$smt")->fetch(PDO::FETCH_ASSOC);

function requestB4(string $role, string $method, string $path, ?array $body = null, ?array $file = null): array
{
    global $domain, $cookies, $tokens;
    $headers = $body !== null || $file !== null ? ['X-CSRF-TOKEN: ' . ($tokens[$role] ?? '')] : [];
    $ch = curl_init('https://' . $domain . $path);
    $options = [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 60];
    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($body);
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Accept: application/json';
    } elseif ($file !== null) {
        $options[CURLOPT_POSTFIELDS] = $file['fields'];
        $options[CURLOPT_POSTFIELDS][$file['field'] ?? 'file'] = new CURLFile($file['path'], $file['mime'] ?? 'application/octet-stream', $file['name']);
        $headers[] = 'Accept: application/json';
    }
    $options[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    $text = substr((string)$response, $headerSize);
    $json = json_decode($text, true);
    if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $status, 'body' => $text, 'json' => $json, 'type' => $contentType];
}

function apiB4(string $role, string $method, string $path, ?array $body = null, ?array $file = null): array
{
    return requestB4($role, $method, '/api/v1' . $path, $body, $file);
}

function checkB4(string $name, bool $ok, string $detail = ''): void
{
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n";
    if (!$ok) $fails++;
}

function loginB4(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_b4_' . $role . '_' . getmypid() . '.txt';
    $tokens[$role] = '';
    $auth = requestB4($role, 'GET', '/auth');
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match);
    $tokens[$role] = $match[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login');
    curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]);
    curl_exec($ch);
    curl_close($ch);
    $boot = apiB4($role, 'GET', '/bootstrap');
    checkB4("$role login/bootstrap -> 200", $boot['code'] === 200, "HTTP {$boot['code']}");
}

function seedUserB4(string $suffix, string $group): array
{
    global $pdo, $marker, $created;
    $identity = strtolower($marker . '_' . $suffix);
    $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')
        ->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Batch4', $suffix]);
    $userId = (int)$pdo->lastInsertId();
    $created['user'][] = $userId;
    $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn();
    $pdo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$userId, $groupId]);
    return [$identity, $password, $userId];
}

function seedStaffB4(string $suffix, int $position, array $assignments, ?int $classId = null): array
{
    global $pdo, $marker, $created, $tp, $smt;
    [$identity, $password, $userId] = seedUserB4($suffix, 'guru');
    $pdo->prepare('INSERT INTO master_guru (id_user, nip, nama_guru, username, no_hp, status_aktif) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$userId, substr($marker . $suffix, 0, 30), $marker . ' ' . $suffix, $identity, '081234567890', '1']);
    $guruId = (int)$pdo->lastInsertId();
    $created['guru'][] = $guruId;
    $matrix = [];
    foreach ($assignments as [$mapelId, $class]) {
        $matrix[] = ['id_mapel' => $mapelId, 'nama_mapel' => 'Mapel', 'kelas_mapel' => [['kelas' => $class]]];
    }
    $assignmentId = bin2hex(random_bytes(16));
    $pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru, id_guru, id_jabatan, id_kelas, mapel_kelas, id_tp, id_smt) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$assignmentId, $guruId, $position, $position === 4 ? $classId : 0, $assignments ? serialize($matrix) : null, $tp, $smt]);
    $created['jabatan'][] = $assignmentId;
    return [$identity, $password, $userId, $guruId];
}

function seedStudentB4(string $suffix, int $classId): array
{
    global $pdo, $marker, $created, $tp, $smt;
    $nisn = random_int(1000000000, 2147483647);
    $nis = substr($marker . $suffix, 0, 20);
    $uid = strtolower($marker . '_' . $suffix);
    $pdo->prepare('INSERT INTO master_siswa (nisn, nis, nama, username, password, kelas_awal, nik, warga_negara, uid, nohp_ayah) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$nisn, $nis, $marker . ' ' . $suffix, $uid, 'x', 1, substr($marker . $suffix, 0, 30), 'Indonesia', $uid, '081234567891']);
    $id = (int)$pdo->lastInsertId();
    $created['student'][] = $id;
    $max = (int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa),0) FROM kelas_siswa')->fetchColumn();
    $pdo->prepare('INSERT INTO kelas_siswa (id_kelas_siswa,id_tp,id_smt,id_siswa,id_kelas) VALUES (?,?,?,?,?)')->execute([$max + 1, $tp, $smt, $id, $classId]);
    return [$id, $nis, $nisn];
}

function removeB4File(?string $path, string $prefix): void
{
    if (!$path || strncmp($path, $prefix, strlen($prefix)) !== 0 || strpos($path, '..') !== false) return;
    $full = __DIR__ . '/../' . $path;
    if (is_file($full)) @unlink($full);
}

$cleanup = static function () use (&$created, &$cookies, &$originalConfig, $pdo, $tp, $smt, $marker): void {
    $materialIds = array_values(array_unique(array_merge($created['material'], $pdo->query('SELECT id_materi FROM kelas_materi WHERE judul_materi LIKE ' . $pdo->quote('%' . $marker . '%'))->fetchAll(PDO::FETCH_COLUMN))));
    foreach ($materialIds as $id) {
        $material = $pdo->query("SELECT file FROM kelas_materi WHERE id_materi=$id")->fetch(PDO::FETCH_ASSOC);
        if ($material) removeB4File($material['file'], 'uploads/elearning/materi/');
        $ids = $pdo->query("SELECT id_kjm FROM kelas_jadwal_materi WHERE id_materi=$id")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $idKjm) $pdo->prepare('DELETE FROM log_materi WHERE id_materi=?')->execute([$idKjm]);
        $pdo->prepare('DELETE FROM kelas_jadwal_materi WHERE id_materi=?')->execute([$id]);
        $pdo->prepare('DELETE FROM kelas_materi WHERE id_materi=?')->execute([$id]);
    }
    foreach ($created['log'] as $id) $pdo->prepare('DELETE FROM log_materi WHERE id_log=?')->execute([$id]);
    foreach ($created['note'] as $note) $pdo->prepare("DELETE FROM {$note['table']} WHERE id_catatan=?")->execute([$note['id']]);
    foreach ($created['student'] as $id) {
        $pdo->prepare('DELETE FROM rapor_nilai_harian WHERE id_siswa=?')->execute([$id]);
        $pdo->prepare('DELETE FROM kelas_siswa WHERE id_siswa=?')->execute([$id]);
        $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa=?')->execute([$id]);
    }
    foreach ($created['class'] as $id) {
        $pdo->prepare('DELETE FROM kelas_jadwal_mapel WHERE id_kelas=? AND id_tp=? AND id_smt=?')->execute([$id, $tp, $smt]);
        $pdo->prepare('DELETE FROM kelas_jadwal_kbm WHERE id_kelas=? AND id_tp=? AND id_smt=?')->execute([$id, $tp, $smt]);
        $pdo->prepare('DELETE FROM kelas_jadwal_materi WHERE id_kelas=?')->execute([$id]);
        $pdo->prepare('DELETE FROM kelas_siswa WHERE id_kelas=?')->execute([$id]);
        $pdo->prepare('DELETE FROM master_kelas WHERE id_kelas=?')->execute([$id]);
    }
    foreach ($created['schedule'] as $id) $pdo->prepare('DELETE FROM kelas_jadwal_mapel WHERE id_jadwal=?')->execute([$id]);
    foreach ($created['kbm'] as $id) $pdo->prepare('DELETE FROM kelas_jadwal_kbm WHERE id_kbm=?')->execute([$id]);
    foreach ($created['availability'] as $id) $pdo->prepare('DELETE FROM jadwal_guru_availability WHERE id=?')->execute([$id]);
    foreach ($created['rule'] as $id) $pdo->prepare('DELETE FROM jadwal_generator_rules WHERE id=?')->execute([$id]);
    foreach ($created['mapel'] as $id) {
        $pdo->prepare('DELETE FROM jadwal_mapel_bobot WHERE id_mapel=? AND id_tp=? AND id_smt=?')->execute([$id, $tp, $smt]);
        $pdo->prepare('DELETE FROM master_mapel WHERE id_mapel=?')->execute([$id]);
    }
    foreach ($created['jabatan'] as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru=?')->execute([$id]);
    foreach ($created['user'] as $id) {
        $pdo->prepare('DELETE FROM users_groups WHERE user_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM log WHERE id_user=?')->execute([$id]);
        $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
    }
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([$id]);
    foreach ($created['level'] as $id) $pdo->prepare('DELETE FROM level_kelas WHERE id_level=?')->execute([$id]);
    $pdo->exec("DELETE FROM jadwal_config WHERE id_tp=$tp AND id_smt=$smt");
    if ($originalConfig) {
        $fields = implode(',', array_keys($originalConfig));
        $pdo->prepare("INSERT INTO jadwal_config ($fields) VALUES (" . implode(',', array_fill(0, count($originalConfig), '?')) . ')')->execute(array_values($originalConfig));
    }
    foreach ($created['file'] as $file) if (is_file($file)) @unlink($file);
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 4 E-Learning & Scheduling Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b4_anon_' . getmypid() . '.txt';
$tokens['anon'] = '';
checkB4('Anonymous timetable API -> 401', apiB4('anon', 'GET', '/jadwal/overview')['code'] === 401);
checkB4('Anonymous e-learning API -> 401', apiB4('anon', 'GET', '/elearning/overview')['code'] === 401);
loginB4('admin', 'admin', 'admin123');

$levelId = (int)$pdo->query('SELECT COALESCE(MAX(id_level),80)+1 FROM level_kelas')->fetchColumn();
$pdo->prepare('INSERT INTO level_kelas (id_level,level) VALUES (?,?)')->execute([$levelId, 'X']);
$created['level'][] = $levelId;
$mapelIds = [];
foreach (['Mapel', 'Mapel B'] as $index => $name) {
    $pdo->prepare('INSERT INTO master_mapel (nama_mapel,kode,kelompok,urutan,status,deletable) VALUES (?,?,?,?,?,?)')->execute([$marker . ' ' . $name, substr($marker . $index, 0, 15), 'A', 99, 1, 1]);
    $mapelId = (int)$pdo->lastInsertId();
    $created['mapel'][] = $mapelId;
    $mapelIds[] = $mapelId;
}
$classIds = [];
foreach ([1, 2] as $index) {
    $pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,set_siswa) VALUES (?,?,?,?,?,?)')->execute([$tp, $smt, $marker . ' Kelas ' . $index, substr($marker . $index, 0, 20), $levelId, '1']);
    $classId = (int)$pdo->lastInsertId();
    $created['class'][] = $classId;
    $classIds[] = $classId;
}
[$classId, $otherClassId] = $classIds;
[$mapelId, $otherMapelId] = $mapelIds;
$guru = seedStaffB4('guru_a', 5, [[$mapelId, $classId], [$mapelId, $otherClassId]]);
$other = seedStaffB4('guru_b', 5, [[$otherMapelId, $classId]]);
$wali = seedStaffB4('wali', 4, [], $classId);
[$studentId, $studentNis, $studentNisn] = seedStudentB4('siswa', $classId);
$siswa = seedUserB4('siswa_login', 'siswa');
$parent = seedUserB4('orangtua_login', 'orangtua');

// Timetable configuration, manual CRUD and conflict validation.
$r = apiB4('admin', 'POST', '/jadwal/kbm/save', ['id_kelas' => $classId, 'kbm_jam_pel' => 40, 'kbm_jam_mulai' => '07:00', 'kbm_jml_mapel_hari' => 6, 'istirahat' => [['ist' => 4, 'dur' => 20]]]);
$kbmId = (int)$pdo->query("SELECT id_kbm FROM kelas_jadwal_kbm WHERE id_kelas=$classId AND id_tp=$tp AND id_smt=$smt")->fetchColumn();
if ($kbmId) $created['kbm'][] = $kbmId;
checkB4('Admin saves class KBM configuration', $r['code'] === 200 && $kbmId > 0, "HTTP {$r['code']}");
$r = apiB4('admin', 'POST', '/jadwal/schedules/save', ['id_kelas' => $classId, 'id_mapel' => $mapelId, 'id_hari' => 2, 'jam_ke' => 1]);
$scheduleId = (int)($r['json']['data']['id_jadwal'] ?? 0);
if ($scheduleId) $created['schedule'][] = $scheduleId;
checkB4('Admin creates timetable slot -> 201', $r['code'] === 201 && $scheduleId > 0, "HTTP {$r['code']}");
checkB4('Duplicate class slot -> 409', apiB4('admin', 'POST', '/jadwal/schedules/save', ['id_kelas' => $classId, 'id_mapel' => $otherMapelId, 'id_hari' => 2, 'jam_ke' => 1])['code'] === 409);
checkB4('Teacher conflict across classes -> 409', apiB4('admin', 'POST', '/jadwal/schedules/save', ['id_kelas' => $otherClassId, 'id_mapel' => $mapelId, 'id_hari' => 2, 'jam_ke' => 1])['code'] === 409);
$r = apiB4('admin', 'POST', '/jadwal/schedules/save', ['id_jadwal' => $scheduleId, 'id_kelas' => $classId, 'id_mapel' => $mapelId, 'id_hari' => 2, 'jam_ke' => 2]);
checkB4('Admin updates timetable slot', $r['code'] === 200 && (int)$pdo->query("SELECT jam_ke FROM kelas_jadwal_mapel WHERE id_jadwal=$scheduleId")->fetchColumn() === 2);
checkB4('Admin deletes manual timetable slot', apiB4('admin', 'POST', '/jadwal/schedules/delete', ['id_jadwal' => $scheduleId])['code'] === 200);
$r = apiB4('admin', 'POST', '/jadwal/config/save', ['hari_aktif' => [1, 2, 3], 'jam_masuk' => '07:00', 'durasi_mapel_menit' => 40, 'jml_jam_hari' => 6, 'jml_jam_jumat' => 4, 'istirahat_slots' => '4:20']);
checkB4('Admin saves generator configuration', $r['code'] === 200 && strpos($r['body'], 'durasi_mapel_menit') !== false);
$r = apiB4('admin', 'POST', '/jadwal/rules/save', ['id_guru' => $guru[3], 'rule_type' => 'guru_hari_off', 'target_value' => '7', 'keterangan' => $marker]);
$ruleId = (int)($r['json']['data']['items'][0]['id'] ?? 0);
if ($ruleId) $created['rule'][] = $ruleId;
checkB4('Admin creates generator rule', $r['code'] === 201 && $ruleId > 0);
checkB4('Admin deletes generator rule', apiB4('admin', 'POST', '/jadwal/rules/delete', ['id' => $ruleId])['code'] === 200);

loginB4('guru_a', $guru[0], $guru[1]);
checkB4('Ordinary teacher cannot run school generator -> 403', apiB4('guru_a', 'POST', '/jadwal/generate', ['class_ids' => [$classId]])['code'] === 403);
checkB4('Ordinary teacher cannot edit timetable -> 403', apiB4('guru_a', 'POST', '/jadwal/schedules/delete', ['id_jadwal' => $scheduleId])['code'] === 403);
$r = apiB4('guru_a', 'POST', '/jadwal/availability/save', ['id_guru' => $other[3], 'id_hari' => 6, 'jam_ke' => 2, 'status' => 'tidak_bisa', 'alasan' => $marker]);
$availabilityId = (int)($r['json']['data']['items'][0]['id'] ?? 0);
if ($availabilityId) $created['availability'][] = $availabilityId;
$availabilityOwner = (int)$pdo->query("SELECT id_guru FROM jadwal_guru_availability WHERE id=$availabilityId")->fetchColumn();
checkB4('Teacher availability is forced to own profile', $r['code'] === 201 && $availabilityOwner === (int)$guru[3], "HTTP {$r['code']}");
loginB4('guru_b', $other[0], $other[1]);
checkB4('Teacher B cannot delete teacher A availability -> 403', apiB4('guru_b', 'POST', '/jadwal/availability/delete', ['id' => $availabilityId])['code'] === 403);
loginB4('guru_a', $guru[0], $guru[1]);
checkB4('Teacher A can delete own availability', apiB4('guru_a', 'POST', '/jadwal/availability/delete', ['id' => $availabilityId])['code'] === 200);

// Generator preview must not mutate schedules or curriculum weights.
loginB4('admin', 'admin', 'admin123');
$pdo->exec('DELETE FROM jadwal_mapel_bobot WHERE id_mapel IN (' . implode(',', $mapelIds) . ") AND id_tp=$tp AND id_smt=$smt");
$beforePreview = (int)$pdo->query("SELECT COUNT(*) FROM kelas_jadwal_mapel WHERE id_kelas=$classId AND id_tp=$tp AND id_smt=$smt")->fetchColumn();
$generatorOptions = ['class_ids' => [$classId], 'hari_aktif' => [1, 2, 3], 'max_jam_hari' => 4, 'jml_jam_jumat' => 3];
$r = apiB4('admin', 'POST', '/jadwal/preview', $generatorOptions);
$afterPreview = (int)$pdo->query("SELECT COUNT(*) FROM kelas_jadwal_mapel WHERE id_kelas=$classId AND id_tp=$tp AND id_smt=$smt")->fetchColumn();
$bobotAfterPreview = (int)$pdo->query('SELECT COUNT(*) FROM jadwal_mapel_bobot WHERE id_mapel IN (' . implode(',', $mapelIds) . ") AND id_tp=$tp AND id_smt=$smt")->fetchColumn();
checkB4('Generator preview is non-mutating', $r['code'] === 200 && ($r['json']['data']['total_generated'] ?? 0) > 0 && $beforePreview === $afterPreview && $bobotAfterPreview === 0, "HTTP {$r['code']} rows=" . ($r['json']['data']['total_generated'] ?? 0));
$r = apiB4('admin', 'POST', '/jadwal/bobot/save', ['bobot' => [['id_mapel' => $mapelId, 'beban_jp' => 2, 'alokasi_blok' => '2']]]);
checkB4('Admin saves curriculum lesson load', $r['code'] === 200);
$r = apiB4('admin', 'POST', '/jadwal/generate', $generatorOptions);
$generated = (int)$pdo->query("SELECT COUNT(*) FROM kelas_jadwal_mapel WHERE id_kelas=$classId AND id_tp=$tp AND id_smt=$smt")->fetchColumn();
checkB4('Admin applies generated timetable without conflicts', $r['code'] === 200 && $generated === 4 && (int)($r['json']['data']['conflicts_count'] ?? -1) === 0, "HTTP {$r['code']} generated=$generated");

// Material/task CRUD, XSS sanitization, attachment upload and ownership.
$today = date('Y-m-d');
$tempValid = tempnam(sys_get_temp_dir(), 'b4valid');
$tempInvalid = tempnam(sys_get_temp_dir(), 'b4invalid');
$tempLarge = tempnam(sys_get_temp_dir(), 'b4large');
$largeHandle = fopen($tempLarge, 'c'); ftruncate($largeHandle, (20 * 1024 * 1024) + 1); fclose($largeHandle);
file_put_contents($tempValid, '%PDF-1.4 Batch4 valid attachment');
file_put_contents($tempInvalid, 'not allowed');
$created['file'][] = $tempValid;
$created['file'][] = $tempInvalid;
$created['file'][] = $tempLarge;
$materialDir = __DIR__ . '/../uploads/elearning/materi';
if (!is_dir($materialDir)) @mkdir($materialDir, 0775, true);
@chgrp($materialDir, 'www-data'); @chmod($materialDir, 0775);
@chgrp(dirname($materialDir), 'www-data'); @chmod(dirname($materialDir), 0775);
$materialFields = ['judul_materi' => $marker . ' Tugas', 'isi_materi' => '<p>Konten aman</p><script>alert(1)</script><img src="x" onerror="alert(2)">', 'id_mapel' => $mapelId, 'jenis' => 2, 'status' => 1, 'tgl_mulai' => $today, 'link_file' => '', 'youtube' => '', 'class_ids[0]' => $classId, "jadwal[$classId][jadwal_materi]" => $today];
loginB4('guru_a', $guru[0], $guru[1]);
$r = apiB4('guru_a', 'POST', '/elearning/materials/save', null, ['fields' => $materialFields, 'field' => 'lampiran', 'path' => $tempValid, 'name' => 'materi.pdf', 'mime' => 'application/pdf']);
$materialId = (int)($r['json']['data']['id_materi'] ?? 0);
if ($materialId) $created['material'][] = $materialId;
checkB4('Teacher creates task with valid attachment -> 201', $r['code'] === 201 && $materialId > 0, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
$material = $materialId ? $pdo->query("SELECT * FROM kelas_materi WHERE id_materi=$materialId")->fetch(PDO::FETCH_ASSOC) : false;
checkB4('Rich text is sanitized and attachment path isolated', $material && strpos($material['isi_materi'], '<script') === false && strpos($material['isi_materi'], 'onerror') === false && strncmp($material['file'], 'uploads/elearning/materi/', strlen('uploads/elearning/materi/')) === 0);
$countBeforeInvalid = (int)$pdo->query("SELECT COUNT(*) FROM kelas_materi WHERE id_guru={$guru[3]} AND judul_materi LIKE " . $pdo->quote('%' . $marker . '%'))->fetchColumn();
$invalidFields = $materialFields;
$invalidFields['judul_materi'] = $marker . ' Invalid';
$r = apiB4('guru_a', 'POST', '/elearning/materials/save', null, ['fields' => $invalidFields, 'field' => 'lampiran', 'path' => $tempInvalid, 'name' => 'materi.exe', 'mime' => 'application/octet-stream']);
$countAfterInvalid = (int)$pdo->query("SELECT COUNT(*) FROM kelas_materi WHERE id_guru={$guru[3]} AND judul_materi LIKE " . $pdo->quote('%' . $marker . '%'))->fetchColumn();
checkB4('Invalid attachment extension -> 422 without insert', $r['code'] === 422 && $countBeforeInvalid === $countAfterInvalid, "HTTP {$r['code']}");
$largeFields = $materialFields;
$largeFields['judul_materi'] = $marker . ' Oversize';
$r = apiB4('guru_a', 'POST', '/elearning/materials/save', null, ['fields' => $largeFields, 'field' => 'lampiran', 'path' => $tempLarge, 'name' => 'materi.pdf', 'mime' => 'application/pdf']);
$countAfterLarge = (int)$pdo->query("SELECT COUNT(*) FROM kelas_materi WHERE id_guru={$guru[3]} AND judul_materi LIKE " . $pdo->quote('%' . $marker . '%'))->fetchColumn();
checkB4('Oversize attachment -> 422 without insert', $r['code'] === 422 && $countBeforeInvalid === $countAfterLarge, "HTTP {$r['code']}");
$r = apiB4('guru_a', 'POST', '/elearning/materials/save', ['id_materi' => $materialId, 'judul_materi' => $marker . ' Tugas Edit', 'isi_materi' => '<p>Perbaikan tugas</p>', 'id_mapel' => $mapelId, 'jenis' => 2, 'status' => 0, 'tgl_mulai' => $today, 'link_file' => '', 'youtube' => '', 'class_ids' => [$classId], 'jadwal' => [$classId => ['jadwal_materi' => $today]]]);
checkB4('Teacher updates own task and publication status', $r['code'] === 200 && (int)$pdo->query("SELECT status FROM kelas_materi WHERE id_materi=$materialId")->fetchColumn() === 0);
$r = apiB4('guru_a', 'GET', '/elearning/materials?search=' . urlencode($marker));
checkB4('Teacher material list is period-scoped and paginated', $r['code'] === 200 && count($r['json']['data']['items'] ?? []) >= 1 && isset($r['json']['meta']['total_pages']));
$r = apiB4('guru_a', 'GET', '/elearning/materials/detail?id_materi=' . $materialId);
checkB4('Teacher reads sanitized material detail', $r['code'] === 200 && strpos($r['body'], '<script') === false && count($r['json']['data']['class_ids'] ?? []) === 1);
$r = apiB4('guru_a', 'POST', '/elearning/materials/save', ['judul_materi' => $marker . ' Materi', 'isi_materi' => '<p>Materi bacaan</p>', 'id_mapel' => $mapelId, 'jenis' => 1, 'status' => 1, 'tgl_mulai' => $today, 'link_file' => '', 'youtube' => '', 'class_ids' => [$classId], 'jadwal' => [$classId => ['jadwal_materi' => $today]]]);
$materiId = (int)($r['json']['data']['id_materi'] ?? 0);
if ($materiId) $created['material'][] = $materiId;
checkB4('Teacher creates reading material -> 201', $r['code'] === 201 && $materiId > 0, "HTTP {$r['code']}");
$r = apiB4('guru_a', 'GET', '/elearning/materials?jenis=1&search=' . urlencode($marker));
checkB4('Material type filter returns reading material', $r['code'] === 200 && count($r['json']['data']['items'] ?? []) === 1, "HTTP {$r['code']}");
loginB4('guru_b', $other[0], $other[1]);
checkB4('Teacher B cannot edit Teacher A material -> 403', apiB4('guru_b', 'POST', '/elearning/materials/save', ['id_materi' => $materialId, 'judul_materi' => 'Forbidden', 'isi_materi' => 'Forbidden', 'id_mapel' => $mapelId, 'jenis' => 2, 'class_ids' => [$classId]])['code'] === 403);
checkB4('Teacher B cannot delete Teacher A material -> 403', apiB4('guru_b', 'POST', '/elearning/materials/delete', ['id_materi' => $materialId])['code'] === 403);

// Submission monitoring, answer attachment and daily grades.
$idKjm = (string)$pdo->query("SELECT id_kjm FROM kelas_jadwal_materi WHERE id_materi=$materialId AND id_kelas=$classId")->fetchColumn();
$logId = 'B4LOG-' . bin2hex(random_bytes(8));
$answerDir = __DIR__ . '/../uploads/elearning/jawaban';
if (!is_dir($answerDir)) @mkdir($answerDir, 0755, true);
$answerPath = 'uploads/elearning/jawaban/' . $logId . '.pdf';
file_put_contents(__DIR__ . '/../' . $answerPath, '%PDF-1.4 Batch4 answer');
$created['file'][] = __DIR__ . '/../' . $answerPath;
$pdo->prepare('INSERT INTO log_materi (id_log,log_time,id_siswa,jam_ke,id_materi,id_mapel,log_type,log_desc,text,file,nilai,catatan,address,agent,device,finish_time) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
    ->execute([$logId, date('Y-m-d H:i:s'), $studentId, 1, $idKjm, $mapelId, 2, $marker, 'Jawaban siswa', $answerPath, null, null, '127.0.0.1', 'Batch4', 'cli', date('Y-m-d H:i:s')]);
$created['log'][] = $logId;
loginB4('guru_a', $guru[0], $guru[1]);
$r = apiB4('guru_a', 'GET', '/elearning/submissions?id_kjm=' . urlencode($idKjm));
checkB4('Teacher monitors student submission', $r['code'] === 200 && count($r['json']['data']['items'] ?? []) === 1 && count($r['json']['data']['students'] ?? []) === 1, "HTTP {$r['code']}");
$r = apiB4('guru_a', 'GET', '/elearning/file?type=submission&id=' . urlencode($logId));
checkB4('Teacher downloads authorized student answer', $r['code'] === 200 && strpos($r['type'], 'application/pdf') !== false, "HTTP {$r['code']} type={$r['type']}");
$r = apiB4('guru_a', 'POST', '/elearning/grades/save', ['id_log' => $logId, 'nilai' => 88, 'kategori' => 'p', 'jam_ke' => 1, 'catatan' => 'Bagus, pertahankan']);
checkB4('Teacher saves daily grade and feedback', $r['code'] === 200 && (int)$pdo->query("SELECT p1 FROM rapor_nilai_harian WHERE id_siswa=$studentId AND id_mapel=$mapelId AND id_kelas=$classId")->fetchColumn() === 88, "HTTP {$r['code']}");
$r = apiB4('guru_a', 'POST', '/elearning/materials/save', ['id_materi' => $materialId, 'judul_materi' => $marker . ' Tugas Edit', 'isi_materi' => '<p>Perbaikan tugas</p>', 'id_mapel' => $mapelId, 'jenis' => 2, 'status' => 1, 'tgl_mulai' => $today, 'link_file' => '', 'youtube' => '', 'class_ids' => [$classId], 'jadwal' => [$classId => ['jadwal_materi' => $today]]]);
checkB4('Editing publication status preserves submission schedule and logs', $r['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM log_materi WHERE id_log='$logId' AND id_materi='$idKjm'")->fetchColumn() === 1, "HTTP {$r['code']}");
loginB4('guru_b', $other[0], $other[1]);
checkB4('Teacher B cannot grade Teacher A submission -> 403', apiB4('guru_b', 'POST', '/elearning/grades/save', ['id_log' => $logId, 'nilai' => 10, 'kategori' => 'p', 'jam_ke' => 1])['code'] === 403);
checkB4('Teacher B cannot monitor Teacher A submissions -> 403', apiB4('guru_b', 'GET', '/elearning/submissions?id_kjm=' . urlencode($idKjm))['code'] === 403);
loginB4('guru_a', $guru[0], $guru[1]);
$r = apiB4('guru_a', 'GET', '/elearning/recap?tanggal_mulai=' . $today . '&tanggal_selesai=' . $today . '&id_kelas=' . $classId . '&id_mapel=' . $mapelId);
checkB4('Teacher e-learning recap includes activity and grades', $r['code'] === 200 && count($r['json']['data']['attendance'] ?? []) === 1 && count($r['json']['data']['grades'] ?? []) === 1, "HTTP {$r['code']}");
$r = apiB4('guru_a', 'GET', '/elearning/recap/export?tanggal_mulai=' . $today . '&tanggal_selesai=' . $today . '&id_kelas=' . $classId . '&id_mapel=' . $mapelId);
checkB4('E-learning recap exports CSV', $r['code'] === 200 && strpos($r['type'], 'text/csv') !== false && strpos($r['body'], 'Total Aktivitas') !== false && strpos($r['body'], 'REKAP NILAI HARIAN') !== false);

// Teacher/mapel and homeroom notes with cross-teacher protection.
$r = apiB4('guru_a', 'POST', '/elearning/notes/save', ['type' => 'mapel', 'id_kelas' => $classId, 'id_mapel' => $mapelId, 'id_siswa' => $studentId, 'note_type' => 1, 'level' => 0, 'text' => '<p>Perkembangan baik</p><script>alert(1)</script>']);
$noteId = (int)($r['json']['data']['id_catatan'] ?? 0);
if ($noteId) $created['note'][] = ['table' => 'kelas_catatan_mapel', 'id' => $noteId];
checkB4('Teacher creates owned subject note -> 201', $r['code'] === 201 && $noteId > 0, "HTTP {$r['code']}");
checkB4('Subject note content is sanitized', $noteId && strpos((string)$pdo->query("SELECT text FROM kelas_catatan_mapel WHERE id_catatan=$noteId")->fetchColumn(), '<script') === false);
loginB4('guru_b', $other[0], $other[1]);
checkB4('Teacher B cannot edit Teacher A note -> 403', apiB4('guru_b', 'POST', '/elearning/notes/save', ['type' => 'mapel', 'id_catatan' => $noteId, 'id_kelas' => $classId, 'id_mapel' => $mapelId, 'text' => 'Forbidden'])['code'] === 403);
checkB4('Teacher A cannot create homeroom note -> 403', apiB4('guru_b', 'POST', '/elearning/notes/save', ['type' => 'wali', 'id_kelas' => $classId, 'id_siswa' => $studentId, 'text' => 'Forbidden'])['code'] === 403);
loginB4('wali', $wali[0], $wali[1]);
$r = apiB4('wali', 'POST', '/elearning/notes/save', ['type' => 'wali', 'id_kelas' => $classId, 'id_siswa' => $studentId, 'note_type' => 2, 'level' => 1, 'text' => 'Perlu pendampingan']);
$waliNoteId = (int)($r['json']['data']['id_catatan'] ?? 0);
if ($waliNoteId) $created['note'][] = ['table' => 'kelas_catatan_wali', 'id' => $waliNoteId];
checkB4('Homeroom teacher creates wali note -> 201', $r['code'] === 201 && $waliNoteId > 0, "HTTP {$r['code']}");
$r = apiB4('wali', 'GET', '/elearning/notes?type=wali&id_kelas=' . $classId);
checkB4('Homeroom note list query works without mapel column', $r['code'] === 200 && count($r['json']['data']['items'] ?? []) === 1, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));

// Student and parent management access is always denied.
loginB4('siswa', $siswa[0], $siswa[1]);
checkB4('Student e-learning management API -> 403', apiB4('siswa', 'GET', '/elearning/overview')['code'] === 403);
checkB4('Student timetable management API -> 403', apiB4('siswa', 'GET', '/jadwal/overview')['code'] === 403);
loginB4('orangtua', $parent[0], $parent[1]);
checkB4('Parent e-learning management API -> 403', apiB4('orangtua', 'GET', '/elearning/materials')['code'] === 403);

// Cleanup through API where ownership permits.
loginB4('guru_a', $guru[0], $guru[1]);
checkB4('Teacher deletes own task', apiB4('guru_a', 'POST', '/elearning/materials/delete', ['id_materi' => $materialId])['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM kelas_materi WHERE id_materi=$materialId")->fetchColumn() === 0);
checkB4('Teacher deletes own reading material', apiB4('guru_a', 'POST', '/elearning/materials/delete', ['id_materi' => $materiId])['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM kelas_materi WHERE id_materi=$materiId")->fetchColumn() === 0);
checkB4('Teacher deletes own subject note', apiB4('guru_a', 'POST', '/elearning/notes/delete', ['type' => 'mapel', 'id_catatan' => $noteId])['code'] === 200);
loginB4('wali', $wali[0], $wali[1]);
checkB4('Homeroom teacher deletes own wali note', apiB4('wali', 'POST', '/elearning/notes/delete', ['type' => 'wali', 'id_catatan' => $waliNoteId])['code'] === 200);

echo "\nBatch 4 failures: $fails\n";
exit($fails > 0 ? 1 : 0);
