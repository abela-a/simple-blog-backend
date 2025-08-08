#!/bin/sh

# Ensure required directories exist and have correct permissions
echo "Setting up Laravel directories..."
mkdir -p /var/www/html/bootstrap/cache
mkdir -p /var/www/html/storage/logs
mkdir -p /var/www/html/storage/framework/cache
mkdir -p /var/www/html/storage/framework/sessions
mkdir -p /var/www/html/storage/framework/views

# Set proper ownership and permissions
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 755 /var/www/html/storage /var/www/html/bootstrap/cache

# Install/update composer dependencies if composer.json has changed
if [ -f /var/www/html/composer.json ]; then
    echo "Installing/updating composer dependencies..."
    composer install --optimize-autoloader
fi

# Wait for database to be ready
echo "Waiting for database connection..."
timeout=60
counter=0
while ! php artisan migrate:status > /dev/null 2>&1; do
    if [ $counter -ge $timeout ]; then
        echo "Database connection timeout after ${timeout} seconds"
        break
    fi
    echo "Database not ready, waiting... ($counter/$timeout)"
    sleep 2
    counter=$((counter + 1))
done

# Run migrations if database is available
if php artisan migrate:status > /dev/null 2>&1; then
    echo "Running database migrations..."
    php artisan migrate --force
else
    echo "Skipping migrations - database not available"
fi

# Link storage directory
echo "Linking storage directory..."
if [ ! -L /var/www/html/public/storage ]; then
    php artisan storage:link
else
    echo "Storage link already exists, skipping..."
fi

# Clear Laravel caches for development
echo "Clearing Laravel caches..."
php artisan optimize:clear

echo "Starting PHP-FPM..."
exec "$@"
