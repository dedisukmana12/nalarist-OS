<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Additive schema for NOS Student Data Standards (EMIS 4.0 & Dapodik F-PD)
 * and PPDB-to-Master-Student Promotion Governance.
 *
 * Strictly non-destructive:
 * - Never alters primary keys or drops existing columns in master_siswa / buku_induk / ppdb_peserta.
 * - Uses 1:1 extension table `master_siswa_profil_standar` for EMIS/Dapodik attributes & PPDB origin traceability.
 * - Adds nullable governance columns to `ppdb_peserta` and an immutable `ppdb_promotion_history` log table.
 */
class Student_governance_schema
{
    public static function tables(): array
    {
        return ['master_siswa_profil_standar', 'ppdb_promotion_history'];
    }

    public static function createTableStatements(): array
    {
        $opt = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
        return [
            "CREATE TABLE IF NOT EXISTS `master_siswa_profil_standar` (
                `id_siswa` INT(11) NOT NULL,
                -- Identitas & Kependudukan (Dapodik F-PD & EMIS 4.0)
                `no_kk` VARCHAR(20) NULL,
                `no_akta_lahir` VARCHAR(60) NULL,
                `kewarganegaraan_negara` VARCHAR(60) NULL,
                `kebutuhan_khusus` VARCHAR(120) NULL COMMENT 'Kode/label kebutuhan khusus (F-PD #11 / EMIS Disabilitas)',
                `dusun` VARCHAR(100) NULL,
                `lintang` DECIMAL(11,7) NULL,
                `bujur` DECIMAL(11,7) NULL,
                `jenis_tinggal` VARCHAR(40) NULL COMMENT '01 Bersama ortu, 02 Wali, 03 Kos, 04 Asrama, 05 Panti Asuhan, dll',
                `moda_transportasi` VARCHAR(60) NULL COMMENT '01 Jalan kaki, 02 Kendaraan pribadi, dll',
                `telepon_rumah` VARCHAR(25) NULL,
                `hobi` VARCHAR(100) NULL,
                `cita_cita` VARCHAR(100) NULL,
                `yang_membiayai` VARCHAR(60) NULL COMMENT 'EMIS 4.0: Orang Tua, Wali, Sendiri, Beasiswa, Lainnya',
                -- Kesejahteraan & Bantuan (Dapodik F-PD #24-26 & Kesejahteraan, EMIS PIP/KIP/PKH/KKS)
                `kip_status` TINYINT(1) NULL COMMENT '1=Ya, 0=Tidak',
                `kip_terima_fisik` TINYINT(1) NULL COMMENT '1=Ya, 0=Tidak',
                `no_kip` VARCHAR(40) NULL,
                `nama_kip` VARCHAR(120) NULL,
                `penerima_kps_pkh` TINYINT(1) NULL,
                `no_kps_pkh` VARCHAR(40) NULL,
                `no_kks` VARCHAR(40) NULL,
                `layak_pip` TINYINT(1) NULL,
                `alasan_pip` VARCHAR(120) NULL,
                `alasan_tolak_pip` VARCHAR(120) NULL,
                -- Data Orang Tua / Wali Tambahan (NIK, Kebutuhan Khusus, Penghasilan standar)
                `nik_ayah` VARCHAR(20) NULL,
                `kebutuhan_khusus_ayah` VARCHAR(120) NULL,
                `nik_ibu` VARCHAR(20) NULL,
                `kebutuhan_khusus_ibu` VARCHAR(120) NULL,
                `nik_wali` VARCHAR(20) NULL,
                `penghasilan_ortu_gabungan` VARCHAR(60) NULL COMMENT 'EMIS 4.0 rentang penghasilan gabungan',
                -- Data Periodik (Dapodik F-PD & EMIS 4.0)
                `tinggi_badan` SMALLINT UNSIGNED NULL COMMENT 'cm',
                `berat_badan` SMALLINT UNSIGNED NULL COMMENT 'kg',
                `lingkar_kepala` SMALLINT UNSIGNED NULL COMMENT 'cm',
                `jarak_kategori` VARCHAR(20) NULL COMMENT 'kurang_1km | lebih_1km',
                `jarak_km` DECIMAL(6,2) NULL,
                `waktu_tempuh_jam` TINYINT UNSIGNED NULL,
                `waktu_tempuh_menit` TINYINT UNSIGNED NULL,
                -- Registrasi Peserta Didik & Sekolah Asal (Dapodik F-PD Registrasi & EMIS 4.0)
                `jenis_pendaftaran` VARCHAR(30) NULL COMMENT '01 Siswa Baru, 02 Pindahan, 03 Kembali Bersekolah',
                `tanggal_masuk_sekolah` DATE NULL,
                `kompetensi_keahlian` VARCHAR(120) NULL COMMENT 'Khusus SMK/MAK',
                `npsn_sekolah_asal` VARCHAR(16) NULL,
                `jenis_sekolah_asal` VARCHAR(40) NULL COMMENT 'EMIS: RA/TK/SD/MI/SMP/MTs/dll',
                `status_sekolah_asal` VARCHAR(20) NULL COMMENT 'Negeri/Swasta',
                `no_peserta_un` VARCHAR(30) NULL COMMENT 'Format 20 digit F-PD',
                `no_skhun` VARCHAR(40) NULL,
                `pernah_paud` TINYINT(1) NULL,
                `pernah_tk_ra` TINYINT(1) NULL,
                -- Pendaftaran Keluar (Dapodik F-PD & EMIS Mutasi Keluar)
                `alasan_keluar` VARCHAR(40) NULL COMMENT '01 Mutasi, 02 Dikeluarkan, 03 Mengundurkan Diri, 04 Putus Sekolah, 05 Wafat, 06 Hilang, 07 Lulus',
                `tanggal_keluar` DATE NULL,
                `keterangan_keluar` VARCHAR(255) NULL,
                -- Traceability asal pendaftaran PPDB/SPMB
                `ppdb_peserta_id` INT(11) UNSIGNED NULL,
                `ppdb_no_peserta` VARCHAR(40) NULL,
                `promoted_at` DATETIME NULL,
                `promoted_by` INT(10) UNSIGNED NULL,
                -- Penampung atribut tambahan standar (zero data loss)
                `standard_source` VARCHAR(20) NULL COMMENT 'nos | dapodik | emis | ppdb',
                `extra_attributes_json` LONGTEXT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id_siswa`),
                UNIQUE KEY `uq_profil_ppdb_peserta` (`ppdb_peserta_id`),
                KEY `idx_profil_no_kk` (`no_kk`),
                KEY `idx_profil_npsn_asal` (`npsn_sekolah_asal`)
            ) $opt",

            "CREATE TABLE IF NOT EXISTS `ppdb_promotion_history` (
                `id` BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `peserta_id` INT(11) UNSIGNED NOT NULL,
                `id_siswa` INT(11) NULL,
                `action` VARCHAR(50) NOT NULL COMMENT 'daftar_ulang_verify, promotion_blocked, promotion_executed, status_change',
                `from_stage` VARCHAR(40) NULL,
                `to_stage` VARCHAR(40) NULL,
                `actor_user_id` INT(10) UNSIGNED NOT NULL,
                `duplicate_check_json` TEXT NULL,
                `note` VARCHAR(255) NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_promo_hist_peserta` (`peserta_id`, `created_at`),
                KEY `idx_promo_hist_siswa` (`id_siswa`)
            ) $opt",
        ];
    }

