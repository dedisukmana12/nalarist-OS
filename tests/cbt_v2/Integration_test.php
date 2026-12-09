<?php
/**
 * CBT V2 Integration Tests
 * Tests complete workflows: Create bank → Add questions → Link CP → Verify isolation
 * 
 * Run: php tests/cbt_v2/Integration_test.php
 */

if (PHP_SAPI !== 'cli' && !defined('BASEPATH')) {
    http_response_code(403);
    exit(1);
}

class Integration_test {
    private $CI;
    private $results = [];
    private $test_tenant_id = 999; // Test tenant ID
    private $test_bank_id;
    private $test_question_ids = [];
    private $test_cp_id;
    
    public function __construct(?string $expectedDb = null) {
        $this->CI =& get_instance();
        if ($expectedDb !== null && (!isset($this->CI->db->database) || $this->CI->db->database !== $expectedDb)) {
            $actualDb = isset($this->CI->db->database) ? (string)$this->CI->db->database : '(none)';
            fwrite(STDERR, "FAIL: Connected database '{$actualDb}' does not match isolated test DB '{$expectedDb}'.\n");
            exit(1);
        }
        $this->CI->load->model('cbt_v2/Cbt_question_model', 'cbt_question');
        $this->CI->load->library('session');
        
        // Set test tenant in session
        $this->CI->session->set_userdata('school_id', $this->test_tenant_id);
    }
    
    public function run_all() {
        echo "\n========================================\n";
        echo "CBT V2 Integration Tests\n";
        echo "========================================\n\n";
        
        $start = microtime(true);
        
        // Test suites
        $this->test_1_create_bank_workflow();
        $this->test_2_add_questions_workflow();
        $this->test_3_link_capaian_pembelajaran();
        $this->test_4_tenant_isolation();
        $this->test_5_file_upload_isolation();
        $this->test_6_query_performance();
        $this->test_7_data_validation();
        $this->test_8_cleanup();
        
        $duration = round(microtime(true) - $start, 2);
        
        // Summary
        echo "\n========================================\n";
        echo "Test Summary\n";
        echo "========================================\n";
        
        $passed = 0;
        $failed = 0;
        foreach ($this->results as $result) {
            if ($result['status'] === 'PASS') {
                $passed++;
            } else {
                $failed++;
            }
        }
        
        echo "Total: " . count($this->results) . " tests\n";
        echo "Passed: $passed (" . round($passed / count($this->results) * 100, 1) . "%)\n";
        echo "Failed: $failed\n";
        echo "Duration: {$duration}s\n\n";
        
        if ($failed > 0) {
            echo "Failed tests:\n";
            foreach ($this->results as $result) {
                if ($result['status'] === 'FAIL') {
                    echo "  - {$result['name']}: {$result['message']}\n";
                }
            }
            echo "\n";
        }
        
        echo ($failed === 0) ? "✅ ALL TESTS PASSED\n\n" : "❌ SOME TESTS FAILED\n\n";
        
        return $failed === 0;
    }
    
    // =====================================================================
    // Test Suite 1: Create Bank Workflow
    // =====================================================================
    
    private function test_1_create_bank_workflow() {
        echo "Test Suite 1: Create Bank Workflow\n";
        echo "-----------------------------------\n";
        
        // Test 1.1: Create bank with Kurikulum Merdeka
        try {
            $data = [
                'bank_kode' => 'TEST-MAT-D-' . time(),
                'bank_nama' => 'Bank Matematika Fase D (Test)',
                'kurikulum' => 'MERDEKA',
                'jenjang' => 'SMP',
                'kelas' => '7,8,9',
                'fase' => 'D',
                'bank_mapel_id' => 1, // Matematika
                'deskripsi' => 'Bank soal test untuk integrasi',
            ];
            
            $this->test_bank_id = $this->CI->cbt_question->createBank($data);
            
            $this->assert($this->test_bank_id > 0, '1.1 Create bank returns valid ID');
            
            // Verify bank created with correct data
            $bank = $this->CI->db->where('id_bank', $this->test_bank_id)
                                  ->where('school_id', $this->test_tenant_id)
                                  ->get('cbt_bank_soal')
                                  ->row();
            
            $this->assert($bank !== null, '1.2 Bank stored in database');
            $this->assert($bank->kurikulum === 'MERDEKA', '1.3 Kurikulum set correctly');
            $this->assert($bank->fase === 'D', '1.4 Fase set correctly');
            $this->assert($bank->school_id == $this->test_tenant_id, '1.5 Tenant ID set correctly');
            
        } catch (Exception $e) {
            $this->assert(false, '1.1 Create bank: ' . $e->getMessage());
        }
        
        echo "\n";
    }
    
