<?php

declare(strict_types=1);

namespace App\Modules\Profile\DTOs;

use App\Models\User;

/**
 * A partial profile update: a null field was not sent and stays unchanged.
 */
final readonly class UpdateProfileData
{
    public function __construct(
        public User $user,
        public ?string $fullName,
        public ?string $username,
        public ?string $email,
    ) {}
}
