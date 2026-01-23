<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\HistoryLogController;
use App\Http\Controllers\ProductExportController;
use App\Http\Controllers\ProductImportController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthenticatedUserController;

/** Authentication routes */
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/register', RegisteredUserController::class)->name('register');
    Route::post('/login', [AuthenticatedUserController::class, 'store'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthenticatedUserController::class, 'destroy'])->name('logout');
        Route::get('/profile', fn (Request $request) => $request->user())->name('profile');
    });
});

Route::middleware(['auth:sanctum'])->group(function () {
    /** Product routes */
    Route::apiResource('products', ProductController::class);

    /** Bulk products routes  */
    Route::prefix('/products')->name('products.')->group(function () {
        Route::prefix('/import')->name('import.')->group(function () {
            Route::post('/', [ProductImportController::class, 'store'])->name('store');
            Route::get('/template', [ProductImportController::class, 'template'])->name('template');
        });

        Route::get('/export', ProductExportController::class)->name('export');
    });

    /** Activity history routes */
    Route::get('/history', HistoryLogController::class)->name('history');
});
