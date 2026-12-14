#!/usr/bin/env bash

#
# -------------------------------------------------------------------------
# Virtual Capacity plugin for GLPI
# -------------------------------------------------------------------------
#
# LICENSE
#
# This file is part of Virtual Capacity.
#
# Virtual Capacity is free software: you can redistribute it and/or modify
# it under the terms of the GNU General Public License as published by
# the Free Software Foundation, either version 3 of the License, or
# (at your option) any later version.
#
# Virtual Capacity is distributed in the hope that it will be useful,
# but WITHOUT ANY WARRANTY; without even the implied warranty of
# MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
# GNU General Public License for more details.
#
# You should have received a copy of the GNU General Public License
# along with Virtual Capacity. If not, see <https://www.gnu.org/licenses/>.
# -------------------------------------------------------------------------
# @copyright Copyright (C) 2022-2026 by Virtual Capacity plugin team.
# @license   GPLv3+ https://www.gnu.org/licenses/gpl-3.0.html
# @link      https://github.com/tahir242/virtualcapacity
# -------------------------------------------------------------------------
#

set -euo pipefail

PLUGIN_DIR="$(cd "$(dirname "$0")/.." && pwd)"
POT_FILE="${PLUGIN_DIR}/locales/virtualcapacity.pot"
VERSION="$(sed -n "s/.*PLUGIN_VIRTUALCAPACITY_VERSION', '\([^']*\)'.*/\1/p" "${PLUGIN_DIR}/setup.php")"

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
    --package-version="${VERSION}" \
    --msgid-bugs-address="https://github.com/tahir242/virtualcapacity/issues" \
    "${PHP_FILES[@]}"

echo "→ POT template written to: ${POT_FILE}"
echo "✓ Done. Update locales/*.po files with: msginit / msgmerge"
