<?php

declare(strict_types=1);

namespace App\Modules\Profile\Http\Requests;

use App\Core\Constants\AuthGuard;
use App\Core\Constants\ValidationLimit;
use App\Models\User;
use App\Modules\Profile\DTOs\UpdateProfileData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\ValidatedInput;
use Illuminate\Validation\Rule;

final class UpdateProfileRequest extends FormRequest
{
    /** Request-only field (not a column): confirms the owner when the email changes. */
    public const CURRENT_PASSWORD = 'current_password';

    /**
     * Every field is optional, but a field that is sent must be filled.
     *
     * @return array<string, list<string|object>>
     */
    public function rules(): array
    {
        return [
            User::FULL_NAME => ['sometimes', 'required', 'string', 'max:'.ValidationLimit::STRING_MAX_LENGTH],
            User::USERNAME => [
                'sometimes',
                'required',
                'string',
                'lowercase',
                'alpha_dash:ascii',
                'max:'.ValidationLimit::USERNAME_MAX_LENGTH,
                Rule::unique(User::class, User::USERNAME)->ignore($this->user()),
            ],
            User::EMAIL => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:'.ValidationLimit::STRING_MAX_LENGTH,
                Rule::unique(User::class, User::EMAIL)->ignore($this->user()),
            ],
            self::CURRENT_PASSWORD => [
                Rule::requiredIf(fn (): bool => $this->changesEmail()),
                'string',
                'current_password:'.AuthGuard::API,
            ],
        ];
    }

    public function toDto(): UpdateProfileData
    {
        $validated = $this->safe();

        return new UpdateProfileData(
            user: $this->user(),
            fullName: $this->optionalString($validated, User::FULL_NAME),
            username: $this->optionalString($validated, User::USERNAME),
            email: $this->optionalString($validated, User::EMAIL),
        );
    }

    /**
     * True when an email is sent and differs from the current one. Resending
     * the same email changes nothing, so it needs no password.
     *
     * Compared strictly, like the model's dirty check: a value that is not a
     * string counts as a change, and the email rules then reject it.
     */
    private function changesEmail(): bool
    {
        return $this->has(User::EMAIL)
            && $this->input(User::EMAIL) !== $this->user()?->email;
    }

    /**
     * The validated value of an optional field, or null when it was not sent.
     *
     * Use it only for fields whose rules include "string": the validated value
     * is then a string, and string() returns it unchanged. For other values,
     * string() would cast them, so the result would not be the input.
     */
    private function optionalString(ValidatedInput $validated, string $key): ?string
    {
        return $validated->has($key) ? $validated->string($key)->toString() : null;
    }
}
