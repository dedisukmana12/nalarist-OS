<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mobile_auth_schema — Idempotent PDO-based migration for the `mobile_auth_tokens` table
 * in a tenant database (nos_t_*).
 *
 * Registered in Tenant_migration_runner as step: 20261210_mobile_auth_tokens
 *
 * Table stores hashed refresh tokens for APK Bearer-token authentication (WF-04).
 * Raw tokens are never persisted — only their SHA-256 hash is stored (token_hash).
 */
class Mobile_auth_schema
{
    /**
     * Idempotent: creates mobile_auth_tokens if it does not exist.
     * Uses CREATE TABLE IF NOT EXISTS, so calling this method twice is safe.
     *
     * @param PDO  $pdo   Active PDO connection to the tenant database.
     * @param bool $apply When false, dry-run only (describes actions without executing).
     * @return string[]   Log of actions taken or would-be-taken.
     */
    public static function applyMobileAuthTokensWithPdo(PDO $pdo, bool $apply = true): array
    {
        // Check if table already exists
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = 'mobile_auth_tokens'"
        );
        $stmt->execute();
        $exists = (int)$stmt->fetchColumn() > 0;

        if ($exists) {
            return ['OK mobile_auth_tokens table already exists'];
        }

        if (!$apply) {
            return ['WOULD CREATE mobile_auth_tokens (refresh token store for APK Bearer auth)'];
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS `mobile_auth_tokens` (
            `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id`     INT UNSIGNED NOT NULL COMMENT 'Ion Auth users.id',
            `token_hash`  VARCHAR(64) NOT NULL COMMENT 'SHA-256 hex of the raw refresh token',
            `device_info` VARCHAR(255) NULL COMMENT 'Device model / OS / app version',
            `expires_at`  DATETIME NOT NULL,
            `created_at`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `revoked_at`  DATETIME NULL,
            PRIMARY KEY (`id`),
            INDEX `idx_token_hash` (`token_hash`),
            INDEX `idx_user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
          COMMENT='Refresh tokens for APK Bearer-token auth (WF-04)'");

        return ['APPLIED CREATE mobile_auth_tokens'];
    }
}
