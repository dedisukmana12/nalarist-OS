<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Fcm_push_service
{
    protected $ci;
    /** @var bool */
    protected $configured = false;
    /** @var string */
    protected $projectId = '';
    /** @var string */
    protected $privateKey = '';
    /** @var string */
    protected $clientEmail = '';

    // Path to the token cache file (writable by PHP process)
    const TOKEN_CACHE_PATH = '/var/www/nos/storage/fcm_token_cache.json';
    // Token lifespan in cache: 50 minutes = 3000 seconds
    const TOKEN_CACHE_TTL  = 3000;

    public function __construct()
    {
        $this->ci =& get_instance();

        // ------------------------------------------------------------------ //
        // GAP-1: Bootstrap FCM HTTP v1 from service account JSON
        // ------------------------------------------------------------------ //
        $saPath = (string)(getenv('NOS_FCM_SERVICE_ACCOUNT_PATH') ?: ($_ENV['NOS_FCM_SERVICE_ACCOUNT_PATH'] ?? ''));
        if ($saPath === '' || !is_file($saPath)) {
            error_log('Fcm_push_service: NOS_FCM_SERVICE_ACCOUNT_PATH not set or file does not exist. FCM push disabled.');
            $this->configured = false;
        } else {
            $json = @file_get_contents($saPath);
            $sa   = $json !== false ? @json_decode($json, true) : null;
            if (!is_array($sa)
                || empty($sa['project_id'])
                || empty($sa['private_key'])
                || empty($sa['client_email'])
            ) {
                error_log('Fcm_push_service: Service account JSON is invalid or missing required fields (project_id/private_key/client_email).');
                $this->configured = false;
            } else {
                $this->projectId   = (string)$sa['project_id'];
                $this->privateKey  = (string)$sa['private_key'];
                $this->clientEmail = (string)$sa['client_email'];
                $this->configured  = true;
            }
        }

        // ------------------------------------------------------------------ //
        // Create DB tables if needed (unchanged from original)
        // ------------------------------------------------------------------ //
        if (!$this->ci->db->table_exists('fcm_device_tokens')) {
            $this->ci->db->query("CREATE TABLE IF NOT EXISTS fcm_device_tokens (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT,user_id INT UNSIGNED NOT NULL,
                id_siswa INT NULL,id_guru INT NULL,device_token VARCHAR(255) NOT NULL,
                device_type VARCHAR(50) NULL,app_role VARCHAR(50) NULL,
                expires_at DATETIME NULL,last_active DATETIME NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(id),UNIQUE KEY uq_fcm_token(device_token),KEY idx_user(user_id),KEY idx_expiry(expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } else {
            foreach (['id_siswa' => 'INT NULL', 'id_guru' => 'INT NULL', 'expires_at' => 'DATETIME NULL'] as $col => $ddl) {
                if (!$this->ci->db->field_exists($col, 'fcm_device_tokens')) {
                    $this->ci->db->query("ALTER TABLE fcm_device_tokens ADD COLUMN {$col} {$ddl}");
                }
            }
        }
        if (!$this->ci->db->table_exists('mobile_guard_logs')) {
            $this->ci->db->query("CREATE TABLE IF NOT EXISTS mobile_guard_logs (
                id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,user_id INT UNSIGNED NULL,
                device_token VARCHAR(255) NULL,event VARCHAR(80) NOT NULL,reason VARCHAR(255) NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY(id),KEY idx_user_event(user_id,event)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    // ------------------------------------------------------------------ //
    // GAP-1: JWT / OAuth2 access token
    // ------------------------------------------------------------------ //

    /**
     * Get a valid FCM HTTP v1 OAuth2 access token.
     * Uses a file cache to avoid re-minting on every call (50-minute TTL).
     *
     * @return string  OAuth2 access_token
     * @throws RuntimeException on failure
     */
    public function getAccessToken(): string
    {
        // Try cache first
        $cache = $this->readTokenCache();
        if ($cache !== null) {
            return $cache;
        }

        $iat = time();
        $exp = $iat + 3600;

        $header = $this->base64urlEncode((string)json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64urlEncode((string)json_encode([
            'iss'   => $this->clientEmail,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud'   => 'https://oauth2.googleapis.com/token',
            'iat'   => $iat,
            'exp'   => $exp,
        ]));

        $sigInput = $header . '.' . $claims;
        $signature = '';
        $ok = openssl_sign($sigInput, $signature, $this->privateKey, OPENSSL_ALGO_SHA256);
        if (!$ok) {
            throw new RuntimeException('Fcm_push_service: openssl_sign failed for JWT creation.');
        }

        $jwt = $sigInput . '.' . $this->base64urlEncode($signature);

        $postBody = http_build_query([
            'grant_type' => 'urn:ietf:params:oauth2:grant-type:jwt-bearer',
            'assertion'  => $jwt,
        ]);

        $ch = curl_init('https://oauth2.googleapis.com/token');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $postBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        ]);
        $raw  = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200 || !is_string($raw)) {
            throw new RuntimeException('Fcm_push_service: OAuth2 token exchange failed (HTTP ' . $code . ').');
        }

        $resp = json_decode($raw, true);
        if (empty($resp['access_token'])) {
            throw new RuntimeException('Fcm_push_service: OAuth2 response missing access_token.');
        }

        $this->writeTokenCache((string)$resp['access_token'], $iat + self::TOKEN_CACHE_TTL);
        return (string)$resp['access_token'];
    }

    // ------------------------------------------------------------------ //
    // GAP-2: Unified token lookup across both FCM token tables
    // ------------------------------------------------------------------ //

    /**
     * Get all device tokens for a user, merging fcm_device_tokens and mobile_device_tokens.
     *
     * @param int    $userId
     * @param string $memberType
     * @return string[]
     */
    public function getTokensForUser(int $userId, string $memberType): array
    {
        $tokens = [];

        // Query fcm_device_tokens — no member_type column exists in this table;
        // token scope is by user_id alone (matches the register() insert shape).
        try {
            if ($this->ci->db->table_exists('fcm_device_tokens')) {
                $rows = $this->ci->db
                    ->select('device_token')
                    ->where('user_id', $userId)
                    ->get('fcm_device_tokens')
                    ->result();
                foreach ($rows as $r) {
                    if (!empty($r->device_token)) {
                        $tokens[] = (string)$r->device_token;
                    }
                }
            }
        } catch (\Throwable $e) {
            // gracefully skip — table or column may not exist
        }

        // Query mobile_device_tokens
        try {
            if ($this->ci->db->table_exists('mobile_device_tokens')) {
                $rows = $this->ci->db
                    ->select('fcm_token')
                    ->where('user_id', $userId)
                    ->get('mobile_device_tokens')
                    ->result();
                foreach ($rows as $r) {
                    if (!empty($r->fcm_token)) {
                        $tokens[] = (string)$r->fcm_token;
                    }
                }
            }
        } catch (\Throwable $e) {
            // gracefully skip
        }

        return array_values(array_unique($tokens));
    }

    // ------------------------------------------------------------------ //
    // GAP-1: Updated send() — FCM HTTP v1
    // ------------------------------------------------------------------ //

    /**
     * Send push notifications to one or more device tokens.
     *
     * Returns ['success'=>bool, 'sent'=>array, 'failed'=>array].
     * The 'sent' and 'failed' arrays remain arrays for backward compatibility
     * with Parent_notification_service, which calls count($fcmRes['sent']) etc.
     *
     * Never throws — all errors are logged to error_log.
     *
     * @param string[] $deviceIds
     * @param string   $title
     * @param string   $body
     * @param array    $data         Key-value pairs (values will be cast to string per FCM spec).
     * @param bool     $highPriority When true, adds android.priority='high' and APNS priority=10.
     *                               Used for Mode Darurat (emergency) messages per FCM HTTP v1 spec.
     * @return array{success: bool, sent: array, failed: array, error?: string}
     */
    public function send(array $deviceIds, string $title, string $body, array $data = [], bool $highPriority = false): array
    {
        if (!$this->configured) {
            return ['success' => false, 'sent' => [], 'failed' => [], 'error' => 'FCM_NOT_CONFIGURED'];
        }

        // Sandbox / test mode bypass
        $testMode = (getenv('NOS_FCM_TEST_MODE') === '1');

        $sent   = [];
        $failed = [];
        $tokens = array_values(array_unique(array_filter(array_map('strval', $deviceIds))));

        if (empty($tokens)) {
            return ['success' => true, 'sent' => [], 'failed' => []];
        }

        // Cast all data values to strings (FCM HTTP v1 requires string map)
        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string)$k] = (string)$v;
        }

        try {
            $accessToken = $this->getAccessToken();
        } catch (\Throwable $e) {
            error_log('Fcm_push_service: failed to get access token: ' . $e->getMessage());
            return ['success' => false, 'sent' => [], 'failed' => $tokens, 'error' => 'FCM_SEND_FAILED'];
        }

        $endpoint = sprintf(
            'https://fcm.googleapis.com/v1/projects/%s/messages:send',
            rawurlencode($this->projectId)
        );

        foreach ($tokens as $token) {
            if (strpos($token, 'sandbox_') === 0 || $testMode) {
                $sent[] = $token;
                continue;
            }

            $payload = [
                'message' => [
                    'token'        => $token,
                    'notification' => [
                        'title' => $title,
                        'body'  => $body,
                    ],
                    'data' => $stringData,
                ],
            ];

            // Mode Darurat: inject FCM HTTP v1 high-priority fields so devices
            // in Do Not Disturb mode still receive and ring for emergency messages.
            if ($highPriority) {
                $payload['message']['android'] = ['priority' => 'high'];
                $payload['message']['apns']    = ['headers' => ['apns-priority' => '10']];
            }

            $ch = curl_init($endpoint);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . $accessToken,
                    'Content-Type: application/json',
                ],
                CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);
            $raw  = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code >= 200 && $code < 300) {
                $sent[] = $token;
            } else {
                error_log('Fcm_push_service: send failed for token=' . substr($token, 0, 20) . '... HTTP ' . $code . ' response=' . substr((string)$raw, 0, 200));
                // Deactivate token on permanent failure codes
                if ($code === 404) {
                    $this->deactivateToken($token);
                }
                $failed[] = [$token, 'HTTP_' . $code];
            }
        }

        return ['success' => true, 'sent' => $sent, 'failed' => $failed];
    }

    // ------------------------------------------------------------------ //
    // Existing public methods — signatures preserved
    // ------------------------------------------------------------------ //

    protected function loggedUser(): object
    {
        if (!$this->ci->ion_auth->logged_in()) throw new RuntimeException('UNAUTHENTICATED');
        $u = $this->ci->ion_auth->user()->row();
        if (!$u) throw new RuntimeException('UNAUTHENTICATED');
        return $u;
    }

    public function register(array $input): array
    {
        $u = $this->loggedUser();
        $token = trim((string)($input['device_token'] ?? ''));
        if ($token === '') throw new RuntimeException('Device token wajib diisi.');
        $requested = (int)($input['user_id'] ?? $u->id);
        if ($requested !== (int)$u->id) throw new RuntimeException('FORBIDDEN');
        $sid = (int)($input['id_siswa'] ?? 0);
        $gid = (int)($input['id_guru'] ?? 0);
        if ($sid > 0) {
            $ok = $this->ci->db->select('ps.id_siswa')->from('parent_siswa ps')->where(['ps.user_id' => (int)$u->id, 'ps.id_siswa' => $sid])->count_all_results() > 0;
            if (!$ok) {
                $own = $this->ci->db->get_where('master_siswa', ['id_siswa' => $sid, 'username' => $u->username])->row();
                if (!$own) throw new RuntimeException('FORBIDDEN');
            }
        }
        if ($gid > 0) {
            $own = $this->ci->db->get_where('master_guru', ['id_guru' => $gid, 'id_user' => (int)$u->id])->row();
            if (!$own) throw new RuntimeException('FORBIDDEN');
        }
        $expiry    = (int)($input['expiry_seconds'] ?? 7776000);
        $expiresAt = date('Y-m-d H:i:s', time() + max(3600, min($expiry, 7776000)));
        $existing  = $this->ci->db->get_where('fcm_device_tokens', ['device_token' => $token])->row();
        $payload   = [
            'user_id'     => (int)$u->id,
            'id_siswa'    => $sid > 0 ? $sid : null,
            'id_guru'     => $gid > 0 ? $gid : null,
            'device_type' => mb_substr((string)($input['device_type'] ?? 'android'), 0, 50),
            'app_role'    => mb_substr((string)($input['app_role'] ?? ''), 0, 50),
            'expires_at'  => $expiresAt,
            'last_active' => date('Y-m-d H:i:s'),
        ];
        if ($existing && (int)$existing->user_id !== (int)$u->id) throw new RuntimeException('FORBIDDEN');
        if ($existing) {
            $this->ci->db->where('id', (int)$existing->id)->update('fcm_device_tokens', $payload);
        } else {
            $payload['device_token'] = $token;
            $this->ci->db->insert('fcm_device_tokens', $payload);
        }
        return ['registered' => true, 'expires_at' => $expiresAt, 'device_bound_user' => (int)$u->id];
    }

    public function guardToken(string $token, array $requested = []): array
    {
        $u   = $this->loggedUser();
        $row = $this->ci->db->get_where('fcm_device_tokens', ['device_token' => $token, 'user_id' => (int)$u->id])->row();
        if (!$row) {
            $this->reject($u, 'device_token_not_owned', 'FORBIDDEN');
            throw new RuntimeException('FORBIDDEN');
        }
        if (!empty($row->expires_at) && strtotime((string)$row->expires_at) < time()) {
            throw new RuntimeException('MOBILE_TOKEN_EXPIRED');
        }
        foreach (['id_siswa', 'id_guru'] as $key) {
            if (isset($requested[$key]) && (int)$requested[$key] > 0 && (int)$row->{$key} !== (int)$requested[$key]) {
                throw new RuntimeException('FORBIDDEN');
            }
        }
        $this->ci->db->where('id', (int)$row->id)->update('fcm_device_tokens', ['last_active' => date('Y-m-d H:i:s')]);
        return ['valid' => true, 'user_id' => (int)$u->id, 'expires_at' => $row->expires_at];
    }

    protected function reject(object $u, string $event, string $reason): void
    {
        $this->ci->db->insert('mobile_guard_logs', [
            'user_id'      => (int)$u->id,
            'device_token' => 'masked',
            'event'        => $event,
            'reason'       => $reason,
        ]);
    }

    public function refreshToken(array $input): array
    {
        $u        = $this->loggedUser();
        $oldToken = trim((string)($input['old_device_token'] ?? ''));
        $newToken = trim((string)($input['new_device_token'] ?? ''));
        if ($oldToken === '' || $newToken === '') throw new RuntimeException('Token lama dan token baru wajib diisi.');
        $row = $this->ci->db->get_where('fcm_device_tokens', ['device_token' => $oldToken, 'user_id' => (int)$u->id])->row();
        if (!$row) throw new RuntimeException('FORBIDDEN');
        $expiresAt = date('Y-m-d H:i:s', time() + 7776000);
        $upd = ['device_token' => $newToken, 'expires_at' => $expiresAt, 'last_active' => date('Y-m-d H:i:s')];
        if ($this->ci->db->field_exists('is_active', 'fcm_device_tokens')) $upd['is_active'] = 1;
        $this->ci->db->where('id', (int)$row->id)->update('fcm_device_tokens', $upd);
        return ['refreshed' => true, 'expires_at' => $expiresAt];
    }

    public function unregisterToken(array $input): array
    {
        $u     = $this->loggedUser();
        $token = trim((string)($input['device_token'] ?? ''));
        if ($token === '') throw new RuntimeException('Device token wajib diisi.');
        $row = $this->ci->db->get_where('fcm_device_tokens', ['device_token' => $token, 'user_id' => (int)$u->id])->row();
        if (!$row) throw new RuntimeException('FORBIDDEN');
        if ($this->ci->db->field_exists('is_active', 'fcm_device_tokens')) {
            $this->ci->db->where('id', (int)$row->id)->update('fcm_device_tokens', ['is_active' => 0]);
        } else {
            $this->ci->db->where('id', (int)$row->id)->delete('fcm_device_tokens');
        }
        return ['unregistered' => true];
    }

    public function registerForApplicant(int $pesertaId, string $token, string $deviceType = 'android'): array
    {
        $token = trim($token);
        if ($pesertaId <= 0 || $token === '') throw new RuntimeException('Device token wajib diisi.');
        $expiresAt = date('Y-m-d H:i:s', time() + 7776000);
        $existing  = $this->ci->db->get_where('fcm_device_tokens', ['device_token' => $token])->row();
        $payload   = [
            'user_id'     => 0,
            'device_type' => mb_substr($deviceType ?: 'android', 0, 50),
            'app_role'    => 'ppdb_parent',
            'expires_at'  => $expiresAt,
            'last_active' => date('Y-m-d H:i:s'),
        ];
        if ($this->ci->db->field_exists('peserta_id', 'fcm_device_tokens')) $payload['peserta_id'] = $pesertaId;
        if ($this->ci->db->field_exists('is_active', 'fcm_device_tokens'))  $payload['is_active']  = 1;
        if ($existing) {
            if ((int)$existing->user_id > 0 || (isset($existing->peserta_id) && (int)$existing->peserta_id > 0 && (int)$existing->peserta_id !== $pesertaId)) {
                throw new RuntimeException('FORBIDDEN');
            }
            $this->ci->db->where('id', (int)$existing->id)->update('fcm_device_tokens', $payload);
        } else {
            $payload['device_token'] = $token;
            $this->ci->db->insert('fcm_device_tokens', $payload);
        }
        return ['registered' => true, 'peserta_id' => $pesertaId, 'expires_at' => $expiresAt];
    }

    public function unregisterForApplicant(int $pesertaId, string $token): array
    {
        $token = trim($token);
        if ($pesertaId <= 0 || $token === '' || !$this->ci->db->field_exists('peserta_id', 'fcm_device_tokens')) {
            return ['unregistered' => false];
        }
        $row = $this->ci->db->get_where('fcm_device_tokens', ['device_token' => $token, 'peserta_id' => $pesertaId])->row();
        if (!$row) return ['unregistered' => false];
        if ($this->ci->db->field_exists('is_active', 'fcm_device_tokens')) {
            $this->ci->db->where('id', (int)$row->id)->update('fcm_device_tokens', ['is_active' => 0]);
        } else {
            $this->ci->db->where('id', (int)$row->id)->delete('fcm_device_tokens');
        }
        return ['unregistered' => true];
    }

    public function deactivateToken(string $token): void
    {
        if ($token === '') return;
        if ($this->ci->db->field_exists('is_active', 'fcm_device_tokens')) {
            $this->ci->db->where('device_token', $token)->update('fcm_device_tokens', ['is_active' => 0]);
        }
    }

    // ------------------------------------------------------------------ //
    // Private helpers
    // ------------------------------------------------------------------ //

    /**
     * Base64url-encode (no padding) per RFC 7515.
     */
    private function base64urlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Read access_token from cache if still valid.
     */
    private function readTokenCache(): ?string
    {
        $path = self::TOKEN_CACHE_PATH;
        if (!is_file($path)) return null;
        $json = @file_get_contents($path);
        if (!$json) return null;
        $cache = @json_decode($json, true);
        if (!is_array($cache) || empty($cache['access_token']) || empty($cache['exp'])) return null;
        // Invalidate 60 seconds before expiry to avoid edge cases
        if ((int)$cache['exp'] - 60 < time()) return null;
        return (string)$cache['access_token'];
    }

    /**
     * Write access_token to cache.
     *
     * @param string $token
     * @param int    $exp   Unix timestamp when token expires
     */
    private function writeTokenCache(string $token, int $exp): void
    {
        $dir = dirname(self::TOKEN_CACHE_PATH);
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        @file_put_contents(
            self::TOKEN_CACHE_PATH,
            json_encode(['access_token' => $token, 'exp' => $exp]),
            LOCK_EX
        );
    }
}
