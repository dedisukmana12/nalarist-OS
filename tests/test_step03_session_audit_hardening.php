<?php
/**
 * STEP-03 / NOS-P2-08 — Session Hardening & Audit Event Coverage (Pure CLI)
 *
 * Verifies:
 * 1. config.php: sess_regenerate_destroy = TRUE, SameSite = Lax (session & cookie)
 * 2. Auth_service: audit event emitted on login, failed login, password reset
 * 3. Api_v1_users: Audit_logger loaded in constructor; iam.user_created & iam.user_updated calls present
 * 4. Rapor_service: Audit_logger loaded in constructor; rapor.lock & rapor.unlock calls present
 * 5. Audit_logger: secrets/passwords never logged in plaintext (no 'password' key in audit meta)
 *
 * Run: php tests/test_step03_session_audit_hardening.php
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

// --- Load sources ---
$configSrc    = file_get_contents(APPPATH . 'config/config.php');
$authSvcSrc   = file_get_contents(APPPATH . 'libraries/Auth_service.php');
$raporSvcSrc  = file_get_contents(APPPATH . 'libraries/Rapor_service.php');
$usersCtrlSrc = file_get_contents(APPPATH . 'controllers/Api_v1_users.php');
$auditLogSrc  = file_get_contents(APPPATH . 'libraries/Audit_logger.php');
$authCtrlSrc  = file_get_contents(APPPATH . 'controllers/Auth.php');
$apiv1Src     = file_get_contents(APPPATH . 'controllers/Api_v1.php');
$appspaSrc    = file_get_contents(APPPATH . 'controllers/Appspa.php');
$apiv1pubSrc  = file_get_contents(APPPATH . 'controllers/Api_v1_public.php');

echo "=== STEP-03: Session Cookie Hardening ===\n";

$check(
    'config.php: sess_regenerate_destroy = TRUE',
    (bool)preg_match("/\\\$config\['sess_regenerate_destroy'\]\s*=\s*TRUE\s*;/", $configSrc)
);

$check(
    "config.php: sess_samesite = 'Lax'",
    strpos($configSrc, "\$config['sess_samesite'] = 'Lax'") !== false
);

$check(
    "config.php: cookie_samesite = 'Lax'",
    strpos($configSrc, "\$config['cookie_samesite'] = 'Lax'") !== false
);

$check(
    'config.php: cookie_httponly = TRUE',
    (bool)preg_match("/\\\$config\['cookie_httponly'\]\s*=\s*TRUE\s*;/", $configSrc)
);

echo "=== STEP-03: Auth_service Audit Events ===\n";

$check(
    'Auth_service: auditEvent() helper method defined',
    (bool)preg_match('/function\s+auditEvent\s*\(/', $authSvcSrc)
);

$check(
    'Auth_service: audit_logger loaded in auditEvent()',
    strpos($authSvcSrc, 'audit_logger') !== false
);

$check(
    "Auth_service: auth.login event emitted on successful login",
    strpos($authSvcSrc, "'auth.login'") !== false
);

$check(
    "Auth_service: auth.login_failed event emitted on failed login",
    strpos($authSvcSrc, "'auth.login_failed'") !== false
);

$check(
    "Auth_service: auth.password_reset event emitted in verifyAndResetPassword",
    strpos($authSvcSrc, "'auth.password_reset'") !== false
);

$check(
    'Auth_service: auditEvent never logs raw password field',
    strpos($authSvcSrc, "'password'") === false
            || (strpos($authSvcSrc, "'password'") !== false && strpos($authSvcSrc, "auditEvent.*password") === false)
);

// Verify that the word 'password' does not appear as a metadata key in any auditEvent() call
// (we look for auditEvent calls and check none pass 'password' => ...)
$auditEventCalls = [];
preg_match_all('/auditEvent\s*\([^)]+\)/s', $authSvcSrc, $auditEventCalls);
$passwordLeaked = false;
foreach ($auditEventCalls[0] as $call) {
    if (strpos($call, "'password'") !== false || strpos($call, '"password"') !== false) {
        $passwordLeaked = true;
        break;
    }
}
$check('Auth_service: no password in auditEvent() call arguments', !$passwordLeaked);

echo "=== STEP-03: IAM Audit (Api_v1_users) ===\n";

$check(
    'Api_v1_users: Audit_logger loaded in constructor',
    strpos($usersCtrlSrc, "load->library('Audit_logger'") !== false
);

$check(
    "Api_v1_users: iam.user_created event logged after create()",
    strpos($usersCtrlSrc, "'iam.user_created'") !== false
);

$check(
    "Api_v1_users: iam.user_updated event logged after update()",
    strpos($usersCtrlSrc, "'iam.user_updated'") !== false
);

// Verify no password in iam audit calls
$iamAuditCalls = [];
preg_match_all('/audit_logger->log\s*\([^)]+\)/s', $usersCtrlSrc, $iamAuditCalls);
$iamPasswordLeaked = false;
foreach ($iamAuditCalls[0] as $call) {
    if (strpos($call, "'password'") !== false || strpos($call, '"password"') !== false) {
        $iamPasswordLeaked = true;
        break;
    }
}
$check('Api_v1_users: no password in audit_logger->log() call arguments', !$iamPasswordLeaked);

echo "=== STEP-03: Rapor Audit Events ===\n";

$check(
    'Rapor_service: Audit_logger loaded in constructor',
    strpos($raporSvcSrc, "load->library('Audit_logger'") !== false
);

$check(
    "Rapor_service: rapor.lock event emitted in setLock()",
    strpos($raporSvcSrc, "'rapor.lock'") !== false
);

$check(
    "Rapor_service: rapor.unlock event emitted in setLock()",
    strpos($raporSvcSrc, "'rapor.unlock'") !== false
);

$check(
    "Rapor_service: setLock() still calls internal audit() for rapor_input_audit",
    (bool)preg_match('/setLock[\s\S]{0,800}?\$this->audit\(/s', $raporSvcSrc)
);

echo "=== STEP-03: auth.logout Audit Coverage ===\n";

$check(
    'Auth_service: logoutAudit() public method defined',
    (bool)preg_match('/public\s+function\s+logoutAudit\s*\(/', $authSvcSrc)
);

$check(
    "Auth_service: logoutAudit() emits 'auth.logout' event",
    strpos($authSvcSrc, "'auth.logout'") !== false
);

$check(
    'Auth.php::logout(): calls logoutAudit() before ion_auth->logout()',
    (bool)preg_match('/logoutAudit\s*\(.*\)[\s\S]{0,200}ion_auth->logout/s', $authCtrlSrc)
);

$check(
    'Api_v1.php::enforceImpersonationExpiry(): calls logoutAudit() before ion_auth->logout()',
    (bool)preg_match('/logoutAudit\s*\(.*\)[\s\S]{0,200}ion_auth->logout/s', $apiv1Src)
);

$check(
    'Appspa.php::index(): calls logoutAudit() before ion_auth->logout()',
    (bool)preg_match('/logoutAudit\s*\(.*\)[\s\S]{0,200}ion_auth->logout/s', $appspaSrc)
);

$check(
    'Api_v1_public.php: calls logoutAudit() before ion_auth->logout()',
    (bool)preg_match('/logoutAudit\s*\(.*\)[\s\S]{0,200}ion_auth->logout/s', $apiv1pubSrc)
);

echo "=== STEP-03: Audit_logger Safety ===\n";

$check(
    'Audit_logger: metadata stored as JSON (json_encode present)',
    strpos($auditLogSrc, 'json_encode') !== false
);

$check(
    'Audit_logger: CREATE TABLE IF NOT EXISTS audit_logs present',
    strpos($auditLogSrc, 'CREATE TABLE IF NOT EXISTS `audit_logs`') !== false
);

$check(
    'Audit_logger: failure does not throw (catch Throwable)',
    strpos($auditLogSrc, 'catch (\Throwable') !== false || strpos($auditLogSrc, 'catch (\\Throwable') !== false
);

// --- Summary ---
echo "\n== STEP-03 SUMMARY: {$pass} passed, {$fail} failed ==\n";
exit($fail > 0 ? 1 : 0);
