#!/usr/bin/env bash
set -e

DB_FILE="/var/www/database/database.sqlite"
IS_NEW_DB=false

if [ -f "/var/www/artisan" ] && [ -d "/var/www/vendor" ]; then
    if [ ! -f "$DB_FILE" ]; then
        mkdir -p "$(dirname "$DB_FILE")"
        touch "$DB_FILE"
        IS_NEW_DB=true
    fi

    chown www-data:www-data /var/www/database "$DB_FILE" || true
    chmod 775 /var/www/database || true
    chmod 664 "$DB_FILE" || true
    chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache || true
    chmod -R 775 /var/www/storage /var/www/bootstrap/cache || true

    php /var/www/artisan migrate --force

    if [ "$IS_NEW_DB" = true ]; then
        php /var/www/artisan db:seed --class=CatalogSeeder --force
    fi
fi

exec "$@"
