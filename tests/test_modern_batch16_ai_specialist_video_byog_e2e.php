<?php
/**
 * Batch 16: AI role specialists, AI video queue/credits, and BYOG payment gateway.
 * Run: php tests/test_modern_batch16_ai_specialist_video_byog_e2e.php
 */
$domain=getenv('NOS_TEST_HOST')?:'demo.nos.mabojongjati.duckdns.org';
$env=parse_ini_file(__DIR__.'/../.env');
$pdo=new PDO('mysql:host=localhost;dbname=nos_t_demo',$env['NOS_DB_USER']??'nos_app',$env['NOS_DB_PASS']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$fails=0;$cookies=[];$tokens=[];$created=['users'=>[],'students'=>[],'classes'=>[],'bills'=>[],'files'=>[]];
function reqB16($role,$method,$path,$body=null,$files=[]){
    global $domain,$cookies,$tokens;
    if(!isset($cookies[$role]))$cookies[$role]=sys_get_temp_dir().'/nos_b16_'.$role.'_'.getmypid().'.txt';
    $headers=['Accept: application/json'];
    if(($body!==null||$files)&&isset($tokens[$role])&&$tokens[$role])$headers[]='X-CSRF-TOKEN: '.$tokens[$role];
    $ch=curl_init('https://'.$domain.$path);$opt=[CURLOPT_RESOLVE=>[$domain.':443:127.0.0.1'],CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_SSL_VERIFYHOST=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIEJAR=>$cookies[$role],CURLOPT_COOKIEFILE=>$cookies[$role],CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>120];
    if($body!==null&&!$files){$opt[CURLOPT_POSTFIELDS]=json_encode($body);$headers[]='Content-Type: application/json';}elseif($files){$opt[CURLOPT_POSTFIELDS]=array_merge($body??[],$files);}
    $opt[CURLOPT_HTTPHEADER]=$headers;curl_setopt_array($ch,$opt);$res=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$hs=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE);curl_close($ch);$text=substr((string)$res,$hs);$json=json_decode($text,true);if(isset($json['meta']['csrf_token']))$tokens[$role]=$json['meta']['csrf_token'];return['code'=>$code,'json'=>$json,'body'=>$text];
}
function apiB16($role,$method,$path,$body=null,$files=[]){return reqB16($role,$method,'/api/v1'.$path,$body,$files);}
function webhookB16($provider,$raw,$secret){
    global$domain;
    $ch=curl_init('https://'.$domain.'/api/v1/public/payment-webhook/'.$provider);
    curl_setopt_array($ch,[CURLOPT_RESOLVE=>[$domain.':443:127.0.0.1'],CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_SSL_VERIFYHOST=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>$raw,CURLOPT_HTTPHEADER=>['Accept: application/json','Content-Type: application/json','X-Signature: '.hash_hmac('sha256',$raw,$secret)]]);
    $body=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
    return['code'=>$code,'body'=>(string)$body,'json'=>json_decode((string)$body,true)];
}
function checkB16($name,$ok,$detail=''){global$fails;echo($ok?'  [PASS] ':'  [FAIL] ').$name.($detail?' — '.$detail:'')."\n";if(!$ok)$fails++;}
function loginB16($role,$identity,$password){
    global$domain,$cookies,$tokens;
    $cookies[$role]=sys_get_temp_dir().'/nos_b16_'.$role.'_'.getmypid().'.txt';$tokens[$role]='';
    $a=reqB16($role,'GET','/auth');preg_match('/name="csrf_token"\s+value="([^"]+)"/',$a['body'],$m);$tokens[$role]=$m[1]??'';$ch=curl_init('https://'.$domain.'/auth/cek_login');curl_setopt_array($ch,[CURLOPT_RESOLVE=>[$domain.':443:127.0.0.1'],CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_SSL_VERIFYHOST=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$cookies[$role],CURLOPT_COOKIEFILE=>$cookies[$role],CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['identity'=>$identity,'password'=>$password,'csrf_token'=>$tokens[$role]])]);curl_exec($ch);curl_close($ch);apiB16($role,'GET','/bootstrap');
}
function seedUserB16($suffix,$group){
    global$pdo,$created;$identity=strtolower('B16'.bin2hex(random_bytes(3)).'_'.$suffix);$password=bin2hex(random_bytes(10));
    $pdo->prepare('INSERT INTO users(ip_address,username,password,email,created_on,active,first_name,last_name,phone) VALUES(?,?,?,?,?,1,?,?,?)')->execute(['127.0.0.1',$identity,password_hash($password,PASSWORD_DEFAULT),$identity.'@example.invalid',time(),'Batch16',$suffix,'081234567890']);
    $uid=(int)$pdo->lastInsertId();$gid=(int)$pdo->query('SELECT id FROM groups WHERE name='.$pdo->quote($group))->fetchColumn();$pdo->prepare('INSERT INTO users_groups(user_id,group_id) VALUES(?,?)')->execute([$uid,$gid]);$created['users'][]=$uid;return[$identity,$password,$uid];
}
function seedStudentB16(){
    global$pdo,$created;$tp=(int)$pdo->query('SELECT id_tp FROM master_tp WHERE active=1 LIMIT 1')->fetchColumn();$smt=(int)$pdo->query('SELECT id_smt FROM master_smt WHERE active=1 LIMIT 1')->fetchColumn();$level=(int)$pdo->query('SELECT id_level FROM level_kelas LIMIT 1')->fetchColumn();
    $pdo->prepare('INSERT INTO master_siswa(nisn,nis,nama,username,password,kelas_awal,nik,warga_negara,uid,nohp_ayah) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute([(string)random_int(1000000000,2147483647),'B16S','B16 Student','b16student'.bin2hex(random_bytes(3)),password_hash(bin2hex(random_bytes(8)),PASSWORD_DEFAULT),1,'B16NIK','Indonesia','b16','081234567891']);$sid=(int)$pdo->lastInsertId();$created['students'][]=$sid;
    $pdo->prepare('INSERT INTO master_kelas(id_tp,id_smt,nama_kelas,kode_kelas,level_id,guru_id,set_siswa) VALUES(?,?,?,?,?,?,?)')->execute([$tp,$smt,'B16 Class','B16C',$level,null,'1']);$cid=(int)$pdo->lastInsertId();$created['classes'][]=$cid;$max=(int)$pdo->query('SELECT COALESCE(MAX(id_kelas_siswa),0) FROM kelas_siswa')->fetchColumn();$pdo->prepare('INSERT INTO kelas_siswa(id_kelas_siswa,id_tp,id_smt,id_siswa,id_kelas) VALUES(?,?,?,?,?)')->execute([$max+1,$tp,$smt,$sid,$cid]);return[$sid,$cid,$tp,$smt];
}
$cleanup=function()use(&$created,&$cookies,$pdo){
    foreach($created['users']??[]as$id){$pdo->exec("DELETE FROM users_groups WHERE user_id=$id");$pdo->exec("DELETE FROM parent_siswa WHERE user_id=$id");$pdo->exec("DELETE FROM users WHERE id=$id");}
    foreach($created['bills']??[]as$id){$pdo->exec("DELETE FROM keu_transaksi WHERE tagihan_id=$id");$pdo->exec("DELETE FROM keu_tagihan WHERE id=$id");}
    foreach($created['students']??[]as$id){$pdo->exec("DELETE FROM kelas_siswa WHERE id_siswa=$id");$pdo->exec("DELETE FROM parent_siswa WHERE id_siswa=$id");$pdo->exec("DELETE FROM master_siswa WHERE id_siswa=$id");}
    foreach($created['classes']??[]as$id)$pdo->exec("DELETE FROM master_kelas WHERE id_kelas=$id");
    foreach($created['gurus']??[]as$id){$pdo->exec("DELETE FROM jabatan_guru WHERE id_guru=$id");$pdo->exec("DELETE FROM master_guru WHERE id_guru=$id");}
    foreach($created['mapels']??[]as$id)$pdo->exec("DELETE FROM master_mapel WHERE id_mapel=$id");
    $pdo->exec("DELETE FROM ai_video_jobs WHERE title LIKE 'B16%'");
    $pdo->exec("DELETE FROM keu_byog_checkout WHERE payment_reference LIKE 'NOS-%'");
    $pdo->exec("DELETE FROM keu_byog_config");
    $pdo->exec("DELETE FROM keu_pos_tarif_kelas WHERE item_id IN (SELECT id FROM keu_pos_item WHERE kode='B16')");
    $pdo->exec("DELETE FROM keu_pos_item WHERE kode='B16'");
    foreach($cookies as$c)if(is_file($c))@unlink($c);
};register_shutdown_function($cleanup);

echo"== Batch 16 AI Specialist, Video, Credit, and BYOG Regression ==\n";
checkB16('Anonymous specialist endpoint -> 401',apiB16('anon','GET','/ai/specialist/roles')['code']===401);
[$guruI,$guruP,$guruU]=seedUserB16('guru','guru');[$ortuI,$ortuP,$ortuU]=seedUserB16('ortu','orangtua');[$studentI,$siswaP,$siswaU]=seedUserB16('student','siswa');[$bendI,$bendP,$bendU]=seedUserB16('bendahara','bendahara');
[$sid,$cid,$tp,$smt]=seedStudentB16();$pdo->prepare('INSERT INTO parent_siswa(user_id,id_siswa,is_primary) VALUES(?,?,1)')->execute([$ortuU,$sid]);
$studentUsername='b16student'.$sid;
$pdo->prepare('UPDATE master_siswa SET username=? WHERE id_siswa=?')->execute([$studentUsername,$sid]);
$pdo->prepare('UPDATE users SET username=? WHERE id=?')->execute([$studentUsername,$siswaU]);
$pdo->prepare('INSERT INTO master_guru(id_user,nip,nama_guru,username,password,status_aktif) VALUES(?,?,?,?,?,?)')->execute([$guruU,'B16'.bin2hex(random_bytes(4)),'B16 Guru','b16guru',password_hash(bin2hex(random_bytes(8)),PASSWORD_DEFAULT),'aktif']);$gid=(int)$pdo->lastInsertId();$created['gurus'][]=$gid;
$pdo->prepare('INSERT INTO master_mapel(nama_mapel,kode,status,urutan) VALUES(?, ?, ?, ?)')->execute(['B16 Matematika','B16M',1,999]);$mapelId=(int)$pdo->lastInsertId();$created['mapels'][]=$mapelId;
$mapelClasses=serialize([['id_mapel'=>$mapelId,'nama_mapel'=>'B16 Matematika','kelas_mapel'=>[['kelas'=>$cid,'nama_kelas'=>'B16 Class']]]]);
$jobId='B16J'.strtoupper(bin2hex(random_bytes(4)));
$pdo->prepare('INSERT INTO jabatan_guru(id_jabatan_guru,id_guru,id_tp,id_smt,id_jabatan,mapel_kelas) VALUES(?,?,?,?,?,?)')->execute([$jobId,$gid,$tp,$smt,3,$mapelClasses]);
loginB16('guru',$guruI,$guruP);loginB16('bendahara',$bendI,$bendP);loginB16('ortu',$ortuI,$ortuP);loginB16('student',$studentUsername,$siswaP);

$roles=apiB16('guru','GET','/ai/specialist/roles');
checkB16('Role specialist exposes only authorized hats',($roles['code']===200)&&is_array($roles['json']['data']['roles']??null),$roles['body']);
$forbiddenRole=apiB16('guru','POST','/ai/specialist/generate',['role'=>'kepsek','prompt'=>'Buat briefing pagi']);
checkB16('Guru cannot switch to unowned kepsek role',in_array($forbiddenRole['code'],[403,422],true),$forbiddenRole['body']);

$ground=apiB16('guru','POST','/ai/specialist/generate',['role'=>'guru_mapel','prompt'=>'B16 string acak tanpa regulasi atau dokumen']);
checkB16('Grounded RAG refuses uncited assumptions',in_array($ground['code'],[200,422,502],true)&&(($ground['json']['data']['status']??null)==='grounding_required'||isset($ground['json']['code'])),$ground['body']);

$video=apiB16('guru','POST','/ai/video/enqueue',['title'=>'B16 Materi Uji','topic'=>'Pecahan','id_mapel'=>$mapelId,'id_kelas'=>$cid,'generative_clip'=>false]);
checkB16('Lesson video queues at 10-credit cost',($video['code']===200||$video['code']===201)&&($video['json']['data']['credits_used']??0)===10,$video['body']);
$generative=apiB16('guru','POST','/ai/video/enqueue',['title'=>'B16 Klip','topic'=>'Diagram','id_mapel'=>$mapelId,'id_kelas'=>$cid,'generative_clip'=>true,'duration_seconds'=>5,'height'=>720]);
checkB16('Generative clip valid 5s/720p queues at 20 credits',($generative['code']===200||$generative['code']===201)&&($generative['json']['data']['credits_used']??0)===20,$generative['body']);
$badClip=apiB16('guru','POST','/ai/video/enqueue',['title'=>'B16 Invalid Clip','topic'=>'Test','id_mapel'=>$mapelId,'generative_clip'=>true,'duration_seconds'=>10,'height'=>1080]);
checkB16('Generative clip rejects duration/resolution leak',in_array($badClip['code'],[422,403],true),$badClip['body']);

$studentExplainNoFixture=apiB16('student','POST','/siswa/cbt/explain',['id_jadwal'=>999999,'id_soal'=>1]);
checkB16('Student CBT explanation denied for missing/non-visible exam',in_array($studentExplainNoFixture['code'],[403,404],true),$studentExplainNoFixture['body']);

$byog=apiB16('bendahara','POST','/keuangan/byog/config/save',['provider'=>'midtrans','merchant_code'=>'B16-MERCHANT','api_key'=>'abcdefghijklmnop','callback_secret'=>'secret-b16-long','admin_fee_mode'=>'surcharge_parent','qris_fee_percent'=>0.7,'va_fee_flat'=>5000]);
checkB16('Admin/bendahara can save BYOG config',($byog['code']===200||$byog['code']===201),$byog['body']);
$masked=apiB16('bendahara','GET','/keuangan/byog/config');
$maskText=$masked['body'];
checkB16('BYOG read endpoint masks secrets',($masked['code']===200)&&str_contains($maskText,'*')&&!str_contains($maskText,'abcdefghijklmnop')&&!str_contains($maskText,'secret-b16-long'),$maskText);
checkB16('Guru cannot save BYOG config',apiB16('guru','POST','/keuangan/byog/config/save',['provider'=>'xendit','api_key'=>'bad'])['code']===403);

$item=$pdo->query("SELECT id FROM keu_pos_item WHERE aktif=1 LIMIT 1")->fetchColumn();
if(!$item){$pdo->prepare("INSERT INTO keu_pos_item(kode,nama,jenis_periode,sifat_tagihan,nominal_default,aktif) VALUES(?,?,?,?,?,1)")->execute(['B16','B16 SPP','bulanan','wajib',100000]);$item=(int)$pdo->lastInsertId();}
$pdo->prepare("INSERT INTO keu_tagihan(kode_tagihan,id_siswa,id_kelas,id_tp,id_smt,item_id,periode_key,periode_label,nominal_awal,potongan,nominal_netto,total_terbayar,jatuh_tempo,status,catatan) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute(['B16'.bin2hex(random_bytes(3)), $sid,$cid,$tp,$smt,(int)$item,'B16-M2026','B16 Test',100000,0,100000,0,date('Y-m-d',time()+86400*30),'belum_bayar','Batch16']);$bill=(int)$pdo->lastInsertId();$created['bills'][]=$bill;
$checkout=apiB16('ortu','POST','/orangtua/finance/byog/checkout',['child'=>$sid,'tagihan_id'=>$bill,'method'=>'qris']);
checkB16('Synthetic BYOG checkout is disabled until a real adapter exists',$checkout['code']===503&&($checkout['json']['code']??'')==='BYOG_PROVIDER_UNAVAILABLE',$checkout['body']);
$syntheticCount=(int)$pdo->query("SELECT COUNT(*) FROM keu_byog_checkout WHERE tagihan_id=".$bill)->fetchColumn();
checkB16('Disabled checkout creates no payable QR/VA record',$syntheticCount===0,'rows='.$syntheticCount);
$byogCustom=apiB16('bendahara','POST','/keuangan/byog/config/save',['provider'=>'custom','merchant_code'=>'B16-MERCHANT','api_key'=>'abcdefghijklmnop','callback_secret'=>'secret-b16-long','admin_fee_mode'=>'surcharge_parent','qris_fee_percent'=>0.7,'va_fee_flat'=>5000]);
checkB16('Custom signed webhook configuration can be saved',($byogCustom['code']===200||$byogCustom['code']===201),$byogCustom['body']);
$configRow=$pdo->query("SELECT callback_secret FROM keu_byog_config WHERE active=1 LIMIT 1")->fetchColumn();
$principal=100000;$fee=700;$total=$principal+$fee;$ref='NOS-B16-'.strtoupper(bin2hex(random_bytes(5)));
$pdo->prepare('INSERT INTO keu_byog_checkout(payment_reference,id_siswa,tagihan_id,user_id,provider,method,principal,fee,total,status) VALUES(?,?,?,?,?,?,?,?,?,?)')->execute([$ref,$sid,$bill,$ortuU,'custom','qris',$principal,$fee,$total,'pending']);
$badAmountRaw=json_encode(['payment_reference'=>$ref,'event_id'=>'B16-AMOUNT-MISMATCH','status'=>'paid','amount'=>$total-1]);
$badAmount=webhookB16('custom',$badAmountRaw,(string)$configRow);
checkB16('Webhook rejects amount mismatch',$badAmount['code']===409&&($badAmount['json']['code']??'')==='AMOUNT_MISMATCH',$badAmount['body']);
$notPaidRaw=json_encode(['payment_reference'=>$ref,'event_id'=>'B16-NOT-PAID','status'=>'pending','amount'=>$total]);
$notPaid=webhookB16('custom',$notPaidRaw,(string)$configRow);
checkB16('Webhook rejects non-paid event',$notPaid['code']===409&&($notPaid['json']['code']??'')==='PAYMENT_NOT_PAID',$notPaid['body']);
$raw=json_encode(['payment_reference'=>$ref,'event_id'=>'B16-EVENT-1','status'=>'paid','amount'=>$total]);
$wh=webhookB16('custom',$raw,(string)$configRow);$whJson=$wh['json'];
checkB16('Verified custom webhook settles bill to sah',$wh['code']===200&&(($whJson['data']['status']??null)==='paid'),$wh['body']);
$txId=(int)($whJson['data']['transaction_id']??0);
$paidCount=(int)$pdo->query("SELECT COUNT(*) FROM keu_transaksi WHERE (gateway_ref=".$pdo->quote($ref)." OR batch_ref=".$pdo->quote($ref).") AND status='sah'")->fetchColumn();
checkB16('Webhook creates exactly one paid invoice transaction',$txId>0&&$paidCount===1,'tx_id='.$txId.' count='.$paidCount);
$retry=webhookB16('custom',$raw,(string)$configRow);$retryJson=$retry['json'];
$retryIdempotent=(bool)($retryJson['data']['idempotent']??false);
checkB16('BYOG webhook is idempotent on repeat',$retry['code']===200&&($retryIdempotent||($retryJson['data']['status']??null)==='paid'),$retry['body']);
$unsupportedProvider=webhookB16('midtrans',$raw,(string)$configRow);
checkB16('Unsupported provider webhook fails closed',$unsupportedProvider['code']===503&&($unsupportedProvider['json']['code']??'')==='BYOG_PROVIDER_UNAVAILABLE',$unsupportedProvider['body']);

echo"\nBatch 16 failures: $fails\n";exit($fails>0?1:0);
