<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once APPPATH . 'models/cbt_v2/Cbt_base_model.php';

/**
 * CBT V2 Question Model
 * 
 * Handles question bank and individual question operations with
 * Kurikulum Merdeka support (Capaian Pembelajaran, Profil Pelajar).
 * 
 * @package    NOS
 * @subpackage CBT_V2
 * @category   Model
 * @author     NOS DevOps Team
 * @version    2.0.0
 * @since      2026-12-05
 */
class Cbt_question_model extends Cbt_base_model
{
    /**
     * @var string Bank soal table
     */
    protected $bankTable = 'cbt_bank_soal';
    
    /**
     * @var string Individual questions table
     */
    protected $questionTable = 'cbt_soal';
    
    /**
     * Constructor
     */
    public function __construct()
    {
        // Set default table for base class CRUD
        $this->table = $this->questionTable;
        
        parent::__construct();
        
        $this->load->library('Cbt_files');
    }
    
    /*
    |--------------------------------------------------------------------------
    | Question Bank Operations
    |--------------------------------------------------------------------------
    */
    
    /**
     * Get all question banks for current tenant
     * 
     * @param array $filters Optional filters (mata_pelajaran_id, jenjang, etc.)
     * @return array
     */
    public function getBanks(array $filters = []): array
    {
        $this->applyTenantFilter();
        
        if (isset($filters['mata_pelajaran_id'])) {
            $this->db->where('mata_pelajaran_id', (int)$filters['mata_pelajaran_id']);
        }
        
        if (isset($filters['jenjang'])) {
            $this->db->where('jenjang', $filters['jenjang']);
        }
        
        if (isset($filters['kurikulum'])) {
            $this->db->where('kurikulum', $filters['kurikulum']);
        }
        
        $this->db->order_by('created_at', 'DESC');
        
        return $this->db->get($this->bankTable)->result();
    }
    
    /**
     * Get single question bank by ID
     * 
     * @param int $bankId Bank ID
     * @return object|null
     */
    public function getBank(int $bankId): ?object
    {
        $this->applyTenantFilter();
        $this->db->where('id', $bankId);
        
        $result = $this->db->get($this->bankTable)->row();
        
        return $result ?: null;
    }
    
    /**
     * Create new question bank
     * 
     * @param array $data Bank data
     * @return int Bank ID
     */
    public function createBank(array $data): int
    {
        // Auto-add tenant ID
        if ($this->tenantIsolation && !isset($data[$this->tenantColumn])) {
            $data[$this->tenantColumn] = $this->currentTenantId;
        }
        
        // Auto-add timestamps
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        // Set default kurikulum to 'MERDEKA'
        if (!isset($data['kurikulum'])) {
            $data['kurikulum'] = 'MERDEKA';
        }
        
        $this->db->insert($this->bankTable, $data);
        $bankId = (int)$this->db->insert_id();
        
        // Audit log
        if ($this->auditLogging) {
            $this->audit_logger->log(
                'create_cbt_bank',
                $this->bankTable,
                $bankId,
                ['bank_name' => $data['nama_bank_soal'] ?? '']
            );
        }
        
        return $bankId;
    }
    
    /**
     * Update question bank
     * 
     * @param int $bankId Bank ID
     * @param array $data Updated data
     * @return bool Success
     */
    public function updateBank(int $bankId, array $data): bool
    {
        $this->applyTenantFilter();
        $this->db->where('id', $bankId);
        
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $result = $this->db->update($this->bankTable, $data);
        
        // Audit log
        if ($this->auditLogging && $result) {
            $this->audit_logger->log(
                'update_cbt_bank',
                $this->bankTable,
                $bankId,
                ['changes' => array_keys($data)]
            );
        }
        
        return $result;
    }
    
    /**
     * Delete question bank
     * 
     * @param int $bankId Bank ID
     * @return bool Success
     */
    public function deleteBank(int $bankId): bool
    {
        // Check if bank has questions
        $questionCount = $this->countQuestionsInBank($bankId);
        
        if ($questionCount > 0) {
            throw new RuntimeException("Cannot delete bank: contains {$questionCount} questions");
        }
        
        $this->applyTenantFilter();
        $this->db->where('id', $bankId);
        
        $result = $this->db->delete($this->bankTable);
        
        // Audit log
        if ($this->auditLogging && $result) {
            $this->audit_logger->log(
                'delete_cbt_bank',
                $this->bankTable,
                $bankId,
                []
            );
        }
        
        return $result;
    }
    
    /*
    |--------------------------------------------------------------------------
    | Question Operations
    |--------------------------------------------------------------------------
    */
    
    /**
     * Get questions in a bank
     * 
     * @param int $bankId Bank ID
     * @param array $filters Optional filters (tipe, tingkat_kesulitan, etc.)
     * @return array
     */
    public function getQuestions(int $bankId, array $filters = []): array
    {
        $this->applyTenantFilter();
        $this->db->where('bank_soal_id', $bankId);
        
        if (isset($filters['tipe'])) {
            $this->db->where('tipe', $filters['tipe']);
        }
        
        if (isset($filters['tingkat_kesulitan'])) {
            $this->db->where('tingkat_kesulitan', $filters['tingkat_kesulitan']);
        }
        
        $this->db->order_by('nomor_soal', 'ASC');
        
        return $this->db->get($this->questionTable)->result();
    }
    
