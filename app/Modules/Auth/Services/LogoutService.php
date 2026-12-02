<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Contracts\LogoutServiceInterface;
use App\Modules\Auth\DTOs\LogoutData;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class LogoutService implements LogoutServiceInterface
{
    /**
     * Revokes only the token the request was made with, so the user stays
     * logged in on their other devices. Logging out twice is not an error.
     */
    public function logout(LogoutData $data): void
    {
        PersonalAccessToken::findToken($data->accessToken)?->delete();
    }
}
