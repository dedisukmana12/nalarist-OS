<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Portal_exception.php';
require_once __DIR__ . '/../libraries/Orangtua_portal_service.php';

/** Modular parent portal. Every child-scoped operation is authorized through parent_siswa. */
class Api_v1_orangtua extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;
    protected $parentPortalLoaded = false;

    public function __construct()
    {
        parent::__construct();
        $this->load->library('Api_v1_policy', null, 'api_policy');
    }

    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }

    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try { $this->sendSuccess($callback(), $message, [], $code); }
        catch (Portal_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Keuangan_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_orangtua: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan portal orang tua gagal diproses.'); }
    }

    protected function context(): array
    {
        $user = $this->requireAuth();
        $this->requirePermission('orangtua', 'view');
        if (!$this->parentPortalLoaded) {
            $this->load->library('Orangtua_portal_service', null, 'parent_portal');
            $this->parentPortalLoaded = true;
        }
        $in = $this->getJsonInput();
        $requested = (int)($this->input->get('child') ?: $this->input->post('child') ?: ($in['child'] ?? 0));
        return $this->parent_portal->context($user, $requested);
    }

    public function legacyBlocked()
    {
        $this->sendError(410, 'LEGACY_ENDPOINT_DISABLED', 'Endpoint orang tua lama telah dinonaktifkan. Gunakan Portal Orang Tua modern.');
    }

    public function children()
    {
        $this->respond(function () {
            $ctx = $this->context();
            return ['items' => array_map([$this->parent_portal, 'childProjection'], $ctx['children'])];
        });
    }

    public function dashboard()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->overview($ctx); }, 'Beranda orang tua berhasil dimuat.');
    }

    public function attendance()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->attendance($ctx); });
    }

    public function leave()
    {
        $this->requirePost();
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->submitLeave($ctx, $this->getJsonInput()); }, 'Pengajuan izin/sakit berhasil dikirim.', 201);
    }

    public function academic()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->academic($ctx); });
    }

    public function exams()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->exams($ctx); });
    }

    public function finance()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->finance($ctx); });
    }

    public function payment()
    {
        $this->requirePost();
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->submitPayment($ctx, $this->getJsonInput()); }, 'Bukti pembayaran diterima dan menunggu verifikasi bendahara.', 201);
    }

    public function byogCheckout()
    {
        $this->requirePost();
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->byogCheckout($ctx, $this->getJsonInput()); }, 'Checkout pembayaran instan dibuat.', 201);
    }

    public function receipt()
    {
        $this->respond(function () {
            $id = (int)$this->input->get('id');
            if ($id <= 0) throw new Portal_exception('ID transaksi tidak valid.');
            $ctx = $this->context();
            return $this->parent_portal->receipt($ctx, $id);
        });
    }

    public function discipline()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->discipline($ctx); });
    }

    public function announcements()
    {
        $this->respond(function () { $this->context(); return $this->parent_portal->announcements(30); });
    }

    public function services()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->services($ctx); });
    }

    public function aiSend()
    {
        $this->requirePost();
        $this->respond(function () {
            $in = $this->getJsonInput();
            $ctx = $this->context();
            return $this->parent_portal->aiSend($ctx, (string)($in['message'] ?? ''));
        }, 'Pesan NOS Care berhasil dijawab.');
    }

    public function escalate()
    {
        $this->requirePost();
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->escalate($ctx, $this->getJsonInput()); }, 'Percakapan diteruskan ke petugas sekolah.');
    }

    public function threads()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->threads($ctx); });
    }

    public function thread()
    {
        $this->respond(function () { $ctx = $this->context(); return $this->parent_portal->threadMessages($ctx, (int)$this->input->get('id')); });
    }

    public function reply()
    {
        $this->requirePost();
        $this->respond(function () {
            $in = $this->getJsonInput();
            $ctx = $this->context();
            return $this->parent_portal->reply($ctx, (int)($in['thread_id'] ?? 0), (string)($in['message'] ?? ''));
        }, 'Pesan terkirim ke sekolah.');
    }

    public function blastRead()
    {
        $this->requirePost();
        $this->respond(function () {
            $in = $this->getJsonInput();
            $ctx = $this->context();
            $this->parent_portal->markBlastRead($ctx, (int)($in['blast_id'] ?? 0));
            return ['read' => true];
        }, 'Pengumuman ditandai sudah dibaca.');
    }
}
