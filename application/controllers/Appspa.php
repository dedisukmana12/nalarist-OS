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
            $this->ion_auth->logout();
            $this->session->sess_destroy();
            redirect('auth');
            return;
        }
        $requestPath = trim((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
        $isPublicOrOwner = strpos($requestPath, 'app/public') !== false
            || strpos($requestPath, 'app/saasowner') !== false
            || $requestPath === 'saasowner';
        // Allow /app/public, /app/saasowner, and /saasowner without login check
        if (!$isPublicOrOwner && !$this->ion_auth->logged_in()) {
            redirect('auth');
            return;
        }
        $file = FCPATH . 'app/index.html';
        if (!is_file($file)) {
            http_response_code(503);
            echo 'Aplikasi modern belum dibangun (app/index.html tidak ditemukan).';
            return;
        }
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo file_get_contents($file);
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
        if ($host === 'nalarist-os.duckdns.org' || $host === 'www.nalarist-os.duckdns.org') {
            redirect('app/public/landing');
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
        redirect('app/public/' . $path);
    }
}
