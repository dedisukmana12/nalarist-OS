<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ai_quota_service — Monthly token quota management for RYU AI per tenant.
 *
 * All quota data lives in nos_saas_master (never tenant DB).
 * Uses saas_ai_quotas and saas_ai_quota_logs tables.
 */
class Ai_quota_service
{
    protected $ci;
    protected $master;

    public function __construct()
    {
        $this->ci =& get_instance();
        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';
        $db   = defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master';
        $this->master = $this->ci->load->database([
            'dsn'      => '',
            'hostname' => $host,
            'username' => $user,
            'password' => $pass,
            'database' => $db,
            'dbdriver' => 'mysqli',
            'dbprefix' => '',
            'pconnect' => FALSE,
            'db_debug' => FALSE,
            'char_set' => 'utf8mb4',
            'dbcollat' => 'utf8mb4_unicode_ci',
        ], true);
        $this->ensureQuotaTables();
    }

    protected function ensureQuotaTables(): void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_quotas (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            bulan VARCHAR(7) NOT NULL,
            quota_total INT NOT NULL DEFAULT 100000,
            quota_used INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_tenant_bulan (tenant_id, bulan)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_quota_logs (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            tenant_id INT NOT NULL,
            action_type ENUM('consume','topup','reset') NOT NULL,
            tokens INT NOT NULL,
            user_id INT NULL,
            user_type VARCHAR(20) NULL,
            keterangan VARCHAR(255),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    /**
     * Return remaining token quota for the current month.
     */
    public function getRemainingQuota(int $tenantId): int
    {
        $this->initQuotaIfNeeded($tenantId);
        $bulan = date('Y-m');
        $row = $this->master->get_where('saas_ai_quotas', [
            'tenant_id' => $tenantId,
            'bulan'     => $bulan,
        ])->row();
        if (!$row) {
            return 0;
        }
        return max(0, (int)$row->quota_total - (int)$row->quota_used);
    }

    /**
     * Consume tokens from the quota.
     * Returns false if quota is insufficient.
     */
    public function consumeQuota(int $tenantId, int $tokens): bool
    {
        $this->initQuotaIfNeeded($tenantId);
        $bulan = date('Y-m');

        // Use a transaction to avoid race condition
        $this->master->trans_start();

        $row = $this->master->query(
            "SELECT quota_total, quota_used FROM saas_ai_quotas WHERE tenant_id = ? AND bulan = ? FOR UPDATE",
            [$tenantId, $bulan]
        )->row();

        if (!$row) {
            $this->master->trans_rollback();
            return false;
        }

        $remaining = (int)$row->quota_total - (int)$row->quota_used;
        if ($remaining < $tokens) {
            $this->master->trans_rollback();
            return false;
        }

        $this->master->query(
            "UPDATE saas_ai_quotas SET quota_used = quota_used + ? WHERE tenant_id = ? AND bulan = ?",
            [$tokens, $tenantId, $bulan]
        );

        $this->master->insert('saas_ai_quota_logs', [
            'tenant_id'   => $tenantId,
            'action_type' => 'consume',
            'tokens'      => $tokens,
            'keterangan'  => 'RYU chat consume',
        ]);

        $this->master->trans_complete();
        return $this->master->trans_status();
    }

    /**
     * Add tokens to the quota total (topup by owner).
     */
    public function topupQuota(int $tenantId, int $tokens, int $ownerUserId): void
    {
        $this->initQuotaIfNeeded($tenantId);
        $bulan = date('Y-m');

        $this->master->query(
            "UPDATE saas_ai_quotas SET quota_total = quota_total + ? WHERE tenant_id = ? AND bulan = ?",
            [$tokens, $tenantId, $bulan]
        );

        $this->master->insert('saas_ai_quota_logs', [
            'tenant_id'   => $tenantId,
            'action_type' => 'topup',
            'tokens'      => $tokens,
            'user_id'     => $ownerUserId,
            'user_type'   => 'saas_owner',
            'keterangan'  => 'Topup kuota RYU oleh Owner',
        ]);
    }

    /**
     * Return quota usage details for a given month (defaults to current month).
     */
    public function getQuotaUsage(int $tenantId, string $bulan = ''): array
    {
        if ($bulan === '') {
            $bulan = date('Y-m');
        }
        $this->initQuotaIfNeeded($tenantId, $bulan);
        $row = $this->master->get_where('saas_ai_quotas', [
            'tenant_id' => $tenantId,
            'bulan'     => $bulan,
        ])->row();
        if (!$row) {
            return ['total' => 100000, 'used' => 0, 'remaining' => 100000, 'bulan' => $bulan];
        }
        $total     = (int) $row->quota_total;
        $used      = (int) $row->quota_used;
        $remaining = max(0, $total - $used);
        return ['total' => $total, 'used' => $used, 'remaining' => $remaining, 'bulan' => $bulan];
    }

    /**
     * Create quota row for tenant+month if it does not exist.
     * Default quota_total is 100000 tokens.
     */
    public function initQuotaIfNeeded(int $tenantId, string $bulan = ''): void
    {
        if ($bulan === '') {
            $bulan = date('Y-m');
        }
        $defaultQuota = 100000;

        // Try to read default from saas_packages via saas_tenants
        try {
            $row = $this->master->query(
                "SELECT p.ai_quota_monthly FROM saas_tenants t
                 LEFT JOIN saas_packages p ON p.id = t.package_id
                 WHERE t.id = ? LIMIT 1",
                [$tenantId]
            )->row();
            if ($row && isset($row->ai_quota_monthly) && (int)$row->ai_quota_monthly > 0) {
                $defaultQuota = (int) $row->ai_quota_monthly;
            }
        } catch (Throwable $e) {
            // Use default if lookup fails
        }

        $this->master->query(
            "INSERT IGNORE INTO saas_ai_quotas (tenant_id, bulan, quota_total, quota_used) VALUES (?, ?, ?, 0)",
            [$tenantId, $bulan, $defaultQuota]
        );
    }
}
