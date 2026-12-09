<?php
/**
 * CBT V2 Performance Tests
 * Benchmarks query performance, caching, and scalability
 * 
 * Run: php tests/cbt_v2/Performance_test.php
 */

if (PHP_SAPI !== 'cli' && !defined('BASEPATH')) {
    http_response_code(403);
    exit(1);
}

class Performance_test {
    private $CI;
    private $results = [];
    private $benchmarks = [];
    private $test_tenant_id = 999;
    
    public function __construct(?string $expectedDb = null) {
        $this->CI =& get_instance();
        if ($expectedDb !== null && (!isset($this->CI->db->database) || $this->CI->db->database !== $expectedDb)) {
            $actualDb = isset($this->CI->db->database) ? (string)$this->CI->db->database : '(none)';
            fwrite(STDERR, "FAIL: Connected database '{$actualDb}' does not match isolated test DB '{$expectedDb}'.\n");
            exit(1);
        }
        foreach (['cbt_bank_soal', 'cbt_soal', 'cbt_capaian_pembelajaran'] as $requiredTable) {
            if (!$this->CI->db->table_exists($requiredTable)) {
                fwrite(STDOUT, "SKIP: Required CBT V2 table '{$requiredTable}' is missing in '{$this->CI->db->database}'.\n");
                exit(77);
            }
        }
        $this->CI->load->model('cbt_v2/Cbt_question_model', 'cbt_question');
        $this->CI->load->library('session');
        $this->CI->session->set_userdata('school_id', $this->test_tenant_id);
    }
    
    public function run_all() {
        echo "\n========================================\n";
        echo "CBT V2 Performance Benchmarks\n";
        echo "========================================\n\n";
        
        $start = microtime(true);
        
        // Setup test data
        $this->setup_test_data();
        
        // Run benchmarks
        $this->benchmark_1_bank_list_query();
        $this->benchmark_2_question_list_query();
        $this->benchmark_3_single_bank_query();
        $this->benchmark_4_single_question_query();
        $this->benchmark_5_cp_lookup();
        $this->benchmark_6_bulk_insert();
        $this->benchmark_7_concurrent_reads();
        $this->benchmark_8_index_effectiveness();
        
        // Cleanup
        $this->cleanup_test_data();
        
        $duration = round(microtime(true) - $start, 2);
        
        // Summary
        echo "\n========================================\n";
        echo "Performance Summary\n";
        echo "========================================\n\n";
        
        foreach ($this->benchmarks as $name => $stats) {
            $status = $stats['avg'] < $stats['target'] ? '✓' : '✗';
            $status_text = $stats['avg'] < $stats['target'] ? 'PASS' : 'FAIL';
            
            echo "$status $name\n";
            echo "  Average: " . round($stats['avg'], 2) . "ms\n";
            echo "  Target:  {$stats['target']}ms\n";
            echo "  Min:     " . round($stats['min'], 2) . "ms\n";
            echo "  Max:     " . round($stats['max'], 2) . "ms\n";
            echo "  Status:  $status_text\n\n";
        }
        
        echo "Total duration: {$duration}s\n\n";
        
        // Check if all benchmarks passed
        $all_passed = true;
        foreach ($this->benchmarks as $stats) {
            if ($stats['avg'] >= $stats['target']) {
                $all_passed = false;
                break;
            }
        }
        
        echo $all_passed ? "✅ ALL BENCHMARKS PASSED\n\n" : "⚠️  SOME BENCHMARKS SLOW\n\n";
        
        return $all_passed;
    }
    
    // =====================================================================
    // Setup & Cleanup
    // =====================================================================
    
    private function setup_test_data() {
        echo "Setting up test data...\n";
        
        // Create 10 test banks
        for ($i = 1; $i <= 10; $i++) {
            $data = [
                'bank_kode' => 'PERF-' . $i . '-' . time(),
                'bank_nama' => "Performance Test Bank $i",
                'kurikulum' => ($i % 2 === 0) ? 'MERDEKA' : 'K13',
                'jenjang' => 'SMP',
                'kelas' => '7,8,9',
                'fase' => 'D',
                'bank_mapel_id' => 1,
            ];
            
            $bank_id = $this->CI->cbt_question->createBank($data);
            
            // Add 50 questions to each bank
            for ($j = 1; $j <= 50; $j++) {
                $q_data = [
                    'pertanyaan' => "Question $j for bank $i",
                    'tipe' => ($j % 3 === 0) ? 'essay' : 'pilihan_ganda',
                    'tingkat_kesulitan' => ['mudah', 'sedang', 'sulit'][$j % 3],
                    'poin' => 10 + ($j % 10),
                    'asesmen_type' => 'formatif',
                ];
                
                if ($q_data['tipe'] === 'pilihan_ganda') {
                    $q_data['opsi'] = json_encode([
                        ['label' => 'A', 'text' => 'Option A', 'is_correct' => true],
                        ['label' => 'B', 'text' => 'Option B', 'is_correct' => false],
                        ['label' => 'C', 'text' => 'Option C', 'is_correct' => false],
                        ['label' => 'D', 'text' => 'Option D', 'is_correct' => false],
                    ]);
                }
                
                $this->CI->cbt_question->createQuestion($bank_id, $q_data);
            }
        }
        
        echo "✓ Created 10 banks with 50 questions each (500 total questions)\n\n";
    }
    
