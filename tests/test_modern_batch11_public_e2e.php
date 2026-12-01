<?php
/**
 * Batch 11 public portal, PPDB, alumni, letter verification, and SaaS landing regression.
 * Run: php tests/test_modern_batch11_public_e2e.php
 */
$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$master = new PDO('mysql:host=localhost;dbname=' . ($env['NOS_MASTER_DB'] ?? 'nos_saas_master'), $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B11' . strtoupper(bin2hex(random_bytes(3)));
$startedAt = date('Y-m-d H:i:s');
$fails = 0;
$cookies = [];
$tokens = [];
$created = ['wave' => [], 'path' => [], 'participant' => [], 'files' => [], 'alumni' => [], 'otp' => [], 'reunion' => [], 'rsvp' => [], 'post' => [], 'like_post' => [], 'comment' => [], 'webpost' => [], 'surat' => [], 'lead' => [], 'upload' => []];

function requestB11(string $role, string $method, string $path, ?array $body = null, array $files = [], bool $csrf = true): array
{
    global $domain, $cookies, $tokens;
    if (!isset($cookies[$role])) $cookies[$role] = __DIR__ . '/.nos_b11_' . $role . '_' . getmypid() . '.txt';
    $headers = ['Accept: application/json'];
    if ($body !== null && !$files && $csrf) $headers[] = 'X-CSRF-TOKEN: ' . ($tokens[$role] ?? '');
    if ($files && $csrf) $headers[] = 'X-CSRF-TOKEN: ' . ($tokens[$role] ?? '');
    $ch = curl_init('https://' . $domain . $path);
    $options = [
        CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_TIMEOUT => 120,
    ];
    if ($body !== null) {
        if (strtoupper($method) === 'POST') $options[CURLOPT_POST] = true;
        if ($files) {
            $options[CURLOPT_POSTFIELDS] = array_merge($body, $files);
        } else {
            $options[CURLOPT_POSTFIELDS] = json_encode($body);
            $headers[] = 'Content-Type: application/json';
        }
    }
    $options[CURLOPT_HTTPHEADER] = $headers;
    curl_setopt_array($ch, $options);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);
    $headersRaw = substr((string)$response, 0, $headerSize);
    $text = substr((string)$response, $headerSize);
    $json = json_decode($text, true);
    if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $status, 'headers' => $headersRaw, 'body' => $text, 'json' => $json, 'type' => $type];
}

function apiB11(string $role, string $method, string $path, ?array $body = null, array $files = [], bool $csrf = true): array
{
    return requestB11($role, $method, '/api/v1' . $path, $body, $files, $csrf);
}

function checkB11(string $name, bool $ok, string $detail = ''): void
{
    global $fails;
    echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n";
    if (!$ok) $fails++;
}

