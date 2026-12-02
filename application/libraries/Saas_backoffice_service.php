<?php
defined('BASEPATH') OR exit('No direct script access allowed');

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
        if ($version && (int)$version->version >= 3) return;
        $lockName='nos_saas_backoffice_schema';
        $lock=$this->master->query('SELECT GET_LOCK(?, 30) acquired',[$lockName])->row();
        if(!$lock||(int)$lock->acquired!==1)throw new RuntimeException('Lock migrasi skema SaaS backoffice tidak tersedia.');
        try{
            $version = $this->master->get_where('saas_master_schema_versions', ['component' => 'backoffice'])->row();
            $currentVersion=(int)($version->version??0);
            if($currentVersion>=3)return;
            if($currentVersion<1)$this->migrateMasterSchema();
            $this->migratePackagesSchema();
            $this->ensureAuditAndAiCreditSchema();
            if(!$this->master->replace('saas_master_schema_versions', [
                'component' => 'backoffice',
                'version' => 3,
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
            is_active TINYINT(1) NOT NULL DEFAULT 1,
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
            'is_active'=>'TINYINT(1) NOT NULL DEFAULT 1',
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
            ['rintisan','Paket Rintisan','Untuk sekolah kecil',250000,2500000,1500000,100,30,0,0,['Akademik dan operasional sekolah','Subdomain platform']],
            ['tumbuh','Paket Tumbuh','Untuk sekolah berkembang',450000,4500000,2500000,300,60,0,0,['Akademik dan operasional sekolah','Subdomain platform']],
            ['maju','Paket Maju','Untuk sekolah menengah',750000,7500000,2500000,600,150,0,1,['Akademik dan operasional sekolah','ExamBrowser']],
            ['unggulan','Paket Unggulan','Untuk sekolah besar',1200000,12000000,2500000,1200,300,0,1,['Akademik dan operasional sekolah','ExamBrowser']],
        ];
        foreach($defaults as$order=>$item){
            $row=[
                'package_code'=>$item[0],'package_name'=>$item[1],'tagline'=>$item[2],
                'price_monthly'=>$item[3],'price_annual'=>$item[4],'setup_fee'=>$item[5],
                'max_siswa'=>$item[6],'ai_quota_monthly'=>$item[7],
                'include_custom_domain'=>$item[8],'include_exambrowser'=>$item[9],
                'features_json'=>json_encode($item[10],JSON_UNESCAPED_UNICODE),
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

    protected function queueOwnerPasswordResetMessage(object $user,string $otp): void
    {
        $payload=[
            'tujuan'=>(string)$user->normalized_whatsapp,
            'nama_penerima'=>(string)$user->nama,
            'pesan'=>'Kode reset password SaaS Cockpit Anda: '.$otp.'. Kode berlaku 10 menit dan jangan bagikan kepada siapa pun.',
            'jenis'=>'saas_owner_password_reset',
            'status'=>'antri',
            'jadwal_kirim'=>date('Y-m-d H:i:s'),
            'priority'=>1,
        ];
        $insert=function($database)use($payload):bool{
            foreach(['tujuan','pesan','status','jadwal_kirim']as$required)if(!$database->field_exists($required,'wa_outbox'))return false;
            $fields=$database->list_fields('wa_outbox');
            $row=array_intersect_key($payload,array_flip($fields));
            return(bool)$database->insert('wa_outbox',$row);
        };
        $queue=$this->ci->db;
        if($queue->table_exists('wa_outbox')&&$queue->field_exists('tujuan','wa_outbox')){
            if(!$insert($queue))throw new RuntimeException('Pesan WhatsApp gagal masuk antrean.');
            return;
        }

        $tenants=$this->master->where('status','active')->order_by('id','ASC')->get('saas_tenants')->result();
        $host=defined('NOS_DB_HOST')?NOS_DB_HOST:'localhost';
        $dbUser=defined('NOS_DB_USER')?NOS_DB_USER:'nos_app';
        $dbPass=defined('NOS_DB_PASS')?NOS_DB_PASS:'';
        foreach($tenants as$tenant){
            $databaseName=(string)($tenant->db_name??'');
            if(!preg_match('/^[a-zA-Z0-9_]+$/',$databaseName))continue;
            $tenantDb=$this->ci->load->database(['dsn'=>'','hostname'=>$host,'username'=>$dbUser,'password'=>$dbPass,'database'=>$databaseName,'dbdriver'=>'mysqli','dbprefix'=>'','pconnect'=>false,'db_debug'=>false,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci'],true);
            if(!$tenantDb->table_exists('wa_outbox')||!$tenantDb->field_exists('tujuan','wa_outbox'))continue;
            if(!$tenantDb->table_exists('wa_config'))continue;
            $waConfig=$tenantDb->get_where('wa_config',['id'=>1])->row();
            if(!$waConfig||(string)($waConfig->mode??'')!=='self_hosted_bridge')continue;
            if(!$insert($tenantDb))throw new RuntimeException('Pesan WhatsApp gagal masuk antrean tenant aktif.');
            return;
        }
        throw new RuntimeException('Antrean WhatsApp tidak tersedia pada tenant aktif yang terhubung ke WA Bridge.');
    }

    public function requestOwnerPasswordReset(string $username,string $whatsapp,string $ip): array
    {
        $username=trim($username);
        $this->recordOwnerPasswordResetRate('request',$username,$ip,3);
        if($username===''||strlen($username)>60)throw new RuntimeException('Username wajib diisi dengan benar.');
        $normalized=$this->normalizeWhatsapp($whatsapp);
        if($normalized===null)throw new RuntimeException('Format nomor WhatsApp tidak valid.');
        $user=$this->findActiveOwnerByWhatsapp($username,$normalized);
        $user->normalized_whatsapp=$normalized;

        $otp=(string)random_int(100000,999999);
        $now=date('Y-m-d H:i:s');
        $this->master->trans_begin();
        try{
            $this->master->where('owner_user_id',(int)$user->id)->where('used_at IS NULL',null,false)->update('saas_owner_password_resets',['used_at'=>$now]);
            if(!$this->master->insert('saas_owner_password_resets',[
                'owner_user_id'=>(int)$user->id,
                'otp_hash'=>password_hash($otp,PASSWORD_DEFAULT),
                'attempts'=>0,
                'expires_at'=>date('Y-m-d H:i:s',time()+600),
            ]))throw new RuntimeException('Kode reset gagal disiapkan.');
            $this->queueOwnerPasswordResetMessage($user,$otp);
            if($this->master->trans_status()===false)throw new RuntimeException('Permintaan reset password gagal disimpan.');
            $this->master->trans_commit();
        }catch(Throwable$e){
            $this->master->trans_rollback();
            throw$e;
        }
        return['sent'=>true];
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
        return $user?(object)['id'=>(int)$user->id,'role'=>(string)$user->role,'nama'=>(string)$user->nama]:null;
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
        $sepi=[];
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
            if(!$last||strtotime($last)<strtotime('-14 days'))$sepi[]=['tenant_id'=>(int)$t->id,'kode_tenant'=>$t->kode_tenant,'nama_sekolah'=>$t->nama_sekolah,'primary_domain'=>$t->primary_domain,'last_activity'=>$last];
        }
        if (strtolower((string)$actor->role) === 'staff_ops') {
            $tenants = array_map(static function ($tenant) {
                return (object)array_intersect_key((array)$tenant, array_flip(['id', 'kode_tenant', 'nama_sekolah', 'status', 'primary_domain']));
            }, $tenants);
        }
        $role=strtolower((string)$actor->role);
        $overview=['role'=>$actor->role,'tenant_counts'=>['total'=>count($tenants),'active'=>$active,'grace_warning'=>$grace,'soft_readonly'=>$readonly],'tenants'=>$tenants,'churn_risk'=>$sepi,'sop'=>$this->master->get('saas_sop_checklists')->result(),'packages'=>$this->listPackages(false)];
        if(in_array($role,['owner','accounting'],true)){
            $overview['ai_credits']=$this->aiCreditOverview();
            $overview['audit_logs']=$this->auditLogs($actor,'','',20);
        }else{
            $overview['ai_credits']=[];
            $overview['audit_logs']=[];
        }
        return$overview;
    }

    public function aiCreditOverview(?int $tenantId=null): array
    {
        $ym=date('Y-m');
        $query=$this->master->select('t.id,t.kode_tenant,t.nama_sekolah,t.status,t.ai_used_this_month,p.ai_quota_monthly')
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
        $items=[];
        foreach($tenants as$tenant){
            $id=(int)$tenant['id'];$balance=$balances[$id]??['package_monthly'=>0,'package_remaining'=>0,'package_has_grant'=>false,'topup'=>0];
            $monthly=$balance['package_has_grant']?max(0,(int)$balance['package_monthly']):(int)($tenant['ai_quota_monthly']??0);
            $remaining=$balance['package_has_grant']?max(0,min($monthly,(int)$balance['package_remaining'])):max(0,$monthly-(int)($tenant['ai_used_this_month']??0));
            $used=max(0,$monthly-$remaining);
            $topup=max(0,(int)$balance['topup']);
            $items[]=[
                'tenant_id'=>$id,'kode_tenant'=>$tenant['kode_tenant'],'nama_sekolah'=>$tenant['nama_sekolah'],
                'package_quota_monthly'=>$monthly,'package_quota_used'=>$used,
                'package_quota_remaining'=>$remaining,'topup_balance'=>$topup,
                'total_available_credits'=>$remaining+$topup,'ai_credit_ledger'=>$history[$id]??[],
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
            $row['features']=$featureList;
            $row['package_code']=(string)$row['package_code'];
            $row['package_name']=(string)$row['package_name'];
            $row['price_monthly']=(float)$row['price_monthly'];
            $row['price_annual']=(float)$row['price_annual'];
            $row['setup_fee']=(float)$row['setup_fee'];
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
        }
        unset($row);
        return$rows;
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

    public function packageByCodeOrId($identifier,bool $activeOnly=false): ?array
    {
        $identifier=trim((string)$identifier);
        if($identifier==='')return null;
        $query=$this->master->from('saas_packages');
        if($activeOnly)$query->where('is_active',1);
        if(ctype_digit($identifier))$query->group_start()->where('id',(int)$identifier)->or_where('package_code',$identifier)->group_end();
        else$query->where('package_code',$identifier);
        $row=$query->limit(1)->get()->row_array();
        return$row?$this->packagePricingRecord($row):null;
    }

    protected function packagePricingRecord(array $row): array
    {
        $maxStudents=(int)($row['max_siswa']??0);
        return array_merge($row,[
            'code'=>(string)$row['package_code'],
            'nama'=>(string)$row['package_name'],
            'min_siswa'=>(int)($row['min_siswa']??0),
            'max_siswa'=>$maxStudents===0?PHP_INT_MAX:$maxStudents,
            'max_siswa_unlimited'=>$maxStudents===0,
            'harga_bulanan'=>(float)$row['price_monthly'],
            'harga_tahunan'=>(float)$row['price_annual'],
            'setup_amount'=>(float)$row['setup_fee'],
            'ai_quota_monthly'=>(int)$row['ai_quota_monthly'],
            'full_features'=>true,
            'subdomain_free'=>true,
            'exam_browser'=>(int)$row['include_exambrowser']===1,
            'sch_id_bonus_annual'=>false,
            'features'=>is_array($decoded=json_decode((string)($row['features_json']??''),true))?$decoded:[],
        ]);
    }

    public function standardPackage(string $code): ?array
    {
        return$this->packageByCodeOrId($code);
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
            'badge_text'=>mb_substr(trim((string)($payload['badge_text']??($existing['badge_text']??''))),0,80)?:null,
            'is_highlighted'=>$this->packageBoolean($payload['is_highlighted']??($existing['is_highlighted']??false)),
            'is_active'=>$this->packageBoolean($payload['is_active']??($existing['is_active']??true)),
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
        $payload=[
            'nama_sekolah'=>mb_substr(trim((string)($input['nama_sekolah']??'')),0,160),
            'jenjang'=>mb_substr(trim((string)($input['jenjang']??'')),0,40),
            'jumlah_siswa'=>(int)($input['jumlah_siswa']??0),
            'kabupaten_kota'=>mb_substr(trim((string)($input['kabupaten_kota']??'')),0,120),
            'nama_pic'=>mb_substr(trim((string)($input['nama_pic']??'')),0,120),
            'jabatan'=>mb_substr(trim((string)($input['jabatan']??'')),0,80),
            'no_wa'=>mb_substr(trim((string)($input['no_wa']??'')),0,30),
            'kebutuhan_utama'=>mb_substr(trim((string)($input['kebutuhan_utama']??'')),0,120),
            'paket_minat'=>mb_substr(trim((string)($input['paket_minat']??'')),0,80),
            'status'=>$status,
            'catatan'=>mb_substr(trim((string)($input['catatan']??'')),0,4000),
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
            'active'=>array_key_exists('active',$input)?(!empty($input['active'])?1:0):((int)($existing->active??1)),
        ];
        if($code===''||$name==='')throw new RuntimeException('Kode dan nama mitra wajib diisi.');
        if($id>0)$this->master->where('id',$id)->update('saas_partners',$payload);else{$this->master->insert('saas_partners',$payload);$id=(int)$this->master->insert_id();}
        $this->audit($actor,'partner_save','partner',(string)$id,'');
        return['id'=>$id];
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
        $signature=rtrim(strtr(base64_encode(hash_hmac('sha256',$encoded,$this->impersonationHmacKey(),true)),'+/','-_'),'=');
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

    public function impersonationHmacKey(): string
    {
        $secret=trim((string)(getenv('NOS_IMPERSONATION_HMAC_SECRET')?:$this->ci->config->item('encryption_key')));
        if(strlen($secret)<32)throw new RuntimeException('Kunci HMAC impersonasi minimal 32 karakter dan belum dikonfigurasi.');
        return hash_hmac('sha256','saas-owner-impersonation-v1',$secret,true);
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
        $allowed=['grace_warning'=>'grace_warning','soft_readonly'=>'soft_readonly','suspended'=>'suspended','active'=>'active'];
        if(!isset($allowed[$action]))throw new RuntimeException('Aksi suspend tidak valid.');
        $this->master->where('id',$tenantId)->update('saas_tenants',['status'=>$allowed[$action]]);
        $this->audit($actor,'tenant_suspend_lifecycle','tenant',(string)$tenantId,'',['stage'=>$action]);
        return['tenant_id'=>$tenantId,'stage'=>$action,'status'=>$allowed[$action]];
    }
}