    private function cleanup_test_data() {
        echo "\nCleaning up test data...\n";
        
        // Delete all test banks and their questions (cascade)
        $this->CI->db->where('bank_kode LIKE', 'PERF-%')
                     ->where('school_id', $this->test_tenant_id)
                     ->delete('cbt_bank_soal');
        
        // Delete orphaned questions (if any)
        $this->CI->db->where('bank_id NOT IN (SELECT id_bank FROM cbt_bank_soal)', null, false)
                     ->delete('cbt_soal');
        
        echo "✓ Test data cleaned up\n";
    }
    
    // =====================================================================
    // Benchmarks
    // =====================================================================
    
    private function benchmark_1_bank_list_query() {
        echo "Benchmark 1: Bank List Query (20 items)\n";
        echo "----------------------------------------\n";
        
        $times = [];
        
        // Run 10 times to get average
        for ($i = 0; $i < 10; $i++) {
            $start = microtime(true);
            $banks = $this->CI->cbt_question->getBanks(['limit' => 20]);
            $duration = (microtime(true) - $start) * 1000; // Convert to ms
            $times[] = $duration;
        }
        
        $this->record_benchmark('Bank List Query (20)', $times, 100); // Target: < 100ms
        echo "\n";
    }
    
    private function benchmark_2_question_list_query() {
        echo "Benchmark 2: Question List Query (50 items)\n";
        echo "--------------------------------------------\n";
        
        // Get first test bank
        $bank = $this->CI->db->where('bank_kode LIKE', 'PERF-%')
                             ->where('school_id', $this->test_tenant_id)
                             ->get('cbt_bank_soal')
                             ->row();
        
        if (!$bank) {
            echo "✗ No test bank found\n\n";
            return;
        }
        
        $times = [];
        
        for ($i = 0; $i < 10; $i++) {
            $start = microtime(true);
            $questions = $this->CI->cbt_question->getQuestions($bank->id_bank, ['limit' => 50]);
            $duration = (microtime(true) - $start) * 1000;
            $times[] = $duration;
        }
        
        $this->record_benchmark('Question List Query (50)', $times, 150); // Target: < 150ms
        echo "\n";
    }
    
    private function benchmark_3_single_bank_query() {
        echo "Benchmark 3: Single Bank Query\n";
        echo "-------------------------------\n";
        
        $bank = $this->CI->db->where('bank_kode LIKE', 'PERF-%')
                             ->where('school_id', $this->test_tenant_id)
                             ->get('cbt_bank_soal')
                             ->row();
        
        if (!$bank) {
            echo "✗ No test bank found\n\n";
            return;
        }
        
        $times = [];
        
        for ($i = 0; $i < 20; $i++) {
            $start = microtime(true);
            $result = $this->CI->db->where('id_bank', $bank->id_bank)
                                   ->where('school_id', $this->test_tenant_id)
                                   ->get('cbt_bank_soal')
                                   ->row();
            $duration = (microtime(true) - $start) * 1000;
            $times[] = $duration;
        }
        
        $this->record_benchmark('Single Bank Query', $times, 20); // Target: < 20ms
        echo "\n";
    }
    
    private function benchmark_4_single_question_query() {
        echo "Benchmark 4: Single Question Query\n";
        echo "-----------------------------------\n";
        
        $question = $this->CI->db->where('pertanyaan LIKE', 'Question%')
                                 ->get('cbt_soal')
                                 ->row();
        
        if (!$question) {
            echo "✗ No test question found\n\n";
            return;
        }
        
        $times = [];
        
        for ($i = 0; $i < 20; $i++) {
            $start = microtime(true);
            $result = $this->CI->db->where('id_soal', $question->id_soal)
                                   ->get('cbt_soal')
                                   ->row();
            $duration = (microtime(true) - $start) * 1000;
            $times[] = $duration;
        }
        
        $this->record_benchmark('Single Question Query', $times, 20); // Target: < 20ms
        echo "\n";
    }
    
    private function benchmark_5_cp_lookup() {
        echo "Benchmark 5: CP Lookup\n";
        echo "-----------------------\n";
        
        $times = [];
        
        for ($i = 0; $i < 10; $i++) {
            $start = microtime(true);
            $cp_list = $this->CI->db->where('mapel_id', 1)
                                    ->where('fase', 'D')
                                    ->get('cbt_capaian_pembelajaran')
                                    ->result();
            $duration = (microtime(true) - $start) * 1000;
            $times[] = $duration;
        }
        
        $this->record_benchmark('CP Lookup (by mapel & fase)', $times, 50); // Target: < 50ms
        echo "\n";
    }
    
