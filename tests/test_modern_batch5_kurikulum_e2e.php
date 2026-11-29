<?php
/**
 * Batch 5 curriculum and teaching-material regression suite.
 * Run: php tests/test_modern_batch5_kurikulum_e2e.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B5-' . strtoupper(bin2hex(random_bytes(4))) . '-' . getmypid();
$fails = 0; $cookies = []; $tokens = [];
$created = ['user' => [], 'guru' => [], 'jabatan' => [], 'mapel' => [], 'bab' => [], 'struktur' => [], 'kokurikuler' => [], 'kalender' => [], 'evaluasi' => [], 'cp' => [], 'perangkat' => [], 'proker' => [], 'supervisi' => [], 'mgmp' => [], 'pleno' => [], 'file' => []];
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$docBefore = $pdo->query("SELECT id FROM kurikulum_dokumen WHERE id_tp=$tp")->fetchColumn();
$originalDoc = null; $docId = 0;

function reqB5(string $role, string $method, string $path, ?array $body = null, ?array $file = null): array
{
    global $domain, $cookies, $tokens;
    $headers = $body !== null || $file !== null ? ['X-CSRF-TOKEN: ' . ($tokens[$role] ?? '')] : [];
    $ch = curl_init('https://' . $domain . $path);
    $options = [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 120];
    if ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($body); $headers[] = 'Content-Type: application/json'; $headers[] = 'Accept: application/json';
    } elseif ($file !== null) {
        $options[CURLOPT_POSTFIELDS] = $file['fields'];
        $options[CURLOPT_POSTFIELDS][$file['field'] ?? 'file'] = new CURLFile($file['path'], $file['mime'] ?? 'application/octet-stream', $file['name']);
        $headers[] = 'Accept: application/json';
    }
    $options[CURLOPT_HTTPHEADER] = $headers; curl_setopt_array($ch, $options);
    $response = curl_exec($ch); $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE); $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE); curl_close($ch);
    $text = substr((string)$response, $headerSize); $json = json_decode($text, true);
    if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $status, 'body' => $text, 'json' => $json, 'type' => $type];
}
function apiB5(string $role, string $method, string $path, ?array $body = null, ?array $file = null): array { return reqB5($role, $method, '/api/v1' . $path, $body, $file); }
function checkB5(string $name, bool $ok, string $detail = ''): void { global $fails; echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n"; if (!$ok) $fails++; }
function loginB5(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_b5_' . $role . '_' . getmypid() . '.txt'; $tokens[$role] = '';
    $auth = reqB5($role, 'GET', '/auth'); preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match); $tokens[$role] = $match[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login');
    curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]);
    curl_exec($ch); curl_close($ch); $boot = apiB5($role, 'GET', '/bootstrap'); checkB5("$role login/bootstrap -> 200", $boot['code'] === 200, "HTTP {$boot['code']}");
}
function seedUserB5(string $suffix, string $group): array
{
    global $pdo, $marker, $created;
    $identity = strtolower($marker . '_' . $suffix); $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Batch5', $suffix]);
    $userId = (int)$pdo->lastInsertId(); $created['user'][] = $userId; $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn();
    $pdo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$userId, $groupId]); return [$identity, $password, $userId];
}
function seedStaffB5(string $suffix, int $position): array
{
    global $pdo, $marker, $created, $tp, $smt;
    [$identity, $password, $userId] = seedUserB5($suffix, 'guru');
    $pdo->prepare('INSERT INTO master_guru (id_user, nip, nama_guru, username, no_hp, status_aktif) VALUES (?, ?, ?, ?, ?, ?)')->execute([$userId, substr($marker . $suffix, 0, 30), $marker . ' ' . $suffix, $identity, '081234567890', '1']);
    $guruId = (int)$pdo->lastInsertId(); $created['guru'][] = $guruId; $assignmentId = bin2hex(random_bytes(16));
    $pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru, id_guru, id_jabatan, id_kelas, mapel_kelas, id_tp, id_smt) VALUES (?, ?, ?, 0, NULL, ?, ?)')->execute([$assignmentId, $guruId, $position, $tp, $smt]);
    $created['jabatan'][] = $assignmentId; return [$identity, $password, $userId, $guruId];
}
function removeB5File(?string $path, string $prefix): void { if (!$path || strncmp($path, $prefix, strlen($prefix)) !== 0 || strpos($path, '..') !== false) return; $full = __DIR__ . '/../' . $path; if (is_file($full)) @unlink($full); }
function validDocx(array $response, string $label): void
{
    global $created;
    $tmp = tempnam(sys_get_temp_dir(), 'b5docx'); file_put_contents($tmp, $response['body']); $created['file'][] = $tmp; $zip = new ZipArchive(); $ok = $zip->open($tmp) === true;
    if ($ok) { $ok = $zip->locateName('[Content_Types].xml') !== false && $zip->locateName('word/document.xml') !== false; $zip->close(); }
    checkB5($label, $response['code'] === 200 && $ok && strpos($response['type'], 'wordprocessingml.document') !== false, "HTTP {$response['code']} type={$response['type']}");
}

$cleanup = static function () use (&$created, &$cookies, &$originalDoc, &$docId, &$docBefore, $pdo, $tp, $smt, $marker): void {
    foreach ($created['perangkat'] as $id) {
        $row = $pdo->query("SELECT file_path FROM kurikulum_perangkat_ajar WHERE id=$id")->fetch(PDO::FETCH_ASSOC);
        if ($row) removeB5File($row['file_path'], 'uploads/kurikulum/perangkat/');
        $pdo->prepare('DELETE FROM kurikulum_perangkat_ajar WHERE id=?')->execute([$id]);
    }
    foreach (['bab' => 'kurikulum_bab_narasi', 'struktur' => 'kurikulum_struktur_jp', 'kokurikuler' => 'kurikulum_kokurikuler', 'kalender' => 'kurikulum_kalender', 'evaluasi' => 'kurikulum_evaluasi_rapat', 'cp' => 'kurikulum_cp_bank', 'proker' => 'kurikulum_proker', 'supervisi' => 'kurikulum_supervisi', 'mgmp' => 'kurikulum_mgmp_log', 'pleno' => 'kurikulum_pleno'] as $key => $table) {
        foreach ($created[$key] as $id) $pdo->prepare("DELETE FROM $table WHERE id=?")->execute([$id]);
    }
    $pdo->exec('DELETE FROM kurikulum_bab_narasi WHERE judul_subbab LIKE ' . $pdo->quote('%' . $marker . '%'));
    $pdo->exec('DELETE FROM kurikulum_struktur_jp WHERE nama_mapel LIKE ' . $pdo->quote('%' . $marker . '%'));
    $pdo->exec('DELETE FROM kurikulum_kokurikuler WHERE nama_program LIKE ' . $pdo->quote('%' . $marker . '%'));
    $pdo->exec('DELETE FROM kurikulum_kalender WHERE uraian LIKE ' . $pdo->quote('%' . $marker . '%'));
    $pdo->exec('DELETE FROM kurikulum_evaluasi_rapat WHERE uraian_evaluasi LIKE ' . $pdo->quote('%' . $marker . '%'));
    $pdo->exec('DELETE FROM kurikulum_cp_bank WHERE elemen LIKE ' . $pdo->quote('%' . $marker . '%'));
    if ($docBefore && $originalDoc) {
        $fields = array_keys($originalDoc); $set = implode(',', array_map(static function ($field) { return "$field=?"; }, array_slice($fields, 1))); $values = array_values(array_slice($originalDoc, 1)); $values[] = $originalDoc['id'];
        $pdo->prepare("UPDATE kurikulum_dokumen SET $set WHERE id=?")->execute($values);
    } elseif ($docId && !$docBefore) { $pdo->prepare('DELETE FROM kurikulum_dokumen WHERE id=?')->execute([$docId]); }
    foreach ($created['mapel'] as $id) { $pdo->prepare('DELETE FROM kurikulum_struktur_jp WHERE id_mapel=?')->execute([$id]); $pdo->prepare('DELETE FROM jadwal_mapel_bobot WHERE id_mapel=? AND id_tp=? AND id_smt=?')->execute([$id, $tp, $smt]); $pdo->prepare('DELETE FROM master_mapel WHERE id_mapel=?')->execute([$id]); }
    foreach ($created['jabatan'] as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru=?')->execute([$id]);
    foreach ($created['user'] as $id) { $pdo->prepare('DELETE FROM users_groups WHERE user_id=?')->execute([$id]); $pdo->prepare('DELETE FROM log WHERE id_user=?')->execute([$id]); $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]); }
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([$id]);
    foreach ($created['file'] as $file) if (is_file($file)) @unlink($file);
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 5 Kurikulum & Perangkat Ajar Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b5_anon_' . getmypid() . '.txt'; $tokens['anon'] = '';
checkB5('Anonymous curriculum API -> 401', apiB5('anon', 'GET', '/kurikulum/overview')['code'] === 401);
loginB5('admin', 'admin', 'admin123');
$overview = apiB5('admin', 'GET', '/kurikulum/overview'); $docId = (int)($overview['json']['data']['dokumen']['id'] ?? 0); $originalDoc = $pdo->query("SELECT * FROM kurikulum_dokumen WHERE id=$docId")->fetch(PDO::FETCH_ASSOC);
checkB5('Modular overview preserves Fase 4 schema', $overview['code'] === 200 && $docId > 0 && isset($overview['json']['data']['dokumen'], $overview['json']['data']['babs'], $overview['json']['data']['perangkat_list']), "HTTP {$overview['code']}");

$pdo->prepare('INSERT INTO master_mapel (nama_mapel,kode,kelompok,urutan,status,deletable) VALUES (?,?,?,?,?,?)')->execute([$marker . ' Mapel', substr($marker, 0, 15), 'A', 99, 1, 1]);
$mapelId = (int)$pdo->lastInsertId(); $created['mapel'][] = $mapelId;
$guru = seedStaffB5('guru_a', 5); $other = seedStaffB5('guru_b', 5); $principal = seedStaffB5('kepsek', 1); $waka = seedStaffB5('waka', 2);
$siswa = seedUserB5('siswa', 'siswa'); $parent = seedUserB5('orangtua', 'orangtua');

// KSP document, discovery and narrative CRUD with XSS sanitization.
$r = apiB5('admin', 'POST', '/kurikulum/dokumen/discovery', ['konteks_wilayah' => 'perkotaan', 'program_unggulan' => $marker]);
checkB5('Admin saves guided discovery', $r['code'] === 200);
$babFields = ['bab_utama' => 1, 'kode_subbab' => 'B5.' . substr($marker, -6), 'judul_subbab' => $marker . ' Bab Uji', 'urutan' => 99, 'konten_html' => '<p>Narasi aman</p><script>alert(1)</script><img src="x" onerror="alert(2)">', 'sumber_penulisan' => 'manual'];
$r = apiB5('admin', 'POST', '/kurikulum/bab/save', $babFields); $babId = (int)($r['json']['data']['id'] ?? 0); if ($babId) $created['bab'][] = $babId;
checkB5('Admin creates KSP narrative -> 201', $r['code'] === 201 && $babId > 0, "HTTP {$r['code']}");
$babHtml = (string)$pdo->query("SELECT konten_html FROM kurikulum_bab_narasi WHERE id=$babId")->fetchColumn();
checkB5('KSP narrative is sanitized', strpos($babHtml, '<script') === false && strpos($babHtml, 'onerror') === false && strpos($babHtml, '<p>') !== false);
$r = apiB5('admin', 'POST', '/kurikulum/bab/save', array_merge($babFields, ['id' => $babId, 'judul_subbab' => $marker . ' Bab Edit', 'konten_html' => '<p>Narasi diperbarui</p>']));
checkB5('Admin updates KSP narrative', $r['code'] === 200 && strpos((string)$pdo->query("SELECT judul_subbab FROM kurikulum_bab_narasi WHERE id=$babId")->fetchColumn(), 'Edit') !== false);

// Structure, co-curriculum, calendar and evaluation endpoints.
$r = apiB5('admin', 'POST', '/kurikulum/struktur/add', ['nama_mapel' => $marker . ' Struktur', 'id_mapel' => $mapelId, 'kelompok' => 'wajib', 'jp_intra_minggu' => 2, 'pekan_efektif' => 36, 'alokasi_blok' => '2']);
$strukturId = (int)($pdo->query("SELECT id FROM kurikulum_struktur_jp WHERE nama_mapel LIKE " . $pdo->quote('%' . $marker . ' Struktur%'))->fetchColumn()); if ($strukturId) $created['struktur'][] = $strukturId;
checkB5('Admin adds curriculum structure row', $r['code'] === 201 && $strukturId > 0, "HTTP {$r['code']}");
$r = apiB5('admin', 'POST', '/kurikulum/struktur/save', ['rows' => [['id' => $strukturId, 'kelompok' => 'pilihan', 'jp_intra_minggu' => 3, 'jp_kokurikuler_tahun' => 4, 'pekan_efektif' => 36, 'alokasi_blok' => '2+1']]]);
checkB5('Admin updates JP allocation', $r['code'] === 200 && (int)$pdo->query("SELECT jp_intra_minggu FROM kurikulum_struktur_jp WHERE id=$strukturId")->fetchColumn() === 3);
$r = apiB5('admin', 'POST', '/kurikulum/kokurikuler/save', ['nama_program' => $marker . ' Kokurikuler', 'tema' => 'Uji', 'dimensi_dpl' => ['Komunikasi'], 'panca_cinta' => ['Cinta Ilmu'], 'mapel_terkait' => 'Umum', 'alokasi_jp' => 12, 'semester' => '1 & 2']);
$kokId = (int)($r['json']['data']['id'] ?? 0); if ($kokId) $created['kokurikuler'][] = $kokId;
checkB5('Admin creates co-curriculum program -> 201', $r['code'] === 201 && $kokId > 0, "HTTP {$r['code']}");
$today = date('Y-m-d');
$r = apiB5('admin', 'POST', '/kurikulum/kalender/save', ['semester' => '1', 'tanggal_mulai' => $today, 'kategori' => 'asesmen', 'uraian' => $marker . ' Agenda']);
$kalId = (int)($r['json']['data']['id'] ?? 0); if ($kalId) $created['kalender'][] = $kalId;
checkB5('Admin creates education calendar agenda -> 201', $r['code'] === 201 && $kalId > 0, "HTTP {$r['code']}");
$r = apiB5('admin', 'POST', '/kurikulum/evaluasi/save', ['tanggal_rapat' => $today, 'pimpinan_rapat' => 'Kepala', 'komponen_terdampak' => 'Umum', 'jenis_tindakan' => 'disempurnakan', 'uraian_evaluasi' => $marker . ' Evaluasi', 'tindak_lanjut' => 'Tindak lanjut']);
$evalId = (int)($r['json']['data']['id'] ?? 0); if ($evalId) $created['evaluasi'][] = $evalId;
checkB5('Admin creates curriculum evaluation -> 201', $r['code'] === 201 && $evalId > 0, "HTTP {$r['code']}");

// CP bank CRUD and filters.
$cpFields = ['sumber_regulasi' => 'BSKAP_046_2025', 'id_mapel' => $mapelId, 'fase' => 'E', 'kode_cp' => substr($marker, 0, 20), 'elemen' => $marker . ' Elemen', 'narasi_cp' => 'Narasi CP uji Batch 5', 'insersi_kbc' => 'Cinta Ilmu'];
$r = apiB5('admin', 'POST', '/kurikulum/cp-bank/save', $cpFields); $cpId = (int)($r['json']['data']['id'] ?? 0); if ($cpId) $created['cp'][] = $cpId;
checkB5('Admin creates CP bank entry -> 201', $r['code'] === 201 && $cpId > 0, "HTTP {$r['code']}");
$r = apiB5('admin', 'POST', '/kurikulum/cp-bank/save', array_merge($cpFields, ['id' => $cpId, 'elemen' => $marker . ' Elemen Edit']));
checkB5('Admin updates CP bank entry', $r['code'] === 200);
$r = apiB5('admin', 'GET', '/kurikulum/cp-bank?search=' . urlencode($marker));
checkB5('CP bank search filter works', $r['code'] === 200 && count($r['json']['data']['items'] ?? []) === 1, "HTTP {$r['code']}");

// Teaching material CRUD, upload, verification and ownership.
$tempValid = tempnam(sys_get_temp_dir(), 'b5valid'); $tempInvalid = tempnam(sys_get_temp_dir(), 'b5invalid');
file_put_contents($tempValid, '%PDF-1.4 Batch5 valid'); file_put_contents($tempInvalid, 'invalid'); $created['file'][] = $tempValid; $created['file'][] = $tempInvalid;
$uploadDir = __DIR__ . '/../uploads/kurikulum/perangkat'; if (!is_dir($uploadDir)) @mkdir($uploadDir, 0775, true); @chgrp($uploadDir, 'www-data'); @chmod($uploadDir, 0775);
loginB5('guru_a', $guru[0], $guru[1]);
$r = apiB5('guru_a', 'GET', '/kurikulum/cp-bank?search=' . urlencode($marker));
checkB5('Teacher can read filtered CP bank', $r['code'] === 200 && count($r['json']['data']['items'] ?? []) === 1, "HTTP {$r['code']}");
$paFields = ['judul' => $marker . ' Modul Ajar', 'ringkasan' => '<p>Ringkasan aman</p><script>alert(1)</script>', 'id_mapel' => $mapelId, 'fase' => 'E', 'tingkat' => 'X', 'jenis' => 'modul_ajar', 'status_verifikasi' => 'diajukan', 'pendekatan_dl' => '1', 'insersi_kbc' => '0'];
$r = apiB5('guru_a', 'POST', '/kurikulum/perangkat/save', null, ['fields' => $paFields, 'field' => 'berkas', 'path' => $tempValid, 'name' => 'modul.pdf', 'mime' => 'application/pdf']);
$paId = (int)($r['json']['data']['id'] ?? 0); if ($paId) $created['perangkat'][] = $paId;
checkB5('Teacher creates owned teaching material with upload -> 201', $r['code'] === 201 && $paId > 0, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
$pa = $paId ? $pdo->query("SELECT * FROM kurikulum_perangkat_ajar WHERE id=$paId")->fetch(PDO::FETCH_ASSOC) : false;
checkB5('Teaching material content is sanitized and file isolated', $pa && strpos($pa['ringkasan'], '<script') === false && strncmp($pa['file_path'], 'uploads/kurikulum/perangkat/', strlen('uploads/kurikulum/perangkat/')) === 0 && (int)$pa['id_guru'] === (int)$guru[3]);
$countBefore = (int)$pdo->query("SELECT COUNT(*) FROM kurikulum_perangkat_ajar WHERE id_guru={$guru[3]} AND judul LIKE " . $pdo->quote('%' . $marker . '%'))->fetchColumn();
$invalidPa = $paFields; $invalidPa['judul'] = $marker . ' Invalid';
$r = apiB5('guru_a', 'POST', '/kurikulum/perangkat/save', null, ['fields' => $invalidPa, 'field' => 'berkas', 'path' => $tempInvalid, 'name' => 'modul.exe', 'mime' => 'application/octet-stream']);
$countAfter = (int)$pdo->query("SELECT COUNT(*) FROM kurikulum_perangkat_ajar WHERE id_guru={$guru[3]} AND judul LIKE " . $pdo->quote('%' . $marker . '%'))->fetchColumn();
checkB5('Invalid teaching-material attachment -> 422 without insert', $r['code'] === 422 && $countBefore === $countAfter, "HTTP {$r['code']}");
$r = apiB5('guru_a', 'POST', '/kurikulum/perangkat/save', array_merge($paFields, ['id' => $paId, 'judul' => $marker . ' Modul Ajar Edit', 'status_verifikasi' => 'draft']));
checkB5('Teacher updates owned teaching material', $r['code'] === 200 && strpos((string)$pdo->query("SELECT judul FROM kurikulum_perangkat_ajar WHERE id=$paId")->fetchColumn(), 'Edit') !== false);
checkB5('Ordinary teacher cannot self-verify -> 403', apiB5('guru_a', 'POST', '/kurikulum/perangkat/verify', ['id' => $paId, 'status_verifikasi' => 'disahkan'])['code'] === 403);
checkB5('Ordinary teacher cannot manage school document -> 403', apiB5('guru_a', 'POST', '/kurikulum/bab/save', $babFields)['code'] === 403);
loginB5('guru_b', $other[0], $other[1]);
checkB5('Teacher B cannot edit Teacher A material -> 403', apiB5('guru_b', 'POST', '/kurikulum/perangkat/save', array_merge($paFields, ['id' => $paId, 'judul' => 'Forbidden']))['code'] === 403);
checkB5('Teacher B cannot delete Teacher A material -> 403', apiB5('guru_b', 'POST', '/kurikulum/perangkat/delete', ['id' => $paId])['code'] === 403);
checkB5('Teacher B cannot export Teacher A DOCX -> 403', apiB5('guru_b', 'GET', '/kurikulum/perangkat/export-docx?id=' . $paId)['code'] === 403);
loginB5('guru_a', $guru[0], $guru[1]);
$r = apiB5('guru_a', 'POST', '/kurikulum/perangkat/submit', ['id' => $paId]); checkB5('Teacher submits own material for verification', $r['code'] === 200 && (string)$pdo->query("SELECT status_verifikasi FROM kurikulum_perangkat_ajar WHERE id=$paId")->fetchColumn() === 'diajukan');
validDocx(apiB5('guru_a', 'GET', '/kurikulum/perangkat/export-docx?id=' . $paId), 'Teacher exports owned perangkat ajar as valid DOCX ZIP');
validDocx(apiB5('guru_a', 'GET', '/kurikulum/export-docx'), 'Teacher exports school KURMA/KSP as valid DOCX ZIP');
loginB5('kepsek', $principal[0], $principal[1]);
$r = apiB5('kepsek', 'POST', '/kurikulum/perangkat/verify', ['id' => $paId, 'status_verifikasi' => 'disahkan', 'catatan_wakamad' => 'Disahkan kepala sekolah']);
checkB5('Principal approves teaching material', $r['code'] === 200 && (string)$pdo->query("SELECT status_verifikasi FROM kurikulum_perangkat_ajar WHERE id=$paId")->fetchColumn() === 'disahkan', "HTTP {$r['code']}");
loginB5('waka', $waka[0], $waka[1]);
$r = apiB5('waka', 'POST', '/kurikulum/perangkat/verify', ['id' => $paId, 'status_verifikasi' => 'revisi', 'catatan_wakamad' => 'Perlu revisi waka']);
checkB5('Waka requests revision with note', $r['code'] === 200 && (string)$pdo->query("SELECT status_verifikasi FROM kurikulum_perangkat_ajar WHERE id=$paId")->fetchColumn() === 'revisi', "HTTP {$r['code']}");

// Governance: proker, supervision, MGMP and pleno.
loginB5('admin', 'admin', 'admin123');
$r = apiB5('admin', 'POST', '/kurikulum/proker/save', ['nama_program' => $marker . ' Proker', 'siklus' => 'semester', 'bidang' => 'Kurikulum', 'tujuan' => 'Tujuan', 'status' => 'berjalan', 'realisasi_persen' => 25]); $prokerId = (int)($r['json']['data']['id'] ?? 0); if ($prokerId) $created['proker'][] = $prokerId;
checkB5('Admin creates curriculum proker -> 201', $r['code'] === 201 && $prokerId > 0, "HTTP {$r['code']}");
$r = apiB5('admin', 'POST', '/kurikulum/proker/save', ['id' => $prokerId, 'nama_program' => $marker . ' Proker Edit', 'siklus' => 'semester', 'status' => 'selesai', 'realisasi_persen' => 100]); checkB5('Admin updates curriculum proker', $r['code'] === 200);
$r = apiB5('admin', 'POST', '/kurikulum/supervisi/save', ['id_guru' => $guru[3], 'id_mapel' => $mapelId, 'tanggal' => $today, 'tahap' => 'observasi_kelas', 'skor_perencanaan' => 80, 'skor_deep_learning' => 85, 'skor_kbc' => 90, 'skor_asesmen' => 88, 'status' => 'selesai']); $supId = (int)($r['json']['data']['id'] ?? 0); if ($supId) $created['supervisi'][] = $supId;
checkB5('Admin creates supervision record -> 201', $r['code'] === 201 && $supId > 0, "HTTP {$r['code']}");
$r = apiB5('admin', 'POST', '/kurikulum/pleno/save', ['jenis' => 'tka', 'nomor_ba' => substr($marker, 0, 20), 'tanggal' => $today, 'judul' => $marker . ' Pleno', 'jumlah_hadir' => 10, 'total_peserta_siswa' => 100, 'status' => 'draft']); $plenoId = (int)($r['json']['data']['id'] ?? 0); if ($plenoId) $created['pleno'][] = $plenoId;
checkB5('Admin creates pleno minutes -> 201', $r['code'] === 201 && $plenoId > 0, "HTTP {$r['code']}");
checkB5('Admin reads workload/SK summary', apiB5('admin', 'GET', '/kurikulum/beban-kerja')['code'] === 200);
checkB5('Admin reads curriculum report', apiB5('admin', 'GET', '/kurikulum/laporan')['code'] === 200);

// MGMP ownership and DOCX export.
loginB5('guru_a', $guru[0], $guru[1]);
$r = apiB5('guru_a', 'POST', '/kurikulum/mgmp/save', ['tanggal' => $today, 'jenis' => 'mgmp_internal', 'topik' => $marker . ' MGMP', 'pemateri' => $guru[0], 'jumlah_peserta' => 12, 'notulen' => '<p>Notulen aman</p>', 'rencana_tindak_lanjut' => 'Tindak lanjut']); $mgmpId = (int)($r['json']['data']['id'] ?? 0); if ($mgmpId) $created['mgmp'][] = $mgmpId;
checkB5('Teacher creates owned MGMP log -> 201', $r['code'] === 201 && $mgmpId > 0 && (int)$pdo->query("SELECT id_guru FROM kurikulum_mgmp_log WHERE id=$mgmpId")->fetchColumn() === (int)$guru[3], "HTTP {$r['code']}");
loginB5('guru_b', $other[0], $other[1]);
checkB5('Teacher B cannot edit Teacher A MGMP -> 403', apiB5('guru_b', 'POST', '/kurikulum/mgmp/save', ['id' => $mgmpId, 'topik' => 'Forbidden'])['code'] === 403);
checkB5('Teacher B cannot export Teacher A MGMP -> 403', apiB5('guru_b', 'GET', '/kurikulum/mgmp/export-docx?id=' . $mgmpId)['code'] === 403);
loginB5('guru_a', $guru[0], $guru[1]); validDocx(apiB5('guru_a', 'GET', '/kurikulum/mgmp/export-docx?id=' . $mgmpId), 'Teacher exports owned MGMP as valid DOCX ZIP');

// Student and parent denial.
loginB5('siswa', $siswa[0], $siswa[1]); checkB5('Student curriculum management API -> 403', apiB5('siswa', 'GET', '/kurikulum/overview')['code'] === 403); checkB5('Student teaching-material write API -> 403', apiB5('siswa', 'POST', '/kurikulum/perangkat/save', $paFields)['code'] === 403);
loginB5('orangtua', $parent[0], $parent[1]); checkB5('Parent curriculum management API -> 403', apiB5('orangtua', 'GET', '/kurikulum/dokumen')['code'] === 403);
loginB5('guru_a', $guru[0], $guru[1]); checkB5('Ordinary teacher cannot access governance report -> 403', apiB5('guru_a', 'GET', '/kurikulum/laporan')['code'] === 403); checkB5('Ordinary teacher cannot access workload -> 403', apiB5('guru_a', 'GET', '/kurikulum/beban-kerja')['code'] === 403);

// API cleanup checks.
checkB5('Teacher deletes owned teaching material', apiB5('guru_a', 'POST', '/kurikulum/perangkat/delete', ['id' => $paId])['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM kurikulum_perangkat_ajar WHERE id=$paId")->fetchColumn() === 0);
checkB5('Teacher deletes owned MGMP log', apiB5('guru_a', 'POST', '/kurikulum/mgmp/delete', ['id' => $mgmpId])['code'] === 200);
loginB5('admin', 'admin', 'admin123');
checkB5('Admin deletes KSP narrative', apiB5('admin', 'POST', '/kurikulum/bab/delete', ['id' => $babId])['code'] === 200);
checkB5('Admin deletes curriculum structure', apiB5('admin', 'POST', '/kurikulum/struktur/delete', ['id' => $strukturId])['code'] === 200);
checkB5('Admin deletes co-curriculum', apiB5('admin', 'POST', '/kurikulum/kokurikuler/delete', ['id' => $kokId])['code'] === 200);
checkB5('Admin deletes calendar agenda', apiB5('admin', 'POST', '/kurikulum/kalender/delete', ['id' => $kalId])['code'] === 200);
checkB5('Admin deletes curriculum evaluation', apiB5('admin', 'POST', '/kurikulum/evaluasi/delete', ['id' => $evalId])['code'] === 200);
checkB5('Admin deletes CP bank entry', apiB5('admin', 'POST', '/kurikulum/cp-bank/delete', ['id' => $cpId])['code'] === 200);
checkB5('Admin deletes proker', apiB5('admin', 'POST', '/kurikulum/proker/delete', ['id' => $prokerId])['code'] === 200);
checkB5('Admin deletes supervision', apiB5('admin', 'POST', '/kurikulum/supervisi/delete', ['id' => $supId])['code'] === 200);
checkB5('Admin deletes pleno', apiB5('admin', 'POST', '/kurikulum/pleno/delete', ['id' => $plenoId])['code'] === 200);

echo "\nBatch 5 failures: $fails\n";
exit($fails > 0 ? 1 : 0);
