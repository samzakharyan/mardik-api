<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Core\Enums\Locale;
use App\Core\Enums\ResponseMessage;
use App\Models\User;
use App\Modules\Auth\DTOs\LoginSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class MeTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/me';

    public function test_authenticated_user_gets_their_profile(): void
    {
        $user = User::factory()->create();
        User::factory()->create();

        $response = $this->withToken($this->issueToken($user))
            ->getJson(self::URI, ['Accept-Language' => Locale::En->value])
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', trans(ResponseMessage::Success->translationKey(), [], Locale::En->value))
            ->assertJsonPath('data.'.User::ID, $user->id)
            ->assertJsonPath('data.'.User::USERNAME, $user->username)
            ->assertJsonPath('data.'.User::FULL_NAME, $user->full_name)
            ->assertJsonPath('data.'.User::EMAIL, $user->email)
            ->assertJsonPath('data.'.User::TYPE, $user->type->value)
            ->assertJsonPath('data.'.User::CREATED_AT, $user->created_at?->toIso8601String())
            ->assertJsonMissingPath('data.'.User::PASSWORD);

        // Exactly these fields, so a newly exposed (possibly sensitive) attribute fails the test.
        $response->assertExactJsonStructure(
            [User::ID, User::USERNAME, User::FULL_NAME, User::EMAIL, User::TYPE, User::CREATED_AT],
            $response->json('data'),
        );
    }

    public function test_guest_cannot_get_profile(): void
    {
        $this->getJson(self::URI, ['Accept-Language' => Locale::En->value])
            ->assertStatus(Response::HTTP_UNAUTHORIZED)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', trans(ResponseMessage::Unauthenticated->translationKey(), [], Locale::En->value));
    }

    public function test_invalid_token_cannot_get_profile(): void
    {
        $this->withToken('invalid-token')
            ->getJson(self::URI)
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    private function issueToken(User $user): string
    {
        return $user->createToken($this->app->make(LoginSettings::class)->tokenName)->plainTextToken;
    }
}
