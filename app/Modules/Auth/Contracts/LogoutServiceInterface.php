<?php

declare(strict_types=1);

namespace App\Modules\Auth\Contracts;

use App\Modules\Auth\DTOs\LogoutData;

interface LogoutServiceInterface
{
    public function logout(LogoutData $data): void;
}
