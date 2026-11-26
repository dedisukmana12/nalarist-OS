<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Saasowner_model — Manages nos_saas_master tenants, packages, domains, and 1-Click Provisioning
 */
class Saasowner_model extends CI_Model
{
    private $master;

    public function __construct()
    {
        parent::__construct();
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
            'db_debug' => (ENVIRONMENT !== 'production'),
            'char_set' => 'utf8mb4',
            'dbcollat' => 'utf8mb4_unicode_ci',
        ], true);
    }

    public function authenticate($username, $password)
    {
        $row = $this->master->get_where('saas_superadmins', ['username' => trim((string)$username)])->row();
        if ($row && password_verify($password, $row->password_hash)) {
            $this->master->where('id', (int)$row->id)->update('saas_superadmins', ['last_login' => date('Y-m-d H:i:s')]);
            return $row;
        }
        return null;
    }

    public function getPackages()
    {
        return $this->master->order_by('id', 'ASC')->get('saas_packages')->result();
    }

    public function getTenants()
    {
        $tenants = $this->master->select('t.*, p.nama AS nama_paket, p.kode AS kode_paket, p.harga_bulanan, p.ai_quota_monthly')
            ->from('saas_tenants t')
            ->join('saas_packages p', 'p.id = t.package_id', 'left')
            ->order_by('t.id', 'DESC')
            ->get()->result();

        $domains = [];
        foreach ($this->master->order_by('is_primary', 'DESC')->get('saas_domains')->result() as $d) {
            $domains[(int)$d->tenant_id][] = $d;
        }
        foreach ($tenants as $t) {
            $t->domains = $domains[(int)$t->id] ?? [];
        }
        return $tenants;
    }

    public function getDashboardStats()
    {
        $tenants = $this->getTenants();
        $active = 0; $trial = 0; $mrr = 0; $customDomains = 0;
        foreach ($tenants as $t) {
            if ($t->status === 'active') {
                $active++;
                $mrr += (int)$t->harga_bulanan;
            } elseif ($t->status === 'trial') {
                $trial++;
            }
            foreach ($t->domains as $d) {
                if ((int)$d->is_custom_domain === 1) $customDomains++;
            }
        }
        return [
            'total_tenants'  => count($tenants),
            'active_tenants' => $active,
            'trial_tenants'  => $trial,
            'custom_domains' => $customDomains,
            'mrr'            => $mrr,
        ];
    }

    public function provisionTenant(array $in)
    {
        $kode = preg_replace('/[^a-z0-9_]/', '', strtolower(trim((string)($in['kode_tenant'] ?? ''))));
        $nama = trim((string)($in['nama_sekolah'] ?? ''));
        $sub  = strtolower(trim((string)($in['subdomain'] ?? '')));
        $cust = strtolower(trim((string)($in['custom_domain'] ?? '')));
        $pkgId = (int)($in['package_id'] ?? 2);
        $status = in_array(($in['status'] ?? 'trial'), ['trial', 'active'], true) ? $in['status'] : 'trial';
        $exp = trim((string)($in['expired_at'] ?? '')) ?: date('Y-m-d', strtotime('+30 days'));

        if ($kode === '' || $nama === '' || $sub === '') {
            return ['status' => false, 'message' => 'Kode tenant, nama sekolah, dan subdomain wajib diisi.'];
        }
        if ($this->master->get_where('saas_tenants', ['kode_tenant' => $kode])->row()) {
            return ['status' => false, 'message' => "Kode tenant '{$kode}' sudah terdaftar."];
        }
        if ($this->master->get_where('saas_domains', ['domain' => $sub])->row()) {
            return ['status' => false, 'message' => "Domain '{$sub}' sudah digunakan."];
        }

        $dbName = 'nos_t_' . $kode;
        $templateDb = defined('NOS_DEFAULT_DB') ? NOS_DEFAULT_DB : 'nos_staging';

        // 1. Create tenant database & clone clean schema from template
        $this->master->query("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $tables = $this->master->query("SHOW TABLES FROM `{$templateDb}`")->result_array();
        foreach ($tables as $row) {
            $tbl = reset($row);
            $this->master->query("CREATE TABLE IF NOT EXISTS `{$dbName}`.`{$tbl}` LIKE `{$templateDb}`.`{$tbl}`");
        }

        // 2. Seed essential reference tables (groups, setting, master_tp, master_smt, admin user)
        foreach (['groups', 'master_tp', 'master_smt', 'level_guru'] as $refTbl) {
            if ((int)$this->master->query("SELECT COUNT(*) c FROM `{$dbName}`.`{$refTbl}`")->row()->c === 0) {
                $this->master->query("INSERT IGNORE INTO `{$dbName}`.`{$refTbl}` SELECT * FROM `{$templateDb}`.`{$refTbl}`");
            }
        }
        $this->master->query("INSERT INTO `{$dbName}`.`setting` (id_setting, sekolah, nama_aplikasi, jenjang, satuan_pendidikan) VALUES (1, ?, 'NOS', 3, 2) ON DUPLICATE KEY UPDATE sekolah = VALUES(sekolah)", [$nama]);

        $adminUser = trim((string)($in['admin_username'] ?? 'admin')) ?: 'admin';
        $adminPass = (string)($in['admin_password'] ?? 'admin123') ?: 'admin123';
        $hash      = password_hash($adminPass, PASSWORD_BCRYPT);
        $this->master->query("INSERT IGNORE INTO `{$dbName}`.`users` (id, ip_address, username, password, email, created_on, active, first_name) VALUES (1, '127.0.0.1', ?, ?, ?, UNIX_TIMESTAMP(), 1, 'Administrator')", [$adminUser, $hash, $adminUser . '@' . $sub]);
        $this->master->query("INSERT IGNORE INTO `{$dbName}`.`users_groups` (user_id, group_id) VALUES (1, 1)");

        // 3. Register in nos_saas_master
        $this->master->insert('saas_tenants', [
            'kode_tenant'   => $kode,
            'nama_sekolah'  => $nama,
            'db_name'       => $dbName,
            'package_id'    => $pkgId,
            'status'        => $status,
            'trial_ends_at' => $status === 'trial' ? $exp : null,
            'expired_at'    => $exp,
        ]);
        $tenantId = (int)$this->master->insert_id();

        $this->master->insert('saas_domains', [
            'tenant_id'        => $tenantId,
            'domain'           => $sub,
            'is_primary'       => 1,
            'is_custom_domain' => 0,
            'ssl_status'       => 'active',
        ]);

        if ($cust !== '') {
            $this->master->insert('saas_domains', [
                'tenant_id'         => $tenantId,
                'domain'            => $cust,
                'is_primary'        => 0,
                'is_custom_domain'  => 1,
                'ssl_status'        => 'pending',
                'domain_expires_at' => date('Y-m-d', strtotime('+1 year')),
                'domain_price_sell' => (int)($in['domain_price_sell'] ?? 450000),
            ]);
        }

        // 4. Create isolated upload folder
        $upDir = FCPATH . 'uploads/tenants/' . $kode;
        if (!is_dir($upDir)) {
            @mkdir($upDir, 0775, true);
        }

        return [
            'status'    => true,
            'tenant_id' => $tenantId,
            'db_name'   => $dbName,
            'message'   => "Sekolah '{$nama}' berhasil di-provision! Database: {$dbName}, Domain: {$sub}, Admin: {$adminUser}.",
        ];
    }

    public function updateTenant($id, array $in)
    {
        $upd = [];
        if (!empty($in['status']) && in_array($in['status'], ['trial', 'active', 'grace_period', 'suspended', 'expired'], true)) {
            $upd['status'] = $in['status'];
        }
        if (!empty($in['package_id'])) {
            $upd['package_id'] = (int)$in['package_id'];
        }
        if (!empty($in['expired_at'])) {
            $upd['expired_at'] = $in['expired_at'];
        }
        if (!$upd) return false;
        return $this->master->where('id', (int)$id)->update('saas_tenants', $upd);
    }

    public function addDomain($tenantId, $domain, $isCustom = 1, $price = 450000)
    {
        $domain = strtolower(trim((string)$domain));
        if ($domain === '' || $this->master->get_where('saas_domains', ['domain' => $domain])->row()) {
            return false;
        }
        return $this->master->insert('saas_domains', [
            'tenant_id'         => (int)$tenantId,
            'domain'            => $domain,
            'is_primary'        => 0,
            'is_custom_domain'  => $isCustom ? 1 : 0,
            'ssl_status'        => $isCustom ? 'pending' : 'active',
            'domain_expires_at' => $isCustom ? date('Y-m-d', strtotime('+1 year')) : null,
            'domain_price_sell' => (int)$price,
        ]);
    }

    public function getCentralAiConfig()
    {
        return $this->master->get_where('saas_ai_config', ['id' => 1])->row();
    }

    public function saveCentralAiConfig(array $in)
    {
        $upd = [
            'provider'  => trim((string)($in['provider'] ?? 'mantahost')),
            'api_url'   => trim((string)($in['api_url'] ?? '')),
            'model'     => trim((string)($in['model'] ?? '')),
            'is_active' => !empty($in['is_active']) ? 1 : 0,
        ];
        if (isset($in['api_key']) && trim((string)$in['api_key']) !== '') {
            $upd['api_key'] = trim((string)$in['api_key']);
        }
        return $this->master->where('id', 1)->update('saas_ai_config', $upd);
    }

    public function topupAiCredit($tenantId, $amount)
    {
        $amt = max(1, (int)$amount);
        return $this->master->set('ai_quota_bonus', 'ai_quota_bonus + ' . $amt, false)
            ->where('id', (int)$tenantId)->update('saas_tenants');
    }

    public function setAiMode($tenantId, $mode)
    {
        $m = ($mode === 'byok') ? 'byok' : 'managed';
        return $this->master->where('id', (int)$tenantId)->update('saas_tenants', ['ai_mode' => $m]);
    }
}
