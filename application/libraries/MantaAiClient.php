<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Nos_ai_branding.php';

/**
 * MantaAiClient
 * Client AI Multi-Provider (OpenAI Chat Completions Compatible) untuk NOS CBT.
 * Mendukung NOS Managed AI Cloud, OpenAI, Google Gemini, OpenRouter, Groq, DeepSeek,
 * serta endpoint Custom/Self-Hosted (Ollama, LM Studio, vLLM, dll.) tanpa Composer.
 */
class MantaAiClient
{
    protected $ci;
    protected $provider;
    protected $apiUrl;
    protected $apiKey;
    protected $model;
    protected $timeout = 180;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->config->load('ai_config', TRUE, TRUE);

        $this->provider = Nos_ai_branding::internalProvider($this->ci->config->item('ai_provider', 'ai_config') ?: 'mantahost');

        $this->apiUrl = $this->ci->config->item('mantahost_api_url', 'ai_config')
            ?: 'https://api.mantahost.com/api/v1/ai/v1/chat/completions';

        $this->apiKey = $this->ci->config->item('mantahost_api_key', 'ai_config')
            ?: (getenv('MANTAHOST_API_KEY') ?: '');

        $this->model = $this->ci->config->item('mantahost_model', 'ai_config')
            ?: 'gpt-5-6-terra';

        $cfgTimeout = (int)$this->ci->config->item('ai_timeout', 'ai_config');
        $this->timeout = ($cfgTimeout >= 30 && $cfgTimeout <= 600) ? $cfgTimeout : 180;

        if (is_file(APPPATH . 'libraries/Saas_ai_service.php')) {
            $this->ci->load->library('Saas_ai_service', null, 'saas_ai');
            if ($this->ci->saas_ai->isManagedMode()) {
                $central = $this->ci->saas_ai->getCentralAiConfig();
                if ($central && (int)$central->is_active === 1) {
                    $this->provider = Nos_ai_branding::internalProvider($central->provider ?: $this->provider);
                    $this->apiUrl   = $central->api_url ?: $this->apiUrl;
                    $this->apiKey   = (string)($central->api_key ?? '');
                    $this->model    = $central->model ?: $this->model;
                }
            }
        }

