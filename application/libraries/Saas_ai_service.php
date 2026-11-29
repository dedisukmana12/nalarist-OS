<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Saas_ai_service — Centralized Managed AI Gateway, Monthly Quota Metering & Cost Control
 */
class Saas_ai_service
{
    private $master;

    public function __construct()
    {
        $CI =& get_instance();
        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';
        $db   = defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master';

        $this->master = $CI->load->database([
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
    }

    public function getTenantContext()
    {
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
        $row  = $this->master->select('t.*, p.ai_quota_monthly, p.nama AS nama_paket')
            ->from('saas_tenants t')
            ->join('saas_packages p', 'p.id = t.package_id', 'left')
            ->where('t.kode_tenant', $kode)
            ->get()->row();

        if ($row) {
            $ym = date('Y-m');
            if ($row->ai_quota_reset_ym !== $ym) {
                $this->master->query(
                    'UPDATE saas_tenants SET ai_used_this_month=0, ai_quota_reset_ym=? WHERE id=? AND ai_quota_reset_ym<>?',
                    [$ym, (int)$row->id, $ym]
                );
                $row->ai_used_this_month = 0;
                $row->ai_quota_reset_ym  = $ym;
            }
        }
        return $row;
    }

    public function getCentralAiConfig()
    {
        return $this->master->get_where('saas_ai_config', ['id' => 1])->row();
    }

    public function isManagedMode()
    {
        $t = $this->getTenantContext();
        return !$t || $t->ai_mode !== 'byok';
    }

    public function getQuotaSummary()
    {
        $t = $this->getTenantContext();
        if (!$t) {
            return ['limit' => 100, 'used' => 0, 'bonus' => 0, 'remaining' => 100, 'mode' => 'managed'];
        }
        $limit = (int)$t->ai_quota_monthly + (int)$t->ai_quota_bonus;
        $used  = (int)$t->ai_used_this_month;
        return [
            'limit'     => $limit,
            'monthly'   => (int)$t->ai_quota_monthly,
            'bonus'     => (int)$t->ai_quota_bonus,
            'used'      => $used,
            'remaining' => max(0, $limit - $used),
            'mode'      => $t->ai_mode,
        ];
    }

    public function canUseAi()
    {
        $t = $this->getTenantContext();
        if ($t && $t->ai_mode === 'byok') {
            return ['allowed' => true, 'message' => 'BYOK'];
        }
        $q = $this->getQuotaSummary();
        if ($q['remaining'] <= 0) {
            return [
                'allowed' => false,
                'message' => "Kuota NOS AI bulan ini ({$q['used']}/{$q['limit']} kredit) telah habis. Hubungi tim NOS SaaS untuk tambah kredit atau upgrade paket.",
            ];
        }
        return ['allowed' => true, 'message' => 'OK'];
    }

    public function consumeCredit($provider = 'mantahost', $model = 'gpt-4o-mini', $credits = 1)
    {
        return $this->deduct_credit($provider, $model, $credits);
    }

    /**
     * Atomically reserve credits before inference. The tenant row is locked
     * before quota validation so parallel requests cannot overshoot the limit.
     */
    public function reserve_credit($provider = 'mantahost', $model = 'gpt-4o-mini', $credits = 1)
    {
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
        $credits = max(1, (int)$credits);
        $ym = date('Y-m');

        $this->master->trans_begin();
        try {
            $tenant = $this->master->query(
                'SELECT t.*, p.ai_quota_monthly FROM saas_tenants t LEFT JOIN saas_packages p ON p.id=t.package_id WHERE t.kode_tenant=? LIMIT 1 FOR UPDATE',
                [$kode]
            )->row();
            if (!$tenant) throw new Exception('Tenant AI tidak ditemukan.');

            $charged = 0;
            $used = $tenant->ai_quota_reset_ym === $ym ? (int)$tenant->ai_used_this_month : 0;
            if ($tenant->ai_mode !== 'byok') {
                $limit = (int)$tenant->ai_quota_monthly + (int)$tenant->ai_quota_bonus;
                if (($used + $credits) > $limit) {
                    throw new Exception("Kuota NOS AI bulan ini ({$used}/{$limit} kredit) telah habis.", 402);
                }
                $this->master->query(
                    'UPDATE saas_tenants SET ai_used_this_month=?, ai_quota_reset_ym=? WHERE id=?',
                    [$used + $credits, $ym, (int)$tenant->id]
                );
                $charged = $credits;
            }

            $this->master->insert('saas_ai_usage_logs', [
                'tenant_id'    => (int)$tenant->id,
                'kode_tenant'  => $tenant->kode_tenant,
                'ym'           => $ym,
                'provider'     => substr((string)$provider, 0, 40),
                'model'        => substr((string)$model, 0, 120),
                'credits_used' => $charged,
            ]);
            $reservationId = (int)$this->master->insert_id();

            if (!$this->master->trans_status()) throw new Exception('Transaksi reservasi kredit AI gagal.');
            $this->master->trans_commit();
            return ['reservation_id' => $reservationId, 'deducted' => $charged, 'used' => $used + $charged, 'tenant_id' => (int)$tenant->id];
        } catch (Throwable $e) {
            $this->master->trans_rollback();
            throw $e;
        }
    }

    public function deduct_credit($provider = 'mantahost', $model = 'gpt-4o-mini', $credits = 1)
    {
        return $this->reserve_credit($provider, $model, $credits);
    }

    /** Release a pre-inference reservation when the provider call fails. */
    public function refund_credit($reservationId, $credits = 1)
    {
        $reservationId = (int)$reservationId;
        if ($reservationId <= 0) return false;
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
        $ym = date('Y-m');
        $this->master->trans_begin();
        try {
            $tenant = $this->master->query('SELECT id,ai_used_this_month,ai_quota_reset_ym FROM saas_tenants WHERE kode_tenant=? LIMIT 1 FOR UPDATE', [$kode])->row();
            $log = $this->master->query('SELECT id,ym,credits_used FROM saas_ai_usage_logs WHERE id=? AND kode_tenant=? LIMIT 1 FOR UPDATE', [$reservationId, $kode])->row();
            if ($tenant && $log) {
                $this->master->query('DELETE FROM saas_ai_usage_logs WHERE id=? AND kode_tenant=?', [$reservationId, $kode]);
                if ((int)$log->credits_used > 0 && $log->ym === $ym && $tenant->ai_quota_reset_ym === $ym) {
                    $used = max(0, (int)$tenant->ai_used_this_month - (int)$log->credits_used);
                    $this->master->query('UPDATE saas_tenants SET ai_used_this_month=? WHERE id=?', [$used, (int)$tenant->id]);
                }
            }
            if (!$this->master->trans_status()) throw new Exception('Transaksi pengembalian kredit AI gagal.');
            $this->master->trans_commit();
            return (bool)$log;
        } catch (Throwable $e) {
            $this->master->trans_rollback();
            throw $e;
        }
    }

    public function getUsageLogs(int $limit = 50): array
    {
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
        $limit = max(1, min(200, $limit));
        return $this->master->query(
            'SELECT id,tenant_id,kode_tenant,ym,provider,model,credits_used,created_at FROM saas_ai_usage_logs WHERE kode_tenant=? ORDER BY id DESC LIMIT ?',
            [$kode, $limit]
        )->result();
    }
}