    // =====================================================================
    // Test Suite 2: Add Questions Workflow
    // =====================================================================
    
    private function test_2_add_questions_workflow() {
        echo "Test Suite 2: Add Questions Workflow\n";
        echo "------------------------------------\n";
        
        if (!$this->test_bank_id) {
            $this->assert(false, '2.0 Skipped: No bank ID from previous test');
            echo "\n";
            return;
        }
        
        // Test 2.1: Create pilihan_ganda question
        try {
            $data = [
                'pertanyaan' => 'Berapakah hasil dari 2 + 2?',
                'tipe' => 'pilihan_ganda',
                'tingkat_kesulitan' => 'mudah',
                'poin' => 10,
                'opsi' => json_encode([
                    ['label' => 'A', 'text' => '3', 'is_correct' => false],
                    ['label' => 'B', 'text' => '4', 'is_correct' => true],
                    ['label' => 'C', 'text' => '5', 'is_correct' => false],
                    ['label' => 'D', 'text' => '6', 'is_correct' => false],
                ]),
                'pembahasan' => '2 + 2 = 4',
                'asesmen_type' => 'formatif',
            ];
            
            $q1_id = $this->CI->cbt_question->createQuestion($this->test_bank_id, $data);
            $this->test_question_ids[] = $q1_id;
            
            $this->assert($q1_id > 0, '2.1 Create PG question returns valid ID');
            
            // Verify question stored
            $q1 = $this->CI->db->where('id_soal', $q1_id)
                               ->where('bank_id', $this->test_bank_id)
                               ->get('cbt_soal')
                               ->row();
            
            $this->assert($q1 !== null, '2.2 Question stored in database');
            $this->assert($q1->tipe === 'pilihan_ganda', '2.3 Question type correct');
            $this->assert($q1->poin == 10, '2.4 Question points correct');
            
        } catch (Exception $e) {
            $this->assert(false, '2.1 Create question: ' . $e->getMessage());
        }
        
        // Test 2.2: Create essay question
        try {
            $data = [
                'pertanyaan' => 'Jelaskan teorema Pythagoras',
                'tipe' => 'essay',
                'tingkat_kesulitan' => 'sedang',
                'poin' => 20,
                'pembahasan' => 'a² + b² = c²',
                'asesmen_type' => 'sumatif',
            ];
            
            $q2_id = $this->CI->cbt_question->createQuestion($this->test_bank_id, $data);
            $this->test_question_ids[] = $q2_id;
            
            $this->assert($q2_id > 0, '2.5 Create essay question returns valid ID');
            
        } catch (Exception $e) {
            $this->assert(false, '2.5 Create essay question: ' . $e->getMessage());
        }
        
        // Test 2.3: Verify bank total_soal updated
        $bank = $this->CI->db->select('total_soal')
                             ->where('id_bank', $this->test_bank_id)
                             ->get('cbt_bank_soal')
                             ->row();
        
        $this->assert($bank && $bank->total_soal == 2, '2.6 Bank total_soal updated correctly');
        
        echo "\n";
    }
    
    // =====================================================================
    // Test Suite 3: Link Capaian Pembelajaran
    // =====================================================================
    
