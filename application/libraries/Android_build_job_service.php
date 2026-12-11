<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Android_build_job_service — State machine for Android APK build jobs.
 *
 * Manages build state transitions on `saas_tenants` (nos_saas_master):
 *   NONE → pending → building → ready / failed → (resetForRetry → none)
 *
 * Column names used (added by Android_build_schema via Saas_backoffice_service::ensureMasterSchema()):
 *   android_build_status        ENUM('none','pending','building','ready','failed','artifact_deleted')
 *   android_apk_url_siswa       TEXT NULL
 *   android_apk_url_guru        TEXT NULL
 *   android_apk_url_orangtua    TEXT NULL
 *   android_build_version       VARCHAR(20) NULL
 *   android_build_error         TEXT NULL
 *   android_build_requested_at  DATETIME NULL
 *   android_build_completed_at  DATETIME NULL
 *
 * Note: This service uses PDO directly against nos_saas_master (same pattern as
 * Saas_backoffice_service::ensureMasterSchema). It does NOT touch any tenant DB.
 */
class Android_build_job_service
{
    /** @var PDO */
    private PDO $pdo;

    public function __construct()
    {
        $host = defined('NOS_DB_HOST')    ? NOS_DB_HOST    : 'localhost';
        $user = defined('NOS_DB_USER')    ? NOS_DB_USER    : 'nos_app';
        $pass = defined('NOS_DB_PASS')    ? NOS_DB_PASS    : '';
        $db   = defined('NOS_MASTER_DB')  ? NOS_MASTER_DB  : 'nos_saas_master';

        $this->pdo = new PDO(
            "mysql:host={$host};dbname={$db};charset=utf8mb4",
            $user,
            $pass,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
    }

    /**
     * Return current build state for a tenant.
     *
     * @param string $kodeTenant Tenant code (kode_tenant in saas_tenants).
     * @return array Keys: status, apk_siswa_url, apk_guru_url, apk_orangtua_url, version, error, updated_at.
     * @throws RuntimeException If tenant not found.
     */
    public function getBuildStatus(string $kodeTenant): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT android_build_status,
                    android_apk_url_siswa,
                    android_apk_url_guru,
                    android_apk_url_orangtua,
                    android_build_version,
                    android_build_error,
                    android_build_completed_at
             FROM saas_tenants
             WHERE kode_tenant = :kode
             LIMIT 1"
        );
        $stmt->execute([':kode' => $kodeTenant]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException("TENANT_NOT_FOUND: {$kodeTenant}");
        }

