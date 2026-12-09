<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ppdb_auth_pin_schema — Idempotent schema migration for ppdb_peserta.auth_pin.
 * Expands `ppdb_peserta.auth_pin` from VARCHAR(10) to VARCHAR(255) NOT NULL so bcrypt/Argon2 hashes fit without truncation.
 */
class Ppdb_auth_pin_schema
{
    public static function applyWithPdo(PDO $pdo, bool $apply = false): array
    {
        $hasTable = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'ppdb_peserta'")->fetchColumn();
        if ($hasTable === 0) {
            return ['SKIP ppdb_peserta not found'];
        }

        $colStmt = $pdo->prepare("SELECT DATA_TYPE, CHARACTER_MAXIMUM_LENGTH FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'ppdb_peserta' AND column_name = 'auth_pin'");
        $colStmt->execute();
        $col = $colStmt->fetch(PDO::FETCH_ASSOC);
        if (!$col) {
            return ['SKIP ppdb_peserta.auth_pin not found'];
        }

        $dataType = strtolower((string)($col['DATA_TYPE'] ?? ''));
        $maxLen = (int)($col['CHARACTER_MAXIMUM_LENGTH'] ?? 0);

        if ($dataType !== 'varchar' || $maxLen < 255) {
            $sql = 'ALTER TABLE `ppdb_peserta` MODIFY COLUMN `auth_pin` VARCHAR(255) NOT NULL';
            if ($apply) {
                $pdo->exec($sql);
                return ['APPLIED ppdb_peserta.auth_pin -> VARCHAR(255) NOT NULL'];
            }
            return ['WOULD MODIFY ppdb_peserta.auth_pin -> VARCHAR(255) NOT NULL'];
        }

        return ['OK ppdb_peserta.auth_pin already VARCHAR(' . $maxLen . ')'];
    }
}
