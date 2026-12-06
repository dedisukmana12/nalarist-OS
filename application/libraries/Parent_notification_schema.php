<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Additive schema for Multi-Channel Parent Notification & Admission Tracking
 * (WhatsApp + Android Push/FCM + In-App + Parent Web Notification Center).
 *
 * Strictly non-destructive and idempotent.
 */
class Parent_notification_schema
{
    public static function tables(): array
    {
        return ['ppdb_parent_notifications', 'ppdb_notification_preferences'];
    }

    public static function createTableStatements(): array
    {
        $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        return [
            "CREATE TABLE IF NOT EXISTS `ppdb_parent_notifications` (
                `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `idempotency_key` VARCHAR(120) NOT NULL,
                `peserta_id` INT(11) UNSIGNED NOT NULL,
                `parent_user_id` INT(10) UNSIGNED NULL,
                `event_key` VARCHAR(60) NOT NULL,
                `title` VARCHAR(150) NOT NULL,
                `body` TEXT NOT NULL COMMENT 'PII-sanitized concise notification message',
                `deep_link` VARCHAR(200) NULL COMMENT 'nos://ppdb/admission/{peserta_id}?event=...',
                `web_url` VARCHAR(200) NULL COMMENT '/app/public/ppdb?section=...',
                `channel_results_json` TEXT NULL COMMENT 'Per-channel dispatch summary: whatsapp, push, in_app',
                `is_read` TINYINT(1) NOT NULL DEFAULT 0,
                `read_at` DATETIME NULL,
                `created_by` INT(10) UNSIGNED NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_ppdb_pnotif_idem` (`idempotency_key`),
                KEY `idx_ppdb_pnotif_peserta` (`peserta_id`, `is_read`, `created_at`),
                KEY `idx_ppdb_pnotif_parent` (`parent_user_id`, `is_read`, `created_at`)
            ) $opt",

            "CREATE TABLE IF NOT EXISTS `ppdb_notification_preferences` (
                `peserta_id` INT(11) UNSIGNED NOT NULL,
                `parent_user_id` INT(10) UNSIGNED NULL,
                `pref_whatsapp` TINYINT(1) NOT NULL DEFAULT 1,
                `pref_push` TINYINT(1) NOT NULL DEFAULT 1,
                `pref_in_app` TINYINT(1) NOT NULL DEFAULT 1,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`peserta_id`),
                KEY `idx_ppdb_npref_parent` (`parent_user_id`)
            ) $opt",
        ];
    }

    public static function applyWithPdo(\PDO $pdo, bool $apply = true): array
    {
        $log = [];
        foreach (self::createTableStatements() as $sql) {
            $log[] = preg_replace('/\s+/', ' ', substr($sql, 0, 95)) . '...';
            if ($apply) $pdo->exec($sql);
        }

        // Additive columns on fcm_device_tokens (peserta_id + is_active for stale token deactivation)
        $hasFcm = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'fcm_device_tokens'")->fetchColumn();
        if ($hasFcm === 1) {
            $cols = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'fcm_device_tokens'")->fetchAll(\PDO::FETCH_COLUMN);
            if (!in_array('peserta_id', $cols, true)) {
                $sql = 'ALTER TABLE `fcm_device_tokens` ADD COLUMN `peserta_id` INT(11) UNSIGNED NULL AFTER `id_guru`, ADD KEY `idx_fcm_peserta` (`peserta_id`)';
                $log[] = $sql;
                if ($apply) $pdo->exec($sql);
            }
            if (!in_array('is_active', $cols, true)) {
                $sql = 'ALTER TABLE `fcm_device_tokens` ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `app_role`';
                $log[] = $sql;
                if ($apply) $pdo->exec($sql);
            }
        }

        // Additive parent_user_id on ppdb_peserta to link authenticated parent accounts to their applicant child
        $hasPeserta = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'ppdb_peserta'")->fetchColumn();
        if ($hasPeserta === 1) {
            $cols = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'ppdb_peserta'")->fetchAll(\PDO::FETCH_COLUMN);
            if (!in_array('parent_user_id', $cols, true)) {
                $sql = 'ALTER TABLE `ppdb_peserta` ADD COLUMN `parent_user_id` INT(10) UNSIGNED NULL AFTER `id_siswa_migrasi`, ADD KEY `idx_ppdb_parent_user` (`parent_user_id`)';
                $log[] = $sql;
                if ($apply) $pdo->exec($sql);
            }
        }

        return $log;
    }
}
