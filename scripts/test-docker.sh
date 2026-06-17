#!/usr/bin/env sh
set -eu

cd /var/www/html

composer install --no-interaction
php artisan config:clear --ansi
php artisan test "$@"
