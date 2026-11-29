<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';
require_once __DIR__ . '/Ai_authorization.php';

/** Tenant AI settings, BYOK key masking, quota and usage monitoring. */
class Ai_settings_service
{
    protected $ci;
    protected $auth;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->auth = $this->ci->ai_auth;
        $this->ensureTable();
    }

    protected function ensureTable(): void
    {
        $this->ci->db->query("CREATE TABLE IF NOT EXISTS `ai_settings` (
            `tenant_code` VARCHAR(40) NOT NULL,
            `provider` VARCHAR(40) NOT NULL DEFAULT 'mantahost',
            `api_url` VARCHAR(255) NOT NULL,
            `api_key` TEXT NULL,
            `model` VARCHAR(120) NOT NULL,
            `timeout` INT NOT NULL DEFAULT 180,
            `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`tenant_code`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function settings($user): array
    {
        $this->auth->assertManager($user);
        $config = $this->ci->ai_client->getActiveConfig();
        $managed = isset($this->ci->saas_ai) ? $this->ci->saas_ai->isManagedMode() : false;
        return [
            'provider' => $config['provider'],
            'api_url' => $config['api_url'],
            'model' => $config['model'],
            'timeout' => $config['timeout'],
            'mode' => $managed ? 'managed' : 'byok',
            'has_api_key' => !MantaAiClient::isPlaceholderKey($config['api_key']),
            'masked_api_key' => MantaAiClient::maskApiKey($config['api_key']),
            'presets' => MantaAiClient::getProviderPresets(),
            'quota' => isset($this->ci->saas_ai) ? $this->ci->saas_ai->getQuotaSummary() : null,
            'usage_logs' => isset($this->ci->saas_ai) ? $this->ci->saas_ai->getUsageLogs(50) : [],
        ];
    }

    public function saveSettings($user, array $input): array
    {
        $this->auth->assertManager($user);
        if (isset($this->ci->saas_ai) && $this->ci->saas_ai->isManagedMode()) {
            throw new Ai_exception('Mode Managed AI aktif. Konfigurasi provider dikelola oleh NOS SaaS.', 403, 'FORBIDDEN');
        }
        $presets = MantaAiClient::getProviderPresets();
        $provider = trim((string)($input['ai_provider'] ?? 'mantahost'));
        if (!isset($presets[$provider])) $provider = 'custom';
        $apiUrl = trim((string)($input['ai_api_url'] ?? ''));
        $model = trim((string)($input['ai_model'] ?? ''));
        $scheme = strtolower((string)parse_url($apiUrl, PHP_URL_SCHEME));
        if ($apiUrl === '' || !filter_var($apiUrl, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
            throw new Ai_exception('URL endpoint AI harus valid dan menggunakan http/https.');
        }
        if ($model === '') throw new Ai_exception('Nama model AI wajib diisi.');
        $current = $this->ci->ai_client->getActiveConfig();
        $newKey = trim((string)($input['ai_api_key'] ?? ''));
        $clear = !empty($input['clear_api_key']);
        $finalKey = $clear ? '' : ($newKey !== '' ? $newKey : $current['api_key']);
        if ($provider !== 'custom' && MantaAiClient::isPlaceholderKey($finalKey)) throw new Ai_exception('API key wajib diisi untuk provider ini.');
        $timeout = (int)($input['ai_timeout'] ?? $current['timeout']);
        if ($timeout < 30 || $timeout > 600) $timeout = 180;
        $tenantCode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'default';
        $this->ci->db->replace('ai_settings', [
            'tenant_code' => $tenantCode,
            'provider' => $provider,
            'api_url' => $apiUrl,
            'api_key' => $finalKey,
            'model' => $model,
            'timeout' => $timeout,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return [
            'provider' => $provider, 'model' => $model, 'has_api_key' => !MantaAiClient::isPlaceholderKey($finalKey),
            'masked_api_key' => MantaAiClient::maskApiKey($finalKey),
        ];
    }

    public function testConnection($user, array $input): array
    {
        $this->auth->assertManager($user);
        $current = $this->ci->ai_client->getActiveConfig();
        $key = trim((string)($input['ai_api_key'] ?? ''));
        return $this->ci->ai_client->testConnection([
            'provider' => $input['ai_provider'] ?? $current['provider'],
            'api_url' => ($input['ai_api_url'] ?? '') !== '' ? $input['ai_api_url'] : $current['api_url'],
            'api_key' => $key !== '' ? $key : $current['api_key'],
            'model' => ($input['ai_model'] ?? '') !== '' ? $input['ai_model'] : $current['model'],
        ]);
    }

    public function fetchModels($user, array $input): array
    {
        $this->auth->assertManager($user);
        $current = $this->ci->ai_client->getActiveConfig();
        $key = trim((string)($input['ai_api_key'] ?? ''));
        return ['models' => $this->ci->ai_client->fetchAvailableModels([
            'provider' => $input['ai_provider'] ?? $current['provider'],
            'api_url' => ($input['ai_api_url'] ?? '') !== '' ? $input['ai_api_url'] : $current['api_url'],
            'api_key' => $key !== '' ? $key : $current['api_key'],
        ])];
    }
}
