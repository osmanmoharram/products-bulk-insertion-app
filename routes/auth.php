<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\RegisteredUserController;

Route::prefix('api')
    ->name('api')
    ->middleware('guest')
    ->group(function () {
        Route::post('/v1/auth/register', [RegisteredUserController::class, 'store'])->name('v1.auth.register')
        Route::post('/login', [LoginController::class, 'login'])->name('login');
    }); 


    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
