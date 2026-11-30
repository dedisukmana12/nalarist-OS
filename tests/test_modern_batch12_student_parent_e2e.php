<?php
/**
 * Batch 12 student/parent portals and CBT execution regression.
 * Run: php tests/test_modern_batch12_student_parent_e2e.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B12' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$fails = 0; $cookies = []; $tokens = [];
$created = ['user' => [], 'class' => [], 'student' => [], 'mapel' => [], 'class_schedule' => [], 'material' => [], 'kjm' => [], 'schedule' => [], 'bank' => [], 'question' => [], 'jenis' => [], 'item' => [], 'bill' => [], 'method' => [], 'transaction' => [], 'parent_link' => [], 'thread' => [], 'message' => [], 'blast' => [], 'category' => [], 'discipline_category' => [], 'achievement' => [], 'book' => [], 'loan' => [], 'project' => [], 'discipline' => [], 'note' => [], 'post' => [], 'token' => [], 'file' => []];
$tokenBefore = $pdo->query('SELECT * FROM cbt_token ORDER BY id_token DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: null;

function requestB12(string $role, string $method, string $path, ?array $body = null, array $files = []): array
{
    global $domain, $cookies, $tokens;
    if (!isset($cookies[$role])) $cookies[$role] = sys_get_temp_dir() . '/nos_b12_' . $role . '_' . getmypid() . '.txt';
    $headers = ['Accept: application/json'];
    if (($body !== null || $files) && isset($tokens[$role])) $headers[] = 'X-CSRF-TOKEN: ' . $tokens[$role];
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
function apiB12(string $role, string $method, string $path, ?array $body = null, array $files = []): array { return requestB12($role, $method, '/api/v1' . $path, $body, $files); }
function checkB12(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n"; if (!$ok) $fails++; }
function loginB12(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_b12_' . $role . '_' . getmypid() . '.txt'; $tokens[$role] = '';
    $auth = requestB12($role, 'GET', '/auth'); preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match); $tokens[$role] = $match[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login'); curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]); curl_exec($ch); curl_close($ch);
    $boot = apiB12($role, 'GET', '/bootstrap'); checkB12("$role login/bootstrap -> 200", $boot['code'] === 200, 'HTTP ' . $boot['code']);
}
function seedUserB12(string $suffix, string $group): array
{
    global $pdo, $marker, $created; $identity = strtolower($marker . '_' . $suffix); $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES (?,?,?,?,?,1,?,?,?)')->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Batch12', $suffix, '081234567899']);
    $userId = (int)$pdo->lastInsertId(); $created['user'][] = $userId; $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn(); $pdo->prepare('INSERT INTO users_groups (user_id,group_id) VALUES (?,?)')->execute([$userId, $groupId]); return [$identity, $password, $userId];
}
function seedClassB12(string $suffix): int
{
    global $pdo, $marker, $created, $tp, $smt; $level = (int)$pdo->query('SELECT id_level FROM level_kelas ORDER BY id_level LIMIT 1')->fetchColumn(); $name = substr($marker . $suffix, 0, 20);
    $pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES (?,?,?,?,?,?,?)')->execute([$tp, $smt, $name, $name, $level, null, '1']); $id = (int)$pdo->lastInsertId(); $created['class'][] = $id; return $id;
}
function seedStudentB12(string $suffix, int $classId, string $username): int
{
    global $pdo, $marker, $created, $tp, $smt; $nisn = random_int(1000000000, 2147483647); $nis = substr($marker . $suffix, 0, 20);
    $pdo->prepare('INSERT INTO master_siswa (nisn,nis,nama,username,password,kelas_awal,nik,warga_negara,uid,nohp_ayah) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([$nisn, $nis, $marker . ' ' . $suffix, $username, 'x', 1, substr($marker . $suffix, 0, 30), 'Indonesia', $username, '081234567891']);
    $id = (int)$pdo->lastInsertId(); $created['student'][] = $id; $max = (int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa),0) FROM kelas_siswa')->fetchColumn(); $pdo->prepare('INSERT INTO kelas_siswa (id_kelas_siswa,id_tp,id_smt,id_siswa,id_kelas) VALUES (?,?,?,?,?)')->execute([$max + 1, $tp, $smt, $id, $classId]); return $id;
}
function seedMaterialB12(int $classId, int $mapelId, int $type): array
{
    global $pdo, $marker, $created, $tp, $smt; $judul = $marker . ($type === 1 ? ' Materi' : ' Tugas');
    $pdo->prepare('INSERT INTO kelas_materi (id_tp,id_smt,kode_materi,id_guru,materi_kelas,id_mapel,kode_mapel,judul_materi,isi_materi,status,youtube,jenis) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$tp, $smt, substr($marker, 10), null, serialize([$classId]), $mapelId, 'B12', $judul, '<p>Isi aman $x^2$</p><script>alert(1)</script>', 1, '', $type]);
    $materialId = (int)$pdo->lastInsertId(); $created['material'][] = $materialId; $kjm = bin2hex(random_bytes(16));
    $pdo->prepare('INSERT INTO kelas_jadwal_materi (id_kjm,id_tp,id_smt,id_materi,id_mapel,id_kelas,jadwal_materi,jenis) VALUES (?,?,?,?,?,?,?,?)')->execute([$kjm, $tp, $smt, $materialId, $mapelId, $classId, date('Y-m-d H:i:s'), $type]); $created['kjm'][] = $kjm; return [$materialId, $kjm, $judul];
}
function seedBankB12(int $classId, int $mapelId, bool $fiveTypes): int
{
    global $pdo, $marker, $created, $tp, $smt; $targets = $fiveTypes ? [1, 1, 1, 1, 1] : [1, 0, 0, 0, 0];
    $pdo->prepare('INSERT INTO cbt_bank_soal (bank_jenis_id,bank_kode,bank_level,bank_kelas,bank_mapel_id,bank_jurusan_id,bank_guru_id,bank_nama,kkm,jml_soal,jml_esai,tampil_pg,tampil_esai,bobot_pg,bobot_esai,opsi,status,id_tp,id_smt,deskripsi,jml_kompleks,tampil_kompleks,bobot_kompleks,jml_jodohkan,tampil_jodohkan,bobot_jodohkan,jml_isian,tampil_isian,bobot_isian,status_soal) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([0, $marker . ($fiveTypes ? 'A' : 'B'), '1', serialize([['kelas_id' => $classId, 'nama_kelas' => 'B12']]), $mapelId, 0, null, $marker . ' Bank', 70, $fiveTypes ? 5 : 1, $fiveTypes ? 1 : 0, $targets[0], $fiveTypes ? 1 : 0, 10, 20, 5, 1, $tp, $smt, 'Uji Batch 12', $targets[1], $targets[1], 10, $targets[2], $targets[2], 10, $targets[3], $targets[3], 10, 1]);
    $id = (int)$pdo->lastInsertId(); $created['bank'][] = $id; return $id;
}
function seedQuestionB12(int $bankId, int $mapelId, int $type, string $answer): int
{
    global $pdo, $created; $options = $type <= 2 ? ['A', 'B', 'C', 'D', 'E'] : ['', '', '', '', ''];
    $pdo->prepare('INSERT INTO cbt_soal (bank_id,mapel_id,jenis,nomor_soal,soal,opsi_a,opsi_b,opsi_c,opsi_d,opsi_e,jawaban,tampilkan,deskripsi) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$bankId, $mapelId, $type, 1, 'Soal tipe ' . $type . ' $x^2$', $options[0], $options[1], $options[2], $options[3], $options[4], $answer, 1, '']); $id = (int)$pdo->lastInsertId(); $created['question'][] = $id; return $id;
}
function seedScheduleB12(int $bankId, int $jenisId, bool $browserRequired = false): int
{
    global $pdo, $marker, $created, $tp, $smt; $pdo->prepare('INSERT INTO cbt_jadwal (id_tp,id_smt,id_bank,id_jenis,tgl_mulai,tgl_selesai,durasi_ujian,pengawas,acak_soal,acak_opsi,hasil_tampil,token,status,ulang,reset_login,rekap,jam_ke,jarak) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$tp, $smt, $bankId, $jenisId, date('Y-m-d H:i:s', time() - 3600), date('Y-m-d H:i:s', time() + 86400), 60, '', 1, 1, 1, 1, 1, 0, 1, 0, 1, 0]); $id = (int)$pdo->lastInsertId(); $created['schedule'][] = $id;
    foreach ($pdo->query("SHOW COLUMNS FROM cbt_jadwal LIKE 'exam_browser_required'")->fetchAll(PDO::FETCH_ASSOC) as $_) { $pdo->prepare('UPDATE cbt_jadwal SET exam_browser_required=? WHERE id_jadwal=?')->execute([$browserRequired ? 1 : 0, $id]); return $id; }
    $pdo->query('ALTER TABLE cbt_jadwal ADD COLUMN exam_browser_required TINYINT(1) NOT NULL DEFAULT 0'); $pdo->prepare('UPDATE cbt_jadwal SET exam_browser_required=? WHERE id_jadwal=?')->execute([$browserRequired ? 1 : 0, $id]); return $id;
}
function tempFileB12(string $prefix, string $content, string $mime): array { $path = tempnam(sys_get_temp_dir(), $prefix); file_put_contents($path, $content); return ['path' => $path, 'mime' => $mime]; }
function examBrowserProofB12(int $scheduleId, int $studentId, int $userId): array
{
    global $cookies, $env;
    $raw = is_file($cookies['siswaA']) ? (string)file_get_contents($cookies['siswaA']) : '';
    preg_match('/nos_sess_demo\s+(\S+)/', $raw, $match);
    $sessionId = $match[1] ?? '';
    $timestamp = (string)time();
    $nonce = bin2hex(random_bytes(16));
    $payload = 'v1|' . $scheduleId . '|' . $studentId . '|' . $userId . '|' . $sessionId . '|' . $timestamp . '|' . $nonce;
    return ['exam_browser_proof' => hash_hmac('sha256', $payload, $env['NOS_EXAM_BROWSER_SECRET']), 'exam_browser_ts' => $timestamp, 'exam_browser_nonce' => $nonce];
}

$cleanup = static function () use (&$created, &$cookies, &$tokenBefore, $pdo): void {
    foreach ($created['schedule'] as $id) { foreach (['cbt_koreksi_audit', 'cbt_proktor_audit', 'cbt_nilai', 'cbt_durasi_siswa', 'cbt_soal_siswa', 'log_ujian'] as $table) $pdo->prepare("DELETE FROM $table WHERE id_jadwal=?")->execute([$id]); $pdo->prepare('DELETE FROM cbt_jadwal WHERE id_jadwal=?')->execute([$id]); }
    foreach ($created['bank'] as $id) { $pdo->prepare('DELETE FROM cbt_soal WHERE bank_id=?')->execute([$id]); $pdo->prepare('DELETE FROM cbt_bank_soal WHERE id_bank=?')->execute([$id]); }
    foreach ($created['transaction'] as $id) { $row = $pdo->query("SELECT bukti_file FROM keu_transaksi WHERE id=$id")->fetch(PDO::FETCH_ASSOC); if ($row && $row['bukti_file'] && is_file(__DIR__ . '/../' . $row['bukti_file'])) @unlink(__DIR__ . '/../' . $row['bukti_file']); $pdo->prepare('DELETE FROM keu_transaksi WHERE id=?')->execute([$id]); }
    foreach ($created['bill'] as $id) $pdo->prepare('DELETE FROM keu_tagihan WHERE id=?')->execute([$id]);
    foreach ($created['method'] as $id) $pdo->prepare('DELETE FROM keu_metode_bayar WHERE id=?')->execute([$id]);
    foreach ($created['item'] as $id) $pdo->prepare('DELETE FROM keu_pos_item WHERE id=?')->execute([$id]);
    foreach ($created['kjm'] as $id) { foreach ($pdo->query("SELECT file FROM log_materi WHERE id_materi=" . $pdo->quote($id))->fetchAll(PDO::FETCH_COLUMN) as $file) if ($file && is_file(__DIR__ . '/../' . $file)) @unlink(__DIR__ . '/../' . $file); $pdo->prepare('DELETE FROM log_materi WHERE id_materi=?')->execute([$id]); $pdo->prepare('DELETE FROM kelas_jadwal_materi WHERE id_kjm=?')->execute([$id]); }
    foreach ($created['material'] as $id) $pdo->prepare('DELETE FROM kelas_materi WHERE id_materi=?')->execute([$id]);
    foreach ($created['project'] as $id) $pdo->prepare('DELETE FROM siswa_proyek_portofolio WHERE id=?')->execute([$id]);
    foreach ($created['loan'] as $id) $pdo->prepare('DELETE FROM perpustakaan_sirkulasi WHERE id=?')->execute([$id]);
    foreach ($created['book'] as $id) $pdo->prepare('DELETE FROM perpustakaan_buku WHERE id=?')->execute([$id]);
    foreach ($created['achievement'] as $id) $pdo->prepare('DELETE FROM bk_prestasi_siswa WHERE id=?')->execute([$id]);
    foreach ($created['category'] as $id) $pdo->prepare('DELETE FROM bk_kategori_prestasi WHERE id=?')->execute([$id]);
    foreach ($created['discipline'] as $id) $pdo->prepare('DELETE FROM disiplin_catatan WHERE id=?')->execute([$id]);
    foreach ($created['discipline_category'] as $id) $pdo->prepare('DELETE FROM disiplin_kategori WHERE id=?')->execute([$id]);
    foreach ($created['note'] as $id) $pdo->prepare('DELETE FROM kelas_catatan_wali WHERE id_catatan=?')->execute([$id]);
    foreach ($created['post'] as $id) $pdo->prepare('DELETE FROM post WHERE id_post=?')->execute([$id]);
    foreach ($created['blast'] as $id) { $pdo->prepare('DELETE FROM parent_blast_reads WHERE blast_id=?')->execute([$id]); $pdo->prepare('DELETE FROM parent_blasts WHERE id=?')->execute([$id]); }
    foreach ($created['thread'] as $id) { $pdo->prepare('DELETE FROM parent_messages WHERE thread_id=?')->execute([$id]); $pdo->prepare('DELETE FROM parent_threads WHERE id=?')->execute([$id]); }
    foreach ($created['message'] as $id) $pdo->prepare('DELETE FROM parent_messages WHERE id=?')->execute([$id]);
    foreach ($created['parent_link'] as $id) $pdo->prepare('DELETE FROM parent_siswa WHERE id=?')->execute([$id]);
    foreach ($created['student'] as $id) { foreach ($pdo->query("SELECT lampiran_foto FROM presensi_izin_ortu WHERE id_siswa=$id AND lampiran_foto IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN) as $file) if ($file && is_file(__DIR__ . '/../' . $file)) @unlink(__DIR__ . '/../' . $file); foreach (['keu_saldo_deposit', 'keu_mutasi_saldo', 'perpustakaan_sirkulasi', 'bk_prestasi_siswa', 'disiplin_catatan', 'kelas_catatan_wali', 'siswa_proyek_portofolio', 'presensi_izin_ortu', 'presensi_gerbang', 'log_materi'] as $table) $pdo->prepare("DELETE FROM $table WHERE id_siswa=?")->execute([$id]); $pdo->prepare('DELETE FROM kelas_siswa WHERE id_siswa=?')->execute([$id]); }
    foreach ($created['jenis'] as $id) $pdo->prepare('DELETE FROM cbt_jenis WHERE id_jenis=?')->execute([$id]);
    foreach ($created['class_schedule'] as $id) $pdo->prepare('DELETE FROM kelas_jadwal_mapel WHERE id_jadwal=?')->execute([$id]);
    foreach ($created['mapel'] as $id) $pdo->prepare('DELETE FROM master_mapel WHERE id_mapel=?')->execute([$id]);
    foreach ($created['user'] as $id) { foreach ($pdo->query("SELECT id FROM parent_threads WHERE parent_user_id=$id")->fetchAll(PDO::FETCH_COLUMN) as $threadId) { $pdo->prepare('DELETE FROM parent_messages WHERE thread_id=?')->execute([$threadId]); $pdo->prepare('DELETE FROM parent_threads WHERE id=?')->execute([$threadId]); } $pdo->exec("DELETE FROM users_groups WHERE user_id=$id"); $pdo->exec("DELETE FROM log WHERE id_user=$id"); $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]); }
    foreach ($created['class'] as $id) $pdo->prepare('DELETE FROM master_kelas WHERE id_kelas=?')->execute([$id]);
    foreach ($created['student'] as $id) $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa=?')->execute([$id]);
    foreach ($created['token'] as $id) $pdo->prepare('DELETE FROM cbt_token WHERE id_token=?')->execute([$id]);
    if ($tokenBefore) $pdo->prepare('UPDATE cbt_token SET token=?,auto=?,jarak=?,updated=? WHERE id_token=?')->execute([$tokenBefore['token'], $tokenBefore['auto'], $tokenBefore['jarak'], $tokenBefore['updated'], $tokenBefore['id_token']]); else $pdo->exec('DELETE FROM cbt_token');
    foreach ($created['file'] as $file) if (is_file($file)) @unlink($file);
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 12 Student & Parent Portal Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b12_anon_' . getmypid() . '.txt'; $tokens['anon'] = '';
checkB12('Anonymous student API -> 401', apiB12('anon', 'GET', '/siswa/dashboard')['code'] === 401);
checkB12('Anonymous parent API -> 401', apiB12('anon', 'GET', '/orangtua/dashboard')['code'] === 401);
checkB12('Insecure legacy student API is retired', requestB12('anon', 'GET', '/api/siswa/dashboard?id_siswa=1')['code'] === 410);
$legacySiswa = requestB12('anon', 'GET', '/siswa'); $legacyOrtu = requestB12('anon', 'GET', '/orangtua');
checkB12('Legacy student URL redirects to SPA', $legacySiswa['code'] === 302 && stripos($legacySiswa['headers'], '/app/siswa') !== false, $legacySiswa['headers']);
checkB12('Legacy parent URL redirects to SPA', $legacyOrtu['code'] === 302 && stripos($legacyOrtu['headers'], '/app/orangtua') !== false, $legacyOrtu['headers']);

$classA = seedClassB12('A'); $classB = seedClassB12('B'); $classC = seedClassB12('C');
$pdo->prepare('INSERT INTO master_mapel (nama_mapel,kode,kelompok,bobot_p,bobot_k,jenjang,urutan,status,deletable) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$marker . ' Mapel', $marker, 'A', 0, 0, 0, 1, 1, 0]); $mapelId = (int)$pdo->lastInsertId(); $created['mapel'][] = $mapelId;
$classScheduleId = (int)$pdo->query('SELECT COALESCE(MAX(id_jadwal),0)+1 FROM kelas_jadwal_mapel')->fetchColumn(); $pdo->prepare('INSERT INTO kelas_jadwal_mapel (id_jadwal,id_tp,id_smt,id_kelas,id_hari,jam_ke,id_mapel) VALUES (?,?,?,?,?,?,?)')->execute([$classScheduleId, $tp, $smt, $classA, (int)date('N'), 1, $mapelId]); $created['class_schedule'][] = $classScheduleId;
[$materialA, $kjmMateriA] = seedMaterialB12($classA, $mapelId, 1); [$materialTaskA, $kjmTaskA] = seedMaterialB12($classA, $mapelId, 2); [, $kjmMateriB] = seedMaterialB12($classB, $mapelId, 1);
[$siswaAIdentity, $siswaAPassword, $siswaAUser] = seedUserB12('siswa_a', 'siswa'); [$siswaBIdentity, $siswaBPassword, $siswaBUser] = seedUserB12('siswa_b', 'siswa'); [$parentIdentity, $parentPassword, $parentUser] = seedUserB12('ortu', 'orangtua'); [, , $parentBUser] = seedUserB12('ortu_b', 'orangtua');
$studentA = seedStudentB12('SiswaA', $classA, $siswaAIdentity); $studentB = seedStudentB12('SiswaB', $classB, $siswaBIdentity); $studentC = seedStudentB12('SiswaC', $classC, strtolower($marker . '_siswa_c'));
foreach ([[$parentUser, $studentA, 'ayah', 1], [$parentUser, $studentC, 'wali', 0], [$parentBUser, $studentB, 'ibu', 1]] as [$uid, $sid, $hubungan, $primary]) { $pdo->prepare('INSERT INTO parent_siswa (user_id,id_siswa,hubungan,is_primary) VALUES (?,?,?,?)')->execute([$uid, $sid, $hubungan, $primary]); $created['parent_link'][] = (int)$pdo->lastInsertId(); }
$pdo->prepare('INSERT INTO presensi_gerbang (id_tp,id_smt,id_siswa,id_kelas,tanggal,jenis,waktu,status,menit_telat,metode) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([$tp, $smt, $studentA, $classA, date('Y-m-d'), 'masuk', date('Y-m-d H:i:s'), 'tepat_waktu', 0, 'manual_piket']);
$pdo->prepare('INSERT INTO siswa_proyek_portofolio (id_siswa,id_kelas,judul,tipe_karya,mata_pelajaran,deskripsi_masalah,solusi_inovasi,hasil_refleksi,nilai_angka,status_kurasi,is_published_portal) VALUES (?,?,?,?,?,?,?,?,?,?,?)')->execute([$studentA, $classA, $marker . ' Proyek', 'pbl_proyek', 'IPA', 'Masalah', 'Inovasi', 'Refleksi', 90, 'disetujui', 1]); $created['project'][] = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO bk_kategori_prestasi (nama_kategori,tingkat,poin_penghargaan) VALUES (?,?,?)')->execute([$marker . ' Kategori', 'kabupaten', 20]); $categoryId = (int)$pdo->lastInsertId(); $created['category'][] = $categoryId;
$pdo->prepare('INSERT INTO bk_prestasi_siswa (id_siswa,id_kategori,nama_prestasi,bidang,tingkat,peringkat,poin_prestasi,tanggal_perolehan) VALUES (?,?,?,?,?,?,?,?)')->execute([$studentA, $categoryId, $marker . ' Prestasi', 'akademik_sains', 'Kabupaten', 'Juara 1', 20, date('Y-m-d')]); $created['achievement'][] = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO perpustakaan_buku (judul,pengarang,barcode_buku,kategori,stok_total,stok_tersedia,is_active) VALUES (?,?,?,?,?,?,1)')->execute([$marker . ' Buku', 'Penulis', $marker, 'Umum', 1, 0]); $bookId = (int)$pdo->lastInsertId(); $created['book'][] = $bookId;
$pdo->prepare('INSERT INTO perpustakaan_sirkulasi (kode_transaksi,id_buku,id_siswa,tanggal_pinjam,batas_kembali,status) VALUES (?,?,?,?,?,?)')->execute([$marker, $bookId, $studentA, date('Y-m-d'), date('Y-m-d', strtotime('+7 days')), 'dipinjam']); $created['loan'][] = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO disiplin_kategori (kode,nama,jenis,tingkat,poin) VALUES (?,?,?,?,?)')->execute([$marker, $marker . ' Kat', 'pelanggaran', 'ringan', 5]); $disciplineCategory = (int)$pdo->lastInsertId(); $created['discipline_category'][] = $disciplineCategory;
$pdo->prepare('INSERT INTO disiplin_catatan (id_siswa,id_kelas,id_tp,id_smt,id_kategori,jenis,poin,tanggal,kronologi,pelapor_user_id,status,tampil_ke_ortu) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$studentA, $classA, $tp, $smt, $disciplineCategory, 'pelanggaran', 5, date('Y-m-d'), 'Catatan terlihat', $siswaAUser, 'baru', 1]); $created['discipline'][] = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO disiplin_catatan (id_siswa,id_kelas,id_tp,id_smt,id_kategori,jenis,poin,tanggal,kronologi,pelapor_user_id,status,tampil_ke_ortu) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$studentA, $classA, $tp, $smt, $disciplineCategory, 'pelanggaran', 99, date('Y-m-d'), 'RAHASIA_BK_TERSEMBUNYI', $siswaAUser, 'baru', 0]); $created['discipline'][] = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO disiplin_catatan (id_siswa,id_kelas,id_tp,id_smt,id_kategori,jenis,poin,tanggal,kronologi,pelapor_user_id,status,tampil_ke_ortu) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$studentB, $classB, $tp, $smt, $disciplineCategory, 'pelanggaran', 77, date('Y-m-d'), 'RAHASIA_ANAK_LAIN', $siswaBUser, 'baru', 1]); $created['discipline'][] = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO kelas_catatan_wali (id_tp,id_smt,type,level,tgl,id_siswa,id_kelas,text,readed,jml) VALUES (?,?,?,?,?,?,?,?,?,?)')->execute([$tp, $smt, 2, '0', date('Y-m-d H:i:s'), $studentA, $classA, 'Catatan wali terlihat', 0, 1]); $created['note'][] = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO post (dari,dari_group,kepada,text,tanggal) VALUES (?,?,?,?,?)')->execute([$siswaAUser, null, 'semua', $marker . ' Pengumuman', date('Y-m-d H:i:s')]); $created['post'][] = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO parent_blasts (sender_user_id,judul,pesan,target_type,target_id) VALUES (?,?,?,?,?)')->execute([$siswaAUser, $marker . ' Blast', 'Isi blast orang tua', 'siswa', $studentA]); $created['blast'][] = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO keu_pos_item (kode,nama,jenis_periode,sifat_tagihan,nominal_default,jatuh_tempo_hari,boleh_cicil,aktif) VALUES (?,?,?,?,?,?,?,1)')->execute([$marker, $marker . ' SPP', 'bulanan', 'wajib', 100000, 10, 1]); $itemId = (int)$pdo->lastInsertId(); $created['item'][] = $itemId;
$pdo->prepare('INSERT INTO keu_tagihan (kode_tagihan,id_siswa,id_kelas,id_tp,id_smt,item_id,periode_key,periode_label,nominal_awal,potongan,nominal_netto,total_terbayar,jatuh_tempo,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$marker, $studentA, $classA, $tp, $smt, $itemId, $marker, $marker . ' Periode', 100000, 0, 100000, 0, date('Y-m-d', strtotime('+7 days')), 'belum_bayar']); $billA = (int)$pdo->lastInsertId(); $created['bill'][] = $billA;
$pdo->prepare('INSERT INTO keu_metode_bayar (kode,nama,tipe,nomor_tujuan,atas_nama,instruksi,tampil_di_ortu,aktif) VALUES (?,?,?,?,?,?,1,1)')->execute([$marker, $marker . ' Transfer', 'transfer', '123456789', 'Bendahara', 'Transfer lalu unggah bukti']); $methodId = (int)$pdo->lastInsertId(); $created['method'][] = $methodId;
$pdo->prepare('INSERT INTO keu_transaksi (no_kwitansi,tagihan_id,item_id,id_siswa,id_tp,id_smt,metode_id,tanggal_bayar,nominal_bayar,nominal_diterapkan,sumber,bukti_file,status,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute([$marker . '-B', null, $itemId, $studentB, $tp, $smt, $methodId, date('Y-m-d H:i:s'), 50000, 0, 'loket', null, 'sah', $parentBUser]); $created['transaction'][] = (int)$pdo->lastInsertId();

$pdo->prepare('INSERT INTO cbt_jenis (nama_jenis,kode_jenis) VALUES (?,?)')->execute([$marker . ' Jenis', $marker]); $jenisId = (int)$pdo->lastInsertId(); $created['jenis'][] = $jenisId;
$bankA = seedBankB12($classA, $mapelId, true); seedQuestionB12($bankA, $mapelId, 1, 'A'); seedQuestionB12($bankA, $mapelId, 2, '["A","C"]'); seedQuestionB12($bankA, $mapelId, 3, '{"Kiri A":"Kanan 1","Kiri B":"Kanan 2"}'); seedQuestionB12($bankA, $mapelId, 4, 'Jakarta|DKI'); seedQuestionB12($bankA, $mapelId, 5, 'Rubrik esai');
$scheduleA = seedScheduleB12($bankA, $jenisId, true); $bankB = seedBankB12($classB, $mapelId, false); seedQuestionB12($bankB, $mapelId, 1, 'B'); $scheduleB = seedScheduleB12($bankB, $jenisId, false);
$knownToken = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6)); $pdo->prepare('INSERT INTO cbt_token (token,auto,jarak,updated) VALUES (?,?,?,?)')->execute([$knownToken, 0, 1, date('Y-m-d H:i:s')]); $created['token'][] = (int)$pdo->lastInsertId();

foreach ([['admin', 'admin', 'admin123'], ['siswaA', $siswaAIdentity, $siswaAPassword], ['siswaB', $siswaBIdentity, $siswaBPassword], ['ortu', $parentIdentity, $parentPassword], ['ortuB', strtolower($marker . '_ortu_b'), '']] as $login) { if ($login[2] !== '') loginB12($login[0], $login[1], $login[2]); }
$bootSiswa = apiB12('siswaA', 'GET', '/bootstrap')['json']['data']['user']['permissions'] ?? []; $bootOrtu = apiB12('ortu', 'GET', '/bootstrap')['json']['data']['user']['permissions'] ?? [];
checkB12('Student bootstrap exposes only student portal permission', ($bootSiswa['siswa']['view'] ?? false) === true && ($bootSiswa['cbt']['view'] ?? true) === false && ($bootSiswa['orangtua']['view'] ?? true) === false);
checkB12('Parent bootstrap exposes only parent portal permission', ($bootOrtu['orangtua']['view'] ?? false) === true && ($bootOrtu['siswa']['view'] ?? true) === false && ($bootOrtu['cbt']['view'] ?? true) === false);

$dashboard = apiB12('siswaA', 'GET', '/siswa/dashboard?id_siswa=' . $studentB);
checkB12('Student dashboard resolves identity server-side and ignores client id', $dashboard['code'] === 200 && (int)($dashboard['json']['data']['profile']['id_siswa'] ?? 0) === $studentA && strpos($dashboard['body'], $studentBName = $marker . ' SiswaB') === false, $dashboard['body']);
$schedule = apiB12('siswaA', 'GET', '/siswa/schedule'); checkB12('Student schedule is class-scoped', $schedule['code'] === 200 && count($schedule['json']['data']['items'] ?? []) === 1);
$materials = apiB12('siswaA', 'GET', '/siswa/materials'); checkB12('Student material list excludes other classes', $materials['code'] === 200 && count($materials['json']['data']['items'] ?? []) === 2 && strpos($materials['body'], $kjmMateriB) === false);
$detail = apiB12('siswaA', 'GET', '/siswa/materials/detail?id_kjm=' . $kjmMateriA); checkB12('Student reads assigned material with sanitized HTML', $detail['code'] === 200 && strpos($detail['body'], '$x^2$') !== false && stripos($detail['body'], '<script') === false);
$read = apiB12('siswaA', 'POST', '/siswa/materials/read', ['id_kjm' => $kjmMateriA]); $readCount = (int)$pdo->query("SELECT COUNT(*) FROM log_materi WHERE id_siswa=$studentA AND id_materi=" . $pdo->quote($kjmMateriA))->fetchColumn(); checkB12('Reading material writes log_materi', $read['code'] === 200 && $readCount === 1, $read['body'] . ' count=' . $readCount);
$pdf = tempFileB12('b12task', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n", 'application/pdf'); $created['file'][] = $pdf['path'];
$task = apiB12('siswaA', 'POST', '/siswa/tasks/submit', ['id_kjm' => $kjmTaskA, 'text' => 'Jawaban tugas Batch 12'], ['file' => new CURLFile($pdf['path'], 'application/pdf', 'tugas.pdf')]); $taskRow = $pdo->query("SELECT id_log,file,finish_time FROM log_materi WHERE id_siswa=$studentA AND id_materi=" . $pdo->quote($kjmTaskA))->fetch(PDO::FETCH_ASSOC);
checkB12('Student submits task with validated upload', $task['code'] === 201 && $taskRow && !empty($taskRow['finish_time']) && !empty($taskRow['file']), $task['body']);
$taskIdor = apiB12('siswaA', 'GET', '/siswa/materials/detail?id_kjm=' . $kjmMateriB); checkB12('Student IDOR on another class material is rejected', $taskIdor['code'] === 404 || $taskIdor['code'] === 403);
$portfolio = apiB12('siswaA', 'GET', '/siswa/portfolio'); checkB12('Student portfolio, achievement and library history are own-only', $portfolio['code'] === 200 && count($portfolio['json']['data']['proyek'] ?? []) === 1 && count($portfolio['json']['data']['prestasi'] ?? []) === 1 && count($portfolio['json']['data']['pinjaman'] ?? []) === 1 && strpos($portfolio['body'], 'RAHASIA_ANAK_LAIN') === false);

$examList = apiB12('siswaA', 'GET', '/siswa/cbt/schedules'); checkB12('Student exam list includes only assigned class schedule', $examList['code'] === 200 && in_array($scheduleA, array_map('intval', array_column($examList['json']['data']['items'] ?? [], 'id_jadwal')), true) && !in_array($scheduleB, array_map('intval', array_column($examList['json']['data']['items'] ?? [], 'id_jadwal')), true));
checkB12('CBT start rejects invalid token', apiB12('siswaA', 'POST', '/siswa/cbt/start', ['id_jadwal' => $scheduleA, 'token' => 'XXXXXX', 'exam_browser' => true])['code'] === 403);
checkB12('CBT start rejects self-attested ExamBrowser boolean', apiB12('siswaA', 'POST', '/siswa/cbt/start', ['id_jadwal' => $scheduleA, 'token' => $knownToken, 'exam_browser' => true])['code'] === 403);
$proof = examBrowserProofB12($scheduleA, $studentA, $siswaAUser);
$start = apiB12('siswaA', 'POST', '/siswa/cbt/start', ['id_jadwal' => $scheduleA, 'token' => $knownToken, ...$proof]); $package = $start['json']['data']['paket'] ?? [];
checkB12('CBT start pre-fetches five-type package without answer keys', $start['code'] === 200 && count($package['items'] ?? []) === 5 && strpos($start['body'], 'jawaban_benar') === false && strpos($start['body'], 'jawaban_alias') === false && strpos($start['body'], 'nilai_koreksi') === false && strpos($start['body'], 'nilai_otomatis') === false, substr($start['body'], 0, 500));
$packageIdor = apiB12('siswaA', 'GET', '/siswa/cbt/package?id_jadwal=' . $scheduleB); checkB12('Student IDOR on another class exam package is rejected', $packageIdor['code'] === 403);
$itemsByType = []; foreach ($package['items'] ?? [] as $item) $itemsByType[(int)$item['jenis_soal']] = $item;
$answers = [$itemsByType[1]['id_soal_siswa'] => 'A', $itemsByType[2]['id_soal_siswa'] => ['A', 'C'], $itemsByType[3]['id_soal_siswa'] => ['Kiri A' => 'Kanan 1', 'Kiri B' => 'Kanan 2'], $itemsByType[4]['id_soal_siswa'] => 'Jakarta', $itemsByType[5]['id_soal_siswa'] => 'Jawaban esai siswa'];
$lock = apiB12('admin', 'POST', '/cbt/proktor/action', ['id_jadwal' => $scheduleA, 'id_siswa' => $studentA, 'aksi' => 'lock', 'alasan' => 'Uji kunci proktor Batch 12']); $lockedSave = apiB12('siswaA', 'POST', '/siswa/cbt/autosave', ['id_jadwal' => $scheduleA, 'answers' => $answers]); $unlock = apiB12('admin', 'POST', '/cbt/proktor/action', ['id_jadwal' => $scheduleA, 'id_siswa' => $studentA, 'aksi' => 'unlock', 'alasan' => 'Buka kunci uji Batch 12']);
checkB12('Proctor lock blocks student autosave until unlocked', $lock['code'] === 200 && $lockedSave['code'] === 409 && $unlock['code'] === 200, "lock={$lock['code']} save={$lockedSave['code']} unlock={$unlock['code']} body={$lockedSave['body']}");
$autosave = apiB12('siswaA', 'POST', '/siswa/cbt/autosave', ['id_jadwal' => $scheduleA, 'answers' => $answers]); $savedRows = (int)$pdo->query("SELECT COUNT(*) FROM cbt_soal_siswa WHERE id_jadwal=$scheduleA AND id_siswa=$studentA AND jawaban_siswa IS NOT NULL AND jawaban_siswa != ''")->fetchColumn(); checkB12('Batched autosave persists all five answer types', $autosave['code'] === 200 && (int)($autosave['json']['data']['saved'] ?? 0) === 5 && $savedRows === 5, $autosave['body']);
$violation = apiB12('siswaA', 'POST', '/siswa/cbt/violation', ['id_jadwal' => $scheduleA, 'event' => 'visibility_hidden', 'detail' => 'Keluar aplikasi uji']); $violationCount = (int)$pdo->query("SELECT COUNT(*) FROM log_ujian WHERE id_jadwal=$scheduleA AND id_siswa=$studentA AND log_type=6")->fetchColumn(); checkB12('Focus violation is written for live proctor', $violation['code'] === 200 && $violationCount >= 1);
$pdo->prepare('UPDATE cbt_soal_siswa SET jawaban_siswa=? WHERE id_soal_siswa=?')->execute(['SALAH', $itemsByType[1]['id_soal_siswa']]);
$finish = apiB12('siswaA', 'POST', '/siswa/cbt/finish', ['id_jadwal' => $scheduleA, 'answers' => $answers]); $score = $pdo->query("SELECT * FROM cbt_nilai WHERE id_jadwal=$scheduleA AND id_siswa=$studentA")->fetch(PDO::FETCH_ASSOC); $scoreTotal = $score ? (float)$score['pg_nilai'] + (float)$score['kompleks_nilai'] + (float)$score['jodohkan_nilai'] + (float)$score['isian_nilai'] + (float)$score['essai_nilai'] : 0;
checkB12('Transactional finish computes objective score for four objective types', $finish['code'] === 200 && $score && abs($scoreTotal - 40) < 0.001 && abs((float)($finish['json']['data']['nilai']['total'] ?? 0) - 40) < 0.001, $finish['body']);
$pdo->prepare('UPDATE cbt_jadwal SET hasil_tampil=0 WHERE id_jadwal=?')->execute([$scheduleA]); $hiddenResults = apiB12('siswaA', 'GET', '/siswa/cbt/results'); $hiddenRow = null; foreach ($hiddenResults['json']['data']['items'] ?? [] as $row) if ((int)$row['id_jadwal'] === $scheduleA) $hiddenRow = $row; checkB12('Exam results respect hasil_tampil=false', $hiddenRow && $hiddenRow['total_nilai'] === null);

$children = apiB12('ortu', 'GET', '/orangtua/children'); $childIds = array_map('intval', array_column($children['json']['data']['items'] ?? [], 'id_siswa')); checkB12('Parent child switcher is resolved from parent_siswa', $children['code'] === 200 && in_array($studentA, $childIds, true) && in_array($studentC, $childIds, true) && !in_array($studentB, $childIds, true));
$parentDashboardC = apiB12('ortu', 'GET', '/orangtua/dashboard?child=' . $studentC); checkB12('Parent can switch between own children', $parentDashboardC['code'] === 200 && (int)($parentDashboardC['json']['data']['active_child']['id_siswa'] ?? 0) === $studentC);
$parentIdor = apiB12('ortu', 'GET', '/orangtua/dashboard?child=' . $studentB); checkB12('Parent IDOR on non-child is rejected', $parentIdor['code'] === 403);
$parentAttendance = apiB12('ortu', 'GET', '/orangtua/attendance?child=' . $studentA); checkB12('Parent attendance is child-scoped', $parentAttendance['code'] === 200 && (int)($parentAttendance['json']['data']['active_child']['id_siswa'] ?? 0) === $studentA);
$leavePdf = tempFileB12('b12leave', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n", 'application/pdf'); $created['file'][] = $leavePdf['path'];
$leave = apiB12('ortu', 'POST', '/orangtua/attendance/leave', ['child' => $studentA, 'tanggal_mulai' => date('Y-m-d'), 'tanggal_selesai' => date('Y-m-d'), 'jenis_izin' => 'sakit', 'keterangan' => 'Demam Batch 12'], ['lampiran_foto' => new CURLFile($leavePdf['path'], 'application/pdf', 'surat-dokter.pdf')]); $leaveRow = $pdo->query("SELECT * FROM presensi_izin_ortu WHERE id_siswa=$studentA ORDER BY id DESC LIMIT 1")->fetch(PDO::FETCH_ASSOC);
checkB12('Parent submits izin/sakit with isolated attachment', $leave['code'] === 201 && $leaveRow && $leaveRow['diajukan_oleh_user_id'] == $parentUser && $leaveRow['status_persetujuan'] === 'menunggu' && !empty($leaveRow['lampiran_foto']), $leave['body']);
$finance = apiB12('ortu', 'GET', '/orangtua/finance?child=' . $studentA); checkB12('Parent finance lists only own child bills and parent-visible methods', $finance['code'] === 200 && count($finance['json']['data']['ringkasan']['tagihan'] ?? []) === 1 && (int)($finance['json']['data']['ringkasan']['tagihan'][0]['id'] ?? 0) === $billA && strpos($finance['body'], 'RAHASIA_ANAK_LAIN') === false);
$png = tempFileB12('b12pay', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='), 'image/png'); $created['file'][] = $png['path'];
$payment = apiB12('ortu', 'POST', '/orangtua/finance/payment', ['child' => $studentA, 'metode_id' => $methodId, 'catatan' => 'Transfer Batch 12', 'tagihan_ids[0]' => (string)$billA], ['bukti_file' => new CURLFile($png['path'], 'image/png', 'bukti.png')]); $paymentTxId = (int)$pdo->query("SELECT id FROM keu_transaksi WHERE id_siswa=$studentA AND status='menunggu_verifikasi' ORDER BY id DESC LIMIT 1")->fetchColumn(); if ($paymentTxId) $created['transaction'][] = $paymentTxId;
checkB12('Parent transfer proof enters menunggu_verifikasi queue', $payment['code'] === 201 && $paymentTxId > 0 && (string)$pdo->query("SELECT status FROM keu_transaksi WHERE id=$paymentTxId")->fetchColumn() === 'menunggu_verifikasi', $payment['body']);
$verify = apiB12('admin', 'POST', '/keuangan/verifikasi', ['id' => $paymentTxId, 'approve' => true, 'catatan' => 'Sah uji Batch 12']); $receipt = apiB12('ortu', 'GET', '/orangtua/finance/receipt?id=' . $paymentTxId . '&child=' . $studentA); $receiptB = apiB12('ortu', 'GET', '/orangtua/finance/receipt?id=' . (int)$pdo->query("SELECT id FROM keu_transaksi WHERE id_siswa=$studentB AND status='sah' ORDER BY id DESC LIMIT 1")->fetchColumn());
checkB12('Bendahara verification makes digital receipt available', $verify['code'] === 200 && $receipt['code'] === 200 && ($receipt['json']['data']['transaksi']['status'] ?? '') === 'sah', $verify['body']);
checkB12('Parent cannot read another child receipt', $receiptB['code'] === 403);
$discipline = apiB12('ortu', 'GET', '/orangtua/discipline?child=' . $studentA); checkB12('Parent discipline excludes confidential BK and other-child notes', $discipline['code'] === 200 && strpos($discipline['body'], 'RAHASIA_BK_TERSEMBUNYI') === false && strpos($discipline['body'], 'RAHASIA_ANAK_LAIN') === false && strpos($discipline['body'], 'Catatan terlihat') !== false);
$announcements = apiB12('ortu', 'GET', '/orangtua/announcements'); checkB12('Parent can read school announcements', $announcements['code'] === 200 && strpos($announcements['body'], $marker . ' Pengumuman') !== false);
$services = apiB12('ortu', 'GET', '/orangtua/services?child=' . $studentC); $aiThreadId = (int)($services['json']['data']['ai_thread']['id'] ?? 0); if ($aiThreadId) $created['thread'][] = $aiThreadId; $blastId = (int)($created['blast'][0] ?? 0);
checkB12('Parent services load FAQ, blasts and child-specific AI thread', $services['code'] === 200 && $aiThreadId > 0 && (int)($services['json']['data']['ai_thread']['id_siswa'] ?? 0) === $studentC && count($services['json']['data']['faqs'] ?? []) >= 1 && count($services['json']['data']['blasts'] ?? []) >= 1);
$ai = apiB12('ortu', 'POST', '/orangtua/services/ai', ['child' => $studentC, 'message' => 'Bagaimana prosedur izin dan tagihan anak saya?']); checkB12('NOS Care AI responds without leaking other-child or confidential data', $ai['code'] === 200 && !empty($ai['json']['data']['reply']) && strpos($ai['body'], 'RAHASIA_ANAK_LAIN') === false && strpos($ai['body'], 'RAHASIA_BK_TERSEMBUNYI') === false, $ai['body']);
$escalate = apiB12('ortu', 'POST', '/orangtua/services/escalate', ['child' => $studentC, 'thread_id' => $aiThreadId, 'tujuan' => 'wali_kelas', 'kategori' => 'izin', 'subjek' => $marker . ' Escalation', 'catatan' => 'Mohon follow up']); $threads = apiB12('ortu', 'GET', '/orangtua/services/threads?child=' . $studentC); $schoolThreadId = 0; foreach ($threads['json']['data']['items'] ?? [] as $row) if ((int)$row['id_siswa'] === $studentC) { $schoolThreadId = (int)$row['id']; break; } if ($schoolThreadId) $created['thread'][] = $schoolThreadId;
checkB12('Parent escalates NOS Care thread to school', $escalate['code'] === 200 && $schoolThreadId > 0, $escalate['body']);
$threadMessages = apiB12('ortu', 'GET', '/orangtua/services/thread?id=' . $schoolThreadId . '&child=' . $studentC); $reply = apiB12('ortu', 'POST', '/orangtua/services/reply', ['child' => $studentC, 'thread_id' => $schoolThreadId, 'message' => 'Balasan orang tua Batch 12']); checkB12('Parent reads and replies to owned school thread', $threadMessages['code'] === 200 && $reply['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM parent_messages WHERE thread_id=$schoolThreadId AND sender_type='parent'")->fetchColumn() >= 1);
$otherThreadId = 0; $pdo->prepare('INSERT INTO parent_threads (parent_user_id,id_siswa,tujuan,kategori,subjek,status) VALUES (?,?,?,?,?,?)')->execute([$parentUser, $studentA, 'admin', 'umum', $marker . ' Child A Thread', 'menunggu_sekolah']); $childAThreadId = (int)$pdo->lastInsertId(); $created['thread'][] = $childAThreadId; $wrongChildThread = apiB12('ortu', 'GET', '/orangtua/services/thread?id=' . $childAThreadId . '&child=' . $studentC); checkB12('Parent thread access enforces selected-child context', $wrongChildThread['code'] === 404);
$otherThreadId = 0; $pdo->prepare('INSERT INTO parent_threads (parent_user_id,id_siswa,tujuan,kategori,subjek,status) VALUES (?,?,?,?,?,?)')->execute([$parentBUser, $studentB, 'admin', 'umum', $marker . ' Other', 'menunggu_sekolah']); $otherThreadId = (int)$pdo->lastInsertId(); $created['thread'][] = $otherThreadId; $otherThread = apiB12('ortu', 'GET', '/orangtua/services/thread?id=' . $otherThreadId); checkB12('Parent thread IDOR is rejected', $otherThread['code'] === 404);
$blastRead = apiB12('ortu', 'POST', '/orangtua/services/blast-read', ['child' => $studentA, 'blast_id' => $blastId]); checkB12('Parent blast read receipt is persisted', $blastRead['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM parent_blast_reads WHERE blast_id=$blastId AND parent_user_id=$parentUser")->fetchColumn() === 1);

foreach ([['siswaA', '/orangtua/dashboard'], ['siswaA', '/cbt/overview'], ['siswaA', '/users/overview'], ['ortu', '/siswa/dashboard'], ['ortu', '/siswa/cbt/schedules'], ['ortu', '/cbt/overview'], ['ortu', '/users/overview']] as [$role, $path]) checkB12("Role isolation denies $role -> $path", apiB12($role, 'GET', $path)['code'] === 403);
$spaSiswa = requestB12('siswaA', 'GET', '/app/siswa'); $spaOrtu = requestB12('ortu', 'GET', '/app/orangtua'); checkB12('Student and parent SPA shells are served', $spaSiswa['code'] === 200 && strpos($spaSiswa['body'], 'id="root"') !== false && $spaOrtu['code'] === 200 && strpos($spaOrtu['body'], 'id="root"') !== false);
checkB12('PWA manifest and service worker are built', is_file(__DIR__ . '/../app/manifest.webmanifest') && is_file(__DIR__ . '/../app/sw.js') && is_file(__DIR__ . '/../app/nos-icon.svg'));
$portalSource = ''; foreach (array_merge(glob(__DIR__ . '/../frontend/src/features/siswa/*.tsx') ?: [], glob(__DIR__ . '/../frontend/src/features/orangtua/*.tsx') ?: []) as $file) $portalSource .= file_get_contents($file);
checkB12('Modern student/parent portals contain no classic module escape links', !preg_match('~(?:href|to)=[\'\"]/(?:siswa|orangtua|dashboard)(?:/|[\'\"?#])~', $portalSource));

echo $fails === 0 ? "\n== BATCH 12 STUDENT & PARENT E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
