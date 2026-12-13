#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

QUICK_MODE=0
if [[ "${1:-}" == "--quick" ]]; then
  QUICK_MODE=1
fi

export NOS_PDP_ENCRYPTION_KEY="${NOS_PDP_ENCRYPTION_KEY:-ci-pdp-encryption-key-32-bytes-minimum}"
export NOS_APP_ENCRYPTION_KEY="${NOS_APP_ENCRYPTION_KEY:-0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef}"
export NOS_IMPERSONATION_HMAC_SECRET="${NOS_IMPERSONATION_HMAC_SECRET:-ci-impersonation-hmac-secret-32-bytes-min}"
export NOS_WA_BRIDGE_SECRET="${NOS_WA_BRIDGE_SECRET:-ci-wa-bridge-secret-32-bytes-min}"

echo "============================================================"
echo " NOS VERIFICATION GATE ($([ "$QUICK_MODE" -eq 1 ] && echo "QUICK" || echo "FULL"))"
echo " Root: $ROOT_DIR"
echo " Scope: lint, pure-CLI suites, frontend build/unit/lint; excludes browser E2E and DB integration."
echo "============================================================"

echo "[1/7] PHP syntax lint (application/, tests/, scripts/)..."
PHP_COUNT=$(find application tests scripts -name '*.php' | wc -l)
find application tests scripts -name '*.php' -print0 | xargs -0 -n1 -P4 php -l >/dev/null
echo "  PASS: $PHP_COUNT PHP files lint clean."

echo "[2/7] WA Bridge JS syntax check..."
node --check wa_bridge/server.js
echo "  PASS: wa_bridge/server.js syntax clean."

echo "[3/7] Zero hardcoded temporary domain guard..."
LEGACY_DOMAIN_PATTERN='duckdns'"\\.org"
HITS="$(grep -rnE --exclude-dir=cache --exclude-dir=logs "$LEGACY_DOMAIN_PATTERN" \
  application/ \
  frontend/src/ \
  .github/ \
  .kiro/steering/ \
  docs/SAAS_MASTER_CONTEXT.md \
  docs/EXECUTION_STATE.md \
  AGENTS.md \
  scripts/*.php 2>/dev/null || true)"
if [[ -n "$HITS" ]]; then
  echo "$HITS"
  echo "  FAIL: Found hardcoded legacy domain literal above. Use .env constants (NOS_PLATFORM_URL, NOS_SAAS_BASE_DOMAIN, NOS_DEMO_URL, etc.)."
  exit 1
fi
echo "  PASS: 0 hardcoded legacy domain literals in source/config/steering."

echo "[4/7] Pure-CLI unit & regression test suites..."
SUITES=(
  "tests/test_nos_rbac.php"
  "tests/test_ppdb_authorization.php"
  "tests/test_knowledge_pack_loader.php"
  "tests/test_kurikulum_authorization.php"
  "tests/test_rdm_template_writer.php"
  "tests/test_p0_p1_compliance_negative.php"
  "tests/test_modern_batch1a_ai_response.php"
  "tests/test_six_specialist_p0_p1_regression.php"
  "tests/test_p0_p1_sprint2_regression.php"
  "tests/test_nisn_collation_schema.php"
  "tests/cbt_v2/Cbt_question_model_test.php"
  "tests/test_step03_session_audit_hardening.php"
  "tests/test_gtk_standards_service.php"
  "tests/test_step08_exception_handler_trait.php"
  "tests/test_saas_module_presets.php"
  "tests/test_saas_yayasan_rollup.php"
  "tests/test_owner_recovery_bridge.php"
  "tests/test_android_wf02_backend.php"
  "tests/test_android_wf06_tenant_config.php"
  "tests/test_android_wf07_build_worker.php"
  "tests/test_android_wf08_storage.php"
  "tests/test_android_wf11_gaps.php"
  "tests/test_test_db_helper_safety.php"
  "tests/test_messenger_service.php"
  "tests/test_fcm_push_service.php"
  "tests/test_messenger_tahap1_presensi.php"
  "tests/test_messenger_tahap3_grup.php"
  "tests/test_messenger_tahap4_preferensi.php"
  "tests/test_messenger_tahap5_crm.php"
  "tests/test_ryu_fondasi.php"
  "tests/test_ryu_proaktif.php"
)
TOTAL_PASSED=0
for suite in "${SUITES[@]}"; do
  if OUT="$(php "$suite" 2>&1)"; then
    SUITE_PASS=$(echo "$OUT" | grep -Eo '([0-9]+ passed|Passed:[[:space:]]*[0-9]+)' | tail -n1 || true)
    echo "  PASS: $suite (${SUITE_PASS:-OK})"
  else
    SUITE_EXIT=$?
    echo "$OUT"
    echo "  FAIL: $suite (exit $SUITE_EXIT)"
    exit "$SUITE_EXIT"
  fi
done
echo "  PASS: All ${#SUITES[@]} pure-CLI test suites exited 0."

echo "[4b/7] Frontend post-build permission regression..."
bash tests/test_frontend_post_build_permissions.sh

if [[ "$QUICK_MODE" -eq 1 ]]; then
  echo "[5/7] Frontend build SKIPPED (--quick mode)."
else
  echo "[5/7] Frontend TypeScript typecheck & Vite production build..."
  npm --prefix "$ROOT_DIR/frontend" run build
  echo "  PASS: Frontend build synced to $ROOT_DIR/app/."

  echo "[6/7] Frontend unit tests (vitest)..."
  npm --prefix "$ROOT_DIR/frontend" test
  echo "  PASS: Frontend tests all passed."

  echo "[7/7] Frontend lint (ESLint)..."
  npm --prefix "$ROOT_DIR/frontend" run lint
  echo "  PASS: Frontend lint clean (0 errors)."
fi

echo "============================================================"
if [[ "$QUICK_MODE" -eq 1 ]]; then
  echo " PARTIAL: QUICK CODE/CLI GATES PASSED; frontend build/tests/lint were skipped."
else
  echo " ALL DECLARED CODE/CLI/FRONTEND GATES PASSED"
fi
echo " Browser E2E and DB integration were not run by this gate; report them separately."
echo "============================================================"
