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
        $jabatanId = $this->resolveJabatan($user);
        $isGuruBk = $inGroup('bk') || $jabatanId === 3;
        $isLeadership = in_array($jabatanId, [1, 2], true);
        $canAccess = $isAdmin || $isStaff || $isGuruBk || $isLeadership;
        $canReadConfidential = $isAdmin || $isGuruBk || $isLeadership;

        return [
            'can_access' => $canAccess,
            'can_read_confidential' => $canReadConfidential,
            'can_write' => $isAdmin || $isGuruBk,
            'can_delete' => $isAdmin || $isGuruBk,
            'is_admin' => $isAdmin,
            'is_guru_bk' => $isGuruBk,
            'is_leadership' => $isLeadership,
            'jabatan_id' => $jabatanId,
            'groups' => $groups,
        ];
    }

    protected function resolveJabatan($user): int
    {
        $ci =& get_instance();
        if (!$ci->db->table_exists('master_guru') || !$ci->db->table_exists('jabatan_guru')) {
            return 0;
        }

        $tp = $ci->dashboard ? $ci->dashboard->getTahunActive() : null;
        $smt = $ci->dashboard ? $ci->dashboard->getSemesterActive() : null;
        $idTp = $tp ? (int)$tp->id_tp : 0;
        $idSmt = $smt ? (int)$smt->id_smt : 0;
        if ($idTp <= 0 || $idSmt <= 0) return 0;

        $rows = $ci->db->select('mg.id_guru, jg.id_jabatan')
            ->from('master_guru mg')
            ->join('jabatan_guru jg', 'jg.id_guru = mg.id_guru AND jg.id_tp = ' . $idTp . ' AND jg.id_smt = ' . $idSmt, 'inner')
            ->where('mg.id_user', (int)$user->id)
            ->where('mg.status_aktif', 1)
            ->get()->result();

        return count($rows) === 1 ? (int)($rows[0]->id_jabatan ?? 0) : 0;
    }
}
