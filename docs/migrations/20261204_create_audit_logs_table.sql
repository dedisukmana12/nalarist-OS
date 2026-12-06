-- Migration: Create audit_logs table for GAP-009 compliance
-- Date: 2026-12-04 (reconciled 2026-12-06 with Audit_logger.php)
-- Purpose: Enable comprehensive audit trail for security-sensitive operations

-- Apply to: All tenant databases (nos_t_*)

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL COMMENT 'Who performed the action',
  `school_id` INT NOT NULL COMMENT 'Which tenant',
  `action` VARCHAR(60) NOT NULL COMMENT 'delete, update, void, promote, etc',
  `target_type` VARCHAR(60) NOT NULL COMMENT 'student, transaction, grade, etc',
  `target_id` VARCHAR(60) NOT NULL COMMENT 'ID of affected record',
  `metadata_json` TEXT DEFAULT NULL COMMENT 'Additional context (before/after values)',
  `ip_address` VARCHAR(45) DEFAULT NULL COMMENT 'IPv4 or IPv6',
  `user_agent` TEXT DEFAULT NULL COMMENT 'Browser/client identifier',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When action occurred',
  PRIMARY KEY (`id`),
  KEY `idx_user_action` (`user_id`, `action`),
  KEY `idx_target` (`target_type`, `target_id`),
  KEY `idx_school_created` (`school_id`, `created_at`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Audit trail for sensitive operations (compliance)';

-- Example queries enabled by indexes:

-- 1. Find all actions by a user in last 30 days
-- SELECT * FROM audit_logs 
-- WHERE school_id = 1 AND user_id = 123 
-- AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
-- ORDER BY created_at DESC;

-- 2. Reconstruct full history of a student record
-- SELECT * FROM audit_logs 
-- WHERE target_type = 'master_siswa' AND target_id = '456'
-- ORDER BY created_at ASC;

-- 3. Find all failed login attempts (security monitoring)
-- SELECT * FROM audit_logs 
-- WHERE log_type = 'security' AND action = 'login_failed'
-- AND created_at >= DATE_SUB(NOW(), INTERVAL 1 DAY)
-- ORDER BY created_at DESC;

-- 4. Find who deleted a specific record
-- SELECT * FROM audit_logs 
-- WHERE target_type = 'kesiswaan_proker' AND target_id = '789'
-- AND action = 'delete'
-- ORDER BY created_at DESC LIMIT 1;

-- Retention policy: Run cleanup monthly via cron
-- DELETE FROM audit_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
-- Or use Audit_logger::cleanup(90) from application

-- Storage estimates:
-- - Average row size: ~500 bytes (with metadata JSON)
-- - 1,000 operations/day = ~15 MB/month = ~180 MB/year
-- - With 90-day retention: ~45 MB per tenant
-- - 100 tenants: ~4.5 GB total (manageable)

-- Performance notes:
-- - INSERT is fast (no foreign keys, simple indexes)
-- - Queries by school_id + created_at are optimized
-- - Consider partitioning by RANGE(created_at) if > 10M rows

-- Rollback (if needed):
-- DROP TABLE IF EXISTS `audit_logs`;
