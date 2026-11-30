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
        $requestPath = trim((string)parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
        $isPublic = strpos($requestPath, 'app/public') !== false;
        if (!$isPublic && !$this->ion_auth->logged_in()) {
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

    public function siswaRedirect($path = '')
    {
        redirect('app/siswa' . ($path !== '' ? '/' . ltrim((string)$path, '/') : ''));
    }

    public function orangtuaRedirect($path = '')
    {
        redirect('app/orangtua' . ($path !== '' ? '/' . ltrim((string)$path, '/') : ''));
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
