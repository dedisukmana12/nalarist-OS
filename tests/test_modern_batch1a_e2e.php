<?php
/**
 * Batch 1A regression suite: BK, Kesiswaan, Perpustakaan, Sarpras, Humas, Mapel.
 * Run: php tests/test_modern_batch1a_e2e.php
 */
require_once __DIR__ . '/helpers/bk_audit_fixture.php';

$domainDemo = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B1A-' . strtoupper(bin2hex(random_bytes(6))) . '-' . getmypid();
$fails = 0;
$cookies = [];
$tokens = [];
$credentials = ['admin' => ['admin', 'admin123']];
$userIds = [];
$guruIds = [];
$jabatanIds = [];
$studentId = 0;
$ekstraId = 0;
$noteIds = [];
$prestasiIds = [];
$bookId = 0;
$sirkulasiIds = [];
$created = [];

function reqHost(string $host, string $cookieFile, string $method, string $path, array $opts = []): array {
    $ch = curl_init("https://$host$path");
    $headers = $opts['headers'] ?? [];
    $options = [
        CURLOPT_RESOLVE => ["$host:443:127.0.0.1"], CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_COOKIEJAR => $cookieFile, CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 30,
    ];
    if (isset($opts['json'])) {
        $options[CURLOPT_POSTFIELDS] = json_encode($opts['json']);
        $headers[] = 'Content-Type: application/json';
        $headers[] = 'Accept: application/json';
    } elseif (isset($opts['form'])) {
        $options[CURLOPT_POSTFIELDS] = http_build_query($opts['form']);
    }
    $options[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $error = curl_error($ch);
    curl_close($ch);
    if ($response === false) return ['code' => 0, 'body' => $error, 'json' => null];
    $body = substr($response, $headerSize);
    return ['code' => $status, 'body' => $body, 'json' => json_decode($body, true)];
}

function check(string $name, bool $ok, string $detail = ''): void {
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n";
    if (!$ok) $fails++;
}

function loginRole(string $role): void {
    global $domainDemo, $cookies, $tokens, $credentials;
    $cookie = sys_get_temp_dir() . '/nos_b1a_' . $role . '_' . getmypid() . '.txt';
    $cookies[$role] = $cookie;
    $auth = reqHost($domainDemo, $cookie, 'GET', '/auth');
    preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $match);
    if (empty($match[1])) preg_match('/csrf_token[^>]*value="([^"]+)"/', $auth['body'], $match);
    $login = reqHost($domainDemo, $cookie, 'POST', '/auth/cek_login', [
        'form' => ['identity' => $credentials[$role][0], 'password' => $credentials[$role][1], 'csrf_token' => $match[1] ?? ''],
    ]);
    check("$role credential POST -> 200", $login['code'] === 200, "HTTP {$login['code']}");
    $boot = reqHost($domainDemo, $cookie, 'GET', '/api/v1/bootstrap');
    $tokens[$role] = $boot['json']['meta']['csrf_token'] ?? '';
    check("$role login bootstrap -> 200", $boot['code'] === 200, "HTTP {$boot['code']}");
}

function api(string $role, string $method, string $path, ?array $body = null): array {
    global $domainDemo, $cookies, $tokens;
    $opts = [];
    if ($body !== null) {
        $opts['json'] = $body;
        $opts['headers'] = ['X-CSRF-TOKEN: ' . ($tokens[$role] ?? '')];
    }
    $response = reqHost($domainDemo, $cookies[$role], $method, '/api/v1' . $path, $opts);
    if (isset($response['json']['meta']['csrf_token'])) $tokens[$role] = $response['json']['meta']['csrf_token'];
    return $response;
}

