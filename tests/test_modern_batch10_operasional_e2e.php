<?php
/**
 * Batch 10 operational modules and website profile CMS regression.
 * Run: php tests/test_modern_batch10_operasional_e2e.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B10' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$fails = 0; $cookies = []; $tokens = [];
$created = ['user' => [], 'guru' => [], 'jabatan' => [], 'class' => [], 'student' => [], 'mapel' => [], 'surat' => [], 'disposisi' => [], 'diag' => [], 'program' => [], 'setoran' => [], 'pembiasaan' => [], 'rekam' => [], 'kunjungan' => [], 'produk' => [], 'transaksi' => [], 'bukti' => [], 'section' => [], 'item' => [], 'post' => []];
$configBefore = $pdo->query('SELECT * FROM web_profile_config WHERE id=1')->fetch(PDO::FETCH_ASSOC);

function requestB10(string $role, string $method, string $path, ?array $body = null): array
{
    global $domain, $cookies, $tokens;
    $headers = $body !== null ? ['X-CSRF-TOKEN: ' . ($tokens[$role] ?? '')] : [];
    $ch = curl_init('https://' . $domain . $path);
    $options = [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 120];
    if ($body !== null) { $options[CURLOPT_POSTFIELDS] = json_encode($body); $headers[] = 'Content-Type: application/json'; $headers[] = 'Accept: application/json'; }
    $options[CURLOPT_HTTPHEADER] = $headers; curl_setopt_array($ch, $options); $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE); $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE); curl_close($ch);
    $text = substr((string)$response, $headerSize); $json = json_decode($text, true); if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $status, 'body' => $text, 'json' => $json, 'type' => $type];
}
function apiB10(string $role, string $method, string $path, ?array $body = null): array { return requestB10($role, $method, '/api/v1' . $path, $body); }
function checkB10(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n"; if (!$ok) $fails++; }
function loginB10(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens; $cookies[$role] = sys_get_temp_dir() . '/nos_b10_' . $role . '_' . getmypid() . '.txt'; $tokens[$role] = '';
    $auth = requestB10($role, 'GET', '/auth'); preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $m); $tokens[$role] = $m[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login'); curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]); curl_exec($ch); curl_close($ch);
    checkB10("$role login/bootstrap -> 200", apiB10($role, 'GET', '/bootstrap')['code'] === 200);
}
function seedUserB10(string $suffix, string $group): array
{
    global $pdo, $marker, $created; $identity = strtolower($marker . '_' . $suffix); $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES (?,?,?,?,?,1,?,?,?)')->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Batch10', $suffix, '081234567899']);
    $userId = (int)$pdo->lastInsertId(); $created['user'][] = $userId; $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn(); $pdo->prepare('INSERT INTO users_groups (user_id,group_id) VALUES (?,?)')->execute([$userId, $groupId]); return [$identity, $password, $userId];
}
function seedMapelB10(string $suffix, string $name): array
{
    global $pdo, $marker, $created; $pdo->prepare('INSERT INTO master_mapel (nama_mapel,kode,kelompok,bobot_p,bobot_k,jenjang,urutan,status,deletable) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$name, $marker . $suffix, 'A', 0, 0, 0, 1, 1, 0]); $id = (int)$pdo->lastInsertId(); $created['mapel'][] = $id; return [$id, $name];
}
function seedClassB10(string $suffix, int $level): int
{
    global $pdo, $marker, $created, $tp, $smt; $name = substr($marker . $suffix, 0, 30); $pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES (?,?,?,?,?,?,?)')->execute([$tp, $smt, $name, $name, $level, null, '1']); $id = (int)$pdo->lastInsertId(); $created['class'][] = $id; return $id;
}
function seedStudentB10(string $suffix, int $classId): int
{
    global $pdo, $marker, $created, $tp, $smt; $nisn = random_int(1000000000, 2147483647); $nis = substr($marker . $suffix, 0, 20); $uid = strtolower($marker . '_' . $suffix);
    $pdo->prepare('INSERT INTO master_siswa (nisn,nis,nama,username,password,kelas_awal,nik,warga_negara,uid,nohp_ayah) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([$nisn, $nis, substr($marker . $suffix, 0, 100), $uid, 'x', 1, substr($marker . $suffix, 0, 30), 'Indonesia', $uid, '081234567891']); $id = (int)$pdo->lastInsertId(); $created['student'][] = $id;
    $max = (int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa),0) FROM kelas_siswa')->fetchColumn(); $pdo->prepare('INSERT INTO kelas_siswa (id_kelas_siswa,id_tp,id_smt,id_siswa,id_kelas) VALUES (?,?,?,?,?)')->execute([$max + 1, $tp, $smt, $id, $classId]); return $id;
}
function seedGuruB10(string $suffix, int $classId, int $mapelId, string $mapelName, int $position = 5): array
{
    global $pdo, $marker, $created, $tp, $smt; [$identity, $password, $userId] = seedUserB10($suffix, 'guru');
    $pdo->prepare('INSERT INTO master_guru (id_user,nip,nama_guru,username,no_hp,status_aktif) VALUES (?,?,?,?,?,?)')->execute([$userId, substr($marker . $suffix, 0, 30), $marker . ' ' . $suffix, $identity, '081234567890', '1']); $guruId = (int)$pdo->lastInsertId(); $created['guru'][] = $guruId;
    $id = bin2hex(random_bytes(16)); $mapelKelas = $position === 5 ? serialize([['id_mapel' => $mapelId, 'nama_mapel' => $mapelName, 'kelas_mapel' => [['kelas' => $classId]]]]) : null;
    $pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru,id_guru,id_jabatan,id_kelas,id_tp,id_smt,mapel_kelas) VALUES (?,?,?,?,?,?,?)')->execute([$id, $guruId, $position, $classId, $tp, $smt, $mapelKelas]); $created['jabatan'][] = $id;
    return [$identity, $password, $userId, $guruId];
}

$cleanup = static function () use (&$created, &$cookies, &$configBefore, $pdo): void {
    foreach ($created['post'] as $id) $pdo->prepare('DELETE FROM web_posts WHERE id=?')->execute([$id]);
    foreach ($created['item'] as $id) $pdo->prepare('DELETE FROM web_section_items WHERE id=?')->execute([$id]);
    foreach ($created['section'] as $id) { $pdo->prepare('DELETE FROM web_section_items WHERE section_id=?')->execute([$id]); $pdo->prepare('DELETE FROM web_sections WHERE id=?')->execute([$id]); }
    foreach ($created['bukti'] as $id) $pdo->prepare('DELETE FROM akr_bukti_fisik WHERE id=?')->execute([$id]);
    foreach ($created['transaksi'] as $id) $pdo->prepare('DELETE FROM pos_kantin_transaksi WHERE id=?')->execute([$id]);
    foreach ($created['produk'] as $id) $pdo->prepare('DELETE FROM pos_kantin_produk WHERE id=?')->execute([$id]);
    foreach ($created['kunjungan'] as $id) $pdo->prepare('DELETE FROM uks_kunjungan WHERE id=?')->execute([$id]);
    foreach ($created['rekam'] as $id) $pdo->prepare('DELETE FROM uks_rekam_medis WHERE id=?')->execute([$id]);
    foreach ($created['pembiasaan'] as $id) $pdo->prepare('DELETE FROM thf_pembiasaan WHERE id=?')->execute([$id]);
    foreach ($created['setoran'] as $id) $pdo->prepare('DELETE FROM thf_setoran WHERE id=?')->execute([$id]);
    foreach ($created['program'] as $id) $pdo->prepare('DELETE FROM ib_remedial_pengayaan WHERE id=?')->execute([$id]);
    foreach ($created['diag'] as $id) $pdo->prepare('DELETE FROM ib_diagnostik WHERE id=?')->execute([$id]);
    foreach ($created['disposisi'] as $id) $pdo->prepare('DELETE FROM tu_disposisi WHERE id=?')->execute([$id]);
    foreach ($created['surat'] as $id) { $pdo->prepare('DELETE FROM tu_disposisi WHERE id_surat=?')->execute([$id]); $pdo->prepare('DELETE FROM tu_surat WHERE id=?')->execute([$id]); }
    foreach ($created['student'] as $id) { $pdo->prepare('DELETE FROM kelas_siswa WHERE id_siswa=?')->execute([$id]); $pdo->prepare('DELETE FROM keu_saldo_deposit WHERE id_siswa=?')->execute([$id]); }
    foreach ($created['user'] as $id) { $pdo->exec("DELETE FROM users_groups WHERE user_id=$id"); $pdo->exec("DELETE FROM log WHERE id_user=$id"); $pdo->exec("DELETE FROM users WHERE id=$id"); }
    foreach ($created['jabatan'] as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru=?')->execute([$id]);
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([$id]);
    foreach ($created['class'] as $id) $pdo->prepare('DELETE FROM master_kelas WHERE id_kelas=?')->execute([$id]);
    foreach ($created['student'] as $id) $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa=?')->execute([$id]);
    foreach ($created['mapel'] as $id) $pdo->prepare('DELETE FROM master_mapel WHERE id_mapel=?')->execute([$id]);
    if ($configBefore) { $fields = array_keys($configBefore); $set = implode(',', array_map(static function ($f) { return "$f=?"; }, $fields)); $pdo->prepare("UPDATE web_profile_config SET $set WHERE id=1")->execute(array_values($configBefore)); }
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 10 Operasional & CMS Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b10_anon_' . getmypid() . '.txt'; $tokens['anon'] = '';
checkB10('Anonymous operational API -> 401', apiB10('anon', 'GET', '/operasional/overview')['code'] === 401);
checkB10('Anonymous public surat verification is safe', apiB10('anon', 'GET', '/operasional/surat/verifikasi/invalid')['json']['data']['valid'] === false);

[$mapelA, $mapelNameA] = seedMapelB10('MapelA', 'Al-Qur’an Hadis'); [$mapelB, $mapelNameB] = seedMapelB10('MapelB', 'Matematika');
$classA = seedClassB10('A', 1); $classB = seedClassB10('B', 2); $studentA = seedStudentB10('SiswaA', $classA); $studentB = seedStudentB10('SiswaB', $classB);
$guruA = seedGuruB10('GuruA', $classA, $mapelA, $mapelNameA); $guruB = seedGuruB10('GuruB', $classB, $mapelB, $mapelNameB); $kaTU = seedGuruB10('KaTU', $classA, $mapelA, $mapelNameA, 6);
$siswa = seedUserB10('siswa', 'siswa'); $parent = seedUserB10('ortu', 'orangtua');
$pdo->prepare('UPDATE master_kelas SET guru_id=? WHERE id_kelas=?')->execute([$guruA[3], $classA]);
foreach ([['admin', 'admin', 'admin123'], ['guruA', $guruA[0], $guruA[1]], ['guruB', $guruB[0], $guruB[1]], ['kaTU', $kaTU[0], $kaTU[1]], ['siswa', $siswa[0], $siswa[1]], ['ortu', $parent[0], $parent[1]]] as [$role, $identity, $password]) loginB10($role, $identity, $password);

// E-Surat and public verification.
$surat = apiB10('admin', 'POST', '/operasional/surat/save', ['jenis' => 'keluar', 'perihal' => $marker . ' Surat', 'pengirim_tujuan' => 'Wali Murid', 'tanggal_surat' => date('Y-m-d'), 'ringkasan' => 'Uji Batch 10']);
$suratId = (int)($surat['json']['data']['id'] ?? 0); if ($suratId) $created['surat'][] = $suratId;
$token = $surat['json']['data']['surat']['verify_token'] ?? '';
checkB10('E-Surat CRUD creates numbered letter', $surat['code'] === 201 && $suratId > 0 && !empty($surat['json']['data']['surat']['nomor_surat']));
checkB10('E-Surat update changes letter subject', apiB10('admin', 'POST', '/operasional/surat/save', ['id' => $suratId, 'jenis' => 'keluar', 'perihal' => $marker . ' Surat Update', 'pengirim_tujuan' => 'Wali Murid', 'tanggal_surat' => date('Y-m-d')])['code'] === 200);
$verify = apiB10('anon', 'GET', '/operasional/surat/verifikasi/' . $token);
checkB10('Public verification returns safe valid payload', $verify['code'] === 200 && ($verify['json']['data']['valid'] ?? false) && ($verify['json']['data']['nomor_surat'] ?? '') !== '', substr($verify['body'], 0, 500));
checkB10('Public verification omits sensitive letter fields', !array_key_exists('isi_surat_html', $verify['json']['data'] ?? []) && !array_key_exists('file_lampiran_url', $verify['json']['data'] ?? []) && !array_key_exists('created_by', $verify['json']['data'] ?? []));
$disp = apiB10('admin', 'POST', '/operasional/surat/disposisi', ['id_surat' => $suratId, 'kepada_jabatan' => 'Guru Mapel', 'kepada_guru_id' => $guruA[3], 'instruksi' => 'Tindak lanjuti surat']);
$dispId = (int)($disp['json']['data']['id'] ?? 0); if ($dispId) $created['disposisi'][] = $dispId;
checkB10('Disposition issued to teacher', $disp['code'] === 201 && $dispId > 0);
$listA = apiB10('guruA', 'GET', '/operasional/surat'); $listB = apiB10('guruB', 'GET', '/operasional/surat');
$idsA = array_map('intval', array_column($listA['json']['data']['surat_list'] ?? [], 'id'));
$idsB = array_map('intval', array_column($listB['json']['data']['surat_list'] ?? [], 'id'));
checkB10('Teacher sees only addressed letters', $listA['code'] === 200 && in_array($suratId, $idsA, true) && !in_array($suratId, $idsB, true), 'A=' . json_encode($idsA) . ' B=' . json_encode($idsB));
checkB10('Teacher statistics are scoped to addressed letters', (int)($listA['json']['data']['stats']['surat_keluar'] ?? -1) === 1 && (int)($listA['json']['data']['stats']['surat_masuk'] ?? -1) === 0);
checkB10('Addressed teacher can update disposition', apiB10('guruA', 'POST', '/operasional/surat/disposisi/update', ['id' => $dispId, 'status_tindak_lanjut' => 'selesai', 'catatan_pelaksana' => 'Selesai'])['code'] === 200);
checkB10('Other teacher cannot update disposition', apiB10('guruB', 'POST', '/operasional/surat/disposisi/update', ['id' => $dispId, 'status_tindak_lanjut' => 'selesai'])['code'] === 403);
$dispNull = apiB10('admin', 'POST', '/operasional/surat/disposisi', ['id_surat' => $suratId, 'kepada_jabatan' => 'Staf TU', 'instruksi' => 'Tanpa penerima guru']);
$dispNullId = (int)($dispNull['json']['data']['id'] ?? 0); if ($dispNullId) $created['disposisi'][] = $dispNullId;
checkB10('Disposition without recipient is created', $dispNull['code'] === 201 && $dispNullId > 0);
checkB10('Teacher cannot claim disposition with null recipient', apiB10('guruA', 'POST', '/operasional/surat/disposisi/update', ['id' => $dispNullId, 'status_tindak_lanjut' => 'selesai'])['code'] === 403);
checkB10('Ordinary teacher cannot create letters', apiB10('guruA', 'POST', '/operasional/surat/save', ['jenis' => 'keluar', 'perihal' => 'Forbidden', 'pengirim_tujuan' => 'X'])['code'] === 403);

// Diagnostic and remedial ownership.
$diag = apiB10('guruA', 'POST', '/operasional/diagnostik/save', ['id_kelas' => $classA, 'siswa_ids' => [$studentA], 'gaya_belajar' => [$studentA => 'Visual'], 'kesiapan_belajar' => [$studentA => 'Cukup Siap'], 'minat_bakat' => [$studentA => 'Membaca'], 'catatan_diferensiasi' => [$studentA => 'Aktif']]);
checkB10('Subject teacher saves diagnostic profile', $diag['code'] === 200 && ($diag['json']['data']['saved'] ?? 0) === 1);
$diagId = (int)$pdo->query("SELECT id FROM ib_diagnostik WHERE id_siswa=$studentA ORDER BY id DESC LIMIT 1")->fetchColumn(); if ($diagId) $created['diag'][] = $diagId;
checkB10('Other teacher cannot save diagnostic for class', apiB10('guruB', 'POST', '/operasional/diagnostik/save', ['id_kelas' => $classA, 'siswa_ids' => [$studentA]])['code'] === 403);
checkB10('Teacher cannot load an unassigned class roster', apiB10('guruA', 'GET', '/operasional/diagnostik?id_kelas=' . $classB)['code'] === 403);
checkB10('Mapel/class ownership uses exact assignment pairs', apiB10('guruA', 'POST', '/operasional/diagnostik/program', ['id_kelas' => $classB, 'id_mapel' => $mapelA, 'id_siswa' => $studentB, 'jenis' => 'remedial', 'nilai_awal' => 50, 'kktp_target' => 75, 'bentuk_layanan' => 'Bimbingan kecil'])['code'] === 403);
$program = apiB10('guruA', 'POST', '/operasional/diagnostik/program', ['id_kelas' => $classA, 'id_mapel' => $mapelA, 'id_siswa' => $studentA, 'jenis' => 'remedial', 'nilai_awal' => 65, 'kktp_target' => 75, 'bentuk_layanan' => 'Bimbingan kecil']);
$programId = (int)($program['json']['data']['id'] ?? 0); if ($programId) $created['program'][] = $programId;
checkB10('Subject teacher creates remedial program', $program['code'] === 201 && $programId > 0);
checkB10('Other teacher cannot update remedial result', apiB10('guruB', 'POST', '/operasional/diagnostik/program/hasil', ['id' => $programId, 'nilai_akhir' => 90])['code'] === 403);
checkB10('Owner updates remedial result', apiB10('guruA', 'POST', '/operasional/diagnostik/program/hasil', ['id' => $programId, 'nilai_akhir' => 90, 'catatan_guru' => 'Tuntas'])['code'] === 200);

// Tahfidz and character habituation.
$setoran = apiB10('guruA', 'POST', '/operasional/tahfidz/setoran', ['id_siswa' => $studentA, 'tanggal' => date('Y-m-d'), 'jenis' => 'ziyadah', 'juz' => 30, 'surah' => 'An-Naba', 'ayat_mulai' => 1, 'ayat_selesai' => 10, 'predikat' => 'Mumtaz']);
$setoranId = (int)($setoran['json']['data']['id'] ?? 0); if ($setoranId) $created['setoran'][] = $setoranId;
checkB10('Tahfidz teacher saves setoran', $setoran['code'] === 201 && $setoranId > 0);
checkB10('Other teacher cannot save setoran for class', apiB10('guruB', 'POST', '/operasional/tahfidz/setoran', ['id_siswa' => $studentA, 'surah' => 'Al-Mulk'])['code'] === 403);
checkB10('Teacher cannot load an unassigned tahfidz class roster', apiB10('guruA', 'GET', '/operasional/tahfidz?id_kelas=' . $classB)['code'] === 403);
$adminTahfidz = apiB10('admin', 'GET', '/operasional/tahfidz?id_kelas=' . $classA);
$adminSetoranStudents = array_values(array_unique(array_map('intval', array_column($adminTahfidz['json']['data']['setoran_list'] ?? [], 'id_siswa'))));
$adminRosterStudents = array_map('intval', array_column($adminTahfidz['json']['data']['siswa_list'] ?? [], 'id_siswa'));
checkB10('Manager tahfidz class filter joins and scopes records', $adminTahfidz['code'] === 200 && $adminSetoranStudents === [$studentA] && $adminRosterStudents === [$studentA], json_encode([$adminSetoranStudents, $adminRosterStudents]));
checkB10('Tahfidz teacher updates setoran', apiB10('guruA', 'POST', '/operasional/tahfidz/setoran', ['id' => $setoranId, 'id_siswa' => $studentA, 'tanggal' => date('Y-m-d'), 'jenis' => 'murojaah', 'juz' => 30, 'surah' => 'An-Naba', 'ayat_mulai' => 1, 'ayat_selesai' => 10, 'predikat' => 'Jayyid Jiddan'])['code'] === 201 && (string)$pdo->query("SELECT predikat FROM thf_setoran WHERE id=$setoranId")->fetchColumn() === 'Jayyid Jiddan');
$pemb = apiB10('guruA', 'POST', '/operasional/tahfidz/pembiasaan', ['id_kelas' => $classA, 'tanggal' => date('Y-m-d'), 'siswa_ids' => [$studentA], 'dhuha' => [$studentA => 1], 'jamaah' => [$studentA => 1], 'tadarus' => [$studentA => 1], 'infaq' => [$studentA => 1], 'adab' => [$studentA => 1]]);
checkB10('Wali/subject teacher saves mutabaah', $pemb['code'] === 200 && ($pemb['json']['data']['saved'] ?? 0) === 1);
$pembId = (int)$pdo->query("SELECT id FROM thf_pembiasaan WHERE id_siswa=$studentA ORDER BY id DESC LIMIT 1")->fetchColumn(); if ($pembId) $created['pembiasaan'][] = $pembId;
$pembUpdate = apiB10('guruA', 'POST', '/operasional/tahfidz/pembiasaan', ['id_kelas' => $classA, 'tanggal' => date('Y-m-d'), 'siswa_ids' => [$studentA], 'dhuha' => [$studentA => 0], 'jamaah' => [$studentA => 0], 'tadarus' => [$studentA => 0], 'infaq' => [$studentA => 0], 'adab' => [$studentA => 0], 'catatan' => [$studentA => $marker . ' Update']]);
checkB10('Mutabaah update upserts existing daily record', $pembUpdate['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM thf_pembiasaan WHERE id_siswa=$studentA AND tanggal=CURDATE()")->fetchColumn() === 1 && (string)$pdo->query("SELECT catatan FROM thf_pembiasaan WHERE id=$pembId")->fetchColumn() === $marker . ' Update');
checkB10('Mutabaah delete removes daily record', apiB10('guruA', 'POST', '/operasional/tahfidz/pembiasaan/delete', ['id' => $pembId])['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM thf_pembiasaan WHERE id=$pembId")->fetchColumn() === 0);

// UKS and canteen.
$rekam = apiB10('admin', 'POST', '/operasional/uks/rekam', ['id_siswa' => $studentA, 'golongan_darah' => 'O', 'tinggi_cm' => 150, 'berat_kg' => 45, 'riwayat_alergi' => '-', 'penyakit_kronis' => '-', 'kontak_darurat' => '081234567891']);
$rekamId = (int)$pdo->query("SELECT id FROM uks_rekam_medis WHERE id_siswa=$studentA")->fetchColumn(); if ($rekamId) $created['rekam'][] = $rekamId;
checkB10('UKS officer saves medical record', $rekam['code'] === 200 && $rekamId > 0);
$rekamEmpty = apiB10('admin', 'POST', '/operasional/uks/rekam', ['id_siswa' => $studentB, 'golongan_darah' => '-', 'tinggi_cm' => '', 'berat_kg' => '']);
$rekamEmptyId = (int)$pdo->query("SELECT id FROM uks_rekam_medis WHERE id_siswa=$studentB")->fetchColumn(); if ($rekamEmptyId) $created['rekam'][] = $rekamEmptyId;
$emptyMeasurements = $pdo->query("SELECT tinggi_cm,berat_kg FROM uks_rekam_medis WHERE id_siswa=$studentB")->fetch(PDO::FETCH_ASSOC);
checkB10('UKS optional measurements store NULL when empty', $rekamEmpty['code'] === 200 && $emptyMeasurements && $emptyMeasurements['tinggi_cm'] === null && $emptyMeasurements['berat_kg'] === null);
checkB10('UKS medical record updates existing student', apiB10('admin', 'POST', '/operasional/uks/rekam', ['id_siswa' => $studentA, 'golongan_darah' => 'O', 'tinggi_cm' => 155, 'berat_kg' => 46])['code'] === 200 && (float)$pdo->query("SELECT tinggi_cm FROM uks_rekam_medis WHERE id_siswa=$studentA")->fetchColumn() === 155.0);
$kunj = apiB10('admin', 'POST', '/operasional/uks/kunjungan', ['id_siswa' => $studentA, 'tanggal' => date('Y-m-d'), 'keluhan' => 'Sakit kepala', 'tindakan_obat' => 'Istirahat', 'status_pulang' => 'istirahat_uks']);
$kunjId = (int)($kunj['json']['data']['id'] ?? 0); if ($kunjId) $created['kunjungan'][] = $kunjId;
checkB10('UKS officer saves visit', $kunj['code'] === 201 && $kunjId > 0);
checkB10('UKS officer updates visit', apiB10('admin', 'POST', '/operasional/uks/kunjungan', ['id' => $kunjId, 'id_siswa' => $studentA, 'tanggal' => date('Y-m-d'), 'keluhan' => 'Sakit kepala dan mual', 'tindakan_obat' => 'Istirahat dan minum air', 'status_pulang' => 'kembali_kelas'])['code'] === 201 && (string)$pdo->query("SELECT status_pulang FROM uks_kunjungan WHERE id=$kunjId")->fetchColumn() === 'kembali_kelas');
$produk = apiB10('admin', 'POST', '/operasional/kantin/produk', ['nama_produk' => $marker . ' Roti', 'kategori' => 'makanan', 'harga' => 5000, 'stok' => 10]);
$produkId = (int)($produk['json']['data']['id'] ?? 0); if ($produkId) $created['produk'][] = $produkId;
checkB10('Canteen manager creates product', $produk['code'] === 201 && $produkId > 0);
checkB10('Canteen manager updates product', apiB10('admin', 'POST', '/operasional/kantin/produk', ['id' => $produkId, 'nama_produk' => $marker . ' Roti Update', 'kategori' => 'makanan', 'harga' => 5000, 'stok' => 8])['code'] === 201 && (int)$pdo->query("SELECT stok FROM pos_kantin_produk WHERE id=$produkId")->fetchColumn() === 8);
checkB10('Canteen top-up increases deposit', apiB10('admin', 'POST', '/operasional/kantin/topup', ['id_siswa' => $studentA, 'nominal' => 20000])['json']['data']['saldo'] === 20000);
$trx = apiB10('admin', 'POST', '/operasional/kantin/checkout', ['id_siswa' => $studentA, 'id_produk' => $produkId, 'qty' => 2, 'metode' => 'saldo_deposit']);
$trxId = (int)$pdo->query("SELECT id FROM pos_kantin_transaksi WHERE id_siswa=$studentA ORDER BY id DESC LIMIT 1")->fetchColumn(); if ($trxId) $created['transaksi'][] = $trxId;
checkB10('Cashless checkout updates stock and balance', $trx['code'] === 200 && ($trx['json']['data']['total_belanja'] ?? 0) === 10000 && ($trx['json']['data']['saldo'] ?? 0) === 10000);
checkB10('UKS visit delete removes record', apiB10('admin', 'POST', '/operasional/uks/kunjungan/delete', ['id' => $kunjId])['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM uks_kunjungan WHERE id=$kunjId")->fetchColumn() === 0);
checkB10('Canteen product delete deactivates record', apiB10('admin', 'POST', '/operasional/kantin/produk/delete', ['id' => $produkId])['code'] === 200 && (int)$pdo->query("SELECT is_active FROM pos_kantin_produk WHERE id=$produkId")->fetchColumn() === 0);
checkB10('Ordinary teacher cannot access UKS', apiB10('guruA', 'GET', '/operasional/uks')['code'] === 403);
checkB10('Ordinary teacher cannot access canteen', apiB10('guruA', 'GET', '/operasional/kantin')['code'] === 403);
checkB10('Ka TU cannot access student diagnostic data', apiB10('kaTU', 'GET', '/operasional/diagnostik')['code'] === 403);
checkB10('Ka TU cannot access tahfidz class data', apiB10('kaTU', 'GET', '/operasional/tahfidz')['code'] === 403);

// Accreditation.
$akr = apiB10('admin', 'GET', '/operasional/akreditasi');
$butirId = (int)$pdo->query('SELECT id FROM akr_butir_dokumen ORDER BY id LIMIT 1')->fetchColumn();
$bukti = apiB10('admin', 'POST', '/operasional/akreditasi/bukti', ['id_butir' => $butirId, 'tahun' => (int)date('Y'), 'judul_dokumen' => $marker . ' Bukti', 'tautan_url' => 'https://example.invalid/bukti']);
$buktiId = (int)($bukti['json']['data']['id'] ?? 0); if ($buktiId) $created['bukti'][] = $buktiId;
checkB10('Accreditation overview and evidence upload', $akr['code'] === 200 && $bukti['code'] === 201 && $buktiId > 0);
checkB10('Accreditation rejects unsafe document URL', apiB10('admin', 'POST', '/operasional/akreditasi/bukti', ['id_butir' => $butirId, 'tahun' => (int)date('Y'), 'judul_dokumen' => $marker . ' Unsafe', 'tautan_url' => 'javascript:alert(1)'])['code'] === 422);
checkB10('Accreditation evidence updates document metadata', apiB10('admin', 'POST', '/operasional/akreditasi/bukti', ['id' => $buktiId, 'id_butir' => $butirId, 'tahun' => (int)date('Y'), 'judul_dokumen' => $marker . ' Bukti Update', 'tautan_url' => 'https://example.invalid/bukti-update', 'catatan' => 'Diperbarui'])['code'] === 201 && (string)$pdo->query("SELECT judul_dokumen FROM akr_bukti_fisik WHERE id=$buktiId")->fetchColumn() === $marker . ' Bukti Update');
checkB10('Accreditation evidence verification', apiB10('admin', 'POST', '/operasional/akreditasi/bukti/verifikasi', ['id' => $buktiId, 'status_verifikasi' => 'terverifikasi'])['code'] === 200);
checkB10('Accreditation evidence delete removes document', apiB10('admin', 'POST', '/operasional/akreditasi/bukti/delete', ['id' => $buktiId])['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM akr_bukti_fisik WHERE id=$buktiId")->fetchColumn() === 0);

// Website profile CMS.
$web = apiB10('admin', 'GET', '/webprofile/overview');
$section = apiB10('admin', 'POST', '/webprofile/sections', ['title' => $marker . ' Section', 'subtitle' => 'Uji CMS', 'section_type' => 'signature_program', 'sort_order' => 1, 'is_active' => 1]);
$sectionId = (int)($section['json']['data']['id'] ?? 0); if ($sectionId) $created['section'][] = $sectionId;
$item = apiB10('admin', 'POST', '/webprofile/sections/items', ['section_id' => $sectionId, 'title' => $marker . ' Item', 'content' => '<p>Konten aman</p>', 'sort_order' => 1, 'is_active' => 1]);
$itemId = (int)($item['json']['data']['id'] ?? 0); if ($itemId) $created['item'][] = $itemId;
$post = apiB10('admin', 'POST', '/webprofile/posts', ['title' => $marker . ' Artikel', 'slug' => strtolower($marker) . '-artikel', 'category' => 'Berita', 'summary' => 'Ringkasan', 'content' => '<p>Isi artikel</p>', 'is_published' => 1]);
$postId = (int)($post['json']['data']['id'] ?? 0); if ($postId) $created['post'][] = $postId;
checkB10('Webprofile overview, section, item and post CRUD', $web['code'] === 200 && $section['code'] === 201 && $item['code'] === 201 && $post['code'] === 201);
$xssPayload = '<p>Konten aman</p><script>alert(1)</script><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">bad</a><strong>setelah</strong>';
$itemXss = apiB10('admin', 'POST', '/webprofile/sections/items', ['id' => $itemId, 'section_id' => $sectionId, 'title' => $marker . ' Item XSS', 'content' => $xssPayload, 'sort_order' => 1, 'is_active' => 1]);
$cleanContent = (string)$pdo->query("SELECT content FROM web_section_items WHERE id=$itemId")->fetchColumn();
checkB10('CMS HTML sanitizer removes scripts, handlers, and unsafe URLs', $itemXss['code'] === 201 && stripos($cleanContent, '<script') === false && stripos($cleanContent, 'onerror') === false && stripos($cleanContent, 'javascript:') === false && strpos($cleanContent, 'Konten aman') !== false && strpos($cleanContent, '<strong>setelah</strong>') !== false, $cleanContent);
checkB10('CMS rejects unsafe section item URL', apiB10('admin', 'POST', '/webprofile/sections/items', ['section_id' => $sectionId, 'title' => $marker . ' Unsafe Item', 'media_url' => 'javascript:alert(1)'])['code'] === 422);
checkB10('CMS rejects unsafe config URL', apiB10('admin', 'POST', '/webprofile/config', ['hero_cta_url' => 'javascript:alert(1)'])['code'] === 422);
checkB10('CMS rejects unsafe config color', apiB10('admin', 'POST', '/webprofile/config', ['primary_color' => 'red; background:url(javascript:alert(1))'])['code'] === 422);
checkB10('CMS rejects unsafe custom domain', apiB10('admin', 'POST', '/webprofile/config', ['custom_domain' => 'example.com<script>'])['code'] === 422);
checkB10('CMS validates principal photo URL', apiB10('admin', 'POST', '/webprofile/config', ['foto_kepala' => 'javascript:alert(1)'])['code'] === 422);
checkB10('Webprofile section, item and post update', apiB10('admin', 'POST', '/webprofile/sections', ['id' => $sectionId, 'title' => $marker . ' Section Update', 'section_type' => 'signature_program', 'sort_order' => 1, 'is_active' => 1])['code'] === 201 && apiB10('admin', 'POST', '/webprofile/sections/items', ['id' => $itemId, 'section_id' => $sectionId, 'title' => $marker . ' Item Update', 'content' => '<p>Update aman</p>', 'sort_order' => 1, 'is_active' => 1])['code'] === 201 && apiB10('admin', 'POST', '/webprofile/posts', ['id' => $postId, 'title' => $marker . ' Artikel Update', 'slug' => strtolower($marker) . '-artikel', 'content' => '<p>Update</p>', 'is_published' => 1])['code'] === 201);
$sitemap = apiB10('anon', 'GET', '/webprofile/sitemap');
checkB10('Public sitemap includes published post at portal route', $sitemap['code'] === 200 && strpos($sitemap['body'], '/portal/read/' . strtolower($marker) . '-artikel') !== false);
checkB10('Webprofile post can be unpublished', apiB10('admin', 'POST', '/webprofile/posts', ['id' => $postId, 'title' => $marker . ' Artikel Update', 'slug' => strtolower($marker) . '-artikel', 'content' => '<p>Update</p>', 'is_published' => 0])['code'] === 201);
$sitemapDraft = apiB10('anon', 'GET', '/webprofile/sitemap');
checkB10('Public sitemap excludes draft post', strpos($sitemapDraft['body'], '/portal/read/' . strtolower($marker) . '-artikel') === false);
checkB10('Webprofile post, item and section delete', apiB10('admin', 'POST', '/webprofile/posts/delete', ['id' => $postId])['code'] === 200 && apiB10('admin', 'POST', '/webprofile/sections/items/delete', ['id' => $itemId])['code'] === 200 && apiB10('admin', 'POST', '/webprofile/sections/delete', ['id' => $sectionId])['code'] === 200);
checkB10('Ordinary teacher cannot manage Webprofile', apiB10('guruA', 'GET', '/webprofile/overview')['code'] === 403);
checkB10('E-Surat delete removes letter and invalidates verification', apiB10('admin', 'POST', '/operasional/surat/delete', ['id' => $suratId])['code'] === 200 && apiB10('anon', 'GET', '/operasional/surat/verifikasi/' . $token)['json']['data']['valid'] === false);

// Strict deny matrix.
foreach (['siswa', 'ortu'] as $role) {
    foreach ([['GET', '/operasional/overview', null], ['GET', '/operasional/surat', null], ['POST', '/operasional/surat/save', ['perihal' => 'X', 'pengirim_tujuan' => 'Y']], ['GET', '/operasional/diagnostik', null], ['POST', '/operasional/diagnostik/save', ['id_kelas' => $classA, 'siswa_ids' => [$studentA]]], ['GET', '/operasional/tahfidz', null], ['POST', '/operasional/tahfidz/pembiasaan', ['id_kelas' => $classA, 'siswa_ids' => [$studentA]]], ['GET', '/operasional/uks', null], ['POST', '/operasional/uks/rekam', ['id_siswa' => $studentA]], ['GET', '/operasional/kantin', null], ['POST', '/operasional/kantin/produk', ['nama_produk' => 'Forbidden']], ['GET', '/operasional/akreditasi', null], ['POST', '/operasional/akreditasi/bukti', ['id_butir' => $butirId, 'judul_dokumen' => 'Forbidden']], ['GET', '/webprofile/overview', null], ['POST', '/webprofile/posts', ['title' => 'Forbidden']], ['POST', '/webprofile/config', ['site_title' => 'Forbidden']]] as [$method, $path, $body]) checkB10("$role denied $method $path -> 403", apiB10($role, $method, $path, $body)['code'] === 403);
}
$source = '';
foreach (array_merge(glob(__DIR__ . '/../frontend/src/features/operasional/*.tsx') ?: [], glob(__DIR__ . '/../frontend/src/features/webprofile/*.tsx') ?: []) as $file) $source .= file_get_contents($file);
checkB10('No classic operational/CMS escape links in SPA', !preg_match('~(?:href|src)=[\'\"]/(?:persuratan|intervensibelajar|tahfidz|layananpenunjang|akreditasi|webprofile)(?:/|[\'\"?#])~', $source));

@unlink($cookies['anon']); $cookies['anon'] = '';
echo $fails === 0 ? "\n== BATCH 10 OPERASIONAL E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
