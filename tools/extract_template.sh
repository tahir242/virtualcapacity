#!/usr/bin/env bash
# =============================================================
# tools/extract_template.sh
# Extracts all translatable strings from the plugin PHP source
# files and writes a master POT template to locales/virtualcapacity.pot
#
# Requirements: xgettext (part of GNU gettext package)
#   Ubuntu/Debian:  sudo apt-get install gettext
#   macOS:          brew install gettext
#
# Usage:
#   bash tools/extract_template.sh
# =============================================================

set -euo pipefail

PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
POT_FILE="${PLUGIN_DIR}/locales/virtualcapacity.pot"

echo "→ Extracting translatable strings from: ${PLUGIN_DIR}"

# Find all PHP files to scan (exclude vendor/)
mapfile -t PHP_FILES < <(
    find "${PLUGIN_DIR}" -name "*.php" \
        -not -path "*/vendor/*" \
        -not -path "*/node_modules/*" \
        | sort
)

echo "→ Found ${#PHP_FILES[@]} PHP files"

# Run xgettext
xgettext \
    --language=PHP \
    --from-code=UTF-8 \
    --keyword=__ \
    --keyword=_n:1,2 \
    --keyword=_x:1c,2 \
    --keyword=_nx:1c,2,3 \
    --add-comments="TRANS:" \
    --force-po \
    --output="${POT_FILE}" \
    --package-name="virtualcapacity" \
    --package-version="1.0.0" \
    --msgid-bugs-address="https://github.com/tahir242/virtualcapacity/issues" \
    "${PHP_FILES[@]}"

echo "→ POT template written to: ${POT_FILE}"
echo "✓ Done. Update locales/*.po files with: msginit / msgmerge"
