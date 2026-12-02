<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Modules\Auth\Contracts\LogoutServiceInterface;
use App\Modules\Auth\DTOs\LogoutData;

final readonly class LogoutService implements LogoutServiceInterface
{
    /**
     * Revokes the token the guard accepted for this request, so the user stays
     * logged in on their other devices.
     *
     * The API is token-only (Sanctum's stateful SPA mode is not enabled), so the
     * current token is always a PersonalAccessToken. Enabling session auth would
     * need its own logout strategy that invalidates the session.
     */
    public function logout(LogoutData $data): void
    {
        $data->user->currentAccessToken()->delete();
    }
}
