<?php
/**
 * Six-Specialist P0/P1 Remediation Regression Test (Pure CLI / Zero DB Mutation)
 * Run: php tests/test_six_specialist_p0_p1_regression.php
 */
define('BASEPATH', dirname(__DIR__) . '/system/');
define('APPPATH', dirname(__DIR__) . '/application/');
define('NOS_TENANT_CODE', 'test_tenant_iso');
define('NOS_PDP_ENCRYPTION_KEY', 'unit-test-pdp-key-32-bytes-minimum-2026');

require_once APPPATH . 'libraries/Pdp_crypto.php';
require_once APPPATH . 'libraries/Bk_authorization.php';

$fails = 0;
$pass = 0;
$check = static function (string $name, bool $ok) use (&$fails, &$pass): void {
    if ($ok) {
        $pass++;
        echo "  [PASS] $name\n";
    } else {
        $fails++;
        echo "  [FAIL] $name\n";
    }
};

// 1. APP-01: Install.php routes are blocked
$route = [];
require APPPATH . 'config/routes.php';
$check('APP-01: /install route blocked', ($route['install'] ?? '') === 'api_v1_public/legacyBlocked');
$check('APP-01: /install/* route blocked', ($route['install/(.+)'] ?? '') === 'api_v1_public/legacyBlocked');

// 2. SEC-03 / APP-04: X-NOS-Tenant header does not expose $tenantDb
$bootstrapSrc = (string)file_get_contents(APPPATH . 'core/Saas_bootstrap.php');
$check('SEC-03: X-NOS-Tenant strips $tenantDb', strpos($bootstrapSrc, "header('X-NOS-Tenant: ' . \$tenantCode);") !== false && strpos($bootstrapSrc, "X-NOS-Tenant: ' . \$tenantCode . ':' . \$tenantDb") === false);

// 3. SEC-05: Admin TI + BK group SoD enforcement in Bk_authorization
class BkAuthMockResult {
    private $rows;
    public function __construct(array $rows) { $this->rows = $rows; }
    public function result(): array { return $this->rows; }
}
class BkAuthMockIonAuth {
    private $groups;
    public function __construct(array $groups) { $this->groups = $groups; }
    public function is_admin($id = false): bool { return in_array('admin', $this->groups, true); }
    public function get_users_groups($id = false) {
        return new BkAuthMockResult(array_map(static function ($g) { return (object)['name' => $g]; }, $this->groups));
    }
}
$GLOBALS['__bk_mock_ci'] = null;
function &get_instance() {
    return $GLOBALS['__bk_mock_ci'];
}
class BkAuthProbe extends Bk_authorization {
    private $mockJabatan;
    public function __construct(array $groups, array $jabatanIds) {
        $GLOBALS['__bk_mock_ci'] = (object)['ion_auth' => new BkAuthMockIonAuth($groups)];
        $this->mockJabatan = $jabatanIds;
    }
    protected function resolveJabatanIds($user): array { return $this->mockJabatan; }
}
$dummyUser = (object)['id' => 99, 'active' => 1];
$adminWithBk = (new BkAuthProbe(['admin', 'bk'], []))->forUser($dummyUser);
$check('SEC-05: Admin TI with self-assigned bk group has ZERO confidential BK access', $adminWithBk['can_read_confidential'] === false && $adminWithBk['can_write'] === false);
$pureBk = (new BkAuthProbe(['guru', 'bk'], [3]))->forUser($dummyUser);
$check('SEC-05: Genuine Guru BK retains confidential BK read & write access', $pureBk['can_read_confidential'] === true && $pureBk['can_write'] === true);
$kepsek = (new BkAuthProbe(['guru'], [1]))->forUser($dummyUser);
$check('SEC-05: Kepala Sekolah retains confidential BK oversight read access', $kepsek['can_read_confidential'] === true && $kepsek['can_write'] === false);

