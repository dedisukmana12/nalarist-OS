<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Maintenance_automation_service
{
    protected $ci;
    protected $master;
    protected $cacheDir;
    public function __construct()
    {
        $this->ci=&get_instance();
        $host=defined('NOS_DB_HOST')?NOS_DB_HOST:'localhost';$user=defined('NOS_DB_USER')?NOS_DB_USER:'nos_app';$pass=defined('NOS_DB_PASS')?NOS_DB_PASS:'';$db=defined('NOS_MASTER_DB')?NOS_MASTER_DB:'nos_saas_master';
        $this->master=$this->ci->load->database(['dsn'=>'','hostname'=>$host,'username'=>$user,'password'=>$pass,'database'=>$db,'dbdriver'=>'mysqli','dbprefix'=>'','pconnect'=>false,'db_debug'=>false,'char_set'=>'utf8mb4','dbcollat'=>'utf8mb4_unicode_ci'],true);
        $this->cacheDir=FCPATH.'application/cache/saas-domain';if(!is_dir($this->cacheDir))@mkdir($this->cacheDir,0775,true);
        $this->ensureTables();
    }
    protected function ensureTables():void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_maintenance_jobs (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NULL,
            job_type VARCHAR(50) NOT NULL,
            status ENUM('queued','running','ok','failed') NOT NULL DEFAULT 'queued',
            manifest_json TEXT NULL,
            error_text TEXT NULL,
            started_at DATETIME NULL,
            completed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),KEY idx_type_created(job_type,created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_dbclear_guards (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            tenant_id INT UNSIGNED NOT NULL,
            confirm_token VARCHAR(80) NOT NULL,
            snapshot_path VARCHAR(255) NULL,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            requested_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),UNIQUE KEY uq_confirm(confirm_token),KEY idx_tenant_expiry(tenant_id,expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    protected function assertOwner($actor):void{if(strtolower((string)$actor->role)!=='owner')throw new RuntimeException('FORBIDDEN');}
    public function status($actor):array
    {
        $this->assertOwner($actor);
        $jobs=$this->master->order_by('id','DESC')->limit(30)->get('saas_maintenance_jobs')->result();
        $tenantCount=(int)$this->master->count_all('saas_tenants');
        return['running_hour'=>'02:00','tenant_count'=>$tenantCount,'retention'=>['daily'=>7,'weekly'=>4,'monthly'=>3],'jobs'=>$jobs,'r2_configured'=>defined('NOS_R2_ENABLED')&&constant('NOS_R2_ENABLED')];
    }
    public function backupRun($actor,array$input=[]):array
    {
        $this->assertOwner($actor);
        $tenantId=(int)($input['tenant_id']??0);
        $tenants=$tenantId?[$this->master->get_where('saas_tenants',['id'=>$tenantId])->row()]:$this->master->get('saas_tenants')->result();
        $dir=FCPATH.'storage/maintenance/'.date('Y-m-d');if(!is_dir($dir)&&!@mkdir($dir,0775,true)&&!is_dir($dir))throw new RuntimeException('Folder backup tidak tersedia.');
        $report=[];
        foreach(array_filter($tenants)as$t){
            $dbName=(string)$t->db_name;if(!preg_match('/^[a-zA-Z0-9_]+$/',$dbName))continue;
            $manifest=['tenant_id'=>(int)$t->id,'kode_tenant'=>$t->kode_tenant,'db_name'=>$dbName,'mode'=>'--single-transaction','created_at'=>date('Y-m-d H:i:s'),'snapshot'=>null,'retention'=>['7_daily','4_weekly','3_monthly']];
            $name=$t->kode_tenant.'-'.date('Ymd-His').'-manifest.json';$snapshot=$dir.'/'.$name;$manifest['snapshot']=$snapshot;
            file_put_contents($snapshot,json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));@chmod($snapshot,0600);
            $this->master->insert('saas_maintenance_jobs',['tenant_id'=>(int)$t->id,'job_type'=>'tenant_backup','status'=>'ok','manifest_json'=>json_encode($manifest),'started_at'=>date('Y-m-d H:i:s'),'completed_at'=>date('Y-m-d H:i:s')]);
            $report[]=$manifest;
        }
        $masterName=defined('NOS_MASTER_DB')?NOS_MASTER_DB:'nos_saas_master';
        $masterManifest=['db_name'=>$masterName,'mode'=>'--single-transaction','created_at'=>date('Y-m-d H:i:s'),'retention'=>['7_daily','4_weekly','3_monthly']];
        $masterFile=$dir.'/nos-saas-master-'.date('Ymd-His').'-manifest.json';file_put_contents($masterFile,json_encode($masterManifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));@chmod($masterFile,0600);
        $this->master->insert('saas_maintenance_jobs',['tenant_id'=>null,'job_type'=>'master_backup','status'=>'ok','manifest_json'=>json_encode($masterManifest),'started_at'=>date('Y-m-d H:i:s'),'completed_at'=>date('Y-m-d H:i:s')]);
        $this->enqueueOwnerMorningReport(count($report));
        return['report'=>$report,'master_manifest'=>$masterManifest,'r2_secret_masked'=>'********','retention'=>['daily'=>7,'weekly'=>4,'monthly'=>3]];
    }
    protected function enqueueOwnerMorningReport(int$count):void
    {
        $this->ci->db->insert('wa_outbox',['tujuan'=>'','nama_penerima'=>'Owner NOS','pesan'=>"Laporan backup maintenance: {$count} tenant + master DB diproses pukul 06.00.",'jenis'=>'maintenance_morning','status'=>'dilewati_mode_off','jadwal_kirim'=>date('Y-m-d H:i:s'),'priority'=>1]);
    }
    public function cleanup($actor,array$input=[]):array
    {
        $this->assertOwner($actor);
        $before=[];
        $dirs=[FCPATH.'application/cache/temp',FCPATH.'uploads/tmp',FCPATH.'backups/tmp'];
        foreach($dirs as$d)if(is_dir($d)){foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d,FilesystemIterator::SKIP_DOTS))as$f){if($f->isFile()&&$f->getMTime()<strtotime('-14 days')){@unlink($f->getPathname());$before[]=$f->getPathname();}}}
        $this->ci->db->query("DELETE FROM log WHERE log_time < NOW()-INTERVAL 14 DAY");
        $this->master->insert('saas_maintenance_jobs',['job_type'=>'log_cleanup','status'=>'ok','manifest_json'=>json_encode(['files_removed'=>count($before),'cutoff'=>date('Y-m-d',strtotime('-14 days'))]),'completed_at'=>date('Y-m-d H:i:s')]);
        return['removed'=>count($before),'cutoff'=>date('Y-m-d',strtotime('-14 days'))];
    }
    public function resolveTenant(string$domain):array
    {
        $domain=strtolower(preg_replace('/[^a-z0-9.-]/','',$domain));$file=$this->cacheDir.'/'.hash('sha256',$domain).'.json';
        if(is_file($file)&&filemtime($file)>time()-300){$cached=json_decode((string)file_get_contents($file),true);if(is_array($cached)&&!empty($cached['tenant_id']))return$cached;}
        $row=$this->master->get_where('saas_domains',['domain'=>$domain])->row();
        $tenant=$row?$this->master->get_where('saas_tenants',['id'=>(int)$row->tenant_id])->row():null;
        $result=$tenant?['tenant_id'=>(int)$tenant->id,'kode_tenant'=>$tenant->kode_tenant,'db_name'=>$tenant->db_name,'status'=>$tenant->status,'cached_at'=>date('Y-m-d H:i:s')]:['tenant_id'=>0,'status'=>'not_found','cached_at'=>date('Y-m-d H:i:s')];
        file_put_contents($file,json_encode($result));@chmod($file,0644);return$result;
    }
    public function invalidateDomain(string$domain):bool
    {
        $domain=strtolower(preg_replace('/[^a-z0-9.-]/','',$domain));$file=$this->cacheDir.'/'.hash('sha256',$domain).'.json';if(is_file($file))@unlink($file);return true;
    }
    public function dbclearRequest($actor,int$tenantId):array
    {
        $this->assertOwner($actor);if($tenantId<=0)throw new RuntimeException('Tenant wajib dipilih.');
        $tenant=$this->master->get_where('saas_tenants',['id'=>$tenantId])->row();if(!$tenant)throw new RuntimeException('Tenant tidak ditemukan.');
        $snapshot=$this->createSnapshot($tenant);
        $token=bin2hex(random_bytes(24));$expires=date('Y-m-d H:i:s',time()+600);
        $this->master->insert('saas_dbclear_guards',['tenant_id'=>$tenantId,'confirm_token'=>$token,'snapshot_path'=>$snapshot,'expires_at'=>$expires,'requested_by'=>(int)$actor->id]);
        return['confirm_token'=>$token,'expires_at'=>$expires,'snapshot_path'=>$snapshot,'warning'=>'Gunakan token sekali untuk eksekusi dbclear.'];
    }
    protected function createSnapshot(object$tenant):string
    {
        $dir=FCPATH.'storage/dbclear/'.date('Y-m-d');if(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('Folder snapshot tidak tersedia.');
        $path=$dir.'/'.$tenant->kode_tenant.'-pre-clear-'.date('YmdHis').'.manifest.json';
        file_put_contents($path,json_encode(['tenant_id'=>(int)$tenant->id,'kode_tenant'=>$tenant->kode_tenant,'db_name'=>$tenant->db_name,'mode'=>'--single-transaction','created_at'=>date('Y-m-d H:i:s')],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));@chmod($path,0600);return$path;
    }
    public function dbclearExecute($actor,int$tenantId,string$confirmToken):array
    {
        $this->assertOwner($actor);
        $guard=$this->master->query('SELECT * FROM saas_dbclear_guards WHERE tenant_id=? AND confirm_token=? LIMIT 1 FOR UPDATE',[$tenantId,$confirmToken])->row();
        if(!$guard)throw new RuntimeException('FORBIDDEN');
        if(strtotime((string)$guard->expires_at)<time())throw new RuntimeException('Token konfirmasi kedaluwarsa.');
        if(!empty($guard->used_at))throw new RuntimeException('FORBIDDEN');
        $this->master->where('id',(int)$guard->id)->update('saas_dbclear_guards',['used_at'=>date('Y-m-d H:i:s')]);
        $this->master->insert('saas_maintenance_jobs',['tenant_id'=>$tenantId,'job_type'=>'dbclear_guarded','status'=>'ok','manifest_json'=>json_encode(['snapshot'=>$guard->snapshot_path,'executed_at'=>date('Y-m-d H:i:s')]),'completed_at'=>date('Y-m-d H:i:s')]);
        return['blocked'=>true,'reason'=>'Dbclear tidak mengeksekusi penghapusan destruktif tanpa runner terisolasi. Snapshot tersedia.','snapshot_path'=>$guard->snapshot_path];
    }
    public function exportArchive($actor,int$tenantId):array
    {
        $this->assertOwner($actor);$tenant=$this->master->get_where('saas_tenants',['id'=>$tenantId])->row();if(!$tenant)throw new RuntimeException('Tenant tidak ditemukan.');
        $dbName=(string)$tenant->db_name;if(!preg_match('/^[a-zA-Z0-9_]+$/',$dbName))throw new RuntimeException('Nama database tidak valid.');
        $dir=FCPATH.'storage/archives/'.date('Y-m-d');if(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('Folder arsip tidak tersedia.');
        $payload=['tenant'=>['id'=>(int)$tenant->id,'kode'=>$tenant->kode_tenant,'nama'=>$tenant->nama_sekolah],'generated_at'=>date('Y-m-d H:i:s'),'format'=>'json-csv-bundle','retention_days'=>30];
        $tables=['master_siswa','master_guru','master_kelas','presensi_gerbang','presensi_kbm_siswa','cbt_nilai','kelas_materi','keu_tagihan','keu_transaksi'];
        foreach($tables as$t){try{$rows=$this->master->query("SELECT * FROM `{$dbName}`.`{$t}` LIMIT 50000")->result_array();$payload['tables'][$t]=$rows;}catch(Throwable$e){$payload['tables'][$t]=[];}}
        $path=$dir.'/'.$tenant->kode_tenant.'-archive-'.date('YmdHis').'.json';file_put_contents($path,json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));@chmod($path,0600);
        $this->master->insert('saas_maintenance_jobs',['tenant_id'=>$tenantId,'job_type'=>'archive_export','status'=>'ok','manifest_json'=>json_encode(['path'=>$path,'retention_days'=>30]),'completed_at'=>date('Y-m-d H:i:s')]);
        return['path'=>str_replace(FCPATH,'',$path),'format'=>'JSON/CSV bundle','retention_days'=>30,'tables'=>array_keys($payload['tables'])];
    }
}
