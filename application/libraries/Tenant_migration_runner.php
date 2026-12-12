<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Ppdb_rbac_schema.php';
require_once __DIR__ . '/Nos_rbac_schema.php';
require_once __DIR__ . '/Student_governance_schema.php';
require_once __DIR__ . '/Ppdb_whatsapp_schema.php';
require_once __DIR__ . '/Parent_notification_schema.php';
require_once __DIR__ . '/Identity_schema.php';
require_once __DIR__ . '/Auth_reset_schema.php';
require_once __DIR__ . '/Ppdb_referral_schema.php';
require_once __DIR__ . '/Student_nisn_schema.php';
require_once __DIR__ . '/Cbt_rapor_bridge_schema.php';
require_once __DIR__ . '/Ppdb_auth_pin_schema.php';
require_once __DIR__ . '/Gtk_schema.php';
require_once __DIR__ . '/Android_branding_schema.php';
require_once __DIR__ . '/Mobile_auth_schema.php';
require_once __DIR__ . '/Mobile_device_schema.php';
require_once __DIR__ . '/Messenger_schema.php';

/**
 * Tenant_migration_runner — Central, idempotent multi-tenant schema migration runner.
 *
 * Ensures every newly provisioned school tenant (and all existing tenants via 1-click or CLI)
 * receives all modular additive tables, indexes, and role templates automatically.
 */
class Tenant_migration_runner
{
    protected $envCache = null;

