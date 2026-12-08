<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Shared deny-by-default BK authorization policy.
 *
 * Proven position mapping:
 * 1 = Kepala Sekolah, 2 = Wakil Kepala Sekolah, 3 = Guru BK.
 */
class Bk_authorization
{
    public function forUser($user): array
    {
        $denied = [
            'can_access' => false,
            'can_read_confidential' => false,
            'can_write' => false,
            'can_delete' => false,
            'is_admin' => false,
            'is_guru_bk' => false,
            'is_leadership' => false,
            'jabatan_id' => 0,
            'jabatan_ids' => [],
            'groups' => [],
        ];
        if (!$user || (int)($user->active ?? 0) !== 1) return $denied;

        $ci =& get_instance();
        $isAdmin = (bool)$ci->ion_auth->is_admin();
        $groupRows = $ci->ion_auth->get_users_groups((int)$user->id)->result();
        $groups = array_map(static function ($row) {
            return (string)$row->name;
        }, is_array($groupRows) ? $groupRows : []);
        $inGroup = static function (string $name) use ($groups): bool {
            return in_array($name, $groups, true);
        };

        $isStaff = $inGroup('guru') || $inGroup('bk') || $inGroup('kesiswaan');
        $isTppkTeam = $inGroup('tim_tppk') || $inGroup('tppk');
        $jabatanIds = $this->resolveJabatanIds($user);
        $jabatanId = $jabatanIds ? $this->primaryJabatan($jabatanIds) : 0;
        $isGuruBk = $inGroup('bk') || $isTppkTeam || in_array(3, $jabatanIds, true);
        $isKepsek = in_array(1, $jabatanIds, true);
        $isLeadership = count(array_intersect($jabatanIds, [1, 2])) > 0;
        // UU PDP No. 27/2022 & Permendikdasmen 6/2026:
        // Admin TI has ZERO DATA ACCESS to confidential BK counseling notes & TPPK vault,
        // even if an admin account is also placed in the bk/tppk group (unless formally Kepala Sekolah).
        $adminBlocked = $isAdmin && !$isKepsek;
        $effectiveGuruBk = $isGuruBk && !$adminBlocked;
        $canAccess = ($isStaff && !$adminBlocked) || $effectiveGuruBk || $isKepsek;
        $canReadConfidential = $effectiveGuruBk || $isKepsek;

        return [
            'can_access' => $canAccess,
            'can_read_confidential' => $canReadConfidential,
            'can_write' => $effectiveGuruBk,
            'can_delete' => false,
            'is_admin' => $isAdmin,
            'is_guru_bk' => $effectiveGuruBk,
            'is_leadership' => $isLeadership,
            'jabatan_id' => $jabatanId,
            'jabatan_ids' => $jabatanIds,
            'groups' => $groups,
        ];
    }

    protected function resolveJabatan($user): int
    {
        $ids = $this->resolveJabatanIds($user);
        return $ids ? $this->primaryJabatan($ids) : 0;
    }

    protected function resolveJabatanIds($user): array
    {
        $ci =& get_instance();
        if (!$ci->db->table_exists('master_guru') || !$ci->db->table_exists('jabatan_guru')) {
            return [];
        }

        $tp = $ci->dashboard ? $ci->dashboard->getTahunActive() : null;
        $smt = $ci->dashboard ? $ci->dashboard->getSemesterActive() : null;
        $idTp = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;
        if ($idTp <= 0 || $idSmt <= 0) return [];

        $rows = $ci->db->select('jg.id_jabatan')
            ->from('master_guru mg')
            ->join('jabatan_guru jg', 'jg.id_guru = mg.id_guru AND jg.id_tp = ' . $idTp . ' AND jg.id_smt = ' . $idSmt, 'inner')
            ->where('mg.id_user', (int)$user->id)
            ->where_in('mg.status_aktif', ['1', 'aktif', 'Aktif', 'YA', 'ya'])
            ->get()->result();

        $ids = array_values(array_unique(array_map(static function ($row) {
            return (int)$row->id_jabatan;
        }, $rows)));
        sort($ids);
        return $ids;
    }

    private function primaryJabatan(array $ids): int
    {
        $priority = [1 => 0, 2 => 1, 3 => 2, 4 => 3, 6 => 4, 5 => 5];
        $primary = 0;
        $rank = 99;
        foreach ($ids as $id) {
            $candidateRank = $priority[$id] ?? 99;
            if ($candidateRank < $rank) { $primary = $id; $rank = $candidateRank; }
        }
        return $primary;
    }
}
