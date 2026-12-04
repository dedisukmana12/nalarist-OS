-- Migration: Prevent Double Billing (BL-010)
-- Date: 2026-12-04
-- Purpose: Add UNIQUE constraint to prevent duplicate billings for same student + item + period

-- Apply to: All tenant databases (nos_t_*)

-- Check if constraint already exists
-- If exists, this will fail safely (can be ignored)

ALTER TABLE keu_tagihan 
ADD UNIQUE KEY uniq_tagihan_siswa_item_periode (id_siswa, item_id, periode_label);

-- What this prevents:
-- - Two admins clicking "Generate Billing" simultaneously
-- - System generating duplicate bills for same month
-- - API retry causing duplicate charges

-- Example duplicate scenario (NOW PREVENTED):
-- INSERT INTO keu_tagihan (id_siswa, item_id, periode_label, jumlah) VALUES (123, 1, '2024-01', 500000);
-- INSERT INTO keu_tagihan (id_siswa, item_id, periode_label, jumlah) VALUES (123, 1, '2024-01', 500000);
-- ↑ Second INSERT will fail with: ERROR 1062 (23000): Duplicate entry

-- Testing:
-- 1. Try to generate billing twice for same student/month
-- 2. Expected: Second attempt fails gracefully (MySQL error 1062)
-- 3. Application should catch this and return friendly message

-- Note: Existing duplicates (if any) must be cleaned up manually BEFORE applying this migration
-- Check for existing duplicates:
-- SELECT id_siswa, item_id, periode_label, COUNT(*) as duplicates
-- FROM keu_tagihan
-- GROUP BY id_siswa, item_id, periode_label
-- HAVING COUNT(*) > 1;

-- Rollback (if needed):
-- ALTER TABLE keu_tagihan DROP INDEX uniq_tagihan_siswa_item_periode;
