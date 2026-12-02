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
        $prefix = $this->prefix($fullName);

        for ($attempt = 1; $attempt <= $this->settings->maxAttempts; $attempt++) {
            $candidate = $prefix.Str::lower(Str::random($this->settings->suffixLength));

            if (! $this->isTaken($candidate)) {
                return $candidate;
            }
        }

        throw UsernameGenerationFailedException::afterAttempts($this->settings->maxAttempts);
    }

    /**
     * "<base><separator>", sized so that prefix + suffix fits the column.
     * The base is the full name, or the configured fallback when the name has
     * no usable characters. Empty when nothing fits next to the suffix.
     */
    private function prefix(string $fullName): string
    {
        $separator = $this->settings->separator;
        $maxBaseLength = ValidationLimit::USERNAME_MAX_LENGTH - $this->settings->suffixLength - Str::length($separator);

        if ($maxBaseLength <= 0) {
            return '';
        }

        $base = $this->normalize($fullName, $maxBaseLength);

        if ($base === '') {
            $base = $this->normalize($this->settings->fallbackBase, $maxBaseLength);
        }

        return $base === '' ? '' : $base.$separator;
    }

    /**
     * Transliterated, lower-case slug, cut to the given length.
     */
    private function normalize(string $value, int $maxLength): string
    {
        $separator = $this->settings->separator;

        return rtrim(Str::substr(Str::slug($value, $separator), 0, $maxLength), $separator);
    }

    private function isTaken(string $username): bool
    {
        return User::query()->where(User::USERNAME, $username)->exists();
    }
}
