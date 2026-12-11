<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mobile_device_schema — Idempotent PDO-based migration for the `mobile_device_tokens` table.
 *
 * Registered in Tenant_migration_runner as step: 20261210_mobile_device_tokens
 *
 * Stores FCM device tokens for push notification delivery to Android APK users (WF-04).
 * Tokens are tenant-scoped — each tenant database holds its own device token records.
 */
class Mobile_device_schema
{
    /**
     * Create mobile_device_tokens if it does not already exist.
     * Idempotent: safe to call multiple times.
     *
     * @param PDO $pdo Active PDO connection to the tenant database.
     * @return void
     */
    public static function applyMobileDeviceTokensTableWithPdo(PDO $pdo): void
    {
        $pdo->exec("CREATE TABLE IF NOT EXISTS `mobile_device_tokens` (
            `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `user_id`     INT NOT NULL,
            `fcm_token`   VARCHAR(500) NOT NULL,
            `device_info` VARCHAR(255) NOT NULL DEFAULT '',
            `app_role`    ENUM('siswa','guru','orangtua') NOT NULL,
            `tenant_db`   VARCHAR(64) NOT NULL,
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `revoked_at`  DATETIME NULL DEFAULT NULL,
            INDEX `idx_user_id` (`user_id`),
            INDEX `idx_fcm_token` (`fcm_token`(100)),
            INDEX `idx_tenant_db` (`tenant_db`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}
