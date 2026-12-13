#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

echo "======================================"
echo "       CLOUDCART COMPLETE SETUP"
echo "======================================"

echo ""
echo "[1/7] Installing system dependencies..."
bash scripts/01-install-dependencies.sh

echo ""
echo "[2/7] Preparing environment..."
bash scripts/02-setup-environment.sh

echo ""
echo "[3/7] Setting up RDS..."
php scripts/setup-rds.php

echo ""
echo "[4/7] Setting up DynamoDB..."
php api/setup_dynamo.php

echo ""
echo "[5/7] Verifying project..."
bash scripts/04-verify-project.sh

echo ""
echo "[6/7] Starting application..."
bash scripts/05-start-app.sh

echo ""
echo "[7/7] Setup complete."
echo "Application: http://localhost:8000"
echo "Logs: logs/php-server.log"
echo "Stop: ./scripts/06-stop-app.sh"

echo "======================================"
echo "       CLOUDCART READY"
echo "======================================"
