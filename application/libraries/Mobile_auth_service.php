<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Mobile_auth_service — Bearer-token authentication for Android APKs.
 *
 * Implements a minimal JWT-like HMAC-SHA256 access token + hashed refresh token
 * for APK authentication under /api/v1/auth/* (WF-04).
 *
 * Key design decisions (following project ADRs):
 *   - ADR-001: access token payload carries tenant_db; verifyAccessToken() rejects
 *     tokens issued for a different tenant (cross-tenant isolation).
 *   - ADR-003: signing key read exclusively from NOS_APP_ENCRYPTION_KEY in .env.
 *   - ADR-008: login and logout events are emitted to Audit_logger.
 *   - Refresh tokens are stored as SHA-256 hashes only (raw token never persisted).
 *   - No JWT library dependency — HMAC signing uses hash_hmac('sha256', ...) directly.
 */
class Mobile_auth_service
{
    protected $CI;

    /** @var string Signing key read from NOS_APP_ENCRYPTION_KEY */
    protected string $signingKey;

    /** Access token TTL in seconds (1 day = 86400 s). */
    private const ACCESS_TOKEN_TTL = 86400;

    /** Refresh token TTL in days. */
    private const REFRESH_TOKEN_TTL_DAYS = 30;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->signingKey = $this->readSigningKey();
    }

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Authenticate with username + password via Ion Auth.
     *
     * @return array{success:bool, access_token?:string, refresh_token?:string,
     *               expires_in?:int, role?:string, code?:int, message?:string}
     */
    public function login(string $username, string $password, string $device_info = ''): array
    {
        // Load Ion Auth if not already loaded
        if (!isset($this->CI->ion_auth)) {
            $this->CI->load->library('ion_auth');
        }

        if (!$this->CI->ion_auth->login($username, $password)) {
            return ['success' => false, 'code' => 401, 'message' => 'Invalid credentials'];
        }

        $user = $this->CI->ion_auth->user()->row();
        if (!$user) {
            return ['success' => false, 'code' => 401, 'message' => 'Invalid credentials'];
        }

        $userId = (int)$user->id;
        $role   = $this->primaryRole($userId);

        $accessToken  = $this->buildAccessToken($userId, $role);
        $refreshToken = $this->storeRefreshToken($userId, $device_info);

        $this->emitAudit('mobile.login', $userId, ['role' => $role, 'device_info' => $device_info]);

        return [
            'success'       => true,
            'access_token'  => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_in'    => self::ACCESS_TOKEN_TTL,
            'role'          => $role,
        ];
    }

    /**
     * Exchange a valid refresh token for a new access token.
     *
     * @return array{success:bool, access_token?:string, expires_in?:int, code?:int, message?:string}
     */
    public function refresh(string $refresh_token): array
    {
        $hash = hash('sha256', $refresh_token);
        $row  = $this->CI->db
            ->where('token_hash', $hash)
            ->where('revoked_at IS NULL', null, false)
            ->where('expires_at >', date('Y-m-d H:i:s'))
            ->get('mobile_auth_tokens')
            ->row();

        if (!$row) {
            return ['success' => false, 'code' => 401, 'message' => 'Invalid or expired refresh token'];
        }

        $userId = (int)$row->user_id;
        $user   = $this->CI->db->get_where('users', ['id' => $userId])->row();
        if (!$user) {
            return ['success' => false, 'code' => 401, 'message' => 'User not found'];
        }

        $role        = $this->primaryRole($userId);
        $accessToken = $this->buildAccessToken($userId, $role);

        return [
            'success'      => true,
            'access_token' => $accessToken,
            'expires_in'   => self::ACCESS_TOKEN_TTL,
        ];
    }

    /**
     * Revoke a refresh token (logout).
     */
    public function logout(string $refresh_token): void
    {
        $hash = hash('sha256', $refresh_token);
        $this->CI->db
            ->where('token_hash', $hash)
            ->update('mobile_auth_tokens', ['revoked_at' => date('Y-m-d H:i:s')]);

        // Attempt to identify the user for audit trail
        $row = $this->CI->db->get_where('mobile_auth_tokens', ['token_hash' => $hash])->row();
        if ($row) {
            $this->emitAudit('mobile.logout', (int)$row->user_id, []);
        }
    }

    /**
     * Verify an access token and return its decoded payload.
     *
     * Validates:
     *   1. HMAC-SHA256 signature
     *   2. exp > time()
     *   3. tenant_db matches current NOS_TENANT_DB constant (ADR-001)
     *
     * @throws RuntimeException on any validation failure
     * @return array Decoded payload.
     */
    public function verifyAccessToken(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            throw new RuntimeException('INVALID_TOKEN_FORMAT');
        }

        [$headerB64, $payloadB64, $sigB64] = $parts;

        // Verify signature
        $expected = $this->base64UrlEncode(
            hash_hmac('sha256', $headerB64 . '.' . $payloadB64, $this->signingKey, true)
        );
        if (!hash_equals($expected, $sigB64)) {
            throw new RuntimeException('INVALID_TOKEN_SIGNATURE');
        }

        // Decode payload
        $payloadJson = base64_decode(strtr($payloadB64, '-_', '+/'));
        $payload     = json_decode((string)$payloadJson, true);
        if (!is_array($payload)) {
            throw new RuntimeException('INVALID_TOKEN_PAYLOAD');
        }

        // Check expiry
        if (!isset($payload['exp']) || (int)$payload['exp'] <= time()) {
            throw new RuntimeException('TOKEN_EXPIRED');
        }

        // ADR-001: tenant isolation — reject tokens issued for a different tenant
        $currentDb = defined('NOS_TENANT_DB') ? (string)NOS_TENANT_DB : '';
        if (isset($payload['tenant_db']) && $payload['tenant_db'] !== $currentDb) {
            throw new RuntimeException('TENANT_MISMATCH');
        }

        return $payload;
    }

    // -------------------------------------------------------------------------
    // Internal helpers
    // -------------------------------------------------------------------------

    /**
     * Build a minimal JWT-like access token.
     *   header:  {"alg":"HS256","typ":"JWT"}
     *   payload: {user_id, role, tenant_db, iat, exp}
     */
    protected function buildAccessToken(int $userId, string $role): string
    {
        $iat = time();
        $exp = $iat + self::ACCESS_TOKEN_TTL;

        $header  = $this->base64UrlEncode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = $this->base64UrlEncode(json_encode([
            'user_id'   => $userId,
            'role'      => $role,
            'tenant_db' => defined('NOS_TENANT_DB') ? (string)NOS_TENANT_DB : '',
            'iat'       => $iat,
            'exp'       => $exp,
        ]));

        $sig = $this->base64UrlEncode(
            hash_hmac('sha256', $header . '.' . $payload, $this->signingKey, true)
        );

        return $header . '.' . $payload . '.' . $sig;
    }

    /**
     * Generate a random refresh token, store its hash, and return the raw token.
     */
    protected function storeRefreshToken(int $userId, string $device_info): string
    {
        $rawToken = bin2hex(random_bytes(32));
        $hash     = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+' . self::REFRESH_TOKEN_TTL_DAYS . ' days'));

        $this->CI->db->insert('mobile_auth_tokens', [
            'user_id'     => $userId,
            'token_hash'  => $hash,
            'device_info' => $device_info !== '' ? $device_info : null,
            'expires_at'  => $expiresAt,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);

        return $rawToken;
    }

    /**
     * Determine the primary role of a user via Ion Auth groups.
     */
    protected function primaryRole(int $userId): string
    {
        if (!isset($this->CI->ion_auth)) {
            $this->CI->load->library('ion_auth');
        }
        $groups = $this->CI->ion_auth->get_users_groups($userId)->result();
        if (!is_array($groups) || empty($groups)) {
            return 'siswa';
        }
        $groupNames = array_map(static fn($g) => strtolower((string)($g->name ?? '')), $groups);

        // Priority order: guru > orangtua > siswa
        if (in_array('guru', $groupNames, true)) return 'guru';
        if (in_array('orangtua', $groupNames, true)) return 'orangtua';
        return 'siswa';
    }

    /**
     * Emit an event to Audit_logger if it is available.
     * Never throws — audit failure must not block the auth flow.
     */
    protected function emitAudit(string $event, int $userId, array $context): void
    {
        try {
            if (!isset($this->CI->audit_logger)) {
                if (class_exists('Audit_logger')) {
                    $this->CI->load->library('Audit_logger', null, 'audit_logger');
                } else {
                    return;
                }
            }
            $this->CI->audit_logger->log($event, 'user', $userId, $context);
        } catch (Throwable $e) {
            log_message('error', 'Mobile_auth_service audit failed: ' . $e->getMessage());
        }
    }

    /**
     * Base64Url encode (RFC 4648 §5, no padding).
     */
    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Read NOS_APP_ENCRYPTION_KEY from environment / .env file.
     * Follows the same pattern as Tenant_migration_runner::env().
     */
    protected function readSigningKey(): string
    {
        // Try PHP env first (fastest path)
        $val = getenv('NOS_APP_ENCRYPTION_KEY');
        if ($val !== false && trim((string)$val) !== '') {
            return trim((string)$val);
        }

        // Try defined constant (set by Saas_bootstrap.php)
        if (defined('NOS_APP_ENCRYPTION_KEY') && trim((string)NOS_APP_ENCRYPTION_KEY) !== '') {
            return trim((string)NOS_APP_ENCRYPTION_KEY);
        }

        // Fall back to .env file parse
        $root = defined('FCPATH') ? rtrim(FCPATH, '/') : dirname(__DIR__, 2);
        $path = $root . '/.env';
        if (is_file($path)) {
            foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
                [$k, $v] = explode('=', $line, 2);
                if (trim($k) === 'NOS_APP_ENCRYPTION_KEY') {
                    $val = trim($v, " \t\"'");
                    if ($val !== '') return $val;
                }
            }
        }

        // If key is still empty, throw so the system fails closed rather than
        // signing tokens with an empty key (which would be a security hole).
        throw new RuntimeException('NOS_APP_ENCRYPTION_KEY is not set. Cannot initialise Mobile_auth_service.');
    }
}
