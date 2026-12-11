#!/bin/bash
set -euo pipefail
cd -- "$(dirname -- "${BASH_SOURCE[0]}")"
php_bin=/opt/cpanel/ea-php84/root/usr/bin/php
if [[ ! -x "$php_bin" ]]; then
    echo 'PHP 8.4 executable is missing; ask hosting support for its path.' >&2
    exit 1
fi
if [[ ! -f .env ]]; then
    echo 'Create .env from .env.example with production settings before deployment.' >&2
    exit 1
fi
composer_bin="$(command -v composer || true)"
if [[ -z "$composer_bin" && -f /opt/cpanel/composer/bin/composer ]]; then
    composer_bin=/opt/cpanel/composer/bin/composer
fi
if [[ -z "$composer_bin" && -f "$HOME/composer.phar" ]]; then
    composer_bin="$HOME/composer.phar"
fi
if [[ -z "$composer_bin" ]]; then
    echo 'Composer is unavailable; ask hosting support for its path or upload production vendor dependencies.' >&2
    test -f vendor/autoload.php || exit 1
else
    mkdir -p bootstrap/cache storage/app/public/courses storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs
    "$php_bin" "$composer_bin" install --no-dev --prefer-dist --optimize-autoloader --no-interaction
fi
mkdir -p bootstrap/cache storage/app/public/courses storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs
"$php_bin" artisan config:clear
"$php_bin" artisan migrate --force --no-interaction
