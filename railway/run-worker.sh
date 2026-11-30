#!/bin/sh
set -eu

exec php artisan queue:work --sleep=3 --tries=1 --timeout=130
