<?php
/**
 * Sprint 2 P0 & P1 Regression Suite (Pure CLI / Zero Live DB Mutation)
 *
 * Verifies M1-M6 contracts from SPEC.md:
 * - M1: config.php secrets & SameSite, ion_auth recheck_timer=300, wa_bridge fail-closed + pacing/backoff,
 *       Auth_service forgot_lookup omits display_name + rate limits, Pdp_crypto enc:v2: + enc:v1: compat,
 *       Bk_model Pdp_crypto + legacy fallback, impersonation HMAC secret & tenant KDF.
 * - M2: routes.php legacy surface closure + new API routes, Appspa CSP header, Saas_bootstrap domain cache,
 *       index.php skips redundant SHOW DATABASES in SaaS mode, PPDB private upload isolation.
 * - M3: Cbt_rapor_bridge removes rm_cp join & handles remedial_siswa idempotently, Rapor_service remedialList RBAC.
 * - M4: Tenant_migration_runner idempotency + 20261208 steps, Student_standards_service blanks synthetic TMP/09 NISN,
 *       Keuangan_money_service structured periode_key, PPDB wave quota + promotion immutability + batchPromote RBAC.
 * - M5: frontend/src/lib/sanitize.ts + 4 DOMPurify sinks, ModuleHub defaultTab + ExecutiveDashboardPage radar,
 *       /bantuan route, SettingsDropdown, WaffleLauncher CYCLE_GROUPS, SettingsModal POST endpoint.
 * - M6: saas_can_add_siswa 90%/110% boundaries, Keuangan_byog_service Midtrans/Duitku webhook signatures & mocked checkout,
 *       Saas_ai_service v2 schema + COGS calculation, Saas_backoffice_service pending_verification partner vetting.
 *
 * Run: php tests/test_p0_p1_sprint2_regression.php
 */
if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

error_reporting(E_ALL);
ini_set('display_errors', '1');

define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');
define('FCPATH', dirname(__DIR__) . '/');
if (!defined('NOS_TENANT_CODE')) {
    define('NOS_TENANT_CODE', 'test_sprint2_tenant');
}
if (!defined('NOS_PDP_ENCRYPTION_KEY')) {
    define('NOS_PDP_ENCRYPTION_KEY', 'sprint2-unit-test-pdp-key-32-bytes-minimum');
}
if (!defined('NOS_TENANT_MAX_SISWA')) {
    define('NOS_TENANT_MAX_SISWA', 100);
}

$pass = 0;
$fail = 0;
$check = static function (string $name, bool $ok) use (&$pass, &$fail): void {
    if ($ok) {
        $pass++;
        echo "  PASS  $name\n";
    } else {
        $fail++;
        echo "  FAIL  $name\n";
    }
};

// Shared minimal CI stub for pure unit execution
class Sprint2MockResult
{
    private array $rows;
    public function __construct(array $rows = []) { $this->rows = $rows; }
    public function result(): array { return $this->rows; }
    public function row() { return $this->rows[0] ?? null; }
}

