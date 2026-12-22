#!/bin/sh

set -eu

cd /var/www/html

if [ ! -e public/storage ]; then
    ln -s /var/www/html/storage/app/public public/storage
fi

case "${1:-}" in
    php-fpm)
        php artisan migrate --force
        php artisan optimize
        if [ "$(id -u)" = "0" ]; then
            mkdir -p /var/backups/laudi/local /var/backups/laudi/offsite
            chown -R www-data:www-data storage bootstrap/cache /var/backups/laudi
        fi
        ;;
    php)
        if [ "${2:-}" = "artisan" ] && { [ "${3:-}" = "queue:work" ] || [ "${3:-}" = "schedule:work" ]; }; then
            php artisan optimize
        fi
        ;;
esac

exec "$@"
