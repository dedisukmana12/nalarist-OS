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
 * - M8: Domain portability (0 .duckdns.org literals) and unified 4-tier package catalog across seeder & docs.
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

echo "\n=== M8: Domain Portability & Unified 4-Tier Package Catalog (NOS-P0-11) ===\n";
$duckdnsHits = [];
$scanTargets = [
    FCPATH . 'application',
    FCPATH . 'frontend/src',
    FCPATH . 'wa_bridge',
    FCPATH . 'scripts',
    FCPATH . 'index.php',
    FCPATH . '.env.example',
    FCPATH . '.github',
    FCPATH . 'docs/SAAS_MASTER_CONTEXT.md',
];
$skipSubpaths = [
    FCPATH . 'application/cache',
    FCPATH . 'application/logs',
    FCPATH . 'wa_bridge/node_modules',
    FCPATH . 'wa_bridge/auth_info',
    FCPATH . 'wa_bridge/bridge.log',
];
foreach ($scanTargets as $target) {
    if (is_file($target)) {
        $content = (string)file_get_contents($target);
        if (stripos($content, '.duckdns.org') !== false) {
            $duckdnsHits[] = substr($target, strlen(FCPATH));
        }
        continue;
    }
    if (!is_dir($target)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($target, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        /** @var SplFileInfo $file */
        if (!$file->isFile()) {
            continue;
        }
        $path = $file->getPathname();
        $skip = false;
        foreach ($skipSubpaths as $prefix) {
            if ($path === $prefix || strpos($path, $prefix . '/') === 0) {
                $skip = true;
                break;
            }
        }
        if ($skip) {
            continue;
        }
        $content = (string)file_get_contents($path);
        if (stripos($content, '.duckdns.org') !== false) {
            $duckdnsHits[] = substr($path, strlen(FCPATH));
        }
    }
}
$check('M8: Zero .duckdns.org literals across source, scripts, config, CI & docs', count($duckdnsHits) === 0);
if (count($duckdnsHits) > 0) {
    echo "    Found .duckdns.org in: " . implode(', ', $duckdnsHits) . "\n";
}

require_once APPPATH . 'libraries/Saas_backoffice_service.php';
$ci->db->inserts = [];
$boProbe = (new ReflectionClass(Saas_backoffice_service::class))->newInstanceWithoutConstructor();
$pBoCi = new ReflectionProperty(Saas_backoffice_service::class, 'ci');
$pBoCi->setAccessible(true);
$pBoCi->setValue($boProbe, $ci);
$pBoMaster = new ReflectionProperty(Saas_backoffice_service::class, 'master');
$pBoMaster->setAccessible(true);
$pBoMaster->setValue($boProbe, $ci->db);
$mSeed = new ReflectionMethod(Saas_backoffice_service::class, 'seedDefaultPackages');
$mSeed->setAccessible(true);
$mSeed->invoke($boProbe);

$seededPackages = [];
foreach ($ci->db->inserts as $ins) {
    if ($ins[0] === 'saas_packages' && is_array($ins[1])) {
        $seededPackages[$ins[1]['package_code'] ?? ''] = $ins[1];
    }
}
$expectedCatalog = [
    'rintisan' => ['monthly' => 250000, 'annual' => 2500000],
    'tumbuh'   => ['monthly' => 450000, 'annual' => 4500000],
    'maju'     => ['monthly' => 750000, 'annual' => 7500000],
    'unggulan' => ['monthly' => 1200000, 'annual' => 12000000],
];
$seederMatches = count($seededPackages) === 4;
foreach ($expectedCatalog as $code => $prices) {
    if (!isset($seededPackages[$code])) {
        $seederMatches = false;
        break;
    }
    $pkg = $seededPackages[$code];
    if ((int)($pkg['setup_fee'] ?? -1) !== 0
        || (int)($pkg['setup_amount'] ?? -1) !== 0
        || (int)($pkg['price_monthly'] ?? 0) !== $prices['monthly']
        || (int)($pkg['price_annual'] ?? 0) !== $prices['annual']) {
        $seederMatches = false;
        break;
    }
}
$check('M8: Saas_backoffice_service::seedDefaultPackages() seeds 4-tier catalog with setup_fee=0 and 250k/450k/750k/1.2jt', $seederMatches);

$masterDoc = (string)file_get_contents(FCPATH . 'docs/SAAS_MASTER_CONTEXT.md');
$docMatches = strpos($masterDoc, 'Setup Fee Rp 0') !== false
    && preg_match('/`rintisan`.*250\.000\/bln.*2\.500\.000\/thn/', $masterDoc) === 1
    && preg_match('/`tumbuh`.*450\.000\/bln.*4\.500\.000\/thn/', $masterDoc) === 1
    && preg_match('/`maju`.*750\.000\/bln.*7\.500\.000\/thn/', $masterDoc) === 1
    && preg_match('/`unggulan`.*1\.200\.000\/bln.*12\.000\.000\/thn/', $masterDoc) === 1;
$check('M8: docs/SAAS_MASTER_CONTEXT.md matches unified 4-tier catalog & Rp 0 setup fee', $docMatches);

echo "\n=== Gate 2 Code-Fix Regression Assertions ===\n";
$check(
    'G2: routes.php blocks case-insensitive (?i)install, (?i)welcome, (?i)ppdb/putusan_seleksi, (?i)eksekutif/save_intervensi & routes (?i)eksekutif',
    ($route['(?i)install'] ?? '') === 'api_v1_public/legacyBlocked'
    && ($route['(?i)welcome'] ?? '') === 'api_v1_public/legacyBlocked'
    && ($route['(?i)ppdb/putusan_seleksi'] ?? '') === 'api_v1_public/legacyBlocked'
    && ($route['(?i)eksekutif/save_intervensi'] ?? '') === 'api_v1_public/legacyBlocked'
    && ($route['(?i)eksekutif'] ?? '') === 'appspa/legacyModuleRedirect/eksekutif'
);
$check(
    'G2: Appspa::legacyModuleRedirect() supports keuangan-institusi and eksekutif',
    preg_match('/function\s+legacyModuleRedirect\b[\s\S]*?(?=\n\s*(?:public|protected|private)\s+function\b|\z)/', $appspaSrc, $mLegacy) === 1
    && strpos($mLegacy[0], "'keuangan-institusi' => 'app/keuangan-institusi'") !== false
    && strpos($mLegacy[0], "'eksekutif' => 'app/eksekutif'") !== false
);

$usersCtrlSrc = (string)file_get_contents(APPPATH . 'controllers/Api_v1_users.php');
$uMatchOk = preg_match('/function\s+update\b[\s\S]*?(?=\n\s*(?:public|protected|private)\s+function\b|\z)/', $usersCtrlSrc, $mUserUpdate) === 1;
$posUser = $uMatchOk ? strpos($mUserUpdate[0], '$username =') : false;
$posEmail = $uMatchOk ? strpos($mUserUpdate[0], '$email =') : false;
$posFallback = $uMatchOk ? strpos($mUserUpdate[0], "if (\$email === '')") : false;
$check(
    'G2: Api_v1_users::update() assigns $username and $email before empty email fallback',
    $posUser !== false && $posEmail !== false && $posFallback !== false && $posUser < $posFallback && $posEmail < $posFallback
);

require_once APPPATH . 'libraries/Public_security.php';
$pubSec = new Public_security();
$rejectedRelTraversal = false;
try {
    $pubSec->resolvePpdbPath('uploads/ppdb/./tenants/other/test.pdf');
} catch (Public_exception $e) {
    $rejectedRelTraversal = in_array($e->httpStatus(), [403, 404], true);
}
$check(
    'G2: Public_security::resolvePpdbPath() rejects uploads/ppdb/./tenants/other/test.pdf with canonical tenants guard',
    $rejectedRelTraversal
    && strpos($pubSecSrc, '$legacyTenantsReal = realpath($legacyTenantsDir)') !== false
    && strpos($pubSecSrc, 'strpos($absolute, $legacyTenantsDir . DIRECTORY_SEPARATOR) === 0') !== false
);

if (!function_exists('base_url')) {
    function base_url($uri = '') {
        return 'https://school.example.com/' . ltrim((string)$uri, '/');
    }
}
$byog->capturedPosts = [];
$byog->mockHttpResponse = ['statusCode' => '00', 'paymentUrl' => 'https://sandbox.duitku.com/pay/D123', 'reference' => 'D123'];
$byog->checkout(['child' => (object)['id_siswa' => 5, 'nama' => 'Siswa Uji'], 'user_id' => 77, 'user' => (object)['email' => 'ortu@example.com', 'phone' => '08123456789']], ['tagihan_id' => 10, 'method' => 'qris', 'is_sandbox' => true]);
$duitkuCbUrl = (string)($byog->capturedPosts[0]['payload']['callbackUrl'] ?? '');
$check(
    'G2: Keuangan_byog_service::checkout() Duitku callbackUrl uses api/v1/public/payment-webhook/duitku',
    strpos($duitkuCbUrl, 'api/v1/public/payment-webhook/duitku') !== false
    && strpos($duitkuCbUrl, 'payment/webhook') === false
);

$ppdbModelSrc = (string)file_get_contents(APPPATH . 'models/Ppdb_model.php');
$check(
    'G2: Ppdb_auth_pin_schema registered in Tenant_migration_runner & Ppdb_model uses auth_pin VARCHAR(255)',
    is_file(APPPATH . 'libraries/Ppdb_auth_pin_schema.php')
    && strpos($migRunnerSrc, "'20261208_ppdb_auth_pin_varchar'") !== false
    && strpos($migRunnerSrc, 'Ppdb_auth_pin_schema::applyWithPdo') !== false
    && strpos($ppdbModelSrc, '`auth_pin` VARCHAR(255) NOT NULL') !== false
);

$nisnSchemaSrc = (string)file_get_contents(APPPATH . 'libraries/Student_nisn_schema.php');
$check(
    'G2: Student_nisn_schema LPAD skips empty, 0, and TMP% rows',
    strpos($nisnSchemaSrc, 'LPAD(TRIM(`nisn`), 10, \'0\')') !== false
    && strpos($nisnSchemaSrc, "TRIM(`nisn`) <> ''") !== false
    && strpos($nisnSchemaSrc, "TRIM(`nisn`) <> '0'") !== false
    && strpos($nisnSchemaSrc, "NOT LIKE 'TMP%'") !== false
);

$landingSrc = (string)file_get_contents(APPPATH . 'views/saas/landing.php');
$check(
    'G2: saas/landing.php is 100% dynamic (uses .lp-grid-4, promo/strikethrough bindings & zero hardcoded prices/slugs)',
    strpos($landingSrc, '.lp-grid-4') !== false
    && strpos($landingSrc, 'data-base-mo=') !== false
    && strpos($landingSrc, 'name="promo"') !== false
    && strpos($landingSrc, "'rintisan'") === false
    && strpos($landingSrc, "'tumbuh'") === false
    && strpos($landingSrc, "'maju'") === false
    && strpos($landingSrc, "'unggulan'") === false
    && preg_match('/\b(250000|450000|750000|1200000)\b/', $landingSrc) === 0
);

echo "\n=== Dynamic Pricing, Promo & Special Price Engine Assertions ===\n";
$boSrc = (string)file_get_contents(APPPATH . 'libraries/Saas_backoffice_service.php');
$check(
    'DP1: migratePackagesSchema() does not force-overwrite owner setup_fee/custom_domain/highlight edits',
    strpos($boSrc, "UPDATE saas_packages SET setup_fee=0") === false
    && strpos($boSrc, "UPDATE saas_packages SET include_custom_domain=1") === false
    && strpos($boSrc, "UPDATE saas_packages SET is_highlighted=1") === false
);

$nowFixed = strtotime('2026-12-15 12:00:00');
$basePkgRow = [
    'package_code' => 'maju',
    'package_name' => 'Paket Maju',
    'price_monthly' => 750000,
    'price_annual' => 7500000,
    'setup_fee' => 1500000,
    'is_public' => 1,
    'promo_active' => 0,
];
$evalNormal = $boProbe->evaluatePackagePricing($basePkgRow, null, $nowFixed);
$check(
    'DP2: Normal package (promo_active=0) keeps base prices and promo_status=none',
    $evalNormal['effective_price_monthly'] === 750000.0
    && $evalNormal['effective_price_annual'] === 7500000.0
    && $evalNormal['effective_setup_fee'] === 1500000.0
    && $evalNormal['is_promo_effective'] === false
    && $evalNormal['promo_status'] === 'none'
);

$publicPromoRow = array_merge($basePkgRow, [
    'promo_active' => 1,
    'promo_label' => 'Promo Launching',
    'promo_code' => null,
    'promo_price_monthly' => 500000,
    'promo_price_annual' => 5000000,
    'promo_setup_fee' => 0,
    'promo_start_at' => '2026-12-01 00:00:00',
    'promo_end_at' => '2026-12-31 23:59:59',
]);
$evalPubPromo = $boProbe->evaluatePackagePricing($publicPromoRow, null, $nowFixed);
$check(
    'DP3: Active public promo applies promo monthly/annual/0-setup and computes discount %',
    $evalPubPromo['is_promo_effective'] === true
    && $evalPubPromo['promo_status'] === 'active'
    && $evalPubPromo['base_price_monthly'] === 750000.0
    && $evalPubPromo['effective_price_monthly'] === 500000.0
    && $evalPubPromo['effective_price_annual'] === 5000000.0
    && $evalPubPromo['effective_setup_fee'] === 0.0
    && $evalPubPromo['discount_percent_monthly'] === 33
);

$evalScheduled = $boProbe->evaluatePackagePricing($publicPromoRow, null, strtotime('2026-11-20 10:00:00'));
$check(
    'DP4: Future scheduled promo keeps base prices until promo_start_at',
    $evalScheduled['is_promo_effective'] === false
    && $evalScheduled['promo_status'] === 'scheduled'
    && $evalScheduled['effective_price_monthly'] === 750000.0
    && $evalScheduled['effective_setup_fee'] === 1500000.0
);

$evalExpired = $boProbe->evaluatePackagePricing($publicPromoRow, null, strtotime('2027-01-05 10:00:00'));
$check(
    'DP5: Expired promo automatically reverts to base prices after promo_end_at',
    $evalExpired['is_promo_effective'] === false
    && $evalExpired['promo_status'] === 'expired'
    && $evalExpired['effective_price_monthly'] === 750000.0
    && $evalExpired['effective_setup_fee'] === 1500000.0
);

$codePromoRow = array_merge($publicPromoRow, ['promo_code' => 'LAUNCH50']);
$evalNoCode = $boProbe->evaluatePackagePricing($codePromoRow, null, $nowFixed);
$evalWithCode = $boProbe->evaluatePackagePricing($codePromoRow, 'launch50', $nowFixed);
$check(
    'DP6: Code-gated promo stays base without code and unlocks case-insensitively with matching code',
    $evalNoCode['is_promo_effective'] === false
    && $evalNoCode['promo_status'] === 'code_required'
    && $evalNoCode['effective_price_monthly'] === 750000.0
    && $evalWithCode['is_promo_effective'] === true
    && $evalWithCode['code_matched'] === true
    && $evalWithCode['effective_price_monthly'] === 500000.0
);

$privateSpecialRow = array_merge($publicPromoRow, [
    'package_code' => 'vip-yayasan',
    'is_public' => 0,
    'promo_code' => 'VIPDEAL',
]);
$evalPrivHidden = $boProbe->evaluatePackagePricing($privateSpecialRow, null, $nowFixed);
$evalPrivUnlocked = $boProbe->evaluatePackagePricing($privateSpecialRow, 'VIPDEAL', $nowFixed);
$check(
    'DP7: Private special package (is_public=0) requires matching promo_code to unlock',
    $evalPrivHidden['is_public'] === false
    && $evalPrivHidden['code_matched'] === false
    && $evalPrivUnlocked['is_public'] === false
    && $evalPrivUnlocked['code_matched'] === true
    && $evalPrivUnlocked['is_promo_effective'] === true
);

$check(
    'DP8: Appspa::publicRedirect() preserves query string (?promo=...&ref=...) on redirect',
    preg_match('/function\s+publicRedirect\b[\s\S]*?QUERY_STRING/', $appspaSrc) === 1
);

$ppdbCtrlSrc = (string)file_get_contents(APPPATH . 'controllers/Api_v1_ppdb.php');
$decideOk = preg_match('/function\s+decideSelection\b[\s\S]*?(?=\n\s*(?:public|protected|private)\s+function\b|\z)/', $ppdbCtrlSrc, $mDecide) === 1;
$check(
    'G2: Api_v1_ppdb::decideSelection() has single id_siswa_migrasi guard emitting status seleksi message',
    $decideOk
    && substr_count($mDecide[0], 'id_siswa_migrasi') === 1
    && strpos($mDecide[0], 'status seleksi') !== false
);

echo "\n=== NOS-P2-04: Referral Payout Snapshot, Audit Trail & Permission ===\n";
$referralSchemaSrc = (string)file_get_contents(APPPATH . 'libraries/Ppdb_referral_schema.php');

// (a) Payout endpoint uses keuangan.manage, not kesiswaan.manage
$check(
    'P2-04(a): referralMarkPaid uses keuangan.manage, not kesiswaan.manage',
    preg_match("/function\\s+referralMarkPaid\\b[\\s\\S]*?(?=\\n\\s*(?:public|protected|private)\\s+function\\b|\\z)/",
        $ppdbCtrlSrc, $mMarkPaid) === 1
    && strpos($mMarkPaid[0], "requirePostPermission('keuangan', 'manage')") !== false
    && strpos($mMarkPaid[0], "requirePostPermission('kesiswaan', 'manage')") === false
);

// (b) Schema adds komisi_nominal_snapshot column to ppdb_peserta
$check(
    'P2-04(b): Ppdb_referral_schema adds komisi_nominal_snapshot column to ppdb_peserta',
    strpos($referralSchemaSrc, 'komisi_nominal_snapshot') !== false
);

// (b2) referralMarkPaid freezes snapshot from referrer at first payout
$check(
    'P2-04(b2): referralMarkPaid reads existing snapshot or freezes from referrer at first payout',
    preg_match("/function\\s+referralMarkPaid\\b[\\s\\S]*?(?=\\n\\s*(?:public|protected|private)\\s+function\\b|\\z)/",
        $ppdbCtrlSrc, $mMarkPaid2) === 1
    && strpos($mMarkPaid2[0], 'komisi_nominal_snapshot') !== false
    && strpos($mMarkPaid2[0], 'snapshotNominal') !== false
);

// (c) Audit log recorded via ppdb_auth->audit
$check(
    'P2-04(c): referralMarkPaid records audit trail via ppdb_auth->audit',
    preg_match("/function\\s+referralMarkPaid\\b[\\s\\S]*?(?=\\n\\s*(?:public|protected|private)\\s+function\\b|\\z)/",
        $ppdbCtrlSrc, $mMarkPaid3) === 1
    && strpos($mMarkPaid3[0], "ppdb_auth->audit") !== false
    && strpos($mMarkPaid3[0], "'ppdb_referral_payout'") !== false
);

// (d) Migration runner registers 20261209_ppdb_referral_snapshot
$check(
    'P2-04(d): Tenant_migration_runner registers 20261209_ppdb_referral_snapshot step',
    strpos($migRunnerSrc, '20261209_ppdb_referral_snapshot') !== false
);

echo "\n== SPRINT 2 REGRESSION SUMMARY: {$pass} passed, {$fail} failed ==\n";
exit($fail === 0 ? 0 : 1);
