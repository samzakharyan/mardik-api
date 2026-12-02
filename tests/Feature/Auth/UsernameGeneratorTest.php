<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Core\Constants\ValidationLimit;
use App\Models\User;
use App\Modules\Auth\Contracts\UsernameGeneratorInterface;
use App\Modules\Auth\DTOs\UsernameSettings;
use App\Modules\Auth\Exceptions\UsernameGenerationFailedException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class UsernameGeneratorTest extends TestCase
{
    use RefreshDatabase;

    private const SUFFIX_ALPHABET = 'abcdefghijklmnopqrstuvwxyz0123456789';

    public function test_username_is_slug_of_full_name_with_suffix(): void
    {
        $username = $this->generator()->generate('Jane  Doe-Smith');

        $this->assertMatchesRegularExpression('/^jane_doe_smith_[a-z0-9]{6}$/', $username);
    }

    public function test_non_latin_names_are_transliterated(): void
    {
        $this->assertMatchesRegularExpression('/^ivan_petrov_[a-z0-9]{6}$/', $this->generator()->generate('Иван Петров'));
    }

    public function test_fallback_base_is_used_when_name_has_no_usable_characters(): void
    {
        $this->assertMatchesRegularExpression('/^user_[a-z0-9]{6}$/', $this->generator()->generate('!!! ???'));
    }

    public function test_long_names_fit_the_column(): void
    {
        $username = $this->generator()->generate(str_repeat('a', ValidationLimit::STRING_MAX_LENGTH));

        $this->assertLessThanOrEqual(ValidationLimit::USERNAME_MAX_LENGTH, strlen($username));
    }

    public function test_fallback_base_is_normalized_and_truncated(): void
    {
        config(['username.fallback_base' => 'My Fallback!! '.str_repeat('x', ValidationLimit::USERNAME_MAX_LENGTH)]);

        $username = $this->generator()->generate('!!!');

        $this->assertStringStartsWith('my_fallback_', $username);
        $this->assertMatchesRegularExpression('/^[a-z0-9_]+$/', $username);
        $this->assertLessThanOrEqual(ValidationLimit::USERNAME_MAX_LENGTH, strlen($username));
    }

    public function test_too_short_suffix_length_is_raised_to_minimum(): void
    {
        config(['username.suffix_length' => -3]);

        $this->assertMatchesRegularExpression(
            '/^jane_[a-z0-9]{'.UsernameSettings::MIN_SUFFIX_LENGTH.'}$/',
            $this->generator()->generate('Jane'),
        );
    }

    public function test_oversized_suffix_and_separator_still_fit_the_column(): void
    {
        config(['username.suffix_length' => 100, 'username.separator' => str_repeat('_', 40)]);

        $this->assertMatchesRegularExpression(
            '/^[a-z0-9]{'.ValidationLimit::USERNAME_MAX_LENGTH.'}$/',
            $this->generator()->generate('Jane Doe'),
        );
    }

    public function test_taken_usernames_are_skipped(): void
    {
        $this->useSettings(suffixLength: 1, maxAttempts: 1000);

        $alphabet = str_split(self::SUFFIX_ALPHABET);
        $free = array_pop($alphabet);
        foreach ($alphabet as $char) {
            User::factory()->create([User::USERNAME => 'jane_'.$char]);
        }

        $this->assertSame('jane_'.$free, $this->generator()->generate('Jane'));
    }

    public function test_it_fails_when_every_candidate_is_taken(): void
    {
        $this->useSettings(suffixLength: 1, maxAttempts: 50);

        foreach (str_split(self::SUFFIX_ALPHABET) as $char) {
            User::factory()->create([User::USERNAME => 'jane_'.$char]);
        }

        $this->expectException(UsernameGenerationFailedException::class);

        $this->generator()->generate('Jane');
    }

    /**
     * Bypasses config clamping so a 1-char suffix (36 combinations) can be exhausted.
     */
    private function useSettings(int $suffixLength, int $maxAttempts): void
    {
        $this->app->instance(UsernameSettings::class, new UsernameSettings(
            separator: '_',
            fallbackBase: 'user',
            suffixLength: $suffixLength,
            maxAttempts: $maxAttempts,
        ));
    }

    private function generator(): UsernameGeneratorInterface
    {
        return $this->app->make(UsernameGeneratorInterface::class);
    }
}
