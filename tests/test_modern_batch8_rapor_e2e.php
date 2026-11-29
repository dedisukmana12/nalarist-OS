<?php
/**
 * Batch 8 complete rapor regression suite.
 * Run: php tests/test_modern_batch8_rapor_e2e.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B8' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$fails = 0; $cookies = []; $tokens = [];
$created = ['user' => [], 'guru' => [], 'jabatan' => [], 'class' => [], 'student' => [], 'mapel' => [], 'tp' => [], 'project' => [], 'extra' => [], 'kikd' => [], 'file' => []];
$settingRow = $pdo->query("SELECT * FROM rapor_admin_setting WHERE id_tp=$tp AND id_smt=$smt")->fetch(PDO::FETCH_ASSOC);
$auditBaseline = (int)$pdo->query('SELECT COALESCE(MAX(id),0) FROM rapor_input_audit')->fetchColumn();
$mapelRow = $pdo->query('SELECT id_mapel,nama_mapel FROM master_mapel WHERE id_mapel>0 ORDER BY id_mapel LIMIT 1')->fetch(PDO::FETCH_ASSOC);
if ($mapelRow) { $mapelId = (int)$mapelRow['id_mapel']; $mapelName = (string)$mapelRow['nama_mapel']; }
else {
    $pdo->prepare('INSERT INTO master_mapel (nama_mapel,kode,kelompok,bobot_p,bobot_k,jenjang,urutan,status,deletable) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$marker . ' Mapel', $marker, 'A', 0, 0, 0, 1, 1, 0]);
    $mapelId = (int)$pdo->lastInsertId(); $mapelName = $marker . ' Mapel'; $created['mapel'][] = $mapelId;
}

function requestB8(string $role, string $method, string $path, ?array $body = null): array
{
    global $domain, $cookies, $tokens;
    $headers = $body !== null ? ['X-CSRF-TOKEN: ' . ($tokens[$role] ?? '')] : [];
    $ch = curl_init('https://' . $domain . $path);
    $options = [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 120];
    if ($body !== null) { $options[CURLOPT_POSTFIELDS] = json_encode($body); $headers[] = 'Content-Type: application/json'; $headers[] = 'Accept: application/json'; }
    $options[CURLOPT_HTTPHEADER] = $headers; curl_setopt_array($ch, $options); $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE); $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE); curl_close($ch);
    $text = substr((string)$response, $headerSize); $json = json_decode($text, true); if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $status, 'body' => $text, 'json' => $json, 'type' => $type];
}
function apiB8(string $role, string $method, string $path, ?array $body = null): array { return requestB8($role, $method, '/api/v1' . $path, $body); }
function checkB8(string $name, bool $ok, string $detail = ''): void
{
    global $fails; echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n"; if (!$ok) $fails++;
}
function loginB8(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens; $cookies[$role] = sys_get_temp_dir() . '/nos_b8_' . $role . '_' . getmypid() . '.txt'; $tokens[$role] = '';
    $auth = requestB8($role, 'GET', '/auth'); preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $m); $tokens[$role] = $m[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login'); curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]); curl_exec($ch); curl_close($ch);
    checkB8("$role login/bootstrap -> 200", apiB8($role, 'GET', '/bootstrap')['code'] === 200);
}
function seedUserB8(string $suffix, string $group): array
{
    global $pdo, $marker, $created; $identity = strtolower($marker . '_' . $suffix); $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES (?,?,?,?,?,1,?,?,?)')->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Batch8', $suffix, '081234567899']);
    $userId = (int)$pdo->lastInsertId(); $created['user'][] = $userId; $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn(); $pdo->prepare('INSERT INTO users_groups (user_id,group_id) VALUES (?,?)')->execute([$userId, $groupId]); return [$identity, $password, $userId];
}
function seedGuruB8(string $suffix, int $classId, bool $wali = false, int $position = 5): array
{
    global $pdo, $marker, $created, $tp, $smt, $mapelId, $mapelName; [$identity, $password, $userId] = seedUserB8($suffix, 'guru');
    $pdo->prepare('INSERT INTO master_guru (id_user,nip,nama_guru,username,no_hp,status_aktif) VALUES (?,?,?,?,?,?)')->execute([$userId, substr($marker . $suffix, 0, 30), $marker . ' ' . $suffix, $identity, '081234567890', '1']);
    $guruId = (int)$pdo->lastInsertId(); $created['guru'][] = $guruId; $positions = $wali ? [5, 4] : [$position];
    foreach ($positions as $pos) { $id = bin2hex(random_bytes(16)); $mapelKelas = $pos === 5 ? serialize([['id_mapel' => $mapelId, 'nama_mapel' => $mapelName, 'kelas_mapel' => [['kelas' => $classId]]]]) : null; $pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru,id_guru,id_jabatan,id_kelas,id_tp,id_smt,mapel_kelas) VALUES (?,?,?,?,?,?,?)')->execute([$id, $guruId, $pos, $classId, $tp, $smt, $mapelKelas]); $created['jabatan'][] = $id; }
    return [$identity, $password, $userId, $guruId];
}
function seedClassB8(string $suffix, int $level = 1): int
{
    global $pdo, $marker, $created, $tp, $smt; $name = substr($marker . $suffix, 0, 30); $pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES (?,?,?,?,?,?,?)')->execute([$tp, $smt, $name, $name, $level, null, '1']); $id = (int)$pdo->lastInsertId(); $created['class'][] = $id; return $id;
}
function seedStudentB8(string $suffix, int $classId): int
{
    global $pdo, $marker, $created, $tp, $smt; $nisn = random_int(1000000000, 2147483647); $nis = substr($marker . $suffix, 0, 20); $uid = strtolower($marker . '_' . $suffix);
    $pdo->prepare('INSERT INTO master_siswa (nisn,nis,nama,username,password,kelas_awal,nik,warga_negara,uid,nohp_ayah) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([$nisn, $nis, substr($marker . $suffix, 0, 100), $uid, 'x', 1, substr($marker . $suffix, 0, 30), 'Indonesia', $uid, '081234567891']); $id = (int)$pdo->lastInsertId(); $created['student'][] = $id;
    $max = (int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa),0) FROM kelas_siswa')->fetchColumn(); $pdo->prepare('INSERT INTO kelas_siswa (id_kelas_siswa,id_tp,id_smt,id_siswa,id_kelas) VALUES (?,?,?,?,?)')->execute([$max + 1, $tp, $smt, $id, $classId]); return $id;
}

$cleanup = static function () use (&$created, &$cookies, &$settingRow, $pdo, $tp, $smt, $auditBaseline): void {
    foreach ($created['project'] as $id) { $pdo->prepare('DELETE FROM rm_p5_nilai WHERE id_projek=?')->execute([$id]); $pdo->prepare('DELETE FROM rm_p5_projek WHERE id=?')->execute([$id]); }
    foreach ($created['tp'] as $id) { $pdo->prepare('DELETE FROM rm_nilai_tp WHERE id_rm_tp=?')->execute([$id]); $pdo->prepare('DELETE FROM rm_tp WHERE id=?')->execute([$id]); }
    foreach ($created['student'] as $id) {
        foreach (['rm_nilai_tp', 'rm_nilai_akhir', 'rapor_nilai_harian', 'rapor_nilai_pts', 'rapor_nilai_akhir', 'rapor_nilai_sikap', 'rapor_prestasi', 'rapor_catatan_wali', 'rapor_kehadiran', 'rapor_nilai_ekstra', 'rapor_naik'] as $table) $pdo->prepare("DELETE FROM $table WHERE id_siswa=?")->execute([$id]);
        $pdo->prepare('DELETE FROM presensi_gerbang WHERE id_siswa=?')->execute([$id]); $pdo->prepare('DELETE FROM kelas_siswa WHERE id_siswa=?')->execute([$id]);
    }
    if ($auditBaseline >= 0) $pdo->exec('DELETE FROM rapor_input_audit WHERE id > ' . $auditBaseline);
    if ($created['user']) $pdo->exec('DELETE FROM rapor_input_audit WHERE created_by IN (' . implode(',', array_map('intval', $created['user'])) . ')');
    if ($settingRow) { $pdo->prepare('UPDATE rapor_admin_setting SET kkm_tunggal=?,kkm=?,bobot_ph=?,bobot_pts=?,bobot_pas=?,bobot_absen=?,bobot_km_sumatif=?,bobot_km_sas=?,nilai_dikunci=? WHERE id_tp=? AND id_smt=?')->execute([$settingRow['kkm_tunggal'], $settingRow['kkm'], $settingRow['bobot_ph'], $settingRow['bobot_pts'], $settingRow['bobot_pas'], $settingRow['bobot_absen'], $settingRow['bobot_km_sumatif'] ?? 60, $settingRow['bobot_km_sas'] ?? 40, $settingRow['nilai_dikunci'] ?? 0, $tp, $smt]); }
    else $pdo->prepare('DELETE FROM rapor_admin_setting WHERE id_tp=? AND id_smt=?')->execute([$tp, $smt]);
    foreach ($created['extra'] as $id) { $pdo->prepare('DELETE FROM rapor_nilai_ekstra WHERE id_ekstra=?')->execute([$id]); $pdo->prepare('DELETE FROM master_ekstra WHERE id_ekstra=?')->execute([$id]); }
    foreach ($created['class'] as $id) $pdo->prepare('DELETE FROM kelas_ekstra WHERE id_kelas=?')->execute([$id]);
    foreach ($created['kikd'] as $id) $pdo->prepare('DELETE FROM rapor_kikd WHERE id_kikd=?')->execute([$id]);
    foreach ($created['user'] as $id) { $pdo->exec("DELETE FROM users_groups WHERE user_id=$id"); $pdo->exec("DELETE FROM log WHERE id_user=$id"); $pdo->exec("DELETE FROM users WHERE id=$id"); }
    foreach ($created['jabatan'] as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru=?')->execute([$id]);
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([$id]);
    foreach ($created['class'] as $id) $pdo->prepare('DELETE FROM master_kelas WHERE id_kelas=?')->execute([$id]);
    foreach ($created['student'] as $id) $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa=?')->execute([$id]);
    foreach ($created['mapel'] as $id) $pdo->prepare('DELETE FROM master_mapel WHERE id_mapel=?')->execute([$id]);
    foreach ($created['file'] as $file) if (is_file($file)) @unlink($file); foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 8 Rapor Lengkap Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b8_anon_' . getmypid() . '.txt'; $tokens['anon'] = '';
checkB8('Anonymous rapor API -> 401', apiB8('anon', 'GET', '/rapor/overview')['code'] === 401);
$source = file_get_contents(__DIR__ . '/../frontend/src/features/rapor/RaporPage.tsx');
checkB8('Classic rapor escape links removed from SPA', !preg_match('#/(rapor/(cetakpts|cetakakhir|cetakleger|dkn)|rdm|rapormerdeka|rdmexport)#', $source));

$classA = seedClassB8('A'); $classB = seedClassB8('B', 2); $classC = seedClassB8('C', 1); $guruA = seedGuruB8('GuruA', $classA, true); $guruB = seedGuruB8('GuruB', $classB); $principal = seedGuruB8('Kepsek', $classA, false, 1);
$studentA = seedStudentB8('SiswaA', $classA); $studentB = seedStudentB8('SiswaB', $classB); $siswa = seedUserB8('siswa', 'siswa'); $parent = seedUserB8('ortu', 'orangtua');
$pdo->prepare('UPDATE master_kelas SET guru_id=? WHERE id_kelas=?')->execute([$guruA[3], $classA]);
$pdo->prepare('INSERT INTO master_ekstra (nama_ekstra,kode_ekstra) VALUES (?,?)')->execute([$marker . ' Pramuka', $marker]); $extraId = (int)$pdo->lastInsertId(); $created['extra'][] = $extraId;
$pdo->prepare('INSERT INTO kelas_ekstra (id_kelas_ekstra,id_tp,id_smt,id_kelas,ekstra) VALUES (?,?,?,?,?)')->execute([bin2hex(random_bytes(16)), $tp, $smt, $classA, serialize([$extraId])]);
foreach ([['admin', 'admin', 'admin123'], ['guruA', $guruA[0], $guruA[1]], ['guruB', $guruB[0], $guruB[1]], ['kepsek', $principal[0], $principal[1]], ['siswa', $siswa[0], $siswa[1]], ['ortu', $parent[0], $parent[1]]] as [$role, $identity, $password]) loginB8($role, $identity, $password);
$bootA = apiB8('guruA', 'GET', '/bootstrap')['json']['data']['user']['permissions']['rapor'] ?? [];
checkB8('Multi-jabatan guru receives teach and wali permissions', !empty($bootA['teach']) && !empty($bootA['wali']) && empty($bootA['manage']));

// Settings, KKTP/TP and KM score input.
$settings = ['kkm_tunggal' => 1, 'kkm' => 75, 'bobot_ph' => 40, 'bobot_pts' => 20, 'bobot_pas' => 40, 'bobot_absen' => 0, 'bobot_km_sumatif' => 60, 'bobot_km_sas' => 40];
checkB8('Admin saves rapor settings and KM weights', apiB8('admin', 'POST', '/rapor/settings/save', $settings)['code'] === 200);
checkB8('Ordinary guru cannot change global rapor settings', apiB8('guruA', 'POST', '/rapor/settings/save', $settings)['code'] === 403);
$tpInput = ['id_mapel' => $mapelId, 'tingkat' => '1', 'fase' => 'D', 'kode_tp' => $marker . '-TP1', 'deskripsi_tp' => 'Menyusun data dan informasi', 'kktp_nilai' => 75, 'urutan' => 1];
$r = apiB8('guruA', 'POST', '/rapor/tp/save', $tpInput); $tpId = (int)($r['json']['data']['id'] ?? 0); if ($tpId) $created['tp'][] = $tpId;
checkB8('Guru Mapel creates TP/KKTP for own subject', $r['code'] === 201 && $tpId > 0, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
checkB8('Guru B cannot create TP for Guru A class context', apiB8('guruB', 'POST', '/rapor/tp/save', $tpInput)['code'] === 403);
$grid = apiB8('guruA', 'GET', "/rapor/nilai/grid?id_kelas=$classA&id_mapel=$mapelId");
checkB8('Guru Mapel opens own KM grade grid', $grid['code'] === 200 && count($grid['json']['data']['siswa'] ?? []) === 1 && count($grid['json']['data']['tp'] ?? []) === 1, "HTTP {$grid['code']} " . substr($grid['body'], 0, 700));
$nilaiBody = ['id_kelas' => $classA, 'id_mapel' => $mapelId, 'items' => [['id_siswa' => $studentA, 'sumatif' => [$tpId => 80], 'formatif' => [$tpId => 85], 'sas' => 90]]];
$r = apiB8('guruA', 'POST', '/rapor/nilai/save', $nilaiBody);
checkB8('Guru Mapel saves KM scores with automatic final/description', $r['code'] === 200 && abs((float)$pdo->query("SELECT nilai_akhir FROM rm_nilai_akhir WHERE id_siswa=$studentA AND id_mapel=$mapelId")->fetchColumn() - 84) < 0.01, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
checkB8('Guru B cannot edit Guru A KM scores', apiB8('guruB', 'POST', '/rapor/nilai/save', $nilaiBody)['code'] === 403);
checkB8('Out-of-range KM score rejected', apiB8('guruA', 'POST', '/rapor/nilai/save', array_merge($nilaiBody, ['items' => [['id_siswa' => $studentA, 'sumatif' => [$tpId => 101], 'sas' => 90]]]))['code'] === 422);
$clearBody = ['id_kelas' => $classA, 'id_mapel' => $mapelId, 'items' => [['id_siswa' => $studentA, 'sumatif' => [$tpId => ''], 'formatif' => [$tpId => ''], 'sas' => '']]];
checkB8('Clearing KM cells removes stale TP and final grades', apiB8('guruA', 'POST', '/rapor/nilai/save', $clearBody)['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM rm_nilai_tp WHERE id_siswa=$studentA")->fetchColumn() === 0 && (int)$pdo->query("SELECT COUNT(*) FROM rm_nilai_akhir WHERE id_siswa=$studentA")->fetchColumn() === 0);
checkB8('Restoring KM scores after clear succeeds', apiB8('guruA', 'POST', '/rapor/nilai/save', $nilaiBody)['code'] === 200);

// P5 project and facilitator scoring.
$historicalTp = $tp > 1 ? $tp - 1 : $tp + 1;
$projectInput = ['tingkat' => '1', 'fase' => 'D', 'tema' => 'Gaya Hidup Berkelanjutan', 'judul_projek' => $marker . ' Projek 8DPL', 'deskripsi_projek' => 'Projek regresi Batch 8', 'dimensi' => ['Gotong Royong', 'Bernalar Kritis'], 'koordinator_guru_id' => $guruA[3], 'status' => 'berjalan'];
$r = apiB8('admin', 'POST', '/rapor/projek/save', $projectInput); $projectId = (int)($r['json']['data']['id'] ?? 0); if ($projectId) $created['project'][] = $projectId;
checkB8('Admin creates P5 project and assigns facilitator', $r['code'] === 201 && $projectId > 0);
$pdo->prepare('INSERT INTO rm_p5_projek (id_tp,id_smt,fase,tingkat,tema,judul_projek,status) VALUES (?,?,?,?,?,?,?)')->execute([$historicalTp, $smt, 'D', '1', 'Lama', $marker . ' Projek Lama', 'selesai']); $historicalProjectId = (int)$pdo->lastInsertId(); $created['project'][] = $historicalProjectId;
checkB8('Historical P5 project cannot be moved or deleted from active period', apiB8('admin', 'POST', '/rapor/projek/save', array_merge($projectInput, ['id' => $historicalProjectId]))['code'] === 404 && apiB8('admin', 'POST', '/rapor/projek/delete', ['id' => $historicalProjectId])['code'] === 404);
checkB8('Ordinary guru cannot manage global P5 project', apiB8('guruA', 'POST', '/rapor/projek/save', array_merge($projectInput, ['id' => $projectId, 'judul_projek' => 'Ubah']))['code'] === 403);
$p5Body = ['id_projek' => $projectId, 'id_kelas' => $classA, 'items' => [['id_siswa' => $studentA, 'capaian' => ['Gotong Royong' => 'SB', 'Bernalar Kritis' => 'BSH'], 'catatan' => 'Capaian baik']]];
checkB8('Facilitator saves P5 rubric scores', apiB8('guruA', 'POST', '/rapor/projek/nilai', $p5Body)['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM rm_p5_nilai WHERE id_projek=$projectId AND id_siswa=$studentA")->fetchColumn() === 2);
checkB8('Guru B cannot score Guru A P5 project', apiB8('guruB', 'POST', '/rapor/projek/nilai', $p5Body)['code'] === 403);
checkB8('P5 facilitator cannot score an unrelated class', apiB8('guruA', 'POST', '/rapor/projek/nilai', array_merge($p5Body, ['id_kelas' => $classC]))['code'] === 403);
$pdo->prepare('INSERT INTO rm_tp (id_tp,id_smt,id_mapel,tingkat,fase,kode_tp,deskripsi_tp,kktp_nilai,urutan) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$historicalTp, $smt, $mapelId, '1', 'D', $marker . '-OLD', 'TP historis', 75, 1]); $historicalTpId = (int)$pdo->lastInsertId(); $created['tp'][] = $historicalTpId;
checkB8('Historical TP cannot be moved or deleted from active period', apiB8('guruA', 'POST', '/rapor/tp/save', array_merge($tpInput, ['id' => $historicalTpId]))['code'] === 404 && apiB8('guruA', 'POST', '/rapor/tp/delete', ['id' => $historicalTpId])['code'] === 404);

// Wali class records and attendance sync.
$waliBody = ['id_kelas' => $classA, 'items' => [['id_siswa' => $studentA, 'catatan' => 'Tetap semangat belajar', 'sakit' => 1, 'izin' => 2, 'alpa' => 0, 'prestasi' => ['ranking' => 1, 'deskripsi' => 'Juara kelas', 'p1' => 'Olimpiade', 'p1_desk' => 'Juara 1'], 'sikap' => [['jenis' => 1, 'predikat' => 'A', 'deskripsi' => 'Beribadah dengan baik'], ['jenis' => 2, 'predikat' => 'B', 'deskripsi' => 'Bekerja sama']], 'naik' => true, 'ekstra' => [['id_ekstra' => $extraId, 'nilai' => 90, 'deskripsi' => 'Sangat baik']]]]];
$r = apiB8('guruA', 'POST', '/rapor/wali/save', $waliBody);
checkB8('Multi-jabatan wali saves notes, attendance, achievement, attitude, promotion and extracurricular', $r['code'] === 200 && (int)$pdo->query("SELECT naik FROM rapor_naik WHERE id_siswa=$studentA")->fetchColumn() === 1 && (int)$pdo->query("SELECT sakit FROM rapor_kehadiran WHERE id_siswa=$studentA")->fetchColumn() === 1, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
checkB8('Guru B cannot access Guru A homeroom class', apiB8('guruB', 'GET', "/rapor/wali/grid?id_kelas=$classA")['code'] === 403 && apiB8('guruB', 'POST', '/rapor/wali/save', $waliBody)['code'] === 403);
$pdo->prepare('INSERT INTO presensi_gerbang (id_tp,id_smt,id_siswa,id_kelas,tanggal,jenis,waktu,status,metode) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$tp, $smt, $studentA, $classA, '2099-01-01', 'masuk', '2099-01-01 07:00:00', 'izin_sakit', 'manual_piket']);
$pdo->prepare('INSERT INTO presensi_gerbang (id_tp,id_smt,id_siswa,id_kelas,tanggal,jenis,waktu,status,metode) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$tp, $smt, $studentA, $classA, '2099-01-02', 'alfa_cutoff', '2099-01-02 07:00:00', 'tanpa_keterangan', 'manual_piket']);
$sync = apiB8('guruA', 'POST', '/rapor/wali/kehadiran/sync', ['id_kelas' => $classA]);
$attendanceValue = (string)$pdo->query("SELECT CONCAT(sakit,':',alpa) FROM rapor_kehadiran WHERE id_siswa=$studentA")->fetchColumn();
checkB8('Wali syncs rapor attendance from presensi', $sync['code'] === 200 && $attendanceValue === '1:1', "HTTP {$sync['code']} attendance=$attendanceValue " . substr($sync['body'], 0, 700));

// K-2013 compatibility.
$k13Body = ['id_kelas' => $classA, 'id_mapel' => $mapelId, 'items' => [['id_siswa' => $studentA, 'p1' => 80, 'p2' => 85, 'k1' => 75, 'nilai_pts' => 82, 'nilai_pas' => 84, 'nilai_akhir' => 86]]];
checkB8('Guru Mapel saves K-2013 KI-3/KI-4 scores', apiB8('guruA', 'POST', '/rapor/k13/nilai', $k13Body)['code'] === 200 && (string)$pdo->query("SELECT CONCAT(nilai,':',akhir) FROM rapor_nilai_akhir WHERE id_siswa=$studentA AND id_mapel=$mapelId")->fetchColumn() === '84:86');
checkB8('Guru B cannot edit Guru A K-2013 scores', apiB8('guruB', 'POST', '/rapor/k13/nilai', $k13Body)['code'] === 403);
checkB8('Guru Mapel saves KD compatibility material', apiB8('guruA', 'POST', '/rapor/k13/kikd', ['id_kelas' => $classA, 'id_mapel' => $mapelId, 'aspek' => 1, 'materi_kikd' => 'KD materi regresi'])['code'] === 201);
$kdA = (int)$pdo->query("SELECT id_kikd FROM rapor_kikd WHERE id_kelas=$classA AND id_mapel=$mapelId ORDER BY id_kikd DESC LIMIT 1")->fetchColumn(); if ($kdA) $created['kikd'][] = $kdA;
$kdBResponse = apiB8('guruB', 'POST', '/rapor/k13/kikd', ['id_kelas' => $classB, 'id_mapel' => $mapelId, 'aspek' => 1, 'materi_kikd' => 'KD milik Guru B']); $kdB = (int)($kdBResponse['json']['data']['id'] ?? 0); if ($kdB) $created['kikd'][] = $kdB;
checkB8('KD update rejects cross-teacher object IDOR', $kdB > 0 && apiB8('guruA', 'POST', '/rapor/k13/kikd', ['id' => $kdB, 'id_kelas' => $classA, 'id_mapel' => $mapelId, 'aspek' => 1, 'materi_kikd' => 'Override'])['code'] === 403);

// Input lock.
checkB8('Admin locks score input', apiB8('admin', 'POST', '/rapor/lock', ['dikunci' => true])['code'] === 200);
checkB8('Locked score input is rejected', apiB8('guruA', 'POST', '/rapor/nilai/save', $nilaiBody)['code'] === 409);
checkB8('Admin unlocks score input', apiB8('admin', 'POST', '/rapor/lock', ['dikunci' => false])['code'] === 200);

// Print payloads and RDM exports.
foreach (['pts', 'akhir'] as $type) { $r = apiB8('guruA', 'GET', "/rapor/print/report?id_siswa=$studentA&type=$type"); $valid = $r['code'] === 200 && ($r['json']['data']['type'] ?? '') === $type && isset($r['json']['data']['siswa'], $r['json']['data']['intrakurikuler'], $r['json']['data']['projek']); if ($type === 'pts') $valid = $valid && (float)($r['json']['data']['intrakurikuler'][0]['nilai_akhir'] ?? 0) === 90.0 && count($r['json']['data']['projek'] ?? []) === 0; else $valid = $valid && (float)($r['json']['data']['intrakurikuler'][0]['nilai_akhir'] ?? 0) === 84.0 && count($r['json']['data']['projek'] ?? []) === 1; checkB8("Print report $type payload valid and type-specific", $valid); }
foreach (['leger', 'dkn'] as $type) { $r = apiB8('guruA', 'GET', "/rapor/print/leger?id_kelas=$classA&id_mapel=$mapelId&type=$type"); checkB8("Print $type payload valid", $r['code'] === 200 && count($r['json']['data']['items'] ?? []) === 1 && ($r['json']['data']['type'] ?? '') === $type); }
$rdm = apiB8('guruA', 'GET', "/rapor/export/rdm?id_kelas=$classA&id_mapel=$mapelId&source=km&format=erapor_km");
checkB8('RDM KM XLSX export is a valid workbook', $rdm['code'] === 200 && strpos($rdm['body'], 'PK') === 0 && strpos($rdm['type'], 'spreadsheetml') !== false);
$rdmCsv = apiB8('guruA', 'GET', "/rapor/export/rdm?id_kelas=$classA&id_mapel=$mapelId&source=km&format=erapor_km&file=csv");
checkB8('RDM KM CSV export is valid', $rdmCsv['code'] === 200 && strpos($rdmCsv['body'], 'NISN') !== false && strpos($rdmCsv['body'], $pdo->query("SELECT nis FROM master_siswa WHERE id_siswa=$studentA")->fetchColumn()) !== false && strpos($rdmCsv['body'], '84') !== false);
$overview = apiB8('admin', 'GET', '/rapor/overview?page=1&per_page=10');
checkB8('Fase 6 rapor overview contract remains compatible', $overview['code'] === 200 && isset($overview['json']['data']['stats'], $overview['json']['data']['nilai_list'], $overview['json']['data']['projek_list']) && isset($overview['json']['meta']['total'], $overview['json']['meta']['total_pages']));

// Deny-by-default role matrix.
foreach (['siswa', 'ortu'] as $role) {
    foreach ([['GET', '/rapor/overview', null], ['POST', '/rapor/tp/save', $tpInput], ['POST', '/rapor/nilai/save', $nilaiBody], ['POST', '/rapor/wali/save', $waliBody], ['GET', "/rapor/print/report?id_siswa=$studentA&type=akhir", null], ['GET', "/rapor/export/rdm?id_kelas=$classA&id_mapel=$mapelId&source=km&format=erapor_km", null]] as [$method, $path, $body]) checkB8("$role denied $method $path -> 403", apiB8($role, $method, $path, $body)['code'] === 403);
}

@unlink($cookies['anon']); $cookies['anon'] = '';
echo $fails === 0 ? "\n== BATCH 8 RAPOR E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
