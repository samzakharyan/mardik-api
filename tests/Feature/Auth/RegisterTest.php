<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Core\Enums\Locale;
use App\Core\Enums\ResponseMessage;
use App\Models\User;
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
        $response = $this->postJson(self::URI, $this->payload(['type' => $type->value]), ['Accept-Language' => Locale::En->value]);

        $response->assertStatus(Response::HTTP_CREATED)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', trans(ResponseMessage::Registered->translationKey(), [], Locale::En->value))
            ->assertJsonPath('data.full_name', 'Jane Doe')
            ->assertJsonPath('data.email', 'jane@example.com')
            ->assertJsonPath('data.type', $type->value)
            ->assertJsonMissingPath('data.password');

        $user = User::query()->where(User::EMAIL, 'jane@example.com')->firstOrFail();
        $this->assertSame($type, $user->type);
        $this->assertTrue(Hash::check(self::PASSWORD, $user->password));
    }

    public function test_password_must_be_confirmed(): void
    {
        $this->postJson(self::URI, $this->payload(['password_confirmation' => 'different-123']))
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create([User::EMAIL => 'jane@example.com']);

        $this->postJson(self::URI, $this->payload())
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['email']);
    }

    public function test_type_must_be_a_known_user_type(): void
    {
        $this->postJson(self::URI, $this->payload(['type' => 'admin']))
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['type']);
    }

    public function test_all_fields_are_required(): void
    {
        $this->postJson(self::URI, [])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors(['full_name', 'email', 'password', 'type']);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'type' => UserType::Supporter->value,
        ], $overrides);
    }
}
