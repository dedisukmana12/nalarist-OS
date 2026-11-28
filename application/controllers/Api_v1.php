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

        $this->sendSuccess([
            'user' => [
                'id'       => (int)$user->id,
                'username' => $user->username ?? '',
                'nama'     => $profile['nama'],
                'role'     => $role,
                'jabatan'  => $jabatan,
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
}