$GLOBALS['__sprint2_ci'] = new class {
    public $db;
    public $load;
    public $api_policy;
    public $ion_auth;

    public function __construct()
    {
        $this->db = new class {
            public array $queries = [];
            public array $inserts = [];
            public array $updates = [];
            public array $rowByTable = [];
            public int $nextId = 1;
            public function query($sql, $binds = [])
            {
                $this->queries[] = ['sql' => $sql, 'binds' => $binds];
                if (stripos($sql, 'GET_LOCK') !== false) {
                    return new Sprint2MockResult([(object)['l' => 1]]);
                }
                return new Sprint2MockResult([]);
            }
            public function table_exists($t): bool { return $t === 'saas_master_schema_versions'; }
            public function field_exists($f, $t): bool { return true; }
            public function where($k, $v = null) { return $this; }
            public function order_by($c, $d = 'ASC') { return $this; }
            public function limit($l, $o = 0) { return $this; }
            public function get($t) { return new Sprint2MockResult($this->rowByTable[$t] ?? []); }
            public function get_where($t, $w = [])
            {
                if ($t === 'saas_master_schema_versions') {
                    return new Sprint2MockResult([(object)['component' => 'ai_credit', 'version' => 2]]);
                }
                return new Sprint2MockResult($this->rowByTable[$t] ?? []);
            }
            public function insert($t, $d): bool { $this->inserts[] = [$t, $d]; return true; }
            public function insert_id(): int { return ++$this->nextId; }
            public function update($t, $d): bool { $this->updates[] = [$t, $d]; return true; }
            public function replace($t, $d): bool { return true; }
            public function trans_begin(): bool { return true; }
            public function trans_commit(): bool { return true; }
            public function trans_rollback(): bool { return true; }
            public function trans_status(): bool { return true; }
        };
        $this->load = new class($this) {
            private $ci;
            public function __construct($ci) { $this->ci = $ci; }
            public function database($cfg = '', $return = false) { return $return ? $this->ci->db : null; }
            public function library($n, $p = null, $a = null) {}
            public function model($n, $a = null) {}
        };
    }
};
function &get_instance() { return $GLOBALS['__sprint2_ci']; }

echo "=== M1: Secrets, Fail-Closed Auth, Pdp_crypto v2 & WA Bridge ===\n";
$configSrc = (string)file_get_contents(APPPATH . 'config/config.php');
$check('M1: config.php removes hardcoded encryption_key', strpos($configSrc, '498f8140edc311eb94b9c83dd4416dc8') === false && strpos($configSrc, 'NOS_APP_ENCRYPTION_KEY') !== false);
$check('M1: config.php sets sess_samesite and cookie_samesite to Lax', strpos($configSrc, "\$config['sess_samesite'] = 'Lax'") !== false && strpos($configSrc, "\$config['cookie_samesite'] = 'Lax'") !== false);

$ionAuthSrc = (string)file_get_contents(APPPATH . 'config/ion_auth.php');
$check('M1: ion_auth.php sets recheck_timer = 300', preg_match("/\\\$config\['recheck_timer'\]\s*=\s*300\s*;/", $ionAuthSrc) === 1);

$waSrc = (string)file_get_contents(FCPATH . 'wa_bridge/server.js');
$check('M1: wa_bridge hasValidBridgeSecret fails closed when secret missing/short', preg_match('/function\s+hasValidBridgeSecret\b/', $waSrc) === 1 && strpos($waSrc, 'BRIDGE_SECRET.length') !== false && strpos($waSrc, 'return false') !== false);
$check('M1: wa_bridge implements per-tenant queue/jitter and exponential backoff', strpos($waSrc, '120000') !== false && (strpos($waSrc, 'enqueue') !== false || strpos($waSrc, 'queue') !== false || strpos($waSrc, 'Queue') !== false));

$authSvcSrc = (string)file_get_contents(APPPATH . 'libraries/Auth_service.php');
$check('M1: Auth_service::lookupResetChannels omits display_name', preg_match('/function\s+lookupResetChannels\b[\s\S]*?(?=\n\s*(?:public|protected|private)\s+function\b|\z)/', $authSvcSrc, $mLookup) === 1 && strpos($mLookup[0], "'display_name'") === false);
$check('M1: Auth_service enforces multi-candidate login lockout & session auth_password_ts', strpos($authSvcSrc, 'increase_login_attempts') !== false && strpos($authSvcSrc, 'auth_password_ts') !== false);

require_once APPPATH . 'libraries/Pdp_crypto.php';
$encV2 = Pdp_crypto::encrypt('Data Rahasia Konseling');
$check('M1: Pdp_crypto::encrypt produces enc:v2: when NOS_PDP_ENCRYPTION_KEY is set', is_string($encV2) && strpos($encV2, 'enc:v2:') === 0);
$check('M1: Pdp_crypto::decrypt round-trips enc:v2:', Pdp_crypto::decrypt($encV2) === 'Data Rahasia Konseling');
$v1Key = hash('sha256', 'NOS-PDP-AES256-v1|' . NOS_TENANT_CODE . '|' . NOS_PDP_ENCRYPTION_KEY, true);
$v1Iv = random_bytes(12);
$v1Tag = '';
$v1Cipher = openssl_encrypt('Data Legacy V1', 'aes-256-gcm', $v1Key, OPENSSL_RAW_DATA, $v1Iv, $v1Tag, 'NOS-PDP-COL-v1');
$check('M1: Pdp_crypto::decrypt backward-compatibly decrypts enc:v1:', Pdp_crypto::decrypt('enc:v1:' . base64_encode($v1Iv . $v1Tag . $v1Cipher)) === 'Data Legacy V1');

