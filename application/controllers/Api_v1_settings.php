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
}
