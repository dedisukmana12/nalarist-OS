-- Migration: Add ATP rujukan reference to kurikulum_perangkat_ajar
-- Phase 2 HIGH: PROTA/PROSEM → ATP Consistency
-- Author: NOS Kurikulum Team
-- Date: 2026-12-01

-- Add FK column for ATP reference (nullable for backward compatibility)
ALTER TABLE `kurikulum_perangkat_ajar` 
ADD COLUMN `id_atp_rujukan` INT(11) NULL 
COMMENT 'FK to ATP document (required for PROTA/PROSEM consistency)' 
AFTER `id_mapel`;

-- Create index for performance
CREATE INDEX `idx_atp_rujukan` ON `kurikulum_perangkat_ajar`(`id_atp_rujukan`);

-- Add check constraint (MySQL 8.0.16+) or rely on application-level validation
-- Note: CodeIgniter validation will enforce: jenis IN ('prota','prosem') REQUIRES id_atp_rujukan NOT NULL
