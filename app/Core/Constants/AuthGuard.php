<?php

declare(strict_types=1);

namespace App\Core\Constants;

/**
 * Names of the auth guards defined in config/auth.php and by Sanctum.
 */
final class AuthGuard
{
    /** Token guard registered by Laravel Sanctum, used by every API route. */
    public const API = 'sanctum';

    private function __construct() {}
}
