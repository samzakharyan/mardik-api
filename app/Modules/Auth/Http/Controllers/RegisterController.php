<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Controllers;

use App\Core\Contracts\ApiResponseServiceInterface;
use App\Core\Enums\ResponseMessage;
use App\Modules\Auth\Contracts\RegistrationServiceInterface;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;

final readonly class RegisterController
{
    public function __construct(
        private RegistrationServiceInterface $registration,
        private ApiResponseServiceInterface $response,
    ) {}

    public function __invoke(RegisterRequest $request): JsonResponse
    {
        $user = $this->registration->register($request->toDto());

        return $this->response->created(new UserResource($user), ResponseMessage::Registered);
    }
}
