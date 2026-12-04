-- Migration: Create audit_logs table for GAP-009 compliance
-- Date: 2026-12-04
-- Purpose: Enable comprehensive audit trail for security-sensitive operations

-- Apply to: All tenant databases (nos_t_*)
-- Apply to: Core database (nos_core) if tracking cross-tenant operations

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id_log` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  
  -- Context: Who, When, Where
  `school_id` INT UNSIGNED DEFAULT NULL COMMENT 'Tenant isolation (NULL for saasowner ops)',
  `user_id` INT UNSIGNED DEFAULT NULL COMMENT 'User who performed action (NULL for system)',
  `username` VARCHAR(100) DEFAULT NULL COMMENT 'Username for quick reference',
  `ip_address` VARCHAR(45) DEFAULT NULL COMMENT 'IPv4 or IPv6',
  `user_agent` VARCHAR(255) DEFAULT NULL COMMENT 'Browser/client identifier',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'When action occurred',
  
  -- Action: What happened
  `log_type` ENUM(
    'auth',         -- Login, logout, password change, MFA
    'data_change',  -- Create, update, delete records
    'access',       -- Read sensitive data (PII, financial)
    'system',       -- Configuration change, permission grant
    'security'      -- Failed login, suspicious activity
  ) NOT NULL DEFAULT 'data_change',
  
  `action` VARCHAR(50) NOT NULL COMMENT 'create, update, delete, read, login, etc',
  
  -- Target: What was affected
  `target_type` VARCHAR(100) NOT NULL COMMENT 'Table name or resource type',
  `target_id` VARCHAR(100) NOT NULL COMMENT 'Record ID or identifier',
  
  -- Details: Additional context (JSON)
  `metadata` TEXT DEFAULT NULL COMMENT 'JSON: before/after, reason, errors, etc',
  
  -- Performance: indexed for fast queries
  PRIMARY KEY (`id_log`),
  KEY `idx_school_user` (`school_id`, `user_id`),
  KEY `idx_created` (`created_at`),
  KEY `idx_target` (`target_type`, `target_id`),
  KEY `idx_log_type` (`log_type`),
  KEY `idx_action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Audit trail for security-sensitive operations (GAP-009)';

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
