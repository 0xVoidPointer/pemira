#!/usr/bin/env sh
set -e

cd /app

# Ensure runtime dirs exist + writable
mkdir -p \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

# Clear stale caches (in case image was cached w/ different env)
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Build runtime caches against current env vars (from compose env_file)
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache || true

# Storage symlink (idempotent)
php artisan storage:link || true

exec "$@"
