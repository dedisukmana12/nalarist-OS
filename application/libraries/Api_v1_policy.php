<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Api_v1_policy
 *
 * Central deny-by-default authorization policy for the modern web API.
 * Resolution is tenant-scoped through the active CodeIgniter database and
 * NOS_TENANT_DB; tenant identifiers are never accepted from client input.
 */
class Api_v1_policy
{
    /** @var CI_Controller */
    protected $ci;

    /** @var array<int,array> */
    protected $contextCache = [];

    /** @var array<string,string|null> */
    protected $featureMap = [
        'eksekutif' => 'akademik',
        'master' => 'akademik',
        'presensi' => 'presensi',
        'sdm' => null,
        'jadwal' => 'elearning',
        'elearning' => 'elearning',
        'kurikulum' => 'wakamad',
        'keuangan' => 'keuangan',
        'keuangan_institusi' => 'keuangan',
        'cbt' => 'cbt',
        'rapor' => 'rapor',
        'bk' => 'akademik',
        'kesiswaan' => 'wakamad',
        'perpustakaan' => 'akademik',
        'sarpras' => 'wakamad',
        'humas' => 'wakamad',
        'ai_studio' => 'ai',
        'operasional' => 'akademik',
        'webprofile' => 'wakamad',
        'siswa' => null,
        'orangtua' => null,
        'settings' => null,
        'users' => null,
    ];

    /** @var array<string,string[]> */
    protected $abilityMap = [
        'eksekutif' => ['view', 'manage'],
        'master' => ['view', 'view_sensitive', 'manage'],
        'presensi' => ['view', 'manage', 'view_own', 'checkin', 'journal', 'export'],
        'sdm' => ['view', 'manage', 'view_own', 'self_checkin', 'self_leave'],
        'jadwal' => ['view', 'manage', 'view_own'],
        'elearning' => ['view', 'manage', 'teach'],
        'kurikulum' => ['view', 'manage', 'teach'],
        'keuangan' => ['view', 'manage', 'kas_kelas'],
        'keuangan_institusi' => ['view', 'input', 'approve'],
        'cbt' => ['view', 'manage', 'teach', 'proktor'],
        'rapor' => ['view', 'manage', 'teach', 'wali', 'unlock_request', 'unlock_review', 'unlock_approve'],
        'bk' => ['view', 'manage', 'read_confidential', 'write', 'delete', 'soft_archive'],
        'kesiswaan' => ['view', 'view_sensitive', 'manage', 'tppk_confidential', 'ptk_protection'],
        'perpustakaan' => ['view', 'manage'],
        'sarpras' => ['view', 'manage'],
        'humas' => ['view', 'manage'],
        'ai_studio' => ['view', 'manage', 'hitl_approve'],
        'operasional' => ['view', 'manage', 'surat_view', 'surat_manage', 'diagnostik', 'tahfidz', 'uks_manage', 'kantin_manage', 'akreditasi'],
        'webprofile' => ['view', 'manage'],
        'siswa' => ['view', 'manage'],
        'orangtua' => ['view', 'manage'],
        'settings' => ['view', 'manage'],
        'users' => ['view', 'manage'],
    ];

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    /**
     * Resolve the user's groups, primary role, active guru record, and jabatan.
     */
    public function forUser($user): array
    {
        $denied = [
            'active' => false,
            'is_admin' => false,
            'groups' => [],
            'role' => 'siswa',
            'guru' => null,
            'jabatan_id' => 0,
            'jabatan_ids' => [],
        ];

        if (!$user || (int)($user->active ?? 0) !== 1) {
            return $denied;
        }

        $userId = (int)$user->id;
        if (isset($this->contextCache[$userId])) {
            return $this->contextCache[$userId];
        }

        $groupRows = $this->ci->ion_auth->get_users_groups($userId)->result();
        $groups = array_map(static function ($row) {
            return strtolower((string)$row->name);
        }, is_array($groupRows) ? $groupRows : []);
        $groups = array_values(array_unique($groups));

        $inGroup = static function (string $name) use ($groups): bool {
            return in_array($name, $groups, true);
        };

        $isAdmin = $inGroup('admin');
        if ($isAdmin) {
            $role = 'admin';
        } elseif ($inGroup('ktu') || $inGroup('tu')) {
            $role = 'ktu';
        } elseif ($inGroup('kesiswaan')) {
            $role = 'kesiswaan';
        } elseif ($inGroup('bk')) {
            $role = 'bk';
        } elseif ($inGroup('bendahara')) {
            $role = 'bendahara';
        } elseif ($inGroup('guru')) {
            $role = 'guru';
        } elseif ($inGroup('pengawas')) {
            $role = 'pengawas';
        } elseif ($inGroup('komite')) {
            $role = 'komite';
        } elseif ($inGroup('orangtua')) {
            $role = 'orangtua';
        } else {
            $role = 'siswa';
        }

        $guru = $this->resolveGuru($user);
        $jabatanId = $guru ? (int)($guru->id_jabatan ?? 0) : 0;
        $jabatanIds = $guru ? array_values(array_map('intval', $guru->jabatan_ids ?? [])) : [];

        $context = [
            'active' => true,
            'is_admin' => $isAdmin,
            'groups' => $groups,
            'role' => $role,
            'guru' => $guru,
            'jabatan_id' => $jabatanId,
            'jabatan_ids' => $jabatanIds,
        ];

        $this->contextCache[$userId] = $context;
        return $context;
    }

