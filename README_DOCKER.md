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
   - 🗄️ **MySQL**: localhost:3307

### ⚠️ **Important - If You Get 404 Error:**

Due to Docker timing issues, you might see a **404 error** when first visiting the application. This happens because Nginx starts before PHP-FPM is fully ready.

**Solution:** Run this command:
```bash
docker-compose restart
```

Wait 10-15 seconds after the restart, then refresh your browser. The application should load correctly. This is a common Docker timing issue and the restart ensures all services start in the proper order.

## 📋 Available Services

| Service | Container Name | Port | Description |
|---------|----------------|------|-------------|
| App | `products_app` | - | PHP 8.3 FPM |
| Nginx | `products_nginx` | 8000 | Web Server |
| MySQL | `products_mysql` | 3307 | Database |
| phpMyAdmin | `products_phpmyadmin` | 8080 | DB Management |

> **Note**: Redis service has been removed. The application uses `sync` queue driver and file-based caching/sessions. Redis is commented out in `docker-compose.yml` if needed.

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
DB_PORT=3306

# Queue (sync processes jobs immediately, no worker needed)
QUEUE_CONNECTION=sync

# Cache/Session (file-based, no Redis required)
CACHE_STORE=file
SESSION_DRIVER=file

# Application
APP_URL=http://localhost:8000
```

### Database Access
- **Host**: localhost (or `mysql` from within Docker network)
- **Port**: 3307 (host) → 3306 (container)
- **Database**: products_bulk_insertion
- **Username**: products_user
- **Password**: secret
- **Root Password**: root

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
- Queue jobs run synchronously (no queue worker needed)
- Cache and sessions use file-based storage (no Redis required)

## 🔄 Production Deployment

For production deployment:

1. Update `APP_ENV=production` in `.env`
2. Set `APP_DEBUG=false`
3. Configure proper mail settings
4. Set up SSL certificates
5. Configure proper rate limiting
6. Use environment-specific secrets instead of default passwords
7. (Optional) Switch to Redis/database queue driver if needed for background processing
8. (Optional) Switch to Redis for caching if needed for better performance

## 📞 Support

If you encounter any issues:

1. Check the logs: `docker-compose logs -f`
2. Verify all services are running: `docker-compose ps`
3. Ensure Docker and Docker Compose are up to date
4. Check port availability on your system
