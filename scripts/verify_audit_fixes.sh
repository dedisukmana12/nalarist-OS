#!/bin/bash

# NOS Audit Fix Verification Script
# Purpose: Automated testing of Phase 1-3 remediation fixes
# Version: 1.0
# Date: 2026-12-04

RESET='\033[0m'
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'

pass_count=0
fail_count=0

check_pass() {
    echo -e "${GREEN}✓${RESET} $1"
    ((pass_count++))
}

check_fail() {
    echo -e "${RED}✗${RESET} $1"
    ((fail_count++))
}

check_warn() {
    echo -e "${YELLOW}⚠${RESET} $1"
}

echo -e "${BLUE}╔════════════════════════════════════════════════════════════╗${RESET}"
echo -e "${BLUE}║       NOS Audit Fix Verification (Phase 1-3)              ║${RESET}"
echo -e "${BLUE}╚════════════════════════════════════════════════════════════╝${RESET}"
echo ""

# ============================================================================
# 1. FILE PERMISSIONS
# ============================================================================
echo -e "${BLUE}[1/8] Checking file permissions...${RESET}"

# .env should be 640
env_perms=$(stat -c "%a" /var/www/nos/.env 2>/dev/null || echo "000")
env_owner=$(stat -c "%U:%G" /var/www/nos/.env 2>/dev/null || echo "unknown")

if [[ "$env_perms" == "640" ]] && [[ "$env_owner" =~ "www-data" ]]; then
    check_pass ".env permissions: 640 $env_owner"
else
    check_fail ".env permissions: $env_perms $env_owner (expected: 640 ubuntu:www-data)"
fi

# ai_config.php should be 640
ai_config_perms=$(stat -c "%a" /var/www/nos/application/config/ai_config.php 2>/dev/null || echo "000")
if [[ "$ai_config_perms" == "640" ]] || [[ "$ai_config_perms" == "644" ]]; then
    check_pass "ai_config.php permissions: $ai_config_perms"
else
    check_warn "ai_config.php permissions: $ai_config_perms (expected: 640 or 644)"
fi

# uploads directory should be 750 (sample check)
uploads_dir_perm=$(stat -c "%a" /var/www/nos/uploads 2>/dev/null || echo "000")
if [[ "$uploads_dir_perm" == "750" ]] || [[ "$uploads_dir_perm" == "755" ]]; then
    check_pass "uploads directory permissions: $uploads_dir_perm"
else
    check_warn "uploads directory permissions: $uploads_dir_perm (expected: 750)"
fi

echo ""

# ============================================================================
# 2. AI CONFIGURATION
# ============================================================================
echo -e "${BLUE}[2/8] Checking AI configuration...${RESET}"

if grep -q "_nos_getenv.*NOS_AI_API_KEY" /var/www/nos/application/config/ai_config.php; then
    check_pass "AI config reads from .env (uses _nos_getenv)"
else
    check_fail "AI config does NOT read from .env (hardcoded key?)"
fi

if grep -q "NOS_AI_API_KEY=" /var/www/nos/.env; then
    check_pass "NOS_AI_API_KEY found in .env"
else
    check_warn "NOS_AI_API_KEY not found in .env (may be intentional for testing)"
fi

echo ""

# ============================================================================
# 3. FEATURE CHECK LOGIC
# ============================================================================
echo -e "${BLUE}[3/8] Checking feature check logic...${RESET}"

# Check if the return line contains the correct logic
if grep "return isset(\$f\[\$key\]) && !empty(\$f\[\$key\]);" /var/www/nos/application/helpers/saas_helper.php > /dev/null 2>&1; then
    check_pass "Feature check uses fail-closed logic (isset && !empty)"
else
    check_fail "Feature check may be fail-open (security risk!)"
fi

echo ""

# ============================================================================
# 4. RAPOR RACE CONDITION FIX
# ============================================================================
echo -e "${BLUE}[4/8] Checking rapor race condition fix...${RESET}"

if grep -q "FOR UPDATE" /var/www/nos/application/libraries/Rapor_wali_service.php; then
    check_pass "Rapor uses SELECT FOR UPDATE (race condition fixed)"
