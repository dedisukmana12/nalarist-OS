<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Android_branding_schema — Idempotent PDO-based migration for Android branding columns in `setting`.
 *
 * Adds four columns to the per-tenant `setting` table that the Android App Factory requires.
 * All methods are idempotent: they check for column existence before each ALTER TABLE.
 *
 * Registered in Tenant_migration_runner as step: 20261210_android_branding_columns
 */
class Android_branding_schema
{
    /**
     * Checks whether a column already exists using SHOW COLUMNS (tenant DB context).
     */
    private static function columnExists(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `{$table}` LIKE :column");
        $stmt->execute([':column' => $column]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Step 20261210_android_branding_columns:
     * Adds Android branding columns to `setting` (per-tenant DB).
     *
     * Columns added:
     *   - warna_primer   VARCHAR(7)    — hex colour for primary theme
     *   - warna_aksen    VARCHAR(7)    — hex colour for accent theme
     *   - android_app_name VARCHAR(100) — app name shown in APK
     *   - android_build_enabled TINYINT(1) — whether APK build is enabled for this tenant
     *
     * @param PDO  $pdo   Active PDO connection to the tenant database.
     * @param bool $apply When false, describes actions without executing them (dry-run).
     * @return string[]   Log of actions taken or would-be-taken.
     */
    public static function applyBrandingColumnsWithPdo(PDO $pdo, bool $apply = true): array
    {
        $actions = [];

        $columnsToAdd = [
            'warna_primer'          => "`warna_primer` VARCHAR(7) NOT NULL DEFAULT '#0F5132' COMMENT 'Warna tema primer APK Android (hex)'",
            'warna_aksen'           => "`warna_aksen` VARCHAR(7) NOT NULL DEFAULT '#059669' COMMENT 'Warna tema aksen APK Android (hex)'",
            'android_app_name'      => '`android_app_name` VARCHAR(100) NULL COMMENT \'Nama APK Android white-label\'',
            'android_build_enabled' => '`android_build_enabled` TINYINT(1) NOT NULL DEFAULT 0 COMMENT \'Flag: APK build diaktifkan untuk tenant ini\'',
        ];

        foreach ($columnsToAdd as $col => $ddl) {
            if (self::columnExists($pdo, 'setting', $col)) {
                $actions[] = "OK setting.{$col} already exists";
                continue;
            }
            if (!$apply) {
                $actions[] = "WOULD ADD setting.{$col}";
                continue;
            }
            $pdo->exec("ALTER TABLE `setting` ADD COLUMN {$ddl}");
            $actions[] = "APPLIED ADD setting.{$col}";
        }

        return $actions;
    }
}