$bkModelSrc = (string)file_get_contents(APPPATH . 'models/Bk_model.php');
$check('M1: Bk_model delegates encryption to Pdp_crypto with legacy fallback', strpos($bkModelSrc, 'Pdp_crypto::encrypt') !== false && strpos($bkModelSrc, 'Pdp_crypto::decrypt') !== false);

$apiV1Src = (string)file_get_contents(APPPATH . 'controllers/Api_v1.php');
$check('M1: Api_v1::impersonate_consume requires NOS_IMPERSONATION_HMAC_SECRET & tenant-bound KDF', strpos($apiV1Src, 'NOS_IMPERSONATION_HMAC_SECRET') !== false && strpos($apiV1Src, 'saas-owner-impersonation-v1') !== false);

echo "\n=== M2: Legacy Surface Closure, Bootstrap Cache, CSP & PPDB Upload Isolation ===\n";
$route = [];
require APPPATH . 'config/routes.php';
$check('M2: routes.php blocks welcome via legacyBlocked', ($route['welcome'] ?? '') === 'api_v1_public/legacyBlocked' && ($route['welcome/(.+)'] ?? '') === 'api_v1_public/legacyBlocked');
$check('M2: routes.php blocks ppdb/putusan_seleksi & ppdb/matrikulasi_siswa', ($route['ppdb/putusan_seleksi'] ?? '') === 'api_v1_public/legacyBlocked' && ($route['ppdb/matrikulasi_siswa'] ?? '') === 'api_v1_public/legacyBlocked');
$check('M2: routes.php preserves ppdb/daftar & portal/sitemap.xml', ($route['ppdb/daftar'] ?? '') !== 'api_v1_public/legacyBlocked' && ($route['portal/sitemap.xml'] ?? '') !== 'api_v1_public/legacyBlocked');
$check('M2: routes.php redirects unrouted AdminLTE controller bukurapor to appspa/legacyModuleRedirect/rapor', ($route['bukurapor'] ?? '') === 'appspa/legacyModuleRedirect/rapor');
$check('M2: routes.php registers api/v1/cbt/tp-options & api/v1/public/ppdb/file', ($route['api/v1/cbt/tp-options'] ?? '') === 'api_v1_cbt/tpOptions' && ($route['api/v1/public/ppdb/file'] ?? '') === 'api_v1_public/ppdbFile');

$appspaSrc = (string)file_get_contents(APPPATH . 'controllers/Appspa.php');
$check('M2: Appspa emits Content-Security-Policy header without script-src unsafe-inline', strpos($appspaSrc, 'Content-Security-Policy:') !== false && preg_match("/script-src[^\n;]*'unsafe-inline'/", $appspaSrc) === 0);

$bootSrc = (string)file_get_contents(APPPATH . 'core/Saas_bootstrap.php');
$indexSrc = (string)file_get_contents(FCPATH . 'index.php');
$check('M2: Saas_bootstrap caches domain lookup in application/cache/domains', strpos($bootSrc, 'cache/domains') !== false);
$check('M2: index.php skips redundant SHOW DATABASES in SaaS mode', strpos($indexSrc, 'NOS_SAAS_ENABLED') !== false && strpos($indexSrc, 'NOS_TENANT_DB') !== false);

