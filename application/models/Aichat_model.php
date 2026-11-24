<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Aichat_model
 * Model pengelolaan sesi dan riwayat pesan AI Chat per pengguna (Admin & Guru)
 * dengan dukungan jalur lembaga (scope: 'dinas' | 'kemenag') & rujukan KBA (cited_sources).
 */
class Aichat_model extends CI_Model
{
    protected $tblSessions = 'ai_chat_sessions';
    protected $tblMessages = 'ai_chat_messages';

    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    public function ensureTables(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->tblSessions}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT UNSIGNED NOT NULL,
                `role` VARCHAR(20) NOT NULL DEFAULT 'guru',
                `title` VARCHAR(200) NOT NULL DEFAULT 'Percakapan Baru',
                `preset` VARCHAR(60) NOT NULL DEFAULT 'asisten_umum',
                `scope` ENUM('dinas','kemenag') NOT NULL DEFAULT 'kemenag',
                `model` VARCHAR(120) DEFAULT NULL,
                `is_pinned` TINYINT(1) NOT NULL DEFAULT 0,
                `is_archived` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_aichat_user_updated` (`user_id`, `updated_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        // Auto-migrate existing tables without is_pinned / is_archived
        if ($this->db->query("SHOW COLUMNS FROM `{$this->tblSessions}` LIKE 'is_pinned'")->num_rows() === 0) {
            $this->db->query("ALTER TABLE `{$this->tblSessions}` ADD COLUMN `is_pinned` TINYINT(1) NOT NULL DEFAULT 0 AFTER `model`");
        }
        if ($this->db->query("SHOW COLUMNS FROM `{$this->tblSessions}` LIKE 'is_archived'")->num_rows() === 0) {
            $this->db->query("ALTER TABLE `{$this->tblSessions}` ADD COLUMN `is_archived` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_pinned`");
        }

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->tblMessages}` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `session_id` INT UNSIGNED NOT NULL,
                `role` ENUM('user','assistant') NOT NULL,
                `content` MEDIUMTEXT NOT NULL,
                `model` VARCHAR(120) DEFAULT NULL,
                `latency_ms` INT UNSIGNED DEFAULT NULL,
                `cited_sources` TEXT DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_aichat_session_id` (`session_id`, `id`),
                CONSTRAINT `fk_aichat_messages_session` FOREIGN KEY (`session_id`) REFERENCES `{$this->tblSessions}` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function getSessionsByUser(int $userId, int $limit = 60, bool $archived = false): array
    {
        $archFlag = $archived ? 1 : 0;
        $sql = "
            SELECT s.id, s.user_id, s.role, s.title, s.preset, s.scope, s.model, s.is_pinned, s.is_archived, s.created_at, s.updated_at,
                   (SELECT COUNT(*) FROM `{$this->tblMessages}` m WHERE m.session_id = s.id) AS message_count,
                   (SELECT LEFT(m2.content, 90) FROM `{$this->tblMessages}` m2 WHERE m2.session_id = s.id ORDER BY m2.id DESC LIMIT 1) AS last_preview
            FROM `{$this->tblSessions}` s
            WHERE s.user_id = ? AND s.is_archived = ?
            ORDER BY s.is_pinned DESC, s.updated_at DESC, s.id DESC
            LIMIT ?
        ";
        return $this->db->query($sql, [$userId, $archFlag, $limit])->result();
    }

    public function setSessionPinned(int $sessionId, int $userId, bool $pinned): bool
    {
        $this->db
            ->where('id', $sessionId)
            ->where('user_id', $userId)
            ->update($this->tblSessions, ['is_pinned' => $pinned ? 1 : 0]);
        return $this->db->affected_rows() >= 0;
    }

    public function setSessionArchived(int $sessionId, int $userId, bool $archived): bool
    {
        $update = ['is_archived' => $archived ? 1 : 0];
        if ($archived) {
            $update['is_pinned'] = 0;
        }
        $this->db
            ->where('id', $sessionId)
            ->where('user_id', $userId)
            ->update($this->tblSessions, $update);
        return $this->db->affected_rows() >= 0;
    }

    public function getSession(int $sessionId, int $userId)
    {
        return $this->db
            ->where('id', $sessionId)
            ->where('user_id', $userId)
            ->get($this->tblSessions)
            ->row();
    }

    public function createSession(
        int $userId,
        string $role,
        string $title = 'Percakapan Baru',
        string $preset = 'asisten_umum',
        ?string $model = null,
        string $scope = 'kemenag'
    ): int {
        $now = date('Y-m-d H:i:s');
        $scope = ($scope === 'dinas') ? 'dinas' : 'kemenag';
        $this->db->insert($this->tblSessions, [
            'user_id'    => $userId,
            'role'       => $role,
            'title'      => mb_substr(trim($title) !== '' ? trim($title) : 'Percakapan Baru', 0, 180),
            'preset'     => $preset,
            'scope'      => $scope,
            'model'      => $model,
            'created_at' => $now,
            'updated_at' => $now
        ]);
        return (int)$this->db->insert_id();
    }

    public function updateSessionTitle(int $sessionId, int $userId, string $title): bool
    {
        $clean = mb_substr(trim($title), 0, 180);
        if ($clean === '') {
            return false;
        }
        $this->db
            ->where('id', $sessionId)
            ->where('user_id', $userId)
            ->update($this->tblSessions, [
                'title'      => $clean,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
        return $this->db->affected_rows() >= 0;
    }

    public function updateSessionMeta(int $sessionId, int $userId, string $preset, string $scope): void
    {
        $scope = ($scope === 'dinas') ? 'dinas' : 'kemenag';
        $this->db
            ->where('id', $sessionId)
            ->where('user_id', $userId)
            ->update($this->tblSessions, [
                'preset'     => $preset,
                'scope'      => $scope,
                'updated_at' => date('Y-m-d H:i:s')
            ]);
    }

    public function touchSession(int $sessionId, ?string $model = null): void
    {
        $update = ['updated_at' => date('Y-m-d H:i:s')];
        if ($model !== null && $model !== '') {
            $update['model'] = $model;
        }
        $this->db->where('id', $sessionId)->update($this->tblSessions, $update);
    }

    public function deleteSession(int $sessionId, int $userId): bool
    {
        $this->db
            ->where('id', $sessionId)
            ->where('user_id', $userId)
            ->delete($this->tblSessions);
        return $this->db->affected_rows() > 0;
    }

    public function clearAllSessions(int $userId): bool
    {
        $this->db->where('user_id', $userId)->delete($this->tblSessions);
        return true;
    }

    public function getMessages(int $sessionId, int $limit = 150): array
    {
        $rows = $this->db
            ->select('id, session_id, role, content, model, latency_ms, cited_sources, created_at')
            ->from($this->tblMessages)
            ->where('session_id', $sessionId)
            ->order_by('id', 'ASC')
            ->limit($limit)
            ->get()
            ->result();

        foreach ($rows as $r) {
            $r->cited_sources = !empty($r->cited_sources) ? (json_decode($r->cited_sources, true) ?: []) : [];
        }
        return $rows;
    }

    public function getMessageOwnedByUser(int $messageId, int $userId)
    {
        return $this->db
            ->select('m.id, m.session_id, m.role, m.content, m.model, m.cited_sources, m.created_at, s.title AS session_title, s.scope, s.preset')
            ->from("{$this->tblMessages} m")
            ->join("{$this->tblSessions} s", 's.id = m.session_id')
            ->where('m.id', $messageId)
            ->where('s.user_id', $userId)
            ->get()
            ->row();
    }

    public function getRecentMessagesForContext(int $sessionId, int $limit = 16): array
    {
        $rows = $this->db
            ->select('id, role, content')
            ->from($this->tblMessages)
            ->where('session_id', $sessionId)
            ->order_by('id', 'DESC')
            ->limit($limit)
            ->get()
            ->result();

        return array_reverse($rows);
    }

    public function addMessage(
        int $sessionId,
        string $role,
        string $content,
        ?string $model = null,
        ?int $latencyMs = null,
        array $citedSources = []
    ): int {
        $this->db->insert($this->tblMessages, [
            'session_id'    => $sessionId,
            'role'          => ($role === 'assistant') ? 'assistant' : 'user',
            'content'       => $content,
            'model'         => $model,
            'latency_ms'    => $latencyMs,
            'cited_sources' => !empty($citedSources) ? json_encode($citedSources, JSON_UNESCAPED_UNICODE) : null,
            'created_at'    => date('Y-m-d H:i:s')
        ]);
        return (int)$this->db->insert_id();
    }
}
