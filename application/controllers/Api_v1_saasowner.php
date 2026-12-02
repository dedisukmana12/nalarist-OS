<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Saas_backoffice_service.php';
require_once __DIR__ . '/../libraries/Saas_accounting_service.php';
require_once __DIR__ . '/../libraries/Saas_legal_doc_service.php';
require_once __DIR__ . '/../libraries/Demo_school_seeder_service.php';
require_once __DIR__ . '/../libraries/Legacy_garuda_migrator_service.php';
require_once __DIR__ . '/../libraries/Fcm_push_service.php';
require_once __DIR__ . '/../libraries/Maintenance_automation_service.php';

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
        if(in_array($method,['login','forgotPasswordRequest','forgotPasswordReset'],true))return;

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
        ];

        try {
            $actor=$this->actor();
            $this->saas_backoffice->assertRole($actor,$roles[$method]??['owner']);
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
            return$this->saas_backoffice->requestOwnerPasswordReset((string)($in['username']??''),(string)($in['whatsapp']??''),(string)$this->input->ip_address());
        },'Jika data akun cocok, kode OTP telah dikirim ke WhatsApp terdaftar.',201);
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

    public function bootstrap()
    {
        try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}
        $this->respond(function()use($actor){
            $overview=$this->saas_backoffice->overview($actor);
            if(in_array((string)$actor->role,['owner','accounting'],true))$overview['accounting_summary']=$this->saas_accounting->accountingSummary($actor);
            return ['actor'=>['id'=>(int)$actor->id,'role'=>$actor->role,'nama'=>$actor->nama],'overview'=>$overview];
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

    public function quotation(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_accounting->quotation($actor,$this->getJsonInput());},'Quotation dibuat.',201);}
    public function invoice(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_accounting->invoice($actor,$this->getJsonInput());},'Invoice dibuat.',201);}
    public function receipt(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_accounting->receipt($actor,$this->getJsonInput());},'Receipt dicatat dan invoice dilunasi.',201);}
    public function partnerCommissions(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->respond(function()use($actor){return$this->saas_backoffice->commissionDashboard($actor);},'Komisi dan dompet mitra dimuat.');}
    public function commissionPayout(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_accounting->payoutCommission($actor,(int)($in['id']??0));},'Komisi dicairkan.');}
    public function commissionPartnerPayout(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();$amount=$in['amount']??null;if($amount!==null&&$amount!==''&&(!is_numeric($amount)||(float)$amount<0))throw new RuntimeException('Nominal pencairan tidak valid.');return$this->saas_accounting->payoutPartnerCommissions($actor,(int)($in['partner_id']??0),$amount!==null&&$amount!==''?(float)$amount:null,!empty($in['include_saved']));},'Dompet komisi mitra dicairkan.');}

    public function travelRequest(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_accounting->travelRequest($actor,$this->getJsonInput());},'Kasbon dinas diajukan.',201);}
    public function travelPay(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_accounting->travelPay($actor,(int)($in['id']??0));},'Kasbon dicairkan.');}
    public function travelLpj(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_accounting->travelSubmit($actor,$this->getJsonInput());},'LPJ diterima.',201);}
    public function travelSettlement(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){$in=$this->getJsonInput();return$this->saas_accounting->travelSettlement($actor,(int)($in['id']??0));},'Settlement kasbon diproses.');}
    public function payroll(){try{$actor=$this->actor();}catch(RuntimeException$e){$this->sendError(401,'UNAUTHENTICATED','Sesi cockpit SaaS telah berakhir.');}$this->requirePost();$this->respond(function()use($actor){return$this->saas_accounting->payroll($actor,$this->getJsonInput());},'Payroll diposting.',201);}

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
}
