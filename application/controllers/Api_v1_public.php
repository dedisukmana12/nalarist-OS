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
}
