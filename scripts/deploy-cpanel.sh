#!/bin/bash
set -euo pipefail

source_root="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
deploy_path="$source_root/backend"
php_bin=/opt/cpanel/ea-php84/root/usr/bin/php
composer_bin=/opt/cpanel/composer/bin/composer

if [[ ! -x "$php_bin" || ! -f "$composer_bin" ]]; then
    echo 'PHP 8.4 or cPanel Composer is missing. Ask hosting support for their executable paths.' >&2
    exit 1
fi
if [[ ! -f "$deploy_path/.env" ]]; then
    echo "Create $deploy_path/.env in File Manager using backend/.env.example and production settings first." >&2
    exit 1
fi

# Git ignores server credentials, dependencies, uploads and runtime files.
cd -- "$deploy_path"
mkdir -p bootstrap/cache storage/app/public/courses storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs
"$php_bin" "$composer_bin" install --no-dev --prefer-dist --optimize-autoloader --no-interaction
"$php_bin" artisan config:clear
echo 'Backend files deployed. Database setup and the public document root must be configured before use.'
