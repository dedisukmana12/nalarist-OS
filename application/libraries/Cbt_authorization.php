<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** CBT role and object-level authorization for banks, schedules and proctor rooms. */
class Cbt_authorization
{
    protected $ci;
    protected $policy;
    protected $assignmentCache = [];

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->policy = $this->ci->api_policy;
        $this->ci->load->model('Jadwal_generator_model', 'jadwal_generator');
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

    public function globalManager($user): bool { return $this->policy->can('cbt', 'manage', $user); }
    public function guruId($user): int
    {
        $context = $this->policy->forUser($user);
        return (int)($context['guru']->id_guru ?? 0);
    }

    public function assignments($user): array
    {
        if ($this->globalManager($user)) return [];
        $guruId = $this->guruId($user);
        $key = $guruId . ':' . (int)$this->period()['id_tp'] . ':' . (int)$this->period()['id_smt'];
        if (!isset($this->assignmentCache[$key])) {
            $this->assignmentCache[$key] = array_values(array_filter(
                $this->ci->jadwal_generator->getGuruMapelAssignments((int)$this->period()['id_tp'], (int)$this->period()['id_smt']),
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

    public function allowedClassIds($user, int $mapelId): array
    {
        if ($this->globalManager($user)) return [];
        $ids = [];
        foreach ($this->assignments($user) as $row) {
            if ((int)$row['id_mapel'] === $mapelId && (int)$row['id_kelas'] > 0) $ids[] = (int)$row['id_kelas'];
        }
        return array_values(array_unique($ids));
    }

    public function assertMapelClass($user, int $mapelId, array $classIds): void
    {
        if ($this->globalManager($user)) return;
        $allowedMapel = $this->allowedMapelIds($user);
        if (!in_array($mapelId, $allowedMapel, true)) throw new Cbt_exception('Anda tidak berwenang membuat bank untuk mapel ini.', 403, 'FORBIDDEN');
        $allowedClass = $this->allowedClassIds($user, $mapelId);
        foreach ($classIds as $classId) {
            if (!in_array((int)$classId, $allowedClass, true)) throw new Cbt_exception('Anda hanya boleh memilih kelas yang Anda ampu.', 403, 'FORBIDDEN');
        }
    }

    public function bank(int $bankId)
    {
        $bank = $this->ci->db->get_where('cbt_bank_soal', ['id_bank' => $bankId])->row();
        if (!$bank) throw new Cbt_exception('Bank soal tidak ditemukan.', 404, 'NOT_FOUND');
        return $bank;
    }

    public function ownsBank($user, int $bankId): bool
    {
        if ($this->globalManager($user)) return true;
        $bank = $this->ci->db->get_where('cbt_bank_soal', ['id_bank' => $bankId])->row();
        return $bank && (int)$bank->bank_guru_id === $this->guruId($user) && $this->guruId($user) > 0;
    }

    public function assertBankWrite($user, int $bankId): void
    {
        if (!$this->ownsBank($user, $bankId)) throw new Cbt_exception('Bank soal ini bukan milik Anda.', 403, 'FORBIDDEN');
    }

    public function schedule(int $scheduleId)
    {
        $schedule = $this->ci->db->get_where('cbt_jadwal', ['id_jadwal' => $scheduleId])->row();
        if (!$schedule) throw new Cbt_exception('Jadwal ujian tidak ditemukan.', 404, 'NOT_FOUND');
        return $schedule;
    }

    public function ownsSchedule($user, int $scheduleId): bool
    {
        if ($this->globalManager($user)) return true;
        $schedule = $this->ci->db->get_where('cbt_jadwal', ['id_jadwal' => $scheduleId])->row();
        return $schedule && $this->ownsBank($user, (int)$schedule->id_bank);
    }

    public function proctorAssignments(int $scheduleId, int $guruId): array
    {
        return $this->ci->db->select('id_pengawas, id_jadwal, id_ruang, id_sesi, id_guru')
            ->from('cbt_pengawas')
            ->where('id_jadwal', (string)$scheduleId)
            ->where('id_guru', (string)$guruId)
            ->get()->result();
    }

    public function isProctor($user, int $scheduleId, int $roomId = 0, int $sessionId = 0): bool
    {
        if ($this->globalManager($user)) return true;
        $guruId = $this->guruId($user);
        if ($guruId <= 0) return false;
        $rows = $this->proctorAssignments($scheduleId, $guruId);
        foreach ($rows as $row) {
            if ($roomId > 0 && (int)$row->id_ruang !== $roomId) continue;
            if ($sessionId > 0 && (int)$row->id_sesi !== $sessionId) continue;
            return true;
        }
        return false;
    }

    public function canViewSchedule($user, int $scheduleId): bool
    {
        return $this->ownsSchedule($user, $scheduleId) || $this->isProctor($user, $scheduleId);
    }

    public function assertResultAccess($user, int $scheduleId): void
    {
        if (!$this->ownsSchedule($user, $scheduleId)) throw new Cbt_exception('Anda hanya dapat mengakses hasil jadwal/bank milik sendiri.', 403, 'FORBIDDEN');
    }

    public function assertProktor($user, int $scheduleId, int $roomId = 0, int $sessionId = 0): void
    {
        if (!$this->isProctor($user, $scheduleId, $roomId, $sessionId)) throw new Cbt_exception('Anda bukan pengawas jadwal/ruang/sesi ini.', 403, 'FORBIDDEN');
    }

    public function assertStatusAccess($user, int $scheduleId, int $roomId = 0, int $sessionId = 0): void
    {
        if (!$this->canViewSchedule($user, $scheduleId)) throw new Cbt_exception('Anda tidak memiliki akses ke status jadwal ini.', 403, 'FORBIDDEN');
        if (!$this->globalManager($user) && !$this->ownsSchedule($user, $scheduleId)) {
            $this->assertProktor($user, $scheduleId, $roomId, $sessionId);
        }
    }
}
