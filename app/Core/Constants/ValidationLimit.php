<?php

declare(strict_types=1);

namespace App\Core\Constants;

/**
 * Validation limits shared across the application.
 */
final class ValidationLimit
{
    /** Matches the default length of a `string` (VARCHAR) column. */
    public const STRING_MAX_LENGTH = 255;

    /** Length of the `users.username` column. */
    public const USERNAME_MAX_LENGTH = 30;

    private function __construct() {}
}
