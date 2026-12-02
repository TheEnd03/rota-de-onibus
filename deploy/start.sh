#!/bin/sh
set -eu
: "${APP_KEY:?Configure APP_KEY no Worker}"
: "${DB_URL:?Configure DB_URL no Worker}"
: "${ROTA_CENTRAL_PASSWORD:?Configure ROTA_CENTRAL_PASSWORD no Worker}"
php artisan migrate --force
php artisan db:seed --class=CloudflareSeeder --force
exec apache2-foreground
