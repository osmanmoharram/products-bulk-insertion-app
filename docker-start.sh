#!/bin/bash

set -e  # Exit on error

echo "🐳 Starting Products Bulk Insertion App with Docker..."

# Check if .env file exists, if not copy from .env.docker
if [ ! -f .env ]; then
    if [ -f .env.docker ]; then
        echo "📝 Creating .env file from .env.docker..."
        cp .env.docker .env
    else
        echo "⚠️  Warning: .env.docker not found. Please create .env file manually."
    fi
fi

# Build and start containers
echo "🏗️  Building Docker containers..."
DOCKER_BUILDKIT=0 docker-compose build

echo "🚀 Starting containers..."
docker-compose up -d

# Wait for MySQL to be ready
echo "⏳ Waiting for MySQL to be ready..."
max_attempts=30
attempt=0
while [ $attempt -lt $max_attempts ]; do
    if docker-compose exec -T mysql mysqladmin ping -h localhost --silent 2>/dev/null; then
        echo "✅ MySQL is ready!"
        break
    fi
    attempt=$((attempt + 1))
    echo "   Waiting... ($attempt/$max_attempts)"
    sleep 2
done

if [ $attempt -eq $max_attempts ]; then
    echo "⚠️  Warning: MySQL may not be fully ready. Continuing anyway..."
fi

# Install Composer dependencies inside container
echo "📦 Installing Composer dependencies..."
docker-compose exec -T app composer install --no-dev --optimize-autoloader || {
    echo "⚠️  Composer install failed, trying without --no-dev..."
    docker-compose exec -T app composer install --optimize-autoloader
}

# Fix permissions
echo "🔧 Setting up permissions..."
docker-compose exec -T app sh -c "chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache && chmod -R 775 /var/www/storage /var/www/bootstrap/cache"
docker-compose exec -T app sh -c "mkdir -p /var/www/storage/framework/{views,sessions,cache} /var/www/storage/logs"

# Generate APP_KEY if not exists
echo "🔑 Generating application key..."
docker-compose exec -T app php artisan key:generate --force || echo "⚠️  APP_KEY may already be set"

# Run migrations
echo "🗄️  Running database migrations..."
docker-compose exec -T app php artisan migrate --force

# Cache configuration
echo "💾 Caching configuration..."
docker-compose exec -T app php artisan config:cache
docker-compose exec -T app php artisan route:cache

# Storage link
echo "🔗 Creating storage link..."
docker-compose exec -T app php artisan storage:link || echo "⚠️  Storage link may already exist"

echo ""
echo "✅ Application is ready!"
echo ""
echo "🌐 Application URL: http://localhost:8000"
echo "🗄️  phpMyAdmin: http://localhost:8080"
echo "🗄️  MySQL: localhost:3307"
echo ""
echo "📝 To view logs: docker-compose logs -f"
echo "🛑 To stop: docker-compose down"
echo "🔄 To restart: docker-compose restart"
echo "🧪 To run tests: docker-compose exec app php artisan test"
echo ""
