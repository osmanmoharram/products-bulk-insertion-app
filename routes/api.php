<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\Auth\AuthenticatedUserController;

/** Authentication routes */
Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/register', RegisteredUserController::class)->name('register');
    Route::post('/login', [AuthenticatedUserController::class, 'store'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthenticatedUserController::class, 'destroy'])->name('logout');
        Route::get('/profile', fn(Request $request) => $request->user())->name('profile');
    });
});

/** Product routes */
Route::apiResource('products', ProductController::class)->middleware('auth:sanctum');


// Route::get('/v1/products', fn(Request $request) => $request->user());
// Route::post('/v1/products', fn(Request $request) => $request->user());
// Route::get('/v1/products/{id}', fn(Request $request) => $request->user());
// Route::put('/v1/products/{id}', fn(Request $request) => $request->user());
// Route::delete('/v1/products/{id}', fn(Request $request) => $request->user());
