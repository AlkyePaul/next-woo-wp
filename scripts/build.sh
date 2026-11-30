#!/usr/bin/env bash
# Builds dist/{slug}.zip for every plugin and theme, each zip containing its
# folder at the root (what WordPress expects). Needs `zip` (CI: ubuntu).
set -euo pipefail
cd "$(dirname "$0")/.."
rm -rf dist && mkdir -p dist
for dir in plugins/* themes/*; do
  slug=$(basename "$dir")
  (cd "$(dirname "$dir")" && zip -qr "../dist/$slug.zip" "$slug" -x "*.DS_Store" "*/node_modules/*")
  echo "dist/$slug.zip"
done
