<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Portal_exception.php';
require_once __DIR__ . '/../libraries/Settings_service.php';

/** Admin/Kepsek school settings and onboarding API. */
class Api_v1_settings extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('MantaAiClient', null, 'ai_client');
        $this->load->library('Settings_service', null, 'settings_service');
    }

    protected function requireGet(): void
    {
        if ($this->input->method() !== 'get') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode GET.');
        }
    }

    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try {
            $this->sendSuccess($callback(), $message, [], $code);
        } catch (Portal_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_settings: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan pengaturan sekolah gagal diproses.');
        }
    }

    public function profile()
    {
        $this->requireGet();
        $this->requirePermission('settings', 'view');
        $this->respond(function () {
            return $this->settings_service->profile();
        }, 'Profil sekolah dimuat.');
    }

    public function saveProfile()
    {
        $this->requirePostPermission('settings', 'manage');
        $this->respond(function () {
            return $this->settings_service->saveProfile($this->getJsonInput());
        }, 'Profil sekolah berhasil disimpan.');
    }

    public function onboardingStatus()
    {
        $this->requireGet();
        $this->requirePermission('settings', 'view');
        $this->respond(function () {
            return $this->settings_service->onboardingStatus();
        }, 'Status penyiapan sekolah dimuat.');
    }

    public function featurePreset()
    {
        $this->requirePostPermission('settings', 'manage');
        $this->respond(function () {
            return $this->settings_service->saveFeaturePreset($this->getJsonInput());
        }, 'Preset fitur jenjang diterapkan.');
    }

    public function supportTicket()
    {
        $this->requirePostPermission('settings', 'manage');
        $identity = $this->supportIdentity();
        if ($identity['tenant_id'] <= 0) {
            $this->sendError(403, 'TENANT_CONTEXT_REQUIRED', 'Konteks tenant sekolah tidak tersedia.');
            return;
        }
        $this->load->library('Saas_backoffice_service', null, 'saas_backoffice');
        $this->respond(function () use ($identity) {
            return $this->saas_backoffice->createTenantTicket(
                $identity['tenant_id'],
                $identity['school'],
                $identity['jenjang'],
                $identity['requester'],
                $this->getJsonInput()
            );
        }, 'Tiket Support IT berhasil dikirim ke Helpdesk NOS.', 201);
    }

    public function supportTickets()
    {
        $this->requireGet();
        $this->requirePermission('settings', 'view');
        $identity = $this->supportTenantContext();
        if ($identity['tenant_id'] <= 0) {
            $this->sendError(403, 'TENANT_CONTEXT_REQUIRED', 'Konteks tenant sekolah tidak tersedia.');
            return;
        }
        $this->load->library('Saas_backoffice_service', null, 'saas_backoffice');
        $this->respond(function () use ($identity) {
            return ['items' => $this->saas_backoffice->tenantHelpdeskTickets($identity['tenant_id'])];
        }, 'Tiket Support IT dimuat.');
    }

    public function supportMessages()
    {
        $this->requireGet();
        $this->requirePermission('settings', 'view');
        $identity = $this->supportTenantContext();
        if ($identity['tenant_id'] <= 0) {
            $this->sendError(403, 'TENANT_CONTEXT_REQUIRED', 'Konteks tenant sekolah tidak tersedia.');
            return;
        }
        $this->load->library('Saas_backoffice_service', null, 'saas_backoffice');
        $ticketId = (int)$this->input->get('ticket_id');
        $this->respond(function () use ($identity, $ticketId) {
            return ['items' => $this->saas_backoffice->tenantHelpdeskMessages($identity['tenant_id'], $ticketId)];
        }, 'Pesan Support IT dimuat.');
    }

    public function supportMessage()
    {
        $this->requirePostPermission('settings', 'manage');
        $identity = $this->supportTenantContext();
        if ($identity['tenant_id'] <= 0) {
            $this->sendError(403, 'TENANT_CONTEXT_REQUIRED', 'Konteks tenant sekolah tidak tersedia.');
            return;
        }
        $this->load->library('Saas_backoffice_service', null, 'saas_backoffice');
        $this->respond(function () use ($identity) {
            $input = $this->getJsonInput();
            return $this->saas_backoffice->sendTenantHelpdeskMessage(
                $identity['tenant_id'],
                (int)($input['ticket_id'] ?? 0),
                $identity['requester'],
                (string)($input['message'] ?? '')
            );
        }, 'Pesan Support IT berhasil dikirim.', 201);
    }

    protected function supportTenantContext(): array
    {
        $authUser = (array)$this->authUser;
        return [
            'tenant_id' => (int)($authUser['tenant_id'] ?? $authUser['saas_tenant_id'] ?? $authUser['id_tenant'] ?? 0),
            'requester' => trim((string)($authUser['nama'] ?? $authUser['nama_lengkap'] ?? $authUser['name'] ?? $authUser['username'] ?? 'Admin/Operator Sekolah')),
        ];
    }

    protected function supportIdentity(): array
    {
        $context = $this->supportTenantContext();
        $profile = (array)$this->settings_service->profile();
        return [
            'tenant_id' => $context['tenant_id'],
            'school' => (string)($profile['sekolah'] ?? ''),
            'jenjang' => (string)($profile['jenjang_label'] ?? $profile['jenjang_code'] ?? ''),
            'requester' => $context['requester'],
        ];
    }
}
