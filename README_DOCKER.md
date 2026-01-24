# Docker Setup for Products Bulk Insertion App

## 🐳 Quick Start

### Prerequisites
- Docker and Docker Compose installed on your system
- Git

### 🚀 Running the Application

1. **Clone and navigate to the project:**
   ```bash
   git clone <your-repo-url>
   cd products-bulk-insertion-app
   ```

2. **Run the startup script:**
   ```bash
   ./docker-start.sh
   ```

   This script will:
   - Create `.env` file from `.env.docker`
   - Generate application key
   - Build Docker containers
   - Start all services
   - Run database migrations
   - Cache configuration
   - Create storage link

3. **Access the application:**
   - 🌐 **Application**: http://localhost:8000
   - 🗄️ **phpMyAdmin**: http://localhost:8080
   - 📊 **Redis**: localhost:6379
   - 🗄️ **MySQL**: localhost:3306

## 📋 Available Services

| Service | Container Name | Port | Description |
|---------|----------------|------|-------------|
| App | `products_app` | - | PHP 8.3 FPM |
| Nginx | `products_nginx` | 8000 | Web Server |
| MySQL | `products_mysql` | 3306 | Database |
| Redis | `products_redis` | 6379 | Cache/Queue |
| phpMyAdmin | `products_phpmyadmin` | 8080 | DB Management |

## 🛠️ Useful Commands

### View logs
```bash
# View all logs
docker-compose logs -f

# View specific service logs
docker-compose logs -f app
docker-compose logs -f nginx
docker-compose logs -f mysql
```

### Stop the application
```bash
docker-compose down
```

### Restart services
```bash
docker-compose restart
```

### Rebuild containers
```bash
docker-compose build --no-cache
docker-compose up -d
```

### Access application container
```bash
docker-compose exec app bash
```

### Run artisan commands
```bash
# Run migrations
docker-compose exec app php artisan migrate

# Create a new user
docker-compose exec app php artisan tinker
# Then in tinker: User::factory()->create(['email' => 'test@example.com', 'password' => bcrypt('password')])

# Run tests
docker-compose exec app php artisan test

# Clear cache
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan config:clear
```

### Database operations
```bash
# Fresh migration with seeding
docker-compose exec app php artisan migrate:fresh --seed

# View database status
docker-compose exec app php artisan migrate:status
```

## 📁 File Structure

```
├── Dockerfile              # PHP application container
├── docker-compose.yml      # Docker services configuration
├── nginx.conf             # Nginx configuration
├── .dockerignore          # Files to ignore in Docker build
├── .env.docker            # Docker environment variables
├── docker-start.sh        # Startup script
└── README_DOCKER.md       # This file
```

## 🔧 Configuration

### Environment Variables
Key environment variables in `.env.docker`:

```bash
# Database
DB_HOST=mysql
DB_DATABASE=products_bulk_insertion
DB_USERNAME=products_user
DB_PASSWORD=secret

# Cache/Session
CACHE_DRIVER=redis
SESSION_DRIVER=redis
REDIS_HOST=redis

# Application
APP_URL=http://localhost:8000
```

### Database Access
- **Host**: localhost
- **Port**: 3306
- **Database**: products_bulk_insertion
- **Username**: products_user
- **Password**: secret

## 🐛 Troubleshooting

### Port conflicts
If ports are already in use, modify them in `docker-compose.yml`:
```yaml
ports:
  - "8081:80"  # Change 8000 to 8081
```

### Permission issues
If you encounter permission errors, run:
```bash
sudo chown -R $USER:$USER storage bootstrap/cache
sudo chmod -R 755 storage bootstrap/cache
```

### Container not starting
Check logs and rebuild:
```bash
docker-compose logs app
docker-compose down
docker-compose build --no-cache
docker-compose up -d
```

### Database connection issues
Ensure MySQL is ready:
```bash
docker-compose logs mysql
# Wait for "MySQL init process done"
```

## 📝 Development Notes

- The application runs in `local` environment with debug enabled
- File uploads are configured for 10MB max size (for CSV imports)
- Rate limiting is disabled for development
- All Laravel caches are automatically configured on startup

## 🔄 Production Deployment

For production deployment:

1. Update `APP_ENV=production` in `.env`
2. Set `APP_DEBUG=false`
3. Configure proper mail settings
4. Set up SSL certificates
5. Configure proper rate limiting
6. Use environment-specific secrets instead of default passwords

## 📞 Support

If you encounter any issues:

1. Check the logs: `docker-compose logs -f`
2. Verify all services are running: `docker-compose ps`
3. Ensure Docker and Docker Compose are up to date
4. Check port availability on your system
