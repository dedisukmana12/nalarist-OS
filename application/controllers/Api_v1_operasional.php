<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Operasional_exception.php';
require_once __DIR__ . '/../libraries/Operasional_authorization.php';
require_once __DIR__ . '/../libraries/Operasional_surat_service.php';
require_once __DIR__ . '/../libraries/Operasional_diagnostik_service.php';
require_once __DIR__ . '/../libraries/Operasional_tahfidz_service.php';
require_once __DIR__ . '/../libraries/Operasional_layanan_service.php';
require_once __DIR__ . '/../libraries/Operasional_akreditasi_service.php';

/** Modular school operations API. */
class Api_v1_operasional extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Operasional_authorization', null, 'operasional_auth');
        $this->load->library('Operasional_surat_service', null, 'op_surat');
        $this->load->library('Operasional_diagnostik_service', null, 'op_diagnostik');
        $this->load->library('Operasional_tahfidz_service', null, 'op_tahfidz');
        $this->load->library('Operasional_layanan_service', null, 'op_layanan');
        $this->load->library('Operasional_akreditasi_service', null, 'op_akreditasi');
        if (function_exists('saas_require_feature') && saas_has_feature('akademik')) saas_require_feature('akademik', 'Operasional Sekolah');
        $this->requireFeature('akademik', 'Operasional Sekolah');
    }

    protected function requirePost(): void { if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.'); }
    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try { $this->sendSuccess($callback(), $message, [], $code); }
        catch (Operasional_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_operasional: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan operasional gagal diproses.'); }
    }
    protected function id($value, string $label): int { $id = (int)$value; if ($id <= 0) throw new Operasional_exception('ID ' . strtolower($label) . ' tidak valid.'); return $id; }

    public function overview()
    {
        $user = $this->requireAuth();
        $this->requirePermission('operasional', 'view');
        $this->respond(function () use ($user) {
            $permissions = ['view' => $this->api_policy->can('operasional', 'view', $user), 'manage' => $this->api_policy->can('operasional', 'manage', $user)];
            foreach (['surat_view', 'surat_manage', 'diagnostik', 'tahfidz', 'uks_manage', 'kantin_manage', 'akreditasi'] as $ability) $permissions[$ability] = $this->api_policy->can('operasional', $ability, $user);
            return ['permissions' => $permissions];
        });
    }

    public function suratOverview()
    {
        $user = $this->requireAuth();
        $this->respond(function () use ($user) { return $this->op_surat->overview($user, (string)$this->input->get('jenis', true), (int)$this->input->get('tahun'), (string)$this->input->get('q', true)); });
    }
    public function nextNomor()
    {
        $user = $this->requireAuth();
        $this->respond(function () use ($user) { return $this->op_surat->nextNomor($user, (string)$this->input->get('kode', true) ?: '421', (int)$this->input->get('tahun')); });
    }
    public function saveSurat()
    {
        $user = $this->requireAuth(); $this->requirePost();
        try {
            $result = $this->op_surat->saveSurat($user, $this->getJsonInput());
            $this->sendSuccess($result, 'Surat disimpan.', [], !empty($result['created']) ? 201 : 200);
        } catch (Operasional_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_operasional saveSurat: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Surat gagal disimpan.');
        }
    }
    public function deleteSurat()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_surat->deleteSurat($user, $this->id($this->getJsonInput()['id'] ?? 0, 'surat')); }, 'Surat dihapus.');
    }
    public function saveDisposisi()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_surat->saveDisposisi($user, $this->getJsonInput()); }, 'Disposisi diterbitkan.', 201);
    }
    public function updateDisposisi()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_surat->updateDisposisi($user, $this->getJsonInput()); }, 'Disposisi diperbarui.');
    }
    public function verifySurat($token = '')
    {
        $this->respond(function () use ($token) { return $this->op_surat->verify((string)$token); }, 'Verifikasi surat.');
    }

    public function diagnostikOverview()
    {
        $user = $this->requireAuth();
        $this->respond(function () use ($user) { return $this->op_diagnostik->overview($user, (int)$this->input->get('id_kelas')); });
    }
    public function saveDiagnostik()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_diagnostik->saveDiagnostik($user, $this->getJsonInput()); }, 'Diagnostik disimpan.');
    }
    public function saveProgram()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_diagnostik->saveProgram($user, $this->getJsonInput()); }, 'Program disimpan.', 201);
    }
    public function updateHasil()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_diagnostik->updateHasil($user, $this->getJsonInput()); }, 'Hasil program diperbarui.');
    }
    public function deleteProgram()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_diagnostik->deleteProgram($user, $this->id($this->getJsonInput()['id'] ?? 0, 'program')); }, 'Program dihapus.');
    }
    public function pullRemedial()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_diagnostik->pullRemedial($user, (float)($this->getJsonInput()['kktp'] ?? 75)); }, 'Deteksi remedial selesai.');
    }

    public function tahfidzOverview()
    {
        $user = $this->requireAuth();
        $this->respond(function () use ($user) { return $this->op_tahfidz->overview($user, (int)$this->input->get('id_kelas'), (string)$this->input->get('tanggal', true)); });
    }
    public function saveSetoran()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_tahfidz->saveSetoran($user, $this->getJsonInput()); }, 'Setoran disimpan.', 201);
    }
    public function deleteSetoran()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_tahfidz->deleteSetoran($user, $this->id($this->getJsonInput()['id'] ?? 0, 'setoran')); }, 'Setoran dihapus.');
    }
    public function savePembiasaan()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_tahfidz->savePembiasaan($user, $this->getJsonInput()); }, 'Pembiasaan disimpan.');
    }
    public function deletePembiasaan()
    {
        $user = $this->requireAuth(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->op_tahfidz->deletePembiasaan($user, $this->id($this->getJsonInput()['id'] ?? 0, 'pembiasaan')); }, 'Pembiasaan dihapus.');
    }

    public function uksOverview()
    {
        $user = $this->requireAuth(); $this->respond(function () use ($user) { return $this->op_layanan->uksOverview($user); });
    }
    public function saveRekam()
    {
        $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->op_layanan->saveRekam($user, $this->getJsonInput()); }, 'Rekam medis disimpan.');
    }
    public function saveKunjungan()
    {
        $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->op_layanan->saveKunjungan($user, $this->getJsonInput()); }, 'Kunjungan UKS disimpan.', 201);
    }
    public function deleteKunjungan()
    {
        $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->op_layanan->deleteKunjungan($user, $this->id($this->getJsonInput()['id'] ?? 0, 'kunjungan')); }, 'Kunjungan dihapus.');
    }

    public function kantinOverview()
    {
        $user = $this->requireAuth(); $this->respond(function () use ($user) { return $this->op_layanan->kantinOverview($user); });
    }
    public function saveProduk()
    {
        $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->op_layanan->saveProduk($user, $this->getJsonInput()); }, 'Produk disimpan.', 201);
    }
    public function deleteProduk()
    {
        $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->op_layanan->deleteProduk($user, $this->id($this->getJsonInput()['id'] ?? 0, 'produk')); }, 'Produk dinonaktifkan.');
    }
    public function topup()
    {
        $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->op_layanan->topup($user, $this->getJsonInput()); }, 'Top-up berhasil.');
    }
    public function checkout()
    {
        $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->op_layanan->checkout($user, $this->getJsonInput()); }, 'Transaksi kantin berhasil.');
    }

    public function akreditasiOverview()
    {
        $user = $this->requireAuth(); $this->respond(function () use ($user) { return $this->op_akreditasi->overview($user, (int)$this->input->get('tahun')); });
    }
    public function saveBukti()
    {
        $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->op_akreditasi->saveBukti($user, $this->getJsonInput()); }, 'Bukti akreditasi disimpan.', 201);
    }
    public function verifikasiBukti()
    {
        $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->op_akreditasi->verifikasiBukti($user, $this->getJsonInput()); }, 'Bukti diperbarui.');
    }
    public function deleteBukti()
    {
        $user = $this->requireAuth(); $this->requirePost(); $this->respond(function () use ($user) { return $this->op_akreditasi->deleteBukti($user, $this->id($this->getJsonInput()['id'] ?? 0, 'bukti')); }, 'Bukti dihapus.');
    }
}