        // BYOK configuration is tenant-scoped and never written to shared config.
        if ($this->ci->db->table_exists('ai_settings')) {
            $tenantCode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'default';
            $tenantSettings = $this->ci->db->get_where('ai_settings', ['tenant_code' => $tenantCode])->row();
            if ($tenantSettings && (!isset($this->ci->saas_ai) || !$this->ci->saas_ai->isManagedMode())) {
                $this->provider = Nos_ai_branding::internalProvider($tenantSettings->provider ?: $this->provider);
                $this->apiUrl   = $tenantSettings->api_url ?: $this->apiUrl;
                $this->apiKey   = (string)($tenantSettings->api_key ?? '');
                $this->model    = $tenantSettings->model ?: $this->model;
                $this->timeout  = (int)($tenantSettings->timeout ?? $this->timeout);
            }
        }
    }

    protected function managedMode(): bool
    {
        return isset($this->ci->saas_ai) && $this->ci->saas_ai->isManagedMode();
    }

    /**
     * Daftar preset provider AI (OpenAI Chat Completions compatible).
     *
     * @return array
     */
    public static function getProviderPresets(): array
    {
        return [
            'mantahost' => [
                'label'            => 'MantaHost AI (Default)',
                'url'              => 'https://api.mantahost.com/api/v1/ai/v1/chat/completions',
                'default_model'    => 'gpt-5-6-terra',
                'models'           => ['gpt-5-6-terra', 'gpt-6-luna'],
                'key_placeholder'  => 'sk-mh-...',
                'requires_api_key' => true,
                'notes'            => 'Endpoint default MantaHost AI API.'
            ],
            'openai' => [
                'label'            => 'OpenAI (ChatGPT API)',
                'url'              => 'https://api.openai.com/v1/chat/completions',
                'default_model'    => 'gpt-4o-mini',
                'models'           => ['gpt-4o-mini', 'gpt-4o', 'gpt-4.1-mini', 'gpt-4.1'],
                'key_placeholder'  => 'sk-proj-...',
                'requires_api_key' => true,
                'notes'            => 'Dapatkan API key di platform.openai.com.'
            ],
            'gemini' => [
                'label'            => 'Google Gemini (OpenAI-Compatible)',
                'url'              => 'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
                'default_model'    => 'gemini-2.5-flash',
                'models'           => ['gemini-2.5-flash', 'gemini-2.5-pro', 'gemini-2.0-flash'],
                'key_placeholder'  => 'AIzaSy...',
                'requires_api_key' => true,
                'notes'            => 'Gunakan API key dari Google AI Studio (aistudio.google.com).'
            ],
            'openrouter' => [
                'label'            => 'OpenRouter (Multi-Model)',
                'url'              => 'https://openrouter.ai/api/v1/chat/completions',
                'default_model'    => 'openai/gpt-4o-mini',
                'models'           => ['openai/gpt-4o-mini', 'google/gemini-2.5-flash', 'anthropic/claude-3.5-sonnet', 'deepseek/deepseek-chat'],
                'key_placeholder'  => 'sk-or-v1-...',
                'requires_api_key' => true,
                'notes'            => 'Satu API key untuk akses ratusan model di openrouter.ai.'
            ],
            'groq' => [
                'label'            => 'Groq (Ultra Cepat)',
                'url'              => 'https://api.groq.com/openai/v1/chat/completions',
                'default_model'    => 'llama-3.3-70b-versatile',
                'models'           => ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant', 'qwen/qwen3-32b'],
                'key_placeholder'  => 'gsk_...',
                'requires_api_key' => true,
                'notes'            => 'Inferensi super cepat dari console.groq.com.'
            ],
            'deepseek' => [
                'label'            => 'DeepSeek API',
                'url'              => 'https://api.deepseek.com/chat/completions',
                'default_model'    => 'deepseek-chat',
                'models'           => ['deepseek-chat', 'deepseek-reasoner'],
                'key_placeholder'  => 'sk-...',
                'requires_api_key' => true,
                'notes'            => 'API resmi dari platform.deepseek.com.'
            ],
            'custom' => [
                'label'            => 'Custom / Local LLM (Ollama, LM Studio, vLLM)',
                'url'              => 'http://127.0.0.1:11434/v1/chat/completions',
                'default_model'    => 'llama3.1',
                'models'           => ['llama3.1', 'qwen2.5:14b', 'gemma3:12b'],
                'key_placeholder'  => 'Opsional untuk LLM lokal (kosongkan jika tidak perlu)',
                'requires_api_key' => false,
                'notes'            => 'Cocok untuk server AI pribadi atau provider lain yang kompatibel dengan format OpenAI Chat Completions.'
            ]
        ];
    }

    /**
     * Cek apakah API key masih berupa placeholder atau kosong.
     */
    public static function isPlaceholderKey(string $key): bool
    {
        $trimmed = trim($key);
        return $trimmed === ''
            || $trimmed === 'sk-mh-GANTI_DENGAN_API_KEY_ANDA'
            || stripos($trimmed, 'GANTI_DENGAN_API_KEY') !== false;
    }

    /**
     * Masking API key untuk tampilan UI Admin (tidak pernah membocorkan key asli).
     */
    public static function maskApiKey(string $key): string
    {
        $trimmed = trim($key);
        if (self::isPlaceholderKey($trimmed)) {
            return '';
        }
        $len = strlen($trimmed);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }
        return substr($trimmed, 0, 6) . str_repeat('*', min(12, $len - 10)) . substr($trimmed, -4);
    }

    /**
     * Ambil konfigurasi aktif saat ini.
     */
    public function getActiveConfig(): array
    {
        return [
            'provider' => $this->provider,
            'api_url'  => $this->apiUrl,
            'api_key'  => $this->apiKey,
            'model'    => $this->model,
            'timeout'  => $this->timeout
        ];
    }

    /**
     * Menguji koneksi ke provider AI (bisa memakai override config dari form Admin).
     *
     * @param array|null $override
     * @return array
     * @throws Exception
     */
    public function testConnection(?array $override = null): array
    {
        $provider = Nos_ai_branding::internalProvider($override['provider'] ?? $this->provider);
        $apiUrl   = trim((string)($override['api_url'] ?? $this->apiUrl));
        $apiKey   = isset($override['api_key']) ? trim((string)$override['api_key']) : $this->apiKey;
        $model    = trim((string)($override['model'] ?? $this->model));
        if ($this->managedMode()) {
            $provider = $this->provider;
            $apiUrl = $this->apiUrl;
            $apiKey = $this->apiKey;
            $model = $this->model;
        }

        if ($apiUrl === '' || !filter_var($apiUrl, FILTER_VALIDATE_URL)) {
            throw new Exception("URL Endpoint API tidak valid.");
        }
        if ($model === '') {
            throw new Exception("Nama Model AI tidak boleh kosong.");
        }
        if ($provider !== 'custom' && self::isPlaceholderKey($apiKey)) {
            throw new Exception("API Key belum diisi atau masih menggunakan placeholder.");
        }

        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => 'Balas hanya dengan JSON valid: {"ok": true}'],
                ['role' => 'user', 'content' => 'Ping test koneksi NOS CBT. Balas {"ok": true}.']
            ],
            'temperature' => 0,
            'max_tokens' => 60,
            'response_format' => ['type' => 'json_object']
        ];

        $start = microtime(true);
        $raw = $this->executeCurl($payload, true, $apiUrl, $apiKey, 30);
        $elapsedMs = (int)round((microtime(true) - $start) * 1000);

        $decoded = json_decode($raw, true);
        $reply = $this->normalizeReply($decoded);
        if ($reply === '') {
            throw new Exception("Endpoint merespons HTTP 200, tetapi struktur respons bukan format OpenAI Chat Completions yang valid.");
        }

        return [
            'ok'         => true,
            'model'      => $decoded['model'] ?? $model,
            'latency_ms' => $elapsedMs,
            'reply'      => $reply,
            'content'    => $reply,
        ];
    }

    /**
     * Mengirim percakapan AI Chat (multi-turn OpenAI Chat Completions compatible).
     *
     * @param array $messages Array pesan [['role' => 'system'|'user'|'assistant', 'content' => '...'], ...]
     * @param array $options  Opsi opsional: temperature, max_tokens, model, timeout
     * @return array          ['reply' => string, 'model' => string, 'latency_ms' => int, 'usage' => array|null]
     * @throws Exception
     */
    public function chat(array $messages, array $options = []): array
    {
        $reservation = null;
        if (isset($this->ci->saas_ai) && empty($options['skip_credit_reservation'])) {
            $chk = $this->ci->saas_ai->canUseAi();
            if (empty($chk['allowed'])) throw new Exception($chk['message'], 402);
            $model = $this->managedMode() ? $this->model : (string)($options['model'] ?? $this->model);
            $reservation = $this->ci->saas_ai->reserve_credit($this->provider, $model, 1);
        }
        try {
            $res = $this->executeChat($messages, $options);
        } catch (Throwable $e) {
            if ($reservation && isset($this->ci->saas_ai)) {
                try { $this->ci->saas_ai->refund_credit($reservation['reservation_id']); } catch (Throwable $refundError) { log_message('error', 'AI credit refund failed: ' . $refundError->getMessage()); }
            }
            throw $e;
        }
        if (empty($res['ok'])) {
            if ($reservation && isset($this->ci->saas_ai)) $this->ci->saas_ai->refund_credit($reservation['reservation_id']);
            throw new Exception($res['error'] ?? 'AI tidak dapat memproses permintaan.', 502);
        }
        if (isset($this->ci->saas_ai) && !empty($res['usage']) && is_array($res['usage']) && method_exists($this->ci->saas_ai, 'recordTokenUsage')) {
            try {
                $this->ci->saas_ai->recordTokenUsage(
                    isset($reservation['reservation_id']) ? (int)$reservation['reservation_id'] : null,
                    $res['usage'],
                    (string)($res['provider'] ?? $this->provider),
                    (string)($res['model'] ?? $this->model)
                );
            } catch (Throwable $usageError) {
                log_message('error', 'AI token usage record failed: ' . $usageError->getMessage());
            }
        }
        return $res;
    }

    /**
     * Backward-compatible alias used by copilot callers.
     * Accepts an optional system_prompt and always returns reply + content.
     */
    public function chatCompletion(array $messages, array $options = []): array
    {
        $system = trim((string)($options['system_prompt'] ?? ''));
        if ($system !== '') {
            array_unshift($messages, ['role' => 'system', 'content' => $system]);
        }
        unset($options['system_prompt']);
        return $this->chat($messages, $options);
    }

    /** Normalize provider variants into one non-empty reply string. */
    protected function normalizeReply($decoded): string
    {
        if (!is_array($decoded)) return '';
        $candidates = [
            $decoded['choices'][0]['message']['content'] ?? null,
            $decoded['choices'][0]['message']['reply'] ?? null,
            $decoded['choices'][0]['text'] ?? null,
            $decoded['reply'] ?? null,
            $decoded['content'] ?? null,
            $decoded['output_text'] ?? null,
        ];
        foreach ($candidates as $candidate) {
            if (is_array($candidate) && isset($candidate['text'])) $candidate = $candidate['text'];
            if (is_string($candidate) && trim($candidate) !== '') return trim($candidate);
        }
        return '';
    }

    protected function executeChat(array $messages, array $options = []): array
    {
        $apiUrl  = trim((string)($options['api_url'] ?? $this->apiUrl));
        $apiKey  = isset($options['api_key']) ? trim((string)$options['api_key']) : $this->apiKey;
        $model   = trim((string)($options['model'] ?? $this->model));
        if ($this->managedMode()) {
            $apiUrl = $this->apiUrl;
            $apiKey = $this->apiKey;
            $model = $this->model;
        }
        $timeout = isset($options['timeout']) ? (int)$options['timeout'] : min($this->timeout, 120);
        if ($timeout < 30 || $timeout > 300) {
            $timeout = 120;
        }

        if ($apiUrl === '' || !filter_var($apiUrl, FILTER_VALIDATE_URL)) {
            throw new Exception("URL Endpoint API AI belum dikonfigurasi dengan benar. Hubungi Administrator untuk memeriksa menu Pengaturan AI.");
        }
        if ($model === '') {
            throw new Exception("Model AI belum dipilih di menu Pengaturan AI.");
        }
        if ($this->provider !== 'custom' && self::isPlaceholderKey($apiKey)) {
            throw new Exception("API Key AI belum diatur. Silakan hubungi Administrator untuk mengisi API Key pada menu Pengaturan AI.");
        }
        if (empty($messages)) {
            throw new Exception("Daftar pesan percakapan tidak boleh kosong.");
        }

        $temperature = isset($options['temperature']) ? (float)$options['temperature'] : 0.7;
        $maxTokens   = isset($options['max_tokens']) ? (int)$options['max_tokens'] : 2048;

        $payload = [
            'model'       => $model,
            'messages'    => array_values($messages),
            'temperature' => $temperature,
            'max_tokens'  => $maxTokens
        ];

        $start     = microtime(true);
        $raw       = $this->executeCurl($payload, false, $apiUrl, $apiKey, $timeout);
        $elapsedMs = (int)round((microtime(true) - $start) * 1000);

        $decoded = json_decode($raw, true);
        $reply = $this->normalizeReply($decoded);
        if ($reply === '') {
            throw new Exception("Format respons dari server AI tidak valid.");
        }

        return [
            'ok'         => true,
            'provider'   => $this->provider,
            'reply'      => $reply,
            'content'    => $reply,
            'model'      => (string)($decoded['model'] ?? $model),
            'latency_ms' => $elapsedMs,
            'usage'      => isset($decoded['usage']) && is_array($decoded['usage']) ? $decoded['usage'] : null
        ];
    }

    /**
     * Mengambil daftar model tersedia dari endpoint /models provider AI (OpenAI-compatible).
     *
     * @param array|null $override
     * @return array Daftar ID model terurut
     * @throws Exception
     */
    public function fetchAvailableModels(?array $override = null): array
    {
        $provider = Nos_ai_branding::internalProvider($override['provider'] ?? $this->provider);
        $apiUrl   = trim((string)($override['api_url'] ?? $this->apiUrl));
        $apiKey   = isset($override['api_key']) ? trim((string)$override['api_key']) : $this->apiKey;
        if ($this->managedMode()) {
            $provider = $this->provider;
            $apiUrl = $this->apiUrl;
            $apiKey = $this->apiKey;
        }

        if ($apiUrl === '' || !filter_var($apiUrl, FILTER_VALIDATE_URL)) {
            throw new Exception("URL Endpoint API tidak valid.");
        }
        if ($provider !== 'custom' && self::isPlaceholderKey($apiKey)) {
            throw new Exception("API Key belum diisi. Masukkan API Key terlebih dahulu untuk mengambil daftar model.");
        }

        // Turunkan URL /models dari endpoint /chat/completions
        $modelsUrl = preg_replace('#/chat/completions/?(\?.*)?$#i', '/models', $apiUrl);
        if ($modelsUrl === $apiUrl) {
            $modelsUrl = rtrim($apiUrl, '/') . '/models';
        }

        $ch = curl_init($modelsUrl);
        $headers = ['Accept: application/json'];
        if (!self::isPlaceholderKey($apiKey)) {
            $headers[] = 'Authorization: Bearer ' . $apiKey;
        }
        curl_setopt_array($ch, [
            CURLOPT_HTTPGET        => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true
        ]);

        $raw      = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            throw new Exception("Gagal menghubungi endpoint /models: " . Nos_ai_branding::sanitizeText($curlErr));
        }
        if ($httpCode < 200 || $httpCode >= 300) {
            throw new Exception("Provider tidak mendukung pengambilan daftar model otomatis (HTTP {$httpCode}). Silakan ketik nama model secara manual.");
        }

        $decoded = json_decode((string)$raw, true);
        $models = [];
        if (isset($decoded['data']) && is_array($decoded['data'])) {
            foreach ($decoded['data'] as $item) {
                if (isset($item['id']) && is_string($item['id']) && trim($item['id']) !== '') {
                    $models[] = trim($item['id']);
                }
            }
        } elseif (isset($decoded['models']) && is_array($decoded['models'])) {
            foreach ($decoded['models'] as $item) {
                $id = is_array($item) ? ($item['name'] ?? ($item['id'] ?? '')) : (string)$item;
                if (trim($id) !== '') {
                    $models[] = trim($id);
                }
            }
        }

        $models = array_values(array_unique($models));
        sort($models, SORT_NATURAL | SORT_FLAG_CASE);
        if (empty($models)) {
            throw new Exception("Daftar model dari provider kosong.");
        }

        return $models;
    }

    /**
     * Generate soal otomatis via Provider AI yang dikonfigurasi.
     *
     * @param array $params
     * @return array
     * @throws Exception
     */
    public function generateSoal(array $params): array
    {
        @set_time_limit($this->timeout);

        if ($this->provider !== 'custom' && self::isPlaceholderKey($this->apiKey)) {
            throw new Exception("API Key AI belum dikonfigurasi. Silakan atur melalui Dashboard Admin -> Pengaturan -> Pengaturan AI (atau file application/config/ai_config.php).");
        }

        $mapel       = $params['mapel'] ?? 'Umum';
        $level       = $params['level'] ?? 'Umum';
        $mapelAgama  = $params['mapel_agama'] ?? 'Bukan Mapel Agama';
        $jmlPg       = max(0, (int)($params['jml_pg'] ?? 0));
        $opsiPg      = in_array((int)($params['opsi_pg'] ?? 5), [3, 4, 5]) ? (int)$params['opsi_pg'] : 5;
        $jmlKompleks = max(0, (int)($params['jml_kompleks'] ?? 0));
        $jmlJodoh    = max(0, (int)($params['jml_jodoh'] ?? 0));
        $jmlIsian    = max(0, (int)($params['jml_isian'] ?? 0));
        $jmlUraian   = max(0, (int)($params['jml_uraian'] ?? 0));
        $topik       = trim($params['topik'] ?? '');
        $catatan     = trim($params['catatan'] ?? 'Campuran C2-C4 (HOTS), bahasa baku, opsi pengecoh logis');

        $totalSoal = $jmlPg + $jmlKompleks + $jmlJodoh + $jmlIsian + $jmlUraian;
        if ($totalSoal <= 0) {
            throw new Exception("Jumlah soal yang diminta minimal harus 1 butir soal.");
        }
        if (empty($topik)) {
            throw new Exception("Topik materi soal tidak boleh kosong.");
        }

        // Tentukan apakah memerlukan teks Arab berharakat (bisa override dari checkbox modal)
        $includeMedia = array_key_exists('include_media', $params) ? (bool)$params['include_media'] : true;

        $isReligious = false;
        if (!empty($mapelAgama) && stripos($mapelAgama, 'Bukan') === false) {
            $isReligious = true;
        }
        $religiousKeywords = ['quran', 'qur\'an', 'hadis', 'hadits', 'fiqih', 'fikih', 'arab', 'pai', 'islam', 'akidah', 'akhlaq', 'tarikh', 'ski', 'tajwid'];
        foreach ($religiousKeywords as $kw) {
            if (stripos($mapel, $kw) !== false || stripos($topik, $kw) !== false) {
                $isReligious = true;
                break;
            }
        }
        if (array_key_exists('include_arabic', $params) && $params['include_arabic'] !== null) {
            $isReligious = (bool)$params['include_arabic'];
        }

        $systemPrompt = $this->buildSystemPrompt($isReligious, $includeMedia);
        $batches = $this->planBatches($jmlPg, $jmlKompleks, $jmlJodoh, $jmlIsian, $jmlUraian, $includeMedia);

        $combined = [
            'pg_tunggal'    => [],
            'pg_kompleks'   => [],
            'menjodohkan'   => [],
            'isian_singkat' => [],
            'uraian'        => []
        ];
        $generatedPreviews = [];
        $totalBatches = count($batches);

        foreach ($batches as $batchIdx => $batch) {
            $batchNum = $batchIdx + 1;
            $userPrompt = $this->buildUserPrompt([
                'mapel'          => $mapel,
                'level'          => $level,
                'mapel_agama'    => $mapelAgama,
                'jml_pg'         => $batch['jml_pg'],
                'opsi_pg'        => $opsiPg,
                'jml_kompleks'   => $batch['jml_kompleks'],
                'jml_jodoh'      => $batch['jml_jodoh'],
                'jml_isian'      => $batch['jml_isian'],
                'jml_uraian'     => $batch['jml_uraian'],
                'topik'          => $topik,
                'catatan'        => $catatan,
                'is_religious'   => $isReligious,
                'include_media'  => $includeMedia,
                'batch_num'      => $batchNum,
                'total_batches'  => $totalBatches,
                'avoid_previews' => array_slice($generatedPreviews, -15)
            ]);

            $payload = [
                'model' => $this->model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt]
                ],
                'temperature' => 0.7,
                'max_tokens' => 4096,
                'response_format' => ['type' => 'json_object']
            ];

            // Eksekusi batch dengan 1x retry otomatis jika AI mengembalikan konten kosong / JSON terpotong
            $parsed = null;
            $lastErr = null;
            for ($attempt = 1; $attempt <= 2; $attempt++) {
                try {
                    $responseRaw = $this->executeCurl($payload, true);
                    $parsed = $this->parseJsonResponse($responseRaw);
                    break;
                } catch (Exception $e) {
                    $lastErr = $e;
                    // Hanya retry jika error parsing JSON / konten kosong (bukan error auth/HTTP)
                    $msg = $e->getMessage();
                    $isParseOrEmpty = (stripos($msg, 'JSON') !== false || stripos($msg, 'kosong') !== false);
                    if (!$isParseOrEmpty || $attempt === 2) {
                        throw $e;
                    }
                }
            }

            if ($parsed === null && $lastErr !== null) {
                throw $lastErr;
            }

            $sanitizedBatch = $this->sanitizeSoalData(
                $parsed,
                $batch['jml_pg'],
                $opsiPg,
                $batch['jml_kompleks'],
                $batch['jml_jodoh'],
                $batch['jml_isian'],
                $batch['jml_uraian']
            );

            foreach (['pg_tunggal', 'pg_kompleks', 'menjodohkan', 'isian_singkat', 'uraian'] as $typeKey) {
                foreach ($sanitizedBatch[$typeKey] as $item) {
                    $combined[$typeKey][] = $item;
                    if (!empty($item['soal'])) {
                        $generatedPreviews[] = mb_substr(preg_replace('/\s+/', ' ', $item['soal']), 0, 80);
                    }
                }
            }
        }

        // Pastikan jumlah akhir tidak melebihi target tiap jenis soal
        $combined['pg_tunggal']    = array_slice($combined['pg_tunggal'], 0, $jmlPg);
        $combined['pg_kompleks']   = array_slice($combined['pg_kompleks'], 0, $jmlKompleks);
        $combined['menjodohkan']   = array_slice($combined['menjodohkan'], 0, $jmlJodoh);
        $combined['isian_singkat'] = array_slice($combined['isian_singkat'], 0, $jmlIsian);
        $combined['uraian']        = array_slice($combined['uraian'], 0, $jmlUraian);

        return $combined;
    }

    /**
     * Memecah permintaan soal besar menjadi beberapa batch kecil agar selalu aman
     * di bawah batas max_tokens (4096) semua provider AI (termasuk bila menyertakan SVG/tabel).
     */
    protected function planBatches(int $jmlPg, int $jmlKompleks, int $jmlJodoh, int $jmlIsian, int $jmlUraian, bool $includeMedia = false): array
    {
        $maxWeightPerBatch = $includeMedia ? 6 : 8;
        $totalWeight = $jmlPg + $jmlKompleks + ($jmlJodoh * 2) + $jmlIsian + $jmlUraian;

        if ($totalWeight <= $maxWeightPerBatch) {
            return [[
                'jml_pg'       => $jmlPg,
                'jml_kompleks' => $jmlKompleks,
                'jml_jodoh'    => $jmlJodoh,
                'jml_isian'    => $jmlIsian,
                'jml_uraian'   => $jmlUraian
            ]];
        }

        $remaining = [
            'jml_pg'       => $jmlPg,
            'jml_kompleks' => $jmlKompleks,
            'jml_jodoh'    => $jmlJodoh,
            'jml_isian'    => $jmlIsian,
            'jml_uraian'   => $jmlUraian
        ];
        $weights = [
            'jml_pg'       => 1,
            'jml_kompleks' => 1,
            'jml_jodoh'    => 2,
            'jml_isian'    => 1,
            'jml_uraian'   => 1
        ];

        $batches = [];
        while (array_sum($remaining) > 0) {
            $batch = [
                'jml_pg'       => 0,
                'jml_kompleks' => 0,
                'jml_jodoh'    => 0,
                'jml_isian'    => 0,
                'jml_uraian'   => 0
            ];
            $usedWeight = 0;

            foreach ($remaining as $k => $cnt) {
                while ($remaining[$k] > 0 && ($usedWeight + $weights[$k]) <= $maxWeightPerBatch) {
                    $batch[$k]++;
                    $remaining[$k]--;
                    $usedWeight += $weights[$k];
                }
            }

            // Safety guard bila ada item dengan weight > maxWeightPerBatch
            if ($usedWeight === 0) {
                foreach ($remaining as $k => $cnt) {
                    if ($cnt > 0) {
                        $batch[$k]++;
                        $remaining[$k]--;
                        break;
                    }
                }
            }

            $batches[] = $batch;
        }

        return $batches;
    }

    /**
     * Eksekusi HTTP Request via cURL Native dengan fallback jika response_format HTTP 400.
     */
    protected function executeCurl(
        array $payload,
        bool $allowFallback = true,
        ?string $overrideUrl = null,
        ?string $overrideKey = null,
        ?int $overrideTimeout = null
    ): string {
        $url     = $overrideUrl !== null ? $overrideUrl : $this->apiUrl;
        $key     = $overrideKey !== null ? $overrideKey : $this->apiKey;
        $timeout = $overrideTimeout !== null ? $overrideTimeout : $this->timeout;

        $ch = curl_init($url);
        $headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        if (!self::isPlaceholderKey($key)) {
            $headers[] = 'Authorization: Bearer ' . $key;
        }

        // Header rekomendasi khusus OpenRouter
        if (stripos($url, 'openrouter.ai') !== false) {
            $referer = function_exists('base_url') ? base_url() : 'http://localhost';
            $headers[] = 'HTTP-Referer: ' . $referer;
            $headers[] = 'X-Title: NOS AI Generator';
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(30, $timeout),
            CURLOPT_SSL_VERIFYPEER => true
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            throw new Exception("Gagal menghubungi server AI (cURL error): " . Nos_ai_branding::sanitizeText($curlErr));
        }

        // Jika HTTP 400 dan allowFallback aktif, coba kirim ulang tanpa 'response_format'
        if ($httpCode === 400 && $allowFallback && isset($payload['response_format'])) {
            unset($payload['response_format']);
            return $this->executeCurl($payload, false, $url, $key, $timeout);
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $msg = "Server AI merespons dengan HTTP status " . $httpCode;
            $decoded = json_decode($response, true);
            if (isset($decoded['error']['message'])) {
                $msg .= ": " . $decoded['error']['message'];
            } elseif (isset($decoded['message'])) {
                $msg .= ": " . $decoded['message'];
            } elseif (!empty($response)) {
                $msg .= ": " . substr(strip_tags($response), 0, 300);
            }
            throw new Exception(Nos_ai_branding::sanitizeText($msg));
        }

        return (string)$response;
    }

    /**
     * Ekstraksi JSON dari respons Chat Completion.
     */
    protected function parseJsonResponse(string $rawResponse): array
    {
        $responseArr = json_decode($rawResponse, true);
        if (!$responseArr || !isset($responseArr['choices'][0]['message']['content'])) {
            throw new Exception("Format respons dari AI API tidak valid atau tidak memiliki konten pilihan.");
        }

        $content = trim((string)$responseArr['choices'][0]['message']['content']);
        if ($content === '') {
            $finishReason = $responseArr['choices'][0]['finish_reason'] ?? 'unknown';
            throw new Exception("Server AI mengembalikan konten kosong (finish_reason: {$finishReason}). Coba kurangi jumlah soal atau periksa batas token model.");
        }

        // Bersihkan markdown code fence jika ada (misal ```json ... ```)
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/i', $content, $matches)) {
            $content = trim($matches[1]);
        }

        // Cari substring dari '{' pertama sampai '}' terakhir
        $startPos = strpos($content, '{');
        $endPos   = strrpos($content, '}');
        if ($startPos !== false && $endPos !== false && $endPos > $startPos) {
            $content = substr($content, $startPos, ($endPos - $startPos + 1));
        }

        $decoded = json_decode($content, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            // Auto-repair backslash tidak valid (sering muncul bila AI menyelipkan simbol LaTeX seperti \frac atau \cdot)
            $repaired = preg_replace('/\\\\(?!["\\\\\/bfnrtu])/', '\\\\\\\\', $content);
            $decoded = json_decode((string)$repaired, true);
        }

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            throw new Exception("Gagal menguraikan JSON dari AI: " . json_last_error_msg() . ". Cuplikan: " . substr($content, 0, 200));
        }

        return $decoded;
    }

    /**
     * Sanitasi dan normalisasi data soal agar 100% cocok dengan kebutuhan DocxTemplateFiller.
     */
    protected function sanitizeSoalData(array $raw, int $jmlPg, int $opsiPg, int $jmlKompleks, int $jmlJodoh, int $jmlIsian, int $jmlUraian): array
    {
        $result = [
            'pg_tunggal'    => [],
            'pg_kompleks'   => [],
            'menjodohkan'   => [],
            'isian_singkat' => [],
            'uraian'        => []
        ];

        $letters = ['A', 'B', 'C', 'D', 'E'];
        $allowedLetters = array_slice($letters, 0, $opsiPg);

        // 1. PG Tunggal
        if ($jmlPg > 0 && isset($raw['pg_tunggal']) && is_array($raw['pg_tunggal'])) {
            foreach ($raw['pg_tunggal'] as $item) {
                if (!isset($item['soal'])) continue;
                $soalTeks = trim($item['soal']);
                $opsiMap  = [];
                $kunci    = strtoupper(trim($item['kunci'] ?? 'A'));

                $rawOpsi = $item['opsi'] ?? [];
                foreach ($letters as $idx => $ltr) {
                    if (isset($rawOpsi[$ltr])) {
                        $opsiMap[$ltr] = trim((string)$rawOpsi[$ltr]);
                    } elseif (isset($rawOpsi[$idx])) {
                        $opsiMap[$ltr] = trim((string)$rawOpsi[$idx]);
                    } else {
                        $opsiMap[$ltr] = '';
                    }
                }

                if (!in_array($kunci, $allowedLetters)) {
                    $kunci = 'A';
                }

                $entry = [
                    'soal'  => $soalTeks,
                    'opsi'  => $opsiMap,
                    'kunci' => $kunci
                ];
                $this->attachOptionalMedia($entry, $item);
                $result['pg_tunggal'][] = $entry;
            }
        }

        // 2. PG Kompleks
        if ($jmlKompleks > 0 && isset($raw['pg_kompleks']) && is_array($raw['pg_kompleks'])) {
            foreach ($raw['pg_kompleks'] as $item) {
                if (!isset($item['soal'])) continue;
                $soalTeks = trim($item['soal']);
                $opsiMap  = [];
                $rawOpsi  = $item['opsi'] ?? [];

                if (is_array($rawOpsi)) {
                    foreach ($rawOpsi as $k => $v) {
                        $key = strtoupper(trim((string)$k));
                        if (!in_array($key, $letters) && is_numeric($k) && isset($letters[$k])) {
                            $key = $letters[$k];
                        }
                        $opsiMap[$key] = trim((string)$v);
                    }
                }

                $kunciArr = [];
                if (isset($item['kunci'])) {
                    if (is_array($item['kunci'])) {
                        foreach ($item['kunci'] as $k) {
                            $kunciArr[] = strtoupper(trim((string)$k));
                        }
                    } else {
                        $parts = explode(',', (string)$item['kunci']);
                        foreach ($parts as $p) {
                            $kVal = strtoupper(trim($p));
                            if (!empty($kVal)) $kunciArr[] = $kVal;
                        }
                    }
                }

                $entry = [
                    'soal'  => $soalTeks,
                    'opsi'  => $opsiMap,
                    'kunci' => array_unique($kunciArr)
                ];
                $this->attachOptionalMedia($entry, $item);
                $result['pg_kompleks'][] = $entry;
            }
        }

        // 3. Menjodohkan
        if ($jmlJodoh > 0 && isset($raw['menjodohkan']) && is_array($raw['menjodohkan'])) {
            foreach ($raw['menjodohkan'] as $item) {
                if (!isset($item['soal'])) continue;
                $soalTeks = trim($item['soal']);

                $barisList = [];
                if (isset($item['baris']) && is_array($item['baris'])) {
                    foreach ($item['baris'] as $i => $b) {
                        if (is_array($b)) {
                            $kode = trim((string)($b['kode'] ?? ($i + 1)));
                            $teks = trim((string)($b['teks'] ?? ($b['nama'] ?? '')));
                        } else {
                            $kode = (string)($i + 1);
                            $teks = trim((string)$b);
                        }
                        if (!empty($teks)) {
                            $barisList[] = ['kode' => $kode, 'teks' => $teks];
                        }
                    }
                }

                $kolomList = [];
                if (isset($item['kolom']) && is_array($item['kolom'])) {
                    foreach ($item['kolom'] as $j => $c) {
                        if (is_array($c)) {
                            $kode = strtoupper(trim((string)($c['kode'] ?? ($letters[$j] ?? (string)($j + 1)))));
                            $teks = trim((string)($c['teks'] ?? ($c['nama'] ?? '')));
                        } else {
                            $kode = $letters[$j] ?? (string)($j + 1);
                            $teks = trim((string)$c);
                        }
                        if (!empty($teks)) {
                            $kolomList[] = ['kode' => $kode, 'teks' => $teks];
                        }
                    }
                }

                // Kunci Pasangan: KRUSIAL! Kelompokkan berdasarkan kode_baris
                $kunciGrouped = [];
                if (isset($item['kunci']) && is_array($item['kunci'])) {
                    foreach ($item['kunci'] as $kKey => $kItem) {
                        $kdB = '';
                        $kdK = '';
                        if (is_array($kItem) && (isset($kItem['kode_baris']) || isset($kItem['baris']))) {
                            $kdB = trim((string)($kItem['kode_baris'] ?? ($kItem['baris'] ?? '')));
                            $rawKol = $kItem['kode_kolom'] ?? ($kItem['kolom'] ?? '');
                            $kdK = is_array($rawKol) ? implode(',', $rawKol) : trim((string)$rawKol);
                        } elseif (!is_array($kItem)) {
                            $kdB = trim((string)$kKey);
                            $kdK = trim((string)$kItem);
                        } else {
                            $kdB = trim((string)$kKey);
                            $kdK = implode(',', $kItem);
                        }

                        if ($kdB !== '' && $kdK !== '') {
                            if (!isset($kunciGrouped[$kdB])) {
                                $kunciGrouped[$kdB] = [];
                            }
                            $subK = explode(',', $kdK);
                            foreach ($subK as $sk) {
                                $skClean = strtoupper(trim($sk));
                                if ($skClean !== '' && !in_array($skClean, $kunciGrouped[$kdB])) {
                                    $kunciGrouped[$kdB][] = $skClean;
                                }
                            }
                        }
                    }
                }

                $kunciList = [];
                foreach ($kunciGrouped as $kdB => $kdKArr) {
                    $kunciList[] = [
                        'kode_baris' => $kdB,
                        'kode_kolom' => implode(',', $kdKArr)
                    ];
                }

                $entry = [
                    'soal'  => $soalTeks,
                    'baris' => $barisList,
                    'kolom' => $kolomList,
                    'kunci' => $kunciList
                ];
                $this->attachOptionalMedia($entry, $item);
                $result['menjodohkan'][] = $entry;
            }
        }

        // 4. Isian Singkat
        if ($jmlIsian > 0 && isset($raw['isian_singkat']) && is_array($raw['isian_singkat'])) {
            foreach ($raw['isian_singkat'] as $item) {
                if (!isset($item['soal'])) continue;
                $entry = [
                    'soal'  => trim((string)$item['soal']),
                    'kunci' => trim((string)($item['kunci'] ?? ''))
                ];
                $this->attachOptionalMedia($entry, $item);
                $result['isian_singkat'][] = $entry;
            }
        }

        // 5. Uraian
        if ($jmlUraian > 0 && isset($raw['uraian']) && is_array($raw['uraian'])) {
            foreach ($raw['uraian'] as $item) {
                if (!isset($item['soal'])) continue;
                $entry = [
                    'soal'  => trim((string)$item['soal']),
                    'kunci' => trim((string)($item['kunci'] ?? ''))
                ];
                $this->attachOptionalMedia($entry, $item);
                $result['uraian'][] = $entry;
            }
        }

        return $result;
    }

    /**
     * Meneruskan properti media opsional (gambar_svg, gambar_keterangan, tabel) bila disediakan AI.
     */
    protected function attachOptionalMedia(array &$entry, array $rawItem): void
    {
        if (!empty($rawItem['gambar_svg']) && is_string($rawItem['gambar_svg'])) {
            $svg = trim($rawItem['gambar_svg']);
            if (stripos($svg, '<svg') !== false && stripos($svg, '</svg>') !== false) {
                $entry['gambar_svg'] = $svg;
                if (!empty($rawItem['gambar_keterangan']) && is_string($rawItem['gambar_keterangan'])) {
                    $entry['gambar_keterangan'] = trim($rawItem['gambar_keterangan']);
                }
            }
        }

        if (!empty($rawItem['tabel']) && is_array($rawItem['tabel'])) {
            $header = isset($rawItem['tabel']['header']) && is_array($rawItem['tabel']['header'])
                ? array_values(array_map(fn($v) => trim((string)$v), $rawItem['tabel']['header']))
                : [];
            $rows = [];
            if (isset($rawItem['tabel']['rows']) && is_array($rawItem['tabel']['rows'])) {
                foreach ($rawItem['tabel']['rows'] as $row) {
                    if (is_array($row)) {
                        $rows[] = array_values(array_map(fn($v) => trim((string)$v), $row));
                    }
                }
            }
            if (!empty($header) || !empty($rows)) {
                $entry['tabel'] = [
                    'header' => $header,
                    'rows'   => $rows
                ];
            }
        }
    }

    /**
     * Membangun System Prompt AI.
     */
    protected function buildSystemPrompt(bool $isReligious, bool $includeMedia = true): string
    {
        $prompt = "Anda adalah Asisten Pakar Pembuat Soal Ujian Sekolah Profesional untuk sistem NOS CBT (Computer Based Test).\n"
            . "Tugas Anda adalah menghasilkan soal-soal berkualitas tinggi, bebas dari kesalahan faktual, memiliki stimulus/konteks yang jelas, serta opsi jawaban pengecoh yang logis dan mendidik.\n\n"
            . "ATURAN KELUARAN (SANGAT KETAT):\n"
            . "1. Kembalikan HANYA dokumen JSON murni tanpa pembuka/penutup basa-basi, tanpa markdown code fence ```json.\n"
            . "2. Struktur JSON WAJIB memiliki 5 kunci berikut:\n"
            . "   - 'pg_tunggal': array objek berisi 'soal', 'opsi' (objek huruf kapital A, B, C, dst), 'kunci' (huruf tunggal kapital).\n"
            . "   - 'pg_kompleks': array objek berisi 'soal', 'opsi' (objek huruf kapital A, B, C, dst), 'kunci' (array huruf opsi yang benar, misal [\"A\", \"C\"]).\n"
            . "   - 'menjodohkan': array objek berisi 'soal', 'baris' (array of {\"kode\":\"1\", \"teks\":\"...\"}), 'kolom' (array of {\"kode\":\"A\", \"teks\":\"...\"}), 'kunci' (array of {\"kode_baris\":\"1\", \"kode_kolom\":\"A,B\"}). Pastikan setiap kode_baris hanya ada satu entri pada kunci (pisahkan kode_kolom dengan koma jika berpasangan lebih dari satu).\n"
            . "   - 'isian_singkat': array objek berisi 'soal', 'kunci' (teks jawaban singkat padat).\n"
            . "   - 'uraian': array objek berisi 'soal', 'kunci' (penjelasan/rubrik penskoran jawaban uraian).\n"
            . "3. Jangan sertakan kunci atau tipe soal yang jumlahnya 0 (kembalikan array kosong []).\n"
            . "4. Untuk rumus Matematika/Fisika/Kimia, WAJIB gunakan simbol Unicode yang rapi dan langsung terbaca di Microsoft Word (contoh: pangkat ² ³ ⁴ ⁻¹ ⁻², perkalian ×, pembagian ÷, akar √, pecahan a/b, ≤, ≥, ≠, π, °). JANGAN gunakan sintaks LaTeX mentah seperti \\(...\\), \\frac{...}, atau \\cdot agar JSON valid dan langsung terbaca bersih di Word/CBT.\n";

        if ($includeMedia) {
            $prompt .= "\n5. STIMULUS VISUAL (GAMBAR / GRAFIK / DIAGRAM & TABEL):\n"
                . "   Setiap objek soal BOLEH (dan sangat dianjurkan pada sekitar 30%-40% soal) dilengkapi salah satu field opsional berikut agar soal tidak monoton hanya teks:\n"
                . "   a) 'gambar_svg' (string kode SVG valid 100%) + opsional 'gambar_keterangan' (caption singkat):\n"
                . "      - Gunakan untuk: grafik fungsi & bidang Kartesius (Matematika), skema anatomi organ berlabel panah angka 1/2/3/4 atau huruf A/B/C/D (Biologi, misal jantung, paru-paru, sel, rantai makanan), penampang lapisan tanah/siklus air/peta skematik (Geografi), rangkaian listrik/gaya/grafik v-t (Fisika), bangun geometri berlabel ukuran, atau diagram batang/lingkaran.\n"
                . "      - Aturan SVG WAJIB: gunakan xmlns=\"http://www.w3.org/2000/svg\" dan viewBox=\"0 0 600 360\" (atau proporsional), latar belakang bersih, warna edukatif yang kontras & jelas, font-family=\"DejaVu Sans, sans-serif\", font-size minimal 13px agar terbaca tajam, pastikan posisi teks label TIDAK menumpuk/memotong garis panah (beri jarak minimal 10px dengan text-anchor=\"end\" di kiri panah dan text-anchor=\"start\" di kanan panah), pastikan arah panah serta angka/label 100% akurat secara ilmiah & matematis, TANPA <script>, TANPA <foreignObject>, TANPA URL gambar eksternal.\n"
                . "   b) 'tabel' (objek {\"header\": [\"Kolom 1\", \"Kolom 2\"], \"rows\": [[\"Val 1\", \"Val 2\"], ...]}):\n"
                . "      - Gunakan untuk soal berbasis data statistik, hasil pengamatan praktikum, jadwal, perbandingan konsep, atau tabel nilai fungsi.\n"
                . "   - Bila sebuah soal memiliki 'gambar_svg' atau 'tabel', teks 'soal' WAJIB merujuk langsung ke gambar/tabel tersebut (misal: \"Perhatikan gambar diagram/grafik di atas! ...\" atau \"Berdasarkan tabel di atas, ...\").\n";
        }

        if ($isReligious) {
            $prompt .= "\nKHUSUS MATERI KEAGAMAAN / PAI / BAHASA ARAB:\n"
                . "- WAJIB sertakan dalil ayat Al-Qur'an, Hadits, atau kalimat Arab berharakat (tasykil) lengkap dalam encoding UTF-8 asli yang akurat sesuai materi & topik.\n"
                . "- PENTING: Letakkan setiap kutipan teks Arab (ayat/hadits) pada BARIS TERSENDIRI menggunakan karakter newline (\\n) terpisah dari kalimat pertanyaan Bahasa Indonesia di atas/bawahnya, agar otomatis diformat rata kanan (RTL) dan ukuran besar di Word & CBT.\n";
        }

        return $prompt;
    }

    /**
     * Membangun User Prompt berdasarkan parameter request guru.
     */
    protected function buildUserPrompt(array $p): string
    {
        $opsiDesc = $p['opsi_pg'] == 3 ? "3 Opsi (A, B, C)" : ($p['opsi_pg'] == 4 ? "4 Opsi (A, B, C, D)" : "5 Opsi (A, B, C, D, E)");
        $totalBatchSoal = (int)$p['jml_pg'] + (int)$p['jml_kompleks'] + (int)$p['jml_jodoh'] + (int)$p['jml_isian'] + (int)$p['jml_uraian'];

        $msg = "Buatkan bank soal ujian dengan ketentuan berikut:\n"
            . "- Mata Pelajaran : {$p['mapel']}\n"
            . "- Tingkat/Level   : Kelas {$p['level']}\n"
            . "- Kategori Agama : {$p['mapel_agama']}\n"
            . "- Topik / Materi : {$p['topik']}\n"
            . "- Catatan Khusus : {$p['catatan']}\n\n"
            . "KOMPOSISI JUMLAH SOAL YANG HARUS DIBUAT:\n"
            . "1. Pilihan Ganda Tunggal : {$p['jml_pg']} butir (format {$opsiDesc})\n"
            . "2. Pilihan Ganda Kompleks: {$p['jml_kompleks']} butir (minimal 2 jawaban benar per nomor)\n"
            . "3. Menjodohkan           : {$p['jml_jodoh']} butir (tiap nomor minimal 3 baris pernyataan dan 3-5 kolom pilihan)\n"
            . "4. Isian Singkat         : {$p['jml_isian']} butir (jawaban pasti dan spesifik)\n"
            . "5. Uraian / Essai        : {$p['jml_uraian']} butir (analisis mendalam)\n\n";

        if (!empty($p['include_media']) && $totalBatchSoal >= 2) {
            $minVisual = max(1, (int)round($totalBatchSoal * 0.35));
            $msg .= "KOMBINASI MEDIA VISUAL WAJIB:\n"
                . "- Pada paket ini, buat minimal {$minVisual} soal yang dilengkapi stimulus visual yang relevan dengan mata pelajaran {$p['mapel']} dan topik \"{$p['topik']}\": kombinasi antara soal bergambar ('gambar_svg' berupa grafik Kartesius/diagram/ilustrasi ilmiah berlabel panah) dan soal bertabel ('tabel').\n"
                . "- Pastikan gambar SVG rapi, jelas, akurat secara ilmiah, dan pertanyaan soal benar-benar menguji pemahaman siswa terhadap gambar/tabel tersebut.\n\n";
        }

        if (!empty($p['is_religious'])) {
            $msg .= "KEBUTUHAN TEKS ARAB BERHARAKAT:\n"
                . "- Sertakan potongan ayat Al-Qur'an atau Hadits berharakat lengkap UTF-8 pada soal-soal yang sesuai topik (letakkan teks Arab pada baris tersendiri dengan \\n).\n\n";
        }

        $msg .= "Pastikan jumlah butir soal persis sama dengan yang diminta di atas. Keluarkan dalam format JSON yang valid.";

        if (!empty($p['total_batches']) && (int)$p['total_batches'] > 1) {
            $msg .= "\n\nCATATAN BATCH ({$p['batch_num']}/{$p['total_batches']}):";
            $msg .= "\nIni adalah bagian ke-{$p['batch_num']} dari {$p['total_batches']} paket soal. Buat soal yang variatif dan TIDAK BOLEH mengulang soal yang sudah ada.";
            if (!empty($p['avoid_previews'])) {
                $msg .= "\nRingkasan soal yang sudah dibuat sebelumnya (WAJIB berbeda dari ini):\n- " . implode("\n- ", $p['avoid_previews']);
            }
        }

        return $msg;
    }
}
