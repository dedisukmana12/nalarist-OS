<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Ai_provider_service.php';
require_once __DIR__ . '/Ai_quota_service.php';

/**
 * Ryu_service — RYU AI Companion facade.
 *
 * Orchestrates quota check, system prompt construction, provider dispatch,
 * and usage logging for the RYU AI assistant.
 */
class Ryu_service
{
    protected $ci;
    protected $master;
    /** @var Ai_provider_service */
    protected $providerService;
    /** @var Ai_quota_service */
    protected $quotaService;

    public function __construct()
    {
        $this->ci =& get_instance();
        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';
        $db   = defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master';
        $this->master = $this->ci->load->database([
            'dsn'      => '',
            'hostname' => $host,
            'username' => $user,
            'password' => $pass,
            'database' => $db,
            'dbdriver' => 'mysqli',
            'dbprefix' => '',
            'pconnect' => FALSE,
            'db_debug' => FALSE,
            'char_set' => 'utf8mb4',
            'dbcollat' => 'utf8mb4_unicode_ci',
        ], true);

        $this->ci->load->library('Ai_provider_service', null, 'ryu_provider');
        $this->ci->load->library('Ai_quota_service', null, 'ryu_quota');
        $this->providerService = $this->ci->ryu_provider;
        $this->quotaService    = $this->ci->ryu_quota;
    }

    /**
     * Resolve the integer tenant ID from NOS_TENANT_CODE via nos_saas_master.
     */
    protected function getTenantId(): int
    {
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : '';
        if ($kode === '') {
            return 0;
        }
        try {
            $row = $this->master->get_where('saas_tenants', ['kode_tenant' => $kode])->row();
            if ($row && isset($row->id)) {
                return (int) $row->id;
            }
        } catch (Throwable $e) {
            log_message('error', 'Ryu_service::getTenantId error: ' . $e->getMessage());
        }
        return 0;
    }

    /**
     * Ask RYU a question on behalf of a school user.
     *
     * @param string $userMessage  The user's message
     * @param array  $schoolContext School data context (e.g. schedule, class info)
     * @param string $role         User role label (guru, siswa, operator, etc.)
     * @param string $namaSekolah  School name for the persona prompt
     * @return string              RYU's response
     */
    public function ask(string $userMessage, array $schoolContext = [], string $role = 'pengguna', string $namaSekolah = 'Sekolah'): string
    {
        $tenantId = $this->getTenantId();

        // Estimate tokens for the prompt
        $estimatedTokens = $this->providerService->countTokens($userMessage);
        if ($estimatedTokens < 1) {
            $estimatedTokens = 1;
        }

        // Check and consume quota
        if ($tenantId > 0 && !$this->quotaService->consumeQuota($tenantId, $estimatedTokens)) {
            return 'Kuota RYU bulan ini sudah habis. Hubungi administrator sekolah untuk topup.';
        }

        // Build system prompt
        $systemPrompt = "Kamu adalah RYU, asisten AI NOS yang membantu {$role} di {$namaSekolah}. "
            . "Kamu hanya membahas hal yang berkaitan dengan data dan kegiatan sekolah. "
            . "Jawab dalam Bahasa Indonesia yang ramah dan profesional.";

        // Dispatch to provider
        $response = $this->providerService->chat($userMessage, $schoolContext, $systemPrompt);

        // Log response token usage
        if ($tenantId > 0) {
            $responseTokens = $this->providerService->countTokens($response);
            if ($responseTokens > 0) {
                try {
                    $this->master->insert('saas_ai_quota_logs', [
                        'tenant_id'   => $tenantId,
                        'action_type' => 'consume',
                        'tokens'      => $responseTokens,
                        'keterangan'  => 'RYU response tokens',
                    ]);
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service response token log error: ' . $e->getMessage());
                }
            }
        }

        return $response;
    }

