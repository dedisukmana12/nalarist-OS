<?php
/**
 * Messenger Tahap 1 — FCM Push Notification untuk Event Presensi
 *
 * Verifies (pure CLI, no DB needed):
 *  1.  Presensi_model source contains dispatchPresensiEventFcm method
 *  2.  dispatchPresensiEventFcm is called from enqueueStudentEventWa
 *  3.  dispatchPresensiEventFcm wraps FCM in try/catch (fail-graceful)
 *  4.  FCM failure does not propagate — catches Throwable and logs warning
 *  5.  Toggle check present: FCM skips when toggle is off (same toggle as WA)
 *  6.  Event 'masuk_tepat' body contains 'tiba di sekolah' + jam
 *  7.  Event 'masuk_telat' body contains 'terlambat' + menit
 *  8.  Event 'pulang' body contains 'meninggalkan sekolah'
 *  9.  Event 'izin_pulang' body contains 'izin pulang lebih awal'
 * 10.  Event 'cutoff_alfa' body contains 'belum tercatat hadir'
 * 11.  Event 'bolos_kbm' body contains 'tidak hadir di jam pelajaran'
 * 12.  FCM data payload contains 'type', 'event', 'id_siswa' keys
 * 13.  School name sourced from $setting->sekolah (not hardcoded string)
 * 14.  getTokensForUser called with 'orangtua' role for parent push
 * 15.  dispatchGuruKelasKosongFcm method exists (guru notification)
 * 16.  dispatchGuruKelasKosongFcm checks notif_guru_kelas_kosong toggle
 * 17.  dispatchGuruKelasKosongFcm looks up id_user from master_guru
 * 18.  dispatchGuruKelasKosongFcm called from sendTeacherEmptyClassReminder
 * 19.  getTokensForUser called with 'guru' role in guru FCM dispatch
 * 20.  WA outbox logic is untouched (enqueueWa still present in enqueueStudentEventWa)
 * 21.  dispatchPresensiEventFcm is called BEFORE the WA-template empty guard (B1 fix)
 *
 * Run: php tests/test_messenger_tahap1_presensi.php
 */

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "CLI only\n");
    exit(1);
}

error_reporting(E_ALL);
ini_set('display_errors', '1');

// Guard: refuse to run against live DB
$testDb = (string)getenv('NOS_TEST_DB');
if ($testDb !== '') {
    if (strpos($testDb, 'nos_test_') !== 0 && strpos($testDb, 'nos_ci_') !== 0) {
        fwrite(STDERR, "BLOCKED: NOS_TEST_DB='{$testDb}' does not have required nos_test_/nos_ci_ prefix. Refusing to run.\n");
        exit(2);
    }
}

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

$modelPath = APPPATH . 'models/Presensi_model.php';
$src = is_file($modelPath) ? (string)file_get_contents($modelPath) : '';

// Helper: extract source between two positional markers (by string search)
$between = static function (string $a, string $b, string $haystack): string {
    $posA = strpos($haystack, $a);
    if ($posA === false) return '';
    $offset = $posA + strlen($a);
    $posB   = $b !== '' ? strpos($haystack, $b, $offset) : strlen($haystack);
    if ($posB === false) $posB = strlen($haystack);
    return substr($haystack, $posA, $posB - $posA);
};

// Extract bodies by searching for function names as anchors
$enqueueBody       = $between('function enqueueStudentEventWa', 'function processGateScan', $src);
$dispatchParentBody = $between('function dispatchPresensiEventFcm', 'function dispatchGuruKelasKosongFcm', $src);
$dispatchGuruBody  = $between('function dispatchGuruKelasKosongFcm', '// ========================================= FASE 2', $src);
if ($dispatchGuruBody === '') {
    // fallback: use a generous slice after function definition
    $posG = strpos($src, 'function dispatchGuruKelasKosongFcm');
    $dispatchGuruBody = $posG !== false ? substr($src, $posG, 3000) : '';
}
$sendTeacherBody = $between('function sendTeacherEmptyClassReminder', '// ========================================= FASE 3', $src);

// ---- 1. dispatchPresensiEventFcm method exists ----
$check('1.  dispatchPresensiEventFcm method defined in Presensi_model',
    strpos($src, 'function dispatchPresensiEventFcm') !== false);

// ---- 2. enqueueStudentEventWa calls dispatchPresensiEventFcm ----
$check('2.  enqueueStudentEventWa calls dispatchPresensiEventFcm',
    strpos($enqueueBody, 'dispatchPresensiEventFcm') !== false);

// ---- 3. dispatchPresensiEventFcm wraps in try/catch ----
$check('3.  dispatchPresensiEventFcm has try/catch for fail-graceful behavior',
    strpos($dispatchParentBody, 'try {') !== false || strpos($dispatchParentBody, 'try{') !== false);