$cleanup = static function () use (&$created, &$cookies, $pdo, $master, $startedAt): void {
    foreach ($created['upload'] as $file) if (is_file($file)) @unlink($file);
    foreach ($created['comment'] as $id) $pdo->prepare('DELETE FROM alumni_forum_komentar WHERE id=?')->execute([$id]);
    foreach ($created['like_post'] as $id) $pdo->prepare('DELETE FROM alumni_forum_likes WHERE id_post=?')->execute([$id]);
    foreach ($created['post'] as $id) $pdo->prepare('DELETE FROM alumni_forum_post WHERE id=?')->execute([$id]);
    foreach ($created['rsvp'] as $id) $pdo->prepare('DELETE FROM alumni_reuni_rsvp WHERE id=?')->execute([$id]);
    foreach ($created['reunion'] as $id) $pdo->prepare('DELETE FROM alumni_reuni WHERE id=?')->execute([$id]);
    foreach ($created['otp'] as $id) $pdo->prepare('DELETE FROM alumni_otp WHERE id=?')->execute([$id]);
    foreach ($created['alumni'] as $id) $pdo->prepare('DELETE FROM alumni_profil WHERE id=?')->execute([$id]);
    foreach ($created['files'] as $id) $pdo->prepare('DELETE FROM ppdb_berkas WHERE id=?')->execute([$id]);
    foreach ($created['participant'] as $id) {
        foreach ($pdo->query("SELECT path_file FROM ppdb_berkas WHERE peserta_id=$id")->fetchAll(PDO::FETCH_COLUMN) as $path) {
            $absolute = __DIR__ . '/../' . $path;
            if (is_file($absolute)) @unlink($absolute);
        }
        $payment = $pdo->query("SELECT bukti_bayar FROM ppdb_peserta WHERE id=$id")->fetchColumn();
        if ($payment && is_file(__DIR__ . '/../' . $payment)) @unlink(__DIR__ . '/../' . $payment);
        $pdo->prepare('DELETE FROM ppdb_berkas WHERE peserta_id=?')->execute([$id]);
        $pdo->prepare('DELETE FROM ppdb_peserta WHERE id=?')->execute([$id]);
    }
    foreach ($created['wave'] as $id) $pdo->prepare('DELETE FROM ppdb_gelombang WHERE id=?')->execute([$id]);
    foreach ($created['path'] as $id) $pdo->prepare('DELETE FROM ppdb_jalur WHERE id=?')->execute([$id]);
    foreach ($created['webpost'] as $id) $pdo->prepare('DELETE FROM web_posts WHERE id=?')->execute([$id]);
    foreach ($created['surat'] as $id) $pdo->prepare('DELETE FROM tu_surat WHERE id=?')->execute([$id]);
    foreach ($created['lead'] as $id) $master->prepare('DELETE FROM saas_leads WHERE id=?')->execute([$id]);
    $pdo->prepare('DELETE FROM public_rate_limit WHERE created_at >= ?')->execute([$startedAt]);
    $master->prepare('DELETE FROM saas_public_rate_limit WHERE created_at >= ?')->execute([$startedAt]);
    foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
};
register_shutdown_function($cleanup);

echo "== Batch 11 Public Portal & SaaS Regression ==\n";

// Public SPA shell and legacy redirects must work without Ion Auth.
$spa = requestB11('anon', 'GET', '/app/public/portal');
checkB11('Public SPA shell is accessible without login', $spa['code'] === 200 && strpos($spa['body'], 'id="root"') !== false, 'HTTP ' . $spa['code']);
$legacy = requestB11('anon', 'GET', '/portal');
checkB11('Legacy portal URL redirects to modern public SPA', $legacy['code'] === 302 && stripos($legacy['headers'], '/app/public/portal') !== false, $legacy['headers']);

// Seed public content and registration references.
$slug = strtolower($marker) . '-article';
$pdo->prepare('INSERT INTO web_posts (title,slug,category,summary,content,cover_drive_url,author_name,seo_title,seo_description,seo_keywords,views,is_published,published_at,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,0,1,NOW(),NOW(),NOW())')
    ->execute([$marker . ' Public Article', $slug, 'Berita', 'Ringkasan publik', '<p>Konten aman</p><script>alert(1)</script><img src="x" onerror="alert(1)"><a href="javascript:alert(1)">bad</a><strong>setelah</strong>', '', 'Humas', $marker . ' SEO', 'Deskripsi SEO', 'sekolah,portal']);
$webPostId = (int)$pdo->lastInsertId(); $created['webpost'][] = $webPostId;
$token = bin2hex(random_bytes(16));
$pdo->prepare('INSERT INTO tu_surat (jenis,nomor_surat,kode_klasifikasi,nomor_urut,tahun,tanggal_surat,pengirim_tujuan,perihal,ringkasan,sifat,status,file_lampiran_url,isi_surat_html,verify_token) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
    ->execute(['keluar', $marker . '/001', '421', 1, (int)date('Y'), date('Y-m-d'), 'Wali Murid', $marker . ' Verifikasi', 'Ringkasan', 'biasa', 'tercatat', 'uploads/secret.pdf', '<p>rahasia</p>', $token]);
$suratId = (int)$pdo->lastInsertId(); $created['surat'][] = $suratId;
$pdo->prepare('INSERT INTO ppdb_gelombang (nama,id_tp,tgl_mulai,tgl_selesai,tgl_pengumuman,kuota,biaya_daftar,keterangan,aktif) VALUES (?,?,?,?,?,?,?,?,1)')
    ->execute([$marker . ' Gelombang', 1, date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime('+30 days')), date('Y-m-d', strtotime('+40 days')), 100, 50000, 'Gelombang uji publik']);
