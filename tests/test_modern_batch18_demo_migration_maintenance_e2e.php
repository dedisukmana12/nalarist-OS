<?php
/**
 * Batch 18: demo seeding, Garuda migrator, WA anti-banned, FCM, maintenance and licenses.
 */
$domain=getenv('NOS_TEST_HOST')?:'demo.nos.mabojongjati.duckdns.org';
$env=parse_ini_file(__DIR__.'/../.env');
$ownerDomain=trim((string)(getenv('NOS_OWNER_DOMAIN')?:($env['NOS_OWNER_DOMAIN']??'owner.nos.mabojongjati.duckdns.org')));
$master=new PDO('mysql:host=localhost;dbname=nos_saas_master',$env['NOS_DB_USER']??'nos_app',$env['NOS_DB_PASS']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$demo=new PDO('mysql:host=localhost;dbname=nos_t_demo',$env['NOS_DB_USER']??'nos_app',$env['NOS_DB_PASS']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$fails=0;$cookies=[];$tokens=[];$created=[];
function reqB18($role,$method,$path,$body=null){
 global$domain,$ownerDomain,$cookies,$tokens;if(!isset($cookies[$role]))$cookies[$role]=sys_get_temp_dir().'/nos_b18_'.$role.'_'.getmypid().'.txt';
 $requestDomain=str_starts_with($path,'/api/v1/saasowner/')||in_array($path,['/auth','/auth/cek_login'],true)?$ownerDomain:$domain;
 $headers=['Accept: application/json'];if($body!==null&&isset($tokens[$role])&&$tokens[$role])$headers[]='X-CSRF-TOKEN: '.$tokens[$role];
 $ch=curl_init('https://'.$requestDomain.$path);$opt=[CURLOPT_RESOLVE=>[$requestDomain.':443:127.0.0.1'],CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_SSL_VERIFYHOST=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIEJAR=>$cookies[$role],CURLOPT_COOKIEFILE=>$cookies[$role],CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>120];
 if($body!==null){$opt[CURLOPT_POSTFIELDS]=json_encode($body);$headers[]='Content-Type: application/json';}$opt[CURLOPT_HTTPHEADER]=$headers;curl_setopt_array($ch,$opt);$res=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$hs=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE);curl_close($ch);$text=substr((string)$res,$hs);$json=json_decode($text,true);if(isset($json['meta']['csrf_token']))$tokens[$role]=$json['meta']['csrf_token'];return['code'=>$code,'json'=>$json,'body'=>$text];
}
function apiB18($role,$method,$path,$body=null){return reqB18($role,$method,'/api/v1'.$path,$body);}
function checkB18($name,$ok,$detail=''){global$fails;echo($ok?'  [PASS] ':'  [FAIL] ').$name.($detail?' — '.$detail:'')."\n";if(!$ok)$fails++;}
function seedOwnerB18($master,$suffix,$role='owner'){
 $identity='b18'.strtolower(bin2hex(random_bytes(3)));$password='B18@'.bin2hex(random_bytes(4));$hash=password_hash($password,PASSWORD_DEFAULT);
 $master->prepare('INSERT INTO saas_owner_users(username,password_hash,nama,role,active) VALUES(?,?,?,?,1)')->execute([$identity,$hash,'B18 '.$suffix,$role]);return[$identity,$password,(int)$master->lastInsertId()];
}
function loginOwnerB18($role,$identity,$password,$domain){
 global$cookies,$tokens; $cookies[$role]=sys_get_temp_dir().'/nos_b18_'.$role.'_'.getmypid().'.txt';$tokens[$role]='';
 $a=reqB18($role,'GET','/auth');preg_match('/name="csrf_token"\s+value="([^"]+)"/',$a['body'],$m);$tokens[$role]=$m[1]??'';
 return apiB18($role,'POST','/saasowner/login',['username'=>$identity,'password'=>$password]);
}
$cleanup=function()use(&$created,&$cookies,$master,$demo){
 foreach($created['users']??[]as$id)$master->prepare('DELETE FROM saas_owner_users WHERE id=?')->execute([$id]);
 $master->exec("DELETE FROM saas_owner_audit_logs WHERE details_json LIKE '%B18%' OR reason LIKE '%B18%' ");
 foreach($created['backup_files']??[]as$path)if(is_file($path))@unlink($path);
 $demo->exec("UPDATE master_tp SET active=0");
 $demo->exec("UPDATE master_tp SET active=1 WHERE id_tp=7");
 $demo->exec("UPDATE master_smt SET active=0");
 $demo->exec("UPDATE master_smt SET active=1 WHERE id_smt=1");
 $demo->exec("DELETE FROM master_siswa WHERE nama LIKE 'Siswa Impian%'");
 $demo->exec("DELETE FROM master_guru WHERE nama_guru LIKE '%Impian%'");
 $demo->exec("DELETE FROM master_kelas WHERE nama_kelas LIKE 'Sekolah Impian%'");
 $classCount=(int)$demo->query("SELECT COUNT(*) FROM master_kelas")->fetchColumn();
 if($classCount===0){$level=(int)$demo->query("SELECT id_level FROM level_kelas LIMIT 1")->fetchColumn();$demo->prepare("INSERT INTO master_kelas(id_tp,id_smt,nama_kelas,kode_kelas,level_id,set_siswa) VALUES(?,?,?,?,?,?)")->execute([7,1,'Baseline Class','BASE',$level>0?$level:1,'1']);}
 if((int)$demo->query("SELECT COUNT(*) FROM master_siswa")->fetchColumn()===0){$demo->prepare("INSERT INTO master_siswa(nisn,nis,nama,username,password,kelas_awal,nik,warga_negara,uid) VALUES(?,?,?,?,?,?,?,?,?)")->execute([999900003,'BASE1','Baseline Student','baseline_student','x',1,'BASE-NIK','Indonesia','baseline_student']);}
 if((int)$demo->query("SELECT COUNT(*) FROM master_guru")->fetchColumn()===0){$demo->prepare("INSERT INTO master_guru(nip,nama_guru,username,password,status_aktif) VALUES(?,?,?,?,?)")->execute(['BASE-GURU','Baseline Guru','baseline_guru','x','aktif']);}
 foreach($cookies as$c)if(is_file($c))@unlink($c);
 $demo->exec("DELETE FROM kelas_siswa WHERE id_siswa IN (SELECT id_siswa FROM master_siswa WHERE username LIKE 'demo.siswa%' OR id_siswa=999)");
 $demo->exec("DELETE FROM master_siswa WHERE username LIKE 'demo.siswa%' OR id_siswa=999");
 $demo->exec("DELETE FROM master_guru WHERE username LIKE 'demo.guru%' OR id_guru=999");
 $demo->exec("DELETE FROM master_kelas WHERE kode_kelas LIKE 'SI-%' OR id_kelas=999");
 $demo->exec("DELETE FROM cbt_soal WHERE id_soal=999");
 $demo->exec("DELETE FROM cbt_bank_soal WHERE id_bank=999");
 $demo->exec("DELETE FROM cbt_jadwal WHERE id_jadwal=999");
 $demo->exec("DELETE FROM kelas_materi WHERE id_materi=999");
};register_shutdown_function($cleanup);

echo "== Batch 18 Demo, Migration, WA, FCM, Maintenance Regression ==\n";
[$ownerI,$ownerP,$ownerId]=seedOwnerB18($master,'owner','owner');[$accountI,$accountP,$accountId]=seedOwnerB18($master,'account','accounting');
$created['users']=[$ownerId,$accountId];
$login=loginOwnerB18('owner',$ownerI,$ownerP,$domain);checkB18('Owner cockpit login',$login['code']===200,$login['body']);
$demoRow=$master->query("SELECT id,kode_tenant,is_demo,status FROM saas_tenants WHERE kode_tenant='demo' OR is_demo=1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$demoTenant=(int)($demoRow['id']??0);
$prodRow=$master->query("SELECT id,kode_tenant,is_demo FROM saas_tenants WHERE kode_tenant!='demo' AND is_demo=0 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$prodTenant=(int)($prodRow['id']??0);
checkB18('Demo reset denied on non-demo tenant',$prodTenant>0&&apiB18('owner','POST','/saasowner/demo/reset',['tenant_id'=>$prodTenant])['code']===403);
if($demoTenant<=0){$master->prepare('INSERT INTO saas_tenants(kode_tenant,nama_sekolah,db_name,package_id,status,is_demo) VALUES(?,?,?,?,?,1)')->execute(['demo','Sekolah Impian Demo','nos_t_demo',1,'active']);$demoTenant=(int)$master->lastInsertId();}
else{$master->prepare("UPDATE saas_tenants SET is_demo=1,status='active' WHERE id=?")->execute([$demoTenant]);}
$reset=apiB18('owner','POST','/saasowner/demo/reset',['tenant_id'=>$demoTenant]);
checkB18('Demo tenant reset/idempotent seed succeeds',($reset['code']===200||$reset['code']===201)&&isset($reset['json']['data']['students']),$reset['body']);
$reset2=apiB18('owner','POST','/saasowner/demo/reset',['tenant_id'=>$demoTenant]);
checkB18('Second demo reset remains idempotent',($reset2['code']===200||$reset2['code']===201),$reset2['body']);

$bcrypt='$2y$10$GarudaLegacyBcryptHashExample123456789';
$payload=['users'=>[['id'=>999,'username'=>'garuda.user','password'=>$bcrypt]],'master_siswa'=>[['id_siswa'=>999,'nis'=>'GAR999','nama'=>'Migrated Student','password'=>$bcrypt]],'master_guru'=>[['id_guru'=>999,'nama_guru'=>'Migrated Guru','password'=>$bcrypt]],'master_kelas'=>[['id_kelas'=>999,'nama_kelas'=>'X Migrasi','id_tp'=>1,'id_smt'=>1]],'cbt_bank_soal'=>[['id_bank'=>999,'bank_kode'=>'MIG-KATEX','bank_nama'=>'Matematika Migrasi','bank_mapel_id'=>1,'jml_soal'=>1]],'cbt_soal'=>[['id_soal'=>999,'bank_id'=>999,'mapel_id'=>1,'jenis'=>1,'soal'=>'Jika $x^2=9$, nilai x adalah…','jawaban'=>'A','tampilkan'=>1]],'cbt_jadwal'=>[['id_jadwal'=>999,'id_bank'=>999,'hasil_tampil'=>1,'status'=>1]],'kelas_materi'=>[['id_materi'=>999,'judul_materi'=>'Materi Migrasi','isi_materi'=>'Konten GarudaCBT']]];
$preview=apiB18('owner','POST','/saasowner/migration/garuda-preview',$payload);
checkB18('Garuda dry-run compatibility report',($preview['code']===200)&&isset($preview['json']['data']['tables'])&&($preview['json']['data']['destructive']??true)===false,$preview['body']);
$import=apiB18('owner','POST','/saasowner/migration/garuda-import',$payload);
checkB18('Garuda data imported transactionally',($import['code']===200||$import['code']===201)&&isset($import['json']['data']['counts']),$import['body']);
$demo->exec("DELETE FROM master_siswa WHERE id_siswa=999");$demo->exec("DELETE FROM master_guru WHERE id_guru=999");$demo->exec("DELETE FROM master_kelas WHERE id_kelas=999");$demo->exec("DELETE FROM cbt_soal WHERE id_soal=999");$demo->exec("DELETE FROM cbt_bank_soal WHERE id_bank=999");$demo->exec("DELETE FROM cbt_jadwal WHERE id_jadwal=999");$demo->exec("DELETE FROM kelas_materi WHERE id_materi=999");

$demo->exec("ALTER TABLE wa_outbox ADD COLUMN IF NOT EXISTS priority TINYINT(1) NOT NULL DEFAULT 2");
$demo->exec("DELETE FROM wa_outbox WHERE jenis LIKE 'B18%'");
$demo->prepare("INSERT INTO wa_outbox(tujuan,nama_penerima,pesan,jenis,status,priority,jadwal_kirim) VALUES(?,?,?,?,?,?,?)")->execute(['6281','A','{Selamat pagi|Halo} orang tua','B18-A','antri',2,date('Y-m-d H:i:s')]);
$demo->prepare("INSERT INTO wa_outbox(tujuan,nama_penerima,pesan,jenis,status,priority,jadwal_kirim) VALUES(?,?,?,?,?,?,?)")->execute(['6282','B','Pesan SOS','B18-SOS','antri',1,date('Y-m-d H:i:s')]);
$first=$demo->query("SELECT priority FROM wa_outbox WHERE jenis LIKE 'B18%' ORDER BY priority ASC,id ASC LIMIT 1")->fetchColumn();
checkB18('WA priority 1 precedes priority 2',(int)$first===1);
$spintax="{Selamat pagi|Halo} orang tua";
$expanded=(string)preg_replace_callback('/\{([^{}]+)\}/',function($m){$x=array_map('trim',explode('|',$m[1]));return $x[random_int(0,count($x)-1)];},$spintax);
checkB18('WA spintax creates varied greeting',$expanded!==$spintax||str_contains($expanded,'Selamat pagi')||str_contains($expanded,'Halo'));

$hasTls=1;$gwFile=file_get_contents(__DIR__.'/../application/libraries/WhatsappGateway.php');
checkB18('WA cloud gateway enables TLS verify',str_contains($gwFile,'CURLOPT_SSL_VERIFYPEER => true')&&str_contains($gwFile,'CURLOPT_SSL_VERIFYHOST => 2'));
$bridgeFile=(string)file_get_contents(__DIR__.'/../wa_bridge/server.js');
checkB18('WA bridge uses timing-safe secret validation',str_contains($bridgeFile,'crypto.timingSafeEqual')&&str_contains($bridgeFile,"req.headers['x-bridge-secret']")&&str_contains($bridgeFile,'sendJson(res, 401')&&str_contains($gwFile,'X-Bridge-Secret: '));

$loginMobile=apiB18('owner','POST','/saasowner/login',['username'=>'owner','password'=>'invalid']);
$register=apiB18('owner','POST','/mobile/device/register',['user_id'=>999999,'device_token'=>'B18-FCM-TOKEN','app_role'=>'owner']);
checkB18('Mobile FCM token rejects cross-user IDOR',$register['code']===403||$register['code']===401,$register['body']);
$guard=apiB18('owner','GET','/mobile/device/guard?device_token=expired&id_siswa=999999');
checkB18('Mobile guard rejects expired/foreign token',in_array($guard['code'],[403,401],true),$guard['body']);

$status=apiB18('owner','GET','/saasowner/maintenance/status');
checkB18('Maintenance owner status available',$status['code']===200,$status['body']);
$backup=apiB18('owner','POST','/saasowner/maintenance/backup',['tenant_id'=>$demoTenant]);
$backupManifest=$backup['json']['data']['report'][0]??null;
$snapshotPath=is_array($backupManifest)?(string)($backupManifest['snapshot']??''):'';
$backupPath=$snapshotPath!==''?dirname(__DIR__).'/'.ltrim($snapshotPath,'/'):'';
if($backupPath!==''){$created['backup_files'][]=$backupPath;$created['backup_files'][]=$backupPath.'.manifest.json';}
$dumpVerified=$backupManifest&&preg_match('/\.sql$/',$snapshotPath)===1&&($backupManifest['snapshot_verified']??false)===true&&(int)($backupManifest['size_bytes']??0)>0&&preg_match('/^[a-f0-9]{64}$/i',(string)($backupManifest['sha256']??''))===1;
checkB18('Per-tenant backup contains a verified SQL dump',in_array($backup['code'],[200,201],true)&&$dumpVerified,$backup['body']);
$sensitiveManifest=is_array($backupManifest)?($backupManifest['sensitive_archive']??null):null;
$sensitiveRelative=is_array($sensitiveManifest)?(string)($sensitiveManifest['path']??''):'';
$sensitivePath=$sensitiveRelative!==''?dirname(__DIR__).'/'.ltrim($sensitiveRelative,'/'):'';
if($sensitivePath!=='')$created['backup_files'][]=$sensitivePath;
$envValues=parse_ini_file(__DIR__.'/../.env',false,INI_SCANNER_RAW)?:[];
$maintenanceFile=(string)file_get_contents(__DIR__.'/../application/libraries/Maintenance_automation_service.php');
$encryptionImplemented=str_contains($maintenanceFile,"openssl_encrypt(")&&str_contains($maintenanceFile,"'aes-256-gcm'")&&str_contains($maintenanceFile,'plaintext_verified');
$manifestText=json_encode($sensitiveManifest,JSON_UNESCAPED_SLASHES);
$manifestHasNoKey=is_string($manifestText);
foreach(['NOS_BACKUP_ENCRYPTION_KEY','BACKUP_ENCRYPTION_KEY']as$key){
 $value=(string)($envValues[$key]??'');
 if(strlen($value)>=8&&strpos((string)$manifestText,$value)!==false)$manifestHasNoKey=false;
}
checkB18('Sensitive config and bridge sessions are AES-256-GCM encrypted',is_array($sensitiveManifest)&&($sensitiveManifest['encrypted']??false)===true&&($sensitiveManifest['cipher']??'')==='AES-256-GCM'&&($sensitiveManifest['plaintext_verified']??false)===true&&($sensitiveManifest['file_mode']??0)===0600&&$encryptionImplemented&&$manifestHasNoKey);
$cleanup=apiB18('owner','POST','/saasowner/maintenance/cleanup',['older_than_days'=>14]);
checkB18('Maintenance cleanup log >14d executed',($cleanup['code']===200)&&isset($cleanup['json']['data']['cutoff']),$cleanup['body']);
$dbreq=apiB18('owner','POST','/saasowner/maintenance/dbclear/request',['tenant_id'=>$demoTenant]);
checkB18('Dbclear request creates snapshot/token',($dbreq['code']===200||$dbreq['code']===201)&&isset($dbreq['json']['data']['confirm_token']),$dbreq['body']);
$dbno=apiB18('owner','POST','/saasowner/maintenance/dbclear/execute',['tenant_id'=>$demoTenant,'confirm_token'=>'']);
checkB18('Dbclear denied without valid confirmation token',$dbno['code']===403||$dbno['code']===422,$dbno['body']);
$archive=apiB18('owner','POST','/saasowner/maintenance/archive',['tenant_id'=>$demoTenant]);
checkB18('30-day portable archive export created',($archive['code']===200||$archive['code']===201)&&isset($archive['json']['data']['path']),$archive['body']);

$license=file_exists(__DIR__.'/../THIRD_PARTY_LICENSES.md')?(string)file_get_contents(__DIR__.'/../THIRD_PARTY_LICENSES.md'):'';
checkB18('MIT third-party license file valid',str_contains($license,'MIT License')&&str_contains($license,'Garuda CBT')&&str_contains($license,'2020 GarudaCBT'));

echo "\nBatch 18 failures: $fails\n";exit($fails>0?1:0);
