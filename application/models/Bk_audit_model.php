<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Insert-only BK audit writer. Counseling content is deliberately not accepted.
 */
class Bk_audit_model extends CI_Model
{
    public function record(string $action, ?int $recordId, string $source, array $context = [], array $metadata = []): int
    {
        if (!$this->isReady()) return 0;
        if (!in_array($action, ['create', 'update', 'delete', 'write_denied', 'delete_denied'], true)) return 0;
        if (!in_array($source, ['api_v1', 'legacy'], true)) return 0;

        $user = $this->ion_auth->logged_in() ? $this->ion_auth->user()->row() : null;
        $groups = [];
        if ($user) {
            $rows = $this->ion_auth->get_users_groups((int)$user->id)->result();
            $groups = array_map(static function ($row) {
                return (string)$row->name;
            }, is_array($rows) ? $rows : []);
        }

        $safeContext = [];
        foreach (['reason_code', 'http_status', 'route', 'method', 'jabatan_id'] as $key) {
            if (array_key_exists($key, $context)) {
                $value = $context[$key];
                if (is_scalar($value)) $safeContext[$key] = is_bool($value) ? $value : (string)$value;
            }
        }

        $safeMetadata = [];
        if (isset($metadata['changed_fields']) && is_array($metadata['changed_fields'])) {
            $allowedFields = [
                'id_siswa', 'id_guru_bk', 'tanggal_konseling', 'jenis_layanan', 'topik_bahasan',
                'gejala_masalah', 'analisis_latar_belakang', 'tindakan_solusi', 'rencana_tindak_lanjut',
                'status_kasus', 'tingkat_urgensi', 'is_rahasia',
            ];
            $safeMetadata['changed_fields'] = array_values(array_intersect($metadata['changed_fields'], $allowedFields));
        }
        foreach (['from_status', 'to_status'] as $key) {
            if (isset($metadata[$key]) && is_string($metadata[$key])) {
                $safeMetadata[$key] = substr($metadata[$key], 0, 40);
            }
        }
        foreach (['is_confidential', 'was_confidential'] as $key) {
            if (array_key_exists($key, $metadata) && is_bool($metadata[$key])) {
                $safeMetadata[$key] = $metadata[$key];
            }
        }

        $data = [
            'tenant_code' => defined('NOS_TENANT_CODE') ? (string)NOS_TENANT_CODE : 'default',
            'actor_user_id' => $user ? (int)$user->id : null,
            'actor_group' => $groups ? implode(',', $groups) : null,
            'action' => $action,
            'record_id' => $recordId !== null && $recordId > 0 ? (int)$recordId : null,
            'source' => $source,
            'context' => $safeContext ? json_encode($safeContext, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'metadata' => $safeMetadata ? json_encode($safeMetadata, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null,
            'ip_address' => substr((string)$this->input->ip_address(), 0, 45),
            'user_agent' => substr((string)$this->input->user_agent(), 0, 255),
        ];

        if (!$this->db->insert('bk_audit_log', $data)) return 0;
        return (int)$this->db->insert_id();
    }

    protected function isReady(): bool
    {
        if (!$this->db->table_exists('bk_audit_log')) return false;
        $row = $this->db->query("SELECT COUNT(*) AS total FROM information_schema.triggers
            WHERE trigger_schema = DATABASE() AND event_object_table = 'bk_audit_log'
            AND trigger_name IN ('bk_audit_log_no_update', 'bk_audit_log_no_delete')")->row();
        return (int)($row->total ?? 0) === 2;
    }
}