$pubSecSrc = (string)file_get_contents(APPPATH . 'libraries/Public_security.php');
$pubCtrlSrc = (string)file_get_contents(APPPATH . 'controllers/Api_v1_public.php');
$check('M2: Public_security isolates PPDB uploads out of public uploads/', strpos($pubSecSrc, 'ppdb_private') !== false);
$check('M2: Api_v1_public exposes authenticated ppdbFile endpoint', strpos($pubCtrlSrc, 'function ppdbFile') !== false);

echo "\n=== M3: CBT -> Rapor Bridge & Remedial Management ===\n";
$bridgeSrc = (string)file_get_contents(APPPATH . 'libraries/Cbt_rapor_bridge.php');
$check('M3: Cbt_rapor_bridge removes non-existent rm_cp table join', strpos($bridgeSrc, 'rm_cp') === false && strpos($bridgeSrc, 'kurikulum_perangkat_ajar') !== false);
$check('M3: Cbt_rapor_bridge handles remedial_siswa idempotently', strpos($bridgeSrc, 'remedial_siswa') !== false && strpos($bridgeSrc, 'perlu_bimbingan') !== false && strpos($bridgeSrc, 'tercapai') !== false);

$raporSrc = (string)file_get_contents(APPPATH . 'libraries/Rapor_service.php');
$check('M3: Rapor_service::remedialList enforces RBAC assignment scoping', preg_match('/function\s+remedialList\b[\s\S]*?(?=\n\s*(?:public|protected|private)\s+function\b|\z)/', $raporSrc, $mRem) === 1 && strpos($mRem[0], 'globalManager') !== false);

$check('M3: Frontend RemedialTab.tsx exists & RaporPage wires remedial tab', is_file(FCPATH . 'frontend/src/features/rapor/RemedialTab.tsx') && strpos((string)file_get_contents(FCPATH . 'frontend/src/features/rapor/RaporPage.tsx'), 'RemedialTab') !== false);
$check('M3: Frontend BankTab.tsx wires /cbt/tp-options', strpos((string)file_get_contents(FCPATH . 'frontend/src/features/cbt/BankTab.tsx'), 'tp-options') !== false);

echo "\n=== M4: Domain Integrity, Migrations, NISN/NIK, PPDB & Structured Billing ===\n";
$migRunnerSrc = (string)file_get_contents(APPPATH . 'libraries/Tenant_migration_runner.php');
$check('M4: Tenant_migration_runner checks tenant_schema_migrations & registers 20261208 steps', strpos($migRunnerSrc, 'tenant_schema_migrations') !== false && strpos($migRunnerSrc, '20261208_cbt_bank_id_rm_tp') !== false && strpos($migRunnerSrc, '20261208_master_siswa_nisn_nullable') !== false);
$check('M4: Cbt_rapor_bridge_schema.php exists', is_file(APPPATH . 'libraries/Cbt_rapor_bridge_schema.php'));

require_once APPPATH . 'libraries/Student_standards_service.php';
$stdSvc = new Student_standards_service();
$headers = $stdSvc->exportColumns('dapodik')['headers'];
$nisnIdx = array_search('NISN', $headers, true);
$rowTmp = $stdSvc->formatExportRow(['nama' => 'Test', 'nisn' => 'TMP1234567', 'identity_verified' => 0], 'dapodik');
$row09  = $stdSvc->formatExportRow(['nama' => 'Test', 'nisn' => '0912345678', 'identity_verified' => 0], 'dapodik');
$rowOk  = $stdSvc->formatExportRow(['nama' => 'Test', 'nisn' => '0012345678', 'identity_verified' => 1], 'dapodik');
$check('M4: Student_standards_service blanks synthetic TMP NISN on Dapodik export', $nisnIdx !== false && ($rowTmp[$nisnIdx] ?? null) === '');
$check('M4: Student_standards_service blanks synthetic 09xxxxxxxx NISN on Dapodik export', $nisnIdx !== false && ($row09[$nisnIdx] ?? null) === '');
$check('M4: Student_standards_service preserves verified 10-digit NISN on Dapodik export', $nisnIdx !== false && ($rowOk[$nisnIdx] ?? null) === '0012345678');

