<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * MY_Security — Bridges X-CSRF-TOKEN header to CI3 CSRF verification, makes
 * PUT/PATCH/DELETE subject to the same CSRF check as POST, and returns JSON
 * (instead of HTML) on CSRF failure for API/JSON requests.
 */
class MY_Security extends CI_Security
{
    public function csrf_verify()
    {
        $method = isset($_SERVER['REQUEST_METHOD']) ? strtoupper($_SERVER['REQUEST_METHOD']) : 'GET';
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            if (!isset($_POST[$this->_csrf_token_name]) && !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
                $_POST[$this->_csrf_token_name] = (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
            }
            if ($method !== 'POST') {
                // CI core only verifies POST; treat other state-changing verbs identically.
                $_SERVER['REQUEST_METHOD'] = 'POST';
                try {
                    return parent::csrf_verify();
                } finally {
                    $_SERVER['REQUEST_METHOD'] = $method;
                }
            }
        }
        return parent::csrf_verify();
    }

    public function csrf_show_error()
    {
        $uri    = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '';
        $accept = isset($_SERVER['HTTP_ACCEPT']) ? (string) $_SERVER['HTTP_ACCEPT'] : '';
        if (stripos($uri, '/api/v1/') !== false || stripos($accept, 'application/json') !== false) {
            if (!headers_sent()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode([
                'success' => false,
                'code'    => 'CSRF_MISMATCH',
                'message' => 'Sesi keamanan (CSRF) tidak valid atau telah berakhir. Silakan muat ulang halaman.',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        parent::csrf_show_error();
    }
}
