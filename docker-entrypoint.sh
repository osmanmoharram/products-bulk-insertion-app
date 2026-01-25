#!/bin/bash
set -e

# Fix permissions for storage and cache directories
chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
chmod -R 775 /var/www/storage /var/www/bootstrap/cache

# Ensure all required directories exist
mkdir -p /var/www/storage/framework/{views,sessions,cache}
mkdir -p /var/www/storage/logs

# Execute the main command
exec "$@"
