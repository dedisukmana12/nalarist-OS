<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Tenant_migration_runner.php';
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Public_exception.php';
require_once __DIR__ . '/../libraries/Saas_backoffice_service.php';
require_once __DIR__ . '/../libraries/Saas_accounting_service.php';
require_once __DIR__ . '/../libraries/Saas_legal_doc_service.php';
require_once __DIR__ . '/../libraries/Demo_school_seeder_service.php';
require_once __DIR__ . '/../libraries/Legacy_garuda_migrator_service.php';
require_once __DIR__ . '/../libraries/Fcm_push_service.php';
require_once __DIR__ . '/../libraries/Maintenance_automation_service.php';
require_once __DIR__ . '/../libraries/Android_build_job_service.php';
require_once __DIR__ . '/../libraries/R2_storage_service.php';

class Api_v1_saasowner extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody=null;
    protected $authUser=null;

    public function __construct()
    {
        parent::__construct();
        if (!defined('NOS_IS_OWNER') || NOS_IS_OWNER !== true) {
            $this->output->set_status_header(404)->set_content_type('application/json')->set_output('{"success":false,"code":"NOT_FOUND","message":"Endpoint tidak ditemukan."}')->_display();
            exit;
        }
        $this->load->library('Saas_backoffice_service',null,'saas_backoffice');
        $this->load->library('Saas_accounting_service',null,'saas_accounting');
        $this->load->library('Saas_legal_doc_service',null,'saas_legal');
        $this->load->library('Demo_school_seeder_service',null,'demo_seeder');
        $this->load->library('Legacy_garuda_migrator_service',null,'garuda_migrator');
        $this->load->library('Fcm_push_service',null,'fcm_push');
        $this->load->library('Maintenance_automation_service',null,'maintenance');
        $this->authorizeEndpointRole();
    }

    protected function authorizeEndpointRole(): void
    {
        $method=(string)$this->router->fetch_method();
        if(in_array($method,['login','forgotPasswordRequest','forgotPasswordStatus','forgotPasswordReset'],true))return;

        $roles=[
            'bootstrap'=>['owner','accounting','staff_ops'],
            'auditLogs'=>['owner','accounting'],
            'serverHealth'=>['owner'],
            'aiCreditTopup'=>['owner','accounting'],
            'packages'=>['owner'],
            'packageSave'=>['owner'],
            'packageToggle'=>['owner'],
            'packageDelete'=>['owner'],
            'tenantOptions'=>['owner'],
            'tenantProvision'=>['owner'],
            'ownerWhatsappUsers'=>['owner'],
            'ownerWhatsappSave'=>['owner'],
            'leads'=>['owner','staff_ops'],
            'leadSave'=>['owner','staff_ops'],
            'leadDetail'=>['owner','staff_ops'],
            'leadFollowup'=>['owner','staff_ops'],
            'partners'=>['owner','accounting'],
            'partnerSave'=>['owner','accounting'],
            'helpdesk'=>['owner','staff_ops'],
            'ticketSave'=>['owner','staff_ops'],
            'helpdeskMessages'=>['owner','staff_ops'],
            'helpdeskMessage'=>['owner','staff_ops'],
            'quotation'=>['owner','accounting'],
            'invoice'=>['owner','accounting'],
            'receipt'=>['owner','accounting'],
            'partnerCommissions'=>['owner','accounting'],
            'commissionPayout'=>['owner','accounting'],
            'commissionPartnerPayout'=>['owner','accounting'],
            'travelRequest'=>['owner','accounting','staff_ops'],
            'travelPay'=>['owner','accounting'],
            'travelLpj'=>['owner','accounting','staff_ops'],
            'travelSettlement'=>['owner','accounting'],
            'payroll'=>['owner','accounting'],
            'profitLoss'=>['owner','accounting'],
            'balanceSheet'=>['owner','accounting'],
            'tax'=>['owner','accounting'],
            'journals'=>['owner','accounting'],
            'legalGenerate'=>['owner','accounting'],
            'legalList'=>['owner','accounting'],
            'legalDetail'=>['owner','accounting'],
            'legalStatus'=>['owner','accounting'],
            'legalArchive'=>['owner','accounting'],
            'legalDocx'=>['owner','accounting'],
            'impersonate'=>['owner'],
            'migrationRun'=>['owner'],
            'impactReport'=>['owner','staff_ops'],
            'suspendLifecycle'=>['owner'],
            'demoReset'=>['owner'],
            'garudaPreview'=>['owner'],
            'garudaImport'=>['owner'],
            'maintenanceStatus'=>['owner'],
            'maintenanceBackup'=>['owner'],
            'maintenanceCleanup'=>['owner'],
            'maintenanceDomainCache'=>['owner'],
            'maintenanceDbclearRequest'=>['owner'],
            'maintenanceDbclearExecute'=>['owner'],
            'maintenanceArchive'=>['owner'],
            'aiWorkerKnowledge'=>['owner','accounting','staff_ops'],
            'aiWorkerKnowledgeSave'=>['owner'],
            'aiWorkerAsk'=>['owner','accounting','staff_ops'],
            'aiConfig'=>['owner'],
            'aiConfigSave'=>['owner'],
            'aiConfigTest'=>['owner'],
            'companyProfile'=>['owner','accounting','staff_ops'],
            'companyProfileSave'=>['owner'],
            'quotationCatalog'=>['owner','accounting'],
            'quotationCatalogSave'=>['owner'],
            'crmActivities'=>['owner','staff_ops'],
            'crmActivitiesSave'=>['owner','staff_ops'],
            'billingLifecycle'=>['owner','accounting'],
            'billingDocumentExport'=>['owner','accounting'],
            'hrStaffProfiles'=>['owner','accounting','staff_ops'],
            'hrStaffProfileSave'=>['owner','accounting'],
            'hrAttendanceKpi'=>['owner','accounting','staff_ops'],
            'hrAttendanceClock'=>['owner','accounting','staff_ops'],
            'hrPayrolls'=>['owner','accounting','staff_ops'],
            'hrPayslipExport'=>['owner','accounting','staff_ops'],
            'paymentVouchers'=>['owner','accounting'],
            'paymentVoucherSave'=>['owner','accounting'],
            'paymentVoucherExport'=>['owner','accounting'],
            'bankReconcileLedger'=>['owner','accounting'],
            'radar'=>['owner','accounting','staff_ops'],
            'accountProfile'=>['owner','accounting','staff_ops'],
            'accountProfileSave'=>['owner','accounting','staff_ops'],
            'accountAvatarUpload'=>['owner','accounting','staff_ops'],
            'accountPasswordChange'=>['owner','accounting','staff_ops'],
            'ownerAccounts'=>['owner'],
            'ownerAccountSave'=>['owner'],
            'tenantMonitoring'=>['owner','accounting','staff_ops'],
            'tenantModulesSave'=>['owner'],
            'addonIntelligencePrompt'=>['owner','accounting','staff_ops'],
            'addonPackageToggle'=>['owner'],
            'addonTenantToggle'=>['owner'],
            'addonBlueprintSave'=>['owner'],
            'addonBlueprintToggle'=>['owner'],
            // NOS-P3-01
            'modulePresets'=>['owner'],
            'applyModulePreset'=>['owner'],
            // NOS-P3-02
            'listYayasan'=>['owner'],
            'createYayasan'=>['owner'],
            'assignTenantYayasan'=>['owner'],
            'yayasanRollup'=>['owner'],
            // WF-06 Android Build
            'triggerAndroidBuild'=>['owner'],
            'androidBuildStatus'=>['owner'],
            // WF-07 Android Build Worker
            'retryAndroidBuild'=>['owner'],
            // Messenger Tahap 5 — Owner CRM Panel
            'crmMoments'=>['owner'],
            'crmActions'=>['owner'],
            'crmHistory'=>['owner'],
        ];

        $methodPermissions=[
            'auditLogs'=>'audit.view',
            'aiCreditTopup'=>'keuangan_akuntansi.view',
            'leads'=>'crm.view',
            'leadDetail'=>'crm.view',
            'leadSave'=>'crm.edit',
            'leadFollowup'=>'crm.edit',
            'crmActivities'=>'crm.view',
            'crmActivitiesSave'=>'crm.edit',
            'helpdesk'=>'helpdesk.view',
            'helpdeskMessages'=>'helpdesk.view',
            'ticketSave'=>'helpdesk.reply',
            'helpdeskMessage'=>'helpdesk.reply',
            'partners'=>'mitra.view',
            'partnerCommissions'=>'mitra.view',
            'partnerSave'=>'mitra.manage',
            'commissionPayout'=>'mitra.payout',
            'commissionPartnerPayout'=>'mitra.payout',
            'quotation'=>'keuangan_billing.manage',
            'invoice'=>'keuangan_billing.manage',
            'receipt'=>'keuangan_billing.manage',
            'billingLifecycle'=>'keuangan_billing.manage',
            'billingDocumentExport'=>'keuangan_billing.manage',
            'quotationCatalog'=>'keuangan_billing.view',
            'travelRequest'=>'keuangan_kasbon.request',
            'travelLpj'=>'keuangan_kasbon.request',
            'travelPay'=>'keuangan_kasbon.approve',
            'travelSettlement'=>'keuangan_kasbon.approve',
            'payroll'=>'keuangan_payroll.manage',
            'hrStaffProfileSave'=>'keuangan_payroll.manage',
            'hrStaffProfiles'=>'keuangan_payroll.self',
            'hrAttendanceKpi'=>'keuangan_payroll.self',
            'hrAttendanceClock'=>'keuangan_payroll.self',
            'hrPayrolls'=>'keuangan_payroll.self',
            'hrPayslipExport'=>'keuangan_payroll.self',
            'paymentVouchers'=>'keuangan_akuntansi.view',
            'paymentVoucherSave'=>'keuangan_akuntansi.post',
            'paymentVoucherExport'=>'keuangan_akuntansi.view',
            'bankReconcileLedger'=>'keuangan_akuntansi.view',
            'profitLoss'=>'keuangan_akuntansi.view',
            'balanceSheet'=>'keuangan_akuntansi.view',
            'tax'=>'keuangan_akuntansi.view',
            'journals'=>'keuangan_akuntansi.view',
            'legalList'=>'legal.view',
            'legalDetail'=>'legal.view',
            'legalDocx'=>'legal.view',
            'legalGenerate'=>'legal.generate',
            'legalStatus'=>'legal.generate',
            'legalArchive'=>'legal.generate',
            'aiWorkerAsk'=>'ai_worker.ask',
            'tenantMonitoring'=>'ringkasan.view',
        ];

        try {
            $actor=$this->actor();
            $this->saas_backoffice->assertRole($actor,$roles[$method]??['owner']);
            if(isset($methodPermissions[$method])){
                $this->saas_backoffice->assertPermission($actor,$methodPermissions[$method]);
            }
        } catch(RuntimeException$e) {
            if($e->getMessage()==='UNAUTHENTICATED')$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');
            if($e->getMessage()==='FORBIDDEN')$this->sendError(403,'FORBIDDEN','Role internal tidak diizinkan melakukan aksi ini.');
            throw$e;
        }
    }

    protected function requirePost(): void
    {
        if($this->input->method()!=='post')$this->sendError(405,'METHOD_NOT_ALLOWED','Gunakan metode POST.');
    }

    protected function actor(): object
    {
        $id=(int)$this->session->userdata('nos_saas_owner_id');
        if($id<=0)throw new RuntimeException('UNAUTHENTICATED');
        $actor=$this->saas_backoffice->ownerActor($id);
        if(!$actor){
            $this->session->unset_userdata(['nos_saas_owner_id','nos_saas_owner_role','nos_saas_owner_nama']);
            throw new RuntimeException('UNAUTHENTICATED');
        }
        $this->session->set_userdata(['nos_saas_owner_role'=>$actor->role,'nos_saas_owner_nama'=>$actor->nama]);
        return $actor;
    }

    protected function requireBackofficeRole(array $roles): object
    {
        try{
            $actor=$this->actor();
            $this->saas_backoffice->assertRole($actor,$roles);
            return$actor;
        }catch(RuntimeException$e){
            if($e->getMessage()==='UNAUTHENTICATED')$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');
            if($e->getMessage()==='FORBIDDEN')$this->sendError(403,'FORBIDDEN','Role internal tidak diizinkan melakukan aksi ini.');
            throw$e;
        }
    }

    protected function respond(callable$c,string$message='OK',int$code=200): void
    {
        try{$this->sendSuccess($c(),$message,[],$code);}
        catch(RuntimeException$e){
            if($e->getMessage()==='UNAUTHENTICATED')$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');
            if($e->getMessage()==='FORBIDDEN')$this->sendError(403,'FORBIDDEN','Role internal tidak diizinkan melakukan aksi ini.');
            $this->sendError(422,'VALIDATION_ERROR',$e->getMessage());
        }catch(Throwable$e){log_message('error','Api_v1_saasowner: '.$e->getMessage());$this->sendError(500,'INTERNAL_ERROR','Operasi backoffice SaaS gagal diproses.');}
    }

    protected function respondPasswordReset(callable$c,string$message,int$code=200): void
    {
        try{$this->sendSuccess($c(),$message,[],$code);}
        catch(Public_exception$e){$this->sendError($e->httpStatus(),$e->errorCode(),$e->getMessage());}
        catch(RuntimeException$e){$this->sendError(422,'VALIDATION_ERROR',$e->getMessage());}
        catch(Throwable$e){log_message('error','Api_v1_saasowner password reset: '.$e->getMessage());$this->sendError(500,'INTERNAL_ERROR','Operasi reset password gagal diproses.');}
    }

    public function login()
    {
        $this->requirePost();$in=$this->getJsonInput();
        $username=(string)($in['username']??'');
        try{$rateKey=$this->saas_backoffice->checkOwnerLoginRateLimit($username,(string)$this->input->ip_address());}
        catch(Public_exception$e){$this->sendError($e->httpStatus(),$e->errorCode(),$e->getMessage());}
        $user=$this->saas_backoffice->authenticate($username,(string)($in['password']??''));
        if(!$user){
            $this->saas_backoffice->recordOwnerLoginFailure($rateKey);
            $this->sendError(401,'UNAUTHENTICATED','Username atau password cockpit SaaS salah.');
        }
        $this->saas_backoffice->clearOwnerLoginFailures($rateKey);
        $this->session->sess_regenerate(true);
        $this->session->set_userdata(['nos_saas_owner_id'=>(int)$user->id,'nos_saas_owner_role'=>$user->role,'nos_saas_owner_nama'=>$user->nama]);
        $this->sendSuccess(['id'=>(int)$user->id,'role'=>$user->role,'nama'=>$user->nama],'Login cockpit SaaS berhasil.');
    }

    public function forgotPasswordRequest()
    {
        $this->requirePost();$in=$this->getJsonInput();
        $this->respondPasswordReset(function()use($in){
            $result=$this->saas_backoffice->requestOwnerPasswordReset((string)($in['username']??''),(string)($in['whatsapp']??''),(string)$this->input->ip_address());
            if(($result['state']??'')==='pairing'){
                $challengeToken=bin2hex(random_bytes(32));
                $this->session->sess_regenerate(true);
                $this->session->set_userdata([
                    'saas_owner_reset_challenge_hash'=>hash('sha256',$challengeToken),
                    'saas_owner_reset_owner_id'=>(int)$result['owner_user_id'],
                    'saas_owner_reset_expires_at'=>time()+300,
                    'saas_owner_reset_otp_sent'=>false,
                ]);
                unset($result['owner_user_id']);
                $result['challenge_token']=$challengeToken;
            }
            return$result;
        },'Ikuti langkah pada layar untuk menautkan WhatsApp khusus NOS.',201);
    }

    public function forgotPasswordStatus()
    {
        $this->requirePost();$in=$this->getJsonInput();
        $this->respondPasswordReset(function()use($in){
            $challengeToken=(string)($in['challenge_token']??'');
            $storedHash=(string)$this->session->userdata('saas_owner_reset_challenge_hash');
            $expiresAt=(int)$this->session->userdata('saas_owner_reset_expires_at');
            $ownerUserId=(int)$this->session->userdata('saas_owner_reset_owner_id');
            if($challengeToken===''||$storedHash===''||$ownerUserId<1||!hash_equals($storedHash,hash('sha256',$challengeToken))){
                throw new Public_exception('Sesi pemulihan tidak valid. Mulai ulang proses.',401,'OWNER_RECOVERY_CHALLENGE_INVALID');
            }
            if($expiresAt<time()){
                $this->session->unset_userdata(['saas_owner_reset_challenge_hash','saas_owner_reset_owner_id','saas_owner_reset_expires_at','saas_owner_reset_otp_sent']);
                throw new Public_exception('Waktu pemulihan habis. Mulai ulang proses.',410,'OWNER_RECOVERY_CHALLENGE_EXPIRED');
            }
            if($this->session->userdata('saas_owner_reset_otp_sent')){
                return['state'=>'otp_sent'];
            }
            $result=$this->saas_backoffice->pollOwnerPasswordResetBridge($ownerUserId);
            if(($result['state']??'')==='otp_sent')$this->session->set_userdata('saas_owner_reset_otp_sent',true);
            return$result;
        },'Status pemulihan diperbarui.');
    }

    public function forgotPasswordReset()
    {
        $this->requirePost();$in=$this->getJsonInput();
        $this->respondPasswordReset(function()use($in){
            $user=$this->saas_backoffice->resetOwnerPassword($in);
            $this->session->sess_regenerate(true);
            $this->session->set_userdata(['nos_saas_owner_id'=>(int)$user['id'],'nos_saas_owner_role'=>$user['role'],'nos_saas_owner_nama'=>$user['nama']]);
            return['actor'=>['id'=>(int)$user['id'],'role'=>$user['role'],'nama'=>$user['nama']]];
        },'Password berhasil direset dan Anda masuk ke Cockpit SaaS.');
    }

    public function tenantOptions()
    {
        $actor=$this->requireBackofficeRole(['owner']);
        $this->respond(function()use($actor){
            $this->load->model('Saasowner_model','saasowner_model');
            return[
                'packages'=>$this->saas_backoffice->listPackages(false),
                'base_domain'=>defined('NOS_SAAS_BASE_DOMAIN')?(string)NOS_SAAS_BASE_DOMAIN:'',
                'wildcard_tls_ready'=>$this->saasowner_model->wildcardTlsReady(),
            ];
        },'Opsi provisioning tenant dimuat.');
    }

    public function tenantProvision()
    {
        try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}
        $this->requirePost();
        $this->respond(function()use($actor){
            $this->saas_backoffice->assertRole($actor,['owner']);
            $this->load->model('Saasowner_model','saasowner_model');
            $input=$this->getJsonInput();
            $result=$this->saasowner_model->provisionTenant($input,$actor);
            if(empty($result['status']))throw new RuntimeException((string)($result['message']??'Provisioning tenant gagal.'));
            $payload=is_array($result['data']??null)?$result['data']:$result;
            $tenantId=(int)($payload['tenant_id']??0);
            $this->saas_backoffice->audit($actor,'tenant_provision','tenant',$tenantId>0?(string)$tenantId:'unknown','Tenant baru diprovisikan',[
                'kode_tenant'=>(string)($payload['kode_tenant']??$input['kode_tenant']??''),
                'nama_sekolah'=>(string)($payload['nama_sekolah']??$input['nama_sekolah']??''),
                'package_code'=>(string)($input['package_code']??''),
            ]);
            return$result;
        },'Tenant baru berhasil diprovision.',201);
    }

    public function migrateAllTenants()
    {
        try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}
        $this->requirePost();
        $this->respond(function()use($actor){
            $this->saas_backoffice->assertRole($actor,['owner']);
            $runner = new Tenant_migration_runner();
            $report = $runner->migrateAllTenants(true);
            $this->saas_backoffice->audit($actor,'tenant_migrate_all','tenant','all','Sinkronisasi skema semua tenant',[
                'total_tenants' => $report['total_tenants'],
                'succeeded' => $report['succeeded'],
                'failed' => $report['failed'],
            ]);
            return $report;
        },'Sinkronisasi skema seluruh tenant selesai.');
    }

    public function bootstrap()
    {
        try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}
        $this->respond(function()use($actor){
            $overview=$this->saas_backoffice->overview($actor);
            if(in_array((string)$actor->role,['owner','accounting'],true))$overview['accounting_summary']=$this->saas_accounting->accountingSummary($actor);
            return ['actor'=>['id'=>(int)$actor->id,'role'=>$actor->role,'nama'=>$actor->nama,'avatar_url'=>$actor->avatar_url??'','permissions'=>$actor->permissions??[]],'overview'=>$overview];
        },'Cockpit SaaS dimuat.');
    }

    public function auditLogs()
    {
        $actor=$this->requireBackofficeRole(['owner','accounting']);
        $this->respond(function()use($actor){
            return['items'=>$this->saas_backoffice->auditLogs(
                $actor,(string)$this->input->get('q'),(string)$this->input->get('category'),
                (int)($this->input->get('limit')?:100)
            )];
        },'Audit log dimuat.');
    }

    public function serverHealth()
    {
        $actor=$this->requireBackofficeRole(['owner']);
        $this->respond(function()use($actor){return$this->saas_backoffice->serverHealthTelemetry($actor);},'Telemetri kesehatan server dimuat.');
    }

    public function aiCreditTopup()
    {
        $actor=$this->requireBackofficeRole(['owner','accounting']);
        $this->requirePost();
        $this->respond(function()use($actor){
            $input=$this->getJsonInput();
            $credits=$input['credits']??null;
            if(!is_numeric($credits)||floor((float)$credits)!==(float)$credits||(int)$credits<=0)throw new RuntimeException('Jumlah kredit Top-Up harus bilangan bulat positif.');
            return$this->saas_backoffice->grantAiTopupCredits($actor,(int)($input['tenant_id']??0),(int)$credits,(string)($input['source_ref']??''));
        },'Top-Up kredit AI ditambahkan.');
    }

    public function packages()
    {
        $this->requireBackofficeRole(['owner']);
        $this->respond(function(){return['items'=>$this->saas_backoffice->listPackages(false)];},'Katalog paket SaaS dimuat.');
    }

    public function packageSave()
    {
        $actor=$this->requireBackofficeRole(['owner']);
        $this->requirePost();
        $this->respond(function()use($actor){return$this->saas_backoffice->savePackage($this->getJsonInput(),(int)$actor->id);},'Paket SaaS disimpan.',201);
    }

    public function packageToggle()
    {
        $actor=$this->requireBackofficeRole(['owner']);
        $this->requirePost();
        $this->respond(function()use($actor){
            $input=$this->getJsonInput();
            if(!array_key_exists('is_active',$input))throw new RuntimeException('Status aktif paket wajib ditentukan.');
            return$this->saas_backoffice->togglePackageStatus((int)($input['id']??0),filter_var($input['is_active'],FILTER_VALIDATE_BOOLEAN),(int)$actor->id);
        },'Status paket SaaS diperbarui.');
    }

    public function packageDelete()
    {
        $actor=$this->requireBackofficeRole(['owner']);
        $this->requirePost();
        $this->respond(function()use($actor){$input=$this->getJsonInput();return$this->saas_backoffice->deletePackage((int)($input['id']??0),(int)$actor->id);},'Paket SaaS dihapus.');
    }

    public function ownerWhatsappUsers()
    {
        try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}
        $this->respond(function()use($actor){return['items'=>$this->saas_backoffice->ownerWhatsappUsers($actor)];},'Nomor WhatsApp akun internal dimuat.');
    }

    public function ownerWhatsappSave()
    {
        try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}
        $this->requirePost();
        $this->respond(function()use($actor){return$this->saas_backoffice->updateOwnerWhatsapp($actor,$this->getJsonInput());},'Nomor WhatsApp akun internal diperbarui.');
    }

    public function leads(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return['items'=>$this->saas_backoffice->leads($actor,(int)$this->input->get('limit'))];},'Lead CRM dimuat.');}
    public function leadSave(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveLead($actor,$this->getJsonInput());},'Lead CRM disimpan.',201);}
    public function leadDetail(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return$this->saas_backoffice->leadDetail($actor,(int)$this->input->get('id'));},'Detail lead dimuat.');}
    public function leadFollowup(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveLeadFollowup($actor,$this->getJsonInput());},'Timeline follow-up dicatat.',201);}

    public function partners(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return['items'=>$this->saas_backoffice->partners($actor)];},'Mitra dimuat.');}
    public function partnerSave(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->savePartner($actor,$this->getJsonInput());},'Mitra disimpan.',201);}
    public function helpdesk(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return['items'=>$this->saas_backoffice->helpdesk($actor,(int)$this->input->get('limit'))];},'Helpdesk dimuat.');}
    public function ticketSave(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveTicket($actor,$this->getJsonInput());},'Tiket SLA dibuat.',201);}
    public function helpdeskMessages(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return['items'=>$this->saas_backoffice->helpdeskMessages($actor,(int)$this->input->get('ticket_id'))];},'Pesan tiket dimuat.');}
    public function helpdeskMessage(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_backoffice->sendSupportMessage($actor,(int)($in['ticket_id']??0),(string)($in['message']??''));},'Balasan Support berhasil dikirim.',201);}

    public function quotation(){$actor=$this->requireBackofficeRole(['owner','accounting']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveQuotation($this->getJsonInput(),['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);},'Quotation dibuat.',201);}
    public function invoice(){$actor=$this->requireBackofficeRole(['owner','accounting']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveInvoice($this->getJsonInput(),['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);},'Invoice dibuat.',201);}
    public function receipt(){$actor=$this->requireBackofficeRole(['owner','accounting']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->verifyInvoicePayment($this->getJsonInput(),['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);},'Receipt dicatat dan pembayaran diverifikasi.',201);}
    public function partnerCommissions(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return$this->saas_backoffice->commissionDashboard($actor);},'Komisi dan dompet mitra dimuat.');}
    public function commissionPayout(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_accounting->payoutCommission($actor,(int)($in['id']??0));},'Komisi dicairkan.');}
    public function commissionPartnerPayout(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();$amount=$in['amount']??null;if($amount!==null&&$amount!==''&&(!is_numeric($amount)||(float)$amount<0))throw new RuntimeException('Nominal pencairan tidak valid.');return$this->saas_accounting->payoutPartnerCommissions($actor,(int)($in['partner_id']??0),$amount!==null&&$amount!==''?(float)$amount:null,!empty($in['include_saved']));},'Dompet komisi mitra dicairkan.');}

    public function travelRequest(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_accounting->travelRequest($actor,$this->getJsonInput());},'Kasbon dinas diajukan.',201);}
    public function travelPay(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_accounting->travelPay($actor,(int)($in['id']??0));},'Kasbon dicairkan.');}
    public function travelLpj(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_accounting->travelSubmit($actor,$this->getJsonInput());},'LPJ diterima.',201);}
    public function travelSettlement(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_accounting->travelSettlement($actor,(int)($in['id']??0));},'Settlement kasbon diproses.');}
    public function payroll(){$actor=$this->requireBackofficeRole(['owner','accounting']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveDetailedPayroll($actor,$this->getJsonInput());},'Payroll diposting.',201);}

    public function profitLoss(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return$this->saas_accounting->profitLoss($actor,(string)$this->input->get('ym'));},'Laba rugi dimuat.');}
    public function balanceSheet(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return$this->saas_accounting->balanceSheet($actor,(string)$this->input->get('date'));},'Neraca dimuat.');}
    public function tax(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return$this->saas_accounting->tax($actor,(string)$this->input->get('period'));},'Pajak UMKM dihitung.');}
    public function journals(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return['items'=>$this->saas_accounting->journals($actor,(int)$this->input->get('limit'))];},'Jurnal dimuat.');}

    public function legalGenerate(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_legal->generate($actor,$this->getJsonInput());},'Dokumen legal dibuat.',201);}
    public function legalList(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return['items'=>$this->saas_legal->list($actor)];},'Dokumen legal dimuat.');}
    public function legalDetail(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return$this->saas_legal->detail($actor,(int)$this->input->get('id'));},'Dokumen legal dimuat.');}
    public function legalStatus(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_legal->status($actor,$this->getJsonInput());},'Status dokumen diperbarui.');}
    public function legalArchive(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_legal->archive($actor,$this->getJsonInput());},'Arsip kontrak ditandai ditandatangani.');}
    public function legalDocx(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$file=$this->saas_legal->docx($actor,(int)$this->input->get('id'));$this->output->set_status_header(200)->set_content_type($file['mime'])->set_header('Content-Disposition: attachment; filename="'.$file['filename'].'"')->set_header('X-Content-Type-Options: nosniff')->set_output($file['bytes'])->_display();exit;}

    public function impersonate(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->saas_backoffice->assertRole($actor,['owner']);$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();$reason=trim((string)($in['reason']??''));if($reason==='')$this->sendError(422,'SUPPORT_REASON_REQUIRED','Alasan support wajib diisi untuk impersonate.');return$this->saas_backoffice->impersonate($actor,(int)($in['tenant_id']??0),$reason);},'Token handoff sesi support dibuat.');}
    public function migrationRun(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->migrationRun($actor,$this->getJsonInput());},'Schema migration dijalankan.');}
    public function impactReport(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return$this->saas_backoffice->impactReport($actor,(int)$this->input->get('tenant_id'));},'Rapor dampak 1 tahun dibuat.');}
    public function suspendLifecycle(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_backoffice->suspendLifecycle($actor,(int)($in['tenant_id']??0),(string)($in['action']??''));},'Lifecycle suspend tenant diperbarui.');}
    public function demoReset(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->demo_seeder->reset($actor,(int)($in['tenant_id']??0));},'Data demo Sekolah Impian berhasil direset.',201);}
    public function garudaPreview(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return$this->garuda_migrator->preview($actor,$this->getJsonInput());},'Dry-run migrasi GarudaCBT siap.');}
    public function garudaImport(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->garuda_migrator->import($actor,$this->getJsonInput());},'Data GarudaCBT berhasil diimpor secara transaksional.',201);}
    public function maintenanceStatus(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return$this->maintenance->status($actor);},'Status maintenance dimuat.');}
    public function maintenanceBackup(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->maintenance->backupRun($actor,$this->getJsonInput());},'Snapshot backup terisolasi dibuat.',201);}
    public function maintenanceCleanup(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->maintenance->cleanup($actor,$this->getJsonInput());},'Pembersihan sampah otomatis selesai.');}
    public function maintenanceDomainCache(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){$domain=(string)$this->input->get('domain');return$this->maintenance->resolveTenant($domain);},'Cache resolusi tenant dimuat.');}
    public function maintenanceDbclearRequest(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->maintenance->dbclearRequest($actor,(int)($in['tenant_id']??0));},'Snapshot dan token konfirmasi dbclear dibuat.',201);}
    public function maintenanceDbclearExecute(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->maintenance->dbclearExecute($actor,(int)($in['tenant_id']??0),(string)($in['confirm_token']??''));},'Dbclear dijaga dan dihentikan oleh guard.');}
    public function maintenanceArchive(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->maintenance->exportArchive($actor,(int)($in['tenant_id']??0));},'Arsip portabilitas data dibuat.',201);}

    public function aiWorkerKnowledge(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->respond(function()use($actor){return['items'=>$this->saas_backoffice->listCompanyKnowledge((string)$actor->role)];},'Basis pengetahuan perusahaan dimuat.');}
    public function aiWorkerKnowledgeSave(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveCompanyKnowledge($this->getJsonInput(),['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);},'Pengetahuan perusahaan disimpan.',201);}
    public function aiWorkerAsk(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->askCompanyAiWorker($this->getJsonInput(),['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);},'AI Worker selesai memproses permintaan.');}
    public function aiConfig(){$actor=$this->requireBackofficeRole(['owner']);$this->respond(function()use($actor){return$this->saas_backoffice->getCentralAiGatewayConfig($actor);},'Konfigurasi AI Gateway pusat dimuat.');}
    public function aiConfigSave(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveCentralAiGatewayConfig($actor,$this->getJsonInput());},'Konfigurasi AI Gateway pusat disimpan.');}
    public function aiConfigTest(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->testCentralAiGatewayConfig($actor,$this->getJsonInput());},'Uji koneksi AI Gateway selesai.');}
    public function companyProfile(){$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->respond(function(){return$this->saas_backoffice->getCompanyProfile();},'Profil perusahaan dimuat.');}
    public function companyProfileSave(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveCompanyProfile($this->getJsonInput(),['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);},'Profil perusahaan disimpan.');}
    public function quotationCatalog(){$this->requireBackofficeRole(['owner','accounting']);$this->respond(function(){return['items'=>$this->saas_backoffice->listQuotationCatalogItems(true)];},'Katalog komponen quotation dimuat.');}
    public function quotationCatalogSave(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveQuotationCatalogItem($this->getJsonInput(),['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);},'Komponen quotation disimpan.',201);}
    public function crmActivities(){$actor=$this->requireBackofficeRole(['owner','staff_ops']);$this->respond(function()use($actor){return['items'=>$this->saas_backoffice->listLeadActivities($actor,(int)$this->input->get('lead_id')?:null)];},'Log aktivitas CRM dimuat.');}
    public function crmActivitiesSave(){$actor=$this->requireBackofficeRole(['owner','staff_ops']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveLeadActivity($this->getJsonInput(),['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);},'Aktivitas CRM disimpan.',201);}
    public function billingLifecycle(){$actor=$this->requireBackofficeRole(['owner','accounting']);$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_backoffice->updateBillingLifecycle((string)($in['doc_type']??''),(int)($in['id']??0),(string)($in['lifecycle_state']??''),['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);},'Status lifecycle dokumen diperbarui.');}
    public function billingDocumentExport(){
        $actor=$this->requireBackofficeRole(['owner','accounting']);
        $isPost=$this->input->method()==='post';
        $in=$isPost?$this->getJsonInput():[];
        $docType=(string)($in['doc_type']??$this->input->get('doc_type')??'quotation');
        $docId=(int)($in['id']??$this->input->get('id')??0);
        $format=strtolower((string)($in['format']??$this->input->get('format')??'html'));
        if($format==='docx'){
            try{
                $file=$this->saas_backoffice->exportBillingDocument($docType,$docId,'docx',['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);
                $this->output->set_status_header(200)->set_content_type($file['mime'])->set_header('Content-Disposition: attachment; filename="'.$file['filename'].'"')->set_header('X-Content-Type-Options: nosniff')->set_output($file['bytes'])->_display();
                exit;
            }catch(RuntimeException$e){
                $this->sendError(422,'VALIDATION_ERROR',$e->getMessage());
            }
        }
        $this->respond(function()use($actor,$docType,$docId,$format){
            return$this->saas_backoffice->exportBillingDocument($docType,$docId,$format,['id'=>(int)$actor->id,'role'=>(string)$actor->role,'nama'=>(string)$actor->nama]);
        },'Dokumen billing diekspor.');
    }

    public function hrStaffProfiles(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->respond(function()use($actor){return['items'=>$this->saas_backoffice->listStaffProfiles($actor)];},'Profil staf dimuat.');}
    public function hrStaffProfileSave(){$actor=$this->requireBackofficeRole(['owner','accounting']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveStaffProfile($actor,$this->getJsonInput());},'Profil staf disimpan.',201);}
    public function hrAttendanceKpi(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->respond(function()use($actor){return$this->saas_backoffice->staffAttendanceAndKpi($actor,(string)$this->input->get('ym'));},'Kehadiran dan KPI staf dimuat.');}
    public function hrAttendanceClock(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->clockStaffAttendance($actor,$this->getJsonInput());},'Kehadiran staf dicatat.',201);}
    public function hrPayrolls(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->respond(function()use($actor){return['items'=>$this->saas_backoffice->listPayrolls($actor,(string)$this->input->get('ym'))];},'Daftar slip gaji dimuat.');}
    public function hrPayslipExport(){
        $actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);
        $isPost=$this->input->method()==='post';
        $in=$isPost?$this->getJsonInput():[];
        $id=(int)($in['id']??$this->input->get('id')??0);
        $format=strtolower((string)($in['format']??$this->input->get('format')??'html'));
        if($format==='docx'){
            try{
                $file=$this->saas_backoffice->exportPayslipDocument($id,'docx',$actor);
                $this->output->set_status_header(200)->set_content_type($file['mime'])->set_header('Content-Disposition: attachment; filename="'.$file['filename'].'"')->set_header('X-Content-Type-Options: nosniff')->set_output($file['bytes'])->_display();
                exit;
            }catch(RuntimeException$e){
                if($e->getMessage()==='FORBIDDEN')$this->sendError(403,'FORBIDDEN','Anda tidak diizinkan mengunduh slip gaji karyawan lain.');
                $this->sendError(422,'VALIDATION_ERROR',$e->getMessage());
            }
        }
        $this->respond(function()use($actor,$id,$format){return$this->saas_backoffice->exportPayslipDocument($id,$format,$actor);},'Slip gaji diekspor.');
    }

    public function paymentVouchers(){$actor=$this->requireBackofficeRole(['owner','accounting']);$this->respond(function()use($actor){return['items'=>$this->saas_backoffice->listPaymentVouchers($actor,(int)$this->input->get('limit')?:100)];},'Payment voucher dimuat.');}
    public function paymentVoucherSave(){$actor=$this->requireBackofficeRole(['owner','accounting']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->savePaymentVoucher($actor,$this->getJsonInput());},'Payment voucher dicatat dan jurnal diposting.',201);}
    public function paymentVoucherExport(){
        $actor=$this->requireBackofficeRole(['owner','accounting']);
        $isPost=$this->input->method()==='post';
        $in=$isPost?$this->getJsonInput():[];
        $id=(int)($in['id']??$this->input->get('id')??0);
        $format=strtolower((string)($in['format']??$this->input->get('format')??'html'));
        if($format==='docx'){
            try{
                $file=$this->saas_backoffice->exportPaymentVoucherDocument($id,'docx',$actor);
                $this->output->set_status_header(200)->set_content_type($file['mime'])->set_header('Content-Disposition: attachment; filename="'.$file['filename'].'"')->set_header('X-Content-Type-Options: nosniff')->set_output($file['bytes'])->_display();
                exit;
            }catch(RuntimeException$e){
                $this->sendError(422,'VALIDATION_ERROR',$e->getMessage());
            }
        }
        $this->respond(function()use($actor,$id,$format){return$this->saas_backoffice->exportPaymentVoucherDocument($id,$format,$actor);},'Payment voucher diekspor.');
    }
    public function bankReconcileLedger(){$actor=$this->requireBackofficeRole(['owner','accounting']);$this->respond(function()use($actor){return$this->saas_backoffice->bankReconcileAndLedger($actor,(string)$this->input->get('ym'),(string)$this->input->get('coa_code'));},'Rekonsiliasi bank dan buku besar dimuat.');}
    public function radar(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->respond(function()use($actor){return['cards'=>$this->saas_backoffice->ceoClickThroughRadar($actor)];},'Radar CEO dimuat.');}
    public function accountProfile(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->respond(function()use($actor){return$this->saas_backoffice->getMyAccountProfile($actor);},'Profil akun dimuat.');}
    public function accountProfileSave(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->requirePost();$this->respond(function()use($actor){$res=$this->saas_backoffice->saveMyAccountProfile($actor,$this->getJsonInput());$this->session->set_userdata('nos_saas_owner_nama',(string)$res['nama']);return$res;},'Profil akun diperbarui.');}
    public function accountAvatarUpload(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->uploadMyAvatar($actor,$_FILES['avatar']??[]);},'Foto profil berhasil diunggah.');}
    public function accountPasswordChange(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->changeMyPassword($actor,$this->getJsonInput());},'Password akun berhasil diubah.');}
    public function ownerAccounts(){$actor=$this->requireBackofficeRole(['owner']);$this->respond(function()use($actor){return['items'=>$this->saas_backoffice->listOwnerAccounts($actor),'permission_catalog'=>$this->saas_backoffice->cockpitPermissionCatalog(),'role_presets'=>['owner'=>$this->saas_backoffice->defaultPermissionsForRole('owner'),'accounting'=>$this->saas_backoffice->defaultPermissionsForRole('accounting'),'staff_ops'=>$this->saas_backoffice->defaultPermissionsForRole('staff_ops')]];},'Daftar akun internal dimuat.');}
    public function ownerAccountSave(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveOwnerAccount($actor,$this->getJsonInput());},'Akun internal disimpan.',201);}
    public function tenantMonitoring(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->respond(function()use($actor){return$this->saas_backoffice->tenantMonitoring($actor,(string)($this->input->get('view')?:'active'),(string)($this->input->get('q')?:''),(int)($this->input->get('page')?:1),(int)($this->input->get('per_page')?:15));},'Data monitoring sekolah dimuat.');}
    public function tenantModulesSave(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_backoffice->saveTenantModuleOverrides($actor,(int)($in['tenant_id']??0),is_array($in['module_flags']??null)?$in['module_flags']:null,!empty($in['reset']));},'Konfigurasi modul sekolah (On/Off) diperbarui.');}
    public function addonIntelligencePrompt(){$actor=$this->requireBackofficeRole(['owner','accounting','staff_ops']);$this->respond(function()use($actor){return$this->saas_backoffice->addonIntelligencePromptOverview($actor);},'Data Plug & Play Add-On NOS Intelligence Prompt dimuat.');}
    public function addonPackageToggle(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_backoffice->togglePackageAddon($actor,(int)($in['package_id']??0),!empty($in['enabled']));},'Status Add-On paket diperbarui.');}
    public function addonTenantToggle(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_backoffice->toggleTenantAddon($actor,(int)($in['tenant_id']??0),(string)($in['mode']??'inherit'));},'Status Add-On sekolah diperbarui.');}
    public function addonBlueprintSave(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){return$this->saas_backoffice->saveGlobalPromptBlueprint($actor,$this->getJsonInput());},'Blueprint global disimpan.',201);}
    public function addonBlueprintToggle(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_backoffice->toggleGlobalPromptBlueprint($actor,(int)($in['id']??0),!empty($in['is_active']));},'Status blueprint global diperbarui.');}

    // NOS-P3-01: Module Preset Good/Better/Best
    public function modulePresets(){$this->requireBackofficeRole(['owner']);$this->respond(function(){return['presets'=>$this->saas_backoffice->getModulePresets()];},'Preset modul paket dimuat.');}
    public function applyModulePreset($packageId=0){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor,$packageId){$in=$this->getJsonInput();return$this->saas_backoffice->applyModulePreset($actor,(int)$packageId,(string)($in['preset']??''));},'Preset modul paket diterapkan.');}

    // NOS-P3-02: Yayasan Executive Rollup
    public function listYayasan(){$this->requireBackofficeRole(['owner']);$this->respond(function(){return['items'=>$this->saas_backoffice->listYayasanGroups()];},'Daftar grup yayasan dimuat.');}
    public function createYayasan(){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor){$id=$this->saas_backoffice->upsertYayasanGroup($actor,$this->getJsonInput());return['id'=>$id];},'Grup yayasan disimpan.',201);}
    public function assignTenantYayasan($yayasanId=0){$actor=$this->requireBackofficeRole(['owner']);$this->requirePost();$this->respond(function()use($actor,$yayasanId){$in=$this->getJsonInput();return['success'=>$this->saas_backoffice->assignTenantToYayasan($actor,(int)($in['tenant_id']??0),(int)$yayasanId)];},'Tenant diasosiasikan ke yayasan.');}
    public function yayasanRollup($yayasanId=0){$actor=$this->requireBackofficeRole(['owner']);$this->respond(function()use($actor,$yayasanId){return$this->saas_backoffice->getYayasanRollup($actor,(int)$yayasanId);},'Ringkasan eksekutif yayasan dimuat.');}

    protected function ensureFaseGGovernanceSchema(): void
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `saas_deal_registrations` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `npsn` VARCHAR(20) NOT NULL,
            `nama_sekolah` VARCHAR(150) NOT NULL,
            `partner_name` VARCHAR(120) NOT NULL,
            `commission_tier` VARCHAR(30) NOT NULL DEFAULT 'acquisition_25',
            `locked_until` DATETIME NOT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'locked',
            `notes` VARCHAR(255) NULL,
            `created_by` INT NOT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), KEY `idx_deal_npsn_status` (`npsn`,`status`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `saas_holdings` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `nama_grup` VARCHAR(150) NOT NULL,
            `jenis` VARCHAR(30) NOT NULL DEFAULT 'yayasan',
            `kode_grup` VARCHAR(40) NOT NULL,
            `pic_nama` VARCHAR(120) NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'aktif',
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `saas_holding_tenants` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `holding_id` INT UNSIGNED NOT NULL,
            `tenant_id` INT NOT NULL,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_holding_tenant` (`holding_id`,`tenant_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `saas_pdp_ropa_logs` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `activity_name` VARCHAR(150) NOT NULL,
            `data_category` VARCHAR(120) NOT NULL,
            `legal_basis` VARCHAR(150) NOT NULL,
            `retention_period` VARCHAR(80) NOT NULL,
            `security_control` VARCHAR(180) NOT NULL,
            `dpo_pic` VARCHAR(100) NULL,
            `status` VARCHAR(30) NOT NULL DEFAULT 'compliant',
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if ((int)$this->db->count_all('saas_pdp_ropa_logs') === 0) {
            $this->db->insert_batch('saas_pdp_ropa_logs', [
                ['activity_name' => 'Data Induk & Akademik Siswa', 'data_category' => 'Identitas, Nilai Rapor, Presensi', 'legal_basis' => 'UU 20/2003 Sisdiknas & UU 27/2022 PDP (Parental Consent)', 'retention_period' => 'Masa studi + 5 tahun arsip Buku Induk', 'security_control' => 'Database-per-Tenant Isolation + RBAC + Audit Log', 'dpo_pic' => 'DPO Nalarist OS', 'status' => 'compliant'],
                ['activity_name' => 'Konseling Rahasia BK & Kanal TPPK', 'data_category' => 'Data Khusus / Rentan Anak', 'legal_basis' => 'Permendikbudristek 46/2023 & UU PDP Pasal 4', 'retention_period' => 'Sesuai penanganan kasus & arsip terenkripsi', 'security_control' => 'AES-256-GCM Column Encryption + Akses Khusus BK/TPPK', 'dpo_pic' => 'DPO Nalarist OS', 'status' => 'compliant'],
                ['activity_name' => 'Kemitraan B2B Reseller & Billing', 'data_category' => 'Kontak PIC Sekolah & Transaksi Lisensi', 'legal_basis' => 'Perjanjian Kemitraan & PMK 58/2022', 'retention_period' => '10 tahun sesuai kewajiban perpajakan', 'security_control' => 'Zero Student Data Access untuk Mitra + Deal Lock 90 Hari', 'dpo_pic' => 'DPO Nalarist OS', 'status' => 'compliant'],
            ]);
        }
    }

    public function governanceFaseG()
    {
        $actor = $this->requireBackofficeRole(['owner', 'accounting', 'staff_ops']);
        $this->ensureFaseGGovernanceSchema();
        $this->respond(function () {
            $deals = $this->db->order_by('id', 'DESC')->limit(100)->get('saas_deal_registrations')->result();
            $holdings = $this->db->order_by('id', 'DESC')->limit(100)->get('saas_holdings')->result();
            $links = $this->db->get('saas_holding_tenants')->result();
            $map = [];
            foreach ($links as $l) $map[(int)$l->holding_id][] = (int)$l->tenant_id;
            foreach ($holdings as $h) {
                $h->tenant_ids = $map[(int)$h->id] ?? [];
                $h->unit_count = count($h->tenant_ids);
            }
            $ropa = $this->db->order_by('id', 'ASC')->limit(100)->get('saas_pdp_ropa_logs')->result();
            return ['deal_locks' => $deals, 'holdings' => $holdings, 'ropa_logs' => $ropa];
        }, 'Data ekosistem B2B, holding & kepatuhan PSE/UU PDP dimuat.');
    }

    public function dealLockSave()
    {
        $actor = $this->requireBackofficeRole(['owner', 'staff_ops']);
        $this->requirePost();
        $this->ensureFaseGGovernanceSchema();
        $this->respond(function () use ($actor) {
            $in = $this->getJsonInput();
            $id = (int)($in['id'] ?? 0);
            if ($id > 0 && !empty($in['status'])) {
                $status = in_array($in['status'], ['locked', 'converted', 'released'], true) ? $in['status'] : 'locked';
                $this->db->where('id', $id)->update('saas_deal_registrations', ['status' => $status]);
                return ['id' => $id, 'status' => $status];
            }
            $npsn = preg_replace('/[^0-9]/', '', (string)($in['npsn'] ?? ''));
            $school = trim((string)($in['nama_sekolah'] ?? ''));
            $partner = trim((string)($in['partner_name'] ?? ''));
            if (strlen($npsn) < 6 || $school === '' || $partner === '') {
                throw new RuntimeException('NPSN (min. 6 digit), nama sekolah, dan nama mitra wajib diisi.');
            }
            $conflict = $this->db->where('npsn', $npsn)->where('status', 'locked')->where('locked_until >', date('Y-m-d H:i:s'))->get('saas_deal_registrations')->row();
            if ($conflict) {
                throw new RuntimeException("NPSN {$npsn} sedang dikunci oleh mitra {$conflict->partner_name} hingga {$conflict->locked_until} (Proteksi 90 Hari).");
            }
            $tier = in_array($in['commission_tier'] ?? '', ['acquisition_25', 'acquisition_20', 'retention_10'], true) ? $in['commission_tier'] : 'acquisition_25';
            $payload = [
                'npsn' => $npsn, 'nama_sekolah' => mb_substr($school, 0, 150), 'partner_name' => mb_substr($partner, 0, 120),
                'commission_tier' => $tier, 'locked_until' => date('Y-m-d H:i:s', strtotime('+90 days')),
                'status' => 'locked', 'notes' => mb_substr(trim((string)($in['notes'] ?? '')), 0, 255) ?: null,
                'created_by' => (int)$actor->id,
            ];
            $this->db->insert('saas_deal_registrations', $payload);
            return array_merge(['id' => (int)$this->db->insert_id()], $payload);
        }, 'Deal Registration Lock 90 hari disimpan.', 201);
    }

    public function holdingSave()
    {
        $actor = $this->requireBackofficeRole(['owner']);
        $this->requirePost();
        $this->ensureFaseGGovernanceSchema();
        $this->respond(function () {
            $in = $this->getJsonInput();
            $nama = trim((string)($in['nama_grup'] ?? ''));
            if (mb_strlen($nama) < 3) throw new RuntimeException('Nama grup Yayasan/Asosiasi minimal 3 karakter.');
            $jenis = ($in['jenis'] ?? 'yayasan') === 'asosiasi' ? 'asosiasi' : 'yayasan';
            $kode = trim((string)($in['kode_grup'] ?? '')) ?: strtoupper(($jenis === 'asosiasi' ? 'ASO-' : 'YYS-') . substr(md5($nama . microtime()), 0, 6));
            $payload = [
                'nama_grup' => mb_substr($nama, 0, 150), 'jenis' => $jenis,
                'kode_grup' => mb_substr($kode, 0, 40),
                'pic_nama' => mb_substr(trim((string)($in['pic_nama'] ?? '')), 0, 120) ?: null,
                'status' => ($in['status'] ?? 'aktif') === 'nonaktif' ? 'nonaktif' : 'aktif',
            ];
            $id = (int)($in['id'] ?? 0);
            if ($id > 0) $this->db->where('id', $id)->update('saas_holdings', $payload);
            else { $this->db->insert('saas_holdings', $payload); $id = (int)$this->db->insert_id(); }
            if (is_array($in['tenant_ids'] ?? null)) {
                $this->db->where('holding_id', $id)->delete('saas_holding_tenants');
                foreach (array_unique(array_map('intval', $in['tenant_ids'])) as $tid) {
                    if ($tid > 0) $this->db->insert('saas_holding_tenants', ['holding_id' => $id, 'tenant_id' => $tid]);
                }
            }
            return array_merge(['id' => $id], $payload);
        }, 'Grup Holding Yayasan / Asosiasi disimpan.', 201);
    }

    public function ropaSave()
    {
        $actor = $this->requireBackofficeRole(['owner', 'accounting']);
        $this->requirePost();
        $this->ensureFaseGGovernanceSchema();
        $this->respond(function () {
            $in = $this->getJsonInput();
            $name = trim((string)($in['activity_name'] ?? ''));
            if (mb_strlen($name) < 3) throw new RuntimeException('Nama aktivitas pemrosesan data wajib diisi.');
            $payload = [
                'activity_name' => mb_substr($name, 0, 150),
                'data_category' => mb_substr(trim((string)($in['data_category'] ?? 'Data Operasional')), 0, 120),
                'legal_basis' => mb_substr(trim((string)($in['legal_basis'] ?? 'UU No. 27/2022 PDP')), 0, 150),
                'retention_period' => mb_substr(trim((string)($in['retention_period'] ?? '5 tahun')), 0, 80),
                'security_control' => mb_substr(trim((string)($in['security_control'] ?? 'DB-per-Tenant + RBAC')), 0, 180),
                'dpo_pic' => mb_substr(trim((string)($in['dpo_pic'] ?? 'DPO Nalarist OS')), 0, 100),
                'status' => in_array($in['status'] ?? 'compliant', ['compliant', 'review', 'action_needed'], true) ? $in['status'] : 'compliant',
            ];
            $id = (int)($in['id'] ?? 0);
            if ($id > 0) $this->db->where('id', $id)->update('saas_pdp_ropa_logs', $payload);
            else { $this->db->insert('saas_pdp_ropa_logs', $payload); $id = (int)$this->db->insert_id(); }
            return array_merge(['id' => $id], $payload);
        }, 'Catatan RoPA Kepatuhan PSE/UU PDP disimpan.', 201);
    }

    // =========================================================================
    // WF-06: Android App Factory — Tenant Branding & Package Generation
    // =========================================================================

    /**
     * POST /api/v1/saasowner/tenants/{kode_tenant}/android-build
     * Owner-only. Trigger a GitHub Actions android-build.yml workflow_dispatch for the given tenant.
     */
    public function triggerAndroidBuild(string $kodeTenant = ''): void
    {
        $actor = $this->requireBackofficeRole(['owner']);
        $this->requirePost();
        $this->respond(function () use ($actor, $kodeTenant) {
            require_once APPPATH . 'libraries/Android_tenant_config_service.php';
            $this->load->library('Android_tenant_config_service', null, 'android_tenant_config');

            // Resolve tenant DB from nos_saas_master.saas_tenants
            $tenantRow = $this->saas_backoffice->getMasterDb()
                ->get_where('saas_tenants', ['kode_tenant' => $kodeTenant])
                ->row();
            if (!$tenantRow) {
                $this->sendError(404, 'TENANT_NOT_FOUND', "Tenant '{$kodeTenant}' tidak ditemukan.");
                return;
            }
            $tenantDb = (string)$tenantRow->db_name;

            // Validate branding completeness
            $validation = $this->android_tenant_config->validateTenantBrandingForBuild($tenantDb);
            if (!$validation['valid']) {
                $this->output->set_status_header(422);
                $this->sendError(422, 'BRANDING_INCOMPLETE', 'Branding belum lengkap.', $validation['errors']);
                return;
            }

            // Check for existing active build
            $activeBuild = $this->saas_backoffice->getMasterDb()
                ->where('kode_tenant', $kodeTenant)
                ->where_in('android_build_status', ['pending', 'building'])
                ->get('saas_tenants')
                ->row();
            if ($activeBuild) {
                $this->output->set_status_header(409);
                $this->sendError(409, 'BUILD_IN_PROGRESS', 'Build sedang berjalan.');
                return;
            }

            // Build config
            $versionName = date('Y.m.d');
            $versionCode = time();
            $config = $this->android_tenant_config->getBuildConfig($tenantDb, $versionName, $versionCode);

            // Trigger GitHub Actions
            $ghPat   = (string)getenv('NOS_GH_PAT_ANDROID_BUILD');
            $ghOwner = (string)(getenv('NOS_GH_OWNER') ?: getenv('GITHUB_REPO_OWNER'));
            $ghRepo  = (string)(getenv('NOS_GH_REPO')  ?: getenv('GITHUB_REPO_NAME'));

            if ($ghPat !== '' && $ghOwner !== '' && $ghRepo !== '') {
                $apiUrl  = "https://api.github.com/repos/{$ghOwner}/{$ghRepo}/actions/workflows/android-build.yml/dispatches";
                $payload = json_encode([
                    'ref'    => 'main',
                    'inputs' => [
                        'tenant_code'              => $config['tenant_code'],
                        'app_name'                 => $config['app_name'],
                        'version_name'             => $config['version_name'],
                        'version_code'             => (string)$config['version_code'],
                        'application_id_siswa'     => $config['application_id_siswa'],
                        'application_id_guru'      => $config['application_id_guru'],
                        'application_id_orangtua'  => $config['application_id_orangtua'],
                        'primary_color'            => $config['primary_color'],
                        'logo_url'                 => $config['logo_url'],
                    ],
                ], JSON_UNESCAPED_SLASHES);

                $ch = curl_init($apiUrl);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => $payload,
                    CURLOPT_HTTPHEADER     => [
                        'Accept: application/vnd.github+json',
                        'Authorization: Bearer ' . $ghPat,
                        'Content-Type: application/json',
                        'User-Agent: NOS-Android-Build/1.0',
                        'X-GitHub-Api-Version: 2022-11-28',
                    ],
                    CURLOPT_TIMEOUT        => 15,
                ]);
                $rawResp  = curl_exec($ch);
                $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlErr  = curl_error($ch);
                curl_close($ch);

                if ($curlErr !== '' || $httpCode < 200 || $httpCode >= 300) {
                    $errMsg = $curlErr !== '' ? $curlErr : "GitHub API returned HTTP {$httpCode}: " . (string)$rawResp;
                    $this->sendError(502, 'GITHUB_API_ERROR', 'Build trigger ke GitHub gagal: ' . $errMsg);
                    return;
                }
            }

            // Update build status to pending
            $this->saas_backoffice->getMasterDb()
                ->where('kode_tenant', $kodeTenant)
                ->update('saas_tenants', [
                    'android_build_status'       => 'pending',
                    'android_build_requested_at' => date('Y-m-d H:i:s'),
                ]);

            // Audit log
            $this->saas_backoffice->audit(
                $actor,
                'android.build_requested',
                'tenant',
                $kodeTenant,
                'Build APK Android diminta untuk tenant ' . $kodeTenant,
                ['version_name' => $versionName, 'version_code' => $versionCode]
            );

            return ['status' => true, 'message' => 'Build dimulai', 'build_status' => 'pending'];
        }, 'Build APK Android dimulai.');
    }

    /**
     * GET /api/v1/saasowner/tenants/{kode_tenant}/android-build/status
     * Owner-only. Fetch current build status and fresh pre-signed R2 download URLs.
     *
     * When status is 'ready':
     *   - If R2_storage_service::isConfigured() → generate fresh pre-signed URLs (TTL 15 min)
     *   - Otherwise → fall back to static URLs stored in DB
     * Response always includes download_expires_at (Unix timestamp 15 minutes from now).
     */
    public function androidBuildStatus(string $kodeTenant = ''): void
    {
        $actor = $this->requireBackofficeRole(['owner']);
        $this->respond(function () use ($actor, $kodeTenant) {
            $tenantRow = $this->saas_backoffice->getMasterDb()
                ->select('android_build_status, android_build_version, android_apk_url_siswa, android_apk_url_guru, android_apk_url_orangtua')
                ->get_where('saas_tenants', ['kode_tenant' => $kodeTenant])
                ->row();

            if (!$tenantRow) {
                $this->sendError(404, 'TENANT_NOT_FOUND', "Tenant '{$kodeTenant}' tidak ditemukan.");
                return;
            }

            $buildStatus  = (string)($tenantRow->android_build_status   ?? 'none');
            $versionName  = (string)($tenantRow->android_build_version   ?? '');
            $downloadUrls = null;
            $downloadExpiresAt = null;

            if ($buildStatus === 'ready') {
                $ttl = 900; // 15 minutes
                $downloadExpiresAt = time() + $ttl;

                $urlSiswa    = (string)($tenantRow->android_apk_url_siswa    ?? '');
                $urlGuru     = (string)($tenantRow->android_apk_url_guru     ?? '');
                $urlOrangtua = (string)($tenantRow->android_apk_url_orangtua ?? '');

                $r2Service = new R2_storage_service();

                if ($r2Service->isConfigured()) {
                    // Generate fresh pre-signed URLs via R2_storage_service
                    $downloadUrls = [
                        'siswa'    => ($urlSiswa    !== '' && $r2Service->validateObjectKey($urlSiswa))
                                        ? $r2Service->generatePresignedUrl($urlSiswa, $ttl)    : null,
                        'guru'     => ($urlGuru     !== '' && $r2Service->validateObjectKey($urlGuru))
                                        ? $r2Service->generatePresignedUrl($urlGuru, $ttl)     : null,
                        'orangtua' => ($urlOrangtua !== '' && $r2Service->validateObjectKey($urlOrangtua))
                                        ? $r2Service->generatePresignedUrl($urlOrangtua, $ttl) : null,
                    ];
                } else {
                    // Fall back to static URLs stored in DB
                    $downloadUrls = [
                        'siswa'    => $urlSiswa    !== '' ? $urlSiswa    : null,
                        'guru'     => $urlGuru     !== '' ? $urlGuru     : null,
                        'orangtua' => $urlOrangtua !== '' ? $urlOrangtua : null,
                    ];
                }
            }

            return [
                'status' => true,
                'data'   => [
                    'build_status'       => $buildStatus,
                    'version_name'       => $versionName,
                    'download_urls'      => $downloadUrls,
                    'download_expires_at'=> $downloadExpiresAt,
                ],
            ];
        }, 'Status build APK Android dimuat.');
    }

    /**
     * GET /api/v1/saasowner/tenants/{kode_tenant}/android-build/download?role=siswa|guru|orangtua
     * Owner-only. Generate a fresh pre-signed download URL for the specified APK role.
     */
    public function androidBuildDownload(string $kodeTenant = ''): void
    {
        $actor = $this->requireBackofficeRole(['owner']);
        $this->respond(function () use ($actor, $kodeTenant) {
            $role = (string)$this->input->get('role');
            $validRoles = ['siswa', 'guru', 'orangtua'];
            if (!in_array($role, $validRoles, true)) {
                $this->sendError(422, 'INVALID_ROLE', 'Role tidak valid. Gunakan: siswa, guru, atau orangtua.');
                return;
            }

            $urlColumn = 'android_apk_url_' . $role;
            $tenantRow = $this->saas_backoffice->getMasterDb()
                ->select("android_build_status, {$urlColumn}")
                ->get_where('saas_tenants', ['kode_tenant' => $kodeTenant])
                ->row();

            if (!$tenantRow) {
                $this->sendError(404, 'TENANT_NOT_FOUND', "Tenant '{$kodeTenant}' tidak ditemukan.");
                return;
            }

            $buildStatus = (string)($tenantRow->android_build_status ?? 'none');
            if ($buildStatus !== 'ready') {
                $this->sendError(409, 'BUILD_NOT_READY', 'Build belum selesai.');
                return;
            }

            $urlKey = (string)($tenantRow->$urlColumn ?? '');
            if ($urlKey === '') {
                $this->sendError(404, 'URL_NOT_FOUND', 'URL APK untuk role ini belum tersedia.');
                return;
            }

            $ttl = 900; // 15 minutes
            $r2Service = new R2_storage_service();
            if ($r2Service->isConfigured() && $r2Service->validateObjectKey($urlKey)) {
                $url = $r2Service->generatePresignedUrl($urlKey, $ttl);
            } else {
                $url = $urlKey;
            }

            return ['url' => $url, 'expires_at' => time() + $ttl];
        }, 'URL unduhan APK dimuat.');
    }

    /**
     * POST /api/v1/saasowner/tenants/{kode}/android-build/retry
     * Owner-only. Reset a failed build back to 'none' and re-trigger GitHub Actions.
     */
    public function retryAndroidBuild(string $kode = ''): void
    {
        $actor = $this->requireBackofficeRole(['owner']);
        $this->requirePost();

        // 1. Validate input
        if (!preg_match('/^[a-z0-9]+$/i', $kode)) {
            $this->sendError(422, 'INVALID_INPUT', 'Kode tenant tidak valid.');
            return;
        }

        // 2. Load job service and verify current status is 'failed' before touching DB
        $jobService = new Android_build_job_service();
        try {
            $currentStatus = $jobService->getBuildStatus($kode);
        } catch (RuntimeException $e) {
            $this->sendError(422, 'TENANT_NOT_FOUND', 'Tenant tidak ditemukan: ' . $kode);
            return;
        }
        if ($currentStatus['status'] !== 'failed') {
            $this->sendError(422, 'BUILD_NOT_FAILED', 'Build hanya bisa di-retry jika status adalah failed.');
            return;
        }

        // 3. Load tenant config and get build parameters
        require_once APPPATH . 'libraries/Android_tenant_config_service.php';
        $configService = new Android_tenant_config_service();

        // Resolve tenant DB from nos_saas_master.saas_tenants
        $tenantRow = $this->saas_backoffice->getMasterDb()
            ->get_where('saas_tenants', ['kode_tenant' => $kode])
            ->row();
        if (!$tenantRow) {
            $this->sendError(422, 'CONFIG_ERROR', 'Konfigurasi build tidak valid: tenant tidak ditemukan.');
            return;
        }
        $tenantDb = (string)$tenantRow->db_name;

        try {
            $versionName = date('Y.m.d');
            $versionCode = time();
            $buildConfig = $configService->getBuildConfig($tenantDb, $versionName, $versionCode);
        } catch (Exception $e) {
            $this->sendError(422, 'CONFIG_ERROR', 'Konfigurasi build tidak valid: ' . $e->getMessage());
            return;
        }

        // 4. Trigger GitHub Actions (same pattern as triggerAndroidBuild)
        $ghPat   = (string)getenv('NOS_GH_PAT_ANDROID_BUILD');
        $ghOwner = (string)(getenv('NOS_GH_OWNER') ?: getenv('GITHUB_REPO_OWNER'));
        $ghRepo  = (string)(getenv('NOS_GH_REPO')  ?: getenv('GITHUB_REPO_NAME'));

        if ($ghPat !== '' && $ghOwner !== '' && $ghRepo !== '') {
            $dispatchUrl = "https://api.github.com/repos/{$ghOwner}/{$ghRepo}/actions/workflows/android-build.yml/dispatches";
            $payload = json_encode([
                'ref'    => 'main',
                'inputs' => [
                    'tenant_code'              => $buildConfig['tenant_code'],
                    'app_name'                 => $buildConfig['app_name'],
                    'version_name'             => $buildConfig['version_name'],
                    'version_code'             => (string)$buildConfig['version_code'],
                    'application_id_siswa'     => $buildConfig['application_id_siswa'],
                    'application_id_guru'      => $buildConfig['application_id_guru'],
                    'application_id_orangtua'  => $buildConfig['application_id_orangtua'],
                    'primary_color'            => $buildConfig['primary_color'],
                    'logo_url'                 => $buildConfig['logo_url'],
                ],
            ], JSON_UNESCAPED_SLASHES);

            $ch = curl_init($dispatchUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $payload,
                CURLOPT_HTTPHEADER     => [
                    'Accept: application/vnd.github+json',
                    'Authorization: Bearer ' . $ghPat,
                    'Content-Type: application/json',
                    'User-Agent: NOS-Android-Build/1.0',
                    'X-GitHub-Api-Version: 2022-11-28',
                ],
                CURLOPT_TIMEOUT        => 15,
            ]);
            $rawResp  = curl_exec($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr  = curl_error($ch);
            curl_close($ch);

            if ($curlErr !== '' || $httpCode < 200 || $httpCode >= 300) {
                $errMsg = $curlErr !== '' ? $curlErr : "GitHub API returned HTTP {$httpCode}: " . (string)$rawResp;
                $this->sendError(502, 'GITHUB_API_ERROR', 'Build trigger ke GitHub gagal: ' . $errMsg);
                return;
            }
        }

        // 5. Set status back to 'pending'
        $this->saas_backoffice->getMasterDb()
            ->where('kode_tenant', $kode)
            ->update('saas_tenants', [
                'android_build_status'       => 'pending',
                'android_build_requested_at' => date('Y-m-d H:i:s'),
            ]);

        // 6. Audit log
        $this->saas_backoffice->audit(
            $actor,
            'android.build_retry',
            'tenant',
            $kode,
            'Build APK Android di-retry untuk tenant ' . $kode,
            ['version_name' => $versionName ?? '']
        );

        $this->sendSuccess(['message' => 'Build retry berhasil diinisiasi.', 'tenant_code' => $kode]);
    }

    // -------------------------------------------------------------------------
    // Messenger Tahap 5 — Owner CRM Panel
    // -------------------------------------------------------------------------

    public function crmMoments(): void
    {
        $this->requireBackofficeRole(['owner']);
        $limit = max(1, min(100, (int)($this->input->get('limit') ?: 20)));
        $this->respond(function () use ($limit) {
            return ['data' => $this->saas_backoffice->getCrmMoments($limit)];
        }, 'Momen CRM dimuat.');
    }

    public function crmActions(): void
    {
        $actor = $this->requireBackofficeRole(['owner']);
        $this->requirePost();
        $this->respond(function () use ($actor) {
            $in         = $this->getJsonInput();
            $tenantId   = (int)($in['tenant_id'] ?? 0);
            $actionType = (string)($in['action_type'] ?? 'lainnya');
            $catatan    = (string)($in['catatan'] ?? '');
            if ($tenantId <= 0) {
                throw new RuntimeException('tenant_id wajib diisi.');
            }
            $this->saas_backoffice->logCrmAction($tenantId, $actionType, $catatan, (int)$actor->id);
            return ['success' => true];
        }, 'Tindakan CRM dicatat.');
    }

    public function crmHistory($tenantId = 0): void
    {
        $this->requireBackofficeRole(['owner']);
        $this->respond(function () use ($tenantId) {
            return ['data' => $this->saas_backoffice->getCrmHistory((int)$tenantId)];
        }, 'Riwayat CRM dimuat.');
    }

    // -------------------------------------------------------------------------
    // RYU AI Companion — Quota management (Owner only)
    // -------------------------------------------------------------------------

    /**
     * GET /api/v1/saasowner/ai/quota/:tenant_id
     * Owner auth required.
     */
    public function aiQuotaByTenant($tenantId = 0): void
    {
        $this->requireBackofficeRole(['owner']);
        $this->respond(function () use ($tenantId) {
            $this->load->library('Ai_quota_service', null, 'ryu_quota_owner');
            $quota = $this->ci->ryu_quota_owner->getQuotaUsage((int)$tenantId);
            return ['quota' => $quota, 'tenant_id' => (int)$tenantId];
        }, 'Kuota RYU tenant dimuat.');
    }

    /**
     * POST /api/v1/saasowner/ai/quota/topup
     * Owner auth required.
     * Body: { tenant_id: int, tokens: int, keterangan: string }
     */
    public function aiQuotaTopup(): void
    {
        $actor = $this->requireBackofficeRole(['owner']);
        $this->requirePost();
        $this->respond(function () use ($actor) {
            $in       = $this->getJsonInput();
            $tenantId = (int)($in['tenant_id'] ?? 0);
            $tokens   = (int)($in['tokens'] ?? 0);
            if ($tenantId <= 0) {
                throw new RuntimeException('tenant_id wajib diisi.');
            }
            if ($tokens <= 0) {
                throw new RuntimeException('tokens harus lebih dari 0.');
            }
            $this->load->library('Ai_quota_service', null, 'ryu_quota_topup');
            $this->ci->ryu_quota_topup->topupQuota($tenantId, $tokens, (int)$actor->id);
            $newQuota = $this->ci->ryu_quota_topup->getQuotaUsage($tenantId);
            return ['success' => true, 'new_total' => $newQuota['total']];
        }, 'Topup kuota RYU berhasil.');
    }
}