$waveId = (int)$pdo->lastInsertId(); $created['wave'][] = $waveId;
$pdo->prepare('INSERT INTO ppdb_jalur (kode,nama,deskripsi,syarat_khusus,aktif) VALUES (?,?,?,?,1)')->execute([strtolower($marker) . '_jalur', $marker . ' Jalur', 'Jalur reguler', 'Berkas lengkap']);
$pathId = (int)$pdo->lastInsertId(); $created['path'][] = $pathId;
$pdo->prepare('INSERT INTO alumni_reuni (judul_reuni,skala,target_angkatan,tanggal_acara,waktu_acara,lokasi_tempat,biaya_kontribusi,deskripsi_acara,status_acara) VALUES (?,?,?,?,?,?,?,?,?)')
    ->execute([$marker . ' Reuni', 'akbar_semua', 'Semua', date('Y-m-d', strtotime('+14 days')), '08:00 - 12:00', 'Aula Sekolah', 25000, 'Reuni uji publik', 'dibuka']);
$reunionId = (int)$pdo->lastInsertId(); $created['reunion'][] = $reunionId;

// Portal article and XSS projection.
$portal = apiB11('anon', 'GET', '/public/portal');
checkB11('Public portal overview returns tenant content and CSRF', $portal['code'] === 200 && !empty($portal['json']['meta']['csrf_token']) && ($portal['json']['data']['school']['name'] ?? '') !== '');
$article = apiB11('anon', 'GET', '/public/portal/post/' . $slug);
$articleHtml = $article['json']['data']['post']['content_html'] ?? '';
checkB11('Portal article read sanitizes legacy rich content', $article['code'] === 200 && stripos($articleHtml, '<script') === false && stripos($articleHtml, 'onerror') === false && stripos($articleHtml, 'javascript:') === false && strpos($articleHtml, '<strong>setelah</strong>') !== false, $articleHtml);

