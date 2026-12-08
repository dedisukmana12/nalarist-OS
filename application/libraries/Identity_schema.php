<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Additive schema helper for Phase 1 Unified Identity (Satu Data).
 * Adds nullable id_user columns and indexes to master_siswa, sdm_pegawai_profil, and alumni_profil,
 * then backfills existing user links idempotently.
 */
class Identity_schema
{
    public static function columns(): array
    {
        return [
            [
                'table' => 'master_siswa',
                'column' => 'id_user',
                'ddl' => "ALTER TABLE `master_siswa` ADD COLUMN `id_user` INT(11) UNSIGNED NULL COMMENT 'Link to users.id (Ion Auth)' AFTER `id_siswa`",
                'index' => 'idx_master_siswa_id_user',
                'index_ddl' => 'CREATE INDEX `idx_master_siswa_id_user` ON `master_siswa`(`id_user`)',
            ],
            [
                'table' => 'sdm_pegawai_profil',
                'column' => 'id_user',
                'ddl' => "ALTER TABLE `sdm_pegawai_profil` ADD COLUMN `id_user` INT(11) UNSIGNED NULL COMMENT 'Link to users.id (Ion Auth) for Guru and Tendik' AFTER `id_guru`",
                'index' => 'idx_sdm_pegawai_id_user',
                'index_ddl' => 'CREATE INDEX `idx_sdm_pegawai_id_user` ON `sdm_pegawai_profil`(`id_user`)',
            ],
            [
                'table' => 'alumni_profil',
                'column' => 'id_user',
                'ddl' => "ALTER TABLE `alumni_profil` ADD COLUMN `id_user` INT(11) UNSIGNED NULL COMMENT 'Optional link to users.id (Ion Auth)' AFTER `id_siswa`",
                'index' => 'idx_alumni_profil_id_user',
                'index_ddl' => 'CREATE INDEX `idx_alumni_profil_id_user` ON `alumni_profil`(`id_user`)',
            ],
        ];
    }

    public static function applyWithPdo(PDO $pdo, bool $apply = false): array
    {
        $actions = [];
        $hasTable = static function (string $table) use ($pdo): bool {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
            $stmt->execute([$table]);
            return (int)$stmt->fetchColumn() > 0;
        };
        $hasColumn = static function (string $table, string $column) use ($pdo): bool {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?');
            $stmt->execute([$table, $column]);
            return (int)$stmt->fetchColumn() > 0;
        };
        $hasIndex = static function (string $table, string $index) use ($pdo): bool {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?');
            $stmt->execute([$table, $index]);
            return (int)$stmt->fetchColumn() > 0;
        };

        foreach (self::columns() as $spec) {
            if (!$hasTable($spec['table'])) {
                $actions[] = "SKIP {$spec['table']}: table does not exist";
                continue;
            }
            if (!$hasColumn($spec['table'], $spec['column'])) {
                $actions[] = ($apply ? 'ADD ' : 'WOULD ADD ') . "{$spec['table']}.{$spec['column']}";
                if ($apply) $pdo->exec($spec['ddl']);
            } else {
                $actions[] = "OK {$spec['table']}.{$spec['column']} already exists";
            }
            if (!$hasIndex($spec['table'], $spec['index'])) {
                $actions[] = ($apply ? 'INDEX ' : 'WOULD INDEX ') . "{$spec['table']}({$spec['index']})";
                if ($apply) $pdo->exec($spec['index_ddl']);
            } else {
                $actions[] = "OK {$spec['table']} index {$spec['index']} already exists";
            }
        }

        if ($hasTable('users')) {
            if ($hasTable('master_siswa') && ($apply || $hasColumn('master_siswa', 'id_user'))) {
                $sql = "UPDATE master_siswa ms INNER JOIN users u ON u.username = ms.username SET ms.id_user = u.id WHERE ms.id_user IS NULL AND ms.username IS NOT NULL AND ms.username <> ''";
                if ($apply) {
                    $n = $pdo->exec($sql);
                    $actions[] = "BACKFILL master_siswa.id_user: {$n} rows updated";
                } else {
                    $actions[] = 'WOULD BACKFILL master_siswa.id_user from users.username';
                }
            }
            if ($hasTable('master_guru')) {
                $sql = "UPDATE master_guru mg INNER JOIN users u ON u.username = mg.username SET mg.id_user = u.id WHERE (mg.id_user IS NULL OR mg.id_user = 0) AND mg.username IS NOT NULL AND mg.username <> ''";
                if ($apply) {
                    $n = $pdo->exec($sql);
                    $actions[] = "BACKFILL master_guru.id_user: {$n} rows updated";
                } else {
                    $actions[] = 'WOULD BACKFILL master_guru.id_user from users.username';
                }
            }
            if ($hasTable('sdm_pegawai_profil') && $hasTable('master_guru') && ($apply || $hasColumn('sdm_pegawai_profil', 'id_user'))) {
                $sql = "UPDATE sdm_pegawai_profil sp INNER JOIN master_guru mg ON mg.id_guru = sp.id_guru SET sp.id_user = mg.id_user WHERE sp.id_user IS NULL AND mg.id_user IS NOT NULL AND mg.id_user > 0";
                if ($apply) {
                    $n = $pdo->exec($sql);
                    $actions[] = "BACKFILL sdm_pegawai_profil.id_user: {$n} rows updated";
                } else {
                    $actions[] = 'WOULD BACKFILL sdm_pegawai_profil.id_user from master_guru.id_user';
                }
            }
        }

        return $actions;
    }
}
