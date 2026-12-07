-- Migration: Create rm_ekstra_nilai table
-- Phase 2 HIGH: Ekstrakurikuler di Rapor Merdeka
-- Author: NOS Rapor Team
-- Date: 2026-12-01

-- Ekstrakurikuler nilai: Kurikulum Merdeka format (predikat + deskripsi)
-- Note: Different from K-13 rapor_ekstra which uses numeric scores
CREATE TABLE IF NOT EXISTS `rm_ekstra_nilai` (
    `id` INT(11) AUTO_INCREMENT PRIMARY KEY,
    `id_tp` INT(11) NOT NULL COMMENT 'FK to master_tp via context',
    `id_smt` INT(11) NOT NULL COMMENT 'FK to master_smt via context',
    `id_siswa` INT(11) NOT NULL COMMENT 'FK to master_siswa',
    `id_ekstra` INT(11) NOT NULL COMMENT 'FK to master_ekstra',
    
    -- Kurikulum Merdeka format: Predikat only (no numeric score)
    `predikat` ENUM('Sangat Baik','Baik','Cukup') NOT NULL DEFAULT 'Baik' 
        COMMENT 'Kurikulum Merdeka ekstrakurikuler predikat',
    `deskripsi` TEXT NULL COMMENT 'Narasi kegiatan dan capaian siswa dalam ekstra',
    
    -- Metadata
    `created_by` INT(11) NULL COMMENT 'User ID (pembina ekstra or wali kelas)',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Constraints
    UNIQUE KEY `uniq_ekstra_siswa` (`id_tp`, `id_smt`, `id_siswa`, `id_ekstra`),
    INDEX `idx_ekstra_ctx` (`id_tp`, `id_smt`, `id_siswa`),
    INDEX `idx_ekstra_pembina` (`id_ekstra`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Ekstrakurikuler nilai - Kurikulum Merdeka format';
