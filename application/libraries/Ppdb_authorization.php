<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Ppdb_rbac_schema.php';

/**
 * PPDB dynamic authorization.
 *
 * Who may do what is data, not code: school admins tick permissions per role and appoint
 * users (any jabatan) to a committee role for a period / wave / date window.
 *
 * Until the RBAC tables exist in a tenant DB (scripts/migrate_ppdb_rbac.php), schemaReady() is false and
 * can() falls back to the legacy `kesiswaan.manage` policy, so nothing changes before migration.
 */
class Ppdb_authorization
{
    protected $ci;
    private $ready = null;

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    /* ------------------------------------------------------------------ *
     * Pure logic (no DB) - unit tested by tests/test_ppdb_authorization.php
     * ------------------------------------------------------------------ */

    /** Active assignment: status active, inside date window, and matching wave (NULL wave = all waves). */
    public static function isEffective(array $a, string $now, ?int $gelombangId = null): bool
    {
        if (($a['status'] ?? 'active') !== 'active') return false;
        if (!empty($a['valid_from']) && strtotime((string)$a['valid_from']) > strtotime($now)) return false;
        if (!empty($a['valid_until']) && strtotime((string)$a['valid_until']) < strtotime($now)) return false;
        $wave = $a['gelombang_id'] ?? null;
        if ($wave !== null && $wave !== '' && $gelombangId !== null && (int)$wave !== (int)$gelombangId) return false;
        if ($wave !== null && $wave !== '' && $gelombangId === null) return false; // wave-scoped grant never applies to unscoped checks
        return true;
    }

    /**
     * @param array $assignments rows with role_id, status, valid_from, valid_until, gelombang_id
     * @param array $rolePerms   role_id => [permission keys]
     * @return string[]
     */
    public static function effectivePermissions(array $assignments, array $rolePerms, string $now, ?int $gelombangId = null): array
    {
        $out = [];
        foreach ($assignments as $a) {
            if (!self::isEffective($a, $now, $gelombangId)) continue;
            foreach ($rolePerms[(int)$a['role_id']] ?? [] as $p) $out[$p] = true;
        }
        return array_keys($out);
    }

    /** Permissions that come from the account itself, so a tenant can never lock itself out. */
    public static function implicitPermissions(bool $isAdmin, bool $isKepsek): array
    {
        $p = [];
        if ($isAdmin || $isKepsek) $p[] = 'ppdb.committee.manage';
        if ($isAdmin) $p[] = 'ppdb.config.manage';
        return $p;
    }

    /** @return array<int, array{0:string,1:string}> conflicting pairs present in the permission set */
    public static function conflictsIn(array $permissions): array
    {
        $set = array_flip($permissions);
        $found = [];
        foreach (Ppdb_rbac_schema::CONFLICTS as $pair) {
            if (isset($set[$pair[0]], $set[$pair[1]])) $found[] = $pair;
        }
        return $found;
    }

    /** Same person performed both payment verification and selection approval for one applicant. */
    public static function needsDualApproval(?int $paymentVerifiedBy, ?int $selectionApprovedBy): bool
    {
        return $paymentVerifiedBy !== null && $selectionApprovedBy !== null && $paymentVerifiedBy === $selectionApprovedBy;
    }

    private static function ok(array $extra = []): array
    {
        return ['ok' => true, 'http' => 200] + $extra;
    }

    private static function fail(int $http, string $code, string $message, array $extra = []): array
    {
        return ['ok' => false, 'http' => $http, 'code' => $code, 'message' => $message] + $extra;
    }

    /* ------------------------------------------------------------------ *
     * Runtime checks
     * ------------------------------------------------------------------ */

    public function schemaReady(): bool
    {
        if ($this->ready === null) {
            try {
                $this->ready = true;
                foreach (Ppdb_rbac_schema::tables() as $t) {
                    if (!$this->ci->db->table_exists($t)) { $this->ready = false; break; }
                }
            } catch (\Throwable $e) {
                $this->ready = false;
            }
        }
        return $this->ready;
    }

