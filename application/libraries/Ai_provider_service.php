<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Ai_provider_service — Multi-provider AI abstraction layer for RYU.
 *
 * Supported providers: gemini (active), openai (stub), anthropic (stub).
 * Never lock into a single provider — all provider names are dispatched here only.
 *
 * API key is read from getenv('NOS_GEMINI_API_KEY') — never hardcoded.
 */
class Ai_provider_service
{
    protected $ci;
    protected $master;

    public function __construct()
    {
        $this->ci =& get_instance();
        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';
        $db   = defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master';
        $this->master = $this->ci->load->database([
            'dsn'      => '',
            'hostname' => $host,
            'username' => $user,
            'password' => $pass,
            'database' => $db,
            'dbdriver' => 'mysqli',
            'dbprefix' => '',
            'pconnect' => FALSE,
            'db_debug' => FALSE,
            'char_set' => 'utf8mb4',
            'dbcollat' => 'utf8mb4_unicode_ci',
        ], true);
        $this->ensureRyuConfigTable();
    }

    protected function ensureRyuConfigTable(): void
    {
        $this->master->query("CREATE TABLE IF NOT EXISTS saas_ryu_config (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            config_key VARCHAR(100) NOT NULL,
            config_value TEXT,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_ryu_config_key (config_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Seed defaults (INSERT IGNORE = idempotent)
        $this->master->query(
            "INSERT IGNORE INTO saas_ryu_config (config_key, config_value) VALUES (?, ?)",
            ['ai_default_provider', 'gemini']
        );
        $this->master->query(
            "INSERT IGNORE INTO saas_ryu_config (config_key, config_value) VALUES (?, ?)",
            ['ai_gemini_model', 'gemini-1.5-flash']
        );
    }

    /**
     * Return the active AI provider name.
     * Priority: saas_ryu_config DB → env NOS_AI_DEFAULT_PROVIDER → 'gemini'.
     */
    public function getActiveProvider(): string
    {
        try {
            $row = $this->master->get_where('saas_ryu_config', ['config_key' => 'ai_default_provider'])->row();
            if ($row && !empty($row->config_value)) {
                return (string) $row->config_value;
            }
        } catch (Throwable $e) {
            log_message('error', 'Ai_provider_service::getActiveProvider DB error: ' . $e->getMessage());
        }
        $envProvider = getenv('NOS_AI_DEFAULT_PROVIDER');
        if ($envProvider) {
            return (string) $envProvider;
        }
        return 'gemini';
    }

    /**
     * Return the model name for the given provider.
     */
    public function getModelForProvider(string $provider): string
    {
        switch ($provider) {
            case 'gemini':
                try {
                    $row = $this->master->get_where('saas_ryu_config', ['config_key' => 'ai_gemini_model'])->row();
                    if ($row && !empty($row->config_value)) {
                        return (string) $row->config_value;
                    }
                } catch (Throwable $e) {
                    // fall through to default
                }
                return 'gemini-1.5-flash';
            case 'openai':
                return 'gpt-4o-mini';
            case 'anthropic':
                return 'claude-3-haiku-20240307';
            default:
                return 'gemini-1.5-flash';
        }
    }

    /**
     * Estimate token count for a string (approximation: 1 token ≈ 4 chars).
     */
    public function countTokens(string $text): int
    {
        if ($text === '') {
            return 0;
        }
        return (int) ceil(strlen($text) / 4);
    }

    /**
     * Send a chat message to the active provider.
     * Returns response string; never throws — returns friendly fallback on any failure.
     *
     * @param string   $prompt       User's message
     * @param array    $context      School context data (optional)
     * @param string   $systemPrompt System/persona instruction (optional)
     */
    public function chat(string $prompt, array $context = [], string $systemPrompt = ''): string
    {
        $provider = $this->getActiveProvider();
        try {
            switch ($provider) {
                case 'gemini':
                    return $this->_chatGemini($prompt, $context, $systemPrompt);
                case 'openai':
                    return $this->_chatOpenai($prompt, $context, $systemPrompt);
                case 'anthropic':
                    return $this->_chatAnthropic($prompt, $context, $systemPrompt);
                default:
                    return $this->_chatGemini($prompt, $context, $systemPrompt);
            }
        } catch (Throwable $e) {
            log_message('error', 'Ai_provider_service::chat provider=' . $provider . ' error: ' . $e->getMessage());
            return '[RYU tidak tersedia saat ini. Silakan coba lagi.]';
        }
    }

    // -------------------------------------------------------------------------
    // Provider implementations
    // -------------------------------------------------------------------------

    protected function _chatGemini(string $prompt, array $context, string $systemPrompt): string
    {
        $apiKey = getenv('NOS_GEMINI_API_KEY');
        if (!$apiKey) {
            return '[RYU tidak tersedia saat ini. Silakan coba lagi.]';
        }

        $model    = $this->getModelForProvider('gemini');
        $endpoint = 'https://generativelanguage.googleapis.com/v1beta/models/'
            . rawurlencode($model)
            . ':generateContent?key='
            . rawurlencode($apiKey);

        // Build full user text: system prompt + context + user message
        $fullText = '';
        if ($systemPrompt !== '') {
            $fullText .= $systemPrompt . "\n\n";
        }
        if (!empty($context)) {
            $fullText .= "Konteks sekolah:\n" . json_encode($context, JSON_UNESCAPED_UNICODE) . "\n\n";
        }
        $fullText .= $prompt;

        $body = json_encode([
            'contents' => [
                ['parts' => [['text' => $fullText]]],
            ],
        ]);

        $response = $this->_curlPost($endpoint, $body, 30);
        if ($response === false) {
            // Retry once on timeout/failure
            $response = $this->_curlPost($endpoint, $body, 30);
        }
        if ($response === false) {
            return '[RYU tidak tersedia saat ini.]';
        }

        $data = json_decode($response, true);
        $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if ($text === null || $text === '') {
            return '[RYU tidak tersedia saat ini.]';
        }
        return (string) $text;
    }

    protected function _chatOpenai(string $prompt, array $context, string $systemPrompt): string
    {
        return '[Provider OpenAI belum dikonfigurasi]';
    }

    protected function _chatAnthropic(string $prompt, array $context, string $systemPrompt): string
    {
        return '[Provider Anthropic belum dikonfigurasi]';
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Execute a JSON POST via cURL. Returns response body string or false on failure.
     */
    protected function _curlPost(string $url, string $body, int $timeoutSeconds): string|false
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_TIMEOUT        => $timeoutSeconds,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $result = curl_exec($ch);
        $err    = curl_error($ch);
        $http   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($err || $http < 200 || $http >= 300) {
            log_message('error', 'Ai_provider_service::_curlPost HTTP=' . $http . ' curl_error=' . $err);
            return false;
        }
        return $result;
    }
}
