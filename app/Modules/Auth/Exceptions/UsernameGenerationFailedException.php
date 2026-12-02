<?php

declare(strict_types=1);

namespace App\Modules\Auth\Exceptions;

use App\Core\Enums\ResponseMessage;
use RuntimeException;

/**
 * Internal failure (rendered to clients as a generic server error).
 */
final class UsernameGenerationFailedException extends RuntimeException
{
    public static function afterAttempts(int $attempts): self
    {
        return new self(__(ResponseMessage::UsernameGenerationFailed->translationKey(), ['attempts' => $attempts]));
    }
}
