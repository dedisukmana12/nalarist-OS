<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Aiknowledge_model
 * Model pengelolaan Perpustakaan Pengetahuan Kanonik (KBA / RAG) dan Skills AI.
 * Mendukung pemisahan lintas lembaga (SaaS-ready): 'umum', 'dinas', dan 'kemenag'.
 */
class Aiknowledge_model extends CI_Model
{
    protected $tblDocs   = 'ai_knowledge_docs';
    protected $tblChunks = 'ai_knowledge_chunks';
    protected $tblSkills = 'ai_skills';

    public function __construct()
    {
        parent::__construct();
        $this->ensureTables();
    }

    /**
     * Pastikan tabel KBA & Skills tersedia (aman dipanggil berulang).
     */
    public function ensureTables(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->tblDocs}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `doc_code` VARCHAR(80) NOT NULL,
                `title` VARCHAR(255) NOT NULL,
                `scope` ENUM('umum','dinas','kemenag') NOT NULL DEFAULT 'umum',
                `category` VARCHAR(60) NOT NULL DEFAULT 'regulasi',
                `format` VARCHAR(20) NOT NULL DEFAULT 'md',
                `tags` VARCHAR(500) NOT NULL DEFAULT '',
                `metadata_json` TEXT DEFAULT NULL,
                `content` LONGTEXT NOT NULL,
                `priority` TINYINT UNSIGNED NOT NULL DEFAULT 5,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `is_builtin` TINYINT(1) NOT NULL DEFAULT 0,
                `created_by` INT UNSIGNED DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_aika_doc_code` (`doc_code`),
                KEY `idx_aika_scope_cat_active` (`scope`, `category`, `is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->tblChunks}` (
                `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                `doc_id` INT UNSIGNED NOT NULL,
                `chunk_index` INT UNSIGNED NOT NULL DEFAULT 0,
                `chunk_title` VARCHAR(255) NOT NULL DEFAULT '',
                `keywords` VARCHAR(500) NOT NULL DEFAULT '',
                `content` MEDIUMTEXT NOT NULL,
                `char_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_aikc_doc_idx` (`doc_id`, `chunk_index`),
                FULLTEXT KEY `ft_aikc_search` (`chunk_title`, `keywords`, `content`),
                CONSTRAINT `fk_aikc_doc` FOREIGN KEY (`doc_id`) REFERENCES `{$this->tblDocs}` (`id`) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `{$this->tblSkills}` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `skill_code` VARCHAR(60) NOT NULL,
                `name` VARCHAR(120) NOT NULL,
                `short_label` VARCHAR(50) NOT NULL,
                `scope` ENUM('umum','dinas','kemenag') NOT NULL DEFAULT 'umum',
                `category` VARCHAR(60) NOT NULL DEFAULT 'pembelajaran',
                `icon` VARCHAR(60) NOT NULL DEFAULT 'fas fa-robot',
                `color` VARCHAR(30) NOT NULL DEFAULT 'teal',
                `description` VARCHAR(400) NOT NULL DEFAULT '',
                `system_prompt` MEDIUMTEXT NOT NULL,
                `starter_prompt` TEXT NOT NULL,
                `knowledge_categories` VARCHAR(255) NOT NULL DEFAULT 'regulasi,kurikulum,pedagogi,asesmen',
                `temperature` DECIMAL(3,2) NOT NULL DEFAULT 0.65,
                `sort_order` INT NOT NULL DEFAULT 50,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `is_builtin` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_aisk_code` (`skill_code`),
                KEY `idx_aisk_scope_active` (`scope`, `is_active`, `sort_order`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    public function countDocs(): int
    {
        return (int)$this->db->count_all($this->tblDocs);
    }

    public function countSkills(): int
    {
        return (int)$this->db->count_all($this->tblSkills);
    }

    /**
     * Daftar seluruh dokumen KBA (dengan jumlah chunk).
     */
    public function getAllDocs(?string $scope = null, ?string $category = null): array
    {
        $sql = "
            SELECT d.id, d.doc_code, d.title, d.scope, d.category, d.format, d.tags,
                   d.metadata_json, d.priority, d.is_active, d.is_builtin, d.created_at, d.updated_at,
                   CHAR_LENGTH(d.content) AS content_len,
                   (SELECT COUNT(*) FROM `{$this->tblChunks}` c WHERE c.doc_id = d.id) AS chunk_count
            FROM `{$this->tblDocs}` d
            WHERE 1=1
        ";
        $binds = [];
        if ($scope !== null && $scope !== '' && in_array($scope, ['umum', 'dinas', 'kemenag'], true)) {
            $sql .= " AND d.scope = ?";
            $binds[] = $scope;
        }
        if ($category !== null && $category !== '') {
            $sql .= " AND d.category = ?";
            $binds[] = $category;
        }
        $sql .= " ORDER BY FIELD(d.scope, 'kemenag', 'dinas', 'umum'), d.priority DESC, d.doc_code ASC";

        return $this->db->query($sql, $binds)->result();
    }

    public function getDocById(int $id)
    {
        return $this->db->where('id', $id)->get($this->tblDocs)->row();
    }

    public function getDocByCode(string $docCode)
    {
        return $this->db->where('doc_code', $docCode)->get($this->tblDocs)->row();
    }

    /**
     * Simpan atau perbarui dokumen KBA beserta seluruh chunk-nya secara atomik.
     */
    public function saveDocWithChunks(array $docData, array $chunks, ?int $id = null): int
    {
        $now = date('Y-m-d H:i:s');
        $this->db->trans_start();

        if ($id !== null && $id > 0) {
            $docData['updated_at'] = $now;
            $this->db->where('id', $id)->update($this->tblDocs, $docData);
            $docId = $id;
        } else {
            $existing = $this->getDocByCode($docData['doc_code']);
            if ($existing) {
                $docData['updated_at'] = $now;
                $this->db->where('id', $existing->id)->update($this->tblDocs, $docData);
                $docId = (int)$existing->id;
            } else {
                $docData['created_at'] = $now;
                $docData['updated_at'] = $now;
                $this->db->insert($this->tblDocs, $docData);
                $docId = (int)$this->db->insert_id();
            }
        }

        // Ganti seluruh chunk untuk dokumen ini
        $this->db->where('doc_id', $docId)->delete($this->tblChunks);
        if (!empty($chunks)) {
            $batch = [];
            foreach ($chunks as $idx => $ch) {
                $content = trim((string)($ch['content'] ?? ''));
                if ($content === '') {
                    continue;
                }
                $batch[] = [
                    'doc_id'      => $docId,
                    'chunk_index' => $idx,
                    'chunk_title' => mb_substr(trim((string)($ch['title'] ?? '')), 0, 250),
                    'keywords'    => mb_substr(trim((string)($ch['keywords'] ?? '')), 0, 490),
                    'content'     => $content,
                    'char_count'  => mb_strlen($content),
                    'created_at'  => $now
                ];
            }
            if (!empty($batch)) {
                $this->db->insert_batch($this->tblChunks, $batch);
            }
        }

        $this->db->trans_complete();
        return $docId;
    }

    public function toggleDocActive(int $id, int $isActive): bool
    {
        $this->db->where('id', $id)->update($this->tblDocs, [
            'is_active'  => $isActive ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        return $this->db->affected_rows() >= 0;
    }

    public function deleteDoc(int $id): bool
    {
        $this->db->where('id', $id)->delete($this->tblDocs);
        return $this->db->affected_rows() > 0;
    }

    /**
     * Ambil kandidat chunks berdasarkan cakupan lembaga yang diizinkan.
     * - Mode 'dinas'   => hanya ['umum', 'dinas'] (isolasi ketat, tidak mencampur Kemenag)
     * - Mode 'kemenag' => ['umum', 'dinas', 'kemenag'] (Madrasah memadukan standar nasional + KBC Kemenag)
     */
    public function searchCandidateChunks(string $queryText, array $allowedScopes, array $shortTokens = [], int $limit = 30): array
    {
        if (empty($allowedScopes)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($allowedScopes), '?'));
        $binds = [];
        $hasFt = mb_strlen(trim($queryText)) >= 3;

        $ftSelect = $hasFt
            ? "MATCH(c.chunk_title, c.keywords, c.content) AGAINST (? IN NATURAL LANGUAGE MODE) AS ft_score"
            : "0 AS ft_score";
        if ($hasFt) {
            $binds[] = $queryText;
        }

        $sql = "
            SELECT c.id, c.doc_id, c.chunk_index, c.chunk_title, c.keywords, c.content, c.char_count,
                   d.doc_code, d.title AS doc_title, d.scope, d.category, d.tags, d.priority,
                   {$ftSelect}
            FROM `{$this->tblChunks}` c
            JOIN `{$this->tblDocs}` d ON d.id = c.doc_id
            WHERE d.is_active = 1
              AND d.scope IN ({$placeholders})
        ";
        foreach ($allowedScopes as $sc) {
            $binds[] = $sc;
        }

        // Bangun filter kecocokan: FULLTEXT > 0 ATAU kecocokan token spesifik (misal nomor regulasi 046, 058, 1503, 6077, kbc, skl)
        $orParts = [];
        if ($hasFt) {
            $orParts[] = "MATCH(c.chunk_title, c.keywords, c.content) AGAINST (? IN NATURAL LANGUAGE MODE) > 0";
            $binds[] = $queryText;
        }
        foreach (array_slice($shortTokens, 0, 8) as $tk) {
            $like = '%' . $this->db->escape_like_str($tk) . '%';
            $orParts[] = "(d.doc_code LIKE ? OR d.title LIKE ? OR d.tags LIKE ? OR c.chunk_title LIKE ? OR c.keywords LIKE ?)";
            array_push($binds, $like, $like, $like, $like, $like);
        }

        if (!empty($orParts)) {
            $sql .= " AND (" . implode(' OR ', $orParts) . ")";
        }

        $sql .= " ORDER BY ft_score DESC, d.priority DESC, c.chunk_index ASC LIMIT ?";
        $binds[] = $limit;

        return $this->db->query($sql, $binds)->result();
    }

    /**
     * Fallback: ambil ringkasan chunk utama (chunk_index = 0) dari dokumen prioritas sesuai scope & kategori skill.
     */
    public function getFallbackChunks(array $allowedScopes, array $preferredCategories = [], int $limit = 4): array
    {
        if (empty($allowedScopes)) {
            return [];
        }
        $scopePh = implode(',', array_fill(0, count($allowedScopes), '?'));
        $binds = $allowedScopes;

        $catOrder = "0";
        if (!empty($preferredCategories)) {
            $catPh = implode(',', array_fill(0, count($preferredCategories), '?'));
            $catOrder = "CASE WHEN d.category IN ({$catPh}) THEN 1 ELSE 0 END";
            foreach ($preferredCategories as $cat) {
                $binds[] = $cat;
            }
        }

        $sql = "
            SELECT c.id, c.doc_id, c.chunk_index, c.chunk_title, c.keywords, c.content, c.char_count,
                   d.doc_code, d.title AS doc_title, d.scope, d.category, d.tags, d.priority,
                   0 AS ft_score
            FROM `{$this->tblChunks}` c
            JOIN `{$this->tblDocs}` d ON d.id = c.doc_id
            WHERE d.is_active = 1
              AND d.scope IN ({$scopePh})
              AND c.chunk_index = 0
            ORDER BY {$catOrder} DESC, d.priority DESC, d.id ASC
            LIMIT ?
        ";
        $binds[] = $limit;

        return $this->db->query($sql, $binds)->result();
    }

    // =========================================================================
    // MANAJEMEN SKILLS
    // =========================================================================

    /**
     * Ambil daftar Skills aktif untuk scope lembaga tertentu ('dinas' atau 'kemenag').
     * Selalu mengembalikan scope 'umum' + scope lembaga aktif (dipisah rapi lintas lembaga).
     */
    public function getActiveSkillsForScope(string $institutionScope): array
    {
        $allowed = ($institutionScope === 'dinas') ? ['umum', 'dinas'] : ['umum', 'kemenag'];
        return $this->db
            ->where('is_active', 1)
            ->where_in('scope', $allowed)
            ->order_by('sort_order', 'ASC')
            ->order_by('id', 'ASC')
            ->get($this->tblSkills)
            ->result();
    }

    public function getAllSkills(?string $scope = null): array
    {
        if ($scope !== null && $scope !== '' && in_array($scope, ['umum', 'dinas', 'kemenag'], true)) {
            $this->db->where('scope', $scope);
        }
        return $this->db
            ->order_by('sort_order', 'ASC')
            ->order_by('id', 'ASC')
            ->get($this->tblSkills)
            ->result();
    }

    public function getSkillById(int $id)
    {
        return $this->db->where('id', $id)->get($this->tblSkills)->row();
    }

    public function getSkillByCode(string $code)
    {
        return $this->db->where('skill_code', $code)->get($this->tblSkills)->row();
    }

    public function saveSkill(array $data, ?int $id = null): int
    {
        $now = date('Y-m-d H:i:s');
        if ($id !== null && $id > 0) {
            $data['updated_at'] = $now;
            $this->db->where('id', $id)->update($this->tblSkills, $data);
            return $id;
        }
        $existing = $this->getSkillByCode($data['skill_code']);
        if ($existing) {
            $data['updated_at'] = $now;
            $this->db->where('id', $existing->id)->update($this->tblSkills, $data);
            return (int)$existing->id;
        }
        $data['created_at'] = $now;
        $data['updated_at'] = $now;
        $this->db->insert($this->tblSkills, $data);
        return (int)$this->db->insert_id();
    }

    public function toggleSkillActive(int $id, int $isActive): bool
    {
        $this->db->where('id', $id)->update($this->tblSkills, [
            'is_active'  => $isActive ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s')
        ]);
        return $this->db->affected_rows() >= 0;
    }

    public function deleteSkill(int $id): bool
    {
        $this->db->where('id', $id)->delete($this->tblSkills);
        return $this->db->affected_rows() > 0;
    }
}
