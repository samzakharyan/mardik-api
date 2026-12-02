<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Requests;

use App\Core\Constants\ValidationLimit;
use App\Models\User;
use App\Modules\Auth\DTOs\LoginData;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /**
     * The password gets no strength rules: they may have changed since the
     * user registered, and login only has to compare it with the stored hash.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            User::EMAIL => ['required', 'string', 'email', 'max:'.ValidationLimit::STRING_MAX_LENGTH],
            User::PASSWORD => ['required', 'string', 'max:'.ValidationLimit::STRING_MAX_LENGTH],
        ];
    }

    public function toDto(): LoginData
    {
        $validated = $this->safe();

        return new LoginData(
            email: $validated->string(User::EMAIL)->toString(),
            password: $validated->string(User::PASSWORD)->toString(),
        );
    }
}
