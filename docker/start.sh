#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Bind Apache to Render's assigned PORT (default 10000)
PORT="${PORT:-10000}"
sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Bridge DATABASE_URL -> DB_URL if only DATABASE_URL is provided
if [ -z "${DB_URL:-}" ] && [ -n "${DATABASE_URL:-}" ]; then
    export DB_URL="${DATABASE_URL}"
fi

# Populate APP_URL from Render's external URL when not explicitly configured
if [ -z "${APP_URL:-}" ] && [ -n "${RENDER_EXTERNAL_URL:-}" ]; then
    export APP_URL="${RENDER_EXTERNAL_URL}"
fi

# Ensure APP_KEY is a valid 32-byte Laravel cipher key
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
elif [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
fi

# Ensure writable storage and cache directories
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# Recreate storage symlink cleanly for container filesystem
rm -rf public/storage
php artisan storage:link --no-interaction || true

# Run migrations with brief retry in case managed Postgres is still warming up
max_attempts=5
attempt=1
until php artisan migrate --force --no-interaction; do
    if [ "${attempt}" -ge "${max_attempts}" ]; then
        echo "Database migration failed after ${max_attempts} attempts."
        exit 1
    fi
    echo "Waiting for database (attempt ${attempt}/${max_attempts})..."
    attempt=$((attempt + 1))
    sleep 3
done

# Optional idempotent initial seed
if [ "${RUN_SEED:-true}" = "true" ]; then
    php artisan db:seed --force --no-interaction
fi

# Warm production caches using runtime environment variables
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

# Run Laravel scheduler loop for expired/unpaid/no-show booking cleanup
if [ "${RUN_SCHEDULER:-true}" = "true" ]; then
    (
        while true; do
            php artisan schedule:run --no-interaction >/dev/null 2>&1 || true
            sleep 60
        done
    ) &
fi

exec apache2-foreground
