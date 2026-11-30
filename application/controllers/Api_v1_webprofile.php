<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Operasional_exception.php';
require_once __DIR__ . '/../libraries/Operasional_authorization.php';
require_once __DIR__ . '/../libraries/Webprofile_service.php';

/** Modular website profile CMS API. */
class Api_v1_webprofile extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Operasional_authorization', null, 'operasional_auth');
        $this->load->library('Webprofile_service', null, 'webprofile_service');
        if (function_exists('saas_require_feature') && saas_has_feature('wakamad')) saas_require_feature('wakamad', 'Website Profil CMS');
        $this->requireFeature('wakamad', 'Website Profil CMS');
    }

    protected function requirePost(): void { if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.'); }
    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try { $this->sendSuccess($callback(), $message, [], $code); }
        catch (Operasional_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_webprofile: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan website profil gagal.'); }
    }
    protected function id($value): int { $id = (int)$value; if ($id <= 0) throw new Operasional_exception('ID tidak valid.'); return $id; }

    public function overview() { $user = $this->requireAuth(); $this->respond(function () use ($user) { return $this->webprofile_service->overview($user); }); }
    public function saveConfig() { $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->webprofile_service->saveConfig($user, $this->getJsonInput()); }, 'Konfigurasi website disimpan.'); }
    public function saveSection() { $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->webprofile_service->saveSection($user, $this->getJsonInput()); }, 'Section disimpan.', 201); }
    public function deleteSection() { $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->webprofile_service->deleteSection($user, $this->id($this->getJsonInput()['id'] ?? 0)); }, 'Section dihapus.'); }
    public function saveSectionItem() { $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->webprofile_service->saveSectionItem($user, $this->getJsonInput()); }, 'Item section disimpan.', 201); }
    public function deleteSectionItem() { $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->webprofile_service->deleteSectionItem($user, $this->id($this->getJsonInput()['id'] ?? 0)); }, 'Item section dihapus.'); }
    public function savePost() { $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->webprofile_service->savePost($user, $this->getJsonInput()); }, 'Artikel disimpan.', 201); }
    public function deletePost() { $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->webprofile_service->deletePost($user, $this->id($this->getJsonInput()['id'] ?? 0)); }, 'Artikel dihapus.'); }
    public function sitemap()
    {
        $this->output->set_status_header(200)->set_content_type('application/xml', 'utf-8')->set_header('Cache-Control: public, max-age=3600')->set_output($this->webprofile_service->sitemap())->_display(); exit;
    }
}
