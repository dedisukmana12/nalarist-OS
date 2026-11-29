<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Shared class/subject ownership checks for e-learning and scheduling APIs.
 */
class Elearning_authorization
{
    protected $ci;
    protected $assignmentCache = [];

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

    public function isManager($user): bool
    {
        return $this->ci->api_policy->can('elearning', 'manage', $user);
    }

    public function guru($user)
    {
        $context = $this->ci->api_policy->forUser($user);
        return $context['guru'] ?? null;
    }

    public function guruId($user): int
    {
        $guru = $this->guru($user);
        return $guru ? (int)$guru->id_guru : 0;
    }

    protected function decode($raw): array
    {
        if (is_array($raw)) return $raw;
        $value = @unserialize((string)$raw, ['allowed_classes' => false]);
        if (!is_array($value)) {
            $decoded = json_decode((string)$raw, true);
            $value = is_array($decoded) ? $decoded : [];
        }
        return $value;
    }

    public function classIds($raw): array
    {
        $values = $this->decode($raw);
        if (isset($values['kelas']) && is_scalar($values['kelas'])) $values = [$values['kelas']];
        $ids = [];
        foreach ($values as $value) {
            if (is_array($value)) $value = $value['kelas'] ?? ($value['id_kelas'] ?? 0);
            $id = (int)$value;
            if ($id > 0) $ids[] = $id;
        }
        return array_values(array_unique($ids));
    }

    public function assignments(int $idTp, int $idSmt): array
    {
        $key = $idTp . ':' . $idSmt;
        if (isset($this->assignmentCache[$key])) return $this->assignmentCache[$key];
        $rows = $this->ci->db->select('jg.id_guru, jg.mapel_kelas, mg.nama_guru')
            ->from('jabatan_guru jg')
            ->join('master_guru mg', 'mg.id_guru = jg.id_guru', 'inner')
            ->where(['jg.id_tp' => $idTp, 'jg.id_smt' => $idSmt])
            ->get()->result();
        $items = [];
        foreach ($rows as $row) {
            foreach ($this->decode($row->mapel_kelas) as $mapel) {
                $idMapel = (int)($mapel['id_mapel'] ?? 0);
                if ($idMapel <= 0) continue;
                foreach ((array)($mapel['kelas_mapel'] ?? []) as $class) {
                    $idKelas = (int)($class['kelas'] ?? ($class['id_kelas'] ?? 0));
                    if ($idKelas <= 0) continue;
                    $items[] = [
                        'id_guru' => (int)$row->id_guru,
                        'nama_guru' => (string)$row->nama_guru,
                        'id_mapel' => $idMapel,
                        'id_kelas' => $idKelas,
                    ];
                }
            }
        }
        return $this->assignmentCache[$key] = $items;
    }

    public function teacherAssigned(int $guruId, int $classId, int $mapelId): bool
    {
        if ($guruId <= 0 || $classId <= 0 || $mapelId <= 0) return false;
        $p = $this->period();
        foreach ($this->assignments($p['id_tp'], $p['id_smt']) as $row) {
            if ((int)$row['id_guru'] === $guruId && (int)$row['id_kelas'] === $classId && (int)$row['id_mapel'] === $mapelId) return true;
        }
        return false;
    }

    public function ownsClassSubject($user, int $classId, int $mapelId): bool
    {
        if ($this->isManager($user)) return true;
        $guruId = $this->guruId($user);
        if ($guruId <= 0 || $classId <= 0 || $mapelId <= 0) return false;
        return $this->teacherAssigned($guruId, $classId, $mapelId);
    }

    public function ownsMaterial($user, $material): bool
    {
        if ($this->isManager($user)) return true;
        $guruId = $this->guruId($user);
        if (!$material || $guruId <= 0 || (int)($material->id_guru ?? 0) !== $guruId) return false;
        $classes = $this->classIds($material->materi_kelas ?? '');
        if (!$classes) return false;
        foreach ($classes as $classId) {
            if (!$this->ownsClassSubject($user, $classId, (int)($material->id_mapel ?? 0))) return false;
        }
        return true;
    }

    public function ownsWaliClass($user, int $classId): bool
    {
        if ($this->isManager($user)) return true;
        $guruId = $this->guruId($user);
        if ($guruId <= 0 || $classId <= 0) return false;
        $class = $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row();
        if ($class && (int)($class->guru_id ?? 0) === $guruId) return true;
        $p = $this->period();
        return (int)$this->ci->db->where(['id_guru' => $guruId, 'id_jabatan' => 4, 'id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('jabatan_guru') > 0;
    }
}
