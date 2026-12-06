<?php
/**
 * E2E Test — NOS Student Data Standards (EMIS 4.0 & Dapodik F-PD) & PPDB Admission Governance.
 * Run: php tests/test_student_governance_standards_e2e.php
 */
define('BASEPATH', __DIR__ . '/../system/');
require_once __DIR__ . '/helpers/env_loader.php';

$env = load_nos_env();
$domain = getenv('NOS_TEST_HOST') ?: 'demo.nos.mabojongjati.duckdns.org';
$pdo = new PDO(
    'mysql:host=' . ($env['NOS_DB_HOST'] ?? 'localhost') . ';dbname=nos_t_demo;charset=utf8mb4',
    $env['NOS_DB_USER'] ?? 'nos_app',
    $env['NOS_DB_PASS'] ?? '',
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$marker = 'SGV' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$fails = 0;
$cookies = [];
$tokens = [];
$created = [
    'user' => [], 'class' => [], 'student' => [], 'peserta' => [],
    'gelombang' => [], 'jalur' => [], 'assign' => [], 'file' => [],
];
$auditStartId = (int)$pdo->query('SELECT COALESCE(MAX(id_log), 0) FROM audit_logs')->fetchColumn();

function req(string $role, string $method, string $path, ?array $body = null, array $files = [], bool $withCsrf = true): array
{
    global $domain, $cookies, $tokens;
    if (!isset($cookies[$role])) {
        $cookies[$role] = sys_get_temp_dir() . '/nos_sgv_' . $role . '_' . getmypid() . '.txt';
    }
    $headers = ['Accept: application/json'];
    if (($body !== null || $files) && $withCsrf && !empty($tokens[$role])) {
        $headers[] = 'X-CSRF-TOKEN: ' . $tokens[$role];
    }
    $ch = curl_init('https://' . $domain . $path);
    $opts = [
        CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookies[$role],
        CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_TIMEOUT => 60,
    ];
    if ($body !== null && !$files) {
        $opts[CURLOPT_POSTFIELDS] = json_encode($body);
        $headers[] = 'Content-Type: application/json';
    } elseif ($files) {
        $opts[CURLOPT_POSTFIELDS] = array_merge($body ?? [], $files);
    }
    $opts[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    $text = substr((string)$raw, $hSize);
    $json = json_decode($text, true);
    if (isset($json['meta']['csrf_token'])) {
        $tokens[$role] = $json['meta']['csrf_token'];
    }
    return ['code' => $code, 'body' => $text, 'json' => $json];
}

function api(string $role, string $method, string $path, ?array $body = null, array $files = [], bool $withCsrf = true): array
{
    return req($role, $method, '/api/v1' . $path, $body, $files, $withCsrf);
}

function check(string $label, bool $ok, string $detail = ''): void
{
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $label . ($detail !== '' ? " — $detail" : '') . "\n";
    if (!$ok) $fails++;
}

function login(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens;
    $cookies[$role] = sys_get_temp_dir() . '/nos_sgv_' . $role . '_' . getmypid() . '.txt';
    $tokens[$role] = '';
    $auth = req($role, 'GET', '/auth');
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $m);
    $tokens[$role] = $m[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login');
    curl_setopt_array($ch, [
        CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'],
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookies[$role],
        CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]]),
    ]);
    curl_exec($ch);
    curl_close($ch);
    $boot = api($role, 'GET', '/bootstrap');
    check("$role login/bootstrap -> 200", $boot['code'] === 200, 'HTTP ' . $boot['code']);
}

function seedUser(string $suffix, string $group): array
{
    global $pdo, $marker, $created;
    $identity = strtolower($marker . '_' . $suffix);
    $password = bin2hex(random_bytes(8));
    $pdo->prepare('INSERT INTO users (ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES (?,?,?,?,?,1,?,?,?)')
        ->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Test', $suffix, '081234567890']);
    $uid = (int)$pdo->lastInsertId();
    $created['user'][] = $uid;
    $gid = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn();
    $pdo->prepare('INSERT INTO users_groups (user_id,group_id) VALUES (?,?)')->execute([$uid, $gid]);
    return [$identity, $password, $uid];
}