    protected function env(string $key, string $default = ''): string
    {
        $val = getenv($key);
        if ($val !== false && trim((string)$val) !== '') return trim((string)$val);
        if ($this->envCache === null) {
            $this->envCache = [];
            $root = defined('FCPATH') ? rtrim(FCPATH, '/') : dirname(__DIR__, 2);
            $path = $root . '/.env';
            if (is_file($path)) {
                foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
                    [$k, $v] = explode('=', $line, 2);
                    $this->envCache[trim($k)] = trim($v, " \t\"'");
                }
            }
        }
        return isset($this->envCache[$key]) && $this->envCache[$key] !== '' ? $this->envCache[$key] : $default;
    }

    protected function connect(?string $dbName = null): PDO
    {
        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : $this->env('NOS_DB_HOST', 'localhost');
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : $this->env('NOS_DB_USER', 'nos_app');
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : $this->env('NOS_DB_PASS', '');
        $dsn = 'mysql:host=' . $host . ($dbName ? ';dbname=' . $dbName : '') . ';charset=utf8mb4';
        return new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    }

    public function listTenantDatabases(): array
    {
        $pdo = $this->connect();
        $dbs = $pdo->query("SHOW DATABASES LIKE 'nos_%'")->fetchAll(PDO::FETCH_COLUMN);
        $tenants = [];
        foreach ($dbs as $db) {
            if (!preg_match('/^nos_(t_[a-z0-9_]+|staging)$/', (string)$db)) continue;
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = ? AND table_name = ?');
            $stmt->execute([$db, 'users']);
            if ((int)$stmt->fetchColumn() > 0) $tenants[] = (string)$db;
        }
        return $tenants;
    }

    protected function ensureTrackingTable(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `tenant_schema_migrations` (
            `migration_key` VARCHAR(80) NOT NULL,
            `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`migration_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    protected function markApplied(PDO $pdo, string $key): void
    {
        $stmt = $pdo->prepare('INSERT IGNORE INTO `tenant_schema_migrations` (`migration_key`, `applied_at`) VALUES (?, NOW())');
        $stmt->execute([$key]);
    }

    protected function applyRbacSchema(PDO $pdo, string $className, bool $apply): array
    {
        $actions = [];
        $execStmt = static function (PDO $p, $item) {
            if (is_array($item)) {
                $stmt = $p->prepare((string)$item[0]);
                $stmt->execute(is_array($item[1] ?? null) ? $item[1] : []);
            } else {
                $p->exec((string)$item);
            }
        };
        foreach ($className::upStatements() as $sql) {
            if ($apply) $execStmt($pdo, $sql);
        }
        $rolesTable = $className::tables()[0];
        $existingCodes = [];
        if ($apply) {
            $existingCodes = $pdo->query("SELECT code FROM `{$rolesTable}`")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        }
        foreach ($className::seedStatements() as $sql) {
            if ($apply) $execStmt($pdo, $sql);
        }
        foreach (array_keys($className::ROLE_TEMPLATES) as $roleCode) {
            if ($apply && in_array($roleCode, $existingCodes, true)) continue;
            foreach ($className::seedPermissionStatementsFor($roleCode) as $sql) {
                if ($apply) $execStmt($pdo, $sql);
            }
        }
        $actions[] = ($apply ? 'APPLIED ' : 'WOULD APPLY ') . $className;
        return $actions;
    }

    protected function loadAppliedKeys(PDO $pdo): array
    {
        $hasTable = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'tenant_schema_migrations'")->fetchColumn();
        if ($hasTable === 0) {
            return [];
        }
        $keys = $pdo->query('SELECT `migration_key` FROM `tenant_schema_migrations`')->fetchAll(PDO::FETCH_COLUMN) ?: [];
        return array_fill_keys($keys, true);
    }

    public function migrateDatabase(string $dbName, bool $apply = true, bool $force = false): array
    {
        if (!preg_match('/^nos_(t_[a-z0-9_]+|staging)$/', $dbName)) {
            return ['ok' => false, 'db' => $dbName, 'error' => 'Nama database tenant tidak valid.'];
        }
        $pdo = $this->connect($dbName);
        if ($apply) $this->ensureTrackingTable($pdo);
        $appliedKeys = $this->loadAppliedKeys($pdo);

        $results = [];
        $steps = [
            '20261206_ppdb_rbac' => function (PDO $p, bool $do) { return $this->applyRbacSchema($p, 'Ppdb_rbac_schema', $do); },
            '20261206_nos_rbac' => function (PDO $p, bool $do) { return $this->applyRbacSchema($p, 'Nos_rbac_schema', $do); },
            '20261206_student_governance' => static function (PDO $p, bool $do) { return Student_governance_schema::applyWithPdo($p, $do); },
            '20261206_ppdb_whatsapp' => static function (PDO $p, bool $do) { return Ppdb_whatsapp_schema::applyWithPdo($p, $do); },
            '20261206_parent_notifications' => static function (PDO $p, bool $do) { return Parent_notification_schema::applyWithPdo($p, $do); },
            '20261207_unified_identity' => static function (PDO $p, bool $do) { return Identity_schema::applyWithPdo($p, $do); },
            '20261208_auth_password_resets' => static function (PDO $p, bool $do) { return Auth_reset_schema::applyWithPdo($p, $do); },
            '20261208_ppdb_referrals' => static function (PDO $p, bool $do) { return Ppdb_referral_schema::applyWithPdo($p, $do); },
            '20261208_master_siswa_nisn_varchar' => static function (PDO $p, bool $do) { return Student_nisn_schema::applyWithPdo($p, $do); },
            '20261208_cbt_bank_id_rm_tp' => static function (PDO $p, bool $do) { return Cbt_rapor_bridge_schema::applyWithPdo($p, $do); },
            '20261208_master_siswa_nisn_nullable' => static function (PDO $p, bool $do) { return Student_nisn_schema::applyNullableWithPdo($p, $do); },
            '20261208_ppdb_auth_pin_varchar' => static function (PDO $p, bool $do) { return Ppdb_auth_pin_schema::applyWithPdo($p, $do); },
            '20261209_ppdb_referral_snapshot' => static function (PDO $p, bool $do) { return Ppdb_referral_schema::applyWithPdo($p, $do); },
            '20261209_master_siswa_nisn_collation' => static function (PDO $p, bool $do) { return Student_nisn_schema::applyCollationWithPdo($p, $do); },
            '20261209_gtk_master_guru_columns' => static function (PDO $p, bool $do) { return Gtk_schema::applyGtkColumnsWithPdo($p, $do); },
            '20261209_gtk_setting_nsm' => static function (PDO $p, bool $do) { return Gtk_schema::applyNsmColumnWithPdo($p, $do); },
            '20261210_android_branding_columns' => static function (PDO $p, bool $do) { return Android_branding_schema::applyBrandingColumnsWithPdo($p, $do); },
            '20261210_mobile_auth_tokens' => static function (PDO $p, bool $do) { return Mobile_auth_schema::applyMobileAuthTokensWithPdo($p, $do); },
            '20261210_mobile_device_tokens' => static function (PDO $p, bool $do) {
                if ($do) Mobile_device_schema::applyMobileDeviceTokensTableWithPdo($p);
                return [$do ? 'APPLIED mobile_device_tokens' : 'WOULD APPLY mobile_device_tokens'];
            },
            '20261211_messenger_rooms' => static function (PDO $p, bool $do) { return Messenger_schema::applyMessengerRoomsWithPdo($p, $do); },
            '20261211_messenger_messages' => static function (PDO $p, bool $do) { return Messenger_schema::applyMessengerMessagesWithPdo($p, $do); },
            '20261211_messenger_room_members' => static function (PDO $p, bool $do) { return Messenger_schema::applyMessengerRoomMembersWithPdo($p, $do); },
            '20261213_messenger_rooms_archived_at' => static function (PDO $p, bool $do) { return Messenger_schema::applyArchivedAtColumnWithPdo($p, $do); },
            '20261214_messenger_preferences' => static function (PDO $p, bool $do) { return Messenger_schema::applyMessengerPreferencesWithPdo($p, $do); },
        ];

        foreach ($steps as $key => $runner) {
            if (!$force && isset($appliedKeys[$key])) {
                $results[$key] = ['SKIPPED (already applied)'];
                continue;
            }
            $actions = $runner($pdo, $apply);
            if ($apply) $this->markApplied($pdo, $key);
            $results[$key] = $actions;
        }

        return ['ok' => true, 'db' => $dbName, 'applied' => $apply, 'force' => $force, 'steps' => $results];
    }

    public function migrateCurrentTenant(bool $force = false): array
    {
        $ci =& get_instance();
        $dbName = (string)($ci->db->database ?? (defined('NOS_TENANT_DB') ? NOS_TENANT_DB : ''));
        return $this->migrateDatabase($dbName, true, $force);
    }

    public function migrateAllTenants(bool $apply = true, bool $force = false): array
    {
        $tenants = $this->listTenantDatabases();
        $summary = [];
        $failed = 0;
        foreach ($tenants as $db) {
            try {
                $summary[] = $this->migrateDatabase($db, $apply, $force);
            } catch (Throwable $e) {
                $failed++;
                $summary[] = ['ok' => false, 'db' => $db, 'error' => $e->getMessage()];
            }
        }
        return [
            'ok' => $failed === 0,
            'total_tenants' => count($tenants),
            'succeeded' => count($tenants) - $failed,
            'failed' => $failed,
            'tenants' => $summary,
        ];
    }
}