    /**
     * Resolve all active guru assignments for the current academic period.
     * The highest-authority assignment remains the backward-compatible primary
     * jabatan, while permission checks aggregate every assignment.
     */
    public function resolveGuru($user): ?object
    {
        if (!$user || !$this->ci->db->table_exists('master_guru') || !$this->ci->db->table_exists('jabatan_guru')) {
            return null;
        }

        if (!isset($this->ci->periode_akademik)) {
            $this->ci->load->model('Periode_akademik_model', 'periode_akademik');
        }
        $tp = $this->ci->periode_akademik->getTahunActive();
        $smt = $this->ci->periode_akademik->getSemesterActive();
        $idTp = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;
        if ($idTp <= 0 || $idSmt <= 0) {
            return null;
        }

        $rows = $this->ci->db->select('mg.id_guru, mg.nama_guru, jg.id_jabatan, jg.id_kelas')
            ->from('master_guru mg')
            ->join('jabatan_guru jg', 'jg.id_guru = mg.id_guru AND jg.id_tp = ' . $idTp . ' AND jg.id_smt = ' . $idSmt, 'inner')
            ->where('mg.id_user', (int)$user->id)
            ->where_in('mg.status_aktif', ['1', 'aktif', 'Aktif', 'YA', 'ya'])
            ->get()
            ->result();

        if (!$rows) return null;
        $priority = [1 => 0, 2 => 1, 3 => 2, 4 => 3, 6 => 4, 5 => 5];
        $primary = $rows[0];
        foreach ($rows as $row) {
            $currentRank = $priority[(int)$row->id_jabatan] ?? 99;
            $primaryRank = $priority[(int)$primary->id_jabatan] ?? 99;
            if ($currentRank < $primaryRank) $primary = $row;
        }
        $guru = clone $primary;
        $guru->id_jabatan = (int)$primary->id_jabatan;
        $guru->jabatan_ids = array_values(array_unique(array_map(static function ($row) {
            return (int)$row->id_jabatan;
        }, $rows)));
        sort($guru->jabatan_ids);
        return $guru;
    }

