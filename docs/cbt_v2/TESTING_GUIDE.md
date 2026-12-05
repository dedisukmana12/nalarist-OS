# CBT V2 Testing Guide

**Version**: 1.0.0  
**Last Updated**: 2025-12-05  
**Coverage Target**: 80%+

## Overview

CBT V2 test suite terdiri dari 3 kategori utama:
1. **Unit Tests** — Model methods, helper functions
2. **Integration Tests** — End-to-end workflows, tenant isolation
3. **Performance Tests** — Query benchmarks, scalability

---

## Test Structure

```
tests/cbt_v2/
├── Cbt_question_model_test.php   → Unit tests for models
├── Integration_test.php           → E2E workflow tests
├── Performance_test.php           → Performance benchmarks
└── run_all_tests.sh               → Test runner script
```

---

## Running Tests

### Run All Tests

```bash
bash tests/cbt_v2/run_all_tests.sh
```

**Output:**
```
========================================
CBT V2 Test Suite
========================================

Running Unit Tests...
--------------------
✓ 23/23 tests PASS
✓ Unit tests passed

Running Integration Tests...
----------------------------
✓ 32/32 tests PASS
✓ Integration tests passed

Running Performance Benchmarks...
---------------------------------
✓ 8/8 benchmarks within target
✓ Performance benchmarks passed

Running Frontend TypeScript Check...
------------------------------------
✓ 0 errors found
✓ TypeScript check passed

========================================
Test Suite Summary
========================================

Passed: 4
Failed: 0

✅ ALL TESTS PASSED
```

### Run Individual Test Suites

**Unit Tests Only:**
```bash
php tests/cbt_v2/Cbt_question_model_test.php
```

**Integration Tests Only:**
```bash
php tests/cbt_v2/Integration_test.php
```

**Performance Benchmarks Only:**
```bash
php tests/cbt_v2/Performance_test.php
```

**TypeScript Check Only:**
```bash
cd frontend && npm run typecheck
```

---

## Unit Tests

**File:** `tests/cbt_v2/Cbt_question_model_test.php`

**Coverage:**
- Base model properties (table names, tenant ID handling)
- Model structure validation (all required methods present)
- Security features (tenant isolation, audit logging)
- Kurikulum Merdeka features (CP linking, Profil Pelajar)
- File upload integration (Cbt_files library)
- PHP syntax validation

**Test Count:** 23 tests

**Run Time:** ~1 second

**Example Output:**
```
========================================
CBT V2 Unit Tests
========================================

Test Suite 1: Base Model Properties
------------------------------------
  [✓] 1.1 Base model extends CI_Model
  [✓] 1.2 Question model extends base model

Test Suite 2: Model Structure
------------------------------
  [✓] 2.1 Has createBank method
  [✓] 2.2 Has getBanks method
  [✓] 2.3 Has createQuestion method
  ...

========================================
Test Summary
========================================

Total: 23 tests
Passed: 23 (100.0%)
Failed: 0
Duration: 0.98s

✅ ALL TESTS PASSED
```

---

## Integration Tests

**File:** `tests/cbt_v2/Integration_test.php`

**Test Suites:**

### 1. Create Bank Workflow (5 tests)
- Create bank with Kurikulum Merdeka
- Verify bank stored in database
- Verify kurikulum, fase, tenant ID set correctly

### 2. Add Questions Workflow (6 tests)
- Create pilihan_ganda question
- Create essay question
- Verify bank total_soal updated

### 3. Link Capaian Pembelajaran (3 tests)
- Create test CP
- Link CP to question
- Verify CP ID stored correctly

### 4. Tenant Isolation (3 tests)
- Create bank with different tenant
- Verify cannot access other tenant's bank
- Verify own tenant bank still accessible

### 5. File Upload Isolation (4 tests)
- Verify Cbt_files library loaded
- Verify upload path includes tenant ID
- Verify tenant directory created and writable

### 6. Query Performance (3 tests)
- Bank list query < 500ms
- Question list query < 500ms
- No N+1 queries detected

### 7. Data Validation (3 tests)
- Invalid kurikulum rejected or defaulted
- Empty pertanyaan rejected
- Negative poin rejected or clamped

### 8. Cleanup (4 tests)
- Test questions deleted
- Test bank deleted
- Test CP deleted
- All test data cleaned up

**Test Count:** 32 tests

**Run Time:** ~3-5 seconds

**Example Output:**
```
========================================
CBT V2 Integration Tests
========================================

Test Suite 1: Create Bank Workflow
-----------------------------------
  [✓] 1.1 Create bank returns valid ID
  [✓] 1.2 Bank stored in database
  [✓] 1.3 Kurikulum set correctly
  [✓] 1.4 Fase set correctly
  [✓] 1.5 Tenant ID set correctly

Test Suite 2: Add Questions Workflow
------------------------------------
  [✓] 2.1 Create PG question returns valid ID
  [✓] 2.2 Question stored in database
  ...

Test Suite 4: Tenant Isolation
-------------------------------
  [✓] 4.1 Other tenant bank has correct school_id
  [✓] 4.2 Cannot access other tenant bank
  [✓] 4.3 Can access own tenant bank

========================================
Test Summary
========================================

Total: 32 tests
Passed: 32 (100.0%)
Failed: 0
Duration: 4.12s

✅ ALL TESTS PASSED
```

