<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * CBT V2 Base Model
 * 
 * Foundation class for all CBT V2 models with built-in tenant isolation,
 * audit logging, and modern patterns.
 * 
 * @package    NOS
 * @subpackage CBT_V2
 * @category   Model
 * @author     NOS DevOps Team
 * @version    2.0.0
 * @since      2026-12-05
 */
abstract class Cbt_base_model extends CI_Model
{
    /**
     * @var string Table name (must be set by child classes)
     */
    protected $table;
    
    /**
     * @var string Primary key column
     */
    protected $primaryKey = 'id';
    
    /**
     * @var string Tenant column name
     */
    protected $tenantColumn = 'school_id';
    
    /**
     * @var bool Enable automatic tenant filtering
     */
    protected $tenantIsolation = true;
    
    /**
     * @var bool Enable audit logging
     */
    protected $auditLogging = true;
    
    /**
     * @var int|null Current tenant ID (cached)
     */
    protected $currentTenantId = null;
    
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct();
        
        if ($this->tenantIsolation) {
            $this->currentTenantId = $this->getTenantId();
        }
        
        if ($this->auditLogging) {
            $this->load->library('Audit_logger');
        }
    }
    
    /**
     * Get current tenant ID from session
     * 
     * @return int Tenant ID
     * @throws RuntimeException if tenant context invalid
     */
    protected function getTenantId(): int
    {
        // Try session first
        if ($this->session && method_exists($this->session, 'userdata')) {
            $schoolId = $this->session->userdata('school_id');
            if ($schoolId && is_numeric($schoolId)) {
                return (int)$schoolId;
            }
        }
        
        // Try user object
        if ($this->ion_auth && $this->ion_auth->logged_in()) {
            $user = $this->ion_auth->user()->row();
            if ($user && isset($user->school_id)) {
                return (int)$user->school_id;
            }
        }
        
        // CLI context: allow override via environment
        if (PHP_SAPI === 'cli' && getenv('NOS_TENANT_ID')) {
            return (int)getenv('NOS_TENANT_ID');
        }
        
        throw new RuntimeException('Invalid tenant context — cannot determine school_id');
    }
    
    /**
     * Apply tenant filter to query builder
     * 
     * @return $this
     */
    protected function applyTenantFilter()
    {
        if ($this->tenantIsolation && $this->currentTenantId) {
            $this->db->where($this->tenantColumn, $this->currentTenantId);
        }
        return $this;
    }
    
    /**
     * Find by ID (tenant-aware)
     * 
     * @param int $id Record ID
     * @return object|null
     */
    public function find(int $id): ?object
    {
        $this->applyTenantFilter();
        $this->db->where($this->primaryKey, $id);
        $result = $this->db->get($this->table)->row();
        
        return $result ?: null;
    }
    
    /**
     * Find all records (tenant-aware)
     * 
     * @param array $where Additional where conditions
     * @param int $limit Limit
     * @param int $offset Offset
     * @return array
     */
    public function findAll(array $where = [], int $limit = 100, int $offset = 0): array
    {
        $this->applyTenantFilter();
        
        if (!empty($where)) {
            $this->db->where($where);
        }
        
        $this->db->limit($limit, $offset);
        
        return $this->db->get($this->table)->result();
    }
    
    /**
     * Create new record (auto-adds tenant ID)
     * 
     * @param array $data Record data
     * @return int Insert ID
     */
    public function create(array $data): int
    {
        // Auto-add tenant ID
        if ($this->tenantIsolation && !isset($data[$this->tenantColumn])) {
            $data[$this->tenantColumn] = $this->currentTenantId;
        }
        
        // Auto-add timestamps
        if (!isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }
        
        $this->db->insert($this->table, $data);
        $insertId = (int)$this->db->insert_id();
        
        // Audit log
        if ($this->auditLogging) {
            $this->audit_logger->log(
                'create_' . $this->table,
                $this->table,
                $insertId,
                ['data' => $data]
            );
        }
        
        return $insertId;
    }
    
    /**
     * Update record (tenant-aware)
     * 
     * @param int $id Record ID
     * @param array $data Updated data
     * @return bool Success
     */
    public function update(int $id, array $data): bool
    {
        $this->applyTenantFilter();
        $this->db->where($this->primaryKey, $id);
        
        // Auto-add updated_at
        if (!isset($data['updated_at'])) {
            $data['updated_at'] = date('Y-m-d H:i:s');
        }
        
        $result = $this->db->update($this->table, $data);
        
        // Audit log
        if ($this->auditLogging && $result) {
            $this->audit_logger->log(
                'update_' . $this->table,
                $this->table,
                $id,
                ['data' => $data]
            );
        }
        
        return $result;
    }
    
    /**
     * Delete record (tenant-aware, soft delete if supported)
     * 
     * @param int $id Record ID
     * @return bool Success
     */
    public function delete(int $id): bool
    {
        // Check if table supports soft delete
        $hasSoftDelete = $this->db->field_exists('deleted_at', $this->table);
        
        if ($hasSoftDelete) {
            // Soft delete
            return $this->update($id, ['deleted_at' => date('Y-m-d H:i:s')]);
        } else {
            // Hard delete
            $this->applyTenantFilter();
            $this->db->where($this->primaryKey, $id);
            $result = $this->db->delete($this->table);
            
            // Audit log
            if ($this->auditLogging && $result) {
                $this->audit_logger->log(
                    'delete_' . $this->table,
                    $this->table,
                    $id,
                    []
                );
            }
            
            return $result;
        }
    }
    
    /**
     * Count records (tenant-aware)
     * 
     * @param array $where Additional where conditions
     * @return int Count
     */
    public function count(array $where = []): int
    {
        $this->applyTenantFilter();
        
        if (!empty($where)) {
            $this->db->where($where);
        }
        
        return (int)$this->db->count_all_results($this->table);
    }
    
    /**
     * Check if record exists (tenant-aware)
     * 
     * @param int $id Record ID
     * @return bool Exists
     */
    public function exists(int $id): bool
    {
        $this->applyTenantFilter();
        $this->db->where($this->primaryKey, $id);
        
        return (int)$this->db->count_all_results($this->table) > 0;
    }
    
    /**
     * Begin transaction
     * 
     * @return void
     */
    protected function beginTransaction(): void
    {
        $this->db->trans_begin();
    }
    
    /**
     * Commit transaction
     * 
     * @return void
     */
    protected function commit(): void
    {
        $this->db->trans_commit();
    }
    
    /**
     * Rollback transaction
     * 
     * @return void
     */
    protected function rollback(): void
    {
        $this->db->trans_rollback();
    }
    
    /**
     * Check transaction status
     * 
     * @return bool Success
     */
    protected function transactionStatus(): bool
    {
        return $this->db->trans_status();
    }
}

