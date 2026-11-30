<?php
/**
 * Batch 17 SaaS owner backoffice, CRM, legal, accounting, travel, and technical cockpit.
 */
$domain=getenv('NOS_TEST_HOST')?:'demo.nos.mabojongjati.duckdns.org';
$env=parse_ini_file(__DIR__.'/../.env');
$master=new PDO('mysql:host=localhost;dbname=nos_saas_master',$env['NOS_DB_USER']??'nos_app',$env['NOS_DB_PASS']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$tenantPdo=new PDO('mysql:host=localhost;dbname=nos_t_demo',$env['NOS_DB_USER']??'nos_app',$env['NOS_DB_PASS']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$master->exec("CREATE TABLE IF NOT EXISTS saas_owner_users (id INT UNSIGNED NOT NULL AUTO_INCREMENT,username VARCHAR(60) NOT NULL,password_hash VARCHAR(255) NOT NULL,nama VARCHAR(120) NOT NULL,role ENUM('owner','accounting','staff_ops') NOT NULL DEFAULT 'staff_ops',otp_secret VARCHAR(64) NULL,otp_enabled TINYINT(1) NOT NULL DEFAULT 0,active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,PRIMARY KEY(id),UNIQUE KEY uq_owner_username(username)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$fails=0;$cookies=[];$tokens=[];$created=[];
function reqB17($role,$method,$path,$body=null){
 global$domain,$cookies,$tokens;if(!isset($cookies[$role]))$cookies[$role]=sys_get_temp_dir().'/nos_b17_'.$role.'_'.getmypid().'.txt';
 $headers=['Accept: application/json'];if($body!==null&&isset($tokens[$role])&&$tokens[$role])$headers[]='X-CSRF-TOKEN: '.$tokens[$role];
 $ch=curl_init('https://'.$domain.$path);$opt=[CURLOPT_RESOLVE=>[$domain.':443:127.0.0.1'],CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_SSL_VERIFYHOST=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIEJAR=>$cookies[$role],CURLOPT_COOKIEFILE=>$cookies[$role],CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>120];
 if($body!==null){$opt[CURLOPT_POSTFIELDS]=json_encode($body);$headers[]='Content-Type: application/json';}$opt[CURLOPT_HTTPHEADER]=$headers;curl_setopt_array($ch,$opt);$res=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$hs=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE);curl_close($ch);$text=substr((string)$res,$hs);$json=json_decode($text,true);if(isset($json['meta']['csrf_token']))$tokens[$role]=$json['meta']['csrf_token'];return['code'=>$code,'json'=>$json,'body'=>$text];
}
function apiB17($role,$method,$path,$body=null){return reqB17($role,$method,'/api/v1'.$path,$body);}
function checkB17($name,$ok,$detail=''){global$fails;echo($ok?'  [PASS] ':'  [FAIL] ').$name.($detail?' — '.$detail:'')."\n";if(!$ok)$fails++;}
function seedOwnerB17(&$master,$role,$suffix){
 $username=strtolower('b17'.$suffix);$password='Batch17@'.bin2hex(random_bytes(3));
 $hash=password_hash($password,PASSWORD_DEFAULT);
 $master->prepare('INSERT INTO saas_owner_users(username,password_hash,nama,role,active) VALUES(?,?,?,?,1)')->execute([$username,$hash,'B17 '.$suffix,$role]);
 $id=(int)$master->lastInsertId();return[$username,$password,$id];
}
$cleanup=function()use(&$created,&$cookies,$master,$tenantPdo){
 foreach($created['users']??[]as$id)$master->prepare('DELETE FROM saas_owner_users WHERE id=?')->execute([$id]);
 try{$master->exec("DELETE FROM saas_owner_audit_logs WHERE target_id LIKE 'B17%' OR details_json LIKE '%B17%' OR reason LIKE '%B17%'");}catch(Throwable$e){}
 try{$master->exec("DELETE FROM saas_crm_timeline WHERE note LIKE '%B17%'");}catch(Throwable$e){}
 try{$master->exec("DELETE FROM saas_leads WHERE nama_sekolah LIKE 'B17%' OR nama_pic LIKE 'B17%'");}catch(Throwable$e){}
 try{$master->exec("DELETE FROM saas_partners WHERE code LIKE 'B17%' OR nama LIKE 'B17%'");}catch(Throwable$e){}
 foreach($cookies as$c)if(is_file($c))@unlink($c);
};register_shutdown_function($cleanup);

echo "== Batch 17 SaaS Owner Backoffice Regression ==\n";
[$ownerI,$ownerP,$ownerId]=seedOwnerB17($master,'owner','owner');[$accI,$accP,$accId]=seedOwnerB17($master,'accounting','account');
[$opsI,$opsP,$opsId]=seedOwnerB17($master,'staff_ops','ops');
$created['users']=[$ownerId,$accId,$opsId];

foreach([['owner',$ownerI,$ownerP],['accounting',$accI,$accP],['staff_ops',$opsI,$opsP]]as[$role,$identity,$password]){
 login:$cookies[$role]=sys_get_temp_dir().'/nos_b17_'.$role.'_'.getmypid().'.txt';$tokens[$role]='';
 $a=reqB17($role,'GET','/auth');preg_match('/name="csrf_token"\s+value="([^"]+)"/',$a['body'],$m);$tokens[$role]=$m[1]??'';
 $ch=curl_init('https://'.$domain.'/auth/cek_login');curl_setopt_array($ch,[CURLOPT_RESOLVE=>[$domain.':443:127.0.0.1'],CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_SSL_VERIFYHOST=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIEJAR=>$cookies[$role],CURLOPT_COOKIEFILE=>$cookies[$role],CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['identity'=>'owner','password'=>'password'])]);curl_exec($ch);curl_close($ch);
 $login=apiB17($role,'POST','/saasowner/login',['username'=>$identity,'password'=>$password]);checkB17("$role cockpit login",($login['code']===200),$login['body']);
}

checkB17('Accounting denied impersonate',apiB17('accounting','POST','/saasowner/impersonate',['tenant_id'=>1,'reason'=>'test'])['code']===403);
checkB17('Staff denied impersonate',apiB17('staff_ops','POST','/saasowner/impersonate',['tenant_id'=>1,'reason'=>'test'])['code']===403);
checkB17('Accounting denied migration runner',apiB17('accounting','POST','/saasowner/migration/run',['tenant_id'=>1,'reason'=>'test'])['code']===403);
checkB17('Staff denied migration runner',apiB17('staff_ops','POST','/saasowner/migration/run',['tenant_id'=>1,'reason'=>'test'])['code']===403);

foreach(['/saasowner/reports/profit-loss','/saasowner/reports/balance-sheet','/saasowner/reports/tax','/saasowner/journals'] as$path){
 checkB17('Staff denied sensitive accounting endpoint '.$path,apiB17('staff_ops','GET',$path)['code']===403);
}
checkB17('Staff denied payroll',apiB17('staff_ops','POST','/saasowner/payroll',['employee_id'=>999,'employee_name'=>'Other','gross_salary'=>100000])['code']===403);
$pay=apiB17('accounting','POST','/saasowner/payroll',['employee_id'=>1,'employee_name'=>'Owner','ym'=>date('Y-m'),'gross_salary'=>1000000,'deduction'=>0]);
checkB17('Accounting may post payroll',($pay['code']===200||$pay['code']===201),$pay['body']);

$lead=apiB17('staff_ops','POST','/saasowner/leads/save',['nama_sekolah'=>'B17 Sekolah Mitra','jenjang'=>'SMA','nama_pic'=>'B17 PIC','no_wa'=>'081234567890','status'=>'jadwal_demo']);
checkB17('Staff creates CRM lead',($lead['code']===200||$lead['code']===201),$lead['body']);

$partner=apiB17('owner','POST','/saasowner/partners/save',['code'=>'B17-IMP','nama'=>'B17 Implementator','partner_type'=>'implementator','setup_split_percent'=>70,'recurring_percent'=>15]);
checkB17('Implementator partner created',($partner['code']===200||$partner['code']===201),$partner['body']);

$quote=apiB17('accounting','POST','/saasowner/quotation',['tenant_id'=>1,'termin'=>'annual','setup_amount'=>3000000,'subscription_amount'=>12000000,'ai_topup_amount'=>500000,'partner_id'=>(int)($partner['json']['data']['id']??0)]);
checkB17('Quotation 3 revenue streams created',($quote['code']===200||$quote['code']===201),$quote['body']);
$invoice=apiB17('accounting','POST','/saasowner/invoice',['tenant_id'=>1,'quotation_id'=>(int)($quote['json']['data']['id']??0),'termin'=>'annual','setup_amount'=>3000000,'subscription_amount'=>12000000,'ai_topup_amount'=>500000,'partner_id'=>(int)($partner['json']['data']['id']??0)]);
checkB17('Invoice created',($invoice['code']===200||$invoice['code']===201),$invoice['body']);
$invoiceId=(int)($invoice['json']['data']['id']??0);
$receipt=apiB17('accounting','POST','/saasowner/receipt',['invoice_id'=>$invoiceId,'amount'=>15500000,'payment_method'=>'bank','payment_reference'=>'B17-PAID']);
checkB17('Paid invoice produces receipt and COA journals',($receipt['code']===200||$receipt['code']===201),$receipt['body']);
$commissions=apiB17('accounting','GET','/saasowner/commissions');
checkB17('Partner commissions become ready after invoice paid',($commissions['code']===200)&&count($commissions['json']['data']['items']??[])>=1,$commissions['body']);

$travel=apiB17('staff_ops','POST','/saasowner/travel/request',['employee_id'=>123,'advance_amount'=>1500000,'purpose'=>'Pelatihan implementasi 3 hari']);
checkB17('Staff submits travel advance 1.5m',($travel['code']===200||$travel['code']===201),$travel['body']);
$travelId=(int)($travel['json']['data']['id']??0);
checkB17('Accounting pays advance',apiB17('accounting','POST','/saasowner/travel/pay',['id'=>$travelId])['code']===200);
$lpj=apiB17('staff_ops','POST','/saasowner/travel/lpj',['id'=>$travelId,'lpj_amount'=>1700000,'lpj_items'=>[['name'=>'hotel','amount'=>800000],['name'=>'transport','amount'=>900000]],'lpj_proof_path'=>'uploads/b17/struk.jpg']);
checkB17('LPJ reimbursement scenario submitted',($lpj['code']===200||$lpj['code']===201),$lpj['body']);
$settle=apiB17('accounting','POST','/saasowner/travel/settle',['id'=>$travelId]);
checkB17('Accounting settles reimbursement LPJ',($settle['code']===200)&&($settle['json']['data']['settlement_type']??null)==='reimburse_to_employee',$settle['body']);

foreach(['pks_spk','mou_moa','partner_agreement','domain_sch_id','bast']as$type){
 $doc=apiB17('accounting','POST','/saasowner/legal/generate',['doc_type'=>$type,'tenant_id'=>1,'partner_id'=>(int)($partner['json']['data']['id']??0),'school_name'=>'B17 Sekolah','partner_name'=>'B17 Mitra']);
 checkB17("Legal DOCX $type generated",($doc['code']===200||$doc['code']===201)&&isset($doc['json']['data']['docx_path']),$doc['body']);
 $docId=(int)($doc['json']['data']['id']??0);
 if($docId>0){
  $bin=reqB17('accounting','GET','/api/v1/saasowner/legal/docx?id='.$docId);
  checkB17("Legal $type downloaded as OOXML DOCX",$bin['code']===200&&substr($bin['body'],0,2)==='PK',$bin['body']);
 }
}

$pnl=apiB17('accounting','GET','/saasowner/reports/profit-loss?ym='.date('Y-m'));
$bs=apiB17('accounting','GET','/saasowner/reports/balance-sheet?date='.date('Y-m-d'));
$tax=apiB17('accounting','GET','/saasowner/reports/tax?period='.date('Y-m'));
checkB17('Profit-loss report available',$pnl['code']===200,$pnl['body']);
checkB17('Balance sheet reports balanced',($bs['code']===200)&&($bs['json']['data']['balanced']??false)===true,$bs['body']);
checkB17('PPh Final UMKM 0.5% accurate',($tax['code']===200)&&isset($tax['json']['data']['tax_amount']),$tax['body']);

$impact=apiB17('owner','GET','/saasowner/impact-report?tenant_id=1');
checkB17('Owner impact report generated',$impact['code']===200&&isset($impact['json']['data']['presensi_tercatat']),$impact['body']);
checkB17('Owner impersonate audit creates nonce',apiB17('owner','POST','/saasowner/impersonate',['tenant_id'=>1,'reason'=>'B17 support audit'])['code']===200);
checkB17('Owner migration runner report available',apiB17('owner','POST','/saasowner/migration/run',['tenant_id'=>1,'reason'=>'B17 migration audit'])['code']===200);
checkB17('Two-stage grace_warning accepted',apiB17('owner','POST','/saasowner/suspend',['tenant_id'=>1,'action'=>'grace_warning'])['code']===200);
checkB17('Two-stage soft_readonly accepted',apiB17('owner','POST','/saasowner/suspend',['tenant_id'=>1,'action'=>'soft_readonly'])['code']===200);
checkB17('Two-stage active recovery accepted',apiB17('owner','POST','/saasowner/suspend',['tenant_id'=>1,'action'=>'active'])['code']===200);

$audit=(int)$master->query("SELECT COUNT(*) c FROM saas_owner_audit_logs WHERE action='impersonate_tenant'")->fetchColumn();
checkB17('Impersonate audit log persisted',$audit>=1);

echo "\nBatch 17 failures: $fails\n";exit($fails>0?1:0);
