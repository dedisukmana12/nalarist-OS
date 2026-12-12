<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/Ai_provider_service.php';
require_once __DIR__ . '/Ai_quota_service.php';

/**
 * Ryu_service — RYU AI Companion facade.
 *
 * Orchestrates quota check, system prompt construction, provider dispatch,
 * and usage logging for the RYU AI assistant.
 */
class Ryu_service
{
    protected $ci;
    protected $master;
    /** @var Ai_provider_service */
    protected $providerService;
    /** @var Ai_quota_service */
    protected $quotaService;

    public function __construct()
    {
        $this->ci =& get_instance();
        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';
        $db   = defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master';
        $this->master = $this->ci->load->database([
            'dsn'      => '',
            'hostname' => $host,
            'username' => $user,
            'password' => $pass,
            'database' => $db,
            'dbdriver' => 'mysqli',
            'dbprefix' => '',
            'pconnect' => FALSE,
            'db_debug' => FALSE,
            'char_set' => 'utf8mb4',
            'dbcollat' => 'utf8mb4_unicode_ci',
        ], true);

        $this->ci->load->library('Ai_provider_service', null, 'ryu_provider');
        $this->ci->load->library('Ai_quota_service', null, 'ryu_quota');
        $this->providerService = $this->ci->ryu_provider;
        $this->quotaService    = $this->ci->ryu_quota;
    }

    /**
     * Resolve the integer tenant ID from NOS_TENANT_CODE via nos_saas_master.
     */
    protected function getTenantId(): int
    {
        $kode = defined('NOS_TENANT_CODE') ? NOS_TENANT_CODE : '';
        if ($kode === '') {
            return 0;
        }
        try {
            $row = $this->master->get_where('saas_tenants', ['kode_tenant' => $kode])->row();
            if ($row && isset($row->id)) {
                return (int) $row->id;
            }
        } catch (Throwable $e) {
            log_message('error', 'Ryu_service::getTenantId error: ' . $e->getMessage());
        }
        return 0;
    }

    /**
     * Ask RYU a question on behalf of a school user.
     *
     * @param string $userMessage  The user's message
     * @param array  $schoolContext School data context (e.g. schedule, class info)
     * @param string $role         User role label (guru, siswa, operator, etc.)
     * @param string $namaSekolah  School name for the persona prompt
     * @return string              RYU's response
     */
    public function ask(string $userMessage, array $schoolContext = [], string $role = 'pengguna', string $namaSekolah = 'Sekolah'): string
    {
        $tenantId = $this->getTenantId();

        // Estimate tokens for the prompt
        $estimatedTokens = $this->providerService->countTokens($userMessage);
        if ($estimatedTokens < 1) {
            $estimatedTokens = 1;
        }

        // Check and consume quota
        if ($tenantId > 0 && !$this->quotaService->consumeQuota($tenantId, $estimatedTokens)) {
            return 'Kuota RYU bulan ini sudah habis. Hubungi administrator sekolah untuk topup.';
        }

        // Build system prompt
        $systemPrompt = "Kamu adalah RYU, asisten AI NOS yang membantu {$role} di {$namaSekolah}. "
            . "Kamu hanya membahas hal yang berkaitan dengan data dan kegiatan sekolah. "
            . "Jawab dalam Bahasa Indonesia yang ramah dan profesional.";

        // Dispatch to provider
        $response = $this->providerService->chat($userMessage, $schoolContext, $systemPrompt);

        // Log response token usage
        if ($tenantId > 0) {
            $responseTokens = $this->providerService->countTokens($response);
            if ($responseTokens > 0) {
                try {
                    $this->master->insert('saas_ai_quota_logs', [
                        'tenant_id'   => $tenantId,
                        'action_type' => 'consume',
                        'tokens'      => $responseTokens,
                        'keterangan'  => 'RYU response tokens',
                    ]);
                } catch (Throwable $e) {
                    log_message('error', 'Ryu_service response token log error: ' . $e->getMessage());
                }
            }
        }

        return $response;
    }

    /**
     * Build school context data for the given role and user.
     * This is a placeholder; it will be expanded in the RYU Proaktif step.
     *
     * @param string $role   User role
     * @param int    $userId User's integer ID
     * @return array         Context data array
     */
    public function buildSchoolContext(string $role, int $userId): array
    {
        return ['role' => $role, 'user_id' => $userId];
    }
}
