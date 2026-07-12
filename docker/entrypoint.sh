#!/bin/bash
set -e

# Copy .env if not exists
if [ ! -f /var/www/html/.env ]; then
    cp /var/www/html/.env.example /var/www/html/.env
fi

# Generate app key if not set
if grep -q "APP_KEY=$" /var/www/html/.env || grep -q "APP_KEY=base64:" /var/www/html/.env; then
    php artisan key:generate --force
fi

# Ensure SQLite database exists
if grep -q "DB_CONNECTION=sqlite" /var/www/html/.env; then
    mkdir -p /var/www/html/database
    touch /var/www/html/database/database.sqlite
    chown www-data:www-data /var/www/html/database/database.sqlite
fi

# Run composer post-install scripts
composer run-script post-autoload-dump --working-dir=/var/www/html 2>/dev/null || true

# Run migrations
php artisan migrate --force

# Clear and cache config for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

exec "$@"