function assignPpdbRole(int $userId, string $roleCode, int $tp): void
{
    global $pdo, $created;
    $roleId = (int)$pdo->query('SELECT id FROM ppdb_roles WHERE code=' . $pdo->quote($roleCode))->fetchColumn();
    if ($roleId > 0) {
        $pdo->prepare('INSERT INTO ppdb_committee_assignments (user_id, role_id, id_tp, status, assigned_by) VALUES (?,?,?,?,1)')
            ->execute([$userId, $roleId, $tp, 'active']);
        $created['assign'][] = (int)$pdo->lastInsertId();
    }
}

$cleanup = static function () use (&$created, &$cookies, $pdo, $auditStartId): void {
    foreach ($created['peserta'] as $pid) {
        $pdo->exec("DELETE FROM ppdb_parent_notifications WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_notification_preferences WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_wa_messages WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_promotion_history WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_approval_requests WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_berkas WHERE peserta_id=$pid");
        $pdo->exec("DELETE FROM ppdb_peserta WHERE id=$pid");
    }
    foreach ($created['student'] as $sid) {
        $pdo->exec("DELETE FROM master_siswa_profil_standar WHERE id_siswa=$sid");
        $pdo->exec("DELETE FROM kelas_siswa WHERE id_siswa=$sid");
        $pdo->exec("DELETE FROM buku_induk WHERE id_siswa=$sid");
        $pdo->exec("DELETE FROM master_siswa WHERE id_siswa=$sid");
    }
    foreach ($created['assign'] as $aid) {
        $pdo->exec("DELETE FROM ppdb_committee_assignments WHERE id=$aid");
    }
    foreach ($created['gelombang'] as $gid) {
        $pdo->exec("DELETE FROM ppdb_gelombang WHERE id=$gid");
    }
    foreach ($created['jalur'] as $jid) {
        $pdo->exec("DELETE FROM ppdb_jalur WHERE id=$jid");
    }
    foreach ($created['class'] as $cid) {
        $pdo->exec("DELETE FROM master_kelas WHERE id_kelas=$cid");
    }
    foreach ($created['user'] as $uid) {
        $pdo->exec("DELETE FROM users_groups WHERE user_id=$uid");
        $pdo->exec("DELETE FROM log WHERE id_user=$uid");
        $pdo->exec("DELETE FROM users WHERE id=$uid");
    }
    $pdo->exec("DELETE FROM audit_logs WHERE id_log > $auditStartId");
    foreach ($created['file'] as $f) if (is_file($f)) @unlink($f);
    foreach ($cookies as $c) if (is_file($c)) @unlink($c);
};
register_shutdown_function($cleanup);

echo "== NOS Student Standards (EMIS & Dapodik) & Admission Governance E2E ==\n";

// Seed test actors
[$guruId, $guruPass, $guruUid] = seedUser('guru_unauth', 'guru');
[$bendaharaId, $bendaharaPass, $bendaharaUid] = seedUser('ppdb_bend', 'guru');
[$penentuId, $penentuPass, $penentuUid] = seedUser('ppdb_penentu', 'guru');
[$sekretarisId, $sekretarisPass, $sekretarisUid] = seedUser('ppdb_sekr', 'guru');

assignPpdbRole($bendaharaUid, 'ppdb_bendahara', $tp);
assignPpdbRole($penentuUid, 'ppdb_penentu_kelulusan', $tp);
assignPpdbRole($sekretarisUid, 'ppdb_sekretaris', $tp);

// Seed target class
$level = (int)$pdo->query('SELECT id_level FROM level_kelas ORDER BY id_level LIMIT 1')->fetchColumn();
$clsName = substr($marker . '-7A', 0, 30);
$pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES (?,?,?,?,?,?,?)')
    ->execute([$tp, $smt, $clsName, $clsName, $level, null, '1']);
