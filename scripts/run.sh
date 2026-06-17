#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate --no-interaction
fi

composer install --no-interaction
php artisan migrate --force
php artisan db:seed --force

echo "API: http://localhost:8000/api/v1"
php artisan serve --host=0.0.0.0 --port=8000