// PPDB registration, PIN login, uploads, and selection announcement.
$ppdb = apiB11('ppdb', 'GET', '/public/ppdb/overview');
checkB11('PPDB overview exposes active wave and paths', $ppdb['code'] === 200 && (int)($ppdb['json']['data']['gelombang']['id'] ?? 0) === $waveId && count($ppdb['json']['data']['jalur'] ?? []) >= 1);
$noCsrf = apiB11('anon', 'POST', '/public/ppdb/register', ['nama_lengkap' => 'No CSRF'], [], false);
checkB11('Public writes reject missing CSRF', $noCsrf['code'] === 403 && ($noCsrf['json']['code'] ?? '') === 'CSRF_MISMATCH');
$nisn = (string)random_int(1000000000, 9999999999);
$nik = (string)random_int(1000000000000000, 9999999999999999);
$register = apiB11('ppdb', 'POST', '/public/ppdb/register', [
    'website' => '', 'gelombang_id' => $waveId, 'jalur_id' => $pathId, 'nisn' => $nisn, 'nik' => $nik,
    'nama_lengkap' => $marker . ' Calon', 'jenis_kelamin' => 'P', 'tempat_lahir' => 'Bandung', 'tanggal_lahir' => '2010-01-02',
    'agama' => 'Islam', 'sekolah_asal' => 'MTs Negeri', 'no_hp' => '081234567891', 'email' => 'calon@example.invalid',
    'alamat_lengkap' => 'Jl. Aman No. 1', 'nama_ayah' => 'Ayah', 'nohp_ayah' => '081234567892', 'nama_ibu' => 'Ibu', 'nohp_ibu' => '081234567893',
]);
$participantId = (int)$pdo->query("SELECT id FROM ppdb_peserta WHERE nisn='$nisn'")->fetchColumn();
if ($participantId > 0) $created['participant'][] = $participantId;
$noPeserta = $register['json']['data']['no_peserta'] ?? '';
$pin = $register['json']['data']['auth_pin'] ?? '';
$storedPin = $participantId > 0 ? (string)$pdo->query("SELECT auth_pin FROM ppdb_peserta WHERE id=$participantId")->fetchColumn() : '';
checkB11('PPDB registration returns one-time credentials and stores PIN hash', $register['code'] === 201 && $noPeserta !== '' && preg_match('/^\d{6}$/', $pin) && strlen($storedPin) === 60 && $storedPin !== $pin);
$status = apiB11('ppdb', 'GET', '/public/ppdb/status');
$statusData = $status['json']['data'] ?? [];
checkB11('PPDB status masks personal data and omits PIN', $status['code'] === 200 && ($statusData['nik_masked'] ?? '') !== $nik && ($statusData['no_hp_masked'] ?? '') !== '081234567891' && !array_key_exists('auth_pin', $statusData) && !array_key_exists('nik', $statusData) && !array_key_exists('no_hp', $statusData));
apiB11('ppdb', 'POST', '/public/ppdb/logout', []);
checkB11('PPDB logout invalidates public session', apiB11('ppdb', 'GET', '/public/ppdb/status')['code'] === 401);
checkB11('PPDB login rejects wrong PIN', apiB11('ppdb', 'POST', '/public/ppdb/login', ['website' => '', 'no_peserta' => $noPeserta, 'auth_pin' => '000000'])['code'] === 401);
checkB11('PPDB login accepts correct PIN', apiB11('ppdb', 'POST', '/public/ppdb/login', ['website' => '', 'no_peserta' => $noPeserta, 'auth_pin' => $pin])['code'] === 200);

$badFile = tempnam(sys_get_temp_dir(), 'nos_b11_bad_'); file_put_contents($badFile, '<?php echo "unsafe";');
$invalidUpload = apiB11('ppdb', 'POST', '/public/ppdb/berkas', ['website' => '', 'jenis_berkas' => 'kartu_keluarga'], ['file_berkas' => new CURLFile($badFile, 'text/x-php', 'payload.php')]);
@unlink($badFile);
checkB11('PPDB upload rejects disallowed MIME and extension', $invalidUpload['code'] === 422);
$pdf = tempnam(sys_get_temp_dir(), 'nos_b11_'); file_put_contents($pdf, "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n");
$validUpload = apiB11('ppdb', 'POST', '/public/ppdb/berkas', ['website' => '', 'jenis_berkas' => 'kartu_keluarga'], ['file_berkas' => new CURLFile($pdf, 'application/pdf', 'ketua-keluarga.pdf')]);
@unlink($pdf);
$fileId = (int)($validUpload['json']['data']['id'] ?? 0); if ($fileId > 0) $created['files'][] = $fileId;
$fileRow = $fileId > 0 ? $pdo->query("SELECT path_file,nama_file FROM ppdb_berkas WHERE id=$fileId")->fetch(PDO::FETCH_ASSOC) : false;
if ($fileRow && isset($fileRow['path_file'])) $created['upload'][] = __DIR__ . '/../' . $fileRow['path_file'];
checkB11('PPDB upload stores valid PDF in isolated random path', $validUpload['code'] === 201 && $fileRow && strpos($fileRow['path_file'], 'tenants/demo/ppdb/berkas/') !== false && strpos($fileRow['path_file'], 'ketua-keluarga') === false, $validUpload['body']);
$png = tempnam(sys_get_temp_dir(), 'nos_b11_png_'); file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
$payment = apiB11('ppdb', 'POST', '/public/ppdb/bukti-bayar', ['website' => '', 'metode_id' => 1], ['bukti_bayar' => new CURLFile($png, 'image/png', 'payment.png')]);
@unlink($png);
$paymentPath = $participantId > 0 ? (string)$pdo->query("SELECT bukti_bayar FROM ppdb_peserta WHERE id=$participantId")->fetchColumn() : '';
if ($paymentPath !== '') $created['upload'][] = __DIR__ . '/../' . $paymentPath;
checkB11('PPDB payment proof upload updates verification status', $payment['code'] === 201 && $paymentPath !== '' && (string)$pdo->query("SELECT status_bayar FROM ppdb_peserta WHERE id=$participantId")->fetchColumn() === 'menunggu_verifikasi', $payment['body']);
$pdo->prepare('UPDATE ppdb_peserta SET status_kelulusan=?,nilai_tes=?,catatan_seleksi=? WHERE id=?')->execute(['lulus', 88.5, $marker . ' Lulus seleksi', $participantId]);
$announcement = apiB11('ppdb', 'GET', '/public/ppdb/status');
checkB11('PPDB portal exposes selection announcement after committee update', ($announcement['json']['data']['status_kelulusan'] ?? '') === 'lulus' && (float)($announcement['json']['data']['nilai_tes'] ?? 0) === 88.5);

