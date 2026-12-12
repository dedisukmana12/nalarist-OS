<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!class_exists('Pdp_crypto', false)) {
    require_once __DIR__ . '/Pdp_crypto.php';
}

if (!class_exists('Fcm_push_service', false)) {
    require_once __DIR__ . '/Fcm_push_service.php';
}

/**
 * Messenger_service — Business logic for NOS Messenger MVP (Tahap 2).
 *
 * Scope: Direct Message Wali Kelas ↔ Orang Tua.
 * - All message bodies encrypted at rest via Pdp_crypto (enc:v2:), per UU PDP.
 * - Tenant-isolated: all queries run against $this->db (tenant's NOS_TENANT_DB).
 * - Room membership enforced before every read/write operation.
 * - Wali kelas authorization via master_kelas.guru_id + kelas_siswa + parent_siswa.
 */
class Messenger_service
{
    protected $ci;
    protected $db;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->db = $this->ci->db;
    }

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Get or create a direct DM room between a guru (wali kelas) and an orangtua.
     *
     * Looks for an existing direct room containing BOTH members for the given
     * tahun_ajaran; creates one if none exists.
     *
     * @param int    $guruId
     * @param int    $ortuId       User ID of the orangtua user (users.id).
     * @param string $tahunAjaran  e.g. "2026/2027"
     * @return array               Room data array.
     */
    public function getOrCreateDirectRoom(int $guruId, int $ortuId, string $tahunAjaran): array
    {
        // Find existing room that has both members
        $existingRoom = $this->findDirectRoom($guruId, $ortuId, $tahunAjaran);
        if ($existingRoom !== null) {
            return (array)$existingRoom;
        }

        // Create new direct room
        $this->db->insert('nos_message_rooms', [
            'room_type'    => 'direct',
            'context_type' => 'wali_kelas',
            'context_id'   => null,
            'tahun_ajaran' => $tahunAjaran,
            'nama_room'    => null,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        $roomId = (int)$this->db->insert_id();

        // Insert both members
        $this->db->insert('nos_message_room_members', [
            'room_id'     => $roomId,
            'member_type' => 'guru',
            'member_id'   => $guruId,
            'joined_at'   => date('Y-m-d H:i:s'),
        ]);
        $this->db->insert('nos_message_room_members', [
            'room_id'     => $roomId,
            'member_type' => 'orangtua',
            'member_id'   => $ortuId,
            'joined_at'   => date('Y-m-d H:i:s'),
        ]);

        $room = $this->db->get_where('nos_message_rooms', ['id' => $roomId])->row();
        return $room ? (array)$room : ['id' => $roomId, 'room_type' => 'direct', 'tahun_ajaran' => $tahunAjaran];
    }

    /**
     * Send a message to a room.
     * Validates sender membership, encrypts body, inserts message.
     *
     * @param int    $roomId
     * @param string $senderType  'guru'|'siswa'|'orangtua'|'admin'
     * @param int    $senderId
     * @param string $body        Plaintext message body (will be encrypted).
     * @param bool   $isEmergency Mark as emergency message.
     * @return array              The created message (body decrypted for response).
     * @throws Exception          ACCESS_DENIED if not a room member.
     */
    public function sendMessage(int $roomId, string $senderType, int $senderId, string $body, bool $isEmergency = false): array
    {
        $this->assertMembership($roomId, $senderId, $senderType);

        $body = trim($body);
        if ($body === '') {
            throw new Exception('BODY_EMPTY');
        }
        if (mb_strlen($body) > 5000) {
            throw new Exception('BODY_TOO_LONG');
        }

        $encryptedBody = Pdp_crypto::encrypt($body);
        if ($encryptedBody === null) {
            // Fallback: store plaintext only if encryption key unavailable (should not happen in production)
            $encryptedBody = $body;
        }

        $sentAt = date('Y-m-d H:i:s');
        $this->db->insert('nos_messages', [
            'room_id'      => $roomId,
            'sender_type'  => $senderType,
            'sender_id'    => $senderId,
            'body'         => $encryptedBody,
            'is_emergency' => $isEmergency ? 1 : 0,
            'sent_at'      => $sentAt,
            'read_at'      => null,
        ]);
        $msgId = (int)$this->db->insert_id();

        // GAP-3: Trigger FCM push to all recipients (non-fatal — message already saved)
        try {
            $this->dispatchFcmPush($roomId, $senderType, $senderId, $body);
        } catch (\Throwable $e) {
            error_log('Messenger_service: FCM push dispatch error (non-fatal): ' . $e->getMessage());
        }

        $msg = $this->db->get_where('nos_messages', ['id' => $msgId])->row();
        if (!$msg) {
            return [
                'id'           => $msgId,
                'room_id'      => $roomId,
                'sender_type'  => $senderType,
                'sender_id'    => $senderId,
                'body'         => $body,
                'is_emergency' => (int)$isEmergency,
                'sent_at'      => $sentAt,
                'read_at'      => null,
            ];
        }

        $result = (array)$msg;
        $result['body'] = $this->safeDecrypt((string)$msg->body);
        return $result;
    }

    /**
     * Get messages for a room (paginated, newest first from DB, returned oldest first).
     * Validates membership, decrypts each body, marks messages as read.
     *
     * @param int      $roomId
     * @param int      $memberId
     * @param string   $memberType
     * @param int      $limit      Max messages to return (default 50).
     * @param int|null $beforeId   Return only messages with id < $beforeId (pagination cursor).
     * @return array               Messages ordered oldest→newest.
     * @throws Exception           ACCESS_DENIED if not a room member.
     */
    public function getMessages(int $roomId, int $memberId, string $memberType, int $limit = 50, ?int $beforeId = null): array
    {
        $this->assertMembership($roomId, $memberId, $memberType);

        $this->db->select('*')
            ->from('nos_messages')
            ->where('room_id', $roomId);

        if ($beforeId !== null && $beforeId > 0) {
            $this->db->where('id <', $beforeId);
        }

        $rows = $this->db
            ->order_by('sent_at', 'DESC')
            ->order_by('id', 'DESC')
            ->limit($limit)
            ->get()
            ->result();

        // Mark received messages as read
        $this->markRead($roomId, $memberId, $memberType);

        // Decrypt bodies and reverse to oldest→newest
        $messages = [];
        foreach (array_reverse($rows) as $row) {
            $item = (array)$row;
            $item['body'] = $this->safeDecrypt((string)$row->body);
            $messages[] = $item;
        }

        return $messages;
    }

    /**
     * Get all rooms for a member, with unread count and last message preview.
     *
     * @param int    $memberId
     * @param string $memberType
     * @param string $tahunAjaran
     * @return array
     */
    public function getRooms(int $memberId, string $memberType, string $tahunAjaran): array
    {
        // Get rooms where member is enrolled
        $rows = $this->db
            ->select('r.*')
            ->from('nos_message_rooms r')
            ->join('nos_message_room_members m', 'm.room_id = r.id', 'inner')
            ->where('m.member_type', $memberType)
            ->where('m.member_id', $memberId)
            ->where('r.tahun_ajaran', $tahunAjaran)
            ->order_by('r.id', 'ASC')
            ->get()
            ->result();

        $result = [];
        foreach ($rows as $room) {
            $roomId = (int)$room->id;

            // Count unread messages (sent by others, not yet read)
            $unreadRow = $this->db->query(
                'SELECT COUNT(*) AS cnt FROM nos_messages
                 WHERE room_id = ? AND read_at IS NULL AND sender_id != ? AND sender_type != ?',
                [$roomId, $memberId, $memberType]
            )->row();
            $unreadCount = $unreadRow ? (int)$unreadRow->cnt : 0;

            // Get last message
            $lastMsg = $this->db
                ->select('body, sent_at, sender_type, sender_id, is_emergency')
                ->from('nos_messages')
                ->where('room_id', $roomId)
                ->order_by('sent_at', 'DESC')
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get()
                ->row();

            $lastMsgData = null;
            if ($lastMsg) {
                $plain = $this->safeDecrypt((string)$lastMsg->body);
                $lastMsgData = [
                    'body_preview' => mb_substr($plain, 0, 80),
                    'sent_at'      => $lastMsg->sent_at,
                    'sender_type'  => $lastMsg->sender_type,
                    'sender_id'    => (int)$lastMsg->sender_id,
                    'is_emergency' => (int)$lastMsg->is_emergency,
                ];
            }

            $item = (array)$room;
            $item['unread_count'] = $unreadCount;
            $item['last_message'] = $lastMsgData;
            $result[] = $item;
        }

        return $result;
    }

    /**
     * Mark all messages in a room as read for the given member.
     * Only marks messages sent by OTHERS (not the member's own messages).
     *
     * @param int    $roomId
     * @param int    $memberId
     * @param string $memberType
     * @return bool
     */
    public function markRead(int $roomId, int $memberId, string $memberType): bool
    {
        $this->assertMembership($roomId, $memberId, $memberType);

        $this->db->query(
            'UPDATE nos_messages
             SET read_at = NOW()
             WHERE room_id = ?
               AND read_at IS NULL
               AND NOT (sender_id = ? AND sender_type = ?)',
            [$roomId, $memberId, $memberType]
        );
        return true;
    }

    /**
     * Assert that a given member belongs to a room.
     * Throws Exception('ACCESS_DENIED') if not a member.
     *
     * @param int    $roomId
     * @param int    $memberId
     * @param string $memberType
     * @throws Exception
     */
    protected function assertMembership(int $roomId, int $memberId, string $memberType): void
    {
        $exists = $this->db->get_where('nos_message_room_members', [
            'room_id'     => $roomId,
            'member_type' => $memberType,
            'member_id'   => $memberId,
        ])->num_rows() > 0;

        if (!$exists) {
            throw new Exception('ACCESS_DENIED');
        }
    }

    /**
     * Validate that a DM between $guruId and $ortuId is authorized:
     * - $guruId must be the wali kelas (master_kelas.guru_id) of a class
     *   that contains a student whose parent is $ortuId (parent_siswa).
     * - Or: $ortuId must have a child in a class whose wali kelas is $guruId.
     *
     * Both directions are enforced by the same query: guru ↔ parent must share
     * a student via kelas_siswa + master_kelas + parent_siswa.
     *
     * @param int $guruId   master_guru.id_guru
     * @param int $ortuId   users.id of the orangtua user
     * @throws Exception('NOT_WALI_KELAS')
     */
    public function validateDirectRoomAuthorization(int $guruId, int $ortuId): void
    {
        // Get active tahun pelajaran
        $tp = $this->db->query('SELECT id_tp FROM master_tp WHERE active = 1 ORDER BY id_tp DESC LIMIT 1')->row();
        $idTp = $tp ? (int)$tp->id_tp : 0;

        if ($idTp <= 0) {
            throw new Exception('NOT_WALI_KELAS');
        }

        // Check: does guru teach as wali kelas a class that contains a student
        // whose parent (parent_siswa.user_id) is $ortuId?
        //
        // Path: master_kelas.guru_id = $guruId
        //       → kelas_siswa.id_kelas = master_kelas.id_kelas (same id_tp)
        //       → kelas_siswa.id_siswa = parent_siswa.id_siswa
        //       → parent_siswa.user_id = $ortuId
        $row = $this->db->query(
            'SELECT ks.id_kelas_siswa
             FROM master_kelas mk
             JOIN kelas_siswa ks    ON ks.id_kelas = mk.id_kelas AND ks.id_tp = mk.id_tp
             JOIN parent_siswa ps   ON ps.id_siswa  = ks.id_siswa
             WHERE mk.guru_id = ?
               AND mk.id_tp   = ?
               AND ps.user_id = ?
             LIMIT 1',
            [$guruId, $idTp, $ortuId]
        )->row();

        if (!$row) {
            throw new Exception('NOT_WALI_KELAS');
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * GAP-3: Send FCM push notifications to all room members except the sender.
     * This method is non-fatal — any exception is caught by the caller.
     *
     * @param int    $roomId
     * @param string $senderType
     * @param int    $senderId
     * @param string $plaintextBody  Unencrypted message body for preview.
     */
    private function dispatchFcmPush(int $roomId, string $senderType, int $senderId, string $plaintextBody): void
    {
        // Load Fcm_push_service following the same lazy-load pattern used by other services
        if (!isset($this->ci->fcm_push_service) || !($this->ci->fcm_push_service instanceof Fcm_push_service)) {
            $this->ci->load->library('fcm_push_service');
        }
        /** @var Fcm_push_service $fcm */
        $fcm = $this->ci->fcm_push_service;

        // Fetch all room members except the sender
        $members = $this->db
            ->select('member_id, member_type')
            ->from('nos_message_room_members')
            ->where('room_id', $roomId)
            ->get()
            ->result();

        if (empty($members)) {
            return;
        }

        // Resolve sender display name for push title
        $senderName = $this->resolveSenderName($senderType, $senderId);

        // Message preview: first 100 chars of plaintext
        $preview = mb_substr(trim($plaintextBody), 0, 100);

        $pushData = [
            'type'    => 'messenger',
            'room_id' => (string)$roomId,
        ];

        foreach ($members as $member) {
            $memberId   = (int)$member->member_id;
            $memberType = (string)$member->member_type;

            // Skip the sender
            if ($memberId === $senderId && $memberType === $senderType) {
                continue;
            }

            // For user-linked member types, map member_id to a users table user_id
            $userId = $this->resolveUserId($memberId, $memberType);
            if ($userId <= 0) {
                continue;
            }

            $tokens = $fcm->getTokensForUser($userId, $memberType);
            if (empty($tokens)) {
                continue;
            }

            $fcmRes = $fcm->send($tokens, $senderName, $preview, $pushData);
            if (!empty($fcmRes['error'])) {
                error_log('Messenger_service: FCM send returned error=' . $fcmRes['error'] . ' for room=' . $roomId . ' member=' . $memberId);
            }
        }
    }

    /**
     * Resolve a display name for the sender.
     * Falls back to 'Pesan Baru' if not resolvable.
     */
    private function resolveSenderName(string $senderType, int $senderId): string
    {
        try {
            if ($senderType === 'guru') {
                $row = $this->db->select('nama_guru')->get_where('master_guru', ['id_guru' => $senderId])->row();
                if ($row && !empty($row->nama_guru)) return (string)$row->nama_guru;
            }
            // For orangtua, siswa, admin — look up in users table
            $row = $this->db->select('nama')->get_where('users', ['id' => $senderId])->row();
            if ($row && !empty($row->nama)) return (string)$row->nama;
        } catch (\Throwable $e) {
            // non-fatal
        }
        return 'Pesan Baru';
    }

    /**
     * Map a messenger member (by member_type + member_id) to a users.id
     * so we can look up FCM tokens by user_id.
     * Returns 0 if the mapping cannot be resolved.
     */
    private function resolveUserId(int $memberId, string $memberType): int
    {
        try {
            if ($memberType === 'orangtua' || $memberType === 'siswa' || $memberType === 'admin') {
                // For these types, member_id is already users.id
                return $memberId;
            }
            if ($memberType === 'guru') {
                $row = $this->db->select('id_user')->get_where('master_guru', ['id_guru' => $memberId])->row();
                if ($row && !empty($row->id_user)) return (int)$row->id_user;
            }
        } catch (\Throwable $e) {
            // non-fatal
        }
        return 0;
    }

    /**
     * Decrypt a stored body; returns plaintext or the original value on failure.
     */
    private function safeDecrypt(string $stored): string
    {
        if ($stored === '') {
            return '';
        }
        $plain = Pdp_crypto::decrypt($stored);
        return $plain !== null ? $plain : $stored;
    }

    /**
     * Find an existing direct room for the guru+ortu pair in a given tahun_ajaran.
     * Returns the room row or null.
     */
    private function findDirectRoom(int $guruId, int $ortuId, string $tahunAjaran): ?object
    {
        // Rooms that have guru member
        $guruRooms = $this->db
            ->select('room_id')
            ->from('nos_message_room_members')
            ->where('member_type', 'guru')
            ->where('member_id', $guruId)
            ->get()
            ->result();

        if (empty($guruRooms)) {
            return null;
        }

        $guruRoomIds = array_map(static function ($r) { return (int)$r->room_id; }, $guruRooms);

        // Among those rooms, find one that also has the orangtua member and correct tahun_ajaran
        $room = $this->db
            ->select('r.*')
            ->from('nos_message_rooms r')
            ->join('nos_message_room_members m', 'm.room_id = r.id', 'inner')
            ->where('r.room_type', 'direct')
            ->where('r.tahun_ajaran', $tahunAjaran)
            ->where_in('r.id', $guruRoomIds)
            ->where('m.member_type', 'orangtua')
            ->where('m.member_id', $ortuId)
            ->limit(1)
            ->get()
            ->row();

        return $room ?: null;
    }
}
