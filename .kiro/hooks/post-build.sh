#!/usr/bin/env bash
# Post-build hook for NOS frontend
# Runs after successful npm run build

set -euo pipefail

HOOK_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
ROOT_DIR="$(cd -- "$HOOK_DIR/../.." && pwd)"
cd "$ROOT_DIR"

echo "📦 Post-build verification..."
echo ""

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

APP_DIR="app"
BUILD_DIR="$APP_DIR/assets"
INDEX_HTML="$APP_DIR/index.html"

# 1. Check if build directory exists
if [ ! -d "$BUILD_DIR" ]; then
    echo -e "${RED}✗ Build directory not found: $BUILD_DIR${NC}"
    exit 1
fi

# 2. Count generated assets
ASSET_COUNT=$(find "$BUILD_DIR" -type f | wc -l)
echo -e "${YELLOW}→${NC} Generated $ASSET_COUNT asset files"

if (( ASSET_COUNT < 50 )); then
    echo -e "${RED}✗ Warning: Expected 100+ assets, found only $ASSET_COUNT${NC}"
fi

# 3. Check main bundle size
MAIN_BUNDLE="$(find "$BUILD_DIR" -maxdepth 1 -name 'index-*.js' -type f -print -quit)"
if [[ -n "$MAIN_BUNDLE" ]]; then
    BUNDLE_SIZE="$(du -h "$MAIN_BUNDLE" | cut -f1)"
    echo -e "${YELLOW}→${NC} Main bundle: $BUNDLE_SIZE"
fi

# 4. Check if index.html was generated
if [ ! -f "$INDEX_HTML" ]; then
    echo -e "${RED}✗ index.html not found${NC}"
    exit 1
fi

echo -e "${YELLOW}→${NC} Checking index.html content..."
if grep -q "index-.*\.js" "$INDEX_HTML"; then
    echo -e "${GREEN}✓ index.html references built assets${NC}"
else
    echo -e "${RED}✗ index.html doesn't reference assets${NC}"
    exit 1
fi

# 5. Fix permissions
echo -e "${YELLOW}→${NC} Fixing file permissions..."
find "$APP_DIR" -type f -exec chmod 644 {} +
find "$APP_DIR" -type d -exec chmod 755 {} +

echo -e "${GREEN}✓ Permissions fixed${NC}"

# 6. Verify every generated file and directory has web-server-readable permissions
BAD_FILE="$(find "$APP_DIR" -type f ! -perm 0644 -print -quit)"
BAD_DIR="$(find "$APP_DIR" -type d ! -perm 0755 -print -quit)"
if [[ -n "$BAD_FILE" || -n "$BAD_DIR" ]]; then
    echo -e "${RED}✗ Permission issues detected${NC}"
    [[ -z "$BAD_FILE" ]] || echo "  File: $BAD_FILE"
    [[ -z "$BAD_DIR" ]] || echo "  Directory: $BAD_DIR"
    exit 1
fi
echo -e "${GREEN}✓ All generated files are 644 and directories are 755${NC}"

echo ""
echo -e "${GREEN}✓ Post-build verification complete!${NC}"
echo "Ready for deployment."
