<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Cbt_exception.php';
require_once __DIR__ . '/../libraries/Cbt_authorization.php';
require_once __DIR__ . '/../libraries/Cbt_files.php';
require_once __DIR__ . '/../libraries/Cbt_service.php';

/** Modular CBT command center, banks, schedules, token and package preparation. */
class Api_v1_cbt extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Cbt_authorization', null, 'cbt_auth');
        $this->load->library('Cbt_files', null, 'cbt_files');
        $this->load->library('Cbt_service', null, 'cbt_service');
        if (function_exists('saas_require_feature') && saas_has_feature('cbt')) saas_require_feature('cbt', 'CBT');
        $this->requireFeature('cbt', 'CBT');
    }

    protected function requireView(): void { $this->requirePermission('cbt', 'view'); }
    protected function requireManage(): void { $this->requirePermission('cbt', 'manage'); }
    protected function requireTeach(): void { $this->requirePermission('cbt', 'teach'); }
    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }
    protected function respond(callable $callback, string $message = 'OK', int $code = 200, array $meta = []): void
    {
        try { $this->sendSuccess($callback(), $message, $meta, $code); }
        catch (Cbt_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_cbt: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan CBT gagal diproses.'); }
    }
    protected function positiveId($raw, string $label): int
    {
        $id = (int)$raw; if ($id <= 0) throw new Cbt_exception('ID ' . strtolower($label) . ' tidak valid.'); return $id;
    }
    protected function canViewToken($user): bool
    {
        if ($this->cbt_auth->globalManager($user)) return true;
        $guruId = $this->cbt_auth->guruId($user);
        return $guruId > 0 && (int)$this->db->from('cbt_pengawas')->where('id_guru', (string)$guruId)->count_all_results() > 0;
    }
    protected function sendBinary(array $file): void
    {
        $this->output->set_status_header(200)->set_content_type($file['mime'])
            ->set_header('Content-Disposition: attachment; filename="' . $file['filename'] . '"')
            ->set_header('X-Content-Type-Options: nosniff')->set_header('Cache-Control: private, no-store')
            ->set_header('Content-Length: ' . strlen($file['bytes']))->set_output($file['bytes'])->_display();
        exit;
    }

    /* ---------------- Fase 6 compatible command center ---------------- */

    public function overview()
    {
        $user = $this->requireAuth(); $this->requireView(); $pag = $this->paginationParams(); $total = $this->cbt_service->bankCount($user, $pag['search']);
        $this->respond(function () use ($user, $pag) { return $this->cbt_service->overview($user, $pag['page'], $pag['per_page'], $pag['search']); }, 'Data CBT Command Center berhasil dimuat.', 200, $this->paginationMeta($pag, $total));
    }

    public function options()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->cbt_service->options($user); });
    }

    public function token()
    {
        $user = $this->requireAuth();
        if (!$this->canViewToken($user)) $this->sendError(403, 'FORBIDDEN', 'Token hanya dapat diakses Admin/Kepala/Wakil atau pengawas yang ditugaskan.');
        $this->respond(function () { return $this->cbt_service->token(); });
    }

    public function refreshToken()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () { return $this->cbt_service->refreshToken(); }, 'Token ujian CBT berhasil diperbarui.');
    }

    public function saveTokenSettings()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () { return $this->cbt_service->saveTokenSettings($this->getJsonInput()); }, 'Pengaturan token disimpan.');
    }

    /* ---------------- Global setup ---------------- */

    public function saveMaster(string $type)
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($type) { return $this->cbt_service->saveMaster($type, $this->getJsonInput()); }, 'Data master CBT disimpan.', 201);
    }

    public function deleteMaster(string $type)
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($type) { $this->cbt_service->deleteMaster($type, $this->positiveId($this->getJsonInput()['id'] ?? 0, 'data')); return ['deleted' => true]; }, 'Data master CBT dihapus.');
    }

    public function participants()
    {
        $user = $this->requireAuth(); $this->requireManage();
        $this->respond(function () { return $this->cbt_service->participants(['id_kelas' => (int)$this->input->get('id_kelas'), 'ruang_id' => (int)$this->input->get('ruang_id'), 'sesi_id' => (int)$this->input->get('sesi_id'), 'q' => trim((string)$this->input->get('q', true))]); });
    }

    public function saveParticipantNumber()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () { return $this->cbt_service->saveParticipantNumber($this->getJsonInput()); }, 'Nomor peserta disimpan.');
    }

    public function generateParticipantNumbers()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () { return $this->cbt_service->generateParticipantNumbers($this->getJsonInput()); }, 'Nomor peserta berhasil dibuat.');
    }

    public function saveSessionStudent()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () { return $this->cbt_service->saveSessionStudent($this->getJsonInput()); }, 'Penempatan ruang/sesi disimpan.');
    }

    public function generateSessionStudents()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () { return $this->cbt_service->generateSessionStudents($this->getJsonInput()); }, 'Penempatan ruang/sesi massal selesai.');
    }

    public function saveProctor()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () { return $this->cbt_service->saveProctor($this->getJsonInput()); }, 'Pengawas disimpan.', 201);
    }

    public function deleteProctor()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () { $this->cbt_service->deleteProctor(substr((string)($this->getJsonInput()['id_pengawas'] ?? ''), 0, 50)); return ['deleted' => true]; }, 'Pengawas dihapus.');
    }

    public function proctors()
    {
        $user = $this->requireAuth(); $this->requireView(); $scheduleId = $this->positiveId($this->input->get('id_jadwal'), 'jadwal');
        $this->respond(function () use ($user, $scheduleId) { return $this->cbt_service->proctors($user, $scheduleId); });
    }

    /* ---------------- Banks and five question types ---------------- */

    public function banks()
    {
        $user = $this->requireAuth(); $this->requireTeach();
        $this->respond(function () use ($user) { return $this->cbt_service->banks($user, trim((string)$this->input->get('q', true))); });
    }

    public function tpOptions()
    {
        $user = $this->requireAuth(); $this->requireTeach();
        $idMapel = max(0, (int)$this->input->get('id_mapel'));
        $this->respond(function () use ($idMapel) {
            $period = $this->cbt_auth->period();
            $this->load->library('Cbt_rapor_bridge', null, 'cbt_rapor_bridge');
            return $this->cbt_rapor_bridge->getTpOptions((int)$period['id_tp'], (int)$period['id_smt'], $idMapel);
        });
    }

    public function saveBank()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->cbt_service->saveBank($user, $this->getJsonInput()); }, 'Bank soal disimpan.', 201);
    }

    public function deleteBank()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { $this->cbt_service->deleteBank($user, $this->positiveId($this->getJsonInput()['id'] ?? 0, 'bank')); return ['deleted' => true]; }, 'Bank soal dinonaktifkan.');
    }

    public function questions()
    {
        $user = $this->requireAuth(); $this->requireTeach();
        $this->respond(function () use ($user) { $bankId = $this->positiveId($this->input->get('bank_id'), 'bank'); $this->cbt_auth->assertBankWrite($user, $bankId); return $this->cbt_service->questions($bankId); });
    }

    public function saveQuestion()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost(); $media = null;
        try {
            $media = $this->cbt_files->upload('media');
            $result = $this->cbt_service->saveQuestion($user, $this->getJsonInput(), $media);
            $this->sendSuccess($result, 'Soal disimpan.', [], 201);
        } catch (Cbt_exception $e) { if ($media) $this->cbt_files->remove($media); $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { if ($media) $this->cbt_files->remove($media); log_message('error', 'CBT question upload: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Soal gagal disimpan.'); }
    }

    public function deleteQuestion()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { $this->cbt_service->deleteQuestion($user, $this->positiveId($this->getJsonInput()['id'] ?? 0, 'soal')); return ['deleted' => true]; }, 'Soal dihapus.');
    }

    public function importQuestions()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        try {
            if (empty($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) throw new Cbt_exception('Berkas import wajib diunggah.');
            if ((int)$_FILES['file']['size'] > 2 * 1024 * 1024) throw new Cbt_exception('Ukuran berkas import maksimal 2 MB.');
            $extension = strtolower(pathinfo((string)$_FILES['file']['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['csv', 'xlsx'], true)) throw new Cbt_exception('Format import harus CSV atau XLSX.');
            $input = $this->getJsonInput(); $bankId = $this->positiveId($input['bank_id'] ?? 0, 'bank');
            $this->respond(function () use ($user, $bankId, $extension) { return $this->cbt_service->importQuestions($user, $bankId, $_FILES['file']['tmp_name'], $extension, !empty($input['dry_run'])); }, 'Import soal selesai.');
        } catch (Cbt_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
    }

    public function exportQuestions()
    {
        $user = $this->requireAuth(); $this->requireTeach();
        try { $bankId = $this->positiveId($this->input->get('bank_id'), 'bank'); $this->cbt_auth->assertBankWrite($user, $bankId); $format = strtolower((string)$this->input->get('format')) === 'xlsx' ? 'xlsx' : 'csv'; $this->sendBinary($this->cbt_service->exportQuestions($bankId, $format)); }
        catch (Cbt_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
    }

    public function media()
    {
        $user = $this->requireAuth(); $this->requireTeach();
        try {
            $questionId = $this->positiveId($this->input->get('id'), 'soal'); $question = $this->db->get_where('cbt_soal', ['id_soal' => $questionId])->row();
            if (!$question) throw new Cbt_exception('Soal tidak ditemukan.', 404, 'NOT_FOUND');
            $this->cbt_auth->assertBankWrite($user, (int)$question->bank_id);
            $slot = strtolower((string)$this->input->get('slot', true)); $field = in_array($slot, ['a', 'b', 'c', 'd', 'e'], true) ? 'file_' . $slot : 'file';
            $path = $this->cbt_files->resolve($question->$field ?? null); $mime = $this->cbt_files->mimeType($path); $contents = $this->cbt_files->contents($path);
            $this->output->set_status_header(200)->set_content_type($mime)->set_header('Content-Disposition: inline; filename="' . $this->cbt_files->displayFilename($path) . '"')->set_header('X-Content-Type-Options: nosniff')->set_header('Cache-Control: private, no-store')->set_header('Content-Length: ' . strlen($contents))->set_output($contents)->_display(); exit;
        } catch (Cbt_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
    }

    /* ---------------- Schedules and pre-generated packages ---------------- */

    public function schedules()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->cbt_service->schedules($user, ['status' => $this->input->get('status'), 'id_bank' => $this->input->get('id_bank'), 'id_jenis' => $this->input->get('id_jenis')]); });
    }

    public function saveSchedule()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () { return $this->cbt_service->saveSchedule($this->getJsonInput()); }, 'Jadwal ujian disimpan.', 201);
    }

    public function setScheduleStatus()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost(); $input = $this->getJsonInput();
        $this->respond(function () use ($input) { $this->cbt_service->setScheduleStatus($this->positiveId($input['id'] ?? 0, 'jadwal'), !empty($input['aktif'])); return ['updated' => true]; }, 'Status jadwal diperbarui.');
    }

    public function deleteSchedule()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () { $this->cbt_service->deleteSchedule($this->positiveId($this->getJsonInput()['id'] ?? 0, 'jadwal')); return ['deleted' => true]; }, 'Jadwal dihapus.');
    }

    public function scheduleDetail()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->cbt_service->scheduleDetail($user, $this->positiveId($this->input->get('id'), 'jadwal')); });
    }

    public function packageProgress()
    {
        $user = $this->requireAuth(); $this->requireView(); $scheduleId = $this->positiveId($this->input->get('id_jadwal'), 'jadwal');
        if (!$this->cbt_auth->canViewSchedule($user, $scheduleId)) $this->sendError(403, 'FORBIDDEN', 'Anda tidak memiliki akses ke jadwal ini.');
        $this->respond(function () use ($scheduleId) { return $this->cbt_service->packageProgress($scheduleId); });
    }

    public function preGenerate()
    {
        $user = $this->requireAuth(); $this->requirePost(); $input = $this->getJsonInput(); $scheduleId = $this->positiveId($input['id_jadwal'] ?? 0, 'jadwal');
        if (!$this->cbt_auth->isProctor($user, $scheduleId)) $this->sendError(403, 'FORBIDDEN', 'Hanya Admin/Kepala/Wakil atau pengawas jadwal yang dapat menyiapkan paket.');
        $this->respond(function () use ($scheduleId, $input) { return $this->cbt_service->preGenerate($scheduleId, (int)($input['offset'] ?? 0), (int)($input['limit'] ?? 25)); }, 'Paket soal peserta berhasil disiapkan.');
    }
}
