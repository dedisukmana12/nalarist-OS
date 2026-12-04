<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Keuangan_exception.php';
require_once __DIR__ . '/../libraries/Keuangan_authorization.php';
require_once __DIR__ . '/../libraries/Keuangan_files.php';
require_once __DIR__ . '/../libraries/Keuangan_institution_service.php';

/** Modular Batch 6 institution finance: RKAS, BKU and confidential GTK payroll. */
class Api_v1_keuangan_institusi extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Keuanganinstitusi_model', 'keu_institusi');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Keuangan_authorization', null, 'keu_auth');
        $this->load->library('Keuangan_files', null, 'keu_files');
        $this->load->library('Keuangan_institution_service', null, 'keu_institusi_service');
        if (function_exists('saas_require_feature') && saas_has_feature('keuangan')) saas_require_feature('keuangan', 'Keuangan Institusi');
        $this->requireFeature('keuangan', 'Keuangan Institusi');
    }

    protected function requireInstitutionView(): void { $this->requirePermission('keuangan_institusi', 'view'); }
    protected function requireInstitutionInput(): void { $this->requirePermission('keuangan_institusi', 'input'); }
    protected function requireInstitutionApproval(): void { $this->requirePermission('keuangan_institusi', 'approve'); }
    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }

    protected function respond(callable $callback, string $message = 'OK', int $code = 200): void
    {
        try {
            $this->sendSuccess($callback(), $message, [], $code);
        } catch (Keuangan_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_keuangan_institusi: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan keuangan institusi gagal diproses.');
        }
    }

    protected function positiveId($value, string $label): int
    {
        $id = (int)$value;
        if ($id <= 0) throw new Keuangan_exception('ID ' . strtolower($label) . ' tidak valid.');
        return $id;
    }

    protected function year(): int
    {
        $year = (int)($this->input->get('tahun') ?: date('Y'));
        if ($year < 2000 || $year > 2200) throw new Keuangan_exception('Tahun anggaran tidak valid.');
        return $year;
    }

    protected function month(): string
    {
        $month = trim((string)$this->input->get('bulan')) ?: date('Y-m');
        $date = DateTimeImmutable::createFromFormat('!Y-m', $month);
        if (!$date || $date->format('Y-m') !== $month) throw new Keuangan_exception('Format bulan tidak valid (YYYY-MM).');
        return $month;
    }

    public function overview()
    {
        $user = $this->requireAuth(); $this->requireInstitutionView();
        $this->respond(function () use ($user) { return $this->keu_institusi_service->overview($this->year(), $this->month(), $user); });
    }

    public function calculateTax()
    {
        $this->requireAuth(); $this->requireInstitutionView(); $this->requirePost();
        $this->respond(function () {
            $input = $this->getJsonInput();
            $nominal = (int)round((float)($input['nominal'] ?? 0));
            return $this->keu_institusi_service->calculateSpjTax($nominal, $input);
        }, 'Simulasi pajak SPJ dihitung.');
    }

    /* ---------------- RKAS ---------------- */

    public function saveRkas()
    {
        $user = $this->requireAuth(); $this->requireInstitutionInput(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->keu_institusi_service->saveRkas($this->getJsonInput(), (int)$user->id); }, 'RKAS disimpan.', 201);
    }

    public function deleteRkas()
    {
        $user = $this->requireAuth(); $this->requireInstitutionInput(); $this->requirePost();
        $this->respond(function () use ($user) {
            $this->keu_institusi_service->deleteRkas($this->positiveId($this->getJsonInput()['id'] ?? 0, 'RKAS'), (int)$user->id);
            return ['deleted' => true];
        }, 'RKAS dihapus.');
    }

    /* ---------------- BKU ---------------- */

    public function bku()
    {
        $this->requireInstitutionView();
        $this->respond(function () {
            $year = $this->year();
            $type = trim((string)$this->input->get('jenis', true));
            return ['tahun' => $year, 'items' => $this->keu_institusi->getBkuList($year, $type)];
        });
    }

    public function saveBku()
    {
        $user = $this->requireAuth(); $this->requireInstitutionInput(); $this->requirePost();
        $path = null;
        try {
            $path = $this->keu_files->upload('bukti_file', 'bku');
            $result = $this->keu_institusi_service->saveBku($this->getJsonInput(), $path, (int)$user->id, (bool)$this->ion_auth->is_admin());
            $this->sendSuccess($result, 'Transaksi BKU berhasil dicatat.', [], 201);
        } catch (Keuangan_exception $e) {
            if ($path) $this->keu_files->remove($path);
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        } catch (Throwable $e) {
            if ($path) $this->keu_files->remove($path);
            log_message('error', 'BKU upload: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Transaksi BKU gagal diproses.');
        }
    }

    public function approveBku()
    {
        $user = $this->requireAuth(); $this->requireInstitutionApproval(); $this->requirePost();
        $this->respond(function () use ($user) {
            $input = $this->getJsonInput();
            return $this->keu_institusi_service->approveBku(
                $this->positiveId($input['id'] ?? 0, 'BKU'),
                (string)($input['status'] ?? ''),
                trim((string)($input['alasan'] ?? '')),
                (int)$user->id
            );
        }, 'Status approval BKU diperbarui.');
    }

    public function deleteBku()
    {
        $user = $this->requireAuth(); $this->requireInstitutionInput(); $this->requirePost();
        $this->respond(function () use ($user) {
            $input = $this->getJsonInput();
            $id = $this->positiveId($input['id'] ?? 0, 'BKU');
            $this->keu_institusi_service->deleteBku($id, trim((string)($input['alasan'] ?? '')), (int)$user->id);
            return ['deleted' => true];
        }, 'Transaksi BKU dihapus.');
    }

    public function printBku()
    {
        $this->requireInstitutionView();
        $this->respond(function () { return $this->keu_institusi_service->bkuPrint($this->year()); });
    }

    public function exportBku()
    {
        $this->requireInstitutionView();
        try {
            $data = $this->keu_institusi_service->bkuPrint($this->year());
            $this->output->set_status_header(200)->set_content_type('text/csv; charset=utf-8')
                ->set_header('Content-Disposition: attachment; filename="BKU_' . $data['tahun'] . '_' . date('YmdHis') . '.csv"')
                ->set_header('Cache-Control: private, no-store')->set_header('X-Content-Type-Options: nosniff');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Tanggal', 'No Bukti', 'Jenis', 'Sumber Dana', 'Kategori', 'Uraian', 'Nominal', 'SIPLah', 'PPN', 'PPh', 'Meterai', 'Bersih', 'RKAS']);
            foreach ($data['rows'] as $row) {
                $pphTotal = (int)($row->pajak_pph21 ?? 0) + (int)($row->pajak_pph22 ?? 0) + (int)($row->pajak_pph23 ?? 0);
                fputcsv($out, [$row->tanggal, $row->nomor_bukti, $row->jenis, $row->sumber_dana, $row->kategori_beban, $row->uraian, $row->nominal, !empty($row->is_siplah) ? 'Ya' : 'Tidak', (int)($row->pajak_ppn ?? 0), $pphTotal, (int)($row->bea_meterai ?? 0), (int)($row->nominal_bersih ?: $row->nominal), $row->rkas_uraian]);
            }
            fclose($out);
            $this->output->_display();
            exit;
        } catch (Keuangan_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        }
    }

    /* ---------------- Payroll ---------------- */

    public function payroll()
    {
        $this->requireInstitutionView();
        $this->respond(function () { return ['bulan' => $this->month(), 'items' => $this->keu_institusi->getPayrollList($this->month())]; });
    }

    public function generatePayroll()
    {
        $user = $this->requireAuth(); $this->requireInstitutionInput(); $this->requirePost();
        $this->respond(function () use ($user) {
            $input = $this->getJsonInput();
            return $this->keu_institusi_service->generatePayroll((string)($input['bulan'] ?? date('Y-m')), (int)$user->id);
        }, 'Draft payroll berhasil dibuat.', 201);
    }

    public function savePayroll()
    {
        $user = $this->requireAuth(); $this->requireInstitutionInput(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->keu_institusi_service->savePayroll($this->getJsonInput(), (int)$user->id); }, 'Slip payroll disimpan.', 201);
    }

    public function payPayroll()
    {
        $user = $this->requireAuth(); $this->requireInstitutionInput(); $this->requirePost();
        $this->respond(function () use ($user) {
            $input = $this->getJsonInput();
            return $this->keu_institusi_service->payPayroll($this->positiveId($input['id'] ?? 0, 'slip'), (int)$user->id);
        }, 'Slip payroll ditandai dibayar.');
    }

    public function deletePayroll()
    {
        $user = $this->requireAuth(); $this->requireInstitutionInput(); $this->requirePost();
        $this->respond(function () use ($user) {
            $input = $this->getJsonInput();
            $this->keu_institusi_service->deletePayroll($this->positiveId($input['id'] ?? 0, 'slip'), trim((string)($input['alasan'] ?? '')), (int)$user->id);
            return ['deleted' => true];
        }, 'Slip payroll dihapus.');
    }

    public function payslip()
    {
        $this->requireInstitutionView();
        $this->respond(function () { return $this->keu_institusi_service->payslip($this->positiveId($this->input->get('id'), 'slip')); });
    }

    public function proof()
    {
        $this->requireInstitutionView();
        try {
            $id = $this->positiveId($this->input->get('id'), 'BKU');
            $row = $this->db->get_where('keu_bku_transaksi', ['id' => $id])->row();
            if (!$row || empty($row->bukti_url)) throw new Keuangan_exception('Bukti BKU tidak tersedia.', 404, 'NOT_FOUND');
            $path = $this->keu_files->resolve($row->bukti_url);
            $mime = $this->keu_files->mimeType($path);
            if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'application/pdf'], true)) throw new Keuangan_exception('Jenis bukti tidak didukung.', 415, 'UNSUPPORTED_MEDIA_TYPE');
            $contents = $this->keu_files->contents($path);
            $this->output->set_status_header(200)->set_content_type($mime)
                ->set_header('Content-Disposition: inline; filename="' . $this->keu_files->displayFilename($path) . '"')
                ->set_header('X-Content-Type-Options: nosniff')->set_header('Cache-Control: private, no-store')
                ->set_header('Content-Length: ' . strlen($contents))->set_output($contents)->_display();
            exit;
        } catch (Keuangan_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        }
    }
}
