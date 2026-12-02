<?php

declare(strict_types=1);

namespace App\Modules\Auth\Services;

use App\Core\Constants\ValidationLimit;
use App\Models\User;
use App\Modules\Auth\Contracts\UsernameGeneratorInterface;
use App\Modules\Auth\DTOs\UsernameSettings;
use App\Modules\Auth\Exceptions\UsernameGenerationFailedException;
use Illuminate\Support\Str;

/**
 * Builds "<slug-of-full-name><separator><random-suffix>" and checks it is free.
 *
 * The unique index on the column is the final guarantee; the caller retries
 * if a concurrent registration takes the same name between check and insert.
 */
final readonly class UsernameGenerator implements UsernameGeneratorInterface
{
    public function __construct(
        private UsernameSettings $settings,
    ) {}

    public function generate(string $fullName): string
    {
        $base = $this->base($fullName);

        for ($attempt = 1; $attempt <= $this->settings->maxAttempts; $attempt++) {
            $candidate = $base.$this->settings->separator.Str::lower(Str::random($this->settings->suffixLength));

            if (! $this->isTaken($candidate)) {
                return $candidate;
            }
        }

        throw UsernameGenerationFailedException::afterAttempts($this->settings->maxAttempts);
    }

    /**
     * Transliterated, lower-case slug of the full name, shortened so the whole
     * username fits the column.
     */
    private function base(string $fullName): string
    {
        $separator = $this->settings->separator;
        $maxLength = ValidationLimit::USERNAME_MAX_LENGTH - Str::length($separator) - $this->settings->suffixLength;

        $base = rtrim(Str::substr(Str::slug($fullName, $separator), 0, $maxLength), $separator);

        return $base !== '' ? $base : $this->settings->fallbackBase;
    }

    private function isTaken(string $username): bool
    {
        return User::query()->where(User::USERNAME, $username)->exists();
    }
}
