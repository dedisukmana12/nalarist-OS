<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Additive schema for PPDB Marketing & Affiliate Referral tracking.
 * Designed for private schools with marketing teams, teacher/alumni/partner affiliates.
 */
class Ppdb_referral_schema
{
    public static function createTableSql(): string
    {
        return "CREATE TABLE IF NOT EXISTS `ppdb_referrers` (
            `id` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_user` INT(11) UNSIGNED NULL DEFAULT NULL,
            `kode` VARCHAR(30) NOT NULL,
            `nama` VARCHAR(120) NOT NULL,
            `tipe` ENUM('marketing', 'guru', 'alumni', 'mitra', 'orangtua') NOT NULL DEFAULT 'marketing',
            `no_hp` VARCHAR(30) NULL DEFAULT NULL,
            `komisi_nominal` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
            `aktif` TINYINT(1) NOT NULL DEFAULT 1,
            `catatan` VARCHAR(255) NULL DEFAULT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_ppdb_referrers_kode` (`kode`),
            KEY `idx_ppdb_referrers_aktif` (`aktif`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
    }

    public static function applyWithPdo(PDO $pdo, bool $apply = true): array
    {
        $actions = [];
        $hasTable = static function (string $table) use ($pdo): bool {
            $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
            $s->execute([$table]);
            return (int)$s->fetchColumn() > 0;
        };
        $hasColumn = static function (string $table, string $col) use ($pdo): bool {
            $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
            $s->execute([$table, $col]);
            return (int)$s->fetchColumn() > 0;
        };
        $hasIndex = static function (string $table, string $idx) use ($pdo): bool {
            $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?');
            $s->execute([$table, $idx]);
            return (int)$s->fetchColumn() > 0;
        };

        if (!$hasTable('ppdb_referrers')) {
            $actions[] = ($apply ? 'CREATE ' : 'WOULD CREATE ') . 'ppdb_referrers';
            if ($apply) $pdo->exec(self::createTableSql());
        } else {
            $actions[] = 'OK ppdb_referrers already exists';
            if (!$hasColumn('ppdb_referrers', 'id_user')) {
                $actions[] = ($apply ? 'ADD ' : 'WOULD ADD ') . 'ppdb_referrers.id_user';
                if ($apply) $pdo->exec('ALTER TABLE `ppdb_referrers` ADD COLUMN `id_user` INT(11) UNSIGNED NULL DEFAULT NULL AFTER `id`');
            }
        }
        if ($hasTable('ppdb_referrers') && !$hasIndex('ppdb_referrers', 'idx_ppdb_referrers_user')) {
            $actions[] = ($apply ? 'INDEX ' : 'WOULD INDEX ') . 'ppdb_referrers(idx_ppdb_referrers_user)';
            if ($apply) $pdo->exec('CREATE INDEX `idx_ppdb_referrers_user` ON `ppdb_referrers`(`id_user`)');
        }

        if ($hasTable('ppdb_peserta')) {
            $cols = [
                'referral_code' => "ALTER TABLE `ppdb_peserta` ADD COLUMN `referral_code` VARCHAR(30) NULL DEFAULT NULL",
                'referrer_id' => "ALTER TABLE `ppdb_peserta` ADD COLUMN `referrer_id` INT(11) UNSIGNED NULL DEFAULT NULL",
                'komisi_status' => "ALTER TABLE `ppdb_peserta` ADD COLUMN `komisi_status` ENUM('belum', 'layak', 'dibayar') NOT NULL DEFAULT 'belum'",
                'komisi_nominal_snapshot' => "ALTER TABLE `ppdb_peserta` ADD COLUMN `komisi_nominal_snapshot` DECIMAL(14,2) NULL DEFAULT NULL",
            ];
            foreach ($cols as $col => $ddl) {
                if (!$hasColumn('ppdb_peserta', $col)) {
                    $actions[] = ($apply ? 'ADD ' : 'WOULD ADD ') . "ppdb_peserta.{$col}";
                    if ($apply) $pdo->exec($ddl);
                } else {
                    $actions[] = "OK ppdb_peserta.{$col} already exists";
                }
            }
            if (!$hasIndex('ppdb_peserta', 'idx_ppdb_peserta_referrer')) {
                $actions[] = ($apply ? 'INDEX ' : 'WOULD INDEX ') . 'ppdb_peserta(idx_ppdb_peserta_referrer)';
                if ($apply) $pdo->exec('CREATE INDEX `idx_ppdb_peserta_referrer` ON `ppdb_peserta`(`referrer_id`, `referral_code`)');
            }
        }

        return $actions;
    }
}
