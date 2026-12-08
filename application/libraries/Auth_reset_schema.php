<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Additive schema helper for auth_password_resets (WhatsApp OTP & Email reset codes).
 */
class Auth_reset_schema
{
    public static function ddl(): string
    {
        return "CREATE TABLE IF NOT EXISTS `auth_password_resets` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT(10) UNSIGNED NOT NULL,
            `channel` ENUM('whatsapp', 'email') NOT NULL DEFAULT 'whatsapp',
            `destination` VARCHAR(190) NOT NULL,
            `code_hash` VARCHAR(255) NOT NULL,
            `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 5,
            `expires_at` DATETIME NOT NULL,
            `used_at` DATETIME NULL DEFAULT NULL,
            `request_ip` VARCHAR(45) NULL DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_apr_user_created` (`user_id`, `created_at`),
            KEY `idx_apr_dest_created` (`destination`, `created_at`),
            KEY `idx_apr_expires` (`expires_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    }

    public static function applyWithPdo(PDO $pdo, bool $apply = false): array
    {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'auth_password_resets'");
        $stmt->execute();
        if ((int)$stmt->fetchColumn() > 0) {
            return ['OK auth_password_resets already exists'];
        }
        if (!$apply) {
            return ['WOULD CREATE auth_password_resets'];
        }
        $pdo->exec(self::ddl());
        return ['CREATE auth_password_resets'];
    }
}