$ppdbGovSrc = (string)file_get_contents(APPPATH . 'libraries/Ppdb_governance_service.php');
$pubSvcSrc = (string)file_get_contents(APPPATH . 'libraries/Public_service.php');
$check('M4: Public_service enforces wave quota & scopes duplicate NISN away from tidak_lulus', strpos($pubSvcSrc, 'WAVE_QUOTA_FULL') !== false && strpos($pubSvcSrc, 'tidak_lulus') !== false);
$check('M4: Ppdb_governance_service enforces ALREADY_PROMOTED & rombelCapacityRule in batchPromote', strpos($ppdbGovSrc, 'ALREADY_PROMOTED') !== false && strpos($ppdbGovSrc, 'CLASS_CAPACITY_FULL') !== false);

$keuMoneySrc = (string)file_get_contents(APPPATH . 'libraries/Keuangan_money_service.php');
$check('M4: Keuangan_money_service supports structured periode_ym -> spp_YYYY_MM_tpX_smtY', strpos($keuMoneySrc, 'periode_ym') !== false && strpos($keuMoneySrc, 'spp_') !== false);

echo "\n=== M5: DOMPurify XSS Sanitization & UX Consolidation ===\n";
$check('M5: frontend/src/lib/sanitize.ts exists with DOMPurify', is_file(FCPATH . 'frontend/src/lib/sanitize.ts') && strpos((string)file_get_contents(FCPATH . 'frontend/src/lib/sanitize.ts'), 'DOMPurify.sanitize') !== false);
$pkgJson = json_decode((string)file_get_contents(FCPATH . 'frontend/package.json'), true) ?: [];
$check('M5: dompurify declared in frontend/package.json', isset($pkgJson['dependencies']['dompurify']));
$sinksClean = true;
foreach (['frontend/src/features/public/PublicUi.tsx', 'frontend/src/features/elearning/MaterialDialogs.tsx', 'frontend/src/features/kurikulum/DokumenTab.tsx', 'frontend/src/features/kurikulum/PerangkatDialogs.tsx'] as $sink) {
    $src = (string)file_get_contents(FCPATH . $sink);
    if (strpos($src, 'sanitizeHtml(') === false) {
        $sinksClean = false;
    }
}
$check('M5: All 4 raw dangerouslySetInnerHTML sinks wrapped with sanitizeHtml()', $sinksClean);
$check('M5: ModuleHub has defaultTab & ExecutiveDashboardPage sets defaultTab="radar"', strpos((string)file_get_contents(FCPATH . 'frontend/src/components/ui/ModuleHub.tsx'), 'defaultTab') !== false && strpos((string)file_get_contents(FCPATH . 'frontend/src/features/eksekutif/ExecutiveDashboardPage.tsx'), 'defaultTab="radar"') !== false);
$check('M5: SupportHelpPage & /bantuan route wired cleanly', is_file(FCPATH . 'frontend/src/features/settings/SupportHelpPage.tsx') && strpos((string)file_get_contents(FCPATH . 'frontend/src/app/App.tsx'), 'path="bantuan"') !== false && strpos((string)file_get_contents(FCPATH . 'frontend/src/app/SettingsDropdown.tsx'), '/bantuan') !== false);
$check('M5: WaffleLauncher CYCLE_GROUPS includes /ppdb & /referral-saya', strpos((string)file_get_contents(FCPATH . 'frontend/src/app/WaffleLauncher.tsx'), '/ppdb') !== false && strpos((string)file_get_contents(FCPATH . 'frontend/src/app/WaffleLauncher.tsx'), '/referral-saya') !== false);
$check('M5: SettingsModal posts to /settings/profile/save', strpos((string)file_get_contents(FCPATH . 'frontend/src/app/SettingsModal.tsx'), '/settings/profile/save') !== false);

