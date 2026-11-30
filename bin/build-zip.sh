#!/usr/bin/env bash
# Builds dist/<slug>-<version>.zip containing only the files in the release (respects .distignore).
set -euo pipefail
cd "$(dirname "$0")/.."
SLUG="${1:-nuvipello-schedule-booking}"
MAIN="$SLUG.php"
VERSION="$(grep -m1 '^ \* Version:' "$MAIN" | sed 's/.*Version:[[:space:]]*//')"
rm -rf "dist/$SLUG" "dist/$SLUG-$VERSION.zip"
mkdir -p "dist/$SLUG"
tar --exclude-from=.distignore --exclude=./dist -cf - . | tar -xf - -C "dist/$SLUG"
(cd dist && zip -qr "$SLUG-$VERSION.zip" "$SLUG")
echo "Built dist/$SLUG-$VERSION.zip"
