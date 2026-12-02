<?php

declare(strict_types=1);

use App\Modules\Auth\Http\Controllers\LoginController;
use App\Modules\Auth\Http\Controllers\LogoutController;
use App\Modules\Auth\Http\Controllers\RegisterController;
use App\Modules\Auth\RateLimiting\LoginRateLimiter;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function (): void {
    Route::post('register', RegisterController::class)->name('register');
    Route::post('login', LoginController::class)
        ->middleware('throttle:'.LoginRateLimiter::NAME)
        ->name('login');
    Route::post('logout', LogoutController::class)
        ->middleware('auth:sanctum')
        ->name('logout');
});
