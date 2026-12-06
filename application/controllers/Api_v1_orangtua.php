<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Portal_exception.php';
require_once __DIR__ . '/../libraries/Orangtua_portal_service.php';

/** Modular parent portal. Every child-scoped operation is authorized through parent_siswa. */
class Api_v1_orangtua extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;
    protected $parentPortalLoaded = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('Api_v1_policy', null, 'api_policy');
    }

    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }

    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try { $this->sendSuccess($callback(), $message, [], $code); }
        catch (Portal_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Keuangan_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_orangtua: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan portal orang tua gagal diproses.'); }
    }

    protected function context(): array
    {
        $user = $this->requireAuth();
        $this->requirePermission('orangtua', 'view');
        if (!$this->parentPortalLoaded) {
            $this->load->library('Orangtua_portal_service', null, 'parent_portal');
            $this->parentPortalLoaded = true;
        }
        $in = $this->getJsonInput();
        $requested = (int)($this->input->get('child') ?: $this->input->post('child') ?: ($in['child'] ?? 0));
        return $this->parent_portal->context($user, $requested);
    }

    public function legacyBlocked()
    {
        $this->sendError(410, 'LEGACY_ENDPOINT_DISABLED', 'Endpoint orang tua lama telah dinonaktifkan. Gunakan Portal Orang Tua modern.');
    }

    public function children()
    {
        $this->respond(function () {
            $ctx = $this->context();
            return ['items' => array_map([$this->parent_portal, 'childProjection'], $ctx['children'])];
        });
    }

    public function dashboard()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->overview($ctx); }, 'Beranda orang tua berhasil dimuat.');
    }

    public function attendance()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->attendance($ctx); });
    }

    public function leave()
    {
        $this->requirePost();
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->submitLeave($ctx, $this->getJsonInput()); }, 'Pengajuan izin/sakit berhasil dikirim.', 201);
    }

    public function academic()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->academic($ctx); });
    }

    public function exams()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->exams($ctx); });
    }

    public function finance()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->finance($ctx); });
    }

    public function payment()
    {
        $this->requirePost();
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->submitPayment($ctx, $this->getJsonInput()); }, 'Bukti pembayaran diterima dan menunggu verifikasi bendahara.', 201);
    }

    public function byogCheckout()
    {
        $this->requirePost();
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->byogCheckout($ctx, $this->getJsonInput()); }, 'Checkout pembayaran instan dibuat.', 201);
    }

    public function receipt()
    {
        $this->respond(function () {
            $id = (int)$this->input->get('id');
            if ($id <= 0) throw new Portal_exception('ID transaksi tidak valid.');
            $ctx = $this->context();
            return $this->parent_portal->receipt($ctx, $id);
        });
    }

    public function discipline()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->discipline($ctx); });
    }

    public function announcements()
    {
        $this->respond(function () { $this->context(); return $this->parent_portal->announcements(30); });
    }

    public function services()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->services($ctx); });
    }

    public function aiSend()
    {
        $this->requirePost();
        $this->respond(function () {
            $in = $this->getJsonInput();
            $ctx = $this->context();
            return $this->parent_portal->aiSend($ctx, (string)($in['message'] ?? ''));
        }, 'Pesan NOS Care berhasil dijawab.');
    }

    public function escalate()
    {
        $this->requirePost();
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->escalate($ctx, $this->getJsonInput()); }, 'Percakapan diteruskan ke petugas sekolah.');
    }

    public function threads()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->threads($ctx); });
    }

    public function thread()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->threadMessages($ctx, (int)$this->input->get('id')); });
    }

    public function reply()
    {
        $this->requirePost();
        $this->respond(function () {
            $in = $this->getJsonInput();
            $ctx = $this->context();
            return $this->parent_portal->reply($ctx, (int)($in['thread_id'] ?? 0), (string)($in['message'] ?? ''));
        }, 'Pesan terkirim ke sekolah.');
    }

    public function blastRead()
    {
        $this->requirePost();
        $this->respond(function () {
            $in = $this->getJsonInput();
            $ctx = $this->context();
            $this->parent_portal->markBlastRead($ctx, (int)($in['blast_id'] ?? 0));
            return ['read' => true];
        }, 'Pengumuman ditandai sudah dibaca.');
    }

    /* ---- Authenticated Parent App / Portal Admission Tracking & Notifications ---- */

    protected function requireParentUser()
    {
        $user = $this->requireAuth();
        $this->requirePermission('orangtua', 'view');
        $this->load->library('Parent_notification_service', null, 'parent_notif');
        return $user;
    }

    public function admissionList()
    {
        $user = $this->requireParentUser();
        $items = $this->parent_notif->listApplicantsForParentUser((int)$user->id);
        $totalUnread = 0;
        foreach ($items as $it) $totalUnread += (int)($it['unread_notifications'] ?? 0);
        $this->sendSuccess(['items' => $items, 'total_unread' => $totalUnread], 'Daftar pendaftaran anak berhasil dimuat.');
    }

    public function admissionDetail()
    {
        $user = $this->requireParentUser();
        $pesertaId = (int)$this->input->get('peserta_id');
        if ($pesertaId <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID pendaftaran wajib diisi.');
        if (!$this->parent_notif->parentOwnsApplicant((int)$user->id, $pesertaId)) {
            $this->sendError(403, 'FORBIDDEN', 'Anda tidak berwenang mengakses data pendaftaran ini.');
        }
        $tracking = $this->parent_notif->buildAdmissionTracking($pesertaId);
        if (!$tracking) $this->sendError(404, 'NOT_FOUND', 'Data pendaftaran tidak ditemukan.');
        $tracking['notifications'] = $this->parent_notif->listNotifications($pesertaId, 50);
        $this->sendSuccess($tracking, 'Detail pendaftaran anak berhasil dimuat.');
    }

    public function admissionNotifications()
    {
        $user = $this->requireParentUser();
        $pesertaId = (int)$this->input->get('peserta_id');
        if ($pesertaId <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'ID pendaftaran wajib diisi.');
        if (!$this->parent_notif->parentOwnsApplicant((int)$user->id, $pesertaId)) {
            $this->sendError(403, 'FORBIDDEN', 'Anda tidak berwenang mengakses notifikasi pendaftaran ini.');
        }
        $this->sendSuccess([
            'items' => $this->parent_notif->listNotifications($pesertaId, 50),
            'unread_count' => $this->parent_notif->unreadCount($pesertaId),
            'preferences' => $this->parent_notif->getPreferences($pesertaId),
        ], 'Notifikasi pendaftaran dimuat.');
    }

    public function admissionNotificationsRead()
    {
        $this->requirePost();
        $user = $this->requireParentUser();
        $in = $this->getJsonInput();
        $pesertaId = (int)($in['peserta_id'] ?? 0);
        if ($pesertaId <= 0 || !$this->parent_notif->parentOwnsApplicant((int)$user->id, $pesertaId)) {
            $this->sendError(403, 'FORBIDDEN', 'Anda tidak berwenang mengubah status notifikasi ini.');
        }
        $res = $this->parent_notif->markRead($pesertaId, (int)($in['notification_id'] ?? 0));
        $this->sendSuccess($res, 'Notifikasi ditandai sudah dibaca.');
    }

    public function admissionPreferencesSave()
    {
        $this->requirePost();
        $user = $this->requireParentUser();
        $in = $this->getJsonInput();
        $pesertaId = (int)($in['peserta_id'] ?? 0);
        if ($pesertaId <= 0 || !$this->parent_notif->parentOwnsApplicant((int)$user->id, $pesertaId)) {
            $this->sendError(403, 'FORBIDDEN', 'Anda tidak berwenang mengubah preferensi pendaftaran ini.');
        }
        $res = $this->parent_notif->savePreferences($pesertaId, $in, (int)$user->id);
        if (!$res['ok']) $this->sendError($res['http'] ?? 400, 'ERROR', $res['message']);
        $this->sendSuccess($res, $res['message']);
    }

    protected function ensureConsentSchema(): void
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `student_parental_consents` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_siswa` INT NOT NULL,
            `parent_user_id` INT NOT NULL,
            `consent_learning_data` TINYINT(1) NOT NULL DEFAULT 1,
            `consent_media_publication` TINYINT(1) NOT NULL DEFAULT 0,
            `consent_ai_assistant` TINYINT(1) NOT NULL DEFAULT 1,
            `signed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `ip_address` VARCHAR(45) NULL,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`), UNIQUE KEY `uniq_parent_consent_siswa` (`id_siswa`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function consent()
    {
        $this->respond(function () {
            $this->ensureConsentSchema();
            $ctx = $this->context();
            $sid = (int)$ctx['active_child']->id_siswa;
            $row = $this->db->get_where('student_parental_consents', ['id_siswa' => $sid])->row();
            return [
                'id_siswa' => $sid,
                'consent_learning_data' => $row ? (int)$row->consent_learning_data : 1,
                'consent_media_publication' => $row ? (int)$row->consent_media_publication : 0,
                'consent_ai_assistant' => $row ? (int)$row->consent_ai_assistant : 1,
                'signed_at' => $row ? $row->signed_at : null,
                'is_signed' => (bool)$row,
            ];
        }, 'Status persetujuan digital orang tua dimuat.');
    }

    public function saveConsent()
    {
        $this->requirePost();
        $this->respond(function () {
            $this->ensureConsentSchema();
            $in = $this->getJsonInput();
            $ctx = $this->context();
            $sid = (int)$ctx['active_child']->id_siswa;
            $payload = [
                'id_siswa' => $sid,
                'parent_user_id' => (int)$ctx['user']->id,
                'consent_learning_data' => !empty($in['consent_learning_data']) ? 1 : 0,
                'consent_media_publication' => !empty($in['consent_media_publication']) ? 1 : 0,
                'consent_ai_assistant' => !empty($in['consent_ai_assistant']) ? 1 : 0,
                'signed_at' => date('Y-m-d H:i:s'),
                'ip_address' => substr((string)$this->input->ip_address(), 0, 45),
            ];
            $existing = $this->db->get_where('student_parental_consents', ['id_siswa' => $sid])->row();
            if ($existing) $this->db->where('id_siswa', $sid)->update('student_parental_consents', $payload);
            else $this->db->insert('student_parental_consents', $payload);
            return array_merge($payload, ['is_signed' => true]);
        }, 'Persetujuan digital orang tua (UU PDP) berhasil disimpan.');
    }
}