        return [
            'status'          => (string)($row['android_build_status']       ?? 'none'),
            'apk_siswa_url'   => (string)($row['android_apk_url_siswa']       ?? ''),
            'apk_guru_url'    => (string)($row['android_apk_url_guru']        ?? ''),
            'apk_orangtua_url'=> (string)($row['android_apk_url_orangtua']    ?? ''),
            'version'         => (string)($row['android_build_version']       ?? ''),
            'error'           => (string)($row['android_build_error']         ?? ''),
            'updated_at'      => (string)($row['android_build_completed_at']  ?? ''),
        ];
    }

    /**
     * Transition to 'building'. Only updates if current status is 'pending'.
     *
     * @param string $kodeTenant
     */
    public function markBuilding(string $kodeTenant): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE saas_tenants
             SET android_build_status = 'building',
                 android_build_requested_at = NOW()
             WHERE kode_tenant = :kode
               AND android_build_status = 'pending'"
        );
        $stmt->execute([':kode' => $kodeTenant]);
    }

    /**
     * Transition to 'ready'. Store APK URLs and version.
     *
     * @param string   $kodeTenant
     * @param array    $apkUrls    Keys: siswa, guru, orangtua.
     * @param string   $versionName
     */
    public function markReady(string $kodeTenant, array $apkUrls, string $versionName): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE saas_tenants
             SET android_build_status       = 'ready',
                 android_apk_url_siswa      = :siswa,
                 android_apk_url_guru       = :guru,
                 android_apk_url_orangtua   = :orangtua,
                 android_build_version      = :version,
                 android_build_error        = NULL,
                 android_build_completed_at = NOW()
             WHERE kode_tenant = :kode"
        );
        $stmt->execute([
            ':siswa'    => (string)($apkUrls['siswa']    ?? ''),
            ':guru'     => (string)($apkUrls['guru']     ?? ''),
            ':orangtua' => (string)($apkUrls['orangtua'] ?? ''),
            ':version'  => $versionName,
            ':kode'     => $kodeTenant,
        ]);
    }

    /**
     * Transition to 'failed'. Record error message.
     *
     * @param string $kodeTenant
     * @param string $errorMessage
     */
    public function markFailed(string $kodeTenant, string $errorMessage): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE saas_tenants
             SET android_build_status       = 'failed',
                 android_build_error        = :error,
                 android_build_completed_at = NOW()
             WHERE kode_tenant = :kode"
        );
        $stmt->execute([
            ':error' => $errorMessage,
            ':kode'  => $kodeTenant,
        ]);
    }

    /**
     * Reset a failed build back to 'none' so it can be retried.
     * Only allowed when current status is 'failed'.
     *
     * @param string $kodeTenant
     * @throws RuntimeException('BUILD_NOT_FAILED') if current status is not 'failed'.
     */
    public function resetForRetry(string $kodeTenant): void
    {
        // Read current status first
        $stmt = $this->pdo->prepare(
            "SELECT android_build_status FROM saas_tenants WHERE kode_tenant = :kode LIMIT 1"
        );
        $stmt->execute([':kode' => $kodeTenant]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            throw new RuntimeException("TENANT_NOT_FOUND: {$kodeTenant}");
        }

        if ((string)$row['android_build_status'] !== 'failed') {
            throw new RuntimeException('BUILD_NOT_FAILED');
        }

        $stmt = $this->pdo->prepare(
            "UPDATE saas_tenants
             SET android_build_status = 'none',
                 android_build_error  = NULL
             WHERE kode_tenant = :kode
               AND android_build_status = 'failed'"
        );
        $stmt->execute([':kode' => $kodeTenant]);
    }

    /**
     * Return true if a build is currently active (pending or building).
     *
     * @param string $kodeTenant
     * @return bool
     */
    public function isActiveBuild(string $kodeTenant): bool
    {
        $stmt = $this->pdo->prepare(
            "SELECT android_build_status FROM saas_tenants WHERE kode_tenant = :kode LIMIT 1"
        );
        $stmt->execute([':kode' => $kodeTenant]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row === false) {
            return false;
        }

        return in_array((string)$row['android_build_status'], ['pending', 'building'], true);
    }

    // -------------------------------------------------------------------------
    // Artifact Retention Policy
    // -------------------------------------------------------------------------

    /**
     * List all builds older than $retentionDays with status 'ready'.
     *
     * This method is used for R2 storage cleanup planning — it does NOT delete
     * any artifacts. Call markArtifactDeleted() after the R2 object has been
     * removed externally.
     *
     * @param int $retentionDays Number of days to retain artifacts (default 90).
     * @return array<int,array{kode_tenant:string,version_name:string,created_at:string}>
     *         Each element has at minimum: kode_tenant, version_name, created_at.
     */
    public function listExpiredBuilds(int $retentionDays = 90): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT kode_tenant,
                    android_build_version  AS version_name,
                    android_build_completed_at AS created_at
             FROM saas_tenants
             WHERE android_build_status = 'ready'
               AND android_build_completed_at < DATE_SUB(NOW(), INTERVAL :days DAY)"
        );
        $stmt->execute([':days' => (int)$retentionDays]);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if (!is_array($rows)) {
            return [];
        }

        // Normalise: ensure required keys are always present as strings
        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'kode_tenant'  => (string)($row['kode_tenant']  ?? ''),
                'version_name' => (string)($row['version_name'] ?? ''),
                'created_at'   => (string)($row['created_at']   ?? ''),
            ];
        }
        return $result;
    }

    /**
     * Mark a tenant's APK artifact as deleted by setting apk_status to 'artifact_deleted'.
     *
     * Call this after the corresponding R2 object has been successfully removed.
     * No-op if the tenant/version does not exist in the table.
     *
     * @param string $kodeTenant  Tenant code.
     * @param string $versionName Version string (matched against android_build_version).
     */
    public function markArtifactDeleted(string $kodeTenant, string $versionName): void
    {
        $stmt = $this->pdo->prepare(
            "UPDATE saas_tenants
             SET android_build_status = 'artifact_deleted'
             WHERE kode_tenant            = :kode
               AND android_build_version  = :version"
        );
        $stmt->execute([
            ':kode'    => $kodeTenant,
            ':version' => $versionName,
        ]);
    }
}
