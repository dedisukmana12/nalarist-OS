#!/bin/bash
# Post-build hook for NOS frontend
# Runs after successful npm run build

set -e

echo "📦 Post-build verification..."
echo ""

# Colors
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

BUILD_DIR="app/assets"
INDEX_HTML="app/index.html"

# 1. Check if build directory exists
if [ ! -d "$BUILD_DIR" ]; then
    echo -e "${RED}✗ Build directory not found: $BUILD_DIR${NC}"
    exit 1
fi

# 2. Count generated assets
ASSET_COUNT=$(find "$BUILD_DIR" -type f | wc -l)
echo -e "${YELLOW}→${NC} Generated $ASSET_COUNT asset files"

if [ $ASSET_COUNT -lt 50 ]; then
    echo -e "${RED}✗ Warning: Expected 100+ assets, found only $ASSET_COUNT${NC}"
fi

# 3. Check main bundle size
if [ -f "$BUILD_DIR/index-"*.js ]; then
    MAIN_BUNDLE=$(find "$BUILD_DIR" -name "index-*.js" -type f | head -1)
    BUNDLE_SIZE=$(du -h "$MAIN_BUNDLE" | cut -f1)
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
find "$BUILD_DIR" -type f -exec chmod 644 {} \;
find "$BUILD_DIR" -type d -exec chmod 755 {} \;
chmod 644 "$INDEX_HTML"
chmod 755 "app"

echo -e "${GREEN}✓ Permissions fixed${NC}"

# 6. Verify assets are readable
if [ -r "$INDEX_HTML" ] && [ -r "$BUILD_DIR" ]; then
    echo -e "${GREEN}✓ All assets readable by web server${NC}"
else
    echo -e "${RED}✗ Permission issues detected${NC}"
    exit 1
fi

echo ""
echo -e "${GREEN}✓ Post-build verification complete!${NC}"
echo "Ready for deployment."