    private function test_3_link_capaian_pembelajaran() {
        echo "Test Suite 3: Link Capaian Pembelajaran\n";
        echo "----------------------------------------\n";
        
        if (count($this->test_question_ids) === 0) {
            $this->assert(false, '3.0 Skipped: No questions from previous test');
            echo "\n";
            return;
        }
        
        // Test 3.1: Create test CP
        try {
            $cp_data = [
                'kode' => 'TEST.MAT.D.1',
                'deskripsi' => 'Memahami operasi dasar bilangan (Test)',
                'fase' => 'D',
                'mapel_id' => 1,
                'elemen' => 'Bilangan',
                'sub_elemen' => 'Operasi Dasar',
            ];
            
            $this->test_cp_id = $this->CI->db->insert('cbt_capaian_pembelajaran', $cp_data);
            $this->test_cp_id = $this->CI->db->insert_id();
            
            $this->assert($this->test_cp_id > 0, '3.1 Create CP returns valid ID');
            
        } catch (Exception $e) {
            $this->assert(false, '3.1 Create CP: ' . $e->getMessage());
        }
        
        // Test 3.2: Link CP to question
        if ($this->test_cp_id > 0 && count($this->test_question_ids) > 0) {
            try {
                $q_id = $this->test_question_ids[0];
                
                $result = $this->CI->db->where('id_soal', $q_id)
                                       ->update('cbt_soal', [
                                           'capaian_pembelajaran_id' => $this->test_cp_id
                                       ]);
                
                $this->assert($result, '3.2 Link CP to question successful');
                
                // Verify link
                $q = $this->CI->db->where('id_soal', $q_id)->get('cbt_soal')->row();
                $this->assert($q->capaian_pembelajaran_id == $this->test_cp_id, '3.3 CP ID stored correctly');
                
            } catch (Exception $e) {
                $this->assert(false, '3.2 Link CP: ' . $e->getMessage());
            }
        }
        
        echo "\n";
    }
    
    // =====================================================================
    // Test Suite 4: Tenant Isolation
    // =====================================================================
    
    private function test_4_tenant_isolation() {
        echo "Test Suite 4: Tenant Isolation\n";
        echo "-------------------------------\n";
        
        // Test 4.1: Create bank with different tenant
        $other_tenant_id = 888;
        $this->CI->session->set_userdata('school_id', $other_tenant_id);
        
        try {
            $data = [
                'bank_kode' => 'OTHER-' . time(),
                'bank_nama' => 'Other Tenant Bank',
                'kurikulum' => 'K13',
                'jenjang' => 'SMP',
                'kelas' => '7',
                'bank_mapel_id' => 1,
            ];
            
            $other_bank_id = $this->CI->cbt_question->createBank($data);
            
            // Verify it has different tenant ID
            $bank = $this->CI->db->where('id_bank', $other_bank_id)->get('cbt_bank_soal')->row();
            $this->assert($bank->school_id == $other_tenant_id, '4.1 Other tenant bank has correct school_id');
            
            // Restore original tenant
            $this->CI->session->set_userdata('school_id', $this->test_tenant_id);
            
            // Test 4.2: Try to access other tenant's bank
            $banks = $this->CI->cbt_question->getBanks(['search' => 'Other Tenant']);
            $this->assert(count($banks) === 0, '4.2 Cannot access other tenant bank');
            
            // Test 4.3: Verify our bank still accessible
            $our_banks = $this->CI->cbt_question->getBanks(['search' => 'Fase D (Test)']);
            $this->assert(count($our_banks) > 0, '4.3 Can access own tenant bank');
            
            // Cleanup other tenant bank
            $this->CI->db->where('id_bank', $other_bank_id)->delete('cbt_bank_soal');
            
        } catch (Exception $e) {
            $this->assert(false, '4.1 Tenant isolation test: ' . $e->getMessage());
            $this->CI->session->set_userdata('school_id', $this->test_tenant_id);
        }
        
        echo "\n";
    }
    
    // =====================================================================
    // Test Suite 5: File Upload Isolation
    // =====================================================================
    
