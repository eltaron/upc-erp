#!/usr/bin/env bash
# UPC Platform — one-command local setup (SQLite, no DB server needed).
# Usage:  ./setup.sh          install + migrate + seed
#         ./setup.sh --serve  …and start the dev server on :8010
set -euo pipefail
cd "$(dirname "$0")"

command -v php >/dev/null || { echo "[setup] PHP 8.2+ is required."; exit 1; }
php -r "exit(version_compare(PHP_VERSION, '8.2.0', '>=') ? 0 : 1);" \
  || { echo "[setup] PHP 8.2+ is required (found $(php -r 'echo PHP_VERSION;'))."; exit 1; }
command -v composer >/dev/null || { echo "[setup] Composer 2 is required: https://getcomposer.org"; exit 1; }
php -m | grep -qi pdo_sqlite || echo "[setup] Warning: pdo_sqlite extension not found — install php-sqlite3 or switch .env to MySQL."

[ -f .env ] || cp .env.example .env
composer install --no-interaction
grep -q '^APP_KEY=base64:' .env || php artisan key:generate
[ -f database/database.sqlite ] || touch database/database.sqlite
php artisan migrate --seed --force
php artisan storage:link || true
php artisan optimize:clear

echo
echo "[setup] Done. Website: http://127.0.0.1:8010   ERP: http://127.0.0.1:8010/erp   Portal: http://127.0.0.1:8010/portal"
if [ "${1:-}" = "--serve" ]; then
  exec php artisan serve --host=127.0.0.1 --port=8010
else
  echo "[setup] Start it with: php artisan serve --port=8010"
fi
