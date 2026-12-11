<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';

/**
 * Api_v1_presensi — gate attendance, KBM journals, cards, reports and WA center.
 */
class Api_v1_presensi extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Sekolah_profile_model', 'sekolah_profile');
        $this->load->model('Periode_akademik_model', 'periode_akademik');
        $this->load->model('Presensi_model', 'presensi');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->requireFeature('presensi', 'Presensi Terpadu & WhatsApp');
    }

    protected function periode(): array
    {
        $tp = $this->periode_akademik->getTahunActive();
        $smt = $this->periode_akademik->getSemesterActive();
        return [
            'id_tp' => $tp ? (int)$tp->id_tp : 0,
            'tahun' => $tp ? $tp->tahun : null,
            'id_smt' => $smt ? (int)$smt->id_smt : 0,
            'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null,
        ];
    }

    protected function canOverride($user): bool
    {
        return $this->api_policy->can('presensi', 'manage', $user) || in_array('bk', $this->api_policy->forUser($user)['groups'] ?? [], true);
    }

    protected function requireOverride($user): void
    {
        if (!$this->canOverride($user)) $this->sendError(403, 'FORBIDDEN', 'Hanya pimpinan, TU, kesiswaan, Admin, atau Guru BK yang dapat melakukan aksi ini.');
    }

    protected function currentGuru($user)
    {
        $p = $this->periode();
        return $this->sekolah_profile->getDataGuruByUserId((int)$user->id, $p['id_tp'], $p['id_smt']);
    }

    protected function sanitizeStudent($row)
    {
        if (!$row) return $row;
        foreach (['nohp_ayah', 'nohp_ibu', 'nohp_wali', 'wa_ortu', 'password', 'tempat_lahir', 'tanggal_lahir'] as $field) unset($row->$field);
        return $row;
    }

    protected function sanitizeRadar(array $radar): array
    {
        foreach ($radar['cards'] ?? [] as $card) {
            unset($card->no_hp_guru);
            if (!empty($card->jurnal)) unset($card->jurnal->created_by);
        }
        return $radar;
    }

    protected function assertJurnalOwner($jurnal, $user): void
    {
        if (!$jurnal) $this->sendError(404, 'NOT_FOUND', 'Jurnal KBM tidak ditemukan.');
        if ($this->canOverride($user)) return;
        $guru = $this->currentGuru($user);
        if (!$guru || (int)$jurnal->id_guru !== (int)$guru->id_guru) {
            $this->sendError(403, 'FORBIDDEN', 'Anda hanya dapat mengakses jurnal KBM milik sendiri.');
        }
    }

    protected function prepareKbmInput(array $in, $user): array
    {
        $p = $this->periode();
        $in['id_tp'] = $p['id_tp'];
        $in['id_smt'] = $p['id_smt'];
        $in['user_id'] = (int)$user->id;
        $classId = (int)($in['id_kelas'] ?? 0);
        $class = $this->db->get_where('master_kelas', ['id_kelas' => $classId, 'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->row();
        if (!$class) $this->sendError(422, 'VALIDATION_ERROR', 'Kelas tidak ditemukan pada periode aktif.');
        $override = $this->canOverride($user);
        $method = (string)($in['metode_validasi'] ?? 'double_lock');
        if (!$override && $method === 'piket_tugas') $this->sendError(403, 'FORBIDDEN', 'Validasi piket tugas hanya dapat digunakan oleh pengelola.');
        if ($override) return $in;

        $guru = $this->currentGuru($user);
        if (!$guru) $this->sendError(403, 'FORBIDDEN', 'Profil guru aktif tidak ditemukan.');
        $in['id_guru'] = (int)$guru->id_guru;
        $jamKe = max(1, (int)($in['jam_ke'] ?? 1));
        $tanggal = (string)($in['tanggal'] ?? date('Y-m-d'));
        $hari = (int)date('N', strtotime($tanggal));
        if ($hari === 7) {
            $this->sendError(422, 'NON_SCHOOL_DAY', 'Hari Minggu bukan hari aktif jadwal KBM reguler.');
        }
        $schedules = $this->presensi->getSchedulesForDay($p['id_tp'], $p['id_smt'], $hari, $classId, (int)$guru->id_guru);
        $matched = false;
        foreach ($schedules as $schedule) {
            if ((int)$schedule->jam_ke === $jamKe && (int)$schedule->id_guru === (int)$guru->id_guru) { $matched = true; break; }
        }
        if (!$matched) $this->sendError(403, 'FORBIDDEN', 'Kelas/jam ini tidak sesuai jadwal mengajar Anda.');
        $existing = $this->db->get_where('presensi_kbm_jurnal', ['tanggal' => $tanggal, 'id_kelas' => $classId, 'jam_ke' => $jamKe])->row();
        if ($existing && (int)$existing->id_guru !== (int)$guru->id_guru) $this->sendError(409, 'JOURNAL_OWNED_BY_OTHER', 'Sesi KBM ini sudah dimiliki guru lain.');
        return $in;
    }

    public function overview()
    {
        $this->requirePermission('presensi', 'view');
        $p = $this->periode();
        $today = trim((string)$this->input->get('tanggal', true)) ?: date('Y-m-d');
        $jamKe = (int)$this->input->get('jam_ke') ?: (int)$this->presensi->getCurrentJamKeNow($p['id_tp'], $p['id_smt']);
        if ($jamKe <= 0) $jamKe = 1;
        $idKelas = (int)$this->input->get('id_kelas') ?: null;
        $manage = $this->api_policy->can('presensi', 'manage');
        $radar = $this->sanitizeRadar($this->presensi->getRadarKbmLive($p['id_tp'], $p['id_smt'], $today, $jamKe));
        $this->sendSuccess([
            'tanggal' => $today,
            'jam_ke' => $jamKe,
            'gate_stats' => $this->presensi->getTodayGateStats($p['id_tp'], $p['id_smt'], $today),
            'recent_logs' => $manage ? $this->presensi->getRecentGateLogs($today, 50, $idKelas) : [],
            'radar' => $radar,
            'izin_ortu' => $manage ? $this->presensi->getIzinOrtuList($p['id_tp'], $p['id_smt'], null, $idKelas) : [],
            'wa_stats' => $manage ? $this->presensi->getWaOutboxStats() : ['total' => 0, 'antri' => 0, 'terkirim' => 0, 'gagal' => 0, 'dilewati' => 0],
            'kelas_list' => $this->presensi->getActiveClassesWithTokensAndOfficers($p['id_tp'], $p['id_smt']),
            'can_manage' => $manage,
            'safety_truancy' => $this->api_policy->can('presensi','manage') ? $this->db->select('a.*,ms.nama,ms.nis,mk.nama_kelas,mm.nama_mapel')
                ->from('safety_truancy_alerts a')->join('master_siswa ms','ms.id_siswa=a.id_siswa','left')
                ->join('master_kelas mk','mk.id_kelas=a.id_kelas','left')->join('master_mapel mm','mm.id_mapel=a.id_mapel','left')
                ->where('a.tanggal',$today)->order_by('a.detected_at','DESC')->limit(100)->get()->result() : [],
        ], 'Data Presensi & Radar KBM berhasil dimuat.');
    }

    public function reviewIzin()
    {
        $user = $this->requirePostPermission('presensi', 'manage');
        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $decision = trim((string)($in['keputusan'] ?? ''));
        $note = trim((string)($in['catatan'] ?? ''));
        if ($id <= 0 || !in_array($decision, ['disetujui', 'ditolak'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'ID izin dan keputusan wajib valid.');
        if (!$this->presensi->reviewIzinOrtu($id, $decision, $note, (int)$user->id)) $this->sendError(404, 'NOT_FOUND', 'Pengajuan izin tidak ditemukan.');
        $this->sendSuccess(['id' => $id, 'keputusan' => $decision], 'Status pengajuan izin orang tua diperbarui.');
    }

    public function gate()
    {
        $this->requirePermission('presensi', 'manage');
        $p = $this->periode();
        $today = date('Y-m-d');
        $classId = (int)$this->input->get('id_kelas') ?: null;
        $this->sendSuccess([
            'tanggal' => $today,
            'day_config' => $this->presensi->getDayConfig($today),
            'default_mode' => $this->presensi->getDefaultScanModeNow(),
            'stats' => $this->presensi->getTodayGateStats($p['id_tp'], $p['id_smt'], $today),
            'recent_logs' => $this->presensi->getRecentGateLogs($today, 60, $classId),
            'unscanned' => $this->presensi->getUnscannedStudents($p['id_tp'], $p['id_smt'], $today, $classId),
            'kelas_list' => $this->presensi->getActiveClassesWithTokensAndOfficers($p['id_tp'], $p['id_smt']),
        ], 'Data scanner gerbang berhasil dimuat.');
    }

    public function gateScan()
    {
        $user = $this->requirePostPermission('presensi', 'manage');
        $in = $this->getJsonInput();
        $p = $this->periode();
        $result = $this->presensi->processGateScan([
            'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'],
            'raw_code' => trim((string)($in['raw_code'] ?? '')), 'id_siswa' => (int)($in['id_siswa'] ?? 0),
            'jenis' => trim((string)($in['jenis'] ?? 'masuk')) ?: 'masuk',
            'metode' => trim((string)($in['metode'] ?? 'qr_scan')) ?: 'qr_scan',
            'status_izin' => trim((string)($in['status_izin'] ?? 'izin_sakit')),
            'alasan' => trim((string)($in['alasan'] ?? '')), 'penjemput' => trim((string)($in['penjemput'] ?? '')),
            'petugas_user_id' => (int)$user->id, 'device' => substr((string)$this->input->user_agent(), 0, 120),
        ]);
        if (!empty($result['student'])) $result['student'] = $this->sanitizeStudent($result['student']);
        $result['stats'] = $this->presensi->getTodayGateStats($p['id_tp'], $p['id_smt'], date('Y-m-d'));
        $this->sendSuccess($result, $result['message'] ?? 'Hasil pemindaian gerbang.');
    }

    public function gateSearch()
    {
        $this->requirePermission('presensi', 'manage');
        $p = $this->periode();
        $q = trim((string)$this->input->get('q', true));
        $classId = (int)$this->input->get('id_kelas') ?: null;
        $items = [];
        if ($q !== '' || $classId) {
            foreach (array_slice($this->presensi->getStudentsForCards($p['id_tp'], $p['id_smt'], $classId, null, $q), 0, 15) as $row) {
                $items[] = ['id_siswa' => (int)$row->id_siswa, 'nama' => $row->nama, 'nis' => $row->nis, 'nama_kelas' => $row->nama_kelas ?: '-'];
            }
        }
        $this->sendSuccess(['items' => $items], 'Pencarian siswa berhasil.');
    }

    public function cutoff()
    {
        $user = $this->requirePostPermission('presensi', 'manage');
        $in = $this->getJsonInput();
        $p = $this->periode();
        if (($in['aksi'] ?? '') === 'izin_manual') {
            $ok = $this->presensi->recordManualStatusPiket((int)($in['id_siswa'] ?? 0), (string)($in['status_izin'] ?? 'izin_sakit'), (string)($in['alasan'] ?? 'Dicatat Guru Piket'), $p['id_tp'], $p['id_smt'], (int)$user->id, date('Y-m-d'));
            $this->sendSuccess(['recorded' => $ok], $ok ? 'Status izin/sakit berhasil dicatat.' : 'Siswa sudah tercatat hari ini.');
        }
        $ids = array_map('intval', (array)($in['siswa_ids'] ?? []));
        $result = $this->presensi->confirmCutOffAlfa($ids, $p['id_tp'], $p['id_smt'], (int)$user->id, !empty($in['kirim_wa']));
        $this->sendSuccess($result, "{$result['marked']} siswa dikonfirmasi belum hadir.");
    }

    public function izinList()
    {
        $this->requirePermission('presensi', 'manage');
        $p = $this->periode();
        $status = trim((string)$this->input->get('status', true)) ?: null;
        $classId = (int)$this->input->get('id_kelas') ?: null;
        $this->sendSuccess(['items' => $this->presensi->getIzinOrtuList($p['id_tp'], $p['id_smt'], $status, $classId)], 'Daftar izin orang tua berhasil dimuat.');
    }

    public function izinSave()
    {
        $user = $this->requirePostPermission('presensi', 'manage');
        $in = $this->getJsonInput();
        $p = $this->periode();
        $studentId = (int)($in['id_siswa'] ?? 0);
        $rows = $this->presensi->getStudentsForCards($p['id_tp'], $p['id_smt'], null, $studentId);
        if (!$rows) $this->sendError(422, 'VALIDATION_ERROR', 'Siswa tidak ditemukan pada periode aktif.');
        $start = (string)($in['tanggal_mulai'] ?? date('Y-m-d'));
        $end = (string)($in['tanggal_selesai'] ?? $start);
        if ($end < $start) $end = $start;
        $id = $this->presensi->submitIzinOrtu([
            'id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'id_siswa' => $studentId,
            'id_kelas' => $rows[0]->id_kelas ?: null, 'tanggal_mulai' => $start, 'tanggal_selesai' => $end,
            'jenis_izin' => (string)($in['jenis_izin'] ?? 'sakit'), 'keterangan' => (string)($in['keterangan'] ?? ''),
            'diajukan_oleh_user_id' => (int)$user->id, 'auto_approve' => true,
        ]);
        $this->sendSuccess(['id' => $id], 'Izin manual berhasil dicatat.', [], 201);
    }

    public function kbmContext()
    {
        $user = $this->requireAuth();
        $this->requirePermission('presensi', 'checkin');
        $p = $this->periode();
        $tanggal = trim((string)$this->input->get('tanggal', true)) ?: date('Y-m-d');
        $hari = (int)date('N', strtotime($tanggal));
        if ($hari === 7) {
            $this->sendError(422, 'NON_SCHOOL_DAY', 'Hari Minggu bukan hari aktif jadwal KBM reguler.');
        }
        $override = $this->canOverride($user);
        $guru = $override ? null : $this->currentGuru($user);
        $idGuru = $guru ? (int)$guru->id_guru : null;
        $journalQuery = $this->db->select('j.*, mk.nama_kelas, mm.nama_mapel, mg.nama_guru')->from('presensi_kbm_jurnal j')
            ->join('master_kelas mk', 'mk.id_kelas = j.id_kelas', 'left')->join('master_mapel mm', 'mm.id_mapel = j.id_mapel', 'left')
            ->join('master_guru mg', 'mg.id_guru = j.id_guru', 'left')->where('j.tanggal', $tanggal);
        if ($idGuru) $journalQuery->where('j.id_guru', $idGuru);
        $todayJournals = $journalQuery->order_by('j.jam_ke', 'DESC')->get()->result();
        $this->sendSuccess([
            'tanggal' => $tanggal,
            'slots' => $this->presensi->getClassKbmTimeSlots($p['id_tp'], $p['id_smt']),
            'kelas_list' => $this->presensi->getActiveClassesWithTokensAndOfficers($p['id_tp'], $p['id_smt']),
            'schedules' => $this->presensi->getSchedulesForDay($p['id_tp'], $p['id_smt'], $hari, null, $idGuru),
            'today_jurnals' => $todayJournals,
            'can_override' => $override,
        ], 'Konteks check-in & jurnal KBM berhasil dimuat.');
    }

    public function modulAjarOptions()
    {
        $user = $this->requireAuth();
        $this->requirePermission('presensi', 'checkin');
        $p = $this->periode();
        $idMapel = (int)$this->input->get('id_mapel');
        $levelId = trim((string)$this->input->get('level_id', true));

        $options = $this->presensi->getModulAjarOptions((int)$p['id_tp'], (int)$p['id_smt'], $idMapel, $levelId);
        $this->sendSuccess(['modul_ajar_options' => $options], 'Daftar Modul Ajar berhasil dimuat.');
    }

    public function kbmCheckin()
    {
        $user = $this->requirePostPermission('presensi', 'checkin');
        $in = $this->prepareKbmInput($this->getJsonInput(), $user);
        $result = $this->presensi->checkInKbmKelas($in);
        if (empty($result['status'])) $this->sendError(422, 'VALIDATION_ERROR', $result['message'] ?? 'Check-in KBM gagal.');
        $this->sendSuccess($result, $result['message']);
    }

    public function kbmDetail()
    {
        $user = $this->requireAuth();
        $this->requirePermission('presensi', 'journal');
        $id = (int)$this->input->get('id_jurnal');
        $jurnal = $this->presensi->getKbmJurnalDetail($id);
        $this->assertJurnalOwner($jurnal, $user);
        $this->sendSuccess($jurnal, 'Detail jurnal KBM berhasil dimuat.');
    }

    public function kbmSave()
    {
        $user = $this->requirePostPermission('presensi', 'journal');
        $in = $this->getJsonInput();
        $jurnal = $this->db->get_where('presensi_kbm_jurnal', ['id' => (int)($in['id_jurnal'] ?? 0)])->row();
        $this->assertJurnalOwner($jurnal, $user);
        $idPerangkatModul = isset($in['id_perangkat_modul']) ? (int)$in['id_perangkat_modul'] : null;
        $result = $this->presensi->saveKbmJurnalAndAbsensi(
            (int)$jurnal->id, 
            (string)($in['topik'] ?? ''), 
            (string)($in['catatan_kbm'] ?? ''), 
            (array)($in['status_siswa'] ?? []), 
            (array)($in['catatan_siswa'] ?? []),
            $idPerangkatModul
        );
        if (empty($result['status'])) $this->sendError(422, 'VALIDATION_ERROR', $result['message']);
        $this->sendSuccess($result, $result['message']);
    }

    public function verifyBolos()
    {
        $user = $this->requirePostPermission('presensi', 'checkin');
        $this->requireOverride($user);
        $in = $this->getJsonInput();
        $p = $this->periode();
        $result = $this->presensi->verifyBolosPiket((int)($in['id'] ?? 0), (string)($in['keputusan'] ?? ''), (int)$user->id, $p['id_tp'], $p['id_smt']);
        if (empty($result['status'])) $this->sendError(422, 'VALIDATION_ERROR', $result['message']);
        $this->sendSuccess($result, $result['message']);
    }

    public function remindEmpty()
    {
        $user = $this->requirePostPermission('presensi', 'checkin');
        $this->requireOverride($user);
        $in = $this->getJsonInput(); $p = $this->periode();
        $result = $this->presensi->sendTeacherEmptyClassReminder((int)($in['id_kelas'] ?? 0), (int)($in['jam_ke'] ?? 1), $p['id_tp'], $p['id_smt'], (string)($in['tanggal'] ?? date('Y-m-d')));
        if (empty($result['status'])) $this->sendError(422, 'VALIDATION_ERROR', $result['message']);
        $this->sendSuccess($result, $result['message']);
    }

    public function cards()
    {
        $this->requirePermission('presensi', 'view');
        $p = $this->periode();
        $classId = (int)$this->input->get('id_kelas') ?: null;
        $studentId = (int)$this->input->get('id_siswa') ?: null;
        $search = trim((string)$this->input->get('q', true));
        $students = array_map([$this, 'sanitizeStudent'], $this->presensi->getStudentsForCards($p['id_tp'], $p['id_smt'], $classId, $studentId, $search));
        $this->sendSuccess(['students' => $students, 'kelas_list' => $this->presensi->getActiveClassesWithTokensAndOfficers($p['id_tp'], $p['id_smt'])], 'Kartu pelajar & QR kelas berhasil dimuat.');
    }

    public function regenerateToken()
    {
        $user = $this->requirePostPermission('presensi', 'manage');
        $in = $this->getJsonInput(); $p = $this->periode();
        $count = $this->presensi->regenerateClassToken((int)($in['id_kelas'] ?? 0) ?: null, $p['id_tp'], $p['id_smt'], (int)$user->id);
        $this->sendSuccess(['regenerated' => $count], "Token QR {$count} kelas berhasil diperbarui.");
    }

    public function config()
    {
        $this->requirePermission('presensi', 'view');
        $this->sendSuccess(['days' => $this->presensi->getConfigAll(), 'policy' => $this->presensi->getGlobalPolicy()], 'Pengaturan presensi berhasil dimuat.');
    }

    public function configSave()
    {
        $this->requirePostPermission('presensi', 'manage');
        $in = $this->getJsonInput();
        $days = (array)($in['hari'] ?? []);
        if (!$days) {
            $days = [];
            foreach ($this->db->order_by('hari_ke')->get('presensi_config')->result_array() as $row) $days[(int)$row['hari_ke']] = $row;
        }
        if (count($days) < 7) $this->sendError(422, 'VALIDATION_ERROR', 'Pengaturan harus mencakup tujuh hari.');
        foreach ($days as $day) {
            foreach (['jam_mulai_masuk', 'batas_tepat_waktu', 'batas_cutoff_pagi', 'jam_mulai_pulang', 'jam_batas_pulang'] as $field) {
                $value = (string)($day[$field] ?? '');
                if ($value !== '' && !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value)) $this->sendError(422, 'VALIDATION_ERROR', 'Format jam tidak valid.', [$field => ['Gunakan HH:MM atau HH:MM:SS.']]);
            }
        }
        if (!$this->presensi->saveConfig($days, (array)($in['policy'] ?? []))) $this->sendError(500, 'SAVE_FAILED', 'Pengaturan presensi gagal disimpan.');
        $this->sendSuccess(['days' => $this->presensi->getConfigAll()], 'Pengaturan presensi berhasil disimpan.');
    }

    protected function rekapRange(): array
    {
        $start = trim((string)$this->input->get('tanggal_mulai', true));
        $end = trim((string)$this->input->get('tanggal_selesai', true));
        if (($start === '') !== ($end === '')) $this->sendError(422, 'VALIDATION_ERROR', 'Tanggal mulai dan tanggal selesai harus diisi bersama.');
        if ($start !== '') {
            $startDate = DateTime::createFromFormat('Y-m-d', $start);
            $endDate = DateTime::createFromFormat('Y-m-d', $end);
            if (!$startDate || !$endDate || $startDate->format('Y-m-d') !== $start || $endDate->format('Y-m-d') !== $end || $end < $start) $this->sendError(422, 'VALIDATION_ERROR', 'Rentang tanggal rekap tidak valid.');
        }
        return [$start ?: null, $end ?: null, (int)$this->input->get('id_siswa') ?: null];
    }

    public function rekap()
    {
        $this->requirePermission('presensi', 'export');
        $p = $this->periode();
        $ym = trim((string)$this->input->get('bulan', true)) ?: date('Y-m');
        $tanggal = trim((string)$this->input->get('tanggal', true)) ?: date('Y-m-d');
        $classId = (int)$this->input->get('id_kelas') ?: null;
        [$start, $end, $studentId] = $this->rekapRange();
        $students = array_map([$this, 'sanitizeStudent'], $this->presensi->getRekapSiswaKelas($p['id_tp'], $p['id_smt'], $classId, $ym, $start, $end, $studentId));
        $this->sendSuccess([
            'bulan' => $ym, 'tanggal' => $tanggal, 'tanggal_mulai' => $start, 'tanggal_selesai' => $end, 'id_siswa' => $studentId,
            'kelas_list' => $this->presensi->getActiveClassesWithTokensAndOfficers($p['id_tp'], $p['id_smt']),
            'rekap_siswa' => $students,
            'lapis2_sore' => $this->presensi->getRekonsiliasiSoreLapis2($p['id_tp'], $p['id_smt'], $tanggal, $classId),
            'rekap_guru' => $this->presensi->getRekapKetertibanGuru($p['id_tp'], $p['id_smt'], $ym),
        ], 'Rekap kehadiran & PKKM berhasil dimuat.');
    }

    public function rekapExport()
    {
        $this->requirePermission('presensi', 'export');
        $p = $this->periode();
        $ym = trim((string)$this->input->get('bulan', true)) ?: date('Y-m');
        $type = (string)$this->input->get('jenis') === 'guru' ? 'guru' : 'siswa';
        $headers = $type === 'guru'
            ? ['Nama Guru', 'Total Sesi', 'Tepat Waktu', 'Terlambat', 'Rata Menit Telat', 'Izin/Tugas', 'Kelas Kosong', 'Double Lock', 'Persen Ketertiban']
            : ['Nama Siswa', 'NIS', 'Kelas', 'Tepat Waktu', 'Terlambat', 'Total Menit Telat', 'Izin/Sakit', 'Izin Pulang', 'Sudah Pulang', 'Alfa', 'Bolos KBM'];
        $handle = fopen('php://temp', 'w+'); fwrite($handle, "\xEF\xBB\xBF"); fputcsv($handle, $headers);
        if ($type === 'guru') {
            foreach ($this->presensi->getRekapKetertibanGuru($p['id_tp'], $p['id_smt'], $ym) as $row) fputcsv($handle, [$row->nama_guru, $row->total_sesi, $row->hadir_tepat, $row->hadir_telat, $row->rata_menit_telat, $row->izin_tugas, $row->kelas_kosong, $row->double_lock_count, $row->persen_ketertiban]);
        } else {
            [$start, $end, $studentId] = $this->rekapRange();
            foreach ($this->presensi->getRekapSiswaKelas($p['id_tp'], $p['id_smt'], (int)$this->input->get('id_kelas') ?: null, $ym, $start, $end, $studentId) as $row) fputcsv($handle, [$row->nama, $row->nis, $row->nama_kelas, $row->rekap_tepat, $row->rekap_telat, $row->rekap_menit_telat, $row->rekap_izin, $row->rekap_pulang_cepat, $row->rekap_pulang, $row->rekap_alfa, $row->rekap_bolos_kbm]);
        }
        rewind($handle); $content = stream_get_contents($handle); fclose($handle);
        $this->output->set_content_type('text/csv', 'utf-8')->set_header('Content-Disposition: attachment; filename="Rekap_Presensi_' . $ym . '.csv"')->set_header('X-Content-Type-Options: nosniff')->set_output($content)->_display();
        exit;
    }

    protected function maskedWaConfig($config): array
    {
        $data = (array)$config;
        $data['api_token'] = !empty($config->api_token) ? '********' : '';
        $data['bridge_secret'] = !empty($config->bridge_secret) ? '********' : '';
        return $data;
    }

    public function waOverview()
    {
        $this->requirePermission('presensi', 'manage');
        $status = trim((string)$this->input->get('status', true)) ?: null;
        $this->sendSuccess([
            'config' => $this->maskedWaConfig($this->presensi->getWaConfig()),
            'stats' => $this->presensi->getWaOutboxStats(),
            'outbox' => $this->presensi->getWaOutboxList($status, 100),
        ], 'WhatsApp Center berhasil dimuat.');
    }

    public function waSave()
    {
        $this->requirePostPermission('presensi', 'manage');
        $in = $this->getJsonInput();
        $existing = $this->presensi->getWaConfig();
        $url = trim((string)($in['api_url'] ?? ($existing->api_url ?? '')));
        $in['api_url'] = $url;
        $scheme = $url !== '' ? strtolower((string)parse_url($url, PHP_URL_SCHEME)) : '';
        if ($url === '' || !filter_var($url, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'URL gateway WhatsApp harus HTTP/HTTPS yang valid.');
        }
        if (!$this->presensi->saveWaConfig($in)) $this->sendError(500, 'SAVE_FAILED', 'Konfigurasi WhatsApp gagal disimpan.');
        $this->sendSuccess(['config' => $this->maskedWaConfig($this->presensi->getWaConfig())], 'Konfigurasi WhatsApp berhasil disimpan.');
    }

    public function waStatus()
    {
        $this->requirePermission('presensi', 'manage');
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        $this->sendSuccess(['bridge' => $this->wa_gateway->getBridgeStatus(), 'stats' => $this->presensi->getWaOutboxStats()], 'Status koneksi WhatsApp berhasil dimuat.');
    }

    public function waAction()
    {
        $this->requirePostPermission('presensi', 'manage');
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        $action = trim((string)$this->getJsonInput()['aksi'] ?? 'connect');
        if (!in_array($action, ['connect', 'logout'], true)) $this->sendError(422, 'VALIDATION_ERROR', 'Aksi bridge tidak valid.');
        $result = $this->wa_gateway->bridgeAction($action);
        $this->sendSuccess(['bridge' => $result['status'] ?? null], 'Aksi koneksi WhatsApp diproses.');
    }

    public function waTest()
    {
        $this->requirePostPermission('presensi', 'manage');
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        $in = $this->getJsonInput();
        $phone = $this->presensi->normalizeWa((string)($in['tujuan'] ?? ''));
        $message = trim((string)($in['pesan'] ?? '')) ?: 'Uji coba koneksi WhatsApp NOS';
        if (strlen($phone) < 10) $this->sendError(422, 'VALIDATION_ERROR', 'Nomor tujuan WhatsApp tidak valid.');
        $outboxId = $this->presensi->enqueueWa($phone, 'Test Admin', $message, 'test_admin');
        $result = $this->wa_gateway->sendDirect($phone, $message);
        if (!empty($result['ok'])) {
            $this->db->where('id', $outboxId)->update('wa_outbox', ['status' => 'terkirim', 'mode_kirim' => $result['mode'] ?? null, 'percobaan' => 1, 'terkirim_at' => date('Y-m-d H:i:s'), 'error' => null]);
            $this->sendSuccess(['id_outbox' => $outboxId], 'Pesan uji berhasil dikirim.');
        }
        if (!empty($result['skip'])) $this->sendSuccess(['id_outbox' => $outboxId], 'Mode aplikasi saja: pesan uji dicatat tanpa pengiriman keluar.');
        $this->db->where('id', $outboxId)->update('wa_outbox', ['status' => 'gagal', 'percobaan' => 1, 'error' => $result['error'] ?? 'Gagal mengirim']);
        $this->sendError(502, 'WA_SEND_FAILED', 'Gagal mengirim WhatsApp: ' . ($result['error'] ?? 'Unknown error'));
    }

    public function waProcess()
    {
        $this->requirePostPermission('presensi', 'manage');
        $this->load->library('WhatsappGateway', null, 'wa_gateway');
        $summary = $this->wa_gateway->processOutboxBatch(10, true);
        $this->sendSuccess(['summary' => $summary, 'stats' => $this->presensi->getWaOutboxStats()], 'Antrean WhatsApp diproses.');
    }

    public function waRetry()
    {
        $this->requirePostPermission('presensi', 'manage');
        $in = $this->getJsonInput();
        $count = $this->presensi->retryWaOutbox((int)($in['id'] ?? 0) ?: null, !empty($in['include_mode_off']));
        $this->presensi->triggerBackgroundWaWorker();
        $this->sendSuccess(['count' => $count], "{$count} pesan dijadwalkan ulang.");
    }

    // -------------------------------------------------------------------------
    // Mobile API — Radar KBM (WF-04)
    // -------------------------------------------------------------------------

    /**
     * GET /api/v1/presensi/kbm/radar?jam_ke={1-10}
     *
     * Real-time KBM class radar for the current school day.
     * Requires Bearer token or session auth; role must be guru or piket.
     *
     * @return void
     */
    public function radarKbm(): void
    {
        $user = $this->requireAuth();

        // Role check: guru or piket (can_override includes pimpinan/TU/kesiswaan/admin/BK)
        $isGuru  = $this->api_policy->can('presensi', 'checkin', $user);
        $isPiket = $this->canOverride($user);
        if (!$isGuru && !$isPiket) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya guru atau petugas piket yang dapat mengakses radar KBM.');
        }

        $jamKe = max(1, (int)($this->input->get('jam_ke') ?: 1));
        if ($jamKe > 10) $jamKe = 10;

        $p     = $this->periode();
        $today = date('Y-m-d');

        $radar = $this->presensi->getRadarKbmLive($p['id_tp'], $p['id_smt'], $today, $jamKe);

        // Map cards to the specified response format
        $data = [];
        foreach ($radar['cards'] ?? [] as $card) {
            $status    = 'kosong';
            $namaGuru  = null;

            if (!empty($card->jurnal)) {
                $statusJurnal = strtolower((string)($card->jurnal->status_jurnal ?? ''));
                if ($statusJurnal === 'izin' || $statusJurnal === 'izin_tugas') {
                    $status = 'ijin';
                } else {
                    $status   = 'ada_guru';
                    $namaGuru = (string)($card->jurnal->nama_guru ?? null) ?: null;
                }
            }

            $data[] = [
                'id_kelas'   => (int)($card->id_kelas   ?? 0),
                'nama_kelas' => (string)($card->nama_kelas ?? ''),
                'status'     => $status,
                'nama_guru'  => $namaGuru,
            ];
        }

        $this->sendSuccess($data, 'Radar KBM berhasil dimuat.');
    }
}
