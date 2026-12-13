#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

echo "======================================"
echo "       CLOUDCART ENVIRONMENT SETUP"
echo "======================================"

bash scripts/01-install-dependencies.sh
bash scripts/02-setup-environment.sh

echo ""
echo "Checking AWS services..."
php scripts/03-verify-services.php

echo ""
echo "Running project verification..."
bash scripts/04-verify-project.sh

echo ""
echo "======================================"
echo "       CLOUDCART SETUP COMPLETE"
echo "======================================"
echo "Start application using:"
echo "./scripts/05-start-app.sh"
