<?php

declare(strict_types=1);

namespace App\Modules\Auth\DTOs;

use App\Models\User;

final readonly class LogoutData
{
    public function __construct(
        public User $user,
    ) {}
}
