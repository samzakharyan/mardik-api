<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use App\Core\Contracts\ApiResponseServiceInterface;
use App\Core\Enums\ResponseMessage;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * Turns exceptions into the standard API envelope.
 *
 * Each method returns null for non-API requests so Laravel's default rendering takes over.
 */
final readonly class ApiExceptionRenderer
{
    private const API_PATH_PATTERN = 'api/*';

    private const DEBUG_CONFIG_KEY = 'app.debug';

    public function __construct(
        private ApiResponseServiceInterface $response,
        private Config $config,
    ) {}

    public function shouldRender(Request $request): bool
    {
        return $request->is(self::API_PATH_PATTERN) || $request->expectsJson();
    }

    public function renderApi(ApiException $exception, Request $request): ?JsonResponse
    {
        if (! $this->shouldRender($request)) {
            return null;
        }

        return $this->response->error($exception->responseMessage(), $exception->status());
    }

    public function renderValidation(ValidationException $exception, Request $request): ?JsonResponse
    {
        if (! $this->shouldRender($request)) {
            return null;
        }

        return $this->response->error(ResponseMessage::ValidationFailed, $exception->status, $exception->errors());
    }

    public function renderAuthentication(AuthenticationException $exception, Request $request): ?JsonResponse
    {
        if (! $this->shouldRender($request)) {
            return null;
        }

        return $this->response->error(ResponseMessage::Unauthenticated, Response::HTTP_UNAUTHORIZED);
    }

    /**
     * Covers 404, 403, 405, 419, 429 and every other HttpException
     * (Laravel converts ModelNotFound and Authorization exceptions to these first).
     */
    public function renderHttp(HttpExceptionInterface $exception, Request $request): ?JsonResponse
    {
        if (! $this->shouldRender($request)) {
            return null;
        }

        $status = $exception->getStatusCode();

        return $this->response
            ->error(ResponseMessage::fromStatus($status), $status)
            ->withHeaders($exception->getHeaders());
    }

    /**
     * Any other error is a 500. In debug mode Laravel's own output (with the stack trace) is kept.
     */
    public function renderUnexpected(Request $request): ?JsonResponse
    {
        if (! $this->shouldRender($request) || $this->config->boolean(self::DEBUG_CONFIG_KEY)) {
            return null;
        }

        return $this->response->error(ResponseMessage::ServerError, Response::HTTP_INTERNAL_SERVER_ERROR);
    }
}
