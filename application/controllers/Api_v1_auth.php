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
}
