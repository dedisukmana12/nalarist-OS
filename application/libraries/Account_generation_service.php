<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Account generation shared by smart imports and bulk account workflows. */
class Account_generation_service
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->model('Orangtua_model', 'orangtua');
    }

    protected function temporaryPassword(): string
    {
        return 'Nos@' . bin2hex(random_bytes(6));
    }

    protected function uniqueUsername(string $base): string
    {
        $base = preg_replace('/[^a-zA-Z0-9._-]/', '_', strtolower($base)) ?: 'user';
        if (strlen($base) < 3) $base = 'user_' . $base;
        $candidate = $base; $suffix = 1;
        while ($this->ci->db->where('username', $candidate)->count_all_results('users') > 0) $candidate = $base . '_' . $suffix++;
        return $candidate;
    }

    protected function uniqueEmail(string $base, string $username): string
    {
        $email = filter_var($base, FILTER_VALIDATE_EMAIL) ? strtolower($base) : '';
        if ($email === '' || $this->ci->db->where('email', $email)->count_all_results('users') > 0) {
            $email = preg_replace('/[^a-zA-Z0-9._-]/', '', strtolower($username)) . '@nos.local';
            $suffix = 1;
            while ($this->ci->db->where('email', $email)->count_all_results('users') > 0) $email = preg_replace('/[^a-zA-Z0-9._-]/', '', strtolower($username)) . '_' . $suffix++ . '@nos.local';
        }
        return $email;
    }

    protected function groupId(string $name): int
    {
        $row = $this->ci->db->get_where('groups', ['name' => $name])->row();
        if (!$row) throw new RuntimeException('Group ' . $name . ' tidak ditemukan.');
        return (int)$row->id;
    }

    public function generateStudent(int $studentId): array
    {
        $profile = $this->ci->db->get_where('master_siswa', ['id_siswa' => $studentId])->row();
        if (!$profile) return ['ok' => false, 'error' => 'Siswa tidak ditemukan.'];
        if (!empty($profile->username) && $this->ci->db->where('username', $profile->username)->count_all_results('users') > 0) return ['ok' => false, 'error' => 'Siswa sudah memiliki akun.'];
        $username = $this->uniqueUsername($profile->username ?: ($profile->nis ?: ('siswa_' . $studentId)));
        $password = $this->temporaryPassword();
        $this->ci->db->trans_begin();
        $userId = $this->ci->ion_auth->register($username, $password, $this->uniqueEmail((string)($profile->email ?? ''), $username), [
            'first_name' => mb_substr($profile->nama, 0, 50), 'last_name' => '', 'phone' => (string)($profile->hp ?? ''), 'company' => 'Peserta Didik',
        ], [$this->groupId('siswa')]);
        if (!$userId) { $this->ci->db->trans_rollback(); return ['ok' => false, 'error' => 'Akun siswa gagal dibuat.']; }
        $this->ci->db->where('id', (int)$userId)->update('users', ['active' => 1]);
        $this->ci->db->where('id_siswa', $studentId)->update('master_siswa', ['username' => $username]);
        if ($this->ci->db->trans_status() === false) { $this->ci->db->trans_rollback(); return ['ok' => false, 'error' => 'Relasi akun siswa gagal disimpan.']; }
        $this->ci->db->trans_commit();
        return ['ok' => true, 'type' => 'siswa', 'profile_id' => $studentId, 'user_id' => (int)$userId, 'username' => $username, 'temporary_password' => $password];
    }

    public function generateTeacher(int $teacherId): array
    {
        $profile = $this->ci->db->get_where('master_guru', ['id_guru' => $teacherId])->row();
        if (!$profile) return ['ok' => false, 'error' => 'Guru tidak ditemukan.'];
        if (!empty($profile->id_user) && $this->ci->db->get_where('users', ['id' => (int)$profile->id_user])->row()) return ['ok' => false, 'error' => 'Guru sudah memiliki akun.'];
        if (!empty($profile->username) && $this->ci->db->where('username', $profile->username)->count_all_results('users') > 0) return ['ok' => false, 'error' => 'Guru sudah memiliki akun.'];
        $username = $this->uniqueUsername($profile->username ?: ('guru_' . $teacherId));
        $password = $this->temporaryPassword();
        $this->ci->db->trans_begin();
        $userId = $this->ci->ion_auth->register($username, $password, $this->uniqueEmail((string)($profile->email ?? ''), $username), [
            'first_name' => mb_substr($profile->nama_guru, 0, 50), 'last_name' => '', 'phone' => (string)($profile->no_hp ?? ''), 'company' => 'Tenaga Pendidik',
        ], [$this->groupId('guru')]);
        if (!$userId) { $this->ci->db->trans_rollback(); return ['ok' => false, 'error' => 'Akun guru gagal dibuat.']; }
        $this->ci->db->where('id', (int)$userId)->update('users', ['active' => 1]);
        $this->ci->db->where('id_guru', $teacherId)->update('master_guru', ['id_user' => (int)$userId, 'username' => $username]);
        if ($this->ci->db->trans_status() === false) { $this->ci->db->trans_rollback(); return ['ok' => false, 'error' => 'Relasi akun guru gagal disimpan.']; }
        $this->ci->db->trans_commit();
        return ['ok' => true, 'type' => 'guru', 'profile_id' => $teacherId, 'user_id' => (int)$userId, 'username' => $username, 'temporary_password' => $password];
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
                    'first_name' => mb_substr($name, 0, 50), 'last_name' => '', 'phone' => $phone, 'company' => 'Orang Tua Siswa',
                ], [$this->ci->orangtua->getOrangtuaGroupId()]);
                if (!$userId) { $this->ci->db->trans_rollback(); continue; }
                $this->ci->db->where('id', (int)$userId)->update('users', ['active' => 1]);
                if ($this->ci->db->trans_status() === false) { $this->ci->db->trans_rollback(); continue; }
                $this->ci->db->trans_commit();
            } else $userId = (int)$existing->id;
            $this->ci->orangtua->linkParentToStudent($userId, $studentId, $relation, $index === 0 ? 1 : 0);
            $created[] = ['type' => 'orangtua', 'profile_id' => $studentId, 'user_id' => (int)$userId, 'username' => $phone, 'hubungan' => $relation, 'temporary_password' => $password, 'existing' => $existing ? true : false];
        }
        return $created;
    }
}
