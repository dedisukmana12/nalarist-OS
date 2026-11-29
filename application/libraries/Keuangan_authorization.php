<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Tenant-scoped finance role and object ownership resolution. */
class Keuangan_authorization
{
    protected $ci;
    protected $policy;
    protected $classCache = [];

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->policy = $this->ci->api_policy;
    }

    public function period(): array
    {
        $tp = $this->ci->dashboard->getTahunActive();
        $smt = $this->ci->dashboard->getSemesterActive();
        return [
            'id_tp' => $tp ? (int)$tp->id_tp : 0,
            'tahun' => $tp ? $tp->tahun : null,
            'id_smt' => $smt ? (int)$smt->id_smt : 0,
            'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null,
        ];
    }

    public function studentManager($user): bool
    {
        return $this->policy->can('keuangan', 'manage', $user);
    }

    public function institutionViewer($user): bool
    {
        return $this->policy->can('keuangan_institusi', 'view', $user);
    }

    public function institutionInput($user): bool
    {
        return $this->policy->can('keuangan_institusi', 'input', $user);
    }

    public function institutionApprover($user): bool
    {
        return $this->policy->can('keuangan_institusi', 'approve', $user);
    }

    public function isKepsek($user): bool
    {
        $context = $this->policy->forUser($user);
        return in_array(1, array_map('intval', $context['jabatan_ids'] ?? []), true);
    }

    public function managesAllClasses($user): bool
    {
        return $this->studentManager($user);
    }

    /** Aggregate master_kelas.guru_id and every active jabatan_guru Wali Kelas row. */
    public function homeroomClassIds($user, array $period): array
    {
        $userId = (int)($user->id ?? 0);
        $cacheKey = $userId . ':' . (int)$period['id_tp'] . ':' . (int)$period['id_smt'];
        if (isset($this->classCache[$cacheKey])) return $this->classCache[$cacheKey];
        $context = $this->policy->forUser($user);
        $guruId = (int)($context['guru']->id_guru ?? 0);
        if ($guruId <= 0 || !in_array(4, array_map('intval', $context['jabatan_ids'] ?? []), true)) {
            return $this->classCache[$cacheKey] = [];
        }

        $ids = [];
        $rows = $this->ci->db->select('mk.id_kelas')
            ->from('master_kelas mk')
            ->where('mk.id_tp', (int)$period['id_tp'])
            ->where('mk.id_smt', (int)$period['id_smt'])
            ->where('mk.guru_id', $guruId)
            ->get()->result();
        foreach ($rows as $row) $ids[] = (int)$row->id_kelas;

        $rows = $this->ci->db->select('jg.id_kelas')
            ->from('jabatan_guru jg')
            ->join('master_kelas mk', 'mk.id_kelas = jg.id_kelas AND mk.id_tp = jg.id_tp AND mk.id_smt = jg.id_smt', 'inner')
            ->where('jg.id_guru', $guruId)
            ->where('jg.id_jabatan', 4)
            ->where('jg.id_tp', (int)$period['id_tp'])
            ->where('jg.id_smt', (int)$period['id_smt'])
            ->where('jg.id_kelas >', 0)
            ->get()->result();
        foreach ($rows as $row) $ids[] = (int)$row->id_kelas;

        $ids = array_values(array_unique(array_filter($ids)));
        sort($ids);
        return $this->classCache[$cacheKey] = $ids;
    }

    public function classes($user, array $period): array
    {
        $rows = $this->ci->db->select('id_kelas, nama_kelas, kode_kelas, guru_id')
            ->from('master_kelas')
            ->where('id_tp', (int)$period['id_tp'])
            ->where('id_smt', (int)$period['id_smt'])
            ->order_by('nama_kelas', 'ASC')
            ->get()->result();
        if ($this->managesAllClasses($user)) return $rows;
        $allowed = $this->homeroomClassIds($user, $period);
        return array_values(array_filter($rows, static function ($row) use ($allowed) {
            return in_array((int)$row->id_kelas, $allowed, true);
        }));
    }

    public function assertClass($user, int $classId, array $period): void
    {
        if ($classId <= 0) {
            throw new Keuangan_exception('Kelas wajib dipilih.');
        }
        if ($this->managesAllClasses($user)) {
            $exists = $this->ci->db->get_where('master_kelas', [
                'id_kelas' => $classId,
                'id_tp' => (int)$period['id_tp'],
                'id_smt' => (int)$period['id_smt'],
            ])->row();
            if (!$exists) throw new Keuangan_exception('Kelas tidak ditemukan pada periode aktif.', 404, 'NOT_FOUND');
            return;
        }
        if (!in_array($classId, $this->homeroomClassIds($user, $period), true)) {
            throw new Keuangan_exception('Anda hanya boleh mengakses kas kelas perwalian sendiri.', 403, 'FORBIDDEN');
        }
    }

    public function resolveClass($user, int $requestedClassId, array $period): int
    {
        if ($requestedClassId > 0) {
            $this->assertClass($user, $requestedClassId, $period);
            return $requestedClassId;
        }
        $classes = $this->classes($user, $period);
        if (!$classes) throw new Keuangan_exception('Tidak ada kelas perwalian yang tersedia.', 403, 'FORBIDDEN');
        return (int)$classes[0]->id_kelas;
    }
}
