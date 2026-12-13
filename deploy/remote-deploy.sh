#!/usr/bin/env bash
#
# Dijalankan di VPS setelah repo berada di commit target.
# Bisa juga dijalankan manual:
#   sudo bash deploy/remote-deploy.sh

set -euo pipefail

REPO="/root/project/shortnurl"
EXPECTED_SHA="${1:-}"
LOG="$REPO/storage/logs/deploy.log"

cd "$REPO"
mkdir -p "$REPO/storage/logs"

log() {
    printf '[%s] %s\n' "$(date -Is)" "$*" | tee -a "$LOG"
}

log "deploy started${EXPECTED_SHA:+ for $EXPECTED_SHA} (HEAD $(git rev-parse --short HEAD))"

# 1. Validasi sintaks PHP dan shell sebelum menyentuh dependency/runtime.
mapfile -d '' PHP_FILES < <(find app config public tests -name '*.php' -print0)
for file in "${PHP_FILES[@]}"; do
    php -l "$file" > /dev/null
done
for script in deploy/*.sh; do
    bash -n "$script"
done
log "lint OK"

# 2. Dependency produksi saja (PHPUnit dan dev tools tidak ikut terpasang).
export COMPOSER_ALLOW_SUPERUSER=1
composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --no-progress \
    --optimize-autoloader
log "composer install OK"

# 3. Terapkan schema (idempoten: CREATE TABLE IF NOT EXISTS).
eval "$(php -r '
require "vendor/autoload.php";
$config = require "config/app.php";
$db = $config["database"];
printf(
    "DB_HOST=%s\nDB_PORT=%s\nDB_NAME=%s\nDB_USER=%s\nDB_PASS=%s\n",
    escapeshellarg($db["host"]),
    escapeshellarg((string) $db["port"]),
    escapeshellarg($db["database"]),
    escapeshellarg($db["username"]),
    escapeshellarg($db["password"]),
);
')"

MYSQL_PWD="$DB_PASS" mysql \
    --protocol=TCP \
    -h "$DB_HOST" \
    -P "$DB_PORT" \
    -u "$DB_USER" \
    "$DB_NAME" < database/schema.sql
log "schema OK"

# 4. Pastikan aplikasi benar-benar bisa terhubung ke database.
php -r '
require "vendor/autoload.php";
$config = require "config/app.php";
App\Database::connect($config["database"])->query("SELECT 1");
'
log "database connection OK"

# 5. Bersihkan opcache dengan reload PHP-FPM.
systemctl reload php8.5-fpm
log "php8.5-fpm reloaded"

# 6. Smoke test halaman status; "GAGAL" hanya muncul jika ada check yang gagal.
BODY="$(curl -fsS --max-time 10 http://127.0.0.1/)"
if grep -q "GAGAL" <<< "$BODY"; then
    log "health check FAILED"
    exit 1
fi
log "health check OK"

log "deploy finished (HEAD $(git rev-parse HEAD))"
