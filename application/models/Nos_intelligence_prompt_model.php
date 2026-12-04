<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/../libraries/Nos_intelligence_prompt_catalog.php';

/**
 * Persistence model for NOS Intelligence Prompt (Tenant DB `nos_prompt_*` + Read-Only Master Blueprints).
 */
class Nos_intelligence_prompt_model extends CI_Model
{
    protected $masterDb = null;

    public function __construct()
    {
        parent::__construct();
        $this->ensureTenantTables();
    }

    protected function getMasterDb()
    {
        if ($this->masterDb !== null) return $this->masterDb;
        $host = defined('NOS_DB_HOST') ? NOS_DB_HOST : 'localhost';
        $user = defined('NOS_DB_USER') ? NOS_DB_USER : 'nos_app';
        $pass = defined('NOS_DB_PASS') ? NOS_DB_PASS : '';
        $db   = defined('NOS_MASTER_DB') ? NOS_MASTER_DB : 'nos_saas_master';
        $this->masterDb = $this->load->database([
            'dsn' => '', 'hostname' => $host, 'username' => $user, 'password' => $pass,
            'database' => $db, 'dbdriver' => 'mysqli', 'dbprefix' => '', 'pconnect' => false,
            'db_debug' => false, 'char_set' => 'utf8mb4', 'dbcollat' => 'utf8mb4_unicode_ci',
        ], true);
        Nos_intelligence_prompt_catalog::ensureGlobalBlueprintsTable($this->masterDb);
        return $this->masterDb;
    }

