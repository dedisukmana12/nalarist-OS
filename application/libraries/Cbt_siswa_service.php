<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Cbt_exception.php';
require_once __DIR__ . '/Cbt_authorization.php';
require_once __DIR__ . '/Cbt_files.php';
require_once __DIR__ . '/Cbt_service.php';
require_once __DIR__ . '/Cbt_pelaksanaan_service.php';

/** Student CBT execution with server-owned identity, timing, autosave, and scoring. */
class Cbt_siswa_service extends Cbt_pelaksanaan_service
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureColumn('cbt_jadwal', 'exam_browser_required', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->ensureColumn('cbt_durasi_siswa', 'proktor_locked', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->ensureColumn('cbt_durasi_siswa', 'exam_browser_verified', 'TINYINT(1) NOT NULL DEFAULT 0');
    }

    protected function ensureColumn(string $table, string $column, string $definition): void
    {
        $exists = $this->ci->db->query("SHOW COLUMNS FROM `{$table}` LIKE ?", [$column])->row();
        if (!$exists) $this->ci->db->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    }

    public function schedules(int $studentId, int $classId, int $idTp, int $idSmt): array
    {
        if ($classId <= 0) return [];
        $rows = $this->ci->db->select('j.*, b.bank_kode, b.bank_nama, b.bank_kelas, m.nama_mapel, jn.nama_jenis')
            ->from('cbt_jadwal j')->join('cbt_bank_soal b', 'b.id_bank = j.id_bank', 'left')
            ->join('master_mapel m', 'm.id_mapel = b.bank_mapel_id', 'left')->join('cbt_jenis jn', 'jn.id_jenis = j.id_jenis', 'left')
            ->where('j.id_tp', $idTp)->where('j.id_smt', $idSmt)->where('j.status', 1)
            ->order_by('j.tgl_mulai', 'DESC')->limit(100)->get()->result();
        $durations = [];
        foreach ($this->ci->db->select('id_jadwal, status, mulai, selesai, proktor_locked, exam_browser_verified')->where('id_siswa', $studentId)->get('cbt_durasi_siswa')->result() as $row) {
            $durations[(int)$row->id_jadwal] = $row;
        }
        $scores = [];
        foreach ($this->ci->db->select('id_jadwal, pg_nilai, kompleks_nilai, jodohkan_nilai, isian_nilai, essai_nilai')->where('id_siswa', $studentId)->get('cbt_nilai')->result() as $row) {
            $scores[(int)$row->id_jadwal] = $row;
        }
        $out = [];
        foreach ($rows as $row) {
            if (!$this->classAssigned($row->bank_kelas, $classId)) continue;
            $duration = $durations[(int)$row->id_jadwal] ?? null;
            $score = $scores[(int)$row->id_jadwal] ?? null;
            $out[] = [
                'id_jadwal' => (int)$row->id_jadwal,
                'bank_kode' => $row->bank_kode,
                'bank_nama' => $row->bank_nama,
                'nama_mapel' => $row->nama_mapel,
                'nama_jenis' => $row->nama_jenis,
                'tgl_mulai' => $row->tgl_mulai,
                'tgl_selesai' => $row->tgl_selesai,
                'durasi_menit' => (int)$row->durasi_ujian,
                'token_wajib' => (int)$row->token === 1,
                'exam_browser_required' => (int)$row->exam_browser_required === 1,
                'hasil_tampil' => (int)$row->hasil_tampil === 1,
                'status' => $duration && (int)$duration->status === 2 ? 'selesai' : ($duration && (int)$duration->status === 1 ? 'mengerjakan' : 'belum_mulai'),
                'mulai' => $duration->mulai ?? null,
                'selesai' => $duration->selesai ?? null,
                'proktor_locked' => $duration ? (int)$duration->proktor_locked === 1 : false,
                'total_nilai' => $score && (int)$row->hasil_tampil === 1 ? round((float)$score->pg_nilai + (float)$score->kompleks_nilai + (float)$score->jodohkan_nilai + (float)$score->isian_nilai + (float)$score->essai_nilai, 2) : null,
            ];
        }
        return $out;
    }

    public function start(int $studentId, int $classId, int $scheduleId, string $token, int $userId, string $proof, string $proofTimestamp, string $nonce, string $ip, string $agent): array
    {
        $schedule = $this->ci->db->get_where('cbt_jadwal', ['id_jadwal' => $scheduleId])->row();
        if (!$schedule) throw new Cbt_exception('Jadwal ujian tidak ditemukan.', 404, 'NOT_FOUND');
        $this->assertScheduleWindow($schedule);
        $this->assertEligible($scheduleId, $studentId, $classId);
        $this->assertToken($schedule, $token);

        $bank = $this->auth->bank((int)$schedule->id_bank);
        $expected = (int)$bank->tampil_pg + (int)$bank->tampil_kompleks + (int)$bank->tampil_jodohkan + (int)$bank->tampil_isian + (int)$bank->tampil_esai;
        for ($offset = 0; $offset < 100000; $offset += 100) {
            $existingCount = (int)$this->ci->db->where(['id_jadwal' => $scheduleId, 'id_siswa' => $studentId])->count_all_results('cbt_soal_siswa');
            if ($existingCount >= $expected) break;
            $generated = $this->service->preGenerate($scheduleId, $offset, 100);
            if ((int)($generated['processed'] ?? 0) === 0) break;
        }
        $existingCount = (int)$this->ci->db->where(['id_jadwal' => $scheduleId, 'id_siswa' => $studentId])->count_all_results('cbt_soal_siswa');
        if ($existingCount < $expected) throw new Cbt_exception('Paket soal siswa belum lengkap. Hubungi pengawas.', 409, 'PACKAGE_INCOMPLETE');

        return $this->transactional(function () use ($scheduleId, $studentId, $classId, $token, $userId, $proof, $proofTimestamp, $nonce, $ip, $agent) {
            $locked = $this->scheduleLocked($scheduleId);
            $this->assertScheduleWindow($locked);
            $this->assertEligible($scheduleId, $studentId, $classId);
            $this->assertToken($locked, $token);
            $duration = $this->ensureDurationLocked($scheduleId, $studentId);
            if ((int)$duration->status === 2) throw new Cbt_exception('Ujian sudah selesai dan tidak dapat dibuka kembali.', 409, 'ALREADY_FINISHED');
            if ((int)$duration->proktor_locked === 1) throw new Cbt_exception('Ujian dikunci proktor. Hubungi pengawas untuk membuka kunci.', 409, 'PROCTOR_LOCKED');
            $required = (int)$locked->exam_browser_required === 1;
            $alreadyVerified = (int)$duration->status === 1 && (int)$duration->exam_browser_verified === 1;
            if ($required && !$alreadyVerified) $this->verifyExamBrowserProof($locked, $studentId, $userId, $proof, $proofTimestamp, $nonce);
            $now = date('Y-m-d H:i:s');
            if ((int)$duration->status === 0) {
                $this->assertDb((bool)$this->ci->db->where('id_durasi', $duration->id_durasi)->update('cbt_durasi_siswa', [
                    'status' => 1, 'mulai' => $now, 'selesai' => null, 'lama_ujian' => null,
                    'exam_browser_verified' => $required ? 1 : 0,
                ]), 'Ujian gagal dimulai.');
                $this->writeLog($scheduleId, $studentId, 1, 'Siswa memulai ujian CBT.', 0, null);
            } elseif ($required && !$alreadyVerified) {
                $this->assertDb((bool)$this->ci->db->where('id_durasi', $duration->id_durasi)->update('cbt_durasi_siswa', ['exam_browser_verified' => 1]), 'Verifikasi ExamBrowser gagal disimpan.');
            }
            $fresh = $this->ci->db->get_where('cbt_durasi_siswa', ['id_durasi' => $duration->id_durasi])->row();
            return [
                'id_jadwal' => $scheduleId,
                'status' => 'mengerjakan',
                'mulai' => $fresh->mulai,
                'server_time' => $now,
                'remaining_seconds' => $this->remainingSeconds($locked, $fresh),
                'exam_browser_required' => $required,
            ];
        });
    }

    protected function verifyExamBrowserProof($schedule, int $studentId, int $userId, string $proof, string $timestamp, string $nonce): void
    {
        $secret = defined('NOS_EXAM_BROWSER_SECRET') ? (string)NOS_EXAM_BROWSER_SECRET : '';
        if (strlen($secret) < 32) throw new Cbt_exception('ExamBrowser belum dikonfigurasi oleh sekolah.', 503, 'EXAM_BROWSER_NOT_CONFIGURED');
        if (!ctype_digit($timestamp) || abs(time() - (int)$timestamp) > 300 || !preg_match('/^[a-f0-9]{16,64}$/i', $nonce) || !preg_match('/^[a-f0-9]{64}$/i', $proof)) {
            throw new Cbt_exception('Bukti peluncuran ExamBrowser tidak valid atau kedaluwarsa.', 403, 'INVALID_EXAM_BROWSER_PROOF');
        }
        $sessionId = method_exists($this->ci->session, 'session_id') ? (string)$this->ci->session->session_id() : (string)session_id();
        $payload = 'v1|' . (int)$schedule->id_jadwal . '|' . $studentId . '|' . $userId . '|' . $sessionId . '|' . $timestamp . '|' . $nonce;
        $expected = hash_hmac('sha256', $payload, $secret);
        if (!hash_equals($expected, strtolower($proof))) throw new Cbt_exception('Bukti peluncuran ExamBrowser tidak valid.', 403, 'INVALID_EXAM_BROWSER_PROOF');
        $used = $this->ci->session->userdata('exam_browser_nonces');
        $used = is_array($used) ? $used : [];
        foreach ($used as $key => $usedAt) if (time() - (int)$usedAt > 600) unset($used[$key]);
        if (isset($used[$nonce])) throw new Cbt_exception('Bukti ExamBrowser sudah digunakan.', 403, 'REPLAYED_EXAM_BROWSER_PROOF');
        $used[$nonce] = time();
        $this->ci->session->set_userdata('exam_browser_nonces', $used);
    }

    public function package(int $studentId, int $classId, int $scheduleId): array
    {
        $state = $this->activeState($studentId, $classId, $scheduleId);
        $rows = $this->ci->db->select('ss.id_soal_siswa, ss.id_soal, ss.jenis_soal, ss.no_soal_alias, ss.jawaban_siswa, ss.opsi_alias_a, ss.opsi_alias_b, ss.opsi_alias_c, ss.opsi_alias_d, ss.opsi_alias_e, q.soal, q.opsi_a, q.opsi_b, q.opsi_c, q.opsi_d, q.opsi_e, q.file, q.tipe_file')
            ->from('cbt_soal_siswa ss')->join('cbt_soal q', 'q.id_soal = ss.id_soal', 'left')
            ->where('ss.id_jadwal', $scheduleId)->where('ss.id_siswa', $studentId)->order_by('ss.no_soal_alias')->get()->result();
        $items = [];
        foreach ($rows as $row) {
            $options = [];
            foreach (['a', 'b', 'c', 'd', 'e'] as $letter) {
                $sourceLetter = strtolower((string)$row->{'opsi_alias_' . $letter});
                $options[$letter] = $this->sanitize((string)($row->{'opsi_' . $sourceLetter} ?? ''));
            }
            $items[] = [
                'id_soal_siswa' => $row->id_soal_siswa,
                'id_soal' => (int)$row->id_soal,
                'jenis_soal' => (int)$row->jenis_soal,
                'no_soal_alias' => (int)$row->no_soal_alias,
                'soal' => $this->sanitize((string)$row->soal),
                'opsi' => $options,
                'jawaban_siswa' => $row->jawaban_siswa,
                'file_url' => !empty($row->file) ? base_url($row->file) : null,
                'tipe_file' => $row->tipe_file,
            ];
        }
        return array_merge($state, ['items' => $items]);
    }

    public function autosave(int $studentId, int $classId, int $scheduleId, array $answers): array
    {
        if (!$answers) throw new Cbt_exception('Tidak ada jawaban untuk disimpan.');
        if (count($answers) > 200) throw new Cbt_exception('Maksimal 200 jawaban per sinkronisasi.');
        return $this->transactional(function () use ($studentId, $classId, $scheduleId, $answers) {
            $schedule = $this->scheduleLocked($scheduleId);
            $duration = $this->ensureDurationLocked($scheduleId, $studentId);
            $this->assertActiveDuration($schedule, $duration, $studentId, $classId);
            if ($this->remainingSeconds($schedule, $duration) <= 0) throw new Cbt_exception('Waktu ujian telah habis. Silakan selesaikan ujian.', 409, 'EXAM_TIME_EXPIRED');
            $saved = $this->persistAnswers($scheduleId, $studentId, $answers);
            return ['saved' => $saved, 'server_time' => date('Y-m-d H:i:s'), 'remaining_seconds' => $this->remainingSeconds($schedule, $duration)];
        });
    }

    protected function persistAnswers(int $scheduleId, int $studentId, array $answers): int
    {
        if (count($answers) > 200) throw new Cbt_exception('Maksimal 200 jawaban per sinkronisasi.');
        $saved = 0;
        foreach ($answers as $id => $raw) {
            $id = substr((string)$id, 0, 15);
            $row = $this->ci->db->query('SELECT * FROM cbt_soal_siswa WHERE id_soal_siswa = ? AND id_jadwal = ? AND id_siswa = ? LIMIT 1 FOR UPDATE', [$id, $scheduleId, $studentId])->row();
            if (!$row) throw new Cbt_exception('Soal tidak valid untuk peserta ini.', 422, 'INVALID_QUESTION');
            $answer = $this->normalizeAnswer((int)$row->jenis_soal, $raw);
            $this->assertDb((bool)$this->ci->db->where('id_soal_siswa', $id)->update('cbt_soal_siswa', ['jawaban_siswa' => $answer]), 'Jawaban gagal disimpan.');
            $saved++;
        }
        return $saved;
    }

    public function violation(int $studentId, int $classId, int $scheduleId, string $event, string $detail, string $ip, string $agent): void
    {
        $schedule = $this->ci->db->get_where('cbt_jadwal', ['id_jadwal' => $scheduleId])->row();
        if (!$schedule) throw new Cbt_exception('Jadwal ujian tidak ditemukan.', 404, 'NOT_FOUND');
        $this->assertEligible($scheduleId, $studentId, $classId);
        $duration = $this->ci->db->get_where('cbt_durasi_siswa', ['id_jadwal' => $scheduleId, 'id_siswa' => $studentId])->row();
        if (!$duration || (int)$duration->status !== 1) throw new Cbt_exception('Pelanggaran hanya dapat dicatat saat ujian berlangsung.', 409, 'INVALID_STATE');
        $allowed = ['visibility_hidden', 'window_blur', 'exam_browser_exit', 'focus_lost'];
        $event = in_array($event, $allowed, true) ? $event : 'focus_lost';
        $this->assertDb((bool)$this->ci->db->insert('log_ujian', [
            'id_siswa' => $studentId, 'id_jadwal' => $scheduleId, 'log_type' => 6,
            'log_desc' => mb_substr($event . ': ' . trim($detail), 0, 65535),
            'address' => $ip, 'agent' => $agent, 'device' => 'web', 'reset' => 0,
        ]), 'Log pelanggaran gagal disimpan.');
    }

    public function finish(int $studentId, int $classId, int $scheduleId, array $finalAnswers = []): array
    {
        return $this->transactional(function () use ($studentId, $classId, $scheduleId, $finalAnswers) {
            $schedule = $this->scheduleLocked($scheduleId);
            $this->assertScheduleWindow($schedule, true);
            $this->assertEligible($scheduleId, $studentId, $classId);
            $duration = $this->ensureDurationLocked($scheduleId, $studentId);
            if ((int)$duration->proktor_locked === 1) throw new Cbt_exception('Ujian masih dikunci proktor.', 409, 'PROCTOR_LOCKED');
            if ((int)$duration->status === 2) return $this->result($schedule, $studentId, true);
            if ((int)$duration->status !== 1) throw new Cbt_exception('Ujian belum dimulai.', 409, 'INVALID_STATE');
            if ((int)$schedule->exam_browser_required === 1 && (int)$duration->exam_browser_verified !== 1) throw new Cbt_exception('Verifikasi ExamBrowser belum terpenuhi.', 403, 'EXAM_BROWSER_REQUIRED');
            if ($finalAnswers) $this->persistAnswers($scheduleId, $studentId, $finalAnswers);
            $now = date('Y-m-d H:i:s');
            $elapsed = $duration->mulai ? max(0, (int)round((time() - strtotime((string)$duration->mulai)) / 60)) : 0;
            $this->assertDb((bool)$this->ci->db->where('id_durasi', $duration->id_durasi)->update('cbt_durasi_siswa', [
                'status' => 2, 'selesai' => $now, 'lama_ujian' => sprintf('%02d:%02d:00', intdiv($elapsed, 60), $elapsed % 60),
            ]), 'Ujian gagal diselesaikan.');
            $this->ci->db->where(['id_jadwal' => $scheduleId, 'id_siswa' => $studentId])->update('cbt_soal_siswa', ['soal_end' => 1]);
            $this->writeLog($scheduleId, $studentId, 2, 'Siswa menyelesaikan ujian CBT.', 0, $now);
            $score = $this->recalculate($scheduleId, $studentId);
            return $this->result($schedule, $studentId, true, $score);
        });
    }

    public function results(int $studentId): array
    {
        $rows = $this->ci->db->select('n.*, j.hasil_tampil, j.tgl_mulai, b.bank_kode, m.nama_mapel')
            ->from('cbt_nilai n')->join('cbt_jadwal j', 'j.id_jadwal = n.id_jadwal', 'left')
            ->join('cbt_bank_soal b', 'b.id_bank = j.id_bank', 'left')->join('master_mapel m', 'm.id_mapel = b.bank_mapel_id', 'left')
            ->where('n.id_siswa', $studentId)->order_by('n.id_nilai', 'DESC')->limit(100)->get()->result();
        return array_map(function ($row) {
            $visible = (int)$row->hasil_tampil === 1;
            return [
                'id_jadwal' => (int)$row->id_jadwal, 'bank_kode' => $row->bank_kode, 'nama_mapel' => $row->nama_mapel,
                'tgl_mulai' => $row->tgl_mulai, 'hasil_tampil' => $visible, 'dikoreksi' => (int)$row->dikoreksi === 1,
                'pg_benar' => $visible ? (int)$row->pg_benar : null,
                'pg_nilai' => $visible ? (float)$row->pg_nilai : null,
                'kompleks_nilai' => $visible ? (float)$row->kompleks_nilai : null,
                'jodohkan_nilai' => $visible ? (float)$row->jodohkan_nilai : null,
                'isian_nilai' => $visible ? (float)$row->isian_nilai : null,
                'essai_nilai' => $visible ? (float)$row->essai_nilai : null,
                'total_nilai' => $visible ? round((float)$row->pg_nilai + (float)$row->kompleks_nilai + (float)$row->jodohkan_nilai + (float)$row->isian_nilai + (float)$row->essai_nilai, 2) : null,
            ];
        }, $rows);
    }

    protected function result($schedule, int $studentId, bool $finished, ?array $score = null): array
    {
        $visible = (int)$schedule->hasil_tampil === 1;
        if (!$finished) throw new Cbt_exception('Ujian belum selesai.', 409, 'INVALID_STATE');
        $payload = ['id_jadwal' => (int)$schedule->id_jadwal, 'status' => 'selesai', 'hasil_tampil' => $visible, 'server_time' => date('Y-m-d H:i:s')];
        if ($visible) {
            return [
                'id_jadwal' => (int)$schedule->id_jadwal, 'status' => 'selesai', 'hasil_tampil' => $visible, 'server_time' => date('Y-m-d H:i:s'),
                'nilai' => $score ?? $this->storedScore((int)$schedule->id_jadwal, $studentId),
            ];
        }
        return $payload;
    }

    protected function storedScore(int $scheduleId, int $studentId): array
    {
        $row = $this->ci->db->get_where('cbt_nilai', ['id_jadwal' => $scheduleId, 'id_siswa' => $studentId])->row();
        if (!$row) return ['pg_benar' => 0, 'pg_nilai' => 0, 'kompleks_nilai' => 0, 'jodohkan_nilai' => 0, 'isian_nilai' => 0, 'essai_nilai' => 0, 'total' => 0];
        return [
            'pg_benar' => (int)$row->pg_benar, 'pg_nilai' => (float)$row->pg_nilai, 'kompleks_nilai' => (float)$row->kompleks_nilai,
            'jodohkan_nilai' => (float)$row->jodohkan_nilai, 'isian_nilai' => (float)$row->isian_nilai, 'essai_nilai' => (float)$row->essai_nilai,
            'total' => round((float)$row->pg_nilai + (float)$row->kompleks_nilai + (float)$row->jodohkan_nilai + (float)$row->isian_nilai + (float)$row->essai_nilai, 2),
        ];
    }

    protected function activeState(int $studentId, int $classId, int $scheduleId): array
    {
        $schedule = $this->ci->db->get_where('cbt_jadwal', ['id_jadwal' => $scheduleId])->row();
        if (!$schedule) throw new Cbt_exception('Jadwal ujian tidak ditemukan.', 404, 'NOT_FOUND');
        $this->assertScheduleWindow($schedule);
        $this->assertEligible($scheduleId, $studentId, $classId);
        $duration = $this->ci->db->get_where('cbt_durasi_siswa', ['id_jadwal' => $scheduleId, 'id_siswa' => $studentId])->row();
        $this->assertActiveDuration($schedule, $duration, $studentId, $classId);
        $remaining = $this->remainingSeconds($schedule, $duration);
        if ($remaining <= 0) throw new Cbt_exception('Waktu ujian telah habis. Silakan selesaikan ujian.', 409, 'EXAM_TIME_EXPIRED');
        return [
            'id_jadwal' => $scheduleId,
            'id_siswa' => $studentId,
            'status' => 'mengerjakan',
            'mulai' => $duration->mulai,
            'server_time' => date('Y-m-d H:i:s'),
            'remaining_seconds' => $remaining,
            'exam_browser_required' => (int)$schedule->exam_browser_required === 1,
        ];
    }

    protected function assertActiveDuration($schedule, $duration, int $studentId, int $classId): void
    {
        if (!$duration || (int)$duration->status !== 1) throw new Cbt_exception('Ujian belum dimulai atau sudah selesai.', 409, 'INVALID_STATE');
        if ((int)$duration->proktor_locked === 1) throw new Cbt_exception('Ujian dikunci proktor.', 409, 'PROCTOR_LOCKED');
        if ((int)$schedule->exam_browser_required === 1 && (int)$duration->exam_browser_verified !== 1) throw new Cbt_exception('Verifikasi ExamBrowser belum terpenuhi.', 403, 'EXAM_BROWSER_REQUIRED');
        $this->assertEligible((int)$schedule->id_jadwal, $studentId, $classId);
    }

    protected function assertScheduleWindow($schedule, bool $allowExpired = false): void
    {
        if ((int)$schedule->status !== 1) throw new Cbt_exception('Jadwal ujian tidak aktif.', 409, 'SCHEDULE_INACTIVE');
        $now = time();
        $start = strtotime((string)$schedule->tgl_mulai);
        $endText = (string)$schedule->tgl_selesai;
        if (strlen($endText) === 10) $endText .= ' 23:59:59';
        $end = strtotime($endText);
        if ($start && $now < $start) throw new Cbt_exception('Ujian belum dimulai.', 409, 'SCHEDULE_NOT_STARTED');
        if ($end && $now > $end && !$allowExpired) throw new Cbt_exception('Jadwal ujian telah berakhir.', 409, 'SCHEDULE_EXPIRED');
    }

    protected function assertEligible(int $scheduleId, int $studentId, int $classId): void
    {
        foreach ($this->service->eligibleStudents($scheduleId) as $row) {
            if ((int)$row->id_siswa === $studentId && (int)$row->id_kelas === $classId) return;
        }
        throw new Cbt_exception('Siswa bukan peserta jadwal ujian ini.', 403, 'FORBIDDEN');
    }

    protected function assertToken($schedule, string $token): void
    {
        if ((int)$schedule->token !== 1) return;
        $row = $this->ci->db->order_by('id_token', 'DESC')->limit(1)->get('cbt_token')->row();
        $expected = $row ? strtoupper(trim((string)$row->token)) : '';
        if ($expected === '' || !hash_equals($expected, strtoupper(trim($token)))) throw new Cbt_exception('Token ujian tidak valid.', 403, 'INVALID_TOKEN');
    }

    protected function remainingSeconds($schedule, $duration): int
    {
        if (!$duration || !$duration->mulai) return 0;
        $allowed = ((int)$schedule->durasi_ujian + (int)($duration->tambahan_waktu_menit ?? 0)) * 60;
        $end = strtotime((string)$duration->mulai) + $allowed;
        $scheduleEnd = (string)$schedule->tgl_selesai;
        if (strlen($scheduleEnd) === 10) $scheduleEnd .= ' 23:59:59';
        $scheduleTimestamp = strtotime($scheduleEnd);
        if ($scheduleTimestamp) $end = min($end, $scheduleTimestamp);
        return max(0, $end - time());
    }

    protected function normalizeAnswer(int $type, $raw): ?string
    {
        if ($raw === null || $raw === '') return null;
        if ($type === 1) {
            $answer = strtoupper(trim((string)$raw));
            if (!in_array($answer, ['A', 'B', 'C', 'D', 'E'], true)) throw new Cbt_exception('Jawaban PG harus A-E.');
            return $answer;
        }
        if ($type === 2) {
            $value = is_array($raw) ? $raw : json_decode((string)$raw, true);
            if (!is_array($value) || count($value) < 1 || count($value) > 5) throw new Cbt_exception('Jawaban PG kompleks tidak valid.');
            $value = array_values(array_unique(array_map(static function ($item) { return strtoupper(trim((string)$item)); }, $value)));
            foreach ($value as $answer) if (!in_array($answer, ['A', 'B', 'C', 'D', 'E'], true)) throw new Cbt_exception('Jawaban PG kompleks harus A-E.');
            sort($value);
            return json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if ($type === 3) {
            $value = is_array($raw) ? $raw : json_decode((string)$raw, true);
            if (!is_array($value) || count($value) < 1 || count($value) > 50) throw new Cbt_exception('Jawaban menjodohkan tidak valid.');
            foreach ($value as $left => $right) {
                if ((string)$left === '' || !is_scalar($right) || trim((string)$right) === '') throw new Cbt_exception('Pasangan menjodohkan tidak valid.');
            }
            return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $text = trim((string)$raw);
        $max = $type === 5 ? 20000 : 2000;
        if (mb_strlen($text) > $max) throw new Cbt_exception('Jawaban melebihi batas karakter.');
        return $text;
    }

    protected function classAssigned($raw, int $classId): bool
    {
        $data = is_array($raw) ? $raw : @unserialize((string)$raw);
        if (!is_array($data)) $data = json_decode((string)$raw, true);
        if (!is_array($data) || !$data) return true;
        foreach ($data as $item) {
            $id = is_array($item) ? (int)($item['kelas_id'] ?? $item['id_kelas'] ?? 0) : (int)$item;
            if ($id === $classId) return true;
        }
        return false;
    }

    protected function sanitize(string $html): string
    {
        return $this->ci->html_sanitizer->clean($html);
    }
}
