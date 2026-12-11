#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd -- "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
TMP_ROOT="$(mktemp -d)"
trap 'rm -rf -- "$TMP_ROOT"' EXIT

node -e '
const packageJson = require(process.argv[1]);
const build = packageJson.scripts?.build ?? "";
const postbuild = packageJson.scripts?.postbuild ?? "";

if (!build.startsWith("umask 022 &&") || !build.includes("tsc --noEmit") || !build.includes("vite build")) {
  console.error("Frontend build must set umask 022 and run typecheck plus Vite.");
  process.exit(1);
}
if (postbuild !== "bash ../.kiro/hooks/post-build.sh") {
  console.error("Frontend postbuild lifecycle must invoke the permission hook.");
  process.exit(1);
}
' "$ROOT_DIR/frontend/package.json"

mkdir -p "$TMP_ROOT/.kiro/hooks"
cp "$ROOT_DIR/.kiro/hooks/post-build.sh" "$TMP_ROOT/.kiro/hooks/post-build.sh"

(
  umask 077
  mkdir -p "$TMP_ROOT/app/assets/css"
  printf '<script src="/app/assets/index-fixture.js"></script>\n' > "$TMP_ROOT/app/index.html"
  printf 'console.log("fixture");\n' > "$TMP_ROOT/app/assets/index-fixture.js"
  for ((i = 1; i <= 49; i++)); do
    printf 'console.log("%s");\n' "$i" > "$TMP_ROOT/app/assets/chunk-$i.js"
  done
  printf 'body { color: black; }\n' > "$TMP_ROOT/app/assets/css/fixture.css"
  printf 'self.addEventListener("fetch", () => {});\n' > "$TMP_ROOT/app/sw.js"
  printf '{}\n' > "$TMP_ROOT/app/manifest.webmanifest"
)

if [[ "$(stat -c '%a' "$TMP_ROOT/app/index.html")" != "600" ||
      "$(stat -c '%a' "$TMP_ROOT/app/sw.js")" != "600" ||
      "$(stat -c '%a' "$TMP_ROOT/app/assets")" != "700" ]]; then
  echo "Fixture did not preserve restrictive umask permissions." >&2
  exit 1
fi

(cd / && bash "$TMP_ROOT/.kiro/hooks/post-build.sh")

BAD_FILE="$(find "$TMP_ROOT/app" -type f ! -perm 0644 -print -quit)"
BAD_DIR="$(find "$TMP_ROOT/app" -type d ! -perm 0755 -print -quit)"
if [[ -n "$BAD_FILE" || -n "$BAD_DIR" ]]; then
  echo "Post-build hook left restrictive permissions in the fixture." >&2
  [[ -z "$BAD_FILE" ]] || echo "  File: $BAD_FILE" >&2
  [[ -z "$BAD_DIR" ]] || echo "  Directory: $BAD_DIR" >&2
  exit 1
fi

echo "PASS: npm build lifecycle wiring and restrictive-umask permission normalization."
