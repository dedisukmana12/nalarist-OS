-- Migration: Create rm_legger_nilai table
-- Phase 2 HIGH: TP → Legger Nilai Auto-Aggregation
-- Author: NOS Rapor Team
-- Date: 2026-12-01

-- Legger Nilai: Auto-aggregated grade summary from TP scores
-- Kurikulum Merdeka format: Predikat A/B/C/D based on nilai_akhir
CREATE TABLE IF NOT EXISTS `rm_legger_nilai` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `id_tp` INT(11) NOT NULL COMMENT 'FK to master_tp via context',
    `id_smt` INT(11) NOT NULL COMMENT 'FK to master_smt via context',
    `id_kelas` INT(11) NOT NULL COMMENT 'FK to master_kelas',
    `id_mapel` INT(11) NOT NULL COMMENT 'FK to master_mapel',
    `id_siswa` INT(11) NOT NULL COMMENT 'FK to master_siswa',
    
    -- Aggregated scores from rm_nilai_tp
    `rata_sumatif` DECIMAL(5,2) NULL COMMENT 'Average of all TP sumatif scores',
    `rata_formatif` DECIMAL(5,2) NULL COMMENT 'Average of all TP formatif scores',
    `nilai_akhir` DECIMAL(5,2) NULL COMMENT 'Final score (weighted or max)',
    
    -- Kurikulum Merdeka predikat
    `predikat` ENUM('A','B','C','D') NULL COMMENT 'A: >90, B: 80-90, C: 70-80, D: <70',
    `deskripsi_capaian` TEXT NULL COMMENT 'Narasi capaian kompetensi',
    
    -- Metadata for analysis
    `jumlah_tp_dinilai` INT(11) DEFAULT 0 COMMENT 'Count of TPs with scores',
    `jumlah_tp_tercapai` INT(11) DEFAULT 0 COMMENT 'Count of TPs with status=tercapai',
    `persentase_ketercapaian` DECIMAL(5,2) NULL COMMENT 'Percentage of TPs achieved',
    
    -- Timestamps
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Constraints
    UNIQUE KEY `uniq_legger` (`id_tp`, `id_smt`, `id_kelas`, `id_mapel`, `id_siswa`),
    INDEX `idx_legger_ctx` (`id_tp`, `id_smt`, `id_kelas`, `id_mapel`),
    INDEX `idx_legger_siswa` (`id_siswa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Legger Nilai: Auto-aggregated from TP scores';