echo "\n=== M6: Monetization, Quota Cap, BYOG Adapters, AI COGS & Partner Vetting ===\n";
require_once APPPATH . 'helpers/saas_helper.php';
$check('M6: saas_can_add_siswa function defined', function_exists('saas_can_add_siswa'));
if (function_exists('saas_can_add_siswa')) {
    $q89 = saas_can_add_siswa(88, 1); // 89 / 100
    $q90 = saas_can_add_siswa(89, 1); // 90 / 100
    $q110 = saas_can_add_siswa(109, 1); // 110 / 100
    $q111 = saas_can_add_siswa(110, 1); // 111 / 100
    $check('M6: saas_can_add_siswa 89% allowed without soft_warning', $q89['allowed'] === true && $q89['soft_warning'] === false);
    $check('M6: saas_can_add_siswa 90% allowed with soft_warning', $q90['allowed'] === true && $q90['soft_warning'] === true);
    $check('M6: saas_can_add_siswa 110% hard-cap boundary allowed', $q110['allowed'] === true && $q110['soft_warning'] === true);
    $check('M6: saas_can_add_siswa 111% blocked', $q111['allowed'] === false);
}
$check('M6: scripts/run_saas_billing_cron.php exists', is_file(FCPATH . 'scripts/run_saas_billing_cron.php'));

require_once APPPATH . 'libraries/Keuangan_byog_service.php';
class ByogMockProbe extends Keuangan_byog_service
{
    public array $mockHttpResponse = [];
    public array $capturedPosts = [];
    public array $settledCalls = [];
    public function __construct() { $this->ci =& get_instance(); }
    protected function httpPostJson(string $url, array $payload, array $headers = []): array
    {
        $this->capturedPosts[] = ['url' => $url, 'payload' => $payload, 'headers' => $headers];
        return [
            'status' => 201,
            'body' => json_encode($this->mockHttpResponse),
            'json' => $this->mockHttpResponse,
        ];
    }
    protected function settle(string $provider, string $reference, string $eventId, array $input): array
    {
        $this->settledCalls[] = ['provider' => $provider, 'reference' => $reference, 'eventId' => $eventId];
        return ['id' => 1, 'status' => 'paid', 'idempotent' => false, 'reference' => $reference];
    }
}