// Alumni directory, OTP, moderation, and RSVP.
$alumni = apiB11('alumni', 'GET', '/public/alumni/overview');
checkB11('Alumni overview is public and masks directory contacts', $alumni['code'] === 200 && strpos($alumni['body'], 'no_hp') === false, substr($alumni['body'], 0, 300));
$phone = '628123456789' . random_int(10, 99);
$otpRequest = apiB11('alumni', 'POST', '/public/alumni/request-otp', ['website' => '', 'no_hp' => $phone, 'nama' => $marker . ' Alumni', 'tahun_lulus' => '2020']);
$otpId = (int)$pdo->query("SELECT id FROM alumni_otp WHERE no_hp='$phone' ORDER BY id DESC LIMIT 1")->fetchColumn(); if ($otpId > 0) $created['otp'][] = $otpId;
$otpHash = $otpId > 0 ? (string)$pdo->query("SELECT otp_code FROM alumni_otp WHERE id=$otpId")->fetchColumn() : '';
checkB11('Alumni OTP request stores hash and never returns OTP', $otpRequest['code'] === 200 && $otpId > 0 && strlen($otpHash) === 64 && !isset($otpRequest['json']['data']['otp']) && !isset($otpRequest['json']['data']['otp_debug']));
$knownOtp = '654321';
$pdo->prepare('UPDATE alumni_otp SET otp_code=?,expired_at=?,is_used=0 WHERE id=?')->execute([hash('sha256', $knownOtp), date('Y-m-d H:i:s', time() + 300), $otpId]);
checkB11('Alumni OTP verification rejects wrong code', apiB11('alumni', 'POST', '/public/alumni/verify-otp', ['website' => '', 'no_hp' => $phone, 'otp_code' => '000000', 'nama' => $marker . ' Alumni', 'tahun_lulus' => '2020'])['code'] === 401);
$verify = apiB11('alumni', 'POST', '/public/alumni/verify-otp', ['website' => '', 'no_hp' => $phone, 'otp_code' => $knownOtp, 'nama' => $marker . ' Alumni', 'tahun_lulus' => '2020']);
$alumniId = (int)$pdo->query("SELECT id FROM alumni_profil WHERE no_hp='$phone'")->fetchColumn(); if ($alumniId > 0) $created['alumni'][] = $alumniId;
checkB11('Alumni OTP verification creates session and masked profile', $verify['code'] === 200 && $alumniId > 0 && ($verify['json']['data']['profile']['no_hp_masked'] ?? '') !== $phone && strpos($verify['body'], $phone) === false);
checkB11('Anonymous users cannot post to alumni forum', apiB11('anon', 'POST', '/public/alumni/forum/post', ['website' => '', 'judul' => 'Forbidden', 'isi_konten' => 'Forbidden', 'kategori' => 'kabar_alumni'])['code'] === 401);
$forumPost = apiB11('alumni', 'POST', '/public/alumni/forum/post', ['website' => '', 'judul' => $marker . ' Forum', 'isi_konten' => '<p>Isi aman</p><script>alert(1)</script>', 'kategori' => 'kabar_alumni']);
$forumPostId = (int)($forumPost['json']['data']['id'] ?? 0); if ($forumPostId > 0) $created['post'][] = $forumPostId;
$forumRow = $forumPostId > 0 ? $pdo->query("SELECT status,isi_konten FROM alumni_forum_post WHERE id=$forumPostId")->fetch(PDO::FETCH_ASSOC) : false;
checkB11('Alumni forum post is sanitized and pending moderation', $forumPost['code'] === 201 && $forumRow && $forumRow['status'] === 'pending' && stripos($forumRow['isi_konten'], '<script') === false);
$pdo->prepare('UPDATE alumni_forum_post SET status=? WHERE id=?')->execute(['approved', $forumPostId]);
$firstLike = apiB11('alumni', 'POST', '/public/alumni/forum/like', ['id_post' => $forumPostId]);
$secondLike = apiB11('alumni', 'POST', '/public/alumni/forum/like', ['id_post' => $forumPostId]);
$created['like_post'][] = $forumPostId;
$likeTotal = (int)$pdo->query("SELECT total_suka FROM alumni_forum_post WHERE id=$forumPostId")->fetchColumn();
checkB11('Alumni forum accepts first like', $firstLike['code'] === 200 && ($firstLike['json']['data']['total_suka'] ?? 0) === 1);
checkB11('Repeated like from same alumni does not increment counter', $secondLike['code'] === 200 && ($secondLike['json']['data']['idempotent'] ?? false) === true && $likeTotal === 1);
$approvedPostId = (int)$pdo->query('SELECT id FROM alumni_forum_post WHERE status="approved" ORDER BY id DESC LIMIT 1')->fetchColumn();
$comment = apiB11('alumni', 'POST', '/public/alumni/forum/comment', ['website' => '', 'id_post' => $approvedPostId, 'isi_komentar' => $marker . ' Komentar']);
$commentId = (int)($comment['json']['data']['id'] ?? 0); if ($commentId > 0) $created['comment'][] = $commentId;
checkB11('Alumni forum comment is pending moderation', $comment['code'] === 201 && $commentId > 0 && (string)$pdo->query("SELECT status FROM alumni_forum_komentar WHERE id=$commentId")->fetchColumn() === 'pending');
$rsvp = apiB11('alumni', 'POST', '/public/alumni/rsvp', ['website' => '', 'id_reuni' => $reunionId, 'nama_peserta' => $marker . ' Alumni', 'tahun_angkatan' => '2020', 'no_hp' => $phone, 'status_kehadiran' => 'hadir', 'jumlah_orang' => 2, 'pesan_kesan' => 'Sampai jumpa']);
$rsvpId = (int)($rsvp['json']['data']['id'] ?? 0); if ($rsvpId > 0) $created['rsvp'][] = $rsvpId;
checkB11('Alumni reunion RSVP is stored', $rsvp['code'] === 201 && $rsvpId > 0 && (int)$pdo->query("SELECT jumlah_orang FROM alumni_reuni_rsvp WHERE id=$rsvpId")->fetchColumn() === 2);

