<?php

declare(strict_types=1);

namespace App\Modules\Auth\DTOs;

use App\Modules\Auth\Enums\UserType;

final readonly class RegisterUserData
{
    public function __construct(
        public string $fullName,
        public string $email,
        public string $password,
        public UserType $type,
    ) {}
}
