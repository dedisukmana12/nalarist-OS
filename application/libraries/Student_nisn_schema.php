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
        $pdo->exec("UPDATE `master_siswa` SET `nisn` = LPAD(`nisn`, 10, '0') WHERE CHAR_LENGTH(`nisn`) < 10");
        return ['APPLIED master_siswa.nisn ' . $type . ' -> VARCHAR(10) (LPAD 10)'];
    }
}
