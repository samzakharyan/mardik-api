<?php

declare(strict_types=1);

namespace App\Modules\Auth\Exceptions;

use App\Core\Enums\ResponseMessage;
use App\Core\Exceptions\ApiException;
use Symfony\Component\HttpFoundation\Response;

final class InvalidCredentialsException extends ApiException
{
    public function responseMessage(): ResponseMessage
    {
        return ResponseMessage::InvalidCredentials;
    }

    public function status(): int
    {
        return Response::HTTP_UNAUTHORIZED;
    }
}
