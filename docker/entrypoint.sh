#!/bin/bash
set -e

echo "Starting Laravel application..."

# Create log directories
mkdir -p /var/log/php /var/log/php-fpm /var/log/supervisor

# Wait for database to be ready
echo "Waiting for database connection..."
php artisan wait-for-db || echo "Database wait skipped"

# Run database migrations
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    echo "Running database migrations..."
    php artisan migrate --force --no-interaction || echo "Migrations failed or not needed"
fi

# Clear and cache config
echo "Optimizing application..."
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Create storage link if it doesn't exist
if [ ! -L /var/www/html/public/storage ]; then
    echo "Creating storage link..."
    php artisan storage:link || echo "Storage link already exists"
fi

# Fix permissions
echo "Setting permissions..."
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

echo "Application ready!"

# Execute the main command
exec "$@"
