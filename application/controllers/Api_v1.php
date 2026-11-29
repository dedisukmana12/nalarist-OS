<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Api_v1 — Modern Web REST API (session cookie + CSRF, same-origin).
 * Consumed by the React SPA served at /app/*.
 */
class Api_v1 extends CI_Controller
{
    protected $jsonBody = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Bk_authorization', null, 'bk_auth');
        $this->load->model('Bk_audit_model', 'bk_audit');
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    protected function getJsonInput(): array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }
        $data = [];
        $ct = (string)$this->input->get_request_header('Content-Type', true);
        if (stripos($ct, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        $post = $this->input->post(null, true);
        if (is_array($post)) {
            $data = array_merge($post, $data);
        }
        return $this->jsonBody = $data;
    }

    protected function meta(array $extra = []): array
    {
        return array_merge([
            'tenant'      => defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'default',
            'csrf_token'  => $this->security->get_csrf_hash(),
            'server_time' => date('Y-m-d H:i:s'),
        ], $extra);
    }

    protected function sendSuccess($data, string $message = 'OK', array $meta = [], int $code = 200): void
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store')
            ->set_output(json_encode([
                'success' => true,
                'message' => $message,
                'data'    => $data,
                'meta'    => $this->meta($meta),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->_display();
        exit;
    }

    protected function sendError(int $code, string $errorCode, string $message, array $errors = []): void
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store')
            ->set_output(json_encode([
                'success' => false,
                'code'    => $errorCode,
                'message' => $message,
                'errors'  => (object)$errors,
                'meta'    => $this->meta(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->_display();
        exit;
    }

    protected function requireAuth()
    {
        if (!$this->ion_auth->logged_in()) {
            $this->sendError(401, 'UNAUTHENTICATED', 'Sesi login telah berakhir.');
        }
        return $this->ion_auth->user()->row();
    }

    protected function requireAdminOrGuru(): void
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
            $this->sendError(403, 'FORBIDDEN', 'Akses ditolak.');
        }
    }

    protected function periode(): array
    {
        $tp  = $this->dashboard->getTahunActive();
        $smt = $this->dashboard->getSemesterActive();
        return [
            'id_tp'    => $tp ? (int)$tp->id_tp : 0,
            'tahun'    => $tp ? $tp->tahun : null,
            'id_smt'   => $smt ? (int)$smt->id_smt : 0,
            'semester' => $smt ? ($smt->nama_smt ?? $smt->smt) : null,
        ];
    }

    // ------------------------------------------------------------------
    // GET /api/v1/bootstrap
    // ------------------------------------------------------------------
    public function bootstrap()
    {
        $user = $this->requireAuth();
        $periode = $this->periode();

        $role = 'siswa';
        if ($this->ion_auth->is_admin()) {
            $role = 'admin';
        } elseif ($this->ion_auth->in_group('guru')) {
            $role = 'guru';
        } elseif ($this->ion_auth->in_group('orangtua')) {
            $role = 'orangtua';
        }

        $labels = [1 => 'Kepala Sekolah', 2 => 'Wakil Kepala Sekolah', 3 => 'Guru BK', 4 => 'Wali Kelas', 5 => 'Guru Mata Pelajaran', 6 => 'Kepala TU'];
        $profile = ['nama' => trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) ?: ($user->username ?? 'Pengguna')];
        $jabatan = null;

        if ($role === 'admin') {
            $p = $this->dashboard->getProfileAdmin($user->id);
            if ($p && !empty($p->nama_lengkap)) {
                $profile['nama'] = $p->nama_lengkap;
            }
            $jabatan = ['id' => 0, 'label' => 'Administrator', 'is_kepsek' => false, 'is_waka' => false, 'is_wali' => false];
        } elseif ($role === 'guru') {
            $g = $this->dashboard->getDataGuruByUserId($user->id, $periode['id_tp'] ?: 1, $periode['id_smt'] ?: 1);
            $jid = $g ? (int)($g->id_jabatan ?? 5) : 5;
            if ($g && !empty($g->nama_guru)) {
                $profile['nama'] = $g->nama_guru;
            }
            $jabatan = [
                'id'        => $jid,
                'label'     => $labels[$jid] ?? 'Guru Mata Pelajaran',
                'is_kepsek' => $jid === 1,
                'is_waka'   => $jid === 2,
                'is_wali'   => $jid === 4,
            ];
        }

        $s = $this->dashboard->getSetting();
        $features = defined('NOS_TENANT_FEATURES') ? json_decode(NOS_TENANT_FEATURES, true) : [];
        $bkAccess = $this->bk_auth->forUser($user);

        $this->sendSuccess([
            'user' => [
                'id'       => (int)$user->id,
                'username' => $user->username ?? '',
                'nama'     => $profile['nama'],
                'role'     => $role,
                'jabatan'  => $jabatan,
                'permissions' => [
                    'bk_access' => $bkAccess['can_access'],
                    'bk_confidential_read' => $bkAccess['can_read_confidential'],
                    'bk_write' => $bkAccess['can_write'],
                ],
            ],
            'school' => [
                'nama'          => $s->sekolah ?? '',
                'nama_aplikasi' => $s->nama_aplikasi ?? 'NOS',
                'logo'          => !empty($s->logo_kiri) ? base_url($s->logo_kiri) : null,
            ],
            'tenant' => [
                'code'     => defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'default',
                'name'     => defined('NOS_TENANT_NAME') ? NOS_TENANT_NAME : '',
                'features' => is_array($features) ? $features : [],
            ],
            'period'   => $periode,
            'base_url' => base_url(),
        ], 'Bootstrap berhasil dimuat');
    }

    // ------------------------------------------------------------------
    // GET /api/v1/eksekutif/summary
    // ------------------------------------------------------------------
    public function eksekutif_summary()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru();
        $this->load->model('Eksekutif_model', 'eks');

        $p = $this->periode();
        $this->sendSuccess([
            'period'          => $p,
            'kpis'            => $this->eks->getExecutiveKpis($p['id_tp'], $p['id_smt']),
            'ews_radar'       => $this->eks->getEwsRadar($p['id_tp'], $p['id_smt'], 50),
            'intervensi_list' => $this->eks->getIntervensiList(50),
        ], 'Data Dashboard Eksekutif berhasil dimuat');
    }

    // ------------------------------------------------------------------
    // POST /api/v1/eksekutif/intervensi
    // ------------------------------------------------------------------
    public function eksekutif_save_intervensi()
    {
        $user = $this->requireAuth();
        $this->requireAdminOrGuru();
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Eksekutif_model', 'eks');

        $in = $this->getJsonInput();
        $idSiswa = (int)($in['id_siswa'] ?? 0);
        $rencana = trim((string)($in['rencana_intervensi'] ?? ''));
        $errors = [];
        if ($idSiswa <= 0) {
            $errors['id_siswa'] = ['Siswa wajib dipilih.'];
        }
        if (mb_strlen($rencana) < 3) {
            $errors['rencana_intervensi'] = ['Rencana intervensi wajib diisi (min. 3 karakter).'];
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa dan rencana intervensi wajib diisi.', $errors);
        }

        if ($this->db->table_exists('master_siswa') && $this->db->count_all('master_siswa') > 0
            && $this->db->where('id_siswa', $idSiswa)->count_all_results('master_siswa') === 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa tidak ditemukan pada tenant ini.', ['id_siswa' => ['ID siswa tidak terdaftar.']]);
        }

        $id = $this->eks->saveIntervensi([
            'id_siswa'           => $idSiswa,
            'level_risiko'       => $in['level_risiko'] ?? 'sedang',
            'ringkasan_sinyal'   => $in['ringkasan_sinyal'] ?? '',
            'rencana_intervensi' => $rencana,
            'penanggung_jawab'   => $in['penanggung_jawab'] ?? 'Wali Kelas & Guru BK',
            'created_by'         => (int)$user->id,
        ]);
        $this->sendSuccess(['id' => $id], 'Rencana intervensi EWS berhasil dicatat.', [], 201);
    }

    // ------------------------------------------------------------------
    // POST /api/v1/eksekutif/intervensi/status
    // ------------------------------------------------------------------
    public function eksekutif_update_intervensi()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru();
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Eksekutif_model', 'eks');

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        $status = (string)($in['status'] ?? '');
        if ($id <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID intervensi tidak valid.', ['id' => ['ID wajib diisi.']]);
        }
        if (!in_array($status, ['terjadwal', 'berjalan', 'selesai'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Status tidak valid.', ['status' => ['Status harus terjadwal, berjalan, atau selesai.']]);
        }
        if ($this->db->where('id', $id)->count_all_results('ews_tindak_lanjut') === 0) {
            $this->sendError(404, 'NOT_FOUND', 'Data intervensi tidak ditemukan.');
        }
        $this->eks->updateIntervensiStatus($id, $status);
        $this->sendSuccess(['id' => $id, 'status' => $status], 'Status tindak lanjut EWS diperbarui.');
    }

    // ------------------------------------------------------------------
    // FASE 4A: PRESENSI & RADAR KBM (/api/v1/presensi/*)
    // ------------------------------------------------------------------
    protected function requirePresensiRole(): void
    {
        if (
            !$this->ion_auth->is_admin()
            && !$this->ion_auth->in_group('guru')
            && !$this->ion_auth->in_group('kesiswaan')
            && !$this->ion_auth->in_group('bk')
        ) {
            $this->sendError(403, 'FORBIDDEN', 'Akses Presensi ditolak.');
        }
    }

    public function presensi_overview()
    {
        $this->requireAuth();
        $this->requirePresensiRole();
        $this->load->model('Presensi_model', 'presensi');

        $p       = $this->periode();
        $today   = trim((string)$this->input->get('tanggal', true)) ?: date('Y-m-d');
        $jamKe   = (int)$this->input->get('jam_ke') ?: (int)$this->presensi->getCurrentJamKeNow($p['id_tp'], $p['id_smt']);
        if ($jamKe <= 0) $jamKe = 1;
        $idKelas = (int)$this->input->get('id_kelas') ?: null;

        $this->sendSuccess([
            'tanggal'     => $today,
            'jam_ke'      => $jamKe,
            'gate_stats'  => $this->presensi->getTodayGateStats($p['id_tp'], $p['id_smt'], $today),
            'recent_logs' => $this->presensi->getRecentGateLogs($today, 50, $idKelas),
            'radar'       => $this->presensi->getRadarKbmLive($p['id_tp'], $p['id_smt'], $today, $jamKe),
            'izin_ortu'   => $this->presensi->getIzinOrtuList($p['id_tp'], $p['id_smt'], null, $idKelas),
            'wa_stats'    => $this->presensi->getWaOutboxStats(),
            'kelas_list'  => $this->presensi->getActiveClassesWithTokensAndOfficers($p['id_tp'], $p['id_smt']),
        ], 'Data Presensi & Radar KBM berhasil dimuat.');
    }

    public function presensi_review_izin()
    {
        $user = $this->requireAuth();
        $this->requirePresensiRole();
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Presensi_model', 'presensi');

        $in        = $this->getJsonInput();
        $id        = (int)($in['id'] ?? 0);
        $keputusan = trim((string)($in['keputusan'] ?? ''));
        $catatan   = trim((string)($in['catatan'] ?? ''));
        if ($id <= 0 || !in_array($keputusan, ['disetujui', 'ditolak'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID izin dan keputusan (disetujui/ditolak) wajib valid.');
        }
        $ok = $this->presensi->reviewIzinOrtu($id, $keputusan, $catatan, (int)$user->id);
        if (!$ok) {
            $this->sendError(404, 'NOT_FOUND', 'Pengajuan izin tidak ditemukan.');
        }
        $this->sendSuccess(['id' => $id, 'keputusan' => $keputusan], 'Status pengajuan izin orang tua diperbarui.');
    }

    // ------------------------------------------------------------------
    // FASE 4B: KEUANGAN SISWA (/api/v1/keuangan/*)
    // ------------------------------------------------------------------
    protected function requireKeuanganRole(): void
    {
        if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('bendahara')) {
            $this->sendError(403, 'FORBIDDEN', 'Akses Keuangan khusus Administrator & Bendahara.');
        }
    }

    public function keuangan_overview()
    {
        $this->requireAuth();
        $this->requireKeuanganRole();
        $this->load->model('Keuangan_model', 'keu');

        $p = $this->periode();
        $filters = [
            'id_kelas' => (int)$this->input->get('id_kelas'),
            'status'   => trim((string)$this->input->get('status', true)),
        ];

        $this->sendSuccess([
            'period'             => $p,
            'buku_kas'           => $this->keu->getBukuKasSummary(),
            'pending_verifikasi' => $this->keu->getPendingVerifications(50),
            'tagihan'            => $this->keu->getTagihanList($p['id_tp'], $p['id_smt'], $filters, 100),
            'tunggakan'          => $this->keu->getLaporanTunggakan($p['id_tp'], $p['id_smt']),
            'items'              => $this->keu->getItems(true),
            'classes'            => $this->keu->getActiveClasses($p['id_tp'], $p['id_smt']),
        ], 'Data Keuangan Siswa berhasil dimuat.');
    }

    public function keuangan_verifikasi()
    {
        $user = $this->requireAuth();
        $this->requireKeuanganRole();
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Keuangan_model', 'keu');

        $in      = $this->getJsonInput();
        $txId    = (int)($in['id'] ?? 0);
        $approve = !empty($in['approve']);
        $catatan = trim((string)($in['catatan'] ?? ''));
        if ($txId <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID transaksi tidak valid.');
        }
        $res = $this->keu->verifyAndNotify($txId, $approve, (int)$user->id, $catatan);
        if (empty($res['status'])) {
            $this->sendError(404, 'NOT_FOUND', $res['message'] ?? 'Transaksi tidak ditemukan.');
        }
        $this->sendSuccess(['id' => $txId, 'approved' => $approve], $res['message'] ?? 'Verifikasi pembayaran berhasil.');
    }

    // ------------------------------------------------------------------
    // FASE 4C: KURIKULUM & PERANGKAT AJAR (/api/v1/kurikulum/*)
    // ------------------------------------------------------------------
    protected function requireKurikulumRole(): void
    {
        if (
            !$this->ion_auth->is_admin()
            && !$this->ion_auth->in_group('guru')
            && !$this->ion_auth->in_group('kesiswaan')
            && !$this->ion_auth->in_group('bk')
            && !$this->ion_auth->in_group('bendahara')
        ) {
            $this->sendError(403, 'FORBIDDEN', 'Akses Kurikulum ditolak.');
        }
    }

    public function kurikulum_overview()
    {
        $this->requireAuth();
        $this->requireKurikulumRole();
        $this->load->model('Kurikulum_model', 'kurikulum');

        $p       = $this->periode();
        $setting = $this->dashboard->getSetting();
        $dokumen = $this->kurikulum->getOrCreateDokumen($p['id_tp'], $p['id_smt'], $setting);
        $disc    = json_decode((string)$dokumen->discovery_json, true);
        if (!is_array($disc)) $disc = $this->kurikulum->getEmptyDiscoveryStructure();

        $this->sendSuccess([
            'period'          => $p,
            'dokumen'         => [
                'id'           => (int)$dokumen->id,
                'judul'        => $dokumen->judul_dokumen ?? 'KURMA / KSP',
                'mode_naungan' => $dokumen->mode_naungan ?? 'kemenag',
                'status'       => $dokumen->status ?? 'draft',
                'updated_at'   => $dokumen->updated_at ?? null,
            ],
            'progress'        => $this->kurikulum->getProgressSummary((int)$dokumen->id, $disc),
            'babs'            => $this->kurikulum->getBabList((int)$dokumen->id),
            'proker_stats'    => $this->kurikulum->getProkerStats($p['id_tp']),
            'proker_list'     => $this->kurikulum->getProkerList($p['id_tp']),
            'perangkat_stats' => $this->kurikulum->getPerangkatStats($p['id_tp'], $p['id_smt']),
            'perangkat_list'  => $this->kurikulum->getPerangkatList($p['id_tp'], $p['id_smt'], []),
            'cp_bank_count'   => count($this->kurikulum->getCpBankList()),
        ], 'Data Kurikulum & Perangkat Ajar berhasil dimuat.');
    }

    public function kurikulum_verify_perangkat()
    {
        $user = $this->requireAuth();
        $this->requireKurikulumRole();
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Kurikulum_model', 'kurikulum');

        // Hanya Admin / Kepsek / Waka yang boleh memverifikasi perangkat ajar
        $canVerify = $this->ion_auth->is_admin();
        if (!$canVerify) {
            $p = $this->periode();
            $g = $this->dashboard->getDataGuruByUserId($user->id, $p['id_tp'] ?: 1, $p['id_smt'] ?: 1);
            $canVerify = $g && in_array((int)($g->id_jabatan ?? 0), [1, 2], true);
        }
        if (!$canVerify) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya Admin / Kepala Sekolah / Wakil Kepala yang dapat memverifikasi perangkat ajar.');
        }

        $in      = $this->getJsonInput();
        $id      = (int)($in['id'] ?? 0);
        $status  = trim((string)($in['status_verifikasi'] ?? ''));
        $catatan = trim((string)($in['catatan_wakamad'] ?? ''));
        if ($id <= 0 || !in_array($status, ['diajukan', 'revisi', 'disahkan'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID dan status verifikasi (diajukan/revisi/disahkan) wajib valid.');
        }
        if ($this->db->where('id', $id)->count_all_results('kurikulum_perangkat_ajar') === 0) {
            $this->sendError(404, 'NOT_FOUND', 'Perangkat ajar tidak ditemukan.');
        }
        $this->kurikulum->verifyPerangkat($id, $status, $catatan, (int)$user->id);
        $this->sendSuccess(['id' => $id, 'status_verifikasi' => $status], 'Status verifikasi perangkat ajar diperbarui.');
    }

    // ------------------------------------------------------------------
    // BK & KEDISIPLINAN (/api/v1/bk/*)
    // ------------------------------------------------------------------
    protected function requireBkAccess($user): array
    {
        $access = $this->bk_auth->forUser($user);
        if (!$access['can_access']) {
            $this->sendError(403, 'FORBIDDEN', 'Akses Bimbingan Konseling ditolak.');
        }
        return $access;
    }

    protected function requireBkWriter($user): array
    {
        $access = $this->bk_auth->forUser($user);
        if (!$access['can_write']) {
            $this->bk_audit->record('write_denied', null, 'api_v1', [
                'reason_code' => 'BK_WRITE_FORBIDDEN',
                'http_status' => 403,
                'route' => 'bk/catatan/save',
                'method' => 'POST',
                'jabatan_id' => $access['jabatan_id'],
            ]);
            $this->sendError(403, 'FORBIDDEN', 'Hanya Administrator / Guru BK yang dapat menyimpan catatan konseling.');
        }
        return $access;
    }

    public function bk_overview()
    {
        $user = $this->requireAuth();
        $access = $this->requireBkAccess($user);
        $this->load->model('Bk_model', 'bk');
        $this->load->model('Kedisiplinan_model', 'disiplin');

        $p = $this->periode();
        $konseling = $this->bk->getKonselingListForApi($access['can_read_confidential'], 100);
        foreach ($konseling as $row) {
            if ((int)($row->id_guru_bk ?? 0) === 0) {
                $row->nama_guru_bk = 'Administrator';
            }
        }

        $rekap = $this->disiplin->getRadarSiswa($p['id_tp'], $p['id_smt'], 50);
        $thresholds = $this->disiplin->getThresholds();
        $totalPoinPelanggaran = 0;
        $totalPoinPrestasi = 0;
        foreach ($rekap as &$row) {
            $row->id_siswa = (int)$row->id_siswa;
            $row->poin_pelanggaran = (int)$row->poin_pelanggaran;
            $row->poin_prestasi = (int)$row->poin_prestasi;
            $row->total_catatan = (int)$row->total_catatan;
            if ($row->poin_pelanggaran >= $thresholds['sp3']) {
                $row->status_sanksi = 'SP3';
            } elseif ($row->poin_pelanggaran >= $thresholds['sp2']) {
                $row->status_sanksi = 'SP2';
            } elseif ($row->poin_pelanggaran >= $thresholds['sp1']) {
                $row->status_sanksi = 'SP1';
            } else {
                $row->status_sanksi = 'Pembinaan';
            }
        }
        unset($row);

        $poinQuery = $this->db->select("SUM(CASE WHEN jenis = 'pelanggaran' THEN poin ELSE 0 END) AS poin_pelanggaran, SUM(CASE WHEN jenis = 'prestasi' THEN poin ELSE 0 END) AS poin_prestasi", false);
        if ($p['id_tp'] > 0) $poinQuery->where('id_tp', $p['id_tp']);
        if ($p['id_smt'] > 0) $poinQuery->where('id_smt', $p['id_smt']);
        $poinAktif = $poinQuery->get('disiplin_catatan')->row();
        $totalPoinPelanggaran = (int)($poinAktif->poin_pelanggaran ?? 0);
        $totalPoinPrestasi = (int)($poinAktif->poin_prestasi ?? 0);

        $stats = array_merge($this->bk->getBkStatsForApi($access['can_read_confidential']), [
            'total_poin_pelanggaran' => $totalPoinPelanggaran,
            'total_poin_prestasi'    => $totalPoinPrestasi,
        ]);

        $this->sendSuccess([
            'period'               => $p,
            'stats'                => $stats,
            'catatan_konseling'    => $konseling,
            'rekap_kedisiplinan'   => $rekap,
            'thresholds'           => $thresholds,
            'siswa_options'        => array_slice($this->disiplin->getStudentsWithActiveClass($p['id_tp'], $p['id_smt']), 0, 500),
            'guru_options'         => $this->db->select('id_guru, nama_guru')->order_by('nama_guru', 'ASC')->limit(200)->get('master_guru')->result(),
            'permissions'          => [
                'can_read_confidential' => $access['can_read_confidential'],
                'can_write' => $access['can_write'],
            ],
        ], 'Data Bimbingan Konseling & Kedisiplinan berhasil dimuat.');
    }

    public function bk_save_catatan()
    {
        $user = $this->requireAuth();
        $access = $this->requireBkWriter($user);
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $this->load->model('Bk_model', 'bk');

        $in = $this->getJsonInput();
        $idSiswa = (int)($in['id_siswa'] ?? 0);
        $tanggal = trim((string)($in['tanggal_konseling'] ?? '')) ?: date('Y-m-d');
        $jenisLayanan = (string)($in['jenis_layanan'] ?? 'konseling_pribadi');
        $topik = trim((string)($in['topik_bahasan'] ?? ''));
        $statusKasus = (string)($in['status_kasus'] ?? 'dalam_proses');
        $urgensi = (string)($in['tingkat_urgensi'] ?? 'sedang');
        $isRahasia = filter_var($in['is_rahasia'] ?? true, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        $errors = [];
        if ($idSiswa <= 0) {
            $errors['id_siswa'] = ['Siswa wajib dipilih.'];
        } elseif ($this->db->where('id_siswa', $idSiswa)->count_all_results('master_siswa') === 0) {
            $errors['id_siswa'] = ['Siswa tidak ditemukan pada tenant ini.'];
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
        if (!$date || $date->format('Y-m-d') !== $tanggal) {
            $errors['tanggal_konseling'] = ['Tanggal konseling harus menggunakan format Y-m-d.'];
        }
        if (!in_array($jenisLayanan, ['bimbingan_karir_kuliah', 'konseling_pribadi', 'bimbingan_belajar', 'konseling_sosial', 'penjuruan_timteng_ptn', 'pemanggilan_ortu'], true)) {
            $errors['jenis_layanan'] = ['Jenis layanan tidak valid.'];
        }
        if (mb_strlen($topik) < 3) {
            $errors['topik_bahasan'] = ['Topik bahasan wajib diisi (min. 3 karakter).'];
        } elseif (mb_strlen($topik) > 255) {
            $errors['topik_bahasan'] = ['Topik bahasan maksimal 255 karakter.'];
        }
        if (!in_array($statusKasus, ['dalam_proses', 'tuntas_selesai', 'alih_tangan_ahli', 'pantau_lanjutan'], true)) {
            $errors['status_kasus'] = ['Status kasus tidak valid.'];
        }
        if (!in_array($urgensi, ['rendah', 'sedang', 'tinggi_kritis'], true)) {
            $errors['tingkat_urgensi'] = ['Tingkat urgensi tidak valid.'];
        }
        if ($isRahasia === null) {
            $errors['is_rahasia'] = ['Penanda kerahasiaan tidak valid.'];
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data catatan konseling tidak valid.', $errors);
        }

        $p = $this->periode();
        $guru = null;
        if ($this->ion_auth->is_admin()) {
            $idGuruBk = (int)($in['id_guru_bk'] ?? 0);
            if ($idGuruBk > 0) {
                $guru = $this->db->where('id_guru', $idGuruBk)->get('master_guru')->row();
                if (!$guru) {
                    $this->sendError(422, 'VALIDATION_ERROR', 'Guru BK tidak ditemukan pada tenant ini.', ['id_guru_bk' => ['ID guru tidak terdaftar.']]);
                }
            }
        } else {
            $guru = $this->dashboard->getDataGuruByUserId((int)$user->id, $p['id_tp'] ?: 1, $p['id_smt'] ?: 1)
                ?: $this->db->where('username', $user->username)->get('master_guru')->row();
            if (!$guru) {
                $this->sendError(422, 'VALIDATION_ERROR', 'Profil Guru BK belum terhubung dengan akun ini.', ['id_guru_bk' => ['Hubungkan akun dengan data master guru.']]);
            }
        }

        $payload = [
            'id_siswa'                => $idSiswa,
            'id_guru_bk'              => $guru ? (int)$guru->id_guru : 0,
            'tanggal_konseling'       => $tanggal,
            'jenis_layanan'           => $jenisLayanan,
            'topik_bahasan'           => $topik,
            'gejala_masalah'          => trim((string)($in['gejala_masalah'] ?? '')),
            'analisis_latar_belakang' => trim((string)($in['analisis_latar_belakang'] ?? '')),
            'tindakan_solusi'         => trim((string)($in['tindakan_solusi'] ?? '')),
            'rencana_tindak_lanjut'   => trim((string)($in['rencana_tindak_lanjut'] ?? '')),
            'status_kasus'            => $statusKasus,
            'tingkat_urgensi'         => $urgensi,
            'is_rahasia'              => $isRahasia ? 1 : 0,
        ];

        $this->db->trans_begin();
        $id = (int)$this->bk->saveKonseling($payload);
        $auditId = $id > 0 ? $this->bk_audit->record('create', $id, 'api_v1', [
            'route' => 'bk/catatan/save',
            'method' => 'POST',
            'jabatan_id' => $access['jabatan_id'],
        ], [
            'changed_fields' => array_keys($payload),
            'is_confidential' => $isRahasia,
        ]) : 0;
        if ($id <= 0 || $auditId <= 0) {
            $this->db->trans_rollback();
            $this->sendError(500, 'SAVE_FAILED', 'Catatan konseling gagal disimpan atau audit tidak tersedia.');
        }
        $this->db->trans_commit();

        $this->sendSuccess([
            'id'         => $id,
            'id_siswa'   => $idSiswa,
            'id_guru_bk' => $guru ? (int)$guru->id_guru : 0,
        ], 'Catatan konseling berhasil disimpan.', [], 201);
    }

    // ------------------------------------------------------------------
    // FASE 5: DATA MASTER SERVER-SIDE PAGINATION (/api/v1/master/*)
    // Strangler Pattern replacing obfuscated Datasiswa/Dataguru/Datakelas/Datamapel
    // ------------------------------------------------------------------
    protected function requireAdmin(): void
    {
        if (!$this->ion_auth->is_admin()) {
            $this->sendError(403, 'FORBIDDEN', 'Aksi ini khusus Administrator.');
        }
    }

    protected function paginationParams(): array
    {
        $page    = max(1, (int)$this->input->get('page'));
        $perPage = (int)$this->input->get('per_page');
        if ($perPage < 5) $perPage = 20;
        if ($perPage > 100) $perPage = 100;
        $search  = trim((string)$this->input->get('search', true));
        $sortDir = strtolower(trim((string)$this->input->get('sort_dir', true))) === 'desc' ? 'DESC' : 'ASC';
        return [
            'page'     => $page,
            'per_page' => $perPage,
            'offset'   => ($page - 1) * $perPage,
            'search'   => $search,
            'sort_dir' => $sortDir,
        ];
    }

    public function master_stats()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru();
        $p = $this->periode();

        $totalSiswa = $this->db->table_exists('master_siswa') ? (int)$this->db->count_all('master_siswa') : 0;
        $totalGuru  = $this->db->table_exists('master_guru') ? (int)$this->db->count_all('master_guru') : 0;
        $totalMapel = $this->db->table_exists('master_mapel') ? (int)$this->db->count_all('master_mapel') : 0;
        $kelasRows  = $this->db->table_exists('master_kelas')
            ? $this->db->select('id_kelas, nama_kelas, kode_kelas, level_id')
                ->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])
                ->order_by('level_id', 'ASC')
                ->order_by('nama_kelas', 'ASC')
                ->get('master_kelas')->result()
            : [];

        $this->sendSuccess([
            'total_siswa'   => $totalSiswa,
            'total_guru'    => $totalGuru,
            'total_kelas'   => count($kelasRows),
            'total_mapel'   => $totalMapel,
            'kelas_options' => $kelasRows,
        ], 'Ringkasan Data Master berhasil dimuat.');
    }

    public function master_siswa()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru();
        $p   = $this->periode();
        $pag = $this->paginationParams();
        $idKelas = (int)$this->input->get('id_kelas');

        $sortMap = ['nama' => 's.nama', 'nis' => 's.nis', 'nama_kelas' => 'mk.nama_kelas'];
        $sortBy  = $sortMap[strtolower((string)$this->input->get('sort_by', true))] ?? 's.nama';

        $applyFilters = function () use ($p, $pag, $idKelas) {
            $this->db->from('master_siswa s')
                ->join('kelas_siswa ks', 'ks.id_siswa = s.id_siswa AND ks.id_tp = ' . (int)$p['id_tp'] . ' AND ks.id_smt = ' . (int)$p['id_smt'], 'left')
                ->join('master_kelas mk', 'mk.id_kelas = ks.id_kelas', 'left');
            if ($idKelas > 0) {
                $this->db->where('ks.id_kelas', $idKelas);
            }
            if ($pag['search'] !== '') {
                $this->db->group_start()
                    ->like('s.nama', $pag['search'])
                    ->or_like('s.nis', $pag['search'])
                    ->or_like('s.nisn', $pag['search'])
                    ->or_like('s.username', $pag['search'])
                    ->group_end();
            }
        };

        $applyFilters();
        $total = (int)$this->db->count_all_results();

        $applyFilters();
        $items = $this->db
            ->select('s.id_siswa, s.nis, s.nisn, s.nama, s.jenis_kelamin, s.username, s.hp, s.tahun_masuk, ks.id_kelas, mk.nama_kelas')
            ->order_by($sortBy, $pag['sort_dir'])
            ->limit($pag['per_page'], $pag['offset'])
            ->get()->result();

        $this->sendSuccess(['items' => $items], 'Data siswa berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $total,
            'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ]);
    }

    public function master_guru()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru();
        $pag = $this->paginationParams();

        $sortMap = ['nama_guru' => 'nama_guru', 'nip' => 'nip', 'kode_guru' => 'kode_guru'];
        $sortBy  = $sortMap[strtolower((string)$this->input->get('sort_by', true))] ?? 'nama_guru';

        $applyFilters = function () use ($pag) {
            $this->db->from('master_guru');
            if ($pag['search'] !== '') {
                $this->db->group_start()
                    ->like('nama_guru', $pag['search'])
                    ->or_like('nip', $pag['search'])
                    ->or_like('nuptk', $pag['search'])
                    ->or_like('kode_guru', $pag['search'])
                    ->group_end();
            }
        };

        $applyFilters();
        $total = (int)$this->db->count_all_results();

        $applyFilters();
        $items = $this->db
            ->select('id_guru, nip, nuptk, nama_guru, kode_guru, username, email, no_hp, jenis_kelamin, status_pegawai, status_aktif')
            ->order_by($sortBy, $pag['sort_dir'])
            ->limit($pag['per_page'], $pag['offset'])
            ->get()->result();

        $this->sendSuccess(['items' => $items], 'Data guru berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $total,
            'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ]);
    }

    public function master_kelas()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru();
        $p   = $this->periode();
        $pag = $this->paginationParams();

        $applyFilters = function () use ($p, $pag) {
            $this->db->from('master_kelas mk')
                ->join('master_guru mg', 'mg.id_guru = mk.guru_id', 'left')
                ->where(['mk.id_tp' => $p['id_tp'], 'mk.id_smt' => $p['id_smt']]);
            if ($pag['search'] !== '') {
                $this->db->group_start()
                    ->like('mk.nama_kelas', $pag['search'])
                    ->or_like('mk.kode_kelas', $pag['search'])
                    ->or_like('mg.nama_guru', $pag['search'])
                    ->group_end();
            }
        };

        $applyFilters();
        $total = (int)$this->db->count_all_results();

        $applyFilters();
        $items = $this->db
            ->select('mk.id_kelas, mk.nama_kelas, mk.kode_kelas, mk.level_id, mg.nama_guru AS nama_wali, (SELECT COUNT(*) FROM kelas_siswa ks WHERE ks.id_kelas = mk.id_kelas AND ks.id_tp = mk.id_tp AND ks.id_smt = mk.id_smt) AS total_siswa', false)
            ->order_by('mk.level_id', 'ASC')
            ->order_by('mk.nama_kelas', $pag['sort_dir'])
            ->limit($pag['per_page'], $pag['offset'])
            ->get()->result();

        $this->sendSuccess(['items' => $items], 'Data kelas berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $total,
            'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ]);
    }

    public function master_mapel()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru();
        $pag = $this->paginationParams();

        $applyFilters = function () use ($pag) {
            $this->db->from('master_mapel');
            if ($pag['search'] !== '') {
                $this->db->group_start()
                    ->like('nama_mapel', $pag['search'])
                    ->or_like('kode', $pag['search'])
                    ->or_like('kelompok', $pag['search'])
                    ->group_end();
            }
        };

        $applyFilters();
        $total = (int)$this->db->count_all_results();

        $applyFilters();
        $items = $this->db
            ->select('id_mapel, nama_mapel, kode, kelompok, status, deletable, urutan_tampil')
            ->order_by('urutan_tampil', 'ASC')
            ->order_by('nama_mapel', $pag['sort_dir'])
            ->limit($pag['per_page'], $pag['offset'])
            ->get()->result();

        $this->sendSuccess(['items' => $items], 'Data mata pelajaran berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $total,
            'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ]);
    }

    public function master_save_mapel()
    {
        $this->requireAuth();
        $this->requireAdmin();
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }

        $in       = $this->getJsonInput();
        $id       = (int)($in['id_mapel'] ?? 0);
        $nama     = trim((string)($in['nama_mapel'] ?? ''));
        $kode     = strtoupper(trim((string)($in['kode'] ?? '')));
        $kelompok = strtoupper(trim((string)($in['kelompok'] ?? 'A'))) ?: 'A';
        $status   = isset($in['status']) ? (int)$in['status'] : 1;

        $errors = [];
        if (mb_strlen($nama) < 2) $errors['nama_mapel'] = ['Nama mapel minimal 2 karakter.'];
        if (mb_strlen($kode) < 2) $errors['kode'] = ['Kode mapel minimal 2 karakter.'];
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data mata pelajaran tidak valid.', $errors);
        }

        $payload = [
            'nama_mapel' => $nama,
            'kode'       => substr($kode, 0, 20),
            'kelompok'   => substr($kelompok, 0, 5),
            'status'     => $status ? 1 : 0,
        ];

        if ($id > 0) {
            if ($this->db->where('id_mapel', $id)->count_all_results('master_mapel') === 0) {
                $this->sendError(404, 'NOT_FOUND', 'Mata pelajaran tidak ditemukan.');
            }
            $this->db->where('id_mapel', $id)->update('master_mapel', $payload);
            $this->sendSuccess(['id_mapel' => $id], 'Mata pelajaran berhasil diperbarui.');
        }

        $payload['deletable'] = 1;
        $payload['urutan_tampil'] = 99;
        $this->db->insert('master_mapel', $payload);
        $newId = (int)$this->db->insert_id();
        $this->sendSuccess(['id_mapel' => $newId], 'Mata pelajaran baru berhasil ditambahkan.', [], 201);
    }

    public function master_delete_mapel()
    {
        $this->requireAuth();
        $this->requireAdmin();
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        $in = $this->getJsonInput();
        $id = (int)($in['id_mapel'] ?? 0);
        if ($id <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID mata pelajaran tidak valid.');
        }
        $row = $this->db->get_where('master_mapel', ['id_mapel' => $id])->row();
        if (!$row) {
            $this->sendError(404, 'NOT_FOUND', 'Mata pelajaran tidak ditemukan.');
        }
        if ((int)($row->deletable ?? 0) === 0) {
            $this->sendError(403, 'FORBIDDEN', 'Mata pelajaran bawaan sistem tidak dapat dihapus.');
        }
        $this->db->where('id_mapel', $id)->delete('master_mapel');
        $this->sendSuccess(['id_mapel' => $id], 'Mata pelajaran berhasil dihapus.');
    }

    // ------------------------------------------------------------------
    // FASE 6A: CBT COMMAND CENTER (/api/v1/cbt/*)
    // ------------------------------------------------------------------
    public function cbt_overview()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru();
        $p   = $this->periode();
        $pag = $this->paginationParams();

        $totalBank = $this->db->table_exists('cbt_bank_soal') ? (int)$this->db->count_all('cbt_bank_soal') : 0;
        $totalSoal = $this->db->table_exists('cbt_soal') ? (int)$this->db->count_all('cbt_soal') : 0;
        $jadwalAktif = $this->db->table_exists('cbt_jadwal')
            ? (int)$this->db->where('status', 1)->count_all_results('cbt_jadwal')
            : 0;
        $tokenRow = $this->db->table_exists('cbt_token')
            ? $this->db->order_by('id_token', 'DESC')->limit(1)->get('cbt_token')->row()
            : null;

        $bankItems = [];
        $bankTotal = 0;
        if ($this->db->table_exists('cbt_bank_soal')) {
            $applyBank = function () use ($pag) {
                $this->db->from('cbt_bank_soal b')
                    ->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left')
                    ->join('master_guru mg', 'mg.id_guru = b.bank_guru_id', 'left');
                if ($pag['search'] !== '') {
                    $this->db->group_start()
                        ->like('b.bank_kode', $pag['search'])
                        ->or_like('b.bank_nama', $pag['search'])
                        ->or_like('mm.nama_mapel', $pag['search'])
                        ->group_end();
                }
            };
            $applyBank();
            $bankTotal = (int)$this->db->count_all_results();
            $applyBank();
            $bankItems = $this->db
                ->select('b.id_bank, b.bank_kode, b.bank_nama, b.bank_level, b.jml_soal, b.jml_esai, b.status, b.status_soal, mm.nama_mapel, mg.nama_guru')
                ->order_by('b.id_bank', 'DESC')
                ->limit($pag['per_page'], $pag['offset'])
                ->get()->result();
        }

        $jadwalItems = [];
        if ($this->db->table_exists('cbt_jadwal')) {
            $jadwalItems = $this->db
                ->select('j.id_jadwal, j.tgl_mulai, j.tgl_selesai, j.durasi_ujian, j.status, j.token, b.bank_kode, b.bank_nama, mm.nama_mapel')
                ->from('cbt_jadwal j')
                ->join('cbt_bank_soal b', 'b.id_bank = j.id_bank', 'left')
                ->join('master_mapel mm', 'mm.id_mapel = b.bank_mapel_id', 'left')
                ->order_by('j.id_jadwal', 'DESC')
                ->limit(50)
                ->get()->result();
        }

        $this->sendSuccess([
            'period' => $p,
            'stats'  => [
                'total_bank'   => $totalBank,
                'total_soal'   => $totalSoal,
                'jadwal_aktif' => $jadwalAktif,
                'token_aktif'  => $tokenRow ? $tokenRow->token : '-',
                'token_updated'=> $tokenRow ? $tokenRow->updated : null,
            ],
            'bank_list'   => $bankItems,
            'jadwal_list' => $jadwalItems,
        ], 'Data CBT Command Center berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $bankTotal,
            'total_pages' => max(1, (int)ceil($bankTotal / $pag['per_page'])),
        ]);
    }

    public function cbt_refresh_token()
    {
        $this->requireAuth();
        $this->requireAdmin();
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        if (!$this->db->table_exists('cbt_token')) {
            $this->sendError(500, 'TABLE_MISSING', 'Tabel cbt_token tidak tersedia.');
        }
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $token = '';
        for ($i = 0; $i < 6; $i++) {
            $token .= $chars[random_int(0, strlen($chars) - 1)];
        }
        $now = date('Y-m-d H:i:s');
        $row = $this->db->order_by('id_token', 'DESC')->limit(1)->get('cbt_token')->row();
        if ($row) {
            $this->db->where('id_token', $row->id_token)->update('cbt_token', ['token' => $token, 'updated' => $now]);
        } else {
            $this->db->insert('cbt_token', ['token' => $token, 'auto' => 0, 'jarak' => 1, 'updated' => $now]);
        }
        $this->sendSuccess(['token' => $token, 'updated' => $now], 'Token ujian CBT berhasil diperbarui.');
    }

    // ------------------------------------------------------------------
    // FASE 6B: RAPOR MERDEKA & 8DPL (/api/v1/rapor/*)
    // ------------------------------------------------------------------
    public function rapor_overview()
    {
        $this->requireAuth();
        $this->requireAdminOrGuru();
        $p   = $this->periode();
        $pag = $this->paginationParams();

        $rataNilai   = 0.0;
        $tpTercapai  = 0;
        $tpBimbingan = 0;
        $nilaiItems  = [];
        $nilaiTotal  = 0;
        $projekItems = [];

        if ($this->db->table_exists('rm_nilai_akhir')) {
            $avg = $this->db->select_avg('nilai_akhir')->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])->get('rm_nilai_akhir')->row();
            $rataNilai = $avg && $avg->nilai_akhir !== null ? round((float)$avg->nilai_akhir, 1) : 0.0;

            $applyNilai = function () use ($p, $pag) {
                $this->db->from('rm_nilai_akhir n')
                    ->join('master_siswa s', 's.id_siswa = n.id_siswa', 'left')
                    ->join('master_kelas mk', 'mk.id_kelas = n.id_kelas', 'left')
                    ->join('master_mapel mm', 'mm.id_mapel = n.id_mapel', 'left')
                    ->where(['n.id_tp' => $p['id_tp'], 'n.id_smt' => $p['id_smt']]);
                if ($pag['search'] !== '') {
                    $this->db->group_start()
                        ->like('s.nama', $pag['search'])
                        ->or_like('mk.nama_kelas', $pag['search'])
                        ->or_like('mm.nama_mapel', $pag['search'])
                        ->group_end();
                }
            };
            $applyNilai();
            $nilaiTotal = (int)$this->db->count_all_results();
            $applyNilai();
            $nilaiItems = $this->db
                ->select('n.id, n.nilai_sumatif_lingkup, n.nilai_sas, n.nilai_akhir, s.nama AS nama_siswa, s.nis, mk.nama_kelas, mm.nama_mapel')
                ->order_by('n.nilai_akhir', 'DESC')
                ->limit($pag['per_page'], $pag['offset'])
                ->get()->result();
        }

        if ($this->db->table_exists('rm_nilai_tp')) {
            $tpTercapai  = (int)$this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'status_kktp' => 'tercapai'])->count_all_results('rm_nilai_tp');
            $tpBimbingan = (int)$this->db->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt'], 'status_kktp' => 'perlu_bimbingan'])->count_all_results('rm_nilai_tp');
        }

        if ($this->db->table_exists('rm_p5_projek')) {
            $projekItems = $this->db
                ->select('id, fase, tingkat, tema, judul_projek, status, created_at')
                ->where(['id_tp' => $p['id_tp'], 'id_smt' => $p['id_smt']])
                ->order_by('id', 'DESC')
                ->limit(30)
                ->get('rm_p5_projek')->result();
        }

        $this->sendSuccess([
            'period' => $p,
            'stats'  => [
                'rata_nilai'   => $rataNilai,
                'tp_tercapai'  => $tpTercapai,
                'tp_bimbingan' => $tpBimbingan,
                'total_projek' => count($projekItems),
            ],
            'nilai_list'  => $nilaiItems,
            'projek_list' => $projekItems,
        ], 'Data Rapor Merdeka & 8DPL berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $nilaiTotal,
            'total_pages' => max(1, (int)ceil($nilaiTotal / $pag['per_page'])),
        ]);
    }

    // ------------------------------------------------------------------
    // WAVE 2: E-PERPUSTAKAAN & SIRKULASI (/api/v1/perpustakaan/*)
    // ------------------------------------------------------------------
    protected function requirePerpusAccess(): void
    {
        if (
            !$this->ion_auth->is_admin() &&
            !$this->ion_auth->in_group('guru') &&
            !$this->ion_auth->in_group('kesiswaan') &&
            !$this->ion_auth->in_group('bk') &&
            !$this->ion_auth->in_group('bendahara')
        ) {
            $this->sendError(403, 'FORBIDDEN', 'Akses E-Perpustakaan khusus Administrator / Guru / Staf.');
        }
    }

    protected function canManagePerpus(): bool
    {
        return $this->ion_auth->is_admin() || $this->ion_auth->in_group('guru') || $this->ion_auth->in_group('kesiswaan');
    }

    public function perpustakaan_overview()
    {
        if ($this->input->method() !== 'get') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        }
        $this->requireAuth();
        $this->requirePerpusAccess();
        $this->load->model('Perpustakaan_model', 'perpus');

        $pag    = $this->paginationParams();
        $format = trim((string)$this->input->get('format', true));
        if (!in_array($format, ['fisik', 'digital', 'hybrid'], true)) {
            $format = '';
        }

        $applyBukuFilter = function () use ($pag, $format) {
            $this->db->from('perpustakaan_buku');
            if ($format !== '') {
                $this->db->where('format_buku', $format);
            }
            if ($pag['search'] !== '') {
                $this->db->group_start()
                    ->like('judul', $pag['search'])
                    ->or_like('pengarang', $pag['search'])
                    ->or_like('barcode_buku', $pag['search'])
                    ->or_like('isbn', $pag['search'])
                    ->or_like('kategori', $pag['search'])
                    ->group_end();
            }
        };

        $applyBukuFilter();
        $total = (int)$this->db->count_all_results();

        $applyBukuFilter();
        $bukuList = $this->db
            ->select('id, judul, pengarang, penerbit, tahun_terbit, isbn, barcode_buku, kategori, lokasi_rak, format_buku, stok_total, stok_tersedia, sumber_karya, is_active')
            ->order_by('id', 'DESC')
            ->limit($pag['per_page'], $pag['offset'])
            ->get()->result();

        $sirkulasiList = $this->perpus->getSirkulasiList(null, 50);
        $stats         = $this->perpus->getLibraryStats();
        $siswaOptions  = $this->db->select('id_siswa, nama, nis')->order_by('nama', 'ASC')->limit(200)->get('master_siswa')->result();

        $this->sendSuccess([
            'stats'          => $stats,
            'buku_list'      => $bukuList,
            'sirkulasi_list' => $sirkulasiList,
            'siswa_options'  => $siswaOptions,
            'can_manage'     => $this->canManagePerpus(),
        ], 'Data E-Perpustakaan berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $total,
            'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ]);
    }

    public function perpustakaan_save_buku()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManagePerpus()) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya Administrator / Guru / Kesiswaan yang dapat mengelola katalog buku.');
        }
        $this->load->model('Perpustakaan_model', 'perpus');

        $in        = $this->getJsonInput();
        $id        = (int)($in['id'] ?? 0);
        $judul     = trim((string)($in['judul'] ?? ''));
        $pengarang = trim((string)($in['pengarang'] ?? ''));
        $format    = trim((string)($in['format_buku'] ?? 'fisik'));
        $stokTotal = isset($in['stok_total']) ? (int)$in['stok_total'] : 1;
        $stokSedia = isset($in['stok_tersedia']) ? (int)$in['stok_tersedia'] : $stokTotal;

        $errors = [];
        if (mb_strlen($judul) < 2) {
            $errors['judul'] = ['Judul buku minimal 2 karakter.'];
        }
        if (mb_strlen($pengarang) < 2) {
            $errors['pengarang'] = ['Nama pengarang minimal 2 karakter.'];
        }
        if (!in_array($format, ['fisik', 'digital', 'hybrid'], true)) {
            $errors['format_buku'] = ['Format buku tidak valid.'];
        }
        if ($stokTotal < 0 || $stokSedia < 0) {
            $errors['stok_total'] = ['Stok tidak boleh bernilai negatif.'];
        }
        if ($id > 0 && !$this->perpus->getBukuById($id)) {
            $this->sendError(404, 'NOT_FOUND', 'Buku tidak ditemukan.');
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data buku tidak valid.', $errors);
        }

        $savedId = (int)$this->perpus->saveBuku([
            'id'            => $id,
            'judul'         => $judul,
            'pengarang'     => $pengarang,
            'penerbit'      => trim((string)($in['penerbit'] ?? '')),
            'tahun_terbit'  => !empty($in['tahun_terbit']) ? (int)$in['tahun_terbit'] : (int)date('Y'),
            'isbn'          => trim((string)($in['isbn'] ?? '')),
            'barcode_buku'  => trim((string)($in['barcode_buku'] ?? '')),
            'kategori'      => trim((string)($in['kategori'] ?? 'Umum')) ?: 'Umum',
            'lokasi_rak'    => trim((string)($in['lokasi_rak'] ?? '')),
            'format_buku'   => $format,
            'stok_total'    => $stokTotal,
            'stok_tersedia' => $stokSedia,
            'sinopsis'      => trim((string)($in['sinopsis'] ?? '')),
            'sumber_karya'  => trim((string)($in['sumber_karya'] ?? 'penerbit_luar')),
        ]);

        $buku = $this->perpus->getBukuById($savedId);
        $this->sendSuccess(
            $buku,
            $id > 0 ? 'Katalog buku diperbarui.' : 'Buku baru ditambahkan ke katalog.',
            [],
            $id > 0 ? 200 : 201
        );
    }

    public function perpustakaan_delete_buku()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManagePerpus()) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya Administrator / Guru / Kesiswaan yang dapat menghapus buku.');
        }
        $this->load->model('Perpustakaan_model', 'perpus');

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0 || !$this->perpus->getBukuById($id)) {
            $this->sendError(404, 'NOT_FOUND', 'Buku tidak ditemukan.');
        }

        $dipinjam = (int)$this->db->where(['id_buku' => $id, 'status' => 'dipinjam'])->count_all_results('perpustakaan_sirkulasi');
        if ($dipinjam > 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Buku masih dalam status dipinjam dan tidak dapat dihapus.');
        }

        $this->perpus->deleteBuku($id);
        $this->sendSuccess(['id' => $id], 'Buku berhasil dihapus dari katalog.');
    }

    public function perpustakaan_pinjam()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManagePerpus()) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya petugas perpustakaan / guru / admin yang dapat mencatat peminjaman.');
        }
        $this->load->model('Perpustakaan_model', 'perpus');

        $in          = $this->getJsonInput();
        $barcodeBuku = trim((string)($in['barcode_buku'] ?? ''));
        $idSiswa     = (int)($in['id_siswa'] ?? 0);
        $durasi      = (int)($in['durasi'] ?? 7);
        $catatan     = trim((string)($in['catatan'] ?? ''));

        if ($barcodeBuku === '' || $idSiswa <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Barcode buku dan siswa peminjam wajib diisi.');
        }
        if ($durasi < 1 || $durasi > 60) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Durasi peminjaman harus antara 1 sampai 60 hari.');
        }

        $res = $this->perpus->pinjamBuku($barcodeBuku, $idSiswa, $durasi, $catatan);
        if (empty($res['ok'])) {
            $this->sendError(422, 'VALIDATION_ERROR', $res['error'] ?? 'Peminjaman gagal diproses.');
        }
        $this->sendSuccess($res, 'Peminjaman buku berhasil dicatat.', [], 201);
    }

    public function perpustakaan_kembali()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManagePerpus()) {
            $this->sendError(403, 'FORBIDDEN', 'Hanya petugas perpustakaan / guru / admin yang dapat mencatat pengembalian.');
        }
        $this->load->model('Perpustakaan_model', 'perpus');

        $in          = $this->getJsonInput();
        $sirkulasiId = (int)($in['sirkulasi_id'] ?? 0);
        $kondisi     = trim((string)($in['kondisi'] ?? 'baik'));

        if ($sirkulasiId <= 0) {
            $this->sendError(404, 'NOT_FOUND', 'Transaksi sirkulasi tidak ditemukan.');
        }
        $trx = $this->db->get_where('perpustakaan_sirkulasi', ['id' => $sirkulasiId])->row();
        if (!$trx) {
            $this->sendError(404, 'NOT_FOUND', 'Transaksi sirkulasi tidak ditemukan.');
        }
        if (!in_array($kondisi, ['baik', 'rusak_ringan', 'rusak_berat', 'hilang'], true)) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Kondisi pengembalian tidak valid.');
        }

        $res = $this->perpus->kembalikanBuku($sirkulasiId, $kondisi);
        if (empty($res['ok'])) {
            $this->sendError(422, 'VALIDATION_ERROR', $res['error'] ?? 'Pengembalian gagal diproses.');
        }
        $this->sendSuccess($res, 'Pengembalian buku berhasil dicatat.');
    }

    // ------------------------------------------------------------------
    // WAVE 2A: SARANA & PRASARANA (/api/v1/sarpras/*)
    // ------------------------------------------------------------------
    protected function requireSarprasHumasAccess(): void
    {
        if (
            !$this->ion_auth->is_admin() &&
            !$this->ion_auth->in_group('guru') &&
            !$this->ion_auth->in_group('kesiswaan') &&
            !$this->ion_auth->in_group('bk') &&
            !$this->ion_auth->in_group('bendahara')
        ) {
            $this->sendError(403, 'FORBIDDEN', 'Akses khusus Administrator / Guru / Staf.');
        }
    }

    protected function canManageSarpras(): bool
    {
        return $this->ion_auth->is_admin() || $this->ion_auth->in_group('guru') || $this->ion_auth->in_group('kesiswaan');
    }

    protected function canManageHumas(): bool
    {
        return $this->ion_auth->is_admin() || $this->ion_auth->in_group('guru') || $this->ion_auth->in_group('kesiswaan');
    }

    public function sarpras_overview()
    {
        if ($this->input->method() !== 'get') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        }
        $this->requireAuth();
        $this->requireSarprasHumasAccess();
        $this->load->model('Sarpras_model', 'sarpras');

        $p    = $this->periode();
        $idTp = (int)$p['id_tp'];

        $this->sendSuccess([
            'period'            => $p,
            'stats'             => $this->sarpras->getGlobalStats($idTp),
            'proker_stats'      => $this->sarpras->getProkerStats($idTp),
            'proker_list'       => $this->sarpras->getProkerList($idTp),
            'inventaris_list'   => $this->sarpras->getInventarisList(),
            'pemeliharaan_list' => $this->sarpras->getPemeliharaanList($idTp),
            'can_manage'        => $this->canManageSarpras(),
        ], 'Data Sarana & Prasarana berhasil dimuat.');
    }

    public function sarpras_save_proker()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageSarpras()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola program kerja sarpras ditolak.');
        }
        $this->load->model('Sarpras_model', 'sarpras');

        $in          = $this->getJsonInput();
        $namaProgram = trim((string)($in['nama_program'] ?? ''));
        if (mb_strlen($namaProgram) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama program kerja minimal 3 karakter.', [
                'nama_program' => ['Nama program wajib diisi.'],
            ]);
        }

        $p       = $this->periode();
        $savedId = $this->sarpras->saveProker(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('sarpras_proker', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Program kerja sarpras berhasil disimpan.', [], !empty($in['id']) ? 200 : 201);
    }

    public function sarpras_save_inventaris()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageSarpras()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola inventaris ditolak.');
        }
        $this->load->model('Sarpras_model', 'sarpras');

        $in         = $this->getJsonInput();
        $id         = (int)($in['id'] ?? 0);
        $namaBarang = trim((string)($in['nama_barang'] ?? ''));
        $jumlah     = (int)($in['jumlah'] ?? 1);
        $nilai      = (int)($in['nilai_perolehan'] ?? 0);

        $errors = [];
        if (mb_strlen($namaBarang) < 2) {
            $errors['nama_barang'] = ['Nama barang minimal 2 karakter.'];
        }
        if ($jumlah < 1) {
            $errors['jumlah'] = ['Jumlah barang minimal 1.'];
        }
        if ($nilai < 0) {
            $errors['nilai_perolehan'] = ['Nilai perolehan tidak boleh negatif.'];
        }
        if ($id > 0 && !$this->db->get_where('sarpras_inventaris', ['id' => $id])->row()) {
            $this->sendError(404, 'NOT_FOUND', 'Data inventaris tidak ditemukan.');
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data inventaris tidak valid.', $errors);
        }

        $savedId = $this->sarpras->saveInventaris($in);
        $row     = $this->db->get_where('sarpras_inventaris', ['id' => $savedId])->row();
        $this->sendSuccess(
            $row,
            $id > 0 ? 'Data inventaris diperbarui.' : 'Aset inventaris baru ditambahkan.',
            [],
            $id > 0 ? 200 : 201
        );
    }

    public function sarpras_delete_inventaris()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageSarpras()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses hapus inventaris ditolak.');
        }
        $this->load->model('Sarpras_model', 'sarpras');

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0 || !$this->db->get_where('sarpras_inventaris', ['id' => $id])->row()) {
            $this->sendError(404, 'NOT_FOUND', 'Data inventaris tidak ditemukan.');
        }

        $this->sarpras->deleteInventaris($id);
        $this->sendSuccess(['id' => $id], 'Data inventaris berhasil dihapus.');
    }

    public function sarpras_save_pemeliharaan()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageSarpras()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses pemeliharaan ditolak.');
        }
        $this->load->model('Sarpras_model', 'sarpras');

        $in     = $this->getJsonInput();
        $uraian = trim((string)($in['uraian'] ?? ''));
        if (mb_strlen($uraian) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Uraian pemeliharaan/kerusakan minimal 3 karakter.', [
                'uraian' => ['Uraian wajib diisi (min. 3 karakter).'],
            ]);
        }

        $p       = $this->periode();
        $savedId = $this->sarpras->savePemeliharaan(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('sarpras_pemeliharaan', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Tiket pemeliharaan berhasil disimpan.', [], !empty($in['id']) ? 200 : 201);
    }

    // ------------------------------------------------------------------
    // WAVE 2B: HUMAS & KEMITRAAN (/api/v1/humas/*)
    // ------------------------------------------------------------------
    public function humas_overview()
    {
        if ($this->input->method() !== 'get') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        }
        $this->requireAuth();
        $this->requireSarprasHumasAccess();
        $this->load->model('Humas_model', 'humas');

        $p    = $this->periode();
        $idTp = (int)$p['id_tp'];
        $tamu = $this->humas->getTamuPpidList($idTp, 'buku_tamu');
        $ppid = $this->humas->getTamuPpidList($idTp, 'ppid');

        $this->sendSuccess([
            'period'         => $p,
            'stats'          => $this->humas->getGlobalStats($idTp),
            'proker_stats'   => $this->humas->getProkerStats($idTp),
            'proker_list'    => $this->humas->getProkerList($idTp),
            'kemitraan_list' => $this->humas->getKemitraanList($idTp),
            'komite_list'    => $this->humas->getKomiteList($idTp),
            'tamu_ppid_list' => array_merge($tamu, $ppid),
            'can_manage'     => $this->canManageHumas(),
        ], 'Data Humas & Kemitraan berhasil dimuat.');
    }

    public function humas_save_kemitraan()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageHumas()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola kemitraan ditolak.');
        }
        $this->load->model('Humas_model', 'humas');

        $in        = $this->getJsonInput();
        $id        = (int)($in['id'] ?? 0);
        $namaMitra = trim((string)($in['nama_mitra'] ?? ''));
        if (mb_strlen($namaMitra) < 2) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama instansi mitra minimal 2 karakter.', [
                'nama_mitra' => ['Nama mitra wajib diisi.'],
            ]);
        }
        if ($id > 0 && !$this->db->get_where('humas_kemitraan', ['id' => $id])->row()) {
            $this->sendError(404, 'NOT_FOUND', 'Data kemitraan tidak ditemukan.');
        }

        $p       = $this->periode();
        $savedId = $this->humas->saveKemitraan(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('humas_kemitraan', ['id' => $savedId])->row();
        $this->sendSuccess(
            $row,
            $id > 0 ? 'Data kemitraan/MoU diperbarui.' : 'Mitra kerja sama baru ditambahkan.',
            [],
            $id > 0 ? 200 : 201
        );
    }

    public function humas_delete_kemitraan()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageHumas()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses hapus kemitraan ditolak.');
        }
        $this->load->model('Humas_model', 'humas');

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0 || !$this->db->get_where('humas_kemitraan', ['id' => $id])->row()) {
            $this->sendError(404, 'NOT_FOUND', 'Data kemitraan tidak ditemukan.');
        }

        $this->humas->deleteKemitraan($id);
        $this->sendSuccess(['id' => $id], 'Data kemitraan/MoU berhasil dihapus.');
    }

    public function humas_save_tamu()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageHumas()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses buku tamu & PPID ditolak.');
        }
        $this->load->model('Humas_model', 'humas');

        $in   = $this->getJsonInput();
        $nama = trim((string)($in['nama_tamu_pemohon'] ?? ''));
        if (mb_strlen($nama) < 2) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama tamu/pemohon minimal 2 karakter.', [
                'nama_tamu_pemohon' => ['Nama tamu/pemohon wajib diisi.'],
            ]);
        }

        $p       = $this->periode();
        $savedId = $this->humas->saveTamuPpid(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('humas_tamu_ppid', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Catatan buku tamu / PPID berhasil disimpan.', [], 201);
    }

    public function humas_save_komite()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageHumas()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses komite & aspirasi ditolak.');
        }
        $this->load->model('Humas_model', 'humas');

        $in     = $this->getJsonInput();
        $agenda = trim((string)($in['nama_atau_agenda'] ?? ''));
        if (mb_strlen($agenda) < 2) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama pengurus / agenda / aspirasi minimal 2 karakter.', [
                'nama_atau_agenda' => ['Nama / agenda wajib diisi.'],
            ]);
        }

        $p       = $this->periode();
        $savedId = $this->humas->saveKomite(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('humas_komite', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Data komite / aspirasi berhasil disimpan.', [], 201);
    }

    // ------------------------------------------------------------------
    // WAVE 2C: MANAJEMEN AKUN USER (/api/v1/users/*) — ADMIN ONLY
    // Strangler Pattern replacing obfuscated Users / Useradmin / Userguru / Usersiswa
    // ------------------------------------------------------------------
    public function users_overview()
    {
        if ($this->input->method() !== 'get') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        }
        $this->requireAuth();
        $this->requireAdmin();

        $pag    = $this->paginationParams();
        $role   = trim((string)$this->input->get('role', true));
        $status = trim((string)$this->input->get('status', true));

        $totalUsers    = (int)$this->db->count_all('users');
        $activeUsers   = (int)$this->db->where('active', 1)->count_all_results('users');
        $inactiveUsers = max(0, $totalUsers - $activeUsers);

        $roleCountsRaw = $this->db
            ->select('g.name, COUNT(DISTINCT ug.user_id) AS cnt')
            ->from('users_groups ug')
            ->join('groups g', 'g.id = ug.group_id', 'inner')
            ->group_by('g.name')
            ->get()->result();
        $roleMap = [];
        foreach ($roleCountsRaw as $rc) {
            $roleMap[$rc->name] = (int)$rc->cnt;
        }

        $byRole = [
            'admin'      => $roleMap['admin'] ?? 0,
            'guru_staff' => ($roleMap['guru'] ?? 0) + ($roleMap['kesiswaan'] ?? 0) + ($roleMap['bk'] ?? 0) + ($roleMap['bendahara'] ?? 0),
            'siswa'      => $roleMap['siswa'] ?? 0,
            'orangtua'   => $roleMap['orangtua'] ?? 0,
        ];

        $applyUserFilter = function () use ($pag, $role, $status) {
            $this->db->from('users u');
            if ($role !== '') {
                if ($role === 'guru_staff') {
                    $this->db->where("EXISTS (SELECT 1 FROM users_groups ug JOIN groups g ON g.id = ug.group_id WHERE ug.user_id = u.id AND g.name IN ('guru','kesiswaan','bk','bendahara'))", null, false);
                } elseif (in_array($role, ['admin', 'guru', 'siswa', 'orangtua', 'kesiswaan', 'bk', 'bendahara'], true)) {
                    $this->db->where('EXISTS (SELECT 1 FROM users_groups ug JOIN groups g ON g.id = ug.group_id WHERE ug.user_id = u.id AND g.name = ' . $this->db->escape($role) . ')', null, false);
                }
            }
            if ($status === 'active') {
                $this->db->where('u.active', 1);
            } elseif ($status === 'inactive') {
                $this->db->where('u.active', 0);
            }
            if ($pag['search'] !== '') {
                $this->db->group_start()
                    ->like('u.username', $pag['search'])
                    ->or_like('u.email', $pag['search'])
                    ->or_like('u.first_name', $pag['search'])
                    ->or_like('u.last_name', $pag['search'])
                    ->or_like('u.phone', $pag['search'])
                    ->group_end();
            }
        };

        $applyUserFilter();
        $total = (int)$this->db->count_all_results();

        $applyUserFilter();
        $rows = $this->db
            ->select('u.id, u.username, u.email, u.first_name, u.last_name, u.company, u.phone, u.active, u.created_on, u.last_login')
            ->order_by('u.id', 'DESC')
            ->limit($pag['per_page'], $pag['offset'])
            ->get()->result();

        $userIds = array_map(static fn($r) => (int)$r->id, $rows);
        $groupsByUser = [];
        if (!empty($userIds)) {
            $ugRows = $this->db
                ->select('ug.user_id, g.id AS group_id, g.name, g.description')
                ->from('users_groups ug')
                ->join('groups g', 'g.id = ug.group_id', 'inner')
                ->where_in('ug.user_id', $userIds)
                ->get()->result();
            foreach ($ugRows as $ug) {
                $uid = (int)$ug->user_id;
                $groupsByUser[$uid][] = [
                    'id'          => (int)$ug->group_id,
                    'name'        => $ug->name,
                    'description' => $ug->description,
                ];
            }
        }

        $items = [];
        foreach ($rows as $r) {
            $uid = (int)$r->id;
            $fullName = trim(($r->first_name ?? '') . ' ' . ($r->last_name ?? ''));
            $items[] = [
                'id'         => $uid,
                'username'   => $r->username,
                'email'      => $r->email,
                'nama'       => $fullName !== '' ? $fullName : $r->username,
                'first_name' => $r->first_name ?? '',
                'last_name'  => $r->last_name ?? '',
                'phone'      => $r->phone ?? '',
                'company'    => $r->company ?? '',
                'active'     => (int)$r->active,
                'created_on' => $r->created_on ? date('Y-m-d H:i', (int)$r->created_on) : null,
                'last_login' => $r->last_login ? date('Y-m-d H:i', (int)$r->last_login) : null,
                'roles'      => $groupsByUser[$uid] ?? [],
            ];
        }

        $allGroups = $this->db->select('id, name, description')->order_by('id', 'ASC')->get('groups')->result();

        $this->sendSuccess([
            'stats' => [
                'total_users'    => $totalUsers,
                'active_users'   => $activeUsers,
                'inactive_users' => $inactiveUsers,
                'by_role'        => $byRole,
            ],
            'groups' => $allGroups,
            'items'  => $items,
        ], 'Data Manajemen Akun User berhasil dimuat.', [
            'page'        => $pag['page'],
            'per_page'    => $pag['per_page'],
            'total'       => $total,
            'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ]);
    }

    public function users_create()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        $this->requireAdmin();

        $in        = $this->getJsonInput();
        $username  = trim((string)($in['username'] ?? ''));
        $password  = (string)($in['password'] ?? '');
        $firstName = trim((string)($in['first_name'] ?? ''));
        $lastName  = trim((string)($in['last_name'] ?? ''));
        $email     = trim((string)($in['email'] ?? ''));
        $phone     = trim((string)($in['phone'] ?? ''));
        $groupId   = (int)($in['group_id'] ?? 0);

        if ($email === '' && $username !== '') {
            $email = strtolower(preg_replace('/[^a-zA-Z0-9._-]/', '', $username)) . '@nos.local';
        }

        $errors = [];
        if (mb_strlen($username) < 3) {
            $errors['username'] = ['Username minimal 3 karakter.'];
        } elseif ($this->db->where('username', $username)->count_all_results('users') > 0) {
            $errors['username'] = ['Username sudah digunakan.'];
        }
        if (mb_strlen($firstName) < 2) {
            $errors['first_name'] = ['Nama lengkap minimal 2 karakter.'];
        }
        if (strlen($password) < 6) {
            $errors['password'] = ['Password minimal 6 karakter.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = ['Format email tidak valid.'];
        } elseif ($this->db->where('email', $email)->count_all_results('users') > 0) {
            $errors['email'] = ['Email sudah terdaftar.'];
        }
        $groupRow = $this->db->get_where('groups', ['id' => $groupId])->row();
        if (!$groupRow) {
            $errors['group_id'] = ['Role / Group pengguna tidak valid.'];
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data akun pengguna tidak valid.', $errors);
        }

        $extra = [
            'first_name' => $firstName,
            'last_name'  => $lastName,
            'phone'      => $phone,
            'company'    => $groupRow->description ?: strtoupper($groupRow->name),
        ];

        $userId = $this->ion_auth->register($username, $password, $email, $extra, [$groupId]);
        if (!$userId) {
            $this->sendError(422, 'REGISTER_FAILED', strip_tags((string)$this->ion_auth->errors()) ?: 'Gagal membuat akun pengguna.');
        }

        $this->db->where('id', (int)$userId)->update('users', ['active' => 1]);

        $this->sendSuccess([
            'id'       => (int)$userId,
            'username' => $username,
            'email'    => $email,
            'role'     => $groupRow->name,
        ], 'Akun pengguna baru berhasil dibuat.', [], 201);
    }

    public function users_toggle_active()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $currentUser = $this->requireAuth();
        $this->requireAdmin();

        $in     = $this->getJsonInput();
        $id     = (int)($in['id'] ?? 0);
        $active = !empty($in['active']) ? 1 : 0;

        if ($id <= 0 || !$this->db->select('id')->get_where('users', ['id' => $id])->row()) {
            $this->sendError(404, 'NOT_FOUND', 'Akun pengguna tidak ditemukan.');
        }
        if ($id === (int)$currentUser->id && $active === 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $this->db->where('id', $id)->update('users', ['active' => $active]);
        $this->sendSuccess(['id' => $id, 'active' => $active], $active ? 'Akun pengguna diaktifkan.' : 'Akun pengguna dinonaktifkan.');
    }

    public function users_reset_password()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        $this->requireAdmin();

        $in          = $this->getJsonInput();
        $id          = (int)($in['id'] ?? 0);
        $newPassword = (string)($in['new_password'] ?? '');

        if ($id <= 0 || !$this->db->select('id')->get_where('users', ['id' => $id])->row()) {
            $this->sendError(404, 'NOT_FOUND', 'Akun pengguna tidak ditemukan.');
        }
        if (strlen($newPassword) < 6) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Password baru minimal 6 karakter.', [
                'new_password' => ['Password baru minimal 6 karakter.'],
            ]);
        }

        $ok = $this->ion_auth->update($id, ['password' => $newPassword]);
        if (!$ok) {
            $this->sendError(500, 'UPDATE_FAILED', 'Gagal memperbarui password pengguna.');
        }
        $this->sendSuccess(['id' => $id], 'Password pengguna berhasil direset.');
    }

    public function users_delete()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $currentUser = $this->requireAuth();
        $this->requireAdmin();

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);

        if ($id <= 0 || !$this->db->select('id')->get_where('users', ['id' => $id])->row()) {
            $this->sendError(404, 'NOT_FOUND', 'Akun pengguna tidak ditemukan.');
        }
        if ($id === (int)$currentUser->id) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif.');
        }

        $this->ion_auth->delete_user($id);
        $this->sendSuccess(['id' => $id], 'Akun pengguna berhasil dihapus.');
    }

    // ------------------------------------------------------------------
    // WAVE 2D: KESISWAAN (/api/v1/kesiswaan/*) — WAKIL KEPALA KESISWAAN
    // ------------------------------------------------------------------
    protected function canManageKesiswaan(): bool
    {
        return $this->ion_auth->is_admin() || $this->ion_auth->in_group('kesiswaan') || $this->ion_auth->in_group('guru');
    }

    public function kesiswaan_overview()
    {
        if ($this->input->method() !== 'get') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus GET.');
        }
        $this->requireAuth();
        $this->requireSarprasHumasAccess();
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $p     = $this->periode();
        $idTp  = (int)$p['id_tp'];
        $idSmt = (int)$p['id_smt'];

        $osimPengurus = $this->kesiswaan->getOsimList($idTp, 'pengurus');
        $osimKegiatan = $this->kesiswaan->getOsimList($idTp, 'kegiatan');
        $siswaOptions = $this->db->select('id_siswa, nama, nis')->order_by('nama', 'ASC')->limit(200)->get('master_siswa')->result();

        $this->sendSuccess([
            'period'        => $p,
            'stats'         => $this->kesiswaan->getGlobalKesiswaanStats($idTp, $idSmt),
            'proker_stats'  => $this->kesiswaan->getProkerStats($idTp),
            'prestasi_list' => $this->kesiswaan->getPrestasiList($idTp),
            'osim_list'     => array_merge($osimPengurus, $osimKegiatan),
            'layanan_list'  => $this->kesiswaan->getLayananList($idTp),
            'proker_list'   => $this->kesiswaan->getProkerList($idTp),
            'siswa_options' => $siswaOptions,
            'can_manage'    => $this->canManageKesiswaan(),
        ], 'Data Kesiswaan berhasil dimuat.');
    }

    public function kesiswaan_save_prestasi()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageKesiswaan()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola prestasi kesiswaan ditolak.');
        }
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $in        = $this->getJsonInput();
        $idSiswa   = (int)($in['id_siswa'] ?? 0);
        $namaLomba = trim((string)($in['nama_lomba'] ?? ''));

        $errors = [];
        if ($idSiswa <= 0 || $this->db->where('id_siswa', $idSiswa)->count_all_results('master_siswa') === 0) {
            $errors['id_siswa'] = ['Siswa peserta wajib dipilih.'];
        }
        if (mb_strlen($namaLomba) < 3) {
            $errors['nama_lomba'] = ['Nama lomba/kompetisi minimal 3 karakter.'];
        }
        if ($errors) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Data prestasi tidak valid.', $errors);
        }

        $p       = $this->periode();
        $savedId = $this->kesiswaan->savePrestasi(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('kesiswaan_prestasi', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Data talenta & prestasi siswa berhasil disimpan.', [], 201);
    }

    public function kesiswaan_delete_prestasi()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageKesiswaan()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses hapus prestasi ditolak.');
        }
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $in = $this->getJsonInput();
        $id = (int)($in['id'] ?? 0);
        if ($id <= 0 || !$this->db->get_where('kesiswaan_prestasi', ['id' => $id])->row()) {
            $this->sendError(404, 'NOT_FOUND', 'Data prestasi tidak ditemukan.');
        }

        $this->kesiswaan->deletePrestasi($id);
        $this->sendSuccess(['id' => $id], 'Data prestasi siswa berhasil dihapus.');
    }

    public function kesiswaan_save_osim()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageKesiswaan()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola OSIM ditolak.');
        }
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $in           = $this->getJsonInput();
        $namaKegiatan = trim((string)($in['nama_kegiatan'] ?? ''));
        $jabatan      = trim((string)($in['jabatan_sekbid'] ?? ''));
        if (mb_strlen($namaKegiatan) < 2 && mb_strlen($jabatan) < 2) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Jabatan atau nama kegiatan OSIM wajib diisi.', [
                'nama_kegiatan' => ['Isi jabatan sekbid atau nama kegiatan OSIM.'],
            ]);
        }

        $p       = $this->periode();
        $savedId = $this->kesiswaan->saveOsim(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('kesiswaan_osim', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Data OSIM / kegiatan kesiswaan berhasil disimpan.', [], 201);
    }

    public function kesiswaan_save_layanan()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageKesiswaan()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses layanan kesiswaan ditolak.');
        }
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $in      = $this->getJsonInput();
        $idSiswa = (int)($in['id_siswa'] ?? 0);
        $judul   = trim((string)($in['judul_keterangan'] ?? ''));
        if ($idSiswa <= 0 || mb_strlen($judul) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Siswa dan judul keterangan layanan wajib diisi.');
        }

        $p       = $this->periode();
        $savedId = $this->kesiswaan->saveLayanan(array_merge($in, ['id_tp' => (int)$p['id_tp']]));
        $row     = $this->db->get_where('kesiswaan_layanan', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Data layanan kesiswaan (PIP/Beasiswa/UKS/Mutasi) berhasil disimpan.', [], 201);
    }

    public function kesiswaan_save_proker()
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Metode harus POST.');
        }
        $this->requireAuth();
        if (!$this->canManageKesiswaan()) {
            $this->sendError(403, 'FORBIDDEN', 'Akses kelola program kerja kesiswaan ditolak.');
        }
        $this->load->model('Kesiswaan_model', 'kesiswaan');

        $in          = $this->getJsonInput();
        $namaProgram = trim((string)($in['nama_program'] ?? ''));
        if (mb_strlen($namaProgram) < 3) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Nama program kerja minimal 3 karakter.');
        }

        $p       = $this->periode();
        $savedId = $this->kesiswaan->saveProker(array_merge($in, [
            'id_tp'  => (int)$p['id_tp'],
            'id_smt' => (int)$p['id_smt'],
        ]));
        $row = $this->db->get_where('kesiswaan_proker', ['id' => $savedId])->row();
        $this->sendSuccess($row, 'Program kerja kesiswaan berhasil disimpan.', [], 201);
    }
}
