<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Keuangan_exception.php';
require_once __DIR__ . '/../libraries/Keuangan_authorization.php';
require_once __DIR__ . '/../libraries/Keuangan_files.php';
require_once __DIR__ . '/../libraries/Keuangan_notifications.php';
require_once __DIR__ . '/../libraries/Keuangan_money_service.php';
require_once __DIR__ . '/../libraries/Keuangan_byog_service.php';

/** Modular Batch 6 student finance, deposits, reports and class-cash API. */
class Api_v1_keuangan extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->model('Keuangan_model', 'keu');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Keuangan_authorization', null, 'keu_auth');
        $this->load->library('Keuangan_files', null, 'keu_files');
        $this->load->library('Keuangan_notifications', null, 'keu_notifications');
        $this->load->library('Keuangan_money_service', null, 'keu_money');
        $this->load->library('Keuangan_byog_service', null, 'keu_byog');
        if (function_exists('saas_require_feature') && saas_has_feature('keuangan')) saas_require_feature('keuangan', 'Keuangan');
        $this->requireFeature('keuangan', 'Keuangan');
    }

    protected function requireStudentView(): void { $this->requirePermission('keuangan', 'view'); }
    protected function requireStudentManage(): void { $this->requirePermission('keuangan', 'manage'); }
    protected function requireClassCash(): void { $this->requirePermission('keuangan', 'kas_kelas'); }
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
            log_message('error', 'Api_v1_keuangan: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan keuangan gagal diproses.');
        }
    }

    protected function positiveId($value, string $label): int
    {
        $id = (int)$value;
        if ($id <= 0) throw new Keuangan_exception('ID ' . strtolower($label) . ' tidak valid.');
        return $id;
    }

    protected function reportFilters(): array
    {
        $start = trim((string)$this->input->get('tgl_mulai', true)) ?: date('Y-m-01');
        $end = trim((string)$this->input->get('tgl_akhir', true)) ?: date('Y-m-d');
        foreach ([$start, $end] as $date) {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
            if (!$parsed || $parsed->format('Y-m-d') !== $date) throw new Keuangan_exception('Rentang tanggal tidak valid.');
        }
        if ($start > $end) throw new Keuangan_exception('Tanggal awal tidak boleh melebihi tanggal akhir.');
        $status = trim((string)$this->input->get('status', true));
        if ($status !== '' && !in_array($status, ['sah', 'menunggu_verifikasi', 'ditolak', 'void'], true)) throw new Keuangan_exception('Status transaksi tidak valid.');
        return [
            'tgl_mulai' => $start, 'tgl_akhir' => $end, 'metode_id' => (int)$this->input->get('metode_id'),
            'item_id' => (int)$this->input->get('item_id'), 'id_kelas' => (int)$this->input->get('id_kelas'),
            'q' => trim((string)$this->input->get('q', true)), 'status' => $status,
        ];
    }

    protected function sendCsv(string $filename, array $header, array $rows): void
    {
        $this->output->set_status_header(200)->set_content_type('text/csv; charset=utf-8')
            ->set_header('Content-Disposition: attachment; filename="' . $filename . '"')
            ->set_header('Cache-Control: private, no-store')->set_header('X-Content-Type-Options: nosniff');
        $stream = fopen('php://output', 'w');
        fputcsv($stream, $header);
        foreach ($rows as $row) fputcsv($stream, $row);
        fclose($stream);
        $this->output->_display();
        exit;
    }

    protected function streamFile(string $relative): void
    {
        $path = $this->keu_files->resolve($relative);
        $mime = $this->keu_files->mimeType($path);
        $allowed = ['image/png', 'image/jpeg', 'image/webp', 'application/pdf'];
        if (!in_array($mime, $allowed, true)) throw new Keuangan_exception('Jenis bukti tidak didukung.', 415, 'UNSUPPORTED_MEDIA_TYPE');
        $contents = $this->keu_files->contents($path);
        $this->output->set_status_header(200)->set_content_type($mime)
            ->set_header('Content-Disposition: inline; filename="' . $this->keu_files->displayFilename($path) . '"')
            ->set_header('X-Content-Type-Options: nosniff')->set_header('Cache-Control: private, no-store')
            ->set_header('Content-Length: ' . strlen($contents))->set_output($contents)->_display();
        exit;
    }

    /* ---------------- Fase 4 compatible contracts ---------------- */

    public function overview()
    {
        $this->requireStudentView();
        $this->respond(function () { return $this->keu_money->overview($this->keu_auth->period()); }, 'Data Keuangan Siswa berhasil dimuat.');
    }

    public function verifikasi()
    {
        $user = $this->requireAuth();
        $this->requireStudentManage();
        $this->requirePost();
        $this->respond(function () use ($user) {
            $input = $this->getJsonInput();
            $id = $this->positiveId($input['id'] ?? 0, 'transaksi');
            $raw = $input['approve'] ?? false;
            if (!is_bool($raw) && !in_array($raw, [0, 1, '0', '1', 'true', 'false'], true)) throw new Keuangan_exception('Keputusan verifikasi tidak valid.');
            $approve = in_array($raw, [true, 1, '1', 'true'], true);
            return $this->keu_money->verifyPayment($id, $approve, trim((string)($input['catatan'] ?? '')), (int)$user->id);
        }, 'Verifikasi pembayaran berhasil.');
    }

    /* ---------------- Cashier, invoices and receipts ---------------- */

    public function options()
    {
        $this->requireStudentView();
        $this->respond(function () { return $this->keu_money->options($this->keu_auth->period()); });
    }

    public function students()
    {
        $this->requireStudentView();
        $this->respond(function () {
            $options = $this->keu_money->options($this->keu_auth->period());
            $search = trim((string)$this->input->get('search', true));
            if ($search !== '') {
                $options['students'] = array_values(array_filter($options['students'], static function ($student) use ($search) {
                    return stripos($student->nama . ' ' . $student->nis . ' ' . $student->nama_kelas, $search) !== false;
                }));
            }
            $options['students'] = array_slice($options['students'], 0, 100);
            $options['recent_tx'] = $this->keu->getRecentTransactions(30);
            return $options;
        });
    }

    public function studentCard()
    {
        $this->requireStudentView();
        $this->respond(function () {
            $id = $this->positiveId($this->input->get('id_siswa'), 'siswa');
            return $this->keu_money->studentCard($id, $this->keu_auth->period());
        });
    }

    public function pay()
    {
        $user = $this->requireAuth();
        $this->requireStudentManage();
        $this->requirePost();
        $this->respond(function () use ($user) {
            return $this->keu_money->payCashier($this->getJsonInput(), (int)$user->id);
        }, 'Pembayaran berhasil dibukukan.', 201);
    }

    public function transactions()
    {
        $this->requireStudentView();
        $this->respond(function () {
            $status = trim((string)$this->input->get('status', true));
            $search = strtolower(trim((string)$this->input->get('q', true)));
            $classId = (int)$this->input->get('id_kelas');
            $rows = $this->keu->getRecentTransactions(500);
            $rows = array_values(array_filter($rows, function ($row) use ($status, $search, $classId) {
                if ($status !== '' && $row->status !== $status) return false;
                if ($classId > 0) {
                    $invoice = $this->db->get_where('keu_tagihan', ['id' => (int)$row->tagihan_id])->row();
                    if (!$invoice || (int)$invoice->id_kelas !== $classId) return false;
                }
                if ($search !== '' && stripos($row->no_kwitansi . ' ' . $row->nama_siswa . ' ' . $row->nis . ' ' . $row->nama_item, $search) === false) return false;
                return true;
            }));
            return ['items' => $rows, 'total' => count($rows)];
        });
    }

    public function receipt()
    {
        $this->requireStudentView();
        $this->respond(function () { return $this->keu_money->receipt($this->positiveId($this->input->get('id'), 'transaksi')); });
    }

    public function voidTransaction()
    {
        $user = $this->requireAuth();
        $this->requireStudentManage();
        $this->requirePost();
        $this->respond(function () use ($user) {
            $input = $this->getJsonInput();
            return $this->keu_money->voidTransaction($this->positiveId($input['id'] ?? 0, 'transaksi'), trim((string)($input['reason'] ?? '')), (int)$user->id);
        }, 'Transaksi berhasil di-void.');
    }

    public function pending()
    {
        $this->requireStudentView();
        $this->respond(function () { return $this->keu_money->pendingVerifications(200); });
    }

    public function invoices()
    {
        $this->requireStudentView();
        $this->respond(function () {
            $period = $this->keu_auth->period();
            $filters = [
                'id_kelas' => (int)$this->input->get('id_kelas'), 'item_id' => (int)$this->input->get('item_id'),
                'status' => trim((string)$this->input->get('status', true)), 'id_siswa' => (int)$this->input->get('id_siswa'),
            ];
            return $this->keu_money->invoices($period, $filters, 500);
        });
    }

    public function generateInvoices()
    {
        $user = $this->requireAuth();
        $this->requireStudentManage();
        $this->requirePost();
        $this->authUser = $user;
        $this->respond(function () use ($user) {
            return $this->keu_money->generateBilling($this->getJsonInput(), (int)$user->id);
        }, 'Generate tagihan selesai.', 201);
    }

    /* ---------------- Arrears, reports and deposits ---------------- */

    public function arrears()
    {
        $this->requireStudentView();
        $this->respond(function () {
            $filters = [
                'id_kelas' => (int)$this->input->get('id_kelas'), 'item_id' => (int)$this->input->get('item_id'),
                'id_siswa' => (int)$this->input->get('id_siswa'), 'q' => trim((string)$this->input->get('q', true)),
            ];
            return $this->keu_money->arrears($this->keu_auth->period(), $filters);
        });
    }

    public function blastArrears()
    {
        $user = $this->requireAuth();
        $this->requireStudentManage();
        $this->requirePost();
        $this->respond(function () use ($user) {
            $input = $this->getJsonInput();
            $filters = [
                'id_kelas' => (int)($input['id_kelas'] ?? 0), 'item_id' => (int)($input['item_id'] ?? 0),
                'id_siswa' => (int)($input['id_siswa'] ?? 0),
                'q' => trim((string)($input['q'] ?? '')),
            ];
            return $this->keu_money->blastArrears($filters, (int)$user->id, trim((string)($input['catatan_sekolah'] ?? '')));
        }, 'Pengingat tunggakan berhasil dikirim.');
    }

    public function report()
    {
        $this->requireStudentView();
        $this->respond(function () { return $this->keu_money->report($this->reportFilters()); });
    }

    public function exportCsv()
    {
        $this->requireStudentView();
        try {
            $type = trim((string)$this->input->get('type', true));
            if ($type === 'tunggakan') {
                $filters = ['id_kelas' => (int)$this->input->get('id_kelas'), 'item_id' => (int)$this->input->get('item_id'), 'q' => trim((string)$this->input->get('q', true))];
                $report = $this->keu_money->arrears($this->keu_auth->period(), $filters);
                $rows = [];
                foreach ($report['students'] as $student) {
                    foreach ($student['items'] as $item) {
                        $rows[] = [$student['nis'], $student['nama_siswa'], $student['nama_kelas'], $item['nama_item'], $item['periode_label'], $item['jatuh_tempo'], $item['nominal_netto'], $item['total_terbayar'], $item['sisa']];
                    }
                }
                $this->sendCsv('Laporan_Tunggakan_' . date('Ymd_His') . '.csv', ['NIS', 'Nama Siswa', 'Kelas', 'Item', 'Periode', 'Jatuh Tempo', 'Nominal', 'Terbayar', 'Sisa'], $rows);
            }
            $report = $this->keu_money->report($this->reportFilters());
            $rows = [];
            foreach ($report['transactions'] as $row) {
                $rows[] = [$row->no_kwitansi, $row->tanggal_bayar, $row->nis, $row->nama_siswa, $row->nama_kelas, $row->nama_item, $row->periode_label, $row->nama_metode, $row->nominal_bayar, $row->nominal_diterapkan, $row->nama_kasir];
            }
            $this->sendCsv('Rekap_Keuangan_' . date('Ymd_His') . '.csv', ['No Kwitansi', 'Tanggal', 'NIS', 'Nama Siswa', 'Kelas', 'Item', 'Periode', 'Metode', 'Nominal Masuk', 'Diterapkan', 'Kasir'], $rows);
        } catch (Keuangan_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        }
    }

    public function deposits()
    {
        $this->requireStudentView();
        $this->respond(function () { return $this->keu_money->deposits(); });
    }

    public function depositMutations()
    {
        $this->requireStudentView();
        $this->respond(function () { return $this->keu_money->depositMutations($this->positiveId($this->input->get('id_siswa'), 'siswa')); });
    }

    public function mutateDeposit()
    {
        $user = $this->requireAuth();
        $this->requireStudentManage();
        $this->requirePost();
        $this->respond(function () use ($user) { return $this->keu_money->mutateDeposit($this->getJsonInput(), (int)$user->id); }, 'Mutasi deposit berhasil.');
    }

    /* ---------------- Master data and policy ---------------- */

    public function master()
    {
        $this->requireStudentView();
        $this->respond(function () { return $this->keu_money->master($this->keu_auth->period()); });
    }

    public function saveItem()
    {
        $user = $this->requireAuth(); $this->requireStudentManage(); $this->requirePost();
        $this->respond(function () { return $this->keu_money->saveItem($this->getJsonInput()); }, 'Item pembayaran disimpan.', 201);
    }

    public function deleteItem()
    {
        $user = $this->requireAuth(); $this->requireStudentManage(); $this->requirePost();
        $this->respond(function () { $this->keu_money->deleteItem($this->positiveId($this->getJsonInput()['id'] ?? 0, 'item')); return ['deleted' => true]; }, 'Item dinonaktifkan.');
    }

    public function tariffs()
    {
        $this->requireStudentView();
        $this->respond(function () { return $this->keu_money->tariffs($this->positiveId($this->input->get('item_id'), 'item')); });
    }

    public function saveTariffs()
    {
        $user = $this->requireAuth(); $this->requireStudentManage(); $this->requirePost(); $this->authUser = $user;
        $this->respond(function () { return $this->keu_money->saveTariffs($this->getJsonInput()); }, 'Tarif kelas disimpan.');
    }

    public function saveMethod()
    {
        $user = $this->requireAuth(); $this->requireStudentManage(); $this->requirePost();
        $path = null;
        try {
            $path = $this->keu_files->upload('qris_file', 'qris', ['png', 'jpg', 'jpeg', 'webp'], false);
            $result = $this->keu_money->saveMethod($this->getJsonInput(), $path);
            $this->sendSuccess($result, 'Metode pembayaran disimpan.', [], 201);
        } catch (Keuangan_exception $e) {
            if ($path) $this->keu_files->remove($path);
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        } catch (Throwable $e) {
            if ($path) $this->keu_files->remove($path);
            log_message('error', 'Metode pembayaran upload: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Metode pembayaran gagal diproses.');
        }
    }

    public function deleteMethod()
    {
        $user = $this->requireAuth(); $this->requireStudentManage(); $this->requirePost();
        $this->respond(function () { $this->keu_money->deleteMethod($this->positiveId($this->getJsonInput()['id'] ?? 0, 'metode')); return ['deleted' => true]; }, 'Metode dinonaktifkan.');
    }

    public function saveDiscount()
    {
        $user = $this->requireAuth(); $this->requireStudentManage(); $this->requirePost();
        $this->respond(function () { return $this->keu_money->saveDiscount($this->getJsonInput()); }, 'Keringanan disimpan.', 201);
    }

    public function deleteDiscount()
    {
        $user = $this->requireAuth(); $this->requireStudentManage(); $this->requirePost();
        $this->respond(function () { $this->keu_money->deleteDiscount($this->positiveId($this->getJsonInput()['id'] ?? 0, 'keringanan')); return ['deleted' => true]; }, 'Keringanan dihapus.');
    }

    public function saveConfig()
    {
        $user = $this->requireAuth(); $this->requireStudentManage(); $this->requirePost();
        $this->respond(function () { return $this->keu_money->saveConfig($this->getJsonInput()); }, 'Kebijakan keuangan disimpan.');
    }

    /* ---------------- Class cash ---------------- */

    public function classCash()
    {
        $user = $this->requireAuth(); $this->requireClassCash();
        $this->respond(function () use ($user) { return $this->keu_money->classCash($user, (int)$this->input->get('id_kelas')); });
    }

    public function saveClassMutation()
    {
        $user = $this->requireAuth(); $this->requireClassCash(); $this->requirePost();
        $path = null;
        try {
            $path = $this->keu_files->upload('bukti_file', 'kas-kelas');
            $result = $this->keu_money->saveClassMutation($user, $this->getJsonInput(), $path, (int)$user->id);
            $this->sendSuccess($result, 'Mutasi Kas Kelas berhasil dicatat.', [], 201);
        } catch (Keuangan_exception $e) {
            if ($path) $this->keu_files->remove($path);
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        } catch (Throwable $e) {
            if ($path) $this->keu_files->remove($path);
            log_message('error', 'Kas kelas upload: ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Mutasi Kas Kelas gagal diproses.');
        }
    }

    public function deleteClassMutation()
    {
        $user = $this->requireAuth(); $this->requireClassCash(); $this->requirePost();
        $this->respond(function () use ($user) {
            $input = $this->getJsonInput();
            $id = $this->positiveId($input['id'] ?? 0, 'mutasi');
            $row = $this->db->get_where('keu_kas_kelas_mutasi', ['id' => $id])->row();
            $this->keu_money->deleteClassMutation($user, $id, trim((string)($input['reason'] ?? '')), (int)$user->id);
            if ($row && $row->bukti_file) $this->keu_files->remove($row->bukti_file);
            return ['deleted' => true];
        }, 'Mutasi Kas Kelas dihapus.');
    }

    public function proof()
    {
        $user = $this->requireAuth();
        try {
            $txId = (int)$this->input->get('transaksi_id');
            $mutationId = (int)$this->input->get('mutasi_id');
            $methodId = (int)$this->input->get('metode_id');
            if ($txId > 0) {
                $this->requireStudentView();
                $row = $this->db->get_where('keu_transaksi', ['id' => $txId])->row();
                $relative = $row->bukti_file ?? null;
            } elseif ($mutationId > 0) {
                $this->requireClassCash();
                $row = $this->db->get_where('keu_kas_kelas_mutasi', ['id' => $mutationId])->row();
                if (!$row) throw new Keuangan_exception('Bukti kas kelas tidak ditemukan.', 404, 'NOT_FOUND');
                $this->keu_auth->assertClass($user, (int)$row->id_kelas, $this->keu_auth->period());
                $relative = $row->bukti_file ?? null;
            } elseif ($methodId > 0) {
                $this->requireStudentView();
                $row = $this->db->get_where('keu_metode_bayar', ['id' => $methodId])->row();
                $relative = $row->qris_image ?? null;
            } else {
                throw new Keuangan_exception('ID bukti wajib dipilih.');
            }
            if (!$row || !$relative) throw new Keuangan_exception('Bukti pembayaran tidak tersedia.', 404, 'NOT_FOUND');
            $this->streamFile($relative);
        } catch (Keuangan_exception $e) {
            $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage());
        }
    }

    public function byogConfig()
    {
        $user=$this->requireAuth();$this->requireStudentManage();
        $this->respond(function()use($user){return $this->keu_byog->config($user);},'Konfigurasi BYOG berhasil dimuat.');
    }

    public function byogConfigSave()
    {
        $user=$this->requireAuth();$this->requireStudentManage();$this->requirePost();
        $this->respond(function()use($user){return $this->keu_byog->saveConfig($user,$this->getJsonInput());},'Konfigurasi BYOG disimpan.');
    }
}
