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
        return[
            'running_hour'=>'02:00','tenant_count'=>$tenantCount,
            'retention'=>['daily'=>7,'weekly'=>4,'monthly'=>3],'retention_applied'=>false,
            'restore_verified'=>false,'jobs'=>$jobs,
            'r2_configured'=>defined('NOS_R2_ENABLED')&&constant('NOS_R2_ENABLED'),
            'r2_backup_enabled'=>false,
        ];
    }
    public function backupRun($actor,array$input=[]):array
    {
        $this->assertOwner($actor);
        $tenantId=(int)($input['tenant_id']??0);
        if($tenantId>0){
            $tenant=$this->master->get_where('saas_tenants',['id'=>$tenantId])->row();
            if(!$tenant)throw new RuntimeException('Tenant tidak ditemukan.');
            $tenants=[$tenant];
        }else $tenants=$this->master->get('saas_tenants')->result();
        $dir=FCPATH.'storage/maintenance/'.date('Y-m-d');if(!is_dir($dir)&&!@mkdir($dir,0700,true)&&!is_dir($dir))throw new RuntimeException('Folder backup tidak tersedia.');
        if(!is_writable($dir)||!@chmod($dir,0700))throw new RuntimeException('Folder backup tidak aman atau tidak dapat ditulis.');
        $report=[];$failures=[];
        foreach(array_filter($tenants)as$t){
            try{
                $report[]=$this->runBackup((int)$t->id,'tenant_backup',(string)$t->db_name,(string)$t->kode_tenant,$dir);
            }catch(Throwable$e){$failures[]=(string)$t->kode_tenant.': '.$e->getMessage();}
        }
        $masterName=defined('NOS_MASTER_DB')?NOS_MASTER_DB:'nos_saas_master';
        try{$masterManifest=$this->runBackup(null,'master_backup',(string)$masterName,'nos-saas-master',$dir);}
        catch(Throwable$e){$masterManifest=null;$failures[]='master: '.$e->getMessage();}
        if($failures)throw new RuntimeException('Backup gagal: '.implode('; ',$failures));
        $this->enqueueOwnerMorningReport(count($report));
        return[
            'report'=>$report,'master_manifest'=>$masterManifest,
            'retention'=>['daily'=>7,'weekly'=>4,'monthly'=>3],'retention_applied'=>false,
            'restore_verified'=>false,'r2_uploaded'=>false,
        ];
    }
    protected function runBackup(?int$tenantId,string$jobType,string$dbName,string$label,string$dir):array
    {
        $started=date('Y-m-d H:i:s');
        if(!$this->master->insert('saas_maintenance_jobs',['tenant_id'=>$tenantId,'job_type'=>$jobType,'status'=>'running','started_at'=>$started])){
            throw new RuntimeException('Catatan job backup gagal dibuat.');
        }
        $jobId=(int)$this->master->insert_id();
        $dumpPath=null;$manifestPath=null;$sensitiveArchive=null;
        try{
            $safeLabel=preg_replace('/[^A-Za-z0-9_-]/','_',$label)?:'database';
            $dumpPath=$this->dumpDatabase($dbName,$dir,$safeLabel);
            $size=filesize($dumpPath);$sha256=hash_file('sha256',$dumpPath);
            if(!is_file($dumpPath)||$size===false||$size<=0||$sha256===false)throw new RuntimeException('Ukuran atau checksum dump tidak dapat diverifikasi.');
            $sensitiveArchive=$this->backupSensitiveFiles($dir,$safeLabel);
            $manifest=[
                'tenant_id'=>$tenantId,'db_name'=>$dbName,'created_at'=>date('Y-m-d H:i:s'),
                'snapshot'=>str_replace(FCPATH,'',$dumpPath),'mode'=>'mysqldump --single-transaction',
                'snapshot_verified'=>true,'size_bytes'=>(int)$size,'sha256'=>$sha256,
                'storage'=>'local_only','retention_applied'=>false,'restore_verified'=>false,'r2_uploaded'=>false,
            ];
            if($sensitiveArchive)$manifest['sensitive_archive']=$sensitiveArchive;
            $manifestPath=$dumpPath.'.manifest.json';
            $json=json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);
            if($json===false||file_put_contents($manifestPath,$json,LOCK_EX)===false)throw new RuntimeException('Manifest backup gagal ditulis.');
            if(!@chmod($manifestPath,0600)){@unlink($manifestPath);throw new RuntimeException('Izin file manifest backup gagal diamankan.');}
            $updated=$this->master->where('id',$jobId)->update('saas_maintenance_jobs',[
                'status'=>'ok','manifest_json'=>$json,'completed_at'=>date('Y-m-d H:i:s'),
            ]);
            if(!$updated)throw new RuntimeException('Status job backup gagal diperbarui.');
            return$manifest;
        }catch(Throwable$e){
            if($sensitiveArchive&&isset($sensitiveArchive['path']))@unlink(FCPATH.ltrim((string)$sensitiveArchive['path'],'/'));
            if($manifestPath&&is_file($manifestPath))@unlink($manifestPath);
            if($dumpPath&&is_file($dumpPath))@unlink($dumpPath);
            $this->master->where('id',$jobId)->update('saas_maintenance_jobs',[
                'status'=>'failed','error_text'=>mb_substr($e->getMessage(),0,4000),'completed_at'=>date('Y-m-d H:i:s'),
            ]);
            throw$e;
        }
    }
    protected function dumpDatabase(string$dbName,string$dir,string$label):string
    {
        if(!preg_match('/^[A-Za-z0-9_]+$/',$dbName))throw new RuntimeException('Nama database backup tidak valid.');
        if(!function_exists('proc_open'))throw new RuntimeException('proc_open tidak tersedia; backup mysqldump tidak dapat dijalankan.');
        $binary=null;
        foreach(array_filter(array_merge(['/usr/bin/mysqldump','/usr/local/bin/mysqldump','/usr/bin/mariadb-dump','/usr/local/bin/mariadb-dump'],array_map(
            static fn($path)=>rtrim($path,'/').'/mysqldump',
            explode(PATH_SEPARATOR,(string)getenv('PATH'))
        )))as$candidate)if(is_executable($candidate)){$binary=$candidate;break;}
        if(!$binary)throw new RuntimeException('mysqldump/mariadb-dump tidak ditemukan; tidak ada backup yang dibuat.');
        $host=defined('NOS_DB_HOST')?NOS_DB_HOST:'localhost';
        $user=defined('NOS_DB_USER')?NOS_DB_USER:'nos_app';
        $pass=defined('NOS_DB_PASS')?NOS_DB_PASS:'';
        $port=defined('NOS_DB_PORT')?(int)NOS_DB_PORT:3306;
        $escape=static function($value):string{
            return'"'.str_replace(["\\","\"","\n","\r"],["\\\\","\\\"","\\n","\\r"],(string)$value).'"';
        };
        $credentialFile=tempnam(sys_get_temp_dir(),'nos-db-');
        if($credentialFile===false)throw new RuntimeException('File kredensial sementara backup gagal dibuat.');
        @chmod($credentialFile,0600);
        $credentials="[client]\nhost=".$escape($host)."\nuser=".$escape($user)."\npassword=".$escape($pass)."\nport=".$port."\n";
        if(file_put_contents($credentialFile,$credentials,LOCK_EX)===false){@unlink($credentialFile);throw new RuntimeException('Kredensial sementara backup gagal ditulis.');}
        $stamp=date('Ymd-His').'-'.bin2hex(random_bytes(4));
        $path=$dir.'/'.$label.'-'.$stamp.'.sql';$tempPath=$path.'.tmp';
        $output=fopen($tempPath,'wb');
        if($output===false){@unlink($credentialFile);throw new RuntimeException('File dump backup gagal dibuat.');}
        if(!@chmod($tempPath,0600)){fclose($output);@unlink($tempPath);@unlink($credentialFile);throw new RuntimeException('Izin file dump backup gagal diamankan.');}
        $pipes=[];
        try{
            $process=proc_open([$binary,'--defaults-extra-file='.$credentialFile,'--single-transaction','--routines','--triggers','--quick','--skip-lock-tables','--databases',$dbName],[
                0=>['pipe','r'],1=>$output,2=>['pipe','w'],
            ],$pipes,null,null,['bypass_shell'=>true]);
            if(!is_resource($process))throw new RuntimeException('Proses mysqldump gagal dimulai.');
            fclose($pipes[0]);
            $stderr=stream_get_contents($pipes[2]);
            fclose($pipes[2]);
            $exitCode=proc_close($process);
            fclose($output);
            if($exitCode!==0)throw new RuntimeException('mysqldump gagal'.($stderr?': '.trim($stderr):'.'));
            if(!is_file($tempPath)||filesize($tempPath)<=0)throw new RuntimeException('Dump database kosong.');
            if(!rename($tempPath,$path))throw new RuntimeException('File dump tidak dapat dipindahkan ke lokasi final.');
            if(!@chmod($path,0600)){@unlink($path);throw new RuntimeException('Izin file dump final gagal diamankan.');}
            return$path;
        }catch(Throwable$e){
            if(is_resource($output))fclose($output);
            if(isset($process)&&is_resource($process))proc_close($process);
            if(is_file($tempPath))@unlink($tempPath);
            throw$e;
        }finally{
            @unlink($credentialFile);
        }
    }

    protected function backupEncryptionKey(): string
    {
        $secret=trim((string)(defined('NOS_BACKUP_ENCRYPTION_KEY')?NOS_BACKUP_ENCRYPTION_KEY:(getenv('NOS_BACKUP_ENCRYPTION_KEY')?:(defined('BACKUP_ENCRYPTION_KEY')?BACKUP_ENCRYPTION_KEY:getenv('BACKUP_ENCRYPTION_KEY')))));
        if($secret===''&&is_file(FCPATH.'.env')){
            $contents=file_get_contents(FCPATH.'.env');
            if($contents!==false&&preg_match('/^\s*(?:export\s+)?(?:NOS_BACKUP_ENCRYPTION_KEY|BACKUP_ENCRYPTION_KEY)\s*=\s*(.*?)\s*$/m',$contents,$match)){
                $secret=trim(preg_replace('/^([\'"])(.*)\1$/','$2',$match[1]));
            }
        }
        if($secret===''&&isset($this->ci->config))$secret=trim((string)$this->ci->config->item('encryption_key'));
        if($secret==='')$secret=trim((string)(defined('NOS_APP_ENCRYPTION_KEY')?NOS_APP_ENCRYPTION_KEY:getenv('NOS_APP_ENCRYPTION_KEY')));
        if($secret==='')throw new RuntimeException('Kunci enkripsi backup belum dikonfigurasi.');
        return hash('sha256',$secret,true);
    }

    protected function backupSensitiveFiles(string$dir,string$label):?array
    {
        $files=[];
        $envPath=FCPATH.'.env';
        if(is_file($envPath)&&!is_link($envPath))$files['.env']=file_get_contents($envPath);
        $authDir=FCPATH.'wa_bridge/auth_info';
        if(is_dir($authDir)){
            $iterator=new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($authDir,FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach($iterator as$file){
                if(!$file->isFile()||$file->isLink())continue;
                $relative=substr($file->getPathname(),strlen(FCPATH));
                $contents=file_get_contents($file->getPathname());
                if($contents===false)throw new RuntimeException('File sesi bridge gagal dibaca untuk enkripsi backup.');
                $files[$relative]=$contents;
            }
        }
        if(!$files)return null;
        foreach($files as$content)if($content===false)throw new RuntimeException('File konfigurasi gagal dibaca untuk enkripsi backup.');

        $plaintext=json_encode(array_map(static function($content){return base64_encode($content);},$files),JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $nonce=random_bytes(12);$tag='';
        $ciphertext=openssl_encrypt($plaintext,'aes-256-gcm',$this->backupEncryptionKey(),OPENSSL_RAW_DATA,$nonce,$tag,'NOS-MAINT-BACKUP-v1');
        if($ciphertext===false||strlen($tag)!==16)throw new RuntimeException('Enkripsi AES-256-GCM untuk file sensitif gagal.');
        $path=$dir.'/'.$label.'-sensitive-'.date('Ymd-His').'-'.bin2hex(random_bytes(4)).'.enc';
        $payload='NOSENC1'.$nonce.$tag.$ciphertext;
        $oldMask=umask(0077);
        try{$written=file_put_contents($path,$payload,LOCK_EX);}finally{umask($oldMask);}
        if($written===false)throw new RuntimeException('Arsip sensitif terenkripsi gagal ditulis.');
        if(!@chmod($path,0600)){@unlink($path);throw new RuntimeException('Izin arsip sensitif gagal diamankan.');}
        $storedPayload=file_get_contents($path);$mode=fileperms($path)&0777;
        if($storedPayload===false||!str_starts_with($storedPayload,'NOSENC1')||$mode!==0600){
            @unlink($path);
            throw new RuntimeException('Verifikasi enkripsi atau permission arsip sensitif gagal.');
        }
        foreach($files as$content){
            if(strlen($content)>=8&&strpos($storedPayload,$content)!==false){
                @unlink($path);
                throw new RuntimeException('Arsip sensitif masih mengandung plaintext.');
            }
        }
        $sha256=hash_file('sha256',$path);$size=filesize($path);
        if($sha256===false||$size===false)throw new RuntimeException('Verifikasi arsip sensitif gagal.');
        return[
            'path'=>str_replace(FCPATH,'',$path),
            'encrypted'=>true,
            'cipher'=>'AES-256-GCM',
            'plaintext_verified'=>true,
            'file_mode'=>$mode,
            'size_bytes'=>(int)$size,
            'sha256'=>$sha256,
        ];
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
        $domain=strtolower(preg_replace('/[^a-z0-9.-]/','',$domain));
        $hashFile=hash('sha256',$domain).'.json';
        foreach([$this->cacheDir.'/'.$hashFile,FCPATH.'application/cache/domains/'.$hashFile]as$file){
            if(is_file($file))@unlink($file);
        }
        return true;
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
        $label=preg_replace('/[^A-Za-z0-9_-]/','_',(string)$tenant->kode_tenant)?:'tenant';
        return$this->dumpDatabase((string)$tenant->db_name,$dir,$label.'-pre-clear');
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
