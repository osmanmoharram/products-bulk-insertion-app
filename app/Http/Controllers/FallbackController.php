<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class FallbackController extends Controller
{
    /**
     * Handle unsupported API requests
     */
    public function api(Request $request): JsonResponse
    {
        $apiVersion = config('app.api_version', 'v1');
        $apiPrefix = "api/{$apiVersion}";

        return response()->json([
            'success' => false,
            'message' => 'The requested endpoint is not supported.',
            'error' => 'Not Found',
            'path' => $request->path(),
            'method' => $request->method(),
            'available_endpoints' => [
                "POST /{$apiPrefix}/auth/register",
                "POST /{$apiPrefix}/auth/login",
                "POST /{$apiPrefix}/auth/logout",
                "GET /{$apiPrefix}/auth/profile",
                "GET /{$apiPrefix}/products",
                "POST /{$apiPrefix}/products",
                "GET /{$apiPrefix}/products/{id}",
                "PUT /{$apiPrefix}/products/{id}",
                "DELETE /{$apiPrefix}/products/{id}",
                "POST /{$apiPrefix}/products/import",
                "GET /{$apiPrefix}/products/import/template",
                "GET /{$apiPrefix}/products/export",
                "GET /{$apiPrefix}/history",
            ],
        ], Response::HTTP_NOT_FOUND);
    }

    /**
     * Handle unsupported web requests
     */
    public function web(Request $request)
    {
        // If it's an API-like request (expects JSON), return JSON
        if ($request->expectsJson() || $request->is('api/*')) {
            return $this->api($request);
        }

        // Otherwise, return a view or redirect
        return response()->view('errors.404', [
            'message' => 'The requested page could not be found.',
        ], Response::HTTP_NOT_FOUND);
    }
}