$classId = (int)$pdo->lastInsertId();
$created['class'][] = $classId;

login('admin', 'admin', 'admin123');
login('guru', $guruId, $guruPass);
login('bendahara', $bendaharaId, $bendaharaPass);
login('penentu', $penentuId, $penentuPass);
login('sekretaris', $sekretarisId, $sekretarisPass);

// 1. Standards Matrix & Templates
$mat = api('admin', 'GET', '/master/standards/matrix');
check('Standards matrix endpoint -> 200 with EMIS & Dapodik metadata', $mat['code'] === 200 && isset($mat['json']['data']['standards']['dapodik'], $mat['json']['data']['standards']['emis']) && count($mat['json']['data']['matrix'] ?? []) >= 60);

$tplDapodik = api('admin', 'GET', '/master/siswa/template?standard=dapodik&format=csv');
check('Dapodik CSV template -> 200 with F-PD headers', $tplDapodik['code'] === 200 && strpos($tplDapodik['body'], 'No KK') !== false && strpos($tplDapodik['body'], 'No Registrasi Akta Lahir') !== false);

$tplEmis = api('admin', 'GET', '/master/siswa/template?standard=emis&format=csv');
check('EMIS CSV template -> 200 with EMIS 4.0 headers', $tplEmis['code'] === 200 && strpos($tplEmis['body'], 'NIS Lokal') !== false && strpos($tplEmis['body'], 'NPSN Sekolah Asal') !== false);

// 2. Smart Import Dapodik CSV -> verify zero data loss across master_siswa + buku_induk + master_siswa_profil_standar + export both standards
$impNisn = (string)random_int(1000000000, 1999999999);
$impNis = substr($marker . 'IMP1', 0, 20);
$impNik = '320101' . random_int(1000000000, 1999999999);
$impKk = '3201010101089999';
$csvPath = tempnam(sys_get_temp_dir(), 'dap_') . '.csv';
$created['file'][] = $csvPath;
$csvLines = [
    ['Nama Lengkap', 'Jenis Kelamin', 'NISN', 'NIS/Nomor Induk PD', 'NIK/No. KITAS', 'No KK', 'Tempat Lahir', 'Tanggal Lahir', 'No Registrasi Akta Lahir', 'Agama & Kepercayaan', 'Nama Dusun', 'Nama Ayah Kandung', 'NIK Ayah', 'Nama Ibu Kandung', 'NIK Ibu', 'Tinggi Badan (cm)', 'Berat Badan (kg)', 'NPSN Sekolah Asal', 'Kolom Ekstra Dapodik'],
    [$marker . ' Dapodik Siswa', 'L', $impNisn, $impNis, $impNik, $impKk, 'Bandung', '12/05/2012', '3201-LU-2012-999', 'Islam', 'Dusun Melati', 'Ayah Uji', '3201010101800001', 'Ibu Uji', '3201014102820002', '150', '42', '60701234', 'Nilai Ekstra Utuh'],
];
$fp = fopen($csvPath, 'wb');
foreach ($csvLines as $l) fputcsv($fp, $l);
fclose($fp);

$impRun = api('admin', 'POST', '/master/import/run', [
    'entity_type' => 'siswa',
    'source_mode' => 'dapodik',
    'dry_run' => '0',
    'auto_create_rombel' => '0',
    'auto_generate_accounts' => '0',
    'allow_unverified_identity' => '0',
], ['file' => new CURLFile($csvPath, 'text/csv', 'dapodik.csv')]);

$impStudentId = (int)($impRun['json']['data']['processed'][0]['id_siswa'] ?? 0);
if ($impStudentId > 0) $created['student'][] = $impStudentId;
check('Smart Import Dapodik creates master_siswa + profil_standar', $impRun['code'] === 200 && $impStudentId > 0, substr($impRun['body'], 0, 220));

