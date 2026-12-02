<?php

declare(strict_types=1);

use App\Modules\Profile\Http\Controllers\MeController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->name('profile.')->group(function (): void {
    Route::get('me', MeController::class)->name('me');
});
