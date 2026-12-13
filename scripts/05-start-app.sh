#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

PORT="${1:-8000}"
PID_FILE="logs/php-server.pid"
LOG_FILE="logs/php-server.log"

mkdir -p logs

if [ -f "$PID_FILE" ] && kill -0 "$(cat "$PID_FILE")" 2>/dev/null; then
    echo "PHP server is already running. PID: $(cat "$PID_FILE")"
    exit 0
fi

nohup php -S "0.0.0.0:$PORT" -t . > "$LOG_FILE" 2>&1 &
echo $! > "$PID_FILE"

sleep 2

if ! kill -0 "$(cat "$PID_FILE")" 2>/dev/null; then
    echo "PHP server failed to start. Check $LOG_FILE"
    exit 1
fi

echo "CloudCart server started on port $PORT."
echo "PID: $(cat "$PID_FILE")"
echo "Log: $LOG_FILE"