$detail = api('admin', 'GET', '/master/detail/siswa?id_siswa=' . $impStudentId);
$ps = $detail['json']['data']['profil_standar'] ?? [];
$extras = json_decode((string)($ps['extra_attributes_json'] ?? '{}'), true);
check('Imported standard attributes & unmapped extras preserved (zero data loss)',
    ($ps['no_kk'] ?? '') === $impKk &&
    ($ps['dusun'] ?? '') === 'Dusun Melati' &&
    ($ps['npsn_sekolah_asal'] ?? '') === '60701234' &&
    (int)($ps['tinggi_badan'] ?? 0) === 150 &&
    ($extras['Kolom Ekstra Dapodik'] ?? '') === 'Nilai Ekstra Utuh'
);

$expDap = api('admin', 'GET', '/master/siswa/export?standard=dapodik&format=csv');
check('Export Dapodik CSV contains imported student & F-PD attributes', $expDap['code'] === 200 && strpos($expDap['body'], $impKk) !== false && strpos($expDap['body'], 'Dusun Melati') !== false);

$expEmis = api('admin', 'GET', '/master/siswa/export?standard=emis&format=csv');
check('Export EMIS CSV contains same student & EMIS 4.0 headers', $expEmis['code'] === 200 && strpos($expEmis['body'], 'NIS Lokal') !== false && strpos($expEmis['body'], '60701234') !== false);

