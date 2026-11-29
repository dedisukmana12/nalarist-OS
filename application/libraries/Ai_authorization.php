<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';

/** Zero-trust role policy and allowlisted pre-retrieval context for AI features. */
class Ai_authorization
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

    public function assertCanUse($user): void
    {
        if (!$this->ci->api_policy->can('ai_studio', 'view', $user)) {
            throw new Ai_exception('Fitur AI hanya tersedia untuk Administrator, Kepala/Wakil, dan Guru.', 403, 'FORBIDDEN');
        }
    }

    public function globalManager($user): bool
    {
        return $this->ci->api_policy->can('ai_studio', 'manage', $user);
    }

    public function assertManager($user): void
    {
        if (!$this->globalManager($user)) throw new Ai_exception('Anda tidak memiliki izin untuk mengelola pengaturan AI.', 403, 'FORBIDDEN');
    }

    public function guruId($user): int
    {
        $context = $this->ci->api_policy->forUser($user);
        return (int)($context['guru']->id_guru ?? 0);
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

    public function assertMapel($user, int $mapelId): void
    {
        if ($this->globalManager($user)) return;
        if (!in_array($mapelId, $this->allowedMapelIds($user), true)) {
            throw new Ai_exception('Anda hanya dapat menggunakan AI untuk mata pelajaran yang Anda ampu.', 403, 'FORBIDDEN');
        }
    }

    public function assertPublishClasses($user, int $mapelId, array $classIds): void
    {
        if ($this->globalManager($user)) return;
        $this->assertMapel($user, $mapelId);
        $allowed = $this->allowedClassIds($user, $mapelId);
        foreach ($classIds as $classId) {
            if (!in_array((int)$classId, $allowed, true)) {
                throw new Ai_exception('Anda hanya dapat menerbitkan media ke kelas yang Anda ampu.', 403, 'FORBIDDEN');
            }
        }
    }

    public function project($user, int $projectId): array
    {
        $period = $this->period();
        $project = $this->ci->db->get_where('ai_studio_proyek', [
            'id' => $projectId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt'],
        ])->row();
        if (!$project) throw new Ai_exception('Proyek ajar tidak ditemukan pada periode aktif.', 404, 'NOT_FOUND');
        if (!$this->globalManager($user)) {
            if ((int)$project->id_guru !== $this->guruId($user)) {
                throw new Ai_exception('Proyek ajar ini bukan milik Anda.', 403, 'FORBIDDEN');
            }
            $this->assertMapel($user, (int)$project->id_mapel);
        }
        return (array)$project;
    }

    public function media($user, int $mediaId): array
    {
        $media = $this->ci->db->get_where('ai_studio_media', ['id' => $mediaId])->row();
        if (!$media) throw new Ai_exception('Media AI tidak ditemukan.', 404, 'NOT_FOUND');
        if (!$this->globalManager($user)) {
            if ((int)$media->id_guru !== $this->guruId($user)) {
                throw new Ai_exception('Media AI ini bukan milik Anda.', 403, 'FORBIDDEN');
            }
            if ((int)$media->id_proyek > 0) $this->project($user, (int)$media->id_proyek);
        }
        return (array)$media;
    }

    public function session($user, int $sessionId): array
    {
        $session = $this->ci->db->get_where('ai_chat_sessions', ['id' => $sessionId, 'user_id' => (int)$user->id])->row();
        if (!$session) throw new Ai_exception('Percakapan tidak ditemukan.', 404, 'NOT_FOUND');
        return (array)$session;
    }

    /**
     * Build the only school context that may be placed into an AI prompt.
     * Sensitive payroll, student finance and confidential BK tables are never queried.
     */
    public function buildContext($user, string $purpose = 'chat'): array
    {
        $this->assertCanUse($user);
        $period = $this->period();
        $context = $this->ci->api_policy->forUser($user);
        $setting = $this->ci->dashboard->getSetting();
        $school = $setting->sekolah ?? ($setting->nama_aplikasi ?? 'Satuan Pendidikan');
        $role = (string)($context['role'] ?? 'guru');
        $lines = [
            '=== KONTEKS AI TERFILTER (ZERO-TRUST) ===',
            '- Satuan Pendidikan: ' . $school,
            '- Tahun/Semester: ' . ($period['tahun'] ?? '-') . ' / ' . ($period['semester'] ?? '-'),
            '- Peran: ' . $role,
            '- Tujuan: ' . $purpose,
        ];
        $meta = ['role' => $role, 'allowed_mapel' => [], 'allowed_kelas' => [], 'wali_kelas' => []];

        if ($this->globalManager($user)) {
            $lines[] = '- Cakupan: ringkasan operasional sekolah; tanpa data kepegawaian sensitif, keuangan pribadi, atau detail kasus rahasia.';
            $counts = [
                'Siswa' => $this->ci->db->count_all('master_siswa'),
                'Guru' => $this->ci->db->count_all('master_guru'),
                'Kelas aktif' => $this->ci->db->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->count_all_results('master_kelas'),
            ];
            foreach ($counts as $label => $value) $lines[] = '- ' . $label . ': ' . (int)$value;
            if ($this->ci->db->table_exists('rm_nilai_akhir')) {
                $avg = $this->ci->db->select('AVG(nilai_akhir) AS nilai', false)->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->get('rm_nilai_akhir')->row();
                if ($avg && $avg->nilai !== null) $lines[] = '- Rata-rata nilai akhir KM: ' . round((float)$avg->nilai, 2);
            }
            if ($this->ci->db->table_exists('ews_tindak_lanjut')) {
                foreach ($this->ci->db->select('status,COUNT(*) AS jumlah')->where('status !=', 'selesai')->group_by('status')->get('ews_tindak_lanjut')->result() as $row) {
                    $lines[] = '- EWS ' . $row->status . ': ' . (int)$row->jumlah . ' tindak lanjut.';
                }
            }
            return ['context_block' => implode("\n", $lines), 'meta' => $meta];
        }

        $guruId = $this->guruId($user);
        $assignments = $this->assignments($user);
        $mapelIds = $this->allowedMapelIds($user);
        $classIds = $this->allowedClassIds($user);
        $waliIds = $this->waliClassIds($user);
        $meta['allowed_mapel'] = $mapelIds;
        $meta['allowed_kelas'] = $classIds;
        $meta['wali_kelas'] = $waliIds;

        if ($mapelIds) {
            $lines[] = '- Mapel/kelas yang boleh menjadi konteks:';
            foreach ($assignments as $row) {
                $lines[] = '  * ' . ($row['nama_mapel'] ?? ('Mapel #' . $row['id_mapel'])) . ' — kelas #' . (int)$row['id_kelas'];
            }
            $levels = [];
            if ($classIds) {
                foreach ($this->ci->db->select('level_id')->where_in('id_kelas', $classIds)->group_by('level_id')->get('master_kelas')->result() as $row) {
                    if ((string)$row->level_id !== '') $levels[] = (string)$row->level_id;
                }
            }
            if ($this->ci->db->table_exists('rm_tp')) {
                $query = $this->ci->db->select('kode_tp,deskripsi_tp,kktp_nilai')->where_in('id_mapel', $mapelIds)
                    ->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']]);
                if ($levels) $query->where_in('tingkat', $levels);
                foreach ($query->order_by('id')->limit(12)->get('rm_tp')->result() as $row) {
                    $lines[] = '- TP: ' . $row->kode_tp . ' — ' . mb_substr((string)$row->deskripsi_tp, 0, 180) . ' (KKTP ' . (int)$row->kktp_nilai . ')';
                }
            }
            if ($this->ci->db->table_exists('kurikulum_perangkat_ajar')) {
                foreach ($this->ci->db->select('judul,ringkasan,jenis,fase,tingkat')->where('id_guru', $guruId)
                    ->where_in('id_mapel', $mapelIds)->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])
                    ->order_by('updated_at', 'DESC')->limit(8)->get('kurikulum_perangkat_ajar')->result() as $row) {
                    $lines[] = '- Perangkat ajar: ' . $row->judul . ' — ' . mb_substr((string)$row->ringkasan, 0, 180);
                }
            }
            if ($this->ci->db->table_exists('kelas_materi')) {
                foreach ($this->ci->db->select('judul_materi,id_mapel')->where('id_guru', $guruId)->where_in('id_mapel', $mapelIds)
                    ->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])
                    ->order_by('updated_on', 'DESC')->limit(8)->get('kelas_materi')->result() as $row) {
                    $lines[] = '- Materi: ' . mb_substr((string)$row->judul_materi, 0, 180);
                }
            }
        }

        foreach ($waliIds as $classId) {
            $class = $this->ci->db->get_where('master_kelas', ['id_kelas' => $classId])->row();
            if (!$class) continue;
            $students = $this->ci->db->select('id_siswa')->where(['id_kelas' => $classId, 'id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->get('kelas_siswa')->result();
            $studentIds = array_map(static function ($row) { return (int)$row->id_siswa; }, $students);
            $lines[] = '- Ringkasan wali kelas ' . $class->nama_kelas . ': ' . count($studentIds) . ' siswa.';
            if ($studentIds && $this->ci->db->table_exists('rapor_kehadiran')) {
                $attendance = $this->ci->db->select('SUM(sakit) sakit,SUM(izin) izin,SUM(alpa) alpa', false)->where_in('id_siswa', $studentIds)->get('rapor_kehadiran')->row();
                if ($attendance) $lines[] = '  Kehadiran: S=' . (int)$attendance->sakit . ', I=' . (int)$attendance->izin . ', A=' . (int)$attendance->alpa . '.';
            }
            if ($studentIds && $this->ci->db->table_exists('rm_nilai_akhir')) {
                $grades = $this->ci->db->select('AVG(nilai_akhir) nilai', false)->where_in('id_siswa', $studentIds)
                    ->where(['id_tp' => $period['id_tp'], 'id_smt' => $period['id_smt']])->get('rm_nilai_akhir')->row();
                if ($grades && $grades->nilai !== null) $lines[] = '  Rata-rata nilai KM: ' . round((float)$grades->nilai, 2) . '.';
            }
            if ($studentIds && $this->ci->db->table_exists('rapor_prestasi')) {
                $lines[] = '  Catatan prestasi siswa: ' . (int)$this->ci->db->where_in('id_siswa', $studentIds)->count_all_results('rapor_prestasi') . '.';
            }
            if ($studentIds && $this->ci->db->table_exists('rapor_naik')) {
                $lines[] = '  Siswa dinyatakan naik: ' . (int)$this->ci->db->where_in('id_siswa', $studentIds)->where('naik', 1)->count_all_results('rapor_naik') . '.';
            }
        }

        if (!$mapelIds && !$waliIds) $lines[] = '- Belum ada penugasan mapel/kelas pada periode aktif.';
        return ['context_block' => implode("\n", $lines), 'meta' => $meta];
    }
}
