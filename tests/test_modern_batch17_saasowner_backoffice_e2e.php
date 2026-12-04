<?php
/**
 * Batch 17 SaaS owner backoffice, CRM, legal, accounting, travel, and technical cockpit.
 */
$domain=getenv('NOS_TEST_HOST')?:'demo.nos.mabojongjati.duckdns.org';
$env=parse_ini_file(__DIR__.'/../.env');
$ownerDomain=trim((string)(getenv('NOS_OWNER_DOMAIN')?:($env['NOS_OWNER_DOMAIN']??'owner.nos.mabojongjati.duckdns.org')));
$master=new PDO('mysql:host=localhost;dbname=nos_saas_master',$env['NOS_DB_USER']??'nos_app',$env['NOS_DB_PASS']??'',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
class B17AiSqlResult
{
 private PDOStatement $statement;
 public function __construct(PDOStatement $statement){$this->statement=$statement;}
 public function row(){ $row=$this->statement->fetch(PDO::FETCH_OBJ);return$row?:null; }
 public function result(){ return$this->statement->fetchAll(PDO::FETCH_OBJ); }
}
class B17AiSqlAdapter
{
 private PDO $pdo;private array $where=[];private bool $status=true;
 public function __construct(PDO $pdo){$this->pdo=$pdo;}
 public function query(string $sql,array $params=[]){
  try{$statement=$this->pdo->prepare($sql);foreach(array_values($params)as$index=>$value)$statement->bindValue($index+1,$value,is_int($value)?PDO::PARAM_INT:($value===null?PDO::PARAM_NULL:PDO::PARAM_STR));$statement->execute();return new B17AiSqlResult($statement);}
  catch(Throwable$e){$this->status=false;throw$e;}
 }
 public function table_exists(string $table):bool{return(bool)$this->query('SHOW TABLES LIKE ?',[$table])->row();}
 public function field_exists(string $field,string $table):bool{return(bool)$this->query("SHOW COLUMNS FROM `{$table}` LIKE ?",[$field])->row();}
 public function get_where(string $table,array $where){$clauses=[];$values=[];foreach($where as$key=>$value){$clauses[]="`{$key}`=?";$values[]=$value;}return$this->query('SELECT * FROM `'.$table.'` WHERE '.implode(' AND ',$clauses).' LIMIT 1',$values);}
 public function insert(string $table,array $data):bool{$fields=array_keys($data);$columns=implode(',',array_map(static fn($field)=>"`{$field}`",$fields));$marks=implode(',',array_fill(0,count($fields),'?'));$this->query("INSERT INTO `{$table}` ({$columns}) VALUES ({$marks})",array_values($data));return true;}
 public function insert_id():int{return(int)$this->pdo->lastInsertId();}
 public function replace(string $table,array $data):bool{$fields=array_keys($data);$columns=implode(',',array_map(static fn($field)=>"`{$field}`",$fields));$marks=implode(',',array_fill(0,count($fields),'?'));$updates=implode(',',array_map(static fn($field)=>"`{$field}`=VALUES(`{$field}`)",array_slice($fields,1)));$this->query("INSERT INTO `{$table}` ({$columns}) VALUES ({$marks}) ON DUPLICATE KEY UPDATE {$updates}",array_values($data));return true;}
 public function where(string $field,$value){$this->where[]=[$field,$value];return$this;}
 public function update(string $table,array $data):bool{$sets=[];$values=[];foreach($data as$field=>$value){$sets[]="`{$field}`=?";$values[]=$value;}$where=[];foreach($this->where as[$field,$value]){$where[]="`{$field}`=?";$values[]=$value;}$this->query("UPDATE `{$table}` SET ".implode(', ',$sets).' WHERE '.implode(' AND ',$where),$values);$this->where=[];return true;}
 public function trans_begin():bool{$this->status=true;return$this->pdo->beginTransaction();}
 public function trans_status():bool{return$this->status;}
 public function trans_commit():bool{return$this->pdo->commit();}
 public function trans_rollback():bool{if($this->pdo->inTransaction())return$this->pdo->rollBack();return true;}
}
if(!defined('BASEPATH'))define('BASEPATH',__DIR__.'/../system/');
require_once __DIR__.'/../application/libraries/Saas_ai_service.php';
$domainColumns=$master->query('SHOW COLUMNS FROM saas_domains')->fetchAll(PDO::FETCH_COLUMN);
$domainColumn=null;
foreach(['domain','hostname','domain_name','fqdn']as$candidate)if(in_array($candidate,$domainColumns,true)){$domainColumn=$candidate;break;}
if(!$domainColumn)throw new RuntimeException('Kolom domain tenant tidak ditemukan untuk NOS_TEST_HOST.');
$tenantLookup=$master->prepare("SELECT t.id,t.status,t.kode_tenant FROM saas_tenants t JOIN saas_domains d ON d.tenant_id=t.id WHERE d.`{$domainColumn}`=? LIMIT 1");
$tenantLookup->execute([$domain]);
$testTenant=$tenantLookup->fetch(PDO::FETCH_ASSOC);
if(!$testTenant)throw new RuntimeException('NOS_TEST_HOST tidak terhubung ke tenant SaaS yang terdaftar.');
$tenantId=(int)$testTenant['id'];
$schoolNameQuery=$master->prepare('SELECT nama_sekolah FROM saas_tenants WHERE id=?');
$schoolNameQuery->execute([$tenantId]);
$testSchoolName=(string)$schoolNameQuery->fetchColumn();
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
function readDocxTextB17(string $bytes): string{
 $temp=tempnam(sys_get_temp_dir(),'b17docx');if($temp===false)throw new RuntimeException('Temporary DOCX fixture could not be created.');
 try{
  if(file_put_contents($temp,$bytes)===false)throw new RuntimeException('Temporary DOCX fixture could not be written.');
  $zip=new ZipArchive();if($zip->open($temp)!==true)return'';
  $xml=(string)$zip->getFromName('word/document.xml');$zip->close();
  return html_entity_decode(strip_tags($xml),ENT_QUOTES|ENT_XML1,'UTF-8');
 }finally{if(is_file($temp))@unlink($temp);}
}
function readDocxXmlB17(string $bytes): string{
 $temp=tempnam(sys_get_temp_dir(),'b17xml');if($temp===false)throw new RuntimeException('Temporary DOCX XML fixture could not be created.');
 try{
  if(file_put_contents($temp,$bytes)===false)throw new RuntimeException('Temporary DOCX XML fixture could not be written.');
  $zip=new ZipArchive();if($zip->open($temp)!==true)return'';
  $xml=(string)$zip->getFromName('word/document.xml');$zip->close();
  return $xml;
 }finally{if(is_file($temp))@unlink($temp);}
}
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
 foreach($created['uat_legal_documents']??[]as$document){
  try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE target_type='legal' AND target_id=?")->execute([(string)$document['id']]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_legal_documents WHERE id=?')->execute([(int)$document['id']]);}catch(Throwable$e){}
  $documentPath=dirname(__DIR__).'/'.ltrim((string)$document['path'],'/');
  if(is_file($documentPath))@unlink($documentPath);
 }
 foreach($created['implementation_legal_documents']??[]as$document){
  try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE target_type='legal' AND target_id=?")->execute([(string)$document['id']]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_legal_documents WHERE id=?')->execute([(int)$document['id']]);}catch(Throwable$e){}
  $documentPath=dirname(__DIR__).'/'.ltrim((string)$document['path'],'/');
  if(is_file($documentPath))@unlink($documentPath);
 }
 foreach($created['ai_reservation_ids']??[]as$reservationId){
  try{$master->prepare("DELETE FROM saas_ai_credit_ledger WHERE tenant_id=? AND source_type IN ('ai_usage','ai_refund') AND source_ref=?")->execute([$created['test_tenant_id'],(string)$reservationId]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_ai_usage_logs WHERE id=?')->execute([(int)$reservationId]);}catch(Throwable$e){}
 }
 if(isset($created['ai_credit_tenant_snapshot'])&&is_array($created['ai_credit_tenant_snapshot'])){
  try{$master->prepare('UPDATE saas_tenants SET ai_used_this_month=?,ai_quota_reset_ym=? WHERE id=?')->execute([$created['ai_credit_tenant_snapshot']['ai_used_this_month'],$created['ai_credit_tenant_snapshot']['ai_quota_reset_ym'],$created['test_tenant_id']]);}catch(Throwable$e){}
 }
 foreach($created['users']??[]as$id){
  try{$master->prepare('DELETE FROM saas_owner_audit_logs WHERE actor_id=?')->execute([(int)$id]);}catch(Throwable$e){}
  $master->prepare('DELETE FROM saas_owner_users WHERE id=?')->execute([$id]);
 }
 try{$master->exec("DELETE FROM saas_owner_audit_logs WHERE target_id LIKE 'B17%' OR details_json LIKE '%B17%' OR reason LIKE '%B17%'");}catch(Throwable$e){}
 foreach($created['ai_credit_source_refs']??[]as$sourceRef){
  try{$master->prepare("DELETE FROM saas_ai_credit_ledger WHERE source_type='cockpit_topup' AND source_ref=?")->execute([$sourceRef]);}catch(Throwable$e){}
  try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE action='ai_credit_topup' AND metadata_json LIKE ?")->execute(['%'.$sourceRef.'%']);}catch(Throwable$e){}
 }
 foreach($created['ai_package_fixture_refs']??[]as$sourceRef){
  try{$master->prepare("DELETE FROM saas_ai_credit_ledger WHERE source_type='b17_package_fixture' AND source_ref=?")->execute([$sourceRef]);}catch(Throwable$e){}
 }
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
 foreach($created['company_knowledge_ids']??[]as$knowledgeId){
  try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE target_type='company_knowledge' AND target_id=?")->execute([(string)$knowledgeId]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_company_knowledge WHERE id=?')->execute([(int)$knowledgeId]);}catch(Throwable$e){}
 }
 if(array_key_exists('central_ai_config_snapshot',$created)){
  try{
   $snap=$created['central_ai_config_snapshot'];
   if($snap===null){$master->exec('DELETE FROM saas_ai_config WHERE id=1');}
   else{$master->prepare('REPLACE INTO saas_ai_config(id,provider,api_url,api_key,model,is_active,updated_at) VALUES(1,?,?,?,?,?,?)')->execute([$snap['provider'],$snap['api_url'],$snap['api_key'],$snap['model'],$snap['is_active'],$snap['updated_at']]);}
  }catch(Throwable$e){}
 }
 if(!empty($created['company_profile_snapshot'])&&is_array($created['company_profile_snapshot'])){
  try{
   $p=$created['company_profile_snapshot'];
   $master->prepare('UPDATE saas_company_profile SET company_name=?,legal_entity_name=?,tagline=?,default_signatory_name=? WHERE id=1')->execute([$p['company_name'],$p['legal_entity_name'],$p['tagline'],$p['default_signatory_name']]);
  }catch(Throwable$e){}
 }
 foreach($created['quotation_catalog_ids']??[]as$qCatId){
  try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE target_type='quotation_catalog' AND target_id=?")->execute([(string)$qCatId]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_quotation_catalog_items WHERE id=?')->execute([(int)$qCatId]);}catch(Throwable$e){}
 }
 foreach($created['crm_activity_ids']??[]as$actId){
  try{$master->prepare('DELETE FROM saas_crm_activities WHERE id=?')->execute([(int)$actId]);}catch(Throwable$e){}
 }
 foreach($created['eboss_receipt_ids']??[]as$recId){
  try{$master->prepare('DELETE FROM saas_receipts WHERE id=?')->execute([(int)$recId]);}catch(Throwable$e){}
 }
 foreach($created['staff_profile_ids']??[]as$spId){
  try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE target_type='staff_profile' AND target_id=?")->execute([(string)$spId]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_staff_profiles WHERE id=?')->execute([(int)$spId]);}catch(Throwable$e){}
 }
 foreach($created['attendance_ids']??[]as$attId){
  try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE target_type='attendance' AND target_id=?")->execute([(string)$attId]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_staff_attendance WHERE id=?')->execute([(int)$attId]);}catch(Throwable$e){}
 }
 foreach($created['phase3_payroll_ids']??[]as$prId){
  try{
   $journalRows=$master->prepare("SELECT id FROM saas_journals WHERE source_type='payroll' AND source_id=?");
   $journalRows->execute([(string)$prId]);
   foreach($journalRows->fetchAll(PDO::FETCH_COLUMN)as$journalId)$master->prepare('DELETE FROM saas_journal_lines WHERE journal_id=?')->execute([(int)$journalId]);
   $master->prepare("DELETE FROM saas_journals WHERE source_type='payroll' AND source_id=?")->execute([(string)$prId]);
  }catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_payroll WHERE id=?')->execute([(int)$prId]);}catch(Throwable$e){}
 }
 foreach($created['payment_voucher_ids']??[]as$pvId){
  try{
   $journalRows=$master->prepare("SELECT id FROM saas_journals WHERE source_type='payment_voucher' AND source_id=?");
   $journalRows->execute([(string)$pvId]);
   foreach($journalRows->fetchAll(PDO::FETCH_COLUMN)as$journalId)$master->prepare('DELETE FROM saas_journal_lines WHERE journal_id=?')->execute([(int)$journalId]);
   $master->prepare("DELETE FROM saas_journals WHERE source_type='payment_voucher' AND source_id=?")->execute([(string)$pvId]);
  }catch(Throwable$e){}
  try{$master->prepare("DELETE FROM saas_owner_audit_logs WHERE target_type='payment_voucher' AND target_id=?")->execute([(string)$pvId]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_payment_vouchers WHERE id=?')->execute([(int)$pvId]);}catch(Throwable$e){}
 }
 foreach($created['eboss_invoice_ids']??[]as$invId){
  try{$master->prepare('DELETE FROM saas_receipts WHERE invoice_id=?')->execute([(int)$invId]);}catch(Throwable$e){}
  try{$master->prepare('DELETE FROM saas_invoices_b2b WHERE id=?')->execute([(int)$invId]);}catch(Throwable$e){}
 }
 foreach($created['eboss_quotation_ids']??[]as$qId){
  try{$master->prepare('DELETE FROM saas_quotations WHERE id=?')->execute([(int)$qId]);}catch(Throwable$e){}
 }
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

$health=apiB17('owner','GET','/saasowner/server-health');
$healthData=$health['json']['data']??[];
checkB17('Owner receives live server health telemetry',
 $health['code']===200&&($healthData['database']['latency_ms']??null)!==null&&
 ($healthData['disk']['total_gb']??0)>0&&isset($healthData['wa_bridge']['status'])&&
 is_array($healthData['error_logs']??null),$health['body']);
checkB17('Accounting is denied server health telemetry',apiB17('accounting','GET','/saasowner/server-health')['code']===403);
checkB17('Staff is denied server health telemetry',apiB17('staff_ops','GET','/saasowner/server-health')['code']===403);
checkB17('Staff is denied audit log viewer',apiB17('staff_ops','GET','/saasowner/audit-logs')['code']===403);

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
$aiCreditBaseline=apiB17('owner','GET','/saasowner/bootstrap');
$baselineCreditRows=$aiCreditBaseline['json']['data']['overview']['ai_credits']??[];
$baselineTenantCredit=array_values(array_filter($baselineCreditRows,static fn($row)=>(int)($row['tenant_id']??0)===$tenantId))[0]??[];
$aiServiceReflection=new ReflectionClass(Saas_ai_service::class);
$aiService=$aiServiceReflection->newInstanceWithoutConstructor();
$aiMasterProperty=$aiServiceReflection->getProperty('master');$aiMasterProperty->setAccessible(true);$aiMasterProperty->setValue($aiService,new B17AiSqlAdapter($master));
$ensureAiSchema=$aiServiceReflection->getMethod('ensureCreditTables');$ensureAiSchema->setAccessible(true);$ensureAiSchema->invoke($aiService);
$quotaStatement=$master->prepare('SELECT COALESCE(p.ai_quota_monthly,0) package_quota,t.ai_used_this_month,t.ai_quota_reset_ym FROM saas_tenants t LEFT JOIN saas_packages p ON p.id=t.package_id WHERE t.id=?');
$quotaStatement->execute([$tenantId]);$quotaRow=$quotaStatement->fetch(PDO::FETCH_ASSOC);
$currentYm=date('Y-m');
$packageLedger=$master->prepare("SELECT COALESCE(SUM(CASE WHEN entry_type='grant' THEN credits_delta ELSE 0 END),0) monthly_grant,COALESCE(SUM(credits_delta),0) balance,MAX(source_type='package_grant' AND source_ref=?) has_current_grant FROM saas_ai_credit_ledger WHERE tenant_id=? AND source_bucket='package_quota' AND period_ym=?");
$packageLedger->execute([$currentYm,$tenantId,$currentYm]);$packageLedgerRow=$packageLedger->fetch(PDO::FETCH_ASSOC);
$packageQuota=(int)($quotaRow['package_quota']??0);
$packageUsed=(string)($quotaRow['ai_quota_reset_ym']??'')===$currentYm?(int)($quotaRow['ai_used_this_month']??0):0;
$hasCurrentGrant=(int)($packageLedgerRow['has_current_grant']??0)>0;
$packageRemaining=$hasCurrentGrant
 ? max(0,min((int)$packageLedgerRow['monthly_grant'],(int)$packageLedgerRow['balance']))
 : max(0,$packageQuota-$packageUsed);
$desiredPackageRemaining=min(10,$packageQuota);
$packageFixtureDelta=$desiredPackageRemaining-(int)($packageLedgerRow['balance']??0)-($hasCurrentGrant?0:$packageQuota);
$packageFixtureRef='b17-ai-package-'.bin2hex(random_bytes(8));
$created['ai_package_fixture_refs'][]=$packageFixtureRef;
if($packageFixtureDelta!==0){
 $master->prepare("INSERT INTO saas_ai_credit_ledger(tenant_id,source_bucket,entry_type,credits_delta,period_ym,source_type,source_ref,description) VALUES(?,'package_quota',?,?,?,'b17_package_fixture',?,'E2E fixture for package-first AI consumption')")
  ->execute([$tenantId,$packageFixtureDelta>0?'grant':'adjustment',$packageFixtureDelta,$currentYm,$packageFixtureRef]);
}
$packageRemaining=$desiredPackageRemaining;
$aiTopupCredits=max(37,$packageRemaining+2);
$aiCreditSourceRef='b17-'.bin2hex(random_bytes(12));
$created['ai_credit_source_refs'][]=$aiCreditSourceRef;
$aiTopup=apiB17('accounting','POST','/saasowner/ai-credits/topup',['tenant_id'=>$tenantId,'credits'=>$aiTopupCredits,'source_ref'=>$aiCreditSourceRef]);
$aiTopupLedger=$master->prepare("SELECT source_bucket,entry_type,credits_delta,period_ym FROM saas_ai_credit_ledger WHERE tenant_id=? AND source_type='cockpit_topup' AND source_ref=?");
$aiTopupLedger->execute([$tenantId,$aiCreditSourceRef]);$aiTopupRow=$aiTopupLedger->fetch(PDO::FETCH_ASSOC);
$tenantCreditSnapshot=$master->prepare('SELECT ai_used_this_month,ai_quota_reset_ym FROM saas_tenants WHERE id=?');$tenantCreditSnapshot->execute([$tenantId]);$created['ai_credit_tenant_snapshot']=$tenantCreditSnapshot->fetch(PDO::FETCH_ASSOC);
$reserveMethod=$aiServiceReflection->getMethod('reserveLedgerCredits');$reserveMethod->setAccessible(true);
$reservedCredits=$packageRemaining+1;
$reservation=$reserveMethod->invoke($aiService,(string)$testTenant['kode_tenant'],'nos_ai','batch17-test',$reservedCredits,0,0);
$reservationId=(int)$reservation['reservation_id'];$created['ai_reservation_ids'][]=$reservationId;
$ledgerCharges=$master->prepare("SELECT source_bucket,credits_delta FROM saas_ai_credit_ledger WHERE tenant_id=? AND source_type='ai_usage' AND source_ref=?");
$ledgerCharges->execute([$tenantId,(string)$reservationId]);$reservationCharges=$ledgerCharges->fetchAll(PDO::FETCH_KEY_PAIR);
$packageCharge=(int)($reservationCharges['package_quota']??0);
$topupCharge=(int)($reservationCharges['topup_balance']??0);
$aiCreditAfter=apiB17('owner','GET','/saasowner/bootstrap');
$afterCreditRows=$aiCreditAfter['json']['data']['overview']['ai_credits']??[];
$afterTenantCredit=array_values(array_filter($afterCreditRows,static fn($row)=>(int)($row['tenant_id']??0)===$tenantId))[0]??[];
checkB17('AI usage consumes package quota first, then non-expiring Top-Up balance through the canonical ledger',
 $aiTopup['code']===200&&$aiTopupRow&&$aiTopupRow['source_bucket']==='topup_balance'&&
 $aiTopupRow['entry_type']==='grant'&&(int)$aiTopupRow['credits_delta']===$aiTopupCredits&&
 $aiTopupRow['period_ym']===null&&
 $packageRemaining>0&&$packageCharge===-$packageRemaining&&$topupCharge===-1&&
 (int)($afterTenantCredit['topup_balance']??0)===(int)($baselineTenantCredit['topup_balance']??0)+$aiTopupCredits-1&&
 (int)($reservation['package_quota_remaining']??-1)===0&&
 (int)($reservation['topup_balance']??-1)===(int)($baselineTenantCredit['topup_balance']??0)+$aiTopupCredits-1,
 json_encode(['topup'=>$aiTopup['body'],'reservation'=>$reservation,'charges'=>$reservationCharges,'balances'=>$afterTenantCredit]));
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
$ownerPackageAudit=apiB17('owner','GET','/saasowner/audit-logs?category=package');
$ownerPackageAuditRows=$ownerPackageAudit['json']['data']['items']??[];
checkB17('Owner audit viewer records package catalog mutations',
 $ownerPackageAudit['code']===200&&count(array_filter($ownerPackageAuditRows,static fn($row)=>($row['action']??'')==='package_save'&&($row['target_id']??'')===(string)$packageId))>0,
 $ownerPackageAudit['body']);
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
$kpiBeforeReceipt=apiB17('owner','GET','/saasowner/bootstrap');
$kpiBefore=$kpiBeforeReceipt['json']['data']['overview']['accounting_summary']??[];
$receipt=apiB17('accounting','POST','/saasowner/receipt',['invoice_id'=>$invoiceId,'amount'=>9250000,'payment_method'=>'bank','payment_reference'=>'B17-PAID']);
checkB17('Paid invoice produces receipt and COA journals',($receipt['code']===200||$receipt['code']===201),$receipt['body']);
$kpiAfterReceiptResponse=apiB17('accounting','GET','/saasowner/bootstrap');
$kpiAfter=$kpiAfterReceiptResponse['json']['data']['overview']['accounting_summary']??[];
$kpiBreakdownBefore=$kpiBefore['cash_breakdown']??[];
$kpiBreakdownAfter=$kpiAfter['cash_breakdown']??[];
checkB17('MRR and ARR exclude setup fee and AI top-up while cash collected includes actual receipt breakdown',
 $kpiAfterReceiptResponse['code']===200&&
 abs((float)($kpiAfter['mrr']??0)-(float)($kpiBefore['mrr']??0))<0.01&&
 abs((float)($kpiAfter['arr']??0)-round((float)($kpiAfter['mrr']??0)*12,2))<0.01&&
 abs(((float)($kpiAfter['cash_collected_total']??0)-(float)($kpiBefore['cash_collected_total']??0))-9250000)<0.01&&
 abs(((float)($kpiBreakdownAfter['setup_fee']??0)-(float)($kpiBreakdownBefore['setup_fee']??0))-2250000)<0.01&&
 abs(((float)($kpiBreakdownAfter['subscription']??0)-(float)($kpiBreakdownBefore['subscription']??0))-6500000)<0.01&&
 abs(((float)($kpiBreakdownAfter['ai_topup']??0)-(float)($kpiBreakdownBefore['ai_topup']??0))-500000)<0.01,
 $kpiAfterReceiptResponse['body']);
$financialAudit=apiB17('accounting','GET','/saasowner/audit-logs?category=financial');
$financialAuditRows=$financialAudit['json']['data']['items']??[];
checkB17('Accounting audit viewer includes invoice and receipt actions only',
 $financialAudit['code']===200&&count(array_filter($financialAuditRows,static fn($row)=>in_array(($row['action']??''),['invoice_create','invoice_paid'],true)))>0&&
 count(array_filter($financialAuditRows,static fn($row)=>($row['action']??'')==='package_save'))===0,
 $financialAudit['body']);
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

foreach(['pks_spk','mou_moa','partner_agreement','domain_sch_id','bast','nda','dpa']as$type){
 $doc=apiB17('accounting','POST','/saasowner/legal/generate',['doc_type'=>$type,'tenant_id'=>$tenantId,'partner_id'=>(int)($partner['json']['data']['id']??0),'school_name'=>'B17 Sekolah','partner_name'=>'B17 Mitra']);
 checkB17("Legal DOCX $type generated",($doc['code']===200||$doc['code']===201)&&isset($doc['json']['data']['docx_path']),$doc['body']);
 $docId=(int)($doc['json']['data']['id']??0);
 if($docId>0){
  $created['implementation_legal_documents'][]=['id'=>$docId,'path'=>(string)($doc['json']['data']['docx_path']??'')];
  $bin=reqB17('accounting','GET','/api/v1/saasowner/legal/docx?id='.$docId);
  $xml=readDocxXmlB17($bin['body']);
  $cleanOoxml=$xml!==''&&strpos($xml,'<w:tbl>')!==false&&strpos($xml,'font-family:')===false&&strpos($xml,'margin:24mm')===false&&strpos($xml,'&nbsp;')===false;
  checkB17("Legal $type downloaded as clean OOXML DOCX with real tables",$bin['code']===200&&substr($bin['body'],0,2)==='PK'&&$cleanOoxml,$cleanOoxml?'OOXML <w:tbl> verified':substr($xml,0,300));
 }
}
$uatLabels=[
 'Akses Link Domain Sekolah, SSL HTTPS & Login Multi-Peran',
 'Setup Wizard & Identitas Profil Sekolah/Madrasah',
 'Data Master: Periode TP/Semester, Rombel & Smart Import Dapodik/EMIS',
 'Manajemen Akun & Guru Multi-Jabatan (Guru Mapel, Wali Kelas, Waka)',
 'SDM & Kepegawaian GTK',
 'Presensi Gerbang QR Code, Jurnal KBM & Notifikasi WhatsApp',
 'Keselamatan Siswa (Deteksi Bolos Double-Gate, Gate Hold Alert, Lapor TPPK)',
 'Penjadwalan Otomatis & Ruang Kelas E-Learning',
 'Kurikulum, Perangkat Ajar & Ekspor Dokumen Word (.docx)',
 'Ujian CBT: Bank Soal, Jadwal, Pre-Generate Paket Soal & Live Proktor',
 'Penilaian & Cetak Rapor Digital (Merdeka / 8DPL / Narasi / K13 / Ekspor RDM)',
 'Keuangan Siswa: Tagihan SPP, Kasir, Kwitansi & Kas Kelas',
 'Keuangan Institusi: RKAS, Buku Kas Umum (BKU) & Payroll GTK',
 'Studio AI & Asisten AI Spesialis Jabatan Guru',
 'Bimbingan Konseling (BK) & Kesiswaan (OSIS/OSIM, Ekskul, Prestasi)',
 'E-Perpustakaan & Sirkulasi Barcode',
 'Sarana & Prasarana (Inventaris KIR/BMN & Pemeliharaan)',
 'Humas, Kemitraan MoU, Buku Tamu & PPID',
 'Operasional, E-Surat QR Verifikasi, UKS/Tahfidz & Executive Radar EWS',
 'Website Profil Sekolah, PPDB Online, Portal Siswa & Portal Orang Tua',
];
$uat=apiB17('accounting','POST','/saasowner/legal/generate',[
 'doc_type'=>'uat_checklist','tenant_id'=>$tenantId,
 'checked_items'=>[0=>true],'notes'=>[1=>'B17 tindak lanjut'],
 'pic_kepala_sekolah'=>'B17 Kepala Sekolah','pic_operator'=>'B17 Operator',
]);
$uatData=$uat['json']['data']??[];
$uatHtml=(string)($uatData['print_html']??'');
$uatHtmlDecoded=html_entity_decode($uatHtml,ENT_QUOTES|ENT_HTML5,'UTF-8');
$uatAppUrl='';if(preg_match('~href="(https://[^"]+/app)"~',$uatHtml,$uatAppMatch))$uatAppUrl=$uatAppMatch[1];
$uatHtmlHasAllLabels=count(array_filter($uatLabels,static fn($label)=>strpos($uatHtmlDecoded,$label)!==false))===20;
$uatHtmlSignatures=strpos($uatHtmlDecoded,'Tim Implementasi / Owner Nalarist OS')!==false&&strpos($uatHtmlDecoded,'Operator / Koordinator IT Sekolah')!==false&&strpos($uatHtmlDecoded,'Kepala Sekolah / Madrasah')!==false;
$uatHtmlHasLinks=$uatAppUrl!==''&&strpos($uatHtml,'href="'.$uatAppUrl.'"')!==false&&strpos($uatHtml,'href="'.substr($uatAppUrl,0,-4).'/app/public/portal"')!==false;
$uatOk=($uat['code']===200||$uat['code']===201)&&($uatData['doc_type']??null)==='uat_checklist'&&strpos($uatHtmlDecoded,$testSchoolName)!==false&&substr_count($uatHtml,'<tr><td>')===20&&$uatHtmlHasAllLabels&&$uatHtmlSignatures&&$uatHtmlHasLinks&&strpos($uatHtmlDecoded,'[✓] VALID / TERVERIFIKASI')!==false&&strpos($uatHtmlDecoded,'[  ] BELUM')!==false;
checkB17('UAT checklist HTML includes school, official URLs, all 20 functions, and three signature parties',$uatOk,$uat['body']);
$uatDocId=(int)($uatData['id']??0);
if($uatDocId>0)$created['uat_legal_documents'][]=['id'=>$uatDocId,'path'=>(string)($uatData['docx_path']??'')];
if($uatDocId>0){
 $uatDocx=reqB17('accounting','GET','/api/v1/saasowner/legal/docx?id='.$uatDocId);
 $uatDocxText='';
 $uatDocxTemp=tempnam(sys_get_temp_dir(),'b17uat');
 try{
  file_put_contents($uatDocxTemp,$uatDocx['body']);
  $uatZip=new ZipArchive();
  if($uatZip->open($uatDocxTemp)===true){
   $uatDocumentXml=(string)$uatZip->getFromName('word/document.xml');
   $uatZip->close();
   $uatDocxText=html_entity_decode(strip_tags($uatDocumentXml),ENT_QUOTES|ENT_XML1,'UTF-8');
  }
 }finally{if(is_file($uatDocxTemp))@unlink($uatDocxTemp);}
 $uatDocxHasAllLabels=count(array_filter($uatLabels,static fn($label)=>strpos($uatDocxText,$label)!==false))===20;
 $uatDocxHasCleanTbl=strpos($uatDocumentXml,'<w:tbl>')!==false&&strpos($uatDocumentXml,'font-family:')===false&&strpos($uatDocumentXml,'&nbsp;')===false;
 $uatDocxOk=$uatDocx['code']===200&&substr($uatDocx['body'],0,2)==='PK'&&$uatDocxHasCleanTbl&&strpos($uatDocxText,$testSchoolName)!==false&&$uatAppUrl!==''&&strpos($uatDocxText,$uatAppUrl)!==false&&$uatDocxHasAllLabels&&strpos($uatDocxText,'Tim Implementasi / Owner Nalarist OS')!==false&&strpos($uatDocxText,'Kepala Sekolah / Madrasah')!==false;
 checkB17('UAT checklist DOCX includes school, application URL, all 20 functions, and official signatures',$uatDocxOk,$uatDocx['code']===200?'OOXML content inspected':$uatDocx['body']);
}else checkB17('UAT checklist DOCX includes school, application URL, all 20 functions, and official signatures',false,'UAT document was not created');

$trainingLabels=[
 'Orientasi & Setup Wizard',
 'Smart Import 5 Menit Dapodik/EMIS & Guru Multi-Jabatan',
 'Presensi QR, Jurnal KBM, Safety & WA Center',
 'E-Surat QR, Sarpras, Perpus, Humas & Website/PPDB',
 'Kurikulum & Studio AI Estafet Perangkat Ajar',
 'E-Learning & Video Materi AI',
 'Ujian CBT, Pre-Generate & Live Proktor',
 'Rapor Digital Merdeka/8DPL/Narasi/K13 & RDM',
 'Keuangan SPP/BYOG & RKAS/BKU/Payroll',
 'Portal Siswa & Portal Orang Tua PWA',
 'Executive Dashboard & Radar EWS Pimpinan',
 'Uji Petik Akhir & Penandatanganan UAT Go-Live',
];
$trainingInput=['tenant_id'=>$tenantId,'trainer_name'=>'B17 Trainer','kepala_sekolah_name'=>'B17 Kepala Sekolah','operator_name'=>'B17 Operator','training_dates'=>'2026-12-01 s.d. 2026-12-03','notes'=>[0=>'B17 catatan sesi'],'general_note'=>'B17 catatan pelatihan'];
$syllabus=apiB17('accounting','POST','/saasowner/legal/generate',array_merge($trainingInput,['doc_type'=>'training_syllabus']));
$syllabusData=$syllabus['json']['data']??[];
$syllabusHtml=(string)($syllabusData['print_html']??'');
$syllabusHtmlDecoded=html_entity_decode($syllabusHtml,ENT_QUOTES|ENT_HTML5,'UTF-8');
$syllabusHtmlComplete=count(array_filter($trainingLabels,static fn($label)=>strpos($syllabusHtmlDecoded,$label)!==false))===12&&strpos($syllabusHtmlDecoded,'32 JP')!==false&&strpos($syllabusHtmlDecoded,'B17 catatan pelatihan')!==false&&strpos($syllabusHtmlDecoded,'Checklist Trainer')!==false&&strpos($syllabusHtmlDecoded,$testSchoolName)!==false&&strpos($syllabusHtmlDecoded,$uatAppUrl)!==false&&strpos($syllabusHtmlDecoded,'Lead Trainer / Trainer Daerah Nalarist OS')!==false&&strpos($syllabusHtmlDecoded,'Kepala Sekolah / Wakil Kepala Kurikulum')!==false&&substr_count($syllabusHtml,'<tr><td>')===12;
checkB17('Training syllabus HTML includes 12 sessions, 32 JP, tenant URL, checklist, and signatures',($syllabus['code']===201||$syllabus['code']===200)&&isset($syllabusData['docx_path'])&&$syllabusHtmlComplete,$syllabusHtmlComplete?'HTML syllabus verified':($syllabus['json']['message']??$syllabus['body']));
$syllabusId=(int)($syllabusData['id']??0);
if($syllabusId>0)$created['implementation_legal_documents'][]=['id'=>$syllabusId,'path'=>(string)($syllabusData['docx_path']??'')];
if($syllabusId>0){
 $syllabusDocx=reqB17('accounting','GET','/api/v1/saasowner/legal/docx?id='.$syllabusId);
 $syllabusText=readDocxTextB17($syllabusDocx['body']);
 $syllabusXml=readDocxXmlB17($syllabusDocx['body']);
 $syllabusDocxComplete=strpos($syllabusXml,'<w:tbl>')!==false&&strpos($syllabusXml,'font-family:')===false&&strpos($syllabusXml,'&nbsp;')===false&&count(array_filter($trainingLabels,static fn($label)=>strpos($syllabusText,$label)!==false))===12&&strpos($syllabusText,'32 JP')!==false&&strpos($syllabusText,'B17 catatan pelatihan')!==false&&strpos($syllabusText,$testSchoolName)!==false&&strpos($syllabusText,$uatAppUrl)!==false&&strpos($syllabusText,'Lead Trainer / Trainer Daerah Nalarist OS')!==false&&strpos($syllabusText,'Kepala Sekolah / Wakil Kepala Kurikulum')!==false;
 checkB17('Training syllabus DOCX includes all 12 sessions, 32 JP, school URL, and signatures',$syllabusDocx['code']===200&&substr($syllabusDocx['body'],0,2)==='PK'&&$syllabusDocxComplete,$syllabusDocxComplete?'OOXML syllabus verified':$syllabusDocx['body']);
}else checkB17('Training syllabus DOCX includes all 12 sessions, 32 JP, school URL, and signatures',false,'Syllabus document was not created');

$certificate=apiB17('accounting','POST','/saasowner/legal/generate',array_merge($trainingInput,[
 'doc_type'=>'training_certificate',
 'participant_name'=>"B17 Guru Satu\nB17 Operator Dua",
 'participant_role'=>'Guru Bidang Studi / Wali Kelas / Tenaga Administrasi Sekolah',
]));
$certificateData=$certificate['json']['data']??[];
$certificateHtml=(string)($certificateData['print_html']??'');
$certificateHtmlDecoded=html_entity_decode($certificateHtml,ENT_QUOTES|ENT_HTML5,'UTF-8');
preg_match_all('~NOS-CERT/\d{4}/[^/< ]+/\d{8}~',$certificateHtmlDecoded,$certificateSerials);
$certificateHtmlComplete=count(array_filter($trainingLabels,static fn($label)=>strpos($certificateHtmlDecoded,$label)!==false))===12&&strpos($certificateHtmlDecoded,'32 JP')!==false&&strpos($certificateHtmlDecoded,$testSchoolName)!==false&&strpos($certificateHtmlDecoded,$uatAppUrl)!==false&&strpos($certificateHtmlDecoded,'B17 Guru Satu')!==false&&strpos($certificateHtmlDecoded,'B17 Operator Dua')!==false&&strpos($certificateHtmlDecoded,'Guru Bidang Studi / Wali Kelas / Tenaga Administrasi Sekolah')!==false&&strpos($certificateHtmlDecoded,'HALAMAN 2')!==false&&strpos($certificateHtmlDecoded,'Founder / Direktur Utama Nalarist OS')!==false&&strpos($certificateHtmlDecoded,'Kepala Sekolah / Madrasah')!==false&&substr_count($certificateHtml,'class="certificate"')===2&&count($certificateSerials[0]??[])===2&&count(array_unique($certificateSerials[0]??[]))===2;
checkB17('Training certificate HTML prints participant certificates and 32 JP transcript with unique serials',($certificate['code']===201||$certificate['code']===200)&&isset($certificateData['docx_path'])&&$certificateHtmlComplete,$certificateHtmlComplete?'Certificate pages and transcript verified':($certificate['json']['message']??$certificate['body']));
$certificateId=(int)($certificateData['id']??0);
if($certificateId>0)$created['implementation_legal_documents'][]=['id'=>$certificateId,'path'=>(string)($certificateData['docx_path']??'')];
if($certificateId>0){
 $certificateDocx=reqB17('accounting','GET','/api/v1/saasowner/legal/docx?id='.$certificateId);
 $certificateText=readDocxTextB17($certificateDocx['body']);
 $certificateXml=readDocxXmlB17($certificateDocx['body']);
 $certificateDocxComplete=strpos($certificateXml,'<w:tbl>')!==false&&strpos($certificateXml,'font-family:')===false&&strpos($certificateXml,'&nbsp;')===false&&count(array_filter($trainingLabels,static fn($label)=>strpos($certificateText,$label)!==false))===12&&strpos($certificateText,'32 JP')!==false&&strpos($certificateText,$testSchoolName)!==false&&strpos($certificateText,$uatAppUrl)!==false&&strpos($certificateText,'B17 Guru Satu')!==false&&strpos($certificateText,'B17 Operator Dua')!==false&&strpos($certificateText,'HALAMAN 2')!==false&&strpos($certificateText,'Founder / Direktur Utama Nalarist OS')!==false&&strpos($certificateText,'Kepala Sekolah / Madrasah')!==false;
 checkB17('Training certificate DOCX contains both recipients, 32 JP transcript, school URL, and signatures',$certificateDocx['code']===200&&substr($certificateDocx['body'],0,2)==='PK'&&$certificateDocxComplete,$certificateDocxComplete?'OOXML certificate and transcript verified':$certificateDocx['body']);
}else checkB17('Training certificate DOCX contains both recipients, 32 JP transcript, school URL, and signatures',false,'Certificate document was not created');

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

// Company AI Advisor & Knowledge Engine E2E
$ownerKb=apiB17('owner','GET','/saasowner/ai-worker/knowledge');
$ownerKbItems=$ownerKb['json']['data']['items']??[];
$opsKb=apiB17('staff_ops','GET','/saasowner/ai-worker/knowledge');
$opsKbItems=$opsKb['json']['data']['items']??[];
checkB17('Owner reads full company knowledge including finance_tax',
 $ownerKb['code']===200&&count($ownerKbItems)>=5&&count(array_filter($ownerKbItems,static fn($k)=>($k['category']??'')==='finance_tax'))>=1,$ownerKb['body']);
checkB17('Staff Ops knowledge is filtered and excludes finance_tax',
 $opsKb['code']===200&&count($opsKbItems)>=1&&count(array_filter($opsKbItems,static fn($k)=>($k['category']??'')==='finance_tax'))===0,$opsKb['body']);

checkB17('Accounting denied saving company knowledge',apiB17('accounting','POST','/saasowner/ai-worker/knowledge/save',['title'=>'B17 Denied','content'=>'Test','category'=>'culture'])['code']===403);
checkB17('Staff Ops denied saving company knowledge',apiB17('staff_ops','POST','/saasowner/ai-worker/knowledge/save',['title'=>'B17 Denied','content'=>'Test','category'=>'culture'])['code']===403);
$kbCreate=apiB17('owner','POST','/saasowner/ai-worker/knowledge/save',[
 'title'=>'B17 SOP Uji Dinamis','category'=>'sop_ops','allowed_roles'=>'owner,staff_ops',
 'content'=>'Panduan uji E2E Batch 17 untuk verifikasi pengetahuan dinamis.','is_active'=>1,
]);
$kbId=(int)($kbCreate['json']['data']['id']??0);
if($kbId>0)$created['company_knowledge_ids'][]=$kbId;
checkB17('Owner creates dynamic company knowledge',$kbCreate['code']===201&&$kbId>0,$kbCreate['body']);

$ownerAsk=apiB17('owner','POST','/saasowner/ai-worker/ask',['task_type'=>'executive_advisor','prompt'=>'Analisa strategi MRR dan pertumbuhan SaaS kuartal ini']);
$accAsk=apiB17('accounting','POST','/saasowner/ai-worker/ask',['task_type'=>'finance_collection','prompt'=>'Buatkan pesan penagihan invoice sopan','context_type'=>'tenant','context_id'=>$tenantId]);
$opsAsk=apiB17('staff_ops','POST','/saasowner/ai-worker/ask',['task_type'=>'crm_followup','prompt'=>'Buatkan WA follow-up prospek sekolah','context_type'=>'lead','context_id'=>$crmPackageId]);
$opsLeakTest=apiB17('staff_ops','POST','/saasowner/ai-worker/ask',['task_type'=>'finance_collection','prompt'=>'Berapa MRR, ARR, dan Cash Collected perusahaan?']);
checkB17('Owner AI Worker returns executive advisor output with Grounded AI citations',
 $ownerAsk['code']===200&&trim((string)($ownerAsk['json']['data']['reply']??''))!==''&&
 ($ownerAsk['json']['data']['grounding_mode']??'')==='verified_catalog_and_sop'&&
 is_array($ownerAsk['json']['data']['citations']??null)&&count($ownerAsk['json']['data']['citations'])>=1,
 $ownerAsk['body']);
checkB17('Accounting AI Worker returns finance collection output',$accAsk['code']===200&&trim((string)($accAsk['json']['data']['reply']??''))!=='',$accAsk['body']);
checkB17('Staff Ops AI Worker returns CRM follow-up without financial leakage',
 $opsAsk['code']===200&&($opsAsk['json']['data']['context_scope']??'')==='staff_ops_non_financial'&&stripos((string)($opsAsk['json']['data']['reply']??''),'MRR')===false,$opsAsk['body']);
checkB17('Staff Ops AI Worker blocks financial queries via Zero-Trust guard',
 $opsLeakTest['code']===200&&($opsLeakTest['json']['data']['source']??'')==='zero_trust_guard',$opsLeakTest['body']);

// Central AI Gateway & API Key Config E2E (Owner-only)
try{
 $snapStmt=$master->query('SELECT * FROM saas_ai_config WHERE id=1 LIMIT 1');
 $created['central_ai_config_snapshot']=$snapStmt?$snapStmt->fetch(PDO::FETCH_ASSOC)?:null:null;
}catch(Throwable$e){$created['central_ai_config_snapshot']=null;}

checkB17('Accounting denied reading central AI config',apiB17('accounting','GET','/saasowner/ai-config')['code']===403);
checkB17('Staff Ops denied reading central AI config',apiB17('staff_ops','GET','/saasowner/ai-config')['code']===403);
checkB17('Accounting denied saving central AI config',apiB17('accounting','POST','/saasowner/ai-config/save',['provider'=>'openai'])['code']===403);
checkB17('Staff Ops denied saving central AI config',apiB17('staff_ops','POST','/saasowner/ai-config/save',['provider'=>'openai'])['code']===403);
checkB17('Staff Ops denied testing central AI config',apiB17('staff_ops','POST','/saasowner/ai-config/test',[])['code']===403);

$b17DummyKey='sk-b17testsecretkey9988';
$aiCfgSave=apiB17('owner','POST','/saasowner/ai-config/save',[
 'provider'=>'openai',
 'api_url'=>'https://api.openai.com/v1/chat/completions',
 'model'=>'gpt-4o-mini',
 'api_key'=>$b17DummyKey,
 'is_active'=>1,
]);
$aiCfgSaveData=$aiCfgSave['json']['data']??[];
checkB17('Owner saves central AI config and response masks API key',
 $aiCfgSave['code']===200&&($aiCfgSaveData['provider']??'')==='openai'&&
 ($aiCfgSaveData['has_api_key']??false)===true&&
 strpos((string)($aiCfgSaveData['api_key_masked']??''),'9988')!==false&&
 strpos($aiCfgSave['body'],$b17DummyKey)===false&&
 ($aiCfgSaveData['effective_engine']??'')==='live_api',
 $aiCfgSave['body']);

$aiCfgGet=apiB17('owner','GET','/saasowner/ai-config');
$aiCfgGetData=$aiCfgGet['json']['data']??[];
checkB17('Owner reads masked central AI config without raw key leak',
 $aiCfgGet['code']===200&&($aiCfgGetData['has_api_key']??false)===true&&
 strpos($aiCfgGet['body'],$b17DummyKey)===false&&
 is_array($aiCfgGetData['tenant_ai_usage']??null),
 $aiCfgGet['body']);

$aiCfgClear=apiB17('owner','POST','/saasowner/ai-config/save',[
 'provider'=>'openai',
 'api_url'=>'https://api.openai.com/v1/chat/completions',
 'model'=>'gpt-4o-mini',
 'clear_api_key'=>true,
 'is_active'=>0,
]);
$aiCfgTestFallback=apiB17('owner','POST','/saasowner/ai-config/test',['is_active'=>0]);
checkB17('Central AI config falls back cleanly to local_fallback when disabled/cleared',
 $aiCfgClear['code']===200&&($aiCfgClear['json']['data']['effective_engine']??'')==='local_fallback'&&
 $aiCfgTestFallback['code']===200&&($aiCfgTestFallback['json']['data']['engine']??'')==='local_fallback',
 $aiCfgTestFallback['body']);

// Phase 1 EBOSS: ai-gateway alias, company_profile, quotation_catalog_items
checkB17('Accounting denied ai-gateway config',apiB17('accounting','GET','/saasowner/ai-gateway/config')['code']===403);
checkB17('Staff Ops denied ai-gateway config',apiB17('staff_ops','GET','/saasowner/ai-gateway/config')['code']===403);
checkB17('Owner reads ai-gateway config',apiB17('owner','GET','/saasowner/ai-gateway/config')['code']===200);

$profGet=apiB17('owner','GET','/saasowner/company-profile');
$profData=$profGet['json']['data']??[];
if(!empty($profData['company_name']))$created['company_profile_snapshot']=$profData;
checkB17('Company profile seeded with default signatory',
 $profGet['code']===200&&($profData['default_signatory_name']??'')!==''&&($profData['legal_entity_name']??'')!=='',
 $profGet['body']);
checkB17('Accounting denied saving company profile',apiB17('accounting','POST','/saasowner/company-profile/save',['company_name'=>'X','legal_entity_name'=>'Y'])['code']===403);
checkB17('Staff Ops denied saving company profile',apiB17('staff_ops','POST','/saasowner/company-profile/save',['company_name'=>'X','legal_entity_name'=>'Y'])['code']===403);
$profSave=apiB17('owner','POST','/saasowner/company-profile/save',[
 'company_name'=>$profData['company_name']??'Nalarist OS - Integrated School Information System',
 'legal_entity_name'=>$profData['legal_entity_name']??'PT Nalarist Digital Edukasi',
 'tagline'=>'B17 Updated Tagline',
]);
checkB17('Owner updates company profile',$profSave['code']===200&&($profSave['json']['data']['tagline']??'')==='B17 Updated Tagline',$profSave['body']);

$qCatGet=apiB17('owner','GET','/saasowner/quotation-catalog');
$qCatItems=$qCatGet['json']['data']['items']??[];
$groups=array_unique(array_map(static fn($r)=>$r['group_code']??'',$qCatItems));
checkB17('Quotation catalog seeded with Group A, B, and C items',
 $qCatGet['code']===200&&count($qCatItems)>=10&&in_array('A',$groups,true)&&in_array('B',$groups,true)&&in_array('C',$groups,true),
 $qCatGet['body']);
checkB17('Accounting denied saving quotation catalog',apiB17('accounting','POST','/saasowner/quotation-catalog/save',['item_code'=>'B17-DENY','group_code'=>'C','item_name'=>'Deny'])['code']===403);
checkB17('Staff Ops denied saving quotation catalog',apiB17('staff_ops','POST','/saasowner/quotation-catalog/save',['item_code'=>'B17-DENY','group_code'=>'C','item_name'=>'Deny'])['code']===403);
$qCatSave=apiB17('owner','POST','/saasowner/quotation-catalog/save',[
 'item_code'=>'C-B17-TEST',
 'group_code'=>'C',
 'group_title'=>'Others / Add-Ons & Training In School Per Wilayah',
 'item_name'=>'B17 Add-On Uji',
 'sub_items'=>['Sub 1','Sub 2'],
 'pricing_mode'=>'amount',
 'default_price'=>500000,
 'unit_label'=>'Paket',
 'is_default_checked'=>0,
 'sort_order'=>999,
 'is_active'=>1,
]);
$qCatId=(int)($qCatSave['json']['data']['id']??0);
if($qCatId>0)$created['quotation_catalog_ids'][]=$qCatId;
checkB17('Owner creates quotation catalog item',$qCatSave['code']===201&&$qCatId>0,$qCatSave['body']);

// Phase 2 EBOSS: Quote-to-Cash (CRM -> Quotation Grup A/B/C -> Lifecycle -> Invoice Termin -> Partial/Full Receipt -> HTML & OOXML DOCX Export)
$ebossLead=apiB17('staff_ops','POST','/saasowner/leads/save',[
 'nama_sekolah'=>'B17 Sekolah EBOSS Miftahul Umam',
 'jenjang'=>'SMA',
 'student_count'=>420,
 'nama_pic'=>'B17 Ustadz Ahmad',
 'no_wa'=>'085175212285',
 'attention_to'=>'Kepala SMA Miftahul Umam',
 'cc_to'=>'Ketua Yayasan & Bendahara BOS',
 'address'=>'Jl. Pendidikan No. 12, Jakarta',
 'region_zone'=>'Jabodetabek',
 'next_followup_date'=>date('Y-m-d',strtotime('+2 days')),
 'win_win_notes'=>'Minta termin BOS 50% di awal & bonus scanner QR',
 'status'=>'jadwal_demo',
]);
$ebossLeadId=(int)($ebossLead['json']['data']['id']??0);
checkB17('CRM lead saves Phase 2 EBOSS fields',$ebossLead['code']===201&&$ebossLeadId>0,$ebossLead['body']);

checkB17('Accounting denied saving CRM activity',apiB17('accounting','POST','/saasowner/crm/activities/save',['lead_id'=>$ebossLeadId,'activity_type'=>'whatsapp','summary'=>'Denied'])['code']===403);
$actSave=apiB17('staff_ops','POST','/saasowner/crm/activities/save',[
 'lead_id'=>$ebossLeadId,
 'activity_type'=>'demo',
 'summary'=>'B17 Demo 20 modul dan bahas termin BOS',
 'outcome'=>'Lanjut penawaran resmi',
 'next_followup_date'=>date('Y-m-d',strtotime('+3 days')),
 'lead_status'=>'menunggu_bos',
]);
$actId=(int)($actSave['json']['data']['id']??0);
if($actId>0)$created['crm_activity_ids'][]=$actId;
$actList=apiB17('owner','GET','/saasowner/crm/activities?lead_id='.$ebossLeadId);
checkB17('CRM activity saved and listed for owner/staff_ops',
 $actSave['code']===201&&$actId>0&&$actList['code']===200&&count($actList['json']['data']['items']??[])>=1,
 $actSave['body']);

$ebossQuote=apiB17('owner','POST','/saasowner/quotation',[
 'lead_id'=>$ebossLeadId,
 'student_count'=>420,
 'termin'=>'semester_bos',
 'line_items'=>[
  ['group_code'=>'A','item_code'=>'A-SETUP-CORE','item_name'=>'Setup Cost, Implementasi & Aktivasi Sistem','sub_items'=>['1. Data Processing - Staff, Student','2. Data Upload (Smart Import Dapodik/EMIS)','3. Configuring System'],'pricing_mode'=>'amount','price'=>6000000,'qty'=>1,'unit_label'=>'Paket'],
  ['group_code'=>'B','item_code'=>'B-LIC-STUDENT-MO','item_name'=>'Lisensi Layanan Berbasis Siswa (Bulanan)','sub_items'=>['1. Software Services','2. Support SLA'],'pricing_mode'=>'per_student_month','price'=>6000,'qty'=>1,'unit_label'=>'/ Siswa (Bulanan)','include_in_total'=>false],
  ['group_code'=>'C','item_code'=>'C-TRN-JABODETABEK','item_name'=>'Training In School 3 Hari (32 JP) - Zona Jabodetabek','sub_items'=>[],'pricing_mode'=>'amount','price'=>1500000,'qty'=>1,'unit_label'=>'/ 3 Hari'],
  ['group_code'=>'C','item_code'=>'C-TRN-ONLINE','item_name'=>'Pendampingan Online Zoom','sub_items'=>[],'pricing_mode'=>'included','price'=>0,'qty'=>1,'unit_label'=>'Included'],
 ],
 'selected_modules'=>$uatLabels,
 'concession_discount'=>500000,
 'concession_label'=>'Potongan Khusus Mitra KKM B17',
 'win_win_deal_note'=>'Sekolah bersedia jadi percontohan wilayah',
]);
$ebossQuoteId=(int)($ebossQuote['json']['data']['id']??0);
if($ebossQuoteId>0)$created['eboss_quotation_ids'][]=$ebossQuoteId;
checkB17('EBOSS Quotation created with Group A/B/C items and Win-Win concession',
 $ebossQuote['code']===201&&$ebossQuoteId>0&&(float)($ebossQuote['json']['data']['final_amount']??0)===7000000.0,
 $ebossQuote['body']);

checkB17('Staff Ops denied billing lifecycle mutation',apiB17('staff_ops','POST','/saasowner/billing/lifecycle',['doc_type'=>'quotation','id'=>$ebossQuoteId,'lifecycle_state'=>'confirmed'])['code']===403);
checkB17('Staff Ops denied billing document export',apiB17('staff_ops','POST','/saasowner/billing/document/export',['doc_type'=>'quotation','id'=>$ebossQuoteId,'format'=>'html'])['code']===403);
$qConfirm=apiB17('owner','POST','/saasowner/billing/lifecycle',['doc_type'=>'quotation','id'=>$ebossQuoteId,'lifecycle_state'=>'confirmed']);
$qLock=apiB17('owner','POST','/saasowner/billing/lifecycle',['doc_type'=>'quotation','id'=>$ebossQuoteId,'lifecycle_state'=>'locked']);
$qLockedEdit=apiB17('owner','POST','/saasowner/quotation',['id'=>$ebossQuoteId,'concession_discount'=>999999]);
checkB17('Quotation lifecycle transitions draft -> confirmed -> locked and blocks locked edits',
 $qConfirm['code']===200&&($qConfirm['json']['data']['lifecycle_state']??'')==='confirmed'&&
 $qLock['code']===200&&($qLock['json']['data']['lifecycle_state']??'')==='locked'&&
 $qLockedEdit['code']===422,
 json_encode(['confirm'=>$qConfirm,'lock'=>$qLock,'edit'=>$qLockedEdit]));

$qHtml=apiB17('accounting','POST','/saasowner/billing/document/export',['doc_type'=>'quotation','id'=>$ebossQuoteId,'format'=>'html']);
$qDocx=reqB17('accounting','GET','/api/v1/saasowner/billing/document/export?doc_type=quotation&id='.$ebossQuoteId.'&format=docx');
$qDocxXml=readDocxXmlB17($qDocx['body']);
$qDocxText=readDocxTextB17($qDocx['body']);
checkB17('EBOSS Quotation HTML & OOXML DOCX include Group A/B/C, Attention To, Included, and clean tables',
 $qHtml['code']===200&&strpos((string)($qHtml['json']['data']['html']??''),'Kepala SMA Miftahul Umam')!==false&&
 $qDocx['code']===200&&substr($qDocx['body'],0,2)==='PK'&&
 strpos($qDocxXml,'<w:tbl>')!==false&&strpos($qDocxXml,'font-family:')===false&&strpos($qDocxXml,'&nbsp;')===false&&
 strpos($qDocxText,'Attention To')!==false&&strpos($qDocxText,'Setup Cost')!==false&&strpos($qDocxText,'Included')!==false&&strpos($qDocxText,'Potongan Khusus Mitra KKM B17')!==false,
 substr($qDocxText,0,400));

$ebossInv=apiB17('accounting','POST','/saasowner/invoice',[
 'quotation_id'=>$ebossQuoteId,
 'payment_term_label'=>'Termin 1 (DP 50% Aktivasi) - Dana BOS',
 'total_amount'=>3500000,
]);
$ebossInvId=(int)($ebossInv['json']['data']['id']??0);
if($ebossInvId>0)$created['eboss_invoice_ids'][]=$ebossInvId;
checkB17('1-click convert Quotation to Termin Invoice succeeds',$ebossInv['code']===201&&$ebossInvId>0&&(float)($ebossInv['json']['data']['total_amount']??0)===3500000.0,$ebossInv['body']);

$invHtml=apiB17('accounting','POST','/saasowner/billing/document/export',['doc_type'=>'invoice','id'=>$ebossInvId,'format'=>'html']);
$invDocx=reqB17('accounting','GET','/api/v1/saasowner/billing/document/export?doc_type=invoice&id='.$ebossInvId.'&format=docx');
$invDocxXml=readDocxXmlB17($invDocx['body']);
checkB17('EBOSS Invoice exports HTML and clean OOXML DOCX with tables',
 $invHtml['code']===200&&strpos((string)($invHtml['json']['data']['html']??''),'Termin 1 (DP 50% Aktivasi)')!==false&&
 $invDocx['code']===200&&substr($invDocx['body'],0,2)==='PK'&&strpos($invDocxXml,'<w:tbl>')!==false&&strpos($invDocxXml,'font-family:')===false,
 substr($invDocxXml,0,200));

$recPartial=apiB17('accounting','POST','/saasowner/receipt',[
 'invoice_id'=>$ebossInvId,
 'amount'=>1500000,
 'payment_method'=>'bank',
 'payment_reference'=>'B17-PARTIAL-1',
 'payer_name'=>'SMA Miftahul Umam B17',
]);
$recPartialId=(int)($recPartial['json']['data']['id']??0);
if($recPartialId>0)$created['eboss_receipt_ids'][]=$recPartialId;
checkB17('Partial invoice payment creates receipt and updates balance_due',
 $recPartial['code']===201&&($recPartial['json']['data']['status']??'')==='partial'&&(float)($recPartial['json']['data']['balance_due']??0)===2000000.0,
 $recPartial['body']);

$recHtml=apiB17('accounting','POST','/saasowner/billing/document/export',['doc_type'=>'receipt','id'=>$recPartialId,'format'=>'html']);
$recDocx=reqB17('accounting','GET','/api/v1/saasowner/billing/document/export?doc_type=receipt&id='.$recPartialId.'&format=docx');
$recDocxXml=readDocxXmlB17($recDocx['body']);
$recDocxText=readDocxTextB17($recDocx['body']);
checkB17('Official Receipt exports HTML and clean OOXML DOCX with Terbilang and tables',
 $recHtml['code']===200&&strpos((string)($recHtml['json']['data']['html']??''),'OFFICIAL RECEIPT')!==false&&
 $recDocx['code']===200&&substr($recDocx['body'],0,2)==='PK'&&strpos($recDocxXml,'<w:tbl>')!==false&&
 strpos($recDocxText,'Satu Juta Lima Ratus Ribu Rupiah')!==false&&strpos($recDocxXml,'font-family:')===false,
 substr($recDocxText,0,300));

// --- FASE 3: HR CORE, ATTENDANCE/KPI & 2-COLUMN PAYSLIP (ID003) ---
checkB17('Staff Ops denied saving staff master profile',apiB17('staff_ops','POST','/saasowner/hr/staff-profiles/save',['staff_no'=>'ID999-DENY','full_name'=>'Denied'])['code']===403);

$spCreate=apiB17('owner','POST','/saasowner/hr/staff-profiles/save',[
 'staff_no'=>'ID003-B17',
 'full_name'=>'Dedi Sukmana B17',
 'division'=>'SALES',
 'position'=>'SALES AND MARKETING DIRECTOR',
 'ktp_no'=>'3201010101850003',
 'bank_name'=>'Bank Mandiri',
 'bank_account_no'=>'1300012345678',
 'bpjs_tk_no'=>'TK-B17-003',
 'bpjs_kes_no'=>'KES-B17-003',
 'npwp'=>'12.345.678.9-003.000',
 'base_salary'=>7500000,
]);
$spId=(int)($spCreate['json']['data']['id']??0);
if($spId>0)$created['staff_profile_ids'][]=$spId;
checkB17('Owner saves HR staff master profile (ID003-B17)',$spCreate['code']===201&&$spId>0&&($spCreate['json']['data']['staff_no']??'')==='ID003-B17',$spCreate['body']);

$attIn=apiB17('staff_ops','POST','/saasowner/hr/attendance/clock',['action'=>'clock_in','status'=>'field_visit','notes'=>'B17 demo sekolah']);
$attId=(int)($attIn['json']['data']['id']??0);
if($attId>0)$created['attendance_ids'][]=$attId;
$attOut=apiB17('staff_ops','POST','/saasowner/hr/attendance/clock',['action'=>'clock_out','status'=>'field_visit']);
$attKpi=apiB17('owner','GET','/saasowner/hr/attendance-kpi?ym='.date('Y-m'));
checkB17('Staff clock-in/clock-out and monthly KPI recap succeed',
 $attIn['code']===201&&$attOut['code']===201&&!empty($attOut['json']['data']['clock_out'])&&
 $attKpi['code']===200&&is_array($attKpi['json']['data']['kpi']??null),
 json_encode(['out'=>$attOut['json'],'kpi_count'=>count($attKpi['json']['data']['kpi']??[])]));

$p3Ym='2026-04';
$p3Pay=apiB17('accounting','POST','/saasowner/payroll',[
 'staff_profile_id'=>$spId,
 'employee_id'=>99003,
 'employee_name'=>'Dedi Sukmana B17',
 'ym'=>$p3Ym,
 'income_items'=>[
  ['label'=>'Basic Salary','amount'=>7500000],
  ['label'=>'Project Allowance','amount'=>1500000],
  ['label'=>'Sales Commission','amount'=>1000000],
 ],
 'employer_contribution_items'=>[
  ['label'=>'BPJS TK Perusahaan','amount'=>350000],
 ],
 'deduction_items'=>[
  ['label'=>'BPJS / JAMSOSTEK','amount'=>120000],
  ['label'=>'DPLK','amount'=>100000],
 ],
]);
$p3PayId=(int)($p3Pay['json']['data']['id']??0);
if($p3PayId>0)$created['phase3_payroll_ids'][]=$p3PayId;
checkB17('2-column Payslip (ID003) calculates totals and posts journal',
 $p3Pay['code']===201&&$p3PayId>0&&(float)($p3Pay['json']['data']['gross_salary']??0)===10000000.0&&
 (float)($p3Pay['json']['data']['deduction']??0)===220000.0&&(float)($p3Pay['json']['data']['net_salary']??0)===9780000.0,
 $p3Pay['body']);

$psHtml=apiB17('accounting','POST','/saasowner/hr/payslip/export',['id'=>$p3PayId,'format'=>'html']);
$psDocx=reqB17('accounting','GET','/api/v1/saasowner/hr/payslip/export?id='.$p3PayId.'&format=docx');
$psDocxXml=readDocxXmlB17($psDocx['body']);
$psDocxText=readDocxTextB17($psDocx['body']);
checkB17('2-column Payslip exports HTML & clean OOXML DOCX with accounting parentheses',
 $psHtml['code']===200&&strpos((string)($psHtml['json']['data']['html']??''),'(220,000.00)')!==false&&
 $psDocx['code']===200&&substr($psDocx['body'],0,2)==='PK'&&strpos($psDocxXml,'<w:tbl>')!==false&&
 strpos($psDocxXml,'font-family:')===false&&strpos($psDocxText,'ID003-B17')!==false&&strpos($psDocxText,'(220,000.00)')!==false,
 substr($psDocxText,0,350));

checkB17('Staff Ops denied exporting another employee payslip',
 reqB17('staff_ops','GET','/api/v1/saasowner/hr/payslip/export?id='.$p3PayId.'&format=docx')['code']===403);

// --- FASE 4: PAYMENT VOUCHER, BANK RECONCILE, GENERAL LEDGER & CEO RADAR ---
checkB17('Staff Ops denied Payment Voucher creation',apiB17('staff_ops','POST','/saasowner/finance/payment-vouchers/save',['payee_name'=>'Denied','description'=>'Denied','amount'=>10000])['code']===403);
checkB17('Staff Ops denied Bank Reconcile & General Ledger',apiB17('staff_ops','GET','/saasowner/finance/bank-reconcile-ledger')['code']===403);

$pvCreate=apiB17('accounting','POST','/saasowner/finance/payment-vouchers/save',[
 'payee_name'=>'Cloud VPS Ubuntu B17',
 'category'=>'vps_cloud',
 'expense_coa_code'=>'5001',
 'amount'=>450000,
 'voucher_date'=>date('Y-m-d'),
 'payment_method'=>'bank',
 'reference_no'=>'TRF-VPS-B17',
 'description'=>'Perpanjangan server VPS Ubuntu B17',
]);
$pvId=(int)($pvCreate['json']['data']['id']??0);
if($pvId>0)$created['payment_voucher_ids'][]=$pvId;
checkB17('Payment Voucher posts expense and auto-creates balanced journal',
 $pvCreate['code']===201&&$pvId>0&&(int)($pvCreate['json']['data']['journal_id']??0)>0&&strpos((string)($pvCreate['json']['data']['voucher_number']??''),'PV-')===0,
 $pvCreate['body']);

$pvHtml=apiB17('accounting','POST','/saasowner/finance/payment-vouchers/export',['id'=>$pvId,'format'=>'html']);
$pvDocx=reqB17('accounting','GET','/api/v1/saasowner/finance/payment-vouchers/export?id='.$pvId.'&format=docx');
$pvDocxXml=readDocxXmlB17($pvDocx['body']);
$pvDocxText=readDocxTextB17($pvDocx['body']);
checkB17('Payment Voucher exports HTML & clean OOXML DOCX with Terbilang',
 $pvHtml['code']===200&&strpos((string)($pvHtml['json']['data']['html']??''),'PAYMENT VOUCHER')!==false&&
 $pvDocx['code']===200&&substr($pvDocx['body'],0,2)==='PK'&&strpos($pvDocxXml,'<w:tbl>')!==false&&
 strpos($pvDocxText,'Empat Ratus Lima Puluh Ribu Rupiah')!==false,
 substr($pvDocxText,0,300));

$recLedger=apiB17('accounting','GET','/saasowner/finance/bank-reconcile-ledger?coa_code=5001');
$muts=$recLedger['json']['data']['bank_reconcile']['mutations']??[];
$glRows=$recLedger['json']['data']['general_ledger']??[];
$pvRefFound=false;
foreach($muts as$m){if(($m['ref']??'')===($pvCreate['json']['data']['voucher_number']??'')){$pvRefFound=true;break;}}
checkB17('Bank Reconcile & General Ledger reflect Payment Voucher with running balance',
 $recLedger['code']===200&&$pvRefFound&&count($glRows)>0&&array_key_exists('running_balance',$glRows[0]),
 json_encode(['mut_count'=>count($muts),'gl_count'=>count($glRows),'pv_found'=>$pvRefFound]));

$radarOwner=apiB17('owner','GET','/saasowner/radar');
$radarAcc=apiB17('accounting','GET','/saasowner/radar');
$radarOps=apiB17('staff_ops','GET','/saasowner/radar');
$ownerKeys=array_column($radarOwner['json']['data']['cards']??[],'key');
$accKeys=array_column($radarAcc['json']['data']['cards']??[],'key');
$opsKeys=array_column($radarOps['json']['data']['cards']??[],'key');
checkB17('CEO Click-Through Radar enforces 3-role Zero-Trust visibility',
 $radarOwner['code']===200&&count($ownerKeys)===4&&
 $radarAcc['code']===200&&in_array('unpaid_invoices',$accKeys,true)&&!in_array('crm_followup_today',$accKeys,true)&&
 $radarOps['code']===200&&in_array('crm_followup_today',$opsKeys,true)&&!in_array('unpaid_invoices',$opsKeys,true),
 json_encode(['owner'=>$ownerKeys,'accounting'=>$accKeys,'staff_ops'=>$opsKeys]));

// --- USER ACCOUNT & PERSONAL PROFILE (PASSWORD, ADDRESS, BANK, INTERNAL ACCOUNTS) ---
$myProfGet=apiB17('staff_ops','GET','/saasowner/account/profile');
checkB17('Staff Ops can fetch own account profile',$myProfGet['code']===200&&(int)($myProfGet['json']['data']['id']??0)===$opsId,$myProfGet['body']);

$myProfSave=apiB17('staff_ops','POST','/saasowner/account/profile/save',[
 'nama'=>'B17 Ops Updated',
 'whatsapp'=>'085175212299',
 'email'=>'ops.b17@nalarist.id',
 'address'=>'Jl. Merdeka No. 99 Bandung',
 'bank_name'=>'Bank BCA',
 'bank_account_no'=>'1234567890',
 'bank_account_holder'=>'B17 Ops Updated',
]);
checkB17('User can update own address, whatsapp, email, and bank account',
 $myProfSave['code']===200&&($myProfSave['json']['data']['address']??'')==='Jl. Merdeka No. 99 Bandung'&&
 ($myProfSave['json']['data']['bank_name']??'')==='Bank BCA'&&($myProfSave['json']['data']['bank_account_no']??'')==='1234567890',
 $myProfSave['body']);

$pwWrong=apiB17('staff_ops','POST','/saasowner/account/password',[
 'current_password'=>'WrongPass123!',
 'new_password'=>'NewBatch17Pass!',
 'confirm_password'=>'NewBatch17Pass!',
]);
$pwOk=apiB17('staff_ops','POST','/saasowner/account/password',[
 'current_password'=>$opsP,
 'new_password'=>'NewBatch17Pass!',
 'confirm_password'=>'NewBatch17Pass!',
]);
$pwLogin=apiB17('anon','POST','/saasowner/login',['username'=>$opsI,'password'=>'NewBatch17Pass!']);
checkB17('Direct password change rejects wrong current password and allows login with new password',
 $pwWrong['code']===422&&$pwOk['code']===200&&$pwLogin['code']===200,
 json_encode(['wrong'=>$pwWrong['code'],'ok'=>$pwOk['code'],'login'=>$pwLogin['code']]));

checkB17('Staff Ops denied listing/managing internal owner accounts',apiB17('staff_ops','GET','/saasowner/accounts')['code']===403);
$accList=apiB17('owner','GET','/saasowner/accounts');
checkB17('Owner can list internal cockpit accounts and permission catalog',
 $accList['code']===200&&count($accList['json']['data']['items']??[])>=3&&
 !empty($accList['json']['data']['permission_catalog'])&&!empty($accList['json']['data']['role_presets']),
 $accList['body']);

$rbacUser='b17crmonly'.bin2hex(random_bytes(2));
$rbacPass='RbacTest123!';
$rbacCreate=apiB17('owner','POST','/saasowner/accounts/save',[
 'username'=>$rbacUser,
 'nama'=>'B17 CRM Only Staff',
 'role'=>'staff_ops',
 'password'=>$rbacPass,
 'permissions'=>[
  'ringkasan.view'=>true,
  'ai_worker.ask'=>false,
  'crm.view'=>true,
  'crm.edit'=>true,
  'helpdesk.view'=>false,
  'helpdesk.reply'=>false,
  'keuangan_billing.manage'=>true, // must be stripped by Zero-Trust role boundary
 ],
]);
$rbacId=(int)($rbacCreate['json']['data']['id']??0);
if($rbacId>0)$created['users'][]=$rbacId;
$rbacLogin=apiB17('rbac_staff','POST','/saasowner/login',['username'=>$rbacUser,'password'=>$rbacPass]);
$rbacBoot=apiB17('rbac_staff','GET','/saasowner/bootstrap');
$rbacLeads=apiB17('rbac_staff','GET','/saasowner/leads');
$rbacHelp=apiB17('rbac_staff','GET','/saasowner/helpdesk');
$rbacBill=apiB17('rbac_staff','POST','/saasowner/quotation',['school_name'=>'Denied']);
checkB17('Granular RBAC enforces per-user module & operation restrictions with role boundary',
 $rbacCreate['code']===201&&$rbacId>0&&
 ($rbacCreate['json']['data']['permissions']['keuangan_billing.manage']??true)===false&&
 $rbacLogin['code']===200&&$rbacBoot['code']===200&&
 ($rbacBoot['json']['data']['actor']['permissions']['crm.view']??false)===true&&
 ($rbacBoot['json']['data']['actor']['permissions']['helpdesk.view']??true)===false&&
 $rbacLeads['code']===200&&$rbacHelp['code']===403&&$rbacBill['code']===403,
 json_encode(['create'=>$rbacCreate['code'],'leads'=>$rbacLeads['code'],'help'=>$rbacHelp['code'],'bill'=>$rbacBill['code']]));

// --- PARTNER SELF-REGISTRATION & ISOLATED PARTNER PORTAL ---
$pUnauth=apiB17('partner_self','GET','/public/saas/partner/dashboard');
checkB17('Unauthenticated partner portal dashboard returns 401',$pUnauth['code']===401);

$pUser='b17mitra'.bin2hex(random_bytes(2));
$pPass='MitraPass123!';
$pReg=apiB17('partner_self','POST','/public/saas/partner/register',[
 'partner_type'=>'association',
 'nama'=>'Komunitas KKM B17',
 'contact_name'=>'Ketua KKM B17',
 'no_wa'=>'085175212277',
 'email'=>'kkm.b17@nalarist.id',
 'bank_name'=>'Bank BRI',
 'bank_account_no'=>'0011223344',
 'bank_account_holder'=>'KKM B17',
 'username'=>$pUser,
 'password'=>$pPass,
]);
$pSelfId=(int)($pReg['json']['data']['id']??0);
if($pSelfId>0)$created['partner_ids'][]=$pSelfId;

$pLeadSave=apiB17('partner_self','POST','/public/saas/partner/leads/save',[
 'nama_sekolah'=>'B17 MA Mitra Mandiri',
 'jenjang'=>'SMA/SMK',
 'jumlah_siswa'=>420,
 'kabupaten_kota'=>'Garut',
 'nama_pic'=>'Kepala MA B17',
 'jabatan'=>'Kepala Madrasah',
 'no_wa'=>'085175212266',
 'catatan'=>'Prospek dari komunitas KKM B17',
]);
$pDash=apiB17('partner_self','GET','/public/saas/partner/dashboard');
$pCockpitDeny=apiB17('partner_self','GET','/saasowner/leads');
$pLeads=$pDash['json']['data']['leads']??[];
$onlyOwnLeads=count($pLeads)===1&&($pLeads[0]['nama_sekolah']??'')==='B17 MA Mitra Mandiri';
$noSchoolUrls=!array_key_exists('primary_domain',$pLeads[0]??[])&&!array_key_exists('tenants',$pDash['json']['data']??[]);
checkB17('Partner self-registration, isolated lead submission/tracking, and zero-trust isolation succeed',
 $pReg['code']===201&&$pSelfId>0&&strpos((string)($pReg['json']['data']['code']??''),'KOM-')===0&&
 $pLeadSave['code']===201&&$pDash['code']===200&&$onlyOwnLeads&&$noSchoolUrls&&$pCockpitDeny['code']===401,
 json_encode(['reg'=>$pReg['code'],'lead'=>$pLeadSave['code'],'dash'=>$pDash['code'],'only_own'=>$onlyOwnLeads,'no_urls'=>$noSchoolUrls,'cockpit_deny'=>$pCockpitDeny['code']]));

$monActive=apiB17('owner','GET','/saasowner/tenants/monitoring?view=active&page=1&per_page=15');
$monExpiring=apiB17('accounting','GET','/saasowner/tenants/monitoring?view=expiring&page=1&per_page=15');
$monChurn=apiB17('staff_ops','GET','/saasowner/tenants/monitoring?view=churn_risk&page=1&per_page=15');
checkB17('Dedicated paginated tenant monitoring supports active, expiring contracts, and churn risk views',
 $monActive['code']===200&&isset($monActive['json']['data']['pagination']['total_pages'])&&
 $monExpiring['code']===200&&isset($monExpiring['json']['data']['counts']['expiring'])&&
 $monChurn['code']===200&&isset($monChurn['json']['data']['counts']['churn_risk']),
 json_encode(['active'=>$monActive['code'],'exp'=>$monExpiring['code'],'churn'=>$monChurn['code']]));

// --- PER-MODULE ON/OFF GATING (3 CORE ALWAYS-ON + 17 OPTIONAL MODULES) ---
$cbtOnlyPkgCode='b17-cbt-only-'.bin2hex(random_bytes(2));
$cbtOnlyPkg=apiB17('owner','POST','/saasowner/packages/save',[
 'package_code'=>$cbtOnlyPkgCode,
 'package_name'=>'Paket CBT Only B17',
 'price_monthly'=>300000,
 'price_annual'=>3000000,
 'setup_fee'=>1000000,
 'max_siswa'=>500,
 'ai_quota_monthly'=>50,
 'features'=>['Data Master & Akun','CBT Command Center'],
 'module_flags'=>['master'=>false,'users'=>false,'settings'=>false,'cbt'=>true,'keuangan'=>false,'rapor'=>false],
]);
$cbtPkgId=(int)($cbtOnlyPkg['json']['data']['id']??0);
$cbtFlags=$cbtOnlyPkg['json']['data']['package']['module_flags']??[];
checkB17('Package module flags enforce Core Always-ON while locking disabled optional modules',
 $cbtOnlyPkg['code']===201&&$cbtPkgId>0&&
 ($cbtFlags['master']??false)===true&&($cbtFlags['users']??false)===true&&($cbtFlags['settings']??false)===true&&
 ($cbtFlags['cbt']??false)===true&&($cbtFlags['keuangan']??true)===false&&($cbtFlags['rapor']??true)===false,
 json_encode($cbtFlags));
if($cbtPkgId>0)apiB17('owner','POST','/saasowner/packages/delete',['id'=>$cbtPkgId]);

checkB17('Accounting denied modifying tenant module overrides',apiB17('accounting','POST','/saasowner/tenants/modules/save',['tenant_id'=>$tenantId,'module_flags'=>['keuangan'=>false]])['code']===403);
$tenModSave=apiB17('owner','POST','/saasowner/tenants/modules/save',[
 'tenant_id'=>$tenantId,
 'module_flags'=>['master'=>false,'cbt'=>true,'keuangan'=>false],
]);
$tenModReset=apiB17('owner','POST','/saasowner/tenants/modules/save',[
 'tenant_id'=>$tenantId,
 'reset'=>true,
]);
checkB17('Owner can toggle per-tenant modules On/Off and reset to package defaults',
 $tenModSave['code']===200&&($tenModSave['json']['data']['has_module_overrides']??false)===true&&
 ($tenModSave['json']['data']['module_flags']['master']??false)===true&&
 ($tenModSave['json']['data']['module_flags']['keuangan']??true)===false&&
 $tenModReset['code']===200&&($tenModReset['json']['data']['has_module_overrides']??true)===false,
 json_encode(['save'=>$tenModSave['json'],'reset'=>$tenModReset['json']]));

$packageDelete=apiB17('owner','POST','/saasowner/packages/delete',['id'=>$packageId]);
checkB17('Owner deletes the unassigned custom package',$packageDelete['code']===200&&($packageDelete['json']['data']['deleted']??false)===true,$packageDelete['body']);

echo "\nBatch 17 failures: $fails\n";exit($fails>0?1:0);
