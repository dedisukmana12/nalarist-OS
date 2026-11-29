<?php
/**
 * Batch 6 complete finance regression suite.
 * Run: php tests/test_modern_batch6_keuangan_e2e.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B6-' . strtoupper(bin2hex(random_bytes(4))) . '-' . getmypid();
$month = '2099-01';
$fails = 0;
$cookies = [];
$tokens = [];
$created = ['user' => [], 'guru' => [], 'jabatan' => [], 'student' => [], 'class' => [], 'item' => [], 'method' => [], 'discount' => [], 'rkas' => [], 'bku' => [], 'file' => []];
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$originalConfig = [];
foreach ($pdo->query('SELECT cfg_key,cfg_val FROM keu_config')->fetchAll(PDO::FETCH_ASSOC) as $row) $originalConfig[$row['cfg_key']] = $row['cfg_val'];

function requestB6(string $role, string $method, string $path, ?array $body = null, ?array $file = null): array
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
function apiB6(string $role, string $method, string $path, ?array $body = null, ?array $file = null): array
{
    return requestB6($role, $method, '/api/v1' . $path, $body, $file);
}
function checkB6(string $name, bool $ok, string $detail = ''): void
{
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n";
    if (!$ok) $fails++;
}
function loginB6(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_b6_' . $role . '_' . getmypid() . '.txt';
    $tokens[$role] = '';
    $auth = requestB6($role, 'GET', '/auth');
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match);
    $tokens[$role] = $match[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login');
    curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]);
    curl_exec($ch); curl_close($ch);
    $boot = apiB6($role, 'GET', '/bootstrap');
    checkB6("$role login/bootstrap -> 200", $boot['code'] === 200, "HTTP {$boot['code']}");
}
function seedUserB6(string $suffix, string $group, string $phone = '081234567899'): array
{
    global $pdo, $marker, $created;
    $identity = strtolower($marker . '_' . $suffix);
    $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name, phone) VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?)')
        ->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Batch6', $suffix, $phone]);
    $userId = (int)$pdo->lastInsertId(); $created['user'][] = $userId;
    $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn();
    $pdo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$userId, $groupId]);
    return [$identity, $password, $userId];
}
function seedStaffB6(string $suffix, array $positions): array
{
    global $pdo, $marker, $created, $tp, $smt;
    [$identity, $password, $userId] = seedUserB6($suffix, 'guru');
    $pdo->prepare('INSERT INTO master_guru (id_user, nip, nama_guru, username, no_hp, status_aktif) VALUES (?, ?, ?, ?, ?, ?)')
        ->execute([$userId, substr($marker . $suffix, 0, 30), $marker . ' ' . $suffix, $identity, '081234567890', '1']);
    $guruId = (int)$pdo->lastInsertId(); $created['guru'][] = $guruId;
    foreach ($positions as [$position, $classId]) {
        $assignmentId = bin2hex(random_bytes(16));
        $pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru, id_guru, id_jabatan, id_kelas, id_tp, id_smt) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$assignmentId, $guruId, $position, $classId, $tp, $smt]);
        $created['jabatan'][] = $assignmentId;
    }
    return [$identity, $password, $userId, $guruId];
}
function seedClassB6(string $suffix, ?int $guruId): int
{
    global $pdo, $marker, $created, $tp, $smt;
    $level = (int)$pdo->query('SELECT id_level FROM level_kelas ORDER BY id_level LIMIT 1')->fetchColumn();
    $pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES (?,?,?,?,?,?,?)')
        ->execute([$tp, $smt, $marker . ' ' . $suffix, substr($marker . $suffix, 0, 20), $level, $guruId, '1']);
    $id = (int)$pdo->lastInsertId(); $created['class'][] = $id; return $id;
}
function seedStudentB6(string $suffix, int $classId): int
{
    global $pdo, $marker, $created, $tp, $smt;
    $nisn = random_int(1000000000, 2147483647); $nis = substr($marker . $suffix, 0, 20); $uid = strtolower($marker . '_' . $suffix);
    $pdo->prepare('INSERT INTO master_siswa (nisn, nis, nama, username, password, kelas_awal, nik, warga_negara, uid, nohp_ayah) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$nisn, $nis, $marker . ' ' . $suffix, $uid, 'x', 1, substr($marker . $suffix, 0, 30), 'Indonesia', $uid, '081234567891']);
    $id = (int)$pdo->lastInsertId(); $created['student'][] = $id;
    $max = (int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa),0) FROM kelas_siswa')->fetchColumn();
    $pdo->prepare('INSERT INTO kelas_siswa (id_kelas_siswa,id_tp,id_smt,id_siswa,id_kelas) VALUES (?,?,?,?,?)')->execute([$max + 1, $tp, $smt, $id, $classId]);
    return $id;
}
function tableB6(string $table): bool
{
    global $pdo;
    return (bool)$pdo->query('SHOW TABLES LIKE ' . $pdo->quote($table))->fetchColumn();
}
function removeB6File(?string $path): void
{
    if (!$path || strpos($path, '..') !== false || (strpos($path, 'uploads/keuangan/') !== 0 && strpos($path, 'application/cache/keuangan_private/') !== 0)) return;
    $full = __DIR__ . '/../' . $path;
    if (is_file($full)) @unlink($full);
}

$cleanup = static function () use (&$created, &$cookies, &$originalConfig, $pdo, $tp, $smt, $marker, $month): void {
    foreach (['bku' => 'keu_bku_transaksi', 'rkas' => 'keu_rkas_anggaran', 'method' => 'keu_metode_bayar', 'discount' => 'keu_keringanan', 'item' => 'keu_pos_item'] as $key => $table) {
        if (!tableB6($table)) continue;
        foreach ($created[$key] as $id) {
            if ($key === 'method') {
                $row = $pdo->query("SELECT qris_image FROM $table WHERE id=$id")->fetch(PDO::FETCH_ASSOC);
                if ($row) removeB6File($row['qris_image']);
            }
            $pdo->prepare("DELETE FROM $table WHERE id=?")->execute([$id]);
        }
    }
    if (tableB6('keu_payroll_slip')) {
        if (tableB6('keu_payroll_audit')) $pdo->exec('DELETE FROM keu_payroll_audit WHERE slip_id IN (SELECT id FROM keu_payroll_slip WHERE bulan=' . $pdo->quote($month) . ')');
        $pdo->exec('DELETE FROM keu_payroll_slip WHERE bulan=' . $pdo->quote($month));
    }
    if (tableB6('keu_bku_audit') && $created['bku']) $pdo->exec('DELETE FROM keu_bku_audit WHERE bku_id IN (' . implode(',', array_map('intval', $created['bku'])) . ')');
    if (tableB6('keu_kas_kelas_mutasi')) {
        foreach ($created['class'] as $id) {
            $kasIds = $pdo->query("SELECT id FROM keu_kas_kelas_mutasi WHERE id_kelas=$id")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($kasIds as $kasId) {
                $row = $pdo->query("SELECT bukti_file FROM keu_kas_kelas_mutasi WHERE id=$kasId")->fetch(PDO::FETCH_ASSOC);
                if ($row) removeB6File($row['bukti_file']);
                if (tableB6('keu_kas_kelas_audit')) $pdo->exec("DELETE FROM keu_kas_kelas_audit WHERE mutasi_id=$kasId");
            }
            $pdo->exec("DELETE FROM keu_kas_kelas_mutasi WHERE id_kelas=$id");
        }
    }
    foreach ($created['student'] as $id) {
        foreach (['keu_transaksi', 'keu_tagihan', 'keu_mutasi_saldo', 'keu_saldo_deposit', 'parent_siswa', 'kelas_siswa'] as $table) if (tableB6($table)) $pdo->prepare("DELETE FROM $table WHERE id_siswa=?")->execute([$id]);
        $pdo->exec('DELETE FROM parent_blasts WHERE target_type=' . $pdo->quote('siswa') . ' AND target_id=' . (int)$id);
        if (tableB6('wa_outbox')) $pdo->exec("DELETE FROM wa_outbox WHERE id_siswa=$id AND jenis LIKE 'keuangan_%'");
    }
    foreach ($created['user'] as $id) {
        if (tableB6('parent_threads')) {
            $threads = $pdo->query("SELECT id FROM parent_threads WHERE parent_user_id=$id")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($threads as $threadId) $pdo->exec("DELETE FROM parent_messages WHERE thread_id=$threadId");
            $pdo->exec("DELETE FROM parent_threads WHERE parent_user_id=$id");
        }
        $pdo->exec("DELETE FROM users_groups WHERE user_id=$id"); $pdo->exec("DELETE FROM log WHERE id_user=$id"); $pdo->exec("DELETE FROM users WHERE id=$id");
    }
    foreach ($created['jabatan'] as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru=?')->execute([$id]);
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([$id]);
    foreach ($created['class'] as $id) $pdo->prepare('DELETE FROM master_kelas WHERE id_kelas=?')->execute([$id]);
    foreach ($created['student'] as $id) $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa=?')->execute([$id]);
    foreach ($originalConfig as $key => $value) $pdo->prepare('UPDATE keu_config SET cfg_val=? WHERE cfg_key=?')->execute([$value, $key]);
    foreach ($created['file'] as $file) if (is_file($file)) @unlink($file);
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 6 Keuangan Lengkap Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b6_anon_' . getmypid() . '.txt'; $tokens['anon'] = '';
checkB6('Anonymous finance API -> 401', apiB6('anon', 'GET', '/keuangan/overview')['code'] === 401);
$legacyLinksClean = strpos(file_get_contents(__DIR__ . '/../frontend/src/features/keuangan/KeuanganPage.tsx'), '/keuangan/kasir') === false
    && strpos(file_get_contents(__DIR__ . '/../frontend/src/features/keuangan/KeuanganPage.tsx'), '/keuangan/pengaturan') === false
    && strpos(file_get_contents(__DIR__ . '/../frontend/src/features/eksekutif/ExecutiveDashboardPage.tsx'), '/keuanganinstitusi') === false;
checkB6('Classic finance links removed from SPA sources', $legacyLinksClean);

$classA = seedClassB6('KelasA', null); $classB = seedClassB6('KelasB', null);
$wali = seedStaffB6('wali', [[5, 0], [4, $classA]]);
$pdo->prepare('UPDATE master_kelas SET guru_id=? WHERE id_kelas=?')->execute([$wali[3], $classA]);
$principal = seedStaffB6('kepsek', [[1, 0]]);
$teacher = seedStaffB6('guru', [[5, 0]]);
$bendahara = seedUserB6('bendahara', 'bendahara');
$studentA = seedStudentB6('SiswaA', $classA); $studentA2 = seedStudentB6('SiswaA2', $classA); $studentB = seedStudentB6('SiswaB', $classB);
$siswa = seedUserB6('siswa', 'siswa'); $parent = seedUserB6('ortu', 'orangtua', '081234567800');
$pdo->prepare('INSERT INTO parent_siswa (user_id,id_siswa,hubungan,is_primary) VALUES (?,?,?,1)')->execute([$parent[2], $studentA, 'ayah']);
foreach ([['admin', 'admin', 'admin123'], ['bendahara', $bendahara[0], $bendahara[1]], ['kepsek', $principal[0], $principal[1]], ['guru', $teacher[0], $teacher[1]], ['wali', $wali[0], $wali[1]], ['siswa', $siswa[0], $siswa[1]], ['ortu', $parent[0], $parent[1]]] as [$role, $identity, $password]) loginB6($role, $identity, $password);
$institutionShell = requestB6('admin', 'GET', '/app/keuangan-institusi');
checkB6('Institution SPA route returns authenticated React shell', $institutionShell['code'] === 200 && strpos($institutionShell['body'], 'id="root"') !== false, "HTTP {$institutionShell['code']}");
$bootWali = apiB6('wali', 'GET', '/bootstrap')['json']['data']['user']['permissions'] ?? [];
$bootKepsek = apiB6('kepsek', 'GET', '/bootstrap')['json']['data']['user']['permissions'] ?? [];
checkB6('Multi-jabatan homeroom teacher receives kas_kelas permission only', !empty($bootWali['keuangan']['kas_kelas']) && empty($bootWali['keuangan']['view']) && empty($bootWali['keuangan_institusi']['view']));
checkB6('Principal receives institution view/approve but not input', !empty($bootKepsek['keuangan_institusi']['view']) && !empty($bootKepsek['keuangan_institusi']['approve']) && empty($bootKepsek['keuangan_institusi']['input']));

// Master item, tariff, discount, method and policy CRUD.
$itemFields = ['kode' => substr($marker, 0, 25), 'nama' => $marker . ' Item', 'jenis_periode' => 'bulanan', 'sifat_tagihan' => 'wajib', 'nominal_default' => 100000, 'jatuh_tempo_hari' => 10, 'boleh_cicil' => 1, 'keterangan' => 'Uji Batch 6'];
$r = apiB6('admin', 'POST', '/keuangan/master/item/save', $itemFields); $itemId = (int)($r['json']['data']['id'] ?? 0); if ($itemId) $created['item'][] = $itemId;
checkB6('Admin creates payment item -> 201', $r['code'] === 201 && $itemId > 0, "HTTP {$r['code']}");
$r = apiB6('admin', 'POST', '/keuangan/master/item/save', array_merge($itemFields, ['id' => $itemId, 'nama' => $marker . ' Item Edit']));
checkB6('Admin updates payment item', in_array($r['code'], [200, 201], true) && strpos((string)$pdo->query("SELECT nama FROM keu_pos_item WHERE id=$itemId")->fetchColumn(), 'Edit') !== false, "HTTP {$r['code']}");
checkB6('Zero nominal item rejected', apiB6('admin', 'POST', '/keuangan/master/item/save', array_merge($itemFields, ['kode' => $marker . 'Z', 'nominal_default' => 0]))['code'] === 422);
$r = apiB6('admin', 'POST', '/keuangan/master/tarif/save', ['item_id' => $itemId, 'tarif' => [$classA => 120000, $classB => 90000]]);
$tariffs = apiB6('admin', 'GET', '/keuangan/master/tarif?item_id=' . $itemId);
checkB6('Admin saves and reads class tariffs', $r['code'] === 200 && (int)($tariffs['json']['data'][$classA] ?? 0) === 120000, "HTTP {$r['code']}");
$r = apiB6('admin', 'POST', '/keuangan/master/keringanan/save', ['id_siswa' => $studentA2, 'item_id' => $itemId, 'id_tp' => $tp, 'tipe_potongan' => 'persen', 'nilai' => 10, 'alasan' => $marker . ' Beasiswa']);
$discountId = (int)($r['json']['data']['id'] ?? 0); if ($discountId) $created['discount'][] = $discountId;
checkB6('Admin creates student discount', $r['code'] === 201 && $discountId > 0);
$methodFields = ['kode' => substr($marker . 'TR', 0, 25), 'nama' => $marker . ' Transfer', 'tipe' => 'transfer', 'nomor_tujuan' => '123', 'atas_nama' => 'Sekolah', 'instruksi' => 'Uji', 'tampil_di_ortu' => 1, 'aktif' => 1];
$r = apiB6('admin', 'POST', '/keuangan/master/metode/save', $methodFields); $methodId = (int)($r['json']['data']['id'] ?? 0); if ($methodId) $created['method'][] = $methodId;
checkB6('Admin creates payment method', $r['code'] === 201 && $methodId > 0);
$privateDir = __DIR__ . '/../application/cache/keuangan_private'; if (!is_dir($privateDir)) @mkdir($privateDir, 0775, true); @chgrp($privateDir, 'www-data'); @chmod($privateDir, 02775);
$qrisDir = __DIR__ . '/../uploads/keuangan/qris'; if (!is_dir($qrisDir)) @mkdir($qrisDir, 0775, true); @chgrp($qrisDir, 'www-data'); @chmod($qrisDir, 02775);
$png = tempnam(sys_get_temp_dir(), 'b6png'); file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')); $created['file'][] = $png;
$r = apiB6('admin', 'POST', '/keuangan/master/metode/save', null, ['fields' => ['kode' => $marker . 'QR', 'nama' => $marker . ' QRIS', 'tipe' => 'qris', 'aktif' => 1], 'field' => 'qris_file', 'path' => $png, 'name' => 'qris.png', 'mime' => 'image/png']);
$qrisId = (int)($r['json']['data']['id'] ?? 0); if ($qrisId) $created['method'][] = $qrisId;
$qrisPath = $qrisId ? (string)$pdo->query("SELECT qris_image FROM keu_metode_bayar WHERE id=$qrisId")->fetchColumn() : '';
checkB6('QRIS upload uses randomized web-served path for legacy/parent compatibility', $r['code'] === 201 && strpos($qrisPath, 'uploads/keuangan/qris/') === 0 && preg_match('/[a-f0-9]{32}\.png$/', $qrisPath) === 1, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
$qrisPublic = requestB6('anon', 'GET', '/' . $qrisPath);
checkB6('Parent-visible QRIS remains directly readable while evidence stays private', $qrisPublic['code'] === 200 && strpos($qrisPublic['type'], 'image/png') !== false, "HTTP {$qrisPublic['code']}");
$bad = tempnam(sys_get_temp_dir(), 'b6bad'); file_put_contents($bad, 'not an image'); $created['file'][] = $bad;
checkB6('Invalid QRIS MIME/extension rejected', apiB6('admin', 'POST', '/keuangan/master/metode/save', null, ['fields' => ['kode' => $marker . 'BAD', 'nama' => 'Bad', 'tipe' => 'qris'], 'field' => 'qris_file', 'path' => $bad, 'name' => 'qris.php', 'mime' => 'text/x-php'])['code'] === 422);
$configBody = ['kwitansi_prefix' => 'B6KWT', 'walikelas_lihat_tagihan' => 1, 'kas_kelas_aktif' => 1, 'ortu_lihat_kas_kelas' => 1, 'auto_apply_deposit' => 0];
checkB6('Admin saves finance policy', apiB6('admin', 'POST', '/keuangan/config/save', $configBody)['code'] === 200);

// Bulk billing snapshots tariff and discount and is idempotent.
$generate = ['item_id' => $itemId, 'id_kelas' => $classA, 'periode_label' => $marker . ' Periode', 'jatuh_tempo' => date('Y-m-d', strtotime('+10 days'))];
$r = apiB6('admin', 'POST', '/keuangan/tagihan/generate', $generate);
checkB6('Bulk invoice generation creates class invoices', $r['code'] === 201 && (int)($r['json']['data']['created'] ?? 0) === 2, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
$r = apiB6('admin', 'POST', '/keuangan/tagihan/generate', $generate);
checkB6('Duplicate bulk generation is idempotent', in_array($r['code'], [200, 201], true) && (int)($r['json']['data']['skipped'] ?? 0) === 2, "HTTP {$r['code']}");
$invoiceA = (int)$pdo->query('SELECT id FROM keu_tagihan WHERE id_siswa=' . $studentA . ' AND item_id=' . $itemId)->fetchColumn();
$invoiceA2 = (int)$pdo->query('SELECT id FROM keu_tagihan WHERE id_siswa=' . $studentA2 . ' AND item_id=' . $itemId)->fetchColumn();
$invoiceB = (int)$pdo->query('SELECT id FROM keu_tagihan WHERE id_siswa=' . $studentB . ' AND item_id=' . $itemId)->fetchColumn();
checkB6('Invoice snapshots class tariff and percentage discount', (float)$pdo->query("SELECT nominal_netto FROM keu_tagihan WHERE id=$invoiceA")->fetchColumn() === 120000.0 && (float)$pdo->query("SELECT nominal_netto FROM keu_tagihan WHERE id=$invoiceA2")->fetchColumn() === 108000.0);

// Cashier: strict ownership, amount validation, change, deposit and void.
$pay = ['id_siswa' => $studentA, 'tagihan_id' => $invoiceA, 'metode_id' => $methodId, 'nominal_bayar' => 50000, 'uang_diterima' => 100000];
checkB6('Cashier rejects invoice overpayment', apiB6('admin', 'POST', '/keuangan/kasir/pay', array_merge($pay, ['nominal_bayar' => 120001, 'uang_diterima' => 120001]))['code'] === 422);
checkB6('Cashier rejects negative nominal', apiB6('admin', 'POST', '/keuangan/kasir/pay', array_merge($pay, ['nominal_bayar' => -1]))['code'] === 422);
checkB6('Cashier rejects amount that rounds to zero', apiB6('admin', 'POST', '/keuangan/kasir/pay', array_merge($pay, ['nominal_bayar' => 0.001]))['code'] === 422);
checkB6('Cashier rejects another student invoice', apiB6('admin', 'POST', '/keuangan/kasir/pay', array_merge($pay, ['id_siswa' => $studentA2]))['code'] === 404);
$r = apiB6('admin', 'POST', '/keuangan/kasir/pay', $pay); $cashTx = (int)($r['json']['data']['id'] ?? 0);
checkB6('Cashier posts SAH payment and calculates change', $r['code'] === 201 && $cashTx > 0 && (float)($r['json']['data']['kembalian'] ?? 0) === 50000.0 && (string)$pdo->query("SELECT status FROM keu_transaksi WHERE id=$cashTx")->fetchColumn() === 'sah', "HTTP {$r['code']}");
checkB6('Digital receipt endpoint returns SAH receipt', apiB6('admin', 'GET', '/keuangan/kwitansi?id=' . $cashTx)['code'] === 200);
checkB6('Cashier rejects payment above remaining balance', apiB6('admin', 'POST', '/keuangan/kasir/pay', array_merge($pay, ['nominal_bayar' => 70001, 'uang_diterima' => 70001]))['code'] === 422);
$r = apiB6('admin', 'POST', '/keuangan/deposit/mutate', ['id_siswa' => $studentA2, 'tipe' => 'kredit', 'nominal' => 20000, 'alasan' => $marker . ' Deposit']);
checkB6('Admin credits student deposit transactionally', $r['code'] === 200 && (float)($r['json']['data']['saldo'] ?? 0) === 20000.0);
checkB6('Deposit rejects amount that rounds to zero', apiB6('admin', 'POST', '/keuangan/deposit/mutate', ['id_siswa' => $studentA2, 'tipe' => 'kredit', 'nominal' => 0.001, 'alasan' => 'Invalid'])['code'] === 422);
$r = apiB6('admin', 'POST', '/keuangan/kasir/pay', ['id_siswa' => $studentA2, 'tagihan_id' => $invoiceA2, 'metode_id' => $methodId, 'nominal_bayar' => 108000, 'pakai_deposit' => 1]); $depositTx = (int)($r['json']['data']['id'] ?? 0);
checkB6('Cashier applies deposit and settles invoice', $r['code'] === 201 && (float)($r['json']['data']['pakai_deposit'] ?? 0) === 20000.0 && (string)$pdo->query("SELECT status FROM keu_tagihan WHERE id=$invoiceA2")->fetchColumn() === 'lunas');
checkB6('Deposit debit cannot make balance negative', apiB6('admin', 'POST', '/keuangan/deposit/mutate', ['id_siswa' => $studentA2, 'tipe' => 'debit_refund', 'nominal' => 1, 'alasan' => 'Uji'])['code'] === 409);
checkB6('Void reverses cashier invoice effect', apiB6('admin', 'POST', '/keuangan/transaksi/void', ['id' => $cashTx, 'reason' => $marker . ' Void kasir'])['code'] === 200 && (float)$pdo->query("SELECT total_terbayar FROM keu_tagihan WHERE id=$invoiceA")->fetchColumn() === 0.0);
checkB6('Double void rejected with 409', apiB6('admin', 'POST', '/keuangan/transaksi/void', ['id' => $cashTx, 'reason' => 'Lagi'])['code'] === 409);
checkB6('Void restores deposit used by cashier', apiB6('admin', 'POST', '/keuangan/transaksi/void', ['id' => $depositTx, 'reason' => $marker . ' Void deposit'])['code'] === 200 && (float)$pdo->query("SELECT saldo FROM keu_saldo_deposit WHERE id_siswa=$studentA2")->fetchColumn() === 20000.0);

// Parent proof verification/rejection, notifications and authorized streaming.
$proof = tempnam(sys_get_temp_dir(), 'b6proof'); file_put_contents($proof, $png === '' ? '' : base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
$proofDir = __DIR__ . '/../uploads/keuangan/bukti'; if (!is_dir($proofDir)) @mkdir($proofDir, 0775, true); @chgrp($proofDir, 'www-data'); @chmod($proofDir, 0775);
$proofName = 'b6_' . bin2hex(random_bytes(8)) . '.png'; $proofPath = 'uploads/keuangan/bukti/' . $proofName; copy($proof, __DIR__ . '/../' . $proofPath); $created['file'][] = __DIR__ . '/../' . $proofPath;
$pdo->prepare("INSERT INTO keu_transaksi (no_kwitansi,tagihan_id,item_id,id_siswa,id_tp,id_smt,metode_id,tanggal_bayar,nominal_bayar,nominal_diterapkan,bukti_file,sumber,status,catatan,created_by) VALUES (?,?,?,?,?,?,?,NOW(),40000,0,?,'orangtua','menunggu_verifikasi',?,?)")
    ->execute([$marker . '-P1', $invoiceA, $itemId, $studentA, $tp, $smt, $methodId, $proofPath, $marker, $parent[2]]);
$pendingId = (int)$pdo->lastInsertId();
$r = apiB6('bendahara', 'POST', '/keuangan/verifikasi', ['id' => $pendingId, 'approve' => true]);
checkB6('Bendahara approves parent proof and posts SAH', $r['code'] === 200 && (string)$pdo->query("SELECT status FROM keu_transaksi WHERE id=$pendingId")->fetchColumn() === 'sah' && (float)$pdo->query("SELECT total_terbayar FROM keu_tagihan WHERE id=$invoiceA")->fetchColumn() === 40000.0);
checkB6('Double verification rejected with 409', apiB6('bendahara', 'POST', '/keuangan/verifikasi', ['id' => $pendingId, 'approve' => true])['code'] === 409);
checkB6('Verification creates parent thread and WA outbox records', (int)$pdo->query("SELECT COUNT(*) FROM parent_messages pm JOIN parent_threads pt ON pt.id=pm.thread_id WHERE pt.parent_user_id={$parent[2]} AND pt.id_siswa=$studentA AND pm.sender_type='school'")->fetchColumn() > 0 && (int)$pdo->query("SELECT COUNT(*) FROM wa_outbox WHERE id_siswa=$studentA AND jenis='keuangan_verifikasi'")->fetchColumn() > 0);
$preview = apiB6('admin', 'GET', '/keuangan/bukti?transaksi_id=' . $pendingId);
checkB6('Authorized proof preview streams image', $preview['code'] === 200 && strpos($preview['type'], 'image/png') !== false);
checkB6('Ordinary teacher cannot preview finance proof', apiB6('guru', 'GET', '/keuangan/bukti?transaksi_id=' . $pendingId)['code'] === 403);
apiB6('admin', 'POST', '/keuangan/transaksi/void', ['id' => $pendingId, 'reason' => $marker . ' Reset verifikasi']);
$pdo->prepare("INSERT INTO keu_transaksi (no_kwitansi,tagihan_id,item_id,id_siswa,id_tp,id_smt,metode_id,tanggal_bayar,nominal_bayar,nominal_diterapkan,bukti_file,sumber,status,catatan,created_by) VALUES (?,?,?,?,?,?,?,NOW(),10000,0,?,'orangtua','menunggu_verifikasi',?,?)")
    ->execute([$marker . '-P2', $invoiceA, $itemId, $studentA, $tp, $smt, $methodId, $proofPath, $marker, $parent[2]]);
$rejectId = (int)$pdo->lastInsertId();
checkB6('Rejection requires audit reason', apiB6('bendahara', 'POST', '/keuangan/verifikasi', ['id' => $rejectId, 'approve' => false])['code'] === 422);
checkB6('Bendahara rejects proof with reason', apiB6('bendahara', 'POST', '/keuangan/verifikasi', ['id' => $rejectId, 'approve' => false, 'catatan' => $marker . ' Bukti tidak cocok'])['code'] === 200 && (string)$pdo->query("SELECT status FROM keu_transaksi WHERE id=$rejectId")->fetchColumn() === 'ditolak');
checkB6('Double rejection/verification rejected with 409', apiB6('bendahara', 'POST', '/keuangan/verifikasi', ['id' => $rejectId, 'approve' => true])['code'] === 409);
$pdo->prepare("INSERT INTO keu_transaksi (no_kwitansi,tagihan_id,item_id,id_siswa,id_tp,id_smt,metode_id,tanggal_bayar,nominal_bayar,nominal_diterapkan,bukti_file,sumber,status,catatan,created_by) VALUES (?,?,?,?,?,?,?,NOW(),130000,0,?,'orangtua','menunggu_verifikasi',?,?)")
    ->execute([$marker . '-P3', $invoiceA, $itemId, $studentA, $tp, $smt, $methodId, $proofPath, $marker, $parent[2]]);
$overpayProof = (int)$pdo->lastInsertId();
checkB6('Verification rejects proof exceeding outstanding invoice', apiB6('bendahara', 'POST', '/keuangan/verifikasi', ['id' => $overpayProof, 'approve' => true])['code'] === 422 && (string)$pdo->query("SELECT status FROM keu_transaksi WHERE id=$overpayProof")->fetchColumn() === 'menunggu_verifikasi');

// Arrears, WA blast, cashbook and CSV.
$arrears = apiB6('admin', 'GET', '/keuangan/tunggakan?id_siswa=' . $studentA);
checkB6('Arrears report computes outstanding invoice', $arrears['code'] === 200 && (float)($arrears['json']['data']['total_tunggakan'] ?? 0) === 120000.0);
$r = apiB6('admin', 'POST', '/keuangan/tunggakan/blast', ['id_siswa' => $studentA, 'catatan_sekolah' => $marker . ' Pengingat']);
checkB6('Arrears blast writes parent thread and wa_outbox', $r['code'] === 200 && (int)($r['json']['data']['wa_queued'] ?? 0) > 0 && (int)$pdo->query("SELECT COUNT(*) FROM wa_outbox WHERE id_siswa=$studentA AND jenis='keuangan_tunggakan'")->fetchColumn() > 0);
$r = apiB6('admin', 'POST', '/keuangan/tunggakan/blast', ['q' => $marker . ' SiswaA2', 'catatan_sekolah' => $marker . ' Filter']);
checkB6('Arrears blast honors active search filter', $r['code'] === 200 && (int)($r['json']['data']['count_sent'] ?? 0) === 1 && (int)$pdo->query("SELECT COUNT(*) FROM wa_outbox WHERE id_siswa=$studentA2 AND jenis='keuangan_tunggakan'")->fetchColumn() > 0);
checkB6('Cashbook report includes daily/monthly totals', apiB6('admin', 'GET', '/keuangan/rekap?tgl_mulai=' . date('Y-m-01') . '&tgl_akhir=' . date('Y-m-d'))['code'] === 200);
$csv = apiB6('admin', 'GET', '/keuangan/rekap/export?type=rekap&tgl_mulai=' . date('Y-m-01') . '&tgl_akhir=' . date('Y-m-d'));
checkB6('Finance CSV export is authorized and downloadable', $csv['code'] === 200 && strpos($csv['type'], 'text/csv') !== false && strpos($csv['body'], 'No Kwitansi') !== false);

// Class cash: homeroom object ownership, mutation, proof and audit.
checkB6('Homeroom teacher reads own class cash', apiB6('wali', 'GET', '/keuangan/kas-kelas?id_kelas=' . $classA)['code'] === 200);
checkB6('Homeroom teacher cannot read another class cash', apiB6('wali', 'GET', '/keuangan/kas-kelas?id_kelas=' . $classB)['code'] === 403);
checkB6('Ordinary teacher cannot access class cash', apiB6('guru', 'GET', '/keuangan/kas-kelas?id_kelas=' . $classA)['code'] === 403);
$pdf = tempnam(sys_get_temp_dir(), 'b6pdf'); file_put_contents($pdf, '%PDF-1.4 Batch6 proof'); $created['file'][] = $pdf;
$r = apiB6('wali', 'POST', '/keuangan/kas-kelas/mutasi', null, ['fields' => ['id_kelas' => $classA, 'tipe' => 'masuk_iuran', 'id_siswa' => $studentA, 'tanggal' => date('Y-m-d'), 'nominal' => 5000, 'keterangan' => $marker . ' Iuran'], 'field' => 'bukti_file', 'path' => $pdf, 'name' => 'bukti.pdf', 'mime' => 'application/pdf']);
$kasId = (int)($r['json']['data']['id'] ?? 0);
$kasProof = $kasId ? (string)$pdo->query("SELECT bukti_file FROM keu_kas_kelas_mutasi WHERE id=$kasId")->fetchColumn() : '';
checkB6('Homeroom teacher records owned class contribution', $r['code'] === 201 && $kasId > 0 && strpos($kasProof, 'application/cache/keuangan_private/kas-kelas/') === 0, "HTTP {$r['code']} " . ($r['json']['message'] ?? ''));
checkB6('Homeroom teacher cannot mutate another class', apiB6('wali', 'POST', '/keuangan/kas-kelas/mutasi', ['id_kelas' => $classB, 'tipe' => 'masuk_lain', 'nominal' => 1000, 'keterangan' => 'Forbidden'])['code'] === 403);
checkB6('Class cash rejects non-positive nominal', apiB6('wali', 'POST', '/keuangan/kas-kelas/mutasi', ['id_kelas' => $classA, 'tipe' => 'masuk_lain', 'nominal' => -5, 'keterangan' => 'Invalid'])['code'] === 422);
checkB6('Class cash rejects amount that rounds to zero', apiB6('wali', 'POST', '/keuangan/kas-kelas/mutasi', ['id_kelas' => $classA, 'tipe' => 'masuk_lain', 'nominal' => 0.001, 'keterangan' => 'Invalid'])['code'] === 422);
checkB6('Homeroom teacher streams own class proof', apiB6('wali', 'GET', '/keuangan/bukti?mutasi_id=' . $kasId)['code'] === 200);
$privateProofDirect = requestB6('anon', 'GET', '/' . $kasProof);
checkB6('Private class-cash evidence cannot be accessed directly', strpos($privateProofDirect['type'], 'application/pdf') === false && strpos($privateProofDirect['body'], '%PDF-1.4') === false, "HTTP {$privateProofDirect['code']} type={$privateProofDirect['type']}");
checkB6('Admin can read all class cash recaps', apiB6('admin', 'GET', '/keuangan/kas-kelas?id_kelas=' . $classB)['code'] === 200);
checkB6('Homeroom teacher deletes own mutation with audit', apiB6('wali', 'POST', '/keuangan/kas-kelas/delete', ['id' => $kasId, 'reason' => $marker . ' Koreksi'])['code'] === 200 && (int)$pdo->query("SELECT COUNT(*) FROM keu_kas_kelas_audit WHERE mutasi_id=$kasId AND aksi='delete'")->fetchColumn() === 1);
foreach ([['masuk_lain', 10000], ['keluar', 4000]] as [$type, $amount]) apiB6('wali', 'POST', '/keuangan/kas-kelas/mutasi', ['id_kelas' => $classA, 'tipe' => $type, 'tanggal' => date('Y-m-d'), 'nominal' => $amount, 'keterangan' => $marker . ' ' . $type]);
$kasSummary = apiB6('wali', 'GET', '/keuangan/kas-kelas?id_kelas=' . $classA)['json']['data']['summary'] ?? [];
checkB6('Class cash ending balance is income minus expense', (float)($kasSummary['saldo'] ?? 0) === 6000.0);

// Institution finance: RKAS, BKU approval separation and payroll confidentiality.
checkB6('Admin/Bendahara/Principal can read institution overview', apiB6('admin', 'GET', '/keuangan/institusi/overview')['code'] === 200 && apiB6('bendahara', 'GET', '/keuangan/institusi/overview')['code'] === 200 && apiB6('kepsek', 'GET', '/keuangan/institusi/overview')['code'] === 200);
$rkasFields = ['tahun_anggaran' => (int)date('Y'), 'standar_snp' => '8 SNP', 'kode_rekening' => substr($marker, 0, 20), 'uraian_kegiatan' => $marker . ' RKAS', 'sumber_dana' => 'BOS', 'pagu_anggaran' => 1000000, 'status' => 'disahkan'];
$r = apiB6('bendahara', 'POST', '/keuangan/institusi/rkas/save', $rkasFields); $rkasId = (int)($r['json']['data']['id'] ?? 0); if ($rkasId) $created['rkas'][] = $rkasId;
checkB6('Bendahara creates RKAS budget', $r['code'] === 201 && $rkasId > 0);
checkB6('RKAS rejects sub-rupiah nominal', apiB6('bendahara', 'POST', '/keuangan/institusi/rkas/save', array_merge($rkasFields, ['uraian_kegiatan' => $marker . ' RKAS Invalid', 'pagu_anggaran' => 0.49]))['code'] === 422);
checkB6('Bendahara updates RKAS budget', in_array(apiB6('bendahara', 'POST', '/keuangan/institusi/rkas/save', array_merge($rkasFields, ['id' => $rkasId, 'pagu_anggaran' => 1100000]))['code'], [200, 201], true));
$bkuFields = ['tanggal' => date('Y-m-d'), 'jenis' => 'keluar', 'id_rkas' => $rkasId, 'sumber_dana' => 'BOS', 'kategori_beban' => 'Operasional', 'uraian' => $marker . ' BKU', 'nominal' => 200000];
$r = apiB6('bendahara', 'POST', '/keuangan/institusi/bku/save', $bkuFields); $bkuId = (int)($r['json']['data']['id'] ?? 0); if ($bkuId) $created['bku'][] = $bkuId;
checkB6('Bendahara BKU input waits for approval', $r['code'] === 201 && (string)($r['json']['data']['status_approval'] ?? '') === 'menunggu');
checkB6('Bendahara cannot approve own BKU', apiB6('bendahara', 'POST', '/keuangan/institusi/bku/approve', ['id' => $bkuId, 'status' => 'disetujui'])['code'] === 403);
checkB6('Principal approves BKU transaction', apiB6('kepsek', 'POST', '/keuangan/institusi/bku/approve', ['id' => $bkuId, 'status' => 'disetujui'])['code'] === 200 && (string)$pdo->query("SELECT status_approval FROM keu_bku_transaksi WHERE id=$bkuId")->fetchColumn() === 'disetujui');
checkB6('Double BKU approval rejected with 409', apiB6('kepsek', 'POST', '/keuangan/institusi/bku/approve', ['id' => $bkuId, 'status' => 'disetujui'])['code'] === 409);
$r = apiB6('bendahara', 'POST', '/keuangan/institusi/bku/save', array_merge($bkuFields, ['uraian' => $marker . ' BKU Tolak', 'nominal' => 50000])); $rejectBku = (int)($r['json']['data']['id'] ?? 0); if ($rejectBku) $created['bku'][] = $rejectBku;
checkB6('BKU rejection requires reason', apiB6('kepsek', 'POST', '/keuangan/institusi/bku/approve', ['id' => $rejectBku, 'status' => 'ditolak'])['code'] === 422);
checkB6('Principal rejects BKU with audit reason', apiB6('kepsek', 'POST', '/keuangan/institusi/bku/approve', ['id' => $rejectBku, 'status' => 'ditolak', 'alasan' => $marker . ' Tidak sesuai'])['code'] === 200 && (string)$pdo->query("SELECT alasan_penolakan FROM keu_bku_transaksi WHERE id=$rejectBku")->fetchColumn() !== '');
$r = apiB6('admin', 'POST', '/keuangan/institusi/bku/save', ['tanggal' => date('Y-m-d'), 'jenis' => 'masuk', 'sumber_dana' => 'Hibah', 'uraian' => $marker . ' Penerimaan', 'nominal' => 300000]); $incomeBku = (int)($r['json']['data']['id'] ?? 0); if ($incomeBku) $created['bku'][] = $incomeBku;
checkB6('Admin BKU input is auto-approved per legacy rule', $r['code'] === 201 && (string)($r['json']['data']['status_approval'] ?? '') === 'disetujui');
checkB6('BKU expense cannot exceed RKAS budget', apiB6('bendahara', 'POST', '/keuangan/institusi/bku/save', array_merge($bkuFields, ['uraian' => $marker . ' Overbudget', 'nominal' => 2000000]))['code'] === 422);
checkB6('BKU rejects sub-rupiah nominal', apiB6('bendahara', 'POST', '/keuangan/institusi/bku/save', array_merge($bkuFields, ['uraian' => $marker . ' BKU Invalid', 'nominal' => 0.49]))['code'] === 422);
checkB6('BKU print/export endpoints work', apiB6('kepsek', 'GET', '/keuangan/institusi/bku/print?tahun=' . date('Y'))['code'] === 200 && apiB6('kepsek', 'GET', '/keuangan/institusi/bku/export?tahun=' . date('Y'))['code'] === 200);

$r = apiB6('bendahara', 'POST', '/keuangan/institusi/payroll/generate', ['bulan' => $month]);
checkB6('Bendahara generates monthly payroll drafts', $r['code'] === 201 && (int)($r['json']['data']['created'] ?? 0) > 0, "HTTP {$r['code']}");
$payrollRows = apiB6('bendahara', 'GET', '/keuangan/institusi/payroll?bulan=' . $month)['json']['data']['items'] ?? [];
$slipId = (int)($payrollRows[0]['id'] ?? 0); $secondSlip = (int)($payrollRows[1]['id'] ?? 0);
$r = apiB6('bendahara', 'POST', '/keuangan/institusi/payroll/save', ['id' => $slipId, 'gaji_pokok' => 3000000, 'tunjangan_jabatan' => 500000, 'honor_mengajar' => 200000, 'potongan' => 100000, 'catatan' => $marker]);
checkB6('Bendahara updates payroll components and net salary', in_array($r['code'], [200, 201], true) && (int)($r['json']['data']['total_bersih'] ?? 0) === 3600000, "HTTP {$r['code']}");
$r = apiB6('bendahara', 'POST', '/keuangan/institusi/payroll/pay', ['id' => $slipId]); $payrollBku = (int)($r['json']['data']['bku_id'] ?? 0); if ($payrollBku) $created['bku'][] = $payrollBku;
checkB6('Payroll payment atomically creates approved BKU expense', $r['code'] === 200 && $payrollBku > 0 && (string)$pdo->query("SELECT status_bayar FROM keu_payroll_slip WHERE id=$slipId")->fetchColumn() === 'dibayar' && (float)$pdo->query("SELECT nominal FROM keu_bku_transaksi WHERE id=$payrollBku")->fetchColumn() === 3600000.0);
checkB6('Double payroll payment rejected with 409', apiB6('bendahara', 'POST', '/keuangan/institusi/payroll/pay', ['id' => $slipId])['code'] === 409);
checkB6('Principal can read authorized payslip', apiB6('kepsek', 'GET', '/keuangan/institusi/payroll/slip?id=' . $slipId)['code'] === 200);
if ($secondSlip > 0) checkB6('Bendahara deletes draft payroll with reason', apiB6('bendahara', 'POST', '/keuangan/institusi/payroll/delete', ['id' => $secondSlip, 'alasan' => $marker . ' Hapus draft'])['code'] === 200);

// Strict negative authorization matrix, including every confidential payroll read.
foreach (['kepsek', 'guru', 'wali', 'siswa', 'ortu'] as $role) checkB6("$role denied student finance overview", apiB6($role, 'GET', '/keuangan/overview')['code'] === 403);
foreach (['guru', 'wali', 'siswa', 'ortu'] as $role) {
    checkB6("$role denied institution/payroll overview", apiB6($role, 'GET', '/keuangan/institusi/overview')['code'] === 403 && apiB6($role, 'GET', '/keuangan/institusi/payroll?bulan=' . $month)['code'] === 403 && apiB6($role, 'GET', '/keuangan/institusi/payroll/slip?id=' . $slipId)['code'] === 403);
}
foreach (['kepsek', 'guru', 'wali', 'siswa', 'ortu'] as $role) checkB6("$role denied student finance mutation", apiB6($role, 'POST', '/keuangan/kasir/pay', $pay)['code'] === 403);
checkB6('Principal cannot input BKU or payroll', apiB6('kepsek', 'POST', '/keuangan/institusi/bku/save', $bkuFields)['code'] === 403 && apiB6('kepsek', 'POST', '/keuangan/institusi/payroll/save', ['id' => $slipId, 'gaji_pokok' => 1])['code'] === 403);
checkB6('Bendahara cannot access institution approval endpoint', apiB6('bendahara', 'POST', '/keuangan/institusi/bku/approve', ['id' => 999999, 'status' => 'disetujui'])['code'] === 403);

// Soft-delete master data through API before DB fixture cleanup.
checkB6('Admin deletes discount through API', apiB6('admin', 'POST', '/keuangan/master/keringanan/delete', ['id' => $discountId])['code'] === 200);
checkB6('Admin deletes payment method through API', apiB6('admin', 'POST', '/keuangan/master/metode/delete', ['id' => $methodId])['code'] === 200);
checkB6('Admin deletes payment item through API', apiB6('admin', 'POST', '/keuangan/master/item/delete', ['id' => $itemId])['code'] === 200);

echo "\nBatch 6 failures: $fails\n";
exit($fails > 0 ? 1 : 0);
