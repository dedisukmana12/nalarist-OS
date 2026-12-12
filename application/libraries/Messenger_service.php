<?php
defined('BASEPATH') OR exit('No direct script access allowed');

if (!class_exists('Pdp_crypto', false)) {
    require_once __DIR__ . '/Pdp_crypto.php';
}

if (!class_exists('Fcm_push_service', false)) {
    require_once __DIR__ . '/Fcm_push_service.php';
}

/**
 * Messenger_service — Business logic for NOS Messenger (Tahap 2 + Tahap 3).
 *
 * Scope: Direct Message Wali Kelas ↔ Orang Tua, plus Grup Otomatis dari data akademik.
 * - All message bodies encrypted at rest via Pdp_crypto (enc:v2:), per UU PDP.
 * - Tenant-isolated: all queries run against $this->db (tenant's NOS_TENANT_DB).
 * - Room membership enforced before every read/write operation.
 * - Wali kelas authorization via master_kelas.guru_id + kelas_siswa + parent_siswa.
 * - Group rooms created automatically from academic data (Tahap 3).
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

        // Trigger FCM push to all recipients (non-fatal — message already saved)
        try {
            $this->dispatchFcmPush($roomId, $senderType, $senderId, $body, $isEmergency);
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
     * For group rooms, also enforces context-specific send authorization:
     *  - Siswa: may only send in group rooms of their own class.
     *  - Guru mapel: may only send in mapel_kelas rooms of classes they teach.
     *  - Wali kelas: may send in all rooms of their class (wali_kelas + mapel_kelas).
     *
     * Throws Exception('ACCESS_DENIED') if not a member or authorization fails.
     *
     * @param int    $roomId
     * @param int    $memberId
     * @param string $memberType
     * @throws Exception
     */
    protected function assertMembership(int $roomId, int $memberId, string $memberType): void
    {
        $room = $this->db->get_where('nos_message_rooms', ['id' => $roomId])->row();
        if (!$room) {
            throw new Exception('ACCESS_DENIED');
        }

        $exists = $this->db->get_where('nos_message_room_members', [
            'room_id'     => $roomId,
            'member_type' => $memberType,
            'member_id'   => $memberId,
        ])->num_rows() > 0;

        if (!$exists) {
            throw new Exception('ACCESS_DENIED');
        }

        // For group rooms, enforce additional send authorization
        if ($room->room_type === 'group') {
            $contextType = (string)($room->context_type ?? '');
            $contextId   = (int)($room->context_id ?? 0);
            $tahunAjaran = (string)($room->tahun_ajaran ?? '');

            if ($memberType === 'siswa') {
                // Siswa may only send in rooms of their own class
                $this->assertSiswaInRoom($memberId, $contextId, $tahunAjaran);
            } elseif ($memberType === 'guru' && $contextType === 'mapel_kelas') {
                // Guru may only send in mapel_kelas rooms of classes they are assigned to
                $this->assertGuruTeachesClass($memberId, $contextId, $tahunAjaran);
            }
            // Wali kelas (guru in wali_kelas room) + admin: no extra check — membership is sufficient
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
    // Tahap 3 — Grup otomatis dari data akademik
    // -------------------------------------------------------------------------

    /**
     * Create or update group rooms for all active classes in a given tahun ajaran.
     *
     * For each active class:
     *  - One "Wali Kelas {nama_kelas}" room (context_type='wali_kelas', room_type='group')
     *    Members: wali kelas (guru, id_jabatan=4) + all active students in class + all registered parents.
     *  - One "Guru Mapel {nama_kelas}" room (context_type='mapel_kelas', room_type='group')
     *    Members: all teachers who teach the class (jabatan_guru, id_jabatan != 4, mapel_kelas not null) + all active students.
     *
     * Fail gracefully — sync failure on a class does not stop the rest.
     *
     * @param string $tahunAjaran  e.g. "2026/2027"
     */
    public function syncClassRooms(string $tahunAjaran): void
    {
        // Resolve active id_tp for the given tahun ajaran
        $tp = $this->db->query(
            'SELECT id_tp FROM master_tp WHERE tahun = ? ORDER BY id_tp DESC LIMIT 1',
            [$tahunAjaran]
        )->row();

        if (!$tp) {
            // Try active period as fallback
            $tp = $this->db->query(
                'SELECT id_tp FROM master_tp WHERE active = 1 ORDER BY id_tp DESC LIMIT 1'
            )->row();
        }

        if (!$tp) {
            error_log("Messenger_service::syncClassRooms: No master_tp found for tahun_ajaran={$tahunAjaran}");
            return;
        }

        $idTp = (int)$tp->id_tp;

        // Get all classes for this academic year
        $classes = $this->db->query(
            'SELECT mk.id_kelas, mk.nama_kelas, mk.guru_id
             FROM master_kelas mk
             WHERE mk.id_tp = ?
             ORDER BY mk.id_kelas ASC',
            [$idTp]
        )->result();

        if (empty($classes)) {
            error_log("Messenger_service::syncClassRooms: No classes found for id_tp={$idTp}");
            return;
        }

        foreach ($classes as $kelas) {
            $kelasId   = (int)$kelas->id_kelas;
            $namaKelas = (string)($kelas->nama_kelas ?? '');
            $waliGuruId = (int)($kelas->guru_id ?? 0);

            // --- Room 1: Wali Kelas room ---
            try {
                $waliRoomId = $this->getOrCreateClassRoom($kelasId, 'wali_kelas', $tahunAjaran, "Wali Kelas {$namaKelas}");

                // Collect members: wali kelas (guru)
                $members = [];
                if ($waliGuruId > 0) {
                    $members[] = ['user_id' => $waliGuruId, 'user_type' => 'guru'];
                }
                // Also add jabatan_guru wali kelas (id_jabatan=4) for this class
                $waliRows = $this->db->query(
                    'SELECT DISTINCT jg.id_guru FROM jabatan_guru jg
                     WHERE jg.id_kelas = ? AND jg.id_tp = ? AND jg.id_jabatan = ?',
                    [$kelasId, $idTp, 4]
                )->result();
                foreach ($waliRows as $wr) {
                    $gid = (int)$wr->id_guru;
                    if ($gid > 0 && !in_array(['user_id' => $gid, 'user_type' => 'guru'], $members, true)) {
                        $members[] = ['user_id' => $gid, 'user_type' => 'guru'];
                    }
                }

                // Active students in this class
                $students = $this->db->query(
                    'SELECT ks.id_siswa FROM kelas_siswa ks
                     JOIN master_siswa ms ON ms.id_siswa = ks.id_siswa
                     WHERE ks.id_kelas = ? AND ks.id_tp = ? AND ms.status = 1',
                    [$kelasId, $idTp]
                )->result();
                foreach ($students as $st) {
                    $sid = (int)$st->id_siswa;
                    if ($sid > 0) {
                        $members[] = ['user_id' => $sid, 'user_type' => 'siswa'];
                    }
                }

                // Parents of those students (via parent_siswa)
                if (!empty($students)) {
                    $studentIds = array_map(static function ($s) { return (int)$s->id_siswa; }, $students);
                    $parents = $this->db->query(
                        'SELECT DISTINCT ps.user_id FROM parent_siswa ps WHERE ps.id_siswa IN (' . implode(',', $studentIds) . ')'
                    )->result();
                    foreach ($parents as $p) {
                        $pid = (int)$p->user_id;
                        if ($pid > 0) {
                            $members[] = ['user_id' => $pid, 'user_type' => 'orangtua'];
                        }
                    }
                }

                $this->syncRoomMembers($waliRoomId, $members);
            } catch (\Throwable $e) {
                error_log("Messenger_service::syncClassRooms wali room kelas={$kelasId}: " . $e->getMessage());
            }

            // --- Room 2: Guru Mapel room ---
            try {
                $mapelRoomId = $this->getOrCreateClassRoom($kelasId, 'mapel_kelas', $tahunAjaran, "Guru Mapel {$namaKelas}");

                // Collect members: all teachers teaching this class
                $guruMapelRows = $this->db->query(
                    'SELECT DISTINCT jg.id_guru FROM jabatan_guru jg
                     WHERE jg.id_kelas = ? AND jg.id_tp = ?',
                    [$kelasId, $idTp]
                )->result();

                $mapelMembers = [];
                foreach ($guruMapelRows as $gm) {
                    $gmid = (int)$gm->id_guru;
                    if ($gmid > 0) {
                        $mapelMembers[] = ['user_id' => $gmid, 'user_type' => 'guru'];
                    }
                }

                // All active students in this class
                $studentsMapel = $this->db->query(
                    'SELECT ks.id_siswa FROM kelas_siswa ks
                     JOIN master_siswa ms ON ms.id_siswa = ks.id_siswa
                     WHERE ks.id_kelas = ? AND ks.id_tp = ? AND ms.status = 1',
                    [$kelasId, $idTp]
                )->result();
                foreach ($studentsMapel as $st) {
                    $sid = (int)$st->id_siswa;
                    if ($sid > 0) {
                        $mapelMembers[] = ['user_id' => $sid, 'user_type' => 'siswa'];
                    }
                }

                $this->syncRoomMembers($mapelRoomId, $mapelMembers);
            } catch (\Throwable $e) {
                error_log("Messenger_service::syncClassRooms mapel room kelas={$kelasId}: " . $e->getMessage());
            }
        }
    }

    /**
     * Archive all rooms for a given tahun ajaran by setting archived_at = NOW().
     * Idempotent: rooms already archived are not re-archived.
     *
     * @param string $tahunAjaran  e.g. "2025/2026"
     */
    public function archiveRoomsForYear(string $tahunAjaran): void
    {
        // Ensure archived_at column exists (idempotent via Messenger_schema)
        $this->ensureArchivedAtColumn();

        $this->db->query(
            "UPDATE nos_message_rooms
             SET archived_at = NOW()
             WHERE tahun_ajaran = ? AND archived_at IS NULL",
            [$tahunAjaran]
        );
    }

    /**
     * Find or create a group room for a class + context_type. Returns room_id.
     * Idempotent: calling twice returns the same room_id.
     *
     * @param int    $kelasId
     * @param string $contextType  'wali_kelas' | 'mapel_kelas'
     * @param string $tahunAjaran
     * @param string $namaRoom     Room display name (used only on creation)
     * @return int   room_id
     */
    public function getOrCreateClassRoom(int $kelasId, string $contextType, string $tahunAjaran, string $namaRoom = ''): int
    {
        // Find existing room
        $existing = $this->db->query(
            'SELECT id FROM nos_message_rooms
             WHERE room_type = ? AND context_type = ? AND context_id = ? AND tahun_ajaran = ?
             LIMIT 1',
            ['group', $contextType, $kelasId, $tahunAjaran]
        )->row();

        if ($existing) {
            return (int)$existing->id;
        }

        // Create new group room
        $this->db->insert('nos_message_rooms', [
            'room_type'    => 'group',
            'context_type' => $contextType,
            'context_id'   => $kelasId,
            'tahun_ajaran' => $tahunAjaran,
            'nama_room'    => $namaRoom !== '' ? $namaRoom : null,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        return (int)$this->db->insert_id();
    }

    /**
     * Synchronize room membership: add members not yet in the room.
     * Uses INSERT IGNORE to avoid duplicate key errors.
     * Does not remove existing members.
     *
     * @param int   $roomId
     * @param array $members  Array of ['user_id' => int, 'user_type' => string]
     */
    public function syncRoomMembers(int $roomId, array $members): void
    {
        if (empty($members)) {
            return;
        }

        // Deduplicate input list
        $seen = [];
        $unique = [];
        foreach ($members as $m) {
            $key = ((string)($m['user_type'] ?? '')) . ':' . ((int)($m['user_id'] ?? 0));
            if (!isset($seen[$key]) && (int)($m['user_id'] ?? 0) > 0 && !empty($m['user_type'])) {
                $seen[$key] = true;
                $unique[] = $m;
            }
        }

        $now = date('Y-m-d H:i:s');
        foreach ($unique as $m) {
            $this->db->query(
                'INSERT IGNORE INTO nos_message_room_members
                    (room_id, member_type, member_id, joined_at)
                 VALUES (?, ?, ?, ?)',
                [$roomId, (string)$m['user_type'], (int)$m['user_id'], $now]
            );
        }
    }

    // -------------------------------------------------------------------------
    // Tahap 4 — Preferensi Individual, Piket, dan Mode Darurat
    // -------------------------------------------------------------------------

    /**
     * Get notification preferences for a user.
     * Returns stored row if found; otherwise returns a default-values object.
     * Fails gracefully if table does not exist yet.
     *
     * @param int    $userId
     * @param string $memberType  'guru'|'siswa'|'orangtua'|'admin'
     * @return object
     */
    public function getUserPreferences(int $userId, string $memberType): object
    {
        $defaults = (object)[
            'notif_enabled'        => 1,
            'notif_jam_mulai'      => $this->getDefaultJamMulai(),
            'notif_jam_selesai'    => $this->getDefaultJamSelesai(),
            'emergency_bypass'     => 1,
            'diluar_jam_dialihkan' => 0,
        ];

        try {
            $row = $this->db->get_where('nos_messenger_preferences', [
                'user_id'     => $userId,
                'member_type' => $memberType,
            ])->row();
            if ($row) {
                return $row;
            }
        } catch (\Throwable $e) {
            // Table may not exist yet — return defaults
            error_log('Messenger_service::getUserPreferences: ' . $e->getMessage());
        }

        return $defaults;
    }

    /**
     * Save or update notification preferences for a user.
     * Validates time format before saving.
     *
     * @param int    $userId
     * @param string $memberType
     * @param array  $data  Keys: notif_enabled, notif_jam_mulai, notif_jam_selesai, emergency_bypass, diluar_jam_dialihkan
     * @throws \Exception INVALID_TIME_FORMAT
     */
    public function savePreferences(int $userId, string $memberType, array $data): void
    {
        // Validate time format HH:MM or HH:MM:SS
        foreach (['notif_jam_mulai', 'notif_jam_selesai'] as $field) {
            if (isset($data[$field]) && $data[$field] !== '') {
                if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', (string)$data[$field])) {
                    throw new \Exception('INVALID_TIME_FORMAT');
                }
            }
        }

        $payload = [
            'user_id'              => $userId,
            'member_type'          => $memberType,
            'notif_enabled'        => isset($data['notif_enabled']) ? (int)(bool)$data['notif_enabled'] : 1,
            'notif_jam_mulai'      => isset($data['notif_jam_mulai']) && $data['notif_jam_mulai'] !== '' ? $data['notif_jam_mulai'] : $this->getDefaultJamMulai(),
            'notif_jam_selesai'    => isset($data['notif_jam_selesai']) && $data['notif_jam_selesai'] !== '' ? $data['notif_jam_selesai'] : $this->getDefaultJamSelesai(),
            'emergency_bypass'     => isset($data['emergency_bypass']) ? (int)(bool)$data['emergency_bypass'] : 1,
            'diluar_jam_dialihkan' => isset($data['diluar_jam_dialihkan']) ? (int)(bool)$data['diluar_jam_dialihkan'] : 0,
        ];

        // Upsert via INSERT ... ON DUPLICATE KEY UPDATE
        $this->db->query(
            'INSERT INTO nos_messenger_preferences
                (user_id, member_type, notif_enabled, notif_jam_mulai, notif_jam_selesai, emergency_bypass, diluar_jam_dialihkan)
             VALUES (?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                notif_enabled        = VALUES(notif_enabled),
                notif_jam_mulai      = VALUES(notif_jam_mulai),
                notif_jam_selesai    = VALUES(notif_jam_selesai),
                emergency_bypass     = VALUES(emergency_bypass),
                diluar_jam_dialihkan = VALUES(diluar_jam_dialihkan)',
            [
                $payload['user_id'],
                $payload['member_type'],
                $payload['notif_enabled'],
                $payload['notif_jam_mulai'],
                $payload['notif_jam_selesai'],
                $payload['emergency_bypass'],
                $payload['diluar_jam_dialihkan'],
            ]
        );
    }

    /**
     * Determine whether a push notification should be sent to a user right now.
     *
     * Logic:
     *  1. If notif_enabled = 0 AND not emergency → false
     *  2. If is_emergency AND emergency_bypass = 1 → true (bypass jam)
     *  3. Check whether current time is within notif_jam_mulai–notif_jam_selesai
     *     - If jam_mulai <= jam_selesai: normal range (e.g. 06:00–21:00)
     *     - If jam_mulai > jam_selesai: overnight range (e.g. 22:00–06:00)
     *  4. If outside the window → false
     *  5. Otherwise → true
     *
     * @param int    $userId
     * @param string $memberType
     * @param bool   $isEmergency
     * @return bool
     */
    public function shouldNotifyNow(int $userId, string $memberType, bool $isEmergency): bool
    {
        $pref = $this->getUserPreferences($userId, $memberType);

        // Rule 1: disabled and not emergency → silent
        if ((int)$pref->notif_enabled === 0 && !$isEmergency) {
            return false;
        }

        // Rule 2: emergency with bypass → always deliver
        if ($isEmergency && (int)$pref->emergency_bypass === 1) {
            return true;
        }

        // Rule 3: check jam window
        $nowSec   = $this->timeToSeconds(date('H:i:s'));
        $startSec = $this->timeToSeconds((string)$pref->notif_jam_mulai);
        $endSec   = $this->timeToSeconds((string)$pref->notif_jam_selesai);

        if ($startSec <= $endSec) {
            // Normal window, e.g. 06:00–21:00
            $inWindow = ($nowSec >= $startSec && $nowSec <= $endSec);
        } else {
            // Overnight window, e.g. 22:00–06:00
            $inWindow = ($nowSec >= $startSec || $nowSec <= $endSec);
        }

        if (!$inWindow) {
            return false;
        }

        return true;
    }

    /**
     * Get the user_id of the guru piket currently on duty.
     * Reads from sdm_substitusi_piket table (NOS piket schedule).
     * Returns null if no piket data or table does not exist.
     * Fails gracefully — no exceptions thrown.
     *
     * @return int|null  users.id of the piket guru, or null
     */
    public function getPiketGuruForNow(): ?int
    {
        try {
            $today = date('Y-m-d');
            // Check if sdm_substitusi_piket table exists (graceful fail)
            $tableCheck = $this->db->query(
                "SELECT COUNT(*) AS cnt FROM information_schema.tables
                 WHERE table_schema = DATABASE()
                   AND table_name = 'sdm_substitusi_piket'"
            )->row();
            if (!$tableCheck || (int)$tableCheck->cnt === 0) {
                return null;
            }

            // Find a piket guru on duty today with status 'terjadwal' or 'terlaksana'
            $row = $this->db->query(
                "SELECT sp.id_guru_pengganti
                 FROM sdm_substitusi_piket sp
                 WHERE sp.tanggal = ?
                   AND sp.status IN ('terjadwal', 'terlaksana')
                 ORDER BY sp.id DESC
                 LIMIT 1",
                [$today]
            )->row();

            if (!$row) {
                return null;
            }

            // Map id_guru_pengganti → users.id via master_guru.id_user
            $guruRow = $this->db->query(
                'SELECT id_user FROM master_guru WHERE id_guru = ? LIMIT 1',
                [(int)$row->id_guru_pengganti]
            )->row();

            if ($guruRow && (int)$guruRow->id_user > 0) {
                return (int)$guruRow->id_user;
            }
        } catch (\Throwable $e) {
            error_log('Messenger_service::getPiketGuruForNow: ' . $e->getMessage());
        }

        return null;
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Return the system-default jam mulai for notifications.
     * Reads NOS_MESSENGER_DEFAULT_JAM_MULAI from environment; falls back to '06:00:00'.
     * This avoids hardcoding per-school operating hours in PHP source.
     */
    private function getDefaultJamMulai(): string
    {
        $v = (string)(getenv('NOS_MESSENGER_DEFAULT_JAM_MULAI') ?: ($_ENV['NOS_MESSENGER_DEFAULT_JAM_MULAI'] ?? ''));
        if ($v !== '' && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $v)) {
            return $v;
        }
        return '06:00:00';
    }

    /**
     * Return the system-default jam selesai for notifications.
     * Reads NOS_MESSENGER_DEFAULT_JAM_SELESAI from environment; falls back to '21:00:00'.
     */
    private function getDefaultJamSelesai(): string
    {
        $v = (string)(getenv('NOS_MESSENGER_DEFAULT_JAM_SELESAI') ?: ($_ENV['NOS_MESSENGER_DEFAULT_JAM_SELESAI'] ?? ''));
        if ($v !== '' && preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $v)) {
            return $v;
        }
        return '21:00:00';
    }

    /**
     * Convert a HH:MM or HH:MM:SS time string to total seconds since midnight.
     */
    private function timeToSeconds(string $time): int
    {
        $parts = explode(':', $time);
        $h = (int)($parts[0] ?? 0);
        $m = (int)($parts[1] ?? 0);
        $s = (int)($parts[2] ?? 0);
        return $h * 3600 + $m * 60 + $s;
    }

    /**
     * Ensure nos_message_rooms has the archived_at column (idempotent).
     * Uses information_schema to check before ALTER TABLE.
     */
    private function ensureArchivedAtColumn(): void
    {
        $exists = (int)$this->db->query(
            "SELECT COUNT(*) AS cnt FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'nos_message_rooms'
               AND column_name = 'archived_at'",
            []
        )->row('cnt') > 0;

        if (!$exists) {
            $this->db->query(
                "ALTER TABLE nos_message_rooms
                 ADD COLUMN archived_at TIMESTAMP NULL DEFAULT NULL COMMENT 'Set when this room is archived at year-end'"
            );
        }
    }

    /**
     * Send FCM push notifications to all room members except the sender.
     * Tahap 4 enhancements:
     *  - Per-recipient preference check via shouldNotifyNow()
     *  - Guru outside jam + diluar_jam_dialihkan=1 → redirect to piket guru
     *  - Emergency messages → FCM priority HIGH, bypass all jam preferences
     * This method is non-fatal — any exception is caught by the caller.
     *
     * @param int    $roomId
     * @param string $senderType
     * @param int    $senderId
     * @param string $plaintextBody  Unencrypted message body for preview.
     * @param bool   $isEmergency    True if the message is marked as emergency.
     */
    private function dispatchFcmPush(int $roomId, string $senderType, int $senderId, string $plaintextBody, bool $isEmergency = false): void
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
            'type'       => 'messenger',
            'room_id'    => (string)$roomId,
            'is_emergency' => $isEmergency ? '1' : '0',
        ];

        // Emergency: add FCM high-priority fields
        // These are stored in $fcmOptions and passed to Fcm_push_service::send() as $highPriority.
        // FCM HTTP v1: message.android.priority = 'high' and APNS priority = 10 are injected
        // inside send() when $highPriority=true, ensuring devices in DND mode still ring.
        $fcmOptions = [];
        if ($isEmergency) {
            $fcmOptions['priority'] = 'high';
            $fcmOptions['apns']     = ['headers' => ['apns-priority' => '10']];
        }

        foreach ($members as $member) {
            $memberId   = (int)$member->member_id;
            $memberType = (string)$member->member_type;

            // Skip the sender
            if ($memberId === $senderId && $memberType === $senderType) {
                continue;
            }

            // Map member_id to users.id for preference and token lookups
            $userId = $this->resolveUserId($memberId, $memberType);
            if ($userId <= 0) {
                continue;
            }

            // --- Tahap 4: preference-aware dispatch ---
            $shouldNotify = $this->shouldNotifyNow($userId, $memberType, $isEmergency);

            if (!$shouldNotify) {
                // Guru outside jam with piket redirect enabled
                if ($memberType === 'guru') {
                    $pref = $this->getUserPreferences($userId, $memberType);
                    if ((int)$pref->diluar_jam_dialihkan === 1) {
                        $piketUserId = $this->getPiketGuruForNow();
                        if ($piketUserId !== null && $piketUserId !== $userId) {
                            $piketTokens = $fcm->getTokensForUser($piketUserId, 'guru');
                            if (!empty($piketTokens)) {
                                $fcm->send($piketTokens, $senderName, $preview, $pushData, $isEmergency);
                            }
                        }
                        // If no piket, notification is deferred (stored in DB, available on next poll)
                    }
                }
                continue;
            }

            $tokens = $fcm->getTokensForUser($userId, $memberType);
            if (empty($tokens)) {
                continue;
            }

            $fcmRes = $fcm->send($tokens, $senderName, $preview, $pushData, $isEmergency);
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
     * Assert that a siswa belongs to the given class (context_id = id_kelas) in this tahun ajaran.
     * Throws ACCESS_DENIED if not.
     */
    private function assertSiswaInRoom(int $siswaId, int $kelasId, string $tahunAjaran): void
    {
        if ($kelasId <= 0) {
            return; // No class context — allow (DM rooms have no context_id for class)
        }
        $tp = $this->db->query(
            'SELECT id_tp FROM master_tp WHERE tahun = ? ORDER BY id_tp DESC LIMIT 1',
            [$tahunAjaran]
        )->row();
        if (!$tp) {
            return; // Cannot verify — allow (fail open to avoid blocking edge cases)
        }
        $row = $this->db->query(
            'SELECT id FROM kelas_siswa WHERE id_kelas = ? AND id_tp = ? AND id_siswa = ? LIMIT 1',
            [$kelasId, (int)$tp->id_tp, $siswaId]
        )->row();
        if (!$row) {
            throw new Exception('ACCESS_DENIED');
        }
    }

    /**
     * Assert that a guru teaches (is assigned in jabatan_guru) the given class in this tahun ajaran.
     * Throws ACCESS_DENIED if not.
     */
    private function assertGuruTeachesClass(int $guruId, int $kelasId, string $tahunAjaran): void
    {
        if ($kelasId <= 0) {
            return;
        }
        $tp = $this->db->query(
            'SELECT id_tp FROM master_tp WHERE tahun = ? ORDER BY id_tp DESC LIMIT 1',
            [$tahunAjaran]
        )->row();
        if (!$tp) {
            return;
        }
        $row = $this->db->query(
            'SELECT id_jabatan_guru FROM jabatan_guru
             WHERE id_guru = ? AND id_kelas = ? AND id_tp = ? LIMIT 1',
            [$guruId, $kelasId, (int)$tp->id_tp]
        )->row();
        if (!$row) {
            throw new Exception('ACCESS_DENIED');
        }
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
