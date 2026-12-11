<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Api_v1_controller_trait.php';
require_once __DIR__ . '/../libraries/Mobile_auth_service.php';

/**
 * Api_v1_auth — Mobile Bearer-token authentication endpoints (WF-04).
 *
 * Routes:
 *   POST /api/v1/auth/login    — exchange credentials for access + refresh tokens
 *   POST /api/v1/auth/refresh  — exchange refresh token for a new access token
 *   POST /api/v1/auth/logout   — revoke refresh token (requires valid access token)
 *
 * Authentication strategy:
 *   - login() and refresh() are unauthenticated.
 *   - logout() requires a valid Bearer access token in Authorization header.
 *
 * All tokens are tenant-scoped (ADR-001): cross-tenant tokens are rejected
 * by Mobile_auth_service::verifyAccessToken().
 *
 * Signing key from NOS_APP_ENCRYPTION_KEY (.env) only — never hardcoded (ADR-003).
 * Audit events: mobile.login, mobile.logout (ADR-008).
 */
class Api_v1_auth extends CI_Controller
{
    use Api_v1_controller_trait;

    protected $jsonBody = null;
    /** @var array|null Populated by requireMobileAuth() */
    protected $mobile_user = null;
    protected $authUser = null;

    // -------------------------------------------------------------------------
    // Public endpoints (no prior auth required)
    // -------------------------------------------------------------------------

