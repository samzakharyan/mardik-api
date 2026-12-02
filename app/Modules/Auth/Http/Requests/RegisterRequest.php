<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use App\Core\Constants\ValidationLimit;
use App\Models\User;
use App\Modules\Auth\DTOs\RegisterUserData;
use App\Modules\Auth\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class RegisterRequest extends FormRequest
{
    /**
     * @return array<string, list<string|object>>
     */
    public function rules(): array
    {
        return [
            User::FULL_NAME => ['required', 'string', 'max:'.ValidationLimit::STRING_MAX_LENGTH],
            User::EMAIL => [
                'required',
                'string',
                'email',
                'max:'.ValidationLimit::STRING_MAX_LENGTH,
                Rule::unique(User::class, User::EMAIL),
            ],
            User::PASSWORD => ['required', 'string', 'confirmed', Password::defaults()],
            User::TYPE => ['required', Rule::enum(UserType::class)],
        ];
    }

    public function toDto(): RegisterUserData
    {
        $validated = $this->safe();

        return new RegisterUserData(
            fullName: $validated->string(User::FULL_NAME)->toString(),
            email: $validated->string(User::EMAIL)->toString(),
            password: $validated->string(User::PASSWORD)->toString(),
            type: UserType::from($validated->string(User::TYPE)->toString()),
        );
    }
}
