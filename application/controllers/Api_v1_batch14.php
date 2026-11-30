<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Portal_exception.php';
require_once __DIR__ . '/../libraries/Rapor_exception.php';
require_once __DIR__ . '/../libraries/Rapor_narasi_service.php';
require_once __DIR__ . '/../libraries/Smk_pkl_service.php';
require_once __DIR__ . '/../libraries/Supervision_package_service.php';

/** Batch 14 multi-jenjang academic features. */
class Api_v1_batch14 extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Settings_service', null, 'settings_service');
        $this->load->library('Rapor_authorization', null, 'rapor_auth');
        $this->load->library('Rapor_narasi_service', null, 'narasi_service');
        $this->load->library('Smk_pkl_service', null, 'pkl_service');
        $this->load->library('Supervision_package_service', null, 'supervision_package');
    }

    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }

    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try { $this->sendSuccess($callback(), $message, [], $code); }
        catch (Portal_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Rapor_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_batch14: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan fitur jenjang gagal diproses.'); }
    }

    protected function requireNarrative(): void
    {
        $profile = $this->settings_service->schoolProfile();
        if (empty($profile['terminology']['narrative_report'])) $this->sendError(403, 'FEATURE_NOT_AVAILABLE', 'Rapor narasi hanya tersedia untuk PAUD/TK/RA atau jaringan JSAN.');
    }

    protected function requireSmk(): void
    {
        $profile = $this->settings_service->schoolProfile();
        if ($profile['jenjang_code'] !== 'smk') $this->sendError(403, 'FEATURE_NOT_AVAILABLE', 'Fitur PKL hanya tersedia untuk jenjang SMK/MAK.');
    }

    public function narasiList()
    {
        $user = $this->requireAuth(); $this->requirePermission('rapor', 'view'); $this->requireNarrative();
        $this->respond(function () use ($user) { return $this->narasi_service->listReport($user); }, 'Data rapor narasi dimuat.');
    }

    public function narasiDetail()
    {
        $user = $this->requireAuth(); $this->requirePermission('rapor', 'view'); $this->requireNarrative();
        $id = (int)$this->input->get('id');
        if ($id <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID rapor tidak valid.');
        $this->respond(function () use ($user, $id) {
            $report = $this->narasi_service->report($id);
            if (!$this->rapor_auth->globalManager($user)) $this->rapor_auth->assertWaliClass($user, (int)$report['report']->id_kelas);
            return $report;
        }, 'Detail rapor narasi dimuat.');
    }

    public function narasiSave()
    {
        $user = $this->requireAuth(); $this->requirePermission('rapor', 'teach'); $this->requirePost(); $this->requireNarrative();
        $this->respond(function () use ($user) { return $this->narasi_service->saveReport($user, $this->getJsonInput()); }, 'Rapor narasi disimpan.', 201);
    }

    public function narasiDelete()
    {
        $user = $this->requireAuth(); $this->requirePermission('rapor', 'manage'); $this->requirePost(); $this->requireNarrative();
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID rapor tidak valid.');
        $this->respond(function () use ($user, $id) { return $this->narasi_service->deleteReport($user, $id); }, 'Rapor narasi dihapus.');
    }

    public function narasiPrint()
    {
        $user = $this->requireAuth(); $this->requirePermission('rapor', 'view'); $this->requireNarrative();
        $id = (int)$this->input->get('id');
        if ($id <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID rapor tidak valid.');
        $report = $this->narasi_service->report($id);
        if (!$this->rapor_auth->globalManager($user)) $this->rapor_auth->assertWaliClass($user, (int)$report['report']->id_kelas);
        $this->output->set_status_header(200)->set_content_type('text/html', 'utf-8')->set_header('Cache-Control: private, no-store')->set_header('X-Content-Type-Options: nosniff')->set_output($this->narasi_service->printHtml($id))->_display();
        exit;
    }

    public function pklOverview()
    {
        $user = $this->requireAuth(); $this->requirePermission('kesiswaan', 'view'); $this->requireSmk();
        $this->respond(function () { return $this->pkl_service->overview(); }, 'Data PKL dimuat.');
    }

    public function pklSave()
    {
        $user = $this->requireAuth(); $this->requirePermission('kesiswaan', 'manage'); $this->requirePost(); $this->requireSmk();
        $this->respond(function () use ($user) { return $this->pkl_service->save($user, $this->getJsonInput()); }, 'Data PKL disimpan.', 201);
    }

    public function pklDelete()
    {
        $user = $this->requireAuth(); $this->requirePermission('kesiswaan', 'manage'); $this->requirePost(); $this->requireSmk();
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID PKL tidak valid.');
        $this->respond(function () use ($id) { return $this->pkl_service->delete($id); }, 'Data PKL dihapus.');
    }

    public function supervisionPackage()
    {
        $user = $this->requireAuth(); $this->requirePermission('kurikulum', 'manage');
        $format = strtolower((string)$this->input->get('format', true));
        if ($format === 'html') {
            $this->output->set_status_header(200)->set_content_type('text/html', 'utf-8')->set_header('Cache-Control: private, no-store')->set_header('X-Content-Type-Options: nosniff')->set_output($this->supervision_package->html())->_display();
            exit;
        }
        $this->respond(function () { return $this->supervision_package->package(); }, 'Paket supervisi pengawas berhasil dibuat.');
    }
}
