<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Public_exception.php';
require_once __DIR__ . '/../libraries/Public_service.php';
require_once __DIR__ . '/../libraries/Keuangan_byog_service.php';

/** Unauthenticated tenant public API. CSRF remains enforced by CI3 for every write. */
class Api_v1_public extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('Public_service', null, 'public_service');
        $this->load->library('Keuangan_byog_service', null, 'keu_byog');
    }

    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }

    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try {
            $this->sendSuccess($callback(), $message, [], $code);
        } catch (Public_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_public: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan publik gagal diproses.');
        }
    }

    public function legacyBlocked()
    {
        $this->sendError(410, 'LEGACY_ENDPOINT_DISABLED', 'Endpoint publik lama telah dinonaktifkan. Gunakan portal publik modern.');
    }

    public function portal()
    {
        $this->respond(function () { return $this->public_service->portalOverview(); }, 'Portal sekolah.');
    }

    public function portalPost($slug = '')
    {
        $this->respond(function () use ($slug) { return $this->public_service->portalPost((string)$slug); }, 'Artikel portal.');
    }

    public function sitemap()
    {
        try {
            $xml = $this->public_service->sitemap();
            $this->output->set_status_header(200)->set_content_type('application/xml', 'utf-8')
                ->set_header('Cache-Control: public, max-age=3600')->set_output($xml)->_display();
            exit;
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_public sitemap: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Sitemap gagal dibuat.');
        }
    }

    public function ppdbOverview()
    {
        $this->requireFeature('akademik', 'PPDB Online');
        $this->respond(function () { return $this->public_service->ppdbOverview(); }, 'Informasi PPDB.');
    }

    public function ppdbRegister()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'PPDB Online');
        $this->respond(function () { return $this->public_service->ppdbRegister($this->getJsonInput()); }, 'Pendaftaran PPDB berhasil.', 201);
    }

    public function ppdbLogin()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'PPDB Online');
        $this->respond(function () { return $this->public_service->ppdbLogin($this->getJsonInput()); }, 'Login calon siswa berhasil.');
    }

    public function ppdbStatus()
    {
        $this->requireFeature('akademik', 'PPDB Online');
        $this->respond(function () { return $this->public_service->ppdbStatus(); }, 'Status calon siswa.');
    }

    public function ppdbUploadDocument()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'PPDB Online');
        $this->respond(function () { return $this->public_service->ppdbUploadDocument($this->getJsonInput()); }, 'Berkas PPDB berhasil diunggah.', 201);
    }

    public function ppdbUploadPayment()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'PPDB Online');
        $this->respond(function () { return $this->public_service->ppdbUploadPayment($this->getJsonInput()); }, 'Bukti pembayaran berhasil diunggah.', 201);
    }

    /**
     * GET /api/v1/public/ppdb/file?type=berkas|bukti&id=...
     * Streams guarded or legacy PPDB files only to owning applicant (`ppdb_public_auth`)
     * or authorized staff (`ppdb.document.verify` / `ppdb.payment.verify` / `kesiswaan.view`).
     */
    public function ppdbFile()
    {
        $this->requireFeature('akademik', 'PPDB Online');
        $type = strtolower(trim((string)$this->input->get('type', true)));
        $id = (int)$this->input->get('id');
        if (!in_array($type, ['berkas', 'bukti'], true) || $id <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'Parameter tipe atau ID berkas PPDB tidak valid.');
        }

        $pesertaId = 0;
        $gelombangId = null;
        $relativePath = '';
        $downloadName = '';

        if ($type === 'berkas') {
            $berkas = $this->db->get_where('ppdb_berkas', ['id' => $id])->row();
            if (!$berkas || empty($berkas->path_file)) {
                $this->sendError(404, 'NOT_FOUND', 'Berkas PPDB tidak ditemukan.');
            }
            $pesertaId = (int)$berkas->peserta_id;
            $relativePath = (string)$berkas->path_file;
            $downloadName = (string)($berkas->nama_file ?? '');
            $peserta = $this->db->select('id, gelombang_id')->get_where('ppdb_peserta', ['id' => $pesertaId])->row();
            $gelombangId = $peserta ? (int)$peserta->gelombang_id : null;
        } else {
            $peserta = $this->db->select('id, gelombang_id, bukti_bayar')->get_where('ppdb_peserta', ['id' => $id])->row();
            if (!$peserta || empty($peserta->bukti_bayar)) {
                $this->sendError(404, 'NOT_FOUND', 'Bukti pembayaran PPDB tidak ditemukan.');
            }
            $pesertaId = (int)$peserta->id;
            $gelombangId = (int)$peserta->gelombang_id;
            $relativePath = (string)$peserta->bukti_bayar;
        }

        $authorized = false;
        $ppdbAuth = $this->session->userdata('ppdb_public_auth');
        $ppdbAuthId = is_array($ppdbAuth) ? (int)($ppdbAuth['id'] ?? 0) : 0;
        if ($ppdbAuthId > 0 && $ppdbAuthId === $pesertaId) {
            $authorized = true;
        }

        $staffLoggedIn = isset($this->ion_auth) && $this->ion_auth->logged_in();
        if (!$authorized && $staffLoggedIn) {
            $user = $this->ion_auth->user()->row();
            if ($user && (int)($user->active ?? 0) === 1) {
                if (!$this->isSessionPasswordFresh((int)$user->id, $user)) {
                    $this->load->library('Auth_service', null, 'auth_service');
                    $this->auth_service->logoutAudit((int)$user->id);
                    $this->ion_auth->logout();
                    $this->sendError(401, 'UNAUTHENTICATED', 'Sesi tidak lagi berlaku karena kata sandi telah diubah. Silakan masuk kembali.');
                }
                $this->load->model('Periode_akademik_model', 'periode_akademik');
                $this->load->library('Api_v1_policy', null, 'api_policy');
                $this->load->library('Ppdb_authorization', null, 'ppdb_auth');
                $periode = $this->periode_akademik->getPeriodeAktif();
                $idTp = (int)($periode['id_tp'] ?? 0);
                $reqPerm = $type === 'berkas' ? 'ppdb.document.verify' : 'ppdb.payment.verify';
                if (
                    $this->ppdb_auth->can($user, $reqPerm, $idTp, $gelombangId)
                    || $this->api_policy->can('kesiswaan', 'view', $user)
                ) {
                    $authorized = true;
                }
            }
        }

        if (!$authorized) {
            if ($ppdbAuthId <= 0 && !$staffLoggedIn) {
                $this->sendError(401, 'UNAUTHENTICATED', 'Silakan masuk untuk mengakses berkas PPDB.');
            }
            $this->sendError(403, 'FORBIDDEN', 'Anda tidak memiliki izin untuk mengakses berkas PPDB ini.');
        }

        try {
            $this->load->library('Public_security', null, 'public_security');
            $absolutePath = $this->public_security->resolvePpdbPath($relativePath);
            $mime = $this->public_security->detectMimeType($absolutePath);
            $safeInlineMimes = ['application/pdf', 'image/jpeg', 'image/png'];
            $isSafeInline = in_array($mime, $safeInlineMimes, true);
            $contentType = $isSafeInline ? $mime : 'application/octet-stream';
            $disposition = $isSafeInline ? 'inline' : 'attachment';

            $rawName = $downloadName !== '' ? $downloadName : $this->public_security->displayFilename($absolutePath);
            $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename($rawName)) ?: 'berkas';

            $this->output
                ->set_status_header(200)
                ->set_content_type($contentType)
                ->set_header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"')
                ->set_header('X-Content-Type-Options: nosniff')
                ->set_header('Cache-Control: private, no-store')
                ->set_output($this->public_security->readGuardedFile($absolutePath))
                ->_display();
            exit;
        } catch (Public_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_public ppdbFile: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Berkas PPDB gagal dimuat.');
        }
    }

    public function ppdbLogout()
    {
        $this->requirePost();
        $this->respond(function () { return $this->public_service->ppdbLogout(); }, 'Logout calon siswa.');
    }

    public function ppdbReferralLogin()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'PPDB Online');
        $this->respond(function () { return $this->public_service->ppdbReferralLogin($this->getJsonInput()); }, 'Login portal affiliate PPDB berhasil.');
    }

    public function ppdbReferralDashboard()
    {
        $this->requireFeature('akademik', 'PPDB Online');
        $this->respond(function () { return $this->public_service->ppdbReferralDashboard(); }, 'Dashboard affiliate PPDB.');
    }

    public function ppdbReferralLogout()
    {
        $this->requirePost();
        $this->respond(function () { return $this->public_service->ppdbReferralLogout(); }, 'Logout portal affiliate PPDB.');
    }

    public function alumniOverview()
    {
        $this->requireFeature('akademik', 'Portal Alumni');
        $search = trim((string)$this->input->get('q', true));
        $year = trim((string)$this->input->get('tahun', true));
        $this->respond(function () use ($search, $year) { return $this->public_service->alumniOverview($search, $year); }, 'Portal alumni.');
    }

    public function verifySkl($token = '')
    {
        $tok = trim((string)($token ?: $this->input->get('token', true)));
        if ($tok === '') $this->sendError(422, 'VALIDATION_ERROR', 'Token verifikasi SKL wajib diisi.');
        if (!$this->db->table_exists('kurikulum_skl_kelulusan')) {
            $this->sendError(404, 'NOT_FOUND', 'Data SKL tidak ditemukan.');
        }
        $row = $this->db->select('k.*, s.nama AS nama_siswa, s.nis, s.nisn')
            ->from('kurikulum_skl_kelulusan k')
            ->join('master_siswa s', 's.id_siswa = k.id_siswa', 'inner')
            ->where('k.verify_token', $tok)->get()->row();
        if (!$row) $this->sendError(404, 'NOT_FOUND', 'SKL tidak ditemukan atau kode QR tidak valid.');
        $expectedHash = hash('sha256', implode('|', [(int)$row->id_tp, (int)$row->id_siswa, $row->nomor_skl, number_format((float)$row->nilai_rata_ijazah, 2, '.', ''), $row->status_lulus, $row->verify_token]));
        $integrityOk = hash_equals((string)$row->transcript_hash, $expectedHash);
        $setting = $this->db->order_by('id_setting')->limit(1)->get('setting')->row();
        $this->sendSuccess([
            'valid' => $integrityOk,
            'integrity_verified' => $integrityOk,
            'sekolah' => $setting->sekolah ?? '',
            'nomor_skl' => $row->nomor_skl,
            'nomor_ijazah' => $row->nomor_ijazah,
            'nama_siswa' => $row->nama_siswa,
            'nisn' => $row->nisn,
            'status_lulus' => $row->status_lulus,
            'nilai_rata_ijazah' => (float)$row->nilai_rata_ijazah,
            'tanggal_lulus' => $row->tanggal_lulus,
            'locked_at' => $row->locked_at,
        ], $integrityOk ? 'Dokumen SKL asli dan terverifikasi secara kriptografis.' : 'Peringatan: integritas hash transkrip tidak cocok.');
    }

    public function alumniRequestOtp()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'Portal Alumni');
        $this->respond(function () { return $this->public_service->alumniRequestOtp($this->getJsonInput()); }, 'OTP alumni dibuat.');
    }

    public function alumniVerifyOtp()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'Portal Alumni');
        $this->respond(function () { return $this->public_service->alumniVerifyOtp($this->getJsonInput()); }, 'OTP alumni terverifikasi.');
    }

    public function alumniLogout()
    {
        $this->requirePost();
        $this->respond(function () { return $this->public_service->alumniLogout(); }, 'Logout alumni.');
    }

    public function alumniRsvp()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'Portal Alumni');
        $this->respond(function () { return $this->public_service->alumniRsvp($this->getJsonInput()); }, 'RSVP reuni berhasil.', 201);
    }

    public function alumniCreatePost()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'Portal Alumni');
        $this->respond(function () { return $this->public_service->alumniCreatePost($this->getJsonInput()); }, 'Postingan alumni diterima.', 201);
    }

    public function alumniCreateComment()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'Portal Alumni');
        $this->respond(function () { return $this->public_service->alumniCreateComment($this->getJsonInput()); }, 'Komentar alumni diterima.', 201);
    }

    public function alumniLikePost()
    {
        $this->requirePost();
        $this->requireFeature('akademik', 'Portal Alumni');
        $this->respond(function () { return $this->public_service->alumniLikePost($this->getJsonInput()); }, 'Suka postingan.');
    }

    public function suratVerification($token = '')
    {
        $this->respond(function () use ($token) { return $this->public_service->verifySurat((string)$token); }, 'Verifikasi surat.');
    }

    /**
     * GET /api/v1/public/branding
     * No authentication required (public endpoint for APK bootstrapping).
     * Returns tenant branding data with Android-specific fields from DB,
     * falling back gracefully if Android branding columns don't exist yet.
     */
    public function brandingV1()
    {
        try {
            $setting = $this->db->order_by('id_setting')->limit(1)->get('setting')->row();
            if (!$setting) {
                $this->sendError(503, 'SETTING_NOT_FOUND', 'Data pengaturan sekolah tidak tersedia.');
            }

            // Determine academic period
            $this->load->model('Periode_akademik_model', 'periode_akademik');
            $periode   = $this->periode_akademik->getPeriodeAktif();
            $tahunAjaran = '';
            $semester    = '';
            if (is_array($periode)) {
                $tahunAjaran = (string)($periode['tahun_ajaran'] ?? '');
                $semester    = (string)($periode['semester'] ?? '');
            }

            // Android branding columns with graceful fallback if migration has not run yet
            $warnaPrimer        = '#0F5132';
            $warnaAksen         = '#059669';
            $androidAppName     = null;
            $androidBuildEnabled = 0;

            try {
                $cols = $this->db->query("SHOW COLUMNS FROM `setting` LIKE 'warna_primer'")->row();
                if ($cols) {
                    $warnaPrimer        = !empty($setting->warna_primer)        ? (string)$setting->warna_primer        : $warnaPrimer;
                    $warnaAksen         = !empty($setting->warna_aksen)         ? (string)$setting->warna_aksen         : $warnaAksen;
                    $androidAppName     = isset($setting->android_app_name)     ? ($setting->android_app_name ?: null)  : null;
                    $androidBuildEnabled = isset($setting->android_build_enabled) ? (int)$setting->android_build_enabled : 0;
                }
            } catch (Throwable $e) {
                // Columns not yet migrated — use defaults already set above
                log_message('debug', 'brandingV1: Android branding columns not yet migrated, using defaults.');
            }

            // Build logo URL
            $baseUrl = defined('NOS_PLATFORM_URL') ? rtrim((string)NOS_PLATFORM_URL, '/') : '';
            $logoUrl = '';
            if (!empty($setting->logo_kiri)) {
                $raw = (string)$setting->logo_kiri;
                // If it's already a full URL or base64, use as-is; otherwise prefix base URL
                if (strncmp($raw, 'http', 4) === 0 || strncmp($raw, 'data:', 5) === 0) {
                    $logoUrl = $raw;
                } else {
                    $logoUrl = $baseUrl . '/' . ltrim($raw, '/');
                }
            }

            $this->sendSuccess([
                'nama_sekolah'           => (string)($setting->sekolah ?? ''),
                'nama_aplikasi'          => (string)($setting->nama_aplikasi ?? ''),
                'kode_sekolah'           => (string)($setting->kode_sekolah ?? ''),
                'npsn'                   => (string)($setting->npsn ?? ''),
                'jenjang'                => (int)($setting->jenjang ?? 0),
                'logo_url'               => $logoUrl,
                'warna_primer'           => $warnaPrimer,
                'warna_aksen'            => $warnaAksen,
                'android_app_name'       => $androidAppName,
                'android_build_enabled'  => $androidBuildEnabled,
                'tahun_ajaran'           => $tahunAjaran,
                'semester'               => $semester,
                'server_time'            => date('c'),
            ], 'Branding sekolah.');
        } catch (Throwable $e) {
            log_message('error', 'brandingV1: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Data branding gagal dimuat.');
        }
    }

    public function paymentWebhook($provider = '')
    {
        $this->requirePost();
        $in=$this->getJsonInput();
        $headers=[];
        foreach(['X-Signature','X-Callback-Signature','X-Midtrans-Signature'] as $name){
            $value=$this->input->get_request_header($name,true);
            if($value!=='')$headers['HTTP_'.strtoupper(str_replace('-','_',$name))]=$value;
        }
        try{
            $this->sendSuccess($this->keu_byog->webhook(strtolower(trim((string)$provider)), $in, $headers),'Webhook pembayaran diproses.');
        }catch(Keuangan_exception $e){
            $this->sendError($e->httpStatus(),$e->errorCode(),$e->getMessage());
        }catch(Throwable $e){
            log_message('error','BYOG webhook: '.$e->getMessage());
            $this->sendError(500,'SETTLEMENT_FAILED','Settlement pembayaran gagal diproses.');
        }
    }

    // =========================================================================
    // WF-06: Android Build Callback (server-to-server, no session required)
    // =========================================================================

    /**
     * POST /api/v1/public/android/build-callback
     * Called by GitHub Actions CI after a build completes.
     * Verifies HMAC-SHA256 of raw request body via X-NOS-Build-Secret header.
     * No session or CSRF required (excluded in config.php csrf_exclude_uris).
     */
    public function androidBuildCallback(): void
    {
        $this->requirePost();

        // Read raw body for HMAC verification
        $rawBody = file_get_contents('php://input');
        $rawBody = ($rawBody !== false) ? $rawBody : '';

        $callbackSecret = (string)getenv('NOS_CALLBACK_SECRET');
        $headerSig      = (string)$this->input->get_request_header('X-NOS-Build-Secret', true);

        // Fail-closed: if secret is missing or header absent, reject immediately
        if ($callbackSecret === '' || $headerSig === '') {
            $this->sendError(401, 'UNAUTHENTICATED', 'Build callback tidak terotorisasi.');
            return;
        }

        $expected = hash_hmac('sha256', $rawBody, $callbackSecret);
        if (!hash_equals($expected, $headerSig)) {
            $this->sendError(401, 'INVALID_SIGNATURE', 'Tanda tangan build callback tidak valid.');
            return;
        }

        $in = json_decode($rawBody, true);
        if (!is_array($in)) {
            $this->sendError(400, 'INVALID_PAYLOAD', 'Payload JSON tidak valid.');
            return;
        }

        $tenantCode   = trim((string)($in['tenant_code']   ?? ''));
        $versionName  = trim((string)($in['version_name']  ?? ''));
        $status       = trim((string)($in['status']        ?? ''));
        $apkUrls      = is_array($in['apk_urls'] ?? null) ? $in['apk_urls'] : [];
        $errorMessage = isset($in['error_message']) ? (string)$in['error_message'] : null;

        // Extract SHA-256 checksums (optional fields)
        $sha256Siswa    = isset($in['apk_sha256_siswa'])    ? trim((string)$in['apk_sha256_siswa'])    : null;
        $sha256Guru     = isset($in['apk_sha256_guru'])     ? trim((string)$in['apk_sha256_guru'])     : null;
        $sha256Orangtua = isset($in['apk_sha256_orangtua']) ? trim((string)$in['apk_sha256_orangtua']) : null;

        if (!in_array($status, ['ready', 'failed'], true)) {
            $this->sendError(400, 'INVALID_STATUS', "Status tidak valid: '{$status}'. Harus 'ready' atau 'failed'.");
            return;
        }
        if ($tenantCode === '') {
            $this->sendError(400, 'MISSING_TENANT_CODE', 'Field tenant_code wajib diisi.');
            return;
        }

        try {
            require_once APPPATH . 'libraries/Saas_backoffice_service.php';
            $saasBackoffice = new Saas_backoffice_service();
            $masterDb = $saasBackoffice->getMasterDb();

            // Build the update payload
            $updateData = [
                'android_build_status'       => $status,
                'android_build_completed_at' => date('Y-m-d H:i:s'),
            ];

            if ($status === 'ready') {
                if (!empty($apkUrls['siswa']))    $updateData['android_apk_url_siswa']    = (string)$apkUrls['siswa'];
                if (!empty($apkUrls['guru']))     $updateData['android_apk_url_guru']     = (string)$apkUrls['guru'];
                if (!empty($apkUrls['orangtua'])) $updateData['android_apk_url_orangtua'] = (string)$apkUrls['orangtua'];
            } elseif ($status === 'failed' && $errorMessage !== null) {
                $updateData['android_build_error'] = mb_substr($errorMessage, 0, 65535);
            }

            // Store SHA-256 checksums when provided; validate format (64 lowercase hex chars)
            foreach (['siswa' => $sha256Siswa, 'guru' => $sha256Guru, 'orangtua' => $sha256Orangtua] as $role => $sha256) {
                if ($sha256 !== null) {
                    if (!preg_match('/^[0-9a-f]{64}$/', $sha256)) {
                        $this->sendError(400, 'INVALID_SHA256', "SHA-256 tidak valid untuk role {$role}: harus 64 karakter hex lowercase.");
                        return;
                    }
                    $updateData["apk_sha256_{$role}"] = $sha256;
                }
            }

            $masterDb->where('kode_tenant', $tenantCode)->update('saas_tenants', $updateData);

            // Audit log via Audit_logger (master-scoped is not applicable here — use Saas_backoffice audit)
            $event = ($status === 'ready') ? 'android.build_completed' : 'android.build_failed';
            $saasBackoffice->audit(
                null,
                $event,
                'tenant',
                $tenantCode,
                "Build APK Android {$status} untuk tenant {$tenantCode}",
                ['version_name' => $versionName, 'status' => $status]
            );

            $this->sendSuccess(['status' => true], 'Build callback diproses.');
        } catch (Throwable $e) {
            log_message('error', 'androidBuildCallback: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Build callback gagal diproses.');
        }
    }
}