    /**
     * Get single question by ID
     * 
     * @param int $questionId Question ID
     * @return object|null
     */
    public function getQuestion(int $questionId): ?object
    {
        return $this->find($questionId);
    }
    
    /**
     * Create new question
     * 
     * @param int $bankId Bank ID
     * @param array $data Question data
     * @return int Question ID
     */
    public function createQuestion(int $bankId, array $data): int
    {
        // Verify bank belongs to current tenant
        $bank = $this->getBank($bankId);
        if (!$bank) {
            throw new RuntimeException('Bank soal not found or access denied');
        }
        
        // Auto-add bank ID and tenant ID
        $data['bank_soal_id'] = $bankId;
        if ($this->tenantIsolation && !isset($data[$this->tenantColumn])) {
            $data[$this->tenantColumn] = $this->currentTenantId;
        }
        
        // Auto-assign nomor_soal if not provided
        if (!isset($data['nomor_soal'])) {
            $data['nomor_soal'] = $this->getNextQuestionNumber($bankId);
        }
        
        // Auto-add timestamps
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $questionId = $this->create($data);
        
        return $questionId;
    }
    
    /**
     * Update question
     * 
     * @param int $questionId Question ID
     * @param array $data Updated data
     * @return bool Success
     */
    public function updateQuestion(int $questionId, array $data): bool
    {
        return $this->update($questionId, $data);
    }
    
    /**
     * Delete question
     * 
     * @param int $questionId Question ID
     * @return bool Success
     */
    public function deleteQuestion(int $questionId): bool
    {
        // Get question first to check for media files
        $question = $this->getQuestion($questionId);
        
        if ($question && !empty($question->file_pendukung)) {
            // Delete media file
            $this->cbt_files->remove($question->file_pendukung);
        }
        
        return $this->delete($questionId);
    }
    
    /**
     * Upload question media (tenant-isolated)
     * 
     * @param string $field Form field name
     * @return string|null Relative file path
     */
    public function uploadQuestionMedia(string $field): ?string
    {
        try {
            return $this->cbt_files->upload($field);
        } catch (Exception $e) {
            log_message('error', 'CBT V2: Question media upload failed: ' . $e->getMessage());
            return null;
        }
    }
    
    /*
    |--------------------------------------------------------------------------
    | Kurikulum Merdeka Support
    |--------------------------------------------------------------------------
    */
    
    /**
     * Link question to Capaian Pembelajaran (CP)
     * 
     * @param int $questionId Question ID
     * @param int $cpId Capaian Pembelajaran ID
     * @return bool Success
     */
    public function linkToCapaianPembelajaran(int $questionId, int $cpId): bool
    {
        return $this->update($questionId, [
            'capaian_pembelajaran_id' => $cpId
        ]);
    }
    
    /**
     * Tag question with Profil Pelajar Pancasila
     * 
     * @param int $questionId Question ID
     * @param array $profil Array of profil (beriman, mandiri, etc.)
     * @return bool Success
     */
    public function tagProfilPelajar(int $questionId, array $profil): bool
    {
        return $this->update($questionId, [
            'profil_pelajar' => json_encode($profil)
        ]);
    }
    
    /*
    |--------------------------------------------------------------------------
    | Helper Methods
    |--------------------------------------------------------------------------
    */
    
    /**
     * Count questions in a bank
     * 
     * @param int $bankId Bank ID
     * @return int Count
     */
    public function countQuestionsInBank(int $bankId): int
    {
        $this->applyTenantFilter();
        $this->db->where('bank_soal_id', $bankId);
        
        return (int)$this->db->count_all_results($this->questionTable);
    }
    
    /**
     * Get next question number for a bank
     * 
     * @param int $bankId Bank ID
     * @return int Next number
     */
    protected function getNextQuestionNumber(int $bankId): int
    {
        $this->applyTenantFilter();
        $this->db->select_max('nomor_soal');
        $this->db->where('bank_soal_id', $bankId);
        
        $result = $this->db->get($this->questionTable)->row();
        
        return $result ? ((int)$result->nomor_soal + 1) : 1;
    }
    
    /**
     * Get question statistics
     * 
     * @param int $bankId Bank ID
     * @return array Statistics
     */
    public function getBankStatistics(int $bankId): array
    {
        $this->applyTenantFilter();
        $this->db->where('bank_soal_id', $bankId);
        
        $questions = $this->db->get($this->questionTable)->result();
        
        $stats = [
            'total' => count($questions),
            'by_type' => [
                'PG' => 0,
                'ESSAY' => 0,
                'BENAR_SALAH' => 0,
                'MENJODOHKAN' => 0,
            ],
            'by_difficulty' => [
                'mudah' => 0,
                'sedang' => 0,
                'sukar' => 0,
            ],
        ];
        
        foreach ($questions as $q) {
            if (isset($stats['by_type'][$q->tipe])) {
                $stats['by_type'][$q->tipe]++;
            }
            if (isset($stats['by_difficulty'][$q->tingkat_kesulitan])) {
                $stats['by_difficulty'][$q->tingkat_kesulitan]++;
            }
        }
        
        return $stats;
    }
}