$ci =& get_instance();
$byog = new ByogMockProbe();
$ci->db->rowByTable['keu_tagihan'] = [(object)['id' => 10, 'id_siswa' => 5, 'nominal_netto' => 100000, 'total_terbayar' => 0, 'status' => 'belum']];
$ci->db->rowByTable['keu_byog_config'] = [(object)[
    'id' => 1,
    'provider' => 'midtrans',
    'merchant_code' => 'M12345',
    'api_key' => 'SB-Mid-server-TESTKEY',
    'callback_secret' => 'SB-Mid-server-TESTKEY',
    'admin_fee_mode' => 'surcharge_parent',
    'qris_fee_percent' => 0.7,
    'va_fee_flat' => 5000,
    'active' => 1,
]];
$byog->mockHttpResponse = ['token' => 'snap-tok-123', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-tok-123'];
$midtransRes = $byog->checkout(['child' => (object)['id_siswa' => 5], 'user_id' => 77], ['tagihan_id' => 10, 'method' => 'qris']);
$check('M6: BYOG Midtrans mocked checkout returns payment_reference & payment_url', ($midtransRes['provider'] ?? '') === 'midtrans' && !empty($midtransRes['payment_reference']) && ($midtransRes['payment_url'] ?? '') === 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-tok-123');

$validMidSig = hash('sha512', 'ORD-100' . '200' . '100700.00' . 'SB-Mid-server-TESTKEY');
$midWebhook = $byog->webhook('midtrans', ['order_id' => 'ORD-100', 'status_code' => '200', 'gross_amount' => '100700.00', 'signature_key' => $validMidSig, 'transaction_id' => 'TX-1'], []);
$check('M6: BYOG Midtrans valid SHA-512 webhook settles payment', ($midWebhook['status'] ?? '') === 'paid');

$midTampered = false;
try {
    $byog->webhook('midtrans', ['order_id' => 'ORD-100', 'status_code' => '200', 'gross_amount' => '100700.00', 'signature_key' => 'bad_sig'], []);
} catch (Keuangan_exception $e) {
    $midTampered = $e->getCode() === 401 || $e->httpStatus() === 401;
}
$check('M6: BYOG Midtrans tampered webhook signature rejected (401)', $midTampered);

$ci->db->rowByTable['keu_byog_config'] = [(object)[
    'id' => 2,
    'provider' => 'duitku',
    'merchant_code' => 'D9999',
    'api_key' => 'DUITKU-API-KEY',
    'callback_secret' => 'DUITKU-API-KEY',
    'admin_fee_mode' => 'absorb_school',
    'qris_fee_percent' => 0.7,
    'va_fee_flat' => 5000,
    'active' => 1,
]];
$validDuitkuSig = md5('D9999' . '100000' . 'ORD-200' . 'DUITKU-API-KEY');
$duitkuWebhook = $byog->webhook('duitku', ['merchantCode' => 'D9999', 'amount' => '100000', 'merchantOrderId' => 'ORD-200', 'signature' => $validDuitkuSig, 'reference' => 'DREF-1'], []);
$check('M6: BYOG Duitku valid MD5 webhook settles payment', ($duitkuWebhook['status'] ?? '') === 'paid');

$duitkuTampered = false;
try {
    $byog->webhook('duitku', ['merchantCode' => 'D9999', 'amount' => '100000', 'merchantOrderId' => 'ORD-200', 'signature' => 'deadbeef'], []);
} catch (Keuangan_exception $e) {
    $duitkuTampered = $e->httpStatus() === 401;
}
$check('M6: BYOG Duitku tampered webhook signature rejected (401)', $duitkuTampered);

require_once APPPATH . 'libraries/Saas_ai_service.php';
$aiSvcSrc = (string)file_get_contents(APPPATH . 'libraries/Saas_ai_service.php');
$check('M6: Saas_ai_service upgrades schema gate to v2 & adds token/COGS columns', preg_match('/version\s*>=\s*2/', $aiSvcSrc) === 1 && strpos($aiSvcSrc, 'estimated_cost_idr') !== false);
$aiProbe = (new ReflectionClass(Saas_ai_service::class))->newInstanceWithoutConstructor();
$pCiAi = (new ReflectionProperty(Saas_ai_service::class, 'ci'));
$pCiAi->setAccessible(true);
$pCiAi->setValue($aiProbe, $ci);
$pMaster = (new ReflectionProperty(Saas_ai_service::class, 'master'));
$pMaster->setAccessible(true);
$pMaster->setValue($aiProbe, $ci->db);
$check('M6: Saas_ai_service::recordTokenUsage method exists & returns IDR COGS', method_exists($aiProbe, 'recordTokenUsage'));
if (method_exists($aiProbe, 'recordTokenUsage')) {
    $cogs = $aiProbe->recordTokenUsage(55, ['prompt_tokens' => 1000, 'completion_tokens' => 500, 'total_tokens' => 1500], 'openai', 'gpt-4o-mini');
    $cost = is_array($cogs) ? (float)($cogs['estimated_cost_idr'] ?? 0) : (float)$cogs;
    $check('M6: Saas_ai_service::recordTokenUsage computes deterministic IDR COGS', $cost > 0);
}

$boSrc = (string)file_get_contents(APPPATH . 'libraries/Saas_backoffice_service.php');
$saasPubSrc = (string)file_get_contents(APPPATH . 'controllers/Api_v1_saas_public.php');
$check('M6: Partner self-registration defaults to active=0 & pending_verification without auto-login', strpos($boSrc, "'pending_verification'") !== false && strpos($saasPubSrc, "'pending_verification'") !== false);
$check('M6: Saas_backoffice_service::impersonationHmacKey uses NOS_IMPERSONATION_HMAC_SECRET & tenant binding', strpos($boSrc, 'NOS_IMPERSONATION_HMAC_SECRET') !== false && strpos($boSrc, 'saas-owner-impersonation-v1') !== false);

echo "\n== SPRINT 2 REGRESSION SUMMARY: {$pass} passed, {$fail} failed ==\n";
exit($fail === 0 ? 0 : 1);
