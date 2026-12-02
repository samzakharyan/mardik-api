<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Core\Constants\ValidationLimit;
use App\Models\User;
use App\Modules\Auth\Contracts\UsernameGeneratorInterface;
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

    public function test_taken_usernames_are_skipped(): void
    {
        config(['username.suffix_length' => 1, 'username.max_attempts' => 1000]);

        $alphabet = str_split(self::SUFFIX_ALPHABET);
        $free = array_pop($alphabet);
        foreach ($alphabet as $char) {
            User::factory()->create([User::USERNAME => 'jane_'.$char]);
        }

        $this->assertSame('jane_'.$free, $this->generator()->generate('Jane'));
    }

    public function test_it_fails_when_every_candidate_is_taken(): void
    {
        config(['username.suffix_length' => 1, 'username.max_attempts' => 50]);

        foreach (str_split(self::SUFFIX_ALPHABET) as $char) {
            User::factory()->create([User::USERNAME => 'jane_'.$char]);
        }

        $this->expectException(UsernameGenerationFailedException::class);

        $this->generator()->generate('Jane');
    }

    private function generator(): UsernameGeneratorInterface
    {
        return $this->app->make(UsernameGeneratorInterface::class);
    }
}
