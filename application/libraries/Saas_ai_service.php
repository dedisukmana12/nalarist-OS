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
                $this->master->where('id', (int)$row->id)->update('saas_tenants', [
                    'ai_used_this_month' => 0,
                    'ai_quota_reset_ym'  => $ym,
                ]);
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
        $t = $this->getTenantContext();
        if (!$t) return;
        $this->master->set('ai_used_this_month', 'ai_used_this_month + ' . (int)$credits, false)
            ->where('id', (int)$t->id)->update('saas_tenants');
        $this->master->insert('saas_ai_usage_logs', [
            'tenant_id'    => (int)$t->id,
            'kode_tenant'  => $t->kode_tenant,
            'ym'           => date('Y-m'),
            'provider'     => substr((string)$provider, 0, 40),
            'model'        => substr((string)$model, 0, 120),
            'credits_used' => (int)$credits,
        ]);
    }
}
