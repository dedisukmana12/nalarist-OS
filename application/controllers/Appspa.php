<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Appspa — Serves the React SPA shell (/app/*). Static assets under /app/assets
 * are served directly by Nginx.
 */
class Appspa extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        $impersonationOwner=(int)$this->session->userdata('nos_saas_impersonation_owner_id');
        $impersonationExpiry=(int)$this->session->userdata('nos_saas_impersonation_expires_at');
        if($impersonationOwner>0&&$impersonationExpiry>0&&$impersonationExpiry<=time()){
            $userId=(int)$this->session->userdata('user_id');
            $this->load->library('Auth_service', null, 'auth_service');
            $this->auth_service->logoutAudit($userId > 0 ? $userId : 0);
            $this->ion_auth->logout();
            $this->session->sess_destroy();
            redirect('auth');
            return;
        }
        $requestPath = trim((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $host = preg_replace('/:\d+$/', '', $host);
        $landingHosts = $this->landingHosts();
        $isLandingRoot = $requestPath === '' && in_array($host, $landingHosts, true);
        $isPublicOrOwner = strpos($requestPath, 'app/public') !== false
            || strpos($requestPath, 'app/saasowner') !== false
            || $requestPath === 'saasowner'
            || $isLandingRoot;
        // Public landing and public/owner application routes do not require school login.
        if (!$isPublicOrOwner && !$this->ion_auth->logged_in()) {
            redirect('auth');
            return;
        }
        $this->serveSpaShell();
    }

    private function landingHosts(): array
    {
        $hosts = [];
        if (defined('NOS_PLATFORM_HOSTS') && trim((string)NOS_PLATFORM_HOSTS) !== '') {
            foreach (explode(',', (string)NOS_PLATFORM_HOSTS) as $h) {
                $h = strtolower(preg_replace('/:\d+$/', '', trim($h)));
                if ($h !== '') $hosts[] = $h;
            }
        }
        foreach (['NOS_LANDING_DOMAIN', 'NOS_PUBLIC_DOMAIN'] as $constant) {
            if (!defined($constant)) continue;
            $host = strtolower(trim((string)constant($constant)));
            $host = preg_replace('/:\d+$/', '', $host);
            if ($host !== '') $hosts[] = $host;
        }
        return array_values(array_unique($hosts));
    }

    private function serveSpaShell(): void
    {
        $file = FCPATH . 'app/index.html';
        if (!is_file($file)) {
            http_response_code(503);
            echo 'Aplikasi modern belum dibangun (app/index.html tidak ditemukan).';
            return;
        }
        $html = (string)file_get_contents($file);
        $scriptSources = ["'self'"];
        if (preg_match_all('/<script(?![^>]*\bsrc=)[^>]*>(.*?)<\/script>/is', $html, $matches)) {
            foreach ($matches[1] as $inlineScript) {
                if ($inlineScript !== '') {
                    $scriptSources[] = "'sha256-" . base64_encode(hash('sha256', $inlineScript, true)) . "'";
                }
            }
        }
        $csp = implode('; ', [
            "default-src 'self'",
            'script-src ' . implode(' ', $scriptSources),
            "object-src 'none'",
            "base-uri 'self'",
            "frame-ancestors 'self'",
            "img-src 'self' data: blob: https:",
            "style-src 'self' 'unsafe-inline'",
            "font-src 'self' data:",
            "connect-src 'self' https:",
        ]);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Content-Security-Policy: ' . $csp);
        header('X-Frame-Options: SAMEORIGIN');
        header('X-Content-Type-Options: nosniff');
        echo $html;
    }

    public function platformRoot()
    {
        $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
        $host = preg_replace('/:\d+$/', '', $host);
        $ownerDomain = defined('NOS_OWNER_DOMAIN') ? strtolower((string)NOS_OWNER_DOMAIN) : '';
        if ($ownerDomain !== '' && $host === $ownerDomain) {
            redirect('app/saasowner');
            return;
        }
        if (in_array($host, $this->landingHosts(), true)) {
            $this->serveSpaShell();
            return;
        }
        redirect('auth');
    }

    public function saasownerRedirect($path = '')
    {
        redirect('app/saasowner' . ($path !== '' ? '/' . ltrim((string)$path, '/') : ''));
    }

    public function siswaRedirect($path = '')
    {
        redirect('app/siswa' . ($path !== '' ? '/' . ltrim((string)$path, '/') : ''));
    }

    public function orangtuaRedirect($path = '')
    {
        redirect('app/orangtua' . ($path !== '' ? '/' . ltrim((string)$path, '/') : ''));
    }

    public function legacyModuleRedirect($module = '')
    {
        if (!$this->ion_auth->logged_in()) {
            redirect('auth');
            return;
        }

        $inGroup = function (array $groups): bool {
            foreach ($groups as $group) {
                if ($this->ion_auth->in_group($group)) {
                    return true;
                }
            }
            return false;
        };
        $isAdminOrGuru = $inGroup(['admin', 'guru']);
        if (!$isAdminOrGuru && $inGroup(['siswa'])) {
            redirect('app/siswa');
            return;
        }
        if (!$isAdminOrGuru && $inGroup(['orangtua'])) {
            redirect('app/orangtua');
            return;
        }

        $routes = [
            '' => 'app',
            'dashboard' => 'app',
            'master' => 'app/master',
            'sdm' => 'app/sdm',
            'presensi' => 'app/presensi',
            'elearning' => 'app/elearning',
            'kurikulum' => 'app/kurikulum',
            'cbt' => 'app/cbt',
            'rapor' => 'app/rapor',
            'keuangan' => 'app/keuangan',
            'keuangan-institusi' => 'app/keuangan-institusi',
            'ai-studio' => 'app/ai-studio',
            'bk' => 'app/bk',
            'kesiswaan' => 'app/kesiswaan',
            'perpustakaan' => 'app/perpustakaan',
            'sarpras' => 'app/sarpras',
            'humas' => 'app/humas',
            'operasional' => 'app/operasional',
            'webprofile' => 'app/webprofile',
            'users' => 'app/users',
            'pengaturan' => 'app/pengaturan',
            'eksekutif' => 'app/eksekutif',
        ];
        $module = strtolower(trim((string)$module));
        redirect($routes[$module] ?? 'app');
    }

    public function publicRedirect($target = 'portal', $parameter = '')
    {
        $routes = [
            'portal' => 'portal',
            'ppdb' => 'ppdb',
            'ppdbDaftar' => 'ppdb?mode=daftar',
            'ppdbPortal' => 'ppdb?mode=portal',
            'ppdbReferral' => 'ppdb/referral',
            'alumni' => 'alumni',
            'landing' => 'landing',
        ];
        if ($target === 'portalRead') {
            redirect('app/public/portal/read/' . rawurlencode((string)$parameter));
            return;
        }
        if ($target === 'surat') {
            redirect('app/public/surat/' . rawurlencode((string)$parameter));
            return;
        }
        $path = $routes[$target] ?? 'portal';
        $qs = trim((string)($_SERVER['QUERY_STRING'] ?? ''));
        if ($qs !== '') {
            $path .= (strpos($path, '?') !== false ? '&' : '?') . $qs;
        }
        redirect('app/public/' . $path);
    }
}
