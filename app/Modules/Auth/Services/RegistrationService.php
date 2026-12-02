<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Models\User;
use App\Modules\Auth\Contracts\RegistrationServiceInterface;
use App\Modules\Auth\Contracts\UsernameGeneratorInterface;
use App\Modules\Auth\DTOs\RegisterUserData;
use App\Modules\Auth\DTOs\UsernameSettings;
use Illuminate\Database\UniqueConstraintViolationException;

final readonly class RegistrationService implements RegistrationServiceInterface
{
    public function __construct(
        private UsernameGeneratorInterface $usernames,
        private UsernameSettings $settings,
    ) {}

    /**
     * A concurrent registration can claim the generated username between the
     * generator's check and the insert; the unique index rejects it and we retry
     * with a fresh username.
     */
    public function register(RegisterUserData $data): User
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->create($data, $this->usernames->generate($data->fullName));
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt >= $this->settings->maxAttempts) {
                    throw $exception;
                }
            }
        }
    }

    private function create(RegisterUserData $data, string $username): User
    {
        // The password is hashed by the model's "hashed" cast.
        return User::query()->create([
            User::USERNAME => $username,
            User::FULL_NAME => $data->fullName,
            User::EMAIL => $data->email,
            User::PASSWORD => $data->password,
            User::TYPE => $data->type,
        ]);
    }
}
