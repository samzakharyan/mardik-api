<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use App\Core\Enums\ResponseMessage;
use RuntimeException;

/**
 * An expected, client-facing error. Each subclass names its message and HTTP
 * status; ApiExceptionRenderer turns it into the standard error envelope.
 * These are not reported to the log.
 */
abstract class ApiException extends RuntimeException
{
    abstract public function responseMessage(): ResponseMessage;

    abstract public function status(): int;
}