    /**
     * Build school context data for the given role and user.
     *
     * Queries use $this->ci->db (the tenant DB connection — DB-per-tenant).
     * Every query is wrapped in try/catch; failures return partial context, never throw.
     *
     * Table names verified against:
     *  - master_guru (id_guru, id_user, nama_guru)
     *  - kelas_jadwal_mapel (id_tp, id_smt, id_kelas, id_hari, jam_ke, id_mapel)
     *  - kelas_jadwal_kbm (id_kbm, id_tp, id_smt, id_kelas, kbm_jam_pel, kbm_jam_mulai)
     *  - master_mapel (id_mapel, nama_mapel)
     *  - master_kelas (id_kelas, nama_kelas)
     *  - hari (id_hri, nama_hri) — id_hari references id_hri
     *  - presensi_kbm_jurnal (id, id_tp, id_smt, tanggal, id_kelas, id_mapel, id_guru, jam_ke, status)
     *  - presensi_gerbang (id_siswa, tanggal, jenis, status)
     *  - rapor_admin_setting (id_tp, id_smt, tgl_rapor_akhir, tgl_rapor_pts, tgl_rapor_kelas_akhir)
     *  - rapor_kkm (id_mapel, id_kelas, id_tp, id_smt, kkm)
     *  - rapor_nilai_akhir (id_siswa, id_mapel, id_kelas, id_tp, id_smt, nilai)
     *  - kelas_siswa (id_tp, id_smt, id_siswa, id_kelas)
     *  - keu_tagihan (id_siswa, status, jatuh_tempo, nominal_netto, total_terbayar)
     *  - master_siswa (id_siswa, nama, status implicitly via kelas_siswa)
     *  - ai_studio_proyek (id_guru, id_tp, id_smt, status_tahap, judul_proyek)
     *  - parent_siswa (user_id, id_siswa)
     *
     * @param string $role   User role
     * @param int    $userId User's integer ID (users.id)
     * @return array         Context data array
     */
    public function buildSchoolContext(string $role, int $userId): array
    {
        $ctx = ['role' => $role, 'user_id' => $userId];

        // Resolve active period (tp/smt) — shared across roles
        $activeTp  = 0;
        $activeSmt = 0;
        try {
            $tpRow = $this->ci->db->where('active', 1)->order_by('id_tp', 'DESC')->limit(1)->get('master_tp')->row();
            if ($tpRow) {
                $activeTp = (int) $tpRow->id_tp;
            }
        } catch (Throwable $e) {
            log_message('error', 'Ryu_service::buildSchoolContext master_tp error: ' . $e->getMessage());
        }
        try {
            $smtRow = $this->ci->db->where('active', 1)->order_by('id_smt', 'DESC')->limit(1)->get('master_smt')->row();
            if ($smtRow) {
                $activeSmt = (int) $smtRow->id_smt;
            }
        } catch (Throwable $e) {
            log_message('error', 'Ryu_service::buildSchoolContext master_smt error: ' . $e->getMessage());
        }

        // Current day-of-week (1=Senin … 7=Minggu) in Indonesian hari table
        $today        = date('Y-m-d');
        $tomorrow     = date('Y-m-d', strtotime('+1 day'));
        $hariMap      = [1 => 1, 2 => 2, 3 => 3, 4 => 4, 5 => 5, 6 => 6, 7 => 7]; // PHP dow: 1=Mon,7=Sun
        $phpDowToday    = (int) date('N'); // 1=Mon, 7=Sun
        $phpDowTomorrow = (int) date('N', strtotime('+1 day'));
        // id_hri: 1=Senin ... 6=Sabtu, 7=Minggu
        $idHriToday    = $hariMap[$phpDowToday]    ?? $phpDowToday;
        $idHriTomorrow = $hariMap[$phpDowTomorrow] ?? $phpDowTomorrow;

        $normalizedRole = strtolower(trim($role));

        // ----------------------------------------------------------------
        // Role: guru
        // ----------------------------------------------------------------
        if (in_array($normalizedRole, ['guru', 'teacher'], true)) {
            // Resolve id_guru from master_guru via id_user
            $idGuru = 0;
            try {
                $guruRow = $this->ci->db->get_where('master_guru', ['id_user' => $userId])->row();
                if ($guruRow) {
                    $idGuru = (int) $guruRow->id_guru;
                }
            } catch (Throwable $e) {
                log_message('error', 'Ryu_service::buildSchoolContext guru lookup error: ' . $e->getMessage());
            }

            // Jadwal mengajar hari ini dan besok
            if ($idGuru > 0 && $activeTp > 0) {
                try {
                    $jadwalToday = $this->ci->db
                        ->select('kjm.id_jadwal, kjm.id_kelas, kjm.jam_ke, kjm.id_mapel, kjm.id_hari,
                                  mm.nama_mapel, mk.nama_kelas, h.nama_hri,
                                  kjb.kbm_jam_mulai')
                        ->from('kelas_jadwal_mapel kjm')
                        ->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'left')
                        ->join('master_kelas mk', 'mk.id_kelas = kjm.id_kelas', 'left')
                        ->join('hari h', 'h.id_hri = kjm.id_hari', 'left')
                        ->join('kelas_jadwal_kbm kjb', "kjb.id_kelas = kjm.id_kelas AND kjb.id_tp = kjm.id_tp AND kjb.id_smt = kjm.id_smt", 'left')
                        ->where([
                            'kjm.id_tp'   => $activeTp,
                            'kjm.id_smt'  => $activeSmt,
                            'kjm.id_hari' => $idHriToday,
                        ])
                        ->where("EXISTS (
                            SELECT 1 FROM jabatan_guru jg
                            WHERE jg.id_guru = {$idGuru}
                            AND jg.id_kelas = kjm.id_kelas
                        )", null, false)
                        ->order_by('kjm.jam_ke')
                        ->get()->result();
                    $ctx['jadwal_hari_ini'] = $jadwalToday;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext jadwal_hari_ini error: ' . $e->getMessage());
                    $ctx['jadwal_hari_ini'] = [];
                }

                try {
                    $jadwalTomorrow = $this->ci->db
                        ->select('kjm.id_jadwal, kjm.id_kelas, kjm.jam_ke, kjm.id_mapel, kjm.id_hari,
                                  mm.nama_mapel, mk.nama_kelas, h.nama_hri,
                                  kjb.kbm_jam_mulai')
                        ->from('kelas_jadwal_mapel kjm')
                        ->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'left')
                        ->join('master_kelas mk', 'mk.id_kelas = kjm.id_kelas', 'left')
                        ->join('hari h', 'h.id_hri = kjm.id_hari', 'left')
                        ->join('kelas_jadwal_kbm kjb', "kjb.id_kelas = kjm.id_kelas AND kjb.id_tp = kjm.id_tp AND kjb.id_smt = kjm.id_smt", 'left')
                        ->where([
                            'kjm.id_tp'   => $activeTp,
                            'kjm.id_smt'  => $activeSmt,
                            'kjm.id_hari' => $idHriTomorrow,
                        ])
                        ->where("EXISTS (
                            SELECT 1 FROM jabatan_guru jg
                            WHERE jg.id_guru = {$idGuru}
                            AND jg.id_kelas = kjm.id_kelas
                        )", null, false)
                        ->order_by('kjm.jam_ke')
                        ->limit(5)
                        ->get()->result();
                    $ctx['jadwal_besok'] = $jadwalTomorrow;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext jadwal_besok error: ' . $e->getMessage());
                    $ctx['jadwal_besok'] = [];
                }

                // ATP dan modul ajar status untuk pertemuan besok
                try {
                    $proyekRows = $this->ci->db
                        ->select('id, id_mapel, judul_proyek, status_tahap, updated_at')
                        ->from('ai_studio_proyek')
                        ->where([
                            'id_guru' => $idGuru,
                            'id_tp'   => $activeTp,
                            'id_smt'  => $activeSmt,
                        ])
                        ->order_by('updated_at', 'DESC')
                        ->limit(10)
                        ->get()->result();
                    $ctx['atp_modul_status'] = $proyekRows;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext atp_modul_status error: ' . $e->getMessage());
                    $ctx['atp_modul_status'] = [];
                }

                // Absensi KBM yang belum diisi hari ini
                try {
                    $unfilledKbm = $this->ci->db
                        ->select('kjm.id_jadwal, kjm.id_kelas, kjm.jam_ke, kjm.id_mapel, mm.nama_mapel, mk.nama_kelas')
                        ->from('kelas_jadwal_mapel kjm')
                        ->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'left')
                        ->join('master_kelas mk', 'mk.id_kelas = kjm.id_kelas', 'left')
                        ->where([
                            'kjm.id_tp'   => $activeTp,
                            'kjm.id_smt'  => $activeSmt,
                            'kjm.id_hari' => $idHriToday,
                        ])
                        ->where("EXISTS (
                            SELECT 1 FROM jabatan_guru jg
                            WHERE jg.id_guru = {$idGuru}
                            AND jg.id_kelas = kjm.id_kelas
                        )", null, false)
                        ->where("NOT EXISTS (
                            SELECT 1 FROM presensi_kbm_jurnal pkj
                            WHERE pkj.id_kelas = kjm.id_kelas
                            AND pkj.id_mapel = kjm.id_mapel
                            AND pkj.id_guru = {$idGuru}
                            AND pkj.tanggal = '{$today}'
                        )", null, false)
                        ->order_by('kjm.jam_ke')
                        ->get()->result();
                    $ctx['absensi_kbm_belum_diisi'] = $unfilledKbm;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext unfilled_kbm error: ' . $e->getMessage());
                    $ctx['absensi_kbm_belum_diisi'] = [];
                }

                // Siswa yang perlu perhatian: sering absen (>3x bulan ini)
                try {
                    $bulanIni = date('Y-m');
                    $perhatianAbsen = $this->ci->db->query(
                        "SELECT ms.id_siswa, ms.nama, ms.nis, COUNT(pg.id_siswa) AS jumlah_absen,
                                mk.nama_kelas, ks.id_kelas
                         FROM presensi_gerbang pg
                         JOIN master_siswa ms ON ms.id_siswa = pg.id_siswa
                         JOIN kelas_siswa ks ON ks.id_siswa = pg.id_siswa AND ks.id_tp = ? AND ks.id_smt = ?
                         JOIN master_kelas mk ON mk.id_kelas = ks.id_kelas
                         WHERE pg.jenis = 'alfa_cutoff'
                           AND DATE_FORMAT(pg.tanggal, '%Y-%m') = ?
                           AND EXISTS (
                               SELECT 1 FROM jabatan_guru jg
                               WHERE jg.id_guru = ? AND jg.id_kelas = ks.id_kelas
                           )
                         GROUP BY ms.id_siswa, ms.nama, ms.nis, mk.nama_kelas, ks.id_kelas
                         HAVING COUNT(pg.id_siswa) > 3
                         ORDER BY jumlah_absen DESC
                         LIMIT 10",
                        [$activeTp, $activeSmt, $bulanIni, $idGuru]
                    )->result();
                    $ctx['siswa_sering_absen'] = $perhatianAbsen;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext siswa_sering_absen error: ' . $e->getMessage());
                    $ctx['siswa_sering_absen'] = [];
                }

                // Siswa nilai di bawah KKM
                try {
                    $bawahKkm = $this->ci->db->query(
                        "SELECT ms.id_siswa, ms.nama, ms.nis,
                                rna.id_mapel, mm.nama_mapel, mk.nama_kelas,
                                rna.nilai, rk.kkm
                         FROM rapor_nilai_akhir rna
                         JOIN master_siswa ms ON ms.id_siswa = rna.id_siswa
                         JOIN master_mapel mm ON mm.id_mapel = rna.id_mapel
                         JOIN master_kelas mk ON mk.id_kelas = rna.id_kelas
                         JOIN rapor_kkm rk ON rk.id_mapel = rna.id_mapel
                            AND rk.id_kelas = rna.id_kelas
                            AND rk.id_tp = rna.id_tp
                            AND rk.id_smt = rna.id_smt
                         WHERE rna.id_tp = ?
                           AND rna.id_smt = ?
                           AND rna.nilai < rk.kkm
                           AND EXISTS (
                               SELECT 1 FROM jabatan_guru jg
                               WHERE jg.id_guru = ? AND jg.id_kelas = rna.id_kelas
                           )
                         ORDER BY rna.nilai ASC
                         LIMIT 20",
                        [$activeTp, $activeSmt, $idGuru]
                    )->result();
                    $ctx['siswa_bawah_kkm'] = $bawahKkm;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext siswa_bawah_kkm error: ' . $e->getMessage());
                    $ctx['siswa_bawah_kkm'] = [];
                }

                // Deadline rapor dalam 7 hari ke depan
                try {
                    $deadlineRows = $this->ci->db
                        ->select('id_setting, id_tp, id_smt, tgl_rapor_akhir, tgl_rapor_pts, tgl_rapor_kelas_akhir')
                        ->from('rapor_admin_setting')
                        ->where('id_tp', $activeTp)
                        ->where('id_smt', $activeSmt)
                        ->where("(
                            (tgl_rapor_akhir IS NOT NULL AND tgl_rapor_akhir != '' AND STR_TO_DATE(tgl_rapor_akhir, '%Y-%m-%d') BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY))
                            OR (tgl_rapor_pts IS NOT NULL AND tgl_rapor_pts != '' AND STR_TO_DATE(tgl_rapor_pts, '%Y-%m-%d') BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY))
                            OR (tgl_rapor_kelas_akhir IS NOT NULL AND tgl_rapor_kelas_akhir != '' AND STR_TO_DATE(tgl_rapor_kelas_akhir, '%Y-%m-%d') BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY))
                        )", null, false)
                        ->limit(1)
                        ->get()->result();
                    $ctx['deadline_rapor'] = $deadlineRows;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext deadline_rapor error: ' . $e->getMessage());
                    $ctx['deadline_rapor'] = [];
                }
            }

        // ----------------------------------------------------------------
        // Role: kepala sekolah / operator / admin
        // ----------------------------------------------------------------
        } elseif (in_array($normalizedRole, ['kepala sekolah', 'kepsek', 'operator', 'admin', 'tata usaha', 'tu'], true)) {
            // Ringkasan kehadiran guru hari ini (presensi_kbm_jurnal filled count)
            try {
                if ($activeTp > 0) {
                    $hadirGuru = $this->ci->db->query(
                        "SELECT COUNT(DISTINCT id_guru) AS jumlah_guru_hadir
                         FROM presensi_kbm_jurnal
                         WHERE tanggal = ? AND id_tp = ? AND id_smt = ?",
                        [$today, $activeTp, $activeSmt]
                    )->row();
                    $totalGuru = $this->ci->db->where('status_aktif', 'aktif')->count_all_results('master_guru');
                    $ctx['kehadiran_guru_hari_ini'] = [
                        'hadir'   => $hadirGuru ? (int) $hadirGuru->jumlah_guru_hadir : 0,
                        'total'   => $totalGuru,
                    ];
                }
            } catch (Throwable $e) {
                log_message('error', 'Ryu_service::buildSchoolContext kehadiran_guru error: ' . $e->getMessage());
            }

            // Jumlah siswa aktif vs tidak aktif
            try {
                if ($activeTp > 0) {
                    $totalAktif = $this->ci->db->query(
                        "SELECT COUNT(DISTINCT id_siswa) AS cnt FROM kelas_siswa WHERE id_tp = ? AND id_smt = ?",
                        [$activeTp, $activeSmt]
                    )->row();
                    $totalSiswa = $this->ci->db->count_all('master_siswa');
                    $ctx['siswa_aktif'] = $totalAktif ? (int) $totalAktif->cnt : 0;
                    $ctx['siswa_total'] = $totalSiswa;
                }
            } catch (Throwable $e) {
                log_message('error', 'Ryu_service::buildSchoolContext siswa_aktif error: ' . $e->getMessage());
            }

            // Tagihan SPP yang jatuh tempo minggu ini
            try {
                $tagihanMingguIni = $this->ci->db->query(
                    "SELECT COUNT(*) AS jumlah, COALESCE(SUM(nominal_netto - total_terbayar), 0) AS total_sisa
                     FROM keu_tagihan
                     WHERE status IN ('belum_bayar', 'cicil')
                       AND jatuh_tempo IS NOT NULL
                       AND jatuh_tempo BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)",
                    []
                )->row();
                $ctx['tagihan_jatuh_tempo_minggu_ini'] = $tagihanMingguIni
                    ? ['jumlah' => (int) $tagihanMingguIni->jumlah, 'total_sisa' => (float) $tagihanMingguIni->total_sisa]
                    : ['jumlah' => 0, 'total_sisa' => 0.0];
            } catch (Throwable $e) {
                log_message('error', 'Ryu_service::buildSchoolContext tagihan error: ' . $e->getMessage());
            }

            // Pengumuman/agenda sekolah terdekat (from post table or running_text)
            try {
                $pengumuman = $this->ci->db
                    ->select('id_post, judul, created_at')
                    ->from('post')
                    ->where('kategori', 'pengumuman')
                    ->order_by('created_at', 'DESC')
                    ->limit(3)
                    ->get()->result();
                $ctx['pengumuman_terbaru'] = $pengumuman;
            } catch (Throwable $e) {
                log_message('error', 'Ryu_service::buildSchoolContext pengumuman error: ' . $e->getMessage());
                $ctx['pengumuman_terbaru'] = [];
            }

        // ----------------------------------------------------------------
        // Role: siswa
        // ----------------------------------------------------------------
        } elseif (in_array($normalizedRole, ['siswa', 'student'], true)) {
            // Resolve id_siswa
            $idSiswa = 0;
            try {
                $siswaRow = $this->ci->db->get_where('master_siswa', ['id_user' => $userId])->row();
                if (!$siswaRow) {
                    // Try linking via users table (some installations link via username)
                    $userRow = $this->ci->db->get_where('users', ['id' => $userId])->row();
                    if ($userRow) {
                        $siswaRow = $this->ci->db->get_where('master_siswa', ['username' => $userRow->username ?? ''])->row();
                    }
                }
                if ($siswaRow) {
                    $idSiswa = (int) ($siswaRow->id_siswa ?? 0);
                }
            } catch (Throwable $e) {
                log_message('error', 'Ryu_service::buildSchoolContext siswa lookup error: ' . $e->getMessage());
            }

            // Jadwal pelajaran hari ini dan besok
            if ($idSiswa > 0 && $activeTp > 0) {
                try {
                    $kelasRow = $this->ci->db->get_where('kelas_siswa', [
                        'id_siswa' => $idSiswa,
                        'id_tp'    => $activeTp,
                        'id_smt'   => $activeSmt,
                    ])->row();
                    $idKelas = $kelasRow ? (int) $kelasRow->id_kelas : 0;
                    if ($idKelas > 0) {
                        $jadwalToday = $this->ci->db
                            ->select('kjm.jam_ke, kjm.id_mapel, mm.nama_mapel, kjb.kbm_jam_mulai')
                            ->from('kelas_jadwal_mapel kjm')
                            ->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'left')
                            ->join('kelas_jadwal_kbm kjb', "kjb.id_kelas = kjm.id_kelas AND kjb.id_tp = kjm.id_tp AND kjb.id_smt = kjm.id_smt", 'left')
                            ->where([
                                'kjm.id_tp'    => $activeTp,
                                'kjm.id_smt'   => $activeSmt,
                                'kjm.id_kelas' => $idKelas,
                                'kjm.id_hari'  => $idHriToday,
                            ])
                            ->order_by('kjm.jam_ke')
                            ->get()->result();
                        $ctx['jadwal_hari_ini'] = $jadwalToday;

                        $jadwalTomorrow = $this->ci->db
                            ->select('kjm.jam_ke, kjm.id_mapel, mm.nama_mapel, kjb.kbm_jam_mulai')
                            ->from('kelas_jadwal_mapel kjm')
                            ->join('master_mapel mm', 'mm.id_mapel = kjm.id_mapel', 'left')
                            ->join('kelas_jadwal_kbm kjb', "kjb.id_kelas = kjm.id_kelas AND kjb.id_tp = kjm.id_tp AND kjb.id_smt = kjm.id_smt", 'left')
                            ->where([
                                'kjm.id_tp'    => $activeTp,
                                'kjm.id_smt'   => $activeSmt,
                                'kjm.id_kelas' => $idKelas,
                                'kjm.id_hari'  => $idHriTomorrow,
                            ])
                            ->order_by('kjm.jam_ke')
                            ->get()->result();
                        $ctx['jadwal_besok'] = $jadwalTomorrow;
                    }
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext siswa_jadwal error: ' . $e->getMessage());
                    $ctx['jadwal_hari_ini'] = [];
                    $ctx['jadwal_besok'] = [];
                }

                // Nilai terbaru yang baru diinput
                try {
                    $nilaiTerbaru = $this->ci->db->query(
                        "SELECT rna.nilai, mm.nama_mapel, rna.updated_at
                         FROM rapor_nilai_akhir rna
                         JOIN master_mapel mm ON mm.id_mapel = rna.id_mapel
                         WHERE rna.id_siswa = ? AND rna.id_tp = ? AND rna.id_smt = ?
                         ORDER BY rna.updated_at DESC
                         LIMIT 5",
                        [$idSiswa, $activeTp, $activeSmt]
                    )->result();
                    $ctx['nilai_terbaru'] = $nilaiTerbaru;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext nilai_terbaru error: ' . $e->getMessage());
                    $ctx['nilai_terbaru'] = [];
                }

                // Tugas/LKPD yang belum dikumpulkan
                try {
                    $tugasBelum = $this->ci->db
                        ->select('km.id_materi, km.judul, km.tgl_deadline, km.jenis')
                        ->from('kelas_materi km')
                        ->join('kelas_siswa ks', 'ks.id_kelas = km.id_kelas AND ks.id_tp = km.id_tp AND ks.id_smt = km.id_smt', 'inner')
                        ->where([
                            'ks.id_siswa'  => $idSiswa,
                            'km.id_tp'     => $activeTp,
                            'km.id_smt'    => $activeSmt,
                            'km.jenis'     => 2, // 2=tugas
                        ])
                        ->where("km.tgl_deadline >= CURDATE()")
                        ->order_by('km.tgl_deadline', 'ASC')
                        ->limit(5)
                        ->get()->result();
                    $ctx['tugas_belum_dikumpulkan'] = $tugasBelum;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext tugas_belum error: ' . $e->getMessage());
                    $ctx['tugas_belum_dikumpulkan'] = [];
                }
            }

        // ----------------------------------------------------------------
        // Role: orangtua
        // ----------------------------------------------------------------
        } elseif (in_array($normalizedRole, ['orangtua', 'orang tua', 'parent', 'wali'], true)) {
            // Resolve id_siswa via parent_siswa
            $idSiswa = 0;
            try {
                $parentRow = $this->ci->db
                    ->where('user_id', $userId)
                    ->order_by('id_siswa')
                    ->limit(1)
                    ->get('parent_siswa')->row();
                if ($parentRow) {
                    $idSiswa = (int) $parentRow->id_siswa;
                }
            } catch (Throwable $e) {
                log_message('error', 'Ryu_service::buildSchoolContext parent lookup error: ' . $e->getMessage());
            }

            if ($idSiswa > 0) {
                // Status kehadiran anak hari ini (gerbang)
                try {
                    $hadirAnak = $this->ci->db
                        ->select('jenis, waktu, status')
                        ->from('presensi_gerbang')
                        ->where(['id_siswa' => $idSiswa, 'tanggal' => $today])
                        ->order_by('waktu', 'DESC')
                        ->limit(1)
                        ->get()->row();
                    $ctx['kehadiran_anak_hari_ini'] = $hadirAnak
                        ? ['jenis' => $hadirAnak->jenis, 'waktu' => $hadirAnak->waktu, 'status' => $hadirAnak->status]
                        : null;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext kehadiran_anak error: ' . $e->getMessage());
                }

                // Nilai terbaru anak
                if ($activeTp > 0) {
                    try {
                        $nilaiAnak = $this->ci->db->query(
                            "SELECT rna.nilai, mm.nama_mapel, rna.updated_at
                             FROM rapor_nilai_akhir rna
                             JOIN master_mapel mm ON mm.id_mapel = rna.id_mapel
                             WHERE rna.id_siswa = ? AND rna.id_tp = ? AND rna.id_smt = ?
                             ORDER BY rna.updated_at DESC
                             LIMIT 5",
                            [$idSiswa, $activeTp, $activeSmt]
                        )->result();
                        $ctx['nilai_anak_terbaru'] = $nilaiAnak;
                    } catch (Throwable $e) {
                        log_message('error', 'Ryu_service::buildSchoolContext nilai_anak error: ' . $e->getMessage());
                        $ctx['nilai_anak_terbaru'] = [];
                    }
                }

                // Tagihan SPP yang belum dibayar untuk anak ini
                try {
                    $tagihanAnak = $this->ci->db
                        ->select('id, kode_tagihan, periode_label, nominal_netto, total_terbayar, jatuh_tempo, status')
                        ->from('keu_tagihan')
                        ->where('id_siswa', $idSiswa)
                        ->where_in('status', ['belum_bayar', 'cicil'])
                        ->order_by('jatuh_tempo', 'ASC')
                        ->limit(5)
                        ->get()->result();
                    $ctx['tagihan_belum_bayar'] = $tagihanAnak;
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service::buildSchoolContext tagihan_anak error: ' . $e->getMessage());
                    $ctx['tagihan_belum_bayar'] = [];
                }
            }
        }

        return $ctx;
    }

    /**
     * Create the ryu_greeting_cache table in the TENANT DB (not nos_saas_master).
     * Called lazily; wrapped in try/catch so failures are non-fatal.
     */
    protected function ensureGreetingCacheTable(): void
    {
        try {
            $this->ci->db->query(
                "CREATE TABLE IF NOT EXISTS ryu_greeting_cache (
                    id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    member_role VARCHAR(50) NOT NULL,
                    greeting TEXT NOT NULL,
                    context_hash VARCHAR(64) NOT NULL,
                    cached_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY uq_user_role (user_id, member_role)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (Throwable $e) {
            log_message('error', 'Ryu_service::ensureGreetingCacheTable error: ' . $e->getMessage());
        }
    }

    /**
     * Generate a proactive greeting for the user based on their role and live school context.
     *
     * - Checks ryu_greeting_cache (tenant DB) first; returns cached greeting if still fresh (30 min) and context unchanged.
     * - Checks/consumes quota before calling AI.
     * - Caches the AI response for reuse.
     * - Fails gracefully at every step.
     *
     * @param string $role       User role
     * @param int    $userId     User's integer ID
     * @param string $namaUser   Display name
     * @param string $namaSekolah School name
     * @return string            The greeting string
     */
    public function getProactiveGreeting(string $role, int $userId, string $namaUser, string $namaSekolah = 'Sekolah'): string
    {
        $fallback = "Halo, {$namaUser}! Saya RYU, asisten AI NOS. Ada yang bisa saya bantu hari ini?";

        // Lazily ensure cache table exists in tenant DB
        $this->ensureGreetingCacheTable();

        // Build context — if it fails or returns empty, use minimal context
        $context = $this->buildSchoolContext($role, $userId);
        if (empty($context)) {
            $context = ['role' => $role];
        }

        // Compute context hash (sha256, truncated to 64 chars)
        $contextHash = substr(hash('sha256', json_encode($context)), 0, 64);

        // Check cache (tenant DB)
        try {
            $cached = $this->ci->db
                ->where(['user_id' => $userId, 'member_role' => $role])
                ->get('ryu_greeting_cache')
                ->row();
            if ($cached) {
                $cacheAge = time() - strtotime($cached->cached_at);
                if ($cacheAge <= 1800 && $cached->context_hash === $contextHash) {
                    return (string) $cached->greeting;
                }
            }
        } catch (Throwable $e) {
            log_message('error', 'Ryu_service::getProactiveGreeting cache read error: ' . $e->getMessage());
        }

        // Quota check and consume
        $tenantId = $this->getTenantId();
        $prompt   = "Berdasarkan data berikut, buat sapaan singkat dan relevan untuk {$namaUser} ({$role}) dalam 2-3 kalimat. Data: "
            . json_encode($context, JSON_UNESCAPED_UNICODE);
        $systemPrompt = "Kamu adalah RYU, asisten AI NOS yang membantu {$role} di {$namaSekolah}. "
            . "Sapaan harus singkat (maks 3 kalimat), ramah, dan spesifik berdasarkan data yang diberikan.";

        $estimatedTokens = $this->providerService->countTokens($prompt) + 200;
        if ($estimatedTokens < 1) {
            $estimatedTokens = 200;
        }

        if ($tenantId > 0 && !$this->quotaService->consumeQuota($tenantId, $estimatedTokens)) {
            return 'Kuota RYU habis untuk bulan ini.';
        }

        // Call AI
        $greeting = $fallback;
        try {
            $aiResponse = $this->providerService->chat($prompt, [], $systemPrompt);
            if (!empty($aiResponse) && strpos($aiResponse, '[RYU') === false) {
                $greeting = $aiResponse;
            }
        } catch (Throwable $e) {
            log_message('error', 'Ryu_service::getProactiveGreeting AI call error: ' . $e->getMessage());
        }

        // Upsert cache (tenant DB)
        try {
            $this->ci->db->query(
                "INSERT INTO ryu_greeting_cache (user_id, member_role, greeting, context_hash, cached_at)
                 VALUES (?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE greeting = VALUES(greeting), context_hash = VALUES(context_hash), cached_at = NOW()",
                [$userId, $role, $greeting, $contextHash]
            );
        } catch (Throwable $e) {
            log_message('error', 'Ryu_service::getProactiveGreeting cache write error: ' . $e->getMessage());
        }

        return $greeting;
    }
}