function createRole(string $role, string $group, ?int $jabatan): void {
    global $pdo, $credentials, $userIds, $guruIds, $jabatanIds, $marker;
    $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name = ' . $pdo->quote($group))->fetchColumn();
    $username = 'b1a_' . $role . '_' . strtolower($marker);
    $password = bin2hex(random_bytes(16));
    $credentials[$role] = [$username, $password];
    $pdo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')
        ->execute(['127.0.0.1', $username, password_hash($password, PASSWORD_DEFAULT), $username . '@example.invalid', time(), 'Batch1A', strtoupper($role)]);
    $userId = (int)$pdo->lastInsertId();
    $userIds[$role] = $userId;
    $pdo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$userId, $groupId]);
    if ($jabatan !== null) {
        $pdo->prepare('INSERT INTO master_guru (id_user, nip, nama_guru, username, status_aktif) VALUES (?, ?, ?, ?, 1)')
            ->execute([$userId, substr($marker . $role, 0, 30), 'Guru Batch1A ' . $role, $username]);
        $guruId = (int)$pdo->lastInsertId();
        $guruIds[$role] = $guruId;
        $idTp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active = 1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
        $idSmt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active = 1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
        $jabatanKey = 'B1A' . substr($role . $marker, 0, 35);
        $pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru, id_guru, id_jabatan, id_tp, id_smt) VALUES (?, ?, ?, ?, ?)')
            ->execute([$jabatanKey, $guruId, $jabatan, $idTp, $idSmt]);
        $jabatanIds[$role] = $jabatanKey;
    }
}

