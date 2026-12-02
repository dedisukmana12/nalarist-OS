<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Public_exception.php';
require_once __DIR__ . '/../libraries/Saas_public_service.php';
require_once __DIR__ . '/../libraries/Saas_backoffice_service.php';

/** Public SaaS landing API. Reads and writes only the SaaS master database. */
class Api_v1_saas_public extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('Saas_public_service', null, 'saas_public_service');
        $this->load->library('Saas_backoffice_service', null, 'saas_backoffice_service');
    }

    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }

    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try {
            $this->sendSuccess($callback(), $message, [], $code);
        } catch (Public_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_saas_public: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan landing page gagal diproses.');
        }
    }

    public function legacyBlocked()
    {
        $this->sendError(410, 'LEGACY_ENDPOINT_DISABLED', 'Endpoint lead lama telah dinonaktifkan. Gunakan form landing modern.');
    }

    public function landing()
    {
        $this->respond(function () {
            $landing=$this->saas_public_service->landing();
            $landing['packages']=$this->saas_backoffice_service->listPackages(true);
            return$landing;
        }, 'Landing SaaS NOS.');
    }

    public function submitLead()
    {
        $this->requirePost();
        $input=$this->getJsonInput();
        foreach([
            'kabupaten_kota'=>'Belum diinformasikan',
            'catatan'=>'',
            'kebutuhan_utama'=>'Jadwalkan Demo Produk',
            'rentang_siswa'=>'150 - 300 siswa',
            'ref'=>'landing_page',
            'website'=>'',
        ]as$field=>$default){
            if(!isset($input[$field])||trim((string)$input[$field])==='')$input[$field]=$default;
        }
        if(!array_key_exists('butuh_custom_domain',$input))$input['butuh_custom_domain']=false;
        $this->respond(function () use ($input) { return $this->saas_public_service->submitLead($input); }, 'Lead SaaS berhasil disimpan.', 201);
    }
}
