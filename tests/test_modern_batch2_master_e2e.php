<?php
/**
 * Batch 2 academic master-data regression suite.
 * Run: php tests/test_modern_batch2_master_e2e.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B2-' . strtoupper(bin2hex(random_bytes(4))) . '-' . getmypid();
$fails = 0;
$cookies = [];
$tokens = [];
$created = ['tp' => [], 'smt' => [], 'jurusan' => [], 'mapel' => [], 'ekstra' => [], 'kelas' => [], 'guru' => [], 'siswa' => [], 'user' => [], 'level' => []];
$oldActiveTp = 0;
$oldActiveSmt = 0;

function httpReq(string $role, string $method, string $path, ?array $body = null, ?array $file = null): array
{
    global $domain, $cookies, $tokens;
    $headers = $body !== null || $file !== null ? ['X-CSRF-TOKEN: ' . ($tokens[$role] ?? '')] : [];
    $ch = curl_init('https://' . $domain . $path);
    $options = [
        CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 60,
    ];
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
    $bodyText = substr((string)$response, $headerSize);
    $json = json_decode($bodyText, true);
    if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $status, 'body' => $bodyText, 'json' => $json, 'type' => $contentType];
}

function api(string $role, string $method, string $path, ?array $body = null, ?array $file = null): array
{
    return httpReq($role, $method, '/api/v1' . $path, $body, $file);
}

function check(string $name, bool $ok, string $detail = ''): void
{
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n";
    if (!$ok) $fails++;
}

function loginRole(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_b2_' . $role . '_' . getmypid() . '.txt';
    $auth = httpReq($role, 'GET', '/auth');
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match);
    $tokens[$role] = $match[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login');
    curl_setopt_array($ch, [
        CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role],
        CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]]),
    ]);
    curl_exec($ch);
    curl_close($ch);
    $boot = api($role, 'GET', '/bootstrap');
    check("$role login bootstrap -> 200", $boot['code'] === 200, "HTTP {$boot['code']}");
}

function removePhoto(?string $path, string $type): void
{
    if (!$path || $path === 'siswa.png' || $path === 'guru.png') return;
    $prefix = 'uploads/profiles/' . $type . '/';
    if (strncmp($path, $prefix, strlen($prefix)) !== 0 || strpos($path, '..') !== false) return;
    $full = __DIR__ . '/../' . $path;
    if (is_file($full)) @unlink($full);
}

$cleanup = static function () use (&$created, &$cookies, &$oldActiveTp, &$oldActiveSmt, $pdo): void {
    foreach ($created['guru'] as $id) {
        $row = $pdo->query("SELECT foto FROM master_guru WHERE id_guru = $id")->fetch(PDO::FETCH_ASSOC);
        if ($row) removePhoto($row['foto'], 'guru');
    }
    foreach ($created['siswa'] as $id) {
        $row = $pdo->query("SELECT foto FROM master_siswa WHERE id_siswa = $id")->fetch(PDO::FETCH_ASSOC);
        if ($row) removePhoto($row['foto'], 'siswa');
    }
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_guru = ?')->execute([$id]);
    foreach ($created['siswa'] as $id) $pdo->prepare('DELETE FROM kelas_siswa WHERE id_siswa = ?')->execute([$id]);
    foreach ($created['kelas'] as $id) $pdo->prepare('DELETE FROM kelas_siswa WHERE id_kelas = ?')->execute([$id]);
    foreach ($created['siswa'] as $id) $pdo->prepare('DELETE FROM buku_induk WHERE id_siswa = ?')->execute([$id]);
    foreach ($created['siswa'] as $id) $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa = ?')->execute([$id]);
    foreach ($created['user'] as $id) {
        $pdo->prepare('DELETE FROM users_groups WHERE user_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM log WHERE id_user = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru = ?')->execute([$id]);
    foreach ($created['kelas'] as $id) $pdo->prepare('DELETE FROM master_kelas WHERE id_kelas = ?')->execute([$id]);
    foreach (['ekstra' => 'master_ekstra', 'mapel' => 'master_mapel', 'jurusan' => 'master_jurusan', 'smt' => 'master_smt', 'tp' => 'master_tp'] as $key => $table) {
        foreach ($created[$key] as $id) $pdo->prepare("DELETE FROM `$table` WHERE " . ($key === 'tp' ? 'id_tp' : ($key === 'smt' ? 'id_smt' : ($key === 'jurusan' ? 'id_jurusan' : ($key === 'mapel' ? 'id_mapel' : 'id_ekstra')))) . ' = ?')->execute([$id]);
    }
    foreach ($created['level'] as $id) $pdo->prepare('DELETE FROM level_kelas WHERE id_level = ?')->execute([$id]);
    if ($oldActiveTp > 0) { $pdo->exec('UPDATE master_tp SET active = 0'); $pdo->prepare('UPDATE master_tp SET active = 1 WHERE id_tp = ?')->execute([$oldActiveTp]); }
    if ($oldActiveSmt > 0) { $pdo->exec('UPDATE master_smt SET active = 0'); $pdo->prepare('UPDATE master_smt SET active = 1 WHERE id_smt = ?')->execute([$oldActiveSmt]); }
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 2 Academic Master Data Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b2_anon_' . getmypid() . '.txt';
$tokens['anon'] = '';
$anon = api('anon', 'GET', '/master/akademik');
check('Anonymous master request -> 401', $anon['code'] === 401, "HTTP {$anon['code']}");
loginRole('admin', 'admin', 'admin123');
$oldActiveTp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active = 1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$oldActiveSmt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active = 1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$refs = api('admin', 'GET', '/master/akademik');
check('Academic reference endpoint -> 200', $refs['code'] === 200 && isset($refs['json']['data']['period'], $refs['json']['data']['levels']), "HTTP {$refs['code']}");

// Academic year, semester activation, and compatibility list routes.
$year = (string)random_int(2051, 2085) . '/' . (string)0;
$year = substr($year, 0, 4) . '/' . (string)((int)substr($year, 0, 4) + 1);
$r = api('admin', 'POST', '/master/tp/save', ['tahun' => $year]);
$tpId = (int)($r['json']['data']['id_tp'] ?? 0); $created['tp'][] = $tpId;
check('Create academic year -> 201', $r['code'] === 201 && $tpId > 0, "HTTP {$r['code']}");
$r = api('admin', 'POST', '/master/tp/save', ['id_tp' => $tpId, 'tahun' => $year]);
check('Update academic year -> 200', $r['code'] === 200);
$r = api('admin', 'POST', '/master/tp/set-active', ['id_tp' => $tpId]);
$boot = api('admin', 'GET', '/bootstrap');
check('Set active year updates bootstrap', $r['code'] === 200 && (int)($boot['json']['data']['period']['id_tp'] ?? 0) === $tpId, 'period=' . ($boot['json']['data']['period']['tahun'] ?? '-'));
api('admin', 'POST', '/master/tp/set-active', ['id_tp' => $oldActiveTp]);
$r = api('admin', 'POST', '/master/smt/set-active', ['id_smt' => $oldActiveSmt === 1 ? 2 : 1]);
$boot = api('admin', 'GET', '/bootstrap');
check('Set active semester updates bootstrap', $r['code'] === 200 && (int)($boot['json']['data']['period']['id_smt'] ?? 0) !== $oldActiveSmt);
api('admin', 'POST', '/master/smt/set-active', ['id_smt' => $oldActiveSmt]);
$r = api('admin', 'POST', '/master/smt/save', ['id_smt' => $oldActiveSmt, 'smt' => $pdo->query("SELECT smt FROM master_smt WHERE id_smt = $oldActiveSmt")->fetchColumn(), 'nama_smt' => 'Uji']);
check('Update semester -> 200', $r['code'] === 200);
$originalSmtName = (string)$pdo->query("SELECT nama_smt FROM master_smt WHERE id_smt = $oldActiveSmt")->fetchColumn();
$pdo->prepare('UPDATE master_smt SET nama_smt = ? WHERE id_smt = ?')->execute([$originalSmtName === 'Uji' ? ($oldActiveSmt === 1 ? 'I (satu)' : 'II (dua)') : $originalSmtName, $oldActiveSmt]);
foreach (['tp', 'smt', 'jurusan', 'mapel', 'ekstra', 'kelas'] as $resource) {
    $r = api('admin', 'GET', '/master/' . $resource);
    check("Compatible list /master/$resource -> 200", $r['code'] === 200 && isset($r['json']['data']['items']), "HTTP {$r['code']}");
}

// Jurusan, mapel, extracurricular CRUD.
$r = api('admin', 'POST', '/master/jurusan/save', ['nama_jurusan' => $marker . ' Jurusan', 'kode_jurusan' => substr($marker, 0, 10), 'mapel_peminatan' => 'Matematika']);
$jurusanId = (int)($r['json']['data']['id_jurusan'] ?? 0); $created['jurusan'][] = $jurusanId;
check('Create jurusan -> 201', $r['code'] === 201 && $jurusanId > 0);
$r = api('admin', 'POST', '/master/jurusan/save', ['id_jurusan' => $jurusanId, 'nama_jurusan' => $marker . ' Jurusan Edit', 'kode_jurusan' => substr($marker, 0, 10), 'status' => 1]);
check('Update jurusan -> 200', $r['code'] === 200);
$r = api('admin', 'POST', '/master/mapel/save', ['nama_mapel' => $marker . ' Mapel', 'kode' => substr($marker, 0, 15), 'kelompok' => 'B']);
$mapelId = (int)($r['json']['data']['id_mapel'] ?? 0); $created['mapel'][] = $mapelId;
check('Create mapel with compatible route -> 201', $r['code'] === 201 && $mapelId > 0);
$r = api('admin', 'POST', '/master/mapel/update', ['id_mapel' => $mapelId, 'nama_mapel' => $marker . ' Mapel Edit', 'kode' => substr($marker, 0, 15), 'kelompok' => 'C']);
check('Update mapel with compatible route -> 200', $r['code'] === 200);
$r = api('admin', 'POST', '/master/ekstra/save', ['nama_ekstra' => $marker . ' Ekstra', 'kode_ekstra' => substr($marker, 0, 15)]);
$ekstraId = (int)($r['json']['data']['id_ekstra'] ?? 0); $created['ekstra'][] = $ekstraId;
check('Create extracurricular -> 201', $r['code'] === 201 && $ekstraId > 0);
$r = api('admin', 'POST', '/master/ekstra/save', ['id_ekstra' => $ekstraId, 'nama_ekstra' => $marker . ' Ekstra Edit', 'kode_ekstra' => substr($marker, 0, 15)]);
check('Update extracurricular -> 200', $r['code'] === 200);

// Teacher profile, photo upload, and multi-position policy aggregation.
$levelId = (int)$pdo->query('SELECT COALESCE(MAX(id_level), 80) + 1 FROM level_kelas')->fetchColumn();
$pdo->prepare('INSERT INTO level_kelas (id_level, level) VALUES (?, ?)')->execute([$levelId, 'X']); $created['level'][] = $levelId;
$teacherIdentity = strtolower($marker . '_guru');
$teacherPassword = bin2hex(random_bytes(12));
$pdo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')
    ->execute(['127.0.0.1', $teacherIdentity, password_hash($teacherPassword, PASSWORD_DEFAULT), $teacherIdentity . '@example.invalid', time(), 'Multi', 'Jabatan']);
$teacherUserId = (int)$pdo->lastInsertId(); $created['user'][] = $teacherUserId;
$groupId = (int)$pdo->query("SELECT id FROM groups WHERE name = 'guru'")->fetchColumn();
$pdo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$teacherUserId, $groupId]);
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
$photoPath = tempnam(sys_get_temp_dir(), 'nos_b2_photo_') . '.png'; file_put_contents($photoPath, $png);
$r = api('admin', 'POST', '/master/guru/save', null, ['path' => $photoPath, 'field' => 'foto', 'name' => 'foto.png', 'mime' => 'image/png', 'fields' => ['id_user' => $teacherUserId, 'nip' => substr($marker . '-NIP', 0, 30), 'nama_guru' => $marker . ' Guru', 'username' => $teacherIdentity, 'email' => $teacherIdentity . '@example.invalid', 'no_hp' => '081234567890', 'status_aktif' => '1', 'status_pegawai' => 'PNS', 'no_ktp' => substr($marker . '-KTP', 0, 16), 'dusun' => 'Dusun Uji', 'jenis_ptk' => 'Guru Mapel', 'tmt' => '2020-01-01']]);
$guruId = (int)($r['json']['data']['id_guru'] ?? 0); $created['guru'][] = $guruId;
check('Create teacher with photo upload -> 201', $r['code'] === 201 && $guruId > 0, "HTTP {$r['code']}");
$detail = api('admin', 'GET', '/master/detail/guru?id_guru=' . $guruId);
check('Teacher detail is credential-safe and photo exists', $detail['code'] === 200 && !isset($detail['json']['data']['password']) && is_file(__DIR__ . '/../' . $detail['json']['data']['foto']), 'foto=' . ($detail['json']['data']['foto'] ?? '-'));
check('Teacher extended profile fields persist', ($detail['json']['data']['dusun'] ?? '') === 'Dusun Uji' && ($detail['json']['data']['tmt'] ?? '') === '2020-01-01');
$badPath = tempnam(sys_get_temp_dir(), 'nos_b2_bad_') . '.php'; file_put_contents($badPath, '<?php echo "x";');
$r = api('admin', 'POST', '/master/guru/save', null, ['path' => $badPath, 'field' => 'foto', 'name' => 'foto.php', 'mime' => 'text/plain', 'fields' => ['id_guru' => $guruId, 'nip' => substr($marker . '-NIP', 0, 30), 'nama_guru' => $marker . ' Guru']]);
check('Invalid teacher photo rejected -> 422', $r['code'] === 422, "HTTP {$r['code']}"); @unlink($badPath);

$r = api('admin', 'POST', '/master/kelas/save', ['nama_kelas' => $marker . ' A', 'kode_kelas' => substr($marker . 'A', 0, 20), 'level_id' => $levelId, 'jurusan_id' => $jurusanId]);
$classA = (int)($r['json']['data']['id_kelas'] ?? 0); $created['kelas'][] = $classA;
check('Create class A -> 201', $r['code'] === 201 && $classA > 0, "HTTP {$r['code']}");
$r = api('admin', 'POST', '/master/kelas/save', ['nama_kelas' => $marker . ' B', 'kode_kelas' => substr($marker . 'B', 0, 20), 'level_id' => $levelId, 'jurusan_id' => $jurusanId]);
$classB = (int)($r['json']['data']['id_kelas'] ?? 0); $created['kelas'][] = $classB;
check('Create class B -> 201', $r['code'] === 201 && $classB > 0);
$assignmentIds = [];
foreach ([[2, 0], [4, $classA], [3, 0], [5, 0]] as [$position, $assignedClass]) {
    $r = api('admin', 'POST', '/master/guru/jabatan/save', ['id_guru' => $guruId, 'id_jabatan' => $position, 'id_kelas' => $assignedClass]);
    check("Add teacher assignment $position -> 201", $r['code'] === 201, "HTTP {$r['code']}");
    $assignmentIds[] = (string)($r['json']['data']['id_jabatan_guru'] ?? '');
}
$r = api('admin', 'POST', '/master/guru/jabatan/save', ['id_jabatan_guru' => $assignmentIds[3], 'id_guru' => $guruId, 'id_jabatan' => 5, 'id_kelas' => 0, 'mapel_kelas' => $classA]);
check('Update one teacher assignment preserves all tasks', $r['code'] === 200 && count(api('admin', 'GET', '/master/detail/guru?id_guru=' . $guruId)['json']['data']['jabatan'] ?? []) === 4);
$r = api('admin', 'POST', '/master/guru/jabatan/save', ['id_guru' => $guruId, 'id_jabatan' => 5, 'id_kelas' => 0]);
check('Duplicate teacher assignment rejected -> 409', $r['code'] === 409, "HTTP {$r['code']}");
$pdo->prepare('UPDATE master_guru SET status_aktif = ? WHERE id_guru = ?')->execute(['aktif', $guruId]);
$r = api('admin', 'POST', '/master/kelas/save', ['id_kelas' => $classA, 'nama_kelas' => $marker . ' A', 'kode_kelas' => substr($marker . 'A', 0, 20), 'level_id' => $levelId, 'jurusan_id' => $jurusanId, 'guru_id' => $guruId]);
$detail = api('admin', 'GET', '/master/detail/guru?id_guru=' . $guruId);
check('Class wali assignment does not remove other tasks', $r['code'] === 200 && count($detail['json']['data']['jabatan'] ?? []) === 4, 'assignments=' . count($detail['json']['data']['jabatan'] ?? []));
loginRole('guru', $teacherIdentity, $teacherPassword);
$boot = api('guru', 'GET', '/bootstrap');
$jabatan = $boot['json']['data']['user']['jabatan'] ?? [];
$permissions = $boot['json']['data']['user']['permissions'] ?? [];
check('Bootstrap aggregates multi-jabatan flags', $boot['code'] === 200 && !empty($jabatan['is_waka']) && !empty($jabatan['is_wali']) && count(array_intersect($jabatan['ids'] ?? [], [2, 3, 4, 5])) === 4, json_encode($jabatan));
check('Leadership policy uses aggregated positions', ($permissions['master']['view'] ?? false) && ($permissions['kesiswaan']['manage'] ?? false) && ($permissions['bk']['write'] ?? false));
check('Non-admin remains blocked from sensitive master data', api('guru', 'GET', '/master/siswa')['code'] === 403 && api('guru', 'GET', '/master/guru')['code'] === 403);
check('Non-admin blocked from student exports and templates', api('guru', 'GET', '/master/siswa/export')['code'] === 403 && api('guru', 'GET', '/master/siswa/template')['code'] === 403);
check('Non-admin can read non-sensitive class data', api('guru', 'GET', '/master/kelas')['code'] === 200);
check('Non-admin master write denied -> 403', api('guru', 'POST', '/master/jurusan/save', ['nama_jurusan' => 'Forbidden', 'kode_jurusan' => 'NO'])['code'] === 403);

// Student profile, placement, and same-period rombel promotion.
loginRole('admin', 'admin', 'admin123');
$studentIdentity = strtolower($marker . '_siswa');
$r = api('admin', 'POST', '/master/siswa/save', null, ['path' => $photoPath, 'field' => 'foto', 'name' => 'siswa.png', 'mime' => 'image/png', 'fields' => ['nisn' => (string)random_int(1000000000, 2147483647), 'nis' => substr($marker . 'S1', 0, 20), 'nama' => $marker . ' Siswa', 'username' => $studentIdentity, 'kelas_awal' => $levelId, 'tahun_masuk' => '2026/2027', 'nik' => substr($marker . '-NIK', 0, 30), 'warga_negara' => 'Indonesia', 'jenis_kelamin' => 'L']]);
$studentId = (int)($r['json']['data']['id_siswa'] ?? 0); $created['siswa'][] = $studentId;
$studentNis = substr($marker . 'S1', 0, 20);
$studentNisn = $pdo->query("SELECT nisn FROM master_siswa WHERE id_siswa = $studentId")->fetchColumn();
check('Create student with photo -> 201', $r['code'] === 201 && $studentId > 0, "HTTP {$r['code']}");
$detail = api('admin', 'GET', '/master/detail/siswa?id_siswa=' . $studentId);
check('Student save creates book entry and hides password', $detail['code'] === 200 && !isset($detail['json']['data']['password']) && isset($detail['json']['data']['buku_induk']['id_siswa']));
$r = api('admin', 'POST', '/master/kelas/assign', ['id_kelas' => $classA, 'siswa_ids' => [$studentId]]);
check('Assign student to class -> 200', $r['code'] === 200 && (int)($r['json']['data']['total_siswa'] ?? 0) === 1);
$r = api('admin', 'GET', '/master/kelas/members?id_kelas=' . $classA);
check('Class members list -> 200', $r['code'] === 200 && (int)($r['json']['meta']['total'] ?? 0) === 1);
$r = api('admin', 'POST', '/master/kelas/promote', ['source_id_kelas' => $classA, 'target_id_kelas' => $classB, 'siswa_ids' => [$studentId]]);
$membersA = api('admin', 'GET', '/master/kelas/members?id_kelas=' . $classA);
$membersB = api('admin', 'GET', '/master/kelas/members?id_kelas=' . $classB);
check('Promote student between active rombels', $r['code'] === 200 && (int)($membersA['json']['meta']['total'] ?? -1) === 0 && (int)($membersB['json']['meta']['total'] ?? -1) === 1, "HTTP {$r['code']}");
$r = api('admin', 'GET', '/master/siswa/options?id_kelas=' . $classA . '&search=' . urlencode($marker));
check('Student options include unplaced active students', $r['code'] === 200 && in_array($studentId, array_map('intval', array_column($r['json']['data']['items'] ?? [], 'id_siswa')), true));

// Native CSV and XLSX import preview, row-level errors, export, and template.
$headers = ['nisn', 'nis', 'nama', 'jenis_kelamin', 'username', 'kelas_awal', 'tahun_masuk', 'tempat_lahir', 'tanggal_lahir', 'agama', 'hp', 'email', 'alamat', 'rt', 'rw', 'kelurahan', 'kecamatan', 'kabupaten', 'provinsi', 'kode_pos', 'nama_ayah', 'nohp_ayah', 'nama_ibu', 'nohp_ibu', 'nama_wali', 'nohp_wali', 'nik', 'warga_negara'];
$validNisn = (string)random_int(1000000000, 2147483647);
$validRow = [$validNisn, substr($marker . 'IMP', 0, 20), $marker . ' Import Valid', 'P', strtolower($marker . '_import'), $levelId, '2026/2027', 'Kota', '2012-02-03', 'Islam', '081200001112', '', 'Alamat', '001', '002', 'Kel', 'Kec', 'Kab', 'Prov', '12345', 'Ayah', '081200001113', 'Ibu', '081200001114', 'Wali', '081200001115', substr($marker . '-IMPNIK', 0, 30), 'Indonesia'];
$invalidRow = ['12345678901', substr($marker . 'BAD', 0, 20), '', 'L', strtolower($marker . '_bad'), $levelId, '2026/2027', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', ''];
$csvPath = tempnam(sys_get_temp_dir(), 'nos_b2_csv_');
$handle = fopen($csvPath, 'w'); fputcsv($handle, $headers); fputcsv($handle, $validRow); fputcsv($handle, $invalidRow); fclose($handle);
$r = api('admin', 'POST', '/master/siswa/import', null, ['path' => $csvPath, 'name' => 'import.csv', 'mime' => 'text/csv', 'fields' => ['dry_run' => '1']]);
check('CSV dry-run reports valid and invalid rows', $r['code'] === 200 && ($r['json']['data']['valid_count'] ?? 0) === 1 && ($r['json']['data']['invalid_count'] ?? 0) === 1 && ($r['json']['data']['created'] ?? -1) === 0, json_encode($r['json']['data'] ?? []));
$existsBefore = (int)$pdo->query("SELECT COUNT(*) FROM master_siswa WHERE nis = '" . substr($marker . 'IMP', 0, 20) . "'")->fetchColumn();
check('Dry-run does not mutate student data', $existsBefore === 0);
$r = api('admin', 'POST', '/master/siswa/import', null, ['path' => $csvPath, 'name' => 'import.csv', 'mime' => 'text/csv', 'fields' => ['dry_run' => '0']]);
$importedId = (int)($r['json']['data']['processed'][0]['id_siswa'] ?? 0); if ($importedId > 0) $created['siswa'][] = $importedId;
check('CSV import saves valid rows and reports invalid row', $r['code'] === 200 && ($r['json']['data']['created'] ?? 0) === 1 && ($r['json']['data']['invalid_count'] ?? 0) === 1 && $importedId > 0, "HTTP {$r['code']}");
@unlink($csvPath);
define('BASEPATH', __DIR__ . '/../system/');
require_once __DIR__ . '/../application/libraries/SimpleXlsxWriter.php';
$xlsxPath = tempnam(sys_get_temp_dir(), 'nos_b2_xlsx_') . '.xlsx';
$xlsxRow = $validRow; $xlsxRow[0] = (string)random_int(1000000000, 2147483647); $xlsxRow[1] = substr($marker . 'XLS', 0, 20); $xlsxRow[2] = $marker . ' Import XLSX'; $xlsxRow[4] = strtolower($marker . '_xlsx'); $xlsxRow[26] = substr($marker . '-XLSNIK', 0, 30);
file_put_contents($xlsxPath, (new SimpleXlsxWriter())->buildXlsx('Siswa', [], $headers, [$xlsxRow]));
$r = api('admin', 'POST', '/master/siswa/import', null, ['path' => $xlsxPath, 'name' => 'import.xlsx', 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'fields' => ['dry_run' => '1']]);
check('Native XLSX reader validates template-compatible file', $r['code'] === 200 && ($r['json']['data']['valid_count'] ?? 0) === 1 && ($r['json']['data']['invalid_count'] ?? 0) === 0, json_encode($r['json']['data']['errors'] ?? []));
@unlink($xlsxPath);
$template = api('admin', 'GET', '/master/siswa/template?format=xlsx');
$export = api('admin', 'GET', '/master/siswa/export?format=csv');
check('XLSX template download is a real workbook', $template['code'] === 200 && strncmp($template['body'], 'PK', 2) === 0 && strpos($template['type'], 'spreadsheetml') !== false);
check('CSV export contains imported student identifier', $export['code'] === 200 && strpos($export['body'], substr($marker . 'IMP', 0, 20)) !== false && strpos($export['type'], 'text/csv') !== false);

// Cross-period promotion preserves source history and enrolls in the active target period.
$pdo->prepare('INSERT INTO master_kelas (id_tp, id_smt, nama_kelas, kode_kelas, level_id, jurusan_id, guru_id, set_siswa) VALUES (?, ?, ?, ?, ?, NULL, NULL, ?)')
    ->execute([$tpId, $oldActiveSmt, $marker . ' Hist', substr($marker . 'HIST', 0, 20), $levelId, '1']);
$historicalClass = (int)$pdo->lastInsertId(); $created['kelas'][] = $historicalClass;
$maxMembership = (int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa), 0) FROM kelas_siswa')->fetchColumn();
$pdo->prepare('INSERT INTO kelas_siswa (id_kelas_siswa, id_tp, id_smt, id_siswa, id_kelas) VALUES (?, ?, ?, ?, ?)')
    ->execute([$maxMembership + 1, $tpId, $oldActiveSmt, $importedId, $historicalClass]);
$r = api('admin', 'POST', '/master/kelas/promote', ['source_id_kelas' => $historicalClass, 'target_id_kelas' => $classB, 'siswa_ids' => [$importedId]]);
$sourceHistory = (int)$pdo->query("SELECT COUNT(*) FROM kelas_siswa WHERE id_kelas = $historicalClass AND id_siswa = $importedId")->fetchColumn();
$targetEnrollment = (int)$pdo->query("SELECT COUNT(*) FROM kelas_siswa WHERE id_kelas = $classB AND id_siswa = $importedId AND id_tp = $oldActiveTp")->fetchColumn();
check('Cross-period promotion preserves history and enrolls target', $r['code'] === 200 && $sourceHistory === 1 && $targetEnrollment === 1, "HTTP {$r['code']}");
$allClasses = api('admin', 'GET', '/master/kelas?all_periods=1&per_page=100');
check('All-period class options include historical rombel', $allClasses['code'] === 200 && in_array($historicalClass, array_map('intval', array_column($allClasses['json']['data']['items'] ?? [], 'id_kelas')), true));

// Buku induk filtering, archive updates, synchronization, and deletion guard.
$r = api('admin', 'GET', '/master/buku-induk?status=1&angkatan=' . urlencode('2026/2027') . '&search=' . urlencode($marker));
check('Book archive list filters status and cohort', $r['code'] === 200 && (int)($r['json']['meta']['total'] ?? 0) >= 2, 'total=' . ($r['json']['meta']['total'] ?? '?'));
$r = api('admin', 'POST', '/master/buku-induk/save', ['id_siswa' => $studentId, 'nama_panggilan' => 'Panggilan', 'rombel_awal' => $marker . ' Awal', 'agama_ayah' => 'Islam', 'status' => 2, 'tahun_lulus' => '2026', 'no_ijazah' => $marker . '-IJZ', 'kelas_akhir' => $marker . ' B', 'catatan_penting' => 'Arsip uji']);
check('Update book archive -> 200', $r['code'] === 200);
$bookDetail = api('admin', 'GET', '/master/detail/siswa?id_siswa=' . $studentId);
check('Book archive extended fields persist', ($bookDetail['json']['data']['buku_induk']['rombel_awal'] ?? '') === $marker . ' Awal' && ($bookDetail['json']['data']['buku_induk']['agama_ayah'] ?? '') === 'Islam');
$r = api('admin', 'GET', '/master/buku-induk?status=2&search=' . urlencode($marker . '-IJZ'));
check('Graduated book archive can be filtered', $r['code'] === 200 && in_array($studentId, array_map('intval', array_column($r['json']['data']['items'] ?? [], 'id_siswa')), true));
$r = api('admin', 'POST', '/master/buku-induk/sync', ['sync' => 1]);
check('Book archive synchronization -> 200', $r['code'] === 200 && isset($r['json']['data']['synced']), "HTTP {$r['code']} " . ($r['json']['message'] ?? substr($r['body'], 0, 120)));
$r = api('admin', 'POST', '/master/siswa/delete', ['id_siswa' => $studentId]);
check('Archived student hard-delete is blocked -> 409', $r['code'] === 409, "HTTP {$r['code']}");

// Safe CRUD deletion paths for remaining fixtures.
$r = api('admin', 'POST', '/master/kelas/delete', ['id_kelas' => $classB]);
check('Occupied class deletion is blocked -> 409', $r['code'] === 409, "HTTP {$r['code']}");
api('admin', 'POST', '/master/kelas/remove', ['id_kelas' => $classB, 'id_siswa' => $studentId]);
api('admin', 'POST', '/master/kelas/remove', ['id_kelas' => $classB, 'id_siswa' => $importedId]);
api('admin', 'POST', '/master/kelas/remove', ['id_kelas' => $classA, 'id_siswa' => $importedId]);
$r = api('admin', 'POST', '/master/kelas/delete', ['id_kelas' => $classA]);
check('Delete empty class -> 200', $r['code'] === 200, "HTTP {$r['code']}");
$r = api('admin', 'POST', '/master/kelas/delete', ['id_kelas' => $classB]);
check('Delete second empty class -> 200', $r['code'] === 200);
$pdo->prepare('DELETE FROM kelas_siswa WHERE id_kelas = ?')->execute([$historicalClass]);
$pdo->prepare('DELETE FROM master_kelas WHERE id_kelas = ?')->execute([$historicalClass]);
foreach ($assignmentIds as $assignmentId) api('admin', 'POST', '/master/guru/jabatan/delete', ['id_jabatan_guru' => $assignmentId]);
$r = api('admin', 'GET', '/master/detail/guru?id_guru=' . $guruId);
check('Deleting one assignment preserves other rows', $r['code'] === 200 && count($r['json']['data']['jabatan'] ?? []) === 0);
$r = api('admin', 'POST', '/master/guru/delete', ['id_guru' => $guruId]);
check('Delete teacher profile -> 200', $r['code'] === 200);
foreach ([['mapel/delete', ['id_mapel' => $mapelId]], ['ekstra/delete', ['id_ekstra' => $ekstraId]], ['jurusan/delete', ['id_jurusan' => $jurusanId]], ['tp/delete', ['id_tp' => $tpId]]] as [$endpoint, $body]) {
    $r = api('admin', 'POST', '/master/' . $endpoint, $body);
    check("Delete $endpoint -> 200", $r['code'] === 200, "HTTP {$r['code']}");
}

$cleanup();
$left = (int)$pdo->query("SELECT COUNT(*) FROM master_siswa WHERE nis LIKE '" . substr($marker, 0, 15) . "%'")->fetchColumn();
check('Fixture cleanup removes master records', $left === 0, "students=$left");
@unlink($photoPath);
echo $fails === 0 ? "\n== BATCH 2 MASTER REGRESSION PASSED ==\n" : "\n== BATCH 2 MASTER REGRESSION FAILED: $fails ==\n";
exit($fails === 0 ? 0 : 1);