$cleanup = static function () use (&$studentId, &$ekstraId, &$bookId, &$sirkulasiIds, &$noteIds, &$prestasiIds, &$created, &$userIds, &$guruIds, &$jabatanIds, &$cookies, &$marker, $pdo): void {
    bkAuditCleanup($pdo, $noteIds, array_values($userIds));
    foreach (['kesiswaan_osim', 'kesiswaan_layanan', 'kesiswaan_proker', 'kesiswaan_matsama', 'kesiswaan_ekskul_jurnal', 'kesiswaan_tppk', 'sarpras_peminjaman', 'sarpras_usulan', 'humas_proker', 'humas_publikasi'] as $table) {
        if (!empty($created[$table])) {
            $stmt = $pdo->prepare("DELETE FROM `$table` WHERE id = ?");
            foreach ($created[$table] as $id) $stmt->execute([(int)$id]);
        }
    }
    foreach ($prestasiIds as $id) $pdo->prepare('DELETE FROM bk_prestasi_siswa WHERE id = ?')->execute([$id]);
    foreach ($noteIds as $id) $pdo->prepare('DELETE FROM bk_konseling WHERE id = ?')->execute([$id]);
    foreach ($sirkulasiIds as $id) {
        $pdo->prepare('DELETE FROM wa_outbox WHERE ref_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM perpustakaan_sirkulasi WHERE id = ?')->execute([$id]);
    }
    $pdo->exec('DELETE FROM wa_outbox WHERE pesan LIKE ' . $pdo->quote($marker . '%'));
    $pdo->exec('DELETE FROM master_mapel WHERE nama_mapel LIKE ' . $pdo->quote($marker . '%'));
    if ($bookId > 0) $pdo->prepare('DELETE FROM perpustakaan_buku WHERE id = ?')->execute([$bookId]);
    if ($ekstraId > 0) $pdo->prepare('DELETE FROM kesiswaan_ekskul_jurnal WHERE id_ekstra = ?')->execute([$ekstraId]);
    if ($ekstraId > 0) $pdo->prepare('DELETE FROM master_ekstra WHERE id_ekstra = ?')->execute([$ekstraId]);
    if ($studentId > 0) {
        $pdo->prepare('DELETE FROM bk_prestasi_siswa WHERE id_siswa = ?')->execute([$studentId]);
        $pdo->prepare('DELETE FROM bk_konseling WHERE id_siswa = ?')->execute([$studentId]);
        $pdo->prepare('DELETE FROM kesiswaan_layanan WHERE id_siswa = ?')->execute([$studentId]);
        $pdo->prepare('DELETE FROM perpustakaan_sirkulasi WHERE id_siswa = ?')->execute([$studentId]);
        $pdo->prepare('DELETE FROM master_siswa WHERE id_siswa = ?')->execute([$studentId]);
    }
    foreach ($jabatanIds as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru = ?')->execute([$id]);
    foreach ($guruIds as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru = ?')->execute([$id]);
    foreach ($userIds as $id) {
        $pdo->prepare('DELETE FROM log WHERE id_user = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM users_groups WHERE user_id = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
    }
    foreach ($cookies as $file) @unlink($file);
};
register_shutdown_function($cleanup);

echo "== Batch 1A Modern SPA Regression ==\n";
$anonCookie = sys_get_temp_dir() . '/nos_b1a_anon_' . getmypid() . '.txt';
$cookies['anon'] = $anonCookie;
$tokens['anon'] = '';
$anon = api('anon', 'GET', '/bk/overview');
check('Anonymous BK overview -> 401', $anon['code'] === 401 && ($anon['json']['code'] ?? '') === 'UNAUTHENTICATED', "HTTP {$anon['code']} " . substr($anon['body'], 0, 120));

createRole('siswa', 'siswa', null);
createRole('guru', 'guru', 5);
createRole('ka_tu', 'guru', 6);
createRole('bk', 'bk', null);
loginRole('admin');
loginRole('siswa');
loginRole('guru');
loginRole('ka_tu');
loginRole('bk');

$nis = random_int(1000000000, 2147483647);
$pdo->prepare('INSERT INTO master_siswa (nisn, nis, nama, username, password, kelas_awal, nik, warga_negara, uid, hp) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$nis, 'E2E' . substr($marker, -8), 'Siswa Batch1A ' . $marker, strtolower($marker), 'not-a-login', $nis, substr($marker, 0, 30), 'Indonesia', strtolower($marker), '6281234567890']);
$studentId = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO master_ekstra (nama_ekstra, kode_ekstra) VALUES (?, ?)')->execute(['Ekskul Batch1A ' . $marker, 'B1A' . getmypid()]);
$ekstraId = (int)$pdo->lastInsertId();

// BK: prestasi CRUD, confidential delete audit, AI feature gate.
$bkOverview = api('admin', 'GET', '/bk/overview');
check('BK overview exposes prestasi and categories', $bkOverview['code'] === 200 && isset($bkOverview['json']['data']['prestasi_list'], $bkOverview['json']['data']['kategori_prestasi']));
check('BK overview omits parent phone fields', strpos($bkOverview['body'], 'nohp_ayah') === false && strpos($bkOverview['body'], 'nohp_ibu') === false);
$kategoriId = (int)($bkOverview['json']['data']['kategori_prestasi'][0]['id'] ?? 0);
$res = api('admin', 'POST', '/bk/prestasi/save', ['id_siswa' => $studentId, 'id_kategori' => $kategoriId, 'nama_prestasi' => $marker . ' Prestasi', 'bidang' => 'akademik_sains', 'tingkat' => 'Provinsi', 'peringkat' => 'Juara 1', 'tanggal_perolehan' => date('Y-m-d')]);
$prestasiId = (int)($res['json']['data']['id'] ?? 0);
$prestasiIds[] = $prestasiId;
check('BK create prestasi -> 201', $res['code'] === 201 && $prestasiId > 0, "HTTP {$res['code']}");
$res = api('admin', 'POST', '/bk/prestasi/save', ['id' => $prestasiId, 'id_siswa' => $studentId, 'id_kategori' => $kategoriId, 'nama_prestasi' => $marker . ' Prestasi Edited', 'bidang' => 'akademik_sains', 'tingkat' => 'Nasional', 'peringkat' => 'Finalis', 'tanggal_perolehan' => date('Y-m-d')]);
check('BK edit prestasi -> 200', $res['code'] === 200 && ($res['json']['data']['nama_prestasi'] ?? '') === $marker . ' Prestasi Edited');
$res = api('admin', 'POST', '/bk/prestasi/delete', ['id' => $prestasiId]);
check('BK delete prestasi -> 200', $res['code'] === 200);

$res = api('admin', 'POST', '/bk/catatan/save', ['id_siswa' => $studentId, 'topik_bahasan' => $marker . ' konseling', 'is_rahasia' => true]);
$noteId = (int)($res['json']['data']['id'] ?? 0);
$noteIds[] = $noteId;
check('BK create counseling note -> 201', $res['code'] === 201 && $noteId > 0);
$res = api('guru', 'POST', '/bk/catatan/delete', ['id' => $noteId]);
check('General guru cannot delete BK note -> 403', $res['code'] === 403);
$res = api('admin', 'POST', '/bk/catatan/delete', ['id' => $noteId]);
check('Admin delete BK note -> 200', $res['code'] === 200);
$audit = (int)$pdo->query("SELECT COUNT(*) FROM bk_audit_log WHERE record_id = $noteId AND action = 'delete' AND source = 'api_v1'")->fetchColumn();
check('BK API delete is audited', $audit === 1, "rows=$audit");
$aiFeatures = api('admin', 'GET', '/bootstrap')['json']['data']['tenant']['features'] ?? [];
$res = api('admin', 'POST', '/bk/ai-advisor', ['kasus' => 'x', 'kategori' => 'pribadi']);
$expectedAi = ($aiFeatures['ai'] ?? true) === false ? 403 : 422;
check('BK AI advisor enforces feature flag and validation', $res['code'] === $expectedAi, "HTTP {$res['code']}, expected=$expectedAi");

// Kesiswaan: complete CRUD for OSIM, Layanan, Proker, MATSAMA, Jurnal, TPPK.
$lifecycles = [
    ['kesiswaan_osim', '/kesiswaan/osim/save', '/kesiswaan/osim/delete', ['jenis' => 'kegiatan', 'nama_kegiatan' => $marker . ' OSIM', 'tanggal' => date('Y-m-d')], ['nama_kegiatan' => $marker . ' OSIM Edit']],
    ['kesiswaan_layanan', '/kesiswaan/layanan/save', '/kesiswaan/layanan/delete', ['jenis_layanan' => 'pip', 'id_siswa' => $studentId, 'judul_keterangan' => $marker . ' Layanan'], ['judul_keterangan' => $marker . ' Layanan Edit']],
    ['kesiswaan_proker', '/kesiswaan/proker/save', '/kesiswaan/proker/delete', ['nama_program' => $marker . ' Proker', 'siklus' => 'semester'], ['nama_program' => $marker . ' Proker Edit']],
    ['kesiswaan_matsama', '/kesiswaan/matsama/save', '/kesiswaan/matsama/delete', ['materi' => $marker . ' MATSAMA', 'hari_ke' => 1], ['materi' => $marker . ' MATSAMA Edit']],
    ['kesiswaan_ekskul_jurnal', '/kesiswaan/jurnal/save', '/kesiswaan/jurnal/delete', ['id_ekstra' => $ekstraId, 'materi_latihan' => $marker . ' Jurnal'], ['materi_latihan' => $marker . ' Jurnal Edit']],
    ['kesiswaan_tppk', '/kesiswaan/tppk/save', '/kesiswaan/tppk/delete', ['ringkasan_rahasia' => $marker . ' TPPK', 'kategori_kekerasan' => 'perundungan'], ['ringkasan_rahasia' => $marker . ' TPPK Edit']],
];
foreach ($lifecycles as [$table, $savePath, $deletePath, $payload, $changes]) {
    $created[$table] = [];
    $res = api('admin', 'POST', $savePath, $payload);
    $id = (int)($res['json']['data']['id'] ?? 0);
    $created[$table][] = $id;
    check("Kesiswaan create $table -> 201", $res['code'] === 201 && $id > 0, "HTTP {$res['code']}");
    $res = api('admin', 'POST', $savePath, array_merge($payload, $changes, ['id' => $id]));
    check("Kesiswaan edit $table -> 200", $res['code'] === 200, "HTTP {$res['code']}");
    $res = api('siswa', 'POST', $deletePath, ['id' => $id]);
    check("Siswa denied delete $table -> 403", $res['code'] === 403, "HTTP {$res['code']}");
    $res = api('admin', 'POST', $deletePath, ['id' => $id]);
    check("Kesiswaan delete $table -> 200", $res['code'] === 200, "HTTP {$res['code']}");
}
$res = api('guru', 'POST', '/kesiswaan/tppk/save', ['ringkasan_rahasia' => $marker . ' denied']);
check('General guru denied sensitive TPPK write -> 403', $res['code'] === 403);
$res = api('bk', 'GET', '/kesiswaan/overview');
check('BK role can read Kesiswaan and sensitive TPPK tab -> 200', $res['code'] === 200 && ($res['json']['data']['can_view_sensitive'] ?? false) === true, "HTTP {$res['code']}");
$res = api('bk', 'POST', '/kesiswaan/osim/save', ['jenis' => 'kegiatan', 'nama_kegiatan' => $marker . ' Denied BK OSIM']);
check('BK role cannot manage general Kesiswaan records -> 403', $res['code'] === 403, "HTTP {$res['code']}");
$res = api('bk', 'POST', '/kesiswaan/tppk/save', ['ringkasan_rahasia' => $marker . ' BK TPPK']);
$bkTppkId = (int)($res['json']['data']['id'] ?? 0);
$created['kesiswaan_tppk'][] = $bkTppkId;
check('BK role can manage sensitive TPPK records -> 201', $res['code'] === 201 && $bkTppkId > 0, "HTTP {$res['code']}");
api('admin', 'POST', '/kesiswaan/tppk/delete', ['id' => $bkTppkId]);

// Sarpras and Humas CRUD with read/write role separation.
$lifecycles = [
    ['sarpras_peminjaman', '/sarpras/peminjaman/save', '/sarpras/peminjaman/delete', ['nama_fasilitas' => $marker . ' Aula', 'peminjam_nama' => 'Peminjam Test', 'keperluan' => 'Rapat Batch1A'], ['status' => 'dipinjam']],
    ['sarpras_usulan', '/sarpras/usulan/save', '/sarpras/usulan/delete', ['jenis' => 'pengadaan', 'nama_item' => $marker . ' Proyektor'], ['jenis' => 'penghapusan', 'status' => 'disetujui']],
    ['humas_proker', '/humas/proker/save', '/humas/proker/delete', ['nama_program' => $marker . ' Proker Humas'], ['status' => 'selesai', 'realisasi_persen' => 100]],
    ['humas_publikasi', '/humas/publikasi/save', '/humas/publikasi/delete', ['judul_konten' => $marker . ' Publikasi', 'kanal' => 'website'], ['status' => 'draft']],
];
foreach ($lifecycles as [$table, $savePath, $deletePath, $payload, $changes]) {
    $created[$table] = [];
    $res = api('admin', 'POST', $savePath, $payload);
    $id = (int)($res['json']['data']['id'] ?? 0);
    $created[$table][] = $id;
    check("Create $table -> 201", $res['code'] === 201 && $id > 0, "HTTP {$res['code']}");
    $res = api('admin', 'POST', $savePath, array_merge($payload, $changes, ['id' => $id]));
    check("Edit $table -> 200", $res['code'] === 200, "HTTP {$res['code']}");
    $res = api('siswa', 'POST', $deletePath, ['id' => $id]);
    check("Siswa denied delete $table -> 403", $res['code'] === 403, "HTTP {$res['code']}");
    $res = api('admin', 'POST', $deletePath, ['id' => $id]);
    check("Delete $table -> 200", $res['code'] === 200, "HTTP {$res['code']}");
}
$res = api('ka_tu', 'GET', '/humas/overview');
check('Jabatan 6 can read Humas -> 200', $res['code'] === 200, "HTTP {$res['code']}");
$res = api('ka_tu', 'POST', '/humas/proker/save', ['nama_program' => $marker . ' Denied Humas']);
check('Jabatan 6 cannot write Humas -> 403', $res['code'] === 403, "HTTP {$res['code']}");
$res = api('admin', 'POST', '/humas/publikasi/save', ['judul_konten' => $marker . ' Unsafe URL', 'tautan_url' => 'javascript:alert(1)']);
check('Humas publication rejects non-http URL -> 422', $res['code'] === 422, "HTTP {$res['code']}");
$res = api('ka_tu', 'POST', '/sarpras/peminjaman/save', ['nama_fasilitas' => $marker . ' Lab', 'peminjam_nama' => 'KA TU', 'keperluan' => 'Uji role']);
$pinjamId = (int)($res['json']['data']['id'] ?? 0);
$created['sarpras_peminjaman'][] = $pinjamId;
check('Jabatan 6 can manage Sarpras -> 201', $res['code'] === 201 && $pinjamId > 0, "HTTP {$res['code']}");
api('admin', 'POST', '/sarpras/peminjaman/delete', ['id' => $pinjamId]);

// Mapel update endpoint is admin-only.
$res = api('admin', 'POST', '/master/mapel/save', ['nama_mapel' => $marker . ' Mapel', 'kode' => 'B1A' . getmypid(), 'kelompok' => 'B']);
$mapelId = (int)($res['json']['data']['id_mapel'] ?? 0);
check('Create mapel -> 201', $res['code'] === 201 && $mapelId > 0);
$res = api('siswa', 'POST', '/master/mapel/update', ['id_mapel' => $mapelId, 'nama_mapel' => 'Denied', 'kode' => 'DENIED', 'kelompok' => 'A']);
check('Siswa denied mapel update -> 403', $res['code'] === 403);
$res = api('admin', 'POST', '/master/mapel/update', ['id_mapel' => $mapelId, 'nama_mapel' => $marker . ' Mapel Edit', 'kode' => 'B1A' . getmypid(), 'kelompok' => 'C']);
check('Admin update mapel -> 200', $res['code'] === 200);
$stored = $pdo->prepare('SELECT nama_mapel FROM master_mapel WHERE id_mapel = ?');
$stored->execute([$mapelId]);
check('Mapel update persisted', $stored->fetchColumn() === $marker . ' Mapel Edit');
api('admin', 'POST', '/master/mapel/delete', ['id_mapel' => $mapelId]);

// Perpustakaan: barcode search, queued WA, condition persistence, late fine.
$barcode = 'B1A-' . getmypid();
$res = api('admin', 'POST', '/perpustakaan/buku/save', ['judul' => $marker . ' Buku', 'pengarang' => 'QA Batch1A', 'barcode_buku' => $barcode, 'stok_total' => 2, 'stok_tersedia' => 2, 'format_buku' => 'fisik']);
$bookId = (int)($res['json']['data']['id'] ?? 0);
check('Create book -> 201', $res['code'] === 201 && $bookId > 0);
$res = api('admin', 'GET', '/perpustakaan/overview?search=' . urlencode($barcode));
check('Barcode search finds book', $res['code'] === 200 && (int)($res['json']['meta']['total'] ?? 0) === 1);
$res = api('bk', 'GET', '/perpustakaan/overview');
check('Read-only Perpustakaan role cannot see WA outbox contacts', $res['code'] === 200 && ($res['json']['data']['can_manage'] ?? true) === false && ($res['json']['data']['wa_outbox_list'] ?? null) === [], "HTTP {$res['code']}");
$res = api('siswa', 'POST', '/perpustakaan/pinjam', ['barcode_buku' => $barcode, 'id_siswa' => $studentId]);
check('Siswa denied library loan -> 403', $res['code'] === 403);
$res = api('admin', 'POST', '/perpustakaan/pinjam', ['barcode_buku' => $barcode, 'id_siswa' => $studentId, 'durasi' => 7]);
$sirkulasiId = (int)($res['json']['data']['sirkulasi_id'] ?? 0);
$sirkulasiIds[] = $sirkulasiId;
check('Create library loan -> 201', $res['code'] === 201 && $sirkulasiId > 0, "HTTP {$res['code']}");
$queuedLoan = (int)$pdo->query("SELECT COUNT(*) FROM wa_outbox WHERE ref_id = $sirkulasiId AND jenis = 'perpustakaan_pinjam'")->fetchColumn();
check('Loan notification queued in wa_outbox', $queuedLoan === 1, "rows=$queuedLoan");
$pdo->prepare('UPDATE perpustakaan_sirkulasi SET batas_kembali = ? WHERE id = ?')->execute([date('Y-m-d', strtotime('-3 days')), $sirkulasiId]);
$res = api('admin', 'POST', '/perpustakaan/kembali', ['sirkulasi_id' => $sirkulasiId, 'kondisi' => 'rusak_ringan']);
check('Return with condition -> 200', $res['code'] === 200, "HTTP {$res['code']}");
check('Late fine calculated at Rp 500/day', (int)($res['json']['data']['denda'] ?? 0) === 1500 && (int)($res['json']['data']['terlambat_hari'] ?? 0) === 3);
$stmt = $pdo->prepare('SELECT kondisi_kembali, denda FROM perpustakaan_sirkulasi WHERE id = ?');
$stmt->execute([$sirkulasiId]);
$returned = $stmt->fetch(PDO::FETCH_ASSOC);
check('Return condition and fine persisted', ($returned['kondisi_kembali'] ?? '') === 'rusak_ringan' && (int)$returned['denda'] === 1500);
$queuedReturn = (int)$pdo->query("SELECT COUNT(*) FROM wa_outbox WHERE ref_id = $sirkulasiId AND jenis = 'perpustakaan_kembali'")->fetchColumn();
check('Return notification queued in wa_outbox', $queuedReturn === 1, "rows=$queuedReturn");
api('admin', 'POST', '/perpustakaan/buku/delete', ['id' => $bookId]);

$cleanup();
$remainingNote = (int)$pdo->query("SELECT COUNT(*) FROM bk_konseling WHERE topik_bahasan LIKE " . $pdo->quote($marker . '%'))->fetchColumn();
$remainingUsers = 0;
foreach ($userIds as $id) $remainingUsers += (int)$pdo->query("SELECT COUNT(*) FROM users WHERE id = $id")->fetchColumn();
$remainingBooks = (int)$pdo->query('SELECT COUNT(*) FROM perpustakaan_buku WHERE judul LIKE ' . $pdo->quote($marker . '%'))->fetchColumn();
$remainingMapel = (int)$pdo->query('SELECT COUNT(*) FROM master_mapel WHERE nama_mapel LIKE ' . $pdo->quote($marker . '%'))->fetchColumn();
$remainingOutbox = 0;
foreach ($sirkulasiIds as $id) $remainingOutbox += (int)$pdo->query("SELECT COUNT(*) FROM wa_outbox WHERE ref_id = $id")->fetchColumn();
check('Cleanup removes Batch 1A fixtures', $remainingNote === 0 && $remainingUsers === 0 && $remainingBooks === 0 && $remainingMapel === 0 && $remainingOutbox === 0, "notes=$remainingNote,users=$remainingUsers,books=$remainingBooks,mapel=$remainingMapel,outbox=$remainingOutbox");
echo $fails === 0 ? "\n== BATCH 1A REGRESSION PASSED ==\n" : "\n== BATCH 1A REGRESSION FAILED: $fails ==\n";
exit($fails === 0 ? 0 : 1);
