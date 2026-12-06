<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Audit Logger — Track sensitive operations for compliance
 * Created: 2026-12-04 (Phase 3 — GAP-009)
 * 
 * Logs critical operations (delete, update, void) for:
 * - Student/teacher management
 * - Grade modifications
 * - Financial transactions
 * - Permission changes
 */
class Audit_logger
{
    protected $ci;
    protected $table_created = false;
    protected $schema_meta = null;

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    /**
     * Detect actual column names on audit_logs (supports both legacy `id_log`/`metadata` and `id`/`metadata_json`).
     */
    protected function detectSchema(): array
    {
        if ($this->schema_meta !== null) {
            return $this->schema_meta;
        }
        $this->ensureTable();
        $fields = $this->ci->db->list_fields('audit_logs');
        $this->schema_meta = [
            'id_col' => in_array('id_log', $fields, true) ? 'id_log' : 'id',
            'meta_col' => in_array('metadata', $fields, true) ? 'metadata' : 'metadata_json',
            'has_username' => in_array('username', $fields, true),
            'has_log_type' => in_array('log_type', $fields, true),
        ];
        return $this->schema_meta;
    }

    /**
     * Ensure audit_logs table exists
     */
    protected function ensureTable(): void
    {
        if ($this->table_created) {
            return;
        }

        $this->ci->db->query("
            CREATE TABLE IF NOT EXISTS `audit_logs` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT NOT NULL COMMENT 'Who performed the action',
                `school_id` INT NOT NULL COMMENT 'Which tenant',
                `action` VARCHAR(60) NOT NULL COMMENT 'delete, update, void, promote, etc',
                `target_type` VARCHAR(60) NOT NULL COMMENT 'student, transaction, grade, etc',
                `target_id` VARCHAR(60) NOT NULL COMMENT 'ID of affected record',
                `metadata_json` TEXT NULL COMMENT 'Additional context (before/after values)',
                `ip_address` VARCHAR(45) NULL,
                `user_agent` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(`id`),
                KEY `idx_user_action` (`user_id`, `action`),
                KEY `idx_target` (`target_type`, `target_id`),
                KEY `idx_school_created` (`school_id`, `created_at`),
                KEY `idx_created_at` (`created_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci 
            COMMENT='Audit trail for sensitive operations (compliance)'
        ");

        $this->table_created = true;
    }

    /**
     * Log an action
     * 
     * @param string $action Action type (delete, update, void, promote, etc)
     * @param string $target_type Type of entity (student, teacher, transaction, etc)
     * @param string|int $target_id ID of the affected record
     * @param array $metadata Additional context (optional)
     * @return bool Success
     */
    public function log(string $action, string $target_type, $target_id, array $metadata = []): bool
    {
        $this->ensureTable();

        // Get current user and school from session
        $user_id = 0;
        $school_id = 0;

        if (isset($this->ci->session) && method_exists($this->ci->session, 'userdata')) {
            $user_id = (int)$this->ci->session->userdata('user_id') ?: 0;
            $school_id = (int)$this->ci->session->userdata('school_id') ?: 0;
        }

        // Fallback for school_id: use tenant constant if available (never call load->database with an undefined group, which triggers CI3 show_error)
        if ($school_id === 0 && defined('NOS_TENANT_ID')) {
            $school_id = (int)NOS_TENANT_ID;
        }

        // Get IP address
        $ip_address = null;
        if (isset($this->ci->input) && method_exists($this->ci->input, 'ip_address')) {
            $ip_address = $this->ci->input->ip_address();
        } elseif (isset($_SERVER['REMOTE_ADDR'])) {
            $ip_address = $_SERVER['REMOTE_ADDR'];
        }

        // Get user agent
        $user_agent = null;
        if (isset($this->ci->input) && method_exists($this->ci->input, 'user_agent')) {
            $user_agent = substr($this->ci->input->user_agent(), 0, 500);
        } elseif (isset($_SERVER['HTTP_USER_AGENT'])) {
            $user_agent = substr($_SERVER['HTTP_USER_AGENT'], 0, 500);
        }

        $schema = $this->detectSchema();

        // Prepare data matching actual table schema
        $data = [
            'user_id' => $user_id,
            'school_id' => $school_id,
            'action' => substr($action, 0, 50),
            'target_type' => substr($target_type, 0, 60),
            'target_id' => (string)$target_id,
            $schema['meta_col'] => empty($metadata) ? null : json_encode($metadata, JSON_UNESCAPED_UNICODE),
            'ip_address' => $ip_address,
            'user_agent' => $user_agent ? substr($user_agent, 0, 255) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ];
        if ($schema['has_username'] && isset($this->ci->session) && method_exists($this->ci->session, 'userdata')) {
            $uname = (string)($this->ci->session->userdata('identity') ?: $this->ci->session->userdata('username') ?: '');
            $data['username'] = $uname !== '' ? substr($uname, 0, 100) : null;
        }
        if ($schema['has_log_type']) {
            $data['log_type'] = strpos($action, 'denied') !== false ? 'security' : 'data_change';
        }

        // Insert log
        try {
            $this->ci->db->insert('audit_logs', $data);
            return $this->ci->db->affected_rows() > 0;
        } catch (\Throwable $e) {
            // Log error but don't throw (audit failure shouldn't break business logic)
            log_message('error', 'Audit_logger: Failed to log action: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Log with before/after values
     * 
     * @param string $action Action type
     * @param string $target_type Type of entity
     * @param string|int $target_id ID of the affected record
     * @param array $before Before values
     * @param array $after After values
     * @return bool Success
     */
    public function logChange(string $action, string $target_type, $target_id, array $before, array $after): bool
    {
        return $this->log($action, $target_type, $target_id, [
            'before' => $before,
            'after' => $after
        ]);
    }

    /**
     * Query audit logs
     * 
     * @param array $filters Filters (user_id, school_id, action, target_type, etc)
     * @param int $limit Limit results (default: 100, max: 1000)
     * @param int $offset Offset for pagination
     * @return array Results
     */
    public function query(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $schema = $this->detectSchema();
        $idCol = $schema['id_col'];
        $metaCol = $schema['meta_col'];

        $this->ci->db->select("{$idCol} AS id, user_id, school_id, action, target_type, target_id, {$metaCol} AS metadata_json, ip_address, created_at");
        $this->ci->db->from('audit_logs');

        // Apply filters
        if (!empty($filters['user_id'])) {
            $this->ci->db->where('user_id', (int)$filters['user_id']);
        }
        if (!empty($filters['school_id'])) {
            $this->ci->db->where('school_id', (int)$filters['school_id']);
        }
        if (!empty($filters['action'])) {
            $this->ci->db->where('action', $filters['action']);
        }
        if (!empty($filters['target_type'])) {
            $this->ci->db->where('target_type', $filters['target_type']);
        }
        if (!empty($filters['target_id'])) {
            $this->ci->db->where('target_id', (string)$filters['target_id']);
        }
        if (!empty($filters['date_from'])) {
            $this->ci->db->where('created_at >=', $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $this->ci->db->where('created_at <=', $filters['date_to']);
        }

        // Order by newest first
        $this->ci->db->order_by('created_at', 'DESC');

        // Limit
        $limit = max(1, min(1000, $limit));
        $this->ci->db->limit($limit, $offset);

        $results = $this->ci->db->get()->result();

        // Decode JSON metadata
        foreach ($results as $row) {
            if (!empty($row->metadata_json)) {
                $row->metadata = json_decode($row->metadata_json, true);
                unset($row->metadata_json);
            } else {
                $row->metadata = null;
            }
        }

        return $results;
    }

    /**
     * Get audit trail for a specific record
     * 
     * @param string $target_type Type of entity
     * @param string|int $target_id ID of the record
     * @param int $limit Limit results
     * @return array Audit trail ordered by date
     */
    public function getTrail(string $target_type, $target_id, int $limit = 50): array
    {
        return $this->query([
            'target_type' => $target_type,
            'target_id' => (string)$target_id
        ], $limit);
    }

    /**
     * Delete old audit logs (data retention policy)
     * 
     * @param int $days Keep logs for this many days (default: 365)
     * @return int Number of deleted rows
     */
    public function cleanup(int $days = 365): int
    {
        $this->ensureTable();

        $cutoff_date = date('Y-m-d H:i:s', strtotime("-{$days} days"));

        $this->ci->db->where('created_at <', $cutoff_date);
        $this->ci->db->delete('audit_logs');

        $deleted = $this->ci->db->affected_rows();

        log_message('info', "Audit_logger: Cleaned up {$deleted} old audit logs (older than {$days} days)");

        return $deleted;
    }
}
