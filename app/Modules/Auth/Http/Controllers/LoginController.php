<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Contracts\ApiResponseServiceInterface;
use App\Core\Enums\ResponseMessage;
use App\Modules\Auth\Contracts\LoginServiceInterface;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Resources\AuthTokenResource;
use Illuminate\Http\JsonResponse;

final readonly class LoginController
{
    public function __construct(
        private LoginServiceInterface $login,
        private ApiResponseServiceInterface $response,
    ) {}

    public function __invoke(LoginRequest $request): JsonResponse
    {
        $token = $this->login->login($request->toDto());

        return $this->response->success(new AuthTokenResource($token), ResponseMessage::LoggedIn);
    }
}
