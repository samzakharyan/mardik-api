<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Core\Contracts\ApiResponseServiceInterface;
use App\Core\Enums\ResponseMessage;
use App\Modules\Profile\Contracts\ProfileServiceInterface;
use App\Modules\Profile\Http\Requests\UpdateProfileRequest;
use App\Modules\Profile\Http\Resources\ProfileResource;
use Illuminate\Http\JsonResponse;

final readonly class UpdateProfileController
{
    public function __construct(
        private ProfileServiceInterface $profile,
        private ApiResponseServiceInterface $response,
    ) {}

    public function __invoke(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->profile->update($request->toDto());

        return $this->response->success(new ProfileResource($user), ResponseMessage::Updated);
    }
}
