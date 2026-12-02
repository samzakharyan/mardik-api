<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Controllers;

use App\Core\Contracts\ApiResponseServiceInterface;
use App\Modules\Profile\Contracts\ProfileServiceInterface;
use App\Modules\Profile\Http\Requests\ShowProfileRequest;
use App\Modules\Profile\Http\Resources\ProfileResource;
use Illuminate\Http\JsonResponse;

final readonly class MeController
{
    public function __construct(
        private ProfileServiceInterface $profile,
        private ApiResponseServiceInterface $response,
    ) {}

    public function __invoke(ShowProfileRequest $request): JsonResponse
    {
        $user = $this->profile->show($request->toDto());

        return $this->response->success(new ProfileResource($user));
    }
}
