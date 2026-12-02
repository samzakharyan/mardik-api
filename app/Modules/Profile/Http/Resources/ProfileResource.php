<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
final class ProfileResource extends JsonResource
{
    /**
     * @return array<string, int|string|null>
     */
    public function toArray(Request $request): array
    {
        return [
            User::ID => $this->id,
            User::USERNAME => $this->username,
            User::FULL_NAME => $this->full_name,
            User::EMAIL => $this->email,
            User::TYPE => $this->type->value,
            User::CREATED_AT => $this->created_at?->toIso8601String(),
        ];
    }
}
