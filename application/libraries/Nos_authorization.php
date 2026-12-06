<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Nos_rbac_schema.php';

/**
 * Universal tenant-configurable RBAC engine.
 *
 * Works alongside Api_v1_policy: once nos_roles/nos_role_permissions/nos_user_assignments exist,
 * any user appointed to an active, in-window role receives the ticked permissions dynamically.
 * Platform compliance invariants (e.g. bk.delete, Admin TI zero-access to BK/TPPK) are never overridden.
 */
class Nos_authorization
{
    protected $ci;
    private $ready = null;
    private $permCache = [];

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    /* ---- Pure logic (unit-tested without DB) ---- */

    public static function isPlatformLocked(string $permissionKey): bool
    {
        return in_array($permissionKey, Nos_rbac_schema::PLATFORM_LOCKED, true);
    }

    public static function isEffective(array $a, string $now, int $idTp = 0): bool
    {
        if (($a['status'] ?? 'active') !== 'active') return false;
        $aTp = (int)($a['id_tp'] ?? 0);
        if ($aTp > 0 && $idTp > 0 && $aTp !== $idTp) return false;
        if (!empty($a['valid_from']) && strtotime((string)$a['valid_from']) > strtotime($now)) return false;
        if (!empty($a['valid_until']) && strtotime((string)$a['valid_until']) < strtotime($now)) return false;
        return true;
    }

    /**
     * @param array $assignments rows from nos_user_assignments
     * @param array $rolePerms   role_id => [permission_key]
     * @return string[]
     */
    public static function effectivePermissions(array $assignments, array $rolePerms, string $now, int $idTp = 0): array
    {
        $out = [];
        foreach ($assignments as $a) {
            if (!self::isEffective($a, $now, $idTp)) continue;
            foreach ($rolePerms[(int)$a['role_id']] ?? [] as $perm) {
                if (!self::isPlatformLocked($perm)) $out[$perm] = true;
            }
        }
        return array_keys($out);
    }

    /* ---- Runtime DB methods ---- */

    public function schemaReady(): bool
    {
        if ($this->ready === null) {
            try {
                $this->ready = true;
                foreach (Nos_rbac_schema::tables() as $t) {
                    if (!$this->ci->db->table_exists($t)) { $this->ready = false; break; }
                }
            } catch (\Throwable $e) {
                $this->ready = false;
            }
        }
        return $this->ready;
    }

    public function hasDynamicPermission(int $userId, string $module, string $ability, int $idTp = 0): bool
    {
        $key = $module . '.' . $ability;
        if (self::isPlatformLocked($key) || !$this->schemaReady()) return false;
        return in_array($key, $this->permissionsFor($userId, $idTp), true);
    }

    public function permissionsFor(int $userId, int $idTp = 0): array
    {
        $ck = $userId . ':' . $idTp;
        if (isset($this->permCache[$ck])) return $this->permCache[$ck];
        if (!$this->schemaReady()) return $this->permCache[$ck] = [];

        $rows = $this->ci->db->select('a.*')
            ->from('nos_user_assignments a')
            ->join('nos_roles r', 'r.id = a.role_id', 'inner')
            ->where('a.user_id', $userId)->where('a.status', 'active')->where('r.is_active', 1)
            ->get()->result_array();
        if (!$rows) return $this->permCache[$ck] = [];

        return $this->permCache[$ck] = self::effectivePermissions($rows, $this->rolePermissionMap(), date('Y-m-d H:i:s'), $idTp);
    }

    public function rolePermissionMap(): array
    {
        $map = [];
        foreach ($this->ci->db->get('nos_role_permissions')->result_array() as $r) {
            $map[(int)$r['role_id']][] = $r['permission_key'];
        }
        return $map;
    }

    public function listRoles(): array
    {
        $map = $this->rolePermissionMap();
        $roles = $this->ci->db->order_by('is_system', 'DESC')->order_by('name')->get('nos_roles')->result_array();
        foreach ($roles as &$r) $r['permissions'] = $map[(int)$r['id']] ?? [];
        return $roles;
    }

    public function listAssignments(): array
    {
        return $this->ci->db->select('a.*, r.code AS role_code, r.name AS role_name, u.username, u.first_name, u.last_name')
            ->from('nos_user_assignments a')
            ->join('nos_roles r', 'r.id = a.role_id', 'inner')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->order_by('a.id', 'DESC')->limit(200)->get()->result_array();
    }

