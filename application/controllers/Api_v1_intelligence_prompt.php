<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Ai_exception.php';
require_once __DIR__ . '/../libraries/Ai_authorization.php';
require_once __DIR__ . '/../libraries/Nos_ai_branding.php';
require_once __DIR__ . '/../libraries/Nos_intelligence_prompt_catalog.php';
require_once __DIR__ . '/../libraries/Nos_intelligence_prompt_service.php';

/**
 * REST API v1 controller for NOS Intelligence Prompt (Sub-module of NOS AI Studio, Plug & Play Add-On).
 */
class Api_v1_intelligence_prompt extends CI_Controller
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
        $this->load->library('MantaAiClient', null, 'ai_client');
        $this->load->library('Saas_ai_service', null, 'saas_ai');
        $this->load->library('AiKnowledgeEngine', null, 'aiknowledgeengine');
        $this->load->library('Nos_intelligence_prompt_service', null, 'prompt_engine');

        $this->requireFeature('ai', 'NOS AI Studio');
        $this->requireAddonEnabled();
    }

    protected function requireAddonEnabled(): void
    {
        if (defined('NOS_IS_OWNER') && NOS_IS_OWNER) return;
        $addonKey = Nos_intelligence_prompt_catalog::ADDON_KEY;
        $enabled = false;
        if (function_exists('saas_features')) {
            $features = saas_features();
            $enabled = is_array($features) && !empty($features[$addonKey]);
        } else {
            $features = json_decode((string)(defined('NOS_TENANT_FEATURES') ? NOS_TENANT_FEATURES : '{}'), true);
            $enabled = is_array($features) && !empty($features[$addonKey]);
        }
        if (!$enabled) {
            $this->sendError(
                403,
                'FEATURE_NOT_AVAILABLE',
                'Add-On NOS Intelligence Prompt belum diaktifkan untuk paket sekolah ini. Silakan aktifkan melalui paket Add-On NOS.'
            );
        }
    }

    protected function requireView(): void
    {
        $this->requirePermission('ai_studio', 'view');
    }

    protected function requireManage(): void
    {
        $this->requirePermission('ai_studio', 'manage');
    }

    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
    }

    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try {
            $this->sendSuccess(Nos_ai_branding::project($callback()), $message, [], $code);
        } catch (Ai_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), Nos_ai_branding::sanitizeText($e->getMessage()));
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_intelligence_prompt: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan NOS Intelligence Prompt gagal diproses.');
        }
    }

    public function bootstrap()
    {
        $user = $this->requireAuth();
        $this->requireView();
        $this->respond(function () use ($user) {
            return $this->prompt_engine->bootstrap($user);
        }, 'Data NOS Intelligence Prompt berhasil dimuat.');
    }

    public function curriculumContext()
    {
        $user = $this->requireAuth();
        $this->requireView();
        $mapelId = (int)$this->input->get('id_mapel');
        $fase = trim((string)$this->input->get('fase', true)) ?: 'E';
        $proyekId = (int)$this->input->get('id_proyek');
        $this->respond(function () use ($user, $mapelId, $fase, $proyekId) {
            return $this->prompt_engine->curriculumContext($user, $mapelId, $fase, $proyekId);
        }, 'Konteks kurikulum terisolasi berhasil dimuat.');
    }

    public function generate()
    {
        $user = $this->requireAuth();
        $this->requireView();
        $this->requirePost();
        $this->respond(function () use ($user) {
            return $this->prompt_engine->generate($user, $this->getJsonInput());
        }, 'Prompt bahan ajar profesional berhasil disusun.', 201);
    }

    public function evaluate()
    {
        $user = $this->requireAuth();
        $this->requireView();
        $this->requirePost();
        $this->respond(function () use ($user) {
            return $this->prompt_engine->evaluate($user, $this->getJsonInput());
        }, 'Evaluasi kualitas prompt selesai.');
    }

    public function optimize()
    {
        $user = $this->requireAuth();
        $this->requireView();
        $this->requirePost();
        $this->respond(function () use ($user) {
            return $this->prompt_engine->optimize($user, $this->getJsonInput());
        }, 'Prompt berhasil dioptimalkan menjadi versi baru.');
    }

    public function library()
    {
        $user = $this->requireAuth();
        $this->requireView();
        $filters = [
            'scope' => (string)$this->input->get('scope', true),
            'target_platform' => (string)$this->input->get('target_platform', true),
            'q' => (string)$this->input->get('q', true),
        ];
        $this->respond(function () use ($user, $filters) {
            return $this->prompt_engine->library($user, $filters);
        }, 'Pustaka prompt guru dimuat.');
    }

    public function detail()
    {
        $user = $this->requireAuth();
        $this->requireView();
        $id = (int)$this->input->get('id');
        $this->respond(function () use ($user, $id) {
            return $this->prompt_engine->detail($user, $id);
        }, 'Detail riwayat versi prompt dimuat.');
    }

    public function delete()
    {
        $user = $this->requireAuth();
        $this->requireView();
        $this->requirePost();
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $this->respond(function () use ($user, $id) {
            return $this->prompt_engine->delete($user, $id);
        }, 'Prompt berhasil dihapus.');
    }

    public function requestApproval()
    {
        $user = $this->requireAuth();
        $this->requireView();
        $this->requirePost();
        $id = (int)($this->getJsonInput()['prompt_id'] ?? 0);
        $this->respond(function () use ($user, $id) {
            return $this->prompt_engine->requestApproval($user, $id);
        }, 'Prompt diajukan untuk persetujuan Blueprint Sekolah.');
    }

    public function reviewApproval()
    {
        $user = $this->requireAuth();
        $this->requireManage();
        $this->requirePost();
        $this->respond(function () use ($user) {
            return $this->prompt_engine->reviewApproval($user, $this->getJsonInput());
        }, 'Keputusan persetujuan Blueprint Sekolah disimpan.');
    }
}
