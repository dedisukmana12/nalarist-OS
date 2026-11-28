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
        if (!$this->ion_auth->logged_in()) {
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
}
