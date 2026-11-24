<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
 * Konfigurasi Integrasi AI Multi-Provider (OpenAI-Compatible) untuk GarudaCBT.
 * JANGAN COMMIT file konfigurasi dengan API Key asli ke repositori!
 * Salin file ini menjadi ai_config.php atau atur langsung melalui
 * Dashboard Admin -> Pengaturan -> Pengaturan AI.
 */

$config['ai_provider']        = 'mantahost';
$config['mantahost_api_url']  = 'https://api.mantahost.com/api/v1/ai/v1/chat/completions';
$config['mantahost_api_key']  = 'sk-mh-GANTI_DENGAN_API_KEY_ANDA';
$config['mantahost_model']    = 'gpt-5-6-terra';
$config['ai_timeout']         = 180;

// Path template master dokumen .docx format AKM GarudaCBT
$config['template_soal_docx'] = FCPATH . 'uploads/import/format/format_soal_akm.docx';
