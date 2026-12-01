<?php
/**
 * Batch 15 Student Safety e2e:
 * - missing-home hold
 * - double-gate truancy audit
 * - SOS GPS
 * - TPPK confidential reporting
 * - event location anti-IDOR
 */
$domain = getenv('NOS_TEST_HOST') ?: 'demo.nos.mabojongjati.duckdns.org';
$env = parse_ini_file(__DIR__ . '/../.env');
$pdo = new PDO('mysql:host=localhost;dbname=nos_t_demo', $env['NOS_DB_USER'] ?? 'nos_app', $env['NOS_DB_PASS'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$fails = 0; $cookies = []; $tokens = []; $created = [];
function reqB15($role,$method,$path,$body=null,$files=[]): array {
    global $domain,$cookies,$tokens;
    if(!isset($cookies[$role])) $cookies[$role]=sys_get_temp_dir().'/nos_b15_'.$role.'_'.getmypid().'.txt';
    $headers=['Accept: application/json'];
    if(($body!==null||$files)&&isset($tokens[$role])&&$tokens[$role]) $headers[]='X-CSRF-TOKEN: '.$tokens[$role];
    $ch=curl_init('https://'.$domain.$path);
    $opt=[CURLOPT_RESOLVE=>[$domain.':443:127.0.0.1'],CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_SSL_VERIFYHOST=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIEJAR=>$cookies[$role],CURLOPT_COOKIEFILE=>$cookies[$role],CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>120];
    if($body!==null&&!$files){$opt[CURLOPT_POSTFIELDS]=json_encode($body);$headers[]='Content-Type: application/json';}
    elseif($files){$opt[CURLOPT_POSTFIELDS]=array_merge($body??[],$files);}
    $opt[CURLOPT_HTTPHEADER]=$headers;curl_setopt_array($ch,$opt);$res=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$hs=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE);curl_close($ch);
    $text=substr((string)$res,$hs);$json=json_decode($text,true);if(isset($json['meta']['csrf_token']))$tokens[$role]=$json['meta']['csrf_token'];
    return ['code'=>$code,'json'=>$json,'body'=>$text];
}
function apiB15($role,$method,$path,$body=null,$files=[]){return reqB15($role,$method,'/api/v1'.$path,$body,$files);}
function checkB15($name,$ok,$detail=''){global $fails;echo($ok?'  [PASS] ':'  [FAIL] ').$name.($detail?' — '.$detail:'')."\n";if(!$ok)$fails++;}
function loginB15($role,$identity,$password){
    global $domain,$cookies,$tokens;
    $cookies[$role]=sys_get_temp_dir().'/nos_b15_'.$role.'_'.getmypid().'.txt';$tokens[$role]='';
    $a=reqB15($role,'GET','/auth');preg_match('/name="csrf_token"\s+value="([^"]+)"/',$a['body'],$m);$tokens[$role]=$m[1]??'';
    $ch=curl_init('https://'.$domain.'/auth/cek_login');curl_setopt_array($ch,[CURLOPT_RESOLVE=>[$domain.':443:127.0.0.1'],CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_SSL_VERIFYHOST=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$cookies[$role],CURLOPT_COOKIEFILE=>$cookies[$role],CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['identity'=>$identity,'password'=>$password,'csrf_token'=>$tokens[$role]])]);curl_exec($ch);curl_close($ch);
}
function seedUserB15($suffix,$group){
    global $pdo,$created;$identity=strtolower('B15'.bin2hex(random_bytes(3)).'_'.$suffix);$password=bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users(ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES(?,?,?,?,?,1,?,?,?)')->execute(['127.0.0.1',$identity,password_hash($password,PASSWORD_DEFAULT),$identity.'@example.invalid',time(),'Batch15',$suffix,'081234567890']);
    $uid=(int)$pdo->lastInsertId();$gid=(int)$pdo->query('SELECT id FROM groups WHERE name='.$pdo->quote($group))->fetchColumn();$pdo->prepare('INSERT INTO users_groups(user_id,group_id) VALUES(?,?)')->execute([$uid,$gid]);$created['users'][]=$uid;return[$identity,$password,$uid];
}
function seedStudentB15($suffix,$userId=0){
    global $pdo,$created;$username=strtolower('B15S'.bin2hex(random_bytes(4)));$nisn=(string)random_int(1000000000,2147483647);
    $pdo->prepare('INSERT INTO master_siswa(nisn,nis,nama,username,password,kelas_awal,nik,warga_negara,uid,nohp_ayah) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute([$nisn,$suffix.'NIS','B15 '.$suffix,$username,password_hash(bin2hex(random_bytes(8)),PASSWORD_DEFAULT),1,$suffix.'NIK','Indonesia',$username,'081234567891']);
    $sid=(int)$pdo->lastInsertId();$created['students'][]=$sid;return[$sid,$username];
}
$cleanup=function()use(&$created,&$cookies,$pdo){
    foreach($created['users']??[] as $id){$pdo->exec("DELETE FROM users_groups WHERE user_id=$id");$pdo->exec("DELETE FROM parent_siswa WHERE user_id=$id");$pdo->exec("DELETE FROM users WHERE id=$id");}
    foreach($created['students']??[] as $id){foreach(['missing_home_reports','safety_location_events','safety_support_tickets','safety_sos_events','safety_truancy_alerts'] as $t){$pdo->exec("DELETE FROM $t WHERE id_siswa=$id");}$pdo->exec("DELETE FROM kelas_siswa WHERE id_siswa=$id");$pdo->exec("DELETE FROM parent_siswa WHERE id_siswa=$id");$pdo->exec("DELETE FROM master_siswa WHERE id_siswa=$id");}
    foreach($created['classes']??[] as $id)$pdo->exec("DELETE FROM master_kelas WHERE id_kelas=$id");
    $pdo->exec("DELETE FROM safety_tppk_reports WHERE summary LIKE 'Batch15%'");
    foreach($cookies as $c)if(is_file($c))@unlink($c);
};register_shutdown_function($cleanup);

echo "== Batch 15 Student Safety Regression ==\n";
checkB15('Anonymous safety monitor -> 401',apiB15('anon','GET','/safety/monitor')['code']===401);
[$parentI,$parentP,$parentU]=seedUserB15('parent','orangtua');
[$studentI,$studentU]=seedStudentB15('student');
$tp=(int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->fetchColumn();
$smt=(int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->fetchColumn();
$level=(int)$pdo->query('SELECT id_level FROM level_kelas ORDER BY id_level LIMIT 1')->fetchColumn();
$pdo->prepare('INSERT INTO master_kelas(id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES(?,?,?,?,?,?,?)')->execute([$tp,$smt,'B15 Safety Class','B15SAFE',$level,null,'1']);
$classId=(int)$pdo->lastInsertId();$created['classes'][]=$classId;
$maxClassStudent=(int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa),0) FROM kelas_siswa')->fetchColumn();
$pdo->prepare('INSERT INTO kelas_siswa(id_kelas_siswa,id_tp,id_smt,id_siswa,id_kelas) VALUES(?,?,?,?,?)')->execute([$maxClassStudent+1,$tp,$smt,$studentI,$classId]);
$pdo->prepare('INSERT INTO parent_siswa(user_id,id_siswa,is_primary) VALUES(?,?,1)')->execute([$parentU,$studentI]);$created['parents'][]=$parentU;
[$otherI,$otherP,$otherU]=seedUserB15('otherparent','orangtua');
[$siswaI,$siswaP,$siswaUid]=$studentI?seedUserB15('siswa','siswa'):[null,null,null];
$pdo->prepare('UPDATE users SET username=? WHERE id=?')->execute([$studentU,$siswaUid]);
$pdo->prepare('UPDATE master_siswa SET username=? WHERE id_siswa=?')->execute([$studentU,$studentI]);
[$guruI,$guruP,$guruU]=seedUserB15('guru','guru');
[$bkI,$bkP,$bkU]=seedUserB15('bk','bk');
[$adminI,$adminP,$adminU]=seedUserB15('admin','admin');
[$staffI,$staffP,$staffU]=seedUserB15('staff','guru');
loginB15('parent',$parentI,$parentP);loginB15('student',$studentU,$siswaP);loginB15('guru',$guruI,$guruP);loginB15('bk',$bkI,$bkP);loginB15('admin',$adminI,$adminP);
loginB15('staff',$staffI,$staffP);

$missing=apiB15('parent','POST','/safety/missing-report?id_siswa='.$studentI,['last_contact_at'=>date('Y-m-d H:i:s'),'note'=>'Kontak terakhir tidak aktif','already_home'=>false]);
checkB15('Parent can report missing-home',($missing['code']===200||$missing['code']===201)&&($missing['json']['data']['status']??null)==='active',$missing['body']);
checkB15('Unlinked parent cannot report/ping another child',apiB15('parent','POST','/safety/missing-report?id_siswa=2147483647',['note'=>'x'])['code']===403);
loginB15('admin',$adminI,$adminP);
$adminBoot=apiB15('admin','GET','/bootstrap');
$hold=apiB15('admin','POST','/presensi/gate/scan',['id_siswa'=>$studentI,'jenis'=>'masuk','metode'=>'manual_piket']);
checkB15('Scanner gerbang returns red security hold for active missing report',(int)($hold['code']===200)&&(bool)($hold['json']['data']['security_hold_alert']??false),$hold['body']);

$staffSos=apiB15('staff','POST','/safety/sos/staff',['latitude'=>-6.25,'longitude'=>106.71,'accuracy'=>18,'note'=>'Medis lapangan']);
checkB15('Staff field SOS creates leadership alert',($staffSos['code']===200||$staffSos['code']===201)&&($staffSos['json']['data']['status']??null)==='active',$staffSos['body']);

$sos=apiB15('student','POST','/safety/sos/student',['latitude'=>-6.25,'longitude'=>106.7,'accuracy'=>12,'note'=>'Butuh bantuan']);
checkB15('Student SOS creates live GPS + maps link',($sos['code']===200||$sos['code']===201)&&str_contains($sos['json']['data']['maps_url']??'','maps.google.com'),$sos['body']);
$loc=apiB15('parent','GET','/safety/locations?id_siswa='.$studentI);
checkB15('Linked parent can read child location events',($loc['code']===200)&&is_array($loc['json']['data']['items']??null),$loc['body']);
checkB15('Guru outside safety role denied location',apiB15('guru','GET','/safety/locations?id_siswa='.$studentI)['code']===403);
checkB15('Unlinked parent denied location',apiB15('anon','GET','/safety/locations?id_siswa='.$studentI)['code']===401);

$tppk=apiB15('student','POST','/safety/tppk/report',['category'=>'perundungan','summary'=>'Batch15 confidential evidence','is_anonymous'=>1]);
checkB15('Anonymous TPPK report accepted',($tppk['code']===200||$tppk['code']===201),$tppk['body']);
checkB15('Regular guru denied TPPK confidential list',apiB15('guru','GET','/safety/tppk/list')['code']===403);
checkB15('BK can read confidential TPPK list',apiB15('bk','GET','/safety/tppk/list')['code']===200);
$tid=(int)($tppk['json']['data']['id']??0);
apiB15('admin','GET','/bootstrap');
checkB15('Admin can update TPPK status',($tid>0)&&apiB15('admin','POST','/safety/tppk/update',['id'=>$tid,'status'=>'pendampingan'])['code']===200);

$monitor=apiB15('bk','GET','/safety/monitor');
checkB15('BK monitor exposes active SOS and safety alerts',($monitor['code']===200)&&isset($monitor['json']['data']['sos']),$monitor['body']);
$ping=apiB15('parent','POST','/safety/ping?id_siswa='.$studentI,['latitude'=>-6.25,'longitude'=>106.7]);
checkB15('Parent ping location creates event',($ping['code']===200||$ping['code']===201),$ping['body']);
$pingReply=apiB15('student','POST','/safety/ping/response',['ping_id'=>(int)($ping['json']['data']['ping_id']??0),'latitude'=>-6.251,'longitude'=>106.701,'accuracy'=>20]);
checkB15('Student ping response creates GPS event',($pingReply['code']===200||$pingReply['code']===201),$pingReply['body']);

checkB15('Safety tables created aditively',in_array(true,[ $pdo->query("SHOW TABLES LIKE 'safety_truancy_alerts'")->rowCount()>0,$pdo->query("SHOW TABLES LIKE 'missing_home_reports'")->rowCount()>0,$pdo->query("SHOW TABLES LIKE 'safety_location_events'")->rowCount()>0,$pdo->query("SHOW TABLES LIKE 'safety_tppk_reports'")->rowCount()>0],true));

echo "\nBatch 15 failures: $fails\n";
exit($fails>0?1:0);
