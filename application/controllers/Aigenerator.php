<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Controller Aigenerator
 * - index() / save_settings() / test_connection() : Pengaturan AI Multi-Provider (Khusus Admin)
 * - download_docx() : Pembuatan soal ujian otomatis berbasis AI -> .docx (Admin & Guru)
 */
class Aigenerator extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();

        $method = strtolower($this->router->fetch_method());
        $isHtmlPage = ($method === 'index');

        // 1. Verifikasi status login
        if (!$this->ion_auth->logged_in()) {
            if ($isHtmlPage) {
                redirect('auth');
            }
            $this->sendJsonError(401, 'Sesi login telah berakhir. Silakan login kembali.');
        }

        // 2. Verifikasi hak akses
        if ($isHtmlPage || in_array($method, ['save_settings', 'test_connection', 'fetch_models'], true)) {
            if (!$this->ion_auth->is_admin()) {
                if ($isHtmlPage) {
                    show_error(
                        'Hanya Administrator yang diberi hak untuk mengakses halaman Pengaturan AI, <a href="' . base_url('dashboard') . '">Kembali ke menu awal</a>',
                        403,
                        'Akses Terlarang'
                    );
                }
                $this->sendJsonError(403, 'Akses ditolak. Hanya Administrator yang dapat mengubah Pengaturan AI.');
            }
        } else {
            if (!$this->ion_auth->is_admin() && !$this->ion_auth->in_group('guru')) {
                $this->sendJsonError(403, 'Akses ditolak. Anda tidak memiliki izin untuk menggunakan fitur ini.');
            }
        }

        // 3. Load library dan config
        $this->load->library('MantaAiClient');
        $this->load->library('DocxTemplateFiller');
        $this->load->library('AiBankSoalSaver');
        $this->config->load('ai_config', TRUE, TRUE);
    }

    /**
     * Halaman Pengaturan AI Multi-Provider (Khusus Administrator)
     */
    public function index()
    {
        $this->load->model('Dashboard_model', 'dashboard');

        $user = $this->ion_auth->user()->row();
        $activeCfg = $this->mantaaiclient->getActiveConfig();
        $apiKeyRaw = $activeCfg['api_key'];
        $hasApiKey = !MantaAiClient::isPlaceholderKey($apiKeyRaw);
        $configFile = APPPATH . 'config/ai_config.php';

        $data = [
            'user'            => $user,
            'judul'           => 'Pengaturan AI',
            'subjudul'        => 'Konfigurasi Provider & API AI Question Generator',
            'profile'         => $this->dashboard->getProfileAdmin($user->id),
            'setting'         => $this->dashboard->getSetting(),
            'tp'              => $this->dashboard->getTahun(),
            'tp_active'       => $this->dashboard->getTahunActive(),
            'smt'             => $this->dashboard->getSemester(),
            'smt_active'      => $this->dashboard->getSemesterActive(),
            'presets'         => MantaAiClient::getProviderPresets(),
            'ai_provider'     => $activeCfg['provider'],
            'ai_api_url'      => $activeCfg['api_url'],
            'ai_model'        => $activeCfg['model'],
            'ai_timeout'      => $activeCfg['timeout'],
            'ai_has_key'      => $hasApiKey,
            'ai_masked_key'   => MantaAiClient::maskApiKey($apiKeyRaw),
            'config_writable' => is_writable($configFile) || (!file_exists($configFile) && is_writable(dirname($configFile)))
        ];

        $this->load->view('_templates/dashboard/_header', $data);
        if (is_file(APPPATH . 'libraries/Saas_ai_service.php')) {
            $this->load->library('Saas_ai_service', null, 'saas_ai');
            if ($this->saas_ai->isManagedMode()) {
                $data['quota'] = $this->saas_ai->getQuotaSummary();
                $this->load->view('setting/ai_managed_quota', $data);
                $this->load->view('_templates/dashboard/_footer');
                return;
            }
        }
        $this->load->view('setting/ai_config', $data);
        $this->load->view('_templates/dashboard/_footer');
    }

    /**
     * Endpoint POST AJAX: Simpan konfigurasi AI ke application/config/ai_config.php (Khusus Admin)
     */
    public function save_settings()
    {
        if (is_file(APPPATH . 'libraries/Saas_ai_service.php')) {
            $this->load->library('Saas_ai_service', null, 'saas_ai');
            if ($this->saas_ai->isManagedMode()) {
                return $this->_jsonResponse(['status' => false, 'message' => 'Mode Managed AI aktif — konfigurasi dikelola oleh SaaS Owner.'], 403);
            }
        }
        try {
            $presets = MantaAiClient::getProviderPresets();
            $provider = trim((string)($this->input->post('ai_provider', true) ?? 'mantahost'));
            if (!isset($presets[$provider])) {
                $provider = 'custom';
            }

            $apiUrl    = trim((string)($this->input->post('ai_api_url', true) ?? ''));
            $model     = trim((string)($this->input->post('ai_model', true) ?? ''));
            $newApiKey = trim((string)($this->input->post('ai_api_key', false) ?? ''));
            $clearKey  = ($this->input->post('clear_api_key', true) === '1');
            $timeout   = (int)$this->input->post('ai_timeout', true);
            $timeout   = ($timeout >= 30 && $timeout <= 600) ? $timeout : 180;

            // Validasi URL Endpoint (hanya http/https)
            $scheme = strtolower((string)parse_url($apiUrl, PHP_URL_SCHEME));
            if ($apiUrl === '' || !filter_var($apiUrl, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
                $this->sendJsonError(400, 'URL Endpoint API tidak valid. Harus diawali http:// atau https://.');
            }

            if ($model === '') {
                $this->sendJsonError(400, 'Nama Model AI wajib diisi.');
            }

            // Tentukan API Key final: jika input kosong dan tidak diminta hapus, pertahankan key lama
            $activeCfg = $this->mantaaiclient->getActiveConfig();
            if ($clearKey) {
                $finalApiKey = '';
            } elseif ($newApiKey !== '') {
                $finalApiKey = $newApiKey;
            } else {
                $finalApiKey = $activeCfg['api_key'];
            }

            if ($provider !== 'custom' && MantaAiClient::isPlaceholderKey($finalApiKey)) {
                $this->sendJsonError(400, 'API Key wajib diisi untuk provider ' . $presets[$provider]['label'] . '.');
            }

            // Pertahankan path template .docx
            $templateRel = 'uploads/import/format/format_soal_akm.docx';
            $configFile  = APPPATH . 'config/ai_config.php';

            $phpContent = "<?php\n"
                . "defined('BASEPATH') OR exit('No direct script access allowed');\n\n"
                . "/*\n"
                . " * Konfigurasi Integrasi AI Multi-Provider (OpenAI-Compatible) untuk NOS CBT.\n"
                . " * File ini dikelola secara aman melalui Dashboard Admin -> Pengaturan AI\n"
                . " * dan diabaikan oleh Git (.gitignore).\n"
                . " * Terakhir diperbarui: " . date('Y-m-d H:i:s') . "\n"
                . " */\n\n"
                . "\$config['ai_provider']        = " . var_export($provider, true) . ";\n"
                . "\$config['mantahost_api_url']  = " . var_export($apiUrl, true) . ";\n"
                . "\$config['mantahost_api_key']  = " . ($finalApiKey !== '' ? var_export($finalApiKey, true) : "getenv('MANTAHOST_API_KEY') ?: ''") . ";\n"
                . "\$config['mantahost_model']    = " . var_export($model, true) . ";\n"
                . "\$config['ai_timeout']         = " . (int)$timeout . ";\n\n"
                . "// Path template master dokumen .docx format AKM NOS CBT\n"
                . "\$config['template_soal_docx'] = FCPATH . " . var_export($templateRel, true) . ";\n";

            if (@file_put_contents($configFile, $phpContent, LOCK_EX) === false) {
                throw new Exception("Gagal menulis file konfigurasi " . $configFile . ". Periksa izin tulis (permission) folder application/config/.");
            }

            @chmod($configFile, 0660);
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($configFile, true);
            }

            $this->sendJsonSuccess([
                'status'     => true,
                'message'    => 'Pengaturan AI berhasil disimpan.',
                'has_key'    => !MantaAiClient::isPlaceholderKey($finalApiKey),
                'masked_key' => MantaAiClient::maskApiKey($finalApiKey),
                'provider'   => $provider,
                'model'      => $model
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * Endpoint POST AJAX: Tes koneksi ke provider AI (Khusus Admin)
     */
    public function test_connection()
    {
        try {
            $provider  = trim((string)($this->input->post('ai_provider', true) ?? 'mantahost'));
            $apiUrl    = trim((string)($this->input->post('ai_api_url', true) ?? ''));
            $model     = trim((string)($this->input->post('ai_model', true) ?? ''));
            $newApiKey = trim((string)($this->input->post('ai_api_key', false) ?? ''));

            $activeCfg = $this->mantaaiclient->getActiveConfig();
            $effectiveKey = ($newApiKey !== '') ? $newApiKey : $activeCfg['api_key'];

            $result = $this->mantaaiclient->testConnection([
                'provider' => $provider,
                'api_url'  => $apiUrl !== '' ? $apiUrl : $activeCfg['api_url'],
                'api_key'  => $effectiveKey,
                'model'    => $model !== '' ? $model : $activeCfg['model']
            ]);

            $this->sendJsonSuccess([
                'status'     => true,
                'message'    => 'Koneksi berhasil! Model "' . $result['model'] . '" merespons dalam ' . $result['latency_ms'] . ' ms.',
                'model'      => $result['model'],
                'latency_ms' => $result['latency_ms']
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(400, $e->getMessage());
        }
    }

    /**
     * Endpoint POST AJAX: Ambil daftar model tersedia dari provider AI (Khusus Admin)
     */
    public function fetch_models()
    {
        try {
            $provider  = trim((string)($this->input->post('ai_provider', true) ?? 'mantahost'));
            $apiUrl    = trim((string)($this->input->post('ai_api_url', true) ?? ''));
            $newApiKey = trim((string)($this->input->post('ai_api_key', false) ?? ''));

            $activeCfg    = $this->mantaaiclient->getActiveConfig();
            $effectiveKey = ($newApiKey !== '') ? $newApiKey : $activeCfg['api_key'];

            $models = $this->mantaaiclient->fetchAvailableModels([
                'provider' => $provider,
                'api_url'  => $apiUrl !== '' ? $apiUrl : $activeCfg['api_url'],
                'api_key'  => $effectiveKey
            ]);

            $this->sendJsonSuccess([
                'status'  => true,
                'models'  => $models,
                'message' => 'Berhasil memuat ' . count($models) . ' model dari provider.'
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(400, $e->getMessage());
        }
    }

    /**
     * Helper untuk mengirim respons JSON sukses secara bersih di CI3.
     */
    private function sendJsonSuccess(array $data): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $this->output
            ->set_status_header(200)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($data))
            ->_display();
        exit;
    }

    /**
     * Helper untuk mengirim respons JSON error dan mengakhiri eksekusi secara bersih di CI3.
     */
    private function sendJsonError(int $statusCode, string $message): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode([
                'status'  => false,
                'message' => $message
            ]))
            ->_display();
        exit;
    }

    /**
     * Endpoint POST AJAX: Generate soal AI dan simpan LANGSUNG ke database Bank Soal (`cbt_soal`)
     * tanpa perlu download/upload .docx manual (Admin & Guru).
     */
    public function generate_to_bank()
    {
        try {
            $this->load->model('Cbt_model', 'cbt');
            $this->load->model('Master_model', 'master');
            $this->load->model('Log_model', 'logging');

            $idBank        = trim((string)($this->input->post('id_bank', true) ?? ''));
            $saveBankFlag  = ($this->input->post('save_bank', true) === '1');
            $mode          = trim((string)($this->input->post('mode_simpan', true) ?? 'replace'));
            $mode          = ($mode === 'append') ? 'append' : 'replace';
            $topik         = trim((string)($this->input->post('topik', true) ?? ''));
            $catatan       = trim((string)($this->input->post('catatan', true) ?? ''));
            $includeMedia  = ($this->input->post('include_media', true) !== '0');
            $rawArabic     = $this->input->post('include_arabic', true);
            $includeArabic = ($rawArabic === null || $rawArabic === '') ? null : ($rawArabic === '1');

            if ($topik === '') {
                $this->sendJsonError(400, 'Topik atau materi soal wajib diisi.');
            }

            // Jika dari halaman Buat Bank Soal Baru (id_bank kosong) atau Edit Bank Soal dengan save_bank=1,
            // simpan/update metadata bank soal terlebih dahulu memakai Cbt_model::saveBankSoal() bawaan NOS CBT.
            if ($idBank === '' || $saveBankFlag) {
                $kode = trim((string)($this->input->post('kode', true) ?? ''));
                $mapelId = trim((string)($this->input->post('mapel', true) ?? ''));
                if ($kode === '' || $mapelId === '') {
                    $this->sendJsonError(400, 'Kode Bank Soal dan Mata Pelajaran wajib diisi sebelum menyimpan langsung ke Bank Soal.');
                }
                $tp  = $this->master->getTahunActive();
                $smt = $this->master->getSemesterActive();
                $saved = $this->cbt->saveBankSoal($tp->id_tp, $smt->id_smt);
                if ($idBank === '') {
                    $idBank = (string)$saved;
                }
            }

            $bank = $this->cbt->getDataBankById($idBank);
            if (!$bank) {
                $this->sendJsonError(404, 'Bank Soal tidak ditemukan di database. Pastikan Bank Soal sudah tersimpan.');
            }

            // Pastikan jumlah soal diambil dari POST (jika dikirim) atau dari konfigurasi Bank Soal
            $jmlPg       = $this->input->post('jml_pg', true) !== null ? max(0, (int)$this->input->post('jml_pg', true)) : max(0, (int)$bank->tampil_pg);
            $opsiPg      = $this->input->post('opsi_pg', true) !== null ? (int)$this->input->post('opsi_pg', true) : (int)$bank->opsi;
            $opsiPg      = in_array($opsiPg, [3, 4, 5]) ? $opsiPg : 5;
            $jmlKompleks = $this->input->post('jml_kompleks', true) !== null ? max(0, (int)$this->input->post('jml_kompleks', true)) : max(0, (int)$bank->tampil_kompleks);
            $jmlJodoh    = $this->input->post('jml_jodoh', true) !== null ? max(0, (int)$this->input->post('jml_jodoh', true)) : max(0, (int)$bank->tampil_jodohkan);
            $jmlIsian    = $this->input->post('jml_isian', true) !== null ? max(0, (int)$this->input->post('jml_isian', true)) : max(0, (int)$bank->tampil_isian);
            $jmlUraian   = $this->input->post('jml_uraian', true) !== null ? max(0, (int)$this->input->post('jml_uraian', true)) : max(0, (int)$bank->tampil_esai);

            $totalSoal = $jmlPg + $jmlKompleks + $jmlJodoh + $jmlIsian + $jmlUraian;
            if ($totalSoal <= 0) {
                $this->sendJsonError(400, 'Minimal salah satu jenis soal harus memiliki jumlah lebih dari 0.');
            }

            $mapelNama  = trim((string)($this->input->post('mapel_nama', true) ?? ''));
            if ($mapelNama === '') {
                $mapelNama = !empty($bank->nama_mapel) ? (string)$bank->nama_mapel : 'Umum';
            }
            $levelVal   = !empty($bank->bank_level) ? (string)$bank->bank_level : trim((string)($this->input->post('level', true) ?? 'Umum'));
            $agamaVal   = !empty($bank->soal_agama) ? (string)$bank->soal_agama : 'Bukan Mapel Agama';
            if ($agamaVal === '-' || $agamaVal === '0') {
                $agamaVal = 'Bukan Mapel Agama';
            }

            // 1. Panggil Provider AI aktif
            $aiData = $this->mantaaiclient->generateSoal([
                'mapel'          => $mapelNama,
                'level'          => $levelVal,
                'mapel_agama'    => $agamaVal,
                'jml_pg'         => $jmlPg,
                'opsi_pg'        => $opsiPg,
                'jml_kompleks'   => $jmlKompleks,
                'jml_jodoh'      => $jmlJodoh,
                'jml_isian'      => $jmlIsian,
                'jml_uraian'     => $jmlUraian,
                'topik'          => $topik,
                'catatan'        => $catatan,
                'include_media'  => $includeMedia,
                'include_arabic' => $includeArabic
            ]);

            // 2. Simpan langsung ke tabel `cbt_soal` (+ render gambar SVG -> PNG ke uploads/bank_soal/)
            $saveRes = $this->aibanksoalsaver->saveToBank($idBank, $bank, $aiData, $mode);

            if (isset($this->logging)) {
                @$this->logging->saveLog(3, 'generate ' . $saveRes['inserted'] . ' soal AI langsung ke bank soal ' . ($bank->bank_kode ?? $idBank));
            }

            $detailMsg = $saveRes['inserted'] . ' butir soal berhasil di-generate AI dan langsung tersimpan ke Bank Soal ' . ($bank->bank_kode ?? '') . '!';
            $extras = [];
            if ($saveRes['images_saved'] > 0) $extras[] = $saveRes['images_saved'] . ' gambar/grafik';
            if ($saveRes['tables_saved'] > 0) $extras[] = $saveRes['tables_saved'] . ' tabel stimulus';
            if (!empty($extras)) {
                $detailMsg .= ' (' . implode(', ', $extras) . ')';
            }

            $this->sendJsonSuccess([
                'status'        => true,
                'id_bank'       => (int)$idBank,
                'inserted'      => $saveRes['inserted'],
                'total_in_bank' => $saveRes['total_in_bank'],
                'images_saved'  => $saveRes['images_saved'],
                'tables_saved'  => $saveRes['tables_saved'],
                'detail_url'    => base_url('cbtbanksoal/detail/' . $idBank),
                'message'       => $detailMsg
            ]);
        } catch (Exception $e) {
            $this->sendJsonError(500, $e->getMessage());
        }
    }

    /**
     * Endpoint POST: Generate soal AI dan download sebagai file .docx (Admin & Guru)
     */
    public function download_docx()
    {
        $tmpFile = null;
        try {
            $kode        = trim($this->input->post('kode', true) ?? '');
            $mapel       = trim($this->input->post('mapel', true) ?? '');
            $level       = trim($this->input->post('level', true) ?? '');
            $mapelAgama  = trim($this->input->post('mapel_agama', true) ?? '');
            $jmlPg       = max(0, (int)$this->input->post('jml_pg', true));
            $opsiPg      = (int)$this->input->post('opsi_pg', true);
            $opsiPg      = in_array($opsiPg, [3, 4, 5]) ? $opsiPg : 5;
            $jmlKompleks = max(0, (int)$this->input->post('jml_kompleks', true));
            $jmlJodoh    = max(0, (int)$this->input->post('jml_jodoh', true));
            $jmlIsian    = max(0, (int)$this->input->post('jml_isian', true));
            $jmlUraian   = max(0, (int)$this->input->post('jml_uraian', true));
            $topik        = trim($this->input->post('topik', true) ?? '');
            $catatan      = trim($this->input->post('catatan', true) ?? '');
            $includeMedia = ($this->input->post('include_media', true) !== '0');
            $rawArabic    = $this->input->post('include_arabic', true);
            $includeArabic = ($rawArabic === null || $rawArabic === '') ? null : ($rawArabic === '1');

            // Validasi input
            $totalSoal = $jmlPg + $jmlKompleks + $jmlJodoh + $jmlIsian + $jmlUraian;
            if ($totalSoal <= 0) {
                $this->sendJsonError(400, 'Minimal salah satu jenis soal harus memiliki jumlah lebih dari 0.');
            }

            if (empty($topik)) {
                $this->sendJsonError(400, 'Topik atau materi soal wajib diisi.');
            }

            // Cari path template .docx master
            $templatePath = $this->config->item('template_soal_docx', 'ai_config');
            if (empty($templatePath) || !file_exists($templatePath)) {
                $templatePath = FCPATH . 'uploads/import/format/format_soal_akm.docx';
            }
            if (!file_exists($templatePath)) {
                throw new Exception("File master Template Soal .docx tidak ditemukan di server: " . $templatePath);
            }

            // Panggil Provider AI aktif
            $aiData = $this->mantaaiclient->generateSoal([
                'mapel'        => $mapel,
                'level'        => $level,
                'mapel_agama'  => $mapelAgama,
                'jml_pg'       => $jmlPg,
                'opsi_pg'      => $opsiPg,
                'jml_kompleks' => $jmlKompleks,
                'jml_jodoh'    => $jmlJodoh,
                'jml_isian'    => $jmlIsian,
                'jml_uraian'   => $jmlUraian,
                'topik'          => $topik,
                'catatan'        => $catatan,
                'include_media'  => $includeMedia,
                'include_arabic' => $includeArabic
            ]);

            // Buat path file output sementara di temp dir tanpa menyisakan file kosong
            $baseTmp = tempnam(sys_get_temp_dir(), 'cbt_ai_');
            if ($baseTmp === false) {
                throw new Exception("Gagal membuat file sementara di direktori temporary server.");
            }
            @unlink($baseTmp);
            $tmpFile = $baseTmp . '.docx';

            // Isi template .docx dengan data soal
            $this->docxtemplatefiller->generate($templatePath, $tmpFile, $aiData, $opsiPg);

            if (!file_exists($tmpFile) || filesize($tmpFile) === 0) {
                throw new Exception("Gagal menghasilkan file dokumen .docx hasil generate.");
            }

            // Bersihkan nama file agar aman untuk header HTTP
            $safeKode  = preg_replace('/[^a-zA-Z0-9_-]/', '_', $kode ?: 'BANK');
            $safeMapel = preg_replace('/[^a-zA-Z0-9_-]/', '_', $mapel ?: 'MAPEL');
            $downloadFilename = "Soal_AI_{$safeKode}_{$safeMapel}.docx";

            // Bersihkan seluruh output buffer PHP sebelum mengirim binary file
            while (ob_get_level() > 0) {
                ob_end_clean();
            }

            // Kirim header HTTP unduhan file .docx
            header('Content-Description: File Transfer');
            header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
            header('Content-Disposition: attachment; filename="' . $downloadFilename . '"; filename*="UTF-8\'\'' . rawurlencode($downloadFilename) . '"');
            header('Content-Transfer-Encoding: binary');
            header('Expires: 0');
            header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
            header('Pragma: public');
            header('Content-Length: ' . filesize($tmpFile));

            readfile($tmpFile);
            @unlink($tmpFile);
            exit;

        } catch (Exception $e) {
            if (!empty($tmpFile) && file_exists($tmpFile)) {
                @unlink($tmpFile);
            }
            $this->sendJsonError(500, $e->getMessage());
        }
    }
}
