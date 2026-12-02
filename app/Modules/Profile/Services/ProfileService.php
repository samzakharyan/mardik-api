<?php

declare(strict_types=1);

namespace App\Modules\Profile\Services;

use App\Models\User;
use App\Modules\Profile\Contracts\ProfileServiceInterface;
use App\Modules\Profile\DTOs\ShowProfileData;

final readonly class ProfileService implements ProfileServiceInterface
{
    /**
     * The profile is the user the auth:sanctum guard resolved for this request,
     * so no extra query is needed.
     */
    public function show(ShowProfileData $data): User
    {
        return $data->user;
    }
}