    public function can($user, string $permission, int $idTp = 0, ?int $gelombangId = null): bool
    {
        if (!$user || (int)($user->active ?? 0) !== 1) return false;

        $policy = $this->policy();
        $ctx = $policy->forUser($user);
        if (empty($ctx['active'])) return false;

        if (!$this->schemaReady()) {
            // Legacy fallback (pre-migration): same rule as the P0 guard.
            if ($permission === 'ppdb.committee.manage') {
                return (bool)$ctx['is_admin'] || in_array(1, array_map('intval', $ctx['jabatan_ids'] ?? []), true);
            }
            return $policy->can('kesiswaan', 'manage', $user);
        }

        if (function_exists('saas_has_feature') && !saas_has_feature('kesiswaan')) return false;

        $isKepsek = in_array(1, array_map('intval', $ctx['jabatan_ids'] ?? []), true);
        if (in_array($permission, self::implicitPermissions((bool)$ctx['is_admin'], $isKepsek), true)) return true;

        return in_array($permission, $this->permissionsFor((int)$user->id, $idTp, $gelombangId), true);
    }

    /** Entry-level check (page access): true if the user holds the permission in ANY wave of the period. */
    public function canAnyWave($user, string $permission, int $idTp = 0): bool
    {
        if (!$this->schemaReady()) return $this->can($user, $permission, $idTp, null);
        if ($this->can($user, $permission, $idTp, null)) return true;
        if (!$user || (int)($user->active ?? 0) !== 1) return false;
        return in_array($permission, $this->permissionsForAnyWave((int)$user->id, $idTp), true);
    }

    /** Effective permission keys of a user (assignments only, without implicit account permissions). */
    public function permissionsFor(int $userId, int $idTp, ?int $gelombangId = null): array
    {
        if (!$this->schemaReady()) return [];
        $rows = $this->ci->db->get_where('ppdb_committee_assignments', ['user_id' => $userId, 'id_tp' => $idTp, 'status' => 'active'])->result_array();
        if (!$rows) return [];
        return self::effectivePermissions($rows, $this->rolePermissionMap(), date('Y-m-d H:i:s'), $gelombangId);
    }

    /** Permissions to expose to the frontend (assignments + implicit). */
    public function allPermissionsFor($user, int $idTp): array
    {
        $ctx = $this->policy()->forUser($user);
        $isKepsek = in_array(1, array_map('intval', $ctx['jabatan_ids'] ?? []), true);
        $perms = self::implicitPermissions((bool)($ctx['is_admin'] ?? false), $isKepsek);
        return array_values(array_unique(array_merge($perms, $this->permissionsFor((int)$user->id, $idTp, null), $this->permissionsForAnyWave((int)$user->id, $idTp))));
    }

    private function permissionsForAnyWave(int $userId, int $idTp): array
    {
        if (!$this->schemaReady()) return [];
        $rows = $this->ci->db->get_where('ppdb_committee_assignments', ['user_id' => $userId, 'id_tp' => $idTp, 'status' => 'active'])->result_array();
        $map = $this->rolePermissionMap();
        $out = [];
        foreach ($rows as $a) {
            if (self::isEffective(['gelombang_id' => null] + $a, date('Y-m-d H:i:s'), null)) {
                foreach ($map[(int)$a['role_id']] ?? [] as $p) $out[$p] = true;
            }
        }
        return array_keys($out);
    }

    /* ------------------------------------------------------------------ *
     * Roles (checklist of permissions)
     * ------------------------------------------------------------------ */

    public function rolePermissionMap(): array
    {
        $map = [];
        foreach ($this->ci->db->get('ppdb_role_permissions')->result_array() as $r) {
            $map[(int)$r['role_id']][] = $r['permission_key'];
        }
        return $map;
    }

    public function listRoles(): array
    {
        $map = $this->rolePermissionMap();
        $roles = $this->ci->db->order_by('is_system', 'DESC')->order_by('name')->get('ppdb_roles')->result_array();
        foreach ($roles as &$r) {
            $r['permissions'] = $map[(int)$r['id']] ?? [];
        }
        return $roles;
    }

