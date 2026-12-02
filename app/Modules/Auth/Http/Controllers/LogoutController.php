<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Contracts\ApiResponseServiceInterface;
use App\Core\Enums\ResponseMessage;
use App\Modules\Auth\Contracts\LogoutServiceInterface;
use App\Modules\Auth\Http\Requests\LogoutRequest;
use Illuminate\Http\JsonResponse;

final readonly class LogoutController
{
    public function __construct(
        private LogoutServiceInterface $logout,
        private ApiResponseServiceInterface $response,
    ) {}

    public function __invoke(LogoutRequest $request): JsonResponse
    {
        $this->logout->logout($request->toDto());

        return $this->response->success(message: ResponseMessage::LoggedOut);
    }
}
