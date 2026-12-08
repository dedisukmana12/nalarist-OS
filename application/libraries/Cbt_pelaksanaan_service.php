<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Cbt_exception.php';
require_once __DIR__ . '/Cbt_authorization.php';
require_once __DIR__ . '/SimpleXlsxWriter.php';

/** Live exam monitoring, proctor actions, scoring, item analysis and recap. */
class Cbt_pelaksanaan_service
{
    protected $ci;
    protected $auth;
    protected $service;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->cbt_auth;
        $this->service = $this->ci->cbt_service;
    }

    protected function assertDb(bool $ok, string $message): void
    {
        if (!$ok) throw new Cbt_exception($message, 500, 'TRANSACTION_FAILED');
    }

    protected function transactional(callable $callback)
    {
        $this->ci->db->trans_begin();
        try {
            $result = $callback();
            if (!$this->ci->db->trans_status()) throw new Cbt_exception('Transaksi pelaksanaan CBT gagal.', 500, 'TRANSACTION_FAILED');
            $this->ci->db->trans_commit();
            return $result;
        } catch (Throwable $e) {
            $this->ci->db->trans_rollback();
            if ($e instanceof Cbt_exception) throw $e;
            log_message('error', 'CBT pelaksanaan transaction: ' . $e->getMessage());
            throw new Cbt_exception('Transaksi pelaksanaan CBT gagal.', 500, 'TRANSACTION_FAILED');
        }
    }

    protected function scheduleLocked(int $scheduleId)
    {
        $row = $this->ci->db->query('SELECT * FROM cbt_jadwal WHERE id_jadwal = ? LIMIT 1 FOR UPDATE', [$scheduleId])->row();
        if (!$row) throw new Cbt_exception('Jadwal ujian tidak ditemukan.', 404, 'NOT_FOUND');
        return $row;
    }

    protected function placement(int $studentId, $schedule)
    {
        return $this->ci->db->select('ss.*, r.nama_ruang, s.nama_sesi, np.nomor_peserta')
            ->from('cbt_sesi_siswa ss')
            ->join('cbt_ruang r', 'r.id_ruang = ss.ruang_id', 'left')
            ->join('cbt_sesi s', 's.id_sesi = ss.sesi_id', 'left')
            ->join('cbt_nomor_peserta np', 'np.id_siswa = ss.siswa_id AND np.id_tp = ss.tp_id AND np.id_smt = ss.smt_id', 'left')
            ->where('ss.siswa_id', $studentId)->where('ss.tp_id', (int)$schedule->id_tp)->where('ss.smt_id', (int)$schedule->id_smt)->get()->row();
    }

    protected function assertParticipantAccess($user, $schedule, int $studentId): void
    {
        $placement = $this->placement($studentId, $schedule);
        if (!$this->auth->globalManager($user) && !$this->auth->ownsSchedule($user, (int)$schedule->id_jadwal) && !$placement) {
            throw new Cbt_exception('Siswa belum memiliki penempatan ruang/sesi.', 403, 'FORBIDDEN');
        }
        $this->auth->assertStatusAccess($user, (int)$schedule->id_jadwal, (int)($placement->ruang_id ?? 0), (int)($placement->sesi_id ?? 0));
    }

    /* ---------------- Live status ---------------- */

    public function status($user, int $scheduleId, array $filters): array
    {
        $schedule = $this->auth->schedule($scheduleId);
        $this->auth->assertStatusAccess($user, $scheduleId, (int)($filters['ruang_id'] ?? 0), (int)($filters['sesi_id'] ?? 0));
        $students = $this->service->eligibleStudents($scheduleId);
        $durations = []; $scores = []; $logs = []; $packages = []; $placements = []; $allowedPairs = [];
        foreach ($this->ci->db->where('id_jadwal', $scheduleId)->get('cbt_durasi_siswa')->result() as $row) $durations[(int)$row->id_siswa] = $row;
        foreach ($this->ci->db->where('id_jadwal', $scheduleId)->get('cbt_nilai')->result() as $row) $scores[(int)$row->id_siswa] = $row;
        foreach ($this->ci->db->select('id_siswa, log_type, log_time, reset, finish_time')->from('log_ujian')->where('id_jadwal', $scheduleId)->order_by('log_time')->order_by('id_log')->get()->result() as $row) $logs[(int)$row->id_siswa] = $row;
        foreach ($this->ci->db->select('id_siswa, COUNT(*) AS total, SUM(CASE WHEN jawaban_siswa IS NOT NULL AND jawaban_siswa != "" THEN 1 ELSE 0 END) AS answered')->from('cbt_soal_siswa')->where('id_jadwal', $scheduleId)->group_by('id_siswa')->get()->result() as $row) $packages[(int)$row->id_siswa] = $row;
        foreach ($this->ci->db->select('ss.*, r.nama_ruang, s.nama_sesi, np.nomor_peserta')->from('cbt_sesi_siswa ss')->join('cbt_ruang r', 'r.id_ruang = ss.ruang_id', 'left')->join('cbt_sesi s', 's.id_sesi = ss.sesi_id', 'left')->join('cbt_nomor_peserta np', 'np.id_siswa = ss.siswa_id AND np.id_tp = ss.tp_id AND np.id_smt = ss.smt_id', 'left')->where('ss.tp_id', (int)$schedule->id_tp)->where('ss.smt_id', (int)$schedule->id_smt)->get()->result() as $row) $placements[(int)$row->siswa_id] = $row;
        if (!$this->auth->globalManager($user) && !$this->auth->ownsSchedule($user, $scheduleId)) {
            foreach ($this->auth->proctorAssignments($scheduleId, $this->auth->guruId($user)) as $row) $allowedPairs[(int)$row->id_ruang . ':' . (int)$row->id_sesi] = true;
        }
        $rows = [];
        foreach ($students as $student) {
            $studentId = (int)$student->id_siswa; $placement = $placements[$studentId] ?? null; $roomId = (int)($placement->ruang_id ?? 0); $sessionId = (int)($placement->sesi_id ?? 0);
            if ($allowedPairs && empty($allowedPairs[$roomId . ':' . $sessionId])) continue;
            if (!empty($filters['ruang_id']) && $roomId !== (int)$filters['ruang_id']) continue;
            if (!empty($filters['sesi_id']) && $sessionId !== (int)$filters['sesi_id']) continue;
            if (!empty($filters['q']) && stripos($student->nama . ' ' . $student->nis . ' ' . ($placement->nomor_peserta ?? ''), trim((string)$filters['q'])) === false) continue;
            $duration = $durations[$studentId] ?? null; $log = $logs[$studentId] ?? null; $package = $packages[$studentId] ?? null; $score = $scores[$studentId] ?? null;
            $finished = $duration && ((int)$duration->status === 2 || !empty($duration->selesai));
            $state = $finished ? 'selesai' : (($duration && (int)$duration->status === 1) ? 'mengerjakan' : 'belum_mulai');
            if (!$finished && $log && (int)$log->log_type === 6) $state = 'pelanggaran';
            $rows[] = [
                'id_siswa' => $studentId, 'nis' => $student->nis, 'nama_siswa' => $student->nama, 'nama_kelas' => $student->nama_kelas,
                'nomor_peserta' => $placement->nomor_peserta ?? null, 'ruang_id' => $roomId ?: null, 'nama_ruang' => $placement->nama_ruang ?? null,
                'sesi_id' => $sessionId ?: null, 'nama_sesi' => $placement->nama_sesi ?? null, 'status' => $state,
                'mulai' => $duration->mulai ?? ($log && (int)$log->log_type === 1 ? $log->log_time : null), 'selesai' => $duration->selesai ?? null,
                'lama_ujian' => $duration->lama_ujian ?? null, 'tambahan_waktu_menit' => (int)($duration->tambahan_waktu_menit ?? 0),
                'proktor_locked' => $duration ? (int)$duration->proktor_locked === 1 : false,
                'paket_total' => (int)($package->total ?? 0), 'terjawab' => (int)($package->answered ?? 0),
                'skor' => $score ? round($this->scoreTotal($score), 2) : null, 'log_terakhir' => $log,
            ];
        }
        return ['jadwal' => $schedule, 'items' => $rows, 'total' => count($rows)];
    }

    protected function scoreTotal($score): float
    {
        return (float)$score->pg_nilai + (float)$score->kompleks_nilai + (float)$score->jodohkan_nilai + (float)$score->isian_nilai + (float)$score->essai_nilai;
    }

    public function participantDetail($user, int $scheduleId, int $studentId, bool $includeKey): array
    {
        $schedule = $this->auth->schedule($scheduleId); $this->assertParticipantAccess($user, $schedule, $studentId);
        if ($includeKey) $this->auth->assertResultAccess($user, $scheduleId);
        $rows = $this->ci->db->select('ss.*, q.nomor_soal, q.soal, q.opsi_a, q.opsi_b, q.opsi_c, q.opsi_d, q.opsi_e, q.file, q.tipe_file')->from('cbt_soal_siswa ss')->join('cbt_soal q', 'q.id_soal = ss.id_soal', 'left')->where('ss.id_jadwal', $scheduleId)->where('ss.id_siswa', $studentId)->order_by('ss.no_soal_alias')->get()->result();
        foreach ($rows as $row) {
            $row->soal = $this->ci->html_sanitizer->clean($row->soal); foreach (['a', 'b', 'c', 'd', 'e'] as $letter) $row->{'opsi_' . $letter} = $this->ci->html_sanitizer->clean($row->{'opsi_' . $letter});
            if (!$includeKey) { unset($row->jawaban_benar, $row->jawaban_alias); }
        }
        return ['jadwal' => $schedule, 'siswa_id' => $studentId, 'items' => $rows];
    }

    /* ---------------- Proctor actions ---------------- */

    protected function ensureDurationLocked(int $scheduleId, int $studentId)
    {
        $row = $this->ci->db->query('SELECT * FROM cbt_durasi_siswa WHERE id_jadwal = ? AND id_siswa = ? LIMIT 1 FOR UPDATE', [$scheduleId, $studentId])->row();
        if ($row) return $row;
        $max = (int)$this->ci->db->select_max('id_durasi')->get('cbt_durasi_siswa')->row()->id_durasi;
        $id = $max + 1;
        $this->assertDb((bool)$this->ci->db->insert('cbt_durasi_siswa', ['id_durasi' => $id, 'id_siswa' => $studentId, 'id_jadwal' => $scheduleId, 'status' => 0, 'reset' => 0, 'tambahan_waktu_menit' => 0]), 'Data durasi siswa gagal dibuat.');
        return $this->ci->db->query('SELECT * FROM cbt_durasi_siswa WHERE id_durasi = ? LIMIT 1 FOR UPDATE', [$id])->row();
    }

    protected function writeLog(int $scheduleId, int $studentId, int $type, string $description, int $reset = 0, ?string $finish = null): void
    {
        $this->assertDb((bool)$this->ci->db->insert('log_ujian', [
            'id_siswa' => $studentId, 'id_jadwal' => $scheduleId, 'log_type' => $type, 'log_desc' => $description,
            'address' => '127.0.0.1', 'agent' => 'NOS CBT API', 'device' => 'server', 'reset' => $reset, 'finish_time' => $finish,
        ]), 'Log proktor gagal disimpan.');
    }

    public function proktorAction($user, array $input): array
    {
        $scheduleId = $this->positiveInt($input['id_jadwal'] ?? 0, 'Jadwal'); $studentId = $this->positiveInt($input['id_siswa'] ?? 0, 'Siswa'); $action = (string)($input['aksi'] ?? ''); $reason = trim((string)($input['alasan'] ?? ''));
        if (!in_array($action, ['reset_login', 'tambah_waktu', 'force_selesai', 'ulang_ujian', 'lock', 'unlock'], true)) throw new Cbt_exception('Aksi proktor tidak valid.');
        if (strlen($reason) < 3) throw new Cbt_exception('Alasan aksi proktor wajib diisi.');
        $schedule = $this->auth->schedule($scheduleId); $this->assertParticipantAccess($user, $schedule, $studentId); $this->auth->assertProktor($user, $scheduleId);
        $eligible = array_filter($this->service->eligibleStudents($scheduleId), static function ($row) use ($studentId) { return (int)$row->id_siswa === $studentId; });
        if (!$eligible) throw new Cbt_exception('Siswa bukan peserta jadwal ini.', 403, 'FORBIDDEN');
        $minutes = max(0, (int)($input['menit'] ?? 0)); if ($action === 'tambah_waktu' && ($minutes < 1 || $minutes > 240)) throw new Cbt_exception('Tambahan waktu harus 1-240 menit.');
        return $this->transactional(function () use ($user, $scheduleId, $studentId, $action, $reason, $minutes) {
            $this->scheduleLocked($scheduleId); $duration = $this->ensureDurationLocked($scheduleId, $studentId); $now = date('Y-m-d H:i:s'); $logType = 3;
            if ($action === 'reset_login') {
                if ((int)$duration->status === 2) throw new Cbt_exception('Ujian sudah selesai. Gunakan aksi ulang_ujian jika ingin mengulang ujian.', 409, 'INVALID_STATE');
                $this->assertDb((bool)$this->ci->db->where('id_durasi', $duration->id_durasi)->update('cbt_durasi_siswa', ['status' => 0, 'mulai' => null, 'selesai' => null, 'lama_ujian' => null, 'reset' => 1, 'tambahan_waktu_menit' => 0, 'proktor_locked' => 0, 'exam_browser_verified' => 0]), 'Reset login gagal.');
                $this->ci->db->where('id_jadwal', $scheduleId)->where('id_siswa', $studentId)->delete('cbt_nilai');
            } elseif ($action === 'lock' || $action === 'unlock') {
                if ((int)$duration->status === 2) throw new Cbt_exception('Ujian sudah selesai.', 409, 'INVALID_STATE');
                $this->assertDb((bool)$this->ci->db->where('id_durasi', $duration->id_durasi)->update('cbt_durasi_siswa', ['proktor_locked' => $action === 'lock' ? 1 : 0]), 'Status kunci proktor gagal diperbarui.');
            } elseif ($action === 'tambah_waktu') {
                if ((int)$duration->status !== 1) throw new Cbt_exception('Tambahan waktu hanya untuk siswa yang sedang mengerjakan.', 409, 'INVALID_STATE');
                $this->assertDb((bool)$this->ci->db->where('id_durasi', $duration->id_durasi)->update('cbt_durasi_siswa', ['tambahan_waktu_menit' => (int)$duration->tambahan_waktu_menit + $minutes]), 'Tambahan waktu gagal.'); $logType = 4;
            } elseif ($action === 'force_selesai') {
                if ((int)$duration->status !== 1) throw new Cbt_exception('Paksa selesai hanya untuk siswa yang sedang mengerjakan.', 409, 'INVALID_STATE');
                $elapsed = $duration->mulai ? max(0, (int)round((time() - strtotime((string)$duration->mulai)) / 60)) : 0;
                $this->assertDb((bool)$this->ci->db->where('id_durasi', $duration->id_durasi)->update('cbt_durasi_siswa', ['status' => 2, 'selesai' => $now, 'lama_ujian' => sprintf('%02d:%02d:00', intdiv($elapsed, 60), $elapsed % 60)]), 'Paksa selesai gagal.');
                $this->ci->db->where('id_jadwal', $scheduleId)->where('id_siswa', $studentId)->update('cbt_soal_siswa', ['soal_end' => 1]);
                $this->recalculate($scheduleId, $studentId); $logType = 2;
            } else {
                if ((int)$duration->status !== 2) throw new Cbt_exception('Ulang ujian hanya untuk siswa yang sudah selesai.', 409, 'INVALID_STATE');
                $this->ci->db->where('id_jadwal', $scheduleId)->where('id_siswa', $studentId)->delete('cbt_soal_siswa');
                $this->ci->db->where('id_jadwal', $scheduleId)->where('id_siswa', $studentId)->delete('cbt_nilai');
                $this->assertDb((bool)$this->ci->db->where('id_durasi', $duration->id_durasi)->update('cbt_durasi_siswa', ['status' => 0, 'mulai' => null, 'selesai' => null, 'lama_ujian' => null, 'reset' => 3, 'tambahan_waktu_menit' => 0, 'proktor_locked' => 0, 'exam_browser_verified' => 0]), 'Ulang ujian gagal.'); $logType = 5;
            }
            $this->writeLog($scheduleId, $studentId, $logType, 'Aksi proktor API: ' . $action . ' — ' . $reason, $action === 'reset_login' ? 1 : 0, $action === 'force_selesai' ? $now : null);
            $this->assertDb((bool)$this->ci->db->insert('cbt_proktor_audit', ['id_jadwal' => $scheduleId, 'id_siswa' => $studentId, 'aksi' => $action, 'alasan' => substr($reason, 0, 255), 'detail_json' => json_encode(['menit' => $minutes]), 'created_by' => (int)$user->id]), 'Audit proktor gagal disimpan.');
            return ['id_jadwal' => $scheduleId, 'id_siswa' => $studentId, 'aksi' => $action];
        });
    }

    protected function positiveInt($raw, string $label): int
    {
        $value = (int)$raw; if ($value <= 0) throw new Cbt_exception('ID ' . strtolower($label) . ' tidak valid.'); return $value;
    }

    /* ---------------- Scoring and essay correction ---------------- */

    protected function answerList($raw): array
    {
        if (is_array($raw)) $value = $raw;
        else {
            $text = trim((string)$raw); $decoded = json_decode($text, true);
            if (!is_array($decoded)) { $unserialized = @unserialize($text); $decoded = is_array($unserialized) ? $unserialized : ($text === '' ? [] : preg_split('/\s*,\s*/', $text)); }
            $value = $decoded;
        }
        $value = array_map(static function ($item) { return strtoupper(trim((string)$item)); }, $value);
        sort($value); return $value;
    }

    protected function canonical($raw): string
    {
        $value = is_array($raw) ? $raw : json_decode((string)$raw, true);
        if (!is_array($value)) { $unserialized = @unserialize((string)$raw); $value = is_array($unserialized) ? $unserialized : (string)$raw; }
        $this->sortRecursive($value);
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function sortRecursive(&$value): void
    {
        if (!is_array($value)) return;
        foreach ($value as &$item) $this->sortRecursive($item); unset($item);
        if (array_keys($value) !== range(0, count($value) - 1)) ksort($value); else usort($value, static function ($a, $b) { return strcmp((string)json_encode($a), (string)json_encode($b)); });
    }

    protected function bankWeights(int $bankId): array
    {
        $bank = $this->auth->bank($bankId);
        return [1 => (float)$bank->bobot_pg, 2 => (float)$bank->bobot_kompleks, 3 => (float)$bank->bobot_jodohkan, 4 => (float)$bank->bobot_isian, 5 => (float)$bank->bobot_esai];
    }

    protected function questionPoint($row, array $weights): float
    {
        $type = (int)$row->jenis_soal;
        $point = (float)$row->point_soal > 0 ? (float)$row->point_soal : (float)($weights[$type] ?? 0);
        $answer = trim((string)$row->jawaban_siswa);
        if (($type === 5 || ($type === 4 && (int)$row->nilai_otomatis === 1)) && $answer !== '') {
            return max(0, min($point, (float)$row->nilai_koreksi));
        }
        if ($type === 1) {
            $correct = strtoupper(trim((string)$row->jawaban_benar));
            $alias = strtoupper(trim((string)$row->jawaban_alias));
            return $answer !== '' && (strtoupper($answer) === $correct || ($alias !== '' && strtoupper($answer) === $alias)) ? $point : 0.0;
        }
        if ($type === 2) {
            if ($answer === '') return 0.0;
            return $this->answerList($answer) === $this->answerList($row->jawaban_benar)
                || ($this->answerList($answer) === $this->answerList($row->jawaban_alias)) ? $point : 0.0;
        }
        if ($type === 3) return $answer !== '' && $this->canonical($answer) === $this->canonical($row->jawaban_benar) ? $point : 0.0;
        if ($type === 4) {
            $accepted = array_map('trim', explode('|', (string)$row->jawaban_benar));
            return in_array(strtolower($answer), array_map('strtolower', $accepted), true) ? $point : 0.0;
        }
        return 0.0;
    }

    protected function recalculate(int $scheduleId, int $studentId): array
    {
        $schedule = $this->auth->schedule($scheduleId); $bank = $this->auth->bank((int)$schedule->id_bank); $weights = $this->bankWeights((int)$bank->id_bank);
        $rows = $this->ci->db->where('id_jadwal', $scheduleId)->where('id_siswa', $studentId)->get('cbt_soal_siswa')->result();
        $sums = [1 => 0.0, 2 => 0.0, 3 => 0.0, 4 => 0.0, 5 => 0.0]; $pgBenar = 0; $manual = false;
        foreach ($rows as $row) {
            $type = (int)$row->jenis_soal; $earned = $this->questionPoint($row, $weights);
            $sums[$type] += $earned;
            if ($type === 1 && $earned > 0) $pgBenar++;
            if (in_array($type, [4, 5], true) && (int)$row->nilai_otomatis === 1) $manual = true;
        }
        $payload = ['pg_benar' => $pgBenar, 'pg_nilai' => (string)$sums[1], 'kompleks_nilai' => (string)$sums[2], 'jodohkan_nilai' => (string)$sums[3], 'isian_nilai' => (string)$sums[4], 'essai_nilai' => (string)$sums[5], 'dikoreksi' => $manual ? 1 : 0];
        $existing = $this->ci->db->query('SELECT * FROM cbt_nilai WHERE id_jadwal = ? AND id_siswa = ? LIMIT 1 FOR UPDATE', [$scheduleId, $studentId])->row();
        if ($existing) $this->assertDb((bool)$this->ci->db->where('id_nilai', $existing->id_nilai)->update('cbt_nilai', $payload), 'Nilai gagal diperbarui.');
        else {
            $max = (int)$this->ci->db->select_max('id_nilai')->get('cbt_nilai')->row()->id_nilai;
            $this->assertDb((bool)$this->ci->db->insert('cbt_nilai', array_merge($payload, ['id_nilai' => $max + 1, 'id_siswa' => $studentId, 'id_jadwal' => $scheduleId])), 'Nilai gagal disimpan.');
        }
        return array_merge($payload, ['total' => array_sum($sums)]);
    }

    public function correctEssay($user, array $input): array
    {
        $scheduleId = $this->positiveInt($input['id_jadwal'] ?? 0, 'Jadwal'); $studentId = $this->positiveInt($input['id_siswa'] ?? 0, 'Siswa'); $items = (array)($input['items'] ?? []);
        $this->auth->assertResultAccess($user, $scheduleId); if (!$items) throw new Cbt_exception('Minimal satu koreksi esai wajib dikirim.');
        return $this->transactional(function () use ($user, $scheduleId, $studentId, $items) {
            $this->scheduleLocked($scheduleId); $duration = $this->ci->db->get_where('cbt_durasi_siswa', ['id_jadwal' => $scheduleId, 'id_siswa' => $studentId])->row();
            if (!$duration || (int)$duration->status !== 2) throw new Cbt_exception('Koreksi hanya dapat dilakukan setelah ujian selesai.', 409, 'INVALID_STATE');
            foreach (array_slice($items, 0, 200) as $item) {
                $id = substr((string)($item['id_soal_siswa'] ?? ''), 0, 15); $score = (float)($item['nilai'] ?? -1);
                $row = $this->ci->db->query('SELECT * FROM cbt_soal_siswa WHERE id_soal_siswa = ? AND id_jadwal = ? AND id_siswa = ? LIMIT 1 FOR UPDATE', [$id, $scheduleId, $studentId])->row();
                if (!$row || !in_array((int)$row->jenis_soal, [4, 5], true)) throw new Cbt_exception('Butir koreksi tidak valid atau bukan esai/isian.', 422, 'INVALID_ITEM');
                $max = (float)$row->point_soal; if (!is_numeric($item['nilai'] ?? null) || !is_finite((float)$item['nilai']) || $score < 0 || $score > $max) throw new Cbt_exception('Nilai koreksi harus 0-' . $max . '.');
                $this->ci->db->where('id_soal_siswa', $id)->update('cbt_soal_siswa', ['nilai_koreksi' => (string)$score, 'nilai_otomatis' => 1]);
                $this->assertDb((bool)$this->ci->db->insert('cbt_koreksi_audit', ['id_jadwal' => $scheduleId, 'id_siswa' => $studentId, 'id_soal_siswa' => $id, 'nilai_lama' => (string)$row->nilai_koreksi, 'nilai_baru' => (string)$score, 'created_by' => (int)$user->id]), 'Audit koreksi gagal disimpan.');
            }
            return $this->recalculate($scheduleId, $studentId);
        });
    }

    /* ---------------- Results, item analysis and recap ---------------- */

    public function hasil($user, int $scheduleId, array $filters): array
    {
        $this->auth->assertResultAccess($user, $scheduleId); $schedule = $this->auth->schedule($scheduleId);
        $this->ci->db->select('n.*, s.nama AS nama_siswa, s.nis, d.mulai, d.selesai, d.lama_ujian, ks.id_kelas, mk.nama_kelas, np.nomor_peserta')
            ->from('cbt_nilai n')->join('master_siswa s', 's.id_siswa = n.id_siswa', 'left')->join('cbt_durasi_siswa d', 'd.id_jadwal = n.id_jadwal AND d.id_siswa = n.id_siswa', 'left')
            ->join('kelas_siswa ks', 'ks.id_siswa = n.id_siswa AND ks.id_tp = ' . (int)$schedule->id_tp . ' AND ks.id_smt = ' . (int)$schedule->id_smt, 'left')->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left')
            ->join('cbt_nomor_peserta np', 'np.id_siswa = n.id_siswa AND np.id_tp = ' . (int)$schedule->id_tp . ' AND np.id_smt = ' . (int)$schedule->id_smt, 'left')->where('n.id_jadwal', $scheduleId);
        foreach (['id_kelas', 'id_siswa'] as $key) if (!empty($filters[$key])) $this->ci->db->where($key === 'id_kelas' ? 'ks.id_kelas' : 'n.id_siswa', (int)$filters[$key]);
        if (!empty($filters['q'])) { $q = trim((string)$filters['q']); $this->ci->db->group_start()->like('s.nama', $q)->or_like('s.nis', $q)->or_like('np.nomor_peserta', $q)->group_end(); }
        $rows = $this->ci->db->order_by('mk.nama_kelas')->order_by('s.nama')->limit(2000)->get()->result();
        foreach ($rows as $row) $row->total_nilai = round($this->scoreTotal($row), 2);
        return ['jadwal' => $schedule, 'items' => $rows, 'total' => count($rows)];
    }

    protected function correlation(array $x, array $y): float
    {
        $n = count($x); if ($n < 2 || count($y) !== $n) return 0.0;
        $mx = array_sum($x) / $n; $my = array_sum($y) / $n; $num = 0.0; $dx = 0.0; $dy = 0.0;
        for ($i = 0; $i < $n; $i++) { $a = $x[$i] - $mx; $b = $y[$i] - $my; $num += $a * $b; $dx += $a * $a; $dy += $b * $b; }
        return ($dx > 0 && $dy > 0) ? round($num / sqrt($dx * $dy), 4) : 0.0;
    }

    public function analysis($user, int $scheduleId): array
    {
        $this->auth->assertResultAccess($user, $scheduleId); $schedule = $this->auth->schedule($scheduleId); $weights = $this->bankWeights((int)$schedule->id_bank);
        $scores = [];
        foreach ($this->ci->db->where('id_jadwal', $scheduleId)->get('cbt_nilai')->result() as $row) $scores[(int)$row->id_siswa] = $this->scoreTotal($row);
        if (!$scores) return ['jadwal' => $schedule, 'items' => []];
        $rows = $this->ci->db->select('ss.*, q.nomor_soal, q.soal')->from('cbt_soal_siswa ss')
            ->join('cbt_soal q', 'q.id_soal = ss.id_soal', 'left')->where('ss.id_jadwal', $scheduleId)
            ->where_in('ss.id_siswa', array_keys($scores))->get()->result();
        $groups = [];
        foreach ($rows as $row) {
            $questionId = (int)$row->id_soal; if (!isset($groups[$questionId])) $groups[$questionId] = ['id_soal' => $questionId, 'nomor_soal' => $row->nomor_soal, 'jenis' => (int)$row->jenis_soal, 'soal' => $this->ci->html_sanitizer->clean($row->soal), 'max_point' => (float)$row->point_soal > 0 ? (float)$row->point_soal : $weights[(int)$row->jenis_soal], 'count' => 0, 'points' => [], 'distribusi' => []];
            $g =& $groups[$questionId]; $g['count']++; $point = $this->questionPoint($row, $weights);
            $g['points'][] = $point; $g['point_by_siswa'][(int)$row->id_siswa] = $point; $answer = trim((string)$row->jawaban_siswa); $key = $answer === '' ? '(kosong)' : substr($answer, 0, 120); $g['distribusi'][$key] = ($g['distribusi'][$key] ?? 0) + 1; unset($g);
        }
        $items = [];
        foreach ($groups as $group) {
            $x = []; $y = [];
            foreach ($rows as $row) if ((int)$row->id_soal === $group['id_soal']) { $studentId = (int)$row->id_siswa; $ratio = $group['max_point'] > 0 ? ($group['point_by_siswa'][$studentId] ?? 0) / $group['max_point'] : 0; $x[] = $ratio; $y[] = (float)($scores[$studentId] ?? 0); }
            $group['tingkat_kesukaran'] = $group['count'] && $group['max_point'] > 0 ? round(array_sum($group['points']) / ($group['count'] * $group['max_point']), 4) : 0;
            $group['daya_pembeda'] = $this->correlation($x, $y); unset($group['points'], $group['point_by_siswa']); $group['distribusi'] = array_map(static function ($count, $answer) { return ['jawaban' => $answer, 'jumlah' => $count]; }, array_values($group['distribusi']), array_keys($group['distribusi']));
            $items[] = $group;
        }
        usort($items, static function ($a, $b) {
            return ((int)$a['jenis'] <=> (int)$b['jenis'])
                ?: ((int)$a['nomor_soal'] <=> (int)$b['nomor_soal'])
                ?: ((int)$a['id_soal'] <=> (int)$b['id_soal']);
        });
        return ['jadwal' => $schedule, 'items' => $items];
    }

    public function generateRekap($user, int $scheduleId): array
    {
        $this->auth->assertResultAccess($user, $scheduleId);
        // SE Menkominfo No. 9/2023 (Human-in-the-Loop): block transfer if any essay is still PENDING_TEACHER_APPROVAL
        if ($this->ci->db->query("SHOW COLUMNS FROM `cbt_soal_siswa` LIKE 'approval_status'")->row()) {
            $pendingCount = (int)$this->ci->db->from('cbt_soal_siswa')
                ->where('id_jadwal', $scheduleId)
                ->where('approval_status', 'PENDING_TEACHER_APPROVAL')
                ->count_all_results();
            if ($pendingCount > 0) {
                throw new Cbt_exception(
                    "Terdapat {$pendingCount} jawaban esai berstatus PENDING_TEACHER_APPROVAL yang wajib disahkan guru (hitl_approve) sebelum masuk rekap/rapor.",
                    422,
                    'PENDING_TEACHER_APPROVAL'
                );
            }
        }
        return $this->transactional(function () use ($scheduleId) {
            $schedule = $this->scheduleLocked($scheduleId); $bank = $this->auth->bank((int)$schedule->id_bank); $mapel = $this->ci->db->get_where('master_mapel', ['id_mapel' => (int)$bank->bank_mapel_id])->row(); $guru = $this->ci->db->get_where('master_guru', ['id_guru' => (int)$bank->bank_guru_id])->row(); $type = $this->ci->db->get_where('cbt_jenis', ['id_jenis' => (int)$schedule->id_jenis])->row();
            $this->ci->db->where('id_jadwal', $scheduleId)->delete('cbt_rekap_nilai'); $this->ci->db->where('id_jadwal', (string)$scheduleId)->delete('cbt_rekap');
            $snapshot = [
                'id_tp' => (int)$schedule->id_tp, 'tp' => (string)$this->periodName((int)$schedule->id_tp), 'id_smt' => (int)$schedule->id_smt, 'smt' => (string)$this->semesterName((int)$schedule->id_smt),
                'id_jadwal' => (string)$scheduleId, 'id_jenis' => (string)$schedule->id_jenis, 'kode_jenis' => $type->kode_jenis ?? '', 'id_bank' => (string)$bank->id_bank,
                'bank_kelas' => (string)$bank->bank_kelas, 'bank_kode' => $bank->bank_kode, 'bank_level' => (int)$bank->bank_level, 'id_mapel' => (string)$bank->bank_mapel_id,
                'nama_mapel' => $mapel->nama_mapel ?? '', 'kode' => $bank->bank_kode, 'tgl_mulai' => $schedule->tgl_mulai, 'tgl_selesai' => $schedule->tgl_selesai,
                'tampil_pg' => (int)$bank->tampil_pg, 'jawaban_pg' => '', 'tampil_esai' => (int)$bank->tampil_esai, 'jawaban_esai' => '', 'bobot_pg' => (int)$bank->bobot_pg, 'bobot_esai' => (int)$bank->bobot_esai,
                'id_guru' => (string)$bank->bank_guru_id, 'nama_guru' => $guru->nama_guru ?? '', 'nama_kelas' => $bank->bank_kelas,
                'soal_kompleks' => json_encode(['jumlah' => (int)$bank->tampil_kompleks, 'bobot' => (int)$bank->bobot_kompleks]),
                'soal_jodohkan' => json_encode(['jumlah' => (int)$bank->tampil_jodohkan, 'bobot' => (int)$bank->bobot_jodohkan]),
                'soal_isian' => json_encode(['jumlah' => (int)$bank->tampil_isian, 'bobot' => (int)$bank->bobot_isian]), 'soal_essai' => json_encode(['jumlah' => (int)$bank->tampil_esai, 'bobot' => (int)$bank->bobot_esai]),
            ];
            $this->assertDb((bool)$this->ci->db->insert('cbt_rekap', $snapshot), 'Rekap jadwal gagal dibuat.'); $count = 0;
            foreach ($this->service->eligibleStudents($scheduleId) as $student) {
                $studentId = (int)$student->id_siswa; $score = $this->ci->db->get_where('cbt_nilai', ['id_jadwal' => $scheduleId, 'id_siswa' => $studentId])->row(); $duration = $this->ci->db->get_where('cbt_durasi_siswa', ['id_jadwal' => $scheduleId, 'id_siswa' => $studentId])->row(); $placement = $this->placement($studentId, $schedule);
                $answers = []; foreach ($this->ci->db->where('id_jadwal', $scheduleId)->where('id_siswa', $studentId)->get('cbt_soal_siswa')->result() as $row) $answers[(int)$row->jenis_soal][] = ['id_soal' => (int)$row->id_soal, 'jawaban' => $row->jawaban_siswa, 'nilai' => $row->nilai_koreksi];
                $payload = [
                    'id_jadwal' => $scheduleId, 'id_tp' => (int)$schedule->id_tp, 'tp' => $snapshot['tp'], 'id_smt' => (int)$schedule->id_smt, 'smt' => $snapshot['smt'],
                    'id_jenis' => (int)$schedule->id_jenis, 'kode_jenis' => $snapshot['kode_jenis'], 'id_bank' => (int)$bank->id_bank, 'id_mapel' => (int)$bank->bank_mapel_id,
                    'id_siswa' => $studentId, 'id_kelas' => (int)$student->id_kelas, 'kelas' => $student->nama_kelas ?? '', 'mulai' => $duration->mulai ?? '', 'selesai' => $duration->selesai ?? '', 'durasi' => $duration->lama_ujian ?? '',
                    'bobot_pg' => (int)$bank->bobot_pg, 'jawaban_pg' => json_encode($answers[1] ?? []), 'nilai_pg' => (string)($score->pg_nilai ?? 0), 'bobot_esai' => (int)$bank->bobot_esai, 'jawaban_esai' => json_encode($answers[5] ?? []), 'nilai_esai' => (string)($score->essai_nilai ?? 0),
                    'id_guru' => (int)$bank->bank_guru_id, 'nama_siswa' => $student->nama, 'no_peserta' => $placement->nomor_peserta ?? '',
                    'soal_kompleks' => json_encode($answers[2] ?? []), 'soal_jodohkan' => json_encode($answers[3] ?? []), 'soal_isian' => json_encode($answers[4] ?? []), 'soal_essai' => json_encode($answers[5] ?? []),
                ];
                $this->assertDb((bool)$this->ci->db->insert('cbt_rekap_nilai', $payload), 'Rekap nilai siswa gagal dibuat.'); $count++;
            }
            $this->ci->db->where('id_jadwal', $scheduleId)->update('cbt_jadwal', ['rekap' => 1]);
            
            // Auto-transfer to Rapor Merdeka if TP mapping exists
            $this->ci->load->library('Cbt_rapor_bridge', null, 'cbt_rapor_bridge');
            try {
                $transfer = $this->ci->cbt_rapor_bridge->transferScoresToRapor($scheduleId);
                if (!($transfer['skipped'] ?? false)) {
                    log_message('info', "CBT→Rapor auto-transfer: {$transfer['transferred']} students for jadwal {$scheduleId}");
                }
            } catch (Exception $e) {
                // Non-fatal: CBT recap succeeds even if Rapor transfer fails
                log_message('warning', "CBT→Rapor transfer gagal untuk jadwal {$scheduleId}: " . $e->getMessage());
            }
            
            return ['id_jadwal' => $scheduleId, 'jumlah_siswa' => $count];
        });
    }

    protected function periodName(int $id): string { $row = $this->ci->db->get_where('master_tp', ['id_tp' => $id])->row(); return $row->tahun ?? (string)$id; }
    protected function semesterName(int $id): string { $row = $this->ci->db->get_where('master_smt', ['id_smt' => $id])->row(); return $row->nama_smt ?? ($row->smt ?? (string)$id); }

    public function rekap($user, int $scheduleId = 0): array
    {
        if ($scheduleId > 0) $this->auth->assertResultAccess($user, $scheduleId);
        $this->ci->db->select('r.*, b.bank_kode, mm.nama_mapel')->from('cbt_rekap r')->join('cbt_bank_soal b', 'b.id_bank = r.id_bank', 'left')->join('master_mapel mm', 'mm.id_mapel = r.id_mapel', 'left');
        if ($scheduleId > 0) $this->ci->db->where('r.id_jadwal', (string)$scheduleId);
        elseif (!$this->auth->globalManager($user)) {
            $ids = $this->service->ownedScheduleIds($user); $this->ci->db->where_in('r.id_jadwal', array_map('strval', $ids ?: [0]));
        }
        return $this->ci->db->order_by('r.id_rekap', 'DESC')->limit(500)->get()->result();
    }

    public function exportHasil($user, int $scheduleId, string $format): array
    {
        $data = $this->hasil($user, $scheduleId, []); $headers = ['NIS', 'Nama Siswa', 'Kelas', 'No Peserta', 'PG', 'Kompleks', 'Jodohkan', 'Isian', 'Esai', 'Total']; $rows = [];
        foreach ($data['items'] as $row) $rows[] = [$row->nis, $row->nama_siswa, $row->nama_kelas, $row->nomor_peserta, $row->pg_nilai, $row->kompleks_nilai, $row->jodohkan_nilai, $row->isian_nilai, $row->essai_nilai, $row->total_nilai];
        if ($format === 'xlsx') { $writer = new SimpleXlsxWriter(); return ['bytes' => $writer->buildXlsx('Hasil CBT', [], $headers, $rows), 'filename' => 'hasil_cbt_' . $scheduleId . '.xlsx', 'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']; }
        $stream = fopen('php://temp', 'w+'); fputcsv($stream, $headers); foreach ($rows as $row) fputcsv($stream, $row); rewind($stream); $bytes = stream_get_contents($stream); fclose($stream);
        return ['bytes' => $bytes, 'filename' => 'hasil_cbt_' . $scheduleId . '.csv', 'mime' => 'text/csv; charset=utf-8'];
    }

    public function printData($user, int $scheduleId, string $type): array
    {
        $schedule = $this->auth->schedule($scheduleId); $this->auth->assertStatusAccess($user, $scheduleId); $bank = $this->auth->bank((int)$schedule->id_bank); $students = $this->service->eligibleStudents($scheduleId); $items = [];
        foreach ($students as $student) { $placement = $this->placement((int)$student->id_siswa, $schedule); $items[] = ['id_siswa' => (int)$student->id_siswa, 'nis' => $student->nis, 'nama_siswa' => $student->nama, 'nama_kelas' => $student->nama_kelas, 'nomor_peserta' => $placement->nomor_peserta ?? '-', 'nama_ruang' => $placement->nama_ruang ?? '-', 'nama_sesi' => $placement->nama_sesi ?? '-']; }
        $proctors = $this->ci->db->select('p.*, g.nama_guru, r.nama_ruang, s.nama_sesi')->from('cbt_pengawas p')->join('master_guru g', 'g.id_guru = p.id_guru', 'left')->join('cbt_ruang r', 'r.id_ruang = p.id_ruang', 'left')->join('cbt_sesi s', 's.id_sesi = p.id_sesi', 'left')->where('p.id_jadwal', (string)$scheduleId)->get()->result();
        if (!$this->auth->globalManager($user) && !$this->auth->ownsSchedule($user, $scheduleId)) {
            $allowed = [];
            foreach ($this->auth->proctorAssignments($scheduleId, $this->auth->guruId($user)) as $row) $allowed[(int)$row->id_ruang . ':' . (int)$row->id_sesi] = true;
            $items = array_values(array_filter($items, function ($row) use ($allowed, $schedule) {
                $placement = $this->placement((int)$row['id_siswa'], $schedule);
                return $placement && !empty($allowed[(int)$placement->ruang_id . ':' . (int)$placement->sesi_id]);
            }));
        }
        $kop = [];
        foreach (['kartu' => 'cbt_kop_kartu', 'absen' => 'cbt_kop_absensi', 'berita' => 'cbt_kop_berita'] as $key => $table) { $row = $this->ci->db->order_by($key === 'kartu' ? 'id_set_kartu' : 'id_kop', 'DESC')->limit(1)->get($table)->row(); $kop[$key] = $row ? (array)$row : []; }
        return ['type' => $type, 'jadwal' => $schedule, 'bank' => $bank, 'items' => $type === 'pengawas' ? $proctors : $items, 'kop' => $kop];
    }
}