    /**
     * Create or update a role and its permission checklist.
     * @param int|null $roleId null = create custom role
     */
    public function saveRole(int $actorId, ?int $roleId, string $code, string $name, string $description, array $permissions, string $overrideReason = ''): array
    {
        $name = trim($name);
        if ($name === '') return self::fail(422, 'INVALID_NAME', 'Nama peran wajib diisi.');
        $permissions = array_values(array_unique(array_map('strval', $permissions)));
        $unknown = array_values(array_diff($permissions, array_keys(Ppdb_rbac_schema::CATALOG)));
        if ($unknown) return self::fail(422, 'UNKNOWN_PERMISSION', 'Izin tidak dikenal: ' . implode(', ', $unknown));

        $conflicts = self::conflictsIn($permissions);
        if ($conflicts && trim($overrideReason) === '') {
            return self::fail(409, 'SOD_INCOMPATIBLE_PERMISSIONS', 'Peran ini menggabungkan izin yang sebaiknya dipisah. Isi alasan override jika memang disengaja.', ['conflicts' => $conflicts]);
        }

        $db = $this->ci->db;
        $db->trans_start();
        if ($roleId === null) {
            $code = strtolower(trim(preg_replace('/[^a-z0-9_]+/i', '_', $code ?: ('ppdb_' . $name)), '_'));
            if ($code === '' || $db->get_where('ppdb_roles', ['code' => $code])->row()) {
                $db->trans_complete();
                return self::fail(409, 'ROLE_EXISTS', 'Kode peran sudah dipakai.');
            }
            $db->insert('ppdb_roles', ['code' => $code, 'name' => $name, 'description' => $description ?: null, 'is_system' => 0, 'is_active' => 1, 'created_by' => $actorId]);
            $roleId = (int)$db->insert_id();
            $before = [];
        } else {
            $role = $db->get_where('ppdb_roles', ['id' => $roleId])->row();
            if (!$role) { $db->trans_complete(); return self::fail(404, 'ROLE_NOT_FOUND', 'Peran tidak ditemukan.'); }
            $before = $this->rolePermissionMap()[$roleId] ?? [];
            $db->where('id', $roleId)->update('ppdb_roles', ['name' => $name, 'description' => $description ?: null]);
            $db->where('role_id', $roleId)->delete('ppdb_role_permissions');
        }
        foreach ($permissions as $p) {
            $db->insert('ppdb_role_permissions', ['role_id' => $roleId, 'permission_key' => $p]);
        }
        $db->trans_complete();
        if (!$db->trans_status()) return self::fail(500, 'DB_ERROR', 'Peran gagal disimpan.');

        $this->audit('ppdb_role_saved', 'ppdb_role', $roleId, ['before' => $before, 'after' => $permissions, 'override_reason' => $overrideReason ?: null, 'conflicts' => $conflicts]);
        return self::ok(['id' => $roleId]);
    }

    public function setRoleActive(int $actorId, int $roleId, bool $active): array
    {
        $this->ci->db->where('id', $roleId)->update('ppdb_roles', ['is_active' => $active ? 1 : 0]);
        $this->audit($active ? 'ppdb_role_enabled' : 'ppdb_role_disabled', 'ppdb_role', $roleId, ['by' => $actorId]);
        return self::ok();
    }

    /* ------------------------------------------------------------------ *
     * Committee assignments (temporary appointments)
     * ------------------------------------------------------------------ */

    public function listAssignments(int $idTp): array
    {
        return $this->ci->db->select('a.*, r.code AS role_code, r.name AS role_name, u.username, u.first_name, u.last_name')
            ->from('ppdb_committee_assignments a')
            ->join('ppdb_roles r', 'r.id = a.role_id', 'inner')
            ->join('users u', 'u.id = a.user_id', 'left')
            ->where('a.id_tp', $idTp)->order_by('a.id', 'DESC')->get()->result_array();
    }

