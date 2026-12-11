#!/bin/bash
#
# CBT V2 Test Suite Runner
# Runs unit, DB integration, performance, and TypeScript checks.
# Returns 77 when any DB-backed test is skipped for missing prerequisites.
#
# Usage: bash tests/cbt_v2/run_all_tests.sh
#

set -u

echo "========================================"
echo "CBT V2 Test Suite"
echo "========================================"
echo ""

GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m'

TESTS_PASSED=0
TESTS_SKIPPED=0
TESTS_FAILED=0

# Change to project root
cd "$(dirname "$0")/../.."

# Test 1: Unit Tests (Models)
echo -e "${YELLOW}Running Unit Tests...${NC}"
echo "--------------------"
php tests/cbt_v2/Cbt_question_model_test.php
rc=$?
if [ $rc -eq 0 ]; then
    echo -e "${GREEN}✓ Unit tests passed${NC}"
    TESTS_PASSED=$((TESTS_PASSED + 1))
else
    echo -e "${RED}✗ Unit tests failed (exit $rc)${NC}"
    TESTS_FAILED=$((TESTS_FAILED + 1))
fi
echo ""

# Test 2: Integration Tests (Requires isolated NOS_TEST_DB)
echo -e "${YELLOW}Running Integration Tests...${NC}"
echo "----------------------------"
php tests/cbt_v2/Integration_test.php
rc=$?
if [ $rc -eq 0 ]; then
    echo -e "${GREEN}✓ Integration tests passed${NC}"
    TESTS_PASSED=$((TESTS_PASSED + 1))
elif [ $rc -eq 77 ]; then
    echo -e "${YELLOW}⚠ Integration tests skipped (exit 77: NOS_TEST_DB prerequisites absent)${NC}"
    TESTS_SKIPPED=$((TESTS_SKIPPED + 1))
else
    echo -e "${RED}✗ Integration tests failed (exit $rc)${NC}"
    TESTS_FAILED=$((TESTS_FAILED + 1))
fi
echo ""

# Test 3: Performance Benchmarks (Requires isolated NOS_TEST_DB)
echo -e "${YELLOW}Running Performance Benchmarks...${NC}"
echo "---------------------------------"
perf_out=$(php tests/cbt_v2/Performance_test.php 2>&1)
rc=$?
echo "$perf_out"
if [ $rc -eq 0 ] && ! echo "$perf_out" | grep -q "No direct script access allowed"; then
    echo -e "${GREEN}✓ Performance benchmarks passed${NC}"
    TESTS_PASSED=$((TESTS_PASSED + 1))
elif [ $rc -eq 77 ]; then
    echo -e "${YELLOW}⚠ Performance benchmarks skipped (exit 77: NOS_TEST_DB prerequisites absent)${NC}"
    TESTS_SKIPPED=$((TESTS_SKIPPED + 1))
else
    echo -e "${RED}✗ Performance benchmarks failed or blocked (exit $rc)${NC}"
    TESTS_FAILED=$((TESTS_FAILED + 1))
fi
echo ""

# Test 4: Frontend TypeScript Check
echo -e "${YELLOW}Running Frontend TypeScript Check...${NC}"
echo "------------------------------------"
if (cd frontend && npm run typecheck); then
    echo -e "${GREEN}✓ TypeScript check passed${NC}"
    TESTS_PASSED=$((TESTS_PASSED + 1))
else
    echo -e "${RED}✗ TypeScript check failed${NC}"
    TESTS_FAILED=$((TESTS_FAILED + 1))
fi
echo ""

# Summary
echo "========================================"
echo "Test Suite Summary"
echo "========================================"
echo ""
echo "Passed:  $TESTS_PASSED"
echo "Skipped: $TESTS_SKIPPED"
echo "Failed:  $TESTS_FAILED"
echo ""

if [ $TESTS_FAILED -gt 0 ]; then
    echo -e "${RED}❌ TEST SUITE FAILED${NC}"
    echo ""
    exit 1
fi

if [ $TESTS_SKIPPED -gt 0 ]; then
    echo -e "${YELLOW}⏸ TEST SUITE BLOCKED: prerequisites missing; skipped tests are not passing${NC}"
    echo ""
    exit 77
fi

if [ $TESTS_PASSED -gt 0 ]; then
    echo -e "${GREEN}✅ ALL TESTS PASSED (no skips)${NC}"
    echo ""
    exit 0
fi

echo -e "${RED}❌ NO TESTS EXECUTED${NC}"
echo ""
exit 1
