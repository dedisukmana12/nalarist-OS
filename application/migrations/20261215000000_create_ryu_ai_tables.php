<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Migration: Create RYU AI tables in nos_saas_master.
 *
 * Creates:
 *   saas_ryu_config      — provider/model configuration key-value store
 *   saas_ai_quotas       — monthly token quota per tenant
 *   saas_ai_quota_logs   — audit log for consume/topup/reset actions
 *
 * Note: This migration targets nos_saas_master, not tenant DBs.
 * Run via php scripts/migrate_all_tenants.php or manually with Founder authorization.
 */
class Migration_Create_ryu_ai_tables extends CI_Migration
{
    public function up()
    {
        // saas_ryu_config: provider/model config (IF NOT EXISTS = idempotent)
        if (!$this->db->query("CREATE TABLE IF NOT EXISTS saas_ryu_config (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            config_key VARCHAR(100) NOT NULL,
            config_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_ryu_config_key (config_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")) {
            throw new RuntimeException('saas_ryu_config creation failed.');
        }

        // Seed defaults (INSERT IGNORE = idempotent, never overwrites existing config)
        $this->db->query(
            "INSERT IGNORE INTO saas_ryu_config (config_key, config_value) VALUES (?, ?)",
            ['ai_default_provider', 'gemini']
        );
        $this->db->query(
            "INSERT IGNORE INTO saas_ryu_config (config_key, config_value) VALUES (?, ?)",
            ['ai_gemini_model', 'gemini-1.5-flash']
        );

        // saas_ai_quotas: monthly token quota per tenant (IF NOT EXISTS = idempotent)
        if (!$this->db->query("CREATE TABLE IF NOT EXISTS saas_ai_quotas (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            bulan VARCHAR(7) NOT NULL,
            quota_total INT NOT NULL DEFAULT 100000,
            quota_used INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_tenant_bulan (tenant_id, bulan)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")) {
            throw new RuntimeException('saas_ai_quotas creation failed.');
        }

        // saas_ai_quota_logs: consume/topup/reset audit trail (IF NOT EXISTS = idempotent)
        if (!$this->db->query("CREATE TABLE IF NOT EXISTS saas_ai_quota_logs (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            action_type ENUM('consume','topup','reset') NOT NULL,
            tokens INT NOT NULL,
            user_id INT NULL,
            user_type VARCHAR(20) NULL,
            keterangan VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")) {
            throw new RuntimeException('saas_ai_quota_logs creation failed.');
        }

        // Verify tables exist
        foreach (['saas_ryu_config', 'saas_ai_quotas', 'saas_ai_quota_logs'] as $table) {
            if (!$this->db->table_exists($table)) {
                throw new RuntimeException("Table {$table} not found after migration.");
            }
        }
    }

    public function down()
    {
        $this->db->query('DROP TABLE IF EXISTS saas_ai_quota_logs');
        $this->db->query('DROP TABLE IF EXISTS saas_ai_quotas');
        $this->db->query('DROP TABLE IF EXISTS saas_ryu_config');
    }
}
