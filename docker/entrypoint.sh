#!/bin/sh
set -e

PORT="${PORT:-8080}"

# Update Apache listening port to match Railway's $PORT
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure storage symlink and writable permissions
php artisan storage:link --force >/dev/null 2>&1 || true
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Cache configuration, routes, and views for performance
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations automatically
php artisan migrate --force

# Optionally run database seeder once (set RUN_SEEDER=true in Railway variables)
if [ "${RUN_SEEDER}" = "true" ]; then
    php artisan db:seed --force
fi

exec apache2-foreground
