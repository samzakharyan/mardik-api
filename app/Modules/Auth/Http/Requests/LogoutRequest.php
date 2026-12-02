<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use App\Modules\Auth\DTOs\LogoutData;
use Illuminate\Foundation\Http\FormRequest;

final class LogoutRequest extends FormRequest
{
    /**
     * Logout takes no body: it acts on the user and token resolved by the
     * route's auth:sanctum middleware.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toDto(): LogoutData
    {
        return new LogoutData(
            user: $this->user(),
        );
    }
}
