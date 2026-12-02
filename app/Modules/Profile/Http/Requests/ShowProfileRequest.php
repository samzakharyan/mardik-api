<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Modules\Profile\DTOs\ShowProfileData;
use Illuminate\Foundation\Http\FormRequest;

final class ShowProfileRequest extends FormRequest
{
    /**
     * Takes no input: it acts on the user resolved by the route's
     * auth:sanctum middleware.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    public function toDto(): ShowProfileData
    {
        return new ShowProfileData(
            user: $this->user(),
        );
    }
}
