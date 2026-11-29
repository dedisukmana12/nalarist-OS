<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Elearning_authorization.php';
require_once __DIR__ . '/../libraries/Elearning_html_sanitizer.php';

/**
 * Api_v1_elearning — materials, assignments, submissions, daily grades and notes.
 */
class Api_v1_elearning extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('upload', null, 'upload');
        $this->load->library('Elearning_authorization', null, 'el_auth');
        $this->load->library('Elearning_html_sanitizer', null, 'html_sanitizer');
        $this->requireFeature('elearning', 'E-Learning & Penjadwalan');
    }

    protected function periode(): array { return $this->el_auth->period(); }
    protected function canManage($user): bool { return $this->el_auth->isManager($user); }

    protected function contextOptions($user): array
    {
        $p = $this->periode(); $manage = $this->canManage($user); $guruId = $manage ? 0 : $this->el_auth->guruId($user);
        $assignments = $this->el_auth->assignments($p['id_tp'], $p['id_smt']);
        $classIds = []; $mapelIds = [];
        foreach ($assignments as $row) {
            if ((int)$row['id_guru'] !== $guruId) continue;
            $classIds[] = (int)$row['id_kelas']; $mapelIds[] = (int)$row['id_mapel'];
        }
        $classIds = array_values(array_unique($classIds)); $mapelIds = array_values(array_unique($mapelIds));
        $classes = $this->db->select('id_kelas, nama_kelas, kode_kelas')->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']]);
        if (!$manage) $this->db->where_in('id_kelas', $classIds ?: [0]);
        $classes = $this->db->order_by('nama_kelas')->get('master_kelas')->result();
        $mapels = $this->db->select('id_mapel, nama_mapel, kode')->where('status', 1);
        if (!$manage) $this->db->where_in('id_mapel', $mapelIds ?: [0]);
        $mapels = $this->db->order_by('nama_mapel')->get('master_mapel')->result();
        return ['period' => $p, 'classes' => $classes, 'mapels' => $mapels, 'assignments' => $assignments, 'can_manage' => $manage, 'guru_id' => $guruId];
    }

    public function overview()
    {
        $user = $this->requireAuth(); $this->requirePermission('elearning', 'teach');
        $options = $this->contextOptions($user); $p = $options['period'];
        $this->db->from('kelas_materi km')->where(['km.id_tp' => $p['id_tp'], 'km.id_smt' => $p['id_smt']]);
        if (!$options['can_manage']) $this->db->where('km.id_guru', $options['guru_id'] > 0 ? $options['guru_id'] : -1);
        $total = (int)$this->db->count_all_results();
        $this->db->from('kelas_materi km')->where(['km.id_tp' => $p['id_tp'], 'km.id_smt' => $p['id_smt'], 'km.jenis' => 2]);
        if (!$options['can_manage']) $this->db->where('km.id_guru', $options['guru_id'] > 0 ? $options['guru_id'] : -1);
        $assignments = (int)$this->db->count_all_results();
        $this->sendSuccess(array_merge($options, [
            'stats' => ['total_materi' => $total, 'total_tugas' => $assignments],
        ]), 'E-Learning berhasil dimuat.');
    }

    protected function materialQuery(array $filters, bool $ownOnly, int $guruId)
    {
        $p = $this->periode();
        $this->db->from('kelas_materi km')->join('master_mapel mm', 'mm.id_mapel = km.id_mapel', 'left')
            ->join('master_guru mg', 'mg.id_guru = km.id_guru', 'left')
            ->where(['km.id_tp' => $p['id_tp'], 'km.id_smt' => $p['id_smt']]);
        if ($ownOnly) $this->db->where('km.id_guru', $guruId > 0 ? $guruId : -1);
        if (!empty($filters['id_mapel'])) $this->db->where('km.id_mapel', (int)$filters['id_mapel']);
        if (!empty($filters['jenis'])) $this->db->where('km.jenis', (int)$filters['jenis']);
        if (isset($filters['status']) && $filters['status'] !== '') $this->db->where('km.status', (int)$filters['status']);
        if (!empty($filters['id_kelas'])) $this->db->where('EXISTS (SELECT 1 FROM kelas_jadwal_materi kjm WHERE kjm.id_materi = km.id_materi AND kjm.id_kelas = ' . (int)$filters['id_kelas'] . ')', null, false);
        if (!empty($filters['search'])) $this->db->group_start()->like('km.judul_materi', $filters['search'])->or_like('km.kode_materi', $filters['search'])->group_end();
    }

    public function materials()
    {
        $user = $this->requireAuth(); $this->requirePermission('elearning', 'teach');
        $manage = $this->canManage($user); $guruId = $this->el_auth->guruId($user); $pag = $this->paginationParams();
        $filters = ['id_mapel' => (int)$this->input->get('id_mapel'), 'id_kelas' => (int)$this->input->get('id_kelas'), 'jenis' => (int)$this->input->get('jenis'), 'status' => $this->input->get('status'), 'search' => $pag['search']];
        $this->materialQuery($filters, !$manage, $guruId); $total = (int)$this->db->count_all_results();
        $this->materialQuery($filters, !$manage, $guruId);
        $sort = strtolower((string)$this->input->get('sort_by')) === 'judul_materi' ? 'km.judul_materi' : 'km.id_materi';
        $items = $this->db->select('km.id_materi, km.kode_materi, km.id_guru, km.id_mapel, km.judul_materi, km.file, km.link_file, km.tgl_mulai, km.status, km.jenis, km.youtube, mm.nama_mapel, mg.nama_guru')->order_by($sort, $pag['sort_dir'])->limit($pag['per_page'], $pag['offset'])->get()->result();
        $ids = array_map(static function ($row) { return (int)$row->id_materi; }, $items);
        $schedules = $ids ? $this->db->select('id_materi, id_kelas, jadwal_materi, id_kjm')->where_in('id_materi', $ids)->get('kelas_jadwal_materi')->result() : [];
        foreach ($items as $item) {
            $item->id_materi = (int)$item->id_materi; $item->id_guru = (int)$item->id_guru; $item->id_mapel = (int)$item->id_mapel;
            $item->kelas_list = array_values(array_map(static function ($row) { return ['id_kelas' => (int)$row->id_kelas, 'jadwal_materi' => $row->jadwal_materi, 'id_kjm' => $row->id_kjm]; }, array_filter($schedules, static function ($row) use ($item) { return (int)$row->id_materi === (int)$item->id_materi; })));
        }
        $this->sendSuccess(['items' => $items], 'Materi & tugas berhasil dimuat.', $this->paginationMeta($pag, $total));
    }

    public function materialDetail()
    {
        $user = $this->requireAuth(); $this->requirePermission('elearning', 'teach');
        $id = (int)$this->input->get('id_materi'); $p = $this->periode(); $row = $this->db->get_where('kelas_materi', ['id_materi' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Materi tidak ditemukan.');
        if (!$this->el_auth->ownsMaterial($user, $row)) $this->sendError(403, 'FORBIDDEN', 'Materi ini bukan milik Anda.');
        $row->schedules = $this->db->where(['id_materi' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->get('kelas_jadwal_materi')->result();
        $row->class_ids = $this->el_auth->classIds($row->materi_kelas);
        $row->isi_materi = $this->html_sanitizer->clean((string)$row->isi_materi);
        $this->sendSuccess($row, 'Detail materi berhasil dimuat.');
    }

    protected function uploadAttachment(): ?string
    {
        if (empty($_FILES['lampiran']) || (int)$_FILES['lampiran']['error'] !== UPLOAD_ERR_OK) return null;
        $file = $_FILES['lampiran'];
        if ((int)$file['size'] > 20 * 1024 * 1024) $this->sendError(422, 'VALIDATION_ERROR', 'Ukuran lampiran maksimal 20 MB.');
        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'jpg', 'jpeg', 'png', 'mp3', 'mp4', 'zip'];
        if (!in_array($extension, $allowed, true)) $this->sendError(422, 'VALIDATION_ERROR', 'Ekstensi lampiran tidak diizinkan.');
        $dir = 'uploads/elearning/materi';
        if (!is_dir(FCPATH . $dir) && !@mkdir(FCPATH . $dir, 0755, true)) $this->sendError(500, 'UPLOAD_FAILED', 'Folder lampiran tidak dapat dibuat.');
        $this->upload->initialize(['upload_path' => FCPATH . $dir, 'allowed_types' => implode('|', $allowed), 'max_size' => 20480, 'encrypt_name' => true, 'file_ext_tolower' => true]);
        if (!$this->upload->do_upload('lampiran')) $this->sendError(422, 'UPLOAD_FAILED', trim(strip_tags($this->upload->display_errors())));
        $data = $this->upload->data();
        return $dir . '/' . $data['file_name'];
    }

    protected function removeAttachment(?string $path): void
    {
        $this->removeStoredFile($path, 'uploads/elearning/materi/');
    }

    protected function removeStoredFile(?string $path, string $prefix): void
    {
        if (!$path || strncmp($path, $prefix, strlen($prefix)) !== 0 || strpos($path, '..') !== false) return;
        $full = FCPATH . $path; if (is_file($full)) @unlink($full);
    }

    protected function deleteLogsForSchedules(array $scheduleIds): array
    {
        if (!$scheduleIds) return [];
        $files = array_column($this->db->select('file')->where_in('id_materi', $scheduleIds)->get('log_materi')->result(), 'file');
        $this->db->where_in('id_materi', $scheduleIds)->delete('log_materi');
        return $files;
    }

    public function materialSave()
    {
        $user = $this->requirePostPermission('elearning', 'teach'); $in = $this->getJsonInput(); $p = $this->periode();
        $id = (int)($in['id_materi'] ?? 0); $existing = $id > 0 ? $this->db->get_where('kelas_materi', ['id_materi' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row() : null;
        if ($id > 0 && !$existing) $this->sendError(404, 'NOT_FOUND', 'Materi tidak ditemukan.');
        if ($existing && !$this->el_auth->ownsMaterial($user, $existing)) $this->sendError(403, 'FORBIDDEN', 'Materi ini bukan milik Anda.');
        $title = trim((string)($in['judul_materi'] ?? '')); $content = (string)($in['isi_materi'] ?? ''); $mapelId = (int)($in['id_mapel'] ?? 0); $type = (int)($in['jenis'] ?? 1);
        $errors = [];
        if (mb_strlen($title) < 3) $errors['judul_materi'] = ['Judul minimal 3 karakter.'];
        if (trim(strip_tags($content)) === '') $errors['isi_materi'] = ['Isi materi wajib diisi.'];
        if (!$this->db->where('id_mapel', $mapelId)->count_all_results('master_mapel')) $errors['id_mapel'] = ['Mapel tidak valid.'];
        if (!in_array($type, [1, 2], true)) $errors['jenis'] = ['Jenis harus materi atau tugas.'];
        $classIds = array_values(array_unique(array_filter(array_map('intval', (array)($in['class_ids'] ?? [])), static function ($v) { return $v > 0; })));
        if (!$classIds && $existing) $classIds = $this->el_auth->classIds($existing->materi_kelas);
        if (!$classIds) $errors['class_ids'] = ['Pilih minimal satu kelas.'];
        foreach ($classIds as $classId) {
            if (!$this->db->where(['id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('master_kelas')) $errors['class_ids'] = ['Kelas tidak valid.'];
            if (!$this->el_auth->ownsClassSubject($user, $classId, $mapelId)) $this->sendError(403, 'FORBIDDEN', 'Anda tidak mengampu kelas/mapel ini.');
        }
        if ($errors) $this->sendError(422, 'VALIDATION_ERROR', 'Data materi tidak valid.', $errors);
        $guruId = $this->canManage($user) ? (int)($in['id_guru'] ?? 0) : $this->el_auth->guruId($user);
        if ($guruId <= 0) {
            foreach ($this->el_auth->assignments($p['id_tp'], $p['id_smt']) as $assignment) if ((int)$assignment['id_mapel'] === $mapelId && in_array((int)$assignment['id_kelas'], $classIds, true)) { $guruId = (int)$assignment['id_guru']; break; }
        }
        if ($guruId <= 0 || !$this->db->where('id_guru', $guruId)->count_all_results('master_guru')) $this->sendError(422, 'VALIDATION_ERROR', 'Guru pengampu tidak valid.');
        foreach ($classIds as $classId) if (!$this->el_auth->teacherAssigned($guruId, $classId, $mapelId)) $this->sendError(422, 'VALIDATION_ERROR', 'Guru pengampu tidak ditugaskan pada seluruh kelas/mapel ini.');
        foreach (['link_file', 'youtube'] as $field) {
            $url = trim((string)($in[$field] ?? ''));
            if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true))) $this->sendError(422, 'VALIDATION_ERROR', 'Tautan harus HTTP/HTTPS yang valid.');
        }
        $scheduleInput = (array)($in['jadwal'] ?? []);
        foreach ($classIds as $classId) {
            $date = (string)($scheduleInput[$classId]['jadwal_materi'] ?? ($scheduleInput[(string)$classId] ?? date('Y-m-d')));
            if (!preg_match('/^\d{4}-\d{2}-\d{2}(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$/', $date)) $this->sendError(422, 'VALIDATION_ERROR', 'Tanggal terbit materi tidak valid.');
        }
        $file = $this->uploadAttachment();
        $data = [
            'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_guru' => $guruId, 'id_mapel' => $mapelId,
            'materi_kelas' => serialize($classIds), 'judul_materi' => mb_substr($title, 0, 65535),
            'isi_materi' => $this->html_sanitizer->clean($content), 'jenis' => $type,
            'status' => (int)($in['status'] ?? 1) ? 1 : 0, 'link_file' => trim((string)($in['link_file'] ?? '')),
            'youtube' => trim((string)($in['youtube'] ?? '')), 'tgl_mulai' => (string)($in['tgl_mulai'] ?? date('Y-m-d H:i:s')),
            'kode_mapel' => (string)($this->db->select('kode')->where('id_mapel', $mapelId)->get('master_mapel')->row()->kode ?? ''),
        ];
        if ($file) $data['file'] = $file;
        $oldSchedules = $existing ? $this->db->where('id_materi', $id)->get('kelas_jadwal_materi')->result() : [];
        $oldByClass = [];
        foreach ($oldSchedules as $schedule) $oldByClass[(int)$schedule->id_kelas] = $schedule;
        $answerFiles = [];
        $this->db->trans_begin();
        if ($existing) { $this->db->where('id_materi', $id)->update('kelas_materi', $data); }
        else { $data['kode_materi'] = 'MAT-' . bin2hex(random_bytes(4)); $data['created_on'] = date('Y-m-d H:i:s'); $this->db->insert('kelas_materi', $data); $id = (int)$this->db->insert_id(); }
        $keptScheduleIds = [];
        foreach ($classIds as $classId) {
            $date = (string)($scheduleInput[$classId]['jadwal_materi'] ?? ($scheduleInput[(string)$classId] ?? date('Y-m-d')));
            $schedulePayload = ['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_mapel' => $mapelId, 'id_kelas' => $classId, 'jadwal_materi' => substr($date, 0, 20), 'jenis' => $type];
            if (isset($oldByClass[$classId])) {
                $idKjm = (string)$oldByClass[$classId]->id_kjm;
                $this->db->where('id_kjm', $idKjm)->update('kelas_jadwal_materi', $schedulePayload);
                $this->db->where('id_materi', $idKjm)->update('log_materi', ['id_mapel' => $mapelId]);
                $keptScheduleIds[] = $idKjm;
            } else {
                $this->db->insert('kelas_jadwal_materi', array_merge($schedulePayload, ['id_kjm' => bin2hex(random_bytes(16)), 'id_materi' => $id]));
            }
        }
        $removedScheduleIds = array_values(array_diff(array_column($oldSchedules, 'id_kjm'), $keptScheduleIds));
        if ($removedScheduleIds) {
            $answerFiles = $this->deleteLogsForSchedules($removedScheduleIds);
            $this->db->where_in('id_kjm', $removedScheduleIds)->delete('kelas_jadwal_materi');
        }
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); if ($file) @unlink(FCPATH . $file); $this->sendError(500, 'SAVE_FAILED', 'Materi gagal disimpan.'); }
        $this->db->trans_commit();
        foreach ($answerFiles as $answerFile) $this->removeStoredFile($answerFile, 'uploads/elearning/jawaban/');
        if ($file && $existing) $this->removeAttachment($existing->file);
        $this->sendSuccess(['id_materi' => $id], 'Materi berhasil disimpan.', [], $existing ? 200 : 201);
    }

    public function materialDelete()
    {
        $user = $this->requirePostPermission('elearning', 'teach'); $p = $this->periode(); $id = (int)($this->getJsonInput()['id_materi'] ?? 0);
        $row = $id > 0 ? $this->db->get_where('kelas_materi', ['id_materi' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row() : null;
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Materi tidak ditemukan.');
        if (!$this->el_auth->ownsMaterial($user, $row)) $this->sendError(403, 'FORBIDDEN', 'Materi ini bukan milik Anda.');
        $scheduleIds = array_column($this->db->select('id_kjm')->where('id_materi', $id)->get('kelas_jadwal_materi')->result(), 'id_kjm');
        $answerFiles = [];
        $this->db->trans_begin();
        if ($scheduleIds) $answerFiles = $this->deleteLogsForSchedules($scheduleIds);
        $this->db->where('id_materi', $id)->delete('kelas_jadwal_materi'); $this->db->where('id_materi', $id)->delete('kelas_materi');
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); $this->sendError(500, 'DELETE_FAILED', 'Materi gagal dihapus.'); }
        $this->db->trans_commit();
        foreach ($answerFiles as $answerFile) $this->removeStoredFile($answerFile, 'uploads/elearning/jawaban/');
        $this->removeAttachment($row->file);
        $this->sendSuccess(['id_materi' => $id], 'Materi berhasil dihapus.');
    }

    protected function authorizedLog($user, string $logId)
    {
        $logId = trim($logId);
        if ($logId === '') $this->sendError(422, 'VALIDATION_ERROR', 'ID aktivitas tidak valid.');
        $p = $this->periode();
        $log = $this->db->select('lm.*, kjm.id_materi, kjm.id_kelas, kjm.id_mapel')->from('log_materi lm')->join('kelas_jadwal_materi kjm', 'kjm.id_kjm = lm.id_materi', 'left')->where('lm.id_log', $logId)->where('kjm.id_tp', $p['id_tp'])->where('kjm.id_smt', $p['id_smt'])->get()->row();
        if (!$log) $this->sendError(404, 'NOT_FOUND', 'Aktivitas siswa tidak ditemukan.');
        $material = $this->db->get_where('kelas_materi', ['id_materi' => (int)$log->id_materi, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
        if (!$material || !$this->el_auth->ownsMaterial($user, $material)) $this->sendError(403, 'FORBIDDEN', 'Aktivitas ini bukan milik Anda.');
        return $log;
    }

    public function submissions()
    {
        $user = $this->requireAuth(); $this->requirePermission('elearning', 'teach');
        $idKjm = trim((string)$this->input->get('id_kjm')); $pag = $this->paginationParams(); $p = $this->periode();
        $schedule = $this->db->get_where('kelas_jadwal_materi', ['id_kjm' => $idKjm, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
        if (!$schedule) $this->sendError(404, 'NOT_FOUND', 'Jadwal materi tidak ditemukan.');
        $material = $this->db->get_where('kelas_materi', ['id_materi' => (int)$schedule->id_materi, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
        if (!$material || !$this->el_auth->ownsMaterial($user, $material)) $this->sendError(403, 'FORBIDDEN', 'Materi ini bukan milik Anda.');
        $apply = function () use ($idKjm, $pag) {
            $this->db->from('log_materi lm')->join('master_siswa s', 's.id_siswa = lm.id_siswa', 'inner')->where('lm.id_materi', $idKjm);
            if ($pag['search'] !== '') $this->db->group_start()->like('s.nama', $pag['search'])->or_like('s.nis', $pag['search'])->group_end();
        };
        $apply(); $total = (int)$this->db->count_all_results(); $apply();
        $items = $this->db->select('lm.id_log, lm.id_siswa, lm.log_time, lm.finish_time, lm.log_type, lm.nilai, lm.catatan, lm.file, s.nama, s.nis')->order_by('lm.log_time', 'DESC')->limit($pag['per_page'], $pag['offset'])->get()->result();
        $students = $this->db->select('s.id_siswa, s.nama, s.nis')->from('kelas_siswa ks')->join('master_siswa s', 's.id_siswa = ks.id_siswa', 'inner')->where(['ks.id_kelas' => (int)$schedule->id_kelas, 'ks.id_tp' => $p['id_tp'], 'ks.id_smt' => $p['id_smt']])->order_by('s.nama')->get()->result();
        $activeStudentIds = array_map('intval', array_column($this->db->select('id_siswa')->where('id_materi', $idKjm)->get('log_materi')->result(), 'id_siswa'));
        $this->sendSuccess(['items' => $items, 'students' => $students, 'active_student_ids' => array_values(array_unique($activeStudentIds)), 'materi' => $material], 'Pengumpulan siswa berhasil dimuat.', $this->paginationMeta($pag, $total));
    }

    public function gradeSave()
    {
        $user = $this->requirePostPermission('elearning', 'teach'); $in = $this->getJsonInput(); $p = $this->periode();
        $log = $this->authorizedLog($user, (string)($in['id_log'] ?? ''));
        $score = (string)($in['nilai'] ?? ''); $category = (string)($in['kategori'] ?? 'p'); $slot = (int)($in['jam_ke'] ?? 1);
        if (!is_numeric($score) || (float)$score < 0 || (float)$score > 100) $this->sendError(422, 'VALIDATION_ERROR', 'Nilai harus antara 0 dan 100.');
        if (!in_array($category, ['p', 'k'], true) || $slot < 1 || $slot > 8) $this->sendError(422, 'VALIDATION_ERROR', 'Kategori/jam penilaian tidak valid.');
        $this->db->trans_begin();
        $this->db->where('id_log', $log->id_log)->update('log_materi', ['nilai' => (string)round((float)$score), 'catatan' => (string)($in['catatan'] ?? '')]);
        $where = ['id_siswa' => (int)$log->id_siswa, 'id_mapel' => (int)$log->id_mapel, 'id_kelas' => (int)$log->id_kelas, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']];
        $grade = $this->db->get_where('rapor_nilai_harian', $where)->row();
        $payload = $where; $payload[$category . $slot] = (string)round((float)$score);
        if ($grade) {
            foreach ([$category . $slot] as $field) $grade->$field = $payload[$field];
            $this->recalculateGrade($grade); $payload = array_merge($payload, [
                'p_rata_rata' => $grade->p_rata_rata, 'p_predikat' => $grade->p_predikat, 'k_rata_rata' => $grade->k_rata_rata,
                'k_predikat' => $grade->k_predikat, 'p_deskripsi' => $grade->p_deskripsi, 'k_deskripsi' => $grade->k_deskripsi, 'jml' => $grade->jml,
            ]);
            $this->db->where('id_nilai_harian', $grade->id_nilai_harian)->update('rapor_nilai_harian', $payload);
        } else {
            $grade = (object)$payload; $this->recalculateGrade($grade);
            $payload = array_merge($payload, ['p_rata_rata' => $grade->p_rata_rata, 'p_predikat' => $grade->p_predikat, 'k_rata_rata' => $grade->k_rata_rata, 'k_predikat' => $grade->k_predikat, 'p_deskripsi' => $grade->p_deskripsi, 'k_deskripsi' => $grade->k_deskripsi, 'jml' => $grade->jml]);
            $this->db->insert('rapor_nilai_harian', $payload);
        }
        if ($this->db->trans_status() === FALSE) { $this->db->trans_rollback(); $this->sendError(500, 'SAVE_FAILED', 'Nilai harian gagal disimpan.'); }
        $this->db->trans_commit();
        $this->sendSuccess(['id_log' => $log->id_log, 'nilai' => (float)$score], 'Nilai harian berhasil disimpan.');
    }

    protected function recalculateGrade($grade): void
    {
        foreach (['p', 'k'] as $category) {
            $values = [];
            for ($i = 1; $i <= 8; $i++) {
                $value = $grade->{$category . $i} ?? null;
                if ($value !== null && $value !== '' && is_numeric($value)) $values[] = (float)$value;
            }
            $average = $values ? round(array_sum($values) / count($values), 1) : null;
            $grade->{$category . '_rata_rata'} = $average !== null ? (string)$average : null;
            $grade->{$category . '_predikat'} = $average === null ? null : ($average >= 90 ? 'A' : ($average >= 80 ? 'B' : ($average >= 70 ? 'C' : 'D')));
            $grade->{$category . '_deskripsi'} = $average === null ? null : 'Rata-rata penilaian harian ' . strtoupper($category) . '.';
        }
        $grade->jml = 0;
        foreach (['p', 'k'] as $category) for ($i = 1; $i <= 8; $i++) if (($grade->{$category . $i} ?? '') !== '' && $grade->{$category . $i} !== null) $grade->jml++;
    }

    public function grades()
    {
        $user = $this->requireAuth(); $this->requirePermission('elearning', 'teach');
        $data = $this->gradeRows($user, ['id_kelas' => (int)$this->input->get('id_kelas'), 'id_mapel' => (int)$this->input->get('id_mapel')]);
        $this->sendSuccess(['items' => $data], 'Nilai harian berhasil dimuat.');
    }

    protected function gradeRows($user, array $filters): array
    {
        $p = $this->periode(); $manage = $this->canManage($user); $guruId = $this->el_auth->guruId($user);
        $pairs = [];
        if (!$manage) {
            foreach ($this->el_auth->assignments($p['id_tp'], $p['id_smt']) as $row) if ((int)$row['id_guru'] === $guruId) $pairs[] = [(int)$row['id_kelas'], (int)$row['id_mapel']];
        }
        $this->db->select('n.*, s.nama, s.nis, mk.nama_kelas, mm.nama_mapel')->from('rapor_nilai_harian n')
            ->join('master_siswa s', 's.id_siswa = n.id_siswa', 'left')->join('master_kelas mk', 'mk.id_kelas = n.id_kelas', 'left')
            ->join('master_mapel mm', 'mm.id_mapel = n.id_mapel', 'left')->where(['n.id_tp' => $p['id_tp'], 'n.id_smt' => $p['id_smt']]);
        if (!empty($filters['id_kelas'])) $this->db->where('n.id_kelas', (int)$filters['id_kelas']);
        if (!empty($filters['id_mapel'])) $this->db->where('n.id_mapel', (int)$filters['id_mapel']);
        if (!$manage) {
            $this->db->group_start();
            foreach ($pairs as $index => [$classId, $mapelId]) {
                if ($index === 0) $this->db->where('n.id_kelas', $classId)->where('n.id_mapel', $mapelId);
                else $this->db->or_where('n.id_kelas', $classId)->where('n.id_mapel', $mapelId);
            }
            if (!$pairs) $this->db->where('1', 0);
            $this->db->group_end();
        }
        return $this->db->order_by('s.nama')->get()->result();
    }

    public function recap()
    {
        $user = $this->requireAuth(); $this->requirePermission('elearning', 'teach');
        $this->sendSuccess($this->recapData($user), 'Rekap e-learning berhasil dimuat.');
    }

    protected function recapData($user): array
    {
        $p = $this->periode(); $manage = $this->canManage($user); $guruId = $this->el_auth->guruId($user);
        $start = trim((string)$this->input->get('tanggal_mulai', true)) ?: date('Y-m-01');
        $end = trim((string)$this->input->get('tanggal_selesai', true)) ?: date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || $start > $end) $this->sendError(422, 'VALIDATION_ERROR', 'Rentang tanggal tidak valid.');
        $classId = (int)$this->input->get('id_kelas'); $mapelId = (int)$this->input->get('id_mapel');
        $this->db->select('lm.id_siswa, s.nama, s.nis, mk.nama_kelas, COUNT(*) AS total_aktivitas, SUM(lm.finish_time IS NOT NULL AND lm.finish_time <> "") AS tugas_selesai, ROUND(AVG(NULLIF(lm.nilai, "")),1) AS rata_nilai, MAX(lm.log_time) AS aktivitas_terakhir')
            ->from('log_materi lm')->join('kelas_jadwal_materi kjm', 'kjm.id_kjm = lm.id_materi', 'inner')->join('kelas_materi km', 'km.id_materi = kjm.id_materi', 'inner')
            ->join('master_siswa s', 's.id_siswa = lm.id_siswa', 'left')->join('master_kelas mk', 'mk.id_kelas = kjm.id_kelas', 'left')
            ->where(['kjm.id_tp' => $p['id_tp'], 'kjm.id_smt' => $p['id_smt']])
            ->where('lm.log_time >=', $start . ' 00:00:00')->where('lm.log_time <=', $end . ' 23:59:59');
        if (!$manage) $this->db->where('km.id_guru', $guruId > 0 ? $guruId : -1);
        if ($classId) $this->db->where('kjm.id_kelas', $classId);
        if ($mapelId) $this->db->where('kjm.id_mapel', $mapelId);
        $attendance = $this->db->group_by('lm.id_siswa, kjm.id_kelas')->order_by('s.nama')->get()->result();
        return [
            'tanggal_mulai' => $start, 'tanggal_selesai' => $end,
            'attendance' => $attendance,
            'grades' => $this->gradeRows($user, ['id_kelas' => $classId, 'id_mapel' => $mapelId]),
        ];
    }

    public function recapExport()
    {
        $user = $this->requireAuth(); $this->requirePermission('elearning', 'teach'); $data = $this->recapData($user);
        $handle = fopen('php://temp', 'w+'); fwrite($handle, "\xEF\xBB\xBF"); fputcsv($handle, ['Nama', 'NIS', 'Kelas', 'Total Aktivitas', 'Tugas Selesai', 'Rata-rata Nilai', 'Aktivitas Terakhir']);
        foreach ($data['attendance'] as $row) fputcsv($handle, array_map([$this, 'csvCell'], [$row->nama, $row->nis, $row->nama_kelas, $row->total_aktivitas, $row->tugas_selesai, $row->rata_nilai, $row->aktivitas_terakhir]));
        fputcsv($handle, []);
        fputcsv($handle, ['REKAP NILAI HARIAN']);
        fputcsv($handle, ['Nama', 'NIS', 'Kelas', 'Mapel', 'Nilai P', 'Rata-rata P', 'Nilai K', 'Rata-rata K']);
        foreach ($data['grades'] as $row) {
            $p = array_filter([$row->p1, $row->p2, $row->p3, $row->p4, $row->p5, $row->p6, $row->p7, $row->p8], static function ($value) { return $value !== null && $value !== ''; });
            $k = array_filter([$row->k1, $row->k2, $row->k3, $row->k4, $row->k5, $row->k6, $row->k7, $row->k8], static function ($value) { return $value !== null && $value !== ''; });
            fputcsv($handle, array_map([$this, 'csvCell'], [$row->nama, $row->nis, $row->nama_kelas, $row->nama_mapel, implode(', ', $p), $row->p_rata_rata, implode(', ', $k), $row->k_rata_rata]));
        }
        rewind($handle); $content = stream_get_contents($handle); fclose($handle);
        $this->output->set_content_type('text/csv', 'utf-8')->set_header('Content-Disposition: attachment; filename="Rekap_Elearning.csv"')->set_header('X-Content-Type-Options: nosniff')->set_output($content)->_display(); exit;
    }

    protected function csvCell($value): string
    {
        $text = (string)$value;
        return preg_match('/^[=+\-@\t\r]/', $text) ? "'" . $text : $text;
    }

    public function students()
    {
        $user = $this->requireAuth(); $this->requirePermission('elearning', 'teach'); $p = $this->periode(); $classId = (int)$this->input->get('id_kelas');
        if ($classId <= 0 || !$this->db->where(['id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('master_kelas')) $this->sendError(422, 'VALIDATION_ERROR', 'Kelas tidak valid.');
        if (!$this->canManage($user)) {
            $allowed = false;
            foreach ($this->el_auth->assignments($p['id_tp'], $p['id_smt']) as $row) if ((int)$row['id_guru'] === $this->el_auth->guruId($user) && (int)$row['id_kelas'] === $classId) { $allowed = true; break; }
            if (!$allowed && !$this->el_auth->ownsWaliClass($user, $classId)) $this->sendError(403, 'FORBIDDEN', 'Kelas bukan milik Anda.');
        }
        $items = $this->db->select('s.id_siswa, s.nis, s.nama')->from('kelas_siswa ks')->join('master_siswa s', 's.id_siswa = ks.id_siswa', 'inner')->where(['ks.id_kelas' => $classId, 'ks.id_tp' => $p['id_tp'], 'ks.id_smt' => $p['id_smt']])->order_by('s.nama')->get()->result();
        $this->sendSuccess(['items' => $items], 'Siswa kelas berhasil dimuat.');
    }

    public function notes()
    {
        $user = $this->requireAuth(); $this->requirePermission('elearning', 'teach'); $p = $this->periode();
        $type = (string)$this->input->get('type') === 'wali' ? 'wali' : 'mapel'; $table = $type === 'wali' ? 'kelas_catatan_wali' : 'kelas_catatan_mapel';
        $waliClassIds = [];
        if (!$this->canManage($user) && $type === 'wali') {
            $guruId = $this->el_auth->guruId($user);
            $waliClassIds = array_column($this->db->select('id_kelas')->where('guru_id', $guruId)->get('master_kelas')->result(), 'id_kelas');
            foreach ($this->db->select('id_kelas')->where(['id_guru' => $guruId, 'id_jabatan' => 4, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->get('jabatan_guru')->result() as $row) $waliClassIds[] = $row->id_kelas;
            $waliClassIds = array_values(array_unique(array_map('intval', $waliClassIds)));
        }
        $select = 'n.*, s.nama AS nama_siswa, s.nis, mk.nama_kelas' . ($type === 'mapel' ? ', mm.nama_mapel' : '');
        $this->db->select($select)->from($table . ' n')->join('master_siswa s', 's.id_siswa = n.id_siswa', 'left')->join('master_kelas mk', 'mk.id_kelas = n.id_kelas', 'left')->where(['n.id_tp' => $p['id_tp'], 'n.id_smt' => $p['id_smt']]);
        if ($type === 'mapel') $this->db->join('master_mapel mm', 'mm.id_mapel = n.id_mapel', 'left');
        if (!$this->canManage($user)) {
            if ($type === 'mapel') $this->db->where('n.id_guru', $this->el_auth->guruId($user) > 0 ? $this->el_auth->guruId($user) : -1);
            else $this->db->where_in('n.id_kelas', $waliClassIds ?: [0]);
        }
        if ((int)$this->input->get('id_kelas')) $this->db->where('n.id_kelas', (int)$this->input->get('id_kelas'));
        if ($type === 'mapel' && (int)$this->input->get('id_mapel')) $this->db->where('n.id_mapel', (int)$this->input->get('id_mapel'));
        $items = $this->db->order_by('n.tgl', 'DESC')->limit(200)->get()->result();
        if ($type === 'wali') foreach ($items as $item) $item->nama_mapel = null;
        $this->sendSuccess(['items' => $items, 'can_manage' => $this->canManage($user)], 'Catatan guru/mapel berhasil dimuat.');
    }

    protected function ownsNote($user, string $type, $row): bool
    {
        if ($this->canManage($user)) return true;
        if ($type === 'mapel') return (int)($row->id_guru ?? 0) === $this->el_auth->guruId($user) && $this->el_auth->ownsClassSubject($user, (int)$row->id_kelas, (int)$row->id_mapel);
        return $this->el_auth->ownsWaliClass($user, (int)$row->id_kelas);
    }

    public function noteSave()
    {
        $user = $this->requirePostPermission('elearning', 'teach'); $in = $this->getJsonInput(); $p = $this->periode();
        $type = (string)($in['type'] ?? 'mapel') === 'wali' ? 'wali' : 'mapel'; $table = $type === 'wali' ? 'kelas_catatan_wali' : 'kelas_catatan_mapel';
        $id = (int)($in['id_catatan'] ?? 0); $existing = $id > 0 ? $this->db->get_where($table, ['id_catatan' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row() : null;
        if ($id > 0 && !$existing) $this->sendError(404, 'NOT_FOUND', 'Catatan tidak ditemukan.');
        if ($existing && !$this->ownsNote($user, $type, $existing)) $this->sendError(403, 'FORBIDDEN', 'Catatan ini bukan milik Anda.');
        $classId = (int)($in['id_kelas'] ?? 0); $studentId = (int)($in['id_siswa'] ?? 0); $mapelId = (int)($in['id_mapel'] ?? 0); $text = trim((string)($in['text'] ?? ''));
        if ($classId <= 0 || $text === '') $this->sendError(422, 'VALIDATION_ERROR', 'Kelas dan teks catatan wajib diisi.');
        if (!$this->db->where(['id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('master_kelas')) $this->sendError(422, 'VALIDATION_ERROR', 'Kelas tidak valid.');
        if ($type === 'mapel') {
            if ($mapelId <= 0 || !$this->db->where('id_mapel', $mapelId)->count_all_results('master_mapel')) $this->sendError(422, 'VALIDATION_ERROR', 'Mapel tidak valid.');
            if (!$this->el_auth->ownsClassSubject($user, $classId, $mapelId)) $this->sendError(403, 'FORBIDDEN', 'Anda tidak mengampu kelas/mapel ini.');
        } elseif (!$this->el_auth->ownsWaliClass($user, $classId)) $this->sendError(403, 'FORBIDDEN', 'Anda bukan wali kelas ini.');
        if ($studentId > 0 && !$this->db->where(['id_siswa' => $studentId, 'id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->count_all_results('kelas_siswa')) $this->sendError(422, 'VALIDATION_ERROR', 'Siswa bukan anggota kelas ini.');
        $payload = ['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'type' => max(1, min(2, (int)($in['note_type'] ?? ($studentId ? 2 : 1)))), 'level' => (string)max(0, min(4, (int)($in['level'] ?? 0))), 'id_siswa' => $studentId ?: null, 'id_kelas' => $classId, 'text' => $this->html_sanitizer->clean($text)];
        if ($type === 'mapel') {
            $payload['id_mapel'] = $mapelId;
            $payload['id_guru'] = $this->canManage($user) ? (int)($in['id_guru'] ?? ($existing->id_guru ?? 0)) : $this->el_auth->guruId($user);
            if (!$this->el_auth->teacherAssigned((int)$payload['id_guru'], $classId, $mapelId)) $this->sendError(422, 'VALIDATION_ERROR', 'Guru catatan tidak ditugaskan pada kelas/mapel ini.');
        }
        if ($id > 0) $this->db->where('id_catatan', $id)->update($table, $payload);
        else { $this->db->insert($table, $payload); $id = (int)$this->db->insert_id(); }
        $this->sendSuccess(['id_catatan' => $id], 'Catatan berhasil disimpan.', [], $existing ? 200 : 201);
    }

    public function noteDelete()
    {
        $user = $this->requirePostPermission('elearning', 'teach'); $in = $this->getJsonInput(); $id = (int)($in['id_catatan'] ?? 0);
        $type = (string)($in['type'] ?? 'mapel') === 'wali' ? 'wali' : 'mapel'; $table = $type === 'wali' ? 'kelas_catatan_wali' : 'kelas_catatan_mapel'; $p = $this->periode();
        $row = $id > 0 ? $this->db->get_where($table, ['id_catatan' => $id, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row() : null;
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'Catatan tidak ditemukan.');
        if (!$this->ownsNote($user, $type, $row)) $this->sendError(403, 'FORBIDDEN', 'Catatan ini bukan milik Anda.');
        $this->db->where('id_catatan', $id)->delete($table);
        $this->sendSuccess(['id_catatan' => $id], 'Catatan berhasil dihapus.');
    }

    public function file()
    {
        $user = $this->requireAuth(); $this->requirePermission('elearning', 'teach'); $type = (string)$this->input->get('type'); $p = $this->periode();
        if ($type === 'submission') {
            $log = $this->authorizedLog($user, (string)$this->input->get('id')); $path = (string)$log->file; $prefix = 'uploads/elearning/jawaban/';
        } else {
            $material = $this->db->get_where('kelas_materi', ['id_materi' => (int)$this->input->get('id'), 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
            if (!$material || !$this->el_auth->ownsMaterial($user, $material)) $this->sendError(403, 'FORBIDDEN', 'Lampiran bukan milik Anda.');
            $path = (string)$material->file; $prefix = 'uploads/elearning/materi/';
        }
        if (!$path || strncmp($path, $prefix, strlen($prefix)) !== 0 || strpos($path, '..') !== false || !is_file(FCPATH . $path)) $this->sendError(404, 'NOT_FOUND', 'Lampiran tidak ditemukan.');
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = function_exists('finfo_open') ? (new finfo(FILEINFO_MIME_TYPE))->file(FCPATH . $path) : (function_exists('get_mime_by_extension') ? get_mime_by_extension($path) : 'application/octet-stream');
        $mime = is_string($mime) && $mime !== '' ? $mime : 'application/octet-stream';
        if (in_array($extension, ['html', 'htm', 'svg', 'xml'], true)) $mime = 'text/plain';
        $this->output->set_status_header(200)->set_content_type($mime, 'utf-8')->set_header('Content-Disposition: attachment; filename="' . basename($path) . '"')->set_header('X-Content-Type-Options: nosniff')->set_header('Cache-Control: private, no-store')->set_output(file_get_contents(FCPATH . $path))->_display(); exit;
    }
}
