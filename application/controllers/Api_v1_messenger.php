<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Messenger_service.php';

/**
 * Api_v1_messenger — REST endpoints for NOS Messenger MVP (Tahap 2).
 *
 * Supported routes:
 *   GET  /api/v1/messenger/rooms                     → rooms()       list rooms for caller
 *   POST /api/v1/messenger/rooms                     → rooms()       find or create a direct room
 *   GET  /api/v1/messenger/rooms/{id}/messages       → roomMessages($id)   paginated messages
 *   POST /api/v1/messenger/rooms/{id}/messages/send  → sendRoomMessage($id) post a message
 *   POST /api/v1/messenger/rooms/{id}/read           → readRoom($id)  mark room as read
 *
 * Auth: dual-auth — Bearer token (mobile) OR Ion Auth session (web SPA).
 */
class Api_v1_messenger extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody    = null;
    protected $authUser    = null;
    protected $mobile_user = null;

    /** @var Messenger_service */
    protected $messenger;

    public function __construct()
    {
        parent::__construct();
        $this->messenger = new Messenger_service();
    }

    // -------------------------------------------------------------------------
    // GET /api/v1/messenger/rooms
    // POST /api/v1/messenger/rooms
    // -------------------------------------------------------------------------

    public function rooms(): void
    {
        $method = strtoupper((string)$this->input->method());

        if ($method === 'POST') {
            $this->createRoom();
            return;
        }

        // GET — list rooms for authenticated caller
        $user = $this->requireAuth();
        [$memberId, $memberType] = $this->resolveCallerIdentity($user);
        $tahunAjaran = $this->resolveTahunAjaran();

        $this->handleException(function () use ($memberId, $memberType, $tahunAjaran) {
            $rooms = $this->messenger->getRooms($memberId, $memberType, $tahunAjaran);
            return ['rooms' => $rooms];
        });
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/messenger/rooms  (create or find a direct room)
    // -------------------------------------------------------------------------

    private function createRoom(): void
    {
        $this->enforceTenantWritePolicy();
        $user = $this->requireAuth();
        [$callerId, $callerType] = $this->resolveCallerIdentity($user);

        $input = $this->getJsonInput();
        $targetType = trim((string)($input['target_type'] ?? ''));
        $targetId   = (int)($input['target_id'] ?? 0);

        if (!in_array($targetType, ['guru', 'orangtua'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'target_type harus "guru" atau "orangtua".');
        }
        if ($targetId <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'target_id tidak valid.');
        }

        $tahunAjaran = $this->resolveTahunAjaran();

        $this->handleException(function () use ($callerType, $callerId, $targetType, $targetId, $tahunAjaran) {
            // Determine guru and ortu
            if ($callerType === 'guru' && $targetType === 'orangtua') {
                $guruId = $callerId;
                $ortuId = $targetId;
            } elseif ($callerType === 'orangtua' && $targetType === 'guru') {
                $ortuId  = $callerId;
                $guruId  = $targetId;
            } else {
                throw new Exception('INVALID_ROOM_PARTICIPANTS');
            }

            $this->messenger->validateDirectRoomAuthorization($guruId, $ortuId);
            $room = $this->messenger->getOrCreateDirectRoom($guruId, $ortuId, $tahunAjaran);
            return ['room' => $room];
        }, 'OK', 200);
    }

    // -------------------------------------------------------------------------
    // GET /api/v1/messenger/rooms/{id}/messages
    // -------------------------------------------------------------------------

    public function roomMessages(int $roomId): void
    {
        $user = $this->requireAuth();
        [$memberId, $memberType] = $this->resolveCallerIdentity($user);

        $beforeId = ($raw = $this->input->get('before_id')) !== null ? (int)$raw : null;
        $limit    = max(1, min(100, (int)($this->input->get('limit') ?: 50)));

        $this->handleException(function () use ($roomId, $memberId, $memberType, $limit, $beforeId) {
            $messages = $this->messenger->getMessages($roomId, $memberId, $memberType, $limit, $beforeId);
            return ['messages' => $messages];
        });
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/messenger/rooms/{id}/messages/send
    // -------------------------------------------------------------------------

    public function sendRoomMessage(int $roomId): void
    {
        $this->enforceTenantWritePolicy();
        $user = $this->requireAuth();
        [$senderId, $senderType] = $this->resolveCallerIdentity($user);

        $input       = $this->getJsonInput();
        $body        = trim((string)($input['body'] ?? ''));
        $isEmergency = !empty($input['is_emergency']);

        if ($body === '') {
            $this->sendError(422, 'VALIDATION_ERROR', 'Isi pesan tidak boleh kosong.');
        }
        if (mb_strlen($body) > 5000) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Pesan terlalu panjang (maksimal 5000 karakter).');
        }

        $this->handleException(function () use ($roomId, $senderType, $senderId, $body, $isEmergency) {
            $message = $this->messenger->sendMessage($roomId, $senderType, $senderId, $body, $isEmergency);
            return ['message' => $message];
        }, 'Pesan berhasil dikirim.', 201);
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/messenger/rooms/{id}/read
    // -------------------------------------------------------------------------

    public function readRoom(int $roomId): void
    {
        $this->enforceTenantWritePolicy();
        $user = $this->requireAuth();
        [$memberId, $memberType] = $this->resolveCallerIdentity($user);

        $this->handleException(function () use ($roomId, $memberId, $memberType) {
            $this->messenger->markRead($roomId, $memberId, $memberType);
            return ['ok' => true];
        });
    }

    // -------------------------------------------------------------------------
    // GET /api/v1/messenger/preferences
    // POST /api/v1/messenger/preferences
    // -------------------------------------------------------------------------

    /**
     * GET /api/v1/messenger/preferences
     * Returns the notification preferences for the authenticated user.
     */
    public function getPreferences(): void
    {
        $user = $this->requireAuth();
        [$userId, $memberType] = $this->resolvePreferenceIdentity($user);

        $this->handleException(function () use ($userId, $memberType) {
            $prefs = $this->messenger->getUserPreferences($userId, $memberType);
            return ['data' => $prefs];
        });
    }

    /**
     * POST /api/v1/messenger/preferences
     * Save or update notification preferences for the authenticated user.
     *
     * Body (all optional):
     *   notif_enabled        (0|1)
     *   notif_jam_mulai      (HH:MM)
     *   notif_jam_selesai    (HH:MM)
     *   emergency_bypass     (0|1)
     *   diluar_jam_dialihkan (0|1)
     */
    public function savePreferences(): void
    {
        $this->enforceTenantWritePolicy();
        $user = $this->requireAuth();
        [$userId, $memberType] = $this->resolvePreferenceIdentity($user);

        $input = $this->getJsonInput();

        // Validate time fields if provided
        foreach (['notif_jam_mulai', 'notif_jam_selesai'] as $field) {
            if (isset($input[$field]) && $input[$field] !== '') {
                if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', (string)$input[$field])) {
                    $this->sendError(422, 'VALIDATION_ERROR', "Format {$field} tidak valid, gunakan HH:MM.");
                }
            }
        }

        $this->handleException(function () use ($userId, $memberType, $input) {
            $this->messenger->savePreferences($userId, $memberType, $input);
            return ['ok' => true];
        });
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/messenger/sync-rooms
    // -------------------------------------------------------------------------

    /**
     * Trigger automatic group room sync for the active tahun ajaran.
     * Only admin / kepala sekolah (role='admin') may call this.
     */
    public function syncRooms(): void
    {
        $this->enforceTenantWritePolicy();
        $user = $this->requireAuth();
        $context = $this->api_policy->forUser($user);

        if ((string)($context['role'] ?? '') !== 'admin') {
            $this->sendError(403, 'FORBIDDEN', 'Hanya admin/kepala sekolah yang dapat melakukan sinkronisasi grup kelas.');
        }

        $tahunAjaran = $this->resolveTahunAjaran();

        $this->handleException(function () use ($tahunAjaran) {
            $this->messenger->syncClassRooms($tahunAjaran);
            return ['message' => 'Sinkronisasi grup kelas berhasil.'];
        });
    }

    // -------------------------------------------------------------------------
    // POST /api/v1/messenger/archive-year
    // -------------------------------------------------------------------------

    /**
     * Archive all rooms for a given tahun ajaran.
     * Only admin may call this. Body: { tahun_ajaran: "2025/2026" }
     */
    public function archiveYear(): void
    {
        $this->enforceTenantWritePolicy();
        $user = $this->requireAuth();
        $context = $this->api_policy->forUser($user);

        if ((string)($context['role'] ?? '') !== 'admin') {
            $this->sendError(403, 'FORBIDDEN', 'Hanya admin yang dapat mengarsipkan room tahun ajaran.');
        }

        $input       = $this->getJsonInput();
        $tahunAjaran = trim((string)($input['tahun_ajaran'] ?? ''));
        if ($tahunAjaran === '') {
            $this->sendError(422, 'VALIDATION_ERROR', 'tahun_ajaran wajib diisi.');
        }

        $this->handleException(function () use ($tahunAjaran) {
            $this->messenger->archiveRoomsForYear($tahunAjaran);
            return ['message' => "Room tahun ajaran {$tahunAjaran} berhasil diarsipkan."];
        });
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Resolve user ID and member_type for preference lookups.
     * For guru: returns [users.id, 'guru'] — preferences keyed by users.id, not id_guru.
     * For all other types: same as resolveCallerIdentity but maps everything to users.id.
     *
     * @return array{int, string}  [$userId, $memberType]
     */
    private function resolvePreferenceIdentity($user): array
    {
        $context = $this->api_policy->forUser($user);
        $role    = (string)($context['role'] ?? 'siswa');

        if ($role === 'guru' || in_array($role, ['ktu', 'tu', 'kesiswaan', 'bk', 'bendahara', 'pengawas', 'komite'], true)) {
            return [(int)$user->id, 'guru'];
        }
        if ($role === 'admin') {
            return [(int)$user->id, 'admin'];
        }
        if ($role === 'orangtua') {
            return [(int)$user->id, 'orangtua'];
        }
        return [(int)$user->id, 'siswa'];
    }

    /**
     * Resolve the authenticated user's numeric ID and type (guru/orangtua/admin/siswa).
     *
     * For guru: returns [master_guru.id_guru, 'guru'].
     * For orangtua: returns [users.id, 'orangtua']  — ortu ID in messenger = users.id.
     * For admin/ktu/bendahara/kesiswaan/bk: returns [users.id, 'admin'].
     * For siswa: returns [users.id, 'siswa'].
     *
     * @return array{int, string}  [$id, $type]
     */
    private function resolveCallerIdentity($user): array
    {
        $context = $this->api_policy->forUser($user);
        $role    = (string)($context['role'] ?? 'siswa');

        if ($role === 'guru' || in_array($role, ['ktu', 'tu', 'kesiswaan', 'bk', 'bendahara', 'pengawas', 'komite'], true)) {
            // Prefer guru ID if the user has a guru record
            $guru = $context['guru'] ?? null;
            if ($guru && isset($guru->id_guru) && (int)$guru->id_guru > 0) {
                return [(int)$guru->id_guru, 'guru'];
            }
            // Admin-type users without a guru record
            return [(int)$user->id, 'admin'];
        }

        if ($role === 'admin') {
            return [(int)$user->id, 'admin'];
        }

        if ($role === 'orangtua') {
            return [(int)$user->id, 'orangtua'];
        }

        // siswa — use users.id as sender_id
        return [(int)$user->id, 'siswa'];
    }

    /**
     * Resolve active tahun ajaran string (e.g. "2026/2027") from query param or DB.
     */
    private function resolveTahunAjaran(): string
    {
        $param = trim((string)$this->input->get('tahun_ajaran'));
        if ($param !== '') {
            return $param;
        }

        $tp = $this->db->query('SELECT tahun FROM master_tp WHERE active = 1 ORDER BY id_tp DESC LIMIT 1')->row();
        return $tp ? (string)$tp->tahun : date('Y') . '/' . (date('Y') + 1);
    }
}
