<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke()
    {
        $appName = config('app.name', 'Products Bulk Insertion App');
        $message = __('Welcome to the API of ') . $appName . '.';
        
        $routes = [
            'POST /api/v1/auth/register' => 'Register a new user',
            'POST /api/v1/auth/login' => 'Login and retrieve token',
            'POST /api/v1/auth/logout' => 'Logout (revoke token, authorized)',
            'GET /api/v1/auth/profile' => 'Get current user profile (authorized)',
            'GET /api/v1/products' => 'List products',
            'POST /api/v1/products' => 'Create product (authorized)',
            'GET /api/v1/products/{id}' => 'Show product details',
            'PUT /api/v1/products/{id}' => 'Update product (authorized, only owner)',
            'DELETE /api/v1/products/{id}' => 'Delete product (authorized, only owner)',
            'GET /api/v1/products/export' => 'Export products to CSV (authorized)',
            'POST /api/v1/products/import' => 'Import products from CSV (authorized)',
            'GET /api/v1/products/import/template' => 'Download import template (authorized)',
            'GET /api/v1/history' => 'View activity history logs (authorized)',
        ];

        return response()->json([
            'app' => $appName,
            'message' => $message,
            'api_routes' => $routes,
        ]);
    }
}