// Public letter verification.
$validSurat = apiB11('anon', 'GET', '/public/surat/verifikasi/' . $token);
$invalidSurat = apiB11('anon', 'GET', '/public/surat/verifikasi/invalid');
checkB11('Public letter verification returns safe valid payload', ($validSurat['json']['data']['valid'] ?? false) === true && ($validSurat['json']['data']['nomor_surat'] ?? '') !== '' && !array_key_exists('isi_surat_html', $validSurat['json']['data']) && !array_key_exists('file_lampiran_url', $validSurat['json']['data']));
checkB11('Public letter verification handles invalid code', ($invalidSurat['json']['data']['valid'] ?? true) === false);

// SaaS landing and master-DB lead capture.
$landing = apiB11('anon', 'GET', '/public/saas/landing');
checkB11('SaaS landing reads packages from master database', $landing['code'] === 200 && count($landing['json']['data']['packages'] ?? []) >= 1 && !empty($landing['json']['meta']['csrf_token']));
$leadNoCsrf = apiB11('anon', 'POST', '/public/saas/leads', ['nama_pic' => 'No CSRF', 'nama_sekolah' => 'Sekolah', 'no_wa' => '081234567890'], [], false);
checkB11('SaaS lead form rejects missing CSRF', $leadNoCsrf['code'] === 403 && ($leadNoCsrf['json']['code'] ?? '') === 'CSRF_MISMATCH');
$lead = apiB11('anon', 'POST', '/public/saas/leads', [
    'website' => '', 'nama_pic' => $marker . ' PIC', 'nama_sekolah' => '<b>' . $marker . ' Sekolah</b>', 'jabatan' => 'Kepala Sekolah',
    'jenjang' => 'SMA / MA', 'kabupaten_kota' => 'Bandung', 'rentang_siswa' => '301 - 600 siswa', 'no_wa' => '081234567890',
    'kebutuhan_utama' => 'Jadwalkan Demo Produk', 'paket_minat' => 'pro', 'butuh_custom_domain' => 1, 'ref' => 'batch11_test', 'catatan' => 'Demo otomatis',
]);
$leadId = (int)($lead['json']['data']['id'] ?? 0); if ($leadId > 0) $created['lead'][] = $leadId;
$leadRow = $leadId > 0 ? $master->query("SELECT nama_sekolah,jumlah_siswa,sumber_lead FROM saas_leads WHERE id=$leadId")->fetch(PDO::FETCH_ASSOC) : false;
checkB11('SaaS lead is sanitized and persisted in master DB', $lead['code'] === 201 && $leadRow && $leadRow['nama_sekolah'] === $marker . ' Sekolah' && (int)$leadRow['jumlah_siswa'] === 450 && $leadRow['sumber_lead'] === 'batch11_test');
$spam = apiB11('anon', 'POST', '/public/saas/leads', ['website' => 'spam-bot', 'nama_pic' => 'Bot', 'nama_sekolah' => 'Spam', 'no_wa' => '081234567890']);
checkB11('SaaS lead honeypot rejects spam', $spam['code'] === 422 && ($spam['json']['code'] ?? '') === 'SPAM_DETECTED');
apiB11('legacy', 'GET', '/public/portal');
$legacyWrite = requestB11('legacy', 'POST', '/ppdb/upload_berkas', ['peserta_id' => $participantId]);
checkB11('Insecure legacy public upload endpoint is retired', $legacyWrite['code'] === 410 && ($legacyWrite['json']['code'] ?? '') === 'LEGACY_ENDPOINT_DISABLED', 'HTTP ' . $legacyWrite['code'] . ' ' . $legacyWrite['headers']);

$source = '';
foreach (array_merge(glob(__DIR__ . '/../frontend/src/features/public/*.tsx') ?: [], glob(__DIR__ . '/../frontend/src/features/public/*.ts') ?: []) as $file) $source .= file_get_contents($file);
checkB11('No classic public escape links remain in modern SPA', !preg_match('~(?:href|to)=[\'\"`]/(?:portal|ppdb|alumni|persuratan|landing)(?:/|[\'\"`?#])~', $source));

echo $fails === 0 ? "\n== BATCH 11 PUBLIC E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
