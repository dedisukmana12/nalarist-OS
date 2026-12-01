<?php
/**
 * Batch 3 attendance, WhatsApp Center and SDM GTK regression suite.
 * Run: php tests/test_modern_batch3_presensi_sdm_e2e.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B3-' . strtoupper(bin2hex(random_bytes(4))) . '-' . getmypid();
$fails = 0;
$cookies = []; $tokens = [];
$created = ['user' => [], 'guru' => [], 'student' => [], 'class' => [], 'mapel' => [], 'level' => [], 'schedule' => [], 'kbm' => [], 'jabatan' => [], 'jurnal' => [], 'pegawai' => [], 'substitusi' => [], 'pkg' => [], 'cuti' => []];
$originalConfig = $pdo->query('SELECT * FROM presensi_config ORDER BY hari_ke')->fetchAll(PDO::FETCH_ASSOC);
$originalWa = $pdo->query('SELECT * FROM wa_config WHERE id = 1')->fetch(PDO::FETCH_ASSOC);

function requestB3(string $role, string $method, string $path, ?array $body = null): array
{
    global $domain, $cookies, $tokens;
    $headers = $body !== null ? ['X-CSRF-TOKEN: ' . ($tokens[$role] ?? '')] : [];
    $ch = curl_init('https://' . $domain . $path);
    $options = [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 60];
    if ($body !== null) { $options[CURLOPT_POSTFIELDS] = json_encode($body); $headers[] = 'Content-Type: application/json'; $headers[] = 'Accept: application/json'; }
    $options[CURLOPT_HTTPHEADER] = $headers; curl_setopt_array($ch, $options);
    $response = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $size = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE); curl_close($ch);
    $text = substr((string)$response, $size); $json = json_decode($text, true);
    if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $status, 'body' => $text, 'json' => $json];
}
function apiB3(string $role, string $method, string $path, ?array $body = null): array { return requestB3($role, $method, '/api/v1' . $path, $body); }
function checkB3(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail ? " — $detail" : '') . "\n"; if (!$ok) $fails++; }
function loginB3(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_b3_' . $role . '_' . getmypid() . '.txt'; $tokens[$role] = '';
    $auth = requestB3($role, 'GET', '/auth'); preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match); $tokens[$role] = $match[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login');
    curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]);
    curl_exec($ch); curl_close($ch);
    $boot = apiB3($role, 'GET', '/bootstrap'); checkB3("$role login/bootstrap -> 200", $boot['code'] === 200, "HTTP {$boot['code']}");
}
function seedStaffB3(string $suffix, int $position, ?int $classId = null, ?int $mapelId = null): array
{
    global $pdo, $marker, $created;
    $identity = strtolower($marker . '_' . $suffix); $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')
        ->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Staff', $suffix]);
    $userId = (int)$pdo->lastInsertId(); $created['user'][] = $userId;
    $groupId = (int)$pdo->query("SELECT id FROM groups WHERE name = 'guru'")->fetchColumn();
    $pdo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$userId, $groupId]);
    $pdo->prepare('INSERT INTO master_guru (id_user, nip, nama_guru, username, no_hp, status_aktif) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$userId, substr($marker . $suffix, 0, 30), $marker . ' ' . $suffix, $identity, '081234567890', '1']);
    $guruId = (int)$pdo->lastInsertId(); $created['guru'][] = $guruId;
    $matrix = $mapelId ? serialize([['id_mapel' => $mapelId, 'kelas_mapel' => [['kelas' => $classId]]]]) : null;
    $assignmentId = bin2hex(random_bytes(16));
    $pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru, id_guru, id_jabatan, id_kelas, mapel_kelas, id_tp, id_smt) VALUES (?, ?, ?, ?, ?, (SELECT id_tp FROM master_tp WHERE active=1), (SELECT id_smt FROM master_smt WHERE active=1))')
        ->execute([$assignmentId, $guruId, $position, $position === 4 ? $classId : 0, $matrix]);
    $created['jabatan'][] = $assignmentId;
    return [$identity, $password, $userId, $guruId];
}
function seedStudentB3(string $suffix, int $classId): array
{
    global $pdo, $marker, $created;
    $nisn = random_int(1000000000, 2147483647); $nis = substr($marker . $suffix, 0, 20); $uid = strtolower($marker . '_' . $suffix);
    $pdo->prepare('INSERT INTO master_siswa (nisn, nis, nama, username, password, kelas_awal, nik, warga_negara, uid, nohp_ayah) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$nisn, $nis, $marker . ' ' . $suffix, $uid, 'x', 1, substr($marker . $suffix, 0, 30), 'Indonesia', $uid, '081234567891']);
    $id = (int)$pdo->lastInsertId(); $created['student'][] = $id;
    $tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1')->fetchColumn(); $smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1')->fetchColumn();
    $max = (int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa),0) FROM kelas_siswa')->fetchColumn();
    $pdo->prepare('INSERT INTO kelas_siswa (id_kelas_siswa,id_tp,id_smt,id_siswa,id_kelas) VALUES (?,?,?,?,?)')->execute([$max + 1, $tp, $smt, $id, $classId]);
    return [$id, $nis, $nisn];
}

$cleanup = static function () use (&$created, &$cookies, &$originalConfig, &$originalWa, $pdo, $marker): void {
    $pdo->prepare("DELETE FROM wa_outbox WHERE jenis='test_admin' AND pesan LIKE ?")->execute(['%' . $marker . '%']);
    foreach ($created['jurnal'] as $id) { $pdo->prepare('DELETE FROM presensi_kbm_siswa WHERE id_jurnal=?')->execute([$id]); $pdo->prepare('DELETE FROM presensi_kbm_jurnal WHERE id=?')->execute([$id]); }
    foreach ($created['student'] as $id) {
        $pdo->prepare('DELETE FROM presensi_gerbang WHERE id_siswa=?')->execute([$id]);
        $pdo->prepare('DELETE FROM presensi_izin_ortu WHERE id_siswa=?')->execute([$id]);
        $pdo->prepare('DELETE FROM wa_outbox WHERE id_siswa=?')->execute([$id]);
        $pdo->prepare('DELETE FROM kelas_siswa WHERE id_siswa=?')->execute([$id]);
        $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa=?')->execute([$id]);
    }
    foreach ($created['class'] as $id) { $pdo->prepare('DELETE FROM presensi_token_kelas WHERE id_kelas=?')->execute([$id]); $pdo->prepare('DELETE FROM kelas_siswa WHERE id_kelas=?')->execute([$id]); $pdo->prepare('DELETE FROM master_kelas WHERE id_kelas=?')->execute([$id]); }
    foreach ($created['schedule'] as $id) $pdo->prepare('DELETE FROM kelas_jadwal_mapel WHERE id_jadwal=?')->execute([$id]);
    foreach ($created['kbm'] as $id) $pdo->prepare('DELETE FROM kelas_jadwal_kbm WHERE id_kbm=?')->execute([$id]);
    foreach ($created['substitusi'] as $id) $pdo->prepare('DELETE FROM sdm_substitusi_piket WHERE id=?')->execute([$id]);
    foreach ($created['pkg'] as $id) $pdo->prepare('DELETE FROM sdm_pkg_diklat WHERE id=?')->execute([$id]);
    foreach ($created['cuti'] as $id) $pdo->prepare('DELETE FROM sdm_izin_cuti WHERE id=?')->execute([$id]);
    foreach ($created['pegawai'] as $id) {
        foreach (['sdm_presensi_harian', 'sdm_izin_cuti', 'sdm_pkg_diklat'] as $table) $pdo->prepare("DELETE FROM $table WHERE id_pegawai=?")->execute([$id]);
        $pdo->prepare('DELETE FROM sdm_pegawai_profil WHERE id=?')->execute([$id]);
    }
    foreach ($created['jabatan'] as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru=?')->execute([$id]);
    foreach ($created['guru'] as $id) {
        $profile = $pdo->prepare('SELECT id FROM sdm_pegawai_profil WHERE id_guru=?'); $profile->execute([$id]); $pegawaiId = (int)$profile->fetchColumn();
        if ($pegawaiId) {
            foreach (['sdm_presensi_harian', 'sdm_izin_cuti', 'sdm_pkg_diklat'] as $table) $pdo->prepare("DELETE FROM $table WHERE id_pegawai=?")->execute([$pegawaiId]);
            $pdo->prepare('DELETE FROM sdm_pegawai_profil WHERE id=?')->execute([$pegawaiId]);
        }
    }
    foreach ($created['user'] as $id) { $pdo->prepare('DELETE FROM users_groups WHERE user_id=?')->execute([$id]); $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]); }
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([$id]);
    foreach ($created['mapel'] as $id) $pdo->prepare('DELETE FROM master_mapel WHERE id_mapel=?')->execute([$id]);
    foreach ($created['level'] as $id) $pdo->prepare('DELETE FROM level_kelas WHERE id_level=?')->execute([$id]);
    $pdo->exec('DELETE FROM presensi_config');
    foreach ($originalConfig as $row) { $fields = implode(',', array_keys($row)); $pdo->prepare('INSERT INTO presensi_config (' . $fields . ') VALUES (' . implode(',', array_fill(0, count($row), '?')) . ')')->execute(array_values($row)); }
    $pdo->exec('DELETE FROM wa_config WHERE id=1');
    if ($originalWa) { $fields = implode(',', array_keys($originalWa)); $pdo->prepare('INSERT INTO wa_config (' . $fields . ') VALUES (' . implode(',', array_fill(0, count($originalWa), '?')) . ')')->execute(array_values($originalWa)); }
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 3 Presensi, WhatsApp & SDM GTK Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b3_anon_' . getmypid() . '.txt'; $tokens['anon'] = '';
checkB3('Anonymous attendance API -> 401', apiB3('anon', 'GET', '/presensi/gate')['code'] === 401);
checkB3('Anonymous SDM API -> 401', apiB3('anon', 'GET', '/sdm/overview')['code'] === 401);
loginB3('admin', 'admin', 'admin123');

$levelId = (int)$pdo->query('SELECT COALESCE(MAX(id_level),80)+1 FROM level_kelas')->fetchColumn();
$pdo->prepare('INSERT INTO level_kelas (id_level,level) VALUES (?,?)')->execute([$levelId, 'X']); $created['level'][] = $levelId;
$pdo->prepare('INSERT INTO master_mapel (nama_mapel,kode,kelompok,urutan,status,deletable) VALUES (?,?,?,?,?,?)')->execute([$marker . ' Mapel', substr($marker, 0, 15), 'A', 99, 1, 1]);
$mapelId = (int)$pdo->lastInsertId(); $created['mapel'][] = $mapelId;
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1')->fetchColumn(); $smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1')->fetchColumn();
$pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,set_siswa) VALUES (?,?,?,?,?,?)')->execute([$tp, $smt, $marker . ' Kelas', substr($marker, 0, 20), $levelId, '1']);
$classId = (int)$pdo->lastInsertId(); $created['class'][] = $classId;
[$guruIdentity, $guruPassword, $guruUser, $guruId] = seedStaffB3('guru', 5, $classId, $mapelId);
$other = seedStaffB3('other', 5);
$principal = seedStaffB3('kepsek', 1);
$katu = seedStaffB3('katu', 6);
[$studentId, $studentNis, $studentNisn] = seedStudentB3('student', $classId);
$today = date('Y-m-d'); $day = (int)date('N'); if ($day > 5) $day = 1;
$scheduleId = (int)$pdo->query('SELECT COALESCE(MAX(id_jadwal),0)+1 FROM kelas_jadwal_mapel')->fetchColumn();
$pdo->prepare('INSERT INTO kelas_jadwal_mapel (id_jadwal,id_tp,id_smt,id_kelas,id_hari,jam_ke,id_mapel) VALUES (?,?,?,?,?,?,?)')->execute([$scheduleId, $tp, $smt, $classId, $day, 1, $mapelId]); $created['schedule'][] = $scheduleId;
$kbmId = (int)$pdo->query('SELECT COALESCE(MAX(id_kbm),0)+1 FROM kelas_jadwal_kbm')->fetchColumn();
$pdo->prepare('INSERT INTO kelas_jadwal_kbm (id_kbm,id_tp,id_smt,id_kelas,kbm_jam_pel,kbm_jam_mulai,kbm_jml_mapel_hari,istirahat) VALUES (?,?,?,?,?,?,?,?)')->execute([$kbmId, $tp, $smt, $classId, 45, '07:00', 8, serialize([])]); $created['kbm'][] = $kbmId;
$token = substr($marker, 0, 10);
$pdo->prepare('INSERT INTO presensi_token_kelas (id_kelas,token,aktif) VALUES (?,?,1)')->execute([$classId, $token]);
$signature = strtoupper(substr(hash_hmac('sha256', 'nos_std:' . $studentId . ':' . $studentNis, 'nos_mabojongjati_qr_2026'), 0, 6));
$studentQr = 'NOS-S|' . $studentNis . '|' . $signature;

// Gate scan and outbox.
$r = apiB3('admin', 'POST', '/presensi/gate/scan', ['raw_code' => $studentQr, 'jenis' => 'masuk', 'metode' => 'qr_scan']);
$logId = (int)($r['json']['data']['id_log'] ?? 0);
checkB3('Gate scan records student attendance', $r['code'] === 200 && $logId > 0 && strpos($r['body'], 'nohp_ayah') === false, "HTTP {$r['code']}");
$outbox = (int)$pdo->query("SELECT COUNT(*) FROM wa_outbox WHERE id_siswa=$studentId AND jenis LIKE 'presensi_masuk%'")->fetchColumn();
checkB3('Gate scan queues WhatsApp outbox event', $outbox === 1, "rows=$outbox");
$r = apiB3('admin', 'POST', '/presensi/gate/scan', ['id_siswa' => $studentId, 'jenis' => 'masuk']);
checkB3('Duplicate gate scan is idempotent', $r['code'] === 200 && ($r['json']['data']['code'] ?? '') === 'duplicate');

// KBM ownership and journal update.
loginB3('guru', $guruIdentity, $guruPassword);
$r = apiB3('guru', 'POST', '/presensi/kbm/checkin', ['id_kelas' => $classId, 'jam_ke' => 1, 'qr_kelas' => 'NOS-K|' . $classId . '|' . $token, 'qr_pengurus' => $studentQr, 'metode_validasi' => 'double_lock', 'topik' => $marker . ' Topik']);
$jurnalId = (int)($r['json']['data']['id_jurnal'] ?? 0); if ($jurnalId) $created['jurnal'][] = $jurnalId;
checkB3('Teacher checks in own scheduled KBM', $r['code'] === 200 && $jurnalId > 0, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
$r = apiB3('guru', 'POST', '/presensi/kbm/save', ['id_jurnal' => $jurnalId, 'topik' => $marker . ' Updated', 'catatan_kbm' => 'Catatan uji', 'status_siswa' => [$studentId => 'hadir']]);
checkB3('Teacher updates own KBM journal', $r['code'] === 200, "HTTP {$r['code']}");
loginB3('other', $other[0], $other[1]);
checkB3('Other teacher cannot edit foreign journal -> 403', apiB3('other', 'POST', '/presensi/kbm/save', ['id_jurnal' => $jurnalId, 'topik' => 'Forbidden'])['code'] === 403);
checkB3('Other teacher cannot check in unscheduled class -> 403', apiB3('other', 'POST', '/presensi/kbm/checkin', ['id_kelas' => $classId, 'jam_ke' => 1, 'metode_validasi' => 'piket_tugas'])['code'] === 403);
checkB3('Ordinary teacher cannot access WA Center -> 403', apiB3('other', 'GET', '/presensi/wa/overview')['code'] === 403);
checkB3('Ordinary teacher cannot use gate scanner -> 403', apiB3('other', 'GET', '/presensi/gate')['code'] === 403);
checkB3('Ordinary teacher cannot change attendance config -> 403', apiB3('other', 'POST', '/presensi/config/save', ['policy' => ['cooldown_menit' => 1]])['code'] === 403);
checkB3('Ordinary teacher cannot list all parent leave requests -> 403', apiB3('other', 'GET', '/presensi/izin')['code'] === 403);
checkB3('Ordinary teacher cannot export reports -> 403', apiB3('other', 'GET', '/presensi/rekap/export')['code'] === 403);

// Config and WhatsApp secret masking.
loginB3('admin', 'admin', 'admin123');
$r = apiB3('admin', 'POST', '/presensi/config/save', ['policy' => ['cooldown_menit' => 17, 'ambang_kelas_kosong_menit' => 21, 'notif_ortu_masuk' => 1]]);
checkB3('Admin updates attendance policy', $r['code'] === 200 && (int)$pdo->query('SELECT cooldown_menit FROM presensi_config WHERE hari_ke=1')->fetchColumn() === 17);
$r = apiB3('admin', 'POST', '/presensi/wa/save', ['mode' => 'app_only', 'api_token' => 'B3-SECRET-TOKEN', 'bridge_secret' => 'B3-SECRET-BRIDGE']);
checkB3('Admin updates WA config', $r['code'] === 200);
$r = apiB3('admin', 'GET', '/presensi/wa/overview');
checkB3('WA secrets are masked in API response', $r['code'] === 200 && strpos($r['body'], 'B3-SECRET-TOKEN') === false && strpos($r['body'], 'B3-SECRET-BRIDGE') === false && ($r['json']['data']['config']['api_token'] ?? '') === '********');
apiB3('admin', 'POST', '/presensi/wa/save', ['mode' => 'app_only', 'api_token' => '', 'bridge_secret' => '']);
$tokenDb = (string)$pdo->query('SELECT api_token FROM wa_config WHERE id=1')->fetchColumn();
checkB3('Blank WA secret update preserves stored token', $tokenDb === 'B3-SECRET-TOKEN');
$r = apiB3('admin', 'POST', '/presensi/wa/retry', ['include_mode_off' => true]);
checkB3('WA outbox retry can be triggered by management', $r['code'] === 200 && (int)($r['json']['data']['count'] ?? 0) >= 1);
$r = apiB3('admin', 'POST', '/presensi/wa/process', ['process' => 1]);
checkB3('WA outbox processor returns a batch summary', $r['code'] === 200 && isset($r['json']['data']['summary']));
$r = apiB3('admin', 'POST', '/presensi/wa/test', ['tujuan' => '081234567899', 'pesan' => $marker . ' test']);
checkB3('WA test send is recorded safely in app-only mode', $r['code'] === 200 && (int)($r['json']['data']['id_outbox'] ?? 0) > 0);
$cards = apiB3('admin', 'GET', '/presensi/cards?id_siswa=' . $studentId);
checkB3('Student card API provides QR without parent contacts', $cards['code'] === 200 && strpos($cards['body'], 'NOS-S|') !== false && strpos($cards['body'], 'nohp_ayah') === false);
$r = apiB3('admin', 'GET', '/presensi/rekap');
checkB3('Management report endpoint works without parent phone leakage', $r['code'] === 200 && strpos($r['body'], 'nohp_ayah') === false);
$r = apiB3('admin', 'GET', '/presensi/rekap?tanggal_mulai=' . $today . '&tanggal_selesai=' . $today . '&id_siswa=' . $studentId);
$reportRow = $r['json']['data']['rekap_siswa'][0] ?? [];
checkB3('Report supports date-range and student filters', $r['code'] === 200 && count($r['json']['data']['rekap_siswa'] ?? []) === 1 && ((int)($reportRow['rekap_tepat'] ?? 0) + (int)($reportRow['rekap_telat'] ?? 0)) === 1);

// SDM employee directory, self attendance and leave ownership.
$r = apiB3('admin', 'GET', '/sdm/overview');
checkB3('SDM overview initializes tables and employee profiles', $r['code'] === 200 && isset($r['json']['data']['pegawai']), "HTTP {$r['code']}");
$pegawaiGuru = (int)$pdo->query("SELECT id FROM sdm_pegawai_profil WHERE id_guru=$guruId")->fetchColumn(); $created['pegawai'][] = $pegawaiGuru;
$pegawaiOther = (int)$pdo->query("SELECT id FROM sdm_pegawai_profil WHERE id_guru={$other[3]}")->fetchColumn(); if ($pegawaiOther) $created['pegawai'][] = $pegawaiOther;
$r = apiB3('admin', 'POST', '/sdm/pegawai/save', ['jenis_ptk' => 'tendik', 'nama_lengkap' => $marker . ' Tendik', 'nip' => substr($marker, 0, 20), 'status_kepegawaian' => 'PTY', 'status_aktif' => 1]);
$tendik = (int)($r['json']['data']['id'] ?? 0); if ($tendik) $created['pegawai'][] = $tendik;
checkB3('Management creates employee profile -> 201', $r['code'] === 201 && $tendik > 0);
$r = apiB3('admin', 'POST', '/sdm/presensi/save', ['tanggal' => $today, 'rows' => [
    ['id_pegawai' => $tendik, 'status' => 'hadir', 'jam_masuk' => '06:45:00', 'jam_pulang' => '14:00:00'],
    ['id_pegawai' => $pegawaiOther, 'status' => 'izin', 'jam_masuk' => null, 'jam_pulang' => null],
]]);
checkB3('Management saves daily GTK attendance', $r['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM sdm_presensi_harian WHERE id_pegawai IN ($tendik,$pegawaiOther) AND tanggal='$today'")->fetchColumn() === 2);
$managerOverview = apiB3('admin', 'GET', '/sdm/overview?tanggal=' . $today);
$managerMap = $managerOverview['json']['data']['presensi_map'] ?? [];
checkB3('SDM managers retain full daily attendance map', $managerOverview['code'] === 200 && isset($managerMap[(string)$tendik], $managerMap[(string)$pegawaiOther]));
loginB3('guru', $guruIdentity, $guruPassword);
$r = apiB3('guru', 'POST', '/sdm/checkin', ['mode' => 'masuk', 'id_pegawai' => $pegawaiOther]);
$ownAttendance = (int)$pdo->query("SELECT COUNT(*) FROM sdm_presensi_harian WHERE id_pegawai=$pegawaiGuru AND tanggal='$today'")->fetchColumn();
$otherAttendance = (int)$pdo->query("SELECT COUNT(*) FROM sdm_presensi_harian WHERE id_pegawai=$pegawaiOther AND tanggal='$today'")->fetchColumn();
checkB3('Ordinary employee check-in is forced to own profile', $r['code'] === 200 && $ownAttendance === 1 && $otherAttendance === 1, "HTTP {$r['code']} " . ($r['json']['message'] ?? '') . " own=$ownAttendance other=$otherAttendance peg=$pegawaiGuru");
$ownOverview = apiB3('guru', 'GET', '/sdm/overview?tanggal=' . $today);
$ownMap = $ownOverview['json']['data']['presensi_map'] ?? [];
checkB3('Ordinary employee overview contains only own attendance', $ownOverview['code'] === 200 && count($ownMap) === 1 && (int)(reset($ownMap)['id_pegawai'] ?? 0) === $pegawaiGuru, 'rows=' . count($ownMap));
$r = apiB3('guru', 'POST', '/sdm/cuti/save', ['id_pegawai' => $pegawaiOther, 'jenis' => 'izin', 'tanggal_mulai' => $today, 'tanggal_selesai' => $today, 'alasan' => $marker . ' leave']);
$cutiId = (int)($r['json']['data']['id'] ?? 0); if ($cutiId) $created['cuti'][] = $cutiId;
$cutiOwner = (int)$pdo->query("SELECT id_pegawai FROM sdm_izin_cuti WHERE id=$cutiId")->fetchColumn();
checkB3('Ordinary employee leave request is forced to own profile', $r['code'] === 201 && $cutiOwner === $pegawaiGuru, "HTTP {$r['code']} " . ($r['json']['message'] ?? '') . " owner=$cutiOwner expected=$pegawaiGuru");
checkB3('Ordinary employee cannot approve leave -> 403', apiB3('guru', 'POST', '/sdm/cuti/process', ['id' => $cutiId, 'status' => 'disetujui'])['code'] === 403);
checkB3('Ordinary employee cannot manage PKG -> 403', apiB3('guru', 'POST', '/sdm/pkg/save', ['id_pegawai' => $pegawaiGuru, 'judul' => 'Forbidden'])['code'] === 403);
checkB3('Ordinary employee cannot manage substitution -> 403', apiB3('guru', 'POST', '/sdm/substitusi/save', ['id_kelas' => $classId, 'id_mapel' => $mapelId, 'id_guru_berhalangan' => $guruId, 'id_guru_pengganti' => $other[3]])['code'] === 403);

// Principal and head of administrative staff management paths.
loginB3('kepsek', $principal[0], $principal[1]);
$boot = apiB3('kepsek', 'GET', '/bootstrap');
checkB3('Principal receives SDM and attendance manage permissions', ($boot['json']['data']['user']['permissions']['sdm']['manage'] ?? false) && ($boot['json']['data']['user']['permissions']['presensi']['manage'] ?? false));
$r = apiB3('kepsek', 'POST', '/sdm/cuti/process', ['id' => $cutiId, 'status' => 'disetujui', 'catatan_approval' => 'Approved']);
checkB3('Principal approves leave and syncs attendance', $r['code'] === 200 && (string)$pdo->query("SELECT status FROM sdm_presensi_harian WHERE id_pegawai=$pegawaiGuru AND tanggal='$today'")->fetchColumn() === 'izin', "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
loginB3('katu', $katu[0], $katu[1]);
$r = apiB3('katu', 'POST', '/sdm/substitusi/save', ['tanggal' => $today, 'id_kelas' => $classId, 'id_mapel' => $mapelId, 'jam_ke' => '1-2', 'id_guru_berhalangan' => $guruId, 'id_guru_pengganti' => $other[3], 'alasan' => $marker]);
$subId = (int)($r['json']['data']['id'] ?? 0); if ($subId) $created['substitusi'][] = $subId;
checkB3('Head of administrative staff creates substitution -> 201', $r['code'] === 201 && $subId > 0);
checkB3('Head of administrative staff updates substitution', apiB3('katu', 'POST', '/sdm/substitusi/update', ['id' => $subId, 'status' => 'terlaksana'])['code'] === 200);
$r = apiB3('katu', 'POST', '/sdm/pkg/save', ['id_pegawai' => $tendik, 'kategori' => 'diklat_pkb', 'tahun' => (int)date('Y'), 'judul' => $marker . ' Diklat', 'jp_diklat' => 8]);
$pkgId = (int)($r['json']['data']['id'] ?? 0); if ($pkgId) $created['pkg'][] = $pkgId;
checkB3('Head of administrative staff creates PKG/training -> 201', $r['code'] === 201 && $pkgId > 0);
checkB3('SDM monthly recap is management-only', apiB3('katu', 'GET', '/sdm/rekap?bulan=' . date('Y-m'))['code'] === 200 && apiB3('guru', 'GET', '/sdm/rekap')['code'] === 403);

$cleanup();
$remaining = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE username LIKE '" . strtolower(substr($marker, 0, 15)) . "%'")->fetchColumn();
checkB3('Fixture cleanup removes Batch 3 users', $remaining === 0, "users=$remaining");
echo $fails === 0 ? "\n== BATCH 3 PRESENSI & SDM REGRESSION PASSED ==\n" : "\n== BATCH 3 PRESENSI & SDM REGRESSION FAILED: $fails ==\n";
exit($fails === 0 ? 0 : 1);