    public function ensureTenantTables(): void
    {
        if (!$this->db->table_exists('nos_prompt_blueprints')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `nos_prompt_blueprints` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `blueprint_code` VARCHAR(64) NOT NULL,
                `title` VARCHAR(190) NOT NULL,
                `category` VARCHAR(64) NOT NULL,
                `target_platform` VARCHAR(40) NOT NULL,
                `id_mapel` INT NULL,
                `fase` VARCHAR(8) NULL,
                `description` TEXT NULL,
                `system_instruction` TEXT NULL,
                `output_contract` TEXT NULL,
                `source_prompt_id` INT UNSIGNED NULL,
                `version` INT UNSIGNED NOT NULL DEFAULT 1,
                `status` VARCHAR(20) NOT NULL DEFAULT 'active',
                `created_by` INT NOT NULL,
                `approved_by` INT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_nos_prompt_bp_code` (`blueprint_code`),
                KEY `idx_nos_prompt_bp_status` (`status`, `target_platform`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('nos_prompt_items')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `nos_prompt_items` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_tp` INT NOT NULL DEFAULT 0,
                `id_smt` INT NOT NULL DEFAULT 0,
                `user_id` INT NOT NULL,
                `id_guru` INT NOT NULL DEFAULT 0,
                `id_mapel` INT NULL,
                `fase` VARCHAR(8) NOT NULL DEFAULT 'E',
                `tingkat` VARCHAR(16) NOT NULL DEFAULT 'X',
                `id_cp` INT NULL,
                `id_proyek` INT NULL,
                `blueprint_code` VARCHAR(64) NULL,
                `title` VARCHAR(190) NOT NULL,
                `category` VARCHAR(64) NOT NULL,
                `target_platform` VARCHAR(40) NOT NULL,
                `output_artifact_type` VARCHAR(100) NOT NULL,
                `intent_json` LONGTEXT NULL,
                `context_snapshot_json` LONGTEXT NULL,
                `current_version` INT UNSIGNED NOT NULL DEFAULT 1,
                `latest_score` INT NOT NULL DEFAULT 0,
                `approval_status` VARCHAR(20) NOT NULL DEFAULT 'none',
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_nos_prompt_user` (`user_id`, `updated_at`),
                KEY `idx_nos_prompt_guru_period` (`id_guru`, `id_tp`, `id_smt`),
                KEY `idx_nos_prompt_platform` (`target_platform`, `category`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('nos_prompt_versions')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `nos_prompt_versions` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `prompt_id` INT UNSIGNED NOT NULL,
                `version_number` INT UNSIGNED NOT NULL DEFAULT 1,
                `generation_mode` VARCHAR(24) NOT NULL DEFAULT 'template',
                `sections_json` LONGTEXT NOT NULL,
                `compiled_prompt` LONGTEXT NOT NULL,
                `platform_prompt` LONGTEXT NOT NULL,
                `change_summary` VARCHAR(255) NULL,
                `credits_used` INT NOT NULL DEFAULT 0,
                `provider_meta_json` TEXT NULL,
                `created_by` INT NOT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_nos_prompt_ver` (`prompt_id`, `version_number`),
                KEY `idx_nos_prompt_ver_pid` (`prompt_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('nos_prompt_evaluations')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `nos_prompt_evaluations` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `prompt_id` INT UNSIGNED NOT NULL,
                `version_number` INT UNSIGNED NOT NULL DEFAULT 1,
                `total_score` INT NOT NULL DEFAULT 0,
                `passes_threshold` TINYINT(1) NOT NULL DEFAULT 0,
                `criteria_json` LONGTEXT NOT NULL,
                `findings_json` TEXT NULL,
                `recommendations_json` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_nos_prompt_eval_pid` (`prompt_id`, `version_number`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('nos_prompt_approvals')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `nos_prompt_approvals` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `prompt_id` INT UNSIGNED NOT NULL,
                `version_number` INT UNSIGNED NOT NULL DEFAULT 1,
                `requested_by` INT NOT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
                `reviewer_id` INT NULL,
                `review_note` VARCHAR(255) NULL,
                `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `reviewed_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `idx_nos_prompt_appr_status` (`status`, `requested_at`),
                KEY `idx_nos_prompt_appr_pid` (`prompt_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }

        if (!$this->db->table_exists('nos_prompt_audit_events')) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `nos_prompt_audit_events` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `user_id` INT NOT NULL,
                `action` VARCHAR(64) NOT NULL,
                `entity_type` VARCHAR(40) NOT NULL,
                `entity_id` VARCHAR(64) NOT NULL,
                `meta_json` TEXT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_nos_prompt_audit_created` (`created_at`),
                KEY `idx_nos_prompt_audit_user` (`user_id`, `action`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    public function getMergedBlueprints(): array
    {
        $items = [];
        try {
            $master = $this->getMasterDb();
            $globals = $master->where('is_active', 1)->order_by('id', 'ASC')->get('saas_prompt_global_blueprints')->result_array();
            foreach ($globals as $g) {
                $items[] = [
                    'id' => 'G-' . (int)$g['id'],
                    'blueprint_code' => (string)$g['blueprint_code'],
                    'title' => (string)$g['title'],
                    'category' => (string)$g['category'],
                    'target_platform' => (string)$g['target_platform'],
                    'description' => (string)($g['description'] ?? ''),
                    'system_instruction' => (string)($g['system_instruction'] ?? ''),
                    'output_contract' => (string)($g['output_contract'] ?? ''),
                    'version' => (int)$g['version'],
                    'scope' => 'PLATFORM',
                ];
            }
        } catch (Throwable $e) {
            foreach (Nos_intelligence_prompt_catalog::defaultGlobalBlueprints() as $idx => $g) {
                $items[] = [
                    'id' => 'G-' . ($idx + 1),
                    'blueprint_code' => $g['blueprint_code'],
                    'title' => $g['title'],
                    'category' => $g['category'],
                    'target_platform' => $g['target_platform'],
                    'description' => $g['description'],
                    'system_instruction' => $g['system_instruction'],
                    'output_contract' => $g['output_contract'],
                    'version' => 1,
                    'scope' => 'PLATFORM',
                ];
            }
        }

        $locals = $this->db->where('status', 'active')->order_by('id', 'DESC')->get('nos_prompt_blueprints')->result_array();
        foreach ($locals as $l) {
            $items[] = [
                'id' => 'T-' . (int)$l['id'],
                'blueprint_code' => (string)$l['blueprint_code'],
                'title' => (string)$l['title'],
                'category' => (string)$l['category'],
                'target_platform' => (string)$l['target_platform'],
                'description' => (string)($l['description'] ?? ''),
                'system_instruction' => (string)($l['system_instruction'] ?? ''),
                'output_contract' => (string)($l['output_contract'] ?? ''),
                'version' => (int)$l['version'],
                'scope' => 'SCHOOL',
            ];
        }
        return $items;
    }

    public function logAudit(int $userId, string $action, string $entityType, string $entityId, array $meta = []): void
    {
        $this->db->insert('nos_prompt_audit_events', [
            'user_id' => $userId,
            'action' => substr($action, 0, 64),
            'entity_type' => substr($entityType, 0, 40),
            'entity_id' => substr($entityId, 0, 64),
            'meta_json' => !empty($meta) ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
}
