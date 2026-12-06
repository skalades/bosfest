#!/usr/bin/env bash
set -euo pipefail

PHP_BIN="${PHP_BIN:-php}"

echo "==> Deploying BOSFEST Sport Management..."

if [ -d ".git" ]; then
    git pull --ff-only
fi

if [[ "${1:-}" != "--first-install" ]]; then
    $PHP_BIN artisan down --retry=60 || true
    trap '$PHP_BIN artisan up || true' EXIT
fi

composer install --no-dev --optimize-autoloader --no-interaction

if command -v npm >/dev/null 2>&1; then
    npm ci
    npm run build
fi

if [[ "${1:-}" == "--first-install" ]]; then
    if ! grep -qE '^APP_KEY=base64:' .env 2>/dev/null; then
        $PHP_BIN artisan key:generate --force
    fi
    $PHP_BIN artisan storage:link || true
    $PHP_BIN artisan migrate --force
    $PHP_BIN artisan db:seed --force
else
    $PHP_BIN artisan storage:link || true
    $PHP_BIN artisan migrate --force
fi

$PHP_BIN artisan optimize:clear
$PHP_BIN artisan config:cache
$PHP_BIN artisan route:cache
$PHP_BIN artisan view:cache
$PHP_BIN artisan queue:restart || true

if [[ "${1:-}" != "--first-install" ]]; then
    $PHP_BIN artisan up || true
    trap - EXIT
fi

echo "==> Deployment complete!"
