<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Auth_service.php';
require_once __DIR__ . '/../libraries/Identity_sync_service.php';

/**
 * Api_v1_users — modular admin-only account management for /api/v1/users/*.
 */
class Api_v1_users extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;
    protected $allowedGroups = ['admin', 'guru', 'siswa', 'orangtua', 'kesiswaan', 'bk', 'bendahara'];

    public function __construct()
    {
        parent::__construct();
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Identity_sync_service', null, 'identity_sync');
        $this->load->library('Audit_logger', null, 'audit_logger');
        $this->load->model('Orangtua_model', 'orangtua');
        $this->load->model('Alumni_model', 'alumni');
    }

    protected function safeUser($row, array $roles = []): array
    {
        return [
            'id' => (int)$row->id,
            'username' => (string)($row->username ?? ''),
            'email' => (string)($row->email ?? ''),
            'nama' => trim(($row->first_name ?? '') . ' ' . ($row->last_name ?? '')) ?: (string)($row->username ?? ''),
            'first_name' => (string)($row->first_name ?? ''),
            'last_name' => (string)($row->last_name ?? ''),
            'phone' => (string)($row->phone ?? ''),
            'company' => (string)($row->company ?? ''),
            'active' => (int)($row->active ?? 0),
            'created_on' => !empty($row->created_on) ? date('Y-m-d H:i', (int)$row->created_on) : null,
            'last_login' => !empty($row->last_login) ? date('Y-m-d H:i', (int)$row->last_login) : null,
            'roles' => $roles,
        ];
    }

    protected function allGroups(): array
    {
        return $this->db->select('id, name, description')->order_by('id', 'ASC')->get('groups')->result();
    }

    protected function resolveGroupIds(array $in): array
    {
        $ids = $in['group_ids'] ?? null;
        if (!is_array($ids)) $ids = [$in['group_id'] ?? 0];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static function ($id) { return $id > 0; })));
        if (!$ids) $this->sendError(422, 'VALIDATION_ERROR', 'Pilih minimal satu role/group.', ['group_ids' => ['Role wajib dipilih.']]);
        $rows = $this->db->where_in('id', $ids)->get('groups')->result();
        if (count($rows) !== count($ids)) $this->sendError(422, 'VALIDATION_ERROR', 'Role/group tidak valid.', ['group_ids' => ['Role tidak ditemukan.']]);
        foreach ($rows as $row) {
            if (!in_array($row->name, $this->allowedGroups, true)) {
                $this->sendError(422, 'VALIDATION_ERROR', 'Role/group tidak diizinkan.', ['group_ids' => ['Role tidak diizinkan.']]);
            }
        }
        return $ids;
    }

    protected function assertNoAdminBkSodConflict(array $groupIds): void
    {
        if (!$groupIds) return;
        $rows = $this->db->select('name')->where_in('id', $groupIds)->get('groups')->result();
        $names = array_map(static function ($row) { return strtolower((string)$row->name); }, is_array($rows) ? $rows : []);
        $hasAdmin = in_array('admin', $names, true);
        $hasConfidential = in_array('bk', $names, true) || in_array('tppk', $names, true) || in_array('tim_tppk', $names, true);
        if ($hasAdmin && $hasConfidential) {
            $this->sendError(
                403,
                'SOD_VIOLATION',
                'Role admin TI tidak dapat digabungkan dengan role BK/TPPK (Pemisahan Tugas UU PDP & Permendikdasmen 6/2026).',
                ['group_ids' => ['Role admin tidak boleh digabung dengan role BK/TPPK.']]
            );
        }
    }

    protected function rolesForUsers(array $userIds): array
    {
        $roles = [];
        if (!$userIds) return $roles;
        $rows = $this->db->select('ug.user_id, g.id AS group_id, g.name, g.description')
            ->from('users_groups ug')->join('groups g', 'g.id = ug.group_id', 'inner')
            ->where_in('ug.user_id', $userIds)->order_by('g.id', 'ASC')->get()->result();
        foreach ($rows as $row) {
            $roles[(int)$row->user_id][] = ['id' => (int)$row->group_id, 'name' => $row->name, 'description' => $row->description];
        }
        return $roles;
    }

    protected function profileMetadata(array $users): array
    {
        $userIds = array_map(static function ($row) { return (int)$row->id; }, $users);
        $usernames = array_values(array_filter(array_map(static function ($row) { return (string)($row->username ?? ''); }, $users)));
        $phones = array_values(array_filter(array_map(static function ($row) { return (string)($row->phone ?? ''); }, $users)));
        $metadata = [];
        foreach ($userIds as $id) $metadata[$id] = ['guru' => null, 'siswa' => null, 'parent' => null, 'alumni' => null];

        if ($this->db->table_exists('master_guru')) {
            $this->db->group_start()->where_in('mg.id_user', $userIds);
            if ($usernames) $this->db->or_where_in('mg.username', $usernames);
            $this->db->group_end();
            $rows = $this->db->select('mg.id_guru, mg.id_user, mg.username, mg.nama_guru, mg.status_aktif')
                ->from('master_guru mg')->get()->result();
            foreach ($rows as $row) {
                foreach ($users as $user) {
                    if ((int)$row->id_user === (int)$user->id || ($row->username !== null && $row->username === $user->username)) {
                        $metadata[(int)$user->id]['guru'] = ['id_guru' => (int)$row->id_guru, 'nama_guru' => $row->nama_guru, 'status_aktif' => $row->status_aktif];
                        break;
                    }
                }
            }
        }

        if ($this->db->table_exists('master_siswa')) {
            $hasSiswaIdUser = $this->identity_sync->hasColumn('master_siswa', 'id_user');
            if ($hasSiswaIdUser || $usernames) {
                $tp = $this->db->select('id_tp')->from('master_tp')->where('active', 1)->order_by('id_tp', 'DESC')->limit(1)->get()->row();
                $smt = $this->db->select('id_smt')->from('master_smt')->where('active', 1)->order_by('id_smt', 'DESC')->limit(1)->get()->row();
                $select = $hasSiswaIdUser
                    ? 'ms.id_siswa, ms.id_user, ms.username, ms.nama, ms.nis, ms.nisn, ks.id_kelas, mk.nama_kelas'
                    : 'ms.id_siswa, ms.username, ms.nama, ms.nis, ms.nisn, ks.id_kelas, mk.nama_kelas';
                $this->db->select($select)->from('master_siswa ms');
                $this->db->group_start();
                if ($hasSiswaIdUser) {
                    $this->db->where_in('ms.id_user', $userIds);
                    if ($usernames) $this->db->or_where_in('ms.username', $usernames);
                } else {
                    $this->db->where_in('ms.username', $usernames);
                }
                $this->db->group_end();
                $this->db->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . (int)($tp->id_tp ?? 0) . ' AND ks.id_smt = ' . (int)($smt->id_smt ?? 0), 'left')
                    ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
                $rows = $this->db->get()->result();
                foreach ($rows as $row) {
                    foreach ($users as $user) {
                        $matchedById = $hasSiswaIdUser && !empty($row->id_user) && (int)$row->id_user === (int)$user->id;
                        $matchedByUsername = $row->username !== null && $row->username === $user->username;
                        if ($matchedById || $matchedByUsername) {
                            $metadata[(int)$user->id]['siswa'] = ['id_siswa' => (int)$row->id_siswa, 'nama' => $row->nama, 'nis' => $row->nis, 'nisn' => $row->nisn, 'id_kelas' => $row->id_kelas ? (int)$row->id_kelas : null, 'nama_kelas' => $row->nama_kelas];
                            break;
                        }
                    }
                }
            }
        }

        if ($this->db->table_exists('parent_siswa')) {
            $rows = $this->db->select('ps.user_id, ps.id_siswa, ps.hubungan, ps.is_primary, ms.nama, ms.nis')
                ->from('parent_siswa ps')->join('master_siswa ms', 'ms.id_siswa = ps.id_siswa', 'inner')
                ->where_in('ps.user_id', $userIds)->order_by('ps.is_primary', 'DESC')->order_by('ms.nama', 'ASC')->get()->result();
            foreach ($rows as $row) {
                $uid = (int)$row->user_id;
                if (!isset($metadata[$uid]['parent'])) continue;
                if ($metadata[$uid]['parent'] === null) $metadata[$uid]['parent'] = ['children_count' => 0, 'children' => []];
                $metadata[$uid]['parent']['children_count']++;
                $metadata[$uid]['parent']['children'][] = ['id_siswa' => (int)$row->id_siswa, 'nama' => $row->nama, 'nis' => $row->nis, 'hubungan' => $row->hubungan, 'is_primary' => (int)$row->is_primary];
            }
        }

        if ($phones && $this->db->table_exists('alumni_profil')) {
            $variants = [];
            foreach ($phones as $phone) {
                $normalized = $this->orangtua->normalizePhone($phone);
                $variants[] = $phone;
                if ($normalized !== '') {
                    $variants[] = $normalized;
                    $variants[] = '62' . ltrim($normalized, '0');
                }
            }
            $rows = $this->db->select('id, nama_lengkap, no_hp, tahun_lulus, is_verified, is_active')
                ->where_in('no_hp', array_values(array_unique($variants)))->get('alumni_profil')->result();
            foreach ($rows as $row) {
                $normalizedAlumni = $this->orangtua->normalizePhone($row->no_hp);
                foreach ($users as $user) {
                    if ($normalizedAlumni !== '' && $normalizedAlumni === $this->orangtua->normalizePhone($user->phone)) {
                        $metadata[(int)$user->id]['alumni'] = ['id' => (int)$row->id, 'nama_lengkap' => $row->nama_lengkap, 'tahun_lulus' => $row->tahun_lulus, 'is_verified' => (int)$row->is_verified, 'is_active' => (int)$row->is_active];
                        break;
                    }
                }
            }
        }
        return $metadata;
    }

    public function overview()
    {
        if ($this->input->method() !== 'get') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        $this->requireAdmin();
        $pag = $this->paginationParams();
        $role = trim((string)$this->input->get('role', true));
        $status = trim((string)$this->input->get('status', true));
        $apply = function () use ($pag, $role, $status) {
            $this->db->from('users u');
            if ($role === 'guru_staff') {
                $this->db->where("EXISTS (SELECT 1 FROM users_groups ug JOIN groups g ON g.id = ug.group_id WHERE ug.user_id = u.id AND g.name IN ('guru','kesiswaan','bk','bendahara'))", null, false);
            } elseif (in_array($role, $this->allowedGroups, true)) {
                $this->db->where('EXISTS (SELECT 1 FROM users_groups ug JOIN groups g ON g.id = ug.group_id WHERE ug.user_id = u.id AND g.name = ' . $this->db->escape($role) . ')', null, false);
            }
            if ($status === 'active') $this->db->where('u.active', 1);
            elseif ($status === 'inactive') $this->db->where('u.active', 0);
            if ($pag['search'] !== '') {
                $this->db->group_start()->like('u.username', $pag['search'])->or_like('u.email', $pag['search'])
                    ->or_like('CONCAT(COALESCE(u.first_name, \'\'), \' \', COALESCE(u.last_name, \'\'))', $pag['search'])->group_end();
            }
        };
        $apply();
        $total = (int)$this->db->count_all_results();
        $apply();
        $rows = $this->db->select('u.id, u.username, u.email, u.first_name, u.last_name, u.company, u.phone, u.active, u.created_on, u.last_login')
            ->order_by('u.id', 'DESC')->limit($pag['per_page'], $pag['offset'])->get()->result();
        $userIds = array_map(static function ($row) { return (int)$row->id; }, $rows);
        $roles = $this->rolesForUsers($userIds);
        $profiles = $this->profileMetadata($rows);
        $items = [];
        foreach ($rows as $row) {
            $item = $this->safeUser($row, $roles[(int)$row->id] ?? []);
            $item['profiles'] = $profiles[(int)$row->id];
            $items[] = $item;
        }
        $roleCounts = [];
        foreach ($this->db->select('g.name, COUNT(DISTINCT ug.user_id) AS cnt')->from('users_groups ug')->join('groups g', 'g.id = ug.group_id', 'inner')->group_by('g.name')->get()->result() as $row) {
            $roleCounts[$row->name] = (int)$row->cnt;
        }
        $totalUsers = (int)$this->db->count_all('users');
        $activeUsers = (int)$this->db->where('active', 1)->count_all_results('users');
        $this->sendSuccess([
            'stats' => [
                'total_users' => $totalUsers, 'active_users' => $activeUsers, 'inactive_users' => $totalUsers - $activeUsers,
                'by_role' => [
                    'admin' => $roleCounts['admin'] ?? 0,
                    'guru_staff' => (int)($this->db->query("SELECT COUNT(DISTINCT ug.user_id) AS cnt FROM users_groups ug JOIN groups g ON g.id = ug.group_id WHERE g.name IN ('guru','kesiswaan','bk','bendahara')")->row()->cnt ?? 0),
                    'siswa' => $roleCounts['siswa'] ?? 0, 'orangtua' => $roleCounts['orangtua'] ?? 0,
                ],
                'alumni' => $this->alumni->getAlumniUserMetrics(),
            ],
            'groups' => $this->allGroups(), 'items' => $items,
        ], 'Data Manajemen Akun User berhasil dimuat.', [
            'page' => $pag['page'], 'per_page' => $pag['per_page'], 'total' => $total, 'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ]);
    }

    public function create()
    {
        $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput();
        $username = trim((string)($in['username'] ?? ''));
        $firstName = trim((string)($in['first_name'] ?? ''));
        $lastName = trim((string)($in['last_name'] ?? ''));
        $password = (string)($in['password'] ?? '');
        $email = trim((string)($in['email'] ?? ''));
        $phone = trim((string)($in['phone'] ?? ''));
        $groupIds = $this->resolveGroupIds($in);
        $this->assertNoAdminBkSodConflict($groupIds);
        if ($email === '') $email = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $username)) . '@nos.local';
        $errors = [];
        if (mb_strlen($username) < 3) $errors['username'] = ['Username minimal 3 karakter.'];
        elseif ($this->identity_sync->isUsernameTaken($username)) $errors['username'] = ['Username sudah digunakan.'];
        if (mb_strlen($firstName) < 2) $errors['first_name'] = ['Nama lengkap minimal 2 karakter.'];
        if (strlen($password) < 6) $errors['password'] = ['Password minimal 6 karakter.'];
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = ['Format email tidak valid.'];
        elseif ($this->db->where('email', $email)->count_all_results('users') > 0) $errors['email'] = ['Email sudah terdaftar.'];
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Data akun pengguna tidak valid.', $errors);
        $userId = $this->ion_auth->register($username, $password, $email, [
            'first_name' => $firstName, 'last_name' => $lastName, 'phone' => $phone,
            'company' => trim((string)($in['company'] ?? '')),
        ], $groupIds);
        if (!$userId) $this->sendError(422, 'REGISTER_FAILED', 'Gagal membuat akun pengguna.');
        $this->db->where('id', (int)$userId)->update('users', ['active' => 1]);
        $row = $this->db->select('id, username, email, first_name, last_name, company, phone, active, created_on, last_login')->get_where('users', ['id' => (int)$userId])->row();
        $this->audit_logger->log('iam.user_created', 'user', (int)$userId, ['username' => $username, 'groups' => $groupIds]);
        $this->sendSuccess($this->safeUser($row, $this->rolesForUsers([(int)$userId])[(int)$userId] ?? []), 'Akun pengguna baru berhasil dibuat.', [], 201);
    }

    public function update()
    {
        $current = $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $row = $id > 0 ? $this->db->select('id, username, email, first_name, last_name, company, phone, active, created_on, last_login')->get_where('users', ['id' => $id])->row() : null;
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Akun pengguna tidak ditemukan.');
        $groupIds = $this->resolveGroupIds($in);
        $this->assertNoAdminBkSodConflict($groupIds);
        if ((int)$current->id === $id) {
            $adminGroupId = (int)$this->db->select('id')->get_where('groups', ['name' => 'admin'])->row()->id;
            if (!in_array($adminGroupId, $groupIds, true)) $this->sendError(422, 'VALIDATION_ERROR', 'Anda tidak dapat melepas role admin dari akun sendiri.');
        }
        $username = array_key_exists('username', $in) && trim((string)$in['username']) !== ''
            ? trim((string)$in['username'])
            : (string)$row->username;
        $firstName = trim((string)($in['first_name'] ?? $row->first_name));
        $lastName = trim((string)($in['last_name'] ?? $row->last_name));
        $email = trim((string)($in['email'] ?? $row->email));
        if ($email === '') $email = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $username)) . '@nos.local';
        if (mb_strlen($username) < 3) $this->sendError(422, 'VALIDATION_ERROR', 'Username minimal 3 karakter.');
        if ($username !== (string)$row->username && $this->identity_sync->isUsernameTaken($username, ['user_id' => $id])) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Username sudah digunakan.', ['username' => ['Username sudah digunakan.']]);
        }
        if (mb_strlen($firstName) < 2) $this->sendError(422, 'VALIDATION_ERROR', 'Nama lengkap minimal 2 karakter.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $this->sendError(422, 'VALIDATION_ERROR', 'Format email tidak valid.');
        if ($this->db->where('email', $email)->where('id !=', $id)->count_all_results('users') > 0) $this->sendError(422, 'VALIDATION_ERROR', 'Email sudah terdaftar.');
        $this->db->trans_begin();
        $this->db->where('id', $id)->update('users', [
            'username' => $username,
            'first_name' => $firstName, 'last_name' => $lastName, 'email' => $email,
            'phone' => trim((string)($in['phone'] ?? $row->phone)), 'company' => trim((string)($in['company'] ?? $row->company)),
        ]);
        $this->db->where('user_id', $id)->delete('users_groups');
        $this->db->insert_batch('users_groups', array_map(static function ($groupId) use ($id) { return ['user_id' => $id, 'group_id' => $groupId]; }, $groupIds));
        $this->identity_sync->syncAfterUserUpdate($id, (string)$row->username);
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); $this->sendError(500, 'UPDATE_FAILED', 'Akun gagal diperbarui.'); }
        $this->db->trans_commit();
        $fresh = $this->db->select('id, username, email, first_name, last_name, company, phone, active, created_on, last_login')->get_where('users', ['id' => $id])->row();
        $this->audit_logger->log('iam.user_updated', 'user', $id, ['username' => $username, 'groups' => $groupIds]);
        $this->sendSuccess($this->safeUser($fresh, $this->rolesForUsers([$id])[$id] ?? []), 'Akun pengguna berhasil diperbarui.');
    }

    public function toggleActive()
    {
        $current = $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0 || !$this->db->select('id')->get_where('users', ['id' => $id])->row()) $this->sendError(404, 'NOT_FOUND', 'Akun pengguna tidak ditemukan.');
        $active = !empty($in['active']) ? 1 : 0;
        if ((int)$current->id === $id && $active === 0) $this->sendError(422, 'VALIDATION_ERROR', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        $this->db->trans_begin();
        $this->db->where('id', $id)->update('users', ['active' => $active]);
        $this->identity_sync->syncAfterUserToggleActive($id, $active);
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); $this->sendError(500, 'UPDATE_FAILED', 'Status akun gagal diperbarui.'); }
        $this->db->trans_commit();
        $this->sendSuccess(['id' => $id, 'active' => $active], $active ? 'Akun pengguna diaktifkan.' : 'Akun pengguna dinonaktifkan.');
    }

    protected function temporaryPassword(): string
    {
        $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '!@#$%*?'];
        $all = implode('', $sets);
        $chars = [];
        foreach ($sets as $set) $chars[] = $set[random_int(0, strlen($set) - 1)];
        while (count($chars) < 12) $chars[] = $all[random_int(0, strlen($all) - 1)];
        for ($i = count($chars) - 1; $i > 0; $i--) { $j = random_int(0, $i); [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]]; }
        return implode('', $chars);
    }

    public function resetPassword()
    {
        $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0 || !$this->db->select('id')->get_where('users', ['id' => $id])->row()) $this->sendError(404, 'NOT_FOUND', 'Akun pengguna tidak ditemukan.');
        $newPassword = (string)($in['new_password'] ?? '');
        $generated = empty($newPassword) && !empty($in['generate']);
        if ($generated) $newPassword = $this->temporaryPassword();
        if (strlen($newPassword) < 6) $this->sendError(422, 'VALIDATION_ERROR', 'Password baru minimal 6 karakter.', ['new_password' => ['Password baru minimal 6 karakter.']]);
        if (!$this->ion_auth->update($id, ['password' => $newPassword])) $this->sendError(500, 'UPDATE_FAILED', 'Gagal memperbarui password pengguna.');
        $this->load->library('Auth_service', null, 'auth_service');
        $this->auth_service->revokeUserSessionsOnPasswordChange($id, 'admin_reset');
        $this->sendSuccess(['id' => $id] + ($generated ? ['temporary_password' => $newPassword] : []), 'Password pengguna berhasil direset.');
    }

    public function delete()
    {
        $current = $this->requirePostPermission('users', 'manage');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0 || !$this->db->select('id')->get_where('users', ['id' => $id])->row()) $this->sendError(404, 'NOT_FOUND', 'Akun pengguna tidak ditemukan.');
        if ((int)$current->id === $id) $this->sendError(422, 'VALIDATION_ERROR', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        $this->db->trans_begin();
        $this->identity_sync->cleanupBeforeUserDelete($id);
        $deleted = $this->ion_auth->delete_user($id);
        if (!$deleted || $this->db->trans_status() === false) { $this->db->trans_rollback(); $this->sendError(500, 'DELETE_FAILED', 'Akun gagal dihapus.'); }
        $this->db->trans_commit();
        $this->sendSuccess(['id' => $id], 'Akun pengguna berhasil dihapus.');
    }

    protected function activePeriod(): array
    {
        $tp = $this->db->select('id_tp')->from('master_tp')->where('active', 1)->order_by('id_tp', 'DESC')->limit(1)->get()->row();
        $smt = $this->db->select('id_smt')->from('master_smt')->where('active', 1)->order_by('id_smt', 'DESC')->limit(1)->get()->row();
        return ['id_tp' => (int)($tp->id_tp ?? 0), 'id_smt' => (int)($smt->id_smt ?? 0)];
    }

    public function unlinked()
    {
        if ($this->input->method() !== 'get') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        $this->requireAdmin();
        $type = (string)$this->input->get('type', true);
        if (!in_array($type, ['guru', 'siswa'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Tipe data harus guru atau siswa.');
        $pag = $this->paginationParams();
        $search = $pag['search'];
        $idKelas = (int)$this->input->get('id_kelas');
        $period = $this->activePeriod();
        $apply = function () use ($type, $search, $idKelas, $period) {
            if ($type === 'guru') {
                $this->db->from('master_guru mg')->join('users u', 'u.id = mg.id_user', 'left')
                    ->where('u.id IS NULL', null, false)
                    ->where('NOT EXISTS (SELECT 1 FROM users ux WHERE ux.username = mg.username)', null, false);
                if ($search !== '') $this->db->group_start()->like('mg.nama_guru', $search)->or_like('mg.nip', $search)->or_like('mg.username', $search)->group_end();
            } else {
                $this->db->from('master_siswa ms');
                if ($this->identity_sync->hasColumn('master_siswa', 'id_user')) {
                    $this->db->join('users u', 'u.id = ms.id_user', 'left')
                        ->where('u.id IS NULL', null, false)
                        ->where('NOT EXISTS (SELECT 1 FROM users ux WHERE ux.username = ms.username)', null, false);
                } else {
                    $this->db->join('users u', 'u.username = ms.username', 'left')
                        ->where('u.id IS NULL', null, false);
                }
                $this->db->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . $period['id_tp'] . ' AND ks.id_smt = ' . $period['id_smt'], 'left')
                    ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
                if ($idKelas > 0) $this->db->where('ks.id_kelas', $idKelas);
                if ($search !== '') $this->db->group_start()->like('ms.nama', $search)->or_like('ms.nis', $search)->or_like('ms.nisn', $search)->or_like('ms.username', $search)->group_end();
            }
        };
        $apply();
        $total = (int)$this->db->count_all_results();
        $apply();
        if ($type === 'guru') {
            $rows = $this->db->select('mg.id_guru AS profile_id, mg.nama_guru AS nama, mg.username, mg.email, mg.no_hp, mg.status_aktif')
                ->order_by('mg.nama_guru', 'ASC')->limit($pag['per_page'], $pag['offset'])->get()->result();
        } else {
            $rows = $this->db->select('ms.id_siswa AS profile_id, ms.nama, ms.username, ms.email, ms.hp AS no_hp, ms.nis, ms.nisn, ks.id_kelas, mk.nama_kelas')
                ->order_by('ms.nama', 'ASC')->limit($pag['per_page'], $pag['offset'])->get()->result();
        }
        foreach ($rows as &$row) {
            $row->profile_id = (int)$row->profile_id;
            if ($type === 'siswa' && property_exists($row, 'id_kelas')) $row->id_kelas = $row->id_kelas !== null ? (int)$row->id_kelas : null;
        }
        unset($row);
        $classes = $type === 'siswa' ? $this->db->select('id_kelas, nama_kelas')->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->order_by('nama_kelas', 'ASC')->get('master_kelas')->result() : [];
        foreach ($classes as &$class) { $class->id_kelas = (int)$class->id_kelas; }
        unset($class);
        $this->sendSuccess(['type' => $type, 'items' => $rows, 'classes' => $classes], 'Data tanpa akun berhasil dimuat.', [
            'page' => $pag['page'], 'per_page' => $pag['per_page'], 'total' => $total, 'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ]);
    }

    public function studentOptions()
    {
        if ($this->input->method() !== 'get') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        $this->requireAdmin();
        $search = trim((string)$this->input->get('search', true));
        $limit = max(5, min(100, (int)$this->input->get('limit') ?: 50));
        $period = $this->activePeriod();
        $rows = $this->db->select('ms.id_siswa, ms.nama, ms.nis, ms.nisn, ks.id_kelas, mk.nama_kelas')->from('master_siswa ms')
            ->join('kelas_siswa ks', 'ks.id_siswa = ms.id_siswa AND ks.id_tp = ' . $period['id_tp'] . ' AND ks.id_smt = ' . $period['id_smt'], 'left')
            ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
        if ($search !== '') $this->db->group_start()->like('ms.nama', $search)->or_like('ms.nis', $search)->or_like('ms.nisn', $search)->group_end();
        $rows = $this->db->order_by('ms.nama', 'ASC')->limit($limit)->get()->result();
        foreach ($rows as &$row) { $row->id_siswa = (int)$row->id_siswa; $row->id_kelas = $row->id_kelas !== null ? (int)$row->id_kelas : null; }
        unset($row);
        $this->sendSuccess($rows, 'Pilihan siswa berhasil dimuat.');
    }

    protected function generateOne(string $type, int $profileId): array
    {
        if ($type === 'guru') return $this->identity_sync->generateTeacher($profileId);
        if ($type === 'siswa') return $this->identity_sync->generateStudent($profileId);
        return ['ok' => false, 'error' => 'Tipe akun tidak valid.'];
    }

    public function generateAccount()
    {
        $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput();
        $result = $this->generateOne((string)($in['type'] ?? ''), (int)($in['id'] ?? 0));
        if (empty($result['ok'])) $this->sendError(422, 'GENERATE_FAILED', $result['error']);
        $this->sendSuccess($result, 'Akun berhasil dibuat. Simpan password sementara dengan aman.', [], 201);
    }

    protected function unlinkedIds(string $type, int $limit): array
    {
        if ($type === 'guru') {
            $rows = $this->db->select('mg.id_guru AS id')->from('master_guru mg')->join('users u', 'u.id = mg.id_user', 'left')
                ->where('u.id IS NULL', null, false)->where('NOT EXISTS (SELECT 1 FROM users ux WHERE ux.username = mg.username)', null, false)
                ->order_by('mg.id_guru', 'ASC')->limit($limit)->get()->result();
        } else {
            $this->db->select('ms.id_siswa AS id')->from('master_siswa ms');
            if ($this->identity_sync->hasColumn('master_siswa', 'id_user')) {
                $this->db->join('users u', 'u.id = ms.id_user', 'left')
                    ->where('u.id IS NULL', null, false)
                    ->where('NOT EXISTS (SELECT 1 FROM users ux WHERE ux.username = ms.username)', null, false);
            } else {
                $this->db->join('users u', 'u.username = ms.username', 'left')
                    ->where('u.id IS NULL', null, false);
            }
            $rows = $this->db->order_by('ms.id_siswa', 'ASC')->limit($limit)->get()->result();
        }
        return array_map(static function ($row) { return (int)$row->id; }, $rows);
    }

    public function generateAccounts()
    {
        $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput();
        $type = (string)($in['type'] ?? '');
        if (!in_array($type, ['guru', 'siswa'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Tipe akun harus guru atau siswa.');
        $ids = is_array($in['ids'] ?? null) ? array_values(array_unique(array_filter(array_map('intval', $in['ids'])))) : $this->unlinkedIds($type, max(1, min(100, (int)($in['limit'] ?? 50))));
        if (count($ids) > 100) $this->sendError(422, 'VALIDATION_ERROR', 'Maksimal 100 akun per proses.');
        $created = []; $skipped = []; $failed = [];
        foreach ($ids as $id) {
            $result = $this->generateOne($type, (int)$id);
            if (!empty($result['ok'])) $created[] = $result;
            elseif (strpos((string)$result['error'], 'sudah memiliki akun') !== false) $skipped[] = ['id' => (int)$id, 'reason' => $result['error']];
            else $failed[] = ['id' => (int)$id, 'reason' => $result['error']];
        }
        $this->sendSuccess(['type' => $type, 'summary' => ['requested' => count($ids), 'created' => count($created), 'skipped' => count($skipped), 'failed' => count($failed)], 'accounts' => $created, 'skipped' => $skipped, 'failed' => $failed], 'Generate akun massal selesai.');
    }

    protected function children(int $userId): array
    {
        $rows = $this->orangtua->getChildrenByUserId($userId);
        foreach ($rows as &$row) { $row->id_siswa = (int)$row->id_siswa; $row->is_primary = (int)$row->is_primary; }
        unset($row);
        return $rows;
    }

    protected function requireParent(int $userId): void
    {
        if ($userId <= 0 || !$this->ion_auth->in_group('orangtua', $userId)) $this->sendError(404, 'NOT_FOUND', 'Akun orang tua tidak ditemukan.');
    }

    public function parentSave()
    {
        $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $nama = trim((string)($in['nama'] ?? ''));
        $phone = $this->orangtua->normalizePhone($in['phone'] ?? '');
        if (mb_strlen($nama) < 2 || strlen($phone) < 9) $this->sendError(422, 'VALIDATION_ERROR', 'Nama dan nomor HP orang tua wajib valid.', ['nama' => ['Nama minimal 2 karakter.'], 'phone' => ['Nomor HP minimal 9 digit.']]);
        $children = $in['children'] ?? null;
        if ($id <= 0 && empty($children)) $this->sendError(422, 'VALIDATION_ERROR', 'Hubungkan minimal satu siswa.', ['children' => ['Pilih minimal satu siswa.']]);
        if ($id > 0) {
            $this->requireParent($id);
            if ($this->db->where('username', $phone)->where('id !=', $id)->count_all_results('users') > 0) $this->sendError(422, 'VALIDATION_ERROR', 'Nomor HP sudah digunakan akun lain.');
        } elseif ($this->db->where('username', $phone)->count_all_results('users') > 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nomor HP sudah terdaftar sebagai akun.');
        }
        $password = (string)($in['password'] ?? '');
        $generated = $id <= 0 && $password === '';
        if ($generated) $password = $this->temporaryPassword();
        if ($id <= 0 && strlen($password) < 6) $this->sendError(422, 'VALIDATION_ERROR', 'Password minimal 6 karakter.');
        $this->db->trans_begin();
        if ($id > 0) {
            $userId = $id;
            $this->db->where('id', $id)->update('users', ['first_name' => mb_substr($nama, 0, 50), 'last_name' => '', 'username' => $phone, 'phone' => $phone, 'email' => $phone . '@parent.nos.local', 'company' => 'Orang Tua Siswa']);
        } else {
            $userId = $this->ion_auth->register($phone, $password, $phone . '@parent.nos.local', ['first_name' => mb_substr($nama, 0, 50), 'last_name' => '', 'phone' => $phone, 'company' => 'Orang Tua Siswa'], [$this->orangtua->getOrangtuaGroupId()]);
            if (!$userId) { $this->db->trans_rollback(); $this->sendError(422, 'REGISTER_FAILED', 'Akun orang tua gagal dibuat.'); }
            $this->db->where('id', (int)$userId)->update('users', ['active' => 1]);
        }
        if ($children !== null) {
            if (!is_array($children)) $children = [];
            $this->db->where('user_id', $userId)->delete('parent_siswa');
            foreach ($children as $index => $child) {
                $sid = (int)(is_array($child) ? ($child['id_siswa'] ?? 0) : $child);
                if ($sid <= 0 || $this->db->where('id_siswa', $sid)->count_all_results('master_siswa') === 0) continue;
                $relation = is_array($child) ? (string)($child['hubungan'] ?? 'wali') : 'wali';
                $this->orangtua->linkParentToStudent((int)$userId, $sid, $relation, $index === 0 ? 1 : 0);
            }
        }
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); $this->sendError(500, 'SAVE_FAILED', 'Akun orang tua gagal disimpan.'); }
        $this->db->trans_commit();
        $row = $this->db->select('id, username, email, first_name, last_name, company, phone, active, created_on, last_login')->get_where('users', ['id' => (int)$userId])->row();
        $this->sendSuccess(['user' => $this->safeUser($row, $this->rolesForUsers([(int)$userId])[(int)$userId] ?? []), 'children' => $this->children((int)$userId)] + ($generated ? ['temporary_password' => $password] : []), 'Akun orang tua berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function parentLink()
    {
        $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput();
        $userId = (int)($in['user_id'] ?? 0); $sid = (int)($in['id_siswa'] ?? 0);
        $this->requireParent($userId);
        if ($sid <= 0 || $this->db->where('id_siswa', $sid)->count_all_results('master_siswa') === 0) $this->sendError(422, 'VALIDATION_ERROR', 'Siswa tidak ditemukan.');
        $relation = (string)($in['hubungan'] ?? 'wali');
        if (!in_array($relation, ['ayah', 'ibu', 'wali'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Hubungan tidak valid.');
        $primary = !empty($in['is_primary']);
        $this->db->trans_begin();
        if ($primary) $this->db->where('user_id', $userId)->update('parent_siswa', ['is_primary' => 0]);
        $this->orangtua->linkParentToStudent($userId, $sid, $relation, $primary ? 1 : 0);
        if ($this->db->trans_status() === false) { $this->db->trans_rollback(); $this->sendError(500, 'SAVE_FAILED', 'Relasi anak gagal disimpan.'); }
        $this->db->trans_commit();
        $this->sendSuccess(['user_id' => $userId, 'children' => $this->children($userId)], 'Relasi anak berhasil dihubungkan.');
    }

    public function parentUnlink()
    {
        $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput(); $userId = (int)($in['user_id'] ?? 0); $sid = (int)($in['id_siswa'] ?? 0);
        $this->requireParent($userId);
        if ($sid <= 0 || !$this->db->get_where('parent_siswa', ['user_id' => $userId, 'id_siswa' => $sid])->row()) $this->sendError(404, 'NOT_FOUND', 'Relasi anak tidak ditemukan.');
        $this->orangtua->unlinkParentStudent($userId, $sid);
        $this->sendSuccess(['user_id' => $userId, 'children' => $this->children($userId)], 'Relasi anak berhasil dilepas.');
    }

    protected function safeAlumni($row, ?array $account = null): array
    {
        return [
            'id' => (int)$row->id, 'id_siswa' => $row->id_siswa ? (int)$row->id_siswa : null,
            'nama_lengkap' => $row->nama_lengkap, 'no_hp' => $row->no_hp, 'tahun_lulus' => $row->tahun_lulus,
            'status_kegiatan' => $row->status_kegiatan, 'instansi_kampus' => $row->instansi_kampus,
            'jabatan_jurusan' => $row->jabatan_jurusan, 'kota_domisili' => $row->kota_domisili,
            'negara_domisili' => $row->negara_domisili, 'link_linkedin' => $row->link_linkedin,
            'bio_singkat' => $row->bio_singkat, 'is_verified' => (int)$row->is_verified, 'is_active' => (int)$row->is_active,
            'nama_siswa' => $row->nama_siswa ?? null, 'nis' => $row->nis ?? null, 'account' => $account,
        ];
    }

    public function alumniOverview()
    {
        if ($this->input->method() !== 'get') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        $this->requireAdmin();
        $pag = $this->paginationParams();
        $search = $pag['search']; $tahun = trim((string)$this->input->get('tahun_lulus', true));
        $verif = trim((string)$this->input->get('verification', true)); $status = trim((string)$this->input->get('status', true));
        $apply = function () use ($search, $tahun, $verif, $status) {
            $this->db->from('alumni_profil a')->join('master_siswa s', 's.id_siswa = a.id_siswa', 'left');
            if ($search !== '') $this->db->group_start()->like('a.nama_lengkap', $search)->or_like('a.no_hp', $search)->or_like('a.instansi_kampus', $search)->or_like('a.kota_domisili', $search)->group_end();
            if ($tahun !== '') $this->db->where('a.tahun_lulus', $tahun);
            if (in_array($verif, ['0', '1'], true)) $this->db->where('a.is_verified', (int)$verif);
            if ($status === 'active') $this->db->where('a.is_active', 1);
            elseif ($status === 'inactive') $this->db->where('a.is_active', 0);
        };
        $apply(); $total = (int)$this->db->count_all_results(); $apply();
        $rows = $this->db->select('a.id, a.id_siswa, a.nama_lengkap, a.no_hp, a.tahun_lulus, a.status_kegiatan, a.instansi_kampus, a.jabatan_jurusan, a.kota_domisili, a.negara_domisili, a.link_linkedin, a.bio_singkat, a.is_verified, a.is_active, s.nama AS nama_siswa, s.nis')
            ->order_by('a.id', 'DESC')->limit($pag['per_page'], $pag['offset'])->get()->result();
        $phones = array_map(static function ($row) { return $row->no_hp; }, $rows);
        $accounts = [];
        if ($phones) {
            $variants = [];
            foreach ($phones as $phone) { $variants[] = $phone; $variants[] = $this->orangtua->normalizePhone($phone); $variants[] = '62' . ltrim($this->orangtua->normalizePhone($phone), '0'); }
            $this->db->group_start()->where_in('phone', array_values(array_unique($variants)))->or_where_in('username', array_values(array_unique($variants)))->group_end();
            foreach ($this->db->select('id, username, phone, active')->get('users')->result() as $user) {
                foreach ($rows as $row) if ($this->orangtua->normalizePhone($user->phone) === $this->orangtua->normalizePhone($row->no_hp)) $accounts[(int)$row->id] = $this->safeUser($user);
            }
        }
        $items = [];
        foreach ($rows as $row) $items[] = $this->safeAlumni($row, $accounts[(int)$row->id] ?? null);
        $this->sendSuccess(['metrics' => $this->alumni->getAlumniUserMetrics(), 'angkatan' => $this->alumni->getDistinctAngkatanList(), 'items' => $items], 'Data alumni berhasil dimuat.', [
            'page' => $pag['page'], 'per_page' => $pag['per_page'], 'total' => $total, 'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ]);
    }

    protected function alumniCsvCell($value): string
    {
        $text = (string)$value;
        return preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;
    }

    public function alumniExport()
    {
        if ($this->input->method() !== 'get') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        $this->requireAdmin();
        $search = trim((string)$this->input->get('search', true));
        $tahun = trim((string)$this->input->get('tahun_lulus', true));
        $verification = trim((string)$this->input->get('verification', true));
        $status = trim((string)$this->input->get('status', true));

        $this->db->from('alumni_profil a')->join('master_siswa s', 's.id_siswa = a.id_siswa', 'left');
        if ($search !== '') $this->db->group_start()->like('a.nama_lengkap', $search)->or_like('a.no_hp', $search)->or_like('a.instansi_kampus', $search)->or_like('a.kota_domisili', $search)->group_end();
        if ($tahun !== '') $this->db->where('a.tahun_lulus', $tahun);
        if (in_array($verification, ['0', '1'], true)) $this->db->where('a.is_verified', (int)$verification);
        if ($status === 'active') $this->db->where('a.is_active', 1);
        elseif ($status === 'inactive') $this->db->where('a.is_active', 0);
        $rows = $this->db->select('a.nama_lengkap, a.no_hp, a.tahun_lulus, a.status_kegiatan, a.instansi_kampus, a.kota_domisili, a.is_verified, a.is_active')
            ->order_by('a.nama_lengkap', 'ASC')->get()->result();

        $stream = fopen('php://temp', 'w+');
        if (!$stream) $this->sendError(500, 'EXPORT_FAILED', 'Gagal menyiapkan file ekspor alumni.');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, ['No', 'Nama Lengkap', 'Nomor WhatsApp', 'Tahun Lulus/Angkatan', 'Status Kegiatan', 'Instansi/Kampus/Kantor', 'Kota Domisili', 'Status Verifikasi', 'Status Akun']);
        foreach ($rows as $index => $row) {
            fputcsv($stream, array_map([$this, 'alumniCsvCell'], [
                $index + 1, $row->nama_lengkap, $row->no_hp, $row->tahun_lulus, ucfirst($row->status_kegiatan ?? 'kuliah'),
                $row->instansi_kampus ?? '-', $row->kota_domisili ?? '-',
                (int)$row->is_verified === 1 ? 'Verified (Centang Biru)' : 'Belum Diverifikasi',
                (int)($row->is_active ?? 1) === 1 ? 'Aktif' : 'Ditangguhkan (Suspended)',
            ]));
        }
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);
        $this->output->set_content_type('text/csv', 'utf-8')
            ->set_header('Content-Disposition: attachment; filename="Direktori_Alumni_' . date('Ymd_His') . '.csv"')
            ->set_header('X-Content-Type-Options: nosniff')
            ->set_header('Cache-Control: private, no-store')
            ->set_output($content)->_display();
        exit;
    }

    public function alumniSave()
    {
        $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0);
        $nama = trim((string)($in['nama_lengkap'] ?? '')); $phone = preg_replace('/[^0-9]/', '', (string)($in['no_hp'] ?? ''));
        if (strpos($phone, '0') === 0) $phone = '62' . substr($phone, 1);
        $tahun = trim((string)($in['tahun_lulus'] ?? ''));
        if (mb_strlen($nama) < 2 || strlen($phone) < 9 || $tahun === '') $this->sendError(422, 'VALIDATION_ERROR', 'Nama, nomor HP, dan tahun lulus wajib diisi.');
        if ($id > 0 && !$this->db->get_where('alumni_profil', ['id' => $id])->row()) $this->sendError(404, 'NOT_FOUND', 'Profil alumni tidak ditemukan.');
        if ($this->db->where('no_hp', $phone)->where('id !=', $id)->count_all_results('alumni_profil') > 0) $this->sendError(422, 'VALIDATION_ERROR', 'Nomor HP sudah terdaftar pada profil alumni lain.');
        $status = (string)($in['status_kegiatan'] ?? 'kuliah');
        if (!in_array($status, ['kuliah', 'kerja', 'wirausaha', 'mencari_kerja', 'lainnya'], true)) $status = 'lainnya';
        $idSiswa = (int)($in['id_siswa'] ?? 0);
        if ($idSiswa > 0 && !$this->db->get_where('master_siswa', ['id_siswa' => $idSiswa])->row()) $this->sendError(422, 'VALIDATION_ERROR', 'Siswa tidak ditemukan.');
        $data = [
            'nama_lengkap' => $nama, 'no_hp' => $phone, 'tahun_lulus' => $tahun, 'status_kegiatan' => $status,
            'instansi_kampus' => trim((string)($in['instansi_kampus'] ?? '')) ?: null,
            'jabatan_jurusan' => trim((string)($in['jabatan_jurusan'] ?? '')) ?: null,
            'kota_domisili' => trim((string)($in['kota_domisili'] ?? '')) ?: null,
            'negara_domisili' => trim((string)($in['negara_domisili'] ?? 'Indonesia')) ?: 'Indonesia',
            'link_linkedin' => trim((string)($in['link_linkedin'] ?? '')) ?: null,
            'bio_singkat' => trim((string)($in['bio_singkat'] ?? '')) ?: null,
            'is_verified' => isset($in['is_verified']) ? (!empty($in['is_verified']) ? 1 : 0) : 1,
            'is_active' => isset($in['is_active']) ? (!empty($in['is_active']) ? 1 : 0) : 1,
        ];
        if ($id > 0) $data['id'] = $id;
        if (array_key_exists('id_siswa', $in)) $data['id_siswa'] = $idSiswa ?: null;
        $savedId = (int)$this->alumni->saveAlumniUser($data);
        $row = $this->db->select('a.*, s.nama AS nama_siswa, s.nis')->from('alumni_profil a')->join('master_siswa s', 's.id_siswa = a.id_siswa', 'left')->where('a.id', $savedId)->get()->row();
        $this->sendSuccess($this->safeAlumni($row), 'Profil alumni berhasil disimpan.', [], $id > 0 ? 200 : 201);
    }

    public function alumniToggleVerification()
    {
        $this->requirePostPermission('users', 'manage');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0 || !$this->db->get_where('alumni_profil', ['id' => $id])->row()) $this->sendError(404, 'NOT_FOUND', 'Profil alumni tidak ditemukan.');
        $value = $this->alumni->toggleVerification($id);
        $this->sendSuccess(['id' => $id, 'is_verified' => $value], $value ? 'Status verifikasi alumni diaktifkan.' : 'Status verifikasi alumni dicabut.');
    }

    public function alumniToggleStatus()
    {
        $this->requirePostPermission('users', 'manage');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0 || !$this->db->get_where('alumni_profil', ['id' => $id])->row()) $this->sendError(404, 'NOT_FOUND', 'Profil alumni tidak ditemukan.');
        $value = $this->alumni->toggleStatus($id);
        $this->sendSuccess(['id' => $id, 'is_active' => $value], $value ? 'Akses alumni diaktifkan.' : 'Akses alumni ditangguhkan.');
    }

    public function alumniLinkSiswa()
    {
        $this->requirePostPermission('users', 'manage');
        $in = $this->getJsonInput(); $id = (int)($in['id'] ?? 0); $sid = (int)($in['id_siswa'] ?? 0);
        if ($id <= 0 || !$this->db->get_where('alumni_profil', ['id' => $id])->row()) $this->sendError(404, 'NOT_FOUND', 'Profil alumni tidak ditemukan.');
        if ($sid > 0 && !$this->db->get_where('master_siswa', ['id_siswa' => $sid])->row()) $this->sendError(422, 'VALIDATION_ERROR', 'Siswa tidak ditemukan.');
        $this->alumni->linkSiswa($id, $sid ?: null);
        $this->sendSuccess(['id' => $id, 'id_siswa' => $sid ?: null], $sid ? 'Alumni ditautkan ke data siswa.' : 'Tautan data siswa dilepas.');
    }

    public function alumniResetAccess()
    {
        $this->requirePostPermission('users', 'manage');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        $row = $id > 0 ? $this->db->select('id, no_hp')->get_where('alumni_profil', ['id' => $id])->row() : null;
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Profil alumni tidak ditemukan.');
        if ($this->db->table_exists('alumni_otp')) $this->db->where('no_hp', $row->no_hp)->delete('alumni_otp');
        $this->sendSuccess(['id' => $id], 'Akses OTP alumni direset. Alumni dapat meminta kode baru.');
    }

    public function alumniDelete()
    {
        $this->requirePostPermission('users', 'manage');
        $id = (int)($this->getJsonInput()['id'] ?? 0);
        if ($id <= 0 || !$this->db->get_where('alumni_profil', ['id' => $id])->row()) $this->sendError(404, 'NOT_FOUND', 'Profil alumni tidak ditemukan.');
        $this->alumni->deleteAlumniUser($id);
        $this->sendSuccess(['id' => $id], 'Profil alumni berhasil dihapus.');
    }

    /* ---- Universal Dynamic RBAC Checklist Management ---- */

    public function rbacData()
    {
        $this->requirePermission('users', 'manage');
        $this->load->library('Nos_authorization', null, 'nos_auth');
        if (!$this->nos_auth->schemaReady()) {
            $this->sendSuccess([
                'ready' => false,
                'catalog' => \Nos_rbac_schema::CATALOG,
                'platform_locked' => \Nos_rbac_schema::PLATFORM_LOCKED,
                'roles' => [],
                'assignments' => [],
                'users' => [],
            ]);
            return;
        }
        $users = $this->db->select('id, username, first_name, last_name')->from('users')->where('active', 1)->order_by('first_name')->limit(300)->get()->result_array();
        $this->sendSuccess([
            'ready' => true,
            'catalog' => \Nos_rbac_schema::CATALOG,
            'platform_locked' => \Nos_rbac_schema::PLATFORM_LOCKED,
            'roles' => $this->nos_auth->listRoles(),
            'assignments' => $this->nos_auth->listAssignments(),
            'users' => $users,
        ]);
    }

    public function rbacSaveRole()
    {
        $actor = $this->requirePostPermission('users', 'manage');
        $this->load->library('Nos_authorization', null, 'nos_auth');
        if (!$this->nos_auth->schemaReady()) $this->sendError(409, 'RBAC_NOT_MIGRATED', 'Tabel RBAC universal belum dimigrasi.');
        $in = $this->getJsonInput();
        $roleId = (int)($in['id'] ?? 0);
        $res = $this->nos_auth->saveRole(
            (int)$actor->id,
            $roleId > 0 ? $roleId : null,
            (string)($in['code'] ?? ''),
            (string)($in['name'] ?? ''),
            (string)($in['description'] ?? ''),
            is_array($in['permissions'] ?? null) ? $in['permissions'] : []
        );
        if (empty($res['ok'])) $this->sendError((int)$res['http'], (string)$res['code'], (string)$res['message']);
        $this->sendSuccess(['id' => $res['id']], 'Checklist izin peran berhasil disimpan.');
    }

    public function rbacAssign()
    {
        $actor = $this->requirePostPermission('users', 'manage');
        $this->load->library('Nos_authorization', null, 'nos_auth');
        if (!$this->nos_auth->schemaReady()) $this->sendError(409, 'RBAC_NOT_MIGRATED', 'Tabel RBAC universal belum dimigrasi.');
        $in = $this->getJsonInput();
        $res = $this->nos_auth->assign(
            (int)$actor->id,
            (int)($in['user_id'] ?? 0),
            (int)($in['role_id'] ?? 0),
            (int)($in['id_tp'] ?? 0),
            (string)($in['scope_type'] ?? 'global'),
            !empty($in['scope_id']) ? (int)$in['scope_id'] : null,
            !empty($in['valid_from']) ? (string)$in['valid_from'] : null,
            !empty($in['valid_until']) ? (string)$in['valid_until'] : null
        );
        if (empty($res['ok'])) $this->sendError((int)$res['http'], (string)$res['code'], (string)$res['message']);
        $this->sendSuccess(['id' => $res['id']], 'Penugasan peran dinamis berhasil disimpan.');
    }

    public function rbacRevoke()
    {
        $actor = $this->requirePostPermission('users', 'manage');
        $this->load->library('Nos_authorization', null, 'nos_auth');
        if (!$this->nos_auth->schemaReady()) $this->sendError(409, 'RBAC_NOT_MIGRATED', 'Tabel RBAC universal belum dimigrasi.');
        $in = $this->getJsonInput();
        $res = $this->nos_auth->revoke((int)$actor->id, (int)($in['assignment_id'] ?? 0), (string)($in['reason'] ?? ''));
        if (empty($res['ok'])) $this->sendError((int)$res['http'], (string)$res['code'], (string)$res['message']);
        $this->sendSuccess([], 'Penugasan peran berhasil dicabut.');
    }
}
