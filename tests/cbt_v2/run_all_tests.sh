#!/bin/bash
#
# CBT V2 Test Suite Runner
# Runs all tests: Unit, Integration, Performance
#
# Usage: bash tests/cbt_v2/run_all_tests.sh
#

set -e  # Exit on error

echo "========================================"
echo "CBT V2 Test Suite"
echo "========================================"
echo ""

# Color codes
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

TESTS_PASSED=0
TESTS_FAILED=0

# Change to project root
cd "$(dirname "$0")/../.."

# Test 1: Unit Tests (Models)
echo -e "${YELLOW}Running Unit Tests...${NC}"
echo "--------------------"
if php tests/cbt_v2/Cbt_question_model_test.php; then
    echo -e "${GREEN}✓ Unit tests passed${NC}"
    TESTS_PASSED=$((TESTS_PASSED + 1))
else
    echo -e "${RED}✗ Unit tests failed${NC}"
    TESTS_FAILED=$((TESTS_FAILED + 1))
fi
echo ""

# Test 2: Integration Tests
echo -e "${YELLOW}Running Integration Tests...${NC}"
echo "----------------------------"
if php tests/cbt_v2/Integration_test.php; then
    echo -e "${GREEN}✓ Integration tests passed${NC}"
    TESTS_PASSED=$((TESTS_PASSED + 1))
else
    echo -e "${RED}✗ Integration tests failed${NC}"
    TESTS_FAILED=$((TESTS_FAILED + 1))
fi
echo ""

# Test 3: Performance Benchmarks
echo -e "${YELLOW}Running Performance Benchmarks...${NC}"
echo "---------------------------------"
if php tests/cbt_v2/Performance_test.php; then
    echo -e "${GREEN}✓ Performance benchmarks passed${NC}"
    TESTS_PASSED=$((TESTS_PASSED + 1))
else
    echo -e "${RED}⚠ Performance benchmarks slow (not critical)${NC}"
    # Don't count as failure
fi
echo ""

# Test 4: Frontend TypeScript Check
echo -e "${YELLOW}Running Frontend TypeScript Check...${NC}"
echo "------------------------------------"
cd frontend
if npm run typecheck 2>&1 | grep -E "error TS" > /dev/null; then
    echo -e "${RED}✗ TypeScript errors found${NC}"
    TESTS_FAILED=$((TESTS_FAILED + 1))
else
    echo -e "${GREEN}✓ TypeScript check passed${NC}"
    TESTS_PASSED=$((TESTS_PASSED + 1))
fi
cd ..
echo ""

# Summary
echo "========================================"
echo "Test Suite Summary"
echo "========================================"
echo ""
echo "Passed: $TESTS_PASSED"
echo "Failed: $TESTS_FAILED"
echo ""

if [ $TESTS_FAILED -eq 0 ]; then
    echo -e "${GREEN}✅ ALL TESTS PASSED${NC}"
    echo ""
    exit 0
else
    echo -e "${RED}❌ SOME TESTS FAILED${NC}"
    echo ""
    exit 1
fi
