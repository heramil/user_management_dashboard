#!/bin/sh

set -e

echo "Starting application initialization..."

# Wait for database to be ready
if [ ! -z "$DB_HOST" ]; then
    echo "Waiting for database connection..."
    until nc -z -v -w30 $DB_HOST ${DB_PORT:-5432}
    do
        echo "Waiting for database connection at $DB_HOST:${DB_PORT:-5432}..."
        sleep 2
    done
    echo "Database is ready!"
fi

# Ensure storage directories exist with correct permissions
echo "Setting up storage directories..."
mkdir -p /var/www/html/storage/framework/cache/data
mkdir -p /var/www/html/storage/framework/sessions
mkdir -p /var/www/html/storage/framework/views
mkdir -p /var/www/html/storage/logs
mkdir -p /var/www/html/bootstrap/cache

# Set permissions
chown -R www-data:www-data /var/www/html/storage
chown -R www-data:www-data /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage
chmod -R 775 /var/www/html/bootstrap/cache

# Generate app key if not set
if [ -z "$APP_KEY" ] || [ "$APP_KEY" = "base64:dGVzdGtleWZvcmRvY2tlcmNvbXBvc2U=" ]; then
    echo "Generating application key..."
    php artisan key:generate --force
fi

# Clear and cache config
echo "Optimizing application..."
php artisan config:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations
echo "Running database migrations..."
php artisan migrate --force --no-interaction

# Seed database if needed (optional - comment out if not needed)
# php artisan db:seed --force --no-interaction

echo "Application initialization complete!"

# Create log directory for supervisor
mkdir -p /var/log/supervisor

# Start supervisor
echo "Starting services..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