// 4. SEC-08: Pdp_crypto reads defined('NOS_PDP_ENCRYPTION_KEY') and round-trips AES-256-GCM (enc:v2: or enc:v1: + v1 backward compat)
$enc = Pdp_crypto::encrypt('Catatan konseling rahasia siswa');
$check('SEC-08: Pdp_crypto produces enc:v1:/enc:v2: ciphertext', is_string($enc) && preg_match('/^enc:v[12]:/', $enc) === 1);
$check('SEC-08: Pdp_crypto decrypts back to plaintext', Pdp_crypto::decrypt($enc) === 'Catatan konseling rahasia siswa');
$v1Key = hash('sha256', 'NOS-PDP-AES256-v1|' . NOS_TENANT_CODE . '|' . NOS_PDP_ENCRYPTION_KEY, true);
$v1Iv = random_bytes(12);
$v1Tag = '';
$v1Cipher = openssl_encrypt('Catatan konseling v1 legacy', 'aes-256-gcm', $v1Key, OPENSSL_RAW_DATA, $v1Iv, $v1Tag, 'NOS-PDP-COL-v1');
$v1Stored = 'enc:v1:' . base64_encode($v1Iv . $v1Tag . $v1Cipher);
$check('SEC-08: Pdp_crypto backward-compat decrypts enc:v1: ciphertext', Pdp_crypto::decrypt($v1Stored) === 'Catatan konseling v1 legacy');

// 5. BIZ-01: Rapor_cetak_service has zero cross-tenant rdm_db.e_siswa queries
$raporCetakSrc = (string)file_get_contents(APPPATH . 'libraries/Rapor_cetak_service.php');
$check('BIZ-01: Rapor_cetak_service removes cross-tenant rdm_db.e_siswa query', strpos($raporCetakSrc, "->from('rdm_db.e_siswa')") === false && strpos($raporCetakSrc, 'master_siswa_profil_standar') !== false);

// 6. BIZ-02: Rapor_service saveMatrikulasi & saveRemedial fixes
$raporSvcSrc = (string)file_get_contents(APPPATH . 'libraries/Rapor_service.php');
$check('BIZ-02: Rapor_service removes nonexistent $this->tx() call', strpos($raporSvcSrc, '$this->tx(') === false);
$check('BIZ-02: Rapor_service removes nonexistent $this->auth->canManage() call', strpos($raporSvcSrc, '->canManage(') === false);
$check('BIZ-02: Rapor_service saveRemedial enforces assertMapelClass', preg_match('/function saveRemedial.*?assertUnlockedLocked\(\).*?assertMapelClass\(/s', $raporSvcSrc) === 1);

// 7. SEC-01: Api.php hardened (no @unserialize, requires mobile auth, retires siswa/orangtua)
$apiSrc = (string)file_get_contents(APPPATH . 'controllers/Api.php');
$check('SEC-01: Api.php removes unsafe @unserialize()', strpos($apiSrc, 'unserialize(') === false);
$check('SEC-01: Api.php enforces requireMobileAuth on device_register & guru_*', substr_count($apiSrc, 'requireMobileAuth(') >= 5);
$check('SEC-01: Api.php retires legacy siswa/orangtua methods with 410', substr_count($apiSrc, 'legacyRetiredResponse(') >= 8);

// 8. BIZ-06: Presensi supports Saturday (hari=6)
$presensiSrc = (string)file_get_contents(APPPATH . 'controllers/Api_v1_presensi.php');
$check('BIZ-06: Api_v1_presensi no longer remaps Saturday (hari > 5) to Monday', strpos($presensiSrc, 'if ($hari > 5) $hari = 1;') === false);

// 9. BIZ-05: Keuangan generateBilling filters active buku_induk status
$keuSrc = (string)file_get_contents(APPPATH . 'libraries/Keuangan_money_service.php');
$check('BIZ-05: Keuangan generateBilling excludes inactive students via buku_induk', strpos($keuSrc, "COALESCE(bi.status, 1)") !== false);

// 10. BIZ-09: CBT reset_login blocks finished exams (status === 2)
$cbtSrc = (string)file_get_contents(APPPATH . 'libraries/Cbt_pelaksanaan_service.php');
$check('BIZ-09: CBT reset_login blocks status === 2 finished exams', preg_match('/\$action === \'reset_login\'.*?status === 2.*?INVALID_STATE/s', $cbtSrc) === 1);

echo "\n== SIX-SPECIALIST REGRESSION SUMMARY: {$pass} passed, {$fails} failed ==\n";
exit($fails === 0 ? 0 : 1);
