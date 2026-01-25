# Products Bulk Insertion App

A Laravel-based web application for bulk product management with CSV import/export functionality, advanced search capabilities, and multilingual support.

## 🚀 Quick Start with Docker (Recommended for Contributors)

### Prerequisites
- Docker and Docker Compose installed
- Git

### 🐳 One-Command Setup

1. **Clone the Repository:**
```bash
git clone https://github.com/osmanmoharram/products-bulk-insertion-app.git
cd products-bulk-insertion-app
```

2. **Run the Setup Script:**
```bash
./docker-start.sh
```

🎉 **That's it!** The application will be available at:
- 🌐 **Application**: http://localhost:8000
- 🗄️ **phpMyAdmin**: http://localhost:8080

The setup script automatically:
- ✅ Creates `.env` file from template
- ✅ Generates Laravel application key
- ✅ Builds Docker containers
- ✅ Starts all services (Nginx, PHP, MySQL)
- ✅ Installs Composer dependencies
- ✅ Sets up proper file permissions
- ✅ Runs database migrations
- ✅ Caches configuration for optimal performance

### ⚠️ **Important Note - If You Get 404 Error:**

Due to Docker timing issues, you might see a **404 error** when first visiting the application. This happens because Nginx starts before PHP-FPM is fully ready.

**Solution:** Run this command:
```bash
docker-compose restart
```

Wait 10-15 seconds after the restart, then refresh your browser. The application should load correctly. This is a common Docker timing issue and the restart ensures all services start in the proper order.

---

## 📋 Alternative: Manual Setup

If you prefer not to use Docker, you can set up the application manually:

### 1. Install Dependencies

```bash
composer install
```

### 2. Environment Configuration

Copy the environment file and configure your database:

```bash
cp .env.example .env
```

Update the following variables in your `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=products_bulk_insertion
DB_USERNAME=your_username
DB_PASSWORD=your_password

# Queue configuration (sync runs jobs immediately, no queue worker needed)
QUEUE_CONNECTION=sync

# Cache and Session (using file-based storage)
CACHE_STORE=file
SESSION_DRIVER=file

# Application URL
APP_URL=http://localhost:8000
```

### 3. Generate Application Key

```bash
php artisan key:generate
```

### 4. Run Database Migrations

```bash
php artisan migrate
```

### 5. Start the Application

```bash
php artisan serve
```

The application will be available at `http://localhost:8000`.

---

## Features

- **Product Management**: Create, read, update, and delete products with translations
- **Bulk Operations**: Import and export products via CSV files
- **Advanced Search**: Filter and sort products using Spatie Laravel Query Builder
- **Multilingual**: Support for Arabic and English languages
- **Authentication**: User registration and login with Laravel Sanctum
- **Activity Logging**: Track all product and user activities
- **API-First**: RESTful API with JSON responses
- **Background Processing**: Queue-based CSV import/export operations

## Requirements

- PHP 8.3 or higher
- Composer
- MySQL or PostgreSQL database
- Docker and Docker Compose (for Docker setup)

## Installation

### 1. Clone the Repository

```bash
git clone https://github.com/osmanmoharram/products-bulk-insertion-app.git
cd products-bulk-insertion-app
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Environment Configuration

Copy the environment file and configure your database:

```bash
cp .env.example .env
```

Update the following variables in your `.env` file:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=products_bulk_insertion
DB_USERNAME=your_username
DB_PASSWORD=your_password

# Queue configuration (sync runs jobs immediately, no queue worker needed)
QUEUE_CONNECTION=sync

# Cache and Session (using file-based storage)
CACHE_STORE=file
SESSION_DRIVER=file

# Application URL
APP_URL=http://localhost:8000
```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Run Database Migrations

```bash
php artisan migrate
```

### 6. Seed the Database (Optional)

```bash
php artisan db:seed
```

## Running the Application

### Development Server

Start the Laravel development server:

```bash
php artisan serve
```

The application will be available at `http://localhost:8000`.

### Queue Processing

The application uses the `sync` queue driver by default, which processes jobs immediately. No queue worker is needed.

For production environments, you may want to switch to a database or Redis queue driver and run a queue worker:

```bash
# Change QUEUE_CONNECTION in .env to 'database' or 'redis'
php artisan queue:work
```

## API Endpoints

