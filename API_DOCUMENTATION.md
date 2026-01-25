# API Documentation - Products Bulk Insertion App

This document provides a comprehensive guide for the API endpoints available in the application.

- **Base URL**: `/api/v1`
- **Authentication**: Bearer Token via Laravel Sanctum
- **Localization Support**: Use `Accept-Language` header (`ar`, `en`). Arabic is the system default.
- **Advanced Filtering**: Powered by [Spatie Query Builder](https://github.com/spatie/laravel-query-builder) for sophisticated filtering, sorting, and pagination.

## 📋 Query Builder Features

The API leverages Spatie Query Builder to provide powerful, flexible filtering capabilities:

### **Filter Types**
- **Exact Match**: `filter[field]=value` for precise matching
- **Partial Search**: `filter[field]=text` for wildcard text search
- **Range Filters**: `filter[min_field]=value` and `filter[max_field]=value` for numeric ranges
- **Relationship Filters**: Filter through related models (e.g., `price.currency`, `translations.name`)

### **Sorting**
- **Ascending**: `sort=field`
- **Descending**: `sort=-field`
- **Multi-field**: Combine multiple sort parameters

### **Pagination**
- **Standard**: Laravel's built-in pagination with `per_page` and `page` parameters
- **Metadata**: Includes total count, current page, and navigation links

---

## Authentication Endpoints

### Register User
`POST /auth/register`

Create a new user account.
- **Request Body**:
  ```json
  {
    "name": "Full Name",
    "email": "user@example.com",
    "password": "password123",
    "password_confirmation": "password123"
  }
  ```
- **Success Response (201)**: Returns user profile and token.

### Login
`POST /auth/login`

Obtain a Bearer token.
- **Request Body**:
  ```json
  {
    "email": "user@example.com",
    "password": "password123"
  }
  ```
- **Success Response (200)**: Returns user profile and token.

### Profile
`GET /auth/profile` (Authorized)
Returns the current authenticated user's profile.

### Logout
`POST /auth/logout` (Authorized)
Revokes the current access token.

---

## Product Endpoints

### List Products
`GET /products` (Authorized)

Returns a paginated list of products owned by the user with advanced filtering capabilities powered by Spatie Query Builder.

#### **Advanced Search Filters**

The endpoint supports powerful filtering using the `filter` query parameter with the following options:

##### **Exact Match Filters**
- `filter[sku]`: Exact SKU match
- `filter[user_id]`: Filter by user ID
- `filter[status]`: Filter by status (`pending`, `approved`, `rejected`)
- `filter[currency]`: Filter by currency (e.g., `SAR`, `USD`, `EUR`)
- `filter[weight_unit]`: Filter by weight unit (`kg`, `g`, `lb`, `oz`)
- `filter[dimensions_unit]`: Filter by dimensions unit (`cm`, `m`, `in`, `ft`)
- `filter[locale]`: Filter by translation locale (`ar`, `en`)

##### **Partial Text Search**
- `filter[sku]`: Partial SKU search (wildcard search)
- `filter[name]`: Partial name search across all translations
- `filter[description]`: Partial description search across all translations

##### **Range Filters**
- `filter[min_price]`: Minimum price (inclusive)
- `filter[max_price]`: Maximum price (inclusive)
- `filter[min_weight]`: Minimum weight (inclusive)
- `filter[max_weight]`: Maximum weight (inclusive)
- `filter[min_length]`: Minimum length (inclusive)
- `filter[max_length]`: Maximum length (inclusive)
- `filter[min_height]`: Minimum height (inclusive)
- `filter[max_height]`: Maximum height (inclusive)

#### **Sorting Options**
Use the `sort` parameter to sort results:
- `sort=sku`: Sort by SKU (ascending)
- `sort=-sku`: Sort by SKU (descending)
- `sort=weight`: Sort by weight (ascending)
- `sort=-weight`: Sort by weight (descending)
- `sort=length`: Sort by length (ascending)
- `sort=-length`: Sort by length (descending)
- `sort=height`: Sort by height (ascending)
- `sort=-height`: Sort by height (descending)
- `sort=created_at`: Sort by creation date (ascending)
- `sort=-created_at`: Sort by creation date (descending, **default**)
- `sort=updated_at`: Sort by update date (ascending)
- `sort=-updated_at`: Sort by update date (descending)
- `sort=name`: Sort by name (ascending, uses translations)
- `sort=-name`: Sort by name (descending, uses translations)

#### **Pagination**
- `per_page`: Number of results per page (default: 50, max: 100)
- `page`: Page number for pagination

#### **Example Requests**

```bash
# Basic filtering by status
GET /api/v1/products?filter[status]=approved

# Price range filtering
GET /api/v1/products?filter[min_price]=100&filter[max_price]=500

# Text search in name and SKU
GET /api/v1/products?filter[name]=laptop&filter[sku]=LP

# Combined filters with sorting
GET /api/v1/products?filter[status]=approved&filter[min_price]=200&sort=-price

# Multi-dimensional filtering
GET /api/v1/products?filter[currency]=SAR&filter[weight_unit]=kg&filter[min_weight]=1.5

# Search in specific language
GET /api/v1/products?filter[locale]=en&filter[name]=product

# Complex query with pagination
GET /api/v1/products?filter[status]=approved&filter[min_price]=100&filter[max_price]=1000&sort=-created_at&per_page=20
```

#### **Response Format**
```json
{
  "data": [
    {
      "id": 1,
      "sku": "PROD-001",
      "weight": 1.5,
      "weight_unit": "kg",
      "length": 10.0,
      "height": 5.0,
      "width": 8.0,
      "dimensions_unit": "cm",
      "status": "approved",
      "created_at": "2024-01-15T10:30:00.000000Z",
      "updated_at": "2024-01-15T10:30:00.000000Z",
      "translations": [
        {
          "locale": "ar",
          "name": "اسم المنتج",
          "description": "وصف المنتج"
        },
        {
          "locale": "en",
          "name": "Product Name",
          "description": "Product description"
        }
      ],
      "price": {
        "id": 1,
        "currency": "SAR",
        "price": "299.99",
        "tax_rate": 15
      }
    }
  ],
  "links": {
    "first": "http://localhost:8000/api/v1/products?page=1",
    "last": "http://localhost:8000/api/v1/products?page=5",
    "prev": null,
    "next": "http://localhost:8000/api/v1/products?page=2"
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 5,
    "per_page": 50,
    "to": 50,
    "total": 247
  }
}
```

### Create Product
`POST /products` (Authorized)

- **Request Body**:
  ```json
  {
    "weight": 1.5,
    "weight_unit": "kg",
    "translations": [
      {
        "locale": "ar",
        "name": "اسم المنتج",
        "description": "وصف المنتج"
      },
      {
        "locale": "en",
        "name": "Product Name"
      }
    ],
    "price": 100,
    "currency": "SAR",
    "tax_rate": 15
  }
  ```
  > [!NOTE]
  > The first element in the `translations` array MUST be the Arabic (`ar`) locale.

### Update Product
`PUT /products/{id}` (Authorized)

Update specific fields of a product. Only owners can update.
- **Request Body**: Supports same structure as Create, but all fields are `sometimes` (optional).

### Delete Product
`DELETE /products/{id}` (Authorized)
Soft deletes the product. Only owners can delete.

---

## Bulk Operations

### Export Products to CSV
`GET /products/export` (Authorized)

Exports all user's products to a CSV file. The export is processed immediately (using sync queue driver).
- **Response (200)**:
  ```json
  {
    "message": "Product export request sent successfully. You will be notified when completed.",
    "job_dispatched": true
  }
  ```
- **Notification**: The user will receive a system notification with a download link once the file is ready.
- **Note**: With the default `sync` queue driver, exports are processed immediately. For production with large datasets, consider switching to a database or Redis queue driver.

### Import Products from CSV
`POST /products/import` (Authorized)

Upload a CSV file to bulk create/update products. The import is processed immediately (using sync queue driver).
- **Form Data**:
  - `import_file`: file (mimes: csv, txt)
- **Response (200)**: Job dispatched notification.
- **Note**: With the default `sync` queue driver, imports are processed immediately. For production with large files, consider switching to a database or Redis queue driver.

### Download Import Template
`GET /products/import/template` (Authorized)
Downloads the standard CSV template for imports.

---

## Activity History

### Get History Logs
`GET /history` (Authorized)

Returns a list of activity logs for the authenticated user (e.g., product creation, updates, exports).