    /**
     * Check a module ability. Unknown modules and abilities are denied.
     */
    public function can($module, $ability = 'view', $user = null): bool
    {
        $user = $user ?: ($this->ci->ion_auth->logged_in() ? $this->ci->ion_auth->user()->row() : null);
        $context = $this->forUser($user);
        if (empty($context['active']) || !array_key_exists($module, $this->featureMap) || !in_array($ability, $this->abilityMap[$module] ?? [], true)) {
            return false;
        }

        $feature = $this->featureMap[$module];
        if ($feature !== null && function_exists('saas_has_feature') && !saas_has_feature($feature)) {
            return false;
        }

        // Dynamic tenant-configured RBAC checklist (Nos_authorization) — never overrides platform compliance invariants.
        if (!isset($this->ci->nos_auth) && isset($this->ci->load) && method_exists($this->ci->load, 'library')) {
            $this->ci->load->library('Nos_authorization', null, 'nos_auth');
        }
        if (isset($this->ci->nos_auth) && $this->ci->nos_auth->hasDynamicPermission((int)$user->id, $module, $ability)) {
            return true;
        }

        $groups = $context['groups'];
        $jabatanIds = array_map('intval', $context['jabatan_ids'] ?? []);
        $isAdmin = (bool)$context['is_admin'];
        $inGroup = static function (string $name) use ($groups): bool {
            return in_array($name, $groups, true);
        };
        $leadership = $this->hasJabatan($jabatanIds, [1, 2]);
        $isKepsek = $this->hasJabatan($jabatanIds, [1]);
        $isKtu = $inGroup('ktu') || $inGroup('tu') || $this->hasJabatan($jabatanIds, [6]);
        $isWakaKurikulum = $inGroup('waka_kurikulum');
        $isWakaKesiswaan = $inGroup('waka_kesiswaan');
        $isWakaSarpras = $inGroup('waka_sarpras');
        $isWakaHumas = $inGroup('waka_humas');

        switch ($module) {
            case 'eksekutif':
                if ($ability === 'view') {
                    return $isAdmin || $leadership || $inGroup('pengawas');
                }
                return $isAdmin || $leadership;

            case 'master':
                if ($ability === 'view_sensitive') {
                    return $isAdmin;
                }
                if ($ability === 'manage') {
                    return $isAdmin;
                }
                return $isAdmin || $leadership;

            case 'presensi':
                if ($ability === 'manage' || $ability === 'export') {
                    return $isAdmin || $inGroup('kesiswaan') || $this->hasJabatan($jabatanIds, [1, 2, 6]);
                }
                if ($ability === 'checkin' || $ability === 'journal') {
                    return $isAdmin || $inGroup('guru') || $inGroup('bk') || $inGroup('kesiswaan') || $this->hasJabatan($jabatanIds, [1, 2, 6]);
                }
                return $isAdmin || $inGroup('guru') || $inGroup('kesiswaan') || $inGroup('bk') || $this->hasJabatan($jabatanIds, [1, 2, 6]);

            case 'sdm':
                if ($ability === 'manage') {
                    return $isAdmin || $this->hasJabatan($jabatanIds, [1, 2, 6]);
                }
                return $isAdmin || $inGroup('guru') || $this->hasJabatan($jabatanIds, [1, 2, 6]);

            case 'jadwal':
                if ($ability === 'manage') return $isAdmin || $leadership;
                return $isAdmin || $inGroup('guru') || $leadership;

            case 'elearning':
                if ($ability === 'manage') return $isAdmin || $leadership;
                return $isAdmin || $inGroup('guru') || $leadership;

            case 'kurikulum':
                if ($ability === 'manage') {
                    return $isAdmin || $leadership;
                }
                return $isAdmin || $leadership || $inGroup('guru');

            case 'keuangan':
                if ($ability === 'kas_kelas') {
                    return $isAdmin || $inGroup('bendahara') || $this->hasJabatan($jabatanIds, [4]);
                }
                return $isAdmin || $inGroup('bendahara');

            case 'keuangan_institusi':
                if ($ability === 'input') return $isAdmin || $inGroup('bendahara');
                if ($ability === 'approve') return $isAdmin || $isKepsek;
                return $isAdmin || $inGroup('bendahara') || $isKepsek || $inGroup('komite');

            case 'cbt':
                if ($ability === 'manage') return $isAdmin || $isKepsek || $isWakaKurikulum;
                if ($ability === 'teach') return $isAdmin || $leadership || $inGroup('guru');
                if ($ability === 'proktor') return $isAdmin || $leadership || $inGroup('guru');
                return $isAdmin || $leadership || $inGroup('guru');

            case 'rapor':
                if ($ability === 'manage') return $isAdmin || $isKepsek || $isWakaKurikulum;
                if ($ability === 'unlock_approve') return $isAdmin || $isKepsek;
                if ($ability === 'unlock_review') return $isAdmin || $isKepsek || $isWakaKurikulum;
                if ($ability === 'unlock_request') return $isAdmin || $leadership || $inGroup('guru');
                if ($ability === 'wali') return $isAdmin || $leadership || $this->hasJabatan($jabatanIds, [4]);
                if ($ability === 'teach') return $isAdmin || $leadership || $inGroup('guru');
                return $isAdmin || $leadership || $inGroup('guru');

            case 'bk':
                $bk = $this->ci->bk_auth->forUser($user);
                if ($ability === 'read_confidential') {
                    return !empty($bk['can_read_confidential']);
                }
                if ($ability === 'write' || $ability === 'manage') {
                    return !empty($bk['can_write']);
                }
                if ($ability === 'delete') {
                    // UU PDP No. 27/2022: physical deletion of counseling records is prohibited.
                    return false;
                }
                if ($ability === 'soft_archive') {
                    return !empty($bk['can_write']);
                }
                return !empty($bk['can_access']);

            case 'kesiswaan':
                if ($ability === 'tppk_confidential') {
                    // Permendikdasmen 6/2026 & UU PDP 27/2022: Admin TI has ZERO DATA ACCESS to TPPK vault.
                    return $isKepsek || $inGroup('tppk') || $inGroup('tim_tppk') || $inGroup('bk');
                }
                if ($ability === 'ptk_protection') {
                    return $isAdmin || $isKepsek || $inGroup('satgas_ptk') || $inGroup('guru');
                }
                if ($ability === 'view_sensitive') {
                    return $isAdmin || $inGroup('kesiswaan') || $inGroup('bk') || $isKepsek || $isWakaKesiswaan;
                }
                if ($ability === 'manage') {
                    return $isAdmin || $inGroup('kesiswaan') || $isKepsek || $isWakaKesiswaan;
                }
                return $isAdmin || $inGroup('kesiswaan') || $inGroup('bk') || $isKepsek || $isWakaKesiswaan;

            case 'perpustakaan':
                if ($ability === 'manage') {
                    return $isAdmin || $inGroup('guru') || $inGroup('kesiswaan') || $isKtu;
                }
                return $isAdmin || $inGroup('guru') || $inGroup('kesiswaan') || $inGroup('bk') || $inGroup('bendahara') || $isKtu;

            case 'sarpras':
                return $isAdmin || $isKepsek || $isWakaSarpras || $isKtu;

            case 'humas':
                if ($ability === 'manage') {
                    return $isAdmin || $isKepsek || $isWakaHumas;
                }
                return $isAdmin || $isKepsek || $isWakaHumas || $isKtu || $inGroup('komite');

            case 'ai_studio':
                if ($ability === 'manage') return $isAdmin || $leadership;
                if ($ability === 'hitl_approve') return $isAdmin || $leadership || $inGroup('guru');
                return $isAdmin || $leadership || $inGroup('guru');

            case 'operasional':
                if ($ability === 'manage') return $isAdmin || $leadership || $isKtu;
                if ($ability === 'surat_manage') return $isAdmin || $leadership || $isKtu;
                if ($ability === 'surat_view') return $isAdmin || $leadership || $isKtu || $inGroup('guru');
                if ($ability === 'diagnostik') return $isAdmin || $leadership || $this->hasJabatan($jabatanIds, [5]);
                if ($ability === 'tahfidz') return $isAdmin || $leadership || $this->hasJabatan($jabatanIds, [4, 5]);
                if ($ability === 'uks_manage') return $isAdmin || $inGroup('kesiswaan') || $inGroup('bk') || $isKtu;
                if ($ability === 'kantin_manage') return $isAdmin || $inGroup('bendahara') || $isKtu;
                if ($ability === 'akreditasi') return $isAdmin || $leadership || $inGroup('kesiswaan') || $isKtu || $inGroup('pengawas');
                return $isAdmin || $leadership || $isKtu || $inGroup('guru') || $inGroup('kesiswaan') || $inGroup('bk') || $inGroup('bendahara');

            case 'webprofile':
                return $isAdmin || $isKepsek || $isWakaHumas || $isKtu;

            case 'siswa':
                return $context['role'] === 'siswa' && $ability === 'view';

            case 'orangtua':
                return $context['role'] === 'orangtua';

            case 'settings':
                return $isAdmin || $isKepsek || $isKtu;

            case 'users':
                return $isAdmin;
        }

        return false;
    }

