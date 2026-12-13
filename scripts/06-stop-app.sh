#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

PID_FILE="logs/php-server.pid"

if [ ! -f "$PID_FILE" ]; then
    echo "No PHP server PID file found."
    exit 0
fi

PID="$(cat "$PID_FILE")"

if kill -0 "$PID" 2>/dev/null; then
    kill "$PID"
    echo "PHP server stopped."
else
    echo "PHP server is not running."
fi

rm -f "$PID_FILE"
