<?php
/**
 * Runs Phase 2/4/5/6 regressions with an isolated demo student account.
 * Production is used only for the suites' read-only cross-tenant GET checks.
 */
if (PHP_SAPI !== 'cli') exit("CLI only\n");

$root = dirname(__DIR__, 2);
$env = parse_ini_file($root . '/.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$suffix = strtoupper(bin2hex(random_bytes(6))) . getmypid();
$username = 'regression_siswa_' . strtolower($suffix);
$password = bin2hex(random_bytes(16));
$groupId = (int)$pdo->query("SELECT id FROM groups WHERE name = 'siswa'")->fetchColumn();
$pdo->prepare('INSERT INTO users (ip_address, username, password, email, created_on, active, first_name, last_name) VALUES (?, ?, ?, ?, ?, 1, ?, ?)')
    ->execute(['127.0.0.1', $username, password_hash($password, PASSWORD_DEFAULT), $username . '@example.invalid', time(), 'Regression', 'Siswa']);
$userId = (int)$pdo->lastInsertId();
$pdo->prepare('INSERT INTO users_groups (user_id, group_id) VALUES (?, ?)')->execute([$userId, $groupId]);

register_shutdown_function(static function () use ($pdo, $userId): void {
    $pdo->prepare('DELETE FROM log WHERE id_user = ?')->execute([$userId]);
    $pdo->prepare('DELETE FROM users_groups WHERE user_id = ?')->execute([$userId]);
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
});

putenv('NOS_TEST_STUDENT_HOST=demo.nos.mabojongjati.duckdns.org');
putenv('NOS_TEST_STUDENT_IDENTITY=' . $username);
putenv('NOS_TEST_STUDENT_PASSWORD=' . $password);

$suites = [
    'Phase 2 / Pilot 1' => 'test_modern_phase2_pilot1_e2e.php',
    'Phase 4' => 'test_modern_phase4_e2e.php',
    'Phase 5' => 'test_modern_phase5_master_e2e.php',
    'Phase 6' => 'test_modern_phase6_cbt_rapor_e2e.php',
];
foreach ($suites as $label => $file) {
    echo "\n===== $label =====\n";
    passthru(PHP_BINARY . ' ' . escapeshellarg($root . '/tests/' . $file), $code);
    if ($code !== 0) {
        fwrite(STDERR, "$label failed with exit code $code\n");
        exit(1);
    }
}
echo "\nDemo-auth regression suites passed; isolated student cleaned by shutdown handler.\n";
