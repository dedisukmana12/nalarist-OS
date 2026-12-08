-- Phase 1 Unified Identity Links (Satu Data)
-- Date: 2026-12-07
-- Non-destructive, additive id_user links across master_siswa, sdm_pegawai_profil, and alumni_profil.
-- Run via: php scripts/migrate_unified_identity.php --db=<tenant_db> --apply

-- 1. Link master_siswa -> users.id
ALTER TABLE master_siswa
ADD COLUMN id_user INT(11) UNSIGNED NULL
COMMENT 'Link to users.id (Ion Auth)'
AFTER id_siswa;

CREATE INDEX idx_master_siswa_id_user ON master_siswa(id_user);

-- 2. Link sdm_pegawai_profil -> users.id (supports both Guru and Tendik)
ALTER TABLE sdm_pegawai_profil
ADD COLUMN id_user INT(11) UNSIGNED NULL
COMMENT 'Link to users.id (Ion Auth) for Guru and Tendik'
AFTER id_guru;

CREATE INDEX idx_sdm_pegawai_id_user ON sdm_pegawai_profil(id_user);

-- 3. Link alumni_profil -> users.id (optional account link)
ALTER TABLE alumni_profil
ADD COLUMN id_user INT(11) UNSIGNED NULL
COMMENT 'Optional link to users.id (Ion Auth)'
AFTER id_siswa;

CREATE INDEX idx_alumni_profil_id_user ON alumni_profil(id_user);

-- 4. Backfill existing links
UPDATE master_siswa ms
INNER JOIN users u ON u.username = ms.username
SET ms.id_user = u.id
WHERE ms.id_user IS NULL AND ms.username IS NOT NULL AND ms.username <> '';

UPDATE master_guru mg
INNER JOIN users u ON u.username = mg.username
SET mg.id_user = u.id
WHERE (mg.id_user IS NULL OR mg.id_user = 0) AND mg.username IS NOT NULL AND mg.username <> '';

UPDATE sdm_pegawai_profil sp
INNER JOIN master_guru mg ON mg.id_guru = sp.id_guru
SET sp.id_user = mg.id_user
WHERE sp.id_user IS NULL AND mg.id_user IS NOT NULL AND mg.id_user > 0;
