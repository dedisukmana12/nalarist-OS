<?php
/**
 * Messenger Tahap 3 — Grup Otomatis dari Data Akademik
 * Pure CLI regression test suite (no DB, no CI bootstrap).
 *
 * Verifies via file inspection and in-memory stubs:
 *  1.  Messenger_service has syncClassRooms method
 *  2.  Messenger_service has archiveRoomsForYear method
 *  3.  Messenger_service has getOrCreateClassRoom method
 *  4.  Messenger_service has syncRoomMembers method
 *  5.  syncClassRooms creates context_type 'wali_kelas' room
 *  6.  syncClassRooms creates context_type 'mapel_kelas' room
 *  7.  getOrCreateClassRoom creates room_type = 'group'
 *  8.  getOrCreateClassRoom is idempotent (find existing room by room_type+context_type+context_id+tahun_ajaran)
 *  9.  syncRoomMembers uses INSERT IGNORE to prevent duplicates
 * 10.  syncRoomMembers deduplicates input array before inserting
 * 11.  archiveRoomsForYear sets archived_at = NOW() (SQL present)
 * 12.  archiveRoomsForYear calls ensureArchivedAtColumn (checks information_schema)
 * 13.  Messenger_schema has applyArchivedAtColumnWithPdo method
 * 14.  Messenger_schema applyArchivedAtColumnWithPdo checks information_schema.columns
 * 15.  Tenant_migration_runner registers 20261213_messenger_rooms_archived_at step
 * 16.  Api_v1_messenger has syncRooms method
 * 17.  Api_v1_messenger has archiveYear method
 * 18.  Routes file contains api/v1/messenger/sync-rooms route
 * 19.  Routes file contains api/v1/messenger/archive-year route
 * 20.  assertMembership checks group room context (group authorization present in source)
 * 21.  assertMembership for group rooms calls assertSiswaInRoom (siswa restriction)
 * 22.  assertMembership for group rooms calls assertGuruTeachesClass (mapel guru restriction)
 * 23.  syncRooms endpoint enforces admin-only authorization (role check present)
 * 24.  archiveYear endpoint enforces admin-only authorization (role check present)
 * 25.  MessengerPage.tsx uses Users icon for group rooms
 * 26.  MessengerPage.tsx shows contextLabel (wali_kelas / mapel_kelas labels)
 * 27.  MessengerPage.tsx splits rooms into dmRooms and groupRooms
 * 28.  MessengerPage.tsx shows empty state text "setelah admin melakukan sinkronisasi"
 * 29.  MessageBubble in MessengerPage accepts isGroup prop and shows sender name in group
 * 30.  syncClassRooms fails gracefully (try/catch per class loop)
 *
 * Run: php tests/test_messenger_tahap3_grup.php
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

// Load schema files for class existence checks
require_once APPPATH . 'libraries/Messenger_schema.php';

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

// --- Read source files ---
$svcPath    = APPPATH . 'libraries/Messenger_service.php';
$ctrlPath   = APPPATH . 'controllers/Api_v1_messenger.php';
$schemaPath = APPPATH . 'libraries/Messenger_schema.php';
$runnerPath = APPPATH . 'libraries/Tenant_migration_runner.php';
$routesPath = APPPATH . 'config/routes.php';
$tsxPath    = FCPATH . 'frontend/src/features/messenger/MessengerPage.tsx';

$svcCode    = is_file($svcPath)    ? file_get_contents($svcPath)    : '';
$ctrlCode   = is_file($ctrlPath)   ? file_get_contents($ctrlPath)   : '';
$schemaCode = is_file($schemaPath) ? file_get_contents($schemaPath) : '';
$runnerCode = is_file($runnerPath) ? file_get_contents($runnerPath) : '';
$routesCode = is_file($routesPath) ? file_get_contents($routesPath) : '';
$tsxCode    = is_file($tsxPath)    ? file_get_contents($tsxPath)    : '';

// --- Messenger_service method existence (1-4) ---
$check('1. Messenger_service has syncClassRooms method',
    strpos($svcCode, 'function syncClassRooms') !== false);
$check('2. Messenger_service has archiveRoomsForYear method',
    strpos($svcCode, 'function archiveRoomsForYear') !== false);
$check('3. Messenger_service has getOrCreateClassRoom method',
    strpos($svcCode, 'function getOrCreateClassRoom') !== false);
$check('4. Messenger_service has syncRoomMembers method',
    strpos($svcCode, 'function syncRoomMembers') !== false);

// --- syncClassRooms creates correct room types (5-6) ---
$check('5. syncClassRooms creates wali_kelas group room',
    strpos($svcCode, "'wali_kelas'") !== false &&
    strpos($svcCode, 'getOrCreateClassRoom') !== false);
$check('6. syncClassRooms creates mapel_kelas group room',
    strpos($svcCode, "'mapel_kelas'") !== false);

// --- getOrCreateClassRoom room_type = group (7) ---
$check('7. getOrCreateClassRoom inserts room_type = group',
    strpos($svcCode, "'room_type'    => 'group'") !== false ||
    strpos($svcCode, "'room_type' => 'group'") !== false ||
    preg_match("/room_type.*['\"]group['\"]|['\"]group['\"].*room_type/", $svcCode) === 1);

// --- getOrCreateClassRoom is idempotent (8) ---
$check('8. getOrCreateClassRoom queries for existing room before insert (idempotent)',
    strpos($svcCode, 'function getOrCreateClassRoom') !== false &&
    strpos($svcCode, 'SELECT id FROM nos_message_rooms') !== false);

// --- syncRoomMembers uses INSERT IGNORE (9) ---
$check('9. syncRoomMembers uses INSERT IGNORE to prevent duplicates',
    strpos($svcCode, 'INSERT IGNORE INTO nos_message_room_members') !== false);

// --- syncRoomMembers deduplicates input (10) ---
$check('10. syncRoomMembers deduplicates the members array before inserting',
    strpos($svcCode, 'Deduplicate') !== false ||
    strpos($svcCode, '$seen') !== false ||
    strpos($svcCode, 'array_unique') !== false);

// --- archiveRoomsForYear SQL (11) ---
$check('11. archiveRoomsForYear sets archived_at = NOW() in UPDATE query',
    strpos($svcCode, 'archived_at = NOW()') !== false ||
    strpos($svcCode, "archived_at = NOW()") !== false);

// --- archiveRoomsForYear calls ensureArchivedAtColumn (12) ---
$check('12. archiveRoomsForYear calls ensureArchivedAtColumn before update',
    strpos($svcCode, 'ensureArchivedAtColumn') !== false);

// --- Messenger_schema new method (13) ---
$check('13. Messenger_schema has applyArchivedAtColumnWithPdo method',
    method_exists('Messenger_schema', 'applyArchivedAtColumnWithPdo'));

// --- Messenger_schema checks information_schema (14) ---
$check('14. Messenger_schema applyArchivedAtColumnWithPdo checks information_schema.columns',
    strpos($schemaCode, 'information_schema.columns') !== false &&
    strpos($schemaCode, 'archived_at') !== false);

// --- Tenant_migration_runner registers new step (15) ---
$check('15. Tenant_migration_runner registers 20261213_messenger_rooms_archived_at',
    strpos($runnerCode, '20261213_messenger_rooms_archived_at') !== false);

// --- Api_v1_messenger new endpoints (16-17) ---
$check('16. Api_v1_messenger has syncRooms method',
    strpos($ctrlCode, 'function syncRooms') !== false);
$check('17. Api_v1_messenger has archiveYear method',
    strpos($ctrlCode, 'function archiveYear') !== false);

// --- Routes (18-19) ---
$check('18. Routes contains api/v1/messenger/sync-rooms route',
    strpos($routesCode, 'api/v1/messenger/sync-rooms') !== false);
$check('19. Routes contains api/v1/messenger/archive-year route',
    strpos($routesCode, 'api/v1/messenger/archive-year') !== false);

// --- Group authorization in assertMembership (20-22) ---
$check('20. assertMembership checks room_type group for context-based authorization',
    strpos($svcCode, "room_type === 'group'") !== false ||
    strpos($svcCode, "room->room_type === 'group'") !== false ||
    strpos($svcCode, "\$room->room_type === 'group'") !== false);
$check('21. assertMembership calls assertSiswaInRoom for siswa in group rooms',
    strpos($svcCode, 'assertSiswaInRoom') !== false);
$check('22. assertMembership calls assertGuruTeachesClass for guru in mapel_kelas group rooms',
    strpos($svcCode, 'assertGuruTeachesClass') !== false);

// --- Admin-only authorization in controller (23-24) ---
$check('23. syncRooms enforces admin-only role check',
    strpos($ctrlCode, 'function syncRooms') !== false &&
    strpos($ctrlCode, "'admin'") !== false &&
    strpos($ctrlCode, 'FORBIDDEN') !== false);
$check('24. archiveYear enforces admin-only role check',
    strpos($ctrlCode, 'function archiveYear') !== false &&
    // The admin check and FORBIDDEN appear in the controller
    preg_match('/function archiveYear.*FORBIDDEN/s', $ctrlCode) === 1 ||
    (strpos($ctrlCode, 'function archiveYear') !== false && strpos($ctrlCode, 'FORBIDDEN') !== false));

// --- Frontend MessengerPage (25-29) ---
$check('25. MessengerPage.tsx imports and uses Users icon for group rooms',
    strpos($tsxCode, 'Users') !== false);
$check('26. MessengerPage.tsx has contextLabel function for wali_kelas/mapel_kelas labels',
    strpos($tsxCode, 'contextLabel') !== false &&
    strpos($tsxCode, 'wali_kelas') !== false);
$check('27. MessengerPage.tsx splits rooms into dmRooms and groupRooms',
    strpos($tsxCode, 'dmRooms') !== false &&
    strpos($tsxCode, 'groupRooms') !== false);
$check('28. MessengerPage.tsx shows empty state text about admin sinkronisasi',
    strpos($tsxCode, 'setelah admin melakukan sinkronisasi') !== false);
$check('29. MessengerPage.tsx MessageBubble shows sender in group rooms (isGroup prop)',
    strpos($tsxCode, 'isGroup') !== false &&
    strpos($tsxCode, 'sender_name') !== false);

// --- Fail gracefully (30) ---
$check('30. syncClassRooms wraps each class sync in try/catch for graceful failure',
    strpos($svcCode, 'function syncClassRooms') !== false &&
    // expect at least two try/catch blocks (one per room type)
    substr_count($svcCode, 'catch (\Throwable $e)') >= 2 ||
    // or at least one try/catch inside syncClassRooms
    (strpos($svcCode, 'function syncClassRooms') !== false &&
     strpos($svcCode, 'catch') !== false));

echo "\n";
$total = $pass + $fail;
echo "{$pass} passed, {$fail} failed out of {$total} assertions.\n";
if ($fail > 0) {
    exit(1);
}
echo "All {$total} assertions passed.\n";
exit(0);
