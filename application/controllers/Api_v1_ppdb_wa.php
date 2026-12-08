<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Ppdb_authorization.php';
require_once __DIR__ . '/../libraries/Ppdb_whatsapp_service.php';

/**
 * Api_v1_ppdb_wa — REST API for PPDB WhatsApp Center (Dashboard, Config, Templates, Bulk Blast, Queue, Webhook, Opt-out).
 */
class Api_v1_ppdb_wa extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Ppdb_model', 'ppdb');
        $this->load->model('Periode_akademik_model', 'periode_akademik');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Ppdb_authorization', null, 'ppdb_auth');
        $this->load->library('Ppdb_whatsapp_service', null, 'ppdb_wa');
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
    }

    protected function activeTpId(): int
    {
        $tp = $this->periode_akademik->getTahunActive();
        return $tp ? (int)$tp->id_tp : 0;
    }

    protected function requireWaPerm(array $perms)
    {
        $user = $this->requireAuth();
        $idTp = $this->activeTpId();
        $allowed = false;
        foreach ($perms as $perm) {
            if ($this->ppdb_auth->canAnyWave($user, $perm, $idTp)) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            $this->ppdb_auth->audit('ppdb_wa_access_denied', 'ppdb_wa', 0, ['perms' => implode('|', $perms), 'user_id' => (int)$user->id]);
            $this->sendError(403, 'FORBIDDEN', 'Akses ditolak: Anda tidak memiliki izin untuk WhatsApp Center PPDB.');
        }
        return $user;
    }

    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
    }

    /**
     * GET /api/v1/ppdb/wa/overview
     */
    public function overview()
    {
        $user = $this->requireWaPerm(['ppdb.wa.view', 'ppdb.wa.manage', 'ppdb.wa.blast', 'ppdb.committee.manage', 'ppdb.applicant.view_pii']);
        $idTp = $this->activeTpId();
        $this->sendSuccess([
            'schema_ready' => $this->ppdb_wa->schemaReady(),
            'config' => $this->ppdb_wa->sanitizedConfig(),
            'stats' => $this->ppdb_wa->monitoringStats(),
            'templates' => $this->ppdb_wa->listTemplates(),
            'variables' => Ppdb_whatsapp_service::TEMPLATE_VARIABLES,
            'events' => array_map(static function ($v) { return $v[0]; }, Ppdb_whatsapp_schema::EVENT_TEMPLATES),
            'gelombang' => $this->ppdb->getAllGelombang(),
            'jalur' => $this->ppdb->getAllJalur(false),
            'permissions' => $this->ppdb_auth->allPermissionsFor($user, $idTp),
        ], 'WhatsApp Center PPDB dimuat.');
    }

    /**
     * POST /api/v1/ppdb/wa/config/save
     */
    public function configSave()
    {
        $this->requirePost();
        $user = $this->requireWaPerm(['ppdb.wa.manage', 'ppdb.config.manage', 'ppdb.committee.manage']);
        $res = $this->ppdb_wa->saveConfig($this->getJsonInput(), (int)$user->id);
        $this->sendSuccess($res, $res['message']);
    }

    /**
     * POST /api/v1/ppdb/wa/connection/test
     */
    public function connectionTest()
    {
        $this->requirePost();
        $this->requireWaPerm(['ppdb.wa.manage', 'ppdb.config.manage', 'ppdb.committee.manage']);
        $res = $this->wa_gateway->testConnection();
        $this->sendSuccess($res, $res['message'] ?? 'Pengujian koneksi selesai.');
    }

    /**
     * POST /api/v1/ppdb/wa/templates/save
     */
    public function templateSave()
    {
        $this->requirePost();
        $user = $this->requireWaPerm(['ppdb.wa.manage', 'ppdb.config.manage', 'ppdb.committee.manage']);
        $res = $this->ppdb_wa->saveTemplate($this->getJsonInput(), (int)$user->id);
        if (!$res['ok']) $this->sendError($res['http'], $res['code'], $res['message']);
        $this->sendSuccess($res, $res['message']);
    }

    /**
     * POST /api/v1/ppdb/wa/templates/toggle
     */
    public function templateToggle()
    {
        $this->requirePost();
        $user = $this->requireWaPerm(['ppdb.wa.manage', 'ppdb.config.manage', 'ppdb.committee.manage']);
        $in = $this->getJsonInput();
        $res = $this->ppdb_wa->toggleTemplate((int)($in['id'] ?? 0), !empty($in['is_active']), (int)$user->id);
        if (!$res['ok']) $this->sendError($res['http'], $res['code'], $res['message']);
        $this->sendSuccess($res, $res['message']);
    }

    /**
     * POST /api/v1/ppdb/wa/templates/preview
     */
    public function templatePreview()
    {
        $this->requirePost();
        $this->requireWaPerm(['ppdb.wa.view', 'ppdb.wa.manage', 'ppdb.wa.blast', 'ppdb.committee.manage']);
        $in = $this->getJsonInput();
        $body = trim((string)($in['body'] ?? ''));
        $piiErr = $this->ppdb_wa->validateNoSensitiveTemplateVars($body);
        if ($piiErr !== null) $this->sendError(422, 'PII_BLOCKED', $piiErr);
        $sample = (object)[
            'nama_lengkap' => 'Ahmad Fauzi',
            'no_peserta' => 'PPDB-2601-0001',
            'nama_ayah' => 'Budi Santoso',
            'nohp_ayah' => '081234567890',
            'nama_gelombang' => 'Gelombang 1',
            'status_kelulusan' => 'lulus',
            'status_daftar_ulang' => 'belum',
            'jadwal_seleksi' => 'Senin, 15 Juni 2026 pukul 08.00 WIB',
            'batas_daftar_ulang' => '2026-06-30',
        ];
        $this->sendSuccess(['rendered' => $this->ppdb_wa->renderTemplate($body, $sample)], 'Preview template berhasil dibuat.');
    }

    /**
     * POST /api/v1/ppdb/wa/blast/preview
     */
    public function blastPreview()
    {
        $this->requirePost();
        $this->requireWaPerm(['ppdb.wa.blast', 'ppdb.committee.manage', 'ppdb.config.manage']);
        $in = $this->getJsonInput();
        $filters = is_array($in['filters'] ?? null) ? $in['filters'] : [];
        $body = (string)($in['message_body'] ?? '');
        $tplId = !empty($in['template_id']) ? (int)$in['template_id'] : null;
        $res = $this->ppdb_wa->previewBlast($filters, $body, $tplId);
        if (!$res['ok']) $this->sendError($res['http'], $res['code'], $res['message']);
        $this->sendSuccess($res, 'Preview blast berhasil disiapkan.');
    }

    /**
     * POST /api/v1/ppdb/wa/blast/execute
     */
    public function blastExecute()
    {
        $this->requirePost();
        $user = $this->requireWaPerm(['ppdb.wa.blast', 'ppdb.committee.manage', 'ppdb.config.manage']);
        $res = $this->ppdb_wa->executeBlast($this->getJsonInput(), (int)$user->id);
        if (!$res['ok']) $this->sendError($res['http'], $res['code'], $res['message']);
        $this->sendSuccess($res, $res['message'], [], 201);
    }

    /**
     * POST /api/v1/ppdb/wa/trigger/event
     * Operator trigger for schedule/deadline events (selection_schedule_available, reregistration_deadline_reminder).
     */
    public function triggerBatchEvent()
    {
        $this->requirePost();
        $user = $this->requireWaPerm(['ppdb.wa.blast', 'ppdb.committee.manage', 'ppdb.config.manage']);
        $in = $this->getJsonInput();
        $eventKey = trim((string)($in['event_key'] ?? ''));
        if (!in_array($eventKey, ['selection_schedule_available', 'reregistration_deadline_reminder'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Event batch hanya mendukung selection_schedule_available atau reregistration_deadline_reminder.');
        }
        $filters = is_array($in['filters'] ?? null) ? $in['filters'] : [];
        if ($eventKey === 'reregistration_deadline_reminder') {
            $filters['not_reregistered'] = true;
        }
        $rows = $this->ppdb_wa->filterRecipients($filters);
        $queued = 0; $skipped = 0; $dedup = 0;
        $dedupeKey = trim((string)($in['dedupe_key'] ?? date('Y-m-d')));
        $this->load->library('Parent_notification_service', null, 'parent_notif');
        foreach ($rows as $r) {
            $res = $this->parent_notif->dispatchAdmissionEvent($eventKey, (int)$r->id, (int)$user->id, [
                'dedupe_key' => $dedupeKey,
                'jadwal_seleksi' => $in['jadwal_seleksi'] ?? null,
                'batas_daftar_ulang' => $in['batas_daftar_ulang'] ?? null,
            ]);
            if (!empty($res['deduplicated'])) $dedup++;
            elseif (!empty($res['ok'])) $queued++;
            else $skipped++;
        }
        $this->sendSuccess(['queued' => $queued, 'deduplicated' => $dedup, 'skipped' => $skipped], "{$queued} notifikasi {$eventKey} dimasukkan ke antrean.");
    }

    /**
     * GET /api/v1/ppdb/wa/messages
     */
    public function messages()
    {
        $this->requireWaPerm(['ppdb.wa.view', 'ppdb.wa.manage', 'ppdb.wa.blast', 'ppdb.committee.manage', 'ppdb.applicant.view_pii']);
        if (!$this->ppdb_wa->schemaReady()) {
            $this->sendSuccess(['items' => [], 'stats' => $this->ppdb_wa->monitoringStats()], 'Belum dimigrasikan.');
        }
        $pag = $this->paginationParams();
        $status = trim((string)$this->input->get('status', true));
        $eventKey = trim((string)$this->input->get('event_key', true));

        $apply = function () use ($pag, $status, $eventKey) {
            $this->db->from('ppdb_wa_messages m')
                ->join('ppdb_peserta p', 'p.id = m.peserta_id', 'left');
            if ($status !== '' && $status !== 'all') $this->db->where('m.delivery_status', $status);
            if ($eventKey !== '' && $eventKey !== 'all') $this->db->where('m.event_key', $eventKey);
            if ($pag['search'] !== '') {
                $this->db->group_start()
                    ->like('m.recipient_name', $pag['search'])
                    ->or_like('m.phone', $pag['search'])
                    ->or_like('p.nama_lengkap', $pag['search'])
                    ->or_like('p.no_peserta', $pag['search'])
                    ->group_end();
            }
        };
        $apply();
        $total = (int)$this->db->count_all_results();
        $apply();
        $items = $this->db->select('m.*, p.nama_lengkap AS nama_siswa, p.no_peserta')
            ->order_by('m.id', 'DESC')
            ->limit($pag['per_page'], $pag['offset'])
            ->get()->result();

        $this->sendSuccess(['items' => $items, 'stats' => $this->ppdb_wa->monitoringStats()], 'Riwayat pengiriman WhatsApp dimuat.', $this->paginationMeta($pag, $total));
    }

    /**
     * POST /api/v1/ppdb/wa/queue/process
     */
    public function processQueue()
    {
        $this->requirePost();
        $this->requireWaPerm(['ppdb.wa.manage', 'ppdb.wa.blast', 'ppdb.committee.manage']);
        $in = $this->getJsonInput();
        $limit = max(1, min(50, (int)($in['limit'] ?? 20)));
        $ignore = !empty($in['ignore_schedule']);
        $summary = $this->ppdb_wa->processQueue($limit, $ignore);
        $this->sendSuccess($summary, 'Pemrosesan antrean WhatsApp selesai.');
    }

    /**
     * POST /api/v1/ppdb/wa/messages/retry
     */
    public function retryMessage()
    {
        $this->requirePost();
        $user = $this->requireWaPerm(['ppdb.wa.manage', 'ppdb.wa.blast', 'ppdb.committee.manage']);
        $in = $this->getJsonInput();
        $res = $this->ppdb_wa->retryMessage((int)($in['id'] ?? 0), (int)$user->id);
        if (!$res['ok']) $this->sendError($res['http'], $res['code'], $res['message']);
        $this->sendSuccess($res, $res['message']);
    }

    /**
     * POST /api/v1/ppdb/wa/opt-out (Operator or Portal Applicant)
     */
    public function operatorOptOut()
    {
        $this->requirePost();
        $user = $this->requireWaPerm(['ppdb.wa.manage', 'ppdb.committee.manage', 'ppdb.applicant.view_pii']);
        $in = $this->getJsonInput();
        $pesertaId = (int)($in['peserta_id'] ?? 0);
        if ($pesertaId <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID pendaftar wajib diisi.');
        $res = $this->ppdb_wa->setOptOut($pesertaId, !empty($in['opt_out']), trim((string)($in['reason'] ?? '')));
        if (!$res['ok']) $this->sendError($res['http'], $res['code'], $res['message']);
        $this->ppdb_auth->audit('ppdb_wa_opt_out', 'ppdb_peserta', $pesertaId, ['opt_out' => $res['wa_opt_out'], 'actor_user_id' => (int)$user->id]);
        $this->sendSuccess($res, $res['message']);
    }

    /**
     * POST /api/v1/public/ppdb/wa/opt-out (Authenticated Applicant Portal Session)
     */
    public function publicOptOut()
    {
        $this->requirePost();
        $pesertaId = $this->requirePublicApplicantId();
        $in = $this->getJsonInput();
        $res = $this->ppdb_wa->setOptOut($pesertaId, !empty($in['opt_out']), trim((string)($in['reason'] ?? 'Permintaan orang tua/pendaftar')));
        if (!$res['ok']) $this->sendError($res['http'], $res['code'], $res['message']);
        $this->sendSuccess($res, $res['message']);
    }

    protected function requirePublicApplicantId(): int
    {
        $auth = $this->session->userdata('ppdb_public_auth');
        $pesertaId = is_array($auth) ? (int)($auth['id'] ?? 0) : 0;
        if ($pesertaId <= 0) {
            $this->sendError(401, 'UNAUTHENTICATED', 'Silakan login ke portal PPDB terlebih dahulu.');
        }
        return $pesertaId;
    }

    /** GET /api/v1/public/ppdb/notifications */
    public function publicNotifications()
    {
        $pesertaId = $this->requirePublicApplicantId();
        $this->load->library('Parent_notification_service', null, 'parent_notif');
        $this->sendSuccess([
            'items' => $this->parent_notif->listNotifications($pesertaId, 50),
            'unread_count' => $this->parent_notif->unreadCount($pesertaId),
            'preferences' => $this->parent_notif->getPreferences($pesertaId),
        ], 'Riwayat notifikasi pendaftaran dimuat.');
    }

    /** POST /api/v1/public/ppdb/notifications/read */
    public function publicNotificationsRead()
    {
        $this->requirePost();
        $pesertaId = $this->requirePublicApplicantId();
        $in = $this->getJsonInput();
        $this->load->library('Parent_notification_service', null, 'parent_notif');
        $res = $this->parent_notif->markRead($pesertaId, (int)($in['notification_id'] ?? 0));
        $this->sendSuccess($res, 'Notifikasi ditandai sudah dibaca.');
    }

    /** POST /api/v1/public/ppdb/preferences */
    public function publicPreferencesSave()
    {
        $this->requirePost();
        $pesertaId = $this->requirePublicApplicantId();
        $this->load->library('Parent_notification_service', null, 'parent_notif');
        $res = $this->parent_notif->savePreferences($pesertaId, $this->getJsonInput());
        if (!$res['ok']) $this->sendError($res['http'] ?? 400, 'ERROR', $res['message']);
        $this->sendSuccess($res, $res['message']);
    }

    /** POST /api/v1/public/ppdb/device/register (Android Parent App in PPDB mode) */
    public function publicDeviceRegister()
    {
        $this->requirePost();
        $pesertaId = $this->requirePublicApplicantId();
        $in = $this->getJsonInput();
        $this->load->library('Fcm_push_service', null, 'fcm_push');
        try {
            $res = $this->fcm_push->registerForApplicant($pesertaId, (string)($in['device_token'] ?? ''), (string)($in['device_type'] ?? 'android'));
            $this->sendSuccess($res, 'Perangkat Android terdaftar untuk notifikasi PPDB.');
        } catch (RuntimeException $e) {
            $code = $e->getMessage() === 'FORBIDDEN' ? 403 : 422;
            $this->sendError($code, $e->getMessage() === 'FORBIDDEN' ? 'FORBIDDEN' : 'VALIDATION_ERROR', $e->getMessage());
        }
    }

    /** POST /api/v1/public/ppdb/device/unregister */
    public function publicDeviceUnregister()
    {
        $this->requirePost();
        $pesertaId = $this->requirePublicApplicantId();
        $in = $this->getJsonInput();
        $this->load->library('Fcm_push_service', null, 'fcm_push');
        $res = $this->fcm_push->unregisterForApplicant($pesertaId, (string)($in['device_token'] ?? ''));
        $this->sendSuccess($res, 'Perangkat Android dinonaktifkan dari notifikasi PPDB.');
    }

    /**
     * GET / POST /api/v1/public/ppdb/wa/webhook
     * GET: Meta hub.verify_token challenge
     * POST: Authenticated HMAC-SHA256 delivery status update
     */
    public function webhook()
    {
        if ($this->input->method() === 'get') {
            $cfg = $this->wa_gateway->getConfig();
            $expectedToken = trim((string)($cfg->webhook_verify_token ?? ''));
            $mode = (string)$this->input->get('hub_mode');
            $token = (string)$this->input->get('hub_verify_token');
            $challenge = (string)$this->input->get('hub_challenge');
            if ($mode === 'subscribe' && $expectedToken !== '' && hash_equals($expectedToken, $token)) {
                $this->output->set_status_header(200)->set_content_type('text/plain', 'utf-8')->set_output($challenge)->_display();
                exit;
            }
            $this->sendError(403, 'WEBHOOK_FORBIDDEN', 'Verifikasi webhook ditolak.');
        }

        $this->requirePost();
        $raw = (string)file_get_contents('php://input');
        $hubSig = $this->input->get_request_header('X-Hub-Signature-256', true) ?: ($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? null);
        $secretHeader = $this->input->get_request_header('X-Webhook-Secret', true) ?: ($_SERVER['HTTP_X_WEBHOOK_SECRET'] ?? null);
        if (!$this->ppdb_wa->verifyWebhookSignature($raw, $hubSig ? (string)$hubSig : null, $secretHeader ? (string)$secretHeader : null)) {
            $this->sendError(401, 'INVALID_SIGNATURE', 'Signature webhook tidak valid.');
        }
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $this->sendError(400, 'INVALID_JSON', 'Payload webhook tidak valid.');
        }
        $res = $this->ppdb_wa->handleWebhookPayload($payload);
        $this->sendSuccess($res, 'Webhook delivery status diproses.');
    }
}