    private function test_5_file_upload_isolation() {
        echo "Test Suite 5: File Upload Isolation\n";
        echo "------------------------------------\n";
        
        // Test 5.1: Verify Cbt_files library exists
        try {
            $this->CI->load->library('Cbt_files');
            $this->assert(true, '5.1 Cbt_files library loaded');
            
            // Test 5.2: Verify upload path includes tenant
            $upload_path = $this->CI->cbt_files->getUploadPath('soal');
            $expected = "application/cache/cbt_private/t_{$this->test_tenant_id}/soal";
            
            $this->assert(
                strpos($upload_path, "t_{$this->test_tenant_id}") !== false,
                '5.2 Upload path includes tenant ID'
            );
            
            // Test 5.3: Verify directory structure
            $full_path = APPPATH . 'cache/cbt_private/t_' . $this->test_tenant_id . '/soal';
            if (!is_dir($full_path)) {
                mkdir($full_path, 0755, true);
            }
            $this->assert(is_dir($full_path), '5.3 Tenant upload directory created');
            $this->assert(is_writable($full_path), '5.4 Tenant upload directory writable');
            
        } catch (Exception $e) {
            $this->assert(false, '5.1 File upload test: ' . $e->getMessage());
        }
        
        echo "\n";
    }
    
    // =====================================================================
    // Test Suite 6: Query Performance
    // =====================================================================
    
    private function test_6_query_performance() {
        echo "Test Suite 6: Query Performance\n";
        echo "--------------------------------\n";
        
        // Test 6.1: Bank list query performance
        $start = microtime(true);
        $banks = $this->CI->cbt_question->getBanks(['limit' => 20]);
        $duration = microtime(true) - $start;
        
        $this->assert($duration < 0.5, '6.1 Bank list query < 500ms (actual: ' . round($duration * 1000) . 'ms)');
        
        // Test 6.2: Question list query performance
        if ($this->test_bank_id) {
            $start = microtime(true);
            $questions = $this->CI->cbt_question->getQuestions($this->test_bank_id, ['limit' => 50]);
            $duration = microtime(true) - $start;
            
            $this->assert($duration < 0.5, '6.2 Question list query < 500ms (actual: ' . round($duration * 1000) . 'ms)');
        }
        
        // Test 6.3: Check for N+1 queries
        $this->CI->db->reset_query();
        $query_count_before = count($this->CI->db->queries);
        
        $banks = $this->CI->cbt_question->getBanks(['limit' => 10]);
        
        $query_count_after = count($this->CI->db->queries);
        $queries_executed = $query_count_after - $query_count_before;
        
        $this->assert($queries_executed <= 3, '6.3 No N+1 queries (executed: ' . $queries_executed . ')');
        
        echo "\n";
    }
    
    // =====================================================================
    // Test Suite 7: Data Validation
    // =====================================================================
    
    private function test_7_data_validation() {
        echo "Test Suite 7: Data Validation\n";
        echo "------------------------------\n";
        
        // Test 7.1: Invalid kurikulum
        try {
            $data = [
                'bank_kode' => 'INVALID-' . time(),
                'bank_nama' => 'Invalid Bank',
                'kurikulum' => 'INVALID_CURRICULUM',
                'jenjang' => 'SMP',
                'kelas' => '7',
                'bank_mapel_id' => 1,
            ];
            
            $id = $this->CI->cbt_question->createBank($data);
            
            // Should fail or default to MERDEKA
            $bank = $this->CI->db->where('id_bank', $id)->get('cbt_bank_soal')->row();
            $this->assert(
                in_array($bank->kurikulum, ['MERDEKA', 'K13']),
                '7.1 Invalid kurikulum rejected or defaulted'
            );
            
            // Cleanup
            if ($id) $this->CI->db->where('id_bank', $id)->delete('cbt_bank_soal');
            
        } catch (Exception $e) {
            $this->assert(true, '7.1 Invalid kurikulum properly rejected');
        }
        
        // Test 7.2: Empty pertanyaan
        try {
            $data = [
                'pertanyaan' => '',
                'tipe' => 'essay',
                'tingkat_kesulitan' => 'mudah',
                'poin' => 10,
            ];
            
            $id = $this->CI->cbt_question->createQuestion($this->test_bank_id, $data);
            $this->assert(false, '7.2 Empty pertanyaan should be rejected');
            
        } catch (Exception $e) {
            $this->assert(true, '7.2 Empty pertanyaan properly rejected');
        }
        
        // Test 7.3: Invalid poin (negative)
        try {
            $data = [
                'pertanyaan' => 'Valid question',
                'tipe' => 'essay',
                'tingkat_kesulitan' => 'mudah',
                'poin' => -10,
            ];
            
            $id = $this->CI->cbt_question->createQuestion($this->test_bank_id, $data);
            
            // Should fail or clamp to min value
            $q = $this->CI->db->where('id_soal', $id)->get('cbt_soal')->row();
            $this->assert($q->poin >= 1, '7.3 Negative poin rejected or clamped');
            
            // Cleanup
            if ($id) $this->CI->db->where('id_soal', $id)->delete('cbt_soal');
            
        } catch (Exception $e) {
            $this->assert(true, '7.3 Negative poin properly rejected');
        }
        
        echo "\n";
    }
    
