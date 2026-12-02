<?php

declare(strict_types=1);

namespace App\Modules\Auth\Contracts;

use App\Modules\Auth\Exceptions\UsernameGenerationFailedException;

interface UsernameGeneratorInterface
{
    /**
     * Generate a username derived from the full name that no existing user has.
     *
     * @throws UsernameGenerationFailedException when no free username is found
     */
    public function generate(string $fullName): string;
}
