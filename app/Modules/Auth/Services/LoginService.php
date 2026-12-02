<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Contracts\LoginServiceInterface;
use App\Modules\Auth\DTOs\AuthTokenData;
use App\Modules\Auth\DTOs\LoginData;
use App\Modules\Auth\DTOs\LoginSettings;
use App\Modules\Auth\Exceptions\InvalidCredentialsException;
use Illuminate\Contracts\Hashing\Hasher;

final readonly class LoginService implements LoginServiceInterface
{
    public function __construct(
        private Hasher $hasher,
        private LoginSettings $settings,
    ) {}

    /**
     * An unknown email and a wrong password fail the same way, so the
     * response does not reveal which emails are registered.
     */
    public function login(LoginData $data): AuthTokenData
    {
        $user = User::query()->where(User::EMAIL, $data->email)->first();

        if ($user === null || ! $this->hasher->check($data->password, $user->password)) {
            throw new InvalidCredentialsException;
        }

        return new AuthTokenData(
            user: $user,
            plainTextToken: $user->createToken($this->settings->tokenName)->plainTextToken,
        );
    }
}
