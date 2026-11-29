<?php
/**
 * Batch 7 complete CBT regression suite.
 * Run: php tests/test_modern_batch7_cbt_e2e.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B7' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$mapelId = 0; $mapelName = '';
$fails = 0;
$cookies = [];
$tokens = [];
$created = ['user' => [], 'guru' => [], 'jabatan' => [], 'class' => [], 'student' => [], 'mapel' => [], 'jenis' => [], 'ruang' => [], 'sesi' => [], 'bank' => [], 'schedule' => [], 'proctor' => [], 'file' => []];
$tokenRow = $pdo->query('SELECT * FROM cbt_token ORDER BY id_token DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC);
$mapelRow = $pdo->query('SELECT id_mapel,nama_mapel FROM master_mapel WHERE id_mapel > 0 ORDER BY id_mapel LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if ($mapelRow) { $mapelId = (int)$mapelRow['id_mapel']; $mapelName = (string)$mapelRow['nama_mapel']; }
else {
    $pdo->prepare('INSERT INTO master_mapel (nama_mapel,kode,kelompok,bobot_p,bobot_k,jenjang,urutan,status,deletable) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$marker . ' Mapel', $marker, 'A', 0, 0, 0, 1, 1, 0]);
    $mapelId = (int)$pdo->lastInsertId(); $mapelName = $marker . ' Mapel'; $created['mapel'][] = $mapelId;
}

function requestB7(string $role, string $method, string $path, ?array $body = null, ?array $file = null): array
{
    global $domain, $cookies, $tokens;
    $headers = $body !== null || $file !== null ? ['X-CSRF-TOKEN: ' . ($tokens[$role] ?? '')] : [];
    $ch = curl_init('https://' . $domain . $path);
    $options = [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 120];
    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($body);
        $headers[] = 'Content-Type: application/json'; $headers[] = 'Accept: application/json';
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
    $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    $text = substr((string)$response, $headerSize);
    $json = json_decode($text, true);
    if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $status, 'body' => $text, 'json' => $json, 'type' => $type];
}
function apiB7(string $role, string $method, string $path, ?array $body = null, ?array $file = null): array
{
    return requestB7($role, $method, '/api/v1' . $path, $body, $file);
}
function checkB7(string $name, bool $ok, string $detail = ''): void
{
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n";
    if (!$ok) $fails++;
}
function loginB7(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_b7_' . $role . '_' . getmypid() . '.txt';
    $tokens[$role] = '';
    $auth = requestB7($role, 'GET', '/auth');
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match);
    $tokens[$role] = $match[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login');
    curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]);
    curl_exec($ch); curl_close($ch);
    $boot = apiB7($role, 'GET', '/bootstrap');
    checkB7("$role login/bootstrap -> 200", $boot['code'] === 200, "HTTP {$boot['code']}");
}
function seedUserB7(string $suffix, string $group): array
{
    global $pdo, $marker, $created;
    $identity = strtolower($marker . '_' . $suffix);
    $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name, phone) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?)')
        ->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Batch7', $suffix, '081234567899']);
    $userId = (int)$pdo->lastInsertId(); $created['user'][] = $userId;
    $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn();
    $pdo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$userId, $groupId]);
    return [$identity, $password, $userId];
}
function seedGuruB7(string $suffix, int $classId, int $position = 5): array
{
    global $pdo, $marker, $created, $tp, $smt, $mapelId, $mapelName;
    [$identity, $password, $userId] = seedUserB7($suffix, 'guru');
    $pdo->prepare('INSERT INTO master_guru (id_user, nip, nama_guru, username, no_hp, status_aktif) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$userId, substr($marker . $suffix, 0, 30), $marker . ' ' . $suffix, $identity, '081234567890', '1']);
    $guruId = (int)$pdo->lastInsertId(); $created['guru'][] = $guruId;
    $assignmentId = bin2hex(random_bytes(16));
    $mapelKelas = serialize([['id_mapel' => $mapelId, 'nama_mapel' => $mapelName, 'kelas_mapel' => [['kelas' => $classId]]]]);
    $pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru, id_guru, id_jabatan, id_kelas, id_tp, id_smt, mapel_kelas) VALUES (?, ?, ?, ?, ?, ?, ?)')
        ->execute([$assignmentId, $guruId, $position, $classId, $tp, $smt, $mapelKelas]);
    $created['jabatan'][] = $assignmentId;
    return [$identity, $password, $userId, $guruId];
}
function seedClassB7(string $suffix): int
{
    global $pdo, $marker, $created, $tp, $smt;
    $level = (int)$pdo->query('SELECT id_level FROM level_kelas ORDER BY id_level LIMIT 1')->fetchColumn();
    $name = substr($marker . $suffix, 0, 20);
    $pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES (?,?,?,?,?,?,?)')
        ->execute([$tp, $smt, $name, $name, $level, null, '1']);
    $id = (int)$pdo->lastInsertId(); $created['class'][] = $id; return $id;
}
function seedStudentB7(string $suffix, int $classId): int
{
    global $pdo, $marker, $created, $tp, $smt;
    $nisn = random_int(1000000000, 2147483647); $nis = substr($marker . $suffix, 0, 20); $uid = strtolower($marker . '_' . $suffix);
    $pdo->prepare('INSERT INTO master_siswa (nisn, nis, nama, username, password, kelas_awal, nik, warga_negara, uid, nohp_ayah) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$nisn, $nis, substr($marker . $suffix, 0, 100), $uid, 'x', 1, substr($marker . $suffix, 0, 30), 'Indonesia', $uid, '081234567891']);
    $id = (int)$pdo->lastInsertId(); $created['student'][] = $id;
    $max = (int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa),0) FROM kelas_siswa')->fetchColumn();
    $pdo->prepare('INSERT INTO kelas_siswa (id_kelas_siswa,id_tp,id_smt,id_siswa,id_kelas) VALUES (?,?,?,?,?)')->execute([$max + 1, $tp, $smt, $id, $classId]);
    return $id;
}
function removeB7File(?string $path): void
{
    if (!$path || strpos($path, '..') !== false || strpos($path, 'application/cache/cbt_private/') !== 0) return;
    $full = __DIR__ . '/../' . $path;
    if (is_file($full)) @unlink($full);
}

$cleanup = static function () use (&$created, &$cookies, &$tokenRow, $pdo): void {
    foreach ($created['schedule'] as $scheduleId) {
        foreach (['cbt_koreksi_audit', 'cbt_proktor_audit', 'cbt_rekap_nilai', 'cbt_nilai', 'cbt_durasi_siswa', 'cbt_soal_siswa', 'log_ujian', 'cbt_pengawas'] as $table) $pdo->prepare("DELETE FROM $table WHERE id_jadwal=?")->execute([$scheduleId]);
        $pdo->prepare('DELETE FROM cbt_rekap WHERE id_jadwal=?')->execute([(string)$scheduleId]);
        $pdo->prepare('DELETE FROM cbt_jadwal WHERE id_jadwal=?')->execute([$scheduleId]);
    }
    foreach ($created['bank'] as $bankId) {
        foreach ($pdo->query("SELECT file,file_a,file_b,file_c,file_d,file_e FROM cbt_soal WHERE bank_id=$bankId")->fetchAll(PDO::FETCH_ASSOC) as $row) foreach ($row as $path) removeB7File($path);
        $pdo->prepare('DELETE FROM cbt_soal WHERE bank_id=?')->execute([$bankId]);
        $pdo->prepare('DELETE FROM cbt_bank_soal WHERE id_bank=?')->execute([$bankId]);
    }
    foreach ($created['proctor'] as $id) $pdo->prepare('DELETE FROM cbt_pengawas WHERE id_pengawas=?')->execute([$id]);
    foreach ($created['student'] as $id) {
        $pdo->prepare('DELETE FROM cbt_nomor_peserta WHERE id_siswa=?')->execute([$id]);
        $pdo->prepare('DELETE FROM cbt_sesi_siswa WHERE siswa_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM kelas_siswa WHERE id_siswa=?')->execute([$id]);
    }
    foreach (['jenis' => 'cbt_jenis', 'ruang' => 'cbt_ruang', 'sesi' => 'cbt_sesi'] as $key => $table) {
        $idColumn = 'id_' . $key;
        foreach ($created[$key] as $id) $pdo->prepare("DELETE FROM $table WHERE $idColumn=?")->execute([$id]);
    }
    if ($tokenRow) {
        $pdo->prepare('UPDATE cbt_token SET token=?,auto=?,jarak=?,updated=? WHERE id_token=?')->execute([$tokenRow['token'], $tokenRow['auto'], $tokenRow['jarak'], $tokenRow['updated'], $tokenRow['id_token']]);
    } else {
        $pdo->exec('DELETE FROM cbt_token');
    }
    foreach ($created['mapel'] as $id) $pdo->prepare('DELETE FROM master_mapel WHERE id_mapel=?')->execute([$id]);
    foreach ($created['user'] as $id) { $pdo->exec("DELETE FROM users_groups WHERE user_id=$id"); $pdo->exec("DELETE FROM log WHERE id_user=$id"); $pdo->exec("DELETE FROM users WHERE id=$id"); }
    foreach ($created['jabatan'] as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru=?')->execute([$id]);
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([$id]);
    foreach ($created['class'] as $id) $pdo->prepare('DELETE FROM master_kelas WHERE id_kelas=?')->execute([$id]);
    foreach ($created['student'] as $id) $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa=?')->execute([$id]);
    foreach ($created['file'] as $file) if (is_file($file)) @unlink($file);
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 7 CBT Lengkap Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b7_anon_' . getmypid() . '.txt'; $tokens['anon'] = '';
checkB7('Anonymous CBT API -> 401', apiB7('anon', 'GET', '/cbt/overview')['code'] === 401);
$source = file_get_contents(__DIR__ . '/../frontend/src/features/cbt/CbtPage.tsx');
checkB7('Classic CBT escape links removed from SPA', !preg_match('#/(cbtbanksoal|cbtjadwal|cbttoken|cbtstatus)#', $source));

$classA = seedClassB7('A'); $classB = seedClassB7('B');
$guruA = seedGuruB7('GuruA', $classA); $guruB = seedGuruB7('GuruB', $classB);
$principal = seedGuruB7('Kepsek', $classA, 1);
$studentA = seedStudentB7('SiswaA', $classA); $studentA2 = seedStudentB7('SiswaA2', $classA); $studentB = seedStudentB7('SiswaB', $classB);
$siswa = seedUserB7('siswa', 'siswa'); $parent = seedUserB7('ortu', 'orangtua');
foreach ([['admin', 'admin', 'admin123'], ['guruA', $guruA[0], $guruA[1]], ['guruB', $guruB[0], $guruB[1]], ['kepsek', $principal[0], $principal[1]], ['siswa', $siswa[0], $siswa[1]], ['ortu', $parent[0], $parent[1]]] as [$role, $identity, $password]) loginB7($role, $identity, $password);
$spa = requestB7('admin', 'GET', '/app/cbt');
checkB7('Authenticated /app/cbt returns React shell', $spa['code'] === 200 && strpos($spa['body'], 'id="root"') !== false);

// Global masters: create, update, reference protection, and delete.
$masterPayloads = [
    'jenis' => ['nama_jenis' => $marker . ' Ulangan', 'kode_jenis' => substr($marker, 0, 10)],
    'ruang' => ['nama_ruang' => $marker . ' Ruang', 'kode_ruang' => substr($marker, 0, 10)],
    'sesi' => ['nama_sesi' => $marker . ' Sesi', 'kode_sesi' => substr($marker, 0, 10), 'waktu_mulai' => '07:30', 'waktu_akhir' => '09:30', 'aktif' => 1],
];
$masterIds = [];
foreach ($masterPayloads as $type => $payload) {
    $r = apiB7('admin', 'POST', "/cbt/master/$type/save", $payload); $id = (int)($r['json']['data']['id'] ?? 0);
    if ($id) { $created[$type][] = $id; $masterIds[$type] = $id; }
    checkB7("Admin creates CBT $type", $r['code'] === 201 && $id > 0, "HTTP {$r['code']}");
    $payload['id'] = $id; $payload['nama_' . $type] = $marker . ' ' . ucfirst($type) . ' Edit';
    checkB7("Admin updates CBT $type", apiB7('admin', 'POST', "/cbt/master/$type/save", $payload)['code'] === 201);
}
checkB7('Ordinary guru cannot manage global CBT masters', apiB7('guruA', 'POST', '/cbt/master/jenis/save', $masterPayloads['jenis'])['code'] === 403);

// Token compatibility and settings.
$r = apiB7('admin', 'POST', '/cbt/token/refresh', []);
checkB7('Fase 6 token refresh remains compatible (6 chars)', $r['code'] === 200 && strlen($r['json']['data']['token'] ?? '') === 6);
checkB7('Admin saves automatic token settings', apiB7('admin', 'POST', '/cbt/token/settings', ['auto' => 1, 'jarak' => 20])['code'] === 200);
checkB7('Ordinary guru cannot refresh global token', apiB7('guruA', 'POST', '/cbt/token/refresh', [])['code'] === 403);

// Participant numbers and room/session placement.
checkB7('Admin generates participant numbers', apiB7('admin', 'POST', '/cbt/participants/generate-numbers', ['id_kelas' => $classA, 'prefix' => 'T'])['code'] === 200);
$r = apiB7('admin', 'POST', '/cbt/participants/number', ['id_siswa' => $studentA, 'nomor_peserta' => $marker . '-01']);
checkB7('Admin edits participant number', $r['code'] === 200 && $r['json']['data']['nomor_peserta'] === $marker . '-01');
checkB7('Admin bulk-places class participants', apiB7('admin', 'POST', '/cbt/placements/generate', ['id_kelas' => $classA, 'ruang_id' => $masterIds['ruang'], 'sesi_id' => $masterIds['sesi']])['json']['data']['processed'] === 2);
$participants = apiB7('admin', 'GET', '/cbt/participants?id_kelas=' . $classA);
checkB7('Participant list includes number and placement', $participants['code'] === 200 && count($participants['json']['data'] ?? []) === 2 && ($participants['json']['data'][0]['nama_ruang'] ?? '') !== '');

// Bank CRUD with strict teacher ownership.
$bankPayload = ['bank_kode' => $marker . 'A', 'bank_nama' => $marker . ' Bank A', 'bank_level' => '1', 'bank_mapel_id' => $mapelId, 'bank_kelas' => [$classA], 'opsi' => 5, 'kkm' => 70, 'status' => 1,
    'tampil_pg' => 1, 'tampil_kompleks' => 1, 'tampil_jodohkan' => 1, 'tampil_isian' => 1, 'tampil_esai' => 1,
    'bobot_pg' => 10, 'bobot_kompleks' => 10, 'bobot_jodohkan' => 10, 'bobot_isian' => 10, 'bobot_esai' => 20];
$r = apiB7('guruA', 'POST', '/cbt/banks/save', $bankPayload); $bankA = (int)($r['json']['data']['id'] ?? 0); if ($bankA) $created['bank'][] = $bankA;
checkB7('Guru A creates own bank for assigned mapel/class', $r['code'] === 201 && $bankA > 0, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
$bankPayload['id'] = $bankA; $bankPayload['bank_nama'] = $marker . ' Bank A Edit';
checkB7('Guru A updates own bank', apiB7('guruA', 'POST', '/cbt/banks/save', $bankPayload)['code'] === 201);
$bankPayloadB = $bankPayload; $bankPayloadB['id'] = 0; $bankPayloadB['bank_kode'] = $marker . 'B'; $bankPayloadB['bank_nama'] = $marker . ' Bank B'; $bankPayloadB['bank_kelas'] = [$classB];
$bankPayloadB['tampil_kompleks'] = 0; $bankPayloadB['tampil_jodohkan'] = 0; $bankPayloadB['tampil_isian'] = 0; $bankPayloadB['tampil_esai'] = 0;
$r = apiB7('guruB', 'POST', '/cbt/banks/save', $bankPayloadB); $bankB = (int)($r['json']['data']['id'] ?? 0); if ($bankB) $created['bank'][] = $bankB;
checkB7('Guru B creates own bank', $r['code'] === 201 && $bankB > 0, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
checkB7('Guru B creates own bank question', apiB7('guruB', 'POST', '/cbt/questions/save', ['bank_id' => $bankB, 'jenis' => 1, 'nomor_soal' => 1, 'soal' => 'Soal milik Guru B', 'opsi_a' => 'A', 'opsi_b' => 'B', 'jawaban' => 'B', 'tampilkan' => 1])['code'] === 201);
checkB7('Guru B cannot modify Guru A bank', apiB7('guruB', 'POST', '/cbt/banks/save', $bankPayload)['code'] === 403);
checkB7('Guru A cannot create bank for unassigned class', apiB7('guruA', 'POST', '/cbt/banks/save', array_merge($bankPayload, ['id' => 0, 'bank_kode' => $marker . 'X', 'bank_kelas' => [$classB]]))['code'] === 403);

// Five question types, KaTeX and XSS sanitization.
$questionIds = [];
$questionInputs = [
    1 => ['soal' => '<script>alert(1)</script><img src=x onerror=alert(1)> Hitung $x^2 + 2x + 1$', 'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'opsi_e' => 'E', 'jawaban' => 'A'],
    2 => ['soal' => 'Pilih jawaban kompleks $A \\cup B$', 'opsi_a' => 'A', 'opsi_b' => 'B', 'opsi_c' => 'C', 'opsi_d' => 'D', 'opsi_e' => 'E', 'jawaban' => '["A","C"]'],
    3 => ['soal' => 'Jodohkan pasangan berikut', 'jawaban' => '[["A","1"],["B","2"]]'],
    4 => ['soal' => 'Ibu kota Indonesia?', 'jawaban' => 'Jakarta|DKI'],
    5 => ['soal' => 'Jelaskan konsep $E=mc^2$', 'jawaban' => 'Rubrik energi dan massa'],
];
foreach ($questionInputs as $type => $input) {
    $r = apiB7('guruA', 'POST', '/cbt/questions/save', array_merge($input, ['bank_id' => $bankA, 'jenis' => $type, 'nomor_soal' => 1, 'tampilkan' => 1]));
    $id = (int)($r['json']['data']['id'] ?? 0); if ($id) $questionIds[$type] = $id;
    checkB7("Guru A creates question type $type", $r['code'] === 201 && $id > 0, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
}
$storedQuestion = $pdo->query("SELECT soal FROM cbt_soal WHERE id_soal=" . (int)$questionIds[1])->fetchColumn();
checkB7('KaTeX content retained while script/event XSS removed', strpos($storedQuestion, '$x^2') !== false && stripos($storedQuestion, '<script') === false && stripos($storedQuestion, 'onerror') === false);
$bankRow = $pdo->query("SELECT status_soal,jml_soal,jml_kompleks,jml_jodohkan,jml_isian,jml_esai FROM cbt_bank_soal WHERE id_bank=$bankA")->fetch(PDO::FETCH_ASSOC);
checkB7('Bank completeness counts all five question types', (int)$bankRow['status_soal'] === 1 && (int)$bankRow['jml_soal'] === 1 && (int)$bankRow['jml_esai'] === 1);
checkB7('Guru B cannot read/edit Guru A questions', apiB7('guruB', 'GET', '/cbt/questions?bank_id=' . $bankA)['code'] === 403 && apiB7('guruB', 'POST', '/cbt/questions/delete', ['id' => $questionIds[1]])['code'] === 403);

// Private validated question media.
$privateDir = __DIR__ . '/../application/cache/cbt_private/soal'; if (!is_dir($privateDir)) @mkdir($privateDir, 0775, true); @chgrp($privateDir, 'www-data'); @chmod($privateDir, 02775);
$png = tempnam(sys_get_temp_dir(), 'b7png'); file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')); $created['file'][] = $png;
$r = apiB7('guruA', 'POST', '/cbt/questions/save', null, ['fields' => ['id' => $questionIds[1], 'bank_id' => $bankA, 'jenis' => 1, 'nomor_soal' => 1, 'soal' => $questionInputs[1]['soal'], 'jawaban' => 'A', 'opsi_a' => 'A', 'opsi_b' => 'B', 'tampilkan' => 1], 'field' => 'media', 'path' => $png, 'name' => 'soal.png', 'mime' => 'image/png']);
$mediaPath = (string)$pdo->query("SELECT file FROM cbt_soal WHERE id_soal=" . (int)$questionIds[1])->fetchColumn();
checkB7('Authorized question media upload succeeds', $r['code'] === 201 && strpos($mediaPath, 'application/cache/cbt_private/') === 0, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
$directMedia = requestB7('anon', 'GET', '/' . $mediaPath);
$authorizedMedia = apiB7('guruA', 'GET', '/cbt/media?id=' . $questionIds[1]);
checkB7('Question media is private directly and authorized via API', $directMedia['code'] === 404 && $authorizedMedia['code'] === 200 && strpos($authorizedMedia['type'], 'image/png') !== false);
$bad = tempnam(sys_get_temp_dir(), 'b7bad'); file_put_contents($bad, '<?php echo 1;'); $created['file'][] = $bad;
checkB7('Invalid question media extension/MIME rejected', apiB7('guruA', 'POST', '/cbt/questions/save', null, ['fields' => ['bank_id' => $bankA, 'jenis' => 4, 'nomor_soal' => 99, 'soal' => 'Bad', 'jawaban' => 'Bad'], 'field' => 'media', 'path' => $bad, 'name' => 'bad.php', 'mime' => 'text/x-php'])['code'] === 422);

// Native import/export.
$csv = tempnam(sys_get_temp_dir(), 'b7csv');
$handle = fopen($csv, 'w'); fputcsv($handle, ['jenis', 'nomor_soal', 'soal', 'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e', 'jawaban', 'kesulitan']);
fputcsv($handle, [4, 2, 'Impor isian $2+2$', '', '', '', '', '', '4', 1]);
fputcsv($handle, [4, 3, 'Impor isian kedua', '', '', '', '', '', 'Lima', 1]); fclose($handle); $created['file'][] = $csv;
$r = apiB7('guruA', 'POST', '/cbt/questions/import', null, ['fields' => ['bank_id' => $bankA], 'field' => 'file', 'path' => $csv, 'name' => 'soal.csv', 'mime' => 'text/csv']);
checkB7('Native CSV question import succeeds', $r['code'] === 200 && (int)($r['json']['data']['imported'] ?? 0) === 2, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
$exportCsv = apiB7('guruA', 'GET', '/cbt/questions/export?bank_id=' . $bankA . '&format=csv');
$exportXlsx = apiB7('guruA', 'GET', '/cbt/questions/export?bank_id=' . $bankA . '&format=xlsx');
checkB7('Native CSV/XLSX question exports succeed', $exportCsv['code'] === 200 && strpos($exportCsv['body'], 'nomor_soal') !== false && $exportXlsx['code'] === 200 && strpos($exportXlsx['body'], 'PK') === 0);
$importedId = (int)$pdo->query("SELECT id_soal FROM cbt_soal WHERE bank_id=$bankA AND jenis=4 AND nomor_soal=2")->fetchColumn();
checkB7('Unused imported question can be deleted', $importedId > 0 && apiB7('guruA', 'POST', '/cbt/questions/delete', ['id' => $importedId])['code'] === 200);

// Schedule CRUD and proctor assignment.
$schedulePayload = ['id_bank' => $bankA, 'id_jenis' => $masterIds['jenis'], 'tgl_mulai' => '2099-01-01 07:30', 'tgl_selesai' => '2099-01-01 09:30', 'durasi_ujian' => 90, 'jam_ke' => 1, 'jarak' => 15, 'acak_soal' => 1, 'acak_opsi' => 1, 'token' => 1, 'reset_login' => 1, 'status' => 1];
$r = apiB7('admin', 'POST', '/cbt/schedules/save', $schedulePayload); $scheduleA = (int)($r['json']['data']['id'] ?? 0); if ($scheduleA) $created['schedule'][] = $scheduleA;
checkB7('Admin creates exam schedule', $r['code'] === 201 && $scheduleA > 0, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
$schedulePayload['id'] = $scheduleA; $schedulePayload['durasi_ujian'] = 100;
checkB7('Admin updates schedule time allocation', apiB7('admin', 'POST', '/cbt/schedules/save', $schedulePayload)['code'] === 201);
checkB7('Admin activates/deactivates schedule', apiB7('admin', 'POST', '/cbt/schedules/status', ['id' => $scheduleA, 'aktif' => 0])['code'] === 200 && apiB7('admin', 'POST', '/cbt/schedules/status', ['id' => $scheduleA, 'aktif' => 1])['code'] === 200);
checkB7('Ordinary guru cannot create global schedule', apiB7('guruA', 'POST', '/cbt/schedules/save', array_merge($schedulePayload, ['id' => 0, 'id_bank' => $bankB]))['code'] === 403);
$r = apiB7('admin', 'POST', '/cbt/proctors/save', ['id_jadwal' => $scheduleA, 'id_guru' => $guruA[3], 'id_ruang' => $masterIds['ruang'], 'id_sesi' => $masterIds['sesi']]); $proctorId = $r['json']['data']['id_pengawas'] ?? '';
if ($proctorId) $created['proctor'][] = $proctorId;
checkB7('Admin assigns Guru A as proctor', $r['code'] === 201 && $proctorId !== '');
$proctors = apiB7('guruA', 'GET', '/cbt/proctors?id_jadwal=' . $scheduleA);
checkB7('Assigned proctor can list own assignment', $proctors['code'] === 200 && count($proctors['json']['data'] ?? []) === 1);
$r = apiB7('admin', 'POST', '/cbt/proctors/save', ['id_jadwal' => $scheduleA, 'id_guru' => $guruB[3], 'id_ruang' => $masterIds['ruang'], 'id_sesi' => $masterIds['sesi']]); $tempProctor = $r['json']['data']['id_pengawas'] ?? ''; if ($tempProctor) $created['proctor'][] = $tempProctor;
checkB7('Admin can delete proctor assignment', $tempProctor !== '' && apiB7('admin', 'POST', '/cbt/proctors/delete', ['id_pengawas' => $tempProctor])['code'] === 200);

// Pre-generated packages: batched, stable and idempotent.
$progress = apiB7('admin', 'GET', '/cbt/packages/progress?id_jadwal=' . $scheduleA);
checkB7('Package progress starts empty for two eligible students', $progress['code'] === 200 && (int)($progress['json']['data']['total_peserta'] ?? 0) === 2 && (int)($progress['json']['data']['expected_per_peserta'] ?? 0) === 5);
$r1 = apiB7('guruA', 'POST', '/cbt/packages/pre-generate', ['id_jadwal' => $scheduleA, 'offset' => 0, 'limit' => 1]);
$r2 = apiB7('guruA', 'POST', '/cbt/packages/pre-generate', ['id_jadwal' => $scheduleA, 'offset' => 1, 'limit' => 1]);
checkB7('Assigned proctor pre-generates packages in batches', $r1['code'] === 200 && $r2['code'] === 200 && (int)($r2['json']['data']['prepared'] ?? 0) === 2 && (int)($r1['json']['data']['created'] ?? 0) === 5, "HTTP {$r1['code']}/{$r2['code']} " . ($r2['json']['message'] ?? ''));
$before = $pdo->query("SELECT id_soal_siswa,id_soal,no_soal_alias,jawaban_siswa FROM cbt_soal_siswa WHERE id_jadwal=$scheduleA ORDER BY id_soal_siswa")->fetchAll(PDO::FETCH_ASSOC);
$r3 = apiB7('guruA', 'POST', '/cbt/packages/pre-generate', ['id_jadwal' => $scheduleA, 'offset' => 0, 'limit' => 100]);
$after = $pdo->query("SELECT id_soal_siswa,id_soal,no_soal_alias,jawaban_siswa FROM cbt_soal_siswa WHERE id_jadwal=$scheduleA ORDER BY id_soal_siswa")->fetchAll(PDO::FETCH_ASSOC);
checkB7('Pre-generate is idempotent and preserves existing package rows', $r3['code'] === 200 && (int)($r3['json']['data']['created'] ?? 0) === 0 && $before === $after && count($after) === 10);
checkB7('Unassigned Guru B cannot pre-generate Guru A schedule', apiB7('guruB', 'POST', '/cbt/packages/pre-generate', ['id_jadwal' => $scheduleA, 'offset' => 0, 'limit' => 1])['code'] === 403);

// Live state, reset login, force finish, scoring and essay correction.
foreach ($pdo->query("SELECT id_soal_siswa,jenis_soal,jawaban_benar FROM cbt_soal_siswa WHERE id_jadwal=$scheduleA AND id_siswa=$studentA")->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $answer = (int)$row['jenis_soal'] === 5 ? 'Jawaban esai siswa' : $row['jawaban_benar'];
    if ((int)$row['jenis_soal'] === 4) $answer = explode('|', $answer)[0];
    $pdo->prepare('UPDATE cbt_soal_siswa SET jawaban_siswa=? WHERE id_soal_siswa=?')->execute([$answer, $row['id_soal_siswa']]);
}
$maxDuration = (int)$pdo->query('SELECT COALESCE(MAX(id_durasi),0) FROM cbt_durasi_siswa')->fetchColumn();
$pdo->prepare('INSERT INTO cbt_durasi_siswa (id_durasi,id_siswa,id_jadwal,status,mulai,lama_ujian,reset) VALUES (?,?,?,?,?,?,?)')->execute([$maxDuration + 1, $studentA, $scheduleA, 1, date('Y-m-d H:i:s'), '00:10:00', 0]);
$pdo->prepare('INSERT INTO log_ujian (id_siswa,id_jadwal,log_type,log_desc,address,agent,device,reset) VALUES (?,?,?,?,?,?,?,?)')->execute([$studentA, $scheduleA, 6, 'Keluar aplikasi', '127.0.0.1', 'test', 'test', 0]);
$live = apiB7('guruA', 'GET', '/cbt/execution/status?id_jadwal=' . $scheduleA);
$liveA = null; foreach ($live['json']['data']['items'] ?? [] as $row) if ((int)$row['id_siswa'] === $studentA) $liveA = $row;
checkB7('Live status reports app-exit violation', $live['code'] === 200 && ($liveA['status'] ?? '') === 'pelanggaran' && (int)($liveA['terjawab'] ?? 0) === 5);
checkB7('Unassigned Guru B cannot view Guru A live status', apiB7('guruB', 'GET', '/cbt/execution/status?id_jadwal=' . $scheduleA)['code'] === 403);
$answerSnapshot = $pdo->query("SELECT id_soal_siswa,jawaban_siswa FROM cbt_soal_siswa WHERE id_jadwal=$scheduleA AND id_siswa=$studentA ORDER BY id_soal_siswa")->fetchAll(PDO::FETCH_ASSOC);
checkB7('Proctor reset login/unlock succeeds', apiB7('guruA', 'POST', '/cbt/proktor/action', ['id_jadwal' => $scheduleA, 'id_siswa' => $studentA, 'aksi' => 'reset_login', 'alasan' => 'Reset login uji regresi'])['code'] === 200);
$duration = $pdo->query("SELECT status,reset FROM cbt_durasi_siswa WHERE id_jadwal=$scheduleA AND id_siswa=$studentA")->fetch(PDO::FETCH_ASSOC);
$answerAfterReset = $pdo->query("SELECT id_soal_siswa,jawaban_siswa FROM cbt_soal_siswa WHERE id_jadwal=$scheduleA AND id_siswa=$studentA ORDER BY id_soal_siswa")->fetchAll(PDO::FETCH_ASSOC);
checkB7('Reset login preserves package and answers', (int)$duration['status'] === 0 && (int)$duration['reset'] === 1 && $answerSnapshot === $answerAfterReset);
$auditActor = (int)$pdo->query("SELECT created_by FROM cbt_proktor_audit WHERE id_jadwal=$scheduleA AND id_siswa=$studentA AND aksi='reset_login' ORDER BY id DESC LIMIT 1")->fetchColumn();
checkB7('Proctor audit records the authenticated actor', $auditActor === (int)$guruA[2], "actor=$auditActor user={$guruA[2]}");
$pdo->prepare('UPDATE cbt_durasi_siswa SET status=1,mulai=?,selesai=NULL WHERE id_jadwal=? AND id_siswa=?')->execute([date('Y-m-d H:i:s'), $scheduleA, $studentA]);
checkB7('Proctor adds time transactionally', apiB7('guruA', 'POST', '/cbt/proktor/action', ['id_jadwal' => $scheduleA, 'id_siswa' => $studentA, 'aksi' => 'tambah_waktu', 'menit' => 15, 'alasan' => 'Tambahan waktu uji regresi'])['code'] === 200);
checkB7('Proctor force-finish recalculates score', apiB7('guruA', 'POST', '/cbt/proktor/action', ['id_jadwal' => $scheduleA, 'id_siswa' => $studentA, 'aksi' => 'force_selesai', 'alasan' => 'Paksa selesai uji regresi'])['code'] === 200);
$score = $pdo->query("SELECT * FROM cbt_nilai WHERE id_jadwal=$scheduleA AND id_siswa=$studentA")->fetch(PDO::FETCH_ASSOC);
$autoTotal = (float)$score['pg_nilai'] + (float)$score['kompleks_nilai'] + (float)$score['jodohkan_nilai'] + (float)$score['isian_nilai'] + (float)$score['essai_nilai'];
$scoreDebug = $pdo->query("SELECT id_soal,jenis_soal,jawaban_benar,jawaban_siswa,point_soal,nilai_otomatis,nilai_koreksi FROM cbt_soal_siswa WHERE id_jadwal=$scheduleA AND id_siswa=$studentA ORDER BY jenis_soal")->fetchAll(PDO::FETCH_ASSOC);
$scoreOk = abs($autoTotal - 40) < 0.001 && (int)$score['pg_benar'] === 1;
$scoreDetail = $scoreOk ? "total=$autoTotal" : 'total=' . $autoTotal . ' score=' . json_encode($score) . ' items=' . json_encode($scoreDebug);
checkB7('Automatic score matches four correct objective items', $scoreOk, $scoreDetail);
$essayPackage = $pdo->query("SELECT id_soal_siswa FROM cbt_soal_siswa WHERE id_jadwal=$scheduleA AND id_siswa=$studentA AND jenis_soal=5")->fetchColumn();
$r = apiB7('guruA', 'POST', '/cbt/correction/save', ['id_jadwal' => $scheduleA, 'id_siswa' => $studentA, 'items' => [['id_soal_siswa' => $essayPackage, 'nilai' => 15]]]);
checkB7('Teacher corrects essay and total is recalculated', $r['code'] === 200 && abs((float)($r['json']['data']['total'] ?? 0) - 55) < 0.001, "HTTP {$r['code']} total=" . ($r['json']['data']['total'] ?? ''));
checkB7('Guru B cannot correct Guru A student score', apiB7('guruB', 'POST', '/cbt/correction/save', ['id_jadwal' => $scheduleA, 'id_siswa' => $studentA, 'items' => [['id_soal_siswa' => $essayPackage, 'nilai' => 20]]])['code'] === 403);

// Results, item analysis, recap and administration print/export.
$results = apiB7('guruA', 'GET', '/cbt/results?id_jadwal=' . $scheduleA);
checkB7('Teacher reads own schedule results', $results['code'] === 200 && count($results['json']['data']['items'] ?? []) === 1 && abs((float)($results['json']['data']['items'][0]['total_nilai'] ?? 0) - 55) < 0.001);
checkB7('Guru B cannot read Guru A results', apiB7('guruB', 'GET', '/cbt/results?id_jadwal=' . $scheduleA)['code'] === 403);
$analysis = apiB7('guruA', 'GET', '/cbt/analysis?id_jadwal=' . $scheduleA);
$analysisItems = $analysis['json']['data']['items'] ?? [];
$distinctPackageQuestions = (int)$pdo->query("SELECT COUNT(DISTINCT ss.id_soal) FROM cbt_soal_siswa ss JOIN cbt_nilai n ON n.id_jadwal=ss.id_jadwal AND n.id_siswa=ss.id_siswa WHERE ss.id_jadwal=$scheduleA")->fetchColumn();
$analysisShape = count($analysisItems) === $distinctPackageQuestions && $distinctPackageQuestions >= 5;
foreach ($analysisItems as $item) {
    $analysisShape = $analysisShape && isset($item['tingkat_kesukaran'], $item['daya_pembeda'], $item['distribusi'])
        && is_numeric($item['tingkat_kesukaran']) && is_numeric($item['daya_pembeda']) && is_array($item['distribusi']);
}
checkB7('Item analysis returns difficulty, discrimination and distribution', $analysis['code'] === 200 && $analysisShape, "HTTP {$analysis['code']} items=" . count($analysisItems) . " distinct=$distinctPackageQuestions");
checkB7('Teacher generates transactional recap', apiB7('guruA', 'POST', '/cbt/rekap/generate', ['id_jadwal' => $scheduleA])['code'] === 201 && (int)$pdo->query("SELECT COUNT(*) FROM cbt_rekap_nilai WHERE id_jadwal=$scheduleA")->fetchColumn() === 2);
$rekap = apiB7('kepsek', 'GET', '/cbt/rekap');
checkB7('Kepsek can view cross-exam recap', $rekap['code'] === 200 && count($rekap['json']['data'] ?? []) >= 1);
$exportResult = apiB7('guruA', 'GET', '/cbt/results/export?id_jadwal=' . $scheduleA . '&format=xlsx');
checkB7('Results XLSX export succeeds', $exportResult['code'] === 200 && strpos($exportResult['body'], 'PK') === 0);
foreach (['kartu', 'absen', 'berita', 'pengawas'] as $printType) {
    $r = apiB7('guruA', 'GET', "/cbt/print?id_jadwal=$scheduleA&type=$printType");
    checkB7("Administration print data $printType", $r['code'] === 200 && ($r['json']['data']['type'] ?? '') === $printType);
}

// Retry and deletion/reference safeguards.
checkB7('Proctor retry resets completed exam package', apiB7('guruA', 'POST', '/cbt/proktor/action', ['id_jadwal' => $scheduleA, 'id_siswa' => $studentA, 'aksi' => 'ulang_ujian', 'alasan' => 'Ulang uji regresi'])['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM cbt_soal_siswa WHERE id_jadwal=$scheduleA AND id_siswa=$studentA")->fetchColumn() === 0);
checkB7('Referenced master cannot be deleted', apiB7('admin', 'POST', '/cbt/master/ruang/delete', ['id' => $masterIds['ruang']])['code'] === 409);
$schedulePayloadB = $schedulePayload; $schedulePayloadB['id'] = 0; $schedulePayloadB['id_bank'] = $bankB;
$r = apiB7('admin', 'POST', '/cbt/schedules/save', $schedulePayloadB); $scheduleB = (int)($r['json']['data']['id'] ?? 0); if ($scheduleB) $created['schedule'][] = $scheduleB;
checkB7('Admin creates Guru B schedule and deletes unused schedule', $r['code'] === 201 && $scheduleB > 0 && apiB7('admin', 'POST', '/cbt/schedules/delete', ['id' => $scheduleB])['code'] === 200);
foreach (['cbt_koreksi_audit', 'cbt_proktor_audit', 'cbt_rekap_nilai', 'cbt_nilai', 'cbt_durasi_siswa', 'cbt_soal_siswa', 'log_ujian', 'cbt_pengawas'] as $table) $pdo->prepare("DELETE FROM $table WHERE id_jadwal=?")->execute([$scheduleA]);
$pdo->prepare('DELETE FROM cbt_rekap WHERE id_jadwal=?')->execute([(string)$scheduleA]);
foreach ($created['student'] as $id) $pdo->prepare('DELETE FROM cbt_sesi_siswa WHERE siswa_id=?')->execute([$id]);
checkB7('Admin deletes schedule after execution fixtures are cleared', apiB7('admin', 'POST', '/cbt/schedules/delete', ['id' => $scheduleA])['code'] === 200);
foreach (['jenis', 'ruang', 'sesi'] as $type) checkB7("Admin deletes unreferenced CBT $type", apiB7('admin', 'POST', "/cbt/master/$type/delete", ['id' => $masterIds[$type]])['code'] === 200);
checkB7('Teacher soft-deletes own bank', apiB7('guruA', 'POST', '/cbt/banks/delete', ['id' => $bankA])['code'] === 200 && (int)$pdo->query("SELECT status FROM cbt_bank_soal WHERE id_bank=$bankA")->fetchColumn() === 0);

// Deny-by-default role matrix across management/proctor endpoints.
foreach (['siswa', 'ortu'] as $role) {
    foreach ([
        ['GET', '/cbt/overview', null],
        ['POST', '/cbt/master/jenis/save', $masterPayloads['jenis']],
        ['POST', '/cbt/banks/save', $bankPayload],
        ['POST', '/cbt/token/refresh', []],
        ['POST', '/cbt/proktor/action', ['id_jadwal' => $scheduleA, 'id_siswa' => $studentA, 'aksi' => 'reset_login', 'alasan' => 'forbidden']],
        ['GET', '/cbt/results?id_jadwal=' . $scheduleA, null],
    ] as [$method, $path, $body]) checkB7("$role denied $method $path -> 403", apiB7($role, $method, $path, $body)['code'] === 403);
}

@unlink($cookies['anon']); $cookies['anon'] = '';
echo $fails === 0 ? "\n== BATCH 7 CBT E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
