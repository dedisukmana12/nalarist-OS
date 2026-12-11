<?php
defined('BASEPATH') OR exit('No direct script access allowed');
if (!function_exists('saas_grace_warning_payload')) {
    require_once APPPATH . 'helpers/saas_helper.php';
}

/**
 * Shared JSON API helpers for modular /api/v1 controllers.
 */
trait Api_v1_controller_trait
{
    protected function getJsonInput(): array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }
        $data = [];
        $ct = (string)$this->input->get_request_header('Content-Type', true);
        if (stripos($ct, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode((string)$raw, true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        }
        $post = $this->input->post(null, true);
        if (is_array($post)) {
            $data = array_merge($post, $data);
        }
        return $this->jsonBody = $data;
    }

    protected function meta(array $extra = []): array
    {
        return array_merge([
            'tenant'      => defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : 'default',
            'csrf_token'  => $this->security->get_csrf_hash(),
            'server_time' => date('Y-m-d H:i:s'),
            'tenant_billing_warning' => function_exists('saas_grace_warning_payload')
                ? saas_grace_warning_payload(isset($this->authUser) ? $this->authUser : null)
                : ['show' => false],
        ], $extra);
    }

    protected function sendSuccess($data, string $message = 'OK', array $meta = [], int $code = 200): void
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store')
            ->set_output(json_encode([
                'success' => true,
                'message' => $message,
                'data'    => $data,
                'meta'    => $this->meta($meta),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->_display();
        exit;
    }

    protected function sendError(int $code, string $errorCode, string $message, array $errors = []): void
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json', 'utf-8')
            ->set_header('Cache-Control: no-store')
            ->set_output(json_encode([
                'success' => false,
                'code'    => $errorCode,
                'message' => $message,
                'errors'  => (object)$errors,
                'meta'    => $this->meta(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            ->_display();
        exit;
    }

    protected function isSessionPasswordFresh(int $userId, $user = null): bool
    {
        if ($userId <= 0 || !isset($this->session) || !isset($this->db)
            || !method_exists($this->session, 'userdata') || !method_exists($this->db, 'table_exists')) {
            return true;
        }
        $latestResetTs = 0;
        $completedResetSeq = 0;

        if ($user && isset($user->password_reset_at) && is_numeric($user->password_reset_at)) {
            $latestResetTs = max($latestResetTs, (int)$user->password_reset_at);
        } elseif ($user && isset($user->password_reset_at) && is_string($user->password_reset_at) && $user->password_reset_at !== '') {
            $ts = strtotime($user->password_reset_at);
            if ($ts !== false) {
                $latestResetTs = max($latestResetTs, $ts);
            }
        }

        if ($this->db->table_exists('auth_password_resets')) {
            $row = $this->db->select('MAX(used_at) AS latest_used_at, COUNT(*) AS reset_count', false)
                ->where('user_id', $userId)
                ->where('used_at IS NOT NULL', null, false)
                ->where('used_at >', '1970-01-03 00:00:00')
                ->get('auth_password_resets')
                ->row();
            if ($row) {
                if (!empty($row->latest_used_at)) {
                    $ts = strtotime((string)$row->latest_used_at);
                    if ($ts !== false) {
                        $latestResetTs = max($latestResetTs, $ts);
                    }
                }
                $completedResetSeq = (int)($row->reset_count ?? 0);
            }
        }

        $sessionTs = (int)$this->session->userdata('auth_password_ts');
        if ($sessionTs === 0 && $latestResetTs > 0 && $user && !empty($user->remember_code) && (int)($user->last_login ?? 0) >= $latestResetTs) {
            if (method_exists($this->session, 'set_userdata')) {
                $this->session->set_userdata([
                    'auth_password_ts' => (int)$user->last_login,
                    'auth_reset_seq' => $completedResetSeq,
                ]);
            }
            return true;
        }
        if ($latestResetTs > 0 && $sessionTs < $latestResetTs) {
            return false;
        }
        $sessionSeq = $this->session->userdata('auth_reset_seq');
        if ($sessionSeq !== null && $completedResetSeq > (int)$sessionSeq) {
            return false;
        }
        return true;
    }

    /**
     * Verify a Bearer token from the Authorization header and populate $this->mobile_user.
     * Returns 401 JSON and exits if the token is absent or invalid.
     *
     * Sets $this->mobile_user = decoded payload array (user_id, role, tenant_db, iat, exp).
     */
    protected function requireMobileAuth(): void
    {
        $authHeader = (string)$this->input->get_request_header('Authorization', true);
        if (strncmp($authHeader, 'Bearer ', 7) !== 0) {
            $this->sendError(401, 'UNAUTHENTICATED', 'Bearer token tidak ditemukan di header Authorization.');
        }
        $token = substr($authHeader, 7);
        try {
            if (!class_exists('Mobile_auth_service', false)) {
                require_once APPPATH . 'libraries/Mobile_auth_service.php';
            }
            $svc = new Mobile_auth_service();
            $payload = $svc->verifyAccessToken($token);
        } catch (RuntimeException $e) {
            $code = $e->getMessage();
            if ($code === 'TOKEN_EXPIRED') {
                $this->sendError(401, 'TOKEN_EXPIRED', 'Access token telah kedaluwarsa.');
            }
            if ($code === 'TENANT_MISMATCH') {
                $this->sendError(403, 'TENANT_MISMATCH', 'Token tidak valid untuk tenant ini.');
            }
            $this->sendError(401, 'UNAUTHENTICATED', 'Bearer token tidak valid atau expired.');
        } catch (Throwable $e) {
            log_message('error', 'requireMobileAuth: ' . $e->getMessage());
            $this->sendError(401, 'UNAUTHENTICATED', 'Bearer token tidak valid atau expired.');
        }
        // Store payload so controller methods can access user identity
        // Trait cannot declare instance properties; controllers must declare: protected $mobile_user = null;
        $this->mobile_user = $payload;
    }

    /**
     * Dual-auth requireAuth(): tries Bearer token first, then falls back to Ion Auth session.
     *
     * - If Authorization: Bearer {token} header is present, verifies via Mobile_auth_service
     *   and loads the matching user row from DB, sets $this->authUser.
     * - Otherwise falls back to Ion Auth session cookie (backward compatible with web SPA).
     */
    protected function requireAuth()
    {
        if ($this->authUser !== null) {
            return $this->authUser;
        }

        // --- Bearer token path ---
        $authHeader = (string)$this->input->get_request_header('Authorization', true);
        if (strncmp($authHeader, 'Bearer ', 7) === 0) {
            $token = substr($authHeader, 7);
            try {
                if (!class_exists('Mobile_auth_service', false)) {
                    require_once APPPATH . 'libraries/Mobile_auth_service.php';
                }
                $svc = new Mobile_auth_service();
                $payload = $svc->verifyAccessToken($token);
            } catch (RuntimeException $e) {
                $code = $e->getMessage();
                if ($code === 'TOKEN_EXPIRED') {
                    $this->sendError(401, 'TOKEN_EXPIRED', 'Access token telah kedaluwarsa.');
                }
                if ($code === 'TENANT_MISMATCH') {
                    $this->sendError(403, 'TENANT_MISMATCH', 'Token tidak valid untuk tenant ini.');
                }
                $this->sendError(401, 'UNAUTHENTICATED', 'Bearer token tidak valid.');
            } catch (Throwable $e) {
                log_message('error', 'requireAuth Bearer: ' . $e->getMessage());
                $this->sendError(401, 'UNAUTHENTICATED', 'Bearer token tidak valid.');
            }

            $userId = (int)($payload['user_id'] ?? 0);
            if ($userId <= 0) {
                $this->sendError(401, 'UNAUTHENTICATED', 'Token payload tidak valid.');
            }
            $user = $this->db->get_where('users', ['id' => $userId])->row();
            if (!$user || (int)($user->active ?? 0) !== 1) {
                $this->sendError(403, 'FORBIDDEN', 'Akun pengguna tidak aktif.');
            }
            // Also expose as mobile_user for controllers that need the raw payload
            if (property_exists($this, 'mobile_user')) {
                $this->mobile_user = $payload;
            }
            return $this->authUser = $user;
        }

        // --- Session cookie path (Ion Auth — backward compatible with web SPA) ---
        if (!$this->ion_auth->logged_in()) {
            $this->sendError(401, 'UNAUTHENTICATED', 'Sesi login telah berakhir.');
        }
        $user = $this->ion_auth->user()->row();
        if (!$user || (int)($user->active ?? 0) !== 1) {
            $this->sendError(403, 'FORBIDDEN', 'Akun pengguna tidak aktif atau tidak dapat mengakses sistem.');
        }
        if (!$this->isSessionPasswordFresh((int)$user->id, $user)) {
            $this->ion_auth->logout();
            $this->sendError(401, 'UNAUTHENTICATED', 'Sesi tidak lagi berlaku karena kata sandi telah diubah. Silakan masuk kembali.');
        }
        return $this->authUser = $user;
    }

    protected function requirePermission(string $module, string $ability = 'view'): void
    {
        $user = $this->requireAuth();
        if (!$this->api_policy->can($module, $ability, $user)) {
            $this->sendError(403, 'FORBIDDEN', 'Anda tidak memiliki izin untuk mengakses modul ini.');
        }
    }

    protected function requirePostPermission(string $module, string $ability = 'manage')
    {
        $this->enforceTenantWritePolicy();
        $user = $this->requireAuth();
        $this->requirePermission($module, $ability);
        if ($this->input->method() !== 'post') {
            $this->sendError(405, 'METHOD_NOT_ALLOWED', 'Gunakan metode POST.');
        }
        return $user;
    }

    protected function enforceTenantWritePolicy(): void
    {
        if (!function_exists('saas_tenant_is_soft_readonly') || !saas_tenant_is_soft_readonly()) {
            return;
        }

        $method = strtoupper((string)$this->input->method());
        if (!in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return;
        }

        $path = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        $path = rtrim(strtolower($path), '/');
        if (preg_match('~(?:^|/)(?:auth/)?(?:login|logout|cek_login)$~', $path)) {
            return;
        }

        $this->sendError(403, 'TENANT_READONLY', 'Tenant sedang dalam mode baca-saja; operasi tulis ditolak.');
    }

    protected function requireAdmin(): void
    {
        $this->requirePermission('users', 'manage');
    }

    protected function requireFeature(string $feature, string $label): void
    {
        $enabled = function_exists('saas_has_feature')
            ? (bool)saas_has_feature($feature)
            : (is_array($features = json_decode((string)(defined('NOS_TENANT_FEATURES') ? NOS_TENANT_FEATURES : '{}'), true))
                && (!array_key_exists($feature, $features) || !empty($features[$feature])));
        if (!$enabled) {
            $this->sendError(403, 'FEATURE_NOT_AVAILABLE', $label . ' tidak tersedia pada paket tenant ini.');
        }
    }

    protected function findPeriodRecord(string $table, int $id, int $idTp, string $label)
    {
        if ($id <= 0) {
            $this->sendError(422, 'VALIDATION_ERROR', 'ID ' . strtolower($label) . ' tidak valid.');
        }
        $row = $this->db->get_where($table, ['id' => $id, 'id_tp' => $idTp])->row();
        if (!$row) {
            $this->sendError(404, 'NOT_FOUND', $label . ' tidak ditemukan pada periode aktif.');
        }
        return $row;
    }

    protected function paginationParams(): array
    {
        $page    = max(1, (int)$this->input->get('page'));
        $perPage = (int)$this->input->get('per_page');
        if ($perPage < 5) $perPage = 20;
        if ($perPage > 100) $perPage = 100;
        $search  = trim((string)$this->input->get('search', true));
        $sortDir = strtolower(trim((string)$this->input->get('sort_dir', true))) === 'desc' ? 'DESC' : 'ASC';
        return [
            'page'     => $page,
            'per_page' => $perPage,
            'offset'   => ($page - 1) * $perPage,
            'search'   => $search,
            'sort_dir' => $sortDir,
        ];
    }

    protected function paginationMeta(array $pag, int $total): array
    {
        return [
            'page' => $pag['page'],
            'per_page' => $pag['per_page'],
            'total' => $total,
            'total_pages' => max(1, (int)ceil($total / $pag['per_page'])),
        ];
    }

    /**
     * Wraps a callable in a try/catch that converts domain exceptions and
     * unexpected Throwables into a consistent JSON error response.
     *
     * Usage (dalam controller):
     *   public function myAction() {
     *       $user = $this->requireAuth();
     *       $this->handleException(function () use ($user) {
     *           return $this->some_service->doWork($user, $this->getJsonInput());
     *       });
     *   }
     *
     * Domain exception classes recognised by default:
     *   - Any class with httpStatus() + errorCode() methods (Rapor_exception pattern)
     *   - Throwable => 500 INTERNAL_ERROR
     *
     * @param callable $callback    Returns the data payload to sendSuccess(), or throws.
     * @param string   $message     Success message forwarded to sendSuccess().
     * @param int      $code        HTTP success status code.
     * @param array    $meta        Extra metadata for sendSuccess().
     * @param string   $context     Short label for log_message() on 500 errors.
     */
    protected function handleException(
        callable $callback,
        string $message = 'OK',
        int $code = 200,
        array $meta = [],
        string $context = 'Api_v1'
    ): void {
        try {
            $result = $callback();
            $this->sendSuccess($result, $message, $meta, $code);
        } catch (Throwable $e) {
            // Domain exception: any class with httpStatus() and errorCode() (e.g. Rapor_exception)
            if (method_exists($e, 'httpStatus') && method_exists($e, 'errorCode')) {
                $this->sendError(
                    (int)$e->httpStatus(),
                    (string)$e->errorCode(),
                    $e->getMessage()
                );
                return; // sendError calls exit, but keep for static analysis
            }
            log_message('error', $context . ': ' . $e->getMessage());
            $this->sendError(500, 'INTERNAL_ERROR', 'Permintaan gagal diproses.');
        }
    }
}