    private function benchmark_6_bulk_insert() {
        echo "Benchmark 6: Bulk Insert (10 questions)\n";
        echo "----------------------------------------\n";
        
        $bank = $this->CI->db->where('bank_kode LIKE', 'PERF-%')
                             ->where('school_id', $this->test_tenant_id)
                             ->get('cbt_bank_soal')
                             ->row();
        
        if (!$bank) {
            echo "✗ No test bank found\n\n";
            return;
        }
        
        $times = [];
        
        for ($run = 0; $run < 5; $run++) {
            $start = microtime(true);
            
            for ($i = 0; $i < 10; $i++) {
                $data = [
                    'pertanyaan' => "Bulk insert question $i run $run",
                    'tipe' => 'essay',
                    'tingkat_kesulitan' => 'mudah',
                    'poin' => 10,
                    'asesmen_type' => 'formatif',
                ];
                
                $this->CI->cbt_question->createQuestion($bank->id_bank, $data);
            }
            
            $duration = (microtime(true) - $start) * 1000;
            $times[] = $duration;
            
            // Cleanup inserted questions
            $this->CI->db->where('pertanyaan LIKE', "Bulk insert question%")
                         ->delete('cbt_soal');
        }
        
        $this->record_benchmark('Bulk Insert (10 questions)', $times, 500); // Target: < 500ms
        echo "\n";
    }
    
    private function benchmark_7_concurrent_reads() {
        echo "Benchmark 7: Concurrent Reads Simulation\n";
        echo "-----------------------------------------\n";
        
        $bank = $this->CI->db->where('bank_kode LIKE', 'PERF-%')
                             ->where('school_id', $this->test_tenant_id)
                             ->get('cbt_bank_soal')
                             ->row();
        
        if (!$bank) {
            echo "✗ No test bank found\n\n";
            return;
        }
        
        $times = [];
        
        // Simulate 5 concurrent users (sequential, not truly parallel in PHP)
        for ($run = 0; $run < 5; $run++) {
            $start = microtime(true);
            
            // User 1: List banks
            $this->CI->cbt_question->getBanks(['limit' => 10]);
            
            // User 2: Get bank details
            $this->CI->db->where('id_bank', $bank->id_bank)->get('cbt_bank_soal')->row();
            
            // User 3: List questions
            $this->CI->cbt_question->getQuestions($bank->id_bank, ['limit' => 20]);
            
            // User 4: Get single question
            $this->CI->db->where('bank_id', $bank->id_bank)->limit(1)->get('cbt_soal')->row();
            
            // User 5: List CP
            $this->CI->db->where('mapel_id', 1)->limit(10)->get('cbt_capaian_pembelajaran')->result();
            
            $duration = (microtime(true) - $start) * 1000;
            $times[] = $duration;
        }
        
        $this->record_benchmark('Concurrent Reads (5 users)', $times, 300); // Target: < 300ms
        echo "\n";
    }
    
    private function benchmark_8_index_effectiveness() {
        echo "Benchmark 8: Index Effectiveness\n";
        echo "---------------------------------\n";
        
        // Check if key indices exist
        $indices = [];
        
        // Check bank_soal indices
        $result = $this->CI->db->query("SHOW INDEX FROM cbt_bank_soal WHERE Key_name != 'PRIMARY'")->result();
        foreach ($result as $row) {
            if (!in_array($row->Key_name, $indices)) {
                $indices[] = $row->Key_name;
            }
        }
        
        echo "Indices on cbt_bank_soal: " . count($indices) . " found\n";
        echo "  - " . implode("\n  - ", $indices) . "\n";
        
        // Recommend indices
        $recommended = ['school_id', 'kurikulum', 'jenjang', 'fase', 'bank_mapel_id'];
        $missing = array_diff($recommended, $indices);
        
        if (count($missing) > 0) {
            echo "\n⚠️  Recommended indices missing:\n";
            foreach ($missing as $idx) {
                echo "  - $idx\n";
            }
        } else {
            echo "\n✓ All recommended indices present\n";
        }
        
        echo "\n";
    }
    
    // =====================================================================
    // Helper Methods
    // =====================================================================
    
    private function record_benchmark($name, $times, $target) {
        $avg = array_sum($times) / count($times);
        $min = min($times);
        $max = max($times);
        
        $this->benchmarks[$name] = [
            'avg' => $avg,
            'min' => $min,
            'max' => $max,
            'target' => $target,
        ];
        
        $status = $avg < $target ? '✓' : '✗';
        echo "$status Average: " . round($avg, 2) . "ms (target: {$target}ms)\n";
        echo "  Min: " . round($min, 2) . "ms, Max: " . round($max, 2) . "ms\n";
    }
}

// Run benchmarks if called directly from CLI
if (PHP_SAPI === 'cli' && basename(__FILE__) === basename($_SERVER['PHP_SELF'] ?? '')) {
    require_once dirname(__DIR__) . '/helpers/test_db_helper.php';

    $testDb = nos_test_db_name();
    if ($testDb === '') {
        fwrite(STDOUT, "SKIP: NOS_TEST_DB is not set; skipping live-DB CBT V2 performance benchmarks.\n");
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

    $test = new Performance_test($safeDb);
    $success = $test->run_all();

    exit($success ? 0 : 1);
}
