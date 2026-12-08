<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Saas_ai_service — Centralized Managed AI Gateway, Monthly Quota Metering & Cost Control
 */
class Saas_ai_service
{
    private $master;
    protected $ci;
    protected $centralConfigEnsured = false;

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

        return $row;
    }

    public function ensureCentralAiConfigTable(): void
    {
        if ($this->centralConfigEnsured) return;
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_config (
            id INT UNSIGNED NOT NULL PRIMARY KEY,
            provider VARCHAR(60) NOT NULL DEFAULT 'mantahost',
            api_url VARCHAR(255) NULL,
            api_key TEXT NULL,
            model VARCHAR(120) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 0,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->centralConfigEnsured = true;
    }

    public function getCentralAiConfig()
    {
        $this->ensureCentralAiConfigTable();
        return $this->master->get_where('saas_ai_config', ['id' => 1])->row();
    }

    public function getCentralAiConfigSummary(): array
    {
        $row = $this->getCentralAiConfig();
        $provider = $row ? trim((string)$row->provider) : 'mantahost';
        $apiUrl = $row ? trim((string)$row->api_url) : '';
        $model = $row ? trim((string)$row->model) : '';
        $rawKey = $row ? trim((string)$row->api_key) : '';
        $isActive = $row && (int)$row->is_active === 1;
        $hasKey = $rawKey !== '' && stripos($rawKey, 'GANTI_DENGAN_API_KEY') === false;

        $masked = '';
        if ($hasKey) {
            $len = strlen($rawKey);
            $masked = $len <= 10 ? str_repeat('•', $len) : substr($rawKey, 0, 5) . '••••' . substr($rawKey, -4);
        }

        return [
            'provider' => $provider !== '' ? $provider : 'mantahost',
            'api_url' => $apiUrl,
            'model' => $model,
            'is_active' => $isActive ? 1 : 0,
            'has_api_key' => $hasKey,
            'api_key_masked' => $masked,
            'effective_engine' => ($isActive && ($hasKey || $provider === 'custom')) ? 'live_api' : 'local_fallback',
            'updated_at' => $row->updated_at ?? null,
        ];
    }

    public function saveCentralAiConfig(array $input): array
    {
        $existing = $this->getCentralAiConfig();
        $provider = strtolower(trim((string)($input['provider'] ?? ($existing->provider ?? 'mantahost'))));
        if ($provider === '' || !preg_match('/^[a-z0-9_-]{1,60}$/', $provider)) {
            throw new RuntimeException('Nama provider AI tidak valid.');
        }

        $apiUrl = trim((string)($input['api_url'] ?? ($existing->api_url ?? '')));
        if ($apiUrl !== '' && !filter_var($apiUrl, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('Format Endpoint API URL tidak valid.');
        }

        $model = mb_substr(trim((string)($input['model'] ?? ($existing->model ?? ''))), 0, 120);
        $isActive = array_key_exists('is_active', $input)
            ? (filter_var($input['is_active'], FILTER_VALIDATE_BOOLEAN) ? 1 : 0)
            : (int)($existing->is_active ?? 0);

        $clearKey = !empty($input['clear_api_key']);
        $newKey = trim((string)($input['api_key'] ?? ''));
        $isMaskedInput = $newKey !== '' && (strpos($newKey, '****') !== false || strpos($newKey, '••••') !== false);
        if ($clearKey) {
            $finalKey = '';
        } elseif ($newKey !== '' && !$isMaskedInput) {
            $finalKey = $newKey;
        } else {
            $finalKey = $existing ? (string)$existing->api_key : '';
        }

        $data = [
            'id' => 1,
            'provider' => $provider,
            'api_url' => $apiUrl !== '' ? $apiUrl : null,
            'api_key' => $finalKey !== '' ? $finalKey : null,
            'model' => $model !== '' ? $model : null,
            'is_active' => $isActive,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $this->master->where('id', 1)->update('saas_ai_config', $data);
        } else {
            $this->master->insert('saas_ai_config', $data);
        }

        return $this->getCentralAiConfigSummary();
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
            return ['limit'=>0,'monthly'=>0,'bonus'=>0,'used'=>0,'remaining'=>0,'mode'=>'managed','package_quota_monthly'=>0,'package_quota_used'=>0,'package_quota_remaining'=>0,'topup_balance'=>0,'total_available_credits'=>0];
        }
        $ym=date('Y-m');
        $monthly=max(0,(int)$t->ai_quota_monthly);
        $used=$t->ai_quota_reset_ym===$ym?max(0,(int)$t->ai_used_this_month):0;
        $topup=0;
        if($this->master->table_exists('saas_ai_credit_ledger')){
            $package=$this->master->query("SELECT
                COALESCE(SUM(CASE WHEN entry_type='grant' THEN credits_delta ELSE 0 END),0) monthly_grant,
                COALESCE(SUM(credits_delta),0) remaining
                FROM saas_ai_credit_ledger
                WHERE tenant_id=? AND source_bucket='package_quota' AND period_ym=?",
                [(int)$t->id,$ym])->row();
            if($package&&(int)$package->monthly_grant>0){
                $monthly=(int)$package->monthly_grant;
                $used=max(0,$monthly-max(0,min($monthly,(int)$package->remaining)));
            }elseif($package&&$used===0){
                $used=max(0,-(int)$package->remaining);
            }
            $topupRow=$this->master->query("SELECT COALESCE(SUM(credits_delta),0) balance FROM saas_ai_credit_ledger WHERE tenant_id=? AND source_bucket='topup_balance'",[(int)$t->id])->row();
            $topup=max(0,(int)($topupRow->balance??0));
        }elseif($this->master->table_exists('saas_ai_topups')){
            $topupRow=$this->master->query('SELECT COALESCE(SUM(GREATEST(credits-consumed,0)),0) balance FROM saas_ai_topups WHERE tenant_id=?',[(int)$t->id])->row();
            $topup=max(0,(int)($topupRow->balance??0));
        }
        $remaining=max(0,$monthly-$used);
        $available=$remaining+$topup;
        return [
            'limit'=>$monthly+$topup,
            'monthly'=>$monthly,
            'bonus'=>$topup,
            'used'=>$used,
            'remaining'=>$available,
            'mode'      => $t->ai_mode,
            'package_quota_monthly'=>$monthly,
            'package_quota_used'=>$used,
            'package_quota_remaining'=>$remaining,
            'topup_balance'=>$topup,
            'total_available_credits'=>$available,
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

    public function consumeCredits($provider='mantahost',$model='gpt-4o-mini',$credits=1)
    {
        return$this->reserve_credit($provider,$model,$credits);
    }

    /**
     * Atomically reserve credits before inference. The tenant row is locked
     * before quota validation so parallel requests cannot overshoot the limit.
     */
    public function reserve_credit($provider = 'mantahost', $model = 'gpt-4o-mini', $credits = 1)
    {
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
        return$this->reserveLedgerCredits($kode,(string)$provider,(string)$model,max(1,(int)$credits),0,0);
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
        $this->ensureCreditTables();
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
        $ym = date('Y-m');
        $this->master->trans_begin();
        try {
            $tenant = $this->master->query('SELECT id,ai_used_this_month,ai_quota_reset_ym FROM saas_tenants WHERE kode_tenant=? LIMIT 1 FOR UPDATE', [$kode])->row();
            $log = $this->master->query('SELECT id,ym,credits_used,package_credits_used,topup_credits_used FROM saas_ai_usage_logs WHERE id=? AND kode_tenant=? LIMIT 1 FOR UPDATE', [$reservationId, $kode])->row();
            if ($tenant && $log) {
                $existing=$this->master->get_where('saas_ai_credit_ledger',['source_type'=>'ai_refund','source_ref'=>(string)$reservationId])->row();
                if($existing){$this->master->trans_commit();return false;}
                $charges=$this->master->where('tenant_id',(int)$tenant->id)->where('source_type','ai_usage')->where('source_ref',(string)$reservationId)->where('entry_type','consumption')->get('saas_ai_credit_ledger')->result();
                if($charges){
                    foreach($charges as$charge){
                        if((int)$charge->credits_delta>=0)continue;
                        if(!$this->master->insert('saas_ai_credit_ledger',[
                            'tenant_id'=>(int)$tenant->id,'source_bucket'=>$charge->source_bucket,'entry_type'=>'refund',
                            'credits_delta'=>abs((int)$charge->credits_delta),'period_ym'=>$charge->period_ym,
                            'source_type'=>'ai_refund','source_ref'=>(string)$reservationId,'description'=>'Pengembalian reservasi AI',
                        ]))throw new Exception('Pengembalian kredit AI gagal dicatat pada ledger.');
                    }
                    if($log->ym===$ym&&$tenant->ai_quota_reset_ym===$ym){
                        $used=$this->master->query("SELECT COALESCE(SUM(CASE WHEN entry_type='consumption' THEN -credits_delta WHEN entry_type='refund' THEN -credits_delta ELSE 0 END),0) used
                            FROM saas_ai_credit_ledger WHERE tenant_id=? AND source_bucket='package_quota' AND period_ym=?",
                            [(int)$tenant->id,$ym])->row();
                        $this->master->where('id',(int)$tenant->id)->update('saas_tenants',['ai_used_this_month'=>max(0,(int)($used->used??0))]);
                    }
                }elseif((int)$log->credits_used>0&&$log->ym===$ym&&$tenant->ai_quota_reset_ym===$ym){
                    $used=max(0,(int)$tenant->ai_used_this_month-(int)$log->credits_used);
                    $this->master->where('id',(int)$tenant->id)->update('saas_tenants',['ai_used_this_month'=>$used]);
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
        $this->ensureCreditTables();
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
        $limit = max(1, min(200, $limit));
        return $this->master->query(
            'SELECT id,tenant_id,kode_tenant,ym,provider,model,credits_used,prompt_tokens,completion_tokens,total_tokens,estimated_cost_idr,created_at FROM saas_ai_usage_logs WHERE kode_tenant=? ORDER BY id DESC LIMIT ?',
            [$kode, $limit]
        )->result();
    }

    /**
     * Deterministic IDR COGS estimation per 1M prompt/completion tokens.
     */
    public function estimateCostIdr(string $provider, string $model, int $promptTokens, int $completionTokens): float
    {
        $p = strtolower(trim($provider));
        $m = strtolower(trim($model));
        $promptTokens = max(0, $promptTokens);
        $completionTokens = max(0, $completionTokens);

        if ($p === 'custom') {
            return 0.0;
        }

        // IDR per 1,000,000 tokens (assuming ~Rp 16,000 / USD)
        $rates = [
            'gpt-4o-mini' => [2400.0, 9600.0],
            'openai/gpt-4o-mini' => [2400.0, 9600.0],
            'gpt-4.1-mini' => [6400.0, 25600.0],
            'gpt-4o' => [40000.0, 160000.0],
            'gpt-4.1' => [32000.0, 128000.0],
            'gemini-2.5-flash' => [1600.0, 6400.0],
            'gemini-2.0-flash' => [1600.0, 6400.0],
            'google/gemini-2.5-flash' => [1600.0, 6400.0],
            'gemini-2.5-pro' => [20000.0, 160000.0],
            'deepseek-chat' => [4320.0, 17600.0],
            'deepseek/deepseek-chat' => [4320.0, 17600.0],
            'deepseek-reasoner' => [8800.0, 35040.0],
            'llama-3.3-70b-versatile' => [9440.0, 12640.0],
            'llama-3.1-8b-instant' => [800.0, 1280.0],
            'qwen/qwen3-32b' => [4640.0, 9440.0],
            'anthropic/claude-3.5-sonnet' => [48000.0, 240000.0],
            'gpt-5-6-terra' => [3200.0, 12800.0],
            'gpt-6-luna' => [6400.0, 25600.0],
        ];

        $inRate = 3200.0;
        $outRate = 12800.0;
        if (isset($rates[$m])) {
            [$inRate, $outRate] = $rates[$m];
        } else {
            foreach ($rates as $key => $pair) {
                if ($m !== '' && strpos($m, $key) !== false) {
                    [$inRate, $outRate] = $pair;
                    break;
                }
            }
            if ($p === 'gemini' && $m === '') {
                [$inRate, $outRate] = [1600.0, 6400.0];
            } elseif ($p === 'deepseek' && $m === '') {
                [$inRate, $outRate] = [4320.0, 17600.0];
            } elseif ($p === 'groq' && $m === '') {
                [$inRate, $outRate] = [9440.0, 12640.0];
            }
        }

        $cost = (($promptTokens / 1000000.0) * $inRate) + (($completionTokens / 1000000.0) * $outRate);
        return round($cost, 4);
    }

    /**
     * Record token counts & estimated IDR COGS after provider inference.
     * Supports both managed reservations ($reservationId > 0) and BYOK mode ($reservationId = null/0).
     */
    public function recordTokenUsage(?int $reservationId, array $usage, string $provider = 'mantahost', string $model = ''): array
    {
        $this->ensureCreditTables();
        $promptTokens = max(0, (int)($usage['prompt_tokens'] ?? $usage['input_tokens'] ?? 0));
        $completionTokens = max(0, (int)($usage['completion_tokens'] ?? $usage['output_tokens'] ?? 0));
        $totalTokens = max($promptTokens + $completionTokens, (int)($usage['total_tokens'] ?? 0));
        $costIdr = $this->estimateCostIdr($provider, $model, $promptTokens, $completionTokens);

        $resId = (int)($reservationId ?? 0);
        if ($resId > 0) {
            $update = [
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'total_tokens' => $totalTokens,
                'estimated_cost_idr' => $costIdr,
            ];
            if (trim($provider) !== '') {
                $update['provider'] = substr(trim($provider), 0, 40);
            }
            if (trim($model) !== '') {
                $update['model'] = substr(trim($model), 0, 120);
            }
            $this->master->where('id', $resId)->update('saas_ai_usage_logs', $update);
        } else {
            $t = $this->getTenantContext();
            $kode = $t ? (string)$t->kode_tenant : (defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati');
            $tenantId = $t ? (int)$t->id : 0;
            $this->master->insert('saas_ai_usage_logs', [
                'tenant_id' => $tenantId,
                'kode_tenant' => substr($kode, 0, 80),
                'ym' => date('Y-m'),
                'provider' => substr(trim($provider) ?: 'custom', 0, 40),
                'model' => substr(trim($model) ?: 'byok', 0, 120),
                'credits_used' => 0,
                'package_credits_used' => 0,
                'topup_credits_used' => 0,
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
                'total_tokens' => $totalTokens,
                'estimated_cost_idr' => $costIdr,
            ]);
            $resId = (int)$this->master->insert_id();
        }

        return [
            'usage_log_id' => $resId,
            'prompt_tokens' => $promptTokens,
            'completion_tokens' => $completionTokens,
            'total_tokens' => $totalTokens,
            'estimated_cost_idr' => $costIdr,
        ];
    }

    protected function ensureCreditTables(): void
    {
        if(!$this->master->table_exists('saas_master_schema_versions')){
            if(!$this->master->query("CREATE TABLE IF NOT EXISTS saas_master_schema_versions (
                component VARCHAR(40) NOT NULL,version INT UNSIGNED NOT NULL,applied_at DATETIME NOT NULL,
                PRIMARY KEY(component)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"))throw new Exception('Tabel versi skema SaaS master gagal dibuat.');
        }
        $version=$this->master->get_where('saas_master_schema_versions',['component'=>'ai_credit'])->row();
        if($version&&(int)$version->version>=2)return;
        $lock=$this->master->query('SELECT GET_LOCK(?,30) acquired',['nos_saas_ai_credit_schema'])->row();
        if(!$lock||(int)$lock->acquired!==1)throw new Exception('Lock migrasi ledger kredit AI tidak tersedia.');
        try{
            $version=$this->master->get_where('saas_master_schema_versions',['component'=>'ai_credit'])->row();
            if($version&&(int)$version->version>=2)return;
            if(!$this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_credit_ledger (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                tenant_id INT UNSIGNED NOT NULL,
                source_bucket ENUM('package_quota','topup_balance') NOT NULL,
                entry_type ENUM('grant','consumption','refund','adjustment') NOT NULL,
                credits_delta INT NOT NULL,
                period_ym CHAR(7) NULL,
                source_type VARCHAR(32) NOT NULL,
                source_ref VARCHAR(120) NOT NULL,
                description VARCHAR(255) NULL,
                created_by INT UNSIGNED NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(id),
                UNIQUE KEY uq_ai_credit_source(tenant_id,source_bucket,entry_type,source_type,source_ref),
                KEY idx_ai_credit_tenant_period(tenant_id,period_ym,source_bucket,id),
                KEY idx_ai_credit_created(created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"))throw new Exception('Ledger kredit AI gagal dibuat.');
            if(!$this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_topups (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,tenant_id INT UNSIGNED NOT NULL,credits INT UNSIGNED NOT NULL,
                expires_at DATETIME NULL,consumed INT UNSIGNED NOT NULL DEFAULT 0,
                status ENUM('active','expired','depleted') NOT NULL DEFAULT 'active',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id),KEY idx_tenant_expiry(tenant_id,expires_at,status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"))throw new Exception('Tabel Top-Up AI gagal dibuat.');
            $expiry=$this->master->query("SHOW COLUMNS FROM saas_ai_topups LIKE 'expires_at'")->row();
            if($expiry&&stripos((string)$expiry->Null,'YES')===false
                &&!$this->master->query('ALTER TABLE saas_ai_topups MODIFY expires_at DATETIME NULL DEFAULT NULL'))throw new Exception('Saldo Top-Up AI gagal dijadikan non-ekspirasi.');
            if(!$this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_usage_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,tenant_id INT UNSIGNED NOT NULL,kode_tenant VARCHAR(80) NOT NULL,
                ym CHAR(7) NOT NULL,provider VARCHAR(40) NOT NULL,model VARCHAR(120) NOT NULL,
                credits_used INT UNSIGNED NOT NULL DEFAULT 0,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(id),KEY idx_tenant_ym(tenant_id,ym),KEY idx_kode_tenant(kode_tenant)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"))throw new Exception('Tabel log penggunaan AI gagal dibuat.');
            foreach([
                'package_credits_used'=>'INT UNSIGNED NOT NULL DEFAULT 0 AFTER credits_used',
                'topup_credits_used'=>'INT UNSIGNED NOT NULL DEFAULT 0 AFTER package_credits_used',
                'prompt_tokens'=>'INT UNSIGNED NOT NULL DEFAULT 0 AFTER topup_credits_used',
                'completion_tokens'=>'INT UNSIGNED NOT NULL DEFAULT 0 AFTER prompt_tokens',
                'total_tokens'=>'INT UNSIGNED NOT NULL DEFAULT 0 AFTER completion_tokens',
                'estimated_cost_idr'=>'DECIMAL(12,4) NOT NULL DEFAULT 0 AFTER total_tokens',
            ]as$field=>$definition){
                if(!$this->master->field_exists($field,'saas_ai_usage_logs')
                    &&!$this->master->query("ALTER TABLE saas_ai_usage_logs ADD COLUMN {$field} {$definition}"))throw new Exception('Kolom usage log AI gagal ditambahkan: '.$field);
            }
            if(!$this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_daily_usage (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,tenant_id INT UNSIGNED NOT NULL,user_id INT UNSIGNED NOT NULL,
                usage_date DATE NOT NULL,credits_used INT UNSIGNED NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY(id),UNIQUE KEY uq_tenant_user_day(tenant_id,user_id,usage_date)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"))throw new Exception('Tabel kuota harian AI gagal dibuat.');
            if(!$this->master->query("INSERT IGNORE INTO saas_ai_credit_ledger
                (tenant_id,source_bucket,entry_type,credits_delta,source_type,source_ref,description,created_at)
                SELECT tenant_id,'topup_balance','grant',credits,'legacy_topup',CONCAT('grant-',id),'Migrasi saldo Top-Up AI lama',created_at
                FROM saas_ai_topups WHERE credits>0"))throw new Exception('Saldo Top-Up AI lama gagal dimigrasikan.');
            if(!$this->master->query("INSERT IGNORE INTO saas_ai_credit_ledger
                (tenant_id,source_bucket,entry_type,credits_delta,source_type,source_ref,description,created_at)
                SELECT tenant_id,'topup_balance','consumption',-consumed,'legacy_topup',CONCAT('used-',id),'Pemakaian Top-Up AI lama',created_at
                FROM saas_ai_topups WHERE consumed>0"))throw new Exception('Pemakaian Top-Up AI lama gagal dimigrasikan.');
            if(!$this->master->query("UPDATE saas_ai_topups SET expires_at=NULL,status=IF(credits>consumed,'active','depleted')"))throw new Exception('Saldo Top-Up AI lama gagal dipertahankan.');
            if($this->master->table_exists('saas_tenants')&&$this->master->field_exists('ai_quota_bonus','saas_tenants')){
                if(!$this->master->query("INSERT IGNORE INTO saas_ai_credit_ledger
                    (tenant_id,source_bucket,entry_type,credits_delta,source_type,source_ref,description)
                    SELECT id,'topup_balance','grant',ai_quota_bonus,'legacy_bonus',CONCAT('tenant-',id),'Migrasi bonus AI lama'
                    FROM saas_tenants WHERE ai_quota_bonus>0"))throw new Exception('Bonus AI lama gagal dimigrasikan.');
            }
            if($this->master->table_exists('saas_tenants')&&$this->master->field_exists('ai_used_this_month','saas_tenants')
                &&$this->master->field_exists('ai_quota_reset_ym','saas_tenants')){
                $ym=date('Y-m');
                if(!$this->master->query("INSERT IGNORE INTO saas_ai_credit_ledger
                    (tenant_id,source_bucket,entry_type,credits_delta,period_ym,source_type,source_ref,description)
                    SELECT id,'package_quota','consumption',-ai_used_this_month,?,'legacy_usage',CONCAT('month-',?),'Migrasi pemakaian kuota bulanan lama'
                    FROM saas_tenants WHERE ai_quota_reset_ym=? AND ai_used_this_month>0",[$ym,$ym,$ym]))throw new Exception('Pemakaian paket AI lama gagal dimigrasikan.');
            }
            if(!$this->master->replace('saas_master_schema_versions',['component'=>'ai_credit','version'=>2,'applied_at'=>date('Y-m-d H:i:s')]))throw new Exception('Versi skema ledger kredit AI gagal dicatat.');
        }finally{$this->master->query('SELECT RELEASE_LOCK(?)',['nos_saas_ai_credit_schema']);}
    }

    protected function ensureMonthlyPackageGrant(object $tenant,string $ym): void
    {
        $grant=$this->master->query("SELECT id FROM saas_ai_credit_ledger
            WHERE tenant_id=? AND source_bucket='package_quota' AND entry_type='grant'
                AND source_type='package_grant' AND source_ref=? LIMIT 1 FOR UPDATE",
            [(int)$tenant->id,$ym])->row();
        if($grant)return;
        if(!$this->master->insert('saas_ai_credit_ledger',[
            'tenant_id'=>(int)$tenant->id,'source_bucket'=>'package_quota','entry_type'=>'grant',
            'credits_delta'=>max(0,(int)$tenant->ai_quota_monthly),'period_ym'=>$ym,
            'source_type'=>'package_grant','source_ref'=>$ym,
            'description'=>'Kuota paket AI bulanan',
        ]))throw new Exception('Grant kuota paket AI gagal dicatat pada ledger.');
    }

    protected function reserveLedgerCredits(string $kode,string $provider,string $model,int $credits,int $userId,int $dailyLimit): array
    {
        $this->ensureCreditTables();
        $credits=max(1,$credits);$ym=date('Y-m');$today=date('Y-m-d');
        $this->master->trans_begin();
        try{
            $tenant=$this->master->query('SELECT t.*,p.ai_quota_monthly FROM saas_tenants t LEFT JOIN saas_packages p ON p.id=t.package_id WHERE t.kode_tenant=? LIMIT 1 FOR UPDATE',[$kode])->row();
            if(!$tenant)throw new Exception('Tenant AI tidak ditemukan.',404);
            $this->ensureMonthlyPackageGrant($tenant,$ym);
            $package=$this->master->query("SELECT
                COALESCE(SUM(CASE WHEN entry_type='grant' THEN credits_delta ELSE 0 END),0) monthly_grant,
                COALESCE(SUM(credits_delta),0) remaining
                FROM saas_ai_credit_ledger WHERE tenant_id=? AND source_bucket='package_quota' AND period_ym=?",
                [(int)$tenant->id,$ym])->row();
            $topup=$this->master->query("SELECT COALESCE(SUM(credits_delta),0) balance FROM saas_ai_credit_ledger WHERE tenant_id=? AND source_bucket='topup_balance'",
                [(int)$tenant->id])->row();
            $packageGrant=max(0,(int)($package->monthly_grant??0));
            $packageRemaining=max(0,min($packageGrant,(int)($package->remaining??0)));
            $topupRemaining=max(0,(int)($topup->balance??0));
            $dailyRow=null;$dailyUsed=0;
            if($userId>0&&$dailyLimit>0){
                $dailyRow=$this->master->query('SELECT * FROM saas_ai_daily_usage WHERE tenant_id=? AND user_id=? AND usage_date=? LIMIT 1 FOR UPDATE',[(int)$tenant->id,$userId,$today])->row();
                $dailyUsed=$dailyRow?(int)$dailyRow->credits_used:0;
                if($dailyUsed+$credits>$dailyLimit)throw new Exception("Jatah harian kredit AI Anda sudah habis ({$dailyUsed}/{$dailyLimit} kredit). Silakan lanjutkan besok.",402);
            }
            $packageCharged=0;$topupCharged=0;
            if($tenant->ai_mode!=='byok'){
                if($packageRemaining+$topupRemaining<$credits)throw new Exception("Kuota paket dan saldo Top-Up AI tidak cukup. Tersedia: ".($packageRemaining+$topupRemaining).", dibutuhkan: {$credits}.",402);
                $packageCharged=min($credits,$packageRemaining);
                $topupCharged=$credits-$packageCharged;
            }
            $this->master->insert('saas_ai_usage_logs',[
                'tenant_id'=>(int)$tenant->id,'kode_tenant'=>$kode,'ym'=>$ym,
                'provider'=>substr($provider,0,40),'model'=>substr($model,0,120),
                'credits_used'=>$packageCharged+$topupCharged,
                'package_credits_used'=>$packageCharged,'topup_credits_used'=>$topupCharged,
            ]);
            $reservationId=(int)$this->master->insert_id();
            if($packageCharged>0&&!$this->master->insert('saas_ai_credit_ledger',[
                'tenant_id'=>(int)$tenant->id,'source_bucket'=>'package_quota','entry_type'=>'consumption',
                'credits_delta'=>-$packageCharged,'period_ym'=>$ym,'source_type'=>'ai_usage',
                'source_ref'=>(string)$reservationId,'description'=>'Pemakaian kredit AI paket',
            ]))throw new Exception('Pemakaian kuota paket AI gagal dicatat pada ledger.');
            if($topupCharged>0&&!$this->master->insert('saas_ai_credit_ledger',[
                'tenant_id'=>(int)$tenant->id,'source_bucket'=>'topup_balance','entry_type'=>'consumption',
                'credits_delta'=>-$topupCharged,'period_ym'=>null,'source_type'=>'ai_usage',
                'source_ref'=>(string)$reservationId,'description'=>'Pemakaian saldo Top-Up AI',
            ]))throw new Exception('Pemakaian saldo Top-Up AI gagal dicatat pada ledger.');
            $used=$packageGrant-$packageRemaining+$packageCharged;
            $this->master->where('id',(int)$tenant->id)->update('saas_tenants',['ai_used_this_month'=>$used,'ai_quota_reset_ym'=>$ym]);
            if($userId>0){
                if($dailyRow)$this->master->query('UPDATE saas_ai_daily_usage SET credits_used=credits_used+? WHERE id=?',[$credits,(int)$dailyRow->id]);
                else $this->master->insert('saas_ai_daily_usage',['tenant_id'=>(int)$tenant->id,'user_id'=>$userId,'usage_date'=>$today,'credits_used'=>$credits]);
            }
            if(!$this->master->trans_status()||!$this->master->trans_commit())throw new Exception('Transaksi reservasi kredit AI gagal.');
            return[
                'reservation_id'=>$reservationId,'deducted'=>$packageCharged+$topupCharged,
                'package_quota_charged'=>$packageCharged,'topup_charged'=>$topupCharged,
                'starter_charged'=>$packageCharged,'used'=>$used,'daily_used'=>$dailyUsed+$credits,
                'package_quota_remaining'=>max(0,$packageRemaining-$packageCharged),
                'topup_balance'=>max(0,$topupRemaining-$topupCharged),
                'tenant_id'=>(int)$tenant->id,
            ];
        }catch(Throwable$e){$this->master->trans_rollback();throw$e;}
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
        $credits = $credits > 0 ? $credits : $this->actionCredits($action);
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
        $dailyLimit = 0;
        if (isset($this->ci->db) && $this->ci->db->table_exists('ai_settings')) {
            $row = $this->ci->db->get_where('ai_settings',['tenant_code'=>$kode])->row();
            if ($row && $this->ci->db->field_exists('daily_limit_per_user','ai_settings')) {
                $dailyLimit = (int)$row->daily_limit_per_user;
            }
        }

        return$this->reserveLedgerCredits($kode,'nos_ai',substr($tier,0,120),$credits,$userId,$dailyLimit);
    }
}
