<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Core\Constants\ValidationLimit;
use App\Core\Enums\Locale;
use App\Core\Enums\ResponseMessage;
use App\Models\User;
use App\Modules\Auth\DTOs\LoginSettings;
use App\Modules\Profile\Http\Requests\UpdateProfileRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class UpdateProfileTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/me';

    /** The password UserFactory gives every user. */
    private const FACTORY_PASSWORD = 'password';

    public function test_user_updates_full_name_and_username(): void
    {
        $user = User::factory()->create();
        $originalEmail = $user->email;

        $response = $this->patchAs($user, [
            User::FULL_NAME => 'Jane Doe',
            User::USERNAME => 'jane_doe-1',
        ])
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', trans(ResponseMessage::Updated->translationKey(), [], Locale::En->value))
            ->assertJsonPath('data.'.User::ID, $user->id)
            ->assertJsonPath('data.'.User::FULL_NAME, 'Jane Doe')
            ->assertJsonPath('data.'.User::USERNAME, 'jane_doe-1')
            ->assertJsonPath('data.'.User::EMAIL, $originalEmail);

        $response->assertExactJsonStructure(
            [User::ID, User::USERNAME, User::FULL_NAME, User::EMAIL, User::TYPE, User::CREATED_AT],
            $response->json('data'),
        );

        $user->refresh();
        $this->assertSame('Jane Doe', $user->full_name);
        $this->assertSame('jane_doe-1', $user->username);
        $this->assertSame($originalEmail, $user->email);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_empty_payload_changes_nothing(): void
    {
        $user = User::factory()->create();

        $this->patchAs($user, [])
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('data.'.User::FULL_NAME, $user->full_name)
            ->assertJsonPath('data.'.User::USERNAME, $user->username);
    }

    public function test_user_changes_email_with_current_password_and_it_becomes_unverified(): void
    {
        $user = User::factory()->create();

        $this->patchAs($user, [
            User::EMAIL => 'new@example.com',
            UpdateProfileRequest::CURRENT_PASSWORD => self::FACTORY_PASSWORD,
        ])
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('data.'.User::EMAIL, 'new@example.com');

        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_resending_the_same_email_keeps_it_verified(): void
    {
        $user = User::factory()->create();

        $this->patchAs($user, [
            User::EMAIL => $user->email,
            UpdateProfileRequest::CURRENT_PASSWORD => self::FACTORY_PASSWORD,
        ])->assertStatus(Response::HTTP_OK);

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_email_change_requires_current_password(): void
    {
        $user = User::factory()->create();

        $this->patchAs($user, [User::EMAIL => 'new@example.com'])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors([UpdateProfileRequest::CURRENT_PASSWORD]);

        $this->patchAs($user, [
            User::EMAIL => 'new@example.com',
            UpdateProfileRequest::CURRENT_PASSWORD => 'wrong-password',
        ])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([UpdateProfileRequest::CURRENT_PASSWORD]);

        $this->assertNotSame('new@example.com', $user->refresh()->email);
    }

    public function test_username_and_email_must_be_unique(): void
    {
        $other = User::factory()->create();
        $user = User::factory()->create();

        $this->patchAs($user, [
            User::USERNAME => $other->username,
            User::EMAIL => $other->email,
            UpdateProfileRequest::CURRENT_PASSWORD => self::FACTORY_PASSWORD,
        ])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::USERNAME, User::EMAIL]);
    }

    public function test_user_can_keep_their_own_username(): void
    {
        $user = User::factory()->create();

        $this->patchAs($user, [User::USERNAME => $user->username])
            ->assertStatus(Response::HTTP_OK);
    }

    public function test_sent_fields_are_validated(): void
    {
        $user = User::factory()->create();

        $this->patchAs($user, [
            User::FULL_NAME => '',
            User::USERNAME => 'Not Valid!',
            User::EMAIL => 'not-an-email',
            UpdateProfileRequest::CURRENT_PASSWORD => self::FACTORY_PASSWORD,
        ])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::FULL_NAME, User::USERNAME, User::EMAIL]);

        $this->patchAs($user, [User::USERNAME => str_repeat('a', ValidationLimit::USERNAME_MAX_LENGTH + 1)])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::USERNAME]);
    }

    public function test_type_and_password_cannot_be_changed_here(): void
    {
        $user = User::factory()->create();
        $type = $user->type;
        $password = $user->password;

        $this->patchAs($user, [
            User::TYPE => 'something-else',
            User::PASSWORD => 'new-password-123',
        ])->assertStatus(Response::HTTP_OK);

        $user->refresh();
        $this->assertSame($type, $user->type);
        $this->assertSame($password, $user->password);
    }

    public function test_guest_cannot_update_profile(): void
    {
        $this->patchJson(self::URI, [User::FULL_NAME => 'Jane Doe'], ['Accept-Language' => Locale::En->value])
            ->assertStatus(Response::HTTP_UNAUTHORIZED)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', trans(ResponseMessage::Unauthenticated->translationKey(), [], Locale::En->value));
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function patchAs(User $user, array $payload): TestResponse
    {
        $token = $user->createToken($this->app->make(LoginSettings::class)->tokenName)->plainTextToken;

        return $this->withToken($token)
            ->patchJson(self::URI, $payload, ['Accept-Language' => Locale::En->value]);
    }
}