    public function assign(int $actorId, int $targetUserId, int $roleId, int $idTp, ?int $gelombangId, ?string $validFrom, ?string $validUntil, string $overrideReason = ''): array
    {
        if ($targetUserId <= 0 || $roleId <= 0 || $idTp <= 0) return self::fail(422, 'INVALID_INPUT', 'Pengguna, peran, dan periode wajib diisi.');
        if ($targetUserId === $actorId) {
            return self::fail(403, 'SOD_SELF_ASSIGNMENT', 'Tidak boleh menugaskan diri sendiri. Minta pimpinan atau admin lain.');
        }
        $validFrom = $validFrom ? date('Y-m-d H:i:s', strtotime($validFrom)) : null;
        $validUntil = $validUntil ? date('Y-m-d H:i:s', strtotime($validUntil)) : null;
        if ($validFrom && $validUntil && strtotime($validUntil) < strtotime($validFrom)) {
            return self::fail(422, 'INVALID_WINDOW', 'Tanggal berakhir harus setelah tanggal mulai.');
        }

        $db = $this->ci->db;
        $role = $db->get_where('ppdb_roles', ['id' => $roleId, 'is_active' => 1])->row();
        if (!$role) return self::fail(404, 'ROLE_NOT_FOUND', 'Peran tidak ditemukan atau nonaktif.');
        $target = $db->get_where('users', ['id' => $targetUserId, 'active' => 1])->row();
        if (!$target) return self::fail(404, 'USER_NOT_FOUND', 'Pengguna tidak ditemukan atau nonaktif.');
        if ($gelombangId !== null && !$db->get_where('ppdb_gelombang', ['id' => $gelombangId])->row()) {
            return self::fail(404, 'WAVE_NOT_FOUND', 'Gelombang tidak ditemukan.');
        }

        $map = $this->rolePermissionMap();
        $existing = $db->get_where('ppdb_committee_assignments', ['user_id' => $targetUserId, 'id_tp' => $idTp, 'status' => 'active'])->result_array();
        foreach ($existing as $e) {
            if ((int)$e['role_id'] === $roleId && (string)($e['gelombang_id'] ?? '') === (string)($gelombangId ?? '') && self::isEffective(['gelombang_id' => $e['gelombang_id']] + $e, date('Y-m-d H:i:s'), $e['gelombang_id'] !== null ? (int)$e['gelombang_id'] : null)) {
                return self::fail(409, 'ALREADY_ASSIGNED', 'Pengguna sudah memegang peran ini pada lingkup yang sama.');
            }
        }
        // Union of permissions that could be active together (overlapping scope: same wave or either side covers all waves).
        $combined = $map[$roleId] ?? [];
        foreach ($existing as $e) {
            $overlap = $e['gelombang_id'] === null || $gelombangId === null || (int)$e['gelombang_id'] === (int)$gelombangId;
            if ($overlap) $combined = array_merge($combined, $map[(int)$e['role_id']] ?? []);
        }
        $conflicts = self::conflictsIn(array_unique($combined));
        if ($conflicts && trim($overrideReason) === '') {
            return self::fail(409, 'SOD_INCOMPATIBLE_ROLE', 'Kombinasi peran ini menumpuk tugas yang sebaiknya dipisah. Isi alasan override jika memang tidak ada orang lain.', ['conflicts' => $conflicts]);
        }

        $db->insert('ppdb_committee_assignments', [
            'user_id' => $targetUserId, 'role_id' => $roleId, 'id_tp' => $idTp, 'gelombang_id' => $gelombangId,
            'valid_from' => $validFrom, 'valid_until' => $validUntil, 'status' => 'active', 'assigned_by' => $actorId,
        ]);
        $id = (int)$db->insert_id();
        $this->audit('ppdb_role_assigned', 'ppdb_assignment', $id, [
            'user_id' => $targetUserId, 'role_code' => $role->code, 'id_tp' => $idTp, 'gelombang_id' => $gelombangId,
            'valid_from' => $validFrom, 'valid_until' => $validUntil, 'override_reason' => $overrideReason ?: null, 'conflicts' => $conflicts,
        ]);
        return self::ok(['id' => $id]);
    }

    public function revoke(int $actorId, int $assignmentId, string $reason): array
    {
        if (trim($reason) === '') return self::fail(422, 'REASON_REQUIRED', 'Alasan pencabutan wajib diisi.');
        $db = $this->ci->db;
        $row = $db->get_where('ppdb_committee_assignments', ['id' => $assignmentId])->row();
        if (!$row) return self::fail(404, 'NOT_FOUND', 'Penugasan tidak ditemukan.');
        if ($row->status === 'revoked') return self::fail(409, 'ALREADY_REVOKED', 'Penugasan sudah dicabut.');
        $db->where('id', $assignmentId)->update('ppdb_committee_assignments', [
            'status' => 'revoked', 'revoked_by' => $actorId, 'revoked_at' => date('Y-m-d H:i:s'), 'revocation_reason' => substr(trim($reason), 0, 255),
        ]);
        $this->audit('ppdb_role_revoked', 'ppdb_assignment', $assignmentId, ['user_id' => (int)$row->user_id, 'reason' => substr(trim($reason), 0, 255)]);
        return self::ok();
    }

    /* ------------------------------------------------------------------ *
     * Applicant-level dual approval (only when one person did payment + selection)
     * ------------------------------------------------------------------ */