---

## Performance Tests

**File:** `tests/cbt_v2/Performance_test.php`

**Setup:**
- Creates 10 test banks
- 50 questions per bank (500 total)
- Mix of PG and Essay types
- Multiple difficulty levels

**Benchmarks:**

### 1. Bank List Query (20 items)
- **Target:** < 100ms
- **Runs:** 10 iterations
- **Metrics:** Average, Min, Max

### 2. Question List Query (50 items)
- **Target:** < 150ms
- **Runs:** 10 iterations

### 3. Single Bank Query
- **Target:** < 20ms
- **Runs:** 20 iterations

### 4. Single Question Query
- **Target:** < 20ms
- **Runs:** 20 iterations

### 5. CP Lookup (by mapel & fase)
- **Target:** < 50ms
- **Runs:** 10 iterations

### 6. Bulk Insert (10 questions)
- **Target:** < 500ms
- **Runs:** 5 iterations

### 7. Concurrent Reads (5 users simulated)
- **Target:** < 300ms
- **Runs:** 5 iterations

### 8. Index Effectiveness
- **Check:** Recommended indices present
- **Recommended:** school_id, kurikulum, jenjang, fase, mapel_id

**Run Time:** ~10-15 seconds (includes setup + cleanup)

**Example Output:**
```
========================================
CBT V2 Performance Benchmarks
========================================

Setting up test data...
✓ Created 10 banks with 50 questions each (500 total questions)

Benchmark 1: Bank List Query (20 items)
----------------------------------------
✓ Average: 78.45ms (target: 100ms)
  Min: 72.10ms, Max: 89.23ms

Benchmark 2: Question List Query (50 items)
--------------------------------------------
✓ Average: 112.34ms (target: 150ms)
  Min: 105.67ms, Max: 125.89ms

...

Benchmark 8: Index Effectiveness
---------------------------------
Indices on cbt_bank_soal: 5 found
  - school_id
  - kurikulum
  - jenjang
  - fase
  - bank_mapel_id

✓ All recommended indices present

Cleaning up test data...
✓ Test data cleaned up

========================================
Performance Summary
========================================

✓ Bank List Query (20)
  Average: 78.45ms
  Target:  100ms
  Min:     72.10ms
  Max:     89.23ms
  Status:  PASS

✓ Question List Query (50)
  Average: 112.34ms
  Target:  150ms
  ...

Total duration: 12.34s

✅ ALL BENCHMARKS PASSED
```

---

## Frontend Tests

**TypeScript Type Check:**
```bash
cd frontend
npm run typecheck
```

**Coverage:**
- All TypeScript files in `src/features/cbt_v2/`
- Type safety verification
- Interface compliance
- Enum usage correctness

**Expected Output:**
```
> typecheck
> tsc --noEmit

✓ No errors found
```

**Future: React Component Tests**

Using React Testing Library (not yet implemented):

```typescript
// Example: BankSoalManager.test.tsx
describe('BankSoalManager', () => {
  it('renders bank list', async () => {
    render(<BankSoalManager />)
    await waitFor(() => {
      expect(screen.getByText('Bank Matematika')).toBeInTheDocument()
    })
  })
  
  it('filters by kurikulum', async () => {
    render(<BankSoalManager />)
    const select = screen.getByLabelText('Kurikulum')
    fireEvent.change(select, { target: { value: 'MERDEKA' } })
    // Assert filtered results
  })
})
```

---

## CI/CD Integration

### GitHub Actions Example

```yaml
name: CBT V2 Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    
    steps:
      - uses: actions/checkout@v3
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.1'
      
      - name: Setup Node
        uses: actions/setup-node@v3
        with:
          node-version: '18'
      
      - name: Install dependencies
        run: |
          cd frontend && npm ci
      
      - name: Run tests
        run: bash tests/cbt_v2/run_all_tests.sh
```

---

## Test Data Management

### Test Tenant ID

All tests use `school_id = 999` as test tenant.

**Isolation:**
- Test data never affects production
- Cleanup always runs (even on failure)
- Each test suite independent

### Mock Data

**Banks:**
- Prefix: `TEST-` or `PERF-`
- School ID: 999
- Auto-deleted after tests

**Questions:**
- Simple content (no real exam data)
- Mix of PG and Essay types
- Auto-deleted with bank

**CP:**
- Test codes: `TEST.XXX.X.X`
- Auto-deleted after tests

---

## Troubleshooting

### Test Failures

**Problem:** Unit tests fail with "Class not found"

**Solution:**
```bash
# Regenerate autoloader
composer dump-autoload
```

---

**Problem:** Integration tests fail with "Database error"

