<?php

declare(strict_types=1);

namespace App\Modules\Profile\Contracts;

use App\Models\User;
use App\Modules\Profile\DTOs\ShowProfileData;
use App\Modules\Profile\DTOs\UpdateProfileData;

interface ProfileServiceInterface
{
    public function show(ShowProfileData $data): User;

    public function update(UpdateProfileData $data): User;
}
