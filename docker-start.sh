#!/bin/bash

echo "🐳 Starting Products Bulk Insertion App with Docker..."

# Check if .env file exists, if not copy from .env.docker
if [ ! -f .env ]; then
    echo "📝 Creating .env file from .env.docker..."
    cp .env.docker .env
fi

# Generate APP_KEY if not exists
if ! grep -q "APP_KEY=" .env || grep -q "APP_KEY=$" .env; then
    echo "🔑 Generating APP_KEY..."
    php artisan key:generate
fi

# Build and start containers
echo "🏗️  Building Docker containers..."
docker-compose build

echo "🚀 Starting containers..."
docker-compose up -d

# Wait for MySQL to be ready
echo "⏳ Waiting for MySQL to be ready..."
sleep 10

# Run migrations
echo "🗄️  Running database migrations..."
docker-compose exec app php artisan migrate --force

# Cache configuration
echo "💾 Caching configuration..."
docker-compose exec app php artisan config:cache
docker-compose exec app php artisan route:cache

# Storage link
echo "🔗 Creating storage link..."
docker-compose exec app php artisan storage:link

echo ""
echo "✅ Application is ready!"
echo ""
echo "🌐 Application URL: http://localhost:8000"
echo "🗄️  phpMyAdmin: http://localhost:8080"
echo "📊 Redis: localhost:6379"
echo "🗄️  MySQL: localhost:3306"
echo ""
echo "📝 To view logs: docker-compose logs -f"
echo "🛑 To stop: docker-compose down"
echo "🔄 To restart: docker-compose restart"
echo ""
