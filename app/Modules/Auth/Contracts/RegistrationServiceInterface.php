<?php

declare(strict_types=1);

namespace App\Modules\Auth\Contracts;

use App\Models\User;
use App\Modules\Auth\DTOs\RegisterUserData;

interface RegistrationServiceInterface
{
    public function register(RegisterUserData $data): User;
}
