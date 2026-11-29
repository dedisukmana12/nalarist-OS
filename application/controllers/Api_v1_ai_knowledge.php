<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Ai_exception.php';
require_once __DIR__ . '/../libraries/Ai_authorization.php';
require_once __DIR__ . '/../libraries/Ai_knowledge_service.php';

/** Modular knowledge-base administration and citation search API. */
class Api_v1_ai_knowledge extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Ai_authorization', null, 'ai_auth');
        $this->load->library('AiKnowledgeEngine', null, 'aiknowledgeengine');
        $this->load->library('Ai_knowledge_service', null, 'ai_knowledge');
        if (function_exists('saas_require_feature') && saas_has_feature('ai')) saas_require_feature('ai', 'AI');
        $this->requireFeature('ai', 'AI');
    }

    protected function requireView(): void { $this->requirePermission('ai_studio', 'view'); }
    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }
    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try { $this->sendSuccess($callback(), $message, [], $code); }
        catch (Ai_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_ai_knowledge: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan knowledge base gagal.'); }
    }

    public function docs()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->ai_knowledge->docs($user, (string)$this->input->get('scope', true)); });
    }

    public function saveDoc()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_knowledge->saveDoc($user, $this->getJsonInput()); }, 'Dokumen KBA disimpan dan diindeks.', 201);
    }

    public function toggleDoc()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_knowledge->toggleDoc($user, $this->getJsonInput()); }, 'Status dokumen diperbarui.');
    }

    public function deleteDoc()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_knowledge->deleteDoc($user, $this->getJsonInput()); }, 'Dokumen KBA dihapus.');
    }

    public function search()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) {
            return $this->ai_knowledge->search($user, (string)$this->input->get('q', true), (string)$this->input->get('scope', true), (int)$this->input->get('limit'));
        }, 'Pencarian KBA selesai.');
    }

    public function skills()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->ai_knowledge->skills($user, (string)$this->input->get('scope', true)); });
    }
}
