<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * WhatsappGateway — Multi-Mode WhatsApp Dispatcher & Self-Hosted Bridge Controller
 * Modes:
 *  1. app_only           — NOS Parent Portal only (WA skipped/logged)
 *  2. self_hosted_bridge — Local Node.js Baileys WhatsApp Web Bridge (127.0.0.1:3105, Rp 0/month)
 *  3. cloud_api          — Paid WA Gateway (Fonnte, Wablas, WooWA, or Custom HTTP Webhook)
 */
class WhatsappGateway
{
    private const OWNER_RECOVERY_BRIDGE_TENANT = 'nos_owner_recovery';

    protected $CI;

    public function __construct()
    {
        $this->CI =& get_instance();
    }

    public function getConfig()
    {
        return $this->CI->db->get_where('wa_config', ['id' => 1])->row();
    }

    private function bridgeBaseUrl($cfg = null)
    {
        $cfg  = $cfg ?: $this->getConfig();
        $host = ($cfg && !empty($cfg->bridge_host)) ? $cfg->bridge_host : '127.0.0.1';
        $port = ($cfg && (int)$cfg->bridge_port > 0) ? (int)$cfg->bridge_port : 3105;
        return "http://{$host}:{$port}";
    }

    private function currentTenant()
    {
        return defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'mabojongjati';
    }

    private function bridgeSecret($cfg = null)
    {
        $secret = '';
        if (defined('NOS_WA_BRIDGE_SECRET') && trim((string)NOS_WA_BRIDGE_SECRET) !== '') {
            $secret = trim((string)NOS_WA_BRIDGE_SECRET);
        } elseif (defined('WA_BRIDGE_SECRET') && trim((string)WA_BRIDGE_SECRET) !== '') {
            $secret = trim((string)WA_BRIDGE_SECRET);
        } else {
            $secret = trim((string)(getenv('NOS_WA_BRIDGE_SECRET') ?: getenv('WA_BRIDGE_SECRET') ?: ($cfg->bridge_secret ?? '')));
        }
        if ($secret === '') {
            $envPath = FCPATH . '.env';
            $contents = is_readable($envPath) ? file_get_contents($envPath) : false;
            if ($contents !== false) $secret = self::extractBridgeSecretFromEnv($contents);
        }
        if (strlen($secret) < 16) throw new RuntimeException('Secret WA Bridge belum dikonfigurasi dengan benar.');
        return $secret;
    }

    protected static function extractBridgeSecretFromEnv(string $contents): string
    {
        if (!preg_match('/^\s*(?:export\s+)?(?:NOS_WA_BRIDGE_SECRET|WA_BRIDGE_SECRET)\s*=\s*(.*?)\s*$/m', $contents, $match)) {
            return '';
        }
        $secret = trim((string)$match[1]);
        if (strlen($secret) >= 2
            && (($secret[0] === '"' && substr($secret, -1) === '"')
                || ($secret[0] === "'" && substr($secret, -1) === "'"))) {
            $secret = substr($secret, 1, -1);
        }
        return trim($secret);
    }

    private function bridgeHeaders($cfg = null, bool $json = false)
    {
        $headers = ['X-Bridge-Secret: ' . $this->bridgeSecret($cfg)];
        if ($json) $headers[] = 'Content-Type: application/json';
        return $headers;
    }

    private function ownerRecoveryBridgeConfig(): object
    {
        $host = trim((string)(getenv('NOS_WA_BRIDGE_HOST') ?: getenv('WA_BRIDGE_HOST') ?: '127.0.0.1'));
        $port = (int)(getenv('NOS_WA_BRIDGE_PORT') ?: getenv('WA_BRIDGE_PORT') ?: 3105);
        if (!preg_match('/^[a-zA-Z0-9._:-]+$/', $host) || $port < 1 || $port > 65535) {
            throw new RuntimeException('Alamat WA Bridge tidak valid.');
        }
        return (object)['bridge_host' => $host, 'bridge_port' => $port];
    }

