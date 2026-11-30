#!/bin/sh
set -eu

# Run as Railway's pre-deploy command after the database variables are available.
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan event:cache
php artisan route:cache
php artisan view:cache
