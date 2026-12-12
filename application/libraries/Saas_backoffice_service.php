<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Nos_intelligence_prompt_catalog.php';
require_once __DIR__ . '/Android_build_schema.php';

class Saas_backoffice_service
{
    private const CRM_LEAD_STATUSES = ['lead_baru', 'dihubungi', 'jadwal_demo', 'trial', 'menunggu_bos', 'closing', 'batal'];

    protected $ci;
    protected $master;

    public function __construct()
    {
        $this->ci =& get_instance();
        $host=defined('NOS_DB_HOST')?NOS_DB_HOST:'localhost';
        $user=defined('NOS_DB_USER')?NOS_DB_USER:'nos_app';
        $pass=defined('NOS_DB_PASS')?NOS_DB_PASS:'';
        $db=defined('NOS_MASTER_DB')?NOS_MASTER_DB:'nos_saas_master';
        $this->master=$this->ci->load->database(['dsn'=>'','hostname'=>$host,'username'=>$user,'password'=>$pass,'database'=>$db,'dbdriver'=>'mysqli','dbprefix'=>'','pconnect'=>false,'db_debug'=>false,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci'],true);
        $this->ensureMasterSchema();
    }

    protected function ensureMasterSchemaVersionTable(): void
    {
        if (!$this->master->table_exists('saas_master_schema_versions')) {
            if (!$this->master->query("CREATE TABLE IF NOT EXISTS saas_master_schema_versions (
                component VARCHAR(40) NOT NULL,
                version INT UNSIGNED NOT NULL,
                applied_at DATETIME NOT NULL,
                PRIMARY KEY(component)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
                throw new RuntimeException('Tabel versi skema SaaS master gagal dibuat.');
            }
        }
    }

    public function ensureMasterSchema(): void
    {
        $this->ensureMasterSchemaVersionTable();
        $version = $this->master->get_where('saas_master_schema_versions', ['component' => 'backoffice'])->row();
        if ($version && (int)$version->version >= 14) {
            // Also run incremental post-v14 schema upgrades (each is independently idempotent).
            $this->ensureYayasanGroupSchema();
            $this->ensureAndroidBuildSchema();
            return;
        }
        $lockName='nos_saas_backoffice_schema';
        $lock=$this->master->query('SELECT GET_LOCK(?, 30) acquired',[$lockName])->row();
        if(!$lock||(int)$lock->acquired!==1)throw new RuntimeException('Lock migrasi skema SaaS backoffice tidak tersedia.');
        try{
            $version = $this->master->get_where('saas_master_schema_versions', ['component' => 'backoffice'])->row();
            $currentVersion=(int)($version->version??0);
            if($currentVersion>=14)return;
            if($currentVersion<1)$this->migrateMasterSchema();
            $this->migratePackagesSchema();
            $this->ensureAuditAndAiCreditSchema();
            $this->ensureCompanyKnowledgeSchema();
            $this->ensurePhase1EbossSchema();
            $this->ensurePhase2EbossQuoteToCashSchema();
            $this->ensurePhase3HrPayslipSchema();
            $this->ensurePhase4FinanceRadarSchema();
            $this->ensureAccountProfileSchema();
            $this->ensureRbacPermissionsSchema();
            $this->ensurePartnerPortalSchema();
            $this->ensureTenantModuleFlagsSchema();
            if(!$this->master->replace('saas_master_schema_versions', [
                'component' => 'backoffice',
                'version' => 14,
                'applied_at' => date('Y-m-d H:i:s'),
            ]))throw new RuntimeException('Versi skema SaaS backoffice gagal dicatat.');
        }finally{
            $this->master->query('SELECT RELEASE_LOCK(?)',[$lockName]);
        }
    }

    protected function ensureAuditAndAiCreditSchema(): void
    {
        foreach ([
            'summary' => 'TEXT NULL AFTER reason',
            'metadata_json' => 'LONGTEXT NULL AFTER details_json',
        ] as $field => $definition) {
            if (!$this->master->field_exists($field, 'saas_owner_audit_logs')
                && !$this->master->query("ALTER TABLE saas_owner_audit_logs ADD COLUMN {$field} {$definition}")) {
                throw new RuntimeException('Kolom audit log '.$field.' gagal ditambahkan.');
            }
        }
        if (!$this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_credit_ledger (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new RuntimeException('Ledger kredit AI gagal dibuat.');
        }
        if (!$this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_topups (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NOT NULL,
            credits INT UNSIGNED NOT NULL,
            expires_at DATETIME NULL,
            consumed INT UNSIGNED NOT NULL DEFAULT 0,
            status ENUM('active','expired','depleted') NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            KEY idx_tenant_expiry (tenant_id,expires_at,status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new RuntimeException('Tabel Top-Up AI gagal dibuat.');
        }
        $expiry = $this->master->query("SHOW COLUMNS FROM saas_ai_topups LIKE 'expires_at'")->row();
        if ($expiry && stripos((string)$expiry->Null, 'YES') === false
            && !$this->master->query('ALTER TABLE saas_ai_topups MODIFY expires_at DATETIME NULL DEFAULT NULL')) {
            throw new RuntimeException('Masa berlaku Top-Up AI gagal dijadikan non-ekspirasi.');
        }
        if (!$this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_usage_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NOT NULL,
            kode_tenant VARCHAR(80) NOT NULL,
            ym CHAR(7) NOT NULL,
            provider VARCHAR(40) NOT NULL,
            model VARCHAR(120) NOT NULL,
            credits_used INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            KEY idx_tenant_ym(tenant_id,ym),
            KEY idx_kode_tenant(kode_tenant)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new RuntimeException('Tabel penggunaan AI gagal dibuat.');
        }
        foreach ([
            'package_credits_used' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER credits_used',
            'topup_credits_used' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER package_credits_used',
            'prompt_tokens' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER topup_credits_used',
            'completion_tokens' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER prompt_tokens',
            'total_tokens' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER completion_tokens',
            'estimated_cost_idr' => 'DECIMAL(12,4) NOT NULL DEFAULT 0 AFTER total_tokens',
        ] as $field => $definition) {
            if (!$this->master->field_exists($field, 'saas_ai_usage_logs')
                && !$this->master->query("ALTER TABLE saas_ai_usage_logs ADD COLUMN {$field} {$definition}")) {
                throw new RuntimeException('Kolom penggunaan AI '.$field.' gagal ditambahkan.');
            }
        }
        if (!$this->master->query("CREATE TABLE IF NOT EXISTS saas_ai_daily_usage (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            usage_date DATE NOT NULL,
            credits_used INT UNSIGNED NOT NULL DEFAULT 0,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_tenant_user_day (tenant_id,user_id,usage_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")) {
            throw new RuntimeException('Tabel kuota harian AI gagal dibuat.');
        }

        if ($this->master->table_exists('saas_ai_topups')) {
            if (!$this->master->query("INSERT IGNORE INTO saas_ai_credit_ledger
                (tenant_id,source_bucket,entry_type,credits_delta,source_type,source_ref,description,created_at)
                SELECT tenant_id,'topup_balance','grant',credits,'legacy_topup',CONCAT('grant-',id),'Migrasi saldo pulsa AI lama',created_at
                FROM saas_ai_topups WHERE credits>0")) {
                throw new RuntimeException('Saldo Top-Up AI lama gagal dimigrasikan ke ledger.');
            }
            if (!$this->master->query("INSERT IGNORE INTO saas_ai_credit_ledger
                (tenant_id,source_bucket,entry_type,credits_delta,source_type,source_ref,description,created_at)
                SELECT tenant_id,'topup_balance','consumption',-consumed,'legacy_topup',CONCAT('used-',id),'Pemakaian Top-Up AI sebelum ledger',created_at
                FROM saas_ai_topups WHERE consumed>0")) {
                throw new RuntimeException('Pemakaian Top-Up AI lama gagal dimigrasikan ke ledger.');
            }
            if (!$this->master->query("UPDATE saas_ai_topups SET expires_at=NULL,status=IF(credits>consumed,'active','depleted')")) {
                throw new RuntimeException('Saldo Top-Up AI lama gagal dipertahankan.');
            }
        }
        if ($this->master->table_exists('saas_tenants') && $this->master->field_exists('ai_quota_bonus', 'saas_tenants')) {
            if (!$this->master->query("INSERT IGNORE INTO saas_ai_credit_ledger
                (tenant_id,source_bucket,entry_type,credits_delta,source_type,source_ref,description)
                SELECT id,'topup_balance','grant',ai_quota_bonus,'legacy_bonus',CONCAT('tenant-',id),'Migrasi bonus AI lama'
                FROM saas_tenants WHERE ai_quota_bonus>0")) {
                throw new RuntimeException('Bonus kredit AI lama gagal dimigrasikan ke ledger.');
            }
        }
        if ($this->master->table_exists('saas_tenants')
            && $this->master->field_exists('ai_used_this_month', 'saas_tenants')
            && $this->master->field_exists('ai_quota_reset_ym', 'saas_tenants')) {
            $ym = date('Y-m');
            if (!$this->master->query("INSERT IGNORE INTO saas_ai_credit_ledger
                (tenant_id,source_bucket,entry_type,credits_delta,period_ym,source_type,source_ref,description)
                SELECT id,'package_quota','consumption',-ai_used_this_month,?,'legacy_usage',CONCAT('month-',?),'Pemakaian paket AI sebelum ledger'
                FROM saas_tenants WHERE ai_quota_reset_ym=? AND ai_used_this_month>0", [$ym, $ym, $ym])) {
                throw new RuntimeException('Pemakaian paket AI lama gagal dimigrasikan ke ledger.');
            }
        }
    }

    protected function migratePackagesSchema(): void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_packages (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            package_code VARCHAR(80) NULL,
            package_name VARCHAR(160) NULL,
            tagline VARCHAR(190) NULL,
            description TEXT NULL,
            target_segment VARCHAR(190) NULL,
            price_monthly DECIMAL(14,2) NOT NULL DEFAULT 0,
            price_annual DECIMAL(14,2) NOT NULL DEFAULT 0,
            setup_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
            max_siswa INT UNSIGNED NOT NULL DEFAULT 0,
            min_siswa INT UNSIGNED NOT NULL DEFAULT 0,
            ai_quota_monthly INT UNSIGNED NOT NULL DEFAULT 0,
            include_custom_domain TINYINT(1) NOT NULL DEFAULT 0,
            include_exambrowser TINYINT(1) NOT NULL DEFAULT 0,
            features_json TEXT NULL,
            badge_text VARCHAR(80) NULL,
            is_highlighted TINYINT(1) NOT NULL DEFAULT 0,
            is_public TINYINT(1) NOT NULL DEFAULT 1,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            promo_active TINYINT(1) NOT NULL DEFAULT 0,
            promo_label VARCHAR(120) NULL DEFAULT NULL,
            promo_code VARCHAR(60) NULL DEFAULT NULL,
            promo_price_monthly DECIMAL(14,2) NULL DEFAULT NULL,
            promo_price_annual DECIMAL(14,2) NULL DEFAULT NULL,
            promo_setup_fee DECIMAL(14,2) NULL DEFAULT NULL,
            promo_start_at DATETIME NULL DEFAULT NULL,
            promo_end_at DATETIME NULL DEFAULT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            kode VARCHAR(80) NULL,
            nama VARCHAR(160) NULL,
            harga_bulanan DECIMAL(14,2) NOT NULL DEFAULT 0,
            harga_tahunan DECIMAL(14,2) NOT NULL DEFAULT 0,
            setup_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            exam_browser TINYINT(1) NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_saas_packages_package_code(package_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if(!$this->master->field_exists('id','saas_packages'))throw new RuntimeException('Tabel saas_packages tidak memiliki kolom id.');

        $columns=[
            'package_code'=>'VARCHAR(80) NULL',
            'package_name'=>'VARCHAR(160) NULL',
            'tagline'=>'VARCHAR(190) NULL',
            'description'=>'TEXT NULL',
            'target_segment'=>'VARCHAR(190) NULL',
            'price_monthly'=>'DECIMAL(14,2) NOT NULL DEFAULT 0',
            'price_annual'=>'DECIMAL(14,2) NOT NULL DEFAULT 0',
            'setup_fee'=>'DECIMAL(14,2) NOT NULL DEFAULT 0',
            'max_siswa'=>'INT UNSIGNED NOT NULL DEFAULT 0',
            'min_siswa'=>'INT UNSIGNED NOT NULL DEFAULT 0',
            'ai_quota_monthly'=>'INT UNSIGNED NOT NULL DEFAULT 0',
            'include_custom_domain'=>'TINYINT(1) NOT NULL DEFAULT 0',
            'include_exambrowser'=>'TINYINT(1) NOT NULL DEFAULT 0',
            'features_json'=>'TEXT NULL',
            'badge_text'=>'VARCHAR(80) NULL',
            'is_highlighted'=>'TINYINT(1) NOT NULL DEFAULT 0',
            'is_public'=>'TINYINT(1) NOT NULL DEFAULT 1',
            'is_active'=>'TINYINT(1) NOT NULL DEFAULT 1',
            'promo_active'=>'TINYINT(1) NOT NULL DEFAULT 0',
            'promo_label'=>'VARCHAR(120) NULL DEFAULT NULL',
            'promo_code'=>'VARCHAR(60) NULL DEFAULT NULL',
            'promo_price_monthly'=>'DECIMAL(14,2) NULL DEFAULT NULL',
            'promo_price_annual'=>'DECIMAL(14,2) NULL DEFAULT NULL',
            'promo_setup_fee'=>'DECIMAL(14,2) NULL DEFAULT NULL',
            'promo_start_at'=>'DATETIME NULL DEFAULT NULL',
            'promo_end_at'=>'DATETIME NULL DEFAULT NULL',
            'sort_order'=>'INT NOT NULL DEFAULT 0',
            'kode'=>'VARCHAR(80) NULL',
            'nama'=>'VARCHAR(160) NULL',
            'harga_bulanan'=>'DECIMAL(14,2) NOT NULL DEFAULT 0',
            'harga_tahunan'=>'DECIMAL(14,2) NOT NULL DEFAULT 0',
            'setup_amount'=>'DECIMAL(14,2) NOT NULL DEFAULT 0',
            'exam_browser'=>'TINYINT(1) NOT NULL DEFAULT 0',
            'active'=>'TINYINT(1) NOT NULL DEFAULT 1',
            'created_at'=>'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP',
            'updated_at'=>'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ];
        foreach($columns as$field=>$definition){
            if(!$this->master->field_exists($field,'saas_packages')&&!$this->master->query("ALTER TABLE saas_packages ADD COLUMN {$field} {$definition}")){
                throw new RuntimeException('Kolom saas_packages.'.$field.' gagal ditambahkan.');
            }
        }

        $legacyMap=[
            'package_code'=>['kode','code','slug'],
            'package_name'=>['nama','name'],
            'price_monthly'=>['harga_bulanan','monthly_price'],
            'price_annual'=>['harga_tahunan','annual_price'],
            'setup_fee'=>['setup_amount'],
            'ai_quota_monthly'=>['ai_quota'],
            'include_exambrowser'=>['exam_browser'],
            'include_custom_domain'=>['custom_domain'],
            'is_active'=>['active'],
            'features_json'=>['features'],
        ];
        foreach($legacyMap as$target=>$sources){
            foreach($sources as$source){
                if(!$this->master->field_exists($source,'saas_packages'))continue;
                $zeroValues=in_array($target,['price_monthly','price_annual','setup_fee','ai_quota_monthly','include_exambrowser','include_custom_domain','is_active'],true);
                $emptyCondition=$zeroValues?"`{$target}` = 0":"(`{$target}` IS NULL OR `{$target}` = '')";
                if(!$this->master->query("UPDATE saas_packages SET `{$target}` = `{$source}` WHERE {$emptyCondition}")){
                    throw new RuntimeException('Data lama saas_packages gagal dipetakan ke '.$target.'.');
                }
                break;
            }
        }
        if(!$this->master->query("UPDATE saas_packages SET package_code = CONCAT('package-', id) WHERE package_code IS NULL OR TRIM(package_code) = ''")){
            throw new RuntimeException('Kode paket lama gagal dinormalisasi.');
        }
        if(!$this->master->query("UPDATE saas_packages SET package_name = CONCAT('Paket ', package_code) WHERE package_name IS NULL OR TRIM(package_name) = ''")){
            throw new RuntimeException('Nama paket lama gagal dinormalisasi.');
        }
        $duplicate=$this->master->query('SELECT package_code FROM saas_packages GROUP BY package_code HAVING COUNT(*) > 1 LIMIT 1')->row();
        if($duplicate)throw new RuntimeException('Kode paket duplikat harus dibereskan sebelum migrasi: '.(string)$duplicate->package_code);
        if(!$this->master->query('ALTER TABLE saas_packages MODIFY package_code VARCHAR(80) NOT NULL, MODIFY package_name VARCHAR(160) NOT NULL')){
            throw new RuntimeException('Kolom kode/nama paket gagal difinalisasi.');
        }
        if($this->master->table_exists('saas_leads')&&$this->master->field_exists('paket_minat','saas_leads')){
            if(!$this->master->query('ALTER TABLE saas_leads MODIFY paket_minat VARCHAR(80) NULL')){
                throw new RuntimeException('Kolom kode paket pada CRM gagal diperluas.');
            }
        }
        $index=$this->master->query("SHOW INDEX FROM saas_packages WHERE Key_name = 'uq_saas_packages_package_code'")->row();
        if(!$index&&!$this->master->query('ALTER TABLE saas_packages ADD UNIQUE KEY uq_saas_packages_package_code(package_code)')){
            throw new RuntimeException('Indeks unik kode paket gagal dibuat.');
        }
        $this->master->query("UPDATE saas_packages SET kode=package_code,nama=package_name,harga_bulanan=price_monthly,harga_tahunan=price_annual,setup_amount=setup_fee,exam_browser=include_exambrowser,active=is_active");
        if((int)$this->master->count_all('saas_packages')===0)$this->seedDefaultPackages();
    }

    protected function seedDefaultPackages(): void
    {
        $defaults=[
            ['rintisan','Paket Rintisan','Untuk sekolah kecil',250000,2500000,0,100,30,0,0,0,['Akademik dan operasional sekolah','Subdomain platform']],
            ['tumbuh','Paket Tumbuh','Untuk sekolah berkembang',450000,4500000,0,300,60,0,0,0,['Akademik dan operasional sekolah','Subdomain platform']],
            ['maju','Paket Maju','Untuk sekolah menengah',750000,7500000,0,600,150,1,1,1,['Akademik dan operasional sekolah','Custom Domain','ExamBrowser']],
            ['unggulan','Paket Unggulan','Untuk sekolah besar',1200000,12000000,0,1200,300,1,1,0,['Akademik dan operasional sekolah','Custom Domain','ExamBrowser']],
        ];
        foreach($defaults as$order=>$item){
            $row=[
                'package_code'=>$item[0],'package_name'=>$item[1],'tagline'=>$item[2],
                'price_monthly'=>$item[3],'price_annual'=>$item[4],'setup_fee'=>$item[5],
                'max_siswa'=>$item[6],'ai_quota_monthly'=>$item[7],
                'include_custom_domain'=>$item[8],'include_exambrowser'=>$item[9],
                'is_highlighted'=>$item[10],
                'features_json'=>json_encode($item[11],JSON_UNESCAPED_UNICODE),
                'is_active'=>1,'sort_order'=>$order+1,
                'kode'=>$item[0],'nama'=>$item[1],'harga_bulanan'=>$item[3],
                'harga_tahunan'=>$item[4],'setup_amount'=>$item[5],
                'exam_browser'=>$item[9],'active'=>1,
            ];
            if(!$this->master->insert('saas_packages',$row))throw new RuntimeException('Paket awal gagal dibuat.');
        }
    }

    protected function migrateMasterSchema(): void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_owner_users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            username VARCHAR(60) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            nama VARCHAR(120) NOT NULL,
            role ENUM('owner','accounting','staff_ops') NOT NULL DEFAULT 'staff_ops',
            whatsapp VARCHAR(32) NULL,
            otp_secret VARCHAR(64) NULL,
            otp_enabled TINYINT(1) NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_owner_username(username)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!$this->master->field_exists('whatsapp', 'saas_owner_users')) {
            $this->master->query('ALTER TABLE saas_owner_users ADD COLUMN whatsapp VARCHAR(32) NULL AFTER role');
        }
        $this->master->query("INSERT IGNORE INTO saas_owner_users(id,username,password_hash,nama,role,active)
            SELECT id,username,password_hash,nama,'owner',1 FROM saas_superadmins");

        $this->master->query("CREATE TABLE IF NOT EXISTS saas_owner_password_resets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            owner_user_id INT UNSIGNED NOT NULL,
            otp_hash VARCHAR(255) NOT NULL,
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_owner_reset(owner_user_id,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->master->query("CREATE TABLE IF NOT EXISTS saas_owner_audit_logs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            actor_id INT UNSIGNED NULL,
            actor_role VARCHAR(30) NULL,
            action VARCHAR(80) NOT NULL,
            target_type VARCHAR(60) NULL,
            target_id VARCHAR(80) NULL,
            reason TEXT NULL,
            ip_address VARCHAR(45) NULL,
            details_json TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_action_created(action,created_at), KEY idx_actor(actor_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_impersonation_handoffs (
            token_hash CHAR(64) NOT NULL,
            tenant_id INT UNSIGNED NOT NULL,
            db_name VARCHAR(128) NOT NULL,
            owner_id INT UNSIGNED NOT NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(token_hash), KEY idx_handoff_expiry(expires_at), KEY idx_handoff_tenant(tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->master->query("CREATE TABLE IF NOT EXISTS saas_crm_contacts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            lead_id INT UNSIGNED NULL,
            tenant_id INT UNSIGNED NULL,
            role_contact ENUM('kepala_sekolah','bendahara','operator','lainnya') NOT NULL,
            nama VARCHAR(120) NOT NULL,
            no_wa VARCHAR(30) NULL,
            email VARCHAR(160) NULL,
            is_primary TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_lead(lead_id), KEY idx_tenant(tenant_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_crm_timeline (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            lead_id INT UNSIGNED NOT NULL,
            actor_id INT UNSIGNED NULL,
            event VARCHAR(80) NOT NULL,
            note TEXT NULL,
            next_followup DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_lead_created(lead_id,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_crm_documents (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            lead_id INT UNSIGNED NOT NULL,
            ktp_kepsek TINYINT(1) NOT NULL DEFAULT 0,
            surat_permohonan TINYINT(1) NOT NULL DEFAULT 0,
            sk_sekolah TINYINT(1) NOT NULL DEFAULT 0,
            custom_domain VARCHAR(190) NULL,
            cloudflare_saas_ready TINYINT(1) NOT NULL DEFAULT 0,
            mapping_status ENUM('belum','pending','active','error') NOT NULL DEFAULT 'belum',
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_lead_documents(lead_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->master->query("CREATE TABLE IF NOT EXISTS saas_partners (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            code VARCHAR(40) NOT NULL,
            nama VARCHAR(160) NOT NULL,
            partner_type ENUM('referral','implementator','association') NOT NULL,
            contact_name VARCHAR(120) NULL,
            no_wa VARCHAR(30) NULL,
            setup_split_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
            recurring_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
            setup_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
            recurring_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
            tier_rates_json TEXT NULL,
            payout_delay_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
            payout_mode ENUM('direct','saved') NOT NULL DEFAULT 'direct',
            saving_goal_label VARCHAR(120) NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_partner_code(code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_partner_commissions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            partner_id BIGINT UNSIGNED NOT NULL,
            tenant_id INT UNSIGNED NULL,
            invoice_id INT UNSIGNED NULL,
            commission_type ENUM('setup','recurring','association') NOT NULL,
            base_amount DECIMAL(14,2) NOT NULL,
            percent DECIMAL(5,2) NOT NULL,
            commission_amount DECIMAL(14,2) NOT NULL,
            status ENUM('held','waiting_clearance','saved_balance','ready_to_payout','paid','cancelled') NOT NULL DEFAULT 'held',
            payout_reference VARCHAR(80) NULL,
            paid_at DATETIME NULL,
            invoice_paid_at DATETIME NULL,
            eligible_payout_at DATETIME NULL,
            school_tier VARCHAR(24) NOT NULL DEFAULT 'default',
            package_name VARCHAR(120) NULL,
            paid_out_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_partner_status(partner_id,status), KEY idx_invoice(invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!$this->master->field_exists('setup_rate', 'saas_partners')) {
            $this->master->query('ALTER TABLE saas_partners ADD COLUMN setup_rate DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER recurring_percent');
            $this->master->query('UPDATE saas_partners SET setup_rate = setup_split_percent');
        }
        if (!$this->master->field_exists('recurring_rate', 'saas_partners')) {
            $this->master->query('ALTER TABLE saas_partners ADD COLUMN recurring_rate DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER setup_rate');
            $this->master->query('UPDATE saas_partners SET recurring_rate = recurring_percent');
        }
        if (!$this->master->field_exists('tier_rates_json', 'saas_partners')) {
            $this->master->query('ALTER TABLE saas_partners ADD COLUMN tier_rates_json TEXT NULL AFTER recurring_rate');
        }
        if (!$this->master->field_exists('payout_delay_days', 'saas_partners')) {
            $this->master->query('ALTER TABLE saas_partners ADD COLUMN payout_delay_days SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER tier_rates_json');
        }
        if (!$this->master->field_exists('payout_mode', 'saas_partners')) {
            $this->master->query("ALTER TABLE saas_partners ADD COLUMN payout_mode ENUM('direct','saved') NOT NULL DEFAULT 'direct' AFTER payout_delay_days");
        }
        if (!$this->master->field_exists('saving_goal_label', 'saas_partners')) {
            $this->master->query('ALTER TABLE saas_partners ADD COLUMN saving_goal_label VARCHAR(120) NULL AFTER payout_mode');
        }
        foreach ([
            'invoice_paid_at' => 'DATETIME NULL AFTER paid_at',
            'eligible_payout_at' => 'DATETIME NULL AFTER invoice_paid_at',
            'school_tier' => "VARCHAR(24) NOT NULL DEFAULT 'default' AFTER eligible_payout_at",
            'package_name' => 'VARCHAR(120) NULL AFTER school_tier',
            'paid_out_amount' => 'DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER package_name',
        ] as $field => $definition) {
            if (!$this->master->field_exists($field, 'saas_partner_commissions')) {
                $this->master->query("ALTER TABLE saas_partner_commissions ADD COLUMN {$field} {$definition}");
            }
        }
        $commissionStatus = $this->master->query("SHOW COLUMNS FROM saas_partner_commissions LIKE 'status'")->row();
        if ($commissionStatus && (strpos((string)$commissionStatus->Type, "'waiting_clearance'") === false || strpos((string)$commissionStatus->Type, "'saved_balance'") === false)) {
            $this->master->query("ALTER TABLE saas_partner_commissions MODIFY status ENUM('held','waiting_clearance','saved_balance','ready_to_payout','paid','cancelled') NOT NULL DEFAULT 'held'");
        }
        $this->master->query("UPDATE saas_partner_commissions SET paid_out_amount = commission_amount WHERE status = 'paid' AND paid_out_amount = 0");

        $this->master->query("CREATE TABLE IF NOT EXISTS saas_helpdesk_tickets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NULL,
            nama_sekolah VARCHAR(160) NULL,
            jenjang VARCHAR(40) NULL,
            requester_name VARCHAR(120) NULL,
            subject VARCHAR(255) NOT NULL,
            description TEXT NULL,
            level TINYINT(1) NOT NULL,
            sla_minutes INT UNSIGNED NOT NULL,
            priority ENUM('low','normal','high','critical') NOT NULL DEFAULT 'normal',
            status ENUM('open','triage','assigned','in_progress','resolved','closed') NOT NULL DEFAULT 'open',
            assignee_id INT UNSIGNED NULL,
            resolved_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_tenant_status(tenant_id,status), KEY idx_level_status(level,status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if (!$this->master->field_exists('nama_sekolah', 'saas_helpdesk_tickets')) {
            $this->master->query('ALTER TABLE saas_helpdesk_tickets ADD COLUMN nama_sekolah VARCHAR(160) NULL AFTER tenant_id');
        }
        if (!$this->master->field_exists('jenjang', 'saas_helpdesk_tickets')) {
            $this->master->query('ALTER TABLE saas_helpdesk_tickets ADD COLUMN jenjang VARCHAR(40) NULL AFTER nama_sekolah');
        }
        $statusColumn = $this->master->query("SHOW COLUMNS FROM saas_helpdesk_tickets LIKE 'status'")->row();
        if ($statusColumn && strpos((string)$statusColumn->Type, "'in_progress'") === false) {
            $this->master->query("ALTER TABLE saas_helpdesk_tickets MODIFY status ENUM('open','triage','assigned','in_progress','resolved','closed') NOT NULL DEFAULT 'open'");
        }
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_helpdesk_messages (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            ticket_id BIGINT UNSIGNED NOT NULL,
            sender_type ENUM('school','support') NOT NULL,
            sender_name VARCHAR(120) NOT NULL,
            message TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_ticket_created(ticket_id,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_sop_checklists (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            sop_code VARCHAR(30) NOT NULL,
            title VARCHAR(160) NOT NULL,
            checklist_json TEXT NOT NULL,
            active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_sop_code(sop_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->ensureTenantLifecycleStatusSchema();
        $this->ensureLeadStatusSchema();
        $this->seedSop();
    }

    protected function ensureTenantLifecycleStatusSchema(): void
    {
        if (!$this->master->table_exists('saas_tenants')) {
            return;
        }

        $column = $this->master->query("SHOW COLUMNS FROM saas_tenants LIKE 'status'")->row();
        if (!$column) {
            throw new RuntimeException('Kolom status pada saas_tenants tidak ditemukan.');
        }

        $type = strtolower((string)$column->Type);
        if (strpos($type, 'enum(') !== 0) {
            return;
        }

        $currentValues = str_getcsv(substr((string)$column->Type, 5, -1), ',', "'");
        $requiredValues = ['trial', 'active', 'grace_warning', 'grace_period', 'soft_readonly', 'suspended', 'expired'];
        $values = array_values(array_unique(array_merge($currentValues, $requiredValues)));
        foreach ($values as $value) {
            if (!preg_match('/^[a-z0-9_-]+$/', (string)$value)) {
                throw new RuntimeException('Migrasi status tenant dihentikan karena nilai enum tidak valid.');
            }
        }
        if (!array_diff($requiredValues, $currentValues)) {
            return;
        }

        $enumValues = implode(',', array_map(function ($value) {
            return $this->master->escape($value);
        }, $values));
        $nullability = strtoupper((string)$column->Null) === 'YES' ? 'NULL' : 'NOT NULL';
        $default = $column->Default === null
            ? (strtoupper((string)$column->Null) === 'YES' ? ' DEFAULT NULL' : '')
            : ' DEFAULT ' . $this->master->escape((string)$column->Default);
        if (!$this->master->query("ALTER TABLE saas_tenants MODIFY status ENUM({$enumValues}) {$nullability}{$default}")) {
            $error = $this->master->error();
            throw new RuntimeException('Migrasi enum status tenant gagal: ' . (string)($error['message'] ?? 'database error'));
        }
    }

    protected function ensureLeadStatusSchema(): void
    {
        if (!$this->master->table_exists('saas_leads')) {
            return;
        }

        $column = $this->master->query("SHOW COLUMNS FROM saas_leads LIKE 'status'")->row();
        if (!$column) {
            throw new RuntimeException('Kolom status pada saas_leads tidak ditemukan.');
        }

        $legacyStatuses = [
            'baru' => 'lead_baru',
            'demo' => 'jadwal_demo',
            'closed_won' => 'closing',
            'closed_lost' => 'batal',
        ];
        $existingStatuses = $this->master->query('SELECT DISTINCT status FROM saas_leads')->result();
        foreach ($existingStatuses as $row) {
            $status = (string)$row->status;
            if (!in_array($status, self::CRM_LEAD_STATUSES, true) && !isset($legacyStatuses[$status])) {
                throw new RuntimeException('Migrasi status CRM dihentikan karena ada status lead yang tidak dikenali: ' . $status);
            }
        }

        $enumDefinition = "enum('" . implode("','", self::CRM_LEAD_STATUSES) . "')";
        if (strtolower((string)$column->Type) === $enumDefinition) {
            return;
        }

        if (!$this->master->query("ALTER TABLE saas_leads MODIFY status VARCHAR(32) NOT NULL DEFAULT 'lead_baru'")) {
            $error = $this->master->error();
            throw new RuntimeException('Migrasi kolom status CRM gagal: ' . (string)($error['message'] ?? 'database error'));
        }
        foreach ($legacyStatuses as $oldStatus => $newStatus) {
            if (in_array($oldStatus, array_map(static function ($row) { return (string)$row->status; }, $existingStatuses), true)) {
                if (!$this->master->where('status', $oldStatus)->update('saas_leads', ['status' => $newStatus])) {
                    $error = $this->master->error();
                    throw new RuntimeException('Pemetaan status CRM gagal: ' . (string)($error['message'] ?? 'database error'));
                }
            }
        }

        $enumValues = "'" . implode("','", self::CRM_LEAD_STATUSES) . "'";
        if (!$this->master->query("ALTER TABLE saas_leads MODIFY status ENUM({$enumValues}) NOT NULL DEFAULT 'lead_baru'")) {
            $error = $this->master->error();
            throw new RuntimeException('Finalisasi enum status CRM gagal: ' . (string)($error['message'] ?? 'database error'));
        }
    }

    protected function seedSop(): void
    {
        $sops=[
            ['SOP-SALES-15','SOP Sales 15 Menit','["Kualifikasi kebutuhan","Tunjukkan modul inti","Jadwalkan demo","Catat follow-up","Minta keputusan/BOs"]'],
            ['SOP-ONBOARD-H2','SOP Onboarding H-2 Import & Pelatihan 3 Hari','["Cek backup","Uji Dapodik/EMIS","Kelas & akun guru","Pelatihan hari 1-3","Serah terima BAST"]'],
            ['SOP-HELPDESK','SOP Helpdesk SLA','["Triase 3 level","Prioritas server/CBT","Penyelesaian pertama","Escalation owner","Closure + konfirmasi"]'],
            ['SOP-KASBON-H2','SOP Keuangan/Kasbon H+2','["Pengajuan alasan","Approval owner/accounting","Pencairan","LPJ & struk","Settlement/refund/reimburse"]'],
            ['SOP-SECURITY','SOP Keamanan & Larangan Update Jam Sekolah','["Jadwalkan luar jam CBT","Backup sebelum perubahan","Schema dry-run","Rollback siap","Audit log"]'],
        ];
        foreach($sops as$r){
            $exists=$this->master->get_where('saas_sop_checklists',['sop_code'=>$r[0]])->row();
            if(!$exists)$this->master->insert('saas_sop_checklists',['sop_code'=>$r[0],'title'=>$r[1],'checklist_json'=>$r[2]]);
        }
    }

    public function authenticate(string $username,string $password): ?object
    {
        $user=$this->master->get_where('saas_owner_users',['username'=>trim($username),'active'=>1])->row();
        if(!$user||!password_verify($password,(string)$user->password_hash))return null;
        return $user;
    }

    protected function normalizeWhatsapp(string $number): ?string
    {
        $number=preg_replace('/[\s().-]+/u','',trim($number));
        if($number===null||$number==='')return null;
        if(strpos($number,'+')===0)$number=substr($number,1);
        if(strpos($number,'00')===0)$number=substr($number,2);
        if(strpos($number,'0')===0)$number='62'.substr($number,1);
        elseif(strpos($number,'8')===0)$number='62'.$number;
        return preg_match('/^628[0-9]{7,12}$/',$number)?$number:null;
    }

    protected function recordOwnerPasswordResetRate(string $scope,string $username,string $ip,int $limit): void
    {
        $this->ci->load->library('Public_security',null,'saas_owner_reset_security');
        $this->ci->saas_owner_reset_security->ensureRateTable($this->master,'saas_public_rate_limit');
        $cutoff=date('Y-m-d H:i:s',time()-900);
        $keys=[
            hash('sha256','saas_owner_password_reset_'.$scope.'_ip|'.$ip),
            hash('sha256','saas_owner_password_reset_'.$scope.'_user|'.strtolower(trim($username))),
        ];
        foreach($keys as$key){
            $attempts=(int)$this->master->where('rate_key',$key)->where('created_at >=',$cutoff)->count_all_results('saas_public_rate_limit');
            if($attempts >= $limit)throw new Public_exception('Terlalu banyak percobaan reset password. Coba kembali dalam 15 menit.',429,'RATE_LIMITED');
        }
        foreach($keys as$key){
            if(!$this->master->insert('saas_public_rate_limit',['rate_key'=>$key,'scope'=>'saas_owner_password_reset_'.$scope])){
                throw new RuntimeException('Percobaan reset password gagal dicatat.');
            }
        }
    }

    protected function findActiveOwnerByWhatsapp(string $username,string $whatsapp): ?object
    {
        $user=$this->master->get_where('saas_owner_users',['username'=>trim($username),'active'=>1])->row();
        if(!$user)throw new RuntimeException('Akun aktif tidak ditemukan.');
        $registered=$this->normalizeWhatsapp((string)($user->whatsapp??''));
        if($registered===null)throw new RuntimeException('Nomor WhatsApp belum terdaftar pada akun ini.');
        if($registered!==$whatsapp)throw new RuntimeException('Nomor WhatsApp tidak cocok dengan nomor yang terdaftar.');
        return$user;
    }

    protected function ownerRecoveryBridge(): WhatsappGateway
    {
        require_once __DIR__ . '/WhatsappGateway.php';
        return new WhatsappGateway();
    }

    protected function issueOwnerPasswordResetOtp(object $user,string $whatsapp,WhatsappGateway $bridge): void
    {
        $otp=(string)random_int(100000,999999);
        $this->master->trans_begin();
        try{
            if(!$this->master->where('owner_user_id',(int)$user->id)->where('used_at IS NULL',null,false)->update('saas_owner_password_resets',['used_at'=>date('Y-m-d H:i:s')]))throw new RuntimeException('Kode reset lama gagal dinonaktifkan.');
            if(!$this->master->insert('saas_owner_password_resets',[
                'owner_user_id'=>(int)$user->id,
                'otp_hash'=>password_hash($otp,PASSWORD_DEFAULT),
                'attempts'=>0,
                'expires_at'=>date('Y-m-d H:i:s',time()+600),
            ]))throw new RuntimeException('Kode reset gagal disiapkan.');
            $resetId=(int)$this->master->insert_id();
            if($resetId<1||$this->master->trans_status()===false)throw new RuntimeException('Kode reset gagal disimpan.');
            if(!$this->master->trans_commit())throw new RuntimeException('Kode reset gagal disimpan.');
        }catch(Throwable$e){
            $this->master->trans_rollback();
            throw$e;
        }

        try{
            $bridge->sendOwnerRecoveryOtp(
                $whatsapp,
                'Kode reset password SaaS Cockpit Anda: '.$otp.'. Berlaku 10 menit. Jangan bagikan kode ini kepada siapa pun.'
            );
        }catch(RuntimeException$e){
            if(!$this->master->where('id',$resetId)->update('saas_owner_password_resets',['used_at'=>date('Y-m-d H:i:s')])){
                throw new RuntimeException('Pengiriman OTP gagal dan kode gagal dinonaktifkan.');
            }
            $this->audit(null,'owner_password_reset_otp_delivery_failed','saas_owner_user',(string)$user->id,'',['role'=>(string)$user->role]);
            log_message('error','SaaS owner recovery OTP delivery failed: '.$e->getMessage());
            throw new Public_exception('Kode OTP belum terkirim. Periksa koneksi WhatsApp khusus NOS lalu coba kembali.',503,'OWNER_RECOVERY_SEND_FAILED');
        }
        $this->audit(null,'owner_password_reset_otp_sent','saas_owner_user',(string)$user->id,'',['role'=>(string)$user->role]);
    }

    public function requestOwnerPasswordReset(string $username,string $whatsapp,string $ip): array
    {
        $username=trim($username);
        $this->recordOwnerPasswordResetRate('request',$username,$ip,3);
        if($username===''||strlen($username)>60)throw new RuntimeException('Username wajib diisi dengan benar.');
        $normalized=$this->normalizeWhatsapp($whatsapp);
        if($normalized===null)throw new RuntimeException('Format nomor WhatsApp tidak valid.');
        $user=$this->findActiveOwnerByWhatsapp($username,$normalized);
        $bridge=$this->ownerRecoveryBridge();
        try{
            $status=$bridge->ownerRecoveryBridgeStatus();
            if(!in_array($status['state'],['connecting','qr_ready'],true)){
                $bridge->startOwnerRecoveryBridge();
                $status=$bridge->ownerRecoveryBridgeStatus();
            }
        }catch(RuntimeException$e){
            log_message('error','SaaS owner recovery bridge startup failed: '.$e->getMessage());
            throw new Public_exception('Kanal WhatsApp khusus NOS belum siap. Coba lagi atau muat ulang halaman.',503,'OWNER_RECOVERY_BRIDGE_UNAVAILABLE');
        }
        if($status['state']==='connected'){
            $this->issueOwnerPasswordResetOtp($user,$normalized,$bridge);
            return['state'=>'otp_sent'];
        }
        return['state'=>'pairing','qr'=>$status['qr']??null,'owner_user_id'=>(int)$user->id];
    }

    public function pollOwnerPasswordResetBridge(int $ownerUserId): array
    {
        $user=$this->master->get_where('saas_owner_users',['id'=>$ownerUserId,'active'=>1])->row();
        if(!$user)throw new Public_exception('Akun pemulihan tidak lagi aktif. Mulai ulang proses.',401,'OWNER_RECOVERY_CHALLENGE_INVALID');
        $whatsapp=$this->normalizeWhatsapp((string)($user->whatsapp??''));
        if($whatsapp===null)throw new Public_exception('Nomor WhatsApp akun Owner belum terdaftar.',422,'OWNER_RECOVERY_CONTACT_MISSING');
        $bridge=$this->ownerRecoveryBridge();
        try{
            $status=$bridge->ownerRecoveryBridgeStatus();
        }catch(RuntimeException$e){
            log_message('error','SaaS owner recovery bridge status failed: '.$e->getMessage());
            throw new Public_exception('Status koneksi WhatsApp khusus NOS tidak tersedia.',503,'OWNER_RECOVERY_BRIDGE_UNAVAILABLE');
        }
        if($status['state']==='connected'){
            $this->issueOwnerPasswordResetOtp($user,$whatsapp,$bridge);
            return['state'=>'otp_sent'];
        }
        if($status['state']==='qr_ready')return['state'=>'pairing','qr'=>$status['qr']];
        if($status['state']==='connecting')return['state'=>'connecting'];
        throw new Public_exception('Koneksi WhatsApp belum berhasil. Mulai ulang proses pemulihan.',503,'OWNER_RECOVERY_BRIDGE_DISCONNECTED');
    }

    public function resetOwnerPassword(array $input): array
    {
        $username=trim((string)($input['username']??''));
        if($username===''||strlen($username)>60)throw new RuntimeException('Username wajib diisi dengan benar.');
        $normalized=$this->normalizeWhatsapp((string)($input['whatsapp']??''));
        if($normalized===null)throw new RuntimeException('Format nomor WhatsApp tidak valid.');
        $otp=(string)($input['otp']??'');
        if(!preg_match('/^[0-9]{6}$/',$otp))throw new RuntimeException('Kode OTP harus terdiri dari 6 angka.');
        $newPassword=(string)($input['new_password']??'');
        if((function_exists('mb_strlen')?mb_strlen($newPassword,'UTF-8'):strlen($newPassword))<8)throw new RuntimeException('Password baru minimal 8 karakter.');
        $ip=(string)$this->ci->input->ip_address();
        $this->recordOwnerPasswordResetRate('verify',$username,$ip,10);
        $user=$this->findActiveOwnerByWhatsapp($username,$normalized);

        $this->master->trans_begin();
        try{
            $reset=$this->master->query("SELECT * FROM saas_owner_password_resets WHERE owner_user_id = ? AND used_at IS NULL AND expires_at > NOW() ORDER BY id DESC LIMIT 1 FOR UPDATE",[(int)$user->id])->row();
            if(!$reset)throw new RuntimeException('Kode OTP tidak valid atau sudah kedaluwarsa. Minta kode baru.');
            if((int)$reset->attempts>=5)throw new RuntimeException('Batas percobaan kode OTP tercapai. Minta kode baru.');
            if(!password_verify($otp,(string)$reset->otp_hash)){
                $this->master->where('id',(int)$reset->id)->update('saas_owner_password_resets',['attempts'=>(int)$reset->attempts+1]);
                $this->master->trans_commit();
                throw new RuntimeException('Kode OTP salah.');
            }

            $passwordHash=password_hash($newPassword,PASSWORD_DEFAULT);
            if(!$this->master->where('id',(int)$user->id)->update('saas_owner_users',['password_hash'=>$passwordHash])){
                throw new RuntimeException('Password akun gagal diperbarui.');
            }
            if((string)$user->role==='owner'){
                if(!$this->master->get_where('saas_superadmins',['id'=>(int)$user->id])->row()){
                    throw new RuntimeException('Akun owner legacy tidak ditemukan untuk sinkronisasi password.');
                }
                if(!$this->master->where('id',(int)$user->id)->update('saas_superadmins',['password_hash'=>$passwordHash])){
                    throw new RuntimeException('Sinkronisasi password owner gagal.');
                }
            }
            if(!$this->master->where('id',(int)$reset->id)->update('saas_owner_password_resets',['used_at'=>date('Y-m-d H:i:s')])){
                throw new RuntimeException('Kode OTP gagal ditandai sudah digunakan.');
            }
            $this->audit(null,'owner_password_reset','saas_owner_user',(string)$user->id,'',['username'=>(string)$user->username,'role'=>(string)$user->role]);
            if($this->master->trans_status()===false)throw new RuntimeException('Reset password gagal disimpan.');
            $this->master->trans_commit();
        }catch(Throwable$e){
            $this->master->trans_rollback();
            throw$e;
        }
        return['id'=>(int)$user->id,'username'=>(string)$user->username,'role'=>(string)$user->role,'nama'=>(string)$user->nama];
    }

    public function ownerWhatsappUsers(object $actor): array
    {
        $this->assertRole($actor,['owner']);
        $rows=$this->master->select('id,username,nama,role,whatsapp')->where('active',1)->order_by('role','ASC')->order_by('username','ASC')->get('saas_owner_users')->result();
        return array_map(static function($row){return['id'=>(int)$row->id,'username'=>(string)$row->username,'nama'=>(string)$row->nama,'role'=>(string)$row->role,'whatsapp'=>$row->whatsapp!==null?(string)$row->whatsapp:''];},$rows);
    }

    public function updateOwnerWhatsapp(object $actor,array $input): array
    {
        $this->assertRole($actor,['owner']);
        $id=(int)($input['id']??0);
        $user=$id>0?$this->master->get_where('saas_owner_users',['id'=>$id,'active'=>1])->row():null;
        if(!$user)throw new RuntimeException('Akun aktif tidak ditemukan.');
        $raw=trim((string)($input['whatsapp']??''));
        $whatsapp=$raw===''?null:$this->normalizeWhatsapp($raw);
        if($raw!==''&&$whatsapp===null)throw new RuntimeException('Format nomor WhatsApp tidak valid.');
        if(!$this->master->where('id',$id)->update('saas_owner_users',['whatsapp'=>$whatsapp]))throw new RuntimeException('Nomor WhatsApp gagal diperbarui.');
        $this->audit($actor,'owner_whatsapp_updated','saas_owner_user',(string)$id,'',['whatsapp_registered'=>$whatsapp!==null]);
        return['id'=>$id,'whatsapp'=>$whatsapp??''];
    }

    public function ownerActor(int $id): ?object
    {
        if($id<=0)return null;
        $user=$this->master->get_where('saas_owner_users',['id'=>$id,'active'=>1])->row();
        if(!$user)return null;
        $role=(string)$user->role;
        $perms=$this->resolveActorPermissions($role,$user->permissions_json??null);
        return (object)[
            'id'=>(int)$user->id,
            'role'=>$role,
            'nama'=>(string)$user->nama,
            'avatar_url'=>(string)($user->avatar_url??''),
            'permissions'=>$perms,
        ];
    }

    public function checkOwnerLoginRateLimit(string $username,string $ip): string
    {
        $this->ci->load->library('Public_security',null,'saas_owner_login_security');
        $this->ci->saas_owner_login_security->ensureRateTable($this->master,'saas_public_rate_limit');
        $key=hash('sha256','saas_owner_login|'.strtolower(trim($username)).'|'.$ip);
        $cutoff=date('Y-m-d H:i:s',time()-900);
        $attempts=(int)$this->master->where('rate_key',$key)->where('created_at >=',$cutoff)->count_all_results('saas_public_rate_limit');
        if($attempts>=5)throw new Public_exception('Terlalu banyak percobaan masuk. Coba kembali dalam 15 menit.',429,'RATE_LIMITED');
        return$key;
    }

    public function recordOwnerLoginFailure(string $key): void
    {
        if(!$this->master->insert('saas_public_rate_limit',['rate_key'=>$key,'scope'=>'saas_owner_login'])){
            throw new RuntimeException('Percobaan login gagal dicatat.');
        }
    }

    public function clearOwnerLoginFailures(string $key): void
    {
        $this->master->where('rate_key',$key)->delete('saas_public_rate_limit');
    }

    public function assertRole(object $actor,array $allowed): void
    {
        $role=strtolower((string)$actor->role);
        if(!in_array($role,$allowed,true))throw new RuntimeException('FORBIDDEN');
    }

    /**
     * Expose the master DB connection for controllers that need direct access
     * (e.g. WF-06 Android build status updates on saas_tenants).
     */
    public function getMasterDb(): object
    {
        return $this->master;
    }

    public function actorHasPermission(object $actor,string $permission): bool
    {
        if(strtolower((string)$actor->role)==='owner')return true;
        if(isset($actor->permissions)&&is_array($actor->permissions)){
            return !empty($actor->permissions[$permission]);
        }
        $defaults=$this->defaultPermissionsForRole((string)$actor->role);
        return !empty($defaults[$permission]);
    }

    public function assertPermission(object $actor,string $permission): void
    {
        if(!$this->actorHasPermission($actor,$permission))throw new RuntimeException('FORBIDDEN');
    }

    public function audit($actor,string $action,string $targetType='',string $targetId='',string $reason='',array $details=[]): void
    {
        $metadata=json_encode($details,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        if(!$this->master->insert('saas_owner_audit_logs',[
            'actor_id'=>$actor?(int)$actor->id:null,'actor_role'=>$actor?(string)$actor->role:null,
            'action'=>$action,'target_type'=>$targetType,'target_id'=>$targetId,'reason'=>mb_substr($reason,0,4000),
            'summary'=>mb_substr($reason!==''?$reason:str_replace('_',' ',$action),0,4000),
            'ip_address'=>isset($_SERVER['REMOTE_ADDR'])?(string)$_SERVER['REMOTE_ADDR']:null,
            'details_json'=>$metadata,'metadata_json'=>$metadata,
        ]))throw new RuntimeException('Audit log gagal dicatat.');
    }

    public function overview(object $actor): array
    {
        $this->assertRole($actor,['owner','accounting','staff_ops']);
        $tenants=$this->tenantsWithPrimaryDomain();
        $active=count(array_filter($tenants,fn($r)=>$r->status==='active'));
        $grace=count(array_filter($tenants,fn($r)=>in_array($r->status,['grace_warning','grace_period'],true)));
        $readonly=count(array_filter($tenants,fn($r)=>in_array($r->status,['suspended','soft_readonly','expired'],true)));
        $churnRisk=[];
        $expiringContracts=[];
        $nowTs=time();
        $in30DaysTs=strtotime('+30 days');
        foreach($tenants as$t){
            $dbName=(string)$t->db_name;
            $last=null;
            if(preg_match('/^[a-zA-Z0-9_]+$/',$dbName)){
                $q=$this->master->query("SELECT MAX(updated_at) last_at FROM `{$dbName}`.log");
                if($q){
                    $row=$q->row();
                    $last=$row?$row->last_at:null;
                }
            }
            if(!$last||strtotime($last)<strtotime('-14 days'))$churnRisk[]=['tenant_id'=>(int)$t->id,'kode_tenant'=>$t->kode_tenant,'nama_sekolah'=>$t->nama_sekolah,'primary_domain'=>$t->primary_domain,'last_activity'=>$last,'status'=>(string)$t->status];

            $expDate=$t->expired_at??($t->trial_ends_at??null);
            $expTs=$expDate?strtotime((string)$expDate):false;
            $inGrace=in_array((string)$t->status,['grace_warning','grace_period','soft_readonly','expired'],true);
            if($inGrace||($expTs!==false&&$expTs<=$in30DaysTs)){
                $daysLeft=$expTs!==false?(int)floor(($expTs-$nowTs)/86400):null;
                $expiringContracts[]=[
                    'tenant_id'=>(int)$t->id,
                    'kode_tenant'=>$t->kode_tenant,
                    'nama_sekolah'=>$t->nama_sekolah,
                    'primary_domain'=>$t->primary_domain,
                    'status'=>(string)$t->status,
                    'expired_at'=>$expDate,
                    'days_remaining'=>$daysLeft,
                ];
            }
        }
        usort($expiringContracts,static fn($a,$b)=>($a['days_remaining']??9999)<=>($b['days_remaining']??9999));
        if (strtolower((string)$actor->role) === 'staff_ops') {
            $tenants = array_map(static function ($tenant) {
                return (object)array_intersect_key((array)$tenant, array_flip(['id', 'kode_tenant', 'nama_sekolah', 'status', 'primary_domain', 'expired_at', 'trial_ends_at']));
            }, $tenants);
        }
        $role=strtolower((string)$actor->role);
        $overview=['role'=>$actor->role,'tenant_counts'=>['total'=>count($tenants),'active'=>$active,'grace_warning'=>$grace,'soft_readonly'=>$readonly],'tenants'=>$tenants,'churn_risk'=>$churnRisk,'expiring_contracts'=>$expiringContracts,'school_module_catalog'=>$this->schoolModuleCatalog(),'sop'=>$this->master->get('saas_sop_checklists')->result(),'packages'=>$this->listPackages(false),'company_knowledge'=>$this->listCompanyKnowledge($role),'company_profile'=>$this->getCompanyProfile(),'quotation_catalog_items'=>$this->listQuotationCatalogItems(true)];
        if($role==='owner'){
            $overview['central_ai_config']=$this->getCentralAiGatewayConfig($actor);
            $overview['permission_catalog']=$this->cockpitPermissionCatalog();
            $overview['role_presets']=[
                'owner'=>$this->defaultPermissionsForRole('owner'),
                'accounting'=>$this->defaultPermissionsForRole('accounting'),
                'staff_ops'=>$this->defaultPermissionsForRole('staff_ops'),
            ];
        }
        if(in_array($role,['owner','staff_ops'],true)&&$this->actorHasPermission($actor,'crm.view')){
            $overview['crm_activities']=$this->listLeadActivities($actor);
        }else{
            $overview['crm_activities']=[];
        }
        if(in_array($role,['owner','accounting'],true)&&$this->actorHasPermission($actor,'keuangan_akuntansi.view')){
            $overview['ai_credits']=$this->aiCreditOverview();
        }else{
            $overview['ai_credits']=[];
        }
        if(in_array($role,['owner','accounting'],true)&&$this->actorHasPermission($actor,'audit.view')){
            $overview['audit_logs']=$this->auditLogs($actor,'','',20);
        }else{
            $overview['audit_logs']=[];
        }
        if(in_array($role,['owner','accounting'],true)&&$this->actorHasPermission($actor,'keuangan_billing.view')){
            $overview['quotations']=$this->listQuotations($actor);
            $overview['invoices']=$this->listInvoices($actor);
            $overview['receipts']=$this->listReceipts($actor);
        }else{
            $overview['quotations']=[];
            $overview['invoices']=[];
            $overview['receipts']=[];
        }
        if(in_array($role,['owner','accounting'],true)&&$this->actorHasPermission($actor,'keuangan_akuntansi.post')){
            $overview['payment_vouchers']=$this->listPaymentVouchers($actor,50);
        }else{
            $overview['payment_vouchers']=[];
        }
        $overview['staff_profiles']=$this->listStaffProfiles($actor);
        $overview['payrolls']=$this->listPayrolls($actor);
        $overview['travel_advances']=$this->listTravelAdvances($actor);
        $overview['radar']=$this->ceoClickThroughRadar($actor);
        $overview['my_profile']=$this->getMyAccountProfile($actor);
        return$overview;
    }

    public function aiCreditOverview(?int $tenantId=null): array
    {
        $ym=date('Y-m');
        $query=$this->master->select('t.id,t.kode_tenant,t.nama_sekolah,t.status,t.ai_used_this_month,p.ai_quota_monthly,p.price_monthly')
            ->from('saas_tenants t')
            ->join('saas_packages p','p.id=t.package_id','left')
            ->where('t.status','active');
        if($tenantId!==null)$query->where('t.id',$tenantId);
        $tenants=$query->order_by('t.id','ASC')->get()->result_array();
        if(!$tenants)return[];
        $ids=array_map(static fn($tenant)=>(int)$tenant['id'],$tenants);
        $ledgerRows=$this->master->where_in('tenant_id',$ids)->group_start()
            ->where('source_bucket','topup_balance')
            ->or_group_start()->where('source_bucket','package_quota')->where('period_ym',$ym)->group_end()
            ->group_end()->order_by('id','DESC')->limit(5000)->get('saas_ai_credit_ledger')->result_array();
        $balances=[];$history=[];
        foreach($ledgerRows as$row){
            $id=(int)$row['tenant_id'];
            if(!isset($balances[$id]))$balances[$id]=['package_monthly'=>0,'package_remaining'=>0,'package_has_grant'=>false,'topup'=>0];
            if($row['source_bucket']==='topup_balance')$balances[$id]['topup']+=(int)$row['credits_delta'];
            else{
                $delta=(int)$row['credits_delta'];
                $balances[$id]['package_remaining']+=$delta;
                if($row['entry_type']==='grant'){$balances[$id]['package_monthly']+=$delta;$balances[$id]['package_has_grant']=true;}
            }
            if(count($history[$id]??[])<10)$history[$id][]=[
                'id'=>(int)$row['id'],'source_bucket'=>$row['source_bucket'],'entry_type'=>$row['entry_type'],
                'credits_delta'=>(int)$row['credits_delta'],'period_ym'=>$row['period_ym'],
                'source_type'=>$row['source_type'],'source_ref'=>$row['source_ref'],
                'description'=>$row['description'],'created_at'=>$row['created_at'],
            ];
        }
        $usageStats=[];
        if($this->master->table_exists('saas_ai_usage_logs')&&$this->master->field_exists('estimated_cost_idr','saas_ai_usage_logs')){
            $usageRows=$this->master->select('tenant_id, COALESCE(SUM(prompt_tokens),0) AS prompt_tokens, COALESCE(SUM(completion_tokens),0) AS completion_tokens, COALESCE(SUM(total_tokens),0) AS total_tokens, COALESCE(SUM(estimated_cost_idr),0) AS total_ai_cogs_idr',false)
                ->from('saas_ai_usage_logs')
                ->where_in('tenant_id',$ids)
                ->where('ym',$ym)
                ->group_by('tenant_id')
                ->get()->result_array();
            foreach($usageRows as$uRow){
                $usageStats[(int)$uRow['tenant_id']]=$uRow;
            }
        }
        $paidRevenueByTenant=[];
        if($this->master->table_exists('saas_invoices_b2b')){
            $revRows=$this->master->select('tenant_id, COALESCE(SUM(paid_amount),0) AS rev',false)
                ->from('saas_invoices_b2b')
                ->where_in('tenant_id',$ids)
                ->where('status','paid')
                ->like('paid_at',$ym,'after')
                ->group_by('tenant_id')
                ->get()->result_array();
            foreach($revRows as$rRow){
                $paidRevenueByTenant[(int)$rRow['tenant_id']]=(float)$rRow['rev'];
            }
        }
        $items=[];
        foreach($tenants as$tenant){
            $id=(int)$tenant['id'];$balance=$balances[$id]??['package_monthly'=>0,'package_remaining'=>0,'package_has_grant'=>false,'topup'=>0];
            $monthly=$balance['package_has_grant']?max(0,(int)$balance['package_monthly']):(int)($tenant['ai_quota_monthly']??0);
            $remaining=$balance['package_has_grant']?max(0,min($monthly,(int)$balance['package_remaining'])):max(0,$monthly-(int)($tenant['ai_used_this_month']??0));
            $used=max(0,$monthly-$remaining);
            $topup=max(0,(int)$balance['topup']);
            $uStat=$usageStats[$id]??[];
            $promptTokens=(int)($uStat['prompt_tokens']??0);
            $completionTokens=(int)($uStat['completion_tokens']??0);
            $totalTokens=(int)($uStat['total_tokens']??0);
            $cogsIdr=round((float)($uStat['total_ai_cogs_idr']??0),2);
            $monthlyRevIdr=round($paidRevenueByTenant[$id]??(float)($tenant['price_monthly']??0),2);
            $grossMarginIdr=round($monthlyRevIdr-$cogsIdr,2);
            $items[]=[
                'tenant_id'=>$id,'kode_tenant'=>$tenant['kode_tenant'],'nama_sekolah'=>$tenant['nama_sekolah'],
                'package_quota_monthly'=>$monthly,'package_quota_used'=>$used,
                'package_quota_remaining'=>$remaining,'topup_balance'=>$topup,
                'total_available_credits'=>$remaining+$topup,'ai_credit_ledger'=>$history[$id]??[],
                'prompt_tokens'=>$promptTokens,'completion_tokens'=>$completionTokens,
                'total_tokens'=>$totalTokens,'total_ai_cogs_idr'=>$cogsIdr,
                'monthly_revenue_idr'=>$monthlyRevIdr,'gross_margin_idr'=>$grossMarginIdr,
            ];
        }
        return$items;
    }

    public function grantAiTopupCredits(object $actor,int $tenantId,int $credits,string $sourceRef=''): array
    {
        $this->assertRole($actor,['owner','accounting']);
        if($tenantId<=0||$credits<=0)throw new RuntimeException('Tenant dan jumlah kredit Top-Up wajib valid.');
        $tenant=$this->master->get_where('saas_tenants',['id'=>$tenantId,'status'=>'active'])->row();
        if(!$tenant)throw new RuntimeException('Tenant aktif tidak ditemukan.');
        $sourceRef=trim($sourceRef);
        if($sourceRef==='')$sourceRef='cockpit-'.bin2hex(random_bytes(12));
        if(strlen($sourceRef)>120)throw new RuntimeException('Referensi Top-Up terlalu panjang.');
        $this->master->trans_begin();
        try{
            if(!$this->master->insert('saas_ai_credit_ledger',[
                'tenant_id'=>$tenantId,'source_bucket'=>'topup_balance','entry_type'=>'grant',
                'credits_delta'=>$credits,'source_type'=>'cockpit_topup','source_ref'=>$sourceRef,
                'description'=>'Top-Up kredit AI dari Cockpit','created_by'=>(int)$actor->id,
            ]))throw new RuntimeException('Top-Up kredit AI gagal dicatat pada ledger.');
            $this->audit($actor,'ai_credit_topup','tenant',(string)$tenantId,'Top-Up pulsa AI ditambahkan',['credits'=>$credits,'source_ref'=>$sourceRef]);
            if(!$this->master->trans_status()||!$this->master->trans_commit())throw new RuntimeException('Transaksi Top-Up kredit AI gagal.');
        }catch(Throwable$e){$this->master->trans_rollback();throw$e;}
        $summary=$this->aiCreditOverview($tenantId);
        return['tenant_id'=>$tenantId,'credits_added'=>$credits,'balance'=>$summary[0]??null];
    }

    public function auditLogs(object $actor,string $keyword='',string $category='',int $limit=100): array
    {
        $role=strtolower((string)$actor->role);
        $this->assertRole($actor,['owner','accounting']);
        $financialActions=[
            'quotation_create','invoice_create','invoice_paid','partner_commission_payout',
            'travel_lpj_submit','travel_advance_request','travel_advance_paid','travel_settlement',
            'payroll_post','ai_credit_topup','ai_credit_consumption','ai_credit_refund',
        ];
        $query=$this->master->select('l.id,l.actor_id,COALESCE(u.nama,"System") actor_name,l.actor_role,l.action,l.target_type,l.target_id,COALESCE(NULLIF(l.summary,""),l.reason) summary,COALESCE(NULLIF(l.metadata_json,""),l.details_json) metadata_json,l.ip_address,l.created_at')
            ->from('saas_owner_audit_logs l')
            ->join('saas_owner_users u','u.id=l.actor_id','left');
        if($role==='accounting')$query->where_in('l.action',$financialActions);
        $category=strtolower(trim($category));
        if($category==='financial')$query->where_in('l.action',$financialActions);
        elseif($category==='tenant')$query->where('l.target_type','tenant');
        elseif($category==='package')$query->where('l.target_type','saas_package');
        elseif($category==='access')$query->like('l.action','impersonate');
        elseif($category!==''&&$category!=='all')$query->where('l.action',$category);
        $keyword=trim($keyword);
        if($keyword!==''){
            $query->group_start()->like('l.action',$keyword)->or_like('l.target_type',$keyword)
                ->or_like('l.target_id',$keyword)->or_like('l.summary',$keyword)
                ->or_like('l.reason',$keyword)->or_like('l.metadata_json',$keyword)
                ->or_like('l.details_json',$keyword)->or_like('u.nama',$keyword)->group_end();
        }
        return$query->order_by('l.id','DESC')->limit(max(1,min(200,$limit)))->get()->result_array();
    }

    public function serverHealthTelemetry(object $actor): array
    {
        $this->assertRole($actor,['owner']);
        $database=['status'=>'error','latency_ms'=>null,'active_tenant_count'=>0];
        $started=microtime(true);
        $probe=$this->master->query('SELECT 1 AS health_check');
        $database['latency_ms']=round((microtime(true)-$started)*1000,2);
        if($probe&&$probe->row())$database['status']='ok';
        if($database['status']==='ok'&&$this->master->table_exists('saas_tenants')){
            $database['active_tenant_count']=(int)$this->master->where('status','active')->count_all_results('saas_tenants');
        }

        $total=@disk_total_space('/');
        $free=@disk_free_space('/');
        $disk=['total_gb'=>0.0,'used_gb'=>0.0,'free_gb'=>0.0,'usage_percent'=>0.0];
        if($total!==false&&$free!==false&&$total>0){
            $used=max(0,$total-$free);
            $disk=['total_gb'=>round($total/1073741824,2),'used_gb'=>round($used/1073741824,2),'free_gb'=>round($free/1073741824,2),'usage_percent'=>round(($used/$total)*100,2)];
        }

        $wa=$this->waBridgeTelemetry();
        $errorLogs=$this->recentSanitizedErrorLogs();
        return['database'=>$database,'disk'=>$disk,'wa_bridge'=>$wa,'error_logs'=>$errorLogs];
    }

    protected function waBridgeTelemetry(): array
    {
        $url=(string)(getenv('NOS_WA_BRIDGE_HEALTH_URL')?:getenv('WA_BRIDGE_HEALTH_URL')?:'');
        $started=microtime(true);
        $status='not_configured';
        if($url!==''&&function_exists('curl_init')){
            $parts=parse_url($url);
            $host=strtolower((string)($parts['host']??''));
            if(in_array($host,['localhost','127.0.0.1','::1'],true)){
                $handle=curl_init($url);
                curl_setopt_array($handle,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT_MS=>500,CURLOPT_TIMEOUT_MS=>850,CURLOPT_NOSIGNAL=>1]);
                curl_exec($handle);
                $http=(int)curl_getinfo($handle,CURLINFO_HTTP_CODE);
                $errno=curl_errno($handle);
                curl_close($handle);
                $status=$errno===0&&$http>=200&&$http<300?'connected':'unavailable';
            }else $status='non_local_endpoint_rejected';
        }elseif($url===''&&function_exists('fsockopen')){
            $port=(int)(getenv('NOS_WA_BRIDGE_PORT')?:3000);
            $port=$port>0&&$port<=65535?$port:3000;
            $socket=@fsockopen('127.0.0.1',$port,$errno,$error,0.35);
            if(is_resource($socket)){fclose($socket);$status='connected';}
            else $status='unavailable';
        }
        $bridge=['status'=>$status,'latency_ms'=>round((microtime(true)-$started)*1000,2),'pending_count'=>0,'failed_count'=>0,'sent_today_count'=>0,'outbox_available'=>false];
        if($this->master->table_exists('wa_outbox')){
            $fields=$this->master->list_fields('wa_outbox');
            if(in_array('status',$fields,true)){
                $bridge['outbox_available']=true;
                $bridge['pending_count']=(int)$this->master->where_in('status',['pending','queued','retrying'])->count_all_results('wa_outbox');
                $bridge['failed_count']=(int)$this->master->where('status','failed')->count_all_results('wa_outbox');
                $dateField=null;
                foreach(['sent_at','updated_at','created_at']as$field)if(in_array($field,$fields,true)){$dateField=$field;break;}
                if($dateField&&in_array('sent',$fields,true)){
                    $this->master->where('status','sent')->where('DATE('.$this->master->protect_identifiers($dateField).')',date('Y-m-d'),false);
                    $bridge['sent_today_count']=(int)$this->master->count_all_results('wa_outbox');
                }
            }
        }
        return$bridge;
    }

    protected function recentSanitizedErrorLogs(): array
    {
        $directory=defined('APPPATH')?APPPATH.'logs':__DIR__.'/../logs';
        $files=glob(rtrim($directory,'/').'/log-*.php')?:[];
        if(!$files)return[];
        usort($files,static fn($a,$b)=>filemtime($b)<=>filemtime($a));
        $path=$files[0];
        $handle=@fopen($path,'rb');
        if(!$handle)return[];
        $size=@filesize($path);
        if($size!==false&&$size>262144)fseek($handle,-262144,SEEK_END);
        $content=stream_get_contents($handle);
        fclose($handle);
        if(!is_string($content))return[];
        $lines=preg_split('/\r\n|\r|\n/',$content)?:[];
        $errors=[];
        foreach($lines as$line){
            if(stripos($line,'ERROR')===false)continue;
            $line=substr(trim($line),0,1000);
            $line=preg_replace('/\b(password|passwd|secret|token|authorization|api[_-]?key|credential|otp|cookie)\b\s*[:=]\s*["\']?[^,\s;"\']+/i','$1=[REDACTED]',$line)??$line;
            $line=preg_replace('/\bBearer\s+\S+/i','Bearer [REDACTED]',$line)??$line;
            $errors[]=$line;
        }
        return array_slice($errors,-10);
    }

    public function evaluatePackagePricing(array $row, ?string $appliedPromoCode = null, ?int $nowTs = null): array
    {
        $appliedCode = strtoupper((string)preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)$appliedPromoCode)));
        $pkgPromoCode = strtoupper((string)preg_replace('/[^A-Za-z0-9_-]/', '', trim((string)($row['promo_code'] ?? ''))));
        $now = $nowTs ?? time();

        $parseDt = static function ($value) {
            $raw = trim((string)$value);
            if ($raw === '' || $raw === '0000-00-00 00:00:00') {
                return false;
            }
            $ts = strtotime($raw);
            return $ts === false ? false : $ts;
        };

        $startTs = $parseDt($row['promo_start_at'] ?? null);
        $endTs = $parseDt($row['promo_end_at'] ?? null);
        $promoEnabled = !empty($row['promo_active']);
        $isScheduled = $promoEnabled && $startTs !== false && $now < $startTs;
        $isExpired = $promoEnabled && $endTs !== false && $now > $endTs;
        $inWindow = $promoEnabled && !$isScheduled && !$isExpired;
        $requiresCode = $pkgPromoCode !== '';
        $codeMatched = $requiresCode && $appliedCode !== '' && hash_equals($pkgPromoCode, $appliedCode);
        $promoUnlocked = $inWindow && (!$requiresCode || $codeMatched);

        $baseMonthly = (float)($row['price_monthly'] ?? $row['harga_bulanan'] ?? 0);
        $baseAnnual = (float)($row['price_annual'] ?? $row['harga_tahunan'] ?? 0);
        $baseSetup = (float)($row['setup_fee'] ?? $row['setup_amount'] ?? 0);

        $pMonthly = (array_key_exists('promo_price_monthly', $row) && $row['promo_price_monthly'] !== null && $row['promo_price_monthly'] !== '')
            ? (float)$row['promo_price_monthly'] : null;
        $pAnnual = (array_key_exists('promo_price_annual', $row) && $row['promo_price_annual'] !== null && $row['promo_price_annual'] !== '')
            ? (float)$row['promo_price_annual'] : null;
        $pSetup = (array_key_exists('promo_setup_fee', $row) && $row['promo_setup_fee'] !== null && $row['promo_setup_fee'] !== '')
            ? (float)$row['promo_setup_fee'] : null;

        $effMonthly = ($promoUnlocked && $pMonthly !== null && $pMonthly >= 0) ? $pMonthly : $baseMonthly;
        $effAnnual = ($promoUnlocked && $pAnnual !== null && $pAnnual >= 0) ? $pAnnual : $baseAnnual;
        $effSetup = ($promoUnlocked && $pSetup !== null && $pSetup >= 0) ? $pSetup : $baseSetup;

        $isPublic = !array_key_exists('is_public', $row) || (int)$row['is_public'] === 1;
        $hasPriceDrop = ($effMonthly < $baseMonthly) || ($effAnnual < $baseAnnual) || ($effSetup < $baseSetup);
        $isPromoEffective = $promoUnlocked && ($hasPriceDrop || trim((string)($row['promo_label'] ?? '')) !== '' || (!$isPublic && $codeMatched));

        $discMonthlyPct = ($baseMonthly > 0 && $effMonthly < $baseMonthly)
            ? (int)round((($baseMonthly - $effMonthly) / $baseMonthly) * 100) : 0;
        $discAnnualPct = ($baseAnnual > 0 && $effAnnual < $baseAnnual)
            ? (int)round((($baseAnnual - $effAnnual) / $baseAnnual) * 100) : 0;

        $promoStatus = 'none';
        if ($promoEnabled) {
            if ($isScheduled) {
                $promoStatus = 'scheduled';
            } elseif ($isExpired) {
                $promoStatus = 'expired';
            } elseif ($requiresCode && !$codeMatched) {
                $promoStatus = 'code_required';
            } else {
                $promoStatus = 'active';
            }
        }

        return [
            'is_public' => $isPublic,
            'in_window' => $inWindow,
            'requires_code' => $requiresCode,
            'code_matched' => $codeMatched,
            'promo_unlocked' => $promoUnlocked,
            'is_promo_effective' => $isPromoEffective,
            'promo_status' => $promoStatus,
            'base_price_monthly' => $baseMonthly,
            'base_price_annual' => $baseAnnual,
            'base_setup_fee' => $baseSetup,
            'promo_price_monthly' => $pMonthly,
            'promo_price_annual' => $pAnnual,
            'promo_setup_fee' => $pSetup,
            'effective_price_monthly' => $effMonthly,
            'effective_price_annual' => $effAnnual,
            'effective_setup_fee' => $effSetup,
            'discount_percent_monthly' => $discMonthlyPct,
            'discount_percent_annual' => $discAnnualPct,
        ];
    }

    public function listPackages(bool $activeOnly=false): array
    {
        $query=$this->master->order_by('sort_order','ASC')->order_by('id','ASC');
        if($activeOnly)$query->where('is_active',1);
        $rows=$query->get('saas_packages')->result_array();
        foreach($rows as&$row){
            $features=json_decode((string)($row['features_json']??''),true);
            $featureList=[];
            if(is_array($features)){
                foreach($features as$key=>$feature){
                    if(is_int($key)){
                        if(is_string($feature)&&trim($feature)!=='')$featureList[]=$this->humanizePackageFeature(trim($feature));
                    }elseif($feature)$featureList[]=$this->humanizePackageFeature((string)$key);
                }
            }
            $eval=$this->evaluatePackagePricing($row,null);
            $row['features']=$featureList;
            $row['package_code']=(string)$row['package_code'];
            $row['package_name']=(string)$row['package_name'];
            $row['price_monthly']=$eval['base_price_monthly'];
            $row['price_annual']=$eval['base_price_annual'];
            $row['setup_fee']=$eval['base_setup_fee'];
            $row['base_price_monthly']=$eval['base_price_monthly'];
            $row['base_price_annual']=$eval['base_price_annual'];
            $row['base_setup_fee']=$eval['base_setup_fee'];
            $row['effective_price_monthly']=$eval['effective_price_monthly'];
            $row['effective_price_annual']=$eval['effective_price_annual'];
            $row['effective_setup_fee']=$eval['effective_setup_fee'];
            $row['is_public']=$eval['is_public']?1:0;
            $row['promo_active']=!empty($row['promo_active'])?1:0;
            $row['promo_label']=trim((string)($row['promo_label']??''))?:null;
            $row['promo_code']=strtoupper((string)preg_replace('/[^A-Za-z0-9_-]/','',trim((string)($row['promo_code']??''))))?:null;
            $row['promo_price_monthly']=$eval['promo_price_monthly'];
            $row['promo_price_annual']=$eval['promo_price_annual'];
            $row['promo_setup_fee']=$eval['promo_setup_fee'];
            $row['promo_start_at']=!empty($row['promo_start_at'])&&(string)$row['promo_start_at']!=='0000-00-00 00:00:00'?(string)$row['promo_start_at']:null;
            $row['promo_end_at']=!empty($row['promo_end_at'])&&(string)$row['promo_end_at']!=='0000-00-00 00:00:00'?(string)$row['promo_end_at']:null;
            $row['promo_status']=$eval['promo_status'];
            $row['is_promo_active']=$eval['is_promo_effective'];
            $row['discount_percent_monthly']=$eval['discount_percent_monthly'];
            $row['discount_percent_annual']=$eval['discount_percent_annual'];
            $row['max_siswa']=(int)$row['max_siswa'];
            $row['ai_quota_monthly']=(int)$row['ai_quota_monthly'];
            $row['include_custom_domain']=(int)$row['include_custom_domain'];
            $row['include_exambrowser']=(int)$row['include_exambrowser'];
            $row['is_highlighted']=(int)$row['is_highlighted'];
            $row['is_active']=(int)$row['is_active'];
            $row['sort_order']=(int)$row['sort_order'];
            $row['code']=$row['package_code'];
            $row['nama']=$row['package_name'];
            $row['harga_bulanan']=$row['price_monthly'];
            $row['harga_tahunan']=$row['price_annual'];
            $row['setup_amount']=$row['setup_fee'];
            $row['exam_browser']=$row['include_exambrowser'];
            $row['full_features']=true;
            $row['subdomain_free']=true;
            $row['sch_id_bonus_annual']=false;
            $row['module_flags']=$this->resolveTenantModuleFlags($row['module_flags_json']??null,null);
        }
        unset($row);
        return$rows;
    }

    public function publicCatalog(?string $promoCode=null,?int $nowTs=null): array
    {
        $normalizedCode=strtoupper((string)preg_replace('/[^A-Za-z0-9_-]/','',trim((string)$promoCode)));
        $rows=$this->listPackages(true);
        $publicItems=[];
        $matchedCount=0;
        foreach($rows as $row){
            $eval=$this->evaluatePackagePricing($row,$normalizedCode,$nowTs);
            $visible=$eval['is_public']||($eval['in_window']&&$eval['code_matched']);
            if(!$visible)continue;
            if($eval['in_window']&&$eval['code_matched'])$matchedCount++;
            $item=$row;
            $item['base_price_monthly']=$eval['base_price_monthly'];
            $item['base_price_annual']=$eval['base_price_annual'];
            $item['base_setup_fee']=$eval['base_setup_fee'];
            $item['effective_price_monthly']=$eval['effective_price_monthly'];
            $item['effective_price_annual']=$eval['effective_price_annual'];
            $item['effective_setup_fee']=$eval['effective_setup_fee'];
            $item['price_monthly']=$eval['effective_price_monthly'];
            $item['price_annual']=$eval['effective_price_annual'];
            $item['setup_fee']=$eval['effective_setup_fee'];
            $item['harga_bulanan']=$eval['effective_price_monthly'];
            $item['harga_tahunan']=$eval['effective_price_annual'];
            $item['setup_amount']=$eval['effective_setup_fee'];
            $item['is_promo_active']=$eval['is_promo_effective'];
            $item['is_special_package']=!$eval['is_public'];
            $item['promo_status']=$eval['promo_status'];
            $item['promo_label']=$eval['is_promo_effective']?($row['promo_label']?:(!$eval['is_public']?'Harga Spesial':'Harga Promo')):null;
            $item['promo_end_at']=$eval['is_promo_effective']?($row['promo_end_at']?:null):null;
            $item['discount_percent_monthly']=$eval['discount_percent_monthly'];
            $item['discount_percent_annual']=$eval['discount_percent_annual'];
            unset($item['promo_code'],$item['promo_price_monthly'],$item['promo_price_annual'],$item['promo_setup_fee'],$item['promo_active'],$item['promo_start_at']);
            $publicItems[]=$item;
        }
        return[
            'packages'=>$publicItems,
            'applied_promo'=>$normalizedCode===''?null:[
                'code'=>$normalizedCode,
                'valid'=>$matchedCount>0,
                'matched_count'=>$matchedCount,
            ],
        ];
    }

    public function listPublicPackages(?string $promoCode=null): array
    {
        return$this->publicCatalog($promoCode)['packages'];
    }

    private function humanizePackageFeature(string $feature): string
    {
        $key=strtolower(trim($feature));
        $key=str_replace([' ','-'], '_', $key);
        $labels=[
            'akademik'=>'Manajemen Akademik & Jadwal',
            'elearning'=>'E-Learning & Materi Ajar',
            'cbt'=>'Ujian Online (CBT)',
            'rapor'=>'Rapor Digital',
            'presensi'=>'Presensi Siswa & Guru',
            'orangtua'=>'Portal Orang Tua',
            'keuangan'=>'Keuangan & Tagihan SPP',
            'ai'=>'Asisten AI Guru',
            'custom_domain'=>'Domain Sekolah Sendiri (Custom Domain)',
        ];
        return$labels[$key]??$feature;
    }

    public function packageByCodeOrId($identifier,bool $activeOnly=false,?string $promoCode=null): ?array
    {
        $identifier=trim((string)$identifier);
        if($identifier==='')return null;
        $query=$this->master->from('saas_packages');
        if($activeOnly)$query->where('is_active',1);
        if(ctype_digit($identifier))$query->group_start()->where('id',(int)$identifier)->or_where('package_code',$identifier)->group_end();
        else$query->where('package_code',$identifier);
        $row=$query->limit(1)->get()->row_array();
        return$row?$this->packagePricingRecord($row,$promoCode):null;
    }

    protected function packagePricingRecord(array $row,?string $promoCode=null): array
    {
        $maxStudents=(int)($row['max_siswa']??0);
        $eval=$this->evaluatePackagePricing($row,$promoCode);
        return array_merge($row,[
            'code'=>(string)$row['package_code'],
            'nama'=>(string)$row['package_name'],
            'min_siswa'=>(int)($row['min_siswa']??0),
            'max_siswa'=>$maxStudents===0?PHP_INT_MAX:$maxStudents,
            'max_siswa_unlimited'=>$maxStudents===0,
            'base_price_monthly'=>$eval['base_price_monthly'],
            'base_price_annual'=>$eval['base_price_annual'],
            'base_setup_fee'=>$eval['base_setup_fee'],
            'effective_price_monthly'=>$eval['effective_price_monthly'],
            'effective_price_annual'=>$eval['effective_price_annual'],
            'effective_setup_fee'=>$eval['effective_setup_fee'],
            'is_promo_active'=>$eval['is_promo_effective'],
            'promo_status'=>$eval['promo_status'],
            'harga_bulanan'=>$eval['effective_price_monthly'],
            'harga_tahunan'=>$eval['effective_price_annual'],
            'setup_amount'=>$eval['effective_setup_fee'],
            'ai_quota_monthly'=>(int)$row['ai_quota_monthly'],
            'full_features'=>true,
            'subdomain_free'=>true,
            'exam_browser'=>(int)$row['include_exambrowser']===1,
            'sch_id_bonus_annual'=>false,
            'features'=>is_array($decoded=json_decode((string)($row['features_json']??''),true))?$decoded:[],
            'module_flags'=>$this->resolveTenantModuleFlags($row['module_flags_json']??null,null),
        ]);
    }

    public function standardPackage(string $code,?string $promoCode=null): ?array
    {
        return$this->packageByCodeOrId($code,false,$promoCode);
    }

    public function standardPackageForLabel(string $label,?float $monthlyPrice=null): ?array
    {
        $normalized=strtolower(trim($label));
        foreach($this->listPackages(false)as$package){
            if($normalized!==''&&(strtolower((string)$package['package_code'])===$normalized||strtolower((string)$package['package_name'])===$normalized||strpos($normalized,strtolower((string)$package['package_code']))!==false)){
                return$this->packagePricingRecord($package);
            }
        }
        if($monthlyPrice!==null)foreach($this->listPackages(false)as$package)if(abs($monthlyPrice-(float)$package['price_monthly'])<0.01)return$this->packagePricingRecord($package);
        return null;
    }

    public function savePackage(array $payload,int $actorId=0): array
    {
        $id=(int)($payload['id']??0);
        $existing=$id>0?$this->master->get_where('saas_packages',['id'=>$id])->row_array():null;
        if($id>0&&!$existing)throw new RuntimeException('Paket tidak ditemukan.');
        $packageCode=strtolower(trim((string)($payload['package_code']??($existing['package_code']??''))));
        if(strlen($packageCode)>80||!preg_match('/^[a-z0-9][a-z0-9_-]*$/',$packageCode))throw new RuntimeException('Kode paket harus berupa slug maksimal 80 karakter, berisi huruf, angka, tanda hubung, atau garis bawah.');
        $packageName=mb_substr(trim((string)($payload['package_name']??($existing['package_name']??''))),0,160);
        if($packageName==='')throw new RuntimeException('Nama paket wajib diisi.');
        $sameCode=$this->master->get_where('saas_packages',['package_code'=>$packageCode])->row();
        if($id>0&&$sameCode&&(int)$sameCode->id!==$id)throw new RuntimeException('Kode paket sudah digunakan.');
        $number=function(string$key,float$default=0)use($payload,$existing):float{
            $value=$payload[$key]??($existing[$key]??$default);
            if(!is_numeric($value)||(float)$value<0)throw new RuntimeException('Nilai '.$key.' harus angka nol atau lebih.');
            return(float)$value;
        };
        $integer=function(string$key,int$default=0,int$max=2147483647)use($number):int{
            $value=$number($key,$default);
            if(floor($value)!==$value||$value>$max)throw new RuntimeException('Nilai '.$key.' harus bilangan bulat yang valid.');
            return(int)$value;
        };
        $features=$payload['features']??($payload['features_json']??($existing['features_json']??[]));
        if(is_string($features)){
            $decoded=json_decode($features,true);
            $features=is_array($decoded)?$decoded:preg_split('/\r\n|\r|\n/',$features);
        }
        if(!is_array($features))throw new RuntimeException('Daftar fitur harus berupa array teks.');
        foreach($features as$feature)if(!is_string($feature))throw new RuntimeException('Setiap fitur paket harus berupa teks.');
        $features=array_values(array_filter(array_map(static fn($feature)=>trim((string)$feature),$features),static fn($feature)=>$feature!==''));
        $moduleFlagsInput=$payload['module_flags']??null;
        $moduleFlagsJson=$existing['module_flags_json']??null;
        if(is_array($moduleFlagsInput)){
            $moduleFlagsJson=json_encode($this->sanitizeModuleFlagsMap($moduleFlagsInput,false),JSON_UNESCAPED_UNICODE);
        }elseif(is_string($moduleFlagsInput)&&trim($moduleFlagsInput)!==''){
            $decFlags=json_decode($moduleFlagsInput,true);
            if(is_array($decFlags))$moduleFlagsJson=json_encode($this->sanitizeModuleFlagsMap($decFlags,false),JSON_UNESCAPED_UNICODE);
        }
        $nullableNumber=function(string$key)use($payload,$existing):?float{
            if(array_key_exists($key,$payload)){
                $raw=$payload[$key];
                if($raw===null||trim((string)$raw)==='')return null;
                if(!is_numeric($raw)||(float)$raw<0)throw new RuntimeException('Nilai '.$key.' harus kosong atau angka nol atau lebih.');
                return round((float)$raw,2);
            }
            if($existing&&array_key_exists($key,$existing)&&$existing[$key]!==null&&$existing[$key]!==''){
                return round((float)$existing[$key],2);
            }
            return null;
        };
        $nullableDatetime=function(string$key)use($payload,$existing):?string{
            if(array_key_exists($key,$payload)){
                $raw=trim((string)($payload[$key]??''));
                if($raw==='')return null;
                $ts=strtotime(str_replace('T',' ',$raw));
                if($ts===false)throw new RuntimeException('Format tanggal/waktu '.$key.' tidak valid.');
                return date('Y-m-d H:i:s',$ts);
            }
            $prev=trim((string)($existing[$key]??''));
            return($prev===''||$prev==='0000-00-00 00:00:00')?null:$prev;
        };
        $promoStartAt=$nullableDatetime('promo_start_at');
        $promoEndAt=$nullableDatetime('promo_end_at');
        if($promoStartAt!==null&&$promoEndAt!==null&&strtotime($promoEndAt)<=strtotime($promoStartAt)){
            throw new RuntimeException('Waktu berakhir promo harus setelah waktu mulai promo.');
        }
        $promoCodeRaw=array_key_exists('promo_code',$payload)?(string)($payload['promo_code']??''):(string)($existing['promo_code']??'');
        $promoCode=strtoupper((string)preg_replace('/[^A-Za-z0-9_-]/','',trim($promoCodeRaw)));
        $promoCode=$promoCode!==''?mb_substr($promoCode,0,60):null;
        $promoLabelRaw=array_key_exists('promo_label',$payload)?(string)($payload['promo_label']??''):(string)($existing['promo_label']??'');
        $promoLabel=mb_substr(trim($promoLabelRaw),0,120)?:null;
        $data=[
            'package_code'=>$packageCode,
            'package_name'=>$packageName,
            'tagline'=>mb_substr(trim((string)($payload['tagline']??($existing['tagline']??''))),0,190)?:null,
            'description'=>trim((string)($payload['description']??($existing['description']??'')))?:null,
            'target_segment'=>mb_substr(trim((string)($payload['target_segment']??($existing['target_segment']??''))),0,190)?:null,
            'price_monthly'=>$number('price_monthly'),
            'price_annual'=>$number('price_annual'),
            'setup_fee'=>$number('setup_fee'),
            'max_siswa'=>$integer('max_siswa',0,4294967295),
            'min_siswa'=>$integer('min_siswa',0,4294967295),
            'ai_quota_monthly'=>$integer('ai_quota_monthly',0,4294967295),
            'include_custom_domain'=>$this->packageBoolean($payload['include_custom_domain']??($existing['include_custom_domain']??false)),
            'include_exambrowser'=>$this->packageBoolean($payload['include_exambrowser']??($existing['include_exambrowser']??false)),
            'features_json'=>json_encode($features,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
            'module_flags_json'=>$moduleFlagsJson,
            'badge_text'=>mb_substr(trim((string)($payload['badge_text']??($existing['badge_text']??''))),0,80)?:null,
            'is_highlighted'=>$this->packageBoolean($payload['is_highlighted']??($existing['is_highlighted']??false)),
            'is_public'=>$this->packageBoolean($payload['is_public']??($existing['is_public']??true)),
            'is_active'=>$this->packageBoolean($payload['is_active']??($existing['is_active']??true)),
            'promo_active'=>$this->packageBoolean($payload['promo_active']??($existing['promo_active']??false)),
            'promo_label'=>$promoLabel,
            'promo_code'=>$promoCode,
            'promo_price_monthly'=>$nullableNumber('promo_price_monthly'),
            'promo_price_annual'=>$nullableNumber('promo_price_annual'),
            'promo_setup_fee'=>$nullableNumber('promo_setup_fee'),
            'promo_start_at'=>$promoStartAt,
            'promo_end_at'=>$promoEndAt,
            'sort_order'=>$integer('sort_order'),
            'kode'=>$packageCode,'nama'=>$packageName,
            'harga_bulanan'=>$number('price_monthly'),
            'harga_tahunan'=>$number('price_annual'),
            'setup_amount'=>$number('setup_fee'),
            'exam_browser'=>$this->packageBoolean($payload['include_exambrowser']??($existing['include_exambrowser']??false)),
            'active'=>$this->packageBoolean($payload['is_active']??($existing['is_active']??true)),
        ];
        if($id===0){
            if($sameCode){$id=(int)$sameCode->id;$ok=$this->master->where('id',$id)->update('saas_packages',$data);}
            else{$ok=$this->master->insert('saas_packages',$data);$id=(int)$this->master->insert_id();}
        }else$ok=$this->master->where('id',$id)->update('saas_packages',$data);
        if(!$ok)throw new RuntimeException('Paket gagal disimpan.');
        if(!$id)throw new RuntimeException('Paket gagal disimpan.');
        $this->audit($actorId>0?(object)['id'=>$actorId,'role'=>'owner']:null,'package_save','saas_package',(string)$id,'',['package_code'=>$packageCode]);
        return['id'=>$id,'package'=>$this->packageByCodeOrId((string)$id)];
    }

    protected function packageBoolean($value): int
    {
        if(is_bool($value))return$value?1:0;
        if(is_numeric($value))return(int)$value===1?1:0;
        return in_array(strtolower(trim((string)$value)),['1','true','yes','on'],true)?1:0;
    }

    public function togglePackageStatus(int $id,bool $isActive,int $actorId=0): array
    {
        $package=$this->master->get_where('saas_packages',['id'=>$id])->row();
        if(!$package)throw new RuntimeException('Paket tidak ditemukan.');
        if(!$this->master->where('id',$id)->update('saas_packages',['is_active'=>$isActive?1:0,'active'=>$isActive?1:0]))throw new RuntimeException('Status paket gagal diperbarui.');
        $this->audit($actorId>0?(object)['id'=>$actorId,'role'=>'owner']:null,'package_status','saas_package',(string)$id,'',['is_active'=>$isActive]);
        return['id'=>$id,'is_active'=>$isActive];
    }

    public function deletePackage(int $id,int $actorId=0): array
    {
        $package=$this->master->get_where('saas_packages',['id'=>$id])->row();
        if(!$package)throw new RuntimeException('Paket tidak ditemukan.');
        if($this->master->table_exists('saas_tenants')&&$this->master->field_exists('status','saas_tenants')){
            $hasPackageId=$this->master->field_exists('package_id','saas_tenants');
            $hasPackageCode=$this->master->field_exists('package_code','saas_tenants');
            $inUse=false;
            if($hasPackageId||$hasPackageCode){
                $tenants=$this->master->from('saas_tenants')->where('status','active')->group_start();
                if($hasPackageId)$tenants->where('package_id',$id);
                if($hasPackageId&&$hasPackageCode)$tenants->or_where('package_code',$package->package_code);
                elseif($hasPackageCode)$tenants->where('package_code',$package->package_code);
                $inUse=$tenants->group_end()->count_all_results()>0;
            }
            if($inUse)throw new RuntimeException('Paket masih dipakai tenant aktif. Nonaktifkan paket, jangan hapus.');
        }
        if(!$this->master->where('id',$id)->delete('saas_packages'))throw new RuntimeException('Paket gagal dihapus.');
        $this->audit($actorId>0?(object)['id'=>$actorId,'role'=>'owner']:null,'package_delete','saas_package',(string)$id,'',['package_code'=>$package->package_code]);
        return['id'=>$id,'deleted'=>true];
    }

    protected function tenantsWithPrimaryDomain(): array
    {
        if(!$this->master->table_exists('saas_domains'))throw new RuntimeException('Tabel domain tenant tidak tersedia.');
        $fields=$this->master->list_fields('saas_domains');
        $pick=function(array$candidates)use($fields):?string{
            foreach($candidates as$candidate)if(in_array($candidate,$fields,true))return$candidate;
            return null;
        };
        $domainColumn=$pick(['domain','hostname','domain_name','fqdn']);
        $primaryColumn=$pick(['is_primary','is_primary_domain','primary']);
        $activeColumn=$pick(['status','ssl_status','is_active','active','is_verified','verified']);
        if(!$domainColumn||!$primaryColumn||!$activeColumn||!in_array('tenant_id',$fields,true)){
            throw new RuntimeException('Skema saas_domains tidak memiliki kolom domain aktif dan primary yang diperlukan.');
        }
        $isStatusColumn=in_array($activeColumn,['status','ssl_status'],true);
        $domainColumn=$this->master->protect_identifiers($domainColumn);
        $primaryColumn=$this->master->protect_identifiers($primaryColumn);
        $activeColumn=$this->master->protect_identifiers($activeColumn);
        $activeCondition=$isStatusColumn?"d.{$activeColumn} = 'active'":"d.{$activeColumn} = 1";
        $query="SELECT t.*, (SELECT d.{$domainColumn} FROM saas_domains d WHERE d.tenant_id = t.id AND d.{$primaryColumn} = 1 AND {$activeCondition} ORDER BY d.id DESC LIMIT 1) AS primary_domain FROM saas_tenants t ORDER BY t.id DESC";
        return$this->master->query($query)->result();
    }

    public function leads(object $actor,int $limit=100): array
    {
        $this->assertRole($actor,['owner','staff_ops']);
        $limit=max(1,min(500,$limit));
        return $this->master->order_by('id','DESC')->limit($limit)->get('saas_leads')->result();
    }

    public function saveLead(object $actor,array $input): array
    {
        $this->assertRole($actor,['owner','staff_ops']);
        $status=trim((string)($input['status']??'lead_baru'));
        $legacyStatuses=['baru'=>'lead_baru','demo'=>'jadwal_demo','closed_won'=>'closing','closed_lost'=>'batal'];
        $status=$legacyStatuses[$status]??$status;
        if(!in_array($status,self::CRM_LEAD_STATUSES,true))throw new RuntimeException('Status lead tidak termasuk pipeline CRM resmi.');
        $studentCount=(int)($input['student_count']??$input['jumlah_siswa']??0);
        $nextFollowup=trim((string)($input['next_followup_date']??''));
        $payload=[
            'nama_sekolah'=>mb_substr(trim((string)($input['nama_sekolah']??'')),0,160),
            'jenjang'=>mb_substr(trim((string)($input['jenjang']??'')),0,40),
            'jumlah_siswa'=>$studentCount,
            'student_count'=>$studentCount,
            'kabupaten_kota'=>mb_substr(trim((string)($input['kabupaten_kota']??'')),0,120),
            'nama_pic'=>mb_substr(trim((string)($input['nama_pic']??'')),0,120),
            'jabatan'=>mb_substr(trim((string)($input['jabatan']??'')),0,80),
            'no_wa'=>mb_substr(trim((string)($input['no_wa']??'')),0,30),
            'kebutuhan_utama'=>mb_substr(trim((string)($input['kebutuhan_utama']??'')),0,120),
            'paket_minat'=>mb_substr(trim((string)($input['paket_minat']??'')),0,80),
            'status'=>$status,
            'catatan'=>mb_substr(trim((string)($input['catatan']??'')),0,4000),
            'address'=>trim((string)($input['address']??'')),
            'attention_to'=>mb_substr(trim((string)($input['attention_to']??'')),0,150),
            'cc_to'=>mb_substr(trim((string)($input['cc_to']??'')),0,150),
            'region_zone'=>mb_substr(trim((string)($input['region_zone']??'')),0,80),
            'next_followup_date'=>$nextFollowup!==''?date('Y-m-d',strtotime($nextFollowup)):null,
            'win_win_notes'=>trim((string)($input['win_win_notes']??'')),
            'lost_reason'=>mb_substr(trim((string)($input['lost_reason']??'')),0,190),
        ];
        $packageIdentifier=trim((string)($input['package_id']??''));
        if($packageIdentifier===''||$packageIdentifier==='0')$packageIdentifier=$payload['paket_minat'];
        if($packageIdentifier!==''){
            $package=$this->packageByCodeOrId($packageIdentifier,true);
            if(!$package)throw new RuntimeException('Paket minat tidak ditemukan atau sedang nonaktif.');
            $payload['paket_minat']=$package['package_code'];
        }
        if($payload['nama_sekolah']==='')throw new RuntimeException('Nama sekolah wajib diisi.');
        $id=(int)($input['id']??0);
        if($id>0)$this->master->where('id',$id)->update('saas_leads',$payload);else{$this->master->insert('saas_leads',$payload);$id=(int)$this->master->insert_id();}
        $this->audit($actor,'crm_lead_save','lead',(string)$id,'',['status'=>$status]);
        return['id'=>$id,'status'=>$status];
    }

    public function leadDetail(object $actor,int $leadId): array
    {
        $this->assertRole($actor,['owner','staff_ops']);
        $lead=$this->master->get_where('saas_leads',['id'=>$leadId])->row();
        if(!$lead)throw new RuntimeException('Lead tidak ditemukan.');
        return[
            'lead'=>$lead,
            'contacts'=>$this->master->get_where('saas_crm_contacts',['lead_id'=>$leadId])->result(),
            'timeline'=>$this->master->order_by('id','DESC')->get_where('saas_crm_timeline',['lead_id'=>$leadId])->result(),
            'documents'=>$this->master->get_where('saas_crm_documents',['lead_id'=>$leadId])->row(),
        ];
    }

    public function saveLeadFollowup(object $actor,array $input): array
    {
        $this->assertRole($actor,['owner','staff_ops']);
        $leadId=(int)($input['lead_id']??0);if(!$leadId)throw new RuntimeException('Lead wajib dipilih.');
        $this->master->insert('saas_crm_timeline',['lead_id'=>$leadId,'actor_id'=>(int)$actor->id,'event'=>mb_substr(trim((string)($input['event']??'follow_up')),0,80),'note'=>mb_substr(trim((string)($input['note']??'')),0,4000),'next_followup'=>($input['next_followup']??null)?date('Y-m-d H:i:s',strtotime((string)$input['next_followup'])):null]);
        $this->audit($actor,'crm_followup','lead',(string)$leadId,'');
        return['id'=>(int)$this->master->insert_id()];
    }

    public function partners(object $actor): array
    {
        $this->assertRole($actor,['owner','accounting']);
        return $this->master->order_by('id','DESC')->get('saas_partners')->result();
    }

    public function savePartner(object $actor,array $input): array
    {
        $this->assertRole($actor,['owner','accounting']);
        $id=(int)($input['id']??0);
        $existing=$id>0?$this->master->get_where('saas_partners',['id'=>$id])->row():null;
        if($id>0&&!$existing)throw new RuntimeException('Mitra tidak ditemukan.');
        $code=strtoupper(preg_replace('/[^A-Za-z0-9]/','-',trim((string)($input['code']??($existing->code??'')))));
        $type=strtolower(trim((string)($input['partner_type']??($existing->partner_type??'referral'))));
        if(!in_array($type,['referral','implementator','association'],true))throw new RuntimeException('Tipe mitra tidak valid.');
        $setupRate=(float)($input['setup_rate']??$input['setup_split_percent']??$existing->setup_rate??$existing->setup_split_percent??0);
        $recurringRate=(float)($input['recurring_rate']??$input['recurring_percent']??$existing->recurring_rate??$existing->recurring_percent??0);
        if($setupRate<0||$setupRate>100||$recurringRate<0||$recurringRate>100)throw new RuntimeException('Persentase komisi harus antara 0 dan 100.');
        $tierRates=$this->normalizeTierRates($input['tier_rates_json']??($existing->tier_rates_json??'{}'));
        $delay=(int)($input['payout_delay_days']??$existing->payout_delay_days??0);
        if($delay<0||$delay>3650)throw new RuntimeException('Jeda pencairan harus antara 0 dan 3650 hari.');
        $payoutMode=(string)($input['payout_mode']??$existing->payout_mode??'direct');
        if(!in_array($payoutMode,['direct','saved'],true))throw new RuntimeException('Mode dompet mitra tidak valid.');
        $savingGoal=mb_substr(trim((string)($input['saving_goal_label']??$existing->saving_goal_label??'')),0,120);
        if($payoutMode==='saved'&&$savingGoal==='')throw new RuntimeException('Label target tabungan wajib diisi untuk mode Ditabung.');
        $hasVerificationCol=$this->master->field_exists('verification_status','saas_partners');
        $explicitStatus=array_key_exists('verification_status',$input)?strtolower(trim((string)$input['verification_status'])):null;
        if($explicitStatus!==null&&!in_array($explicitStatus,['pending_verification','approved','rejected'],true)){
            throw new RuntimeException('Status verifikasi mitra tidak valid.');
        }
        if($explicitStatus!==null){
            $active=array_key_exists('active',$input)?(!empty($input['active'])?1:0):($explicitStatus==='approved'?1:0);
            $verificationStatus=$explicitStatus;
        }else{
            $active=array_key_exists('active',$input)?(!empty($input['active'])?1:0):((int)($existing->active??1));
            $verificationStatus=$active===1?'approved':(string)($existing->verification_status??'approved');
        }
        $name=mb_substr(trim((string)($input['nama']??($existing->nama??''))),0,160);
        $payload=[
            'code'=>$code,
            'nama'=>$name,
            'partner_type'=>$type,
            'contact_name'=>mb_substr(trim((string)($input['contact_name']??($existing->contact_name??''))),0,120),
            'no_wa'=>mb_substr(trim((string)($input['no_wa']??($existing->no_wa??''))),0,30),
            'setup_split_percent'=>$setupRate,
            'recurring_percent'=>$recurringRate,
            'setup_rate'=>$setupRate,
            'recurring_rate'=>$recurringRate,
            'tier_rates_json'=>$tierRates,
            'payout_delay_days'=>$delay,
            'payout_mode'=>$payoutMode,
            'saving_goal_label'=>$savingGoal?:null,
            'active'=>$active,
        ];
        if($hasVerificationCol)$payload['verification_status']=$verificationStatus;
        if($code===''||$name==='')throw new RuntimeException('Kode dan nama mitra wajib diisi.');
        if($id>0)$this->master->where('id',$id)->update('saas_partners',$payload);else{$this->master->insert('saas_partners',$payload);$id=(int)$this->master->insert_id();}
        $this->audit($actor,'partner_save','partner',(string)$id,'',['active'=>$active,'verification_status'=>$verificationStatus]);
        return['id'=>$id,'active'=>$active,'verification_status'=>$verificationStatus];
    }

    protected function normalizeTierRates($value): string
    {
        $rates=is_array($value)?$value:json_decode((string)$value,true);
        if(!is_array($rates))throw new RuntimeException('Tarif per jenjang harus berupa JSON object yang valid.');
        $normalized=[];
        foreach($rates as$tier=>$rate){
            $tier=strtolower((string)$tier);
            if(!preg_match('/^[a-z0-9][a-z0-9_-]*$/',$tier))throw new RuntimeException('Kunci tarif harus berupa kode paket atau jenjang yang valid.');
            if(is_array($rate)){
                $entry=[];
                foreach(['setup_rate','recurring_rate']as$key){
                    if(!array_key_exists($key,$rate))continue;
                    if(!is_numeric($rate[$key])||(float)$rate[$key]<0||(float)$rate[$key]>100)throw new RuntimeException('Tarif jenjang harus antara 0 dan 100.');
                    $entry[$key]=round((float)$rate[$key],2);
                }
                if(!$entry)throw new RuntimeException('Tarif jenjang harus memiliki setup_rate atau recurring_rate.');
                $normalized[$tier]=$entry;
            }else{
                if(!is_numeric($rate)||(float)$rate<0||(float)$rate>100)throw new RuntimeException('Tarif jenjang harus antara 0 dan 100.');
                $normalized[$tier]=round((float)$rate,2);
            }
        }
        return json_encode($normalized,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
    }

    public function helpdesk(object $actor,int $limit=100): array
    {
        $this->assertRole($actor,['owner','staff_ops']);
        $level=$this->ci->input->get('level');
        $tenantId=(int)$this->ci->input->get('tenant_id');
        $school=trim((string)$this->ci->input->get('school'));
        $q=$this->master->select('t.*, COALESCE(NULLIF(t.nama_sekolah, \'\'), s.nama_sekolah) AS display_school, s.kode_tenant')
            ->from('saas_helpdesk_tickets t')
            ->join('saas_tenants s','s.id = t.tenant_id','left');
        if($level!==null)$q->where('t.level',(int)$level);
        if($tenantId>0)$q->where('t.tenant_id',$tenantId);
        if($school!==''){
            $q->group_start()->like('s.nama_sekolah',$school)->or_like('t.nama_sekolah',$school)->or_like('s.kode_tenant',$school)->group_end();
        }
        return $q->order_by('t.id','DESC')->limit(max(1,min(500,$limit)))->get()->result();
    }

    public function tenantHelpdeskTickets(int $tenantId,int $limit=100): array
    {
        if($tenantId<=0)throw new RuntimeException('Konteks tenant tidak tersedia.');
        return $this->master->where('tenant_id',$tenantId)->order_by('id','DESC')
            ->limit(max(1,min(200,$limit)))->get('saas_helpdesk_tickets')->result();
    }

    public function tenantHelpdeskMessages(int $tenantId,int $ticketId): array
    {
        if($tenantId<=0||$ticketId<=0)throw new RuntimeException('Tiket support tidak valid.');
        $ticket=$this->master->get_where('saas_helpdesk_tickets',['id'=>$ticketId,'tenant_id'=>$tenantId])->row();
        if(!$ticket)throw new RuntimeException('Tiket support tidak ditemukan.');
        return $this->master->where('ticket_id',$ticketId)->order_by('id','ASC')->get('saas_helpdesk_messages')->result();
    }

    public function sendTenantHelpdeskMessage(int $tenantId,int $ticketId,string $senderName,string $message): array
    {
        if($tenantId<=0||$ticketId<=0)throw new RuntimeException('Tiket support tidak valid.');
        $ticket=$this->master->get_where('saas_helpdesk_tickets',['id'=>$ticketId,'tenant_id'=>$tenantId])->row();
        if(!$ticket)throw new RuntimeException('Tiket support tidak ditemukan.');
        $message=mb_substr(trim($message),0,8000);
        if($message==='')throw new RuntimeException('Pesan tidak boleh kosong.');
        if(!$this->master->insert('saas_helpdesk_messages',[
            'ticket_id'=>$ticketId,
            'sender_type'=>'school',
            'sender_name'=>mb_substr(trim($senderName)?:'Admin/Operator Sekolah',0,120),
            'message'=>$message,
        ]))throw new RuntimeException('Pesan sekolah gagal dikirim.');
        return['id'=>(int)$this->master->insert_id(),'ticket_id'=>$ticketId];
    }

    public function helpdeskMessages(object $actor,int $ticketId): array
    {
        $this->assertRole($actor,['owner','staff_ops']);
        if($ticketId<=0||!$this->master->get_where('saas_helpdesk_tickets',['id'=>$ticketId])->row())throw new RuntimeException('Tiket helpdesk tidak ditemukan.');
        return $this->master->where('ticket_id',$ticketId)->order_by('id','ASC')->get('saas_helpdesk_messages')->result();
    }

    public function sendSupportMessage(object $actor,int $ticketId,string $message): array
    {
        $this->assertRole($actor,['owner','staff_ops']);
        if($ticketId<=0||!$this->master->get_where('saas_helpdesk_tickets',['id'=>$ticketId])->row())throw new RuntimeException('Tiket helpdesk tidak ditemukan.');
        $message=mb_substr(trim($message),0,8000);
        if($message==='')throw new RuntimeException('Pesan tidak boleh kosong.');
        if(!$this->master->insert('saas_helpdesk_messages',[
            'ticket_id'=>$ticketId,
            'sender_type'=>'support',
            'sender_name'=>mb_substr(trim((string)$actor->nama),0,120),
            'message'=>$message,
        ]))throw new RuntimeException('Balasan Support gagal dikirim.');
        $id=(int)$this->master->insert_id();
        $this->audit($actor,'helpdesk_message_send','ticket',(string)$ticketId,'',['message_id'=>$id]);
        return['id'=>$id,'ticket_id'=>$ticketId];
    }

    public function saveTicket(object $actor,array $input): array
    {
        $this->assertRole($actor,['owner','staff_ops']);
        $id=(int)($input['id']??0);
        if($id>0){
            $ticket=$this->master->get_where('saas_helpdesk_tickets',['id'=>$id])->row();
            if(!$ticket)throw new RuntimeException('Tiket helpdesk tidak ditemukan.');
            $status=(string)($input['status']??'');
            $next=['open'=>'in_progress','in_progress'=>'resolved'];
            if(!isset($next[(string)$ticket->status])||$next[(string)$ticket->status]!==$status)throw new RuntimeException('Perubahan status tiket tidak valid.');
            $payload=['status'=>$status];
            if($status==='resolved')$payload['resolved_at']=date('Y-m-d H:i:s');
            $this->master->where('id',$id)->update('saas_helpdesk_tickets',$payload);
            if($this->master->affected_rows()!==1)throw new RuntimeException('Status tiket berubah; muat ulang sebelum memperbarui.');
            $this->audit($actor,'helpdesk_ticket_status','ticket',(string)$id,'',['status'=>$status]);
            return['id'=>$id,'status'=>$status];
        }
        $level=(int)($input['level']??1);if(!in_array($level,[1,2,3],true))throw new RuntimeException('Level SLA 1-3 wajib dipilih.');
        $sla=[1=>60,2=>240,3=>15][$level];
        $payload=['tenant_id'=>(int)($input['tenant_id']??0)?:null,'requester_name'=>mb_substr(trim((string)($input['requester_name']??'')),0,120),'subject'=>mb_substr(trim((string)($input['subject']??'')),0,255),'description'=>mb_substr(trim((string)($input['description']??'')),0,8000),'level'=>$level,'sla_minutes'=>$sla,'priority'=>in_array(($input['priority']??'normal'),['low','normal','high','critical'],true)?$input['priority']:'normal','status'=>'open'];
        if($payload['subject']==='')throw new RuntimeException('Subjek tiket wajib diisi.');
        $this->master->insert('saas_helpdesk_tickets',$payload);$id=(int)$this->master->insert_id();
        $this->audit($actor,'helpdesk_ticket_create','ticket',(string)$id,'');
        return['id'=>$id,'sla_minutes'=>$sla];
    }

    public function createTenantTicket(int $tenantId,string $school,string $jenjang,string $requester,array $input): array
    {
        if($tenantId<=0)throw new RuntimeException('Konteks tenant tidak tersedia.');
        $tenant=$this->master->get_where('saas_tenants',['id'=>$tenantId])->row();
        if(!$tenant)throw new RuntimeException('Tenant sekolah tidak ditemukan.');
        $subject=mb_substr(trim((string)($input['subject']??'')),0,255);
        $description=mb_substr(trim((string)($input['description']??'')),0,8000);
        $level=(int)($input['level']??1);
        if($subject==='')throw new RuntimeException('Subjek tiket wajib diisi.');
        if(!in_array($level,[1,2,3],true))throw new RuntimeException('Level SLA 1-3 wajib dipilih.');
        $sla=[1=>60,2=>240,3=>15][$level];
        $payload=[
            'tenant_id'=>$tenantId,
            'nama_sekolah'=>mb_substr(trim($school)?:((string)$tenant->nama_sekolah),0,160),
            'jenjang'=>mb_substr(trim($jenjang),0,40),
            'requester_name'=>mb_substr(trim($requester),0,120),
            'subject'=>$subject,
            'description'=>$description,
            'level'=>$level,
            'sla_minutes'=>$sla,
            'priority'=>[1=>'normal',2=>'high',3=>'critical'][$level],
            'status'=>'open',
        ];
        $this->master->trans_begin();
        if(!$this->master->insert('saas_helpdesk_tickets',$payload)){
            $this->master->trans_rollback();
            throw new RuntimeException('Tiket Support IT gagal dibuat.');
        }
        $id=(int)$this->master->insert_id();
        if(!$this->master->insert('saas_helpdesk_messages',[
            'ticket_id'=>$id,
            'sender_type'=>'school',
            'sender_name'=>mb_substr(trim($requester)?:'Admin/Operator Sekolah',0,120),
            'message'=>mb_substr(trim($description)?:$subject,0,8000),
        ])||!$this->master->trans_status()){
            $this->master->trans_rollback();
            throw new RuntimeException('Percakapan Support IT gagal disimpan.');
        }
        $this->master->trans_commit();
        $this->audit(null,'helpdesk_ticket_create','ticket',(string)$id,'',['tenant_id'=>$tenantId,'level'=>$level]);
        return['id'=>$id,'sla_minutes'=>$sla,'status'=>'open'];
    }

    public function commissions(object $actor,int $limit=200): array
    {
        $this->assertRole($actor,['owner','accounting']);
        return $this->master
            ->select('c.*, t.nama_sekolah, t.kode_tenant, p.nama AS partner_name, p.partner_type, p.code AS referral_code, i.paid_at AS invoice_paid_at')
            ->from('saas_partner_commissions c')
            ->join('saas_tenants t','t.id = c.tenant_id','left')
            ->join('saas_partners p','p.id = c.partner_id','inner')
            ->join('saas_invoices_b2b i','i.id = c.invoice_id','left')
            ->order_by('c.id','DESC')
            ->limit(max(1,min(500,$limit)))
            ->get()->result();
    }

    public function commissionDashboard(object $actor): array
    {
        $this->assertRole($actor,['owner','accounting']);
        $wallets=$this->master->query("
            SELECT p.id AS partner_id,p.nama,p.code,p.partner_type,p.payout_mode,p.saving_goal_label,p.payout_delay_days,
                COUNT(DISTINCT CASE WHEN c.status <> 'cancelled' THEN c.tenant_id END) AS school_count,
                COALESCE(SUM(CASE WHEN c.status = 'saved_balance' THEN GREATEST(c.commission_amount - c.paid_out_amount,0) ELSE 0 END),0) AS saved_balance,
                COALESCE(SUM(CASE WHEN c.status = 'ready_to_payout' THEN GREATEST(c.commission_amount - c.paid_out_amount,0) ELSE 0 END),0) AS ready_balance,
                COALESCE(SUM(CASE WHEN c.status = 'waiting_clearance' THEN GREATEST(c.commission_amount - c.paid_out_amount,0) ELSE 0 END),0) AS waiting_balance,
                COALESCE(SUM(COALESCE(c.paid_out_amount,0)),0) AS paid_total
            FROM saas_partners p
            LEFT JOIN saas_partner_commissions c ON c.partner_id = p.id
            GROUP BY p.id,p.nama,p.code,p.partner_type,p.payout_mode,p.saving_goal_label,p.payout_delay_days
            ORDER BY p.id DESC
        ")->result();
        return ['items'=>$this->commissions($actor),'wallets'=>$wallets];
    }

    public function impersonate(object $actor,int $tenantId,string $reason): array
    {
        $this->assertRole($actor,['owner']);
        $reason=trim($reason);
        if($reason==='')throw new RuntimeException('Alasan impersonate wajib dicatat.');
        if($tenantId<=0)throw new RuntimeException('Tenant tidak valid.');
        $tenant=null;
        foreach($this->tenantsWithPrimaryDomain()as$candidate)if((int)$candidate->id===$tenantId){$tenant=$candidate;break;}
        if(!$tenant)throw new RuntimeException('Tenant tidak ditemukan.');
        $dbName=(string)$tenant->db_name;
        if(!preg_match('/^[A-Za-z0-9_]+$/',$dbName))throw new RuntimeException('Nama database tenant tidak valid.');
        $domain=(string)($tenant->primary_domain??'');
        $parsed=parse_url(stripos($domain,'://')===false?'https://'.$domain:$domain);
        $host=strtolower((string)($parsed['host']??''));
        if($host===''||(!filter_var($host,FILTER_VALIDATE_IP)&&!preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i',$host))){
            throw new RuntimeException('Domain utama tenant tidak valid untuk handoff.');
        }

        $issuedAt=time();
        $expiresAt=$issuedAt+1800;
        $jti=bin2hex(random_bytes(16));
        $payload=[
            'tenant_id'=>$tenantId,
            'db_name'=>$dbName,
            'owner_id'=>(int)$actor->id,
            'jti'=>$jti,
            'iat'=>$issuedAt,
            'exp'=>$expiresAt,
        ];
        $encoded=rtrim(strtr(base64_encode(json_encode($payload,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)),'+/','-_'),'=');
        $signature=rtrim(strtr(base64_encode(hash_hmac('sha256',$encoded,$this->impersonationHmacKey($dbName),true)),'+/','-_'),'=');
        $token=$encoded.'.'.$signature;
        if(!$this->master->insert('saas_impersonation_handoffs',[
            'token_hash'=>hash('sha256',$token),
            'tenant_id'=>$tenantId,
            'db_name'=>$dbName,
            'owner_id'=>(int)$actor->id,
            'expires_at'=>date('Y-m-d H:i:s',$expiresAt),
        ]))throw new RuntimeException('Token handoff gagal disimpan.');
        $this->audit($actor,'impersonate_tenant','tenant',(string)$tenantId,$reason,['kode_tenant'=>$tenant->kode_tenant,'db_name'=>$dbName,'jti_hash'=>hash('sha256',$jti),'expires_at'=>date('Y-m-d H:i:s',$expiresAt)]);
        return[
            'tenant_id'=>$tenantId,
            'kode_tenant'=>$tenant->kode_tenant,
            'expires_at'=>date('Y-m-d H:i:s',$expiresAt),
            'handoff_url'=>'https://'.$host.'/api/v1/impersonate/consume?token='.rawurlencode($token),
        ];
    }

    public function impersonationHmacKey(?string $dbName=null): string
    {
        $secret=defined('NOS_IMPERSONATION_HMAC_SECRET')&&NOS_IMPERSONATION_HMAC_SECRET!==''
            ?(string)NOS_IMPERSONATION_HMAC_SECRET
            :(string)getenv('NOS_IMPERSONATION_HMAC_SECRET');
        $secret=trim($secret);
        if(strlen($secret)<32)throw new RuntimeException('Kunci HMAC impersonasi (NOS_IMPERSONATION_HMAC_SECRET) minimal 32 karakter dan belum dikonfigurasi.');
        $context='saas-owner-impersonation-v1'.($dbName!==null&&$dbName!==''?'|'.$dbName:'');
        return hash_hmac('sha256',$context,$secret,true);
    }

    public function migrationRun(object $actor,array $input): array
    {
        $this->assertRole($actor,['owner']);
        $reason=trim((string)($input['reason']??''));if($reason==='')throw new RuntimeException('Alasan migration runner wajib dicatat.');
        $tenantId=(int)($input['tenant_id']??0);$tenants=$tenantId?[$this->master->get_where('saas_tenants',['id'=>$tenantId])->row()]:$this->master->get('saas_tenants')->result();
        $report=[];
        foreach(array_filter($tenants)as$t){
            $dbName=(string)$t->db_name;if(!preg_match('/^[a-zA-Z0-9_]+$/',$dbName))continue;
            $checks=['saasowner_batch17_marker'=>"CREATE TABLE IF NOT EXISTS `{$dbName}`.`saasowner_batch17_marker` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,`checked_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(id)) ENGINE=InnoDB"];
            $status=[];
            foreach($checks as$name=>$sql){try{$this->master->query($sql);$status[$name]='ok';}catch(Throwable$e){$status[$name]='failed';}}
            $report[]=['tenant_id'=>(int)$t->id,'kode_tenant'=>$t->kode_tenant,'tables'=>$status];
        }
        $this->audit($actor,'schema_migration_run','tenant',$tenantId?(string)$tenantId:'all',$reason,['report_count'=>count($report)]);
        return['report'=>$report];
    }

    public function impactReport(object $actor,int $tenantId): array
    {
        $this->assertRole($actor,['owner','staff_ops']);
        $tenant=$this->master->get_where('saas_tenants',['id'=>$tenantId])->row();
        if(!$tenant)throw new RuntimeException('Tenant tidak ditemukan.');
        $dbName=(string)$tenant->db_name;if(!preg_match('/^[a-zA-Z0-9_]+$/',$dbName))throw new RuntimeException('Nama database tenant tidak valid.');
        $stat=function(string$sql)use($dbName){try{$row=$this->master->query(str_replace('{db}',$dbName,$sql))->row();return $row?(array)$row:[];}catch(Throwable$e){return[];}};
        $presensi=$stat("SELECT COUNT(*) cnt FROM `{db}`.presensi_gerbang");
        $wa=$stat("SELECT COUNT(*) cnt FROM `{db}`.wa_outbox");
        $materi=$stat("SELECT COUNT(*) cnt FROM `{db}`.kelas_materi");
        $soal=$stat("SELECT COUNT(*) cnt FROM `{db}`.cbt_soal");
        $ujian=$stat("SELECT COUNT(*) cnt FROM `{db}`.cbt_durasi_siswa WHERE status=2");
        $report=['tenant_id'=>$tenantId,'kode_tenant'=>$tenant->kode_tenant,'nama_sekolah'=>$tenant->nama_sekolah,'period'=>'12 bulan','presensi_tercatat'=>(int)($presensi['cnt']??0),'wa_terkirim'=>(int)($wa['cnt']??0),'materi_dibuat'=>(int)($materi['cnt']??0),'soal_cbT'=>(int)($soal['cnt']??0),'ujian_selesai'=>(int)($ujian['cnt']??0),'generated_at'=>date('Y-m-d H:i:s')];
        $this->audit($actor,'impact_report','tenant',(string)$tenantId,'');
        return $report;
    }

    public function suspendLifecycle(object $actor,int $tenantId,string $action): array
    {
        $this->assertRole($actor,['owner']);
        $tenant=$this->master->get_where('saas_tenants',['id'=>$tenantId])->row();
        if(!$tenant)throw new RuntimeException('Tenant tidak ditemukan.');
        $allowed=['grace_warning'=>'grace_warning','soft_readonly'=>'soft_readonly','suspended'=>'suspended','active'=>'active','terminate'=>'expired','expired'=>'expired'];
        if(!isset($allowed[$action]))throw new RuntimeException('Aksi suspend tidak valid.');
        $archive=null;
        if(in_array($action,['terminate','expired'],true)){
            $this->ci->load->library('Maintenance_automation_service',null,'maintenance_auto');
            if(isset($this->ci->maintenance_auto)){
                $archive=$this->ci->maintenance_auto->exportArchive($actor,$tenantId);
            }
        }
        $this->master->where('id',$tenantId)->update('saas_tenants',['status'=>$allowed[$action]]);
        $this->audit($actor,'tenant_suspend_lifecycle','tenant',(string)$tenantId,'',['stage'=>$action,'archive'=>$archive['path']??null]);
        return['tenant_id'=>$tenantId,'stage'=>$action,'status'=>$allowed[$action],'archive'=>$archive];
    }

    protected function ensureCompanyKnowledgeSchema(): void
    {
        if(!$this->master->query("CREATE TABLE IF NOT EXISTS saas_company_knowledge (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            slug VARCHAR(120) NOT NULL,
            category ENUM('culture','saas_playbook','sales_crm','tech_support','sop_ops','finance_tax','legal_governance') NOT NULL DEFAULT 'culture',
            title VARCHAR(200) NOT NULL,
            content MEDIUMTEXT NOT NULL,
            allowed_roles VARCHAR(120) NOT NULL DEFAULT 'owner,accounting,staff_ops',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_company_knowledge_slug(slug),
            KEY idx_company_knowledge_cat_active(category,is_active)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")){
            throw new RuntimeException('Tabel pengetahuan perusahaan gagal dibuat.');
        }

        if((int)$this->master->count_all('saas_company_knowledge')===0){
            $seeds=[
                [
                    'slug'=>'budaya-prinsip-inti-nos',
                    'category'=>'culture',
                    'title'=>'Budaya & Prinsip Inti Nalarist OS',
                    'allowed_roles'=>'owner,accounting,staff_ops',
                    'content'=>"1. 100% Dinamis / Tanpa Hardcode: Seluruh paket, kapasitas siswa, kuota AI, komisi mitra, dan aturan perusahaan wajib membaca database master.\n2. Pendampingan On-the-Spot 3 Hari (32 JP): Implementasi di sekolah bukan sekadar serah akun, melainkan transfer keahlian terukur hingga UAT 20 modul ditandatangani.\n3. Single Billing & Etika Anti-Markup BOS: Seluruh penagihan melalui faktur resmi Nalarist OS; dilarang keras markup fiktif anggaran BOS/BOP.\n4. Kepatuhan UU PDP No. 27/2022 & Zero Lock-In: Data sekolah sepenuhnya milik sekolah dengan jaminan ekspor data terbuka selama 30 hari.",
                ],
                [
                    'slug'=>'saas-edtech-growth-playbook',
                    'category'=>'saas_playbook',
                    'title'=>'World-Class B2B SaaS & EdTech Growth Playbook',
                    'allowed_roles'=>'owner,accounting,staff_ops',
                    'content'=>"1. Pisahkan MRR/ARR (pendapatan langganan berulang) dari Cash Collected (setup fee + langganan + top-up AI).\n2. Dorong Net Revenue Retention (NRR) melalui adopsi Studio AI Guru dan Top-Up Kredit AI non-ekspirasi.\n3. Strategi Land-and-Expand: Mulai dari 1 sekolah unggulan di Yayasan, MKKS, JSIT, atau Ma'arif, jadikan studi kasus terukur (Rapor Dampak 1 Tahun), lalu ekspansi ke jaringan sekolah lainnya.\n4. Pantau Early-Warning Churn (>14 hari tanpa aktivitas) dengan proaktif outreach sebelum masa perpanjangan.",
                ],
                [
                    'slug'=>'sales-crm-keberatan-kepsek',
                    'category'=>'sales_crm',
                    'title'=>'Playbook Sales, CRM & Penanganan Keberatan Kepala Sekolah',
                    'allowed_roles'=>'owner,staff_ops',
                    'content'=>"1. Keberatan 'Guru senior sulit beradaptasi': Tekankan pelatihan tatap muka 3 hari (32 JP) dan Asisten AI Spesialis Jabatan Guru yang membantu RPP/modul ajar.\n2. Keberatan 'Migrasi data dari Excel/Dapodik ribet': Tunjukkan Smart Import 5 Menit Dapodik/EMIS yang langsung membentuk rombel, akun siswa, dan penugasan guru.\n3. Keberatan 'Anggaran BOS terbatas': Gunakan simulasi paket dinamis sesuai kapasitas siswa nyata dan mekanisme Single Billing transparan.\n4. Follow-Up WhatsApp: Selalu singkat, sopan, sebutkan nama sekolah/kepala sekolah, tawarkan jadwal demo 20 menit atau uji coba Sekolah Impian.",
                ],
                [
                    'slug'=>'sop-tech-support-onboarding-3hari',
                    'category'=>'tech_support',
                    'title'=>'SOP Technical Support, SLA 3-Level & Persiapan Onboarding 3 Hari',
                    'allowed_roles'=>'owner,staff_ops',
                    'content'=>"1. SLA 3-Level: Level 3 Kritis (server/CBT berhenti) maks 15 menit; Level 1 Umum maks 1 jam; Level 2 Konfigurasi maks 4 jam.\n2. Presensi Gerbang QR & WA Bridge: Pastikan kartu siswa memiliki token QR aktif, cek status koneksi WA Bridge, dan verifikasi jadwal cutoff.\n3. Ujian CBT: Wajib lakukan Pre-Generate paket soal minimal H-1 dan uji coba 10 akun sebelum pelaksanaan massal.\n4. Persiapan Onboarding H-2: Backup awal, uji file Dapodik/EMIS, siapkan akun multi-jabatan guru, dan cetak Checklist UAT 20 Modul.",
                ],
                [
                    'slug'=>'pedoman-keuangan-kasbon-komisi-pajak',
                    'category'=>'finance_tax',
                    'title'=>'Pedoman Keuangan Perusahaan, Kasbon/LPJ, Komisi Mitra & Pajak UMKM 0,5%',
                    'allowed_roles'=>'owner,accounting',
                    'content'=>"1. Penagihan Invoice B2B: Kirim pengingat sopan H-7, H-1, dan H+3 jatuh tempo dengan rincian nomor invoice dan rekening resmi.\n2. Komisi Mitra: Hanya berstatus ready_to_payout atau saved_balance setelah invoice sekolah induk berstatus paid dan melewati payout_delay_days.\n3. Kasbon & LPJ Dinas H+2: Staff wajib mengunggah LPJ dan bukti struk maksimal H+2 setelah dinas; selisih diselesaikan via refund atau reimburse.\n4. Estimasi Pajak PPh Final UMKM 0,5%: Dihitung dari peredaran bruto bulanan sebagai estimasi pencadangan kas pajak internal.",
                ],
            ];
            foreach($seeds as $seed){
                $this->master->insert('saas_company_knowledge',$seed);
            }
        }
    }

    public function listCompanyKnowledge(string $role): array
    {
        $role=strtolower(trim($role));
        $rows=$this->master->order_by('id','ASC')->get('saas_company_knowledge')->result_array();
        if($role==='owner'){
            return $rows;
        }
        $filtered=[];
        foreach($rows as $row){
            if((int)($row['is_active']??0)!==1)continue;
            $allowed=array_filter(array_map('trim',explode(',',strtolower((string)($row['allowed_roles']??'')))));
            if(in_array($role,$allowed,true))$filtered[]=$row;
        }
        return $filtered;
    }

    public function saveCompanyKnowledge(array $payload,array $actor): array
    {
        $this->assertRole((object)$actor,['owner']);
        $id=(int)($payload['id']??0);
        $existing=$id>0?$this->master->get_where('saas_company_knowledge',['id'=>$id])->row_array():null;
        if($id>0&&!$existing)throw new RuntimeException('Artikel pengetahuan perusahaan tidak ditemukan.');

        $title=mb_substr(trim((string)($payload['title']??($existing['title']??''))),0,200);
        $content=trim((string)($payload['content']??($existing['content']??'')));
        if($title===''||$content==='')throw new RuntimeException('Judul dan isi pengetahuan wajib diisi.');

        $allowedCategories=['culture','saas_playbook','sales_crm','tech_support','sop_ops','finance_tax','legal_governance'];
        $category=strtolower(trim((string)($payload['category']??($existing['category']??'culture'))));
        if(!in_array($category,$allowedCategories,true))throw new RuntimeException('Kategori pengetahuan tidak valid.');

        $rawSlug=trim((string)($payload['slug']??($existing['slug']??'')));
        if($rawSlug==='')$rawSlug=$title;
        $slug=strtolower(trim((string)preg_replace('/[^a-z0-9]+/i','-',$rawSlug),'-'));
        if($slug==='')$slug='knowledge-'.bin2hex(random_bytes(3));
        $slug=mb_substr($slug,0,120);

        $sameSlug=$this->master->get_where('saas_company_knowledge',['slug'=>$slug])->row();
        if($sameSlug&&(int)$sameSlug->id!==$id){
            $slug=mb_substr($slug,0,108).'-'.bin2hex(random_bytes(2));
        }

        $rolesInput=$payload['allowed_roles']??($existing['allowed_roles']??'owner,accounting,staff_ops');
        $rolesArr=is_array($rolesInput)?$rolesInput:explode(',',(string)$rolesInput);
        $validRoles=[];
        foreach($rolesArr as $r){
            $r=strtolower(trim((string)$r));
            if(in_array($r,['owner','accounting','staff_ops'],true)&&!in_array($r,$validRoles,true))$validRoles[]=$r;
        }
        if(!in_array('owner',$validRoles,true))array_unshift($validRoles,'owner');
        $allowedRoles=implode(',',$validRoles);

        $isActive=array_key_exists('is_active',$payload)?$this->packageBoolean($payload['is_active']):(int)($existing['is_active']??1);
        $data=[
            'slug'=>$slug,
            'category'=>$category,
            'title'=>$title,
            'content'=>$content,
            'allowed_roles'=>$allowedRoles,
            'is_active'=>$isActive,
            'updated_by'=>(int)($actor['id']??0)?:null,
        ];

        if($id>0){
            if(!$this->master->where('id',$id)->update('saas_company_knowledge',$data))throw new RuntimeException('Pengetahuan perusahaan gagal diperbarui.');
        }else{
            if(!$this->master->insert('saas_company_knowledge',$data))throw new RuntimeException('Pengetahuan perusahaan gagal disimpan.');
            $id=(int)$this->master->insert_id();
        }
        $this->audit((object)$actor,'company_knowledge_save','company_knowledge',(string)$id,'',['slug'=>$slug,'category'=>$category]);
        $row=$this->master->get_where('saas_company_knowledge',['id'=>$id])->row_array();
        return['id'=>$id,'item'=>$row];
    }

    public function askCompanyAiWorker(array $payload,array $actor): array
    {
        $actorObj=(object)$actor;
        $this->assertRole($actorObj,['owner','accounting','staff_ops']);
        $role=strtolower((string)$actorObj->role);

        $taskType=strtolower(trim((string)($payload['task_type']??'custom_chat')));
        $allowedTasks=['executive_advisor','crm_followup','helpdesk_reply','finance_collection','sop_coach','legal_drafter','custom_chat'];
        if(!in_array($taskType,$allowedTasks,true))$taskType='custom_chat';

        $prompt=trim((string)($payload['prompt']??''));
        if($prompt==='')throw new RuntimeException('Pertanyaan atau instruksi untuk AI Worker wajib diisi.');
        $contextType=strtolower(trim((string)($payload['context_type']??'')));
        $contextId=(int)($payload['context_id']??0);

        $knowledge=$this->listCompanyKnowledge($role);
        $packages=$this->listPackages(true);
        $catalogItems=$this->listQuotationCatalogItems(false);

        // Strict Zero-Trust 3-Role Context Isolation
        $isFinancialRequest=$taskType==='finance_collection'||$contextType==='invoice'||$this->isFinancialQuery($prompt);
        if($role==='staff_ops'&&$isFinancialRequest){
            $reply="Akses ditolak oleh kebijakan Zero-Trust Nalarist OS: Role staff_ops tidak memiliki otorisasi untuk mengakses data keuangan perusahaan (MRR, ARR, Cash Collected, Laba Rugi, Neraca, Payroll, atau Invoice). Silakan hubungi Owner atau Accounting untuk informasi keuangan.";
            $this->audit($actorObj,'company_ai_worker_ask','ai_worker',$taskType,'Zero-trust financial block',['role'=>$role,'blocked'=>true]);
            return[
                'reply'=>$reply,
                'task_type'=>$taskType,
                'role'=>$role,
                'source'=>'zero_trust_guard',
                'model'=>'policy-guard',
                'context_scope'=>'staff_ops_non_financial',
                'whatsapp_phone'=>'',
                'whatsapp_draft'=>'',
                'knowledge_used'=>[],
                'citations'=>[],
                'grounding_mode'=>'zero_trust_guard',
            ];
        }

        $contextRecord=null;
        $whatsappPhone='';
        $contextSummary=[];

        if($role==='staff_ops'||$role==='owner'){
            if($contextType==='lead'&&$contextId>0){
                $lead=$this->master->get_where('saas_leads',['id'=>$contextId])->row_array();
                if($lead){
                    $contextRecord=['type'=>'lead','data'=>$lead];
                    $whatsappPhone=$this->normalizeWhatsapp((string)($lead['no_wa']??''))??'';
                }
            }elseif($contextType==='ticket'&&$contextId>0){
                $ticket=$this->master->get_where('saas_helpdesk_tickets',['id'=>$contextId])->row_array();
                if($ticket)$contextRecord=['type'=>'ticket','data'=>$ticket];
            }
            $contextSummary['crm_total']=(int)$this->master->count_all('saas_leads');
            $contextSummary['helpdesk_open']=(int)$this->master->where_in('status',['open','in_progress'])->count_all_results('saas_helpdesk_tickets');
        }

        if($contextType==='tenant'&&$contextId>0){
            $tenant=$this->master->get_where('saas_tenants',['id'=>$contextId])->row_array();
            if($tenant){
                if($role==='staff_ops'){
                    $tenant=array_intersect_key($tenant,array_flip(['id','kode_tenant','nama_sekolah','jenjang','status']));
                }
                $contextRecord=['type'=>'tenant','data'=>$tenant];
            }
        }

        $accountingSummary=null;
        if(in_array($role,['owner','accounting'],true)&&isset($this->ci->saas_accounting)){
            try{
                $accountingSummary=$this->ci->saas_accounting->accountingSummary($actorObj);
            }catch(Throwable $e){
                $accountingSummary=null;
            }
        }
        if(in_array($role,['owner','accounting'],true)&&$contextType==='invoice'&&$contextId>0&&$this->master->table_exists('saas_invoices_b2b')){
            $inv=$this->master->get_where('saas_invoices_b2b',['id'=>$contextId])->row_array();
            if($inv)$contextRecord=['type'=>'invoice','data'=>$inv];
        }

        $knowledgeTitles=array_map(static fn($k)=>(string)$k['title'],$knowledge);
        $source='synthesizer';
        $model='nos-company-advisor-v1';
        $reply='';

        // Attempt live MantaAiClient only if central gateway is active and a real API key is configured
        if(is_file(APPPATH.'libraries/MantaAiClient.php')){
            try{
                $this->ci->load->library('Saas_ai_service',null,'saas_ai');
                $central=$this->ci->saas_ai->getCentralAiConfig();
                $centralDisabled=$central&&(int)$central->is_active===0;
                if(!$centralDisabled){
                    $this->ci->load->library('MantaAiClient',null,'manta_ai');
                    $cfg=$this->ci->manta_ai->getActiveConfig();
                    if((!MantaAiClient::isPlaceholderKey((string)($cfg['api_key']??''))||($cfg['provider']??'')==='custom')&&!empty($cfg['api_url'])){
                        $sysPrompt=$this->buildCompanyAiSystemPrompt($role,$knowledge,$packages,$catalogItems,$accountingSummary,$contextSummary,$contextRecord);
                        $aiRes=$this->ci->manta_ai->chat([
                            ['role'=>'system','content'=>$sysPrompt],
                            ['role'=>'user','content'=>"Tugas: {$taskType}\nInstruksi: {$prompt}"],
                        ],['skip_credit_reservation'=>true,'temperature'=>0.4,'max_tokens'=>1200,'timeout'=>25]);
                        if(!empty($aiRes['reply'])){
                            $reply=(string)$aiRes['reply'];
                            $source='manta_ai';
                            $model=(string)($aiRes['model']??$model);
                        }
                    }
                }
            }catch(Throwable $e){
                $reply='';
            }
        }

        if($reply===''){
            $reply=$this->synthesizeCompanyAiReply($role,$taskType,$prompt,$knowledge,$packages,$accountingSummary,$contextSummary,$contextRecord);
        }

        $citations=array_values(array_unique(array_merge(['Katalog Harga Resmi & Komponen Grup A/B/C'],$knowledgeTitles)));
        $waDraft=in_array($taskType,['crm_followup','finance_collection','helpdesk_reply'],true)?$reply:'';
        $this->audit($actorObj,'company_ai_worker_ask','ai_worker',$taskType,'',['role'=>$role,'source'=>$source,'context_type'=>$contextType,'context_id'=>$contextId]);

        return[
            'reply'=>$reply,
            'task_type'=>$taskType,
            'role'=>$role,
            'source'=>$source,
            'model'=>$model,
            'context_scope'=>$role==='staff_ops'?'staff_ops_non_financial':($role==='accounting'?'accounting_financial':'owner_full_executive'),
            'whatsapp_phone'=>$whatsappPhone,
            'whatsapp_draft'=>$waDraft,
            'knowledge_used'=>$knowledgeTitles,
            'citations'=>$citations,
            'grounding_mode'=>'verified_catalog_and_sop',
        ];
    }

    protected function isFinancialQuery(string $prompt): bool
    {
        return (bool)preg_match('/\b(mrr|arr|cash[\s_-]*collected|laba[\s_-]*rugi|profit[\s_-]*loss|neraca|balance[\s_-]*sheet|payroll|gaji|invoice|faktur|omzet|pendapatan|pajak|komisi)\b/i',$prompt);
    }

    protected function buildCompanyAiSystemPrompt(string $role,array $knowledge,array $packages,array $catalogItems,?array $accounting,array $summary,?array $record): string
    {
        $lines=["Anda adalah AI Advisor & Worker Internal Nalarist OS (peran pengguna: {$role}). Jawab dalam Bahasa Indonesia yang praktis, profesional, dan langsung bisa dieksekusi."];
        $lines[]="\n[ATURAN KEAMANAN & GROUNDED AI]";
        $lines[]="DILARANG MENGARANG HARGA. Gunakan hanya angka dari Katalog Paket dan Katalog Komponen Grup A/B/C.";
        if($role==='staff_ops')$lines[]="DILARANG menyebut atau membahas data keuangan perusahaan (MRR, ARR, kas, laba rugi, payroll, invoice).";
        elseif($role==='accounting')$lines[]="Fokus pada keuangan, penagihan invoice sopan, kasbon/LPJ, komisi mitra, dan estimasi pajak UMKM 0,5%.";
        else $lines[]="Berikan analisa strategis eksekutif lengkap mencakup pertumbuhan SaaS, paket dinamis, CRM, dan operasional.";

        $lines[]="\n[KATALOG PAKET AKTIF DARI DB]";
        foreach($packages as $p){
            if(array_key_exists('is_public',$p)&&(int)$p['is_public']!==1)continue;
            $cap=(int)$p['max_siswa']===0?'Unlimited':$p['max_siswa'].' siswa';
            $effMo=(float)($p['effective_price_monthly']??$p['price_monthly']);
            $effYr=(float)($p['effective_price_annual']??$p['price_annual']);
            $effSetup=(float)($p['effective_setup_fee']??$p['setup_fee']);
            $promoTag=!empty($p['is_promo_active'])?' [PROMO AKTIF'.(!empty($p['promo_label'])?': '.$p['promo_label']:'').' — Normal Rp '.number_format((float)$p['price_monthly'],0,',','.').'/bln]':'';
            $lines[]="- {$p['package_name']} ({$p['package_code']}): Rp ".number_format($effMo,0,',','.')."/bln, Rp ".number_format($effYr,0,',','.')."/thn, Setup Rp ".number_format($effSetup,0,',','.').", Kapasitas {$cap}, Kuota AI {$p['ai_quota_monthly']}/bln{$promoTag}";
        }
        $lines[]="\n[KATALOG KOMPONEN QUOTATION GRUP A/B/C DARI DB]";
        foreach($catalogItems as $ci){
            $priceStr=$ci['pricing_mode']==='included'?'Included':($ci['pricing_mode']==='optional'?'Opsional':'Rp '.number_format((float)$ci['default_price'],0,',','.').' '.$ci['unit_label']);
            $lines[]="- [Grup {$ci['group_code']}] {$ci['item_name']} ({$ci['item_code']}): {$priceStr}";
        }
        $lines[]="\n[PENGETAHUAN PERUSAHAAN]";
        foreach($knowledge as $k){
            $lines[]="### {$k['title']}\n{$k['content']}";
        }
        if($accounting!==null&&in_array($role,['owner','accounting'],true)){
            $lines[]="\n[RINGKASAN KEUANGAN AKTUAL]\nMRR: Rp ".number_format((float)($accounting['mrr']??0),0,',','.')."\nARR: Rp ".number_format((float)($accounting['arr']??0),0,',','.')."\nCash Collected Total: Rp ".number_format((float)($accounting['cash_collected_total']??0),0,',','.');
        }
        if($summary){
            $lines[]="\n[RINGKASAN OPERASIONAL]\n".json_encode($summary,JSON_UNESCAPED_UNICODE);
        }
        if($record){
            $lines[]="\n[KONTEKS REKAMAN TERPILIH]\n".json_encode($record,JSON_UNESCAPED_UNICODE);
        }
        return implode("\n",$lines);
    }

    protected function synthesizeCompanyAiReply(string $role,string $taskType,string $prompt,array $knowledge,array $packages,?array $accounting,array $summary,?array $record): string
    {
        $pkgLines=[];
        foreach($packages as $p){
            if(array_key_exists('is_public',$p)&&(int)$p['is_public']!==1)continue;
            $cap=(int)$p['max_siswa']===0?'Unlimited':number_format((int)$p['max_siswa'],0,',','.').' siswa';
            $effMo=(float)($p['effective_price_monthly']??$p['price_monthly']);
            $effYr=(float)($p['effective_price_annual']??$p['price_annual']);
            $effSetup=(float)($p['effective_setup_fee']??$p['setup_fee']);
            $promoInfo=!empty($p['is_promo_active'])?' [Promo Aktif, normal Rp '.number_format((float)$p['price_monthly'],0,',','.').'/bln]':'';
            $pkgLines[]="• {$p['package_name']}: Rp ".number_format($effMo,0,',','.')."/bln (Tahunan Rp ".number_format($effYr,0,',','.').", Setup Rp ".number_format($effSetup,0,',','.').", {$cap}, AI {$p['ai_quota_monthly']}/bln){$promoInfo}";
        }
        $pkgSummary=$pkgLines?implode("\n",$pkgLines):'• Belum ada paket aktif di katalog.';

        if($taskType==='crm_followup'&&in_array($role,['owner','staff_ops'],true)){
            $d=$record['type']==='lead'?$record['data']:[];
            $school=$d['nama_sekolah']??'Bapak/Ibu Kepala Sekolah';
            $pic=$d['nama_pic']??'Bapak/Ibu Pimpinan';
            $paket=$d['paket_minat']??($packages[0]['package_name']??'paket Nalarist OS');
            return "Assalamu'alaikum / Selamat pagi {$pic} ({$school}),\n\n"
                ."Perkenalkan kami dari tim Implementasi Nalarist OS. Menindaklanjuti ketertarikan {$school} pada {$paket}, kami siap menjadwalkan sesi demo interaktif 20 menit untuk menunjukkan:\n"
                ."1. Smart Import 5 Menit Dapodik/EMIS (langsung jadi rombel, akun siswa, dan penugasan guru).\n"
                ."2. Presensi Gerbang QR Code + notifikasi WhatsApp otomatis ke orang tua & deteksi keselamatan siswa.\n"
                ."3. Pendampingan langsung On-the-Spot 3 Hari (32 JP) hingga UAT 20 modul siap pakai + jaminan Zero Lock-In.\n\n"
                ."Apakah besok pukul 10.00 atau 13.30 WIB {$pic} berkenan kami jadwalkan demo singkat?\n\nSalam hangat,\nTim Nalarist OS (+62 851-7521-2285)";
        }

        if($taskType==='helpdesk_reply'&&in_array($role,['owner','staff_ops'],true)){
            $t=$record['type']==='ticket'?$record['data']:[];
            $subject=$t['subject']??'kendala operasional sistem';
            $school=$t['nama_sekolah']??'Sekolah Mitra';
            $level=(int)($t['level']??1);
            $sla=$level===3?'15 menit (Prioritas Kritis)':($level===2?'4 jam (Konfigurasi)':'1 jam (Umum)');
            return "Halo Tim IT / Operator {$school},\n\n"
                ."Terima kasih telah menghubungi Helpdesk Nalarist OS terkait: \"{$subject}\" (SLA Level {$level}: {$sla}).\n\n"
                ."Langkah penanganan sesuai SOP Teknis Nalarist OS:\n"
                ."1. Verifikasi status layanan & koneksi domain sekolah serta pastikan cache browser telah disegarkan (Ctrl+Shift+R).\n"
                ."2. Jika terkait Ujian CBT, pastikan Pre-Generate paket soal telah dijalankan dan siswa login melalui jalur resmi.\n"
                ."3. Jika terkait Presensi QR / WA Center, periksa status WA Bridge dan token kartu siswa pada menu Presensi.\n\n"
                ."Tim kami sedang menindaklanjuti tiket ini. Mohon informasikan jika ada tangkapan layar tambahan agar dapat segera kami selesaikan.";
        }

        if($taskType==='finance_collection'&&in_array($role,['owner','accounting'],true)){
            $inv=$record['type']==='invoice'?$record['data']:[];
            $school=$record['type']==='tenant'?($record['data']['nama_sekolah']??'Sekolah Mitra'):'Sekolah Mitra';
            $invNo=$inv['invoice_no']??'INV-NOS';
            $amount=isset($inv['total_amount'])?'Rp '.number_format((float)$inv['total_amount'],0,',','.'):'sesuai faktur resmi';
            return "Yth. Kepala Sekolah & Bendahara {$school},\n\n"
                ."Dengan hormat, melalui pesan ini kami menyampaikan pengingat pembayaran Single Billing Nalarist OS untuk tagihan {$invNo} sebesar {$amount}.\n\n"
                ."Pembayaran resmi hanya ditujukan ke rekening perusahaan yang tercantum pada faktur resmi Nalarist OS (tanpa biaya tambahan atau markup di luar faktur). Setelah transfer, mohon kirimkan bukti bayar agar tim Accounting segera menerbitkan kwitansi resmi (Receipt).\n\n"
                ."Terima kasih atas kerja sama yang baik.\nDivisi Keuangan — Nalarist OS";
        }

        if($role==='accounting'){
            $mrr=number_format((float)($accounting['mrr']??0),0,',','.');
            $arr=number_format((float)($accounting['arr']??0),0,',','.');
            $cash=number_format((float)($accounting['cash_collected_total']??0),0,',','.');
            return "Ringkasan Analisa Keuangan Internal (Accounting):\n"
                ."• MRR Aktif: Rp {$mrr} | ARR Terproyeksi: Rp {$arr}\n"
                ."• Total Cash Collected (Setup + Langganan + Top-Up AI): Rp {$cash}\n\n"
                ."Rekomendasi Tindakan:\n"
                ."1. Pastikan setiap invoice paid langsung memicu rekonsiliasi komisi mitra (Direct vs Saved Wallet) setelah masa clearance.\n"
                ."2. Pantau LPJ Kasbon Dinas maksimal H+2 dan pastikan bukti struk lengkap sebelum settlement.\n"
                ."3. Sisihkan estimasi PPh Final UMKM 0,5% dari peredaran bruto bulanan.\n\n"
                ."Referensi Pengetahuan Aktif: ".implode(', ',array_map(static fn($k)=>$k['title'],$knowledge));
        }

        if($role==='owner'){
            $mrr=number_format((float)($accounting['mrr']??0),0,',','.');
            $arr=number_format((float)($accounting['arr']??0),0,',','.');
            $cash=number_format((float)($accounting['cash_collected_total']??0),0,',','.');
            return "Executive SaaS Advisor — Nalarist OS:\n"
                ."• KPI Keuangan Aktual: MRR Rp {$mrr} | ARR Rp {$arr} | Cash Collected Rp {$cash}\n"
                ."• Pipeline Operasional: ".($summary['crm_total']??0)." lead CRM | ".($summary['helpdesk_open']??0)." tiket helpdesk aktif\n\n"
                ."Katalog Paket Dinamis Saat Ini:\n{$pkgSummary}\n\n"
                ."Rekomendasi Strategis untuk \"{$prompt}\":\n"
                ."1. Fokuskan akuisisi B2B pada pola Land-and-Expand ke Yayasan/MKKS/JSIT menggunakan bukti Rapor Dampak 1 Tahun.\n"
                ."2. Tingkatkan Net Revenue Retention (NRR) lewat pemanfaatan Studio AI Guru dan Top-Up Kredit AI non-ekspirasi.\n"
                ."3. Pastikan seluruh tim menjaga prinsip Single Billing Anti-Markup BOS, pelatihan 3 Hari (32 JP), dan kepatuhan UU PDP No. 27/2022.";
        }

        // Default staff_ops non-financial response
        return "Asisten Operasional & SOP Nalarist OS (Staff Ops):\n"
            ."• Pipeline saat ini: ".($summary['crm_total']??0)." lead CRM | ".($summary['helpdesk_open']??0)." tiket helpdesk terbuka.\n\n"
            ."Katalog Paket Layanan Aktif:\n{$pkgSummary}\n\n"
            ."Panduan Tindak Lanjut untuk \"{$prompt}\":\n"
            ."1. Gunakan pendekatan konsultatif pada prospek CRM: tawarkan Smart Import 5 Menit Dapodik/EMIS dan pelatihan On-the-Spot 3 Hari (32 JP).\n"
            ."2. Untuk tiket Helpdesk, ikuti SLA 3-Level (15 menit Kritis / 1 jam Umum / 4 jam Konfigurasi) dan catat langkah penyelesaian.\n"
            ."3. Selalu patuhi SOP Keamanan: dilarang melakukan pembaruan atau migrasi skema di jam ujian CBT sekolah.";
    }

    public function getCentralAiGatewayConfig(object $actor): array
    {
        $this->assertRole($actor,['owner']);
        $this->ci->load->library('Saas_ai_service',null,'saas_ai');
        $summary=$this->ci->saas_ai->getCentralAiConfigSummary();
        $summary['tenant_ai_usage']=$this->aiCreditOverview();
        return $summary;
    }

    public function saveCentralAiGatewayConfig(object $actor,array $payload): array
    {
        $this->assertRole($actor,['owner']);
        $this->ci->load->library('Saas_ai_service',null,'saas_ai');
        $saved=$this->ci->saas_ai->saveCentralAiConfig($payload);
        $this->audit($actor,'central_ai_config_save','ai_gateway','1','',[
            'provider'=>$saved['provider'],
            'model'=>$saved['model'],
            'is_active'=>$saved['is_active'],
            'has_api_key'=>$saved['has_api_key'],
            'effective_engine'=>$saved['effective_engine'],
        ]);
        $saved['tenant_ai_usage']=$this->aiCreditOverview();
        return $saved;
    }

    public function testCentralAiGatewayConfig(object $actor,array $payload=[]): array
    {
        $this->assertRole($actor,['owner']);
        $this->ci->load->library('Saas_ai_service',null,'saas_ai');
        $central=$this->ci->saas_ai->getCentralAiConfig();
        $summary=$this->ci->saas_ai->getCentralAiConfigSummary();

        $provider=strtolower(trim((string)($payload['provider']??$summary['provider']??'mantahost')));
        $apiUrl=trim((string)($payload['api_url']??$summary['api_url']??''));
        $model=trim((string)($payload['model']??$summary['model']??''));
        $submittedKey=trim((string)($payload['api_key']??''));
        $apiKey=$submittedKey!==''?$submittedKey:($central?trim((string)$central->api_key):'');
        $isActive=array_key_exists('is_active',$payload)
            ?(filter_var($payload['is_active'],FILTER_VALIDATE_BOOLEAN)?1:0)
            :(int)$summary['is_active'];

        if(!$isActive||($provider!=='custom'&&($apiKey===''||stripos($apiKey,'GANTI_DENGAN_API_KEY')!==false))||$apiUrl===''){
            return[
                'ok'=>true,
                'engine'=>'local_fallback',
                'latency_ms'=>0,
                'model'=>'nos-company-advisor-v1',
                'message'=>'Live AI Gateway nonaktif atau API Key belum diisi. Sistem berjalan aman dengan Mesin Fallback Kontekstual Internal (Rp 0).',
            ];
        }

        if(!is_file(APPPATH.'libraries/MantaAiClient.php')){
            return[
                'ok'=>false,
                'engine'=>'local_fallback',
                'latency_ms'=>0,
                'model'=>$model,
                'message'=>'MantaAiClient tidak tersedia di server.',
            ];
        }

        try{
            $this->ci->load->library('MantaAiClient',null,'manta_ai');
            $res=$this->ci->manta_ai->chat(
                [['role'=>'user','content'=>'Balas singkat dengan satu kata: OK']],
                [
                    'skip_credit_reservation'=>true,
                    'api_url'=>$apiUrl,
                    'api_key'=>$apiKey,
                    'model'=>$model,
                    'temperature'=>0,
                    'max_tokens'=>20,
                    'timeout'=>15,
                ]
            );
            return[
                'ok'=>true,
                'engine'=>'live_api',
                'latency_ms'=>(int)($res['latency_ms']??0),
                'model'=>(string)($res['model']??$model),
                'message'=>'Koneksi Live API berhasil ('.(string)($res['model']??$model).', '.(int)($res['latency_ms']??0).' ms).',
            ];
        }catch(Throwable $e){
            return[
                'ok'=>false,
                'engine'=>'local_fallback',
                'latency_ms'=>0,
                'model'=>$model,
                'message'=>'Gagal terhubung ke Live API: '.$e->getMessage().' — Sistem otomatis menggunakan Fallback Lokal (Rp 0).',
            ];
        }
    }

    protected function defaultPlatformUrl(): string
    {
        if (defined('NOS_PLATFORM_URL') && trim((string)NOS_PLATFORM_URL) !== '') {
            return rtrim(trim((string)NOS_PLATFORM_URL), '/');
        }
        foreach (['NOS_LANDING_DOMAIN', 'NOS_SAAS_BASE_DOMAIN'] as $const) {
            if (defined($const) && trim((string)constant($const)) !== '') {
                return 'https://' . trim((string)constant($const));
            }
        }
        return function_exists('base_url') ? rtrim((string)base_url(), '/') : 'https://localhost';
    }

    protected function ensurePhase1EbossSchema(): void
    {
        if(!$this->master->query("CREATE TABLE IF NOT EXISTS saas_company_profile (
            id INT UNSIGNED NOT NULL PRIMARY KEY,
            company_name VARCHAR(190) NOT NULL,
            legal_entity_name VARCHAR(190) NOT NULL,
            tagline VARCHAR(255) NULL,
            address TEXT NULL,
            phone VARCHAR(60) NULL,
            whatsapp VARCHAR(60) NULL,
            email VARCHAR(150) NULL,
            website VARCHAR(190) NULL,
            logo_url VARCHAR(255) NULL,
            bank_name VARCHAR(100) NULL,
            bank_account_no VARCHAR(100) NULL,
            bank_account_holder VARCHAR(150) NULL,
            npwp VARCHAR(100) NULL,
            default_signatory_name VARCHAR(150) NULL,
            default_signatory_title VARCHAR(150) NULL,
            default_quotation_terms TEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")){
            throw new RuntimeException('Tabel profil perusahaan gagal dibuat.');
        }

        if((int)$this->master->where('id',1)->count_all_results('saas_company_profile')===0){
            $this->master->insert('saas_company_profile',[
                'id'=>1,
                'company_name'=>'Nalarist OS - Integrated School Information System',
                'legal_entity_name'=>'PT Nalarist Digital Edukasi',
                'tagline'=>'Ekosistem Manajemen Sekolah & Pembelajaran AI Terpadu',
                'address'=>'Indonesia (Kantor Pusat Nalarist OS)',
                'phone'=>'+62 851-7521-2285',
                'whatsapp'=>'6285175212285',
                'email'=>'halo@nalarist.id',
                'website'=>$this->defaultPlatformUrl(),
                'logo_url'=>'',
                'bank_name'=>'Bank Mandiri / BCA',
                'bank_account_no'=>'—',
                'bank_account_holder'=>'PT Nalarist Digital Edukasi',
                'npwp'=>'—',
                'default_signatory_name'=>'Dedi Sukmana',
                'default_signatory_title'=>'Founder & Sales Marketing Director',
                'default_quotation_terms'=>"1. Penawaran berlaku selama 30 (tiga puluh) hari kalender sejak tanggal diterbitkan.\n2. Seluruh pembayaran menggunakan mekanisme Single Billing resmi ke rekening perusahaan (anti-markup anggaran BOS/BOP).\n3. Setup & aktivasi subdomain sekolah diselesaikan maksimal 3 hari kerja setelah konfirmasi.\n4. Pelatihan tatap muka 3 Hari (32 JP) mencakup Smart Import Dapodik/EMIS & Uji Fungsi (UAT) 20 Modul.\n5. Data sekolah sepenuhnya milik sekolah (UU PDP No. 27/2022) dengan jaminan ekspor 30 hari (Zero Lock-In).",
            ]);
        }

        if(!$this->master->query("CREATE TABLE IF NOT EXISTS saas_quotation_catalog_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            item_code VARCHAR(64) NOT NULL,
            group_code CHAR(1) NOT NULL DEFAULT 'A',
            group_title VARCHAR(150) NOT NULL,
            item_name VARCHAR(190) NOT NULL,
            sub_items_json LONGTEXT NULL,
            pricing_mode VARCHAR(40) NOT NULL DEFAULT 'amount',
            default_price DECIMAL(15,2) NOT NULL DEFAULT 0,
            unit_label VARCHAR(80) NOT NULL DEFAULT 'Paket',
            is_default_checked TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_quotation_item_code(item_code),
            KEY idx_quotation_group_sort(group_code,sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4")){
            throw new RuntimeException('Tabel katalog komponen quotation gagal dibuat.');
        }

        if((int)$this->master->count_all('saas_quotation_catalog_items')===0){
            $seeds=[
                ['A-SETUP-CORE','A','Setup Cost','Setup Cost, Implementasi & Aktivasi Sistem',json_encode([
                    '1. Data Processing - Staff, Student',
                    '2. Data Upload (Smart Import Dapodik/EMIS)',
                    '3. Configuring System & Subdomain',
                    '4. 20 Modul Standar Nalarist OS (Core, Presensi QR, CBT, Rapor, Keuangan, AI Studio, PPDB, Perpustakaan, Sarpras, BK, Operasional)',
                ],JSON_UNESCAPED_UNICODE),'amount',6000000,'Paket',1,10],
                ['B-LIC-STUDENT-MO','B','Yearly / Monthly License Fee','Lisensi Layanan Berbasis Siswa (Bulanan)',json_encode([
                    '1. Software Services & Pembaruan Fitur',
                    '2. Support Services & Helpdesk SLA',
                    '3. Cloud Server & Daily Backup Services',
                ],JSON_UNESCAPED_UNICODE),'per_student_month',6000,'/ Siswa (Bulanan)',1,20],
                ['B-LIC-ANNUAL-FLAT','B','Yearly / Monthly License Fee','Lisensi Tahunan Institusi (All-In Flat)',json_encode([]),'amount',6000000,'/ Tahun',0,30],
                ['C-ADD-BRANCH','C','Others / Add-Ons & Training In School Per Wilayah','Additional Branch / Unit Sekolah Tambahan (Yayasan)',json_encode([]),'amount',2500000,'/ Unit',0,40],
                ['C-HW-QR','C','Others / Add-Ons & Training In School Per Wilayah','Perangkat Scanner QR Gerbang & Kartu Siswa/Pegawai',json_encode([]),'optional',0,'Sesuai Kebutuhan',1,50],
                ['C-TRN-JABODETABEK','C','Others / Add-Ons & Training In School Per Wilayah','Training In School 3 Hari (32 JP) - Zona Jabodetabek & Banten',json_encode([]),'amount',1500000,'/ 3 Hari',1,60],
                ['C-TRN-JABAR','C','Others / Add-Ons & Training In School Per Wilayah','Training In School 3 Hari (32 JP) - Zona Jawa Barat',json_encode([]),'amount',1500000,'/ 3 Hari',0,70],
                ['C-TRN-JATENG-JATIM','C','Others / Add-Ons & Training In School Per Wilayah','Training In School 3 Hari (32 JP) - Zona Jawa Tengah, DIY & Jawa Timur',json_encode([]),'amount',2500000,'/ 3 Hari',0,80],
                ['C-TRN-SUMATERA','C','Others / Add-Ons & Training In School Per Wilayah','Training In School 3 Hari (32 JP) - Zona Sumatera (Lampung, Sumsel, Sumut, Aceh, dll.)',json_encode([]),'amount',3500000,'/ 3 Hari',0,90],
                ['C-TRN-ONLINE','C','Others / Add-Ons & Training In School Per Wilayah','Pendampingan & Pelatihan Intensif Online Zoom (Seluruh Indonesia)',json_encode([]),'included',0,'Included',1,100],
            ];
            foreach($seeds as $s){
                $this->master->insert('saas_quotation_catalog_items',[
                    'item_code'=>$s[0],'group_code'=>$s[1],'group_title'=>$s[2],'item_name'=>$s[3],
                    'sub_items_json'=>$s[4],'pricing_mode'=>$s[5],'default_price'=>$s[6],'unit_label'=>$s[7],
                    'is_default_checked'=>$s[8],'sort_order'=>$s[9],'is_active'=>1,
                ]);
            }
        }
    }

    public function getCompanyProfile(): array
    {
        $row=$this->master->get_where('saas_company_profile',['id'=>1])->row_array();
        return $row?:[];
    }

    public function saveCompanyProfile(array $payload,array $actor): array
    {
        $this->assertRole((object)$actor,['owner']);
        $existing=$this->getCompanyProfile();
        $companyName=mb_substr(trim((string)($payload['company_name']??($existing['company_name']??''))),0,190);
        $legalEntity=mb_substr(trim((string)($payload['legal_entity_name']??($existing['legal_entity_name']??''))),0,190);
        if($companyName===''||$legalEntity==='')throw new RuntimeException('Nama perusahaan dan nama badan hukum wajib diisi.');

        $data=[
            'id'=>1,
            'company_name'=>$companyName,
            'legal_entity_name'=>$legalEntity,
            'tagline'=>mb_substr(trim((string)($payload['tagline']??($existing['tagline']??''))),0,255),
            'address'=>trim((string)($payload['address']??($existing['address']??''))),
            'phone'=>mb_substr(trim((string)($payload['phone']??($existing['phone']??''))),0,60),
            'whatsapp'=>mb_substr(trim((string)($payload['whatsapp']??($existing['whatsapp']??''))),0,60),
            'email'=>mb_substr(trim((string)($payload['email']??($existing['email']??''))),0,150),
            'website'=>mb_substr(trim((string)($payload['website']??($existing['website']??''))),0,190),
            'logo_url'=>mb_substr(trim((string)($payload['logo_url']??($existing['logo_url']??''))),0,255),
            'bank_name'=>mb_substr(trim((string)($payload['bank_name']??($existing['bank_name']??''))),0,100),
            'bank_account_no'=>mb_substr(trim((string)($payload['bank_account_no']??($existing['bank_account_no']??''))),0,100),
            'bank_account_holder'=>mb_substr(trim((string)($payload['bank_account_holder']??($existing['bank_account_holder']??''))),0,150),
            'npwp'=>mb_substr(trim((string)($payload['npwp']??($existing['npwp']??''))),0,100),
            'default_signatory_name'=>mb_substr(trim((string)($payload['default_signatory_name']??($existing['default_signatory_name']??''))),0,150),
            'default_signatory_title'=>mb_substr(trim((string)($payload['default_signatory_title']??($existing['default_signatory_title']??''))),0,150),
            'default_quotation_terms'=>trim((string)($payload['default_quotation_terms']??($existing['default_quotation_terms']??''))),
        ];
        if($existing){
            $this->master->where('id',1)->update('saas_company_profile',$data);
        }else{
            $this->master->insert('saas_company_profile',$data);
        }
        $this->audit((object)$actor,'company_profile_save','company_profile','1','',['company_name'=>$companyName]);
        return $this->getCompanyProfile();
    }

    public function listQuotationCatalogItems(bool $includeInactive=true): array
    {
        $q=$this->master->order_by('group_code','ASC')->order_by('sort_order','ASC')->order_by('id','ASC');
        if(!$includeInactive)$q->where('is_active',1);
        $rows=$q->get('saas_quotation_catalog_items')->result_array();
        foreach($rows as &$row){
            $sub=json_decode((string)($row['sub_items_json']??'[]'),true);
            $row['sub_items']=is_array($sub)?$sub:[];
            $row['default_price']=(float)$row['default_price'];
            $row['is_default_checked']=(int)$row['is_default_checked'];
            $row['sort_order']=(int)$row['sort_order'];
            $row['is_active']=(int)$row['is_active'];
        }
        unset($row);
        return $rows;
    }

    public function saveQuotationCatalogItem(array $payload,array $actor): array
    {
        $this->assertRole((object)$actor,['owner']);
        $id=(int)($payload['id']??0);
        $existing=$id>0?$this->master->get_where('saas_quotation_catalog_items',['id'=>$id])->row_array():null;
        if($id>0&&!$existing)throw new RuntimeException('Komponen quotation tidak ditemukan.');

        $itemCode=strtoupper(trim((string)($payload['item_code']??($existing['item_code']??''))));
        if($itemCode===''||strlen($itemCode)>64||!preg_match('/^[A-Z0-9_-]+$/',$itemCode)){
            throw new RuntimeException('Kode item harus huruf/angka/tanda hubung maksimal 64 karakter.');
        }
        $sameCode=$this->master->get_where('saas_quotation_catalog_items',['item_code'=>$itemCode])->row();
        if($sameCode&&(int)$sameCode->id!==$id)throw new RuntimeException('Kode item sudah digunakan.');

        $groupCode=strtoupper(trim((string)($payload['group_code']??($existing['group_code']??'A'))));
        if(!in_array($groupCode,['A','B','C'],true))throw new RuntimeException('Grup komponen wajib A, B, atau C.');

        $defaultGroupTitles=['A'=>'Setup Cost','B'=>'Yearly / Monthly License Fee','C'=>'Others / Add-Ons & Training In School Per Wilayah'];
        $groupTitle=mb_substr(trim((string)($payload['group_title']??($existing['group_title']??$defaultGroupTitles[$groupCode]))),0,150);
        $itemName=mb_substr(trim((string)($payload['item_name']??($existing['item_name']??''))),0,190);
        if($itemName==='')throw new RuntimeException('Nama komponen wajib diisi.');

        $pricingMode=strtolower(trim((string)($payload['pricing_mode']??($existing['pricing_mode']??'amount'))));
        if(!in_array($pricingMode,['amount','per_student_month','per_student_year','included','optional'],true)){
            throw new RuntimeException('Mode harga tidak valid.');
        }
        $defaultPrice=(float)($payload['default_price']??($existing['default_price']??0));
        if($defaultPrice<0)throw new RuntimeException('Harga default tidak boleh negatif.');

        $subItemsRaw=$payload['sub_items']??($payload['sub_items_json']??($existing['sub_items_json']??[]));
        if(is_string($subItemsRaw)){
            $decoded=json_decode($subItemsRaw,true);
            $subItemsRaw=is_array($decoded)?$decoded:preg_split('/\r\n|\r|\n/',$subItemsRaw);
        }
        $subItems=is_array($subItemsRaw)
            ? array_values(array_filter(array_map(static fn($s)=>trim((string)$s),$subItemsRaw),static fn($s)=>$s!==''))
            : [];

        $data=[
            'item_code'=>$itemCode,
            'group_code'=>$groupCode,
            'group_title'=>$groupTitle?:$defaultGroupTitles[$groupCode],
            'item_name'=>$itemName,
            'sub_items_json'=>json_encode($subItems,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
            'pricing_mode'=>$pricingMode,
            'default_price'=>$defaultPrice,
            'unit_label'=>mb_substr(trim((string)($payload['unit_label']??($existing['unit_label']??'Paket'))),0,80)?:'Paket',
            'is_default_checked'=>array_key_exists('is_default_checked',$payload)?$this->packageBoolean($payload['is_default_checked']):(int)($existing['is_default_checked']??1),
            'sort_order'=>(int)($payload['sort_order']??($existing['sort_order']??0)),
            'is_active'=>array_key_exists('is_active',$payload)?$this->packageBoolean($payload['is_active']):(int)($existing['is_active']??1),
        ];

        if($id>0){
            $this->master->where('id',$id)->update('saas_quotation_catalog_items',$data);
        }else{
            $this->master->insert('saas_quotation_catalog_items',$data);
            $id=(int)$this->master->insert_id();
        }
        $this->audit((object)$actor,'quotation_catalog_save','quotation_catalog',(string)$id,'',['item_code'=>$itemCode,'group_code'=>$groupCode]);
        $row=$this->master->get_where('saas_quotation_catalog_items',['id'=>$id])->row_array();
        if($row){
            $row['sub_items']=json_decode((string)($row['sub_items_json']??'[]'),true)?:[];
            $row['default_price']=(float)$row['default_price'];
            $row['is_default_checked']=(int)$row['is_default_checked'];
            $row['sort_order']=(int)$row['sort_order'];
            $row['is_active']=(int)$row['is_active'];
        }
        return['id'=>$id,'item'=>$row];
    }

    protected function ensurePhase2EbossQuoteToCashSchema(): void
    {
        foreach([
            'address'=>'TEXT NULL',
            'attention_to'=>'VARCHAR(150) NULL',
            'cc_to'=>'VARCHAR(150) NULL',
            'student_count'=>'INT NOT NULL DEFAULT 0',
            'region_zone'=>'VARCHAR(80) NULL',
            'next_followup_date'=>'DATE NULL',
            'win_win_notes'=>'TEXT NULL',
            'lost_reason'=>'VARCHAR(190) NULL',
        ] as $col=>$def){
            if($this->master->table_exists('saas_leads')&&!$this->master->field_exists($col,'saas_leads')){
                $this->master->query("ALTER TABLE saas_leads ADD COLUMN `{$col}` {$def}");
            }
        }
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_crm_activities (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            lead_id INT UNSIGNED NOT NULL,
            activity_type VARCHAR(40) NOT NULL DEFAULT 'whatsapp',
            summary TEXT NOT NULL,
            outcome VARCHAR(190) NULL,
            next_followup_date DATE NULL,
            created_by INT UNSIGNED NULL,
            created_by_name VARCHAR(120) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            KEY idx_lead_id(lead_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        foreach([
            'school_name'=>'VARCHAR(190) NULL',
            'recipient_address'=>'TEXT NULL',
            'recipient_phone'=>'VARCHAR(60) NULL',
            'attention_to'=>'VARCHAR(150) NULL',
            'cc_to'=>'VARCHAR(150) NULL',
            'subject_title'=>'VARCHAR(255) NULL',
            'base_amount'=>'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'discount_amount'=>'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'final_amount'=>'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'line_items_json'=>'LONGTEXT NULL',
            'selected_modules_json'=>'LONGTEXT NULL',
            'concession_discount'=>'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'concession_label'=>'VARCHAR(190) NULL',
            'win_win_deal_note'=>'TEXT NULL',
            'terms_conditions'=>'TEXT NULL',
            'signatory_name'=>'VARCHAR(150) NULL',
            'signatory_title'=>'VARCHAR(150) NULL',
            'lifecycle_state'=>"VARCHAR(32) NOT NULL DEFAULT 'draft'",
        ] as $col=>$def){
            if($this->master->table_exists('saas_quotations')&&!$this->master->field_exists($col,'saas_quotations')){
                $this->master->query("ALTER TABLE saas_quotations ADD COLUMN `{$col}` {$def}");
            }
        }

        foreach([
            'school_name'=>'VARCHAR(190) NULL',
            'recipient_address'=>'TEXT NULL',
            'recipient_phone'=>'VARCHAR(60) NULL',
            'attention_to'=>'VARCHAR(150) NULL',
            'cc_to'=>'VARCHAR(150) NULL',
            'subject_title'=>'VARCHAR(255) NULL',
            'line_items_json'=>'LONGTEXT NULL',
            'selected_modules_json'=>'LONGTEXT NULL',
            'payment_term_label'=>'VARCHAR(150) NULL',
            'balance_due'=>'DECIMAL(15,2) NOT NULL DEFAULT 0',
            'terms_conditions'=>'TEXT NULL',
            'signatory_name'=>'VARCHAR(150) NULL',
            'signatory_title'=>'VARCHAR(150) NULL',
            'lifecycle_state'=>"VARCHAR(32) NOT NULL DEFAULT 'draft'",
        ] as $col=>$def){
            if($this->master->table_exists('saas_invoices_b2b')&&!$this->master->field_exists($col,'saas_invoices_b2b')){
                $this->master->query("ALTER TABLE saas_invoices_b2b ADD COLUMN `{$col}` {$def}");
            }
        }
        $invStatus=$this->master->query("SHOW COLUMNS FROM saas_invoices_b2b LIKE 'status'")->row();
        if($invStatus&&strpos((string)$invStatus->Type,"'partial'")===false){
            $this->master->query("ALTER TABLE saas_invoices_b2b MODIFY status ENUM('draft','sent','unpaid','partial','paid','cancelled','bridge_spk_bos') NOT NULL DEFAULT 'unpaid'");
        }

        foreach([
            'payer_name'=>'VARCHAR(150) NULL',
            'bank_account_label'=>'VARCHAR(190) NULL',
            'payment_for_notes'=>'VARCHAR(255) NULL',
            'signatory_name'=>'VARCHAR(150) NULL',
            'signatory_title'=>'VARCHAR(150) NULL',
            'lifecycle_state'=>"VARCHAR(32) NOT NULL DEFAULT 'confirmed'",
        ] as $col=>$def){
            if($this->master->table_exists('saas_receipts')&&!$this->master->field_exists($col,'saas_receipts')){
                $this->master->query("ALTER TABLE saas_receipts ADD COLUMN `{$col}` {$def}");
            }
        }
    }

    public function listLeadActivities(object $actor,?int $leadId=null): array
    {
        $this->assertRole($actor,['owner','staff_ops']);
        $q=$this->master->select('a.*, l.nama_sekolah')
            ->from('saas_crm_activities a')
            ->join('saas_leads l','l.id = a.lead_id','left');
        if($leadId!==null&&$leadId>0)$q->where('a.lead_id',$leadId);
        return $q->order_by('a.id','DESC')->limit(200)->get()->result_array();
    }

    public function saveLeadActivity(array $payload,array $actor): array
    {
        $actorObj=(object)$actor;
        $this->assertRole($actorObj,['owner','staff_ops']);
        $leadId=(int)($payload['lead_id']??0);
        if($leadId<=0||!$this->master->get_where('saas_leads',['id'=>$leadId])->row()){
            throw new RuntimeException('Prospek CRM tidak ditemukan.');
        }
        $type=strtolower(trim((string)($payload['activity_type']??'whatsapp')));
        if(!in_array($type,['whatsapp','call','visit','demo','negotiation'],true))$type='whatsapp';
        $summary=trim((string)($payload['summary']??''));
        if($summary==='')throw new RuntimeException('Ringkasan aktivitas follow-up wajib diisi.');
        $outcome=mb_substr(trim((string)($payload['outcome']??'')),0,190);
        $nextDateRaw=trim((string)($payload['next_followup_date']??''));
        $nextDate=$nextDateRaw!==''?date('Y-m-d',strtotime($nextDateRaw)):null;

        $row=[
            'lead_id'=>$leadId,
            'activity_type'=>$type,
            'summary'=>$summary,
            'outcome'=>$outcome?:null,
            'next_followup_date'=>$nextDate,
            'created_by'=>(int)($actorObj->id??0)?:null,
            'created_by_name'=>mb_substr(trim((string)($actorObj->nama??'Tim Nalarist')),0,120),
        ];
        if(!$this->master->insert('saas_crm_activities',$row))throw new RuntimeException('Aktivitas CRM gagal disimpan.');
        $id=(int)$this->master->insert_id();

        $leadUpdate=[];
        if($nextDate!==null)$leadUpdate['next_followup_date']=$nextDate;
        $newStatus=trim((string)($payload['lead_status']??($payload['status']??'')));
        if($newStatus!==''&&in_array($newStatus,self::CRM_LEAD_STATUSES,true)){
            $leadUpdate['status']=$newStatus;
        }
        if($leadUpdate)$this->master->where('id',$leadId)->update('saas_leads',$leadUpdate);
        $this->audit($actorObj,'crm_activity_save','lead',(string)$leadId,'',['activity_id'=>$id,'activity_type'=>$type]);
        return['id'=>$id,'item'=>$this->master->get_where('saas_crm_activities',['id'=>$id])->row_array()];
    }

    public function listQuotations(object $actor): array
    {
        $this->assertRole($actor,['owner','accounting']);
        return $this->master->select('q.*, COALESCE(NULLIF(q.school_name,""), t.nama_sekolah, l.nama_sekolah) AS display_school')
            ->from('saas_quotations q')
            ->join('saas_tenants t','t.id = q.tenant_id','left')
            ->join('saas_leads l','l.id = q.lead_id','left')
            ->order_by('q.id','DESC')->limit(150)->get()->result_array();
    }

    public function listInvoices(object $actor): array
    {
        $this->assertRole($actor,['owner','accounting']);
        return $this->master->select('i.*, COALESCE(NULLIF(i.school_name,""), t.nama_sekolah, l.nama_sekolah) AS display_school')
            ->from('saas_invoices_b2b i')
            ->join('saas_tenants t','t.id = i.tenant_id','left')
            ->join('saas_leads l','l.id = i.lead_id','left')
            ->order_by('i.id','DESC')->limit(150)->get()->result_array();
    }

    public function listReceipts(object $actor): array
    {
        $this->assertRole($actor,['owner','accounting']);
        return $this->master->select('r.*, i.invoice_number, i.total_amount, i.balance_due, i.status AS invoice_status, COALESCE(NULLIF(r.payer_name,""), NULLIF(i.school_name,""), t.nama_sekolah, l.nama_sekolah) AS display_payer')
            ->from('saas_receipts r')
            ->join('saas_invoices_b2b i','i.id = r.invoice_id','inner')
            ->join('saas_tenants t','t.id = i.tenant_id','left')
            ->join('saas_leads l','l.id = i.lead_id','left')
            ->order_by('r.id','DESC')->limit(150)->get()->result_array();
    }

    public function saveQuotation(array $payload,array $actor): array
    {
        $actorObj=(object)$actor;
        $this->assertRole($actorObj,['owner','accounting']);
        $id=(int)($payload['id']??0);
        $existing=$id>0?$this->master->get_where('saas_quotations',['id'=>$id])->row_array():null;
        if($id>0&&!$existing)throw new RuntimeException('Quotation tidak ditemukan.');
        if($existing&&($existing['lifecycle_state']??'draft')==='locked'){
            throw new RuntimeException('Quotation sudah berstatus LOCKED dan tidak dapat diubah harganya.');
        }

        $hasEbossFields=array_key_exists('line_items',$payload)||array_key_exists('line_items_json',$payload)
            ||array_key_exists('selected_modules',$payload)||array_key_exists('selected_modules_json',$payload)
            ||array_key_exists('attention_to',$payload)||array_key_exists('concession_discount',$payload)
            ||array_key_exists('subject_title',$payload)||array_key_exists('school_name',$payload)
            ||array_key_exists('base_amount',$payload)||array_key_exists('final_amount',$payload);

        $leadId=(int)($payload['lead_id']??($existing['lead_id']??0));
        $tenantId=(int)($payload['tenant_id']??($existing['tenant_id']??0));
        $lead=$leadId>0?$this->master->get_where('saas_leads',['id'=>$leadId])->row_array():null;
        $tenant=$tenantId>0?$this->master->get_where('saas_tenants',['id'=>$tenantId])->row_array():null;
        $profile=$this->getCompanyProfile();

        $lineItemsRaw=$payload['line_items']??($payload['line_items_json']??($existing['line_items_json']??null));
        $lineItems=[];
        if(is_string($lineItemsRaw)&&trim($lineItemsRaw)!==''){
            $decoded=json_decode($lineItemsRaw,true);
            if(is_array($decoded))$lineItems=$decoded;
        }elseif(is_array($lineItemsRaw)){
            $lineItems=$lineItemsRaw;
        }

        $modulesRaw=$payload['selected_modules']??($payload['selected_modules_json']??($existing['selected_modules_json']??null));
        $selectedModules=[];
        if(is_string($modulesRaw)&&trim($modulesRaw)!==''){
            $decoded=json_decode($modulesRaw,true);
            if(is_array($decoded))$selectedModules=$decoded;
        }elseif(is_array($modulesRaw)){
            $selectedModules=$modulesRaw;
        }

        $studentCount=(int)($payload['student_count']??($existing['student_count']??($lead['student_count']??($lead['jumlah_siswa']??0))));

        $setupSum=0.0;$subSum=0.0;$otherSum=0.0;
        $normalizedItems=[];
        foreach($lineItems as $item){
            if(!is_array($item))continue;
            $g=strtoupper(trim((string)($item['group_code']??'A')));
            if(!in_array($g,['A','B','C'],true))$g='A';
            $mode=strtolower(trim((string)($item['pricing_mode']??'amount')));
            if(!in_array($mode,['amount','per_student_month','per_student_year','included','waived','optional'],true))$mode='amount';
            $price=max(0,(float)($item['price']??($item['default_price']??0)));
            $qty=max(0,(float)($item['qty']??1));
            $unit=trim((string)($item['unit_label']??'Paket'))?:'Paket';
            $lineTotal=0.0;
            if($mode==='amount'){
                $lineTotal=round($price*($qty>0?$qty:1),2);
            }elseif(in_array($mode,['per_student_month','per_student_year'],true)&&!empty($item['include_in_total'])){
                $mult=$qty>0?$qty:($studentCount>0?$studentCount:1);
                $lineTotal=round($price*$mult,2);
            }
            if($g==='A')$setupSum+=$lineTotal;
            elseif($g==='B')$subSum+=$lineTotal;
            else $otherSum+=$lineTotal;

            $displayPrice=(string)($item['display_price_text']??'');
            if($displayPrice===''){
                if($mode==='included')$displayPrice='Included';
                elseif($mode==='waived')$displayPrice='Waived (Konsesi Khusus)';
                elseif($mode==='optional')$displayPrice='-';
                elseif(in_array($mode,['per_student_month','per_student_year'],true))$displayPrice='Rp '.number_format($price,2,'.',',').' '.$unit;
                else $displayPrice='Rp '.number_format($lineTotal,2,'.',',');
            }
            $normalizedItems[]=[
                'group_code'=>$g,
                'item_code'=>trim((string)($item['item_code']??'')),
                'item_name'=>trim((string)($item['item_name']??'')),
                'sub_items'=>is_array($item['sub_items']??null)?array_values($item['sub_items']):[],
                'pricing_mode'=>$mode,
                'price'=>$price,
                'qty'=>$qty,
                'unit_label'=>$unit,
                'include_in_total'=>!empty($item['include_in_total']),
                'display_price_text'=>$displayPrice,
            ];
        }

        $schoolName=mb_substr(trim((string)($payload['school_name']??($existing['school_name']??($tenant['nama_sekolah']??($lead['nama_sekolah']??''))))),0,190);
        $recipientAddress=trim((string)($payload['recipient_address']??($existing['recipient_address']??($lead['address']??''))));
        $recipientPhone=mb_substr(trim((string)($payload['recipient_phone']??($existing['recipient_phone']??($lead['no_wa']??'')))),0,60);
        $attentionTo=mb_substr(trim((string)($payload['attention_to']??($existing['attention_to']??($lead['attention_to']??($lead['nama_pic']??''))))),0,150);
        $ccTo=mb_substr(trim((string)($payload['cc_to']??($existing['cc_to']??($lead['cc_to']??'')))),0,150);
        $subjectTitle=mb_substr(trim((string)($payload['subject_title']??($existing['subject_title']??'Quotation For '.($profile['company_name']??'Nalarist OS - Integrated School Information System')))),0,255);
        $concessionDiscount=max(0,(float)($payload['concession_discount']??($existing['concession_discount']??0)));
        $concessionLabel=mb_substr(trim((string)($payload['concession_label']??($existing['concession_label']??''))),0,190);
        $winWinNote=trim((string)($payload['win_win_deal_note']??($existing['win_win_deal_note']??($lead['win_win_notes']??''))));
        $termsConditions=trim((string)($payload['terms_conditions']??($existing['terms_conditions']??($profile['default_quotation_terms']??''))));
        $signatoryName=mb_substr(trim((string)($payload['signatory_name']??($existing['signatory_name']??($profile['default_signatory_name']??'')))),0,150);
        $signatoryTitle=mb_substr(trim((string)($payload['signatory_title']??($existing['signatory_title']??($profile['default_signatory_title']??'')))),0,150);
        $lifecycleState=strtolower(trim((string)($payload['lifecycle_state']??($existing['lifecycle_state']??'draft'))));
        if(!in_array($lifecycleState,['draft','confirmed','locked'],true))$lifecycleState='draft';

        // If creating new and package_code is provided (compatible with Saas_accounting_service::quotation)
        $packageCode=strtolower(trim((string)($payload['package_code']??($existing['package_code']??''))));
        if($id===0&&($packageCode!==''||!$hasEbossFields)&&isset($this->ci->saas_accounting)){
            $baseRes=$this->ci->saas_accounting->quotation($actorObj,$payload);
            $id=(int)$baseRes['id'];
            $setup=(float)$baseRes['setup_amount'];
            $sub=(float)$baseRes['subscription_amount'];
            $ai=(float)$baseRes['ai_topup_amount'];
            if($normalizedItems&&!array_key_exists('setup_amount',$payload))$setup=$setupSum;
            if($normalizedItems&&!array_key_exists('subscription_amount',$payload))$sub=$subSum+$otherSum;
            $baseAmt=array_key_exists('base_amount',$payload)?max(0,(float)$payload['base_amount']):round($setup+$sub+$ai,2);
            $discAmt=max(0,(float)($payload['discount_amount']??0));
            $finalAmt=array_key_exists('final_amount',$payload)?max(0,(float)$payload['final_amount']):max(0,round($baseAmt-$discAmt-$concessionDiscount,2));
            $this->master->where('id',$id)->update('saas_quotations',[
                'setup_amount'=>$setup,
                'subscription_amount'=>$sub,
                'school_name'=>$schoolName?:null,
                'recipient_address'=>$recipientAddress?:null,
                'recipient_phone'=>$recipientPhone?:null,
                'attention_to'=>$attentionTo?:null,
                'cc_to'=>$ccTo?:null,
                'subject_title'=>$subjectTitle?:null,
                'base_amount'=>$baseAmt,
                'discount_amount'=>$discAmt,
                'final_amount'=>$finalAmt,
                'line_items_json'=>$normalizedItems?json_encode($normalizedItems,JSON_UNESCAPED_UNICODE):null,
                'selected_modules_json'=>$selectedModules?json_encode(array_values($selectedModules),JSON_UNESCAPED_UNICODE):null,
                'concession_discount'=>$concessionDiscount,
                'concession_label'=>$concessionLabel?:null,
                'win_win_deal_note'=>$winWinNote?:null,
                'terms_conditions'=>$termsConditions?:null,
                'signatory_name'=>$signatoryName?:null,
                'signatory_title'=>$signatoryTitle?:null,
                'lifecycle_state'=>$lifecycleState,
            ]);
            return array_merge($baseRes,[
                'setup_amount'=>$setup,
                'subscription_amount'=>$sub,
                'base_amount'=>$baseAmt,
                'discount_amount'=>$discAmt,
                'concession_discount'=>$concessionDiscount,
                'final_amount'=>$finalAmt,
                'total'=>$finalAmt,
                'lifecycle_state'=>$lifecycleState,
            ]);
        }

        // Direct create or edit EBOSS Quotation (without mandatory package_code)
        $termin=in_array(($payload['termin']??($existing['termin']??'monthly')),['monthly','semester_bos','annual','bridge_spk_bos'],true)?($payload['termin']??($existing['termin']??'monthly')):'monthly';
        $setup=array_key_exists('setup_amount',$payload)?max(0,(float)$payload['setup_amount']):($normalizedItems?$setupSum:(float)($existing['setup_amount']??0));
        $sub=array_key_exists('subscription_amount',$payload)?max(0,(float)$payload['subscription_amount']):($normalizedItems?($subSum+$otherSum):(float)($existing['subscription_amount']??0));
        $ai=array_key_exists('ai_topup_amount',$payload)?max(0,(float)$payload['ai_topup_amount']):(float)($existing['ai_topup_amount']??0);
        $baseAmt=array_key_exists('base_amount',$payload)?max(0,(float)$payload['base_amount']):round($setup+$sub+$ai,2);
        $discAmt=max(0,(float)($payload['discount_amount']??($existing['discount_amount']??0)));
        $finalAmt=array_key_exists('final_amount',$payload)?max(0,(float)$payload['final_amount']):max(0,round($baseAmt-$discAmt-$concessionDiscount,2));
        $number=$existing?$existing['quotation_number']:'QT-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));

        $rowData=[
            'tenant_id'=>$tenantId?:null,
            'lead_id'=>$leadId?:null,
            'quotation_number'=>$number,
            'termin'=>$termin,
            'setup_amount'=>$setup,
            'subscription_amount'=>$sub,
            'ai_topup_amount'=>$ai,
            'partner_id'=>(int)($payload['partner_id']??($existing['partner_id']??0))?:null,
            'package_code'=>$packageCode!==''?$packageCode:($existing['package_code']??null),
            'student_count'=>$studentCount?:null,
            'full_features'=>1,
            'status'=>$existing['status']??'draft',
            'valid_until'=>($payload['valid_until']??null)?date('Y-m-d',strtotime((string)$payload['valid_until'])):($existing['valid_until']??date('Y-m-d',strtotime('+30 days'))),
            'school_name'=>$schoolName?:null,
            'recipient_address'=>$recipientAddress?:null,
            'recipient_phone'=>$recipientPhone?:null,
            'attention_to'=>$attentionTo?:null,
            'cc_to'=>$ccTo?:null,
            'subject_title'=>$subjectTitle?:null,
            'base_amount'=>$baseAmt,
            'discount_amount'=>$discAmt,
            'final_amount'=>$finalAmt,
            'line_items_json'=>$normalizedItems?json_encode($normalizedItems,JSON_UNESCAPED_UNICODE):($existing['line_items_json']??null),
            'selected_modules_json'=>$selectedModules?json_encode(array_values($selectedModules),JSON_UNESCAPED_UNICODE):($existing['selected_modules_json']??null),
            'concession_discount'=>$concessionDiscount,
            'concession_label'=>$concessionLabel?:null,
            'win_win_deal_note'=>$winWinNote?:null,
            'terms_conditions'=>$termsConditions?:null,
            'signatory_name'=>$signatoryName?:null,
            'signatory_title'=>$signatoryTitle?:null,
            'lifecycle_state'=>$lifecycleState,
        ];
        if($id>0){
            $this->master->where('id',$id)->update('saas_quotations',$rowData);
            $this->audit($actorObj,'quotation_update','quotation',(string)$id,'');
        }else{
            if(!$this->master->insert('saas_quotations',$rowData))throw new RuntimeException('Quotation gagal disimpan.');
            $id=(int)$this->master->insert_id();
            $this->audit($actorObj,'quotation_create','quotation',(string)$id,'');
        }
        return[
            'id'=>$id,'quotation_number'=>$number,'package'=>null,'termin'=>$termin,
            'setup_amount'=>$setup,'subscription_amount'=>$sub,'student_count'=>$studentCount,
            'ai_topup_amount'=>$ai,'base_amount'=>$baseAmt,'discount_amount'=>$discAmt,
            'concession_discount'=>$concessionDiscount,'final_amount'=>$finalAmt,'total'=>$finalAmt,
            'lifecycle_state'=>$lifecycleState,
        ];
    }

    public function saveInvoice(array $payload,array $actor): array
    {
        $actorObj=(object)$actor;
        $this->assertRole($actorObj,['owner','accounting']);
        $id=(int)($payload['id']??0);
        $existing=$id>0?$this->master->get_where('saas_invoices_b2b',['id'=>$id])->row_array():null;
        if($id>0&&!$existing)throw new RuntimeException('Invoice tidak ditemukan.');
        if($existing&&($existing['lifecycle_state']??'draft')==='locked'){
            throw new RuntimeException('Invoice sudah berstatus LOCKED dan tidak dapat diubah.');
        }

        $qid=(int)($payload['quotation_id']??($existing['quotation_id']??0));
        $quote=$qid>0?$this->master->get_where('saas_quotations',['id'=>$qid])->row_array():null;
        $leadId=(int)($payload['lead_id']??($quote['lead_id']??($existing['lead_id']??0)));
        $tenantId=(int)($payload['tenant_id']??($quote['tenant_id']??($existing['tenant_id']??0)));
        $lead=$leadId>0?$this->master->get_where('saas_leads',['id'=>$leadId])->row_array():null;
        $tenant=$tenantId>0?$this->master->get_where('saas_tenants',['id'=>$tenantId])->row_array():null;
        $profile=$this->getCompanyProfile();

        $schoolName=mb_substr(trim((string)($payload['school_name']??($existing['school_name']??($quote['school_name']??($tenant['nama_sekolah']??($lead['nama_sekolah']??'')))))),0,190);
        $recipientAddress=trim((string)($payload['recipient_address']??($existing['recipient_address']??($quote['recipient_address']??($lead['address']??'')))));
        $recipientPhone=mb_substr(trim((string)($payload['recipient_phone']??($existing['recipient_phone']??($quote['recipient_phone']??($lead['no_wa']??''))))),0,60);
        $attentionTo=mb_substr(trim((string)($payload['attention_to']??($existing['attention_to']??($quote['attention_to']??($lead['attention_to']??($lead['nama_pic']??'')))))),0,150);
        $ccTo=mb_substr(trim((string)($payload['cc_to']??($existing['cc_to']??($quote['cc_to']??($lead['cc_to']??''))))),0,150);
        $subjectTitle=mb_substr(trim((string)($payload['subject_title']??($existing['subject_title']??($quote['subject_title']??'Invoice Resmi Platform Nalarist OS')))),0,255);
        $paymentTermLabel=mb_substr(trim((string)($payload['payment_term_label']??($existing['payment_term_label']??'100% Upon Confirmation'))),0,150);
        $termsConditions=trim((string)($payload['terms_conditions']??($existing['terms_conditions']??($quote['terms_conditions']??($profile['default_quotation_terms']??'')))));
        $signatoryName=mb_substr(trim((string)($payload['signatory_name']??($existing['signatory_name']??($quote['signatory_name']??($profile['default_signatory_name']??''))))),0,150);
        $signatoryTitle=mb_substr(trim((string)($payload['signatory_title']??($existing['signatory_title']??($quote['signatory_title']??($profile['default_signatory_title']??''))))),0,150);
        $lifecycleState=strtolower(trim((string)($payload['lifecycle_state']??($existing['lifecycle_state']??'draft'))));
        if(!in_array($lifecycleState,['draft','confirmed','locked'],true))$lifecycleState='draft';

        $lineItemsJson=$existing['line_items_json']??($quote['line_items_json']??null);
        if(array_key_exists('line_items',$payload)){
            $lineItemsJson=json_encode($payload['line_items'],JSON_UNESCAPED_UNICODE);
        }elseif(array_key_exists('line_items_json',$payload)){
            $lineItemsJson=is_string($payload['line_items_json'])?$payload['line_items_json']:json_encode($payload['line_items_json'],JSON_UNESCAPED_UNICODE);
        }
        $modulesJson=$existing['selected_modules_json']??($quote['selected_modules_json']??null);
        if(array_key_exists('selected_modules',$payload)){
            $modulesJson=json_encode($payload['selected_modules'],JSON_UNESCAPED_UNICODE);
        }elseif(array_key_exists('selected_modules_json',$payload)){
            $modulesJson=is_string($payload['selected_modules_json'])?$payload['selected_modules_json']:json_encode($payload['selected_modules_json'],JSON_UNESCAPED_UNICODE);
        }

        $packageCode=strtolower(trim((string)(($quote&&!empty($quote['package_code']))?$quote['package_code']:($payload['package_code']??($existing['package_code']??'')))));
        $explicitTotal=array_key_exists('total_amount',$payload)?(float)$payload['total_amount']:(array_key_exists('amount',$payload)?(float)$payload['amount']:null);

        if($id===0&&($packageCode!==''||($quote&&((float)$quote['setup_amount']>0||(float)$quote['subscription_amount']>0)))&&isset($this->ci->saas_accounting)){
            $res=$this->ci->saas_accounting->invoice($actorObj,$payload);
            $invId=(int)$res['id'];
            $total=(float)$res['total'];
            if($explicitTotal!==null&&$explicitTotal>=0){
                $total=round($explicitTotal,2);
            }elseif($quote&&((float)($quote['concession_discount']??0)>0||(float)($quote['discount_amount']??0)>0)&&!array_key_exists('setup_amount',$payload)&&!array_key_exists('subscription_amount',$payload)){
                $quoteDisc=(float)($quote['concession_discount']??0)+(float)($quote['discount_amount']??0);
                $total=max(0,round((float)$res['total']-$quoteDisc,2));
            }
            $this->master->where('id',$invId)->update('saas_invoices_b2b',[
                'total_amount'=>$total,
                'balance_due'=>$total,
                'school_name'=>$schoolName?:null,
                'recipient_address'=>$recipientAddress?:null,
                'recipient_phone'=>$recipientPhone?:null,
                'attention_to'=>$attentionTo?:null,
                'cc_to'=>$ccTo?:null,
                'subject_title'=>$subjectTitle?:null,
                'line_items_json'=>$lineItemsJson,
                'selected_modules_json'=>$modulesJson,
                'payment_term_label'=>$paymentTermLabel?:null,
                'terms_conditions'=>$termsConditions?:null,
                'signatory_name'=>$signatoryName?:null,
                'signatory_title'=>$signatoryTitle?:null,
                'lifecycle_state'=>$lifecycleState,
            ]);
            return array_merge($res,[
                'total'=>$total,
                'total_amount'=>$total,
                'balance_due'=>$total,
                'payment_term_label'=>$paymentTermLabel,
                'lifecycle_state'=>$lifecycleState,
            ]);
        }

        $termin=in_array(($payload['termin']??($quote['termin']??($existing['termin']??'monthly'))),['monthly','semester_bos','annual','bridge_spk_bos'],true)?($payload['termin']??($quote['termin']??($existing['termin']??'monthly'))):'monthly';
        $setup=(float)($payload['setup_amount']??($quote['setup_amount']??($existing['setup_amount']??0)));
        $sub=(float)($payload['subscription_amount']??($quote['subscription_amount']??($existing['subscription_amount']??0)));
        $ai=(float)($payload['ai_topup_amount']??($quote['ai_topup_amount']??($existing['ai_topup_amount']??0)));
        $total=$explicitTotal!==null?max(0,round($explicitTotal,2)):($quote&&(float)($quote['final_amount']??0)>0?round((float)$quote['final_amount'],2):round($setup+$sub+$ai,2));
        $paidAmount=(float)($existing['paid_amount']??0);
        $balanceDue=max(0,round($total-$paidAmount,2));
        $number=$existing?$existing['invoice_number']:'INV-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
        $status=$existing?$existing['status']:($termin==='bridge_spk_bos'?'bridge_spk_bos':'unpaid');

        $invData=[
            'tenant_id'=>$tenantId?:null,
            'lead_id'=>$leadId?:null,
            'quotation_id'=>$qid?:null,
            'partner_id'=>(int)($payload['partner_id']??($quote['partner_id']??($existing['partner_id']??0)))?:null,
            'package_code'=>$packageCode!==''?$packageCode:null,
            'student_count'=>(int)($payload['student_count']??($quote['student_count']??($existing['student_count']??0)))?:null,
            'full_features'=>1,
            'invoice_number'=>$number,
            'termin'=>$termin,
            'setup_amount'=>$setup,
            'subscription_amount'=>$sub,
            'ai_topup_amount'=>$ai,
            'total_amount'=>$total,
            'paid_amount'=>$paidAmount,
            'balance_due'=>$balanceDue,
            'status'=>$status,
            'due_date'=>($payload['due_date']??null)?date('Y-m-d',strtotime((string)$payload['due_date'])):($existing['due_date']??date('Y-m-d',strtotime('+14 days'))),
            'school_name'=>$schoolName?:null,
            'recipient_address'=>$recipientAddress?:null,
            'recipient_phone'=>$recipientPhone?:null,
            'attention_to'=>$attentionTo?:null,
            'cc_to'=>$ccTo?:null,
            'subject_title'=>$subjectTitle?:null,
            'line_items_json'=>$lineItemsJson,
            'selected_modules_json'=>$modulesJson,
            'payment_term_label'=>$paymentTermLabel?:null,
            'terms_conditions'=>$termsConditions?:null,
            'signatory_name'=>$signatoryName?:null,
            'signatory_title'=>$signatoryTitle?:null,
            'lifecycle_state'=>$lifecycleState,
        ];

        if($id>0){
            $this->master->where('id',$id)->update('saas_invoices_b2b',$invData);
            $this->audit($actorObj,'invoice_update','invoice',(string)$id,'');
        }else{
            if(!$this->master->insert('saas_invoices_b2b',$invData))throw new RuntimeException('Invoice gagal disimpan.');
            $id=(int)$this->master->insert_id();
            if($quote)$this->master->where('id',$qid)->update('saas_quotations',['status'=>'converted']);
            $this->audit($actorObj,'invoice_create','invoice',(string)$id,'');
        }
        return['id'=>$id,'invoice_number'=>$number,'status'=>$status,'package'=>null,'termin'=>$termin,'setup_amount'=>$setup,'subscription_amount'=>$sub,'ai_topup_amount'=>$ai,'total'=>$total,'total_amount'=>$total,'balance_due'=>$balanceDue,'payment_term_label'=>$paymentTermLabel,'lifecycle_state'=>$lifecycleState];
    }

    public function verifyInvoicePayment(array $payload,array $actor): array
    {
        $actorObj=(object)$actor;
        $this->assertRole($actorObj,['owner','accounting']);
        $invoiceId=(int)($payload['invoice_id']??0);
        $amount=round(max(0,(float)($payload['amount']??0)),2);
        if($invoiceId<=0||$amount<=0)throw new RuntimeException('Invoice dan nominal pembayaran wajib valid.');
        $invoice=$this->master->get_where('saas_invoices_b2b',['id'=>$invoiceId])->row_array();
        if(!$invoice)throw new RuntimeException('Invoice tidak ditemukan.');

        $profile=$this->getCompanyProfile();
        $defaultBank=trim(($profile['bank_name']??'').' '.($profile['bank_account_no']??'').' a.n. '.($profile['bank_account_holder']??''));
        $payerName=mb_substr(trim((string)($payload['payer_name']??($invoice['school_name']??'Sekolah Mitra'))),0,150);
        $bankLabel=mb_substr(trim((string)($payload['bank_account_label']??$defaultBank)),0,190);
        $forNotes=mb_substr(trim((string)($payload['payment_for_notes']??('Pembayaran '.$invoice['invoice_number'].($invoice['payment_term_label']?' ('.$invoice['payment_term_label'].')':'')))),0,255);
        $signatoryName=mb_substr(trim((string)($payload['signatory_name']??($invoice['signatory_name']??($profile['default_signatory_name']??'')))),0,150);
        $signatoryTitle=mb_substr(trim((string)($payload['signatory_title']??($invoice['signatory_title']??($profile['default_signatory_title']??'')))),0,150);

        $paidSoFar=(float)($invoice['paid_amount']??0);
        $totalAmount=(float)($invoice['total_amount']??0);
        $remaining=round(max(0,$totalAmount-$paidSoFar),2);

        // Full 1-shot payment delegates to Saas_accounting_service::receipt() to preserve exact COA journals & commissions
        if($paidSoFar<=0.001&&abs($amount-$totalAmount)<=0.001&&isset($this->ci->saas_accounting)){
            $res=$this->ci->saas_accounting->receipt($actorObj,$payload);
            $receiptId=(int)$res['id'];
            $this->master->where('id',$receiptId)->update('saas_receipts',[
                'payer_name'=>$payerName?:null,
                'bank_account_label'=>$bankLabel?:null,
                'payment_for_notes'=>$forNotes?:null,
                'signatory_name'=>$signatoryName?:null,
                'signatory_title'=>$signatoryTitle?:null,
                'lifecycle_state'=>'confirmed',
            ]);
            $this->master->where('id',$invoiceId)->update('saas_invoices_b2b',['balance_due'=>0]);
            return array_merge($res,[
                'payer_name'=>$payerName,
                'bank_account_label'=>$bankLabel,
                'payment_for_notes'=>$forNotes,
                'balance_due'=>0,
            ]);
        }

        if($invoice['status']==='paid'||$remaining<=0.001){
            $existingReceipt=$this->master->order_by('id','DESC')->get_where('saas_receipts',['invoice_id'=>$invoiceId])->row_array();
            return['id'=>(int)($existingReceipt['id']??0),'receipt_number'=>$existingReceipt['receipt_number']??'','status'=>'paid','idempotent'=>true];
        }
        if($amount>$remaining+0.01){
            throw new RuntimeException('Nominal melebihi sisa tagihan invoice (Rp '.number_format($remaining,0,',','.').').');
        }

        $number='RCT-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4)));
        $newPaid=round($paidSoFar+$amount,2);
        $newBalance=round(max(0,$totalAmount-$newPaid),2);
        $newStatus=$newBalance<=0.001?'paid':'partial';

        $this->master->trans_begin();
        try{
            $this->master->insert('saas_receipts',[
                'invoice_id'=>$invoiceId,
                'receipt_number'=>$number,
                'received_amount'=>$amount,
                'payment_method'=>mb_substr((string)($payload['payment_method']??'bank'),0,40),
                'payment_reference'=>mb_substr((string)($payload['payment_reference']??''),0,120),
                'received_at'=>date('Y-m-d H:i:s'),
                'received_by'=>(int)$actorObj->id,
                'payer_name'=>$payerName?:null,
                'bank_account_label'=>$bankLabel?:null,
                'payment_for_notes'=>$forNotes?:null,
                'signatory_name'=>$signatoryName?:null,
                'signatory_title'=>$signatoryTitle?:null,
                'lifecycle_state'=>'confirmed',
            ]);
            $receiptId=(int)$this->master->insert_id();
            $invUpdate=[
                'status'=>$newStatus,
                'paid_amount'=>$newPaid,
                'balance_due'=>$newBalance,
                'payment_reference'=>mb_substr((string)($payload['payment_reference']??''),0,120),
            ];
            if($newStatus==='paid')$invUpdate['paid_at']=date('Y-m-d H:i:s');
            $this->master->where('id',$invoiceId)->update('saas_invoices_b2b',$invUpdate);
            $this->audit($actorObj,$newStatus==='paid'?'invoice_paid':'invoice_partial_paid','invoice',(string)$invoiceId,'',['receipt_id'=>$receiptId,'amount'=>$amount,'balance_due'=>$newBalance]);
            if(!$this->master->trans_status()||!$this->master->trans_commit())throw new RuntimeException('Pembayaran termin gagal disimpan.');
        }catch(Throwable $e){
            $this->master->trans_rollback();
            throw $e;
        }
        return['id'=>$receiptId,'receipt_number'=>$number,'status'=>$newStatus,'amount'=>$amount,'paid_amount'=>$newPaid,'balance_due'=>$newBalance,'payer_name'=>$payerName,'bank_account_label'=>$bankLabel];
    }

    public function updateBillingLifecycle(string $docType,int $id,string $lifecycleState,array $actor): array
    {
        $actorObj=(object)$actor;
        $this->assertRole($actorObj,['owner','accounting']);
        $docType=strtolower(trim($docType));
        $lifecycleState=strtolower(trim($lifecycleState));
        $tables=['quotation'=>'saas_quotations','invoice'=>'saas_invoices_b2b','receipt'=>'saas_receipts'];
        if(!isset($tables[$docType]))throw new RuntimeException('Tipe dokumen billing tidak valid.');
        if(!in_array($lifecycleState,['draft','confirmed','locked'],true))throw new RuntimeException('Lifecycle state tidak valid.');
        if($id<=0||!$this->master->get_where($tables[$docType],['id'=>$id])->row())throw new RuntimeException('Dokumen billing tidak ditemukan.');
        $this->master->where('id',$id)->update($tables[$docType],['lifecycle_state'=>$lifecycleState]);
        $this->audit($actorObj,'billing_lifecycle_update',$docType,(string)$id,'',['lifecycle_state'=>$lifecycleState]);
        return['doc_type'=>$docType,'id'=>$id,'lifecycle_state'=>$lifecycleState];
    }

    protected function terbilangRupiah(float $amount): string
    {
        $angka=(int)round(abs($amount));
        if($angka===0)return 'Nol Rupiah';
        $baca=['','Satu','Dua','Tiga','Empat','Lima','Enam','Tujuh','Delapan','Sembilan','Sepuluh','Sebelas'];
        $fn=static function(int $n) use (&$fn,$baca): string {
            if($n<12)return $baca[$n];
            if($n<20)return $fn($n-10).' Belas';
            if($n<100)return trim($fn(intdiv($n,10)).' Puluh '.$fn($n%10));
            if($n<200)return trim('Seratus '.$fn($n-100));
            if($n<1000)return trim($fn(intdiv($n,100)).' Ratus '.$fn($n%100));
            if($n<2000)return trim('Seribu '.$fn($n-1000));
            if($n<1000000)return trim($fn(intdiv($n,1000)).' Ribu '.$fn($n%1000));
            if($n<1000000000)return trim($fn(intdiv($n,1000000)).' Juta '.$fn($n%1000000));
            return trim($fn(intdiv($n,1000000000)).' Miliar '.$fn($n%1000000000));
        };
        return trim($fn($angka)).' Rupiah';
    }

    public function exportBillingDocument(string $docType,int $docId,string $format,array $actor): array
    {
        $actorObj=(object)$actor;
        $this->assertRole($actorObj,['owner','accounting']);
        $docType=strtolower(trim($docType));
        $format=strtolower(trim($format));
        if(!in_array($docType,['quotation','invoice','receipt'],true))throw new RuntimeException('Jenis dokumen cetak tidak valid.');
        if(!in_array($format,['html','docx'],true))throw new RuntimeException('Format ekspor harus html atau docx.');

        $this->ci->load->library('Saas_legal_doc_service',null,'saas_legal');
        $profile=$this->getCompanyProfile();
        $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');

        $compName=$esc($profile['company_name']??'Nalarist OS - Integrated School Information System');
        $legalEntity=$esc($profile['legal_entity_name']??'PT Nalarist Digital Edukasi');
        $compAddr=$esc($profile['address']??'Indonesia');
        $compContact=$esc('Telp/WA: '.($profile['phone']??'+62 851-7521-2285').' | Email: '.($profile['email']??'halo@nalarist.id').' | Web: '.($profile['website']??$this->defaultPlatformUrl()));

        $kopHtml='<div class="letterhead">'
            .'<div class="lh-brand">'.$compName.'</div>'
            .'<div class="lh-contact">'.$legalEntity.' &bull; '.$compAddr.'</div>'
            .'<div class="lh-number">'.$compContact.'</div>'
            .'</div>';

        $renderLineItemsTable=function(array $items,array $selectedModules,float $concessionDiscount,string $concessionLabel,float $totalAmount,string $totalLabel='Total Tagihan Awal / Komitmen') use ($esc): string {
            $groups=['A'=>'Setup Cost','B'=>'Yearly / Monthly License Fee','C'=>'Others / Add-Ons & Training'];
            $grouped=['A'=>[],'B'=>[],'C'=>[]];
            foreach($items as $it){
                $g=strtoupper((string)($it['group_code']??'C'));
                if(!isset($grouped[$g]))$g='C';
                $grouped[$g][]=$it;
            }
            $rows='';
            foreach($groups as $gCode=>$gTitle){
                $gItems=$grouped[$gCode];
                if(!$gItems)continue;
                $rows.='<tr><th>'.$esc($gCode).'</th><th>'.$esc($gTitle).'</th><th class="text-right">Price (Rp)</th></tr>';
                foreach($gItems as $idx=>$it){
                    $name=$esc((string)($it['item_name']??'Item'));
                    $subHtml='';
                    $subs=is_array($it['sub_items']??null)?$it['sub_items']:[];
                    if($subs){
                        $subHtml.='<br>';
                        foreach($subs as $sub)$subHtml.='<div style="margin-left:10px">'.$esc((string)$sub).'</div>';
                    }
                    if($gCode==='A'&&$idx===0&&$selectedModules){
                        $subHtml.='<div style="margin-left:10px"><b>Modul Standar Nalarist OS Terpilih ('.count($selectedModules).' Modul):</b> '.$esc(implode(', ',$selectedModules)).'</div>';
                    }
                    $priceText=$esc((string)($it['display_price_text']??'Included'));
                    $rows.='<tr><td>'.($idx+1).'</td><td><b>'.$name.'</b>'.$subHtml.'</td><td class="text-right" align="right"><b>'.$priceText.'</b></td></tr>';
                }
            }
            if(!$rows){
                $rows='<tr><th>No</th><th>Rincian Layanan</th><th class="text-right">Price (Rp)</th></tr>'
                    .'<tr><td>1</td><td>Layanan Platform Nalarist OS (Integrated School Information System)</td><td class="text-right" align="right"><b>Rp '.number_format($totalAmount,2,'.',',').'</b></td></tr>';
            }
            if($concessionDiscount>0){
                $label=$concessionLabel!==''?$concessionLabel:'Special Win-Win Concession / Potongan Khusus';
                $rows.='<tr><td>-</td><td><b>'.$esc($label).'</b></td><td class="text-right" align="right"><b>(Rp '.number_format($concessionDiscount,2,'.',',').')</b></td></tr>';
            }
            $rows.='<tr><th colspan="2" class="text-right" align="right">'.$esc($totalLabel).'</th><th class="text-right" align="right">Rp '.number_format($totalAmount,2,'.',',').'</th></tr>';
            return '<table><tbody>'.$rows.'</tbody></table>';
        };

        $title='';$content='';$baseFilename='Dokumen-NalaristOS';

        if($docType==='quotation'){
            $q=$this->master->get_where('saas_quotations',['id'=>$docId])->row_array();
            if(!$q)throw new RuntimeException('Quotation tidak ditemukan.');
            $tenant=!empty($q['tenant_id'])?$this->master->get_where('saas_tenants',['id'=>(int)$q['tenant_id']])->row_array():null;
            $lead=!empty($q['lead_id'])?$this->master->get_where('saas_leads',['id'=>(int)$q['lead_id']])->row_array():null;
            $school=$q['school_name']??($tenant['nama_sekolah']??($lead['nama_sekolah']??'Sekolah Mitra'));
            $addr=$q['recipient_address']??($lead['address']??'—');
            $phone=$q['recipient_phone']??($lead['no_wa']??'—');
            $att=$q['attention_to']??($lead['attention_to']??($lead['nama_pic']??'Kepala Sekolah / Pimpinan Yayasan'));
            $cc=$q['cc_to']??($lead['cc_to']??'Bendahara / Wakasek Kurikulum / Operator');
            $subject=$q['subject_title']??'Quotation For Nalarist OS - Integrated School Information System';
            $items=json_decode((string)($q['line_items_json']??'[]'),true)?:[];
            $modules=json_decode((string)($q['selected_modules_json']??'[]'),true)?:[];
            $total=(float)($q['final_amount']>0?$q['final_amount']:((float)$q['setup_amount']+(float)$q['subscription_amount']+(float)$q['ai_topup_amount']));
            $disc=(float)($q['concession_discount']??0)+(float)($q['discount_amount']??0);
            $terms=$q['terms_conditions']??($profile['default_quotation_terms']??'');
            $sigName=$q['signatory_name']??($profile['default_signatory_name']??'Dedi Sukmana');
            $sigTitle=$q['signatory_title']??($profile['default_signatory_title']??'Founder & Sales Marketing Director');

            $metaTbl='<table class="meta-table"><tbody>'
                .'<tr class="meta-row"><th style="width:22%">Quotation No</th><td><b>'.$esc($q['quotation_number']).'</b></td><th style="width:18%">Date</th><td>'.$esc(date('d F Y',strtotime((string)$q['created_at']))).'</td></tr>'
                .'<tr class="meta-row"><th>To</th><td colspan="3"><b>'.$esc($school).'</b><br>'.$esc($addr).'<br>Telp/WA: '.$esc($phone).'</td></tr>'
                .'<tr class="meta-row"><th>Attention To</th><td>'.$esc($att).'</td><th>Cc</th><td>'.$esc($cc).'</td></tr>'
                .'</tbody></table>';

            $termsHtml='';
            foreach(preg_split('/\r\n|\n|\r/',trim((string)$terms))?:[] as $line){
                $line=trim($line);
                if($line!=='')$termsHtml.='<li>'.$esc(preg_replace('/^\d+\.\s*/','',$line)).'</li>';
            }
            $signTbl='<table class="sign-table"><tbody><tr class="sign-row">'
                .'<td align="left" style="text-align:left">On Behalf of <b>'.$compName.'</b><br><br><br><br><u><b>'.$esc($sigName).'</b></u><br>'.$esc($sigTitle).'<br>Email: '.$esc($profile['email']??'halo@nalarist.id').' | WA: '.$esc($profile['phone']??'+62 851-7521-2285').'</td>'
                .'<td><b>Persetujuan Sekolah / Yayasan</b><br><span class="materai">[ Tanda Tangan &amp; Stempel ]</span><br><br><br><u><b>'.$esc($att).'</b></u><br>'.$esc($school).'</td>'
                .'</tr></tbody></table>';

            $title=$q['quotation_number'].' — '.$school;
            $baseFilename=preg_replace('/[^A-Za-z0-9_-]/','-',$q['quotation_number']);
            $content=$kopHtml.$metaTbl.'<div class="title"><h1>'.$esc($subject).'</h1></div>'
                .$renderLineItemsTable($items,$modules,$disc,(string)($q['concession_label']??''),$total)
                .($termsHtml!==''?'<h2>Term &amp; Condition:</h2><ol>'.$termsHtml.'</ol>':'')
                .$signTbl;
        }elseif($docType==='invoice'){
            $inv=$this->master->get_where('saas_invoices_b2b',['id'=>$docId])->row_array();
            if(!$inv)throw new RuntimeException('Invoice tidak ditemukan.');
            $tenant=!empty($inv['tenant_id'])?$this->master->get_where('saas_tenants',['id'=>(int)$inv['tenant_id']])->row_array():null;
            $lead=!empty($inv['lead_id'])?$this->master->get_where('saas_leads',['id'=>(int)$inv['lead_id']])->row_array():null;
            $school=$inv['school_name']??($tenant['nama_sekolah']??($lead['nama_sekolah']??'Sekolah Mitra'));
            $addr=$inv['recipient_address']??($lead['address']??'—');
            $phone=$inv['recipient_phone']??($lead['no_wa']??'—');
            $att=$inv['attention_to']??($lead['attention_to']??($lead['nama_pic']??'Kepala Sekolah / Bendahara'));
            $cc=$inv['cc_to']??($lead['cc_to']??'—');
            $items=json_decode((string)($inv['line_items_json']??'[]'),true)?:[];
            $modules=json_decode((string)($inv['selected_modules_json']??'[]'),true)?:[];
            $total=(float)($inv['total_amount']??0);
            $paid=(float)($inv['paid_amount']??0);
            $balance=$inv['balance_due']>0?(float)$inv['balance_due']:max(0,$total-$paid);
            $sigName=$inv['signatory_name']??($profile['default_signatory_name']??'Dedi Sukmana');
            $sigTitle=$inv['signatory_title']??($profile['default_signatory_title']??'Founder & Sales Marketing Director');

            $metaTbl='<table class="meta-table"><tbody>'
                .'<tr class="meta-row"><th style="width:22%">INVOICE No</th><td><b>'.$esc($inv['invoice_number']).'</b></td><th style="width:20%">Tanggal / Jatuh Tempo</th><td>'.$esc(date('d M Y',strtotime((string)$inv['created_at']))).' / <b>'.$esc($inv['due_date']??'—').'</b></td></tr>'
                .'<tr class="meta-row"><th>To</th><td colspan="3"><b>'.$esc($school).'</b><br>'.$esc($addr).'<br>Telp/WA: '.$esc($phone).'</td></tr>'
                .'<tr class="meta-row"><th>Attention To</th><td>'.$esc($att).'</td><th>Cc</th><td>'.$esc($cc).'</td></tr>'
                .'<tr class="meta-row"><th>Skema / Termin</th><td>'.$esc($inv['payment_term_label']??$inv['termin']).'</td><th>Status / Lifecycle</th><td><b>'.strtoupper($esc($inv['status'])).'</b> ('.strtoupper($esc($inv['lifecycle_state']??'draft')).')</td></tr>'
                .'</tbody></table>';

            $summaryTbl='<table><tbody>'
                .'<tr><th style="width:70%;text-align:right" align="right">Total Tagihan Invoice</th><th class="text-right" align="right">Rp '.number_format($total,2,'.',',').'</th></tr>'
                .'<tr><td class="text-right" align="right">Sudah Dibayar</td><td class="text-right" align="right">Rp '.number_format($paid,2,'.',',').'</td></tr>'
                .'<tr><th class="text-right" align="right">Sisa Tagihan (Balance Due)</th><th class="text-right" align="right">Rp '.number_format($balance,2,'.',',').'</th></tr>'
                .'</tbody></table>';

            $bankTbl='<table class="meta-table"><tbody>'
                .'<tr class="meta-row"><th colspan="2">Informasi Rekening Pembayaran Resmi (Single Billing)</th></tr>'
                .'<tr class="meta-row"><th style="width:32%">Bank</th><td>'.$esc($profile['bank_name']??'—').'</td></tr>'
                .'<tr class="meta-row"><th>Nomor Rekening</th><td><b>'.$esc($profile['bank_account_no']??'—').'</b></td></tr>'
                .'<tr class="meta-row"><th>Atas Nama</th><td>'.$esc($profile['bank_account_holder']??$legalEntity).'</td></tr>'
                .'<tr class="meta-row"><th>NPWP</th><td>'.$esc($profile['npwp']??'—').'</td></tr>'
                .'</tbody></table>';

            $signTbl='<table class="sign-table"><tbody><tr class="sign-row">'
                .'<td><b>Diterbitkan Oleh</b><br>'.$legalEntity.'<br><br><br><br><u><b>'.$esc($sigName).'</b></u><br>'.$esc($sigTitle).'</td>'
                .'<td><b>Diverifikasi Keuangan</b><br>Bagian Penagihan Nalarist OS<br><br><br><br>________________________<br>Accounting Official</td>'
                .'</tr></tbody></table>';

            $title='INVOICE '.$inv['invoice_number'].' — '.$school;
            $baseFilename=preg_replace('/[^A-Za-z0-9_-]/','-',$inv['invoice_number']);
            $content=$kopHtml.'<div class="title"><h1>OFFICIAL INVOICE / TAGIHAN RESMI</h1><p>'.$esc($inv['subject_title']??'Tagihan Layanan Nalarist OS').'</p></div>'
                .$metaTbl.$renderLineItemsTable($items,$modules,0,'',$total,'Subtotal Rincian Layanan').$summaryTbl.$bankTbl.$signTbl;
        }else{
            $rec=$this->master->get_where('saas_receipts',['id'=>$docId])->row_array();
            if(!$rec)throw new RuntimeException('Official Receipt tidak ditemukan.');
            $inv=$this->master->get_where('saas_invoices_b2b',['id'=>(int)$rec['invoice_id']])->row_array()?:[];
            $tenant=!empty($inv['tenant_id'])?$this->master->get_where('saas_tenants',['id'=>(int)$inv['tenant_id']])->row_array():null;
            $lead=!empty($inv['lead_id'])?$this->master->get_where('saas_leads',['id'=>(int)$inv['lead_id']])->row_array():null;
            $payer=$rec['payer_name']??($inv['school_name']??($tenant['nama_sekolah']??($lead['nama_sekolah']??'Sekolah Mitra')));
            $amt=(float)($rec['received_amount']??0);
            $terbilang=$this->terbilangRupiah($amt);
            $forNotes=$rec['payment_for_notes']??('Pembayaran Invoice '.($inv['invoice_number']??''));
            $bankLabel=$rec['bank_account_label']??(($profile['bank_name']??'').' '.($profile['bank_account_no']??''));
            $sigName=$rec['signatory_name']??($profile['default_signatory_name']??'Dedi Sukmana');
            $sigTitle=$rec['signatory_title']??($profile['default_signatory_title']??'Founder & Sales Marketing Director');

            $receiptTbl='<table class="meta-table"><tbody>'
                .'<tr class="meta-row"><th style="width:32%">Receipt No</th><td><b>'.$esc($rec['receipt_number']).'</b></td></tr>'
                .'<tr class="meta-row"><th>Tanggal Pembayaran</th><td>'.$esc(date('d F Y H:i',strtotime((string)$rec['received_at']))).'</td></tr>'
                .'<tr class="meta-row"><th>Telah Terima Dari</th><td><b>'.$esc($payer).'</b></td></tr>'
                .'<tr class="meta-row"><th>Sejumlah Uang</th><td><b>Rp '.number_format($amt,2,'.',',').'</b><br><i>(Terbilang: '.$esc($terbilang).')</i></td></tr>'
                .'<tr class="meta-row"><th>Untuk Pembayaran</th><td>'.$esc($forNotes).'</td></tr>'
                .'<tr class="meta-row"><th>Metode &amp; Rekening Tujuan</th><td>'.strtoupper($esc($rec['payment_method'])).' &mdash; '.$esc($bankLabel).' (Ref: '.$esc($rec['payment_reference']?:'—').')</td></tr>'
                .'<tr class="meta-row"><th>Status Pembayaran</th><td><b>'.(($inv['status']??'paid')==='paid'?'PAID / LUNAS':'PARTIAL / TERMIN DITERIMA').'</b></td></tr>'
                .'</tbody></table>';

            $signTbl='<table class="sign-table"><tbody><tr class="sign-row">'
                .'<td><b>Penyetor / Pihak Sekolah</b><br><br><br><br><u><b>'.$esc($payer).'</b></u><br>Bendahara / Kepala Sekolah</td>'
                .'<td><b>Penerima Resmi</b><br>'.$legalEntity.'<br><br><br><br><u><b>'.$esc($sigName).'</b></u><br>'.$esc($sigTitle).'</td>'
                .'</tr></tbody></table>';

            $title='OFFICIAL RECEIPT '.$rec['receipt_number'].' — '.$payer;
            $baseFilename=preg_replace('/[^A-Za-z0-9_-]/','-',$rec['receipt_number']);
            $content=$kopHtml.'<div class="title"><h1>OFFICIAL RECEIPT / KWITANSI PEMBAYARAN RESMI</h1></div>'.$receiptTbl.$signTbl;
        }

        $html=$this->ci->saas_legal->officialHtmlDocument($title,$content,'',$baseFilename.'.html');
        if($format==='html'){
            return['doc_type'=>$docType,'id'=>$docId,'format'=>'html','filename'=>$baseFilename.'.html','html'=>$html];
        }
        $bytes=$this->ci->saas_legal->renderHtmlToDocxBytes($title,$html);
        return['doc_type'=>$docType,'id'=>$docId,'format'=>'docx','filename'=>$baseFilename.'.docx','mime'=>'application/vnd.openxmlformats-officedocument.wordprocessingml.document','bytes'=>$bytes];
    }

    // =========================================================================
    // FASE 3: HR CORE, ATTENDANCE/KPI & 2-COLUMN PAYSLIP (ID003) — SCHEMA v7
    // =========================================================================

    protected function ensurePhase3HrPayslipSchema(): void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_staff_profiles (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NULL,
            staff_no VARCHAR(40) NOT NULL,
            full_name VARCHAR(150) NOT NULL,
            division VARCHAR(80) NOT NULL DEFAULT 'OPERATIONS',
            position VARCHAR(150) NOT NULL DEFAULT 'Staff',
            ktp_no VARCHAR(60) NULL,
            bank_name VARCHAR(80) NULL,
            bank_account_no VARCHAR(80) NULL,
            bpjs_tk_no VARCHAR(80) NULL,
            bpjs_kes_no VARCHAR(80) NULL,
            npwp VARCHAR(80) NULL,
            base_salary DECIMAL(14,2) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_staff_no(staff_no),
            KEY idx_staff_user(user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->master->query("CREATE TABLE IF NOT EXISTS saas_staff_attendance (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id INT UNSIGNED NOT NULL,
            staff_name VARCHAR(150) NOT NULL,
            work_date DATE NOT NULL,
            clock_in DATETIME NULL,
            clock_out DATETIME NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'present',
            notes VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_user_work_date(user_id, work_date),
            KEY idx_work_date(work_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        if ($this->master->table_exists('saas_payroll')) {
            $cols = [];
            foreach ($this->master->query('SHOW COLUMNS FROM saas_payroll')->result() as $c) {
                $cols[strtolower((string)$c->Field)] = true;
            }
            $alter = [
                'staff_profile_id' => 'ADD COLUMN staff_profile_id INT UNSIGNED NULL AFTER employee_id',
                'staff_no' => 'ADD COLUMN staff_no VARCHAR(40) NULL AFTER staff_profile_id',
                'division' => 'ADD COLUMN division VARCHAR(80) NULL AFTER staff_no',
                'position' => 'ADD COLUMN position VARCHAR(150) NULL AFTER division',
                'items_json' => 'ADD COLUMN items_json LONGTEXT NULL AFTER position',
                'employer_contribution_total' => 'ADD COLUMN employer_contribution_total DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER gross_salary',
                'kasbon_deduction' => 'ADD COLUMN kasbon_deduction DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER deduction',
                'payslip_number' => 'ADD COLUMN payslip_number VARCHAR(60) NULL AFTER ym',
                'bank_info' => 'ADD COLUMN bank_info VARCHAR(190) NULL AFTER payslip_number',
                'ktp_no' => 'ADD COLUMN ktp_no VARCHAR(60) NULL AFTER bank_info',
                'bpjs_tk_no' => 'ADD COLUMN bpjs_tk_no VARCHAR(80) NULL AFTER ktp_no',
                'bpjs_kes_no' => 'ADD COLUMN bpjs_kes_no VARCHAR(80) NULL AFTER bpjs_tk_no',
                'npwp' => 'ADD COLUMN npwp VARCHAR(80) NULL AFTER bpjs_kes_no',
            ];
            foreach ($alter as $col => $sql) {
                if (!isset($cols[$col])) {
                    $this->master->query("ALTER TABLE saas_payroll {$sql}");
                }
            }
        }

        // Seed initial staff profiles dynamically from existing saas_owner_users if empty
        $count = (int)$this->master->count_all('saas_staff_profiles');
        if ($count === 0 && $this->master->table_exists('saas_owner_users')) {
            $users = $this->master->order_by('id', 'ASC')->limit(20)->get('saas_owner_users')->result();
            $idx = 1;
            foreach ($users as $u) {
                $role = strtolower((string)($u->role ?? 'staff_ops'));
                $div = $role === 'owner' ? 'EXECUTIVE' : ($role === 'accounting' ? 'FINANCE' : 'OPERATIONS');
                $pos = $role === 'owner' ? 'Founder & Sales Marketing Director' : ($role === 'accounting' ? 'Finance & Accounting Manager' : 'Operations & Support Specialist');
                $staffNo = 'ID' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $this->master->insert('saas_staff_profiles', [
                    'user_id' => (int)$u->id,
                    'staff_no' => $staffNo,
                    'full_name' => mb_substr((string)($u->nama ?? $u->username ?? 'Staff ' . $idx), 0, 150),
                    'division' => $div,
                    'position' => $pos,
                    'is_active' => 1,
                ]);
                $idx++;
            }
        }
    }

    public function listStaffProfiles(object $actor): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        $role = strtolower((string)$actor->role);
        if (!$this->master->table_exists('saas_staff_profiles')) return [];
        $q = $this->master->from('saas_staff_profiles')->order_by('staff_no', 'ASC');
        if ($role === 'staff_ops') {
            $q->where('user_id', (int)$actor->id);
        }
        return $q->get()->result_array();
    }

    public function saveStaffProfile(object $actor, array $payload): array
    {
        $this->assertRole($actor, ['owner', 'accounting']);
        $id = (int)($payload['id'] ?? 0);
        $staffNo = strtoupper(trim((string)($payload['staff_no'] ?? '')));
        $fullName = trim((string)($payload['full_name'] ?? ''));
        if ($fullName === '') throw new RuntimeException('Nama lengkap staf wajib diisi.');
        if ($staffNo === '') {
            $next = (int)$this->master->count_all('saas_staff_profiles') + 1;
            $staffNo = 'ID' . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
        }
        $data = [
            'user_id' => !empty($payload['user_id']) ? (int)$payload['user_id'] : null,
            'staff_no' => mb_substr($staffNo, 0, 40),
            'full_name' => mb_substr($fullName, 0, 150),
            'division' => mb_substr(strtoupper(trim((string)($payload['division'] ?? 'OPERATIONS'))), 0, 80),
            'position' => mb_substr(trim((string)($payload['position'] ?? 'Staff')), 0, 150),
            'ktp_no' => trim((string)($payload['ktp_no'] ?? '')) ?: null,
            'bank_name' => trim((string)($payload['bank_name'] ?? '')) ?: null,
            'bank_account_no' => trim((string)($payload['bank_account_no'] ?? '')) ?: null,
            'bpjs_tk_no' => trim((string)($payload['bpjs_tk_no'] ?? '')) ?: null,
            'bpjs_kes_no' => trim((string)($payload['bpjs_kes_no'] ?? '')) ?: null,
            'npwp' => trim((string)($payload['npwp'] ?? '')) ?: null,
            'base_salary' => max(0, round((float)($payload['base_salary'] ?? 0), 2)),
            'is_active' => array_key_exists('is_active', $payload) ? (!empty($payload['is_active']) ? 1 : 0) : 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($id > 0) {
            $existing = $this->master->get_where('saas_staff_profiles', ['id' => $id])->row_array();
            if (!$existing) throw new RuntimeException('Profil staf tidak ditemukan.');
            $this->master->where('id', $id)->update('saas_staff_profiles', $data);
        } else {
            $dup = $this->master->get_where('saas_staff_profiles', ['staff_no' => $data['staff_no']])->row_array();
            if ($dup) {
                $id = (int)$dup['id'];
                $this->master->where('id', $id)->update('saas_staff_profiles', $data);
            } else {
                $this->master->insert('saas_staff_profiles', $data);
                $id = (int)$this->master->insert_id();
            }
        }
        $this->audit($actor, 'staff_profile_save', 'staff_profile', (string)$id, 'Profil staf disimpan: ' . $data['staff_no'], ['staff_no' => $data['staff_no']]);
        return $this->master->get_where('saas_staff_profiles', ['id' => $id])->row_array();
    }

    public function clockStaffAttendance(object $actor, array $payload): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        $action = strtolower(trim((string)($payload['action'] ?? 'clock_in')));
        if (!in_array($action, ['clock_in', 'clock_out'], true)) {
            throw new RuntimeException('Aksi kehadiran harus clock_in atau clock_out.');
        }
        $workDate = trim((string)($payload['work_date'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) $workDate = date('Y-m-d');
        $status = trim((string)($payload['status'] ?? 'present'));
        if (!in_array($status, ['present', 'remote', 'field_visit', 'leave'], true)) $status = 'present';
        $notes = mb_substr(trim((string)($payload['notes'] ?? '')), 0, 255);
        $now = date('Y-m-d H:i:s');
        $userId = (int)$actor->id;

        $existing = $this->master->get_where('saas_staff_attendance', ['user_id' => $userId, 'work_date' => $workDate])->row_array();
        if ($existing) {
            $upd = ['status' => $status];
            if ($notes !== '') $upd['notes'] = $notes;
            if ($action === 'clock_in' && empty($existing['clock_in'])) $upd['clock_in'] = $now;
            if ($action === 'clock_out') $upd['clock_out'] = $now;
            $this->master->where('id', (int)$existing['id'])->update('saas_staff_attendance', $upd);
            $rowId = (int)$existing['id'];
        } else {
            $this->master->insert('saas_staff_attendance', [
                'user_id' => $userId,
                'staff_name' => mb_substr((string)$actor->nama, 0, 150),
                'work_date' => $workDate,
                'clock_in' => $action === 'clock_in' ? $now : $now,
                'clock_out' => $action === 'clock_out' ? $now : null,
                'status' => $status,
                'notes' => $notes ?: null,
            ]);
            $rowId = (int)$this->master->insert_id();
        }
        $this->audit($actor, 'staff_attendance_' . $action, 'attendance', (string)$rowId, 'Kehadiran staf ' . $action . ' (' . $workDate . ')');
        return $this->master->get_where('saas_staff_attendance', ['id' => $rowId])->row_array();
    }

    public function staffAttendanceAndKpi(object $actor, string $ym = ''): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        $role = strtolower((string)$actor->role);
        $ym = preg_match('/^\d{4}-\d{2}$/', $ym) ? $ym : date('Y-m');
        $like = $ym . '%';

        $attQ = $this->master->from('saas_staff_attendance')->like('work_date', $ym, 'after')->order_by('work_date', 'DESC')->order_by('id', 'DESC');
        if ($role === 'staff_ops') $attQ->where('user_id', (int)$actor->id);
        $attendance = $attQ->limit(200)->get()->result_array();

        $profiles = $this->listStaffProfiles($actor);
        $kpiRows = [];
        foreach ($profiles as $p) {
            $uid = (int)($p['user_id'] ?? 0);
            $daysPresent = 0;
            foreach ($attendance as $a) {
                if ((int)$a['user_id'] === $uid) $daysPresent++;
            }
            $crmCount = 0;
            if ($uid > 0 && $this->master->table_exists('saas_crm_activities')) {
                $crmRow = $this->master->query('SELECT COUNT(*) c FROM saas_crm_activities WHERE created_by=? AND created_at LIKE ?', [$uid, $like])->row();
                $crmCount = (int)($crmRow->c ?? 0);
            }
            $ticketCount = 0;
            if ($uid > 0 && $this->master->table_exists('saas_helpdesk_messages')) {
                $tRow = $this->master->query('SELECT COUNT(DISTINCT ticket_id) c FROM saas_helpdesk_messages WHERE sender_type="saas_staff" AND created_at LIKE ?', [$like])->row();
                $ticketCount = (int)($tRow->c ?? 0);
            }
            // Weighted KPI (max 100): Attendance up to 50 pts (22 workdays), CRM follow-ups up to 25 pts, Helpdesk replies up to 25 pts
            $attScore = min(50, round(($daysPresent / 22) * 50, 1));
            $crmScore = min(25, $crmCount * 5);
            $tktScore = min(25, $ticketCount * 5);
            $kpiRows[] = [
                'staff_profile_id' => (int)$p['id'],
                'user_id' => $uid,
                'staff_no' => $p['staff_no'],
                'full_name' => $p['full_name'],
                'division' => $p['division'],
                'position' => $p['position'],
                'ym' => $ym,
                'days_present' => $daysPresent,
                'crm_activities_count' => $crmCount,
                'tickets_handled_count' => $ticketCount,
                'kpi_score' => round($attScore + $crmScore + $tktScore, 1),
            ];
        }

        return ['ym' => $ym, 'attendance' => $attendance, 'kpi' => $kpiRows];
    }

    public function listPayrolls(object $actor, string $ym = ''): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        if (!$this->master->table_exists('saas_payroll')) return [];
        $role = strtolower((string)$actor->role);
        $q = $this->master->from('saas_payroll')->order_by('ym', 'DESC')->order_by('id', 'DESC');
        if ($role === 'staff_ops') {
            $q->where('employee_id', (int)$actor->id);
        }
        if (preg_match('/^\d{4}-\d{2}$/', $ym)) {
            $q->where('ym', $ym);
        }
        $rows = $q->limit(100)->get()->result_array();
        foreach ($rows as &$r) {
            $r['items'] = !empty($r['items_json']) ? (json_decode((string)$r['items_json'], true) ?: null) : null;
        }
        unset($r);
        return $rows;
    }

    public function saveDetailedPayroll(object $actor, array $payload): array
    {
        $this->assertRole($actor, ['owner', 'accounting']);
        $profile = null;
        if (!empty($payload['staff_profile_id'])) {
            $profile = $this->master->get_where('saas_staff_profiles', ['id' => (int)$payload['staff_profile_id']])->row_array();
        }
        $employeeId = (int)($payload['employee_id'] ?? ($profile['user_id'] ?? ($profile['id'] ?? 0)));
        $employeeName = trim((string)($payload['employee_name'] ?? ($profile['full_name'] ?? '')));
        $ym = trim((string)($payload['ym'] ?? date('Y-m')));
        if (!preg_match('/^\d{4}-\d{2}$/', $ym)) $ym = date('Y-m');
        if ($employeeId <= 0 || $employeeName === '') {
            throw new RuntimeException('Payroll membutuhkan karyawan (employee_id / staff_profile_id) dan nama.');
        }

        $incomeItems = is_array($payload['income_items'] ?? null) ? $payload['income_items'] : [];
        $empContribItems = is_array($payload['employer_contribution_items'] ?? null) ? $payload['employer_contribution_items'] : [];
        $deductionItems = is_array($payload['deduction_items'] ?? null) ? $payload['deduction_items'] : [];

        $cleanItems = static function (array $list): array {
            $out = [];
            foreach ($list as $item) {
                if (!is_array($item)) continue;
                $label = trim((string)($item['label'] ?? ''));
                $amt = round(max(0, (float)($item['amount'] ?? 0)), 2);
                if ($label !== '') $out[] = ['label' => mb_substr($label, 0, 120), 'amount' => $amt];
            }
            return $out;
        };

        $incomeClean = $cleanItems($incomeItems);
        $empContribClean = $cleanItems($empContribItems);
        $deductionClean = $cleanItems($deductionItems);

        // Optional automatic kasbon deduction from unpaid/paid-unsettled saas_travel_advances
        $kasbonDeduction = round(max(0, (float)($payload['kasbon_deduction'] ?? 0)), 2);
        if (!empty($payload['auto_deduct_kasbon']) && $kasbonDeduction <= 0 && $this->master->table_exists('saas_travel_advances')) {
            $kRow = $this->master->query("SELECT COALESCE(SUM(advance_amount),0) total FROM saas_travel_advances WHERE employee_id=? AND status='paid'", [$employeeId])->row();
            $kasbonDeduction = round((float)($kRow->total ?? 0), 2);
        }
        if ($kasbonDeduction > 0) {
            $hasKasbonLine = false;
            foreach ($deductionClean as $d) {
                if (stripos($d['label'], 'kasbon') !== false) { $hasKasbonLine = true; break; }
            }
            if (!$hasKasbonLine) {
                $deductionClean[] = ['label' => 'Potongan Kasbon Dinas', 'amount' => $kasbonDeduction];
            }
        }

        $gross = !empty($incomeClean)
            ? round(array_sum(array_column($incomeClean, 'amount')), 2)
            : round(max(0, (float)($payload['gross_salary'] ?? 0)), 2);
        if (empty($incomeClean) && $gross > 0) {
            $incomeClean[] = ['label' => 'Basic Salary', 'amount' => $gross];
        }
        $empContribTotal = round(array_sum(array_column($empContribClean, 'amount')), 2);
        $deduction = !empty($deductionClean)
            ? round(array_sum(array_column($deductionClean, 'amount')), 2)
            : round(max(0, (float)($payload['deduction'] ?? 0)), 2);
        if (empty($deductionClean) && $deduction > 0) {
            $deductionClean[] = ['label' => 'Potongan Lain-lain', 'amount' => $deduction];
        }
        if ($gross <= 0) throw new RuntimeException('Total penghasilan (Basic Salary / Income) harus lebih dari 0.');
        $net = round(max(0, $gross - $deduction), 2);

        $staffNo = trim((string)($payload['staff_no'] ?? ($profile['staff_no'] ?? ('ID' . str_pad((string)$employeeId, 3, '0', STR_PAD_LEFT)))));
        $division = trim((string)($payload['division'] ?? ($profile['division'] ?? 'OPERATIONS')));
        $position = trim((string)($payload['position'] ?? ($profile['position'] ?? 'Staff')));
        $bankInfo = trim((string)($payload['bank_info'] ?? trim(($profile['bank_name'] ?? '') . ' ' . ($profile['bank_account_no'] ?? ''))));
        $ktpNo = trim((string)($payload['ktp_no'] ?? ($profile['ktp_no'] ?? '')));
        $bpjsTk = trim((string)($payload['bpjs_tk_no'] ?? ($profile['bpjs_tk_no'] ?? '')));
        $bpjsKes = trim((string)($payload['bpjs_kes_no'] ?? ($profile['bpjs_kes_no'] ?? '')));
        $npwp = trim((string)($payload['npwp'] ?? ($profile['npwp'] ?? '')));

        $itemsJson = json_encode([
            'income' => $incomeClean,
            'employer_contribution' => $empContribClean,
            'deduction' => $deductionClean,
            'notes' => trim((string)($payload['notes'] ?? '')),
        ], JSON_UNESCAPED_UNICODE);

        $existing = $this->master->get_where('saas_payroll', ['employee_id' => $employeeId, 'ym' => $ym])->row_array();
        $journal = null;
        if ($existing) {
            $id = (int)$existing['id'];
            $payslipNo = $existing['payslip_number'] ?: ('PSL-' . str_replace('-', '', $ym) . '-' . $staffNo);
            $this->master->where('id', $id)->update('saas_payroll', [
                'employee_name' => mb_substr($employeeName, 0, 120),
                'staff_profile_id' => $profile ? (int)$profile['id'] : ($existing['staff_profile_id'] ?? null),
                'staff_no' => mb_substr($staffNo, 0, 40),
                'division' => mb_substr($division, 0, 80),
                'position' => mb_substr($position, 0, 150),
                'items_json' => $itemsJson,
                'gross_salary' => $gross,
                'employer_contribution_total' => $empContribTotal,
                'deduction' => $deduction,
                'kasbon_deduction' => $kasbonDeduction,
                'net_salary' => $net,
                'payslip_number' => $payslipNo,
                'bank_info' => $bankInfo ?: null,
                'ktp_no' => $ktpNo ?: null,
                'bpjs_tk_no' => $bpjsTk ?: null,
                'bpjs_kes_no' => $bpjsKes ?: null,
                'npwp' => $npwp ?: null,
            ]);
        } else {
            $res = $this->ci->saas_accounting->payroll($actor, [
                'employee_id' => $employeeId,
                'employee_name' => $employeeName,
                'ym' => $ym,
                'gross_salary' => $gross,
                'deduction' => $deduction,
            ]);
            $id = (int)$res['id'];
            $journal = $res['journal'] ?? null;
            $payslipNo = 'PSL-' . str_replace('-', '', $ym) . '-' . $staffNo;
            $this->master->where('id', $id)->update('saas_payroll', [
                'staff_profile_id' => $profile ? (int)$profile['id'] : null,
                'staff_no' => mb_substr($staffNo, 0, 40),
                'division' => mb_substr($division, 0, 80),
                'position' => mb_substr($position, 0, 150),
                'items_json' => $itemsJson,
                'employer_contribution_total' => $empContribTotal,
                'kasbon_deduction' => $kasbonDeduction,
                'payslip_number' => $payslipNo,
                'bank_info' => $bankInfo ?: null,
                'ktp_no' => $ktpNo ?: null,
                'bpjs_tk_no' => $bpjsTk ?: null,
                'bpjs_kes_no' => $bpjsKes ?: null,
                'npwp' => $npwp ?: null,
            ]);
        }

        $row = $this->master->get_where('saas_payroll', ['id' => $id])->row_array();
        $row['items'] = json_decode((string)$row['items_json'], true);
        if ($journal !== null) $row['journal'] = $journal;
        return $row;
    }

    public function exportPayslipDocument(int $payrollId, string $format, object $actor): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        $format = strtolower(trim($format)) === 'docx' ? 'docx' : 'html';
        $row = $this->master->get_where('saas_payroll', ['id' => $payrollId])->row_array();
        if (!$row) throw new RuntimeException('Data slip gaji tidak ditemukan.');
        if (strtolower((string)$actor->role) === 'staff_ops' && (int)$row['employee_id'] !== (int)$actor->id) {
            throw new RuntimeException('FORBIDDEN');
        }

        $this->ci->load->library('Saas_legal_doc_service', null, 'saas_legal');
        $profile = $this->getCompanyProfile();
        $esc = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $fmtMoney = static fn(float $n): string => number_format($n, 2, '.', ',');

        $companyName = $esc($profile['company_name'] ?? 'Nalarist OS');
        $legalEntity = $esc($profile['legal_entity_name'] ?? 'PT Nalarist Digital Edukasi');
        $address = $esc($profile['address'] ?? 'Indonesia');
        $phone = $esc($profile['phone'] ?? ($profile['whatsapp'] ?? ''));
        $email = $esc($profile['email'] ?? '');
        $kopHtml = '<div class="kop"><h2>' . $legalEntity . '</h2><p>' . $companyName . ' &bull; ' . $address . '</p><p>Telp/WA: ' . $phone . ' | Email: ' . $email . '</p></div>';

        $items = !empty($row['items_json']) ? (json_decode((string)$row['items_json'], true) ?: []) : [];
        $income = is_array($items['income'] ?? null) && !empty($items['income'])
            ? $items['income']
            : [['label' => 'Basic Salary', 'amount' => (float)$row['gross_salary']]];
        $empContrib = is_array($items['employer_contribution'] ?? null) ? $items['employer_contribution'] : [];
        $deduction = is_array($items['deduction'] ?? null) && !empty($items['deduction'])
            ? $items['deduction']
            : ((float)$row['deduction'] > 0 ? [['label' => 'Deduction', 'amount' => (float)$row['deduction']]] : []);

        $monthLabel = date('F Y', strtotime(((string)$row['ym']) . '-01'));
        $staffNo = $row['staff_no'] ?: ('ID' . str_pad((string)$row['employee_id'], 3, '0', STR_PAD_LEFT));
        $gross = (float)$row['gross_salary'];
        $dedTotal = (float)$row['deduction'];
        $net = (float)$row['net_salary'];

        $identityTbl = '<table class="meta-table"><tbody>'
            . '<tr class="meta-row"><th style="width:18%">Name</th><td style="width:32%"><b>' . $esc($row['employee_name']) . '</b></td><th style="width:18%">Month / Year</th><td style="width:32%"><b>' . $esc($monthLabel) . '</b></td></tr>'
            . '<tr class="meta-row"><th>Division</th><td>' . $esc($row['division'] ?: 'OPERATIONS') . '</td><th>Staff No</th><td><b>' . $esc($staffNo) . '</b></td></tr>'
            . '<tr class="meta-row"><th>Position</th><td>' . $esc($row['position'] ?: 'Staff') . '</td><th>KTP No</th><td>' . $esc($row['ktp_no'] ?: '—') . '</td></tr>'
            . '</tbody></table>';

        // Build side-by-side 2-column rows (Income & Employer Contribution on Left | Deduction & Summary on Right)
        $leftRows = [];
        foreach ($income as $i) {
            $leftRows[] = ['label' => (string)$i['label'], 'val' => $fmtMoney((float)$i['amount']), 'bold' => false];
        }
        if (!empty($empContrib)) {
            $leftRows[] = ['label' => 'EMPLOYER CONTRIBUTION', 'val' => '', 'bold' => true];
            foreach ($empContrib as $ec) {
                $leftRows[] = ['label' => (string)$ec['label'], 'val' => $fmtMoney((float)$ec['amount']), 'bold' => false];
            }
        }
        $rightRows = [];
        foreach ($deduction as $d) {
            $rightRows[] = ['label' => (string)$d['label'], 'val' => '(' . $fmtMoney((float)$d['amount']) . ')', 'bold' => false];
        }
        if (empty($rightRows)) {
            $rightRows[] = ['label' => 'Tidak ada potongan', 'val' => '(0.00)', 'bold' => false];
        }
        $rightRows[] = ['label' => 'Total Income', 'val' => $fmtMoney($gross), 'bold' => true];
        $rightRows[] = ['label' => 'Total Deduction', 'val' => '(' . $fmtMoney($dedTotal) . ')', 'bold' => true];
        $rightRows[] = ['label' => 'NET INCOME (TAKE HOME PAY)', 'val' => 'Rp ' . $fmtMoney($net), 'bold' => true];

        $maxRows = max(count($leftRows), count($rightRows));
        $bodyRows = '';
        for ($i = 0; $i < $maxRows; $i++) {
            $l = $leftRows[$i] ?? ['label' => '', 'val' => '', 'bold' => false];
            $r = $rightRows[$i] ?? ['label' => '', 'val' => '', 'bold' => false];
            $lLbl = $l['bold'] ? '<b>' . $esc($l['label']) . '</b>' : $esc($l['label']);
            $lVal = $l['bold'] ? '<b>' . $esc($l['val']) . '</b>' : $esc($l['val']);
            $rLbl = $r['bold'] ? '<b>' . $esc($r['label']) . '</b>' : $esc($r['label']);
            $rVal = $r['bold'] ? '<b>' . $esc($r['val']) . '</b>' : $esc($r['val']);
            $bodyRows .= '<tr><td>' . $lLbl . '</td><td class="text-right" align="right">' . $lVal . '</td><td>' . $rLbl . '</td><td class="text-right" align="right">' . $rVal . '</td></tr>';
        }

        $payslipTbl = '<table class="items-table"><thead><tr>'
            . '<th style="width:32%">INCOME / PENGHASILAN</th><th style="width:18%" align="right">AMOUNT (Rp)</th>'
            . '<th style="width:32%">DEDUCTION / POTONGAN</th><th style="width:18%" align="right">AMOUNT (Rp)</th>'
            . '</tr></thead><tbody>' . $bodyRows . '</tbody></table>';

        $footerTbl = '<table class="meta-table"><tbody>'
            . '<tr class="meta-row"><th style="width:20%">Bank / Account</th><td style="width:30%">' . $esc($row['bank_info'] ?: '—') . '</td><th style="width:20%">BPJS TK / Jamsostek</th><td style="width:30%">' . $esc($row['bpjs_tk_no'] ?: '—') . '</td></tr>'
            . '<tr class="meta-row"><th>NPWP</th><td>' . $esc($row['npwp'] ?: '—') . '</td><th>BPJS Kes / DPLK</th><td>' . $esc($row['bpjs_kes_no'] ?: '—') . '</td></tr>'
            . '<tr class="meta-row"><th>Terbilang Net Income</th><td colspan="3"><i>' . $esc($this->terbilangRupiah($net)) . '</i></td></tr>'
            . '</tbody></table>';

        $sigName = $esc($profile['default_signatory_name'] ?? 'Dedi Sukmana');
        $sigTitle = $esc($profile['default_signatory_title'] ?? 'Founder & Sales Marketing Director');
        $signTbl = '<table class="sign-table"><tbody><tr class="sign-row">'
            . '<td><b>Disiapkan &amp; Disetujui Oleh</b><br>' . $legalEntity . '<br><br><br><br><u><b>' . $sigName . '</b></u><br>' . $sigTitle . '</td>'
            . '<td><b>Diterima Oleh Karyawan</b><br>' . $esc($row['division'] ?: 'OPERATIONS') . '<br><br><br><br><u><b>' . $esc($row['employee_name']) . '</b></u><br>' . $esc($staffNo) . '</td>'
            . '</tr></tbody></table>';

        $title = 'PAYSLIP ' . $monthLabel . ' (' . $staffNo . ') — ' . $row['employee_name'];
        $baseFilename = preg_replace('/[^A-Za-z0-9_-]/', '-', 'Payslip-' . $row['ym'] . '-' . $staffNo);
        $content = $kopHtml . '<div class="title"><h1>PAYSLIP / SLIP GAJI KARYAWAN</h1><p>Periode: ' . $esc($monthLabel) . ' &bull; No: ' . $esc($row['payslip_number'] ?: $baseFilename) . '</p></div>'
            . $identityTbl . $payslipTbl . $footerTbl . $signTbl;

        $html = $this->ci->saas_legal->officialHtmlDocument($title, $content, '', $baseFilename . '.html');
        if ($format === 'html') {
            return ['doc_type' => 'payslip', 'id' => $payrollId, 'format' => 'html', 'filename' => $baseFilename . '.html', 'html' => $html];
        }
        $bytes = $this->ci->saas_legal->renderHtmlToDocxBytes($title, $html);
        return ['doc_type' => 'payslip', 'id' => $payrollId, 'format' => 'docx', 'filename' => $baseFilename . '.docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'bytes' => $bytes];
    }

    // =========================================================================
    // FASE 4: PAYMENT VOUCHER, BANK RECONCILE, GENERAL LEDGER & CEO RADAR (v8)
    // =========================================================================

    protected function ensurePhase4FinanceRadarSchema(): void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_payment_vouchers (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            voucher_number VARCHAR(60) NOT NULL,
            voucher_date DATE NOT NULL,
            payee_name VARCHAR(150) NOT NULL,
            category VARCHAR(60) NOT NULL DEFAULT 'operational',
            expense_coa_code VARCHAR(20) NOT NULL DEFAULT '5001',
            payment_method VARCHAR(40) NOT NULL DEFAULT 'bank',
            bank_account_label VARCHAR(150) NULL,
            reference_no VARCHAR(120) NULL,
            description TEXT NOT NULL,
            amount DECIMAL(14,2) NOT NULL,
            status ENUM('draft','posted','paid','cancelled') NOT NULL DEFAULT 'paid',
            journal_id BIGINT UNSIGNED NULL,
            created_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_pv_number(voucher_number),
            KEY idx_pv_date(voucher_date),
            KEY idx_pv_coa(expense_coa_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        if ($this->master->table_exists('saas_coa')) {
            $exists5006 = $this->master->get_where('saas_coa', ['code' => '5006'])->row();
            if (!$exists5006) {
                $this->master->insert('saas_coa', [
                    'code' => '5006',
                    'name' => 'Beban Operasional, Domain & Perangkat QR',
                    'account_type' => 'expense',
                    'normal_balance' => 'debit',
                ]);
            }
        }
    }

    public function listTravelAdvances(object $actor, int $limit = 50): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        if (!$this->master->table_exists('saas_travel_advances')) return [];
        $q = $this->master->from('saas_travel_advances')->order_by('id', 'DESC');
        if (strtolower((string)$actor->role) === 'staff_ops') {
            $q->where('employee_id', (int)$actor->id);
        }
        return $q->limit(max(1, min(200, $limit)))->get()->result_array();
    }

    public function listPaymentVouchers(object $actor, int $limit = 100): array
    {
        $this->assertRole($actor, ['owner', 'accounting']);
        if (!$this->master->table_exists('saas_payment_vouchers')) return [];
        return $this->master->select('v.*, c.name AS coa_name')
            ->from('saas_payment_vouchers v')
            ->join('saas_coa c', 'c.code=v.expense_coa_code', 'left')
            ->order_by('v.voucher_date', 'DESC')
            ->order_by('v.id', 'DESC')
            ->limit(max(1, min(200, $limit)))
            ->get()->result_array();
    }

    public function savePaymentVoucher(object $actor, array $payload): array
    {
        $this->assertRole($actor, ['owner', 'accounting']);
        $payee = trim((string)($payload['payee_name'] ?? ''));
        $desc = trim((string)($payload['description'] ?? ''));
        $amount = round((float)($payload['amount'] ?? 0), 2);
        $coaCode = trim((string)($payload['expense_coa_code'] ?? '5001'));
        $voucherDate = trim((string)($payload['voucher_date'] ?? date('Y-m-d')));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $voucherDate)) $voucherDate = date('Y-m-d');
        $category = trim((string)($payload['category'] ?? 'operational'));
        $method = trim((string)($payload['payment_method'] ?? 'bank'));
        $profile = $this->getCompanyProfile();
        $bankLabel = trim((string)($payload['bank_account_label'] ?? trim(($profile['bank_name'] ?? 'Bank Perusahaan') . ' ' . ($profile['bank_account_no'] ?? ''))));
        $refNo = trim((string)($payload['reference_no'] ?? ''));

        if ($payee === '' || $desc === '' || $amount <= 0) {
            throw new RuntimeException('Payment Voucher membutuhkan penerima (payee), keterangan, dan nominal > 0.');
        }
        $coaRow = $this->master->get_where('saas_coa', ['code' => $coaCode])->row();
        if (!$coaRow) throw new RuntimeException('Akun COA beban tidak ditemukan: ' . $coaCode);

        $voucherNumber = 'PV-' . date('ymd', strtotime($voucherDate)) . '-' . strtoupper(bin2hex(random_bytes(3)));
        $this->master->trans_begin();
        try {
            $this->master->insert('saas_payment_vouchers', [
                'voucher_number' => $voucherNumber,
                'voucher_date' => $voucherDate,
                'payee_name' => mb_substr($payee, 0, 150),
                'category' => mb_substr($category, 0, 60),
                'expense_coa_code' => $coaCode,
                'payment_method' => mb_substr($method, 0, 40),
                'bank_account_label' => $bankLabel ?: null,
                'reference_no' => $refNo ?: null,
                'description' => $desc,
                'amount' => $amount,
                'status' => 'paid',
                'created_by' => (int)$actor->id,
            ]);
            $pvId = (int)$this->master->insert_id();

            // Auto-post balanced double-entry journal: Debit Expense COA, Credit 1001 Kas/Bank
            $jRef = 'PV-' . $pvId . '-' . $voucherNumber;
            $this->master->insert('saas_journals', [
                'journal_ref' => $jRef,
                'journal_date' => $voucherDate,
                'description' => mb_substr('Payment Voucher ' . $voucherNumber . ' — ' . $payee . ': ' . $desc, 0, 255),
                'source_type' => 'payment_voucher',
                'source_id' => (string)$pvId,
                'created_by' => (int)$actor->id,
            ]);
            $jid = (int)$this->master->insert_id();
            $this->master->insert('saas_journal_lines', [
                'journal_id' => $jid,
                'coa_code' => $coaCode,
                'debit' => $amount,
                'credit' => 0,
                'memo' => mb_substr($payee . ' — ' . $desc, 0, 255),
            ]);
            $this->master->insert('saas_journal_lines', [
                'journal_id' => $jid,
                'coa_code' => '1001',
                'debit' => 0,
                'credit' => $amount,
                'memo' => mb_substr('Keluar via ' . $bankLabel . ($refNo ? ' (' . $refNo . ')' : ''), 0, 255),
            ]);
            $this->master->where('id', $pvId)->update('saas_payment_vouchers', ['journal_id' => $jid]);

            if (!$this->master->trans_status()) throw new RuntimeException('Payment Voucher gagal diposting.');
            $this->master->trans_commit();
        } catch (Throwable $e) {
            $this->master->trans_rollback();
            throw $e;
        }

        $this->audit($actor, 'payment_voucher_post', 'payment_voucher', (string)$pvId, 'Payment Voucher ' . $voucherNumber, ['amount' => $amount, 'coa_code' => $coaCode, 'journal_id' => $jid]);
        $row = $this->master->get_where('saas_payment_vouchers', ['id' => $pvId])->row_array();
        $row['coa_name'] = (string)$coaRow->name;
        return $row;
    }

    public function exportPaymentVoucherDocument(int $voucherId, string $format, object $actor): array
    {
        $this->assertRole($actor, ['owner', 'accounting']);
        $format = strtolower(trim($format)) === 'docx' ? 'docx' : 'html';
        $pv = $this->master->select('v.*, c.name AS coa_name')
            ->from('saas_payment_vouchers v')
            ->join('saas_coa c', 'c.code=v.expense_coa_code', 'left')
            ->where('v.id', $voucherId)->get()->row_array();
        if (!$pv) throw new RuntimeException('Payment Voucher tidak ditemukan.');

        $this->ci->load->library('Saas_legal_doc_service', null, 'saas_legal');
        $profile = $this->getCompanyProfile();
        $esc = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
        $amt = (float)$pv['amount'];

        $legalEntity = $esc($profile['legal_entity_name'] ?? 'PT Nalarist Digital Edukasi');
        $kopHtml = '<div class="kop"><h2>' . $legalEntity . '</h2><p>' . $esc($profile['company_name'] ?? 'Nalarist OS') . ' &bull; ' . $esc($profile['address'] ?? 'Indonesia') . '</p></div>';
        $metaTbl = '<table class="meta-table"><tbody>'
            . '<tr class="meta-row"><th style="width:28%">Voucher No</th><td><b>' . $esc($pv['voucher_number']) . '</b></td><th style="width:20%">Tanggal</th><td>' . $esc(date('d F Y', strtotime((string)$pv['voucher_date']))) . '</td></tr>'
            . '<tr class="meta-row"><th>Dibayarkan Kepada</th><td><b>' . $esc($pv['payee_name']) . '</b></td><th>Metode &amp; Rekening</th><td>' . strtoupper($esc($pv['payment_method'])) . ' — ' . $esc($pv['bank_account_label'] ?: '—') . '</td></tr>'
            . '<tr class="meta-row"><th>Akun Beban (COA)</th><td>' . $esc($pv['expense_coa_code'] . ' — ' . ($pv['coa_name'] ?? '')) . '</td><th>Referensi / Bukti</th><td>' . $esc($pv['reference_no'] ?: '—') . '</td></tr>'
            . '</tbody></table>';

        $itemsTbl = '<table class="items-table"><thead><tr><th>Keterangan Pengeluaran / Description</th><th style="width:24%" align="right">Nominal (Rp)</th></tr></thead><tbody>'
            . '<tr><td>' . nl2br($esc($pv['description'])) . '</td><td class="text-right" align="right"><b>' . number_format($amt, 2, '.', ',') . '</b></td></tr>'
            . '<tr><td><b>TOTAL PEMBAYARAN</b><br><i>Terbilang: ' . $esc($this->terbilangRupiah($amt)) . '</i></td><td class="text-right" align="right"><b>Rp ' . number_format($amt, 2, '.', ',') . '</b></td></tr>'
            . '</tbody></table>';

        $sigName = $esc($profile['default_signatory_name'] ?? 'Dedi Sukmana');
        $sigTitle = $esc($profile['default_signatory_title'] ?? 'Founder & Sales Marketing Director');
        $signTbl = '<table class="sign-table"><tbody><tr class="sign-row">'
            . '<td><b>Disiapkan (Finance)</b><br><br><br><br>________________________<br>Accounting</td>'
            . '<td><b>Disetujui (Owner)</b><br><br><br><br><u><b>' . $sigName . '</b></u><br>' . $sigTitle . '</td>'
            . '<td><b>Diterima Oleh</b><br><br><br><br><u><b>' . $esc($pv['payee_name']) . '</b></u><br>Penerima</td>'
            . '</tr></tbody></table>';

        $title = 'PAYMENT VOUCHER ' . $pv['voucher_number'] . ' — ' . $pv['payee_name'];
        $baseFilename = preg_replace('/[^A-Za-z0-9_-]/', '-', $pv['voucher_number']);
        $content = $kopHtml . '<div class="title"><h1>PAYMENT VOUCHER / BUKTI KAS KELUAR</h1></div>' . $metaTbl . $itemsTbl . $signTbl;
        $html = $this->ci->saas_legal->officialHtmlDocument($title, $content, '', $baseFilename . '.html');
        if ($format === 'html') {
            return ['doc_type' => 'payment_voucher', 'id' => $voucherId, 'format' => 'html', 'filename' => $baseFilename . '.html', 'html' => $html];
        }
        $bytes = $this->ci->saas_legal->renderHtmlToDocxBytes($title, $html);
        return ['doc_type' => 'payment_voucher', 'id' => $voucherId, 'format' => 'docx', 'filename' => $baseFilename . '.docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'bytes' => $bytes];
    }

    public function bankReconcileAndLedger(object $actor, string $ym = '', string $coaCode = ''): array
    {
        $this->assertRole($actor, ['owner', 'accounting']);
        $ym = preg_match('/^\d{4}-\d{2}$/', $ym) ? $ym : '';
        $coaCode = trim($coaCode);

        // 1. Bank Reconcile: Unified Cash Inflows (Receipts) vs Cash Outflows (Payment Vouchers, Paid Kasbon, Posted/Paid Payroll)
        $mutations = [];
        if ($this->master->table_exists('saas_receipts')) {
            $q = $this->master->select('r.id,r.receipt_number,r.received_amount,r.payment_method,r.bank_account_label,r.payer_name,r.payment_for_notes,r.received_at')
                ->from('saas_receipts r');
            if ($ym !== '') $q->like('r.received_at', $ym, 'after');
            foreach ($q->get()->result_array() as $r) {
                $mutations[] = [
                    'date' => substr((string)$r['received_at'], 0, 10),
                    'sort_ts' => (string)$r['received_at'],
                    'source' => 'receipt',
                    'ref' => $r['receipt_number'],
                    'party' => $r['payer_name'] ?: 'Sekolah Mitra',
                    'description' => $r['payment_for_notes'] ?: ('Official Receipt ' . $r['receipt_number']),
                    'bank_account' => $r['bank_account_label'] ?: strtoupper((string)$r['payment_method']),
                    'inflow' => round((float)$r['received_amount'], 2),
                    'outflow' => 0.0,
                ];
            }
        }
        if ($this->master->table_exists('saas_payment_vouchers')) {
            $q = $this->master->from('saas_payment_vouchers')->where('status !=', 'cancelled');
            if ($ym !== '') $q->like('voucher_date', $ym, 'after');
            foreach ($q->get()->result_array() as $v) {
                $mutations[] = [
                    'date' => (string)$v['voucher_date'],
                    'sort_ts' => (string)$v['voucher_date'] . ' 12:00:00',
                    'source' => 'payment_voucher',
                    'ref' => $v['voucher_number'],
                    'party' => $v['payee_name'],
                    'description' => $v['description'],
                    'bank_account' => $v['bank_account_label'] ?: strtoupper((string)$v['payment_method']),
                    'inflow' => 0.0,
                    'outflow' => round((float)$v['amount'], 2),
                ];
            }
        }
        if ($this->master->table_exists('saas_travel_advances')) {
            $q = $this->master->from('saas_travel_advances')->where_in('status', ['paid', 'lpj_submitted', 'settled']);
            if ($ym !== '') $q->like('paid_at', $ym, 'after');
            foreach ($q->get()->result_array() as $t) {
                $dt = substr((string)($t['paid_at'] ?: $t['created_at']), 0, 10);
                $mutations[] = [
                    'date' => $dt,
                    'sort_ts' => (string)($t['paid_at'] ?: $t['created_at']),
                    'source' => 'kasbon',
                    'ref' => 'KASBON-' . $t['id'],
                    'party' => $t['employee_name'],
                    'description' => 'Kasbon Dinas: ' . $t['purpose'],
                    'bank_account' => 'Kas/Bank Perusahaan',
                    'inflow' => 0.0,
                    'outflow' => round((float)$t['advance_amount'], 2),
                ];
            }
        }
        if ($this->master->table_exists('saas_payroll')) {
            $q = $this->master->from('saas_payroll')->where_in('status', ['posted', 'paid']);
            if ($ym !== '') $q->where('ym', $ym);
            foreach ($q->get()->result_array() as $p) {
                $dt = ((string)$p['ym']) . '-28';
                $mutations[] = [
                    'date' => $dt,
                    'sort_ts' => $dt . ' 17:00:00',
                    'source' => 'payroll',
                    'ref' => $p['payslip_number'] ?: ('PAYROLL-' . $p['ym'] . '-' . $p['employee_id']),
                    'party' => $p['employee_name'],
                    'description' => 'Payroll Internal ' . $p['ym'],
                    'bank_account' => $p['bank_info'] ?: 'Kas/Bank Perusahaan',
                    'inflow' => 0.0,
                    'outflow' => round((float)$p['net_salary'], 2),
                ];
            }
        }

        usort($mutations, static fn($a, $b) => strcmp($a['sort_ts'], $b['sort_ts']));
        $runningCash = 0.0;
        $totalInflow = 0.0;
        $totalOutflow = 0.0;
        foreach ($mutations as &$m) {
            $totalInflow += $m['inflow'];
            $totalOutflow += $m['outflow'];
            $runningCash = round($runningCash + $m['inflow'] - $m['outflow'], 2);
            $m['running_balance'] = $runningCash;
        }
        unset($m);

        // 2. General Ledger (Buku Besar) per COA with Running Balance
        $coaAccounts = $this->master->order_by('code', 'ASC')->get('saas_coa')->result_array();
        $ledgerQ = $this->master->select('l.id,l.journal_id,l.coa_code,l.debit,l.credit,l.memo,j.journal_ref,j.journal_date,j.description,j.source_type,c.name AS coa_name,c.account_type,c.normal_balance')
            ->from('saas_journal_lines l')
            ->join('saas_journals j', 'j.id=l.journal_id', 'inner')
            ->join('saas_coa c', 'c.code=l.coa_code', 'inner')
            ->order_by('l.coa_code', 'ASC')
            ->order_by('j.journal_date', 'ASC')
            ->order_by('l.id', 'ASC');
        if ($ym !== '') $ledgerQ->like('j.journal_date', $ym, 'after');
        if ($coaCode !== '') $ledgerQ->where('l.coa_code', $coaCode);
        $rawLedger = $ledgerQ->limit(500)->get()->result_array();

        $runningByCoa = [];
        $ledgerEntries = [];
        foreach ($rawLedger as $row) {
            $code = (string)$row['coa_code'];
            if (!isset($runningByCoa[$code])) $runningByCoa[$code] = 0.0;
            $delta = (string)$row['normal_balance'] === 'debit'
                ? ((float)$row['debit'] - (float)$row['credit'])
                : ((float)$row['credit'] - (float)$row['debit']);
            $runningByCoa[$code] = round($runningByCoa[$code] + $delta, 2);
            $row['debit'] = round((float)$row['debit'], 2);
            $row['credit'] = round((float)$row['credit'], 2);
            $row['running_balance'] = $runningByCoa[$code];
            $ledgerEntries[] = $row;
        }

        return [
            'ym' => $ym,
            'coa_code' => $coaCode,
            'bank_reconcile' => [
                'total_inflow' => round($totalInflow, 2),
                'total_outflow' => round($totalOutflow, 2),
                'net_cash_flow' => round($totalInflow - $totalOutflow, 2),
                'mutations' => array_reverse($mutations),
            ],
            'coa_accounts' => $coaAccounts,
            'general_ledger' => $ledgerEntries,
        ];
    }

    public function ceoClickThroughRadar(object $actor): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        $role = strtolower((string)$actor->role);
        $cards = [];

        if (in_array($role, ['owner', 'accounting'], true)) {
            if ($this->actorHasPermission($actor, 'keuangan_billing.view')) {
                $unpaidCount = 0;
                $unpaidTotal = 0.0;
                if ($this->master->table_exists('saas_invoices_b2b')) {
                    $row = $this->master->query("SELECT COUNT(*) cnt, COALESCE(SUM(CASE WHEN balance_due>0 THEN balance_due ELSE GREATEST(0,total_amount-paid_amount) END),0) total FROM saas_invoices_b2b WHERE status IN ('unpaid','partial','sent','bridge_spk_bos')")->row();
                    $unpaidCount = (int)($row->cnt ?? 0);
                    $unpaidTotal = round((float)($row->total ?? 0), 2);
                }
                $cards[] = [
                    'key' => 'unpaid_invoices',
                    'title' => 'Unpaid Invoices',
                    'count' => $unpaidCount,
                    'amount' => $unpaidTotal,
                    'subtitle' => $unpaidCount > 0 ? ('Piutang aktif Rp ' . number_format($unpaidTotal, 0, ',', '.')) : 'Semua tagihan lunas',
                    'target_tab' => 'keuangan',
                    'target_subtab' => 'invoices',
                    'tone' => $unpaidCount > 0 ? 'warning' : 'success',
                ];
            }

            if ($this->actorHasPermission($actor, 'keuangan_kasbon.approve')) {
                $kasbonCount = 0;
                $kasbonTotal = 0.0;
                if ($this->master->table_exists('saas_travel_advances')) {
                    $row = $this->master->query("SELECT COUNT(*) cnt, COALESCE(SUM(advance_amount),0) total FROM saas_travel_advances WHERE status IN ('submitted','approved','lpj_submitted')")->row();
                    $kasbonCount = (int)($row->cnt ?? 0);
                    $kasbonTotal = round((float)($row->total ?? 0), 2);
                }
                $cards[] = [
                    'key' => 'pending_kasbon',
                    'title' => 'Pending Kasbon / Claims',
                    'count' => $kasbonCount,
                    'amount' => $kasbonTotal,
                    'subtitle' => $kasbonCount > 0 ? ('Menunggu pencairan/LPJ Rp ' . number_format($kasbonTotal, 0, ',', '.')) : 'Tidak ada antrean kasbon',
                    'target_tab' => 'keuangan',
                    'target_subtab' => 'internal',
                    'tone' => $kasbonCount > 0 ? 'info' : 'neutral',
                ];
            }
        }

        if (in_array($role, ['owner', 'staff_ops'], true)) {
            if ($this->actorHasPermission($actor, 'crm.view')) {
                $followupCount = 0;
                if ($this->master->table_exists('saas_leads')) {
                    $row = $this->master->query("SELECT COUNT(*) cnt FROM saas_leads WHERE next_followup_date IS NOT NULL AND next_followup_date <= CURDATE() AND status NOT IN ('closing','batal')")->row();
                    $followupCount = (int)($row->cnt ?? 0);
                }
                $cards[] = [
                    'key' => 'crm_followup_today',
                    'title' => 'CRM Follow-Up Hari Ini',
                    'count' => $followupCount,
                    'amount' => 0,
                    'subtitle' => $followupCount > 0 ? ($followupCount . ' prospek jatuh tempo follow-up') : 'Jadwal follow-up terkendali',
                    'target_tab' => 'crm',
                    'target_subtab' => '',
                    'tone' => $followupCount > 0 ? 'warning' : 'success',
                ];
            }

            if ($this->actorHasPermission($actor, 'helpdesk.view')) {
                $ticketCount = 0;
                if ($this->master->table_exists('saas_helpdesk_tickets')) {
                    $row = $this->master->query("SELECT COUNT(*) cnt FROM saas_helpdesk_tickets WHERE status IN ('open','triage','assigned','in_progress')")->row();
                    $ticketCount = (int)($row->cnt ?? 0);
                }
                $cards[] = [
                    'key' => 'open_helpdesk',
                    'title' => 'Tiket Helpdesk Open',
                    'count' => $ticketCount,
                    'amount' => 0,
                    'subtitle' => $ticketCount > 0 ? ($ticketCount . ' tiket SLA aktif menunggu aksi') : 'Semua tiket SLA terselesaikan',
                    'target_tab' => 'helpdesk',
                    'target_subtab' => '',
                    'tone' => $ticketCount > 0 ? 'danger' : 'success',
                ];
            }
        }

        return $cards;
    }

    // =========================================================================
    // USER ACCOUNT & PERSONAL PROFILE (PASSWORD, AVATAR, ADDRESS, BANK) — v9
    // =========================================================================

    protected function ensureAccountProfileSchema(): void
    {
        if ($this->master->table_exists('saas_owner_users')) {
            $cols = [];
            foreach ($this->master->query('SHOW COLUMNS FROM saas_owner_users')->result() as $c) {
                $cols[strtolower((string)$c->Field)] = true;
            }
            $alter = [
                'avatar_url' => 'ADD COLUMN avatar_url VARCHAR(255) NULL AFTER whatsapp',
                'email' => 'ADD COLUMN email VARCHAR(150) NULL AFTER avatar_url',
                'address' => 'ADD COLUMN address TEXT NULL AFTER email',
                'bank_name' => 'ADD COLUMN bank_name VARCHAR(80) NULL AFTER address',
                'bank_account_no' => 'ADD COLUMN bank_account_no VARCHAR(80) NULL AFTER bank_name',
                'bank_account_holder' => 'ADD COLUMN bank_account_holder VARCHAR(150) NULL AFTER bank_account_no',
            ];
            foreach ($alter as $col => $sql) {
                if (!isset($cols[$col])) {
                    $this->master->query("ALTER TABLE saas_owner_users {$sql}");
                }
            }
        }
        if ($this->master->table_exists('saas_staff_profiles')) {
            $sCols = [];
            foreach ($this->master->query('SHOW COLUMNS FROM saas_staff_profiles')->result() as $c) {
                $sCols[strtolower((string)$c->Field)] = true;
            }
            if (!isset($sCols['address'])) {
                $this->master->query('ALTER TABLE saas_staff_profiles ADD COLUMN address TEXT NULL AFTER ktp_no');
            }
            if (!isset($sCols['bank_account_holder'])) {
                $this->master->query('ALTER TABLE saas_staff_profiles ADD COLUMN bank_account_holder VARCHAR(150) NULL AFTER bank_account_no');
            }
        }
    }

    public function getMyAccountProfile(object $actor): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        $user = $this->master->select('id,username,nama,role,whatsapp,avatar_url,email,address,bank_name,bank_account_no,bank_account_holder,active,created_at,updated_at')
            ->get_where('saas_owner_users', ['id' => (int)$actor->id])
            ->row_array();
        if (!$user) throw new RuntimeException('Akun pengguna tidak ditemukan.');
        $staff = $this->master->table_exists('saas_staff_profiles')
            ? $this->master->get_where('saas_staff_profiles', ['user_id' => (int)$actor->id])->row_array()
            : null;
        $user['staff_profile'] = $staff ?: null;
        return $user;
    }

    public function saveMyAccountProfile(object $actor, array $payload): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        $id = (int)$actor->id;
        $user = $this->master->get_where('saas_owner_users', ['id' => $id, 'active' => 1])->row();
        if (!$user) throw new RuntimeException('Akun pengguna tidak ditemukan.');

        $nama = trim((string)($payload['nama'] ?? $user->nama));
        if ($nama === '') throw new RuntimeException('Nama lengkap wajib diisi.');

        $whatsappRaw = trim((string)($payload['whatsapp'] ?? ''));
        $whatsapp = null;
        if ($whatsappRaw !== '') {
            $whatsapp = $this->normalizeWhatsapp($whatsappRaw);
            if ($whatsapp === null) throw new RuntimeException('Format nomor WhatsApp tidak valid (gunakan 628... atau 08...).');
        }

        $email = trim((string)($payload['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format alamat email tidak valid.');
        }

        $address = trim((string)($payload['address'] ?? ''));
        $bankName = trim((string)($payload['bank_name'] ?? ''));
        $bankNo = trim((string)($payload['bank_account_no'] ?? ''));
        $bankHolder = trim((string)($payload['bank_account_holder'] ?? ''));

        $update = [
            'nama' => mb_substr($nama, 0, 120),
            'whatsapp' => $whatsapp,
            'email' => $email !== '' ? mb_substr($email, 0, 150) : null,
            'address' => $address !== '' ? $address : null,
            'bank_name' => $bankName !== '' ? mb_substr($bankName, 0, 80) : null,
            'bank_account_no' => $bankNo !== '' ? mb_substr($bankNo, 0, 80) : null,
            'bank_account_holder' => $bankHolder !== '' ? mb_substr($bankHolder, 0, 150) : null,
        ];
        if (array_key_exists('avatar_url', $payload)) {
            $av = trim((string)$payload['avatar_url']);
            $update['avatar_url'] = $av !== '' ? mb_substr($av, 0, 255) : null;
        }

        $this->master->where('id', $id)->update('saas_owner_users', $update);

        if ($this->master->table_exists('saas_staff_profiles')) {
            $staff = $this->master->get_where('saas_staff_profiles', ['user_id' => $id])->row_array();
            if ($staff) {
                $this->master->where('id', (int)$staff['id'])->update('saas_staff_profiles', [
                    'full_name' => mb_substr($nama, 0, 150),
                    'address' => $address !== '' ? $address : null,
                    'bank_name' => $bankName !== '' ? mb_substr($bankName, 0, 80) : null,
                    'bank_account_no' => $bankNo !== '' ? mb_substr($bankNo, 0, 80) : null,
                    'bank_account_holder' => $bankHolder !== '' ? mb_substr($bankHolder, 0, 150) : null,
                ]);
            }
        }

        $this->audit($actor, 'account_profile_save', 'saas_owner_user', (string)$id, 'Profil akun diperbarui', ['nama' => $update['nama']]);
        return $this->getMyAccountProfile($actor);
    }

    public function uploadMyAvatar(object $actor, array $file): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        if (empty($file['tmp_name']) || !is_uploaded_file((string)$file['tmp_name'])) {
            throw new RuntimeException('File foto profil tidak ditemukan atau gagal diunggah.');
        }
        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > 2 * 1024 * 1024) {
            throw new RuntimeException('Ukuran foto profil maksimal 2 MB.');
        }
        $info = @getimagesize((string)$file['tmp_name']);
        if (!$info || empty($info['mime'])) {
            throw new RuntimeException('File yang diunggah bukan gambar yang valid.');
        }
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
        $mime = strtolower((string)$info['mime']);
        if (!isset($mimeMap[$mime])) {
            throw new RuntimeException('Format foto harus JPG, PNG, atau WEBP.');
        }
        $ext = $mimeMap[$mime];
        $relDir = 'uploads/saasowner_avatars';
        $absDir = rtrim((string)FCPATH, '/') . '/' . $relDir;
        if (!is_dir($absDir) && !@mkdir($absDir, 0755, true) && !is_dir($absDir)) {
            throw new RuntimeException('Direktori upload foto profil tidak dapat dibuat.');
        }
        $filename = 'avatar_' . (int)$actor->id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $absDir . '/' . $filename;
        if (!@move_uploaded_file((string)$file['tmp_name'], $targetPath)) {
            throw new RuntimeException('Gagal menyimpan foto profil ke server.');
        }

        $existing = $this->master->get_where('saas_owner_users', ['id' => (int)$actor->id])->row();
        if ($existing && !empty($existing->avatar_url) && strpos((string)$existing->avatar_url, '/' . $relDir . '/') === 0) {
            $oldAbs = rtrim((string)FCPATH, '/') . '/' . ltrim((string)$existing->avatar_url, '/');
            if (is_file($oldAbs)) @unlink($oldAbs);
        }

        $avatarUrl = '/' . $relDir . '/' . $filename;
        $this->master->where('id', (int)$actor->id)->update('saas_owner_users', ['avatar_url' => $avatarUrl]);
        $this->audit($actor, 'account_avatar_upload', 'saas_owner_user', (string)$actor->id, 'Foto profil diperbarui');
        return ['avatar_url' => $avatarUrl];
    }

    public function changeMyPassword(object $actor, array $payload): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        $currentPassword = (string)($payload['current_password'] ?? '');
        $newPassword = (string)($payload['new_password'] ?? '');
        $confirmPassword = (string)($payload['confirm_password'] ?? $newPassword);

        if ($currentPassword === '') throw new RuntimeException('Password saat ini wajib diisi.');
        if (strlen($newPassword) < 8) throw new RuntimeException('Password baru minimal 8 karakter.');
        if ($newPassword !== $confirmPassword) throw new RuntimeException('Konfirmasi password baru tidak cocok.');

        $user = $this->master->get_where('saas_owner_users', ['id' => (int)$actor->id, 'active' => 1])->row();
        if (!$user || !password_verify($currentPassword, (string)$user->password_hash)) {
            throw new RuntimeException('Password saat ini salah.');
        }

        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->master->where('id', (int)$user->id)->update('saas_owner_users', ['password_hash' => $hash]);
        if (strtolower((string)$user->role) === 'owner' && $this->master->table_exists('saas_superadmins')) {
            $legacy = $this->master->get_where('saas_superadmins', ['id' => (int)$user->id])->row();
            if ($legacy) {
                $this->master->where('id', (int)$user->id)->update('saas_superadmins', ['password_hash' => $hash]);
            }
        }
        $this->audit($actor, 'account_password_change', 'saas_owner_user', (string)$user->id, 'Password akun diubah oleh pengguna');
        return ['updated' => true];
    }

    // =========================================================================
    // GRANULAR RBAC PERMISSION MATRIX (PER-USER & ROLE PRESETS) — SCHEMA v10
    // =========================================================================

    protected function ensureRbacPermissionsSchema(): void
    {
        if ($this->master->table_exists('saas_owner_users') && !$this->master->field_exists('permissions_json', 'saas_owner_users')) {
            $this->master->query('ALTER TABLE saas_owner_users ADD COLUMN permissions_json TEXT NULL AFTER role');
        }
    }

    public function cockpitPermissionCatalog(): array
    {
        return [
            ['module' => 'ringkasan', 'title' => 'Ringkasan & KPI Bisnis', 'operations' => [
                ['key' => 'ringkasan.view', 'label' => 'Lihat Ringkasan Tenant & Churn Risk'],
            ]],
            ['module' => 'ai_worker', 'title' => 'AI Advisor & Worker Perusahaan', 'operations' => [
                ['key' => 'ai_worker.ask', 'label' => 'Tanya AI Advisor Perusahaan'],
            ]],
            ['module' => 'crm', 'title' => 'CRM & Funneling Prospek (staff_ops / owner)', 'operations' => [
                ['key' => 'crm.view', 'label' => 'Lihat Daftar Prospek & Log Follow-Up'],
                ['key' => 'crm.edit', 'label' => 'Tambah/Edit Prospek & Catat Aktivitas Follow-Up'],
            ]],
            ['module' => 'helpdesk', 'title' => 'Helpdesk SLA & Live Chat (staff_ops / owner)', 'operations' => [
                ['key' => 'helpdesk.view', 'label' => 'Lihat Tiket Support Tenant'],
                ['key' => 'helpdesk.reply', 'label' => 'Buat/Balas Tiket & Ubah Status SLA'],
            ]],
            ['module' => 'mitra', 'title' => 'Mitra, Affiliator & Komisi (accounting / owner)', 'operations' => [
                ['key' => 'mitra.view', 'label' => 'Lihat Daftar Mitra & Dompet Komisi'],
                ['key' => 'mitra.manage', 'label' => 'Tambah/Edit Mitra & Tarif Komisi'],
                ['key' => 'mitra.payout', 'label' => 'Cairkan Komisi Mitra'],
            ]],
            ['module' => 'keuangan_billing', 'title' => 'Billing EBOSS: Quotation, Invoice & Receipt (accounting / owner)', 'operations' => [
                ['key' => 'keuangan_billing.view', 'label' => 'Lihat Daftar Quotation, Invoice & Receipt'],
                ['key' => 'keuangan_billing.manage', 'label' => 'Buat/Edit/Lock Quotation, Invoice, Receipt & Ekspor PDF/DOCX'],
            ]],
            ['module' => 'keuangan_kasbon', 'title' => 'Kasbon & LPJ Dinas', 'operations' => [
                ['key' => 'keuangan_kasbon.request', 'label' => 'Ajukan Kasbon & Kirim LPJ Pribadi'],
                ['key' => 'keuangan_kasbon.approve', 'label' => 'Cairkan Kasbon & Proses Settlement LPJ (accounting / owner)'],
            ]],
            ['module' => 'keuangan_payroll', 'title' => 'HR, Absensi/KPI & Slip Gaji', 'operations' => [
                ['key' => 'keuangan_payroll.self', 'label' => 'Clock-In/Out Kehadiran & Unduh Slip Gaji Sendiri'],
                ['key' => 'keuangan_payroll.manage', 'label' => 'Kelola Profil Staf, Posting Payroll & Cetak Slip Gaji Tim (accounting / owner)'],
            ]],
            ['module' => 'keuangan_akuntansi', 'title' => 'Payment Voucher, Bank Reconcile & Buku Besar (accounting / owner)', 'operations' => [
                ['key' => 'keuangan_akuntansi.view', 'label' => 'Lihat Laba Rugi, Neraca, Pajak, Rekonsiliasi Bank & Buku Besar'],
                ['key' => 'keuangan_akuntansi.post', 'label' => 'Buat Payment Voucher & Auto-Jurnal Pengeluaran'],
            ]],
            ['module' => 'legal', 'title' => 'Dokumen Legal & Kontrak (accounting / owner)', 'operations' => [
                ['key' => 'legal.view', 'label' => 'Lihat & Unduh Dokumen Kontrak/Legal'],
                ['key' => 'legal.generate', 'label' => 'Generate Kontrak Baru, Ubah Status & Tandai Ditandatangani'],
            ]],
            ['module' => 'audit', 'title' => 'Audit Log Keamanan (accounting / owner)', 'operations' => [
                ['key' => 'audit.view', 'label' => 'Telusuri Audit Log Aktivitas Cockpit'],
            ]],
        ];
    }

    public function defaultPermissionsForRole(string $role): array
    {
        $role = strtolower(trim($role));
        $allKeys = [];
        foreach ($this->cockpitPermissionCatalog() as $grp) {
            foreach ($grp['operations'] as $op) {
                $allKeys[] = $op['key'];
            }
        }
        $out = [];
        foreach ($allKeys as $k) {
            if ($role === 'owner') {
                $out[$k] = true;
            } elseif ($role === 'accounting') {
                $out[$k] = !str_starts_with($k, 'crm.') && !str_starts_with($k, 'helpdesk.');
            } else {
                // staff_ops default
                $out[$k] = in_array($k, [
                    'ringkasan.view', 'ai_worker.ask',
                    'crm.view', 'crm.edit',
                    'helpdesk.view', 'helpdesk.reply',
                    'keuangan_kasbon.request', 'keuangan_payroll.self',
                ], true);
            }
        }
        return $out;
    }

    public function resolveActorPermissions(string $role, ?string $permissionsJson = null): array
    {
        $defaults = $this->defaultPermissionsForRole($role);
        if (strtolower(trim($role)) === 'owner') {
            return $defaults;
        }
        if ($permissionsJson === null || trim($permissionsJson) === '') {
            return $defaults;
        }
        $decoded = json_decode($permissionsJson, true);
        if (!is_array($decoded)) {
            return $defaults;
        }
        $resolved = [];
        foreach ($defaults as $k => $defVal) {
            // Only grant permissions that are valid for the role's security boundary
            if ($role === 'accounting' && (str_starts_with($k, 'crm.') || str_starts_with($k, 'helpdesk.'))) {
                $resolved[$k] = false;
            } elseif ($role === 'staff_ops' && !in_array($k, ['ringkasan.view', 'ai_worker.ask', 'crm.view', 'crm.edit', 'helpdesk.view', 'helpdesk.reply', 'keuangan_kasbon.request', 'keuangan_payroll.self'], true)) {
                $resolved[$k] = false;
            } else {
                $resolved[$k] = array_key_exists($k, $decoded) ? !empty($decoded[$k]) : $defVal;
            }
        }
        return $resolved;
    }

    public function listOwnerAccounts(object $actor): array
    {
        $this->assertRole($actor, ['owner']);
        $rows = $this->master->select('id,username,nama,role,permissions_json,whatsapp,email,avatar_url,active,created_at,updated_at')
            ->order_by('role', 'ASC')
            ->order_by('id', 'ASC')
            ->get('saas_owner_users')
            ->result_array();
        foreach ($rows as &$r) {
            $r['permissions'] = $this->resolveActorPermissions((string)$r['role'], $r['permissions_json'] ?? null);
            $r['is_custom_permissions'] = !empty($r['permissions_json']);
        }
        unset($r);
        return $rows;
    }

    public function saveOwnerAccount(object $actor, array $payload): array
    {
        $this->assertRole($actor, ['owner']);
        $id = (int)($payload['id'] ?? 0);
        $username = strtolower(trim((string)($payload['username'] ?? '')));
        $nama = trim((string)($payload['nama'] ?? ''));
        $role = strtolower(trim((string)($payload['role'] ?? 'staff_ops')));
        if (!in_array($role, ['owner', 'accounting', 'staff_ops'], true)) {
            throw new RuntimeException('Role harus owner, accounting, atau staff_ops.');
        }
        if ($nama === '') throw new RuntimeException('Nama pengguna wajib diisi.');
        $waRaw = trim((string)($payload['whatsapp'] ?? ''));
        $whatsapp = null;
        if ($waRaw !== '') {
            $whatsapp = $this->normalizeWhatsapp($waRaw);
            if ($whatsapp === null) throw new RuntimeException('Format nomor WhatsApp tidak valid.');
        }
        $email = trim((string)($payload['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format email tidak valid.');
        }
        $active = array_key_exists('active', $payload) ? (!empty($payload['active']) ? 1 : 0) : 1;
        $newPassword = (string)($payload['password'] ?? '');

        $permissionsJson = null;
        if ($role !== 'owner' && is_array($payload['permissions'] ?? null)) {
            $sanitized = $this->resolveActorPermissions($role, json_encode($payload['permissions']));
            $permissionsJson = json_encode($sanitized, JSON_UNESCAPED_UNICODE);
        }

        if ($id > 0) {
            $existing = $this->master->get_where('saas_owner_users', ['id' => $id])->row();
            if (!$existing) throw new RuntimeException('Akun pengguna tidak ditemukan.');
            if ($id === (int)$actor->id && $active === 0) {
                throw new RuntimeException('Anda tidak dapat menonaktifkan akun Anda sendiri.');
            }
            $upd = [
                'nama' => mb_substr($nama, 0, 120),
                'role' => $role,
                'whatsapp' => $whatsapp,
                'email' => $email !== '' ? mb_substr($email, 0, 150) : null,
                'active' => $active,
            ];
            if ($role === 'owner') {
                $upd['permissions_json'] = null;
            } elseif (array_key_exists('permissions', $payload)) {
                $upd['permissions_json'] = $permissionsJson;
            }
            if ($newPassword !== '') {
                if (strlen($newPassword) < 8) throw new RuntimeException('Password minimal 8 karakter.');
                $upd['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            $this->master->where('id', $id)->update('saas_owner_users', $upd);
        } else {
            if (!preg_match('/^[a-z0-9._-]{3,50}$/', $username)) {
                throw new RuntimeException('Username harus 3-50 karakter huruf kecil, angka, titik, garis bawah, atau strip.');
            }
            if ($this->master->get_where('saas_owner_users', ['username' => $username])->row()) {
                throw new RuntimeException('Username sudah digunakan.');
            }
            if (strlen($newPassword) < 8) throw new RuntimeException('Password akun baru minimal 8 karakter.');
            $this->master->insert('saas_owner_users', [
                'username' => $username,
                'password_hash' => password_hash($newPassword, PASSWORD_DEFAULT),
                'nama' => mb_substr($nama, 0, 120),
                'role' => $role,
                'permissions_json' => $permissionsJson,
                'whatsapp' => $whatsapp,
                'email' => $email !== '' ? mb_substr($email, 0, 150) : null,
                'active' => $active,
            ]);
            $id = (int)$this->master->insert_id();
        }
        $this->audit($actor, 'owner_account_save', 'saas_owner_user', (string)$id, 'Akun internal & RBAC dikelola oleh owner', ['role' => $role, 'active' => $active, 'custom_rbac' => $permissionsJson !== null]);
        $row = $this->master->select('id,username,nama,role,permissions_json,whatsapp,email,avatar_url,active,created_at,updated_at')
            ->get_where('saas_owner_users', ['id' => $id])
            ->row_array();
        $row['permissions'] = $this->resolveActorPermissions((string)$row['role'], $row['permissions_json'] ?? null);
        $row['is_custom_permissions'] = !empty($row['permissions_json']);
        return $row;
    }

    // =========================================================================
    // PARTNER SELF-REGISTRATION & ISOLATED PARTNER PORTAL — SCHEMA v11
    // =========================================================================

    protected function ensurePartnerPortalSchema(): void
    {
        if ($this->master->table_exists('saas_partners')) {
            $cols = [];
            foreach ($this->master->query('SHOW COLUMNS FROM saas_partners')->result() as $c) {
                $cols[strtolower((string)$c->Field)] = true;
            }
            $alter = [
                'username' => 'ADD COLUMN username VARCHAR(60) NULL AFTER code',
                'password_hash' => 'ADD COLUMN password_hash VARCHAR(255) NULL AFTER username',
                'email' => 'ADD COLUMN email VARCHAR(150) NULL AFTER no_wa',
                'bank_name' => 'ADD COLUMN bank_name VARCHAR(80) NULL AFTER saving_goal_label',
                'bank_account_no' => 'ADD COLUMN bank_account_no VARCHAR(80) NULL AFTER bank_name',
                'bank_account_holder' => 'ADD COLUMN bank_account_holder VARCHAR(150) NULL AFTER bank_account_no',
                'verification_status' => "ADD COLUMN verification_status ENUM('pending_verification','approved','rejected') NOT NULL DEFAULT 'approved' AFTER active",
                'registration_source' => "ADD COLUMN registration_source ENUM('cockpit','self_register') NOT NULL DEFAULT 'cockpit' AFTER verification_status",
            ];
            foreach ($alter as $col => $sql) {
                if (!isset($cols[$col])) {
                    $this->master->query("ALTER TABLE saas_partners {$sql}");
                }
            }
            $idx = $this->master->query("SHOW INDEX FROM saas_partners WHERE Key_name = 'uq_partner_username'")->row();
            if (!$idx) {
                $this->master->query('ALTER TABLE saas_partners ADD UNIQUE KEY uq_partner_username(username)');
            }
        }
        if ($this->master->table_exists('saas_leads')) {
            $lCols = [];
            foreach ($this->master->query('SHOW COLUMNS FROM saas_leads')->result() as $c) {
                $lCols[strtolower((string)$c->Field)] = true;
            }
            if (!isset($lCols['partner_id'])) {
                $this->master->query('ALTER TABLE saas_leads ADD COLUMN partner_id BIGINT UNSIGNED NULL AFTER id');
                $this->master->query('ALTER TABLE saas_leads ADD KEY idx_lead_partner(partner_id)');
            }
            if (!isset($lCols['referral_code'])) {
                $this->master->query('ALTER TABLE saas_leads ADD COLUMN referral_code VARCHAR(40) NULL AFTER partner_id');
            }
        }
    }

    public function registerPartnerSelf(array $payload): array
    {
        $this->ensureMasterSchema();
        $nama = trim((string)($payload['nama'] ?? ''));
        $contactName = trim((string)($payload['contact_name'] ?? $nama));
        $type = strtolower(trim((string)($payload['partner_type'] ?? 'referral')));
        if (!in_array($type, ['referral', 'implementator', 'association'], true)) {
            throw new RuntimeException('Kategori mitra harus referral, implementator, atau association.');
        }
        if ($nama === '') throw new RuntimeException('Nama mitra / reseller / komunitas wajib diisi.');
        $waRaw = trim((string)($payload['no_wa'] ?? ''));
        $noWa = $this->normalizeWhatsapp($waRaw);
        if ($noWa === null) throw new RuntimeException('Nomor WhatsApp valid wajib diisi (mis. 0851... atau 62851...).');
        $email = trim((string)($payload['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Format email tidak valid.');
        }
        $username = strtolower(trim((string)($payload['username'] ?? '')));
        if (!preg_match('/^[a-z0-9._-]{4,50}$/', $username)) {
            throw new RuntimeException('Username login mitra harus 4-50 karakter huruf kecil, angka, titik, garis bawah, atau strip.');
        }
        if ($this->master->get_where('saas_partners', ['username' => $username])->row()) {
            throw new RuntimeException('Username mitra sudah terdaftar. Silakan gunakan username lain.');
        }
        $password = (string)($payload['password'] ?? '');
        if (strlen($password) < 8) {
            throw new RuntimeException('Password akun mitra minimal 8 karakter.');
        }

        // Generate unique partner referral code
        $prefix = $type === 'association' ? 'KOM' : ($type === 'implementator' ? 'IMP' : 'MTR');
        $code = $prefix . '-' . strtoupper(bin2hex(random_bytes(3)));
        while ($this->master->get_where('saas_partners', ['code' => $code])->row()) {
            $code = $prefix . '-' . strtoupper(bin2hex(random_bytes(3)));
        }

        $defaultSetupRate = $type === 'implementator' ? 20.0 : 10.0;
        $defaultRecurringRate = $type === 'association' ? 5.0 : 10.0;

        $this->master->insert('saas_partners', [
            'code' => $code,
            'username' => $username,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'nama' => mb_substr($nama, 0, 160),
            'partner_type' => $type,
            'contact_name' => mb_substr($contactName, 0, 120),
            'no_wa' => $noWa,
            'email' => $email !== '' ? mb_substr($email, 0, 150) : null,
            'setup_split_percent' => $defaultSetupRate,
            'recurring_percent' => $defaultRecurringRate,
            'setup_rate' => $defaultSetupRate,
            'recurring_rate' => $defaultRecurringRate,
            'payout_mode' => 'direct',
            'bank_name' => mb_substr(trim((string)($payload['bank_name'] ?? '')), 0, 80) ?: null,
            'bank_account_no' => mb_substr(trim((string)($payload['bank_account_no'] ?? '')), 0, 80) ?: null,
            'bank_account_holder' => mb_substr(trim((string)($payload['bank_account_holder'] ?? '')), 0, 150) ?: null,
            'active' => 0,
            'verification_status' => 'pending_verification',
            'registration_source' => 'self_register',
        ]);
        $id = (int)$this->master->insert_id();
        $this->audit(null, 'partner_self_register', 'saas_partner', (string)$id, 'Mitra mendaftar mandiri (pending verifikasi): ' . $code, ['partner_type' => $type, 'username' => $username, 'verification_status' => 'pending_verification']);
        return [
            'id' => $id,
            'code' => $code,
            'username' => $username,
            'nama' => mb_substr($nama, 0, 160),
            'partner_type' => $type,
            'status' => 'pending_verification',
            'verification_status' => 'pending_verification',
        ];
    }

    public function authenticatePartner(string $identifier, string $password): ?array
    {
        $this->ensureMasterSchema();
        $idKey = strtolower(trim($identifier));
        if ($idKey === '' || $password === '') return null;
        $query = $this->master->where('active', 1);
        if ($this->master->field_exists('verification_status', 'saas_partners')) {
            $query->where('verification_status', 'approved');
        }
        $row = $query
            ->group_start()
            ->where('username', $idKey)
            ->or_where('code', strtoupper(trim($identifier)))
            ->or_where('email', $idKey)
            ->group_end()
            ->get('saas_partners')
            ->row_array();
        if (!$row || empty($row['password_hash']) || !password_verify($password, (string)$row['password_hash'])) {
            return null;
        }
        unset($row['password_hash']);
        return $row;
    }

    public function partnerPortalDashboard(int $partnerId): array
    {
        $this->ensureMasterSchema();
        $where = ['id' => $partnerId, 'active' => 1];
        if ($this->master->field_exists('verification_status', 'saas_partners')) {
            $where['verification_status'] = 'approved';
        }
        $partner = $this->master->select('id,code,username,nama,partner_type,contact_name,no_wa,email,setup_rate,recurring_rate,payout_mode,saving_goal_label,bank_name,bank_account_no,bank_account_holder,active,created_at')
            ->get_where('saas_partners', $where)
            ->row_array();
        if (!$partner) throw new RuntimeException('UNAUTHENTICATED');

        // Strictly isolated: only leads owned by this partner (no other customer data, no school URLs!)
        $leads = $this->master->select('id,nama_sekolah,jenjang,jumlah_siswa,kabupaten_kota,nama_pic,jabatan,no_wa,paket_minat,status,catatan,next_followup_date,created_at')
            ->from('saas_leads')
            ->group_start()
            ->where('partner_id', $partnerId)
            ->or_where('referral_code', (string)$partner['code'])
            ->group_end()
            ->order_by('id', 'DESC')
            ->limit(200)
            ->get()->result_array();

        // Strictly isolated: only commissions belonging to this partner, WITHOUT school domain/URL/tenant login info
        $commissions = $this->master->select('c.id,c.commission_type,c.base_amount,c.percent,c.commission_amount,c.status,c.package_name,c.paid_out_amount,c.eligible_payout_at,c.paid_at,c.created_at,t.nama_sekolah')
            ->from('saas_partner_commissions c')
            ->join('saas_tenants t', 't.id = c.tenant_id', 'left')
            ->where('c.partner_id', $partnerId)
            ->order_by('c.id', 'DESC')
            ->limit(200)
            ->get()->result_array();

        $summary = [
            'total_leads' => count($leads),
            'closing_leads' => count(array_filter($leads, static fn($l) => ($l['status'] ?? '') === 'closing')),
            'waiting_balance' => 0.0,
            'saved_balance' => 0.0,
            'ready_balance' => 0.0,
            'paid_total' => 0.0,
        ];
        foreach ($commissions as $c) {
            $amt = (float)($c['commission_amount'] ?? 0);
            $paidOut = (float)($c['paid_out_amount'] ?? 0);
            $rem = max(0.0, $amt - $paidOut);
            $st = (string)($c['status'] ?? '');
            if (in_array($st, ['held', 'waiting_clearance'], true)) $summary['waiting_balance'] += $rem;
            elseif ($st === 'saved_balance') $summary['saved_balance'] += $rem;
            elseif ($st === 'ready_to_payout') $summary['ready_balance'] += $rem;
            elseif ($st === 'paid') $summary['paid_total'] += ($paidOut > 0 ? $paidOut : $amt);
        }

        return [
            'partner' => $partner,
            'summary' => $summary,
            'leads' => $leads,
            'commissions' => $commissions,
            'packages' => $this->listPublicPackages(),
        ];
    }

    public function partnerSubmitLead(int $partnerId, array $payload): array
    {
        $this->ensureMasterSchema();
        $where = ['id' => $partnerId, 'active' => 1];
        if ($this->master->field_exists('verification_status', 'saas_partners')) {
            $where['verification_status'] = 'approved';
        }
        $partner = $this->master->get_where('saas_partners', $where)->row();
        if (!$partner) throw new RuntimeException('UNAUTHENTICATED');

        $namaSekolah = trim((string)($payload['nama_sekolah'] ?? ''));
        $namaPic = trim((string)($payload['nama_pic'] ?? ''));
        $noWa = trim((string)($payload['no_wa'] ?? ''));
        if ($namaSekolah === '' || $namaPic === '' || $noWa === '') {
            throw new RuntimeException('Nama sekolah, nama PIC, dan nomor WhatsApp prospek wajib diisi.');
        }

        $insert = [
            'partner_id' => $partnerId,
            'referral_code' => (string)$partner->code,
            'nama_sekolah' => mb_substr($namaSekolah, 0, 160),
            'jenjang' => mb_substr(trim((string)($payload['jenjang'] ?? 'SMA/SMK')), 0, 40),
            'jumlah_siswa' => max(0, (int)($payload['jumlah_siswa'] ?? 0)),
            'student_count' => max(0, (int)($payload['jumlah_siswa'] ?? 0)),
            'kabupaten_kota' => mb_substr(trim((string)($payload['kabupaten_kota'] ?? 'Belum diisi')), 0, 100),
            'nama_pic' => mb_substr($namaPic, 0, 120),
            'jabatan' => mb_substr(trim((string)($payload['jabatan'] ?? 'Kepala Sekolah / PIC')), 0, 80),
            'no_wa' => mb_substr($noWa, 0, 30),
            'kebutuhan_utama' => mb_substr(trim((string)($payload['kebutuhan_utama'] ?? 'Demo & Penawaran Nalarist OS')), 0, 160),
            'paket_minat' => mb_substr(trim((string)($payload['paket_minat'] ?? '')), 0, 60),
            'sumber_lead' => 'partner_portal',
            'status' => 'lead_baru',
            'catatan' => trim((string)($payload['catatan'] ?? '')),
        ];
        $this->master->insert('saas_leads', $insert);
        $leadId = (int)$this->master->insert_id();
        $this->audit(null, 'partner_lead_submit', 'saas_lead', (string)$leadId, 'Prospek diinput mitra ' . $partner->code, ['partner_id' => $partnerId, 'nama_sekolah' => $insert['nama_sekolah']]);
        return $this->master->select('id,nama_sekolah,jenjang,jumlah_siswa,kabupaten_kota,nama_pic,jabatan,no_wa,paket_minat,status,catatan,created_at')
            ->get_where('saas_leads', ['id' => $leadId])
            ->row_array();
    }

    public function tenantMonitoring(object $actor, string $view = 'active', string $q = '', int $page = 1, int $perPage = 15): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        $this->assertPermission($actor, 'ringkasan.view');
        $view = in_array($view, ['active', 'churn_risk', 'expiring', 'all'], true) ? $view : 'active';
        $q = strtolower(trim($q));
        $page = max(1, $page);
        $perPage = max(5, min(100, $perPage));

        $tenants = $this->tenantsWithPrimaryDomain();
        $pkgFlagsById = [];
        foreach ($this->master->select('id,package_name,module_flags_json')->get('saas_packages')->result_array() as $pRow) {
            $pkgFlagsById[(int)$pRow['id']] = $pRow;
        }
        $nowTs = time();
        $in30DaysTs = strtotime('+30 days');

        $rows = [];
        $counts = ['active' => 0, 'churn_risk' => 0, 'expiring' => 0, 'all' => count($tenants)];
        foreach ($tenants as $t) {
            $dbName = (string)($t->db_name ?? '');
            $last = null;
            if (preg_match('/^[a-zA-Z0-9_]+$/', $dbName)) {
                $qr = $this->master->query("SELECT MAX(updated_at) last_at FROM `{$dbName}`.log");
                if ($qr) {
                    $r = $qr->row();
                    $last = $r ? $r->last_at : null;
                }
            }
            $isChurn = !$last || strtotime($last) < strtotime('-14 days');
            $expDate = $t->expired_at ?? ($t->trial_ends_at ?? null);
            $expTs = $expDate ? strtotime((string)$expDate) : false;
            $daysLeft = $expTs !== false ? (int)floor(($expTs - $nowTs) / 86400) : null;
            $inGrace = in_array((string)$t->status, ['grace_warning', 'grace_period', 'soft_readonly', 'expired'], true);
            $isExpiring = $inGrace || ($expTs !== false && $expTs <= $in30DaysTs);

            if ((string)$t->status === 'active') $counts['active']++;
            if ($isChurn) $counts['churn_risk']++;
            if ($isExpiring) $counts['expiring']++;

            $matchView = $view === 'all'
                || ($view === 'active' && (string)$t->status === 'active')
                || ($view === 'churn_risk' && $isChurn)
                || ($view === 'expiring' && $isExpiring);
            if (!$matchView) continue;

            if ($q !== '') {
                $haystack = strtolower(($t->nama_sekolah ?? '') . ' ' . ($t->kode_tenant ?? '') . ' ' . ($t->primary_domain ?? ''));
                if (strpos($haystack, $q) === false) continue;
            }

            $pkgRow = $pkgFlagsById[(int)($t->package_id ?? 0)] ?? null;
            $effectiveModules = $this->resolveTenantModuleFlags($pkgRow['module_flags_json'] ?? null, $t->module_overrides_json ?? null);
            $rows[] = [
                'id' => (int)$t->id,
                'kode_tenant' => (string)$t->kode_tenant,
                'nama_sekolah' => (string)$t->nama_sekolah,
                'status' => (string)$t->status,
                'package_id' => (int)($t->package_id ?? 0),
                'package_name' => $pkgRow['package_name'] ?? 'Default',
                'primary_domain' => $t->primary_domain ?? null,
                'last_activity' => $last,
                'is_churn_risk' => $isChurn,
                'expired_at' => $expDate,
                'days_remaining' => $daysLeft,
                'is_expiring' => $isExpiring,
                'module_flags' => $effectiveModules,
                'has_module_overrides' => !empty($t->module_overrides_json),
            ];
        }

        if ($view === 'expiring') {
            usort($rows, static fn($a, $b) => ($a['days_remaining'] ?? 9999) <=> ($b['days_remaining'] ?? 9999));
        }

        $total = count($rows);
        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;
        $paged = array_slice($rows, $offset, $perPage);

        return [
            'view' => $view,
            'q' => $q,
            'counts' => $counts,
            'items' => $paged,
            'pagination' => [
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
            ],
        ];
    }

    // =========================================================================
    // PER-MODULE ON/OFF GATING (3 CORE ALWAYS-ON + 17 OPTIONAL MODULES) — v12
    // =========================================================================

    protected function ensureTenantModuleFlagsSchema(): void
    {
        if ($this->master->table_exists('saas_packages') && !$this->master->field_exists('module_flags_json', 'saas_packages')) {
            $this->master->query('ALTER TABLE saas_packages ADD COLUMN module_flags_json TEXT NULL AFTER features_json');
        }
        if ($this->master->table_exists('saas_tenants') && !$this->master->field_exists('module_overrides_json', 'saas_tenants')) {
            $this->master->query('ALTER TABLE saas_tenants ADD COLUMN module_overrides_json TEXT NULL AFTER max_siswa_override');
        }
    }

    public function schoolModuleCatalog(): array
    {
        return [
            ['key' => 'master', 'label' => 'Data Master (Siswa, Guru, Kelas, Mapel)', 'group' => 'Core Wajib (Always-ON)', 'is_core' => true],
            ['key' => 'users', 'label' => 'Manajemen Akun & Role Sekolah', 'group' => 'Core Wajib (Always-ON)', 'is_core' => true],
            ['key' => 'settings', 'label' => 'Pengaturan Sekolah, Kop Surat & Setup', 'group' => 'Core Wajib (Always-ON)', 'is_core' => true],
            ['key' => 'sdm', 'label' => 'SDM & Presensi GTK', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'elearning', 'label' => 'E-Learning & Jadwal KBM', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'presensi', 'label' => 'Presensi Gerbang QR & Radar KBM', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'bk', 'label' => 'Bimbingan Konseling (BK)', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'kesiswaan', 'label' => 'Kesiswaan, OSIS/OSIM & Talenta', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'perpustakaan', 'label' => 'E-Perpustakaan & Sirkulasi', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'sarpras', 'label' => 'Sarana & Prasarana (KIR/BMN)', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'humas', 'label' => 'Humas, Tamu & Kemitraan', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'operasional', 'label' => 'Operasional (Surat, UKS, Tahfidz, Kantin)', 'group' => 'KBM & Operasional', 'is_core' => false],
            ['key' => 'kurikulum', 'label' => 'Kurikulum & Perangkat Ajar', 'group' => 'Evaluasi & AI', 'is_core' => false],
            ['key' => 'cbt', 'label' => 'CBT Command Center (Ujian Online)', 'group' => 'Evaluasi & AI', 'is_core' => false],
            ['key' => 'rapor', 'label' => 'Rapor Merdeka, 8DPL & K13', 'group' => 'Evaluasi & AI', 'is_core' => false],
            ['key' => 'ai_studio', 'label' => 'NOS AI Studio & Asisten Guru', 'group' => 'Evaluasi & AI', 'is_core' => false],
            ['key' => 'keuangan', 'label' => 'Keuangan Siswa (Tagihan SPP & Kasir)', 'group' => 'Keuangan & Tata Kelola', 'is_core' => false],
            ['key' => 'keuangan_institusi', 'label' => 'Keuangan Institusi (RKAS, BKU & Payroll)', 'group' => 'Keuangan & Tata Kelola', 'is_core' => false],
            ['key' => 'webprofile', 'label' => 'Website Profil CMS & PPDB Online', 'group' => 'Keuangan & Tata Kelola', 'is_core' => false],
            ['key' => 'eksekutif', 'label' => 'Dashboard Eksekutif & EWS', 'group' => 'Keuangan & Tata Kelola', 'is_core' => false],
            ['key' => 'intelligence_prompt', 'label' => 'Add-On: NOS Intelligence Prompt (Engine Prompt Bahan Ajar Guru)', 'group' => 'Add-On Plug & Play', 'is_core' => false, 'is_addon' => true],
        ];
    }

    protected function sanitizeModuleFlagsMap(array $input, bool $onlyProvidedKeys = false): array
    {
        $out = [];
        foreach ($this->schoolModuleCatalog() as $m) {
            $k = $m['key'];
            if (!empty($m['is_core'])) {
                $out[$k] = true;
                continue;
            }
            if ($onlyProvidedKeys && !array_key_exists($k, $input)) {
                continue;
            }
            $defaultEnabled = empty($m['is_addon']);
            $out[$k] = array_key_exists($k, $input) ? !empty($input[$k]) : $defaultEnabled;
        }
        return $out;
    }

    public function resolveTenantModuleFlags(?string $packageFlagsJson, ?string $tenantOverridesJson): array
    {
        $base = [];
        foreach ($this->schoolModuleCatalog() as $m) {
            $base[$m['key']] = empty($m['is_addon']); // Standard modules default ON, Plug & Play Add-Ons default OFF
        }
        if ($packageFlagsJson !== null && trim($packageFlagsJson) !== '') {
            $decPkg = json_decode($packageFlagsJson, true);
            if (is_array($decPkg)) {
                foreach ($this->sanitizeModuleFlagsMap($decPkg, true) as $k => $v) {
                    $base[$k] = $v;
                }
            }
        }
        if ($tenantOverridesJson !== null && trim($tenantOverridesJson) !== '') {
            $decOv = json_decode($tenantOverridesJson, true);
            if (is_array($decOv)) {
                foreach ($this->sanitizeModuleFlagsMap($decOv, true) as $k => $v) {
                    $base[$k] = $v;
                }
            }
        }
        // Core always ON
        $base['master'] = true;
        $base['users'] = true;
        $base['settings'] = true;
        return $base;
    }

    public function saveTenantModuleOverrides(object $actor, int $tenantId, ?array $overrides, bool $resetToPackage = false): array
    {
        $this->assertRole($actor, ['owner']);
        $tenant = $this->master->get_where('saas_tenants', ['id' => $tenantId])->row();
        if (!$tenant) throw new RuntimeException('Tenant tidak ditemukan.');
        $pkg = !empty($tenant->package_id) ? $this->master->get_where('saas_packages', ['id' => (int)$tenant->package_id])->row() : null;

        if ($resetToPackage || $overrides === null) {
            $this->master->where('id', $tenantId)->update('saas_tenants', ['module_overrides_json' => null]);
            $ovJson = null;
        } else {
            $clean = $this->sanitizeModuleFlagsMap($overrides, false);
            $ovJson = json_encode($clean, JSON_UNESCAPED_UNICODE);
            $this->master->where('id', $tenantId)->update('saas_tenants', ['module_overrides_json' => $ovJson]);
        }

        $effective = $this->resolveTenantModuleFlags($pkg->module_flags_json ?? null, $ovJson);
        $this->audit($actor, 'tenant_modules_save', 'tenant', (string)$tenantId, 'Konfigurasi modul sekolah (On/Off) diperbarui', ['reset' => $resetToPackage]);
        return [
            'tenant_id' => $tenantId,
            'has_module_overrides' => !$resetToPackage && $ovJson !== null,
            'module_flags' => $effective,
        ];
    }

    public function addonIntelligencePromptOverview(object $actor): array
    {
        $this->assertRole($actor, ['owner', 'accounting', 'staff_ops']);
        $this->ensureTenantModuleFlagsSchema();
        Nos_intelligence_prompt_catalog::ensureGlobalBlueprintsTable($this->master);
        $addonKey = Nos_intelligence_prompt_catalog::ADDON_KEY;

        $pkgRows = $this->master->order_by('sort_order', 'ASC')->order_by('id', 'ASC')->get('saas_packages')->result_array();
        $pkgMap = [];
        $packages = [];
        $packagesEnabledCount = 0;
        foreach ($pkgRows as $pr) {
            $flags = $this->resolveTenantModuleFlags($pr['module_flags_json'] ?? null, null);
            $enabled = !empty($flags[$addonKey]);
            if ($enabled) $packagesEnabledCount++;
            $pkgItem = [
                'id' => (int)$pr['id'],
                'package_code' => (string)$pr['package_code'],
                'package_name' => (string)$pr['package_name'],
                'price_monthly' => (float)($pr['price_monthly'] ?? 0),
                'ai_quota_monthly' => (int)($pr['ai_quota_monthly'] ?? 0),
                'is_active' => !empty($pr['is_active']),
                'addon_enabled' => $enabled,
            ];
            $pkgMap[(int)$pr['id']] = $pkgItem;
            $packages[] = $pkgItem;
        }

        $tenantRows = $this->master->select('t.id, t.kode_tenant, t.nama_sekolah, t.status, t.package_id, t.module_overrides_json, p.package_name, p.module_flags_json')
            ->from('saas_tenants t')
            ->join('saas_packages p', 'p.id = t.package_id', 'left')
            ->order_by('t.id', 'DESC')
            ->get()->result_array();

        $tenants = [];
        $tenantsEnabledCount = 0;
        foreach ($tenantRows as $tr) {
            $pkgFlags = $this->resolveTenantModuleFlags($tr['module_flags_json'] ?? null, null);
            $effFlags = $this->resolveTenantModuleFlags($tr['module_flags_json'] ?? null, $tr['module_overrides_json'] ?? null);
            $ovRaw = is_string($tr['module_overrides_json'] ?? null) && trim($tr['module_overrides_json']) !== ''
                ? json_decode($tr['module_overrides_json'], true)
                : null;
            $overrideState = 'inherit';
            if (is_array($ovRaw) && array_key_exists($addonKey, $ovRaw)) {
                $overrideState = !empty($ovRaw[$addonKey]) ? 'enabled' : 'disabled';
            }
            $effectiveEnabled = !empty($effFlags[$addonKey]);
            if ($effectiveEnabled) $tenantsEnabledCount++;
            $tenants[] = [
                'id' => (int)$tr['id'],
                'kode_tenant' => (string)$tr['kode_tenant'],
                'nama_sekolah' => (string)$tr['nama_sekolah'],
                'status' => (string)$tr['status'],
                'package_id' => (int)($tr['package_id'] ?? 0),
                'package_name' => (string)($tr['package_name'] ?? 'Tanpa Paket'),
                'package_enabled' => !empty($pkgFlags[$addonKey]),
                'override_state' => $overrideState,
                'effective_enabled' => $effectiveEnabled,
                'ai_studio_enabled' => !empty($effFlags['ai_studio']),
            ];
        }

        $blueprints = $this->master->order_by('is_active', 'DESC')->order_by('id', 'ASC')->get('saas_prompt_global_blueprints')->result_array();
        $activeBpCount = 0;
        foreach ($blueprints as &$bp) {
            $bp['id'] = (int)$bp['id'];
            $bp['version'] = (int)$bp['version'];
            $bp['is_active'] = !empty($bp['is_active']);
            if ($bp['is_active']) $activeBpCount++;
        }
        unset($bp);

        return [
            'addon_key' => $addonKey,
            'addon_name' => 'NOS Intelligence Prompt',
            'default_enabled' => false,
            'summary' => [
                'total_packages' => count($packages),
                'packages_enabled_count' => $packagesEnabledCount,
                'total_tenants' => count($tenants),
                'tenants_enabled_count' => $tenantsEnabledCount,
                'total_blueprints' => count($blueprints),
                'active_blueprints_count' => $activeBpCount,
            ],
            'packages' => $packages,
            'tenants' => $tenants,
            'global_blueprints' => $blueprints,
            'external_platforms' => Nos_intelligence_prompt_catalog::externalPlatforms(),
            'categories' => Nos_intelligence_prompt_catalog::categories(),
        ];
    }

    public function togglePackageAddon(object $actor, int $packageId, bool $enabled): array
    {
        $this->assertRole($actor, ['owner']);
        $this->ensureTenantModuleFlagsSchema();
        $pkg = $this->master->get_where('saas_packages', ['id' => $packageId])->row();
        if (!$pkg) throw new RuntimeException('Paket langganan tidak ditemukan.');

        $flags = $this->resolveTenantModuleFlags($pkg->module_flags_json ?? null, null);
        $flags[Nos_intelligence_prompt_catalog::ADDON_KEY] = $enabled;
        $json = json_encode($flags, JSON_UNESCAPED_UNICODE);
        if (!$this->master->where('id', $packageId)->update('saas_packages', ['module_flags_json' => $json])) {
            throw new RuntimeException('Gagal memperbarui status add-on pada paket.');
        }
        $this->audit($actor, 'addon_package_toggle', 'package', (string)$packageId, 'Add-On NOS Intelligence Prompt pada paket diubah', [
            'addon' => Nos_intelligence_prompt_catalog::ADDON_KEY,
            'enabled' => $enabled,
        ]);
        return ['package_id' => $packageId, 'addon_enabled' => $enabled, 'module_flags' => $flags];
    }

    public function toggleTenantAddon(object $actor, int $tenantId, string $mode): array
    {
        $this->assertRole($actor, ['owner']);
        $this->ensureTenantModuleFlagsSchema();
        if (!in_array($mode, ['enable', 'disable', 'inherit'], true)) {
            throw new RuntimeException('Mode aktivasi add-on sekolah tidak valid.');
        }
        $tenant = $this->master->get_where('saas_tenants', ['id' => $tenantId])->row();
        if (!$tenant) throw new RuntimeException('Sekolah tenant tidak ditemukan.');
        $pkg = !empty($tenant->package_id) ? $this->master->get_where('saas_packages', ['id' => (int)$tenant->package_id])->row() : null;

        $ov = [];
        if (is_string($tenant->module_overrides_json ?? null) && trim($tenant->module_overrides_json) !== '') {
            $dec = json_decode($tenant->module_overrides_json, true);
            if (is_array($dec)) $ov = $dec;
        }
        $addonKey = Nos_intelligence_prompt_catalog::ADDON_KEY;
        if ($mode === 'inherit') {
            unset($ov[$addonKey]);
        } else {
            $ov[$addonKey] = ($mode === 'enable');
        }
        $ovJson = !empty($ov) ? json_encode($ov, JSON_UNESCAPED_UNICODE) : null;
        if (!$this->master->where('id', $tenantId)->update('saas_tenants', ['module_overrides_json' => $ovJson])) {
            throw new RuntimeException('Gagal menyimpan status add-on sekolah.');
        }
        $effective = $this->resolveTenantModuleFlags($pkg->module_flags_json ?? null, $ovJson);
        $this->audit($actor, 'addon_tenant_toggle', 'tenant', (string)$tenantId, 'Add-On NOS Intelligence Prompt sekolah diperbarui', [
            'addon' => $addonKey,
            'mode' => $mode,
            'effective_enabled' => !empty($effective[$addonKey]),
        ]);
        return [
            'tenant_id' => $tenantId,
            'override_state' => $mode === 'inherit' ? 'inherit' : ($mode === 'enable' ? 'enabled' : 'disabled'),
            'effective_enabled' => !empty($effective[$addonKey]),
            'module_flags' => $effective,
        ];
    }

    public function saveGlobalPromptBlueprint(object $actor, array $payload): array
    {
        $this->assertRole($actor, ['owner']);
        Nos_intelligence_prompt_catalog::ensureGlobalBlueprintsTable($this->master);

        $id = (int)($payload['id'] ?? 0);
        $title = trim(strip_tags((string)($payload['title'] ?? '')));
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '-', trim((string)($payload['blueprint_code'] ?? ''))));
        $category = trim((string)($payload['category'] ?? 'bahan_ajar_docx'));
        $platform = trim((string)($payload['target_platform'] ?? 'omni_llm'));
        $jenjangScope = trim((string)($payload['jenjang_scope'] ?? 'all')) ?: 'all';
        $description = trim(strip_tags((string)($payload['description'] ?? '')));
        $sysInst = trim(strip_tags((string)($payload['system_instruction'] ?? '')));
        $outContract = trim(strip_tags((string)($payload['output_contract'] ?? '')));

        if ($title === '' || $code === '' || $outContract === '') {
            throw new RuntimeException('Kode blueprint, judul, dan kontrak output wajib diisi.');
        }
        $validPlatforms = array_column(Nos_intelligence_prompt_catalog::externalPlatforms(), 'code');
        if (!in_array($platform, $validPlatforms, true)) {
            throw new RuntimeException('Target platform eksternal tidak dikenali.');
        }
        $validCategories = array_column(Nos_intelligence_prompt_catalog::categories(), 'code');
        if (!in_array($category, $validCategories, true)) {
            throw new RuntimeException('Kategori blueprint tidak valid.');
        }

        $existing = $id > 0 ? $this->master->get_where('saas_prompt_global_blueprints', ['id' => $id])->row_array() : null;
        $dup = $this->master->get_where('saas_prompt_global_blueprints', ['blueprint_code' => $code])->row_array();
        if ($dup && (int)$dup['id'] !== $id) {
            throw new RuntimeException('Kode blueprint sudah digunakan.');
        }

        $data = [
            'blueprint_code' => substr($code, 0, 64),
            'title' => mb_substr($title, 0, 190),
            'category' => $category,
            'target_platform' => $platform,
            'jenjang_scope' => substr($jenjangScope, 0, 40),
            'description' => $description,
            'system_instruction' => $sysInst,
            'output_contract' => $outContract,
            'is_active' => array_key_exists('is_active', $payload) ? (!empty($payload['is_active']) ? 1 : 0) : 1,
        ];

        if ($existing) {
            $data['version'] = (int)$existing['version'] + 1;
            $this->master->where('id', $id)->update('saas_prompt_global_blueprints', $data);
        } else {
            $data['version'] = 1;
            $this->master->insert('saas_prompt_global_blueprints', $data);
            $id = (int)$this->master->insert_id();
        }
        $this->audit($actor, 'global_prompt_blueprint_save', 'prompt_blueprint', (string)$id, 'Blueprint global NOS Intelligence Prompt disimpan', ['code' => $code]);
        $saved = $this->master->get_where('saas_prompt_global_blueprints', ['id' => $id])->row_array();
        $saved['id'] = (int)$saved['id'];
        $saved['version'] = (int)$saved['version'];
        $saved['is_active'] = !empty($saved['is_active']);
        return $saved;
    }

    public function toggleGlobalPromptBlueprint(object $actor, int $id, bool $isActive): array
    {
        $this->assertRole($actor, ['owner']);
        Nos_intelligence_prompt_catalog::ensureGlobalBlueprintsTable($this->master);
        $row = $this->master->get_where('saas_prompt_global_blueprints', ['id' => $id])->row();
        if (!$row) throw new RuntimeException('Blueprint global tidak ditemukan.');
        $this->master->where('id', $id)->update('saas_prompt_global_blueprints', ['is_active' => $isActive ? 1 : 0]);
        $this->audit($actor, 'global_prompt_blueprint_toggle', 'prompt_blueprint', (string)$id, 'Status blueprint global diubah', ['is_active' => $isActive]);
        return ['id' => $id, 'is_active' => $isActive];
    }

    // =========================================================================
    // NOS-P3-01: Module Preset Good/Better/Best
    // =========================================================================

    public function getModulePresets(): array
    {
        $catalog = $this->schoolModuleCatalog();
        // Core modules are always ON; we build preset keys from non-core catalog entries.
        $good = [];
        $better = [];
        $best = [];
        foreach ($catalog as $m) {
            if (!empty($m['is_core'])) continue; // core always ON, not part of preset keys
            $key = $m['key'];
            $group = $m['group'] ?? '';
            // Good: KBM essential (presensi, elearning, sdm, kurikulum, rapor, keuangan, webprofile, ppdb through webprofile/kesiswaan)
            if (in_array($key, ['sdm','elearning','presensi','kesiswaan','kurikulum','rapor','keuangan','webprofile'], true)) {
                $good[] = $key;
            }
            // Better: Good + institutional finance, CBT, BK, library, sarpras, humas, ops
            if (in_array($key, ['sdm','elearning','presensi','kesiswaan','kurikulum','rapor','keuangan',
                                'webprofile','keuangan_institusi','cbt','bk','perpustakaan','sarpras','humas','operasional'], true)) {
                $better[] = $key;
            }
            // Best: Better + AI studio, analytics/eksekutif, intelligence_prompt addon
            if (in_array($key, ['sdm','elearning','presensi','kesiswaan','kurikulum','rapor','keuangan',
                                'webprofile','keuangan_institusi','cbt','bk','perpustakaan','sarpras','humas','operasional',
                                'ai_studio','eksekutif','intelligence_prompt'], true)) {
                $best[] = $key;
            }
        }
        $makeFlags = function(array $enabledKeys) use ($catalog): array {
            $flags = [];
            foreach ($catalog as $m) {
                if (!empty($m['is_core'])) {
                    $flags[$m['key']] = true;
                    continue;
                }
                $flags[$m['key']] = in_array($m['key'], $enabledKeys, true);
            }
            return $flags;
        };
        return [
            'good' => [
                'label' => 'Good',
                'description' => 'Modul inti wajib: presensi, e-learning, kurikulum, rapor, keuangan siswa, website & PPDB, kesiswaan, SDM.',
                'module_flags' => $makeFlags($good),
            ],
            'better' => [
                'label' => 'Better',
                'description' => 'Good + keuangan institusi, CBT, BK, perpustakaan, sarana, humas, dan operasional.',
                'module_flags' => $makeFlags($better),
            ],
            'best' => [
                'label' => 'Best',
                'description' => 'Better + NOS AI Studio, dashboard eksekutif, dan add-on Intelligence Prompt.',
                'module_flags' => $makeFlags($best),
            ],
        ];
    }

    public function applyModulePreset(object $actor, int $packageId, string $preset): array
    {
        $this->assertRole($actor, ['owner']);
        $validPresets = ['good', 'better', 'best'];
        if (!in_array($preset, $validPresets, true)) {
            throw new RuntimeException('Preset tidak valid. Gunakan: good, better, atau best.');
        }
        $this->ensureTenantModuleFlagsSchema();
        $pkg = $this->master->get_where('saas_packages', ['id' => $packageId])->row();
        if (!$pkg) throw new RuntimeException('Paket tidak ditemukan.');

        $presets = $this->getModulePresets();
        $presetFlags = $presets[$preset]['module_flags'];

        // Merge: start from existing flags, override with preset flags, keep custom flags not in preset
        $existingFlags = $this->resolveTenantModuleFlags($pkg->module_flags_json ?? null, null);
        $mergedFlags = $existingFlags;
        foreach ($presetFlags as $key => $value) {
            $mergedFlags[$key] = $value;
        }
        // Core always ON
        $mergedFlags['master'] = true;
        $mergedFlags['users'] = true;
        $mergedFlags['settings'] = true;

        $json = json_encode($mergedFlags, JSON_UNESCAPED_UNICODE);
        // DILARANG: jangan sentuh kolom harga apapun (ADR-003)
        $this->master->where('id', $packageId)->update('saas_packages', ['module_flags_json' => $json]);
        $this->audit($actor, 'package_preset_apply', 'saas_package', (string)$packageId, 'Preset modul paket diterapkan', ['preset' => $preset]);
        return [
            'preset' => $preset,
            'package_id' => $packageId,
            'module_flags' => $mergedFlags,
        ];
    }

    // =========================================================================
    // NOS-P3-02: Yayasan Executive Rollup
    // =========================================================================

    public function ensureYayasanGroupSchema(): void
    {
        $this->ensureMasterSchemaVersionTable();
        $version = $this->master->get_where('saas_master_schema_versions', ['component' => 'backoffice'])->row();
        if ($version && (int)$version->version >= 15) return;

        // Add yayasan_id to saas_tenants if not exists
        if ($this->master->table_exists('saas_tenants') && !$this->master->field_exists('yayasan_id', 'saas_tenants')) {
            $this->master->query('ALTER TABLE saas_tenants ADD COLUMN yayasan_id INT UNSIGNED NULL DEFAULT NULL AFTER id');
        }

        // Create saas_yayasan_groups table if not exists
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_yayasan_groups (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            nama_yayasan VARCHAR(200) NOT NULL,
            kode_yayasan VARCHAR(40) NOT NULL,
            contact_email VARCHAR(160) NULL,
            contact_phone VARCHAR(40) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            UNIQUE KEY uq_kode_yayasan(kode_yayasan)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Bump schema version to 15
        $this->master->replace('saas_master_schema_versions', [
            'component' => 'backoffice',
            'version' => 15,
            'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * ensureAndroidBuildSchema — adds Android build tracking columns to saas_tenants.
     *
     * Idempotent; uses version 16 of the backoffice schema version table.
     * Calls Android_build_schema::applyAndroidBuildColumnsWithPdo() with a PDO
     * connection to nos_saas_master (NOT a tenant DB).
     */
    public function ensureAndroidBuildSchema(): void
    {
        $this->ensureMasterSchemaVersionTable();
        $version = $this->master->get_where('saas_master_schema_versions', ['component' => 'backoffice'])->row();
        if ($version && (int)$version->version >= 17) return;

        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';
        $db   = defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master';

        $pdo = new PDO(
            "mysql:host={$host};dbname={$db};charset=utf8mb4",
            $user, $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        Android_build_schema::applyAndroidBuildColumnsWithPdo($pdo, true);

        // Bump schema version to 17 (adds apk_sha256_* columns)
        $this->master->replace('saas_master_schema_versions', [
            'component'  => 'backoffice',
            'version'    => 17,
            'applied_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function listYayasanGroups(): array
    {
        $this->ensureYayasanGroupSchema();
        $rows = $this->master->order_by('id', 'ASC')->get('saas_yayasan_groups')->result_array();
        foreach ($rows as &$row) {
            $row['id'] = (int)$row['id'];
            // Count units
            $cnt = $this->master->where('yayasan_id', $row['id'])->count_all_results('saas_tenants');
            $row['unit_count'] = (int)$cnt;
        }
        unset($row);
        return $rows;
    }

    public function upsertYayasanGroup(object $actor, array $data): int
    {
        $this->assertRole($actor, ['owner']);
        $this->ensureYayasanGroupSchema();
        $id = (int)($data['id'] ?? 0);
        $nama = trim((string)($data['nama_yayasan'] ?? ''));
        $kode = trim((string)($data['kode_yayasan'] ?? ''));
        $email = trim((string)($data['contact_email'] ?? '')) ?: null;
        $phone = trim((string)($data['contact_phone'] ?? '')) ?: null;

        if ($nama === '' || $kode === '') {
            throw new RuntimeException('nama_yayasan dan kode_yayasan wajib diisi.');
        }
        $kode = strtoupper(preg_replace('/[^A-Z0-9_\-]/i', '', $kode));
        if (strlen($kode) < 2) throw new RuntimeException('kode_yayasan tidak valid.');

        // Check duplicate kode
        $existing = $this->master->get_where('saas_yayasan_groups', ['kode_yayasan' => $kode])->row();
        if ($existing && (int)$existing->id !== $id) {
            throw new RuntimeException('Kode yayasan sudah digunakan oleh grup lain.');
        }

        $payload = [
            'nama_yayasan' => mb_substr($nama, 0, 200),
            'kode_yayasan' => substr($kode, 0, 40),
            'contact_email' => $email ? substr($email, 0, 160) : null,
            'contact_phone' => $phone ? substr($phone, 0, 40) : null,
        ];

        if ($id > 0) {
            $row = $this->master->get_where('saas_yayasan_groups', ['id' => $id])->row();
            if (!$row) throw new RuntimeException('Grup yayasan tidak ditemukan.');
            $this->master->where('id', $id)->update('saas_yayasan_groups', $payload);
        } else {
            $this->master->insert('saas_yayasan_groups', $payload);
            $id = (int)$this->master->insert_id();
        }
        $this->audit($actor, 'yayasan_group_upsert', 'yayasan_group', (string)$id, 'Grup yayasan disimpan', ['kode' => $kode]);
        return $id;
    }

    public function assignTenantToYayasan(object $actor, int $tenantId, int $yayasanId): bool
    {
        $this->assertRole($actor, ['owner']);
        $this->ensureYayasanGroupSchema();
        $tenant = $this->master->get_where('saas_tenants', ['id' => $tenantId])->row();
        if (!$tenant) throw new RuntimeException('Tenant tidak ditemukan.');
        if ($yayasanId > 0) {
            $group = $this->master->get_where('saas_yayasan_groups', ['id' => $yayasanId])->row();
            if (!$group) throw new RuntimeException('Grup yayasan tidak ditemukan.');
        }
        $this->master->where('id', $tenantId)->update('saas_tenants', ['yayasan_id' => $yayasanId > 0 ? $yayasanId : null]);
        $this->audit($actor, 'tenant_yayasan_assign', 'saas_tenant', (string)$tenantId, 'Tenant diasosiasikan ke yayasan', ['yayasan_id' => $yayasanId]);
        return true;
    }

    // -------------------------------------------------------------------------
    // Messenger Tahap 5 — Owner CRM Panel
    // -------------------------------------------------------------------------

    /**
     * Return CRM moments relevant for Owner to act on today/this week.
     * All queries run on nos_saas_master. Fails gracefully — returns [] on error.
     */
    public function getCrmMoments(int $limit = 20): array
    {
        $moments = [];
        try {
            if (!$this->master->table_exists('saas_tenants')) {
                return [];
            }
            $today     = date('Y-m-d');
            $todayM    = (int)date('m');
            $todayD    = (int)date('d');
            $in7Days   = date('Y-m-d', strtotime('+7 days'));

            // Build a list of day/month pairs for the next 7 days (anniversary window)
            $dayMonthWindow = [];
            for ($i = 0; $i <= 7; $i++) {
                $ts = strtotime("+{$i} days");
                $dayMonthWindow[] = sprintf("(DAY(t.created_at)=%d AND MONTH(t.created_at)=%d)", (int)date('d', $ts), (int)date('m', $ts));
            }
            $windowSql = implode(' OR ', $dayMonthWindow);

            // 1. Anniversary momen (bergabung NOS hari/minggu ini)
            try {
                $anniversaryRows = $this->master->query(
                    "SELECT t.id AS tenant_id, t.kode_tenant, t.nama_sekolah, t.created_at,
                            YEAR(NOW()) - YEAR(t.created_at) AS tahun_ke
                     FROM saas_tenants t
                     WHERE t.status = 'active' AND ({$windowSql})
                     AND YEAR(t.created_at) < YEAR(NOW())
                     ORDER BY MONTH(t.created_at), DAY(t.created_at)
                     LIMIT 50"
                )->result_array();
                foreach ($anniversaryRows as $row) {
                    $anniversaryDate = date('Y') . '-' . date('m', strtotime($row['created_at'])) . '-' . date('d', strtotime($row['created_at']));
                    $moments[] = [
                        'tenant_id'        => (int)$row['tenant_id'],
                        'kode_tenant'      => (string)$row['kode_tenant'],
                        'nama_sekolah'     => (string)$row['nama_sekolah'],
                        'momen_type'       => 'anniversary',
                        'momen_label'      => 'Anniversary ke-' . $row['tahun_ke'] . ' bergabung NOS',
                        'momen_date'       => $anniversaryDate,
                        'suggested_action' => 'Kirim ucapan apresiasi',
                    ];
                }
            } catch (Throwable $e) {
                log_message('info', 'getCrmMoments anniversary: ' . $e->getMessage());
            }

            // 2. Tenant aktifkan fitur baru dalam 7 hari terakhir (dari saas_tenant_features jika ada)
            try {
                if ($this->master->table_exists('saas_tenant_features')) {
                    $featureRows = $this->master->query(
                        "SELECT f.tenant_id, t.kode_tenant, t.nama_sekolah, f.created_at AS momen_date
                         FROM saas_tenant_features f
                         JOIN saas_tenants t ON t.id = f.tenant_id
                         WHERE f.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                         AND t.status = 'active'
                         GROUP BY f.tenant_id
                         ORDER BY f.created_at DESC
                         LIMIT 50"
                    )->result_array();
                    foreach ($featureRows as $row) {
                        $moments[] = [
                            'tenant_id'        => (int)$row['tenant_id'],
                            'kode_tenant'      => (string)$row['kode_tenant'],
                            'nama_sekolah'     => (string)$row['nama_sekolah'],
                            'momen_type'       => 'fitur_baru',
                            'momen_label'      => 'Aktifkan fitur baru dalam 7 hari terakhir',
                            'momen_date'       => (string)$row['momen_date'],
                            'suggested_action' => 'Panduan dan pendampingan fitur',
                        ];
                    }
                }
            } catch (Throwable $e) {
                log_message('info', 'getCrmMoments fitur_baru: ' . $e->getMessage());
            }

            // 3. Tenant tidak aktif 14 hari (dari last_active_at jika kolom ada)
            try {
                if ($this->master->field_exists('last_active_at', 'saas_tenants')) {
                    $inactiveRows = $this->master->query(
                        "SELECT t.id AS tenant_id, t.kode_tenant, t.nama_sekolah, t.last_active_at AS momen_date
                         FROM saas_tenants t
                         WHERE t.status = 'active'
                         AND (t.last_active_at IS NULL OR t.last_active_at < DATE_SUB(NOW(), INTERVAL 14 DAY))
                         ORDER BY t.last_active_at ASC
                         LIMIT 50"
                    )->result_array();
                    foreach ($inactiveRows as $row) {
                        $moments[] = [
                            'tenant_id'        => (int)$row['tenant_id'],
                            'kode_tenant'      => (string)$row['kode_tenant'],
                            'nama_sekolah'     => (string)$row['nama_sekolah'],
                            'momen_type'       => 'tidak_aktif',
                            'momen_label'      => 'Belum ada aktivitas dalam 14 hari',
                            'momen_date'       => (string)($row['momen_date'] ?? ''),
                            'suggested_action' => 'Follow up, tanyakan kendala',
                        ];
                    }
                }
            } catch (Throwable $e) {
                log_message('info', 'getCrmMoments tidak_aktif: ' . $e->getMessage());
            }

            // 4. Tenant yang baru selesaikan semester pertama (created_at 4–6 bulan lalu)
            try {
                $semesterRows = $this->master->query(
                    "SELECT t.id AS tenant_id, t.kode_tenant, t.nama_sekolah, t.created_at AS momen_date
                     FROM saas_tenants t
                     WHERE t.status = 'active'
                     AND t.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                     AND t.created_at <= DATE_SUB(NOW(), INTERVAL 4 MONTH)
                     ORDER BY t.created_at ASC
                     LIMIT 50"
                )->result_array();
                foreach ($semesterRows as $row) {
                    $moments[] = [
                        'tenant_id'        => (int)$row['tenant_id'],
                        'kode_tenant'      => (string)$row['kode_tenant'],
                        'nama_sekolah'     => (string)$row['nama_sekolah'],
                        'momen_type'       => 'semester_pertama',
                        'momen_label'      => 'Baru selesai semester pertama bersama NOS',
                        'momen_date'       => (string)$row['momen_date'],
                        'suggested_action' => 'Follow up, minta feedback pengalaman',
                    ];
                }
            } catch (Throwable $e) {
                log_message('info', 'getCrmMoments semester_pertama: ' . $e->getMessage());
            }

            // Sort by momen_date ascending, deduplicate by tenant_id+momen_type, apply limit
            usort($moments, static fn($a, $b) => strcmp((string)$a['momen_date'], (string)$b['momen_date']));
            return array_slice($moments, 0, max(1, (int)$limit));
        } catch (Throwable $e) {
            log_message('error', 'getCrmMoments: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Ensure saas_crm_actions table exists (idempotent) and log an Owner CRM action.
     */
    public function logCrmAction(int $tenantId, string $actionType, string $catatan, int $ownerUserId): void
    {
        $validTypes = ['pesan', 'telepon', 'hadir', 'promo', 'lainnya'];
        if (!in_array($actionType, $validTypes, true)) {
            $actionType = 'lainnya';
        }
        $this->master->query(
            "CREATE TABLE IF NOT EXISTS saas_crm_actions (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                tenant_id INT UNSIGNED NOT NULL,
                owner_user_id INT UNSIGNED NOT NULL,
                action_type ENUM('pesan','telepon','hadir','promo','lainnya') NOT NULL DEFAULT 'lainnya',
                catatan TEXT,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_tenant (tenant_id),
                INDEX idx_owner (owner_user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        $this->master->insert('saas_crm_actions', [
            'tenant_id'     => $tenantId,
            'owner_user_id' => $ownerUserId,
            'action_type'   => $actionType,
            'catatan'       => $catatan,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Return CRM action history for a tenant, descending by created_at.
     */
    public function getCrmHistory(int $tenantId): array
    {
        try {
            if (!$this->master->table_exists('saas_crm_actions')) {
                return [];
            }
            $rows = $this->master->order_by('created_at', 'DESC')
                ->get_where('saas_crm_actions', ['tenant_id' => $tenantId])
                ->result_array();
            foreach ($rows as &$row) {
                $row['id']            = (int)$row['id'];
                $row['tenant_id']     = (int)$row['tenant_id'];
                $row['owner_user_id'] = (int)$row['owner_user_id'];
            }
            unset($row);
            return $rows;
        } catch (Throwable $e) {
            log_message('error', 'getCrmHistory: ' . $e->getMessage());
            return [];
        }
    }

    // -------------------------------------------------------------------------

    public function getYayasanRollup(object $actor, int $yayasanId): array
    {
        $this->assertRole($actor, ['owner']);
        $this->ensureYayasanGroupSchema();

        $group = $this->master->get_where('saas_yayasan_groups', ['id' => $yayasanId])->row();
        if (!$group) {
            return [
                'yayasan_id' => $yayasanId,
                'nama_yayasan' => '',
                'units' => [],
                'aggregate' => ['total_siswa' => 0, 'total_units' => 0, 'reachable_units' => 0],
            ];
        }

        $tenants = $this->master->get_where('saas_tenants', ['yayasan_id' => $yayasanId])->result_array();
        $units = [];
        $totalSiswa = 0;
        $reachable = 0;

        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';

        foreach ($tenants as $t) {
            $kode = (string)$t['kode_tenant'];
            $dbName = 'nos_t_' . $kode;
            $unit = [
                'kode_tenant' => $kode,
                'nama_sekolah' => (string)($t['nama_sekolah'] ?? $kode),
                'siswa_aktif' => 0,
                'tagihan_terbuka' => 0,
                'status' => 'unreachable',
            ];
            try {
                $unitPdo = new PDO(
                    "mysql:host={$host};dbname={$dbName};charset=utf8mb4",
                    $user, $pass,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]
                );
                // Jumlah siswa aktif
                $stmtSiswa = $unitPdo->query("SELECT COUNT(*) FROM master_siswa WHERE status=1");
                $unit['siswa_aktif'] = $stmtSiswa ? (int)$stmtSiswa->fetchColumn() : 0;
                // Nama sekolah dari setting
                try {
                    $stmtNama = $unitPdo->query("SELECT value FROM setting WHERE `key`='nm_sekolah' LIMIT 1");
                    if ($stmtNama) {
                        $nmRow = $stmtNama->fetchColumn();
                        if ($nmRow) $unit['nama_sekolah'] = (string)$nmRow;
                    }
                } catch (Throwable $e) { /* fallback to saas_tenants name */ }
                // Tagihan terbuka (opsional, skip jika tabel tidak ada)
                try {
                    $stmtTagihan = $unitPdo->query("SELECT COALESCE(SUM(sisa_tagihan),0) FROM keuangan_tagihan WHERE status IN ('belum','cicil')");
                    if ($stmtTagihan) {
                        $unit['tagihan_terbuka'] = (float)$stmtTagihan->fetchColumn();
                    }
                } catch (Throwable $e) { /* tabel keuangan_tagihan mungkin belum ada */ }
                $unit['status'] = 'ok';
                $totalSiswa += $unit['siswa_aktif'];
                $reachable++;
            } catch (Throwable $e) {
                $unit['status'] = 'unreachable';
                log_message('info', "YayasanRollup: DB unit {$dbName} tidak bisa diakses: " . $e->getMessage());
            }
            $units[] = $unit;
        }

        return [
            'yayasan_id' => $yayasanId,
            'nama_yayasan' => (string)$group->nama_yayasan,
            'units' => $units,
            'aggregate' => [
                'total_siswa' => $totalSiswa,
                'total_units' => count($units),
                'reachable_units' => $reachable,
            ],
        ];
    }
}
