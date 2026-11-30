<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Operasional_exception.php';

/** Role and object-level authorization for operational modules. */
class Operasional_authorization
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
            'id_tp' => $tp ? (int)$tp->id_tp : 0, 'tahun' => $tp ? $tp->tahun : null,
            'id_smt' => $smt ? (int)$smt->id_smt : 0, 'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null,
        ];
    }

    public function allow($user, string $ability): void
    {
        if (!$this->ci->api_policy->can('operasional', $ability, $user)) {
            throw new Operasional_exception('Anda tidak memiliki izin untuk fitur operasional ini.', 403, 'FORBIDDEN');
        }
    }

    public function allowWebprofile($user): void
    {
        if (!$this->ci->api_policy->can('webprofile', 'manage', $user)) {
            throw new Operasional_exception('Anda tidak memiliki izin untuk mengelola website profil.', 403, 'FORBIDDEN');
        }
    }

    public function manager($user): bool
    {
        $context = $this->ci->api_policy->forUser($user);
        $ids = array_map('intval', $context['jabatan_ids'] ?? []);
        return !empty($context['is_admin']) || count(array_intersect($ids, [1, 2])) > 0;
    }
    public function suratManager($user): bool { return $this->ci->api_policy->can('operasional', 'surat_manage', $user); }
    public function guruId($user): int
    {
        $context = $this->ci->api_policy->forUser($user);
        return (int)($context['guru']->id_guru ?? 0);
    }

    public function assignments($user): array
    {
        if ($this->manager($user)) return [];
        $guruId = $this->guruId($user); $period = $this->period();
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
        if ($this->manager($user)) return [];
        return array_values(array_unique(array_map(static function ($row) { return (int)$row['id_mapel']; }, $this->assignments($user))));
    }

    public function assignmentPairs($user): array
    {
        if ($this->manager($user)) return [];
        $pairs = [];
        foreach ($this->assignments($user) as $row) $pairs[(int)$row['id_mapel'] . ':' . (int)$row['id_kelas']] = [(int)$row['id_mapel'], (int)$row['id_kelas']];
        return array_values($pairs);
    }

    public function allowedClassIds($user, int $mapelId = 0): array
    {
        if ($this->manager($user)) return [];
        $ids = [];
        foreach ($this->assignments($user) as $row) if ($mapelId <= 0 || (int)$row['id_mapel'] === $mapelId) $ids[] = (int)$row['id_kelas'];
        return array_values(array_unique($ids));
    }

    public function waliClassIds($user): array
    {
        if ($this->manager($user)) return [];
        $guruId = $this->guruId($user); $period = $this->period();
        $key = $guruId . ':' . $period['id_tp'] . ':' . $period['id_smt'];
        if (!isset($this->waliCache[$key])) {
            $ids = [];
            foreach ($this->ci->db->select('id_kelas')->from('jabatan_guru')->where('id_guru', $guruId)->where('id_jabatan', 4)
                ->where('id_tp', $period['id_tp'])->where('id_smt', $period['id_smt'])->get()->result() as $row) if ((int)$row->id_kelas > 0) $ids[] = (int)$row->id_kelas;
            foreach ($this->ci->db->select('id_kelas')->from('master_kelas')->where('guru_id', $guruId)
                ->where('id_tp', $period['id_tp'])->where('id_smt', $period['id_smt'])->get()->result() as $row) if ((int)$row->id_kelas > 0) $ids[] = (int)$row->id_kelas;
            $this->waliCache[$key] = array_values(array_unique($ids));
        }
        return $this->waliCache[$key];
    }

    public function tahfidzClassIds($user): array
    {
        if ($this->manager($user)) return [];
        $ids = $this->waliClassIds($user);
        foreach ($this->assignments($user) as $row) {
            $mapel = $this->ci->db->get_where('master_mapel', ['id_mapel' => (int)$row['id_mapel']])->row();
            if ($mapel && preg_match('/tahfidz|tahsin|qur.?an|agama|\bpai\b/i', (string)$mapel->nama_mapel)) $ids[] = (int)$row['id_kelas'];
        }
        return array_values(array_unique($ids));
    }

    public function assertClass($user, int $classId, array $allowed): void
    {
        if ($this->manager($user)) return;
        if (!in_array($classId, $allowed, true)) throw new Operasional_exception('Kelas di luar scope penugasan Anda.', 403, 'FORBIDDEN');
    }

    public function assertMapelClass($user, int $mapelId, int $classId): void
    {
        if ($this->manager($user)) return;
        if (!in_array($mapelId, $this->allowedMapelIds($user), true) || !in_array($classId, $this->allowedClassIds($user, $mapelId), true)) {
            throw new Operasional_exception('Anda hanya dapat mengelola mapel/kelas yang Anda ampu.', 403, 'FORBIDDEN');
        }
    }

    public function studentClass(int $studentId): array
    {
        $period = $this->period();
        $row = $this->ci->db->select('ks.id_kelas,mk.nama_kelas,mk.level_id')->from('kelas_siswa ks')->join('master_kelas mk', 'mk.id_kelas=ks.id_kelas', 'left')
            ->where('ks.id_siswa', $studentId)->where('ks.id_tp', $period['id_tp'])->where('ks.id_smt', $period['id_smt'])->get()->row();
        if (!$row) throw new Operasional_exception('Siswa tidak ditemukan pada periode aktif.', 404, 'NOT_FOUND');
        return (array)$row;
    }

    public function assertStudentsInClass(int $classId, array $studentIds): void
    {
        $period = $this->period();
        $valid = $this->ci->db->select('id_siswa')->where(['id_kelas' => $classId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])
            ->where_in('id_siswa', array_map('intval', $studentIds))->get('kelas_siswa')->result();
        if (count($valid) !== count(array_unique(array_map('intval', $studentIds)))) {
            throw new Operasional_exception('Daftar siswa tidak sesuai dengan kelas terpilih.', 422, 'VALIDATION_ERROR');
        }
    }

    public function assertSuratView($user): void { $this->allow($user, 'surat_view'); }
    public function assertSuratManage($user): void { $this->allow($user, 'surat_manage'); }
    public function assertDiagnostik($user): void { $this->allow($user, 'diagnostik'); }
    public function assertTahfidz($user): void { $this->allow($user, 'tahfidz'); }
    public function assertUks($user): void { $this->allow($user, 'uks_manage'); }
    public function assertKantin($user): void { $this->allow($user, 'kantin_manage'); }
    public function assertAkreditasi($user): void { $this->allow($user, 'akreditasi'); }
}
