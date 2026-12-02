<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Core\Constants\ValidationLimit;
use App\Core\Enums\Locale;
use App\Core\Enums\ResponseMessage;
use App\Models\User;
use App\Modules\Auth\Contracts\UsernameGeneratorInterface;
use App\Modules\Auth\Enums\UserType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class RegisterTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/auth/register';

    private const PASSWORD = 'Secret-pass-123';

    private const PASSWORD_CONFIRMATION = 'password_confirmation';

    private const EMAIL_DOMAIN = '@example.com';

    /**
     * @return array<string, array{UserType}>
     */
    public static function userTypes(): array
    {
        return array_combine(
            UserType::values(),
            array_map(static fn (UserType $type): array => [$type], UserType::cases()),
        );
    }

    #[DataProvider('userTypes')]
    public function test_user_can_register_as_each_type(UserType $type): void
    {
        $response = $this->postJson(self::URI, $this->payload([User::TYPE => $type->value]), ['Accept-Language' => Locale::En->value]);

        $response->assertStatus(Response::HTTP_CREATED)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', trans(ResponseMessage::Registered->translationKey(), [], Locale::En->value))
            ->assertJsonPath('data.username', fn (string $username): bool => str_starts_with($username, 'jane_doe_'))
            ->assertJsonPath('data.full_name', 'Jane Doe')
            ->assertJsonPath('data.email', 'jane@example.com')
            ->assertJsonPath('data.type', $type->value)
            ->assertJsonMissingPath('data.password');

        $user = User::query()->where(User::EMAIL, 'jane@example.com')->firstOrFail();
        $this->assertSame($type, $user->type);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_username_is_generated_and_unique_for_identical_names(): void
    {
        $first = $this->postJson(self::URI, $this->payload())->assertStatus(Response::HTTP_CREATED);
        $second = $this->postJson(self::URI, $this->payload([User::EMAIL => 'jane2@example.com']))->assertStatus(Response::HTTP_CREATED);

        $this->assertNotSame($first->json('data.username'), $second->json('data.username'));
        $this->assertDatabaseHas(User::TABLE, [User::EMAIL => 'jane@example.com', User::USERNAME => $first->json('data.username')]);
    }

    /**
     * The mocked generator skips its own availability check, so the first insert
     * hits the unique index and throws UniqueConstraintViolationException.
     */
    public function test_registration_retries_when_username_is_taken_concurrently(): void
    {
        User::factory()->create([User::USERNAME => 'jane_doe_taken1']);

        $this->mock(UsernameGeneratorInterface::class)
            ->shouldReceive('generate')
            ->twice()
            ->andReturn('jane_doe_taken1', 'jane_doe_free01');

        $this->postJson(self::URI, $this->payload())
            ->assertStatus(Response::HTTP_CREATED)
            ->assertJsonPath('data.username', 'jane_doe_free01');

        $this->assertDatabaseCount(User::TABLE, 2);
        $this->assertDatabaseHas(User::TABLE, [User::EMAIL => 'jane@example.com', User::USERNAME => 'jane_doe_free01']);
    }

    public function test_registration_gives_up_after_max_attempts(): void
    {
        config(['username.max_attempts' => 2]);
        User::factory()->create([User::USERNAME => 'jane_doe_taken1']);

        $this->mock(UsernameGeneratorInterface::class)
            ->shouldReceive('generate')
            ->twice()
            ->andReturn('jane_doe_taken1');

        $this->postJson(self::URI, $this->payload())
            ->assertStatus(Response::HTTP_INTERNAL_SERVER_ERROR);

        $this->assertDatabaseMissing(User::TABLE, [User::EMAIL => 'jane@example.com']);
    }

    public function test_username_field_in_request_is_ignored(): void
    {
        $this->postJson(self::URI, $this->payload([User::USERNAME => 'hijack']))
            ->assertStatus(Response::HTTP_CREATED);

        $this->assertDatabaseMissing(User::TABLE, [User::USERNAME => 'hijack']);
    }

    public function test_password_must_be_confirmed(): void
    {
        $this->postJson(self::URI, $this->payload([self::PASSWORD_CONFIRMATION => 'different-123']))
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::PASSWORD]);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create([User::EMAIL => 'jane@example.com']);

        $this->postJson(self::URI, $this->payload())
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::EMAIL]);
    }

    public function test_type_must_be_a_known_user_type(): void
    {
        $this->postJson(self::URI, $this->payload([User::TYPE => 'admin']))
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::TYPE]);
    }

    public function test_all_fields_are_required(): void
    {
        $this->postJson(self::URI, [])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::FULL_NAME, User::EMAIL, User::PASSWORD, User::TYPE]);
    }

    public function test_password_confirmation_is_required(): void
    {
        $payload = $this->payload();
        unset($payload[self::PASSWORD_CONFIRMATION]);

        $this->postJson(self::URI, $payload)
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::PASSWORD]);
    }

    public function test_whitespace_only_full_name_is_rejected(): void
    {
        $this->postJson(self::URI, $this->payload([User::FULL_NAME => '   ']))
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::FULL_NAME]);
    }

    public function test_full_name_at_max_length_is_accepted(): void
    {
        $this->postJson(self::URI, $this->payload([User::FULL_NAME => str_repeat('a', ValidationLimit::STRING_MAX_LENGTH)]))
            ->assertStatus(Response::HTTP_CREATED);
    }

    public function test_full_name_over_max_length_is_rejected(): void
    {
        $this->postJson(self::URI, $this->payload([User::FULL_NAME => str_repeat('a', ValidationLimit::STRING_MAX_LENGTH + 1)]))
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::FULL_NAME]);
    }

    public function test_email_over_max_length_is_rejected(): void
    {
        $localPart = str_repeat('a', ValidationLimit::STRING_MAX_LENGTH + 1 - strlen(self::EMAIL_DOMAIN));

        $this->postJson(self::URI, $this->payload([User::EMAIL => $localPart.self::EMAIL_DOMAIN]))
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::EMAIL]);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            User::FULL_NAME => 'Jane Doe',
            User::EMAIL => 'jane@example.com',
            User::PASSWORD => self::PASSWORD,
            self::PASSWORD_CONFIRMATION => self::PASSWORD,
            User::TYPE => UserType::Supporter->value,
        ], $overrides);
    }
}