    // =====================================================================
    // Test Suite 8: Cleanup
    // =====================================================================
    
    private function test_8_cleanup() {
        echo "Test Suite 8: Cleanup\n";
        echo "---------------------\n";
        
        // Delete test questions
        if (count($this->test_question_ids) > 0) {
            foreach ($this->test_question_ids as $q_id) {
                $this->CI->db->where('id_soal', $q_id)->delete('cbt_soal');
            }
            $this->assert(true, '8.1 Test questions deleted');
        }
        
        // Delete test bank
        if ($this->test_bank_id) {
            $this->CI->db->where('id_bank', $this->test_bank_id)->delete('cbt_bank_soal');
            $this->assert(true, '8.2 Test bank deleted');
        }
        
        // Delete test CP
        if ($this->test_cp_id) {
            $this->CI->db->where('id', $this->test_cp_id)->delete('cbt_capaian_pembelajaran');
            $this->assert(true, '8.3 Test CP deleted');
        }
        
        // Verify cleanup
        $remaining = $this->CI->db->where('bank_kode LIKE', 'TEST-%')
                                  ->where('school_id', $this->test_tenant_id)
                                  ->count_all_results('cbt_bank_soal');
        
        $this->assert($remaining === 0, '8.4 All test data cleaned up');
        
        echo "\n";
    }
    
    // =====================================================================
    // Helper Methods
    // =====================================================================
    
    private function assert($condition, $message) {
        $status = $condition ? 'PASS' : 'FAIL';
        $icon = $condition ? '✓' : '✗';
        
        $this->results[] = [
            'status' => $status,
            'name' => $message,
            'message' => $condition ? '' : 'Assertion failed'
        ];
        
        echo "  [$icon] $message\n";
    }
}

// Run tests if called directly from CLI
if (PHP_SAPI === 'cli' && basename(__FILE__) === basename($_SERVER['PHP_SELF'] ?? '')) {
    require_once dirname(__DIR__) . '/helpers/test_db_helper.php';

    $testDb = nos_test_db_name();
    if ($testDb === '') {
        fwrite(STDOUT, "SKIP: NOS_TEST_DB is not set; skipping live-DB CBT V2 integration tests.\n");
        exit(77);
    }

    try {
        $safeDb = nos_assert_safe_test_db($testDb);
        $pdo = nos_test_pdo($safeDb);
        $tablesExist = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE table_schema = " . $pdo->quote($safeDb) . " AND table_name IN ('cbt_bank_soal', 'cbt_soal', 'cbt_capaian_pembelajaran')")->fetchColumn();
        if ($tablesExist < 3) {
            fwrite(STDOUT, "SKIP: Isolated test database '{$safeDb}' does not have CBT V2 schema provisioned.\n");
            exit(77);
        }
    } catch (Throwable $e) {
        fwrite(STDERR, "FAIL: " . $e->getMessage() . "\n");
        exit(1);
    }

    // Bootstrap CodeIgniter against isolated test DB only
    $_SERVER['CI_ENV'] = 'testing';
    putenv('NOS_DEFAULT_DB=' . $safeDb);
    putenv('NOS_TENANT_DB=' . $safeDb);
    if (!defined('NOS_DEFAULT_DB')) {
        define('NOS_DEFAULT_DB', $safeDb);
    }
    if (!defined('NOS_TENANT_DB')) {
        define('NOS_TENANT_DB', $safeDb);
    }

    require_once dirname(__FILE__) . '/../../index.php';

    $test = new Integration_test($safeDb);
    $success = $test->run_all();

    exit($success ? 0 : 1);
}
