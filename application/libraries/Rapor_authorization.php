<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Object-level rapor authorization for subject teachers, homeroom teachers and leadership. */
class Rapor_authorization
{
    protected $ci;
    protected $assignmentCache = [];
    protected $waliCache = [];
    protected $periodCache = null;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->model('Jadwal_generator_model', 'jadwal_generator');
    }

    public function period(): array
    {
        if ($this->periodCache !== null) return $this->periodCache;
        $tp = $this->ci->db->query('SELECT id_tp,tahun FROM master_tp WHERE active=1 ORDER BY id_tp DESC LIMIT 1')->row();
        $smt = $this->ci->db->query('SELECT id_smt,nama_smt,smt FROM master_smt WHERE active=1 ORDER BY id_smt DESC LIMIT 1')->row();
        $this->ci->db->reset_query();
        return $this->periodCache = [
            'id_tp' => $tp ? (int)$tp->id_tp : 0,
            'tahun' => $tp ? $tp->tahun : null,
            'id_smt' => $smt ? (int)$smt->id_smt : 0,
            'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null,
        ];
    }

    public function globalManager($user): bool
    {
        return $this->ci->api_policy->can('rapor', 'manage', $user);
    }

    public function guruId($user): int
    {
        $context = $this->ci->api_policy->forUser($user);
        return (int)($context['guru']->id_guru ?? 0);
    }

    public function isWali($user): bool
    {
        if ($this->globalManager($user)) return true;
        $context = $this->ci->api_policy->forUser($user);
        return in_array(4, array_map('intval', $context['jabatan_ids'] ?? []), true);
    }

    public function assignments($user): array
    {
        if ($this->globalManager($user)) return [];
        $guruId = $this->guruId($user);
        $period = $this->period();
        $key = $guruId . ':' . $period['id_tp'] . ':' . $period['id_smt'];
        if (!isset($this->assignmentCache[$key])) {
            $this->assignmentCache[$key] = array_values(array_filter(
                $this->ci->jadwal_generator->getGuruMapelAssignments($period['id_tp'], $period['id_smt']),
                static function ($row) use ($guruId) { return (int)$row['id_guru'] === $guruId; }
            ));
        }
        return $this->assignmentCache[$key];
    }

    public function allowedMapelIds($user): array
    {
        if ($this->globalManager($user)) return [];
        return array_values(array_unique(array_map(static function ($row) { return (int)$row['id_mapel']; }, $this->assignments($user))));
    }

    public function allowedClassIds($user, int $mapelId = 0): array
    {
        if ($this->globalManager($user)) return [];
        $ids = [];
        foreach ($this->assignments($user) as $row) {
            if ($mapelId <= 0 || (int)$row['id_mapel'] === $mapelId) $ids[] = (int)$row['id_kelas'];
        }
        return array_values(array_unique($ids));
    }

    public function waliClassIds($user): array
    {
        if ($this->globalManager($user)) return [];
        $guruId = $this->guruId($user);
        $period = $this->period();
        $key = $guruId . ':' . $period['id_tp'] . ':' . $period['id_smt'];
        if (!isset($this->waliCache[$key])) {
            $ids = [];
            foreach ($this->ci->db->select('id_kelas')->from('jabatan_guru')
                ->where('id_guru', $guruId)->where('id_jabatan', 4)
                ->where('id_tp', $period['id_tp'])->where('id_smt', $period['id_smt'])->get()->result() as $row) {
                if ((int)$row->id_kelas > 0) $ids[] = (int)$row->id_kelas;
            }
            foreach ($this->ci->db->select('id_kelas')->from('master_kelas')->where('guru_id', $guruId)
                ->where('id_tp', $period['id_tp'])->where('id_smt', $period['id_smt'])->get()->result() as $row) {
                if ((int)$row->id_kelas > 0) $ids[] = (int)$row->id_kelas;
            }
            $this->waliCache[$key] = array_values(array_unique($ids));
        }
        return $this->waliCache[$key];
    }

    public function visibleClassIds($user): array
    {
        if ($this->globalManager($user)) return [];
        return array_values(array_unique(array_merge($this->allowedClassIds($user), $this->waliClassIds($user))));
    }

    public function assertMapelClass($user, int $mapelId, int $classId): void
    {
        if ($this->globalManager($user)) return;
        if (!in_array($mapelId, $this->allowedMapelIds($user), true) || !in_array($classId, $this->allowedClassIds($user, $mapelId), true)) {
            throw new Rapor_exception('Anda hanya dapat menginput nilai mapel/kelas yang Anda ampu.', 403, 'FORBIDDEN');
        }
    }

    public function assertMapelTingkat($user, int $mapelId, string $tingkat): void
    {
        if ($this->globalManager($user)) return;
        $allowed = false;
        foreach ($this->assignments($user) as $row) {
            if ((int)$row['id_mapel'] !== $mapelId) continue;
            $class = $this->ci->db->get_where('master_kelas', ['id_kelas' => (int)$row['id_kelas']])->row();
            if ($class && (string)$class->level_id === $tingkat) { $allowed = true; break; }
        }
        if (!$allowed) throw new Rapor_exception('Anda tidak berwenang mengelola TP untuk mapel/tingkat ini.', 403, 'FORBIDDEN');
    }

    public function assertWaliClass($user, int $classId): void
    {
        if ($this->globalManager($user)) return;
        if (!in_array($classId, $this->waliClassIds($user), true)) {
            throw new Rapor_exception('Anda hanya dapat mengelola rapor kelas perwalian sendiri.', 403, 'FORBIDDEN');
        }
    }

    public function assertProjectAccess($user, int $projectId, bool $write = false, int $classId = 0): array
    {
        $period = $this->period();
        $project = $this->ci->db->get_where('rm_p5_projek', ['id' => $projectId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
        if (!$project) throw new Rapor_exception('Projek P5 tidak ditemukan.', 404, 'NOT_FOUND');
        if ($classId > 0) {
            $class = $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->row();
            if (!$class || (string)$class->level_id !== (string)$project->tingkat) throw new Rapor_exception('Kelas tidak sesuai tingkat projek.', 422, 'INVALID_CLASS');
        }
        if ($this->globalManager($user)) return (array)$project;
        if ($classId > 0 && !in_array($classId, $this->visibleClassIds($user), true)) throw new Rapor_exception('Kelas di luar scope penugasan Anda.', 403, 'FORBIDDEN');
        $guruId = $this->guruId($user);
        if ($write) {
            if ($guruId <= 0 || (int)$project->koordinator_guru_id !== $guruId) throw new Rapor_exception('Hanya fasilitator projek yang dapat menginput capaian.', 403, 'FORBIDDEN');
        } elseif ((int)$project->koordinator_guru_id !== $guruId && !in_array($classId, $this->waliClassIds($user), true)) {
            throw new Rapor_exception('Anda tidak memiliki akses ke projek ini.', 403, 'FORBIDDEN');
        }
        return (array)$project;
    }

    public function studentClass(int $studentId, int $idTp, int $idSmt): array
    {
        $row = $this->ci->db->select('ks.id_kelas, mk.nama_kelas, mk.level_id, mk.guru_id, g.nama_guru AS nama_wali, g.nip AS nip_wali')
            ->from('kelas_siswa ks')->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->join('master_guru g', 'g.id_guru = mk.guru_id', 'left')
            ->where('ks.id_siswa', $studentId)->where('ks.id_tp', $idTp)->where('ks.id_smt', $idSmt)->get()->row();
        if (!$row) throw new Rapor_exception('Siswa tidak ditemukan pada periode aktif.', 404, 'NOT_FOUND');
        return (array)$row;
    }

    public function assertStudentReportAccess($user, int $studentId): array
    {
        $period = $this->period();
        $class = $this->studentClass($studentId, $period['id_tp'], $period['id_smt']);
        if (!$this->globalManager($user)) $this->assertWaliClass($user, (int)$class['id_kelas']);
        return $class;
    }
}