### Authentication

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/auth/register` | User registration |
| POST | `/api/v1/auth/login` | User login |
| POST | `/api/v1/auth/logout` | User logout |
| GET | `/api/v1/auth/profile` | Get user profile |

### Products

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/products` | List products with filtering and sorting |
| POST | `/api/v1/products` | Create new product |
| GET | `/api/v1/products/{id}` | Get product details |
| PUT | `/api/v1/products/{id}` | Update product |
| DELETE | `/api/v1/products/{id}` | Delete product |

### Product Import/Export

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/api/v1/products/import` | Import products from CSV |
| GET | `/api/v1/products/export` | Export products to CSV |
| GET | `/api/v1/products/import/template` | Download CSV template |
| GET | `/api/v1/products/import/history` | Get import history |

### Activity Logs

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/v1/activity-logs` | Get activity logs |

## API Usage Examples

### Register a User

```bash
curl -X POST http://localhost:8000/api/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }'
```

### Login

```bash
curl -X POST http://localhost:8000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "john@example.com",
    "password": "password123"
  }'
```

### Create a Product

```bash
curl -X POST http://localhost:8000/api/v1/products \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -d '{
    "weight": 100,
    "weight_unit": "g",
    "translations": [
      {
        "locale": "en",
        "name": "Test Product",
        "description": "Test Description"
      },
      {
        "locale": "ar",
        "name": "منتج اختبار",
        "description": "وصف اختبار"
      }
    ],
    "price": 99.99,
    "tax_rate": 15,
    "currency": "USD"
  }'
```

### Filter Products

```bash
curl -X GET "http://localhost:8000/api/v1/products?filter[sku]=PROD-001&filter[min_price]=50&sort=-price" \
  -H "Authorization: Bearer YOUR_TOKEN"
```

### Export Products

```bash
curl -X GET http://localhost:8000/api/v1/products/export \
  -H "Authorization: Bearer YOUR_TOKEN" \
  -H "Accept-Language: en"
```

## CSV Import Format

The CSV file should include the following columns:

| Column | Required | Description |
|--------|----------|-------------|
| sku | Yes | Product SKU (unique per user) |
| name_en | Yes | Product name in English |
| name_ar | Yes | Product name in Arabic |
| description_en | No | Product description in English |
| description_ar | No | Product description in Arabic |
| price | Yes | Product price |
| tax_rate | No | Tax rate percentage |
| currency | Yes | Currency code (USD, EUR, etc.) |
| weight | No | Product weight |
| weight_unit | No | Weight unit (g, kg, lb, oz) |
| length | No | Product length |
| width | No | Product width |
| height | No | Product height |
| dimensions_unit | No | Dimensions unit (cm, m, in, ft) |
| status | No | Product status (pending, approved, rejected) |

## Testing

Run the test suite:

```bash
# Run all tests
php artisan test

# Run specific test file
php artisan test tests/Feature/ProductControllerTest.php

# Run tests with coverage
php artisan test --coverage
```

## Queue Configuration

The application uses the `sync` queue driver by default, which processes jobs immediately without requiring a queue worker.

For production environments, you can configure a different queue driver in `.env`:

```env
# Sync (default - processes jobs immediately)
QUEUE_CONNECTION=sync

# Database queue (requires jobs table migration)
QUEUE_CONNECTION=database
# Run: php artisan queue:table && php artisan migrate

# Redis queue (requires Redis server)
# QUEUE_CONNECTION=redis
# REDIS_HOST=127.0.0.1
# REDIS_PORT=6379

# For production with database/redis queues, use Supervisor:
# Install supervisor and configure it to run: php artisan queue:work
```

## File Storage

The application uses Laravel's file system for storing:

- **CSV Imports**: `storage/app/private/products/data.csv`
- **CSV Exports**: `storage/app/public/products/exports/{user_id}/`
- **Templates**: `storage/app/public/products/template.csv`

Ensure the storage directory is writable:

```bash
php artisan storage:link
chmod -R 775 storage
```

## Localization

The application supports:

- **Arabic (ar)**: Default language
- **English (en)**: Secondary language

Language files are located in:
- `resources/lang/ar/`
- `resources/lang/en/`

## Security Features

