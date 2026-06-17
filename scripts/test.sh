#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "$0")/.."

composer install --no-interaction
php artisan config:clear --ansi
php artisan test "$@"
