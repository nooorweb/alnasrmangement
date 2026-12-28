#!/bin/bash
set -euo pipefail
cd -- "$(dirname -- "${BASH_SOURCE[0]}")"
exec 9>"$HOME/.alnasr-deploy.lock"
flock -w 600 9
php_bin=/opt/cpanel/ea-php84/root/usr/bin/php
if [[ ! -x "$php_bin" ]]; then
    echo 'PHP 8.4 executable is missing; ask hosting support for its path.' >&2
    exit 1
fi
"$php_bin" -r 'if (!extension_loaded("fileinfo")) {
    fwrite(STDERR, "Enable the PHP Fileinfo extension before deploying; course image uploads require it.\n");
    exit(1);
}
if (!extension_loaded("gd")) {
    fwrite(STDERR, "PHP GD is missing; student photos will be stored without resizing until GD is enabled.\n");
}
if (extension_loaded("psr")) {
    fwrite(STDERR, "WARNING: PHP psr extension (PsrExt) is loaded and conflicts with Monolog 3 / Laravel 12 logging. Disable psr in cPanel.\n");
}'
if [[ ! -f .env ]]; then
    echo 'Create .env from .env.example with production settings before deployment.' >&2
    exit 1
fi
composer_bin="$(command -v composer || true)"
if [[ -z "$composer_bin" && -f /opt/cpanel/composer/bin/composer ]]; then
    composer_bin=/opt/cpanel/composer/bin/composer
fi
if [[ -z "$composer_bin" && -f "$HOME/composer.phar" ]] && "$php_bin" "$HOME/composer.phar" --version >/dev/null 2>&1; then
    composer_bin="$HOME/composer.phar"
fi
if [[ -z "$composer_bin" ]]; then
    composer_setup="$(mktemp)"
    trap 'rm -f -- "$composer_setup"' EXIT
    "$php_bin" -r '
        $signature = file_get_contents("https://composer.github.io/installer.sig");
        $installer = file_get_contents("https://getcomposer.org/installer");
        if ($signature === false || $installer === false || !hash_equals(trim($signature), hash("sha384", $installer))) {
            fwrite(STDERR, "Composer installer verification failed.\n"); exit(1);
        }
        if (file_put_contents($argv[1], $installer) !== strlen($installer)) { exit(1); }
    ' "$composer_setup"
    "$php_bin" "$composer_setup" --install-dir="$HOME" --filename=composer.phar --quiet
    composer_bin="$HOME/composer.phar"
fi
if [[ -z "$composer_bin" ]]; then
    echo 'Composer is unavailable; ask hosting support for its path or upload production vendor dependencies.' >&2
    test -f vendor/autoload.php || exit 1
else
    mkdir -p bootstrap/cache storage/app/public/courses storage/app/public/students storage/framework/cache/data \
        storage/framework/sessions storage/framework/views storage/logs
    "$php_bin" "$composer_bin" install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts
fi
mkdir -p bootstrap/cache storage/app/public/courses storage/app/public/students storage/framework/cache/data \
    storage/framework/sessions storage/framework/views storage/logs
# Run Artisan directly because shared hosting disables Composer subprocesses.
"$php_bin" artisan package:discover --no-interaction
"$php_bin" artisan config:clear
PHP_BIN="$php_bin" /bin/bash ./backup-db.sh
"$php_bin" artisan migrate --force --no-interaction
"$php_bin" artisan migrate:status --no-interaction
