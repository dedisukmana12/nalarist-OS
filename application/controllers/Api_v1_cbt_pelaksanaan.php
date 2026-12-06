<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Cbt_exception.php';
require_once __DIR__ . '/../libraries/Cbt_authorization.php';
require_once __DIR__ . '/../libraries/Cbt_files.php';
require_once __DIR__ . '/../libraries/Cbt_service.php';
require_once __DIR__ . '/../libraries/Cbt_pelaksanaan_service.php';

/** Modular CBT live execution, proctor actions, correction, results and analysis. */
class Api_v1_cbt_pelaksanaan extends CI_Controller
{
    use Api_v1_controller_trait;
    protected $jsonBody = null;
    protected $authUser = null;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_model', 'dashboard');
        $this->load->library('Api_v1_policy', null, 'api_policy');
        $this->load->library('Cbt_authorization', null, 'cbt_auth');
        $this->load->library('Cbt_files', null, 'cbt_files');
        $this->load->library('Cbt_service', null, 'cbt_service');
        $this->load->library('Cbt_pelaksanaan_service', null, 'cbt_pelaksanaan');
        if (function_exists('saas_require_feature') && saas_has_feature('cbt')) saas_require_feature('cbt', 'CBT');
        $this->requireFeature('cbt', 'CBT');
    }

    protected function requireView(): void { $this->requirePermission('cbt', 'view'); }
    protected function requireTeach(): void { $this->requirePermission('cbt', 'teach'); }
    protected function requireProktor(): void { $this->requirePermission('cbt', 'proktor'); }
    protected function requirePost(): void
    {
        if ($this->input->method() !== 'post') $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
    }
    protected function respond(callable $callback, string $message = 'OK', int $code = 200, array $meta = []): void
    {
        try { $this->sendSuccess($callback(), $message, $meta, $code); }
        catch (Cbt_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
        catch (Throwable $e) { log_message('error', 'Api_v1_cbt_pelaksanaan: ' . $e->getMessage()); $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan pelaksanaan CBT gagal diproses.'); }
    }
    protected function positiveId($raw, string $label): int
    {
        $id = (int)$raw;
        if ($id <= 0) throw new Cbt_exception('ID ' . strtolower($label) . ' tidak valid.');
        return $id;
    }
    protected function sendBinary(array $file): void
    {
        $this->output->set_status_header(200)->set_content_type($file['mime'])
            ->set_header('Content-Disposition: attachment; filename="' . $file['filename'] . '"')
            ->set_header('X-Content-Type-Options: nosniff')->set_header('Cache-Control: private, no-store')
            ->set_header('Content-Length: ' . strlen($file['bytes']))->set_output($file['bytes'])->_display();
        exit;
    }

    public function status()
    {
        $user = $this->requireAuth(); $this->requireView();
        $scheduleId = $this->positiveId($this->input->get('id_jadwal'), 'jadwal');
        $filters = ['ruang_id' => (int)$this->input->get('ruang_id'), 'sesi_id' => (int)$this->input->get('sesi_id'), 'q' => trim((string)$this->input->get('q', true))];
        $this->respond(function () use ($user, $scheduleId, $filters) { return $this->cbt_pelaksanaan->status($user, $scheduleId, $filters); });
    }

    public function participantDetail()
    {
        $user = $this->requireAuth(); $this->requireView();
        $scheduleId = $this->positiveId($this->input->get('id_jadwal'), 'jadwal');
        $studentId = $this->positiveId($this->input->get('id_siswa'), 'siswa');
        $includeKey = (string)$this->input->get('include_key') === '1';
        $this->respond(function () use ($user, $scheduleId, $studentId, $includeKey) { return $this->cbt_pelaksanaan->participantDetail($user, $scheduleId, $studentId, $includeKey); });
    }

    public function proktorAction()
    {
        $user = $this->requireAuth(); $this->requireProktor(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->cbt_pelaksanaan->proktorAction($user, $this->getJsonInput()); }, 'Aksi proktor CBT berhasil disimpan.');
    }

    public function correctEssay()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) { return $this->cbt_pelaksanaan->correctEssay($user, $this->getJsonInput()); }, 'Koreksi esai/isian dan nilai total berhasil disimpan.');
    }

    /**
     * BL-002: normalise HTML input to plain text before keyword scoring.
     * Drops script/style/comment blocks, decodes entities (twice, to defeat
     * double-encoding), strips remaining tags and collapses whitespace.
     */
    private function plainTextForScoring($value): string
    {
        $text = (string)$value;
        $text = preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', ' ', $text);
        $text = preg_replace('/<!--.*?-->/s', ' ', $text);
        for ($i = 0; $i < 2; $i++) {
            $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $text = preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', ' ', $text);
            $text = strip_tags($text);
        }
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    public function draftAiEssay()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $this->respond(function () use ($user) {
            $in = $this->getJsonInput();
            $scheduleId = $this->positiveId($in['id_jadwal'] ?? 0, 'jadwal');
            $studentId = $this->positiveId($in['id_siswa'] ?? 0, 'siswa');
            $detail = $this->cbt_pelaksanaan->participantDetail($user, $scheduleId, $studentId, true);
            $drafts = [];
            foreach ((array)($detail['items'] ?? []) as $item) {
                $itemArr = (array)$item;
                $jenis = (int)($itemArr['jenis_soal'] ?? 0);
                if (!in_array($jenis, [4, 5], true)) continue;
                $maxPoint = max(1, (float)($itemArr['point_soal'] ?? 10));
                $answer = $this->plainTextForScoring($itemArr['jawaban_siswa'] ?? '');
                $key = $this->plainTextForScoring($itemArr['jawaban_benar'] ?? '');
                if ($answer === '') {
                    $drafts[$itemArr['id_soal_siswa']] = [
                        'recommended_score' => 0,
                        'justification' => 'Siswa belum mengisi jawaban. Draf skor: 0.',
                        'status' => 'DRAFT_RECOMMENDATION',
                    ];
                    continue;
                }
                $ratio = 0.6;
                if ($key !== '') {
                    $keyTokens = array_values(array_unique(array_filter(preg_split('/[^a-z0-9]+/i', strtolower($key)), static function ($w) { return strlen($w) >= 3; })));
                    $ansLower = strtolower($answer);
                    $matched = 0;
                    foreach ($keyTokens as $tok) {
                        if (strpos($ansLower, $tok) !== false) $matched++;
                    }
                    $ratio = count($keyTokens) > 0 ? ($matched / count($keyTokens)) : 0.6;
                    $just = count($keyTokens) > 0
                        ? "Kecocokan kata kunci referensi: {$matched}/" . count($keyTokens) . " (" . round($ratio * 100) . "%). Wajib ditinjau guru sebelum disahkan."
                        : 'Jawaban terisi; tinjau relevansi konsep secara manual.';
                } else {
                    $wordCount = str_word_count($answer);
                    $ratio = $wordCount >= 15 ? 0.8 : ($wordCount >= 6 ? 0.65 : 0.45);
                    $just = "Tidak ada kunci referensi eksplisit; jawaban sepanjang {$wordCount} kata. Draf estimasi awal — wajib ditinjau guru.";
                }
                $drafts[$itemArr['id_soal_siswa']] = [
                    'recommended_score' => round($maxPoint * $ratio, 2),
                    'justification' => $just,
                    'status' => 'DRAFT_RECOMMENDATION',
                ];
            }
            return ['status' => 'DRAFT_RECOMMENDATION', 'drafts' => $drafts];
        }, 'Draf rekomendasi pra-skoring esai dibuat (wajib verifikasi guru).');
    }

    public function hasil()
    {
        $user = $this->requireAuth(); $this->requireView();
        $scheduleId = $this->positiveId($this->input->get('id_jadwal'), 'jadwal');
        $filters = ['id_kelas' => (int)$this->input->get('id_kelas'), 'id_siswa' => (int)$this->input->get('id_siswa'), 'q' => trim((string)$this->input->get('q', true))];
        $this->respond(function () use ($user, $scheduleId, $filters) { return $this->cbt_pelaksanaan->hasil($user, $scheduleId, $filters); });
    }

    public function exportHasil()
    {
        $user = $this->requireAuth(); $this->requireView();
        try {
            $scheduleId = $this->positiveId($this->input->get('id_jadwal'), 'jadwal');
            $format = strtolower((string)$this->input->get('format')) === 'xlsx' ? 'xlsx' : 'csv';
            $this->sendBinary($this->cbt_pelaksanaan->exportHasil($user, $scheduleId, $format));
        } catch (Cbt_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
    }

    public function analysis()
    {
        $user = $this->requireAuth(); $this->requireView();
        $scheduleId = $this->positiveId($this->input->get('id_jadwal'), 'jadwal');
        $this->respond(function () use ($user, $scheduleId) { return $this->cbt_pelaksanaan->analysis($user, $scheduleId); });
    }

    public function generateRekap()
    {
        $user = $this->requireAuth(); $this->requireTeach(); $this->requirePost();
        $scheduleId = $this->positiveId($this->getJsonInput()['id_jadwal'] ?? 0, 'jadwal');
        $this->respond(function () use ($user, $scheduleId) { return $this->cbt_pelaksanaan->generateRekap($user, $scheduleId); }, 'Rekap nilai CBT berhasil dibuat.', 201);
    }

    public function rekap()
    {
        $user = $this->requireAuth(); $this->requireView();
        $scheduleId = (int)$this->input->get('id_jadwal');
        $this->respond(function () use ($user, $scheduleId) { return $this->cbt_pelaksanaan->rekap($user, $scheduleId); });
    }

    public function printData()
    {
        $user = $this->requireAuth(); $this->requireView();
        try {
            $scheduleId = $this->positiveId($this->input->get('id_jadwal'), 'jadwal');
            $type = strtolower((string)$this->input->get('type', true));
            if (!in_array($type, ['kartu', 'absen', 'berita', 'pengawas'], true)) throw new Cbt_exception('Jenis cetakan administrasi tidak valid.');
            $this->sendSuccess($this->cbt_pelaksanaan->printData($user, $scheduleId, $type), 'Data cetakan administrasi CBT dimuat.');
        } catch (Cbt_exception $e) { $this->sendError($e->httpStatus(), $e->errorCode(), $e->getMessage()); }
    }
}
