<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Android_build_schema — Idempotent PDO-based migration for Android build tracking columns
 * in `saas_tenants` (nos_saas_master).
 *
 * IMPORTANT: `saas_tenants` lives in `nos_saas_master`, NOT in a tenant DB.
 * The PDO instance passed to applyAndroidBuildColumnsWithPdo() MUST be a connection to
 * `nos_saas_master`. This schema class is integrated into Saas_backoffice_service::ensureMasterSchema()
 * and is NOT registered in Tenant_migration_runner (which only handles per-tenant DBs).
 *
 * Columns added to saas_tenants:
 *   android_build_status        ENUM('none','pending','building','ready','failed','artifact_deleted')
 *   android_build_requested_at  DATETIME NULL
 *   android_build_completed_at  DATETIME NULL
 *   android_apk_url_siswa       TEXT NULL
 *   android_apk_url_guru        TEXT NULL
 *   android_apk_url_orangtua    TEXT NULL
 *   android_build_version       VARCHAR(20) NULL
 *   android_build_error         TEXT NULL
 *   apk_sha256_siswa            VARCHAR(64) NULL
 *   apk_sha256_guru             VARCHAR(64) NULL
 *   apk_sha256_orangtua         VARCHAR(64) NULL
 */
class Android_build_schema
{
    /**
     * Checks whether a column already exists in saas_tenants using SHOW COLUMNS.
     */
    private static function columnExists(PDO $pdo, string $column): bool
    {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `saas_tenants` LIKE :column");
        $stmt->execute([':column' => $column]);
        return $stmt->fetchColumn() !== false;
    }

    /**
     * Idempotent: checks SHOW COLUMNS before each ALTER TABLE and skips if already present.
     *
     * @param PDO  $pdo   Active PDO connection to `nos_saas_master`.
     * @param bool $apply When false, dry-run only (describe actions without executing).
     * @return string[]   Log of actions taken or would-be-taken.
     */
    public static function applyAndroidBuildColumnsWithPdo(PDO $pdo, bool $apply = true): array
    {
        $actions = [];

        $columnsToAdd = [
            'android_build_status'       => "`android_build_status` ENUM('none','pending','building','ready','failed','artifact_deleted') NOT NULL DEFAULT 'none' COMMENT 'Status build APK Android'",
            'android_build_requested_at' => '`android_build_requested_at` DATETIME NULL COMMENT \'Waktu permintaan build APK\'',
            'android_build_completed_at' => '`android_build_completed_at` DATETIME NULL COMMENT \'Waktu build APK selesai\'',
            'android_apk_url_siswa'      => '`android_apk_url_siswa` TEXT NULL COMMENT \'Path R2 APK Siswa\'',
            'android_apk_url_guru'       => '`android_apk_url_guru` TEXT NULL COMMENT \'Path R2 APK Guru\'',
            'android_apk_url_orangtua'   => '`android_apk_url_orangtua` TEXT NULL COMMENT \'Path R2 APK Orang Tua\'',
            'android_build_version'      => '`android_build_version` VARCHAR(20) NULL COMMENT \'Versi build APK terakhir\'',
            'android_build_error'        => '`android_build_error` TEXT NULL COMMENT \'Pesan error build terakhir jika gagal\'',
            'apk_sha256_siswa'           => '`apk_sha256_siswa` VARCHAR(64) NULL COMMENT \'SHA-256 checksum APK Siswa\'',
            'apk_sha256_guru'            => '`apk_sha256_guru` VARCHAR(64) NULL COMMENT \'SHA-256 checksum APK Guru\'',
            'apk_sha256_orangtua'        => '`apk_sha256_orangtua` VARCHAR(64) NULL COMMENT \'SHA-256 checksum APK Orang Tua\'',
        ];

        foreach ($columnsToAdd as $col => $ddl) {
            if (self::columnExists($pdo, $col)) {
                $actions[] = "OK saas_tenants.{$col} already exists";
                continue;
            }
            if (!$apply) {
                $actions[] = "WOULD ADD saas_tenants.{$col}";
                continue;
            }
            $pdo->exec("ALTER TABLE `saas_tenants` ADD COLUMN {$ddl}");
            $actions[] = "APPLIED ADD saas_tenants.{$col}";
        }

        return $actions;
    }
}
