<?php

declare(strict_types=1);

namespace App\Modules\Auth\Contracts;

use App\Modules\Auth\DTOs\AuthTokenData;
use App\Modules\Auth\DTOs\LoginData;
use App\Modules\Auth\Exceptions\InvalidCredentialsException;

interface LoginServiceInterface
{
    /**
     * @throws InvalidCredentialsException
     */
    public function login(LoginData $data): AuthTokenData;
}