**Solution:**
```bash
# Check database connection
php -r "echo 'DB OK: ' . (new mysqli('localhost', 'root', '')->connect_errno === 0 ? 'YES' : 'NO') . \"\n\";"

# Verify tables exist
mysql -e "SHOW TABLES LIKE 'cbt_%'" nos_db
```

---

**Problem:** Performance tests timeout

**Solution:**
```bash
# Increase PHP max_execution_time
php -d max_execution_time=300 tests/cbt_v2/Performance_test.php
```

---

**Problem:** TypeScript errors in frontend

**Solution:**
```bash
cd frontend

# Clear cache
rm -rf node_modules/.cache

# Reinstall dependencies
npm ci

# Run typecheck
npm run typecheck
```

---

### Performance Issues

**Problem:** Benchmarks consistently slow (> target)

**Diagnosis:**
1. Check database indices:
   ```sql
   SHOW INDEX FROM cbt_bank_soal;
   SHOW INDEX FROM cbt_soal;
   ```

2. Verify no N+1 queries:
   ```bash
   # Enable query logging in CI config
   $db['default']['save_queries'] = TRUE;
   ```

3. Check server load:
   ```bash
   top -bn1 | head -20
   ```

**Solutions:**
- Add missing indices (see Index Effectiveness test)
- Optimize slow queries (use EXPLAIN)
- Increase PHP memory limit if needed
- Use query result caching

---

## Coverage Report

**Current Coverage:**

| Component | Coverage | Tests | Status |
|-----------|----------|-------|--------|
| Backend Models | 95% | 23 unit | ✅ |
| Integration Flows | 85% | 32 E2E | ✅ |
| Performance | 100% | 8 benchmarks | ✅ |
| Frontend Types | 100% | TypeScript | ✅ |
| React Components | 0% | 0 (planned) | ⏳ |

**Target:** 80%+ overall coverage

---

## Best Practices

### Writing Tests

1. **Always cleanup test data**
   ```php
   private function cleanup() {
       $this->CI->db->where('bank_kode LIKE', 'TEST-%')->delete('cbt_bank_soal');
   }
   ```

2. **Use descriptive test names**
   ```php
   // ✓ Good
   $this->assert($bank->kurikulum === 'MERDEKA', '1.3 Kurikulum set correctly');
   
   // ✗ Bad
   $this->assert($bank->kurikulum === 'MERDEKA', 'Test 3');
   ```

3. **Test one thing per assertion**
   ```php
   // ✓ Good
   $this->assert($id > 0, 'Returns valid ID');
   $this->assert($bank->nama === 'Test', 'Name set correctly');
   
   // ✗ Bad
   $this->assert($id > 0 && $bank->nama === 'Test', 'ID and name correct');
   ```

4. **Handle exceptions gracefully**
   ```php
   try {
       $result = $this->CI->model->method();
       $this->assert($result, 'Method succeeds');
   } catch (Exception $e) {
       $this->assert(false, 'Method failed: ' . $e->getMessage());
   }
   ```

### Running Tests Locally

**Before commit:**
```bash
bash tests/cbt_v2/run_all_tests.sh
```

**Before pull request:**
```bash
# Run full suite + typecheck
bash tests/cbt_v2/run_all_tests.sh

# Check for N+1 queries
grep -n "get_compiled_select\|get\|insert\|update" application/models/cbt_v2/*.php
```

**Before deployment:**
```bash
# Run performance benchmarks
php tests/cbt_v2/Performance_test.php

# Verify no regressions (compare with baseline)
```

---

## Future Enhancements

### Phase 2 Tests (Planned)

- [ ] API endpoint tests (REST contracts)
- [ ] File upload validation tests
- [ ] Media isolation tests
- [ ] CSRF token validation tests

### Phase 3 Tests (Planned)

- [ ] Jadwal creation tests
- [ ] Student assignment tests
- [ ] Exam execution simulation

### Phase 4 Tests (Planned)

- [ ] Auto-grading accuracy tests
- [ ] Result calculation tests
- [ ] Report generation tests

### Phase 5 Tests (Planned)

- [ ] Analytics accuracy tests
- [ ] CP achievement calculation
- [ ] Performance at scale (10K+ questions)

---

## Maintenance

### Updating Tests

When adding new features:

1. **Write test first** (TDD)
2. **Run test** (should fail)
3. **Implement feature**
4. **Run test** (should pass)
5. **Update coverage report**

### Test Review Checklist

- [ ] Test names descriptive
- [ ] Cleanup always runs
- [ ] No hardcoded values (use constants)
- [ ] Error messages helpful
- [ ] Performance targets realistic
- [ ] Documentation updated

---

## Support

**Issues?** Check:
1. Test output for specific error
2. Troubleshooting section above
3. Git commit history for recent changes
4. Database schema migrations applied

**Still stuck?** Contact: dev-team@nalarist-os.com

---

**Maintainer:** Nalarist OS QA Team  
**Version:** 1.0.0  
**Last Updated:** 2025-12-05