    /**
     * Additive column definitions for `ppdb_peserta` (checked before ALTER).
     * @return array<string, string> column_name => SQL column definition
     */
    public static function ppdbPesertaAdditiveColumns(): array
    {
        return [
            'no_kk' => 'VARCHAR(20) NULL AFTER `nik`',
            'dusun' => 'VARCHAR(100) NULL AFTER `alamat_lengkap`',
            'kode_pos' => 'VARCHAR(10) NULL AFTER `provinsi`',
            'npsn_sekolah_asal' => 'VARCHAR(16) NULL AFTER `sekolah_asal`',
            'daftar_ulang_verified_by' => 'INT(10) UNSIGNED NULL AFTER `status_daftar_ulang`',
            'daftar_ulang_verified_at' => 'DATETIME NULL AFTER `daftar_ulang_verified_by`',
            'daftar_ulang_note' => 'VARCHAR(255) NULL AFTER `daftar_ulang_verified_at`',
            'promoted_by' => 'INT(10) UNSIGNED NULL AFTER `migrated_at`',
            'promoted_note' => 'VARCHAR(255) NULL AFTER `promoted_by`',
        ];
    }

    /**
     * Non-destructive column widening for `master_siswa` where PPDB/EMIS/Dapodik names exceed legacy VARCHAR(50).
     * Only widens if current max length < 150.
     * @return array<string, array{min_len:int, sql:string}>
     */
    public static function masterSiswaSafeWidenings(): array
    {
        return [
            'nama' => ['min_len' => 150, 'sql' => 'ALTER TABLE `master_siswa` MODIFY `nama` VARCHAR(150) NOT NULL'],
            'nama_ibu' => ['min_len' => 150, 'sql' => 'ALTER TABLE `master_siswa` MODIFY `nama_ibu` VARCHAR(150) NULL'],
            'agama' => ['min_len' => 40, 'sql' => 'ALTER TABLE `master_siswa` MODIFY `agama` VARCHAR(40) NULL'],
            'hp' => ['min_len' => 25, 'sql' => 'ALTER TABLE `master_siswa` MODIFY `hp` VARCHAR(25) NULL'],
        ];
    }