    public function lastActor(string $action, int $pesertaId): ?int
    {
        try {
            $idCol = $this->ci->db->field_exists('id_log', 'audit_logs') ? 'id_log' : 'id';
            $row = $this->ci->db->select('user_id')->from('audit_logs')
                ->where('action', $action)->where('target_type', 'ppdb_peserta')->where('target_id', (string)$pesertaId)
                ->order_by($idCol, 'DESC')->limit(1)->get()->row();
            return $row && (int)$row->user_id > 0 ? (int)$row->user_id : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function matriculationNeedsApproval(int $pesertaId): bool
    {
        return self::needsDualApproval($this->lastActor('ppdb_payment_verify', $pesertaId), $this->lastActor('ppdb_selection_approve', $pesertaId));
    }

    public function hasApprovedDualApproval(int $pesertaId, int $executorId): bool
    {
        $row = $this->ci->db->get_where('ppdb_approval_requests', ['peserta_id' => $pesertaId, 'action_type' => 'matriculation_dual_approve', 'status' => 'approved'])->row();
        return $row && (int)$row->decided_by !== (int)$row->requested_by && (int)$row->requested_by === $executorId;
    }

    public function consumeDualApproval(int $pesertaId): void
    {
        $this->ci->db->where(['peserta_id' => $pesertaId, 'action_type' => 'matriculation_dual_approve', 'status' => 'approved'])->update('ppdb_approval_requests', ['status' => 'consumed']);
    }

    public function requestApproval(int $actorId, int $pesertaId, int $idTp, int $gelombangId, string $note): array
    {
        $db = $this->ci->db;
        if ($db->get_where('ppdb_approval_requests', ['peserta_id' => $pesertaId, 'action_type' => 'matriculation_dual_approve', 'status' => 'pending'])->row()) {
            return self::fail(409, 'ALREADY_PENDING', 'Permintaan persetujuan sudah menunggu keputusan.');
        }
        $db->insert('ppdb_approval_requests', [
            'action_type' => 'matriculation_dual_approve', 'peserta_id' => $pesertaId, 'id_tp' => $idTp, 'gelombang_id' => $gelombangId,
            'conflict_reason' => 'same_user_payment_and_selection', 'requested_by' => $actorId, 'payload_json' => json_encode(['note' => $note], JSON_UNESCAPED_UNICODE),
        ]);
        $id = (int)$db->insert_id();
        $this->audit('ppdb_approval_requested', 'ppdb_peserta', $pesertaId, ['request_id' => $id, 'maker_user_id' => $actorId]);
        return self::ok(['id' => $id]);
    }

    public function decideApproval(int $actorId, int $requestId, bool $approve, string $note): array
    {
        $db = $this->ci->db;
        $req = $db->get_where('ppdb_approval_requests', ['id' => $requestId])->row();
        if (!$req) return self::fail(404, 'NOT_FOUND', 'Permintaan tidak ditemukan.');
        if ($req->status !== 'pending') return self::fail(409, 'FINAL_STATE', 'Permintaan sudah diputuskan.');
        if ((int)$req->requested_by === $actorId) return self::fail(403, 'SOD_SELF_APPROVAL', 'Pemohon tidak boleh menyetujui permintaannya sendiri.');
        if (!$approve && trim($note) === '') return self::fail(422, 'REASON_REQUIRED', 'Alasan penolakan wajib diisi.');
        $db->where('id', $requestId)->update('ppdb_approval_requests', [
            'status' => $approve ? 'approved' : 'rejected', 'decided_by' => $actorId, 'decided_at' => date('Y-m-d H:i:s'), 'decision_note' => substr(trim($note), 0, 255),
        ]);
        $this->audit($approve ? 'ppdb_approval_granted' : 'ppdb_approval_rejected', 'ppdb_peserta', (int)$req->peserta_id, [
            'request_id' => $requestId, 'maker_user_id' => (int)$req->requested_by, 'checker_user_id' => $actorId,
        ]);
        return self::ok();
    }

    /* ------------------------------------------------------------------ */

    public function audit(string $action, string $targetType, $targetId, array $meta = []): void
    {
        try {
            $this->ci->load->library('Audit_logger');
            $this->ci->audit_logger->log($action, $targetType, $targetId, $meta);
        } catch (\Throwable $e) {
            log_message('error', 'Ppdb_authorization audit failed: ' . $e->getMessage());
        }
    }

    private function policy()
    {
        if (!isset($this->ci->api_policy)) {
            $this->ci->load->library('Api_v1_policy', null, 'api_policy');
        }
        return $this->ci->api_policy;
    }
}
