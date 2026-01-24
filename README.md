# Products Bulk Insertion App

A Laravel-based web application for bulk product management with CSV import/export functionality, advanced search capabilities, and multilingual support.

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
- Redis (for queue processing)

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

# Queue configuration
QUEUE_CONNECTION=redis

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

### Queue Worker

Start the queue worker to process background jobs:

```bash
php artisan queue:work
```

For production, use:

```bash
php artisan queue:work --daemon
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

For production environments, configure your queue driver in `.env`:

```env
# For Redis
QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# For Database
QUEUE_CONNECTION=database

# For Supervisor (recommended for production)
# Install supervisor and configure it to run queue workers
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
- **Caching**: Redis-based caching for frequently accessed data
- **Chunked Processing**: Large datasets processed in chunks to prevent memory issues

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Run the tests
5. Submit a pull request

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
4. Set up Redis for queues and caching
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

### Docker Deployment

A `Dockerfile` and `docker-compose.yml` are included for containerized deployment:

```bash
docker-compose up -d
```

This will start the application, database, and Redis services.
