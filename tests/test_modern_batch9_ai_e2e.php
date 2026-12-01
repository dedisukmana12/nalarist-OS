<?php
/**
 * Batch 9 AI Suite, Knowledge Base & Zero-Trust Role Co-Pilot regression.
 * Run: php tests/test_modern_batch9_ai_e2e.php
 */
defined('BASEPATH') || define('BASEPATH', '/var/www/nos/system/');
defined('FCPATH') || define('FCPATH', '/var/www/nos/');
defined('APPPATH') || define('APPPATH', '/var/www/nos/application/');
defined('NOS_TENANT_CODE') || define('NOS_TENANT_CODE', 'demo');

$domain = 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$marker = 'B9' . strtoupper(bin2hex(random_bytes(3)));
$tp = (int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt = (int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$fails = 0; $cookies = []; $tokens = [];
$created = ['user' => [], 'guru' => [], 'jabatan' => [], 'class' => [], 'mapel' => [], 'tp' => [], 'project' => [], 'media' => [], 'materi' => [], 'bank' => [], 'doc' => [], 'session' => [], 'payroll' => [], 'bk' => [], 'file' => []];

function requestB9(string $role, string $method, string $path, ?array $body = null, ?string $upload = null): array
{
    global $domain, $cookies, $tokens;
    $headers = [];
    if ($body !== null || $upload !== null) $headers[] = 'X-CSRF-TOKEN: ' . ($tokens[$role] ?? '');
    $ch = curl_init('https://' . $domain . $path);
    $options = [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role],
        CURLOPT_CUSTOMREQUEST => $method, CURLOPT_TIMEOUT => 180];
    if ($upload !== null) {
        $fields = [];
        foreach (($body ?? []) as $key => $value) $fields[$key] = (string)$value;
        $fields['kba_file'] = new CURLFile($upload, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', basename($upload));
        $options[CURLOPT_POSTFIELDS] = $fields;
        $headers[] = 'Accept: application/json';
    } elseif ($body !== null) {
        $options[CURLOPT_POSTFIELDS] = json_encode($body);
        $headers[] = 'Content-Type: application/json'; $headers[] = 'Accept: application/json';
    }
    $options[CURLOPT_HTTPHEADER] = $headers; curl_setopt_array($ch, $options); $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $headerSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE); $type = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE); curl_close($ch);
    $text = substr((string)$response, $headerSize); $json = json_decode($text, true); if (isset($json['meta']['csrf_token'])) $tokens[$role] = $json['meta']['csrf_token'];
    return ['code' => $status, 'body' => $text, 'json' => $json, 'type' => $type];
}
function apiB9(string $role, string $method, string $path, ?array $body = null, ?string $upload = null): array { return requestB9($role, $method, '/api/v1' . $path, $body, $upload); }
function checkB9(string $name, bool $ok, string $detail = ''): void
{
    global $fails; echo ($ok ? '  [PASS] ' : '  [FAIL] ') . $name . ($detail !== '' ? " — $detail" : '') . "\n"; if (!$ok) $fails++;
}
function loginB9(string $role, string $identity, string $password): void
{
    global $domain, $cookies, $tokens; $cookies[$role] = sys_get_temp_dir() . '/nos_b9_' . $role . '_' . getmypid() . '.txt'; $tokens[$role] = '';
    $auth = requestB9($role, 'GET', '/auth'); preg_match('/name="csrf_token"\s+value="([^"]+)"/', $auth['body'], $m); $tokens[$role] = $m[1] ?? '';
    $ch = curl_init('https://' . $domain . '/auth/cek_login'); curl_setopt_array($ch, [CURLOPT_RESOLVE => [$domain . ':443:127.0.0.1'], CURLOPT_SSL_VERIFYPEER => false, CURLOPT_SSL_VERIFYHOST => false, CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $cookies[$role], CURLOPT_COOKIEFILE => $cookies[$role], CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['identity' => $identity, 'password' => $password, 'csrf_token' => $tokens[$role]])]); curl_exec($ch); curl_close($ch);
    checkB9("$role login/bootstrap -> 200", apiB9($role, 'GET', '/bootstrap')['code'] === 200);
}
function seedUserB9(string $suffix, string $group): array
{
    global $pdo, $marker, $created; $identity = strtolower($marker . '_' . $suffix); $password = bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users (ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES (?,?,?,?,?,1,?,?,?)')->execute(['127.0.0.1', $identity, password_hash($password, PASSWORD_DEFAULT), $identity . '@example.invalid', time(), 'Batch9', $suffix, '081234567899']);
    $userId = (int)$pdo->lastInsertId(); $created['user'][] = $userId; $groupId = (int)$pdo->query('SELECT id FROM groups WHERE name=' . $pdo->quote($group))->fetchColumn(); $pdo->prepare('INSERT INTO users_groups (user_id,group_id) VALUES (?,?)')->execute([$userId, $groupId]); return [$identity, $password, $userId];
}
function seedMapelB9(string $suffix): array
{
    global $pdo, $marker, $created; $pdo->prepare('INSERT INTO master_mapel (nama_mapel,kode,kelompok,bobot_p,bobot_k,jenjang,urutan,status,deletable) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$marker . ' ' . $suffix, $marker . $suffix, 'A', 0, 0, 0, 1, 1, 0]); $id = (int)$pdo->lastInsertId(); $created['mapel'][] = $id; return [$id, $marker . ' ' . $suffix];
}
function seedClassB9(string $suffix, int $level): int
{
    global $pdo, $marker, $created, $tp, $smt; $name = substr($marker . $suffix, 0, 30); $pdo->prepare('INSERT INTO master_kelas (id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES (?,?,?,?,?,?,?)')->execute([$tp, $smt, $name, $name, $level, null, '1']); $id = (int)$pdo->lastInsertId(); $created['class'][] = $id; return $id;
}
function seedGuruB9(string $suffix, int $classId, int $mapelId, string $mapelName): array
{
    global $pdo, $marker, $created, $tp, $smt; [$identity, $password, $userId] = seedUserB9($suffix, 'guru');
    $pdo->prepare('INSERT INTO master_guru (id_user,nip,nama_guru,username,no_hp,status_aktif) VALUES (?,?,?,?,?,?)')->execute([$userId, substr($marker . $suffix, 0, 30), $marker . ' ' . $suffix, $identity, '081234567890', '1']); $guruId = (int)$pdo->lastInsertId(); $created['guru'][] = $guruId;
    $id = bin2hex(random_bytes(16)); $mapelKelas = serialize([['id_mapel' => $mapelId, 'nama_mapel' => $mapelName, 'kelas_mapel' => [['kelas' => $classId]]]]); $pdo->prepare('INSERT INTO jabatan_guru (id_jabatan_guru,id_guru,id_jabatan,id_kelas,id_tp,id_smt,mapel_kelas) VALUES (?,?,?,?,?,?,?)')->execute([$id, $guruId, 5, $classId, $tp, $smt, $mapelKelas]); $created['jabatan'][] = $id;
    return [$identity, $password, $userId, $guruId];
}
function validZipEntryB9(string $bytes, string $entry): bool
{
    $tmp = tempnam(sys_get_temp_dir(), 'b9_zip_'); file_put_contents($tmp, $bytes); $zip = new ZipArchive(); $ok = $zip->open($tmp) === true && $zip->getFromName($entry) !== false; if ($ok) $zip->close(); @unlink($tmp); return $ok;
}

class B9MasterResult
{
    private $statement;
    public function __construct($statement) { $this->statement = $statement; }
    public function row() { return $this->statement->fetch(PDO::FETCH_OBJ); }
}
class B9MasterDb
{
    private $pdo;
    public $status = true;
    public $insertedLogIds = [];
    public function __construct(PDO $pdo) { $this->pdo = $pdo; }
    public function trans_begin() { $this->status = true; return $this->pdo->beginTransaction(); }
    public function trans_commit() { return $this->pdo->commit(); }
    public function trans_rollback() { if ($this->pdo->inTransaction()) return $this->pdo->rollBack(); return true; }
    public function trans_status() { return $this->status; }
    public function query($sql, $binds = []) { $statement = $this->pdo->prepare($sql); $statement->execute($binds); return new B9MasterResult($statement); }
    public function insert($table, $data) { $columns = array_keys($data); $sql = 'INSERT INTO ' . $table . ' (`' . implode('`,`', $columns) . '`) VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')'; $statement = $this->pdo->prepare($sql); $ok = $statement->execute(array_values($data)); if ($ok && $table === 'saas_ai_usage_logs') $this->insertedLogIds[] = (int)$this->pdo->lastInsertId(); return $ok; }
    public function insert_id() { return (int)$this->pdo->lastInsertId(); }
}

$masterPdo = new PDO('mysql:host=localhost;dbname=nos_saas_master', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$masterDb = new B9MasterDb($masterPdo);
$masterDeducted = 0;

$cleanup = static function () use (&$created, &$cookies, &$tokens, &$masterDeducted, $pdo, $masterPdo, $masterDb): void {
    foreach ($created['project'] as $id) { try { apiB9('admin', 'POST', '/ai/studio/proyek/delete', ['id' => $id]); } catch (Throwable $e) {} }
    foreach ($created['media'] as $id) { try { apiB9('admin', 'POST', '/ai/media/delete', ['id_media' => $id]); } catch (Throwable $e) {} }
    foreach ($created['doc'] as $id) { try { apiB9('admin', 'POST', '/ai/knowledge/docs/delete', ['id' => $id]); } catch (Throwable $e) {} }
    foreach ($created['session'] as $id) { try { apiB9('admin', 'POST', '/ai/chat/session', ['action' => 'delete', 'session_id' => $id]); } catch (Throwable $e) {} }
    foreach ($created['bank'] as $id) { $pdo->prepare('DELETE FROM cbt_soal WHERE bank_id=?')->execute([$id]); $pdo->prepare('DELETE FROM cbt_bank_soal WHERE id_bank=?')->execute([$id]); }
    foreach ($created['materi'] as $id) $pdo->prepare('DELETE FROM kelas_materi WHERE id_materi=?')->execute([$id]);
    foreach ($created['project'] as $id) { $pdo->prepare('DELETE FROM ai_studio_media WHERE id_proyek=?')->execute([$id]); $pdo->prepare('DELETE FROM ai_studio_proyek WHERE id=?')->execute([$id]); }
    foreach ($created['media'] as $id) $pdo->prepare('DELETE FROM ai_studio_media WHERE id=?')->execute([$id]);
    foreach ($created['doc'] as $id) $pdo->prepare('DELETE FROM ai_knowledge_docs WHERE id=?')->execute([$id]);
    foreach ($created['session'] as $id) $pdo->prepare('DELETE FROM ai_chat_sessions WHERE id=?')->execute([$id]);
    foreach ($created['payroll'] as $id) $pdo->prepare('DELETE FROM keu_payroll_slip WHERE id=?')->execute([$id]);
    foreach ($created['bk'] as $id) $pdo->prepare('DELETE FROM bk_konseling WHERE id=?')->execute([$id]);
    foreach ($created['tp'] as $id) $pdo->prepare('DELETE FROM rm_tp WHERE id=?')->execute([$id]);
    foreach ($created['user'] as $id) { $pdo->exec("DELETE FROM users_groups WHERE user_id=$id"); $pdo->exec("DELETE FROM log WHERE id_user=$id"); $pdo->exec("DELETE FROM users WHERE id=$id"); }
    foreach ($created['jabatan'] as $id) $pdo->prepare('DELETE FROM jabatan_guru WHERE id_jabatan_guru=?')->execute([$id]);
    foreach ($created['guru'] as $id) $pdo->prepare('DELETE FROM master_guru WHERE id_guru=?')->execute([$id]);
    foreach ($created['class'] as $id) $pdo->prepare('DELETE FROM master_kelas WHERE id_kelas=?')->execute([$id]);
    foreach ($created['mapel'] as $id) $pdo->prepare('DELETE FROM master_mapel WHERE id_mapel=?')->execute([$id]);
    foreach ($created['file'] as $file) if (is_file($file)) @unlink($file); foreach ($cookies as $cookie) if (is_file($cookie)) @unlink($cookie);
    if ($masterDeducted > 0) {
        $current = $masterPdo->query("SELECT ai_used_this_month,ai_quota_reset_ym FROM saas_tenants WHERE kode_tenant='demo'")->fetch(PDO::FETCH_ASSOC);
        if ($current && $current['ai_quota_reset_ym'] === date('Y-m')) {
            $masterPdo->prepare('UPDATE saas_tenants SET ai_used_this_month=GREATEST(0,ai_used_this_month-?) WHERE kode_tenant=?')->execute([$masterDeducted, 'demo']);
        }
    }
    foreach ($masterDb->insertedLogIds as $logId) $masterPdo->prepare('DELETE FROM saas_ai_usage_logs WHERE id=? AND kode_tenant=?')->execute([$logId, 'demo']);
};
register_shutdown_function($cleanup);

echo "== Batch 9 AI Suite & Zero-Trust Regression ==\n";
$cookies['anon'] = sys_get_temp_dir() . '/nos_b9_anon_' . getmypid() . '.txt'; $tokens['anon'] = '';
checkB9('Anonymous AI API -> 401', apiB9('anon', 'GET', '/ai/studio/overview')['code'] === 401);

// Deterministic provider normalization and chatCompletion alias.
require_once __DIR__ . '/../application/libraries/MantaAiClient.php';
class B9FakeMantaAiClient extends MantaAiClient
{
    public $response = '';
    public $lastPayload = [];
    public $lastUrl = '';
    public $lastKey = '';
    public function __construct() { $this->ci = null; $this->provider = 'custom'; $this->apiUrl = 'http://127.0.0.1/v1/chat/completions'; $this->apiKey = ''; $this->model = 'test-model'; $this->timeout = 180; }
    public function setCi($ci) { $this->ci = $ci; }
    protected function executeCurl(array $payload, bool $allowFallback = true, ?string $overrideUrl = null, ?string $overrideKey = null, ?int $overrideTimeout = null): string { $this->lastPayload = $payload; $this->lastUrl = $overrideUrl ?? $this->apiUrl; $this->lastKey = $overrideKey ?? $this->apiKey; return $this->response; }
}
class B9FakeSaasAi
{
    public function isManagedMode() { return true; }
    public function canUseAi() { return ['allowed' => true, 'message' => 'OK']; }
    public function reserve_credit($provider, $model, $credits) { return ['reservation_id' => 1, 'deducted' => 0]; }
    public function refund_credit($id) { return true; }
}
$fake = new B9FakeMantaAiClient(); $fake->response = json_encode(['choices' => [['message' => ['reply' => 'reply-provider']]]]);
$normalized = $fake->chat([['role' => 'user', 'content' => 'halo']]);
checkB9('AI reply variant normalized with ok=true', ($normalized['ok'] ?? false) && $normalized['reply'] === 'reply-provider' && $normalized['content'] === 'reply-provider');
$fake->response = json_encode(['choices' => [['message' => ['content' => 'content-provider']]]]);
$normalized = $fake->chatCompletion([['role' => 'user', 'content' => 'halo']], ['system_prompt' => 'Sistem']);
checkB9('AI content variant and chatCompletion alias normalized', ($normalized['ok'] ?? false) && $normalized['content'] === 'content-provider' && $normalized['reply'] === 'content-provider' && $fake->lastPayload['messages'][0]['role'] === 'system');
$fake->setCi((object)['saas_ai' => new B9FakeSaasAi()]);
$fake->response = json_encode(['choices' => [['message' => ['content' => 'ok']]]]);
$fake->testConnection(['api_url' => 'http://attacker.invalid/steal', 'api_key' => 'attacker-key', 'model' => 'evil']);
checkB9('Managed AI ignores caller URL/key overrides', $fake->lastUrl === 'http://127.0.0.1/v1/chat/completions' && $fake->lastKey === '');

// Real master-DB credit deduction with transaction wrapper.
require_once __DIR__ . '/../application/libraries/Saas_ai_service.php';
$reflection = new ReflectionClass('Saas_ai_service'); $saas = $reflection->newInstanceWithoutConstructor(); $property = $reflection->getProperty('master'); $property->setAccessible(true); $property->setValue($saas, $masterDb);
$usedBefore = (int)$masterPdo->query("SELECT ai_used_this_month FROM saas_tenants WHERE kode_tenant='demo'")->fetchColumn();
$logsBefore = (int)$masterPdo->query("SELECT COUNT(*) FROM saas_ai_usage_logs WHERE kode_tenant='demo'")->fetchColumn();
$saas->deduct_credit('test', 'batch9', 1); $masterDeducted++;
$saas->deduct_credit('test', 'batch9', 1); $masterDeducted++;
$usedAfter = (int)$masterPdo->query("SELECT ai_used_this_month FROM saas_tenants WHERE kode_tenant='demo'")->fetchColumn();
$logsAfter = (int)$masterPdo->query("SELECT COUNT(*) FROM saas_ai_usage_logs WHERE kode_tenant='demo'")->fetchColumn();
checkB9('Managed AI credits deducted in master database', $usedAfter === $usedBefore + 2, "used $usedBefore -> $usedAfter");
checkB9('AI usage logs persisted for each deduction', $logsAfter === $logsBefore + 2);
$reservation = $saas->reserve_credit('test', 'batch9-refund', 1);
$refunded = $saas->refund_credit($reservation['reservation_id']);
$usedAfterRefund = (int)$masterPdo->query("SELECT ai_used_this_month FROM saas_tenants WHERE kode_tenant='demo'")->fetchColumn();
checkB9('Failed inference reservation is refunded atomically', $refunded && $usedAfterRefund === $usedAfter);

// Fixtures and role matrix.
[$mapelA, $mapelNameA] = seedMapelB9('MapelA'); [$mapelB, $mapelNameB] = seedMapelB9('MapelB');
$classA = seedClassB9('A', 1); $classB = seedClassB9('B', 2);
$guruA = seedGuruB9('GuruA', $classA, $mapelA, $mapelNameA); $guruB = seedGuruB9('GuruB', $classB, $mapelB, $mapelNameB);
$unlinkedGuru = seedUserB9('guruUnlinked', 'guru');
$siswa = seedUserB9('siswa', 'siswa'); $parent = seedUserB9('ortu', 'orangtua');
foreach ([['admin', 'admin', 'admin123'], ['guruA', $guruA[0], $guruA[1]], ['guruB', $guruB[0], $guruB[1]], ['guruUnlinked', $unlinkedGuru[0], $unlinkedGuru[1]], ['siswa', $siswa[0], $siswa[1]], ['ortu', $parent[0], $parent[1]]] as [$role, $identity, $password]) loginB9($role, $identity, $password);
$bootA = apiB9('guruA', 'GET', '/bootstrap')['json']['data']['user']['permissions']['ai_studio'] ?? [];
checkB9('Guru can view AI but cannot manage global settings', !empty($bootA['view']) && empty($bootA['manage']));
$unlinkedOverview = apiB9('guruUnlinked', 'GET', '/ai/studio/overview');
checkB9('Unlinked guru cannot receive school-wide Studio statistics', $unlinkedOverview['code'] === 200 && (int)($unlinkedOverview['json']['data']['stats']['total_proyek'] ?? -1) === 0 && (int)($unlinkedOverview['json']['data']['stats']['total_media'] ?? -1) === 0);

// Safe context positive + sensitive leakage negative.
$pdo->prepare('INSERT INTO rm_tp (id_tp,id_smt,id_mapel,tingkat,fase,kode_tp,deskripsi_tp,kktp_nilai,urutan) VALUES (?,?,?,?,?,?,?,?,?)')->execute([$tp, $smt, $mapelA, '1', 'E', $marker . '-SAFE', 'TP aman untuk konteks guru', 75, 1]); $safeTpId = (int)$pdo->lastInsertId(); $created['tp'][] = $safeTpId;
$pdo->prepare('INSERT INTO keu_payroll_slip (bulan,id_pegawai,nama_pegawai,gaji_pokok,total_bersih,catatan) VALUES (?,?,?,?,?,?)')->execute([date('Y-m'), 0, $marker . '_PAYROLL_SECRET', 99999999, 99999999, 'rahasia']); $created['payroll'][] = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO bk_konseling (id_siswa,id_guru_bk,tanggal_konseling,topik_bahasan,is_rahasia) VALUES (?,?,?,?,?)')->execute([0, 0, date('Y-m-d'), $marker . '_BK_SECRET', 1]); $created['bk'][] = (int)$pdo->lastInsertId();
$context = apiB9('guruA', 'GET', '/ai/context');
checkB9('Zero-trust context includes assigned TP only', $context['code'] === 200 && strpos($context['body'], $marker . '-SAFE') !== false);
checkB9('Zero-trust context excludes payroll and confidential BK markers', strpos($context['body'], $marker . '_PAYROLL_SECRET') === false && strpos($context['body'], $marker . '_BK_SECRET') === false);

// Project pipeline and ownership.
$projectInput = ['judul_proyek' => $marker . ' Projek AI', 'id_mapel' => $mapelA, 'fase' => 'E', 'tingkat' => '1'];
$r = apiB9('guruA', 'POST', '/ai/studio/proyek', $projectInput); $projectId = (int)($r['json']['data']['id'] ?? 0); if ($projectId) $created['project'][] = $projectId;
checkB9('Guru creates own AI teaching project', $r['code'] === 200 && $projectId > 0, "HTTP {$r['code']}");
checkB9('Guru B cannot access Guru A project', apiB9('guruB', 'POST', '/ai/studio/proyek/derive-tp', ['id_proyek' => $projectId])['code'] === 403);
foreach ([['derive-tp', 'TP/ATP'], ['prota-promes', 'Prota/Promes'], ['modul-ajar', 'Modul DOCX'], ['lkpd', 'LKPD DOCX'], ['kisi-kisi', 'Kisi-kisi'], ['inject-cbt', 'Inject CBT']] as [$path, $label]) {
    $response = apiB9('guruA', 'POST', "/ai/studio/proyek/$path", ['id_proyek' => $projectId]);
    checkB9("Pipeline $label succeeds", $response['code'] === 200, "HTTP {$response['code']} " . substr($response['body'], 0, 300));
    if ($path === 'prota-promes') checkB9('Pilot 2 metode_atp field preserved', ($response['json']['data']['metode_atp'] ?? '') === 'konkret_ke_abstrak');
    if ($path === 'inject-cbt') checkB9('Pilot 2 bank_url field preserved', !empty($response['json']['data']['bank_url']));
    if ($path === 'modul-ajar' && !empty($response['json']['data']['id'])) $created['media'][] = (int)$response['json']['data']['id'];
    if ($path === 'lkpd' && !empty($response['json']['data']['id'])) $created['media'][] = (int)$response['json']['data']['id'];
    if ($path === 'inject-cbt' && !empty($response['json']['data']['id_bank'])) $created['bank'][] = (int)$response['json']['data']['id_bank'];
}
$bankId = $created['bank'][0] ?? 0;
checkB9('CBT injection creates bank and questions', $bankId > 0 && (int)$pdo->query("SELECT COUNT(*) FROM cbt_soal WHERE bank_id=$bankId")->fetchColumn() === 3);

// OOXML exports.
$modulMedia = $created['media'][0] ?? 0; $docx = apiB9('guruA', 'GET', "/ai/media/download?id_media=$modulMedia");
checkB9('Module DOCX is valid OOXML ZIP', $docx['code'] === 200 && strpos($docx['body'], 'PK') === 0 && validZipEntryB9($docx['body'], 'word/document.xml'));
$slide = apiB9('guruA', 'POST', '/ai/media/slide', ['topik' => $marker . ' Slide', 'id_mapel' => $mapelA, 'fase' => 'E', 'durasi' => '2 JP', 'gaya' => 'modern_emerald']);
$slideId = (int)($slide['json']['data']['id'] ?? 0); if ($slideId) $created['media'][] = $slideId;
checkB9('Slide PPTX generated with tenant-isolated path', $slide['code'] === 200 && $slideId > 0 && strpos($slide['json']['data']['file_url'] ?? '', '/ai_studio/tenants/demo/') !== false);
$pptx = apiB9('guruA', 'GET', "/ai/media/download?id_media=$slideId");
checkB9('Slide PPTX is valid OOXML ZIP', $pptx['code'] === 200 && strpos($pptx['body'], 'PK') === 0 && validZipEntryB9($pptx['body'], 'ppt/presentation.xml'));
checkB9('Guru B cannot download Guru A media', apiB9('guruB', 'GET', "/ai/media/download?id_media=$slideId")['code'] === 403);
$publish = apiB9('guruA', 'POST', '/ai/media/publish', ['id_media' => $slideId, 'judul_materi' => $marker . ' Materi', 'id_kelas' => (string)$classA]);
$materiId = (int)($publish['json']['data']['id_materi'] ?? 0); if ($materiId) $created['materi'][] = $materiId;
checkB9('Media publishes to assigned class only', $publish['code'] === 200 && $materiId > 0);
checkB9('Guru B cannot publish Guru A media to another class', apiB9('guruB', 'POST', '/ai/media/publish', ['id_media' => $slideId, 'judul_materi' => 'Forbidden', 'id_kelas' => (string)$classB])['code'] === 403);

// Chat session ownership.
$session = apiB9('guruA', 'POST', '/ai/chat/session', ['action' => 'create', 'title' => $marker . ' Chat', 'scope' => 'dinas', 'skill' => 'asisten_umum']);
$sessionId = (int)($session['json']['data']['session']['id'] ?? 0); if ($sessionId) $created['session'][] = $sessionId;
checkB9('Guru chat session created', $session['code'] === 200 && $sessionId > 0);
checkB9('Guru B cannot read Guru A chat session', apiB9('guruB', 'GET', "/ai/chat/messages?session_id=$sessionId")['code'] === 404);

// KBA DOCX ingestion and citation search.
require_once __DIR__ . '/../application/libraries/AiDocxExporter.php';
$exporter = new AiDocxExporter(); $docxPath = $exporter->generateTempDocx('KBA Batch 9', "# Regulasi Uji\n\n" . $marker . "_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.", ['school' => 'NOS']); $created['file'][] = $docxPath;
$upload = apiB9('admin', 'POST', '/ai/knowledge/docs/save', ['doc_code' => $marker . '-KBA', 'title' => $marker . ' KBA', 'scope' => 'umum', 'category' => 'regulasi', 'tags' => 'batch9'], $docxPath);
$docId = (int)($upload['json']['data']['id'] ?? 0); if ($docId) $created['doc'][] = $docId;
checkB9('KBA DOCX extracted and indexed', $upload['code'] === 201 && $docId > 0 && (int)($upload['json']['data']['chunk_count'] ?? 0) > 0, substr($upload['body'], 0, 300));
$search = apiB9('guruA', 'GET', '/ai/knowledge/search?q=' . urlencode($marker . '_KBA_PHRASE') . '&scope=umum&limit=5');
checkB9('KBA search returns relevant cited chunk', $search['code'] === 200 && strpos($search['body'], $marker . '_KBA_PHRASE') !== false && strpos($search['body'], $marker . '-KBA') !== false);
$dinasDoc = apiB9('admin', 'POST', '/ai/knowledge/docs/save', ['doc_code' => $marker . '-DINAS', 'title' => $marker . ' Dinas', 'scope' => 'dinas', 'category' => 'regulasi', 'content' => $marker . '_DINAS_PHRASE adalah dokumen scope dinas.']);
$dinasDocId = (int)($dinasDoc['json']['data']['id'] ?? 0); if ($dinasDocId) $created['doc'][] = $dinasDocId;
$umumSearch = apiB9('guruA', 'GET', '/ai/knowledge/search?q=' . urlencode($marker . '_DINAS_PHRASE') . '&scope=umum&limit=5');
$umumLeak = false; foreach (($umumSearch['json']['data']['chunks'] ?? []) as $chunk) if (strpos((string)($chunk['content'] ?? ''), $marker . '_DINAS_PHRASE') !== false) $umumLeak = true;
checkB9('Umum KBA scope never returns Dinas/Kemenag chunks', $umumSearch['code'] === 200 && ($umumSearch['json']['data']['scope'] ?? '') === 'umum' && !$umumLeak);

// Settings and deny-by-default roles.
$settings = apiB9('admin', 'GET', '/ai/settings');
checkB9('Admin can read quota and masked AI settings', $settings['code'] === 200 && isset($settings['json']['data']['quota'], $settings['json']['data']['masked_api_key']));
$configHashBefore = hash_file('sha256', __DIR__ . '/../application/config/ai_config.php');
$managedSave = apiB9('admin', 'POST', '/ai/settings/save', ['ai_provider' => 'custom', 'ai_api_url' => 'http://attacker.invalid', 'ai_api_key' => 'attacker-key', 'ai_model' => 'evil', 'ai_timeout' => 180]);
checkB9('Managed tenant cannot overwrite shared AI configuration', $managedSave['code'] === 403 && hash_file('sha256', __DIR__ . '/../application/config/ai_config.php') === $configHashBefore);
$dailyLimitBefore = (int)($settings['json']['data']['daily_limit_per_user'] ?? 40);
$dailyLimitTest = $dailyLimitBefore === 37 ? 38 : 37;
$managedLimitSave = apiB9('admin', 'POST', '/ai/settings/save', ['daily_limit_per_user' => $dailyLimitTest]);
$managedLimitSettings = apiB9('admin', 'GET', '/ai/settings');
checkB9('Managed tenant can update only its daily limit', $managedLimitSave['code'] === 200 && $managedLimitSettings['code'] === 200 && (int)($managedLimitSettings['json']['data']['daily_limit_per_user'] ?? -1) === $dailyLimitTest);
$managedLimitRestore = apiB9('admin', 'POST', '/ai/settings/save', ['daily_limit_per_user' => $dailyLimitBefore]);
checkB9('Managed tenant daily limit restored after test', $managedLimitRestore['code'] === 200);
foreach (['siswa', 'ortu'] as $role) {
    foreach ([['GET', '/ai/studio/overview', null], ['GET', '/ai/context', null], ['POST', '/ai/studio/proyek', $projectInput], ['POST', '/ai/chat/send', ['message' => 'forbidden']], ['GET', '/ai/settings', null], ['GET', '/ai/knowledge/docs', null]] as [$method, $path, $body]) {
        checkB9("$role denied $method $path -> 403", apiB9($role, $method, $path, $body)['code'] === 403);
    }
}
$source = '';
foreach (glob(__DIR__ . '/../frontend/src/features/ai-studio/*.tsx') as $file) $source .= file_get_contents($file);
checkB9('Classic AI escape links removed from SPA', !preg_match('#/(aistudio|aichat|aiknowledge|aigenerator|webprofile/copilot)#', $source));

@unlink($cookies['anon']); $cookies['anon'] = '';
echo $fails === 0 ? "\n== BATCH 9 AI E2E ALL PASSED (0 FAILED) ==\n" : "\n== $fails FAILED ==\n";
exit($fails === 0 ? 0 : 1);
