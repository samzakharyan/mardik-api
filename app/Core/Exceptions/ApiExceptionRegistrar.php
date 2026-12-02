<?php

declare(strict_types=1);

namespace App\Core\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Container\Container;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Registers the API exception renderers. Laravel picks the first callback whose
 * type-hint matches the exception, so the catch-all Throwable callback stays last.
 */
final class ApiExceptionRegistrar
{
    public function __invoke(Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $this->renderer()->shouldRender($request),
        );

        $exceptions->dontReport(ApiException::class);

        $exceptions->render(
            fn (ApiException $e, Request $request): ?JsonResponse => $this->renderer()->renderApi($e, $request),
        );

        $exceptions->render(
            fn (ValidationException $e, Request $request): ?JsonResponse => $this->renderer()->renderValidation($e, $request),
        );

        $exceptions->render(
            fn (AuthenticationException $e, Request $request): ?JsonResponse => $this->renderer()->renderAuthentication($e, $request),
        );

        $exceptions->render(
            fn (HttpExceptionInterface $e, Request $request): ?JsonResponse => $this->renderer()->renderHttp($e, $request),
        );

        $exceptions->render(
            fn (Throwable $e, Request $request): ?JsonResponse => $this->renderer()->renderUnexpected($request),
        );
    }

    private function renderer(): ApiExceptionRenderer
    {
        return Container::getInstance()->make(ApiExceptionRenderer::class);
    }
}
