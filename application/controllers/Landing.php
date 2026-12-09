<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Landing — Public B2B SaaS Marketing Page & Lead Qualification Capture for NOS (Nalarist Operating System)
 */
class Landing extends CI_Controller
{
    private $master;

    public function __construct()
    {
        parent::__construct();
        $this->load->library(['session']);
        $this->load->helper(['url', 'form']);

        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';
        $db   = defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master';

        $this->master = $this->load->database([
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

        $this->ensureLeadsSchema();
    }

    private function ensureLeadsSchema()
    {
        if (!$this->master) return;
        $this->master->query("CREATE TABLE IF NOT EXISTS `saas_leads` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `nama_sekolah` VARCHAR(160) NOT NULL,
            `jenjang` VARCHAR(40) NOT NULL DEFAULT 'SMA / MA',
            `jumlah_siswa` INT UNSIGNED NOT NULL DEFAULT 250,
            `rentang_siswa` VARCHAR(40) NULL,
            `kabupaten_kota` VARCHAR(120) NULL,
            `nama_pic` VARCHAR(120) NOT NULL,
            `jabatan` VARCHAR(80) NULL,
            `no_wa` VARCHAR(30) NOT NULL,
            `kebutuhan_utama` VARCHAR(120) NULL,
            `paket_minat` VARCHAR(32) NOT NULL DEFAULT 'konsultasi',
            `butuh_custom_domain` TINYINT(1) NOT NULL DEFAULT 0,
            `sumber_lead` VARCHAR(60) NOT NULL DEFAULT 'landing_page',
            `status` ENUM('baru','dihubungi','demo','trial','closed_won','closed_lost') NOT NULL DEFAULT 'baru',
            `catatan` TEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Idempotently add new qualification columns if table existed from earlier draft
        $cols = [
            'rentang_siswa'   => "VARCHAR(40) NULL AFTER `jumlah_siswa`",
            'kabupaten_kota'  => "VARCHAR(120) NULL AFTER `rentang_siswa`",
            'jabatan'         => "VARCHAR(80) NULL AFTER `nama_pic`",
            'kebutuhan_utama' => "VARCHAR(120) NULL AFTER `no_wa`",
            'promo_code'      => "VARCHAR(60) NULL AFTER `paket_minat`",
        ];
        foreach ($cols as $col => $ddl) {
            if (!$this->master->field_exists($col, 'saas_leads')) {
                $this->master->query("ALTER TABLE `saas_leads` ADD COLUMN `{$col}` {$ddl}");
            }
        }
    }

    private function outputJson(array $payload, int $status = 200)
    {
        $this->output
            ->set_status_header($status)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function index()
    {
        $promo = strtoupper((string)preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$this->input->get('promo', true)));
        $ref   = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$this->input->get('ref', true));
        $packages = [];
        $appliedPromo = null;
        if ($this->master) {
            $this->load->library('Saas_backoffice_service', null, 'saas_backoffice_service');
            $catalog = $this->saas_backoffice_service->publicCatalog($promo !== '' ? $promo : null);
            $packages = $catalog['packages'] ?? [];
            $appliedPromo = $catalog['applied_promo'] ?? null;
        }

        $this->load->view('saas/landing', [
            'packages'      => $packages,
            'applied_promo' => $appliedPromo,
            'promo_code'    => $promo,
            'ref'           => $ref ?: 'landing_page',
            'flash'         => $this->session->flashdata('landing_flash'),
            'flash_ok'      => (bool)$this->session->flashdata('landing_flash_ok'),
        ]);
    }

    public function submit_trial()
    {
        $isAjax = $this->input->is_ajax_request();
        if ($this->input->method() !== 'post') {
            if ($isAjax) {
                $this->outputJson(['status' => false, 'message' => 'Metode tidak diizinkan.'], 405);
                return;
            }
            redirect('landing');
            return;
        }

        $namaPic   = trim((string)$this->input->post('nama_pic', true));
        $sekolah   = trim((string)$this->input->post('nama_sekolah', true));
        $jabatan   = trim((string)$this->input->post('jabatan', true));
        $jenjang   = trim((string)$this->input->post('jenjang', true)) ?: 'SMA / MA';
        $kabKota   = trim((string)$this->input->post('kabupaten_kota', true));
        $rentang   = trim((string)$this->input->post('rentang_siswa', true)) ?: '150 - 300 siswa';
        $waRaw     = trim((string)$this->input->post('no_wa', true));
        $waDigits  = preg_replace('/[^0-9]/', '', $waRaw);
        $kebutuhan = trim((string)$this->input->post('kebutuhan_utama', true)) ?: 'Jadwalkan Demo Produk';
        $paket     = trim((string)$this->input->post('paket_minat', true)) ?: 'konsultasi';
        $ref       = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$this->input->post('ref', true)) ?: 'landing_page';

        if ($namaPic === '' || $sekolah === '' || strlen($waDigits) < 9) {
            $errMsg = 'Mohon lengkapi Nama, Nama Sekolah/Yayasan, dan Nomor WhatsApp aktif (minimal 9 digit).';
            if ($isAjax) {
                $this->outputJson(['status' => false, 'message' => $errMsg], 422);
                return;
            }
            $this->session->set_flashdata('landing_flash', $errMsg);
            $this->session->set_flashdata('landing_flash_ok', false);
            redirect('landing#konsultasi-demo');
            return;
        }

        $estMap = [
            '< 150 siswa'      => 120,
            '150 - 300 siswa'  => 250,
            '301 - 600 siswa'  => 450,
            '601 - 1.000 siswa'=> 800,
            '> 1.000 siswa'    => 1200,
        ];
        $estSiswa = $estMap[$rentang] ?? 250;

        $savedId = 0;
        if ($this->master) {
            $promoCode = strtoupper((string)preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$this->input->post('promo_code', true)));
            $leadRow = [
                'nama_sekolah'        => $sekolah,
                'jenjang'             => $jenjang,
                'jumlah_siswa'        => $estSiswa,
                'rentang_siswa'       => $rentang,
                'kabupaten_kota'      => $kabKota ?: null,
                'nama_pic'            => $namaPic,
                'jabatan'             => $jabatan ?: null,
                'no_wa'               => $waRaw,
                'kebutuhan_utama'     => $kebutuhan,
                'paket_minat'         => $paket,
                'butuh_custom_domain' => !empty($this->input->post('butuh_custom_domain')) ? 1 : 0,
                'sumber_lead'         => $ref,
            ];
            if ($promoCode !== '' && $this->master->field_exists('promo_code', 'saas_leads')) {
                $leadRow['promo_code'] = mb_substr($promoCode, 0, 60);
            }
            $ok = $this->master->insert('saas_leads', $leadRow);
            if ($ok) {
                $savedId = (int)$this->master->insert_id();
            }
        }

        if ($savedId <= 0) {
            $errMsg = 'Gagal menyimpan permintaan saat ini. Silakan coba kembali beberapa saat lagi.';
            if ($isAjax) {
                $this->outputJson(['status' => false, 'message' => $errMsg], 500);
                return;
            }
            $this->session->set_flashdata('landing_flash', $errMsg);
            $this->session->set_flashdata('landing_flash_ok', false);
            redirect('landing#konsultasi-demo');
            return;
        }

        $okMsg = "Permintaan #{$savedId} untuk {$sekolah} berhasil tercatat. Tim NOS akan menghubungi WhatsApp {$waRaw} untuk penjadwalan demo dan assessment awal.";
        if ($isAjax) {
            $this->outputJson([
                'status'  => true,
                'lead_id' => $savedId,
                'message' => $okMsg,
            ]);
            return;
        }
        $this->session->set_flashdata('landing_flash', $okMsg);
        $this->session->set_flashdata('landing_flash_ok', true);
        redirect('landing#konsultasi-demo');
    }
}
