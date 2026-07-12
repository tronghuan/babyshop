#!/bin/bash
set -e

# Copy .env if not exists
if [ ! -f /var/www/html/.env ]; then
    cp /var/www/html/.env.example /var/www/html/.env
fi

# Generate app key only if it is truly empty
if grep -q "^APP_KEY=$" /var/www/html/.env; then
    php artisan key:generate --force
fi

# Ensure SQLite database file exists with correct permissions
# SQLite needs write access on both the FILE and the DIRECTORY (for WAL/journal files)
if grep -q "^DB_CONNECTION=sqlite" /var/www/html/.env; then
    mkdir -p /var/www/html/database
    touch /var/www/html/database/database.sqlite
    chown -R www-data:www-data /var/www/html/database
    chmod 775 /var/www/html/database
    chmod 664 /var/www/html/database/database.sqlite
fi

# Run migrations
# Set DB_FRESH_SEED=true in Dokploy env vars to reset + seed (first deploy / reset data)
# Remove DB_FRESH_SEED after first run to avoid wiping data on every restart
if [ "${DB_FRESH_SEED:-false}" = "true" ]; then
    echo "[entrypoint] DB_FRESH_SEED=true → running migrate:fresh --seed"
    php artisan migrate:fresh --seed --force
else
    php artisan migrate --force
fi

# Cache config/routes/views in production for performance
if grep -q "^APP_ENV=production" /var/www/html/.env; then
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

exec "$@"
