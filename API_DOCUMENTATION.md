# API Documentation - Products Bulk Insertion App

This document provides a comprehensive guide for the API endpoints available in the application.

- **Base URL**: `/api/v1`
- **Authentication**: Bearer Token via Laravel Sanctum
- **Localization Support**: Use `Accept-Language` header (`ar`, `en`). Arabic is the system default.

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

Returns a paginated list of products owned by the user.
- **Query Parameters**:
  - `filter[sku]`: partial SKU search
  - `filter[name]`: partial name search (across all translations)
  - `filter[status]`: filter by status (`pending`, `approved`, `rejected`)
  - `filter[min_price]`, `filter[max_price]`: price range filtering
  - `sort`: `price`, `-price`, `name`, `-name`, `created_at`, etc.
  - `per_page`: pagination size (max 100)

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