    public function saveRole(int $actorId, ?int $roleId, string $code, string $name, string $description, array $permissions): array
    {
        $name = trim($name);
        if ($name === '') return ['ok' => false, 'http' => 422, 'code' => 'INVALID_NAME', 'message' => 'Nama peran wajib diisi.'];
        $permissions = array_values(array_unique(array_map('strval', $permissions)));
        $unknown = array_values(array_diff($permissions, array_keys(Nos_rbac_schema::CATALOG)));
        if ($unknown) return ['ok' => false, 'http' => 422, 'code' => 'UNKNOWN_PERMISSION', 'message' => 'Izin tidak dikenal: ' . implode(', ', $unknown)];

        $db = $this->ci->db;
        $db->trans_start();
        if ($roleId === null) {
            $code = strtolower(trim(preg_replace('/[^a-z0-9_]+/i', '_', $code ?: ('role_' . $name)), '_'));
            if ($code === '' || $db->get_where('nos_roles', ['code' => $code])->row()) {
                $db->trans_complete();
                return ['ok' => false, 'http' => 409, 'code' => 'ROLE_EXISTS', 'message' => 'Kode peran sudah digunakan.'];
            }
            $db->insert('nos_roles', ['code' => $code, 'name' => $name, 'description' => $description ?: null, 'is_system' => 0, 'is_active' => 1, 'created_by' => $actorId]);
            $roleId = (int)$db->insert_id();
        } else {
            if (!$db->get_where('nos_roles', ['id' => $roleId])->row()) {
                $db->trans_complete();
                return ['ok' => false, 'http' => 404, 'code' => 'ROLE_NOT_FOUND', 'message' => 'Peran tidak ditemukan.'];
            }
            $db->where('id', $roleId)->update('nos_roles', ['name' => $name, 'description' => $description ?: null]);
            $db->where('role_id', $roleId)->delete('nos_role_permissions');
        }
        foreach ($permissions as $p) {
            $db->insert('nos_role_permissions', ['role_id' => $roleId, 'permission_key' => $p]);
        }
        $db->trans_complete();
        if (!$db->trans_status()) return ['ok' => false, 'http' => 500, 'code' => 'DB_ERROR', 'message' => 'Gagal menyimpan peran.'];
        $this->permCache = [];
        $this->audit('nos_role_saved', 'nos_role', $roleId, ['actor' => $actorId, 'permissions' => $permissions]);
        return ['ok' => true, 'http' => 200, 'id' => $roleId];
    }

    public function assign(int $actorId, int $userId, int $roleId, int $idTp = 0, string $scopeType = 'global', ?int $scopeId = null, ?string $validFrom = null, ?string $validUntil = null): array
    {
        if ($userId <= 0 || $roleId <= 0) return ['ok' => false, 'http' => 422, 'code' => 'INVALID_INPUT', 'message' => 'Pengguna dan peran wajib dipilih.'];
        $validFrom = $validFrom ? date('Y-m-d H:i:s', strtotime($validFrom)) : null;
        $validUntil = $validUntil ? date('Y-m-d H:i:s', strtotime($validUntil)) : null;
        if ($validFrom && $validUntil && strtotime($validUntil) < strtotime($validFrom)) {
            return ['ok' => false, 'http' => 422, 'code' => 'INVALID_WINDOW', 'message' => 'Tanggal berakhir harus setelah tanggal mulai.'];
        }
        $db = $this->ci->db;
        if (!$db->get_where('nos_roles', ['id' => $roleId, 'is_active' => 1])->row()) {
            return ['ok' => false, 'http' => 404, 'code' => 'ROLE_NOT_FOUND', 'message' => 'Peran tidak ditemukan atau nonaktif.'];
        }
        if (!$db->get_where('users', ['id' => $userId, 'active' => 1])->row()) {
            return ['ok' => false, 'http' => 404, 'code' => 'USER_NOT_FOUND', 'message' => 'Pengguna tidak ditemukan atau nonaktif.'];
        }
        $db->insert('nos_user_assignments', [
            'user_id' => $userId, 'role_id' => $roleId, 'id_tp' => $idTp,
            'scope_type' => substr(trim($scopeType) ?: 'global', 0, 32), 'scope_id' => $scopeId,
            'valid_from' => $validFrom, 'valid_until' => $validUntil, 'status' => 'active', 'assigned_by' => $actorId,
        ]);
        $id = (int)$db->insert_id();
        $this->permCache = [];
        $this->audit('nos_role_assigned', 'nos_assignment', $id, ['user_id' => $userId, 'role_id' => $roleId, 'valid_until' => $validUntil]);
        return ['ok' => true, 'http' => 200, 'id' => $id];
    }

    public function revoke(int $actorId, int $assignmentId, string $reason): array
    {
        if (trim($reason) === '') return ['ok' => false, 'http' => 422, 'code' => 'REASON_REQUIRED', 'message' => 'Alasan pencabutan wajib diisi.'];
        $db = $this->ci->db;
        $row = $db->get_where('nos_user_assignments', ['id' => $assignmentId])->row();
        if (!$row) return ['ok' => false, 'http' => 404, 'code' => 'NOT_FOUND', 'message' => 'Penugasan tidak ditemukan.'];
        $db->where('id', $assignmentId)->update('nos_user_assignments', [
            'status' => 'revoked', 'revoked_by' => $actorId, 'revoked_at' => date('Y-m-d H:i:s'), 'revocation_reason' => substr(trim($reason), 0, 255),
        ]);
        $this->permCache = [];
        $this->audit('nos_role_revoked', 'nos_assignment', $assignmentId, ['user_id' => (int)$row->user_id, 'reason' => substr(trim($reason), 0, 255)]);
        return ['ok' => true, 'http' => 200];
    }

    private function audit(string $action, string $type, $id, array $meta): void
    {
        try {
            $this->ci->load->library('Audit_logger');
            $this->ci->audit_logger->log($action, $type, $id, $meta);
        } catch (\Throwable $e) {
            log_message('error', 'Nos_authorization audit failed: ' . $e->getMessage());
        }
    }
}
