<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Android_tenant_config_service — Tenant-specific branding & package ID helpers for the
 * Android App Factory (WF-06).
 *
 * Key design decisions:
 *  - Zero hardcoded domain names, tenant codes, or credentials.
 *  - $this->db is the CI3 DB object already bound to NOS_TENANT_DB by Saas_bootstrap.php.
 *  - Master DB is loaded on demand for saas_tenants operations.
 *  - Valid roles are exactly: siswa, guru, orangtua.
 */
class Android_tenant_config_service
{
    protected $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Normalize kode_sekolah into a safe package segment.
     * Rules: lowercase, strip non-alphanumeric, max 50 chars.
     * Returns empty string for blank input.
     *
     * Examples:
     *   "MA BojongJati" → "mabojongjati"
     *   "SDN 01 Test!"  → "sdn01test"
     */
    public function normalizePackageSegment(string $kodeSekolah): string
    {
        $lower = strtolower($kodeSekolah);
        $stripped = preg_replace('/[^a-z0-9]/', '', $lower);
        return substr($stripped, 0, 50);
    }

    /**
     * Generate applicationId for the given role.
     * Valid roles: siswa, guru, orangtua.
     * Returns "id.nos.{normalized}.{role}" e.g. "id.nos.mabojongjati.siswa"
     *
     * @throws \InvalidArgumentException for unknown role.
     */
    public function generateApplicationId(string $kodeSekolah, string $role): string
    {
        $validRoles = ['siswa', 'guru', 'orangtua'];
        if (!in_array($role, $validRoles, true)) {
            throw new \InvalidArgumentException(
                "Role tidak valid: '{$role}'. Role yang valid: " . implode(', ', $validRoles) . '.'
            );
        }
        $normalized = $this->normalizePackageSegment($kodeSekolah);
        return "id.nos.{$normalized}.{$role}";
    }

    /**
     * Validate branding completeness before build is allowed.
     *
     * Checks (via the tenant DB connection $this->db resolved from NOS_TENANT_DB):
     *   - kode_sekolah (setting table) is non-empty
     *   - nama_sekolah (setting table, column `sekolah`) is non-empty
     *   - logo URL (setting table, column `logo_kiri`) is non-empty
     *
     * @param  string $tenantDb  Used to load the right CI DB instance;
     *                           actual DB resolution happens through Saas_bootstrap / NOS_TENANT_DB.
     * @return array{valid: bool, errors: string[]}
     */
    public function validateTenantBrandingForBuild(string $tenantDb): array
    {
        $errors = [];

        try {
            $db = $this->getTenantDb($tenantDb);
            $setting = $db->get('setting')->row();

            if (!$setting) {
                $errors[] = 'Data pengaturan sekolah tidak ditemukan.';
                return ['valid' => false, 'errors' => $errors];
            }

            $kodeSekolah = isset($setting->kode_sekolah) ? trim((string)$setting->kode_sekolah) : '';
            $namaSekolah = isset($setting->sekolah) ? trim((string)$setting->sekolah) : '';
            $logoUrl     = isset($setting->logo_kiri) ? trim((string)$setting->logo_kiri) : '';

            if ($kodeSekolah === '') {
                $errors[] = 'Kode sekolah belum diisi di pengaturan.';
            }
            if ($namaSekolah === '') {
                $errors[] = 'Nama sekolah belum diisi di pengaturan.';
            }
            if ($logoUrl === '') {
                $errors[] = 'Logo sekolah (logo_url) belum diunggah.';
            }
        } catch (\Throwable $e) {
            $errors[] = 'Gagal memvalidasi branding: ' . $e->getMessage();
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    /**
     * Return all build config needed for triggering GitHub Actions.
     *
     * Loads: kode_sekolah, nama_sekolah (setting.sekolah), primary_color (setting.warna_primer),
     * logo_url (setting.logo_kiri) from DB.
     *
     * Returns array matching android-build.yml workflow_dispatch inputs:
     *   tenant_code, app_name, version_name, version_code,
     *   application_id_siswa, application_id_guru, application_id_orangtua,
     *   primary_color, logo_url
     */
    public function getBuildConfig(string $tenantDb, string $versionName, int $versionCode): array
    {
        $db = $this->getTenantDb($tenantDb);
        $setting = $db->get('setting')->row();

        if (!$setting) {
            throw new \RuntimeException('Data pengaturan sekolah tidak ditemukan untuk build config.');
        }

        $kodeSekolah  = trim((string)($setting->kode_sekolah ?? ''));
        $namaSekolah  = trim((string)($setting->sekolah ?? ''));
        $primaryColor = !empty($setting->warna_primer) ? (string)$setting->warna_primer : '#0F5132';
        $logoUrl      = !empty($setting->logo_kiri)    ? (string)$setting->logo_kiri    : '';

        return [
            'tenant_code'              => $kodeSekolah,
            'app_name'                 => $namaSekolah,
            'version_name'             => $versionName,
            'version_code'             => $versionCode,
            'application_id_siswa'     => $this->generateApplicationId($kodeSekolah, 'siswa'),
            'application_id_guru'      => $this->generateApplicationId($kodeSekolah, 'guru'),
            'application_id_orangtua'  => $this->generateApplicationId($kodeSekolah, 'orangtua'),
            'primary_color'            => $primaryColor,
            'logo_url'                 => $logoUrl,
        ];
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Load (or reuse) a CI DB instance for the given tenant DB name.
     * Falls back to the current $this->ci->db if tenantDb matches NOS_TENANT_DB.
     */
    private function getTenantDb(string $tenantDb): object
    {
        $currentDb = defined('NOS_TENANT_DB') ? NOS_TENANT_DB : '';

        // If the requested DB is the already-resolved tenant DB, reuse it.
        if ($tenantDb === $currentDb) {
            return $this->ci->db;
        }

        // Otherwise open an explicit connection (owner calling across tenants).
        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';

        return $this->ci->load->database([
            'dsn'         => '',
            'hostname'    => $host,
            'username'    => $user,
            'password'    => $pass,
            'database'    => $tenantDb,
            'dbdriver'    => 'mysqli',
            'dbprefix'    => '',
            'pconnect'    => false,
            'db_debug'    => false,
            'char_set'    => 'utf8mb4',
            'dbcollat'    => 'utf8mb4_unicode_ci',
        ], true);
    }
}
