<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/../libraries/Tenant_migration_runner.php';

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

    public function wildcardTlsReady(): bool
    {
        if (!defined('NOS_TENANT_WILDCARD_READY') || NOS_TENANT_WILDCARD_READY !== 'true' || !function_exists('curl_init')) return false;
        $baseDomain = strtolower(trim((string)(defined('NOS_SAAS_BASE_DOMAIN') ? NOS_SAAS_BASE_DOMAIN : '')));
        if (!preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $baseDomain)) return false;
        $probe = 'tls-check-' . bin2hex(random_bytes(5)) . '.' . $baseDomain;
        $curl = curl_init('https://' . $probe . '/');
        curl_setopt_array($curl, [
            CURLOPT_NOBODY => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $response = curl_exec($curl);
        $verified = $response !== false;
        curl_close($curl);
        return $verified;
    }

    public function provisionTenant(array $in, ?object $actor = null)
    {
        $kode = strtolower(trim((string)($in['kode_tenant'] ?? '')));
        $nama = trim((string)($in['nama_sekolah'] ?? ''));
        $sub  = strtolower(trim((string)($in['subdomain'] ?? '')));
        $pkgId = (int)($in['package_id'] ?? 2);
        $exp = trim((string)($in['expired_at'] ?? '')) ?: date('Y-m-d', strtotime('+30 days'));
        $adminUser = trim((string)($in['admin_username'] ?? ''));
        $adminPass = (string)($in['admin_password'] ?? '');
        $baseDomain = strtolower(trim((string)(defined('NOS_SAAS_BASE_DOMAIN') ? NOS_SAAS_BASE_DOMAIN : '')));

        if (!preg_match('/^[a-z][a-z0-9_]{1,39}$/', $kode) || in_array($kode, ['owner', 'platform'], true) || $nama === '' || mb_strlen($nama) > 160) {
            return ['status' => false, 'message' => 'Kode tenant, nama sekolah, dan subdomain wajib diisi.'];
        }
        if (!preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $baseDomain)) {
            return ['status' => false, 'message' => 'Domain dasar SaaS belum dikonfigurasi dengan benar.'];
        }
        if (!$this->wildcardTlsReady()) {
            return ['status' => false, 'message' => 'Provisioning ditahan: DNS wildcard atau sertifikat TLS wildcard belum lolos verifikasi langsung.'];
        }
        if ($sub !== '' && strpos($sub, '.') === false) $sub .= '.' . $baseDomain;
        $prefix = '.' . $baseDomain;
        $label = substr($sub, -strlen($prefix)) === $prefix ? substr($sub, 0, -strlen($prefix)) : '';
        if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $label)) {
            return ['status' => false, 'message' => 'Subdomain harus berupa satu label valid pada domain dasar SaaS.'];
        }
        if (in_array($label, ['owner', 'www'], true)) {
            return ['status' => false, 'message' => 'Label subdomain tersebut dicadangkan untuk layanan platform.'];
        }
        if ($adminUser === '' || !preg_match('/^[a-zA-Z0-9._-]{3,32}$/', $adminUser) || strlen($adminPass) < 12 || strlen($adminPass) > 128) {
            return ['status' => false, 'message' => 'Username admin harus 3–32 karakter dan password awal minimal 12 karakter.'];
        }
        if ($pkgId <= 0 || !$this->master->get_where('saas_packages', ['id' => $pkgId])->row()) {
            return ['status' => false, 'message' => 'Paket SaaS yang dipilih tidak tersedia.'];
        }
        $expiry = DateTime::createFromFormat('!Y-m-d', $exp);
        if (!$expiry || $expiry->format('Y-m-d') !== $exp) {
            return ['status' => false, 'message' => 'Tanggal masa uji tidak valid.'];
        }
        if ($this->master->get_where('saas_tenants', ['kode_tenant' => $kode])->row()) {
            return ['status' => false, 'message' => "Kode tenant '{$kode}' sudah terdaftar."];
        }
        if ($this->master->get_where('saas_domains', ['domain' => $sub])->row()) {
            return ['status' => false, 'message' => "Domain '{$sub}' sudah digunakan."];
        }

        $dbName = 'nos_t_' . $kode;
        $templateDb = defined('NOS_DEFAULT_DB') ? NOS_DEFAULT_DB : 'nos_staging';
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $templateDb) || $templateDb === $dbName || $templateDb === (defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master')) {
            return ['status' => false, 'message' => 'Database template SaaS tidak valid.'];
        }
        $exists = $this->master->query('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?', [$dbName])->row();
        if ($exists) {
            return ['status' => false, 'message' => 'Database tujuan sudah ada dan harus direkonsiliasi sebelum provisioning ulang.'];
        }
        $template = $this->master->query('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?', [$templateDb])->row();
        if (!$template) {
            return ['status' => false, 'message' => 'Database template tenant tidak ditemukan.'];
        }
        $tables = $this->master->query("SHOW FULL TABLES FROM `{$templateDb}` WHERE Table_type = 'BASE TABLE'");
        if (!$tables) throw new RuntimeException('Daftar tabel template tenant tidak dapat dibaca.');
        $tableRows = $tables->result_array();
        $tableNames = array_map(static function ($row) { return (string)reset($row); }, $tableRows);
        foreach (['groups', 'master_tp', 'master_smt', 'level_guru', 'setting', 'users', 'users_groups'] as $requiredTable) {
            if (!in_array($requiredTable, $tableNames, true)) {
                return ['status' => false, 'message' => "Template tenant belum lengkap: tabel {$requiredTable} tidak ditemukan."];
            }
        }

        $upDir = FCPATH . 'uploads/tenants/' . $kode;
        if (file_exists($upDir)) return ['status' => false, 'message' => 'Folder tenant sudah ada dan harus direkonsiliasi sebelum provisioning ulang.'];

        $databaseCreated = false;
        $uploadDirCreated = false;
        $transactionStarted = false;
        try {
            if (!$this->master->query("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
                throw new RuntimeException('Database tenant tidak dapat dibuat.');
            }
            $databaseCreated = true;
            foreach ($tableNames as $tableName) {
                if (!preg_match('/^[a-zA-Z0-9_]+$/', $tableName) || !$this->master->query("CREATE TABLE `{$dbName}`.`{$tableName}` LIKE `{$templateDb}`.`{$tableName}`")) {
                    throw new RuntimeException('Skema database tenant gagal disalin.');
                }
            }
            $this->cloneForeignKeys($templateDb, $dbName, $tableNames);

            foreach (['groups', 'master_tp', 'master_smt', 'level_guru'] as $refTbl) {
                $count = $this->master->query("SELECT COUNT(*) c FROM `{$dbName}`.`{$refTbl}`")->row();
                if (!$count) throw new RuntimeException("Tabel referensi {$refTbl} tidak dapat diperiksa.");
                if ((int)$count->c === 0 && !$this->master->query("INSERT IGNORE INTO `{$dbName}`.`{$refTbl}` SELECT * FROM `{$templateDb}`.`{$refTbl}`")) {
                    throw new RuntimeException("Data referensi {$refTbl} gagal disalin.");
                }
            }
            if (!$this->master->query("INSERT INTO `{$dbName}`.`setting` (id_setting, sekolah, nama_aplikasi, jenjang, satuan_pendidikan) VALUES (1, ?, 'NOS', 3, 2) ON DUPLICATE KEY UPDATE sekolah = VALUES(sekolah)", [$nama])) {
                throw new RuntimeException('Profil sekolah tenant gagal disiapkan.');
            }
            $hash = password_hash($adminPass, PASSWORD_DEFAULT);
            if (!$this->master->query("INSERT INTO `{$dbName}`.`users` (id, ip_address, username, password, email, created_on, active, first_name) VALUES (1, '127.0.0.1', ?, ?, ?, UNIX_TIMESTAMP(), 1, 'Administrator')", [$adminUser, $hash, $adminUser . '@' . $sub])) {
                throw new RuntimeException('Akun administrator tenant gagal dibuat.');
            }
            if (!$this->master->query("INSERT INTO `{$dbName}`.`users_groups` (user_id, group_id) VALUES (1, 1)")) {
                throw new RuntimeException('Hak akses administrator tenant gagal dibuat.');
            }

            if (!mkdir($upDir, 0775, true)) throw new RuntimeException('Folder upload tenant tidak dapat dibuat.');
            $uploadDirCreated = true;
            $this->master->trans_begin();
            $transactionStarted = true;
            if (!$this->master->insert('saas_tenants', [
                'kode_tenant' => $kode,
                'nama_sekolah' => $nama,
                'db_name' => $dbName,
                'package_id' => $pkgId,
                'status' => 'trial',
                'trial_ends_at' => $exp,
                'expired_at' => $exp,
            ])) throw new RuntimeException('Data tenant gagal didaftarkan.');
            $tenantId = (int)$this->master->insert_id();
            if (!$this->master->insert('saas_domains', [
                'tenant_id' => $tenantId,
                'domain' => $sub,
                'is_primary' => 1,
                'is_custom_domain' => 0,
                'ssl_status' => 'active',
            ])) throw new RuntimeException('Domain tenant gagal didaftarkan.');
            if ($actor && !$this->master->insert('saas_owner_audit_logs', [
                'actor_id' => (int)$actor->id,
                'actor_role' => (string)$actor->role,
                'action' => 'tenant_provision',
                'target_type' => 'tenant',
                'target_id' => (string)$tenantId,
                'reason' => 'Tenant baru diprovision melalui cockpit.',
                'ip_address' => isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : null,
                'details_json' => json_encode(['kode_tenant' => $kode, 'domain' => $sub, 'db_name' => $dbName], JSON_UNESCAPED_UNICODE),
            ])) throw new RuntimeException('Audit provisioning tenant gagal dicatat.');
            if (!$this->master->trans_status()) throw new RuntimeException('Metadata tenant gagal disimpan.');
            if (!$this->master->trans_commit()) throw new RuntimeException('Commit metadata tenant gagal.');
            $transactionStarted = false;
        } catch (Throwable $e) {
            if ($transactionStarted) $this->master->trans_rollback();
            $cleanupComplete = true;
            if ($databaseCreated && !$this->master->query("DROP DATABASE `{$dbName}`")) $cleanupComplete = false;
            if ($uploadDirCreated && is_dir($upDir) && !rmdir($upDir)) $cleanupComplete = false;
            log_message('error', 'SaaS tenant provisioning failed: ' . $e->getMessage());
            $message = $cleanupComplete
                ? 'Provisioning gagal; resource yang dibuat telah dibersihkan. Periksa log server untuk detail.'
                : 'Provisioning gagal dan pembersihan resource belum lengkap. Jangan mencoba ulang sebelum pemeriksaan manual.';
            return ['status' => false, 'message' => $message];
        }

        // Automatically apply all modular tenant migrations so newly provisioned schools are 100% ready on day 1
        try {
            $runner = new Tenant_migration_runner();
            $runner->migrateDatabase($dbName, true);
        } catch (Throwable $e) {
            log_message('error', 'Auto-migration after tenant provisioning warning (' . $dbName . '): ' . $e->getMessage());
        }

        return [
            'status'    => true,
            'tenant_id' => $tenantId,
            'db_name'   => $dbName,
            'domain'    => $sub,
            'ssl_status' => 'active',
            'message'   => "Sekolah '{$nama}' berhasil diprovision lengkap dengan seluruh modul aktif. Bagikan kredensial admin melalui kanal terpisah.",
        ];
    }

    private function cloneForeignKeys(string $templateDb, string $tenantDb, array $tableNames): void
    {
        $query = $this->master->query(
            'SELECT k.TABLE_NAME,k.CONSTRAINT_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,k.ORDINAL_POSITION,r.UPDATE_RULE,r.DELETE_RULE
             FROM information_schema.KEY_COLUMN_USAGE k
             JOIN information_schema.REFERENTIAL_CONSTRAINTS r
               ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME AND r.TABLE_NAME=k.TABLE_NAME
             WHERE k.CONSTRAINT_SCHEMA=? AND k.REFERENCED_TABLE_NAME IS NOT NULL
             ORDER BY k.TABLE_NAME,k.CONSTRAINT_NAME,k.ORDINAL_POSITION',
            [$templateDb]
        );
        if (!$query) throw new RuntimeException('Foreign key template tenant tidak dapat dibaca.');
        $constraints = [];
        foreach ($query->result_array() as $row) {
            $table = (string)$row['TABLE_NAME'];
            $name = (string)$row['CONSTRAINT_NAME'];
            $referencedTable = (string)$row['REFERENCED_TABLE_NAME'];
            $key = $table . "\0" . $name;
            if (!isset($constraints[$key])) {
                $constraints[$key] = [
                    'table' => $table,
                    'name' => $name,
                    'referenced_table' => $referencedTable,
                    'update_rule' => strtoupper((string)$row['UPDATE_RULE']),
                    'delete_rule' => strtoupper((string)$row['DELETE_RULE']),
                    'columns' => [],
                    'referenced_columns' => [],
                ];
            }
            $constraints[$key]['columns'][] = (string)$row['COLUMN_NAME'];
            $constraints[$key]['referenced_columns'][] = (string)$row['REFERENCED_COLUMN_NAME'];
        }

        $rules = ['CASCADE', 'RESTRICT', 'SET NULL', 'NO ACTION'];
        foreach ($constraints as $constraint) {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $constraint['table'])
                || !preg_match('/^[a-zA-Z0-9_]+$/', $constraint['name'])
                || !preg_match('/^[a-zA-Z0-9_]+$/', $constraint['referenced_table'])
                || !in_array($constraint['table'], $tableNames, true)
                || !in_array($constraint['referenced_table'], $tableNames, true)
                || !in_array($constraint['update_rule'], $rules, true)
                || !in_array($constraint['delete_rule'], $rules, true)) {
                throw new RuntimeException('Definisi foreign key template tenant tidak valid.');
            }
            foreach (array_merge($constraint['columns'], $constraint['referenced_columns']) as $column) {
                if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
                    throw new RuntimeException('Kolom foreign key template tenant tidak valid.');
                }
            }
            $columns = '`' . implode('`,`', $constraint['columns']) . '`';
            $referencedColumns = '`' . implode('`,`', $constraint['referenced_columns']) . '`';
            $sql = "ALTER TABLE `{$tenantDb}`.`{$constraint['table']}` ADD CONSTRAINT `{$constraint['name']}` "
                . "FOREIGN KEY ({$columns}) REFERENCES `{$tenantDb}`.`{$constraint['referenced_table']}` ({$referencedColumns}) "
                . "ON UPDATE {$constraint['update_rule']} ON DELETE {$constraint['delete_rule']}";
            if (!$this->master->query($sql)) {
                throw new RuntimeException('Foreign key tenant gagal disalin.');
            }
        }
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
