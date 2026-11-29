<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * BK audit schema statements shared by the CI migration and demo-only tests.
 */
class Bk_audit_schema
{
    public static function tableStatement(): string
    {
        return "CREATE TABLE IF NOT EXISTS `bk_audit_log` (
            `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            `tenant_code` VARCHAR(64) NOT NULL,
            `actor_user_id` INT(10) UNSIGNED NULL,
            `actor_group` VARCHAR(255) NULL,
            `action` VARCHAR(32) NOT NULL,
            `record_id` BIGINT(20) UNSIGNED NULL,
            `source` VARCHAR(32) NOT NULL,
            `context` JSON NULL,
            `metadata` JSON NULL,
            `ip_address` VARCHAR(45) NULL,
            `user_agent` VARCHAR(255) NULL,
            `created_at` DATETIME(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
            PRIMARY KEY (`id`),
            KEY `idx_bk_audit_tenant_time` (`tenant_code`, `created_at`),
            KEY `idx_bk_audit_record` (`record_id`),
            KEY `idx_bk_audit_actor` (`actor_user_id`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    }

    public static function triggerDropStatements(): array
    {
        return [
            'DROP TRIGGER IF EXISTS `bk_audit_log_no_update`',
            'DROP TRIGGER IF EXISTS `bk_audit_log_no_delete`',
        ];
    }

    public static function triggerCreateStatements(): array
    {
        return [
            "CREATE TRIGGER `bk_audit_log_no_update` BEFORE UPDATE ON `bk_audit_log` FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BK audit log is append-only'",
            "CREATE TRIGGER `bk_audit_log_no_delete` BEFORE DELETE ON `bk_audit_log` FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BK audit log is append-only'",
        ];
    }

    public static function upStatements(): array
    {
        return array_merge(
            [self::tableStatement()],
            self::triggerDropStatements(),
            self::triggerCreateStatements()
        );
    }

    public static function downStatements(): array
    {
        return array_merge(self::triggerDropStatements(), ['DROP TABLE IF EXISTS `bk_audit_log`']);
    }
}