    protected function hasJabatan(array $ids, array $allowed): bool
    {
        return count(array_intersect($ids, $allowed)) > 0;
    }

    /**
     * Build the structured permission object returned by /bootstrap.
     */
    public function permissions($user): array
    {
        $permissions = [];
        foreach (array_keys($this->featureMap) as $module) {
            $permissions[$module] = [
                'view' => $this->can($module, 'view', $user),
                'manage' => $this->can($module, 'manage', $user),
            ];
        }

        $permissions['master']['view_sensitive'] = $this->can('master', 'view_sensitive', $user);
        $permissions['kesiswaan']['view_sensitive'] = $this->can('kesiswaan', 'view_sensitive', $user);
        $permissions['kesiswaan']['tppk_confidential'] = $this->can('kesiswaan', 'tppk_confidential', $user);
        $permissions['kesiswaan']['ptk_protection'] = $this->can('kesiswaan', 'ptk_protection', $user);
        foreach (['view_own', 'checkin', 'journal', 'export'] as $ability) {
            $permissions['presensi'][$ability] = $this->can('presensi', $ability, $user);
        }
        foreach (['view_own', 'self_checkin', 'self_leave'] as $ability) {
            $permissions['sdm'][$ability] = $this->can('sdm', $ability, $user);
        }
        $permissions['jadwal']['view_own'] = $this->can('jadwal', 'view_own', $user);
        $permissions['elearning']['teach'] = $this->can('elearning', 'teach', $user);
        $permissions['kurikulum']['teach'] = $this->can('kurikulum', 'teach', $user);
        $permissions['cbt']['teach'] = $this->can('cbt', 'teach', $user);
        $permissions['cbt']['proktor'] = $this->can('cbt', 'proktor', $user);
        $permissions['rapor']['teach'] = $this->can('rapor', 'teach', $user);
        $permissions['rapor']['wali'] = $this->can('rapor', 'wali', $user);
        $permissions['rapor']['unlock_request'] = $this->can('rapor', 'unlock_request', $user);
        $permissions['rapor']['unlock_review'] = $this->can('rapor', 'unlock_review', $user);
        $permissions['rapor']['unlock_approve'] = $this->can('rapor', 'unlock_approve', $user);
        $permissions['ai_studio']['hitl_approve'] = $this->can('ai_studio', 'hitl_approve', $user);
        $permissions['keuangan']['kas_kelas'] = $this->can('keuangan', 'kas_kelas', $user);
        $permissions['keuangan']['kas_kelas_voluntary_only'] = true;
        $permissions['keuangan_institusi']['input'] = $this->can('keuangan_institusi', 'input', $user);
        $permissions['keuangan_institusi']['approve'] = $this->can('keuangan_institusi', 'approve', $user);
        $permissions['webprofile']['parental_consent_guard'] = true;
        foreach (['surat_view', 'surat_manage', 'diagnostik', 'tahfidz', 'uks_manage', 'kantin_manage', 'akreditasi'] as $ability) {
            $permissions['operasional'][$ability] = $this->can('operasional', $ability, $user);
        }
        $bk = $this->ci->bk_auth->forUser($user);
        $bkFeatureAllowed = $permissions['bk']['view'];
        $permissions['bk']['read_confidential'] = $bkFeatureAllowed && !empty($bk['can_read_confidential']);
        $permissions['bk']['write'] = $bkFeatureAllowed && !empty($bk['can_write']);
        // UU PDP No. 27/2022: permanent deletion of counseling records is disabled; use soft_archive.
        $permissions['bk']['delete'] = false;
        $permissions['bk']['soft_archive'] = $bkFeatureAllowed && !empty($bk['can_write']);

        // Backward-compatible aliases used by the existing BK page and shell.
        $permissions['bk_access'] = $permissions['bk']['view'];
        $permissions['bk_confidential_read'] = $permissions['bk']['read_confidential'];
        $permissions['bk_write'] = $permissions['bk']['write'];

        return $permissions;
    }
}
