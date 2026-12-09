<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Gtk_schema — Idempotent PDO-based migration methods for GTK (Guru dan Tenaga Kependidikan) columns.
 *
 * All columns added with CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci per ADR-009.
 * All methods are idempotent: they check information_schema before each ALTER TABLE.
 *
 * Methods:
 *   applyGtkColumnsWithPdo()       — adds EMIS/Dapodik PTK export columns to master_guru
 *   applyNsmColumnWithPdo()        — adds nsm column to setting table
 *   applySdmPegawaiProfilColumnsWithPdo() — adds nuptk/nik to sdm_pegawai_profil if it exists
 */
class Gtk_schema
{
    /**
     * Checks whether a column already exists in the current database.
     */
    private static function columnExists(PDO $pdo, string $table, string $column): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = :table
               AND column_name = :column"
        );
        $stmt->execute([':table' => $table, ':column' => $column]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Checks whether a table exists in the current database.
     */
    private static function tableExists(PDO $pdo, string $table): bool
    {
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE()
               AND table_name = :table"
        );
        $stmt->execute([':table' => $table]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Step 20261209_gtk_master_guru_columns:
     * Adds EMIS/Dapodik PTK export columns to master_guru that are not already present.
     * Skips each column individually if it already exists (idempotent per column).
     *
     * Note: nuptk, email, no_hp, tempat_lahir, tgl_lahir, jenis_kelamin, jenis_ptk
     * already exist in master_guru from the base schema (master.sql). Those are skipped.
     * Only the columns that are genuinely absent are added.
     */
    public static function applyGtkColumnsWithPdo(PDO $pdo, bool $apply): array
    {
        $actions = [];

        // Columns to ensure on master_guru, with their DDL fragments.
        // We only ADD columns not present; we never modify existing columns to avoid
        // disturbing live data or existing application logic.
        $columnsToAdd = [
            'nik' => "`nik` VARCHAR(16) COLLATE utf8mb4_unicode_ci NULL COMMENT 'Nomor Induk Kependudukan'",
            'gelar_depan' => "`gelar_depan` VARCHAR(50) COLLATE utf8mb4_unicode_ci NULL",
            'gelar_belakang' => "`gelar_belakang` VARCHAR(50) COLLATE utf8mb4_unicode_ci NULL",
            'status_kepegawaian' => "`status_kepegawaian` VARCHAR(20) COLLATE utf8mb4_unicode_ci NULL COMMENT 'PNS, PPPK, GTY, GTT, dll'",
            'bidang_studi_sertifikasi' => "`bidang_studi_sertifikasi` VARCHAR(100) COLLATE utf8mb4_unicode_ci NULL",
            'no_sk_terakhir' => "`no_sk_terakhir` VARCHAR(60) COLLATE utf8mb4_unicode_ci NULL",
            'tmt_sk' => "`tmt_sk` DATE NULL COMMENT 'Tanggal Mulai Tugas SK terakhir'",
            'tanggal_lahir' => "`tanggal_lahir` DATE NULL",
            'pendidikan_terakhir' => "`pendidikan_terakhir` VARCHAR(10) COLLATE utf8mb4_unicode_ci NULL COMMENT 'S1, S2, D3, SMA, dsb'",
        ];

        // Columns that already exist in the base master_guru schema; skip them.
        $alreadyInBase = ['nuptk', 'email', 'no_hp', 'tempat_lahir', 'tgl_lahir', 'jenis_kelamin', 'jenis_ptk'];
        foreach ($alreadyInBase as $col) {
            $actions[] = "OK master_guru.{$col} already in base schema (not added by this migration)";
        }

        foreach ($columnsToAdd as $col => $ddl) {
            if (self::columnExists($pdo, 'master_guru', $col)) {
                $actions[] = "OK master_guru.{$col} already exists";
                continue;
            }
            if (!$apply) {
                $actions[] = "WOULD ADD master_guru.{$col}";
                continue;
            }
            $pdo->exec("ALTER TABLE `master_guru` ADD COLUMN {$ddl}");
            $actions[] = "APPLIED ADD master_guru.{$col}";
        }

        return $actions;
    }

    /**
     * Step 20261209_gtk_setting_nsm:
     * Ensures the setting table has an nsm (Nomor Statistik Madrasah) column.
     * Idempotent: skips if the column already exists.
     */
    public static function applyNsmColumnWithPdo(PDO $pdo, bool $apply): array
    {
        if (self::columnExists($pdo, 'setting', 'nsm')) {
            return ['OK setting.nsm already exists'];
        }
        if (!$apply) {
            return ["WOULD ADD setting.nsm VARCHAR(12) COLLATE utf8mb4_unicode_ci NULL COMMENT 'Nomor Statistik Madrasah'"];
        }
        $pdo->exec(
            "ALTER TABLE `setting` ADD COLUMN `nsm` VARCHAR(12) COLLATE utf8mb4_unicode_ci NULL COMMENT 'Nomor Statistik Madrasah'"
        );
        return ["APPLIED ADD setting.nsm VARCHAR(12) COLLATE utf8mb4_unicode_ci NULL COMMENT 'Nomor Statistik Madrasah'"];
    }

    /**
     * NOT a migration step (not registered in Tenant_migration_runner).
     * Called directly by Gtk_standards_service when sdm_pegawai_profil exists.
     *
     * Ensures sdm_pegawai_profil has nuptk and nik columns.
     * Returns a SKIP message if the table does not exist.
     */
    public static function applySdmPegawaiProfilColumnsWithPdo(PDO $pdo, bool $apply): array
    {
        if (!self::tableExists($pdo, 'sdm_pegawai_profil')) {
            return ['SKIP sdm_pegawai_profil table does not exist (provisioned by another migration)'];
        }

        $actions = [];

        $columnsToAdd = [
            'nuptk' => "`nuptk` VARCHAR(16) COLLATE utf8mb4_unicode_ci NULL COMMENT 'Nomor Unik Pendidik dan Tenaga Kependidikan'",
            'nik' => "`nik` VARCHAR(16) COLLATE utf8mb4_unicode_ci NULL COMMENT 'Nomor Induk Kependudukan'",
        ];

        foreach ($columnsToAdd as $col => $ddl) {
            if (self::columnExists($pdo, 'sdm_pegawai_profil', $col)) {
                $actions[] = "OK sdm_pegawai_profil.{$col} already exists";
                continue;
            }
            if (!$apply) {
                $actions[] = "WOULD ADD sdm_pegawai_profil.{$col}";
                continue;
            }
            $pdo->exec("ALTER TABLE `sdm_pegawai_profil` ADD COLUMN {$ddl}");
            $actions[] = "APPLIED ADD sdm_pegawai_profil.{$col}";
        }

        return $actions;
    }
}
