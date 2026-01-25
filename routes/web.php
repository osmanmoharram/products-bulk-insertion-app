<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FallbackController;

Route::get('/', function () {
    return view('welcome');
});

// Fallback route for unsupported web requests
Route::fallback([FallbackController::class, 'web']);
