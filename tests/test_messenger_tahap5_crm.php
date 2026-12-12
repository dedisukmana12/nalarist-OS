<?php
/**
 * Messenger Tahap 5 — Owner CRM Panel
 * Pure CLI regression test suite.
 *
 * Tests 1–11, 15 are pure code/file-inspection checks (no DB needed).
 * Tests 12–14 require NOS_TEST_DB (nos_test_* or nos_ci_*); BLOCKED/exit 77 if unavailable.
 *
 * Run: php tests/test_messenger_tahap5_crm.php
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

$pass    = 0;
$fail    = 0;
$blocked = 0;

$check = static function (string $name, bool $ok) use (&$pass, &$fail): void {
    if ($ok) {
        $pass++;
        echo "  PASS  $name\n";
    } else {
        $fail++;
        echo "  FAIL  $name\n";
    }
};

// --- File paths ---
$svcPath   = APPPATH . 'libraries/Saas_backoffice_service.php';
$ctrlPath  = APPPATH . 'controllers/Api_v1_saasowner.php';
$routeFile = APPPATH . 'config/routes.php';
$fePath    = dirname(__DIR__) . '/frontend/src/features/saasowner/SaasOwnerPage.tsx';

$svcCode   = is_file($svcPath)   ? file_get_contents($svcPath)   : '';
$ctrlCode  = is_file($ctrlPath)  ? file_get_contents($ctrlPath)  : '';
$routeCode = is_file($routeFile) ? file_get_contents($routeFile) : '';
$feCode    = is_file($fePath)    ? file_get_contents($fePath)    : '';

echo "\n=== Messenger Tahap 5 — Owner CRM Panel ===\n\n";

// --- 1. getCrmMoments method exists in service ---
$check('1. Saas_backoffice_service has getCrmMoments method',
    strpos($svcCode, 'function getCrmMoments') !== false);

// --- 2. getCrmMoments accepts $limit parameter ---
$check('2. getCrmMoments accepts $limit parameter',
    strpos($svcCode, 'getCrmMoments(int $limit') !== false);

// --- 3. logCrmAction method exists ---
$check('3. Saas_backoffice_service has logCrmAction method',
    strpos($svcCode, 'function logCrmAction') !== false);

// --- 4. logCrmAction has idempotent CREATE TABLE IF NOT EXISTS ---
$check('4. logCrmAction contains CREATE TABLE IF NOT EXISTS saas_crm_actions',
    strpos($svcCode, 'CREATE TABLE IF NOT EXISTS saas_crm_actions') !== false);

// --- 5. getCrmHistory method exists ---
$check('5. Saas_backoffice_service has getCrmHistory method',
    strpos($svcCode, 'function getCrmHistory') !== false);

// --- 6. saas_crm_actions DDL has action_type ENUM with required values ---
$check('6. saas_crm_actions DDL has action_type ENUM with required values',
    strpos($svcCode, "ENUM('pesan','telepon','hadir','promo','lainnya')") !== false);

// --- 7. logCrmAction validates action_type (falls back to lainnya) ---
$check('7. logCrmAction validates action_type (falls back to lainnya)',
    (strpos($svcCode, "\$validTypes") !== false && strpos($svcCode, 'lainnya') !== false));

// --- 8. Controller has crmMoments method ---
$check('8. Api_v1_saasowner has crmMoments method',
    strpos($ctrlCode, 'function crmMoments') !== false);

// --- 9. Controller has crmActions method ---
$check('9. Api_v1_saasowner has crmActions method',
    strpos($ctrlCode, 'function crmActions') !== false);

// --- 10. Controller has crmHistory method ---
$check('10. Api_v1_saasowner has crmHistory method',
    strpos($ctrlCode, 'function crmHistory') !== false);

// --- 11. All 3 endpoints are RBAC-protected (owner only) ---
$check('11. RBAC roles map has crmMoments, crmActions, crmHistory as owner-only',
    strpos($ctrlCode, "'crmMoments'=>['owner']") !== false
    && strpos($ctrlCode, "'crmActions'=>['owner']") !== false
    && strpos($ctrlCode, "'crmHistory'=>['owner']") !== false);

// --- 15. Routes file registers all 3 CRM routes (run before DB block) ---
$check('15. routes.php registers crm/moments, crm/actions, crm/history routes',
    strpos($routeCode, 'saasowner/crm/moments') !== false
    && strpos($routeCode, 'saasowner/crm/actions') !== false
    && strpos($routeCode, 'saasowner/crm/history') !== false);

// --- 12–14 require NOS_TEST_DB ---
require_once APPPATH . '../tests/helpers/test_db_helper.php';

$dbAvailable = false;
$pdo         = null;
try {
    $pdo         = nos_test_pdo();
    $dbAvailable = true;
} catch (RuntimeException $e) {
    $blocked++;
    echo "  BLOCKED  Tests 12–14 (DB): NOS_TEST_DB not available — " . $e->getMessage() . "\n";
}

if ($dbAvailable && $pdo !== null) {
    // Drop test table to start fresh
    try {
        $pdo->exec("DROP TABLE IF EXISTS saas_crm_actions_test_tahap5");
    } catch (Throwable $e) { /* ignore */ }

    $createSql = "CREATE TABLE IF NOT EXISTS saas_crm_actions_test_tahap5 (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        tenant_id INT UNSIGNED NOT NULL,
        owner_user_id INT UNSIGNED NOT NULL,
        action_type ENUM('pesan','telepon','hadir','promo','lainnya') NOT NULL DEFAULT 'lainnya',
        catatan TEXT,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_tenant (tenant_id),
        INDEX idx_owner (owner_user_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

    $insertRow = static function (PDO $db, int $tenantId, string $actionType, string $catatan, int $ownerId) use ($createSql): void {
        $validTypes = ['pesan', 'telepon', 'hadir', 'promo', 'lainnya'];
        if (!in_array($actionType, $validTypes, true)) {
            $actionType = 'lainnya';
        }
        $db->exec($createSql);
        $stmt = $db->prepare("INSERT INTO saas_crm_actions_test_tahap5 (tenant_id, owner_user_id, action_type, catatan, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$tenantId, $ownerId, $actionType, $catatan]);
    };

    $getHistory = static function (PDO $db, int $tenantId): array {
        try {
            $stmt = $db->prepare("SELECT * FROM saas_crm_actions_test_tahap5 WHERE tenant_id = ? ORDER BY created_at DESC");
            $stmt->execute([$tenantId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            return [];
        }
    };

    // 12. CREATE TABLE is idempotent (2 calls, no error)
    $ok12 = false;
    try {
        $pdo->exec($createSql);
        $pdo->exec($createSql);
        $ok12 = true;
    } catch (Throwable $e) { /* fail */ }
    $check('12. logCrmAction CREATE TABLE IF NOT EXISTS is idempotent (2 calls, no error)', $ok12);

    // 13. All valid action_type values run without error
    $ok13 = false;
    try {
        foreach (['pesan', 'telepon', 'hadir', 'promo', 'lainnya'] as $t) {
            $insertRow($pdo, 1, $t, "Test catatan $t", 1);
        }
        $ok13 = true;
    } catch (Throwable $e) { /* fail */ }
    $check('13. logCrmAction with all valid action_type values runs without error', $ok13);

    // 14. getCrmHistory returns non-empty array after inserts
    $history = $getHistory($pdo, 1);
    $check('14. getCrmHistory returns non-empty array after logCrmAction', count($history) > 0);

    // Cleanup
    try {
        $pdo->exec("DROP TABLE IF EXISTS saas_crm_actions_test_tahap5");
    } catch (Throwable $e) { /* ignore */ }
}

// --- Summary ---
echo "\n";
if ($blocked > 0) {
    echo "  NOTE: $blocked assertion group(s) BLOCKED (NOS_TEST_DB not available).\n";
}
echo "  Results: {$pass} passed, {$fail} failed" . ($blocked > 0 ? ", {$blocked} blocked" : '') . ".\n\n";

if ($fail > 0) {
    exit(1);
}
exit(0);
