<?php

declare(strict_types=1);

namespace App\Core\Enums;

use Symfony\Component\HttpFoundation\Response;

enum ResponseMessage: string
{
    private const TRANSLATION_FILE = 'responses';

    case Success = 'success';
    case Created = 'created';
    case Registered = 'registered';
    case LoggedIn = 'logged_in';
    case LoggedOut = 'logged_out';
    case InvalidCredentials = 'invalid_credentials';
    case Updated = 'updated';
    case Deleted = 'deleted';
    case NotFound = 'not_found';
    case Unauthenticated = 'unauthenticated';
    case Forbidden = 'forbidden';
    case MethodNotAllowed = 'method_not_allowed';
    case ValidationFailed = 'validation_failed';
    case TooManyRequests = 'too_many_requests';
    case RequestFailed = 'request_failed';
    case ServerError = 'server_error';
    case UsernameGenerationFailed = 'username_generation_failed';

    public static function fromStatus(int $status): self
    {
        return match ($status) {
            Response::HTTP_UNAUTHORIZED => self::Unauthenticated,
            Response::HTTP_FORBIDDEN => self::Forbidden,
            Response::HTTP_NOT_FOUND => self::NotFound,
            Response::HTTP_METHOD_NOT_ALLOWED => self::MethodNotAllowed,
            Response::HTTP_UNPROCESSABLE_ENTITY => self::ValidationFailed,
            Response::HTTP_TOO_MANY_REQUESTS => self::TooManyRequests,
            default => $status >= Response::HTTP_INTERNAL_SERVER_ERROR ? self::ServerError : self::RequestFailed,
        };
    }

    public function translationKey(): string
    {
        return self::TRANSLATION_FILE.'.'.$this->value;
    }
}
