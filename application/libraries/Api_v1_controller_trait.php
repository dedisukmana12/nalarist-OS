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

    protected function requireAuth()
    {
        if ($this->authUser !== null) {
            return $this->authUser;
        }
        if (!$this->ion_auth->logged_in()) {
            $this->sendError(401, 'UNAUTHENTICATED', 'Sesi login telah berakhir.');
        }
        $user = $this->ion_auth->user()->row();
        if (!$user || (int)($user->active ?? 0) !== 1) {
            $this->sendError(403, 'FORBIDDEN', 'Akun pengguna tidak aktif atau tidak dapat mengakses sistem.');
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
}
