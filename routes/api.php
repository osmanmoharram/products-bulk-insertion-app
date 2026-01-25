<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\HistoryLogController;
use App\Http\Controllers\ProductExportController;
use App\Http\Controllers\ProductImportController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthenticatedUserController;


Route::get('/', HomeController::class)->name('home');

/** Authentication routes */
Route::prefix('auth')->name('auth.')->group(function () {
    Route::get('/', fn () => redirect()->route('home'));
    
    Route::post('/register', RegisteredUserController::class)
        ->name('register')
        ->middleware('throttle:registration');

    Route::post('/login', [AuthenticatedUserController::class, 'store'])
        ->name('login')
        ->middleware('throttle:login');

    Route::middleware(['auth:sanctum', 'throttle:auth'])->group(function () {
        Route::post('/logout', [AuthenticatedUserController::class, 'destroy'])->name('logout');
        Route::get('/profile', fn (Request $request) => $request->user())->name('profile');
    });
});

Route::middleware(['auth:sanctum', 'throttle:auth'])->group(function () {
    /** Bulk products routes  */
    Route::prefix('/products')->name('products.')->group(function () {
        Route::prefix('/import')->name('import.')->group(function () {
            Route::post('/', [ProductImportController::class, 'store'])->name('store');
            Route::get('/template', [ProductImportController::class, 'template'])->name('template');
        });

        Route::get('/export', ProductExportController::class)->name('export');
    });

    /** Product routes */
    Route::apiResource('products', ProductController::class);

    /** Activity history routes */
    Route::get('/history', HistoryLogController::class)->name('history');
});

// Fallback route for unsupported API endpoints
Route::fallback([App\Http\Controllers\FallbackController::class, 'api']);
