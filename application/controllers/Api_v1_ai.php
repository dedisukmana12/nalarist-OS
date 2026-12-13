<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Ai_exception.php';
require_once __DIR__ . '/../libraries/Ai_authorization.php';
require_once __DIR__ . '/../libraries/Ai_studio_service.php';
require_once __DIR__ . '/../libraries/Ai_chat_service.php';
require_once __DIR__ . '/../libraries/Ai_settings_service.php';
require_once __DIR__ . '/../libraries/Ai_copilot_service.php';
require_once __DIR__ . '/../libraries/Nos_ai_branding.php';
require_once __DIR__ . '/../libraries/Ai_role_specialist_service.php';
require_once __DIR__ . '/../libraries/Ai_video_material_service.php';
require_once __DIR__ . '/../libraries/Ryu_service.php';
require_once __DIR__ . '/../libraries/Ai_quota_service.php';

/** Modular AI Studio, chat, co-pilot and tenant settings API. */
class Api_v1_ai extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Ai_authorization', null, 'ai_auth');
        $this->load->library('Ai_media_storage', null, 'ai_storage');
        $this->load->library('MantaAiClient', null, 'ai_client');
        $this->load->library('Saas_ai_service', null, 'saas_ai');
        $this->load->library('AiKnowledgeEngine', null, 'aiknowledgeengine');
        $this->load->library('AiAttachmentExtractor', null, 'aiattachmentextractor');
        $this->load->library('AiPptxExporter', null, 'ai_pptx');
        $this->load->library('AiDocxExporter', null, 'ai_docx');
        $this->load->library('AiBankSoalSaver', null, 'ai_bank_saver');
        $this->load->library('Ai_studio_service', null, 'ai_studio');
        $this->load->library('Ai_chat_service', null, 'ai_chat');
        $this->load->library('Ai_settings_service', null, 'ai_settings');
        $this->load->library('Ai_copilot_service', null, 'ai_copilot');
        $this->load->library('Ai_role_specialist_service', null, 'ai_specialist');
        $this->load->library('Ai_video_material_service', null, 'ai_video');
        if (function_exists('saas_require_feature') && saas_has_feature('ai')) saas_require_feature('ai', 'AI');
        $this->requireFeature('ai', 'AI');
    }

    protected function requireView(): void { $this->requirePermission('ai_studio', 'view'); }
    protected function requireManage(): void { $this->requirePermission('ai_studio', 'manage'); }
    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }
    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try { $this->sendSuccess(Nos_ai_branding::project($callback()), $message, [], $code); }
        catch (Ai_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), Nos_ai_branding::sanitizeText($e->getMessage())); }
        catch (Throwable $e) { log_message('error', 'Api_v1_ai: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan AI gagal diproses.'); }
    }
    protected function positiveId($value, string $label): int
    {
        $id = (int)$value;
        if ($id <= 0) throw new Ai_exception('ID ' . strtolower($label) . ' tidak valid.');
        return $id;
    }
    protected function sendBinary(array $file): void
    {
        $this->output->set_status_header(200)->set_content_type($file['mime'])
            ->set_header('Content-Disposition: attachment; filename="' . Nos_ai_branding::sanitizeText($file['filename']) . '"')
            ->set_header('X-Content-Type-Options: nosniff')->set_header('Cache-Control: private, no-store')
            ->set_header('Content-Length: ' . strlen($file['bytes']))->set_output($file['bytes'])->_display();
        exit;
    }

    public function overview()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->ai_studio->overview($user); }, 'Data Studio AI berhasil dimuat.');
    }

    public function context()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->ai_chat->context($user); }, 'Konteks AI terfilter berhasil dimuat.');
    }

    public function cp()
    {
        $user = $this->requireAuth(); $this->requireView();
        $mapelId = $this->positiveId($this->input->get('id_mapel'), 'mapel');
        $phase = trim((string)$this->input->get('fase', true)) ?: 'E';
        $this->respond(function () use ($user, $mapelId, $phase) { return $this->ai_studio->cpList($user, $mapelId, $phase); });
    }

    public function createProject()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->createProject($user, $this->getJsonInput()); }, 'Proyek ajar dibuat.');
    }

    public function deleteProject()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->deleteProject($user, $this->positiveId($this->getJsonInput()['id'] ?? 0, 'proyek')); }, 'Proyek ajar dihapus.');
    }

    public function deriveTp()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->deriveTp($user, $this->positiveId($this->getJsonInput()['id_proyek'] ?? 0, 'proyek')); }, 'TP/ATP berhasil disusun.');
    }

    public function protaPromes()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->protaPromes($user, $this->positiveId($this->getJsonInput()['id_proyek'] ?? 0, 'proyek'), (string)($this->getJsonInput()['metode_atp'] ?? 'konkret_ke_abstrak')); }, 'Prota dan Promes berhasil dihitung.');
    }

    public function modulAjar()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->modulAjar($user, $this->positiveId($this->getJsonInput()['id_proyek'] ?? 0, 'proyek')); }, 'Modul ajar DOCX berhasil dibuat.');
    }

    public function lkpd()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->lkpd($user, $this->positiveId($this->getJsonInput()['id_proyek'] ?? 0, 'proyek')); }, 'LKPD DOCX berhasil dibuat.');
    }

    public function kisiKisi()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->kisiKisi($user, $this->positiveId($this->getJsonInput()['id_proyek'] ?? 0, 'proyek')); }, 'Kisi-kisi berhasil dibuat.');
    }

    public function injectCbt()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->injectCbt($user, $this->positiveId($this->getJsonInput()['id_proyek'] ?? 0, 'proyek')); }, 'Soal berhasil diinjeksi ke Bank Soal CBT.');
    }

    public function bundle()
    {
        $user = $this->requireAuth(); $this->requireView();
        try { $this->sendBinary($this->ai_studio->bundle($user, $this->positiveId($this->input->get('id_proyek'), 'proyek'))); }
        catch (Ai_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), Nos_ai_branding::sanitizeText($e->getMessage())); }
        catch (Throwable $e) { log_message('error', 'AI bundle: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Arsip proyek gagal dibuat.'); }
    }

    public function generateSlide()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->generateSlide($user, $this->getJsonInput()); }, 'Presentasi PPTX berhasil dibuat.');
    }

    public function generateVisual()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->generateVisual($user, $this->getJsonInput()); }, 'Visual AI berhasil dibuat.');
    }

    public function generateStoryboard()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->generateStoryboard($user, $this->getJsonInput()); }, 'Storyboard video berhasil dibuat.');
    }

    public function publishMedia()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->publishMedia($user, $this->getJsonInput()); }, 'Media diterbitkan ke e-learning.');
    }

    public function deleteMedia()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_studio->deleteMedia($user, $this->positiveId($this->getJsonInput()['id_media'] ?? $this->getJsonInput()['id'] ?? 0, 'media')); }, 'Media dihapus.');
    }

    public function downloadMedia()
    {
        $user = $this->requireAuth(); $this->requireView();
        try { $this->sendBinary($this->ai_studio->downloadMedia($user, $this->positiveId($this->input->get('id_media'), 'media'))); }
        catch (Ai_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), Nos_ai_branding::sanitizeText($e->getMessage())); }
        catch (Throwable $e) { log_message('error', 'AI media download: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Media gagal diunduh.'); }
    }

    public function chatSkills()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->ai_chat->skills($user, (string)$this->input->get('scope', true)); });
    }

    public function chatSessions()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->ai_chat->sessions($user, (string)$this->input->get('archived', true) === '1'); });
    }

    public function chatMessages()
    {
        $user = $this->requireAuth(); $this->requireView();
        $this->respond(function () use ($user) { return $this->ai_chat->messages($user, $this->positiveId($this->input->get('session_id'), 'sesi')); });
    }

    public function chatSessionAction()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_chat->sessionAction($user, $this->getJsonInput()); }, 'Sesi diperbarui.');
    }

    public function chatSend()
    {
        $user = $this->requireAuth(); $this->requireView(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_chat->send($user, $this->getJsonInput()); }, 'Jawaban AI berhasil dibuat.');
    }

    public function chatExport()
    {
        $user = $this->requireAuth(); $this->requireView();
        try { $this->sendBinary($this->ai_chat->exportMessage($user, $this->positiveId($this->input->get('message_id'), 'pesan'))); }
        catch (Ai_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), Nos_ai_branding::sanitizeText($e->getMessage())); }
        catch (Throwable $e) { log_message('error', 'AI chat export: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Dokumen gagal diekspor.'); }
    }

    public function copilot()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_copilot->generate($user, $this->getJsonInput()); }, 'Konten co-pilot berhasil dibuat.');
    }

    public function settings()
    {
        $user = $this->requireAuth(); $this->requireManage();
        $this->respond(function () use ($user) { return $this->ai_settings->settings($user); }, 'Pengaturan AI dimuat.');
    }

    public function saveSettings()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_settings->saveSettings($user, $this->getJsonInput()); }, 'Pengaturan AI disimpan.');
    }

    public function testConnection()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_settings->testConnection($user, $this->getJsonInput()); }, 'Koneksi AI berhasil diuji.');
    }

    public function fetchModels()
    {
        $user = $this->requireAuth(); $this->requireManage(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->ai_settings->fetchModels($user, $this->getJsonInput()); }, 'Daftar model AI dimuat.');
    }

    public function specialistRoles()
    {
        $user=$this->requireAuth();$this->requireView();
        $this->respond(function()use($user){return $this->ai_specialist->roles($user);},'Topi jabatan AI berhasil dimuat.');
    }

    public function specialistGenerate()
    {
        $user=$this->requireAuth();$this->requireView();$this->requirePost();
        $this->respond(function()use($user){return $this->ai_specialist->generate($user,$this->getJsonInput());},'Respons specialist AI berhasil dibuat.');
    }

    public function videoEnqueue()
    {
        $user=$this->requireAuth();$this->requireView();$this->requirePost();
        $this->respond(function()use($user){return $this->ai_video->enqueue($user,$this->getJsonInput());},'Antrean video materi dibuat.',201);
    }

    public function videoJobs()
    {
        $user=$this->requireAuth();$this->requireView();
        $this->respond(function()use($user){return ['items'=>$this->ai_video->listJobs($user)];},'Antrean video dimuat.');
    }

    public function videoPublish()
    {
        $user=$this->requireAuth();$this->requireView();$this->requirePost();
        $in=$this->getJsonInput();
        $this->respond(function()use($user,$in){return $this->ai_video->publish($user,(int)($in['job_id']??0),(int)($in['id_kelas']??0));},'Video dipublikasikan ke E-Learning.');
    }

    public function videoWorker()
    {
        $user=$this->requireAuth();$this->requireManage();$this->requirePost();
        $this->respond(function(){return ['processed'=>$this->ai_video->processNext((int)($this->getJsonInput()['limit']??5))];},'Worker video diproses.');
    }

    // -------------------------------------------------------------------------
    // RYU AI Companion — Fondasi
    // -------------------------------------------------------------------------

    /**
     * POST /api/v1/ai/ryu/chat
     * Auth: required (all roles)
     * Body: { message: string, context: object (optional) }
     */
    public function ryuChat(): void
    {
        $user = $this->requireAuth();
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
            return;
        }
        $input   = $this->getJsonInput();
        $message = trim((string)($input['message'] ?? ''));
        if ($message === '') {
            $this->sendError(400, 'MESSAGE_REQUIRED', 'Field message wajib diisi.');
            return;
        }
        $context    = is_array($input['context'] ?? null) ? $input['context'] : [];
        $role       = (string)($user->role ?? 'pengguna');
        $namaSekolah = defined('NOS_TENANT_NAME') ? NOS_TENANT_NAME : 'Sekolah';

        try {
            $this->load->library('Ryu_service', null, 'ryu');
            $this->load->library('Ai_quota_service', null, 'ryu_quota_ctrl');
            $response  = $this->ryu->ask($message, $context, $role, $namaSekolah);
            $tenantId  = 0;
            $kode      = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : '';
            if ($kode !== '') {
                $masterRow = $this->ryu_quota_ctrl->getQuotaUsage(0, '');
                // Re-resolve tenant id via Ryu_service internal (not exposed; use direct approach)
            }
            $quotaRemaining = 0;
            try {
                $quotaRemaining = $this->ryu_quota_ctrl->getRemainingQuota(0);
            } catch (Throwable $e) { /* non-fatal */ }
            $this->sendSuccess(['response' => $response, 'quota_remaining' => $quotaRemaining]);
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_ai::ryuChat error: ' . $e->getMessage());
            $this->sendError(500, 'RYU_ERROR', 'RYU tidak tersedia saat ini.');
        }
    }

    /**
     * GET /api/v1/ai/ryu/greeting
     * Auth: required (all roles)
     */
    public function ryuGreeting(): void
    {
        $user = $this->requireAuth();
        try {
            $this->load->library('Ryu_service', null, 'ryu_greet');
            $role        = (string)($user->role ?? 'pengguna');
            $userId      = (int)($user->id ?? 0);
            $namaUser    = (string)($user->nama ?? $user->username ?? 'Pengguna');
            $namaSekolah = defined('NOS_TENANT_NAME') ? NOS_TENANT_NAME : 'Sekolah';
            $greeting    = $this->ryu_greet->getProactiveGreeting($role, $userId, $namaUser, $namaSekolah);
            $this->sendSuccess(['greeting' => $greeting]);
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_ai::ryuGreeting error: ' . $e->getMessage());
            $this->sendError(500, 'RYU_GREETING_ERROR', 'RYU tidak tersedia saat ini.');
        }
    }

    /**
     * GET /api/v1/ai/ryu/quota
     * Auth: required (all roles)
     */
    public function ryuQuota(): void
    {
        $user = $this->requireAuth();
        try {
            $this->load->library('Ai_quota_service', null, 'ryu_quota_q');
            $this->load->library('Ryu_service', null, 'ryu_q');
            $tenantId = 0;
            $kode     = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : '';
            if ($kode !== '') {
                $master = $this->ryu_q->master ?? null;
                if ($master) {
                    $row = $master->get_where('saas_tenants', ['kode_tenant' => $kode])->row();
                    if ($row) {
                        $tenantId = (int)$row->id;
                    }
                }
            }
            $quota = $this->ryu_quota_q->getQuotaUsage($tenantId);
            $this->sendSuccess(['quota' => $quota]);
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_ai::ryuQuota error: ' . $e->getMessage());
            $this->sendError(500, 'RYU_QUOTA_ERROR', 'Gagal memuat kuota RYU.');
        }
    }
}
