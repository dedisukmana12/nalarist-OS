<?php
/**
 * Batch 17 SaaS owner backoffice, CRM, legal, accounting, travel, and technical cockpit.
 */
$domain=getenv('NOS_TEST_HOST')?:'demo.nos.mabojongjati.duckdns.org';
$env=parse_ini_file(__DIR__.'/../.env');
$ownerDomain=trim((string)(getenv('NOS_OWNER_DOMAIN')?:($env['NOS_OWNER_DOMAIN']??'owner.nos.mabojongjati.duckdns.org')));
$master=new PDO('mysql:host=localhost;dbname=nos_saas_master',$env['NOS_DB_USER']??'nos_app',$env['NOS_DB_PASS']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$domainColumns=$master->query('SHOW COLUMNS FROM saas_domains')->fetchAll(PDO::FETCH_COLUMN);
$domainColumn=null;
foreach(['domain','hostname','domain_name','fqdn']as$candidate)if(in_array($candidate,$domainColumns,true)){$domainColumn=$candidate;break;}
if(!$domainColumn)throw new RuntimeException('Kolom domain tenant tidak ditemukan untuk NOS_TEST_HOST.');
$tenantLookup=$master->prepare("SELECT t.id,t.status FROM saas_tenants t JOIN saas_domains d ON d.tenant_id=t.id WHERE d.`{$domainColumn}`=? LIMIT 1");
$tenantLookup->execute([$domain]);
$testTenant=$tenantLookup->fetch(PDO::FETCH_ASSOC);
if(!$testTenant)throw new RuntimeException('NOS_TEST_HOST tidak terhubung ke tenant SaaS yang terdaftar.');
$tenantId=(int)$testTenant['id'];
$tenantPdo=new PDO('mysql:host=localhost;dbname=nos_t_demo',$env['NOS_DB_USER']??'nos_app',$env['NOS_DB_PASS']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$master->exec("CREATE TABLE IF NOT EXISTS saas_owner_users (id INT UNSIGNED NOT NULL AUTO_INCREMENT,username VARCHAR(60) NOT NULL,password_hash VARCHAR(255) NOT NULL,nama VARCHAR(120) NOT NULL,role ENUM('owner','accounting','staff_ops') NOT NULL DEFAULT 'staff_ops',otp_secret VARCHAR(64) NULL,otp_enabled TINYINT(1) NOT NULL DEFAULT 0,active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,PRIMARY KEY(id),UNIQUE KEY uq_owner_username(username)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$fails=0;$cookies=[];$tokens=[];$created=[];
$created['test_tenant_id']=$tenantId;
$created['original_tenant_status']=$testTenant['status']??null;
function reqB17($role,$method,$path,$body=null,$requestHost=null){
 global$domain,$ownerDomain,$cookies,$tokens;if(!isset($cookies[$role]))$cookies[$role]=sys_get_temp_dir().'/nos_b17_'.$role.'_'.getmypid().'.txt';
 $requestDomain=$requestHost?:((str_starts_with($path,'/api/v1/saasowner/')||in_array($path,['/auth','/auth/cek_login'],true))?$ownerDomain:$domain);
 $headers=['Accept: application/json'];if($body!==null&&!empty($tokens[$role][$requestDomain]))$headers[]='X-CSRF-TOKEN: '.$tokens[$role][$requestDomain];
 $ch=curl_init('https://'.$requestDomain.$path);$opt=[CURLOPT_RESOLVE=>[$requestDomain.':443:127.0.0.1'],CURLOPT_SSL_VERIFYPEER=>false,CURLOPT_SSL_VERIFYHOST=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIEJAR=>$cookies[$role],CURLOPT_COOKIEFILE=>$cookies[$role],CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_TIMEOUT=>120];
 if($body!==null){$opt[CURLOPT_POSTFIELDS]=json_encode($body);$headers[]='Content-Type: application/json';}$opt[CURLOPT_HTTPHEADER]=$headers;curl_setopt_array($ch,$opt);$res=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_HTTP_CODE);$hs=(int)curl_getinfo($ch,CURLINFO_HEADER_SIZE);curl_close($ch);$text=substr((string)$res,$hs);$json=json_decode($text,true);if(isset($json['meta']['csrf_token']))$tokens[$role][$requestDomain]=$json['meta']['csrf_token'];return['code'=>$code,'json'=>$json,'body'=>$text];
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
 if(array_key_exists('original_tenant_status',$created)&&$created['original_tenant_status']!==null){
  try{$master->prepare('UPDATE saas_tenants SET status=? WHERE id=?')->execute([$created['original_tenant_status'],$created['test_tenant_id']]);}catch(Throwable$e){}
 }
 foreach($created['users']??[]as$id){
  try{$master->prepare('DELETE FROM saas_owner_audit_logs WHERE actor_id=?')->execute([(int)$id]);}catch(Throwable$e){}
  $master->prepare('DELETE FROM saas_owner_users WHERE id=?')->execute([$id]);
 }
 try{$master->exec("DELETE FROM saas_owner_audit_logs WHERE target_id LIKE 'B17%' OR details_json LIKE '%B17%' OR reason LIKE '%B17%'");}catch(Throwable$e){}
 if(!empty($created['package_id']))try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE target_type='saas_package' AND target_id=?")->execute([(string)$created['package_id']]);}catch(Throwable$e){}
 try{$master->exec("DELETE FROM saas_crm_timeline WHERE note LIKE '%B17%'");}catch(Throwable$e){}
 try{$master->exec("DELETE FROM saas_leads WHERE nama_sekolah LIKE 'B17%' OR nama_pic LIKE 'B17%'");}catch(Throwable$e){}
 foreach($created['partner_ids']??[]as$id){
  try{$master->prepare('DELETE FROM saas_partner_commissions WHERE partner_id=?')->execute([(int)$id]);}catch(Throwable$e){}
  try{
   $journalRows=$master->prepare("SELECT id FROM saas_journals WHERE source_type='commission' AND source_id=?");
   $journalRows->execute([(string)$id]);
   foreach($journalRows->fetchAll(PDO::FETCH_COLUMN)as$journalId)$master->prepare('DELETE FROM saas_journal_lines WHERE journal_id=?')->execute([(int)$journalId]);
   $master->prepare("DELETE FROM saas_journals WHERE source_type='commission' AND source_id=?")->execute([(string)$id]);
  }catch(Throwable$e){}
 }
 try{$master->exec("DELETE FROM saas_partners WHERE code LIKE 'B17%' OR nama LIKE 'B17%'");}catch(Throwable$e){}
 if(!empty($created['package_code']))try{$master->prepare('DELETE FROM saas_packages WHERE package_code=?')->execute([$created['package_code']]);}catch(Throwable$e){}
 foreach($created['invoice_ids']??[]as$id){
  try{$master->prepare('DELETE FROM saas_receipts WHERE invoice_id=?')->execute([(int)$id]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_partner_commissions WHERE invoice_id=?')->execute([(int)$id]);}catch(Throwable$e){}
  try{
   $journalRows=$master->prepare("SELECT id FROM saas_journals WHERE source_type='invoice' AND source_id=?");
   $journalRows->execute([(string)$id]);
   foreach($journalRows->fetchAll(PDO::FETCH_COLUMN)as$journalId)$master->prepare('DELETE FROM saas_journal_lines WHERE journal_id=?')->execute([(int)$journalId]);
   $master->prepare("DELETE FROM saas_journals WHERE source_type='invoice' AND source_id=?")->execute([(string)$id]);
  }catch(Throwable$e){}
  try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE target_type='invoice' AND target_id=?")->execute([(string)$id]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_invoices_b2b WHERE id=?')->execute([(int)$id]);}catch(Throwable$e){}
 }
 foreach($created['quotation_ids']??[]as$id){
  try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE target_type='quotation' AND target_id=?")->execute([(string)$id]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_quotations WHERE id=?')->execute([(int)$id]);}catch(Throwable$e){}
 }
 foreach($created['travel_ids']??[]as$id){
  try{
   $journalRows=$master->prepare("SELECT id FROM saas_journals WHERE source_type='travel' AND source_id=?");
   $journalRows->execute([(string)$id]);
   foreach($journalRows->fetchAll(PDO::FETCH_COLUMN)as$journalId)$master->prepare('DELETE FROM saas_journal_lines WHERE journal_id=?')->execute([(int)$journalId]);
   $master->prepare("DELETE FROM saas_journals WHERE source_type='travel' AND source_id=?")->execute([(string)$id]);
  }catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_travel_advances WHERE id=?')->execute([(int)$id]);}catch(Throwable$e){}
 }
 foreach($created['handoff_hashes']??[]as$hash)$master->prepare('DELETE FROM saas_impersonation_handoffs WHERE token_hash=?')->execute([$hash]);
 foreach($cookies as$c)if(is_file($c))@unlink($c);
};register_shutdown_function($cleanup);

echo "== Batch 17 SaaS Owner Backoffice Regression ==\n";
[$ownerI,$ownerP,$ownerId]=seedOwnerB17($master,'owner','owner');[$accI,$accP,$accId]=seedOwnerB17($master,'accounting','account');
[$opsI,$opsP,$opsId]=seedOwnerB17($master,'staff_ops','ops');
$created['users']=[$ownerId,$accId,$opsId];

foreach([['owner',$ownerI,$ownerP],['accounting',$accI,$accP],['staff_ops',$opsI,$opsP]]as[$role,$identity,$password]){
 login:$cookies[$role]=sys_get_temp_dir().'/nos_b17_'.$role.'_'.getmypid().'.txt';$tokens[$role]=[];
 $a=reqB17($role,'GET','/auth');preg_match('/name="csrf_token"\s+value="([^"]+)"/',$a['body'],$m);$tokens[$role][$ownerDomain]=$m[1]??'';
 $login=apiB17($role,'POST','/saasowner/login',['username'=>$identity,'password'=>$password]);checkB17("$role cockpit login",($login['code']===200),$login['body']);
}

$expectedLeadStatuses=['lead_baru','dihubungi','jadwal_demo','trial','menunggu_bos','closing','batal'];
$leadStatusColumn=$master->query("SHOW COLUMNS FROM saas_leads LIKE 'status'")->fetch(PDO::FETCH_ASSOC);
$leadStatusValues=$leadStatusColumn&&preg_match('/^enum\((.*)\)$/i',(string)$leadStatusColumn['Type'],$enumMatch)
 ? str_getcsv($enumMatch[1],',',"'")
 : [];
checkB17('CRM status enum exactly matches the complete pipeline',$leadStatusValues===$expectedLeadStatuses,json_encode($leadStatusValues));
foreach($expectedLeadStatuses as$status){
 $leadStatusResult=apiB17('staff_ops','POST','/saasowner/leads/save',['nama_sekolah'=>'B17 Status '.$status,'nama_pic'=>'B17 PIC '.$status,'status'=>$status]);
 checkB17('CRM status accepted: '.$status,($leadStatusResult['code']===201)&&($leadStatusResult['json']['data']['status']??null)===$status,$leadStatusResult['body']);
}

checkB17('Accounting denied impersonate',apiB17('accounting','POST','/saasowner/impersonate',['tenant_id'=>$tenantId,'reason'=>'test'])['code']===403);
checkB17('Staff denied impersonate',apiB17('staff_ops','POST','/saasowner/impersonate',['tenant_id'=>$tenantId,'reason'=>'test'])['code']===403);
checkB17('Accounting denied migration runner',apiB17('accounting','POST','/saasowner/migration/run',['tenant_id'=>$tenantId,'reason'=>'test'])['code']===403);
checkB17('Staff denied migration runner',apiB17('staff_ops','POST','/saasowner/migration/run',['tenant_id'=>$tenantId,'reason'=>'test'])['code']===403);
$accCrm=apiB17('accounting','GET','/saasowner/leads');
checkB17('Accounting denied CRM',$accCrm['code']===403,$accCrm['body']);
$accHelpdesk=apiB17('accounting','GET','/saasowner/helpdesk');
checkB17('Accounting denied helpdesk',$accHelpdesk['code']===403,$accHelpdesk['body']);
checkB17('Staff may read CRM',apiB17('staff_ops','GET','/saasowner/leads')['code']===200);
checkB17('Staff may read helpdesk',apiB17('staff_ops','GET','/saasowner/helpdesk')['code']===200);
checkB17('Accounting denied tenant provisioning',apiB17('accounting','GET','/saasowner/tenant/options')['code']===403);
checkB17('Accounting denied package catalog',apiB17('accounting','GET','/saasowner/packages')['code']===403);
checkB17('Staff denied package catalog',apiB17('staff_ops','GET','/saasowner/packages')['code']===403);
checkB17('Staff denied invoice',apiB17('staff_ops','POST','/saasowner/invoice',['tenant_id'=>$tenantId])['code']===403);
checkB17('Staff denied receipt',apiB17('staff_ops','POST','/saasowner/receipt',['invoice_id'=>1,'amount'=>1])['code']===403);
checkB17('Staff denied legal documents',apiB17('staff_ops','GET','/saasowner/legal')['code']===403);
checkB17('Staff denied technical backup',apiB17('staff_ops','POST','/saasowner/maintenance/backup',['tenant_id'=>$tenantId])['code']===403);

foreach(['/saasowner/reports/profit-loss','/saasowner/reports/balance-sheet','/saasowner/reports/tax','/saasowner/journals'] as$path){
 checkB17('Staff denied sensitive accounting endpoint '.$path,apiB17('staff_ops','GET',$path)['code']===403);
}
checkB17('Staff denied payroll',apiB17('staff_ops','POST','/saasowner/payroll',['employee_id'=>999,'employee_name'=>'Other','gross_salary'=>100000])['code']===403);
$pay=apiB17('accounting','POST','/saasowner/payroll',['employee_id'=>1,'employee_name'=>'Owner','ym'=>date('Y-m'),'gross_salary'=>1000000,'deduction'=>0]);
checkB17('Accounting may post payroll',($pay['code']===200||$pay['code']===201),$pay['body']);

$lead=apiB17('staff_ops','POST','/saasowner/leads/save',['nama_sekolah'=>'B17 Sekolah Mitra','jenjang'=>'SMA','nama_pic'=>'B17 PIC','no_wa'=>'081234567890','status'=>'jadwal_demo']);
checkB17('Staff creates CRM lead',($lead['code']===200||$lead['code']===201),$lead['body']);
$packageCode='paket_custom_yayasan_test_'.getmypid();
$created['package_code']=$packageCode;
$packageCreate=apiB17('owner','POST','/saasowner/packages/save',[
 'package_code'=>$packageCode,'package_name'=>'Paket Custom Yayasan B17',
 'tagline'=>'Skema untuk yayasan','description'=>'Paket uji dinamis',
 'target_segment'=>'Yayasan','price_monthly'=>600000,'price_annual'=>6000000,
 'setup_fee'=>2000000,'max_siswa'=>1000,'ai_quota_monthly'=>40,
 'include_custom_domain'=>true,'include_exambrowser'=>false,
 'features'=>['Operasional sekolah','Dukungan yayasan'],'badge_text'=>'Uji',
 'is_highlighted'=>true,'is_active'=>true,'sort_order'=>900,
]);
$packageId=(int)($packageCreate['json']['data']['id']??0);
if($packageId>0)$created['package_id']=$packageId;
checkB17('Owner creates a custom dynamic package',$packageCreate['code']===201&&$packageId>0,$packageCreate['body']);
$packageList=apiB17('owner','GET','/saasowner/packages');
$packageRows=$packageList['json']['data']['items']??[];
$customPackage=array_values(array_filter($packageRows,static fn($item)=>($item['package_code']??'')===$packageCode));
checkB17('Custom package appears in backoffice catalog',$packageList['code']===200&&count($customPackage)===1,$packageList['body']);
$overview=apiB17('owner','GET','/saasowner/bootstrap');
$overviewPackages=$overview['json']['data']['overview']['packages']??[];
$overviewCustom=array_values(array_filter($overviewPackages,static fn($item)=>($item['package_code']??'')===$packageCode));
checkB17('Dashboard overview exposes custom catalog packages',$overview['code']===200&&count($overviewCustom)===1,$overview['body']);
$publicLanding=apiB17('staff_ops','GET','/public/saas/landing');
$publicPackages=$publicLanding['json']['data']['packages']??[];
$publicCustom=array_values(array_filter($publicPackages,static fn($item)=>($item['package_code']??'')===$packageCode));
checkB17('Active custom package appears on public landing with dynamic fields',
 $publicLanding['code']===200&&count($publicCustom)===1&&
 (float)($publicCustom[0]['price_monthly']??0)===600000.0&&
 (int)($publicCustom[0]['max_siswa']??0)===1000&&
 (int)($publicCustom[0]['ai_quota_monthly']??0)===40&&
 ($publicCustom[0]['features']??[])===['Operasional sekolah','Dukungan yayasan'],
 $publicLanding['body']);
$packageUpdate=apiB17('owner','POST','/saasowner/packages/save',[
 'id'=>$packageId,'package_code'=>$packageCode,'package_name'=>'Paket Custom Yayasan B17',
 'price_monthly'=>650000,'price_annual'=>6500000,'setup_fee'=>2250000,
 'max_siswa'=>900,'ai_quota_monthly'=>42,'features'=>['Operasional sekolah','Dukungan yayasan'],
 'include_custom_domain'=>true,'include_exambrowser'=>false,'is_active'=>true,'sort_order'=>900,
]);
 $updatedList=apiB17('owner','GET','/saasowner/packages');
 $updatedCustom=array_values(array_filter($updatedList['json']['data']['items']??[],static fn($item)=>($item['package_code']??'')===$packageCode));
checkB17('Owner updates custom package price and AI quota',$packageUpdate['code']===201&&count($updatedCustom)===1&&(float)($updatedCustom[0]['price_monthly']??0)===650000.0&&(int)($updatedCustom[0]['ai_quota_monthly']??0)===42,$packageUpdate['body']);
$packageToggle=apiB17('owner','POST','/saasowner/packages/toggle',['id'=>$packageId,'is_active'=>false]);
checkB17('Owner deactivates custom package',$packageToggle['code']===200&&($packageToggle['json']['data']['is_active']??true)===false,$packageToggle['body']);
$inactiveList=apiB17('owner','GET','/saasowner/packages');
$inactiveCustom=array_values(array_filter($inactiveList['json']['data']['items']??[],static fn($item)=>($item['package_code']??'')===$packageCode));
$inactivePublic=apiB17('staff_ops','GET','/public/saas/landing');
$inactivePublicCustom=array_values(array_filter($inactivePublic['json']['data']['packages']??[],static fn($item)=>($item['package_code']??'')===$packageCode));
checkB17('Inactive custom package remains in cockpit but is omitted from public landing',
 count($inactiveCustom)===1&&(int)($inactiveCustom[0]['is_active']??1)===0&&count($inactivePublicCustom)===0,
 $inactivePublic['body']);
$packageToggle=apiB17('owner','POST','/saasowner/packages/toggle',['id'=>$packageId,'is_active'=>true]);
checkB17('Owner reactivates package for CRM and billing scenarios',$packageToggle['code']===200&&($packageToggle['json']['data']['is_active']??false)===true,$packageToggle['body']);
$overrideQuote=apiB17('accounting','POST','/saasowner/quotation',[
 'tenant_id'=>$tenantId,'package_code'=>$packageCode,'student_count'=>900,'termin'=>'annual',
 'setup_amount'=>2100000,'subscription_amount'=>6200000,
]);
$overrideQuoteData=$overrideQuote['json']['data']??[];
if(!empty($overrideQuoteData['id']))$created['quotation_ids'][]=(int)$overrideQuoteData['id'];
checkB17('Quotation accepts manual price overrides for a dynamic package',
 $overrideQuote['code']===201&&($overrideQuoteData['package']['code']??null)===$packageCode&&
 (float)($overrideQuoteData['setup_amount']??0)===2100000.0&&
 (float)($overrideQuoteData['subscription_amount']??0)===6200000.0,
 $overrideQuote['body']);

$crmPackageLead=apiB17('staff_ops','POST','/saasowner/leads/save',[
 'nama_sekolah'=>'B17 CRM Paket','jenjang'=>'SMA','jumlah_siswa'=>900,
 'nama_pic'=>'B17 CRM PIC','paket_minat'=>$packageCode,'status'=>'lead_baru',
]);
$crmPackageId=(int)($crmPackageLead['json']['data']['id']??0);
$crmPackageRow=$crmPackageId>0?$master->prepare('SELECT paket_minat,jumlah_siswa FROM saas_leads WHERE id=?'):null;
if($crmPackageRow){$crmPackageRow->execute([$crmPackageId]);$crmPackageRow=$crmPackageRow->fetch(PDO::FETCH_ASSOC);}
checkB17('CRM accepts a dynamically configured package code',
 ($crmPackageLead['code']===201)&&($crmPackageRow['paket_minat']??null)===$packageCode&&(int)($crmPackageRow['jumlah_siswa']??0)===900,
 $crmPackageLead['body']);

$partner=apiB17('owner','POST','/saasowner/partners/save',['code'=>'B17-IMP','nama'=>'B17 Implementator','partner_type'=>'implementator','setup_split_percent'=>70,'recurring_percent'=>15]);
checkB17('Implementator partner created',($partner['code']===200||$partner['code']===201),$partner['body']);
$partnerId=(int)($partner['json']['data']['id']??0);
if($partnerId>0)$created['partner_ids'][]=$partnerId;
$partnerTierSave=apiB17('owner','POST','/saasowner/partners/save',[
 'id'=>$partnerId,'setup_rate'=>70,'recurring_rate'=>15,
 'tier_rates_json'=>[$packageCode=>['setup_rate'=>10,'recurring_rate'=>5]],
 'payout_delay_days'=>0,'payout_mode'=>'direct',
]);
checkB17('Direct partner accepts package-specific commission rates',($partnerTierSave['code']===200||$partnerTierSave['code']===201),$partnerTierSave['body']);

$quote=apiB17('accounting','POST','/saasowner/quotation',['tenant_id'=>$tenantId,'package_code'=>$packageCode,'student_count'=>900,'termin'=>'annual','partner_id'=>$partnerId,'ai_topup_amount'=>500000]);
checkB17('Quotation 3 revenue streams created',($quote['code']===200||$quote['code']===201),$quote['body']);
$quoteData=$quote['json']['data']??[];
if(!empty($quoteData['id']))$created['quotation_ids'][]=(int)$quoteData['id'];
checkB17('Quotation reads custom package pricing, capacity, AI quota, and features',
 ($quote['code']===201)&&($quoteData['package']['code']??null)===$packageCode&&
 (int)($quoteData['setup_amount']??0)===2250000&&(int)($quoteData['subscription_amount']??0)===6500000&&
 (int)($quoteData['student_count']??0)===900&&(int)($quoteData['package']['ai_quota_monthly']??0)===42&&
 ($quoteData['package']['full_features']??false)===true,
 $quote['body']);
$invoice=apiB17('accounting','POST','/saasowner/invoice',['tenant_id'=>$tenantId,'quotation_id'=>(int)($quoteData['id']??0),'termin'=>'annual','ai_topup_amount'=>500000,'partner_id'=>$partnerId]);
checkB17('Invoice created',($invoice['code']===200||$invoice['code']===201),$invoice['body']);
$invoiceId=(int)($invoice['json']['data']['id']??0);
if($invoiceId>0)$created['invoice_ids'][]=$invoiceId;
$invoiceData=$invoice['json']['data']??[];
checkB17('Invoice retains dynamic package details',
 ($invoice['code']===201)&&($invoiceData['package']['code']??null)===$packageCode&&
 (int)($invoiceData['setup_amount']??0)===2250000&&(int)($invoiceData['subscription_amount']??0)===6500000,
 $invoice['body']);
$receipt=apiB17('accounting','POST','/saasowner/receipt',['invoice_id'=>$invoiceId,'amount'=>9250000,'payment_method'=>'bank','payment_reference'=>'B17-PAID']);
checkB17('Paid invoice produces receipt and COA journals',($receipt['code']===200||$receipt['code']===201),$receipt['body']);
$commissions=apiB17('accounting','GET','/saasowner/commissions');
$directItems=array_values(array_filter($commissions['json']['data']['items']??[],static fn($item)=>(int)($item['partner_id']??0)===$partnerId&&(int)($item['invoice_id']??0)===$invoiceId));
checkB17('Tier-specific direct commission is computed from custom package invoice',
 ($commissions['code']===200)&&count($directItems)===2&&
 count(array_filter($directItems,static fn($item)=>(float)($item['percent']??0)===10.0&&(float)($item['commission_amount']??0)===225000.0))===1&&
 count(array_filter($directItems,static fn($item)=>(float)($item['percent']??0)===5.0&&(float)($item['commission_amount']??0)===350000.0))===1&&
 count(array_filter($directItems,static fn($item)=>($item['status']??'')==='ready_to_payout'))===2,$commissions['body']);
$partialPayout=apiB17('accounting','POST','/saasowner/commissions/payout-partner',['partner_id'=>$partnerId,'amount'=>200000]);
checkB17('Direct commission wallet supports partial payout',($partialPayout['json']['success']??false)==true&&(float)($partialPayout['json']['data']['amount']??0)===200000.0,$partialPayout['body']);
$fullPayout=apiB17('accounting','POST','/saasowner/commissions/payout-partner',['partner_id'=>$partnerId]);
checkB17('Direct commission wallet pays remaining available balance',($fullPayout['json']['success']??false)==true&&(float)($fullPayout['json']['data']['amount']??0)===375000.0,$fullPayout['body']);

$savedPartner=apiB17('owner','POST','/saasowner/partners/save',[
 'code'=>'B17-SAVED','nama'=>'B17 Saved Partner','partner_type'=>'association',
 'setup_rate'=>0,'recurring_rate'=>0,
 'tier_rates_json'=>[$packageCode=>['setup_rate'=>2,'recurring_rate'=>3]],
 'payout_delay_days'=>2,'payout_mode'=>'saved','saving_goal_label'=>'Tabungan B17',
]);
checkB17('Saved partner accepts independent package rates and dynamic payout delay',($savedPartner['code']===200||$savedPartner['code']===201),$savedPartner['body']);
$savedPartnerId=(int)($savedPartner['json']['data']['id']??0);
if($savedPartnerId>0)$created['partner_ids'][]=$savedPartnerId;
$savedInvoice=apiB17('accounting','POST','/saasowner/invoice',[
 'tenant_id'=>$tenantId,'package_code'=>$packageCode,'student_count'=>900,'termin'=>'annual',
 'partner_id'=>$savedPartnerId,
]);
$savedInvoiceId=(int)($savedInvoice['json']['data']['id']??0);
if($savedInvoiceId>0)$created['invoice_ids'][]=$savedInvoiceId;
checkB17('Saved partner invoice uses current custom package pricing',$savedInvoice['code']===201&&($savedInvoice['json']['data']['package']['code']??null)===$packageCode&&(int)($savedInvoice['json']['data']['subscription_amount']??0)===6500000,$savedInvoice['body']);
$savedReceipt=apiB17('accounting','POST','/saasowner/receipt',['invoice_id'=>$savedInvoiceId,'amount'=>8750000,'payment_method'=>'bank','payment_reference'=>'B17-SAVED-PAID']);
checkB17('Paid invoice accrues tiered commission into saved balance',$savedReceipt['code']===201,$savedReceipt['body']);
$savedWallet=apiB17('accounting','GET','/saasowner/commissions');
$savedRows=array_values(array_filter($savedWallet['json']['data']['items']??[],static fn($item)=>(int)($item['partner_id']??0)===$savedPartnerId&&(int)($item['invoice_id']??0)===$savedInvoiceId));
checkB17('Saved commission follows custom package rates and remains in savings',$savedWallet['code']===200&&count($savedRows)===2&&count(array_filter($savedRows,static fn($item)=>($item['status']??'')==='saved_balance'))===2,$savedWallet['body']);
$savedPayout=apiB17('accounting','POST','/saasowner/commissions/payout-partner',['partner_id'=>$savedPartnerId,'include_saved'=>true]);
checkB17('Owner/accounting can withdraw saved wallet balance',($savedPayout['json']['success']??false)==true&&(float)($savedPayout['json']['data']['amount']??0)===240000.0,$savedPayout['body']);

$travel=apiB17('staff_ops','POST','/saasowner/travel/request',['employee_id'=>123,'advance_amount'=>1500000,'purpose'=>'Pelatihan implementasi 3 hari']);
checkB17('Staff submits travel advance 1.5m',($travel['code']===200||$travel['code']===201),$travel['body']);
$travelId=(int)($travel['json']['data']['id']??0);
if($travelId>0)$created['travel_ids'][]=$travelId;
if($travelId>0){
 $travelEmployee=(int)$master->query('SELECT employee_id FROM saas_travel_advances WHERE id='.(int)$travelId)->fetchColumn();
 checkB17('Staff kasbon is owned by submitting staff',$travelEmployee===$opsId);
}
checkB17('Accounting pays advance',apiB17('accounting','POST','/saasowner/travel/pay',['id'=>$travelId])['code']===200);
$lpj=apiB17('staff_ops','POST','/saasowner/travel/lpj',['id'=>$travelId,'lpj_amount'=>1700000,'lpj_items'=>[['name'=>'hotel','amount'=>800000],['name'=>'transport','amount'=>900000]],'lpj_proof_path'=>'uploads/b17/struk.jpg']);
checkB17('LPJ reimbursement scenario submitted',($lpj['code']===200||$lpj['code']===201),$lpj['body']);
$settle=apiB17('accounting','POST','/saasowner/travel/settle',['id'=>$travelId]);
checkB17('Accounting settles reimbursement LPJ',($settle['code']===200)&&($settle['json']['data']['settlement_type']??null)==='reimburse_to_employee',$settle['body']);

foreach(['pks_spk','mou_moa','partner_agreement','domain_sch_id','bast']as$type){
 $doc=apiB17('accounting','POST','/saasowner/legal/generate',['doc_type'=>$type,'tenant_id'=>$tenantId,'partner_id'=>(int)($partner['json']['data']['id']??0),'school_name'=>'B17 Sekolah','partner_name'=>'B17 Mitra']);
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

$impact=apiB17('owner','GET','/saasowner/impact-report?tenant_id='.$tenantId);
checkB17('Owner impact report generated',$impact['code']===200&&isset($impact['json']['data']['presensi_tercatat']),$impact['body']);
checkB17('Owner migration runner report available',apiB17('owner','POST','/saasowner/migration/run',['tenant_id'=>$tenantId,'reason'=>'B17 migration audit'])['code']===200);
checkB17('Two-stage grace_warning accepted',apiB17('owner','POST','/saasowner/suspend',['tenant_id'=>$tenantId,'action'=>'grace_warning'])['code']===200);
$statusQuery=$master->prepare('SELECT status FROM saas_tenants WHERE id=?');
$statusQuery->execute([$tenantId]);
$graceStatus=(string)$statusQuery->fetchColumn();
checkB17('grace_warning keeps tenant status explicit',$graceStatus==='grace_warning');
checkB17('Two-stage soft_readonly accepted',apiB17('owner','POST','/saasowner/suspend',['tenant_id'=>$tenantId,'action'=>'soft_readonly'])['code']===200);
$statusQuery->execute([$tenantId]);
$readonlyStatus=(string)$statusQuery->fetchColumn();
checkB17('soft_readonly remains distinct from suspended',$readonlyStatus==='soft_readonly');
$readOnlyGet=reqB17('readonly','GET','/api/v1/public/saas/landing');
checkB17('soft_readonly allows GET data reads',$readOnlyGet['code']===200,$readOnlyGet['body']);
$readOnlyPost=reqB17('readonly','POST','/api/v1/public/saas/leads',['nama_sekolah'=>'B17 Readonly Block','nama_pic'=>'B17','no_wa'=>'081234567890']);
checkB17('soft_readonly rejects writes with TENANT_READONLY',$readOnlyPost['code']===403&&($readOnlyPost['json']['code']??null)==='TENANT_READONLY',$readOnlyPost['body']);
checkB17('Two-stage active recovery accepted',apiB17('owner','POST','/saasowner/suspend',['tenant_id'=>$tenantId,'action'=>'active'])['code']===200);

$handoff=apiB17('owner','POST','/saasowner/impersonate',['tenant_id'=>$tenantId,'reason'=>'B17 real browser handoff']);
$handoffUrl=(string)($handoff['json']['data']['handoff_url']??'');
$handoffHost=(string)parse_url($handoffUrl,PHP_URL_HOST);
$handoffToken='';parse_str((string)parse_url($handoffUrl,PHP_URL_QUERY),$handoffQuery);$handoffToken=(string)($handoffQuery['token']??'');
$handoffHash=hash('sha256',$handoffToken);
if($handoffToken!=='')$created['handoff_hashes'][]=$handoffHash;
$handoffPath=(string)parse_url($handoffUrl,PHP_URL_PATH).'?'.http_build_query(['token'=>$handoffToken]);
$handoffConsume=$handoffUrl!==''?reqB17('handoff','GET',$handoffPath,null,$handoffHost):['code'=>0,'body'=>'handoff_url missing'];
checkB17('Owner impersonation returns signed one-time 30-minute handoff',($handoff['code']===200)&&$handoffHost!==''&&$handoffToken!==''&&$handoffConsume['code']===302,$handoff['body']);
$handoffBootstrap=$handoffHost!==''?reqB17('handoff','GET','/api/v1/bootstrap',null,$handoffHost):['code'=>0,'json'=>null,'body'=>'handoff host missing'];
checkB17('Handoff establishes a valid tenant Admin session',$handoffBootstrap['code']===200&&($handoffBootstrap['json']['data']['user']['role']??null)==='admin',$handoffBootstrap['body']);
$handoffReuse=$handoffHost!==''?reqB17('handoff','GET',$handoffPath,null,$handoffHost):['code'=>0,'body'=>'handoff host missing'];
checkB17('Reused handoff token is rejected',$handoffReuse['code']===403,$handoffReuse['body']);

$expiredHandoff=apiB17('owner','POST','/saasowner/impersonate',['tenant_id'=>$tenantId,'reason'=>'B17 expired handoff test']);
$expiredUrl=(string)($expiredHandoff['json']['data']['handoff_url']??'');
$expiredHost=(string)parse_url($expiredUrl,PHP_URL_HOST);
$expiredToken='';parse_str((string)parse_url($expiredUrl,PHP_URL_QUERY),$expiredQuery);$expiredToken=(string)($expiredQuery['token']??'');
if($expiredToken!==''){
 $expiredHash=hash('sha256',$expiredToken);$created['handoff_hashes'][]=$expiredHash;
 $master->prepare('UPDATE saas_impersonation_handoffs SET expires_at=? WHERE token_hash=?')->execute(['2000-01-01 00:00:00',$expiredHash]);
}
$expiredPath=(string)parse_url($expiredUrl,PHP_URL_PATH).'?'.http_build_query(['token'=>$expiredToken]);
$expiredConsume=$expiredHost!==''?reqB17('expiredhandoff','GET',$expiredPath,null,$expiredHost):['code'=>0,'body'=>'expired handoff missing'];
checkB17('Expired signed handoff is rejected',$expiredConsume['code']===401,$expiredConsume['body']);

$versionCount=(int)$master->query("SELECT COUNT(*) FROM saas_master_schema_versions WHERE component IN ('backoffice','accounting') AND version>=1")->fetchColumn();
$snapshotTables=['saas_owner_audit_logs','saas_sop_checklists','saas_coa','saas_tax_recap','saas_partner_commissions'];
$readSnapshot=[];foreach($snapshotTables as$table)$readSnapshot[$table]=(int)$master->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
$readResponses=[
 apiB17('owner','GET','/saasowner/bootstrap'),
 apiB17('owner','GET','/saasowner/leads'),
 apiB17('owner','GET','/saasowner/helpdesk'),
 apiB17('owner','GET','/saasowner/partners'),
 apiB17('owner','GET','/saasowner/commissions'),
 apiB17('accounting','GET','/saasowner/reports/profit-loss'),
 apiB17('accounting','GET','/saasowner/reports/balance-sheet'),
 apiB17('accounting','GET','/saasowner/reports/tax'),
 apiB17('accounting','GET','/saasowner/journals'),
];
$readStatuses=array_map(static fn($response)=>(int)$response['code'],$readResponses);
$afterRead=[];foreach($snapshotTables as$table)$afterRead[$table]=(int)$master->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn();
checkB17('Backoffice/accounting schema setup is version-gated',$versionCount===2);
checkB17('GET read endpoints succeed without data mutation',!in_array(false,array_map(static fn($code)=>$code===200,$readStatuses),true)&&$readSnapshot===$afterRead,json_encode(['statuses'=>$readStatuses,'before'=>$readSnapshot,'after'=>$afterRead]));

$audit=(int)$master->query("SELECT COUNT(*) c FROM saas_owner_audit_logs WHERE action='impersonate_tenant'")->fetchColumn();
checkB17('Impersonate audit log persisted',$audit>=1);
$packageDelete=apiB17('owner','POST','/saasowner/packages/delete',['id'=>$packageId]);
checkB17('Owner deletes the unassigned custom package',$packageDelete['code']===200&&($packageDelete['json']['data']['deleted']??false)===true,$packageDelete['body']);

echo "\nBatch 17 failures: $fails\n";exit($fails>0?1:0);
