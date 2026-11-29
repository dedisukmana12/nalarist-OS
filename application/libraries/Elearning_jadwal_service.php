<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Clean preview/apply CSP timetable service. The legacy generator model remains
 * the source for configuration, assignments and curriculum load.
 */
class Elearning_jadwal_service
{
    protected $ci;
    protected $generator;
    protected $auth;

    public function __construct($generator, $auth)
    {
        $this->ci =& get_instance();
        $this->generator = $generator;
        $this->auth = $auth;
    }

    public function preview(int $idTp, int $idSmt, array $options = []): array
    {
        $config = $this->generator->getJadwalConfig($idTp, $idSmt);
        $days = array_values(array_unique(array_filter(array_map('intval', (array)($options['hari_aktif'] ?? explode(',', $config->hari_aktif))), static function ($day) { return $day >= 1 && $day <= 7; })));
        sort($days);
        $maxJam = max(4, min(12, (int)($options['max_jam_hari'] ?? $config->jml_jam_hari)));
        $maxFriday = max(3, min(8, (int)($options['jml_jam_jumat'] ?? ($config->jml_jam_jumat ?? 5))));
        if (!$days) return ['status' => false, 'message' => 'Pilih minimal satu hari aktif.'];

        $requestedClasses = array_values(array_unique(array_filter(array_map('intval', (array)($options['class_ids'] ?? [])), static function ($id) { return $id > 0; })));
        $classes = $this->ci->db->select('id_kelas, nama_kelas')
            ->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->order_by('nama_kelas')->get('master_kelas')->result();
        if ($requestedClasses) {
            $allowedClasses = array_flip($requestedClasses);
            $classes = array_values(array_filter($classes, static function ($class) use ($allowedClasses) { return isset($allowedClasses[(int)$class->id_kelas]); }));
        }
        if (!$classes) return ['status' => false, 'message' => 'Tidak ada kelas pada periode aktif.'];
        $classIds = array_map(static function ($class) { return (int)$class->id_kelas; }, $classes);
        $assignments = array_values(array_filter($this->generator->getGuruMapelAssignments($idTp, $idSmt), static function ($assignment) use ($classIds) {
            return in_array((int)$assignment['id_kelas'], $classIds, true);
        }));
        if (!$assignments) return ['status' => false, 'message' => 'Belum ada penugasan guru pengampu mapel.'];
        $bobotRows = $this->curriculumBobot($idTp, $idSmt);
        $bobot = [];
        foreach ($bobotRows as $row) $bobot[(int)$row->id_mapel] = $row;
        $mapelNames = [];
        foreach ($this->ci->db->select('id_mapel, nama_mapel')->get('master_mapel')->result() as $row) $mapelNames[(int)$row->id_mapel] = $row->nama_mapel;

        $rules = $this->generator->getRules($idTp, $idSmt);
        $offDays = []; $offSlots = []; $locked = [1 => [1 => true]]; $maxTeacherDay = []; $morningLimit = []; $roomByMapel = [];
        foreach ($rules as $rule) {
            $type = (string)$rule->rule_type;
            $target = (string)$rule->target_value;
            if ($type === 'guru_hari_off' && $rule->id_guru) $offDays[(int)$rule->id_guru][] = (int)$target;
            elseif ($type === 'guru_max_jam_hari' && $rule->id_guru) $maxTeacherDay[(int)$rule->id_guru] = max(1, min(12, (int)$target));
            elseif ($type === 'mapel_jam_pagi' && $rule->id_guru) $morningLimit[(int)$rule->id_guru] = max(1, min(12, (int)$target));
            elseif ($type === 'locked_slot' && preg_match('/^(\d+)[:](\d+)$/', $target, $match)) $locked[(int)$match[1]][(int)$match[2]] = true;
            elseif ($type === 'khusus_ruang' && preg_match('/^(\d+)[:](.+)$/', $target, $match)) $roomByMapel[(int)$match[1]] = trim($match[2]);
        }
        foreach ($this->generator->getGuruAvailability($idTp, $idSmt) as $availability) {
            if ($availability->status !== 'tidak_bisa') continue;
            $guruId = (int)$availability->id_guru; $day = (int)$availability->id_hari;
            if ($availability->jam_ke === null || (int)$availability->jam_ke === 0) $offDays[$guruId][] = $day;
            else $offSlots[$guruId][$day][(int)$availability->jam_ke] = true;
        }

        $tasks = []; $teacherLoad = [];
        foreach ($assignments as $assignment) {
            $mapelId = (int)$assignment['id_mapel']; $classId = (int)$assignment['id_kelas']; $guruId = (int)$assignment['id_guru'];
            $load = $bobot[$mapelId] ?? null;
            $jp = max(1, min(8, (int)($load->beban_jp ?? 2)));
            $allocation = (string)($load->alokasi_blok ?? (string)$jp);
            if ($jp === 4 && $allocation === '2+2') $blocks = [2, 2];
            elseif ($jp === 3 && $allocation === '2+1') $blocks = [2, 1];
            else $blocks = [$jp];
            foreach ($blocks as $index => $duration) {
                $tasks[] = [
                    'id_kelas' => $classId, 'nama_kelas' => (string)$this->className($classes, $classId),
                    'id_mapel' => $mapelId, 'nama_mapel' => (string)($mapelNames[$mapelId] ?? $assignment['nama_mapel'] ?? 'Mapel'),
                    'id_guru' => $guruId, 'nama_guru' => (string)$assignment['nama_guru'],
                    'durasi' => $duration, 'group' => $classId . '_' . $mapelId, 'session' => $index,
                    'ruang' => (string)($roomByMapel[$mapelId] ?? ''),
                ];
                $teacherLoad[$guruId] = ($teacherLoad[$guruId] ?? 0) + $duration;
            }
        }
        usort($tasks, static function ($a, $b) use ($teacherLoad) {
            $byLoad = ($teacherLoad[$b['id_guru']] ?? 0) <=> ($teacherLoad[$a['id_guru']] ?? 0);
            if ($byLoad !== 0) return $byLoad;
            $byDuration = $b['durasi'] <=> $a['durasi'];
            if ($byDuration !== 0) return $byDuration;
            return ($a['id_kelas'] <=> $b['id_kelas']) ?: ($a['id_mapel'] <=> $b['id_mapel']);
        });

        $classBusy = []; $teacherBusy = []; $teacherDayLoad = []; $groupDays = []; $roomBusy = []; $placed = []; $unassigned = [];
        foreach ($tasks as $task) {
            $best = null; $bestCost = PHP_INT_MAX;
            foreach ($days as $day) {
                if (in_array($day, $offDays[$task['id_guru']] ?? [], true)) continue;
                if (in_array($day, $groupDays[$task['group']] ?? [], true)) continue;
                $limit = $day === 5 ? $maxFriday : $maxJam;
                $teacherLimit = $maxTeacherDay[$task['id_guru']] ?? $limit;
                if (($teacherDayLoad[$task['id_guru']][$day] ?? 0) + $task['durasi'] > $teacherLimit) continue;
                for ($start = 1; $start <= $limit - $task['durasi'] + 1; $start++) {
                    if (!$this->fits($task, $day, $start, $limit, $classBusy, $teacherBusy, $locked, $offSlots)) continue;
                    $room = (string)$task['ruang'];
                    $roomBusyHere = false;
                    if ($room !== '') {
                        for ($offset = 0; $offset < $task['durasi']; $offset++) {
                            if (isset($roomBusy[$room][$day][$start + $offset])) { $roomBusyHere = true; break; }
                        }
                    }
                    if ($roomBusyHere) continue;
                    $used = array_keys($classBusy[$task['id_kelas']][$day] ?? []);
                    $ideal = $used ? max($used) + 1 : ($day === 1 ? 2 : 1);
                    $morningCost = isset($morningLimit[$task['id_guru']]) && $start > $morningLimit[$task['id_guru']] ? 500 : 0;
                    $cost = abs($start - $ideal) * 100 + count($used) * 2 + $day + $morningCost;
                    if ($cost < $bestCost) { $bestCost = $cost; $best = [$day, $start]; }
                }
            }
            if (!$best) { $unassigned[] = $task; continue; }
            [$day, $start] = $best;
            for ($offset = 0; $offset < $task['durasi']; $offset++) {
                $slot = $start + $offset;
                $classBusy[$task['id_kelas']][$day][$slot] = $task;
                $teacherBusy[$task['id_guru']][$day][$slot] = $task;
            }
            $teacherDayLoad[$task['id_guru']][$day] = ($teacherDayLoad[$task['id_guru']][$day] ?? 0) + $task['durasi'];
            $groupDays[$task['group']][] = $day;
            if ($task['ruang'] !== '') {
                for ($offset = 0; $offset < $task['durasi']; $offset++) $roomBusy[$task['ruang']][$day][$start + $offset] = $task;
            }
            for ($offset = 0; $offset < $task['durasi']; $offset++) {
                $placed[] = [
                    'id_tp' => $idTp, 'id_smt' => $idSmt, 'id_kelas' => $task['id_kelas'],
                    'nama_kelas' => $task['nama_kelas'], 'id_hari' => $day, 'jam_ke' => $start + $offset,
                    'id_mapel' => $task['id_mapel'], 'nama_mapel' => $task['nama_mapel'],
                    'id_guru' => $task['id_guru'], 'nama_guru' => $task['nama_guru'], 'ruang' => $task['ruang'],
                ];
            }
        }
        usort($placed, static function ($a, $b) { return ($a['id_kelas'] <=> $b['id_kelas']) ?: ($a['id_hari'] <=> $b['id_hari']) ?: ($a['jam_ke'] <=> $b['jam_ke']); });
        return [
            'status' => true, 'rows' => $placed, 'unassigned' => $unassigned,
            'total_generated' => count($placed), 'total_classes' => count($classes),
            'config' => ['hari_aktif' => $days, 'max_jam_hari' => $maxJam, 'jml_jam_jumat' => $maxFriday],
            'class_ids' => $classIds,
        ];
    }

