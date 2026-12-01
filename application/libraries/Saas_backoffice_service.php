<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Saas_backoffice_service
{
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
        $this->ensureTables();
    }

    protected function ensureTables(): void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_owner_users (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            username VARCHAR(60) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            nama VARCHAR(120) NOT NULL,
            role ENUM('owner','accounting','staff_ops') NOT NULL DEFAULT 'staff_ops',
            otp_secret VARCHAR(64) NULL,
            otp_enabled TINYINT(1) NOT NULL DEFAULT 0,
            active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY(id), UNIQUE KEY uq_owner_username(username)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("INSERT IGNORE INTO saas_owner_users(id,username,password_hash,nama,role,active)
            SELECT id,username,password_hash,nama,'owner',1 FROM saas_superadmins");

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
            status ENUM('held','ready_to_payout','paid','cancelled') NOT NULL DEFAULT 'held',
            payout_reference VARCHAR(80) NULL,
            paid_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_partner_status(partner_id,status), KEY idx_invoice(invoice_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $this->master->query("CREATE TABLE IF NOT EXISTS saas_helpdesk_tickets (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NULL,
            requester_name VARCHAR(120) NULL,
            subject VARCHAR(255) NOT NULL,
            description TEXT NULL,
            level TINYINT(1) NOT NULL,
            sla_minutes INT UNSIGNED NOT NULL,
            priority ENUM('low','normal','high','critical') NOT NULL DEFAULT 'normal',
            status ENUM('open','triage','assigned','resolved','closed') NOT NULL DEFAULT 'open',
            assignee_id INT UNSIGNED NULL,
            resolved_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id), KEY idx_tenant_status(tenant_id,status), KEY idx_level_status(level,status)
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
        $this->seedSop();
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
        $this->master->insert('saas_owner_audit_logs',[
            'actor_id'=>$actor?(int)$actor->id:null,'actor_role'=>$actor?(string)$actor->role:null,
            'action'=>$action,'target_type'=>$targetType,'target_id'=>$targetId,'reason'=>mb_substr($reason,0,4000),
            'ip_address'=>isset($_SERVER['REMOTE_ADDR'])?(string)$_SERVER['REMOTE_ADDR']:null,
            'details_json'=>json_encode($details,JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function overview(object $actor): array
    {
        $tenants=$this->master->order_by('id','DESC')->get('saas_tenants')->result();
        $active=count(array_filter($tenants,fn($r)=>$r->status==='active'));
        $grace=count(array_filter($tenants,fn($r)=>$r->status==='grace_period'));
        $readonly=count(array_filter($tenants,fn($r)=>$r->status==='suspended'||$r->status==='soft_readonly'));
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
            if(!$last||strtotime($last)<strtotime('-14 days'))$sepi[]=['tenant_id'=>(int)$t->id,'kode_tenant'=>$t->kode_tenant,'nama_sekolah'=>$t->nama_sekolah,'last_activity'=>$last];
        }
        return ['role'=>$actor->role,'tenant_counts'=>['total'=>count($tenants),'active'=>$active,'grace_warning'=>$grace,'soft_readonly'=>$readonly],'churn_risk'=>$sepi,'sop'=>$this->master->get('saas_sop_checklists')->result()];
    }

    public function leads(object $actor,int $limit=100): array
    {
        $limit=max(1,min(500,$limit));
        return $this->master->order_by('id','DESC')->limit($limit)->get('saas_leads')->result();
    }

    public function saveLead(object $actor,array $input): array
    {
        $allowed=['owner','staff_ops','accounting'];$this->assertRole($actor,$allowed);
        $status=in_array(($input['status']??'lead_baru'),['lead_baru','dihubungi','jadwal_demo','trial','menunggu_bos','closing','batal','baru','demo','closed_won','closed_lost'],true)?$input['status']:'lead_baru';
        if(in_array($status,['baru','demo','closed_won','closed_lost'],true))$status=['baru'=>'lead_baru','demo'=>'jadwal_demo','closed_won'=>'closing','closed_lost'=>'batal'][$status];
        $payload=[
            'nama_sekolah'=>mb_substr(trim((string)($input['nama_sekolah']??'')),0,160),
            'jenjang'=>mb_substr(trim((string)($input['jenjang']??'')),0,40),
            'jumlah_siswa'=>(int)($input['jumlah_siswa']??0),
            'kabupaten_kota'=>mb_substr(trim((string)($input['kabupaten_kota']??'')),0,120),
            'nama_pic'=>mb_substr(trim((string)($input['nama_pic']??'')),0,120),
            'jabatan'=>mb_substr(trim((string)($input['jabatan']??'')),0,80),
            'no_wa'=>mb_substr(trim((string)($input['no_wa']??'')),0,30),
            'kebutuhan_utama'=>mb_substr(trim((string)($input['kebutuhan_utama']??'')),0,120),
            'paket_minat'=>mb_substr(trim((string)($input['paket_minat']??'')),0,32),
            'status'=>$status,
            'catatan'=>mb_substr(trim((string)($input['catatan']??'')),0,4000),
        ];
        if($payload['nama_sekolah']==='')throw new RuntimeException('Nama sekolah wajib diisi.');
        $id=(int)($input['id']??0);
        if($id>0)$this->master->where('id',$id)->update('saas_leads',$payload);else{$this->master->insert('saas_leads',$payload);$id=(int)$this->master->insert_id();}
        $this->audit($actor,'crm_lead_save','lead',(string)$id,'',['status'=>$status]);
        return['id'=>$id,'status'=>$status];
    }

    public function leadDetail(object $actor,int $leadId): array
    {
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
        $this->assertRole($actor,['owner','staff_ops','accounting']);
        $leadId=(int)($input['lead_id']??0);if(!$leadId)throw new RuntimeException('Lead wajib dipilih.');
        $this->master->insert('saas_crm_timeline',['lead_id'=>$leadId,'actor_id'=>(int)$actor->id,'event'=>mb_substr(trim((string)($input['event']??'follow_up')),0,80),'note'=>mb_substr(trim((string)($input['note']??'')),0,4000),'next_followup'=>($input['next_followup']??null)?date('Y-m-d H:i:s',strtotime((string)$input['next_followup'])):null]);
        $this->audit($actor,'crm_followup','lead',(string)$leadId,'');
        return['id'=>(int)$this->master->insert_id()];
    }

    public function partners(object $actor): array
    {
        return $this->master->order_by('id','DESC')->get('saas_partners')->result();
    }

    public function savePartner(object $actor,array $input): array
    {
        $this->assertRole($actor,['owner','accounting','staff_ops']);
        $code=strtoupper(preg_replace('/[^A-Za-z0-9]/','-',trim((string)($input['code']??''))));
        $type=strtolower(trim((string)($input['partner_type']??'referral')));
        if(!in_array($type,['referral','implementator','association'],true))throw new RuntimeException('Tipe mitra tidak valid.');
        $payload=['code'=>$code,'nama'=>mb_substr(trim((string)($input['nama']??'')),0,160),'partner_type'=>$type,'contact_name'=>mb_substr(trim((string)($input['contact_name']??'')),0,120),'no_wa'=>mb_substr(trim((string)($input['no_wa']??'')),0,30),'setup_split_percent'=>max(0,min(100,(float)($input['setup_split_percent']??0))),'recurring_percent'=>max(0,min(100,(float)($input['recurring_percent']??0))),'active'=>!empty($input['active'])?1:1];
        if($code===''||$payload['nama']==='')throw new RuntimeException('Kode dan nama mitra wajib diisi.');
        $id=(int)($input['id']??0);
        if($id>0)$this->master->where('id',$id)->update('saas_partners',$payload);else{$this->master->insert('saas_partners',$payload);$id=(int)$this->master->insert_id();}
        $this->audit($actor,'partner_save','partner',(string)$id,'');
        return['id'=>$id];
    }

    public function helpdesk(object $actor,int $limit=100): array
    {
        $level=$this->ci->input->get('level');
        $q=$this->master->order_by('id','DESC')->limit(max(1,min(500,$limit)));
        if($level!==null)$q=$q->where('level',(int)$level);
        return $q->get('saas_helpdesk_tickets')->result();
    }

    public function saveTicket(object $actor,array $input): array
    {
        $this->assertRole($actor,['owner','accounting','staff_ops']);
        $level=(int)($input['level']??1);if(!in_array($level,[1,2,3],true))throw new RuntimeException('Level SLA 1-3 wajib dipilih.');
        $sla=[1=>60,2=>240,3=>15][$level];
        $payload=['tenant_id'=>(int)($input['tenant_id']??0)?:null,'requester_name'=>mb_substr(trim((string)($input['requester_name']??'')),0,120),'subject'=>mb_substr(trim((string)($input['subject']??'')),0,255),'description'=>mb_substr(trim((string)($input['description']??'')),0,8000),'level'=>$level,'sla_minutes'=>$sla,'priority'=>in_array(($input['priority']??'normal'),['low','normal','high','critical'],true)?$input['priority']:'normal','status'=>'open'];
        if($payload['subject']==='')throw new RuntimeException('Subjek tiket wajib diisi.');
        $this->master->insert('saas_helpdesk_tickets',$payload);$id=(int)$this->master->insert_id();
        $this->audit($actor,'helpdesk_ticket_create','ticket',(string)$id,'');
        return['id'=>$id,'sla_minutes'=>$sla];
    }

    public function impersonate(object $actor,int $tenantId,string $reason): array
    {
        $this->assertRole($actor,['owner']);
        if(trim($reason)==='')throw new RuntimeException('Alasan impersonate wajib dicatat.');
        $tenant=$this->master->get_where('saas_tenants',['id'=>$tenantId])->row();
        if(!$tenant)throw new RuntimeException('Tenant tidak ditemukan.');
        $this->audit($actor,'impersonate_tenant','tenant',(string)$tenantId,$reason,['kode_tenant'=>$tenant->kode_tenant,'db_name'=>$tenant->db_name]);
        $nonce=bin2hex(random_bytes(16));
        return['tenant_id'=>$tenantId,'kode_tenant'=>$tenant->kode_tenant,'db_name'=>$tenant->db_name,'support_nonce'=>$nonce,'expires_at'=>date('Y-m-d H:i:s',time()+900)];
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
        $this->assertRole($actor,['owner','accounting']);
        $tenant=$this->master->get_where('saas_tenants',['id'=>$tenantId])->row();
        if(!$tenant)throw new RuntimeException('Tenant tidak ditemukan.');
        $allowed=['grace_warning'=>'grace_period','soft_readonly'=>'suspended','active'=>'active'];
        if(!isset($allowed[$action]))throw new RuntimeException('Aksi suspend tidak valid.');
        $this->master->where('id',$tenantId)->update('saas_tenants',['status'=>$allowed[$action]]);
        $this->audit($actor,'tenant_suspend_lifecycle','tenant',(string)$tenantId,'',['stage'=>$action]);
        return['tenant_id'=>$tenantId,'stage'=>$action,'status'=>$allowed[$action]];
    }
}
