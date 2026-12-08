<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Identity_sync_service — Single Source of Truth (Satu Data) service for
 * users <-> master_siswa / master_guru <-> sdm_pegawai_profil <-> alumni_profil.
 *
 * Responsibilities:
 * - Cross-table username uniqueness validation
 * - Unified Ion Auth account generation (single, bulk, smart import)
 * - Bidirectional profile & status synchronization using id_user links
 * - Safe cleanup when an account is deleted
 */
class Identity_sync_service
{
    protected $ci;
    protected $columnCache = [];

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->model('Orangtua_model', 'orangtua');
    }

    public function hasColumn(string $table, string $column): bool
    {
        $key = $table . '.' . $column;
        if (!array_key_exists($key, $this->columnCache)) {
            $this->columnCache[$key] = $this->ci->db->table_exists($table)
                && $this->ci->db->field_exists($column, $table);
        }
        return $this->columnCache[$key];
    }

    public function temporaryPassword(): string
    {
        $sets = ['ABCDEFGHJKLMNPQRSTUVWXYZ', 'abcdefghijkmnopqrstuvwxyz', '23456789', '!@#$%*?'];
        $all = implode('', $sets);
        $chars = [];
        foreach ($sets as $set) {
            $chars[] = $set[random_int(0, strlen($set) - 1)];
        }
        while (count($chars) < 12) {
            $chars[] = $all[random_int(0, strlen($all) - 1)];
        }
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }
        return implode('', $chars);
    }

    public function isUsernameTaken(string $username, array $exclude = []): bool
    {
        $username = trim($username);
        if ($username === '') return false;

        $excludeUserId = (int)($exclude['user_id'] ?? 0);
        $excludeSiswaId = (int)($exclude['id_siswa'] ?? 0);
        $excludeGuruId = (int)($exclude['id_guru'] ?? 0);

        $this->ci->db->where('username', $username);
        if ($excludeUserId > 0) $this->ci->db->where('id <>', $excludeUserId);
        if ($this->ci->db->count_all_results('users') > 0) return true;

        if ($this->ci->db->table_exists('master_siswa')) {
            $this->ci->db->where('username', $username);
            if ($excludeSiswaId > 0) $this->ci->db->where('id_siswa <>', $excludeSiswaId);
            if ($excludeUserId > 0 && $this->hasColumn('master_siswa', 'id_user')) {
                $this->ci->db->group_start()
                    ->where('id_user IS NULL', null, false)
                    ->or_where('id_user <>', $excludeUserId)
                    ->group_end();
            }
            if ($this->ci->db->count_all_results('master_siswa') > 0) return true;
        }

        if ($this->ci->db->table_exists('master_guru')) {
            $this->ci->db->where('username', $username);
            if ($excludeGuruId > 0) $this->ci->db->where('id_guru <>', $excludeGuruId);
            if ($excludeUserId > 0) {
                $this->ci->db->group_start()
                    ->where('id_user IS NULL', null, false)
                    ->or_where('id_user <>', $excludeUserId)
                    ->group_end();
            }
            if ($this->ci->db->count_all_results('master_guru') > 0) return true;
        }

        return false;
    }

    public function uniqueUsername(string $base, array $exclude = []): string
    {
        $base = preg_replace('/[^a-zA-Z0-9._-]/', '_', strtolower(trim($base))) ?: 'user';
        if (strlen($base) < 3) $base = 'user_' . $base;
        $candidate = mb_substr($base, 0, 50);
        $suffix = 1;
        while ($this->isUsernameTaken($candidate, $exclude)) {
            $tag = '_' . $suffix++;
            $candidate = mb_substr($base, 0, 50 - strlen($tag)) . $tag;
        }
        return $candidate;
    }

    public function uniqueEmail(string $base, string $username, int $excludeUserId = 0): string
    {
        $email = filter_var(trim($base), FILTER_VALIDATE_EMAIL) ? strtolower(trim($base)) : '';
        $isTaken = function (string $val) use ($excludeUserId): bool {
            $this->ci->db->where('email', $val);
            if ($excludeUserId > 0) $this->ci->db->where('id <>', $excludeUserId);
            return $this->ci->db->count_all_results('users') > 0;
        };
        if ($email === '' || $isTaken($email)) {
            $slug = preg_replace('/[^a-zA-Z0-9._-]/', '', strtolower($username)) ?: 'user';
            $email = $slug . '@nos.local';
            $suffix = 1;
            while ($isTaken($email)) {
                $email = $slug . '_' . $suffix++ . '@nos.local';
            }
        }
        return $email;
    }

    protected function groupId(string $name): int
    {
        $row = $this->ci->db->get_where('groups', ['name' => $name])->row();
        if (!$row) throw new RuntimeException('Group ' . $name . ' tidak ditemukan.');
        return (int)$row->id;
    }

    protected function isTruthyStatus($value): bool
    {
        return in_array(strtolower(trim((string)$value)), ['1', 'true', 'aktif', 'ya', 'yes'], true);
    }

    protected function findUserByIdOrUsername(?int $userId, ?string $username)
    {
        if ($userId && $userId > 0) {
            $u = $this->ci->db->get_where('users', ['id' => $userId])->row();
            if ($u) return $u;
        }
        $username = trim((string)$username);
        if ($username !== '') {
            return $this->ci->db->get_where('users', ['username' => $username])->row();
        }
        return null;
    }

    public function generateStudent(int $studentId): array
    {
        $profile = $this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row();
        if (!$profile) return ['ok' => false, 'error' => 'Data siswa tidak ditemukan.'];

        $hasIdUser = $this->hasColumn('master_siswa', 'id_user');
        if ($hasIdUser && !empty($profile->id_user) && $this->ci->db->get_where('users', ['id' => (int)$profile->id_user])->row()) {
            return ['ok' => false, 'error' => 'Siswa sudah memiliki akun.'];
        }
        if (!empty($profile->username)) {
            $existingUser = $this->ci->db->get_where('users', ['username' => $profile->username])->row();
            if ($existingUser) {
                if ($hasIdUser && empty($profile->id_user)) {
                    $this->ci->db->where('id_siswa', $studentId)->update('master_siswa', ['id_user' => (int)$existingUser->id]);
                }
                return ['ok' => false, 'error' => 'Siswa sudah memiliki akun.'];
            }
        }

        $username = $this->uniqueUsername(
            $profile->username ?: ($profile->nis ?: ('siswa_' . $studentId)),
            ['id_siswa' => $studentId]
        );
        $email = $this->uniqueEmail((string)($profile->email ?? ''), $username);
        $password = $this->temporaryPassword();

        $this->ci->db->trans_begin();
        $userId = $this->ci->ion_auth->register($username, $password, $email, [
            'first_name' => mb_substr((string)$profile->nama, 0, 50),
            'last_name' => '',
            'phone' => mb_substr((string)($profile->hp ?? ''), 0, 20),
            'company' => 'Peserta Didik',
        ], [$this->groupId('siswa')]);
        if (!$userId) {
            $this->ci->db->trans_rollback();
            return ['ok' => false, 'error' => 'Akun siswa gagal dibuat melalui Ion Auth.'];
        }
        $this->ci->db->where('id', (int)$userId)->update('users', ['active' => 1]);
        $update = ['username' => $username];
        if ($hasIdUser) $update['id_user'] = (int)$userId;
        $this->ci->db->where('id_siswa', $studentId)->update('master_siswa', $update);

        if ($this->ci->db->trans_status() === false) {
            $this->ci->db->trans_rollback();
            return ['ok' => false, 'error' => 'Relasi akun siswa gagal disimpan.'];
        }
        $this->ci->db->trans_commit();

        return [
            'ok' => true,
            'type' => 'siswa',
            'profile_id' => $studentId,
            'user_id' => (int)$userId,
            'username' => $username,
            'nama' => (string)$profile->nama,
            'temporary_password' => $password,
        ];
    }

    public function generateTeacher(int $teacherId): array
    {
        $profile = $this->ci->db->get_where('master_guru', ['id_guru' => $teacherId])->row();
        if (!$profile) return ['ok' => false, 'error' => 'Data guru tidak ditemukan.'];

        if (!empty($profile->id_user) && $this->ci->db->get_where('users', ['id' => (int)$profile->id_user])->row()) {
            return ['ok' => false, 'error' => 'Guru sudah memiliki akun.'];
        }
        if (!empty($profile->username)) {
            $existingUser = $this->ci->db->get_where('users', ['username' => $profile->username])->row();
            if ($existingUser) {
                $this->ci->db->where('id_guru', $teacherId)->update('master_guru', ['id_user' => (int)$existingUser->id]);
                if ($this->hasColumn('sdm_pegawai_profil', 'id_user')) {
                    $this->ci->db->where('id_guru', $teacherId)->update('sdm_pegawai_profil', ['id_user' => (int)$existingUser->id]);
                }
                return ['ok' => false, 'error' => 'Guru sudah memiliki akun.'];
            }
        }

        $username = $this->uniqueUsername(
            $profile->username ?: ('guru_' . $teacherId),
            ['id_guru' => $teacherId]
        );
        $email = $this->uniqueEmail((string)($profile->email ?? ''), $username);
        $password = $this->temporaryPassword();

        $this->ci->db->trans_begin();
        $userId = $this->ci->ion_auth->register($username, $password, $email, [
            'first_name' => mb_substr((string)$profile->nama_guru, 0, 50),
            'last_name' => '',
            'phone' => mb_substr((string)($profile->no_hp ?? ''), 0, 20),
            'company' => 'Tenaga Pendidik',
        ], [$this->groupId('guru')]);
        if (!$userId) {
            $this->ci->db->trans_rollback();
            return ['ok' => false, 'error' => 'Akun guru gagal dibuat melalui Ion Auth.'];
        }
        $this->ci->db->where('id', (int)$userId)->update('users', ['active' => 1]);
        $this->ci->db->where('id_guru', $teacherId)->update('master_guru', ['id_user' => (int)$userId, 'username' => $username]);
        if ($this->hasColumn('sdm_pegawai_profil', 'id_user')) {
            $this->ci->db->where('id_guru', $teacherId)->update('sdm_pegawai_profil', ['id_user' => (int)$userId]);
        }

        if ($this->ci->db->trans_status() === false) {
            $this->ci->db->trans_rollback();
            return ['ok' => false, 'error' => 'Relasi akun guru gagal disimpan.'];
        }
        $this->ci->db->trans_commit();

        return [
            'ok' => true,
            'type' => 'guru',
            'profile_id' => $teacherId,
            'user_id' => (int)$userId,
            'username' => $username,
            'nama' => (string)$profile->nama_guru,
            'temporary_password' => $password,
        ];
    }

    public function generatePegawai(int $pegawaiId, ?string $preferredUsername = null): array
    {
        if (!$this->ci->db->table_exists('sdm_pegawai_profil')) return ['ok' => false, 'error' => 'Tabel SDM tidak tersedia.'];
        $profile = $this->ci->db->get_where('sdm_pegawai_profil', ['id' => $pegawaiId])->row();
        if (!$profile) return ['ok' => false, 'error' => 'Data pegawai tidak ditemukan.'];
        if (!empty($profile->id_guru)) {
            if ($preferredUsername && trim($preferredUsername) !== '') {
                $clean = trim($preferredUsername);
                if (!$this->isUsernameTaken($clean, ['id_guru' => (int)$profile->id_guru])) {
                    $this->ci->db->where('id_guru', (int)$profile->id_guru)->update('master_guru', ['username' => mb_substr($clean, 0, 50)]);
                }
            }
            return $this->generateTeacher((int)$profile->id_guru);
        }
        $hasIdUser = $this->hasColumn('sdm_pegawai_profil', 'id_user');
        if ($hasIdUser && !empty($profile->id_user) && $this->ci->db->get_where('users', ['id' => (int)$profile->id_user])->row()) {
            return ['ok' => false, 'error' => 'Pegawai sudah memiliki akun.'];
        }
        $base = trim((string)$preferredUsername) !== '' ? trim((string)$preferredUsername) : ('tendik_' . $pegawaiId);
        $username = $this->uniqueUsername($base);
        $email = $this->uniqueEmail((string)($profile->email ?? ''), $username);
        $password = $this->temporaryPassword();
        $groupId = $this->groupId('guru');

        $this->ci->db->trans_begin();
        $userId = $this->ci->ion_auth->register($username, $password, $email, [
            'first_name' => mb_substr((string)$profile->nama_lengkap, 0, 50),
            'last_name' => '',
            'phone' => mb_substr((string)($profile->no_hp ?? ''), 0, 20),
            'company' => 'Tenaga Kependidikan',
        ], [$groupId]);
        if (!$userId) {
            $this->ci->db->trans_rollback();
            return ['ok' => false, 'error' => 'Akun pegawai gagal dibuat melalui Ion Auth.'];
        }
        $this->ci->db->where('id', (int)$userId)->update('users', ['active' => 1]);
        if ($hasIdUser) {
            $this->ci->db->where('id', $pegawaiId)->update('sdm_pegawai_profil', ['id_user' => (int)$userId]);
        }
        if ($this->ci->db->trans_status() === false) {
            $this->ci->db->trans_rollback();
            return ['ok' => false, 'error' => 'Relasi akun pegawai gagal disimpan.'];
        }
        $this->ci->db->trans_commit();

        return [
            'ok' => true,
            'type' => 'tendik',
            'profile_id' => $pegawaiId,
            'user_id' => (int)$userId,
            'username' => $username,
            'nama' => (string)$profile->nama_lengkap,
            'temporary_password' => $password,
        ];
    }

    public function generateParents(int $studentId): array
    {
        $student = $this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row();
        if (!$student) return [];
        $parents = [
            ['ayah', $student->nama_ayah ?? '', $student->nohp_ayah ?? ''],
            ['ibu', $student->nama_ibu ?? '', $student->nohp_ibu ?? ''],
            ['wali', $student->nama_wali ?? '', $student->nohp_wali ?? ''],
        ];
        $created = [];
        foreach ($parents as $index => [$relation, $name, $phone]) {
            $phone = $this->ci->orangtua->normalizePhone($phone);
            if ($name === '' || strlen($phone) < 9) continue;
            $existing = $this->ci->db->where('username', $phone)->get('users')->row();
            $password = null;
            if (!$existing) {
                $password = $this->temporaryPassword();
                $this->ci->db->trans_begin();
                $userId = $this->ci->ion_auth->register($phone, $password, $phone . '@parent.nos.local', [
                    'first_name' => mb_substr($name, 0, 50),
                    'last_name' => '',
                    'phone' => mb_substr($phone, 0, 20),
                    'company' => 'Orang Tua Siswa',
                ], [$this->ci->orangtua->getOrangtuaGroupId()]);
                if (!$userId) {
                    $this->ci->db->trans_rollback();
                    continue;
                }
                $this->ci->db->where('id', (int)$userId)->update('users', ['active' => 1]);
                if ($this->ci->db->trans_status() === false) {
                    $this->ci->db->trans_rollback();
                    continue;
                }
                $this->ci->db->trans_commit();
            } else {
                $userId = (int)$existing->id;
            }
            $this->ci->orangtua->linkParentToStudent($userId, $studentId, $relation, $index === 0 ? 1 : 0);
            $created[] = [
                'type' => 'orangtua',
                'profile_id' => $studentId,
                'user_id' => (int)$userId,
                'username' => $phone,
                'hubungan' => $relation,
                'temporary_password' => $password,
                'existing' => (bool)$existing,
            ];
        }
        return $created;
    }

    /**
     * Synchronize linked users row after master_siswa is created or updated.
     */
    public function syncAfterStudentSave(int $studentId, $before = null): void
    {
        $student = $this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row();
        if (!$student) return;

        $hasIdUser = $this->hasColumn('master_siswa', 'id_user');
        $userId = $hasIdUser ? (int)($student->id_user ?? 0) : 0;
        $fallbackUsername = $before ? (string)($before->username ?? '') : (string)($student->username ?? '');
        $user = $this->findUserByIdOrUsername($userId, $fallbackUsername);
        if (!$user) return;

        if ($hasIdUser && (int)($student->id_user ?? 0) !== (int)$user->id) {
            $this->ci->db->where('id_siswa', $studentId)->update('master_siswa', ['id_user' => (int)$user->id]);
        }

        $userUpdate = [
            'first_name' => mb_substr((string)$student->nama, 0, 50),
            'last_name' => '',
            'phone' => mb_substr((string)($student->hp ?? ''), 0, 20),
        ];
        $newUsername = trim((string)($student->username ?? ''));
        if ($newUsername !== '' && $newUsername !== (string)$user->username && !$this->isUsernameTaken($newUsername, ['user_id' => (int)$user->id, 'id_siswa' => $studentId])) {
            $userUpdate['username'] = $newUsername;
        }
        $newEmail = strtolower(trim((string)($student->email ?? '')));
        if ($newEmail !== '' && filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $taken = $this->ci->db->where('email', $newEmail)->where('id <>', (int)$user->id)->count_all_results('users') > 0;
            if (!$taken) $userUpdate['email'] = $newEmail;
        }
        $this->ci->db->where('id', (int)$user->id)->update('users', $userUpdate);
    }

    /**
     * Synchronize linked users and sdm_pegawai_profil rows after master_guru is created or updated.
     */
    public function syncAfterTeacherSave(int $teacherId, $before = null): void
    {
        $guru = $this->ci->db->get_where('master_guru', ['id_guru' => $teacherId])->row();
        if (!$guru) return;

        $userId = (int)($guru->id_user ?? 0);
        $fallbackUsername = $before ? (string)($before->username ?? '') : (string)($guru->username ?? '');
        $user = $this->findUserByIdOrUsername($userId, $fallbackUsername);
        $activeInt = $this->isTruthyStatus($guru->status_aktif ?? '1') ? 1 : 0;

        if ($user) {
            $userId = (int)$user->id;
            if ((int)($guru->id_user ?? 0) !== $userId) {
                $this->ci->db->where('id_guru', $teacherId)->update('master_guru', ['id_user' => $userId]);
            }
            $userUpdate = [
                'first_name' => mb_substr((string)$guru->nama_guru, 0, 50),
                'last_name' => '',
                'phone' => mb_substr((string)($guru->no_hp ?? ''), 0, 20),
                'active' => $activeInt,
            ];
            $newUsername = trim((string)($guru->username ?? ''));
            if ($newUsername !== '' && $newUsername !== (string)$user->username && !$this->isUsernameTaken($newUsername, ['user_id' => $userId, 'id_guru' => $teacherId])) {
                $userUpdate['username'] = $newUsername;
            }
            $newEmail = strtolower(trim((string)($guru->email ?? '')));
            if ($newEmail !== '' && filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                $taken = $this->ci->db->where('email', $newEmail)->where('id <>', $userId)->count_all_results('users') > 0;
                if (!$taken) $userUpdate['email'] = $newEmail;
            }
            $this->ci->db->where('id', $userId)->update('users', $userUpdate);
        }

        if ($this->ci->db->table_exists('sdm_pegawai_profil')) {
            $sdm = $this->ci->db->get_where('sdm_pegawai_profil', ['id_guru' => $teacherId])->row();
            $sdmData = [
                'nama_lengkap' => mb_substr((string)$guru->nama_guru, 0, 150),
                'nip' => mb_substr((string)($guru->nip ?? ''), 0, 50),
                'nuptk_pegid' => mb_substr((string)($guru->nuptk ?? ''), 0, 50),
                'no_hp' => mb_substr((string)($guru->no_hp ?? ''), 0, 30),
                'email' => mb_substr((string)($guru->email ?? ''), 0, 120),
                'status_aktif' => $activeInt,
            ];
            if ($this->hasColumn('sdm_pegawai_profil', 'id_user')) {
                $sdmData['id_user'] = $userId > 0 ? $userId : null;
            }
            if ($sdm) {
                $this->ci->db->where('id', (int)$sdm->id)->update('sdm_pegawai_profil', $sdmData);
            } else {
                $sdmData += [
                    'jenis_ptk' => 'guru',
                    'id_guru' => $teacherId,
                    'jabatan' => 'Guru Mata Pelajaran',
                    'unit_kerja' => 'Pendidik',
                ];
                $this->ci->db->insert('sdm_pegawai_profil', $sdmData);
            }
        }
    }

    /**
     * Synchronize linked master_guru and users rows after sdm_pegawai_profil is saved.
     */
    public function syncAfterPegawaiSave(int $pegawaiId): void
    {
        if (!$this->ci->db->table_exists('sdm_pegawai_profil')) return;
        $sdm = $this->ci->db->get_where('sdm_pegawai_profil', ['id' => $pegawaiId])->row();
        if (!$sdm) return;

        $activeInt = !empty($sdm->status_aktif) ? 1 : 0;
        $userId = $this->hasColumn('sdm_pegawai_profil', 'id_user') ? (int)($sdm->id_user ?? 0) : 0;

        if (!empty($sdm->id_guru)) {
            $guru = $this->ci->db->get_where('master_guru', ['id_guru' => (int)$sdm->id_guru])->row();
            if ($guru) {
                $guruUpdate = [
                    'nama_guru' => mb_substr((string)$sdm->nama_lengkap, 0, 50),
                    'no_hp' => mb_substr((string)($sdm->no_hp ?? ''), 0, 13),
                    'email' => mb_substr((string)($sdm->email ?? ''), 0, 254),
                    'status_aktif' => $activeInt ? '1' : '0',
                ];
                $nip = trim((string)($sdm->nip ?? ''));
                if ($nip !== '') {
                    $nipTaken = $this->ci->db->where('nip', $nip)->where('id_guru <>', (int)$guru->id_guru)->count_all_results('master_guru') > 0;
                    if (!$nipTaken) $guruUpdate['nip'] = mb_substr($nip, 0, 30);
                }
                if (!empty($sdm->nuptk_pegid)) {
                    $guruUpdate['nuptk'] = mb_substr((string)$sdm->nuptk_pegid, 0, 20);
                }
                if (!empty($sdm->tmt_kerja)) {
                    $guruUpdate['tmt'] = (string)$sdm->tmt_kerja;
                }
                $this->ci->db->where('id_guru', (int)$guru->id_guru)->update('master_guru', $guruUpdate);

                if ($userId <= 0 && !empty($guru->id_user)) {
                    $userId = (int)$guru->id_user;
                    if ($this->hasColumn('sdm_pegawai_profil', 'id_user')) {
                        $this->ci->db->where('id', $pegawaiId)->update('sdm_pegawai_profil', ['id_user' => $userId]);
                    }
                }
            }
        }

        if ($userId > 0) {
            $user = $this->ci->db->get_where('users', ['id' => $userId])->row();
            if ($user) {
                $userUpdate = [
                    'first_name' => mb_substr((string)$sdm->nama_lengkap, 0, 50),
                    'last_name' => '',
                    'phone' => mb_substr((string)($sdm->no_hp ?? ''), 0, 20),
                    'active' => $activeInt,
                ];
                $newEmail = strtolower(trim((string)($sdm->email ?? '')));
                if ($newEmail !== '' && filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                    $taken = $this->ci->db->where('email', $newEmail)->where('id <>', $userId)->count_all_results('users') > 0;
                    if (!$taken) $userUpdate['email'] = $newEmail;
                }
                $this->ci->db->where('id', $userId)->update('users', $userUpdate);
            }
        }
    }

    /**
     * Synchronize linked master_guru, sdm_pegawai_profil, and master_siswa after users.update().
     */
    public function syncAfterUserUpdate(int $userId, ?string $oldUsername = null): void
    {
        $user = $this->ci->db->get_where('users', ['id' => $userId])->row();
        if (!$user) return;

        $fullName = trim((string)($user->first_name ?? '') . ' ' . (string)($user->last_name ?? ''));
        $activeInt = !empty($user->active) ? 1 : 0;

        if ($this->ci->db->table_exists('master_guru')) {
            $guru = $this->ci->db->get_where('master_guru', ['id_user' => $userId])->row();
            if (!$guru && $oldUsername) {
                $guru = $this->ci->db->get_where('master_guru', ['username' => $oldUsername])->row();
            }
            if ($guru) {
                $guruUpdate = [
                    'id_user' => $userId,
                    'username' => mb_substr((string)$user->username, 0, 50),
                    'email' => mb_substr((string)($user->email ?? ''), 0, 254),
                    'no_hp' => mb_substr((string)($user->phone ?? ''), 0, 13),
                    'status_aktif' => $activeInt ? '1' : '0',
                ];
                if ($fullName !== '') $guruUpdate['nama_guru'] = mb_substr($fullName, 0, 50);
                $this->ci->db->where('id_guru', (int)$guru->id_guru)->update('master_guru', $guruUpdate);

                if ($this->ci->db->table_exists('sdm_pegawai_profil')) {
                    $sdmUpdate = [
                        'email' => mb_substr((string)($user->email ?? ''), 0, 120),
                        'no_hp' => mb_substr((string)($user->phone ?? ''), 0, 30),
                        'status_aktif' => $activeInt,
                    ];
                    if ($fullName !== '') $sdmUpdate['nama_lengkap'] = mb_substr($fullName, 0, 150);
                    if ($this->hasColumn('sdm_pegawai_profil', 'id_user')) $sdmUpdate['id_user'] = $userId;
                    $this->ci->db->where('id_guru', (int)$guru->id_guru)->update('sdm_pegawai_profil', $sdmUpdate);
                }
            } elseif ($this->hasColumn('sdm_pegawai_profil', 'id_user')) {
                $sdm = $this->ci->db->get_where('sdm_pegawai_profil', ['id_user' => $userId])->row();
                if ($sdm) {
                    $sdmUpdate = [
                        'email' => mb_substr((string)($user->email ?? ''), 0, 120),
                        'no_hp' => mb_substr((string)($user->phone ?? ''), 0, 30),
                        'status_aktif' => $activeInt,
                    ];
                    if ($fullName !== '') $sdmUpdate['nama_lengkap'] = mb_substr($fullName, 0, 150);
                    $this->ci->db->where('id', (int)$sdm->id)->update('sdm_pegawai_profil', $sdmUpdate);
                }
            }
        }

        if ($this->ci->db->table_exists('master_siswa')) {
            $hasIdUser = $this->hasColumn('master_siswa', 'id_user');
            $siswa = $hasIdUser ? $this->ci->db->get_where('master_siswa', ['id_user' => $userId])->row() : null;
            if (!$siswa && $oldUsername) {
                $siswa = $this->ci->db->get_where('master_siswa', ['username' => $oldUsername])->row();
            }
            if ($siswa) {
                $siswaUpdate = [
                    'username' => mb_substr((string)$user->username, 0, 50),
                    'email' => mb_substr((string)($user->email ?? ''), 0, 254),
                    'hp' => mb_substr((string)($user->phone ?? ''), 0, 25),
                ];
                if ($fullName !== '') $siswaUpdate['nama'] = mb_substr($fullName, 0, 150);
                if ($hasIdUser) $siswaUpdate['id_user'] = $userId;
                $this->ci->db->where('id_siswa', (int)$siswa->id_siswa)->update('master_siswa', $siswaUpdate);
            }
        }
    }

    public function syncAfterUserToggleActive(int $userId, int $active): void
    {
        $activeInt = $active ? 1 : 0;
        if ($this->ci->db->table_exists('master_guru')) {
            $guru = $this->ci->db->get_where('master_guru', ['id_user' => $userId])->row();
            if ($guru) {
                $this->ci->db->where('id_guru', (int)$guru->id_guru)->update('master_guru', ['status_aktif' => $activeInt ? '1' : '0']);
                if ($this->ci->db->table_exists('sdm_pegawai_profil')) {
                    $this->ci->db->where('id_guru', (int)$guru->id_guru)->update('sdm_pegawai_profil', ['status_aktif' => $activeInt]);
                }
            }
        }
        if ($this->hasColumn('sdm_pegawai_profil', 'id_user')) {
            $this->ci->db->where('id_user', $userId)->update('sdm_pegawai_profil', ['status_aktif' => $activeInt]);
        }
    }

    public function cleanupBeforeUserDelete(int $userId): void
    {
        if ($this->ci->db->table_exists('parent_siswa')) {
            $this->ci->db->where('user_id', $userId)->delete('parent_siswa');
        }
        if ($this->ci->db->table_exists('master_guru')) {
            $this->ci->db->where('id_user', $userId)->update('master_guru', ['id_user' => null]);
        }
        if ($this->hasColumn('master_siswa', 'id_user')) {
            $this->ci->db->where('id_user', $userId)->update('master_siswa', ['id_user' => null]);
        }
        if ($this->hasColumn('sdm_pegawai_profil', 'id_user')) {
            $this->ci->db->where('id_user', $userId)->update('sdm_pegawai_profil', ['id_user' => null]);
        }
        if ($this->hasColumn('alumni_profil', 'id_user')) {
            $this->ci->db->where('id_user', $userId)->update('alumni_profil', ['id_user' => null]);
        }
    }
}
