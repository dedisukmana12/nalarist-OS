<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Saas_ai_service — Centralized Managed AI Gateway, Monthly Quota Metering & Cost Control
 */
class Saas_ai_service
{
    private $master;
    protected $ci;

    public function __construct()
    {
        $CI =& get_instance();
        $this->ci = $CI;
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

    protected function ensureCreditTables(): void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_topups (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NOT NULL,
            credits INT UNSIGNED NOT NULL,
            expires_at DATETIME NOT NULL,
            consumed INT UNSIGNED NOT NULL DEFAULT 0,
            status ENUM('active','expired','depleted') NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            KEY idx_tenant_expiry (tenant_id,expires_at,status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_daily_usage (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            usage_date DATE NOT NULL,
            credits_used INT UNSIGNED NOT NULL DEFAULT 0,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_tenant_user_day (tenant_id,user_id,usage_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function actionCredits(string $action): int
    {
        return [
            'text_chat_soal' => 1,
            'image_illustration' => 4,
            'lesson_presentation_video' => 10,
            'generative_video_clip_5s_720p' => 20,
        ][strtolower($action)] ?? 1;
    }

    public function reserveActionCredit(int $userId, string $action, int $credits = 0, string $tier = 'flash'): array
    {
        $this->ensureCreditTables();
        $credits = $credits > 0 ? $credits : $this->actionCredits($action);
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
        $today = date('Y-m-d');
        $ym = date('Y-m');

        $dailyLimit = 0;
        if (isset($this->ci->db) && $this->ci->db->table_exists('ai_settings')) {
            $row = $this->ci->db->get_where('ai_settings',['tenant_code'=>$kode])->row();
            if ($row && $this->ci->db->field_exists('daily_limit_per_user','ai_settings')) {
                $dailyLimit = (int)$row->daily_limit_per_user;
            }
        }

        $this->master->trans_begin();
        try {
            $tenant = $this->master->query(
                'SELECT t.*, p.ai_quota_monthly FROM saas_tenants t LEFT JOIN saas_packages p ON p.id=t.package_id WHERE t.kode_tenant=? LIMIT 1 FOR UPDATE',
                [$kode]
            )->row();
            if (!$tenant) throw new Exception('Tenant AI tidak ditemukan.',404);

            $usedYm = $tenant->ai_quota_reset_ym === $ym ? (int)$tenant->ai_used_this_month : 0;
            $starterLimit = (int)$tenant->ai_quota_monthly;
            $starterRemaining = max(0,$starterLimit-$usedYm);

            $topups = $this->master->query(
                'SELECT * FROM saas_ai_topups WHERE tenant_id=? AND status="active" AND expires_at>? ORDER BY expires_at ASC,id ASC FOR UPDATE',
                [(int)$tenant->id,date('Y-m-d H:i:s')]
            )->result();
            $topupRemaining = 0;
            foreach ($topups as $top) $topupRemaining += max(0,(int)$top->credits-(int)$top->consumed);

            if ($tenant->ai_mode !== 'byok' && ($starterRemaining+$topupRemaining)<$credits) {
                throw new Exception("Pulsa/kuota NOS AI tidak cukup untuk aksi {$action}. Kredit tersedia: ".($starterRemaining+$topupRemaining).", dibutuhkan: {$credits}.",402);
            }

            $dailyRow = $this->master->query(
                'SELECT * FROM saas_ai_daily_usage WHERE tenant_id=? AND user_id=? AND usage_date=? LIMIT 1 FOR UPDATE',
                [(int)$tenant->id,$userId,$today]
            )->row();
            $dailyUsed = $dailyRow ? (int)$dailyRow->credits_used : 0;
            if ($dailyLimit>0 && $dailyUsed+$credits>$dailyLimit) {
                throw new Exception("Jatah harian kredit AI Anda sudah habis ({$dailyUsed}/{$dailyLimit} kredit). Silakan lanjutkan besok.",402);
            }

            $starterCharged=0;$topupCharged=0;
            if ($tenant->ai_mode !== 'byok') {
                $starterCharged=min($credits,$starterRemaining);
                $need=$credits-$starterCharged;
                foreach ($topups as $top) {
                    if ($need<=0) break;
                    $remaining=max(0,(int)$top->credits-(int)$top->consumed);
                    $take=min($need,$remaining);
                    if ($take>0) {
                        $this->master->query('UPDATE saas_ai_topups SET consumed=consumed+?,status=IF(consumed+? >= credits,"depleted","active") WHERE id=?',
                            [$take,$take,(int)$top->id]);
                        $topupCharged += $take;
                        $need -= $take;
                    }
                }
                $this->master->query('UPDATE saas_tenants SET ai_used_this_month=?,ai_quota_reset_ym=? WHERE id=?',
                    [$usedYm+$starterCharged,$ym,(int)$tenant->id]);
            }

            if ($dailyRow) {
                $this->master->query('UPDATE saas_ai_daily_usage SET credits_used=credits_used+? WHERE id=?',[$credits,(int)$dailyRow->id]);
            } else {
                $this->master->insert('saas_ai_daily_usage',['tenant_id'=>(int)$tenant->id,'user_id'=>$userId,'usage_date'=>$today,'credits_used'=>$credits]);
            }

            $this->master->insert('saas_ai_usage_logs',[
                'tenant_id'=>(int)$tenant->id,'kode_tenant'=>$kode,'ym'=>$ym,'provider'=>'nos_ai',
                'model'=>substr($tier,0,120),'credits_used'=>$credits,
            ]);
            $reservationId=(int)$this->master->insert_id();
            if (!$this->master->trans_status()) throw new Exception('Reservasi pulsa AI gagal.');
            $this->master->trans_commit();
            return [
                'reservation_id'=>$reservationId,'deducted'=>$credits,'starter_charged'=>$starterCharged,
                'topup_charged'=>$topupCharged,'used'=>$usedYm+$starterCharged,'daily_used'=>$dailyUsed+$credits,
            ];
        } catch (Throwable $e) {
            $this->master->trans_rollback();
            throw $e;
        }
    }
}
