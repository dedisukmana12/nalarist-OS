<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ownership boundaries for teacher-authored curriculum artifacts.
 */
class Kurikulum_authorization
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    public function period(): array
    {
        $tp = $this->ci->dashboard ? $this->ci->dashboard->getTahunActive() : null;
        $smt = $this->ci->dashboard ? $this->ci->dashboard->getSemesterActive() : null;
        return [
            'id_tp' => $tp ? (int)$tp->id_tp : 0,
            'id_smt' => $smt ? (int)$smt->id_smt : 0,
            'tahun' => $tp ? $tp->tahun : null,
            'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null,
        ];
    }

    public function manager($user): bool
    {
        return (bool)$this->ci->api_policy->can('kurikulum', 'manage', $user);
    }

    public function guruId($user): int
    {
        $context = $this->ci->api_policy->forUser($user);
        return (int)($context['guru']->id_guru ?? 0);
    }

    public function ownsPerangkat($user, $row): bool
    {
        if ($this->manager($user)) return (bool)$row;
        $guruId = $this->guruId($user);
        return $row && $guruId > 0 && (int)($row->id_guru ?? 0) === $guruId;
    }

    public function ownsMgmp($user, $row): bool
    {
        if ($this->manager($user)) return (bool)$row;
        $guruId = $this->guruId($user);
        return $row && $guruId > 0 && (int)($row->id_guru ?? 0) === $guruId;
    }

    public function levelToFase(int $levelId): string
    {
        if ($levelId <= 2) return 'A';
        if ($levelId <= 4) return 'B';
        if ($levelId <= 6) return 'C';
        if ($levelId <= 9) return 'D';
        if ($levelId === 10) return 'E';
        return 'F';
    }

    /**
     * Resolve automatic CP scope (mapel + fase + tingkat kelas) from active teacher assignments.
     * Managers (Admin/Kepala/Wakamad) are unrestricted.
     */
    public function teacherCpScope($user): array
    {
        if ($this->manager($user)) {
            return [
                'restricted' => false,
                'pairs' => [],
                'mapel_ids' => [],
                'fases' => [],
                'levels' => [],
                'summary' => [],
            ];
        }

        $guruId = $this->guruId($user);
        $period = $this->period();
        if ($guruId <= 0 || $period['id_tp'] <= 0 || $period['id_smt'] <= 0) {
            return [
                'restricted' => true,
                'pairs' => [],
                'mapel_ids' => [],
                'fases' => [],
                'levels' => [],
                'summary' => [],
            ];
        }

        $this->ci->load->model('Jadwal_generator_model', 'jadwal_generator');
        $assignments = array_values(array_filter(
            $this->ci->jadwal_generator->getGuruMapelAssignments($period['id_tp'], $period['id_smt']),
            static function ($row) use ($guruId) { return (int)($row['id_guru'] ?? 0) === $guruId; }
        ));

        if (!$assignments) {
            return [
                'restricted' => true,
                'pairs' => [],
                'mapel_ids' => [],
                'fases' => [],
                'levels' => [],
                'summary' => [],
            ];
        }

        $classIds = array_values(array_unique(array_filter(array_map(static function ($r) { return (int)($r['id_kelas'] ?? 0); }, $assignments))));
        $mapelIds = array_values(array_unique(array_filter(array_map(static function ($r) { return (int)($r['id_mapel'] ?? 0); }, $assignments))));

        $classLevel = [];
        if ($classIds) {
            foreach ($this->ci->db->select('id_kelas, level_id, nama_kelas')->from('master_kelas')->where_in('id_kelas', $classIds)->get()->result() as $c) {
                $classLevel[(int)$c->id_kelas] = (int)$c->level_id;
            }
        }

        $mapelNames = [];
        if ($mapelIds) {
            foreach ($this->ci->db->select('id_mapel, nama_mapel')->from('master_mapel')->where_in('id_mapel', $mapelIds)->get()->result() as $m) {
                $mapelNames[(int)$m->id_mapel] = (string)$m->nama_mapel;
            }
        }

        $pairs = [];
        $seen = [];
        $fases = [];
        $levels = [];
        $grouped = [];

        foreach ($assignments as $row) {
            $mid = (int)($row['id_mapel'] ?? 0);
            $cid = (int)($row['id_kelas'] ?? 0);
            $lvl = $classLevel[$cid] ?? 0;
            if ($mid <= 0 || $lvl <= 0) continue;
            $fase = $this->levelToFase($lvl);
            $key = $mid . ':' . $fase . ':' . $lvl;
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $pairs[] = ['id_mapel' => $mid, 'fase' => $fase, 'level_id' => $lvl];
            }
            $fases[$fase] = true;
            $levels[$lvl] = true;
            $gKey = $mid . ':' . $fase;
            if (!isset($grouped[$gKey])) {
                $grouped[$gKey] = ['mapel' => $mapelNames[$mid] ?? ('Mapel #' . $mid), 'fase' => $fase, 'levels' => []];
            }
            $grouped[$gKey]['levels'][$lvl] = true;
        }

        $summary = [];
        foreach ($grouped as $g) {
            $lvls = array_keys($g['levels']);
            sort($lvls);
            $summary[] = $g['mapel'] . ' • Fase ' . $g['fase'] . ' (Kelas ' . implode(', ', $lvls) . ')';
        }

        $faseList = array_keys($fases);
        sort($faseList);
        $levelList = array_keys($levels);
        sort($levelList);

        return [
            'restricted' => true,
            'pairs' => $pairs,
            'mapel_ids' => $mapelIds,
            'fases' => $faseList,
            'levels' => $levelList,
            'summary' => $summary,
        ];
    }
}
