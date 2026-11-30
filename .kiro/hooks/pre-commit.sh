#!/bin/bash
# Pre-commit hook for NOS project
# Verifies code quality before allowing commits

set -e

echo "🔍 Running pre-commit checks..."
echo ""

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m'

FAILED=0

# 1. PHP Syntax Check
echo -e "${YELLOW}→${NC} Checking PHP syntax..."
if php -l application/config/routes.php > /dev/null 2>&1 && \
   php -l application/controllers/Appspa.php > /dev/null 2>&1; then
    echo -e "${GREEN}✓ PHP syntax OK${NC}"
else
    echo -e "${RED}✗ PHP syntax errors found${NC}"
    FAILED=1
fi

# 2. TypeScript Check
echo -e "${YELLOW}→${NC} Running TypeScript check..."
if cd frontend && npm run typecheck > /dev/null 2>&1; then
    echo -e "${GREEN}✓ TypeScript OK${NC}"
    cd ..
else
    echo -e "${RED}✗ TypeScript errors found${NC}"
    cd ..
    FAILED=1
fi

# 3. Check for console.log in production code
echo -e "${YELLOW}→${NC} Checking for debug statements..."
if grep -r "console.log\|debugger" frontend/src --include="*.tsx" --include="*.ts" 2>/dev/null | grep -v node_modules; then
    echo -e "${YELLOW}⚠ Warning: console.log found in code${NC}"
else
    echo -e "${GREEN}✓ No debug statements${NC}"
fi

# 4. Check git diff for sensitive files
echo -e "${YELLOW}→${NC} Checking for sensitive files..."
if git diff --cached --name-only | grep -E "\.env|\.key|secrets"; then
    echo -e "${RED}✗ Attempting to commit sensitive files!${NC}"
    FAILED=1
else
    echo -e "${GREEN}✓ No sensitive files${NC}"
fi

echo ""

if [ $FAILED -eq 0 ]; then
    echo -e "${GREEN}✓ All pre-commit checks passed!${NC}"
    exit 0
else
    echo -e "${RED}✗ Pre-commit checks failed. Fix errors before committing.${NC}"
    exit 1
fi