- **API Authentication**: Laravel Sanctum for token-based authentication
- **Input Validation**: Comprehensive validation rules for all endpoints
- **Rate Limiting**: Configurable rate limits for API endpoints
- **CSRF Protection**: Enabled for web routes
- **SQL Injection Prevention**: Using Laravel's query builder and Eloquent

## Monitoring and Logging

- **Activity Logging**: All user and product actions are logged
- **Error Logging**: Laravel's built-in error handling
- **Queue Monitoring**: Track failed jobs and queue performance

## Performance Optimization

- **Database Indexing**: Proper indexes on frequently queried columns
- **Query Optimization**: Efficient queries with proper relationships
- **Caching**: File-based caching for frequently accessed data (can be switched to Redis for production)
- **Chunked Processing**: Large datasets processed in chunks to prevent memory issues

## Contributing

We welcome contributions! Here's how to get started:

### 🚀 Quick Contributor Setup

1. **Fork and Clone:**
```bash
git clone https://github.com/YOUR_USERNAME/products-bulk-insertion-app.git
cd products-bulk-insertion-app
```

2. **Start Development Environment:**
```bash
./docker-start.sh
```

3. **Run Tests:**
```bash
docker-compose exec app php artisan test
```

### 🔄 Development Workflow

1. **Create Feature Branch:**
```bash
git checkout -b feature/your-feature-name
```

2. **Make Your Changes**
   - Code your feature
   - Add tests if applicable
   - Ensure all tests pass: `docker-compose exec app php artisan test`

3. **Test Your Changes:**
```bash
# Run specific tests
docker-compose exec app php artisan test --filter YourTestName

# Check code style
docker-compose exec app php artisan code:check --paths=app/

# Clear cache if needed
docker-compose exec app php artisan cache:clear
```

4. **Commit and Push:**
```bash
git add .
git commit -m "feat: add your feature description"
git push origin feature/your-feature-name
```

5. **Create Pull Request**
   - Provide clear description of changes
   - Include screenshots if applicable
   - Ensure all tests pass

### 🧪 Testing Requirements

- All existing tests must pass
- New features should include tests
- Code should follow PSR-12 standards
- Ensure no security vulnerabilities

### 📝 Development Tips

- Use `docker-compose exec app bash` to access the application container
- Logs are available with `docker-compose logs -f`
- Database can be managed via phpMyAdmin at http://localhost:8080
- Application runs at http://localhost:8000

### 🐛 Bug Reports

When reporting bugs, please include:
- Steps to reproduce
- Expected vs actual behavior
- Environment details (Docker version, OS, etc.)
- Relevant logs

## License

This project is open-sourced software licensed under the MIT license.

## Support

For issues and questions:

1. Check the existing issues on GitHub
2. Create a new issue with detailed information
3. Include error logs and steps to reproduce

## Deployment

### Production Deployment Checklist

1. Set `APP_ENV=production` in `.env`
2. Set `APP_DEBUG=false`
3. Configure production database
4. (Optional) Set up Redis for queues and caching if needed
5. Configure SSL certificates
6. Set up proper file permissions
7. Configure backup strategy
8. Set up monitoring and alerting
9. Optimize for production:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan optimize
   ```

### Docker Deployment (Recommended)

A complete Docker setup is included for easy development and deployment:

#### Quick Start
```bash
git clone <repository-url>
cd products-bulk-insertion-app
./docker-start.sh
```

#### Docker Services Included
- **Nginx** (port 8000) - Web server
- **PHP 8.3 FPM** - Application server  
- **MySQL 8.0** (port 3307) - Database
- **phpMyAdmin** (port 8080) - Database management

> **Note**: Redis is not included by default. The application uses `sync` queue driver and file-based caching/sessions. Redis service is commented out in `docker-compose.yml` if you need it for other purposes.

#### Docker Commands
```bash
# View logs
docker-compose logs -f

# Stop application
docker-compose down

# Restart services
docker-compose restart

# Run tests in Docker
docker-compose exec app php artisan test

# Access container shell
docker-compose exec app bash
```

#### Manual Docker Commands
```bash
# Build and start containers
docker-compose build
docker-compose up -d

# Run migrations
docker-compose exec app php artisan migrate

# Generate app key (if needed)
docker-compose exec app php artisan key:generate
```

For detailed Docker setup, see [README_DOCKER.md](README_DOCKER.md).
