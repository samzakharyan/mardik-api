<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Resources;

use App\Modules\Auth\DTOs\AuthTokenData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin AuthTokenData
 */
final class AuthTokenResource extends JsonResource
{
    public const ACCESS_TOKEN = 'access_token';

    public const TOKEN_TYPE = 'token_type';

    public const USER = 'user';

    public const BEARER = 'Bearer';

    public function __construct(AuthTokenData $resource)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, string|UserResource>
     */
    public function toArray(Request $request): array
    {
        return [
            self::ACCESS_TOKEN => $this->plainTextToken,
            self::TOKEN_TYPE => self::BEARER,
            self::USER => new UserResource($this->user),
        ];
    }
}
