<?php

declare(strict_types=1);

namespace App\Modules\Profile\Services;

use App\Models\User;
use App\Modules\Profile\Contracts\ProfileServiceInterface;
use App\Modules\Profile\DTOs\ShowProfileData;
use App\Modules\Profile\DTOs\UpdateProfileData;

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

    /**
     * Applies only the fields that were sent. A new email address has not been
     * verified, so its verification timestamp is cleared.
     */
    public function update(UpdateProfileData $data): User
    {
        $user = $data->user;

        $user->fill(array_filter(
            [
                User::FULL_NAME => $data->fullName,
                User::USERNAME => $data->username,
                User::EMAIL => $data->email,
            ],
            static fn (?string $value): bool => $value !== null,
        ));

        if ($user->isDirty(User::EMAIL)) {
            $user->setAttribute(User::EMAIL_VERIFIED_AT, null);
        }

        $user->save();

        return $user;
    }
}
