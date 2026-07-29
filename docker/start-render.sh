#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

if [[ ! -f .env ]]; then
  cp .env.example .env
fi

if [[ -z "${APP_KEY:-}" ]]; then
  php artisan key:generate --force --no-interaction || true
fi

php artisan optimize:clear || true

if [[ -n "${DATABASE_URL:-}" || -n "${DB_DATABASE:-}" ]]; then
  php artisan migrate --force --no-interaction
fi

apache2-foreground