    /**
     * POST /api/v1/auth/login
     * Body: { "username": "...", "password": "...", "device_info": "..." }
     */
    public function login(): void
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }

        $input       = $this->getJsonInput();
        $username    = trim((string)($input['username']    ?? ''));
        $password    = (string)($input['password']    ?? '');
        $device_info = trim((string)($input['device_info'] ?? ''));

        if ($username === '' || $password === '') {
            $this->sendError(422, 'VALIDATION_ERROR', 'username dan password wajib diisi.');
        }

        try {
            $svc    = new Mobile_auth_service();
            $result = $svc->login($username, $password, $device_info);

            if (!($result['success'] ?? false)) {
                $this->sendError(
                    (int)($result['code'] ?? 401),
                    'AUTHENTICATION_FAILED',
                    (string)($result['message'] ?? 'Invalid credentials')
                );
            }

            $this->sendSuccess([
                'access_token'  => $result['access_token'],
                'refresh_token' => $result['refresh_token'],
                'expires_in'    => $result['expires_in'],
                'role'          => $result['role'] ?? '',
            ], 'Login berhasil.', [], 200);
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_auth::login — ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Proses login gagal.');
        }
    }

    /**
     * POST /api/v1/auth/refresh
     * Body: { "refresh_token": "..." }
     */
    public function refresh(): void
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }

        $input         = $this->getJsonInput();
        $refreshToken  = trim((string)($input['refresh_token'] ?? ''));

        if ($refreshToken === '') {
            $this->sendError(422, 'VALIDATION_ERROR', 'refresh_token wajib diisi.');
        }

        try {
            $svc    = new Mobile_auth_service();
            $result = $svc->refresh($refreshToken);

            if (!($result['success'] ?? false)) {
                $this->sendError(
                    (int)($result['code'] ?? 401),
                    'TOKEN_INVALID',
                    (string)($result['message'] ?? 'Invalid or expired refresh token')
                );
            }

            $this->sendSuccess([
                'access_token' => $result['access_token'],
                'expires_in'   => $result['expires_in'],
            ], 'Token diperbarui.', [], 200);
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_auth::refresh — ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Pembaruan token gagal.');
        }
    }

    // -------------------------------------------------------------------------
    // Protected endpoint (requires valid access token)
    // -------------------------------------------------------------------------

    /**
     * POST /api/v1/auth/logout
     * Header: Authorization: Bearer <access_token>
     * Body:   { "refresh_token": "..." }
     */
    public function logout(): void
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }

        // Verify Bearer access token from Authorization header
        $authHeader = (string)$this->input->get_request_header('Authorization', true);
        if (strncmp($authHeader, 'Bearer ', 7) !== 0) {
            $this->sendError(401, 'UNAUTHENTICATED', 'Bearer token tidak ditemukan di header Authorization.');
        }

        $accessToken = substr($authHeader, 7);

        try {
            $svc = new Mobile_auth_service();
            $svc->verifyAccessToken($accessToken); // throws on invalid/expired/mismatched tenant
        } catch (RuntimeException $e) {
            $code = $e->getMessage();
            if ($code === 'TOKEN_EXPIRED') {
                $this->sendError(401, 'TOKEN_EXPIRED', 'Access token telah kedaluwarsa.');
            }
            if ($code === 'TENANT_MISMATCH') {
                $this->sendError(403, 'TENANT_MISMATCH', 'Token tidak valid untuk tenant ini.');
            }
            $this->sendError(401, 'UNAUTHENTICATED', 'Access token tidak valid.');
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_auth::logout verify — ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Verifikasi token gagal.');
        }

        $input        = $this->getJsonInput();
        $refreshToken = trim((string)($input['refresh_token'] ?? ''));

        if ($refreshToken === '') {
            $this->sendError(422, 'VALIDATION_ERROR', 'refresh_token wajib diisi.');
        }

        try {
            $svc = new Mobile_auth_service();
            $svc->logout($refreshToken);
            $this->sendSuccess([], 'Logout berhasil.', [], 200);
        } catch (Throwable $e) {
            log_message('error', 'Api_v1_auth::logout — ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Proses logout gagal.');
        }
    }

    // -------------------------------------------------------------------------
    // FCM device token management (WF-04)
    // -------------------------------------------------------------------------

    /**
     * POST /api/v1/auth/device/register
     * Header: Authorization: Bearer <access_token>
     * Body:   { "fcm_token": "...", "device_info": "Android 14 / Pixel 7" }
     *
     * Upserts a device token record for the authenticated user.
     * Identity is taken exclusively from the Bearer token payload (ADR-001).
     */
    public function deviceRegister(): void
    {
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }

        $this->requireMobileAuth();

        $input      = $this->getJsonInput();
        $fcmToken   = trim((string)($input['fcm_token']   ?? ''));
        $deviceInfo = trim((string)($input['device_info'] ?? ''));

        if ($fcmToken === '') {
            $this->sendError(422, 'VALIDATION_ERROR', 'fcm_token wajib diisi.');
        }
        if (strlen($fcmToken) > 500) {
            $this->sendError(422, 'VALIDATION_ERROR', 'fcm_token tidak boleh lebih dari 500 karakter.');
        }

        $userId   = (int)($this->mobile_user['user_id'] ?? 0);
        $appRole  = (string)($this->mobile_user['role']   ?? 'siswa');
        $tenantDb = defined('NOS_TENANT_DB') ? (string)NOS_TENANT_DB : '';

        // Normalise role to valid ENUM values
        if (!in_array($appRole, ['siswa', 'guru', 'orangtua'], true)) {
            $appRole = 'siswa';
        }

        // Upsert: if the same user+token already exists, refresh updated_at and clear revoked_at.
        $existing = $this->db
            ->get_where('mobile_device_tokens', ['user_id' => $userId, 'fcm_token' => $fcmToken])
            ->row();

        if ($existing) {
            $this->db->where('id', (int)$existing->id)->update('mobile_device_tokens', [
                'device_info' => $deviceInfo,
                'app_role'    => $appRole,
                'tenant_db'   => $tenantDb,
                'updated_at'  => date('Y-m-d H:i:s'),
                'revoked_at'  => null,
            ]);
        } else {
            $this->db->insert('mobile_device_tokens', [
                'user_id'     => $userId,
                'fcm_token'   => $fcmToken,
                'device_info' => $deviceInfo,
                'app_role'    => $appRole,
                'tenant_db'   => $tenantDb,
                'created_at'  => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);
        }

        $this->sendSuccess([], 'Token perangkat berhasil didaftarkan.', [], 200);
    }

    /**
     * DELETE /api/v1/auth/device/unregister
     * Header: Authorization: Bearer <access_token>
     * Body:   { "fcm_token": "..." }  (optional — omit to revoke all devices for this user)
     */
    public function deviceUnregister(): void
    {
        if ($this->input->method() !== 'delete') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode DELETE.');
        }

        $this->requireMobileAuth();

        $input    = $this->getJsonInput();
        $fcmToken = trim((string)($input['fcm_token'] ?? ''));
        $userId   = (int)($this->mobile_user['user_id'] ?? 0);

        $this->db->where('user_id', $userId);
        if ($fcmToken !== '') {
            $this->db->where('fcm_token', $fcmToken);
        }
        $this->db->update('mobile_device_tokens', ['revoked_at' => date('Y-m-d H:i:s')]);

        $this->sendSuccess([], 'Token perangkat berhasil dicabut.', [], 200);
    }

    // -------------------------------------------------------------------------
    // Authenticated user profile (WF-04)
    // -------------------------------------------------------------------------

    /**
     * GET /api/v1/auth/me
     * Header: Authorization: Bearer <access_token>
     *
     * Returns basic profile data for the authenticated user.
     * Never returns password, password hash, remember_code, or other sensitive fields.
     */
    public function me(): void
    {
        $this->requireMobileAuth();

        $userId = (int)($this->mobile_user['user_id'] ?? 0);

        $user = $this->db->get_where('users', ['id' => $userId])->row();
        if (!$user) {
            $this->sendError(404, 'NOT_FOUND', 'Pengguna tidak ditemukan.');
        }

        // Load group names via Ion Auth or direct query
        $groups = [];
        try {
            if (!isset($this->ion_auth)) {
                $this->load->library('ion_auth');
            }
            $groupRows = $this->ion_auth->get_users_groups($userId)->result();
            if (is_array($groupRows)) {
                foreach ($groupRows as $g) {
                    $groups[] = (string)($g->name ?? '');
                }
            }
        } catch (Throwable $e) {
            // Fallback: direct query
            $groupRows = $this->db
                ->select('g.name')
                ->from('groups g')
                ->join('users_groups ug', 'ug.group_id = g.id', 'inner')
                ->where('ug.user_id', $userId)
                ->get()->result();
            foreach ($groupRows as $g) {
                $groups[] = (string)($g->name ?? '');
            }
        }

        $this->sendSuccess([
            'user_id'      => $userId,
            'username'     => (string)($user->username   ?? ''),
            'display_name' => (string)($user->first_name ?? ''),
            'role'         => (string)($this->mobile_user['role'] ?? ''),
            'groups'       => $groups,
            'tenant_db'    => defined('NOS_TENANT_DB') ? (string)NOS_TENANT_DB : '',
        ], 'Profil pengguna berhasil dimuat.', [], 200);
    }
}