    protected function ownerRecoveryBridgeRequest(string $method, string $endpoint, array $payload = []): array
    {
        if (!function_exists('curl_init')) throw new RuntimeException('cURL tidak tersedia untuk WA Bridge.');
        $cfg = $this->ownerRecoveryBridgeConfig();
        $ch = curl_init($this->bridgeBaseUrl($cfg) . $endpoint);
        if ($ch === false) throw new RuntimeException('Koneksi ke WA Bridge gagal disiapkan.');
        $options = [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_HTTPHEADER => $this->bridgeHeaders($cfg, $method !== 'GET'),
        ];
        if ($method !== 'GET') {
            $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        }
        curl_setopt_array($ch, $options);
        $raw = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false) throw new RuntimeException('WA Bridge tidak merespons.');
        $data = json_decode((string)$raw, true);
        return ['http_status' => $code, 'data' => is_array($data) ? $data : []];
    }

    public function ownerRecoveryBridgeStatus(): array
    {
        $response = $this->ownerRecoveryBridgeRequest(
            'GET',
            '/status?tenant=' . rawurlencode(self::OWNER_RECOVERY_BRIDGE_TENANT)
        );
        $data = $response['data'] ?? [];
        if ((int)($response['http_status'] ?? 0) !== 200 || empty($data['ok'])) {
            throw new RuntimeException('Status kanal pemulihan WhatsApp tidak tersedia.');
        }
        $state = (string)($data['state'] ?? '');
        if (!in_array($state, ['idle', 'connecting', 'qr_ready', 'connected', 'disconnected'], true)) {
            throw new RuntimeException('Status kanal pemulihan WhatsApp tidak valid.');
        }
        $qr = null;
        if ($state === 'qr_ready') {
            if (!is_string($data['qr'] ?? null) || trim($data['qr']) === '' || strlen($data['qr']) > 4096) {
                throw new RuntimeException('QR kanal pemulihan WhatsApp tidak valid.');
            }
            $qr = $data['qr'];
        }
        return ['state' => $state, 'qr' => $qr];
    }

    public function startOwnerRecoveryBridge(): void
    {
        $response = $this->ownerRecoveryBridgeRequest('POST', '/connect', [
            'tenant' => self::OWNER_RECOVERY_BRIDGE_TENANT,
        ]);
        if ((int)($response['http_status'] ?? 0) !== 200 || empty($response['data']['ok'])) {
            throw new RuntimeException('Kanal pemulihan WhatsApp gagal dimulai.');
        }
    }

    public function sendOwnerRecoveryOtp(string $phone, string $message): void
    {
        if (!preg_match('/^628[0-9]{7,12}$/', $phone) || trim($message) === '') {
            throw new RuntimeException('Tujuan atau isi kode OTP tidak valid.');
        }
        $response = $this->ownerRecoveryBridgeRequest('POST', '/send', [
            'tenant' => self::OWNER_RECOVERY_BRIDGE_TENANT,
            'to' => $phone,
            'message' => $message,
        ]);
        if ((int)($response['http_status'] ?? 0) !== 200 || empty($response['data']['ok'])) {
            throw new RuntimeException('WA Bridge gagal mengirim kode OTP.');
        }
    }

    public function getBridgeStatus()
    {
        $cfg = $this->getConfig();
        $url = $this->bridgeBaseUrl($cfg) . '/status?tenant=' . urlencode($this->currentTenant());
        try {
            $headers = $this->bridgeHeaders($cfg);
        } catch (RuntimeException $e) {
            return [
                'ok' => false,
                'running' => false,
                'state' => 'stopped',
                'qr' => null,
                'user' => null,
                'last_error' => $e->getMessage(),
            ];
        }
        $ch  = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200 && $raw) {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $json['running'] = true;
                return $json;
            }
        }
        if ($code === 401) {
            return [
                'ok' => false,
                'running' => false,
                'state' => 'unauthorized',
                'qr' => null,
                'user' => null,
                'last_error' => 'Secret WA Bridge tidak cocok.',
            ];
        }
        return [
            'ok'         => false,
            'running'    => false,
            'state'      => 'stopped',
            'qr'         => null,
            'user'       => null,
            'last_error' => 'Service WA Mandiri belum dijalankan.',
        ];
    }

    public function ensureBridgeDaemonRunning()
    {
        $st = $this->getBridgeStatus();
        if (!empty($st['running'])) {
            return $st;
        }
        $script = FCPATH . 'wa_bridge/server.js';
        $log    = FCPATH . 'wa_bridge/bridge.log';
        if (is_file($script)) {
            $cmd = 'nohup /usr/bin/node ' . escapeshellarg($script) . ' >> ' . escapeshellarg($log) . ' 2>&1 &';
            @exec($cmd);
            usleep(600000); // wait 0.6s for HTTP server listen
        }
        return $this->getBridgeStatus();
    }

    public function bridgeAction($action)
    {
        $this->ensureBridgeDaemonRunning();
        $endpoint = $action === 'logout' ? '/logout' : '/connect';
        $cfg = $this->getConfig();
        $ch = curl_init($this->bridgeBaseUrl($cfg) . $endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode(['tenant' => $this->currentTenant()]),
            CURLOPT_HTTPHEADER     => $this->bridgeHeaders($cfg, true),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 5,
        ]);
        $raw = curl_exec($ch);
        curl_close($ch);
        $res = $raw ? json_decode($raw, true) : null;
        usleep(400000);
        return [
            'action_result' => $res,
            'status'        => $this->getBridgeStatus(),
        ];
    }

    /**
     * Send a single WhatsApp message through the currently configured mode.
     */
    public function sendDirect($phone, $message, $cfg = null)
    {
        $cfg  = $cfg ?: $this->getConfig();
        $mode = $cfg ? $cfg->mode : 'app_only';

        if ($mode === 'sandbox' || ($mode === 'cloud_api' && ($cfg->provider ?? '') === 'sandbox')) {
            return [
                'ok' => true,
                'mode' => 'sandbox',
                'provider_message_id' => 'sandbox_' . bin2hex(random_bytes(8)),
                'response' => '{"sandbox":true,"status":"accepted"}',
            ];
        }

        if ($mode === 'app_only') {
            return [
                'ok'    => false,
                'skip'  => true,
                'mode'  => 'app_only',
                'error' => 'Mode pengiriman diatur ke Hanya Aplikasi NOS Parent (WA Nonaktif).',
            ];
        }

        if ($mode === 'self_hosted_bridge') {
            return $this->sendViaSelfHostedBridge($phone, $message, $cfg);
        }

        return $this->sendViaCloudApi($phone, $message, $cfg);
    }

    /**
     * Test connection to the configured WhatsApp provider without leaking credentials.
     */
    public function testConnection($cfg = null): array
    {
        $cfg = $cfg ?: $this->getConfig();
        $mode = $cfg ? (string)$cfg->mode : 'app_only';
        $provider = $cfg ? (string)($cfg->provider ?? 'fonnte') : 'fonnte';

        if ($mode === 'sandbox' || ($mode === 'cloud_api' && $provider === 'sandbox')) {
            return ['ok' => true, 'mode' => 'sandbox', 'provider' => 'sandbox', 'status' => 'connected', 'message' => 'Mode Sandbox aktif (pesan disimulasikan tanpa mengirim ke WhatsApp nyata).'];
        }
        if ($mode === 'app_only') {
            return ['ok' => false, 'mode' => 'app_only', 'provider' => $provider, 'status' => 'disabled', 'message' => 'Pengiriman WhatsApp nonaktif (mode app_only).'];
        }
        if ($mode === 'self_hosted_bridge') {
            $st = $this->getBridgeStatus();
            return [
                'ok' => !empty($st['running']) && in_array(($st['state'] ?? ''), ['connected', 'open'], true),
                'mode' => 'self_hosted_bridge',
                'provider' => 'self_hosted_bridge',
                'status' => $st['state'] ?? 'stopped',
                'message' => !empty($st['running']) ? ('Bridge status: ' . ($st['state'] ?? 'unknown')) : ($st['last_error'] ?? 'Bridge tidak berjalan.'),
            ];
        }

        $token = trim((string)($cfg->api_token ?? ''));
        if ($provider === 'meta_cloud_api') {
            $phoneId = trim((string)($cfg->phone_number_id ?? ''));
            if ($token === '' || $phoneId === '') {
                return ['ok' => false, 'mode' => 'cloud_api', 'provider' => 'meta_cloud_api', 'status' => 'misconfigured', 'message' => 'Access Token dan Phone Number ID Meta WhatsApp Business wajib diisi.'];
            }
            $base = trim((string)($cfg->api_url ?? ''));
            $endpoint = $base !== '' && strpos($base, 'graph.facebook.com') !== false
                ? rtrim(preg_replace('#/messages$#', '', $base), '/')
                : ('https://graph.facebook.com/v20.0/' . rawurlencode($phoneId));
            $ch = curl_init($endpoint . '?fields=id,display_phone_number,verified_name');
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
                CURLOPT_CONNECTTIMEOUT => 4,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $raw = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($raw === false) {
                return ['ok' => false, 'mode' => 'cloud_api', 'provider' => 'meta_cloud_api', 'status' => 'error', 'message' => 'Gagal menghubungi Meta Graph API: ' . $err];
            }
            $json = json_decode($raw, true);
            if ($code >= 200 && $code < 300 && !empty($json['id'])) {
                return [
                    'ok' => true, 'mode' => 'cloud_api', 'provider' => 'meta_cloud_api', 'status' => 'connected',
                    'message' => 'Terhubung ke Meta WhatsApp Business (' . ($json['verified_name'] ?? $json['display_phone_number'] ?? $json['id']) . ').',
                ];
            }
            return ['ok' => false, 'mode' => 'cloud_api', 'provider' => 'meta_cloud_api', 'status' => 'error', 'message' => 'Meta API HTTP ' . $code . ': ' . ($json['error']['message'] ?? 'Verifikasi gagal.')];
        }

        $apiUrl = trim((string)($cfg->api_url ?? ''));
        if ($apiUrl === '' || $token === '') {
            return ['ok' => false, 'mode' => 'cloud_api', 'provider' => $provider, 'status' => 'misconfigured', 'message' => 'API Endpoint dan API Token wajib diisi.'];
        }
        return ['ok' => true, 'mode' => 'cloud_api', 'provider' => $provider, 'status' => 'configured', 'message' => "Konfigurasi provider {$provider} lengkap dan siap mengirim."];
    }

    private function sendViaSelfHostedBridge($phone, $message, $cfg)
    {
        $payload = json_encode(['tenant' => $this->currentTenant(), 'to' => $phone, 'message' => $message], JSON_UNESCAPED_UNICODE);
        $ch = curl_init($this->bridgeBaseUrl($cfg) . '/send');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => $this->bridgeHeaders($cfg, true),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 10,
        ]);
        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'mode' => 'self_hosted_bridge', 'error' => 'Bridge tidak merespons: ' . $err];
        }
        $json = json_decode($raw, true);
        if ($code === 200 && !empty($json['ok'])) {
            return ['ok' => true, 'mode' => 'self_hosted_bridge', 'response' => $raw];
        }
        return [
            'ok'    => false,
            'mode'  => 'self_hosted_bridge',
            'error' => isset($json['error']) ? $json['error'] : ("HTTP {$code}: " . substr((string)$raw, 0, 180)),
        ];
    }

    private function sendViaCloudApi($phone, $message, $cfg)
    {
        $provider = $cfg->provider ?? 'fonnte';
        $apiUrl   = trim((string)($cfg->api_url ?? ''));
        $token    = trim((string)($cfg->api_token ?? ''));

        if ($apiUrl === '' || $token === '') {
            return ['ok' => false, 'mode' => 'cloud_api:' . $provider, 'error' => 'API URL atau API Token WA Gateway belum diisi.'];
        }

        $headers = [];
        $postFields = '';

        if ($provider === 'meta_cloud_api') {
            $phoneId = trim((string)($cfg->phone_number_id ?? ''));
            if ($phoneId === '' || $token === '') {
                return ['ok' => false, 'mode' => 'cloud_api:meta_cloud_api', 'error' => 'Phone Number ID atau Access Token Meta Cloud API belum diisi.'];
            }
            if ($apiUrl === '' || strpos($apiUrl, 'fonnte.com') !== false) {
                $apiUrl = 'https://graph.facebook.com/v20.0/' . rawurlencode($phoneId) . '/messages';
            }
            $headers[] = 'Content-Type: application/json';
            $headers[] = 'Authorization: Bearer ' . $token;
            $postFields = json_encode([
                'messaging_product' => 'whatsapp',
                'recipient_type'    => 'individual',
                'to'                => $phone,
                'type'              => 'text',
                'text'              => ['preview_url' => false, 'body' => $message],
            ], JSON_UNESCAPED_UNICODE);
        } elseif ($provider === 'fonnte') {
            $headers[]  = 'Authorization: ' . $token;
            $postFields = http_build_query([
                'target'      => $phone,
                'message'     => $message,
                'countryCode' => '62',
            ]);
        } elseif ($provider === 'wablas') {
            $headers[]  = 'Authorization: ' . $token;
            $postFields = http_build_query([
                'phone'   => $phone,
                'message' => $message,
            ]);
        } elseif ($provider === 'woowa') {
            $headers[]  = 'Content-Type: application/json';
            $postFields = json_encode([
                'phone_no' => $phone,
                'key'      => $token,
                'message'  => $message,
            ], JSON_UNESCAPED_UNICODE);
        } else {
            // custom_http JSON webhook
            $headers[]  = 'Content-Type: application/json';
            $headers[]  = 'Authorization: Bearer ' . $token;
            $postFields = json_encode([
                'to'      => $phone,
                'target'  => $phone,
                'phone'   => $phone,
                'message' => $message,
                'token'   => $token,
            ], JSON_UNESCAPED_UNICODE);
        }

        $ch = curl_init($apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postFields,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'mode' => 'cloud_api:' . $provider, 'error' => 'cURL Error: ' . $err];
        }
        $json = json_decode($raw, true);
        $isErrorJson = is_array($json) && isset($json['status']) && ($json['status'] === false || $json['status'] === 'error');
        if ($code >= 200 && $code < 300 && !$isErrorJson) {
            $providerMsgId = null;
            if (is_array($json)) {
                if (!empty($json['messages'][0]['id'])) $providerMsgId = (string)$json['messages'][0]['id'];
                elseif (!empty($json['id'][0])) $providerMsgId = (string)$json['id'][0];
                elseif (!empty($json['data']['messages'][0]['id'])) $providerMsgId = (string)$json['data']['messages'][0]['id'];
                elseif (!empty($json['message_id'])) $providerMsgId = (string)$json['message_id'];
            }
            return [
                'ok' => true,
                'mode' => 'cloud_api:' . $provider,
                'provider_message_id' => $providerMsgId,
                'response' => substr((string)$raw, 0, 250),
            ];
        }
        $reason = (is_array($json) && !empty($json['reason'])) ? $json['reason'] : ((is_array($json) && !empty($json['message'])) ? $json['message'] : substr((string)$raw, 0, 180));
        return ['ok' => false, 'mode' => 'cloud_api:' . $provider, 'error' => "HTTP {$code}: {$reason}"];
    }

    /**
     * Process a batch of due messages from wa_outbox.
     */
    public function expandSpintax(string $text): string
    {
        $text=(string)preg_replace_callback('/\{([^{}]+)\}/', static function($m){
            $choices=array_values(array_filter(array_map('trim',explode('|',$m[1]))));if(!$choices)return'';return$choices[random_int(0,count($choices)-1)];
        },$text);
        for($i=0;$i<3;$i++){$next=$this->expandSpintaxOnePass($text);if($next===$text)break;$text=$next;}
        return$text;
    }
    protected function expandSpintaxOnePass(string$text):string
    {
        return(preg_replace_callback('/\{([^{}]+)\}/',static function($m){$choices=array_values(array_filter(array_map('trim',explode('|',$m[1]))));return$choices?($choices[random_int(0,count($choices)-1)]):'';},$text)??$text);
    }
    protected function jitterDelay():void
    {
        $testMode=getenv('NOS_WA_TEST_MODE')==='1';
        if($testMode)return;
        $min=defined('NOS_WA_JITTER_MIN')?(int)constant('NOS_WA_JITTER_MIN'):3;
        $max=defined('NOS_WA_JITTER_MAX')?(int)constant('NOS_WA_JITTER_MAX'):8;
        $min=max(0,min(60,$min));$max=max($min,min(60,$max));
        if($max>0)usleep(random_int($min*1000000,$max*1000000));
    }
    public function processOutboxBatch($limit = 5, $ignoreScheduleTime = false)
    {
        $cfg     = $this->getConfig();
        $maxTry  = $cfg ? max(1, (int)$cfg->maks_percobaan) : 3;

        $this->CI->db->where_in('status', ['antri', 'gagal']);
        $this->CI->db->where('percobaan <', $maxTry);
        if (!$ignoreScheduleTime) {
            $this->CI->db->where('jadwal_kirim <=', date('Y-m-d H:i:s'));
        }
        if ($this->CI->db->field_exists('priority', 'wa_outbox')) {
            $this->CI->db->order_by('priority', 'ASC');
        }
        $rows = $this->CI->db->order_by('jadwal_kirim','ASC')->order_by('id','ASC')->limit((int)$limit)->get('wa_outbox')->result();

        $summary = ['processed' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];
        foreach ($rows as $r) {
            $summary['processed']++;
            $this->CI->db->where('id', (int)$r->id)->update('wa_outbox', ['status' => 'diproses']);

            $message=$this->expandSpintax((string)$r->pesan);
            $this->jitterDelay();
            $res = $this->sendDirect($r->tujuan, $message, $cfg);
            if (!empty($res['skip'])) {
                $summary['skipped']++;
                $this->CI->db->where('id', (int)$r->id)->update('wa_outbox', [
                    'status'     => 'dilewati_mode_off',
                    'mode_kirim' => 'app_only',
                    'error'      => $res['error'] ?? null,
                ]);
            } elseif (!empty($res['ok'])) {
                $summary['sent']++;
                $this->CI->db->where('id', (int)$r->id)->update('wa_outbox', [
                    'status'      => 'terkirim',
                    'mode_kirim'  => $res['mode'] ?? $cfg->mode,
                    'percobaan'   => (int)$r->percobaan + 1,
                    'terkirim_at' => date('Y-m-d H:i:s'),
                    'error'       => null,
                ]);
            } else {
                $summary['failed']++;
                $nextTime = date('Y-m-d H:i:s', time() + 60);
                $this->CI->db->where('id', (int)$r->id)->update('wa_outbox', [
                    'status'       => 'gagal',
                    'mode_kirim'   => $res['mode'] ?? ($cfg ? $cfg->mode : 'unknown'),
                    'percobaan'    => (int)$r->percobaan + 1,
                    'jadwal_kirim' => $nextTime,
                    'error'        => $res['error'] ?? 'Gagal mengirim pesan',
                ]);
            }
        }
        return $summary;
    }
}
