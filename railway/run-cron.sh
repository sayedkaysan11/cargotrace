#!/bin/sh
set -eu

while true; do
    php artisan schedule:run --no-interaction
    sleep 60
done