// ---- 4. dispatchPresensiEventFcm catches Throwable and logs warning ----
$check('4.  dispatchPresensiEventFcm catches Throwable and logs warning (not rethrow)',
    strpos($dispatchParentBody, 'dispatchPresensiEventFcm warning') !== false);

// ---- 5. Toggle guard present in dispatchPresensiEventFcm ----
$check('5.  dispatchPresensiEventFcm checks toggle guard (same toggle field as WA)',
    strpos($dispatchParentBody, '$toggle') !== false);

// ---- 6-11. Event body messages ----
$check('6.  masuk_tepat body contains \'tiba di sekolah\'',
    strpos($dispatchParentBody, 'tiba di sekolah') !== false);

$check('7.  masuk_telat body contains \'terlambat\'',
    strpos($dispatchParentBody, 'terlambat') !== false);

$check('8.  pulang body contains \'meninggalkan sekolah\'',
    strpos($dispatchParentBody, 'meninggalkan sekolah') !== false);

$check('9.  izin_pulang body contains \'izin pulang lebih awal\'',
    strpos($dispatchParentBody, 'izin pulang lebih awal') !== false);

$check('10. cutoff_alfa body contains \'belum tercatat hadir\'',
    strpos($dispatchParentBody, 'belum tercatat hadir') !== false);

$check('11. bolos_kbm body contains \'tidak hadir di jam pelajaran\'',
    strpos($dispatchParentBody, 'tidak hadir di jam pelajaran') !== false);

// ---- 12. FCM data payload has type, event, id_siswa ----
$check('12. FCM data payload contains type, event, id_siswa keys',
    strpos($dispatchParentBody, "'type'") !== false &&
    strpos($dispatchParentBody, "'event'") !== false &&
    strpos($dispatchParentBody, "'id_siswa'") !== false);

// ---- 13. School name from $setting->sekolah (not hardcoded literal) ----
$check('13. School name sourced from $setting->sekolah via $namaSekolah (not hardcoded)',
    strpos($dispatchParentBody, '$setting->sekolah') !== false &&
    strpos($dispatchParentBody, '$namaSekolah') !== false);

// ---- 14. getTokensForUser called with 'orangtua' role ----
$check('14. getTokensForUser called with \'orangtua\' role for parent push',
    strpos($dispatchParentBody, "'orangtua'") !== false &&
    strpos($dispatchParentBody, 'getTokensForUser') !== false);

// ---- 15. dispatchGuruKelasKosongFcm method exists ----
$check('15. dispatchGuruKelasKosongFcm method defined in Presensi_model',
    strpos($src, 'function dispatchGuruKelasKosongFcm') !== false);

// ---- 16. dispatchGuruKelasKosongFcm checks notif_guru_kelas_kosong toggle ----
$check('16. dispatchGuruKelasKosongFcm checks notif_guru_kelas_kosong toggle',
    strpos($dispatchGuruBody, 'notif_guru_kelas_kosong') !== false);

// ---- 17. dispatchGuruKelasKosongFcm looks up id_user from master_guru ----
$check('17. dispatchGuruKelasKosongFcm queries master_guru for id_user',
    strpos($dispatchGuruBody, 'master_guru') !== false &&
    strpos($dispatchGuruBody, 'id_user') !== false);

// ---- 18. sendTeacherEmptyClassReminder calls dispatchGuruKelasKosongFcm ----
$check('18. sendTeacherEmptyClassReminder calls dispatchGuruKelasKosongFcm',
    strpos($sendTeacherBody, 'dispatchGuruKelasKosongFcm') !== false);

// ---- 19. getTokensForUser called with 'guru' role in guru FCM dispatch ----
$check('19. getTokensForUser called with \'guru\' role in dispatchGuruKelasKosongFcm',
    strpos($dispatchGuruBody, "'guru'") !== false &&
    strpos($dispatchGuruBody, 'getTokensForUser') !== false);

// ---- 20. WA logic untouched — enqueueWa still called in enqueueStudentEventWa ----
$check('20. WA logic preserved: enqueueWa still called inside enqueueStudentEventWa',
    strpos($enqueueBody, '$this->enqueueWa(') !== false);

// ---- 21. B1 fix: dispatchPresensiEventFcm appears before 'if ($tpl === \'\')' guard ----
// FCM must fire even when WA template is empty; the call must precede the WA-template guard.
$fcmCallPos   = strpos($enqueueBody, 'dispatchPresensiEventFcm');
$tplGuardPos  = strpos($enqueueBody, "if (\$tpl === '')");
$check('21. dispatchPresensiEventFcm called before WA-template empty guard (B1 fix)',
    $fcmCallPos !== false && $tplGuardPos !== false && $fcmCallPos < $tplGuardPos);

echo "\n";
$total = $pass + $fail;
echo "{$pass} passed, {$fail} failed out of {$total} assertions.\n";
if ($fail > 0) {
    exit(1);
}
echo "All {$total} assertions passed.\n";
exit(0);
