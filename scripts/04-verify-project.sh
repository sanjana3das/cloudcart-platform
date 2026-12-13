#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

echo "========== PHP SYNTAX =========="

find api config models -type f -name '*.php' -print0 |
while IFS= read -r -d '' file; do
    php -l "$file"
done

echo ""
echo "========== COMPOSER =========="
composer validate --no-check-publish
composer check-platform-reqs

echo ""
echo "========== AWS SERVICES =========="
php scripts/03-verify-services.php

echo ""
echo "PROJECT VERIFICATION PASSED."
