<?php

declare(strict_types=1);

namespace App\Modules\Auth\DTOs;

final readonly class LogoutData
{
    public function __construct(
        public string $accessToken,
    ) {}
}