    /**
     * Apply idempotently via CI3 DB object (or return SQL list).
     */
    public static function applyWithPdo(\PDO $pdo, bool $apply = true): array
    {
        $log = [];
        foreach (self::createTableStatements() as $sql) {
            $log[] = preg_replace('/\s+/', ' ', substr($sql, 0, 95)) . '...';
            if ($apply) {
                $pdo->exec($sql);
            }
        }

        // Additive columns on ppdb_peserta (only if ppdb_peserta exists)
        $hasPpdb = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'ppdb_peserta'")->fetchColumn();
        if ($hasPpdb === 1) {
            $existingCols = $pdo->query("SELECT column_name FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'ppdb_peserta'")->fetchAll(\PDO::FETCH_COLUMN);
            foreach (self::ppdbPesertaAdditiveColumns() as $col => $def) {
                if (!in_array($col, $existingCols, true)) {
                    $sql = "ALTER TABLE `ppdb_peserta` ADD COLUMN `$col` $def";
                    $log[] = $sql;
                    if ($apply) {
                        $pdo->exec($sql);
                    }
                }
            }
            $hasIdx = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'ppdb_peserta' AND index_name = 'uq_ppdb_peserta_siswa_migrasi'")->fetchColumn();
            if ($hasIdx === 0) {
                $sql = "ALTER TABLE `ppdb_peserta` ADD UNIQUE KEY `uq_ppdb_peserta_siswa_migrasi` (`id_siswa_migrasi`)";
                $log[] = $sql;
                if ($apply) {
                    $pdo->exec($sql);
                }
            }
        }

        // Safe column widenings on master_siswa (non-destructive)
        $hasSiswa = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'master_siswa'")->fetchColumn();
        if ($hasSiswa === 1) {
            foreach (self::masterSiswaSafeWidenings() as $col => $spec) {
                $stmt = $pdo->prepare("SELECT CHARACTER_MAXIMUM_LENGTH FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'master_siswa' AND column_name = ?");
                $stmt->execute([$col]);
                $len = (int)$stmt->fetchColumn();
                if ($len > 0 && $len < $spec['min_len']) {
                    $log[] = $spec['sql'];
                    if ($apply) {
                        $pdo->exec($spec['sql']);
                    }
                }
            }
        }

        return $log;
    }
}
