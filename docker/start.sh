#!/bin/sh
set -e

[ -f /var/www/html/.env ] || cp /var/www/html/.env.example /var/www/html/.env

PORT="${PORT:-10000}"
sed -i -E "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i -E "s/:[0-9]+>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Never run route:cache because routes/web.php defines closure routes.
if [ "${APP_ENV}" = "production" ]; then
    php artisan config:cache
    php artisan view:cache
else
    php artisan config:clear
fi

php artisan migrate --force

if [ "${SEED_ON_BOOT}" = "true" ]; then
    php artisan db:seed --force
fi

exec apache2-foreground
