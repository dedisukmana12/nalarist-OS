<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Fcm_push_service.php';
class Api_v1_mobile extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody=null;protected $authUser=null;
    public function __construct(){parent::__construct();$this->load->library('Fcm_push_service',null,'fcm_push');}
    public function register(){if($this->input->method()!=='post')$this->sendError(405,'METHOD_NOT_ALLOWED','Gunakan metode POST.');try{$result=$this->fcm_push->register($this->getJsonInput());$this->sendSuccess($result,'Device token FCM terdaftar dan terikat ke akun.');}catch(RuntimeException$e){if($e->getMessage()==='UNAUTHENTICATED')$this->sendError(401,'UNAUTHENTICATED','Sesi login telah berakhir.');if($e->getMessage()==='FORBIDDEN')$this->sendError(403,'FORBIDDEN','Device token tidak boleh ditautkan lintas pengguna.');if($e->getMessage()==='MOBILE_TOKEN_EXPIRED')$this->sendError(401,'MOBILE_TOKEN_EXPIRED','Token mobile telah kedaluwarsa.');$this->sendError(422,'VALIDATION_ERROR',$e->getMessage());}}
    public function guard(){try{$token=trim((string)$this->input->get('device_token'));$requested=['id_siswa'=>(int)$this->input->get('id_siswa'),'id_guru'=>(int)$this->input->get('id_guru')];$result=$this->fcm_push->guardToken($token,$requested);$this->sendSuccess($result,'Token mobile valid dan kepemilikannya terverifikasi.');}catch(RuntimeException$e){if($e->getMessage()==='UNAUTHENTICATED')$this->sendError(401,'UNAUTHENTICATED','Sesi login telah berakhir.');if(in_array($e->getMessage(),['FORBIDDEN','MOBILE_TOKEN_EXPIRED'],true))$this->sendError(403,'FORBIDDEN','Token expired atau bukan milik pengguna aktif.');$this->sendError(422,'VALIDATION_ERROR',$e->getMessage());}}
}
