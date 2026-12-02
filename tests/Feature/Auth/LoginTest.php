<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Core\Enums\Locale;
use App\Core\Enums\ResponseMessage;
use App\Models\User;
use App\Modules\Auth\DTOs\LoginSettings;
use App\Modules\Auth\Http\Resources\AuthTokenResource;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/auth/login';

    private const PROTECTED_URI = '/api/test/protected';

    private const EMAIL = 'jane@example.com';

    private const PASSWORD = 'Secret-pass-123';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            User::EMAIL => self::EMAIL,
            User::PASSWORD => self::PASSWORD,
        ]);
    }

    public function test_user_can_log_in_and_receives_a_working_token(): void
    {
        $response = $this->postJson(self::URI, $this->payload(), ['Accept-Language' => Locale::En->value]);

        $response->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', trans(ResponseMessage::LoggedIn->translationKey(), [], Locale::En->value))
            ->assertJsonPath('data.'.AuthTokenResource::TOKEN_TYPE, AuthTokenResource::BEARER)
            ->assertJsonPath('data.'.AuthTokenResource::USER.'.'.User::ID, $this->user->id)
            ->assertJsonPath('data.'.AuthTokenResource::USER.'.'.User::EMAIL, self::EMAIL)
            ->assertJsonMissingPath('data.'.AuthTokenResource::USER.'.'.User::PASSWORD);

        $plainTextToken = $response->json('data.'.AuthTokenResource::ACCESS_TOKEN);
        $this->assertIsString($plainTextToken);

        $token = PersonalAccessToken::findToken($plainTextToken);
        $this->assertNotNull($token);
        $this->assertTrue($token->tokenable->is($this->user));
        $this->assertSame($this->app->make(LoginSettings::class)->tokenName, $token->name);
    }

    public function test_issued_token_authenticates_a_protected_request(): void
    {
        Route::middleware(['api', 'auth:sanctum'])
            ->get(self::PROTECTED_URI, fn (Request $request): JsonResponse => response()->json([User::ID => $request->user()?->getAuthIdentifier()]));

        $plainTextToken = $this->postJson(self::URI, $this->payload())->json('data.'.AuthTokenResource::ACCESS_TOKEN);
        $this->assertIsString($plainTextToken);

        $this->getJson(self::PROTECTED_URI)->assertStatus(Response::HTTP_UNAUTHORIZED);

        $this->withToken($plainTextToken)
            ->getJson(self::PROTECTED_URI)
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath(User::ID, $this->user->id);
    }

    public function test_non_string_email_is_a_validation_error_not_a_server_error(): void
    {
        $this->postJson(self::URI, [User::EMAIL => [self::EMAIL], User::PASSWORD => self::PASSWORD])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::EMAIL]);
    }

    public function test_each_login_issues_a_new_token(): void
    {
        $first = $this->postJson(self::URI, $this->payload())->json('data.'.AuthTokenResource::ACCESS_TOKEN);
        $second = $this->postJson(self::URI, $this->payload())->json('data.'.AuthTokenResource::ACCESS_TOKEN);

        $this->assertNotSame($first, $second);
        $this->assertSame(2, $this->user->tokens()->count());
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->assertLoginRejected($this->payload([User::PASSWORD => 'wrong-password']));
    }

    public function test_unknown_email_is_rejected_the_same_way_as_a_wrong_password(): void
    {
        $this->assertLoginRejected($this->payload([User::EMAIL => 'nobody@example.com']));
    }

    public function test_all_fields_are_required(): void
    {
        $this->postJson(self::URI, [])
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::EMAIL, User::PASSWORD]);
    }

    public function test_email_must_be_valid(): void
    {
        $this->postJson(self::URI, $this->payload([User::EMAIL => 'not-an-email']))
            ->assertStatus(Response::HTTP_UNPROCESSABLE_ENTITY)
            ->assertJsonValidationErrors([User::EMAIL]);
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        $maxAttempts = $this->app->make(LoginSettings::class)->maxAttempts;
        $payload = $this->payload([User::PASSWORD => 'wrong-password']);

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $this->postJson(self::URI, $payload)->assertStatus(Response::HTTP_UNAUTHORIZED);
        }

        $this->postJson(self::URI, $this->payload())
            ->assertStatus(Response::HTTP_TOO_MANY_REQUESTS)
            ->assertHeader('Retry-After');

        $this->assertSame(0, $this->user->tokens()->count());
    }

    /**
     * @param  array<string, string>  $payload
     */
    private function assertLoginRejected(array $payload): void
    {
        $this->postJson(self::URI, $payload, ['Accept-Language' => Locale::En->value])
            ->assertStatus(Response::HTTP_UNAUTHORIZED)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', trans(ResponseMessage::InvalidCredentials->translationKey(), [], Locale::En->value))
            ->assertJsonPath('data', null);

        $this->assertSame(0, $this->user->tokens()->count());
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            User::EMAIL => self::EMAIL,
            User::PASSWORD => self::PASSWORD,
        ], $overrides);
    }
}