    protected function curriculumBobot(int $idTp, int $idSmt): array
    {
        $saved = [];
        foreach ($this->ci->db->select('id_mapel, beban_jp, alokasi_blok')->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->get('jadwal_mapel_bobot')->result() as $row) {
            $saved[(int)$row->id_mapel] = $row;
        }
        $rows = [];
        foreach ($this->ci->db->select('id_mapel, nama_mapel')->get('master_mapel')->result() as $mapel) {
            $id = (int)$mapel->id_mapel;
            if (isset($saved[$id])) { $rows[] = $saved[$id]; continue; }
            $name = strtolower((string)$mapel->nama_mapel);
            $core = strpos($name, 'matematika') !== false || strpos($name, 'bahasa indonesia') !== false || strpos($name, 'bahasa inggris') !== false;
            $rows[] = (object)['id_mapel' => $id, 'beban_jp' => $core ? 4 : 2, 'alokasi_blok' => $core ? '2+2' : '2'];
        }
        return $rows;
    }

    protected function fits(array $task, int $day, int $start, int $limit, array $classBusy, array $teacherBusy, array $locked, array $offSlots): bool
    {
        if ($start + $task['durasi'] - 1 > $limit) return false;
        for ($offset = 0; $offset < $task['durasi']; $offset++) {
            $slot = $start + $offset;
            if (isset($locked[$day][$slot]) || isset($classBusy[$task['id_kelas']][$day][$slot]) || isset($teacherBusy[$task['id_guru']][$day][$slot]) || isset($offSlots[$task['id_guru']][$day][$slot])) return false;
        }
        return true;
    }

