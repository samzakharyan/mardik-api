<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Core\Enums\Locale;
use App\Core\Enums\ResponseMessage;
use App\Models\User;
use App\Modules\Auth\DTOs\LoginSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

final class LogoutTest extends TestCase
{
    use RefreshDatabase;

    private const URI = '/api/auth/logout';

    private const PROTECTED_URI = '/api/test/protected';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        Route::middleware(['api', 'auth:sanctum'])
            ->get(self::PROTECTED_URI, fn (Request $request): JsonResponse => response()->json([User::ID => $request->user()?->getAuthIdentifier()]));
    }

    public function test_user_can_log_out_and_the_token_stops_working(): void
    {
        $token = $this->issueToken();

        $this->withToken($token)
            ->postJson(self::URI, [], ['Accept-Language' => Locale::En->value])
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', trans(ResponseMessage::LoggedOut->translationKey(), [], Locale::En->value))
            ->assertJsonPath('data', null);

        $this->assertNull(PersonalAccessToken::findToken($token));

        $this->forgetAuthenticatedUser();

        $this->withToken($token)
            ->getJson(self::PROTECTED_URI)
            ->assertStatus(Response::HTTP_UNAUTHORIZED);
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $current = $this->issueToken();
        $other = $this->issueToken();

        $this->withToken($current)->postJson(self::URI)->assertStatus(Response::HTTP_OK);

        $this->assertSame(1, $this->user->tokens()->count());
        $this->assertNotNull(PersonalAccessToken::findToken($other));

        $this->forgetAuthenticatedUser();

        $this->withToken($other)
            ->getJson(self::PROTECTED_URI)
            ->assertStatus(Response::HTTP_OK)
            ->assertJsonPath(User::ID, $this->user->id);
    }

    public function test_guest_cannot_log_out(): void
    {
        $this->postJson(self::URI, [], ['Accept-Language' => Locale::En->value])
            ->assertStatus(Response::HTTP_UNAUTHORIZED)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', trans(ResponseMessage::Unauthenticated->translationKey(), [], Locale::En->value));
    }

    public function test_invalid_token_cannot_log_out(): void
    {
        $token = $this->issueToken();

        $this->withToken('invalid-token')
            ->postJson(self::URI)
            ->assertStatus(Response::HTTP_UNAUTHORIZED);

        $this->assertSame(1, $this->user->tokens()->count());
        $this->assertNotNull(PersonalAccessToken::findToken($token));

        $this->forgetAuthenticatedUser();

        $this->withToken($token)
            ->getJson(self::PROTECTED_URI)
            ->assertStatus(Response::HTTP_OK);
    }

    private function issueToken(): string
    {
        return $this->user->createToken($this->app->make(LoginSettings::class)->tokenName)->plainTextToken;
    }

    /**
     * The auth guard caches the resolved user for the whole test, so it has to
     * be reset for the next request to check the token again.
     */
    private function forgetAuthenticatedUser(): void
    {
        $this->app->make('auth')->forgetGuards();
    }
}
