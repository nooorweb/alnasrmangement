#!/bin/bash
set -euo pipefail
cd -- "$(dirname -- "${BASH_SOURCE[0]}")"
umask 077

php_bin=${PHP_BIN:-/opt/cpanel/ea-php84/root/usr/bin/php}
if [[ ! -x "$php_bin" ]]; then
    php_bin="$(command -v php || true)"
fi
if [[ -z "$php_bin" || ! -x "$php_bin" ]]; then
    echo 'PHP executable is unavailable; database backup was not created.' >&2
    exit 1
fi
if [[ ! -f .env || ! -f vendor/autoload.php ]]; then
    echo 'Backend .env or Composer dependencies are missing; database backup was not created.' >&2
    exit 1
fi

backup_dir="$HOME/db_backups"
mkdir -p -- "$backup_dir"
chmod 700 -- "$backup_dir"
defaults_file="$(mktemp "$HOME/.alnasr-db-backup.XXXXXX")"
backup_file="$backup_dir/alnasr-$(date -u +%Y%m%d-%H%M%S)-$$.sql.gz"
trap 'rm -f -- "$defaults_file"' EXIT

database="$("$php_bin" -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$config = config("database.connections.".config("database.default"));
if (($config["driver"] ?? null) !== "mysql" || empty($config["database"])) {
    fwrite(STDERR, "The configured database connection is not MySQL.\n");
    exit(1);
}
$escape = static fn ($value) => "\"".strtr((string) $value, ["\\" => "\\\\", "\"" => "\\\"", "\n" => "\\n", "\r" => "\\r"])."\"";
$options = ["host" => $config["host"] ?? "localhost", "port" => $config["port"] ?? 3306, "user" => $config["username"] ?? "", "password" => $config["password"] ?? ""];
if (!empty($config["unix_socket"])) $options["socket"] = $config["unix_socket"];
$contents = "[client]\n";
foreach ($options as $key => $value) $contents .= $key."=".$escape($value)."\n";
if (file_put_contents($argv[1], $contents, LOCK_EX) === false) {
    fwrite(STDERR, "Could not write temporary MySQL client configuration.\n");
    exit(1);
}
echo $config["database"];
' "$defaults_file")"

if ! mysqldump --defaults-extra-file="$defaults_file" --single-transaction --quick --skip-lock-tables "$database" | gzip -c > "$backup_file"; then
    rm -f -- "$backup_file"
    echo 'mysqldump or gzip failed; aborting deployment.' >&2
    exit 1
fi

mapfile -t old_backups < <(find "$backup_dir" -maxdepth 1 -type f -name 'alnasr-*.sql.gz' -printf '%T@ %p\n' | sort -nr | awk 'NR > 14 {sub(/^[^ ]+ /, ""); print}')
for old_backup in "${old_backups[@]}"; do
    rm -f -- "$old_backup"
done