    protected function className(array $classes, int $id): string
    {
        foreach ($classes as $row) if ((int)$row->id_kelas === $id) return (string)$row->nama_kelas;
        return 'Kelas ' . $id;
    }

    public function apply(int $idTp, int $idSmt, array $options = []): array
    {
        $preview = $this->preview($idTp, $idSmt, $options);
        if (empty($preview['status'])) return $preview;
        if (!$preview['rows']) return ['status' => false, 'message' => 'Generator tidak menghasilkan jadwal. Periksa penugasan dan aturan ketersediaan.', 'preview' => $preview];
        if (!empty($preview['unassigned']) && empty($options['allow_partial'])) return ['status' => false, 'message' => 'Sebagian mapel belum dapat ditempatkan. Tinjau pratinjau atau izinkan penerapan parsial.', 'preview' => $preview];
        $this->ci->db->trans_begin();
        $this->ci->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt]);
        if (!empty($preview['class_ids'])) $this->ci->db->where_in('id_kelas', $preview['class_ids']);
        $this->ci->db->delete('kelas_jadwal_mapel');
        $max = (int)$this->ci->db->query('SELECT COALESCE(MAX(id_jadwal),0) AS m FROM kelas_jadwal_mapel')->row()->m;
        foreach ($preview['rows'] as $index => $row) {
            $row['id_jadwal'] = $max + $index + 1;
            unset($row['nama_kelas'], $row['nama_mapel'], $row['id_guru'], $row['nama_guru'], $row['ruang']);
            $this->ci->db->insert('kelas_jadwal_mapel', $row);
        }
        $config = $this->generator->getJadwalConfig($idTp, $idSmt);
        foreach ($this->ci->db->select('id_kelas')->where(['id_tp' => $idTp, 'id_smt' => $idSmt])->get('master_kelas')->result() as $class) {
            $classId = (int)$class->id_kelas;
            if (!empty($preview['class_ids']) && !in_array($classId, $preview['class_ids'], true)) continue;
            $exists = $this->ci->db->get_where('kelas_jadwal_kbm', ['id_tp' => $idTp, 'id_smt' => $idSmt, 'id_kelas' => $classId])->row();
            $payload = ['kbm_jam_pel' => (int)$config->durasi_mapel_menit, 'kbm_jam_mulai' => substr((string)$config->jam_masuk, 0, 5), 'kbm_jml_mapel_hari' => (int)$preview['config']['max_jam_hari'], 'istirahat' => serialize([['ist' => 4, 'dur' => 20], ['ist' => 7, 'dur' => 30]])];
            if ($exists) $this->ci->db->where('id_kbm', $exists->id_kbm)->update('kelas_jadwal_kbm', $payload);
            else {
                $maxKbm = (int)$this->ci->db->query('SELECT COALESCE(MAX(id_kbm),0) AS m FROM kelas_jadwal_kbm')->row()->m;
                $this->ci->db->insert('kelas_jadwal_kbm', array_merge($payload, ['id_kbm' => $maxKbm + 1, 'id_tp' => $idTp, 'id_smt' => $idSmt, 'id_kelas' => $classId]));
            }
        }
        if ($this->ci->db->trans_status() === FALSE) { $this->ci->db->trans_rollback(); return ['status' => false, 'message' => 'Jadwal gagal disimpan.']; }
        $this->ci->db->trans_commit();
        return [
            'status' => true, 'total_generated' => $preview['total_generated'], 'total_classes' => $preview['total_classes'],
            'unassigned' => $preview['unassigned'], 'conflicts_count' => $this->generator->detectConflicts($idTp, $idSmt)['total_conflicts'],
            'message' => 'Jadwal berhasil diterapkan tanpa bentrok guru/kelas.',
        ];
    }

    public function validateSlot(int $idTp, int $idSmt, int $classId, int $day, int $slot, int $mapelId, int $excludeId = 0): array
    {
        if ($day < 1 || $day > 7 || $slot < 1 || $slot > 12) return ['ok' => false, 'message' => 'Hari/jam tidak valid.'];
        $this->ci->db->where(['id_tp' => $idTp, 'id_smt' => $idSmt, 'id_kelas' => $classId, 'id_hari' => $day, 'jam_ke' => $slot]);
        if ($excludeId > 0) $this->ci->db->where('id_jadwal <>', $excludeId);
        if ($this->ci->db->count_all_results('kelas_jadwal_mapel') > 0) return ['ok' => false, 'message' => 'Kelas sudah memiliki mapel pada slot ini.'];
        $teacherMap = $this->generator->getTeacherMap($idTp, $idSmt);
        $guruId = (int)($teacherMap[$classId][$mapelId]['id_guru'] ?? 0);
        if ($guruId <= 0) return ['ok' => false, 'message' => 'Guru pengampu mapel belum ditetapkan.'];
        foreach ($this->ci->db->select('id_kelas, id_mapel')->where(['id_tp' => $idTp, 'id_smt' => $idSmt, 'id_hari' => $day, 'jam_ke' => $slot])->get('kelas_jadwal_mapel')->result() as $row) {
            $otherGuru = (int)($teacherMap[(int)$row->id_kelas][(int)$row->id_mapel]['id_guru'] ?? 0);
            if ($otherGuru === $guruId) return ['ok' => false, 'message' => 'Guru pengampu bentrok dengan kelas lain pada slot ini.'];
        }
        return ['ok' => true, 'id_guru' => $guruId];
    }
}
