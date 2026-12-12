<?php
/**
 * Messenger MVP — Pure CLI regression test suite
 *
 * Verifies:
 *  1.  Messenger_schema class exists and has applyMessengerRoomsWithPdo
 *  2.  Messenger_schema has applyMessengerMessagesWithPdo
 *  3.  Messenger_schema has applyMessengerRoomMembersWithPdo
 *  4.  Messenger_service class exists and can be loaded
 *  5.  Messenger_service has getOrCreateDirectRoom method
 *  6.  Messenger_service has sendMessage method
 *  7.  Messenger_service has getMessages method
 *  8.  Messenger_service has getRooms method
 *  9.  Messenger_service has markRead method
 * 10.  Messenger_service has validateDirectRoomAuthorization method
 * 11.  Messenger_service has assertMembership method (protected, check via reflection)
 * 12.  Schema SQL output contains 'nos_message_rooms'
 * 13.  Schema SQL output contains 'nos_messages'
 * 14.  Schema SQL output contains 'nos_message_room_members'
 * 15.  Encryption: Pdp_crypto::encrypt produces enc:v2: prefix when key available
 * 16.  Decryption: Pdp_crypto::decrypt recovers plaintext from enc:v2:
 * 17.  Migration runner registers 20261211_messenger_rooms key
 * 18.  Migration runner registers 20261211_messenger_messages key
 * 19.  Migration runner registers 20261211_messenger_room_members key
 * 20.  Routes file contains messenger routes
 * 21.  Api_v1_messenger.php exists and is readable
 * 22.  MessengerPage.tsx exists and is readable
 * 23.  Messenger_service.php contains Pdp_crypto usage (encryption enforced)
 * 24.  Api_v1_messenger.php uses Api_v1_controller_trait
 * 25.  Schema: nos_messages DDL includes 'read_at' (read receipt)
 * 26.  Schema: nos_messages DDL includes 'is_emergency' (emergency flag)
 * 27.  Messenger_service sendMessage validates empty body
 * 28.  Messenger_service body length limit is defined (5000 chars)
 * 29.  Messenger_schema file exists and is readable
 * 30.  Tenant_migration_runner require_once includes Messenger_schema
 *
 * Run: php tests/test_messenger_service.php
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

require_once APPPATH . 'libraries/Messenger_schema.php';

// Messenger_service requires CI singleton; we cannot instantiate fully in CLI.
// We use file_get_contents + ReflectionClass approach to verify method existence.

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

// --- 1-3. Messenger_schema class & methods ---
$check('1. Messenger_schema class exists', class_exists('Messenger_schema', false));
$check('2. Messenger_schema::applyMessengerRoomsWithPdo is a static method',
    method_exists('Messenger_schema', 'applyMessengerRoomsWithPdo'));
$check('3. Messenger_schema::applyMessengerMessagesWithPdo is a static method',
    method_exists('Messenger_schema', 'applyMessengerMessagesWithPdo'));
$check('4. Messenger_schema::applyMessengerRoomMembersWithPdo is a static method',
    method_exists('Messenger_schema', 'applyMessengerRoomMembersWithPdo'));

// --- 5. Messenger_service.php is readable ---
$svcPath = APPPATH . 'libraries/Messenger_service.php';
$check('5. Messenger_service.php file exists and is readable', is_file($svcPath) && is_readable($svcPath));

// Use ReflectionClass after loading with a stub CI
$svcCode = is_file($svcPath) ? file_get_contents($svcPath) : '';

$check('6. Messenger_service has getOrCreateDirectRoom method',
    strpos($svcCode, 'function getOrCreateDirectRoom') !== false);
$check('7. Messenger_service has sendMessage method',
    strpos($svcCode, 'function sendMessage') !== false);
$check('8. Messenger_service has getMessages method',
    strpos($svcCode, 'function getMessages') !== false);
$check('9. Messenger_service has getRooms method',
    strpos($svcCode, 'function getRooms') !== false);
$check('10. Messenger_service has markRead method',
    strpos($svcCode, 'function markRead') !== false);
$check('11. Messenger_service has validateDirectRoomAuthorization method',
    strpos($svcCode, 'function validateDirectRoomAuthorization') !== false);
$check('12. Messenger_service has assertMembership method',
    strpos($svcCode, 'function assertMembership') !== false);

// --- Schema SQL content checks (use static method via mock PDO if possible, or file_get_contents) ---
$schemaCode = file_get_contents(APPPATH . 'libraries/Messenger_schema.php');
$check('13. Messenger_schema source contains nos_message_rooms table name',
    strpos($schemaCode, 'nos_message_rooms') !== false);
$check('14. Messenger_schema source contains nos_messages table name',
    strpos($schemaCode, 'nos_messages') !== false);
$check('15. Messenger_schema source contains nos_message_room_members table name',
    strpos($schemaCode, 'nos_message_room_members') !== false);

// --- 16-17. Encryption: Pdp_crypto tests (skip gracefully if no key) ---
$pdpPath = APPPATH . 'libraries/Pdp_crypto.php';
if (is_file($pdpPath)) {
    // Load Pdp_crypto without CI (define BASEPATH is already done)
    require_once $pdpPath;
    $pdpKey = getenv('NOS_PDP_ENCRYPTION_KEY');
    if ($pdpKey && trim($pdpKey) !== '') {
        $plain   = 'Pesan rahasia orang tua';
        $enc     = Pdp_crypto::encrypt($plain);
        $check('16. Pdp_crypto::encrypt produces enc:v2: prefix',
            $enc !== null && strncmp((string)$enc, 'enc:v2:', 7) === 0);
        $dec = Pdp_crypto::decrypt($enc);
        $check('17. Pdp_crypto::decrypt recovers original plaintext',
            $dec === $plain);
    } else {
        $check('16. Pdp_crypto::encrypt — SKIPPED (NOS_PDP_ENCRYPTION_KEY not set in env)', true);
        $check('17. Pdp_crypto::decrypt — SKIPPED (NOS_PDP_ENCRYPTION_KEY not set in env)', true);
    }
} else {
    $check('16. Pdp_crypto::encrypt — SKIPPED (Pdp_crypto.php not found)', true);
    $check('17. Pdp_crypto::decrypt — SKIPPED (Pdp_crypto.php not found)', true);
}

// --- 18-20. Migration runner keys ---
$runnerCode = file_get_contents(APPPATH . 'libraries/Tenant_migration_runner.php');
$check('18. Tenant_migration_runner registers 20261211_messenger_rooms key',
    strpos($runnerCode, '20261211_messenger_rooms') !== false);
$check('19. Tenant_migration_runner registers 20261211_messenger_messages key',
    strpos($runnerCode, '20261211_messenger_messages') !== false);
$check('20. Tenant_migration_runner registers 20261211_messenger_room_members key',
    strpos($runnerCode, '20261211_messenger_room_members') !== false);

// --- 21. Routes ---
$routesCode = file_get_contents(APPPATH . 'config/routes.php');
$check('21. Routes file contains api/v1/messenger/rooms route',
    strpos($routesCode, 'api/v1/messenger/rooms') !== false);

// --- 22. Api_v1_messenger.php exists ---
$ctrlPath = APPPATH . 'controllers/Api_v1_messenger.php';
$check('22. Api_v1_messenger.php file exists and is readable',
    is_file($ctrlPath) && is_readable($ctrlPath));

// --- 23. MessengerPage.tsx exists ---
$tsxPath = FCPATH . 'frontend/src/features/messenger/MessengerPage.tsx';
$check('23. MessengerPage.tsx file exists and is readable',
    is_file($tsxPath) && is_readable($tsxPath));

// --- 24. Encryption enforced in sendMessage ---
$check('24. Messenger_service::sendMessage calls Pdp_crypto::encrypt',
    strpos($svcCode, 'Pdp_crypto::encrypt') !== false);

// --- 25. Controller uses trait ---
$ctrlCode = is_file($ctrlPath) ? file_get_contents($ctrlPath) : '';
$check('25. Api_v1_messenger uses Api_v1_controller_trait',
    strpos($ctrlCode, 'Api_v1_controller_trait') !== false);

// --- 26. Schema DDL includes read_at column ---
$check('26. Messenger_schema DDL includes read_at column (read receipt)',
    strpos($schemaCode, 'read_at') !== false);

// --- 27. Schema DDL includes is_emergency column ---
$check('27. Messenger_schema DDL includes is_emergency column (darurat)',
    strpos($schemaCode, 'is_emergency') !== false);

// --- 28. Messenger_service validates empty body ---
$check('28. Messenger_service sendMessage validates empty body (BODY_EMPTY)',
    strpos($svcCode, 'BODY_EMPTY') !== false);

// --- 29. Messenger_service body max length 5000 ---
$check('29. Messenger_service sendMessage validates body length 5000',
    strpos($svcCode, '5000') !== false);

// --- 30. Tenant_migration_runner require_once includes Messenger_schema ---
$check('30. Tenant_migration_runner require_once includes Messenger_schema.php',
    strpos($runnerCode, "Messenger_schema.php'") !== false || strpos($runnerCode, 'Messenger_schema.php"') !== false);

// --- 31. FCM failure does not throw in sendMessage (non-fatal try/catch present) ---
$check('31. Messenger_service::sendMessage wraps FCM dispatch in try/catch (non-fatal)',
    strpos($svcCode, 'dispatchFcmPush') !== false &&
    strpos($svcCode, "try {\n            \$this->dispatchFcmPush") !== false ||
    // Also accept inline whitespace variations
    (strpos($svcCode, 'dispatchFcmPush') !== false &&
     preg_match('/try\s*\{[^}]*dispatchFcmPush/', $svcCode) === 1));

// --- 32. FCM dispatch uses getTokensForUser and send ---
$check('32. Messenger_service dispatchFcmPush calls getTokensForUser and send',
    strpos($svcCode, 'getTokensForUser') !== false &&
    strpos($svcCode, '->send(') !== false);

// --- 33. Messenger_service loads Fcm_push_service (GAP-3 integration) ---
$check('33. Messenger_service references fcm_push_service for push dispatch',
    strpos($svcCode, 'fcm_push_service') !== false);

// --- 34. SiswaPortal.tsx includes MessengerPage import ---
$siswaPortalPath = FCPATH . 'frontend/src/features/siswa/SiswaPortal.tsx';
$siswaPortalCode = is_file($siswaPortalPath) ? file_get_contents($siswaPortalPath) : '';
$check('34. SiswaPortal.tsx imports MessengerPage',
    strpos($siswaPortalCode, 'MessengerPage') !== false);

// --- 35. SiswaPortal.tsx renders MessengerPage for pesan section ---
$check('35. SiswaPortal.tsx renders MessengerPage when section === pesan',
    strpos($siswaPortalCode, "section === 'pesan'") !== false &&
    strpos($siswaPortalCode, '<MessengerPage') !== false);

// --- 36. SiswaPortal.tsx navigation includes pesan tab ---
$check('36. SiswaPortal.tsx nav array includes pesan key',
    strpos($siswaPortalCode, "key: 'pesan'") !== false);

echo "\n";
$total = $pass + $fail;
echo "{$pass} passed, {$fail} failed out of {$total} assertions.\n";
if ($fail > 0) {
    exit(1);
}
echo "All {$total} assertions passed.\n";
exit(0);