else
    check_fail "Rapor does NOT use SELECT FOR UPDATE (race condition vulnerable)"
fi

if grep -q "transactional" /var/www/nos/application/libraries/Rapor_wali_service.php; then
    check_pass "Rapor uses transactional() wrapper"
else
    check_warn "Rapor may not wrap in transaction (manual verification needed)"
fi

echo ""

# ============================================================================
# 5. AUDIT LOGGING
# ============================================================================
echo -e "${BLUE}[5/8] Checking audit logging infrastructure...${RESET}"

if [ -f /var/www/nos/application/libraries/Audit_logger.php ]; then
    check_pass "Audit_logger library exists"
else
    check_fail "Audit_logger library NOT FOUND"
fi

if [ -f /var/www/nos/docs/migrations/20261204_create_audit_logs_table.sql ]; then
    check_pass "Audit_logs migration file exists"
else
    check_fail "Audit_logs migration file NOT FOUND"
fi

if grep -q "Audit_logger" /var/www/nos/application/models/Kesiswaan_model.php; then
    check_pass "Kesiswaan_model uses Audit_logger (POC integration)"
else
    check_warn "Kesiswaan_model does NOT use Audit_logger (may not be integrated yet)"
fi

echo ""

# ============================================================================
# 6. PHP SYNTAX
# ============================================================================
echo -e "${BLUE}[6/8] Checking PHP syntax...${RESET}"

files_to_check=(
    "/var/www/nos/application/helpers/saas_helper.php"
    "/var/www/nos/application/config/ai_config.php"
    "/var/www/nos/application/libraries/Rapor_wali_service.php"
    "/var/www/nos/application/libraries/Audit_logger.php"
    "/var/www/nos/application/models/Kesiswaan_model.php"
)

syntax_errors=0
for file in "${files_to_check[@]}"; do
    if [ -f "$file" ]; then
        if php -l "$file" > /dev/null 2>&1; then
            check_pass "$(basename "$file") syntax OK"
        else
            check_fail "$(basename "$file") SYNTAX ERROR"
            ((syntax_errors++))
        fi
    else
        check_warn "$(basename "$file") not found (may be expected)"
    fi
done

echo ""

# ============================================================================
# 7. NGINX CONFIGURATION
# ============================================================================
echo -e "${BLUE}[7/8] Checking nginx configuration...${RESET}"

if sudo nginx -t > /dev/null 2>&1; then
    check_pass "Nginx config is valid"
else
    check_fail "Nginx config has errors"
fi

if grep -q "phtml\|phar" /etc/nginx/sites-enabled/nos 2>/dev/null; then
    check_pass "Nginx blocks dangerous extensions (phtml, phar, etc)"
else
    check_warn "Nginx may not block dangerous extensions (verify manually)"
fi

echo ""

# ============================================================================
# 8. SERVICES
# ============================================================================
echo -e "${BLUE}[8/8] Checking services...${RESET}"

if systemctl is-active --quiet php8.1-fpm 2>/dev/null; then
    check_pass "PHP-FPM is running"
else
    check_fail "PHP-FPM is NOT RUNNING"
fi

if systemctl is-active --quiet nginx 2>/dev/null; then
    check_pass "Nginx is running"
else
    check_fail "Nginx is NOT RUNNING"
fi

echo ""

# ============================================================================
# SUMMARY
# ============================================================================
echo -e "${BLUE}╔════════════════════════════════════════════════════════════╗${RESET}"
echo -e "${BLUE}║                    Verification Summary                   ║${RESET}"
echo -e "${BLUE}╚════════════════════════════════════════════════════════════╝${RESET}"
echo ""
echo -e "  ${GREEN}Passed:${RESET} $pass_count"
echo -e "  ${RED}Failed:${RESET} $fail_count"
echo ""

if [ $fail_count -eq 0 ]; then
    echo -e "${GREEN}✓ All checks passed! Audit fixes verified.${RESET}"
    exit 0
else
    echo -e "${RED}✗ Some checks failed. Review logs above.${RESET}"
    echo ""
    echo "See docs/QUICK_REFERENCE_AUDIT_FIXES.md for troubleshooting."
    exit 1
fi
