<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Ai_exception.php';
require_once __DIR__ . '/Ai_authorization.php';
require_once __DIR__ . '/Nos_ai_branding.php';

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
        if (!$this->ci->db->field_exists('daily_limit_per_user','ai_settings')) {
            $this->ci->db->query("ALTER TABLE `ai_settings` ADD COLUMN `daily_limit_per_user` INT UNSIGNED NOT NULL DEFAULT 40");
        }
    }

    public function settings($user): array
    {
        $this->auth->assertManager($user);
        $config = $this->ci->ai_client->getActiveConfig();
        $managed = isset($this->ci->saas_ai) ? $this->ci->saas_ai->isManagedMode() : false;
        $usageLogs = isset($this->ci->saas_ai) ? $this->ci->saas_ai->getUsageLogs(50) : [];
        $publicUsageLogs = array_map(static function ($row) {
            return [
                'id' => (int)$row->id,
                'provider' => Nos_ai_branding::providerLabel($row->provider),
                'model' => Nos_ai_branding::modelLabel($row->provider, $row->model),
                'credits_used' => (int)$row->credits_used,
                'ym' => (string)$row->ym,
                'created_at' => (string)$row->created_at,
            ];
        }, $usageLogs);
        return [
            'engine_label' => Nos_ai_branding::engineLabel(),
            'provider' => Nos_ai_branding::publicProvider($config['provider']),
            'provider_label' => Nos_ai_branding::providerLabel($config['provider']),
            'api_url' => $managed ? '' : $config['api_url'],
            'model' => Nos_ai_branding::modelLabel($config['provider'], $config['model']),
            'timeout' => $config['timeout'],
            'mode' => $managed ? 'managed' : 'byok',
            'has_api_key' => !MantaAiClient::isPlaceholderKey($config['api_key']),
            'masked_api_key' => $managed ? '' : MantaAiClient::maskApiKey($config['api_key']),
            'presets' => Nos_ai_branding::presets(),
            'quota' => isset($this->ci->saas_ai) ? $this->ci->saas_ai->getQuotaSummary() : null,
            'daily_limit_per_user' => (int)(($row=$this->ci->db->get_where('ai_settings',['tenant_code'=>defined('NOS_TENANT_CODE')?(string)NOS_TENANT_CODE:'default'])->row())?$row->daily_limit_per_user??40:40),
            'usage_logs' => $publicUsageLogs,
        ];
    }

    public function saveSettings($user, array $input): array
    {
        $this->auth->assertManager($user);
        $dailyLimit=(int)($input['daily_limit_per_user']??40);
        if($dailyLimit<0)$dailyLimit=0;
        if($dailyLimit>1000)$dailyLimit=1000;
        $tenantCode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'default';
        if (isset($this->ci->saas_ai) && $this->ci->saas_ai->isManagedMode()) {
            if(array_diff(array_keys($input),['daily_limit_per_user'])||!array_key_exists('daily_limit_per_user',$input)){
                throw new Ai_exception('Konfigurasi AI bersama tidak dapat diubah pada mode Managed.',403);
            }
            $existing=$this->ci->db->get_where('ai_settings',['tenant_code'=>$tenantCode])->row();
            if($existing){
                $this->ci->db->where('tenant_code',$tenantCode)->update('ai_settings',[
                    'daily_limit_per_user'=>$dailyLimit,
                    'updated_at'=>date('Y-m-d H:i:s'),
                ]);
            }else{
                $this->ci->db->insert('ai_settings',[
                    'tenant_code'=>$tenantCode,
                    'provider'=>'mantahost',
                    'api_url'=>'',
                    'api_key'=>null,
                    'model'=>'',
                    'timeout'=>180,
                    'daily_limit_per_user'=>$dailyLimit,
                ]);
            }
            $config=$this->ci->ai_client->getActiveConfig();
            return [
                'engine_label'=>Nos_ai_branding::engineLabel(),
                'provider'=>Nos_ai_branding::publicProvider($config['provider']),
                'provider_label'=>Nos_ai_branding::providerLabel($config['provider']),
                'model'=>Nos_ai_branding::modelLabel($config['provider'],$config['model']),
                'has_api_key'=>!MantaAiClient::isPlaceholderKey($config['api_key']),
                'masked_api_key'=>'',
                'daily_limit_per_user'=>$dailyLimit,
            ];
        }
        $presets = MantaAiClient::getProviderPresets();
        $provider = Nos_ai_branding::internalProvider($input['ai_provider'] ?? 'openai');
        if ($provider === 'mantahost') {
            throw new Ai_exception('NOS Managed AI Cloud hanya tersedia pada mode Managed. Pilih provider BYOK atau gunakan Custom OpenAI-Compatible.');
        }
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
        $dailyLimit=(int)($input['daily_limit_per_user']??40);
        if($dailyLimit<0)$dailyLimit=0;
        if($dailyLimit>1000)$dailyLimit=1000;
        $this->ci->db->replace('ai_settings', [
            'tenant_code' => $tenantCode,
            'provider' => $provider,
            'api_url' => $apiUrl,
            'api_key' => $finalKey,
            'model' => $model,
            'timeout' => $timeout,
            'daily_limit_per_user' => $dailyLimit,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return [
            'engine_label' => Nos_ai_branding::engineLabel(),
            'provider' => Nos_ai_branding::publicProvider($provider),
            'provider_label' => Nos_ai_branding::providerLabel($provider),
            'model' => Nos_ai_branding::modelLabel($provider, $model),
            'has_api_key' => !MantaAiClient::isPlaceholderKey($finalKey),
            'masked_api_key' => MantaAiClient::maskApiKey($finalKey),
        ];
    }

    public function testConnection($user, array $input): array
    {
        $this->auth->assertManager($user);
        $current = $this->ci->ai_client->getActiveConfig();
        $provider = Nos_ai_branding::internalProvider($input['ai_provider'] ?? $current['provider']);
        $key = trim((string)($input['ai_api_key'] ?? ''));
        $result = $this->ci->ai_client->testConnection([
            'provider' => $provider,
            'api_url' => ($input['ai_api_url'] ?? '') !== '' ? $input['ai_api_url'] : $current['api_url'],
            'api_key' => $key !== '' ? $key : $current['api_key'],
            'model' => ($input['ai_model'] ?? '') !== '' ? $input['ai_model'] : $current['model'],
        ]);
        $result['model'] = Nos_ai_branding::modelLabel($provider, $result['model'] ?? ($input['ai_model'] ?? $current['model']));
        return $result;
    }

    public function fetchModels($user, array $input): array
    {
        $this->auth->assertManager($user);
        $current = $this->ci->ai_client->getActiveConfig();
        $provider = Nos_ai_branding::internalProvider($input['ai_provider'] ?? $current['provider']);
        $key = trim((string)($input['ai_api_key'] ?? ''));
        $models = $this->ci->ai_client->fetchAvailableModels([
            'provider' => $provider,
            'api_url' => ($input['ai_api_url'] ?? '') !== '' ? $input['ai_api_url'] : $current['api_url'],
            'api_key' => $key !== '' ? $key : $current['api_key'],
        ]);
        if (Nos_ai_branding::isManagedProvider($provider)) {
            $models = array_values(array_unique(array_map(static function ($model) {
                return Nos_ai_branding::modelLabel('nos_managed', $model);
            }, $models)));
        }
        return ['engine_label' => Nos_ai_branding::engineLabel(), 'models' => $models];
    }
}
