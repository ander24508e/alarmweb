#!/bin/sh
set -eu

cd /var/www/html

# The queue worker also uses this image. Only the PHP-FPM service prepares the
# database, so migrations and seeders run once per application start.
if [ "${1:-}" = "php-fpm" ]; then
    : "${APP_KEY:?Set APP_KEY in the deployment environment}"
    : "${ADMIN_INITIAL_PASSWORD:?Set a unique ADMIN_INITIAL_PASSWORD before deployment}"

    mkdir -p storage/framework/cache/data storage/framework/sessions \
        storage/framework/views storage/logs storage/app/private \
        storage/app/public bootstrap/cache

    php artisan config:clear --no-interaction
    php artisan migrate --force --no-interaction
    php artisan db:seed --class=SiteSettingsSeeder --force --no-interaction
    php artisan db:seed --class=AdminUserSeeder --force --no-interaction
    php artisan optimize --no-interaction

    chown -R www-data:www-data storage bootstrap/cache
fi

exec "$@"
