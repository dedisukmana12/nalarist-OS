<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/Public_exception.php';
require_once __DIR__ . '/Public_security.php';

/** Public SaaS marketing data and lead capture, always backed by the master database. */
class Saas_public_service
{
    protected $ci;
    protected $master;
    protected $sec;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('Public_security', null, 'public_security');
        $this->sec = $this->ci->public_security;
        $this->master = $this->ci->load->database([
            'dsn' => '',
            'hostname' => defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost',
            'username' => defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app',
            'password' => defined('NOS_DB_PASS') ? NOS_DB_PASS : '',
            'database' => defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master',
            'dbdriver' => 'mysqli',
            'dbprefix' => '',
            'pconnect' => FALSE,
            'db_debug' => FALSE,
            'char_set' => 'utf8mb4',
            'dbcollat' => 'utf8mb4_unicode_ci',
        ], true);
        $this->ensureLeadsSchema();
    }

    protected function ensureLeadsSchema(): void
    {
        if (!$this->master) return;
        $this->master->query('CREATE TABLE IF NOT EXISTS `saas_leads` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `nama_sekolah` VARCHAR(160) NOT NULL,
            `jenjang` VARCHAR(40) NOT NULL DEFAULT "SMA / MA",
            `jumlah_siswa` INT UNSIGNED NOT NULL DEFAULT 250,
            `rentang_siswa` VARCHAR(40) NULL,
            `kabupaten_kota` VARCHAR(120) NULL,
            `nama_pic` VARCHAR(120) NOT NULL,
            `jabatan` VARCHAR(80) NULL,
            `no_wa` VARCHAR(30) NOT NULL,
            `kebutuhan_utama` VARCHAR(120) NULL,
            `paket_minat` VARCHAR(32) NOT NULL DEFAULT "konsultasi",
            `butuh_custom_domain` TINYINT(1) NOT NULL DEFAULT 0,
            `sumber_lead` VARCHAR(60) NOT NULL DEFAULT "landing_page",
            `status` ENUM("baru","dihubungi","demo","trial","closed_won","closed_lost") NOT NULL DEFAULT "baru",
            `catatan` TEXT NULL,
            `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        $columns = [
            'rentang_siswa' => 'VARCHAR(40) NULL AFTER `jumlah_siswa`',
            'kabupaten_kota' => 'VARCHAR(120) NULL AFTER `rentang_siswa`',
            'jabatan' => 'VARCHAR(80) NULL AFTER `nama_pic`',
            'kebutuhan_utama' => 'VARCHAR(120) NULL AFTER `no_wa`',
            'promo_code' => 'VARCHAR(60) NULL AFTER `paket_minat`',
        ];
        foreach ($columns as $column => $ddl) {
            if (!$this->master->field_exists($column, 'saas_leads')) $this->master->query("ALTER TABLE `saas_leads` ADD COLUMN `{$column}` {$ddl}");
        }
    }

    public function landing(?string $promoCode = null): array
    {
        $rows = [];
        if ($this->master) {
            if ($this->master->field_exists('is_active', 'saas_packages')) {
                $this->master->where('is_active', 1);
            }
            if ($this->master->field_exists('is_public', 'saas_packages')) {
                $this->master->where('is_public', 1);
            }
            if ($this->master->field_exists('sort_order', 'saas_packages')) {
                $this->master->order_by('sort_order', 'ASC');
            }
            $this->master->order_by('id', 'ASC');
            $rows = $this->master->get('saas_packages')->result();
        }
        $packages = array_map(function ($row) {
            $features = json_decode((string)($row->features_json ?? '{}'), true);
            $packageCode = (string)($row->package_code ?? $row->kode ?? '');
            $packageName = (string)($row->package_name ?? $row->nama ?? '');
            $priceMonthly = (int)($row->price_monthly ?? $row->harga_bulanan ?? 0);
            $priceAnnual = (int)($row->price_annual ?? $row->harga_tahunan ?? 0);
            $setupFee = (int)($row->setup_fee ?? $row->setup_amount ?? 0);
            $includeExambrowser = (int)($row->include_exambrowser ?? $row->exam_browser ?? 0);
            $isHighlighted = (int)($row->is_highlighted ?? 0);
            return [
                'id' => (int)$row->id,
                'kode' => $packageCode,
                'nama' => $packageName,
                'package_code' => $packageCode,
                'package_name' => $packageName,
                'harga_bulanan' => $priceMonthly,
                'harga_tahunan' => $priceAnnual,
                'price_monthly' => $priceMonthly,
                'price_annual' => $priceAnnual,
                'setup_fee' => $setupFee,
                'max_siswa' => (int)($row->max_siswa ?? 0),
                'ai_quota_monthly' => (int)($row->ai_quota_monthly ?? 0),
                'include_custom_domain' => (int)($row->include_custom_domain ?? 0),
                'include_exambrowser' => $includeExambrowser,
                'is_highlighted' => $isHighlighted,
                'features' => is_array($features) ? $features : new stdClass(),
            ];
        }, $rows);
        $tenantCount = $this->master ? (int)$this->master->count_all('saas_tenants') : 0;
        $baseDomain = defined('NOS_SAAS_BASE_DOMAIN') && trim((string)NOS_SAAS_BASE_DOMAIN) !== ''
            ? trim((string)NOS_SAAS_BASE_DOMAIN)
            : 'localhost';
        $platformUrl = defined('NOS_PLATFORM_URL') && trim((string)NOS_PLATFORM_URL) !== ''
            ? rtrim(trim((string)NOS_PLATFORM_URL), '/')
            : ('https://' . (defined('NOS_LANDING_DOMAIN') && trim((string)NOS_LANDING_DOMAIN) !== '' ? trim((string)NOS_LANDING_DOMAIN) : $baseDomain));
        $demoHost = defined('NOS_DEMO_HOST') && trim((string)NOS_DEMO_HOST) !== ''
            ? trim((string)NOS_DEMO_HOST)
            : (defined('NOS_DEMO_URL') && trim((string)NOS_DEMO_URL) !== ''
                ? (string)(parse_url((string)NOS_DEMO_URL, PHP_URL_HOST) ?: ('demo.' . $baseDomain))
                : ('demo.' . $baseDomain));
        $demoUrl = defined('NOS_DEMO_URL') && trim((string)NOS_DEMO_URL) !== ''
            ? trim((string)NOS_DEMO_URL)
            : ('https://' . $demoHost . '/auth');
        $rawHosts = defined('NOS_PLATFORM_HOSTS') && trim((string)NOS_PLATFORM_HOSTS) !== ''
            ? (string)NOS_PLATFORM_HOSTS
            : (defined('NOS_LANDING_DOMAIN') ? (string)NOS_LANDING_DOMAIN : '');
        $platformHosts = array_values(array_filter(array_map('strtolower', array_map('trim', explode(',', $rawHosts)))));
        return [
            'packages' => $packages,
            'stats' => [
                'tenants' => $tenantCount,
                'modules' => 18,
            ],
            'urls' => [
                'platform_url' => $platformUrl,
                'demo_url' => $demoUrl,
                'demo_host' => $demoHost,
                'platform_hosts' => $platformHosts,
            ],
        ];
    }

    public function submitLead(array $input): array
    {
        $this->sec->assertHoneypot($input);
        if (!$this->master) throw new Public_exception('Layanan lead belum tersedia.', 503, 'SERVICE_UNAVAILABLE');
        $ip = (string)$this->ci->input->ip_address();
        $this->sec->rateLimit($this->master, 'saas_public_rate_limit', 'saas_lead', $ip, 5, 3600);
        $school = $this->sec->text($input['nama_sekolah'] ?? '', 'Nama sekolah/yayasan', 160);
        $name = $this->sec->text($input['nama_pic'] ?? '', 'Nama lengkap', 120);
        $phone = $this->sec->phone($input['no_wa'] ?? '');
        $level = $this->sec->enumValue($input['jenjang'] ?? 'SMA / MA', ['SD / MI', 'SMP / MTs', 'SMA / MA', 'SMK', 'Yayasan / Multi-Unit'], 'Jenjang', 'SMA / MA');
        $range = $this->sec->enumValue($input['rentang_siswa'] ?? '150 - 300 siswa', ['< 150 siswa', '150 - 300 siswa', '301 - 600 siswa', '601 - 1.000 siswa', '> 1.000 siswa'], 'Rentang siswa', '150 - 300 siswa');
        $estimate = ['< 150 siswa' => 120, '150 - 300 siswa' => 250, '301 - 600 siswa' => 450, '601 - 1.000 siswa' => 800, '> 1.000 siswa' => 1200];
        $ref = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($input['ref'] ?? 'landing_page')) ?: 'landing_page';
        $partnerId = null;
        $referralCode = null;
        if ($ref !== 'landing_page' && $this->master->table_exists('saas_partners')) {
            $partner = $this->master->select('id, code')->where('code', $ref)->where('active', 1)->limit(1)->get('saas_partners')->row();
            if ($partner) {
                $partnerId = (int)$partner->id;
                $referralCode = (string)$partner->code;
            }
        }
        $payload = [
            'nama_sekolah' => $school,
            'jenjang' => $level,
            'jumlah_siswa' => $estimate[$range],
            'rentang_siswa' => $range,
            'kabupaten_kota' => $this->sec->optionalText($input['kabupaten_kota'] ?? '', 120),
            'nama_pic' => $name,
            'jabatan' => $this->sec->optionalText($input['jabatan'] ?? '', 80),
            'no_wa' => $phone,
            'kebutuhan_utama' => $this->sec->optionalText($input['kebutuhan_utama'] ?? 'Jadwalkan Demo Produk', 120),
            'paket_minat' => $this->sec->optionalText($input['paket_minat'] ?? 'konsultasi', 80) ?: 'konsultasi',
            'butuh_custom_domain' => !empty($input['butuh_custom_domain']) ? 1 : 0,
            'sumber_lead' => mb_substr($ref, 0, 60),
            'catatan' => $this->sec->optionalText($input['catatan'] ?? '', 2000),
        ];
        $promoCode = strtoupper((string)preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($input['promo_code'] ?? '')));
        if ($promoCode !== '' && $this->master->field_exists('promo_code', 'saas_leads')) {
            $payload['promo_code'] = mb_substr($promoCode, 0, 60);
        }
        if ($partnerId !== null) {
            if ($this->master->field_exists('partner_id', 'saas_leads')) {
                $payload['partner_id'] = $partnerId;
            }
            if ($this->master->field_exists('referral_code', 'saas_leads')) {
                $payload['referral_code'] = $referralCode;
            }
        }
        $ok = $this->master->insert('saas_leads', $payload);
        if (!$ok) throw new Public_exception('Permintaan gagal disimpan. Silakan coba lagi.', 500, 'LEAD_SAVE_FAILED');
        return [
            'id' => (int)$this->master->insert_id(),
            'message' => 'Terima kasih. Tim NOS akan menghubungi Anda untuk demo dan assessment awal.',
        ];
    }
}
