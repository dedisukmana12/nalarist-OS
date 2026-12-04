<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Rapor_exception.php';
require_once __DIR__ . '/../libraries/Rapor_authorization.php';
require_once __DIR__ . '/../libraries/Rapor_service.php';
require_once __DIR__ . '/../libraries/Rapor_wali_service.php';
require_once __DIR__ . '/../libraries/Rapor_cetak_service.php';

/** Print and native RDM/e-Rapor export endpoints for the rapor SPA. */
class Api_v1_rapor_cetak extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Rapor_authorization', null, 'rapor_auth');
        $this->load->library('Rapor_service', null, 'rapor_service');
        $this->load->library('Rapor_wali_service', null, 'rapor_wali');
        $this->load->library('Rapor_cetak_service', null, 'rapor_cetak');
        if (function_exists('saas_require_feature') && saas_has_feature('rapor')) saas_require_feature('rapor', 'Rapor');
        $this->requireFeature('rapor', 'Rapor');
    }

    protected function respond(callable $callback, string $message = 'OK'): void
    {
        $this->requirePermission('rapor', 'view');
        try { $this->sendSuccess($callback(), $message); }
        catch (Rapor_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_rapor_cetak: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan cetak rapor gagal diproses.'); }
    }
    protected function positiveId($value, string $label): int
    {
        $id = (int)$value; if ($id <= 0) throw new Rapor_exception('ID ' . strtolower($label) . ' tidak valid.'); return $id;
    }
    protected function sendBinary(array $file): void
    {
        $this->output->set_status_header(200)->set_content_type($file['mime'])
            ->set_header('Content-Disposition: attachment; filename="' . $file['filename'] . '"')
            ->set_header('X-Content-Type-Options: nosniff')->set_header('Cache-Control: private, no-store')
            ->set_header('Content-Length: ' . strlen($file['bytes']))->set_output($file['bytes'])->_display();
        exit;
    }

    public function report()
    {
        $user = $this->requireAuth(); $studentId = $this->positiveId($this->input->get('id_siswa'), 'siswa'); $type = strtolower((string)$this->input->get('type', true));
        $this->respond(function () use ($user, $studentId, $type) { return $this->rapor_cetak->report($user, $studentId, $type); }, 'Payload rapor siap cetak dimuat.');
    }

    public function reportClass()
    {
        $user = $this->requireAuth(); $classId = $this->positiveId($this->input->get('id_kelas'), 'kelas'); $type = strtolower((string)$this->input->get('type', true)) ?: 'akhir';
        $this->respond(function () use ($user, $classId, $type) { return $this->rapor_cetak->reportBatch($user, $classId, $type); }, 'Payload cetak rapor satu kelas dimuat.');
    }

    public function leger()
    {
        $user = $this->requireAuth(); $classId = $this->positiveId($this->input->get('id_kelas'), 'kelas'); $mapelId = (int)$this->input->get('id_mapel'); $type = strtolower((string)$this->input->get('type', true)) ?: 'leger';
        $this->respond(function () use ($user, $classId, $mapelId, $type) { return $this->rapor_cetak->leger($user, $classId, $mapelId, $type); }, 'Payload leger/DKN dimuat.');
    }

    public function exportRdm()
    {
        $user = $this->requireAuth(); $this->requirePermission('rapor', 'view');
        try {
            $classId = $this->positiveId($this->input->get('id_kelas'), 'kelas'); $mapelId = (int)$this->input->get('id_mapel');
            $source = strtolower((string)$this->input->get('source', true)) ?: 'gabungan'; $format = strtolower((string)$this->input->get('format', true)) ?: 'rdm_pas';
            $file = strtolower((string)$this->input->get('file', true)) === 'csv' ? $this->rapor_cetak->exportRdmCsv($user, $classId, $mapelId, $source, $format) : $this->rapor_cetak->exportRdm($user, $classId, $mapelId, $source, $format);
            $this->sendBinary($file);
        } catch (Rapor_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Rapor RDM export: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Ekspor RDM gagal dibuat.'); }
    }
}
