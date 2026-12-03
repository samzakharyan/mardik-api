<?php

declare(strict_types=1);

use App\Core\Constants\AuthGuard;
use App\Modules\Profile\Http\Controllers\MeController;
use App\Modules\Profile\Http\Controllers\UpdateProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:'.AuthGuard::API)->name('profile.')->group(function (): void {
    Route::get('me', MeController::class)->name('me');
    Route::patch('me', UpdateProfileController::class)->name('update');
});
