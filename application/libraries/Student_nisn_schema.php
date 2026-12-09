<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Converts master_siswa.nisn from INT(10) UNSIGNED ZEROFILL to VARCHAR(10).
 *
 * Why: NISN is an identifier, not a number. As INT it loses leading zeros when cast,
 * and values above 4294967295 are clamped (causing false "Duplicate entry '4294967295'" errors).
 * Idempotent: does nothing when the column is already a string type.
 */
class Student_nisn_schema
{
    public static function applyWithPdo(PDO $pdo, bool $apply = false): array
    {
        $stmt = $pdo->prepare("SELECT DATA_TYPE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'master_siswa' AND column_name = 'nisn'");
        $stmt->execute();
        $type = strtolower((string)$stmt->fetchColumn());
        if ($type === '') {
            return ['SKIP master_siswa.nisn not found'];
        }
        if (in_array($type, ['varchar', 'char'], true)) {
            return ['OK master_siswa.nisn already ' . $type];
        }
        if (!$apply) {
            return ['WOULD CONVERT master_siswa.nisn ' . $type . ' -> VARCHAR(10)'];
        }

        // Keys (composite PRIMARY + UNIQUE `nisn`) are preserved by MODIFY.
        $pdo->exec("ALTER TABLE `master_siswa` MODIFY `nisn` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL");
        // Restore the 10-digit form that ZEROFILL used to display.
        $pdo->exec("UPDATE `master_siswa` SET `nisn` = LPAD(TRIM(`nisn`), 10, '0') WHERE `nisn` IS NOT NULL AND TRIM(`nisn`) <> '' AND TRIM(`nisn`) <> '0' AND UPPER(TRIM(`nisn`)) NOT LIKE 'TMP%' AND CHAR_LENGTH(TRIM(`nisn`)) < 10");
        return ['APPLIED master_siswa.nisn ' . $type . ' -> VARCHAR(10) (LPAD 10)'];
    }

    /**
     * Step 20261209_master_siswa_nisn_collation:
     * Ensures master_siswa.nisn uses utf8mb4_unicode_ci.
     * Idempotent: skips the ALTER if collation already matches.
     */
    public static function applyCollationWithPdo(PDO $pdo, bool $apply = false): array
    {
        $stmt = $pdo->prepare("SELECT CHARACTER_SET_NAME, COLLATION_NAME, IS_NULLABLE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'master_siswa' AND column_name = 'nisn'");
        $stmt->execute();
        $col = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$col) {
            return ['SKIP master_siswa.nisn not found'];
        }
        $collation = strtolower((string)($col['COLLATION_NAME'] ?? ''));
        if ($collation === 'utf8mb4_unicode_ci') {
            return ['OK master_siswa.nisn already utf8mb4_unicode_ci'];
        }
        if (!$apply) {
            return ['WOULD SET master_siswa.nisn collation ' . $collation . ' -> utf8mb4_unicode_ci'];
        }
        // Preserve nullable/not-null status to keep ALTER non-destructive.
        $isNullable = strtoupper((string)($col['IS_NULLABLE'] ?? 'NO')) === 'YES';
        if ($isNullable) {
            $pdo->exec("ALTER TABLE `master_siswa` MODIFY `nisn` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL");
        } else {
            $pdo->exec("ALTER TABLE `master_siswa` MODIFY `nisn` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL");
        }
        return ['APPLIED master_siswa.nisn collation ' . $collation . ' -> utf8mb4_unicode_ci'];
    }

    /**
     * Step 20261208_master_siswa_nisn_nullable:
     * - Replaces composite PRIMARY KEY (id_siswa, uid, nisn, nis) with PRIMARY KEY (id_siswa)
     * - Alters master_siswa.nisn to VARCHAR(10) NULL DEFAULT NULL (preserving UNIQUE KEY nisn)
     * - Converts existing TMP% or '' nisn rows to NULL (with identity_verified = 0)
     */
    public static function applyNullableWithPdo(PDO $pdo, bool $apply = false): array
    {
        $colStmt = $pdo->prepare("SELECT DATA_TYPE, IS_NULLABLE FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'master_siswa' AND column_name = 'nisn'");
        $colStmt->execute();
        $col = $colStmt->fetch(PDO::FETCH_ASSOC);
        if (!$col) {
            return ['SKIP master_siswa.nisn not found'];
        }

        $actions = [];

        $pkStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'master_siswa' AND index_name = 'PRIMARY' ORDER BY SEQ_IN_INDEX");
        $pkStmt->execute();
        $pkCols = $pkStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
        $pkLower = array_map('strtolower', $pkCols);

        if (count($pkLower) > 1 && in_array('id_siswa', $pkLower, true)) {
            if ($apply) {
                $pdo->exec("ALTER TABLE `master_siswa` DROP PRIMARY KEY, ADD PRIMARY KEY (`id_siswa`)");
                $actions[] = 'APPLIED master_siswa PRIMARY KEY -> (id_siswa)';
            } else {
                $actions[] = 'WOULD DROP composite PRIMARY KEY (' . implode(',', $pkCols) . ') -> PRIMARY KEY (id_siswa)';
            }
        } else {
            $actions[] = 'OK master_siswa PRIMARY KEY already single-column';
        }

        $type = strtolower((string)($col['DATA_TYPE'] ?? ''));
        $nullable = strtoupper((string)($col['IS_NULLABLE'] ?? '')) === 'YES';
        if (!$nullable || !in_array($type, ['varchar', 'char'], true)) {
            if ($apply) {
                $pdo->exec("ALTER TABLE `master_siswa` MODIFY `nisn` VARCHAR(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL");
                $actions[] = 'APPLIED master_siswa.nisn -> VARCHAR(10) NULL DEFAULT NULL';
            } else {
                $actions[] = 'WOULD MODIFY master_siswa.nisn -> VARCHAR(10) NULL DEFAULT NULL';
            }
        } else {
            $actions[] = 'OK master_siswa.nisn already nullable';
        }

        $sentinelWhere = "TRIM(`nisn`) = '' OR TRIM(`nisn`) = '0000000000' OR UPPER(TRIM(`nisn`)) LIKE 'TMP%' OR UPPER(TRIM(`nisn`)) REGEXP '^0+TMP'";
        $cntStmt = $pdo->query("SELECT COUNT(*) FROM `master_siswa` WHERE {$sentinelWhere}");
        $sentinelCount = (int)$cntStmt->fetchColumn();
        if ($sentinelCount > 0) {
            if ($apply) {
                $hasVerified = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'master_siswa' AND column_name = 'identity_verified'")->fetchColumn() > 0;
                $sql = $hasVerified
                    ? "UPDATE `master_siswa` SET `nisn` = NULL, `identity_verified` = 0 WHERE {$sentinelWhere}"
                    : "UPDATE `master_siswa` SET `nisn` = NULL WHERE {$sentinelWhere}";
                $pdo->exec($sql);
                $actions[] = "APPLIED converted {$sentinelCount} sentinel/empty nisn row(s) to NULL";
            } else {
                $actions[] = "WOULD CONVERT {$sentinelCount} sentinel/empty nisn row(s) to NULL";
            }
        } else {
            $actions[] = 'OK no TMP%/empty nisn rows to convert';
        }

        return $actions;
    }
}
