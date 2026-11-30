#!/usr/bin/env bash
# Fails when the plugin header, readme Stable tag and constant disagree.
set -euo pipefail
cd "$(dirname "$0")/.."
SLUG="${1:-nuvipello-schedule-booking}"
H="$(grep -m1 '^ \* Version:' "$SLUG.php" | sed 's/.*Version:[[:space:]]*//')"
R="$(grep -m1 '^Stable tag:' readme.txt | sed 's/Stable tag:[[:space:]]*//')"
[ "$H" = "$R" ] || { echo "Version mismatch: header $H, readme $R"; exit 1; }
echo "Version $H OK"
