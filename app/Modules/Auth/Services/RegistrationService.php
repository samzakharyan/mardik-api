<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Contracts\RegistrationServiceInterface;
use App\Modules\Auth\DTOs\RegisterUserData;

final readonly class RegistrationService implements RegistrationServiceInterface
{
    public function register(RegisterUserData $data): User
    {
        // The password is hashed by the model's "hashed" cast.
        return User::query()->create([
            User::FULL_NAME => $data->fullName,
            User::EMAIL => $data->email,
            User::PASSWORD => $data->password,
            User::TYPE => $data->type,
        ]);
    }
}
