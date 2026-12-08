<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cbt_rapor_bridge_schema — Idempotent schema migration for CBT -> Rapor TP bridge.
 * Adds nullable `id_rm_tp` column and index `idx_cbt_bank_rm_tp` on `cbt_bank_soal`.
 */
class Cbt_rapor_bridge_schema
{
    public static function applyWithPdo(PDO $pdo, bool $apply = false): array
    {
        $hasTable = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'cbt_bank_soal'")->fetchColumn();
        if ($hasTable === 0) {
            return ['SKIP cbt_bank_soal not found'];
        }

        $actions = [];

        $colStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'cbt_bank_soal' AND column_name = 'id_rm_tp'");
        $colStmt->execute();
        $hasCol = (int)$colStmt->fetchColumn() > 0;

        if (!$hasCol) {
            $sql = "ALTER TABLE `cbt_bank_soal` ADD COLUMN `id_rm_tp` INT(11) NULL COMMENT 'FK to rm_tp for auto-flow to Rapor' AFTER `bank_mapel_id`";
            if ($apply) {
                $pdo->exec($sql);
                $actions[] = 'APPLIED cbt_bank_soal.id_rm_tp INT(11) NULL';
            } else {
                $actions[] = 'WOULD ADD cbt_bank_soal.id_rm_tp INT(11) NULL';
            }
        } else {
            $actions[] = 'OK cbt_bank_soal.id_rm_tp already exists';
        }

        $idxStmt = $pdo->prepare("SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = 'cbt_bank_soal' AND (index_name = 'idx_cbt_bank_rm_tp' OR column_name = 'id_rm_tp')");
        $idxStmt->execute();
        $hasIdx = (int)$idxStmt->fetchColumn() > 0;

        if (!$hasIdx) {
            $sqlIdx = "ALTER TABLE `cbt_bank_soal` ADD INDEX `idx_cbt_bank_rm_tp` (`id_rm_tp`)";
            if ($apply) {
                $pdo->exec($sqlIdx);
                $actions[] = 'APPLIED cbt_bank_soal index idx_cbt_bank_rm_tp';
            } else {
                $actions[] = 'WOULD ADD cbt_bank_soal index idx_cbt_bank_rm_tp';
            }
        } else {
            $actions[] = 'OK cbt_bank_soal.id_rm_tp index already exists';
        }

        return $actions;
    }
}