// 3. PPDB Governance: Applicant -> Selection -> Daftar Ulang -> Authorized Promotion
$pdo->prepare('INSERT INTO ppdb_gelombang (nama,id_tp,tgl_mulai,tgl_selesai,kuota,biaya_daftar,aktif) VALUES (?,?,?,?,100,50000,1)')
    ->execute([$marker . ' Gelombang', $tp, date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+10 days'))]);
$waveId = (int)$pdo->lastInsertId();
$created['gelombang'][] = $waveId;

$pdo->prepare('INSERT INTO ppdb_jalur (kode,nama,aktif) VALUES (?,?,1)')
    ->execute([$marker . '-REG', 'Jalur Reguler Uji']);
$jalurId = (int)$pdo->lastInsertId();
$created['jalur'][] = $jalurId;

$appNisn = (string)random_int(1000000000, 1999999999);
$appNik = '320202' . random_int(1000000000, 1999999999);
$pdo->prepare('INSERT INTO ppdb_peserta (no_peserta,gelombang_id,jalur_id,nisn,nik,no_kk,nama_lengkap,jenis_kelamin,tempat_lahir,tanggal_lahir,agama,sekolah_asal,npsn_sekolah_asal,no_hp,alamat_lengkap,dusun,nama_ayah,nama_ibu,biaya_daftar,status_bayar,status_berkas,status_kelulusan,status_daftar_ulang,auth_pin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
    ->execute([$marker . '-001', $waveId, $jalurId, $appNisn, $appNik, '3202020101090001', $marker . ' Calon Siswa', 'P', 'Garut', '2013-02-14', 'Islam', 'MI Al-Falah', '60709999', '081299990001', 'Jl. Pesantren 5', 'Dusun Kamboja', 'Bapak Calon', 'Ibu Calon', 50000, 'belum_bayar', 'belum_lengkap', 'proses', 'belum', '1234']);
$pesertaId = (int)$pdo->lastInsertId();
$created['peserta'][] = $pesertaId;

// Verify registration did NOT create master_siswa
$countAfterReg = (int)$pdo->query("SELECT COUNT(*) FROM master_siswa WHERE nisn = " . $pdo->quote($appNisn))->fetchColumn();
check('Applicant registration does NOT create master_siswa', $countAfterReg === 0);

// Unauthorized guru denied
$unauthList = api('guru', 'GET', '/ppdb/applicants');
check('Unauthorized user denied on /api/v1/ppdb/applicants -> 403', $unauthList['code'] === 403, 'HTTP ' . $unauthList['code']);

$unauthPromote = api('guru', 'POST', '/ppdb/promotion/execute', ['peserta_id' => $pesertaId, 'id_kelas' => $classId, 'confirm_promotion' => true]);
check('Unauthorized user denied on promotion -> 403', $unauthPromote['code'] === 403, 'HTTP ' . $unauthPromote['code']);

// Bendahara verifies payment
$payRes = api('bendahara', 'POST', '/ppdb/payment/verify', ['peserta_id' => $pesertaId, 'aksi' => 'setuju']);
check('Authorized bendahara verifies payment -> 200', $payRes['code'] === 200, substr($payRes['body'], 0, 180));

// Penentu approves selection (lulus) -> MUST NOT create master_siswa
$selRes = api('penentu', 'POST', '/ppdb/selection/decide', ['peserta_id' => $pesertaId, 'status_kelulusan' => 'lulus', 'catatan_seleksi' => 'Lulus seleksi']);
check('Authorized penentu approves selection (lulus) -> stage menunggu_daftar_ulang',
    $selRes['code'] === 200 && ($selRes['json']['data']['stage'] ?? '') === 'menunggu_daftar_ulang',
    substr($selRes['body'], 0, 200)
);
$countAfterLulus = (int)$pdo->query("SELECT COUNT(*) FROM master_siswa WHERE nisn = " . $pdo->quote($appNisn))->fetchColumn();
check('Selection status LULUS does NOT automatically create master_siswa', $countAfterLulus === 0);

// Promotion BEFORE Daftar Ulang MUST be blocked (409 DAFTAR_ULANG_REQUIRED)
$promoBeforeDu = api('sekretaris', 'POST', '/ppdb/promotion/execute', ['peserta_id' => $pesertaId, 'id_kelas' => $classId, 'confirm_promotion' => true]);
check('Promotion BLOCKED before Daftar Ulang verified -> 409 DAFTAR_ULANG_REQUIRED',
    $promoBeforeDu['code'] === 409 && ($promoBeforeDu['json']['code'] ?? '') === 'DAFTAR_ULANG_REQUIRED',
    substr($promoBeforeDu['body'], 0, 200)
);

// Verify Daftar Ulang -> stage becomes siap_promosi
$duRes = api('sekretaris', 'POST', '/ppdb/daftar-ulang/verify', ['peserta_id' => $pesertaId, 'status_daftar_ulang' => 'selesai', 'catatan' => 'Berkas asli cocok']);
check('Daftar Ulang verified -> stage siap_promosi',
    $duRes['code'] === 200 && ($duRes['json']['data']['stage'] ?? '') === 'siap_promosi',
    substr($duRes['body'], 0, 200)
);

// Promotion WITHOUT explicit confirmation MUST be blocked (422 CONFIRMATION_REQUIRED)
$promoNoConfirm = api('sekretaris', 'POST', '/ppdb/promotion/execute', ['peserta_id' => $pesertaId, 'id_kelas' => $classId, 'confirm_promotion' => false]);
check('Promotion BLOCKED without explicit confirmation -> 422 CONFIRMATION_REQUIRED',
    $promoNoConfirm['code'] === 422 && ($promoNoConfirm['json']['code'] ?? '') === 'CONFIRMATION_REQUIRED',
    substr($promoNoConfirm['body'], 0, 200)
);

// Promotion Preview passes all checks
$prevRes = api('sekretaris', 'GET', '/ppdb/promotion/preview?peserta_id=' . $pesertaId);
check('Promotion preview reports eligible=true and no duplicates',
    $prevRes['code'] === 200 && ($prevRes['json']['data']['eligible'] ?? false) === true && ($prevRes['json']['data']['duplicate_check']['has_blocking_duplicate'] ?? true) === false
);

// Execute Authorized Final Promotion
$promoRes = api('sekretaris', 'POST', '/ppdb/promotion/execute', [
    'peserta_id' => $pesertaId, 'id_kelas' => $classId, 'confirm_promotion' => true, 'catatan' => 'Konfirmasi final operator',
]);
$promotedStudentId = (int)($promoRes['json']['data']['id_siswa'] ?? 0);
if ($promotedStudentId > 0) $created['student'][] = $promotedStudentId;
check('Authorized final promotion succeeds -> 201 and creates master_siswa', $promoRes['code'] === 201 && $promotedStudentId > 0, substr($promoRes['body'], 0, 220));

// Verify zero re-entry & traceability
$stRow = $pdo->query("SELECT * FROM master_siswa WHERE id_siswa=$promotedStudentId")->fetch(PDO::FETCH_ASSOC);
$psRow = $pdo->query("SELECT * FROM master_siswa_profil_standar WHERE id_siswa=$promotedStudentId")->fetch(PDO::FETCH_ASSOC);
$biRow = $pdo->query("SELECT * FROM buku_induk WHERE id_siswa=$promotedStudentId")->fetch(PDO::FETCH_ASSOC);
$ksRow = $pdo->query("SELECT * FROM kelas_siswa WHERE id_siswa=$promotedStudentId")->fetch(PDO::FETCH_ASSOC);
$histCount = (int)$pdo->query("SELECT COUNT(*) FROM ppdb_promotion_history WHERE peserta_id=$pesertaId AND action='promotion_executed'")->fetchColumn();
$auditCount = (int)$pdo->query("SELECT COUNT(*) FROM audit_logs WHERE id_log > $auditStartId AND action='ppdb_matriculation' AND target_id=" . $pdo->quote((string)$pesertaId))->fetchColumn();

check('Promoted student carries verified data + PPDB traceability + buku_induk + kelas_siswa',
    $stRow && $stRow['nama'] === $marker . ' Calon Siswa' &&
    $psRow && (int)$psRow['ppdb_peserta_id'] === $pesertaId && $psRow['no_kk'] === '3202020101090001' && $psRow['dusun'] === 'Dusun Kamboja' &&
    $biRow && $ksRow && (int)$ksRow['id_kelas'] === $classId
);
check('Immutable promotion history & audit_logs recorded', $histCount === 1 && $auditCount >= 1, "history=$histCount audit=$auditCount");

// Second promotion attempt MUST be blocked (no duplicate)
$promoAgain = api('sekretaris', 'POST', '/ppdb/promotion/execute', ['peserta_id' => $pesertaId, 'id_kelas' => $classId, 'confirm_promotion' => true]);
check('Second promotion on same applicant BLOCKED -> 409 ALREADY_PROMOTED',
    $promoAgain['code'] === 409 && ($promoAgain['json']['code'] ?? '') === 'ALREADY_PROMOTED',
    substr($promoAgain['body'], 0, 200)
);

// Duplicate NISN protection test (new applicant sharing NISN with existing student)
$pdo->prepare('INSERT INTO ppdb_peserta (no_peserta,gelombang_id,jalur_id,nisn,nik,nama_lengkap,jenis_kelamin,no_hp,biaya_daftar,status_bayar,status_berkas,status_kelulusan,status_daftar_ulang,auth_pin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
    ->execute([$marker . '-DUP', $waveId, $jalurId, $appNisn, '3202020000000099', $marker . ' Duplikat', 'P', '081299990002', 0, 'gratis', 'lengkap', 'lulus', 'selesai', '4321']);
$dupPesertaId = (int)$pdo->lastInsertId();
$created['peserta'][] = $dupPesertaId;

$dupPromo = api('sekretaris', 'POST', '/ppdb/promotion/execute', ['peserta_id' => $dupPesertaId, 'id_kelas' => $classId, 'confirm_promotion' => true]);
check('Duplicate NISN applicant BLOCKED during promotion -> 409 DUPLICATE_STUDENT',
    $dupPromo['code'] === 409 && ($dupPromo['json']['code'] ?? '') === 'DUPLICATE_STUDENT',
    substr($dupPromo['body'], 0, 220)
);

echo $fails === 0 ? "\nALL CHECKS PASSED!\n" : "\nFAILED CHECKS: $fails\n";
exit($fails === 0 ? 0 : 1);
