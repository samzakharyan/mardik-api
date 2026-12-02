<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

use App\Models\User;

final readonly class ShowProfileData
{
    public function __construct(
        public User $user,
    ) {}
}
