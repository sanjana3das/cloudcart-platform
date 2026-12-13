#!/usr/bin/env bash
set -euo pipefail

echo "========== INSTALLING DEPENDENCIES =========="

if command -v apt-get >/dev/null 2>&1; then
    apt-get update
    apt-get install -y php-cli php-curl php-mbstring php-xml php-mysql default-mysql-client unzip curl git
else
    echo "Unsupported package manager. Install PHP 8+, required extensions, Git, curl and unzip manually."
    exit 1
fi

if ! command -v composer >/dev/null 2>&1; then
    echo "Installing Composer..."
    EXPECTED_SIGNATURE="$(curl -fsSL https://composer.github.io/installer.sig)"
    php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    ACTUAL_SIGNATURE="$(php -r "echo hash_file('sha384', 'composer-setup.php');")"

    if [ "$EXPECTED_SIGNATURE" != "$ACTUAL_SIGNATURE" ]; then
        rm -f composer-setup.php
        echo "Composer installer signature verification failed."
        exit 1
    fi

    php composer-setup.php --install-dir=/usr/local/bin --filename=composer
    rm -f composer-setup.php
fi

composer install --no-interaction --prefer-dist

echo "========== DEPENDENCIES READY =========="
php -v
composer --version
