<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Elearning_authorization.php';
require_once __DIR__ . '/../libraries/Elearning_jadwal_service.php';

/**
 * Api_v1_jadwal — timetable configuration, manual scheduling and CSP generator.
 */
class Api_v1_jadwal extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Jadwal_generator_model', 'generator');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Elearning_authorization', null, 'el_auth');
        $this->el_jadwal = new Elearning_jadwal_service($this->generator, $this->el_auth);
        $this->requireFeature('elearning', 'E-Learning & Penjadwalan');
    }

    protected function periode(): array { return $this->el_auth->period(); }
    protected function canManage($user): bool { return $this->api_policy->can('jadwal', 'manage', $user); }

    protected function scheduleRows(int $idTp, int $idSmt, ?int $classId = null, ?int $guruId = null): array
    {
        $this->db->select('j.*, mk.nama_kelas, mm.nama_mapel, mm.kode AS kode_mapel')->from('kelas_jadwal_mapel j')
            ->join('master_kelas mk', 'mk.id_kelas = j.id_kelas', 'left')->join('master_mapel mm', 'mm.id_mapel = j.id_mapel', 'left')
            ->where(['j.id_tp' => $idTp, 'j.id_smt' => $idSmt]);
        if ($classId) $this->db->where('j.id_kelas', $classId);
        $rows = $this->db->order_by('j.id_kelas')->order_by('j.id_hari')->order_by('j.jam_ke')->get()->result();
        $teacherMap = $this->generator->getTeacherMap($idTp, $idSmt);
        $out = [];
        foreach ($rows as $row) {
            $teacher = $teacherMap[(int)$row->id_kelas][(int)$row->id_mapel] ?? null;
            if ($guruId && (int)($teacher['id_guru'] ?? 0) !== $guruId) continue;
            $row->id_jadwal = (int)$row->id_jadwal; $row->id_kelas = (int)$row->id_kelas;
            $row->id_hari = (int)$row->id_hari; $row->jam_ke = (int)$row->jam_ke; $row->id_mapel = (int)$row->id_mapel;
            $row->id_guru = (int)($teacher['id_guru'] ?? 0); $row->nama_guru = $teacher['nama_guru'] ?? null;
            $out[] = $row;
        }
        return $out;
    }

    public function overview()
    {
        $user = $this->requireAuth(); $this->requirePermission('jadwal', 'view');
        $p = $this->periode(); $manage = $this->canManage($user); $guruId = $manage ? null : $this->el_auth->guruId($user);
        $classes = $this->db->select('id_kelas, nama_kelas, kode_kelas, level_id')->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->order_by('nama_kelas')->get('master_kelas')->result();
        $this->sendSuccess([
            'period' => $p, 'can_manage' => $manage, 'guru_id' => $manage ? 0 : $this->el_auth->guruId($user), 'classes' => $classes,
            'config' => $this->generator->getJadwalConfig($p['id_tp'], $p['id_smt']),
            'schedules' => $this->scheduleRows($p['id_tp'], $p['id_smt'], null, $guruId),
            'rules' => $manage ? $this->generator->getRules($p['id_tp'], $p['id_smt']) : [],
            'bobot' => $this->generator->getMapelBobot($p['id_tp'], $p['id_smt']),
            'guru' => $this->db->select('id_guru, nama_guru')->order_by('nama_guru')->get('master_guru')->result(),
            'conflicts' => $manage ? $this->generator->detectConflicts($p['id_tp'], $p['id_smt']) : ['total_conflicts' => 0, 'conflicts' => []],
        ], 'Data jadwal pelajaran berhasil dimuat.');
    }

    public function printInduk()
    {
        $user = $this->requireAuth();
        if (!$this->canManage($user)) $this->sendError(403, 'FORBIDDEN', 'Cetak jadwal induk hanya tersedia bagi pengelola jadwal.');
        $p = $this->periode();
        $classes = $this->db->select('id_kelas, nama_kelas, kode_kelas, level_id')
            ->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])
            ->order_by('nama_kelas')->get('master_kelas')->result();
        $this->sendSuccess([
            'period' => $p,
            'config' => $this->generator->getJadwalConfig($p['id_tp'], $p['id_smt']),
            'classes' => $classes,
            'schedules' => $this->scheduleRows($p['id_tp'], $p['id_smt']),
        ], 'Data cetak jadwal induk berhasil dimuat.');
    }

    public function schedules()
    {
        $user = $this->requireAuth(); $this->requirePermission('jadwal', 'view');
        $p = $this->periode(); $manage = $this->canManage($user);
        $this->sendSuccess(['items' => $this->scheduleRows($p['id_tp'], $p['id_smt'], (int)$this->input->get('id_kelas') ?: null, $manage ? null : $this->el_auth->guruId($user))], 'Jadwal berhasil dimuat.');
    }

    public function saveSlot()
    {
        $this->requirePostPermission('jadwal', 'manage');
        $in = $this->getJsonInput(); $p = $this->periode();
        $id = (int)($in['id_jadwal'] ?? 0); $classId = (int)($in['id_kelas'] ?? 0); $mapelId = (int)($in['id_mapel'] ?? 0);
        $day = (int)($in['id_hari'] ?? 0); $slot = (int)($in['jam_ke'] ?? 0);
        if ($classId <= 0 || $mapelId <= 0 || $day < 1 || $day > 7 || $slot < 1 || $slot > 12) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Kelas, mata pelajaran, hari, atau jam tidak valid.');
        }
        if (!$this->db->where(['id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('master_kelas')) $this->sendError(422, 'VALIDATION_ERROR', 'Kelas tidak valid.');
        if (!$this->db->where('id_mapel', $mapelId)->count_all_results('master_mapel')) $this->sendError(422, 'VALIDATION_ERROR', 'Mapel tidak valid.');
        $check = $this->el_jadwal->validateSlot($p['id_tp'], $p['id_smt'], $classId, $day, $slot, $mapelId, $id);
        if (empty($check['ok'])) $this->sendError(409, 'SCHEDULE_CONFLICT', $check['message']);
        if ($id > 0 && !$this->db->where(['id_jadwal' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('kelas_jadwal_mapel')) {
            $this->sendError(404, 'NOT_FOUND', 'Jadwal tidak ditemukan.');
        }
        $payload = ['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_kelas' => $classId, 'id_hari' => $day, 'jam_ke' => $slot, 'id_mapel' => $mapelId];
        $this->db->trans_begin();
        if ($id > 0) {
            $saved = $this->db->where('id_jadwal', $id)->update('kelas_jadwal_mapel', $payload);
        } else {
            $max = (int)$this->db->query('SELECT COALESCE(MAX(id_jadwal),0) AS m FROM kelas_jadwal_mapel')->row()->m;
            $payload['id_jadwal'] = $max + 1; $saved = $this->db->insert('kelas_jadwal_mapel', $payload); $id = $payload['id_jadwal'];
        }
        if ($saved === FALSE || $this->db->trans_status() === FALSE) {
            $this->db->trans_rollback();
            $this->sendError(500, 'SAVE_FAILED', 'Slot jadwal gagal disimpan.');
        }
        $this->db->trans_commit();
        $this->sendSuccess(['id_jadwal' => $id], 'Slot jadwal berhasil disimpan.', [], $id > 0 && empty($in['id_jadwal']) ? 201 : 200);
    }

    public function deleteSlot()
    {
        $this->requirePostPermission('jadwal', 'manage');
        $in = $this->getJsonInput(); $p = $this->periode(); $id = (int)($in['id_jadwal'] ?? 0);
        if (!$this->db->where(['id_jadwal' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->delete('kelas_jadwal_mapel')) $this->sendError(404, 'NOT_FOUND', 'Jadwal tidak ditemukan.');
        $this->sendSuccess(['id_jadwal' => $id], 'Slot jadwal berhasil dihapus.');
    }

    public function kbmConfig()
    {
        $this->requirePermission('jadwal', 'view'); $p = $this->periode();
        $items = $this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->get('kelas_jadwal_kbm')->result();
        foreach ($items as $item) {
            $breaks = @unserialize((string)$item->istirahat, ['allowed_classes' => false]);
            $item->istirahat = is_array($breaks) ? $breaks : [];
        }
        $this->sendSuccess(['items' => $items], 'Konfigurasi jam KBM berhasil dimuat.');
    }

    public function kbmConfigSave()
    {
        $this->requirePostPermission('jadwal', 'manage'); $in = $this->getJsonInput(); $p = $this->periode();
        $classId = (int)($in['id_kelas'] ?? 0); $duration = max(20, min(90, (int)($in['kbm_jam_pel'] ?? 45)));
        $start = (string)($in['kbm_jam_mulai'] ?? '07:15'); $count = max(1, min(12, (int)($in['kbm_jml_mapel_hari'] ?? 8)));
        if (!preg_match('/^\d{2}:\d{2}$/', $start)) $this->sendError(422, 'VALIDATION_ERROR', 'Format jam mulai harus HH:MM.');
        if (!$this->db->where(['id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('master_kelas')) $this->sendError(422, 'VALIDATION_ERROR', 'Kelas tidak valid.');
        $breaks = $in['istirahat'] ?? [['ist' => 4, 'dur' => 20], ['ist' => 7, 'dur' => 30]];
        if (is_string($breaks)) { $decoded = json_decode($breaks, true); $breaks = is_array($decoded) ? $decoded : []; }
        $clean = [];
        foreach ((array)$breaks as $item) $clean[] = ['ist' => max(1, (int)($item['ist'] ?? 0)), 'dur' => max(0, min(60, (int)($item['dur'] ?? 0)))];
        $exists = $this->db->get_where('kelas_jadwal_kbm', ['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_kelas' => $classId])->row();
        $payload = ['kbm_jam_pel' => $duration, 'kbm_jam_mulai' => $start, 'kbm_jml_mapel_hari' => $count, 'istirahat' => serialize($clean)];
        if ($exists) $this->db->where('id_kbm', $exists->id_kbm)->update('kelas_jadwal_kbm', $payload);
        else {
            $max = (int)$this->db->query('SELECT COALESCE(MAX(id_kbm),0) AS m FROM kelas_jadwal_kbm')->row()->m;
            $this->db->insert('kelas_jadwal_kbm', array_merge($payload, ['id_kbm' => $max + 1, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_kelas' => $classId]));
        }
        $this->sendSuccess(['id_kelas' => $classId], 'Konfigurasi jam KBM berhasil disimpan.');
    }

    public function configSave()
    {
        $this->requirePostPermission('jadwal', 'manage'); $in = $this->getJsonInput(); $p = $this->periode();
        $days = array_values(array_unique(array_filter(array_map('intval', (array)($in['hari_aktif'] ?? [])), static function ($d) { return $d >= 1 && $d <= 7; })));
        if (!$days) $this->sendError(422, 'VALIDATION_ERROR', 'Hari aktif wajib dipilih.');
        $start = (string)($in['jam_masuk'] ?? '07:15');
        if (!preg_match('/^\d{2}:\d{2}$/', $start)) $this->sendError(422, 'VALIDATION_ERROR', 'Format jam masuk harus HH:MM.');
        $breaks = (string)($in['istirahat_slots'] ?? '');
        if ($breaks !== '' && !preg_match('/^\d{1,2}:\d{1,2}(,\d{1,2}:\d{1,2})*$/', $breaks)) $this->sendError(422, 'VALIDATION_ERROR', 'Format istirahat harus jam:durasi, misalnya 4:20,7:30.');
        $ok = $this->generator->saveJadwalConfig($p['id_tp'], $p['id_smt'], [
            'hari_aktif' => implode(',', $days), 'jam_masuk' => $start,
            'durasi_mapel_menit' => (int)($in['durasi_mapel_menit'] ?? 45), 'jml_jam_hari' => (int)($in['jml_jam_hari'] ?? 8),
            'jml_jam_jumat' => (int)($in['jml_jam_jumat'] ?? 5), 'istirahat_slots' => (string)($in['istirahat_slots'] ?? ''),
        ]);
        if (!$ok) $this->sendError(500, 'SAVE_FAILED', 'Konfigurasi jadwal gagal disimpan.');
        $this->sendSuccess(['config' => $this->generator->getJadwalConfig($p['id_tp'], $p['id_smt'])], 'Konfigurasi jadwal berhasil disimpan.');
    }

    public function bobotSave()
    {
        $this->requirePostPermission('jadwal', 'manage'); $in = $this->getJsonInput(); $p = $this->periode();
        $items = (array)($in['bobot'] ?? []);
        if (!$items) $this->sendError(422, 'VALIDATION_ERROR', 'Data beban JP kosong.');
        foreach ($items as $item) {
            $mapelId = (int)($item['id_mapel'] ?? 0);
            if (!$this->db->where('id_mapel', $mapelId)->count_all_results('master_mapel')) $this->sendError(422, 'VALIDATION_ERROR', 'Mapel tidak ditemukan.');
            $allocation = (string)($item['alokasi_blok'] ?? '');
            if (!in_array($allocation, ['1', '2', '3', '4', '2+1', '2+2'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Alokasi blok tidak valid.');
        }
        if (!$this->generator->saveMapelBobot($p['id_tp'], $p['id_smt'], $items)) $this->sendError(500, 'SAVE_FAILED', 'Beban JP gagal disimpan.');
        $this->sendSuccess(['items' => $this->generator->getMapelBobot($p['id_tp'], $p['id_smt'])], 'Beban JP berhasil disimpan.');
    }

    public function bobotReset()
    {
        $this->requirePostPermission('jadwal', 'manage'); $p = $this->periode(); $this->generator->resetMapelBobot($p['id_tp'], $p['id_smt']);
        $this->sendSuccess(['items' => $this->generator->getMapelBobot($p['id_tp'], $p['id_smt'])], 'Beban JP direset ke standar kurikulum.');
    }

    public function rules()
    {
        $this->requirePermission('jadwal', 'manage'); $p = $this->periode();
        $this->sendSuccess(['items' => $this->generator->getRules($p['id_tp'], $p['id_smt'])], 'Aturan generator berhasil dimuat.');
    }

    public function ruleSave()
    {
        $this->requirePostPermission('jadwal', 'manage'); $in = $this->getJsonInput(); $p = $this->periode();
        $types = ['guru_hari_off', 'guru_max_jam_hari', 'mapel_jam_pagi', 'locked_slot', 'khusus_ruang'];
        $type = (string)($in['rule_type'] ?? ''); $target = trim((string)($in['target_value'] ?? '')); $guruId = (int)($in['id_guru'] ?? 0);
        if (!in_array($type, $types, true) || $target === '') $this->sendError(422, 'VALIDATION_ERROR', 'Tipe aturan dan nilai target wajib valid.');
        if (in_array($type, ['guru_hari_off', 'guru_max_jam_hari', 'mapel_jam_pagi'], true) && $guruId <= 0) $this->sendError(422, 'VALIDATION_ERROR', 'Guru wajib dipilih untuk aturan ini.');
        if ($type === 'guru_hari_off' && ($target < 1 || $target > 7)) $this->sendError(422, 'VALIDATION_ERROR', 'Hari harus antara 1 dan 7.');
        if (in_array($type, ['guru_max_jam_hari', 'mapel_jam_pagi'], true) && ($target < 1 || $target > 12)) $this->sendError(422, 'VALIDATION_ERROR', 'Batas jam harus antara 1 dan 12.');
        if ($type === 'locked_slot' && !preg_match('/^[1-7][:]([1-9]|1[0-2])$/', $target)) $this->sendError(422, 'VALIDATION_ERROR', 'Slot terkunci harus menggunakan format hari:jam, misalnya 1:1.');
        if ($type === 'khusus_ruang') {
            if (!preg_match('/^(\d+)[:](.+)$/', $target, $match) || !$this->db->where('id_mapel', (int)$match[1])->count_all_results('master_mapel')) $this->sendError(422, 'VALIDATION_ERROR', 'Aturan ruang harus menggunakan format id_mapel:nama_ruang.');
        }
        if ($guruId > 0 && !$this->db->where('id_guru', $guruId)->count_all_results('master_guru')) $this->sendError(422, 'VALIDATION_ERROR', 'Guru tidak ditemukan.');
        if (!$this->generator->addRule($p['id_tp'], $p['id_smt'], $guruId, $type, $target, (string)($in['keterangan'] ?? ''))) $this->sendError(500, 'SAVE_FAILED', 'Aturan gagal disimpan.');
        $this->sendSuccess(['items' => $this->generator->getRules($p['id_tp'], $p['id_smt'])], 'Aturan generator berhasil disimpan.', [], 201);
    }

    public function ruleDelete()
    {
        $this->requirePostPermission('jadwal', 'manage'); $p = $this->periode(); $id = (int)($this->getJsonInput()['id'] ?? 0);
        if (!$this->db->where(['id' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->delete('jadwal_generator_rules')) $this->sendError(404, 'NOT_FOUND', 'Aturan tidak ditemukan.');
        $this->sendSuccess(['id' => $id], 'Aturan generator berhasil dihapus.');
    }

    public function availability()
    {
        $user = $this->requireAuth(); $this->requirePermission('jadwal', 'view_own'); $p = $this->periode();
        $guruId = $this->canManage($user) ? ((int)$this->input->get('id_guru') ?: null) : $this->el_auth->guruId($user);
        $this->sendSuccess(['items' => $this->generator->getGuruAvailability($p['id_tp'], $p['id_smt'], $guruId), 'can_manage' => $this->canManage($user)], 'Ketersediaan guru berhasil dimuat.');
    }

    public function availabilitySave()
    {
        $user = $this->requirePostPermission('jadwal', 'view_own'); $in = $this->getJsonInput(); $p = $this->periode();
        $manage = $this->canManage($user); $guruId = (int)($in['id_guru'] ?? 0);
        if (!$manage) $guruId = $this->el_auth->guruId($user);
        $day = (int)($in['id_hari'] ?? 0); $slot = (int)($in['jam_ke'] ?? 0) ?: null; $status = (string)($in['status'] ?? 'tidak_bisa');
        if ($guruId <= 0 || $day < 1 || $day > 7 || !in_array($status, ['bersedia', 'tidak_bisa'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Data ketersediaan tidak valid.');
        if ($slot !== null && ($slot < 1 || $slot > 12)) $this->sendError(422, 'VALIDATION_ERROR', 'Jam tidak valid.');
        if (!$this->db->where('id_guru', $guruId)->count_all_results('master_guru')) $this->sendError(422, 'VALIDATION_ERROR', 'Guru tidak ditemukan.');
        $ok = $this->generator->addGuruAvailability($p['id_tp'], $p['id_smt'], $guruId, $day, $slot, $status, (string)($in['alasan'] ?? ''));
        if (!$ok) $this->sendError(500, 'SAVE_FAILED', 'Ketersediaan gagal disimpan.');
        $this->sendSuccess(['items' => $this->generator->getGuruAvailability($p['id_tp'], $p['id_smt'], $manage ? null : $guruId)], 'Ketersediaan guru berhasil disimpan.', [], 201);
    }

    public function availabilityDelete()
    {
        $user = $this->requirePostPermission('jadwal', 'view_own'); $p = $this->periode(); $id = (int)($this->getJsonInput()['id'] ?? 0);
        $row = $this->db->get_where('jadwal_guru_availability', ['id' => $id])->row();
        if (!$row || (int)$row->id_tp !== $p['id_tp'] || (int)$row->id_smt !== $p['id_smt']) $this->sendError(404, 'NOT_FOUND', 'Ketersediaan tidak ditemukan.');
        if (!$this->canManage($user) && (int)$row->id_guru !== $this->el_auth->guruId($user)) $this->sendError(403, 'FORBIDDEN', 'Anda hanya dapat menghapus ketersediaan sendiri.');
        $this->db->where('id', $id)->delete('jadwal_guru_availability');
        $this->sendSuccess(['id' => $id], 'Ketersediaan guru berhasil dihapus.');
    }

    public function preview()
    {
        $this->requirePostPermission('jadwal', 'manage'); $p = $this->periode();
        $result = $this->el_jadwal->preview($p['id_tp'], $p['id_smt'], $this->getJsonInput());
        if (empty($result['status'])) $this->sendError(422, 'GENERATOR_FAILED', $result['message']);
        $this->sendSuccess($result, 'Pratinjau jadwal berhasil dibuat tanpa menyimpan perubahan.');
    }

    public function generate()
    {
        $this->requirePostPermission('jadwal', 'manage'); $p = $this->periode();
        $result = $this->el_jadwal->apply($p['id_tp'], $p['id_smt'], $this->getJsonInput());
        if (empty($result['status'])) $this->sendError(422, 'GENERATOR_FAILED', $result['message']);
        $this->sendSuccess($result, $result['message']);
    }

    public function clear()
    {
        $this->requirePostPermission('jadwal', 'manage'); $p = $this->periode();
        $this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->delete('kelas_jadwal_mapel');
        $this->sendSuccess(['cleared' => true], 'Seluruh jadwal periode aktif berhasil dikosongkan.');
    }
}
