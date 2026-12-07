-- Phase 1 Integration Links: ATP → TP and Modul Ajar → Jurnal Mengajar
-- Date: 2026-12-07
-- Part of: Kurikulum Merdeka Integration Roadmap

-- Task 1: Link ATP to TP (rm_tp)
ALTER TABLE rm_tp 
ADD COLUMN id_perangkat_atp INT(11) NULL 
COMMENT 'FK to kurikulum_perangkat_ajar for ATP source' 
AFTER kktp_deskripsi;

CREATE INDEX idx_perangkat_atp ON rm_tp(id_perangkat_atp);

-- Task 2: Link Modul Ajar to Jurnal Mengajar (presensi_kbm_jurnal)
ALTER TABLE presensi_kbm_jurnal 
ADD COLUMN id_perangkat_modul INT(11) NULL 
COMMENT 'FK to kurikulum_perangkat_ajar for Modul Ajar reference' 
AFTER catatan_kbm;

CREATE INDEX idx_perangkat_modul ON presensi_kbm_jurnal(id_perangkat_modul);

-- Note: These are nullable FKs to maintain backward compatibility
-- Existing TP and Jurnal records will have NULL values (manual/ad-hoc entries)
