#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
    cp .env.example .env
    chmod 600 .env
    echo "Created .env from .env.example."
    echo "IMPORTANT: Edit .env and enter your AWS and RDS credentials."
else
    chmod 600 .env
    echo "Existing .env preserved."
fi

if [ ! -f vendor/autoload.php ]; then
    echo "Composer dependencies missing. Run scripts/01-install-dependencies.sh first."
    exit 1
fi

php -r '
require "vendor/autoload.php";
Dotenv\Dotenv::createImmutable(getcwd())->safeLoad();

$required = [
    "AWS_REGION",
    "AWS_ACCESS_KEY_ID",
    "AWS_SECRET_ACCESS_KEY",
    "RDS_HOST",
    "RDS_PORT",
    "RDS_DB_NAME",
    "RDS_USER",
    "RDS_PASSWORD",
    "DYNAMODB_USERS_TABLE"
];

$missing = [];

foreach ($required as $key) {
    if (empty($_ENV[$key])) {
        $missing[] = $key;
    }
}

if ($missing) {
    fwrite(STDERR, "Missing .env values: " . implode(", ", $missing) . PHP_EOL);
    exit(1);
}

echo "Required environment variables are configured." . PHP_EOL;
'
